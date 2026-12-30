<?php
/** NFC catalogue and its WordPress child pages share a template and one product list. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function phinix_stands_catalog() {
    static $catalog;
    if ( null === $catalog ) {
        $catalog = json_decode( file_get_contents( get_theme_file_path( 'content/stands/catalog.json' ) ), true );
    }
    return $catalog;
}

function phinix_install_stands( $status = 'draft' ) {
    $parent = 0;
    $overview = array(
        'id' => 'nfc-aufsteller',
        'name' => 'NFC-Aufsteller für Google-Bewertungen und Instagram-Follower',
        'title' => 'NFC-Aufsteller für Google-Bewertungen & Instagram | PHINIX.MEDIA',
        'description' => 'Google-Bewertungen und Instagram-Follower gewinnen. Entdecke 22 NFC-Aufsteller mit deinem Logo, vergleiche Preise und frage dein Wunschdesign an.',
    );
    foreach ( array_merge( array( $overview ), phinix_stands_catalog()['models'] ) as $entry ) {
        $path = $parent ? 'nfc-aufsteller/' . $entry['id'] : $entry['id'];
        $existing = get_page_by_path( $path );
        if ( $existing ) {
            if ( ! $parent ) {
                if ( 'stands' !== get_page_template_slug( $existing ) ) { return; }
                $parent = $existing->ID;
            }
            continue;
        }
        $id = wp_insert_post( wp_slash( array(
            'post_type' => 'page', 'post_status' => 'publish' === $status ? 'publish' : 'draft',
            'post_name' => $entry['id'], 'post_parent' => $parent,
            'post_title' => $parent ? 'NFC-Aufsteller ' . $entry['name'] : $entry['name'],
            'post_excerpt' => $entry['description'],
            'meta_input' => array(
                '_wp_page_template' => 'stands', '_phinix_seo_title' => $entry['title'],
                '_phinix_seo_description' => $entry['description'],
            ),
        ) ), true );
        if ( is_wp_error( $id ) ) {
            if ( ! $parent ) { return; }
            continue;
        }
        if ( ! $parent ) {
            $parent = $id;
            update_post_meta( $id, '_phinix_service', 'NFC-Aufsteller und NFC-Karten' );
        }
    }
}

function phinix_stand_model() {
    if ( ! is_page_template( 'stands' ) ) { return null; }
    $models = array_column( phinix_stands_catalog()['models'], null, 'id' );
    return $models[ get_post_field( 'post_name', get_queried_object_id() ) ] ?? null;
}

function phinix_stands_render() {
    $base = home_url( '/nfc-aufsteller/' );
    $assets = trailingslashit( get_theme_file_uri( 'assets/stands' ) );
    $catalog = phinix_stands_catalog();
    $model = phinix_stand_model();
    $client = $catalog;
    $client['models'] = array_map( static function ( $entry ) {
        return array_intersect_key( $entry, array_flip( array( 'id', 'name', 'price', 'pack' ) ) );
    }, $catalog['models'] );
    ob_start();
    ?>
    <main class="stands" data-page="<?php echo esc_attr( $model['id'] ?? '' ); ?>" data-assets="<?php echo esc_url( $assets ); ?>">
        <script id="catalog" type="application/json"><?php echo wp_json_encode( $client, JSON_HEX_TAG | JSON_HEX_AMP ); ?></script>
        <nav class="stand-nav" aria-label="NFC-Aufsteller und Karten">
            <div class="wrap">
                <a href="<?php echo esc_url( $base . '#designs' ); ?>">Designs</a>
                <a href="<?php echo esc_url( $base . '#karten' ); ?>">Karten</a>
                <a href="<?php echo esc_url( $base . '#preise' ); ?>">Preise</a>
                <a href="<?php echo esc_url( $base . '#funktion' ); ?>">Demo</a>
                <a href="<?php echo esc_url( $base . '#fragen' ); ?>">FAQ</a>
                <button type="button" class="btn hot" data-order="">Anfragen</button>
            </div>
        </nav>
        <?php require get_theme_file_path( $model ? 'content/stands/detail.php' : 'content/stands/overview.php' ); ?>
        <section class="closeout">
            <div class="wrap">
                <div>
                    <h2>Dein eigenes Motiv<span>.</span></h2>
                    <p>Wir gestalten deinen NFC-Aufsteller in Gelsenkirchen. Welches Motiv passt zu deiner Marke?</p>
                    <p><a href="<?php echo esc_url( home_url( '/nfc-google-bewertungen/' ) ); ?>">Im Blog lesen, wo ein NFC-Aufsteller am besten wirkt</a></p>
                </div>
                <button type="button" class="btn hot" data-order="eigen">Idee besprechen</button>
            </div>
        </section>
        <?php require get_theme_file_path( 'content/stands/request.php' ); ?>
    </main>
    <?php
    return ob_get_clean();
}

add_action( 'init', function () {
    register_block_type( 'phinix/stands', array(
        'api_version' => 3,
        'supports' => array( 'inserter' => false ),
        'render_callback' => 'phinix_stands_render',
    ) );
} );

add_action( 'wp_enqueue_scripts', function () {
    if ( ! is_page_template( 'stands' ) ) { return; }
    $version = wp_get_theme()->get( 'Version' );
    $options = array( 'strategy' => 'defer', 'in_footer' => true );
    wp_enqueue_style( 'phinix-stands', get_theme_file_uri( 'assets/stands/catalog.css' ), array( 'phinix-media' ), $version );
    wp_enqueue_script( 'phinix-stands', get_theme_file_uri( 'assets/stands/catalog.js' ), array(), $version, $options );
    wp_enqueue_script( 'phinix-stands-logo', get_theme_file_uri( 'assets/stands/logo.js' ), array( 'phinix-stands' ), $version, $options );
} );
