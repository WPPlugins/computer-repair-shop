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
        wcrb_enqueue_assets( 'wc_book_my_service' );

        add_action( 'wp_print_footer_scripts', 'wcrb_intl_tel_input_script' );

        $defaultBrand   = get_option( 'wc_booking_default_brand' );
        $defaultType    = get_option( 'wc_booking_default_type' );
        $defaultDevice  = get_option( 'wc_booking_default_device' );

        $defaultBrand   = ( isset( $_GET['wcrb_selected_brand'] ) && ! empty( $_GET['wcrb_selected_brand'] ) ) ? sanitize_text_field( wp_unslash( $_GET['wcrb_selected_brand'] ) ) : $defaultBrand;
        $defaultType    = ( isset( $_GET['wcrb_selected_type'] ) && ! empty( $_GET['wcrb_selected_type'] ) ) ? sanitize_text_field( wp_unslash( $_GET['wcrb_selected_type'] ) ) : $defaultType;
        $defaultDevice  = ( isset( $_GET['wcrb_selected_device'] ) && ! empty( $_GET['wcrb_selected_device'] ) ) ? sanitize_text_field( wp_unslash( $_GET['wcrb_selected_device'] ) ) : $defaultDevice;

        $content = '';
        $content .= '<div class="wc_rb_mb_wrap"><form method="post" action="" name="wc_rb_device_form">';

        //The Manufactures.
        $wc_device_brand_label = ( empty( get_option( 'wc_device_brand_label' ) ) ) ? esc_html__( 'Manufacture', 'computer-repair-shop' ) : get_option( 'wc_device_brand_label' );
        $content .= '<div class="wc_rb_mb_section wc_rb_mb_manufactures">';
        $content .= '<div class="wc_rb_mb_head"><h2>' . esc_html__( 'Select ', 'computer-repair-shop' ) . esc_html( $wc_device_brand_label ) . '</h2></div>';
        
        $content .= '<div class="wc_rb_mb_body">';
        $content .=  wp_nonce_field( 'wc_computer_repair_mb_nonce', 'wc_rb_mb_device_submit', true, false);
        
        $defaultBrand = ( $defaultBrand == 'All' || empty( $defaultBrand ) ) ? '' : $defaultBrand;
        $content .= '<input type="hidden" name="wcrb_thebrand_iddef" id="wcrb_thebrand_iddef" value="' . esc_attr( $defaultBrand ) . '">';
        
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
         
        $_arguments = array( 'default_brand' => $defaultBrand, 'booking_type' => 'ungrouped', 'visibility' => 'visible' );
        $content .= wcrb_return_taxnomies_for_booking( $taxonomies, $_arguments );

        $content .= '</div><!-- body ends /-->';
        $content .= '</div>';

        //The Devide.
        $wc_device_label = ( empty( get_option( 'wc_device_label' ) ) ) ? esc_html__( 'Device', 'computer-repair-shop' ) : get_option( 'wc_device_label' );
        $content .= '<div class="wc_rb_mb_section wc_rb_mb_device">';

        $content .= '<input name="add_more_device_label" type="hidden" value="' . esc_html__( 'Add another', 'computer-repair-shop' ) . ' ' . esc_html( $wc_device_label ) . '" />';
        $content .= '<input name="select_service_label" type="hidden" value="' . esc_html__( 'Select service', 'computer-repair-shop' ) . '" />';
        $content .= '<input name="enter_device_label_missing_msg" type="hidden" value="' . esc_html__( 'Please enter the name of device or select another device, and remove devices not needed.', 'computer-repair-shop' ) . '" />';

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
    } // wc_list_services
    add_shortcode ( 'wc_book_my_service', 'wc_book_my_service' );
endif;

// Add this new function to filter device brands based on selected device type
if ( ! function_exists( 'wcrb_filter_brands_by_device_type' ) ) : 
    function wcrb_filter_brands_by_device_type( $taxonomies, $wcrb_tax, $selected_device_type = '' ) {
        // If no device type is selected or it's empty, return all taxonomies
        if ( empty( $selected_device_type ) ) {
            return $taxonomies;
        }
        
        // Only filter if we're dealing with device_brand taxonomy
        if ( $wcrb_tax !== 'device_brand' ) {
            return $taxonomies;
        }
        
        // Get posts that have the selected device type
        $post_ids = get_posts( array(
            'post_type'      => 'rep_devices',
            'posts_per_page' => -1,
            'tax_query'      => array(
                array(
                    'taxonomy' => 'device_type',
                    'field'    => 'term_id', // or '' depending on your needs
                    'terms'    => $selected_device_type,
                )
            ),
            'fields' => 'ids'
        ) );
        
        // If no posts found with this device type, return empty array
        if ( empty( $post_ids ) ) {
            return array();
        }
        
        // Get brands from those posts
        $filtered_brands = wp_get_object_terms( $post_ids, 'device_brand', array(
            'hide_empty' => true
        ) );
        
        return ! is_wp_error( $filtered_brands ) ? $filtered_brands : array();
    }
endif;

//grouped, ungrouped, warranty
//array( 'default_brand' => $defaultBrand, 'booking_type' => 'ungrouped', 'visibility' => 'hidden' )
if ( ! function_exists( 'wcrb_return_taxnomies_for_booking' ) ) : 
    function wcrb_return_taxnomies_for_booking( $taxonomies, $_arguments ) {
        if ( ! empty ( $taxonomies ) ) :
            $selected = '';
            $defaultBrand = ( isset( $_arguments['default_brand'] ) ) ? $_arguments['default_brand'] : '';
            $bookingType  = ( isset( $_arguments['booking_type'] ) ) ? $_arguments['booking_type'] : 'ungrouped';

            $_classes = ( isset( $_arguments['visibility'] ) && $_arguments['visibility'] == 'hidden' ) ? 'manufacture_list displayNone' : 'manufacture_list';
            $output = '<ul class="' . esc_attr( $_classes ) . '">';
            foreach( $taxonomies as $category ) {
                $term_meta = get_option( "taxonomy_$category->term_id" );
                $hidefrom = isset( $term_meta['wcrb_disable_in_booking'] ) ? $term_meta['wcrb_disable_in_booking'] : '';

                if ( $hidefrom != 'yes' ) {

                    $selected = ( $category->term_id == $defaultBrand ) ? 'selected' : '';
                    if ( $bookingType == 'grouped' ) {
                        $output .= '<li><a class="' . esc_attr( $selected ) . '" href="#" dt_device_type="thebrand" dt_brand_g_id="'. esc_attr( $category->term_id ) .'" title="' . $category->name . '">';
                    } elseif( $bookingType == 'warranty' ) {
                        $output .= '<li><a class="' . esc_attr( $selected ) . '" href="#" dt_device_type="thebrand" dt_device_warranty="YES" dt_brand_g_id="'. esc_attr( $category->term_id ) .'" title="' . $category->name . '">';
                    } else {
                        $output .= '<li><a class="' . esc_attr( $selected ) . '" href="#" dt_brand_device="thebrand" dt_brand_id="'. esc_attr( $category->term_id ) .'" title="' . $category->name . '">';
                    }
                   
                    $image_id = esc_html( get_term_meta( $category->term_id, 'image_id', true ) );
                    if ( ! empty( $image_id ) ) :
                        $output .= wp_get_attachment_image ( $image_id, 'full' );
                    else: 
                        $output .= '<h3>' . esc_html( $category->name ) . '</h3>';
                    endif;
                    $output .= '</a></li>';
                }
            }

            $wcrb_turn_off_other_device_brands = get_option( 'wcrb_turn_off_other_device_brands' );
            if ( $wcrb_turn_off_other_device_brands != 'on' ) {
                if ( $bookingType == 'grouped' ) {
                    $output .= '<li class="wcrb-other-color"><a class="' . esc_attr( $selected ) . '" href="#" dt_device_type="thebrand" dt_brand_g_id="brand_other" title="' . esc_html__( 'Other', 'computer-repair-shop' ) . '">';
                } elseif ( $bookingType == 'warranty' ) {
                    $output .= '<li class="wcrb-other-color"><a class="' . esc_attr( $selected ) . '" href="#" dt_device_type="thebrand" dt_brand_g_id="brand_other" title="' . esc_html__( 'Other', 'computer-repair-shop' ) . '">';
                } else {
                    $output .= '<li class="wcrb-other-color"><a class="' . esc_attr( $selected ) . '" href="#" dt_brand_device="thebrand" dt_brand_id="brand_other" title="' . esc_html__( 'Other', 'computer-repair-shop' ) . '">';
                }
                $output .= '<h3>' . esc_html__( 'Other', 'computer-repair-shop' ) . '</h3></a></li>';
            }

            $output.='</ul>';
            return $output;
        endif;
    }
endif;

if ( ! function_exists( 'wcrb_get_brands_by_type_callback' ) ) :
    add_action('wp_ajax_wcrb_get_brands_by_type', 'wcrb_get_brands_by_type_callback');
    add_action('wp_ajax_nopriv_wcrb_get_brands_by_type', 'wcrb_get_brands_by_type_callback');

    function wcrb_get_brands_by_type_callback() {
        // Verify nonce for security
        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'wc_computer_repair_mb_nonce' )) :
            wp_die( esc_html__("Something is wrong with your submission!", "computer-repair-shop") );
        endif;

        $device_type_id = isset($_POST['device_type_id']) ? intval($_POST['device_type_id']) : 0;
        $default_brand = isset($_POST['default_brand']) ? intval($_POST['default_brand']) : 0;
        
        // Get all brands first
        $wcrb_tax = 'device_brand';
        $taxonomies = get_terms(array(
            'taxonomy'   => $wcrb_tax,
            'hide_empty' => true
        ));
        
        // If a device type is selected, filter the brands
        if ($device_type_id > 0) {
            // Get the device type term to get its slug
            $device_type_term = get_term($device_type_id, 'device_type');
            if (!is_wp_error($device_type_term) && $device_type_term) {
                $taxonomies = wcrb_filter_brands_by_device_type($taxonomies, $wcrb_tax, $device_type_term->term_id);
            }
        }
        
        // Prepare arguments for the existing function
        $_arguments = array(
            'default_brand' => $default_brand,
            'booking_type' => 'grouped',
            'visibility' => 'visible' // Not hidden since we're updating the visible list
        );
        
        // Use your existing function to generate the HTML
        $html_output = wcrb_return_taxnomies_for_booking($taxonomies, $_arguments);
        
        wp_send_json_success(array(
            'html' => $html_output,
            'count' => is_array($taxonomies) ? count($taxonomies) : 0
        ));
    }
endif; //End wcrb_get_brands_by_type_callback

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
            $theTypeId = '';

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
                    'orderby'       => 'title',
                    'meta_query' => array(
                                    'relation' => 'OR',
                                        array(
                                            'key'     => '_disable_in_booking_form',
                                            'value'   => 'yes',
                                            'compare' => '!=',
                                        ),
                                        array(
                                            'key'     => '_disable_in_booking_form',
                                            'compare' => 'NOT EXISTS',
                                        ),
                                    ),
                    'order'         => 'ASC',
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
                    'orderby'       => 'title',
                    'meta_query' => array(
                                    'relation' => 'OR',
                                        array(
                                            'key'     => '_disable_in_booking_form',
                                            'value'   => 'yes',
                                            'compare' => '!=',
                                        ),
                                        array(
                                            'key'     => '_disable_in_booking_form',
                                            'compare' => 'NOT EXISTS',
                                        ),
                                    ),
                    'order'         => 'ASC',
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
                $wcrb_turn_off_other_device_brands = get_option( 'wcrb_turn_off_other_device_brands' );
                if ( $wcrb_turn_off_other_device_brands != 'on' ) {
                    $post_output .= '<li class="wcrb-other-color">';
                    if ( $grouped == 'NO' ) {
                        $post_output .= '<a href="#" dt_device_id="load_other_device" dt_device_brand_id="'. esc_attr( $theBrandId ) .'" dt_device_type_id="'. esc_attr( $theTypeId ) .'" title="' . esc_html__( 'Other', 'computer-repair-shop' ) . '">';
                    } else {
                        $post_output .= '<a href="#" dt_device_g_id="load_other_device" dt_device_brand_id="'. esc_attr( $theBrandId ) .'" dt_device_type_id="'. esc_attr( $theTypeId ) .'" title="' . esc_html__( 'Other', 'computer-repair-shop' ) . '">';
                    }
                    $post_output .= esc_html__( 'Other', 'computer-repair-shop' ) . '</a></li>';
                }
                $post_output .= '</ul>';

                $values['message'] = $post_output;
            else:
                $wcrb_turn_off_other_device_brands = get_option( 'wcrb_turn_off_other_device_brands' );
                if ( $wcrb_turn_off_other_device_brands != 'on' ) {
                    $values['message'] = 'load_other_device';
                } else {
                    $values['message'] = esc_html__("We haven't found any device with your given brand! please contact us.", "computer-repair-shop");
                }
                if ( isset( $_POST['theBrandId'] ) && $_POST['theBrandId'] == 'brand_other' ) {
                    $values['message'] = 'load_other_device';
                }
            endif;
				 
            wp_reset_postdata();
        endif;

        wp_send_json($values);
        wp_die();
    }
    add_action( 'wp_ajax_wc_rb_mb_update_devices', 'wc_rb_mb_update_devices' );
    add_action( 'wp_ajax_nopriv_wc_rb_mb_update_devices', 'wc_rb_mb_update_devices' );
endif;

if( ! function_exists( 'wc_rb_submit_booking_form' ) ):
    function wc_rb_submit_booking_form() { 
        global $wpdb, $WCRB_EMAILS, $WCRB_DEVICE_SERVICES, $WCRB_MANAGE_DEVICES;

        $computer_repair_items      = $wpdb->prefix.'wc_cr_order_items';
        $computer_repair_items_meta = $wpdb->prefix.'wc_cr_order_itemmeta';

        $wcrb_turn_off_captcha = get_option( 'wcrb_turn_off_captcha' );
        $using_captcha = ( $wcrb_turn_off_captcha != 'on' ) ? true : false;

        $_form_type = ( isset( $_POST['form_type'] ) ) ? sanitize_text_field( $_POST['form_type'] ) : '';

        // Initial validation (captcha, nonce, form type)
        if ( $_form_type != "wc_rb_booking_form" ) {
            wp_send_json( array( 'success' => 'NO', 'message' => esc_html__("Something is wrong with your submission!", "computer-repair-shop") . 'ERR3' ) );
            return;
        } elseif ( $using_captcha && ! repairbuddy_verify_captcha_on_submit() ) {
            wp_send_json( array( 'success' => 'NO', 'message' => esc_html__("Something is wrong with your submission!", "computer-repair-shop") . 'ERR1' ) );
            return;
        } elseif ( ! isset( $_POST['wc_rb_mb_device_submit'] ) || ! wp_verify_nonce( $_POST['wc_rb_mb_device_submit'], 'wc_computer_repair_mb_nonce' ) ) {
            wp_send_json( array( 'success' => 'NO', 'message' => esc_html__("Something is wrong with your submission!", "computer-repair-shop") . 'ERR2' ) );
            return;
        }

        // Store validation if enabled
        $store_exists = ( isset( $_POST["store_exists"] ) && ! empty( $_POST["store_exists"] ) ) ? sanitize_text_field( $_POST["store_exists"] ) : '';
        if ( $store_exists == 'yes' ) {
            $wc_rb_ms_select_store = ( isset( $_POST["wc_rb_ms_select_store"] ) && ! empty( $_POST["wc_rb_ms_select_store"] ) ) ? sanitize_text_field( $_POST["wc_rb_ms_select_store"] ) : '';
            if ( empty( $wc_rb_ms_select_store ) ) {
                wp_send_json( array( 'success' => 'NO', 'message' => esc_html__("Please select a store.", "computer-repair-shop") ) );
                return;
            }
        }

        // Job details validation
        $job_details = ( isset( $_POST["jobDetails"] ) && ! empty( $_POST["jobDetails"] ) ) ? sanitize_textarea_field( $_POST["jobDetails"] ) : '';
        if ( empty( $job_details ) ) {
            wp_send_json( array( 'success' => 'NO', 'message' => esc_html__("Please enter job details.", "computer-repair-shop") ) );
            return;
        }

        // ============================================
        // CUSTOMER HANDLING - USING NEW MANAGER
        // ============================================
        $customer_manager = WCRB_CUSTOMERS_MANAGEMENT::getInstance();

        // Guest booking with an e-mail that already has an account: the booking is
        // filed, but the saved profile is deliberately left untouched. Remember that
        // so the confirmation can say so.
        $wcrb_existing_account_untouched = false;
        if ( ! is_user_logged_in() ) {
            $wcrb_posted_email = isset( $_POST['userEmail'] ) ? sanitize_email( $_POST['userEmail'] ) : '';
            if ( $wcrb_posted_email && is_email( $wcrb_posted_email ) && email_exists( $wcrb_posted_email ) ) {
                $wcrb_existing_account_untouched = true;
            }
        }

        $theUserId = $customer_manager->create_or_update_customer( $_POST );

        if ( is_wp_error( $theUserId ) ) {
            wp_send_json( array( 'success' => 'NO', 'message' => $theUserId->get_error_message() ) );
            return;
        }

        // ============================================
        // JOB CREATION (unchanged from original except using $theUserId)
        // ============================================
        $wc_prices_inclu_exclu = get_option( 'wc_prices_inclu_exclu' );
        $wc_prices_inclu_exclu = ( $wc_prices_inclu_exclu == 'inclusive' || $wc_prices_inclu_exclu == 'exclusive' ) ? $wc_prices_inclu_exclu : 'exclusive';

        // Generate unique case number
        $case_number = wc_generate_random_case_num();
        while( post_exists( $case_number ) !== 0 ) {
            $case_number = wc_generate_random_case_num();
        }

        $order_status = "quote";
        $customer_id  = $theUserId;

        $post_data = array(
            'post_status' => 'draft',
            'post_type'   => wcrb_return_booking_post_type(),
        );

        $post_id = wp_insert_post( $post_data );

        // Get pickup date (creation date)
        $pickup_date = isset( $post_data['post_date'] ) ? $post_data['post_date'] : current_time('mysql');
        $pickup_date_formatted = wp_date( 'Y-m-d', strtotime( $pickup_date ) );

        update_post_meta( $post_id, '_wc_prices_inclu_exclu', $wc_prices_inclu_exclu );
        update_post_meta( $post_id, '_case_number', $case_number );
        update_post_meta( $post_id, '_customer', $customer_id );
        update_post_meta( $post_id, '_case_detail', $job_details );
        update_post_meta( $post_id, '_wc_order_status', $order_status );
        update_post_meta( $post_id, '_pickup_date', $pickup_date_formatted );

        // Job type (warranty claim or regular job)
        $booking_type = 'job';
        if ( isset( $_POST['wcrb_booking_type'] ) && ! empty( $_POST['wcrb_booking_type'] ) ) {
            $booking_type = 'claim';
        }
        update_post_meta( $post_id, '_wcrb_order_type_select', $booking_type );

        if ( isset( $wc_rb_ms_select_store ) && ! empty( $wc_rb_ms_select_store ) ) {
            update_post_meta( $post_id, '_store_id', $wc_rb_ms_select_store );
        }

        $order_status_label = wc_return_status_name( $order_status );
        update_post_meta( $post_id, '_wc_order_status_label', $order_status_label );

        // Customer name for label (we can get from POST as fallback, but manager might have stored it)
        $first_name = ( isset( $_POST["firstName"] ) ) ? sanitize_text_field( $_POST["firstName"] ) : '';
        $last_name  = ( isset( $_POST["lastName"] ) ) ? sanitize_text_field( $_POST["lastName"] ) : '';
        $insert_user = trim( $first_name . ' ' . $last_name );
        if ( empty( $insert_user ) ) {
            // Fallback: get user data
            $user_info = get_userdata( $customer_id );
            $insert_user = $user_info->display_name;
        }
        update_post_meta( $post_id, '_customer_label', $insert_user );

        // Tax settings
        $wc_use_taxes  = get_option( "wc_use_taxes" );
        $wc_primary_tax = get_option( "wc_primary_tax" );

        // ============================================
        // DEVICES AND SERVICES PROCESSING (unchanged)
        // ============================================
        if ( isset( $_POST['wcrb_thedevice_id'] ) && ! empty( $_POST['wcrb_thedevice_id'] ) ) {
            $body_arr = $WCRB_MANAGE_DEVICES->return_extra_devices_fields( 'body', '', '' );
            $array_devices = array();
            $theDeviceID = sanitize_text_field( $_POST['wcrb_thedevice_id'] );

            if ( isset( $_POST["data_identifier"] ) && ! empty( $_POST["data_identifier"] ) ) {
                for ( $i = 0; $i < count( $_POST["data_identifier"] ); $i++ ) {
                    $device_post_id_h   = ( isset( $_POST["book_deivce_id"][$i] ) ) ? sanitize_text_field( $_POST["book_deivce_id"][$i] ) : '';
                    $device_serial_id_h = ( isset( $_POST["book_device_serial_num"][$i] ) ) ? sanitize_text_field( $_POST["book_device_serial_num"][$i] ) : '';
                    $device_login_h     = ( isset( $_POST["book_device_pincode"][$i] ) ) ? sanitize_text_field( $_POST["book_device_pincode"][$i] ) : '';
                    $device_note_h      = ( isset( $_POST["book_device_note"][$i] ) ) ? sanitize_text_field( $_POST["book_device_note"][$i] ) : '';
                    $device_identifier  = ( isset( $_POST["data_identifier"][$i] ) ) ? sanitize_text_field( $_POST["data_identifier"][$i] ) : '';

                    // Handle "other" device creation
                    if ( empty( $device_post_id_h ) && isset( $_POST['book_deivce_name_other'][$i] ) && ! empty( $_POST['book_deivce_name_other'][$i] ) && $_POST['book_deivce_name_other'][$i] != 'NOT_TO_USE' ) {
                        $new_device_name  = sanitize_text_field( $_POST['book_deivce_name_other'][$i] );
                        $new_device_brand = isset( $_POST['book_device_other_brand'][$i] ) ? sanitize_text_field( $_POST['book_device_other_brand'][$i] ) : '';
                        $new_device_type  = isset( $_POST['book_device_other_type'][$i] ) ? sanitize_text_field( $_POST['book_device_other_type'][$i] ) : '';

                        $device_post_id_h = wcrb_add_other_device_return_id( $new_device_name, $new_device_brand, $new_device_type );
                    }

                    if ( ! empty( $device_post_id_h ) ) {
                        $device_array = array(
                            "device_post_id" => $device_post_id_h,
                            "device_id"      => $device_serial_id_h,
                            "device_login"   => $device_login_h,
                            "device_note"    => $device_note_h,
                        );

                        if ( is_array( $body_arr ) ) {
                            foreach ( $body_arr as $body_item ) {
                                $device_array[ $body_item ] = isset( $_POST[ $body_item . '_html' ][ $i ] ) ? sanitize_text_field( $_POST[ $body_item . '_html' ][ $i ] ) : '';
                            }
                        }

                        // Keep the customer's saved device record complete, including extras.
                        $wcrb_device_extras = array();
                        if ( is_array( $body_arr ) ) {
                            foreach ( $body_arr as $body_item ) {
                                $wcrb_device_extras[ $body_item ] = isset( $device_array[ $body_item ] ) ? $device_array[ $body_item ] : '';
                            }
                        }

                        $WCRB_MANAGE_DEVICES->add_customer_device( $device_post_id_h, $device_serial_id_h, $device_login_h, $customer_id, $wcrb_device_extras, $device_note_h );

                        $array_devices[] = $device_array;
                    }

                    // Add service for this device (if selected)
                    $service_field = "wc_rb_select_service_" . esc_attr( $device_identifier );
                    if ( isset( $_POST[ $service_field ] ) ) {
                        $wc_service_id = sanitize_text_field( $_POST[ $service_field ] );

                        if ( $wc_service_id == 'other_service' ) {
                            $wc_extra_name = isset( $_POST[ "wcrb_other_service_input_" . esc_attr( $device_identifier ) ] ) ? sanitize_text_field( $_POST[ "wcrb_other_service_input_" . esc_attr( $device_identifier ) ] ) : 'Other';

                            $process_extra_array = array(
                                "wc_extra_code"          => '',
                                "wc_extra_qty"           => '1',
                                "wc_extra_price"         => 0,
                                "wc_extra_name"          => $wc_extra_name,
                                "wc_extra_device"        => $device_post_id_h,
                                "wc_extra_device_serial" => $device_serial_id_h
                            );

                            $insert_query = "INSERT INTO `{$computer_repair_items}` VALUES(NULL, %s, 'extras', %s)";
                            /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
                            $wpdb->query( $wpdb->prepare( $insert_query, $wc_extra_name, $post_id ) );
                            $order_item_id = $wpdb->insert_id;

                            foreach ( $process_extra_array as $key => $value ) {
                                $extra_insert_query = "INSERT INTO `{$computer_repair_items_meta}` VALUES(NULL, %s, %s, %s)";
                                /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
                                $wpdb->query( $wpdb->prepare( $extra_insert_query, $order_item_id, $key, $value ) );
                            }
                        } else {
                            $wc_service_id   = intval( $wc_service_id );
                            $wc_service_name = get_the_title( $wc_service_id );
                            $wc_service_price = get_post_meta( $wc_service_id, '_cost', true );

                            if ( ! empty( $device_post_id_h ) ) {
                                $device_price = $WCRB_DEVICE_SERVICES->get_price_by_device_for_service( $device_post_id_h, $wc_service_id );
                                if ( ! empty( $device_price ) ) {
                                    $wc_service_price = $device_price;
                                }
                            }

                            $wc_service_qty   = '1';
                            $wc_service_code  = get_post_meta( $wc_service_id, '_service_code', true );
                            $wc_special_tax   = get_post_meta( $wc_service_id, '_wc_use_tax', true );

                            $wc_service_tax_value = empty( $wc_special_tax ) ? $wc_primary_tax : $wc_special_tax;

                            $process_service_array = array(
                                "wc_service_code"          => $wc_service_code,
                                "wc_service_id"            => $wc_service_id,
                                "wc_service_qty"           => $wc_service_qty,
                                "wc_service_price"         => $wc_service_price,
                                "wc_service_device"        => $device_post_id_h,
                                "wc_service_device_serial" => $device_serial_id_h
                            );

                            if ( $wc_use_taxes == 'on' ) {
                                $tax_rate = wc_return_tax_rate( $wc_service_tax_value );
                                $process_service_array["wc_service_tax"] = $tax_rate;
                            }

                            $insert_query = "INSERT INTO `{$computer_repair_items}` VALUES(NULL, %s, 'services', %s)";
                            /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
                            $wpdb->query( $wpdb->prepare( $insert_query, $wc_service_name, $post_id ) );
                            $order_item_id = $wpdb->insert_id;

                            foreach ( $process_service_array as $key => $value ) {
                                $service_insert_query = "INSERT INTO `{$computer_repair_items_meta}` VALUES(NULL, %s, %s, %s)";
                                /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
                                $wpdb->query( $wpdb->prepare( $service_insert_query, $order_item_id, $key, $value ) );
                            }
                        }
                    }
                }
            } else {
                // No multiple devices? This case might not occur; keep for compatibility
                $array_devices[] = array(
                    "device_post_id" => $theDeviceID,
                    "device_id"      => '',
                    "device_login"   => '',
                    "device_note"    => '',
                );
            }
            update_post_meta( $post_id, '_wc_device_data', $array_devices );
        }

        // Attachments handling (unchanged)
        if ( isset( $_POST["repairBuddAttachment_file"] ) && ! empty( $_POST["repairBuddAttachment_file"] ) ) {
            $attachments = $_POST["repairBuddAttachment_file"];
            foreach ( $attachments as $attachment ) {
                $attachment = sanitize_url( $attachment );

                $arguments = array(
                    'label'       => esc_html__( 'Attached Receipt', 'computer-repair-shop' ),
                    'details'     => $attachment,
                    'visibility'  => 'public',
                    'type'        => 'file',
                    'description' => esc_html__( 'File attachment by customer', 'computer-repair-shop' ),
                );
                wc_job_extra_items_add( $arguments, $post_id );
            }
        }

        // Purchase date handling: only a real calendar date is accepted, stored as Y-m-d.
        if ( isset( $_POST['dateOfPurchase'] ) && ! empty( $_POST['dateOfPurchase'] ) ) {
            $purchase_date_raw = trim( sanitize_text_field( wp_unslash( $_POST['dateOfPurchase'] ) ) );
            $purchase_date     = '';

            // Accept the formats a date picker or a typed date can produce; anything
            // else (including markup) is rejected rather than stored.
            $purchase_date_formats = array( 'Y-m-d', 'Y/m/d', 'd/m/Y', 'm/d/Y' );
            foreach ( $purchase_date_formats as $purchase_date_format ) {
                $purchase_date_obj = DateTime::createFromFormat( '!' . $purchase_date_format, $purchase_date_raw );
                if ( $purchase_date_obj && $purchase_date_obj->format( $purchase_date_format ) === $purchase_date_raw ) {
                    $purchase_date = $purchase_date_obj->format( 'Y-m-d' );
                    break;
                }
            }

            if ( '' !== $purchase_date ) {
                $arguments = array(
                    'label'       => esc_html__( 'Purchase Date', 'computer-repair-shop' ),
                    'details'     => $purchase_date,
                    'visibility'  => 'public',
                    'type'        => 'date_of_purchase',
                    'description' => esc_html__( 'Declared date of purchase', 'computer-repair-shop' ),
                );
                wc_job_extra_items_add( $arguments, $post_id );
            }
        }

        // Update post title with case number
        wp_update_post( array(
            'ID'         => $post_id,
            'post_title' => $case_number,
        ) );

        // Prepare success message
        $message = esc_html__( "We have received your quote request we would get back to you asap! Thanks. Refresh the page to book more devices. ", "computer-repair-shop" );
        $message .= '<br>' . sprintf( /* translators: %s: case number label from Settings */ esc_html__( "Your %s is ", "computer-repair-shop" ), wcrb_get_label( 'casenumber', 'none' ) ) . ' { ' . esc_html( $case_number ) . ' } ';

        // Existing account, guest caller: explain why nothing on the account changed.
        // Returned separately so the front-end renders it as its own notice.
        $wcrb_customer_account_notice = '';
        if ( ! empty( $wcrb_existing_account_untouched ) ) {
            $wcrb_account_page_id = get_option( 'wc_rb_my_account_page_id' );
            $wcrb_login_url = ( ! empty( $wcrb_account_page_id ) && (int) $wcrb_account_page_id > 0 )
                ? get_permalink( (int) $wcrb_account_page_id )
                : wp_login_url();

            $wcrb_customer_account_notice = '<strong>' . esc_html__( 'Already a customer?', 'computer-repair-shop' ) . '</strong><br>' . esc_html__( 'An account already exists with this email address. Your booking is confirmed, but we did not change the details saved to that account because you were not logged in.', 'computer-repair-shop' ) . ' <a href="' . esc_url( $wcrb_login_url ) . '">' . esc_html__( 'Log in to update your details', 'computer-repair-shop' ) . '</a>.';
        }

        // Send emails
        $computer_repair_email = wcrb_admin_email( '' );
        $WCRB_EMAILS->booking_email_to_administrator( $post_id, $computer_repair_email );

        $user_email = isset( $_POST['userEmail'] ) ? sanitize_email( $_POST['userEmail'] ) : '';
        if ( ! empty( $user_email ) ) {
            $WCRB_EMAILS->booking_email_to_customer( $post_id, $user_email );
        }

        // Return response in the old format
        wp_send_json( array(
            'success' => 'YES',
            'message' => $message,
            'account_notice' => $wcrb_customer_account_notice,
        ) );

        wp_die();
    }
    add_action( 'wp_ajax_wc_rb_submit_booking_form', 'wc_rb_submit_booking_form' );
    add_action( 'wp_ajax_nopriv_wc_rb_submit_booking_form', 'wc_rb_submit_booking_form' );
endif;

if ( ! function_exists( 'rb_add_booking_device_row' ) ) :
    function rb_add_booking_device_row() {
        global $WCRB_MANAGE_DEVICES;

        // 1. Verify nonce – required for all requests (authenticated or not)
        if ( ! isset( $_POST['theNonce'] ) || ! wp_verify_nonce( $_POST['theNonce'], 'wc_computer_repair_mb_nonce' ) ) {
            $values['message'] = esc_html__( "Something is wrong with your submission!", "computer-repair-shop" ) . 'ERR2';
            $values['success'] = "NO";
            wp_send_json( $values );
            wp_die();
        }

        $wc_device_label         = ( empty( get_option( 'wc_device_label' ) ) ) ? esc_html__( 'Device', 'computer-repair-shop' ) : get_option( 'wc_device_label' );
        $wc_device_id_imei_label = ( empty( get_option( 'wc_device_id_imei_label' ) ) ) ? esc_html__( 'ID/IMEI', 'computer-repair-shop' ) : get_option( 'wc_device_id_imei_label' );

        $theDeviceID = ( isset( $_POST['theDeviceId'] ) && ! empty( $_POST['theDeviceId'] ) ) 
                       ? sanitize_text_field( $_POST['theDeviceId'] ) 
                       : '';

        if ( empty( $theDeviceID ) ) {
            return; // or wp_die() depending on desired behaviour
        }

        // Special case: "load_other_device" is a custom input, not a saved post
        if ( $theDeviceID === 'load_other_device' ) {
            $deviceLabel = '';
        } else {
            // Check if the post exists and get its status
            $post_status = get_post_status( $theDeviceID );
            if ( ! $post_status ) {
                // Post does not exist
                return;
            }

            if ( $post_status !== 'publish' ) {
                // Otherwise, simply reject:
                return;
            }
            $deviceLabel = get_the_title( $theDeviceID );
        }

        // ... rest of your function unchanged ...
        $uniquerowID = uniqid( (string) wp_rand() );

        // Build the HTML output (same as before)
        $content = '<div class="device-booking-row SdisplayNone">';

        $content .= '<div class="device-item-b">';
        $content .= '<label>';
        $content .= $wc_device_label;

        if ( $theDeviceID == 'load_other_device' ) {
            $content .= '<input type="hidden" name="book_deivce_id[]" value="" />';
            $content .= '<input type="hidden" name="book_deivce_name[]" value="" />';
            
            $content .= '<input type="text" data-identifier="'. esc_attr( $uniquerowID ) .'" name="book_deivce_name_other[]" value="' . esc_attr( $deviceLabel ) . '" />';
            $content .= ( isset( $_POST['type_id'] ) && ! empty( $_POST['type_id'] ) ) ? '<input type="hidden" name="book_device_other_type[]" value="'. esc_html( sanitize_text_field( $_POST['type_id'] ) ) .'" />' : '<input type="hidden" name="book_device_other_type[]" value="" />';
            $content .= ( isset( $_POST['brand_id'] ) && ! empty( $_POST['brand_id'] ) ) ? '<input type="hidden" name="book_device_other_brand[]" value="'. esc_html( sanitize_text_field( $_POST['brand_id'] ) ) .'" />' : '<input type="hidden" name="book_device_other_brand[]" value="" />';
        } else {
            $content .= '<input type="hidden" name="book_deivce_id[]" value="' . esc_attr( $theDeviceID ) . '" />';
            $content .= '<input type="text" disabled name="book_deivce_name[]" value="' . esc_attr( $deviceLabel ) . '" />';

            $content .= '<input type="hidden" name="book_deivce_name_other[]" value="NOT_TO_USE" />';
            $content .= '<input type="hidden" name="book_device_other_type[]" value="" />';
            $content .= '<input type="hidden" name="book_device_other_brand[]" value="" />';
        }
        $content .= '</label>';
        $content .= '</div>'; //Column Ends

        $wcrb_turn_off_idimei_booking = get_option( 'wcrb_turn_off_idimei_booking' );
        
        $serial_number = ( isset( $_POST['serial_number'] ) && ! empty( $_POST['serial_number'] ) ) ? sanitize_text_field( $_POST['serial_number'] ) : '';
        if ( $wcrb_turn_off_idimei_booking != 'on' ) {
            $content .= '<div class="device-item-b">';
            $content .= '<label>';
            $content .= $wc_device_label . ' ' . $wc_device_id_imei_label;
            $content .= '<input type="text" data-identifier="'. esc_attr( $uniquerowID ) .'" name="book_device_serial_num[]" value="'. esc_html( $serial_number ) .'" />';
            $content .= '</label>';
            $content .= '</div>'; //Column Ends
        } else {
            $content .= '<input type="hidden" data-identifier="'. esc_attr( $uniquerowID ) .'" name="book_device_serial_num[]" value="'. esc_html( $serial_number ) .'" />';
        }
        
        $wc_pin_code_field		= get_option("wc_pin_code_field");

        $pincode = ( isset( $_POST['pincode'] ) && ! empty( $_POST['pincode'] ) ) ? sanitize_text_field( $_POST['pincode'] ) : '';
        if($wc_pin_code_field == "on"):
            $content .= '<div class="device-item-b">';
            $content .= '<label>';
            $wc_pin_code_label	  = ( empty( get_option( 'wc_pin_code_label' ) ) ) ? esc_html__( 'Pin Code/Password', 'computer-repair-shop' ) : get_option( 'wc_pin_code_label' );
            $content .= esc_html( $wc_pin_code_label );

            $content .= '<input type="text" name="book_device_pincode[]" value="'. esc_html( $pincode ) .'" />';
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

        $content .= $WCRB_MANAGE_DEVICES->return_extra_device_input_fields( 'frontend' );

        $content .= '<input type="hidden" name="data_identifier[]" value="'. esc_attr( $uniquerowID ) .'" />';
        $content .= '<a href="#" class="delthisdevice wcrb_close" data-identifier="'. esc_attr( $uniquerowID ) .'">X</a>';
        $content .= '</div><!-- Device Booking Row /-->';

        $values['identifier'] = esc_attr( $uniquerowID );
        $values['message'] = $content;
        
        wp_send_json( $values );
        wp_die();
    }
    add_action( 'wp_ajax_rb_add_booking_device_row', 'rb_add_booking_device_row' );
    add_action( 'wp_ajax_nopriv_rb_add_booking_device_row', 'rb_add_booking_device_row' );
endif;

if ( ! function_exists( 'wcrb_return_services_section' ) ) :
    function wcrb_return_services_section() {
        $values = array( 'message' => '', 'success' => 'NO' );

        $theID         = ( isset( $_POST['identifier'] ) && ! empty( $_POST['identifier'] ) ) ? sanitize_text_field( $_POST['identifier'] ) : '';
        $MtheDeviceId  = ( isset( $_POST['theDeviceId'] ) && ! empty( $_POST['theDeviceId'] ) ) ? sanitize_text_field( $_POST['theDeviceId'] ) : '';
        $device_title  = ( $MtheDeviceId == 'load_other_device' ) ? ' <span class="wcrb_booking_device_label">()</span>' : ' <span class="wcrb_booking_device_label">('. esc_html( get_the_title( $MtheDeviceId ) ) .')</span>';
        $displayClass  = ( $MtheDeviceId == 'load_other_device' ) ? ' displayNone' : '';

        if (!isset( $_POST['theBrandNonce'] ) 
            || ! wp_verify_nonce( $_POST['theBrandNonce'], 'wc_computer_repair_mb_nonce' )) :
                $values['message'] = esc_html__("Something is wrong with your submission!", "computer-repair-shop");
                $values['success'] = "YES";
        else:
            $content = '<div id="'. esc_attr( $theID ) .'" class="wc_rb_mb_section wc_rb_mb_services'. esc_attr( $displayClass ) .'">';
            $content .= '<div class="wc_rb_mb_head"><h2>' . esc_html__( 'Select Services', 'computer-repair-shop' ) . $device_title . ' <span class="wcrb_booking_device_serial"></span></h2></div>';
            
            $content .= '<div class="wc_rb_mb_body text-center service-message">';
            $content .= wc_rb_update_services_list( $MtheDeviceId, $theID );
            $content .= '</div><!-- body ends /-->';

            $content .= '</div>';
        endif;

        $values['message'] = $content;

        wp_send_json( $values );
        wp_die();
    }
    add_action( 'wp_ajax_wcrb_return_services_section', 'wcrb_return_services_section' );
    add_action( 'wp_ajax_nopriv_wcrb_return_services_section', 'wcrb_return_services_section' );
endif;

if( ! function_exists( 'wc_rb_update_services_list' ) ):
    function wc_rb_update_services_list( $MtheDeviceId, $identifier ) { 
        $post_output = '';
        
        if ( empty( $MtheDeviceId ) ) {
            return;
        }

        $theTypeId   = ( $MtheDeviceId == 'load_other_device' ) ? '' : wcrb_return_device_terms( $MtheDeviceId, 'device_type' );
        $theBrandId  = ( $MtheDeviceId == 'load_other_device' ) ? '' : wcrb_return_device_terms( $MtheDeviceId, 'device_brand' );

        $post_query = array(
                            'posts_per_page' => -1,
                            'post_status'   => 'publish',
                            'post_type'      => 'rep_services',
        );
        $the_post = new WP_Query( $post_query );
        
        $post_output = '<ul class="manufacture_list wc_service_radio">';

        if( $the_post->have_posts() ) : 
            while( $the_post->have_posts() ): 
                $the_post->the_post();
                $service_id   = get_the_ID();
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
                    $post_output .= '<span class="theServiceTitle">' . get_the_title() . '<br>';
                    $post_output .= ( ! empty( $timeRequired ) ) ? esc_html__( 'Time Required:', 'computer-repair-shop' ) . ' ' . esc_html( $timeRequired ) . '</span>' : '</span>';
                    $post_output .= ( $wcrb_turn_off_service_price != 'on' && ! empty( $thePrice ) ) ? $wcrb_turn_off_service_price . '<span class="theServicePrice">' . esc_html( wc_cr_currency_format( $thePrice ) ) . '</span>' : '<span></span>';
                    $post_output .= '</label></li>';
                endif;
            endwhile;
        endif;
        $wcrb_turn_off_other_service = get_option( 'wcrb_turn_off_other_service' );
   		if ( $wcrb_turn_off_other_service != 'on' ) {
            //Other Service
            $thePrice = 0.00;
            $post_output .= '<li class="wcrb_otherservice_holder"><label>';
            $post_output .= '<span class="radioHolder"><input type="radio" class="wcrb_select_service_radio" name="wc_rb_select_service_'. esc_attr( $identifier ) .'" value="other_service"></span>';
            $post_output .= '<span class="theServiceTitle">' . esc_html__( 'Other Service', 'computer-repair-shop' ) . '<br>';
            $post_output .= '</span>';
            $post_output .= '<input type="text" class="wcrb_other_service_input" name="wcrb_other_service_input_' . esc_attr( $identifier ) . '" value="" placeholder="'. esc_html__( 'Describe service you need', 'computer-repair-shop' ) .'" />';
            $post_output .= '</label></li>';
            //Other Service
        }
        $post_output .= '</ul>';
            
        wp_reset_postdata();

        return $post_output;
    }
endif;