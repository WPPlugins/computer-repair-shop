<?php
/**
 * Appointment Calendar (ICS / Add to Calendar)
 *
 * Builds iCalendar (RFC 5545) files and the "add to calendar" deep links for
 * Google Calendar, Microsoft Outlook and Apple Calendar from an appointment
 * row of the {prefix}wc_cr_appointments table.
 *
 * @package computer-repair-shop
 * @version 1.0
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WCRB_APPOINTMENT_CALENDAR' ) ) :

class WCRB_APPOINTMENT_CALENDAR {

	private static $instance = NULL;

	static public function getInstance() {
		if ( self::$instance === NULL ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	function __construct() {
		add_action( 'init', array( $this, 'maybe_serve_ics' ) );
	}

	/* ---------------------------------------------------------------------
	 * ICS download endpoint
	 * ------------------------------------------------------------------ */

	/**
	 * Serves ?wcrb_appointment_ics=ID&key=HASH as a downloadable calendar file.
	 *
	 * The key is an HMAC of the appointment id + date so a public link cannot
	 * be used to enumerate other appointments.
	 */
	function maybe_serve_ics() {
		if ( ! isset( $_GET['wcrb_appointment_ics'] ) ) {
			return;
		}

		$appointment_id = absint( $_GET['wcrb_appointment_ics'] );
		$key            = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';

		if ( empty( $appointment_id ) ) {
			wp_die( esc_html__( 'Invalid appointment.', 'computer-repair-shop' ), '', array( 'response' => 400 ) );
		}

		$appointment = $this->get_appointment( $appointment_id );
		if ( empty( $appointment ) ) {
			wp_die( esc_html__( 'Appointment not found.', 'computer-repair-shop' ), '', array( 'response' => 404 ) );
		}

		if ( ! hash_equals( $this->get_ics_key( $appointment ), $key ) ) {
			wp_die( esc_html__( 'This calendar link is not valid.', 'computer-repair-shop' ), '', array( 'response' => 403 ) );
		}

		if ( 'trashed' === $appointment->status || 'cancelled' === $appointment->status ) {
			wp_die( esc_html__( 'This appointment is no longer active.', 'computer-repair-shop' ), '', array( 'response' => 410 ) );
		}

		$ics      = $this->get_ics( $appointment );
		$filename = 'appointment-' . sanitize_file_name( $this->get_reference( $appointment ) ) . '.ics';

		nocache_headers();
		header( 'Content-Type: text/calendar; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		header( 'Content-Length: ' . strlen( $ics ) );

		echo $ics; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- plain text calendar payload.
		exit;
	}

	/**
	 * Signed key used to protect the ICS download link.
	 */
	function get_ics_key( $appointment ) {
		$appointment_id = is_object( $appointment ) ? ( isset( $appointment->appointment_id ) ? $appointment->appointment_id : 0 ) : absint( $appointment );
		if ( empty( $appointment_id ) ) {
			return '';
		}
		if ( is_object( $appointment ) ) {
			$date = isset( $appointment->appointment_date ) ? $appointment->appointment_date : '';
		} else {
			$row  = $this->get_appointment( $appointment_id );
			$date = ( ! empty( $row ) ) ? $row->appointment_date : '';
		}
		return wp_hash( 'wcrb_appointment_ics|' . $appointment_id . '|' . $date );
	}

	/**
	 * Returns the public download URL for the appointment ICS file.
	 */
	function get_ics_url( $appointment ) {
		if ( is_object( $appointment ) ) {
			return add_query_arg(
				array(
					'wcrb_appointment_ics' => $appointment->appointment_id,
					'key'                  => $this->get_ics_key( $appointment ),
				),
				home_url( '/' )
			);
		}
		$row = $this->get_appointment( $appointment );
		if ( empty( $row ) ) {
			return '';
		}
		return add_query_arg(
			array(
				'wcrb_appointment_ics' => $row->appointment_id,
				'key'                  => $this->get_ics_key( $row ),
			),
			home_url( '/' )
		);
	}

	/* ---------------------------------------------------------------------
	 * Data helpers
	 * ------------------------------------------------------------------ */

	/**
	 * Loads a single appointment row.
	 */
	function get_appointment( $appointment_id ) {
		if ( ! function_exists( 'WC_CR_APPOINTMENTS_MANAGEMENT' ) ) {
			return NULL;
		}
		return WC_CR_APPOINTMENTS_MANAGEMENT()->get_appointment( absint( $appointment_id ) );
	}

	/**
	 * Human readable appointment reference (APT-YYYY-NNNN).
	 */
	function get_reference( $appointment ) {
		if ( is_object( $appointment ) && ! empty( $appointment->appointment_number ) ) {
			return $appointment->appointment_number;
		}
		return (string) get_the_title( 0 );
	}

	/**
	 * Normalises the stored "HH:mm - HH:mm" value and returns a [ start, end ]
	 * pair of H:i strings. Handles legacy 12 hour values like "9:00 am - 9:30 am".
	 */
	function parse_time_range( $appointment ) {
		$raw = isset( $appointment->appointment_time ) ? (string) $appointment->appointment_time : '';

		$start = '';
		$end   = '';

		if ( false !== strpos( $raw, ' - ' ) ) {
			$parts = explode( ' - ', $raw, 2 );
			$start = $this->normalise_time( $parts[0] );
			$end   = $this->normalise_time( $parts[1] );
		} else {
			$start = $this->normalise_time( $raw );
		}

		if ( empty( $start ) ) {
			$start = '09:00';
		}

		if ( empty( $end ) ) {
			$duration = ! empty( $appointment->duration_minutes ) ? absint( $appointment->duration_minutes ) : 60;
			$end      = gmdate( 'H:i', strtotime( $start ) + ( $duration * MINUTE_IN_SECONDS ) );
		}

		return array( $start, $end );
	}

	/**
	 * Converts a stored time value to H:i.
	 */
	function normalise_time( $value ) {
		$value = trim( (string) $value );
		if ( '' === $value ) {
			return '';
		}
		if ( preg_match( '/^\d{1,2}:\d{2}$/', $value ) ) {
			$parts = explode( ':', $value );
			return sprintf( '%02d:%02d', (int) $parts[0], (int) $parts[1] );
		}
		$timestamp = strtotime( $value );
		if ( false === $timestamp ) {
			return '';
		}
		return gmdate( 'H:i', $timestamp );
	}

	/**
	 * Returns start / end DateTimeImmutable objects in the site timezone.
	 */
	function get_event_range( $appointment ) {
		$timezone = $this->get_timezone();
		list( $start_time, $end_time ) = $this->parse_time_range( $appointment );

		$date = isset( $appointment->appointment_date ) ? $appointment->appointment_date : '';

		try {
			$start = new DateTimeImmutable( trim( $date . ' ' . $start_time ), $timezone );
			$end   = new DateTimeImmutable( trim( $date . ' ' . $end_time ), $timezone );
		} catch ( Exception $e ) {
			$start = new DateTimeImmutable( 'now', $timezone );
			$end   = $start->modify( '+1 hour' );
		}

		if ( $end <= $start ) {
			$end = $start->modify( '+1 hour' );
		}

		return array( $start, $end );
	}

	/**
	 * Site timezone.
	 */
	function get_timezone() {
		if ( function_exists( 'wp_timezone' ) ) {
			return wp_timezone();
		}
		return new DateTimeZone( 'UTC' );
	}

	/**
	 * Human friendly appointment type label.
	 */
	function get_type_label( $appointment ) {
		$type = isset( $appointment->appointment_type ) ? $appointment->appointment_type : 'store';

		if ( function_exists( 'WC_CR_APPOINTMENTS_MANAGEMENT' ) ) {
			$types = WC_CR_APPOINTMENTS_MANAGEMENT()->get_appointment_types();
			if ( is_array( $types ) ) {
				foreach ( $types as $key => $value ) {
					$slug  = is_array( $value ) ? ( isset( $value['value'] ) ? $value['value'] : $key ) : $key;
					$label = is_array( $value ) ? ( isset( $value['label'] ) ? $value['label'] : ( isset( $value['title'] ) ? $value['title'] : $value ) ) : $value;
					if ( $slug === $type && is_string( $label ) ) {
						return $label;
					}
				}
			}
		}

		$fallbacks = array(
			'store'  => __( 'In store appointment', 'computer-repair-shop' ),
			'pickup' => __( 'Device pickup', 'computer-repair-shop' ),
			'onsite' => __( 'On-site visit', 'computer-repair-shop' ),
			'ship'   => __( 'Shipping drop off', 'computer-repair-shop' ),
		);

		return isset( $fallbacks[ $type ] ) ? $fallbacks[ $type ] : ucfirst( $type );
	}

	/**
	 * Where the appointment takes place.
	 */
	function get_location( $appointment ) {
		if ( ! empty( $appointment->location_details ) ) {
			return $this->clean_text( $appointment->location_details );
		}

		$business_parts = array();
		$name           = wp_unslash( get_option( 'wc_rb_business_name' ) );
		$address        = wp_unslash( get_option( 'wc_rb_business_address' ) );

		if ( ! empty( $name ) ) {
			$business_parts[] = $name;
		}
		if ( ! empty( $address ) ) {
			$business_parts[] = $address;
		}

		return implode( ', ', $business_parts );
	}

	/**
	 * Strips HTML and collapses whitespace so text is safe for ICS / URLs.
	 */
	function clean_text( $text ) {
		$text = wp_strip_all_tags( (string) $text );
		$text = html_entity_decode( wp_unslash( $text ), ENT_QUOTES, 'UTF-8' );
		return trim( preg_replace( '/\s+/', ' ', $text ) );
	}

	/**
	 * Short description used by the calendar links.
	 */
	function get_summary( $appointment ) {
		$type = $this->get_type_label( $appointment );
		$ref  = $this->get_reference( $appointment );

		/* translators: 1: appointment type, 2: appointment reference number. */
		return $this->clean_text( sprintf( __( '%1$s (%2$s)', 'computer-repair-shop' ), $type, $ref ) );
	}

	/**
	 * Longer description used by the calendar links.
	 */
	function get_description( $appointment ) {
		list( $start ) = $this->get_event_range( $appointment );

		$lines   = array();
		$lines[] = sprintf( /* translators: %s: appointment reference number */ __( 'Appointment: %s', 'computer-repair-shop' ), $this->get_reference( $appointment ) );
		$lines[] = sprintf( /* translators: %s: appointment type label */ __( 'Type: %s', 'computer-repair-shop' ), $this->get_type_label( $appointment ) );
		$lines[] = sprintf( /* translators: %s: appointment date */ __( 'Date: %s', 'computer-repair-shop' ), wp_date( get_option( 'date_format' ), $start->getTimestamp() ) );
		$lines[] = sprintf( /* translators: %s: appointment time */ __( 'Time: %s', 'computer-repair-shop' ), wp_date( get_option( 'time_format' ), $start->getTimestamp() ) );

		$location = $this->get_location( $appointment );
		if ( ! empty( $location ) ) {
			$lines[] = sprintf( /* translators: %s: appointment location */ __( 'Location: %s', 'computer-repair-shop' ), $location );
		}

		if ( ! empty( $appointment->notes ) ) {
			$lines[] = sprintf( /* translators: %s: appointment notes */ __( 'Notes: %s', 'computer-repair-shop' ), $this->clean_text( $appointment->notes ) );
		}

		if ( ! empty( $appointment->job_id ) ) {
			$job_number  = $this->get_job_number( $appointment->job_id );
			$case_number = get_post_meta( $appointment->job_id, '_case_number', true );

			if ( ! empty( $job_number ) ) {
				$lines[] = sprintf( /* translators: %s: job number */ __( 'Job ID: %s', 'computer-repair-shop' ), $job_number );
			}

			if ( ! empty( $case_number ) ) {
				$lines[] = sprintf( /* translators: %s: case number */ __( 'Case number: %s', 'computer-repair-shop' ), $case_number );
			}
		}

		$lines[] = '';
		$lines[] = get_bloginfo( 'name' );

		return $this->clean_text( implode( "\n", $lines ) );
	}

	/* ---------------------------------------------------------------------
	 * ICS output
	 * ------------------------------------------------------------------ */

	/**
	 * Builds the RFC 5545 calendar payload.
	 */
	function get_ics( $appointment ) {
		list( $start, $end ) = $this->get_event_range( $appointment );

		$date_start = $start->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Ymd\THis\Z' );
		$date_end   = $end->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Ymd\THis\Z' );
		$stamp      = gmdate( 'Ymd\THis\Z' );

		$uid        = 'appointment-' . $appointment->appointment_id . '@' . $this->get_host();
		$summary    = $this->get_summary( $appointment );
		$location   = $this->get_location( $appointment );
		$desc       = $this->get_description( $appointment );
		$organizer  = $this->get_organizer_email();
		$organizer_name = wp_unslash( get_option( 'wc_rb_business_name' ) );
		$status     = ( 'cancelled' === $appointment->status || 'trashed' === $appointment->status ) ? 'CANCELLED' : 'CONFIRMED';

		$lines   = array();
		$lines[] = 'BEGIN:VCALENDAR';
		$lines[] = 'VERSION:2.0';
		$lines[] = 'PRODID:-//RepairBuddy//Appointments//EN';
		$lines[] = 'CALSCALE:GREGORIAN';
		$lines[] = 'METHOD:PUBLISH';
		$lines[] = 'X-WR-CALNAME:' . $this->escape_ics( get_bloginfo( 'name' ) );
		$lines[] = 'BEGIN:VEVENT';
		$lines[] = 'UID:' . $this->escape_ics( $uid );
		$lines[] = 'DTSTAMP:' . $stamp;
		$lines[] = 'DTSTART:' . $date_start;
		$lines[] = 'DTEND:' . $date_end;
		$lines[] = 'SUMMARY:' . $this->escape_ics( $summary );
		$lines[] = 'DESCRIPTION:' . $this->escape_ics( $desc );

		if ( ! empty( $location ) ) {
			$lines[] = 'LOCATION:' . $this->escape_ics( $location );
		}

		if ( ! empty( $organizer ) ) {
			// A parameter value containing , ; : or a quote must be double
			// quoted (RFC 5545 §3.1) or Outlook drops the whole ORGANIZER.
			$org = 'mailto:' . $organizer;

			if ( ! empty( $organizer_name ) ) {
				$cn  = $this->escape_ics( $organizer_name );
				$cn  = str_replace( '"', "'", $cn );
				$org = 'CN="' . $cn . '":mailto:' . $organizer;
			}

			$lines[] = 'ORGANIZER;' . $org;
		}

		$lines[] = 'STATUS:' . $status;
		$lines[] = 'TRANSP:OPAQUE';
		$lines[] = 'SEQUENCE:0';
		$lines[] = 'BEGIN:VALARM';
		$lines[] = 'ACTION:DISPLAY';
		$lines[] = 'DESCRIPTION:' . $this->escape_ics( $summary );
		$lines[] = 'TRIGGER:-PT1H';
		$lines[] = 'END:VALARM';
		$lines[] = 'END:VEVENT';
		$lines[] = 'END:VCALENDAR';

		$output = implode( "\r\n", $lines ) . "\r\n";

		return $this->fold_lines( $output );
	}

	/**
	 * RFC 5545 §3.1 line folding.
	 *
	 * Content lines must be no longer than 75 OCTETS (not characters). A long
	 * line is split and continued on the next line, which must begin with a
	 * single space. The fold may never land between a backslash and the
	 * character it escapes, and must never split a multi-byte UTF-8 character.
	 *
	 * Outlook validates this strictly and refuses the whole file if a line is
	 * malformed, so the folding has to be exact.
	 */
	function fold_lines( $content ) {
		$lines  = explode( "\r\n", $content );
		$output = array();

		foreach ( $lines as $line ) {
			// Nothing to do for empty or short lines.
			if ( strlen( $line ) <= 75 ) {
				$output[] = $line;
				continue;
			}

			$first    = true;
			$remaining = $line;

			while ( '' !== $remaining ) {
				// The first line may hold 75 octets; continuations get 74
				// because the leading space occupies one octet.
				$limit = $first ? 75 : 74;

				if ( strlen( $remaining ) <= $limit ) {
					$output[]  = ( $first ? '' : ' ' ) . $remaining;
					break;
				}

				$chunk = $this->fold_chunk( $remaining, $limit );

				$output[]  = ( $first ? '' : ' ' ) . $chunk;
				$remaining = substr( $remaining, strlen( $chunk ) );
				$first     = false;
			}
		}

		return implode( "\r\n", $output );
	}

	/**
	 * Takes at most $limit octets from the start of $string without breaking
	 * a UTF-8 character or an escaped character pair.
	 */
	function fold_chunk( $string, $limit ) {
		$chunk = mb_strcut( $string, 0, $limit, 'UTF-8' );

		// mb_strcut can leave a dangling backslash when the escape pair is
		// split, which corrupts the value. Trim back until the chunk does not
		// end with an odd number of backslashes.
		while ( '' !== $chunk ) {
			$trailing = strlen( $chunk ) - strlen( rtrim( $chunk, '\\' ) );

			if ( $trailing % 2 === 0 ) {
				break;
			}

			$chunk = mb_strcut( $chunk, 0, max( 1, mb_strlen( $chunk, 'UTF-8' ) - 1 ), 'UTF-8' );
		}

		// Never return an empty chunk, otherwise the loop cannot terminate.
		if ( '' === $chunk ) {
			$chunk = mb_strcut( $string, 0, 1, 'UTF-8' );
		}

		return $chunk;
	}

	/**
	 * Escapes a value for an ICS property.
	 */
	function escape_ics( $value ) {
		$value = (string) $value;
		$value = str_replace( "\\", "\\\\", $value );
		$value = str_replace( ';', '\\;', $value );
		$value = str_replace( ',', '\\,', $value );
		$value = str_replace( "\r\n", "\\n", $value );
		$value = str_replace( "\n", "\\n", $value );
		$value = str_replace( "\r", "\\n", $value );
		return $value;
	}

	/* ---------------------------------------------------------------------
	 * Provider deep links
	 * ------------------------------------------------------------------ */

	/**
	 * Store owner email used as the calendar event organizer.
	 */
	function get_organizer_email() {
		$email = function_exists( 'wcrb_admin_email' ) ? wcrb_admin_email( '' ) : get_option( 'admin_email' );
		return is_email( $email ) ? $email : '';
	}

	/**
	 * Host used inside the ICS UID.
	 */
	function get_host() {
		$host = wp_parse_url( home_url( '/' ), PHP_URL_HOST );
		return ! empty( $host ) ? $host : 'localhost';
	}

	/**
	 * Google, Outlook (Microsoft 365 / Live) and Apple calendar links.
	 *
	 * @return array
	 */
	function get_links( $appointment ) {
		list( $start, $end ) = $this->get_event_range( $appointment );

		$start_utc = $start->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Ymd\THis\Z' );
		$end_utc   = $end->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Ymd\THis\Z' );
		$summary   = $this->get_summary( $appointment );
		$desc      = $this->get_description( $appointment );
		$location  = $this->get_location( $appointment );

		$google = add_query_arg(
			array(
				'action'   => 'TEMPLATE',
				'text'     => rawurlencode( $summary ),
				'dates'    => rawurlencode( $start_utc . '/' . $end_utc ),
				'details'  => rawurlencode( $desc ),
				'location' => rawurlencode( $location ),
			),
			'https://calendar.google.com/calendar/render'
		);

		$outlook_params = array(
			'path'     => '/calendar/action/compose',
			'rru'      => 'addevent',
			'subject'  => rawurlencode( $summary ),
			'startdt'  => rawurlencode( $start_utc ),
			'enddt'    => rawurlencode( $end_utc ),
			'body'     => rawurlencode( $desc ),
			'location' => rawurlencode( $location ),
		);

		$outlook = add_query_arg( $outlook_params, 'https://outlook.live.com/calendar/0/deeplink/compose' );
		$office  = add_query_arg( $outlook_params, 'https://outlook.office.com/calendar/0/deeplink/compose' );

		return array(
			'google'          => $google,
			'outlook'         => $outlook,
			'office365'       => $office,
			'apple'           => $this->get_ics_url( $appointment ),
			'ics'             => $this->get_ics_url( $appointment ),
			'start_utc'       => $start_utc,
			'end_utc'         => $end_utc,
			'summary'         => $summary,
			'location'        => $location,
			'description'     => $desc,
		);
	}

	/**
	 * Buttons markup used inside emails and on the booking confirmation.
	 *
	 * @param object $appointment Appointment row.
	 * @param string $context     'email' or 'web'.
	 */
	function get_buttons_html( $appointment, $context = 'email' ) {
		$links = $this->get_links( $appointment );

		if ( 'email' === $context ) {
			$button_style = 'display:inline-block;margin:0 6px 8px 0;padding:10px 16px;background:#1f6feb;color:#ffffff;text-decoration:none;border-radius:4px;font-family:Arial,Helvetica,sans-serif;font-size:14px;font-weight:bold;';
			$wrap_style   = 'text-align:left;padding:4px 0 12px 0;';
		} else {
			$button_style = 'display:inline-block;margin:0 8px 8px 0;padding:10px 16px;background:#1f6feb;color:#ffffff;text-decoration:none;border-radius:4px;font-size:14px;font-weight:bold;';
			$wrap_style   = 'margin-top:14px;';
		}

		$html  = '<div class="wcrb-appointment-calendar" style="' . esc_attr( $wrap_style ) . '">';
		$html .= '<a rel="noopener noreferrer" target="_blank" style="' . esc_attr( $button_style ) . '" href="' . esc_url( $links['google'] ) . '">' . esc_html__( 'Add to Google Calendar', 'computer-repair-shop' ) . '</a>';
		$html .= '<a rel="noopener noreferrer" target="_blank" style="' . esc_attr( $button_style ) . '" href="' . esc_url( $links['outlook'] ) . '">' . esc_html__( 'Add to Outlook', 'computer-repair-shop' ) . '</a>';
		$html .= '<a rel="noopener noreferrer" style="' . esc_attr( $button_style ) . '" href="' . esc_url( $links['apple'] ) . '">' . esc_html__( 'Add to Apple Calendar', 'computer-repair-shop' ) . '</a>';
		$html .= '</div>';

		return $html;
	}

	/**
	 * Plain key => url map used by the booking system JS.
	 */
	function get_links_for_js( $appointment ) {
		$links = $this->get_links( $appointment );

		return array(
			'google'          => $links['google'],
			'outlook'         => $links['outlook'],
			'office365'       => $links['office365'],
			'apple'           => $links['apple'],
		);
	}

	/* ---------------------------------------------------------------------
	 * Universal event model (appointments, jobs and estimates)
	 *
	 * The auto sync feature needs one neutral shape for all three sources so
	 * the providers only have to understand a single array.
	 * ------------------------------------------------------------------ */

	/**
	 * Meta keys holding the schedulable date for a job or an estimate.
	 *
	 * @return array
	 */
	function get_job_date_fields() {
		return array(
			'delivery_date'     => __( 'Delivery date', 'computer-repair-shop' ),
			'pickup_date'       => __( 'Pickup date', 'computer-repair-shop' ),
			'next_service_date' => __( 'Next service date', 'computer-repair-shop' ),
		);
	}

	/**
	 * Meta key used for a job / estimate.
	 */
	function get_job_date_meta_key( $date_field ) {
		$date_field = sanitize_key( $date_field );

		$allowed = array( 'delivery_date', 'pickup_date', 'next_service_date' );

		if ( ! in_array( $date_field, $allowed, true ) ) {
			return '_delivery_date';
		}

		return '_' . $date_field;
	}

	/**
	 * Builds a neutral event array.
	 *
	 * @param string $source_type 'appointment', 'job' or 'estimate'.
	 * @param int    $source_id   Row id / post id.
	 * @param string $date_field  Job / estimate date field to use.
	 * @return array|false
	 */
	function get_event( $source_type, $source_id, $date_field = 'delivery_date' ) {
		switch ( $source_type ) {
			case 'appointment':
				return $this->get_appointment_event( $source_id );
			case 'job':
				return $this->get_post_event( $source_id, $date_field, 'rep_jobs' );
			case 'estimate':
				return $this->get_post_event( $source_id, $date_field, 'rep_estimates' );
		}

		return false;
	}

	/**
	 * Event array for an appointment row.
	 *
	 * @return array|false
	 */
	function get_appointment_event( $appointment_id ) {
		$appointment = $this->get_appointment( $appointment_id );

		if ( empty( $appointment ) ) {
			return false;
		}

		if ( in_array( $appointment->status, array( 'trashed', 'cancelled' ), true ) ) {
			return false;
		}

		list( $start, $end ) = $this->get_event_range( $appointment );

		$customer = ! empty( $appointment->customer_full_name ) ? $appointment->customer_full_name : ( isset( $appointment->customer_name ) ? $appointment->customer_name : '' );

		$summary = sprintf(
			/* translators: 1: appointment type, 2: appointment reference number. */
			__( '%1$s (%2$s)', 'computer-repair-shop' ),
			$this->get_type_label( $appointment ),
			$this->get_reference( $appointment )
		);

		if ( ! empty( $customer ) ) {
			$summary .= ' - ' . $customer;
		}

		return array(
			'source_type' => 'appointment',
			'source_id'   => (int) $appointment->appointment_id,
			'job_id'      => ! empty( $appointment->job_id ) ? (int) $appointment->job_id : 0,
			'start'       => $start->format( 'Y-m-d H:i:s' ),
			'end'         => $end->format( 'Y-m-d H:i:s' ),
			'all_day'     => false,
			'summary'     => $this->clean_text( $summary ),
			'location'    => $this->get_location( $appointment ),
			'description' => $this->get_description( $appointment ),
			'status'      => $appointment->status,
		);
	}

	/**
	 * Event array for a job or an estimate, using the chosen date field.
	 *
	 * Jobs and estimates only store a DATE (Y-m-d), so these become all-day
	 * events.
	 *
	 * @return array|false
	 */
	function get_post_event( $post_id, $date_field = 'delivery_date', $expected_type = '' ) {
		$post = get_post( $post_id );

		if ( empty( $post ) ) {
			return false;
		}

		if ( ! empty( $expected_type ) && $post->post_type !== $expected_type ) {
			return false;
		}

		if ( ! in_array( $post->post_type, array( 'rep_jobs', 'rep_estimates' ), true ) ) {
			return false;
		}

		if ( in_array( $post->post_status, array( 'trash', 'auto-draft', 'inherit' ), true ) ) {
			return false;
		}

		$meta_key = $this->get_job_date_meta_key( $date_field );
		$date_string = $this->get_post_event_date( $meta_key, $post->ID );

		if ( empty( $date_string ) ) {
			return false;
		}

		$source_type = ( 'rep_estimates' === $post->post_type ) ? 'estimate' : 'job';

		$date_label = __( 'Delivery date', 'computer-repair-shop' );
		$date_fields = $this->get_job_date_fields();
		if ( isset( $date_fields[ $date_field ] ) ) {
			$date_label = $date_fields[ $date_field ];
		}

		$customer = $this->get_post_customer_label( $post->ID );
		$case     = get_post_meta( $post->ID, '_case_number', true );

		if ( 'estimate' === $source_type ) {
			$summary = sprintf(
				/* translators: 1: estimate id, 2: customer name. */
				__( 'Estimate #%1$d - %2$s', 'computer-repair-shop' ),
				$post->ID,
				$customer
			);
		} else {
			$summary = sprintf(
				/* translators: 1: job id, 2: customer name. */
				__( 'Job #%1$d - %2$s', 'computer-repair-shop' ),
				$post->ID,
				$customer
			);
		}

		$description_lines   = array();
		$description_lines[] = sprintf( /* translators: 1: day label, 2: formatted date */ __( '%1$s: %2$s', 'computer-repair-shop' ), $date_label, $this->format_date_string( $date_string ) );

		if ( ! empty( $case ) ) {
			$description_lines[] = sprintf( /* translators: %s: case number */ __( 'Case number: %s', 'computer-repair-shop' ), $case );
		}

		if ( ! empty( $customer ) ) {
			$description_lines[] = sprintf( /* translators: %s: customer name */ __( 'Customer: %s', 'computer-repair-shop' ), $customer );
		}

		$status_label = get_post_meta( $post->ID, '_wc_order_status_label', true );
		if ( empty( $status_label ) ) {
			$status_label = get_post_meta( $post->ID, '_wc_order_status', true );
		}
		if ( ! empty( $status_label ) ) {
			$description_lines[] = sprintf( /* translators: %s: appointment status label */ __( 'Status: %s', 'computer-repair-shop' ), $status_label );
		}

		$description_lines[] = '';
		$description_lines[] = get_bloginfo( 'name' );

		$event = array(
			'source_type' => $source_type,
			'source_id'   => (int) $post->ID,
			'job_id'      => ( 'job' === $source_type ) ? (int) $post->ID : 0,
			'start'       => $date_string . ' 00:00:00',
			'end'         => $date_string . ' 23:59:59',
			'all_day'     => true,
			'date'        => $date_string,
			'summary'     => $this->clean_text( $summary ),
			'location'    => '',
			'description' => $this->clean_text( implode( "\n", $description_lines ) ),
			'status'      => $post->post_status,
			'date_field'  => $date_field,
		);

		return $event;
	}

	/**
	 * Reads a job / estimate date meta value and returns it as Y-m-d.
	 *
	 * These values are calendar dates, not points in time. They must be used
	 * verbatim - converting them through a timestamp shifts the date by one day
	 * for every timezone east of UTC.
	 *
	 * @return string Empty when the value is missing or unusable.
	 */
	function get_post_event_date( $meta_key, $post_id ) {
		$raw = trim( (string) get_post_meta( $post_id, $meta_key, true ) );

		return $this->normalise_date_string( $raw );
	}

	/**
	 * Normalises a stored date to Y-m-d without any timezone conversion.
	 *
	 * @return string Empty when the value cannot be interpreted as a date.
	 */
	function normalise_date_string( $raw ) {
		$raw = trim( (string) $raw );

		if ( '' === $raw ) {
			return '';
		}

		// Native date inputs always post Y-m-d - the common and safest case.
		if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $raw ) ) {
			$date = DateTimeImmutable::createFromFormat( '!Y-m-d', $raw );

			// Reject impossible dates such as 2026-02-31.
			if ( false !== $date && $date->format( 'Y-m-d' ) === $raw ) {
				return $raw;
			}

			return '';
		}

		// Fall back to parsing, then re-emit as Y-m-d with no timezone maths.
		$timestamp = strtotime( $raw );

		if ( false === $timestamp ) {
			return '';
		}

		return wp_date( 'Y-m-d', $timestamp );
	}

	/**
	 * Formats a Y-m-d string for display using the WordPress date format.
	 */
	function format_date_string( $date_string ) {
		if ( empty( $date_string ) ) {
			return '';
		}

		$date = DateTimeImmutable::createFromFormat( '!Y-m-d', $date_string );

		if ( false === $date ) {
			return $date_string;
		}

		return $date->format( get_option( 'date_format' ) );
	}

	/**
	 * Resolves the human-facing job number for a job post.
	 *
	 * Mirrors what the Jobs list and job editor display (the zero-padded
	 * database job id), not the WordPress post id.
	 *
	 * @param int $post_id Job post id.
	 * @return string
	 */
	function get_job_number( $post_id ) {
		$post_id = (int) $post_id;

		if ( empty( $post_id ) ) {
			return '';
		}

		if ( class_exists( 'WCRB_JOBS_MANAGER' ) ) {
			$jobs_manager = WCRB_JOBS_MANAGER::getInstance();
			$job_data     = $jobs_manager->get_job_display_data( $post_id );

			if ( ! empty( $job_data['formatted_job_number'] ) ) {
				return (string) $job_data['formatted_job_number'];
			}
		}

		return (string) $post_id;
	}

	/**
	 * Customer display label for a job / estimate.
	 */
	function get_post_customer_label( $post_id ) {
		$customer_id = get_post_meta( $post_id, '_customer', true );

		if ( empty( $customer_id ) ) {
			return '';
		}

		$user = get_userdata( $customer_id );

		if ( empty( $user ) ) {
			return '';
		}

		$name = trim( $user->first_name . ' ' . $user->last_name );

		return ! empty( $name ) ? $name : $user->display_name;
	}

	/**
	 * Builds a VEVENT block for a neutral event array.
	 *
	 * @param array $event     Event from get_event().
	 * @param bool  $with_alarm Whether to include the reminder alarm.
	 */
	function build_vevent( $event, $with_alarm = true ) {
		$timezone = $this->get_timezone();

		$start = new DateTimeImmutable( $event['start'], $timezone );
		$end   = new DateTimeImmutable( $event['end'], $timezone );

		$uid = $event['source_type'] . '-' . $event['source_id'] . '@' . $this->get_host();

		$lines   = array();
		$lines[] = 'BEGIN:VEVENT';
		$lines[] = 'UID:' . $this->escape_ics( $uid );
		$lines[] = 'DTSTAMP:' . gmdate( 'Ymd\THis\Z' );

		if ( ! empty( $event['all_day'] ) ) {
			$all_day_date = isset( $event['date'] ) ? $event['date'] : $start->format( 'Y-m-d' );
			$lines[]      = 'DTSTART;VALUE=DATE:' . str_replace( '-', '', $all_day_date );
			$lines[]      = 'DTEND;VALUE=DATE:' . str_replace( '-', '', gmdate( 'Y-m-d', strtotime( $all_day_date . ' +1 day' ) ) );
		} else {
			$lines[] = 'DTSTART:' . $start->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Ymd\THis\Z' );
			$lines[] = 'DTEND:' . $end->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Ymd\THis\Z' );
		}

		$lines[] = 'SUMMARY:' . $this->escape_ics( $event['summary'] );

		if ( ! empty( $event['description'] ) ) {
			$lines[] = 'DESCRIPTION:' . $this->escape_ics( $event['description'] );
		}

		if ( ! empty( $event['location'] ) ) {
			$lines[] = 'LOCATION:' . $this->escape_ics( $event['location'] );
		}

		$organizer = $this->get_organizer_email();
		if ( ! empty( $organizer ) ) {
			$organizer_name = $this->escape_ics( wp_unslash( get_option( 'wc_rb_business_name' ) ) );
			$organizer_name = str_replace( '"', "'", $organizer_name );
			$lines[]        = 'ORGANIZER;CN="' . $organizer_name . '":mailto:' . $organizer;
		}

		$lines[] = 'STATUS:' . ( 'cancelled' === $event['status'] ? 'CANCELLED' : 'CONFIRMED' );
		$lines[] = 'TRANSP:OPAQUE';

		if ( $with_alarm && empty( $event['all_day'] ) ) {
			$lines[] = 'BEGIN:VALARM';
			$lines[] = 'ACTION:DISPLAY';
			$lines[] = 'DESCRIPTION:' . $this->escape_ics( $event['summary'] );
			$lines[] = 'TRIGGER:-PT1H';
			$lines[] = 'END:VALARM';
		}

		$lines[] = 'END:VEVENT';

		return implode( "\r\n", $lines );
	}
}

endif;
