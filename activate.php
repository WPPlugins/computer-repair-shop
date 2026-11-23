<?php
if ( ! defined( 'ABSPATH' ) ) { 
	exit;
}
if ( ! function_exists( 'wc_computer_repair_shop_default_status_data' ) ) :
	/***
	 * Default Status Data
	 * Being used in both updated.php and active.php
	 */
	function wc_computer_repair_shop_default_status_data() {
		global $wpdb;

		/**
		 * Job Default Status Feature
		 * Default Data
		 *
		 * @since 3.1
		 */
		$computer_repair_job_status = $wpdb->prefix . 'wc_cr_job_status';

		$result = $wpdb->get_results( "SELECT `status_id` from `" . $computer_repair_job_status . "` WHERE `status_id` IS NOT NULL" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared

		if ( count( $result ) == 0 ) {
			$order_status = array(
				"new"            => esc_html__( "New Order", "computer-repair-shop" ),
				"quote"          => esc_html__( "Quote", "computer-repair-shop" ),
				"cancelled"      => esc_html__( "Cancelled", "computer-repair-shop" ),
				"inprocess"      => esc_html__( "In Process", "computer-repair-shop" ),
				"inservice"      => esc_html__( "In Service", "computer-repair-shop" ),
				"ready_complete" => esc_html__( "Ready/Complete", "computer-repair-shop" ),
				"delivered"      => esc_html__( "Delivered", "computer-repair-shop" ),
			);

			// Repair Flow stage each default status is filed under.
			$job_status_stages = array(
				"new"            => "todo",
				"quote"          => "todo",
				"cancelled"      => "cancelled",
				"inprocess"      => "inprocess",
				"inservice"      => "inprocess",
				"ready_complete" => "review",
				"delivered"      => "done",
			);

			foreach ( $order_status as $key => $value ) {
				$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					$computer_repair_job_status,
					array(
						'status_name'              => $value,
						'status_slug'              => $key,
						'stage'                    => isset( $job_status_stages[ $key ] ) ? $job_status_stages[ $key ] : 'inprocess',
						'status_description'       => "",
						'invoice_label'            => esc_html__( "Invoice", "computer-repair-shop" ),
						'inventory_count'          => "",
						'status_email_message'     => "",
						'status_email_subject'     => "",
						'status_email_footer'      => "",
						'status_sms_message'       => "",
						'signature_request_title'  => "",
						'signature_request_status' => "inactive",
						'status_notification'      => "email_sms",
						'status_status'            => "active",
					)
				);
			}
		}
	}
endif;

if ( ! function_exists( 'wc_rb_create_default_pages' ) ) {
	function wc_rb_create_default_pages() {
		//Check if pages are setup
		$pages_setup_status = get_option( 'wc_rb_setup_pages_once' );

		if ( $pages_setup_status == 'YES' ) {
			return '';
		}

		if ( empty( get_option( 'wc_rb_status_check_page_id' ) ) ) {
			//Setup Status Check page.
			$theReturnId = $page_args = '';
			$page_args = array(
				'post_title'    => esc_html__( 'Job Status', 'computer-repair-shop' ),
				'post_content'  => '[wc_order_status_form]',
				'post_status'   => 'publish',
				'post_author'   => 1,
				'post_type'     => 'page',
			);
			// Insert the post into the database
			$theReturnId = wp_insert_post( $page_args );

			update_option( 'wc_rb_status_check_page_id', $theReturnId );
		}

		if ( empty( get_option( 'wc_rb_get_feedback_page_id' ) ) ) {
			//Setup Status Check page.
			$theReturnId = $page_args = '';
			$page_args = array(
				'post_title'    => esc_html__( 'Review Your Job', 'computer-repair-shop' ),
				'post_content'  => '[wc_get_order_feedback]',
				'post_status'   => 'publish',
				'post_author'   => 1,
				'post_type'     => 'page',
			);
			// Insert the post into the database
			$theReturnId = wp_insert_post( $page_args );

			update_option( 'wc_rb_get_feedback_page_id', $theReturnId );
		}

		if ( empty( get_option( 'wc_rb_device_booking_page_id' ) ) ) {
			//Setup booking page.
			$theReturnId = $page_args = '';
			$page_args = array(
				'post_title'    => esc_html__( 'Book Device', 'computer-repair-shop' ),
				'post_content'  => '[wcrb_booking_system hidetypes="no" hidebrands="NO" hidedevices="NO" selectedtype="" selectedbrand="" selecteddevice="" show_popular="YES" selectedservice="" hide_search="NO" groupedservices="NO" wcrb_book_warranty="NO" wcrb_warranty_label="Claim Warranty"]',
				'post_status'   => 'publish',
				'post_author'   => 1,
				'post_type'     => 'page',
			);
			// Insert the post into the database
			$theReturnId = wp_insert_post( $page_args );

			update_option( 'wc_rb_device_booking_page_id', $theReturnId );

		}

		if ( empty( get_option( 'wc_rb_my_account_page_id' ) ) ) {
			//Setup my account page.
			$theReturnId = $page_args = '';
			$page_args = array(
				'post_title'    => esc_html__( 'My Account', 'computer-repair-shop' ),
				'post_content'  => '[wc_cr_my_account]',
				'post_status'   => 'publish',
				'post_author'   => 1,
				'post_type'     => 'page',
			);
			// Insert the post into the database
			$theReturnId = wp_insert_post( $page_args );

			update_option( 'wc_rb_my_account_page_id', $theReturnId );
			update_option( 'wc_rb_customer_login_page', $theReturnId );
		}

		if ( empty( get_option( 'wc_rb_list_services_page_id' ) ) ) {
			//Setup services.
			$theReturnId = $page_args = '';
			$page_args = array(
				'post_title'    => esc_html__( 'Our Services', 'computer-repair-shop' ),
				'post_content'  => '[wc_list_services]',
				'post_status'   => 'publish',
				'post_author'   => 1,
				'post_type'     => 'page',
			);
			// Insert the post into the database
			$theReturnId = wp_insert_post( $page_args );

			update_option( 'wc_rb_list_services_page_id', $theReturnId );
		}

		if ( empty( get_option( 'wc_rb_list_parts_page_id' ) ) ) {
			//Products setp.
			$theReturnId = $page_args = '';
			$page_args = array(
				'post_title'    => esc_html__( 'Parts', 'computer-repair-shop' ),
				'post_content'  => '[wc_list_products]',
				'post_status'   => 'publish',
				'post_author'   => 1,
				'post_type'     => 'page',
			);
			// Insert the post into the database
			$theReturnId = wp_insert_post( $page_args );

			update_option( 'wc_rb_list_parts_page_id', $theReturnId );
		}

		update_option( 'wc_rb_setup_pages_once', 'YES' );
	}
}

if ( ! function_exists( 'wc_computer_repair_shop_default_payment_data' ) ):
	/***
	 * Default Payment Methods
	 * Being used in both updated.php and active.php
	 */
	function wc_computer_repair_shop_default_payment_data() {
		global $wpdb;

		/**
		 * Job Default Payment Statuses
		 * Default Data
		 *
		 * @Since 3.7946
		 */
		$computer_repair_payment_status = $wpdb->prefix.'wc_cr_payment_status';

		$result = $wpdb->get_results("SELECT `status_id` from `".$computer_repair_payment_status."` WHERE `status_id` IS NOT NULL"); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared

		if(count($result) == 0) {
			$payment_status = array(
				'nostatus' 	    => esc_html__( 'No Status', 'computer-repair-shop' ),
				'credit' 	    => esc_html__( 'Credit', 'computer-repair-shop' ),
				'paid' 		    => esc_html__( 'Paid', 'computer-repair-shop' ),
				'partial' 	    => esc_html__( 'Partially Paid', 'computer-repair-shop' ),
			);

			foreach( $payment_status as $key=>$value ) {
				$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					$computer_repair_payment_status, 
					array( 
						'status_id' 			=> "", 
						'status_name' 			=> $value, 
						'status_slug' 			=> $key,
						'status_description' 	=> "",
						'status_status' 		=> "active",
					)
				);
			}
		}
	}
endif;

if ( ! function_exists( 'repairbuddy_create_expense_tables' ) ) : 
	function repairbuddy_create_expense_tables() {
		global $wpdb;
		$charset_collate = $wpdb->get_charset_collate();
		
		require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
		
		// Create expense categories table
		$expense_categories = $wpdb->prefix . 'wc_cr_expense_categories';
		$sql = 'CREATE TABLE IF NOT EXISTS ' . $expense_categories . '(
			`category_id` bigint(20) NOT NULL AUTO_INCREMENT,
			`category_name` varchar(100) NOT NULL,
			`category_description` text NULL,
			`category_type` varchar(50) NOT NULL DEFAULT "expense", -- expense/income
			`parent_category_id` bigint(20) DEFAULT 0,
			`color_code` varchar(7) DEFAULT "#3498db",
			`icon_class` varchar(50) NULL,
			`is_active` tinyint(1) DEFAULT 1,
			`is_default` tinyint(1) DEFAULT 0,
			`taxable` tinyint(1) DEFAULT 1,
			`tax_rate` decimal(5,2) DEFAULT 0.00,
			`sort_order` int(11) DEFAULT 0,
			`created_by` bigint(20) NULL,
			`created_at` datetime DEFAULT CURRENT_TIMESTAMP,
			`updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY (`category_id`),
			KEY `idx_category_type` (`category_type`),
			KEY `idx_parent_category` (`parent_category_id`),
			KEY `idx_is_active` (`is_active`),
			KEY `idx_sort_order` (`sort_order`)
		) ' . $charset_collate . ';';
		dbDelta($sql);
		
		// Create expenses table
		$expenses = $wpdb->prefix . 'wc_cr_expenses';
		$sql = 'CREATE TABLE IF NOT EXISTS ' . $expenses . '(
			`expense_id` bigint(20) NOT NULL AUTO_INCREMENT,
			`expense_number` varchar(50) NOT NULL, -- Unique identifier: EXP-2024-001
			`expense_date` date NOT NULL,
			`category_id` bigint(20) NOT NULL,
			`description` text NOT NULL,
			`amount` decimal(10,2) NOT NULL,
			`tax_amount` decimal(10,2) DEFAULT 0.00,
			`tax_rate` decimal(5,2) DEFAULT 0.00,
			`tax_included` tinyint(1) DEFAULT 0, -- 1: tax already part of amount
			`total_amount` decimal(10,2) NOT NULL,
			`payment_method` varchar(50) NULL, -- cash/credit/debit/bank_transfer/check/online
			`payment_status` varchar(20) DEFAULT "paid", -- paid/pending/partial/overdue
			`payment_date` date NULL,
			`receipt_number` varchar(100) NULL,
			`currency` varchar(3) DEFAULT "' . get_option('woocommerce_currency', 'USD') . '",
			`expense_type` varchar(50) DEFAULT "general", -- general/business/personal/operational
			`job_id` bigint(20) NULL, -- Link to repair job if expense is job-specific
			`technician_id` bigint(20) NULL, -- If expense is related to a technician
			`status` varchar(20) DEFAULT "active", -- active/void/refunded
			`approved_by` bigint(20) NULL,
			`approved_at` datetime NULL,
			`created_by` bigint(20) NULL,
			`created_at` datetime DEFAULT CURRENT_TIMESTAMP,
			`updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY (`expense_id`),
			UNIQUE KEY `uniq_expense_number` (`expense_number`),
			KEY `idx_expense_date` (`expense_date`),
			KEY `idx_category_id` (`category_id`),
			KEY `idx_job_id` (`job_id`),
			KEY `idx_technician_id` (`technician_id`),
			KEY `idx_payment_status` (`payment_status`),
			KEY `idx_status` (`status`),
			KEY `idx_created_by` (`created_by`)
		) ' . $charset_collate . ';';
		dbDelta($sql);
		
		// Insert default categories if table is empty
		$count = $wpdb->get_var("SELECT COUNT(*) FROM $expense_categories");
		if ($count == 0) {
			repairbuddy_insert_default_expense_categories();
		}
		
		// Update database version
		update_option( 'wc_cr_expense_db_version', '2.0.0' );
	}
	
	function repairbuddy_insert_default_expense_categories() {
		global $wpdb;
		$table_name = $wpdb->prefix . 'wc_cr_expense_categories';

		$dbver = get_option( 'wc_cr_expense_db_version' );
		if ( $dbver && version_compare( $dbver, '2.0.0', '>=' ) ) {
			return;
		}
		
		$default_categories = array(
			array(
				'category_name' => esc_html__('Parts & Components', 'computer-repair-shop'),
				'category_description' => esc_html__('Replacement parts and components', 'computer-repair-shop'),
				'color_code' => '#3498db',
				'sort_order' => 1,
				'is_default' => 0
			),
			array(
				'category_name' => esc_html__('Labor', 'computer-repair-shop'),
				'category_description' => esc_html__('Technician labor costs', 'computer-repair-shop'),
				'color_code' => '#2ecc71',
				'sort_order' => 2,
				'is_default' => 0
			),
			array(
				'category_name' => esc_html__('Shipping', 'computer-repair-shop'),
				'category_description' => esc_html__('Shipping and delivery costs', 'computer-repair-shop'),
				'color_code' => '#e74c3c',
				'sort_order' => 3,
				'is_default' => 0
			),
			array(
				'category_name' => esc_html__('Tools & Equipment', 'computer-repair-shop'),
				'category_description' => esc_html__('Tools and equipment purchases/rentals', 'computer-repair-shop'),
				'color_code' => '#9b59b6',
				'sort_order' => 4,
				'is_default' => 0
			),
			array(
				'category_name' => esc_html__('Software', 'computer-repair-shop'),
				'category_description' => esc_html__('Software licenses and subscriptions', 'computer-repair-shop'),
				'color_code' => '#1abc9c',
				'sort_order' => 5,
				'is_default' => 0
			),
			array(
				'category_name' => esc_html__('Rent & Utilities', 'computer-repair-shop'),
				'category_description' => esc_html__('Shop rent and utility bills', 'computer-repair-shop'),
				'color_code' => '#f39c12',
				'sort_order' => 6,
				'is_default' => 0
			),
			array(
				'category_name' => esc_html__('Marketing', 'computer-repair-shop'),
				'category_description' => esc_html__('Marketing and advertising expenses', 'computer-repair-shop'),
				'color_code' => '#d35400',
				'sort_order' => 7,
				'is_default' => 0
			),
			array(
				'category_name' => esc_html__('Office Supplies', 'computer-repair-shop'),
				'category_description' => esc_html__('Office supplies and stationery', 'computer-repair-shop'),
				'color_code' => '#7f8c8d',
				'sort_order' => 8,
				'is_default' => 0
			),
			array(
				'category_name' => esc_html__('Vehicle Expenses', 'computer-repair-shop'),
				'category_description' => esc_html__('Vehicle maintenance and fuel', 'computer-repair-shop'),
				'color_code' => '#34495e',
				'sort_order' => 9,
				'is_default' => 0
			),
			array(
				'category_name' => esc_html__('Miscellaneous', 'computer-repair-shop'),
				'category_description' => esc_html__('Other miscellaneous expenses', 'computer-repair-shop'),
				'color_code' => '#95a5a6',
				'sort_order' => 10,
				'is_default' => 1
			)
		);
		
		foreach ($default_categories as $category) {
			$wpdb->insert(
				$table_name,
				array(
					'category_name' => $category['category_name'],
					'category_description' => $category['category_description'],
					'category_type' => 'expense',  // Explicitly set as string
					'parent_category_id' => 0,
					'color_code' => $category['color_code'],
					'icon_class' => NULL,
					'is_active' => 1,
					'is_default' => $category['is_default'],
					'taxable' => 1,
					'tax_rate' => 0.00,
					'sort_order' => $category['sort_order'],
					'created_by' => NULL,
					'created_at' => current_time('mysql')
				),
				array(
					'%s', // category_name
					'%s', // category_description
					'%s', // category_type
					'%d', // parent_category_id
					'%s', // color_code
					'%s', // icon_class (NULL)
					'%d', // is_active
					'%d', // is_default
					'%d', // taxable
					'%f', // tax_rate
					'%d', // sort_order
					'%d', // created_by (NULL)
					'%s'  // created_at
				)
			);
		}
	}
endif;

	//Installation of plugin starts here.
	function wc_computer_repair_shop_install() {
		//Installs default values on activation.
		global $wpdb;
		require_once( ABSPATH .'wp-admin/includes/upgrade.php' );
		
		$charset_collate = $wpdb->get_charset_collate();

		update_option('offer_pic_de', 'on');
		
		update_option("wc_cr_shop_version", WC_CR_SHOP_VERSION);
		
		$payment_methods = get_option( 'wc_rb_payment_methods_active' );
		if ( empty ( $payment_methods ) ) {
			$default_methods = array( 'cash', 'bank-transfer', 'check', 'card-swipe', 'mobile-payment' );
			update_option( 'wc_rb_payment_methods_active', serialize( $default_methods ) );
		}

		/*
			Add User Role
			
			@Role Customer
			
			@Since 1.0.0
		*/
		$wc_role_existance = wc_get_role("customer");
		
		if($wc_role_existance == null) {
			add_role(
				'customer', 
				esc_html__('Customer', 'computer-repair-shop'), 
				array( 'read' => true, 'edit_posts' => false ) 
			);
		}

		$wc_role_existance = wc_get_role("technician");
		
		if($wc_role_existance == null) {
			add_role(
				'technician', 
				esc_html__('Technician', 'computer-repair-shop'), 
				array( 'read' => true, 'edit_posts' => true, 'delete_posts' => false ) 
			);
		}

		$wc_role_existance = wc_get_role("store_manager");
		
		if($wc_role_existance == null) {
			add_role(
				'store_manager', 
				esc_html__('Store Manager', 'computer-repair-shop'), 
				array( 'read' => true, 'edit_posts' => true, 'delete_posts' => true ) 
			);
		}
	
		
		/**
		 * Add Tables required
		 *
		 * @Since 2.0
		 */
		$computer_repair_items 			  = $wpdb->prefix.'wc_cr_order_items';
		$computer_repair_items_meta 	  = $wpdb->prefix.'wc_cr_order_itemmeta';
		$computer_repair_taxes 			  = $wpdb->prefix.'wc_cr_taxes';
		$computer_repair_job_status 	  = $wpdb->prefix.'wc_cr_job_status';
		$computer_repair_payment_status   = $wpdb->prefix.'wc_cr_payment_status';
		$computer_repair_history 		  = $wpdb->prefix.'wc_cr_job_history';
		$computer_repair_payments 		  = $wpdb->prefix.'wc_cr_payments';
		$computer_repair_maint_reminders  = $wpdb->prefix.'wc_cr_maint_reminders';
		$computer_repair_reminder_logs    = $wpdb->prefix.'wc_cr_reminder_logs';
		$computer_repair_customer_devices = $wpdb->prefix.'wc_cr_customer_devices';
		$computer_repair_feedback_log 	  = $wpdb->prefix.'wc_cr_feedback_log';
		$computer_repair_time_logs 		  = $wpdb->prefix . 'wc_cr_time_logs';
		$computer_repair_appointments 	  = $wpdb->prefix . 'wc_cr_appointments';
		$computer_repair_customer_notes   = $wpdb->prefix . 'wc_cr_customer_notes';
		$computer_repair_calendar_sync    = $wpdb->prefix . 'wc_cr_calendar_sync';

		$sql = 'CREATE TABLE IF NOT EXISTS ' . $computer_repair_calendar_sync . ' (
			`sync_id` BIGINT(20) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
			`provider` VARCHAR(20) NOT NULL,
			`source_type` VARCHAR(20) NOT NULL,
			`source_id` BIGINT(20) UNSIGNED NOT NULL,
			`remote_event_id` VARCHAR(255) DEFAULT NULL,
			`remote_calendar_id` VARCHAR(255) DEFAULT NULL,
			`event_hash` VARCHAR(32) DEFAULT NULL,
			`sync_status` VARCHAR(20) DEFAULT "pending",
			`last_error` TEXT,
			`last_synced_at` DATETIME DEFAULT NULL,
			`created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
			KEY `provider` (`provider`),
			KEY `source` (`source_type`, `source_id`),
			UNIQUE KEY `provider_source` (`provider`, `source_type`, `source_id`)
		) ' . $charset_collate . ';';
		dbDelta($sql);

		$sql = 'CREATE TABLE IF NOT EXISTS ' . $computer_repair_appointments . ' (
			`appointment_id` BIGINT(20) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
			`appointment_number` VARCHAR(50) UNIQUE,
			`job_id` BIGINT(20) UNSIGNED DEFAULT NULL,
			`customer_id` BIGINT(20) UNSIGNED NOT NULL,
			`technician_id` BIGINT(20) UNSIGNED DEFAULT NULL,
			`appointment_type` ENUM("store", "pickup", "onsite", "ship") DEFAULT "store",
			`appointment_date` DATE NOT NULL,
			`appointment_time` VARCHAR(50) NOT NULL,
			`appointment_datetime` DATETIME,
			`duration_minutes` INT DEFAULT 60,
			`status` ENUM("scheduled", "confirmed", "in_progress", "completed", "cancelled", "no_show", "rescheduled", "trashed") DEFAULT "scheduled",
			`location_type` ENUM("store", "customer_address", "onsite", "shipping") DEFAULT "store",
			`location_details` TEXT,
			`notes` TEXT,
			`status_note` TEXT,
			`reminder_sent` BOOLEAN DEFAULT FALSE,
			`created_by` BIGINT(20) UNSIGNED NOT NULL,
			`created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
			`updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			KEY `job_id` (`job_id`),
			KEY `customer_id` (`customer_id`),
			KEY `technician_id` (`technician_id`),
			KEY `created_by` (`created_by`)
		) ' . $charset_collate . ';';
		dbDelta($sql);
		
		$sql = 'CREATE TABLE IF NOT EXISTS '.$computer_repair_customer_devices.'(
			`device_id` bigint(20) NOT NULL AUTO_INCREMENT,
			`device_post_id` bigint(20) NULL,
			`device_label` varchar(600) NOT NULL,
			`serial_nuumber` varchar(200) NOT NULL,
			`pint_code` varchar(200) NOT NULL,
			`customer_id` bigint(20) NULL,
			`device_extra` longtext NULL,
			`device_note` text NULL,
			PRIMARY KEY (`device_id`)
		) '.$charset_collate.';';	
		dbDelta($sql);

		/*
		 * Flat index of each job's devices, so the public status lookup can match a
		 * serial exactly instead of running a regex over the serialized
		 * `_wc_device_data` meta. Rebuilt from that meta by wcrb_sync_job_devices().
		 *
		 * The device_* columns snapshot what the device looked like when the job was
		 * saved, so a later rename or deletion of the device does not silently
		 * rewrite the history of an old job.
		 */
		$computer_repair_job_devices = $wpdb->prefix.'wc_cr_job_devices';
		$sql = 'CREATE TABLE IF NOT EXISTS '.$computer_repair_job_devices.'(
			`index_id` bigint(20) NOT NULL AUTO_INCREMENT,
			`job_id` bigint(20) NOT NULL,
			`device_post_id` bigint(20) NULL,
			`serial` varchar(200) NOT NULL DEFAULT \'\',
			`note` text NULL,
			`position` smallint(5) NOT NULL DEFAULT 0,
			`device_title` varchar(255) NOT NULL DEFAULT \'\',
			`device_brand` varchar(255) NOT NULL DEFAULT \'\',
			`device_type` varchar(255) NOT NULL DEFAULT \'\',
			`device_label` varchar(600) NOT NULL DEFAULT \'\',
			PRIMARY KEY (`index_id`),
			KEY `job_id` (`job_id`),
			KEY `serial` (`serial`),
			KEY `device_post_id` (`device_post_id`)
		) '.$charset_collate.';';
		dbDelta($sql);

		$sql = 'CREATE TABLE IF NOT EXISTS ' . $computer_repair_time_logs . '(
				`log_id` bigint(20) NOT NULL AUTO_INCREMENT,
				`start_time` datetime NOT NULL,
				`end_time` datetime NULL,
				`time_type` varchar(50) NOT NULL,
				`activity` varchar(100) NOT NULL,
				`priority` varchar(20) NOT NULL DEFAULT "medium",
				`work_description` text NOT NULL,
				`technician_id` bigint(20) NOT NULL,
				`job_id` bigint(20) NOT NULL,
				`device_data` text NULL,
				`log_state` varchar(20) NOT NULL DEFAULT "pending",
				`total_minutes` int(11) NULL,
				`hourly_rate` decimal(10,2) NULL,
				`hourly_cost` decimal(10,2) NULL,
				`is_billable` tinyint(1) DEFAULT 1,
				`approved_by` bigint(20) NULL,
				`approved_at` datetime NULL,
				`rejection_reason` text NULL,
				`created_at` datetime DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY (`log_id`),
				KEY `idx_technician_id` (`technician_id`),
				KEY `idx_job_id` (`job_id`),
				KEY `idx_start_time` (`start_time`),
				KEY `idx_log_state` (`log_state`),
				KEY `idx_activity` (`activity`)
			) ' . $charset_collate . ';';
			dbDelta( $sql );

		$sql = 'CREATE TABLE IF NOT EXISTS ' . $computer_repair_customer_notes . ' (
				`note_id` bigint(20) NOT NULL AUTO_INCREMENT,
				`customer_id` bigint(20) NOT NULL,
				`note` longtext NOT NULL,
				`type` varchar(20) NOT NULL DEFAULT "private",
				`created_by` bigint(20) NULL,
				`created_at` datetime DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY (`note_id`),
				KEY `idx_customer_id` (`customer_id`)
			) ' . $charset_collate . ';';
			dbDelta( $sql );

		$sql = 'CREATE TABLE IF NOT EXISTS '.$computer_repair_reminder_logs.'(
			`log_id` bigint(20) NOT NULL AUTO_INCREMENT,
			`datetime` datetime NULL,
  			`customer_id` bigint(20) NULL,
			`job_id` bigint(20) NULL,
			`reminder_id` bigint(20) NULL,
			`email_to` varchar(200) NOT NULL,
			`sms_to` varchar(200) NOT NULL,
			`status` varchar(200) NOT NULL,
  			PRIMARY KEY (`log_id`)
		) '.$charset_collate.';';	
		dbDelta($sql);

		$sql = 'CREATE TABLE IF NOT EXISTS '.$computer_repair_feedback_log.'(
			`log_id` bigint(20) NOT NULL AUTO_INCREMENT,
			`datetime` datetime NULL,
			`job_id` bigint(20) NULL,
			`email_to` varchar(200) NOT NULL,
			`sms_to` varchar(200) NOT NULL,
			`type` varchar(200) NOT NULL,
			`action` varchar(200) NOT NULL,
  			PRIMARY KEY (`log_id`)
		) '.$charset_collate.';';	
		dbDelta($sql);

		$sql = 'CREATE TABLE IF NOT EXISTS '.$computer_repair_maint_reminders.'(
			`reminder_id` bigint(20) NOT NULL AUTO_INCREMENT,
			`datetime` datetime NULL,
  			`name` varchar(500) NULL,
			`description` longtext NULL,
			`interval` varchar(200) NOT NULL,
			`email_body` longtext NULL,
			`sms_body` longtext NULL,
			`device_type` varchar(200) NOT NULL,
			`device_brand` varchar(200) NOT NULL,
			`email_status` varchar(200) NOT NULL,
			`sms_status` varchar(200) NOT NULL,
			`reminder_status` varchar(200) NOT NULL,
			`last_execution` datetime NULL,
  			PRIMARY KEY (`reminder_id`)
		) '.$charset_collate.';';	
		dbDelta($sql);

		$sql = 'CREATE TABLE IF NOT EXISTS '.$computer_repair_payments.'(
			`payment_id` bigint(20) NOT NULL AUTO_INCREMENT,
			`date` datetime NULL,
  			`order_id` bigint(20) NOT NULL,
			`receiver_id` bigint(20) NULL,
			`method` varchar(50) NULL,
			`identifier` longtext NULL,
			`transaction_id` varchar(200) NULL,
			`payment_status` varchar(50) NOT NULL,
			`note` longtext NULL,
			`amount` double NULL,
			`discount` double NULL,
			`currency` varchar(30) NULL,
			`status` varchar(50) NULL,
			`woo_orders` longtext NULL,
  			PRIMARY KEY (`payment_id`)
		) '.$charset_collate.';';	
		dbDelta($sql);
		
		$sql = 'CREATE TABLE IF NOT EXISTS '.$computer_repair_items.'(
			`order_item_id` bigint(20) NOT NULL AUTO_INCREMENT,
			`order_item_name` varchar(100) NOT NULL,
  			`order_item_type` varchar(50) NOT NULL,
			`order_id` bigint(20) NOT NULL,
  			PRIMARY KEY (`order_item_id`)
		) '.$charset_collate.';';	
		dbDelta($sql);
		
		
		$sql = 'CREATE TABLE IF NOT EXISTS '.$computer_repair_items_meta.'(
			`meta_id` bigint(20) NOT NULL AUTO_INCREMENT,
			`order_item_id` bigint(20) NOT NULL,
  			`meta_key` varchar(250) NOT NULL,
			`meta_value` longtext NOT NULL,
  			PRIMARY KEY (`meta_id`),
			FOREIGN KEY (order_item_id) REFERENCES '.$computer_repair_items.'(order_item_id)
		) '.$charset_collate.';';	
		dbDelta($sql);

		/*
			@Since 2.5

			Reactivate the Plugin required
		*/
		$sql = 'CREATE TABLE IF NOT EXISTS '.$computer_repair_taxes.'(
			`tax_id` bigint(20) NOT NULL AUTO_INCREMENT,
			`tax_name` varchar(250) NOT NULL,
			`tax_description` varchar(250) NOT NULL,
			`tax_rate` varchar(50) NOT NULL,
			`tax_status` varchar(20) NOT NULL,
			PRIMARY KEY (`tax_id`)
		) '.$charset_collate.';';	
		dbDelta($sql);


		/*
			@Since 3.1

			Reactivate the Plugin required
		*/
		$sql = 'CREATE TABLE IF NOT EXISTS '.$computer_repair_job_status.'(
			`status_id` bigint(20) NOT NULL AUTO_INCREMENT,
			`status_name` varchar(250) NOT NULL,
			`status_slug` varchar(250) NOT NULL,
			`status_description` varchar(250) NOT NULL,
			`status_email_message` varchar(600) NOT NULL,
			`invoice_label` varchar(20) NOT NULL,
			`inventory_count` varchar(100) NOT NULL,
			`status_email_subject` varchar(255) NOT NULL,
			`status_email_footer` longtext NOT NULL,
			`status_sms_message` longtext NOT NULL,
			`signature_request_status` varchar(20) NOT NULL,
			`signature_request_title` varchar(250) NOT NULL,
			`status_notification` varchar(40) NOT NULL,
			`status_status` varchar(20) NOT NULL,
			`stage` varchar(50) NOT NULL DEFAULT "inprocess",
			PRIMARY KEY (`status_id`)
		) '.$charset_collate.';';	
		dbDelta($sql);

		/*
			@Since 3.7946

			Reactivate the Plugin required
		*/
		$sql = 'CREATE TABLE IF NOT EXISTS '.$computer_repair_payment_status.'(
			`status_id` bigint(20) NOT NULL AUTO_INCREMENT,
			`status_name` varchar(250) NOT NULL,
			`status_slug` varchar(250) NOT NULL,
			`status_description` varchar(250) NOT NULL,
			`status_email_message` varchar(600) NOT NULL,
			`status_status` varchar(20) NOT NULL,
			PRIMARY KEY (`status_id`)
		) '.$charset_collate.';';	
		dbDelta($sql);
		
		/*
			@Since 3.59

			Reactivate the Plugin
		*/
		$sql = 'CREATE TABLE IF NOT EXISTS '.$computer_repair_history.'(
			`history_id` 	bigint(20) NOT NULL AUTO_INCREMENT,
			`datetime`		datetime NULL,
			`job_id`		bigint(20) NULL,
			`name`			varchar(600) NULL,
			`type`			varchar(50) NULL,
			`field`			varchar(50) NULL,
			`change_detail`	longtext NULL,
			`user_id`		bigint(20) NULL,
			PRIMARY KEY (`history_id`)
		) '.$charset_collate.';';	
		dbDelta($sql);

		// Add this to activate.php/update.php
		$sql = 'CREATE TABLE IF NOT EXISTS ' . $wpdb->prefix . 'wc_cr_jobs' . ' (
			`job_id` bigint(20) NOT NULL AUTO_INCREMENT,
			`post_id` bigint(20) NOT NULL,
			`created_at` datetime NOT NULL,
			PRIMARY KEY (`job_id`),
			UNIQUE KEY `post_id` (`post_id`)
		) ' . $charset_collate . ';';
		dbDelta($sql);

		update_option( 'wcrb_turn_off_captcha', 'on' );
		update_option( 'wc_job_status_cr_notice', 'on' );
		update_option( 'wcrb_attach_pdf_in_customer_emails', 'on' );
		update_option( 'wcrb_next_service_date', 'on' );
		update_option( 'show_pickupdate', 'show' );

		/*
		 * Weekly analytics report: on by default, and queued immediately so the
		 * first Friday email does not wait for someone to open wp-admin.
		 *
		 * add_option() rather than update_option(): re-activating the plugin on
		 * an existing install must not undo an explicit opt-out.
		 */
		add_option( 'wcrb_weekly_report_email', 'on' );

		if ( function_exists( 'wcrb_weekly_report_sync_cron' ) ) {
			wcrb_weekly_report_sync_cron();
		}

		wc_capability_store_manager();
		wc_computer_repair_shop_default_status_data();
		wc_computer_repair_shop_default_payment_data();
		repairbuddy_create_expense_tables();
		wcrb_activation_create_walkin_customer();

		update_option( 'wcrb_first_installation', 'YES' );
	}//end of function wc_restaurant_install()

	if ( ! function_exists( 'wcrb_activation_create_walkin_customer' ) ) {
		/**
		 * Create a default "Walk-in" customer on plugin activation.
		 * Stores the user ID in option 'wcrb_default_customer'.
		 * Skips creation if the option already contains a valid user ID.
		 */
		function wcrb_activation_create_walkin_customer() {
			if ( get_option( 'first_time_user_configured' ) == 'yes' ) {
				return;
			}
			// Check if a walk-in customer already exists
			$default_customer_id = get_option( 'wcrb_default_customer', 0 );
			if ( $default_customer_id && get_userdata( $default_customer_id ) ) {
				return; // Already exists, do nothing
			}

			// Define walk-in customer details
			$first_name = __( 'Walk-in', 'computer-repair-shop' );
			$last_name  = __( 'Customer', 'computer-repair-shop' );
			$user_role  = 'customer';

			// Generate a unique username (e.g., walkin_customer_123456)
			$base_username = 'walkin_customer';
			$username = $base_username;
			$counter = 1;
			while ( username_exists( $username ) ) {
				$username = $base_username . '_' . $counter;
				$counter++;
			}

			// Email is intentionally empty – WordPress allows it
			$email = '';

			// Generate a random password (user won't log in with it)
			$password = wp_generate_password( 12, false );

			// Prepare user data
			$userdata = array(
				'user_login' => $username,
				'user_email' => $email,
				'user_pass'  => $password,
				'first_name' => $first_name,
				'last_name'  => $last_name,
				'role'       => $user_role,
			);

			// Insert the user
			$user_id = wp_insert_user( $userdata );

			if ( is_wp_error( $user_id ) ) {
				error_log( 'Failed to create walk-in customer: ' . $user_id->get_error_message() );
				return;
			}

			// Set billing and shipping meta fields (first/last name only)
			// No phone, no address, no email meta – exactly as requested.
			update_user_meta( $user_id, 'billing_first_name', $first_name );
			update_user_meta( $user_id, 'billing_last_name', $last_name );
			update_user_meta( $user_id, 'shipping_first_name', $first_name );
			update_user_meta( $user_id, 'shipping_last_name', $last_name );

			// Store the user ID in the option
			update_option( 'first_time_user_configured', 'yes' );
			update_option( 'wcrb_default_customer', $user_id );

			if ( ! get_option( 'wcrb_setup_completed' ) ) {
				set_transient( 'wcrb_activation_redirect', true, 60 );
			}
		}
	}

	//'rep_devices', 'rep_device'
	//'rep_services', 'rep_service'
	//'rep_products', 'rep_product'
	if(!function_exists("wc_capability_store_manager")):
		function wc_capability_store_manager() {
	
			// Add the roles you'd like to administer the custom post types.
			// Editors are deliberately excluded: RepairBuddy admin screens are
			// limited to Administrators, Store Managers and Technicians.
			$roles = array('store_manager', 'administrator', 'technician', 'customer');
			
			// Loop through each role and assign capabilities
			foreach($roles as $the_role) { 
	
				$role = get_role($the_role);

				if ( null === $role ) {
					continue;
				}

				$role->add_cap( 'read' );

				if($the_role == "store_manager") {
					//Repair Jobs
					$role->add_cap("show_service_menu");
					$rep_jobs_cap = wc_store_manager_capabilities("rep_job", "rep_jobs");
					
					foreach($rep_jobs_cap as $capability_type) {
						$role->add_cap( $capability_type );	
					}

					//Devices
					$rep_devices_cap = wc_store_manager_capabilities("rep_device", "rep_devices");
					
					foreach($rep_devices_cap as $capability_type) {
						$role->add_cap( $capability_type );	
					}

					//Services
					$rep_services_cap = wc_store_manager_capabilities("repair_service", "repair_services");

					foreach($rep_services_cap as $capability_type) {
						$role->add_cap( $capability_type );	
					}

					//Parts
					$rep_parts_cap = wc_store_manager_capabilities("rep_product", "rep_products");

					foreach($rep_parts_cap as $capability_type) {
						$role->add_cap( $capability_type );	
					}
					$role->add_cap('manage_rep_products');
					$role->add_cap('edit_rep_products');
				}

				if($the_role == "technician") {
					$role->add_cap("show_service_menu");
					//Repair Jobs
					$rep_jobs_cap = wc_technician_capabilities("rep_job", "rep_jobs");
					
					foreach($rep_jobs_cap as $capability_type) {
						$role->add_cap( $capability_type );	
					}

					//Devices
					$rep_devices_cap = wc_technician_capabilities("rep_device", "rep_devices");
					
					foreach($rep_devices_cap as $capability_type) {
						$role->add_cap( $capability_type );	
					}

					//Services
					$rep_services_cap = wc_technician_capabilities("repair_service", "repair_services");

					foreach($rep_services_cap as $capability_type) {
						$role->add_cap( $capability_type );	
					}

					//Parts
					$rep_parts_cap = wc_technician_capabilities("rep_product", "rep_products");

					foreach($rep_parts_cap as $capability_type) {
						$role->add_cap( $capability_type );	
					}
					//$role->add_cap('manage_rep_products');
					$role->add_cap('edit_rep_products');
				}

				if($the_role == "customer") {
					//Repair Jobs
					$rep_jobs_cap = wc_customer_capabilities("rep_job", "rep_jobs");
					
					foreach($rep_jobs_cap as $capability_type) {
						$role->add_cap( $capability_type );	
					}

					//Devices
					$rep_devices_cap = wc_customer_capabilities("rep_device", "rep_devices");
					
					foreach($rep_devices_cap as $capability_type) {
						$role->add_cap( $capability_type );	
					}

					//Services
					$rep_services_cap = wc_customer_capabilities("repair_service", "repair_services");

					foreach($rep_services_cap as $capability_type) {
						$role->add_cap( $capability_type );	
					}

					//Parts
					$rep_parts_cap = wc_customer_capabilities("rep_product", "rep_products");

					foreach($rep_parts_cap as $capability_type) {
						$role->add_cap( $capability_type );	
					}
				}

				if($the_role == "administrator"):
					$role->add_cap("show_service_menu");
					//Repair Jobs
					$rep_jobs_cap = wc_admin_capabilities("rep_job", "rep_jobs");
					
					foreach($rep_jobs_cap as $capability_type) {
						$role->add_cap( $capability_type );	
					}

					//Devices
					$rep_devices_cap = wc_admin_capabilities("rep_device", "rep_devices");
					
					foreach($rep_devices_cap as $capability_type) {
						$role->add_cap( $capability_type );	
					}

					//Services
					$rep_services_cap = wc_admin_capabilities("repair_service", "repair_services");

					foreach($rep_services_cap as $capability_type) {
						$role->add_cap( $capability_type );	
					}

					//Parts
					$rep_parts_cap = wc_admin_capabilities("rep_product", "rep_products");

					foreach($rep_parts_cap as $capability_type) {
						$role->add_cap( $capability_type );	
					}
					$role->add_cap('manage_rep_products');
					$role->add_cap('edit_rep_products');
				endif;
			}
		}
	endif;	

	if(!function_exists("wc_admin_capabilities")): 
		function wc_admin_capabilities($singular = 'post', $plural = 'posts') {
			return [
				'edit_post'      		=> "edit_$singular",
				'read_post'      		=> "read_$singular",
				'delete_post'        	=> "delete_$singular",
				'edit_posts'         	=> "edit_$plural",
				'edit_others_posts'  	=> "edit_others_$plural",
				'publish_posts'      	=> "publish_$plural",
				'read_private_posts'     => "read_private_$plural",
				'delete_posts'           => "delete_$plural",
				'delete_private_posts'   => "delete_private_$plural",
				'delete_published_posts' => "delete_published_$plural",
				'delete_others_posts'    => "delete_others_$plural",
				'edit_private_posts'     => "edit_private_$plural",
				'edit_published_posts'   => "edit_published_$plural",
				'create_posts'           => "edit_$plural",
			];
		}
	endif;	

	if(!function_exists("wc_technician_capabilities")):
		function wc_technician_capabilities($singular = 'post', $plural = 'posts') {
			return [
				'edit_post'      		=> "edit_$singular",
				'read_post'      		=> "read_$singular",
				'edit_posts'         	=> "edit_$plural",
				'edit_others_posts'  	=> "edit_others_$plural",
				'publish_posts'      	=> "publish_$plural",
				'read_private_posts'     => "read_private_$plural",
				'edit_private_posts'     => "edit_private_$plural",
				'edit_published_posts'   => "edit_published_$plural",
				'create_posts'           => "edit_$plural",
			];
		}
	endif;

	if(!function_exists("wc_store_manager_capabilities")):
		function wc_store_manager_capabilities($singular = 'post', $plural = 'posts') {
			return [
				'edit_post'      		=> "edit_$singular",
				'read_post'      		=> "read_$singular",
				'edit_posts'         	=> "edit_$plural",
				'edit_others_posts'  	=> "edit_others_$plural",
				'publish_posts'      	=> "publish_$plural",
				'read_private_posts'     => "read_private_$plural",
				'edit_private_posts'     => "edit_private_$plural",
				'edit_published_posts'   => "edit_published_$plural",
				'create_posts'           => "edit_$plural",
				// Store Managers are the only staff role (besides Administrators)
				// allowed to delete. Technicians never receive these.
				'delete_post'            => "delete_$singular",
				'delete_posts'           => "delete_$plural",
				'delete_published_posts' => "delete_published_$plural",
				'delete_private_posts'   => "delete_private_$plural",
				'delete_others_posts'    => "delete_others_$plural",
			];
		}
	endif;

	if ( ! function_exists( 'wc_customer_capabilities' ) ) :
		function wc_customer_capabilities( $singular = 'post', $plural = 'posts' ) {
			return [
				'read_post' => "read_$singular"
			];
		}
	endif;