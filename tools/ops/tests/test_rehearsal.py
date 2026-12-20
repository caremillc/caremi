import argparse
import io
import json
import os
from pathlib import Path
import tempfile
import unittest
from unittest.mock import patch

from mysql_rehearsal import (Client, RehearsalError, backup, digest, restore, name, client_options)


class FakeClient:
    def __init__(self, database, server_id, rows, host="127.0.0.1", events="OFF"):
        self.database = database
        self.server_id = server_id
        self.rows = rows
        self.host = host
        self.events = events
        self.flavor = "mysql"
        self.restored = 0

    def identity(self):
        return self.server_id, self.events

    def table_names(self):
        return sorted(self.rows)

    def counts(self):
        return dict(self.rows)

    def dump(self, output):
        output.write(b"-- fixture\nCREATE TABLE fixture (id INT);\nINSERT INTO fixture VALUES (1);\n")

    def restore(self, source):
        if b"CREATE TABLE fixture" not in source.read():
            raise AssertionError("Invalid fixture stream.")
        self.restored += 1
        self.rows = {"fixture": 1}


class RehearsalTests(unittest.TestCase):
    def setUp(self):
        self.umask = os.umask(0o077)
        self.temp = tempfile.TemporaryDirectory()
        self.root = Path(self.temp.name)
        self.bundle = self.root / "backup"
        self.source = FakeClient("caremi_stage_example", 101, {"fixture": 1})
        self.target = FakeClient("caremi_restore_example", 102, {})

    def tearDown(self):
        self.temp.cleanup()
        os.umask(self.umask)

    def create_backup(self):
        return backup(self.source, self.bundle, windows_acl=True)

    def test_digest_rewinds_stream(self):
        stream = io.BytesIO(b"abc")
        self.assertEqual(("ba7816bf8f01cfea414140de5dae2223b00361a396177a9cb410ff61f20015ad", 3), digest(stream))
        self.assertEqual(b"abc", stream.read())

    def test_backup_and_restore_roundtrip_with_fake_client(self):
        manifest = self.create_backup()
        self.assertEqual({"fixture": 1}, manifest["rows"])
        result = restore(self.target, self.bundle, windows_acl=True)
        self.assertEqual(1, result["rows"])
        self.assertEqual(1, self.target.restored)

    def test_backup_refuses_existing_bundle(self):
        self.create_backup()
        with self.assertRaises(FileExistsError):
            self.create_backup()

    def test_backup_rejects_non_staging_schema(self):
        self.source.database = "caremi"
        with self.assertRaises(RehearsalError):
            self.create_backup()
        self.assertFalse(self.bundle.exists())

    def test_changed_source_leaves_no_manifest(self):
        with patch.object(self.source, "counts", side_effect=[{"fixture": 1}, {"fixture": 2}]):
            with self.assertRaises(RehearsalError):
                self.create_backup()
        self.assertFalse((self.bundle / "manifest.json").exists())

    def test_tampered_dump_rejected_before_import(self):
        self.create_backup()
        (self.bundle / "database.sql").write_bytes(b"invalid")
        with self.assertRaises(RehearsalError):
            restore(self.target, self.bundle, windows_acl=True)
        self.assertEqual(0, self.target.restored)

    def test_nonempty_target_rejected(self):
        self.create_backup()
        self.target.rows = {"existing": 1}
        with self.assertRaises(RehearsalError):
            restore(self.target, self.bundle, windows_acl=True)
        self.assertEqual(0, self.target.restored)

    def test_matching_server_id_rejected(self):
        self.create_backup()
        self.target.server_id = self.source.server_id
        with self.assertRaises(RehearsalError):
            restore(self.target, self.bundle, windows_acl=True)
        self.assertEqual(0, self.target.restored)

    def test_enabled_events_rejected(self):
        self.create_backup()
        self.target.events = "ON"
        with self.assertRaises(RehearsalError):
            restore(self.target, self.bundle, windows_acl=True)
        self.assertEqual(0, self.target.restored)

    def test_non_loopback_target_rejected(self):
        self.create_backup()
        self.target.host = "remote.example.invalid"
        with self.assertRaises(RehearsalError):
            restore(self.target, self.bundle, windows_acl=True)
        self.assertEqual(0, self.target.restored)

    def test_bad_schema_identifier(self):
        for invalid in ["a;DROP", "a-b", "a`b", "", "a" * 65]:
            with self.subTest(invalid=invalid), self.assertRaises(RehearsalError):
                name(invalid)

    def test_client_option_file_blocks_unreviewed_options(self):
        path = self.root / "client.cnf"
        path.write_text("[client]\nuser=fixture\nforce=1\n")
        with self.assertRaises(RehearsalError):
            client_options(path, True)

    def test_mysql_dump_command_uses_safe_options(self):
        path = self.root / "client.cnf"
        path.write_text("[client]\nuser=fixture\npassword=synthetic\n")
        args = argparse.Namespace(flavor="mysql", database="caremi_stage_example", host="127.0.0.1",
                                  port=3306, timeout=30, options=path, windows_acl=True, client=None, dump_client=None)
        client = Client(args)
        with patch.object(client, "run") as run:
            client.dump(io.BytesIO())
            command = run.call_args.args[0]
        self.assertTrue(command[1].startswith("--defaults-file="))
        self.assertIn("--single-transaction", command)
        self.assertIn("--set-gtid-purged=OFF", command)
        self.assertIn("--skip-add-drop-table", command)
        self.assertNotIn("--databases", command)
        self.assertNotIn("synthetic", " ".join(command))


if __name__ == "__main__":
    unittest.main()
