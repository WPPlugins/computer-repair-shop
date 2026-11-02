<?php
/**
 * Apple iCloud Calendar provider (CalDAV)
 *
 * Pushes events to a calendar in the store owner's iCloud account using CalDAV
 * and an app-specific password. No OAuth and no app registration are needed -
 * the owner creates the password at appleid.apple.com.
 *
 * @package computer-repair-shop
 * @version 1.0
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WCRB_CALDAV_PROVIDER' ) ) :

class WCRB_CALDAV_PROVIDER {

	const PROVIDER = 'apple';

	const BASE_URL = 'https://caldav.icloud.com';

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
			'username' => (string) get_option( 'wcrb_calendar_apple_username', '' ),
			'password' => (string) get_option( 'wcrb_calendar_apple_password', '' ),
			'calendar' => (string) get_option( 'wcrb_calendar_apple_calendar_url', '' ),
		);
	}

	function is_configured() {
		$credentials = $this->get_credentials();

		return ! empty( $credentials['username'] ) && ! empty( $credentials['password'] ) && ! empty( $credentials['calendar'] );
	}

	/* ---------------------------------------------------------------------
	 * HTTP plumbing
	 * ------------------------------------------------------------------ */

	/**
	 * Runs a CalDAV request.
	 *
	 * @param string $method  HTTP method.
	 * @param string $url     Absolute URL.
	 * @param string $body    Request body.
	 * @param array  $headers Extra headers.
	 * @return array|WP_Error
	 */
	function request( $method, $url, $body = '', $headers = array() ) {
		$credentials = $this->get_credentials();

		if ( empty( $credentials['username'] ) || empty( $credentials['password'] ) ) {
			return new WP_Error( 'wcrb_caldav_credentials', __( 'Apple calendar credentials are missing.', 'computer-repair-shop' ) );
		}

		$default_headers = array(
			'Authorization' => 'Basic ' . base64_encode( $credentials['username'] . ':' . $credentials['password'] ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
			'User-Agent'    => 'RepairBuddy/' . ( defined( 'WC_COMPUTER_REPAIR_SHOP_VERSION' ) ? WC_COMPUTER_REPAIR_SHOP_VERSION : '1.0' ),
			'Accept'        => '*/*',
		);

		$args = array(
			'method'  => $method,
			'headers' => array_merge( $default_headers, $headers ),
			'timeout' => 25,
		);

		if ( '' !== $body ) {
			$args['body'] = $body;
		}

		$response = wp_remote_request( $url, $args );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );

		if ( 401 === $code ) {
			return new WP_Error( 'wcrb_caldav_auth', __( 'Apple rejected the credentials. Check the Apple ID and app-specific password.', 'computer-repair-shop' ) );
		}

		if ( 403 === $code ) {
			return new WP_Error( 'wcrb_caldav_forbidden', __( 'Apple refused access to that calendar. Re-select the calendar.', 'computer-repair-shop' ) );
		}

		if ( $code >= 400 && 404 !== $code && 412 !== $code ) {
			return new WP_Error(
				'wcrb_caldav_http',
				sprintf(
					/* translators: 1: HTTP status code, 2: response snippet. */
					__( 'Apple calendar returned HTTP %1$d: %2$s', 'computer-repair-shop' ),
					$code,
					wp_strip_all_tags( substr( wp_remote_retrieve_body( $response ), 0, 300 ) )
				)
			);
		}

		return array(
			'code' => $code,
			'body' => wp_remote_retrieve_body( $response ),
		);
	}

	/* ---------------------------------------------------------------------
	 * Discovery
	 * ------------------------------------------------------------------ */

	/**
	 * Lists the calendars available to the configured account.
	 *
	 * @return array|WP_Error Array of [ 'url' => ..., 'name' => ... ].
	 */
	function list_calendars() {
		$principal = $this->discover_principal();

		if ( is_wp_error( $principal ) ) {
			return $principal;
		}

		$home = $this->discover_calendar_home( $principal );

		if ( is_wp_error( $home ) ) {
			return $home;
		}

		$body = '<?xml version="1.0" encoding="utf-8" ?>
<d:propfind xmlns:d="DAV:" xmlns:c="urn:ietf:params:xml:ns:caldav">
	<d:prop>
		<d:resourcetype />
		<d:displayname />
		<c:supported-calendar-component-set />
	</d:prop>
</d:propfind>';

		$response = $this->request(
			'PROPFIND',
			$home,
			$body,
			array(
				'Depth'        => '1',
				'Content-Type' => 'application/xml; charset=utf-8',
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		return $this->parse_calendar_list( $response['body'] );
	}

	/**
	 * Finds the current principal URL for the account.
	 *
	 * @return string|WP_Error
	 */
	function discover_principal() {
		$response = $this->request( 'PROPFIND', self::BASE_URL . '/', '', array( 'Depth' => '0' ) );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		if ( preg_match( '#<current-user-principal>\s*<href>([^<]+)</href>#i', $response['body'], $matches ) ) {
			return $this->absolutise( trim( $matches[1] ) );
		}

		// iCloud always exposes the principal under /<dsid>/principal/.
		if ( preg_match( '#^/\d+/principal/#', wp_parse_url( self::BASE_URL, PHP_URL_PATH ) . '' ) ) {
			return self::BASE_URL . '/';
		}

		return new WP_Error( 'wcrb_caldav_principal', __( 'Could not discover the Apple calendar principal URL.', 'computer-repair-shop' ) );
	}

	/**
	 * Finds the calendar home set URL.
	 *
	 * @param string $principal Principal URL.
	 * @return string|WP_Error
	 */
	function discover_calendar_home( $principal ) {
		$body = '<?xml version="1.0" encoding="utf-8" ?>
<d:propfind xmlns:d="DAV:" xmlns:c="urn:ietf:params:xml:ns:caldav">
	<d:prop>
		<c:calendar-home-set />
	</d:prop>
</d:propfind>';

		$response = $this->request(
			'PROPFIND',
			$principal,
			$body,
			array(
				'Depth'        => '0',
				'Content-Type' => 'application/xml; charset=utf-8',
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		if ( preg_match( '#<calendar-home-set>.*?<href>([^<]+)</href>#is', $response['body'], $matches ) ) {
			return $this->absolutise( trim( $matches[1] ) );
		}

		return new WP_Error( 'wcrb_caldav_home', __( 'Could not discover the Apple calendar home URL.', 'computer-repair-shop' ) );
	}

	/**
	 * Parses a PROPFIND multistatus response into calendar entries.
	 */
	function parse_calendar_list( $xml ) {
		$calendars = array();

		if ( empty( $xml ) ) {
			return $calendars;
		}

		$use_errors = libxml_use_internal_errors( true );
		$document   = simplexml_load_string( $xml );
		libxml_use_internal_errors( $use_errors );

		if ( false === $document ) {
			return $calendars;
		}

		$document->registerXPathNamespace( 'd', 'DAV:' );
		$document->registerXPathNamespace( 'c', 'urn:ietf:params:xml:ns:caldav' );

		$responses = $document->xpath( '//d:response' );

		if ( empty( $responses ) ) {
			return $calendars;
		}

		foreach ( $responses as $response ) {
			$response->registerXPathNamespace( 'd', 'DAV:' );
			$response->registerXPathNamespace( 'c', 'urn:ietf:params:xml:ns:caldav' );

			// Only collect real calendars (VEVENT capable), not the home collection.
			$is_calendar = $response->xpath( './/d:resourcetype/c:calendar' );

			if ( empty( $is_calendar ) ) {
				continue;
			}

			$components = $response->xpath( './/c:supported-calendar-component-set/c:comp' );

			if ( ! empty( $components ) ) {
				$supports_vevent = false;

				foreach ( $components as $component ) {
					$attributes = $component->attributes();
					if ( isset( $attributes['name'] ) && 'VEVENT' === strtoupper( (string) $attributes['name'] ) ) {
						$supports_vevent = true;
						break;
					}
				}

				if ( ! $supports_vevent ) {
					continue;
				}
			}

			$hrefs = $response->xpath( './d:href' );

			if ( empty( $hrefs ) ) {
				continue;
			}

			$names = $response->xpath( './/d:displayname' );

			$calendars[] = array(
				'url'  => $this->absolutise( trim( (string) $hrefs[0] ) ),
				'name' => ! empty( $names ) ? trim( (string) $names[0] ) : __( 'Untitled calendar', 'computer-repair-shop' ),
			);
		}

		return $calendars;
	}

	/**
	 * Turns a CalDAV href into an absolute URL.
	 */
	function absolutise( $href ) {
		if ( 0 === strpos( $href, 'http' ) ) {
			return $href;
		}

		if ( 0 !== strpos( $href, '/' ) ) {
			$href = '/' . $href;
		}

		return self::BASE_URL . $href;
	}

	/* ---------------------------------------------------------------------
	 * Event push
	 * ------------------------------------------------------------------ */

	/**
	 * Creates or updates the remote event for a neutral event array.
	 *
	 * @param array  $event        Event from WCRB_APPOINTMENT_CALENDAR::get_event().
	 * @param string $remote_url   Existing remote event URL, empty for a new one.
	 * @return array|WP_Error [ 'remote_event_id' => url, 'created' => bool ]
	 */
	function push_event( $event, $remote_url = '' ) {
		$credentials = $this->get_credentials();

		if ( ! $this->is_configured() ) {
			return new WP_Error( 'wcrb_caldav_not_configured', __( 'Apple calendar is not configured yet.', 'computer-repair-shop' ) );
		}

		$calendar = WCRB_APPOINTMENT_CALENDAR::getInstance();
		$vevent   = $calendar->build_vevent( $event );

		$ics = "BEGIN:VCALENDAR\r\n"
			. "VERSION:2.0\r\n"
			. "PRODID:-//RepairBuddy//Calendar Sync//EN\r\n"
			. "CALSCALE:GREGORIAN\r\n"
			. $vevent . "\r\n"
			. "END:VCALENDAR\r\n";

		$ics = $calendar->fold_lines( $ics );

		$is_new = empty( $remote_url );

		if ( $is_new ) {
			$uid  = $event['source_type'] . '-' . $event['source_id'] . '-' . substr( md5( wp_generate_password( 20, false ) ), 0, 8 );
			$name = $uid . '.ics';

			// CalDAV PUT to a fresh filename creates the resource.
			$url = trailingslashit( $credentials['calendar'] ) . $name;
		} else {
			$url = $remote_url;
		}

		$response = $this->request(
			'PUT',
			$url,
			$ics,
			array(
				'Content-Type' => 'text/calendar; charset=utf-8',
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		// 201 Created or 204 No Content are both success.
		if ( ! in_array( (int) $response['code'], array( 201, 204, 200 ), true ) ) {
			return new WP_Error(
				'wcrb_caldav_put',
				sprintf(
					/* translators: %d: HTTP status code. */
					__( 'Apple rejected the event (HTTP %d).', 'computer-repair-shop' ),
					(int) $response['code']
				)
			);
		}

		return array(
			'remote_event_id' => $url,
			'created'         => $is_new,
		);
	}

	/**
	 * Deletes a remote event.
	 */
	function delete_event( $remote_url ) {
		if ( empty( $remote_url ) ) {
			return true;
		}

		$response = $this->request( 'DELETE', $remote_url );

		if ( is_wp_error( $response ) ) {
			// A missing event is already gone as far as we are concerned.
			if ( 404 === (int) $response->get_error_code() ) {
				return true;
			}
			return $response;
		}

		return true;
	}

	/**
	 * Verifies the credentials by listing calendars.
	 *
	 * @return array|WP_Error
	 */
	function test_connection() {
		return $this->list_calendars();
	}
}

endif;
