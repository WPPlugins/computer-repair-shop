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

class WCRB_SERVICES {

	function __construct() {
		add_action( 'wp_ajax_wc_add_service_for_fly', array( $this, 'wc_add_service_for_fly' ) );
		add_action( 'wp_ajax_add_device_based_services_dropdown', array( $this, 'add_device_based_services_dropdown' ) );
    }

	function wc_add_service_for_fly() {
		$message = '';
		$service_id = '';
		$success = 'NO';

		if ( ! isset( $_POST['wcrb_nonce_adrepairbuddy_field'] ) || ! wp_verify_nonce( $_POST['wcrb_nonce_adrepairbuddy_field'], 'wcrb_nonce_adrepairbuddy' ) ) {
			$message = esc_html__( "Something is wrong with your submission!", "computer-repair-shop" );
		} else {
			$service_serviceName = ( isset( $_POST['service_serviceName'] ) ) ? sanitize_text_field( $_POST['service_serviceName'] ) : '';
			$service_serviceType = ( isset( $_POST['service_serviceType'] ) ) ? sanitize_text_field( $_POST['service_serviceType'] ) : '';
			$service_ServiceCode = ( isset( $_POST['service_ServiceCode'] ) ) ? sanitize_text_field( $_POST['service_ServiceCode'] ) : '';
			$service_cost 		 = ( isset( $_POST['service_cost'] ) ) ? sanitize_text_field( $_POST['service_cost'] ) : '';

			if ( empty ( $service_serviceName ) || empty( $service_cost ) ) {
				$message = esc_html__( 'Service name and service cost are required fields.', 'computer-repair-shop' );
			} else {
				//Check device status
				$curr = post_exists( $service_serviceName,'','','rep_services' );

				if ( $curr == '0' ) {
					//Post didn't exist let's add 
					$post_data = array(
						'post_title'    => $service_serviceName,
						'post_status'   => 'publish',
						'post_type' 	=> 'rep_services',
					);
					$post_id = wp_insert_post( $post_data );

					if ( ! empty( $service_serviceType ) ) {
						$type_term = function_exists( 'wcrb_resolve_taxonomy_term' ) ? wcrb_resolve_taxonomy_term( $service_serviceType, 'service_type' ) : 0;
						if ( $type_term ) {
							wp_set_post_terms( $post_id, array( $type_term ), 'service_type' );
						}
					}
					update_post_meta( $post_id, '_service_code', $service_ServiceCode );
					update_post_meta( $post_id, '_cost', $service_cost );

					// Booking-form visibility. The modal sends it checked by default;
					// a caller that omits the field hides the service too.
					$hide_in_booking = ( ! isset( $_POST['service_hide_in_booking'] ) || '1' === (string) $_POST['service_hide_in_booking'] || 'on' === (string) $_POST['service_hide_in_booking'] );
					update_post_meta( $post_id, '_wcrb_hide_in_booking', $hide_in_booking ? 'on' : '' );

					$service_id = $post_id;
					$message = esc_html__( 'Service Added to add featured image, warranty and other information go to services.', 'computer-repair-shop' );
				} else {
					$service_id = $curr;
					$message = esc_html__( 'Service with same name already exists', 'computer-repair-shop' );
				}
			}
		}
		$values['message'] = $message;
		$values['service_id'] = $service_id;
		$values['success'] = $success;

		wp_send_json( $values );
		wp_die();
	}

	/**
	 * Parts Brands Options
	 * Return options
	 * Outputs selected options
	 */
	function generate_servicetype_select_options( $selected_type ) {
		$selected_type = ( ! empty( $selected_type ) ) ? $selected_type : '';

		$wcrb_type = 'rep_services';
		$wcrb_tax  = 'service_type';

		$cat_terms = get_terms(
			array(
					'taxonomy'		=> $wcrb_tax,
					'hide_empty'    => false,
					'orderby'       => 'name',
					'order'         => 'ASC',
					'number'        => 0
				)
		);

		$output = "<option value='All'>" . esc_html__( 'Select Service Type', 'computer-repair-shop' ) . "</option>";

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

	/**
	 * AJAX: wp-admin Services picker row for one device.
	 *
	 * Used when a device is added/removed on the job screen so the per-device
	 * service dropdowns follow the device list without a page reload.
	 */
	function add_device_based_services_dropdown() {
		$values = array( 'servicesdropdown' => '' );

		if ( ! wcrb_user_is_staff() ) {
			wp_send_json( $values );
		}

		$device_post_id_html = ( isset( $_POST['device_post_id_html'] ) && ! empty( $_POST['device_post_id_html'] ) ) ? sanitize_text_field( wp_unslash( $_POST['device_post_id_html'] ) ) : '';
		$device_serial       = ( isset( $_POST['device_serial'] ) ) ? sanitize_text_field( wp_unslash( $_POST['device_serial'] ) ) : '';

		if ( ! empty( $device_post_id_html ) ) {
			$device_key   = ( '' !== $device_serial ) ? $device_post_id_html . '_' . $device_serial : $device_post_id_html;
			$dropdownout  = '<div class="cell small-4 device_id' . esc_attr( $device_post_id_html ) . '" data-device-key="' . esc_attr( $device_key ) . '">';
			$dropdownout .= '<label class="reloadServicesData">';
			$dropdownout .= $this->add_services_dropdown_by_device( $device_post_id_html, $device_serial );
			$dropdownout .= '</label>';
			$dropdownout .= '</div>'; //Column Ends

			$values['servicesdropdown'] = $dropdownout;
		}

		wp_send_json( $values );
		wp_die();
	}

	/**
	 * wp-admin Services picker for one device.
	 *
	 * Mirrors the front-end job editor (and add_parts_dropdown_by_device()):
	 * picking a service auto-adds a row bound to this device, showing that
	 * device's resolved price. Services marked "Hide from booking form" are
	 * staff-only choices, so they stay listed, and so are draft services: shops
	 * keep those off the public site but still book them from jobs/estimates.
	 *
	 * @param int|string $device_id Device post ID, or '' for the no-device list.
	 * @return string
	 */
	function add_services_dropdown_by_device( $device_id = '', $serial = '' ) {
		global $WCRB_DEVICE_SERVICES;

		$device_id = (string) $device_id;
		$serial    = (string) $serial;

		// The same device can be on the job twice with different IMEIs; each unit
		// gets its own picker, so the ID is unique per device + serial.
		$device_key = ( '' !== $device_id && '' !== $serial ) ? $device_id . '_' . $serial : $device_id;
		$name_id    = ( ! empty( $device_key ) ) ? 'service_device_' . $device_key : 'service_device';
		$label      = ( ! empty( $device_id ) )
			/* translators: %s: device title (and IMEI when the job has several). */
			? sprintf( esc_html__( 'Select Service For %s', 'computer-repair-shop' ), return_device_label( $device_id ) . ( ( '' !== $serial ) ? ' (' . $serial . ')' : '' ) )
			: esc_html__( 'Select Service', 'computer-repair-shop' );

		$services = get_posts( array(
			'post_type'      => 'rep_services',
			'post_status'    => wcrb_staff_service_statuses(),
			'posts_per_page' => -1,
			'no_found_rows'  => true,
			'orderby'        => 'title',
			'order'          => 'ASC',
		) );

		// One meta query for the whole list instead of one per service below.
		if ( ! empty( $services ) ) {
			update_meta_cache( 'post', wp_list_pluck( $services, 'ID' ) );
		}

		$select  = '<select class="select-repair-services addrepairservicetolist"';
		$select .= ' name="' . esc_attr( $name_id ) . '" id="' . esc_attr( $name_id ) . '"';
		$select .= ' data-device-id="' . esc_attr( $device_id ) . '" data-device-serial="' . esc_attr( $serial ) . '" data-device-key="' . esc_attr( $device_key ) . '" data-label="' . esc_attr( $label ) . '">';
		$select .= '<option value="">' . esc_html( $label ) . '</option>';

		$has_options = false;
		foreach ( $services as $service ) {
			// Only services offered for this device.
			if ( ! empty( $device_id )
				&& $WCRB_DEVICE_SERVICES
				&& method_exists( $WCRB_DEVICE_SERVICES, 'is_service_active_for_device' )
				&& ! $WCRB_DEVICE_SERVICES->is_service_active_for_device( $service->ID, $device_id ) ) {
				continue;
			}

			$code = get_post_meta( $service->ID, '_service_code', true );
			$text = ( ! empty( $code ) ) ? $code . ' | ' . $service->post_title : $service->post_title;

			if ( ! empty( $device_id )
				&& $WCRB_DEVICE_SERVICES
				&& method_exists( $WCRB_DEVICE_SERVICES, 'get_price_by_device_for_service' ) ) {
				$price = $WCRB_DEVICE_SERVICES->get_price_by_device_for_service( $device_id, $service->ID );
				if ( '' !== $price && false !== $price && null !== $price ) {
					$text .= ' — ' . wp_strip_all_tags( wc_cr_currency_format( $price ) );
				}
			}

			$select .= '<option value="' . esc_attr( $service->ID ) . '" data-label="' . esc_attr( $text ) . '">' . esc_html( $text ) . '</option>';
			$has_options = true;
		}

		if ( ! $has_options ) {
			$select .= '<option value="" disabled="disabled">' . esc_html__( 'No services for this device', 'computer-repair-shop' ) . '</option>';
		}

		$select .= '</select>';

		return $select;
	}

	function add_services_reveal_form() {
		$output = '<div class="small reveal" id="serviceFormReveal" data-reveal>';

		$output .= '<h2>' . esc_html__( 'Add a new service', 'computer-repair-shop' ) . '</h2>';
		$output .= '<div class="service-form-message"></div>';

		$output .= '<form data-async data-abide data-success-class=".service-form-message" class="needs-validation" novalidate method="post">';
		
		$output .= '<div class="grid-x grid-margin-x">';
		
		$output .= '<div class="cell medium-6">
						<label>' . esc_html__( 'Service Name', 'computer-repair-shop' ) . '*
							<input name="service_serviceName" type="text" class="form-control login-field"
								   value="" required id="service_serviceName"/>
						</label>
					</div>';
	
		$output .= '<div class="cell medium-6">
					<label class="have-addition">' . esc_html__( 'Select Type', 'computer-repair-shop' );
		$output .= '<select name="service_serviceType">';
		$output .= $this->generate_servicetype_select_options( '' );
		$output .= '</select>';
		$output .= '<a href="edit-tags.php?taxonomy=service_type&post_type=rep_services" target="_blank" class="button button-primary button-small" title="' . esc_html__( 'Add Service Type', 'computer-repair-shop' ) . '"><span class="dashicons dashicons-plus"></span></a>';
		$output .= '</label>
					</div>';			

		$output .= '</div>';

		$output .= '<div class="grid-x grid-margin-x">';
		$output .= '<div class="cell medium-6">
						<label>' . esc_html__( 'Service Code', 'computer-repair-shop' ) . '
							<input name="service_ServiceCode" type="text" class="form-control login-field"
								   value="" id="service_ServiceCode"/>
						</label></div>';
	
		$output .= '<div class="cell medium-6">
					<label>' . esc_html__( 'Service Cost', 'computer-repair-shop' ) . '*
						<input name="service_cost" type="number" class="form-control login-field"
								value="" required id="service_cost"/>
					</label></div>';

		// Booking-form visibility. Its own row (not nested inside the one above),
		// so the two-column grid keeps its height and the button row lines up.
		$output .= '<div class="cell small-12 wcrb-service-hide-in-booking-cell">
						<label>
							<input name="service_hide_in_booking" type="checkbox" value="1" checked="checked" id="service_hide_in_booking"/>
							' . esc_html__( 'Hide from booking form', 'computer-repair-shop' ) . '
						</label>
					</div>';
		$output .= '</div>';

		$output .= wp_nonce_field( 'wcrb_nonce_adrepairbuddy', 'wcrb_nonce_adrepairbuddy_field', true, false );
		$output .= '<input name="form_type" type="hidden" value="add_service_fly_form" />';

		$output .= '<div class="grid-x grid-margin-x">';
		$output .= '<fieldset class="cell medium-6">';
		$output .= '<button class="button" type="submit" value="Submit">';
		$output .= esc_html__( 'Add Service', 'computer-repair-shop' );
		$output .= '</button></fieldset>';
					
		$output .= '<small>' . esc_html__( '(*) fields are required', 'computer-repair-shop' ) . '</small>';	
		$output .= '</div></form>';
	
		$output .= '<button class="close-button" data-close aria-label="Close modal" type="button"><span aria-hidden="true">&times;</span></button></div>';

		$allowedHTML = ( function_exists( 'wc_return_allowed_tags' ) ) ? wc_return_allowed_tags() : '';
		echo wp_kses( $output, $allowedHTML );
	}
}