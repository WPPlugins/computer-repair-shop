<?php
/**
 * The file contains the functions related to Shortcode Pages
 * wc_book_type_grouped_service
 * Help setup pages to they can be used in notifications and other items
 *
 * @package computer-repair-shop
 * @version 3.7947
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'WCRB_TYPE_GROUPED_SERVICE' ) ) {
    function WCRB_TYPE_GROUPED_SERVICE() {
        wcrb_enqueue_assets( 'wc_book_type_grouped_service' );

        add_action( 'wp_print_footer_scripts', 'wcrb_intl_tel_input_script' );

        $defaultBrand   = get_option( 'wc_booking_default_brand' );
        $defaultType    = get_option( 'wc_booking_default_type' );
        $defaultDevice  = get_option( 'wc_booking_default_device' );

        $defaultBrand   = ( isset( $_GET['wcrb_selected_brand'] ) && ! empty( $_GET['wcrb_selected_brand'] ) ) ? sanitize_text_field( wp_unslash( $_GET['wcrb_selected_brand'] ) ) : $defaultBrand;
        $defaultType    = ( isset( $_GET['wcrb_selected_type'] ) && ! empty( $_GET['wcrb_selected_type'] ) ) ? sanitize_text_field( wp_unslash( $_GET['wcrb_selected_type'] ) ) : $defaultType;
        $defaultDevice  = ( isset( $_GET['wcrb_selected_device'] ) && ! empty( $_GET['wcrb_selected_device'] ) ) ? sanitize_text_field( wp_unslash( $_GET['wcrb_selected_device'] ) ) : $defaultDevice;

        $content = '';
        $content .= '<div class="wc_rb_mb_wrap"><form method="post" action="" name="wc_rb_device_form">';

        $wc_device_type_label = ( empty( get_option( 'wc_device_type_label' ) ) ) ? esc_html__( 'Device Type', 'computer-repair-shop' ) : get_option( 'wc_device_type_label' );

        //The Device Type
        $content .= '<div class="wc_rb_mb_section wc_rb_mb_types">';
        $content .= '<div class="wc_rb_mb_head"><h2>' . esc_html__( 'Select ', 'computer-repair-shop' ) . esc_html( $wc_device_type_label ) . '</h2></div>';
        
        $content .= '<div class="wc_rb_mb_body">';
        $content .=  wp_nonce_field( 'wc_computer_repair_mb_nonce', 'wc_rb_mb_device_submit', true, false);
        $content .=  '<input type="hidden" id="grouped_services_load" value="YES" />';
        
        $content .= '<input type="hidden" name="wcrb_thetype_id" id="wcrb_thetype_id" value="">';
        
        $defaultType = ( $defaultType == 'All' || empty( $defaultType ) ) ? '' : $defaultType;
        $content .= '<input type="hidden" name="wcrb_thetype_id_def" id="wcrb_thetype_id_def" value="' . esc_attr( $defaultType ) . '">';

        $wcrb_type = 'rep_devices';
        $wcrb_tax = 'device_type';
     
        $taxonomies = get_terms( array(
            'taxonomy'   => $wcrb_tax,
            'hide_empty' => true
        ) );
         
        if ( ! empty ( $taxonomies ) ) :
            $output = '<ul class="dtypes_list">';
            foreach( $taxonomies as $category ) {
                $term_meta = get_option( "taxonomy_$category->term_id" );
                $hidefrom = isset( $term_meta['wcrb_disable_in_booking'] ) ? $term_meta['wcrb_disable_in_booking'] : '';

                if ( $hidefrom != 'yes' ) {
                    $output .= '<li><a href="#" dt_device_type="thetype" dt_type_id="'. esc_attr( $category->term_id ) .'" title="' . $category->name . '">';
                    
                    $image_id = esc_html( get_term_meta( $category->term_id, 'image_id', true ) );
                    if ( ! empty( $image_id ) ) :
                        $output .= wp_get_attachment_image ( $image_id, 'full' );
                    else: 
                        $output .= '<h3>' . esc_html( $category->name ) . '</h3>';
                    endif;
                    $output .= '</a></li>';
                }
            }
            $output.='</ul>';
            $content .= $output;
        endif;

        $content .= '</div><!-- body ends /-->';
        $content .= '</div>';

        $wc_device_brand_label = ( empty( get_option( 'wc_device_brand_label' ) ) ) ? esc_html__( 'Manufacture', 'computer-repair-shop' ) : get_option( 'wc_device_brand_label' );
        $wc_device_brands_label = ( empty( get_option( 'wc_device_brand_label_plural' ) ) ) ? esc_html__( 'Manufactures', 'computer-repair-shop' ) : get_option( 'wc_device_brand_label_plural' );
        
        //The Manufactures.
        $content .= '<div class="wc_rb_mb_section wc_rb_mb_manufactures" id="wc_rb_mb_manufactures">';
        $content .= '<div class="wc_rb_mb_head"><h2>' . esc_html__( 'Select ', 'computer-repair-shop' ) . esc_html( $wc_device_brand_label ) . '</h2></div>';
        
        $content .= '<input type="hidden" name="wcrb_thebrand_id" id="wcrb_thebrand_id" value="">';

        $content .= '<div class="wc_rb_mb_body manufactures_message"><div class="selectionnotice">';
        $content .= esc_html__( 'Please select a type to list ', 'computer-repair-shop' ) . esc_html( lcfirst( $wc_device_brands_label ) );
        $content .= '<br>' . esc_html__( 'If you have different type or some other query please contact us.', 'computer-repair-shop' ) . '</div>';

        $defaultBrand = ( $defaultBrand == 'All' || empty( $defaultBrand ) ) ? '' : $defaultBrand;
        $content .= '<input type="hidden" name="wcrb_thebrand_iddef" id="wcrb_thebrand_iddef" value="' . esc_attr( $defaultBrand ) . '">';

        $wcrb_type = 'rep_devices';
        $wcrb_tax = 'device_brand';
     
        $taxonomies = get_terms( array(
            'taxonomy'   => $wcrb_tax,
            'hide_empty' => true
        ) );
        
        if ( ! empty( $defaultType ) ) {
            $taxonomies = wcrb_filter_brands_by_device_type( $taxonomies, $wcrb_tax, $defaultType );
        }

        $_arguments = array( 'default_brand' => $defaultBrand, 'booking_type' => 'grouped', 'visibility' => 'hidden' );
        $content .= wcrb_return_taxnomies_for_booking( $taxonomies, $_arguments );

        $content .= '</div><!-- body ends /-->';
        $content .= '</div>';

        //The Devide.
        $wc_device_label = ( empty( get_option( 'wc_device_label' ) ) ) ? esc_html__( 'Device', 'computer-repair-shop' ) : get_option( 'wc_device_label' );
        $content .= '<div class="wc_rb_mb_section wc_rb_mb_device displayNone">';
        $content .= '<div class="wc_rb_mb_head"><h2>' . esc_html__( 'Select ', 'computer-repair-shop' ) . esc_html( $wc_device_label ) . '</h2></div>';
        
        $content .= '<input name="add_more_device_label" type="hidden" value="' . esc_html__( 'Add another', 'computer-repair-shop' ) . ' ' . esc_html( $wc_device_label ) . '" />';
        $content .= '<input name="select_service_label" type="hidden" value="' . esc_html__( 'Select service', 'computer-repair-shop' ) . '" />';
        $content .= '<input name="enter_device_label_missing_msg" type="hidden" value="' . esc_html__( 'Please enter the name of device or select another device, and remove devices not needed.', 'computer-repair-shop' ) . '" />';

        $content .= '<input type="hidden" name="wcrb_thedevice_id" id="wcrb_thedevice_id" value="">';

        $defaultDevice = ( $defaultDevice == 'All' || empty( $defaultDevice ) ) ? '' : $defaultDevice;
        $content .= '<input type="hidden" name="wcrb_thedevice_iddef" id="wcrb_thedevice_iddef" value="' . esc_attr( $defaultDevice ) . '">';

        $content .= '<div class="wc_rb_mb_body text-center device-message">';
        $content .= esc_html__( 'Please select a manufacture to list devices', 'computer-repair-shop' );
        $content .= '<br>' . esc_html__( 'If you have different device or some other query please contact us.', 'computer-repair-shop' );
        $content .= '</div><!-- body ends /-->';

        $content .= '<div class="wc_rb_mb_body selected_devices">';
        $content .= '<div class="selected_devices_message"></div>';
        $content .= '</div><!-- Selected Devices /-->';

        $content .= '</div>';
        
        //The service.
        $content .= '<div class="wcrb_services_holder"><div class="wcrb_services_holder_message"></div></div>';

        //The Customer Information.
        $content .= '<div class="wc_rb_mb_section wc_rb_mb_customer displayNone">';
        if ( is_single() && 'rep_services' != get_post_type() ) {
            $object_id = get_queried_object_id();
            $content .= '<input type="hidden" id="loadDirectCustomer" name="wc_rb_select_service" value="' . $object_id . '">';
        }
        $content .= '<div class="wc_rb_mb_head"><h2>' . esc_html__( 'Customer Information', 'computer-repair-shop' ) . '</h2></div>';
        
        $content .= '<div class="wcrb_container wc_rb_mb_body final_customer_message grid-container fluid">';

        //New Customer Fields... 
        $args = array();
        $args['display'] = 'block';
        $content .= wcrb_generate_customer_details_section( $args );
        $content .= '<input type="hidden" name="form_type" value="wc_rb_booking_form" />';

        $content .= '</div><!-- body ends /-->';
        $content .= '<div class="booking_message"></div>';

        $content .= '</div>';

        $content .= '</div><!-- wc_rb_mb_wrap Ends /--></form>';

        return $content;
    }
    add_shortcode( 'wc_book_type_grouped_service', 'WCRB_TYPE_GROUPED_SERVICE' );
} //EndIf Function Exists

if ( ! function_exists( 'wc_rb_update_services_list_grouped' ) ) {
    function wc_rb_update_services_list_grouped() {
        $values = array();
        if (!isset( $_POST['theBrandNonce'] ) || ! wp_verify_nonce( $_POST['theBrandNonce'], 'wc_computer_repair_mb_nonce' ) ) :
                $values['message'] = esc_html__("Something is wrong with your submission!", "computer-repair-shop");
                $values['success'] = "YES";
        else:
            $post_output = '';
            //Register User(  )
            $theID         = ( isset( $_POST['identifier'] ) && ! empty( $_POST['identifier'] ) ) ? sanitize_text_field( $_POST['identifier'] ) : '';
            $MtheDeviceId = sanitize_text_field( $_POST['theDeviceId'] );
            $device_title  = ( $MtheDeviceId == 'load_other_device' ) ? ' <span class="wcrb_booking_device_label">()</span>' : ' <span class="wcrb_booking_device_label">('. esc_html( get_the_title( $MtheDeviceId ) ) .')</span>';
            $displayClass  = ( $MtheDeviceId == 'load_other_device' ) ? ' displayNone' : '';

            $post_output = '<div id="'. esc_attr( $theID ) .'" class="wc_rb_mb_section wc_rb_mb_services'. esc_attr( $displayClass ) .'">';
            $post_output .= '<div class="wc_rb_mb_head"><h2>' . esc_html__( 'Select Services', 'computer-repair-shop' ) . $device_title . ' <span class="wcrb_booking_device_serial"></span></h2></div>';
            
            $post_output .= '<div class="wc_rb_mb_body text-center service-message">';
            $post_output .= '<ul class="accordion" data-accordion data-allow-all-closed="true">';

			$service_group 	= get_terms( array( 'taxonomy' => 'service_type', 'orderby' => 'name', 'order' => 'ASC' ) );

			// One query for every service in this group set (was one query per
			// service type), grouped by term below.
			$wcrb_all_services = wcrb_fetch_services_for_groups( $service_group );
			
			$counter = 1; //counter init
			
			foreach( $service_group as $group ) {
				$group_slug = $group->slug;
				$group_name = $group->name;
                $group_id   = $group->term_id;

                $group_services   = isset( $wcrb_all_services[ $group_id ] ) ? $wcrb_all_services[ $group_id ] : array();
                $outputofservices = empty( $group_services ) ? '' : wcrb_render_services_for_accordion( $MtheDeviceId, $group_services, $theID );

                if ( ! empty( $outputofservices ) ) {
                    $post_output .= '<li class="accordion-item" data-accordion-item>';
                    $post_output .= '<a href="#' . esc_attr( $group_slug ) . '_'. esc_attr( $theID ) .'" class="accordion-title">' . esc_html( $group_name ) . '</a>';
                    $post_output .= '<div class="accordion-content" data-tab-content id="' . esc_attr( $group_slug ) . '_'. esc_attr( $theID ) .'">';
                    $post_output .= $outputofservices;
                    $post_output .= '</div></li>';
                }
            }
            //Other Service Container
            $wcrb_turn_off_other_service = get_option( 'wcrb_turn_off_other_service' );
    		if ( $wcrb_turn_off_other_service != 'on' ) {
                $post_output .= '<li class="accordion-item" data-accordion-item>';
                $post_output .= '<a href="#other_service_container" class="accordion-title">' . esc_html__( 'Other', 'computer-repair-shop' ) . '</a>';
                $post_output .= '<div class="accordion-content" data-tab-content id="other_service_container">';
            
                $post_output .= '<ul class="manufacture_list wc_service_radio"><li class="wcrb_otherservice_holder"><label>';
                $post_output .= '<span class="radioHolder"><input type="radio" class="wcrb_select_service_radio" name="wc_rb_select_service_'. esc_attr( $theID ) .'" value="other_service"></span>';
                $post_output .= '<span class="theServiceTitle">' . esc_html__( 'Other Service', 'computer-repair-shop' ) . '<br>';
                $post_output .= '</span>';
                $post_output .= '<input type="text" class="wcrb_other_service_input" name="wcrb_other_service_input_' . esc_attr( $theID ) . '" value="" placeholder="'. esc_html__( 'Describe service you need', 'computer-repair-shop' ) .'" />';
                $post_output .= '</label></li></ul>';
                $post_output .= '</div></li>';
            }
            $post_output .= '</ul>';
            $post_output .= '</div><!-- body ends /-->';
            $post_output .= '</div>';

            $values['message'] = $post_output;
        endif;
        
        wp_send_json($values);
        wp_die();
    }
    add_action( 'wp_ajax_wc_rb_update_services_list_grouped', 'wc_rb_update_services_list_grouped' );
    add_action( 'wp_ajax_nopriv_wc_rb_update_services_list_grouped', 'wc_rb_update_services_list_grouped' );
}//End Function Exists


/**
 * Fetch every service in the given service types in a single query.
 *
 * Replaces one WP_Query per service type. Meta is primed here so the render loop
 * does not fire a query per meta key per service.
 *
 * @param array $service_groups service_type term objects.
 * @return array<int,array> Service posts keyed by service_type term_id.
 */
function wcrb_fetch_services_for_groups( $service_groups ) {
    if ( empty( $service_groups ) || ! is_array( $service_groups ) ) {
        return array();
    }

    $term_ids = array();
    foreach ( $service_groups as $group ) {
        $term_ids[] = (int) $group->term_id;
    }

    $query = new WP_Query( array(
        'posts_per_page' => -1,
        'post_type'      => 'rep_services',
        'post_status'    => 'publish',
        'no_found_rows'  => true,
        'orderby'        => 'title',
        'order'          => 'ASC',
        'tax_query'      => array(
            array(
                'taxonomy' => 'service_type',
                'field'    => 'term_id',
                'terms'    => $term_ids,
            ),
        ),
    ) );

    // The render loop reads ~8 meta keys per service; load them in one query.
    if ( ! empty( $query->posts ) ) {
        update_meta_cache( 'post', wp_list_pluck( $query->posts, 'ID' ) );
    }

    $grouped = array();
    foreach ( $query->posts as $post ) {
        $terms = get_the_terms( $post->ID, 'service_type' );
        if ( empty( $terms ) || is_wp_error( $terms ) ) {
            continue;
        }
        foreach ( $terms as $term ) {
            $grouped[ (int) $term->term_id ][] = $post;
        }
    }

    wp_reset_postdata();

    return $grouped;
}

/**
 * Render the accordion rows for the services of one type.
 *
 * @param string $MtheDeviceId Device post ID (or 'load_other_device').
 * @param array  $the_posts    Service posts already fetched.
 * @param string $identifier   Unique radio-group identifier for this section.
 * @return string
 */
function wcrb_render_services_for_accordion( $MtheDeviceId, $the_posts, $identifier = '' ) {
    if ( empty( $MtheDeviceId ) || empty( $the_posts ) ) {
        return '';
    }

    $theTypeId   = wcrb_return_device_terms( $MtheDeviceId, 'device_type' );
    $theBrandId  = wcrb_return_device_terms( $MtheDeviceId, 'device_brand' );

    $post_output = '';

    $post_output = '<ul class="manufacture_list wc_service_radio">';
    foreach ( $the_posts as $the_post ) :
            $service_id   = (int) $the_post->ID;
            $timeRequired = get_post_meta( $service_id, '_time_required', true );
            $thePrice     = get_post_meta( $service_id, '_cost', true );

            $devicePrice  = get_post_meta( $service_id, 'device_price_'.$MtheDeviceId, true );
            $typePrice    = get_post_meta( $service_id, 'type_price_'.$theTypeId, true );

            $brandPriceScoped = get_post_meta( $service_id, 'brand_price_'.$theTypeId.'_'.$theBrandId, true );
            $brandPrice   = ( $brandPriceScoped !== '' && $brandPriceScoped !== false ) ? $brandPriceScoped : get_post_meta( $service_id, 'brand_price_'.$theBrandId, true );

            $brandStatusScoped = get_post_meta( $service_id, 'brand_status_'.$theTypeId.'_'.$theBrandId, true );
            $brand_status  = ( $brandStatusScoped !== '' && $brandStatusScoped !== false ) ? $brandStatusScoped : get_post_meta( $service_id, 'brand_status_'.$theBrandId, true );
            $type_status   = get_post_meta( $service_id, 'type_status_'.$theTypeId, true );
            $device_status = get_post_meta( $service_id, 'device_status_'.$MtheDeviceId, true );

            // Services marked "Hide from booking form" are not offered.
            if ( function_exists( 'wcrb_service_hidden_in_booking' ) && wcrb_service_hidden_in_booking( $service_id ) ) {
                continue;
            }

            $thestatus = 'active';
            $thestatus = ( $type_status == 'inactive' ) ? 'inactive' : $thestatus;
            $thestatus = ( $brand_status == 'inactive' ) ? 'inactive' : $thestatus;
            $thestatus = ( $brand_status == 'active' ) ? 'active' : $thestatus;
            $thestatus = ( $device_status == 'inactive' ) ? 'inactive' : $thestatus;
            $thestatus = ( $device_status == 'active' ) ? 'active' : $thestatus;

            if ( $thestatus == 'active' ) :
                if ( ! empty( $devicePrice ) ) {
                    $thePrice = $devicePrice;
                } elseif ( ! empty( $brandPrice ) ) {
                    $thePrice = $brandPrice;
                } elseif ( ! empty( $typePrice ) ) {
                    $thePrice = $typePrice;
                }

                $wcrb_turn_off_service_price = get_option( 'wcrb_turn_off_service_price' );
                
                $post_output .= '<li><label>';
                $post_output .= '<span class="radioHolder"><input type="radio" class="wcrb_select_service_radio" name="wc_rb_select_service_'. esc_attr( $identifier ) .'" value="' . $service_id . '"></span>';
                $post_output .= '<span class="theServiceTitle">' . get_the_title( $service_id ) . '<br>';
                $post_output .= ( ! empty( $timeRequired ) ) ? esc_html__( 'Time Required:', 'computer-repair-shop' ) . ' ' . esc_html( $timeRequired ) . '</span>' : '</span>';
                $post_output .= ( $wcrb_turn_off_service_price != 'on' && ! empty( $thePrice ) ) ? $wcrb_turn_off_service_price . '<span class="theServicePrice">' . esc_html( wc_cr_currency_format( $thePrice ) ) . '</span>' : '<span></span>';

                $post_output .= '</label></li>';

                $returnD = 1;
            endif;
    endforeach;
    $post_output .= '</ul>';

    return ( isset( $returnD ) && $returnD == 1 ) ? $post_output : '';
}