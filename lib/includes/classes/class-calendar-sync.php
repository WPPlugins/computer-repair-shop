<?php
/**
 * Automatic Calendar Sync
 *
 * Pushes appointments, jobs and estimates to the store owner's external
 * calendar automatically, with no download or import step.
 *
 * A row in {prefix}wc_cr_calendar_sync records which remote event belongs to
 * which local record, so updates modify the existing event instead of
 * creating duplicates and deletes remove it again.
 *
 * @package computer-repair-shop
 * @version 1.0
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WCRB_CALENDAR_SYNC' ) ) :

class WCRB_CALENDAR_SYNC {

	const CRON_HOOK = 'wcrb_calendar_sync_cron';

	private static $instance = NULL;

	/**
	 * Cached Pro state - wc_rs_license_state() performs a network check, so it
	 * must never be called inside a loop.
	 */
	private $is_pro = NULL;

	static public function getInstance() {
		if ( self::$instance === NULL ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	function __construct() {
		// Safety-net sweep plus the immediate push hooks.
		add_action( self::CRON_HOOK, array( $this, 'run_scheduled_sync' ) );
		add_action( 'admin_init', array( $this, 'ensure_cron' ) );

		add_filter( 'cron_schedules', array( $this, 'add_cron_interval' ) );

		// Appointments.
		add_action( 'wcrb_appointment_created', array( $this, 'sync_appointment_created' ), 20, 2 );
		add_action( 'wcrb_appointment_status_changed', array( $this, 'sync_appointment_changed' ), 10, 2 );

		// Jobs and estimates.
		add_action( 'save_post_rep_jobs', array( $this, 'sync_post_changed' ), 20, 3 );
		add_action( 'save_post_rep_estimates', array( $this, 'sync_post_changed' ), 20, 3 );
		add_action( 'before_delete_post', array( $this, 'sync_post_deleted' ), 10, 1 );
		add_action( 'trashed_post', array( $this, 'sync_post_deleted' ), 10, 1 );
	}

	/* ---------------------------------------------------------------------
	 * Pro gating
	 * ------------------------------------------------------------------ */

	function is_pro() {
		if ( NULL === $this->is_pro ) {
			$this->is_pro = ( function_exists( 'wc_rs_license_state' ) && wc_rs_license_state() );
		}

		return (bool) $this->is_pro;
	}

	/* ---------------------------------------------------------------------
	 * Settings
	 * ------------------------------------------------------------------ */

	function is_enabled() {
		return ( $this->is_pro() && get_option( 'wcrb_calendar_sync_enabled' ) === 'on' );
	}

	/**
	 * Which providers are enabled and configured.
	 */
	function get_active_provider() {
		$provider = get_option( 'wcrb_calendar_sync_provider', '' );

		if ( empty( $provider ) ) {
			return '';
		}

		switch ( $provider ) {
			case 'apple':
				$caldav = WCRB_CALDAV_PROVIDER::getInstance();
				return $caldav->is_configured() ? 'apple' : '';

			case 'google':
				$google = WCRB_GOOGLE_PROVIDER::getInstance();
				return $google->is_configured() ? 'google' : '';

			case 'outlook':
				$outlook = WCRB_OUTLOOK_PROVIDER::getInstance();
				return $outlook->is_configured() ? 'outlook' : '';
		}

		return '';
	}

	/**
	 * Calendar id / url used for the active provider.
	 */
	function get_active_calendar_id() {
		$provider = get_option( 'wcrb_calendar_sync_provider', '' );

		if ( 'apple' === $provider ) {
			return (string) get_option( 'wcrb_calendar_apple_calendar_url', '' );
		}

		if ( 'google' === $provider ) {
			return (string) get_option( 'wcrb_calendar_google_calendar_id', '' );
		}

		if ( 'outlook' === $provider ) {
			return (string) get_option( 'wcrb_calendar_outlook_calendar_id', '' );
		}

		return '';
	}

	/**
	 * Which sources are switched on.
	 */
	function get_enabled_sources() {
		$sources = array();

		foreach ( array( 'appointment', 'job', 'estimate' ) as $source ) {
			if ( get_option( 'wcrb_calendar_sync_source_' . $source, 'on' ) === 'on' ) {
				$sources[] = $source;
			}
		}

		return $sources;
	}

	/**
	 * Date field used for jobs / estimates.
	 */
	function get_date_field( $source_type ) {
		$field = get_option( 'wcrb_calendar_sync_date_field_' . $source_type, 'delivery_date' );

		// Estimates never use a next service date.
		if ( 'estimate' === $source_type && 'next_service_date' === $field ) {
			$field = 'delivery_date';
		}

		return $field;
	}

	/* ---------------------------------------------------------------------
	 * Sync state table
	 * ------------------------------------------------------------------ */

	function get_table() {
		global $wpdb;
		return $wpdb->prefix . 'wc_cr_calendar_sync';
	}

	/**
	 * Returns the stored sync row for a record.
	 *
	 * @return object|null
	 */
	function get_sync_row( $provider, $source_type, $source_id ) {
		global $wpdb;

		return $wpdb->get_row(
			$wpdb->prepare(
				/* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
				'SELECT * FROM ' . $this->get_table() . ' WHERE provider = %s AND source_type = %s AND source_id = %d',
				$provider,
				$source_type,
				$source_id
			)
		);
	}

	/**
	 * Creates or updates the sync row.
	 */
	function save_sync_row( $provider, $source_type, $source_id, $data ) {
		global $wpdb;

		$existing = $this->get_sync_row( $provider, $source_type, $source_id );

		$data['last_synced_at'] = current_time( 'mysql' );

		if ( $existing ) {
			$wpdb->update(
				$this->get_table(),
				$data,
				array(
					'provider'    => $provider,
					'source_type' => $source_type,
					'source_id'   => $source_id,
				)
			);
			return (int) $existing->sync_id;
		}

		$data['provider']    = $provider;
		$data['source_type'] = $source_type;
		$data['source_id']   = $source_id;

		$wpdb->insert( $this->get_table(), $data );

		return (int) $wpdb->insert_id;
	}

	/**
	 * Removes the sync row (after the remote event is deleted).
	 */
	function delete_sync_row( $provider, $source_type, $source_id ) {
		global $wpdb;

		$wpdb->delete(
			$this->get_table(),
			array(
				'provider'    => $provider,
				'source_type' => $source_type,
				'source_id'   => $source_id,
			)
		);
	}

	/* ---------------------------------------------------------------------
	 * Change hashing - avoids pushing unchanged events
	 * ------------------------------------------------------------------ */

	function get_event_hash( $event ) {
		$parts = array(
			$event['summary'],
			$event['start'],
			$event['end'],
			$event['location'],
			$event['description'],
			$event['status'],
		);

		return md5( implode( '|', $parts ) );
	}

	/* ---------------------------------------------------------------------
	 * Public sync entry points
	 * ------------------------------------------------------------------ */

	function sync_appointment_created( $appointment_id, $data = array() ) {
		$this->sync_one( 'appointment', $appointment_id );
	}

	function sync_appointment_changed( $appointment_id, $new_status = '' ) {
		$this->sync_one( 'appointment', $appointment_id );
	}

	/**
	 * Fired on save_post for jobs and estimates.
	 */
	function sync_post_changed( $post_id, $post = null, $update = true ) {
		if ( empty( $post ) || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}

		if ( 'auto-draft' === $post->post_status ) {
			return;
		}

		$source_type = ( 'rep_estimates' === $post->post_type ) ? 'estimate' : 'job';

		$this->sync_one( $source_type, $post_id );
	}

	/**
	 * Fired when a job / estimate is deleted or trashed.
	 */
	function sync_post_deleted( $post_id ) {
		$post = get_post( $post_id );

		if ( empty( $post ) || ! in_array( $post->post_type, array( 'rep_jobs', 'rep_estimates' ), true ) ) {
			return;
		}

		$source_type = ( 'rep_estimates' === $post->post_type ) ? 'estimate' : 'job';

		$this->remove_event( $source_type, $post_id );
	}

	/**
	 * Syncs a single record.
	 *
	 * @param string $source_type 'appointment', 'job' or 'estimate'.
	 * @param int    $source_id   Record id.
	 * @return true|WP_Error
	 */
	function sync_one( $source_type, $source_id ) {
		if ( ! $this->is_enabled() ) {
			return true;
		}

		$provider_key = $this->get_active_provider();

		if ( empty( $provider_key ) ) {
			return true;
		}

		$sources = $this->get_enabled_sources();

		if ( ! in_array( $source_type, $sources, true ) ) {
			// Source turned off - make sure nothing stale is left behind.
			$this->remove_event( $source_type, $source_id, $provider_key );
			return true;
		}

		$calendar = WCRB_APPOINTMENT_CALENDAR::getInstance();
		$event    = $calendar->get_event( $source_type, $source_id, $this->get_date_field( $source_type ) );

		if ( false === $event ) {
			// Not schedulable (no date, trashed, cancelled) - drop any old event.
			$this->remove_event( $source_type, $source_id, $provider_key );
			return true;
		}

		$provider = $this->get_provider_instance( $provider_key );

		if ( ! $provider ) {
			return new WP_Error( 'wcrb_sync_provider', __( 'No calendar provider is available.', 'computer-repair-shop' ) );
		}

		$hash = $this->get_event_hash( $event );
		$row  = $this->get_sync_row( $provider_key, $source_type, $source_id );

		// Nothing changed since the last successful push.
		if ( $row && ! empty( $row->remote_event_id ) && $row->event_hash === $hash && 'synced' === $row->sync_status ) {
			return true;
		}

		$remote_url = ( $row && ! empty( $row->remote_event_id ) ) ? $row->remote_event_id : '';

		$result = $provider->push_event( $event, $remote_url );

		if ( is_wp_error( $result ) ) {
			$this->save_sync_row(
				$provider_key,
				$source_type,
				$source_id,
				array(
					'event_hash'   => $hash,
					'sync_status'  => 'error',
					'last_error'   => $result->get_error_message(),
				)
			);

			return $result;
		}

		$this->save_sync_row(
			$provider_key,
			$source_type,
			$source_id,
			array(
				'remote_event_id'    => $result['remote_event_id'],
				'remote_calendar_id' => $this->get_active_calendar_id(),
				'event_hash'         => $hash,
				'sync_status'        => 'synced',
				'last_error'         => '',
			)
		);

		return true;
	}

	/**
	 * Deletes the remote event for a record, if we created one.
	 */
	function remove_event( $source_type, $source_id, $provider_key = '' ) {
		if ( ! $this->is_enabled() ) {
			return true;
		}

		$provider_key = ! empty( $provider_key ) ? $provider_key : $this->get_active_provider();

		if ( empty( $provider_key ) ) {
			return true;
		}

		$row = $this->get_sync_row( $provider_key, $source_type, $source_id );

		if ( empty( $row ) || empty( $row->remote_event_id ) ) {
			return true;
		}

		$provider = $this->get_provider_instance( $provider_key );

		if ( ! $provider ) {
			return true;
		}

		$result = $provider->delete_event( $row->remote_event_id );

		if ( is_wp_error( $result ) ) {
			$this->save_sync_row(
				$provider_key,
				$source_type,
				$source_id,
				array(
					'sync_status' => 'error',
					'last_error'  => $result->get_error_message(),
				)
			);

			return $result;
		}

		$this->delete_sync_row( $provider_key, $source_type, $source_id );

		return true;
	}

	/**
	 * Returns the provider object for a key.
	 *
	 * @return object|false
	 */
	function get_provider_instance( $provider_key ) {
		switch ( $provider_key ) {
			case 'apple':
				return WCRB_CALDAV_PROVIDER::getInstance();

			case 'google':
				return WCRB_GOOGLE_PROVIDER::getInstance();

			case 'outlook':
				return WCRB_OUTLOOK_PROVIDER::getInstance();
		}

		return false;
	}

	/* ---------------------------------------------------------------------
	 * Bulk / scheduled sync
	 * ------------------------------------------------------------------ */

	/**
	 * Cron callback: reconciles everything in the syncing window.
	 */
	function run_scheduled_sync() {
		if ( ! $this->is_enabled() ) {
			return;
		}

		$this->sync_all( 60 );
	}

	/**
	 * Pushes every in-window record. Used by cron and the "Sync now" button.
	 *
	 * @param int $days_ahead How far ahead to sync.
	 * @return array Summary counts.
	 */
	function sync_all( $days_ahead = 60 ) {
		$summary = array(
			'synced'  => 0,
			'failed'  => 0,
			'skipped' => 0,
		);

		if ( ! $this->is_enabled() ) {
			return $summary;
		}

		$provider_key = $this->get_active_provider();

		if ( empty( $provider_key ) ) {
			return $summary;
		}

		$calendar = WCRB_APPOINTMENT_CALENDAR::getInstance();
		$sources  = $this->get_enabled_sources();

		$window_end = gmdate( 'Y-m-d', strtotime( '+' . absint( $days_ahead ) . ' days' ) );

		foreach ( $sources as $source_type ) {
			$ids = $this->get_candidate_ids( $source_type, $window_end );

			foreach ( $ids as $source_id ) {
				$result = $this->sync_one( $source_type, $source_id );

				if ( is_wp_error( $result ) ) {
					$summary['failed']++;
				} else {
					$summary['synced']++;
				}
			}
		}

		update_option( 'wcrb_calendar_sync_last_run', current_time( 'mysql' ) );

		return $summary;
	}

	/**
	 * Ids of records that have a date inside the sync window.
	 */
	function get_candidate_ids( $source_type, $window_end ) {
		global $wpdb;

		if ( 'appointment' === $source_type ) {
			return array_map(
				'intval',
				$wpdb->get_col(
					$wpdb->prepare(
						'SELECT appointment_id FROM ' . $wpdb->prefix . 'wc_cr_appointments
						 WHERE status NOT IN ("trashed", "cancelled")
						   AND appointment_date <= %s
						 ORDER BY appointment_date ASC
						 LIMIT 500',
						$window_end
					)
				)
			);
		}

		$post_type = ( 'estimate' === $source_type ) ? 'rep_estimates' : 'rep_jobs';
		$meta_key  = WCRB_APPOINTMENT_CALENDAR::getInstance()->get_job_date_meta_key( $this->get_date_field( $source_type ) );

		$ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT p.ID
				 FROM {$wpdb->posts} p
				 JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = %s
				 WHERE p.post_type = %s
				   AND p.post_status NOT IN ('trash', 'auto-draft', 'inherit')
				   AND pm.meta_value != ''
				   AND pm.meta_value <= %s
				 ORDER BY pm.meta_value ASC
				 LIMIT 500",
				$meta_key,
				$post_type,
				$window_end
			)
		);

		return array_map( 'intval', (array) $ids );
	}

	/* ---------------------------------------------------------------------
	 * Cron scheduling
	 * ------------------------------------------------------------------ */

	function add_cron_interval( $schedules ) {
		$schedules['wcrb_every_fifteen_minutes'] = array(
			'interval' => 15 * MINUTE_IN_SECONDS,
			'display'  => __( 'Every 15 minutes (RepairBuddy calendar sync)', 'computer-repair-shop' ),
		);

		return $schedules;
	}

	function ensure_cron() {
		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time() + 300, 'wcrb_every_fifteen_minutes', self::CRON_HOOK );
		}
	}

	static function clear_cron() {
		$timestamp = wp_next_scheduled( self::CRON_HOOK );

		while ( $timestamp ) {
			wp_unschedule_event( $timestamp, self::CRON_HOOK );
			$timestamp = wp_next_scheduled( self::CRON_HOOK );
		}
	}

	/* ---------------------------------------------------------------------
	 * Helpers
	 * ------------------------------------------------------------------ */

	/**
	 * Recent sync rows for the status table.
	 */
	function get_recent_rows( $limit = 20 ) {
		global $wpdb;

		return $wpdb->get_results(
			$wpdb->prepare(
				/* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
				'SELECT * FROM ' . $this->get_table() . ' ORDER BY sync_id DESC LIMIT %d',
				absint( $limit )
			)
		);
	}

	/**
	 * Counts by status.
	 */
	function get_status_counts() {
		global $wpdb;

		/* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
		$rows = $wpdb->get_results( 'SELECT sync_status, COUNT(*) AS total FROM ' . $this->get_table() . ' GROUP BY sync_status' );

		$counts = array(
			'synced' => 0,
			'error'  => 0,
			'pending' => 0,
		);

		foreach ( (array) $rows as $row ) {
			$counts[ $row->sync_status ] = (int) $row->total;
		}

		return $counts;
	}
}

endif;
