<?php
defined( 'ABSPATH' ) || exit;
/**
 * RepairBuddy Admin Pages
 * Adds pages to backend
 *
 * @Since 1.0.0
 */

if ( ! function_exists( 'wcrb_myaccount_screen_url' ) ) :
	/**
	 * Build a front-end My Account screen URL for a given screen slug.
	 *
	 * @param string $screen Screen slug (e.g. expenses, calendar, reviews).
	 * @return string Empty string when the My Account page is not set up.
	 */
	function wcrb_myaccount_screen_url( $screen ) {
		$page_id = get_option( 'wc_rb_my_account_page_id' );

		if ( empty( $page_id ) || intval( $page_id ) < 1 ) {
			return '';
		}

		$url = get_permalink( intval( $page_id ) );
		if ( ! $url ) {
			return '';
		}

		return add_query_arg( array( 'screen' => $screen ), $url );
	}
endif;

if ( ! function_exists( 'wcrb_render_myaccount_screen_page' ) ) :
	/**
	 * Render a backend landing page that links to a front-end My Account screen.
	 * If the Dashboard (My Account) page is not selected, tell the user to set it.
	 *
	 * @param string $screen      Front-end screen slug.
	 * @param string $label       Page label.
	 * @param string $description Optional description.
	 */
	function wcrb_render_myaccount_screen_page( $screen, $label, $description = '', $legacy_url = '' ) {
		$url          = wcrb_myaccount_screen_url( $screen );
		$settings_url = admin_url( 'admin.php?page=wc-computer-rep-shop-handle#wc_rb_page_settings' );

		echo '<div class="wrap">';
		echo '<h1>' . esc_html( $label ) . '</h1>';

		if ( empty( $url ) ) {
			// Is there already a page carrying the dashboard shortcode? That decides
			// whether the guidance is "select it" or "create it".
			$has_shortcode_page = (bool) get_posts( array(
				'post_type'      => 'page',
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				's'              => '[wc_cr_my_account]',
				'fields'         => 'ids',
				'no_found_rows'  => true,
			) );

			echo '<div class="notice notice-warning"><p>';
			printf(
				/* translators: %s: screen label */
				esc_html__( 'The %s screen runs on your front-end My Account page, but no Dashboard Page has been selected yet.', 'computer-repair-shop' ),
				'<strong>' . esc_html( $label ) . '</strong>'
			);
			echo '</p><p>';

			if ( $has_shortcode_page ) {
				esc_html_e( 'Go to Settings and set "Select Dashboard Page" to the page that contains the [wc_cr_my_account] shortcode.', 'computer-repair-shop' );
			} else {
				esc_html_e( 'Create a new page containing the [wc_cr_my_account] shortcode, then set "Select Dashboard Page" to it in Settings.', 'computer-repair-shop' );
			}

			echo '</p><p><a href="' . esc_url( $settings_url ) . '" class="button button-primary">' . esc_html__( 'Open Pages Setup', 'computer-repair-shop' ) . '</a>';
			if ( ! empty( $legacy_url ) ) {
				echo ' <a href="' . esc_url( $legacy_url ) . '" class="button">' . esc_html__( 'Old backend view', 'computer-repair-shop' ) . '</a>';
			}
			echo '</p></div>';
			echo '</div>';
			return;
		}

		if ( '' === $description ) {
			/* translators: %s: screen label */
			$description = sprintf( esc_html__( 'This screen is available on your front-end My Account page.', 'computer-repair-shop' ), $label );
		}

		echo '<div class="notice notice-info"><p>' . esc_html( $description ) . '</p></div>';
		echo '<p><a href="' . esc_url( $url ) . '" class="button button-primary">';
		/* translators: %s: screen label */
		printf( esc_html__( 'Go to %s', 'computer-repair-shop' ), esc_html( $label ) );
		echo '</a>';
		if ( ! empty( $legacy_url ) ) {
			echo ' <a href="' . esc_url( $legacy_url ) . '" class="button">' . esc_html__( 'Old backend view', 'computer-repair-shop' ) . '</a>';
		}
		echo '</p>';
		echo '</div>';
	}
endif;

function wc_add_comp_rep_pages() {
	global $OBJ_MAINTENANCE_REMINDER, $WCRB_MANAGE_DEVICES;

	// main_sub Menu Page.
	$menu_name_p = get_option( 'menu_name_p' );
	
	$menu_name_p = ( empty( $menu_name_p ) ) ? esc_html__( 'Repair Buddy', 'computer-repair-shop' ) : wp_unslash( $menu_name_p );

	$wc_device_label              = ( empty( get_option( 'wc_device_label' ) ) ) ? esc_html__( 'Device', 'computer-repair-shop' ) : get_option( 'wc_device_label' );
	$wc_device_label_plural       = ( empty( get_option( 'wc_device_label_plural' ) ) ) ? esc_html__( 'Devices', 'computer-repair-shop' ) : get_option( 'wc_device_label_plural' );
	$wc_device_brand_label        = ( empty( get_option( 'wc_device_brand_label' ) ) ) ? esc_html__( 'Device Brand', 'computer-repair-shop' ) : get_option( 'wc_device_brand_label' );
	$wc_device_brand_label_plural = ( empty( get_option( 'wc_device_brand_label_plural' ) ) ) ? esc_html__( 'Device Brands', 'computer-repair-shop' ) : get_option( 'wc_device_brand_label_plural' );
	$wc_device_type_label_plural = ( empty( get_option( 'wc_device_type_label_plural' ) ) ) ? esc_html__( 'Device Types', 'computer-repair-shop' ) : get_option( 'wc_device_type_label_plural' );
	$wcrb_turn_estimates_on = get_option( 'wcrb_turn_estimates_on' );

	add_menu_page( esc_html( $menu_name_p ), esc_html( $menu_name_p ), 'read', 'wc-computer-rep-shop-handle', 'wc_comp_repair_shop_main', plugins_url( 'assets/admin/images/computer-repair.png', __FILE__ ), '50' );

	//add_submenu_page( 'wc-computer-rep-shop-handle', __( 'Stores', 'computer-repair-shop' ), __( 'Stores', 'computer-repair-shop' ), 'manage_options' , 'edit.php?post_type=store' );

	$WCRB_APPOINTMENTS = WCRB_APPOINTMENTS::getInstance();
	add_submenu_page( 
		'wc-computer-rep-shop-handle', 
		__( 'Repair Jobs', 'computer-repair-shop' ), 
		__( 'Jobs', 'computer-repair-shop' ), 
		'edit_rep_job', 
		'edit.php?post_type=rep_jobs', 
		'', 
		300 );
	if ( $wcrb_turn_estimates_on != 'on' ) {
		add_submenu_page( 'wc-computer-rep-shop-handle', 
			__( 'Repair Estimates', 'computer-repair-shop' ), 
			__( 'Estimates', 'computer-repair-shop' ), 
			'edit_rep_job', 
			'edit.php?post_type=rep_estimates', 
			'', 
			259 );
	}

	if ( wcrb_use_woo_as_devices() == 'NO' ) {
		$WCRB_DEVICE_SERVICE_MANAGER = WCRB_DEVICE_SERVICE_MANAGER::getInstance();
		add_submenu_page( 
			'wc-computer-rep-shop-handle', 
			$wc_device_label_plural . ' & ' . __( 'Services', 'computer-repair-shop' ),
			$wc_device_label_plural . ' & ' . __( 'Services', 'computer-repair-shop' ),
			'edit_rep_job', 
			'wcrb_manage_devices_services', 
			array( $WCRB_DEVICE_SERVICE_MANAGER, 'devices_services_management_output' ), 
			400 );
	}
	if ( is_parts_switch_woo() === true ) {
		add_submenu_page( 
			'wc-computer-rep-shop-handle', 
			__( 'Products', 'computer-repair-shop' ), 
			__( 'Products', 'computer-repair-shop' ), 
			'edit_posts', 
			'edit.php?post_type=product', 
			'', 
			500 );
	} else {
		add_submenu_page( 
			'wc-computer-rep-shop-handle', 
			__( 'Parts', 'computer-repair-shop' ), 
			__( 'Parts', 'computer-repair-shop' ), 
			'edit_rep_job', 
			'edit.php?post_type=rep_products', 
			'', 
			500 );
	}
	add_submenu_page( 
		'wc-computer-rep-shop-handle', __( 'Technicians', 'computer-repair-shop' ), 
		__( 'Technicians', 'computer-repair-shop' ), 'delete_posts', 
		'wc-computer-rep-shop-technicians', 'wc_comp_rep_shop_technicians', 1300 );

	add_submenu_page( 
		'wc-computer-rep-shop-handle', __( 'Managers', 'computer-repair-shop' ), 
		__( 'Managers', 'computer-repair-shop' ), 'manage_options', 
		'wc-computer-rep-shop-managers', 'wc_comp_rep_shop_store_manager', 1400 );

	$wcrb_disable_timelog = get_option( 'wcrb_disable_timelog' );
	if ( $wcrb_disable_timelog !== 'on' ) {
		add_submenu_page( 'wc-computer-rep-shop-handle', __('Time Logs', 'computer-repair-shop'), 
			__('Time Logs', 'computer-repair-shop'), 
			'manage_options', 
			'wc-computer-repshop-timelogs', 
			'wcrb_view_time_logs', 
			1405 
		);

		add_submenu_page( 
			'wc-computer-rep-shop-handle', __( 'Hourly Rates', 'computer-repair-shop' ), 
			__( 'Manage Hourly Rates', 'computer-repair-shop' ), 'manage_options', 
			'wc-computer-repshop-hourlyrates', 'wcrb_manage_hourly_rates', 1400 );	
	}

	// Appointments runs on the front-end My Account page: this entry is the landing
	// page that links to it (the old calendar stays available behind crs_legacy_view).
	// WordPress orders submenus by registration order (not by the position arg), so
	// this is registered here to sit directly above Expenses, with the other
	// front-end screens.
	add_submenu_page( 
		'wc-computer-rep-shop-handle', 
		__( 'Appointments', 'computer-repair-shop' ), 
		__( 'Appointments', 'computer-repair-shop' ), 
		'delete_posts', 
		'wc-computer-rep-shop-appointments', 
		function() use ( $WCRB_APPOINTMENTS ) {
			if ( isset( $_GET['crs_legacy_view'] ) ) {
				$WCRB_APPOINTMENTS->appointments_page_output();
				return;
			}
			wcrb_render_myaccount_screen_page(
				'calendar',
				__( 'Appointments', 'computer-repair-shop' ),
				__( 'Open the appointment calendar on your My Account page.', 'computer-repair-shop' ),
				add_query_arg( 'crs_legacy_view', '1', admin_url( 'admin.php?page=wc-computer-rep-shop-appointments' ) )
			);
		},
		1390 );

	// Payments runs on the front-end My Account page now: this entry is the landing
	// page that links to it (the old table stays available behind crs_legacy_view).
	// Registered after Appointments so they swap places in the menu.
	add_submenu_page( 
		'wc-computer-rep-shop-handle', 
		__( 'Payments', 'computer-repair-shop' ), 
		__( 'Payments', 'computer-repair-shop' ), 
		'delete_posts', 
		'wc-computer-rep-shop-payments', 
		function() {
			if ( isset( $_GET['crs_legacy_view'] ) && function_exists( 'wc_comp_rep_shop_payments' ) ) {
				wc_comp_rep_shop_payments();
				return;
			}
			wcrb_render_myaccount_screen_page(
				'payments',
				__( 'Payments', 'computer-repair-shop' ),
				__( 'Open the payments screen on your My Account page.', 'computer-repair-shop' ),
				add_query_arg( 'crs_legacy_view', '1', admin_url( 'admin.php?page=wc-computer-rep-shop-payments' ) )
			);
		},
		1400 );

	add_submenu_page(
		'wc-computer-rep-shop-handle',
		__('Expenses', 'computer-repair-shop'),
		__('Expenses', 'computer-repair-shop'),
		'delete_posts',
		'wcrb-manage-expenses',
		function() {
			wcrb_render_myaccount_screen_page(
				'expenses',
				__( 'Expenses', 'computer-repair-shop' ),
				__( 'Open the expenses system on your My Account page.', 'computer-repair-shop' )
			);
		},
		1400
	);

	// Reports runs on the front-end My Account page too: this entry is the landing
	// page that links to it (the old reports menu stays behind crs_legacy_view, and
	// the report print links it uses still work). Registered after Expenses so it
	// appears below it and above Appointments.
	add_submenu_page( 
		'wc-computer-rep-shop-handle', 
		__( 'Reports', 'computer-repair-shop' ), 
		__( 'Reports', 'computer-repair-shop' ), 
		'manage_options', 
		'wc-computer-rep-reports', 
		function() {
			if ( isset( $_GET['crs_legacy_view'] ) && function_exists( 'wc_computer_rep_reports' ) ) {
				wc_computer_rep_reports();
				return;
			}
			wcrb_render_myaccount_screen_page(
				'reports',
				__( 'Reports', 'computer-repair-shop' ),
				__( 'Open the reports screen on your My Account page.', 'computer-repair-shop' ),
				add_query_arg( 'crs_legacy_view', '1', admin_url( 'admin.php?page=wc-computer-rep-reports' ) )
			);
		},
		700 );

	add_submenu_page( 'wc-computer-rep-shop-handle', __( 'Reviews on Jobs', 'computer-repair-shop' ), __( 'Job Reviews', 'computer-repair-shop' ), 
	'manage_options', 'wcrb_reviews',
	function() {
		wcrb_render_myaccount_screen_page(
			'reviews',
			__( 'Job Reviews', 'computer-repair-shop' ),
			__( 'Open the reviews screen on your My Account page.', 'computer-repair-shop' ),
			admin_url( 'edit.php?post_type=rep_reviews' )
		);
	}, 1420 );

	add_submenu_page( 
		'wc-computer-rep-shop-handle', 
		__( 'Clients', 'computer-repair-shop' ), 
		__( 'Clients', 'computer-repair-shop' ), 
		'delete_posts', 
		'wc-computer-rep-shop-clients', 
		function() {
			if ( isset( $_GET['crs_legacy_view'] ) && function_exists( 'wc_comp_rep_shop_clients' ) ) {
				wc_comp_rep_shop_clients();
				return;
			}
			wcrb_render_myaccount_screen_page(
				'customers',
				__( 'Clients', 'computer-repair-shop' ),
				__( 'Open the customers screen on your My Account page.', 'computer-repair-shop' ),
				add_query_arg( 'crs_legacy_view', '1', admin_url( 'admin.php?page=wc-computer-rep-shop-clients' ) )
			);
		},
		1430 );

	add_submenu_page( 
		'wc-computer-rep-shop-handle', __( 'Customer ', 'computer-repair-shop' ) . $wc_device_label_plural, 
		__( 'Customer ', 'computer-repair-shop' ) . $wc_device_label_plural, 
		'manage_options', 'wcrb_customer_devices', 
		function() use ( $WCRB_MANAGE_DEVICES, $wc_device_label_plural ) {
			if ( isset( $_GET['crs_legacy_view'] ) && is_object( $WCRB_MANAGE_DEVICES ) && method_exists( $WCRB_MANAGE_DEVICES, 'backend_customer_devices_output' ) ) {
				$WCRB_MANAGE_DEVICES->backend_customer_devices_output();
				return;
			}
			wcrb_render_myaccount_screen_page(
				'customer-devices',
				__( 'Customer ', 'computer-repair-shop' ) . $wc_device_label_plural,
				__( 'Open the customer devices screen on your My Account page.', 'computer-repair-shop' ),
				add_query_arg( 'crs_legacy_view', '1', admin_url( 'admin.php?page=wcrb_customer_devices' ) )
			);
		}, 1440 );

	// Reminder Logs runs on the front-end My Account page too (with the two setup
	// shortcuts). Registered last so it sits at the end of the menu, after Customer
	// Models; the old table stays behind crs_legacy_view.
	add_submenu_page( 
		'wc-computer-rep-shop-handle', 
		__( 'Reminder Logs', 'computer-repair-shop' ), 
		__( 'Reminder Logs', 'computer-repair-shop' ), 
		'manage_options', 
		'wcrb_reminder_logs', 
		function() {
			if ( isset( $_GET['crs_legacy_view'] ) && function_exists( 'wcrb_display_reminder_logs' ) ) {
				wcrb_display_reminder_logs();
				return;
			}
			wcrb_render_myaccount_screen_page(
				'reminder-logs',
				__( 'Reminder Logs', 'computer-repair-shop' ),
				__( 'Open the reminder logs on your My Account page, where you can also set up the maintenance and next service reminders.', 'computer-repair-shop' ),
				add_query_arg( 'crs_legacy_view', '1', admin_url( 'admin.php?page=wcrb_reminder_logs' ) )
			);
		},
		1450 );

	$WCRB_IMPORTS_EXPORTS = WCRB_IMPORT_EXPORTS::getInstance();
	add_submenu_page( 
		'wcrb_manage_devices_services', __( 'Imports & Exports', 'computer-repair-shop' ), 
		__( 'Imports & Exports', 'computer-repair-shop' ), 'manage_options', 
		'wcrb_imports_exports', array( $WCRB_IMPORTS_EXPORTS, 'imports_exports_functionality' ), 1500 );
	add_submenu_page( 
		'edit.php?post_type=rep_jobs', __( 'Print Screen', 'computer-repair-shop' ), 
		__( 'Print Screen', 'computer-repair-shop' ), 'edit_rep_job', 
		'wc_computer_repair_print', 'wc_computer_repair_print_functionality', 1500 );

	$_deviceservices = sprintf( /* translators: %s: plural device label from Settings (e.g. "Models") */ esc_html__( '%s and Services', 'computer-repair-shop' ), $wc_device_label_plural );

	$WCRB_DEVICE_SERVICE_MANAGER = WCRB_DEVICE_SERVICE_MANAGER::getInstance();
	add_submenu_page( 
		'edit.php?post_type=rep_devices', $_deviceservices, 
		$_deviceservices, 'edit_rep_devices', 
		'wcrb_manage_devices_services', array($WCRB_DEVICE_SERVICE_MANAGER, 'devices_services_management_output'), 1500 );
}
add_action( 'admin_menu', 'wc_add_comp_rep_pages' );

// WordPress menu highlighting fix
if ( ! function_exists( 'wc_repairbuddy_menu_highlight_fix' ) ) :
	function wc_repairbuddy_menu_highlight_fix() {
		global $parent_file, $submenu_file, $post_type, $taxonomy;
		
		$repairbuddy_post_types = array( 'rep_jobs', 'rep_estimates', 'rep_devices', 'rep_services', 'rep_products', 'rep_reviews', 'rep_devices_other' );
		$repairbuddy_taxonomies = array( 'device_brand', 'device_type', 'service_type', 'brand_type', 'part_type' );
		$repairbuddy_pages = array(
			'wc-computer-rep-shop-handle',
			'wc-computer-rep-shop-appointments',
			'wc-computer-rep-shop-payments',
			'wc-computer-rep-reports',
			'wcrb_reminder_logs',
			'wc-computer-rep-shop-clients',
			'wcrb_customer_devices',
			'wc-computer-rep-shop-technicians',
			'wc-computer-rep-shop-managers',
			'wc_computer_repair_print',
			'wcrb_imports_exports',
			'wcrb_reviews',
			'wcrb-manage-expenses'
		);
		
		if (in_array($post_type, $repairbuddy_post_types)) {
			$parent_file = 'wc-computer-rep-shop-handle';
		}
		
		if (in_array($taxonomy, $repairbuddy_taxonomies)) {
			$parent_file = 'wc-computer-rep-shop-handle';
		}
		
		if (isset($_GET['page']) && in_array($_GET['page'], $repairbuddy_pages)) {
			$parent_file = 'wc-computer-rep-shop-handle';
			$submenu_file = $_GET['page'];
		}
	}
	add_action('admin_head', 'wc_repairbuddy_menu_highlight_fix');
endif;

// 2. JavaScript fallback for edge cases
if ( ! function_exists( 'wc_keep_repairbuddy_menu_open_js' ) ) :
	function wc_keep_repairbuddy_menu_open_js() {
		$current_screen = get_current_screen();
		$is_repairbuddy_page = false;
		
		$repairbuddy_ids = array(
			'toplevel_page_wc-computer-rep-shop-handle',
			'admin_page_wc-computer-rep-shop-appointments',
			'edit-rep_jobs',
			'edit-rep_estimates',
			'edit-rep_devices',
			'edit-rep_services',
			'edit-rep_products',
			'admin_page_wc-computer-rep-shop-payments',
			'admin_page_wc-computer-rep-reports',
			'edit-rep_reviews',
			'admin_page_wcrb_reminder_logs',
			'admin_page_wc-computer-rep-shop-clients',
			'admin_page_wcrb_customer_devices',
			'admin_page_wc-computer-rep-shop-technicians',
			'admin_page_wc-computer-rep-shop-managers',
			'admin_page_wc_computer_repair_print',
			'admin_page_wcrb_imports_exports',
			'admin_page_wcrb_reviews',
			'admin_page_wcrb-manage-expenses',
		);
		
		if ($current_screen && in_array($current_screen->id, $repairbuddy_ids)) {
			$is_repairbuddy_page = true;
		}
		
		if ($is_repairbuddy_page) {
			?>
			<script type="text/javascript">
			jQuery(document).ready(function($) {
				$('#toplevel_page_wc-computer-rep-shop-handle').addClass('wp-has-current-submenu wp-menu-open').removeClass('wp-not-current-submenu');
				$('#toplevel_page_wc-computer-rep-shop-handle > a').addClass('wp-has-current-submenu wp-menu-open');
			});
			</script>
			<?php
		}
	}
	add_action( 'admin_footer', 'wc_keep_repairbuddy_menu_open_js' );
endif;

if ( ! function_exists( 'wcrb_frontend_editor_base_url' ) ) :
	/**
	 * Base front-end dashboard URL for the admin shortcut bar.
	 *
	 * More forgiving than wcrb_myaccount_screen_url() on purpose: that one only
	 * trusts the `wc_rb_my_account_page_id` option, which is not always populated
	 * (it is currently -1 on this install), so this falls back to the published
	 * page that holds the [wc_cr_my_account] shortcode.
	 *
	 * @return string Empty string when no front-end dashboard can be found.
	 */
	function wcrb_frontend_editor_base_url() {
		static $base = null;

		if ( null !== $base ) {
			return $base;
		}

		$base    = '';
		$page_id = (int) get_option( 'wc_rb_my_account_page_id' );

		// Only trust the option when it points at a published page: a deselected or
		// drafted page must not produce a (dead) front-end link.
		if ( $page_id > 0 && 'publish' === get_post_status( $page_id ) ) {
			$base = (string) get_permalink( $page_id );
		}

		if ( '' === $base ) {
			$pages = get_posts( array(
				'post_type'      => 'page',
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				's'              => '[wc_cr_my_account]',
				'fields'         => 'ids',
				'no_found_rows'  => true,
			) );

			if ( $pages ) {
				$base = (string) get_permalink( (int) $pages[0] );
			}
		}

		return $base;
	}
endif;

if ( ! function_exists( 'wcrb_frontend_editor_notice' ) ) :
	/**
	 * Nudge staff towards the new front-end editors from the wp-admin screens they
	 * replace: the Jobs / Estimates list and the single job / estimate edit screens.
	 *
	 * Renders a dismissible admin notice with a button that opens the matching
	 * front-end screen (the record-specific editor on the single screens).
	 */
	function wcrb_frontend_editor_notice() {
		if ( ! function_exists( 'get_current_screen' ) ) {
			return;
		}

		$screen = get_current_screen();
		if ( ! $screen ) {
			return;
		}

		// Only the screens the front-end editor replaces.
		$order_types = array( 'rep_jobs', 'rep_estimates' );
		if ( ! in_array( $screen->post_type, $order_types, true ) ) {
			return;
		}
		if ( ! in_array( $screen->base, array( 'edit', 'post' ), true ) ) {
			return;
		}

		// Staff only (the front-end editors are staff-only).
		$roles = (array) wp_get_current_user()->roles;
		if ( ! array_intersect( $roles, array( 'administrator', 'store_manager', 'technician' ) ) ) {
			return;
		}

		$is_estimate = ( 'rep_estimates' === $screen->post_type );
		$base_url    = wcrb_frontend_editor_base_url();
		$url         = '';
		$text        = '';
		$button      = __( 'Open the new screen', 'computer-repair-shop' );

		if ( empty( $base_url ) ) {
			// No (published) front-end dashboard: prompt to set one up instead of
			// hiding the bar. Deselecting the Dashboard Page or leaving that page as a
			// draft used to make the bar disappear completely.
			$url    = admin_url( 'admin.php?page=wc-computer-rep-shop-handle#wc_rb_page_settings' );
			$button = __( 'Open Pages Setup', 'computer-repair-shop' );
			$text   = __( 'The front-end Job and Estimate screens need a Dashboard Page: create a page containing the [wc_cr_my_account] shortcode and select it under Settings → "Select Dashboard Page".', 'computer-repair-shop' );
		} elseif ( 'edit' === $screen->base ) {
			// List screens.
			$url  = add_query_arg( 'screen', $is_estimate ? 'estimates' : 'jobs', $base_url );
			$text = $is_estimate
				? __( 'Check the new way to manage estimates on your front-end dashboard.', 'computer-repair-shop' )
				: __( 'Check the new way to manage jobs on your front-end dashboard.', 'computer-repair-shop' );
		} else {
			// Single edit screens: link straight to that record's front-end editor.
			$post_id = isset( $_GET['post'] ) ? intval( $_GET['post'] ) : 0;
			if ( ! $post_id ) {
				return;
			}

			$url = add_query_arg(
				array(
					'screen' => $is_estimate ? 'edit-estimate' : 'edit-job',
					'job_id' => $post_id,
				),
				$base_url
			);

			$text = $is_estimate
				? __( 'This estimate can be edited in the new front-end estimate editor.', 'computer-repair-shop' )
				: __( 'This job can be edited in the new front-end job editor.', 'computer-repair-shop' );
		}

		// Nothing to link to when the My Account page is not set up.
		if ( empty( $url ) ) {
			return;
		}
		?>
		<div id="wcrb-frontend-bar" class="wcrb-frontend-bar" role="region" aria-label="<?php esc_attr_e( 'Front-end editor shortcut', 'computer-repair-shop' ); ?>">
			<span class="dashicons dashicons-external"></span>
			<span class="wcrb-frontend-bar-text">
				<strong><?php esc_html_e( 'New:', 'computer-repair-shop' ); ?></strong>
				<?php echo esc_html( $text ); ?>
			</span>
			<a class="button button-primary" target="_blank" rel="noopener" href="<?php echo esc_url( $url ); ?>">
				<?php echo esc_html( $button ); ?>
			</a>
			<button type="button" class="wcrb-frontend-bar-close" aria-label="<?php esc_attr_e( 'Dismiss', 'computer-repair-shop' ); ?>">&times;</button>
		</div>
		<style type="text/css">
			.wcrb-frontend-bar {
				position: fixed;
				left: 0;
				right: 0;
				bottom: 0;
				z-index: 100000;
				display: flex;
				align-items: center;
				gap: .75rem;
				padding: .6rem 1rem;
				background: #1d2327;
				color: #f0f0f1;
				font-size: 13px;
				box-shadow: 0 -2px 10px rgba(0, 0, 0, .25);
			}
			.wcrb-frontend-bar .dashicons {
				color: #72aee6;
				font-size: 18px;
				width: 18px;
				height: 18px;
			}
			.wcrb-frontend-bar-text { flex: 1; }
			.wcrb-frontend-bar .button { flex: 0 0 auto; }
			.wcrb-frontend-bar-close {
				background: transparent;
				border: 0;
				color: #c3c4c7;
				font-size: 18px;
				line-height: 1;
				cursor: pointer;
				padding: 0 .25rem;
			}
			.wcrb-frontend-bar-close:hover { color: #fff; }
			body.wp-admin { padding-bottom: 54px; }
		</style>
		<script type="text/javascript">
			( function () {
				var bar = document.getElementById( 'wcrb-frontend-bar' );
				if ( ! bar ) {
					return;
				}
				try {
					if ( window.localStorage && '1' === localStorage.getItem( 'wcrbFrontendBarDismissed' ) ) {
						bar.parentNode.removeChild( bar );
						return;
					}
				} catch ( e ) {}
				var close = bar.querySelector( '.wcrb-frontend-bar-close' );
				if ( close ) {
					close.addEventListener( 'click', function () {
						try { localStorage.setItem( 'wcrbFrontendBarDismissed', '1' ); } catch ( e ) {}
						bar.parentNode.removeChild( bar );
					} );
				}
			} )();
		</script>
		<?php
	}
endif;
// Rendered in the footer on purpose: the plugin removes every `admin_notices`
// callback on exactly these screens (see wcrb_disable_admin_notices()), so a
// regular notice could never appear there.
add_action( 'admin_footer', 'wcrb_frontend_editor_notice' );

if ( ! function_exists( 'wcrb_admin_bar_dashboard_setup_url' ) ) :
	/**
	 * Pages Setup deep link on the RepairBuddy settings screen.
	 *
	 * @return string
	 */
	function wcrb_admin_bar_dashboard_setup_url() {
		return admin_url( 'admin.php?page=wc-computer-rep-shop-handle#wc_rb_page_settings' );
	}
endif;

if ( ! function_exists( 'wcrb_dashboard_is_set_up' ) ) :
	/**
	 * Is the front-end Dashboard page actually usable?
	 *
	 * "Not set" covers all three ways the option can go missing: never chosen
	 * (empty / -1 from the empty <select>), deselected, or pointing at a page that
	 * has since been deleted or drafted. Any of those must send the user to Pages
	 * Setup instead of a dead front-end link.
	 *
	 * @return bool
	 */
	function wcrb_dashboard_is_set_up() {
		$page_id = (int) get_option( 'wc_rb_my_account_page_id' );

		if ( $page_id < 1 ) {
			return false;
		}

		return 'publish' === get_post_status( $page_id ) && '' !== (string) get_permalink( $page_id );
	}
endif;

if ( ! function_exists( 'wcrb_admin_bar_dashboard_link' ) ) :
	/**
	 * RepairBuddy Dashboard shortcut in the WordPress admin bar.
	 *
	 * Opens the front-end dashboard, or Pages Setup when none is selected. The node
	 * carries the plugin icon and is painted with the fixed RepairBuddy brand colours
	 * (see wcrb_admin_bar_dashboard_link_styles()), so it reads as part of RepairBuddy
	 * rather than core.
	 *
	 * wp-admin nodes keep their text left-aligned; the icon is a background image
	 * on a padded node so it works without a dashicon of our own.
	 *
	 * @param WP_Admin_Bar $wp_admin_bar Admin bar instance.
	 */
	function wcrb_admin_bar_dashboard_link( $wp_admin_bar ) {
		if ( ! is_admin_bar_showing() || ! is_user_logged_in() ) {
			return;
		}

		// The dashboard is staff territory: customers keep their own My Account entry.
		$roles = (array) wp_get_current_user()->roles;
		if ( ! array_intersect( $roles, array( 'administrator', 'store_manager', 'technician' ) ) ) {
			return;
		}

		$is_set_up = wcrb_dashboard_is_set_up();
		$url       = $is_set_up
			? (string) get_permalink( (int) get_option( 'wc_rb_my_account_page_id' ) )
			: wcrb_admin_bar_dashboard_setup_url();

		$menu_name = get_option( 'menu_name_p' );
		$menu_name = ( empty( $menu_name ) ) ? esc_html__( 'Repair Buddy', 'computer-repair-shop' ) : wp_unslash( $menu_name );

		$title = esc_html__( 'RepairBuddy Dashboard', 'computer-repair-shop' );

		// A restrained marker, so an unconfigured install is obvious from any screen.
		if ( ! $is_set_up ) {
			$title .= ' <span class="wcrb-ab-setup-badge">' . esc_html__( 'Set up', 'computer-repair-shop' ) . '</span>';
		}

		$wp_admin_bar->add_node( array(
			'id'     => 'wcrb-dashboard',
			'title'  => $title,
			'href'   => $url,
			'parent' => 'top-secondary',
			'meta'   => array(
				'class' => $is_set_up ? 'wcrb-ab-dashboard' : 'wcrb-ab-dashboard wcrb-ab-dashboard-unset',
				'title' => $is_set_up
					/* translators: %s: menu name (e.g. Repair Buddy) */
					? sprintf( esc_html__( 'Open the %s Dashboard', 'computer-repair-shop' ), $menu_name )
					/* translators: %s: menu name (e.g. Repair Buddy) */
					: sprintf( esc_html__( 'The %s Dashboard needs a page: open Pages Setup', 'computer-repair-shop' ), $menu_name ),
				'target' => $is_set_up ? '_blank' : '',
				'rel'    => $is_set_up ? 'noopener' : '',
			),
		) );
	}
endif;

if ( ! function_exists( 'wcrb_admin_bar_dashboard_link_styles' ) ) :
	/**
	 * Colour the admin bar node.
	 *
	 * Fixed brand colours rather than the Styling palette: the shortcut should look
	 * the same on every install and must not drift when a site recolours the
	 * dashboard. `#fd6742` at rest (the more prominent of the two), `#063e70` on
	 * hover, white text throughout.
	 *
	 * Inline on admin_head so it applies to wp-admin and the front end alike: the
	 * admin-bar styles are printed by core and there is no handle of ours to attach
	 * to on every screen.
	 *
	 * The node is parented to top-secondary, so the anchor is NOT a direct child of
	 * .quicklinks — a `.quicklinks > #wp-admin-bar-wcrb-dashboard` selector never
	 * matches and the bar stays core grey. Anchor off the node id instead, which is
	 * unique on the page and works from either menu group.
	 */
	function wcrb_admin_bar_dashboard_link_styles() {
		if ( ! is_admin_bar_showing() || ! is_user_logged_in() ) {
			return;
		}

		$bg         = '#fd6742';
		$bg_hover   = '#063e70';
		$text_color = '#ffffff';
		?>
		<style type="text/css" id="wcrb-admin-bar-dashboard-css">
			#wpadminbar #wp-admin-bar-wcrb-dashboard > .ab-item {
				background-color: <?php echo esc_attr( $bg ); ?> !important;
				color: <?php echo esc_attr( $text_color ); ?> !important;
				background-image: url(<?php echo esc_url( plugins_url( 'assets/admin/images/computer-repair.png', __FILE__ ) ); ?>) !important;
				background-repeat: no-repeat !important;
				background-position: 8px center !important;
				background-size: 18px 17px !important;
				padding-left: 32px !important;
				display: flex !important;
				align-items: center;
				gap: 6px;
				line-height: 1;
			}
			#wpadminbar #wp-admin-bar-wcrb-dashboard > .ab-item:hover,
			#wpadminbar #wp-admin-bar-wcrb-dashboard > .ab-item:focus,
			#wpadminbar #wp-admin-bar-wcrb-dashboard > .ab-item:active {
				background-color: <?php echo esc_attr( $bg_hover ); ?> !important;
				color: <?php echo esc_attr( $text_color ); ?> !important;
			}
			/* Core paints hover/highlight spans; keep the label white over the brand fill. */
			#wpadminbar #wp-admin-bar-wcrb-dashboard > .ab-item,
			#wpadminbar #wp-admin-bar-wcrb-dashboard > .ab-item span {
				color: <?php echo esc_attr( $text_color ); ?> !important;
			}
			#wpadminbar #wp-admin-bar-wcrb-dashboard > .ab-item .wcrb-ab-setup-badge {
				display: inline-block;
				margin-left: 2px;
				padding: 0 5px;
				border-radius: 8px;
				background: rgba(255, 255, 255, .22);
				font-size: 10px;
				font-weight: 600;
				line-height: 16px;
				letter-spacing: .02em;
				text-transform: uppercase;
			}
		</style>
		<?php
	}
endif;
add_action( 'admin_bar_menu', 'wcrb_admin_bar_dashboard_link', 100 );
add_action( 'admin_head', 'wcrb_admin_bar_dashboard_link_styles' );
add_action( 'wp_head', 'wcrb_admin_bar_dashboard_link_styles' );

if ( ! function_exists( 'wcrb_dashboard_setup_notice' ) ) :
	/**
	 * Tell staff the front-end Dashboard still needs a page.
	 *
	 * Runs on every wp-admin screen (not admin_notices) so the nudge also shows on
	 * the Pages Setup screen itself, where the fix lives. Dismissal is handled in
	 * the footer script below and remembered per user.
	 */
	function wcrb_dashboard_setup_notice() {
		if ( ! is_admin() || ! current_user_can( 'edit_pages' ) || wcrb_dashboard_is_set_up() ) {
			return;
		}

		$menu_name = get_option( 'menu_name_p' );
		$menu_name = ( empty( $menu_name ) ) ? esc_html__( 'Repair Buddy', 'computer-repair-shop' ) : wp_unslash( $menu_name );
		?>
		<div id="wcrb-dashboard-setup-notice" class="notice notice-warning wcrb-setup-notice" style="display:none;">
			<p>
				<strong><?php
					/* translators: %s: menu name (e.g. Repair Buddy) */
					printf( esc_html__( '%s Dashboard is not ready yet.', 'computer-repair-shop' ), esc_html( $menu_name ) );
				?></strong>
				<?php esc_html_e( 'Please setup your Dashboard to manage everything modern way — create a page with the [wc_cr_my_account] shortcode and select it as your Dashboard Page.', 'computer-repair-shop' ); ?>
			</p>
			<p>
				<a href="<?php echo esc_url( wcrb_admin_bar_dashboard_setup_url() ); ?>" class="button button-primary">
					<?php esc_html_e( 'Set up Dashboard', 'computer-repair-shop' ); ?>
				</a>
			</p>
		</div>
		<script type="text/javascript">
			( function () {
				var notice = document.getElementById( 'wcrb-dashboard-setup-notice' );
				if ( ! notice ) {
					return;
				}
				try {
					if ( window.localStorage && '1' === localStorage.getItem( 'wcrbDashboardSetupNoticeDismissed' ) ) {
						return;
					}
				} catch ( e ) {}

				// Place it at the top of the main content, not above the admin menu.
				var host = document.querySelector( '.wrap' );
				if ( host && host.parentNode ) {
					host.parentNode.insertBefore( notice, host );
				} else {
					document.body.appendChild( notice );
				}
				notice.style.display = '';

				var button = document.createElement( 'button' );
				button.type      = 'button';
				button.className = 'notice-dismiss';
				button.setAttribute( 'aria-label', '<?php echo esc_js( __( 'Dismiss this notice', 'computer-repair-shop' ) ); ?>' );
				button.addEventListener( 'click', function () {
					try { localStorage.setItem( 'wcrbDashboardSetupNoticeDismissed', '1' ); } catch ( e ) {}
					notice.parentNode.removeChild( notice );
				} );
				notice.appendChild( button );
			} )();
		</script>
		<?php
	}
endif;
add_action( 'admin_footer', 'wcrb_dashboard_setup_notice' );

if ( ! function_exists( 'wcrb_settings_hash_tab_js' ) ) :
	/**
	 * Keep the tab from a deep link open on the RepairBuddy settings page, e.g.
	 * admin.php?page=wc-computer-rep-shop-handle#wc_rb_page_settings (the links the
	 * "no Dashboard Page selected" notice and the front-end reminder shortcuts use).
	 *
	 * The settings tabs are Foundation tabs whose own deep-link handling does not
	 * fire here (the menu's data-tabs target id does not exist in the markup), so
	 * the hash is applied manually: the tab link is clicked first so the tab
	 * library can handle it, and the Foundation 6 classes are toggled as a fallback.
	 */
	function wcrb_settings_hash_tab_js() {
		$page = isset( $_GET['page'] ) ? sanitize_text_field( $_GET['page'] ) : '';

		if ( 'wc-computer-rep-shop-handle' !== $page ) {
			return;
		}
		?>
		<script type="text/javascript">
		( function () {
			var hash = ( window.location.hash || '' ).replace( '#', '' );
			if ( ! hash ) {
				return;
			}

			function activate() {
				var menu   = document.getElementById( 'example-tabs' );
				var target = document.getElementById( hash );

				if ( ! menu || ! target ) {
					return false;
				}

				// A deep link may point at a field inside a panel — use the panel itself.
				var panel = ( target.classList && target.classList.contains( 'tabs-panel' ) )
					? target
					: ( target.closest ? target.closest( '.tabs-panel' ) : null );

				if ( ! panel || ! panel.id ) {
					return false;
				}

				var link = menu.querySelector( 'a[href="#' + panel.id + '"]' );
				if ( ! link ) {
					return false;
				}

				if ( window.jQuery ) {
					window.jQuery( link ).trigger( 'click' );
				} else {
					link.click();
				}

				window.setTimeout( function () {
					if ( panel.classList.contains( 'is-active' ) ) {
						return; // The tab library handled it.
					}

					var i;
					var items = menu.querySelectorAll( 'li.tabs-title' );
					for ( i = 0; i < items.length; i++ ) {
						items[ i ].classList.remove( 'is-active' );
					}

					var panels = document.querySelectorAll( '.tabs-panel' );
					for ( i = 0; i < panels.length; i++ ) {
						panels[ i ].classList.remove( 'is-active' );
						panels[ i ].style.display = 'none';
					}

					if ( link.parentNode ) {
						link.parentNode.classList.add( 'is-active' );
					}
					panel.classList.add( 'is-active' );
					panel.style.display = 'block';
				}, 80 );

				return true;
			}

			if ( ! activate() ) {
				document.addEventListener( 'DOMContentLoaded', activate );
				window.addEventListener( 'load', activate );
			}
		} )();
		</script>
		<?php
	}
endif;
add_action( 'admin_footer', 'wcrb_settings_hash_tab_js' );
