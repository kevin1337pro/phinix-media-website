<?php
/** Local, keyboard-operable comparison of PHINIX.MEDIA NFC designs. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'wp_enqueue_scripts', function () {
    if ( is_singular() && has_shortcode( get_post_field( 'post_content', get_queried_object_id() ), 'phinix_nfc_selector' ) ) {
        wp_enqueue_style( 'phinix-nfc', get_theme_file_uri( 'assets/nfc.css' ), array( 'phinix-media' ), wp_get_theme()->get( 'Version' ) );
    }
} );

add_shortcode( 'phinix_nfc_selector', function () {
    $base = 'https://kevin1337pro.github.io/phinix-nfc/';
    $group = wp_unique_id( 'nfc-' );
    $examples = array(
        array(
            'place' => 'Am Tisch',
            'title' => 'NFC-Karte',
            'price' => 49,
            'image' => 'nfc-karten.webp',
            'width' => 1122,
            'height' => 1402,
            'alt' => 'Vier Karten mit QR-Code für Google, Tripadvisor, Instagram und Facebook',
            'text' => 'Die flache Karte passt neben den Beleg. Wer gerade auf den Rest der Gruppe wartet, kann den Link direkt am Platz öffnen.',
            'path' => '#karten',
            'action' => 'Karten vergleichen',
        ),
        array(
            'place' => 'Am Empfang',
            'title' => 'Noir',
            'price' => 99,
            'image' => 'nfc-noir.webp',
            'width' => 600,
            'height' => 600,
            'alt' => 'Runder schwarzer 3D-Aufsteller mit goldfarbenem Rand und NFC-Symbol',
            'text' => 'Am Hoteltresen steht das Schild auf der Gästeseite. Während die Rechnung aus dem Drucker kommt, ist die Markierung in Reichweite.',
            'path' => 'noir/',
            'action' => 'Noir ansehen',
        ),
        array(
            'place' => 'An der Theke',
            'title' => 'Pizzaiolo',
            'price' => 249,
            'image' => 'nfc-pizzaiolo.webp',
            'width' => 600,
            'height' => 600,
            'alt' => 'Ein kleiner Tomatenkoch hält eine Pizza mit der NFC-Markierung in der Mitte',
            'text' => 'An der Theke greift das Maskottchen die Form der Pizza auf. Sein Platz neben der Kasse lässt genug Raum zum Bezahlen.',
            'path' => 'forno/',
            'action' => 'Pizzaiolo ansehen',
        ),
    );
    ob_start(); ?>
    <fieldset class="nfc-picker">
        <legend class="screen-reader-text">NFC-Produkt nach Einsatzort auswählen</legend>
        <div class="nfc-picker__grid">
            <?php foreach ( $examples as $index => $item ) : $id = $group . '-' . $index; ?>
                <input type="radio" name="<?php echo esc_attr( $group ); ?>" id="<?php echo esc_attr( $id ); ?>" value="<?php echo esc_attr( $item['title'] ); ?>" aria-controls="<?php echo esc_attr( $id ); ?>-panel" <?php checked( 0, $index ); ?>>
                <label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $item['place'] ); ?></label>
                <div class="nfc-picker__panel" id="<?php echo esc_attr( $id ); ?>-panel">
                    <img src="<?php echo esc_url( get_theme_file_uri( 'assets/images/articles/' . $item['image'] ) ); ?>" width="<?php echo (int) $item['width']; ?>" height="<?php echo (int) $item['height']; ?>" alt="<?php echo esc_attr( $item['alt'] ); ?>" loading="lazy" decoding="async">
                    <div class="nfc-picker__copy">
                        <h3><?php echo esc_html( $item['title'] ); ?></h3>
                        <p class="nfc-picker__price"><?php echo (int) $item['price']; ?> € netto pro Stück</p>
                        <p><?php echo esc_html( $item['text'] ); ?></p>
                        <a href="<?php echo esc_url( $base . $item['path'] ); ?>"><?php echo esc_html( $item['action'] ); ?></a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <p class="nfc-picker__note">Designbeispiele für Unternehmen. Alle Preise zzgl. MwSt. und einmalig 5,90 € netto Versand innerhalb Deutschlands.</p>
    </fieldset>
    <?php return ob_get_clean();
} );
