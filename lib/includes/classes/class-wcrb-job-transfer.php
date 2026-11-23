<?php
/**
 * Whole-record export / import for jobs and estimates.
 *
 * The CSV written here is a complete, re-importable copy of one job: the job
 * post and its meta, its devices, line items (parts / products / services /
 * other items), attachments, history, appointments, payments, expenses, staff
 * notes, feedback, and the catalog rows those depend on (customer, technician,
 * device model, service / part / product records, statuses, tax terms and
 * expense categories).
 *
 * Importing that file into another installation recreates the record � or,
 * when the destination already has a job with the same case number, updates
 * that job instead of creating a duplicate.
 *
 * File format
 * -----------
 * A plain CSV with `label`, `type` and `payload` columns. One row holds one
 * record, and related records live in their own rows (never nested inside one
 * giant JSON cell), so no single value grows beyond what MySQL or a
 * spreadsheet can handle.
 *
 * @package computer-repair-shop
 */

defined( 'ABSPATH' ) || exit;

if ( class_exists( 'WCRB_JOB_TRANSFER' ) ) {
	return;
}

class WCRB_JOB_TRANSFER {

	const FORMAT       = 'wcrb-job';
	const VERSION      = 1;
	const NONCE_EXPORT = 'wcrb_export_jobs';
	const NONCE_IMPORT = 'wcrb_import_jobs';

	/** Largest individual file the import will download, in bytes. */
	const MAX_FILE_BYTES = 52428800; // 50 MB.

	/** Meta never copied verbatim (handled explicitly, or meaningless abroad). */
	private static $excluded_meta_prefixes = array( '_edit_', '_wp_old_slug', '_wp_attachment' );

	private static $excluded_meta = array(
		'_wcrb_job_id',
		'_review_id',
		'_can_review_it',
		'_wp_page_template',
		'_wp_page_template_name',
		'_encloseme',
		'_pingme',
	);

	/** Meta written by their own import section, never by the generic meta pass. */
	private static $section_meta = array(
		'_customer',
		'_technician',
		'_wc_device_data',
		'_order_id',
		'wc_job_extra_items',
		'_wcrb_job_notes',
	);

	private static $instance = null;

	public static function getInstance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/* ---------------------------------------------------------------------
	 * Export
	 * ------------------------------------------------------------------ */

	/**
	 * Every export row of one job (the re-importable bundle).
	 *
	 * @param int $post_id Job or estimate ID.
	 * @return array<int,array> Rows of array( label, type, data ).
	 */
	public function export_rows( $post_id ) {
		$post_id = (int) $post_id;
		$post    = get_post( $post_id );

		if ( ! $post || ! in_array( $post->post_type, array( 'rep_jobs', 'rep_estimates' ), true ) ) {
			return array();
		}

		$state = array(
			'users'    => array(),
			'devices'  => array(),
			'services' => array(),
			'parts'    => array(),
			'products' => array(),
			'terms'    => array(),
		);

		$rows = array();

		$rows[] = array( 'Job overview', 'row', $this->summarise( $post_id ) );
		$rows[] = array( 'Job', 'row', $this->export_job( $post, $state ) );

		foreach ( $this->export_meta_rows( $post_id ) as $meta_row ) {
			$rows[] = array( 'Job details', 'meta', $meta_row );
		}

		foreach ( $this->export_devices( $post_id, $state ) as $device_row ) {
			$rows[] = array( 'Devices', $device_row['type'], $device_row['data'] );
		}

		foreach ( $this->export_items( $post_id, $state ) as $item_row ) {
			$rows[] = array( 'Items and Services', 'item', $item_row );
		}

		foreach ( $this->export_attachments( $post_id ) as $attachment_row ) {
			$rows[] = array( 'Attachments', 'extra_item', $attachment_row );
		}

		foreach ( $this->export_history( $post_id ) as $history_row ) {
			$rows[] = array( 'History', 'line', $history_row );
		}

		foreach ( $this->export_appointments( $post_id, $state ) as $appointment_row ) {
			$rows[] = array( 'Appointments', 'line', $appointment_row );
		}

		foreach ( $this->export_payments( $post_id, $state ) as $payment_row ) {
			$rows[] = array( 'Payments', 'line', $payment_row );
		}

		foreach ( $this->export_expenses( $post_id ) as $expense_row ) {
			$rows[] = array( 'Expenses', 'line', $expense_row );
		}

		foreach ( $this->export_notes( $post_id ) as $note_row ) {
			$rows[] = array( 'Notes', 'line', $note_row );
		}

		foreach ( $this->export_feedback( $post_id ) as $feedback_row ) {
			$rows[] = array( 'Feedback', $feedback_row['type'], $feedback_row['data'] );
		}

		// Catalog rows the job refers to, so the destination can recreate them.
		foreach ( $state['users'] as $bundle ) {
			$rows[] = array( 'Customer and Technicians', 'row', $bundle );
		}
		foreach ( $state['devices'] as $bundle ) {
			$rows[] = array( 'Devices', 'row', $bundle );
		}
		foreach ( array( 'services', 'parts', 'products' ) as $bucket ) {
			foreach ( $state[ $bucket ] as $bundle ) {
				$rows[] = array( 'Items and Services', 'row', $bundle );
			}
		}
		foreach ( $state['terms'] as $bundle ) {
			$rows[] = array( 'Settings', 'row', $bundle );
		}

		return $rows;
	}

	/**
	 * Records of several jobs, in file order.
	 *
	 * @param array<int,int> $post_ids Job / estimate IDs.
	 * @return array<int,array>
	 */
	public function export_bundle_rows( $post_ids ) {
		$rows = array();

		foreach ( (array) $post_ids as $post_id ) {
			foreach ( $this->export_rows( (int) $post_id ) as $row ) {
				$rows[] = $row;
			}
		}

		return $rows;
	}

	/**
	 * Every record as a ZIP archive (one CSV per record, plus an index).
	 *
	 * This is what a migration or a backup needs: import the whole archive on
	 * the other installation in one go. Files are stored uncompressed because
	 * the host may not provide the `zip` extension; CSV compresses well anyway
	 * and the archive stays a valid ZIP either way.
	 *
	 * @param array<int,int> $post_ids Job / estimate IDs.
	 * @return string|WP_Error Archive bytes.
	 */
	public function export_archive( $post_ids ) {
		$post_ids = array_values( array_filter( array_map( 'intval', (array) $post_ids ) ) );

		if ( empty( $post_ids ) ) {
			return new WP_Error( 'wcrb_export_empty', __( 'There are no records to export.', 'computer-repair-shop' ) );
		}

		$files = array();
		$index = array();

		foreach ( $post_ids as $post_id ) {
			$rows = $this->export_rows( $post_id );

			if ( empty( $rows ) ) {
				continue;
			}

			$case = (string) get_post_meta( $post_id, '_case_number', true );
			$name = $this->archive_file_name( $post_id, $case );
			$csv  = $this->rows_to_csv( $rows );

			$files[ $name ] = $csv;

			$summary  = $this->summarise( $post_id );
			$index[]  = array(
				'file'        => $name,
				'type'        => get_post_type( $post_id ),
				'job_id'      => get_post_meta( $post_id, '_wcrb_job_id', true ),
				'case_number' => $case,
				'customer'    => $summary['customer_name'],
				'created'     => $summary['created'],
			);
		}

		if ( empty( $files ) ) {
			return new WP_Error( 'wcrb_export_empty', __( 'There are no records to export.', 'computer-repair-shop' ) );
		}

		$files['index.csv'] = $this->rows_to_csv( $index, array_keys( $index[0] ) );

		// The template is kept as a single string literal so it can be translated; the
		// values are injected afterwards with strtr().
		/* translators: 1: site URL, 2: date, 3: number of exported records. */
		$readme_template = __( "Job records export\nSource site: %1\$s\nExported: %2\$s\nRecords: %3\$d\n\nEach .csv file is one complete record (customer, technicians, devices, items and services, attachments, history, appointments, payments, expenses, notes and feedback).\nImport them on the other installation with Jobs / Estimates -> Export -> Import: select the CSV files (individually or all at once) and they are recreated there.\nA record whose case number already exists is synced, never duplicated.\nindex.csv lists what is in this archive.\n", 'computer-repair-shop' );

		$readme = strtr(
			$readme_template,
			array(
				'%1$s' => untrailingslashit( home_url() ),
				'%2$s' => gmdate( 'Y-m-d H:i' ) . ' UTC',
				'%3$d' => count( $index ),
			)
		);

		$files['readme.txt'] = $readme;

		$zip = self::build_zip( $files );

		if ( is_wp_error( $zip ) ) {
			return $zip;
		}

		return $zip;
	}

	/**
	 * CSV bytes of export rows (same writer as a single-record download).
	 *
	 * @param array      $rows    Rows of array( label, type, data ).
	 * @param array|null $columns Column order for the index sheet.
	 * @return string
	 */
	public function rows_to_csv( $rows, $columns = null ) {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- php://temp is an in-memory stream, not a file; WP_Filesystem has no equivalent.
		$handle = fopen( 'php://temp', 'w+' );

		if ( null !== $columns ) {
			fputcsv( $handle, $columns, ',', '"', '' );
			foreach ( $rows as $row ) {
				fputcsv( $handle, array_map( function ( $column ) use ( $row ) {
					return isset( $row[ $column ] ) ? $row[ $column ] : '';
				}, $columns ), ',', '"', '' );
			}
		} else {
			fputcsv( $handle, array( 'label', 'type', 'payload' ), ',', '"', '' );
			foreach ( $rows as $row ) {
				fputcsv( $handle, array( $row[0], $row[1], self::encode_payload( $row[2] ) ), ',', '"', '' );
			}
		}

		rewind( $handle );
		$csv = stream_get_contents( $handle );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- php://temp is an in-memory stream, not a file.
		fclose( $handle );

		// BOM so spreadsheets open the file as UTF-8.
		return chr( 0xEF ) . chr( 0xBB ) . chr( 0xBF ) . $csv;
	}

	/**
	 * File name of one record inside the archive.
	 */
	private function archive_file_name( $post_id, $case ) {
		$prefix = ( 'rep_estimates' === get_post_type( $post_id ) ) ? 'estimate' : 'job';
		$slug   = preg_replace( '/[^A-Za-z0-9_\-]+/', '-', (string) $case );

		if ( '' === $slug ) {
			$slug = (string) $post_id;
		}

		return $prefix . '-' . $slug . '.csv';
	}

	/**
	 * Minimal ZIP writer (stored entries, no compression, no dependencies).
	 *
	 * @param array<string,string> $files File name => contents.
	 * @return string|WP_Error
	 */
	public static function build_zip( $files ) {
		$local   = '';
		$central = '';
		$offset  = 0;
		$time    = getdate();
		$count   = 0;

		// MS-DOS date/time, as the ZIP format expects.
		$dos_time = ( $time['hours'] << 11 ) | ( $time['minutes'] << 5 ) | (int) ( $time['seconds'] / 2 );
		$dos_date = ( ( $time['year'] - 1980 ) << 9 ) | ( $time['mon'] << 5 ) | $time['mday'];

		foreach ( $files as $name => $contents ) {
			$name     = ltrim( (string) $name, '/' );
			$contents = (string) $contents;

			if ( '' === $name ) {
				continue;
			}

			$crc      = crc32( $contents );
			$len      = strlen( $contents );
			$local_at = $offset;

			// Deflate when zlib is available (it always is on PHP with gzip
			// support); stored otherwise. Both read back the same.
			$deflated = function_exists( 'gzdeflate' ) ? gzdeflate( $contents, 6 ) : false;

			if ( false !== $deflated && strlen( $deflated ) < $len ) {
				$data   = $deflated;
				$method = 8;
			} else {
				$data   = $contents;
				$method = 0;
			}

			$clen = strlen( $data );

			// Signature, version, flags, method, time/date, CRC, sizes, name length.
			$local .= pack( 'VvvvvvVVVvv', 0x04034b50, 20, 0, $method, $dos_time, $dos_date, $crc, $clen, $len, strlen( $name ), 0 );
			$local .= $name;
			$local .= $data;

			$offset = strlen( $local );

			$central .= pack(
				'VvvvvvvVVVvvvvvVV',
				0x02014b50,
				20,
				20,
				0,
				$method,
				$dos_time,
				$dos_date,
				$crc,
				$clen,
				$len,
				strlen( $name ),
				0, // Extra field length.
				0, // Comment length.
				0, // Disk number.
				0, // Internal attributes.
				32, // External attributes (archive bit).
				$local_at
			);
			$central .= $name;

			$count++;
		}

		if ( 0 === $count ) {
			return new WP_Error( 'wcrb_zip_empty', __( 'There is nothing to put in the archive.', 'computer-repair-shop' ) );
		}

		$end = pack( 'VvvvvVVv', 0x06054b50, 0, 0, $count, $count, strlen( $central ), strlen( $local ), 0 );

		return $local . $central . $end;
	}

	/**
	 * CSV entries of a ZIP archive built by export_archive().
	 *
	 * @param string $path Archive path.
	 * @return array<string,string>|WP_Error File name => contents.
	 */
	private function read_archive( $path ) {
		$raw = @file_get_contents( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors

		if ( false === $raw || '' === $raw ) {
			return new WP_Error( 'wcrb_zip_read', __( 'The archive could not be read.', 'computer-repair-shop' ) );
		}

		// End-of-central-directory record (no comment, so it is the last 22 bytes).
		$eocd = strrpos( $raw, "PK\x05\x06" );

		if ( false === $eocd || strlen( $raw ) < $eocd + 22 ) {
			return new WP_Error( 'wcrb_zip_invalid', __( 'This file is not a ZIP archive.', 'computer-repair-shop' ) );
		}

		$end     = unpack( 'vdisk/vcd_disk/ventries/ventries_total/Vsize/Voffset/vcomment', substr( $raw, $eocd + 4, 18 ) );
		$pointer = (int) $end['offset'];
		$files   = array();

		for ( $i = 0; $i < (int) $end['entries_total']; $i++ ) {
			if ( 'PK' . "\x01\x02" !== substr( $raw, $pointer, 4 ) ) {
				break;
			}

			$header = unpack(
				'vmade/vneeded/vflags/vmethod/vtime/vdate/Vcrc/Vcsize/Vsize/vname_len/vextra_len/vcomment_len/vdisk/vinternal/Vexternal/Voffset',
				substr( $raw, $pointer + 4, 42 )
			);

			$name = substr( $raw, $pointer + 46, $header['name_len'] );
			$pointer += 46 + $header['name_len'] + $header['extra_len'] + $header['comment_len'];

			// Local header: its own name/extra lengths decide where data starts.
			$local = substr( $raw, (int) $header['offset'], 30 );
			if ( 'PK' . "\x03\x04" !== substr( $local, 0, 4 ) ) {
				continue;
			}

			$local  = unpack( 'vneeded/vflags/vmethod/vtime/vdate/Vcrc/Vcsize/Vsize/vname_len/vextra_len', substr( $local, 4, 26 ) );
			$start  = (int) $header['offset'] + 30 + $local['name_len'] + $local['extra_len'];
			$data   = substr( $raw, $start, (int) $header['csize'] );

			if ( 8 === (int) $header['method'] ) {
				$data = function_exists( 'gzinflate' ) ? @gzinflate( $data ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors
			}

			if ( false === $data ) {
				continue;
			}

			$base = basename( $name );

			if ( 'csv' === strtolower( pathinfo( $base, PATHINFO_EXTENSION ) ) && 'index.csv' !== $base ) {
				$files[ $base ] = $data;
			}
		}

		if ( empty( $files ) ) {
			return new WP_Error( 'wcrb_zip_no_csv', __( 'The archive does not contain any job file.', 'computer-repair-shop' ) );
		}

		return $files;
	}

	/**
	 * One-line overview of a job, for the list's Export button.
	 *
	 * @param int $post_id Job ID.
	 * @return array
	 */
	public function summarise( $post_id ) {
		$post_id = (int) $post_id;

		$customer_id = (int) get_post_meta( $post_id, '_customer', true );
		$customer    = $customer_id ? get_userdata( $customer_id ) : false;

		$devices = array();
		$raw_devices = get_post_meta( $post_id, '_wc_device_data', true );
		$raw_devices = is_string( $raw_devices ) ? @unserialize( $raw_devices, array( 'allowed_classes' => false ) ) : $raw_devices; // phpcs:ignore
		foreach ( (array) $raw_devices as $device ) {
			if ( ! is_array( $device ) || empty( $device['device_post_id'] ) ) {
				continue;
			}
			$label     = function_exists( 'return_device_label' ) ? return_device_label( $device['device_post_id'] ) : '';
			$devices[] = trim( $label . ( ! empty( $device['device_id'] ) ? ' (' . $device['device_id'] . ')' : '' ) );
		}

		$technicians = array();
		foreach ( (array) get_post_meta( $post_id, '_technician', true ) as $tech_id ) {
			$tech = get_userdata( (int) $tech_id );
			if ( $tech ) {
				$technicians[] = trim( $tech->first_name . ' ' . $tech->last_name );
			}
		}

		$job_number = $post_id;
		if ( class_exists( 'WCRB_JOBS_MANAGER' ) ) {
			$display = WCRB_JOBS_MANAGER::getInstance()->get_job_display_data( $post_id );
			if ( ! empty( $display['formatted_job_number'] ) ) {
				$job_number = $display['formatted_job_number'];
			}
		}

		return array(
			'record_type'      => get_post_type( $post_id ),
			'job_number'       => (string) $job_number,
			'case_number'      => (string) get_post_meta( $post_id, '_case_number', true ),
			'customer_name'    => $customer ? trim( $customer->first_name . ' ' . $customer->last_name ) : '',
			'customer_email'   => $customer ? $customer->user_email : '',
			'customer_phone'   => $customer_id ? (string) get_user_meta( $customer_id, 'billing_phone', true ) : '',
			'customer_company' => $customer_id ? (string) get_user_meta( $customer_id, 'billing_company', true ) : '',
			'technicians'      => implode( ', ', array_filter( $technicians ) ),
			'devices'          => implode( '; ', array_filter( $devices ) ),
			'status'           => (string) get_post_meta( $post_id, '_wc_order_status_label', true ),
			'payment_status'   => (string) get_post_meta( $post_id, '_wc_payment_status_label', true ),
			'priority'         => (string) get_post_meta( $post_id, '_wc_job_priority', true ),
			'pickup_date'      => (string) get_post_meta( $post_id, '_pickup_date', true ),
			'delivery_date'    => (string) get_post_meta( $post_id, '_delivery_date', true ),
			'next_service'     => (string) get_post_meta( $post_id, '_next_service_date', true ),
			'created'          => get_post_field( 'post_date', $post_id ),
		);
	}

	/**
	 * Job core row: post fields, case number and the status definitions.
	 */
	private function export_job( $post, &$state ) {
		$post_id = (int) $post->ID;

		$customer_id = (int) get_post_meta( $post_id, '_customer', true );
		if ( $customer_id ) {
			$this->collect_user( $customer_id, $state );
		}

		$technicians = array();
		foreach ( (array) get_post_meta( $post_id, '_technician', true ) as $tech_id ) {
			if ( (int) $tech_id ) {
				$technicians[] = (int) $tech_id;
				$this->collect_user( (int) $tech_id, $state );
			}
		}

		return array(
			'format'          => self::FORMAT,
			'version'         => self::VERSION,
			'exported_at'     => current_time( 'mysql' ),
			'source_site'     => untrailingslashit( home_url() ),
			'record_type'     => $post->post_type,
			'case_number'     => (string) get_post_meta( $post_id, '_case_number', true ),
			'post'            => array(
				'title'    => $post->post_title,
				'content'  => $post->post_content,
				'excerpt'  => $post->post_excerpt,
				'status'   => $post->post_status,
				'date'     => $post->post_date,
				'date_gmt' => $post->post_date_gmt,
			),
			'customer'        => $customer_id,
			'technicians'     => $technicians,
			'job_status'      => $this->export_status_definition( 'job', get_post_meta( $post_id, '_wc_order_status', true ) ),
			'payment_status'  => $this->export_status_definition( 'payment', get_post_meta( $post_id, '_wc_payment_status', true ) ),
			'store'           => $this->export_store( get_post_meta( $post_id, '_store_id', true ) ),
		);
	}

	/**
	 * Full definition of a status so a missing one can be recreated.
	 */
	private function export_status_definition( $type, $slug ) {
		global $wpdb;

		$slug = is_scalar( $slug ) ? (string) $slug : '';
		if ( '' === $slug || '0' === $slug ) {
			return array();
		}

		$definition = array( 'slug' => $slug );

		if ( 'job' === $type ) {
			$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}wc_cr_job_status WHERE status_slug = %s", $slug ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			if ( $row ) {
				$definition['row']   = (array) $row;
				$definition['label'] = $row->status_name;
			} else {
				$definition['label'] = function_exists( 'wc_return_status_name' ) ? wc_return_status_name( $slug ) : $slug;
			}
			return $definition;
		}

		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}wc_cr_payment_status WHERE status_slug = %s", $slug ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( $row ) {
			$definition['row']   = (array) $row;
			$definition['label'] = $row->status_name;
		} else {
			$definition['label'] = function_exists( 'wc_return_payment_status' ) ? wc_return_payment_status( $slug ) : $slug;
		}

		return $definition;
	}

	/**
	 * Store the job belongs to (recreated when missing).
	 */
	private function export_store( $store_id ) {
		global $wpdb;

		$store_id = (int) $store_id;
		if ( ! $store_id ) {
			return array();
		}

		$post = get_post( $store_id );
		if ( ! $post || 'rep_store' !== $post->post_type ) {
			return array( 'id' => $store_id );
		}

		return array(
			'id'   => $store_id,
			'name' => $post->post_title,
			'meta' => $this->simple_meta( $store_id, false ),
		);
	}

	/**
	 * Readable post meta: no private keys, no arrays.
	 */
	private function simple_meta( $post_id, $skip_private = true ) {
		$meta = array();

		foreach ( (array) get_post_meta( (int) $post_id ) as $key => $values ) {
			if ( $skip_private && '_' === substr( (string) $key, 0, 1 ) ) {
				continue;
			}
			if ( empty( $values ) ) {
				continue;
			}
			$value = maybe_unserialize( $values[0] );
			if ( is_array( $value ) || is_object( $value ) ) {
				continue;
			}
			$meta[ $key ] = $value;
		}

		return $meta;
	}

	/**
	 * Every post meta of the job, in table order.
	 */
	private function export_meta_rows( $post_id ) {
		$rows = array();

		foreach ( (array) get_post_meta( $post_id ) as $key => $values ) {
			foreach ( (array) $values as $raw ) {
				$rows[] = array( 'k' => (string) $key, 'v' => $raw );
			}
		}

		return $rows;
	}

	/**
	 * Devices attached to the job plus their catalog (model) rows.
	 */
	private function export_devices( $post_id, &$state ) {
		$rows    = array();
		$devices = get_post_meta( $post_id, '_wc_device_data', true );
		$devices = is_string( $devices ) ? @unserialize( $devices, array( 'allowed_classes' => false ) ) : $devices; // phpcs:ignore
		$devices = is_array( $devices ) ? array_values( $devices ) : array();

		foreach ( $devices as $device ) {
			if ( ! is_array( $device ) ) {
				continue;
			}

			$device_post_id = isset( $device['device_post_id'] ) ? (string) $device['device_post_id'] : '';
			if ( '' !== $device_post_id && 'All' !== $device_post_id ) {
				$this->collect_device( $device_post_id, $state );
			}

			$rows[] = array(
				'type' => 'device',
				'data' => array( 'fields' => $device ),
			);
		}

		// Devices registered against the job's customer (Customers screen).
		$customer_id = (int) get_post_meta( $post_id, '_customer', true );
		if ( $customer_id ) {
			foreach ( $this->get_customer_devices( $customer_id ) as $customer_device ) {
				if ( '' !== $customer_device['device_post_id'] ) {
					$this->collect_device( $customer_device['device_post_id'], $state );
				}
				$rows[] = array(
					'type' => 'customer_device',
					'data' => $customer_device,
				);
			}
		}

		return $rows;
	}

	private function get_customer_devices( $customer_id ) {
		global $wpdb;

		$table = $wpdb->prefix . 'wc_cr_customer_devices';
		if ( ! $this->table_exists( $table ) ) {
			return array();
		}

		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT device_post_id, device_label, serial_nuumber, pint_code FROM {$table} WHERE customer_id = %d", $customer_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		$out = array();
		foreach ( (array) $rows as $row ) {
			$out[] = array(
				'device_post_id' => (string) $row->device_post_id,
				'device_label'   => (string) $row->device_label,
				'serial'         => (string) $row->serial_nuumber,
				'pin'            => (string) $row->pint_code,
			);
		}

		return $out;
	}

	private function collect_device( $device_post_id, &$state ) {
		if ( isset( $state['devices'][ $device_post_id ] ) ) {
			return;
		}

		$post = get_post( (int) $device_post_id );
		if ( ! $post || ! in_array( $post->post_type, array( 'rep_devices', 'rep_devices_other', 'product' ), true ) ) {
			return;
		}

		$state['devices'][ $device_post_id ] = array(
			'kind'      => 'device',
			'source_id' => (string) $device_post_id,
			'type'      => $post->post_type,
			'title'    => $post->post_title,
			'sku'      => (string) get_post_meta( (int) $device_post_id, '_sku', true ),
			'content'  => $post->post_content,
			'status'   => $post->post_status,
			'meta'     => $this->simple_meta( (int) $device_post_id ),
			'terms'    => $this->collect_terms( (int) $device_post_id, $state ),
		);
	}

	/**
	 * Line items (parts / products / services / extras) with their meta.
	 */
	private function export_items( $post_id, &$state ) {
		global $wpdb;

		$items_table = $wpdb->prefix . 'wc_cr_order_items';
		$meta_table  = $wpdb->prefix . 'wc_cr_order_itemmeta';

		$items = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$items_table} WHERE order_id = %d ORDER BY order_item_id ASC", $post_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$rows  = array();

		foreach ( (array) $items as $item ) {
			$meta_rows = $wpdb->get_results( $wpdb->prepare( "SELECT meta_key, meta_value FROM {$meta_table} WHERE order_item_id = %d", $item->order_item_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

			$meta = array();
			foreach ( (array) $meta_rows as $meta_row ) {
				$meta[ $meta_row->meta_key ] = $meta_row->meta_value;
			}

			$this->collect_catalog_for_item( $item->order_item_type, $meta, $state );

			$rows[] = array(
				'name' => $item->order_item_name,
				'type' => $item->order_item_type,
				'meta' => $meta,
			);
		}

		return $rows;
	}

	/**
	 * Collect the service / part / product record a line item was added from.
	 */
	private function collect_catalog_for_item( $order_item_type, $meta, &$state ) {
		$map = array(
			'services' => array( 'wc_service_id', 'services', 'service' ),
			'parts'    => array( 'wc_part_id', 'parts', 'part' ),
			'products' => array( 'wc_product_id', 'products', 'product' ),
		);

		if ( ! isset( $map[ $order_item_type ] ) ) {
			return;
		}

		list( $meta_key, $bucket, $kind ) = $map[ $order_item_type ];

		if ( empty( $meta[ $meta_key ] ) ) {
			return;
		}

		$id = (int) $meta[ $meta_key ];
		if ( ! $id || isset( $state[ $bucket ][ (string) $id ] ) ) {
			return;
		}

		$bundle = $this->export_catalog_post( $id, $kind, $state );
		if ( $bundle ) {
			$state[ $bucket ][ (string) $id ] = $bundle;
		}
	}

	/**
	 * Export a service, part or WooCommerce product record.
	 */
	private function export_catalog_post( $post_id, $kind, &$state ) {
		$post = get_post( $post_id );
		if ( ! $post ) {
			return array();
		}

		$sku = '';
		if ( 'product' === $post->post_type && function_exists( 'wc_get_product' ) ) {
			$product = wc_get_product( $post_id );
			if ( $product ) {
				$sku = (string) $product->get_sku();
			}
		}

		return array(
			'kind'      => $kind,
			'source_id' => (string) $post_id,
			'type'      => $post->post_type,
			'title'     => $post->post_title,
			'sku'     => $sku,
			'content' => $post->post_content,
			'status'  => $post->post_status,
			'meta'    => $this->simple_meta( $post_id ),
			'terms'   => $this->collect_terms( $post_id, $state ),
		);
	}

	/**
	 * Taxonomies of a catalog post, plus the term rows themselves.
	 */
	private function collect_terms( $post_id, &$state ) {
		$out        = array();
		$taxonomies = get_object_taxonomies( get_post_type( $post_id ) );

		foreach ( $taxonomies as $taxonomy ) {
			$terms = wp_get_object_terms( $post_id, $taxonomy );
			if ( is_wp_error( $terms ) || empty( $terms ) ) {
				continue;
			}

			$out[ $taxonomy ] = array();
			foreach ( $terms as $term ) {
				$out[ $taxonomy ][] = $term->slug;

				$key = $taxonomy . '|' . $term->slug;
				if ( ! isset( $state['terms'][ $key ] ) ) {
					$state['terms'][ $key ] = array(
						'kind'     => 'term',
						'taxonomy' => $taxonomy,
						'name'     => $term->name,
						'slug'     => $term->slug,
						'description' => $term->description,
					);
				}
			}
		}

		return $out;
	}

	/**
	 * Attachments tab: fields & files, plus a legacy single job file.
	 */
	private function export_attachments( $post_id ) {
		$rows  = array();
		$items = get_post_meta( $post_id, 'wc_job_extra_items', true );
		$items = is_string( $items ) ? @unserialize( $items, array( 'allowed_classes' => false ) ) : $items; // phpcs:ignore

		foreach ( (array) $items as $item ) {
			if ( is_array( $item ) ) {
				$rows[] = $item;
			}
		}

		$job_file = get_post_meta( $post_id, '_wc_job_file', true );
		if ( ! empty( $job_file ) ) {
			$url = is_numeric( $job_file ) ? wp_get_attachment_url( (int) $job_file ) : $job_file;
			$rows[] = array(
				'date'        => '',
				'label'       => __( 'Job file', 'computer-repair-shop' ),
				'description' => '',
				'detail'      => $url ? $url : $job_file,
				'type'        => 'file',
				'visibility'  => 'private',
			);
		}

		return $rows;
	}

	private function export_history( $post_id ) {
		global $wpdb;

		$table = $wpdb->prefix . 'wc_cr_job_history';
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE job_id = %d ORDER BY history_id ASC", $post_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		$out = array();
		foreach ( (array) $rows as $row ) {
			$out[] = array(
				'datetime'      => $row->datetime,
				'name'          => $row->name,
				'type'          => $row->type,
				'field'         => $row->field,
				'change_detail' => $row->change_detail,
				'user_id'       => (int) $row->user_id,
				'fingerprint'   => $this->fingerprint( array( $row->datetime, $row->name, $row->type, $row->field, $row->change_detail ) ),
			);
		}

		return $out;
	}

	private function export_appointments( $post_id, &$state ) {
		global $wpdb;

		$table = $wpdb->prefix . 'wc_cr_appointments';
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE job_id = %d ORDER BY appointment_id ASC", $post_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		$out = array();
		foreach ( (array) $rows as $row ) {
			$data = (array) $row;
			$data['fingerprint'] = $this->fingerprint( array( $row->appointment_number, $row->appointment_date, $row->appointment_time, $row->appointment_type ) );

			foreach ( array( 'technician_id', 'created_by' ) as $user_key ) {
				if ( ! empty( $row->$user_key ) ) {
					$this->collect_user( (int) $row->$user_key, $state );
				}
			}

			$out[] = $data;
		}

		return $out;
	}

	private function export_payments( $post_id, &$state ) {
		global $wpdb;

		$table = $wpdb->prefix . 'wc_cr_payments';
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE order_id = %d ORDER BY payment_id ASC", $post_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		$out = array();
		foreach ( (array) $rows as $row ) {
			$data = (array) $row;
			$data['fingerprint'] = $this->fingerprint( array( $row->date, $row->method, $row->transaction_id, $row->amount, $row->note ) );

			if ( ! empty( $row->receiver_id ) ) {
				$this->collect_user( (int) $row->receiver_id, $state );
			}

			$out[] = $data;
		}

		return $out;
	}

	private function export_expenses( $post_id ) {
		global $wpdb;

		$table = $wpdb->prefix . 'wc_cr_expenses';
		if ( ! $this->table_exists( $table ) ) {
			return array();
		}

		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE job_id = %d ORDER BY expense_id ASC", $post_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		$out = array();
		foreach ( (array) $rows as $row ) {
			$category = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}wc_cr_expense_categories WHERE category_id = %d", $row->category_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

			$data = (array) $row;
			$data['category_definition'] = $category ? (array) $category : array();
			$data['fingerprint']         = $this->fingerprint( array( $row->expense_number ) );

			$out[] = $data;
		}

		return $out;
	}

	private function export_notes( $post_id ) {
		$notes  = get_post_meta( $post_id, '_wcrb_job_notes', true );
		$notes  = is_array( $notes ) ? array_values( $notes ) : array();
		$output = array();

		foreach ( $notes as $note ) {
			$output[] = is_array( $note ) ? $note : array( 'note' => (string) $note );
		}

		return $output;
	}

	private function export_feedback( $post_id ) {
		global $wpdb;

		$out = array();

		// The review record itself (rep_reviews post linked through `_review_id`).
		$review_id = (int) get_post_meta( $post_id, '_review_id', true );
		$review    = $review_id ? get_post( $review_id ) : null;

		if ( $review && 'rep_reviews' === $review->post_type ) {
			$rating   = get_post_meta( $review_id, '_review_rating', true );
			$feedback = get_post_meta( $review_id, '_review_feedback', true );

			$out[] = array(
				'type' => 'review',
				'data' => array(
					'title'       => $review->post_title,
					'content'     => $review->post_content,
					'date'        => $review->post_date,
					'rating'      => $rating,
					'feedback'    => $feedback,
					'visibility'  => get_post_meta( $review_id, '_visibility', true ),
					'fingerprint' => $this->fingerprint( array( $rating, $feedback ) ),
				),
			);
		}

		// Feedback request log (the Feedback tab's history table).
		$table = $wpdb->prefix . 'wc_cr_feedback_log';
		if ( $this->table_exists( $table ) ) {
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE job_id = %d ORDER BY log_id ASC", $post_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

			foreach ( (array) $rows as $row ) {
				$data = (array) $row;
				$data['fingerprint'] = $this->fingerprint( array( $row->datetime, $row->type, $row->email_to, $row->sms_to, $row->action ) );

				$out[] = array( 'type' => 'log', 'data' => $data );
			}
		}

		return $out;
	}

	/**
	 * Bundle a user referenced by the job (customer, technician, receiver...).
	 */
	private function collect_user( $user_id, &$state ) {
		$user_id = (int) $user_id;

		if ( ! $user_id || isset( $state['users'][ (string) $user_id ] ) ) {
			return;
		}

		$user = get_userdata( $user_id );
		if ( ! $user ) {
			return;
		}

		$skip = array( 'session_tokens', 'wp_capabilities', 'wp_user_level', 'wp_dashboard_quick_press_last_post_id', 'wp_user-settings', 'wp_user-settings-time' );

		$meta = array();
		foreach ( (array) get_user_meta( $user_id ) as $key => $values ) {
			if ( in_array( $key, $skip, true ) || empty( $values ) ) {
				continue;
			}
			$value = maybe_unserialize( $values[0] );
			if ( is_array( $value ) || is_object( $value ) ) {
				continue;
			}
			$meta[ $key ] = $value;
		}

		$state['users'][ (string) $user_id ] = array(
			'kind'      => 'user',
			'source_id' => (string) $user_id,
			'email'     => (string) $user->user_email,
			'login'  => (string) $user->user_login,
			'phone'  => (string) get_user_meta( $user_id, 'billing_phone', true ),
			'roles'  => (array) $user->roles,
			'user'   => array(
				'display_name' => $user->display_name,
				'first_name'   => $user->first_name,
				'last_name'    => $user->last_name,
				'nickname'     => $user->nickname,
				'user_url'     => $user->user_url,
				'description'  => $user->description,
			),
			'meta'   => $meta,
		);
	}

	/**
	 * Record as a single CSV-safe JSON string.
	 *
	 * Every value is converted to UTF-8 first (serialized strings often carry
	 * mojibake) and then JSON-encoded, so no control character, `\` or `"`
	 * survives as a raw backslash pair — which RFC-4180 parsers would treat as
	 * an escape and mis-read.
	 *
	 * @param mixed $value Record payload.
	 * @return string
	 */
	public static function encode_payload( $value ) {
		return wp_json_encode( self::utf8_clean( $value ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
	}

	/**
	 * Forces every string of a structure to valid UTF-8.
	 */
	private static function utf8_clean( $value ) {
		if ( is_array( $value ) ) {
			$clean = array();
			foreach ( $value as $key => $item ) {
				$clean[ is_string( $key ) ? self::utf8_string( $key ) : $key ] = self::utf8_clean( $item );
			}
			return $clean;
		}

		if ( is_object( $value ) ) {
			return self::utf8_clean( (array) $value );
		}

		if ( is_string( $value ) ) {
			return self::utf8_string( $value );
		}

		return $value;
	}

	private static function utf8_string( $value ) {
		if ( '' === $value || preg_match( '//u', $value ) ) {
			return $value;
		}

		// Not UTF-8: try the usual site encoding, then fall back to a lossy pass.
		$converted = function_exists( 'mb_convert_encoding' ) ? @mb_convert_encoding( $value, 'UTF-8', 'Windows-1252' ) : false; // phpcs:ignore

		if ( is_string( $converted ) && preg_match( '//u', $converted ) ) {
			return $converted;
		}

		return function_exists( 'mb_convert_encoding' ) ? @mb_convert_encoding( $value, 'UTF-8', 'UTF-8' ) : $value; // phpcs:ignore
	}

	/**
	 * Stable short hash used to recognise records that already exist.
	 */
	private function fingerprint( $parts ) {
		$flat = array();
		foreach ( (array) $parts as $part ) {
			$flat[] = is_scalar( $part ) ? (string) $part : wp_json_encode( $part, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		}
		return substr( md5( implode( '|', $flat ) ), 0, 20 );
	}

	/* ---------------------------------------------------------------------
	 * Import
	 * ------------------------------------------------------------------ */

	/**
	 * Import one uploaded file (one job per file).
	 *
	 * @param array  $file $_FILES entry.
	 * @param string $mode 'sync' (update a matching case number) or 'skip'.
	 * @return array|WP_Error
	 */
	public function import_file( $file, $mode = 'sync' ) {
		// A ZIP archive brings several records: import each of them.
		$entries = $this->read_archive_upload( $file );

		if ( ! is_wp_error( $entries ) ) {
			$results = array();

			foreach ( $entries as $name => $csv ) {
				$parsed = $this->parse_csv( $csv );

				$result = is_wp_error( $parsed ) ? $parsed : $this->import_rows( $parsed['rows'], $mode );

				if ( is_wp_error( $result ) ) {
					$results[] = array(
						'status'  => 'error',
						'file'    => $name,
						'message' => $result->get_error_message(),
					);
					continue;
				}

				$result['file'] = $name;
				$results[]      = $result;
			}

			return $results;
		}

		if ( 'wcrb_import_not_zip' !== $entries->get_error_code() ) {
			return $entries;
		}

		$parsed = $this->read_file( $file );

		if ( is_wp_error( $parsed ) ) {
			return $parsed;
		}

		return $this->import_rows( $parsed['rows'], $mode );
	}

	/**
	 * Extract a ZIP upload, or report that the upload is not an archive.
	 *
	 * @param array $file $_FILES entry.
	 * @return array<string,string>|WP_Error
	 */
	private function read_archive_upload( $file ) {
		$path = $this->validated_upload_path( $file );

		if ( is_wp_error( $path ) ) {
			return $path;
		}

		$is_zip = ( 'zip' === strtolower( pathinfo( (string) $file['name'], PATHINFO_EXTENSION ) ) );

		// Some browsers send the archive with a generic name: sniff the header.
		if ( ! $is_zip ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- the upload's temp file, already cleared by validated_upload_path(); WP_Filesystem does not manage it.
			$handle = fopen( $path, 'rb' );

			if ( false === $handle ) {
				return new WP_Error( 'wcrb_import_read', __( 'The file could not be read.', 'computer-repair-shop' ) );
			}

			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread -- see above.
			$magic = fread( $handle, 4 );
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- see above.
			fclose( $handle );

			// A failed/short read is an I/O problem, not "this isn't a ZIP".
			if ( false === $magic ) {
				return new WP_Error( 'wcrb_import_read', __( 'The file could not be read.', 'computer-repair-shop' ) );
			}

			$is_zip = ( 'PK' . "\x03\x04" === $magic || 'PK' . "\x05\x06" === $magic );
		}

		if ( ! $is_zip ) {
			return new WP_Error( 'wcrb_import_not_zip', 'not a zip' );
		}

		return $this->read_archive( $path );
	}

	/**
	 * Read an uploaded CSV into records.
	 *
	 * @param array $file $_FILES entry.
	 * @return array|WP_Error array( 'rows' => array )
	 */
	/**
	 * A safe local path for an uploaded file (or a CLI path).
	 *
	 * Web requests must hand in a real upload, so a crafted request can never
	 * make the importer read an arbitrary server file. CLI runs (WP-CLI /
	 * maintenance scripts) have no upload and pass a path directly.
	 *
	 * @param array $file $_FILES entry.
	 * @return string|WP_Error
	 */
	private function validated_upload_path( $file ) {
		if ( empty( $file ) || empty( $file['tmp_name'] ) ) {
			return new WP_Error( 'wcrb_import_no_file', __( 'Please choose a file to import.', 'computer-repair-shop' ) );
		}

		if ( ! empty( $file['error'] ) ) {
			return new WP_Error( 'wcrb_import_upload_error', __( 'The file could not be uploaded. It may be larger than this server accepts.', 'computer-repair-shop' ) );
		}

		$from_cli = ( 'cli' === PHP_SAPI ) || ( defined( 'WP_CLI' ) && WP_CLI );

		if ( ! $from_cli && ! is_uploaded_file( $file['tmp_name'] ) ) {
			return new WP_Error( 'wcrb_import_no_file', __( 'Please choose a file to import.', 'computer-repair-shop' ) );
		}

		if ( ! file_exists( $file['tmp_name'] ) ) {
			return new WP_Error( 'wcrb_import_no_file', __( 'Please choose a file to import.', 'computer-repair-shop' ) );
		}

		return $file['tmp_name'];
	}

	/**
	 * Read an uploaded CSV into records.
	 *
	 * @param array $file $_FILES entry.
	 * @return array|WP_Error array( 'rows' => array )
	 */
	private function read_file( $file ) {
		$path = $this->validated_upload_path( $file );

		if ( is_wp_error( $path ) ) {
			return $path;
		}

		$name = isset( $file['name'] ) ? (string) $file['name'] : '';
		if ( 'csv' !== strtolower( pathinfo( $name, PATHINFO_EXTENSION ) ) ) {
			return new WP_Error( 'wcrb_import_extension', __( 'Only the CSV or ZIP file written by this plugin can be imported.', 'computer-repair-shop' ) );
		}

		return $this->parse_csv( (string) @file_get_contents( $path ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}

	/**
	 * Parse the CSV text of one record.
	 *
	 * @param string $text CSV contents.
	 * @return array|WP_Error array( 'rows' => array )
	 */
	private function parse_csv( $text ) {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- php://temp is an in-memory stream, not a file; WP_Filesystem has no equivalent.
		$handle = fopen( 'php://temp', 'w+' );

		if ( false === $handle ) {
			return new WP_Error( 'wcrb_import_read', __( 'The file could not be read.', 'computer-repair-shop' ) );
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- php://temp is an in-memory stream, not a file.
		fwrite( $handle, (string) $text );
		rewind( $handle );

		/*
		 * No escape character on purpose. The default `\\` makes fgetcsv() read
		 * the `\"` inside JSON as an escaped quote and swallow the row (and it
		 * is deprecated in PHP 8.4); RFC-4180 quoting is all this format needs.
		 */
		$header = fgetcsv( $handle, 0, ',', '"', '' );
		if ( empty( $header ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- php://temp is an in-memory stream, not a file.
			fclose( $handle );
			return new WP_Error( 'wcrb_import_header', __( 'The file is not a valid export.', 'computer-repair-shop' ) );
		}

		// Drop the UTF-8 BOM the exporter writes from the first header cell.
		$header[0] = preg_replace( '/^\xEF\xBB\xBF/', '', (string) $header[0] );
		$header    = array_map( 'trim', $header );

		foreach ( array( 'type', 'payload' ) as $required ) {
			if ( ! in_array( $required, $header, true ) ) {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- php://temp is an in-memory stream, not a file.
				fclose( $handle );
				return new WP_Error( 'wcrb_import_format', __( 'This CSV was not written by the job export. Please use the CSV from the Export button.', 'computer-repair-shop' ) );
			}
		}

		$type_index    = array_search( 'type', $header, true );
		$payload_index = array_search( 'payload', $header, true );
		$label_index   = array_search( 'label', $header, true );
		$rows          = array();

		while ( false !== ( $data = fgetcsv( $handle, 0, ',', '"', '' ) ) ) {
			if ( empty( $data ) || ( 1 === count( $data ) && ( null === $data[0] || '' === $data[0] ) ) ) {
				continue;
			}

			$payload = isset( $data[ $payload_index ] ) ? (string) $data[ $payload_index ] : '';
			$decoded = json_decode( $payload, true );

			// A file written with the legacy escape rule arrives with doubled
			// backslashes; repair it before giving up on the row.
			if ( null === $decoded && false !== strpos( $payload, '\\\\' ) ) {
				$decoded = json_decode( str_replace( '\\\\', '\\', $payload ), true );
			}

			if ( null === $decoded ) {
				continue; // Not a record row (or damaged) - ignore it.
			}

			$rows[] = array(
				'label' => ( false !== $label_index && isset( $data[ $label_index ] ) ) ? (string) $data[ $label_index ] : '',
				'type'  => isset( $data[ $type_index ] ) ? (string) $data[ $type_index ] : '',
				'data'  => $decoded,
			);
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- php://temp is an in-memory stream, not a file.
		fclose( $handle );

		if ( empty( $rows ) ) {
			return new WP_Error( 'wcrb_import_no_rows', __( 'The file contains no records.', 'computer-repair-shop' ) );
		}

		return array( 'rows' => $rows );
	}

	/**
	 * Import parsed rows (one job).
	 *
	 * @param array  $rows Parsed records.
	 * @param string $mode 'sync' or 'skip'.
	 * @return array|WP_Error Result summary.
	 */
	public function import_rows( $rows, $mode = 'sync' ) {
		$mode = ( 'skip' === $mode ) ? 'skip' : 'sync';

		// Accept the array parse_csv() returns as well as its `rows` list.
		if ( is_array( $rows ) && isset( $rows['rows'] ) && is_array( $rows['rows'] ) ) {
			$rows = $rows['rows'];
		}

		// ---- Sanity checks ------------------------------------------------
		$job = null;
		foreach ( $rows as $row ) {
			if ( 'row' === $row['type'] && is_array( $row['data'] ) && isset( $row['data']['format'] ) ) {
				$job = $row['data'];
				break;
			}
		}

		if ( empty( $job ) || self::FORMAT !== $job['format'] ) {
			return new WP_Error( 'wcrb_import_not_job', __( 'No job was found in this file. Export the job from the Jobs (or Estimates) screen and try again.', 'computer-repair-shop' ) );
		}

		if ( empty( $job['record_type'] ) || ! in_array( $job['record_type'], array( 'rep_jobs', 'rep_estimates' ), true ) ) {
			return new WP_Error( 'wcrb_import_type', __( 'The file does not contain a job or an estimate.', 'computer-repair-shop' ) );
		}

		$context = array(
			'mode'        => $mode,
			'source_site' => ! empty( $job['source_site'] ) ? untrailingslashit( $job['source_site'] ) : '',
			'users'         => array(),
			'devices'       => array(),
			'service_map'   => array(),
			'part_map'      => array(),
			'product_map'   => array(),
			'service_by_title'  => array(),
			'part_by_title'     => array(),
			'product_by_title'  => array(),
			'files'         => 0,
			'warnings'      => array(),
		);

		$case = isset( $job['case_number'] ) && is_scalar( $job['case_number'] ) ? (string) $job['case_number'] : '';

		// ---- Existing record? ---------------------------------------------
		$existing_id = $this->find_by_case_number( $case, $rows, $job['record_type'] );

		if ( $existing_id && 'skip' === $mode ) {
			return array(
				'job_id'   => $existing_id,
				'case'     => $case,
				'status'   => 'skipped',
				'created'  => 0,
				'updated'  => 0,
				'skipped'  => 1,
				'files'    => 0,
				'sections' => array(),
				'warnings' => array( __( 'A job with this case number already exists and was left untouched.', 'computer-repair-shop' ) ),
			);
		}

		/*
		 * ---- Catalog first, so references can be remapped ----------------
		 * Older files referenced catalog records that were not bundled on their
		 * own: derive those from the item names and create everything in one go.
		 */
		$rows = $this->ensure_item_catalog_bundles( $rows );
		$this->import_catalog( $rows, $context );

		// ---- The record itself --------------------------------------------
		$customer_id = $this->import_customer( $job, $rows, $context );
		$technicians = $this->import_technicians( $job, $rows, $context );

		if ( $existing_id ) {
			$job_id = $existing_id;

			// Only replace an existing customer with a real one from the file.
			if ( $customer_id ) {
				update_post_meta( $job_id, '_customer', (int) $customer_id );
			}
			if ( ! empty( $technicians ) ) {
				update_post_meta( $job_id, '_technician', array_values( $technicians ) );
			}
			update_post_meta( $job_id, '_order_id', $job_id );

			/*
			 * A record left as a draft here (an earlier import, or a record that
			 * was never saved) takes the source status, so both installations
			 * agree. Published / pending / private records are left alone.
			 */
			$current = get_post( $job_id );
			if ( $current && 'draft' === $current->post_status ) {
				$source_status = $this->source_post_status( $job );

				if ( 'draft' !== $source_status ) {
					wp_update_post( array(
						'ID'          => $job_id,
						'post_status' => $source_status,
					) );
				}
			}
		} else {
			$job_id = $this->create_job_post( $job, $customer_id, $technicians, $context );
			if ( is_wp_error( $job_id ) ) {
				return $job_id;
			}
		}

		$context['job_id']   = $job_id;
		$context['customer'] = (int) $customer_id;

		$sections = array();

		// Statuses, the store and the numbering row are created before anything
		// else points at them.
		$this->import_statuses( $job, $context );

		// The exported device list decides which model rows the items point at,
		// so it is mapped before the items are written.
		$this->import_job_devices( $rows, $job_id, $context );

		// Devices attached to the job were written above; this adds the customer's
		// registered devices.
		$sections['devices']     = $this->count_rows( $rows, 'device' );
		$this->import_devices( $rows, $job_id, $context );
		$sections['items']       = $this->import_items( $rows, $job_id, $context );
		$sections['attachments'] = $this->import_attachments( $rows, $job_id, $context );

		// Everything the job holds as post meta.
		$this->import_meta_rows( $rows, $job_id, $context );
		$this->import_references( $job, $job_id, $context );

		$sections['history']      = $this->import_history( $rows, $job_id, $context );
		$sections['appointments'] = $this->import_appointments( $rows, $job_id, $context );
		$sections['payments']     = $this->import_payments( $rows, $job_id, $context );
		$sections['expenses']     = $this->import_expenses( $rows, $job_id, $context );
		$sections['notes']        = $this->import_notes( $rows, $job_id, $context );
		$sections['feedback']     = $this->import_feedback( $rows, $job_id, $context );

		// A new record must exist in the jobs numbering table.
		if ( 'rep_jobs' === get_post_type( $job_id ) && class_exists( 'WCRB_JOBS_MANAGER' ) ) {
			WCRB_JOBS_MANAGER::getInstance()->create_job( $job_id );
		}

		clean_post_cache( $job_id );

		return array(
			'job_id'   => $job_id,
			'case'     => $case,
			'status'   => $existing_id ? 'updated' : 'created',
			'created'  => $existing_id ? 0 : 1,
			'updated'  => $existing_id ? 1 : 0,
			'skipped'  => 0,
			'files'    => $context['files'],
			'sections' => $sections,
			'warnings' => array_values( array_unique( $context['warnings'] ) ),
		);
	}

	/**
	 * Existing job / estimate carrying the same case number.
	 *
	 * @param string $case    Case number from the file.
	 * @param array  $rows    All parsed rows (fallback when the file has no case field).
	 * @param string $type    record_type from the file.
	 * @return int
	 */
	public function find_by_case_number( $case, $rows = array(), $type = 'rep_jobs' ) {
		global $wpdb;

		$case = trim( (string) $case );

		if ( '' === $case ) {
			// Older files: the case number only lives in the meta rows.
			foreach ( $rows as $row ) {
				if ( 'meta' === $row['type'] && is_array( $row['data'] ) && isset( $row['data']['k'] ) && '_case_number' === $row['data']['k'] ) {
					$case = trim( (string) $row['data']['v'] );
					break;
				}
			}
			// The post title is the case number on every record this plugin creates.
			if ( '' === $case && ! empty( $rows[0] ) ) {
				foreach ( $rows as $row ) {
					if ( 'row' === $row['type'] && is_array( $row['data'] ) && ! empty( $row['data']['format'] ) ) {
						$case = trim( (string) ( isset( $row['data']['post']['title'] ) ? $row['data']['post']['title'] : '' ) );
						break;
					}
				}
			}
		}

		if ( '' === $case ) {
			return 0;
		}

		$post_id = $wpdb->get_var( $wpdb->prepare( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			"SELECT p.ID FROM {$wpdb->posts} p
			 INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_case_number'
			 WHERE m.meta_value = %s AND p.post_type IN ('rep_jobs','rep_estimates') AND p.post_status <> 'trash'
			 ORDER BY p.ID ASC LIMIT 1",
			$case
		) );

		if ( $post_id ) {
			return (int) $post_id;
		}

		// Legacy records whose case number (title) was never copied to meta.
		$post_id = $wpdb->get_var( $wpdb->prepare( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			"SELECT ID FROM {$wpdb->posts}
			 WHERE post_title = %s AND post_type IN ('rep_jobs','rep_estimates') AND post_status <> 'trash'
			 ORDER BY ID ASC LIMIT 1",
			$case
		) );

		return $post_id ? (int) $post_id : 0;
	}

	/**
	 * Recreate catalog records (users, device models, services, parts, products, terms).
	 */
	private function import_catalog( $rows, &$context ) {
		foreach ( $rows as $row ) {
			if ( 'row' !== $row['type'] || ! is_array( $row['data'] ) || empty( $row['data']['kind'] ) ) {
				continue;
			}

			$bundle = $row['data'];

			if ( 'term' === $bundle['kind'] ) {
				$this->ensure_term( $bundle );
				continue;
			}

			if ( ! in_array( $bundle['kind'], array( 'service', 'part', 'product', 'device' ), true ) ) {
				continue;
			}

			$new_id = $this->ensure_catalog_post( $bundle );
			if ( ! $new_id ) {
				continue;
			}

			$source_id = isset( $bundle['source_id'] ) ? (string) $bundle['source_id'] : '';
			$title     = isset( $bundle['title'] ) ? (string) $bundle['title'] : '';

			// The item rows reference the source IDs; map them to what was found.
			if ( 'device' === $bundle['kind'] ) {
				if ( '' !== $source_id ) {
					$context['devices'][ $source_id ] = (int) $new_id;
				}
				continue;
			}

			if ( '' !== $source_id ) {
				$context[ $bundle['kind'] . '_map' ][ $source_id ] = (int) $new_id;
			}
			if ( '' !== $title ) {
				$context[ $bundle['kind'] . '_by_title' ][ $title ] = (int) $new_id;
			}
		}
	}

	/**
	 * Find or create a catalog post (device model, service, part, product).
	 *
	 * @param array $bundle Exported catalog bundle.
	 * @return int
	 */
	private function ensure_catalog_post( $bundle ) {
		$type  = isset( $bundle['type'] ) ? $bundle['type'] : '';
		$title = isset( $bundle['title'] ) ? (string) $bundle['title'] : '';
		$sku   = isset( $bundle['sku'] ) ? (string) $bundle['sku'] : '';

		if ( ! $title || ! $type || ! post_type_exists( $type ) ) {
			return 0;
		}

		// 1. Same SKU.
		if ( '' !== $sku ) {
			$found = get_posts( array(
				'post_type'      => $type,
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => '_sku', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'     => $sku, // phpcs:ignore WordPress.DB.SlowDBQuery
			) );
			if ( ! empty( $found ) ) {
				return (int) $found[0];
			}
		}

		// 2. Same title.
		$found = get_posts( array(
			'post_type'      => $type,
			'post_status'    => 'any',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'title'          => $title,
		) );
		if ( ! empty( $found ) ) {
			$this->apply_post_meta( (int) $found[0], $bundle );
			$this->apply_terms( (int) $found[0], $bundle );
			return (int) $found[0];
		}

		// 3. Create it.
		$new_id = wp_insert_post( array(
			'post_type'    => $type,
			'post_title'   => $title,
			'post_content' => isset( $bundle['content'] ) ? $bundle['content'] : '',
			'post_status'  => ! empty( $bundle['status'] ) ? $bundle['status'] : 'publish',
			'post_author'  => get_current_user_id(),
		), true );

		if ( is_wp_error( $new_id ) || ! $new_id ) {
			return 0;
		}

		$this->apply_post_meta( (int) $new_id, $bundle );
		$this->apply_terms( (int) $new_id, $bundle );

		return (int) $new_id;
	}

	private function apply_post_meta( $post_id, $bundle ) {
		if ( empty( $bundle['meta'] ) || ! is_array( $bundle['meta'] ) ) {
			return;
		}

		foreach ( $bundle['meta'] as $key => $value ) {
			if ( false !== strpos( (string) $key, 'capabilities' ) || false !== strpos( (string) $key, 'user_level' ) ) {
				continue;
			}
			$existing = get_post_meta( $post_id, $key, true );
			if ( '' === $existing || null === $existing ) {
				update_post_meta( $post_id, $key, $value );
			}
		}
	}

	private function apply_terms( $post_id, $bundle ) {
		if ( empty( $bundle['terms'] ) || ! is_array( $bundle['terms'] ) ) {
			return;
		}

		foreach ( $bundle['terms'] as $taxonomy => $slugs ) {
			if ( ! taxonomy_exists( $taxonomy ) || empty( $slugs ) ) {
				continue;
			}
			$has = wp_get_object_terms( $post_id, $taxonomy, array( 'fields' => 'slugs' ) );
			if ( ! empty( $has ) ) {
				continue; // The existing record already carries its terms.
			}
			wp_set_object_terms( $post_id, array_map( 'strval', (array) $slugs ), $taxonomy, false );
		}
	}

	/**
	 * Recreate a taxonomy term when the destination does not have it.
	 */
	private function ensure_term( $bundle ) {
		$taxonomy = isset( $bundle['taxonomy'] ) ? $bundle['taxonomy'] : '';
		$slug     = isset( $bundle['slug'] ) ? $bundle['slug'] : '';

		if ( ! $taxonomy || ! $slug || ! taxonomy_exists( $taxonomy ) ) {
			return 0;
		}

		$existing = get_term_by( 'slug', $slug, $taxonomy );
		if ( $existing ) {
			return (int) $existing->term_id;
		}

		$created = wp_insert_term( isset( $bundle['name'] ) ? $bundle['name'] : $slug, $taxonomy, array(
			'slug'        => $slug,
			'description' => isset( $bundle['description'] ) ? $bundle['description'] : '',
		) );

		return is_wp_error( $created ) ? 0 : (int) $created['term_id'];
	}

	/**
	 * Post status an imported record must get: the one it had at the source.
	 *
	 * Inserting as a draft first would leave every imported job unpublished —
	 * `draft` is this plugin's "not started" state and several screens treat it
	 * as such — so the source status is applied straight away. A source record
	 * that has no status (or a status this post type does not accept) becomes
	 * `publish`, which is what a finished job is.
	 *
	 * @param array $job Job record from the file.
	 * @return string
	 */
	private function source_post_status( $job ) {
		$status = isset( $job['post']['status'] ) ? (string) $job['post']['status'] : '';

		// Trashed / auto-draft records are never carried over as they are.
		$allowed = array( 'publish', 'pending', 'private', 'future' );

		return in_array( $status, $allowed, true ) ? $status : 'publish';
	}

	/**
	 * Create the job / estimate post.
	 *
	 * @return int|WP_Error
	 */
	private function create_job_post( $job, $customer_id, $technicians, &$context ) {
		$post_data = array(
			'post_type'    => $job['record_type'],
			'post_status'  => $this->source_post_status( $job ),
			'post_author'  => get_current_user_id(),
			'post_title'   => ! empty( $job['case_number'] ) ? (string) $job['case_number'] : ( isset( $job['post']['title'] ) ? $job['post']['title'] : '' ),
			'post_content' => isset( $job['post']['content'] ) ? $job['post']['content'] : '',
			'post_excerpt' => isset( $job['post']['excerpt'] ) ? $job['post']['excerpt'] : '',
		);

		// Keep the original creation date so reports and sorting stay correct.
		if ( ! empty( $job['post']['date'] ) && '0000-00-00 00:00:00' !== $job['post']['date'] ) {
			$post_data['post_date'] = $job['post']['date'];
			$post_data['post_date_gmt'] = ( ! empty( $job['post']['date_gmt'] ) && '0000-00-00 00:00:00' !== $job['post']['date_gmt'] )
				? $job['post']['date_gmt']
				: get_gmt_from_date( $job['post']['date'] );
		}

		$new_id = wp_insert_post( $post_data, true );

		if ( is_wp_error( $new_id ) || ! $new_id ) {
			return new WP_Error( 'wcrb_import_insert', __( 'The job could not be created.', 'computer-repair-shop' ) );
		}

		$new_id = (int) $new_id;

		if ( $customer_id ) {
			update_post_meta( $new_id, '_customer', (int) $customer_id );
		}

		if ( ! empty( $technicians ) ) {
			update_post_meta( $new_id, '_technician', array_values( $technicians ) );
		}

		if ( ! empty( $job['case_number'] ) ) {
			update_post_meta( $new_id, '_case_number', (string) $job['case_number'] );
		}

		if ( ! empty( $context['store_id'] ) ) {
			update_post_meta( $new_id, '_store_id', (int) $context['store_id'] );
		}

		update_post_meta( $new_id, '_order_id', $new_id );
		update_post_meta( $new_id, '_can_review_it', 'YES' );

		return $new_id;
	}

	/**
	 * Customer of the job: matched by e-mail, login or phone, created otherwise.
	 *
	 * @return int User ID, 0 when the file has none.
	 */
	private function import_customer( $job, $rows, &$context ) {
		if ( empty( $job['customer'] ) ) {
			return 0;
		}

		$bundle = $this->find_user_bundle( $job['customer'], $rows );
		if ( ! $bundle ) {
			$context['warnings'][] = __( 'The customer record was missing from the file, so the job has no customer.', 'computer-repair-shop' );
			return 0;
		}

		return $this->import_user( $bundle, $context );
	}

	/**
	 * @return array<int,string> Technician user IDs (as strings, like the editor stores them).
	 */
	private function import_technicians( $job, $rows, &$context ) {
		$ids = array();

		// A job without technicians may still store some as a single value.
		$sources = isset( $job['technicians'] ) ? (array) $job['technicians'] : array();
		if ( empty( $sources ) ) {
			foreach ( $rows as $row ) {
				if ( 'meta' === $row['type'] && is_array( $row['data'] ) && isset( $row['data']['k'] ) && '_technician' === $row['data']['k'] ) {
					$value    = maybe_unserialize( $row['data']['v'] );
					$sources  = array_merge( $sources, (array) $value );
				}
			}
		}

		foreach ( $sources as $source_id ) {
			$bundle = $this->find_user_bundle( $source_id, $rows );
			if ( ! $bundle ) {
				continue;
			}

			$new_id = $this->import_user( $bundle, $context, true );
			if ( $new_id ) {
				$ids[] = (string) $new_id;
			}
		}

		return $ids;
	}

	private function find_user_bundle( $source_id, $rows ) {
		foreach ( $rows as $row ) {
			if ( 'row' !== $row['type'] || ! is_array( $row['data'] ) || empty( $row['data']['kind'] ) || 'user' !== $row['data']['kind'] ) {
				continue;
			}

			// The exporter writes the source user ID on the bundle.
			if ( isset( $row['data']['source_id'] ) && (int) $row['data']['source_id'] === (int) $source_id ) {
				return $row['data'];
			}
		}

		return null;
	}

	/**
	 * Create or update a user from its bundle.
	 *
	 * @return int User ID.
	 */
	private function import_user( $bundle, &$context, $staff = false ) {
		$email = isset( $bundle['email'] ) ? (string) $bundle['email'] : '';
		$login = isset( $bundle['login'] ) ? (string) $bundle['login'] : '';
		$phone = isset( $bundle['phone'] ) ? (string) $bundle['phone'] : '';

		$existing = false;

		if ( '' !== $email ) {
			$existing = get_user_by( 'email', $email );
		}

		if ( ! $existing && '' !== $login ) {
			$candidate = get_user_by( 'login', $login );
			// A login already owned by a different e-mail address is not our user.
			if ( $candidate && ( '' === $email || strtolower( (string) $candidate->user_email ) === strtolower( $email ) ) ) {
				$existing = $candidate;
			}
		}

		if ( ! $existing && '' !== $phone ) {
			$matches = get_users( array(
				'meta_key'   => 'billing_phone', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value' => $phone, // phpcs:ignore WordPress.DB.SlowDBQuery
				'number'     => 1,
			) );
			if ( ! empty( $matches ) ) {
				$existing = reset( $matches );
			}
		}

		if ( $existing ) {
			$user_id = (int) $existing->ID;
		} else {
			$user = isset( $bundle['user'] ) && is_array( $bundle['user'] ) ? $bundle['user'] : array();

			$new_login = $this->unique_login( $login, $email );
			$new_email = ( '' !== $email && ! email_exists( $email ) ) ? $email : $this->unique_email( $new_login );

			$user_id = wp_insert_user( array(
				'user_login'   => $new_login,
				'user_email'   => $new_email,
				// The file never carries a password: a random one is set and the
				// customer can use "forgot password" with the e-mail above.
				'user_pass'    => wp_generate_password( 24, true, true ),
				'display_name' => ! empty( $user['display_name'] ) ? $user['display_name'] : $new_login,
				'first_name'   => isset( $user['first_name'] ) ? $user['first_name'] : '',
				'last_name'    => isset( $user['last_name'] ) ? $user['last_name'] : '',
				'nickname'     => ! empty( $user['nickname'] ) ? $user['nickname'] : $new_login,
				'user_url'     => isset( $user['user_url'] ) ? $user['user_url'] : '',
				'description'  => isset( $user['description'] ) ? $user['description'] : '',
				'role'         => $this->pick_role( isset( $bundle['roles'] ) ? (array) $bundle['roles'] : array(), $staff ),
			) );

			if ( is_wp_error( $user_id ) || ! $user_id ) {
				$context['warnings'][] = sprintf( /* translators: %s: user login or email address */ /* translators: %s: user login or email address */ __( 'The user "%s" could not be created.', 'computer-repair-shop' ), $login ? $login : $email );
				return 0;
			}
		}

		// Details (address, phone, tax id, ...) always follow the file.
		if ( ! empty( $bundle['meta'] ) && is_array( $bundle['meta'] ) ) {
			foreach ( $bundle['meta'] as $key => $value ) {
				if ( false !== strpos( (string) $key, 'capabilities' ) || false !== strpos( (string) $key, 'user_level' ) || 'session_tokens' === $key ) {
					continue;
				}
				update_user_meta( (int) $user_id, $key, $value );
			}
		}

		return (int) $user_id;
	}

	private function pick_role( $roles, $staff = false ) {
		$allowed = array( 'customer', 'technician', 'store_manager', 'administrator', 'subscriber' );

		foreach ( (array) $roles as $role ) {
			if ( in_array( $role, $allowed, true ) ) {
				return $role;
			}
		}

		return $staff ? 'technician' : 'customer';
	}

	private function unique_login( $login, $email ) {
		$base = sanitize_user( (string) $login, true );

		if ( '' === $base && '' !== $email ) {
			$base = sanitize_user( strtok( $email, '@' ), true );
		}

		if ( '' === $base ) {
			$base = 'customer';
		}

		$candidate = $base;
		$i         = 2;

		while ( username_exists( $candidate ) ) {
			$candidate = $base . $i;
			$i++;
			if ( $i > 500 ) {
				$candidate = $base . wp_generate_password( 6, false, false );
				break;
			}
		}

		return $candidate;
	}

	private function unique_email( $login ) {
		$email = $login . '@imported.invalid';
		$i     = 2;

		while ( email_exists( $email ) ) {
			$email = $login . $i . '@imported.invalid';
			$i++;
		}

		return $email;
	}

	/**
	 * Recreate statuses, store and order row; applied only for a new record.
	 */
	private function import_statuses( $job, &$context ) {
		global $wpdb;

		// Job status.
		if ( ! empty( $job['job_status']['slug'] ) ) {
			$slug = (string) $job['job_status']['slug'];
			$row  = $wpdb->get_var( $wpdb->prepare( "SELECT status_id FROM {$wpdb->prefix}wc_cr_job_status WHERE status_slug = %s", $slug ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

			if ( ! $row ) {
				$definition = isset( $job['job_status']['row'] ) && is_array( $job['job_status']['row'] ) ? $job['job_status']['row'] : array();
				$table      = $wpdb->prefix . 'wc_cr_job_status';
				$columns    = $this->table_columns( $table );

				$insert = array(
					'status_name'        => isset( $definition['status_name'] ) ? $definition['status_name'] : ( isset( $job['job_status']['label'] ) ? $job['job_status']['label'] : $slug ),
					'status_slug'        => $slug,
					'status_description' => '',
					'status_status'      => 'active',
				);

				// NOT NULL columns without a default must receive something.
				foreach ( $columns as $column => $default ) {
					if ( 'status_id' === $column || isset( $insert[ $column ] ) ) {
						continue;
					}
					if ( isset( $definition[ $column ] ) ) {
						$insert[ $column ] = $definition[ $column ];
					} elseif ( '' === $default ) {
						$insert[ $column ] = '';
					}
				}

				$wpdb->insert( $table, $insert ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$context['warnings'][] = sprintf( /* translators: %s: job status slug */ /* translators: %s: job status slug */ __( 'Job status "%s" was created.', 'computer-repair-shop' ), $slug );
			}
		}

		// Payment status.
		if ( ! empty( $job['payment_status']['slug'] ) ) {
			$slug = (string) $job['payment_status']['slug'];
			$row  = $wpdb->get_var( $wpdb->prepare( "SELECT status_id FROM {$wpdb->prefix}wc_cr_payment_status WHERE status_slug = %s", $slug ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

			if ( ! $row ) {
				$definition = isset( $job['payment_status']['row'] ) && is_array( $job['payment_status']['row'] ) ? $job['payment_status']['row'] : array();
				$wpdb->insert( $wpdb->prefix . 'wc_cr_payment_status', array( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					'status_name'          => isset( $definition['status_name'] ) ? $definition['status_name'] : ( isset( $job['payment_status']['label'] ) ? $job['payment_status']['label'] : $slug ),
					'status_slug'          => $slug,
					'status_description'   => isset( $definition['status_description'] ) ? $definition['status_description'] : '',
					'status_email_message' => isset( $definition['status_email_message'] ) ? $definition['status_email_message'] : '',
					'status_status'        => isset( $definition['status_status'] ) ? $definition['status_status'] : 'active',
				) );
				$context['warnings'][] = sprintf( /* translators: %s: payment status slug */ /* translators: %s: payment status slug */ __( 'Payment status "%s" was created.', 'computer-repair-shop' ), $slug );
			}
		}

		// Store.
		$store = isset( $job['store'] ) ? $job['store'] : array();
		if ( ! empty( $store['id'] ) ) {
			$store_id = (int) $store['id'];

			if ( ! get_post( $store_id ) && ! empty( $store['name'] ) && post_type_exists( 'rep_store' ) ) {
				// Prefer an existing store with the same name over a duplicate.
				$same_name = get_posts( array(
					'post_type'      => 'rep_store',
					'post_status'    => 'any',
					'posts_per_page' => 1,
					'fields'         => 'ids',
					'title'          => $store['name'],
				) );

				if ( ! empty( $same_name ) ) {
					$store_id = (int) $same_name[0];
				} else {
					$new_store = wp_insert_post( array(
						'post_type'   => 'rep_store',
						'post_title'  => $store['name'],
						'post_status' => 'publish',
						'post_author' => get_current_user_id(),
					), true );

					if ( ! is_wp_error( $new_store ) && $new_store ) {
						$store_id = (int) $new_store;
						foreach ( (array) ( isset( $store['meta'] ) ? $store['meta'] : array() ) as $meta_key => $meta_value ) {
							update_post_meta( $store_id, $meta_key, $meta_value );
						}
					}
				}
			}

			if ( get_post( $store_id ) ) {
				$context['store_id'] = $store_id;
			}
		}
	}

	/**
	 * Build catalog bundles for item rows that reference a record the file did
	 * not carry (so an older/simplified export still imports completely).
	 *
	 * @param array $rows Parsed records.
	 * @return array
	 */
	private function ensure_item_catalog_bundles( $rows ) {
		$existing = array();

		foreach ( $rows as $row ) {
			if ( 'row' !== $row['type'] || ! is_array( $row['data'] ) || empty( $row['data']['kind'] ) ) {
				continue;
			}
			if ( isset( $row['data']['source_id'] ) ) {
				$existing[ $row['data']['kind'] . ':' . $row['data']['source_id'] ] = true;
			}
			if ( ! empty( $row['data']['title'] ) ) {
				$existing[ $row['data']['kind'] . ':name:' . $row['data']['title'] ] = true;
			}
		}

		$types = array(
			'services' => array( 'wc_service_id', 'service', 'rep_services' ),
			'parts'    => array( 'wc_part_id', 'part', 'rep_products' ),
			'products' => array( 'wc_product_id', 'product', 'product' ),
		);

		$added = array();

		foreach ( $rows as $row ) {
			if ( 'item' !== $row['type'] || ! is_array( $row['data'] ) || empty( $row['data']['type'] ) ) {
				continue;
			}

			$item = $row['data'];
			if ( ! isset( $types[ $item['type'] ] ) || empty( $item['name'] ) ) {
				continue;
			}

			list( $meta_key, $kind, $post_type ) = $types[ $item['type'] ];

			// Without a source ID the row still names the catalog record.
			$source_id = isset( $item['meta'][ $meta_key ] ) ? (string) $item['meta'][ $meta_key ] : '';
			$source_id = ( '' !== $source_id ) ? $source_id : 'name:' . $item['name'];

			if ( ! post_type_exists( $post_type ) ) {
				continue;
			}
			if ( isset( $existing[ $kind . ':' . $source_id ] ) || isset( $added[ $kind . ':' . $source_id ] ) ) {
				continue;
			}

			$rows[] = array(
				'label' => 'Items and Services',
				'type'  => 'row',
				'data'  => array(
					'kind'      => $kind,
					'source_id' => $source_id,
					'type'      => $post_type,
					'title'     => (string) $item['name'],
					'sku'       => '',
					'content'   => '',
					'status'    => 'publish',
					'meta'      => array(),
					'terms'     => array(),
				),
			);

			$added[ $kind . ':' . $source_id ] = true;
		}

		return $rows;
	}

	/**
	 * Post meta of the job: replay the file over what the destination has.
	 */
	private function import_meta_rows( $rows, $job_id, &$context ) {
		$count = 0;

		foreach ( $rows as $row ) {
			if ( 'meta' !== $row['type'] || ! is_array( $row['data'] ) || empty( $row['data']['k'] ) ) {
				continue;
			}

			$key = (string) $row['data']['k'];
			$val = isset( $row['data']['v'] ) ? $row['data']['v'] : '';

			if ( in_array( $key, self::$excluded_meta, true ) || in_array( $key, self::$section_meta, true ) ) {
				continue;
			}

			$excluded = false;
			foreach ( self::$excluded_meta_prefixes as $prefix ) {
				if ( 0 === strpos( $key, $prefix ) ) {
					$excluded = true;
					break;
				}
			}
			if ( $excluded ) {
				continue;
			}

			// Files referenced by absolute URL point at the source site.
			if ( is_string( $val ) && '' !== $val && $context['source_site'] && false !== strpos( $val, $context['source_site'] ) ) {
				$val = str_replace( $context['source_site'], untrailingslashit( home_url() ), $val );
			}

			// Serialized structures (evaluation rows, signatures...) may hold
			// device IDs; rewrite them for the records that were remapped.
			if ( is_array( $val ) || is_object( $val ) ) {
				$val = $this->remap_structure( $val, $context );
			}

			update_post_meta( $job_id, $key, $val );
			$count++;
		}

		return $count;
	}

	/**
	 * References the job keeps itself: devices and the jobs numbering row.
	 */
	private function import_references( $job, $job_id, &$context ) {
		global $wpdb;

		// The jobs table behind the displayed job number.
		$table  = $wpdb->prefix . 'wc_cr_jobs';
		$exists = $wpdb->get_var( $wpdb->prepare( "SELECT job_id FROM {$table} WHERE post_id = %d", $job_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		if ( ! $exists ) {
			$wpdb->insert( $table, array( 'post_id' => $job_id, 'created_at' => current_time( 'mysql' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			if ( $wpdb->insert_id ) {
				update_post_meta( $job_id, '_wcrb_job_id', (int) $wpdb->insert_id );
			}
		}
	}

	/**
	 * The devices attached to the job (`_wc_device_data`).
	 *
	 * Each exported row is matched to the destination model row, and the
	 * mapping is kept so line items bound to a device follow it.
	 *
	 * @return int Devices restored.
	 */
	private function import_job_devices( $rows, $job_id, &$context ) {
		$clean = array();

		// Model bundles that came with the file, by source ID (fallback below).
		$bundles = array();
		foreach ( $rows as $row ) {
			if ( 'row' === $row['type'] && is_array( $row['data'] ) && isset( $row['data']['kind'], $row['data']['source_id'] ) && 'device' === $row['data']['kind'] ) {
				$bundles[ (string) $row['data']['source_id'] ] = $row['data'];
			}
		}

		foreach ( $rows as $row ) {
			if ( 'device' !== $row['type'] || ! is_array( $row['data'] ) || empty( $row['data']['fields'] ) || ! is_array( $row['data']['fields'] ) ) {
				continue;
			}

			$device = $row['data']['fields'];
			$source = isset( $device['device_post_id'] ) ? (string) $device['device_post_id'] : '';

			if ( '' === $source || 'All' === $source ) {
				continue;
			}

			$new_device = $this->remap_device( $source, $context );

			/*
			 * The model row was not mapped (an export that did not carry it, or
			 * a model deleted at the source): recreate it from the bundle the
			 * file does have, so the device is never left pointing at a source
			 * ID. A bundle without a name is rebuilt from the device itself.
			 */
			if ( '' === $new_device ) {
				if ( isset( $bundles[ $source ] ) ) {
					$bundle = $bundles[ $source ];
				} else {
					$bundle = array(
						'kind'      => 'device',
						'source_id' => $source,
						'type'      => 'rep_devices',
						'title'     => sprintf(
							/* translators: %s: device model ID from the source site. */
							__( 'Imported device %s', 'computer-repair-shop' ),
							$source
						),
						'meta'      => array(),
						'terms'     => array(),
					);
				}

				$created = $this->ensure_catalog_post( $bundle );

				if ( $created ) {
					$context['devices'][ $source ] = (int) $created;
					$new_device                    = (string) $created;
				}
			}

			if ( '' === $new_device ) {
				// Nothing to point at: dropping the row is honest, keeping a
				// foreign ID would show a device that does not exist here.
				$context['warnings'][] = sprintf(
					/* translators: %s: device model ID from the source site. */
					__( 'A device (model #%s) could not be recreated on this site and was left off the job.', 'computer-repair-shop' ),
					$source
				);
				continue;
			}

			$device['device_post_id'] = $new_device;
			$clean[]                  = $device;
		}

		update_post_meta( $job_id, '_wc_device_data', $clean );

		return count( $clean );
	}

	/**
	 * Devices: the customer's registered device list.
	 */
	private function import_devices( $rows, $job_id, &$context ) {
		global $WCRB_MANAGE_DEVICES;

		if ( empty( $context['customer'] ) || ! $WCRB_MANAGE_DEVICES || ! method_exists( $WCRB_MANAGE_DEVICES, 'add_customer_device' ) ) {
			return;
		}

		foreach ( $rows as $row ) {
			if ( 'customer_device' !== $row['type'] || ! is_array( $row['data'] ) || empty( $row['data']['device_post_id'] ) ) {
				continue;
			}

			$device_post_id = $this->remap_device( (string) $row['data']['device_post_id'], $context );
			if ( '' === $device_post_id ) {
				continue;
			}

			$WCRB_MANAGE_DEVICES->add_customer_device(
				$device_post_id,
				isset( $row['data']['serial'] ) ? $row['data']['serial'] : '',
				isset( $row['data']['pin'] ) ? $row['data']['pin'] : '',
				(int) $context['customer'],
				isset( $row['data']['extra'] ) && is_array( $row['data']['extra'] ) ? $row['data']['extra'] : array()
			);
		}
	}

	/**
	 * Number of exported rows of a type (device rows are written by
	 * import_job_devices(), which also builds the ID mapping).
	 */
	private function count_rows( $rows, $type ) {
		$count = 0;
		foreach ( $rows as $row ) {
			if ( $type === $row['type'] ) {
				$count++;
			}
		}
		return $count;
	}

	/**
	 * Line items: update matching rows in place, add the rest.
	 */
	private function import_items( $rows, $job_id, &$context ) {
		global $wpdb;

		$items_table = $wpdb->prefix . 'wc_cr_order_items';
		$meta_table  = $wpdb->prefix . 'wc_cr_order_itemmeta';

		$current = $wpdb->get_results( $wpdb->prepare( "SELECT order_item_id, order_item_name, order_item_type FROM {$items_table} WHERE order_id = %d ORDER BY order_item_id ASC", $job_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		// Every row the job already has, matched on type + name, consumed once.
		$existing = array();
		foreach ( (array) $current as $item ) {
			$key = $item->order_item_type . '|' . $item->order_item_name;
			$existing[ $key ][] = (int) $item->order_item_id;
		}

		$kept     = array();
		$imported = 0;

		foreach ( $rows as $row ) {
			if ( 'item' !== $row['type'] || ! is_array( $row['data'] ) || empty( $row['data']['name'] ) ) {
				continue;
			}

			$item = $row['data'];
			$name = (string) $item['name'];
			$type = (string) ( isset( $item['type'] ) ? $item['type'] : 'services' );
			$meta = isset( $item['meta'] ) && is_array( $item['meta'] ) ? $item['meta'] : array();

			$meta = $this->remap_item_meta( $meta, $name, $context );

			$key = $type . '|' . $name;

			if ( ! empty( $existing[ $key ] ) ) {
				// Same row already here: refresh its meta, never duplicate it.
				$order_item_id          = array_shift( $existing[ $key ] );
				$kept[ $order_item_id ] = true;
				$wpdb->delete( $meta_table, array( 'order_item_id' => $order_item_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			} else {
				// A repeated name (the same part added twice) is a separate row.
				$wpdb->insert( $items_table, array( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					'order_item_name' => $name,
					'order_item_type' => $type,
					'order_id'        => $job_id,
				) );
				$order_item_id = (int) $wpdb->insert_id;

				// The next row with this name must not reuse this one.
				$existing[ $key ] = array();
			}

			if ( ! $order_item_id ) {
				continue;
			}

			$kept[ $order_item_id ] = true;

			foreach ( $meta as $meta_key => $meta_value ) {
				$wpdb->insert( $meta_table, array( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					'order_item_id' => $order_item_id,
					'meta_key'      => $meta_key,
					'meta_value'    => is_scalar( $meta_value ) ? (string) $meta_value : wp_json_encode( $meta_value ),
				) );
			}

			$imported++;
		}

		// Rows the file does not have were removed at the source: drop them here
		// so both installations show the same items.
		if ( ! empty( $current ) ) {
			foreach ( (array) $current as $item ) {
				if ( isset( $kept[ (int) $item->order_item_id ] ) ) {
					continue;
				}
				$wpdb->delete( $meta_table, array( 'order_item_id' => (int) $item->order_item_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->delete( $items_table, array( 'order_item_id' => (int) $item->order_item_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			}
		}

		return $imported;
	}

	/**
	 * Point an item's catalog / device references at destination IDs.
	 */
	private function remap_item_meta( $meta, $item_name, &$context ) {
		$references = array(
			'wc_service_id' => 'service',
			'wc_part_id'    => 'part',
			'wc_product_id' => 'product',
		);

		foreach ( $references as $key => $kind ) {
			if ( empty( $meta[ $key ] ) ) {
				continue;
			}

			$new_id = $this->remap_catalog( $kind, (string) $meta[ $key ], (string) $item_name, $context );

			// Not in the file: keep the reference only when it exists here.
			if ( ! $new_id && ! get_post( (int) $meta[ $key ] ) ) {
				unset( $meta[ $key ] );
				continue;
			}

			if ( $new_id ) {
				$meta[ $key ] = (string) $new_id;
			}
		}

		foreach ( array( 'wc_service_device', 'wc_part_device', 'wc_product_device', 'wc_extra_device' ) as $key ) {
			if ( empty( $meta[ $key ] ) ) {
				continue;
			}
			$parts    = explode( '_', (string) $meta[ $key ], 2 );
			$parts[0] = $this->remap_device( $parts[0], $context );

			// The device is gone: an item cannot stay bound to it.
			if ( '' === $parts[0] ) {
				unset( $meta[ $key ] );
				continue;
			}

			$meta[ $key ] = implode( '_', $parts );
		}

		return $meta;
	}

	private function remap_device( $source_id, &$context ) {
		$source_id = (string) $source_id;

		if ( isset( $context['devices'][ $source_id ] ) ) {
			return (string) $context['devices'][ $source_id ];
		}

		// Placeholder rows ("0") carry no model at all.
		if ( '' === $source_id || '0' === $source_id ) {
			return '';
		}

		/*
		 * Last resort: the model row itself was not in the file (an older
		 * export, or a record deleted at the source). Recreate it from the
		 * device row we are holding, so the job never ends up pointing at an
		 * ID that only exists on the source site.
		 */
		$post = get_post( (int) $source_id );
		if ( $post && in_array( $post->post_type, array( 'rep_devices', 'rep_devices_other', 'product' ), true ) ) {
			return $source_id;
		}

		return '';
	}

	/**
	 * Destination ID of an exported catalog record (0 when it is unknown).
	 */
	private function remap_catalog( $kind, $source_id, $title, &$context ) {
		$source_id = (string) $source_id;

		if ( isset( $context[ $kind . '_map' ][ $source_id ] ) ) {
			return (int) $context[ $kind . '_map' ][ $source_id ];
		}

		if ( '' !== $title && isset( $context[ $kind . '_by_title' ][ $title ] ) ) {
			return (int) $context[ $kind . '_by_title' ][ $title ];
		}

		return 0;
	}

	private function remap_structure( $value, &$context ) {
		if ( is_object( $value ) ) {
			$value = (array) $value;
		}

		if ( ! is_array( $value ) ) {
			return $value;
		}

		foreach ( $value as $key => $item ) {
			$value[ $key ] = $this->remap_structure( $item, $context );
		}

		return $value;
	}

	/**
	 * Attachments: copy each file, or keep its origin URL when that fails.
	 */
	private function import_attachments( $rows, $job_id, &$context ) {
		$existing = get_post_meta( $job_id, 'wc_job_extra_items', true );
		$existing = is_string( $existing ) ? @unserialize( $existing, array( 'allowed_classes' => false ) ) : $existing; // phpcs:ignore
		$existing = is_array( $existing ) ? array_values( $existing ) : array();

		$imported = 0;

		foreach ( $rows as $row ) {
			if ( 'extra_item' !== $row['type'] || ! is_array( $row['data'] ) ) {
				continue;
			}

			$item       = $row['data'];
			$type       = isset( $item['type'] ) ? (string) $item['type'] : '';
			$source_url = isset( $item['detail'] ) ? (string) $item['detail'] : '';

			/*
			 * A file already copied by an earlier import keeps its local copy:
			 * the record is the same even though its URL changed.
			 */
			$duplicate = false;
			foreach ( $existing as $saved ) {
				if ( ! is_array( $saved ) ) {
					continue;
				}
				if ( (string) ( isset( $saved['label'] ) ? $saved['label'] : '' ) === (string) ( isset( $item['label'] ) ? $item['label'] : '' )
					&& (string) ( isset( $saved['imported_from'] ) ? $saved['imported_from'] : ( isset( $saved['detail'] ) ? $saved['detail'] : '' ) ) === $source_url ) {
					$duplicate = true;
					break;
				}
			}

			if ( $duplicate ) {
				continue;
			}

			if ( '' !== $source_url && in_array( $type, array( 'file', 'signature' ), true ) ) {
				$item['detail'] = $this->import_attachment_file( $source_url, $job_id, $context );

				if ( $item['detail'] !== $source_url ) {
					// Remember what this copy came from, to keep re-imports idempotent.
					$item['imported_from'] = $source_url;
				}
			}

			$existing[] = $item;
			$imported++;
		}

		update_post_meta( $job_id, 'wc_job_extra_items', serialize( $existing ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions

		return $imported;
	}

	/**
	 * Copy a file from the source site into this site's media library.
	 *
	 * @return string Local URL, or the original URL when the file cannot be copied.
	 */
	private function import_attachment_file( $url, $job_id, &$context ) {
		$url = trim( $url );

		if ( '' === $url || ! preg_match( '#^https?://#i', $url ) ) {
			return $url;
		}

		// Already local (e.g. re-importing a backup of this same site).
		$attachment_id = attachment_url_to_postid( $url );
		if ( $attachment_id ) {
			return wp_get_attachment_url( $attachment_id );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$tmp = download_url( $url, 30 );

		if ( is_wp_error( $tmp ) ) {
			$context['warnings'][] = sprintf(
				/* translators: %s: file URL. */
				__( 'A file could not be downloaded, so its original link was kept (%s).', 'computer-repair-shop' ),
				$url
			);
			return $url;
		}

		if ( filesize( $tmp ) > self::MAX_FILE_BYTES ) {
			wp_delete_file( $tmp );
			$context['warnings'][] = sprintf(
				/* translators: %s: file URL. */
				__( 'A file was too large to copy, so its original link was kept (%s).', 'computer-repair-shop' ),
				$url
			);
			return $url;
		}

		$name = basename( (string) wp_parse_url( $url, PHP_URL_PATH ) );
		if ( '' === $name ) {
			$name = 'attachment';
		}

		$file = array(
			'name'     => sanitize_file_name( $name ),
			'tmp_name' => $tmp,
		);

		$new_id = media_handle_sideload( $file, $job_id, __( 'Imported job file', 'computer-repair-shop' ) );

		if ( is_wp_error( $new_id ) ) {
			wp_delete_file( $tmp );
			$context['warnings'][] = sprintf(
				/* translators: %s: file URL. */
				__( 'A file could not be saved, so its original link was kept (%s).', 'computer-repair-shop' ),
				$url
			);
			return $url;
		}

		$context['files']++;

		return wp_get_attachment_url( $new_id );
	}

	private function import_history( $rows, $job_id, &$context ) {
		global $wpdb;

		$table = $wpdb->prefix . 'wc_cr_job_history';

		// The full row is the identity: a hash alone would miss rows an older
		// file fingerprinted differently and add them twice.
		$existing = array();
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT datetime, name, type, field, change_detail FROM {$table} WHERE job_id = %d", $job_id ) ) as $saved ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$existing[ $this->history_key( $saved->datetime, $saved->name, $saved->type, $saved->field, $saved->change_detail ) ] = true;
		}

		$imported = 0;

		foreach ( $rows as $row ) {
			if ( 'line' !== $row['type'] || ! is_array( $row['data'] ) || empty( $row['data']['name'] ) ) {
				continue;
			}

			$line = $row['data'];

			$key = $this->history_key(
				isset( $line['datetime'] ) ? $line['datetime'] : '',
				$line['name'],
				isset( $line['type'] ) ? $line['type'] : '',
				isset( $line['field'] ) ? $line['field'] : '',
				isset( $line['change_detail'] ) ? $line['change_detail'] : ''
			);

			if ( isset( $existing[ $key ] ) ) {
				continue;
			}

			$wpdb->insert( $table, array( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				'datetime'      => ! empty( $line['datetime'] ) ? $line['datetime'] : current_time( 'mysql' ),
				'job_id'        => $job_id,
				'name'          => $line['name'],
				'type'          => ! empty( $line['type'] ) ? $line['type'] : 'private',
				'field'         => isset( $line['field'] ) ? $line['field'] : '',
				'change_detail' => isset( $line['change_detail'] ) ? $line['change_detail'] : '',
				'user_id'       => ! empty( $line['user_id'] ) ? (int) $line['user_id'] : get_current_user_id(),
			) );

			$existing[ $key ] = true;
			$imported++;
		}

		return $imported;
	}

	/**
	 * Identity of one history row (no hashing, so older files match too).
	 */
	private function history_key( $datetime, $name, $type, $field, $change_detail ) {
		return (string) $datetime . "\x1F" . (string) $name . "\x1F" . (string) $type . "\x1F" . (string) $field . "\x1F" . (string) $change_detail;
	}

	private function import_appointments( $rows, $job_id, &$context ) {
		global $wpdb;

		$table = $wpdb->prefix . 'wc_cr_appointments';

		$seen = array();
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT appointment_number, appointment_date, appointment_time, appointment_type FROM {$table} WHERE job_id = %d", $job_id ) ) as $appointment ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$seen[ $this->fingerprint( array( $appointment->appointment_number, $appointment->appointment_date, $appointment->appointment_time, $appointment->appointment_type ) ) ] = true;
		}

		$columns  = $this->table_columns( $table );
		$imported = 0;

		foreach ( $rows as $row ) {
			if ( 'line' !== $row['type'] || ! is_array( $row['data'] )
				|| ! isset( $row['data']['appointment_date'], $row['data']['appointment_time'], $row['data']['appointment_type'] ) ) {
				continue;
			}

			$line = $row['data'];
			$fp   = ! empty( $line['fingerprint'] ) ? $line['fingerprint'] : $this->fingerprint( array(
				isset( $line['appointment_number'] ) ? $line['appointment_number'] : '',
				$line['appointment_date'],
				isset( $line['appointment_time'] ) ? $line['appointment_time'] : '',
				isset( $line['appointment_type'] ) ? $line['appointment_type'] : '',
			) );

			if ( isset( $seen[ $fp ] ) ) {
				continue;
			}

			$insert = array();
			foreach ( array_keys( $columns ) as $column ) {
				if ( 'appointment_id' === $column ) {
					continue;
				}
				if ( array_key_exists( $column, $line ) && null !== $line[ $column ] ) {
					$insert[ $column ] = $line[ $column ];
				}
			}

			$insert['job_id']      = $job_id;
			$insert['customer_id'] = ! empty( $context['customer'] ) ? (int) $context['customer'] : 0;

			// Technician and author point at users that may not exist here.
			if ( ! empty( $insert['technician_id'] ) && ! get_userdata( (int) $insert['technician_id'] ) ) {
				$insert['technician_id'] = null;
			}
			if ( ! empty( $insert['created_by'] ) && ! get_userdata( (int) $insert['created_by'] ) ) {
				$insert['created_by'] = get_current_user_id();
			}

			// `appointment_number` is unique across the table.
			if ( ! empty( $insert['appointment_number'] ) ) {
				$taken = $wpdb->get_var( $wpdb->prepare( "SELECT appointment_id FROM {$table} WHERE appointment_number = %s", $insert['appointment_number'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				if ( $taken ) {
					unset( $insert['appointment_number'] );
					$manager = function_exists( 'WC_CR_APPOINTMENTS_MANAGEMENT' ) ? WC_CR_APPOINTMENTS_MANAGEMENT() : null;
					if ( $manager && method_exists( $manager, 'generate_appointment_number' ) ) {
						$insert['appointment_number'] = $manager->generate_appointment_number();
					}
				}
			}

			$wpdb->insert( $table, $insert ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

			$seen[ $fp ] = true;
			$imported++;
		}

		return $imported;
	}

	private function import_payments( $rows, $job_id, &$context ) {
		global $wpdb;

		$table = $wpdb->prefix . 'wc_cr_payments';

		/*
		 * Fingerprints alone are fragile: an older file (or a float rounded by
		 * MySQL) would not match and the payment would be added twice. The raw
		 * amount + date + method + note is the real identity, so both are kept.
		 */
		$seen   = array();
		$amounts = array();
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT date, method, transaction_id, amount, note FROM {$table} WHERE order_id = %d", $job_id ) ) as $payment ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$seen[ $this->fingerprint( array( $payment->date, $payment->method, $payment->transaction_id, $payment->amount, $payment->note ) ) ] = true;
			$amounts[ $payment->date . '|' . round( (float) $payment->amount, 2 ) . '|' . $payment->method . '|' . $payment->note ] = true;
		}

		$imported = 0;

		foreach ( $rows as $row ) {
			// A payment row always carries its date and method; the overview
			// rows of the file do not, and must never be read as payments.
			if ( 'line' !== $row['type'] || ! is_array( $row['data'] )
				|| ! isset( $row['data']['amount'], $row['data']['date'], $row['data']['method'] )
				|| ! isset( $row['data']['payment_status'] ) ) {
				continue;
			}

			$line = $row['data'];
			$fp   = ! empty( $line['fingerprint'] ) ? $line['fingerprint'] : $this->fingerprint( array(
				isset( $line['date'] ) ? $line['date'] : '',
				isset( $line['method'] ) ? $line['method'] : '',
				isset( $line['transaction_id'] ) ? $line['transaction_id'] : '',
				$line['amount'],
				isset( $line['note'] ) ? $line['note'] : '',
			) );

			$raw = ( isset( $line['date'] ) ? $line['date'] : '' ) . '|' . round( (float) $line['amount'], 2 ) . '|'
				. ( isset( $line['method'] ) ? $line['method'] : '' ) . '|' . ( isset( $line['note'] ) ? $line['note'] : '' );

			if ( isset( $seen[ $fp ] ) || isset( $amounts[ $raw ] ) ) {
				continue;
			}

			$receiver = ! empty( $line['receiver_id'] ) ? (int) $line['receiver_id'] : 0;
			if ( ! get_userdata( $receiver ) ) {
				$receiver = get_current_user_id();
			}

			$wpdb->insert( $table, array( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				'date'           => ! empty( $line['date'] ) ? $line['date'] : current_time( 'mysql' ),
				'order_id'       => $job_id,
				'receiver_id'    => $receiver,
				'method'         => ! empty( $line['method'] ) ? $line['method'] : 'cash',
				'identifier'     => isset( $line['identifier'] ) ? $line['identifier'] : '',
				'transaction_id' => isset( $line['transaction_id'] ) ? $line['transaction_id'] : '',
				'payment_status' => ! empty( $line['payment_status'] ) ? $line['payment_status'] : 'nostatus',
				'note'           => isset( $line['note'] ) ? $line['note'] : '',
				'amount'         => (float) $line['amount'],
				'discount'       => isset( $line['discount'] ) ? (float) $line['discount'] : 0,
				'currency'       => ! empty( $line['currency'] ) ? $line['currency'] : get_option( 'woocommerce_currency', 'USD' ),
				'status'         => ! empty( $line['status'] ) ? $line['status'] : 'active',
				'woo_orders'     => isset( $line['woo_orders'] ) ? $line['woo_orders'] : '',
			) );

			$this->ensure_payment_method( isset( $line['method'] ) ? (string) $line['method'] : '' );

			$seen[ $fp ]      = true;
			$amounts[ $raw ] = true;
			$imported++;
		}

		return $imported;
	}

	/**
	 * Keep a custom payment method usable on the destination.
	 *
	 * The payment-method list is cached per request (and the cache is filled
	 * before the import starts), so it can never be used to decide whether a
	 * slug exists. Ask the table directly instead, and treat an existing row
	 * — active or not — as "already there": `method_slug` is UNIQUE.
	 */
	private function ensure_payment_method( $slug ) {
		global $wpdb;

		$slug = sanitize_key( (string) $slug );

		if ( '' === $slug ) {
			return;
		}

		// Built-in methods are never stored: nothing to add.
		global $PAYMENT_STATUS_OBJ;
		if ( $PAYMENT_STATUS_OBJ && method_exists( $PAYMENT_STATUS_OBJ, 'wcrb_is_builtin_payment_method' ) && $PAYMENT_STATUS_OBJ->wcrb_is_builtin_payment_method( $slug ) ) {
			return;
		}

		$table = $wpdb->prefix . 'wc_cr_payment_methods';
		if ( ! $this->table_exists( $table ) ) {
			return;
		}

		$exists = $wpdb->get_var( $wpdb->prepare( "SELECT method_id FROM {$table} WHERE method_slug = %s LIMIT 1", $slug ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		if ( $exists ) {
			return;
		}

		// Reserve the slug for this request so a repeated payment row cannot
		// race a second insert (and a failed insert is not retried per payment).
		static $attempted = array();
		if ( isset( $attempted[ $slug ] ) ) {
			return;
		}
		$attempted[ $slug ] = true;

		$wpdb->insert( $table, array( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			'method_name'        => ucwords( str_replace( array( '-', '_' ), ' ', $slug ) ),
			'method_slug'        => $slug,
			'method_description' => __( 'Imported from another installation', 'computer-repair-shop' ),
			'method_type'        => 'onsite',
			'method_status'      => 'active',
		) );
	}

	private function import_expenses( $rows, $job_id, &$context ) {
		global $wpdb;

		$table = $wpdb->prefix . 'wc_cr_expenses';
		if ( ! $this->table_exists( $table ) ) {
			return 0;
		}

		$columns  = $this->table_columns( $table );
		$imported = 0;

		foreach ( $rows as $row ) {
			// An expense always has its number and a date.
			if ( 'line' !== $row['type'] || ! is_array( $row['data'] )
				|| empty( $row['data']['expense_number'] ) || empty( $row['data']['expense_date'] ) ) {
				continue;
			}

			$line = $row['data'];

			$category_id = 0;
			if ( ! empty( $line['category_definition'] ) && is_array( $line['category_definition'] ) ) {
				$category_id = $this->ensure_expense_category( $line['category_definition'] );
			} elseif ( ! empty( $line['category_id'] ) ) {
				$category_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT category_id FROM {$wpdb->prefix}wc_cr_expense_categories WHERE category_id = %d", $line['category_id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			}

			// Never store an expense without a category: the expenses screen
			// groups by it and would lose the row.
			if ( ! $category_id ) {
				$category_id = $this->ensure_expense_category( array( 'category_name' => __( 'General', 'computer-repair-shop' ) ) );
			}

			if ( ! $category_id ) {
				$context['warnings'][] = sprintf(
					/* translators: %s: expense number. */
					__( 'Expense %s was skipped: no expense category is available on this site.', 'computer-repair-shop' ),
					$line['expense_number']
				);
				continue;
			}

			$insert = array();
			foreach ( array_keys( $columns ) as $column ) {
				if ( 'expense_id' === $column || 'created_at' === $column || 'updated_at' === $column ) {
					continue;
				}
				if ( array_key_exists( $column, $line ) && null !== $line[ $column ] ) {
					$insert[ $column ] = $line[ $column ];
				}
			}

			$insert['job_id']      = $job_id;
			$insert['category_id'] = $category_id;

			$exists = $wpdb->get_var( $wpdb->prepare( "SELECT expense_id FROM {$table} WHERE expense_number = %s", $insert['expense_number'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

			if ( $exists ) {
				$wpdb->update( $table, $insert, array( 'expense_id' => (int) $exists ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			} else {
				$insert['created_by'] = get_current_user_id();
				$wpdb->insert( $table, $insert ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			}

			$imported++;
		}

		return $imported;
	}

	private function ensure_expense_category( $definition ) {
		global $wpdb;

		$table = $wpdb->prefix . 'wc_cr_expense_categories';

		// A site without the expense tables cannot take the row.
		if ( ! $this->table_exists( $table ) ) {
			return 0;
		}

		$name = ! empty( $definition['category_name'] ) ? (string) $definition['category_name'] : __( 'General', 'computer-repair-shop' );

		$existing = $wpdb->get_var( $wpdb->prepare( "SELECT category_id FROM {$table} WHERE category_name = %s LIMIT 1", $name ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( $existing ) {
			return (int) $existing;
		}

		$row = array( 'category_name' => $name, 'created_by' => get_current_user_id() );

		foreach ( array_keys( $this->table_columns( $table ) ) as $column ) {
			if ( in_array( $column, array( 'category_id', 'created_at', 'updated_at', 'created_by', 'category_name' ), true ) ) {
				continue;
			}
			if ( array_key_exists( $column, $definition ) && null !== $definition[ $column ] ) {
				$row[ $column ] = $definition[ $column ];
			}
		}

		$inserted = $wpdb->insert( $table, $row ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		return $inserted ? (int) $wpdb->insert_id : 0;
	}

	private function import_notes( $rows, $job_id, &$context ) {
		$existing = get_post_meta( $job_id, '_wcrb_job_notes', true );
		$existing = is_array( $existing ) ? array_values( $existing ) : array();

		$seen = array();
		foreach ( $existing as $note ) {
			if ( is_array( $note ) && isset( $note['note'] ) ) {
				$seen[ $this->fingerprint( array( isset( $note['time'] ) ? $note['time'] : '', $note['note'] ) ) ] = true;
			}
		}

		$imported = 0;

		foreach ( $rows as $row ) {
			// A staff note is {note, time, user_id}; the overview rows are not.
			if ( 'line' !== $row['type'] || ! is_array( $row['data'] )
				|| ! isset( $row['data']['note'], $row['data']['time'], $row['data']['user_id'] ) ) {
				continue;
			}

			$note = $row['data'];
			$fp   = $this->fingerprint( array( isset( $note['time'] ) ? $note['time'] : '', $note['note'] ) );

			if ( isset( $seen[ $fp ] ) ) {
				continue;
			}

			$user_id = ! empty( $note['user_id'] ) ? (int) $note['user_id'] : 0;
			if ( ! get_userdata( $user_id ) ) {
				$user_id = get_current_user_id();
			}

			$note['user_id'] = $user_id;
			$note['time']    = ! empty( $note['time'] ) ? $note['time'] : current_time( 'mysql' );

			$existing[] = $note;
			$seen[ $fp ] = true;
			$imported++;
		}

		update_post_meta( $job_id, '_wcrb_job_notes', $existing );

		return $imported;
	}

	/**
	 * Feedback: the review record and the request log.
	 */
	private function import_feedback( $rows, $job_id, &$context ) {
		global $wpdb;

		$imported = 0;

		foreach ( $rows as $row ) {
			if ( ! is_array( $row['data'] ) ) {
				continue;
			}

			if ( 'review' === $row['type'] ) {
				$review  = $row['data'];
				$current = (int) get_post_meta( $job_id, '_review_id', true );

				// Same feedback already here: leave it alone.
				$fp = ! empty( $review['fingerprint'] ) ? $review['fingerprint'] : '';
				if ( $current && get_post( $current ) && $fp ) {
					$current_fp = $this->fingerprint( array(
						get_post_meta( $current, '_review_rating', true ),
						get_post_meta( $current, '_review_feedback', true ),
					) );
					if ( $current_fp === $fp ) {
						continue;
					}
				}

				$review_post = array(
					'post_type'    => 'rep_reviews',
					'post_title'   => ! empty( $review['title'] ) ? $review['title'] : get_the_title( $job_id ),
					'post_content' => isset( $review['content'] ) ? $review['content'] : '',
					'post_status'  => 'publish',
					'post_author'  => get_current_user_id(),
				);

				if ( $current && get_post( $current ) ) {
					$review_post['ID'] = $current;
					$review_id         = wp_update_post( $review_post, true );
				} else {
					$review_id = wp_insert_post( $review_post, true );
				}

				if ( is_wp_error( $review_id ) || ! $review_id ) {
					continue;
				}

				update_post_meta( $review_id, '_job_id', $job_id );
				update_post_meta( $review_id, '_review_rating', isset( $review['rating'] ) ? $review['rating'] : '' );
				update_post_meta( $review_id, '_review_feedback', isset( $review['feedback'] ) ? $review['feedback'] : '' );
				update_post_meta( $review_id, '_visibility', ! empty( $review['visibility'] ) ? $review['visibility'] : 'private' );
				update_post_meta( $job_id, '_review_id', (int) $review_id );

				$imported++;
				continue;
			}

			if ( 'log' === $row['type'] ) {
				$table = $wpdb->prefix . 'wc_cr_feedback_log';
				if ( ! $this->table_exists( $table ) ) {
					continue;
				}

				$line = $row['data'];
				$fp   = ! empty( $line['fingerprint'] ) ? $line['fingerprint'] : '';

				$seen = false;
				foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT datetime, type, email_to, sms_to, action FROM {$table} WHERE job_id = %d", $job_id ) ) as $log ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					if ( $this->fingerprint( array( $log->datetime, $log->type, $log->email_to, $log->sms_to, $log->action ) ) === $fp ) {
						$seen = true;
						break;
					}
				}

				if ( $seen ) {
					continue;
				}

				$insert = array();
				foreach ( array_keys( $this->table_columns( $table ) ) as $column ) {
					if ( 'log_id' === $column ) {
						continue;
					}
					if ( array_key_exists( $column, $line ) && null !== $line[ $column ] ) {
						$insert[ $column ] = $line[ $column ];
					}
				}
				$insert['job_id'] = $job_id;

				$wpdb->insert( $table, $insert ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$imported++;
			}
		}

		return $imported;
	}

	/* ---------------------------------------------------------------------
	 * small helpers
	 * ------------------------------------------------------------------ */

	/**
	 * Column names (and defaults) of a table, cached per request.
	 */
	private function table_columns( $table ) {
		global $wpdb;

		static $cache = array();

		if ( isset( $cache[ $table ] ) ) {
			return $cache[ $table ];
		}

		$columns = array();
		$rows    = $wpdb->get_results( "SHOW COLUMNS FROM `{$table}`" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		foreach ( (array) $rows as $row ) {
			$default = $row->Default;
			// Only columns that accept an empty value can be filled blind.
			if ( null === $default && 'NO' === $row->Null && preg_match( '/^(varchar|char|text|longtext|mediumtext|tinytext|enum)/i', $row->Type ) ) {
				$default = '';
			}
			$columns[ $row->Field ] = $default;
		}

		$cache[ $table ] = $columns;

		return $columns;
	}

	private function table_exists( $table ) {
		global $wpdb;

		static $cache = array();

		if ( ! isset( $cache[ $table ] ) ) {
			$cache[ $table ] = ( $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}

		return $cache[ $table ];
	}
}
