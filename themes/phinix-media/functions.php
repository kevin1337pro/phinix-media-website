<?php
/** Phinix Media theme setup. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'after_setup_theme', function () {
    add_theme_support( 'wp-block-styles' );
    add_theme_support( 'editor-styles' );
    add_editor_style( 'assets/theme.css' );
} );

add_action( 'wp_head', function () {
    if ( has_site_icon() ) { return; }
    // Keep the original Brand Kit SVG, with PNG fallbacks for older clients and iOS.
    $icon_url = static function ( $name ) {
        return add_query_arg( 'ver', '0.16.1', get_theme_file_uri( 'assets/icons/' . $name ) );
    };
    ?>
    <link rel="icon" type="image/png" sizes="96x96" href="<?php echo esc_url( $icon_url( 'favicon-96.png' ) ); ?>">
    <link rel="icon" type="image/svg+xml" sizes="any" href="<?php echo esc_url( $icon_url( 'favicon.svg' ) ); ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?php echo esc_url( $icon_url( 'apple-touch-icon.png' ) ); ?>">
    <?php
} );

add_action( 'wp_enqueue_scripts', function () {
    $version = wp_get_theme()->get( 'Version' );
    $style_file = get_theme_file_path( 'assets/theme.css' );
    $style_version = is_readable( $style_file ) ? $version . '.' . filemtime( $style_file ) : $version;
    wp_enqueue_style( 'phinix-media', get_theme_file_uri( 'assets/theme.css' ), array(), $style_version );
    if ( is_front_page() ) {
        wp_enqueue_style( 'phinix-reviews', get_theme_file_uri( 'assets/reviews.css' ), array( 'phinix-media' ), $version );
        wp_enqueue_script( 'phinix-reviews', get_theme_file_uri( 'assets/reviews.js' ), array(), $version, array( 'strategy' => 'defer', 'in_footer' => true ) );
    }
    if ( is_page( '3d-rundgaenge' ) ) {
        wp_enqueue_style( 'phinix-stadion-demo', get_theme_file_uri( 'assets/stadion-demo.css' ), array( 'phinix-media' ), $version );
        wp_enqueue_script( 'phinix-stadion-demo', get_theme_file_uri( 'assets/stadion-demo.js' ), array(), $version, array( 'strategy' => 'defer', 'in_footer' => true ) );
    }
    wp_enqueue_script( 'phinix-gsap', get_theme_file_uri( 'assets/gsap.min.js' ), array(), '3.13.0', array( 'strategy' => 'defer', 'in_footer' => true ) );
    wp_enqueue_script( 'phinix-motion', get_theme_file_uri( 'assets/motion.js' ), array( 'phinix-gsap' ), $version, array( 'strategy' => 'defer', 'in_footer' => true ) );
} );

add_action( 'init', function () {
    register_block_pattern_category( 'phinix', array( 'label' => 'Phinix Media' ) );
} );

// Frontend accessibility labels stay German even in a minimal Playground
// installation where the WordPress language pack is not available.
add_filter( 'gettext', function ( $translation, $text ) {
    if ( is_admin() ) { return $translation; }
    $labels = array(
        'Skip to content' => 'Zum Inhalt springen',
        'Menu'            => 'Menü',
        'Open menu'       => 'Menü öffnen',
        'Close menu'      => 'Menü schließen',
    );
    return isset( $labels[ $text ] ) ? $labels[ $text ] : $translation;
}, 20, 2 );

// Templates and page content already saved in the Site Editor keep their original
// HTML. Clean only the theme's former link labels at render time, without rewriting posts.
add_filter( 'render_block', function ( $html ) {
	if ( false === strpos( $html, '↗' ) && false === strpos( $html, '↓' ) ) { return $html; }

	static $labels = array(
		'3D-Rundgänge und Drohnenfilm entdecken',
		'3D-Rundgänge, virtuelle 360°-Touren und Drohnenfilm',
		'Alle Beiträge ansehen',
		'Branding und Corporate Design',
		'Branding und Logodesign entdecken',
		'Branding, Logodesign und Corporate Design',
		'Digitale Außenwerbung in Gladbeck mit PHINIX.SCREENS',
		'Faktencheck und Checkliste lesen',
		'Janine auf Instagram',
		'Lokales SEO und GEO entdecken',
		'Markenidentität – woran Kunden dich wiedererkennen',
		'Marketing und Content entdecken',
		'Marketing und Content planen',
		'Marketing, Content und Social Media',
		'Meine Rundgang-Idee besprechen',
		'Neu im Ratgeber: Impressum prüfen – welche Folgen Fehler wirklich haben',
		'PHINIX.SCREENS besuchen',
		'PHINIX.SCREENS kennenlernen',
		'Per WhatsApp anfragen · +49 176 5537 6651',
		'Projekt besprechen',
		'Projekt per E-Mail besprechen',
		'SEO und KI-Sichtbarkeit verbessern',
		'Stadion-Demo starten',
		'Suchmaschinenoptimierung, Local SEO und GEO',
		'Visitenkarten und Printdesign entdecken',
		'Visitenkarten, Printdesign und Geschäftsausstattung',
		'Vom Spielertunnel bis zur Hotelsuite – was virtuelle Rundgänge zeigen können',
		'Webdesign und WordPress entdecken',
		'Webdesign und WordPress-Websites',
		'Website erstellen lassen',
		'Weiter entdecken',
	);
	return preg_replace_callback(
		'~(<a\b[^>]*>)([^<>]*?) (?:↗|↓|<span aria-hidden="true">↗</span>)</a>~u',
		static function ( $link ) use ( $labels ) {
			return in_array( $link[2], $labels, true ) ? $link[1] . $link[2] . '</a>' : $link[0];
		},
		$html
	);
} );

require_once get_theme_file_path( 'inc/seo.php' );
require_once get_theme_file_path( 'inc/legal-pages.php' );
require_once get_theme_file_path( 'inc/service-pages.php' );
require_once get_theme_file_path( 'inc/articles.php' );
require_once get_theme_file_path( 'inc/news.php' );
require_once get_theme_file_path( 'inc/social.php' );
require_once get_theme_file_path( 'inc/reviews.php' );
require_once get_theme_file_path( 'inc/stands.php' );

/** Output a decorative Kontur icon with a still image for reduced motion. */
function phinix_kontur_icon( $motif, $surface, $size ) {
    $directory = 'assets/images/kontur/' . $surface . '/';
    ?>
    <picture class="kontur-picture">
        <source media="(prefers-reduced-motion: reduce)" srcset="<?php echo esc_url( get_theme_file_uri( $directory . 'statisch/' . $motif . '.svg' ) ); ?>">
        <img class="kontur-icon" src="<?php echo esc_url( get_theme_file_uri( $directory . $motif . '.svg' ) ); ?>" width="<?php echo (int) $size; ?>" height="<?php echo (int) $size; ?>" alt="" loading="lazy" decoding="async">
    </picture>
    <?php
}

function phinix_breadcrumbs() {
    if ( ! is_singular() || is_front_page() ) { return ''; }
    return '<nav class="phinix-breadcrumbs" aria-label="Brotkrümelnavigation"><a href="' . esc_url( home_url( '/' ) ) . '">Startseite</a><span aria-hidden="true"> / </span><span aria-current="page">' . esc_html( get_the_title( get_queried_object_id() ) ) . '</span></nav>';
}
add_shortcode( 'phinix_breadcrumbs', 'phinix_breadcrumbs' );
add_action( 'init', function () {
    register_block_type( 'phinix/breadcrumbs', array(
        'api_version' => 3,
        'supports' => array( 'inserter' => false ),
        'render_callback' => 'phinix_breadcrumbs',
    ) );
} );
