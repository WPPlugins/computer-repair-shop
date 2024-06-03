<?php
    //Include Shortcode Files.

    require_once WC_COMPUTER_REPAIR_SHOP_DIR . 'lib' . DS . 'shortcodes' . DS . 'list_products.php';
    require_once WC_COMPUTER_REPAIR_SHOP_DIR . 'lib' . DS . 'shortcodes' . DS . 'list_services.php';
    require_once WC_COMPUTER_REPAIR_SHOP_DIR . 'lib' . DS . 'shortcodes' . DS . 'order_status.php';
    require_once WC_COMPUTER_REPAIR_SHOP_DIR . 'lib' . DS . 'shortcodes' . DS . 'request_quote.php';
    require_once WC_COMPUTER_REPAIR_SHOP_DIR . 'lib' . DS . 'shortcodes' . DS . 'my_account.php';
    require_once WC_COMPUTER_REPAIR_SHOP_DIR . 'lib' . DS . 'shortcodes' . DS . 'book_my_service.php';
    require_once WC_COMPUTER_REPAIR_SHOP_DIR . 'lib' . DS . 'shortcodes' . DS . 'type_grouped_service.php';
    require_once WC_COMPUTER_REPAIR_SHOP_DIR . 'lib' . DS . 'shortcodes' . DS . 'book_device_and_services.php';
    require_once WC_COMPUTER_REPAIR_SHOP_DIR . 'lib' . DS . 'shortcodes' . DS . 'wc_book_my_warranty.php';

/**
 * Start Job
 * Front End
 *
 * Selecting Device
 * @popup
 * @Since 3.53
 */
require_once WC_COMPUTER_REPAIR_SHOP_DIR . 'lib' . DS . 'shortcodes' . DS . 'start_job_by_device.php';


if ( ! function_exists( 'wc_comp_rep_register_foundation' ) ) :
    /**
     * Register Scripts
     * Register Styles
     * 
     * To Enque within Shortcodes 
     */
    function wc_comp_rep_register_foundation() {
        wp_register_script( 'foundation-js', WC_COMPUTER_REPAIR_DIR_URL . '/assets/admin/js/foundation.min.js', array( 'jquery' ), '6.5.3', true );
        wp_register_script( 'wc-cr-js', WC_COMPUTER_REPAIR_DIR_URL . '/assets/js/wc_cr_scripts.js', array( 'jquery' ), WC_CR_SHOP_VERSION, true );

        wp_register_style( 'select2', WC_COMPUTER_REPAIR_DIR_URL . '/assets/admin/css/select2.min.css', array(),'4.0.13','all' );
        wp_register_script( 'select2', WC_COMPUTER_REPAIR_DIR_URL . '/assets/admin/js/select2.min.js', array( 'jquery' ),  '4.0.13', true );
    }// adding styles and scripts for wordpress admin.
    add_action( 'init', 'wc_comp_rep_register_foundation' );
endif;