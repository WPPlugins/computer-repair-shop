<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}
/**
 * Short Code
 * WC Book my Service
 * [wc_book_devices_and_services]
 *
 * @Since : 3.79
 * @package : RepairBuddy CRM
 */

if ( ! function_exists( 'wc_book_devices_and_services' ) ) :
    /**
     * Function Shortcode
     * To add Booking 
     * Page
     */
    function wc_book_devices_and_services() {
        wp_enqueue_script("foundation-js");
        //wp_enqueue_script("wc-cr-js");
        //wp_enqueue_script("select2");

        $defaultBrand = get_option( 'wc_booking_default_brand' );

        $content = '';
        $content .= '<div class="wc_rb_mb_wrap"><form method="post" action="" name="wc_rb_device_form">';

        //The Manufactures.
        $wc_device_brand_label = ( empty( get_option( 'wc_device_brand_label' ) ) ) ? esc_html__( 'Manufacture', 'computer-repair-shop' ) : get_option( 'wc_device_brand_label' );
        $content .= '<div class="wc_rb_mb_section wc_rb_mb_manufactures">';
        $content .= '<div class="wc_rb_mb_head"><h2>' . esc_html__( 'Select ', 'computer-repair-shop' ) . esc_html( $wc_device_brand_label ) . '</h2></div>';
        
        $content .= '<div class="wc_rb_mb_body">';
        $content .=  wp_nonce_field( 'wc_computer_repair_mb_nonce', 'wc_rb_mb_device_submit', true, false);
        
        $defaultBrand = ( $defaultBrand == 'All' || empty( $defaultBrand ) ) ? '' : $defaultBrand;

        $content .= '<input type="hidden" name="wcrb_thebrand_id" id="wcrb_thebrand_id" value="' . esc_attr( $defaultBrand ) . '">';
        
        $wcrb_type = 'rep_devices';
        $wcrb_tax = 'device_brand';
        $thumb_term_id = 'image_id';
        if ( wcrb_use_woo_as_devices() == 'YES' ) {
            $wcrb_type = 'product';
            $wcrb_tax = 'product_cat';
            $thumb_term_id = 'thumbnail_id';
        }
        $taxonomies = get_terms( array(
            'taxonomy'   => $wcrb_tax,
            'hide_empty' => true
        ) );
         
        if ( ! empty ( $taxonomies ) ) :
            $output = '<ul class="manufacture_list">';
            foreach( $taxonomies as $category ) {
                $selected = ( $category->term_id == $defaultBrand ) ? 'selected' : '';
                $output .= '<li><a class="' . esc_attr( $selected ) . '" href="#" dt_brand_device="thebrand" dt_brand_id="'. esc_attr( $category->term_id ) .'" title="' . $category->name . '">';
                
                $image_id = esc_html( get_term_meta( $category->term_id, $thumb_term_id, true ) );
				if ( ! empty( $image_id ) ) :
                    $output .= wp_get_attachment_image ( $image_id, 'full' );
                else: 
                    $output .= '<h3>' . esc_html( $category->name ) . '</h3>';
                endif;
                $output .= '</a></li>';
            }
            $output.='</ul>';
            $content .= $output;
        endif;

        $content .= '</div><!-- body ends /-->';
        $content .= '</div>';


        //The Devide.
        $wc_device_label = ( empty( get_option( 'wc_device_label' ) ) ) ? esc_html__( 'Device', 'computer-repair-shop' ) : get_option( 'wc_device_label' );
        $content .= '<div class="wc_rb_mb_section wc_rb_mb_device">';
        $content .= '<div class="wc_rb_mb_head"><h2>' . esc_html__( 'Select ', 'computer-repair-shop' ) . esc_html( $wc_device_label ) . '</h2></div>';
        
        $content .= '<input type="hidden" name="wcrb_thedevice_id" id="wcrb_thedevice_id" value="">';

        $content .= '<div class="wc_rb_mb_body text-center device-message">';
        $content .= esc_html__( 'Please select a manufacture to list devices', 'computer-repair-shop' );
        $content .= '<br>' . esc_html__( 'If you have different device or some other query please contact us.', 'computer-repair-shop' );

        $content .= '</div><!-- body ends /-->';

        $content .= '<input type="hidden" id="sync_services_with_devices" name="sync_services_with_devices" value="1" />';

        $content .= '<div class="wc_rb_mb_body selected_devices">';

        $content .= '</div><!-- Selected Devices /-->';

        $content .= '</div>';

        //The Customer Information.
        $content .= '<div class="wc_rb_mb_section wc_rb_mb_customer displayNone">';
        $content .= '<div class="wc_rb_mb_head"><h2>' . esc_html__( 'Customer Information', 'computer-repair-shop' ) . '</h2></div>';
        
        $content .= '<div class="wc_rb_mb_body final_customer_message grid-container fluid">';
        $content .= '<div class="booking_message"></div>';

        $user = '';
        $customer_id = '';
        if ( is_user_logged_in() ) {
            $customer_id = get_current_user_id();
            $user = get_user_by( 'id', $customer_id );
        }
        $user_email  =  ( ! empty( $user ) ) ? $user->user_email : '';
        $first_name  =  ( ! empty( $user ) ) ? $user->first_name : '';
        $last_name   =  ( ! empty( $user ) ) ? $user->last_name : '';

        $customer_phone  	= ( ! empty( $customer_id )) ? get_user_meta( $customer_id, 'billing_phone', true) : '';
        $customer_city 		= ( ! empty( $customer_id )) ? get_user_meta( $customer_id, 'billing_city', true) : '';
        $customer_zip		= ( ! empty( $customer_id )) ? get_user_meta( $customer_id, 'billing_postcode', true) : '';
        $customer_address 	= ( ! empty( $customer_id )) ? get_user_meta( $customer_id, 'billing_address_1', true) : '';
        $customer_company	= ( ! empty( $customer_id )) ? get_user_meta( $customer_id, 'billing_company', true) : '';
        $billing_tax  	    = ( ! empty( $customer_id )) ? get_user_meta( $customer_id, 'billing_tax', true) : '';

        $content .= '<div class="grid-x grid-margin-x">';
        $content .= '<div class="medium-6 cell">';
        
        $content .= '<label>'.esc_html__("First Name", "computer-repair-shop")." (*)";
        $content .= '<input type="text" name="firstName" value="' . esc_html( $first_name ) . '" id="firstName" required class="form-control login-field" value="" placeholder="">';
        $content .= '</label>';
         
        $content .= '</div><!-- column Ends /-->';
        $content .= '<div class="medium-6 cell">';
    
        $content .= '<label>'.esc_html__("Last Name", "computer-repair-shop")." (*)";
        $content .= '<input type="text" name="lastName" value="' . esc_html( $last_name ) . '" id="lastName" required class="form-control login-field" placeholder="">';
        $content .= '</label>';
         
        $content .= '</div><!-- column Ends /-->';  
        $content .= '</div><!-- grid-x ends /-->';
    
        $content .= '<div class="grid-x grid-margin-x">';
        $content .= '<div class="medium-6 cell">';
    
        $content .= '<label>'.esc_html__("Email", "computer-repair-shop")." (*)";
        $content .= '<input type="email" name="userEmail" id="userEmail" value="' .esc_html( $user_email ). '" required class="form-control login-field" placeholder="">';
        $content .= '</label>';
         
        $content .= '</div><!-- column Ends /-->';
        $content .= '<div class="medium-6 cell">';
    
        $content .= '<label>'.esc_html__("Phone number", "computer-repair-shop");
        $content .= '<input type="text" name="phoneNumber" value="' . esc_html( $customer_phone ) . '" class="form-control login-field" placeholder="">';
        $content .= '</label>';
         
        $content .= '</div><!-- column Ends /-->';  
        $content .= '</div><!-- grid-x ends /-->';
    
        $content .= '<div class="grid-x grid-margin-x">';
        $content .= '<div class="medium-6 cell">';
    
        $content .= '<label>'.esc_html__("City", "computer-repair-shop");
        $content .= '<input type="text" name="userCity" value="' . esc_html( $customer_city ) . '" class="form-control login-field" placeholder="">';
        $content .= '</label>';
         
        $content .= '</div><!-- column Ends /-->';
        $content .= '<div class="medium-6 cell">';

        $content .= '<label>'.esc_html__("Postal Code", "computer-repair-shop");
        $content .= '<input type="text" name="postalCode" value="' . esc_html( $customer_zip ) . '" class="form-control login-field" placeholder="">';
        $content .= '</label>';
         
        $content .= '</div><!-- column Ends /-->';  
        $content .= '</div><!-- grid-x ends /-->';

        $content .= '<div class="grid-x grid-margin-x">';
        $content .= '<div class="medium-6 cell">';

        $content .= '<label>'.esc_html__("Company", "computer-repair-shop");
        $content .= '<input type="text" name="userCompany" value="' . esc_html( $customer_company ) . '" class="form-control login-field" placeholder="">';
        $content .= '</label>';
        
        $content .= '</div><!-- column Ends /-->';

        $content .= '<div class="medium-6 cell">';

        $content .= '<label>'.esc_html__("Tax ID", "computer-repair-shop");
        $content .= '<input type="text" name="billing_tax" value="' . esc_html( $billing_tax ) . '" class="form-control login-field" placeholder="">';
        $content .= '</label>';
        
        $content .= '</div><!-- column Ends /-->';

        $content .= '<div class="medium-12 cell">';

        $content .= '<label>'.esc_html__("Address", "computer-repair-shop");
        $content .= '<input type="text" name="userAddress" value="' . esc_html( $customer_address ) . '" class="form-control login-field" placeholder="">';
        $content .= '</label>';
        
        $content .= '</div><!-- column Ends /-->';
        $content .= '</div><!-- grid-x ends /-->';
    
        $content .= '<div class="grid-x grid-margin-x">';
        $content .= '<div class="medium-12 cell">';

        $content .= '<label>'.esc_html__("Job Details", "computer-repair-shop")." (*)";
        $content .= '<textarea name="jobDetails" required class="form-control login-field" placeholder=""></textarea>';
        $content .= '</label>';
        $content .= '<input type="hidden" name="form_type" value="wc_rb_booking_form" />';

        $content .= '</div><!-- column Ends /-->';  
        $content .= '</div><!-- grid-x ends /-->';

        $content .= apply_filters( 'rb_ms_store_booking_options', '' );

        $content .= '<div class="jobAttachments displayNone" id="jobAttachments"></div>';
        $content .= '<label for="reciepetAttachment" class="button button-primary">' . esc_html__( 'Attach Files', 'computer-repair-shop' ) . '</label>
                    <input type="file" id="reciepetAttachment" name="reciepetAttachment" class="show-for-sr">';

        $content .= wc_rb_gdpr_acceptance_link_generate();

        $content .= '<input type="submit" class="button button-primary primary" value="' . esc_html__( 'Submit Request!', "computer-repair-shop").'" />';
        $content .= '<div class="booking_message"></div>';
        $content .= '</div><!-- body ends /-->';

        $content .= '</div>';

        $content .= '</div><!-- wc_rb_mb_wrap Ends /--></form>';

        return $content;
    } // wc_list_services
    add_shortcode ( 'wc_book_devices_and_services', 'wc_book_devices_and_services' );
endif;