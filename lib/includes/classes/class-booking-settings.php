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
		
		$wc_device_brand_label = ( empty( get_option( 'wc_device_brand_label' ) ) ) ? esc_html__( 'Device Brand', 'computer-repair-shop' ) : get_option( 'wc_device_brand_label' );
		$wc_device_type_label = ( empty( get_option( 'wc_device_type_label' ) ) ) ? esc_html__( 'Device Type', 'computer-repair-shop' ) : get_option( 'wc_device_type_label' );

		$wc_booking_default_type  = ( empty( get_option( 'wc_booking_default_type' ) ) ) ? '' : get_option( 'wc_booking_default_type' );
		$wc_booking_default_brand  = ( empty( get_option( 'wc_booking_default_brand' ) ) ) ? '' : get_option( 'wc_booking_default_brand' );

		$setting_body = '<div class="tabs-panel team-wrap' . esc_attr( $active ) . '" 
        id="' . esc_attr( $this->TABID ) . '" 
        role="tabpanel" 
        aria-hidden="true" 
        aria-labelledby="' . esc_attr( $this->TABID ) . '-label">';

		$setting_body .= '<div class="wc-rb-manage-devices">';
		$setting_body .= '<h2>' . esc_html__( 'Booking Settings', 'computer-repair-shop' ) . '</h2>';
		$setting_body .= '<div class="booking_success_msg"></div>';
		
		$setting_body .= '<form data-async data-abide class="needs-validation" novalidate method="post" data-success-class=".booking_success_msg">';

		$setting_body .= '<table class="form-table border"><tbody>';

		$setting_body .= '<tr><th scope="row"><label for="wc_booking_default_type">' . esc_html__( 'Select default ', 'computer-repair-shop' ) . ' ' . $wc_device_type_label . '</label></th><td>';
		$setting_body .= '<label>' . esc_html__( 'Keep selected on booking page', 'computer-repair-shop' ) . '</label>';
		$setting_body .= '<select name="wc_booking_default_type" id="wc_booking_default_type" class="regular-text">';
		$setting_body .= $WCRB_MANAGE_DEVICES->generate_device_type_options( $wc_booking_default_type, '' );
		$setting_body .= '</select>';
		$setting_body .= '</td></tr>';

		$setting_body .= '<tr><th scope="row"><label for="wc_booking_default_brand">' . esc_html__( 'Select default ', 'computer-repair-shop' ) . ' ' . $wc_device_brand_label . '</label></th><td>';
		$setting_body .= '<label>' . esc_html__( 'Keep selected on booking page', 'computer-repair-shop' ) . '</label>';
		$setting_body .= '<select name="wc_booking_default_brand" id="wc_booking_default_brand" class="regular-text">';
		$setting_body .= $WCRB_MANAGE_DEVICES->generate_manufacture_options( $wc_booking_default_brand, '' );
		$setting_body .= '</select>';
		$setting_body .= '</td></tr>';

		$setting_body .= '</tbody></table>';

		$setting_body .= '<input type="hidden" name="form_type" value="wc_rb_update_sett_bookings" />';
		$setting_body .= wp_nonce_field( 'wcrb_nonce_setting_booking', 'wcrb_nonce_setting_booking_field', true, false );

		$setting_body .= '<button type="submit" class="button button-primary" data-type="rbssubmitdevices">' . esc_html__( 'Update Options', 'computer-repair-shop' ) . '</button></form>';

		$setting_body .= '</div><!-- wc rb Devices /-->';
		$setting_body .= '</div><!-- Tabs Panel /-->';

		$allowedHTML = ( function_exists( 'wc_return_allowed_tags' ) ) ? wc_return_allowed_tags() : '';
		echo wp_kses( $setting_body, $allowedHTML );
	}

	function wc_rb_update_booking_settings() {
		$message = '';
		$success = 'NO';

		if ( ! isset( $_POST['wcrb_nonce_setting_booking_field'] ) || ! wp_verify_nonce( $_POST['wcrb_nonce_setting_booking_field'], 'wcrb_nonce_setting_booking' ) ) {
			$message = esc_html__( 'Couldn\'t verify nonce please reload page.', 'computer-repair-shop' );
		} else {
			// process form data
			$wc_booking_default_brand = ( ! isset( $_POST['wc_booking_default_brand'] ) ) ? '' : sanitize_text_field( $_POST['wc_booking_default_brand'] );
			$wc_booking_default_type  = ( ! isset( $_POST['wc_booking_default_type'] ) ) ? '' : sanitize_text_field( $_POST['wc_booking_default_type'] );

			update_option( 'wc_booking_default_type', $wc_booking_default_type );
			update_option( 'wc_booking_default_brand', $wc_booking_default_brand );

			$message = esc_html__( 'Settings updated!', 'computer-repair-shop' );
		}

		$values['message'] = $message;
		$values['success'] = $success;

		wp_send_json( $values );
		wp_die();
	}
}