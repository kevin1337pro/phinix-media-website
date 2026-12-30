"""Read-only Google Business Profile feed for one site. No visitor data goes to Google."""
from datetime import datetime, timezone
from http.client import HTTPException
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
import json
import os
import re
import threading
import time
from urllib.parse import urlencode
from urllib.request import HTTPRedirectHandler, Request, build_opener


TOKEN_URL = "https://oauth2.googleapis.com/token"
FIELDS = ("CLIENT_ID", "CLIENT_SECRET", "REFRESH_TOKEN", "ACCOUNT_ID", "LOCATION_ID")
STARS = {"ONE": 1, "TWO": 2, "THREE": 3, "FOUR": 4, "FIVE": 5}
PAGE_SIZE = 10
TTL = 300


class NoRedirect(HTTPRedirectHandler):
    def redirect_request(self, *args):
        return None  # Never forward credentials to a redirect target.


def google(url, *, form=None, token=None):
    data = urlencode(form).encode() if form else None
    headers = {"Authorization": "Bearer " + token} if token else {}
    with build_opener(NoRedirect).open(Request(url, data, headers), timeout=3) as response:
        return json.loads(response.read(1024 * 1024))


def review_url(account, location):
    if not all(re.fullmatch("[0-9]+", value) for value in (account, location)):
        raise ValueError("Invalid resource ID")
    query = urlencode({"pageSize": PAGE_SIZE, "orderBy": "updateTime desc"})
    return f"https://mybusiness.googleapis.com/v4/accounts/{account}/locations/{location}/reviews?{query}"


def public_review(review):
    # Only public fields. In particular, never send profile photos, resources,
    # account IDs or the owner's reply URL to site visitors.
    reviewer = review.get("reviewer", {})
    name = None if reviewer.get("isAnonymous") else reviewer.get("displayName")
    return {"name": name or "Anonym", "stars": STARS[review["starRating"]],
            "text": review.get("comment", ""), "date": review["createTime"]}


def fetch(config):
    url = review_url(config["ACCOUNT_ID"], config["LOCATION_ID"])
    oauth = google(TOKEN_URL, form={
        "grant_type": "refresh_token",
        "client_id": config["CLIENT_ID"],
        "client_secret": config["CLIENT_SECRET"],
        "refresh_token": config["REFRESH_TOKEN"],
    })
    result = google(url, token=oauth["access_token"])
    # Google's aggregate covers all ratings, not just the first page.
    reviews = [public_review(row) for row in result.get("reviews", [])[:PAGE_SIZE]]
    count = result.get("totalReviewCount", 0)
    rating = result.get("averageRating", 0)
    if (not isinstance(count, int) or count < len(reviews)
            or (count and (not reviews or not 1 <= rating <= 5))
            or (not count and rating != 0)):
        raise ValueError("Invalid ratings")
    now = datetime.now(timezone.utc).strftime("%Y-%m-%dT%H:%M:%SZ")
    return json.dumps({"averageRating": rating, "totalReviewCount": count,
                       "fetchedAt": now, "reviews": reviews}, ensure_ascii=False).encode()


class Feed:
    """One demand-driven update per five minutes across all browsers."""

    def __init__(self):
        self.lock = threading.Lock()
        self.until = 0
        self.body = None

    def read(self):
        config = {key: os.getenv("PHINIX_GBP_" + key, "").strip() for key in FIELDS}
        if not any(config.values()):
            return 204, b""
        if not all(config.values()):
            return 503, b"{}"
        with self.lock:
            if time.monotonic() >= self.until:
                try:
                    self.body = fetch(config)
                except (OSError, HTTPException, ValueError, KeyError, TypeError, AttributeError):
                    # Never log OAuth details, Google responses or review data.
                    self.body = None
                self.until = time.monotonic() + (TTL if self.body else 60)
            return (200, self.body) if self.body else (503, b"{}")


class Handler(BaseHTTPRequestHandler):
    feed = Feed()

    def log_message(self, *args):
        pass

    def do_GET(self):
        if self.path == "/healthz":
            status, body = 200, b"{}"
        elif self.path == "/api/google-reviews":
            status, body = self.feed.read()
        else:
            status, body = 404, b"{}"
        self.send_response(status)
        self.send_header("Cache-Control", "no-store")
        self.send_header("X-Content-Type-Options", "nosniff")
        if status != 204:
            self.send_header("Content-Type", "application/json; charset=utf-8")
            self.send_header("Content-Length", str(len(body)))
        self.end_headers()
        if body:
            self.wfile.write(body)


class Server(ThreadingHTTPServer):
    def service_actions(self):
        # Discard expired reviews even if nobody revisits the site.
        feed = self.RequestHandlerClass.feed
        if feed.body and time.monotonic() >= feed.until:
            with feed.lock:
                if time.monotonic() >= feed.until:
                    feed.body = None


if __name__ == "__main__":
    Server(("0.0.0.0", 8081), Handler).serve_forever()
