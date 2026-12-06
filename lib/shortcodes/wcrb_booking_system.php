<?php
/**
 * The file contains the functions related to Shortcode Pages
 * wcrb_booking_system
 * Help setup pages to they can be used in notifications and other items
 *
 * @package computer-repair-shop
 * @version 3.7961
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'wcrb_booking_system' ) ) {
    function wcrb_booking_system( $atts = array(), $content = null, $tag = '' ) {
        wcrb_enqueue_assets( 'wcrb_booking_system' );

        add_action( 'wp_print_footer_scripts', 'wcrb_intl_tel_input_script' );

        wp_enqueue_editor();

        // Default shortcode attributes
        $default_atts = array(
            'hidetypes'                  => 'NO',
            'hidebrands'                 => 'NO',
            'hidedevices'                => 'NO',
            'selectedtype'               => '',
            'selectedbrand'              => '',
            'selecteddevice'             => '',
            'selectedservice'            => '',
            'selectedtechnician_id'      => '',
            'show_popular'               => 'YES',
            'groupedservices'            => 'YES',
            'hide_search'                => 'NO',
            'wcrb_book_warranty'         => 'NO',
            'wcrb_warranty_label'        => esc_html__( 'Warranty Claim', 'computer-repair-shop' ),
            'search_input_label'         => '',
            'search_section_heading'       => '',
            'search_section_description'   => '',
            'enter_device_details_label'   => '', 
        );

        // Parse shortcode attributes with defaults
        $atts = shortcode_atts( $default_atts, $atts, $tag );
        
        // Sanitize attributes
        $atts = array_map( 'sanitize_text_field', $atts );

        $_hidebrands       = strtoupper($atts['hidebrands']);
        $_hidetypes        = strtoupper($atts['hidetypes']);
        $_hidedevices      = strtoupper($atts['hidedevices']);

        $_search_input_label         = $atts['search_input_label'];
        $_search_section_heading     = $atts['search_section_heading'];
        $_search_section_description = $atts['search_section_description'];
        $_enter_device_details_label = $atts['enter_device_details_label'];
        $_selected_technician        = $atts['selectedtechnician_id'];

        $_selectedtype     = $atts['selectedtype'];
        $_selectedbrand    = $atts['selectedbrand'];
        $_selectedevice    = $atts['selecteddevice'];
        $_selectedservice  = $atts['selectedservice'];
        $_groupedservices  = strtoupper($atts['groupedservices']);

        $_show_popular     = strtoupper($atts['show_popular']);
        $_hide_search      = strtoupper($atts['hide_search']);

        $defaultBrand      = get_option( 'wc_booking_default_brand' );
        $defaultType       = get_option( 'wc_booking_default_type' );
        $defaultDevice     = get_option( 'wc_booking_default_device' );

        $_defaultBrand             = ( isset( $_GET['wcrb_selected_brand'] ) && ! empty( $_GET['wcrb_selected_brand'] ) ) ? sanitize_text_field( wp_unslash( $_GET['wcrb_selected_brand'] ) ) : $_selectedbrand;
        $_defaultType              = ( isset( $_GET['wcrb_selected_type'] ) && ! empty( $_GET['wcrb_selected_type'] ) ) ? sanitize_text_field( wp_unslash( $_GET['wcrb_selected_type'] ) ) : $_selectedtype;
        $_defaultDevice            = ( isset( $_GET['wcrb_selected_device'] ) && ! empty( $_GET['wcrb_selected_device'] ) ) ? sanitize_text_field( wp_unslash( $_GET['wcrb_selected_device'] ) ) : $_selectedevice;
        $_defaultservice           = ( isset( $_GET['wcrb_selected_service'] ) && ! empty( $_GET['wcrb_selected_service'] ) ) ? sanitize_text_field( wp_unslash( $_GET['wcrb_selected_service'] ) ) : $_selectedservice;

        $_selectedtype             = ( empty( $_defaultType ) ) ? $defaultType     : $_defaultType;
        $_selectedbrand            = ( empty( $_defaultBrand ) ) ? $defaultBrand   : $_defaultBrand;
        $_selectedevice            = ( empty( $_defaultDevice ) ) ? $defaultDevice : $_defaultDevice;
        $_selectedservice          = ( empty( $_defaultservice ) ) ? '' : $_defaultservice;

        $_note_label 			   = ( empty( get_option( 'wc_note_label' ) ) ) ? esc_html__( 'Note', 'computer-repair-shop' ) : get_option( 'wc_note_label' );
		$_pin_code_label		   = ( empty( get_option( 'wc_pin_code_label' ) ) ) ? esc_html__( 'Pin Code/Password', 'computer-repair-shop' ) : get_option( 'wc_pin_code_label' );
		$_device_label 			   = ( empty( get_option( 'wc_device_label' ) ) ) ? esc_html__( 'Device', 'computer-repair-shop' ) : get_option( 'wc_device_label' );
		$_device_brand_label       = ( empty( get_option( 'wc_device_brand_label' ) ) ) ? esc_html__( 'Device Brand', 'computer-repair-shop' ) : get_option( 'wc_device_brand_label' );
		$_device_label_plural      = ( empty( get_option( 'wc_device_label_plural' ) ) ) ? esc_html__( 'Devices', 'computer-repair-shop' ) : get_option( 'wc_device_label_plural' );

		$_device_type_label        = ( empty( get_option( 'wc_device_type_label' ) ) ) ? esc_html__( 'Device Type', 'computer-repair-shop' ) : get_option( 'wc_device_type_label' );
		$_device_type_label_plural = ( empty( get_option( 'wc_device_type_label_plural' ) ) ) ? esc_html__( 'Device Type', 'computer-repair-shop' ) : get_option( 'wc_device_type_label_plural' );

		$_device_brand_label_plural = ( empty( get_option( 'wc_device_brand_label_plural' ) ) ) ? esc_html__( 'Device Brands', 'computer-repair-shop' ) : get_option( 'wc_device_brand_label_plural' );
		$_device_id_imei_label      = ( empty( get_option( 'wc_device_id_imei_label' ) ) ) ? esc_html__( 'ID/IMEI', 'computer-repair-shop' ) : get_option( 'wc_device_id_imei_label' );

        $content .= wc_cr_add_js_fields_for_currency_formating();
        
        $content .= '<form id="bookingsystemform" name="bookingsystemform" method="post" action="">';
        $content .=  wp_nonce_field( 'wc_computer_repair_mb_nonce', 'wc_rb_mb_device_submit', true, false);

        if ( ! empty( $_selected_technician ) ) {
            $content .= '<input type="hidden" name="wcrb_default_technician" value="' . esc_attr( $_selected_technician ) . '"/>';
        } else {
            $_default_technician = get_option( 'wcrb_default_technician' );
            if ( ! empty( $_default_technician ) && is_numeric( $_default_technician ) && intval( $_default_technician ) > 0 ) {
                $content .= '<input type="hidden" name="wcrb_default_technician" value="' . esc_attr( $_default_technician ) . '"/>';
            }
        }

        if ( ! empty( $_selectedtype ) && is_numeric( $_selectedtype ) ) {
            $content .= '<input type="hidden" id="wcrb_selected_type" value="' . esc_attr( $_selectedtype ) . '"/>';
        } else {
            $_selectedtype = '';
        }
        if ( ! empty( $_selectedbrand ) && is_numeric( $_selectedbrand ) ) {
            $content .= '<input type="hidden" id="wcrb_selected_brand" value="' . esc_attr( $_selectedbrand ) . '"/>';
        } else {
            $_selectedbrand = '';
        }
        if ( ! empty( $_selectedevice ) && is_numeric( $_selectedevice ) ) {
            $content .= '<input type="hidden" id="wcrb_selected_device" value="' . esc_attr( $_selectedevice ) . '"/>';
        } else {
            $_selectedevice = '';
        }
        if ( ! empty( $_selectedservice ) && is_numeric( $_selectedservice ) ) {
            $content .= '<input type="hidden" id="wcrb_selected_service" value="' . esc_attr( $_selectedservice ) . '"/>';
        } else {
            $_selectedservice = '';
        }
        if ( $_groupedservices == 'YES' ) {
            $content .= '<input type="hidden" id="wcrb_grouped_services" value="YES"/>';
            $_groupedservices = true;
        } else {
            $content .= '<input type="hidden" id="wcrb_grouped_services" value="NO"/>';
            $_groupedservices = false;
        }


        $_wcrb_book_warranty     = $atts['wcrb_book_warranty'];
        if ( $_wcrb_book_warranty == 'YES' ) {
            $_wcrb_warranty_label     = $atts['wcrb_warranty_label'];

            $content .= '<input type="hidden" id="wcrb_book_warranty" name="wcrb_book_warranty" value="yes"/>';
            $content .= '<input type="hidden" id="wcrb_warranty_label" value="' . esc_attr( $_wcrb_warranty_label ) . '"/>';
        }

        // Initialize load variables
        $_loadtypes = $_loadbrands = $_loaddevices = $_loadservices = 'NO';
        $_firststep = 'types';

        //Let's determine what to load
        if ( $_hidetypes != 'YES' && wcrb_use_woo_as_devices() != 'YES' ) {
            $_typescount = count( get_terms( array(
                'taxonomy'   => 'device_type',
                'hide_empty' => true,
                'fields'     => 'ids',
            ) ) );
            
            // FIXED: Changed > 1 to >= 1 to show even if there's only 1 type
            if ( $_typescount >= 1 ) {
                $_loadtypes = 'YES';
            }
        }

        //Check if we should load brands (only if types not loaded)
        if ( $_loadtypes != 'YES' && $_hidebrands != 'YES' ) {
            $brands_for_count = wcrb_filter_brands_by_device_types( '', 0 );
            $_brandscount = count( $brands_for_count );
            if ( $_brandscount >= 1 ) {
                $_loadbrands = 'YES';
            }
        }

        //Check if we should load devices (only if types and brands not loaded)
        if ( $_loadtypes != 'YES' && $_loadbrands != 'YES' && $_hidedevices != 'YES' ) {
            $has_devices = ( new WP_Query( array( 
                'post_type' => 'rep_devices', 
                'posts_per_page' => 1 
            ) ) )->have_posts();
            
            if ( $has_devices ) {
                $_loaddevices = 'YES';
            }
        }

        //Check if we should load services (only if nothing else loaded)
        if ( $_loadtypes != 'YES' && $_loadbrands != 'YES' && $_loaddevices != 'YES' ) {
            $_loadservices = 'YES';
        }

        if ( $_loadtypes == 'YES' ) {
            $_firststep = 'types';
        } elseif ( $_loadbrands == 'YES' ) {
            $_firststep = 'brands';
        } elseif ( $_loaddevices == 'YES' ) {
            $_firststep = 'devices';
        } else {
            $_firststep = 'services';
        }

        $content .= '<div class="repair-buddy-container wcrb_container">';

        // Determine initial progress bar state
        $show_device_step = ( $_loadtypes == 'YES' || $_loadbrands == 'YES' || $_loaddevices == 'YES' );
        
        $progress_bar = '<!-- Progress Steps -->
                        <div class="rb-progress">
                            <div class="rb-progress-line"></div>';
        
        if ( $show_device_step ) {
            $progress_bar .= '<div class="rb-step stepselectdevice step-active">
                                <div class="step-number">1</div>
                                <div class="step-label">'. sprintf( /* translators: %s: device label from Settings */ esc_html__( 'Select %s', 'computer-repair-shop' ), $_device_label ) .'</div>
                            </div>';
        }
        
        $progress_bar .= '<div class="rb-step stepselectservice' . (!$show_device_step ? ' step-active' : '') . '">
                            <div class="step-number">' . ($show_device_step ? '2' : '1') . '</div>
                            <div class="step-label">'. esc_html__( 'Choose Repair', 'computer-repair-shop' ) .'</div>
                        </div>
                        <div class="rb-step stepscheduleanddetails">
                            <div class="step-number">' . ($show_device_step ? '3' : '2') . '</div>
                            <div class="step-label">'. esc_html__( 'Schedule & Details', 'computer-repair-shop' ) .'</div>
                        </div>
                        <div class="rb-step stepconfirmation">
                            <div class="step-number">' . ($show_device_step ? '4' : '3') . '</div>
                            <div class="step-label">'. esc_html__( 'Confirmation', 'computer-repair-shop' ) .'</div>
                        </div>
                        </div>';

        $search_section_heading     = ( ! empty( $_search_section_heading ) ) ? esc_html( $_search_section_heading ) : sprintf( /* translators: %s: device label from Settings */ esc_html__( 'Find Your %s', 'computer-repair-shop' ), $_device_label );
        $search_section_description = ( ! empty( $_search_section_description ) ) ? esc_html( $_search_section_description ) : sprintf( /* translators: 1: device label from Settings, 2: brand label from Settings */ esc_html__( 'Search for your %1$s or browse by %2$s', 'computer-repair-shop' ), $_device_label, $_device_brand_label );
        $search_section_label       = ( ! empty( $_search_input_label ) ) ? esc_html( $_search_input_label ) : sprintf( /* translators: 1: brand label from Settings, 2: device label from Settings */ esc_html__( 'Enter %1$s, or %2$s name...', 'computer-repair-shop' ), $_device_brand_label, $_device_label );

        // Search section - hide if requested
        $search_section = '';
        if ( $_hide_search != 'YES' && $show_device_step ) {
            $search_section = '<!-- Search Section -->
                    <div class="rb-search-container">
                        <div class="section-header">
                            <h2>'. esc_html( $search_section_heading ) .'</h2>
                            <p>'. esc_html( $search_section_description ) .'</p>
                        </div>

                        <div class="search-box">
                            <div class="search-input-container">
                                <svg class="search-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                                <input type="text" class="search-input" placeholder="' . esc_html( $search_section_label ) . '" id="deviceSearchInput">
                                <button class="search-clear-btn" type="button" style="display: none;"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg></button>
                            </div>
                            
                            <!-- Search Results Dropdown -->
                            <div class="search-results-dropdown" id="searchResultsDropdown" style="display: none;">
                                <div class="dropdown-header">
                                    <span class="results-count">'. esc_html__( 'Search Results', 'computer-repair-shop' ) .'</span>
                                    <button class="close-dropdown" type="button"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg></button>
                                </div>
                                <div class="dropdown-content">
                                    <div class="no-results" style="display: none;">
                                        <div class="no-results-icon">
                                            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                                        </div>
                                        <p>No devices found matching "<span class="search-query"></span>"</p>
                                    </div>
                                    <div class="loading-results" style="display: none;">
                                        <div class="loading-spinner"></div>
                                        <p>'. esc_html__( 'Searching', 'computer-repair-shop' ) .' ...</p>
                                    </div>
                                    <div class="results-list"></div>
                                </div>
                            </div>
                            
                            <div class="search-hint">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                                <span>'. esc_html__( 'Type at least 3 characters to search', 'computer-repair-shop' ) .'</span>
                            </div>
                        </div><!-- Search box ends /-->
                    </div><!-- Search Section ends /-->';
        }

        $_thetypes = '';
        $_thebrands = '';
        $_thedevices = '';
        $_thedevicedetails = '';
        $_theservices = '';
        
        //Setup placeholders for each section
        $_thebrands .= '<div class="rb-categories sectiontypes" data-section="brands" style="display: none;">';
        $_thebrands .= '<div class="section-header sectionheader">
                            <p>'. esc_html__( 'Select a', 'computer-repair-shop' ) .' <strong>'. esc_html( $_device_brand_label ) .'</strong></p>
                        </div>';
        $_thebrands .= '<div class="categories-grid"><div class="loading-message">Select a type to see available brands</div></div>';
        $_thebrands .= '</div>';

        // Create devices container (hidden initially)
        $_thedevices .= '<div class="rb-categories devices-section" data-section="devices" style="display: none;">';
        $_thedevices .= '<div class="section-header sectionheader">
                            <p>'. esc_html__( 'Select a', 'computer-repair-shop' ) .' <strong>'. esc_html( $_device_label ) .'</strong></p>
                        </div>';
        $_thedevices .= '<div class="devicesrows"><div class="loading-message">Select a brand to see available devices</div></div>';
        $_thedevices .= '</div>';

        $_enter_device_details_label = ( ! empty( $_enter_device_details_label ) ) ? esc_html( $_enter_device_details_label ) : sprintf( /* translators: %s: device label from Settings */ esc_html__( 'Enter information about your selected %s', 'computer-repair-shop' ), $_device_label );
        //Create Device Details container. (Hidden initially)
        $_thedevicedetails .= '<div class="services-section" data-section="selected_devices" style="display: none;">';
        $_thedevicedetails .= '<div class="section-header sectionheader">
                                    <p>'. esc_html( $_enter_device_details_label ) . '</p>
                                </div>';

        $_thedevicedetails .= '<div class="devices_details"><div id="selecteddevices"></div></div>';

        $_thedevicedetails .= '<div class="wcrb-btn-grp-services">
                                    <a class="btn btn-secondary movetofirststep" data-first-step="'. esc_attr( $_firststep ) .'" href="#">
                                        '. sprintf( /* translators: %s: device label from Settings */ esc_html__( 'Add another %s', 'computer-repair-shop' ), $_device_label ) .'
                                    </a>
                                    <a class="btn btn-primary wcrbmovetoservices" href="#">
                                        '. esc_html__( 'Select service', 'computer-repair-shop' ) .'
                                    </a>
                                </div>';
        $_thedevicedetails .= '</div>'; // servicesbox ends


        //Create services container. (Hidden initially)
        $_theservices .= '<div class="services-section" data-section="services" style="display: none;">';
        $_theservices .= '<div class="section-header sectionheader">
                                <h2>'. esc_html__( 'Service Selection', 'computer-repair-shop' ) .'</h2>
                            </div>';

        $_theservices .= '<div class="servicesbox servicesholder"></div>';
        $_theservices .= '</div>'; // services-section ends

        //Now it should load the customer details section... 
        // Load types if needed
        if ( $_loadtypes == 'YES' ) {
            $wcrb_type = 'rep_devices';
            $wcrb_tax = 'device_type';

            $taxonomies = get_terms( array(
                'taxonomy'   => $wcrb_tax,
                'hide_empty' => true
            ) );

            // No "hideother" here: the "Other" type card is controlled by the
            // "Other Type" booking setting (off by default).
            $_arguments = array( 'default_brand' => $defaultBrand, 'booking_type' => 'ungrouped', 'visibility' => 'visible', 'loading' => 'type' );
            $_thetypes .= '<div class="rb-categories sectiontypes" data-section="types">';
            $_thetypes .= '<div class="section-header sectionheader">
                            <p>'. esc_html__( 'Select a', 'computer-repair-shop' ) .' <strong>'. esc_html( $_device_type_label ) .'</strong></p>
                        </div>';
            $_thetypes .= wcrb_booking_system_return_taxnomies( $taxonomies, $_arguments );
            $_thetypes .= '</div><!-- Device Categories ends /-->';
        }
        
        if ( $_loadbrands == 'YES' && $_loadtypes != 'YES' ) {
            $taxonomies = wcrb_filter_brands_by_device_types( '', 0 );
            $_arguments = array( 
                'default_brand' => $defaultBrand, 
                'booking_type' => 'ungrouped', 
                'visibility' => 'visible', 
                'loading' => 'brand',
                'include_children_check' => true   // <-- ADD THIS
            );
            $_thebrands = '<div class="rb-categories sectiontypes" data-section="brands">';
            $_thebrands .= '<div class="section-header sectionheader">';
            $_thebrands .= '<p>'. esc_html__( 'Select a', 'computer-repair-shop' ) .' <strong>'. esc_html( $_device_brand_label ) .'</strong></p>';
            $_thebrands .= '</div>';
            $_thebrands .= wcrb_booking_system_return_taxnomies( $taxonomies, $_arguments );
            $_thebrands .= '</div>';
        }
        
        // Load devices if needed
        if ( $_loaddevices == 'YES' ) {
            $_thedevices = '<div class="devices-section" data-section="devices">';
            $_thedevices .= '<div class="section-header sectionheader">
                            <p>'. esc_html__( 'Select a', 'computer-repair-shop' ) .' <strong>'. esc_html( $_device_label ) .'</strong></p>
                        </div>';

            $_thedevices .= '<div class="devices-grid">';

            $_thedevices .= wcrb_generate_devices_html( array(
                'type'       => $_selectedtype,
                'brand'      => $_selectedbrand,
                'limit'      => -1,
                'orderby'    => 'title',
                'order'      => 'ASC',
                'show_brand' => true,
                'show_image' => true,
                'image_size' => 'medium',
            ) );

            $_thedevices .= '</div>'; // devices-grid ends
            $_thedevices .= '</div>'; // devices-section ends
        }
        
        $_data_load = '';
        // Load services if needed
        if ( $_loadservices == 'YES' ) {
            $_data_load   = '<input type="hidden" id="datatloaded" name="datatloaded" value="onlyservices" />';
            $_theservices = '<div class="services-section" data-section="services">';
            $_theservices .= '<div class="servicesbox">';

            $_theservices .= wcrb_generate_services_html( array(
                                        'device_id'  => $_selectedevice,
                                        'brand_id'   => $_selectedbrand,
                                        'type_id'    => $_selectedtype,
                                        'grouped'    => $_groupedservices,
                                    ) );

            $_theservices .= '</div>'; // servicesbox ends
            $_theservices .= '</div>'; // services-section ends

            // Override search section for services-only view
            $search_section = '<div class="rb-search-container">
                                    <div class="section-header">
                                        <h2>'. esc_html__( 'Service Selection', 'computer-repair-shop' ) .'</h2>
                                        <p>'. esc_html__( "Select the service you'd like to book. If you need something specific, you can also enter a custom service.", "computer-repair-shop" ) .'</p>
                                    </div>
                                </div><!-- Search Section ends /-->';
        } else {
            $_data_load = '<input type="hidden" id="datatloaded" name="datatloaded" value="includedevices" />';
        }

        // Add booking summary section (always add it)
        $content .= $_data_load;
        $content .= '<!-- Main Content -->
                    <div class="rb-content-area">';

        $content .= $progress_bar;

        $content .= $search_section;
        $_bookingsummary = ( $_loadservices == 'YES' ) ? 'bookingsummaryincluded' : '';
        $content .= '<div class="rb-booking-main-content-wrapper '. esc_attr( $_bookingsummary ) .'"><div class="rb-booking-main-content">';
        // Show appropriate content based on what's loaded
        if ( $_loadservices == 'YES' ) {
            // Show services directly
            $content .= $_theservices;
        } else {
            // Show device selection flow
            if ( $_loadtypes == 'YES' ) {
                $content .= $_thetypes;
                $content .= $_thebrands;
                $content .= $_thedevices;
                $content .= $_thedevicedetails;
                $content .= $_theservices;
            } elseif ( $_loadbrands == 'YES' ) {
                $content .= $_thebrands;
                $content .= $_thedevices;
                $content .= $_thedevicedetails;
                $content .= $_theservices;
            } elseif ( $_loaddevices == 'YES' ) {
                $content .= $_thedevices;
                $content .= $_thedevicedetails;
                $content .= $_theservices;
            }
            
            // Add popular devices if enabled and we're showing device selection
            if ( $_show_popular === 'YES' && ( $_loadtypes == 'YES' || $_loadbrands == 'YES' || $_loaddevices == 'YES' ) ) {
                $content .= wcrb_generate_popular_devices_html( 3 );
            }
        }
        // Add appointment options section
        $content .= wcrb_generate_appointment_options();

        // Add date/time selection section
        $content .= wcrb_generate_datetime_section();

        // Add customer details section
        $args = array();
        $content .= wcrb_generate_customer_details_section( $args );

        // Add confirmation section
        $content .= wcrb_generate_confirmation_section();

        $content .= '</div><!-- rb-booking-main-content ends /-->';
        $content .= wcrb_render_booking_summary( $_loadservices );
        $content .= '</div>'; // rb-content-area ends
        $content .= '</div><!-- rb-booking-container-wrapper ends /-->';
        $content .= '<input type="hidden" name="form_type" value="wcrb_booking_system_form" />';
        $content .= '</div><!-- repair-buddy-container ends /-->';
        $content .= '</form>';
        return $content;
    }
    add_shortcode( 'wcrb_booking_system', 'wcrb_booking_system' );
}

if ( ! function_exists( 'wcrb_search_devices_callback' ) ) :
    add_action('wp_ajax_wcrb_search_devices', 'wcrb_search_devices_callback');
    add_action('wp_ajax_nopriv_wcrb_search_devices', 'wcrb_search_devices_callback');

    function wcrb_search_devices_callback() {
        // Verify nonce
        check_ajax_referer( 'wcrb_search_nonce', 'nonce' );
        
        $search_query = sanitize_text_field( $_POST['query'] ?? '' );
        
        if ( strlen( $search_query ) < 3 ) {
            wp_send_json_error( 'Query too short' );
        }

        // ---------- PERFORMANCE FIX: get disabled device IDs once ----------
        $disabled_ids = get_posts( array(
            'post_type'              => 'rep_devices',
            'post_status'            => 'publish',
            'posts_per_page'         => -1,
            'fields'                 => 'ids',
            'meta_key'               => '_disable_in_booking_form',
            'meta_value'             => 'yes',
            'meta_compare'           => '=',
            'no_found_rows'          => true,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
        ) );
        $not_in_all = ! empty( $disabled_ids ) ? $disabled_ids : array(0);
        // -----------------------------------------------------------------

        // 1. Search by device title
        $args = array(
            'post_type'      => 'rep_devices',
            'post_status'    => 'publish',
            'posts_per_page' => 10,
            's'              => $search_query,
            'post__not_in'   => $not_in_all,   // replaces the meta_query
        );
        
        $query = new WP_Query( $args );
        $results          = array();
        $found_device_ids = array();
        
        if ( $query->have_posts() ) {
            while ( $query->have_posts() ) {
                $query->the_post();
                $post_id = get_the_ID();
                $found_device_ids[] = $post_id;
                
                // Get device type
                $device_type_id = '';
                $device_type = '';
                $type_terms = wp_get_post_terms( $post_id, 'device_type' );
                if ( ! is_wp_error( $type_terms ) && ! empty( $type_terms ) ) {
                    $device_type_id = $type_terms[0]->term_id;
                    $device_type    = $type_terms[0]->name;
                }
                
                // Get device brand
                $device_brand_id = '';
                $device_brand = '';
                $brand_terms = wp_get_post_terms( $post_id, 'device_brand' );
                if ( ! is_wp_error( $brand_terms ) && ! empty( $brand_terms ) ) {
                    $device_brand_id = $brand_terms[0]->term_id;
                    $device_brand    = $brand_terms[0]->name;
                }
                
                // Featured image
                $featured_image = '';
                if ( has_post_thumbnail( $post_id ) ) {
                    $featured_image = get_the_post_thumbnail_url( $post_id, 'thumbnail' );
                } else {
                    $image_id       = get_term_meta( $device_type_id, 'image_id', true );
                    $featured_image = wp_get_attachment_image_url( $image_id, 'full' );
                }
                
                $results[] = array(
                    'id'       => $post_id,
                    'name'     => get_the_title(),
                    'brand'    => $device_brand,
                    'brand_id' => $device_brand_id,
                    'type'     => $device_type,
                    'type_id'  => $device_type_id,
                    'model'    => get_post_meta( $post_id, '_device_model', true ),
                    'featured_image' => $featured_image
                );
            }
        }
        wp_reset_postdata();
        
        // 2. If we need more, search by brand name
        if ( count( $results ) < 10 ) {
            $brand_terms = get_terms( array(
                'taxonomy'   => 'device_brand',
                'name__like' => $search_query,
                'hide_empty' => true,
                'fields'     => 'all'
            ) );
            
            if ( ! empty( $brand_terms ) && ! is_wp_error( $brand_terms ) ) {
                foreach ( $brand_terms as $brand_term ) {
                    // Merge disabled + already found to avoid re-selecting
                    $current_not_in = array_merge( $not_in_all, $found_device_ids );
                    
                    $brand_args = array(
                        'post_type'      => 'rep_devices',
                        'post_status'    => 'publish',
                        'posts_per_page' => 10 - count( $results ),
                        'tax_query'      => array(
                            array(
                                'taxonomy' => 'device_brand',
                                'field'    => 'term_id',
                                'terms'    => $brand_term->term_id,
                            ),
                        ),
                        'post__not_in'   => $current_not_in,
                        // NO meta_query – already excluded via post__not_in
                    );
                    
                    $brand_query = new WP_Query( $brand_args );
                    if ( $brand_query->have_posts() ) {
                        while ( $brand_query->have_posts() ) {
                            $brand_query->the_post();
                            $post_id = get_the_ID();
                            
                            $device_type_id = '';
                            $device_type = '';
                            $type_terms = wp_get_post_terms( $post_id, 'device_type' );
                            if ( ! is_wp_error( $type_terms ) && ! empty( $type_terms ) ) {
                                $device_type_id = $type_terms[0]->term_id;
                                $device_type    = $type_terms[0]->name;
                            }
                            
                            $featured_image = '';
                            if ( has_post_thumbnail( $post_id ) ) {
                                $featured_image = get_the_post_thumbnail_url( $post_id, 'thumbnail' );
                            } else {
                                $image_id       = get_term_meta( $device_type_id, 'image_id', true );
                                $featured_image = wp_get_attachment_image_url( $image_id, 'full' );
                            }
                            
                            $results[] = array(
                                'id'       => $post_id,
                                'name'     => get_the_title(),
                                'brand'    => $brand_term->name,
                                'brand_id' => $brand_term->term_id,
                                'type'     => $device_type,
                                'type_id'  => $device_type_id,
                                'model'    => get_post_meta( $post_id, '_device_model', true ),
                                'featured_image' => $featured_image,
                                'from_brand_search' => true,
                            );
                            
                            $found_device_ids[] = $post_id;
                        }
                    }
                    wp_reset_postdata();
                    
                    if ( count( $results ) >= 10 ) {
                        break;
                    }
                }
            }
        }
        
        // 3. If still need more, search by device type
        if ( count( $results ) < 10 ) {
            $type_terms = get_terms( array(
                'taxonomy'   => 'device_type',
                'name__like' => $search_query,
                'hide_empty' => true,
                'fields'     => 'all'
            ) );
            
            if ( ! empty( $type_terms ) && ! is_wp_error( $type_terms ) ) {
                foreach ( $type_terms as $type_term ) {
                    $current_not_in = array_merge( $not_in_all, $found_device_ids );
                    
                    $type_args = array(
                        'post_type'      => 'rep_devices',
                        'post_status'    => 'publish',
                        'posts_per_page' => 10 - count( $results ),
                        'tax_query'      => array(
                            array(
                                'taxonomy' => 'device_type',
                                'field'    => 'term_id',
                                'terms'    => $type_term->term_id,
                            ),
                        ),
                        'post__not_in'   => $current_not_in,
                        // NO meta_query
                    );
                    
                    $type_query = new WP_Query( $type_args );
                    if ( $type_query->have_posts() ) {
                        while ( $type_query->have_posts() ) {
                            $type_query->the_post();
                            $post_id = get_the_ID();
                            
                            $device_brand_id = '';
                            $device_brand = '';
                            $brand_terms = wp_get_post_terms( $post_id, 'device_brand' );
                            if ( ! is_wp_error( $brand_terms ) && ! empty( $brand_terms ) ) {
                                $device_brand_id = $brand_terms[0]->term_id;
                                $device_brand    = $brand_terms[0]->name;
                            }
                            
                            $featured_image = '';
                            if ( has_post_thumbnail( $post_id ) ) {
                                $featured_image = get_the_post_thumbnail_url( $post_id, 'thumbnail' );
                            }
                            
                            $results[] = array(
                                'id'       => $post_id,
                                'name'     => get_the_title(),
                                'brand'    => $device_brand,
                                'brand_id' => $device_brand_id,
                                'type'     => $type_term->name,
                                'type_id'  => $type_term->term_id,
                                'model'    => get_post_meta( $post_id, '_device_model', true ),
                                'featured_image' => $featured_image,
                                'from_type_search' => true,
                            );
                            
                            $found_device_ids[] = $post_id;
                        }
                    }
                    wp_reset_postdata();
                    
                    if ( count( $results ) >= 10 ) {
                        break;
                    }
                }
            }
        }
        
        // Remove duplicates
        $unique_results = array();
        $seen_ids = array();
        foreach ( $results as $result ) {
            if ( ! in_array( $result['id'], $seen_ids ) ) {
                $unique_results[] = $result;
                $seen_ids[] = $result['id'];
            }
        }
        
        $unique_results = array_slice( $unique_results, 0, 10 );
        
        wp_send_json_success( array(
            'results' => $unique_results,
            'count'   => count( $unique_results ),
        ) );
    }
endif;

if ( ! function_exists( 'wcrb_generate_devices_html' ) ) :
    /**
     * Generate devices HTML grid
     * 
     * @param array $args {
     *     Optional. Array of arguments.
     * 
     *     @type string   $type         Device type slug or term ID
     *     @type string   $brand        Device brand slug or term ID
     *     @type int      $limit        Number of devices to return
     *     @type string   $orderby      Order by parameter (title, date, meta_value)
     *     @type string   $order        Order direction (ASC, DESC)
     *     @type string   $title        Section title
     *     @type string   $subtitle     Section subtitle
     *     @type bool     $show_brand   Whether to show brand name
     *     @type bool     $show_image   Whether to show device image
     *     @type string   $image_size   Image size (thumbnail, medium, large, full)
     *     @type bool     $only_enabled Only show devices enabled for booking
     *     @type bool     $include_type_brand_ids Whether to include type and brand IDs as data attributes
     * }
     * @return string HTML content
     */
    function wcrb_generate_devices_html( $args = array() ) {
        $defaults = array(
            'type'         => '',
            'brand'        => '',
            'limit'        => -1,
            'orderby'      => 'title',
            'order'        => 'ASC',
            'title'        => '',
            'subtitle'     => '',
            'show_brand'   => true,
            'show_image'   => true,
            'image_size'   => 'medium',
            'only_enabled' => true,
            'post_type'    => 'rep_devices',
            'include_type_brand_ids' => true, // New parameter
        );
        
        $args = wp_parse_args( $args, $defaults );
        
        // Build query arguments
        $query_args = array(
            'post_type'      => $args['post_type'],
            'post_status'    => 'publish',
            'posts_per_page' => $args['limit'],
            'orderby'        => $args['orderby'],
            'order'          => $args['order'],
        );
        
        // Add taxonomy filters
        $tax_query = array();
        
        if ( ! empty( $args['type'] ) ) {
            $tax_query[] = array(
                'taxonomy' => 'device_type',
                'field'    => is_numeric( $args['type'] ) ? 'term_id' : 'slug',
                'terms'    => $args['type'],
            );
        }
        
        if ( ! empty( $args['brand'] ) ) {
            $tax_query[] = array(
                'taxonomy' => 'device_brand',
                'field'    => is_numeric( $args['brand'] ) ? 'term_id' : 'slug',
                'terms'    => $args['brand'],
            );
        }
        
        if ( ! empty( $tax_query ) ) {
            if ( count( $tax_query ) > 1 ) {
                $tax_query['relation'] = 'AND';
            }
            $query_args['tax_query'] = $tax_query;
        }
        
        // Execute query
        $devices_query = new WP_Query( $query_args );
        $content = '';
        
        if ( ! $devices_query->have_posts() ) {
            wp_reset_postdata();
            return $content; // Return empty if no devices found
        }
        
        // Generate HTML
        $content .= '<!-- Devices Grid -->';
        
        // Add header if title or subtitle provided
        if ( ! empty( $args['title'] ) || ! empty( $args['subtitle'] ) ) {
            $content .= '<div class="section-header">';
            if ( ! empty( $args['title'] ) ) {
                $content .= '<h3>' . esc_html( $args['title'] ) . '</h3>';
            }
            if ( ! empty( $args['subtitle'] ) ) {
                $content .= '<p>' . esc_html( $args['subtitle'] ) . '</p>';
            }
            $content .= '</div>';
        }
        
        while ( $devices_query->have_posts() ) {
            $devices_query->the_post();
            $device_post_id = get_the_ID();
            
            // Skip if device is disabled for booking and only_enabled is true
            if ( $args['only_enabled'] && ! wcrb_is_device_enabled_for_booking( $device_post_id ) ) {
                continue;
            }
            
            // Get device details
            $device_name = get_the_title();
            
            // Get device type ID
            $device_type_id = '';
            $type_terms = wp_get_post_terms( $device_post_id, 'device_type' );
            if ( ! is_wp_error( $type_terms ) && ! empty( $type_terms ) ) {
                $device_type_id = $type_terms[0]->term_id;
            } elseif ( ! empty( $args['type'] ) ) {
                // Use the type from args if device doesn't have a type assigned
                $device_type_id = is_numeric( $args['type'] ) ? $args['type'] : '';
            }
            
            // Get device brand ID and name
            $device_brand_id = '';
            $device_brand = '';
            $brand_terms = wp_get_post_terms( $device_post_id, 'device_brand' );
            if ( ! is_wp_error( $brand_terms ) && ! empty( $brand_terms ) ) {
                $device_brand_id = $brand_terms[0]->term_id;
                $device_brand = $brand_terms[0]->name;
            } elseif ( ! empty( $args['brand'] ) ) {
                // Use the brand from args if device doesn't have a brand assigned
                if ( is_numeric( $args['brand'] ) ) {
                    $device_brand_id = $args['brand'];
                    $brand_term = get_term( $args['brand'], 'device_brand' );
                    if ( ! is_wp_error( $brand_term ) ) {
                        $device_brand = $brand_term->name;
                    }
                }
            }
            
            // Get device image
            $device_image = '';
            $image_alt = esc_attr( $device_name );
            
            if ( $args['show_image'] ) {
                if ( has_post_thumbnail() ) {
                    $device_image = get_the_post_thumbnail_url( $device_post_id, $args['image_size'] );
                    $image_alt = esc_attr( get_post_meta( get_post_thumbnail_id(), '_wp_attachment_image_alt', true ) );
                    if ( empty( $image_alt ) ) {
                        $image_alt = esc_attr( $device_name );
                    }
                } else {
                    // Generate placeholder with device name
                    $color_hash = substr( md5( $device_name ), 0, 6 );
                    $color = $color_hash;
                    $text_color = ( hexdec( $color_hash ) > 0xffffff / 2 ) ? 'ffffff' : '000000';
                    $clean_name = urlencode( str_replace( ' ', '+', $device_name ) );
                    $device_image = "https://placehold.co/200x120/{$color}/{$text_color}?text={$clean_name}";
                }
            }
            
            // Generate device card HTML with data attributes
            $content .= '<div class="device-card" data-device-id="' . esc_attr( $device_post_id ) . '"';
            
            if ( $args['include_type_brand_ids'] ) {
                if ( ! empty( $device_type_id ) ) {
                    $content .= ' data-type-id="' . esc_attr( $device_type_id ) . '"';
                }
                if ( ! empty( $device_brand_id ) ) {
                    $content .= ' data-brand-id="' . esc_attr( $device_brand_id ) . '"';
                }
            }
            
            $content .= '>';
            
            if ( $args['show_brand'] && ! empty( $device_brand ) ) {
                $content .= '<div class="device-brand">' . esc_html( $device_brand ) . '</div>';
            }
            
            $content .= '<div class="device-model">' . esc_html( $device_name ) . '</div>';
            
            if ( $args['show_image'] && ! empty( $device_image ) ) {
                $content .= '<img src="' . esc_url( $device_image ) . '" alt="' . $image_alt . '" class="device-image" loading="lazy" decoding="async">';
            }
            
            $content .= '</div>'; // Close device-card
        }
        
        // Add "View More" button if limit is set and there are more devices
        if ( $args['limit'] > 0 && $devices_query->found_posts > $args['limit'] ) {
            $view_more_link = '#';
            
            // Build view more link based on filters
            if ( ! empty( $args['type'] ) ) {
                $term = get_term_by( is_numeric( $args['type'] ) ? 'id' : 'slug', $args['type'], 'device_type' );
                if ( $term && ! is_wp_error( $term ) ) {
                    $view_more_link = get_term_link( $term, 'device_type' );
                }
            } elseif ( ! empty( $args['brand'] ) ) {
                $term = get_term_by( is_numeric( $args['brand'] ) ? 'id' : 'slug', $args['brand'], 'device_brand' );
                if ( $term && ! is_wp_error( $term ) ) {
                    $view_more_link = get_term_link( $term, 'device_brand' );
                }
            }
            
            if ( ! is_wp_error( $view_more_link ) ) {
                $content .= '<div class="view-more-container">';
                $content .= '<a href="' . esc_url( $view_more_link ) . '" class="view-more-button">';
                $content .= esc_html__( 'View All', 'computer-repair-shop' );
                $content .= '</a>';
                $content .= '</div>';
            }
        }
        wp_reset_postdata();
        
        // Add "Other" device option at the end
        $_devicelabel = ( empty( get_option( 'wc_device_label' ) ) ) ? esc_html__( 'Device', 'computer-repair-shop' ) : get_option( 'wc_device_label' );

        $content .= '<div class="device-card other-device-option" data-device-id="other">';
        $content .= '<div class="device-model" style="font-weight: 600; color: #666;">' . sprintf( /* translators: %s: device label from Settings */ esc_html__( 'Other %s', 'computer-repair-shop' ), $_devicelabel ) . '</div>';
        $content .= '<div class="device-description">' . sprintf( /* translators: 1: device label from Settings, 2: device label from Settings */ esc_html__( "Can't find your %1\$s? Click here to add a custom %2\$s.", 'computer-repair-shop' ), $_devicelabel, $_devicelabel ) . '</div>';
        $content .= '</div>';

        return $content;
    }
endif;

if ( ! function_exists( 'wcrb_generate_popular_devices_html' ) ) :
    /**
     * Generate popular devices HTML based on customer devices
     *
     * @param int $limit Number of devices to show (default: 3)
     * @return string HTML content
     */
    function wcrb_generate_popular_devices_html( $limit = 3 ) {
        global $wpdb;
        
        $content = '';
        
        // Get popular devices based on customer device usage
        $table_name = $wpdb->prefix . 'wc_cr_customer_devices';
        
        // Query to get most common device_post_id values
        $sql = $wpdb->prepare("
            SELECT device_post_id, COUNT(*) as usage_count
            FROM {$table_name}
            WHERE device_post_id IS NOT NULL 
            AND device_post_id > 0
            GROUP BY device_post_id
            ORDER BY usage_count DESC
            LIMIT %d
        ", $limit);
        
        /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
        $popular_device_ids = $wpdb->get_results( $sql );
        
        // If no customer devices found, get recently added devices as fallback
        if ( empty( $popular_device_ids ) ) {
            $popular_device_ids = wcrb_get_fallback_devices( $limit );
        }
        
        // Generate HTML
        $content .= '<!-- Popular Devices -->';
        $content .= '<div class="popular-devices">';
        $content .= '<div class="section-header">';
        $content .= '<h3>' . esc_html__( 'Popular', 'computer-repair-shop' ) . '</h3>';
        $content .= '<p>' . esc_html__( 'Most commonly repaired', 'computer-repair-shop' ) . '</p>';
        $content .= '</div>';
        
        $content .= '<div class="devices-grid">';
        
        foreach ( $popular_device_ids as $device_data ) {
            $device_post_id = isset( $device_data->device_post_id ) ? $device_data->device_post_id : $device_data;
            $device_post = get_post( $device_post_id );
            
            // Skip if device is disabled for booking
            if ( ! wcrb_is_device_enabled_for_booking( $device_post_id ) ) {
                continue;
            }
            
            if ( ! $device_post || $device_post->post_status !== 'publish' ) {
                continue;
            }
            
            // Get device details
            $device_name = $device_post->post_title;
            
            // Get device type ID
            $device_type_id = '';
            $type_terms = wp_get_post_terms( $device_post_id, 'device_type' );
            if ( ! is_wp_error( $type_terms ) && ! empty( $type_terms ) ) {
                $device_type_id = $type_terms[0]->term_id;
            }
            
            // Get device brand ID and name
            $device_brand_id = '';
            $device_brand = '';
            $brand_terms = wp_get_post_terms( $device_post_id, 'device_brand' );
            if ( ! is_wp_error( $brand_terms ) && ! empty( $brand_terms ) ) {
                $device_brand_id = $brand_terms[0]->term_id;
                $device_brand = $brand_terms[0]->name;
            }
            
            // Get featured image or placeholder
            $device_image = '';
            if ( has_post_thumbnail( $device_post_id ) ) {
                $thumbnail_id = get_post_thumbnail_id( $device_post_id );
                $image_src = wp_get_attachment_image_src( $thumbnail_id, 'medium' );
                if ( $image_src ) {
                    $device_image = $image_src[0];
                }
            }
            
            // If no featured image, use placeholder
            if ( empty( $device_image ) ) {
                // Generate color based on device name
                $color_hash = substr( md5( $device_name ), 0, 6 );
                $color = $color_hash;
                $text_color = ( hexdec( $color_hash ) > 0xffffff/2 ) ? 'ffffff' : '000000';
                
                // Clean device name for URL
                $clean_name = urlencode( str_replace( ' ', '+', $device_name ) );
                $device_image = "https://placehold.co/200x120/{$color}/{$text_color}?text={$clean_name}";
            }
            
            // Generate device card HTML with data attributes
            $content .= '<div class="device-card" data-device-id="' . esc_attr( $device_post_id ) . '"';
            
            if ( ! empty( $device_type_id ) ) {
                $content .= ' data-type-id="' . esc_attr( $device_type_id ) . '"';
            }
            
            if ( ! empty( $device_brand_id ) ) {
                $content .= ' data-brand-id="' . esc_attr( $device_brand_id ) . '"';
            }
            
            $content .= '>';
            
            if ( ! empty( $device_brand ) ) {
                $content .= '<div class="device-brand">' . esc_html( $device_brand ) . '</div>';
            }
            
            $content .= '<div class="device-model">' . esc_html( $device_name ) . '</div>';
            $content .= '<img src="' . esc_url( $device_image ) . '" alt="' . esc_attr( $device_name ) . '" class="device-image" loading="lazy">';
            
            $content .= '</div>'; // Close device-card
        }
        
        $content .= '</div>'; // Close devices-grid
        $content .= '</div>'; // Close popular-devices
        
        return $content;
    }
endif;

if ( ! function_exists( 'wcrb_get_fallback_devices' ) ) :
    function wcrb_get_fallback_devices( $limit = 3 ) {
        // 1. Get all device IDs that are explicitly disabled
        $disabled_ids = get_posts( array(
            'post_type'      => 'rep_devices',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'meta_key'       => '_disable_in_booking_form',
            'meta_value'     => 'yes',
            'meta_compare'   => '=',
            'no_found_rows'  => true,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
        ) );

        // 2. Fetch non‑disabled devices, limited, sorted by date DESC
        $args = array(
            'post_type'      => 'rep_devices',
            'post_status'    => 'publish',
            'posts_per_page' => $limit,
            'orderby'        => 'date',
            'order'          => 'DESC',
            'fields'         => 'ids',
            'post__not_in'   => ! empty( $disabled_ids ) ? $disabled_ids : array(0),
            'no_found_rows'  => true,
        );

        $devices = get_posts( $args );
        return $devices;  // already array of IDs
    }
endif;

if ( ! function_exists( 'wcrb_is_device_enabled_for_booking' ) ) :
    /**
     * Check if device is enabled for booking
     *
     * @param int $device_post_id Device post ID
     * @return bool True if enabled, false if disabled
     */
    function wcrb_is_device_enabled_for_booking( $device_post_id ) {
        $is_disabled = get_post_meta( $device_post_id, '_disable_in_booking_form', true );
        return ( $is_disabled !== 'yes' );
    }
endif;

if ( ! function_exists( 'wcrb_get_other_category_card_html' ) ) : 
    /**
     * Shared markup for the "Other" cards on the type and brand steps, so both
     * match the "Other <device>" card: plus icon, "Other <label>" heading and
     * "Can't find your <label>? Click here to add a custom <device>." hint.
     *
     * @param string $data_attrs Attributes that identify the card (type/brand id).
     * @param string $card_class Type or brand card class.
     * @return string
     */
    function wcrb_get_other_category_card_html( $data_attrs, $card_class ) {
        $section_label = ( $card_class == 'type-category-card' )
            ? ( empty( get_option( 'wc_device_type_label' ) ) ? esc_html__( 'Device Type', 'computer-repair-shop' ) : get_option( 'wc_device_type_label' ) )
            : ( empty( get_option( 'wc_device_brand_label' ) ) ? esc_html__( 'Device Brand', 'computer-repair-shop' ) : get_option( 'wc_device_brand_label' ) );

        $device_label = ( empty( get_option( 'wc_device_label' ) ) ) ? esc_html__( 'Device', 'computer-repair-shop' ) : get_option( 'wc_device_label' );

        $html  = '<a href="#" class="' . esc_attr( $card_class ) . ' category-card wcrb-other-color" ' . $data_attrs . ' title="' . esc_attr__( 'Other', 'computer-repair-shop' ) . '">';
        $html .= '<div class="category-icon"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M12 3.75a.75.75 0 01.75.75v6.75h6.75a.75.75 0 010 1.5h-6.75v6.75a.75.75 0 01-1.5 0v-6.75H4.5a.75.75 0 010-1.5h6.75V4.5a.75.75 0 01.75-.75z" clip-rule="evenodd"/></svg></div>';
        $html .= '<div class="category-name">' . sprintf( /* translators: %s: type or brand label from Settings, e.g. "Model" */ esc_html__( 'Other %s', 'computer-repair-shop' ), $section_label ) . '</div>';
        $html .= '<div class="category-count">' . sprintf( /* translators: 1: type or brand label from Settings, 2: device label from Settings */ esc_html__( "Can't find your %1\$s? Click here to add a custom %2\$s.", 'computer-repair-shop' ), $section_label, $device_label ) . '</div>';
        $html .= '</a>';

        return $html;
    }
endif;

if ( ! function_exists( 'wcrb_get_other_device_card_html' ) ) : 
    /**
     * Shared markup for the "Other <device>" card, so every spot that offers a
     * custom device reads the same as the "Other" type and brand cards.
     *
     * @param string $device_label Device label from Settings.
     * @return string
     */
    function wcrb_get_other_device_card_html( $device_label ) {
        $html  = '<div class="device-card other-device-option" data-device-id="other">';
        $html .= '<div class="device-model" style="font-weight: 600; color: #666;">' . sprintf( /* translators: %s: device label from Settings */ esc_html__( 'Other %s', 'computer-repair-shop' ), $device_label ) . '</div>';
        $html .= '<div class="device-description">' . sprintf( /* translators: 1: device label from Settings, 2: device label from Settings */ esc_html__( "Can't find your %1\$s? Click here to add a custom %2\$s.", 'computer-repair-shop' ), $device_label, $device_label ) . '</div>';
        $html .= '</div>';

        return $html;
    }
endif;

if ( ! function_exists( 'wcrb_booking_system_return_taxnomies' ) ) : 
    function wcrb_booking_system_return_taxnomies( $taxonomies, $_arguments ) {
        if ( empty( $taxonomies ) ) {
            return '';
        }

        $selected = '';
        $defaultBrand = isset( $_arguments['default_brand'] ) ? $_arguments['default_brand'] : '';
        $loadtype     = isset( $_arguments['loading'] ) ? $_arguments['loading'] : 'brand';
        $post_type    = isset( $_arguments['post_type'] ) ? $_arguments['post_type'] : 'rep_devices';
        $include_children_check = isset( $_arguments['include_children_check'] ) && $_arguments['include_children_check'] === true;

        // Get taxonomy name from the first term
        $taxonomy_name = $taxonomies[0]->taxonomy;

        // Pre-calculate counts for all terms to avoid multiple queries
        $term_counts = array();
        foreach ( $taxonomies as $category ) {
            $count = wp_count_posts_by_term( $category->term_id, $taxonomy_name, $post_type );
            $term_counts[$category->term_id] = $count;
        }

        $output = '<div class="categories-grid">';

        foreach ( $taxonomies as $category ) {
            $term_meta = get_option( "taxonomy_$category->term_id" );
            $hidefrom = isset( $term_meta['wcrb_disable_in_booking'] ) ? $term_meta['wcrb_disable_in_booking'] : '';

            if ( $hidefrom == 'yes' ) {
                continue;
            }

            $selected = ( $category->term_id == $defaultBrand ) ? 'selected' : '';
            $data_attrs = '';

            // Set data attributes based on booking type
            if ( $loadtype == 'type' ) {
                $data_attrs = 'wcrb_device_type_id="' . esc_attr( $category->term_id ) . '"';
            } else {
                // Brand card
                $data_attrs = 'wcrb_device_brand_id="' . esc_attr( $category->term_id ) . '"';

                // ★ NEW: Add data-has-children if requested
                if ( $include_children_check ) {
                    // Check if this brand has any child brand that has devices (recursive)
                    $children_with_devices = wcrb_filter_brands_by_device_types( '', $category->term_id );
                    $has_children = ! empty( $children_with_devices ) ? 'yes' : 'no';
                    $data_attrs .= ' data-has-children="' . $has_children . '"';
                }
            }

            // Get category count (models) - count of rep_devices posts
            $count = isset( $term_counts[ $category->term_id ] ) ? $term_counts[ $category->term_id ] : 0;
            $count_text = $count . '+ models';

            // Get category icon (SVG or image)
            $image_id = get_term_meta( $category->term_id, 'image_id', true );
            $icon_html = '';

            if ( ! empty( $image_id ) ) {
                $image_url = wp_get_attachment_image_url( $image_id, 'full' );
                $icon_html = '<div class="category-icon" style="background-image: url(\'' . esc_url( $image_url ) . '\');"></div>';
            } else {
                // Default SVG icon
                $icon_html = '<div class="category-icon"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M12 6.75a5.25 5.25 0 016.775-5.025.75.75 0 01.313 1.248l-3.32 3.319c.063.475.276.934.641 1.299.365.365.824.578 1.3.64l3.318-3.319a.75.75 0 011.248.313 5.25 5.25 0 01-5.472 6.756c-1.018-.086-1.87.1-2.309.634L7.344 21.3A3.298 3.298 0 112.7 16.657l8.684-7.151c.533-.44.72-1.291.634-2.309A5.342 5.342 0 0112 6.75zM4.117 19.125a.75.75 0 01.75-.75h.008a.75.75 0 01.75.75v.008a.75.75 0 01-.75.75h-.008a.75.75 0 01-.75-.75v-.008z" clip-rule="evenodd" /></svg></div>';
            }

            $_extra_classes = ( $loadtype == 'type' ) ? 'type-category-card' : 'brand-category-card';

            // Build the category card
            $output .= '<a href="#" class="' . esc_attr( $_extra_classes ) . ' category-card ' . esc_attr( $selected ) . '" ' . $data_attrs . ' title="' . esc_attr( $category->name ) . '">';
            $output .= $icon_html;
            $output .= '<div class="category-name">' . esc_html( $category->name ) . '</div>';

            if ( $loadtype == 'brand' ) {
                $output .= '<div class="category-count">' . esc_html( $count_text ) . '</div>';
            }
            $output .= '</a>';
        }

        // Add "Other" category if enabled
        $wcrb_turn_off_other_device_brands = get_option( 'wcrb_turn_off_other_device_brands' );
        $wcrb_turn_off_other_device_brands = ( isset( $_arguments['hideother'] ) && $_arguments['hideother'] == 'YES' ) ? 'on' : $wcrb_turn_off_other_device_brands;

        if ( $wcrb_turn_off_other_device_brands != 'on' ) {
            $data_attrs = '';
            $show_other = true;
            if ( $loadtype == 'type' ) {
                $data_attrs = 'wcrb_device_type_id="type_other"';

                // The "Other" card on a type list follows its own setting, so it can be
                // turned off while "Other" stays available for brands and devices.
                $show_other = ( get_option( 'wcrb_turn_off_other_device_type' ) != 'on' );
            } else {
                $data_attrs = 'wcrb_device_brand_id="brand_other"';
            }

            if ( $show_other ) {
                $output .= wcrb_get_other_category_card_html( $data_attrs, ( $loadtype == 'type' ) ? 'type-category-card' : 'brand-category-card' );
            }
        }

        $output .= '</div><!-- Categories Grid ends -->';

        return $output;
    }
endif;

if ( ! function_exists( 'wp_count_posts_by_term' ) ) :
    /**
     * Helper function to count posts by term
     * 
     * @param int $term_id The term ID
     * @param string $taxonomy The taxonomy name
     * @param string $post_type The post type (default: rep_devices)
     * @return int Count of posts
     */
    function wp_count_posts_by_term( $term_id, $taxonomy, $post_type = 'rep_devices' ) {
        static $cache = array();
        
        $cache_key = $term_id . '_' . $taxonomy . '_' . $post_type;
        
        if ( isset( $cache[$cache_key] ) ) {
            return $cache[$cache_key];
        }
        
        $query = new WP_Query( array(
            'post_type'      => $post_type,
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'tax_query'      => array(
                array(
                    'taxonomy' => $taxonomy,
                    'field'    => 'term_id',
                    'terms'    => $term_id,
                )
            ),
            'no_found_rows'  => false, // We need the count
        ) );
        
        $count = $query->found_posts;
        wp_reset_postdata();
        
        $cache[$cache_key] = $count;
        
        return $count;
    }
endif;

if ( ! function_exists( 'wcrb_generate_services_html' ) ) :
    /**
     * Generate services HTML grid with checkboxes for multiple selection
     * 
     * @param array $args {
     *     Optional. Array of arguments.
     * 
     *     @type int      $device_id    Device post ID
     *     @type string   $device_type  Device type slug or term ID
     *     @type string   $device_brand Device brand slug or term ID
     *     @type int      $limit        Number of services to return
     *     @type string   $orderby      Order by parameter (title, date, meta_value)
     *     @type string   $order        Order direction (ASC, DESC)
     *     @type string   $title        Section title
     *     @type string   $subtitle     Section subtitle
     *     @type bool     $grouped      Group services by service type
     *     @type bool     $show_price   Whether to show service price
     *     @type bool     $show_time    Whether to show time required
     *     @type string   $identifier   Unique identifier for the form
     *     @type bool     $show_other   Whether to show "Other Service" option
     * }
     * @return string HTML content
     */
    function wcrb_generate_services_html( $args = array() ) {
        $defaults = array(
                        'device_id'    => 0,
                        'device_type'  => '',
                        'device_brand' => '',
                        'limit'        => -1,
                        'orderby'      => 'title',
                        'order'        => 'ASC',
                        'title'        => '',
                        'subtitle'     => '',
                        'grouped'      => true,
                        'show_price'   => true,
                        'show_time'    => true,
                        'identifier'   => uniqid( 'services_' ),
                        'show_other'   => true,
                        'post_type'    => 'rep_services',
                        'device_unique_id' => '', // Add this parameter
                    );
        $args = wp_parse_args( $args, $defaults );
        
        // If device_id is provided, get type and brand from it
        if ( ! empty( $args['device_id'] ) ) {
            if ( empty( $args['device_type'] ) ) {
                $args['device_type'] = wcrb_return_device_terms( $args['device_id'], 'device_type' );
            }
            if ( empty( $args['device_brand'] ) ) {
                $args['device_brand'] = wcrb_return_device_terms( $args['device_id'], 'device_brand' );
            }
        }
        
        // Build query arguments
        $query_args = array(
            'post_type'      => $args['post_type'],
            'post_status'    => 'publish',
            'posts_per_page' => $args['limit'],
            'orderby'        => $args['orderby'],
            'order'          => $args['order'],
        );

        // Services marked "Hide from booking form" never reach the customer.
        if ( 'rep_services' === $query_args['post_type'] && function_exists( 'wcrb_service_append_hidden_meta_query' ) ) {
            $query_args['meta_query'] = wcrb_service_append_hidden_meta_query();
        }
        
        // If not grouped, get all services in a simple grid
        if ( ! $args['grouped'] ) {
            $services_query = new WP_Query( $query_args );
            $content = wcrb_render_services_ungrouped( $services_query, $args );
            wp_reset_postdata();
            return $content;
        }
        
        // If grouped, get services by service type
        $content = wcrb_render_services_grouped( $args );
        
        // Fallback: if service_type groups are empty or none matched, show services ungrouped
        if ( '' === trim( $content ) ) {
            $services_query = new WP_Query( $query_args );
            $content = wcrb_render_services_ungrouped( $services_query, $args );
            wp_reset_postdata();
        }
        
        return $content;
    }
endif;

if ( ! function_exists( 'wcrb_render_services_grouped' ) ) :
    /**
     * Render services in grouped layout (accordion by service type)
     */
    function wcrb_render_services_grouped( $args ) {
        // Get service groups
        $service_groups = get_terms( array(
            'taxonomy'   => 'service_type',
            'orderby'    => 'name',
            'order'      => 'ASC',
            'hide_empty' => true,
        ) );
        
        if ( is_wp_error( $service_groups ) || empty( $service_groups ) ) {
            return '';
        }
        
        // Build the group cards first so we can bail out if nothing renders
        $groups_html  = '';
        $has_rendered = false;

        // Fetch every service across all groups in one query (was one per group).
        $services_by_group = wcrb_get_services_by_types( wp_list_pluck( $service_groups, 'term_id' ), $args );
        
        foreach ( $service_groups as $group ) {
            $group_services = isset( $services_by_group[ $group->term_id ] ) ? $services_by_group[ $group->term_id ] : array();
            
            if ( ! empty( $group_services ) ) {
                $has_rendered = true;
                $groups_html .= '<div class="service-group-card">';
                $groups_html .= '<div class="service-group-header" data-group-toggle="' . esc_attr( $group->slug ) . '">';
                $groups_html .= '<h4 class="service-group-title">' . esc_html( $group->name ) . '</h4>';
                $groups_html .= '<span class="service-group-count">' . count( $group_services ) . ' services</span>';
                $groups_html .= '<svg class="group-toggle-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M12.53 16.28a.75.75 0 01-1.06 0l-7.5-7.5a.75.75 0 011.06-1.06L12 14.69l6.97-6.97a.75.75 0 111.06 1.06l-7.5 7.5z" clip-rule="evenodd" /></svg>';
                $groups_html .= '</div>';
                
                $groups_html .= '<div class="service-group-content" id="' . esc_attr( $group->slug ) . '_' . esc_attr( $args['identifier'] ) . '">';
                $groups_html .= '<div class="services-grid">';
                
                foreach ( $group_services as $service ) {
                    // Pass the device_unique_id to the service card renderer
                    $service_args = $args;
                    $service_args['device_unique_id'] = $args['device_unique_id'] ?? '';
                    $groups_html .= wcrb_render_service_card( $service, $service_args );
                }
                
                $groups_html .= '</div>'; // Close services-grid
                $groups_html .= '</div>'; // Close service-group-content
                $groups_html .= '</div>'; // Close service-group-card
            }
        }
        
        // No services rendered in any group -> let the caller fall back to the ungrouped list
        if ( ! $has_rendered ) {
            return '';
        }
        
        $content = '';
        
        // Generate HTML
        $content .= '<!-- Services Grid (Grouped) -->';
        
        // Add header if title or subtitle provided
        if ( ! empty( $args['title'] ) || ! empty( $args['subtitle'] ) ) {
            $content .= '<div class="section-header">';
            if ( ! empty( $args['title'] ) ) {
                $content .= '<h3>' . esc_html( $args['title'] ) . '</h3>';
            }
            if ( ! empty( $args['subtitle'] ) ) {
                $content .= '<p>' . esc_html( $args['subtitle'] ) . '</p>';
            }
            $content .= '</div>';
        }
        
        // Create accordion for grouped services
        $content .= '<div class="services-accordion" data-services-accordion>';
        $content .= $groups_html;
        
        // Add "Other Service" option if enabled
        if ( $args['show_other'] && wcrb_should_show_other_service() ) {
            $content .= wcrb_render_other_service_card( $args );
        }
        
        $content .= '</div>'; // Close services-accordion
        
        return $content;
    }
endif;

if ( ! function_exists( 'wcrb_render_services_ungrouped' ) ) :
    /**
     * Render services in ungrouped layout (simple grid)
     */
    function wcrb_render_services_ungrouped( $services_query, $args ) {
        if ( ! $services_query->have_posts() ) {
            return '';
        }
        
        $content = '';
        
        // Generate HTML
        $content .= '<!-- Services Grid (Ungrouped) -->';
        
        // Add header if title or subtitle provided
        if ( ! empty( $args['title'] ) || ! empty( $args['subtitle'] ) ) {
            $content .= '<div class="section-header">';
            if ( ! empty( $args['title'] ) ) {
                $content .= '<h3>' . esc_html( $args['title'] ) . '</h3>';
            }
            if ( ! empty( $args['subtitle'] ) ) {
                $content .= '<p>' . esc_html( $args['subtitle'] ) . '</p>';
            }
            $content .= '</div>';
        }
        
        $content .= '<div class="services-grid-ungrouped services-grid">';
        
        // First, render regular services
        $has_services = false;
        while ( $services_query->have_posts() ) {
            $services_query->the_post();
            $service_id = get_the_ID();
            
            // Check if service is active
            if ( ! wcrb_is_service_active( $service_id, $args ) ) {
                continue;
            }
            
            $service = array(
                'id'    => $service_id,
                'title' => get_the_title(),
                'price' => wcrb_get_service_price( $service_id, $args ),
                'time'  => get_post_meta( $service_id, '_time_required', true ),
            );
            
            // Pass the device_unique_id to the service card renderer
            $service_args = $args;
            $service_args['device_unique_id'] = $args['device_unique_id'] ?? '';
            $content .= wcrb_render_service_card( $service, $service_args );
            $has_services = true;
        }

        
        // Add "Other Service" option if enabled
        if ( $args['show_other'] && wcrb_should_show_other_service() ) {
            $content .= '<div class="other-service-card-ungrouped">';
            $content .= '<div class="other-service-header">';
            $content .= '<h4 class="other-service-title">' . esc_html__( 'Describe the service you need...', 'computer-repair-shop' ) . '</h4>';
            $content .= '</div>';
            $content .= '<div class="other-service-content">';
            $content .= '<div class="custom-checkbox">';
            
            // Generate unique input names for device association
            $checkbox_name = 'wcrb_selected_services[]';
            $description_name = 'wcrb_other_service_description';
            
            if (isset($args['device_unique_id']) && !empty($args['device_unique_id'])) {
                $checkbox_name = 'wcrb_selected_services[' . $args['device_unique_id'] . '][]';
                $description_name = 'wcrb_other_service_description[' . $args['device_unique_id'] . ']';
            }
            
            $content .= '<input type="checkbox" id="other_service_' . esc_attr( $args['identifier'] ) . '_cb" class="service-checkbox" name="' . $checkbox_name . '" value="other_service">';
            $content .= '<label for="other_service_' . esc_attr( $args['identifier'] ) . '_cb">' . esc_html__( 'Custom Service', 'computer-repair-shop' ) . '</label>';
            $content .= '</div>';
            $content .= '<input type="text" class="other-service-description" name="' . $description_name . '" placeholder="' . esc_attr__( 'Describe the service you need...', 'computer-repair-shop' ) . '">';
            $content .= '</div>';
            $content .= '</div>';
        }
        
        $content .= '</div>'; // Close services-grid-ungrouped
        
        // If no services found at all
        if ( ! $has_services && ! ( $args['show_other'] && wcrb_should_show_other_service() ) ) {
            return '<div class="no-services-message">' . esc_html__( 'No services available for this device.', 'computer-repair-shop' ) . '</div>';
        }
        
        return $content;
    }
endif;

if ( ! function_exists( 'wcrb_render_other_service_card' ) ) : 
    /**
     * Render "Other Service" card for grouped layout
     */
    function wcrb_render_other_service_card( $args ) {
        $content = '';
        
        // Generate unique input name for device association
        $input_name = 'wcrb_other_service_description';
        if (isset($args['device_unique_id']) && !empty($args['device_unique_id'])) {
            $input_name = 'wcrb_other_service_description[' . $args['device_unique_id'] . ']';
        }
        
        $content .= '<div class="service-group-card other-service-card">';
        $content .= '<div class="service-group-header" data-group-toggle="other_service">';
        $content .= '<h4 class="service-group-title">' . esc_html__( 'Other Service', 'computer-repair-shop' ) . '</h4>';
        $content .= '<svg class="group-toggle-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M12.53 16.28a.75.75 0 01-1.06 0l-7.5-7.5a.75.75 0 011.06-1.06L12 14.69l6.97-6.97a.75.75 0 111.06 1.06l-7.5 7.5z" clip-rule="evenodd" /></svg>';
        $content .= '</div>';
        
        $content .= '<div class="service-group-content" id="other_service_' . esc_attr( $args['identifier'] ) . '">';
        $content .= '<div class="other-service-content">';
        $content .= '<div class="custom-checkbox">';
        
        // Also update checkbox name for device association
        $checkbox_name = 'wcrb_selected_services[]';
        if (isset($args['device_unique_id']) && !empty($args['device_unique_id'])) {
            $checkbox_name = 'wcrb_selected_services[' . $args['device_unique_id'] . '][]';
        }
        
        $content .= '<input type="checkbox" id="other_service_' . esc_attr( $args['identifier'] ) . '_cb" class="service-checkbox" name="' . $checkbox_name . '" value="other_service">';
        $content .= '<label for="other_service_' . esc_attr( $args['identifier'] ) . '_cb">' . esc_html__( 'Custom Service', 'computer-repair-shop' ) . '</label>';
        $content .= '</div>';
        $content .= '<input type="text" class="other-service-description" name="' . $input_name . '" placeholder="' . esc_attr__( 'Describe the service you need...', 'computer-repair-shop' ) . '">';
        $content .= '</div>';
        $content .= '</div>';
        $content .= '</div>';
        
        return $content;
    }
endif;

if ( ! function_exists( 'wcrb_should_show_other_service' ) ) : 
    /**
     * Check if "Other Service" should be shown
     */
    function wcrb_should_show_other_service() {
        $wcrb_turn_off_other_service = get_option( 'wcrb_turn_off_other_service' );
        return ( $wcrb_turn_off_other_service != 'on' );
    }
endif;

if ( ! function_exists( 'wcrb_get_services_by_type' ) ) : 
    /**
     * Get services by service type with device-specific pricing
     */
    function wcrb_get_services_by_type( $type_term_id, $args = array() ) {
        $query_args = array(
            'post_type'      => 'rep_services',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'tax_query'      => array(
                array(
                    'taxonomy' => 'service_type',
                    'field'    => 'term_id',
                    'terms'    => $type_term_id,
                ),
            ),
        );

        // Hidden services stay out of the booking form here as well.
        if ( function_exists( 'wcrb_service_append_hidden_meta_query' ) ) {
            $query_args['meta_query'] = wcrb_service_append_hidden_meta_query();
        }
        
        $services_query = new WP_Query( $query_args );
        $services = array();
        
        if ( $services_query->have_posts() ) {
            $service_ids = wp_list_pluck( $services_query->posts, 'ID' );

            // Every service below reads ~6 meta keys; load them once.
            update_meta_cache( 'post', $service_ids );

            foreach ( $services_query->posts as $service_post ) {
                $service_id = (int) $service_post->ID;

                // Check if service is active for this device/type/brand
                if ( wcrb_is_service_active( $service_id, $args ) ) {
                    $services[] = array(
                        'id'    => $service_id,
                        'title' => get_the_title( $service_id ),
                        'price' => wcrb_get_service_price( $service_id, $args ),
                        'time'  => get_post_meta( $service_id, '_time_required', true ),
                    );
                }
            }
        }
        
        wp_reset_postdata();
        return $services;
    }
endif;

if ( ! function_exists( 'wcrb_get_services_by_types' ) ) :
    /**
     * Same result as wcrb_get_services_by_type() for many types, in one query.
     *
     * @param array $type_term_ids service_type term IDs.
     * @param array $args          Device context (device_id / type / brand).
     * @return array<int,array> Services keyed by service_type term ID.
     */
    function wcrb_get_services_by_types( $type_term_ids, $args = array() ) {
        if ( empty( $type_term_ids ) || ! is_array( $type_term_ids ) ) {
            return array();
        }

        $services_query = new WP_Query( array(
            'post_type'      => 'rep_services',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'no_found_rows'  => true,
            'orderby'        => 'title',
            'order'          => 'ASC',
            // "Hide from booking form" services are left out here too.
            'meta_query'     => function_exists( 'wcrb_service_append_hidden_meta_query' ) ? wcrb_service_append_hidden_meta_query() : array(),
            'tax_query'      => array(
                array(
                    'taxonomy' => 'service_type',
                    'field'    => 'term_id',
                    'terms'    => array_map( 'intval', $type_term_ids ),
                ),
            ),
        ) );

        $grouped = array();
        if ( empty( $services_query->posts ) ) {
            return $grouped;
        }

        // One meta query for every service instead of ~6 per service.
        update_meta_cache( 'post', wp_list_pluck( $services_query->posts, 'ID' ) );

        foreach ( $services_query->posts as $service_post ) {
            if ( ! wcrb_is_service_active( $service_post->ID, $args ) ) {
                continue;
            }

            $entry = array(
                'id'    => (int) $service_post->ID,
                'title' => get_the_title( $service_post->ID ),
                'price' => wcrb_get_service_price( $service_post->ID, $args ),
                'time'  => get_post_meta( $service_post->ID, '_time_required', true ),
            );

            $terms = get_the_terms( $service_post->ID, 'service_type' );
            if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
                foreach ( $terms as $term ) {
                    $grouped[ (int) $term->term_id ][] = $entry;
                }
            }
        }

        return $grouped;
    }
endif;

if ( ! function_exists( 'wcrb_is_service_active' ) ) : 
    /**
     * Check if service is active for given device/type/brand
     */
    function wcrb_is_service_active( $service_id, $args ) {
        $device_id = $args['device_id'] ?? 0;
        $device_type = $args['device_type'] ?? '';
        $device_brand = $args['device_brand'] ?? '';

        // Most-specific value wins and does NOT depend on its parents:
        //   device_status > brand_status > type_status > default (active).
        // This lets a device be enabled/disabled on its own, even when its
        // type or brand has no (or a different) setting.
        if ( $device_id ) {
            $device_status = get_post_meta( $service_id, 'device_status_' . $device_id, true );
            if ( $device_status === 'inactive' ) {
                return false;
            }
            if ( $device_status === 'active' ) {
                return true;
            }
        }

        if ( $device_brand ) {
            // Type-scoped brand override wins over the legacy global brand key.
            $type_key     = intval( $device_type );
            $brand_status = get_post_meta( $service_id, 'brand_status_' . $type_key . '_' . $device_brand, true );
            if ( $brand_status === 'inactive' ) {
                return false;
            }
            if ( $brand_status === 'active' ) {
                return true;
            }

            $brand_status = get_post_meta( $service_id, 'brand_status_' . $device_brand, true );
            if ( $brand_status === 'inactive' ) {
                return false;
            }
            if ( $brand_status === 'active' ) {
                return true;
            }
        }

        if ( $device_type ) {
            $type_status = get_post_meta( $service_id, 'type_status_' . $device_type, true );
            if ( $type_status === 'inactive' ) {
                return false;
            }
            if ( $type_status === 'active' ) {
                return true;
            }
        }

        // Default to active when nothing is set along the chain.
        return true;
    }
endif;

if ( ! function_exists( 'wcrb_get_service_price' ) ) : 
    /**
     * Get service price based on device/type/brand hierarchy
     */
    function wcrb_get_service_price( $service_id, $args ) {
        $device_id    = $args['device_id'] ?? 0;
        $device_type  = $args['device_type'] ?? '';
        $device_brand = $args['device_brand'] ?? '';
        
        $base_price = get_post_meta( $service_id, '_cost', true );
        $price      = $base_price;

        // Lowest priority: type price.
        if ( $device_type ) {
            $type_price = get_post_meta( $service_id, 'type_price_' . $device_type, true );
            if ( $type_price !== '' && $type_price !== false ) {
                $price = $type_price;
            }
        }

        // Brand price (legacy global first, then type+brand overrides it).
        if ( $device_brand ) {
            $brand_price = get_post_meta( $service_id, 'brand_price_' . $device_brand, true );
            if ( $brand_price !== '' && $brand_price !== false ) {
                $price = $brand_price;
            }

            $scoped_brand_price = get_post_meta( $service_id, 'brand_price_' . intval( $device_type ) . '_' . $device_brand, true );
            if ( $scoped_brand_price !== '' && $scoped_brand_price !== false ) {
                $price = $scoped_brand_price;
            }
        }

        // Highest priority: device price.
        if ( $device_id ) {
            $device_price = get_post_meta( $service_id, 'device_price_' . $device_id, true );
            if ( $device_price !== '' && $device_price !== false ) {
                $price = $device_price;
            }
        }

        return $price;
    }
endif;

if ( ! function_exists( 'wcrb_render_service_card' ) ) : 
    /**
     * Render a single service card
     */
    function wcrb_render_service_card( $service, $args ) {
        $content = '<div class="service-card">';
        $content .= '<div class="service-selector">';
        
        $checkbox_id = 'service_' . $service['id'] . '_' . $args['identifier'];
        
        // Check if we have a device unique ID to associate services with
        $input_name = 'wcrb_selected_services[]';
        if (isset($args['device_unique_id']) && !empty($args['device_unique_id'])) {
            $input_name = 'wcrb_selected_services[' . esc_attr($args['device_unique_id']) . '][]';
        }
        
        $content .= '<input type="checkbox" id="' . esc_attr( $checkbox_id ) . '" class="service-checkbox" name="' . $input_name . '" value="' . esc_attr( $service['id'] ) . '">';
        
        // If we have a device unique ID, also add a hidden input to store the relationship
        if (isset($args['device_unique_id']) && !empty($args['device_unique_id'])) {
            $content .= '<input type="hidden" name="wcrb_service_device_relation[' . esc_attr($args['device_unique_id']) . '][]" value="' . esc_attr( $service['id'] ) . '">';
        }
        
        $content .= '<label for="' . esc_attr( $checkbox_id ) . '" class="service-label">';
        
        $content .= '<div class="service-title">' . esc_html( $service['title'] ) . '</div>';
        
        if ( $args['show_time'] && ! empty( $service['time'] ) ) {
            $content .= '<div class="service-meta">';
            $content .= '<span class="service-time"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" width="14" height="14" aria-hidden="true" focusable="false"><path fill-rule="evenodd" d="M12 2.25c-5.385 0-9.75 4.365-9.75 9.75s4.365 9.75 9.75 9.75 9.75-4.365 9.75-9.75S17.385 2.25 12 2.25zM12.75 6a.75.75 0 00-1.5 0v6c0 .414.336.75.75.75h4.5a.75.75 0 000-1.5h-3.75V6z" clip-rule="evenodd" /></svg> ' . esc_html( $service['time'] ) . '</span>';
            $content .= '</div>';
        }
        
        if ( $args['show_price'] && ! empty( $service['price'] ) ) {
            $wcrb_turn_off_service_price = get_option( 'wcrb_turn_off_service_price' );
            if ( $wcrb_turn_off_service_price != 'on' ) {
                $content .= '<div class="service-price">' . wc_cr_currency_format( $service['price'] ) . '</div>';
            }
        }
        
        $content .= '</label>';
        $content .= '</div>'; // Close service-selector
        $content .= '</div>'; // Close service-card
        
        return $content;
    }
endif;

if ( ! function_exists( 'wcrb_filter_brands_by_device_types' ) ) : 
    function wcrb_filter_brands_by_device_types( $selected_device_type = '', $parent_id = 0 ) {
        // 1. Get all brands at the specified parent level
        $args = array(
            'taxonomy'   => 'device_brand',
            'parent'     => $parent_id,
            'hide_empty' => false,
            'orderby'    => 'name',
            'order'      => 'ASC'
        );
        $all_brands = get_terms( $args );
        if ( is_wp_error( $all_brands ) || empty( $all_brands ) ) {
            return array();
        }

        $filtered = array();
        foreach ( $all_brands as $brand ) {
            // Skip if disabled in booking
            $term_meta = get_option( "taxonomy_{$brand->term_id}" );
            if ( isset( $term_meta['wcrb_disable_in_booking'] ) && $term_meta['wcrb_disable_in_booking'] == 'yes' ) {
                continue;
            }

            // Check if this brand (or its children) has devices
            $has_devices = false;

            // 2a. Check if brand itself has devices
            $device_count = wp_count_posts_by_term( $brand->term_id, 'device_brand', 'rep_devices' );
            if ( $device_count > 0 ) {
                $has_devices = true;
            }

            // 2b. If not, check its children recursively
            if ( ! $has_devices ) {
                $child_brands = get_terms( array(
                    'taxonomy'   => 'device_brand',
                    'parent'     => $brand->term_id,
                    'hide_empty' => false,
                    'fields'     => 'ids'
                ) );
                if ( ! empty( $child_brands ) ) {
                    foreach ( $child_brands as $child_id ) {
                        $child_count = wp_count_posts_by_term( $child_id, 'device_brand', 'rep_devices' );
                        if ( $child_count > 0 ) {
                            $has_devices = true;
                            break;
                        }
                    }
                }
            }

            // 3. If type filter is applied, also check that type
            if ( $has_devices && ! empty( $selected_device_type ) ) {
                // Check if any device of this brand (or children) has the selected type
                $brand_ids = array( $brand->term_id );
                $children = get_term_children( $brand->term_id, 'device_brand' );
                if ( ! is_wp_error( $children ) && ! empty( $children ) ) {
                    $brand_ids = array_merge( $brand_ids, $children );
                }

                $type_query = new WP_Query( array(
                    'post_type'      => 'rep_devices',
                    'posts_per_page' => 1,
                    'fields'         => 'ids',
                    'tax_query'      => array(
                        'relation' => 'AND',
                        array(
                            'taxonomy' => 'device_brand',
                            'field'    => 'term_id',
                            'terms'    => $brand_ids,
                            'operator' => 'IN'
                        ),
                        array(
                            'taxonomy' => 'device_type',
                            'field'    => 'term_id',
                            'terms'    => $selected_device_type
                        )
                    ),
                    'meta_query' => array(
                        'relation' => 'OR',
                        array( 'key' => '_disable_in_booking_form', 'compare' => 'NOT EXISTS' ),
                        array( 'key' => '_disable_in_booking_form', 'value' => 'yes', 'compare' => '!=' )
                    )
                ) );
                $has_devices = $type_query->have_posts();
                wp_reset_postdata();
            }

            if ( $has_devices ) {
                $filtered[] = $brand;
            }
        }
        return $filtered;
    }
endif;

if ( ! function_exists( 'wcrb_ajax_filter_brands_by_type' ) ) :
    add_action('wp_ajax_wcrb_filter_brands_by_type', 'wcrb_ajax_filter_brands_by_type');
    add_action('wp_ajax_nopriv_wcrb_filter_brands_by_type', 'wcrb_ajax_filter_brands_by_type');

    function wcrb_ajax_filter_brands_by_type() {
        check_ajax_referer( 'wcrb_booking_nonce', 'nonce' );
        
        $device_type_id = isset( $_POST['device_type_id'] ) ? intval( $_POST['device_type_id'] ) : 0;
        $parent_id      = isset( $_POST['parent_id'] ) ? intval( $_POST['parent_id'] ) : 0;
        $parent_name    = isset( $_POST['parent_name'] ) ? sanitize_text_field( $_POST['parent_name'] ) : '';
        $filter_only    = isset( $_POST['filter_only'] ) ? (bool) intval( $_POST['filter_only'] ) : false;

        // Get filtered brands at this parent level
        $brands = wcrb_filter_brands_by_device_types( $device_type_id, $parent_id );

        // The devices screen asks for the sub-brands of the brand just chosen,
        // to offer them as an optional filter (the grid itself is loaded by
        // wcrb_get_devices_by_filters). No cards are rendered in that case.
        if ( $filter_only ) {
            $items = array();
            if ( ! empty( $brands ) && ! is_wp_error( $brands ) ) {
                foreach ( $brands as $brand ) {
                    $items[] = array(
                        'id'   => $brand->term_id,
                        'name' => $brand->name,
                    );
                }
            }
            wp_send_json_success( array(
                'filter_only' => true,
                'items'       => $items,
            ) );
        }
        
        $html = '';
        if ( ! empty( $brands ) && ! is_wp_error( $brands ) ) {
            $html .= '<div class="categories-grid">';
            
            // Brands are shown one level at a time. Sub-brands are no longer a
            // separate step: picking a brand loads all of its devices, and any
            // sub-brands are offered as an optional filter on the devices screen.

            // Loop through brands and build cards
            foreach ( $brands as $brand ) {
                // Check if this brand has children that also have devices
                $children_has_devices = wcrb_filter_brands_by_device_types( $device_type_id, $brand->term_id );
                $has_children = ! empty( $children_has_devices ) ? 'yes' : 'no';

                // Get count of devices for this brand (direct only, for display)
                $count = wp_count_posts_by_term( $brand->term_id, 'device_brand', 'rep_devices' );
                $count_text = $count . '+ models';

                // Icon
                $image_id = get_term_meta( $brand->term_id, 'image_id', true );
                $icon_html = '';
                if ( ! empty( $image_id ) ) {
                    $image_url = wp_get_attachment_image_url( $image_id, 'full' );
                    $icon_html = '<div class="category-icon" style="background-image: url(\'' . esc_url( $image_url ) . '\');"></div>';
                } else {
                    $icon_html = '<div class="category-icon"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M12 6.75a5.25 5.25 0 016.775-5.025.75.75 0 01.313 1.248l-3.32 3.319c.063.475.276.934.641 1.299.365.365.824.578 1.3.64l3.318-3.319a.75.75 0 011.248.313 5.25 5.25 0 01-5.472 6.756c-1.018-.086-1.87.1-2.309.634L7.344 21.3A3.298 3.298 0 112.7 16.657l8.684-7.151c.533-.44.72-1.291.634-2.309A5.342 5.342 0 0112 6.75zM4.117 19.125a.75.75 0 01.75-.75h.008a.75.75 0 01.75.75v.008a.75.75 0 01-.75.75h-.008a.75.75 0 01-.75-.75v-.008z" clip-rule="evenodd" /></svg></div>';
                }

                $html .= '<a href="#" class="brand-category-card category-card" 
                            data-has-children="'. $has_children .'"
                            wcrb_device_type_id="'. esc_attr( $device_type_id ) .'" 
                            wcrb_device_brand_id="' . esc_attr( $brand->term_id ) . '" 
                            title="' . esc_attr( $brand->name ) . '">';
                $html .= $icon_html;
                $html .= '<div class="category-name">' . esc_html( $brand->name ) . '</div>';
                $html .= '<div class="category-count">' . esc_html( $count_text ) . '</div>';
                $html .= '</a>';
            }

            // "Other" category only when parent_id == 0 (top level)
            if ( $parent_id == 0 ) {
                $wcrb_turn_off_other_device_brands = get_option( 'wcrb_turn_off_other_device_brands' );

                // When a type was picked, this "Other brand" card adds a custom device
                // without a real brand, so it also follows the "Other type" setting.
                $wcrb_turn_off_other_device_type = get_option( 'wcrb_turn_off_other_device_type' );
                if ( $wcrb_turn_off_other_device_type == 'on' && ! empty( $device_type_id ) ) {
                    $wcrb_turn_off_other_device_brands = 'on';
                }

                if ( $wcrb_turn_off_other_device_brands != 'on' ) {
                    $html .= wcrb_get_other_category_card_html(
                        'wcrb_device_type_id="' . esc_attr( $device_type_id ) . '" wcrb_device_brand_id="brand_other"',
                        'brand-category-card'
                    );
                }
            }

            $html .= '</div>'; // end categories-grid
        } else {
            $html = '<div class="no-brands-message">' . esc_html__( 'No brands found for this device type.', 'computer-repair-shop' ) . '</div>';
        }
        
        wp_send_json_success( array(
            'html'       => $html,
            'has_brands' => ! empty( $brands ) && ! is_wp_error( $brands ),
        ) );
    }
endif;

if ( ! function_exists( 'wcrb_ajax_get_device_fields' ) ) :
    add_action('wp_ajax_wcrb_get_device_fields', 'wcrb_ajax_get_device_fields');
    add_action('wp_ajax_nopriv_wcrb_get_device_fields', 'wcrb_ajax_get_device_fields');

    function wcrb_ajax_get_device_fields() {
        check_ajax_referer( 'wcrb_booking_nonce', 'nonce' );
        
        $device_id = isset( $_POST['device_id'] ) ? sanitize_text_field( $_POST['device_id'] ) : 0;
        $type_id = isset( $_POST['type_id'] ) ? sanitize_text_field( $_POST['type_id'] ) : 0;
        $brand_id = isset( $_POST['brand_id'] ) ? sanitize_text_field( $_POST['brand_id'] ) : 0;
        $is_other = isset( $_POST['is_other'] ) ? sanitize_text_field( $_POST['is_other'] ) : false;
        
        $html = '';
        
        if ( $device_id === 'other' || $is_other === 'true' || $is_other === true ) {
            // For "Other" device
            $html = wcrb_render_device_fields( 0, $type_id, $brand_id, true );
        } else if ( $device_id > 0 ) {
            $device = get_post( $device_id );
            if ( $device && $device->post_status === 'publish' ) {
                $html = wcrb_render_device_fields( $device_id, $type_id, $brand_id, false );
            }
        }
        
        wp_send_json_success( array(
            'html' => $html,
            'device_id' => $device_id,
            'device_name' => $device_id > 0 ? get_the_title( $device_id ) : __( 'Other Device', 'computer-repair-shop' )
        ) );
    }
endif;

if ( ! function_exists( 'wcrb_render_device_fields' ) ) : 
    /**
     * Render device input fields
     */
    function wcrb_render_device_fields( $device_id, $type_id, $brand_id, $is_other = false ) {
        global $WCRB_MANAGE_DEVICES;
        
        $unique_id            = uniqid( 'device_' );
        $device_label         = get_option( 'wc_device_label', esc_html__( 'Device', 'computer-repair-shop' ) );
        $device_id_imei_label = get_option( 'wc_device_id_imei_label', esc_html__( 'ID/IMEI', 'computer-repair-shop' ) );
        $note_label           = get_option( 'wc_note_label', esc_html__( 'Note', 'computer-repair-shop' ) );
        $pin_code_label       = get_option( 'wc_pin_code_label', esc_html__( 'Pin Code/Password', 'computer-repair-shop' ) );
        
        $html = '<div class="device-fields-row" data-device-row-id="' . esc_attr( $unique_id ) . '">';
        $html .= '<input type="hidden" name="device_unique_ids[]" value="' . esc_attr( $unique_id ) . '">';
        $html .= '<div class="device-fields-header">';
        $html .= '<h4>' . ( $is_other ? sprintf( /* translators: %s: device label from Settings */ esc_html__( 'Custom %s', 'computer-repair-shop' ), esc_html( $device_label ) ) : esc_html( get_the_title( $device_id ) ) ) . '</h4>';
        $html .= '<button type="button" class="theremovebtnn remove-device-btn" data-device-row-id="' . esc_attr( $unique_id ) . '">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" 
                        fill="none" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>';
        $html .= '</div>';
        
        $html .= '<div class="device-fields-grid">';
        
        // Device name - different handling for "Other" vs regular device
        $html .= '<div class="device-field">';
        $html .= '<label>' . esc_html( $device_label ) . '</label>';
        
        if ( $is_other ) {
            // For "Other" device, we need to capture the name
            $html .= '<input type="text" name="book_deivce_name_other[]" class="device-name-input" placeholder="' . esc_attr__( 'Enter device name', 'computer-repair-shop' ) . '" required>';
            $html .= '<input type="hidden" name="book_deivce_id[]" value="">';
        } else {
            // For regular device, show read-only name
            $html .= '<input type="text" value="' . esc_attr( get_the_title( $device_id ) ) . '" readonly class="device-name-input">';
            $html .= '<input type="hidden" name="book_deivce_id[]" value="' . esc_attr( $device_id ) . '">';
            $html .= '<input type="hidden" name="book_deivce_name_other[]" value="NOT_TO_USE">';
        }
        $html .= '</div>';
        
        // Hidden type and brand IDs - different handling for "Other" vs regular
        if ( $type_id ) {
            if ( $is_other ) {
                $html .= '<input type="hidden" name="book_device_other_type[]" value="' . esc_attr( $type_id ) . '">';
                $html .= '<input type="hidden" name="book_deivce_type[]" value="">';
            } else {
                $html .= '<input type="hidden" name="book_deivce_type[]" value="' . esc_attr( $type_id ) . '">';
                $html .= '<input type="hidden" name="book_device_other_type[]" value="">';
            }
        }
        
        if ( $brand_id ) {
            if ( $is_other ) {
                $html .= '<input type="hidden" name="book_device_other_brand[]" value="' . esc_attr( $brand_id ) . '">';
                $html .= '<input type="hidden" name="book_deivce_brand[]" value="">';
            } else {
                $html .= '<input type="hidden" name="book_deivce_brand[]" value="' . esc_attr( $brand_id ) . '">';
                $html .= '<input type="hidden" name="book_device_other_brand[]" value="">';
            }
        }
        
        // Serial number/IMEI
        $wcrb_turn_off_idimei_booking = get_option( 'wcrb_turn_off_idimei_booking' );
        if ( $wcrb_turn_off_idimei_booking != 'on' ) {
            $html .= '<div class="device-field">';
            $html .= '<label>' . esc_html( $device_label ) . ' ' . esc_html( $device_id_imei_label ) . '</label>';
            $html .= '<input type="text" name="book_device_serial_num[]" class="device-serial-input" placeholder="' . esc_attr__( 'Enter serial/IMEI number', 'computer-repair-shop' ) . '">';
            $html .= '</div>';
        }
        
        // Pin code/password
        $wc_pin_code_field = get_option( 'wc_pin_code_field' );
        if ( $wc_pin_code_field == 'on' ) {
            $html .= '<div class="device-field">';
            $html .= '<label>' . esc_html( $pin_code_label ) . '</label>';
            $html .= '<input type="text" name="book_device_pincode[]" class="device-pincode-input" placeholder="' . esc_attr__( 'Enter pin code/password', 'computer-repair-shop' ) . '">';
            $html .= '</div>';
        }
        
        // Note
        $html .= '<div class="device-field">';
        $html .= '<label>' . esc_html( $device_label ) . ' ' . esc_html( $note_label ) . '</label>';
        $html .= '<input type="text" name="book_device_note[]" class="device-note-input" placeholder="' . esc_attr__( 'Any additional notes', 'computer-repair-shop' ) . '">';
        $html .= '</div>';
        
        // Extra device input fields
        if ( isset( $WCRB_MANAGE_DEVICES ) && method_exists( $WCRB_MANAGE_DEVICES, 'return_extra_device_input_fields' ) ) {
            $extra_fields = $WCRB_MANAGE_DEVICES->return_extra_device_input_fields( 'frontend' );
            $html .= $extra_fields;
        }
        $html .= '<input type="hidden" name="data_identifier[]" value="' . esc_attr( $unique_id ) . '" />';
        $html .= '</div>'; // End device-fields-grid
        $html .= '</div>'; // End device-fields-row
        
        return $html;
    }
endif;

if ( ! function_exists( 'wcrb_render_booking_summary' ) ) : 
    /**
     * Render booking summary section
     */
    function wcrb_render_booking_summary( $_services ) {
        $_services = ( $_services == 'YES' ) ? true : false;
        
        if ( $_services ) {
            $html = '<div class="booking-summary-section" id="bookingSummary">';    
        } else {
            $html = '<div class="booking-summary-section" id="bookingSummary" style="display: none;">';
        }
        $html .= '<div class="summary-header">';
        $html .= '<h3><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg> ' . esc_html__( 'Your Booking Summary', 'computer-repair-shop' ) . '</h3>';
        $html .= '<button type="button" class="toggle-summary-btn"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="18 15 12 9 6 15"></polyline></svg></button>';
        $html .= '</div>';
        
        $html .= '<div class="summary-content">';
        
        // Summary items will be added via JavaScript
        $html .= '<div class="summary-empty">';
        $html .= '<p>' . esc_html__( 'No items added yet. Select a service to get started.', 'computer-repair-shop' ) . '</p>';
        $html .= '</div>';
        
        $html .= '<div class="summary-items" style="display: none;"><div class="summary-item">
                        <span class="item-label">Device Type:</span>
                        <span class="item-value">Phone</span>
                        <button type="button" class="edit-item-btn" data-type="type">Edit</button>
                    </div></div>';
        
        $html .= '</div>'; // End summary-content
        
        $html .= '<div class="summary-footer">';

        $wcrb_turn_off_service_price = get_option( 'wcrb_turn_off_service_price' );
        if ( $wcrb_turn_off_service_price != 'on' ) {
            $html .= '<div class="summary-total">';
            $html .= '<span>' . esc_html__( 'Estimated Total:', 'computer-repair-shop' ) . '</span>';
            // Starts as "not calculated" - updateServiceSummary() replaces it once
            // priced services are picked, so a bare 0 is never presented as the estimate.
            $html .= '<span class="total-amount is-pending">' . esc_html__( 'Not calculated yet', 'computer-repair-shop' ) . '</span>';
            $html .= '<p class="summary-total-note" style="display: none;"></p>';
            $html .= '</div>';
        }
    

        $html .= '<div class="summary-actions">';
        $html .= wcrb_booking_action_buttons( $_services );
        $html .= '</div>';
        $html .= '</div>'; // End summary-footer
        
        $html .= '</div>'; // End booking-summary-section
        
        return $html;
    }
endif;

if ( ! function_exists( 'wcrb_ajax_get_devices_by_filters' ) ) : 
    // AJAX to get devices by type and brand
    add_action('wp_ajax_wcrb_get_devices_by_filters', 'wcrb_ajax_get_devices_by_filters');
    add_action('wp_ajax_nopriv_wcrb_get_devices_by_filters', 'wcrb_ajax_get_devices_by_filters');

    function wcrb_ajax_get_devices_by_filters() {
        check_ajax_referer('wcrb_booking_nonce', 'nonce');
        
        $type_id = isset($_POST['type_id']) ? sanitize_text_field($_POST['type_id']) : 0;
        $brand_id = isset($_POST['brand_id']) ? sanitize_text_field($_POST['brand_id']) : 0;
        
        $_devicelabel = get_option( 'wc_device_label', esc_html__( 'Device', 'computer-repair-shop' ) );

        // Check if "Other" was selected
        if ($brand_id === 'brand_other' || $type_id === 'type_other') {
            // For "Other", return the device fields directly
            $html = wcrb_render_device_fields(0, $type_id, $brand_id, true);
            
            wp_send_json_success(array(
                'html' => $html,
                'is_other' => true,
                'type_id' => $type_id,
                'brand_id' => $brand_id
            ));
        }
        
        // Build query
        $args = array(
            'post_type' => 'rep_devices',
            'posts_per_page' => -1,
            'post_status' => 'publish',
            'orderby' => 'title',
            'order' => 'ASC',
            'meta_query' => array(
                array(
                    'relation' => 'OR',
                    array(
                        'key' => '_disable_in_booking_form',
                        'compare' => 'NOT EXISTS'
                    ),
                    array(
                        'key' => '_disable_in_booking_form',
                        'value' => 'yes',
                        'compare' => '!='
                    )
                )
            )
        );
        
        // Add taxonomy filters
        $tax_query = array();
        
        $attr = '';
        if ($type_id > 0) {
            $tax_query[] = array(
                'taxonomy' => 'device_type',
                'field' => 'term_id',
                'terms' => $type_id
            );
            $attr .= 'data-type-id="' . esc_attr($type_id) . '" ';
        }
        
        if ($brand_id > 0) {
            $tax_query[] = array(
                'taxonomy' => 'device_brand',
                'field' => 'term_id',
                'terms' => $brand_id
            );
            $attr .= 'data-brand-id="' . esc_attr($brand_id) . '" ';
        }
        
        if (!empty($tax_query)) {
            if (count($tax_query) > 1) {
                $tax_query['relation'] = 'AND';
            }
            $args['tax_query'] = $tax_query;
        }
        
        $query = new WP_Query($args);
        $html = '';
        
        if ($query->have_posts()) {
            $html .= '<div class="devices-grid">';
            
            while ($query->have_posts()) {
                $query->the_post();
                $device_id = get_the_ID();
                
                $device_name = get_the_title();
                $device_brand = '';
                
                $brand_terms = wp_get_post_terms($device_id, 'device_brand');
                if (!is_wp_error($brand_terms) && !empty($brand_terms)) {
                    $device_brand = $brand_terms[0]->name;
                }
                
                $device_image = '';
                if (has_post_thumbnail()) {
                    $device_image = get_the_post_thumbnail_url($device_id, 'medium');
                } else {
                    $color_hash = substr(md5($device_name), 0, 6);
                    $color = $color_hash;
                    $text_color = (hexdec($color_hash) > 0xffffff / 2) ? 'ffffff' : '000000';
                    $clean_name = urlencode(str_replace(' ', '+', $device_name));
                    $device_image = "https://placehold.co/200x120/{$color}/{$text_color}?text={$clean_name}";
                }
                
                $html .= '<div class="device-card" '. $attr .' data-device-id="' . esc_attr($device_id) . '">';
                if (!empty($device_brand)) {
                    $html .= '<div class="device-brand">' . esc_html($device_brand) . '</div>';
                }
                $html .= '<div class="device-model">' . esc_html($device_name) . '</div>';
                $html .= '<img src="' . esc_url($device_image) . '" alt="' . esc_attr($device_name) . '" class="device-image" loading="lazy" decoding="async">';
                $html .= '</div>';
            }
            
            // Add "Other" device option at the end
            $html .= wcrb_get_other_device_card_html( $_devicelabel );
            
            $html .= '</div>';
        } else {
            // No devices found, show "Other" option only
            $html = '<div class="devices-grid">';
            $html .= wcrb_get_other_device_card_html( $_devicelabel );
            $html .= '</div>';
        }
        
        wp_reset_postdata();
        
        wp_send_json_success(array(
            'html' => $html,
            'is_other' => false,
            'count' => $query->found_posts
        ));
    }
endif;

if ( ! function_exists( 'wcrb_ajax_get_device_services' ) ) : 
    // AJAX to get services for device
    add_action('wp_ajax_wcrb_get_device_services', 'wcrb_ajax_get_device_services');
    add_action('wp_ajax_nopriv_wcrb_get_device_services', 'wcrb_ajax_get_device_services');

    function wcrb_ajax_get_device_services() {
        check_ajax_referer('wcrb_booking_nonce', 'nonce');
        
        $device_id = isset($_POST['device_id']) ? intval($_POST['device_id']) : 0;
        $device_unique_id = isset($_POST['device_unique_id']) ? sanitize_text_field($_POST['device_unique_id']) : uniqid('device_');
        
        $groupedservices = ( isset( $_POST['grouped_services'] ) && $_POST['grouped_services'] === 'YES' ) ? true : false;
        // Generate services HTML using existing function
        $args = array(
            'device_id'  => $device_id,
            'grouped'    => $groupedservices,
            'show_price' => true,
            'show_time'  => true,
            'show_other' => true,
            'device_unique_id' => $device_unique_id, // Pass the unique ID
        );

        $args['device_type']  = ( isset( $_POST['type_id'] ) && ! empty( $_POST['type_id'] ) ) ? sanitize_text_field( $_POST['type_id'] ) : '';
        $args['device_brand'] = ( isset( $_POST['brand_id'] ) && ! empty( $_POST['brand_id'] ) ) ? sanitize_text_field( $_POST['brand_id'] ) : '';

        $html = wcrb_generate_services_html( $args );
        
        wp_send_json_success(array('html' => $html));
    }
endif;

if ( ! function_exists( 'wcrb_generate_appointment_options' ) ) :
    /**
     * Generate appointment/collection options HTML using saved settings
     * 
     * @param array $args Optional arguments
     * @return string HTML content
     */
    function wcrb_generate_appointment_options( $args = array() ) {
        $defaults = array(
            'title'        => __( 'How would you like us to handle your repair?', 'computer-repair-shop' ),
            'subtitle'     => __( 'Choose the option that works best for you', 'computer-repair-shop' ),
            'show_images'  => true,
            'selected'     => '',
        );
        $args = wp_parse_args( $args, $defaults );
        
        // Get enabled appointment options
        $saved_enabled_options = get_option('wcrb_appointment_options_enabled', 'store,pickup,onsite,ship');
        $enabled_options_array = explode(',', $saved_enabled_options);
        $enabled_options_array = array_map('trim', $enabled_options_array);
        
        // If no options enabled, return empty
        if (empty($enabled_options_array)) {
            return '';
        }
        
        // Define all possible appointment options with defaults
        $all_appointment_options = array(
            'store' => array(
                'title' => __( 'Come by our store', 'computer-repair-shop' ),
                'description' => __( 'Bring your device to our repair center at your convenience', 'computer-repair-shop' ),
                'icon' => 'store',
            ),
            'ship' => array(
                'title' => __( 'Ship device to us', 'computer-repair-shop' ),
                'description' => __( 'We\'ll provide shipping labels and instructions', 'computer-repair-shop' ),
                'icon' => 'shipping',
                'has_terms' => true,
            ),
            'pickup' => array(
                'title' => __( 'Let us pickup your device', 'computer-repair-shop' ),
                'description' => __( 'Schedule a pickup from your home or office', 'computer-repair-shop' ),
                'icon' => 'pickup',
            ),
            'onsite' => array(
                'title' => __( 'Repair on your location', 'computer-repair-shop' ),
                'description' => __( 'Our technician will come to your location', 'computer-repair-shop' ),
                'icon' => 'onsite',
            )
        );
        $_defaultterms = 'default terms';

        // Filter to show only enabled options
        $appointment_options = array();
        foreach ($enabled_options_array as $option_key) {
            if (isset($all_appointment_options[$option_key])) {
                $appointment_options[$option_key] = $all_appointment_options[$option_key];
                
                // Get custom titles and descriptions from settings
                $custom_title = get_option('wcrb_appointment_option_' . $option_key . '_title');
                $custom_description = get_option('wcrb_appointment_option_' . $option_key . '_description');
                
                if (!empty($custom_title)) {
                    $appointment_options[$option_key]['title'] = $custom_title;
                }
                if (!empty($custom_description)) {
                    $appointment_options[$option_key]['description'] = $custom_description;
                }
                
                // Get terms for shipping option
                if ($option_key === 'ship') {
                    $terms = get_option('wcrb_appointment_option_ship_terms');
                    $appointment_options[$option_key]['terms'] = $_defaultterms;
                    if (!empty($terms)) {
                        $appointment_options[$option_key]['terms'] = $terms;
                    }
                }
            }
        }
        
        // If only one option is enabled, auto-select it
        if (count($appointment_options) === 1) {
            $first_key = array_key_first($appointment_options);
            $args['selected'] = $first_key;
        }
        
        $html = '';
        
        // Section header
        $html .= '<div class="appointment-options-section" data-section="appointment_options" style="display: none;">';
        $html .= '<div class="section-header sectionheader">';
        $html .= '<h2>' . esc_html( $args['title'] ) . '</h2>';
        if ( ! empty( $args['subtitle'] ) ) {
            $html .= '<p>' . esc_html( $args['subtitle'] ) . '</p>';
        }
        $html .= '</div>';
        
        // Appointment options grid
        $html .= '<div class="appointment-options-grid">';
        
        foreach ( $appointment_options as $key => $option ) {
            $is_selected = ( $args['selected'] === $key ) ? 'selected' : '';
            $icon_html = wcrb_get_appointment_icon( $option['icon'] );
            
            $html .= '<div class="appointment-option-card ' . esc_attr( $is_selected ) . '" data-option-type="' . esc_attr( $key ) . '">';
            $html .= '<div class="appointment-option-header">';
            $html .= '<div class="appointment-option-icon">' . $icon_html . '</div>';
            $html .= '<div class="appointment-option-selector">';
            $html .= '<input type="radio" id="appointment_option_' . esc_attr( $key ) . '" 
            name="appointment_option" 
            value="' . esc_attr( $key ) . '" ' . checked( $args['selected'], $key, false ) . ' required>';
            $html .= '<label for="appointment_option_' . esc_attr( $key ) . '"></label>';
            $html .= '</div>';
            $html .= '</div>';
            $html .= '<div class="appointment-option-content">';
            $html .= '<h4 class="appointment-option-title">' . esc_html( $option['title'] ) . '</h4>';
            $html .= '<p class="appointment-option-description">' . esc_html( $option['description'] ) . '</p>';
            $html .= '</div>';
            
            // Shipping terms (only for ship option)
            if (isset($option['has_terms']) && $option['has_terms']) {
                $html .= '<div class="appointment-option-terms" style="display: none;">';
                $html .= '<div class="terms-header">';
                $html .= '<h5>' . __('Shipping Terms & Instructions', 'computer-repair-shop') . '</h5>';
                $html .= '</div>';
                $html .= '<div class="terms-content">';
                $html .= '<p>' . nl2br(esc_html($option['terms'])) . '</p>';
                $html .= '</div>';
                $html .= '</div>';
            }
            
            $html .= '</div>'; // Close appointment-option-card
        }
        
        $html .= '</div>'; // Close appointment-options-grid
        
        // Terms agreement for shipping
        $html .= '<div class="shipping-terms-agreement" style="display: none;">';
        $html .= '<div class="terms-checkbox">';
        $html .= '<input type="checkbox" id="agree_shipping_terms" name="agree_shipping_terms" required>';
        $html .= '<label for="agree_shipping_terms">';
        $html .= __('I have read and agree to the shipping terms and instructions above.', 'computer-repair-shop');
        $html .= '</label>';
        $html .= '</div>';
        $html .= '</div>';
        
        $html .= '</div>'; // Close appointment-options-section
        
        return $html;
    }
endif;

if ( ! function_exists( 'wcrb_get_appointment_icon' ) ) :
    /**
     * Get SVG icon for appointment option
     */
    function wcrb_get_appointment_icon( $icon_type ) {
        $icons = array(
            'store' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M5.223 2.25c-.497 0-.974.198-1.325.55l-1.3 1.298A3.75 3.75 0 007.5 9.75c.627.47 1.406.75 2.25.75.844 0 1.624-.28 2.25-.75.626.47 1.406.75 2.25.75.844 0 1.623-.28 2.25-.75a3.75 3.75 0 004.902-5.652l-1.3-1.299a1.875 1.875 0 00-1.325-.549H5.223z" /><path fill-rule="evenodd" d="M3 20.25v-8.755c1.42.674 3.08.673 4.5 0A5.234 5.234 0 009.75 12c.804 0 1.568-.182 2.25-.506a5.234 5.234 0 002.25.506c.804 0 1.567-.182 2.25-.506 1.42.674 3.08.675 4.5.001v8.755h.75a.75.75 0 010 1.5H2.25a.75.75 0 010-1.5H3zm3-6a.75.75 0 01.75-.75h3a.75.75 0 01.75.75v3a.75.75 0 01-.75.75h-3a.75.75 0 01-.75-.75v-3zm8.25-.75a.75.75 0 00-.75.75v5.25c0 .414.336.75.75.75h3a.75.75 0 00.75-.75v-5.25a.75.75 0 00-.75-.75h-3z" clip-rule="evenodd" /></svg>',
            'shipping' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M3.375 4.5C2.339 4.5 1.5 5.34 1.5 6.375V13.5h12V6.375c0-1.036-.84-1.875-1.875-1.875h-8.25zM13.5 15h-12v2.625c0 1.035.84 1.875 1.875 1.875h.375a3 3 0 116 0h3a.75.75 0 00.75-.75V15z" /><path fill-rule="evenodd" d="M8.25 19.5a1.5 1.5 0 10-3 0 1.5 1.5 0 003 0zM15.75 6.75a.75.75 0 00-.75.75v11.25c0 .087.015.17.042.248a3 3 0 015.958.464c.853-.175 1.522-.935 1.464-1.883a18.659 18.659 0 00-3.732-10.104 1.837 1.837 0 00-1.47-.725H15.75z" clip-rule="evenodd" /><path d="M19.5 19.5a1.5 1.5 0 10-3 0 1.5 1.5 0 003 0z" /></svg>',
            'pickup' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M11.54 22.351l.07.04.028.016a.76.76 0 00.723 0l.028-.015.071-.041a16.975 16.975 0 001.144-.742 19.58 19.58 0 002.683-2.282c1.944-1.99 3.963-4.98 3.963-8.827a8.25 8.25 0 00-16.5 0c0 3.846 2.02 6.837 3.963 8.827a19.58 19.58 0 002.682 2.282 16.975 16.975 0 001.145.742zM12 13.5a3 3 0 100-6 3 3 0 000 6z" clip-rule="evenodd" /></svg>',
            'onsite' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M19.006 3.705a.75.75 0 00-.512-1.41L6.833 7.956a.75.75 0 00.926 1.159l3.474-1.677V19.5a.75.75 0 101.5 0V7.484l3.474 1.677a.75.75 0 00.926-1.159l-11.66-5.66z" /></svg>'
        );
        
        return isset( $icons[$icon_type] ) ? $icons[$icon_type] : $icons['store'];
    }
endif;

if ( ! function_exists( 'wcrb_generate_customer_details_section' ) ) :
    /**
     * Generate customer details section using configured customer fields
     */
    function wcrb_generate_customer_details_section( $args = array() ) {
        $defaults = array(
            'title'        => __( 'Your Contact Details', 'computer-repair-shop' ),
            'subtitle'     => __( 'Please provide your contact information so we can reach you', 'computer-repair-shop' ),
            'grid_class'   => 'form-field',
        );
        $args = wp_parse_args( $args, $defaults );
        
        $html = '';
        
        // Section header
        $_display = ( isset( $args['display'] ) && $args['display'] === 'block' ) ? '' : 'style="display:none;"';
        $html .= '<div class="customer-details-section" data-section="customer_details" ' . $_display . '>';

        if ( ! empty( $_display ) ) {
            $html .= '<div class="section-header sectionheader">';
            $html .= '<h2>' . esc_html( $args['title'] ) . '</h2>';
            if ( ! empty( $args['subtitle'] ) ) {
                $html .= '<p>' . esc_html( $args['subtitle'] ) . '</p>';
            }
            $html .= '</div>';
        }
        
        // Customer details form
        $html .= '<div class="customer-details-form">';
        
        // Get the customers management instance
        $wcrb_customers_management = WCRB_CUSTOMERS_MANAGEMENT::getInstance();
        
        if ( method_exists( $wcrb_customers_management, 'generate_customer_fields_grid' ) ) {
            // Get all customer fields - both default and additional
            $default_fields = $wcrb_customers_management->get_default_customer_fields();
            $additional_fields = get_option( 'wcrb_saved_additional_customer_fields', array() );
            
            // Merge all fields
            $all_fields = array_merge( $default_fields, $additional_fields );
            
            // Filter to only show fields visible to customers
            $customer_fields = array();
            foreach ( $all_fields as $field_key => $field_config ) {
                $visibility = isset( $field_config['visibility'] ) ? $field_config['visibility'] : 'customer';
                // Show fields that are NOT disabled
                if ( $visibility !== 'disable' ) {
                    $customer_fields[$field_key] = $field_config;
                }
            }
            
            // Sort fields by order
            uasort( $customer_fields, function( $a, $b ) {
                $order_a = isset( $a['order'] ) ? $a['order'] : 999;
                $order_b = isset( $b['order'] ) ? $b['order'] : 999;
                return $order_a <=> $order_b;
            } );
            
            // Use the generate_customer_fields_grid method
            $html .= '<div class="form-grid">';
            $html .= $wcrb_customers_management->generate_customer_fields_grid( 
                $customer_fields, 
                array(), 
                $args['grid_class'],
                'default',
                'customer'
            );
            $html .= '</div>'; // Close form-grid
            
            // Add additional notes field (always include this)
            $editor_id = 'job_details_editor';   // unique ID for the editor instance
            $editor_args = array(
                'textarea_name' => 'jobDetails',      // name sent to server (same as before)
                'textarea_rows' => 6,                 // height in rows
                'media_buttons' => false,             // set true if you want "Add Media" button
                'teeny'         => true,              // simpler toolbar (good for frontend)
                'quicktags'     => false,              // enable HTML/text mode toggle
                'editor_height' => 180,               // fixed height in pixels
            );

            ob_start();
            wp_editor( '', $editor_id, $editor_args );
            $rich_text_editor_html = ob_get_clean();

            $html .= '<div class="form-field full-width">';
            $html .= '<label for="' . esc_attr( $editor_id ) . '">' . __( 'Describe the problem, symptoms, or any special instructions.', 'computer-repair-shop' ) . '</label>';
            $html .= $rich_text_editor_html;
            $html .= '</div>';
            
            $html .= apply_filters( 'rb_ms_store_booking_options', '' );

            $html .= '<div class="attachmentserror"></div><div class="jobAttachments displayNone" id="jobAttachments"></div>';
            $html .= '<label for="reciepetAttachment" class="btn wcrbmargin-bt btn-secondary button secondary">' . esc_html__( 'Attach Files', 'computer-repair-shop' ) . '</label>
                      <input type="file" id="reciepetAttachment" name="reciepetAttachment" data-security="'. esc_attr( wp_create_nonce( 'file_security' ) ) .'" class="show-for-sr">';

            $html .= wc_rb_gdpr_acceptance_link_generate();
            $wcrb_turn_off_captcha = get_option( 'wcrb_turn_off_captcha' );

            $html .= ( $wcrb_turn_off_captcha != 'on' ) ? repairbuddy_booking_captcha_field() : '';

            $html .= '<div class="wcrbbookingalert"></div>';
            if ( $_display == '' ) {
                $html .= '<button type="submit" class="btn btn-primary button primary btnfwd submit_booking_btn bookingaction">' . __( 'Submit Booking', 'computer-repair-shop' ) . '</button>';
            } else {
                $html .= '<button type="button" class="btn btn-primary button primary btnfwd submit_booking_btn bookingaction">' . __( 'Submit Booking', 'computer-repair-shop' ) . '</button>';
            }
        }
        
        $html .= '</div>'; // Close customer-details-form
        $html .= '</div>'; // Close customer-details-section
        
        return $html;
    }
endif;

if ( ! function_exists( 'wcrb_generate_confirmation_section' ) ) :
    /**
     * Generate confirmation section
     */
    function wcrb_generate_confirmation_section( $args = array() ) {
        $defaults = array(
            'title'        => esc_html__( 'Booking Confirmation', 'computer-repair-shop' ),
            'subtitle'     => esc_html__( 'Thank you for your booking! Here are the details', 'computer-repair-shop' ),
        );
        $args = wp_parse_args( $args, $defaults );
        
        $html = '';
        
        // Section header
        $html .= '<div class="confirmation-section" data-section="confirmation" style="display: none;">';
        $html .= '<div class="section-header sectionheader">';
        $html .= '<h2>' . esc_html( $args['title'] ) . '</h2>';
        if ( ! empty( $args['subtitle'] ) ) {
            $html .= '<p>' . esc_html( $args['subtitle'] ) . '</p>';
        }
        $html .= '</div>';
        
        // Confirmation content
        $html .= '<div class="confirmation-content">';
        
        // Loading state (shown when booking is being processed)
        $html .= '<div class="confirmation-loader">';
        $html .= '<div class="loading-spinner"></div>';
        $html .= '<p>' . __( 'Processing your booking...', 'computer-repair-shop' ) . '</p>';
        $html .= '</div>';
        
        // Success content (populated by JavaScript)
        $html .= '<div class="confirmation-details" style="display: none;"></div>';
        $html .= '</div>';
        
        $html .= '</div>'; // Close confirmation-section
        
        return $html;
    }
endif;

if ( ! function_exists( 'wcrb_generate_datetime_section' ) ) :
    /**
     * Generate date and time selection section
     */
    function wcrb_generate_datetime_section( $args = array() ) {
        $defaults = array(
            'title'        => __( 'Select Date & Time', 'computer-repair-shop' ),
            'subtitle'     => __( 'Choose when you\'d like to visit or when we should come to you', 'computer-repair-shop' ),
        );
        $args = wp_parse_args( $args, $defaults );
        
        // Get time slot settings
        $slot_duration     = get_option( 'wcrb_time_slot_duration', '30' );
        $buffer_time       = get_option( 'wcrb_buffer_time', '30' );
        $booking_lead_time = get_option( 'wcrb_booking_lead_time', '3' );

        // FIX: Validate booking_lead_time to ensure it's a number
        if ( ! is_numeric( $booking_lead_time ) ) {
            $booking_lead_time = 4;
        }
        
        // Calculate lead hours
        $lead_hours = intval( $booking_lead_time );

        // Get the current time and the earliest possible booking time.
        // Everything here works in the site timezone: WordPress forces PHP's
        // default timezone to UTC, so a bare `new DateTime()` would compare a
        // UTC "now" against the local midnight the slider builds below and the
        // lead time could land on the wrong day.
        $site_timezone = function_exists( 'wp_timezone' ) ? wp_timezone() : null;
        $now = ( null !== $site_timezone ) ? new DateTime( 'now', $site_timezone ) : new DateTime();
        $earliest_possible = clone $now;
        $earliest_possible->modify("+{$lead_hours} hours");

        // Get today at midnight for comparison (same timezone as $earliest_possible)
        $today_midnight = clone $now;
        $today_midnight->setTime( 0, 0, 0 );

        // Calculate the difference in full days between "Today" and "Earliest Possible"
        // If earliest_possible is still today, $lead_days will be 0.
        $diff = $today_midnight->diff($earliest_possible);
        $lead_days = $diff->days;

        // Safety check: if the lead time is very small, ensure we don't have negative days
        $lead_days = max( 0, $lead_days );
        
        $html = '';
        
        $html .= '<div class="datetime-selection-section" data-section="datetime_selection" style="display: none;">';
        $html .= '<div class="section-header sectionheader">';
        $html .= '<h2>' . esc_html( $args['title'] ) . '</h2>';
        if ( ! empty( $args['subtitle'] ) ) {
            $html .= '<p>' . esc_html( $args['subtitle'] ) . '</p>';
        }
        $html .= '</div>';
        
        // Date selection
        $html .= '<div class="datetime-selection-content">';
        
        // Date slider
        $html .= '<div class="date-selection">';
        $html .= '<div class="selection-header">';
        $html .= '<div class="line"></div>';
        $html .= '<div class="the-text">'. esc_html__( 'Select', 'computer-repair-shop' ) .' <b>'. esc_html__( 'date', 'computer-repair-shop' ) .'</b></div>';
        $html .= '<div class="slider-controls date-slider-controls">';
        $html .= '<button type="button" class="prev-date-btn" aria-label="Previous dates"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32"><path d="M25.5,27.6L14.3,16.4c-0.2-0.2-0.2-0.6,0-0.8L25.6,4.3c0.3-0.3,0.3-0.8,0-1.1l-3-3c-0.3-0.3-0.8-0.3-1.1,0L9.8,11.9l-3.2,3.2c-0.5,0.5-0.5,1.4,0,1.9l3.2,3.2l11.6,11.6c0.3,0.3,0.9,0.3,1.2,0l2.9-2.9C25.8,28.5,25.8,28,25.5,27.6z"/></svg></button>';
        $html .= '<button type="button" class="next-date-btn" aria-label="Next dates"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32"><path d="M6.5,4.4l11.2,11.2c0.2,0.2,0.2,0.6,0,0.8L6.4,27.7c-0.3,0.3-0.3,0.8,0,1.1l3,3c0.3,0.3,0.8,0.3,1.1,0l11.7-11.7l3.2-3.2c0.5-0.5,0.5-1.4,0-1.9l-3.2-3.2L10.6,0.2c-0.3-0.3-0.9-0.3-1.2,0L6.5,3.2C6.2,3.5,6.2,4,6.5,4.4z"/></svg></button>';
        $html .= '</div>';
        $html .= '</div>';
        
        // Date slider container
        $html .= '<div class="date-slider-container">';
        $html .= '<div class="date-slider">';
        
        // Generate next 30 days
        // Use the site timezone so the slider dates are not off by one (WP forces PHP to UTC)
        if ( function_exists( 'wp_timezone' ) ) {
            $today = new DateTime( 'now', wp_timezone() );
        } else {
            $today = new DateTime();
        }
        $today->setTime(0, 0, 0); // Set to midnight to avoid time issues
        
        // Calculate the first available date based on lead time
        $first_available = clone $today;
        $first_available->modify("+{$lead_days} days");
        
        // Get timestamp for the first available date (for display)
        $first_available_timestamp = $first_available->getTimestamp();
        
        // Track the first enabled date so the initial label matches the selected slide
        $first_enabled_timestamp = null;
        
        // Store working days data for JavaScript
        $working_days_data = array();
        $days_of_week = array('sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday');
        
        foreach ($days_of_week as $day) {
            $working_days_data[$day] = array(
                'enabled' => get_option('wcrb_' . $day . '_enabled'),
                'start' => get_option('wcrb_' . $day . '_start_time', '09:00'),
                'end' => get_option('wcrb_' . $day . '_end_time', '17:00')
            );
        }
        
        for ($i = 0; $i < 30; $i++) {
            $date = clone $first_available;
            $date->modify("+$i days");
            
            // Get timestamp for translations
            $timestamp = $date->getTimestamp();
            $date_str  = $date->format('Y-m-d');
            
            // FIX: Translated Day Name (e.g., "Mon" becomes "Lun" in Spanish).
            // $timestamp is a real UTC instant (built from $date->getTimestamp()),
            // so it must be formatted with wp_date(), which converts it into the
            // site timezone exactly once. date_i18n() would treat it as an
            // already-local value and shift it a second time, showing the
            // previous day whenever the site's UTC offset is not zero.
            $day_name = wp_date('D', $timestamp); 
            // Translated day number
            $day_num  = wp_date('d', $timestamp); 
            
            // Key used for DB options (must remain English: e.g., 'monday')
            $day_of_week_key = strtolower($date->format('l'));
            
            // Check if day is enabled in settings
            $day_enabled = get_option('wcrb_' . $day_of_week_key . '_enabled');
            
            // Default fallback if option doesn't exist
            if ($day_enabled === false) {
                $day_enabled = ($day_of_week_key == 'sunday' || $day_of_week_key == 'saturday') ? '0' : '1';
            }
            
            // Get start and end times for this day
            $start_time = get_option('wcrb_' . $day_of_week_key . '_start_time', '09:00');
            $end_time   = get_option('wcrb_' . $day_of_week_key . '_end_time', '17:00');
            
            // Logic for "Today" and "Selected"
            $actual_today_str = current_time('Y-m-d'); // Uses WordPress Timezone
            $is_real_today    = ($date_str === $actual_today_str);
            $is_disabled      = ($day_enabled != '1'); 
            
            // Remember the first enabled date (used for the initial label + selected state)
            if ( ! $is_disabled && null === $first_enabled_timestamp ) {
                $first_enabled_timestamp = $timestamp;
            }
            $is_first_enabled = ( $timestamp === $first_enabled_timestamp );
            
            $class = 'date-slide';
            if ($is_real_today) $class .= ' is_today';
            if ($is_first_enabled) $class .= ' selected';
            if ($is_disabled) $class .= ' disabled';
            
            $html .= '<div class="' . $class . '" 
                        data-date="' . $date_str . '" 
                        data-day="' . $day_of_week_key . '"
                        data-full-date="' . esc_attr( wp_date( get_option( 'date_format', 'F j, Y' ), $timestamp ) ) . '"
                        data-start-time="' . esc_attr($start_time) . '"
                        data-end-time="' . esc_attr($end_time) . '"';
            
            if ($is_disabled) {
                $html .= ' title="' . esc_attr__('Not available for booking', 'computer-repair-shop') . '"';
            }
            $html .= '>';
            
            $html .= '<div class="dateOfWeek">';
            $html .= '<div class="dayOfWeek">' . $day_name . '</div>'; // This is now translated
            $html .= '<span class="num">' . $day_num . '</span>';
            $html .= '</div>';
            
            if ($is_disabled) {
                $html .= '<div class="date-status">' . esc_html__('Closed', 'computer-repair-shop') . '</div>';
            }
            
            $html .= '</div>';
        }
        
        $html .= '</div>'; // Close date-slider
        $html .= '</div>'; // Close date-slider-container
        
        // Date selected display - use the first enabled date (fallback to first available)
        $selected_date_timestamp = ( null !== $first_enabled_timestamp ) ? $first_enabled_timestamp : $first_available_timestamp;
        $html .= '<div class="selected-date-display">';
        $html .= '<div class="selected-date-label">' . esc_html__( 'Selected Date:', 'computer-repair-shop' ) . '</div>';
        $html .= '<div class="selected-date-value">' . esc_html( wp_date( get_option( 'date_format', 'F j, Y' ), $selected_date_timestamp ) ) . '</div>';
        $html .= '</div>';
        
        $html .= '</div>'; // Close date-selection
        
        // Time selection
        $html .= '<div class="time-selection">';
        $html .= '<div class="selection-header">';
        $html .= '<div class="line"></div>';
        $html .= '<div class="the-text">'. esc_html__( 'Select', 'computer-repair-shop' ) .' <b>'. esc_html__( 'time', 'computer-repair-shop' ) .'</b></div>';
        $html .= '<div class="slider-controls timeslots-slider-controls">';
        $html .= '<button type="button" class="prev-time-btn" aria-label="Previous time slots">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32"><path d="M25.5,27.6L14.3,16.4c-0.2-0.2-0.2-0.6,0-0.8L25.6,4.3c0.3-0.3,0.3-0.8,0-1.1l-3-3c-0.3-0.3-0.8-0.3-1.1,0L9.8,11.9l-3.2,3.2c-0.5,0.5-0.5,1.4,0,1.9l3.2,3.2l11.6,11.6c0.3,0.3,0.9,0.3,1.2,0l2.9-2.9C25.8,28.5,25.8,28,25.5,27.6z"/></svg></button>';
        $html .= '<button type="button" class="next-time-btn" aria-label="Next time slots"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32"><path d="M6.5,4.4l11.2,11.2c0.2,0.2,0.2,0.6,0,0.8L6.4,27.7c-0.3,0.3-0.3,0.8,0,1.1l3,3c0.3,0.3,0.8,0.3,1.1,0l11.7-11.7l3.2-3.2c0.5-0.5,0.5-1.4,0-1.9l-3.2-3.2L10.6,0.2c-0.3-0.3-0.9-0.3-1.2,0L6.5,3.2C6.2,3.5,6.2,4,6.5,4.4z"/></svg></button>';
        $html .= '</div>';
        $html .= '</div>';
        
        // Time slots container
        $html .= '<div class="time-slots-container">';
        $html .= '<div class="time-slots">';
        
        // Time slots will be loaded via JavaScript based on selected date
        $html .= '<div class="loading-time-slots">';
        $html .= '<div class="loading-spinner"></div>';
        $html .= '<p>' . __('Loading available time slots...', 'computer-repair-shop') . '</p>';
        $html .= '</div>';
        
        $html .= '</div>'; // Close time-slots
        $html .= '</div>'; // Close time-slots-container
        
        // Time slot duration info
        $html .= '<div class="time-slot-info">';
        $html .= '<p><small>' . sprintf(
            /* translators: 1: appointment slot length in minutes, 2: buffer time in minutes */ __('Time slots are %1$d minutes each with %2$d minutes buffer between appointments.', 'computer-repair-shop'),
            $slot_duration,
            $buffer_time
        ) . '</small></p>';
        $html .= '</div>';
        
        $html .= '</div>'; // Close time-selection
        $html .= '</div>'; // Close datetime-selection-content
        
        // Add hidden inputs for time settings
        $html .= '<input type="hidden" id="wcrb_slot_duration" value="' . esc_attr($slot_duration) . '">';
        $html .= '<input type="hidden" id="wcrb_buffer_time" value="' . esc_attr($buffer_time) . '">';
        $html .= '<input type="hidden" id="wcrb_max_appointments" value="' . esc_attr(get_option('wcrb_max_appointments_per_day', '20')) . '">';
        
        $html .= '</div>'; // Close datetime-selection-section
        
        return $html;
    }
endif;

if ( ! function_exists( 'wcrb_booking_action_buttons' ) ) :
    function wcrb_booking_action_buttons( $_services = false ) {
        $html = '';

        //services
        $html .= '<div class="services-navigation bookingsummarynavigation">';
        if ( ! $_services ) {
            $html .= '<button type="button" class="btn btn-secondary btnbk device_options_btn bookingaction">' . __( 'Back', 'computer-repair-shop' ) . '</button>';
        }
        $html .= '<button type="button" class="btn btn-primary btnfwd appointment_options_btn bookingaction">' . __( 'Appointment Options', 'computer-repair-shop' ) . '</button>';
        $html .= '</div>';

        //appointment_options
        $html .= '<div class="appointment-navigation bookingsummarynavigation">';
        $html .= '<button type="button" class="btn btn-secondary btnbk services_options_btn bookingaction">' . __( 'Back', 'computer-repair-shop' ) . '</button>';
        $html .= '<button type="button" class="btn btn-primary btnfwd date_and_time_btn bookingaction">' . __( 'Date & Time', 'computer-repair-shop' ) . '</button>';
        $html .= '</div>';

        //datetime_selection
        $html .= '<div class="datetime-navigation bookingsummarynavigation">';
        $html .= '<button type="button" class="btn btn-secondary btnbk appointment_options_btn bookingaction">' . __( 'Back', 'computer-repair-shop' ) . '</button>';
        $html .= '<button type="button" class="btn btn-primary btnfwd details_section_btn bookingaction">' . __( 'Continue to Details', 'computer-repair-shop' ) . '</button>';
        $html .= '</div>';

        //customer_details
        $html .= '<div class="customerdetails-navigation bookingsummarynavigation">';
        $html .= '<button type="button" class="btn btn-secondary btnbk date_and_time_btn bookingaction">' . __( 'Back', 'computer-repair-shop' ) . '</button>';
        $html .= '</div>';

        //confirmation
        $html .= '<div class="confirmation-navigation bookingsummarynavigation">';
        $html .= '</div>';

        return $html;
    }
endif;

if ( ! function_exists( 'wcrb_ajax_get_time_slots' ) ) : 
    // Add to your existing AJAX handlers
    add_action('wp_ajax_wcrb_get_time_slots', 'wcrb_ajax_get_time_slots');
    add_action('wp_ajax_nopriv_wcrb_get_time_slots', 'wcrb_ajax_get_time_slots');

    function wcrb_ajax_get_time_slots() {
        check_ajax_referer('wcrb_booking_nonce', 'nonce');
        
        $date = isset($_POST['date']) ? sanitize_text_field($_POST['date']) : '';
        $day_of_week = isset($_POST['day_of_week']) ? sanitize_text_field($_POST['day_of_week']) : '';
        
        if (empty($date) || empty($day_of_week)) {
            wp_send_json_error('Invalid date or day of week');
        }
        
        // 1. Get current time and the Lead Time setting
        $now_timestamp = current_time('timestamp'); // Site local time
        $lead_time_setting = intval(get_option('wcrb_booking_lead_time', '3')); // e.g., 3
        
        // 2. Calculate the earliest allowed booking time (Now + Lead Time)
        $min_allowed_timestamp = $now_timestamp + ($lead_time_setting * HOUR_IN_SECONDS);

        // 3. Get shop working hours for this day
        $start_time = get_option('wcrb_' . $day_of_week . '_start_time', '09:00');
        $end_time = get_option('wcrb_' . $day_of_week . '_end_time', '17:00');
        
        $slot_duration = intval(get_option('wcrb_time_slot_duration', '30'));
        $buffer_time = intval(get_option('wcrb_buffer_time', '15'));
        
        $slots = array();
        // Convert current loop date and shop start time to a timestamp
        $current = strtotime($date . ' ' . $start_time);
        $end = strtotime($date . ' ' . $end_time);
        
        while ($current + ($slot_duration * 60) <= $end) {
            
            // FIX: Check if this specific slot starts before the minimum allowed lead time
            // This handles "Today" AND "Tomorrow" if the lead time is long (e.g. 24 hours)
            if ( $current < $min_allowed_timestamp ) {
                $current += ($slot_duration + $buffer_time) * 60;
                continue; // Skip this slot, it's too soon
            }

            $slot_end = $current + ($slot_duration * 60);
            
            $slots[] = array(
                // Timestamps here are wall-clock values encoded as UTC (see the
                // 'display' line below), so they must be formatted with GMT=true.
                // Using wp_date() added the site offset again (Asia/Karachi +5h
                // turned 07:30 into 12:30), which made the posted data-time
                // disagree with get_available_time_slots() and every booking
                // failed with "Selected time slot is no longer available."
                'start' => gmdate( 'H:i', $current ),
                'end' => gmdate( 'H:i', $slot_end ),
                // Timestamps here are wall-clock values encoded as UTC, so format with GMT=true
                'display' => date_i18n( get_option( 'time_format', 'g:i a' ), $current, true ) . ' - ' . date_i18n( get_option( 'time_format', 'g:i a' ), $slot_end, true )
            );
            
            $current += ($slot_duration + $buffer_time) * 60;
        }

        if (empty($slots)) {
            wp_send_json_error( array('message' => __('No available slots for the selected date within the required lead time.', 'computer-repair-shop')) );
        }

        wp_send_json_success(array('slots' => $slots));
    }

    function wcrb_generate_time_slots($start_time, $end_time, $duration, $buffer) {
        // This is a wrapper for backward compatibility
        return wcrb_generate_time_slots_improved($start_time, $end_time, $duration, $buffer);
    }

    if ( ! function_exists( 'wcrb_generate_time_slots_improved' ) ) :
    function wcrb_generate_time_slots_improved($start_time, $end_time, $duration, $buffer) {
        $slots = array();
        
        // Parse times carefully
        $start_parts = explode(':', $start_time);
        $end_parts = explode(':', $end_time);
        
        if (count($start_parts) < 2 || count($end_parts) < 2) {
            return $slots;
        }
        
        $start_hour = intval($start_parts[0]);
        $start_minute = intval($start_parts[1]);
        $end_hour = intval($end_parts[0]);
        $end_minute = intval($end_parts[1]);
        
        // Convert to minutes since midnight for easier calculation
        $start_minutes = ($start_hour * 60) + $start_minute;
        $end_minutes = ($end_hour * 60) + $end_minute;
        
        $current_minutes = $start_minutes;
        
        while ($current_minutes + $duration <= $end_minutes) {
            $slot_start_hour = floor($current_minutes / 60);
            $slot_start_minute = $current_minutes % 60;
            
            $slot_end_minutes = $current_minutes + $duration;
            $slot_end_hour = floor($slot_end_minutes / 60);
            $slot_end_minute = $slot_end_minutes % 60;
            
            // Format times
            $slot_start = sprintf('%02d:%02d', $slot_start_hour, $slot_start_minute);
            $slot_end = sprintf('%02d:%02d', $slot_end_hour, $slot_end_minute);
            
            // Create display format based on the site's time format (12h or 24h).
            // Times are wall-clock values (no timezone), so format with GMT=true.
            $display_start = date_i18n( get_option( 'time_format', 'g:i a' ), strtotime($slot_start), true );
            $display_end = date_i18n( get_option( 'time_format', 'g:i a' ), strtotime($slot_end), true );
            
            $slots[] = array(
                'start' => $slot_start,
                'end' => $slot_end,
                'display' => $display_start . ' - ' . $display_end
            );
            
            // Move to next slot (duration + buffer)
            $current_minutes += $duration + $buffer;
        }
        
        return $slots;
    }
endif;

    function wcrb_filter_booked_slots($slots, $date, $max_appointments) {
        // This function should check existing bookings for the date
        // and remove slots that are fully booked
        // For now, return all slots
        return $slots;
    }
endif;

if ( ! function_exists( 'wcrb_submit_booking_system' ) ) : 
    // Add to your existing AJAX handlers
    add_action('wp_ajax_wcrb_submit_booking_system', 'wcrb_submit_booking_system');
    add_action('wp_ajax_nopriv_wcrb_submit_booking_system', 'wcrb_submit_booking_system');

    function wcrb_submit_booking_system() {
        global $wpdb, $WCRB_EMAILS, $WCRB_DEVICE_SERVICES, $WCRB_MANAGE_DEVICES;

        $computer_repair_items         = $wpdb->prefix.'wc_cr_order_items';
        $computer_repair_items_meta = $wpdb->prefix.'wc_cr_order_itemmeta';

        $wcrb_turn_off_captcha = get_option( 'wcrb_turn_off_captcha' );
        $using_captcha = ( $wcrb_turn_off_captcha != 'on' ) ? true : false;

        $_form_type = ( isset( $_POST['form_type'] ) ) ? sanitize_text_field( $_POST['form_type'] ) : '';
        
        if ( $_form_type != "wcrb_booking_system_form" ) :
            wp_send_json_error( array( 'message' => esc_html__("Something is wrong with your submission!", "computer-repair-shop") . 'ERR3', ) );
            return;
        elseif ( $using_captcha && ! repairbuddy_verify_captcha_on_submit() ) : 
            wp_send_json_error( array( 'message' => esc_html__("Something is wrong with your submission!", "computer-repair-shop") . 'ERR1', ) );
            return;
        elseif ( ! isset( $_POST['wc_rb_mb_device_submit'] ) || ! wp_verify_nonce( $_POST['wc_rb_mb_device_submit'], 'wc_computer_repair_mb_nonce' ) ) :
            wp_send_json_error( array( 'message' => esc_html__("Something is wrong with your submission!", "computer-repair-shop") . 'ERR2', )  );
            return;
        else:
            $store_exists   = ( isset( $_POST["store_exists"] ) && ! empty( $_POST["store_exists"] ) ) ? sanitize_text_field( $_POST["store_exists"] ) : '';
            if ( $store_exists == 'yes' ) {
                $wc_rb_ms_select_store   = ( isset( $_POST["wc_rb_ms_select_store"] ) && ! empty( $_POST["wc_rb_ms_select_store"] ) ) ? sanitize_text_field( $_POST["wc_rb_ms_select_store"] ) : '';

                if ( empty( $wc_rb_ms_select_store ) ) {
                    wp_send_json_error( array( 'message' => esc_html__("Please select a store.", "computer-repair-shop"), ) );
                    return;
                }
            }

            $customer_manager = WCRB_CUSTOMERS_MANAGEMENT::getInstance();

            // Did this booking match an account that the visitor was not allowed
            // to modify (guest using an existing e-mail)? Decided before the call,
            // using the same rule create_or_update_customer() applies, so the
            // confirmation can explain why nothing on their account changed.
            $wcrb_existing_account_untouched = false;
            if ( ! is_user_logged_in() ) {
                $wcrb_posted_email = isset( $_POST['userEmail'] ) ? sanitize_email( $_POST['userEmail'] ) : '';
                if ( $wcrb_posted_email && is_email( $wcrb_posted_email ) && email_exists( $wcrb_posted_email ) ) {
                    $wcrb_existing_account_untouched = true;
                }
            }

            $theUserId = $customer_manager->create_or_update_customer( $_POST );

            if ( is_wp_error( $theUserId ) ) {
                wp_send_json_error( array( 'message' => $theUserId->get_error_message() . esc_html__( "Something is wrong with your submission!", "computer-repair-shop") . 'ERR4', ) );
                return;
            }
            $job_details     = ( isset( $_POST["jobDetails"] ) && ! empty( $_POST["jobDetails"] ) ) ?  wp_kses_post($_POST["jobDetails"]) : '';
            if ( empty( $job_details ) ) {
                wp_send_json_error( array( 'message' => esc_html__( "Job detail is required", "computer-repair-shop"), ) );
                return;
            }

            //We have user ID here.
            //We have job details here.
            $first_name = ( isset( $_POST['firstName'] ) ) ? sanitize_text_field( $_POST['firstName'] ) : '';
            $last_name = ( isset( $_POST['lastName'] ) ) ? sanitize_text_field( $_POST['lastName'] ) : '';

            $wc_prices_inclu_exclu  = get_option( 'wc_prices_inclu_exclu' );
            $wc_prices_inclu_exclu = ( $wc_prices_inclu_exclu == 'inclusive' || $wc_prices_inclu_exclu == 'exclusive' ) ? $wc_prices_inclu_exclu : 'exclusive';

            //Let's insert the Job
            $case_number = wc_generate_random_case_num();

            while( post_exists( $case_number ) !== 0 ) {
                $case_number     = wc_generate_random_case_num();
            }

            $order_status     = "quote";
            $customer_id    = $theUserId;

            //Let's now prepare our WP Insert post.
            $post_data = array(
                'post_status'   => 'draft',
                'post_type'     => wcrb_return_booking_post_type(),
            );

            $post_id = wp_insert_post( $post_data );

            // Get the post's creation date from post_data or current time
            $pickup_date = isset($post_data['post_date']) ? $post_data['post_date'] : current_time('mysql');
            
            // Format it as Y-m-d (date only) or keep full datetime
            $pickup_date_formatted = wp_date( 'Y-m-d', strtotime( $pickup_date ) );
            
            update_post_meta( $post_id, '_wc_prices_inclu_exclu', $wc_prices_inclu_exclu );
            update_post_meta( $post_id, '_case_number', $case_number );
            update_post_meta( $post_id, '_customer', $customer_id );
            update_post_meta( $post_id, '_case_detail', $job_details);
            update_post_meta( $post_id, '_wc_order_status', $order_status );
            update_post_meta( $post_id, '_pickup_date', $pickup_date_formatted );

            //Let's update technician
            $wcrb_default_technician = ( isset( $_POST['wcrb_default_technician'] ) && ! empty( $_POST['wcrb_default_technician'] ) ) ? sanitize_text_field( $_POST['wcrb_default_technician'] ) : '';
            if ( isset( $wcrb_default_technician ) && is_numeric( $wcrb_default_technician ) ) {
                $WCRB_TIME_MANAGEMENT = WCRB_TIME_MANAGEMENT::getInstance();
                $WCRB_TIME_MANAGEMENT->wcrb_update_job_technicians( $post_id, array( $wcrb_default_technician ) );
            }

            //Job type
            $_job_type = 'job';
            if ( isset( $_POST['wcrb_book_warranty'] ) && $_POST['wcrb_book_warranty'] == 'yes' ) {
                $_job_type = 'claim';
            }
            update_post_meta( $post_id, '_wcrb_order_type_select', $_job_type );
            
            if ( isset( $wc_rb_ms_select_store ) && ! empty( $wc_rb_ms_select_store ) ) {
                update_post_meta( $post_id, '_store_id', $wc_rb_ms_select_store );
            }
            $order_status = wc_return_status_name( $order_status );        
            update_post_meta( $post_id, '_wc_order_status_label', $order_status );
            $insert_user     = $first_name. ' ' .$last_name ;
            update_post_meta($post_id, '_customer_label', $insert_user);

            //Implement taxes if active
            $wc_use_taxes         = get_option("wc_use_taxes");
            $wc_primary_tax        = get_option("wc_primary_tax");

            // ============================================
            // APPOINTMENT CREATION - Consistent with direct appointment creation
            // ============================================
            $appointment_id = null;
            $user_email = isset( $_POST['userEmail'] ) ? sanitize_email( $_POST['userEmail'] ) : '';

            if ( isset( $_POST['appointment_option'] ) && !empty($_POST['appointment_option']) ) {
                $appointment_manager = WC_CR_APPOINTMENTS_MANAGEMENT();
                
                // Validate appointment type is enabled
                $appointment_type = sanitize_text_field( $_POST['appointment_option'] );
                if (!$appointment_manager->is_appointment_type_enabled($appointment_type)) {
                    wp_send_json_error( array( 'message' => esc_html__("This appointment type is not available.", "computer-repair-shop"), ) );
                    return;
                }
                
                // Only validate date/time for non-ship appointments
                if ($appointment_type !== 'ship') {
                    // Validate required appointment fields
                    $selected_date = isset( $_POST['selected_date'] ) ? sanitize_text_field( $_POST['selected_date'] ) : '';
                    $selected_time = isset( $_POST['selected_time'] ) ? sanitize_text_field( $_POST['selected_time'] ) : '';
                    
                    if (empty($selected_date)) {
                        wp_send_json_error( array( 'message' => esc_html__("Appointment date is required.", "computer-repair-shop"), ) );
                        return;
                    }
                    
                    if (empty($selected_time)) {
                        wp_send_json_error( array( 'message' => esc_html__("Appointment time is required.", "computer-repair-shop"), ) );
                        return;
                    }
                    
                    // Check if date is available
                    if (!$appointment_manager->is_date_available($selected_date)) {
                        wp_send_json_error( array( 'message' => esc_html__("Selected date is not available for appointments.", "computer-repair-shop"), ) );
                        return;
                    }
                    
                    // Get available time slots for the selected date
                    $available_slots = $appointment_manager->get_available_time_slots($selected_date);
                    
                    // Check if selected time slot is available
                    $time_slot_available = false;
                    
                    // Normalize selected time to 24-hour format for comparison
                    $selected_time_normalized = '';
                    $selected_time_parts = explode(' - ', $selected_time);
                    if (count($selected_time_parts) >= 2) {
                        $start_time = trim($selected_time_parts[0]);
                        $end_time = trim($selected_time_parts[1]);

                        // The posted value is a bare wall-clock time ("07:30"), not an
                        // instant. strtotime() reads it as UTC, so formatting it with
                        // wp_date() applied the site offset a second time and turned
                        // "07:30" into "12:30" on a +5 site, which matched no slot.
                        // Format with gmdate() so the time is compared unchanged.
                        $start_24h = gmdate( 'H:i', strtotime( $start_time ) );
                        $end_24h = gmdate( 'H:i', strtotime( $end_time ) );

                        $selected_time_normalized = $start_24h . ' - ' . $end_24h;
                    }
                    
                    foreach ($available_slots as $slot) {
                        // Slot already has start and end in 24-hour format
                        $slot_24h = $slot['start'] . ' - ' . $slot['end'];
                        
                        // Compare normalized times
                        if ($slot_24h == $selected_time_normalized) {
                            $time_slot_available = true;
                            break;
                        }
                    }
                    
                    if (!$time_slot_available) {
                        wp_send_json_error( array( 
                            'message' => esc_html__("Selected time slot is no longer available.", "computer-repair-shop"),
                        ) );
                        return;
                    }
                    
                    // For non-ship appointments, store the normalized time
                    $appointment_time = $selected_time_normalized;
                } else {
                    // For ship appointments, don't require date/time
                    $selected_date = isset( $_POST['selected_date'] ) ? sanitize_text_field( $_POST['selected_date'] ) : '';
                    $selected_time = isset( $_POST['selected_time'] ) ? sanitize_text_field( $_POST['selected_time'] ) : '';
                    $appointment_time = !empty($selected_time) ? $selected_time : '';
                }

                $_appointment_notes = $job_details;
                if ( $_job_type == 'claim' ) {
                    $_appointment_notes = '['. esc_html__( 'Warranty Claim', 'computer-repair-shop' ) .'] ' . $job_details;
                }
                $appointment_data = array(
                    'job_id'           => $post_id,
                    'customer_id'      => $customer_id,
                    'appointment_type' => $appointment_type,
                    'appointment_date' => $selected_date,
                    'appointment_time' => $appointment_time,
                    'status'           => 'scheduled',
                    'notes'            => $_appointment_notes,
                    'created_by'       => $customer_id
                );
                // Add technician if provided
                if ( ! empty( $wcrb_default_technician ) && is_numeric( $wcrb_default_technician ) ) {
                    $appointment_data['technician_id'] = intval( $wcrb_default_technician );
                }
                
                // Add location details based on appointment type - SAVE AS PLAIN TEXT STRING
                if ($appointment_type == 'pickup' || $appointment_type == 'onsite') {
                    // Build plain text address string like "310 3rd Ave, New York, NY 10010, USA"
                    $address_parts = array();
                    
                    if (isset( $_POST['userAddress'] ) && !empty($_POST['userAddress'])) {
                        $address_parts[] = sanitize_text_field($_POST['userAddress']);
                    }
                    if (isset( $_POST['userCity'] ) && !empty($_POST['userCity'])) {
                        $address_parts[] = sanitize_text_field($_POST['userCity']);
                    }
                    if (isset( $_POST['userState'] ) && !empty($_POST['userState'])) {
                        $address_parts[] = sanitize_text_field($_POST['userState']);
                    }
                    if (isset( $_POST['postalCode'] ) && !empty($_POST['postalCode'])) {
                        $address_parts[] = sanitize_text_field($_POST['postalCode']);
                    }
                    if (isset( $_POST['userCountry'] ) && !empty($_POST['userCountry'])) {
                        $address_parts[] = sanitize_text_field($_POST['userCountry']);
                    }
                    
                    $location_text = implode(', ', $address_parts);
                    
                    if (!empty($location_text)) {
                        $appointment_data['location_details'] = $location_text; // Plain text string
                        $appointment_data['location_type'] = 'customer_address';
                    } else {
                        $appointment_data['location_type'] = ($appointment_type == 'onsite') ? 'onsite' : 'customer_address';
                    }
                } elseif ($appointment_type == 'ship') {
                    $appointment_data['location_type'] = 'shipping';
                    
                    // For shipping, we might want to store contact info
                    $shipping_info = $first_name . ' ' . $last_name;
                    if (isset( $_POST['phoneNumber'] ) && !empty($_POST['phoneNumber'])) {
                        $shipping_info .= ' - ' . sanitize_text_field($_POST['phoneNumber']);
                    }
                    $appointment_data['location_details'] = $shipping_info;
                } else {
                    // Store appointment
                    $appointment_data['location_type'] = 'store';
                    
                    // If store is selected, add store name
                    if (isset($wc_rb_ms_select_store) && !empty($wc_rb_ms_select_store)) {
                        $store_name = get_the_title($wc_rb_ms_select_store);
                        $appointment_data['location_details'] = $store_name;
                    }
                }
                
                // Create appointment - for ship type, we should still create it
                try {
                    $appointment_id = $appointment_manager->add_appointment($appointment_data);
                    
                    if ($appointment_id) {
                        // Store appointment ID in job meta for reference
                        update_post_meta($post_id, '_appointment_id', $appointment_id);
                        update_post_meta($post_id, '_appointment_date', $selected_date);
                        update_post_meta($post_id, '_appointment_time', $appointment_time);
                        update_post_meta($post_id, '_appointment_type', $appointment_type);
                        
                        // Get appointment details for the success message
                        $appointment = $appointment_manager->get_appointment($appointment_id);
                        $appointment_number = isset($appointment->appointment_number) ? $appointment->appointment_number : '';
                    }
                } catch (Exception $e) {
                    // Log error but don't fail the entire booking for ship appointments
                    if ($appointment_type !== 'ship') {
                        wp_send_json_error( array( 'message' => esc_html__("Failed to create appointment.", "computer-repair-shop"), ) );
                        return;
                    }
                }
            }

            // ============================================
            // PROCESS DEVICES AND SERVICES
            // ============================================
            if ( isset( $_POST['wcrb_selected_services'] ) && ! empty( $_POST['wcrb_selected_services'] ) ) {
                $body_arr = $WCRB_MANAGE_DEVICES->return_extra_devices_fields( 'body', '', '' );
                
                $array_devices = array();
                
                // Check if we're in "onlyservices" mode (no devices)
                $datatloaded = isset( $_POST['datatloaded'] ) ? sanitize_text_field( $_POST['datatloaded'] ) : '';
                
                if ($datatloaded === 'onlyservices') {
                    // ============================================
                    // PROCESS SERVICES WITHOUT DEVICES
                    // ============================================
                    $selected_services = $_POST['wcrb_selected_services'];
                    
                    // Check for "other service" 
                    $other_service_desc = isset( $_POST['wcrb_other_service_description'] ) ? 
                        (is_array($_POST['wcrb_other_service_description']) ? 
                            sanitize_text_field( $_POST['wcrb_other_service_description'][0] ) : 
                            sanitize_text_field( $_POST['wcrb_other_service_description'] ) ) : '';
                    
                    // Check if "other_service" is in selected services array
                    $has_other_service = in_array( 'other_service', $selected_services );
                    
                    foreach ( $selected_services as $service_key ) {
                        // Skip if it's empty
                        if ( empty( $service_key ) ) {
                            continue;
                        }
                        
                        // Handle "other service"
                        if ( $service_key == 'other_service' ) {
                            if ( ! empty( $other_service_desc ) ) {
                                $wc_extra_name = ! empty( $other_service_desc ) ? $other_service_desc : 'Other Service';
                                
                                $process_extra_array = array(
                                    "wc_extra_code"         => '', 
                                    "wc_extra_qty"          => '1', 
                                    "wc_extra_price"        => 0,
                                    "wc_extra_name"         => $wc_extra_name,
                                    "wc_extra_device"       => 0, // No device
                                    "wc_extra_device_serial" => ''
                                );
                                
                                // Insert the extra service
                                $insert_query = "INSERT INTO `{$computer_repair_items}` VALUES(NULL, %s, 'extras', %s)";
                                /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
                                $wpdb->query( $wpdb->prepare( $insert_query, $wc_extra_name, $post_id ) );
                                $order_item_id = $wpdb->insert_id;
                                
                                // Insert meta data
                                foreach( $process_extra_array as $key => $value ) {
                                    $extra_insert_query = "INSERT INTO `{$computer_repair_items_meta}` VALUES(NULL, %s, %s, %s)";
                                    /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
                                    $wpdb->query( $wpdb->prepare( $extra_insert_query, $order_item_id, $key, $value ) );
                                }
                            }
                        } 
                        // Handle regular service
                        else {
                            $wc_service_id = intval( $service_key );
                            
                            if ( $wc_service_id > 0 ) {
                                $wc_service_name   = get_the_title( $wc_service_id );
                                $wc_service_price  = get_post_meta( $wc_service_id, '_cost', true );
                                
                                // No device-specific price since no device
                                $wc_service_qty    = '1';
                                $wc_service_code   = get_post_meta( $wc_service_id, '_service_code', true );
                                $wc_special_tax    = get_post_meta( $wc_service_id, '_wc_use_tax', true );
                                
                                $wc_service_tax_value = '';
                                
                                if ( empty( $wc_special_tax ) ) {
                                    $wc_service_tax_value = $wc_primary_tax;    
                                } else {
                                    $wc_service_tax_value = $wc_special_tax;
                                }
                                
                                $process_service_array = array(
                                    "wc_service_code"            => $wc_service_code, 
                                    "wc_service_id"              => $wc_service_id, 
                                    "wc_service_qty"             => $wc_service_qty, 
                                    "wc_service_price"           => $wc_service_price,
                                    "wc_service_device"          => 0, // No device
                                    "wc_service_device_serial"   => ''
                                );
                                
                                if ( $wc_use_taxes == 'on' ) {
                                    $tax_rate = wc_return_tax_rate( $wc_service_tax_value );
                                    $process_service_array["wc_service_tax"] = $tax_rate;    
                                }
                                
                                // Insert the service
                                $insert_query = "INSERT INTO `{$computer_repair_items}` VALUES(NULL, %s, 'services', %s)";
                                /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
                                $wpdb->query( $wpdb->prepare( $insert_query, $wc_service_name, $post_id ) );
                                $order_item_id = $wpdb->insert_id;
                                
                                // Insert meta data
                                foreach ( $process_service_array as $key => $value ) {
                                    $service_insert_query = "INSERT INTO `{$computer_repair_items_meta}` VALUES(NULL, %s, %s, %s)";
                                    /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
                                    $wpdb->query( $wpdb->prepare( $service_insert_query, $order_item_id, $key, $value ) );
                                }
                            }
                        }
                    }
                    
                } else {
                    // ============================================
                    // ORIGINAL CODE FOR PROCESSING WITH DEVICES
                    // ============================================
                    // Get all device identifiers from the POST data
                    $device_identifiers = isset( $_POST['device_unique_ids'] ) ? $_POST['device_unique_ids'] : array();
                    
                    foreach ( $device_identifiers as $index => $device_identifier ) {
                        // Sanitize the identifier
                        $device_identifier = sanitize_text_field( $device_identifier );
                        
                        // Get device data from arrays using the same index
                        $device_post_id_h   = isset( $_POST["book_deivce_id"][$index] ) ? sanitize_text_field( $_POST["book_deivce_id"][$index] ) : '';
                        $device_serial_id_h = isset( $_POST["book_device_serial_num"][$index] ) ? sanitize_text_field( $_POST["book_device_serial_num"][$index] ) : '';
                        $device_login_h     = isset( $_POST["book_device_pincode"][$index] ) ? sanitize_text_field( $_POST["book_device_pincode"][$index] ) : '';
                        $device_note_h      = isset( $_POST["book_device_note"][$index] ) ? sanitize_text_field( $_POST["book_device_note"][$index] ) : '';
                        
                        // Handle "other" device creation
                        if ( empty( $device_post_id_h ) && isset( $_POST['book_deivce_name_other'][$index] ) && ! empty( $_POST['book_deivce_name_other'][$index] ) && $_POST['book_deivce_name_other'][$index] != 'NOT_TO_USE' ) {
                            $new_device_name  = isset( $_POST['book_deivce_name_other'][$index] ) ? sanitize_text_field( $_POST['book_deivce_name_other'][$index] ) : '';
                            $new_device_brand = isset( $_POST['book_device_other_brand'][$index] ) ? sanitize_text_field( $_POST['book_device_other_brand'][$index] ) : '';
                            $new_device_type  = isset( $_POST['book_device_other_type'][$index] ) ? sanitize_text_field( $_POST['book_device_other_type'][$index] ) : '';
                            
                            $device_post_id_h = wcrb_add_other_device_return_id( $new_device_name, $new_device_brand, $new_device_type );
                        }
                        
                        // Only proceed if we have a valid device post ID
                        if ( ! empty( $device_post_id_h ) ) {
                            // Create device array for storage
                            $device_array = array(
                                "device_post_id" => $device_post_id_h, 
                                "device_id"      => $device_serial_id_h, 
                                "device_login"   => $device_login_h,
                                "device_note"    => $device_note_h,
                            );
                            
                            // Add extra device fields if any
                            if ( is_array( $body_arr ) ) {
                                foreach( $body_arr as $body_item ) {
                                    $device_array[$body_item] = isset( $_POST[$body_item.'_html'][$index] ) ? sanitize_text_field( $_POST[$body_item.'_html'][$index] ) : '';
                                }
                            }
                            
                            // Add device to customer's devices, keeping its extra fields
                            $wcrb_device_extras = array();
                            if ( is_array( $body_arr ) ) {
                                foreach ( $body_arr as $body_item ) {
                                    $wcrb_device_extras[ $body_item ] = isset( $device_array[ $body_item ] ) ? $device_array[ $body_item ] : '';
                                }
                            }

                            $WCRB_MANAGE_DEVICES->add_customer_device( $device_post_id_h, $device_serial_id_h, $device_login_h, $customer_id, $wcrb_device_extras, $device_note_h );
                            
                            // Store device in array for meta
                            $array_devices[] = $device_array;
                            
                            // ============================================
                            // PROCESS MULTIPLE SERVICES FOR THIS DEVICE
                            // ============================================
                            if ( isset( $_POST['wcrb_selected_services'][$device_identifier] ) && is_array( $_POST['wcrb_selected_services'][$device_identifier] ) ) {
                                $selected_services = $_POST['wcrb_selected_services'][$device_identifier];
                                
                                // Check for "other service" in this device
                                $other_service_desc = isset( $_POST['wcrb_other_service_description'][$device_identifier] ) ? sanitize_text_field( $_POST['wcrb_other_service_description'][$device_identifier] ) : '';
                                
                                // Check if "other_service" is in selected services array
                                $has_other_service = in_array( 'other_service', $selected_services );
                                
                                foreach ( $selected_services as $service_key ) {
                                    // Skip if it's empty
                                    if ( empty( $service_key ) ) {
                                        continue;
                                    }
                                    
                                    // Handle "other service"
                                    if ( $service_key == 'other_service' ) {
                                        if ( ! empty( $other_service_desc ) ) {
                                            $wc_extra_name = ! empty( $other_service_desc ) ? $other_service_desc : 'Other Service';
                                            
                                            $process_extra_array = array(
                                                "wc_extra_code"         => '', 
                                                "wc_extra_qty"          => '1', 
                                                "wc_extra_price"        => 0,
                                                "wc_extra_name"         => $wc_extra_name,
                                                "wc_extra_device"       => $device_post_id_h,
                                                "wc_extra_device_serial" => $device_serial_id_h
                                            );
                                            
                                            // Insert the extra service
                                            $insert_query = "INSERT INTO `{$computer_repair_items}` VALUES(NULL, %s, 'extras', %s)";
                                            /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
                                            $wpdb->query( $wpdb->prepare( $insert_query, $wc_extra_name, $post_id ) );
                                            $order_item_id = $wpdb->insert_id;
                                            
                                            // Insert meta data
                                            foreach( $process_extra_array as $key => $value ) {
                                                $extra_insert_query = "INSERT INTO `{$computer_repair_items_meta}` VALUES(NULL, %s, %s, %s)";
                                                /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
                                                $wpdb->query( $wpdb->prepare( $extra_insert_query, $order_item_id, $key, $value ) );
                                            }
                                        }
                                    } 
                                    // Handle regular service
                                    else {
                                        $wc_service_id = intval( $service_key );
                                        
                                        if ( $wc_service_id > 0 ) {
                                            $wc_service_name   = get_the_title( $wc_service_id );
                                            $wc_service_price  = get_post_meta( $wc_service_id, '_cost', true );
                                            
                                            // Get device-specific price if available
                                            if ( ! empty( $device_post_id_h ) ) {
                                                $device_specific_price = $WCRB_DEVICE_SERVICES->get_price_by_device_for_service( $device_post_id_h, $wc_service_id );
                                                if ( ! empty( $device_specific_price ) ) {
                                                    $wc_service_price = $device_specific_price;
                                                }
                                            }
                                            
                                            $wc_service_qty    = '1';
                                            $wc_service_code   = get_post_meta( $wc_service_id, '_service_code', true );
                                            $wc_special_tax    = get_post_meta( $wc_service_id, '_wc_use_tax', true );
                                            
                                            $wc_service_tax_value = '';
                                            
                                            if ( empty( $wc_special_tax ) ) {
                                                $wc_service_tax_value = $wc_primary_tax;    
                                            } else {
                                                $wc_service_tax_value = $wc_special_tax;
                                            }
                                            
                                            $process_service_array = array(
                                                "wc_service_code"            => $wc_service_code, 
                                                "wc_service_id"              => $wc_service_id, 
                                                "wc_service_qty"             => $wc_service_qty, 
                                                "wc_service_price"           => $wc_service_price,
                                                "wc_service_device"          => $device_post_id_h,
                                                "wc_service_device_serial"   => $device_serial_id_h
                                            );
                                            
                                            if ( $wc_use_taxes == 'on' ) {
                                                $tax_rate = wc_return_tax_rate( $wc_service_tax_value );
                                                $process_service_array["wc_service_tax"] = $tax_rate;    
                                            }
                                            
                                            // Insert the service
                                            $insert_query = "INSERT INTO `{$computer_repair_items}` VALUES(NULL, %s, 'services', %s)";
                                            /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
                                            $wpdb->query( $wpdb->prepare( $insert_query, $wc_service_name, $post_id ) );
                                            $order_item_id = $wpdb->insert_id;
                                            
                                            // Insert meta data
                                            foreach ( $process_service_array as $key => $value ) {
                                                $service_insert_query = "INSERT INTO `{$computer_repair_items_meta}` VALUES(NULL, %s, %s, %s)";
                                                /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
                                                $wpdb->query( $wpdb->prepare( $service_insert_query, $order_item_id, $key, $value ) );
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
                // Save devices array to post meta (empty for onlyservices mode)
                update_post_meta( $post_id, '_wc_device_data', $array_devices );
            }//End Process devices. 

            if ( isset( $_POST["repairBuddAttachment_file"] ) && ! empty( $_POST["repairBuddAttachment_file"] ) ) {
                $attachments = $_POST["repairBuddAttachment_file"];
                
                // Make sure it's an array
                if ( ! is_array( $attachments ) ) {
                    $attachments = array( $attachments );
                }
                
                foreach( $attachments as $attachment ) {
                    $attachment = sanitize_url( $attachment );
                    
                    // Basic validation - ensure it's not empty and looks like a URL
                    if ( ! empty( $attachment ) && filter_var( $attachment, FILTER_VALIDATE_URL ) ) {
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
            }

            //Let's finalize booking now.
            if ( isset( $case_number ) ) {
                wp_update_post(  array(
                    'ID'           => $post_id,
                    'post_title'   => $case_number,
                ) );
            }
            
            // ============================================
            // SUCCESS MESSAGE WITH APPOINTMENT DETAILS
            // ============================================
            $message = esc_html__("We have received your quote request we would get back to you asap! Thanks. Refresh the page to book more devices. ", "computer-repair-shop");
            $message .= '<br>' . sprintf( /* translators: %s: case number label from Settings */ esc_html__( "Your %s is ", "computer-repair-shop"), wcrb_get_label( 'casenumber', 'none' ) ) . ' { ' . esc_html( $case_number ) . ' } ';

            // Tell a guest whose e-mail already belongs to an account that the
            // booking was filed but their saved details were left as they were.
            // Returned separately so the front-end can render it as its own
            // notice below the appointment / calendar buttons.
            $wcrb_customer_account_notice = '';
            if ( ! empty( $wcrb_existing_account_untouched ) ) {
                // Point at the My Account page: for guests it renders the real
                // WordPress login form (with redirect_to), which is the shop's
                // public login screen.
                $wcrb_account_page_id = get_option( 'wc_rb_my_account_page_id' );
                $wcrb_login_url = ( ! empty( $wcrb_account_page_id ) && (int) $wcrb_account_page_id > 0 )
                    ? get_permalink( (int) $wcrb_account_page_id )
                    : wp_login_url();

                $wcrb_customer_account_notice = '<strong>' . esc_html__( 'Already a customer?', 'computer-repair-shop' ) . '</strong><br>' . esc_html__( 'An account already exists with this email address. Your booking is confirmed, but we did not change the details saved to that account because you were not logged in.', 'computer-repair-shop' ) . ' <a href="' . esc_url( $wcrb_login_url ) . '">' . esc_html__( 'Log in to update your details', 'computer-repair-shop' ) . '</a>.';
            }
            
            // Add appointment details to success message if appointment was created
            if ($appointment_id) {
                $appointment_message = '<br><br><strong>' . esc_html__('Appointment Details:', 'computer-repair-shop') . '</strong><br>';
                $appointment_message .= esc_html__('Appointment #:', 'computer-repair-shop') . ' ' . esc_html($appointment_number) . '<br>';
                $appointment_message .= esc_html__('Date:', 'computer-repair-shop') . ' ' . esc_html($selected_date) . '<br>';
                $appointment_message .= esc_html__('Time:', 'computer-repair-shop') . ' ' . esc_html($selected_time) . '<br>';
                $appointment_message .= esc_html__('Type:', 'computer-repair-shop') . ' ' . esc_html($appointment_type);
                
                $message .= $appointment_message;
            }

            $computer_repair_email = wcrb_admin_email( '' );
                
            $to      = $computer_repair_email;
            $WCRB_EMAILS->booking_email_to_administrator( $post_id, $to );

            // Process Customer Email - Include appointment details in booking email
            if ( isset( $user_email ) && ! empty( $user_email ) ) {
                $WCRB_EMAILS->booking_email_to_customer( $post_id, $user_email );
            }

            // Appointment confirmation email (store owner + customer) with the
            // add-to-calendar buttons. Sent separately from the booking email.
            if ( ! empty( $appointment_id ) ) {
                do_action( 'wcrb_appointment_created', $appointment_id, $appointment_data );
            }

            // Add to calendar links shown on the confirmation screen.
            $calendar_links = array();
            if ( ! empty( $appointment_id ) && class_exists( 'WCRB_APPOINTMENT_CALENDAR' ) ) {
                $calendar_links = WCRB_APPOINTMENT_CALENDAR::getInstance()->get_links_for_js( $appointment_id );
            }

            //Booking SMS To customer
            global $OBJ_SMS_SYSTEM;
            $OBJ_SMS_SYSTEM->wc_rb_status_send_the_sms( $post_id, 'booking_confirmation' );

            wp_send_json_success(
                array(
                    'booking_id'         => $post_id,
                    'appointment_id'     => $appointment_id,
                    'appointment_number' => isset($appointment_number) ? $appointment_number : '',
                    'calendar_links'     => $calendar_links,
                    'message'            => $message,
                    'account_notice'     => isset( $wcrb_customer_account_notice ) ? $wcrb_customer_account_notice : '',
                )
            );
        endif;

        wp_die();
    }
endif;