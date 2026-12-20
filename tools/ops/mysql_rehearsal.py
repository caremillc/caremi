#!/usr/bin/env python3
"""Read a quiesced InnoDB staging database; import only into a fresh isolated scratch DB."""
import argparse
import configparser
from datetime import datetime, timezone
import hashlib
import json
import os
from pathlib import Path
import re
import subprocess
import sys
import time

IDENTIFIER = re.compile(r"[A-Za-z_][A-Za-z0-9_]{0,63}\Z")
SOURCE = re.compile(r"caremi_stage_[A-Za-z0-9_]{1,50}\Z")
TARGET = re.compile(r"caremi_restore_[A-Za-z0-9_]{1,48}\Z")
MAX_TABLES = 1000


class RehearsalError(Exception):
    pass


def name(value):
    if not isinstance(value, str) or not IDENTIFIER.fullmatch(value):
        raise RehearsalError("Invalid database or table identifier.")
    return value


def private_path(path, directory, windows_acl=False):
    path = Path(path)
    if path.is_symlink() or not (path.is_dir() if directory else path.is_file()):
        raise RehearsalError("Expected an existing private directory or regular file.")
    if os.name == "nt":
        if not windows_acl:
            raise RehearsalError("Windows ACLs require explicit independent review.")
    elif path.stat().st_mode & 0o077:
        raise RehearsalError("Private path permits group or other access.")
    return path.resolve()


def client_options(path, windows_acl):
    path = private_path(path, False, windows_acl)
    try:
        if path.stat().st_size > 16384:
            raise RehearsalError("Client option file is too large.")
        config = configparser.ConfigParser(interpolation=None, strict=True)
        config.read_string(path.read_text(encoding="utf-8"))
    except (OSError, ValueError, configparser.Error):
        raise RehearsalError("Invalid client option file.") from None
    allowed = {"user", "password", "ssl", "ssl-mode", "ssl-ca", "ssl-cert", "ssl-key", "ssl-verify-server-cert"}
    if config.sections() != ["client"] or config.defaults() or set(config["client"]) - allowed or not config["client"].get("user"):
        raise RehearsalError("Option file must contain only reviewed client credentials/TLS options.")
    return path


def digest(stream):
    stream.seek(0)
    h = hashlib.sha256()
    size = 0
    for chunk in iter(lambda: stream.read(1024 * 1024), b""):
        h.update(chunk)
        size += len(chunk)
    stream.seek(0)
    return h.hexdigest(), size


class Client:
    def __init__(self, args):
        self.flavor = args.flavor
        self.database = name(args.database)
        self.host = args.host
        self.port = args.port
        self.timeout = args.timeout
        self.options = client_options(args.options, args.windows_acl)
        self.client = args.client or ("mysql" if args.flavor == "mysql" else "mariadb")
        self.dumper = args.dump_client or ("mysqldump" if args.flavor == "mysql" else "mariadb-dump")

    def command(self, program):
        cmd = [program, "--defaults-file=" + str(self.options)]
        if self.flavor == "mysql":
            cmd.append("--no-login-paths")
        cmd += ["--protocol=TCP", "--host=" + self.host, "--port=" + str(self.port), "--connect-timeout=5"]
        return cmd

    def run(self, cmd, *, stdin=None, stdout=None):
        env = os.environ.copy()
        env.pop("MYSQL_PWD", None)
        env.pop("MYSQL_TEST_LOGIN_FILE", None)
        try:
            result = subprocess.run(cmd, stdin=stdin if stdin is not None else subprocess.DEVNULL,
                                    stdout=stdout if stdout is not None else subprocess.PIPE,
                                    stderr=subprocess.DEVNULL, env=env, timeout=self.timeout, check=False)
        except (OSError, subprocess.TimeoutExpired):
            raise RehearsalError("Database CLI unavailable or timed out.") from None
        if result.returncode != 0:
            raise RehearsalError("Database CLI failed; inspect privately with the authorized operator.")
        return result.stdout

    def query(self, sql):
        args = self.command(self.client) + ["--batch", "--raw", "--skip-column-names", "--binary-mode",
                                           "--skip-force", "--local-infile=0", "--database=" + self.database,
                                           "--execute=" + sql]
        result = self.run(args)
        try:
            return result.decode("utf-8").splitlines()
        except (AttributeError, UnicodeError):
            raise RehearsalError("Unexpected database metadata encoding.") from None

    def identity(self):
        rows = self.query("SELECT DATABASE(), @@server_id, @@event_scheduler, VERSION()")
        if len(rows) != 1:
            raise RehearsalError("Cannot verify database identity.")
        parts = rows[0].split("\t")
        if len(parts) != 4 or parts[0] != self.database or not parts[1].isdigit() or int(parts[1]) < 1:
            raise RehearsalError("Database or server identifier mismatch.")
        mariadb = "mariadb" in parts[3].lower()
        if mariadb != (self.flavor == "mariadb"):
            raise RehearsalError("Database family mismatch.")
        return int(parts[1]), parts[2].upper()

    def table_names(self):
        rows = self.query("SELECT TABLE_NAME, TABLE_TYPE, COALESCE(ENGINE,'') FROM INFORMATION_SCHEMA.TABLES "
                          "WHERE TABLE_SCHEMA=DATABASE() ORDER BY TABLE_NAME LIMIT 1001")
        if len(rows) > MAX_TABLES:
            raise RehearsalError("Too many tables for this rehearsal.")
        tables = []
        for row in rows:
            parts = row.split("\t")
            if len(parts) != 3 or parts[1:] != ["BASE TABLE", "InnoDB"]:
                raise RehearsalError("Only InnoDB base tables are supported.")
            tables.append(name(parts[0]))
        extra = self.query("SELECT (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE())"
                           "+(SELECT COUNT(*) FROM INFORMATION_SCHEMA.ROUTINES WHERE ROUTINE_SCHEMA=DATABASE())"
                           "+(SELECT COUNT(*) FROM INFORMATION_SCHEMA.EVENTS WHERE EVENT_SCHEMA=DATABASE())")
        if extra != ["0"]:
            raise RehearsalError("Stored programs/triggers/events are outside this rehearsal.")
        if len(tables) != len(set(tables)):
            raise RehearsalError("Duplicate table metadata.")
        return sorted(tables)

    def counts(self):
        counts = {}
        for table in self.table_names():
            rows = self.query("SELECT COUNT(*) FROM `" + table + "`")
            if len(rows) != 1 or not rows[0].isdigit():
                raise RehearsalError("Unexpected row count.")
            counts[table] = int(rows[0])
        return counts

    def dump(self, destination):
        args = self.command(self.dumper) + ["--single-transaction", "--quick", "--skip-lock-tables",
            "--skip-add-locks", "--skip-add-drop-table", "--skip-triggers", "--skip-routines", "--skip-events",
            "--no-tablespaces", "--hex-blob", "--default-character-set=utf8mb4"]
        if self.flavor == "mysql":
            args.append("--set-gtid-purged=OFF")
        # Omit --databases, which adds CREATE DATABASE and USE statements.
        self.run(args + [self.database], stdout=destination)

    def restore(self, source):
        self.run(self.command(self.client) + ["--batch", "--binary-mode", "--skip-force", "--local-infile=0",
                  "--database=" + self.database], stdin=source)


def backup(client, bundle, windows_acl=False):
    if client.host != "127.0.0.1" or not SOURCE.fullmatch(client.database):
        raise RehearsalError("Backup rehearsal requires loopback connection and a caremi_stage_* synthetic source schema.")
    bundle = Path(bundle)
    parent = private_path(bundle.parent, True, windows_acl)
    if bundle.name in ("", ".", ".."):
        raise RehearsalError("Use a new named bundle directory.")
    start = time.monotonic()
    server_id, _ = client.identity()
    before = client.counts()
    if not before:
        raise RehearsalError("No visible base tables.")
    out = parent / bundle.name
    out.mkdir(mode=0o700, exist_ok=False)
    # A failed/incomplete bundle deliberately has no completed manifest.
    with (out / "database.sql").open("x+b") as stream:
        client.dump(stream)
        stream.flush()
        os.fsync(stream.fileno())
        sha, size = digest(stream)
    if size == 0 or before != client.counts() or server_id != client.identity()[0]:
        raise RehearsalError("Source counts/identity changed or dump is empty; discard incomplete bundle after review.")
    metadata = {"schema": 1, "flavor": client.flavor, "source_database": client.database,
                "source_server_id": server_id, "sha256": sha, "bytes": size, "rows": before,
                "backup_seconds": round(time.monotonic() - start, 3),
                "created_utc": datetime.now(timezone.utc).isoformat()}
    with (out / "manifest.json").open("x", encoding="utf-8") as stream:
        json.dump(metadata, stream, indent=2, sort_keys=True)
        stream.write("\n")
        stream.flush()
        os.fsync(stream.fileno())
    return metadata


def read_manifest(bundle, windows_acl=False):
    path = private_path(Path(bundle) / "manifest.json", False, windows_acl)
    if path.stat().st_size > 1024 * 1024:
        raise RehearsalError("Manifest size invalid.")
    try:
        data = json.loads(path.read_text(encoding="utf-8"))
    except (OSError, ValueError):
        raise RehearsalError("Invalid manifest.") from None
    if not isinstance(data, dict) or data.get("schema") != 1 or data.get("flavor") not in ("mysql", "mariadb"):
        raise RehearsalError("Unsupported manifest.")
    if not SOURCE.fullmatch(name(data.get("source_database"))):
        raise RehearsalError("Invalid source schema.")
    if type(data.get("source_server_id")) is not int or data["source_server_id"] < 1:
        raise RehearsalError("Invalid source identity.")
    if not isinstance(data.get("sha256"), str) or not re.fullmatch(r"[0-9a-f]{64}", data["sha256"]):
        raise RehearsalError("Invalid digest.")
    if type(data.get("bytes")) is not int or data["bytes"] < 1:
        raise RehearsalError("Invalid dump size.")
    rows = data.get("rows")
    if not isinstance(rows, dict) or not 1 <= len(rows) <= MAX_TABLES:
        raise RehearsalError("Invalid table inventory.")
    for table, count in rows.items():
        name(table)
        if type(count) is not int or count < 0:
            raise RehearsalError("Invalid row count.")
    return data


def restore(client, bundle, windows_acl=False):
    if client.host != "127.0.0.1" or not TARGET.fullmatch(client.database):
        raise RehearsalError("Restore requires loopback connection and caremi_restore_* scratch schema.")
    bundle = private_path(bundle, True, windows_acl)
    data = read_manifest(bundle, windows_acl)
    if data["source_database"].lower() == client.database.lower() or data["flavor"] != client.flavor:
        raise RehearsalError("Source and restore target must differ and use the same database family.")
    sql = private_path(bundle / "database.sql", False, windows_acl)
    started = time.monotonic()
    with sql.open("rb") as stream:
        if digest(stream) != (data["sha256"], data["bytes"]):
            raise RehearsalError("Dump digest or size mismatch.")
        target_id, events = client.identity()
        if target_id == data["source_server_id"] or events not in ("OFF", "DISABLED"):
            raise RehearsalError("Target server ID must differ and event scheduler must be off.")
        if client.table_names():
            raise RehearsalError("Restore target is not empty.")
        client.restore(stream)
    if client.counts() != data["rows"] or target_id != client.identity()[0]:
        raise RehearsalError("Restored table inventory/row-count mismatch; retain target for investigation.")
    return {"tables": len(data["rows"]), "rows": sum(data["rows"].values()),
            "restore_seconds": round(time.monotonic() - started, 3)}


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("mode", choices=["backup", "restore"])
    parser.add_argument("--flavor", choices=["mysql", "mariadb"], required=True)
    parser.add_argument("--database", required=True)
    parser.add_argument("--host", required=True)
    parser.add_argument("--port", type=int, required=True)
    parser.add_argument("--options", required=True)
    parser.add_argument("--bundle", required=True)
    parser.add_argument("--client", help="trusted mysql/mariadb executable path or name")
    parser.add_argument("--dump-client", help="trusted mysqldump/mariadb-dump executable path or name")
    parser.add_argument("--timeout", type=int, default=300, help="per subprocess timeout in seconds")
    parser.add_argument("--windows-acl", action="store_true", help="operator confirms private NTFS ACLs")
    parser.add_argument("--staging-only", action="store_true", required=True,
                        help="operator confirms synthetic data, quiesced source, isolated authorized scratch server")
    args = parser.parse_args()
    if not 1 <= args.port <= 65535 or not 1 <= args.timeout <= 3600 or not args.host:
        parser.error("Invalid port, timeout or host.")
    # Ensure new dump and manifest are private by default on POSIX.
    os.umask(0o077)
    try:
        client = Client(args)
        if args.mode == "backup":
            result = backup(client, args.bundle, args.windows_acl)
            print(f"Backup complete: {len(result['rows'])} tables, {result['bytes']} bytes, {result['backup_seconds']} seconds.")
        else:
            result = restore(client, args.bundle, args.windows_acl)
            print(f"Restore rehearsal passed: {result['tables']} tables, {result['rows']} rows, {result['restore_seconds']} seconds.")
    except RehearsalError as exc:
        print(str(exc), file=sys.stderr)
        return 1
    except OSError:
        print("Filesystem operation failed; review private paths and incomplete bundle/target.", file=sys.stderr)
        return 1
    return 0


if __name__ == "__main__":
    sys.exit(main())
