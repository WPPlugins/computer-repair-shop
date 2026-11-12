<?php
/**
 * Booking Appointment Options
 * RepairBuddy appointment options management
 *
 * @package computer-repair-shop
 * @version 4.1111
 */

defined( 'ABSPATH' ) || exit;

class WCRB_MANAGE_APPOINTMENT_OPTIONS {

	private static $instance = NULL;

	static public function getInstance() {
		if ( self::$instance === NULL )
            self::$instance = new self();
		return self::$instance;
	}

	private $TABID 		   = "wcrb_appointment_options";
    private $success_class = 'appointment_options_msg';

    function __construct() {
        add_action( 'wc_rb_settings_tab_menu_item',           [ $this, 'add_tab_in_settings_menu' ], 10, 2 );
        add_action( 'wc_rb_settings_tab_body',                [ $this, 'add_tab_in_settings_body' ], 10, 2 );
		add_action( 'wp_ajax_wcrb_update_appointment_options', [ $this, 'wcrb_update_settings' ] );
    }

    function add_tab_in_settings_menu() {
        $active = '';

        $menu_output = '<li class="tabs-title' . esc_attr($active) . '" role="presentation">';
        $menu_output .= '<a href="#' . esc_attr( $this->TABID ) . '" role="tab" aria-controls="' . esc_attr( $this->TABID ) . '" aria-selected="true" id="' . esc_attr( $this->TABID ) . '-label">';
        $menu_output .= '<h2>' . esc_html__( 'Appointment Options', 'computer-repair-shop' ) . '</h2>';
        $menu_output .=	'</a>';
        $menu_output .= '</li>';

        echo wp_kses_post( $menu_output );
    }

    function add_tab_in_settings_body() {
        $active = '';

		$setting_body = '<div class="tabs-panel team-wrap' . esc_attr( $active ) . '" 
        id="' . esc_attr( $this->TABID ) . '" 
        role="tabpanel" 
        aria-hidden="true" 
        aria-labelledby="' . esc_attr( $this->TABID ) . '-label">';

		$setting_body .= '<div class="wc-rb-manage-devices">';
		$setting_body .= '<h2>' . esc_html__( 'Appointment Options', 'computer-repair-shop' ) . '</h2>';
		
		$setting_body .= '<div class="' . esc_html( $this->success_class ) . '"></div>';

		$setting_body .= '<form data-async data-abide class="needs-validation" novalidate method="post" data-success-class=".' . esc_html( $this->success_class ) . '">';

        // Two column layout using Foundation grid
        $setting_body .= '<div class="grid-x grid-padding-x grid-margin-y">';
        
        // LEFT COLUMN - Appointment Options
        $setting_body .= '<div class="cell medium-7 large-8">';
        $setting_body .= '<div class="wc-rb-grey-bg-box">';
        $setting_body .= '<h3 class="mb-3 border-bottom pb-2">' . esc_html__( 'Service Delivery Options', 'computer-repair-shop' ) . '</h3>';
        
        $appointment_options = array();
        
        // Store option
        $appointment_options['store'] = array(
            'section_title' => esc_html__( 'Come by our store', 'computer-repair-shop' ),
            'title'       => 'Come by our store',
            'description' => 'Bring your device to our repair center at your convenience',
            'icon'        => 'store',
            'default_enabled' => true
        );

        // Pickup option
        $appointment_options['pickup'] = array(
            'section_title' => esc_html__( 'Let us pickup your device', 'computer-repair-shop' ),
            'title'       => 'Let us pickup your device',
            'description' => 'Schedule a pickup from your home or office',
            'icon'        => 'pickup',
            'default_enabled' => true
        );

        // Onsite option
        $appointment_options['onsite'] = array(
            'section_title' => esc_html__( 'Repair on your location', 'computer-repair-shop' ),
            'title'       => 'Repair on your location',
            'description' => 'Our technician will come to your location',
            'icon'        => 'onsite',
            'default_enabled' => true
        );

        // Ship option
        $appointment_options['ship'] = array(
            'section_title' => esc_html__( 'Ship device to us', 'computer-repair-shop' ),
            'title'       => 'Ship device to us',
            'description' => 'We\'ll provide shipping labels and instructions',
            'icon'        => 'shipping',
            'default_enabled' => true,
            'terms'       => 'TERMS FOR SENDING IN YOUR DEVICE

If possible, please create a full backup of your device before sending it.
While rare, some repairs may result in data loss.

Carefully package your device to prevent damage during transport.
Please send only the device itself, without chargers or accessories, using a trackable shipping service.

Our standard inspection process takes approximately one business day after we receive your device.

The repair details you submit are used as an initial reference.
Each device is thoroughly inspected to confirm the actual issue and final repair cost.

Once the inspection is complete, we will contact you to confirm pricing and share an invoice and secure payment link.

Repair work begins after payment is received.

The average repair time is around two business days, depending on the issue and parts availability.'
        );

        // Get saved enabled options
        $saved_enabled_options = get_option('wcrb_appointment_options_enabled', 'store,pickup,onsite,ship');
        $enabled_options_array = explode(',', $saved_enabled_options);
        $enabled_options_array = array_map('trim', $enabled_options_array);

        foreach( $appointment_options as $_index => $_option ) {
            $section_title = $_option['section_title'];
            $title         = $_option['title'];
            $description   = $_option['description'];
            $icon          = $_option['icon'];
            $has_terms     = isset($_option['terms']) ? true : false;
            
            // Build option names
            $option_enabled_name = 'wcrb_appointment_option_' . $_index . '_enabled';
            $option_title_name = 'wcrb_appointment_option_' . $_index . '_title';
            $option_desc_name = 'wcrb_appointment_option_' . $_index . '_description';
            $option_terms_name = 'wcrb_appointment_option_' . $_index . '_terms';

            // Get saved values or use defaults
            $_enabled = in_array($_index, $enabled_options_array);
            $_defaulttitle = get_option( $option_title_name, $title );
            $_defaultdescription = get_option( $option_desc_name, $description );
            
            // Get terms for shipping option
            if ($has_terms) {
                $_defaultterms = get_option( $option_terms_name, $_option['terms'] );
            }

            $setting_body .= '<div class="appointment-option-section mb-4">';
            $setting_body .= '<div class="grid-x grid-padding-x align-middle mb-2">';
            $setting_body .= '<div class="cell medium-8">';
            $setting_body .= '<h4 class="mb-1">' . esc_html( $section_title ) . '</h4>';
            $setting_body .= '</div>';
            $setting_body .= '<div class="cell medium-4 text-right">';
            
            // Enable/Disable toggle
            $checked = $_enabled ? 'checked="checked"' : '';
            $setting_body .= '<div class="switch large">';
            $setting_body .= '<input class="switch-input" id="' . esc_attr( $option_enabled_name ) . '" 
                                      name="' . esc_attr( $option_enabled_name ) . '" 
                                      type="checkbox" value="1" ' . $checked . '>';
            $setting_body .= '<label class="switch-paddle" for="' . esc_attr( $option_enabled_name ) . '">';
            $setting_body .= '<span class="show-for-sr">' . esc_html__( 'Enable/Disable', 'computer-repair-shop' ) . ' ' . esc_html( $section_title ) . '</span>';
            $setting_body .= '</label>';
            $setting_body .= '</div>';
            $setting_body .= '</div>';
            $setting_body .= '</div>';

            // Title option
            $setting_body .= '<div class="grid-x grid-padding-x mb-2">';
            $setting_body .= '<div class="cell medium-12">';
            $setting_body .= '<label for="' . esc_attr( $option_title_name ) . '" class="small-label">' . esc_html__( 'Title', 'computer-repair-shop' ) . '</label>';
            $setting_body .= '<input type="text" class="form-control" name="' . esc_attr( $option_title_name ) . '" id="' . esc_attr( $option_title_name ) . '" value="' . esc_attr( $_defaulttitle ) . '" />';
            $setting_body .= '</div>';
            $setting_body .= '</div>';

            // Description option
            $setting_body .= '<div class="grid-x grid-padding-x mb-2">';
            $setting_body .= '<div class="cell medium-12">';
            $setting_body .= '<label for="' . esc_attr( $option_desc_name ) . '" class="small-label">' . esc_html__( 'Description', 'computer-repair-shop' ) . '</label>';
            $setting_body .= '<textarea class="form-control" name="' . esc_attr( $option_desc_name ) . '" id="' . esc_attr( $option_desc_name ) . '" rows="2">' . esc_textarea( $_defaultdescription ) . '</textarea>';
            $setting_body .= '</div>';
            $setting_body .= '</div>';

            // Terms & Conditions (only for ship option)
            if ($has_terms) {
                $setting_body .= '<div class="grid-x grid-padding-x mb-2">';
                $setting_body .= '<div class="cell medium-12">';
                $setting_body .= '<label for="' . esc_attr( $option_terms_name ) . '" class="small-label">' . esc_html__( 'Shipping Terms & Instructions', 'computer-repair-shop' ) . '</label>';
                $setting_body .= '<textarea class="form-control" name="' . esc_attr( $option_terms_name ) . '" id="' . esc_attr( $option_terms_name ) . '" rows="6">' . esc_textarea( $_defaultterms ) . '</textarea>';
                $setting_body .= '</div>';
                $setting_body .= '</div>';
            }

            $setting_body .= '</div> <!-- End appointment-option-section -->';
        }

        $setting_body .= '</div>'; // End wc-rb-grey-bg-box
        $setting_body .= '</div>'; // End cell medium-7

        // RIGHT COLUMN - Time Slots & Working Days
        $setting_body .= '<div class="cell medium-5 large-4">';
        
        // TIME SLOTS
        $setting_body .= '<div class="wc-rb-grey-bg-box mb-4">';
        $setting_body .= '<h3 class="mb-3 border-bottom pb-2">' . esc_html__( 'Time Slots', 'computer-repair-shop' ) . '</h3>';
        
        // Time slot duration
        $time_slot_duration = get_option('wcrb_time_slot_duration', '30');
        $setting_body .= '<div class="grid-x grid-padding-x mb-3">';
        $setting_body .= '<div class="cell medium-12">';
        $setting_body .= '<label for="wcrb_time_slot_duration" class="small-label">' . esc_html__( 'Time Slot Duration (minutes)', 'computer-repair-shop' ) . '</label>';
        $setting_body .= '<select name="wcrb_time_slot_duration" id="wcrb_time_slot_duration" class="form-control">';
        
        $slot_options = array(
            '15' => '15 minutes',
            '30' => '30 minutes',
            '45' => '45 minutes',
            '60' => '60 minutes',
            '90' => '90 minutes',
            '120' => '120 minutes'
        );
        
        foreach ($slot_options as $value => $label) {
            $selected = ($value == $time_slot_duration) ? 'selected="selected"' : '';
            $setting_body .= '<option value="' . esc_attr($value) . '" ' . $selected . '>' . esc_html($label) . '</option>';
        }
        
        $setting_body .= '</select>';
        $setting_body .= '<p class="help-text">' . esc_html__( 'Appointment time slots will be divided into this duration', 'computer-repair-shop' ) . '</p>';
        $setting_body .= '</div>';
        $setting_body .= '</div>';

        // Buffer time between appointments
        $buffer_time = get_option('wcrb_buffer_time', '15');
        $setting_body .= '<div class="grid-x grid-padding-x mb-3">';
        $setting_body .= '<div class="cell medium-12">';
        $setting_body .= '<label for="wcrb_buffer_time" class="small-label">' . esc_html__( 'Buffer Time Between Appointments (minutes)', 'computer-repair-shop' ) . '</label>';
        $setting_body .= '<input type="number" min="0" max="60" step="5" 
                                 class="form-control" 
                                 name="wcrb_buffer_time" 
                                 id="wcrb_buffer_time" 
                                 value="' . esc_attr($buffer_time) . '" />';
        $setting_body .= '<p class="help-text">' . esc_html__( 'Time gap between consecutive appointments', 'computer-repair-shop' ) . '</p>';
        $setting_body .= '</div>';
        $setting_body .= '</div>';

        // Maximum appointments per day
        $max_appointments = get_option('wcrb_max_appointments_per_day', '20');
        $setting_body .= '<div class="grid-x grid-padding-x mb-3">';
        $setting_body .= '<div class="cell medium-12">';
        $setting_body .= '<label for="wcrb_max_appointments_per_day" class="small-label">' . esc_html__( 'Maximum Appointments Per Day', 'computer-repair-shop' ) . '</label>';
        $setting_body .= '<input type="number" min="1" max="100" step="1" 
                                 class="form-control" 
                                 name="wcrb_max_appointments_per_day" 
                                 id="wcrb_max_appointments_per_day" 
                                 value="' . esc_attr($max_appointments) . '" />';
        $setting_body .= '<p class="help-text">' . esc_html__( 'Limit total appointments per day to prevent overbooking', 'computer-repair-shop' ) . '</p>';
        $setting_body .= '</div>';
        $setting_body .= '</div>';

        // Booking lead time
        $booking_lead_time = get_option('wcrb_booking_lead_time', '3');
        $setting_body .= '<div class="grid-x grid-padding-x">';
        $setting_body .= '<div class="cell medium-12">';
        $setting_body .= '<label for="wcrb_booking_lead_time" class="small-label">' . esc_html__( 'Minimum Booking Notice (hours)', 'computer-repair-shop' ) . '</label>';
        $setting_body .= '<input type="number" min="1" max="168" step="1" 
                                 class="form-control" 
                                 name="wcrb_booking_lead_time" 
                                 id="wcrb_booking_lead_time" 
                                 value="' . esc_attr($booking_lead_time) . '" />';
        $setting_body .= '<p class="help-text">' . esc_html__( 'How many hours in advance customers must book', 'computer-repair-shop' ) . '</p>';
        $setting_body .= '</div>';
        $setting_body .= '</div>';

        $setting_body .= '</div>'; // End Time Slots box

        // WORKING DAYS SCHEDULE
        $setting_body .= '<div class="wc-rb-grey-bg-box">';
        $setting_body .= '<h3 class="mb-3 border-bottom pb-2">' . esc_html__( 'Working Days & Hours', 'computer-repair-shop' ) . '</h3>';
        $setting_body .= '<p class="help-text mb-3">' . esc_html__( 'Set your business hours for each day of the week', 'computer-repair-shop' ) . '</p>';
        
        $days_of_week = array(
            'sunday'    => __('Sunday', 'computer-repair-shop'),
            'monday'    => __('Monday', 'computer-repair-shop'),
            'tuesday'   => __('Tuesday', 'computer-repair-shop'),
            'wednesday' => __('Wednesday', 'computer-repair-shop'),
            'thursday'  => __('Thursday', 'computer-repair-shop'),
            'friday'    => __('Friday', 'computer-repair-shop'),
            'saturday'  => __('Saturday', 'computer-repair-shop')
        );
        
        foreach ($days_of_week as $day_key => $day_label) {
            $day_enabled = get_option('wcrb_' . $day_key . '_enabled', ($day_key == 'sunday' || $day_key == 'saturday') ? '0' : '1');
            $start_time = get_option('wcrb_' . $day_key . '_start_time', '09:00');
            $end_time = get_option('wcrb_' . $day_key . '_end_time', '17:00');
            
            $checked = ($day_enabled == '1') ? 'checked="checked"' : '';
            
            $setting_body .= '<div class="working-day-row grid-x grid-padding-x align-middle mb-2 pb-2 border-bottom">';
            
            // Day label and toggle
            $setting_body .= '<div class="cell medium-4">';
            $setting_body .= '<div class="grid-x align-middle">';
            $setting_body .= '<div class="cell shrink">';
            $setting_body .= '<div class="switch tiny">';
            $setting_body .= '<input class="switch-input day-toggle" 
                                      id="wcrb_' . esc_attr($day_key) . '_enabled" 
                                      name="wcrb_' . esc_attr($day_key) . '_enabled" 
                                      type="checkbox" value="1" ' . $checked . '>';
            $setting_body .= '<label class="switch-paddle" for="wcrb_' . esc_attr($day_key) . '_enabled">';
            $setting_body .= '<span class="show-for-sr">' . esc_html($day_label) . '</span>';
            $setting_body .= '</label>';
            $setting_body .= '</div>';
            $setting_body .= '</div>';
            $setting_body .= '<div class="cell auto">';
            $setting_body .= '<label for="wcrb_' . esc_attr($day_key) . '_enabled" class="day-label">' . esc_html($day_label) . '</label>';
            $setting_body .= '</div>';
            $setting_body .= '</div>';
            $setting_body .= '</div>';
            
            // Start time
            $setting_body .= '<div class="cell medium-4">';
            $setting_body .= '<label class="small-label show-for-medium">' . esc_html__('Start', 'computer-repair-shop') . '</label>';
            $setting_body .= '<select name="wcrb_' . esc_attr($day_key) . '_start_time" 
                                      id="wcrb_' . esc_attr($day_key) . '_start_time" 
                                      class="time-select" ' . ($day_enabled != '1' ? 'disabled' : '') . '>';
            
            $setting_body .= $this->generate_time_options($start_time);
            $setting_body .= '</select>';
            $setting_body .= '</div>';
            
            // End time
            $setting_body .= '<div class="cell medium-4">';
            $setting_body .= '<label class="small-label show-for-medium">' . esc_html__('End', 'computer-repair-shop') . '</label>';
            $setting_body .= '<select name="wcrb_' . esc_attr($day_key) . '_end_time" 
                                      id="wcrb_' . esc_attr($day_key) . '_end_time" 
                                      class="time-select" ' . ($day_enabled != '1' ? 'disabled' : '') . '>';
            
            $setting_body .= $this->generate_time_options($end_time);
            $setting_body .= '</select>';
            $setting_body .= '</div>';
            
            $setting_body .= '</div>'; // End working-day-row
        }

        $setting_body .= '</div>'; // End Working Days box
        $setting_body .= '</div>'; // End cell medium-5

        $setting_body .= '</div>'; // End grid-x

        // APPOINTMENT NOTIFICATIONS
        $setting_body .= $this->get_notification_settings_html();

		$setting_body .= '<div class="text-right mt-4">';
		$setting_body .= '<input type="hidden" name="form_type" value="wcrb_update_settings_form" />';
		$setting_body .= '<input type="hidden" name="form_action" value="wcrb_update_appointment_options" />';
		
		$setting_body .= wp_nonce_field( 'wcrb_nonce_appointment_options', 'wcrb_nonce_appointment_options_field', true, false );

		$setting_body .= '<button type="submit" class="button button-primary" data-type="rbssubmitdevices">' . esc_html__( 'Update Appointment Settings', 'computer-repair-shop' ) . '</button>';
		$setting_body .= '</div>';

		$setting_body .= '</form>';

		$setting_body .= '</div><!-- wc rb Devices /-->';

		$setting_body .= '</div><!-- Tabs Panel /-->';

		$allowedHTML = ( function_exists( 'wc_return_allowed_tags' ) ) ? wc_return_allowed_tags() : '';
		echo wp_kses( $setting_body, $allowedHTML );
    }

    /**
     * Renders the "Appointment Notifications" box: the editable email subject /
     * body for the customer and the store owner, plus the appointment SMS.
     *
     * @return string
     */
    private function get_notification_settings_html() {
        if ( ! class_exists( 'WCRB_APPOINTMENT_NOTIFICATIONS' ) ) {
            return '';
        }

        $defaults = WCRB_APPOINTMENT_NOTIFICATIONS::get_defaults();
        $placeholders = implode( ' ', WCRB_APPOINTMENT_NOTIFICATIONS::get_placeholders() );

        $output  = '<div class="wc-rb-grey-bg-box mt-3">';
        $output .= '<h3 class="mb-3 border-bottom pb-2">' . esc_html__( 'Appointment Notifications', 'computer-repair-shop' ) . '</h3>';
        $output .= '<p class="help-text mb-3">' . esc_html__( 'These emails are sent every time an appointment is created, from the booking system, the My Account screens and the admin area. The store owner email always receives a copy and the customer receives one when an email address is available.', 'computer-repair-shop' ) . '</p>';

        // Master toggle.
        $notify_disabled = ( get_option( 'wcrb_appointment_notify_disabled' ) === 'on' );
        $output .= '<div class="grid-x grid-padding-x align-middle mb-3">';
        $output .= '<div class="cell medium-4">';
        $output .= '<div class="grid-x align-middle">';
        $output .= '<div class="cell shrink">';
        $output .= '<div class="switch tiny">';
        $output .= '<input class="switch-input" id="wcrb_appointment_notify_disabled" name="wcrb_appointment_notify_disabled" type="checkbox" value="on" ' . checked( $notify_disabled, true, false ) . '>';
        $output .= '<label class="switch-paddle" for="wcrb_appointment_notify_disabled"><span class="show-for-sr">' . esc_html__( 'Disable appointment notifications', 'computer-repair-shop' ) . '</span></label>';
        $output .= '</div>';
        $output .= '</div>';
        $output .= '<div class="cell auto">';
        $output .= '<label for="wcrb_appointment_notify_disabled" class="day-label">' . esc_html__( 'Disable appointment notifications', 'computer-repair-shop' ) . '</label>';
        $output .= '</div>';
        $output .= '</div>';
        $output .= '</div>';
        $output .= '</div>';

        // Channel toggles.
        $output .= '<div class="grid-x grid-padding-x">';

        $toggles = array(
            'wcrb_appointment_notify_customer' => esc_html__( 'Email the customer', 'computer-repair-shop' ),
            'wcrb_appointment_notify_admin'    => esc_html__( 'Email the store owner', 'computer-repair-shop' ),
            'wcrb_appointment_notify_sms'      => esc_html__( 'Send SMS to the customer', 'computer-repair-shop' ),
        );

        foreach ( $toggles as $field => $label ) {
            $value = get_option( $field, 'on' );

            $output .= '<div class="cell medium-4">';
            $output .= '<label class="small-label">';
            $output .= '<input type="hidden" name="' . esc_attr( $field ) . '" value="off" />';
            $output .= '<input type="checkbox" name="' . esc_attr( $field ) . '" id="' . esc_attr( $field ) . '" value="on" ' . checked( $value, 'on', false ) . ' /> ';
            $output .= esc_html( $label );
            $output .= '</label>';
            $output .= '</div>';
        }

        $output .= '</div>';

        $output .= '<p class="help-text mt-2"><strong>' . esc_html__( 'Available keywords:', 'computer-repair-shop' ) . '</strong> <code>' . esc_html( $placeholders ) . '</code></p>';
        $output .= '<p class="help-text">' . esc_html__( 'Write the body as plain text - line breaks are kept as you type them, exactly like the booking emails. Use {{appointment_details}} to print the formatted table (date, time, type, location, reference), {{customer_details}} for the customer contact block and {{calendar_buttons}} for the Add to Google / Outlook / Apple Calendar buttons.', 'computer-repair-shop' ) . '</p>';

        $fields = array(
            'wcrb_appointment_email_subject_customer' => array(
                'label'   => esc_html__( 'Customer email subject', 'computer-repair-shop' ),
                'default' => $defaults['customer_subject'],
                'type'    => 'input',
            ),
            'wcrb_appointment_email_body_customer'    => array(
                'label'   => esc_html__( 'Customer email body', 'computer-repair-shop' ),
                'default' => $defaults['customer_body'],
                'type'    => 'textarea',
            ),
            'wcrb_appointment_email_subject_admin'    => array(
                'label'   => esc_html__( 'Store owner email subject', 'computer-repair-shop' ),
                'default' => $defaults['admin_subject'],
                'type'    => 'input',
            ),
            'wcrb_appointment_email_body_admin'       => array(
                'label'   => esc_html__( 'Store owner email body', 'computer-repair-shop' ),
                'default' => $defaults['admin_body'],
                'type'    => 'textarea',
            ),
            'wcrb_appointment_sms_message'            => array(
                'label'   => esc_html__( 'Appointment SMS message', 'computer-repair-shop' ),
                'default' => $defaults['sms_message'],
                'type'    => 'textarea',
            ),
        );

        foreach ( $fields as $field => $field_data ) {
            $value = get_option( $field, '' );
            if ( '' === $value ) {
                $value = $field_data['default'];
            }

            $output .= '<div class="grid-x grid-padding-x mt-2">';
            $output .= '<div class="cell medium-12">';
            $output .= '<label for="' . esc_attr( $field ) . '" class="small-label">' . esc_html( $field_data['label'] ) . '</label>';

            if ( 'textarea' === $field_data['type'] ) {
                $output .= '<textarea class="form-control" name="' . esc_attr( $field ) . '" id="' . esc_attr( $field ) . '" rows="10">' . esc_textarea( $value ) . '</textarea>';
            } else {
                $output .= '<input type="text" class="form-control" name="' . esc_attr( $field ) . '" id="' . esc_attr( $field ) . '" value="' . esc_attr( $value ) . '" />';
            }

            $output .= '</div>';
            $output .= '</div>';
        }

        $output .= '<p class="help-text mt-2">' . esc_html__( 'Empty fields fall back to the plugin defaults shown above. The appointment email also attaches an .ics calendar file.', 'computer-repair-shop' ) . '</p>';

        $output .= '</div>'; // End Appointment Notifications box

        return $output;
    }

    // Helper function to generate time options
    private function generate_time_options($selected_time = '09:00') {
        $output = '';
        $times = array();
        
        // Generate times from 00:00 to 23:30 in 30-minute increments
        for ($hour = 0; $hour < 24; $hour++) {
            for ($minute = 0; $minute < 60; $minute += 30) {
                $time = sprintf('%02d:%02d', $hour, $minute);
                $display_time = date_i18n( get_option( 'time_format', 'g:i A' ), strtotime( $time ), true );
                $times[$time] = $display_time;
            }
        }
        
        foreach ($times as $value => $label) {
            $selected = ($value == $selected_time) ? 'selected="selected"' : '';
            $output .= '<option value="' . esc_attr($value) . '" ' . $selected . '>' . esc_html($label) . '</option>';
        }
        
        return $output;
    }

    function wcrb_update_settings() {
        $message = '';
		$success = 'NO';

		$form_type = ( isset( $_POST['form_type'] ) ) ? sanitize_text_field( $_POST['form_type'] ) : '';
				
		if ( 
			isset( $_POST['wcrb_nonce_appointment_options_field'] ) 
			&& wp_verify_nonce( $_POST['wcrb_nonce_appointment_options_field'], 'wcrb_nonce_appointment_options' ) 
			&& $form_type == 'wcrb_update_settings_form' ) {

            // Define appointment options
            $appointment_options = array('store', 'pickup', 'onsite', 'ship');
            $enabled_options = array();

            // Process each appointment option
            foreach ($appointment_options as $option) {
                // Handle enable/disable toggle
                $option_enabled_name = 'wcrb_appointment_option_' . $option . '_enabled';
                $enabled = isset($_POST[$option_enabled_name]) && $_POST[$option_enabled_name] == '1';
                
                if ($enabled) {
                    $enabled_options[] = $option;
                }

                // Update title
                $option_title_name = 'wcrb_appointment_option_' . $option . '_title';
                if (isset($_POST[$option_title_name])) {
                    update_option($option_title_name, sanitize_text_field($_POST[$option_title_name]));
                }

                // Update description
                $option_desc_name = 'wcrb_appointment_option_' . $option . '_description';
                if (isset($_POST[$option_desc_name])) {
                    update_option($option_desc_name, sanitize_textarea_field($_POST[$option_desc_name]));
                }

                // Update terms for shipping option
                if ($option === 'ship') {
                    $option_terms_name = 'wcrb_appointment_option_' . $option . '_terms';
                    if (isset($_POST[$option_terms_name])) {
                        update_option($option_terms_name, sanitize_textarea_field($_POST[$option_terms_name]));
                    }
                }
            }

            // Save enabled options as comma-separated string
            update_option('wcrb_appointment_options_enabled', implode(',', $enabled_options));

            // Save Time Slot settings
            $time_slot_fields = array(
                'wcrb_time_slot_duration' => 'int',
                'wcrb_buffer_time' => 'int',
                'wcrb_max_appointments_per_day' => 'int',
                'wcrb_booking_lead_time' => 'int'
            );
            
            foreach ($time_slot_fields as $field => $type) {
                if (isset($_POST[$field])) {
                    $value = ($type == 'int') ? intval($_POST[$field]) : sanitize_text_field($_POST[$field]);
                    update_option($field, $value);
                }
            }

            // Save Working Days settings
            $days_of_week = array('sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday');
            
            foreach ($days_of_week as $day) {
                // Save day enabled status
                $enabled_field = 'wcrb_' . $day . '_enabled';
                $enabled = isset($_POST[$enabled_field]) && $_POST[$enabled_field] == '1' ? '1' : '0';
                update_option($enabled_field, $enabled);
                
                // Save start time
                $start_field = 'wcrb_' . $day . '_start_time';
                if (isset($_POST[$start_field]) && $enabled == '1') {
                    update_option($start_field, sanitize_text_field($_POST[$start_field]));
                }
                
                // Save end time
                $end_field = 'wcrb_' . $day . '_end_time';
                if (isset($_POST[$end_field]) && $enabled == '1') {
                    update_option($end_field, sanitize_text_field($_POST[$end_field]));
                }
            }

            // Save Appointment Notification settings
            $notification_toggles = array(
                'wcrb_appointment_notify_customer',
                'wcrb_appointment_notify_admin',
                'wcrb_appointment_notify_sms',
                'wcrb_appointment_notify_disabled'
            );

            foreach ($notification_toggles as $toggle) {
                $value = (isset($_POST[$toggle]) && $_POST[$toggle] === 'on') ? 'on' : 'off';
                update_option($toggle, $value);
            }

            $notification_texts = array(
                'wcrb_appointment_email_subject_customer' => 'subject',
                'wcrb_appointment_email_body_customer' => 'body',
                'wcrb_appointment_email_subject_admin' => 'subject',
                'wcrb_appointment_email_body_admin' => 'body',
                'wcrb_appointment_sms_message' => 'body'
            );

            foreach ($notification_texts as $field => $type) {
                if (!isset($_POST[$field])) {
                    continue;
                }

                // Bodies keep their line breaks (same as the booking emails),
                // so they are stored as plain text, never as HTML.
                $raw_value = wp_unslash($_POST[$field]);

                if ($type === 'subject') {
                    $value = sanitize_text_field($raw_value);
                } else {
                    $value = sanitize_textarea_field($raw_value);
                }

                update_option($field, $value);
            }

			$message = esc_html__( 'Appointment settings updated successfully!', 'computer-repair-shop' );
            $success = 'YES';
		} else {
			$message = esc_html__( 'Invalid Form', 'computer-repair-shop' );	
		}

		$values['message'] = $message;
		$values['success'] = $success;

		wp_send_json( $values );
		wp_die();
    } // End wcrb_update_settings
}