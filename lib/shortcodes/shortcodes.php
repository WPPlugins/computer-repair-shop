<?php
    //Include Shortcode Files.

    require_once WC_COMPUTER_REPAIR_SHOP_DIR . 'lib' . DS . 'shortcodes' . DS . 'list_products.php';
    require_once WC_COMPUTER_REPAIR_SHOP_DIR . 'lib' . DS . 'shortcodes' . DS . 'list_services.php';
    require_once WC_COMPUTER_REPAIR_SHOP_DIR . 'lib' . DS . 'shortcodes' . DS . 'order_status.php';
    require_once WC_COMPUTER_REPAIR_SHOP_DIR . 'lib' . DS . 'shortcodes' . DS . 'request_quote.php';
    require_once WC_COMPUTER_REPAIR_SHOP_DIR . 'lib' . DS . 'shortcodes' . DS . 'my_account.php';
    require_once WC_COMPUTER_REPAIR_SHOP_DIR . 'lib' . DS . 'shortcodes' . DS . 'book_my_service.php';
    require_once WC_COMPUTER_REPAIR_SHOP_DIR . 'lib' . DS . 'shortcodes' . DS . 'type_grouped_service.php';
    require_once WC_COMPUTER_REPAIR_SHOP_DIR . 'lib' . DS . 'shortcodes' . DS . 'book_device_and_services.php';
    require_once WC_COMPUTER_REPAIR_SHOP_DIR . 'lib' . DS . 'shortcodes' . DS . 'wc_book_my_warranty.php';

    require_once WC_COMPUTER_REPAIR_SHOP_DIR . 'lib' . DS . 'shortcodes' . DS . 'wcrb_booking_system.php';
    require_once WC_COMPUTER_REPAIR_SHOP_DIR . 'lib' . DS . 'shortcodes' . DS . 'wcrb_device_search.php';

/**
 * Start Job
 * Front End
 *
 * Selecting Device
 * @popup
 * @Since 3.53
 */
require_once WC_COMPUTER_REPAIR_SHOP_DIR . 'lib' . DS . 'shortcodes' . DS . 'start_job_by_device.php';

if ( ! function_exists( 'wcrb_booking_system_register' ) ) :
    /**
     * Register Scripts - Booking System
     * Register Styles - booking System
     * 
     * To Enque within Shortcodes 
     */
    function wcrb_booking_system_register() {
        // Get custom labels from plugin settings with defaults
        $_note_label            = ( empty( get_option( 'wc_note_label' ) ) ) ? esc_html__( 'Note', 'computer-repair-shop' ) : get_option( 'wc_note_label' );
        $_pin_code_label        = ( empty( get_option( 'wc_pin_code_label' ) ) ) ? esc_html__( 'Pin Code/Password', 'computer-repair-shop' ) : get_option( 'wc_pin_code_label' );
        $_device_label          = ( empty( get_option( 'wc_device_label' ) ) ) ? esc_html__( 'Device', 'computer-repair-shop' ) : get_option( 'wc_device_label' );
        $_device_brand_label    = ( empty( get_option( 'wc_device_brand_label' ) ) ) ? esc_html__( 'Device Brand', 'computer-repair-shop' ) : get_option( 'wc_device_brand_label' );
        $_device_label_plural   = ( empty( get_option( 'wc_device_label_plural' ) ) ) ? esc_html__( 'Devices', 'computer-repair-shop' ) : get_option( 'wc_device_label_plural' );
        $_device_type_label     = ( empty( get_option( 'wc_device_type_label' ) ) ) ? esc_html__( 'Device Type', 'computer-repair-shop' ) : get_option( 'wc_device_type_label' );
        $_device_type_label_plural = ( empty( get_option( 'wc_device_type_label_plural' ) ) ) ? esc_html__( 'Device Type', 'computer-repair-shop' ) : get_option( 'wc_device_type_label_plural' );
        
        // Also get other labels that might be in use
        $_casenumber_label      = ( empty( get_option( 'wc_casenumber_label' ) ) ) ? esc_html__( 'Case Number', 'computer-repair-shop' ) : get_option( 'wc_casenumber_label' );
        $_service_label         = ( empty( get_option( 'wc_service_label' ) ) ) ? esc_html__( 'Service', 'computer-repair-shop' ) : get_option( 'wc_service_label' );
        $_service_label_plural  = ( empty( get_option( 'wc_service_label_plural' ) ) ) ? esc_html__( 'Services', 'computer-repair-shop' ) : get_option( 'wc_service_label_plural' );

        // Enqueue styles
        wp_register_style('rb_booking_system', WC_COMPUTER_REPAIR_DIR_URL . '/assets/css/booking_system.css', array(), WC_CR_SHOP_VERSION, 'all');
        wp_register_script('rb_booking_system_js', WC_COMPUTER_REPAIR_DIR_URL . '/assets/js/booking_system.js', array('jquery'), WC_CR_SHOP_VERSION, true);

        // Combine all localized data into one object to avoid conflicts
        wp_localize_script('rb_booking_system_js', 'wcrb_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'ajax_action_filter_brands' => 'wcrb_filter_brands_by_type',
            'ajax_action_get_devices' => 'wcrb_get_devices_by_filters',
            'ajax_action_get_device_fields' => 'wcrb_get_device_fields',
            'ajax_action_get_device_services' => 'wcrb_get_device_services',
            'ajax_action_submit_booking' => 'wc_cr_submit_booking_form', // Your existing submit action
            'ajax_action_search' => 'wcrb_search_devices',
            'search_nonce' => wp_create_nonce('wcrb_search_nonce'),
            'booking_nonce' => wp_create_nonce('wcrb_booking_nonce'),
            'texts' => array(
                'continue' => __('Continue', 'computer-repair-shop'),
                'back' => __('Back', 'computer-repair-shop'),
                'continue_to_services' => __('Continue to Services', 'computer-repair-shop'),
                'continue_to_details' => __('Continue to Details', 'computer-repair-shop'),
                'device_type' => $_device_type_label,
                'device_brand' => $_device_brand_label,
                'device' => $_device_label,
                'devices' => $_device_label_plural,
                'select_device_first' => sprintf( __('Please select at least one %s first.', 'computer-repair-shop'), strtolower($_device_label) )
            ),
            'i18n' => array(
                // Loading messages
                'loading_time_slots' => __('Loading available time slots...', 'computer-repair-shop'),
                'loading_resources' => __('Loading...', 'computer-repair-shop'),
                
                // Availability messages
                'day_unavailable' => __('This day is not available for bookings', 'computer-repair-shop'),
                'no_working_hours' => __('No working hours for this day', 'computer-repair-shop'),
                'no_available_slots' => __('No available time slots', 'computer-repair-shop'),
                'slot_booked' => __('This time slot is already booked', 'computer-repair-shop'),
                'slot_past' => __('This time slot is in the past', 'computer-repair-shop'),
                
                // Error messages
                'select_at_least_one_device' => sprintf( __('Please select at least one %s first.', 'computer-repair-shop'), strtolower($_device_label) ),
                'select_at_least_one_service' => sprintf( __('Please select at least one %s to continue.', 'computer-repair-shop'), strtolower($_service_label) ),
                'select_appointment_option' => __('Please select an appointment option to continue.', 'computer-repair-shop'),
                'select_date_time' => __('Please select both a date and time to continue.', 'computer-repair-shop'),
                'select_available_slot' => __('Please select an available time slot.', 'computer-repair-shop'),
                'agree_shipping_terms' => __('Please agree to the shipping terms and instructions.', 'computer-repair-shop'),
                'appointment_type_unavailable' => __('This appointment type is not available.', 'computer-repair-shop'),
                
                // Validation messages
                'enter_phone_number' => __('Please enter a valid phone number', 'computer-repair-shop'),
                'enter_valid_email' => __('Please enter a valid email address', 'computer-repair-shop'),
                'field_required' => __('Please enter', 'computer-repair-shop'),
                'valid_phone_required' => __('Please enter a valid phone number', 'computer-repair-shop'),
                
                // Success messages
                'booking_successful' => __('Booking Successful!', 'computer-repair-shop'),
                'booking_failed' => __('Booking Failed', 'computer-repair-shop'),
                
                // Button labels
                'try_again' => __('Try Again', 'computer-repair-shop'),
                'previous_device' => __('Previous device', 'computer-repair-shop'),
                'next_device' => __('Next device', 'computer-repair-shop'),
                'previous' => __('Previous', 'computer-repair-shop'),
                'next' => __('Next', 'computer-repair-shop'),
                'continue' => __('Continue', 'computer-repair-shop'),
                'back' => __('Back', 'computer-repair-shop'),
                'continue_to_services' => sprintf( __('Continue to %s', 'computer-repair-shop'), $_service_label_plural ),
                'continue_to_appointment_options' => __('Continue to Appointment Options', 'computer-repair-shop'),
                'continue_to_details' => __('Continue to Details', 'computer-repair-shop'),
                'print_confirmation' => __('Print Confirmation', 'computer-repair-shop'),
                'new_booking' => __('New Booking', 'computer-repair-shop'),
                'edit_booking' => __('Edit Booking', 'computer-repair-shop'),
                
                // Section headings - Using custom labels
                'services_for' => sprintf( __('%s for', 'computer-repair-shop'), $_service_label_plural ),
                'service_option' => sprintf( __('%s Option', 'computer-repair-shop'), $_service_label ),
                'schedule' => __('Schedule', 'computer-repair-shop'),
                'date_label' => __('Date:', 'computer-repair-shop'),
                'time_label' => __('Time:', 'computer-repair-shop'),
                'appointment_details' => __('Appointment Details', 'computer-repair-shop'),
                'appointment_number' => __('Appointment #:', 'computer-repair-shop'),
                'appointment_type' => __('Type:', 'computer-repair-shop'),
                
                // Search
                'search_hint' => sprintf( __('Type to search for %s...', 'computer-repair-shop'), strtolower($_device_label_plural) ),
                'search_error' => __('Error loading search results', 'computer-repair-shop'),
                'no_search_results' => __('No results found for', 'computer-repair-shop'),
                'results' => __('Results', 'computer-repair-shop'),
                
                // Booking summary
                'devices' => $_device_label_plural,
                'services' => $_service_label_plural,
                'total' => __('Total', 'computer-repair-shop'),
                'booking_id' => sprintf( __('%s', 'computer-repair-shop'), $_casenumber_label ),
                'appointment_id' => __('Appointment ID', 'computer-repair-shop'),
                
                // Device labels
                'device_label' => $_device_label,
                'device_label_plural' => $_device_label_plural,
                'device_type_label' => $_device_type_label,
                'device_type_label_plural' => $_device_type_label_plural,
                'device_brand_label' => $_device_brand_label,
                
                // Process messages
                'processing' => __('Processing...', 'computer-repair-shop'),
                
                // Warranty
                'warranty_label' => __('Warranty Claim', 'computer-repair-shop'),
                
                // Other labels
                'note_label' => $_note_label,
                'pin_code_label' => $_pin_code_label
            )
        ));
    }
    add_action('wp_enqueue_scripts', 'wcrb_booking_system_register');
endif;

if ( ! function_exists( 'wc_comp_rep_register_foundation' ) ) :
    /**
     * Register Scripts
     * Register Styles
     * 
     * To Enque within Shortcodes 
     */
    function wc_comp_rep_register_foundation() {
        
        // enqueue foundation.min.
		wp_register_style( 'foundation-css', WC_COMPUTER_REPAIR_DIR_URL . '/assets/css/foundation.min.css', array(), '6.5.3', 'all' );
		wp_register_style( 'plugin-styles-wc', WC_COMPUTER_REPAIR_DIR_URL . '/assets/css/style.css', array(), WC_CR_SHOP_VERSION, 'all' );

        wp_register_script( 'foundation-js', WC_COMPUTER_REPAIR_DIR_URL . '/assets/admin/js/foundation.min.js', array( 'jquery' ), '6.5.3', true );
        wp_register_script( 'wc-cr-js', WC_COMPUTER_REPAIR_DIR_URL . '/assets/js/wc_cr_scripts.js', array( 'jquery' ), WC_CR_SHOP_VERSION, true );

        wp_register_style( 'select2', WC_COMPUTER_REPAIR_DIR_URL . '/assets/admin/css/select2.min.css', array(),'4.0.13','all' );
        wp_register_script( 'select2', WC_COMPUTER_REPAIR_DIR_URL . '/assets/admin/js/select2.min.js', array( 'jquery' ),  '4.0.13', true );

        //intl-tel-input
        wp_register_script( 'intl-tel-input', WC_COMPUTER_REPAIR_DIR_URL . '/assets/vendors/intl-tel-input/js/intlTelInputWithUtils.min.js', array( 'jquery' ), '23.1.0', true );
        wp_register_style( 'intl-tel-input', WC_COMPUTER_REPAIR_DIR_URL . '/assets/vendors/intl-tel-input/css/intlTelInput.min.css', array(),'23.1.0','all' );

        //Device Search Shortcode Assets
        wp_register_script( 'wcrb_devicesearch', WC_COMPUTER_REPAIR_DIR_URL . '/assets/js/_devicesearch.js', array( 'jquery' ), WC_CR_SHOP_VERSION, true );
        wp_register_style( 'wcrb_devicesearch', WC_COMPUTER_REPAIR_DIR_URL . '/assets/css/_devicesearch.css', array(), WC_CR_SHOP_VERSION,'all' );

        //Ajax Scripts
        wp_enqueue_script( 'ajax_script', WC_COMPUTER_REPAIR_DIR_URL . '/assets/js/ajax_scripts.js', array( 'jquery' ), WC_CR_SHOP_VERSION, true );
		wp_localize_script( 'ajax_script', 'ajax_obj', array( 'ajax_url' => admin_url( 'admin-ajax.php' ) ) );

        $post_types = array( 'rep_devices', 'rep_devices_other', 'rep_jobs', 'rep_products', 'rep_services', 'rep_reviews' );
        if ( in_array( get_post_type(), $post_types ) || isset( $_GET['review_id'] ) || isset( $_GET['case_number'] ) ) {
            wp_enqueue_style( 'foundation-css');
            wp_enqueue_style( 'plugin-styles-wc' );
			wp_enqueue_script("foundation-js");
			wp_enqueue_script("wc-cr-js");
			wp_enqueue_script("select2");
		}
    }// adding styles and scripts for wordpress admin.
    add_action( 'wp_enqueue_scripts', 'wc_comp_rep_register_foundation' );
endif;

if ( ! function_exists( 'wcrb_intl_tel_input_script' ) ) : 
    function wcrb_intl_tel_input_script() { ?>
        <script defer type="text/javascript">
			jQuery(document).ready(function(){
                const input = document.querySelector('input[name="phoneNumber_ol"]');
                
                if (input) {
                    // Store original value for backup
                    const originalValue = input.value;
                    
                    const iti = window.intlTelInput(input, {
                        <?php 
                            $_country = ( ! empty( get_option( 'wc_primary_country' ) ) ) ? strtolower( get_option( 'wc_primary_country' ) ) : "us";
                            $_lang = explode( '-', get_bloginfo( 'language' ) );
                            $_lang = $_lang[0];
                        ?>
                        i18n: "<?php echo esc_attr( $_lang ); ?>",
                        initialCountry: "<?php echo esc_attr( $_country ); ?>",
                        // Use your existing field name
                        hiddenInput: () => ({
                            phone: "phoneNumber",  // This creates hidden field named "phoneNumber"
                            country: "country_code"
                        }),
                        separateDialCode: true,
                        utilsScript: "<?php echo esc_url( WC_COMPUTER_REPAIR_DIR_URL ); ?>/assets/vendors/intl-tel-input/js/utils.js?1716383386062"
                    });

                    // Initialize with existing value
                    if (originalValue) {
                        iti.setNumber(originalValue);
                    }

                    // Find the form
                    const form = input.closest('form');
                    
                    // Create hidden field if it doesn't exist
                    if (form) {
                        let hiddenPhoneInput = form.querySelector('input[name="phoneNumber"]');
                        if (!hiddenPhoneInput) {
                            hiddenPhoneInput = document.createElement('input');
                            hiddenPhoneInput.type = 'hidden';
                            hiddenPhoneInput.name = 'phoneNumber';
                            form.appendChild(hiddenPhoneInput);
                        }
                        
                        // Also create country code field if needed
                        let countryInput = form.querySelector('input[name="country_code"]');
                        if (!countryInput) {
                            countryInput = document.createElement('input');
                            countryInput.type = 'hidden';
                            countryInput.name = 'country_code';
                            form.appendChild(countryInput);
                        }
                        
                        // Initialize hidden field with current value
                        if (iti.isValidNumber()) {
                            hiddenPhoneInput.value = iti.getNumber();
                            countryInput.value = iti.getSelectedCountryData().iso2;
                        } else if (originalValue) {
                            // If not valid but has original value, use that
                            hiddenPhoneInput.value = originalValue;
                        }
                    }

                    // Update hidden field on input change
                    input.addEventListener('change', function() {
                        if (iti.isValidNumber()) {
                            const phoneNumber = iti.getNumber();
                            const countryData = iti.getSelectedCountryData();
                            
                            // Update the visible input with national format
                            input.value = iti.getNumber(intlTelInputUtils.numberFormat.NATIONAL);
                            
                            // Update hidden fields
                            if (form) {
                                const hiddenPhoneInput = form.querySelector('input[name="phoneNumber"]');
                                const countryInput = form.querySelector('input[name="country_code"]');
                                
                                if (hiddenPhoneInput) {
                                    hiddenPhoneInput.value = phoneNumber;
                                }
                                if (countryInput) {
                                    countryInput.value = countryData.iso2;
                                }
                            }
                        }
                    });

                    // Also update on blur (when user leaves the field)
                    input.addEventListener('blur', function() {
                        if (iti.isValidNumber()) {
                            const phoneNumber = iti.getNumber();
                            const countryData = iti.getSelectedCountryData();
                            
                            if (form) {
                                const hiddenPhoneInput = form.querySelector('input[name="phoneNumber"]');
                                const countryInput = form.querySelector('input[name="country_code"]');
                                
                                if (hiddenPhoneInput) {
                                    hiddenPhoneInput.value = phoneNumber;
                                }
                                if (countryInput) {
                                    countryInput.value = countryData.iso2;
                                }
                            }
                        }
                    });

                    // Update before form submission
                    const formElement = input.closest('form');
                    if (formElement) {
                        formElement.addEventListener('submit', function(e) {
                            if (iti.isValidNumber()) {
                                const phoneNumber = iti.getNumber();
                                const countryData = iti.getSelectedCountryData();
                                
                                // Update hidden fields before submission
                                const hiddenPhoneInput = formElement.querySelector('input[name="phoneNumber"]');
                                const countryInput = formElement.querySelector('input[name="country_code"]');
                                
                                if (hiddenPhoneInput) {
                                    hiddenPhoneInput.value = phoneNumber;
                                }
                                if (countryInput) {
                                    countryInput.value = countryData.iso2;
                                }
                            } else {
                                // If invalid, use the visible input value
                                const hiddenPhoneInput = formElement.querySelector('input[name="phoneNumber"]');
                                if (hiddenPhoneInput) {
                                    hiddenPhoneInput.value = input.value;
                                }
                            }
                        });
                    }
                }
			});
        </script>
    <?php }
endif;

if ( ! function_exists( 'wcrb_intl_tel_input_script_admin' ) ) : 
    function wcrb_intl_tel_input_script_admin() { ?>
        <script type="text/javascript">
            jQuery(document).ready(function(){
                const phoneInputs   = document.querySelectorAll('input.customer_phone_ol');
                const output        = document.querySelector('input[name="customer_phone"]');
                
                phoneInputs.forEach(function(input) {
                    const iti = window.intlTelInput(input, {
                        <?php 
                            $_country = ( ! empty( get_option( 'wc_primary_country' ) ) ) ? strtolower( get_option( 'wc_primary_country' ) ) : "us";

                            $_lang = explode( '-', get_bloginfo( 'language' ) );
                            $_lang = $_lang[0];
                        ?>
                        i18n: "<?php echo esc_attr( $_lang ); ?>",
                        initialCountry: "<?php echo esc_attr( $_country ); ?>",
                        hiddenInput: () => ({ phone: "customer_phone", country: "country_code" }),
                        separateDialCode: true,
                        utilsScript: "<?php echo esc_url( WC_COMPUTER_REPAIR_DIR_URL ); ?>/assets/vendors/intl-tel-input/js/utils.js?1716383386062"
                    });
                    input.addEventListener('blur', function() {
                        jQuery('input[name="customer_phone"]').val(iti.getNumber());
                    });

                    input.onchange = () => {
                        if (!iti.isValidNumber()) {
                            alert( '<?php echo esc_html__( 'Invalid phone number', 'computer-repair-shop' ); ?>' );
                            return false;
                        }
                    };
                });
            });
        </script>
    <?php }
endif;