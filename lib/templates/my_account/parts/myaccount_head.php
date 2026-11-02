<?php
    defined( 'ABSPATH' ) || exit;

    $_sitename      = get_bloginfo('name');
    $_thepagetitle  = $page_title . ' - ' . $_sitename;

    /*
     * `$allowedHTML` is provided by the dashboard template; when a part is rendered
     * on its own the variable is unset, and passing null to wp_kses() raised a notice.
     */
    $allowedHTML    = isset( $allowedHTML ) && is_array( $allowedHTML ) ? $allowedHTML : wc_return_allowed_tags();

    /*
     * Server-side theme resolution so the very first paint already uses the user's
     * palette. Doing this only from JS meant a dark-mode user saw a white flash on
     * every screen change. The stored value is the user's choice (light|dark|auto);
     * the head only needs to know the concrete one, and `auto` defaults to light here
     * (the dashboard script switches to dark on the first tick when the OS asks for
     * it, and it runs before paint because it is loaded in the footer).
     */
    $_theme_pref = 'light';
    if ( is_user_logged_in() ) {
        $_saved_pref = get_user_meta( get_current_user_id(), 'wcrb_theme_preference', true );
        if ( in_array( $_saved_pref, array( 'light', 'dark', 'auto' ), true ) ) {
            $_theme_pref = $_saved_pref;
        }
    }

    $_resolved_theme = ( 'auto' === $_theme_pref ) ? 'light' : $_theme_pref;
?>
<!DOCTYPE html>
<?php
    /*
     * Right-to-left support: the language comes from WordPress, and `dir` follows
     * is_rtl() (true for Arabic, Persian, Hebrew, Urdu … when the site language is set
     * to one of them). The stylesheet has an `html[dir="rtl"]` block that flips the
     * sidebar, table alignment and logical-side utilities.
     */
    $_wcrb_dir  = is_rtl() ? 'rtl' : 'ltr';
    $_wcrb_lang = get_bloginfo( 'language' );
?>
<html lang="<?php echo esc_attr( $_wcrb_lang ); ?>" dir="<?php echo esc_attr( $_wcrb_dir ); ?>" data-bs-theme="<?php echo esc_attr( $_resolved_theme ); ?>" class="wcrb-theme-<?php echo esc_attr( $_resolved_theme ); ?>" data-wcrb-theme-pref="<?php echo esc_attr( $_theme_pref ); ?>" style="color-scheme: <?php echo esc_attr( $_resolved_theme ); ?>">
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?php echo esc_html( $_thepagetitle ); ?></title>

    <!-- Inter Font from Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <?php
    /*
     * Palette before paint: the front-end Primary/Secondary colours become CSS
     * custom properties the dashboard reads, so buttons, active states, focus rings
     * and the sidebar highlight all follow the shop branding instead of Bootstrap blue.
     *
     * These are the dashboard (front-end) colours from Styling & Labels. They are kept
     * apart from the admin-side `wcrb_primary_color` / `wcrb_secondary_color` options,
     * which only theme wp-admin screens.
     */
    $_wcrb_primary   = ( class_exists( 'WCRB_STYLING' ) ) ? WCRB_STYLING::get_color( 'primary' ) : '';
    $_wcrb_secondary = ( class_exists( 'WCRB_STYLING' ) ) ? WCRB_STYLING::get_color( 'secondary' ) : '';
    ?>
    <style id="wcrb-brand-vars">
        :root {
            --wcrb-brand: <?php echo esc_attr( ! empty( $_wcrb_primary ) ? $_wcrb_primary : '#063e70' ); ?>;
            --wcrb-brand-accent: <?php echo esc_attr( ! empty( $_wcrb_secondary ) ? $_wcrb_secondary : '#fd6742' ); ?>;
            <?php if ( class_exists( 'WCRB_STYLING' ) ) : ?>
            <?php echo WCRB_STYLING::palette_css_vars( 'light' ); // phpcs:ignore WordPress.Security.EscapeOutput -- sanitized hex values. ?>
            <?php endif; ?>
        }

        <?php if ( class_exists( 'WCRB_STYLING' ) ) : ?>
        [data-bs-theme="dark"] {
            <?php echo WCRB_STYLING::palette_css_vars( 'dark' ); // phpcs:ignore WordPress.Security.EscapeOutput -- sanitized hex values. ?>
        }
        <?php endif; ?>

        /*
         * Paint the canvas before the stylesheets arrive. Without this the browser used
         * its default white for the first frames and dark-mode users saw a white flash
         * on every navigation. Inline, because it must win before any external CSS.
         */
        html { background-color: <?php echo esc_attr( 'dark' === $_resolved_theme ? ( class_exists( 'WCRB_STYLING' ) ? WCRB_STYLING::get_color( 'dark_background' ) : '#16181d' ) : ( class_exists( 'WCRB_STYLING' ) ? WCRB_STYLING::get_color( 'page_background' ) : '#f4f7fb' ) ); ?>; }
    </style>

    <?php wp_head(); ?>
</head>
<body class="wcrb-screen-<?php echo esc_attr( ! empty( $wcrb_screen_slug ) ? $wcrb_screen_slug : 'dashboard' ); ?>">
    <div class="dashboard-wrapper">
        <?php echo wp_kses( wc_cr_add_js_fields_for_currency_formating(), $allowedHTML ); ?>
