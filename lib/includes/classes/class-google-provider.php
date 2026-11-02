<?php
/**
 * Google Calendar provider
 *
 * Pushes events to the store owner's Google Calendar using the Calendar API
 * and an OAuth 2.0 refresh token. The shop registers its own OAuth client in
 * Google Cloud and pastes the client ID / secret into the settings tab.
 *
 * @package computer-repair-shop
 * @version 1.0
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WCRB_GOOGLE_PROVIDER' ) ) :

class WCRB_GOOGLE_PROVIDER {

	const PROVIDER = 'google';

	const AUTH_URL  = 'https://accounts.google.com/o/oauth2/v2/auth';
	const TOKEN_URL = 'https://oauth2.googleapis.com/token';
	const API_URL   = 'https://www.googleapis.com/calendar/v3';

	const SCOPE = 'https://www.googleapis.com/auth/calendar.events https://www.googleapis.com/auth/calendar.readonly';

	private static $instance = NULL;

	static public function getInstance() {
		if ( self::$instance === NULL ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/* ---------------------------------------------------------------------
	 * Credentials
	 * ------------------------------------------------------------------ */

	function get_credentials() {
		return array(
			'client_id'     => (string) get_option( 'wcrb_calendar_google_client_id', '' ),
			'client_secret' => (string) get_option( 'wcrb_calendar_google_client_secret', '' ),
			'calendar_id'   => (string) get_option( 'wcrb_calendar_google_calendar_id', '' ),
			'refresh_token' => (string) get_option( 'wcrb_calendar_google_refresh_token', '' ),
		);
	}

	/**
	 * A provider is usable once the app is registered and the owner clicked
	 * "Connect" (which stores the refresh token).
	 */
	function is_configured() {
		$credentials = $this->get_credentials();

		return ! empty( $credentials['client_id'] )
			&& ! empty( $credentials['client_secret'] )
			&& ! empty( $credentials['refresh_token'] )
			&& ! empty( $credentials['calendar_id'] );
	}

	/**
	 * True when the OAuth client details are present but we have no token yet.
	 */
	function needs_authorization() {
		$credentials = $this->get_credentials();

		return ! empty( $credentials['client_id'] )
			&& ! empty( $credentials['client_secret'] )
			&& empty( $credentials['refresh_token'] );
	}

	/**
	 * The redirect URI that must be registered in Google Cloud.
	 */
	public static function get_redirect_uri() {
		return admin_url( 'admin-ajax.php?action=wcrb_google_oauth_callback' );
	}

	/* ---------------------------------------------------------------------
	 * OAuth
	 * ------------------------------------------------------------------ */

	/**
	 * Builds the consent screen URL.
	 */
	function get_auth_url() {
		$credentials = $this->get_credentials();

		if ( empty( $credentials['client_id'] ) ) {
			return '';
		}

		$state = wp_generate_password( 32, false );
		set_transient( 'wcrb_google_oauth_state_' . $state, get_current_user_id(), 15 * MINUTE_IN_SECONDS );

		return add_query_arg(
			array(
				'client_id'     => rawurlencode( $credentials['client_id'] ),
				'redirect_uri'  => rawurlencode( self::get_redirect_uri() ),
				'response_type' => 'code',
				'scope'         => rawurlencode( self::SCOPE ),
				'access_type'   => 'offline',
				'prompt'        => 'consent',
				'state'         => $state,
			),
			self::AUTH_URL
		);
	}

	/**
	 * Validates the state parameter returned by Google.
	 *
	 * @return bool
	 */
	function verify_state( $state ) {
		$state = sanitize_text_field( (string) $state );

		if ( empty( $state ) ) {
			return false;
		}

		$user_id = get_transient( 'wcrb_google_oauth_state_' . $state );

		if ( false === $user_id ) {
			return false;
		}

		delete_transient( 'wcrb_google_oauth_state_' . $state );

		return ( (int) $user_id === get_current_user_id() );
	}

	/**
	 * Exchanges an authorization code for a refresh token.
	 *
	 * @return true|WP_Error
	 */
	function exchange_code( $code ) {
		$credentials = $this->get_credentials();

		$response = wp_remote_post(
			self::TOKEN_URL,
			array(
				'timeout' => 25,
				'body'    => array(
					'code'          => $code,
					'client_id'     => $credentials['client_id'],
					'client_secret' => $credentials['client_secret'],
					'redirect_uri'  => self::get_redirect_uri(),
					'grant_type'    => 'authorization_code',
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( empty( $data['refresh_token'] ) ) {
			$message = isset( $data['error_description'] ) ? $data['error_description'] : __( 'Google did not return a refresh token. Remove the app from your Google account permissions and try again.', 'computer-repair-shop' );
			return new WP_Error( 'wcrb_google_token', $message );
		}

		update_option( 'wcrb_calendar_google_refresh_token', $data['refresh_token'] );

		if ( ! empty( $data['access_token'] ) ) {
			set_transient( 'wcrb_google_access_token', $data['access_token'], max( 60, (int) ( isset( $data['expires_in'] ) ? $data['expires_in'] : 3600 ) - 60 ) );
		}

		return true;
	}

	/**
	 * Returns a valid access token, refreshing it when needed.
	 *
	 * @return string|WP_Error
	 */
	function get_access_token( $force_refresh = false ) {
		if ( ! $force_refresh ) {
			$cached = get_transient( 'wcrb_google_access_token' );

			if ( ! empty( $cached ) ) {
				return $cached;
			}
		}

		$credentials = $this->get_credentials();

		if ( empty( $credentials['refresh_token'] ) ) {
			return new WP_Error( 'wcrb_google_no_token', __( 'Google Calendar is not connected yet.', 'computer-repair-shop' ) );
		}

		$response = wp_remote_post(
			self::TOKEN_URL,
			array(
				'timeout' => 25,
				'body'    => array(
					'client_id'     => $credentials['client_id'],
					'client_secret' => $credentials['client_secret'],
					'refresh_token' => $credentials['refresh_token'],
					'grant_type'    => 'refresh_token',
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( empty( $data['access_token'] ) ) {
			$message = isset( $data['error_description'] ) ? $data['error_description'] : __( 'Google rejected the refresh token. Please reconnect the calendar.', 'computer-repair-shop' );
			return new WP_Error( 'wcrb_google_refresh', $message );
		}

		$expires = isset( $data['expires_in'] ) ? (int) $data['expires_in'] : 3600;
		set_transient( 'wcrb_google_access_token', $data['access_token'], max( 60, $expires - 60 ) );

		return $data['access_token'];
	}

	/* ---------------------------------------------------------------------
	 * API plumbing
	 * ------------------------------------------------------------------ */

	/**
	 * Authenticated request against the Calendar API.
	 *
	 * @return array|WP_Error
	 */
	function api_request( $method, $path, $body = null, $retry = true ) {
		$token = $this->get_access_token();

		if ( is_wp_error( $token ) ) {
			return $token;
		}

		$args = array(
			'method'  => $method,
			'timeout' => 25,
			'headers' => array(
				'Authorization' => 'Bearer ' . $token,
				'Content-Type'  => 'application/json; charset=utf-8',
			),
		);

		if ( null !== $body ) {
			$args['body'] = wp_json_encode( $body );
		}

		$response = wp_remote_request( self::API_URL . $path, $args );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$raw  = wp_remote_retrieve_body( $response );
		$data = json_decode( $raw, true );

		// A revoked or expired token: refresh once and retry.
		if ( 401 === $code && $retry ) {
			delete_transient( 'wcrb_google_access_token' );
			$token = $this->get_access_token( true );

			if ( is_wp_error( $token ) ) {
				return $token;
			}

			return $this->api_request( $method, $path, $body, false );
		}

		if ( $code >= 400 ) {
			$message = isset( $data['error']['message'] ) ? $data['error']['message'] : substr( wp_strip_all_tags( $raw ), 0, 300 );

			return new WP_Error(
				'wcrb_google_http',
				sprintf(
					/* translators: 1: HTTP status, 2: error message. */
					__( 'Google Calendar returned HTTP %1$d: %2$s', 'computer-repair-shop' ),
					$code,
					$message
				)
			);
		}

		return array(
			'code' => $code,
			'data' => ( null === $data ) ? array() : $data,
		);
	}

	/* ---------------------------------------------------------------------
	 * Calendars
	 * ------------------------------------------------------------------ */

	/**
	 * Lists the owner's writable calendars.
	 *
	 * @return array|WP_Error
	 */
	function list_calendars() {
		$response = $this->api_request( 'GET', '/users/me/calendarList?minAccessRole=writer' );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$calendars = array();

		if ( ! empty( $response['data']['items'] ) ) {
			foreach ( $response['data']['items'] as $item ) {
				$calendars[] = array(
					'id'     => isset( $item['id'] ) ? $item['id'] : '',
					'name'   => isset( $item['summary'] ) ? $item['summary'] : __( 'Untitled calendar', 'computer-repair-shop' ),
					'primary' => ! empty( $item['primary'] ),
				);
			}
		}

		return $calendars;
	}

	/* ---------------------------------------------------------------------
	 * Event push
	 * ------------------------------------------------------------------ */

	/**
	 * Creates or updates the remote event.
	 *
	 * @param array  $event        Neutral event from WCRB_APPOINTMENT_CALENDAR::get_event().
	 * @param string $remote_event Existing Google event id, empty to create.
	 * @return array|WP_Error [ 'remote_event_id' => id, 'created' => bool ]
	 */
	function push_event( $event, $remote_event = '' ) {
		if ( ! $this->is_configured() ) {
			return new WP_Error( 'wcrb_google_not_configured', __( 'Google Calendar is not connected yet.', 'computer-repair-shop' ) );
		}

		$credentials = $this->get_credentials();
		$timezone    = wp_timezone()->getName();
		$calendar_id = rawurlencode( $credentials['calendar_id'] );

		$body = $this->build_event_body( $event, $timezone );

		if ( empty( $remote_event ) ) {
			$response = $this->api_request( 'POST', '/calendars/' . $calendar_id . '/events', $body );
			$created  = true;
		} else {
			$response = $this->api_request( 'PUT', '/calendars/' . $calendar_id . '/events/' . rawurlencode( $remote_event ), $body );
			$created  = false;

			// The event was deleted on the Google side - recreate it.
			if ( is_wp_error( $response ) && 404 === (int) $this->extract_status( $response ) ) {
				$response = $this->api_request( 'POST', '/calendars/' . $calendar_id . '/events', $body );
				$created  = true;
			}
		}

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		if ( empty( $response['data']['id'] ) ) {
			return new WP_Error( 'wcrb_google_no_id', __( 'Google did not return an event id.', 'computer-repair-shop' ) );
		}

		return array(
			'remote_event_id' => $response['data']['id'],
			'created'         => $created,
		);
	}

	/**
	 * Builds the Calendar API event resource from a neutral event.
	 */
	function build_event_body( $event, $timezone ) {
		$body = array(
			'summary'     => $event['summary'],
			'description' => $event['description'],
			'status'      => ( 'cancelled' === $event['status'] ) ? 'cancelled' : 'confirmed',
			'extendedProperties' => array(
				'private' => array(
					'wcrb_source_type' => $event['source_type'],
					'wcrb_source_id'   => (string) $event['source_id'],
				),
			),
		);

		if ( ! empty( $event['location'] ) ) {
			$body['location'] = $event['location'];
		}

		if ( ! empty( $event['all_day'] ) ) {
			// Google wants the end date exclusive for all-day events.
			$start = isset( $event['date'] ) ? $event['date'] : substr( $event['start'], 0, 10 );
			$end   = gmdate( 'Y-m-d', strtotime( $start . ' +1 day' ) );

			$body['start'] = array( 'date' => $start );
			$body['end']   = array( 'date' => $end );
		} else {
			$start = new DateTimeImmutable( $event['start'], new DateTimeZone( $timezone ) );
			$end   = new DateTimeImmutable( $event['end'], new DateTimeZone( $timezone ) );

			$body['start'] = array(
				'dateTime' => $start->format( 'c' ),
				'timeZone' => $timezone,
			);
			$body['end']   = array(
				'dateTime' => $end->format( 'c' ),
				'timeZone' => $timezone,
			);

			$body['reminders'] = array(
				'useDefault' => false,
				'overrides'  => array(
					array( 'method' => 'popup', 'minutes' => 60 ),
				),
			);
		}

		return $body;
	}

	/**
	 * Pulls an HTTP status out of a WP_Error created by api_request().
	 */
	function extract_status( $error ) {
		if ( ! is_wp_error( $error ) ) {
			return 0;
		}

		$message = $error->get_error_message();

		if ( preg_match( '/HTTP (\d{3})/', $message, $matches ) ) {
			return (int) $matches[1];
		}

		return 0;
	}

	/**
	 * Deletes a remote event. A missing event counts as success.
	 */
	function delete_event( $remote_event ) {
		if ( empty( $remote_event ) ) {
			return true;
		}

		if ( ! $this->is_configured() ) {
			return true;
		}

		$credentials = $this->get_credentials();

		$response = $this->api_request(
			'DELETE',
			'/calendars/' . rawurlencode( $credentials['calendar_id'] ) . '/events/' . rawurlencode( $remote_event )
		);

		if ( is_wp_error( $response ) ) {
			$status = $this->extract_status( $response );

			// Already gone.
			if ( 404 === $status || 410 === $status ) {
				return true;
			}

			return $response;
		}

		return true;
	}

	/**
	 * Verifies the connection by listing calendars.
	 *
	 * @return array|WP_Error
	 */
	function test_connection() {
		return $this->list_calendars();
	}

	/**
	 * Revokes the stored token.
	 */
	function disconnect() {
		$credentials = $this->get_credentials();

		if ( ! empty( $credentials['refresh_token'] ) ) {
			wp_remote_post(
				'https://oauth2.googleapis.com/revoke',
				array(
					'timeout' => 15,
					'body'    => array( 'token' => $credentials['refresh_token'] ),
				)
			);
		}

		delete_option( 'wcrb_calendar_google_refresh_token' );
		delete_transient( 'wcrb_google_access_token' );
		update_option( 'wcrb_calendar_google_calendar_id', '' );
	}
}

endif;
