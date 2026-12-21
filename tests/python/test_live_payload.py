"""expand_live_payload(): gebündelte (Firmware >= 1.4.0) und einzelne Live-Nachrichten."""
import os
import sys
import unittest
from datetime import datetime, timedelta, timezone

for k in ("MQTT_HOST", "DB_HOST", "DB_USER", "DB_PASSWORD", "DB_NAME"):
    os.environ.setdefault(k, "x")
sys.path.insert(0, os.path.join(os.path.dirname(__file__), "..", "..", "mqtt-subscriber"))
from main import expand_live_payload  # noqa: E402

NOW = datetime(2026, 12, 21, 12, 0, 0, tzinfo=timezone.utc)


class ExpandLivePayload(unittest.TestCase):
    def test_single_legacy(self):
        p = {"pp": 1200, "pm": 0, "ep": 5, "em": 6, "znr": "1"}
        self.assertEqual(expand_live_payload(p, NOW), [(NOW, p)])

    def test_batch(self):
        out = expand_live_payload({"znr": "1", "s": [[30, 100, 0, 7, 8], [0, 200, 5, 9, 9]]}, NOW)
        self.assertEqual(len(out), 2)
        self.assertEqual(out[0][0], NOW - timedelta(seconds=30))
        self.assertEqual(out[0][1], {"pp": 100, "pm": 0, "ep": 7, "em": 8, "znr": "1"})
        self.assertEqual(out[1][0], NOW)

    def test_broken_rows_skipped(self):
        p = {"znr": "1", "s": [[1, 2, 3], "x", [-5, 1, 1, 1, 1], [1, "a", 1, 1, 1], [99999, 1, 1, 1, 1], [3, 1, 1, 1, 1]]}
        out = expand_live_payload(p, NOW)
        self.assertEqual([t for t, _ in out], [NOW - timedelta(seconds=3)])

    def test_empty_batch(self):
        self.assertEqual(expand_live_payload({"znr": "1", "s": None}, NOW), [])


if __name__ == "__main__":
    unittest.main()
