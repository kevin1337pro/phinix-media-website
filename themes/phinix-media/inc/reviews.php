<?php
/** Public Google Maps excerpts. No map, API key, widgets or cookies on page load. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function phinix_google_reviews() {
    // Update the excerpts, dates and snapshot date together after checking the linked originals.
    $reviews = array(
        array(
            'name' => 'La Familia', 'stars' => 5, 'month' => 'Oktober 2026',
            'text' => 'Alles wird verständlich erklärt und auf die eigenen Wünsche eingegangen.',
            'url'  => 'https://www.google.com/maps/reviews/data=!4m8!14m7!1m6!2m5!1sCi9DQUlRQUNvZENodHljRjlvT2w5VWNsZDRjWFpJY1Zsc05EVXRjR0V3TURoVVJFRRAB!2m1!1s0x0:0xc450edc1e49b2b14!3m1!1s2@1:CAIQACodChtycF9oOl9Ucld4cXZIcVlsNDUtcGEwMDhUREE%7C%7C?hl=de',
        ),
        array(
            'name' => 'Las Palmas', 'stars' => 4, 'month' => 'Oktober 2026',
            'text' => 'Vom ersten Kontakt an hatte ich einen guten Eindruck.',
            'url'  => 'https://www.google.com/maps/reviews/data=!4m8!14m7!1m6!2m5!1sCi9DQUlRQUNvZENodHljRjlvT21OdmRGaFROWHB1YjNSVE1tTkJVREpXUzJnelJWRRAB!2m1!1s0x0:0xc450edc1e49b2b14!3m1!1s2@1:CAIQACodChtycF9oOmNvdFhTNXpub3RTMmNBUDJWS2gzRVE%7C%7C?hl=de',
        ),
        array(
            'name' => 'Erika Schächtel', 'stars' => 5, 'month' => 'Oktober 2026',
            'text' => 'Bin super zufrieden!',
            'url'  => 'https://www.google.com/maps/reviews/data=!4m8!14m7!1m6!2m5!1sCi9DQUlRQUNvZENodHljRjlvT21wTllrNTFRa05VVTA0eVVWTnpWRUZ4UzIxeGVIYxAB!2m1!1s0x0:0xc450edc1e49b2b14!3m1!1s2@1:CAIQACodChtycF9oOmpNYk51QkNUU04yUVNzVEFxS21xeHc%7C%7C?hl=de',
        ),
        array(
            'name' => 'Forest Engineer', 'stars' => 5, 'month' => 'Dezember 2026',
            'text' => 'Super 👌',
            'url'  => 'https://www.google.com/maps/reviews/data=!4m8!14m7!1m6!2m5!1sCi9DQUlRQUNvZENodHljRjlvT25sbGVtcFhaRFZEWkZSWk9FbElWRVJyVUVKWWVsRRAB!2m1!1s0x0:0xc450edc1e49b2b14!3m1!1s2@1:CAIQACodChtycF9oOnllempXZDVDZFRZOElIVERrUEJYelE%7C%7C?hl=de',
        ),
    );
    $count = count( $reviews );
    $score = round( array_sum( array_column( $reviews, 'stars' ) ) / $count, 1 );
    $label = number_format( $score, 1, ',', '.' );
    $read = 'https://www.google.com/maps/place/Phinix+Media/@51.6083688,7.2353394,10z/data=!4m8!3m7!1s0xae2d7611429c3011:0xc450edc1e49b2b14!8m2!3d51.6083688!4d7.2353394!9m1!1b1!16s%2Fg%2F11zfjpf365';
    $write = 'https://search.google.com/local/writereview?placeid=ChIJETCcQhF2La4RFCub5MHtUMQ';
    ob_start();
    ?>
    <section class="section reviews" id="bewertungen" aria-labelledby="reviews-title" data-reviews>
        <div class="reviews__summary">
            <p class="eyebrow">Google-Bewertungen</p>
            <h2 class="section-title" id="reviews-title">Kundenstimmen<span>.</span></h2>
            <div class="reviews__score">
                <strong><?php echo esc_html( $label ); ?><span class="screen-reader-text"> von 5 Sternen</span></strong>
                <div>
                    <?php phinix_review_stars( $score ); ?>
                    <a href="<?php echo esc_url( $read ); ?>" rel="noopener noreferrer" target="_blank"><?php echo (int) $count; ?> Rezensionen auf Google</a>
                </div>
            </div>
            <p class="reviews__date">Auszüge · Stand 30. Dezember 2026</p>
        </div>
        <div class="reviews__slider" role="group" aria-roledescription="Karussell" aria-label="Google-Rezensionen">
            <div class="reviews__track" id="review-track" tabindex="0" role="group" aria-label="Rezensionen durchblättern">
                <?php foreach ( $reviews as $index => $review ) : ?>
                    <figure class="review" aria-label="<?php echo (int) ( $index + 1 ); ?> von <?php echo (int) $count; ?>">
                        <div class="review__rating">
                            <svg aria-hidden="true" viewBox="0 0 52 38" width="52" height="38" fill="currentColor"><path d="M0 38V23L12 0h12L15 21h7v17zm28 0V23L40 0h12l-9 21h7v17z"/></svg>
                            <?php phinix_review_stars( $review['stars'] ); ?>
                            <span class="screen-reader-text"><?php echo (int) $review['stars']; ?> von 5 Sternen</span>
                        </div>
                        <blockquote cite="<?php echo esc_url( $review['url'] ); ?>"><?php echo esc_html( $review['text'] ); ?></blockquote>
                        <figcaption>
                            <a href="<?php echo esc_url( $review['url'] ); ?>" aria-label="<?php echo esc_attr( 'Originalrezension von ' . $review['name'] . ' auf Google' ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $review['name'] ); ?></a>
                            <span><?php echo esc_html( $review['month'] ); ?></span>
                        </figcaption>
                    </figure>
                <?php endforeach; ?>
            </div>
            <div class="reviews__controls" hidden>
                <span class="reviews__position" aria-live="polite" aria-atomic="true"></span>
                <span class="reviews__progress" aria-hidden="true"></span>
                <?php foreach ( array( 'prev' => 'Vorherige Bewertung', 'next' => 'Nächste Bewertung' ) as $action => $text ) : ?>
                    <button type="button" data-review="<?php echo esc_attr( $action ); ?>" aria-label="<?php echo esc_attr( $text ); ?>" aria-controls="review-track">
                        <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 12h17M13 5l7 7-7 7"/></svg>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>
        <a class="reviews__write wp-element-button" href="<?php echo esc_url( $write ); ?>" target="_blank" rel="noopener noreferrer">
            <svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><path d="m3 16 13-13a2 2 0 0 1 3 0l2 2a2 2 0 0 1 0 3L8 21l-6 1zM14 5l5 5M3 16l5 5"/></svg>
            Bewertung schreiben<span class="screen-reader-text"> auf Google</span>
        </a>
    </section>
    <?php
    return ob_get_clean();
}

function phinix_review_stars( $score ) {
    echo '<span class="reviews__stars" aria-hidden="true">';
    for ( $i = 0; $i < 5; $i++ ) {
        $percent = round( 100 * min( 1, max( 0, $score - $i ) ) );
        printf( '<span style="--star-fill:%d%%"></span>', (int) $percent );
    }
    echo '</span>';
}

add_action( 'init', function () {
    register_block_type( 'phinix/google-reviews', array(
        'api_version' => 3,
        'supports' => array( 'inserter' => false ),
        'render_callback' => 'phinix_google_reviews',
    ) );
} );
