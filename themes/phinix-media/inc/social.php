<?php
/** Social profile links and article sharing without embeds or third-party scripts. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function phinix_social_channels() {
    return array(
        'x'         => array( 'X', 'https://x.com/realgoat31337' ),
        'instagram' => array( 'Instagram', 'https://www.instagram.com/phinix.media/' ),
        'whatsapp'  => array( 'WhatsApp', 'https://wa.me/4917655376651' ),
        'facebook'  => array( 'Facebook', 'https://www.facebook.com/share/1Fh4tE9sjM/?mibextid=wwXIfr' ),
        'linkedin'  => array( 'LinkedIn', 'https://www.linkedin.com/in/kevin-stumpe-18a31926b' ),
    );
}

function phinix_social_team_members() {
    return array( 'janine' => 'Janine', 'kevin' => 'Kevin' );
}

function phinix_team_social_default( $person, $service ) {
    $profiles = array(
        'janine' => array(
            'x'         => 'https://x.com/MiVidaLoca8896',
            'instagram' => 'https://www.instagram.com/janinemachmueller/',
            'whatsapp'  => 'https://wa.me/4915755449902',
            'facebook'  => 'https://www.facebook.com/profile.php?id=61596732124112',
            'linkedin'  => 'https://www.linkedin.com/in/janine-machmueller-3234aa405/',
        ),
        'kevin' => array(
            'x'         => 'https://x.com/realgoat31337',
            'instagram' => 'https://www.instagram.com/phinix.media/',
            'whatsapp'  => 'https://wa.me/4917655376651',
            'facebook'  => 'https://www.facebook.com/profile.php?id=100093625205075&locale=de_DE',
            'linkedin'  => 'https://www.linkedin.com/in/kevin-stumpe-18a31926b/',
        ),
    );
    return $profiles[ $person ][ $service ] ?? '';
}

function phinix_social_url_field( $section, $option, $label, $default = '' ) {
    register_setting( 'general', $option, array(
        'type' => 'string', 'default' => $default,
        'sanitize_callback' => function ( $value ) { return esc_url_raw( (string) $value, array( 'https' ) ); },
    ) );
    add_settings_field( $option, $label, function () use ( $option, $default ) {
        printf( '<input class="regular-text" type="url" name="%1$s" id="%1$s" value="%2$s">', esc_attr( $option ), esc_attr( get_option( $option, $default ) ) );
    }, 'general', $section, array( 'label_for' => $option ) );
}

add_action( 'admin_init', function () {
    add_settings_section( 'phinix_social', 'Social-Media-Profile', function () {
        echo '<p>Diese Links erscheinen im Footer. Ein leeres Feld blendet den jeweiligen Kanal aus.</p>';
    }, 'general' );
    foreach ( phinix_social_channels() as $service => list( $label, $default ) ) {
        phinix_social_url_field( 'phinix_social', 'phinix_social_' . $service, $label, $default );
    }
    foreach ( phinix_social_team_members() as $person => $name ) {
        $section = 'phinix_social_' . $person;
        add_settings_section( $section, $name . ' · Persönliche Profile', function () {
            echo '<p>Eine Profiladresse aktiviert das jeweilige Icon in der persönlichen Footer-Reihe.</p>';
        }, 'general' );
        foreach ( phinix_social_channels() as $service => list( $label ) ) {
            phinix_social_url_field( $section, $section . '_' . $service, $label, phinix_team_social_default( $person, $service ) );
        }
    }
} );

function phinix_social_link( $service, $url, $label, $accessible_label ) {
    return '<a href="' . esc_url( $url ) . '" aria-label="' . esc_attr( $accessible_label ) . '">' .
        block_core_social_link_get_icon( $service ) . '<span>' . esc_html( $label ) . '</span></a>';
}

function phinix_team_social_rows() {
    $has_pending = false;
    ob_start(); ?>
    <div id="team-profile" class="team-social">
        <?php foreach ( phinix_social_team_members() as $person => $name ) : ?>
            <section class="team-social-row" aria-labelledby="team-social-<?php echo esc_attr( $person ); ?>">
                <h3 id="team-social-<?php echo esc_attr( $person ); ?>"><?php echo esc_html( $name ); ?></h3>
                <ul class="team-social-channels" role="list">
                    <?php foreach ( phinix_social_channels() as $service => list( $label ) ) :
                        $default = phinix_team_social_default( $person, $service );
                        $url = esc_url( get_option( 'phinix_social_' . $person . '_' . $service, $default ), array( 'https' ) );
                        $description = $name . ' auf ' . $label;
                        $motif = 'x' === $service ? 'twitter' : $service;
                        ?>
                        <li>
                            <?php if ( $url ) : ?>
                                <a href="<?php echo $url; ?>" aria-label="<?php echo esc_attr( $description ); ?>" title="<?php echo esc_attr( $description ); ?>">
                                    <?php phinix_kontur_icon( $motif, 'dunkel', 32 ); ?>
                                </a>
                            <?php else : $has_pending = true; ?>
                                <span class="team-social-pending" title="<?php echo esc_attr( $label . ' · Link folgt' ); ?>">
                                    <?php phinix_kontur_icon( $motif, 'dunkel', 32 ); ?>
                                    <span class="screen-reader-text"><?php echo esc_html( $label . ' · Link folgt' ); ?></span>
                                </span>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endforeach; ?>
        <?php if ( $has_pending ) : ?><p class="team-social-note">Weitere Profile folgen.</p><?php endif; ?>
    </div>
    <?php return trim( ob_get_clean() );
}

function phinix_social_profiles() {
    ob_start();
    foreach ( phinix_social_channels() as $service => list( $label, $default ) ) {
        $url = get_option( 'phinix_social_' . $service, $default );
        if ( ! $url ) { continue; }
        $action = 'Phinix Media auf ' . $label;
        if ( 'whatsapp' === $service ) {
            $action = 'Phinix Media auf WhatsApp kontaktieren';
        } elseif ( 'x' === $service && $url === $default ) {
            $action = 'Kevin Stumpe auf X';
        } elseif ( 'linkedin' === $service && $url === $default ) {
            $action = 'Kevin Stumpe auf LinkedIn';
        }
        ?>
        <a href="<?php echo esc_url( $url ); ?>" aria-label="<?php echo esc_attr( $action ); ?>" title="<?php echo esc_attr( $action ); ?>">
            <?php phinix_kontur_icon( 'x' === $service ? 'twitter' : $service, 'dunkel', 38 ); ?>
            <span><?php echo esc_html( $label ); ?></span>
        </a>
        <?php
    }
    $links = trim( ob_get_clean() );
    $company_nav = $links ? '<nav id="social-media" class="phinix-social" aria-label="Social Media und Kontakt">' . $links . '</nav>' : '';
    return '<div class="footer-social-block">' . $company_nav . phinix_team_social_rows() . '</div>';
}

function phinix_share_article() {
    if ( ! is_single() && ! get_post_meta( get_queried_object_id(), '_phinix_article', true ) ) { return ''; }
    $permalink = get_permalink( get_queried_object_id() );
    if ( ! wp_parse_url( $permalink, PHP_URL_HOST ) ) {
        $permalink = rtrim( get_option( 'home' ), '/' ) . '/' . ltrim( $permalink, '/' );
    }
    $url = rawurlencode( $permalink );
    $links = array(
        'linkedin' => 'https://www.linkedin.com/sharing/share-offsite/?url=' . $url,
        'x'        => 'https://x.com/intent/post?url=' . $url,
        'facebook' => 'https://www.facebook.com/sharer/sharer.php?u=' . $url,
    );
    $out = '<nav class="phinix-social article-share" aria-label="Beitrag teilen"><span>Beitrag teilen</span>';
    foreach ( $links as $service => $target ) {
        $name = phinix_social_channels()[ $service ][0];
        $out .= phinix_social_link( $service, $target, $name, 'Beitrag auf ' . $name . ' teilen' );
    }
    return $out . '</nav>';
}

add_action( 'init', function () {
    register_block_type( 'phinix/social-profiles', array(
        'api_version' => 3,
        'supports' => array( 'inserter' => false ),
        'render_callback' => 'phinix_social_profiles',
    ) );
    register_block_type( 'phinix/article-share', array(
        'api_version' => 3,
        'supports' => array( 'inserter' => false ),
        'render_callback' => 'phinix_share_article',
    ) );
} );
