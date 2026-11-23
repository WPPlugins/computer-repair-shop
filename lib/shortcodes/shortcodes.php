<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Prevent direct access.
}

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
        global $wp_locale;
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
                'select_at_least_one_device' => sprintf( /* translators: %s: device label from Settings (lowercase) */ __( 'Please select at least one %s first.', 'computer-repair-shop'), strtolower($_device_label) ),
                'select_at_least_one_service' => sprintf( /* translators: %s: service label from Settings (lowercase) */ __( 'Please select at least one %s to continue.', 'computer-repair-shop'), strtolower($_service_label) ),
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
                'continue_to_services' => sprintf( /* translators: %s: plural service label from Settings */ __( 'Continue to %s', 'computer-repair-shop'), $_service_label_plural ),
                'continue_to_appointment_options' => __('Continue to Appointment Options', 'computer-repair-shop'),
                'continue_to_details' => __('Continue to Details', 'computer-repair-shop'),
                'print_confirmation' => __('Print Confirmation', 'computer-repair-shop'),
                'new_booking' => __('New Booking', 'computer-repair-shop'),
                'edit_booking' => __('Edit Booking', 'computer-repair-shop'),
                
                // Section headings - Using custom labels
                'services_for' => sprintf( /* translators: %s: plural service label from Settings */ __( '%s for', 'computer-repair-shop'), $_service_label_plural ),
                'service_option' => sprintf( /* translators: %s: service label from Settings */ __( '%s Option', 'computer-repair-shop'), $_service_label ),
                'schedule' => __('Schedule', 'computer-repair-shop'),
                'date_label' => __('Date:', 'computer-repair-shop'),
                'time_label' => __('Time:', 'computer-repair-shop'),
                'appointment_details' => __('Appointment Details', 'computer-repair-shop'),
                'appointment_number' => __('Appointment #:', 'computer-repair-shop'),
                'appointment_type' => __('Type:', 'computer-repair-shop'),
                
                // Search
                'search_hint' => sprintf( /* translators: %s: plural device label from Settings (lowercase) */ __( 'Type to search for %s...', 'computer-repair-shop'), strtolower($_device_label_plural) ),
                'search_error' => __('Error loading search results', 'computer-repair-shop'),
                'no_search_results' => __('No results found for', 'computer-repair-shop'),
                'results' => __('Results', 'computer-repair-shop'),
                
                // Booking summary
                'devices' => $_device_label_plural,
                'services' => $_service_label_plural,
                'total' => __('Total', 'computer-repair-shop'),
                'booking_id' => $_casenumber_label,
                'appointment_id' => __('Appointment ID', 'computer-repair-shop'),

                // Device selection (type > brand > device)
                'filter_by_model' => __('Filter by model', 'computer-repair-shop'),
                'all_models' => __('All models', 'computer-repair-shop'),
                'device_label' => $_device_label,

                // Estimated total states - a 0 total is never shown as a real estimate
                'price_on_request' => __('Price on request', 'computer-repair-shop'),
                'total_not_calculated' => __('Not calculated yet', 'computer-repair-shop'),
                'total_quote_after_inspection' => __('Price on request', 'computer-repair-shop'),
                'total_prices_hidden' => __('Prices not available online', 'computer-repair-shop'),
                'unpriced_note_single' =>/* translators: %d: number of selected services */ __('%d selected service has no online price and is quoted after inspection.', 'computer-repair-shop'),
                'unpriced_note_plural' =>/* translators: %d: number of selected services */ __('%d selected services have no online price and are quoted after inspection.', 'computer-repair-shop'),

                // Add to calendar buttons on the confirmation screen
                'add_to_calendar' => __('Add this appointment to your calendar:', 'computer-repair-shop'),
                'add_to_google'   => __('Add to Google Calendar', 'computer-repair-shop'),
                'add_to_outlook'  => __('Add to Outlook', 'computer-repair-shop'),
                'add_to_apple'    => __('Add to Apple Calendar', 'computer-repair-shop'),
                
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
            // Date/time formatting (follows WP Settings -> General)
            'date_format' => get_option('date_format', 'F j, Y'),
            'time_format' => get_option('time_format', 'g:i a'),
            'am' => isset($wp_locale->meridiem['am']) ? $wp_locale->meridiem['am'] : 'am',
            'pm' => isset($wp_locale->meridiem['pm']) ? $wp_locale->meridiem['pm'] : 'pm',
            'AM' => isset($wp_locale->meridiem['AM']) ? $wp_locale->meridiem['AM'] : 'AM',
            'PM' => isset($wp_locale->meridiem['PM']) ? $wp_locale->meridiem['PM'] : 'PM',
            'today' => current_time('Y-m-d'),
            'texts' => array(
                'continue' => __('Continue', 'computer-repair-shop'),
                'back' => __('Back', 'computer-repair-shop'),
                'continue_to_services' => __('Continue to Services', 'computer-repair-shop'),
                'continue_to_details' => __('Continue to Details', 'computer-repair-shop'),
                'device_type' => $_device_type_label,
                'device_brand' => $_device_brand_label,
                'device' => $_device_label,
                'devices' => $_device_label_plural,
                'select_device_first' => sprintf( /* translators: %s: device label from Settings (lowercase) */ __( 'Please select at least one %s first.', 'computer-repair-shop'), strtolower($_device_label) )
            ),
            'i18n' => $i18n_array
        ));
        wp_localize_script('rb_booking_system_js', 'wcrb_i18n', $i18n_array);
    }
    add_action('wp_enqueue_scripts', 'wcrb_booking_system_register');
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


/**
 * 1. REGISTER ALL ASSETS & ATTACH INLINE SCRIPTS
 * Runs on wp_enqueue_scripts. Only registers (does not enqueue).
 */
add_action( 'wp_enqueue_scripts', 'wcrb_register_all_plugin_assets' );
function wcrb_register_all_plugin_assets() {

    // --- STYLES ---
    wp_register_style( 'foundation-css', WC_COMPUTER_REPAIR_DIR_URL . '/assets/css/foundation.min.css', array(), '6.5.3', 'all' );
    wp_register_style( 'plugin-styles-wc', WC_COMPUTER_REPAIR_DIR_URL . '/assets/css/style.css', array(), WC_CR_SHOP_VERSION, 'all' );
    wp_register_style( 'select2', WC_COMPUTER_REPAIR_DIR_URL . '/assets/admin/css/select2.min.css', array(), '4.0.13', 'all' );
    wp_register_style( 'intl-tel-input', WC_COMPUTER_REPAIR_DIR_URL . '/assets/vendors/intl-tel-input/css/intlTelInput.min.css', array(), '29.2.3', 'all' );
    wp_register_style( 'wcrb_devicesearch', WC_COMPUTER_REPAIR_DIR_URL . '/assets/css/_devicesearch.css', array(), WC_CR_SHOP_VERSION, 'all' );
    wp_register_style( 'rb_booking_system', WC_COMPUTER_REPAIR_DIR_URL . '/assets/css/booking_system.css', array(), WC_CR_SHOP_VERSION, 'all' );

    // --- SCRIPTS (All set with in_footer = true) ---
    wp_register_script( 'foundation-js', WC_COMPUTER_REPAIR_DIR_URL . '/assets/admin/js/foundation.min.js', array( 'jquery' ), '6.5.3', true );
    wp_register_script( 'wc-cr-js', WC_COMPUTER_REPAIR_DIR_URL . '/assets/js/wc_cr_scripts.js', array( 'jquery' ), WC_CR_SHOP_VERSION, true );
    wp_register_script( 'select2', WC_COMPUTER_REPAIR_DIR_URL . '/assets/admin/js/select2.min.js', array( 'jquery' ), '4.0.13', true );
    wp_register_script( 'intl-tel-input', WC_COMPUTER_REPAIR_DIR_URL . '/assets/vendors/intl-tel-input/js/intlTelInputWithUtils.min.js', array( 'jquery' ), '29.2.3', true );
    wp_register_script( 'wcrb_devicesearch', WC_COMPUTER_REPAIR_DIR_URL . '/assets/js/_devicesearch.js', array( 'jquery' ), WC_CR_SHOP_VERSION, true );
    wp_register_script( 'rb_booking_system_js', WC_COMPUTER_REPAIR_DIR_URL . '/assets/js/booking_system.js', array( 'jquery' ), WC_CR_SHOP_VERSION, true );

    // Front-end helper (90 KB, fully event-delegated). Only load it on pages that
    // actually render a plugin form instead of on every page of the site.
    wp_register_script( 'ajax_script', WC_COMPUTER_REPAIR_DIR_URL . '/assets/js/ajax_scripts.js', array( 'jquery' ), WC_CR_SHOP_VERSION, true );
    wp_localize_script( 'ajax_script', 'ajax_obj', array(
        'ajax_url'       => admin_url( 'admin-ajax.php' ),
        'device_row_nonce' => wp_create_nonce( 'wcrb_device_row_nonce' ),
    ) );

    // Pre-enqueue in head if detected via post_content or WC endpoints (Prevents FOUC)
    wcrb_detect_and_pre_enqueue();

    if ( wcrb_page_needs_ajax_script() ) {
        wp_enqueue_script( 'ajax_script' );
    }
}

/**
 * Whether the current request renders a plugin form that needs ajax_scripts.js.
 *
 * Any page that wcrb_detect_and_pre_enqueue() matched has a plugin form on it.
 * Pages rendering the shortcode without a pre-enqueue are covered too.
 *
 * @return bool
 */
function wcrb_page_needs_ajax_script() {
    global $post;

    // Pages that already enqueued a plugin script via wcrb_enqueue_assets().
    // Those render the same forms (e.g. the Woo account "repair orders" endpoint
    // calls wcrb_enqueue_assets() during template output, after this hook ran).
    foreach ( array( 'foundation-js', 'wc-cr-js', 'wcrb_devicesearch', 'rb_booking_system_js' ) as $handle ) {
        if ( wp_script_is( $handle, 'enqueued' ) ) {
            return true;
        }
    }

    if ( function_exists( 'is_wc_endpoint_url' )
        && ( is_wc_endpoint_url( 'rb-repair-estimates' ) || is_wc_endpoint_url( 'rb-repair-orders' ) ) ) {
        return true;
    }

    $post_types = array( 'rep_devices', 'rep_devices_other', 'rep_jobs', 'rep_products', 'rep_services', 'rep_reviews' );
    if ( in_array( get_post_type(), $post_types, true ) || isset( $_GET['review_id'] ) || isset( $_GET['case_number'] ) ) {
        return true;
    }

    if ( is_a( $post, 'WP_Post' ) ) {
        $shortcodes = array(
            'wcrb_search_and_book', 'wcrb_booking_system', 'wc_book_my_warranty',
            'wc_book_type_grouped_service', 'wc_start_job_with_device', 'wc_request_quote_form',
            'wc_order_status_form', 'wc_cr_my_account_old', 'wc_list_services', 'wc_list_products',
            'wc_book_my_service', 'wc_get_order_feedback', 'wcrb_display_reviews',
        );
        foreach ( $shortcodes as $sc ) {
            if ( has_shortcode( $post->post_content, $sc ) ) {
                return true;
            }
        }
    }

    return false;
}

/**
 * 2. EXACT ASSET MAPPING FOR EACH SHORTCODE / CONTEXT
 */
function wcrb_enqueue_assets( $context ) {
    switch ( $context ) {

        case 'wcrb_search_and_book':
            wp_enqueue_style( 'wcrb_devicesearch' );
            wp_enqueue_script( 'wcrb_devicesearch' );
            break;

        case 'wcrb_booking_system':
            wp_enqueue_style( 'rb_booking_system' );
            wp_enqueue_style( 'intl-tel-input' );
            wp_enqueue_script( 'intl-tel-input' );
            wp_enqueue_script( 'rb_booking_system_js' );
            wp_enqueue_script( 'select2' );
            break;

        case 'wc_book_my_warranty':
        case 'wc_book_type_grouped_service':
        case 'wc_book_my_service':
        case 'rb-repair-estimates':
        case 'rb-repair-orders':
            wp_enqueue_style( 'foundation-css' );
            wp_enqueue_style( 'plugin-styles-wc' );
            wp_enqueue_style( 'intl-tel-input' );
            wp_enqueue_script( 'foundation-js' );
            wp_enqueue_script( 'intl-tel-input' );
            break;

        case 'wc_start_job_with_device':
            wp_enqueue_style( 'foundation-css' );
            wp_enqueue_style( 'plugin-styles-wc' );
            wp_enqueue_style( 'intl-tel-input' );
            wp_enqueue_style( 'select2' );
            wp_enqueue_script( 'foundation-js' );
            wp_enqueue_script( 'wc-cr-js' );
            wp_enqueue_script( 'intl-tel-input' );
            wp_enqueue_script( 'select2' );
            break;

        case 'wc_request_quote_form':
            wp_enqueue_style( 'foundation-css' );
            wp_enqueue_style( 'plugin-styles-wc' );
            wp_enqueue_style( 'intl-tel-input' );
            wp_enqueue_script( 'intl-tel-input' );
            break;

        case 'wc_order_status_form':
        case 'wc_get_order_feedback':
            wp_enqueue_style( 'foundation-css' );
            wp_enqueue_style( 'plugin-styles-wc' );
            wp_enqueue_script( 'foundation-js' );
            wp_enqueue_script( 'wc-cr-js' );
            wp_enqueue_script( 'select2' );
            break;

        case 'wc_cr_my_account_old':
            wp_enqueue_style( 'foundation-css' );
            wp_enqueue_style( 'plugin-styles-wc' );
            wp_enqueue_style( 'intl-tel-input' );
            wp_enqueue_script( 'foundation-js' );
            wp_enqueue_script( 'wc-cr-js' );
            wp_enqueue_script( 'select2' );
            wp_enqueue_script( 'intl-tel-input' );
            break;

        case 'wc_list_services':
        case 'wc_list_products':
        case 'wcrb_display_reviews':
            wp_enqueue_style( 'foundation-css' );
            wp_enqueue_style( 'plugin-styles-wc' );
            break;
    }
}

/**
 * 3. PRE-ENQUEUE IN HEADER WHEN DETECTABLE (Optional optimization for regular pages)
 */
function wcrb_detect_and_pre_enqueue() {
    global $post;

    // Check WooCommerce endpoints
    if ( function_exists( 'is_wc_endpoint_url' ) ) {
        if ( is_wc_endpoint_url( 'rb-repair-estimates' ) ) {
            wcrb_enqueue_assets( 'rb-repair-estimates' );
            return;
        }
        if ( is_wc_endpoint_url( 'rb-repair-orders' ) ) {
            wcrb_enqueue_assets( 'rb-repair-orders' );
            return;
        }
    }

    // Check custom post types or URL params
    $post_types = array( 'rep_devices', 'rep_devices_other', 'rep_jobs', 'rep_products', 'rep_services', 'rep_reviews' );
    if ( in_array( get_post_type(), $post_types ) || isset( $_GET['review_id'] ) || isset( $_GET['case_number'] ) ) {
        wcrb_enqueue_assets( 'wc_start_job_with_device' );
        return;
    }

    // Check standard post content for shortcodes
    if ( is_a( $post, 'WP_Post' ) ) {
        $shortcodes = array(
            'wcrb_search_and_book',
            'wcrb_booking_system',
            'wc_book_my_warranty',
            'wc_book_type_grouped_service',
            'wc_start_job_with_device',
            'wc_request_quote_form',
            'wc_order_status_form',
            'wc_cr_my_account_old',
            'wc_list_services',
            'wc_list_products',
            'wc_book_my_service',
            'wc_get_order_feedback',
            'wcrb_display_reviews',
        );

        foreach ( $shortcodes as $sc ) {
            if ( has_shortcode( $post->post_content, $sc ) ) {
                wcrb_enqueue_assets( $sc );
            }
        }
    }
}