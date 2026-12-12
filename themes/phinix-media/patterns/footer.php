<?php
/**
 * Title: Phinix – Footer
 * Slug: phinix/footer
 * Categories: phinix
 * Inserter: no
 */
if ( ! defined( "ABSPATH" ) ) { exit; }
?>
<!-- wp:group {"className":"site-footer","layout":{"type":"flex","justifyContent":"space-between","flexWrap":"wrap"}} --><div class="wp-block-group site-footer"><!-- wp:paragraph {"className":"wordmark"} --><p class="wordmark"><a href="<?php echo esc_url( home_url( "/" ) ); ?>">PHINIX.MEDIA</a></p><!-- /wp:paragraph -->
<!-- wp:group {"className":"footer-business","layout":{"type":"default"}} --><div class="wp-block-group footer-business">
<!-- wp:group {"className":"footer-detail","layout":{"type":"default"}} -->
<div class="wp-block-group footer-detail">
<!-- wp:html -->
<?php phinix_kontur_icon( 'standort', 'dunkel', 28 ); ?>
<!-- /wp:html -->
<!-- wp:paragraph --><p><strong>PHINIX.MEDIA · Kevin Stumpe</strong><br>Buerelterstraße 27 · 45896 Gelsenkirchen<br>Für Unternehmen in <?php echo esc_html( phinix_service_area_text() ); ?></p><!-- /wp:paragraph -->
</div><!-- /wp:group -->
<!-- wp:group {"className":"footer-detail","layout":{"type":"default"}} -->
<div class="wp-block-group footer-detail">
<!-- wp:html -->
<?php phinix_kontur_icon( 'telefon', 'dunkel', 28 ); ?>
<!-- /wp:html -->
<!-- wp:paragraph --><p><a href="tel:+4917655376651">0176 55376651</a><br><a href="mailto:kontakt@phinix.media">kontakt@phinix.media</a></p><!-- /wp:paragraph -->
</div><!-- /wp:group -->
</div><!-- /wp:group -->
<!-- wp:phinix/social-profiles /-->
<!-- wp:group {"className":"legal-links","layout":{"type":"flex"}} --><div class="wp-block-group legal-links"><!-- wp:paragraph --><p><a href="<?php echo esc_url( home_url( "/impressum/" ) ); ?>">Impressum</a></p><!-- /wp:paragraph -->
<!-- wp:paragraph --><p><a href="<?php echo esc_url( home_url( "/datenschutz/" ) ); ?>">Datenschutz</a></p><!-- /wp:paragraph -->
</div><!-- /wp:group -->
</div><!-- /wp:group -->
