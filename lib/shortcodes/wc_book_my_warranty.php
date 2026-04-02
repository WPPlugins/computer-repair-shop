<?php
/**
 * The file contains the functions related to Shortcode Pages
 * wc_book_my_warranty
 * Help setup pages to they can be used in notifications and other items
 *
 * @package computer-repair-shop
 * @version 3.7961
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'wc_book_my_warranty' ) ) {
    function wc_book_my_warranty() {
        wp_enqueue_script("foundation-js");
        //wp_enqueue_script("wc-cr-js");
        //wp_enqueue_script("select2");
        wp_enqueue_style( 'foundation-css');
        wp_enqueue_style( 'plugin-styles-wc' );
        wp_enqueue_script("intl-tel-input");
        wp_enqueue_style("intl-tel-input");

        add_action( 'wp_print_footer_scripts', 'wcrb_intl_tel_input_script' );

        $defaultBrand   = get_option( 'wc_booking_default_brand' );
        $defaultType    = get_option( 'wc_booking_default_type' );
        $defaultDevice  = get_option( 'wc_booking_default_device' );

        $defaultBrand   = ( isset( $_GET['wcrb_selected_brand'] ) && ! empty( $_GET['wcrb_selected_brand'] ) ) ? sanitize_text_field( wp_unslash( $_GET['wcrb_selected_brand'] ) ) : $defaultBrand;
        $defaultType    = ( isset( $_GET['wcrb_selected_type'] ) && ! empty( $_GET['wcrb_selected_type'] ) ) ? sanitize_text_field( wp_unslash( $_GET['wcrb_selected_type'] ) ) : $defaultType;
        $defaultDevice  = ( isset( $_GET['wcrb_selected_device'] ) && ! empty( $_GET['wcrb_selected_device'] ) ) ? sanitize_text_field( wp_unslash( $_GET['wcrb_selected_device'] ) ) : $defaultDevice;  

        $content = '';
        $content .= '<div class="wc_rb_mb_wrap"><form method="post" enctype="multipart/form-data" action="" name="wc_rb_device_form">';

        $wc_device_type_label = ( empty( get_option( 'wc_device_type_label' ) ) ) ? esc_html__( 'Device Type', 'computer-repair-shop' ) : get_option( 'wc_device_type_label' );

        //The Device Type
        $content .= '<div class="wc_rb_mb_section wc_rb_mb_types">';
        $content .= '<div class="wc_rb_mb_head"><h2>' . esc_html__( 'Select ', 'computer-repair-shop' ) . esc_html( $wc_device_type_label ) . '</h2></div>';
        
        $content .= '<div class="wc_rb_mb_body">';
        $content .=  wp_nonce_field( 'wc_computer_repair_mb_nonce', 'wc_rb_mb_device_submit', true, false);
        
        $content .= '<input type="hidden" name="wcrb_thetype_id" id="wcrb_thetype_id" value="">';
        $content .= '<input type="hidden" name="wcrb_booking_type" id="wcrb_booking_type" value="YES" >';
        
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
                // Get the term meta for the category
                $term_meta = get_option( "taxonomy_$category->term_id" );
                $hidefrom = isset( $term_meta['wcrb_disable_in_booking'] ) ? $term_meta['wcrb_disable_in_booking'] : '';
                // If the term is set to be hidden in booking, skip it
                if ( $hidefrom != 'yes' ) {
                    $selected = ( $category->term_id == $defaultType ) ? 'selected' : '';

                    $output .= '<li><a class="' . esc_attr( $selected ) . '" href="#" dt_device_type="thetype" dt_type_id="'. esc_attr( $category->term_id ) .'" title="' . $category->name . '">';
                    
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
        $content .= '<input type="hidden" name="wcrb_booking_type" id="wcrb_booking_type" value="claim">';

        $content .= '</div><!-- body ends /-->';
        $content .= '<div class="booking_message"></div>';

        $content .= '</div>';

        $content .= '</div><!-- wc_rb_mb_wrap Ends /--></form>';

        return $content;
    }
    add_shortcode( 'wc_book_my_warranty', 'wc_book_my_warranty' );
} //EndIf Function Exists