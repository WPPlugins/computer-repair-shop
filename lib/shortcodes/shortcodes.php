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

        $i18n_array = array(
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
            );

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
            'i18n' => $i18n_array
        ));
        wp_localize_script('rb_booking_system_js', 'wcrb_i18n', $i18n_array);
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
        wp_register_script( 'intl-tel-input', WC_COMPUTER_REPAIR_DIR_URL . '/assets/vendors/intl-tel-input/js/intlTelInputWithUtils.min.js', array( 'jquery' ), '29.2.3', true );
        wp_register_style( 'intl-tel-input', WC_COMPUTER_REPAIR_DIR_URL . '/assets/vendors/intl-tel-input/css/intlTelInput.min.css', array(),'29.2.3','all' );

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
                    const originalValue = input.value;
                    
                    const iti = window.intlTelInput(input, {
                        <?php 
                            $_country = ( ! empty( get_option( 'wc_primary_country' ) ) ) ? strtolower( get_option( 'wc_primary_country' ) ) : "us";
                            $_lang = explode( '-', get_bloginfo( 'language' ) );
                            $_lang = $_lang[0];
                        ?>
                        uiTranslations: "<?php echo esc_attr( $_lang ); ?>",
                        initialCountry: "<?php echo esc_attr( $_country ); ?>",
                        hiddenInputs: () => ({
                            phone: "phoneNumber",
                            country: "country_code"
                        }),
                        separateDialCode: true,
                        loadUtils: () => import("<?php echo esc_url( WC_COMPUTER_REPAIR_DIR_URL ); ?>/assets/vendors/intl-tel-input/js/utils.js?1716383386062")
                    });

                    iti.promise.then(() => {
                        if (originalValue) iti.setNumber(originalValue);
                    });

                    const form = input.closest('form');
                    if (form) {
                        // Ensure hidden fields exist
                        let hiddenPhone = form.querySelector('input[name="phoneNumber"]');
                        if (!hiddenPhone) {
                            hiddenPhone = document.createElement('input');
                            hiddenPhone.type = 'hidden';
                            hiddenPhone.name = 'phoneNumber';
                            form.appendChild(hiddenPhone);
                        }
                        let hiddenCountry = form.querySelector('input[name="country_code"]');
                        if (!hiddenCountry) {
                            hiddenCountry = document.createElement('input');
                            hiddenCountry.type = 'hidden';
                            hiddenCountry.name = 'country_code';
                            form.appendChild(hiddenCountry);
                        }

                        // Initial update
                        iti.promise.then(() => {
                            if (iti.isValidNumber()) {
                                hiddenPhone.value = iti.getNumber();
                                hiddenCountry.value = iti.getSelectedCountry().iso2;
                            } else if (originalValue) {
                                hiddenPhone.value = originalValue;
                            }
                        });

                        // Update on change, blur, and input (for live updates)
                        const updateHidden = () => {
                            iti.promise.then(() => {
                                if (iti.isValidNumber()) {
                                    const number = iti.getNumber();
                                    const country = iti.getSelectedCountry();
                                    hiddenPhone.value = number;
                                    hiddenCountry.value = country.iso2;
                                    // Optionally format the visible input
                                    input.value = iti.getNumber(intlTelInput.NUMBER_FORMAT.NATIONAL);
                                } else {
                                    // If invalid, store raw value in hidden (or clear)
                                    hiddenPhone.value = input.value;
                                }
                            });
                        };

                        input.addEventListener('input', updateHidden);
                        input.addEventListener('change', updateHidden);
                        input.addEventListener('blur', updateHidden);

                        // Before submit, ensure hidden fields are up to date
                        form.addEventListener('submit', function(e) {
                            updateHidden();
                        });
                    }

                    // Validation feedback (optional)
                    input.addEventListener('blur', function() {
                        iti.promise.then(() => {
                            if (!iti.isValidNumber()) {
                                const errorCode = iti.getValidationError();
                                let msg = '<?php echo esc_html__( 'Invalid phone number', 'computer-repair-shop' ); ?>';
                                const errors = {
                                    'INVALID_COUNTRY_CODE': '<?php echo esc_html__( 'Invalid country code', 'computer-repair-shop' ); ?>',
                                    'TOO_SHORT': '<?php echo esc_html__( 'Phone number is too short', 'computer-repair-shop' ); ?>',
                                    'TOO_LONG': '<?php echo esc_html__( 'Phone number is too long', 'computer-repair-shop' ); ?>',
                                    'NOT_A_NUMBER': '<?php echo esc_html__( 'Contains non-numeric characters', 'computer-repair-shop' ); ?>'
                                };
                                if (errors[errorCode]) msg = errors[errorCode];
                                alert(msg);
                            }
                        });
                    });
                }
            });
        </script>
    <?php }
endif;

if ( ! function_exists( 'wcrb_intl_tel_input_script_admin' ) ) : 
    function wcrb_intl_tel_input_script_admin() { ?>
        <script type="text/javascript">
            jQuery(document).ready(function(){
                const visibleInputs = document.querySelectorAll('input.customer_phone_ol');
                // Find the hidden output field (may be multiple forms, but we'll handle each)
                visibleInputs.forEach(function(input) {
                    const form = input.closest('form');
                    if (!form) return;

                    // Get or create hidden fields inside this form
                    let hiddenPhone = form.querySelector('input[name="customer_phone"]');
                    if (!hiddenPhone) {
                        hiddenPhone = document.createElement('input');
                        hiddenPhone.type = 'hidden';
                        hiddenPhone.name = 'customer_phone';
                        form.appendChild(hiddenPhone);
                    }
                    let hiddenCountry = form.querySelector('input[name="country_code"]');
                    if (!hiddenCountry) {
                        hiddenCountry = document.createElement('input');
                        hiddenCountry.type = 'hidden';
                        hiddenCountry.name = 'country_code';
                        form.appendChild(hiddenCountry);
                    }

                    // Initialize intl-tel-input
                    const iti = window.intlTelInput(input, {
                        <?php 
                            $_country = ( ! empty( get_option( 'wc_primary_country' ) ) ) ? strtolower( get_option( 'wc_primary_country' ) ) : "us";
                            $_lang = explode( '-', get_bloginfo( 'language' ) );
                            $_lang = $_lang[0];
                        ?>
                        uiTranslations: "<?php echo esc_attr( $_lang ); ?>",
                        initialCountry: "<?php echo esc_attr( $_country ); ?>",
                        hiddenInputs: () => ({ phone: "customer_phone", country: "country_code" }),
                        separateDialCode: true,
                        loadUtils: () => import("<?php echo esc_url( WC_COMPUTER_REPAIR_DIR_URL ); ?>/assets/vendors/intl-tel-input/js/utils.js?1716383386062")
                    });

                    // Initialise hidden fields with any existing value
                    iti.promise.then(() => {
                        if (hiddenPhone.value) {
                            iti.setNumber(hiddenPhone.value);
                        } else if (input.value) {
                            iti.setNumber(input.value);
                        }
                        // Update hidden fields
                        if (iti.isValidNumber()) {
                            hiddenPhone.value = iti.getNumber();
                            hiddenCountry.value = iti.getSelectedCountry().iso2;
                        } else {
                            hiddenPhone.value = input.value;
                        }
                    });

                    // Helper to update hidden fields
                    const updateHidden = () => {
                        iti.promise.then(() => {
                            if (iti.isValidNumber()) {
                                const number = iti.getNumber();
                                const country = iti.getSelectedCountry();
                                hiddenPhone.value = number;
                                hiddenCountry.value = country.iso2;
                                // Format visible input nicely
                                input.value = iti.getNumber(intlTelInput.NUMBER_FORMAT.NATIONAL);
                            } else {
                                // If invalid, still store raw value
                                hiddenPhone.value = input.value;
                            }
                        });
                    };

                    // Update on various events
                    input.addEventListener('input', updateHidden);
                    input.addEventListener('change', updateHidden);
                    input.addEventListener('blur', updateHidden);

                    // Before form submit, ensure hidden fields are current
                    form.addEventListener('submit', function(e) {
                        updateHidden();
                    });

                    // Validation feedback on blur (optional)
                    input.addEventListener('blur', function() {
                        iti.promise.then(() => {
                            if (!iti.isValidNumber()) {
                                const errorCode = iti.getValidationError();
                                let msg = '<?php echo esc_html__( 'Invalid phone number', 'computer-repair-shop' ); ?>';
                                const errors = {
                                    'INVALID_COUNTRY_CODE': '<?php echo esc_html__( 'Invalid country code', 'computer-repair-shop' ); ?>',
                                    'TOO_SHORT': '<?php echo esc_html__( 'Phone number is too short', 'computer-repair-shop' ); ?>',
                                    'TOO_LONG': '<?php echo esc_html__( 'Phone number is too long', 'computer-repair-shop' ); ?>',
                                    'NOT_A_NUMBER': '<?php echo esc_html__( 'Contains non-numeric characters', 'computer-repair-shop' ); ?>'
                                };
                                if (errors[errorCode]) msg = errors[errorCode];
                                alert(msg);
                            }
                        });
                    });
                });
            });
        </script>
    <?php }
endif;