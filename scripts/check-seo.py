"""Integration checks against rendered WordPress or either static export."""
import hashlib
import json
import os
import re
import sys
from datetime import date, datetime
from email.utils import parsedate_to_datetime
from functools import lru_cache
from html.parser import HTMLParser
from pathlib import Path
from urllib.error import HTTPError
from urllib.parse import parse_qs, urlparse
from urllib.request import HTTPRedirectHandler, build_opener, urlopen
from xml.etree import ElementTree

ROOT = Path(__file__).resolve().parent.parent
ORIGIN = os.environ.get("PHINIX_PREVIEW_ORIGIN", "http://127.0.0.1:9402").rstrip("/")
PREVIEW_URL = os.environ.get(
    "PHINIX_PREVIEW_URL",
    "https://phinix-media-vorschau.kevin1337pro.chatgpt.site",
).rstrip("/")
PUBLIC_URL = os.environ.get("PHINIX_PUBLIC_URL", "https://www.phinix.media").rstrip("/")
PRODUCTION = "--production" in sys.argv or "--static-production" in sys.argv
STATIC = "--static" in sys.argv or PRODUCTION
STATIC_ROOT = ROOT / ("dist-production" if PRODUCTION else "dist")
EXPECT_NOINDEX = not PRODUCTION and (STATIC or os.environ.get("PHINIX_EXPECT_NOINDEX", "1") != "0")
EXPECTED_BASE = PUBLIC_URL if PRODUCTION else (PREVIEW_URL if STATIC else ORIGIN)

PAGES = json.loads((ROOT / "themes/phinix-media/content/seo-pages.json").read_text())
LEGACY_SIGNAGE_PATH = "/digitale-aussenwerbung-gladbeck-phinix-screens/"
SIGNAGE_PATH = "/digital-signage/"
ECHO_SLUG = "echo-3-meshes-iphone-3d-scan"
ECHO_TITLE = "Echo-3 und Meshes – welches Haus passt zu uns?"
ECHO_PUBLISHED = datetime(2026, 12, 7, 10, 0)
ECHO_IMAGE = "/wp-content/themes/phinix-media/assets/images/articles/echo-3-hausbesichtigung.webp"
NFC_SLUG = "nfc-google-bewertungen"
NFC_URL = "/nfc-aufsteller/"
CATALOG = json.loads((ROOT / "themes/phinix-media/content/stands/catalog.json").read_text())
NFC_MODELS = ["nfc-aufsteller/" + model["id"] for model in CATALOG["models"]]
NFC_IMAGE = "/wp-content/themes/phinix-media/assets/images/articles/nfc-aufsteller-google.webp"
ARROW_GLYPH = re.compile(r"[\u2190-\u21ff\u2794-\u27be\u27f0-\u27ff]")
ARTICLES = {
    NFC_SLUG: "BlogPosting",
    ECHO_SLUG: "BlogPosting",
    "digital-signage": "Article",
    "impressum-pruefen-website-check": "BlogPosting",
    "virtuelle-rundgaenge-branchen": "BlogPosting",
    "markenidentitaet-wiedererkennung": "BlogPosting",
}
SERVICE_AREA = {"Gelsenkirchen", "Gladbeck", "Bottrop", "Dorsten", "Bochum"}
LEGAL = ["impressum", "datenschutz"]
SLUGS = ["", "news", "nfc-aufsteller", *NFC_MODELS] + LEGAL + list(PAGES) + list(ARTICLES)
PUBLIC_PATHS = ["/" + slug + ("/" if slug else "") for slug in SLUGS]
# Default destinations used by the repository's WordPress blueprint and its exports.
SOCIAL_PROFILES = {
    "twitter": "https://x.com/realgoat31337",
    "instagram": "https://www.instagram.com/phinix.media/",
    "whatsapp": "https://wa.me/4917655376651",
    "facebook": "https://www.facebook.com/share/1Fh4tE9sjM/?mibextid=wwXIfr",
    "linkedin": "https://www.linkedin.com/in/kevin-stumpe-18a31926b",
}
JANINE_PROFILES = {
    "whatsapp": "https://wa.me/4915755449902",
    "twitter": "https://x.com/MiVidaLoca8896",
    "instagram": "https://www.instagram.com/janinemachmueller/",
    "facebook": "https://www.facebook.com/profile.php?id=61596732124112",
    "linkedin": "https://www.linkedin.com/in/janine-machmueller-3234aa405/",
}
KEVIN_PROFILES = {
    "twitter": "https://x.com/realgoat31337",
    "instagram": "https://www.instagram.com/phinix.media/",
    "whatsapp": SOCIAL_PROFILES["whatsapp"],
    "facebook": "https://www.facebook.com/profile.php?id=100093625205075&locale=de_DE",
    "linkedin": "https://www.linkedin.com/in/kevin-stumpe-18a31926b/",
}
VOID_TAGS = {"area", "base", "br", "col", "embed", "hr", "img", "input", "link", "meta", "param", "source", "track", "wbr"}


class Page(HTMLParser):
    def __init__(self):
        super().__init__()
        self.html = {}
        self.headings = []
        self.meta = []
        self.links = []
        self.anchors = []
        self.times = []
        self.current_news_card = None
        self.news_cards = []
        self.control = None
        self.arrows_in_controls = []
        self.images = []
        self.sources = []
        self.pictures = []
        self.picture_sources = {}
        self.current_sources = None
        self.in_footer = False
        self.team_profiles = []
        self.team_stack = []
        self.in_social_nav = False
        self.current_social_link = None
        self.social_links = []
        self.in_article_share = False
        self.share_links = []
        self.json = []
        self.capture = None
        self.buffer = ""
        self.text = []

    def handle_starttag(self, tag, attrs):
        attributes = dict(attrs)
        classes = attributes.get("class", "").split()
        if tag == "article" and "news-card" in classes:
            self.current_news_card = {}
            self.news_cards.append(self.current_news_card)
        if self.current_news_card is not None:
            if tag == "time":
                self.current_news_card["date"] = date.fromisoformat(attributes["datetime"])
            if tag == "a" and "news-card__link" in classes:
                self.current_news_card["path"] = urlparse(attributes["href"]).path
        if tag in {"a", "button"}:
            self.control = tag
        if tag == "time":
            self.times.append(attributes.get("datetime"))
        if tag == "html":
            self.html = attributes
        if tag == "meta":
            self.meta.append(attributes)
        if tag == "link":
            self.links.append(attributes)
        if tag == "footer":
            self.in_footer = True
        if self.team_stack or (self.in_footer and attributes.get("id") == "team-profile"):
            element = ElementTree.Element(tag, attributes)
            attributes = element.attrib
            if self.team_stack:
                self.team_stack[-1].append(element)
            else:
                assert not self.in_social_nav, "Team profiles must be separate from the profile links"
                self.team_profiles.append(element)
            if tag not in VOID_TAGS:
                self.team_stack.append(element)
        if tag == "nav":
            self.in_social_nav = self.in_footer and attributes.get("id") == "social-media"
            self.in_article_share = "article-share" in attributes.get("class", "").split()
        if tag == "a":
            self.anchors.append(attributes)
            if self.in_social_nav:
                self.current_social_link = {"anchor": attributes, "images": [], "text": []}
                self.social_links.append(self.current_social_link)
            if self.in_article_share:
                self.share_links.append(attributes)
        if tag == "img":
            self.images.append(attributes)
            if self.current_social_link is not None:
                self.current_social_link["images"].append(attributes)
            if self.current_sources is not None:
                self.picture_sources[id(attributes)] = list(self.current_sources)
        if tag == "source":
            self.sources.append(attributes)
            if self.current_sources is not None:
                self.current_sources.append(attributes)
        if tag == "picture":
            self.pictures.append(attributes)
            self.current_sources = []
        if tag == "script" and attributes.get("type") == "application/ld+json":
            self.capture = "json"
            self.buffer = ""
        if tag == "h1":
            self.capture = "h1"
            self.buffer = ""

    def handle_endtag(self, tag):
        if tag == "article":
            self.current_news_card = None
        if tag == self.control:
            self.control = None
        if self.team_stack and self.team_stack[-1].tag == tag:
            self.team_stack.pop()
        if tag == "picture":
            self.current_sources = None
        if tag == "footer":
            self.in_footer = False
        if tag == "a":
            self.current_social_link = None
        if tag == "nav":
            self.in_social_nav = False
            self.in_article_share = False
        if tag == "script" and self.capture == "json":
            self.json.append(json.loads(self.buffer))
            self.capture = None
        if tag == "h1" and self.capture == "h1":
            self.headings.append(self.buffer)
            self.capture = None

    def handle_data(self, text):
        self.text.append(text)
        if self.control and ARROW_GLYPH.search(text):
            self.arrows_in_controls.append(text.strip())
        if self.team_stack:
            element = self.team_stack[-1]
            element.text = (element.text or "") + text
        if self.current_social_link is not None:
            self.current_social_link["text"].append(text)
        if self.capture:
            self.buffer += text


def static_file(path):
    if path == "/":
        return STATIC_ROOT / "index.html"
    return STATIC_ROOT / path.strip("/") / "index.html"


def get(path):
    if STATIC:
        return static_file(path).read_text()
    with urlopen(ORIGIN + path, timeout=45) as response:
        assert response.status == 200
        return response.read().decode()


def meta_values(page, attribute, value):
    return [item.get("content", "") for item in page.meta if item.get(attribute, "").lower() == value]


@lru_cache(maxsize=None)
def get_svg(url):
    assert url.netloc in {"", urlparse(EXPECTED_BASE).netloc}, url.geturl()
    if STATIC:
        svg = (STATIC_ROOT / url.path.lstrip("/")).read_bytes()
    else:
        with urlopen(ORIGIN + url.path, timeout=20) as response:
            assert response.status == 200, url.path
            svg = response.read()
    root = ElementTree.fromstring(svg)
    assert root.tag == "{http://www.w3.org/2000/svg}svg", url.path
    return root


def assert_kontur_image(page, image):
    url = urlparse(image["src"])
    assert url.path.endswith(".svg") and image.get("alt") == "", image
    width = image.get("width", "")
    assert width.isdecimal() and int(width) > 0 and image.get("height") == width, image
    styles = get_svg(url).findtext("{*}style", "")
    assert "@keyframes" in styles and "prefers-reduced-motion" in styles, url.path
    sources = page.picture_sources.get(id(image), [])
    assert len(sources) == 1 and sources[0].get("media") == "(prefers-reduced-motion: reduce)", (url.path, sources)
    still = urlparse(sources[0].get("srcset", ""))
    assert Path(still.path) == Path(url.path).parent / "statisch" / Path(url.path).name, (url.path, still.path)
    assert "@keyframes" not in get_svg(still).findtext("{*}style", ""), still.path


def assert_kontur_icons(page):
    expected = {
        "webdesign", "branding", "printdesign", "marketing-content", "lokale-suche",
        "phinix-screens", "3d-rundgang", "website-check", "kennenlernen", "klarheit",
        "gestaltung", "loslegen", "referenzen", "kontakt", "telefon", "standort",
    } | SOCIAL_PROFILES.keys()
    team_images = {id(image.attrib) for profile in page.team_profiles for image in profile.iter("img")}
    rendered = set()
    for image in page.images:
        if id(image) in team_images:
            continue
        url = urlparse(image.get("src", ""))
        if "/assets/images/kontur/" not in url.path:
            continue
        assert_kontur_image(page, image)
        name = Path(url.path).stem
        assert name not in rendered, ("Duplicate homepage icon", name)
        rendered.add(name)
    assert rendered == expected, (expected - rendered, rendered - expected)


def assert_echo_image(page, path):
    images = [image for image in page.images if urlparse(image.get("src", "")).path == ECHO_IMAGE]
    assert len(images) == 1, (path, "Missing or duplicate Echo-3 image")
    image = images[0]
    assert image.get("alt", "").strip() and (image.get("width"), image.get("height")) == ("1440", "810"), (path, image)
    candidates = {}
    for part in image["srcset"].split(","):
        url, width = part.split()
        candidates[urlparse(url).path] = width
    expected = {ECHO_IMAGE: "1440w", ECHO_IMAGE.replace(".webp", "-720.webp"): "720w"}
    assert image.get("sizes") and candidates == expected, (path, image)
    if STATIC:
        for asset in candidates:
            assert (STATIC_ROOT / asset.lstrip("/")).is_file(), (path, asset)


def assert_social_footer(page, path):
    found = set()
    for entry in page.social_links:
        assert len(entry["images"]) == 1, (path, entry)
        image = entry["images"][0]
        asset = urlparse(image.get("src", "")).path
        motif = Path(asset).stem
        assert motif in SOCIAL_PROFILES and motif not in found, (path, motif)
        found.add(motif)
        assert asset.endswith("/assets/images/kontur/dunkel/" + motif + ".svg"), (path, asset)
        assert_kontur_image(page, image)
        link = entry["anchor"]
        name = link.get("aria-label", "").strip()
        label = " ".join("".join(entry["text"]).split())
        assert name and label, (path, motif)
        assert link.get("href") == SOCIAL_PROFILES[motif], (path, motif, link.get("href"))
        assert "teilen" not in name.lower() and "teilen" not in label.lower(), (path, name, label)
    assert found == SOCIAL_PROFILES.keys(), (path, "Missing footer icons", SOCIAL_PROFILES.keys() - found)


def assert_team_profiles(page, path):
    assert len(page.team_profiles) == 1, (path, "Expected one team profile section")
    rows = [node for node in page.team_profiles[0].iter() if "team-social-row" in node.get("class", "").split()]
    assert len(rows) == 2, (path, "Expected both team members")
    heading_ids = set()
    for row, name in zip(rows, ("Janine", "Kevin")):
        headings = list(row.iter("h3"))
        assert len(headings) == 1 and "".join(headings[0].itertext()).strip() == name, (path, name)
        heading_id = headings[0].get("id")
        assert heading_id and heading_id not in heading_ids and row.get("aria-labelledby") == heading_id, (path, name)
        heading_ids.add(heading_id)
        expected = JANINE_PROFILES if name == "Janine" else KEVIN_PROFILES
        for node in row.iter():
            assert node.tag not in {"button", "input", "select", "textarea"}, (path, name, node.tag)
            assert node.get("role") not in {"button", "link"}, (path, name, node.attrib)
            assert (node.tag == "a") == ("href" in node.attrib) and "tabindex" not in node.attrib, (path, name, node.attrib)
        pending = [node for node in row.iter() if "team-social-pending" in node.get("class", "").split()]
        links = list(row.iter("a"))
        assert len(links) == len(expected), (path, name)
        assert len(pending) + len(links) == len(list(row.iter("picture"))) == len(SOCIAL_PROFILES), (path, name)
        motifs = []
        for item in links + pending:
            images = item.findall(".//picture/img")
            assert len(images) == 1, (path, name, item.attrib)
            image = images[0].attrib
            asset = urlparse(image["src"]).path
            motif = Path(asset).stem
            assert asset.endswith("/assets/images/kontur/dunkel/" + motif + ".svg"), (path, name, asset)
            channel = "X" if motif == "twitter" else motif
            if motif in expected:
                assert item.get("href") == expected[motif], (path, name, motif)
                assert item.get("aria-label", "").lower() == f"{name} auf {channel}".lower(), (path, name, motif)
            else:
                labels = [node for node in item.iter() if "screen-reader-text" in node.get("class", "").split()]
                assert len(labels) == 1, (path, name, motif)
                label = "".join(labels[0].itertext()).lower()
                assert channel.lower() in label and "link folgt" in label, (path, name, motif, label)
                assert not list(item.iter("a")), (path, name, motif)
            assert_kontur_image(page, image)
            motifs.append(motif)
        assert set(motifs) == SOCIAL_PROFILES.keys(), (path, name, motifs)


def assert_contact_and_reviews(page, raw):
    base = "/wp-content/themes/phinix-media/assets/"
    photo = base + "images/people/janine-kontakt"
    images = [i for i in page.images if urlparse(i.get("src", "")).path == photo + ".webp"]
    assert len(images) == 1 and "Janine Machmüller" in images[0]["alt"]
    image = images[0]
    assert image.get("loading") == "lazy" and image["width"] == image["height"] == "960"
    variants = {urlparse(url).path: width for url, width in (part.split() for part in image["srcset"].split(","))}
    assert image["sizes"] and variants == {photo + "-480.webp": "480w", photo + ".webp": "960w"}
    assert raw.index('id="bewertungen"') < raw.index('id="kontakt"') < raw.index('class="contact-portrait"')
    assert raw.count('class="review"') == 4 and 'data-review="prev"' in raw and 'data-review="next"' in raw
    urls = [link.get("href", "") for link in page.anchors]
    assert urls.count("https://search.google.com/local/writereview?placeid=ChIJETCcQhF2La4RFCub5MHtUMQ") == 1
    assert len({url for url in urls if url.startswith("https://www.google.com/maps/reviews/data=")}) == 4
    assert any(url.startswith("https://www.google.com/maps/place/Phinix+Media/") for url in urls)
    assert 'id="phinix-reviews-js"' in raw and 'phinix-reviews-css' in raw
    assert ('data-review-feed="/api/google-reviews"' in raw) == (STATIC and PRODUCTION)
    assert urls.count(JANINE_PROFILES["whatsapp"]) >= 2
    assert not re.search(r'<(?:iframe|script|img)\b[^>]+src=["\']https?://[^/]*google\.', raw, re.I)
    if STATIC:
        for asset in [*variants, base + "reviews.css", base + "reviews.js"]:
            assert (STATIC_ROOT / asset.lstrip("/")).is_file(), asset


def assert_clean_public_source(path, raw, page):
    assert page.html.get("lang") == "de-DE", (path, page.html)
    assert not meta_values(page, "name", "generator"), path
    for anchor in page.anchors:
        host = (urlparse(anchor.get("href", "")).hostname or "").lower()
        assert host.removeprefix("www.") not in {"complioneer.eu", "complioneer.de"}, (path, host)
    if not PRODUCTION:
        return
    lowered = raw.lower()
    for forbidden in (
        PREVIEW_URL.lower(),
        "chatgpt.site",
        ">chatgpt<",
        ">openai<",
        ">codex<",
        "entwurfsseite",
        "wird vor veröffentlichung ergänzt",
        "hier zeigen wir künftig",
        "ergänzen wir nach freigabe",
        "lorem ipsum",
        "skip to content",
        'aria-label="open menu"',
        'aria-label="close menu"',
    ):
        assert forbidden not in lowered, (path, forbidden)


seen_descriptions = set()
news_paths = {}
results = []
for slug in SLUGS:
    path = "/" + slug + ("/" if slug else "")
    raw = get(path)
    page = Page()
    page.feed(raw)
    assert "kevin1337pro.github.io/phinix-nfc" not in raw, path
    assert all(any(a.get("href", "").endswith(NFC_URL + target) for a in page.anchors) for target in ("#funktion", "#instagram")), path
    assert any("masthead-nav__link" in a.get("class", "") and urlparse(a["href"]).path == NFC_URL for a in page.anchors), path
    if slug == "nfc-aufsteller" or slug in NFC_MODELS:
        assert 'id="config"' in raw and 'id="request"' in raw and 'id="catalog"' in raw
        assert 'phinix-stands-js' in raw and 'phinix-stands-css' in raw
        if slug == "nfc-aufsteller":
            assert len(NFC_MODELS) == raw.count('class="card"') == 22
            assert 'data-platform="Instagram"' in raw and "Google-Bewertungen" in raw
            assert all(f'id="{target}"' in raw for target in ("preise", "karten", "designs", "funktion", "instagram", "fragen"))
            assert 'data-goal="Instagram"' in raw
            assert all(any(urlparse(a.get("href", "")).path == f"/{model}/" for a in page.anchors) for model in NFC_MODELS)
        else:
            assert 'id="product"' in raw and 'id="light"' in raw, path
        if STATIC:
            for src in re.findall(r'(?:src|srcset|poster)="([^"]*/assets/stands/[^"]+)"', raw):
                assert (STATIC_ROOT / urlparse(src).path.lstrip("/")).is_file(), (path, src)
    assert LEGACY_SIGNAGE_PATH not in raw, (path, "Link zur alten Digital-Signage-Adresse")
    assert not page.arrows_in_controls, (path, "Native arrow in link or button", page.arrows_in_controls)
    assert_social_footer(page, path)
    assert_team_profiles(page, path)
    assert_clean_public_source(path, raw, page)
    assert "[phinix_" not in raw, (path, "Unrendered theme shortcode")
    assert len(page.headings) == 1, (path, page.headings)
    descriptions = meta_values(page, "name", "description")
    assert len(descriptions) == 1 and len(descriptions[0]) > 40, (path, descriptions)
    assert descriptions[0] not in seen_descriptions, (path, descriptions[0])
    seen_descriptions.add(descriptions[0])

    canonicals = [item["href"] for item in page.links if item.get("rel") == "canonical"]
    if STATIC and not PRODUCTION:
        assert not canonicals, (path, canonicals)
    else:
        assert canonicals == [EXPECTED_BASE + path], (path, canonicals)

    robots = meta_values(page, "name", "robots")
    if EXPECT_NOINDEX:
        assert any("noindex" in value for value in robots), (path, robots)
    else:
        assert robots and all("noindex" not in value for value in robots), (path, robots)
        if PRODUCTION:
            assert any("max-image-preview:large" in value for value in robots), (path, robots)

    assert len(page.json) == 1, (path, len(page.json))
    graph = page.json[0]["@graph"]
    types = [entity["@type"] for entity in graph]
    assert "LocalBusiness" in types and "WebPage" in types
    if slug in NFC_MODELS:
        product = next(item for item in graph if item["@type"] == "Product")
        model = next(m for m in CATALOG["models"] if m["id"] == slug.split("/")[1])
        assert product["url"] == EXPECTED_BASE + path and product["offers"]["price"] == model["price"], path
        assert product["image"].endswith("/assets/stands/" + model["id"] + ".webp")
    organization = next(entity for entity in graph if entity["@type"] == "LocalBusiness")
    assert organization["address"]["addressLocality"] == "Gelsenkirchen"
    cities = {area["name"] for area in organization["areaServed"] if area["@type"] == "City"}
    assert cities >= SERVICE_AREA, (path, cities)
    assert organization["telephone"] == "+4917655376651"
    text = " ".join(page.text)
    assert "Buerelterstraße 27" in text and "kontakt@phinix.media" in text
    assert "aggregateRating" not in raw and "FAQPage" not in raw
    assert organization["legalName"] == "Kevin Stumpe", path
    assert organization["contactPoint"]["email"] == "janine@phinix.media", path
    if STATIC:
        icons = {urlparse(link["href"]).path for link in page.links if link.get("rel") in ("icon", "apple-touch-icon")}
        for name in ("favicon.svg", "favicon-96.png", "apple-touch-icon.png"):
            icon = "/wp-content/themes/phinix-media/assets/icons/" + name
            assert icon in icons and (STATIC_ROOT / icon.lstrip("/")).is_file(), (path, icon)
    if slug == "impressum":
        assert all(term in text for term in ("Kevin Stumpe", "Einzelunternehmen", "DE369075395", "§ 18 Abs. 2", "Janine Machmüller", "Kooperationspartnerin")), path
        assert any(a.get("href") == "mailto:janine@phinix.media" for a in page.anchors), path

    if not slug:
        assert_contact_and_reviews(page, raw)
        website = next(entity for entity in graph if entity["@type"] == "WebSite")
        for entity in (organization, website):
            assert entity["name"] == "PHINIX.MEDIA" and entity["alternateName"] == "Phinix Media"
        assert meta_values(page, "property", "og:site_name") == ["PHINIX.MEDIA"]
        assert meta_values(page, "property", "og:title")[0].startswith("PHINIX.MEDIA")

    if slug in {"", "news"}:
        listed_paths = [card["path"] for card in page.news_cards]
        listed_dates = [card["date"] for card in page.news_cards]
        assert listed_dates == sorted(listed_dates, reverse=True), (path, listed_dates)
        if f"/{NFC_SLUG}/" in listed_paths:
            assert any(urlparse(img["src"]).path == NFC_IMAGE and img.get("alt") for img in page.images), path
        if f"/{ECHO_SLUG}/" in listed_paths:
            assert listed_dates[listed_paths.index(f"/{ECHO_SLUG}/")] == ECHO_PUBLISHED.date(), (path, listed_dates)
            assert_echo_image(page, path)
        news_paths[slug] = listed_paths
        assert any(link.get("type") == "application/rss+xml" and link.get("href") in {EXPECTED_BASE + "/news/feed.xml", "/news/feed.xml"} for link in page.links), path
        assert len(listed_paths) == len(set(listed_paths)), (path, listed_paths)
        if slug == "news":
            assert all(f"/{name}/" in listed_paths for name in ARTICLES), (path, listed_paths)
        else:
            assert len(listed_paths) == 3, (path, listed_paths)
            assert any(a.get("href", "").rstrip("/") == "https://www.instagram.com/janinemachmueller" for a in page.anchors), path
    if slug == "3d-rundgaenge":
        stops = ("eingang", "tribuene", "vip-loge")
        assert all(f'id="stadion-{stop}"' in raw for stop in stops), path
        tour_images = [img for img in page.images if "/images/stadion-demo/" in img.get("src", "")]
        assert [Path(urlparse(img["src"]).path).stem for img in tour_images] == list(stops), path
        assert all(img.get("alt") for img in tour_images), path
        if STATIC:
            assert all((STATIC_ROOT / urlparse(img["src"]).path.lstrip("/")).is_file() for img in tour_images)
        contacts = [urlparse(a["href"]) for a in page.anchors if "stadium-action--contact" in a.get("class", "").split()]
        assert len(contacts) == 1 and contacts[0].netloc == "wa.me" and contacts[0].path == "/4915755449902", path
        assert "Janine" in parse_qs(contacts[0].query)["text"][0] and "Rundgang anfragen" in text, path
    if slug in PAGES:
        assert "Service" in types and "BreadcrumbList" in types
        service = next(entity for entity in graph if entity["@type"] == "Service")
        assert service["areaServed"] == organization["areaServed"], path
    if slug == "branding":
        assert any(urlparse(a.get("href", "")).path == "/markenidentitaet-wiedererkennung/" for a in page.anchors), path
    if slug == "print-design":
        assert any(urlparse(a.get("href", "")).path == f"/{NFC_SLUG}/" for a in page.anchors), path
    if slug in LEGAL:
        assert "Service" not in types and "BreadcrumbList" in types
    if slug in ARTICLES:
        share_hosts = set()
        for anchor in page.share_links:
            url = urlparse(anchor.get("href", ""))
            if url.path in {"/sharing/share-offsite/", "/intent/post", "/sharer/sharer.php"}:
                share_hosts.add(url.hostname)
                query = parse_qs(url.query)
                assert (query.get("url") or query.get("u")) == [EXPECTED_BASE + path], (path, url)
        assert share_hosts == {"www.linkedin.com", "x.com", "www.facebook.com"}, (path, share_hosts)
        schema_type = ARTICLES[slug]
        assert schema_type in types and "BreadcrumbList" in types and "Service" not in types
        article = next(entity for entity in graph if entity["@type"] == schema_type)
        assert article["image"].startswith(EXPECTED_BASE + "/"), (path, article["image"])
        assert article.get("about")
        if slug == NFC_SLUG:
            assert article["headline"] == page.headings[0] and article["url"] == EXPECTED_BASE + path, path
            assert article["image"] == EXPECTED_BASE + NFC_IMAGE, path
            assert article["datePublished"] in page.times, path
            targets = {a.get("href") for a in page.anchors}
            assert all(any(target.endswith(NFC_URL + suffix) for target in targets) for suffix in ("", "#karten", "#designs", "#preise", "#funktion", "noir/", "forno/")), path
            assert any(urlparse(link.get("href", "")).path.endswith("/assets/nfc.css") for link in page.links), path
            assert raw.count('class="nfc-picker__panel"') == 3 and raw.count('type="radio"') >= 3, path
            products = [img for img in page.images if "/articles/nfc-" in img.get("src", "")]
            assert len(products) == 4 and all(img.get("alt") and img.get("width") and img.get("height") for img in products), path
            if STATIC:
                assert all((STATIC_ROOT / urlparse(img["src"]).path.lstrip("/")).is_file() for img in products), path
        if slug == ECHO_SLUG:
            assert_echo_image(page, path)
            assert all(term in text for term in ("60 Euro Fahrtkosten", "3 Stunden und 45 Minuten", "Reihenhaus in Bottrop")), path
            assert page.headings[0] == article["headline"] == ECHO_TITLE, (path, page.headings, article["headline"])
            assert article["image"] == EXPECTED_BASE + ECHO_IMAGE and meta_values(page, "property", "og:image") == [article["image"]], path
            sources = {link.get("href", "").rstrip("/") for link in page.anchors}
            assert {"https://spaitial.ai/blog/echo-3-release", "https://spaitial.ai/blog/echo-3-mesh-release"} <= sources, path
            assert article["url"] == EXPECTED_BASE + path, (path, article["url"])
            echo_published = datetime.fromisoformat(article["datePublished"])
            assert echo_published.tzinfo and echo_published.replace(tzinfo=None) == ECHO_PUBLISHED, (path, echo_published)
            assert article["datePublished"] in page.times, (path, page.times)
            assert meta_values(page, "property", "article:published_time") == [article["datePublished"]], path
        if slug == "markenidentitaet-wiedererkennung":
            photos = [img for img in page.images if "/articles/markenidentitaet-" in img.get("src", "")]
            assert len({img["src"] for img in photos}) == 3, (path, photos)
            for img in photos:
                assert img.get("alt") and img.get("width") and img.get("height"), (path, img)
                assert img.get("sizes") and "720w" in img.get("srcset", "") and "1440w" in img["srcset"], (path, img)
                if STATIC:
                    for candidate in img["srcset"].split(","):
                        candidate_path = urlparse(candidate.split()[0]).path
                        assert (STATIC_ROOT / candidate_path.lstrip("/")).is_file(), candidate_path
            assert any(urlparse(a.get("href", "")).path == "/branding/" for a in page.anchors), path
        if slug == "digital-signage":
            assert any(item.get("href") == "https://www.phinix-screens.com/" for item in page.anchors)
            planning = next(item for item in article["mentions"] if item["@type"] == "Service")
            assert {area["name"] for area in planning["areaServed"]} == {"Ruhrgebiet", "Niederrhein", "Münsterland"}
            assert all(
                term in text
                for term in (
                    "Ratgeber",
                    "Aktualisiert am",
                    "digitale Außenwerbung",
                    "Digital Signage",
                    "DOOH",
                    "Ruhrgebiet",
                    "Niederrhein",
                    "Münsterland",
                    "Phinix Media gestaltet",
                )
            )
        if slug == "impressum-pruefen-website-check":
            assert any(item.get("href", "").startswith("https://wa.me/4917655376651") for item in page.anchors)
            assert all(
                term in text
                for term in (
                    "2.500 bis 200.000 Euro",
                    "nicht belastbar",
                    "50.000 Euro",
                    "fiktives, typisches Beispiel",
                    "§ 5 DDG",
                    "keine Rechtsberatung",
                    "+49 176 5537 6651",
                )
            )

    if PRODUCTION:
        og_images = meta_values(page, "property", "og:image")
        og_alts = meta_values(page, "property", "og:image:alt")
        twitter_images = meta_values(page, "name", "twitter:image")
        twitter_cards = meta_values(page, "name", "twitter:card")
        assert len(og_images) == 1 and og_images[0].startswith(PUBLIC_URL + "/"), (path, og_images)
        assert len(og_alts) == 1 and len(og_alts[0]) > 20, (path, og_alts)
        assert len(twitter_images) == 1 and twitter_images[0] == og_images[0], (path, twitter_images)
        assert twitter_cards == ["summary_large_image"], (path, twitter_cards)

    if not slug:
        assert page.headings[0] == "DEINUNTERNEHMEN.UNÜBERSEHBAR."
        assert all(
            term in text
            for term in (
                "Werbeagentur",
                "WordPress",
                "Corporate Design",
                "Online-Marketing",
                "Google-Unternehmensprofil",
                "KI-Suche",
                "PHINIX.SCREENS",
                "Website prüfen",
                "Ruhrpott",
                "Ruhrgebiet",
                "Wir bringen Ideen in die Realität",
                "Umsatzsteigernde Maßnahmen",
            )
        )
        wordmark_symbols = [image for image in page.images if "wordmark-symbol" in image.get("class", "").split()]
        assert len(wordmark_symbols) == 1
        assert wordmark_symbols[0].get("alt") == "" and wordmark_symbols[0].get("width") and wordmark_symbols[0].get("height")
        people = [image for image in page.images if "/people/" in image.get("src", "")]
        assert len(people) >= 6
        assert all(image.get("alt") and image.get("width") and image.get("height") for image in people)
        assert all(image.get("src", "").endswith(".webp") for image in people)
        wallpaper_pictures = [picture for picture in page.pictures if "scene-wallpaper" in picture.get("class", "").split()]
        assert len(wallpaper_pictures) == 3 and all(picture.get("aria-hidden") == "true" for picture in wallpaper_pictures)
        brand_world = [image for image in page.images if "/brand-world/" in image.get("src", "")]
        assert len(brand_world) == 3 and all(image.get("alt") == "" and image.get("width") and image.get("height") for image in brand_world)
        assert len({image.get("src") for image in brand_world}) == 3
        mobile_wallpapers = [source.get("srcset", "").split()[0] for source in page.sources if "/brand-world/" in source.get("srcset", "")]
        assert len(mobile_wallpapers) == 3
        assert "brand-world__hero" not in raw and "brand-world__gallery" not in raw and '<section class="brand-world"' not in raw
        assert_kontur_icons(page)
        for asset in [image.get("src") for image in brand_world] + mobile_wallpapers:
            asset_path = urlparse(asset).path
            if STATIC:
                assert (STATIC_ROOT / asset_path.lstrip("/")).is_file(), asset_path
            else:
                with urlopen(ORIGIN + asset_path, timeout=20) as response:
                    assert response.status == 200

    for entity in graph:
        if "@id" in entity:
            assert entity["@id"].startswith(EXPECTED_BASE + "/"), (path, entity["@id"])
    assert "Fatal error" not in raw and "Parse error" not in raw
    results.append(
        {
            "path": path,
            "h1": page.headings[0],
            "schema": types,
            "noindex": any("noindex" in value for value in robots),
        }
    )

if STATIC:
    redirect = static_file(LEGACY_SIGNAGE_PATH).read_text()
    assert f'content="0;url={SIGNAGE_PATH}"' in redirect
    assert f'rel="canonical" href="{EXPECTED_BASE}{SIGNAGE_PATH}"' in redirect
    assert f'location.replace("{SIGNAGE_PATH}" + location.search + location.hash)' in redirect
else:
    class NoRedirect(HTTPRedirectHandler):
        def redirect_request(self, *args):
            return None

    opener = build_opener(NoRedirect)
    for old_path in (LEGACY_SIGNAGE_PATH.rstrip("/"), LEGACY_SIGNAGE_PATH, LEGACY_SIGNAGE_PATH + "index.html"):
        query = "?utm_source=test&campaign=Ruhr%20Nord"
        try:
            with opener.open(ORIGIN + old_path + query, timeout=45) as response:
                raise AssertionError((old_path, "Expected HTTP 301", response.status))
        except HTTPError as error:
            assert error.code == 301, (old_path, error.code)
            assert error.headers["Location"] == ORIGIN + SIGNAGE_PATH + query, error.headers["Location"]

if STATIC:
    not_found_source = (STATIC_ROOT / "404.html").read_text()
    icon_dir = STATIC_ROOT / "wp-content/themes/phinix-media/assets/icons"
    # Original phinix-profil-schwarz-auf-orange.svg from the extended PHINIX.MEDIA logo set.
    assert hashlib.sha256((icon_dir / "favicon.svg").read_bytes()).hexdigest() == "d08f4853a9e1c80fd0408af2576b9a5005f53e95c14ee39fc7bd446d2764b301"
    assert (STATIC_ROOT / "favicon.ico").read_bytes() == (icon_dir / "favicon.ico").read_bytes()
    for png, size in (("apple-touch-icon.png", 180), ("favicon-96.png", 96)):
        assert (icon_dir / png).read_bytes()[16:24] == size.to_bytes(4, "big") * 2
    for file in STATIC_ROOT.rglob("*.html"):
        html = file.read_text()
        tags = [m for m in re.findall(r'<meta\b[^>]+>', html, re.I) if "business-profile-verification" in m]
        assert len(tags) == int(PRODUCTION and file == STATIC_ROOT / "index.html"), file
        if tags:
            assert tags[0] in html.split("</head>", 1)[0] and re.search(r'content="[a-zA-Z0-9_-]+"', tags[0])
else:
    try:
        with urlopen(ORIGIN + "/?p=999999", timeout=45) as response:
            raise AssertionError(("Expected HTTP 404", response.status))
    except HTTPError as error:
        assert error.code == 404, error.code
        not_found_source = error.read().decode()
not_found = Page()
not_found.feed(not_found_source)
assert_social_footer(not_found, "/404.html")
assert_team_profiles(not_found, "/404.html")

assert not not_found.arrows_in_controls, ("/404.html", not_found.arrows_in_controls)
assert news_paths[""] == news_paths["news"][:3], news_paths
if STATIC:
    channel = ElementTree.parse(STATIC_ROOT / "news/feed.xml").getroot().find("channel")
else:
    with urlopen(ORIGIN + "/news/feed.xml", timeout=45) as response:
        assert response.status == 200 and response.headers.get_content_type() == "application/rss+xml"
        channel = ElementTree.parse(response).getroot().find("channel")
assert channel is not None and channel.findtext("link") == EXPECTED_BASE + "/news/"
items = channel.findall("item")
feed_links = [item.findtext("link") for item in items]
assert feed_links and feed_links == [EXPECTED_BASE + path for path in news_paths["news"][:len(feed_links)]], feed_links
for item in items:
    if item.findtext("link") == f"{EXPECTED_BASE}/{ECHO_SLUG}/":
        assert item.findtext("guid") == item.findtext("link") and item.findtext("title") == ECHO_TITLE
        assert parsedate_to_datetime(item.findtext("pubDate")) == echo_published, item.findtext("pubDate")

if STATIC:
    robots_source = (STATIC_ROOT / "robots.txt").read_text()
    if PRODUCTION:
        assert "Disallow: /" not in robots_source
        assert "Allow: /" in robots_source
        assert f"Sitemap: {PUBLIC_URL}/sitemap.xml" in robots_source
        sitemap = ElementTree.parse(STATIC_ROOT / "sitemap.xml").getroot()
        sitemap_locations = {element.text for element in sitemap.findall("{*}url/{*}loc")}
        expected_locations = {PUBLIC_URL + path for path in PUBLIC_PATHS}
        assert PUBLIC_URL + LEGACY_SIGNAGE_PATH not in sitemap_locations
        assert expected_locations <= sitemap_locations, (sitemap_locations, expected_locations)
        assert all(static_file(urlparse(url).path).exists() for url in sitemap_locations)
        brand_url = next(url for url in sitemap if url.findtext("{*}loc") == PUBLIC_URL + "/markenidentitaet-wiedererkennung/")
        brand_images = brand_url.findall("{*}image/{*}loc")
        assert len([loc for loc in brand_images if "/articles/markenidentitaet-" in loc.text]) == 3
        for loc in sitemap.findall("{*}url/{*}image/{*}loc"):
            assert loc.text.startswith(PUBLIC_URL + "/") and (STATIC_ROOT / urlparse(loc.text).path.lstrip("/")).is_file(), loc.text

        assert_clean_public_source("/404.html", not_found_source, not_found)
        assert any("noindex" in value for value in meta_values(not_found, "name", "robots"))
        assert not [item for item in not_found.links if item.get("rel") == "canonical"]
        assert "Seite nicht gefunden" in " ".join(not_found.text)
    else:
        assert "Disallow: /" in robots_source and "Sitemap:" not in robots_source

print(
    json.dumps(
        {
            "mode": "static-production" if PRODUCTION else ("static-preview" if STATIC else "wordpress"),
            "pages": results,
        },
        ensure_ascii=False,
        indent=2,
    )
)
