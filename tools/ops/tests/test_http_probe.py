import argparse
import unittest

from http_probe import evaluate, NoRedirect, origin, percentile, summarize


HEADERS = {"Content-Type": "application/json; charset=utf-8", "Cache-Control": "no-store",
           "X-Content-Type-Options": "nosniff"}


class ProbeTests(unittest.TestCase):
    def test_healthy_readiness(self):
        self.assertTrue(evaluate(200, HEADERS, b'{"status":"healthy"}', "ready", "ready"))

    def test_degraded_not_ready_even_with_200(self):
        self.assertFalse(evaluate(200, HEADERS, b'{"status":"degraded"}', "ready", "ready"))

    def test_liveness(self):
        self.assertTrue(evaluate(200, HEADERS, b'{"status":"alive"}', "live", "ready"))

    def test_maintenance_retry_header_required(self):
        self.assertTrue(evaluate(503, {**HEADERS, "Retry-After": "60"}, b'{"status":"maintenance"}', "live", "maintenance"))
        self.assertFalse(evaluate(503, HEADERS, b'{"status":"maintenance"}', "ready", "maintenance"))

    def test_no_store_and_nosniff_required(self):
        for h in ("Cache-Control", "X-Content-Type-Options"):
            headers = {k: v for k, v in HEADERS.items() if k != h}
            self.assertFalse(evaluate(200, headers, b'{"status":"healthy"}', "ready", "ready"))

    def test_excessive_or_extra_response_rejected(self):
        self.assertFalse(evaluate(200, HEADERS, b'{"status":"healthy","internal":"detail"}', "ready", "ready"))
        self.assertFalse(evaluate(200, HEADERS, b"x" * 4097, "ready", "ready"))

    def test_url_policy(self):
        self.assertEqual("https://example.invalid/caremi", origin("https://example.invalid/caremi/"))
        for url in ("http://example.invalid", "https://user:pass@example.invalid", "https://example.invalid/?secret=x",
                    "https://example.invalid/#detail", "https://example.invalid:99999"):
            with self.subTest(url=url), self.assertRaises(argparse.ArgumentTypeError):
                origin(url)

    def test_redirect_refused(self):
        self.assertIsNone(NoRedirect().redirect_request(None, None, 302, "", {}, "https://example.invalid/"))

    def test_latency_threshold_and_failure(self):
        self.assertEqual(20, percentile([10, 20], 0.95))
        self.assertTrue(summarize([(True, 10), (True, 20)], 20)["passed"])
        self.assertFalse(summarize([(True, 10), (True, 20)], 19)["passed"])
        self.assertFalse(summarize([(True, 10), (False, 10)], 20)["passed"])


if __name__ == "__main__":
    unittest.main()
