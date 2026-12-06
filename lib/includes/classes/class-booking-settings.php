<?php
/**
 * The file contains the functions related to Shortcode Pages
 *
 * Help setup pages to they can be used in notifications and other items
 *
 * @package computer-repair-shop
 * @version 3.7947
 */

defined( 'ABSPATH' ) || exit;

class WCRB_MANAGE_BOOKING {

	private $TABID = "wc_rb_manage_bookings";

	function __construct() {
        add_action( 'wc_rb_settings_tab_menu_item', array( $this, 'add_booking_tab_in_settings_menu' ), 10, 2 );
        add_action( 'wc_rb_settings_tab_body', array( $this, 'add_booking_tab_in_settings_body' ), 10, 2 );
		add_action( 'wp_ajax_wc_rb_update_booking_settings', array( $this, 'wc_rb_update_booking_settings' ) );
    }

	function add_booking_tab_in_settings_menu() {
        $active = '';

        $menu_output = '<li class="tabs-title' . esc_attr($active) . '" role="presentation">';
        $menu_output .= '<a href="#' . esc_attr( $this->TABID ) . '" role="tab" aria-controls="' . esc_attr( $this->TABID ) . '" aria-selected="true" id="' . esc_attr( $this->TABID ) . '-label">';
        $menu_output .= '<h2>' . esc_html__( 'Booking Settings', 'computer-repair-shop' ) . '</h2>';
        $menu_output .=	'</a>';
        $menu_output .= '</li>';

        echo wp_kses_post( $menu_output );
    }
	
	function add_booking_tab_in_settings_body() {
        global $wpdb, $WCRB_MANAGE_DEVICES;

        $active = '';

        $is_active = wc_rs_license_state();
		
		$wc_device_brand_label 	= ( empty( get_option( 'wc_device_brand_label' ) ) ) ? esc_html__( 'Device Brand', 'computer-repair-shop' ) : get_option( 'wc_device_brand_label' );
		$wc_device_type_label 	= ( empty( get_option( 'wc_device_type_label' ) ) ) ? esc_html__( 'Device Type', 'computer-repair-shop' ) : get_option( 'wc_device_type_label' );
		$wc_device_label 		= ( empty( get_option( 'wc_device_label' ) ) ) ? esc_html__( 'Device', 'computer-repair-shop' ) : get_option( 'wc_device_label' );

		$wc_booking_default_type  = ( empty( get_option( 'wc_booking_default_type' ) ) ) ? '' : get_option( 'wc_booking_default_type' );
		$wc_booking_default_brand  = ( empty( get_option( 'wc_booking_default_brand' ) ) ) ? '' : get_option( 'wc_booking_default_brand' );
		$wc_booking_default_device = ( empty( get_option( 'wc_booking_default_device' ) ) ) ? '' : get_option( 'wc_booking_default_device' );

		$setting_body = '<div class="tabs-panel team-wrap' . esc_attr( $active ) . '" 
        id="' . esc_attr( $this->TABID ) . '" 
        role="tabpanel" 
        aria-hidden="true" 
        aria-labelledby="' . esc_attr( $this->TABID ) . '-label">';

		$setting_body .= '<div class="wc-rb-manage-devices">';
		$setting_body .= '<h2>' . esc_html__( 'Booking Settings', 'computer-repair-shop' ) . '</h2>';
		
		$setting_body .= '<form data-async data-abide class="needs-validation" novalidate method="post" data-success-class=".booking_success_msg">';

		$setting_body .= '<div class="wc-rb-grey-bg-box">';
		$setting_body .= '<h2>' . esc_html__( 'Booking Email To Customer', 'computer-repair-shop' ) . '</h2>';

		$setting_body .= '<table><tr>
							<th>
								<label for="wcrb_turn_off_booking_attachment"><strong>
									' . esc_html__( 'Disable PDF Attachment With Booking?', 'computer-repair-shop' ) . '
								</strong></label>
							</th>
							<td>
								<input type="checkbox" name="wcrb_turn_off_booking_attachment" id="wcrb_turn_off_booking_attachment" value="YES" ' . checked( get_option( 'wcrb_turn_off_booking_attachment' ), 'YES', false ) . ' />
							</td></tr></table>';

		$setting_body .= '<div class="grid-container"><div class="grid-x grid-padding-x">';

		$menu_name_p 	= get_option( 'blogname' );
		$value 		  = ( ! empty ( get_option( 'booking_email_subject_to_customer' ) ) ) ? get_option( 'booking_email_subject_to_customer' ) : 'We have received your booking order! | ' . $menu_name_p;

		$setting_body .= '<div class="medium-12 cell"><label for="booking_email_subject_to_customer">
							' . esc_html__( 'Email subject', 'computer-repair-shop' ) . '
								<input type="text" id="booking_email_subject_to_customer" name="booking_email_subject_to_customer" value="' . esc_html( $value ) . '" />
							</label></div>';

		$saved_message = ( empty( get_option( 'booking_email_body_to_customer' ) ) ) ? '' : get_option( 'booking_email_body_to_customer' );
		$_casenumberl = wcrb_get_label( 'casenumber', 'first' );

$message = 'Hello {{customer_full_name}},

Thank you for booking. We have received your job id : {{job_id}} and assigned you '. $_casenumberl .' : {{case_number}}

For your device : {{customer_device_label}} 

Note: Job status page will not able to show your job details unless its approved from our side. During our working hours its done quickly.

We will get in touch whenever its needed. You can always check your job status by clicking {{start_anch_status_check_link}} Check Status {{end_anch_status_check_link}}.

Direct status check link : {{status_check_link}}

Details which we have received from you are below. 

{{order_invoice_details}}

Thank you again for your business!';
							
		$saved_message = ( empty( $saved_message ) ) ? $message : $saved_message;						

		$setting_body .= '<div class="medium-12 cell"><label for="booking_email_body_to_customer">
							'. esc_html__( 'Email body', 'computer-repair-shop' ) .'<br>
							'. esc_html__( 'Available Keywords', 'computer-repair-shop' ) .' {{customer_full_name}} {{customer_device_label}} {{status_check_link}} {{start_anch_status_check_link}} Check Status {{end_anch_status_check_link}} {{order_invoice_details}} {{job_id}} {{case_number}}
							<textarea id="booking_email_body_to_customer" name="booking_email_body_to_customer" rows="4">'. esc_textarea( $saved_message ) .'</textarea>
						</label></div>';
						
		//Setting Starts
		$setting_body .= '<h2 class="cell">' . esc_html__( 'Booking SMS to customer', 'computer-repair-shop' ) . '</h2>';

		// ★ NEW: Disable SMS Checkbox
		$setting_body .= '<div class="medium-12 cell"><label for="wcrb_disable_booking_sms" style="display: flex; align-items: center; gap: 8px;">
								<input type="checkbox" name="wcrb_disable_booking_sms" id="wcrb_disable_booking_sms" value="on" ' . checked( get_option( 'wcrb_disable_booking_sms' ), 'on', false ) . ' />
								<strong>' . esc_html__( 'Disable the SMS to customer on Bookings?', 'computer-repair-shop' ) . '</strong>
							</label></div>';

		$setting_body .= '<div class="medium-12 cell topmargin-ten"><label for="wcrb_booking_sms_notification_message">
								' . esc_html__( 'Send SMS to customer after booking', 'computer-repair-shop' ) . '
							</label></div>';
		$setting_body .= '<div class="medium-12 cell">';
		$setting_body .= esc_html__( 'Available keywords', 'computer-repair-shop' );
		$setting_body .= ' {{customer_full_name}} {{customer_device_label}} {{status_check_link}} {{job_id}} {{case_number}}' . '<br>';							

		$_casenumberl = wcrb_get_label( 'casenumber', 'none' );
		$saved_message = ( empty( get_option( 'wcrb_booking_sms_notification_message' ) ) ) ? '' : get_option( 'wcrb_booking_sms_notification_message' );

		$message 	   = 'Hello {{customer_full_name}}, your repair job {{case_number}} has been received. You can check its status here: {{status_check_link}}. Thank you for choosing us!';
		$saved_message = ( empty( $saved_message ) ) ? $message : $saved_message;
		$setting_body .= '<textarea rows="3" name="wcrb_booking_sms_notification_message" id="wcrb_booking_sms_notification_message">' . esc_html( $saved_message ) . '</textarea>';

		$setting_body .= '</div>';
		//Setting Ends.


		//Email to Administrator
		$setting_body .= '<h2 class="cell">' . esc_html__( 'Booking email to administrator', 'computer-repair-shop' ) . '</h2>';
		$value 		  = ( ! empty ( get_option( 'booking_email_subject_to_admin' ) ) ) ? get_option( 'booking_email_subject_to_admin' ) : 'You have new booking order | ' . $menu_name_p;

		$setting_body .= '<div class="medium-12 cell"><label for="booking_email_subject_to_admin">
							' . esc_html__( 'Email subject', 'computer-repair-shop' ) . '
								<input type="text" id="booking_email_subject_to_admin" name="booking_email_subject_to_admin" value="' . esc_html( $value ) . '" />
							</label></div>';

		$saved_message = ( empty( get_option( 'booking_email_body_to_admin' ) ) ) ? '' : get_option( 'booking_email_body_to_admin' );

		$_casenumberl = wcrb_get_label( 'casenumber', 'first' );

$message = 'Hello,

You have received a new booking job ID: {{job_id}} '. $_casenumberl .': {{case_number}}.

From Customer : {{customer_full_name}}

Job Details are listed below.

{{order_invoice_details}}
';
		$saved_message = ( empty( $saved_message ) ) ? $message : $saved_message;						

		$setting_body .= '<div class="medium-12 cell"><label for="booking_email_body_to_admin">
							'. esc_html__( 'Email body', 'computer-repair-shop' ) .'<br>
							'. esc_html__( 'Available Keywords', 'computer-repair-shop' ) .' {{customer_full_name}} {{customer_device_label}} {{status_check_link}} {{start_anch_status_check_link}} Check Status {{end_anch_status_check_link}} {{order_invoice_details}} {{job_id}} {{case_number}}
							<textarea id="booking_email_body_to_admin" name="booking_email_body_to_admin" rows="4">'. esc_textarea( $saved_message ) .'</textarea>
						</label></div>';
		//Email to Administrator Ends

		$setting_body .= '</div></div><!-- End of grid Container and Grid X /-->';
		$setting_body .= '</div>';

		$setting_body .= '<table class="form-table border"><tbody>';

		$setting_body .= '<tr>
							<th scope="row">
								<label for="wcrb_turn_booking_forms_to_jobs_b">
									' . esc_html__( 'Booking & Quote Forms', 'computer-repair-shop' ) . '
								</label>
							</th>';
		$setting_body .= '<td>';

		$wcrb_turn_booking_forms_to_jobs = get_option( 'wcrb_turn_booking_forms_to_jobs' );
		$wcrb_turn_booking_forms_to_jobs = ( $wcrb_turn_booking_forms_to_jobs == 'on' ) ? 'checked="checked"' : '';
		
		$setting_body .= '<input type="checkbox" ' . esc_html( $wcrb_turn_booking_forms_to_jobs ) . ' name="wcrb_turn_booking_forms_to_jobs" id="wcrb_turn_booking_forms_to_jobs_b" />';
		
		$setting_body .= '<label for="wcrb_turn_booking_forms_to_jobs_b">';
		$setting_body .= esc_html__( 'Send booking forms & quote forms to jobs instead of estimates ', 'computer-repair-shop' );
		$setting_body .= '</label></td></tr>';

		$setting_body .= '<tr>
							<th scope="row">
								<label for="wcrb_turn_off_other_device_brands">
									' . esc_html__( 'Other Devices & Brands', 'computer-repair-shop' ) . '
								</label>
							</th>';
		$setting_body .= '<td>';

		$wcrb_turn_off_other_device_brands = get_option( 'wcrb_turn_off_other_device_brands' );
		$wcrb_turn_off_other_device_brands = ( $wcrb_turn_off_other_device_brands == 'on' ) ? 'checked="checked"' : '';
		
		$setting_body .= '<input type="checkbox" ' . esc_html( $wcrb_turn_off_other_device_brands ) . ' name="wcrb_turn_off_other_device_brands" id="wcrb_turn_off_other_device_brands_b" />';
		
		$setting_body .= '<label for="wcrb_turn_off_other_device_brands_b">';
		$setting_body .= esc_html__( 'Turn off other option for devices and brands ', 'computer-repair-shop' );
		$setting_body .= '</label></td></tr>';

		//Other type option
		$wcrb_device_type_label = ( empty( get_option( 'wc_device_type_label' ) ) ) ? esc_html__( 'Device Type', 'computer-repair-shop' ) : get_option( 'wc_device_type_label' );

		$setting_body .= '<tr>
							<th scope="row">
								<label for="wcrb_turn_off_other_device_type">
									' . esc_html( $wcrb_device_type_label ) . '
								</label>
							</th>';
		$setting_body .= '<td>';

		$wcrb_turn_off_other_device_type = get_option( 'wcrb_turn_off_other_device_type' );
		$wcrb_turn_off_other_device_type = ( $wcrb_turn_off_other_device_type == 'on' ) ? 'checked="checked"' : '';

		$setting_body .= '<input type="checkbox" ' . esc_html( $wcrb_turn_off_other_device_type ) . ' name="wcrb_turn_off_other_device_type" id="wcrb_turn_off_other_device_type_b" />';

		$setting_body .= '<label for="wcrb_turn_off_other_device_type_b">';
		$setting_body .= esc_html__( 'Turn off other option for types in booking page', 'computer-repair-shop' );
		$setting_body .= '</label></td></tr>';
		//Other type option ends

		//Other service option
		$setting_body .= '<tr>
		<th scope="row">
			<label for="wcrb_turn_off_other_service">
				' . esc_html__( 'Other Service', 'computer-repair-shop' ) . '
			</label>
		</th>';
		$setting_body .= '<td>';

		$wcrb_turn_off_other_service = get_option( 'wcrb_turn_off_other_service' );
		$wcrb_turn_off_other_service = ( $wcrb_turn_off_other_service == 'on' ) ? 'checked="checked"' : '';

		$setting_body .= '<input type="checkbox" ' . esc_html( $wcrb_turn_off_other_service ) . ' name="wcrb_turn_off_other_service" id="wcrb_turn_off_other_service" />';

		$setting_body .= '<label for="wcrb_turn_off_other_service">';
		$setting_body .= esc_html__( 'Turn off other service option', 'computer-repair-shop' );
		$setting_body .= '</label></td></tr>';
		//Other service option ends

		//START - Hide service prices Starts
		$setting_body .= '<tr>
		<th scope="row">
			<label for="wcrb_turn_off_service_price">
				' . esc_html__( 'Disable Service Prices', 'computer-repair-shop' ) . '
			</label>
		</th>';
		$setting_body .= '<td>';

		$wcrb_turn_off_service_price = get_option( 'wcrb_turn_off_service_price' );
		$wcrb_turn_off_service_price = ( $wcrb_turn_off_service_price == 'on' ) ? 'checked="checked"' : '';

		$setting_body .= '<input type="checkbox" ' . esc_html( $wcrb_turn_off_service_price ) . ' name="wcrb_turn_off_service_price" id="wcrb_turn_off_service_price" />';

		$setting_body .= '<label for="wcrb_turn_off_service_price">';
		$setting_body .= esc_html__( 'Turn off prices from services', 'computer-repair-shop' );
		$setting_body .= '</label></td></tr>';
		//END - Hide service prices ends

		//START Hide device ID/IMEI field from booking
		$setting_body .= '<tr>
		<th scope="row">
			<label for="wcrb_turn_off_idimei_booking">
				' . esc_html__( 'Disable ID/IMEI Field', 'computer-repair-shop' ) . '
			</label>
		</th>';
		$setting_body .= '<td>';

		$wcrb_turn_off_idimei_booking = get_option( 'wcrb_turn_off_idimei_booking' );
		$wcrb_turn_off_idimei_booking = ( $wcrb_turn_off_idimei_booking == 'on' ) ? 'checked="checked"' : '';

		$setting_body .= '<input type="checkbox" ' . esc_html( $wcrb_turn_off_idimei_booking ) . ' name="wcrb_turn_off_idimei_booking" id="wcrb_turn_off_idimei_booking" />';

		$setting_body .= '<label for="wcrb_turn_off_idimei_booking">';
		$setting_body .= esc_html__( 'Turn off id/imei field from booking form', 'computer-repair-shop' );
		$setting_body .= '</label></td></tr>';
		//END Hide device ID/IMEI field from booking

		//Enable or disable the captcha
		$setting_body .= '<tr>
		<th scope="row">
			<label for="wcrb_turn_off_captcha">
				' . esc_html__( 'Disable Captcha', 'computer-repair-shop' ) . '
			</label>
		</th>';
		$setting_body .= '<td>';

		$wcrb_turn_off_captcha = get_option( 'wcrb_turn_off_captcha' );
		$wcrb_turn_off_captcha = ( $wcrb_turn_off_captcha == 'on' ) ? 'checked="checked"' : '';

		$setting_body .= '<input type="checkbox" ' . esc_html( $wcrb_turn_off_captcha ) . ' name="wcrb_turn_off_captcha" id="wcrb_turn_off_captcha" />';

		$setting_body .= '<label for="wcrb_turn_off_captcha">';
		$setting_body .= esc_html__( 'Turn off captcha from booking form', 'computer-repair-shop' );
		$setting_body .= '</label></td></tr>';
		//END Hide device ID/IMEI field from booking

		$setting_body .= '<tr><th scope="row"><label for="wc_booking_default_type">' . esc_html__( 'Select default ', 'computer-repair-shop' ) . ' ' . $wc_device_type_label . '</label></th><td>';
		$setting_body .= '<label>' . esc_html__( 'Keep selected on booking page', 'computer-repair-shop' ) . '</label>';
		$setting_body .= '<select data-security="' . wp_create_nonce( 'wcrb_nonce_adrepairbuddy' ) . '" name="wc_booking_default_type" id="wc_booking_default_type" class="regular-text">';
		$setting_body .= $WCRB_MANAGE_DEVICES->generate_device_type_options( $wc_booking_default_type, '' );
		$setting_body .= '</select>';
		$setting_body .= '</td></tr>';

		$setting_body .= '<tr><th scope="row"><label for="wc_booking_default_brand">' . esc_html__( 'Select default ', 'computer-repair-shop' ) . ' ' . $wc_device_brand_label . '</label></th><td>';
		$setting_body .= '<label>' . esc_html__( 'Keep selected on booking page', 'computer-repair-shop' ) . '</label>';
		$setting_body .= '<select data-security="' . wp_create_nonce( 'wcrb_nonce_adrepairbuddy' ) . '" name="wc_booking_default_brand" id="wc_booking_default_brand" class="regular-text">';
		$setting_body .= $WCRB_MANAGE_DEVICES->generate_manufacture_options( $wc_booking_default_brand, '' );
		$setting_body .= '</select>';
		$setting_body .= '</td></tr>';

		$setting_body .= '<tr><th scope="row"><label for="wc_booking_default_device">' . esc_html__( 'Select default ', 'computer-repair-shop' ) . ' ' . $wc_device_label . '</label></th><td>';
		$setting_body .= '<label>' . esc_html__( 'Keep selected on booking page', 'computer-repair-shop' ) . '</label>';
		$setting_body .= '<select name="wc_booking_default_device" id="wc_booking_default_device" class="regular-text">';
		$setting_body .= $WCRB_MANAGE_DEVICES->generate_device_options( $wc_booking_default_device, '' );
		$setting_body .= '</select>';
		$setting_body .= '</td></tr>';

		$setting_body .= '</tbody></table>';

		$setting_body .= '<input type="hidden" name="form_type" value="wc_rb_update_sett_bookings" />';
		$setting_body .= wp_nonce_field( 'wcrb_nonce_setting_booking', 'wcrb_nonce_setting_booking_field', true, false );

		$setting_body .= '<div class="booking_success_msg"></div>';
		if ( $is_active ) {
			$setting_body .= '<button type="submit" class="button button-primary" data-type="rbssubmitdevices">' . esc_html__( 'Update Options', 'computer-repair-shop' ) . '</button>';
		} else {
			$setting_body .= wcrb_pro_required_notice();
		}
		$setting_body .= '</form>';

		$setting_body .= '</div><!-- wc rb Devices /-->';
		$setting_body .= '</div><!-- Tabs Panel /-->';

		$allowedHTML = ( function_exists( 'wc_return_allowed_tags' ) ) ? wc_return_allowed_tags() : '';
		echo wp_kses( $setting_body, $allowedHTML );
	}

	function wc_rb_update_booking_settings() {
		$message = '';
		$success = 'NO';

		if ( ! wc_rs_license_state() ) {
			$values['message'] = esc_html__( 'Pro feature! Plugin activation required.', 'computer-repair-shop' );
			$values['success'] = 'NO';
			wp_send_json( $values );
			wp_die();
		}

		if ( ! isset( $_POST['wcrb_nonce_setting_booking_field'] ) || ! wp_verify_nonce( $_POST['wcrb_nonce_setting_booking_field'], 'wcrb_nonce_setting_booking' ) ) {
			$message = esc_html__( "Something is wrong with your submission!", "computer-repair-shop" );
		} else {
			//process form data
			$wc_booking_default_brand          = ( ! isset( $_POST['wc_booking_default_brand'] ) ) ? '' : sanitize_text_field( $_POST['wc_booking_default_brand'] );
			$wc_booking_default_device          = ( ! isset( $_POST['wc_booking_default_device'] ) ) ? '' : sanitize_text_field( $_POST['wc_booking_default_device'] );
			$wc_booking_default_type           = ( ! isset( $_POST['wc_booking_default_type'] ) ) ? '' : sanitize_text_field( $_POST['wc_booking_default_type'] );
			$booking_email_subject_to_customer = ( ! isset( $_POST['booking_email_subject_to_customer'] ) || empty( $_POST['booking_email_subject_to_customer'] ) ) ? '' : sanitize_text_field( wp_unslash( $_POST['booking_email_subject_to_customer'] ) );
			$booking_email_body_to_customer	   = ( ! isset( $_POST['booking_email_body_to_customer'] ) || empty( $_POST['booking_email_body_to_customer'] ) ) ? '' : sanitize_textarea_field( $_POST['booking_email_body_to_customer'] );
			$booking_email_subject_to_admin    = ( ! isset( $_POST['booking_email_subject_to_admin'] ) || empty( $_POST['booking_email_subject_to_admin'] ) ) ? '' : sanitize_text_field( wp_unslash( $_POST['booking_email_subject_to_admin'] ) );
			$booking_email_body_to_admin	   = ( ! isset( $_POST['booking_email_body_to_admin'] ) || empty( $_POST['booking_email_body_to_admin'] ) ) ? '' : sanitize_textarea_field( $_POST['booking_email_body_to_admin'] );
			$wcrb_turn_booking_forms_to_jobs   = ( ! isset( $_POST['wcrb_turn_booking_forms_to_jobs'] ) ) ? '' : sanitize_text_field( $_POST['wcrb_turn_booking_forms_to_jobs'] );
			$wcrb_turn_off_other_device_brands = ( ! isset( $_POST['wcrb_turn_off_other_device_brands'] ) ) ? '' : sanitize_text_field( $_POST['wcrb_turn_off_other_device_brands'] );
			$wcrb_turn_off_other_device_type   = ( ! isset( $_POST['wcrb_turn_off_other_device_type'] ) ) ? '' : sanitize_text_field( $_POST['wcrb_turn_off_other_device_type'] );
			$wcrb_turn_off_other_service 	   = ( ! isset( $_POST['wcrb_turn_off_other_service'] ) ) ? '' : sanitize_text_field( $_POST['wcrb_turn_off_other_service'] );
			$wcrb_turn_off_service_price 	   = ( ! isset( $_POST['wcrb_turn_off_service_price'] ) ) ? '' : sanitize_text_field( $_POST['wcrb_turn_off_service_price'] );
			$wcrb_turn_off_idimei_booking 	   = ( ! isset( $_POST['wcrb_turn_off_idimei_booking'] ) ) ? '' : sanitize_text_field( $_POST['wcrb_turn_off_idimei_booking'] );
			$wcrb_turn_off_captcha			   = ( ! isset( $_POST['wcrb_turn_off_captcha'] ) ) ? '' : sanitize_text_field( $_POST['wcrb_turn_off_captcha'] );
			$wcrb_turn_off_booking_attachment  = ( ! isset( $_POST['wcrb_turn_off_booking_attachment'] ) ) ? '' : sanitize_text_field( $_POST['wcrb_turn_off_booking_attachment'] );
			$wcrb_booking_sms_notification_message = ( ! isset( $_POST['wcrb_booking_sms_notification_message'] ) || empty( $_POST['wcrb_booking_sms_notification_message'] ) ) ? '' : sanitize_textarea_field( $_POST['wcrb_booking_sms_notification_message'] );
			
			// ★ NEW: Capture the disable SMS value
			$wcrb_disable_booking_sms = ( ! isset( $_POST['wcrb_disable_booking_sms'] ) ) ? '' : sanitize_text_field( $_POST['wcrb_disable_booking_sms'] );

			update_option( 'wcrb_turn_off_booking_attachment', $wcrb_turn_off_booking_attachment );
			update_option( 'wcrb_turn_booking_forms_to_jobs', 	$wcrb_turn_booking_forms_to_jobs );
			update_option( 'wcrb_turn_off_other_device_brands', $wcrb_turn_off_other_device_brands );
			update_option( 'wcrb_turn_off_other_device_type', $wcrb_turn_off_other_device_type );
			update_option( 'wcrb_turn_off_idimei_booking', 		$wcrb_turn_off_idimei_booking );
			update_option( 'wcrb_turn_off_captcha', 			$wcrb_turn_off_captcha );
			update_option( 'wcrb_turn_off_service_price', 		$wcrb_turn_off_service_price );
			update_option( 'wcrb_turn_off_other_service', 		$wcrb_turn_off_other_service );
			update_option( 'booking_email_body_to_admin', 		$booking_email_body_to_admin );
			update_option( 'booking_email_subject_to_admin', 	$booking_email_subject_to_admin );
			update_option( 'booking_email_body_to_customer', 	$booking_email_body_to_customer );
			update_option( 'booking_email_subject_to_customer', $booking_email_subject_to_customer );
			update_option( 'wc_booking_default_type', 			$wc_booking_default_type );
			update_option( 'wc_booking_default_brand', 			$wc_booking_default_brand );
			update_option( 'wc_booking_default_device', 		$wc_booking_default_device );
			update_option( 'wcrb_booking_sms_notification_message', $wcrb_booking_sms_notification_message );
			
			// ★ NEW: Update the option in database
			update_option( 'wcrb_disable_booking_sms', $wcrb_disable_booking_sms );

			$message = esc_html__( 'Settings updated!', 'computer-repair-shop' );
		}

		$values['message'] = $message;
		$values['success'] = $success;

		wp_send_json( $values );
		wp_die();
	}
}