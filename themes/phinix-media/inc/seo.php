<?php
/** Search metadata. A detected SEO plugin owns the complete SEO output instead. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

// Do not expose the WordPress version in public markup or feeds.
remove_action( 'wp_head', 'wp_generator' );
add_filter( 'the_generator', '__return_empty_string' );

// The public brand site is German even when a minimal Playground lacks language packs.
add_filter( 'language_attributes', function ( $output ) {
    if ( is_admin() ) { return $output; }
    if ( preg_match( '/\blang=("|\')[^"\']*\1/i', $output ) ) {
        return preg_replace( '/\blang=("|\')[^"\']*\1/i', 'lang="de-DE"', $output, 1 );
    }
    return 'lang="de-DE" ' . $output;
}, 20 );

function phinix_seo_external_owner() {
    $external = defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' ) || defined( 'THE_SEO_FRAMEWORK_VERSION' );
    if ( class_exists( 'Jetpack' ) && is_callable( array( 'Jetpack', 'is_module_active' ) ) ) {
        $external = $external || Jetpack::is_module_active( 'seo-tools' );
    }
    return (bool) apply_filters( 'phinix_seo_external_owner', $external );
}

function phinix_business_data() {
    // Public business contact information: phinix.media/impressum/, checked 2026-09-04.
    // No opening hours, walk-in availability, extra branches or review scores asserted.
    return array(
        'name' => 'PHINIX.MEDIA', 'alternate_name' => 'Phinix Media', 'city' => 'Gelsenkirchen',
        'owner' => 'Kevin Stumpe', 'vat_id' => 'DE369075395',
        'partner' => 'Janine Machmüller', 'partner_email' => 'janine@phinix.media',
        'street' => 'Buerelterstraße 27', 'postal_code' => '45896', 'country' => 'DE',
        'phone' => '+4917655376651', 'phone_display' => '0176 55376651',
        'email' => 'kontakt@phinix.media', 'areas' => array( 'Gelsenkirchen', 'Gladbeck', 'Bottrop', 'Dorsten', 'Bochum' ),
    );
}

function phinix_service_area_text() {
    $cities = phinix_business_data()['areas'];
    $last = array_pop( $cities );
    return implode( ', ', $cities ) . ' und ' . $last;
}

function phinix_absolute_theme_file_uri( $path ) {
    $url = get_theme_file_uri( $path );
    if ( preg_match( '#^https?://#i', $url ) ) { return $url; }
    if ( 0 === strpos( $url, '//' ) ) { return ( is_ssl() ? 'https:' : 'http:' ) . $url; }
    return home_url( '/' . ltrim( $url, '/' ) );
}

function phinix_seo_page_data() {
    if ( is_front_page() && ! is_paged() ) {
        return array(
            'title' => 'PHINIX.MEDIA – Werbeagentur in Gelsenkirchen fürs Ruhrgebiet',
            'description' => 'Webdesign, Branding, SEO und Digital Signage aus Gelsenkirchen. Kevin Stumpe und Janine Machmüller planen mit dir den Auftritt deines Unternehmens im Ruhrgebiet.',
            'url' => home_url( '/' ), 'name' => 'PHINIX.MEDIA – Werbeagentur in Gelsenkirchen',
        );
    }
    if ( ! is_singular() || post_password_required() ) { return null; }
    $id = get_queried_object_id();
    $title = get_post_meta( $id, '_phinix_seo_title', true );
    $description = get_post_meta( $id, '_phinix_seo_description', true );
    if ( ! $description ) { $description = wp_trim_words( wp_strip_all_tags( get_the_excerpt( $id ) ), 28, '…' ); }
    return array(
        'title' => $title ? $title : get_the_title( $id ) . ' | Phinix Media',
        'description' => $description, 'url' => get_permalink( $id ),
        'name' => get_the_title( $id ), 'id' => $id,
    );
}

add_filter( 'pre_get_document_title', function ( $title ) {
    if ( phinix_seo_external_owner() ) { return $title; }
    if ( is_404() ) { return 'Seite nicht gefunden | Phinix Media'; }
    $data = phinix_seo_page_data();
    return $data ? $data['title'] : $title;
}, 20 );

add_action( 'wp', function () {
    if ( ! phinix_seo_external_owner() && phinix_seo_page_data() ) { remove_action( 'wp_head', 'rel_canonical' ); }
} );

add_action( 'wp_head', function () {
    if ( phinix_seo_external_owner() ) { return; }
    $data = phinix_seo_page_data();
    if ( ! $data ) { return; }
    echo '<link rel="canonical" href="' . esc_url( $data['url'] ) . '">' . "\n";
    if ( $data['description'] ) {
        echo '<meta name="description" content="' . esc_attr( $data['description'] ) . '">' . "\n";
    }
    $business = phinix_business_data();
    $is_article = ! empty( $data['id'] ) && ( is_singular( 'post' ) || get_post_meta( $data['id'], '_phinix_article', true ) );
    // Jetpack normally owns social metadata on WordPress.com; do not emit a second set.
    if ( ! class_exists( 'Jetpack' ) ) {
        $social = array( 'og:type' => $is_article ? 'article' : 'website', 'og:locale' => 'de_DE', 'og:site_name' => $business['name'], 'og:title' => $data['title'], 'og:description' => $data['description'], 'og:url' => $data['url'] );
        foreach ( $social as $property => $value ) {
            echo '<meta property="' . esc_attr( $property ) . '" content="' . esc_attr( $value ) . '">' . "\n";
        }
        $twitter_card = 'summary';
        $social_image = phinix_absolute_theme_file_uri( 'assets/images/people/phinix-brand-stage.webp' );
        $social_image_width = 1600;
        $social_image_height = 900;
        $social_image_alt = 'Phinix Media – Webdesign, Branding und Marketing aus dem Ruhrgebiet';
        if ( is_page_template( 'stands' ) ) {
            $model = phinix_stand_model();
            $social_image = phinix_absolute_theme_file_uri( $model ? 'assets/stands/' . $model['id'] . '.webp' : 'assets/stands/noir-titel.webp' );
            $social_image_width = $model ? 1100 : 1942;
            $social_image_height = $model ? 1100 : 809;
            $social_image_alt = $model ? 'NFC-Aufsteller ' . $model['name'] . ' – ' . $model['subtitle'] : 'NFC-Aufsteller Noir am Empfang';
        }
        if ( $is_article ) {
            echo '<meta property="article:published_time" content="' . esc_attr( get_the_date( DATE_W3C, $data['id'] ) ) . '">' . "\n";
            echo '<meta property="article:modified_time" content="' . esc_attr( get_the_modified_date( DATE_W3C, $data['id'] ) ) . '">' . "\n";
            $social_image_path = get_post_meta( $data['id'], '_phinix_article_image', true );
            if ( $social_image_path ) {
                $social_image = phinix_absolute_theme_file_uri( $social_image_path );
                $social_image_width = absint( get_post_meta( $data['id'], '_phinix_article_image_width', true ) );
                $social_image_height = absint( get_post_meta( $data['id'], '_phinix_article_image_height', true ) );
                $social_image_alt = get_post_meta( $data['id'], '_phinix_article_image_alt', true );
            } elseif ( has_post_thumbnail( $data['id'] ) ) {
                $attachment = get_post_thumbnail_id( $data['id'] );
                $cover = wp_get_attachment_image_src( $attachment, 'large' );
                if ( $cover ) {
                    list( $social_image, $social_image_width, $social_image_height ) = $cover;
                    $social_image_alt = get_post_meta( $attachment, '_wp_attachment_image_alt', true ) ?: $data['name'];
                }
            }
        }
        if ( $social_image ) {
            echo '<meta property="og:image" content="' . esc_url( $social_image ) . '">' . "\n";
            if ( $social_image_width ) { echo '<meta property="og:image:width" content="' . (int) $social_image_width . '">' . "\n"; }
            if ( $social_image_height ) { echo '<meta property="og:image:height" content="' . (int) $social_image_height . '">' . "\n"; }
            if ( $social_image_alt ) { echo '<meta property="og:image:alt" content="' . esc_attr( $social_image_alt ) . '">' . "\n"; }
            echo '<meta name="twitter:image" content="' . esc_url( $social_image ) . '">' . "\n";
            if ( $social_image_alt ) { echo '<meta name="twitter:image:alt" content="' . esc_attr( $social_image_alt ) . '">' . "\n"; }
            $twitter_card = 'summary_large_image';
        }
        echo '<meta name="twitter:card" content="' . esc_attr( $twitter_card ) . '">' . "\n";
    }
    $home = home_url( '/' );
    $org = array(
        '@type' => 'LocalBusiness', '@id' => $home . '#organization',
        'name' => $business['name'], 'alternateName' => $business['alternate_name'], 'url' => $home,
        'legalName' => $business['owner'],
        'description' => 'Werbeagentur von Kevin Stumpe in Gelsenkirchen für Webdesign, Branding und Marketing in Kooperation mit der selbstständigen Designerin Janine Machmüller.',
        'contactPoint' => array(
            '@type' => 'ContactPoint', 'contactType' => 'Kundenbetreuung',
            'name' => $business['partner'], 'email' => $business['partner_email'],
        ),
        'telephone' => $business['phone'], 'email' => $business['email'],
        'logo' => phinix_absolute_theme_file_uri( 'assets/icons/apple-touch-icon.png' ),
        'image' => phinix_absolute_theme_file_uri( 'assets/images/people/kevin-janine-dark.webp' ),
        'knowsAbout' => array( 'Webdesign', 'WordPress', 'Responsive Webdesign', 'Branding', 'Corporate Design', 'Logodesign', 'Grafikdesign', 'Printdesign', 'Content-Marketing', 'Social-Media-Marketing', 'Suchmaschinenoptimierung', 'Local SEO', 'Generative Engine Optimization', 'Digital Signage', 'Virtuelle 360°-Rundgänge', '3D-Stadionpräsentationen' ),
        'address' => array( '@type' => 'PostalAddress', 'streetAddress' => $business['street'], 'postalCode' => $business['postal_code'], 'addressLocality' => $business['city'], 'addressCountry' => $business['country'] ),
        'areaServed' => array_map( function ( $name ) { return array( '@type' => 'City', 'name' => $name ); }, $business['areas'] ),
    );
    $instagram = get_option( 'phinix_social_instagram', phinix_social_channels()['instagram'][1] );
    if ( $instagram ) { $org['sameAs'] = array( esc_url_raw( $instagram ) ); }
    $webpage = array( '@type' => 'WebPage', '@id' => $data['url'] . '#webpage', 'url' => $data['url'], 'name' => $data['name'], 'description' => $data['description'], 'inLanguage' => 'de-DE', 'isPartOf' => array( '@id' => $home . '#website' ) );
    $website = array(
        '@type' => 'WebSite', '@id' => $home . '#website', 'url' => $home,
        'name' => $business['name'], 'alternateName' => $business['alternate_name'],
        'inLanguage' => 'de-DE', 'publisher' => array( '@id' => $org['@id'] ),
    );
    $graph = array( $org, $website );
    if ( is_front_page() ) {
        $webpage['mainEntity'] = array( '@id' => $org['@id'] );
    } else {
        $webpage['breadcrumb'] = array( '@id' => $data['url'] . '#breadcrumb' );
        $model = phinix_stand_model();
        $crumbs = array( array( '@type' => 'ListItem', 'position' => 1, 'name' => 'Startseite', 'item' => $home ) );
        if ( $model ) {
            $crumbs[] = array( '@type' => 'ListItem', 'position' => 2, 'name' => 'NFC-Aufsteller', 'item' => home_url( '/nfc-aufsteller/' ) );
        }
        $crumbs[] = array( '@type' => 'ListItem', 'position' => count( $crumbs ) + 1, 'name' => $data['name'], 'item' => $data['url'] );
        $graph[] = array( '@type' => 'BreadcrumbList', '@id' => $data['url'] . '#breadcrumb', 'itemListElement' => $crumbs );
        if ( $model ) {
            $webpage['mainEntity'] = array( '@id' => $data['url'] . '#product' );
            $graph[] = array(
                '@type' => 'Product', '@id' => $data['url'] . '#product', 'name' => $data['name'],
                'url' => $data['url'], 'description' => $data['description'], 'brand' => array( '@id' => $org['@id'] ),
                'image' => phinix_absolute_theme_file_uri( 'assets/stands/' . $model['id'] . '.webp' ),
                'offers' => array(
                    '@type' => 'Offer', 'url' => $data['url'], 'priceCurrency' => 'EUR', 'price' => $model['price'],
                    'priceSpecification' => array( '@type' => 'UnitPriceSpecification', 'price' => $model['price'], 'priceCurrency' => 'EUR', 'valueAddedTaxIncluded' => false ),
                ),
            );
        }
        $service = get_post_meta( get_queried_object_id(), '_phinix_service', true );
        if ( $service ) {
            $webpage['mainEntity'] = array( '@id' => $data['url'] . '#service' );
            $graph[] = array( '@type' => 'Service', '@id' => $data['url'] . '#service', 'name' => $service, 'description' => $data['description'], 'url' => $data['url'], 'provider' => array( '@id' => $home . '#organization' ), 'areaServed' => $org['areaServed'] );
        }
        if ( $is_article ) {
            $article_id = $data['url'] . '#article';
            $image_path = get_post_meta( get_queried_object_id(), '_phinix_article_image', true );
            $schema_type = get_post_meta( get_queried_object_id(), '_phinix_article_schema_type', true );
            $schema_type = in_array( $schema_type, array( 'Article', 'BlogPosting' ), true ) ? $schema_type : 'BlogPosting';
            $about = json_decode( (string) get_post_meta( get_queried_object_id(), '_phinix_article_about', true ), true );
            $mentions = json_decode( (string) get_post_meta( get_queried_object_id(), '_phinix_article_mentions', true ), true );
            if ( ! is_array( $about ) ) { $about = array(); }
            if ( ! is_array( $mentions ) ) { $mentions = array(); }
            $mentions = phinix_visible_article_mentions( get_queried_object_id(), $mentions );
            $webpage['mainEntity'] = array( '@id' => $article_id );
            $article = array(
                '@type' => $schema_type, '@id' => $article_id, 'url' => $data['url'],
                'headline' => $data['name'], 'description' => $data['description'],
                'inLanguage' => 'de-DE', 'articleSection' => phinix_news_topic( get_post( $data['id'] ) ),
                'datePublished' => get_the_date( DATE_W3C, get_queried_object_id() ),
                'dateModified' => get_the_modified_date( DATE_W3C, get_queried_object_id() ),
                'image' => $image_path ? phinix_absolute_theme_file_uri( $image_path ) : ( get_the_post_thumbnail_url( $data['id'], 'large' ) ?: phinix_absolute_theme_file_uri( 'assets/images/people/phinix-brand-stage.webp' ) ),
                'author' => array( '@id' => $home . '#organization' ),
                'publisher' => array( '@id' => $home . '#organization' ),
                'mainEntityOfPage' => array( '@id' => $data['url'] . '#webpage' ),
            );
            if ( $about ) { $article['about'] = $about; }
            if ( phinix_is_screens_page() ) {
                // These regions describe campaign planning, not the inventory of bookable displays.
                $regions = array_values( array_filter( $about, static function ( $topic ) {
                    return ( $topic['@type'] ?? '' ) === 'Place';
                } ) );
                if ( $regions ) {
                    $mentions[] = array(
                        '@type' => 'Service', 'name' => 'Planung und Gestaltung von digitaler Außenwerbung',
                        'serviceType' => 'Digital Signage', 'areaServed' => $regions,
                        'provider' => array( '@id' => $org['@id'] ),
                    );
                }
            }
            if ( $mentions ) { $article['mentions'] = $mentions; }
            $graph[] = $article;
        }
    }
    $graph[] = $webpage;
    echo '<script type="application/ld+json" id="phinix-structured-data">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $graph ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . '</script>' . "\n";
}, 5 );

add_filter( 'wp_robots', function ( $robots ) {
    if ( ! phinix_seo_external_owner() && empty( $robots['noindex'] ) ) { $robots['max-image-preview'] = 'large'; }
    return $robots;
} );

add_action( 'add_meta_boxes', function () {
    if ( phinix_seo_external_owner() ) { return; }
    add_meta_box( 'phinix-seo', 'Phinix – Suchergebnis', function ( $post ) {
        wp_nonce_field( 'phinix_save_seo', 'phinix_seo_nonce' );
        echo '<p><label for="phinix-seo-title">SEO-Titel</label><input class="widefat" id="phinix-seo-title" name="phinix_seo_title" value="' . esc_attr( get_post_meta( $post->ID, '_phinix_seo_title', true ) ) . '"></p>';
        echo '<p><label for="phinix-seo-description">Beschreibung</label><textarea class="widefat" id="phinix-seo-description" name="phinix_seo_description" rows="3">' . esc_textarea( get_post_meta( $post->ID, '_phinix_seo_description', true ) ) . '</textarea></p>';
        echo '<p>Google kann Titel und Beschreibung für eine Suchanfrage anders darstellen. Bei einem SEO-Plugin werden dessen Einstellungen verwendet.</p>';
    }, array( 'page', 'post' ), 'normal' );
} );

add_action( 'save_post', function ( $post_id ) {
    if ( ! isset( $_POST['phinix_seo_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['phinix_seo_nonce'] ) ), 'phinix_save_seo' ) || ! current_user_can( 'edit_post', $post_id ) || wp_is_post_revision( $post_id ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) { return; }
    foreach ( array( 'title', 'description' ) as $field ) {
        if ( isset( $_POST[ 'phinix_seo_' . $field ] ) ) { update_post_meta( $post_id, '_phinix_seo_' . $field, sanitize_text_field( wp_unslash( $_POST[ 'phinix_seo_' . $field ] ) ) ); }
    }
} );
