<?php
/***
	Plugin Name: CRM WordPress Plugin - RepairBuddy
	Plugin URI: https://www.repairbuddycrm.com/
	Description: WordPress CRM Plugin which helps you manage your jobs, parts, services and extras better client and jobs management system.
	Version: 4.1243
	Author: Webful Creations
	Author URI: https://www.webfulcreations.com/
	License: GPLv2 or later.
	License URI: http://www.gnu.org/licenses/old-licenses/gpl-2.0.html
	Text Domain: computer-repair-shop
	Domain Path: languages
	Requires at least: 6.5
	Tested up to: 7.1.5
	Requires PHP: 8.1

	@package : 4.1243
 */
if ( ! defined( 'ABSPATH' ) ) { 
	exit;
}
if ( ! defined( 'DS' ) ) {
	define( 'DS', '/' ); // Defining Directory seprator, not using php default Directory seprator to avoide problem in windows.
}
define( 'WC_CR_SHOP_VERSION', '4.1243' );

if ( ! function_exists( 'wc_language_plugin_init' ) ) :
	/**
	 * Function to initialize language
	 *
	 * @Since: V 1.0
	 */
	function wc_language_plugin_init() {
		load_plugin_textdomain( 'computer-repair-shop', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
	}
	add_action( 'plugins_loaded', 'wc_language_plugin_init' );
endif;

// Define folder name.
if (is_ssl() ) {
    define( 'REPAIRBUDDY_HOME_URL', home_url('', 'https') );
} else {
    define( 'REPAIRBUDDY_HOME_URL', home_url() );
}

define( 'WC_COMPUTER_REPAIR_SHOP_FOLDER', dirname( plugin_basename( __FILE__ ) ) );
define( 'WCRB_DEFINE_PLUGIN_BASE_FILE', plugin_basename(__FILE__) );
define( 'WC_COMPUTER_REPAIR_SHOP_DIR', plugin_dir_path( __FILE__ ) );

define( 'WC_COMPUTER_REPAIR_DIR_URL', plugins_url( '', __FILE__ ) );

require_once WC_COMPUTER_REPAIR_SHOP_DIR . 'activate.php';
register_activation_hook( __FILE__, 'wc_computer_repair_shop_install' ); // Plugin activation hook.

require_once WC_COMPUTER_REPAIR_SHOP_DIR . 'lib' . DS . 'includes' . DS . 'update.php';

// Admin pages starts here.
require_once WC_COMPUTER_REPAIR_SHOP_DIR . 'lib' . DS . 'includes' . DS . 'classes' . DS . 'index.php';
require_once WC_COMPUTER_REPAIR_SHOP_DIR . 'lib' . DS . 'vendor' . DS . 'autoload.php';
require_once WC_COMPUTER_REPAIR_SHOP_DIR . 'lib' . DS . 'includes' . DS . 'index.php';
require_once WC_COMPUTER_REPAIR_SHOP_DIR . 'lib' . DS . 'templates' . DS . 'main_templates.php';
require_once WC_COMPUTER_REPAIR_SHOP_DIR . 'lib' . DS . 'shortcodes' . DS . 'shortcodes.php';
require_once WC_COMPUTER_REPAIR_SHOP_DIR . 'admin_menu.php'; // Include admin menu file.
// Admin pages ends here.

if ( ! function_exists( 'wc_cmp_rep_ser_admin_scripts' ) ) :
	/**
	 * Adding Styles and Scripts
	 * To WordPress Admin side
	 *
	 * @Since 1.0.1
	 */
	function wc_cmp_rep_ser_admin_scripts() {
		global $pagenow;

		$current_page = get_current_screen();
		$wc_the_page  = ( isset( $_GET['page'] ) ) ? sanitize_text_field( $_GET['page'] ) : "";

		//Register scripts to use later
		//intl-tel-input
        wp_register_script( 'intl-tel-input', WC_COMPUTER_REPAIR_DIR_URL . '/assets/vendors/intl-tel-input/js/intlTelInputWithUtils.min.js', array( 'jquery' ), '29.2.3', true );
        wp_register_style( 'intl-tel-input', WC_COMPUTER_REPAIR_DIR_URL . '/assets/vendors/intl-tel-input/css/intlTelInput.min.css', array(),'29.2.3','all' );

		if ( ( 'rep_jobs' === $current_page->post_type && ( 'post-new.php' === $pagenow || 'post.php' === $pagenow || 'edit.php' === $pagenow ) ) ||
 			( 'rep_estimates' === $current_page->post_type && ( 'post-new.php' === $pagenow || 'post.php' === $pagenow || 'edit.php' === $pagenow ) ) ||
			( 'rep_products' === $current_page->post_type && ( 'post-new.php' === $pagenow || 'post.php' === $pagenow ) ) ||
			( 'rep_reviews' === $current_page->post_type && ( 'post-new.php' === $pagenow || 'post.php' === $pagenow || 'edit.php' === $pagenow ) ) || 
			( 'rep_services' === $current_page->post_type && ( 'post-new.php' === $pagenow || 'post.php' === $pagenow ) ) ||
			( isset( $wc_the_page ) &&
			( 'wc-computer-rep-shop-handle' === $wc_the_page ||
			'wc-computer-rep-shop-payments' === $wc_the_page ||
			'wc-computer-rep-shop-appointments' === $wc_the_page ||
			'wcrb_customer_devices' == $wc_the_page ||
			'wc_computer_repair_print' === $wc_the_page ||
			'wc-computer-rep-shop-technicians' === $wc_the_page ||
			'wc-computer-rep-shop-managers' === $wc_the_page ||
			'wc-computer-rep-shop-reports' === $wc_the_page ||
			'wc-computer-rep-reports' === $wc_the_page ||
			'wcrb_manage_devices_services' === $wc_the_page ||
			'wcrb_imports_exports' === $wc_the_page ||
			'wcrb-setup-wizard'	 === $wc_the_page ||
			'wc-computer-rep-shop-clients' === $wc_the_page ) ) ) {
			if ( 'edit.php' !== $pagenow ) {
				wp_register_style( 'foundation-css', plugins_url( 'assets/admin/css/foundation.min.css', __FILE__ ), array(), '6.5.3', 'all', true );
				wp_enqueue_style( 'foundation-css' );

				// Foundation CSS enque.
				wp_enqueue_style( 'wc-admin-style', plugins_url( 'assets/admin/css/style.css', __FILE__ ), array(), WC_CR_SHOP_VERSION, 'all' );
			} else {
				wp_enqueue_style( 'wc-admin-edit-style', plugins_url( 'assets/admin/css/editpage_styles.css', __FILE__ ), array(), WC_CR_SHOP_VERSION, 'all' );
			}
			//Admin styles enque
			wp_enqueue_style( 'select2', plugins_url( 'assets/admin/css/select2.min.css', __FILE__ ), array(), '4.0.13', 'all' );

			//Admin JS enque
			wp_enqueue_script( 'foundation-js', plugins_url( 'assets/admin/js/foundation.min.js', __FILE__ ), array( 'jquery' ), '6.5.3', true );

			wp_enqueue_script( 'select2', plugins_url( 'assets/admin/js/select2.min.js', __FILE__ ), array( 'jquery' ), '4.0.13', true );
			wp_enqueue_script( 'wc-js', plugins_url( 'assets/admin/js/my-admin.js', __FILE__ ), array( 'jquery' ), WC_CR_SHOP_VERSION, true );

			wp_enqueue_script( 'ajax_script', plugins_url( 'assets/admin/js/ajax_scripts.js', __FILE__ ), array('jquery'), WC_CR_SHOP_VERSION, true );
			wp_localize_script(
				'ajax_script',
				'ajax_obj',
				array(
					'ajax_url'         => admin_url( 'admin-ajax.php' ),
					// The device row handlers (add / edit / parts picker) verify this
					// action. Without it ajax_scripts.js posted an empty nonce, the
					// handler returned {} and the UI showed "Invalid server response."
					// The front-end shortcodes localize the same action separately.
					'device_row_nonce' => wp_create_nonce( 'wcrb_device_row_nonce' ),
					// Job / estimate discount saved from the wp-admin totals box.
					'discount_nonce'   => wp_create_nonce( 'wcrb_admin_discount_nonce' ),
				)
			);

			wp_enqueue_script( 'wcrb-calendar-sync', plugins_url( 'assets/js/calendar-sync.js', __FILE__ ), array( 'jquery', 'ajax_script' ), WC_CR_SHOP_VERSION, true );

			if ( $wc_the_page == 'wc-computer-rep-shop-appointments' ) {
				wp_enqueue_script( 'popper-js', plugins_url( 'assets/admin/js/fullcalendar/popper.min.js', __FILE__ ), array( 'jquery' ), '1.16.1', true );
				wp_enqueue_script( 'tooltip-js', plugins_url( 'assets/admin/js/fullcalendar/tooltip.min.js', __FILE__ ), array( 'jquery' ), '1.3.3', true );
				wp_enqueue_script( 'fullcalendar-core', WC_COMPUTER_REPAIR_DIR_URL . '/assets/admin/js/fullcalendar/index.global.min.js', ['jquery'], '6.1.19', true );
		        wp_enqueue_script( 'fullcalendar-locales', WC_COMPUTER_REPAIR_DIR_URL . '/assets/admin/js/fullcalendar/locales-all.global.min.js', array('fullcalendar-core'), '6.1.19', true );
			}
			$wc_file_attachment_in_job = get_option( 'wc_file_attachment_in_job' );

			if ( 'on' === $wc_file_attachment_in_job ) {
				if ( 'rep_jobs' === $current_page->post_type ) {
					wp_enqueue_script( 'wc-file-js', plugins_url( 'assets/admin/js/file_upload.js', __FILE__ ), array( 'jquery' ), WC_CR_SHOP_VERSION, true );
					if ( ! did_action( 'wp_enqueue_media' ) ) {
						wp_enqueue_media();
					}
				}
			}
		}
	}//end wc_cmp_rep_ser_admin_scripts()
	add_action( 'admin_enqueue_scripts', 'wc_cmp_rep_ser_admin_scripts', 1 );
endif;

if ( ! function_exists( 'wcrb_run_reminders' ) ) :
	function wcrb_run_reminders() {
		global $OBJ_MAINTENANCE_REMINDER;
		
		$OBJ_MAINTENANCE_REMINDER->execute_reminder();
	}
	add_action( 'admin_init', 'wcrb_run_reminders' );
endif;

if ( ! function_exists( 'wcrb_get_details_ofubsub' ) ) :
	add_action( 'init', 'wcrb_get_details_ofubsub' );
	function wcrb_get_details_ofubsub() {
		if ( ( isset( $_GET['theunsub'] ) && ! empty( $_GET['theunsub'] ) ) && ( isset( $_GET['thejobid'] ) && ! empty( $_GET['thejobid'] ) ) ) {
			// If so echo the value
			$thejobid = sanitize_text_field( $_GET['thejobid'] );
			$theunsub = sanitize_text_field( $_GET['theunsub'] );
	
			update_post_meta( $thejobid, '_email_optout', 'YES' );
		}
	}
endif;


if ( ! function_exists( 'wc_cyber_sale_notice' ) ) :
    /**
     * Should the Cyber Sale promotion be shown right now?
     *
     * Shared by the wp-admin notice and the front-end dashboard card so both obey
     * the same window and the same eligibility rules (free installs only, never on
     * a whitelabel build).
     *
     * @return bool
     */
    function wc_cyber_sale_is_active() {

        // Only show between November 15 and November 30, 2026 (site timezone, inclusive).
        $cyber_sale_start = '2026-11-15';
        $cyber_sale_end   = '2026-11-30';
        $cyber_sale_today = current_time( 'Y-m-d' );

        if ( $cyber_sale_today < $cyber_sale_start || $cyber_sale_today > $cyber_sale_end ) {
            return false;
        }

        if ( wc_rs_license_state() || defined( 'REPAIRBUDDY_WHITELABEL' ) ) {
            return false;
        }

        return true;
    }

    /**
     * Show Cyber Sale notice in admin
     */
    function wc_cyber_sale_notice() {

        if ( wc_cyber_sale_is_active() ) {
            ?>
            <div class="notice notice-info is-dismissible" style="border-left-color: #d62828; padding-bottom: 10px;">

                <h2 style="margin-bottom: 8px;">
                    🎁 RepairBuddy Cyber Sale — Save 30% This November! 🎁
                </h2>

                <p>
                    Get RepairBuddy at a special November price and take control
                    of your repair shop operations.
                </p>

                <p>
                    Use coupon code
                    <strong style="color: #d62828; font-size: 16px;">
                        NOVEMBERBUDDY
                    </strong>
                    at checkout to receive
                    <strong>30% OFF</strong>.
                </p>

                <p>
                    <a href="<?php echo esc_url( 'https://www.repairbuddycrm.com/pricing/?event=cyberweek' ); ?>"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="button button-primary"
                       style="background: #d62828; border-color: #d62828;">
                        Get 30% Off RepairBuddy
                    </a>
                </p>

                <p style="color: #d62828; font-weight: 600;">
                    ⏰ Offer valid for limited time. Don't miss out!
                </p>

            </div>
            <?php
        }
    }
endif;

if ( ! function_exists( 'wc_cyber_sale_dashboard_card' ) ) :
    /**
     * Cyber Sale promotion for the front-end dashboard (screen=dashboard).
     *
     * Rendered as one of the dashboard's own cards rather than a WordPress admin
     * notice: the front-end has no `notice` styles, and a raw admin notice there
     * reads as a bug. The offer is a paragraph of copy, a coupon chip and one
     * action, so a horizontal banner-like card fits the existing grid.
     *
     * Output is already escaped.
     */
    function wc_cyber_sale_dashboard_card() {

        if ( ! wc_cyber_sale_is_active() ) {
            return;
        }

        $pricing_url = 'https://www.repairbuddycrm.com/pricing/?event=cyberweek';
        ?>
        <div class="card wcrb-cyber-sale-card mb-4" role="region" aria-label="<?php esc_attr_e( 'RepairBuddy Cyber Sale', 'computer-repair-shop' ); ?>">
            <div class="card-body">
                <div class="wcrb-cyber-sale-inner">
                    <div class="wcrb-cyber-sale-copy">
                        <div class="wcrb-cyber-sale-eyebrow">
                            <?php esc_html_e( '🎁 Cyber Sale · Save 30% this November', 'computer-repair-shop' ); ?>
                        </div>

                        <p class="wcrb-cyber-sale-text">
                            <?php esc_html_e( 'Get RepairBuddy at a special November price and take control of your repair shop operations.', 'computer-repair-shop' ); ?>
                        </p>

                        <p class="wcrb-cyber-sale-code-row">
                            <?php esc_html_e( 'Use coupon code', 'computer-repair-shop' ); ?>
                            <code class="wcrb-cyber-sale-code">NOVEMBERBUDDY</code>
                            <?php esc_html_e( 'at checkout for 30% off.', 'computer-repair-shop' ); ?>
                        </p>

                        <p class="wcrb-cyber-sale-until">
                            <?php esc_html_e( '⏰ Offer valid for limited time. Don\'t miss out!', 'computer-repair-shop' ); ?>
                        </p>
                    </div>

                    <div class="wcrb-cyber-sale-action">
                        <a class="btn wcrb-cyber-sale-btn"
                           href="<?php echo esc_url( $pricing_url ); ?>"
                           target="_blank"
                           rel="noopener noreferrer">
                            <?php esc_html_e( 'Get 30% Off', 'computer-repair-shop' ); ?>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }
endif;

if ( ! function_exists( 'wcrb_disable_admin_notices' ) ) :
	function wcrb_disable_admin_notices() {
		global $pagenow;

		$current_page = get_current_screen();
		$wc_the_page  = ( isset( $_GET['page'] ) ) ? sanitize_text_field( $_GET['page'] ) : "";

		if ( ( 'rep_jobs' === $current_page->post_type && ( 'post-new.php' === $pagenow || 'post.php' === $pagenow || 'edit.php' === $pagenow ) ) ||
 			( 'rep_estimates' === $current_page->post_type && ( 'post-new.php' === $pagenow || 'post.php' === $pagenow || 'edit.php' === $pagenow ) ) ||
			( 'rep_products' === $current_page->post_type && ( 'post-new.php' === $pagenow || 'post.php' === $pagenow  || 'edit.php' === $pagenow ) ) ||
			( 'rep_reviews' === $current_page->post_type && ( 'post-new.php' === $pagenow || 'post.php' === $pagenow || 'edit.php' === $pagenow ) ) || 
			( 'rep_services' === $current_page->post_type && ( 'post-new.php' === $pagenow || 'post.php' === $pagenow  || 'edit.php' === $pagenow ) ) || 
			( 'rep_devices' === $current_page->post_type && ( 'post-new.php' === $pagenow || 'post.php' === $pagenow  || 'edit.php' === $pagenow ) ) || 
			( 'rep_devices_other' === $current_page->post_type && ( 'post-new.php' === $pagenow || 'post.php' === $pagenow  || 'edit.php' === $pagenow ) ) || 
			( isset( $wc_the_page ) &&
			( 'wc-computer-rep-shop-handle' === $wc_the_page ||
			'wc-computer-rep-shop-payments' === $wc_the_page ||
			'wc_computer_repair_print' === $wc_the_page ||
			'wc-computer-rep-shop-appointments' === $wc_the_page ||
			'wc-computer-rep-shop-technicians' === $wc_the_page ||
			'wcrb_customer_devices' == $wc_the_page ||
			'wcrb_reminder_logs' == $wc_the_page ||
			'wc-computer-rep-shop-managers' === $wc_the_page ||
			'wc-computer-rep-shop-reports' === $wc_the_page ||
			'wc-computer-rep-reports' === $wc_the_page ||
			'wcrb_manage_devices_services' === $wc_the_page ||
			'wcrb_imports_exports' === $wc_the_page ||
			'wcrb-setup-wizard' === $wc_the_page ||
			'wc-computer-rep-shop-clients' === $wc_the_page ) ) ) {
				remove_all_actions( 'admin_notices' );

				if ( isset( $_POST['wc_rep_currency_submit'] ) || isset( $_POST['wc_rep_labels_submit'] ) || isset( $_POST['wc_rep_settings'] ) ) {
					add_action( "admin_notices", "wc_main_settings_saved" );
				}
			}
			// Cyber Sale notice (self-hides outside Nov 15–30, 2026).
			add_action( 'admin_notices', 'wc_cyber_sale_notice' );
	}
	add_action( 'in_admin_header', 'wcrb_disable_admin_notices' );
endif;