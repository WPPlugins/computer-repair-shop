<?php
/**
 * Appointment Notifications
 *
 * Sends the appointment confirmation email (store owner + customer when one
 * exists) and the appointment SMS whenever a new appointment is created.
 *
 * Every entry point writes appointments through
 * WC_CR_Appointments_Manager::add_appointment() which fires
 * `wcrb_appointment_created`, so this single listener covers the booking
 * system, the My Account screens, the job / estimate editor and wp-admin.
 *
 * @package computer-repair-shop
 * @version 1.0
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WCRB_APPOINTMENT_NOTIFICATIONS' ) ) :

class WCRB_APPOINTMENT_NOTIFICATIONS {

	private static $instance = NULL;

	/**
	 * Appointment ids already processed in this request.
	 */
	private $processed = array();

	static public function getInstance() {
		if ( self::$instance === NULL ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	function __construct() {
		add_action( 'wcrb_appointment_created', array( $this, 'handle_created_appointment' ), 10, 2 );
	}

	/* ---------------------------------------------------------------------
	 * Defaults
	 * ------------------------------------------------------------------ */

	/**
	 * Default subject / body / SMS text. Shared by the settings screen and the
	 * sender so a fresh install sends good English without saving anything.
	 *
	 * Bodies are plain text in the same style as the booking emails: line
	 * breaks are preserved with nl2br(), and only the designated block
	 * placeholders ({{appointment_details}}, {{calendar_buttons}},
	 * {{customer_details}}) print HTML.
	 *
	 * @return array
	 */
	public static function get_defaults() {
		$customer_body = 'Hello {{customer_full_name}},

Your appointment with {{site_name}} has been confirmed. The details are below.

{{appointment_details}}

Add this appointment to your calendar so you do not miss it:

{{calendar_buttons}}

If you need to change or cancel this appointment, please reply to this email or call us on {{store_phone}}.

Kind regards,
{{site_name}}';

		$admin_body = 'Hello,

A new appointment has been booked with {{site_name}}.

{{appointment_details}}

{{customer_details}}

Add this appointment to your calendar:

{{calendar_buttons}}';

		return array(
			'customer_subject' => 'Appointment confirmed for {{appointment_date}} at {{appointment_time}} - {{appointment_number}} - Job {{job_id}}',
			'customer_body'    => $customer_body,
			'admin_subject'    => 'New appointment booked - {{appointment_number}} - Job {{job_id}}',
			'admin_body'       => $admin_body,
			'sms_message'      => 'Hi {{customer_name}}, your appointment {{appointment_number}} is confirmed for {{appointment_date}} at {{appointment_time}}. Reply to this message to reschedule. - {{site_name}}',
		);
	}

	/**
	 * Returns a saved option falling back to the default.
	 */
	public static function get_option( $key ) {
		$defaults = self::get_defaults();

		$option_map = array(
			'customer_subject' => 'wcrb_appointment_email_subject_customer',
			'customer_body'    => 'wcrb_appointment_email_body_customer',
			'admin_subject'    => 'wcrb_appointment_email_subject_admin',
			'admin_body'       => 'wcrb_appointment_email_body_admin',
			'sms_message'      => 'wcrb_appointment_sms_message',
		);

		if ( ! isset( $option_map[ $key ] ) ) {
			return '';
		}

		$value = get_option( $option_map[ $key ], '' );

		if ( '' === $value || false === $value ) {
			return isset( $defaults[ $key ] ) ? $defaults[ $key ] : '';
		}

		return $value;
	}

	/**
	 * Supported placeholder list, used by the settings help text.
	 */
	public static function get_placeholders() {
		return array(
			'{{customer_name}}',
			'{{customer_email}}',
			'{{customer_phone}}',
			'{{appointment_number}}',
			'{{appointment_date}}',
			'{{appointment_time}}',
			'{{appointment_end_time}}',
			'{{appointment_type}}',
			'{{appointment_location}}',
			'{{appointment_notes}}',
			'{{appointment_status}}',
			'{{status_note}}',
			'{{appointment_details}}',
			'{{calendar_buttons}}',
			'{{user_calendar_buttons}}',
			'{{customer_details}}',
			'{{job_id}}',
			'{{case_number}}',
			'{{status_check_link}}',
			'{{site_name}}',
			'{{site_url}}',
			'{{store_email}}',
			'{{store_phone}}',
		);
	}

	/* ---------------------------------------------------------------------
	 * Main listener
	 * ------------------------------------------------------------------ */

	/**
	 * Fired by add_appointment() right after a row is inserted.
	 *
	 * @param int   $appointment_id Appointment id.
	 * @param array $data           Raw appointment data.
	 */
	function handle_created_appointment( $appointment_id, $data = array() ) {
		$appointment_id = absint( $appointment_id );

		if ( empty( $appointment_id ) || isset( $this->processed[ $appointment_id ] ) ) {
			return;
		}
		$this->processed[ $appointment_id ] = true;

		if ( get_option( 'wcrb_appointment_notify_disabled' ) === 'on' ) {
			return;
		}

		$appointment = WCRB_APPOINTMENT_CALENDAR::getInstance()->get_appointment( $appointment_id );

		if ( empty( $appointment ) ) {
			return;
		}

		if ( in_array( $appointment->status, array( 'trashed', 'cancelled' ), true ) ) {
			return;
		}

		$this->send_emails( $appointment );
		$this->send_sms( $appointment );
	}

	/* ---------------------------------------------------------------------
	 * Recipients
	 * ------------------------------------------------------------------ */

	/**
	 * Store owner recipient (the quote / admin email).
	 */
	function get_admin_email() {
		$email = function_exists( 'wcrb_admin_email' ) ? wcrb_admin_email( '' ) : get_option( 'admin_email' );
		return is_email( $email ) ? $email : '';
	}

	/**
	 * Customer recipient, if the appointment has one.
	 */
	function get_customer_email( $appointment ) {
		$email = '';

		if ( ! empty( $appointment->customer_email ) ) {
			$email = $appointment->customer_email;
		} elseif ( ! empty( $appointment->customer_user_id ) ) {
			$user  = get_userdata( $appointment->customer_user_id );
			$email = ( $user ) ? $user->user_email : '';
		}

		if ( empty( $email ) && ! empty( $appointment->job_id ) ) {
			$customer_id = get_post_meta( $appointment->job_id, '_customer', true );
			if ( ! empty( $customer_id ) ) {
				$user  = get_userdata( $customer_id );
				$email = ( $user ) ? $user->user_email : '';
			}
		}

		return is_email( $email ) ? $email : '';
	}

	/**
	 * Customer phone, used for the appointment SMS.
	 */
	function get_customer_phone( $appointment ) {
		if ( ! empty( $appointment->customer_phone ) ) {
			return $appointment->customer_phone;
		}

		$customer_id = ! empty( $appointment->customer_id ) ? $appointment->customer_id : 0;
		if ( empty( $customer_id ) && ! empty( $appointment->job_id ) ) {
			$customer_id = get_post_meta( $appointment->job_id, '_customer', true );
		}

		if ( empty( $customer_id ) ) {
			return '';
		}

		return (string) get_user_meta( $customer_id, 'billing_phone', true );
	}

	/* ---------------------------------------------------------------------
	 * Sending
	 * ------------------------------------------------------------------ */

	/**
	 * Sends the owner email and the customer email when one exists.
	 */
	function send_emails( $appointment ) {
		global $WCRB_EMAILS;

		$admin_email    = $this->get_admin_email();
		$customer_email = $this->get_customer_email( $appointment );

		// Store owner.
		if ( ! empty( $admin_email ) && get_option( 'wcrb_appointment_notify_admin', 'on' ) !== 'off' ) {
			$subject = self::get_option( 'admin_subject' );
			$body    = self::get_option( 'admin_body' );

			$this->send_one(
				$admin_email,
				$this->clean_subject( $this->replace_tokens( $subject, $appointment, 'subject' ) ),
				$this->render_body( $body, $appointment, 'admin' ),
				$appointment,
				'_appointment_email_to_administrator',
				__( 'Appointment email sent to store owner', 'computer-repair-shop' )
			);
		}

		// Customer, skipped when the customer is the store owner.
		if ( ! empty( $customer_email ) && get_option( 'wcrb_appointment_notify_customer', 'on' ) !== 'off' ) {
			if ( strtolower( $customer_email ) !== strtolower( $admin_email ) ) {
				$subject = self::get_option( 'customer_subject' );
				$body    = self::get_option( 'customer_body' );

				$this->send_one(
					$customer_email,
					$this->clean_subject( $this->replace_tokens( $subject, $appointment, 'subject' ) ),
					$this->render_body( $body, $appointment, 'customer' ),
					$appointment,
					'_appointment_email_to_customer',
					__( 'Appointment email sent to customer', 'computer-repair-shop' )
				);
			}
		}
	}

	/**
	 * Sends the appointment email again, to the customer.
	 *
	 * Used by the "Send reminder" action so staff can re-issue the confirmation
	 * using the same template as the automatic email. Ignores the per-channel
	 * toggle (a reminder is an explicit manual action) but still needs a
	 * customer email address on the appointment.
	 *
	 * @param int $appointment_id Appointment id.
	 * @return true|WP_Error
	 */
	function send_reminder( $appointment_id ) {
		$appointment_id = absint( $appointment_id );

		if ( empty( $appointment_id ) ) {
			return new WP_Error( 'wcrb_reminder_id', __( 'Invalid appointment.', 'computer-repair-shop' ) );
		}

		$appointment = WCRB_APPOINTMENT_CALENDAR::getInstance()->get_appointment( $appointment_id );

		if ( empty( $appointment ) ) {
			return new WP_Error( 'wcrb_reminder_missing', __( 'Appointment not found.', 'computer-repair-shop' ) );
		}

		if ( in_array( $appointment->status, array( 'trashed', 'cancelled' ), true ) ) {
			return new WP_Error( 'wcrb_reminder_inactive', __( 'You cannot send a reminder for a cancelled appointment.', 'computer-repair-shop' ) );
		}

		$customer_email = $this->get_customer_email( $appointment );

		if ( empty( $customer_email ) ) {
			return new WP_Error( 'wcrb_reminder_no_email', __( 'This customer has no email address on file.', 'computer-repair-shop' ) );
		}

		$subject = self::get_option( 'customer_subject' );
		$body    = self::get_option( 'customer_body' );

		$sent = $this->send_one(
			$customer_email,
			$this->clean_subject( $this->replace_tokens( $subject, $appointment, 'subject' ) ),
			$this->render_body( $body, $appointment, 'customer' ),
			$appointment,
			'_appointment_reminder_to_customer',
			__( 'Appointment reminder sent to customer', 'computer-repair-shop' )
		);

		if ( ! $sent ) {
			return new WP_Error( 'wcrb_reminder_failed', __( 'The reminder could not be sent. Check your email configuration.', 'computer-repair-shop' ) );
		}

		return true;
	}

	/**
	 * Emails the customer about an appointment status change.
	 *
	 * Uses the reminder template so the message is familiar, but the details
	 * block carries the new status and (when present) the note typed in the
	 * dialog. Returns true when sent, or a WP_Error explaining why not.
	 *
	 * @param int    $appointment_id Appointment id.
	 * @param string $new_status     New status slug.
	 * @param string $status_note    Note typed in the dialog.
	 * @return true|WP_Error
	 */
	function send_status_update( $appointment_id, $new_status, $status_note = '' ) {
		$appointment_id = absint( $appointment_id );

		if ( empty( $appointment_id ) ) {
			return new WP_Error( 'wcrb_status_id', __( 'Invalid appointment.', 'computer-repair-shop' ) );
		}

		$appointment = WCRB_APPOINTMENT_CALENDAR::getInstance()->get_appointment( $appointment_id );

		if ( empty( $appointment ) ) {
			return new WP_Error( 'wcrb_status_missing', __( 'Appointment not found.', 'computer-repair-shop' ) );
		}

		$customer_email = $this->get_customer_email( $appointment );

		if ( empty( $customer_email ) ) {
			return new WP_Error( 'wcrb_status_no_email', __( 'This customer has no email address on file.', 'computer-repair-shop' ) );
		}

		// The status/note shown in the email must be the ones just saved.
		$appointment->status      = $new_status;
		$appointment->status_note = $status_note;

		$manager  = WC_CR_APPOINTMENTS_MANAGEMENT();
		$statuses = $manager ? $manager->get_appointment_statuses() : array();
		$label    = isset( $statuses[ $new_status ] ) ? $statuses[ $new_status ] : $new_status;

		$subject = self::get_option( 'customer_subject' );
		$body    = self::get_option( 'customer_body' );

		$sent = $this->send_one(
			$customer_email,
			$this->clean_subject( $this->replace_tokens( $subject, $appointment, 'subject' ) ),
			$this->render_body( $body, $appointment, 'customer' ),
			$appointment,
			'_appointment_status_email_to_customer',
			/* translators: %s: new status label. */
			sprintf( __( 'Appointment status email sent to customer (%s)', 'computer-repair-shop' ), $label )
		);

		if ( ! $sent ) {
			return new WP_Error( 'wcrb_status_failed', __( 'The status email could not be sent. Check your email configuration.', 'computer-repair-shop' ) );
		}

		return true;
	}

	/**
	 * Strips stray whitespace / line breaks from a rendered subject.
	 */
	function clean_subject( $subject ) {
		$subject = wp_strip_all_tags( (string) $subject );
		return trim( preg_replace( '/\s+/', ' ', $subject ) );
	}

	/**
	 * Sends a single appointment email with the ICS file attached.
	 */
	function send_one( $to, $subject, $body_html, $appointment, $history_field, $history_note ) {
		global $WCRB_EMAILS;

		if ( empty( $WCRB_EMAILS ) ) {
			return false;
		}

		$attachments = $this->create_ics_attachment( $appointment );

		$sent = $WCRB_EMAILS->send_email(
			$to,
			$subject,
			$body_html,
			array( 'attachments' => $attachments )
		);

		// Remove the temporary calendar file.
		foreach ( $attachments as $attachment ) {
			if ( file_exists( $attachment ) ) {
				@unlink( $attachment ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			}
		}

		$this->log_history( $appointment, $history_field, $history_note, $to, $sent );

		return $sent;
	}

	/**
	 * Writes the ICS file to the uploads folder so it can be attached.
	 */
	function create_ics_attachment( $appointment ) {
		$calendar = WCRB_APPOINTMENT_CALENDAR::getInstance();
		$ics      = $calendar->get_ics( $appointment );

		if ( empty( $ics ) ) {
			return array();
		}

		$upload_dir = wp_upload_dir();
		if ( empty( $upload_dir['basedir'] ) ) {
			return array();
		}

		$folder = trailingslashit( $upload_dir['basedir'] ) . 'wcrb-appointments';

		if ( ! file_exists( $folder ) && ! wp_mkdir_p( $folder ) ) {
			return array();
		}

		$filename = 'appointment-' . sanitize_file_name( $appointment->appointment_number ) . '-' . wp_generate_password( 8, false ) . '.ics';
		$path     = trailingslashit( $folder ) . $filename;

		if ( false === file_put_contents( $path, $ics ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			return array();
		}

		return array( $path );
	}

	/**
	 * Sends the appointment SMS to the customer.
	 */
	function send_sms( $appointment ) {
		global $OBJ_SMS_SYSTEM;

		if ( get_option( 'wcrb_appointment_notify_sms', 'on' ) === 'off' ) {
			return;
		}

		if ( empty( $OBJ_SMS_SYSTEM ) || ! is_object( $OBJ_SMS_SYSTEM ) ) {
			return;
		}

		$phone = $this->get_customer_phone( $appointment );

		if ( empty( $phone ) ) {
			return;
		}

		$message = self::get_option( 'sms_message' );
		$message = $this->replace_tokens( $message, $appointment, 'sms' );
		$message = wp_strip_all_tags( $message );
		$message = trim( preg_replace( '/\s+/', ' ', $message ) );

		if ( empty( $message ) ) {
			return;
		}

		$sent = $OBJ_SMS_SYSTEM->send_sms( $phone, $message, $appointment->job_id );

		$this->log_history(
			$appointment,
			'_appointment_sms_to_customer',
			__( 'Appointment SMS sent to customer', 'computer-repair-shop' ),
			$phone,
			$sent
		);
	}

	/**
	 * Records the notification in the job history log.
	 */
	function log_history( $appointment, $field, $label, $recipient, $sent ) {
		if ( empty( $appointment->job_id ) || ! class_exists( 'WCRB_JOB_HISTORY_LOGS' ) ) {
			return;
		}

		$status = $sent ? __( 'successfully', 'computer-repair-shop' ) : __( 'failed', 'computer-repair-shop' );

		$WCRB_JOB_HISTORY_LOGS = WCRB_JOB_HISTORY_LOGS::getInstance();
		$WCRB_JOB_HISTORY_LOGS->wc_record_job_history(
			array(
				'job_id'        => $appointment->job_id,
				/* translators: 1: history label, 2: recipient, 3: result. */
				'name'          => sprintf( __( '%1$s %2$s %3$s', 'computer-repair-shop' ), $label, $recipient, $status ),
				'type'          => 'private',
				'field'         => $field,
				'change_detail' => ! empty( $appointment->appointment_number ) ? $appointment->appointment_number : '',
			)
		);
	}

	/* ---------------------------------------------------------------------
	 * Templating
	 * ------------------------------------------------------------------ */

	/**
	 * Resolves the human-facing job number for a job post.
	 *
	 * The Jobs list and job editor show `formatted_job_number` from the jobs
	 * manager (a zero-padded database job id), not the WordPress post id.
	 * Falls back to the post id only if the manager is unavailable.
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
	 * Placeholder values for one appointment.
	 */
	function get_tokens( $appointment ) {
		$calendar = WCRB_APPOINTMENT_CALENDAR::getInstance();
		list( $start, $end ) = $calendar->get_event_range( $appointment );

		$date_format = get_option( 'date_format' );
		$time_format = get_option( 'time_format' );

		$site_name  = wp_unslash( get_option( 'wc_rb_business_name' ) );
		if ( empty( $site_name ) ) {
			$site_name = get_bloginfo( 'name' );
		}

		$store_phone = wp_unslash( get_option( 'wc_rb_business_phone' ) );
		$store_email = $this->get_admin_email();

		$customer_name = '';
		if ( ! empty( $appointment->customer_full_name ) ) {
			$customer_name = $appointment->customer_full_name;
		} elseif ( ! empty( $appointment->customer_name ) ) {
			$customer_name = $appointment->customer_name;
		}

		$job_id      = ! empty( $appointment->job_id ) ? $appointment->job_id : '';
		$job_number  = '';
		$case_number = '';
		if ( ! empty( $job_id ) ) {
			// {{job_id}} must show the job number the Jobs list shows, not the
			// raw WordPress post ID, which is what $appointment->job_id holds.
			$job_number = $this->get_job_number( $job_id );

			$case_number = get_post_meta( $job_id, '_case_number', true );
			if ( empty( $case_number ) ) {
				$case_number = get_the_title( $job_id );
			}
		}

		$status_check_link = '';
		if ( ! empty( $job_id ) && function_exists( 'wc_rb_return_status_check_link' ) ) {
			$status_check_link = wc_rb_return_status_check_link( $job_id );
		}

		$status_label = $this->get_status_label( $appointment );

		return array(
			'{{customer_name}}'         => $customer_name,
			'{{customer_full_name}}'    => $customer_name,
			'{{customer_email}}'        => $this->get_customer_email( $appointment ),
			'{{customer_phone}}'        => $this->get_customer_phone( $appointment ),
			'{{appointment_number}}'    => ! empty( $appointment->appointment_number ) ? $appointment->appointment_number : '',
			'{{appointment_date}}'      => wp_date( $date_format, $start->getTimestamp() ),
			'{{appointment_time}}'      => wp_date( $time_format, $start->getTimestamp() ),
			'{{appointment_end_time}}'  => wp_date( $time_format, $end->getTimestamp() ),
			'{{appointment_type}}'      => $calendar->get_type_label( $appointment ),
			'{{appointment_location}}'  => $calendar->get_location( $appointment ),
			'{{appointment_notes}}'     => ! empty( $appointment->notes ) ? $calendar->clean_text( $appointment->notes ) : '',
			'{{appointment_status}}'    => $status_label,
			'{{status_note}}'           => $this->get_status_note( $appointment ),
			'{{job_id}}'                => $job_number,
			'{{case_number}}'           => $case_number,
			'{{status_check_link}}'     => $status_check_link,
			'{{site_name}}'             => $site_name,
			'{{site_url}}'              => home_url( '/' ),
			'{{store_email}}'           => $store_email,
			'{{store_phone}}'           => $store_phone,
		);
	}

	/**
	 * Human label for an appointment's status.
	 */
	function get_status_label( $appointment ) {
		$status = ! empty( $appointment->status ) ? $appointment->status : '';

		if ( '' === $status ) {
			return '';
		}

		$manager  = WC_CR_APPOINTMENTS_MANAGEMENT();
		$statuses = $manager ? $manager->get_appointment_statuses() : array();

		return isset( $statuses[ $status ] ) ? $statuses[ $status ] : $status;
	}

	/**
	 * The note attached to the current status.
	 *
	 * Every status change can carry a note (why it was cancelled, what was done,
	 * where it moved to…). One value is stored per appointment and each update
	 * replaces it, so this is never a growing list.
	 */
	function get_status_note( $appointment ) {
		if ( empty( $appointment->status ) || empty( $appointment->status_note ) ) {
			return '';
		}

		return wp_strip_all_tags( (string) $appointment->status_note );
	}

	/**
	 * Replaces the placeholders in an email subject / SMS / body.
	 *
	 * Bodies are plain text like the booking emails, so line breaks are turned
	 * into <br> with nl2br() - but only AFTER the HTML blocks are swapped in,
	 * otherwise the table and button markup would be mangled.
	 */
	function replace_tokens( $content, $appointment, $context = 'customer' ) {
		if ( empty( $content ) ) {
			return '';
		}

		$tokens = $this->get_tokens( $appointment );
		$keys   = array_keys( $tokens );
		$vals   = array_values( $tokens );

		// SMS and subjects stay plain text.
		if ( 'sms' === $context || 'subject' === $context ) {
			$content = str_replace( $keys, $vals, $content );
			return $this->strip_unknown_tokens( $content );
		}

		// Email bodies: HTML blocks are lifted out first so that nl2br() and
		// escaping never touch their markup.
		$blocks = array();
		$calendar = WCRB_APPOINTMENT_CALENDAR::getInstance();

		$html_placeholders = array(
			'{{appointment_details}}'  => $this->get_details_html( $appointment ),
			'{{calendar_buttons}}'     => $calendar->get_buttons_html( $appointment, 'email' ),
			'{{user_calendar_buttons}}' => $calendar->get_buttons_html( $appointment, 'email' ),
			'{{customer_details}}'     => $this->get_customer_details_html( $appointment ),
		);

		$block_index = array();
		foreach ( $html_placeholders as $placeholder => $html ) {
			if ( strpos( $content, $placeholder ) === false ) {
				continue;
			}
			$token = '%%WCRB_BLOCK_' . count( $blocks ) . '%%';
			$block_index[ $token ] = array(
				'raw'  => $placeholder,
				'html' => $html,
			);
			$blocks[] = $token;
			$content  = str_replace( $placeholder, $token, $content );
		}

		// Escape the plain values so user/owner supplied text cannot inject HTML.
		$escaped = array();
		foreach ( $tokens as $value ) {
			$escaped[] = esc_html( $value );
		}
		$content = str_replace( $keys, $escaped, $content );

		$content = $this->strip_unknown_tokens( $content );

		// Preserve the author's line breaks (same behaviour as the booking emails).
		$content = nl2br( $content );

		// Put the HTML blocks back, untouched.
		foreach ( $block_index as $token => $data ) {
			$content = str_replace( $token, $data['html'], $content );

			// If the author left the placeholder on its own line, nl2br() added
			// stray <br /> around it - drop those so the layout stays clean.
			$html = $data['html'];
			$content = preg_replace( '#(?:<br\s*/?>\s*){1,2}' . preg_quote( $html, '#' ) . '#', $html, $content );
			$content = preg_replace( '#' . preg_quote( $html, '#' ) . '(?:\s*<br\s*/?>){1,2}#', $html, $content );
		}

		return $content;
	}

	/**
	 * Removes leftover placeholders that had no value.
	 */
	function strip_unknown_tokens( $content ) {
		return preg_replace( '/\{\{[a-z_]+\}\}/', '', $content );
	}

	/**
	 * Renders an email body. HTML blocks injected by the placeholders are kept
	 * intact; plain text line breaks become <br> for the few legacy bodies.
	 */
	function render_body( $body, $appointment, $context = 'customer' ) {
		return $this->replace_tokens( $body, $appointment, $context );
	}

	/**
	 * Inline styled appointment summary table.
	 */
	function get_details_html( $appointment ) {
		$calendar = WCRB_APPOINTMENT_CALENDAR::getInstance();
		list( $start, $end ) = $calendar->get_event_range( $appointment );

		$date_format = get_option( 'date_format' );
		$time_format = get_option( 'time_format' );

		$rows = array(
			__( 'Appointment', 'computer-repair-shop' ) => ! empty( $appointment->appointment_number ) ? $appointment->appointment_number : '',
			__( 'Date', 'computer-repair-shop' )        => wp_date( $date_format, $start->getTimestamp() ),
			__( 'Time', 'computer-repair-shop' )        => wp_date( $time_format, $start->getTimestamp() ) . ' - ' . wp_date( $time_format, $end->getTimestamp() ),
			__( 'Type', 'computer-repair-shop' )        => $calendar->get_type_label( $appointment ),
			__( 'Status', 'computer-repair-shop' )      => $this->get_status_label( $appointment ),
			__( 'Location', 'computer-repair-shop' )    => $calendar->get_location( $appointment ),
			__( 'Technician', 'computer-repair-shop' )  => ! empty( $appointment->technician_name ) ? $appointment->technician_name : '',
		);

		/*
		 * The status note explains the current status (why it was cancelled,
		 * what was done, where it moved to), so it sits right under Status.
		 */
		$status_note = $this->get_status_note( $appointment );
		if ( '' !== $status_note ) {
			$rows[ __( 'Status note', 'computer-repair-shop' ) ] = $status_note;
		}

		if ( ! empty( $appointment->job_id ) ) {
			$rows[ __( 'Job ID', 'computer-repair-shop' ) ] = $this->get_job_number( $appointment->job_id );

			$case_number = get_post_meta( $appointment->job_id, '_case_number', true );
			if ( ! empty( $case_number ) ) {
				$rows[ __( 'Case number', 'computer-repair-shop' ) ] = $case_number;
			}
		}

		if ( ! empty( $appointment->notes ) ) {
			$rows[ __( 'Notes', 'computer-repair-shop' ) ] = $calendar->clean_text( $appointment->notes );
		}

		$html  = '<table cellpadding="0" cellspacing="0" border="0" width="100%" style="width:100%;border-collapse:collapse;margin:16px 0;font-family:Arial,Helvetica,sans-serif;font-size:14px;">';
		$html .= '<tbody>';

		foreach ( $rows as $label => $value ) {
			if ( '' === $value || null === $value ) {
				continue;
			}
			$html .= '<tr>';
			$html .= '<td style="padding:8px 12px;border:1px solid #e2e2e2;background:#f7f7f7;font-weight:bold;width:38%;">' . esc_html( $label ) . '</td>';
			$html .= '<td style="padding:8px 12px;border:1px solid #e2e2e2;">' . esc_html( $value ) . '</td>';
			$html .= '</tr>';
		}

		$html .= '</tbody>';
		$html .= '</table>';

		return $html;
	}

	/**
	 * Customer contact block used in the store owner email.
	 */
	function get_customer_details_html( $appointment ) {
		$customer_name  = ! empty( $appointment->customer_full_name ) ? $appointment->customer_full_name : ( ! empty( $appointment->customer_name ) ? $appointment->customer_name : '' );
		$customer_email = $this->get_customer_email( $appointment );
		$customer_phone = $this->get_customer_phone( $appointment );

		if ( empty( $customer_name ) && empty( $customer_email ) && empty( $customer_phone ) ) {
			return '';
		}

		$rows = array(
			__( 'Customer', 'computer-repair-shop' ) => $customer_name,
			__( 'Email', 'computer-repair-shop' )    => $customer_email,
			__( 'Phone', 'computer-repair-shop' )    => $customer_phone,
		);

		$html  = '<table cellpadding="0" cellspacing="0" border="0" width="100%" style="width:100%;border-collapse:collapse;margin:16px 0;font-family:Arial,Helvetica,sans-serif;font-size:14px;">';
		$html .= '<tbody>';

		foreach ( $rows as $label => $value ) {
			if ( '' === $value || null === $value ) {
				continue;
			}
			$html .= '<tr>';
			$html .= '<td style="padding:8px 12px;border:1px solid #e2e2e2;background:#f7f7f7;font-weight:bold;width:38%;">' . esc_html( $label ) . '</td>';
			$html .= '<td style="padding:8px 12px;border:1px solid #e2e2e2;">' . esc_html( $value ) . '</td>';
			$html .= '</tr>';
		}

		$html .= '</tbody>';
		$html .= '</table>';

		return $html;
	}
}

endif;
