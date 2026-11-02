<?php
/**
 * Microsoft Outlook / Microsoft 365 calendar provider
 *
 * Pushes events to the store owner's Outlook calendar using Microsoft Graph
 * and an OAuth 2.0 refresh token. The shop registers its own app in Entra ID
 * (Azure AD) and pastes the client ID / secret into the settings tab.
 *
 * @package computer-repair-shop
 * @version 1.0
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WCRB_OUTLOOK_PROVIDER' ) ) :

class WCRB_OUTLOOK_PROVIDER {

	const PROVIDER = 'outlook';

	const AUTHORIZE_URL = 'https://login.microsoftonline.com/%s/oauth2/v2.0/authorize';
	const TOKEN_URL     = 'https://login.microsoftonline.com/%s/oauth2/v2.0/token';
	const GRAPH_URL     = 'https://graph.microsoft.com/v1.0';

	/**
	 * Both delegated scopes are needed: read the calendar list and write events.
	 */
	const SCOPE = 'offline_access Calendars.ReadWrite User.Read';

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
			'client_id'     => (string) get_option( 'wcrb_calendar_outlook_client_id', '' ),
			'client_secret' => (string) get_option( 'wcrb_calendar_outlook_client_secret', '' ),
			'tenant'        => (string) get_option( 'wcrb_calendar_outlook_tenant', 'common' ),
			'calendar_id'   => (string) get_option( 'wcrb_calendar_outlook_calendar_id', '' ),
			'refresh_token' => (string) get_option( 'wcrb_calendar_outlook_refresh_token', '' ),
		);
	}

	/**
	 * Tenant segment used in the Microsoft login URLs.
	 *
	 * "common" works for both personal and work accounts; a specific tenant id
	 * can be supplied to restrict sign-in to one organisation.
	 */
	function get_tenant() {
		$credentials = $this->get_credentials();
		$tenant      = trim( (string) $credentials['tenant'] );

		if ( empty( $tenant ) ) {
			return 'common';
		}

		// Tenant may be an id (GUID), a domain or one of the well-known aliases.
		if ( preg_match( '/^[A-Za-z0-9.-]+$/', $tenant ) ) {
			return $tenant;
		}

		return 'common';
	}

	function is_configured() {
		$credentials = $this->get_credentials();

		return ! empty( $credentials['client_id'] )
			&& ! empty( $credentials['client_secret'] )
			&& ! empty( $credentials['refresh_token'] )
			&& ! empty( $credentials['calendar_id'] );
	}

	function needs_authorization() {
		$credentials = $this->get_credentials();

		return ! empty( $credentials['client_id'] )
			&& ! empty( $credentials['client_secret'] )
			&& empty( $credentials['refresh_token'] );
	}

	/**
	 * The redirect URI that must be registered in Entra ID.
	 */
	public static function get_redirect_uri() {
		return admin_url( 'admin-ajax.php?action=wcrb_outlook_oauth_callback' );
	}

	/* ---------------------------------------------------------------------
	 * OAuth
	 * ------------------------------------------------------------------ */

	/**
	 * Builds the Microsoft consent screen URL.
	 */
	function get_auth_url() {
		$credentials = $this->get_credentials();

		if ( empty( $credentials['client_id'] ) ) {
			return '';
		}

		$state = wp_generate_password( 32, false );
		set_transient( 'wcrb_outlook_oauth_state_' . $state, get_current_user_id(), 15 * MINUTE_IN_SECONDS );

		return add_query_arg(
			array(
				'client_id'     => rawurlencode( $credentials['client_id'] ),
				'response_type' => 'code',
				'redirect_uri'  => rawurlencode( self::get_redirect_uri() ),
				'response_mode' => 'query',
				'scope'         => rawurlencode( self::SCOPE ),
				'state'         => $state,
			),
			sprintf( self::AUTHORIZE_URL, $this->get_tenant() )
		);
	}

	/**
	 * Validates the single-use state parameter.
	 *
	 * @return bool
	 */
	function verify_state( $state ) {
		$state = sanitize_text_field( (string) $state );

		if ( empty( $state ) ) {
			return false;
		}

		$user_id = get_transient( 'wcrb_outlook_oauth_state_' . $state );

		if ( false === $user_id ) {
			return false;
		}

		delete_transient( 'wcrb_outlook_oauth_state_' . $state );

		return ( (int) $user_id === get_current_user_id() );
	}

	/**
	 * Exchanges an authorization code for a refresh token.
	 *
	 * @return true|WP_Error
	 */
	function exchange_code( $code ) {
		$response = wp_remote_post(
			sprintf( self::TOKEN_URL, $this->get_tenant() ),
			array(
				'timeout' => 25,
				'body'    => array(
					'client_id'     => $this->get_credentials()['client_id'],
					'client_secret' => $this->get_credentials()['client_secret'],
					'code'          => $code,
					'redirect_uri'  => self::get_redirect_uri(),
					'grant_type'    => 'authorization_code',
					'scope'         => self::SCOPE,
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( empty( $data['refresh_token'] ) ) {
			$message = isset( $data['error_description'] ) ? $data['error_description'] : __( 'Microsoft did not return a refresh token.', 'computer-repair-shop' );
			return new WP_Error( 'wcrb_outlook_token', $message );
		}

		update_option( 'wcrb_calendar_outlook_refresh_token', $data['refresh_token'] );

		if ( ! empty( $data['access_token'] ) ) {
			$expires = isset( $data['expires_in'] ) ? (int) $data['expires_in'] : 3600;
			set_transient( 'wcrb_outlook_access_token', $data['access_token'], max( 60, $expires - 60 ) );
		}

		return true;
	}

	/**
	 * Returns a valid access token, refreshing when needed.
	 *
	 * @return string|WP_Error
	 */
	function get_access_token( $force_refresh = false ) {
		if ( ! $force_refresh ) {
			$cached = get_transient( 'wcrb_outlook_access_token' );

			if ( ! empty( $cached ) ) {
				return $cached;
			}
		}

		$credentials = $this->get_credentials();

		if ( empty( $credentials['refresh_token'] ) ) {
			return new WP_Error( 'wcrb_outlook_no_token', __( 'Outlook Calendar is not connected yet.', 'computer-repair-shop' ) );
		}

		$response = wp_remote_post(
			sprintf( self::TOKEN_URL, $this->get_tenant() ),
			array(
				'timeout' => 25,
				'body'    => array(
					'client_id'     => $credentials['client_id'],
					'client_secret' => $credentials['client_secret'],
					'refresh_token' => $credentials['refresh_token'],
					'grant_type'    => 'refresh_token',
					'scope'         => self::SCOPE,
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( empty( $data['access_token'] ) ) {
			$message = isset( $data['error_description'] ) ? $data['error_description'] : __( 'Microsoft rejected the refresh token. Please reconnect the calendar.', 'computer-repair-shop' );
			return new WP_Error( 'wcrb_outlook_refresh', $message );
		}

		// Microsoft rotates refresh tokens - always store the newest one.
		if ( ! empty( $data['refresh_token'] ) ) {
			update_option( 'wcrb_calendar_outlook_refresh_token', $data['refresh_token'] );
		}

		$expires = isset( $data['expires_in'] ) ? (int) $data['expires_in'] : 3600;
		set_transient( 'wcrb_outlook_access_token', $data['access_token'], max( 60, $expires - 60 ) );

		return $data['access_token'];
	}

	/* ---------------------------------------------------------------------
	 * Graph plumbing
	 * ------------------------------------------------------------------ */

	/**
	 * Authenticated request against Microsoft Graph.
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

		$response = wp_remote_request( self::GRAPH_URL . $path, $args );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$raw  = wp_remote_retrieve_body( $response );
		$data = json_decode( $raw, true );

		if ( 401 === $code && $retry ) {
			delete_transient( 'wcrb_outlook_access_token' );
			$token = $this->get_access_token( true );

			if ( is_wp_error( $token ) ) {
				return $token;
			}

			return $this->api_request( $method, $path, $body, false );
		}

		if ( $code >= 400 ) {
			$message = isset( $data['error']['message'] ) ? $data['error']['message'] : substr( wp_strip_all_tags( $raw ), 0, 300 );

			return new WP_Error(
				'wcrb_outlook_http',
				sprintf(
					/* translators: 1: HTTP status, 2: error message. */
					__( 'Outlook Calendar returned HTTP %1$d: %2$s', 'computer-repair-shop' ),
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
	 * Lists the owner's calendars.
	 *
	 * @return array|WP_Error
	 */
	function list_calendars() {
		$response = $this->api_request( 'GET', '/me/calendars?$select=id,name,isDefault&$top=100' );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$calendars = array();

		if ( ! empty( $response['data']['value'] ) ) {
			foreach ( $response['data']['value'] as $item ) {
				$calendars[] = array(
					'id'      => isset( $item['id'] ) ? $item['id'] : '',
					'name'    => isset( $item['name'] ) ? $item['name'] : __( 'Untitled calendar', 'computer-repair-shop' ),
					'primary' => ! empty( $item['isDefault'] ),
				);
			}
		}

		return $calendars;
	}

	/* ---------------------------------------------------------------------
	 * Event push
	 * ------------------------------------------------------------------ */

	/**
	 * Creates or updates a Graph event.
	 *
	 * @param array  $event         Neutral event from WCRB_APPOINTMENT_CALENDAR::get_event().
	 * @param string $remote_event  Existing Graph event id, empty to create.
	 * @return array|WP_Error [ 'remote_event_id' => id, 'created' => bool ]
	 */
	function push_event( $event, $remote_event = '' ) {
		if ( ! $this->is_configured() ) {
			return new WP_Error( 'wcrb_outlook_not_configured', __( 'Outlook Calendar is not connected yet.', 'computer-repair-shop' ) );
		}

		$credentials = $this->get_credentials();
		$calendar_id = rawurlencode( $credentials['calendar_id'] );
		$body        = $this->build_event_body( $event );

		if ( empty( $remote_event ) ) {
			$response = $this->api_request( 'POST', '/me/calendars/' . $calendar_id . '/events', $body );
			$created  = true;
		} else {
			$response = $this->api_request( 'PATCH', '/me/calendars/' . $calendar_id . '/events/' . rawurlencode( $remote_event ), $body );
			$created  = false;

			// Deleted on the Outlook side - recreate it.
			if ( is_wp_error( $response ) && 404 === (int) $this->extract_status( $response ) ) {
				$response = $this->api_request( 'POST', '/me/calendars/' . $calendar_id . '/events', $body );
				$created  = true;
			}
		}

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		if ( empty( $response['data']['id'] ) ) {
			return new WP_Error( 'wcrb_outlook_no_id', __( 'Outlook did not return an event id.', 'computer-repair-shop' ) );
		}

		return array(
			'remote_event_id' => $response['data']['id'],
			'created'         => $created,
		);
	}

	/**
	 * Builds the Graph event resource from a neutral event.
	 */
	function build_event_body( $event ) {
		$timezone = wp_timezone()->getName();

		$body = array(
			'subject'  => $event['summary'],
			'body'     => array(
				'contentType' => 'text',
				'content'     => (string) $event['description'],
			),
			'sensitivity'      => 'normal',
			'showAs'           => 'busy',
			'singleValueExtendedProperties' => array(
				array(
					'id'    => 'String {00020329-0000-0000-C000-000000000046} Name wcrb_source',
					'value' => $event['source_type'] . ':' . $event['source_id'],
				),
			),
		);

		if ( ! empty( $event['location'] ) ) {
			$body['location'] = array( 'displayName' => $event['location'] );
		}

		if ( ! empty( $event['all_day'] ) ) {
			// Graph uses a midnight-to-midnight range and flags isAllDay.
			$start_date = isset( $event['date'] ) ? $event['date'] : substr( $event['start'], 0, 10 );

			$body['isAllDay'] = true;
			$body['start']    = array(
				'dateTime' => $start_date . 'T00:00:00',
				'timeZone' => $timezone,
			);
			$body['end']      = array(
				'dateTime' => $start_date . 'T23:59:59',
				'timeZone' => $timezone,
			);
		} else {
			$start = new DateTimeImmutable( $event['start'], new DateTimeZone( $timezone ) );
			$end   = new DateTimeImmutable( $event['end'], new DateTimeZone( $timezone ) );

			$body['isAllDay'] = false;
			$body['start']    = array(
				'dateTime' => $start->format( 'Y-m-d\TH:i:s' ),
				'timeZone' => $timezone,
			);
			$body['end']      = array(
				'dateTime' => $end->format( 'Y-m-d\TH:i:s' ),
				'timeZone' => $timezone,
			);

			$body['isReminderOn']      = true;
			$body['reminderMinutesBeforeStart'] = 60;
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

		if ( preg_match( '/HTTP (\d{3})/', $error->get_error_message(), $matches ) ) {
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
			'/me/calendars/' . rawurlencode( $credentials['calendar_id'] ) . '/events/' . rawurlencode( $remote_event )
		);

		if ( is_wp_error( $response ) ) {
			$status = $this->extract_status( $response );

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
	 * Clears the stored token. Microsoft has no public revoke endpoint for
	 * delegated tokens, so the local copy is simply discarded.
	 */
	function disconnect() {
		delete_option( 'wcrb_calendar_outlook_refresh_token' );
		delete_transient( 'wcrb_outlook_access_token' );
		update_option( 'wcrb_calendar_outlook_calendar_id', '' );
	}
}

endif;
