"""One-time owner sign-in on a trusted desktop. Not included in the Docker image."""
import argparse
from base64 import urlsafe_b64encode
from hashlib import sha256
from http.client import HTTPException
from http.server import BaseHTTPRequestHandler, HTTPServer
import json
import os
from pathlib import Path
import secrets
import time
from urllib.error import HTTPError
from urllib.parse import parse_qs, urlencode, urlsplit
import webbrowser

from server import TOKEN_URL, google, review_url


PLACE = "ChIJETCcQhF2La4RFCub5MHtUMQ"
OUTPUT = Path.home() / ".phinix-google-reviews.env"
ACCOUNTS = "https://mybusinessaccountmanagement.googleapis.com/v1/accounts"
BUSINESS = "https://mybusinessbusinessinformation.googleapis.com/v1"


class Callback(BaseHTTPRequestHandler):
    def log_message(self, *args):
        pass  # The query string contains the authorization code.

    def do_GET(self):
        params = parse_qs(urlsplit(self.path).query)
        if not secrets.compare_digest(params.get("state", [""])[0].encode(), self.server.state.encode()):
            self.send_error(400)
            return
        self.server.code = params.get("code", [""])[0]
        self.send_response(200)
        self.send_header("Content-Type", "text/plain; charset=utf-8")
        self.send_header("Cache-Control", "no-store")
        self.send_header("Referrer-Policy", "no-referrer")
        self.end_headers()
        self.wfile.write(b"Bitte dieses Fenster schliessen und zum Terminal wechseln.")


def authorize(client):
    verifier = secrets.token_urlsafe(48)
    challenge = urlsafe_b64encode(sha256(verifier.encode()).digest()).decode().rstrip("=")
    with HTTPServer(("127.0.0.1", 0), Callback) as listener:
        listener.state = secrets.token_urlsafe(32)
        listener.code = None
        redirect = f"http://127.0.0.1:{listener.server_port}/"
        query = urlencode({
            "client_id": client["client_id"], "redirect_uri": redirect,
            "scope": "https://www.googleapis.com/auth/business.manage",
            "access_type": "offline", "response_type": "code", "prompt": "consent",
            "code_challenge": challenge, "code_challenge_method": "S256", "state": listener.state,
        })
        if not webbrowser.open("https://accounts.google.com/o/oauth2/v2/auth?" + query):
            raise SystemExit("Kein Systembrowser verfügbar.")
        deadline = time.monotonic() + 300
        while listener.code is None and time.monotonic() < deadline:
            listener.timeout = max(0, deadline - time.monotonic())
            listener.handle_request()
        if not listener.code:
            raise SystemExit("Anmeldung abgebrochen oder Zeit abgelaufen.")
    return google(TOKEN_URL, form={
        "grant_type": "authorization_code", "code": listener.code, "code_verifier": verifier,
        "client_id": client["client_id"], "client_secret": client["client_secret"],
        "redirect_uri": redirect,
    })


def pages(url, field, token, **query):
    while True:
        response = google(url + "?" + urlencode(query), token=token)
        yield from response.get(field, [])
        if not response.get("nextPageToken"):
            break
        query["pageToken"] = response["nextPageToken"]


def find_profile(token):
    # A manager can have other clients. Never auto-select the first result.
    for account in pages(ACCOUNTS, "accounts", token, pageSize=20):
        resource = account["name"]
        url = f"{BUSINESS}/{resource}/locations"
        for item in pages(url, "locations", token, readMask="name,metadata", pageSize=100):
            if item.get("metadata", {}).get("placeId") == PLACE:
                account_id = resource.removeprefix("accounts/")
                location_id = item["name"].removeprefix("locations/")
                google(review_url(account_id, location_id), token=token)  # Verify access.
                return account_id, location_id
    raise SystemExit("PHINIX.MEDIA nicht gefunden. Inhaberkonto und Maps-Place-ID prüfen.")


def save(path, values):
    if any(not v or any(c in v for c in "'\r\n\\") for v in values.values()):
        raise ValueError("Invalid dotenv value")
    with open(path, "x", encoding="utf-8", opener=lambda name, flags: os.open(name, flags, 0o600)) as f:
        for name, value in values.items():
            f.write(f"PHINIX_GBP_{name}='{value}'\n")


def main():
    parser = argparse.ArgumentParser(description="PHINIX.MEDIA mit dem eigenen Google-Profil verbinden")
    parser.add_argument("client_json", type=Path, help="OAuth-Client für Desktop-App")
    source = parser.parse_args().client_json.expanduser().resolve()
    repo = Path(__file__).resolve().parents[2]
    if repo in source.parents or repo in OUTPUT.resolve().parents:
        raise SystemExit("Beide Dateien müssen außerhalb des Projekts liegen.")
    if OUTPUT.exists():
        raise SystemExit(f"{OUTPUT} existiert bereits. Bitte zuerst sicher verschieben.")
    client = json.loads(source.read_text(encoding="utf-8"))["installed"]
    print("Im Browser mit dem Inhaberkonto von PHINIX.MEDIA anmelden.")
    auth = authorize(client)
    account, location = find_profile(auth["access_token"])
    save(OUTPUT, {"CLIENT_ID": client["client_id"], "CLIENT_SECRET": client["client_secret"],
                  "REFRESH_TOKEN": auth["refresh_token"], "ACCOUNT_ID": account,
                  "LOCATION_ID": location})
    print(f"Google-Zugriff geprüft. Vertrauliche Einstellungen liegen in {OUTPUT}.")


if __name__ == "__main__":
    try:
        main()
    except HTTPError as error:
        raise SystemExit(f"Google meldet HTTP {error.code}. API-Freigabe und Profilrechte prüfen.")
    except (OSError, HTTPException, ValueError, KeyError, TypeError, AttributeError):
        raise SystemExit("Einrichtung fehlgeschlagen. Desktop-Client, Google-Zugriff und Dateien prüfen.")
