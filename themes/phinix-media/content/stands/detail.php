<?php
/** Shared model view for /nfc-aufsteller/{id}/. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

$stands = array_column( $catalog['models'], null, 'id' );
$is_custom = 2 === $model['tier'];
$features = $is_custom
    ? array( 'Individuelle 3D-Modellierung', 'Figur oder eigene Form', 'Sockel mit deinem Logo' )
    : array( '3D-Aufsteller ohne Figur', 'Modell aus der Galerie', 'Oberfläche und Akzente nach Wahl' );
$features[] = 'NFC-Chip mit deinem Link';
$features[] = 'Entwurf zur Freigabe';

$favorite_button = static function ( $stand ) {
    ?>
    <button type="button" class="heart" data-heart="<?php echo esc_attr( $stand['id'] ); ?>" aria-pressed="false" aria-label="<?php echo esc_attr( $stand['name'] . ' merken' ); ?>">
        <svg class="icon i-heart" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.8 5.7C18.6 3.5 15 3.5 12 6.5 9 3.5 5.4 3.5 3.2 5.7.6 8.3 1.6 12 4.1 14.5L12 22l7.9-7.5c2.5-2.5 3.5-6.2.9-8.8Z"/></svg>
    </button>
    <?php
};
?>
<section class="wrap detail">
    <nav class="crumb" aria-label="Brotkrumennavigation">
        <a href="<?php echo esc_url( $base . '#designs' ); ?>">Designgalerie</a> / <?php echo esc_html( $model['name'] ); ?>
    </nav>
    <div class="detail-body">
        <div class="detail-media">
            <div class="photo">
                <button type="button" class="zoom" aria-label="Großansicht öffnen">
                    <img id="product" src="<?php echo esc_url( $assets . $model['id'] . '.webp' ); ?>" width="1100" height="1100" alt="<?php echo esc_attr( 'NFC-Aufsteller ' . $model['name'] . ' – ' . $model['subtitle'] ); ?>">
                    <svg class="icon i-expand" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 9V3h6m6 0h6v6m0 6v6h-6m-6 0H3v-6"/></svg>
                </button>
                <?php if ( 'papagei' === $model['id'] ) : ?>
                    <video id="rotation" controls muted loop playsinline preload="none" poster="<?php echo esc_url( $assets . 'drehung.webp' ); ?>" src="<?php echo esc_url( $assets . 'papagei-360.mp4' ); ?>" hidden aria-label="360°-Modell des Graupapageis"></video>
                <?php endif; ?>
            </div>
            <?php
            if ( 'papagei' === $model['id'] ) :
                // The configurator uses this order for the four finishes and two social platforms.
                $views = array(
                    array( 'papagei', 'Graupapagei', 'papagei-s' ),
                    array( 'papagei-qr', 'Mit QR-Code', 'papagei-qr-s' ),
                    array( 'papagei-natur', 'Einfarbig', 'papagei-natur-s' ),
                    array( 'papagei-ara', 'Ara', 'papagei-ara-s' ),
                    array( 'tap-5', 'Instagram', 'tap-5' ),
                    array( 'tap-3', 'Instagram-Profil', 'tap-3' ),
                    array( 'tap-6', 'Facebook', 'tap-6' ),
                    array( 'tap-4', 'Facebook-Profil', 'tap-4' ),
                );
                ?>
                <div class="variants" id="varianten">
                    <?php foreach ( $views as $index => $view ) : ?>
                        <button type="button" data-variant="<?php echo (int) $index; ?>" data-view="<?php echo esc_attr( $view[0] ); ?>" aria-label="<?php echo esc_attr( $view[1] ); ?>" aria-pressed="<?php echo 0 === $index ? 'true' : 'false'; ?>">
                            <img src="<?php echo esc_url( $assets . $view[2] . '.webp' ); ?>" loading="lazy" alt="">
                        </button>
                    <?php endforeach; ?>
                    <button type="button" data-variant="8" data-view="360" aria-label="360°" aria-pressed="false">360°</button>
                </div>
            <?php endif; ?>
        </div>
        <div class="facts">
            <p class="kicker">NFC-Aufsteller · <?php echo esc_html( $model['pack'] ); ?></p>
            <h1><?php echo esc_html( $model['name'] ); ?><span>.</span><small><?php echo esc_html( $model['audience'] ); ?></small></h1>
            <h2><?php echo esc_html( $model['subtitle'] ); ?></h2>
            <?php foreach ( $model['paragraphs'] as $paragraph ) : ?>
                <p><?php echo esc_html( $paragraph ); ?></p>
            <?php endforeach; ?>
            <div class="bigprice"><b><?php echo esc_html( $model['price'] ); ?> €</b> netto / Stück</div>
            <ul class="checks">
                <?php foreach ( $features as $feature ) : ?>
                    <li><svg class="icon i-tick" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m4 12 5 5L20 6"/></svg><?php echo esc_html( $feature ); ?></li>
                <?php endforeach; ?>
            </ul>
            <div class="actions">
                <button type="button" class="btn hot" data-order="<?php echo esc_attr( $model['id'] ); ?>">Modell anfragen</button>
                <?php $favorite_button( $model ); ?>
            </div>
            <p class="fine">Designbeispiel. Nettopreise für Unternehmen, zzgl. MwSt. und einmalig <?php echo esc_html( number_format( $catalog['shipping']['cents'] / 100, 2, ',', '.' ) ); ?> € Versand in Deutschland. Lieferzeit in Deutschland · <?php echo esc_html( $catalog['shipping']['lead'] ); ?>.<?php if ( $is_custom ) : ?> Umfang und Korrekturen vereinbaren wir vor der Modellierung.<?php endif; ?></p>
            <a class="text-btn card-alternative" href="<?php echo esc_url( $base . '#karten' ); ?>">Flache NFC-Karten ansehen <svg class="icon i-right" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg></a>
        </div>
    </div>
</section>
<section class="wrap related">
    <h2>Weitere Designs<span>.</span></h2>
    <div class="cards">
        <?php foreach ( $model['related'] as $related_id ) : ?>
            <?php $related = $stands[ $related_id ]; ?>
            <article class="card" data-id="<?php echo esc_attr( $related_id ); ?>" data-cat="<?php echo esc_attr( $related['group'] ); ?>">
                <a href="<?php echo esc_url( $base . $related_id . '/' ); ?>" class="cardlink">
                    <div class="cardshot">
                        <img width="600" height="600" src="<?php echo esc_url( $assets . $related_id . '-s.webp' ); ?>" loading="lazy" decoding="async" alt="<?php echo esc_attr( 'NFC-Aufsteller ' . $related['name'] . ' – ' . $related['subtitle'] ); ?>">
                    </div>
                    <div class="cardinfo"><h3><?php echo esc_html( $related['name'] ); ?></h3><span><?php echo esc_html( $related['price'] ); ?> €</span></div>
                    <p><?php echo esc_html( $related['subtitle'] ); ?></p>
                </a>
                <?php $favorite_button( $related ); ?>
            </article>
        <?php endforeach; ?>
    </div>
    <a class="btn border" href="<?php echo esc_url( $base . '#designs' ); ?>">Alle Modelle entdecken</a>
</section>
<dialog id="light" aria-label="<?php echo esc_attr( 'Großansicht ' . $model['name'] ); ?>">
    <button type="button" class="round" data-dismiss aria-label="Großansicht schließen">
        <svg class="icon i-close" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 5 14 14m0-14L5 19"/></svg>
    </button>
    <img alt="<?php echo esc_attr( 'Großansicht ' . $model['name'] ); ?>">
</dialog>
