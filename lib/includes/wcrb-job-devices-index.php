<?php
/**
 * Job devices index.
 *
 * `_wc_device_data` is a serialized array stored as post meta. Matching a device
 * inside it from a query is only possible through a substring LIKE — or, as the
 * public status lookup used to do, a regular expression built from visitor input.
 * A regex built from user input lets the visitor match against every value in the
 * blob, including the device passcode, so it must never be used.
 *
 * This file keeps a flat, indexed copy of each job's devices so lookups can be an
 * exact comparison. The post meta stays the source of truth and is never rewritten
 * from here; the table is a derived index, rebuilt whenever a job's devices change.
 *
 * @package computer-repair-shop
 * @since 4.1238
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'wcrb_job_devices_table' ) ) :
	/**
	 * Name of the job devices index table.
	 *
	 * @return string
	 */
	function wcrb_job_devices_table() {
		global $wpdb;

		return $wpdb->prefix . 'wc_cr_job_devices';
	}
endif;

if ( ! function_exists( 'wcrb_job_devices_table_exists' ) ) :
	/**
	 * Whether the index table is installed.
	 *
	 * Sites that have not run the updater yet must not fall over, so every read
	 * path checks this first.
	 *
	 * @return bool
	 */
	function wcrb_job_devices_table_exists() {
		global $wpdb;

		static $exists    = null;
		static $cache_key = '';

		$key = isset( $GLOBALS['wcrb_job_devices_exists_version'] ) ? (string) $GLOBALS['wcrb_job_devices_exists_version'] : '';

		if ( null !== $exists && $key === $cache_key ) {
			return $exists;
		}

		$table = wcrb_job_devices_table();

		$exists    = ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) === $table ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$cache_key = $key;

		return $exists;
	}
endif;

if ( ! function_exists( 'wcrb_job_devices_table_exists_reset' ) ) :
	/**
	 * Clear the cached "table exists" result after the table is created.
	 *
	 * @return void
	 */
	function wcrb_job_devices_table_exists_reset() {
		$GLOBALS['wcrb_job_devices_exists_version'] = uniqid( '', true );
	}
endif;

if ( ! function_exists( 'wcrb_ensure_job_devices_table' ) ) :
	/**
	 * Create the job devices index table if it is missing.
	 *
	 * `dbDelta()` only runs from the installer/updater. A site that updates from a
	 * build without this table but whose stored version already matches (for
	 * example an interrupted update) would otherwise never create it, so every
	 * read path depends on this being reachable.
	 *
	 * @return void
	 */
	function wcrb_ensure_job_devices_table() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table   = wcrb_job_devices_table();
		$charset = $wpdb->get_charset_collate();

		$sql = 'CREATE TABLE IF NOT EXISTS ' . $table . '(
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
		) ' . $charset . ';';

		dbDelta( $sql );

		wcrb_job_devices_table_exists_reset();

		/*
		 * `dbDelta()` is not reliable for adding columns to a table that already has
		 * rows on every host, so add any that are still missing explicitly. This is
		 * what makes a site updating from the previous build get the snapshot
		 * columns without a separate migration step.
		 */
		$existing = $wpdb->get_col( "SHOW COLUMNS FROM `{$table}`" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		if ( empty( $existing ) ) {
			return;
		}

		$wanted = array(
			'device_title' => "varchar(255) NOT NULL DEFAULT ''",
			'device_brand' => "varchar(255) NOT NULL DEFAULT ''",
			'device_type'  => "varchar(255) NOT NULL DEFAULT ''",
			'device_label' => "varchar(600) NOT NULL DEFAULT ''",
		);

		foreach ( $wanted as $column => $definition ) {
			if ( in_array( $column, (array) $existing, true ) ) {
				continue;
			}

			$wpdb->query( "ALTER TABLE `{$table}` ADD `{$column}` {$definition}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
	}
endif;

if ( ! function_exists( 'wcrb_job_devices_columns' ) ) :
	/**
	 * Every column the index table is expected to have.
	 *
	 * Used to detect a table created before a later column was introduced (for
	 * example a site that updated to the build without the snapshot columns), so
	 * the updater can add the missing ones instead of leaving inserts broken.
	 *
	 * @return string[]
	 */
	function wcrb_job_devices_columns() {
		return array( 'index_id', 'job_id', 'device_post_id', 'serial', 'note', 'position', 'device_title', 'device_brand', 'device_type', 'device_label' );
	}
endif;

if ( ! function_exists( 'wcrb_job_devices_table_is_current' ) ) :
	/**
	 * Whether the index table has every expected column.
	 *
	 * @return bool
	 */
	function wcrb_job_devices_table_is_current() {
		global $wpdb;

		if ( ! wcrb_job_devices_table_exists() ) {
			return false;
		}

		$table   = wcrb_job_devices_table();
		$columns = $wpdb->get_col( "SHOW COLUMNS FROM `{$table}`" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		if ( empty( $columns ) ) {
			return false;
		}

		return empty( array_diff( wcrb_job_devices_columns(), (array) $columns ) );
	}
endif;

if ( ! function_exists( 'wcrb_device_snapshot' ) ) :
	/**
	 * The device name/brand/type as they are *right now*, for snapshotting.
	 *
	 * Resolves through the same helpers the rest of the plugin uses, so the stored
	 * label is identical to what a live render would have shown at this moment.
	 * An empty result is normal when the device post has been deleted.
	 *
	 * @param int $device_post_id Device (or product) post ID.
	 * @return array{title:string,brand:string,type:string,label:string}
	 */
	function wcrb_device_snapshot( $device_post_id ) {
		$device_post_id = absint( $device_post_id );

		$snapshot = array(
			'title' => '',
			'brand' => '',
			'type'  => '',
			'label' => '',
		);

		if ( ! $device_post_id ) {
			return $snapshot;
		}

		$use_woo  = ( function_exists( 'wcrb_use_woo_as_devices' ) && 'YES' === wcrb_use_woo_as_devices() );
		$brand_tx = $use_woo ? 'product_cat' : 'device_brand';

		$snapshot['title'] = (string) get_the_title( $device_post_id );

		// Brand terms, joined the way return_device_label() joins them.
		$brand_names = array();
		$brand_terms = get_the_terms( $device_post_id, $brand_tx );

		if ( ! empty( $brand_terms ) && ! is_wp_error( $brand_terms ) ) {
			foreach ( $brand_terms as $term ) {
				$brand_names[] = $term->name;
			}
		}

		$snapshot['brand'] = implode( ' / ', $brand_names );

		$type_names = array();
		$type_terms = get_the_terms( $device_post_id, 'device_type' );

		if ( ! empty( $type_terms ) && ! is_wp_error( $type_terms ) ) {
			foreach ( $type_terms as $term ) {
				$type_names[] = $term->name;
			}
		}

		$snapshot['type'] = implode( ' / ', $type_names );

		// The exact string return_device_label() builds: "Brand " . title.
		$snapshot['label'] = ( '' !== $snapshot['brand'] ) ? $snapshot['brand'] . ' ' . $snapshot['title'] : $snapshot['title'];

		return $snapshot;
	}
endif;

if ( ! function_exists( 'wcrb_apply_device_snapshot' ) ) :
	/**
	 * Fill in a device's saved name/brand/type on a job's status view.
	 *
	 * Prefers the snapshot taken when the job was saved, falling back to the live
	 * device record. That means a job keeps reading correctly after the device is
	 * renamed or deleted, instead of showing a blank device cell.
	 *
	 * `$device_post_id` is by reference because the live lookup *repairs* it: older
	 * rows stored "Brand Title" or a composite `id_serial` value in this column,
	 * and the caller needs the real post ID to render the rest of the cell.
	 *
	 * @param array $row            Index row (object or array) with the snapshot columns.
	 * @param int   $device_post_id Device post ID from the row; replaced in place when resolvable.
	 * @return array{title:string,brand:string,type:string,label:string}
	 */
	function wcrb_apply_device_snapshot( $row, &$device_post_id ) {
		$row    = (array) $row;
		$stored = array(
			'title' => isset( $row['device_title'] ) ? (string) $row['device_title'] : '',
			'brand' => isset( $row['device_brand'] ) ? (string) $row['device_brand'] : '',
			'type'  => isset( $row['device_type'] ) ? (string) $row['device_type'] : '',
			'label' => isset( $row['device_label'] ) ? (string) $row['device_label'] : '',
		);

		/*
		 * Older rows put the rendered label in `device_post_id`, not an ID. Resolve it
		 * to the real post so the caller does not pass a name into get_the_terms().
		 */
		$candidate = is_numeric( $device_post_id ) ? absint( $device_post_id ) : 0;
		$known     = ( $candidate && get_post( $candidate ) );

		if ( $known ) {
			$device_post_id = $candidate;
		}

		// Already snapshotted and the device still exists: use the snapshot as-is.
		if ( '' !== $stored['label'] && $known ) {
			return $stored;
		}

		// Not snapshotted yet: read live, and fill any gaps from it.
		if ( $known ) {
			$live = wcrb_device_snapshot( $candidate );
		} elseif ( ! $candidate && '' !== $stored['label'] ) {
			// Deleted device with a saved label: the snapshot is all we have.
			return $stored;
		} else {
			$live = wcrb_device_snapshot( 0 );
		}

		foreach ( array( 'title', 'brand', 'type', 'label' ) as $key ) {
			if ( '' === $stored[ $key ] && isset( $live[ $key ] ) ) {
				$stored[ $key ] = (string) $live[ $key ];
			}
		}

		return $stored;
	}
endif;

if ( ! function_exists( 'wcrb_sync_job_devices' ) ) :
	/**
	 * Rebuild the index rows for one job from its `_wc_device_data` meta.
	 *
	 * Safe to call at any time: a job with no devices just ends up with no rows.
	 * The device passcode is deliberately NOT copied here — the table is read by
	 * public-facing code, and the passcode must not be reachable from a lookup.
	 *
	 * @param int $job_id Job / estimate post ID.
	 * @return void
	 */
	function wcrb_sync_job_devices( $job_id ) {
		global $wpdb;

		$job_id = absint( $job_id );

		if ( ! $job_id || ! wcrb_job_devices_table_exists() ) {
			return;
		}

		// Only real jobs are indexed: estimates are never reachable from the
		// public status lookup.
		if ( 'rep_jobs' !== get_post_type( $job_id ) ) {
			return;
		}

		$table = wcrb_job_devices_table();

		$devices = get_post_meta( $job_id, '_wc_device_data', true );
		$devices = is_array( $devices ) ? $devices : array();

		$rows = array();

		foreach ( $devices as $position => $device ) {
			if ( ! is_array( $device ) ) {
				continue;
			}

			$serial         = isset( $device['device_id'] ) ? trim( (string) $device['device_id'] ) : '';
			$device_post_id = isset( $device['device_post_id'] ) ? absint( $device['device_post_id'] ) : 0;
			$snapshot       = wcrb_device_snapshot( $device_post_id );

			$rows[] = array(
				'job_id'         => $job_id,
				'device_post_id' => $device_post_id,
				'serial'         => $serial,
				'note'           => isset( $device['device_note'] ) ? (string) $device['device_note'] : '',
				'position'       => (int) $position,
				'device_title'   => $snapshot['title'],
				'device_brand'   => $snapshot['brand'],
				'device_type'    => $snapshot['type'],
				'device_label'   => $snapshot['label'],
			);
		}

		// Replace this job's rows. Written as delete-then-insert so a job whose
		// device list shrank never keeps a stale row behind.
		$wpdb->delete( $table, array( 'job_id' => $job_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		/*
		 * A site whose table predates the snapshot columns would reject the insert,
		 * so drop those keys rather than break saving entirely.
		 */
		if ( ! wcrb_job_devices_table_is_current() ) {
			$snapshot_keys = array( 'device_title', 'device_brand', 'device_type', 'device_label' );

			foreach ( $rows as $key => $row ) {
				$rows[ $key ] = array_diff_key( $row, array_flip( $snapshot_keys ) );
			}
		}

		foreach ( $rows as $row ) {
			$wpdb->insert( $table, $row ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}

		/*
		 * Mark this job as indexed so the updater does not keep revisiting it.
		 * Stored on the job, not in an option, so the backfill can resume where it
		 * left off if a large site times out part way through.
		 */
		update_post_meta( $job_id, '_wc_device_index_synced', WC_CR_SHOP_VERSION );
	}
endif;

if ( ! function_exists( 'wcrb_find_jobs_by_device_serial' ) ) :
	/**
	 * Job IDs whose device serial matches exactly.
	 *
	 * An exact comparison — never a LIKE, never a regex. A visitor-entered `.*`
	 * is just a serial number that does not exist.
	 *
	 * @param string $serial Serial exactly as the customer entered it.
	 * @return int[] Job IDs, newest first.
	 */
	function wcrb_find_jobs_by_device_serial( $serial ) {
		global $wpdb;

		$serial = trim( (string) $serial );

		if ( '' === $serial || ! wcrb_job_devices_table_exists() ) {
			return array();
		}

		$table = wcrb_job_devices_table();

		/*
		 * `rep_jobs` only: that is what the public status page searches. Estimates
		 * have their own flow and must not be reachable from a serial lookup.
		 */
		$job_ids = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT idx.`job_id`
				FROM `{$table}` idx
				INNER JOIN `{$wpdb->posts}` p ON p.`ID` = idx.`job_id`
				WHERE idx.`serial` = %s
					AND p.`post_type` = %s
				ORDER BY idx.`job_id` DESC",
				$serial,
				'rep_jobs'
			)
		);

		return array_map( 'intval', (array) $job_ids );
	}
endif;

if ( ! function_exists( 'wcrb_status_view_set_limited' ) ) :
	/**
	 * Record whether the current public status view is "limited".
	 *
	 * A limited view is one where the visitor located the job by device serial,
	 * which proves they know a serial but not that they own the job.
	 *
	 * @param bool $limited Whether to enter limited mode.
	 * @return void
	 */
	function wcrb_status_view_set_limited( $limited ) {
		$GLOBALS['wcrb_status_view_limited'] = (bool) $limited;
	}
endif;

if ( ! function_exists( 'wcrb_status_view_is_limited' ) ) :
	/**
	 * Whether the status view being rendered is limited.
	 *
	 * Defaults to false so every other caller (admin, my-account, PDF, email) is
	 * unaffected.
	 *
	 * @return bool
	 */
	function wcrb_status_view_is_limited() {
		return ! empty( $GLOBALS['wcrb_status_view_limited'] );
	}
endif;

if ( ! function_exists( 'wcrb_mask_case_number' ) ) :
	/**
	 * Mask a case number for display, keeping the tail recognisable.
	 *
	 * `WC_cVcAIs1794968403` becomes `WC_••••8403`.
	 *
	 * @param string $case_number Case number.
	 * @return string
	 */
	function wcrb_mask_case_number( $case_number ) {
		$case_number = (string) $case_number;

		if ( '' === $case_number ) {
			return '';
		}

		// Too short to reveal any part of it without giving the whole thing away.
		if ( strlen( $case_number ) <= 6 ) {
			return str_repeat( '•', strlen( $case_number ) );
		}

		return substr( $case_number, 0, 3 ) . str_repeat( '•', 4 ) . substr( $case_number, -4 );
	}
endif;

if ( ! function_exists( 'wcrb_job_device_snapshot_by_serial' ) ) :
	/**
	 * The saved device snapshot for one device of a job.
	 *
	 * Identified by the serial so the caller does not have to rely on row order.
	 * When several devices share a serial (or it is empty), the first matching row
	 * wins, which mirrors the order the invoice already renders them in.
	 *
	 * @param int    $job_id Job post ID.
	 * @param string $serial Device serial from `_wc_device_data`.
	 * @return array{device_title:string,device_brand:string,device_type:string,device_label:string}
	 */
	function wcrb_job_device_snapshot_by_serial( $job_id, $serial ) {
		global $wpdb;

		$empty = array(
			'device_title' => '',
			'device_brand' => '',
			'device_type'  => '',
			'device_label' => '',
		);

		$job_id = absint( $job_id );

		if ( ! $job_id || ! wcrb_job_devices_table_exists() || ! wcrb_job_devices_table_is_current() ) {
			return $empty;
		}

		$table = wcrb_job_devices_table();

		$row = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT `device_title`, `device_brand`, `device_type`, `device_label`
				FROM `{$table}`
				WHERE `job_id` = %d AND `serial` = %s
				ORDER BY `position` ASC
				LIMIT 1",
				$job_id,
				trim( (string) $serial )
			),
			ARRAY_A
		);

		return is_array( $row ) ? array_merge( $empty, $row ) : $empty;
	}
endif;

if ( ! function_exists( 'wcrb_backfill_job_devices_index' ) ) :
	/**
	 * Index jobs that predate the table.
	 *
	 * Runs once per plugin version from `init`. Batched so a shop with tens of
	 * thousands of jobs finishes across several requests instead of timing out on
	 * the first one; existing jobs keep working from their meta in the meantime.
	 *
	 * @return void
	 */
	function wcrb_backfill_job_devices_index() {
		if ( get_option( 'wcrb_job_devices_backfill' ) === WC_CR_SHOP_VERSION ) {
			return;
		}

		// Create the table, and add any columns an earlier build did not have, so a
		// site updating from the previous version gets the snapshot columns too.
		if ( ! wcrb_job_devices_table_is_current() ) {
			wcrb_ensure_job_devices_table();
		}

		if ( ! wcrb_job_devices_table_exists() ) {
			// Not installed yet — leave the flag unset so the next request retries.
			return;
		}

		global $wpdb;

		$table = wcrb_job_devices_table();

		/*
		 * Jobs still needing (re)indexing: either no row at all, or rows that predate
		 * the device snapshot columns. The second case matters on a site that already
		 * ran an earlier build, where the rows exist but the names were never saved.
		 */
		$job_ids = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT pm.`post_id`
				FROM `{$wpdb->postmeta}` pm
				INNER JOIN `{$wpdb->posts}` p ON p.`ID` = pm.`post_id`
				LEFT JOIN `{$table}` idx ON idx.`job_id` = pm.`post_id`
				WHERE pm.`meta_key` = %s
					AND pm.`meta_value` != ''
					AND p.`post_type` = %s
					AND ( idx.`job_id` IS NULL OR ( idx.`device_label` = '' AND idx.`device_post_id` > 0 ) )
				GROUP BY pm.`post_id`
				LIMIT %d",
				'_wc_device_data',
				'rep_jobs',
				200
			)
		);

		foreach ( (array) $job_ids as $job_id ) {
			wcrb_sync_job_devices( (int) $job_id );
		}

		// Anything left means we hit the batch limit; the next request continues.
		if ( count( (array) $job_ids ) < 200 ) {
			update_option( 'wcrb_job_devices_backfill', WC_CR_SHOP_VERSION );
		}
	}

	// Priority 20 matches the other version-gated backfill in update.php.
	add_action( 'init', 'wcrb_backfill_job_devices_index', 20 );
endif;

if ( ! function_exists( 'wcrb_job_device_serial_index_sync' ) ) :
	/**
	 * Keep the index current when a job's devices are written.
	 *
	 * Hooking `save_post` rather than each of the places that writes
	 * `_wc_device_data` means a save path added later is covered automatically.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post object.
	 * @return void
	 */
	function wcrb_job_device_serial_index_sync( $post_id, $post, $update ) {
		unset( $update );

		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}

		if ( ! isset( $post->post_type ) || 'rep_jobs' !== $post->post_type ) {
			return;
		}

		wcrb_sync_job_devices( $post_id );
	}

	add_action( 'save_post', 'wcrb_job_device_serial_index_sync', 20, 3 );
endif;
