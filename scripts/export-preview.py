"""Export the rendered WordPress theme as a static preview or production site.

The default is the private owner preview in ``dist``. Run with ``--production``
or ``PHINIX_EXPORT_MODE=production`` to create the public, indexable build in
``dist-production``. Start the documented local WordPress Playground first.
"""
import json
import os
import re
import sys
from html.parser import HTMLParser
from pathlib import Path
from shutil import copyfile, copytree, rmtree
from urllib.parse import quote, unquote, urlencode, urljoin, urlparse
from urllib.request import urlopen
from xml.etree import ElementTree

ROOT = Path(__file__).resolve().parent.parent
PRODUCTION = "--production" in sys.argv or os.environ.get("PHINIX_EXPORT_MODE", "preview").lower() == "production"
ORIGIN = os.environ.get("PHINIX_PREVIEW_ORIGIN", "http://127.0.0.1:9400").rstrip("/")
PREVIEW_URL = os.environ.get(
    "PHINIX_PREVIEW_URL",
    "https://phinix-media-vorschau.kevin1337pro.chatgpt.site",
).rstrip("/")
PUBLIC_URL = os.environ.get("PHINIX_PUBLIC_URL", "https://www.phinix.media").rstrip("/")
SITE_URL = PUBLIC_URL if PRODUCTION else PREVIEW_URL
DIST = ROOT / ("dist-production" if PRODUCTION else "dist")

# Domain verification belongs only on the public homepage, never on a preview.
verification = ""
if PRODUCTION and PUBLIC_URL in {"https://phinix.media", "https://www.phinix.media"}:
    verification_file = ROOT / ".local/business-profile-verification.txt"
    verification = os.environ.get("PHINIX_BUSINESS_PROFILE_VERIFICATION")
    if verification is None and verification_file.is_file():
        verification = verification_file.read_text().strip()
    if verification is None:
        # Keep the published homepage tag when rebuilding a fresh checkout.
        homepage = DIST / "index.html"
        head = homepage.read_text().split("</head>", 1)[0] if homepage.is_file() else ""
        previous = re.search(r'<meta name="business-profile-verification" content="([^"]+)">', head)
        verification = previous[1] if previous else ""
    if verification and not re.fullmatch(r"[A-Za-z0-9_-]+", verification):
        raise ValueError("Invalid business profile verification value")


def published_post_paths():
    """Use WordPress permalinks so new editorial posts survive the static export."""
    paths = []
    page = 1
    while True:
        params = urlencode({"rest_route": "/wp/v2/posts", "_fields": "link,content.protected", "status": "publish", "per_page": 100, "page": page})
        with urlopen(ORIGIN + "/?" + params, timeout=45) as response:
            records = json.load(response)
            pages = int(response.headers["X-WP-TotalPages"])
        for post in records:
            if post["content"].get("protected"):
                continue
            link = urlparse(post["link"])
            if link.netloc != urlparse(ORIGIN).netloc or link.query or ".." in Path(unquote(link.path)).parts:
                raise ValueError(f"Invalid public post permalink: {link.path}")
            paths.append(link.path)
        if page >= pages:
            return paths
        page += 1


assets = set()
service_slugs = json.loads((ROOT / "themes/phinix-media/content/seo-pages.json").read_text())
SIGNAGE_PATH = "/digital-signage/"
LEGACY_SIGNAGE_PATH = "/digitale-aussenwerbung-gladbeck-phinix-screens/"
fixed_slugs = ["impressum", "datenschutz", "news", SIGNAGE_PATH.strip("/"), *service_slugs]
catalog = json.loads((ROOT / "themes/phinix-media/content/stands/catalog.json").read_text())
fixed_slugs.extend(["nfc-aufsteller", *("nfc-aufsteller/" + model["id"] for model in catalog["models"])])
public_paths = list(dict.fromkeys(["/"] + [f"/{slug}/" for slug in fixed_slugs] + published_post_paths()))

if DIST.exists():
    rmtree(DIST)
DIST.mkdir(exist_ok=True)


def fetch(path, expect_404=False):
    try:
        with urlopen(ORIGIN + path, timeout=40) as response:
            if urlparse(response.geturl()).path.rstrip("/") != urlparse(path).path.rstrip("/"):
                raise ValueError(f"Unexpected redirect from {path} to {response.geturl()}")
            if expect_404:
                raise ValueError(f"Expected HTTP 404 for {path}")
            return response.read()
    except Exception as error:
        if expect_404 and getattr(error, "code", None) == 404:
            return error.read()
        raise


def make_absolute_metadata(html):
    """Keep document links relative while metadata uses the selected public host."""
    html = re.sub(
        r'(<meta\s+(?:property|name)="(?:og:(?:url|image)|twitter:image)"\s+content=")(/[^\"]*)',
        lambda match: match[1] + SITE_URL + match[2],
        html,
        flags=re.I,
    )
    return re.sub(
        r'(<script[^>]*id="phinix-structured-data"[^>]*>)(.*?)(</script>)',
        lambda match: match[1]
        + re.sub(
            r'("(?:url|@id|item|image|logo)":")/',
            r"\1" + SITE_URL + "/",
            match[2],
        )
        + match[3],
        html,
        flags=re.S,
    )


def export_page(path, destination, canonical_path=None, is_404=False):
    html = fetch(path, expect_404=is_404).decode("utf-8")
    assert "<html" in html and "<main" in html, "WordPress did not render a page"
    html = re.sub(
        r'<link\b(?![^>]*\bid="phinix-news-feed")[^>]*(?:rel=["\'](?:alternate|EditURI|https://api.w.org/|dns-prefetch)["\'])[^>]*>',
        "",
        html,
    )
    html = re.sub(r'<script\b[^>]*type="speculationrules"[^>]*>.*?</script>', "", html, flags=re.S)
    html = re.sub(
        r'<script\b[^>]*id="wp-emoji-settings"[^>]*>.*?</script>\s*<script\b[^>]*>.*?</script>',
        "",
        html,
        flags=re.S,
    )
    html = re.sub(
        r'<meta\b[^>]*name\s*=\s*(["\'])generator\1[^>]*>',
        "",
        html,
        flags=re.I,
    )
    # Download local public frontend dependencies only, never admin/API data.
    for match in re.findall(re.escape(ORIGIN) + r'/(?:wp-content|wp-includes)/[^\s"\'<>)]+', html):
        assets.add(match.replace("\\/", "/"))
    # JSON and inline CSS may use escaped forward slashes.
    html = html.replace(ORIGIN.replace("/", "\\/"), ORIGIN)
    html = html.replace(quote(ORIGIN, safe=""), quote(SITE_URL, safe=""))
    html = html.replace(ORIGIN, "")
    html = re.sub(r'<meta\b[^>]*name=["\']robots["\'][^>]*>', "", html, flags=re.I)
    html = re.sub(r'<link\b[^>]*rel=["\']canonical["\'][^>]*>', "", html, flags=re.I)
    html = re.sub(
        r'(<html\b[^>]*\blang\s*=\s*)["\'][^"\']*["\']',
        r'\1"de-DE"',
        html,
        count=1,
        flags=re.I,
    )
    if not re.search(r'<html\b[^>]*\blang\s*=', html, flags=re.I):
        html = re.sub(r'<html\b', '<html lang="de-DE"', html, count=1, flags=re.I)
    html = make_absolute_metadata(html)
    if PRODUCTION and canonical_path == "/":
        # Only the production Docker stack provides the same-origin reviews API.
        html = html.replace(" data-reviews>", ' data-reviews data-review-feed="/api/google-reviews">', 1)
    if verification and canonical_path == "/":
        anchor = '<meta charset="UTF-8" />'
        if html.count(anchor) != 1 or 'name="business-profile-verification"' in html:
            raise ValueError("Check the homepage head before adding domain verification")
        tag = f'<meta name="business-profile-verification" content="{verification}">'
        html = html.replace(anchor, anchor + "\n\t" + tag, 1)
    head_parts = []
    if PRODUCTION and not is_404:
        assert canonical_path is not None
        head_parts.extend(
            [
                f'<link rel="canonical" href="{PUBLIC_URL}{canonical_path}">',
                '<meta name="robots" content="index,follow,max-image-preview:large">',
            ]
        )
    else:
        head_parts.append('<meta name="robots" content="noindex,follow">')
    html = html.replace("</head>", "\n".join(head_parts) + "\n</head>")
    html = re.sub(r"[ \t]+(?=\r?$)", "", html, flags=re.M)
    output = DIST / destination
    output.parent.mkdir(parents=True, exist_ok=True)
    output.write_text(html)


for path in public_paths:
    export_page(path, Path(unquote(path).strip("/")) / "index.html", path)
export_page("/?p=999999", "404.html", is_404=True)

# Static hosts without Nginx still need to resolve old bookmarks. Preserve the
# query and fragment, with an immediate HTML redirect for browsers without JS.
legacy_page = DIST / LEGACY_SIGNAGE_PATH.strip("/") / "index.html"
legacy_page.parent.mkdir(exist_ok=True)
legacy_page.write_text(f"""<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<title>Digital Signage – PHINIX.MEDIA</title>
<link rel="canonical" href="{SITE_URL}{SIGNAGE_PATH}">
<script>location.replace("{SIGNAGE_PATH}" + location.search + location.hash)</script>
<meta http-equiv="refresh" content="0;url={SIGNAGE_PATH}">
</head>
<body><a href="{SIGNAGE_PATH}">Weiter zu Digital Signage</a></body>
</html>
""")

# Publish the same public News feed as WordPress, with absolute destination URLs.
feed_path = "/news/feed.xml"
atom_ns = "http://www.w3.org/2005/Atom"
ElementTree.register_namespace("atom", atom_ns)
feed = ElementTree.fromstring(fetch(feed_path))
channel = feed.find("channel")
assert feed.tag == "rss" and channel is not None, "Invalid News feed"
self_link = channel.find(f"{{{atom_ns}}}link[@rel='self']")
assert self_link is not None and self_link.get("href") == ORIGIN + feed_path
self_link.set("href", SITE_URL + feed_path)
for element in [channel.find("link"), *channel.findall("item/link"), *channel.findall("item/guid")]:
    assert element is not None and element.text
    target = urlparse(element.text)
    assert target.netloc == urlparse(ORIGIN).netloc and target.path in public_paths, target
    element.text = SITE_URL + target.path
ElementTree.ElementTree(feed).write(DIST / feed_path.lstrip("/"), encoding="utf-8", xml_declaration=True)

class SitemapImages(HTMLParser):
    """Collect original, described images from the rendered page's main content."""
    def __init__(self, page_url):
        super().__init__()
        self.page_url = page_url
        self.in_main = False
        self.urls = {}

    def handle_starttag(self, tag, attrs):
        if tag == "main":
            self.in_main = True
        if self.in_main and tag == "img":
            attrs = dict(attrs)
            if not (attrs.get("alt") or "").strip() or not attrs.get("src"):
                return
            image = urlparse(urljoin(self.page_url, attrs["src"]))
            if image.netloc == urlparse(self.page_url).netloc and Path(image.path).suffix.lower() in {".webp", ".jpg", ".jpeg", ".png", ".avif"}:
                self.urls[image.geturl()] = None

    def handle_endtag(self, tag):
        if tag == "main":
            self.in_main = False


if PRODUCTION:
    (DIST / "robots.txt").write_text(
        "User-agent: *\nAllow: /\n\n" f"Sitemap: {PUBLIC_URL}/sitemap.xml\n"
    )
    image_ns = "http://www.google.com/schemas/sitemap-image/1.1"
    ElementTree.register_namespace("image", image_ns)
    urlset = ElementTree.Element("urlset", xmlns="http://www.sitemaps.org/schemas/sitemap/0.9")
    for path in public_paths:
        url = ElementTree.SubElement(urlset, "url")
        ElementTree.SubElement(url, "loc").text = PUBLIC_URL + path
        images = SitemapImages(PUBLIC_URL + path)
        images.feed((DIST / unquote(path).strip("/") / "index.html").read_text())
        for image_url in images.urls:
            image = ElementTree.SubElement(url, f"{{{image_ns}}}image")
            ElementTree.SubElement(image, f"{{{image_ns}}}loc").text = image_url
    ElementTree.ElementTree(urlset).write(DIST / "sitemap.xml", encoding="unicode", xml_declaration=True)
else:
    (DIST / "robots.txt").write_text("User-agent: *\nDisallow: /\n")

# Theme assets are original source files; retain all local fonts and their license.
copytree(
    ROOT / "themes/phinix-media/assets",
    DIST / "wp-content/themes/phinix-media/assets",
    dirs_exist_ok=True,
    copy_function=copyfile,
)
# Clients that look up /favicon.ico without first reading the page head.
copyfile(ROOT / "themes/phinix-media/assets/icons/favicon.ico", DIST / "favicon.ico")
for url in sorted(assets):
    parsed = urlparse(url)
    target = DIST / unquote(parsed.path).lstrip("/")
    if target.exists():
        continue
    if ".." in Path(parsed.path).parts:
        raise ValueError("Unsafe path")
    target.parent.mkdir(parents=True, exist_ok=True)
    target.write_bytes(fetch(parsed.path + ("?" + parsed.query if parsed.query else "")))

# Safety: no local origins, PHP or personal planning documents are published.
for file in DIST.rglob("*.html"):
    source = file.read_text()
    assert ORIGIN not in source, f"Local URL remains: {file}"
    if PRODUCTION:
        assert PREVIEW_URL not in source, f"Preview URL remains: {file}"
assert not list(DIST.rglob("*.php"))
assert not [file for file in DIST.rglob("*") if file.is_file() and file.stat().st_size == 0], "Zero-byte file in export"
print(
    f"Exported {len(list(DIST.rglob('*')))} files/directories "
    f"to {DIST} ({'production' if PRODUCTION else 'preview'})"
)
