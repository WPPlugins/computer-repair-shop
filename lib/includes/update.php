<?php
if ( ! defined( 'ABSPATH' ) ) { 
	exit;
}

$current_plugin_version = get_option( 'wc_cr_shop_version' );

if ( ! function_exists( 'wcrb_check_myaccount_page' ) ) :
	function wcrb_check_myaccount_page() {
		$page_id = get_option('wc_rb_my_account_page_id');
		
		// If page ID exists, check if page still exists
		if ($page_id) {
			$page = get_post($page_id);
			
			// If page doesn't exist or is in trash, reset the option
			if (!$page || $page->post_status === 'trash') {
				delete_option('wc_rb_my_account_page_id');
				delete_option('wc_rb_customer_login_page');
				$page_id = false;
			}
		}
		
		// Create page if it doesn't exist
		if (empty($page_id)) {
			$page_args = array(
				'post_title'    => esc_html__('My Account', 'computer-repair-shop'),
				'post_content'  => '[wc_cr_my_account]',
				'post_status'   => 'publish',
				'post_author'   => get_current_user_id(),
				'post_type'     => 'page',
			);
			
			// Insert the page
			$new_page_id = wp_insert_post($page_args);
			
			if (!is_wp_error($new_page_id) && $new_page_id) {
				// Set the correct template
				update_post_meta($new_page_id, '_wp_page_template', 'myaccount_dashboard.php');
				
				// Save options
				update_option('wc_rb_my_account_page_id', $new_page_id);
				update_option('wc_rb_customer_login_page', $new_page_id);
			}
		} else {
			// Page exists, ensure it has the correct template and shortcode
			$page = get_post($page_id);
			
			// Check if page has the shortcode
			if (!has_shortcode($page->post_content, 'wc_cr_my_account')) {
				wp_update_post(array(
					'ID' => $page_id,
					'post_content' => '[wc_cr_my_account]'
				));
			}
			
			// Check if page has correct template
			$current_template = get_post_meta($page_id, '_wp_page_template', true);
			if ($current_template !== 'myaccount_dashboard.php') {
				update_post_meta($page_id, '_wp_page_template', 'myaccount_dashboard.php');
			}
		}
		
		return $page_id ?: $new_page_id ?? false;
	}
endif;

if ( ! function_exists( 'wcrb_update_customers_meta' ) ) :
	function wcrb_update_customers_meta() {
		$customersUpdated 	= get_option( 'customersUpdated' );

		if ( $customersUpdated != 'YES' ) {
			//Let's update customers data.
			$role_query = new WP_User_Query( array( 'role__in' => array( 'customer', 'technician', 'store_manager' ) ) );

			foreach ( $role_query->get_results() as $userdata ) {
				$phone_number 	= get_user_meta( $userdata->ID, "customer_phone", true );
				update_user_meta( $userdata->ID, 'billing_phone', $phone_number );

				$company 		= get_user_meta( $userdata->ID, "company", true );
				update_user_meta( $userdata->ID, 'billing_company', $company );

				$address 		= get_user_meta( $userdata->ID, "customer_address", true );
				update_user_meta( $userdata->ID, 'billing_address_1', $address );

				$city 			= get_user_meta( $userdata->ID, "customer_city", true );
				update_user_meta( $userdata->ID, 'billing_city', $city );

				$zip_code 		= get_user_meta( $userdata->ID, "zip_code", true );
				update_user_meta( $userdata->ID, 'billing_postcode', $zip_code );

				$state_province = get_user_meta( $userdata->ID, "state_province", true );
				update_user_meta( $userdata->ID, 'billing_state', $state_province );

				$country 		= get_user_meta( $userdata->ID, "country", true );
				update_user_meta( $userdata->ID, 'billing_country', $country );
			}//EndForeach.
			update_option( 'customersUpdated', 'YES' );
		}
	}
endif;

if ( ! function_exists( 'wcrb_update_shipping_address_customers' ) ) :
	function wcrb_update_shipping_address_customers() {
		$shippingUpdated 	= get_option( 'shippingupdated' );
		$customersUpdated 	= get_option( 'customersUpdated' );

		if ( $customersUpdated == 'YES' && $shippingUpdated != 'YES' ) {
			//Let's update customers data.
			$role_query = new WP_User_Query( array( 'role__in' => array( 'customer', 'technician', 'store_manager' ) ) );

			foreach ( $role_query->get_results() as $userdata ) {
				$first_name   = get_user_meta( $userdata->ID, 'billing_first_name', true );
				$last_name    = get_user_meta( $userdata->ID, 'billing_last_name', true );
				$user_company = get_user_meta( $userdata->ID, 'billing_company', true );
				$user_address = get_user_meta( $userdata->ID, 'billing_address_1', true );
				$user_city    = get_user_meta( $userdata->ID, 'billing_city', true );
				$postal_code  = get_user_meta( $userdata->ID, 'billing_postcode', true );
				$phone_number = get_user_meta( $userdata->ID, 'billing_phone', true );
				$billing_tax  = get_user_meta( $userdata->ID, 'billing_tax', true );
				$userState    = get_user_meta( $userdata->ID, 'billing_state', true );
				$userCountry  = get_user_meta( $userdata->ID, 'billing_country', true );

				update_user_meta( $userdata->ID, 'billing_email', $userdata->email );

				update_user_meta( $userdata->ID, 'shipping_first_name', $first_name );
				update_user_meta( $userdata->ID, 'shipping_last_name', $last_name );
				update_user_meta( $userdata->ID, 'shipping_company', $user_company );
				update_user_meta( $userdata->ID, 'shipping_tax', $billing_tax );
				update_user_meta( $userdata->ID, 'shipping_address_1', $user_address );
				update_user_meta( $userdata->ID, 'shipping_city', $user_city );
				update_user_meta( $userdata->ID, 'shipping_postcode', $postal_code );
				update_user_meta( $userdata->ID, 'shipping_state', $userState );
				update_user_meta( $userdata->ID, 'shipping_country', $userCountry );
				update_user_meta( $userdata->ID, 'shipping_phone', $phone_number );


			}//EndForeach.
			update_option( 'shippingupdated', 'YES' ); 
		}
	}
endif;

if ( ! function_exists( 'wcrb_migrate_existing_jobs_to_table' ) ) :
	function wcrb_migrate_existing_jobs_to_table() {
		$jobs_migrated = get_option( 'wcrb_jobs_migration_completed' );

		if ( $jobs_migrated != 'YES' ) {
			// Let's migrate existing jobs to the new table
			global $wpdb;
			$jobs_manager = WCRB_JOBS_MANAGER::getInstance();
			
			// Get all rep_jobs posts in any status
			$args = [
				'post_type' => 'rep_jobs',
				'post_status' => ['publish', 'pending', 'draft', 'private', 'trash', 'inherit', 'auto-draft'],
				'posts_per_page' => -1,
				'fields' => 'ids',
				'orderby' => 'ID',
				'order' => 'ASC' // Oldest posts first
			];
			
			$job_posts = get_posts($args);
			$migrated_count = 0;
			
			foreach ( $job_posts as $post_id ) {
				// Check if post meta already exists with _wcrb_job_id
				$existing_job_meta = get_post_meta( $post_id, '_wcrb_job_id', true );
				
				if ( ! empty( $existing_job_meta ) ) {
					continue; // Skip if meta already exists
				}
				
				// Check if job already exists in custom table
				$existing_table_job = $jobs_manager->get_job_by_post_id( $post_id );
				if ( $existing_table_job ) {
					// Update post meta with existing job_id
					update_post_meta( $post_id, '_wcrb_job_id', $existing_table_job->job_id );
					$migrated_count++;
					continue;
				}
				
				// Create new job entry
				$job_id = $jobs_manager->create_job( $post_id );
				
				if ( ! is_wp_error( $job_id ) ) {
					$migrated_count++;
				}
			}
			
			update_option( 'wcrb_jobs_migration_completed', 'YES' );
			update_option( 'wcrb_jobs_migration_count', $migrated_count );
		}
	}
endif;

if ( ! function_exists( "wc_computer_repair_shop_update" ) ) :
	function wc_computer_repair_shop_update() {
		//Installs default values on activation.
		global $wpdb;
		require_once( ABSPATH .'wp-admin/includes/upgrade.php' );

		$charset_collate = $wpdb->get_charset_collate();

		$computer_repair_items 			 = $wpdb->prefix.'wc_cr_order_items';
		$computer_repair_items_meta 	 = $wpdb->prefix.'wc_cr_order_itemmeta';
		$computer_repair_taxes 			 = $wpdb->prefix.'wc_cr_taxes';
		$computer_repair_job_status 	 = $wpdb->prefix.'wc_cr_job_status';
		$computer_repair_payment_status  = $wpdb->prefix.'wc_cr_payment_status';
		$computer_repair_history 		 = $wpdb->prefix.'wc_cr_job_history';
		$computer_repair_payments 		 = $wpdb->prefix.'wc_cr_payments';
		$computer_repair_maint_reminders = $wpdb->prefix.'wc_cr_maint_reminders';
		$computer_repair_reminder_logs   = $wpdb->prefix.'wc_cr_reminder_logs';
		$computer_repair_customer_devices = $wpdb->prefix.'wc_cr_customer_devices';
		$computer_repair_feedback_log 	  = $wpdb->prefix.'wc_cr_feedback_log';
		$computer_repair_time_logs 		  = $wpdb->prefix . 'wc_cr_time_logs';

		$expense_categories = $wpdb->prefix . 'wc_cr_expense_categories';
		$computer_repair_appointments = $wpdb->prefix . 'wc_cr_appointments';
		$computer_repair_calendar_sync = $wpdb->prefix . 'wc_cr_calendar_sync';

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
		$computer_repair_customer_notes = $wpdb->prefix . 'wc_cr_customer_notes';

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

		/*
			Expenses: per-expense tax rate + "tax already included" flag.
			Older installs only had tax_amount, derived from the category.
		*/
		$expenses_table = $wpdb->prefix . 'wc_cr_expenses';
		foreach ( array(
			'tax_rate'     => "decimal(5,2) NOT NULL DEFAULT 0.00 AFTER `tax_amount`",
			'tax_included' => "tinyint(1) NOT NULL DEFAULT 0 AFTER `tax_rate`",
		) as $column => $definition ) {
			$exists = $wpdb->get_results( $wpdb->prepare( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				"SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE `TABLE_NAME` = %s AND `COLUMN_NAME` = %s",
				$expenses_table,
				$column
			) );

			if ( empty( $exists ) ) {
				$wpdb->query( "ALTER TABLE `{$expenses_table}` ADD `{$column}` {$definition}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			}
		}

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
			`invoice_label` varchar(100) NOT NULL,
			`inventory_count` varchar(20) NOT NULL,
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
			Custom payment methods (on top of the built-in ones).
			Slugs are immutable so recorded payments keep resolving to the right label.
		*/
		$sql = 'CREATE TABLE IF NOT EXISTS ' . $wpdb->prefix . 'wc_cr_payment_methods' . '(
			`method_id` bigint(20) NOT NULL AUTO_INCREMENT,
			`method_name` varchar(250) NOT NULL,
			`method_slug` varchar(100) NOT NULL,
			`method_description` varchar(250) NOT NULL DEFAULT \'\',
			`method_type` varchar(20) NOT NULL DEFAULT \'onsite\',
			`method_status` varchar(20) NOT NULL DEFAULT \'active\',
			PRIMARY KEY (`method_id`),
			UNIQUE KEY `method_slug` (`method_slug`)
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

		$row = $wpdb->get_results( "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE `TABLE_NAME` = '" . $computer_repair_job_status . "' AND `COLUMN_NAME` = 'inventory_count'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared

		if(empty($row)){
			$wpdb->query("ALTER TABLE `".$computer_repair_job_status."` ADD `inventory_count` varchar(20) NOT NULL AFTER `status_description`"); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
		}

		$row = $wpdb->get_results( "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE `TABLE_NAME` = '" . $computer_repair_job_status . "' AND `COLUMN_NAME` = 'status_email_message'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared

		if(empty($row)){
			$wpdb->query("ALTER TABLE `".$computer_repair_job_status."` ADD `status_email_message` varchar(600) NOT NULL AFTER `status_description`"); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
		}

		$row = $wpdb->get_results( "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE `TABLE_NAME` = '" . $computer_repair_job_status . "' AND `COLUMN_NAME` = 'invoice_label'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared

		if ( empty( $row ) ){
			$wpdb->query("ALTER TABLE `".$computer_repair_job_status."` ADD `invoice_label` varchar(100) NOT NULL AFTER `status_email_message`"); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
		}

		$row = $wpdb->get_results( "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE `TABLE_NAME` = '" . $computer_repair_job_status . "' AND `COLUMN_NAME` = 'status_email_subject'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared

		if ( empty( $row ) ){
			$wpdb->query("ALTER TABLE `".$computer_repair_job_status."` ADD `status_email_subject` varchar(255) NOT NULL AFTER `inventory_count`"); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
		}

		$row = $wpdb->get_results( "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE `TABLE_NAME` = '" . $computer_repair_job_status . "' AND `COLUMN_NAME` = 'status_email_footer'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared

		if ( empty( $row ) ){
			$wpdb->query("ALTER TABLE `".$computer_repair_job_status."` ADD `status_email_footer` longtext NOT NULL AFTER `status_email_subject`"); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
		}

		$row = $wpdb->get_results( "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE `TABLE_NAME` = '" . $computer_repair_job_status . "' AND `COLUMN_NAME` = 'status_sms_message'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared

		if ( empty( $row ) ){
			$wpdb->query("ALTER TABLE `".$computer_repair_job_status."` ADD `status_sms_message` longtext NOT NULL AFTER `status_email_footer`"); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
		}

		$row = $wpdb->get_results( "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE `TABLE_NAME` = '" . $computer_repair_job_status . "' AND `COLUMN_NAME` = 'signature_request_status'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared

		if ( empty( $row ) ){
			$wpdb->query("ALTER TABLE `".$computer_repair_job_status."` ADD `signature_request_status` varchar(20) NOT NULL AFTER `status_sms_message`"); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
		}

		$row = $wpdb->get_results( "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE `TABLE_NAME` = '" . $computer_repair_job_status . "' AND `COLUMN_NAME` = 'signature_request_title'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared

		if ( empty( $row ) ){
			$wpdb->query("ALTER TABLE `".$computer_repair_job_status."` ADD `signature_request_title` varchar(250) NOT NULL AFTER `signature_request_status`"); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
		}

		$row = $wpdb->get_results( "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE `TABLE_NAME` = '" . $computer_repair_job_status . "' AND `COLUMN_NAME` = 'status_notification'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared

		if ( empty( $row ) ){
			$wpdb->query("ALTER TABLE `".$computer_repair_job_status."` ADD `status_notification` varchar(40) NOT NULL AFTER `signature_request_title`"); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
		}

		//Job status table > Repair Flow stage
		$row = $wpdb->get_results( "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE `TABLE_NAME` = '" . $computer_repair_job_status . "' AND `COLUMN_NAME` = 'stage'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared

		if ( empty( $row ) ){
			$wpdb->query("ALTER TABLE `".$computer_repair_job_status."` ADD `stage` varchar(50) NOT NULL DEFAULT 'inprocess' AFTER `status_status`"); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
		}

		/*
		 * File the built-in statuses under their default Repair Flow stages.
		 *
		 * This must NOT be tied to the ALTER above: `dbDelta()` a few lines up already
		 * adds any missing column, so by the time we get here `stage` exists and the
		 * "did we just add it?" test is false on every existing install — which is how
		 * every status ended up on the column default ('inprocess') on live sites.
		 * wcrb_backfill_repair_flow_stages() is one-time-per-version and only touches
		 * rows still sitting on that default.
		 */
		wcrb_backfill_repair_flow_stages();

		//Payment table > Transaction ID
		$row = $wpdb->get_results( "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE `TABLE_NAME` = '" . $computer_repair_payments . "' AND `COLUMN_NAME` = 'transaction_id'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared

		if ( empty( $row ) ){
			$wpdb->query("ALTER TABLE `" . $computer_repair_payments . "` ADD `transaction_id` varchar(200) NULL AFTER `identifier`"); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
		}

		//Payment table > Currency
		$row = $wpdb->get_results( "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE `TABLE_NAME` = '" . $computer_repair_payments . "' AND `COLUMN_NAME` = 'currency'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared

		if ( empty( $row ) ){
			$wpdb->query("ALTER TABLE `" . $computer_repair_payments . "` ADD `currency` varchar(30) NULL AFTER `discount`"); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
		}

		/*
		 * Appointments: the note typed in the "Change status" dialog.
		 *
		 * One value per appointment (replaced on every status update, never
		 * appended) and only shown while the status is "rescheduled".
		 */
		$computer_repair_appointments = $wpdb->prefix . 'wc_cr_appointments'; // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$row = $wpdb->get_results( "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE `TABLE_NAME` = '" . $computer_repair_appointments . "' AND `COLUMN_NAME` = 'status_note'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared

		if ( empty( $row ) ){
			$wpdb->query("ALTER TABLE `" . $computer_repair_appointments . "` ADD `status_note` TEXT NULL AFTER `notes`"); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
		}

		$payment_methods = get_option( 'wc_rb_payment_methods_active' );
		if ( empty ( $payment_methods ) ) {
			$default_methods = array( 'cash', 'bank-transfer', 'check', 'card-swipe', 'mobile-payment' );
			update_option( 'wc_rb_payment_methods_active', serialize( $default_methods ) );
		}

		//Declared in active.php
		wc_computer_repair_shop_default_status_data();
		wc_computer_repair_shop_default_payment_data();
		wcrb_update_customers_meta();

		/*
		 * Multilingual installs (WPML/Polylang) stored a language-prefixed domain
		 * ("https://example.com/de/") because the license code used the filtered
		 * home_url(). Their cached license is therefore "invalid" with a bogus
		 * registered_domain, and the 2-day check throttle would keep it that way.
		 * Drop the throttle once so the next load re-registers/validates against
		 * the language-independent URL (wcrb_license_site_url()).
		 */
		wcrb_reset_license_throttle_for_multilingual();

		wc_rs_verify_purchase( '', '' );
		wcrb_update_shipping_address_customers();
		wcrb_migrate_existing_jobs_to_table();
		wcrb_check_myaccount_page(); // Now this will work!
		repairbuddy_create_expense_tables();
		reset_all_users_metaboxes_for_post_types();
		wcrb_activation_create_walkin_customer();

		update_option( "wc_cr_shop_version", WC_CR_SHOP_VERSION );
	}//end of function wc_restaurant_install()
endif;

if ( ! function_exists( 'wcrb_reset_license_throttle_for_multilingual' ) ) :
	/**
	 * One-off repair for licenses poisoned by language-prefixed home_url().
	 *
	 * Before wcrb_license_site_url(), the license request sent whatever home_url()
	 * returned, so multilingual sites registered "https://site.com/de/" and had the
	 * answer cached as invalid. Clear the check throttle (and the cached state) so
	 * the very next page load re-validates against the canonical URL. Only touches
	 * installs whose stored registered_domain gained a path segment that is not part
	 * of the real site URL - a genuine subfolder/multisite domain is left alone.
	 */
	function wcrb_reset_license_throttle_for_multilingual() {
		$purchase_arr = get_option( 'wc_cr_license_details' );

		if ( ! is_array( $purchase_arr ) || empty( $purchase_arr['registered_domain'] ) ) {
			return;
		}

		/*
		 * Compare against the site URL WordPress itself writes into the option, NOT
		 * against wcrb_license_site_url(). That function follows the request scheme
		 * (is_ssl()), so on a mixed http/https setup - or behind a proxy - it could
		 * differ from the stored value for reasons unrelated to languages, and
		 * flushing the throttle there would cause a needless license-server call.
		 * A WPML prefix, by contrast, is never present in the raw option.
		 */
		$site_url   = get_option( 'siteurl' );
		$registered = wcrb_license_normalize_site_url( $purchase_arr['registered_domain'] );
		$canonical  = wcrb_license_normalize_site_url( $site_url );

		// Nothing stored, or it already matches the real install URL.
		if ( empty( $registered ) || empty( $canonical ) || $registered === $canonical ) {
			return;
		}

		// A language-prefixed value is the canonical URL plus exactly one extra
		// segment, e.g. "example.com/de" or "example.com/shop/de". A different
		// domain (site moved) or a nested path (real subfolder/multisite subsite)
		// is left alone - those are handled by the existing mismatch logic.
		$is_language_prefixed = ( 0 === strpos( $registered, $canonical . '/' ) );

		if ( ! $is_language_prefixed ) {
			return;
		}

		delete_option( '_last_license_checked' );
		delete_option( '_last_license_force_checked' );
	}
endif;

if ( ! function_exists( 'reset_all_users_metaboxes_for_post_types' ) ) :
	function reset_all_users_metaboxes_for_post_types() {
		$_reset_needed = 4.1122;

		$metabox_reset_version = get_option( 'metabox_reset_version' );

		if ( $metabox_reset_version == '4.1122' ) {
			return;
		}

		global $wpdb;
		$post_types = array( 'rep_jobs', 'rep_estimates' );
		
		foreach ( $post_types as $post_type ) {
			$meta_keys = array(
				'meta-box-order_' . $post_type,
				'closedpostboxes_' . $post_type,
				'metaboxhidden_' . $post_type
			);
			
			foreach ( $meta_keys as $meta_key ) {
				$wpdb->delete(
					$wpdb->usermeta,
					array( 'meta_key' => $meta_key ),
					array( '%s' )
				);
			}
		}
		update_option( 'metabox_reset_version', '4.1122' );
	}
endif;

/*
	check Update status and run functions
*/
if ( ! empty( $current_plugin_version ) && $current_plugin_version != WC_CR_SHOP_VERSION ) {
	add_action( 'wp_loaded', 'wc_computer_repair_shop_update' );
}

/**
 * Apply the 4.1236 device/service capability change to existing installs.
 *
 * `wc_capability_store_manager()` only runs on activation, so editing it does
 * nothing for a site that is merely updated. This runs once and does two things:
 *
 * 1. Grants Store Managers the device/service delete caps, so the Devices &
 *    Services delete button keeps working for them (they had no delete caps).
 * 2. Removes the RepairBuddy caps the Editor role was previously given admin
 *    parity with. Only caps this plugin granted are removed; Editor's normal
 *    WordPress/WooCommerce rights are untouched.
 *
 * @since 4.1236
 */
if ( ! function_exists( 'wcrb_migrate_device_service_caps' ) ) :
	function wcrb_migrate_device_service_caps() {
		$migrated = get_option( 'wcrb_device_service_caps_version' );

		if ( '4.1236' === $migrated ) {
			return;
		}

		// 1. Store Manager: add the delete caps.
		$store_manager = get_role( 'store_manager' );

		if ( $store_manager && function_exists( 'wc_store_manager_capabilities' ) ) {
			foreach ( array( 'rep_device' => 'rep_devices', ) as $singular => $plural ) {
				$caps = wc_store_manager_capabilities( $singular, $plural );

				foreach ( $caps as $cap ) {
					if ( 0 === strpos( $cap, 'delete_' ) ) {
						$store_manager->add_cap( $cap );
					}
				}
			}
		}

		// 2. Editor: drop the RepairBuddy caps previously granted via
		// activate.php (which gave Editor the same caps as Administrator).
		$editor = get_role( 'editor' );

		if ( $editor ) {
			$plugin_caps = array(
				'edit_rep_job', 'read_rep_job', 'delete_rep_job',
				'edit_rep_jobs', 'edit_others_rep_jobs', 'publish_rep_jobs',
				'read_private_rep_jobs', 'delete_rep_jobs', 'delete_private_rep_jobs',
				'delete_published_rep_jobs', 'delete_others_rep_jobs',
				'edit_private_rep_jobs', 'edit_published_rep_jobs',

				'edit_rep_device', 'read_rep_device', 'delete_rep_device',
				'edit_rep_devices', 'edit_others_rep_devices', 'publish_rep_devices',
				'read_private_rep_devices', 'delete_rep_devices', 'delete_private_rep_devices',
				'delete_published_rep_devices', 'delete_others_rep_devices',
				'edit_private_rep_devices', 'edit_published_rep_devices',

				'edit_repair_service', 'read_repair_service', 'delete_repair_service',
				'edit_repair_services', 'edit_others_repair_services', 'publish_repair_services',
				'read_private_repair_services', 'delete_repair_services',
				'delete_private_repair_services', 'delete_published_repair_services',
				'delete_others_repair_services', 'edit_private_repair_services',
				'edit_published_repair_services',

				'edit_rep_product', 'read_rep_product', 'delete_rep_product',
				'edit_rep_products', 'edit_others_rep_products', 'publish_rep_products',
				'read_private_rep_products', 'delete_rep_products',
				'delete_private_rep_products', 'delete_published_rep_products',
				'delete_others_rep_products', 'edit_private_rep_products',
				'edit_published_rep_products',

				'delete_rep_service', 'edit_rep_service', 'edit_rep_services',
				'publish_rep_services', 'edit_others_rep_services',
				'delete_rep_services', 'edit_published_rep_services',

				'manage_rep_products', 'edit_rep_products', 'show_service_menu',
			);

			foreach ( array_unique( $plugin_caps ) as $cap ) {
				$editor->remove_cap( $cap );
			}
		}

		update_option( 'wcrb_device_service_caps_version', '4.1236' );
	}
endif;

// Also run on activation, so a fresh install matches an updated one.
add_action( 'init', 'wcrb_migrate_device_service_caps' );

/**
 * File the built-in job statuses under their Repair Flow stage.
 *
 * Runs once per plugin version from `init`, so it also covers the paths that never
 * reach the version-change migration above: a fresh activation (which sets
 * `wc_cr_shop_version` itself) on a site whose `wc_cr_job_status` table already had
 * rows, or an update where the `stage` column was added by dbDelta() rather than by
 * the migration's own ALTER.
 *
 * Only rows still on the column default ('inprocess') whose slug has a *different*
 * correct stage are touched, so a deliberate choice made in the admin is never
 * overwritten.
 *
 * @since 4.1231
 */
if ( ! function_exists( 'wcrb_backfill_repair_flow_stages' ) ) :
	function wcrb_backfill_repair_flow_stages() {
		if ( get_option( 'wcrb_repair_flow_stage_backfill' ) === WC_CR_SHOP_VERSION ) {
			return;
		}

		global $wpdb;

		$table = $wpdb->prefix . 'wc_cr_job_status';

		// Not installed yet — leave the flag unset so the next request tries again.
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) {
			return;
		}

		$has_column = $wpdb->get_results( "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE `TABLE_NAME` = '" . $table . "' AND `COLUMN_NAME` = 'stage'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared

		if ( empty( $has_column ) ) {
			$wpdb->query( "ALTER TABLE `".$table."` ADD `stage` varchar(50) NOT NULL DEFAULT 'inprocess' AFTER `status_status`" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
		}

		$stage_query = "UPDATE `" . $table . "` SET `stage` = CASE
				WHEN `status_slug` IN ( 'new', 'neworder', 'quote' ) THEN 'todo'
				WHEN `status_slug` = 'ready_complete' THEN 'review'
				WHEN `status_slug` IN ( 'delivered', 'shiped', 'shipped' ) THEN 'done'
				WHEN `status_slug` = 'cancelled' THEN 'cancelled'
				ELSE 'inprocess' END
			WHERE `stage` = 'inprocess'
			AND `status_slug` IN ( 'new', 'neworder', 'quote', 'ready_complete', 'delivered', 'shiped', 'shipped', 'cancelled' )";
		$wpdb->query( $stage_query ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared

		update_option( 'wcrb_repair_flow_stage_backfill', WC_CR_SHOP_VERSION );
	}
	add_action( 'init', 'wcrb_backfill_repair_flow_stages', 20 );
endif;

/**
 * Fill in the extra fields on customers' saved devices.
 *
 * Older bookings stored a device's extra fields only on the job, never on the
 * customer's device record, so "Select customer model" could not pre-fill them.
 * This walks each customer's jobs and copies the extras onto the device record,
 * taking the **most recent** job that has them for that device + serial.
 *
 * Only customer-device rows are written. Saved jobs are never modified.
 *
 * @since 4.1238
 */
if ( ! function_exists( 'wcrb_backfill_customer_device_extras' ) ) :
	function wcrb_backfill_customer_device_extras() {
		if ( get_option( 'wcrb_customer_device_extras_backfill' ) === WC_CR_SHOP_VERSION ) {
			return;
		}

		global $wpdb;

		$table = $wpdb->prefix . 'wc_cr_customer_devices';

		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) {
			return;
		}

		// The column is added by the updater; do nothing until it exists.
		$has_column = $wpdb->get_results( "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE `TABLE_NAME` = '" . $table . "' AND `COLUMN_NAME` = 'device_extra'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared

		if ( empty( $has_column ) ) {
			return;
		}

		$batch = 200;

		/*
		 * Rows still missing extras. `device_extra` is written as a JSON object, so
		 * a row that was already examined and has nothing to copy is marked with
		 * '{}' below — otherwise the same rows would be re-selected every run and
		 * the backlog would never be considered finished.
		 */
		$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT `device_id`, `device_post_id`, `serial_nuumber`, `customer_id`
				FROM `{$table}`
				WHERE `device_extra` IS NULL
					AND `device_post_id` > 0
				ORDER BY `device_id` ASC
				LIMIT %d",
				$batch
			)
		);

		foreach ( (array) $rows as $row ) {
			$found = wcrb_find_device_details_for_customer( (int) $row->customer_id, (int) $row->device_post_id, (string) $row->serial_nuumber );
			$extras = $found['extras'];

			/*
			 * Always write a value: the extras when we found any, otherwise '{}' to
			 * record that this row has been checked. Saved jobs are untouched.
			 */
			$update = array( 'device_extra' => empty( $extras ) ? '{}' : wp_json_encode( $extras ) );

			// Fill the note from the same job, when the row has none yet.
			if ( ( ! isset( $row->device_note ) || '' === trim( (string) $row->device_note ) ) && '' !== $found['note'] ) {
				$update['device_note'] = $found['note'];
			}

			$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$table,
				$update,
				array( 'device_id' => (int) $row->device_id )
			);
		}

		// Fewer than a full batch means the backlog is done.
		if ( count( (array) $rows ) < $batch ) {
			update_option( 'wcrb_customer_device_extras_backfill', WC_CR_SHOP_VERSION );
		}
	}

	add_action( 'init', 'wcrb_backfill_customer_device_extras', 20 );
endif;

if ( ! function_exists( 'wcrb_find_device_details_for_customer' ) ) :
	/**
	 * The note and extra fields for one customer's device, from their most recent job.
	 *
	 * Matches on device post ID + serial so two of the same model stay distinct.
	 * Jobs are read only; nothing is written back to them.
	 *
	 * @param int    $customer_id    Customer user ID.
	 * @param int    $device_post_id Device post ID.
	 * @param string $serial         Serial number.
	 * @return array{note:string,extras:array}
	 */
	function wcrb_find_device_details_for_customer( $customer_id, $device_post_id, $serial ) {
		$empty = array(
			'note'   => '',
			'extras' => array(),
		);

		if ( ! $customer_id || ! $device_post_id ) {
			return $empty;
		}

		// Most recent first: the newest job wins.
		$job_ids = get_posts(
			array(
				'post_type'      => 'rep_jobs',
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'posts_per_page' => 50,
				'fields'         => 'ids',
				'orderby'        => 'date',
				'order'          => 'DESC',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'   => '_customer',
						'value' => (int) $customer_id,
					),
				),
			)
		);

		foreach ( (array) $job_ids as $job_id ) {
			$devices = get_post_meta( (int) $job_id, '_wc_device_data', true );

			if ( ! is_array( $devices ) ) {
				continue;
			}

			foreach ( $devices as $device ) {
				if ( ! is_array( $device ) ) {
					continue;
				}

				$device_pid    = isset( $device['device_post_id'] ) ? (int) $device['device_post_id'] : 0;
				$device_serial = isset( $device['device_id'] ) ? trim( (string) $device['device_id'] ) : '';

				if ( $device_pid !== (int) $device_post_id || $device_serial !== trim( (string) $serial ) ) {
					continue;
				}

				// Everything except the core device keys is an "extra".
				$extras = array();
				$core   = array( 'device_post_id', 'device_id', 'device_login', 'device_note' );

				foreach ( $device as $key => $value ) {
					if ( in_array( $key, $core, true ) ) {
						continue;
					}

					$extras[ $key ] = is_scalar( $value ) ? (string) $value : '';
				}

				$note = isset( $device['device_note'] ) ? trim( (string) $device['device_note'] ) : '';

				// Keep looking if this job has neither a note nor any extras.
				if ( '' === $note && empty( array_filter( $extras, 'strlen' ) ) ) {
					continue;
				}

				return array(
					'note'   => $note,
					'extras' => array_filter( $extras, 'strlen' ),
				);
			}
		}

		return $empty;
	}
endif;

if ( ! function_exists( 'wcrb_find_device_extras_for_customer' ) ) :
	/**
	 * Back-compat wrapper: just the extra fields.
	 *
	 * @param int    $customer_id    Customer user ID.
	 * @param int    $device_post_id Device post ID.
	 * @param string $serial         Serial number.
	 * @return array
	 */
	function wcrb_find_device_extras_for_customer( $customer_id, $device_post_id, $serial ) {
		$details = wcrb_find_device_details_for_customer( $customer_id, $device_post_id, $serial );

		return $details['extras'];
	}
endif;
