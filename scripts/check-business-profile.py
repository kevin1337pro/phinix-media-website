"""Compare the public homepage tags against this release without printing the values."""
from html.parser import HTMLParser
from pathlib import Path
from urllib.error import URLError
from urllib.parse import urlsplit
from urllib.request import urlopen


HOSTS = ("phinix.media", "www.phinix.media")
HOME = Path(__file__).resolve().parents[1] / "dist-production" / "index.html"


class VerificationTag(HTMLParser):
    def __init__(self):
        super().__init__()
        self.in_head = False
        self.tags = []

    def handle_starttag(self, tag, attrs):
        if tag == "head":
            self.in_head = True
        if tag == "meta" and dict(attrs).get("name") == "business-profile-verification":
            self.tags.append(dict(attrs).get("content") if self.in_head else None)

    def handle_endtag(self, tag):
        if tag == "head":
            self.in_head = False


def tag_in(html):
    parser = VerificationTag()
    parser.feed(html)
    if len(parser.tags) != 1 or not parser.tags[0]:
        raise ValueError("Genau ein Verifizierungstag im HTML-Kopf erforderlich.")
    return parser.tags[0]


def check():
    expected = tag_in(HOME.read_text(encoding="utf-8"))
    ok = True
    for host in HOSTS:
        try:
            with urlopen(f"https://{host}/", timeout=15) as result:
                final = urlsplit(result.url)
                if final.scheme != "https" or final.hostname not in HOSTS or final.path != "/":
                    raise ValueError("Unerwartete Weiterleitung.")
                if tag_in(result.read().decode("utf-8")) != expected:
                    raise ValueError("Öffentlicher Tag weicht vom Produktionspaket ab.")
            print(host, "OK – der Tag stimmt mit dem Produktionspaket überein.")
        except (URLError, OSError, ValueError) as error:
            print(host, "–", error)
            ok = False
    return ok


if __name__ == "__main__":
    raise SystemExit(0 if check() else 1)
