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

class WCRB_MANAGE_DEVICES {

	function __construct() {
        add_action( 'wc_rb_settings_tab_menu_item', array( $this, 'add_devices_tab_in_settings_menu' ), 10, 2 );
        add_action( 'wc_rb_settings_tab_body', array( $this, 'add_devices_tab_in_settings_body' ), 10, 2 );
		add_action( 'wp_ajax_wc_rb_update_device_settings', array( $this, 'wc_rb_update_device_settings' ) );
		add_action( 'wp_ajax_wc_add_device_for_manufacture', array( $this, 'wc_add_device_for_manufacture' ) );

		add_action( 'wp_ajax_wc_add_device_row', array( $this, 'wc_add_device_row' ) );
		add_action( 'wp_ajax_add_device_based_parts_dropdown', array( $this, 'add_device_based_parts_dropdown' ) );

		add_action('wp_ajax_wc_update_device_options', array($this, 'ajax_update_device_options'));
    }

	function add_devices_tab_in_settings_menu() {
        $active = '';

        $menu_output = '<li class="tabs-title' . esc_attr($active) . '" role="presentation">';
        $menu_output .= '<a href="#wc_rb_manage_devices" role="tab" aria-controls="wc_rb_manage_devices" aria-selected="true" id="wc_rb_manage_devices-label">';
        $menu_output .= '<h2>' . esc_html__( 'Devices & Brands', 'computer-repair-shop' ) . '</h2>';
        $menu_output .=	'</a>';
        $menu_output .= '</li>';

        echo wp_kses_post( $menu_output );
    }
	
	function add_devices_tab_in_settings_body( $return = false ) {
        global $wpdb;

		$return = ( isset( $_GET['page'] ) && $_GET['page'] == 'wcrb_manage_devices_services' ) ? false : true;

        $active = '';

		$wc_note_label 				  = ( empty( get_option( 'wc_note_label' ) ) ) ? esc_html__( 'Note', 'computer-repair-shop' ) : get_option( 'wc_note_label' );
		$wc_pin_code_label			  = ( empty( get_option( 'wc_pin_code_label' ) ) ) ? esc_html__( 'Pin Code/Password', 'computer-repair-shop' ) : get_option( 'wc_pin_code_label' );
		$wc_device_label 			  = ( empty( get_option( 'wc_device_label' ) ) ) ? esc_html__( 'Device', 'computer-repair-shop' ) : get_option( 'wc_device_label' );
		$wc_device_brand_label        = ( empty( get_option( 'wc_device_brand_label' ) ) ) ? esc_html__( 'Device Brand', 'computer-repair-shop' ) : get_option( 'wc_device_brand_label' );
		$wc_device_label_plural       = ( empty( get_option( 'wc_device_label_plural' ) ) ) ? esc_html__( 'Devices', 'computer-repair-shop' ) : get_option( 'wc_device_label_plural' );

		$wc_device_type_label        = ( empty( get_option( 'wc_device_type_label' ) ) ) ? esc_html__( 'Device Type', 'computer-repair-shop' ) : get_option( 'wc_device_type_label' );
		$wc_device_type_label_plural = ( empty( get_option( 'wc_device_type_label_plural' ) ) ) ? esc_html__( 'Device Type', 'computer-repair-shop' ) : get_option( 'wc_device_type_label_plural' );

		$wc_device_brand_label_plural = ( empty( get_option( 'wc_device_brand_label_plural' ) ) ) ? esc_html__( 'Device Brands', 'computer-repair-shop' ) : get_option( 'wc_device_brand_label_plural' );
		$wc_device_id_imei_label      = ( empty( get_option( 'wc_device_id_imei_label' ) ) ) ? esc_html__( 'ID/IMEI', 'computer-repair-shop' ) : get_option( 'wc_device_id_imei_label' );
		$wc_pin_code_field			  = get_option( 'wc_pin_code_field' );
		$wcpincodefield 			  = ( $wc_pin_code_field == 'on' ) ? 'checked="checked"' : '';

		$wc_pin_code_show_inv		  = get_option( 'wc_pin_code_show_inv' );
		$wcpincodeshowinvoice 		  = ( $wc_pin_code_show_inv == 'on' ) ? 'checked="checked"' : '';

		$wcrbdisablesingledevice 	  = get_option( 'wcrb_disable_single_device' );
		$wcrb_disable_single_device   = ( $wcrbdisablesingledevice == 'on' ) ? 'checked="checked"' : '';

		//If offer Pick and Delivery.
		$wc_offer_pick_deli = get_option( 'wc_offer_pick_deli' );
		$instruct 			= ( $wc_offer_pick_deli == 'on' ) ? 'checked="checked"' : '';
		
		$offer_laptop_one	= get_option( 'wc_one_day' );
		$offer_laptop_week 	= get_option( 'wc_one_week' );

		$wc_offer_laptop = get_option( 'wc_offer_laptop' );
		$offer_laptop    = ( $wc_offer_laptop == 'on' ) ? 'checked="checked"' : '';

		$pick_deliver_charg = get_option('wc_pick_delivery_charges');

		$active .= ( $return == true ) ? ' tabs-panel' : ' revealbox';

		$setting_body = '<div class="team-wrap' . esc_attr( $active ) . '" 
        id="wc_rb_manage_devices" 
        role="tabpanel" 
        aria-hidden="true" 
        aria-labelledby="wc_rb_manage_devices-label">';

		$setting_body .= '<div class="wc-rb-manage-devices">';
		$setting_body .= '<h2>' . esc_html__( 'Configure Device Labels', 'computer-repair-shop' ) . '</h2>';
		$setting_body .= '<p>'. __( 'You can configure the device labels here. For example, you can change the default label "Device" to "Bike", "Drone", "Car", "Guitar", "Shoe" or any other label that suits your business.', 'computer-repair-shop' ) .'</p>';
		$setting_body .= '<div class="devices_success_msg"></div>';

		$WCRB_SUPPORT_DOCS = WCRB_SUPPORT_DOCS::getInstance();
		$setting_body .= $WCRB_SUPPORT_DOCS->return_devices_module_video();
		
		$setting_body .= '<form data-async data-abide class="needs-validation" novalidate method="post" data-success-class=".devices_success_msg">';

		$setting_body .= '<table class="form-table border"><tbody>';

		$setting_body .= '<tr><th scope="row"><label for="wc_pin_code_field">' . esc_html__( 'Enable Pin Code Field in jobs, estimates, bookings', 'computer-repair-shop' ) . '</label></th>';
		$setting_body .= '<td><input type="checkbox"  ' . esc_html( $wcpincodefield ) . ' name="wc_pin_code_field" id="wc_pin_code_field" /></td></tr>';

		$setting_body .= '<tr><th scope="row"><label for="wc_pin_code_show_inv">' . esc_html__( 'Show Pin Code in Invoices/Emails/Status Check', 'computer-repair-shop' ) . '</label></th>';
		$setting_body .= '<td><input type="checkbox"  ' . esc_html( $wcpincodeshowinvoice ) . ' name="wc_pin_code_show_inv" id="wc_pin_code_show_inv" /></td></tr>';

		if ( rb_is_woocommerce_activated() == TRUE ) {
			$wcrbreplacedevices_f	= get_option( 'wc_enable_devices_as_woo_products' );
			$wcrbreplacedevices     = ( $wcrbreplacedevices_f == 'on' ) ? 'checked="checked"' : '';
		
			$setting_body .= '<tr>
								<th scope="row">
								<label for="wc_enable_devices_as_woo_products">' . esc_html__( 'Replace devices & brands with WooCommerce products', 'computer-repair-shop' ) . '</label></th>';
			$setting_body .= '<td><input type="checkbox"  ' . esc_html( $wcrbreplacedevices ) . ' name="wc_enable_devices_as_woo_products" id="wc_enable_devices_as_woo_products" /></td></tr>';
		}

		$setting_body .= '<tr>';
		$setting_body .= '<th scope="row"><label for="wc_note_label">' . esc_html__( 'Other Labels', 'computer-repair-shop' ) . '</label></th>';

		$setting_body .= '<td><table class="form-table no-padding-table"><tr>';
		$setting_body .= '<td><label>' . esc_html__( 'Note label like Device Note', 'computer-repair-shop' );
		$setting_body .= '<input name="wc_note_label" id="wc_note_label" class="regular-text" value="' . esc_html( $wc_note_label ) . '" type="text" 
		placeholder="' . esc_html__( 'Note', 'computer-repair-shop' ) . '" /></label></td>';

		$setting_body .= '<td><label>' . esc_html__( 'Pin Code/Password Label', 'computer-repair-shop' ) . '<input name="wc_pin_code_label" id="wc_pin_code_label" class="regular-text" 
						value="' . esc_html( $wc_pin_code_label ) . '" type="text" placeholder="' . esc_html__( 'Pin Code/Password', 'computer-repair-shop' ) . '" /></label></td>';
		$setting_body .= '</tr></table></td></tr>';
		
		$setting_body .= '<tr>';
		$setting_body .= '<th scope="row"><label for="wc_device_label">' . esc_html__( 'Device Label', 'computer-repair-shop' ) . '</label></th>';

		$setting_body .= '<td><table class="form-table no-padding-table"><tr>';
		$setting_body .= '<td><label>' . esc_html__( 'Singular device label', 'computer-repair-shop' );
		$setting_body .= '<input name="wc_device_label" id="wc_device_label" class="regular-text" value="' . esc_html( $wc_device_label ) . '" type="text" 
		placeholder="' . esc_html__( 'Device', 'computer-repair-shop' ) . '" /></label></td>';

		$setting_body .= '<td><label>' . esc_html__( 'Plural device label', 'computer-repair-shop' ) . '<input name="wc_device_label_plural" id="wc_device_label_plural" class="regular-text" 
						value="' . esc_html( $wc_device_label_plural ) . '" type="text" placeholder="' . esc_html__( 'Devices', 'computer-repair-shop' ) . '" /></label></td>';
		$setting_body .= '</tr></table></td></tr>';

		$setting_body .= '<tr><th scope="row"><label for="wc_device_brand_label">' . esc_html__( 'Device Brand Label', 'computer-repair-shop' ) . '</label></th>';
		$setting_body .= '<td><table class="form-table no-padding-table"><tr><td><label>' . esc_html__( 'Singular device brand label', 'computer-repair-shop' );
		$setting_body .= '<input name="wc_device_brand_label" id="wc_device_brand_label" class="regular-text" value="' . esc_html( $wc_device_brand_label ) . '" type="text" 
						placeholder="' . esc_html__( 'Device Brand', 'computer-repair-shop' ) . '" /></label></td>';
					
		$setting_body .= '<td><label>' . esc_html__( 'Plural device brand label', 'computer-repair-shop' );
		$setting_body .= '<input name="wc_device_brand_label_plural" id="wc_device_brand_label_plural" class="regular-text" value="' . esc_html( $wc_device_brand_label_plural ) . '" 
						type="text" placeholder="' . esc_html__( 'Device Brands', 'computer-repair-shop' ) . '" /></label></td>';
		$setting_body .= '</tr></table></td></tr>';

		$setting_body .= '<tr><th scope="row"><label for="wc_device_type_label">' . esc_html__( 'Device Type Label', 'computer-repair-shop' ) . '</label></th>';
		$setting_body .= '<td><table class="form-table no-padding-table"><tr><td><label>' . esc_html__( 'Singular device type label', 'computer-repair-shop' );
		$setting_body .= '<input name="wc_device_type_label" id="wc_device_type_label" class="regular-text" value="' . esc_html( $wc_device_type_label ) . '" type="text" 
						placeholder="' . esc_html__( 'Device Type', 'computer-repair-shop' ) . '" /></label></td>';
					
		$setting_body .= '<td><label>' . esc_html__( 'Plural device type label', 'computer-repair-shop' );
		$setting_body .= '<input name="wc_device_type_label_plural" id="wc_device_type_label_plural" class="regular-text" value="' . esc_html( $wc_device_type_label_plural ) . '" 
						type="text" placeholder="' . esc_html__( 'Device Types', 'computer-repair-shop' ) . '" /></label></td>';
		$setting_body .= '</tr></table></td></tr>';

		$setting_body .= '<tr><th scope="row"><label for="wc_device_id_imei_label">' . esc_html__( 'ID/IMEI Label', 'computer-repair-shop' ) . '</label></th>';
		$setting_body .= '<td><input name="wc_device_id_imei_label" id="wc_device_id_imei_label" class="regular-text" value="' . esc_html( $wc_device_id_imei_label ) . '" type="text" 
			placeholder="' . esc_html__( 'ID/IMEI', 'computer-repair-shop' ) . '" /></td></tr>';

		$setting_body .= '<tr><th scope="row"><label for="wcrb_disable_single_device">' . esc_html__( 'Disable Single Device Page', 'computer-repair-shop' ) . '</label></th>';
		$setting_body .= '<td><input type="checkbox"  ' . esc_html( $wcrb_disable_single_device ) . ' name="wcrb_disable_single_device" id="wcrb_disable_single_device" /></td></tr></tbody></table>';	

		//Start of Additional Fields Devices
		$setting_body .= '<div class="wc-rb-payment-methods">
							<h2>'. esc_html__( 'Additional device fields', 'computer-repair-shop' ) .'</h2>';
		$setting_body .= '<div class="wcrb_additional_device_fields_wrap clearfix">';

		$extra_device_fields = get_option( '_extra_device_fields' );

		if ( is_array( $extra_device_fields ) && ! empty( $extra_device_fields ) ) {
			if ( ! wc_rs_license_state() ) :
				$setting_body .= wcrb_pro_required_notice();
			endif;

			$setting_body .= '<table class="form-table border"><tbody>';
			$counter = 0;
			foreach( $extra_device_fields as $extra_device_field ) {
				$class = ( $counter == 0 ) ? 'wcrb_original wcrb_repater_field' : 'wcrb_repater_field';
				$delop = ( $counter == 0 ) ? '' : '<a class="delme delmedeviceextrafield" href="#" title="Remove row"><span class="dashicons dashicons-trash"></span></a>';

				$rb_device_field_label 					= ( isset( $extra_device_field['rb_device_field_label'] ) && ! empty( $extra_device_field['rb_device_field_label'] ) ) ? $extra_device_field['rb_device_field_label'] : '';
				$rb_device_field_type 					= ( isset( $extra_device_field['rb_device_field_type'] ) && ! empty( $extra_device_field['rb_device_field_type'] ) ) ? $extra_device_field['rb_device_field_type'] : '';
				$rb_device_field_display_booking_form 	= ( isset( $extra_device_field['rb_device_field_display_booking_form'] ) && ! empty( $extra_device_field['rb_device_field_display_booking_form'] ) ) ? $extra_device_field['rb_device_field_display_booking_form'] : '';
				$rb_device_field_display_in_invoice 	= ( isset( $extra_device_field['rb_device_field_display_in_invoice'] ) && ! empty( $extra_device_field['rb_device_field_display_in_invoice'] ) ) ? $extra_device_field['rb_device_field_display_in_invoice'] : '';
				$rb_device_field_display_for_customer 	= ( isset( $extra_device_field['rb_device_field_display_for_customer'] ) && ! empty( $extra_device_field['rb_device_field_display_for_customer'] ) ) ? $extra_device_field['rb_device_field_display_for_customer'] : '';
				$rb_device_field_id 					= ( isset( $extra_device_field['rb_device_field_id'] ) && ! empty( $extra_device_field['rb_device_field_id'] ) ) ? $extra_device_field['rb_device_field_id'] : '';

				$setting_body .= '<tr class="'. esc_attr( $class ) .'">
								<td class="wc_device_name">'. $delop .'
								<label>'. esc_html__( 'Field label', 'computer-repair-shop' ) .'<input class="regular-text" name="rb_device_field_label[]" value="'. esc_html( $rb_device_field_label ) .'" type="text"></label></td>
								<td><label>'. esc_html__( 'Type', 'computer-repair-shop' ) .'<select name="rb_device_field_type[]"><option value="text">' . esc_html__( 'Text', 'computer-repair-shop' ) . '</option></select></label></td>';

				$booking_form_yes = ( $rb_device_field_display_booking_form == 'yes' ) ? ' selected' : '';
				$booking_form_no =  ( $rb_device_field_display_booking_form == 'no' ) ? ' selected' : '';
				$setting_body .= '<td><label>'. esc_html__( 'In booking form?', 'computer-repair-shop' ) .'<select name="rb_device_field_display_booking_form[]">
				<option '. esc_attr( $booking_form_yes ) .' value="yes">' . esc_html__( 'Display', 'computer-repair-shop' ) . '</option>
				<option '. esc_attr( $booking_form_no ) .' value="no">' . esc_html__( 'Hide', 'computer-repair-shop' ) . '</option></select></label></td>';

				$ininvoice_yes =  ( $rb_device_field_display_in_invoice == 'yes' ) ? ' selected' : '';
				$ininvoice_no =  ( $rb_device_field_display_in_invoice == 'no' ) ? ' selected' : '';
				$setting_body .= '<td><label>'. esc_html__( 'In invoice?', 'computer-repair-shop' ) .'<select name="rb_device_field_display_in_invoice[]">
				<option '. esc_attr( $ininvoice_yes ) .' value="yes">' . esc_html__( 'Display', 'computer-repair-shop' ) . '</option>
				<option '. esc_attr( $ininvoice_no ) .' value="no">' . esc_html__( 'Hide', 'computer-repair-shop' ) . '</option></select></label></td>';

				$customerout_yes =  ( $rb_device_field_display_for_customer == 'yes' ) ? ' selected' : '';
				$customerout_no =  ( $rb_device_field_display_for_customer == 'no' ) ? ' selected' : '';
				$setting_body .= '<td><label>'. esc_html__( 'In customer output?', 'computer-repair-shop' ) .'<select name="rb_device_field_display_for_customer[]">
				<option '. esc_attr( $customerout_yes ) .' value="yes">' . esc_html__( 'Display in Status check, my account, emails', 'computer-repair-shop' ) . '</option>
				<option '. esc_attr( $customerout_no ) .' value="no">' . esc_html__( 'Hide', 'computer-repair-shop' ) . '</option></select></label>';

				$setting_body .= '<input type="hidden" name="rb_device_field_id[]" value="'. esc_html( $rb_device_field_id ) .'" />
								</td>
							</tr>';
				$counter++;
			}
			$setting_body .= '</tbody></table>';
		} else {
			$setting_body .= '<table class="form-table border"><tbody>';
			$setting_body .= '<tr class="wcrb_original wcrb_repater_field">
								<td class="wc_device_name">
								<label>'. esc_html__( 'Field label', 'computer-repair-shop' ) .'<input class="regular-text" name="rb_device_field_label[]" type="text"></label></td>
								<td><label>'. esc_html__( 'Type', 'computer-repair-shop' ) .'<select name="rb_device_field_type[]"><option value="text">' . esc_html__( 'Text', 'computer-repair-shop' ) . '</option></select></label></td>
								<td><label>'. esc_html__( 'In booking form?', 'computer-repair-shop' ) .'<select name="rb_device_field_display_booking_form[]"><option value="yes">' . esc_html__( 'Display', 'computer-repair-shop' ) . '</option><option value="no">' . esc_html__( 'Hide', 'computer-repair-shop' ) . '</option></select></label></td>
								<td><label>'. esc_html__( 'In invoice?', 'computer-repair-shop' ) .'<select name="rb_device_field_display_in_invoice[]"><option value="yes">' . esc_html__( 'Display', 'computer-repair-shop' ) . '</option><option value="no">' . esc_html__( 'Hide', 'computer-repair-shop' ) . '</option></select></label></td>
								<td><label>'. esc_html__( 'In customer output?', 'computer-repair-shop' ) .'<select name="rb_device_field_display_for_customer[]"><option value="yes">' . esc_html__( 'Display in Status check, my account, emails', 'computer-repair-shop' ) . '</option><option value="no">' . esc_html__( 'Hide', 'computer-repair-shop' ) . '</option></select></label>
								<input type="hidden" name="rb_device_field_id[]" value="" />
								</td>
							</tr>';
			$setting_body .= '</tbody></table>';				
		}
		$setting_body .= '<a href="#" class="button-primary alignright adddeviceextrafield">'. esc_html__( 'Add device field', 'computer-repair-shop' ) .'</a>';
		$setting_body .= '</div></div>';
		
		//End of Additional Fields Devices
		
		// ============================================
		// EVALUATION ITEMS (Pre/Post Repair)
		// ============================================
		$setting_body .= '<div class="wc-rb-payment-methods">';
		$setting_body .= '<h2>' . esc_html__( 'Evaluation Items', 'computer-repair-shop' ) . '</h2>';
		$setting_body .= '<div class="wcrb_evaluation_items_wrap clearfix">';
		if ( ! wc_rs_license_state() ) :
			$setting_body .= wcrb_pro_required_notice();
		endif;
		$setting_body .= '<p>' . esc_html__( 'Enter each evaluation item on a new line. These will appear in Pre‑Repair and Post‑Repair forms.', 'computer-repair-shop' ) . '</p>';

		$evaluation_items = $this->get_evaluation_items(); // returns array( label => label ) or array( key => label )?
		// We'll store as simple array of labels, but for display we need lines.
		$stored_items = get_option( '_wcrb_evaluation_items_labels', array() );
		if ( empty( $stored_items ) ) {
			// Translatable fallback
			$stored_items = array(
				__( 'Power', 'computer-repair-shop' ),
				__( 'Display / Indicators', 'computer-repair-shop' ),
				__( 'Controls & Inputs', 'computer-repair-shop' ),
				__( 'Connectivity', 'computer-repair-shop' ),
				__( 'Audio', 'computer-repair-shop' ),
				__( 'Battery', 'computer-repair-shop' ),
				__( 'Physical Condition', 'computer-repair-shop' ),
				__( 'Diagnostics & Testing', 'computer-repair-shop' ),
			);
		}
		$textarea_value = implode( "\n", $stored_items );

		$_savearea = ( ! wc_rs_license_state() ) ? '__wcrb_evaluation_items_textarea' : 'wcrb_evaluation_items_textarea';

		$setting_body .= '<textarea name="'. esc_attr( $_savearea ) .'" rows="12" class="large-text" style="width:100%;">' . esc_textarea( $textarea_value ) . '</textarea>';
		$setting_body .= '</div></div>';

		// Evaluation Status Options (customizable)
		$setting_body .= '<div class="wc-rb-payment-methods">';
		$setting_body .= '<h2>' . esc_html__( 'Evaluation Status Options', 'computer-repair-shop' ) . '</h2>';
		$setting_body .= '<div class="wcrb_evaluation_status_wrap clearfix">';

		// Get current statuses without the empty option
		$status_options = $this->get_stored_status_options();
		$status_lines = array();
		foreach ( $status_options as $label ) {
			$status_lines[] = $label;
		}
		$status_textarea_value = implode( "\n", $status_lines );

		$setting_body .= '<p>' . esc_html__( 'Define the possible statuses for evaluation items. Enter one label per line.', 'computer-repair-shop' ) . '</p>';
		$setting_body .= '<textarea name="wcrb_evaluation_status_labels" rows="6" class="large-text" style="width:100%;">' . esc_textarea( $status_textarea_value ) . '</textarea>';
		$setting_body .= '</div></div>';

		$setting_body .= '<table class="form-table border"><tbody><tr style="display:none;"><th scope="row"><label for="offer_pic_de"></label></th>';
		$setting_body .= '<td><input type="checkbox"  ' . esc_html( $instruct ) . ' name="offer_pic_de" id="offer_pic_de" /></td></tr>';

		$setting_body .= '<tr  style="display:none;"><th scope="row"><label for="pick_deliver"></label></th>';
		$setting_body .= '<td><input name="pick_deliver" id="pick_deliver" class="regular-text wc_validate_number" value="' . esc_html( $pick_deliver_charg ) . '" type="text" 
					placeholder="' . esc_html__( 'Enter the Pick up and delivery charges here', 'computer-repair-shop' ) . '"/></td></tr>';

		$setting_body .= '<tr style="display:none;"><th scope="row"><label for="offer_laptop"></label></th>';
		$setting_body .= '<td><input type="checkbox"  ' . esc_html( $offer_laptop ) . ' name="offer_laptop" id="offer_laptop" /></td></tr>';

		$setting_body .= '<tr style="display:none;"><th scope="row"><label for="offer_laptop_one"></label></th>';
		$setting_body .= '<td><table class="form-table no-padding-table"><tr><td><label>';
		$setting_body .= '<input name="offer_laptop_one" id="offer_laptop_one" class="regular-text wc_validate_number" value="' . esc_html( $offer_laptop_one ) . '" type="text" 
							placeholder=""/></label></td>';
		$setting_body .= '<td><label>';
		$setting_body .= '<input name="offer_laptop_week" id="offer_laptop_week" class="regular-text wc_validate_number" value="' . esc_html( $offer_laptop_week ) . '" type="text" 
							placeholder=""/></label></td></tr></table></td></tr>';

		$setting_body .= '</tbody></table>';

		$setting_body .= '<input type="hidden" name="form_type" value="wc_rb_update_sett_devices_brands" />';
		$setting_body .= wp_nonce_field( 'wcrb_nonce_setting_payment', 'wcrb_nonce_setting_payment_field', true, false );

		$setting_body .= '<button type="submit" class="button button-primary" data-type="rbssubmitdevices">' . esc_html__( 'Update Options', 'computer-repair-shop' ) . '</button></form>';

		$setting_body .= '</div><!-- wc rb Devices /-->';

		$setting_body .= '</div><!-- Tabs Panel /-->';

		/*
		 * The panel includes the tutorial button, which carries its own inline
		 * stylesheet, so the second wp_kses() pass must allow <style> or it strips
		 * the button's styling. The rest of the panel is markup this plugin builds.
		 */
		$allowedHTML = ( function_exists( 'wc_return_allowed_tags_with_styles' ) ) ? wc_return_allowed_tags_with_styles() : ( function_exists( 'wc_return_allowed_tags' ) ? wc_return_allowed_tags() : '' );
		
		if ( $return == false ) {
			return wp_kses( $setting_body, $allowedHTML );
		} else {
			echo wp_kses( $setting_body, $allowedHTML );
		}
	}

	/**
	 * Get stored evaluation status labels (without the empty placeholder).
	 *
	 * @return array Indexed array of labels.
	 */
	function get_stored_status_options() {
		$defaults = array(
			__( 'Working', 'computer-repair-shop' ),
			__( 'Not Working', 'computer-repair-shop' ),
			__( 'Not Tested', 'computer-repair-shop' ),
			__( "Doesn't exist", 'computer-repair-shop' ),
		);
		$saved = get_option( '_wcrb_evaluation_status_labels', array() );
		if ( empty( $saved ) || ! is_array( $saved ) ) {
			return $defaults;
		}
		return $saved;
	}

	function get_evaluation_items() {
		$labels = get_option( '_wcrb_evaluation_items_labels', array() );
		if ( empty( $labels ) ) {
			$labels = array(
				__( 'Power', 'computer-repair-shop' ),
				__( 'Display / Indicators', 'computer-repair-shop' ),
				__( 'Controls & Inputs', 'computer-repair-shop' ),
				__( 'Connectivity', 'computer-repair-shop' ),
				__( 'Audio', 'computer-repair-shop' ),
				__( 'Battery', 'computer-repair-shop' ),
				__( 'Physical Condition', 'computer-repair-shop' ),
				__( 'Diagnostics & Testing', 'computer-repair-shop' ),
			);
		}
		$items = array();
		foreach ( $labels as $label ) {
			$key = sanitize_title( $label );
			$items[ $key ] = $label;
		}
		return $items;
	}

	function wc_rb_update_device_settings() {
		$message = '';
		$success = 'NO';

		if ( ! isset( $_POST['wcrb_nonce_setting_payment_field'] ) || ! wp_verify_nonce( $_POST['wcrb_nonce_setting_payment_field'], 'wcrb_nonce_setting_payment' ) ) {
			$message = esc_html__( "Something is wrong with your submission!", "computer-repair-shop" );
		} else {
			// process form data
			if ( rb_is_woocommerce_activated() ) {
				$wc_enable_devices_as_woo_products = ( ! isset( $_POST['wc_enable_devices_as_woo_products'] ) ) ? '' : sanitize_text_field( $_POST['wc_enable_devices_as_woo_products'] );
				update_option( 'wc_enable_devices_as_woo_products', $wc_enable_devices_as_woo_products );
			}

			$wc_note_label 				  = ( ! isset( $_POST['wc_note_label'] ) ) ? '' : sanitize_text_field( $_POST['wc_note_label'] );
			$wc_pin_code_label			  = ( ! isset( $_POST['wc_pin_code_label'] ) ) ? '' : sanitize_text_field( $_POST['wc_pin_code_label'] );
			$wc_device_label			  = ( ! isset( $_POST['wc_device_label'] ) ) ? '' : sanitize_text_field( $_POST['wc_device_label'] );
			$wc_device_brand_label		  = ( ! isset( $_POST['wc_device_brand_label'] ) ) ? '' : sanitize_text_field( $_POST['wc_device_brand_label'] );
			$wc_device_id_imei_label	  = ( ! isset( $_POST['wc_device_id_imei_label'] ) ) ? '' : sanitize_text_field( $_POST['wc_device_id_imei_label'] );
			$wc_device_label_plural		  = ( ! isset( $_POST['wc_device_label_plural'] ) ) ? '' : sanitize_text_field( $_POST['wc_device_label_plural'] );
			$wc_device_brand_label_plural = ( ! isset( $_POST['wc_device_brand_label_plural'] ) ) ? '' : sanitize_text_field( $_POST['wc_device_brand_label_plural'] );

			$wc_device_type_label		  = ( ! isset( $_POST['wc_device_type_label'] ) ) ? '' : sanitize_text_field( $_POST['wc_device_type_label'] );
			$wc_device_type_label_plural = ( ! isset( $_POST['wc_device_type_label_plural'] ) ) ? '' : sanitize_text_field( $_POST['wc_device_type_label_plural'] );

			$wc_pin_code_field 			  = ( ! isset( $_POST['wc_pin_code_field'] ) ) ? '' : sanitize_text_field( $_POST['wc_pin_code_field'] );
			$wc_pin_code_show_inv 		  = ( ! isset( $_POST['wc_pin_code_show_inv'] ) ) ? '' : sanitize_text_field( $_POST['wc_pin_code_show_inv'] );
			$wcrb_disable_single_device 	  = ( ! isset( $_POST['wcrb_disable_single_device'] ) ) ? '' : sanitize_text_field( $_POST['wcrb_disable_single_device'] );
			
			$pick_deliver				  = (!isset($_POST['pick_deliver'])) ? "" : 			sanitize_text_field($_POST['pick_deliver']);
			$offer_laptop				  = (!isset($_POST['offer_laptop'])) ? "" : 			sanitize_text_field($_POST['offer_laptop']);
			$offer_laptop_one			  = (!isset($_POST['offer_laptop_one'])) ? "" : 		sanitize_text_field($_POST['offer_laptop_one']);
			$offer_laptop_week			  = (!isset($_POST['offer_laptop_week'])) ? "" : 		sanitize_text_field($_POST['offer_laptop_week']);
			$offer_pic_de 				  = (!isset($_POST['offer_pic_de'])) ? "" : sanitize_text_field($_POST['offer_pic_de']);
			
			// Process custom evaluation status labels
			if ( isset( $_POST['wcrb_evaluation_status_labels'] ) ) {
				$raw = sanitize_textarea_field( $_POST['wcrb_evaluation_status_labels'] );
				$lines = explode( "\n", $raw );
				$labels = array();
				foreach ( $lines as $line ) {
					$line = trim( $line );
					if ( ! empty( $line ) ) {
						$labels[] = $line;
					}
				}
				update_option( '_wcrb_evaluation_status_labels', $labels );
			}

			//Process Extra Device fields. 
			$device_extra_options = array();
			if ( isset( $_POST["rb_device_field_label"] ) && is_array( $_POST["rb_device_field_label"] ) ) {
				for ( $i = 0; $i < count( $_POST["rb_device_field_label"] ); $i++ ) {
					$rb_device_field_id 					= ( isset( $_POST["rb_device_field_id"][$i] ) && ! empty( $_POST["rb_device_field_id"][$i] ) ) ? sanitize_text_field( $_POST["rb_device_field_id"][$i] ) : wcrb_get_random_unique_username( 'device_field_' );
					$rb_device_field_label 					= ( isset( $_POST["rb_device_field_label"][$i] ) && ! empty( $_POST["rb_device_field_label"][$i] ) ) ? sanitize_text_field( $_POST["rb_device_field_label"][$i] ) : '';
					$rb_device_field_type 					= ( isset( $_POST["rb_device_field_type"][$i] ) && ! empty( $_POST["rb_device_field_type"][$i] ) ) ? sanitize_text_field( $_POST["rb_device_field_type"][$i] ) : '';
					$rb_device_field_display_booking_form 	= ( isset( $_POST["rb_device_field_display_booking_form"][$i] ) && ! empty( $_POST["rb_device_field_display_booking_form"][$i] ) ) ? sanitize_text_field( $_POST["rb_device_field_display_booking_form"][$i] ) : '';
					$rb_device_field_display_in_invoice 	= ( isset( $_POST["rb_device_field_display_in_invoice"][$i] ) && ! empty( $_POST["rb_device_field_display_in_invoice"][$i] ) ) ? sanitize_text_field( $_POST["rb_device_field_display_in_invoice"][$i] ) : '';
					$rb_device_field_display_for_customer 	= ( isset( $_POST["rb_device_field_display_for_customer"][$i] ) && ! empty( $_POST["rb_device_field_display_for_customer"][$i] ) ) ? sanitize_text_field( $_POST["rb_device_field_display_for_customer"][$i] ) : '';
	
					if ( ! empty( $rb_device_field_label ) ) : 
						$device_extra_options[] = array(
							'rb_device_field_id'					=> esc_html( $rb_device_field_id ),
							'rb_device_field_label' 				=> esc_html( $rb_device_field_label ),
							'rb_device_field_type' 					=> esc_html( $rb_device_field_type ),
							'rb_device_field_display_booking_form'  => esc_html( $rb_device_field_display_booking_form ),
							'rb_device_field_display_in_invoice' 	=> esc_html( $rb_device_field_display_in_invoice ),
							'rb_device_field_display_for_customer' 	=> esc_html( $rb_device_field_display_for_customer )	
						);
					endif;
				}
			}
			update_option( '_extra_device_fields', $device_extra_options );

			// Process evaluation items from textarea
			if ( isset( $_POST['wcrb_evaluation_items_textarea'] ) ) {
				$raw = sanitize_textarea_field( $_POST['wcrb_evaluation_items_textarea'] );
				$lines = explode( "\n", $raw );
				$labels = array();
				foreach ( $lines as $line ) {
					$line = trim( $line );
					if ( ! empty( $line ) ) {
						$labels[] = $line;
					}
				}
				update_option( '_wcrb_evaluation_items_labels', $labels );
			} else {
				// Fallback to default if empty (should not happen)
				update_option( '_wcrb_evaluation_items_labels', array() );
			}
		
			update_option('wc_offer_pick_deli', $offer_pic_de);//Processing offer_pic_de checkbox.
			update_option('wc_one_day', $offer_laptop_one);//Processing offer_laptop for one day input box.
			update_option('wc_one_week', $offer_laptop_week);//Processing offer_laptop for one week input box.
			update_option('wc_offer_laptop', $offer_laptop);//Processing offer_laptop checkbox.
			update_option('wc_pick_delivery_charges', $pick_deliver); //Processing pickup and delivery charges.
			update_option( 'wc_device_label', $wc_device_label );
			update_option( 'wc_device_brand_label', $wc_device_brand_label );
			update_option( 'wc_device_label_plural', $wc_device_label_plural );
			update_option( 'wc_device_brand_label_plural', $wc_device_brand_label_plural );

			update_option( 'wc_device_type_label', $wc_device_type_label );
			update_option( 'wc_device_type_label_plural', $wc_device_type_label_plural );

			update_option( 'wc_note_label', $wc_note_label );
			update_option( 'wc_pin_code_label', $wc_pin_code_label );

			update_option( 'wc_device_id_imei_label', $wc_device_id_imei_label );
			update_option( 'wc_pin_code_field', $wc_pin_code_field );
			update_option( 'wc_pin_code_show_inv', $wc_pin_code_show_inv );
			update_option( 'wcrb_disable_single_device', $wcrb_disable_single_device );

			$message = esc_html__( 'Settings updated!', 'computer-repair-shop' );
		}

		$values['message'] = $message;
		$values['success'] = $success;

		wp_send_json( $values );
		wp_die();
	}

	function wc_add_device_for_manufacture() {
		$message = '';
		$device_id = '';
		$success = 'NO';

		if ( ! isset( $_POST['wcrb_nonce_adrepairbuddy_field'] ) || ! wp_verify_nonce( $_POST['wcrb_nonce_adrepairbuddy_field'], 'wcrb_nonce_adrepairbuddy' ) ) {
			$message = esc_html__( "Something is wrong with your submission!", "computer-repair-shop" );
		} else {

			$manufacture = ( isset( $_POST['manufacture'] ) ) ? sanitize_text_field( $_POST['manufacture'] ) : '';
			$devicetype  = ( isset( $_POST['devicetype'] ) ) ? sanitize_text_field( $_POST['devicetype'] ) : '';
			$device_name = ( isset( $_POST['device_name'] ) ) ? sanitize_text_field( $_POST['device_name'] ) : '';

			if ( empty ( $manufacture ) || empty( $device_name ) || $manufacture == 'All' ) {
				$message = esc_html__( 'Brand and device names cannot be empty.', 'computer-repair-shop' );
			} else {
				//Check device status
				$curr = post_exists( $device_name,'','','rep_devices' );

				if ( $curr == '0' ) {
					//Post didn't exist let's add 
					$post_data = array(
						'post_title'    => $device_name,
						'post_status'   => 'publish',
						'post_type' 	=> 'rep_devices',
					);
					$post_id = wp_insert_post( $post_data );

					if ( isset( $_POST['disable_in_booking_form'] ) && ! empty( $_POST['disable_in_booking_form'] ) ) {
						update_post_meta( $post_id, '_disable_in_booking_form', sanitize_text_field( $_POST['disable_in_booking_form'] ) );
					}

					$brand_term = function_exists( 'wcrb_resolve_taxonomy_term' ) ? wcrb_resolve_taxonomy_term( $manufacture, 'device_brand' ) : 0;
					if ( $brand_term ) {
						wp_set_post_terms( $post_id, array( $brand_term ), 'device_brand' );
					}

					if ( ! empty( $devicetype ) ) {
						$type_term = function_exists( 'wcrb_resolve_taxonomy_term' ) ? wcrb_resolve_taxonomy_term( $devicetype, 'device_type' ) : 0;
						if ( $type_term ) {
							wp_set_post_terms( $post_id, array( $type_term ), 'device_type' );
						}
					}

					$device_id = $post_id;
					$message = esc_html__( 'Device Added', 'computer-repair-shop' );
				} else {
					$device_id = $curr;
					$message = esc_html__( 'Device with same name already exists', 'computer-repair-shop' );
				}
			}
		}
		
		$values['message'] = $message;
		$values['device_id'] = $device_id;
		$values['success'] = $success;

		wp_send_json( $values );
		wp_die();
	}

	/**
	 * Device Manufacture Options
	 * Return options
	 * Outputs selected options
	 */
	function generate_manufacture_options( $selected_manufacture, $select_all ) {

		$selected_manufacture = ( ! empty( $selected_manufacture ) ) ? $selected_manufacture : '';

		$wcrb_type = 'rep_devices';
		$wcrb_tax  = 'device_brand';

		$cat_terms = get_terms(
			array(
					'taxonomy'		=> $wcrb_tax,
					'hide_empty'    => false,
					'orderby'       => 'name',
					'order'         => 'ASC',
					'number'        => 0
				)
		);

		$wc_device_label = ( empty( get_option( 'wc_device_brand_label' ) ) ) ? esc_html__( 'Brand', 'computer-repair-shop' ) : get_option( 'wc_device_brand_label' );
		$wc_device_labels = ( empty( get_option( 'wc_device_brand_label_plural' ) ) ) ? esc_html__( 'Brands', 'computer-repair-shop' ) : get_option( 'wc_device_brand_label_plural' );

		$output = "<option value='All'>" . esc_html__("Select", "computer-repair-shop") . ' ' . $wc_device_label . "</option>";

		$output = ( isset( $select_all ) && ! empty( $select_all ) ) ? "<option value='All'>" . esc_html__("For All ", "computer-repair-shop") . ' ' . $wc_device_labels . "</option>" : $output;

		if( $cat_terms ) :
			foreach( $cat_terms as $term ) :
				$selected = ( $term->term_id == $selected_manufacture ) ? ' selected' : '';
				$output .= '<option ' . $selected . ' value="' . esc_html( $term->term_id ) . '">';
				$output .= $term->name;
				$output .= '</option>';

			endforeach;
		endif;

		return $output;
	}

	function generate_device_type_options( $selected_type, $extra_field ) {
		$selected_type = ( ! empty( $selected_type ) ) ? $selected_type : '';

		$wcrb_type = 'rep_devices';
		$wcrb_tax  = 'device_type';

		$cat_terms = get_terms(
			array(
					'taxonomy'		=> $wcrb_tax,
					'hide_empty'    => false,
					'orderby'       => 'name',
					'order'         => 'ASC',
					'number'        => 0
				)
		);

		$wc_device_label = ( empty( get_option( 'wc_device_type_label' ) ) ) ? esc_html__( 'Type', 'computer-repair-shop' ) : get_option( 'wc_device_type_label' );
		$wc_device_labels = ( empty( get_option( 'wc_device_type_label_plural' ) ) ) ? esc_html__( 'Types', 'computer-repair-shop' ) : get_option( 'wc_device_type_label_plural' );

		$output = "<option value='All'>" . esc_html__("Select", "computer-repair-shop") . ' ' . $wc_device_label . "</option>";

		$output = ( isset( $extra_field ) && ! empty( $extra_field ) ) ? "<option value='All'>" . esc_html__("For All ", "computer-repair-shop") . ' ' . $wc_device_labels . "</option>" : $output;

		if( $cat_terms ) :
			foreach( $cat_terms as $term ) :
				$selected = ( $term->term_id == $selected_type ) ? ' selected' : '';
				$output .= '<option ' . $selected . ' value="' . esc_html( $term->term_id ) . '">';
				$output .= $term->name;
				$output .= '</option>';

			endforeach;
		endif;

		return $output;
	}

	public function ajax_update_device_options() {
		$message = $success = '';
        // Verify nonce
		if ( ! isset( $_POST['security'] ) || ! wp_verify_nonce( $_POST['security'], 'wcrb_nonce_adrepairbuddy' ) ) {
			$message = '<option>' .  esc_html__( "Something is wrong with your submission!", "computer-repair-shop" ) . '</option>';
		} else {
        
			$selected_brand = isset($_POST['brand']) ? intval($_POST['brand']) : '';
			$selected_type = isset($_POST['type']) ? intval($_POST['type']) : '';
			$selected_device = isset($_POST['device']) ? intval($_POST['device']) : '';
			
			// Update options based on selections
			if (!empty($selected_brand)) {
				update_option('wc_booking_default_brand', $selected_brand);
			}
			
			if (!empty($selected_type)) {
				update_option('wc_booking_default_type', $selected_type);
			}
			
			// Generate new options
			$message = $this->generate_device_options($selected_device, '');
		}
		$values['message'] = $message;
		$values['success'] = $success;

		wp_send_json( $values );
		wp_die();
    }


	/**
     * Generate device options based on selected manufacturer and type
     * 
     * @param string $selected_device Currently selected device ID
     * @param string $extra_field Additional context parameter
     * @return string HTML options for device select
     */
    public function generate_device_options($selected_device, $extra_field) {
        // Get default settings
        $wc_booking_default_type = empty(get_option('wc_booking_default_type')) ? '' : get_option('wc_booking_default_type');
        $wc_booking_default_brand = empty(get_option('wc_booking_default_brand')) ? '' : get_option('wc_booking_default_brand');
        
        // Determine filter parameters
        $brand_filter = !empty($wc_booking_default_brand) ? $wc_booking_default_brand : '';
        $type_filter = !empty($wc_booking_default_type) ? $wc_booking_default_type : '';
        
        // Handle empty cases
        if ( empty( $brand_filter ) || $brand_filter == 'All' ) {
            return '<option value="">' . esc_html__('Please select manufacturer to load devices', 'computer-repair-shop') . '</option>';
        }
        
        // Build tax query
        $tax_query = array();
		$tax_query = ( ! empty( $brand_filter ) && $type_filter != 'All' && ! empty( $type_filter ) ) ? array('relation' => 'AND') : array();
        
        if ( ! empty( $brand_filter ) && $brand_filter != 'All' ) {
            $tax_query[] = array(
                'taxonomy' => 'device_brand',
                'field' => 'term_id',
                'terms' => $brand_filter
            );
        }
        
        if  (! empty( $type_filter )  && $type_filter != 'All' ) {
            $tax_query[] = array(
                'taxonomy' => 'device_type',
                'field' => 'term_id',
                'terms' => $type_filter
            );
        }
        
        // Query devices
        $devices = new WP_Query(array(
            'post_type' => 'rep_devices',
            'posts_per_page' => -1,
            'tax_query' => $tax_query,
            'orderby' => 'title',
            'order' => 'ASC'
        ));
        
		$wc_device_label = ( empty( get_option( 'wc_device_label' ) ) ) ? esc_html__( 'Device', 'computer-repair-shop' ) : get_option( 'wc_device_label' );
        // Generate options
        $options = '<option value="">' . esc_html__('Select Default', 'computer-repair-shop' ) . ' ' . esc_html( $wc_device_label ) . '</option>';
        
        if ($devices->have_posts()) {
            while ($devices->have_posts()) {
                $devices->the_post();
                $device_id = get_the_ID();
                $selected = selected($selected_device, $device_id, false);
                $options .= '<option value="' . esc_attr($device_id) . '" ' . $selected . '>' . esc_html(get_the_title()) . '</option>';
            }
            wp_reset_postdata();
        } else {
            $options .= '<option value="">' . esc_html__('No devices found', 'computer-repair-shop') . '</option>';
        }
        
        return $options;
    }

	/**
	 * Add Device Reveal Form
	 * Needs to load in footer first
	 */
	function add_device_reveal_form() {
		$output = '';

		$wc_device_label 	   = ( empty( get_option( 'wc_device_label' ) ) ) ? esc_html__( 'Device', 'computer-repair-shop' ) : get_option( 'wc_device_label' );
		$wc_device_brand_label = ( empty( get_option( 'wc_device_brand_label' ) ) ) ? esc_html__( 'Device Brand', 'computer-repair-shop' ) : get_option( 'wc_device_brand_label' );
		$wc_device_type_label = ( empty( get_option( 'wc_device_type_label' ) ) ) ? esc_html__( 'Device Type', 'computer-repair-shop' ) : get_option( 'wc_device_type_label' );

		$output .= '<div class="small reveal" id="deviceFormReveal" data-reveal>';
		$output .= '<h2>' . esc_html__( 'Add New', 'computer-repair-shop' ) . ' ' . esc_html( $wc_device_label ) . '</h2>';
	
		$output .= '<div class="form-message"></div>';
	
		$output .= '<form data-async data-abide class="needs-validation" novalidate method="post">';
		
		$output .= '<div class="grid-x grid-margin-x">';
		$output .= '<div class="cell">
						<div data-abide-error class="alert callout hidden">
							<p>' . esc_html__( 'There are some errors in your form.', 'computer-repair-shop' ) . '</p>
						</div>
					</div></div>';
	
		$output .= '<div class="grid-x grid-margin-x">';
	
		$output .= '<div class="cell medium-6">
						<label class="have-addition">' . esc_html__( 'Select ', 'computer-repair-shop' ) . esc_html( $wc_device_brand_label ) . '*';
		$output .= '<select name="manufacture">';
		$output .= $this->generate_manufacture_options( '', '' );
		$output .= '</select>';
		$output .= '<a href="edit-tags.php?taxonomy=device_brand&post_type=rep_devices" target="_blank" class="button button-primary button-small" title="' . esc_html__( 'Add ', 'computer-repair-shop' ) . $wc_device_brand_label . '"><span class="dashicons dashicons-plus"></span></a>';
		$output .= '</label>
					</div>';

		$output .= '<div class="cell medium-6"><label class="have-addition">' . esc_html__( 'Select ', 'computer-repair-shop' ) . esc_html( $wc_device_type_label ) . '*';
		$output .= '<select name="devicetype">';
		$output .= $this->generate_device_type_options( '', '' );
		$output .= '</select>';
		$output .= '<a href="edit-tags.php?taxonomy=device_type&post_type=rep_devices" target="_blank" class="button button-primary button-small" title="' . esc_html__( 'Add ', 'computer-repair-shop' ) . $wc_device_brand_label . '"><span class="dashicons dashicons-plus"></span></a>';
		$output .= '</label></div>';
	
		$output .= '<div class="cell medium-6">
						<label>' . esc_html( $wc_device_label ) . esc_html__( ' Name', 'computer-repair-shop' ) . '
							<input name="device_name" type="text" class="form-control login-field"
								   value="" id="device_name"/>
						</label>';
		$output .= '</div>';

		$output .= '<div class="cell medium-6"><p></p><p></p>
						<label for="disable_in_booking_form">' . sprintf( /* translators: %s: device label from Settings */ esc_html__( 'Disable this %s in booking forms', 'computer-repair-shop' ), esc_html( $wc_device_label )  )  . '
							<input name="disable_in_booking_form" type="checkbox" class="form-control login-field"
								   value="yes" id="disable_in_booking_form" /></label>';
		$output .= '</div>';
					
		$output .= '</div>';
		
		$output .= '<input name="form_type" type="hidden" value="add_device_form" />';
		$output .= wp_nonce_field( 'wcrb_nonce_adrepairbuddy', 'wcrb_nonce_adrepairbuddy_field', true, false );
	
		$output .= '<div class="grid-x grid-margin-x">
					<fieldset class="cell medium-6">
						<button class="button" type="submit">' . esc_html__( "Add", "computer-repair-shop" ) . ' ' . esc_html( $wc_device_label ) . '</button>
					</fieldset>
				</div>
			</form>
	
			<button class="close-button" data-close aria-label="Close modal" type="button">
				<span aria-hidden="true">&times;</span>
			</button>
		</div>';

		$allowedHTML = ( function_exists( 'wc_return_allowed_tags' ) ) ? wc_return_allowed_tags() : '';
		echo wp_kses( $output, $allowedHTML );
	}

	function return_add_device_form_boot( $view ) {
		global $WCRB_MANAGE_DEVICES;

		$current_user = wp_get_current_user();
		$role         = $current_user->roles[0] ?? 'guest';

		$view = ( isset( $view ) ) ? $view : 'front';

		$wc_device_id_imei_label = ( empty( get_option( 'wc_device_id_imei_label' ) ) ) ? esc_html__( 'ID/IMEI', 'computer-repair-shop' ) : get_option( 'wc_device_id_imei_label' );
		$wc_pin_code_label 		 = ( empty( get_option( 'wc_pin_code_label' ) ) ) ? esc_html__( 'Pin Code/Password', 'computer-repair-shop' ) : get_option( 'wc_pin_code_label' );
		$wc_device_label         = ( empty( get_option( 'wc_device_label' ) ) ) ? esc_html__( 'Device', 'computer-repair-shop' ) : get_option( 'wc_device_label' );
		$wc_device_brand_label   = ( empty( get_option( 'wc_device_brand_label' ) ) ) ? esc_html__( 'Device Brand', 'computer-repair-shop' ) : get_option( 'wc_device_brand_label' );
		$wc_device_type_label    = ( empty( get_option( 'wc_device_type_label' ) ) ) ? esc_html__( 'Device Type', 'computer-repair-shop' ) : get_option( 'wc_device_type_label' );

		$output = '<div class="modal fade" id="addDeviceModal" tabindex="-1" aria-labelledby="addDeviceModalLabel" aria-hidden="true">';
		$output .= '<div class="modal-dialog modal-lg">';
		$output .= '<div class="modal-content">';
		$output .= '<div class="modal-header">';
		$output .= '<h5 class="modal-title" id="addDeviceModalLabel">' . esc_html__( 'Add New ', 'computer-repair-shop' ) . $wc_device_label . '</h5>';
		$output .= '<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>';
		$output .= '</div>'; // .modal-header
		
		$output .= '<div class="modal-body">';
		$output .= '<div class="adddevicecustomermessage"></div>';
		
		$output .= '<form data-async class="needs-validation" novalidate method="post" data-success-class=".adddevicecustomermessage">';
		$output .= '<input type="hidden" name="form_action" value="wcrb_add_customer_device" />';
		$output .= '<input type="hidden" name="reload_location" value="deviceslistcustomer" />';

		$output .= '<div class="row g-3">';
		
		if ( $role == 'administrator' || $role == 'store_manager' ) : 
			// Select Customer
			$output .= '<div class="col-md-6">';
			$output .= '<label for="devicecustomer" class="form-label">' . esc_html__( 'Select Customer', 'computer-repair-shop' ) . ' *</label>';
			$output .= wcrb_return_customer_select_options( '', 'devicecustomer', 'devicecustomer' );
			$output .= '<div class="invalid-feedback">' . esc_html__( 'Please select a customer.', 'computer-repair-shop' ) . '</div>';
			$output .= '</div>';
		endif;

		// Device Type
		$output .= '<div class="col-md-6">';
		$output .= '<label for="devicetype" class="form-label">' . esc_html__( 'Select ', 'computer-repair-shop' ) . $wc_device_type_label . ' *</label>';
		$output .= '<select class="form-select wcrbupdatedatalist" id="devicetype" name="devicetype" required>';
		$output .= $this->generate_device_type_options( '', '' );
		$output .= '</select>';
		$output .= '<div class="invalid-feedback">' . sprintf( /* translators: %s: type label from Settings */ esc_html__( 'Please select a %s.', 'computer-repair-shop' ), $wc_device_type_label ) . '</div>';
		$output .= '</div>';

		// Device Brand
		$output .= '<div class="col-md-6">';
		$output .= '<label for="manufacture" class="form-label">' . esc_html__( 'Select ', 'computer-repair-shop' ) . $wc_device_brand_label . ' *</label>';
		$output .= '<select class="form-select wcrbupdatedatalist" id="manufacture" name="manufacture" required>';
		$output .= $this->generate_manufacture_options( '', '' );
		$output .= '</select>';
		$output .= '<div class="invalid-feedback">' . sprintf( /* translators: %s: brand label from Settings */ esc_html__( 'Please select a %s.', 'computer-repair-shop' ), $wc_device_brand_label ) . '</div>';
		$output .= '</div>';


		// Device Name
		$output .= '<div class="col-md-6">';
		$output .= '<label for="device_name" class="form-label">' . $wc_device_label . ' ' . esc_html__( 'Name', 'computer-repair-shop' ) . '</label>';
		$output .= '<input list="device_name_list" class="form-control" type="text" id="device_name" name="device_name" />';
		$output .= '<datalist id="device_name_list">';
		$output .= $GLOBALS['WCRB_MY_ACCOUNT']->wc_return_devices_datalist();
		$output .= '</datalist>';
		$output .= '</div>';

		// IMEI/Serial
		$output .= '<div class="col-md-6">';
		$output .= '<label for="imei_serial" class="form-label">' . $wc_device_id_imei_label . '</label>';
		$output .= '<input name="imei_serial" type="text" class="form-control" id="imei_serial" />';
		$output .= '</div>';

		// Pin Code
		$output .= '<div class="col-md-6">';
		$output .= '<label for="device_pincode" class="form-label">' . $wc_pin_code_label . '</label>';
		$output .= '<input name="device_pincode" type="text" class="form-control" id="device_pincode" />';
		$output .= '</div>';
						
		$output .= '</div>'; // .row
		
		$output .= '<input name="form_type" type="hidden" value="add_device_form_front" />';
		$output .= wp_nonce_field( 'wcrb_add_device_nonce', 'wcrb_add_device_nonce_post', true, false );

		$output .= '</div>'; // .modal-body
		
		$output .= '<div class="modal-footer">';
		$output .= '<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">' . esc_html__( 'Close', 'computer-repair-shop' ) . '</button>';
		$output .= '<button type="submit" class="btn btn-primary">' . esc_html__( 'Add ', 'computer-repair-shop' ) . $wc_device_label . '</button>';
		$output .= '</div>'; // .modal-footer
		
		$output .= '</form>';
		$output .= '</div>'; // .modal-content
		$output .= '</div>'; // .modal-dialog
		$output .= '</div>'; // .modal

		$allowedHTML = ( function_exists( 'wc_return_allowed_tags' ) ) ? wc_return_allowed_tags() : '';
		return wp_kses( $output, $allowedHTML );
	}

	function list_customer_devices_bootstrap( $view = 'frontend' ) {
		global $wpdb;
		
		if ( ! is_user_logged_in() ) {
			return array(
				'stats' 	 => '',
				'filters' 	 => '',
				'rows' 		 => esc_html__( 'You are not logged in.', 'computer-repair-shop' ),
				'pagination' => ''
			);
		}
		
		// The front-end customer-devices screen Pro-gates its filter bar; the wp-admin
		// devices screen (?page=wcrb_manage_devices_services) is left untouched.
		$wcrb_fe_devices_screen = ( isset( $_GET['screen'] ) && 'customer-devices' === sanitize_text_field( $_GET['screen'] ) );
		$wcrb_filters_pro       = ( ! $wcrb_fe_devices_screen ) || ( function_exists( 'wc_rs_license_state' ) && wc_rs_license_state() );

		/**
		 * Free version: filtering is a Pro feature, so filter values arriving through a URL
		 * (bookmark or shared link) are ignored — the query and the field values both behave
		 * as "no filters applied", and the notice on the Filter button explains why.
		 * `devices_page` is kept: paging is not a filter.
		 */
		if ( ! $wcrb_filters_pro ) {
			foreach ( array( 'device_search', 'device_post_id', 'job_customer' ) as $wcrb_filter_key ) {
				unset( $_GET[ $wcrb_filter_key ] );
			}
			unset( $wcrb_filter_key );
		}

		// Load device labels from options
		$wc_device_label 		 = ( empty( get_option( 'wc_device_label_plural' ) ) ) ? esc_html__( 'Devices', 'computer-repair-shop' ) : get_option( 'wc_device_label_plural' );
		$sing_device_label 		 = ( empty( get_option( 'wc_device_label' ) ) ) ? esc_html__( 'Device', 'computer-repair-shop' ) : get_option( 'wc_device_label' );
		$wc_device_id_imei_label = ( empty( get_option( 'wc_device_id_imei_label' ) ) ) ? esc_html__( 'ID/IMEI', 'computer-repair-shop' ) : get_option( 'wc_device_id_imei_label' );
		$wc_pin_code_label 		 = ( empty( get_option( 'wc_pin_code_label' ) ) ) ? esc_html__( 'Pin Code/Password', 'computer-repair-shop' ) : get_option( 'wc_pin_code_label' );
		
		$current_user = wp_get_current_user();
		$user_id = $current_user->ID;
		$user_roles = (array) $current_user->roles;
		
		// Determine if user can view all devices (admin/store manager)
		$can_view_all = array_intersect( array( 'administrator', 'store_manager' ), $user_roles );
		$is_admin 	  = ! empty( $can_view_all ) && $view === 'admin';
		
		// Setup pagination
		$devices_per_page = 20;
		$current_page 	  = isset( $_GET['devices_page'] ) ? max( 1, intval( $_GET['devices_page'] ) ) : 1;
		$offset 		  = ( $current_page - 1 ) * $devices_per_page;
		
		// Table name
		$computer_repair_customer_devices = $wpdb->prefix . 'wc_cr_customer_devices';
		
		// Build WHERE clause
		$where_clause = '';
		$query_params = array();
		
		if ( ! $is_admin ) {
			// Customer sees only their devices
			$where_clause   = "WHERE `customer_id` = %d";
			$query_params[] = $user_id;
		}
		
		// Apply filters
		$filters = array();
		
		// Filter: Search (Device Label, Serial Number, PIN)
		if ( isset( $_GET["device_search"] ) && ! empty( $_GET["device_search"] ) ) {
			$search_term = sanitize_text_field( $_GET['device_search'] );
			$filters[] = $wpdb->prepare( "(`device_label` LIKE %s OR `serial_nuumber` LIKE %s OR `pint_code` LIKE %s)", 
				'%' . $wpdb->esc_like( $search_term ) . '%',
				'%' . $wpdb->esc_like( $search_term ) . '%',
				'%' . $wpdb->esc_like( $search_term ) . '%'
			);
		}
		
		// Filter: Device Post ID
		if ( isset( $_GET["device_post_id"] ) && ! empty( $_GET["device_post_id"] ) && $_GET["device_post_id"] != 'All' ) {
			$device_post_id = intval( $_GET["device_post_id"] );
			$filters[] = $wpdb->prepare( "`device_post_id` = %d", $device_post_id );
		}
		
		// Filter: Customer (for admin only)
		if ( $is_admin && isset( $_GET["job_customer"] ) && ! empty( $_GET["job_customer"] ) && $_GET["job_customer"] != 'all' ) {
			$customer_id = intval( $_GET['job_customer'] );
			$filters[] = $wpdb->prepare( "`customer_id` = %d", $customer_id );
		}
		
		// Add filters to WHERE clause
		if ( ! empty( $filters ) ) {
			$where_clause .= ( empty( $where_clause ) ? 'WHERE ' : ' AND ' ) . implode( ' AND ', $filters );
		}
		
		// Get total count for pagination
		$count_query = "SELECT COUNT(*) FROM `{$computer_repair_customer_devices}` {$where_clause}";
		if ( ! empty( $query_params ) ) {
			/* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
			$count_query = $wpdb->prepare( $count_query, $query_params );
		}
		/* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
		$total_devices = $wpdb->get_var( $count_query );
		
		// Get stats for top 6 device types/brands
		$stats = array();
		if ( $is_admin ) {
			$stats_query = "
				SELECT 
					c.`customer_id`,
					COUNT(*) as device_count,
					u.display_name,
					u.user_email,
					um_first.meta_value as first_name,
					um_last.meta_value as last_name
				FROM `{$computer_repair_customer_devices}` c
				LEFT JOIN {$wpdb->users} u ON c.customer_id = u.ID
				LEFT JOIN {$wpdb->usermeta} um_first ON (
					um_first.user_id = u.ID 
					AND um_first.meta_key = 'first_name'
				)
				LEFT JOIN {$wpdb->usermeta} um_last ON (
					um_last.user_id = u.ID 
					AND um_last.meta_key = 'last_name'
				)
				GROUP BY c.`customer_id`
				ORDER BY device_count DESC
				LIMIT 6
			";
			
			/* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
			$stats_results = $wpdb->get_results( $stats_query );
			
			foreach ( $stats_results as $stat ) {
				// Build the best possible name
				$customer_name = '';
				if ( ! empty( $stat->first_name ) && ! empty( $stat->last_name ) ) {
					$customer_name = $stat->first_name . ' ' . $stat->last_name;
				} elseif ( ! empty( $stat->display_name ) ) {
					$customer_name = $stat->display_name;
				} elseif ( ! empty( $stat->user_email ) ) {
					$customer_name = $stat->user_email;
				} else {
					$customer_name = __( 'Customer #', 'computer-repair-shop' ) . $stat->customer_id;
				}
				
				$stats[] = array(
					'label' => $customer_name,
					'count' => $stat->device_count,
					'email' => $stat->user_email,
					'customer_id' => $stat->customer_id
				);
			}
		} else {
			// For customer: Show device distribution by type (if you have device type data)
			$stats = array(
				array(
					'label' => $wc_device_label,
					'count' => $total_devices,
					'icon' => 'bi-device-hdd',
					'color' => 'bg-primary'
				),
				array(
					'label' => esc_html__( 'Active', 'computer-repair-shop' ),
					'count' => $total_devices,
					'icon' => 'bi-check-circle',
					'color' => 'bg-success'
				),
				array(
					'label' => esc_html__( 'Needs Repair', 'computer-repair-shop' ),
					'count' => 0,
					'icon' => 'bi-tools',
					'color' => 'bg-warning'
				),
				array(
					'label' => esc_html__( 'Under Warranty', 'computer-repair-shop' ),
					'count' => 0,
					'icon' => 'bi-shield-check',
					'color' => 'bg-info'
				)
			);
		}
		
		// Generate stats HTML
		$stats_html = '';
		if ( ! empty( $stats ) ) {
			$stats_html .= '<div class="row g-3 mb-4">';
			foreach ( $stats as $index => $stat ) {
				$bg_color = isset( $stat['color'] ) ? $stat['color'] : 'bg-primary';
				$text_color = 'text-white';
				$icon = isset( $stat['icon'] ) ? $stat['icon'] : 'bi-device-hdd';
				
				$stats_html .= '<div class="col">';
				$stats_html .= '<div class="card stats-card ' . esc_attr( $bg_color ) . ' ' . esc_attr( $text_color ) . '">';
				$stats_html .= '<div class="card-body text-center p-3">';
				$stats_html .= '<div class="mb-2"><i class="bi ' . esc_attr( $icon ) . ' fs-1 opacity-75"></i></div>';
				$stats_html .= '<h6 class="card-title mb-1 '. esc_attr( $text_color ) .'">' . esc_html( $stat['label'] ) . '</h6>';
				$stats_html .= '<h3 class="mb-0 '. esc_attr( $text_color ) .'">' . esc_html( $stat['count'] ) . '</h3>';
				
				if ( $is_admin && isset( $stat['email'] ) ) {
					$stats_html .= '<small class="d-block mt-1 opacity-75">' . esc_html( $stat['email'] ) . '</small>';
					$view_url = add_query_arg( array( 'screen' => 'customer-devices', 'job_customer' => $stat['customer_id'] ), get_the_permalink() );
					$stats_html .= '<a href="' . esc_url( $view_url ) . '" class="stretched-link"></a>';
				}
				
				$stats_html .= '</div>';
				$stats_html .= '</div>';
				$stats_html .= '</div>';
			}
			$stats_html .= '</div>';
		}
		
		// Generate filters HTML
		$filters_html = '';
		$filters_html .= '<div class="card mb-4">';
		$filters_html .= '<div class="card-body">';
		$filters_html .= '<form method="get" action="" class="row g-3">';
		$filters_html .= '<input type="hidden" name="screen" value="customer-devices" />';
		
		// Search input
		$filters_html .= '<div class="col-md-3">';
		$filters_html .= '<div class="input-group">';
		$filters_html .= '<span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>';
		$filters_html .= '<input type="text" class="form-control border-start-0" name="device_search" id="deviceSearch" ';
		$filters_html .= 'value="' . ( isset( $_GET['device_search'] ) ? esc_attr( sanitize_text_field( $_GET['device_search'] ) ) : '' ) . '" ';
		$filters_html .= 'placeholder="' . sprintf( /* translators: %s: device label from Settings */ esc_attr__( 'Search %s...', 'computer-repair-shop' ), strtolower( $wc_device_label ) ) . '">';
		$filters_html .= '</div>';
		$filters_html .= '</div>';
		
		// Device filter
		$filters_html .= '<div class="col-md-3">';
		if ( wcrb_use_woo_as_devices() == 'YES' ) {
			$theSearchClass = ( ! empty( get_option('wcrb_special_PR_Search_class') ) ) ? get_option('wcrb_special_PR_Search_class') : 'bc-product-search';
			
			$filters_html .= '<select name="device_post_id" id="rep_devices" data-display_stock="true" data-exclude_type="variable" data-security="' . wp_create_nonce( 'search-products' ) . '" ';
			$filters_html .= 'class="' . esc_attr( $theSearchClass ) . ' form-select">';
			$filters_html .= '<option value="">' . esc_html( $sing_device_label ) . ' ' . esc_html__( '(All)', 'computer-repair-shop' ) . '</option>';
			$filters_html .= '</select>';
		} else {
			$device_post_id = isset( $_GET["device_post_id"] ) ? sanitize_text_field( $_GET["device_post_id"] ) : "";
			$optionsGenerated = wc_generate_device_options( $device_post_id );
			$filters_html .= '<select id="rep_devices" name="device_post_id" class="form-select">';
			$filters_html .= '<option value="All">' . esc_html( $sing_device_label ) . ' ' . esc_html__( '(All)', 'computer-repair-shop' ) . '</option>';
			$filters_html .= $optionsGenerated;
			$filters_html .= '</select>';
		}
		$filters_html .= '</div>';
		
		// Customer filter (admin/technician only)
		if ( $is_admin || in_array( 'technician', $user_roles ) ) {
			$filters_html .= '<div class="col-md-3">';
			$current_job_customer = isset( $_GET['job_customer'] ) ? sanitize_text_field( $_GET['job_customer'] ) : '';
			$optionsGenerated = wcrb_return_customer_select_options( $current_job_customer, 'job_customer', 'updatenone' );
			$filters_html .= $optionsGenerated;
			$filters_html .= '</div>';
		}
		
		// Action buttons
		$filters_html .= '<div class="col-md-3">';
		$filters_html .= '<div class="d-flex gap-2">';
		$filters_html .= '<a href="' . esc_url( add_query_arg( 'screen', 'customer-devices', get_the_permalink() ) ) . '" ';
		$filters_html .= 'class="btn btn-outline-secondary" id="clearDeviceFilters">';
		$filters_html .= '<i class="bi bi-arrow-clockwise"></i>';
		$filters_html .= '</a>';
		$filters_html .= ( $wcrb_filters_pro )
			? '<button type="submit" class="btn btn-primary" id="applyDeviceFilters">'
			: '<button type="button" class="btn btn-primary wcrb-pro-gated" id="applyDeviceFilters">';
		$filters_html .= '<i class="bi bi-funnel"></i> ' . esc_html__( 'Filter', 'computer-repair-shop' );
		$filters_html .= '</button>';
		$filters_html .= '</div>';
		$filters_html .= '</div>';
		
		if ( ! $wcrb_filters_pro ) {
			$filters_html .= '<div class="wcrb-pro-notice" style="display:none;">';
			$filters_html .= wcrb_pro_required_notice();
			$filters_html .= '</div>';
		}
		
		$filters_html .= '</form>';
		$filters_html .= '</div>';
		$filters_html .= '</div>';
		
		// Get devices for current page
		$select_query = "
			SELECT 
				c.*,
				u.display_name,
				u.user_email,
				u.user_login
			FROM `{$computer_repair_customer_devices}` c
			LEFT JOIN {$wpdb->users} u ON c.customer_id = u.ID
			{$where_clause}
			ORDER BY c.`device_id` DESC
			LIMIT %d OFFSET %d
		";
		
		$query_params[] = $devices_per_page;
		$query_params[] = $offset;
		
		/* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
		$select_query = $wpdb->prepare( $select_query, $query_params );
		/* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
		$select_results = $wpdb->get_results( $select_query );
		
		// Generate table rows
		$rows_html = '';
		if ( empty( $select_results ) ) {
			$rows_html .= '<tr>';
			$rows_html .= '<td colspan="' . ( $is_admin ? '8' : '6' ) . '" class="text-center py-5">';
			$rows_html .= '<i class="bi bi-device-hdd display-1 text-muted"></i>';
			$rows_html .= '<h4 class="text-muted mt-3">' . sprintf( /* translators: %s: device label from Settings */ esc_html__( 'No %s found!', 'computer-repair-shop' ), strtolower( $wc_device_label ) ) . '</h4>';
			if ( $is_admin && ! isset( $_GET['job_customer'] ) ) {
				$rows_html .= '<p class="text-muted">' . esc_html__( 'Try filtering by customer or search term.', 'computer-repair-shop' ) . '</p>';
			}
			$rows_html .= '</td>';
			$rows_html .= '</tr>';
		} else {
			foreach ( $select_results as $item ) {
				$device_id = $item->device_id;
				$device_post_id = $item->device_post_id;
				$device_label = $item->device_label;
				$serial_number = $item->serial_nuumber;
				$pint_code = $item->pint_code;
				$customer_id = $item->customer_id;
				$customer_name = $item->display_name ?: __( 'Customer #', 'computer-repair-shop' ) . $customer_id;
				
				$rows_html .= '<tr>';
				$rows_html .= '<td class="ps-4"><strong>#' . esc_html( $device_id ) . '</strong></td>';
				$rows_html .= '<td><strong>' . esc_html( $device_label ) . '</strong></td>';
				$rows_html .= '<td>';
				if ( ! empty( $serial_number ) ) {
					$rows_html .= '<span class="badge bg-light text-dark border">' . esc_html( $serial_number ) . '</span>';
				} else {
					$rows_html .= '<span class="text-muted">-</span>';
				}
				$rows_html .= '</td>';
				$rows_html .= '<td>';
				if ( ! empty( $pint_code ) ) {
					$rows_html .= '<span class="badge bg-info">' . esc_html( $pint_code ) . '</span>';
				} else {
					$rows_html .= '<span class="text-muted">-</span>';
				}
				$rows_html .= '</td>';
				
				// Device details column (device model, note and any extra fields)
				$rows_html .= '<td>';
				if ( ! empty( $device_post_id ) && get_post_status( $device_post_id ) ) {
					$device_post = get_post( $device_post_id );
					if ( $device_post ) {
						$rows_html .= '<a href="' . get_edit_post_link( $device_post_id ) . '" target="_blank" class="text-decoration-none">';
						$rows_html .= '<span class="badge bg-secondary">' . esc_html( $device_post->post_title ) . '</span>';
						$rows_html .= '</a>';
					}
				}

				/*
				 * The device's note and extra fields, shown exactly like the serial and
				 * pin columns above: this row is the customer's copy of their device, so
				 * it carries every field the job carries.
				 */
				$wcrb_row_note   = isset( $item->device_note ) ? (string) $item->device_note : '';
				$wcrb_row_extras = $this->customer_device_extras( $item );

				if ( '' !== $wcrb_row_note ) {
					$rows_html .= '<div class="device-row-note small mt-1"><i class="bi bi-card-text me-1"></i>' . esc_html( $wcrb_row_note ) . '</div>';
				}

				foreach ( $wcrb_row_extras as $extra_label => $extra_value ) {
					$rows_html .= '<div class="device-row-extra small mt-1"><i class="bi bi-dot me-1"></i>' . esc_html( $extra_label ) . ': <strong>' . esc_html( $extra_value ) . '</strong></div>';
				}

				if ( empty( $device_post_id ) || ! get_post_status( $device_post_id ) ) {
					if ( '' === $wcrb_row_note && empty( $wcrb_row_extras ) ) {
						$rows_html .= '<span class="text-muted">-</span>';
					}
				}
				$rows_html .= '</td>';
				
				if ( $is_admin ) {
					// Customer details column
					$rows_html .= '<td>';
					if ( ! empty( $customer_id ) ) {
						$user = get_user_by( 'id', $customer_id );
						if ( $user ) {
							$phone_number = get_user_meta( $customer_id, "billing_phone", true );
							$billing_tax = get_user_meta( $customer_id, "billing_tax", true );
							$company = get_user_meta( $customer_id, "billing_company", true );
							
							$first_name = empty( $user->first_name ) ? "" : $user->first_name;
							$last_name = empty( $user->last_name ) ? "" : $user->last_name;
							$theFullName = $first_name . ' ' . $last_name;
							$email = empty( $user->user_email ) ? "" : $user->user_email;
							
							$rows_html .= '<div class="customer-info">';
							$rows_html .= '<div class="fw-medium">' . esc_html( $theFullName ) . '</div>';
							
							if ( ! empty( $phone_number ) ) {
								$rows_html .= '<small class="d-block text-muted">';
								$rows_html .= '<i class="bi bi-telephone me-1"></i>' . esc_html( $phone_number );
								$rows_html .= '</small>';
							}
							
							if ( ! empty( $email ) ) {
								$rows_html .= '<small class="d-block text-muted">';
								$rows_html .= '<i class="bi bi-envelope me-1"></i>' . esc_html( $email );
								$rows_html .= '</small>';
							}
							
							if ( ! empty( $company ) ) {
								$rows_html .= '<small class="d-block text-muted">';
								$rows_html .= '<i class="bi bi-building me-1"></i>' . esc_html( $company );
								$rows_html .= '</small>';
							}
							
							if ( ! empty( $billing_tax ) ) {
								$rows_html .= '<small class="d-block text-muted">';
								$rows_html .= '<i class="bi bi-card-text me-1"></i>' . esc_html__( 'Tax ID:', 'computer-repair-shop' ) . ' ' . esc_html( $billing_tax );
								$rows_html .= '</small>';
							}
							
							$rows_html .= '</div>';
						}
					} else {
						$rows_html .= '<span class="text-muted">-</span>';
					}
					$rows_html .= '</td>';
				}
				
				// Booking button
				$booking_btn = '';
				$_bookpageid = get_option( 'wc_rb_device_booking_page_id' );
				
				if ( ! empty( $_bookpageid ) && $_bookpageid > 0 ) {
					$booking_url = get_permalink( $_bookpageid );
					$query_args = array();
					
					if ( ! empty( $device_post_id ) ) {
						$_typeid = $this->get_device_term_id_for_post( $device_post_id, 'device_type' );
						$_brandid = $this->get_device_term_id_for_post( $device_post_id, 'device_brand' );
						
						if ( $_typeid ) $query_args['wcrb_selected_type'] = $_typeid;
						if ( $_brandid ) $query_args['wcrb_selected_brand'] = $_brandid;
						$query_args['wcrb_selected_device'] = $device_post_id;
					}
					
					if ( ! empty( $serial_number ) ) $query_args['serial_number'] = $serial_number;
					if ( ! empty( $pint_code ) ) $query_args['pincode'] = $pint_code;
					if ( ! empty( $customer_id ) ) $query_args['customer'] = $customer_id;
					
					$final_url = add_query_arg( $query_args, $booking_url );
					
					$booking_btn = '<a href="' . esc_url( $final_url ) . '" target="_blank" ';
					$booking_btn .= 'class="btn btn-sm btn-success d-inline-flex align-items-center">';
					$booking_btn .= '<i class="bi bi-tools me-1"></i>';
					$booking_btn .= esc_html__( 'Book Repair', 'computer-repair-shop' );
					$booking_btn .= '</a>';
				} else {
					$booking_btn = '<span class="badge bg-warning">' . esc_html__( 'Booking unavailable', 'computer-repair-shop' ) . '</span>';
				}
				
				$rows_html .= '<td class="text-end pe-4">';
				$rows_html .= $booking_btn;
				$rows_html .= '</td>';
				
				$rows_html .= '</tr>';
			}
		}
		
		// Generate pagination
		$pagination_html = '';
		$total_pages = ceil( $total_devices / $devices_per_page );
		
		if ( $total_pages > 1 ) {
			$showing_start = $offset + 1;
			$showing_end = min( $offset + $devices_per_page, $total_devices );
			$current_url = add_query_arg( $_GET, get_the_permalink() );
			
			$pagination_html .= '<div class="card-footer">';
			$pagination_html .= '<div class="d-flex justify-content-between align-items-center">';
			$pagination_html .= '<div class="text-muted">';
			$pagination_html .= sprintf( 
/* translators: 1: index of the first item shown, 2: index of the last item shown, 3: total number of items, 4: item type label */ esc_html__( 'Showing %1$s to %2$s of %3$s %4$s', 'computer-repair-shop' ),
				$showing_start,
				$showing_end,
				$total_devices,
				strtolower( $wc_device_label )
			);
			$pagination_html .= '</div>';
			
			$pagination_html .= '<nav><ul class="pagination mb-0">';
			
			// Previous button
			if ( $current_page > 1 ) {
				$prev_url = add_query_arg( 'devices_page', $current_page - 1, $current_url );
				$pagination_html .= '<li class="page-item"><a class="page-link" href="' . esc_url( $prev_url ) . '">';
				$pagination_html .= '<i class="bi bi-chevron-left"></i></a></li>';
			} else {
				$pagination_html .= '<li class="page-item disabled"><a class="page-link" href="#" tabindex="-1" aria-disabled="true">';
				$pagination_html .= '<i class="bi bi-chevron-left"></i></a></li>';
			}
			
			// Page numbers
			for ( $i = 1; $i <= $total_pages; $i++ ) {
				if ( $i == 1 || $i == $total_pages || ( $i >= $current_page - 2 && $i <= $current_page + 2 ) ) {
					$page_url = add_query_arg( 'devices_page', $i, $current_url );
					$active_class = ( $i == $current_page ) ? ' active' : '';
					$pagination_html .= '<li class="page-item' . $active_class . '">';
					$pagination_html .= '<a class="page-link" href="' . esc_url( $page_url ) . '">' . $i . '</a></li>';
				} elseif ( $i == $current_page - 3 || $i == $current_page + 3 ) {
					$pagination_html .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
				}
			}
			
			// Next button
			if ( $current_page < $total_pages ) {
				$next_url = add_query_arg( 'devices_page', $current_page + 1, $current_url );
				$pagination_html .= '<li class="page-item"><a class="page-link" href="' . esc_url( $next_url ) . '">';
				$pagination_html .= '<i class="bi bi-chevron-right"></i></a></li>';
			} else {
				$pagination_html .= '<li class="page-item disabled"><a class="page-link" href="#">';
				$pagination_html .= '<i class="bi bi-chevron-right"></i></a></li>';
			}
			
			$pagination_html .= '</ul></nav>';
			$pagination_html .= '</div>';
			$pagination_html .= '</div>';
		}
		
		return array(
			'stats' => $stats_html,
			'filters' => $filters_html,
			'rows' => $rows_html,
			'pagination' => $pagination_html
		);
	}

	/**
	 * A customer device's extra fields, as label => value, for display.
	 *
	 * Only configured fields are returned, and only when they carry a value, so the
	 * list matches exactly what the job editor shows for the same device.
	 *
	 * @param object $row Customer-devices row.
	 * @return array
	 */
	function customer_device_extras( $row ) {
		if ( empty( $row->device_extra ) ) {
			return array();
		}

		$saved = json_decode( (string) $row->device_extra, true );
		$saved = is_array( $saved ) ? $saved : array();

		if ( empty( $saved ) ) {
			return array();
		}

		$fields = get_option( '_extra_device_fields' );
		$out    = array();

		if ( ! empty( $fields ) && is_array( $fields ) ) {
			foreach ( $fields as $field ) {
				$id    = isset( $field['rb_device_field_id'] ) ? $field['rb_device_field_id'] : '';
				$label = isset( $field['rb_device_field_label'] ) ? $field['rb_device_field_label'] : $id;

				if ( '' !== $id && isset( $saved[ $id ] ) && '' !== trim( (string) $saved[ $id ] ) ) {
					$out[ $label ] = (string) $saved[ $id ];
				}
			}
		}

		return $out;
	}

	function list_customer_devices( $view ) {
		global $wpdb;

		if ( ! is_user_logged_in() ) {
			return;
		}
		$computer_repair_customer_devices = $wpdb->prefix . 'wc_cr_customer_devices';

		$current_user = wp_get_current_user();
		$customer_id = $current_user->ID;

		if ( in_array( 'administrator', (array) $current_user->roles ) && is_admin() ) {
			$select_query = "SELECT * FROM `{$computer_repair_customer_devices}` ORDER BY `device_id` DESC";
			$view = ( empty( $view ) ) ? 'customer' : $view;
		} else {
			$select_query = $wpdb->prepare( "SELECT * FROM `{$computer_repair_customer_devices}` WHERE `customer_id`= %d ORDER BY `device_id` DESC", $customer_id );			
			$view = ( empty( $view ) ) ? $view : 'admin';
		}
        $select_results = $wpdb->get_results( $select_query ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
            
        $output = ( $wpdb->num_rows == 0 ) ? esc_html__( 'There is no record available', 'computer-repair-shop' ) : '';

        foreach( $select_results as $item ) {
			$device_id 		= $item->device_id;
			$device_post_id = $item->device_post_id;
			$device_label 	= $item->device_label;
			$serial_nuumber = $item->serial_nuumber;
			$pint_code 		= $item->pint_code;
			$customerId 	= $item->customer_id;

			$output .= '<tr>';
			$output .= '<td>' . esc_html( $device_id ) . '</td>';
			$output .= '<td>' . esc_html( $device_label ) . '</td>';
			$output .= '<td>' . esc_html( $serial_nuumber ) . '</td>';
			$output .= '<td>' . esc_html( $pint_code ) . '</td>';
			if ( is_admin() ) {
				$user 		= get_user_by( 'id', $customerId );
				$first_name	= empty( $user->first_name ) ? "" : $user->first_name;
				$last_name 	= empty( $user->last_name )? "" : $user->last_name;
				$cust_name  =  $first_name. ' ' .$last_name ;

				$output .= '<td>' . esc_html( $cust_name ) . '</td>';
			}

			$_bookpageid = get_option( 'wc_rb_device_booking_page_id' );

			$_pagetab = '';
			if ( empty( $_bookpageid ) || $_bookpageid < 1 ) {
				$wc_booking_on_account_page_status = get_option( 'wc_booking_on_account_page_status' );
				if ( $wc_booking_on_account_page_status != 'on' ) {
					$_bookpageid = get_option( 'wc_rb_my_account_page_id' );
					$_pagetab = 'myaccountbooking';
				}
			}

			$_setbooking = '';
			if ( empty( $_bookpageid ) || $_bookpageid < 1 ) {
				$_setbooking = 'data-alert-msg="' . esc_html__( 'From settings go to pages setup and set the booking page for this function to work. From administrator panel. ', 'computer-repair-shop' ) . '"';
			}

			// Get the booking page permalink
			$booking_url = get_permalink( $_bookpageid );

			// Prepare query parameters
			$query_args = array();

			if ( ! empty( $device_post_id ) ) {
				// Get device type and brand IDs
				$_typeid = $this->get_device_term_id_for_post($device_post_id, 'device_type');
				$_brandid = $this->get_device_term_id_for_post($device_post_id, 'device_brand');
				
				if ( $_typeid ) {
					$query_args['wcrb_selected_type'] = $_typeid;
				}
				if ( $_brandid ) {
					$query_args['wcrb_selected_brand'] = $_brandid;
				}
				$query_args['wcrb_selected_device'] = $device_post_id;
			}

			if ( ! empty( $serial_nuumber ) ) {
				$query_args['serial_number'] = $serial_nuumber;
			}
			if ( ! empty( $pint_code ) ) {
				$query_args['pincode'] = $pint_code;  // Note: corrected variable name
			}
			if ( ! empty( $customerId ) ) {
				$query_args['customer'] = $customerId;
			}
			if ( $_pagetab == 'myaccountbooking' ) {
				$query_args['book_device'] = 'yes'; // Add the tab parameter if needed
			}

			// Build the final URL with parameters
			$final_url = add_query_arg( $query_args, $booking_url );

			$bookingBtn = '<a '. wp_kses_post( $_setbooking ) .' target="_blank" href="'. esc_url( $final_url ) .'" 
			class="button button-primary">' . esc_html__( 'Book Repair', 'computer-repair-shop' ) . '</a>';
			$output .= '<td class="actions">' . wp_kses_post( $bookingBtn ) . '</td>';
			$output .= '</tr>';
		}
		return $output;
	}

	function backend_customer_devices_output() {
		global $wpdb;

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'computer-repair-shop' ) );
		}

		$wc_device_label 		 = ( empty( get_option( 'wc_device_label_plural' ) ) ) ? esc_html__( 'Devices', 'computer-repair-shop' ) : get_option( 'wc_device_label_plural' );
		$sing_device_label  	 = ( empty( get_option( 'wc_device_label' ) ) ) ? esc_html__( 'Device', 'computer-repair-shop' ) : get_option( 'wc_device_label' );
		$wc_device_id_imei_label = ( empty( get_option( 'wc_device_id_imei_label' ) ) ) ? esc_html__( 'ID/IMEI', 'computer-repair-shop' ) : get_option( 'wc_device_id_imei_label' );
		$wc_pin_code_label 		 = ( empty( get_option( 'wc_pin_code_label' ) ) ) ? esc_html__( 'Pin Code/Password', 'computer-repair-shop' ) : get_option( 'wc_pin_code_label' );
	?>
		<div class="wrap" id="poststuff">
			<h1 class="wp-heading-inline"><?php echo esc_html__( "Customer", "computer-repair-shop" ) . ' ' . esc_html( $wc_device_label ); ?></h1>
			
			<table class="wp-list-table widefat fixed striped users">
			<thead><tr>
				<th class="manage-column column-id">
					<span><?php echo esc_html__( 'ID', 'computer-repair-shop' ); ?></span>
				</th>
				<th class="manage-column column-name">
					<span><?php echo esc_html( $sing_device_label ); ?></span>
				</th>
				<th class="manage-column column-email">
					<span><?php echo esc_html( $wc_device_id_imei_label ); ?></span>
				</th>
				<th class="manage-column column-phone">
					<?php echo esc_html( $wc_pin_code_label ); ?>
				</th>
				<th class="manage-column column-address">
					<?php echo esc_html__( 'Customer', 'computer-repair-shop' ); ?>
				</th>
				<th class="manage-column column-actions">
					<?php echo esc_html__( 'Actions', 'computer-repair-shop' ); ?>
				</th>
			</tr></thead>
			<tbody data-wp-lists="list:user">
				<?php 
					$output = $this->list_customer_devices( 'admin' ); 
					$allowedHTML = wc_return_allowed_tags();
					echo wp_kses( $output, $allowedHTML );
				?>
			</tbody>
			<tfoot><tr>
				<th class="manage-column column-id">
					<span><?php echo esc_html__( 'ID', 'computer-repair-shop' ); ?></span>
				</th>
				<th class="manage-column column-name">
					<span><?php echo esc_html( $sing_device_label ); ?></span>
				</th>
				<th class="manage-column column-email">
					<span><?php echo esc_html( $wc_device_id_imei_label ); ?></span>
				</th>
				<th class="manage-column column-phone">
					<?php echo esc_html( $wc_pin_code_label ); ?>
				</th>
				<th class="manage-column column-address">
					<?php echo esc_html__( 'Customer', 'computer-repair-shop' ); ?>
				</th>
				<th class="manage-column column-actions">
					<?php echo esc_html__( 'Actions', 'computer-repair-shop' ); ?>
				</th>
			</tr></tfoot>
			</table>
		</div> <!-- Wrap Ends /-->
		<?php
	}

	/**
	 * Register a customer's device, keeping its extra fields.
	 *
	 * `$device_extras` is the device's non-core fields (the Pro "extra device
	 * fields"), stored as JSON so a shop can add or rename those fields later
	 * without a schema change. Existing rows are updated rather than duplicated,
	 * and extras that are already saved are only replaced when new values arrive.
	 *
	 * @param int    $device_post_id Device post ID.
	 * @param string $imei_serial    Serial number.
	 * @param string $device_pincode Device passcode.
	 * @param int    $customer_id    Customer user ID.
	 * @param array  $device_extras  Extra field name => value.
	 * @return void
	 */
	function add_customer_device( $device_post_id, $imei_serial, $device_pincode, $customer_id, $device_extras = array(), $device_note = null ) {
		global $wpdb;

		if ( empty( $device_post_id ) || empty( $customer_id ) ) {
			return;
		}

		$computer_repair_customer_devices = $wpdb->prefix.'wc_cr_customer_devices';

		$device_extras = is_array( $device_extras ) ? $device_extras : array();

		/*
		 * Only fields that carry a value are stored when the record is first
		 * created. On later saves the incoming values replace what is stored (see
		 * the update branch below), so clearing a field sticks.
		 */
		$filled_extras = array();
		foreach ( $device_extras as $key => $value ) {
			if ( is_scalar( $value ) && '' !== trim( (string) $value ) ) {
				$filled_extras[ $key ] = (string) $value;
			}
		}

		$wc_meta_value	 = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$computer_repair_customer_devices} WHERE `customer_id` = %d AND `device_post_id` = %s AND `serial_nuumber` = %s", $customer_id, $device_post_id, $imei_serial ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		/*
		 * The table is created by the installer, which only runs on a first install
		 * or on plugin activation. A site that updated from an older build therefore
		 * keeps the old column set: `device_extra` / `device_note` are missing and
		 * every write below fails with "Unknown column ... in field list", leaving
		 * the customer-devices screen empty. Make sure the columns exist before
		 * writing, once per request.
		 */
		$this->maybe_add_customer_device_columns( $computer_repair_customer_devices );

		if ( ! empty( $wc_meta_value ) ) {
			/*
			 * Already registered: the most recent job save wins.
			 *
			 * Every job keeps its own snapshot in _wc_device_data, but this table is
			 * the customer's single shared record for the device, keyed by model +
			 * serial. Whichever job saves last is the newest information, so its
			 * values are pushed across here. The job rows themselves are untouched,
			 * so each job still shows what was entered for it.
			 *
			 * A field emptied in the newer job therefore clears the stored value —
			 * that is intentional, otherwise clearing a PIN would never stick.
			 */
			$existing_extras = ! empty( $wc_meta_value->device_extra ) ? json_decode( $wc_meta_value->device_extra, true ) : array();
			$existing_extras = is_array( $existing_extras ) ? $existing_extras : array();
			// Start from what is stored, then apply every field the form supplied.
			$merged = $existing_extras;

			foreach ( $device_extras as $key => $value ) {
				if ( is_scalar( $value ) ) {
					$merged[ $key ] = (string) $value;
				}
			}

			$update = array();

			if ( $merged !== $existing_extras ) {
				$update['device_extra'] = wp_json_encode( $merged );
			}

			// The PIN column mirrors the login field.
			$new_pin = ( null === $device_pincode ) ? '' : (string) $device_pincode;
			$stored_pin = isset( $wc_meta_value->pint_code ) ? (string) $wc_meta_value->pint_code : '';
			if ( $new_pin !== $stored_pin ) {
				$update['pint_code'] = $new_pin;
			}

			$new_note = ( null === $device_note ) ? '' : (string) $device_note;
			// `device_note` may be absent on a row read before the column was added,
			// which raised "Undefined property" and skipped the comparison.
			$stored_note = isset( $wc_meta_value->device_note ) ? (string) $wc_meta_value->device_note : '';
			if ( $new_note !== $stored_note ) {
				$update['device_note'] = $new_note;
			}

			if ( ! empty( $update ) ) {
				$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					$computer_repair_customer_devices,
					$update,
					array( 'device_id' => (int) $wc_meta_value->device_id )
				);
			}

			return;
		}

		$device_label = return_device_label( $device_post_id );

		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$computer_repair_customer_devices,
			array(
				'device_post_id' => $device_post_id,
				'device_label'   => $device_label,
				'serial_nuumber' => $imei_serial,
				'pint_code'      => $device_pincode,
				'customer_id'    => $customer_id,
				'device_extra'   => empty( $filled_extras ) ? '{}' : wp_json_encode( $filled_extras ),
				'device_note'    => ( null === $device_note ) ? '' : (string) $device_note,
			)
		);

		$history_id = $wpdb->insert_id;
	}

	/**
	 * Add the `device_extra` / `device_note` columns when an older install is missing
	 * them.
	 *
	 * `dbDelta()` only runs from the installer, and the installer is skipped on any
	 * site that has already been set up (`wcrb_first_installation === 'YES'`). So a
	 * site that upgrades from a build without these columns keeps writing to them
	 * and failing with "Unknown column ... in field list".
	 *
	 * Guarded to run at most once per request, and it does nothing when the columns
	 * are already present.
	 *
	 * @param string $table Full table name.
	 * @return void
	 */
	private function maybe_add_customer_device_columns( $table ) {
		static $checked = false;

		if ( $checked ) {
			return;
		}

		$checked = true;

		global $wpdb;

		$columns = $wpdb->get_col( "SHOW COLUMNS FROM `{$table}`" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		if ( empty( $columns ) ) {
			return; // Table missing entirely: the installer has not run yet.
		}

		$wanted = array(
			'device_extra' => 'longtext NULL',
			'device_note'  => 'text NULL',
		);

		foreach ( $wanted as $column => $definition ) {
			if ( in_array( $column, (array) $columns, true ) ) {
				continue;
			}

			$wpdb->query( "ALTER TABLE `{$table}` ADD `{$column}` {$definition}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
	}

	function return_extra_device_input_fields( $type ) {
		$type 			 = ( empty( $type ) ) ? 'backend' : $type;
		$container_class = ( $type == 'backend' ) ? 'cell medium-2_5 small-6' : 'device-item-b';

		$extra_fields_array = get_option( '_extra_device_fields' );
		$extrafields = '';

		if ( ! wc_rs_license_state() ) :
			return;
		endif;

		$extra_fields_arr = '';
		$counter = 0;

		if ( ! empty( $extra_fields_array ) && is_array( $extra_fields_array ) ) {
			foreach( $extra_fields_array as $field_array ) {
				$rb_device_field_id 				  = ( isset( $field_array['rb_device_field_id'] ) ) ? $field_array['rb_device_field_id'] : '';
				$rb_device_field_label 				  = ( isset( $field_array['rb_device_field_label'] ) ) ? $field_array['rb_device_field_label'] : '';
				$rb_device_field_type 				  = ( isset( $field_array['rb_device_field_type'] ) ) ? $field_array['rb_device_field_type'] : '';
				$rb_device_field_display_booking_form = ( isset( $field_array['rb_device_field_display_booking_form'] ) ) ? $field_array['rb_device_field_display_booking_form'] : '';
				$rb_device_field_display_in_invoice   = ( isset( $field_array['rb_device_field_display_in_invoice'] ) ) ? $field_array['rb_device_field_display_in_invoice'] : '';
				$rb_device_field_display_for_customer = ( isset( $field_array['rb_device_field_display_for_customer'] ) ) ? $field_array['rb_device_field_display_for_customer'] : '';

				if ( $rb_device_field_display_booking_form == 'yes' || $type == 'backend' ) :
					$extra_fields_arr .= ( $counter > 0 ) ? '|' : '';
					$extrafields .= '<div class="'. esc_attr( $container_class ) .'">';
					$extrafields .= '<label for="'. esc_attr( $rb_device_field_id ) .'">';
					$extrafields .= ( $type != 'backend' ) ? esc_html( $rb_device_field_label ) : '';
					
					if ( $type == 'frontend' ) {
						$extrafields .= '<input type="text" id="'. esc_attr( $rb_device_field_id ) .'" name="'. esc_attr( $rb_device_field_id ) .'_html[]" value="" />';
					} else {
						$extrafields .= '<input type="text" id="'. esc_attr( $rb_device_field_id ) .'" name="'. esc_attr( $rb_device_field_id ) .'_html" placeholder="'. esc_html( $rb_device_field_label ) .'" value="" />';
					}
					
					$extrafields .= '</label>';
					$extrafields .= '</div>';

					$extra_fields_arr .= $rb_device_field_id;
					$counter++;
				endif;
			}
		}

		$extra_fields_ident = ( ! empty( $extra_fields_arr ) ) ? '<input type="hidden" id="extrafields_identifier" name="extra_fields_identifier" value="'. esc_html( $extra_fields_arr ) .'" />' : '';

		return $extrafields . $extra_fields_ident;
	}

	function wc_return_job_devices( $job_id, $return_type) {
		if ( empty( $job_id ) ) {
			return;
		}
		
		$return_type = ( empty( $return_type ) ) ? 'job_html' : $return_type;

		$wc_device_data = get_post_meta( $job_id, '_wc_device_data', true );

		if ( empty( $wc_device_data ) ) {
			wc_set_new_device_format( $job_id );
			$wc_device_data = get_post_meta( $job_id, '_wc_device_data', true );
		}

		$wc_pin_code_field       = get_option( 'wc_pin_code_field' );
		$wc_device_label         = ( empty( get_option( 'wc_device_label' ) ) ) ? esc_html__( 'Device', 'computer-repair-shop' ) : get_option( 'wc_device_label' );
		$wc_device_id_imei_label = ( empty( get_option( 'wc_device_id_imei_label' ) ) ) ? esc_html__( 'ID/IMEI', 'computer-repair-shop' ) : get_option( 'wc_device_id_imei_label' );

		// Start table
		$content = '<table class="grey-bg wc_table"><thead><tr>';
		$content .= '<th>' . $wc_device_label . '</th>';
		$content .= '<th>' . $wc_device_id_imei_label . '</th>';

		if ( $wc_pin_code_field == 'on' ):
			$wc_pin_code_label = ( empty( get_option( 'wc_pin_code_label' ) ) ) ? esc_html__( 'Pin Code/Password', 'computer-repair-shop' ) : get_option( 'wc_pin_code_label' );
			$content .= '<th>' . esc_html( $wc_pin_code_label ) . '</th>';
		endif;

		$wc_note_label = ( empty( get_option( 'wc_note_label' ) ) ) ? esc_html__( 'Note', 'computer-repair-shop' ) : get_option( 'wc_note_label' );
		$content .= '<th>' . esc_html( $wc_note_label ) . '</th>';

		// Extra device fields (heads)
		$content .= $this->return_extra_devices_fields( 'heads', '', '' );

		$content .= '<th class="wc_qty eval-toggle-cell">' . esc_html__( 'Evaluation', 'computer-repair-shop' ) . '</th>';
		$content .= '</tr></thead>';
		$content .= '<tbody class="devices_body">';

		$_countdevices = '';
		if ( is_array( $wc_device_data ) && !empty( $wc_device_data ) ) :
			foreach ( $wc_device_data as $device_data ) :
				$_countdevices = 1;
				$deive_note     = ( isset( $device_data['device_note'] ) ) ? $device_data['device_note'] : '';
				$device_post_id = ( isset( $device_data['device_post_id'] ) ) ? $device_data['device_post_id'] : '';
				$device_id      = ( isset( $device_data['device_id'] ) ) ? $device_data['device_id'] : '';
				$_device_identifier = ( ! empty( $device_id ) ) ? $device_post_id . '_' . $device_id : $device_post_id;

				// ------------------------- DEVICE ROW -------------------------
				$content .= '<tr class="item-row wc_devices_row" data-device-identifier="'. esc_attr( $_device_identifier ) .'">';

				// Device name cell
				$content .= '<td class="wc_device_name">
								<a class="delme delmewedit" dt_brand_device="'. esc_attr( $device_post_id ) .'" href="#" title="Remove row"><span class="dashicons dashicons-trash"></span></a>
								<a class="editme editmedevice" href="#" title="Edit row"><span class="dashicons dashicons-edit"></span></a>';
				$device_label = return_device_label( $device_post_id );
				$content .= $device_label;
				$content .= '<input type="hidden" name="device_post_name_html[]" value="' . esc_attr( $device_label ) . '">';
				$content .= '<input type="hidden" name="device_post_id_html[]" value="' . esc_attr( $device_post_id ) . '">';
				$content .= '</td>';

				// Serial / IMEI cell
				$content .= '<td class="wc_device_serial">' . esc_html( $device_id );
				$content .= '<input type="hidden" name="device_serial_id_html[]" value="' . esc_attr( $device_id ) . '">';
				$content .= '</td>';

				// Pin code cell (if enabled)
				if ( $wc_pin_code_field == 'on' ):
					$device_login = ( isset( $device_data['device_login'] ) ) ? $device_data['device_login'] : '';
					$content .= '<td class="wc_device_pin">' . esc_html( $device_login );
					$content .= '<input type="hidden" name="device_login_html[]" value="' . esc_attr( $device_login ) . '">';
					$content .= '</td>';
				endif;

				// Note cell
				$content .= '<td class="wc_device_note">' . esc_html( $deive_note );
				$content .= '<input type="hidden" name="device_note_html[]" value="' . esc_attr( $deive_note ) . '">';
				$content .= '</td>';

				// Extra device fields (body)
				$body_arr = $this->return_extra_devices_fields( 'body', '', '' );
				if ( is_array( $body_arr ) ) {
					foreach( $body_arr as $body_item ) {
						$item_data = ( isset( $device_data[$body_item] ) ) ? $device_data[$body_item] : '';
						$content .= '<td>' . esc_html( $item_data );
						$content .= '<input type="hidden" name="'. esc_attr( $body_item ) .'_html[]" value="' . esc_attr( $item_data ) . '">';
						$content .= '</td>';
					}
				}

				// Actions cell – toggle button
				$content .= '<td class="eval-toggle-cell wc_qty">';
				$content .= '<button type="button" class="toggle-eval-btn button button-primary" data-device-identifier="'. esc_attr( $_device_identifier ) .'">';
				$content .= '<span class="dashicons dashicons-chart-line"></span> ';
				$content .= esc_html__( 'Evaluation', 'computer-repair-shop' );
				$content .= ' <span class="toggle-arrow">▼</span>';
				$content .= '</button>';
				$content .= '</td>';

				$content .= '</tr>'; // end device row

				// ------------------------- EVALUATION ROW (hidden initially) -------------------------
				$colspan = 4; // Device name, Serial, Note, Actions
				if ( $wc_pin_code_field == 'on' ) $colspan++;
				$colspan += ( ! empty( $body_arr ) && is_array( $body_arr ) ) ? count( $body_arr ) : 0; // extra fields

				$content .= $this->wcrb_generate_evaluation_row( $job_id, $_device_identifier, $colspan );

			endforeach;
		endif;

		$content .= '</tbody>';
		$content .= '</table>';

		//Print Evaluation and Email Evaluation to Customer buttons if there is at least 1 device
		if ( ! empty( $_countdevices ) ) {
			$content .= '<div class="device-eval-actions" style="margin-top: 10px;">';
			$content .= '<a href="admin.php?page=wc_computer_repair_print&order_id=' . esc_attr( $job_id ) . '&evaluation_report=print" target="_blank" class="button button-primary button-small float-right" style="margin-right: 5px;">';
			$content .= '<span class="dashicons dashicons-printer"></span> ';
			$content .= esc_html__( 'Print Evaluation', 'computer-repair-shop' );
			$content .= '</a>';
			$content .= '<a href="admin.php?page=wc_computer_repair_print&order_id=' . esc_attr( $job_id ) . '&evaluation_report=email" target="_blank" class="button button-primary button-small float-right" style="margin-right: 5px;">';
			$content .= '<span class="dashicons dashicons-email"></span> ';
			$content .= esc_html__( 'Email Evaluation to Customer', 'computer-repair-shop' );
			$content .= '</a>';
			$content .= '</div>';
		}

		return $content;
	}

	function wcrb_get_evaluation_status_options() {
		$labels = $this->get_stored_status_options();
		$options = array( '' => '— ' . __( 'Select', 'computer-repair-shop' ) . ' —' );
		foreach ( $labels as $label ) {
			// Generate key: lowercase, spaces and special chars replaced by hyphen
			$key = sanitize_title( $label );
			$options[ $key ] = $label;
		}
		return apply_filters( 'wcrb_evaluation_status_options', $options );
	}
	
	/**
	 * Generate HTML select dropdown for evaluation status.
	 *
	 * @param string $field_name  The full name attribute (e.g., "pre_eval[27207][display]")
	 * @param string $selected    The currently selected value (empty string by default)
	 * @param array  $attrs       Additional attributes like 'class', 'id'
	 * @return string
	 */
	function wcrb_evaluation_status_dropdown( $field_name, $selected = '', $attrs = array() ) {
		$options = $this->wcrb_get_evaluation_status_options();
		$attrs_str = '';
		foreach ( $attrs as $key => $value ) {
			$attrs_str .= ' ' . esc_attr( $key ) . '="' . esc_attr( $value ) . '"';
		}
		$html = '<select name="' . esc_attr( $field_name ) . '"' . $attrs_str . '>';
		foreach ( $options as $value => $label ) {
			$html .= '<option value="' . esc_attr( $value ) . '" ' . selected( $selected, $value, false ) . '>';
			$html .= esc_html( $label );
			$html .= '</option>';
		}
		$html .= '</select>';
		return $html;
	}

	function evaluation_items() {
		return $this->get_evaluation_items();
	}

	/**
	 * Generate the evaluation row HTML for a given device.
	 *
	 * @param int    $job_id            Current job ID (for loading saved data).
	 * @param string $device_identifier Unique device identifier (e.g., "27207_12341234").
	 * @param int    $colspan           Number of table columns the row should span.
	 * @return string
	 */
	function wcrb_generate_evaluation_row( $job_id, $device_identifier, $colspan ) {
		// Get saved evaluation data
		$pre_eval_data  = get_post_meta( $job_id, '_pre_repair_eval_' . $device_identifier, true );
		$post_eval_data = get_post_meta( $job_id, '_post_repair_eval_' . $device_identifier, true );
		if ( ! is_array( $pre_eval_data ) )  $pre_eval_data  = array();
		if ( ! is_array( $post_eval_data ) ) $post_eval_data = array();

		// Filterable evaluation items
		$eval_items = $this->evaluation_items();

		$html = '<tr class="evaluation-row" data-device-identifier="' . esc_attr( $device_identifier ) . '" style="display: none;">';
		$html .= '<td colspan="' . esc_attr( $colspan ) . '">';
		$html .= '<div class="device-evaluation-wrapper">';

		// Pre‑Repair section
		$html .= '<div class="eval-section pre-repair">';
		$html .= '<h4>🔧 ' . esc_html__( 'Pre‑Repair Evaluation', 'computer-repair-shop' ) . '</h4>';
		$html .= '<div class="eval-grid">';
		foreach ( $eval_items as $key => $label ) {
			$selected = isset( $pre_eval_data[ $key ] ) ? $pre_eval_data[ $key ] : '';
			$field_name = 'pre_eval[' . esc_attr( $device_identifier ) . '][' . esc_attr( $key ) . ']';
			$html .= '<div class="eval-item">';
			$html .= '<label>' . esc_html( $label ) . '</label>';
			$html .= $this->wcrb_evaluation_status_dropdown( $field_name, $selected, array( 'class' => 'eval-status-select' ) );
			$html .= '</div>';
		}
		$html .= '</div></div>'; // end pre-repair

		// Post‑Repair section
		$html .= '<div class="eval-section post-repair">';
		$html .= '<h4>✅ ' . esc_html__( 'Post‑Repair Evaluation', 'computer-repair-shop' ) . '</h4>';
		$html .= '<div class="eval-grid">';
		foreach ( $eval_items as $key => $label ) {
			$selected = isset( $post_eval_data[ $key ] ) ? $post_eval_data[ $key ] : '';
			$field_name = 'post_eval[' . esc_attr( $device_identifier ) . '][' . esc_attr( $key ) . ']';
			$html .= '<div class="eval-item">';
			$html .= '<label>' . esc_html( $label ) . '</label>';
			$html .= $this->wcrb_evaluation_status_dropdown( $field_name, $selected, array( 'class' => 'eval-status-select' ) );
			$html .= '</div>';
		}
		$html .= '</div></div>'; // end post-repair

		$html .= '</div>'; // .device-evaluation-wrapper
		$html .= '</td>';
		$html .= '</tr>'; // end row

		return $html;
	}

	function return_extra_devices_fields( $type, $in_invoice, $to_customer ) {
		if ( empty( $type ) ) {
			return;
		}
		if ( ! wc_rs_license_state() ) {
			return;
		}

		$extra_fields_array = get_option( '_extra_device_fields' );
		$return_type = ( ! empty( $type ) ) ? $type : 'heads';

		$return_fields_arr = array();
		$return_heads  = '';

		if ( ! empty( $extra_fields_array ) && is_array( $extra_fields_array ) ) {
			foreach( $extra_fields_array as $field_array ) {
				$rb_device_field_id 				  = ( isset( $field_array['rb_device_field_id'] ) ) ? $field_array['rb_device_field_id'] : '';
				$rb_device_field_label 				  = ( isset( $field_array['rb_device_field_label'] ) ) ? $field_array['rb_device_field_label'] : '';
				$rb_device_field_type 				  = ( isset( $field_array['rb_device_field_type'] ) ) ? $field_array['rb_device_field_type'] : '';
				$rb_device_field_display_booking_form = ( isset( $field_array['rb_device_field_display_booking_form'] ) ) ? $field_array['rb_device_field_display_booking_form'] : '';

				$rb_device_field_display_in_invoice   = ( isset( $field_array['rb_device_field_display_in_invoice'] ) ) ? $field_array['rb_device_field_display_in_invoice'] : '';
				$rb_device_field_display_for_customer = ( isset( $field_array['rb_device_field_display_for_customer'] ) ) ? $field_array['rb_device_field_display_for_customer'] : '';

				$return = 'YES';
				if ( ! empty( $to_customer ) && $to_customer == 'YES' ) {
					$return = 'YES';
					//Include items says YES
					if ( $rb_device_field_display_for_customer == 'no' ) {
						$return = 'NO';
					}
				}
				if ( ! empty( $in_invoice ) && $in_invoice == 'YES' ) {
					$return = 'YES';
					//Include items says YES
					if ( $rb_device_field_display_in_invoice == 'no' ) {
						$return = 'NO';
					}
				}

				if ( $return == 'YES' ) {
					$return_heads .= '<th>' . esc_html( $rb_device_field_label ) . '</th>';
					$return_fields_arr[] = $rb_device_field_id;
				}
			}
		}
		return ( $return_type == 'heads' ) ? $return_heads : $return_fields_arr;
	}

	function wc_add_device_row() {
		$values = array();

		if ( ! function_exists( 'wcrb_user_is_staff' ) || ! wcrb_user_is_staff() ) {
			wp_send_json( $values );
			wp_die();
		}

		if ( ! isset( $_POST['nonce'] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'wcrb_device_row_nonce' ) ) {
			wp_send_json( $values );
			wp_die();
		}

		$wc_pin_code_field = get_option( 'wc_pin_code_field' );

		$device_post_id_html   = isset( $_POST['device_post_id_html'] ) ? sanitize_text_field( $_POST['device_post_id_html'] ) : '';
		$device_serial_id_html = isset( $_POST['device_serial_id_html'] ) ? sanitize_text_field( $_POST['device_serial_id_html'] ) : '';
		$device_login_html     = isset( $_POST['device_login_html'] ) ? sanitize_text_field( $_POST['device_login_html'] ) : '';
		$device_note_html      = isset( $_POST['device_note_html'] ) ? sanitize_text_field( $_POST['device_note_html'] ) : '';

		if ( ! empty( $device_post_id_html ) || ! empty( $device_serial_id_html ) ) {
			$device_identifier = ( ! empty( $device_serial_id_html ) ) ? $device_post_id_html . '_' . $device_serial_id_html : $device_post_id_html;

			// Build device row
			$row = '<tr class="item-row wc_devices_row" data-device-identifier="' . esc_attr( $device_identifier ) . '">';
			$row .= '<td class="wc_device_name">
						<a class="delme delmewedit" dt_brand_device="' . esc_attr( $device_post_id_html ) . '" href="#" title="Remove row"><span class="dashicons dashicons-trash"></span></a>
						<a class="editme editmedevice" href="#" title="Edit row"><span class="dashicons dashicons-edit"></span></a>';
			$device_label = return_device_label( $device_post_id_html );
			$row .= $device_label;
			$row .= '<input type="hidden" name="device_post_name_html[]" value="' . esc_attr( $device_label ) . '">';
			$row .= '<input type="hidden" name="device_post_id_html[]" value="' . esc_attr( $device_post_id_html ) . '">';
			$row .= '</td>';

			$row .= '<td class="wc_device_serial">' . esc_html( $device_serial_id_html );
			$row .= '<input type="hidden" name="device_serial_id_html[]" value="' . esc_attr( $device_serial_id_html ) . '">';
			$row .= '</td>';

			if ( $wc_pin_code_field == 'on' ) {
				$row .= '<td class="wc_device_pin">' . esc_html( $device_login_html );
				$row .= '<input type="hidden" name="device_login_html[]" value="' . esc_attr( $device_login_html ) . '">';
				$row .= '</td>';
			}

			$row .= '<td class="wc_device_note">' . esc_html( $device_note_html );
			$row .= '<input type="hidden" name="device_note_html[]" value="' . esc_attr( $device_note_html ) . '">';
			$row .= '</td>';

			$body_arr = $this->return_extra_devices_fields( 'body', '', '' );
			if ( is_array( $body_arr ) ) {
				foreach ( $body_arr as $body_item ) {
					$item_data = isset( $_POST[ $body_item . '_html' ] ) ? sanitize_text_field( $_POST[ $body_item . '_html' ] ) : '';
					$row .= '<td>' . esc_html( $item_data );
					$row .= '<input type="hidden" name="' . esc_attr( $body_item ) . '_html[]" value="' . esc_attr( $item_data ) . '">';
					$row .= '</td>';
				}
			}

			// Action cell with toggle button
			$row .= '<td class="eval-toggle-cell wc_qty">';
			$row .= '<button type="button" class="toggle-eval-btn button button-primary" data-device-identifier="' . esc_attr( $device_identifier ) . '">';
			$row .= '<span class="dashicons dashicons-chart-line"></span> ';
			$row .= esc_html__( 'Evaluation', 'computer-repair-shop' );
			$row .= ' <span class="toggle-arrow">▼</span>';
			$row .= '</button>';
			$row .= '</td>';
			$row .= '</tr>';

			$values['row'] = $row;

			// Calculate colspan for evaluation row (same as in wc_return_job_devices)
			$colspan = 4; // Device name, Serial, Note, Actions
			if ( $wc_pin_code_field == 'on' ) $colspan++;
			$colspan += ( ! empty( $body_arr ) && is_array( $body_arr ) ) ? count( $body_arr ) : 0; // extra fields

			// Generate evaluation row using the shared function
			// Note: For a new device, job_id may not exist yet (new job). Pass 0 or the current job ID if available.
			$job_id = isset( $_POST['job_id'] ) ? intval( $_POST['job_id'] ) : 0;
			$values['eval_row'] = $this->wcrb_generate_evaluation_row( $job_id, $device_identifier, $colspan );
		}

		wp_send_json( $values );
		wp_die();
	}

	function add_device_based_parts_dropdown() {
		global $WCRB_PARTS;

		$values = array();
		$values['partsdropdown'] = '';

		if ( ! function_exists( 'wcrb_user_is_staff' ) || ! wcrb_user_is_staff() ) {
			wp_send_json( $values );
			wp_die();
		}

		if ( ! isset( $_POST['nonce'] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'wcrb_device_row_nonce' ) ) {
			wp_send_json( $values );
			wp_die();
		}

		$device_post_id_html = ( isset( $_POST['device_post_id_html'] ) && !empty( $_POST['device_post_id_html'] ) ) ? sanitize_text_field( $_POST['device_post_id_html'] ) : '';
		$device_serial       = ( isset( $_POST['device_serial'] ) ) ? sanitize_text_field( wp_unslash( $_POST['device_serial'] ) ) : '';

		if ( ! empty( $device_post_id_html ) ) {
			$device_key   = ( '' !== $device_serial ) ? $device_post_id_html . '_' . $device_serial : $device_post_id_html;
			$dropdownout  = '<div class="cell small-4 device_id'. $device_post_id_html  .'" data-device-key="' . esc_attr( $device_key ) . '">';
			$dropdownout .= '<label class="reloadPartsData">';
			$dropdownout .= $WCRB_PARTS->add_parts_dropdown_by_device( $device_post_id_html, $device_serial );
			$dropdownout .= '</label>';
			$dropdownout .= '</div>'; //Column Ends

			$values['partsdropdown'] = $dropdownout;
		}

		wp_send_json( $values );
		wp_die();
	}

	/**
	 * Get first term ID assigned to a device post for a taxonomy.
	 * 
	 * @param int    $post_id  Device post ID
	 * @param string $taxonomy 'device_brand' or 'device_type'
	 * @return int|false       Term ID or false if no terms
	 */
	function get_device_term_id_for_post( $post_id, $taxonomy ) {
		$terms = get_the_terms($post_id, $taxonomy);
		
		if (is_wp_error($terms) || empty($terms)) {
			return false;
		}
		
		// Return first term's ID
		return $terms[0]->term_id;
	}
}