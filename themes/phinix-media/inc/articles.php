<?php
/** Non-destructive installation of editorial content shipped with the theme. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

const PHINIX_SCREENS_SLUG = 'digital-signage';
const PHINIX_SCREENS_LEGACY_SLUG = 'digitale-aussenwerbung-gladbeck-phinix-screens';

// A theme update can precede the explicit setup action. Keep the existing page
// reachable at the new permalink without writing to the database on public requests.
function phinix_screens_page() {
    $page = get_page_by_path( PHINIX_SCREENS_SLUG, OBJECT, array( 'page', 'post', 'attachment' ) );
    if ( ! $page ) {
        $page = get_page_by_path( PHINIX_SCREENS_LEGACY_SLUG, OBJECT, array( 'page' ) );
    }
    if ( ! $page || 'page' !== $page->post_type || ! get_post_meta( $page->ID, '_phinix_article', true ) ) {
        return null;
    }
    return $page;
}

function phinix_is_screens_page() {
    return is_page( array( PHINIX_SCREENS_SLUG, PHINIX_SCREENS_LEGACY_SLUG ) )
        && get_post_meta( get_queried_object_id(), '_phinix_article', true );
}

add_filter( 'page_link', function ( $url, $id ) {
    if ( false === strpos( $url, '/' . PHINIX_SCREENS_LEGACY_SLUG ) ) { return $url; }
    $page = phinix_screens_page();
    if ( ! $page || $page->ID !== (int) $id ) { return $url; }
    return home_url( user_trailingslashit( '/' . PHINIX_SCREENS_SLUG, 'page' ) );
}, 10, 2 );

add_action( 'parse_request', function ( $wp ) {
    if ( PHINIX_SCREENS_SLUG !== trim( $wp->request, '/' ) ) { return; }
    $page = phinix_screens_page();
    if ( $page && PHINIX_SCREENS_LEGACY_SLUG === $page->post_name ) {
        $wp->query_vars['page_id'] = $page->ID;
        unset( $wp->query_vars['pagename'], $wp->query_vars['name'], $wp->query_vars['error'] );
    }
}, 2 );

add_action( 'template_redirect', function () {
    global $wp;
    $path = trim( $wp->request, '/' );
    if ( ! in_array( $path, array( PHINIX_SCREENS_LEGACY_SLUG, PHINIX_SCREENS_LEGACY_SLUG . '/index.html' ), true ) ) { return; }
    if ( ! in_array( $_SERVER['REQUEST_METHOD'], array( 'GET', 'HEAD' ), true ) || is_preview() ) { return; }
    $page = phinix_screens_page();
    if ( ! $page || 'publish' !== $page->post_status ) { return; }
    $legacy = get_page_by_path( PHINIX_SCREENS_LEGACY_SLUG, OBJECT, array( 'page', 'post' ) );
    if ( $legacy && $legacy->ID !== $page->ID ) { return; }

    $target = get_permalink( $page );
    $query = (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_QUERY );
    if ( '' !== $query ) {
        $target .= ( false === strpos( $target, '?' ) ? '?' : '&' ) . $query;
    }
    if ( wp_safe_redirect( $target, 301 ) ) { exit; }
}, 1 );

// Saved Site Editor patterns can still contain the former root-relative links.
add_filter( 'render_block', function ( $html ) {
    if ( false === strpos( $html, PHINIX_SCREENS_LEGACY_SLUG ) || ! phinix_screens_page() ) { return $html; }
    $old = '/' . PHINIX_SCREENS_LEGACY_SLUG . '/';
    $new = '/' . PHINIX_SCREENS_SLUG . '/';
    return str_replace(
        array( 'href="' . $old, 'href="' . home_url( $old ) ),
        array( 'href="' . $new, 'href="' . home_url( $new ) ),
        $html
    );
} );

function phinix_article_srcset_attributes( $image, $width, $sizes ) {
    if ( ! preg_match( '~^assets/images/articles/[a-z0-9-]+\.webp$~D', $image ) || $width <= 720 ) { return ''; }
    $small = substr( $image, 0, -5 ) . '-720.webp';
    if ( ! is_file( get_theme_file_path( $small ) ) ) { return ''; }
    return sprintf( ' srcset="%s 720w, %s %dw" sizes="%s"',
        esc_url( get_theme_file_uri( $small ) ), esc_url( get_theme_file_uri( $image ) ), (int) $width, esc_attr( $sizes )
    );
}

function phinix_theme_picture_shortcode( $attributes ) {
    $images = array(
        'phinix-brand-stage.webp' => array( 'people', 1600, 900 ),
        '3d-stadionmodell.webp' => array( 'articles', 1440, 810 ),
        'nfc-aufsteller-google.webp' => array( 'articles', 1100, 619 ),
        'echo-3-hausbesichtigung.webp' => array( 'articles', 1440, 810 ),
        'echo-3-plattenladen.webp' => array( 'articles', 1440, 810 ),
        'markenidentitaet-roesterei.webp' => array( 'articles', 1440, 810 ),
        'markenidentitaet-kontaktpunkte.webp' => array( 'articles', 1440, 810 ),
        'markenidentitaet-regal.webp' => array( 'articles', 1440, 810 ),
        /* Backward-compatible alias for article content installed by 0.7.0. */
        'phinix-brand-stage.jpg' => array( 'people', 1600, 900, 'phinix-brand-stage.webp' ),
        'website-pruefen-impressum-hero.webp' => array( 'articles', 1672, 941 ),
        'website-pruefen-checkliste.webp' => array( 'articles', 1536, 1024 ),
    );
    $attributes = shortcode_atts( array( 'name' => '', 'alt' => '', 'class' => '', 'priority' => 'auto', 'caption' => '' ), $attributes, 'phinix_theme_picture' );
    $name = sanitize_file_name( $attributes['name'] );
    if ( ! isset( $images[ $name ] ) ) { return ''; }
    $file = isset( $images[ $name ][3] ) ? $images[ $name ][3] : $name;
    $priority = 'high' === $attributes['priority'];
    $classes = array_filter( array_map( 'sanitize_html_class', preg_split( '/\s+/', (string) $attributes['class'] ) ) );
    if ( $attributes['caption'] ) { $classes[] = 'has-caption'; }
    $caption = $attributes['caption'] ? '<figcaption>' . esc_html( $attributes['caption'] ) . '</figcaption>' : '';
    $path = 'assets/images/' . $images[ $name ][0] . '/' . $file;
    $srcset = phinix_article_srcset_attributes( $path, $images[ $name ][1], '(max-width: 868px) calc(100vw - 48px), 820px' );
    return '<figure class="phinix-article-image ' . esc_attr( implode( ' ', $classes ) ) . '"><img src="' . esc_url( get_theme_file_uri( $path ) ) . '"' . $srcset . ' alt="' . esc_attr( $attributes['alt'] ) . '" width="' . (int) $images[ $name ][1] . '" height="' . (int) $images[ $name ][2] . '" loading="' . ( $priority ? 'eager' : 'lazy' ) . '" decoding="async"' . ( $priority ? ' fetchpriority="high"' : '' ) . '>' . $caption . '</figure>';
}
add_shortcode( 'phinix_theme_picture', 'phinix_theme_picture_shortcode' );

function phinix_article_meta_shortcode() {
    $id = get_queried_object_id();
    if ( ! $id ) { return ''; }
    return '<p class="article-meta">Ratgeber · Aktualisiert am ' . esc_html( get_the_modified_date( 'j. F Y', $id ) ) . '</p>';
}
add_shortcode( 'phinix_article_meta', 'phinix_article_meta_shortcode' );

function phinix_screens_story_shortcode() {
    $person_walk_frames = array(
        'customer-walk-01-contact-a-v5.webp',
        'customer-walk-02-down-a-v5.webp',
        'customer-walk-03-passing-a-v5.webp',
        'customer-walk-04-up-a-v5.webp',
        'customer-walk-05-contact-b-v5.webp',
        'customer-walk-06-down-b-v5.webp',
        'customer-walk-07-passing-b-v5.webp',
        'customer-walk-08-up-b-v5.webp',
    );
    $person_walk_markup = '';
    foreach ( $person_walk_frames as $frame ) {
        $person_walk_markup .= '<img class="screens-story__pose screens-story__pose--walk screens-story__walk-frame" src="' . esc_url( get_theme_file_uri( 'assets/images/screens/' . $frame ) ) . '" alt="" width="1024" height="1536" loading="lazy" decoding="async">';
    }
    $person_scan = get_theme_file_uri( 'assets/images/screens/customer-scan-v2.webp' );
    $person_jump = get_theme_file_uri( 'assets/images/screens/customer-jump-v2.webp' );
    $qr_code = get_theme_file_uri( 'assets/images/screens/screen-qr-v1.svg' );
    return '<section class="screens-story" aria-labelledby="screens-story-title">
        <div class="screens-story__head">
            <p class="eyebrow">PHINIX.SCREENS / SO FUNKTIONIERT ES</p>
            <h2 id="screens-story-title">BUCHEN.<br>SCANNEN.<br><em>AUFFALLEN.</em></h2>
            <p>In diesem Beispiel öffnet ein Kunde die Buchung per QR-Code und sieht seinen freigegebenen Spot auf dem Display.</p>
        </div>
        <div class="screens-story__stage" data-screens-story>
            <p class="screen-reader-text">Eine Person geht mit einem Smartphone zu einem Digital-Signage-Display, scannt den QR-Code, sieht den Werbespot auf dem Screen und springt vor Freude.</p>
            <div class="screens-story__meta" aria-hidden="true"><span>PHINIX.SCREENS</span><span>DER WEG ZUM DIGITALEN AUFTRITT</span></div>
            <button class="screens-story__toggle" type="button" aria-label="Animation pausieren" data-paused="false" hidden>Animation pausieren</button>
            <div class="screens-story__statement" aria-hidden="true"><span>DEINE WERBUNG.</span><strong>MITTEN IM LEBEN.</strong></div>
            <div class="screens-story__world" aria-hidden="true">
                <div class="screens-story__ground"></div>
                <div class="screens-story__shadow"></div>
                <div class="screens-story__person">
                    ' . $person_walk_markup . '
                    <img class="screens-story__pose screens-story__pose--scan" src="' . esc_url( $person_scan ) . '" alt="" width="1024" height="1536" loading="lazy" decoding="async">
                    <img class="screens-story__pose screens-story__pose--jump" src="' . esc_url( $person_jump ) . '" alt="" width="1024" height="1536" loading="lazy" decoding="async">
                </div>
                <div class="screens-story__scan-beam"></div>
                <div class="screens-story__signal"><i></i><i></i><i></i></div>
                <div class="screens-story__display">
                    <div class="screens-story__screen">
                        <div class="screens-story__idle"><span>PHINIX.</span><strong>SCREENS</strong><small>DEINE STADT. DEINE BÜHNE.</small></div>
                        <div class="screens-story__qr"><img src="' . esc_url( $qr_code ) . '" alt="" width="512" height="512" loading="lazy" decoding="async"></div>
                        <div class="screens-story__ad"><small>NEU IN DER NÄHE</small><strong>DEIN<br>ANGEBOT.</strong><b>JETZT ENTDECKEN</b></div>
                        <div class="screens-story__flash"></div>
                    </div>
                    <div class="screens-story__stand"></div>
                </div>
                <div class="screens-story__success"><span>✓</span><strong>KAMPAGNE LIVE</strong></div>
            </div>
            <div class="screens-story__status"><i></i><p data-story-caption>Vier Schritte erklären den Ablauf unterhalb der Szene.</p></div>
            <div class="screens-story__progress" aria-hidden="true"><span></span></div>
        </div>
        <ol class="screens-story__steps" data-story-steps role="list">
            <li><span aria-hidden="true">01</span><strong>Standort wählen</strong><p>Display, Laufzeit und Zeitraum passend zur Kampagne auswählen.</p></li>
            <li><span aria-hidden="true">02</span><strong>QR-Code scannen</strong><p>Buchung auf dem Smartphone öffnen und das Motiv bereitstellen.</p></li>
            <li><span aria-hidden="true">03</span><strong>Spot ausspielen</strong><p>Nach Prüfung und Freigabe erscheint die Werbung auf dem Screen.</p></li>
            <li><span aria-hidden="true">04</span><strong>Sichtbar werden</strong><p>Lokale Aufmerksamkeit genau dort, wo Menschen unterwegs sind.</p></li>
        </ol>
    </section>';
}
add_shortcode( 'phinix_screens_story', 'phinix_screens_story_shortcode' );

/* Keep the story available on sites where the editorial page predates this theme update. */
add_filter( 'the_content', function ( $content ) {
    if ( ! phinix_is_screens_page() || has_shortcode( $content, 'phinix_screens_story' ) ) { return $content; }
    $story = "\n[phinix_screens_story]\n";
    $updated = preg_replace( '/(<p[^>]*class="[^"]*service-lead[^"]*"[^>]*>.*?<\/p>)/s', '$1' . $story, $content, 1 );
    return $updated !== $content ? $updated : $story . $content;
}, 8 );

function phinix_screens_article_content() {
    return '<!-- wp:shortcode -->[phinix_article_meta]<!-- /wp:shortcode -->
<!-- wp:paragraph {"className":"service-lead"} --><p class="service-lead">Würdest du für eine Schüssel Suppe von Essen nach Gladbeck fahren? Und für ein Konzert deiner Lieblingsband? Phinix Media plant und gestaltet digitale Außenwerbung für das Ruhrgebiet, den Niederrhein und das Münsterland. Welche Displays zu deinem Termin buchbar sind, prüfst du bei PHINIX.SCREENS.</p><!-- /wp:paragraph -->
<!-- wp:shortcode -->[phinix_screens_story]<!-- /wp:shortcode -->
<!-- wp:shortcode -->[phinix_theme_picture name="phinix-brand-stage.webp" alt="Inszeniertes Phinix Media Markenmotiv mit Kevin und Janine" class="article-lead-visual"]<!-- /wp:shortcode -->
<!-- wp:heading --><h2 class="wp-block-heading">Was unterscheidet Digital Signage und DOOH?</h2><!-- /wp:heading -->
<!-- wp:paragraph --><p><strong>Digital Signage</strong> umfasst digital gesteuerte Bildschirme, etwa eine Speisekarte im Café oder eine Anzeigetafel im Foyer. Läuft ein Werbespot auf einem öffentlich zugänglichen Bildschirm, zum Beispiel in der Fußgängerzone, spricht man von digitaler Außenwerbung oder <strong>Digital Out of Home (DOOH)</strong>. Je nach Buchung kannst du das Motiv nach Tageszeit wechseln.</p><!-- /wp:paragraph -->
<!-- wp:heading --><h2 class="wp-block-heading">Wie weit reicht das Einzugsgebiet deiner Kampagne?</h2><!-- /wp:heading -->
<!-- wp:paragraph --><p><strong>Mittagspause in Gladbeck.</strong> Stell dir ein Café vor, das um zwölf noch freie Tische hat. Auf einem Bildschirm um die Ecke steht „Heute Kürbissuppe · bis 14 Uhr · nächste Straße links“. Schon in den Nachbarstädten Bottrop, Dorsten, Essen und Gelsenkirchen würde die Wegbeschreibung ins Leere führen. Hier zählt der tatsächliche Fußweg vom Display bis zur Tür.</p><!-- /wp:paragraph -->
<!-- wp:paragraph --><p><strong>Ein Konzert in Bochum.</strong> Kommen die Gäste laut Vorverkauf auch aus Herne und dem Kreis Recklinghausen, etwa aus Herten oder Marl, lohnt sich ein Blick auf ihre Wege durch die Region. Hier gehören Band, Datum, Spielort und die kurze Adresse zum Ticketshop aufs Motiv. Ein QR-Code eignet sich dort, wo Menschen in Ruhe stehen bleiben können.</p><!-- /wp:paragraph -->
<!-- wp:paragraph --><p><strong>Ein Handwerksbetrieb mit mehreren Teams.</strong> Ein Team übernimmt Aufträge in Oberhausen und Duisburg, ein zweites fährt am Niederrhein nach Wesel und Moers, ein drittes ins Münsterland nach Borken und Coesfeld. Jedes Team bekommt ein eigenes Motiv mit einer kurzen Webadresse. Über die passende <a href="/webdesign/">Landingpage</a> erreichen Anfragen direkt die zuständige Mannschaft.</p><!-- /wp:paragraph -->
<!-- wp:heading --><h2 class="wp-block-heading">Wo kann ich einen Bildschirm buchen und was kostet das?</h2><!-- /wp:heading -->
<!-- wp:paragraph --><p>Die genannten Orte sind Beispiele für die Kampagnenplanung. Prüfe bei <a href="https://www.phinix-screens.com/">PHINIX.SCREENS</a> die verfügbaren Standorte, Zeiträume und Preise. Vergleiche bei zwei Angeboten auch die Länge des Spots und wie oft er im gewünschten Zeitfenster läuft. Für das Café wäre eine Ausspielung nach 14 Uhr selbst zum halben Preis zu spät.</p><!-- /wp:paragraph -->
<!-- wp:heading --><h2 class="wp-block-heading">Wie entsteht dein Werbespot?</h2><!-- /wp:heading -->
<!-- wp:paragraph --><p>Phinix Media gestaltet dein Motiv im passenden Hoch- oder Querformat. Wir stimmen Schrift, Farbe und Bild auf dein <a href="/branding/">Corporate Design</a> ab und entwickeln auf Wunsch eine <a href="/marketing-content/">begleitende Social-Media-Kampagne</a>. Du lädst das fertige Bild oder Video bei PHINIX.SCREENS hoch. Nach der Freigabe läuft der Spot im gebuchten Zeitraum.</p><!-- /wp:paragraph -->
<!-- wp:heading --><h2 class="wp-block-heading">Was wir für ein Screen-Motiv brauchen</h2><!-- /wp:heading -->
<!-- wp:list --><ul class="wp-block-list"><!-- wp:list-item --><li>Ziel der Kampagne, gewünschte Orte und Zeitraum.</li><!-- /wp:list-item --><!-- wp:list-item --><li>Produkt, Angebot oder Veranstaltung mit den finalen Angaben.</li><!-- /wp:list-item --><!-- wp:list-item --><li>Logo und vorhandene Markenfarben in geeigneter Qualität.</li><!-- /wp:list-item --><!-- wp:list-item --><li>Freigegebenes Bild- oder Videomaterial.</li><!-- /wp:list-item --><!-- wp:list-item --><li>Das aktuelle Display-Format und die technischen Vorgaben der Plattform.</li><!-- /wp:list-item --></ul><!-- /wp:list -->
<!-- wp:buttons --><div class="wp-block-buttons"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="https://www.phinix-screens.com/">PHINIX.SCREENS besuchen</a></div><!-- /wp:button --><!-- wp:button {"className":"is-style-outline"} --><div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="mailto:kontakt@phinix.media?subject=Screen-Motiv%20anfragen">Screen-Motiv besprechen</a></div><!-- /wp:button --></div><!-- /wp:buttons -->';
}

function phinix_website_check_article_content() {
    return '<!-- wp:shortcode -->[phinix_theme_picture name="website-pruefen-impressum-hero.webp" alt="Laptop mit abstraktem Website-Check und orangefarbener Prüflinie" class="article-lead-visual website-check-hero" priority="high"]<!-- /wp:shortcode -->
<!-- wp:paragraph {"className":"service-lead"} --><p class="service-lead">Solche Zahlen sorgen für Aufmerksamkeit. Als pauschale Angabe für „Abmahnkosten“ sind 2.500 bis 200.000 Euro jedoch nicht belastbar. Das Gesetz nennt für Impressumsverstöße keine solche feste Kostenspanne. Ein unvollständiges oder veraltetes Impressum kann trotzdem rechtliche Folgen haben. Deshalb lohnt sich der Check besonders nach geschäftlichen Veränderungen.</p><!-- /wp:paragraph -->
<!-- wp:group {"className":"article-fact-box","layout":{"type":"constrained"}} --><div class="wp-block-group article-fact-box"><!-- wp:heading {"level":2} --><h2 class="wp-block-heading">DER FAKTENCHECK.</h2><!-- /wp:heading --><!-- wp:paragraph --><p>Eine Abmahnung ist kein behördliches Bußgeld. Abmahnkosten, mögliche Gerichtskosten und Bußgelder beruhen auf unterschiedlichen Grundlagen. Für bestimmte Verstöße gegen die Impressumspflichten des § 5 DDG sieht § 33 DDG einen Bußgeldrahmen von bis zu 50.000 Euro vor. Ob überhaupt ein Bußgeld verhängt wird und wie hoch es ausfällt, hängt vom Einzelfall ab.</p><!-- /wp:paragraph --></div><!-- /wp:group -->
<!-- wp:heading --><h2 class="wp-block-heading">Der Copy-and-paste-Fehler</h2><!-- /wp:heading -->
<!-- wp:paragraph --><p>Mara betreibt ein kleines Designstudio im Ruhrgebiet. Als sie ihre erste Website veröffentlicht, arbeitet sie noch als Einzelunternehmerin. Das Impressum entsteht aus einer alten Vorlage und liegt anschließend gut erreichbar im Footer. Ein Jahr später wächst das Unternehmen und wird in eine GmbH umgewandelt. Das Logo wird neu gestaltet, die Startseite erhält frische Texte und eine Werbekampagne wird vorbereitet.</p><!-- /wp:paragraph -->
<!-- wp:paragraph --><p>Nur das Impressum bleibt unverändert. Dort fehlen nun die Rechtsform, die vertretungsberechtigte Person, das Registergericht und die Registernummer. Auch die neue Geschäftsanschrift wurde nicht übernommen. Niemand hat bewusst falsche Angaben gemacht. Die Pflichtseite wurde beim Relaunch schlicht vergessen.</p><!-- /wp:paragraph -->
<!-- wp:paragraph --><p>Kurz vor dem Kampagnenstart lässt Mara ihre Website noch einmal prüfen. Die veralteten Angaben fallen auf und können rechtzeitig aktualisiert werden. Diese Geschichte ist ein <strong>fiktives, typisches Beispiel</strong> – kein echter Fall. Der Auslöser ist dennoch alltäglich: Unternehmen ziehen um, wechseln die Rechtsform, bekommen eine neue Geschäftsführung oder übernehmen beim Relaunch veraltete Inhalte.</p><!-- /wp:paragraph -->
<!-- wp:shortcode -->[phinix_theme_picture name="website-pruefen-checkliste.webp" alt="Abstrakte Prüfung eines Website-Footers mit drei vollständigen und einem offenen Punkt" class="article-support-visual"]<!-- /wp:shortcode -->
<!-- wp:heading --><h2 class="wp-block-heading">Was § 5 DDG für geschäftliche Websites verlangt</h2><!-- /wp:heading -->
<!-- wp:paragraph --><p>Nach <a href="https://www.gesetze-im-internet.de/ddg/__5.html" target="_blank" rel="noopener noreferrer">§ 5 des Digitale-Dienste-Gesetzes</a> müssen Anbieter geschäftsmäßiger, in der Regel gegen Entgelt angebotener digitaler Dienste bestimmte Informationen bereithalten. Sie müssen leicht erkennbar, unmittelbar erreichbar und ständig verfügbar sein.</p><!-- /wp:paragraph -->
<!-- wp:paragraph --><p>Dazu gehören insbesondere der vollständige Name oder die Firma und eine ladungsfähige Anschrift. Bei juristischen Personen kommen unter anderem Rechtsform und vertretungsberechtigte Person hinzu. Abhängig vom Unternehmen können außerdem Register und Registernummer, Umsatzsteuer-Identifikationsnummer, Angaben zur Aufsichtsbehörde oder berufsrechtliche Informationen erforderlich sein. Eine E-Mail-Adresse sowie Angaben für eine schnelle elektronische Kontaktaufnahme gehören ebenfalls zu den Pflichtinformationen.</p><!-- /wp:paragraph -->
<!-- wp:heading --><h2 class="wp-block-heading">Was bei falschen oder fehlenden Angaben passieren kann</h2><!-- /wp:heading -->
<!-- wp:paragraph --><p>Wer erforderliche Informationen nicht, nicht richtig oder nicht vollständig verfügbar hält, kann nach <a href="https://www.gesetze-im-internet.de/ddg/__33.html" target="_blank" rel="noopener noreferrer">§ 33 DDG</a> ordnungswidrig handeln. Für diesen Verstoß sieht das Gesetz eine Geldbuße von bis zu 50.000 Euro vor. Diese Obergrenze ist keine automatische Rechnung und keine Aussage darüber, welche Sanktion in einem konkreten Fall verhängt würde.</p><!-- /wp:paragraph -->
<!-- wp:paragraph --><p>Zusätzlich können wettbewerbsrechtliche Ansprüche eine Rolle spielen. Eine Abmahnung soll nach <a href="https://www.gesetze-im-internet.de/uwg_2004/__13.html" target="_blank" rel="noopener noreferrer">§ 13 UWG</a> die Möglichkeit schaffen, einen Streit ohne Gerichtsverfahren beizulegen. Mahnt ein Mitbewerber einen Verstoß gegen gesetzliche Informations- oder Kennzeichnungspflichten im elektronischen Geschäftsverkehr oder bei digitalen Diensten ab, ist sein Anspruch auf Ersatz der Abmahnaufwendungen nach § 13 Absatz 4 Nummer 1 UWG ausgeschlossen. Das bedeutet nicht, dass ein Impressumsfehler folgenlos bleibt: Beseitigungs- oder Unterlassungsansprüche, Verfahren anderer berechtigter Stellen sowie eigene Beratungs- und mögliche Gerichtskosten können weiterhin relevant werden.</p><!-- /wp:paragraph -->
<!-- wp:heading --><h2 class="wp-block-heading">Impressum prüfen: die kompakte Checkliste</h2><!-- /wp:heading -->
<!-- wp:list {"className":"article-checklist"} --><ul class="wp-block-list article-checklist"><!-- wp:list-item --><li>Ist das Impressum eindeutig bezeichnet und von jeder Seite leicht erreichbar?</li><!-- /wp:list-item --><!-- wp:list-item --><li>Sind Firma oder vollständiger Name und eine aktuelle Anschrift angegeben?</li><!-- /wp:list-item --><!-- wp:list-item --><li>Stimmen Rechtsform und vertretungsberechtigte Person?</li><!-- /wp:list-item --><!-- wp:list-item --><li>Sind E-Mail-Adresse und ein geeigneter direkter Kontaktweg vorhanden?</li><!-- /wp:list-item --><!-- wp:list-item --><li>Sind Registergericht und Registernummer angegeben, falls erforderlich?</li><!-- /wp:list-item --><!-- wp:list-item --><li>Sind Umsatzsteuer-ID oder Wirtschafts-ID aufgeführt, sofern vorhanden?</li><!-- /wp:list-item --><!-- wp:list-item --><li>Sind bei erlaubnispflichtigen oder reglementierten Tätigkeiten zusätzliche Angaben nötig?</li><!-- /wp:list-item --><!-- wp:list-item --><li>Wurde das Impressum nach Umzug, Umfirmierung oder Wechsel der Geschäftsführung aktualisiert?</li><!-- /wp:list-item --><!-- wp:list-item --><li>Passen die Angaben auch zu den geschäftlichen Social-Media-Profilen?</li><!-- /wp:list-item --></ul><!-- /wp:list -->
<!-- wp:heading --><h2 class="wp-block-heading">Finde Auffälligkeiten, bevor sie zum Problem werden</h2><!-- /wp:heading -->
<!-- wp:paragraph --><p>Ein Website-Check kann offensichtliche Lücken, veraltete Angaben und technische Auffälligkeiten früh sichtbar machen. Öffne das Impressum einmal vom Handy aus. Vergleiche die dort genannte Anschrift mit deiner letzten Rechnung und teste den Kontaktlink. Wenn du Unterstützung bei der technischen Umsetzung brauchst, erreichst du Janine direkt per WhatsApp.</p><!-- /wp:paragraph -->
<!-- wp:buttons {"className":"article-cta"} --><div class="wp-block-buttons article-cta"><!-- wp:button {"className":"is-style-outline"} --><div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="https://wa.me/4917655376651?text=Hallo%20Phinix%20Media%2C%20ich%20m%C3%B6chte%20meine%20Website%20pr%C3%BCfen%20lassen." target="_blank" rel="noopener noreferrer">Per WhatsApp anfragen · +49 176 5537 6651</a></div><!-- /wp:button --></div><!-- /wp:buttons -->
<!-- wp:group {"className":"article-legal-note","layout":{"type":"constrained"}} --><div class="wp-block-group article-legal-note"><!-- wp:paragraph --><p><strong>Hinweis:</strong> Dieser Beitrag enthält allgemeine Informationen und keine Rechtsberatung. Ein automatisierter oder redaktioneller Website-Check kann Hinweise auf mögliche Auffälligkeiten geben, ersetzt aber keine anwaltliche Prüfung des Einzelfalls.</p><!-- /wp:paragraph --><!-- wp:paragraph --><p><strong>Rechtsstand: 7. Oktober 2026.</strong> Amtliche Quellen: <a href="https://www.gesetze-im-internet.de/ddg/__5.html" target="_blank" rel="noopener noreferrer">§ 5 DDG</a>, <a href="https://www.gesetze-im-internet.de/ddg/__33.html" target="_blank" rel="noopener noreferrer">§ 33 DDG</a>, <a href="https://www.gesetze-im-internet.de/uwg_2004/__13.html" target="_blank" rel="noopener noreferrer">§ 13 UWG</a> und die <a href="https://www.medienanstalt-nrw.de/aufsicht/transparenz-im-internet.html" target="_blank" rel="noopener noreferrer">Landesanstalt für Medien NRW</a>.</p><!-- /wp:paragraph --></div><!-- /wp:group -->';
}

function phinix_rundgaenge_article_content() {
    return file_get_contents( get_theme_file_path( 'content/virtuelle-rundgaenge-branchen.html' ) );
}

function phinix_echo_3_article_content() {
    return file_get_contents( get_theme_file_path( 'content/echo-3-meshes-iphone-3d-scan.html' ) );
}

function phinix_nfc_article_content() {
    return file_get_contents( get_theme_file_path( 'content/nfc-google-bewertungen.html' ) );
}

require_once get_theme_file_path( 'inc/nfc-selector.php' );

function phinix_markenidentitaet_article_content() {
    return file_get_contents( get_theme_file_path( 'content/markenidentitaet-wiedererkennung.html' ) );
}

/* Older installations keep the editor's copy of the Website-Check post on theme updates. */
function phinix_is_managed_website_check( $post_id ) {
    return $post_id && 'impressum-pruefen-website-check' === get_post_field( 'post_name', $post_id )
        && get_post_meta( $post_id, '_phinix_article', true );
}

function phinix_is_retired_check_url( $url ) {
    if ( ! is_string( $url ) || ! $url ) { return false; }
    $url = trim( $url );
    if ( preg_match( '~^(?:[\w.-]+\.)?complioneer\.(?:de|eu)(?:[/:?#]|$)~i', $url ) ) { $url = '//' . $url; }
    $host = wp_parse_url( $url, PHP_URL_HOST );
    return is_string( $host ) && (bool) preg_match( '~(?:^|\.)complioneer\.(?:de|eu)$~i', rtrim( $host, '.' ) );
}

add_filter( 'render_block', function ( $html, $block ) {
    if ( false === stripos( $html, 'complioneer' ) || ! phinix_is_managed_website_check( get_the_ID() ) ) { return $html; }
    $tags = new WP_HTML_Tag_Processor( $html );
    while ( $tags->next_tag( 'A' ) ) {
        if ( ! phinix_is_retired_check_url( $tags->get_attribute( 'href' ) ) ) { continue; }
        if ( 'core/button' === $block['blockName'] && 'Website mit Complioneer prüfen ↗' === trim( wp_strip_all_tags( $html ) ) ) { return ''; }
        // Keep custom link labels, surrounding markup and all unrelated destinations.
        $tags->remove_attribute( 'href' );
        $tags->remove_attribute( 'target' );
        $tags->remove_attribute( 'rel' );
        $tags->remove_class( 'wp-block-button__link' );
        $tags->remove_class( 'wp-element-button' );
    }
    return $tags->get_updated_html();
}, 10, 2 );

function phinix_visible_article_mentions( $post_id, $mentions ) {
    if ( ! $mentions || ! phinix_is_managed_website_check( $post_id ) ) { return $mentions; }
    return array_values( array_filter( $mentions, function ( $mention ) {
        return ! isset( $mention['url'] ) || ! phinix_is_retired_check_url( $mention['url'] );
    } ) );
}

function phinix_editorial_articles() {
    return array(
        'markenidentitaet-wiedererkennung' => array(
            'post_type' => 'post',
            'title' => 'Markenidentität – woran Kunden dich wiedererkennen',
            'excerpt' => 'Würdest du deinen Lieblingskaffee ohne Namen im Regal finden? Eine fiktive Bochumer Rösterei, IKEA und Coca-Cola zeigen, wie Wiedererkennung über mehrere Kanäle funktioniert.',
            'content' => 'phinix_markenidentitaet_article_content',
            'seo_title' => 'Markenidentität und Wiedererkennung | Phinix Media',
            'seo_description' => 'Was macht eine Marke wiedererkennbar? Entdecke die Psychologie dahinter an IKEA, Coca-Cola und einer Rösterei. Mit einem kurzen Test für deinen Markenauftritt.',
            'image' => 'assets/images/articles/markenidentitaet-roesterei.webp',
            'image_width' => 1440,
            'image_height' => 810,
            'image_alt' => 'Orangefarbener Kreis auf dem Ladenschild einer Rösterei mit Backsteinfassade',
            'schema_type' => 'BlogPosting',
            'about' => array(
                array( '@type' => 'Thing', 'name' => 'Markenidentität' ),
                array( '@type' => 'Thing', 'name' => 'Wiedererkennung' ),
                array( '@type' => 'Thing', 'name' => 'Corporate Design' ),
            ),
        ),
        'virtuelle-rundgaenge-branchen' => array(
            'post_type' => 'post',
            'title' => 'Vom Spielertunnel bis zur Hotelsuite – was virtuelle Rundgänge zeigen können',
            'excerpt' => 'Ein Blick vom Tribünensitz beantwortet andere Fragen als ein Drohnenflug. Entdecke, wie Stadien, Hotels, Immobilien und Museen virtuelle Rundgänge einsetzen können.',
            'content' => 'phinix_rundgaenge_article_content',
            'related_article' => 'echo-3-meshes-iphone-3d-scan',
            'seo_title' => 'Virtuelle Rundgänge für Stadien, Hotels & mehr | Phinix Media',
            'seo_description' => 'Vom Stadion über die Hotelsuite bis zur Werkhalle. Entdecke an konkreten Beispielen, wann sich ein Drohnenfilm, eine 360°-Tour oder ein interaktives 3D-Modell lohnt.',
            'image' => 'assets/images/articles/3d-stadionmodell.webp',
            'image_width' => 1440,
            'image_height' => 810,
            'image_alt' => 'Illustration eines Stadionmodells mit Blick auf Spielfeld, Tribünen und Loge',
            'schema_type' => 'BlogPosting',
            'about' => array(
                array( '@type' => 'Thing', 'name' => 'Virtueller 360°-Rundgang' ),
                array( '@type' => 'Thing', 'name' => 'Interaktive 3D-Stadionpräsentation' ),
                array( '@type' => 'Thing', 'name' => 'Drohnenfilm' ),
            ),
        ),
        PHINIX_SCREENS_SLUG => array(
            'post_type' => 'page',
            'title' => 'Digital Signage im Ruhrgebiet – wo lohnt sich dein Werbespot?',
            'excerpt' => 'Vom Café um die Ecke bis zum Konzert in Bochum. Drei Beispiele zeigen, wie du Ort, Uhrzeit und Motiv für digitale Außenwerbung in deiner Region auswählst.',
            'content' => 'phinix_screens_article_content',
            'seo_title' => 'Digital Signage im Ruhrgebiet und Umgebung | PHINIX.SCREENS',
            'seo_description' => 'Digitale Außenwerbung im Ruhrgebiet, am Niederrhein und im Münsterland planen. Drei Beispiele zeigen, wie Standort, Uhrzeit und Werbemotiv zusammenpassen.',
            'image' => 'assets/images/people/phinix-brand-stage.webp',
            'image_width' => 1600,
            'image_height' => 900,
            'image_alt' => 'Inszeniertes Phinix Media Markenmotiv mit Kevin und Janine',
            'schema_type' => 'Article',
            'about' => array(
                array( '@type' => 'Thing', 'name' => 'Digitale Außenwerbung' ),
                array( '@type' => 'Thing', 'name' => 'Digital Signage' ),
                array( '@type' => 'Place', 'name' => 'Ruhrgebiet' ),
                array( '@type' => 'Place', 'name' => 'Niederrhein' ),
                array( '@type' => 'Place', 'name' => 'Münsterland' ),
                array( '@type' => 'Thing', 'name' => 'PHINIX.SCREENS', 'url' => 'https://www.phinix-screens.com/' ),
            ),
        ),
        'impressum-pruefen-website-check' => array(
            'post_type' => 'post',
            'title' => '2.500 bis 200.000 Euro wegen eines Impressumsfehlers?',
            'excerpt' => 'Welche Folgen fehlende oder veraltete Impressumsangaben wirklich haben können, was § 5 DDG verlangt und welche Punkte Unternehmen prüfen sollten.',
            'content' => 'phinix_website_check_article_content',
            'seo_title' => 'Impressum prüfen: Folgen von Fehlern | Phinix Media',
            'seo_description' => 'Fehlende Impressumsangaben können Unterlassungsansprüche und Bußgelder auslösen. Erfahre, was Unternehmen prüfen sollten – mit Website-Check.',
            'image' => 'assets/images/articles/website-pruefen-impressum-hero.webp',
            'image_width' => 1672,
            'image_height' => 941,
            'image_alt' => 'Laptop mit abstraktem Website-Check und orangefarbener Prüflinie',
            'schema_type' => 'BlogPosting',
            'about' => array(
                array( '@type' => 'Thing', 'name' => 'Impressumspflicht' ),
                array( '@type' => 'Thing', 'name' => 'Digitale-Dienste-Gesetz' ),
                array( '@type' => 'Thing', 'name' => 'Website-Check' ),
            ),
        ),
        'echo-3-meshes-iphone-3d-scan' => array(
            'post_type' => 'post',
            'title' => 'Echo-3 und Meshes – welches Haus passt zu uns?',
            'excerpt' => 'Drei Häuser und nur ein freier Samstag. Wie eine Familie mit virtuellen Besichtigungen zwei Fahrten spart und ihren Esstisch schon vor dem Umzug zur Probe aufstellt.',
            'content' => 'phinix_echo_3_article_content',
            'related_article' => 'virtuelle-rundgaenge-branchen',
            'seo_title' => 'Virtuelle Hausbesichtigung mit Echo-3 Mesh | Phinix Media',
            'seo_description' => 'Drei Immobilien bequem von zu Hause besichtigen. Wie eine Familie mit Echo-3 Mesh ihren Esstisch platziert und im Beispiel 60 Euro und fast vier Stunden spart.',
            'image' => 'assets/images/articles/echo-3-hausbesichtigung.webp',
            'image_width' => 1440,
            'image_height' => 810,
            'image_alt' => 'Esszimmer mit Blick in den Garten und orangefarbenem Dreiecksnetz über Tisch, Stuhl und Parkett',
            'schema_type' => 'BlogPosting',
            'about' => array(
                array( '@type' => 'Thing', 'name' => 'Virtuelle Hausbesichtigung' ),
                array( '@type' => 'Thing', 'name' => 'Immobilienvermarktung' ),
                array( '@type' => 'City', 'name' => 'Bottrop' ),
                array( '@type' => 'Thing', 'name' => 'Echo-3', 'url' => 'https://spaitial.ai/blog/echo-3-release' ),
                array( '@type' => 'Thing', 'name' => 'Echo-3 Mesh', 'url' => 'https://spaitial.ai/blog/echo-3-mesh-release' ),
                array( '@type' => 'Thing', 'name' => '3D Gaussian Splatting' ),
                array( '@type' => 'Thing', 'name' => 'Texturiertes Dreiecksnetz' ),
            ),
        ),
        'nfc-google-bewertungen' => array(
            'post_type' => 'post',
            'title' => 'Google-Bewertungen per NFC – Karte oder Aufsteller?',
            'excerpt' => 'Ein Graupapagei an der Kasse, eine Karte in der Rechnungsmappe. Welcher Weg zum Bewertungsformular passt zu deinen Gästen? Vergleiche drei Beispiele.',
            'content' => 'phinix_nfc_article_content',
            'related_article' => 'markenidentitaet-wiedererkennung',
            'seo_title' => 'NFC-Karten und Aufsteller für Google-Bewertungen | PHINIX.MEDIA',
            'seo_description' => 'Wie kommen Gäste direkt zur Google-Bewertung? Vergleiche NFC-Karten mit QR-Code, 3D-Aufsteller und Maskottchen für Tisch, Empfang und Ladentheke.',
            'image' => 'assets/images/articles/nfc-aufsteller-google.webp',
            'image_width' => 1100,
            'image_height' => 619,
            'image_alt' => 'Ein Smartphone an der NFC-Markierung eines Aufstellers mit Graupapagei für Google-Bewertungen',
            'schema_type' => 'BlogPosting',
            'about' => array(
                array( '@type' => 'Thing', 'name' => 'NFC-Karten und NFC-Aufsteller', 'url' => 'https://kevin1337pro.github.io/phinix-nfc/' ),
                array( '@type' => 'Thing', 'name' => 'Google-Bewertungen' ),
                array( '@type' => 'Thing', 'name' => 'QR-Code' ),
            ),
        ),
    );
}

/* A root post slug can arrive as a page request with pretty permalinks in Playground. */
add_action( 'parse_request', function ( $wp ) {
    $requested = trim( (string) $wp->request, '/' );
    if ( '' === $requested || false !== strpos( $requested, '/' ) || isset( $wp->query_vars['preview'] ) ) { return; }
    $bundled = phinix_editorial_articles();
    $known_post = isset( $bundled[ $requested ] ) && 'post' === $bundled[ $requested ]['post_type'];
    if ( ! $known_post ) {
        if ( '/%postname%/' !== get_option( 'permalink_structure' ) || get_page_by_path( $requested ) ) { return; }
        // Leave working WordPress routes (authors, dates, archives, feeds, etc.) to core.
        if ( array_diff( array_keys( $wp->query_vars ), array( 'pagename', 'name', 'error' ) ) ) { return; }
        $post = get_page_by_path( $requested, OBJECT, array( 'post' ) );
        if ( ! $post || 'publish' !== $post->post_status || get_permalink( $post ) !== home_url( '/' . $requested . '/' ) ) { return; }
    }
    $wp->query_vars['name'] = $requested;
    $wp->query_vars['post_type'] = 'post';
    unset( $wp->query_vars['pagename'], $wp->query_vars['page_id'], $wp->query_vars['error'] );
}, 1 );

function phinix_article_metadata( $article ) {
    return array(
        '_phinix_seo_title' => $article['seo_title'],
        '_phinix_seo_description' => $article['seo_description'],
        '_phinix_article' => '1',
        '_phinix_article_image' => $article['image'],
        '_phinix_article_image_width' => $article['image_width'],
        '_phinix_article_image_height' => $article['image_height'],
        '_phinix_article_image_alt' => $article['image_alt'],
        '_phinix_article_schema_type' => $article['schema_type'],
        '_phinix_article_about' => wp_json_encode( $article['about'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ),
        '_phinix_article_mentions' => wp_json_encode( $article['mentions'] ?? array(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ),
    );
}

// Only the explicit setup action upgrades installed articles. A custom body may
// describe a different subject, so keep its title, artwork and search data together.
function phinix_upgrade_article_defaults( $post, $article, $old ) {
    if ( $post->post_type !== $article['post_type'] || ! current_user_can( 'edit_post', $post->ID ) ) { return 0; }
    $content = call_user_func( $article['content'] );
    if ( ! $content ) { return new WP_Error( 'phinix_article_missing', 'Artikelinhalt fehlt.' ); }

    $changes = array();
    if ( $post->post_content !== $content ) {
        if ( hash( 'sha256', $post->post_content ) !== $old['content_sha256'] ) { return 0; }
        $changes['post_content'] = $content;
    }
    foreach ( array( 'post_title' => 'title', 'post_excerpt' => 'excerpt' ) as $field => $key ) {
        if ( $post->$field === $old[ $key ] && $post->$field !== $article[ $key ] ) {
            $changes[ $field ] = $article[ $key ];
        }
    }

    // Rechecking each value also repairs interrupted upgrades on the next run.
    $previous = phinix_article_metadata( array_replace( $article, $old ) );
    $metadata = phinix_article_metadata( $article );
    $image = get_post_meta( $post->ID, '_phinix_article_image', true );
    if ( $image && $image !== $previous['_phinix_article_image'] && $image !== $article['image'] ) {
        unset( $metadata['_phinix_article_image_alt'] );
    }
    foreach ( $metadata as $key => $value ) {
        $stored = get_post_meta( $post->ID, $key, true );
        if ( ! metadata_exists( 'post', $post->ID, $key ) || ( $stored === $previous[ $key ] && $stored !== $value ) ) {
            $changes['meta_input'][ $key ] = $value;
        }
    }
    if ( ! $changes ) { return 0; }
    $changes['ID'] = $post->ID;
    return wp_update_post( wp_slash( $changes ), true );
}

function phinix_install_editorial_articles( $status = 'draft' ) {
    $result = array( 'created' => array(), 'skipped' => array(), 'errors' => array() );
    $previous = json_decode( file_get_contents( get_theme_file_path( 'content/article-defaults-0.13.json' ) ), true );
    foreach ( phinix_editorial_articles() as $slug => $article ) {
        $renamed = false;
        if ( PHINIX_SCREENS_SLUG === $slug ) {
            $post = phinix_screens_page();
            if ( ! $post && get_page_by_path( $slug, OBJECT, array( 'page', 'post', 'attachment' ) ) ) {
                // Never claim an existing unrelated page or create a suffixed duplicate.
                $result['skipped'][] = $slug;
                continue;
            }
        } else {
            $post = get_page_by_path( $slug, OBJECT, array( 'page', 'post' ) );
        }
        if ( $post && PHINIX_SCREENS_LEGACY_SLUG === $post->post_name ) {
            if ( ! current_user_can( 'edit_post', $post->ID ) ) {
                $result['skipped'][] = $slug;
                continue;
            }
            $id = wp_update_post( array( 'ID' => $post->ID, 'post_name' => $slug ), true );
            if ( is_wp_error( $id ) ) {
                $result['errors'][] = $id->get_error_message();
                continue;
            }
            $post = get_post( $id );
            $renamed = true;
        }
        if ( $post && isset( $previous[ $slug ] ) && '1' === get_post_meta( $post->ID, '_phinix_article', true ) ) {
            $updated = phinix_upgrade_article_defaults( $post, $article, $previous[ $slug ] );
            if ( is_wp_error( $updated ) ) {
                $result['errors'][] = $updated->get_error_message();
            } elseif ( $updated || $renamed ) {
                $result['updated'][] = $slug;
            } else {
                $result['skipped'][] = $slug;
            }
            continue;
        }
        if ( $post ) {
            $id = $post->ID;
            $result['skipped'][] = $slug;
        } else {
            $id = wp_insert_post( array(
                'post_type' => $article['post_type'],
                'post_status' => 'publish' === $status ? 'publish' : 'draft',
                'post_name' => $slug,
                'post_title' => $article['title'],
                'post_excerpt' => $article['excerpt'],
                'post_content' => call_user_func( $article['content'] ),
            ), true );
            if ( is_wp_error( $id ) ) {
                $result['errors'][] = $id->get_error_message();
                continue;
            }
            $result['created'][] = $slug;
        }
        foreach ( phinix_article_metadata( $article ) as $key => $value ) {
            if ( '' === get_post_meta( $id, $key, true ) ) { update_post_meta( $id, $key, $value ); }
        }
    }
    if ( empty( $result['errors'] ) ) { unset( $result['errors'] ); }
    return $result;
}
