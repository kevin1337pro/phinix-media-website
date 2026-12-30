"""Offline behavior checks. No real credentials or external network needed."""
from concurrent.futures import ThreadPoolExecutor
from http.client import HTTPConnection
import json
import os
from pathlib import Path
import tempfile
import threading
import unittest
from unittest.mock import patch
from urllib.parse import parse_qs, urlencode, urlsplit

import server
import setup_google


CONFIG = {"PHINIX_GBP_" + name: str(i + 100) for i, name in enumerate(server.FIELDS)}
SAMPLE = {
    "totalReviewCount": 17, "averageRating": 4.8, "nextPageToken": "private",
    "reviews": [
        {"starRating": "FOUR", "comment": "Grüße <b>!</b>", "createTime": "2026-05-01T10:31:53Z",
         "reviewer": {"displayName": "André", "profilePhotoUrl": "private"}, "name": "private"},
        {"starRating": "TWO", "createTime": "2026-03-01T10:33:53Z", "reviewReplyUrl": "private",
         "reviewer": {"displayName": "private", "isAnonymous": True}},
    ],
}


@patch.dict(os.environ, CONFIG, clear=True)
class FeedTests(unittest.TestCase):
    @patch("server.google")
    def test_inactive_and_untrusted_configuration(self, google):
        with patch.dict(os.environ, {}, clear=True):
            self.assertEqual(server.Feed().read(), (204, b""))
        for bad_id in ("", "123?token=sample", "3/other"):
            with patch.dict(os.environ, PHINIX_GBP_ACCOUNT_ID=bad_id):
                self.assertEqual(server.Feed().read(), (503, b"{}"))
        google.assert_not_called()

    @patch("server.google")
    def test_auth_order_public_fields_and_expiry(self, google):
        google.side_effect = [{"access_token": "private"}, SAMPLE,
                              {"access_token": "new"}, {"totalReviewCount": 0}]
        feed = server.Feed()
        with patch("server.time.monotonic", return_value=200) as clock:
            status, body = feed.read()
            self.assertEqual(status, 200)
            self.assertNotIn(b"private", body)
            self.assertEqual(google.call_args_list[0].kwargs["form"]["grant_type"], "refresh_token")
            self.assertEqual(google.call_args.args[0],
                             "https://mybusiness.googleapis.com/v4/accounts/103/locations/104/"
                             "reviews?pageSize=10&orderBy=updateTime+desc")
            self.assertEqual(google.call_args.kwargs["token"], "private")
            data = json.loads(body)
            self.assertEqual(data["averageRating"], 4.8)
            self.assertEqual(data["totalReviewCount"], 17)
            self.assertEqual(data["reviews"], [
                {"stars": 4, "name": "André", "text": "Grüße <b>!</b>", "date": "2026-05-01T10:31:53Z"},
                {"stars": 2, "name": "Anonym", "text": "", "date": "2026-03-01T10:33:53Z"},
            ])
            clock.return_value += 299
            self.assertEqual(feed.read(), (200, body))
            clock.return_value += 1
            self.assertEqual(json.loads(feed.read()[1])["reviews"], [])
            self.assertEqual(google.call_count, 4)

    @patch("server.google", side_effect=TimeoutError("secret"))
    def test_upstream_error_and_backoff(self, google):
        feed = server.Feed()
        self.assertEqual(feed.read(), (503, b"{}"))
        self.assertEqual(feed.read(), (503, b"{}"))
        google.assert_called_once()

    @patch("server.google", side_effect=[{"access_token": "test"}, SAMPLE])
    def test_parallel_readers(self, google):
        feed = server.Feed()
        with ThreadPoolExecutor(5) as pool:
            responses = list(pool.map(lambda _: feed.read(), range(10)))
        self.assertEqual(google.call_count, 2)
        self.assertEqual({s for s, body in responses}, {200})

    def test_local_routes(self):
        with patch.dict(os.environ, {}, clear=True), server.Server(("127.0.0.1", 0), server.Handler) as http:
            thread = threading.Thread(target=http.serve_forever, args=(.01,), daemon=True)
            thread.start()
            try:
                for path, status in (("/healthz", 200), ("/api/google-reviews", 204), ("/tmp", 404)):
                    client = HTTPConnection(*http.server_address, timeout=1)
                    client.request("GET", path)
                    response = client.getresponse()
                    self.assertEqual(response.status, status)
                    self.assertEqual(response.getheader("Cache-Control"), "no-store")
                    response.read()
                    client.close()
            finally:
                http.shutdown()
                thread.join()


class SetupTests(unittest.TestCase):
    @patch("setup_google.google")
    def test_only_exact_profile_across_pages(self, google):
        google.side_effect = [
            {"accounts": [{"name": "accounts/19"}]},
            {"locations": [{"name": "locations/20", "metadata": {"placeId": "other"}}],
             "nextPageToken": "page2"},
            {"locations": [{"name": "locations/30", "metadata": {"placeId": setup_google.PLACE}}]},
            SAMPLE,
        ]
        self.assertEqual(setup_google.find_profile("test"), ("19", "30"))
        self.assertIn("pageToken=page2", google.call_args_list[2].args[0])
        self.assertIn("/accounts/19/locations/30/reviews", google.call_args.args[0])

    @patch("setup_google.google", return_value={"access_token": "test"})
    @patch("setup_google.webbrowser.open")
    def test_loopback_state_and_code_exchange(self, browser, google):
        def simulate_login(url):
            params = parse_qs(urlsplit(url).query)
            redirect = urlsplit(params["redirect_uri"][0])
            self.assertEqual(redirect.hostname, "127.0.0.1")
            self.assertEqual(params["code_challenge_method"], ["S256"])

            def redirect_browser():
                for state, code in (("bad-state", "ignore"), (params["state"][0], "accept")):
                    client = HTTPConnection("127.0.0.1", redirect.port, timeout=1)
                    client.request("GET", "/?" + urlencode({"state": state, "code": code}))
                    client.getresponse().read()
                    client.close()

            threading.Thread(target=redirect_browser, daemon=True).start()
            return True

        browser.side_effect = simulate_login
        setup_google.authorize({"client_id": "test", "client_secret": "local"})
        self.assertEqual(google.call_args.kwargs["form"]["code"], "accept")

    def test_private_export_and_no_overwrite(self):
        with tempfile.TemporaryDirectory(dir=Path(__file__).parent) as tmp:
            output = Path(tmp) / "settings"
            setup_google.save(output, {"CLIENT_ID": "local"})
            self.assertEqual(output.stat().st_mode & 0o777, 0o600)
            self.assertEqual(output.read_text(), "PHINIX_GBP_CLIENT_ID='local'\n")
            with self.assertRaises(FileExistsError):
                setup_google.save(output, {"CLIENT_ID": "other"})
            with self.assertRaises(ValueError):
                setup_google.save(output, {"CLIENT_ID": "bad\ninjection"})


if __name__ == "__main__":
    unittest.main()
