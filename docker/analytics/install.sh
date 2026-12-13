#!/bin/sh
# Apply only to a new copy of the static production export during the image build.
set -eu
[ -n "${PHINIX_GA4_ID:-}" ] || exit 0
case "$PHINIX_GA4_ID" in
    G-??????*) ;;
    *) echo 'Ungültige GA4-Mess-ID' >&2; exit 1 ;;
esac
case "${PHINIX_GA4_ID#G-}" in
    *[!A-Z0-9]*|?????????????????*) echo 'Ungültige GA4-Mess-ID' >&2; exit 1 ;;
esac

# Only a container associated with this stream may replace the Google-only ID.
if [ -n "${PHINIX_GTM_ID:-}" ]; then
    case "$PHINIX_GTM_ID" in
        GTM-??????*) ;;
        *) echo 'Ungültige GTM-Container-ID' >&2; exit 1 ;;
    esac
    case "${PHINIX_GTM_ID#GTM-}" in
        *[!A-Z0-9]*|?????????????????*) echo 'Ungültige GTM-Container-ID' >&2; exit 1 ;;
    esac
fi

assets=$(cd "$(dirname "$0")" && pwd)
cd "${1:?Produktionsordner fehlt}"
grep -q '^Allow: /' robots.txt
test -s datenschutz/index.html
test -s index.html
# Content-based URLs for immutable assets.
js="/analytics-$(cksum < "$assets/analytics.js" | awk '{print $1}').js"
css="/analytics-$(cksum < "$assets/analytics.css" | awk '{print $1}').css"
cp "$assets/analytics.js" ".$js"
cp "$assets/analytics.css" ".$css"

find . -type f -name index.html > ./analytics-pages.tmp
while IFS= read -r page; do
    # The old Digital Signage URL only redirects. Never instrument redirects or errors.
    if grep -q 'http-equiv="refresh"' "$page"; then continue; fi
    awk -v id="$PHINIX_GA4_ID" -v container="${PHINIX_GTM_ID:-}" -v folder="$assets" -v js="$js" -v css="$css" \
        -f "$assets/install.awk" "$page" > "$page.tmp" || {
            echo "Statistik konnte in $page nicht sicher eingerichtet werden." >&2
            exit 1
        }
    mv "$page.tmp" "$page"
done < ./analytics-pages.tmp
rm ./analytics-pages.tmp
