<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}
/**
 * Short Code
 * WC Book my Service
 *
 * @Since : 3.79
 * @package : RepairBuddy CRM
 */

if ( ! function_exists( 'wc_book_my_service' ) ) :
    /**
     * Function Shortcode
     * To add Booking 
     * Page
     */
    function wc_book_my_service() {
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
        if ( wcrb_use_woo_as_devices() == 'YES' ) {
            $wcrb_type = 'product';
            $wcrb_tax = 'product_cat';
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
                
                $image_id = esc_html( get_term_meta( $category->term_id, 'image_id', true ) );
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

        $content .= '<div class="wc_rb_mb_body selected_devices">';
        $content .= '</div><!-- Selected Devices /-->';
        $content .= '</div>';

        //The service.
        $content .= '<div class="wc_rb_mb_section wc_rb_mb_services displayNone">';
        $content .= '<div class="wc_rb_mb_head"><h2>' . esc_html__( 'Select Services', 'computer-repair-shop' ) . '</h2></div>';
        
        $content .= '<div class="wc_rb_mb_body text-center service-message">';
        $content .= esc_html__( 'Please select a device to list services', 'computer-repair-shop' );
        
        $content .= '<br>' . esc_html__( 'If you have different device or some other query please contact us.', 'computer-repair-shop' );
        $content .= '</div><!-- body ends /-->';

        $content .= '</div>';

        //The Customer Information.
        $content .= '<div class="wc_rb_mb_section wc_rb_mb_customer displayNone">';
        if ( is_single() && 'rep_services' != get_post_type() ) {
            $object_id = get_queried_object_id();
            $content .= '<input type="hidden" id="loadDirectCustomer" name="wc_rb_select_service" value="' . $object_id . '">';
        }
        $content .= '<div class="wc_rb_mb_head"><h2>' . esc_html__( 'Customer Information', 'computer-repair-shop' ) . '</h2></div>';
        
        $content .= '<div class="wc_rb_mb_body final_customer_message grid-container fluid">';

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
        $billing_tax	    = ( ! empty( $customer_id )) ? get_user_meta( $customer_id, 'billing_tax', true) : '';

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
    add_shortcode ( 'wc_book_my_service', 'wc_book_my_service' );
endif;


if( ! function_exists( 'wc_rb_mb_update_devices' ) ):
    function wc_rb_mb_update_devices() { 
        $values = array();
        if (!isset( $_POST['theBrandNonce'] ) 
            || ! wp_verify_nonce( $_POST['theBrandNonce'], 'wc_computer_repair_mb_nonce' )) :
                $values['message'] = esc_html__("Something is wrong with your submission!", "computer-repair-shop");
                $values['success'] = "YES";
        else:
            //Register User
            $theBrandId = sanitize_text_field( $_POST['theBrandId'] );

            $dt_device_warranty = 'NO';
            if ( isset( $_POST['typeWarranty'] ) && ! empty( $_POST['typeWarranty'] ) ) {
                $dt_device_warranty = ( $_POST['typeWarranty'] == 'YES' ) ? 'YES' : 'NO';
            }

            $wcrb_type = 'rep_devices';
			$wcrb_tax = 'device_brand';
			if ( wcrb_use_woo_as_devices() == 'YES' ) {
				$wcrb_type = 'product';
				$wcrb_tax = 'product_cat';
			}
            $grouped = 'NO';
            if ( isset( $_POST['theTypeId'] ) && ! empty( $_POST['theTypeId'] ) && $wcrb_type != 'product' ) {
                $theTypeId = sanitize_text_field( $_POST['theTypeId'] );
                

                $query_devices = array(
                    'posts_per_page' => -1,
                    'post_type'      => $wcrb_type,
                    'tax_query'      => array(
                        'relation'   => 'AND',
                        array (
                            'taxonomy'  => $wcrb_tax,
                            'field'     => 'term_id',
                            'terms'     => $theBrandId,
                        ),
                        array (
                            'taxonomy'  => 'device_type',
                            'field'     => 'term_id',
                            'terms'     => $theTypeId,
                        ),
                    ),
                );
                $grouped = 'YES';
            } else {
                $query_devices = array(
                    'posts_per_page' => -1,
                    'post_type'      => $wcrb_type,
                    'tax_query'      => array(
                        array (
                            'taxonomy'  => $wcrb_tax,
                            'field'     => 'term_id',
                            'terms'     => $theBrandId,
                        ),
                    ),
                );
            }
            $wc_device_query = new WP_Query( $query_devices );

            if( $wc_device_query->have_posts() ) : 
                $post_output = '<ul class="manufacture_list">';
                while( $wc_device_query->have_posts() ): 
                    $wc_device_query->the_post();
                    $device_id = get_the_ID();
                    if ( $grouped == 'NO' ) {
                        $post_output .=  '<li><a href="" dt_device_id="' . $device_id . '">';
                    } else {
                        $dt_warranty_label = ( $dt_device_warranty == 'YES' ) ? ' dt_warranty_device=' . $device_id : 'dt_device_g_id=' . $device_id;
                        $post_output .=  '<li><a ' . esc_attr( $dt_warranty_label ) . ' href="">';
                    }
                    $feat_image =   wp_get_attachment_image_src( get_post_thumbnail_id( $device_id ), 'thumbnail');
                    if ( ! empty( $feat_image ) ) {
                        $post_output .= '<img src="' . $feat_image[0] . '">';
                    }
                    $post_output .=  get_the_title() . '</a></li>';
                endwhile;
                $post_output .= '</ul>';

                $values['message'] = $post_output;
            else:
                $values['message'] = esc_html__("We haven't found any device with your given brand! please contact us.", "computer-repair-shop");
            endif;
				 
            wp_reset_postdata();
        endif;
        
        wp_send_json($values);
        wp_die();
    }
    add_action( 'wp_ajax_wc_rb_mb_update_devices', 'wc_rb_mb_update_devices' );
    add_action( 'wp_ajax_nopriv_wc_rb_mb_update_devices', 'wc_rb_mb_update_devices' );
endif;

if( ! function_exists( 'wc_rb_update_services_list' ) ):
    function wc_rb_update_services_list() { 
        $values = array();
        if (!isset( $_POST['theBrandNonce'] ) 
            || ! wp_verify_nonce( $_POST['theBrandNonce'], 'wc_computer_repair_mb_nonce' )) :
                $values['message'] = esc_html__("Something is wrong with your submission!", "computer-repair-shop");
                $values['success'] = "YES";
        else:
            //Register User(  )
            $MtheDeviceId = sanitize_text_field( $_POST['theDeviceId'] );
            $theTypeId   = wcrb_return_device_terms( $MtheDeviceId, 'device_type' );
            $theBrandId  = wcrb_return_device_terms( $MtheDeviceId, 'device_brand' );

            $post_query = array(
                                'posts_per_page' => -1,
                                'post_status'   => 'publish',
                                'post_type'      => 'rep_services',
            );
            $the_post = new WP_Query( $post_query );

            if( $the_post->have_posts() ) : 
                $post_output = '<ul class="manufacture_list wc_service_radio">';
                while( $the_post->have_posts() ): 
                    $the_post->the_post();
                    $service_id   = get_the_ID();
                    $timeRequired = get_post_meta( $service_id, '_time_required', true );
                    $thePrice     = get_post_meta( $service_id, '_cost', true );

                    $devicePrice  = get_post_meta( $service_id, 'device_price_'.$MtheDeviceId, true );
                    $typePrice    = get_post_meta( $service_id, 'type_price_'.$theTypeId, true );
                    $brandPrice   = get_post_meta( $service_id, 'brand_price_'.$theBrandId, true );

                    $brand_status  = get_post_meta( $service_id, 'brand_status_'.$theBrandId, true );
                    $type_status   = get_post_meta( $service_id, 'type_status_'.$theTypeId, true );
                    $device_status = get_post_meta( $service_id, 'device_status_'.$MtheDeviceId, true );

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

                        $thePrice     = ( ! empty( $thePrice ) ) ? $thePrice : '0.00';
                        $thePrice     = wc_cr_currency_format($thePrice);
                        $post_output .= '<li><label>';
                        $post_output .= '<span class="radioHolder"><input type="radio" name="wc_rb_select_service" value="' . $service_id . '"></span>';
                        $post_output .= '<span class="theServiceTitle">' . get_the_title() . '<br>';
                        $post_output .= esc_html__( 'Time Required:', 'computer-repair-shop' ) . ' ' . esc_html( $timeRequired ) . '</span>';
                        $post_output .= '<span class="theServicePrice">' . esc_html( $thePrice ) . '</span>';

                        $post_output .= '</label></li>';
                    endif;

                endwhile;
                $post_output .= '</ul>';

                $values['message'] = $post_output;
            else:
                $values['message'] = esc_html__("We haven't found any device with your given brand! please contact us.", "computer-repair-shop");
            endif;
				 
            wp_reset_postdata();
        endif;
        
        wp_send_json($values);
        wp_die();
    }
    add_action( 'wp_ajax_wc_rb_update_services_list', 'wc_rb_update_services_list' );
    add_action( 'wp_ajax_nopriv_wc_rb_update_services_list', 'wc_rb_update_services_list' );
endif;

if( ! function_exists( 'wc_rb_submit_booking_form' ) ):
    function wc_rb_submit_booking_form() { 
        global $wpdb;

        if (!isset( $_POST['wc_rb_mb_device_submit'] ) 
            || ! wp_verify_nonce( $_POST['wc_rb_mb_device_submit'], 'wc_computer_repair_mb_nonce' )) :
                $values['message'] = esc_html__("Something is wrong with your submission!", "computer-repair-shop");
                $values['success'] = "YES";
        else:
            //Create Customer and Get its User ID
            $error = 0;
            if ( ! isset ( $_POST['form_type'] ) || $_POST['form_type'] != 'wc_rb_booking_form' ) {
                $error = 1;
                $message = esc_html__( 'Invalid or Unkown form', 'computer-repair-shop' );
            }
            //New User Informaiton
            $first_name 	= ( isset( $_POST["firstName"] ) && ! empty( $_POST["firstName"] ) ) ? sanitize_text_field( $_POST["firstName"] ) : '';
            $last_name 		= ( isset( $_POST["lastName"] ) && ! empty( $_POST["lastName"] ) ) ?  sanitize_text_field($_POST["lastName"]) : '';
            $user_email 	= ( isset( $_POST["userEmail"] ) && ! empty( $_POST["userEmail"] ) ) ?  sanitize_email($_POST["userEmail"]) : '';
            $username 		= ( isset( $_POST["userEmail"] ) && ! empty( $_POST["userEmail"] ) ) ?  sanitize_email($_POST["userEmail"]) : '';
            $phone_number 	= ( isset( $_POST["phoneNumber"] ) && ! empty( $_POST["phoneNumber"] ) ) ?  sanitize_text_field($_POST["phoneNumber"]) : '';
            $billing_tax 	= ( isset( $_POST["billing_tax"] ) && ! empty( $_POST["billing_tax"] ) ) ?  sanitize_text_field($_POST["billing_tax"]) : '';
            $user_city 		= ( isset( $_POST["userCity"] ) && ! empty( $_POST["userCity"] ) ) ?  sanitize_text_field($_POST["userCity"]) : '';
            $postal_code 	= ( isset( $_POST["postalCode"] ) && ! empty( $_POST["postalCode"] ) ) ?  sanitize_text_field($_POST["postalCode"]) : '';
            $user_company 	= ( isset( $_POST["userCompany"] ) && ! empty( $_POST["userCompany"] ) ) ?  sanitize_text_field($_POST["userCompany"]) : '';
            $user_address 	= ( isset( $_POST["userAddress"] ) && ! empty( $_POST["userAddress"] ) ) ?  sanitize_text_field($_POST["userAddress"]) : '';
            $job_details 	= ( isset( $_POST["jobDetails"] ) && ! empty( $_POST["jobDetails"] ) ) ?  sanitize_textarea_field($_POST["jobDetails"]) : '';
            $store_exists   = ( isset( $_POST["store_exists"] ) && ! empty( $_POST["store_exists"] ) ) ? sanitize_text_field( $_POST["store_exists"] ) : '';
            
            $user_role 		= "customer";

            if( empty( $user_email ) ) {
                $error = 1;
                $message = esc_html__("Email is not valid.", "computer-repair-shop");	
            } elseif ( empty( $first_name ) ) {
                $error = 1;
                $message = esc_html__("First name required.", "computer-repair-shop");
            } elseif ( empty( $job_details ) ) {
                $error = 1;
                $message = esc_html__("Please enter job details.", "computer-repair-shop");
            } elseif ( ! empty( $user_email ) && ! is_email( $user_email ) ) {
                $error = 1;
                $message = esc_html__("Email is not valid", "computer-repair-shop");
            } elseif( empty ( $job_details ) ) {
                $error = 1;
                $message = esc_html__("Please enter job details.", "computer-repair-shop");
            } 
            if ( $store_exists == 'yes' ) {
                $wc_rb_ms_select_store   = ( isset( $_POST["wc_rb_ms_select_store"] ) && ! empty( $_POST["wc_rb_ms_select_store"] ) ) ? sanitize_text_field( $_POST["wc_rb_ms_select_store"] ) : '';

                if ( empty( $wc_rb_ms_select_store ) ) {
                    $error = 1;
                    $message = esc_html__( 'Please select store.', 'computer-repair-shop' );
                }
            }

            $user = get_user_by( 'login', $user_email );
            $theUserId = '';
            if( $user ) {
                $theUserId = $user->ID;
            } else {
                $user = get_user_by( 'email', $user_email );
                $theUserId = $user->ID;
            }

            if ( empty( $theUserId ) ) {
                //Let's add user and get ID
                if( ! empty( $username ) && ! validate_username( $username ) ) {
                    $error = 1;
                    $message = esc_html__("Not a valid username", "computer-repair-shop");
                } elseif( ! empty( $username ) && username_exists( $username ) ) {
                    $error = 1;
                    $message = esc_html__("Duplicate User. Please login to submit your quote request.", "computer-repair-shop");
                } elseif ( email_exists( $user_email ) ) {
                    $error = 1;
                    $message = esc_html__("Email already in user. Try resetting password if its your Email. Then login to submit your quote request.", "computer-repair-shop");
                }

                $password 	= wp_generate_password(8, false );
					
                if($error == 0) :
                    if( ! empty ( $username ) && ! empty ( $user_email ) ) {
                        //We are all set to Register User.
                        $userdata = array(
                            'user_login' 	=> $username,
                            'user_email' 	=> $user_email,
                            'user_pass' 	=> $password,
                            'first_name' 	=> $first_name,
                            'last_name' 	=> $last_name,
                            'role'			=> $user_role
                        );
                    
                        //Insert User Data
                        $register_user = wp_insert_user( $userdata );
                    
                        //If Not exists
                        if ( ! is_wp_error( $register_user ) ) {
                            //Use user instead of both in case sending notification to only user
                            wp_new_user_notification( $register_user, null, 'both' );
                            $message = esc_html__("User account is created logins sent to email.", "computer-repair-shop")." ".$user_email;
                            $theUserId = $register_user;
                            global $WCRB_EMAILS;
							$WCRB_EMAILS->send_user_logins_after_register( $theUserId, $password );
                        } else {
                            $error = 1;
                            $message = '<strong>' . $register_user->get_error_message() . '</strong>';
                        }
                    }
                endif; //Add user ends.
            }//If Empty user adds

            if ( ! empty( $theUserId ) ) {
                update_user_meta( $theUserId, 'billing_first_name', $first_name );
				update_user_meta( $theUserId, 'billing_last_name', $last_name );
				update_user_meta( $theUserId, 'billing_company', $user_company );
				update_user_meta( $theUserId, 'billing_address_1', $user_address );
				update_user_meta( $theUserId, 'billing_city', $user_city );
				update_user_meta( $theUserId, 'billing_postcode', $postal_code );
				update_user_meta( $theUserId, 'billing_phone', $phone_number );
                update_user_meta( $theUserId, 'billing_tax', $billing_tax );
            }
            
            //We have user ID here.
            if ( ! empty ( $theUserId ) && isset( $job_details ) && $error == 0) {
                //Let's insert the Job
                $case_number 	= wc_generate_random_case_num();
                $order_status 	= "quote";
                $customer_id	= $theUserId;

                //Let's now prepare our WP Insert post.
                $post_data = array(
                    'post_status'   => 'draft',
                    'post_type' 	=> wcrb_return_booking_post_type(),
                );
                global $WCRB_MANAGE_DEVICES;
                if ( post_exists( $case_number ) == 0 ) {
                    $post_id = wp_insert_post( $post_data );
                    
                    update_post_meta( $post_id, '_case_number', $case_number );
                    update_post_meta( $post_id, '_customer', $customer_id );
                    update_post_meta( $post_id, '_case_detail', $job_details);
                    update_post_meta( $post_id, '_wc_order_status', $order_status );
                    if ( isset( $wc_rb_ms_select_store ) && ! empty( $wc_rb_ms_select_store ) ) {
                        update_post_meta( $post_id, '_store_id', $wc_rb_ms_select_store );
                    }
                    $order_status = wc_return_status_name( $order_status );		
	                update_post_meta( $post_id, '_wc_order_status_label', $order_status );
                    $insert_user 	= $first_name. ' ' .$last_name ;
                    update_post_meta($post_id, '_customer_label', $insert_user);

                    if ( isset( $_POST['wcrb_thedevice_id'] )  && ! empty ( $_POST['wcrb_thedevice_id'] ) ) :
                        $array_devices = array();
                        $theDeviceID = ( ! empty( $_POST['wcrb_thedevice_id'] ) ) ? sanitize_text_field( $_POST['wcrb_thedevice_id'] ) : '';
                        //You can take input of login, note, and device ID from customer
                        if( isset( $_POST["book_deivce_id"] ) && !empty( $_POST["book_deivce_id"] ) ):
                            //Get Services and save to database first.
                            for($i = 0; $i < count( $_POST["book_deivce_id"] ); $i++) {
                                $device_post_id_h   = ( isset( $_POST["book_deivce_id"][$i] ) || !empty( $_POST["book_deivce_id"][$i] ) ) ? sanitize_text_field($_POST["book_deivce_id"][$i]) : '';
                                $device_serial_id_h = ( isset( $_POST["book_device_serial_num"][$i] ) || !empty( $_POST["book_device_serial_num"][$i] ) ) ? sanitize_text_field($_POST["book_device_serial_num"][$i]) : '';
                                $device_login_h     = ( isset( $_POST["book_device_pincode"][$i] ) || !empty( $_POST["book_device_pincode"][$i] ) ) ? sanitize_text_field($_POST["book_device_pincode"][$i]) : '';
                                $device_note_h      = ( isset( $_POST["book_device_note"][$i] ) || !empty( $_POST["book_device_note"][$i] ) ) ? sanitize_text_field($_POST["book_device_note"][$i]) : '';
                    
                                $array_devices[] = array(
                                    "device_post_id" => $device_post_id_h, 
                                    "device_id"      => $device_serial_id_h, 
                                    "device_login"   => $device_login_h,
                                    "device_note"	 => $device_note_h,
                                );

                                $WCRB_MANAGE_DEVICES->add_customer_device( $device_post_id_h, $device_serial_id_h, $device_login_h, $customer_id );
                            }
                        else:
                            $array_devices[] = array(
                                "device_post_id" => $theDeviceID, 
                                "device_id"      => '', 
                                "device_login"   => '',
                                "device_note"	 => '',
                            );
                        endif;

                        update_post_meta( $post_id, '_wc_device_data', $array_devices );
                    endif; // Process devices

                    if(isset($_POST["wc_rb_select_service"])):
                        $computer_repair_items 		= $wpdb->prefix.'wc_cr_order_items';
                        $computer_repair_items_meta = $wpdb->prefix.'wc_cr_order_itemmeta';

                        //Get Services and save to database first.
                        $wc_service_id			= sanitize_text_field($_POST["wc_rb_select_service"]);
                        $wc_service_name 		= get_the_title($wc_service_id);
                        $wc_service_price 		= get_post_meta( $wc_service_id, '_cost', true );
                        $wc_service_qty 		= '1';
                        $wc_service_code 		= get_post_meta( $wc_service_id, '_service_code', true );
                        
                        $process_service_array = array(
                            "wc_service_code"	=> $wc_service_code, 
                            "wc_service_id"		=> $wc_service_id, 
                            "wc_service_qty"	=> $wc_service_qty, 
                            "wc_service_price"	=> $wc_service_price
                        );
                
                        $insert_query =  "INSERT INTO `{$computer_repair_items}` VALUES(NULL, %s, 'services', %s)";
                            $wpdb->query(
                                $wpdb->prepare($insert_query, $wc_service_name, $post_id)
                        );
                        $order_item_id = $wpdb->insert_id;
                        
                        foreach($process_service_array as $key => $value) {
                            $service_insert_query =  "INSERT INTO `{$computer_repair_items_meta}` VALUES(NULL, %s, %s, %s)";
                
                            $wpdb->query(
                                $wpdb->prepare($service_insert_query, $order_item_id, $key, $value)
                            );
                        }
                    endif;
                    
                    if ( isset( $_POST["repairBuddAttachment_file"] ) && ! empty( $_POST["repairBuddAttachment_file"] ) ) {
                        //[]
                        $attachments = $_POST["repairBuddAttachment_file"];
                        foreach( $attachments as $attachment ) {
                            $attachment = sanitize_url( $attachment );

                            $arguments = array(
                                'label' => esc_html__( 'Attached Receipt', 'computer-repair-shop' ),
                                'details' => $attachment,
                                'visibility' => 'public',
                                'type' => 'file',
                                'description' => esc_html__( 'File attachment by customer', 'computer-repair-shop' ),
                            );
                            wc_job_extra_items_add( $arguments, $post_id );
                        }
                    }
                    if ( isset( $_POST['dateOfPurchase'] ) && ! empty( $_POST['dateOfPurchase'] ) ) {
                        $arguments = array(
                            'label' => esc_html__( 'Purchase Date', 'computer-repair-shop' ),
                            'details' => sanitize_text_field( $_POST['dateOfPurchase'] ),
                            'visibility' => 'public',
                            'type' => 'date_of_purchase',
                            'description' => esc_html__( 'Declared date of purchase', 'computer-repair-shop' ),
                        );
                        wc_job_extra_items_add( $arguments, $post_id );
                    }

                    if ( isset( $case_number ) ) {
                        $title = $case_number;
                        $where = array( 'ID' => $post_id );
                        $wpdb->update( $wpdb->posts, array( 'post_title' => $title ), $where );
                    }
                    $message = esc_html__("We have received your quote request we would get back to you asap! Thanks. Refresh the page to book more devices. ", "computer-repair-shop");
                    $message .= '<br>' . esc_html__("Your case number is ", "computer-repair-shop") . ' { ' . esc_html( $case_number ) . ' } ';
                } else {
                    $message = esc_html__("Your case is already registered with us.", "computer-repair-shop");
                }
                
                $computer_repair_email 	= get_option("computer_repair_email");
                $menu_name_p 			= get_option("menu_name_p");
                
                if(empty($computer_repair_email)) {
                    $computer_repair_email	= get_option( 'admin_email' );	
                }

                $to 	 = $computer_repair_email;
                $subject = esc_html__("New booking", "computer-repair-shop")." | ".esc_html($menu_name_p);
                $headers = array('Content-Type: text/html; charset=UTF-8');

                $body	 = "<h2>".esc_html__("You have received a quote request.", "computer-repair-shop")."</h2>";
                $body	 .= "<p>".esc_html__("First Name: .", "computer-repair-shop")." ".esc_html( $first_name );
                $body	 .= "<br>".esc_html__("Last Name: .", "computer-repair-shop")." ".esc_html( $last_name );

                $body    .= ( isset( $wc_service_name ) && ! empty ( $wc_service_name ) ) ? '<br>' . esc_html__( 'Requested Service: ', 'computer-repair-shop') . esc_html( $wc_service_name ) : '';
                $body    .= ( isset( $theDeviceID ) && ! empty ( $theDeviceID ) ) ? '<br>' . esc_html__( 'For Device: ', 'computer-repair-shop') .esc_html( get_the_title( $theDeviceID ) )  : '';
                $body	 .= "<br><br>".esc_html__("Job Details: .", "computer-repair-shop")." ".esc_html( $job_details )."</p>";

                wp_mail( $to, $subject, $body, $headers );
                
                //Process Customer Email
                if ( isset( $user_email ) && ! empty( $user_email ) ) {
                    $to = $user_email;

			        $subject = esc_html__( 'We have received your booking order!', 'computer-repair-shop' ) . ' | ' . esc_html( $menu_name_p );
        			$headers = array('Content-Type: text/html; charset=UTF-8');

		        	$body    = esc_html__( 'Hi', 'computer-repair-shop' ) . ' ' . $user_name . '<br>';
			        $body    .= '<h2>' . esc_html__( 'Thank you for booking. We will get back to you asap..', 'computer-repair-shop' ) . '</h2>';

				    $body		.= "<p>".esc_html__("Your Job update is below if you have any questions please reach us.", "computer-repair-shop")."</p>";

                    $status_check_link = wc_rb_return_status_check_link( $post_id );

                    if ( ! empty ( $status_check_link ) ) {
                        $body .= '<h3>' . esc_html__( 'Check job status online', 'computer-repair-shop' ) . '</h3>';
                        $body .= '<p><a href="' . $status_check_link . '">' . esc_html__( 'Click to open in browser' ) . '</a></p>'; 
                    }
			
                    $body       .= '<div class="repair_box">' . wc_print_order_invoice( $post_id, 'email' ) . '</div>';

                    $body_output = wc_rs_get_email_head();
                    $body_output .= $body;
                    $body_output .= wc_rs_get_email_footer();

                    wp_mail( $to, $subject, $body_output, $headers );
                } //Customer Email Processing

                $values['success'] = 'YES';
            }
            $values['message'] = $message;
        endif;
        
        wp_send_json($values);
        wp_die();
    }
    add_action( 'wp_ajax_wc_rb_submit_booking_form', 'wc_rb_submit_booking_form' );
    add_action( 'wp_ajax_nopriv_wc_rb_submit_booking_form', 'wc_rb_submit_booking_form' );
endif;

if ( ! function_exists( 'rb_add_booking_device_row' ) ) : 
    function rb_add_booking_device_row() {
        $content = '';

        $wc_device_label         = ( empty( get_option( 'wc_device_label' ) ) ) ? esc_html__( 'Device', 'computer-repair-shop' ) : get_option( 'wc_device_label' );
        $wc_device_id_imei_label = ( empty( get_option( 'wc_device_id_imei_label' ) ) ) ? esc_html__( 'ID/IMEI', 'computer-repair-shop' ) : get_option( 'wc_device_id_imei_label' );

        $theDeviceID = ( isset( $_POST['theDeviceId'] ) && ! empty ( $_POST['theDeviceId'] ) ) 
                       ? sanitize_text_field( $_POST['theDeviceId'] ) 
                       : '';
        $syncServiceWithDevice = ( isset( $_POST['syncServiceWithDevice'] ) && $_POST['syncServiceWithDevice'] == '1' )
                                 ? 'sync'
                                 : '';

        if ( empty ( $theDeviceID ) ) {
            return;
        }

        $deviceLabel = get_the_title( $theDeviceID );

        $content .= '<div class="device-booking-row SdisplayNone">';

        $content .= '<div class="device-item-b">';
        $content .= '<label>';
        $content .= $wc_device_label;
        $content .= '<input type="hidden" name="book_deivce_id[]" value="' . esc_attr( $theDeviceID ) . '" />';
        $content .= '<input type="text" disabled name="book_deivce_name[]" value="' . esc_attr( $deviceLabel ) . '" />';
        $content .= '</label>';
        $content .= '</div>'; //Column Ends

        $content .= '<div class="device-item-b">';
        $content .= '<label>';
        $content .= $wc_device_label . ' ' . $wc_device_id_imei_label;
        $content .= '<input type="text" name="book_device_serial_num[]" value="" />';
        $content .= '</label>';
        $content .= '</div>'; //Column Ends
        
        $wc_pin_code_field		= get_option("wc_pin_code_field");

        if($wc_pin_code_field == "on"):
            $content .= '<div class="device-item-b">';
            $content .= '<label>';
            $wc_pin_code_label	  = ( empty( get_option( 'wc_pin_code_label' ) ) ) ? esc_html__( 'Pin Code/Password', 'computer-repair-shop' ) : get_option( 'wc_pin_code_label' );
            $content .= esc_html( $wc_pin_code_label );

            $content .= '<input type="text" name="book_device_pincode[]" value="" />';
            $content .= '</label>';
            $content .= '</div>'; //Column Ends
        endif;

        $content .= '<div class="device-item-b">';
        $content .= '<label>';
        $wc_note_label 	  = ( empty( get_option( 'wc_note_label' ) ) ) ? esc_html__( 'Note', 'computer-repair-shop' ) : get_option( 'wc_note_label' );
        $content .= $wc_device_label . ' ' . $wc_note_label;
        $content .= '<input type="text" name="book_device_note[]" value="" />';
        $content .= '</label>';
        $content .= '</div>'; //Column Ends

        if ( $syncServiceWithDevice == 'sync' ) :
            $content .= '<div class="device-item-b">';
            $content .= '<label>';
            $content .= esc_html__( 'Select Service', 'computer-repair-shop' );
            $content .= wc_post_select_options( 'rep_services' );
            $content .= '</label>';
            $content .= '</div>'; //Column Ends
        endif;

        $content .= '<a href="#" class="delthisdevice wcrb_close">X</a>';
        $content .= '</div><!-- Device Booking Row /-->';

        $values['message'] = $content;
        
        wp_send_json( $values );
        wp_die();
    }
    add_action( 'wp_ajax_rb_add_booking_device_row', 'rb_add_booking_device_row' );
    add_action( 'wp_ajax_nopriv_rb_add_booking_device_row', 'rb_add_booking_device_row' );
endif;