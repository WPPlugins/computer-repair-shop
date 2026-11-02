<?php
    defined( 'ABSPATH' ) || exit;
?>
<!-- Sidebar -->
<nav class="sidebar bg-dark text-white" id="sidebar" aria-label="<?php esc_attr_e( 'Dashboard navigation', 'computer-repair-shop' ); ?>">
    <div class="bg-grey sidebar-header p-2 border-bottom border-secondary">
        <?php
            $logoUrl = wc_rb_return_logo_url_with_img( 'shoplogo' );
            $brandlink = ( ! defined( 'REPAIRBUDDY_LOGO_URL' ) ) ? esc_url( WC_COMPUTER_REPAIR_DIR_URL . '/assets/admin/images/repair-buddy-logo.png' ) : REPAIRBUDDY_LOGO_URL;
            $content = ( ! empty( $logoUrl ) ) ? $logoUrl : '<img src="' . esc_url( $brandlink ) . '" alt="RepairBuddy CRM Logo" />';

            echo wp_kses_post( $content );
        ?>
        <?php
        /*
         * Close button for the off-canvas menu on small screens. The top bar's
         * hamburger is behind the sidebar while it is open, so a close affordance
         * has to live inside the panel. Hidden on the desktop layout.
         */
        ?>
        <button type="button" class="wcrb-sidebar-close d-lg-none" data-wcrb-sidebar-toggle aria-label="<?php esc_attr_e( 'Close navigation', 'computer-repair-shop' ); ?>" title="<?php esc_attr_e( 'Close navigation', 'computer-repair-shop' ); ?>">
            <i class="bi bi-x-lg" aria-hidden="true"></i>
        </button>
    </div>

    <div class="sidebar-nav p-3">
        <?php
            $WCRB_MYACCOUNT_DASHBOARD = WCRB_MYACCOUNT_DASHBOARD::getInstance();
            $navigation_html          = $WCRB_MYACCOUNT_DASHBOARD->generate_navigation();

            echo wp_kses( $navigation_html, $allowedHTML );
        ?>
    </div>

    <?php
    /*
     * Rail toggle, pinned to the bottom of the sidebar (`#sidebar` is a flex column and
     * `.sidebar-nav` takes the free space) so the logo at the top stays unobstructed.
     * Collapses the sidebar to an icon-only rail: class + label styles in style.css, the
     * handler in js/wcrbscript.js. Hidden on the mobile off-canvas layout.
     */
    ?>
    <div class="sidebar-footer p-2 border-top border-secondary d-flex justify-content-center">
        <button type="button" class="btn btn-sm btn-outline-light wcrb-sidebar-toggle" id="wcrbSidebarToggle"
                aria-controls="sidebar" aria-expanded="true"
                data-label-hide="<?php esc_attr_e( 'Hide labels', 'computer-repair-shop' ); ?>"
                data-label-show="<?php esc_attr_e( 'Show labels', 'computer-repair-shop' ); ?>"
                title="<?php esc_attr_e( 'Hide labels', 'computer-repair-shop' ); ?>">
            <i class="bi bi-chevron-double-left" aria-hidden="true"></i>
        </button>
    </div>
</nav>

<?php
/*
 * Off-canvas backdrop. It is only shown while the sidebar is open on small screens
 * (`.wcrb-sidebar-open` on <body>); clicking it closes the menu. Kept as a sibling of
 * the nav so the dimmed overlay can sit above the page without covering the panel.
 */
?>
<div class="wcrb-sidebar-backdrop" id="sidebarBackdrop" aria-hidden="true"></div>