#!/usr/bin/env python3
"""Small, bounded HTTPS readiness/latency probe for authorized staging."""
import argparse
from concurrent.futures import ThreadPoolExecutor
import json
from http.client import HTTPException
import math
import ssl
import sys
import time
from urllib.error import HTTPError, URLError
from urllib.parse import urlsplit
from urllib.request import build_opener, HTTPRedirectHandler, HTTPSHandler, ProxyHandler, Request

MAX_BODY = 4096


class NoRedirect(HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        return None


def origin(value):
    try:
        parts = urlsplit(value)
        if (parts.scheme != "https" or not parts.hostname or parts.username is not None
                or parts.password is not None or "?" in value or "#" in value
                or any(ord(c) <= 32 or ord(c) == 127 for c in value) or "\\" in value
                or parts.port == 0):
            raise ValueError
        return value.rstrip("/")
    except ValueError:
        raise argparse.ArgumentTypeError("Supply a trusted HTTPS base URL without credentials, query or fragment.") from None


def evaluate(code, headers, body, endpoint, mode):
    if len(body) > MAX_BODY:
        return False
    if mode == "maintenance":
        expected, status = 503, "maintenance"
        retry = headers.get("Retry-After", "")
        if not retry.isdigit() or len(retry) > 5 or not 1 <= int(retry) <= 86400:
            return False
    else:
        expected, status = 200, "alive" if endpoint == "live" else "healthy"
    if code != expected or "no-store" not in [x.strip().lower() for x in headers.get("Cache-Control", "").split(",")]:
        return False
    if headers.get("X-Content-Type-Options", "").lower() != "nosniff":
        return False
    if headers.get("Content-Type", "").split(";")[0].strip().lower() != "application/json":
        return False
    try:
        return json.loads(body) == {"status": status}
    except (ValueError, UnicodeError):
        return False


def request_once(base, endpoint, mode, timeout):
    start = time.monotonic()
    ok = False
    # No proxy inheritance, no redirect, no disabled TLS verification, no credentials.
    try:
        opener = build_opener(ProxyHandler({}), NoRedirect(), HTTPSHandler(context=ssl.create_default_context()))
        req = Request(base + "/health/" + endpoint, headers={"Accept": "application/json"}, method="GET")
        try:
            response = opener.open(req, timeout=timeout)
        except HTTPError as error:
            response = error
        with response:
            ok = evaluate(response.code, response.headers, response.read(MAX_BODY + 1), endpoint, mode)
    except (OSError, URLError, ValueError, HTTPException):
        pass
    return ok, (time.monotonic() - start) * 1000


def percentile(samples, fraction):
    ordered = sorted(samples)
    return ordered[max(0, math.ceil(len(ordered) * fraction) - 1)]


def summarize(samples, p95_limit):
    latencies = [elapsed for _, elapsed in samples]
    failures = sum(not ok for ok, _ in samples)
    p95 = percentile(latencies, 0.95)
    return {"requests": len(samples), "failures": failures,
            "p50_ms": round(percentile(latencies, 0.5), 2), "p95_ms": round(p95, 2),
            "max_ms": round(max(latencies), 2), "passed": failures == 0 and p95 <= p95_limit}


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--base-url", type=origin, required=True)
    parser.add_argument("--mode", choices=["ready", "maintenance"], default="ready")
    parser.add_argument("--count", type=int, default=1, help="requests per endpoint, max 50")
    parser.add_argument("--concurrency", type=int, default=1, help="max 4 concurrent requests")
    parser.add_argument("--timeout", type=float, default=5)
    parser.add_argument("--p95-limit-ms", type=float, default=1500)
    parser.add_argument("--staging-only", required=True, action="store_true")
    args = parser.parse_args()
    if not 1 <= args.count <= 50 or not 1 <= args.concurrency <= 4 or not 0.1 <= args.timeout <= 15 or not 1 <= args.p95_limit_ms <= 60000:
        parser.error("Invalid bounded probe settings.")
    if args.mode == "maintenance" and (args.count != 1 or args.concurrency != 1):
        parser.error("Maintenance verification must be single request per endpoint.")
    passed = True
    with ThreadPoolExecutor(max_workers=args.concurrency) as pool:
        for endpoint in ("live", "ready"):
            samples = list(pool.map(lambda _: request_once(args.base_url, endpoint, args.mode, args.timeout), range(args.count)))
            result = summarize(samples, args.p95_limit_ms)
            print(json.dumps({"endpoint": endpoint, **result}, sort_keys=True))
            passed = passed and result["passed"]
    return 0 if passed else 1


if __name__ == "__main__":
    sys.exit(main())
