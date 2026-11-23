<?php
/**
 * Auto Sync Calendar settings tab
 *
 * Lets the store owner connect an external calendar so appointments, jobs and
 * estimates are pushed to it automatically, without any download or import.
 *
 * @package computer-repair-shop
 * @version 1.0
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WCRB_CALENDAR_SYNC_SETTINGS' ) ) :

class WCRB_CALENDAR_SYNC_SETTINGS {

	private static $instance = NULL;

	private $TABID = 'wcrb_calendar_sync';

	static public function getInstance() {
		if ( self::$instance === NULL ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	function __construct() {
		add_action( 'wc_rb_settings_tab_menu_item', array( $this, 'tab_menu' ), 10, 2 );
		add_action( 'wc_rb_settings_tab_body', array( $this, 'tab_body' ), 10, 2 );

		add_action( 'wp_ajax_wcrb_calendar_sync_save', array( $this, 'ajax_save' ) );
		add_action( 'wp_ajax_wcrb_calendar_sync_test', array( $this, 'ajax_test' ) );
		add_action( 'wp_ajax_wcrb_calendar_sync_calendars', array( $this, 'ajax_calendars' ) );
		add_action( 'wp_ajax_wcrb_calendar_sync_now', array( $this, 'ajax_sync_now' ) );
		add_action( 'wp_ajax_wcrb_calendar_sync_disconnect', array( $this, 'ajax_disconnect' ) );
		add_action( 'wp_ajax_wcrb_google_calendars', array( $this, 'ajax_google_calendars' ) );
		add_action( 'wp_ajax_wcrb_google_disconnect', array( $this, 'ajax_google_disconnect' ) );
		add_action( 'wp_ajax_wcrb_outlook_calendars', array( $this, 'ajax_outlook_calendars' ) );
		add_action( 'wp_ajax_wcrb_outlook_disconnect', array( $this, 'ajax_outlook_disconnect' ) );

		// Google OAuth redirect target. Google sends the owner here directly,
		// so this is a GET request handled outside of the settings form.
		add_action( 'wp_ajax_wcrb_google_oauth_callback', array( $this, 'handle_google_callback' ) );
		add_action( 'wp_ajax_wcrb_outlook_oauth_callback', array( $this, 'handle_outlook_callback' ) );
	}

	private function is_pro() {
		return ( function_exists( 'wc_rs_license_state' ) && wc_rs_license_state() );
	}

	/* ---------------------------------------------------------------------
	 * Tab chrome
	 * ------------------------------------------------------------------ */

	function tab_menu() {
		$menu  = '<li class="tabs-title" role="presentation">';
		$menu .= '<a href="#' . esc_attr( $this->TABID ) . '" role="tab" aria-controls="' . esc_attr( $this->TABID ) . '" aria-selected="false" id="' . esc_attr( $this->TABID ) . '-label">';
		$menu .= '<h2>' . esc_html__( 'Auto Sync Calendar', 'computer-repair-shop' ) . '</h2>';
		$menu .= '</a>';
		$menu .= '</li>';

		echo wp_kses_post( $menu );
	}

	function tab_body() {
		$setting_body  = '<div class="tabs-panel team-wrap" id="' . esc_attr( $this->TABID ) . '" role="tabpanel" aria-hidden="true" aria-labelledby="' . esc_attr( $this->TABID ) . '-label">';
		$setting_body .= '<div class="wc-rb-manage-devices">';
		$setting_body .= '<h2>' . esc_html__( 'Auto Sync Calendar', 'computer-repair-shop' ) . '</h2>';
		$setting_body .= '<p class="help-text">' . esc_html__( 'Connect your calendar once and every appointment, job and estimate is written to it automatically. No downloading, no importing - changes and cancellations update the same event.', 'computer-repair-shop' ) . '</p>';
		$setting_body .= '<div class="calendar_sync_msg"></div>';

		// Notice after returning from the Google consent screen.
		if ( isset( $_GET['wcrb_calendar_notice'] ) ) {
			$notice_type  = ( isset( $_GET['wcrb_calendar_type'] ) && 'success' === $_GET['wcrb_calendar_type'] ) ? 'success' : 'alert';
			$notice_text  = sanitize_text_field( rawurldecode( wp_unslash( $_GET['wcrb_calendar_notice'] ) ) );

			$setting_body .= '<div class="callout ' . esc_attr( $notice_type ) . '">' . esc_html( $notice_text ) . '</div>';
		}

		if ( ! $this->is_pro() ) {
			$setting_body .= '<div class="wc-rb-grey-bg-box">';
			$setting_body .= '<h3>' . esc_html__( 'Pro feature', 'computer-repair-shop' ) . '</h3>';
			$setting_body .= '<p>' . esc_html__( 'Automatic calendar sync is available in the Pro version of RepairBuddy. Activate your license to unlock it.', 'computer-repair-shop' ) . '</p>';
			if ( function_exists( 'wc_cr_new_purchase_link' ) ) {
				$setting_body .= wc_cr_new_purchase_link( 'license' );
			}
			$setting_body .= '</div>';
			$setting_body .= '</div></div>';

			wcrb_output_settings_tab( $setting_body );
			return;
		}

		$setting_body .= '<form data-async class="calendar-sync-form" method="post" data-success-class=".calendar_sync_msg">';
		$setting_body .= '<input type="hidden" name="form_type" value="wcrb_calendar_sync_form" />';
		$setting_body .= '<input type="hidden" name="form_action" value="wcrb_calendar_sync_save" />';
		$setting_body .= wp_nonce_field( 'wcrb_calendar_sync_nonce', 'wcrb_calendar_sync_nonce_field', true, false );

		$setting_body .= $this->render_connection_box();
		$setting_body .= $this->render_sources_box();
		$setting_body .= $this->render_status_box();

		$setting_body .= '<div class="text-right mt-4">';
		$setting_body .= '<button type="submit" class="button button-primary">' . esc_html__( 'Save Calendar Sync Settings', 'computer-repair-shop' ) . '</button>';
		$setting_body .= '</div>';

		$setting_body .= '</form>';
		$setting_body .= '</div></div>';

		wcrb_output_settings_tab( $setting_body );
	}

	/**
	 * Provider connection card.
	 */
	private function render_connection_box() {
		$enabled  = get_option( 'wcrb_calendar_sync_enabled' ) === 'on';
		$provider = get_option( 'wcrb_calendar_sync_provider', '' );

		$caldav     = WCRB_CALDAV_PROVIDER::getInstance();
		$creds      = $caldav->get_credentials();
		$is_ready   = $caldav->is_configured();

		$out  = '<div class="wc-rb-grey-bg-box">';
		$out .= '<h3 class="mb-3 border-bottom pb-2">' . esc_html__( 'Calendar Connection', 'computer-repair-shop' ) . '</h3>';

		// Master switch.
		$out .= '<div class="grid-x grid-padding-x align-middle mb-3">';
		$out .= '<div class="cell medium-4">';
		$out .= '<div class="grid-x align-middle">';
		$out .= '<div class="cell shrink"><div class="switch tiny">';
		$out .= '<input class="switch-input" id="wcrb_calendar_sync_enabled" name="wcrb_calendar_sync_enabled" type="checkbox" value="on" ' . checked( $enabled, true, false ) . '>';
		$out .= '<label class="switch-paddle" for="wcrb_calendar_sync_enabled"><span class="show-for-sr">' . esc_html__( 'Enable automatic sync', 'computer-repair-shop' ) . '</span></label>';
		$out .= '</div></div>';
		$out .= '<div class="cell auto"><label for="wcrb_calendar_sync_enabled" class="day-label">' . esc_html__( 'Enable automatic sync', 'computer-repair-shop' ) . '</label></div>';
		$out .= '</div></div>';
		$out .= '</div>';

		// Provider selector.
		$out .= '<div class="grid-x grid-padding-x mt-2">';
		$out .= '<div class="cell medium-12">';
		$out .= '<label class="small-label">' . esc_html__( 'Calendar provider', 'computer-repair-shop' ) . '</label>';

		$out .= '<label class="provider-option"><input type="radio" name="wcrb_calendar_sync_provider" value="google" ' . checked( $provider, 'google', false ) . ' /> ';
		$out .= esc_html__( 'Google Calendar', 'computer-repair-shop' ) . '</label>';
		$out .= '<br />';

		$out .= '<label class="provider-option"><input type="radio" name="wcrb_calendar_sync_provider" value="apple" ' . checked( $provider, 'apple', false ) . ' /> ';
		$out .= esc_html__( 'Apple iCloud Calendar (CalDAV)', 'computer-repair-shop' ) . '</label>';
		$out .= '<br />';

		$out .= '<label class="provider-option"><input type="radio" name="wcrb_calendar_sync_provider" value="outlook" ' . checked( $provider, 'outlook', false ) . ' /> ';
		$out .= esc_html__( 'Microsoft Outlook (Microsoft 365 / outlook.com)', 'computer-repair-shop' ) . '</label>';
		$out .= '<br />';

		$out .= '<p class="help-text">' . esc_html__( 'Only one calendar can be synced at a time. Pick the one you use most.', 'computer-repair-shop' ) . '</p>';
		$out .= '</div>';
		$out .= '</div>';

		// Google credentials.
		$google          = WCRB_GOOGLE_PROVIDER::getInstance();
		$google_creds    = $google->get_credentials();
		$google_ready    = $google->is_configured();
		$google_needs    = $google->needs_authorization();
		$google_calendars = get_option( 'wcrb_calendar_google_calendars_cache', array() );

		$out .= '<div class="calendar-provider-panel" data-provider="google">';

		$out .= '<div class="grid-x grid-padding-x">';
		$out .= '<div class="cell medium-6">';
		$out .= '<label for="wcrb_calendar_google_client_id" class="small-label">' . esc_html__( 'OAuth client ID', 'computer-repair-shop' ) . '</label>';
		$out .= '<input type="text" class="form-control" id="wcrb_calendar_google_client_id" name="wcrb_calendar_google_client_id" value="' . esc_attr( $google_creds['client_id'] ) . '" autocomplete="off" />';
		$out .= '</div>';

		$out .= '<div class="cell medium-6">';
		$out .= '<label for="wcrb_calendar_google_client_secret" class="small-label">' . esc_html__( 'OAuth client secret', 'computer-repair-shop' ) . '</label>';
		$out .= '<input type="password" class="form-control" id="wcrb_calendar_google_client_secret" name="wcrb_calendar_google_client_secret" value="" placeholder="' . esc_attr( ! empty( $google_creds['client_secret'] ) ? '••••••••••••' : '' ) . '" autocomplete="new-password" />';
		$out .= '<p class="help-text">' . esc_html__( 'Leave blank to keep the saved secret.', 'computer-repair-shop' ) . '</p>';
		$out .= '</div>';
		$out .= '</div>';

		// The redirect URI the owner must paste into Google Cloud.
		$out .= '<div class="grid-x grid-padding-x mt-2">';
		$out .= '<div class="cell medium-12">';
		$out .= '<label class="small-label">' . esc_html__( 'Authorized redirect URI (add this in Google Cloud)', 'computer-repair-shop' ) . '</label>';
		$out .= '<input type="text" class="form-control" readonly="readonly" onclick="this.select();" value="' . esc_attr( WCRB_GOOGLE_PROVIDER::get_redirect_uri() ) . '" />';
		$out .= '<p class="help-text">' . esc_html__( 'In Google Cloud Console create an OAuth client of type "Web application", enable the Google Calendar API, and paste this exact URI into "Authorized redirect URIs".', 'computer-repair-shop' ) . '</p>';
		$out .= '</div>';
		$out .= '</div>';

		// Connect / calendar picker.
		$out .= '<div class="grid-x grid-padding-x mt-2">';
		$out .= '<div class="cell medium-8">';
		$out .= '<label for="wcrb_calendar_google_calendar_id" class="small-label">' . esc_html__( 'Calendar to write into', 'computer-repair-shop' ) . '</label>';
		$out .= '<select class="form-control" id="wcrb_calendar_google_calendar_id" name="wcrb_calendar_google_calendar_id">';
		$out .= '<option value="">' . esc_html__( 'Connect first to load your calendars', 'computer-repair-shop' ) . '</option>';

		if ( is_array( $google_calendars ) ) {
			foreach ( $google_calendars as $calendar ) {
				$cal_id = isset( $calendar['id'] ) ? $calendar['id'] : '';
				$cal_nm = isset( $calendar['name'] ) ? $calendar['name'] : $cal_id;

				if ( ! empty( $calendar['primary'] ) ) {
					$cal_nm .= ' ' . __( '(primary)', 'computer-repair-shop' );
				}

				$out .= '<option value="' . esc_attr( $cal_id ) . '" ' . selected( $google_creds['calendar_id'], $cal_id, false ) . '>' . esc_html( $cal_nm ) . '</option>';
			}
		}

		$out .= '</select>';
		$out .= '</div>';

		$out .= '<div class="cell medium-4">';
		$out .= '<label class="small-label">&nbsp;</label>';

		if ( $google_ready ) {
			$out .= '<button type="button" class="button wcrb-google-disconnect">' . esc_html__( 'Disconnect Google', 'computer-repair-shop' ) . '</button> ';
			$out .= '<button type="button" class="button wcrb-google-reload">' . esc_html__( 'Refresh list', 'computer-repair-shop' ) . '</button>';
		} else {
			$out .= '<a class="button wcrb-google-connect" href="' . esc_url( $google->get_auth_url() ) . '">' . esc_html__( 'Connect Google Calendar', 'computer-repair-shop' ) . '</a>';
		}

		$out .= '<div class="wcrb-google-result help-text mt-1"></div>';
		$out .= '</div>';
		$out .= '</div>';

		if ( $google_ready ) {
			$out .= '<p class="mt-2"><span class="label success">' . esc_html__( 'Connected', 'computer-repair-shop' ) . '</span></p>';
		} elseif ( $google_needs ) {
			$out .= '<p class="mt-2"><span class="label warning">' . esc_html__( 'Credentials saved - click Connect Google Calendar to finish.', 'computer-repair-shop' ) . '</span></p>';
		}

		$out .= '</div>'; // google panel

		// Outlook credentials.
		$outlook          = WCRB_OUTLOOK_PROVIDER::getInstance();
		$outlook_creds    = $outlook->get_credentials();
		$outlook_ready    = $outlook->is_configured();
		$outlook_needs    = $outlook->needs_authorization();
		$outlook_calendars = get_option( 'wcrb_calendar_outlook_calendars_cache', array() );

		$out .= '<div class="calendar-provider-panel" data-provider="outlook">';

		$out .= '<div class="grid-x grid-padding-x">';
		$out .= '<div class="cell medium-6">';
		$out .= '<label for="wcrb_calendar_outlook_client_id" class="small-label">' . esc_html__( 'Application (client) ID', 'computer-repair-shop' ) . '</label>';
		$out .= '<input type="text" class="form-control" id="wcrb_calendar_outlook_client_id" name="wcrb_calendar_outlook_client_id" value="' . esc_attr( $outlook_creds['client_id'] ) . '" autocomplete="off" />';
		$out .= '</div>';

		$out .= '<div class="cell medium-6">';
		$out .= '<label for="wcrb_calendar_outlook_client_secret" class="small-label">' . esc_html__( 'Client secret value', 'computer-repair-shop' ) . '</label>';
		$out .= '<input type="password" class="form-control" id="wcrb_calendar_outlook_client_secret" name="wcrb_calendar_outlook_client_secret" value="" placeholder="' . esc_attr( ! empty( $outlook_creds['client_secret'] ) ? '••••••••••••' : '' ) . '" autocomplete="new-password" />';
		$out .= '<p class="help-text">' . esc_html__( 'Leave blank to keep the saved secret.', 'computer-repair-shop' ) . '</p>';
		$out .= '</div>';
		$out .= '</div>';

		$out .= '<div class="grid-x grid-padding-x mt-2">';
		$out .= '<div class="cell medium-6">';
		$out .= '<label for="wcrb_calendar_outlook_tenant" class="small-label">' . esc_html__( 'Directory (tenant) ID', 'computer-repair-shop' ) . '</label>';
		$out .= '<input type="text" class="form-control" id="wcrb_calendar_outlook_tenant" name="wcrb_calendar_outlook_tenant" value="' . esc_attr( $outlook_creds['tenant'] ) . '" placeholder="common" autocomplete="off" />';
		$out .= '<p class="help-text">' . esc_html__( 'Use "common" for outlook.com and personal accounts, or your tenant ID to restrict sign-in to one organisation.', 'computer-repair-shop' ) . '</p>';
		$out .= '</div>';

		$out .= '<div class="cell medium-6">';
		$out .= '<label class="small-label">' . esc_html__( 'Authorized redirect URI (add this in Entra ID)', 'computer-repair-shop' ) . '</label>';
		$out .= '<input type="text" class="form-control" readonly="readonly" onclick="this.select();" value="' . esc_attr( WCRB_OUTLOOK_PROVIDER::get_redirect_uri() ) . '" />';
		$out .= '<p class="help-text">' . esc_html__( 'In Entra ID (Azure AD) add a Web platform redirect URI with this exact value, and grant the delegated Calendars.ReadWrite and User.Read permissions.', 'computer-repair-shop' ) . '</p>';
		$out .= '</div>';
		$out .= '</div>';

		$out .= '<div class="grid-x grid-padding-x mt-2">';
		$out .= '<div class="cell medium-8">';
		$out .= '<label for="wcrb_calendar_outlook_calendar_id" class="small-label">' . esc_html__( 'Calendar to write into', 'computer-repair-shop' ) . '</label>';
		$out .= '<select class="form-control" id="wcrb_calendar_outlook_calendar_id" name="wcrb_calendar_outlook_calendar_id">';
		$out .= '<option value="">' . esc_html__( 'Connect first to load your calendars', 'computer-repair-shop' ) . '</option>';

		if ( is_array( $outlook_calendars ) ) {
			foreach ( $outlook_calendars as $calendar ) {
				$cal_id = isset( $calendar['id'] ) ? $calendar['id'] : '';
				$cal_nm = isset( $calendar['name'] ) ? $calendar['name'] : $cal_id;

				if ( ! empty( $calendar['primary'] ) ) {
					$cal_nm .= ' ' . __( '(default)', 'computer-repair-shop' );
				}

				$out .= '<option value="' . esc_attr( $cal_id ) . '" ' . selected( $outlook_creds['calendar_id'], $cal_id, false ) . '>' . esc_html( $cal_nm ) . '</option>';
			}
		}

		$out .= '</select>';
		$out .= '</div>';

		$out .= '<div class="cell medium-4">';
		$out .= '<label class="small-label">&nbsp;</label>';

		if ( $outlook_ready ) {
			$out .= '<button type="button" class="button wcrb-outlook-disconnect">' . esc_html__( 'Disconnect Outlook', 'computer-repair-shop' ) . '</button> ';
			$out .= '<button type="button" class="button wcrb-outlook-reload">' . esc_html__( 'Refresh list', 'computer-repair-shop' ) . '</button>';
		} else {
			$out .= '<a class="button wcrb-outlook-connect" href="' . esc_url( $outlook->get_auth_url() ) . '">' . esc_html__( 'Connect Outlook Calendar', 'computer-repair-shop' ) . '</a>';
		}

		$out .= '<div class="wcrb-outlook-result help-text mt-1"></div>';
		$out .= '</div>';
		$out .= '</div>';

		if ( $outlook_ready ) {
			$out .= '<p class="mt-2"><span class="label success">' . esc_html__( 'Connected', 'computer-repair-shop' ) . '</span></p>';
		} elseif ( $outlook_needs ) {
			$out .= '<p class="mt-2"><span class="label warning">' . esc_html__( 'Credentials saved - click Connect Outlook Calendar to finish.', 'computer-repair-shop' ) . '</span></p>';
		}

		$out .= '</div>'; // outlook panel

		// Apple credentials.
		$out .= '<div class="calendar-provider-panel" data-provider="apple">';
		$out .= '<div class="grid-x grid-padding-x">';

		$out .= '<div class="cell medium-6">';
		$out .= '<label for="wcrb_calendar_apple_username" class="small-label">' . esc_html__( 'Apple ID (email)', 'computer-repair-shop' ) . '</label>';
		$out .= '<input type="text" class="form-control" id="wcrb_calendar_apple_username" name="wcrb_calendar_apple_username" value="' . esc_attr( $creds['username'] ) . '" autocomplete="off" />';
		$out .= '</div>';

		$out .= '<div class="cell medium-6">';
		$out .= '<label for="wcrb_calendar_apple_password" class="small-label">' . esc_html__( 'App-specific password', 'computer-repair-shop' ) . '</label>';
		$out .= '<input type="password" class="form-control" id="wcrb_calendar_apple_password" name="wcrb_calendar_apple_password" value="" placeholder="' . esc_attr( $is_ready ? '••••••••••••' : '' ) . '" autocomplete="new-password" />';
		$out .= '<p class="help-text">' . esc_html__( 'Create one at appleid.apple.com under Sign-In and Security, App-Specific Passwords. Your normal Apple ID password will not work. Leave blank to keep the saved one.', 'computer-repair-shop' ) . '</p>';
		$out .= '</div>';

		$out .= '</div>';

		// Calendar selection.
		$out .= '<div class="grid-x grid-padding-x mt-2">';
		$out .= '<div class="cell medium-8">';
		$out .= '<label for="wcrb_calendar_apple_calendar_url" class="small-label">' . esc_html__( 'Calendar to write into', 'computer-repair-shop' ) . '</label>';
		$out .= '<select class="form-control" id="wcrb_calendar_apple_calendar_url" name="wcrb_calendar_apple_calendar_url">';
		$out .= '<option value="">' . esc_html__( 'Connect first to load your calendars', 'computer-repair-shop' ) . '</option>';

		$saved_calendars = get_option( 'wcrb_calendar_apple_calendars_cache', array() );
		if ( is_array( $saved_calendars ) ) {
			foreach ( $saved_calendars as $calendar ) {
				$out .= '<option value="' . esc_attr( $calendar['url'] ) . '" ' . selected( $creds['calendar'], $calendar['url'], false ) . '>' . esc_html( $calendar['name'] ) . '</option>';
			}
		}

		if ( ! empty( $creds['calendar'] ) && ! is_array( $saved_calendars ) ) {
			$out .= '<option value="' . esc_attr( $creds['calendar'] ) . '" selected="selected">' . esc_html( $creds['calendar'] ) . '</option>';
		}

		$out .= '</select>';
		$out .= '</div>';
		$out .= '<div class="cell medium-4">';
		$out .= '<label class="small-label">&nbsp;</label>';
		$out .= '<button type="button" class="button wcrb-calendar-connect">' . esc_html__( 'Connect and load calendars', 'computer-repair-shop' ) . '</button>';
		$out .= '<div class="wcrb-connect-result help-text mt-1"></div>';
		$out .= '</div>';
		$out .= '</div>';

		if ( $is_ready ) {
			$out .= '<p class="mt-2"><span class="label success">' . esc_html__( 'Connected', 'computer-repair-shop' ) . '</span> ';
			$out .= esc_html( $creds['username'] ) . '</p>';
		}

		$out .= '</div>'; // provider panel

		$out .= '</div>'; // box

		return $out;
	}

	/**
	 * Which records sync, and which date drives them.
	 */
	private function render_sources_box() {
		$calendar    = WCRB_APPOINTMENT_CALENDAR::getInstance();
		$date_fields = $calendar->get_job_date_fields();

		$out  = '<div class="wc-rb-grey-bg-box mt-3">';
		$out .= '<h3 class="mb-3 border-bottom pb-2">' . esc_html__( 'What To Sync', 'computer-repair-shop' ) . '</h3>';

		$out .= '<div class="grid-x grid-padding-x">';

		// Appointments.
		$out .= '<div class="cell medium-4">';
		$out .= '<label class="small-label">';
		$out .= '<input type="hidden" name="wcrb_calendar_sync_source_appointment" value="off" />';
		$out .= '<input type="checkbox" name="wcrb_calendar_sync_source_appointment" value="on" ' . checked( get_option( 'wcrb_calendar_sync_source_appointment', 'on' ), 'on', false ) . ' /> ';
		$out .= esc_html__( 'Appointments', 'computer-repair-shop' ) . '</label>';
		$out .= '<p class="help-text">' . esc_html__( 'Uses the appointment date and time.', 'computer-repair-shop' ) . '</p>';
		$out .= '</div>';

		// Jobs.
		$out .= '<div class="cell medium-4">';
		$out .= '<label class="small-label">';
		$out .= '<input type="hidden" name="wcrb_calendar_sync_source_job" value="off" />';
		$out .= '<input type="checkbox" name="wcrb_calendar_sync_source_job" value="on" ' . checked( get_option( 'wcrb_calendar_sync_source_job', 'on' ), 'on', false ) . ' /> ';
		$out .= esc_html__( 'Jobs', 'computer-repair-shop' ) . '</label>';
		$out .= '<select class="form-control mt-1" name="wcrb_calendar_sync_date_field_job">';
		foreach ( $date_fields as $key => $label ) {
			$out .= '<option value="' . esc_attr( $key ) . '" ' . selected( get_option( 'wcrb_calendar_sync_date_field_job', 'delivery_date' ), $key, false ) . '>' . esc_html( $label ) . '</option>';
		}
		$out .= '</select>';
		$out .= '</div>';

		// Estimates.
		$out .= '<div class="cell medium-4">';
		$out .= '<label class="small-label">';
		$out .= '<input type="hidden" name="wcrb_calendar_sync_source_estimate" value="off" />';
		$out .= '<input type="checkbox" name="wcrb_calendar_sync_source_estimate" value="on" ' . checked( get_option( 'wcrb_calendar_sync_source_estimate', 'on' ), 'on', false ) . ' /> ';
		$out .= esc_html__( 'Estimates', 'computer-repair-shop' ) . '</label>';
		$out .= '<select class="form-control mt-1" name="wcrb_calendar_sync_date_field_estimate">';
		foreach ( $date_fields as $key => $label ) {
			if ( 'next_service_date' === $key ) {
				continue; // Estimates never store a next service date.
			}
			$out .= '<option value="' . esc_attr( $key ) . '" ' . selected( get_option( 'wcrb_calendar_sync_date_field_estimate', 'delivery_date' ), $key, false ) . '>' . esc_html( $label ) . '</option>';
		}
		$out .= '</select>';
		$out .= '</div>';

		$out .= '</div>';
		$out .= '<p class="help-text mt-2">' . esc_html__( 'Jobs and estimates only hold a date, so they become all-day events in your calendar. Appointments keep their exact start and end time.', 'computer-repair-shop' ) . '</p>';
		$out .= '</div>';

		return $out;
	}

	/**
	 * Sync status + manual run.
	 */
	private function render_status_box() {
		$sync   = WCRB_CALENDAR_SYNC::getInstance();
		$counts = $sync->get_status_counts();
		$last   = get_option( 'wcrb_calendar_sync_last_run', '' );
		$rows   = $sync->get_recent_rows( 10 );

		$out  = '<div class="wc-rb-grey-bg-box mt-3">';
		$out .= '<h3 class="mb-3 border-bottom pb-2">' . esc_html__( 'Sync Status', 'computer-repair-shop' ) . '</h3>';

		$out .= '<p>';
		$out .= esc_html__( 'Synced:', 'computer-repair-shop' ) . ' <strong>' . (int) $counts['synced'] . '</strong> &nbsp; ';
		$out .= esc_html__( 'Errors:', 'computer-repair-shop' ) . ' <strong>' . (int) $counts['error'] . '</strong> &nbsp; ';
		$out .= esc_html__( 'Last run:', 'computer-repair-shop' ) . ' <strong>' . esc_html( $last ? $last : __( 'never', 'computer-repair-shop' ) ) . '</strong>';
		$out .= '</p>';

		$out .= '<button type="button" class="button wcrb-calendar-sync-now">' . esc_html__( 'Sync now', 'computer-repair-shop' ) . '</button>';
		$out .= '<span class="wcrb-sync-result ml-2"></span>';

		if ( ! empty( $rows ) ) {
			$out .= '<table class="stack w-full mt-3"><thead><tr>';
			$out .= '<th>' . esc_html__( 'Type', 'computer-repair-shop' ) . '</th>';
			$out .= '<th>' . esc_html__( 'Record', 'computer-repair-shop' ) . '</th>';
			$out .= '<th>' . esc_html__( 'Status', 'computer-repair-shop' ) . '</th>';
			$out .= '<th>' . esc_html__( 'Synced at', 'computer-repair-shop' ) . '</th>';
			$out .= '<th>' . esc_html__( 'Error', 'computer-repair-shop' ) . '</th>';
			$out .= '</tr></thead><tbody>';

			foreach ( $rows as $row ) {
				$out .= '<tr>';
				$out .= '<td>' . esc_html( ucfirst( $row->source_type ) ) . '</td>';
				$out .= '<td>#' . (int) $row->source_id . '</td>';
				$out .= '<td>' . esc_html( $row->sync_status ) . '</td>';
				$out .= '<td>' . esc_html( $row->last_synced_at ) . '</td>';
				$out .= '<td>' . esc_html( $row->last_error ) . '</td>';
				$out .= '</tr>';
			}

			$out .= '</tbody></table>';
		} else {
			$out .= '<p class="help-text mt-2">' . esc_html__( 'Nothing has been synced yet.', 'computer-repair-shop' ) . '</p>';
		}

		$out .= '</div>';

		return $out;
	}

	/* ---------------------------------------------------------------------
	 * AJAX
	 * ------------------------------------------------------------------ */

	private function verify() {
		if ( ! $this->is_pro() ) {
			wp_send_json_error( array( 'message' => __( 'This is a Pro feature.', 'computer-repair-shop' ) ) );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to do that.', 'computer-repair-shop' ) ) );
		}

		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'wcrb_calendar_sync_nonce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'computer-repair-shop' ) ) );
		}
	}

	function ajax_save() {
		$this->verify();

		update_option( 'wcrb_calendar_sync_enabled', isset( $_POST['wcrb_calendar_sync_enabled'] ) && 'on' === $_POST['wcrb_calendar_sync_enabled'] ? 'on' : 'off' );

		$provider = isset( $_POST['wcrb_calendar_sync_provider'] ) ? sanitize_key( wp_unslash( $_POST['wcrb_calendar_sync_provider'] ) ) : '';
		update_option( 'wcrb_calendar_sync_provider', $provider );

		update_option( 'wcrb_calendar_apple_username', isset( $_POST['wcrb_calendar_apple_username'] ) ? sanitize_email( wp_unslash( $_POST['wcrb_calendar_apple_username'] ) ) : '' );

		// Only replace the password when a new one is typed.
		if ( ! empty( $_POST['wcrb_calendar_apple_password'] ) ) {
			update_option( 'wcrb_calendar_apple_password', trim( sanitize_text_field( wp_unslash( $_POST['wcrb_calendar_apple_password'] ) ) ) );
		}

		update_option( 'wcrb_calendar_apple_calendar_url', isset( $_POST['wcrb_calendar_apple_calendar_url'] ) ? esc_url_raw( wp_unslash( $_POST['wcrb_calendar_apple_calendar_url'] ) ) : '' );

		// Google OAuth client details.
		update_option( 'wcrb_calendar_google_client_id', isset( $_POST['wcrb_calendar_google_client_id'] ) ? sanitize_text_field( wp_unslash( $_POST['wcrb_calendar_google_client_id'] ) ) : '' );

		if ( ! empty( $_POST['wcrb_calendar_google_client_secret'] ) ) {
			update_option( 'wcrb_calendar_google_client_secret', trim( sanitize_text_field( wp_unslash( $_POST['wcrb_calendar_google_client_secret'] ) ) ) );
		}

		update_option( 'wcrb_calendar_google_calendar_id', isset( $_POST['wcrb_calendar_google_calendar_id'] ) ? sanitize_text_field( wp_unslash( $_POST['wcrb_calendar_google_calendar_id'] ) ) : '' );

		// Outlook (Entra ID) app registration.
		update_option( 'wcrb_calendar_outlook_client_id', isset( $_POST['wcrb_calendar_outlook_client_id'] ) ? sanitize_text_field( wp_unslash( $_POST['wcrb_calendar_outlook_client_id'] ) ) : '' );

		if ( ! empty( $_POST['wcrb_calendar_outlook_client_secret'] ) ) {
			update_option( 'wcrb_calendar_outlook_client_secret', trim( sanitize_text_field( wp_unslash( $_POST['wcrb_calendar_outlook_client_secret'] ) ) ) );
		}

		$tenant = isset( $_POST['wcrb_calendar_outlook_tenant'] ) ? sanitize_text_field( wp_unslash( $_POST['wcrb_calendar_outlook_tenant'] ) ) : 'common';
		update_option( 'wcrb_calendar_outlook_tenant', empty( $tenant ) ? 'common' : $tenant );

		update_option( 'wcrb_calendar_outlook_calendar_id', isset( $_POST['wcrb_calendar_outlook_calendar_id'] ) ? sanitize_text_field( wp_unslash( $_POST['wcrb_calendar_outlook_calendar_id'] ) ) : '' );

		foreach ( array( 'appointment', 'job', 'estimate' ) as $source ) {
			$key   = 'wcrb_calendar_sync_source_' . $source;
			$value = ( isset( $_POST[ $key ] ) && 'on' === $_POST[ $key ] ) ? 'on' : 'off';
			update_option( $key, $value );
		}

		foreach ( array( 'job', 'estimate' ) as $source ) {
			$key   = 'wcrb_calendar_sync_date_field_' . $source;
			$value = isset( $_POST[ $key ] ) ? sanitize_key( wp_unslash( $_POST[ $key ] ) ) : 'delivery_date';
			update_option( $key, $value );
		}

		wp_send_json(
			array(
				'message' => __( 'Calendar sync settings saved.', 'computer-repair-shop' ),
				'success' => 'YES',
			)
		);
	}

	function ajax_test() {
		$this->verify();

		$caldav = WCRB_CALDAV_PROVIDER::getInstance();
		$result = $caldav->test_connection();

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		update_option( 'wcrb_calendar_apple_calendars_cache', $result );

		wp_send_json_success(
			array(
				'message'   => sprintf( /* translators: %d: number of calendars found */ __( 'Connected. Found %d calendar(s).', 'computer-repair-shop' ), count( $result ) ),
				'calendars' => $result,
			)
		);
	}

	function ajax_calendars() {
		$this->verify();

		$caldav = WCRB_CALDAV_PROVIDER::getInstance();
		$result = $caldav->test_connection();

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		update_option( 'wcrb_calendar_apple_calendars_cache', $result );

		wp_send_json_success( array( 'calendars' => $result ) );
	}

	function ajax_sync_now() {
		$this->verify();

		$sync = WCRB_CALENDAR_SYNC::getInstance();

		if ( ! $sync->is_enabled() ) {
			wp_send_json_error( array( 'message' => __( 'Enable automatic sync and connect a calendar first.', 'computer-repair-shop' ) ) );
		}

		$summary = $sync->sync_all( 60 );

		wp_send_json_success(
			array(
				'message' => sprintf(
					/* translators: 1: synced count, 2: failed count. */
					__( 'Sync finished. %1$d synced, %2$d failed.', 'computer-repair-shop' ),
					$summary['synced'],
					$summary['failed']
				),
			)
		);
	}

	function ajax_disconnect() {
		$this->verify();

		delete_option( 'wcrb_calendar_apple_password' );
		delete_option( 'wcrb_calendar_apple_calendars_cache' );
		update_option( 'wcrb_calendar_apple_calendar_url', '' );

		wp_send_json_success( array( 'message' => __( 'Calendar disconnected.', 'computer-repair-shop' ) ) );
	}

	/* ---------------------------------------------------------------------
	 * Google OAuth
	 * ------------------------------------------------------------------ */

	/**
	 * Google redirects the browser here after consent.
	 *
	 * This is a top-level navigation, not an AJAX call, so it ends by sending
	 * the user back to the settings tab with a notice in the URL.
	 */
	function handle_google_callback() {
		if ( ! $this->is_pro() || ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to connect a calendar.', 'computer-repair-shop' ) );
		}

		$google = WCRB_GOOGLE_PROVIDER::getInstance();

		$error = isset( $_GET['error'] ) ? sanitize_text_field( wp_unslash( $_GET['error'] ) ) : '';

		if ( ! empty( $error ) ) {
			$this->redirect_with_notice( __( 'Google rejected the connection request.', 'computer-repair-shop' ) . ' (' . $error . ')' );
		}

		$state = isset( $_GET['state'] ) ? sanitize_text_field( wp_unslash( $_GET['state'] ) ) : '';
		$code  = isset( $_GET['code'] ) ? sanitize_text_field( wp_unslash( $_GET['code'] ) ) : '';

		if ( ! $google->verify_state( $state ) ) {
			$this->redirect_with_notice( __( 'The Google connection request expired. Please try again.', 'computer-repair-shop' ) );
		}

		if ( empty( $code ) ) {
			$this->redirect_with_notice( __( 'Google did not return an authorization code.', 'computer-repair-shop' ) );
		}

		$result = $google->exchange_code( $code );

		if ( is_wp_error( $result ) ) {
			$this->redirect_with_notice( $result->get_error_message() );
		}

		// Pre-load the calendar list so the owner can pick one immediately.
		$calendars = $google->list_calendars();

		if ( ! is_wp_error( $calendars ) ) {
			update_option( 'wcrb_calendar_google_calendars_cache', $calendars );

			// Default to the primary calendar when nothing is chosen yet.
			if ( empty( get_option( 'wcrb_calendar_google_calendar_id' ) ) ) {
				foreach ( $calendars as $calendar ) {
					if ( ! empty( $calendar['primary'] ) ) {
						update_option( 'wcrb_calendar_google_calendar_id', $calendar['id'] );
						break;
					}
				}
			}
		}

		$this->redirect_with_notice( __( 'Google Calendar connected. Choose a calendar and save.', 'computer-repair-shop' ), 'success' );
	}

	/**
	 * Returns to the settings page with a status notice.
	 */
	private function redirect_with_notice( $message, $type = 'error' ) {
		$url = add_query_arg(
			array(
				'page'                 => 'wc-computer-rep-shop',
				'wcrb_calendar_notice' => rawurlencode( $message ),
				'wcrb_calendar_type'   => $type,
				'wcrb_tab'             => 'wcrb_calendar_sync',
			),
			admin_url( 'admin.php' )
		);

		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * Loads the Google calendar list for the picker.
	 */
	function ajax_google_calendars() {
		$this->verify();

		$google = WCRB_GOOGLE_PROVIDER::getInstance();

		if ( ! $google->is_configured() && ! $google->needs_authorization() ) {
			wp_send_json_error( array( 'message' => __( 'Save your OAuth client ID and secret, then click Connect.', 'computer-repair-shop' ) ) );
		}

		$calendars = $google->list_calendars();

		if ( is_wp_error( $calendars ) ) {
			wp_send_json_error( array( 'message' => $calendars->get_error_message() ) );
		}

		update_option( 'wcrb_calendar_google_calendars_cache', $calendars );

		wp_send_json_success( array( 'calendars' => $calendars ) );
	}

	/**
	 * Revokes the Google token.
	 */
	function ajax_google_disconnect() {
		$this->verify();

		WCRB_GOOGLE_PROVIDER::getInstance()->disconnect();
		delete_option( 'wcrb_calendar_google_calendars_cache' );

		wp_send_json_success( array( 'message' => __( 'Google Calendar disconnected.', 'computer-repair-shop' ) ) );
	}

	/* ---------------------------------------------------------------------
	 * Outlook OAuth
	 * ------------------------------------------------------------------ */

	/**
	 * Microsoft redirects the browser here after consent.
	 */
	function handle_outlook_callback() {
		if ( ! $this->is_pro() || ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to connect a calendar.', 'computer-repair-shop' ) );
		}

		$outlook = WCRB_OUTLOOK_PROVIDER::getInstance();

		$error = isset( $_GET['error'] ) ? sanitize_text_field( wp_unslash( $_GET['error'] ) ) : '';

		if ( ! empty( $error ) ) {
			$description = isset( $_GET['error_description'] ) ? sanitize_text_field( wp_unslash( $_GET['error_description'] ) ) : $error;
			$this->redirect_with_notice( __( 'Microsoft rejected the connection request.', 'computer-repair-shop' ) . ' (' . $description . ')' );
		}

		$state = isset( $_GET['state'] ) ? sanitize_text_field( wp_unslash( $_GET['state'] ) ) : '';
		$code  = isset( $_GET['code'] ) ? sanitize_text_field( wp_unslash( $_GET['code'] ) ) : '';

		if ( ! $outlook->verify_state( $state ) ) {
			$this->redirect_with_notice( __( 'The Outlook connection request expired. Please try again.', 'computer-repair-shop' ) );
		}

		if ( empty( $code ) ) {
			$this->redirect_with_notice( __( 'Microsoft did not return an authorization code.', 'computer-repair-shop' ) );
		}

		$result = $outlook->exchange_code( $code );

		if ( is_wp_error( $result ) ) {
			$this->redirect_with_notice( $result->get_error_message() );
		}

		$calendars = $outlook->list_calendars();

		if ( ! is_wp_error( $calendars ) ) {
			update_option( 'wcrb_calendar_outlook_calendars_cache', $calendars );

			if ( empty( get_option( 'wcrb_calendar_outlook_calendar_id' ) ) ) {
				foreach ( $calendars as $calendar ) {
					if ( ! empty( $calendar['primary'] ) ) {
						update_option( 'wcrb_calendar_outlook_calendar_id', $calendar['id'] );
						break;
					}
				}
			}
		}

		$this->redirect_with_notice( __( 'Outlook Calendar connected. Choose a calendar and save.', 'computer-repair-shop' ), 'success' );
	}

	/**
	 * Loads the Outlook calendar list for the picker.
	 */
	function ajax_outlook_calendars() {
		$this->verify();

		$outlook = WCRB_OUTLOOK_PROVIDER::getInstance();

		if ( ! $outlook->is_configured() && ! $outlook->needs_authorization() ) {
			wp_send_json_error( array( 'message' => __( 'Save your Microsoft app ID and secret, then click Connect.', 'computer-repair-shop' ) ) );
		}

		$calendars = $outlook->list_calendars();

		if ( is_wp_error( $calendars ) ) {
			wp_send_json_error( array( 'message' => $calendars->get_error_message() ) );
		}

		update_option( 'wcrb_calendar_outlook_calendars_cache', $calendars );

		wp_send_json_success( array( 'calendars' => $calendars ) );
	}

	/**
	 * Clears the stored Outlook token.
	 */
	function ajax_outlook_disconnect() {
		$this->verify();

		WCRB_OUTLOOK_PROVIDER::getInstance()->disconnect();
		delete_option( 'wcrb_calendar_outlook_calendars_cache' );

		wp_send_json_success( array( 'message' => __( 'Outlook Calendar disconnected.', 'computer-repair-shop' ) ) );
	}
}

endif;
