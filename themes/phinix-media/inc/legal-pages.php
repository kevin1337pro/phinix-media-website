<?php
/**
 * Managed legal pages for the static, tracking-free Phinix Media website.
 *
 * The installer only creates missing pages or replaces content that was created
 * by this installer (including the former, explicit blueprint placeholder).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function phinix_legal_heading( $text ) {
    return '<!-- wp:heading --><h2 class="wp-block-heading">' . esc_html( $text ) . '</h2><!-- /wp:heading -->';
}

function phinix_legal_paragraph( $html ) {
    return '<!-- wp:paragraph --><p>' . wp_kses_post( $html ) . '</p><!-- /wp:paragraph -->';
}

function phinix_legal_list( $items ) {
    $out = '<!-- wp:list --><ul class="wp-block-list">';
    foreach ( $items as $item ) {
        $out .= '<!-- wp:list-item --><li>' . wp_kses_post( $item ) . '</li><!-- /wp:list-item -->';
    }
    return $out . '</ul><!-- /wp:list -->';
}

function phinix_provider_details() {
    $business = phinix_business_data();
    return phinix_legal_paragraph( sprintf(
        '<strong>%s</strong><br>PHINIX.MEDIA · Einzelunternehmen<br>%s<br>%s %s<br>Deutschland',
        esc_html( $business['owner'] ), esc_html( $business['street'] ),
        esc_html( $business['postal_code'] ), esc_html( $business['city'] )
    ) );
}

function phinix_provider_contact() {
    $business = phinix_business_data();
    return phinix_legal_paragraph( sprintf(
        'Telefon: <a href="tel:%1$s">%2$s</a><br>E-Mail: <a href="mailto:%3$s">%3$s</a>',
        esc_attr( $business['phone'] ), esc_html( $business['phone_display'] ), esc_attr( $business['email'] )
    ) );
}

function phinix_imprint_content() {
    $business = phinix_business_data();
    $out  = phinix_legal_heading( 'Diensteanbieter' );
    $out .= phinix_legal_paragraph( 'Angaben gemäß <a href="https://www.gesetze-im-internet.de/ddg/__5.html">§ 5 Digitale-Dienste-Gesetz (DDG)</a> und § 18 Abs. 1 Medienstaatsvertrag (MStV)' );
    $out .= phinix_provider_details();
    $out .= phinix_legal_heading( 'Kontakt' );
    $out .= phinix_provider_contact();
    $out .= phinix_legal_heading( 'Umsatzsteuer' );
    $out .= phinix_legal_paragraph( 'Umsatzsteuer-Identifikationsnummer von Kevin Stumpe gemäß § 27a UStG<br><strong>' . esc_html( $business['vat_id'] ) . '</strong>' );
    $out .= phinix_legal_heading( 'Vertragspartner und Kooperation' );
    $out .= phinix_legal_paragraph( 'Kevin Stumpe betreibt diese Website und schließt die Verträge über die Leistungen von PHINIX.MEDIA im eigenen Namen ab.' );
    $out .= phinix_legal_paragraph( sprintf(
        '%1$s arbeitet als selbstständige Kooperationspartnerin im Auftrag von Kevin Stumpe. Sie betreut Kundenanfragen und übernimmt Designaufgaben.<br>E-Mail: <a href="mailto:%2$s">%2$s</a>',
        esc_html( $business['partner'] ), esc_attr( $business['partner_email'] )
    ) );
    $out .= phinix_legal_heading( 'Redaktionelle Verantwortung' );
    $out .= phinix_legal_paragraph( sprintf(
        'Verantwortlich für die journalistisch-redaktionellen Beiträge im Blog gemäß <a href="https://www.gesetze-bayern.de/Content/Document/MStV-18">§ 18 Abs. 2 MStV</a><br><strong>%s</strong><br>%s<br>%s %s<br>Deutschland',
        esc_html( $business['owner'] ), esc_html( $business['street'] ),
        esc_html( $business['postal_code'] ), esc_html( $business['city'] )
    ) );
    $out .= phinix_legal_heading( 'Verbraucherschlichtung' );
    $out .= phinix_legal_paragraph( 'Für Kevin Stumpe besteht keine gesetzliche oder vertragliche Verpflichtung zur Teilnahme an einem Streitbeilegungsverfahren vor einer Verbraucherschlichtungsstelle (§ 36 VSBG).' );
    return $out;
}

function phinix_privacy_content() {
    $out  = phinix_legal_paragraph( '<strong>Stand: Dezember 2026</strong>' );
    $out .= phinix_legal_paragraph( 'Diese Datenschutzerklärung erläutert, welche personenbezogenen Daten beim Besuch dieser Website und bei einer Kontaktaufnahme verarbeitet werden. Die öffentlich bereitgestellte Website verwendet nach aktuellem technischen Stand keine Analyse-, Marketing- oder Profiling-Dienste und keine extern geladenen Schriftarten.' );

    $out .= phinix_legal_heading( '1. Verantwortlicher' );
    $out .= phinix_provider_details();
    $out .= phinix_provider_contact();

    $out .= phinix_legal_heading( '2. Bereitstellung der Website und Server-Protokolle' );
    $out .= phinix_legal_paragraph( 'Beim Aufruf der Website verarbeitet die ausliefernde Server-Infrastruktur technisch erforderliche Verbindungsdaten. Dazu können insbesondere IP-Adresse, Zeitpunkt, angeforderte Datei, übertragene Datenmenge, Browser, Betriebssystem, Referrer und Zugriffsstatus gehören. Die Verarbeitung ist erforderlich, um die Website sicher und zuverlässig auszuliefern, Angriffe zu erkennen und technische Fehler zu beheben.' );
    $out .= phinix_legal_paragraph( 'Rechtsgrundlage ist Art. 6 Abs. 1 lit. f DSGVO. Das berechtigte Interesse liegt in der sicheren, stabilen und missbrauchsfreien Bereitstellung des Online-Angebots. Einzelheiten zur Speicherdauer und zu etwaigen Empfängern richten sich nach der tatsächlich eingesetzten Server- und Hosting-Konfiguration.' );

    $out .= phinix_legal_heading( '3. Kontaktaufnahme' );
    $out .= phinix_legal_paragraph( 'Wenn du per E-Mail oder Telefon Kontakt aufnimmst, verarbeiten wir die von dir übermittelten Angaben, um deine Anfrage zu beantworten und die Kommunikation zu dokumentieren. Die Rechtsgrundlage ist Art. 6 Abs. 1 lit. b DSGVO, soweit es um vorvertragliche oder vertragliche Kommunikation geht, und im Übrigen Art. 6 Abs. 1 lit. f DSGVO aufgrund unseres Interesses an einer sachgerechten Bearbeitung von Anfragen.' );
    $out .= phinix_legal_paragraph( 'Janine Machmüller unterstützt Kevin Stumpe als selbstständige Kooperationspartnerin bei der Kundenbetreuung und Gestaltung. Wenn du sie direkt anschreibst oder sie deine Anfrage bearbeitet, erhält sie die dafür erforderlichen Kontaktdaten, Nachrichten und Projektunterlagen.' );
    $out .= phinix_legal_paragraph( 'Wir löschen die dabei anfallenden Daten, wenn die Anfrage abschließend bearbeitet ist und keine gesetzlichen Aufbewahrungspflichten oder berechtigten Gründe für eine weitere Speicherung bestehen.' );

    $out .= phinix_legal_heading( '4. Externe Links und WhatsApp' );
    $out .= phinix_legal_paragraph( 'Diese Website enthält Links zu externen Angeboten, unter anderem zu PHINIX.SCREENS, unseren Social-Media-Profilen und WhatsApp. Eine Verbindung zum jeweiligen Anbieter wird erst hergestellt, wenn du den Link aktiv öffnest. Ab diesem Zeitpunkt gelten die Datenschutzbestimmungen des externen Anbieters. Bei WhatsApp ist insbesondere eine Verarbeitung durch den Anbieter Meta möglich. Nutze alternativ E-Mail oder Telefon, wenn du diesen Dienst nicht verwenden möchtest.' );

    $out .= phinix_legal_paragraph( 'Im NFC-Katalog bleiben deine Merkliste und deine Filterauswahl für die Dauer des Tabs in deinem Browser (sessionStorage). Das ausgewählte Logo wird lokal verarbeitet. Erst wenn du einen Kontaktweg öffnest, übergibt die Seite deinen Entwurf an WhatsApp oder dein E-Mail-Programm. Ein Logo kannst du selbst als Anhang mitgeben.' );
    $out .= phinix_legal_paragraph( 'Wir zeigen öffentliche Google-Rezensionen mit Anzeigename, Bewertungsdatum, Sternen und gegebenenfalls Text. Bei aktivierter Aktualisierung ruft unser Server die Daten von Google für unser Unternehmensprofil ab. Dafür stellt dein Browser keine Verbindung zu Google her.' );

    $out .= phinix_legal_heading( '5. Cookies, Reichweitenmessung und lokale Schriftarten' );
    $out .= phinix_legal_paragraph( 'Die öffentlich zugängliche Website setzt keine Analyse- oder Marketing-Cookies ein und verwendet keine Reichweitenmessung. Die verwendete Schriftart wird lokal von derselben Website ausgeliefert; beim Seitenaufruf entsteht deshalb keine Verbindung zu einem externen Schriftanbieter. Technisch notwendige Cookies können nur in nicht öffentlichen Verwaltungs- oder Anmeldebereichen der zugrunde liegenden Software eingesetzt werden.' );

    $out .= phinix_legal_heading( '6. Deine Rechte' );
    $out .= phinix_legal_paragraph( 'Du hast nach Maßgabe der gesetzlichen Voraussetzungen insbesondere folgende Rechte:' );
    $out .= phinix_legal_list( array(
        'Auskunft über die Verarbeitung deiner personenbezogenen Daten (Art. 15 DSGVO)',
        'Berichtigung unrichtiger Daten (Art. 16 DSGVO)',
        'Löschung (Art. 17 DSGVO) und Einschränkung der Verarbeitung (Art. 18 DSGVO)',
        'Datenübertragbarkeit (Art. 20 DSGVO)',
        'Widerspruch gegen eine Verarbeitung auf Grundlage von Art. 6 Abs. 1 lit. e oder f DSGVO (Art. 21 DSGVO)',
        'Widerruf einer erteilten Einwilligung mit Wirkung für die Zukunft (Art. 7 Abs. 3 DSGVO)',
    ) );
    $out .= phinix_legal_paragraph( 'Zur Ausübung deiner Rechte genügt eine Nachricht an <a href="mailto:kontakt@phinix.media">kontakt@phinix.media</a>.' );

    $out .= phinix_legal_heading( '7. Beschwerderecht' );
    $out .= phinix_legal_paragraph( 'Du hast das Recht, dich bei einer Datenschutzaufsichtsbehörde zu beschweren. Für Nordrhein-Westfalen ist dies die <a href="https://www.ldi.nrw.de/" target="_blank" rel="noopener noreferrer">Landesbeauftragte für Datenschutz und Informationsfreiheit Nordrhein-Westfalen</a>.' );

    $out .= phinix_legal_heading( '8. Aktualisierung dieser Erklärung' );
    $out .= phinix_legal_paragraph( 'Wir passen diese Datenschutzerklärung an, wenn sich die Website, die eingesetzte Server-Infrastruktur oder die rechtlichen Anforderungen ändern.' );
    return $out;
}

function phinix_legal_pages() {
    return array(
        'impressum' => array(
            'title'       => 'Impressum',
            'description' => 'Impressum von PHINIX.MEDIA in Gelsenkirchen. Anbieter und Vertragspartner ist Kevin Stumpe. Kontakt, Kooperation mit Janine Machmüller und Redaktion.',
            'content'     => phinix_imprint_content(),
        ),
        'datenschutz' => array(
            'title'       => 'Datenschutz',
            'description' => 'Datenschutzhinweise von Phinix Media zur Website, Server-Protokollen, Kontaktaufnahme und externen Links.',
            'content'     => phinix_privacy_content(),
        ),
    );
}

function phinix_install_legal_pages( $status = 'draft' ) {
    $created = array();
    $updated = array();
    $skipped = array();
    $legacy_placeholder = 'Entwurfsseite. Die geprüften Angaben werden vor Veröffentlichung ergänzt.';

    // Version 0.13 marked generated pages, but did not yet record the installed text.
    $previous_hashes = array(
        'impressum'   => 'fc1b27def331815afc636f5c4f65b2693054ddf8309eccabd3ea11b95c36436b',
        'datenschutz' => 'aba66425694922284b929bdf4bc7196b2a3bc1a83de84317e4f9f0786db45c21',
    );

    foreach ( phinix_legal_pages() as $slug => $data ) {
        $existing = get_page_by_path( $slug, OBJECT, 'page' );
        $postarr = array(
            'post_type'    => 'page',
            'post_name'    => $slug,
            'post_title'   => $data['title'],
            'post_excerpt' => $data['description'],
            'post_content' => $data['content'],
        );

        if ( $existing ) {
            $managed = '1' === get_post_meta( $existing->ID, '_phinix_managed_legal_page', true );
            $legacy  = trim( wp_strip_all_tags( $existing->post_content ) ) === $legacy_placeholder;
            $installed = get_post_meta( $existing->ID, '_phinix_legal_content_hash', true ) ?: $previous_hashes[ $slug ];
            $original = $managed && hash( 'sha256', $existing->post_content ) === $installed;
            if ( ( ! $original && ! $legacy ) || ! current_user_can( 'edit_post', $existing->ID ) ) {
                $skipped[] = $slug;
                continue;
            }
            if ( $existing->post_content === $data['content'] ) {
                $skipped[] = $slug;
                continue;
            }
            $postarr['ID'] = $existing->ID;
            $result = wp_update_post( $postarr, true );
            if ( is_wp_error( $result ) ) {
                $skipped[] = $slug;
                continue;
            }
            $updated[] = $slug;
            $id = $existing->ID;
        } else {
            $postarr['post_status'] = 'publish' === $status ? 'publish' : 'draft';
            $id = wp_insert_post( $postarr, true );
            if ( is_wp_error( $id ) ) {
                $skipped[] = $slug;
                continue;
            }
            $created[] = $slug;
        }

        update_post_meta( $id, '_phinix_managed_legal_page', '1' );
        update_post_meta( $id, '_phinix_legal_content_hash', hash( 'sha256', get_post_field( 'post_content', $id, 'raw' ) ) );
        update_post_meta( $id, '_phinix_seo_title', $data['title'] . ' | Phinix Media' );
        update_post_meta( $id, '_phinix_seo_description', $data['description'] );
    }

    return array( 'created' => $created, 'updated' => $updated, 'skipped' => $skipped );
}
