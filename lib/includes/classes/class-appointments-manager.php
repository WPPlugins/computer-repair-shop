<?php
/**
 * Appointments Manager
 *
 * Helpful class for managing appointments
 *
 * @package computer-repair-shop
 * @version 4.1115
 */
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WC_CR_Appointments_Manager' ) ) :
class WC_CR_Appointments_Manager {
    private static $instance = null;
    
    public static function getInstance() {
        if ( self::$instance == null ) {
            self::$instance = new WC_CR_Appointments_Manager();
        }
        return self::$instance;
    }
    
    public function current_timestamp() {
        return current_time( 'timestamp' );
    }

    public function current_date( $format = 'Y-m-d' ) {
        return current_time( $format );
    }

    public function current_datetime( $format = 'mysql' ) {
        return current_time( $format );
    }

    public function format_date( $timestamp, $format = 'Y-m-d' ) {
        return date_i18n( $format, $timestamp );
    }

    public function date_to_timestamp( $date_string ) {
        $wp_timezone = wp_timezone();
        $datetime = DateTime::createFromFormat( 'Y-m-d', $date_string, $wp_timezone );
        
        if ( $datetime === false ) {
            $timestamp      = strtotime($date_string . ' 00:00:00');
            $gmt_offset     = get_option('gmt_offset') * HOUR_IN_SECONDS;
            return $timestamp + $gmt_offset;
        }
        return $datetime->getTimestamp();
    }
    
    /**
     * Builds the next appointment reference, e.g. APT-2026-0042.
     *
     * Uses the highest sequence number already issued this year, not the number
     * attached to the newest row. Taking the newest row's number meant that
     * deleting the most recent appointment caused the next booking to reuse its
     * number, which then collided with the UNIQUE index on appointment_number.
     *
     * Deleted appointments keep their number, so this stays monotonic.
     */
    public function generate_appointment_number() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'wc_cr_appointments';

        $year = wp_date( 'Y', $this->current_timestamp() );

        // Pull every reference for this year and take the highest sequence.
        // The suffix is 4+ digits, so a plain string sort would be wrong once the
        // sequence passes 9999; compare as integers instead.
        $numbers = $wpdb->get_col( $wpdb->prepare(
            "SELECT appointment_number FROM $table_name WHERE appointment_number LIKE %s",
            "APT-$year-%"
        ) );

        $max_seq = 0;

        foreach ( (array) $numbers as $number ) {
            $parts = explode( '-', (string) $number );

            if ( isset( $parts[2] ) ) {
                $seq = intval( $parts[2] );

                if ( $seq > $max_seq ) {
                    $max_seq = $seq;
                }
            }
        }

        $new_seq = str_pad( $max_seq + 1, 4, '0', STR_PAD_LEFT );

        return "APT-$year-$new_seq";
    }
    
    public function get_appointment_types() {
        $saved_enabled_options = get_option( 'wcrb_appointment_options_enabled', 'store,pickup,onsite,ship' );
        $enabled_options_array = explode(',', $saved_enabled_options);
        $enabled_options_array = array_map('trim', $enabled_options_array);
        
        $types = array();
        
        $option_keys = array( 'store', 'pickup', 'onsite', 'ship' );
        foreach ($option_keys as $option_key) {
            if (in_array($option_key, $enabled_options_array)) {
                $title = get_option('wcrb_appointment_option_' . $option_key . '_title', '');
                $description = get_option('wcrb_appointment_option_' . $option_key . '_description', '');
                
                if ( empty( $title ) ) {
                    switch ( $option_key ) {
                        case 'store':
                            $title = __('Come by our store', 'computer-repair-shop');
                            break;
                        case 'pickup':
                            $title = __('Let us pickup your device', 'computer-repair-shop');
                            break;
                        case 'onsite':
                            $title = __('Repair on your location', 'computer-repair-shop');
                            break;
                        case 'ship':
                            $title = __('Ship device to us', 'computer-repair-shop');
                            break;
                    }
                }
                
                $types[$option_key] = $title;
            }
        }
        if (empty($types)) {
            $types['store'] = __('Come by our store', 'computer-repair-shop');
        }
        return $types;
    }
    
    public function get_appointment_type_descriptions() {
        $descriptions = array();
        
        $option_keys = array('store', 'pickup', 'onsite', 'ship');
        foreach ($option_keys as $option_key) {
            $description = get_option('wcrb_appointment_option_' . $option_key . '_description', '');
            if (!empty($description)) {
                $descriptions[$option_key] = $description;
            }
        }
        
        return $descriptions;
    }
    
    public function get_shipping_terms() {
        $saved_enabled_options = get_option('wcrb_appointment_options_enabled', 'store,pickup,onsite,ship');
        $enabled_options_array = explode(',', $saved_enabled_options);
        
        if (in_array('ship', $enabled_options_array)) {
            return get_option('wcrb_appointment_option_ship_terms', '');
        }
        
        return '';
    }
    
    public function get_time_slot_duration() {
        return get_option('wcrb_time_slot_duration', '30');
    }
    
    public function get_buffer_time() {
        return get_option('wcrb_buffer_time', '15');
    }
    
    public function get_max_appointments_per_day() {
        return get_option('wcrb_max_appointments_per_day', '20');
    }
    
    public function get_booking_lead_time() {
        return get_option('wcrb_booking_lead_time', '3');
    }
    
    public function get_working_hours($day) {
        $enabled = get_option('wcrb_' . $day . '_enabled', ($day == 'sunday' || $day == 'saturday') ? '0' : '1');
        
        if ($enabled != '1') {
            return array('enabled' => false);
        }
        
        return array(
            'enabled' => true,
            'start_time' => get_option('wcrb_' . $day . '_start_time', '09:00'),
            'end_time' => get_option('wcrb_' . $day . '_end_time', '17:00')
        );
    }
    
    public function get_working_days_schedule() {
        $days_of_week = array('sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday');
        $schedule = array();
        
        foreach ($days_of_week as $day) {
            $schedule[$day] = $this->get_working_hours($day);
        }
        
        return $schedule;
    }
    
    public function is_date_available($date) {
        $date = trim($date);

        $today = $this->current_date('Y-m-d');
        
        if ( $date < $today ) {
            return false;
        }
        
        $timestamp_utc  = strtotime( $date . ' 00:00:00 UTC' );
        $day_of_week    = strtolower( wp_date( 'l', $timestamp_utc ) );
        $working_hours  = $this->get_working_hours($day_of_week);
        
        return $working_hours['enabled'];
    }
    
    public function get_available_time_slots($date, $technician_id = null) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'wc_cr_appointments';
    
    $date_timestamp = $this->date_to_timestamp($date);
    
    $day_of_week    = strtolower( wp_date( 'l', $date_timestamp ) );
    $working_hours  = $this->get_working_hours($day_of_week);
    
    if ( ! $working_hours['enabled'] ) {
        return array();
    }
    
    $slot_duration      = intval($this->get_time_slot_duration());
    $buffer_time        = intval($this->get_buffer_time());
    $max_appointments   = intval($this->get_max_appointments_per_day());
    
    if ( ! $this->is_date_available( $date ) ) {
        return array();
    }
    
    // Get existing appointments
    $current_user = wp_get_current_user();
    $is_technician = in_array( 'technician', $current_user->roles );
    
    if ( $is_technician && empty( $technician_id ) ) {
        $technician_id = $current_user->ID;
    }
    
    if ( $technician_id ) {
        $existing_appointments = $wpdb->get_results($wpdb->prepare(
            "SELECT appointment_time, technician_id FROM $table_name 
            WHERE appointment_date = %s 
            AND status IN ('scheduled', 'confirmed', 'in_progress')
            AND (technician_id = %d OR technician_id IS NULL)",
            $date,
            $technician_id
        ));
    } else {
        $existing_appointments = $wpdb->get_results($wpdb->prepare(
            "SELECT appointment_time, technician_id FROM $table_name 
            WHERE appointment_date = %s 
            AND status IN ('scheduled', 'confirmed', 'in_progress')",
            $date
        ));
    }
    
    $appointment_count = count( $existing_appointments );
    if ( $appointment_count >= $max_appointments ) {
        return array();
    }
    
    // Generate time slots using the improved function
    $slots = wcrb_generate_time_slots_improved(
        $working_hours['start_time'], 
        $working_hours['end_time'], 
        $slot_duration, 
        $buffer_time
    );
    
    // Filter out booked slots and slots that are too soon to book.
    //
    // The booking form applies the "minimum booking notice" setting
    // (wcrb_booking_lead_time) so a customer cannot book a slot that starts
    // before now + lead time. This method must apply the same rule, otherwise
    // the two systems offer different times for the same day.
    $lead_time_hours       = intval( $this->get_booking_lead_time() );
    $now_timestamp         = current_time( 'timestamp' );
    $min_allowed_timestamp = $now_timestamp + ( $lead_time_hours * HOUR_IN_SECONDS );

    $available_slots = array();
    foreach ($slots as $slot) {
        $is_booked = false;
        foreach ( $existing_appointments as $appointment ) {
            $appointment_parts = explode( ' - ', $appointment->appointment_time );
            if (count($appointment_parts) >= 1) {
                $appointment_start_str  = trim($appointment_parts[0]);
                // Stored appointment_time is a wall-clock string ("07:30 - 08:00").
                // strtotime() reads it as UTC, so gmdate() is required here: wp_date()
                // added the site offset and the comparison then never matched, so
                // already-booked slots were offered again.
                $appointment_start_time = gmdate( 'H:i', strtotime( $appointment_start_str ) );

                if ($slot['start'] === $appointment_start_time) {
                    $is_booked = true;
                    break;
                }
            }
        }

        if ( $is_booked ) {
            continue;
        }

        // Skip slots that fall inside the lead time, matching the booking form.
        $slot_timestamp = strtotime( $date . ' ' . $slot['start'] );

        if ( false !== $slot_timestamp && $slot_timestamp < $min_allowed_timestamp ) {
            continue;
        }

        $available_slots[] = $slot;
    }
    
    return $available_slots;
}
    
    public function add_appointment($data) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'wc_cr_appointments';
        
        // Generate appointment number if not provided
        if (empty($data['appointment_number'])) {
            $data['appointment_number'] = $this->generate_appointment_number();
        }
        // Calculate datetime if date and time are provided
        if (!empty($data['appointment_date']) && !empty($data['appointment_time'])) {
            $time_start                   = explode(' - ', $data['appointment_time'])[0];
            $data['appointment_datetime'] = $data['appointment_date'] . ' ' . $time_start;
        }
        
        // Get duration from settings based on appointment type
        if (empty($data['duration_minutes'])) {
            $data['duration_minutes'] = $this->get_time_slot_duration();
        }
        
        // Set default values using WordPress timezone
        $defaults = array(
            'appointment_type' => 'store',
            'status'           => 'scheduled',
            'location_type'    => 'store',
            'reminder_sent'    => FALSE,
            'created_by'       => get_current_user_id(),
            'created_at' => $this->current_datetime('mysql'),
            'updated_at' => $this->current_datetime('mysql')
        );
        
        $data = wp_parse_args( $data, $defaults );
        
        // Insert, retrying if the reference collides.
        //
        // appointment_number is UNIQUE. Two bookings arriving at the same moment
        // can compute the same next number; on a duplicate-key error we take the
        // next one and try again. Any other error is reported as before.
        $appointment_id = 0;

        for ( $attempt = 0; $attempt < 5; $attempt++ ) {
            $result = $wpdb->insert( $table_name, $data );

            if ( false !== $result ) {
                $appointment_id = $wpdb->insert_id;
                break;
            }

            $is_duplicate = ( false !== stripos( (string) $wpdb->last_error, 'duplicate' ) );

            if ( ! $is_duplicate ) {
                break;
            }

            // Refresh the number and try once more.
            $data['appointment_number'] = $this->generate_appointment_number();
        }
        
        // Log to job history if job_id exists
        $_jobid = $data['job_id'] ?? 0;

        if ( $_jobid != 0 ) {
            $appointment_msg = sprintf(
                /* translators: 1: appointment number, 2: appointment date, 3: appointment time */ __( 'Appointment added %1$s for date %2$s for time %3$s', 'computer-repair-shop' ),
                $data['appointment_number'],
                $data['appointment_date'],
                $data['appointment_time']
            );
            
            // Add to job history
            if ( class_exists( 'WCRB_JOB_HISTORY_LOGS' ) ) {
                $WCRB_JOB_HISTORY_LOGS = WCRB_JOB_HISTORY_LOGS::getInstance();
                $history_data = array(
                    "job_id"        => $_jobid,
                    "name"          => $appointment_msg,
                    "type"          => 'private',
                    "field"         => '_wc_appointment_data',
                    "change_detail" => __('Appointment Added', 'computer-repair-shop')
                );
                $WCRB_JOB_HISTORY_LOGS->wc_record_job_history($history_data);
            }
        }

        /**
         * Fires after an appointment row has been created.
         *
         * Every appointment entry point (booking system, My Account screens,
         * job / estimate editor and wp-admin) writes through this method, so
         * one listener here covers all of them.
         *
         * @param int   $appointment_id New appointment id.
         * @param array $data           Appointment data used for the insert.
         */
        do_action( 'wcrb_appointment_created', $appointment_id, $data );

        return $appointment_id;
    }
    
    /**
     * Simple status update method
     *
     * @param int    $appointment_id Appointment id.
     * @param string $new_status     New status slug.
     * @param string $status_note    Optional note; replaces the previous one.
     */
    public function update_status($appointment_id, $new_status, $status_note = '') {
        global $wpdb;
        $table_name = $wpdb->prefix . 'wc_cr_appointments';
        
        // Get appointment before update
        $appointment = $this->get_appointment($appointment_id);

        $data = array(
            'status' => $new_status,
            'updated_at' => $this->current_datetime('mysql')
        );

        /*
         * The status note is a single value per appointment: every update
         * replaces it (never appends), so "Rescheduled" always shows the latest
         * reason instead of a growing history. A blank note clears it.
         */
        if ( '' !== $status_note || $this->has_status_note_column() ) {
            $data['status_note'] = sanitize_textarea_field( $status_note );
        }

        $result = $wpdb->update(
            $table_name,
            $data,
            array('appointment_id' => $appointment_id)
        );
        
        // Log to job history if job_id exists
        if ($result && $appointment && $appointment->job_id && class_exists('WCRB_JOB_HISTORY_LOGS')) {
            $WCRB_JOB_HISTORY_LOGS = WCRB_JOB_HISTORY_LOGS::getInstance();

            $statuses     = $this->get_appointment_statuses();
            $status_label = isset( $statuses[ $new_status ] ) ? $statuses[ $new_status ] : $new_status;

            $detail = sprintf( /* translators: %s: appointment status label */ __( 'Status changed to: %s', 'computer-repair-shop' ), $status_label );

            if ( '' !== $status_note ) {
                $detail .= "\n" . sprintf( /* translators: %s: status change note */ __( 'Note: %s', 'computer-repair-shop' ), $status_note );
            }

            $history_data = array(
                "job_id"        => $appointment->job_id,
                "name"          => sprintf( /* translators: %s: appointment number */ __( 'Appointment status updated: %s', 'computer-repair-shop' ), $appointment->appointment_number ),
                "type"          => 'private',
                "field"         => '_wc_appointment_data',
                "change_detail" => $detail
            );
            $WCRB_JOB_HISTORY_LOGS->wc_record_job_history($history_data);
        }

        // Keep the external calendar in step with the new status.
        if ( $result ) {
            do_action( 'wcrb_appointment_status_changed', $appointment_id, $new_status );
        }

        return $result;
    }

    /**
     * Does the appointments table have the status_note column?
     *
     * Kept as a guard so the plugin still works on a site that has not run the
     * upgrade routine yet (the column is added by it).
     */
    public function has_status_note_column() {
        global $wpdb;

        static $has = null;

        if ( null === $has ) {
            $table = $wpdb->prefix . 'wc_cr_appointments';
            $has   = (bool) $wpdb->get_results( $wpdb->prepare( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
                "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE `TABLE_NAME` = %s AND `COLUMN_NAME` = 'status_note'",
                $table
            ) );
        }

        return $has;
    }
    
    public function get_appointment($appointment_id) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'wc_cr_appointments';
        $users_table = wcrb_get_users_table(); // Get correct users table
        
        $appointment = $wpdb->get_row($wpdb->prepare(
            "SELECT a.*, 
                    u.ID as customer_user_id,
                    u.display_name as customer_name,
                    u.user_email as customer_email,
                    t.display_name as technician_name,
                    c.display_name as created_by_name,
                    p.post_title as job_title,
                    p.ID as job_post_id
            FROM $table_name a
            LEFT JOIN $users_table u ON a.customer_id = u.ID
            LEFT JOIN $users_table t ON a.technician_id = t.ID
            LEFT JOIN $users_table c ON a.created_by = c.ID
            LEFT JOIN {$wpdb->prefix}posts p ON a.job_id = p.ID
            WHERE a.appointment_id = %d",
            $appointment_id
        ));
        
        if ($appointment && $appointment->customer_user_id) {
            // Add customer meta data
            $customer_id = $appointment->customer_user_id;
            
            // Get first_name and last_name from user meta
            $appointment->first_name = get_user_meta($customer_id, "first_name", true);
            $appointment->last_name = get_user_meta($customer_id, "last_name", true);
            
            // Get other customer meta
            $appointment->customer_phone = get_user_meta($customer_id, "billing_phone", true);
            $appointment->customer_company = get_user_meta($customer_id, "billing_company", true);
            $appointment->customer_tax = get_user_meta($customer_id, "billing_tax", true);
            $appointment->customer_address_1 = get_user_meta($customer_id, 'billing_address_1', true);
            $appointment->customer_city = get_user_meta($customer_id, 'billing_city', true);
            $appointment->customer_postcode = get_user_meta($customer_id, 'billing_postcode', true);
            $appointment->customer_state = get_user_meta($customer_id, 'billing_state', true);
            $appointment->customer_country = get_user_meta($customer_id, 'billing_country', true);
            
            // Build full name
            $first_name = !empty($appointment->first_name) ? $appointment->first_name : '';
            $last_name = !empty($appointment->last_name) ? $appointment->last_name : '';
            $appointment->customer_full_name = trim($first_name . ' ' . $last_name);
            if (empty($appointment->customer_full_name)) {
                $appointment->customer_full_name = $appointment->customer_name;
            }
        }
        
        return $appointment;
    }
    
    public function get_appointments($args = array()) {
        global $wpdb;
        
        $defaults = array(
            'limit' => 20,
            'offset' => 0,
            'orderby' => 'appointment_datetime',
            'order' => 'ASC',
            'search' => '',
            'appointment_type' => '',
            'status' => '',
            'technician_id' => '',
            'customer_id' => '',
            'start_date' => '',
            'end_date' => '',
            'job_id' => '',
            'include_trashed' => false
        );
        
        $args = wp_parse_args($args, $defaults);
        
        $table_name = $wpdb->prefix . 'wc_cr_appointments';
        $users_table = wcrb_get_users_table(); // Get correct users table
        
        $where = array('1=1');
        $params = array();
        
        // Check if current user is a technician
        $current_user = wp_get_current_user();
        $is_technician = in_array('technician', $current_user->roles);
        
        // If user is a technician and no specific technician filter is set, 
        // automatically filter to only show their appointments
        if ($is_technician && empty($args['technician_id'])) {
            $where[] = 'a.technician_id = %d';
            $params[] = $current_user->ID;
        } elseif (!empty($args['technician_id'])) {
            // If technician filter is explicitly set, use it
            $where[] = 'a.technician_id = %d';
            $params[] = $args['technician_id'];
        }
        
        // Type filter - only show enabled appointment types
        if (!empty($args['appointment_type'])) {
            $where[] = 'a.appointment_type = %s';
            $params[] = $args['appointment_type'];
        } else {
            // Filter by enabled appointment types only
            $enabled_types = array_keys($this->get_appointment_types());
            if (!empty($enabled_types)) {
                $placeholders = array_fill(0, count($enabled_types), '%s');
                $where[] = 'a.appointment_type IN (' . implode(',', $placeholders) . ')';
                $params = array_merge($params, $enabled_types);
            }
        }
        
        // Other filters...
        if (!empty($args['status'])) {
            $where[] = 'a.status = %s';
            $params[] = $args['status'];
        } elseif (!$args['include_trashed']) {
            // Only exclude trashed if not explicitly including them
            $where[] = 'a.status != "trashed"';
        }
        
        if (!empty($args['customer_id'])) {
            $where[] = 'a.customer_id = %d';
            $params[] = $args['customer_id'];
        }
        
        if (!empty($args['job_id'])) {
            $where[] = 'a.job_id = %d';
            $params[] = $args['job_id'];
        }
        
        if (!empty($args['start_date'])) {
            $where[] = 'a.appointment_date >= %s';
            $params[] = $args['start_date'];
        }
        
        if (!empty($args['end_date'])) {
            $where[] = 'a.appointment_date <= %s';
            $params[] = $args['end_date'];
        }
        
        if (!empty($args['search'])) {
            $where[] = '(a.appointment_number LIKE %s OR u.display_name LIKE %s OR u.user_email LIKE %s)';
            $search_term = '%' . $wpdb->esc_like($args['search']) . '%';
            $params[] = $search_term;
            $params[] = $search_term;
            $params[] = $search_term;
        }
        
        $where_clause = implode(' AND ', $where);

        // ORDER BY cannot be a placeholder, so the column and direction are checked
        // against fixed lists. Anything else falls back to the default ordering.
        $orderby_allowed = array(
            'appointment_id'       => 'appointment_id',
            'appointment_number'   => 'appointment_number',
            'appointment_date'     => 'appointment_date',
            'appointment_time'     => 'appointment_time',
            'appointment_datetime' => 'appointment_datetime',
            'appointment_type'     => 'appointment_type',
            'status'               => 'status',
            'customer_id'          => 'customer_id',
            'technician_id'        => 'technician_id',
            'job_id'               => 'job_id',
            'created_at'           => 'created_at',
        );
        $orderby_sql = isset( $orderby_allowed[ $args['orderby'] ] )
            ? $orderby_allowed[ $args['orderby'] ]
            : $orderby_allowed['appointment_datetime'];
        $order_sql = ( 'DESC' === strtoupper( (string) $args['order'] ) ) ? 'DESC' : 'ASC';

        // Get total count
        $count_query = "SELECT COUNT(*) FROM $table_name a
                    LEFT JOIN $users_table u ON a.customer_id = u.ID
                    WHERE $where_clause";
        
        if (!empty($params)) {
            /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
            /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
            $count_query = $wpdb->prepare($count_query, $params);
        }
        /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
        
        /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
        $total = $wpdb->get_var($count_query);
        
        // Get data
        $query = "SELECT a.*, 
                        u.display_name as customer_name,
                        u.user_email as customer_email,
                        t.display_name as technician_name,
                        p.post_title as job_title,
                        c.display_name as created_by_name
                FROM $table_name a
                LEFT JOIN $users_table u ON a.customer_id = u.ID
                LEFT JOIN $users_table t ON a.technician_id = t.ID
                LEFT JOIN {$wpdb->prefix}posts p ON a.job_id = p.ID
                LEFT JOIN $users_table c ON a.created_by = c.ID
                WHERE $where_clause
                ORDER BY a.$orderby_sql $order_sql";
        
        // Add LIMIT and OFFSET if limit > 0
        if ($args['limit'] > 0) {
            $query .= " LIMIT %d OFFSET %d";
            $params[] = $args['limit'];
            $params[] = $args['offset'];
        }
        
        /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
        // Prepare and execute the query
        if (!empty($params)) {
            /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
            $query = $wpdb->prepare($query, $params);
        }
        
        /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
        $appointments = $wpdb->get_results($query);
        
        return array(
            'appointments' => $appointments,
            'total' => $total
        );
    }
    
    public function get_calendar_appointments($start_date, $end_date, $technician_id = null) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'wc_cr_appointments';
        $users_table = wcrb_get_users_table(); // Get correct users table
        
        $where = array('1=1');
        $params = array();
        
        // Date range
        $where[] = 'a.appointment_date >= %s';
        $params[] = $start_date;
        $where[] = 'a.appointment_date <= %s';
        $params[] = $end_date;
        
        // Check if current user is a technician
        $current_user = wp_get_current_user();
        $is_technician = in_array('technician', $current_user->roles);
        
        // If user is a technician and no specific technician filter is set, 
        // automatically filter to only show their appointments
        if ($is_technician && empty($technician_id)) {
            $where[] = 'a.technician_id = %d';
            $params[] = $current_user->ID;
        } elseif ($technician_id) {
            // If technician filter is explicitly set, use it
            $where[] = '(a.technician_id = %d OR a.technician_id IS NULL)';
            $params[] = $technician_id;
        }
        
        // Only show scheduled/confirmed appointments
        $where[] = 'a.status IN ("scheduled", "confirmed", "in_progress")';
        
        // Only show enabled appointment types
        $enabled_types = array_keys($this->get_appointment_types());
        if (!empty($enabled_types)) {
            $placeholders = array_fill(0, count($enabled_types), '%s');
            $where[] = 'a.appointment_type IN (' . implode(',', $placeholders) . ')';
            $params = array_merge($params, $enabled_types);
        }
        
        $where_clause = implode(' AND ', $where);
        
        $query = "SELECT a.*, 
                        u.display_name as customer_name,
                        u.user_email as customer_email,
                        t.display_name as technician_name,
                        p.post_title as job_title
                FROM $table_name a
                LEFT JOIN $users_table u ON a.customer_id = u.ID
                LEFT JOIN $users_table t ON a.technician_id = t.ID
                LEFT JOIN {$wpdb->prefix}posts p ON a.job_id = p.ID
                WHERE $where_clause
                ORDER BY a.appointment_date, a.appointment_time";
        
        /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
        if (!empty($params)) {
            /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
            $query = $wpdb->prepare($query, $params);
        }
        
        /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
        return $wpdb->get_results($query);
    }
    
    public function delete_appointment( $appointment_id ) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'wc_cr_appointments';
        
        // Get appointment data before deletion
        $appointment = $this->get_appointment($appointment_id);
        
        $result = $wpdb->update(
            $table_name,
            array(
                'status' => 'trashed',
                'updated_at' => $this->current_datetime('mysql')
            ),
            array('appointment_id' => $appointment_id)
        );
        
        // Log to job history if job_id exists
        if ($result && $appointment && $appointment->job_id && class_exists('WCRB_JOB_HISTORY_LOGS')) {
            $appointment_msg = sprintf(
                /* translators: 1: appointment number, 2: appointment date, 3: appointment time */ __( 'Appointment deleted %1$s for date %2$s for time %3$s', 'computer-repair-shop' ),
                $appointment->appointment_number,
                $appointment->appointment_date,
                $appointment->appointment_time
            );
            
            $WCRB_JOB_HISTORY_LOGS = WCRB_JOB_HISTORY_LOGS::getInstance();
            $history_data = array(
                "job_id"        => $appointment->job_id,
                "name"          => $appointment_msg,
                "type"          => 'private',
                "field"         => '_wc_appointment_data',
                "change_detail" => __('Appointment Deleted (Moved to Trash)', 'computer-repair-shop')
            );
            $WCRB_JOB_HISTORY_LOGS->wc_record_job_history($history_data);
        }
        
        return $result;
    }
    
    public function get_appointment_statuses() {
        return array(
            'scheduled'   => __('Scheduled', 'computer-repair-shop'),
            'confirmed'   => __('Confirmed', 'computer-repair-shop'),
            'in_progress' => __('In Progress', 'computer-repair-shop'),
            'completed'   => __('Completed', 'computer-repair-shop'),
            'cancelled'   => __('Cancelled', 'computer-repair-shop'),
            'no_show'     => __('No Show', 'computer-repair-shop'),
            'rescheduled' => __('Rescheduled', 'computer-repair-shop')
        );
    }
    
    public function get_appointment_type_colors() {
        return array(
            'store'   => '#3498db',  // Blue
            'pickup'  => '#2ecc71',  // Green
            'onsite'  => '#e74c3c',  // Red
            'ship'    => '#f39c12'   // Orange
        );
    }
    
    public function get_statistics($period = 'month', $technician_id = null) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'wc_cr_appointments';
        
        $where = array('1=1');
        $params = array();
        
        // Check if current user is a technician
        $current_user = wp_get_current_user();
        $is_technician = in_array('technician', $current_user->roles);
        
        // If user is a technician and no specific technician filter is set, 
        // automatically filter to only show their statistics
        if ($is_technician && empty($technician_id)) {
            $where[] = 'technician_id = %d';
            $params[] = $current_user->ID;
        } elseif ($technician_id) {
            // If technician filter is explicitly set, use it
            $where[] = 'technician_id = %d';
            $params[] = $technician_id;
        }
        
        // Only include enabled appointment types
        $enabled_types = array_keys($this->get_appointment_types());
        if (!empty($enabled_types)) {
            $placeholders = array_fill(0, count($enabled_types), '%s');
            $where[] = 'appointment_type IN (' . implode(',', $placeholders) . ')';
            $params = array_merge($params, $enabled_types);
        }
        
        $where_clause = implode(' AND ', $where);
        $where_sql = $where_clause ? "WHERE $where_clause" : '';
        
        // Get totals
        $totals_query = "SELECT 
                COUNT(*) as total_count,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_count,
                SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_count,
                SUM(CASE WHEN status = 'no_show' THEN 1 ELSE 0 END) as no_show_count
            FROM $table_name
            $where_sql";
        
        if ($params) {
            /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
            $totals_query = $wpdb->prepare($totals_query, $params);
        }
        
        /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
        $totals = $wpdb->get_row($totals_query);
        
        // Get type breakdown
        /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
        $type_query = "SELECT 
                appointment_type,
                COUNT(*) as count
            FROM $table_name
            $where_sql
            GROUP BY appointment_type";
        
        if ($params) {
            /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
            $type_query = $wpdb->prepare($type_query, $params);
        }
        
        /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
        $types = $wpdb->get_results($type_query);
        /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
        
        // Get status breakdown
        $status_query = "SELECT 
                status,
                COUNT(*) as count
            FROM $table_name
            $where_sql
            GROUP BY status";
        
        if ($params) {
            /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
            $status_query = $wpdb->prepare($status_query, $params);
        }
        
        /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
        $statuses = $wpdb->get_results($status_query);
        
        return array(
            'totals' => $totals,
            'types' => $types,
            'statuses' => $statuses
        );
    }
    
    /**
     * Check for appointment conflicts
     */
    public function check_conflict($date, $time, $technician_id, $exclude_appointment_id = null) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'wc_cr_appointments';
        
        $time_start = explode(' - ', $time)[0];
        
        $query = "SELECT COUNT(*) as conflict_count 
                  FROM $table_name 
                  WHERE appointment_date = %s 
                  AND appointment_time LIKE %s
                  AND technician_id = %d
                  AND status IN ('scheduled', 'confirmed', 'in_progress')";
        
        $params = array($date, $time_start . '%', $technician_id);
        
        if ($exclude_appointment_id) {
            $query .= " AND appointment_id != %d";
            $params[] = $exclude_appointment_id;
        }
        
        /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
        $result = $wpdb->get_row($wpdb->prepare($query, $params));
        
        return $result->conflict_count > 0;
    }
    
    /**
     * Check if appointment type is enabled
     */
    public function is_appointment_type_enabled($type) {
        $enabled_types = array_keys($this->get_appointment_types());
        return in_array($type, $enabled_types);
    }
}
endif;

// Initialize the class
function WC_CR_APPOINTMENTS_MANAGEMENT() {
    return WC_CR_Appointments_Manager::getInstance();
}

/**
 * Ajax Methods
 * Add Appointment
 * Update Appointment
 * Get Appointment
 */

/*
 * Appointment access rules.
 *
 * The appointment screens are staff only. The public booking form does not use
 * any of the handlers below: wcrb_submit_booking_system() calls the manager
 * directly with its own nonce, so gating these handlers never blocks a guest
 * booking. Logged-in customers have their own handler,
 * wcrb_customer_request_appointment_ajax(), which forces their own id.
 *
 *  - administrator / store_manager: view, add, change status, delete anything.
 *  - technician: view, add, and change the status of appointments assigned to
 *    them only.
 */

/**
 * Is the current user allowed to manage appointments (administrator / store manager)?
 */
function wcrb_user_is_appointment_manager() {
    if ( ! is_user_logged_in() ) {
        return false;
    }

    return wcrb_user_is_manager();
}

/**
 * Is the current user a technician?
 */
function wcrb_user_is_appointment_technician() {
    if ( ! is_user_logged_in() ) {
        return false;
    }

    return in_array( 'technician', (array) wp_get_current_user()->roles, true );
}

/**
 * May the current user open the appointment screens at all?
 *
 * A logged-in customer may call the read handler for their own appointment.
 */
function wcrb_user_can_access_appointments() {
    return wcrb_user_is_appointment_manager() || wcrb_user_is_appointment_technician();
}

/**
 * May the current user change the status of this appointment?
 *
 * Managers may change any appointment; a technician only the ones assigned to
 * them. Customers cannot change status through this handler.
 *
 * @param object $appointment Appointment row.
 */
function wcrb_user_can_change_appointment_status( $appointment ) {
    if ( ! $appointment ) {
        return false;
    }

    if ( wcrb_user_is_appointment_manager() ) {
        return true;
    }

    if ( wcrb_user_is_appointment_technician() ) {
        return (int) $appointment->technician_id === get_current_user_id();
    }

    return false;
}

/**
 * May the current user see this appointment?
 *
 * Managers and technicians may see any appointment; a customer only their own.
 *
 * @param object $appointment Appointment row.
 */
function wcrb_user_can_view_appointment( $appointment ) {
    if ( ! $appointment ) {
        return false;
    }

    if ( wcrb_user_can_access_appointments() ) {
        return true;
    }

    $current = get_current_user_id();

    return ( $current && (int) $appointment->customer_id === $current );
}

/**
 * AJAX handler for getting available time slots.
 *
 * Staff only: the public booking form uses wcrb_get_time_slots() with its own
 * nonce, so anonymous visitors never need this handler.
 */
add_action('wp_ajax_wcrb_get_available_time_slots', 'wcrb_get_available_time_slots_ajax');

function wcrb_get_available_time_slots_ajax() {
    // Verify nonce
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'wcrb_appointment_nonce')) {
        wp_send_json_error(array('message' => 'Security check failed'));
    }

    if ( ! wcrb_user_can_access_appointments() ) {
        wp_send_json_error(array('message' => __('You do not have permission to view time slots.', 'computer-repair-shop')));
    }
    
    $appointment_manager = WC_CR_APPOINTMENTS_MANAGEMENT();
    
    $date          = isset($_POST['date']) ? sanitize_text_field($_POST['date']) : '';
    $technician_id = isset($_POST['technician_id']) ? intval($_POST['technician_id']) : null;
    
    if  (empty( $date ) ) {
        wp_send_json_error( array( 'message' => 'Date is required' ) );
    }
    
    // Validate date format
    $date_parts = explode( '-', $date );
    if ( count( $date_parts ) !== 3 || !checkdate($date_parts[1], $date_parts[2], $date_parts[0] ) ) {
        wp_send_json_error(array('message' => 'Invalid date format'));
    }
    
    // Check if date is available for booking
    if ( ! $appointment_manager->is_date_available( $date ) ) {
        wp_send_json_success(array(
            'time_slots' => array(),
            'message' => 'No time slots available for this date'
        ));
    }
    
    // Get available time slots
    $time_slots = $appointment_manager->get_available_time_slots($date, $technician_id);
    
    if (empty($time_slots)) {
        wp_send_json_success(array(
            'time_slots' => array(),
            'message' => 'All time slots are booked for this date'
        ));
    }
    
    wp_send_json_success(array(
        'time_slots' => $time_slots,
        'message' => sprintf( /* translators: %d: number of available time slots */ __( '%d time slots available', 'computer-repair-shop'), count($time_slots))
    ));
}

/**
 * AJAX handler for adding appointment
 *
 * Staff only. A technician may add appointments, but administrators and store
 * managers are required to book on behalf of someone else.
 */
add_action('wp_ajax_wcrb_add_appointment', 'wcrb_add_appointment_ajax');

function wcrb_add_appointment_ajax() {
    // Verify nonce
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'wcrb_appointment_nonce')) {
        wp_send_json_error(array('message' => 'Security check failed'));
    }

    if ( ! wcrb_user_can_access_appointments() ) {
        wp_send_json_error(array('message' => __('You do not have permission to add appointments.', 'computer-repair-shop')));
    }

    $appointment_manager = WC_CR_APPOINTMENTS_MANAGEMENT();

    $is_manager = wcrb_user_is_appointment_manager();
    $current_uid = get_current_user_id();

    /*
     * Only managers pick the customer. A technician books for themselves (the
     * My Account form still shows the customer field, so it is ignored rather
     * than rejected). Never take an arbitrary customer id from the request.
     */
    $customer_id = $is_manager && ! empty( $_POST['customer_id'] ) ? absint( $_POST['customer_id'] ) : $current_uid;

    if ( empty( $customer_id ) ) {
        wp_send_json_error(array('message' => __('A customer is required.', 'computer-repair-shop')));
    }

    // Validate required fields
    if ( empty( $_POST['appointment_date'] ) || empty( $_POST['appointment_time'] ) || empty( $_POST['appointment_type'] ) ) {
        wp_send_json_error(array('message' => __('Date, time and type are required.', 'computer-repair-shop')));
    }

    // Check if appointment type is enabled
    $appointment_type = sanitize_text_field($_POST['appointment_type']);
    if (!$appointment_manager->is_appointment_type_enabled($appointment_type)) {
        wp_send_json_error(array('message' => __('This appointment type is not available', 'computer-repair-shop')));
    }

    $_technician_id = !empty($_POST['technician_id']) ? intval($_POST['technician_id']) : null;
    $_technician_id = ( empty( $_technician_id ) && isset( $_POST['technician_idadd'] ) ) ? sanitize_text_field( $_POST['technician_idadd'] ) : $_technician_id;

    /*
     * A technician cannot assign the appointment to someone else: doing so would
     * hand away the only appointment they are allowed to change the status of.
     */
    if ( ! $is_manager ) {
        if ( empty( $_technician_id ) || ! is_numeric( $_technician_id ) || (int) $_technician_id !== $current_uid ) {
            $_technician_id = $current_uid;
        }
    } elseif ( ! empty( $_technician_id ) && ! is_numeric( $_technician_id ) ) {
        $_technician_id = null;
    }

    // Statuses are set through the status action, which has its own permission
    // check. A new appointment always starts as scheduled.
    $status = ! empty( $_POST['status'] ) && $is_manager ? sanitize_text_field( $_POST['status'] ) : 'scheduled';

    $valid_statuses = $appointment_manager->get_appointment_statuses();
    if ( ! isset( $valid_statuses[ $status ] ) ) {
        $status = 'scheduled';
    }

    $job_id  = ! empty( $_POST['job_id'] ) ? absint( $_POST['job_id'] ) : null;
    $job_id  = $job_id ? $job_id : null;

    // Prepare data
    $data = array(
        'customer_id' => $customer_id,
        'job_id' => $job_id,
        'technician_id' => $_technician_id,
        'appointment_type' => $appointment_type,
        'appointment_date' => sanitize_text_field($_POST['appointment_date']),
        'appointment_time' => sanitize_text_field($_POST['appointment_time']),
        'duration_minutes' => !empty($_POST['duration_minutes']) ? intval($_POST['duration_minutes']) : $appointment_manager->get_time_slot_duration(),
        'status' => $status,
        'location_details' => !empty($_POST['location_details']) ? sanitize_textarea_field($_POST['location_details']) : '',
        'notes' => !empty($_POST['notes']) ? sanitize_textarea_field($_POST['notes']) : '',
        'created_by' => $current_uid
    );
    
    // Check for conflicts if technician is assigned
    if (!empty($data['technician_id'])) {
        $conflict = $appointment_manager->check_conflict(
            $data['appointment_date'], 
            $data['appointment_time'], 
            $data['technician_id']
        );
        
        if ($conflict) {
            wp_send_json_error(array('message' => __('Time slot is already booked for this technician', 'computer-repair-shop')));
        }
    }
    
    // Add appointment
    $appointment_id = $appointment_manager->add_appointment($data);
    
    if ($appointment_id) {
        wp_send_json_success(array(
            'message' => __('Appointment added successfully!', 'computer-repair-shop'),
            'appointment_id' => $appointment_id
        ));
    } else {
        wp_send_json_error(array('message' => __('Failed to add appointment', 'computer-repair-shop')));
    }
}

/**
 * AJAX handler for a logged-in customer requesting an appointment.
 *
 * The customer id is always forced to the current user so a customer can only
 * ever create appointments for themselves.
 */
add_action('wp_ajax_wcrb_customer_request_appointment', 'wcrb_customer_request_appointment_ajax');

function wcrb_customer_request_appointment_ajax() {
    if ( ! is_user_logged_in() ) {
        wp_send_json_error(array('message' => __('Please log in to request an appointment.', 'computer-repair-shop')));
    }

    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'wcrb_customer_appointment_nonce')) {
        wp_send_json_error(array('message' => __('Security check failed.', 'computer-repair-shop')));
    }

    $customer_id         = get_current_user_id();
    $appointment_manager = WC_CR_APPOINTMENTS_MANAGEMENT();

    $date     = isset($_POST['appointment_date']) ? sanitize_text_field(wp_unslash($_POST['appointment_date'])) : '';
    $time     = isset($_POST['appointment_time']) ? sanitize_text_field(wp_unslash($_POST['appointment_time'])) : '';
    $type     = isset($_POST['appointment_type']) ? sanitize_text_field(wp_unslash($_POST['appointment_type'])) : '';
    $notes    = isset($_POST['notes']) ? sanitize_textarea_field(wp_unslash($_POST['notes'])) : '';
    $location = isset($_POST['location_details']) ? sanitize_textarea_field(wp_unslash($_POST['location_details'])) : '';

    if (empty($date) || empty($time) || empty($type)) {
        wp_send_json_error(array('message' => __('Please choose a date, time and appointment type.', 'computer-repair-shop')));
    }

    $date_parts = explode('-', $date);
    if (count($date_parts) !== 3 || !checkdate((int) $date_parts[1], (int) $date_parts[2], (int) $date_parts[0])) {
        wp_send_json_error(array('message' => __('Invalid date.', 'computer-repair-shop')));
    }

    if (!$appointment_manager->is_appointment_type_enabled($type)) {
        wp_send_json_error(array('message' => __('This appointment type is not available.', 'computer-repair-shop')));
    }

    // Make sure the chosen slot is still open.
    $available    = $appointment_manager->get_available_time_slots($date);
    $is_available = false;
    foreach ((array) $available as $slot) {
        if (isset($slot['display']) && $slot['display'] === $time) {
            $is_available = true;
            break;
        }
    }
    if (!$is_available) {
        wp_send_json_error(array('message' => __('That time slot is no longer available. Please pick another.', 'computer-repair-shop')));
    }

    $data = array(
        'customer_id'      => $customer_id,
        'appointment_type' => $type,
        'appointment_date' => $date,
        'appointment_time' => $time,
        'location_details' => $location,
        'notes'            => $notes,
        'status'           => 'scheduled',
        'created_by'       => $customer_id,
    );

    $appointment_id = $appointment_manager->add_appointment($data);

    if ($appointment_id) {
        wp_send_json_success(array(
            'message'        => __('Appointment requested! Our team will confirm shortly.', 'computer-repair-shop'),
            'appointment_id' => $appointment_id,
        ));
    }

    wp_send_json_error(array('message' => __('Could not submit your request. Please try again.', 'computer-repair-shop')));
}

/**
 * AJAX handler for getting appointment details with enhanced HTML view
 *
 * Staff only (managers and technicians), plus a customer viewing their own
 * appointment. Never public: the response contains the customer's name, email,
 * phone, billing address and the staff notes.
 */
add_action('wp_ajax_wcrb_get_appointment_details', 'wcrb_get_appointment_details_ajax');

/**
 * Exports appointments as a bulk .ics calendar file.
 *
 * A Pro feature: the export control in the UI is already license-gated, and
 * this repeats the check server-side so the request cannot be replayed.
 */
add_action( 'wp_ajax_wcrb_export_appointments_ics', 'wcrb_export_appointments_ics_ajax' );

function wcrb_export_appointments_ics_ajax() {
    if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'wcrb_appointment_nonce' ) ) {
        wp_send_json_error( array( 'message' => __( 'Security check failed', 'computer-repair-shop' ) ) );
    }

    if ( ! function_exists( 'wc_rs_license_state' ) || ! wc_rs_license_state() ) {
        wp_send_json_error( array( 'message' => __( 'Exporting appointments is a Pro feature. Please activate the plugin.', 'computer-repair-shop' ) ) );
    }

    $role = wcrb_current_user_role();
    if ( ! in_array( $role, array( 'administrator', 'store_manager', 'technician' ), true ) ) {
        wp_send_json_error( array( 'message' => __( 'You do not have permission to export appointments.', 'computer-repair-shop' ) ) );
    }

    $manager = WC_CR_APPOINTMENTS_MANAGEMENT();
    $args    = wcrb_appointments_export_args();

    $result       = $manager->get_appointments( $args );
    $appointments = isset( $result['appointments'] ) ? $result['appointments'] : array();

    $calendar = WCRB_APPOINTMENT_CALENDAR::getInstance();

    $lines   = array();
    $lines[] = 'BEGIN:VCALENDAR';
    $lines[] = 'VERSION:2.0';
    $lines[] = 'PRODID:-//RepairBuddy//Appointments Export//EN';
    $lines[] = 'CALSCALE:GREGORIAN';
    $lines[] = 'METHOD:PUBLISH';
    $lines[] = 'X-WR-CALNAME:' . $calendar->escape_ics( get_bloginfo( 'name' ) . ' - ' . __( 'Appointments', 'computer-repair-shop' ) );

    $exported = 0;

    foreach ( (array) $appointments as $appointment ) {
        $event = $calendar->get_appointment_event( $appointment->appointment_id );

        if ( false === $event ) {
            continue;
        }

        $lines[] = $calendar->build_vevent( $event );
        $exported++;
    }

    $lines[] = 'END:VCALENDAR';

    $ics = $calendar->fold_lines( implode( "\r\n", $lines ) . "\r\n" );

    wp_send_json_success(
        array(
            'filename' => 'appointments-' . gmdate( 'Y-m-d' ) . '.ics',
            'content'  => $ics,
            'count'    => $exported,
        )
    );
}

/**
 * Builds the filter arguments shared by the appointment exports.
 *
 * @return array
 */
function wcrb_appointments_export_args() {
    $manager = WC_CR_APPOINTMENTS_MANAGEMENT();

    $start_date = isset( $_POST['start_date'] ) ? sanitize_text_field( wp_unslash( $_POST['start_date'] ) ) : '';
    $end_date   = isset( $_POST['end_date'] ) ? sanitize_text_field( wp_unslash( $_POST['end_date'] ) ) : '';

    return array(
        'limit'            => 0,
        'offset'           => 0,
        'orderby'          => 'appointment_datetime',
        'order'            => 'DESC',
        'search'           => isset( $_POST['search'] ) ? sanitize_text_field( wp_unslash( $_POST['search'] ) ) : '',
        'appointment_type' => isset( $_POST['appointment_type'] ) ? sanitize_text_field( wp_unslash( $_POST['appointment_type'] ) ) : '',
        'status'           => isset( $_POST['status'] ) ? sanitize_text_field( wp_unslash( $_POST['status'] ) ) : '',
        'technician_id'    => isset( $_POST['technician_id'] ) ? sanitize_text_field( wp_unslash( $_POST['technician_id'] ) ) : '',
        'customer_id'      => isset( $_POST['customer_id'] ) ? sanitize_text_field( wp_unslash( $_POST['customer_id'] ) ) : '',
        'job_id'           => isset( $_POST['job_id'] ) ? sanitize_text_field( wp_unslash( $_POST['job_id'] ) ) : '',
        'start_date'       => $start_date,
        'end_date'         => $end_date,
        'include_trashed'  => false,
    );
}

/**
 * Exports appointments as CSV. Pro feature.
 */
add_action( 'wp_ajax_wcrb_export_appointments_csv', 'wcrb_export_appointments_csv_ajax' );

function wcrb_export_appointments_csv_ajax() {
    if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'wcrb_appointment_nonce' ) ) {
        wp_send_json_error( array( 'message' => __( 'Security check failed', 'computer-repair-shop' ) ) );
    }

    if ( ! function_exists( 'wc_rs_license_state' ) || ! wc_rs_license_state() ) {
        wp_send_json_error( array( 'message' => __( 'Exporting appointments is a Pro feature. Please activate the plugin.', 'computer-repair-shop' ) ) );
    }

    $role = wcrb_current_user_role();
    if ( ! in_array( $role, array( 'administrator', 'store_manager', 'technician' ), true ) ) {
        wp_send_json_error( array( 'message' => __( 'You do not have permission to export appointments.', 'computer-repair-shop' ) ) );
    }

    $manager      = WC_CR_APPOINTMENTS_MANAGEMENT();
    $result       = $manager->get_appointments( wcrb_appointments_export_args() );
    $appointments = isset( $result['appointments'] ) ? $result['appointments'] : array();

    $date_format = get_option( 'date_format' );
    $time_format = get_option( 'time_format' );

    $header = array(
        __( 'Appointment #', 'computer-repair-shop' ),
        __( 'Date', 'computer-repair-shop' ),
        __( 'Time', 'computer-repair-shop' ),
        __( 'Type', 'computer-repair-shop' ),
        __( 'Status', 'computer-repair-shop' ),
        __( 'Duration (min)', 'computer-repair-shop' ),
        __( 'Customer', 'computer-repair-shop' ),
        __( 'Customer Email', 'computer-repair-shop' ),
        __( 'Technician', 'computer-repair-shop' ),
        __( 'Job ID', 'computer-repair-shop' ),
        __( 'Location', 'computer-repair-shop' ),
        __( 'Notes', 'computer-repair-shop' ),
        __( 'Created At', 'computer-repair-shop' ),
    );

    ob_start();
    $output = fopen( 'php://output', 'w' );

    // UTF-8 BOM so Excel opens accented characters correctly.
    fwrite( $output, chr( 0xEF ) . chr( 0xBB ) . chr( 0xBF ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite

    fputcsv( $output, $header );

    $appointment_types = $manager->get_appointment_types();

    foreach ( (array) $appointments as $appointment ) {
        $type_label = isset( $appointment->appointment_type ) ? $appointment->appointment_type : '';

        if ( is_array( $appointment_types ) ) {
            foreach ( $appointment_types as $key => $value ) {
                $slug  = is_array( $value ) ? ( isset( $value['value'] ) ? $value['value'] : $key ) : $key;
                $label = is_array( $value ) ? ( isset( $value['label'] ) ? $value['label'] : '' ) : $value;

                if ( $slug === $appointment->appointment_type && is_string( $label ) ) {
                    $type_label = $label;
                    break;
                }
            }
        }

        $date_value = '';
        if ( ! empty( $appointment->appointment_datetime ) ) {
            $timestamp  = strtotime( $appointment->appointment_datetime );
            $date_value = $timestamp ? date_i18n( $date_format, $timestamp ) : $appointment->appointment_date;
        } elseif ( ! empty( $appointment->appointment_date ) ) {
            $date_value = date_i18n( $date_format, strtotime( $appointment->appointment_date ) );
        }

        fputcsv(
            $output,
            array(
                $appointment->appointment_number,
                $date_value,
                $appointment->appointment_time,
                $type_label,
                $appointment->status,
                $appointment->duration_minutes,
                isset( $appointment->customer_full_name ) ? $appointment->customer_full_name : $appointment->customer_name,
                isset( $appointment->customer_email ) ? $appointment->customer_email : '',
                isset( $appointment->technician_name ) ? $appointment->technician_name : '',
                ! empty( $appointment->job_id ) ? $appointment->job_id : '',
                $appointment->location_details,
                $appointment->notes,
                $appointment->created_at,
            )
        );
    }

    fclose( $output ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

    $csv = ob_get_clean();

    wp_send_json_success(
        array(
            'filename' => 'appointments-' . gmdate( 'Y-m-d-H-i-s' ) . '.csv',
            'content'  => $csv,
        )
    );
}

/**
 * Exports appointments as a PDF. Pro feature.
 */
add_action( 'wp_ajax_wcrb_export_appointments_pdf', 'wcrb_export_appointments_pdf_ajax' );

function wcrb_export_appointments_pdf_ajax() {
    if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'wcrb_appointment_nonce' ) ) {
        wp_send_json_error( array( 'message' => __( 'Security check failed', 'computer-repair-shop' ) ) );
    }

    if ( ! function_exists( 'wc_rs_license_state' ) || ! wc_rs_license_state() ) {
        wp_send_json_error( array( 'message' => __( 'Exporting appointments is a Pro feature. Please activate the plugin.', 'computer-repair-shop' ) ) );
    }

    $role = wcrb_current_user_role();
    if ( ! in_array( $role, array( 'administrator', 'store_manager', 'technician' ), true ) ) {
        wp_send_json_error( array( 'message' => __( 'You do not have permission to export appointments.', 'computer-repair-shop' ) ) );
    }

    if ( ! class_exists( 'WCRB_PDF_MAKER' ) ) {
        wp_send_json_error( array( 'message' => __( 'The PDF library is not available.', 'computer-repair-shop' ) ) );
    }

    $manager      = WC_CR_APPOINTMENTS_MANAGEMENT();
    $result       = $manager->get_appointments( wcrb_appointments_export_args() );
    $appointments = isset( $result['appointments'] ) ? $result['appointments'] : array();

    $html = wcrb_appointments_pdf_html( $appointments, $manager );

    $pdf_maker = WCRB_PDF_MAKER::getInstance();
    $pdf       = $pdf_maker->generate_pdf_from_html( $html, 'appointments-' . gmdate( 'Y-m-d-H-i-s' ) );

    if ( empty( $pdf ) ) {
        wp_send_json_error( array( 'message' => __( 'The PDF could not be generated. Please try again.', 'computer-repair-shop' ) ) );
    }

    wp_send_json_success(
        array(
            'filename' => 'appointments-' . gmdate( 'Y-m-d-H-i-s' ) . '.pdf',
            'content'  => base64_encode( $pdf ),
        )
    );
}

/**
 * Builds the printable HTML for the appointments PDF.
 *
 * Uses plain tables and inline styles because Dompdf has limited CSS support.
 *
 * @param array  $appointments Appointment rows.
 * @param object $manager      Appointments manager.
 * @return string
 */
function wcrb_appointments_pdf_html( $appointments, $manager ) {
    $business_name = wp_unslash( get_option( 'wc_rb_business_name' ) );
    if ( empty( $business_name ) ) {
        $business_name = get_bloginfo( 'name' );
    }

    $business_address = wp_unslash( get_option( 'wc_rb_business_address' ) );
    $business_phone   = wp_unslash( get_option( 'wc_rb_business_phone' ) );
    $business_email   = function_exists( 'wcrb_admin_email' ) ? wcrb_admin_email( '' ) : get_option( 'admin_email' );

    $date_format = get_option( 'date_format' );
    $time_format = get_option( 'time_format' );

    $appointment_types = $manager->get_appointment_types();

    $html  = '<!DOCTYPE html><html><head><meta charset="utf-8" /><style>';
    $html .= 'body { font-family: dejavusans, sans-serif; font-size: 10px; color: #333; }';
    $html .= 'h1 { font-size: 16px; margin: 0 0 2px 0; }';
    $html .= '.company { font-size: 9px; color: #666; margin-bottom: 14px; }';
    $html .= '.meta { font-size: 9px; color: #666; margin-bottom: 10px; }';
    $html .= 'table { width: 100%; border-collapse: collapse; }';
    $html .= 'th { background: #eeeeee; border: 1px solid #cccccc; padding: 5px 4px; text-align: left; font-size: 9px; }';
    $html .= 'td { border: 1px solid #dddddd; padding: 4px; font-size: 9px; vertical-align: top; }';
    $html .= 'tr:nth-child(even) td { background: #fafafa; }';
    $html .= '.muted { color: #888888; }';
    $html .= '</style></head><body>';

    $html .= '<h1>' . esc_html( $business_name ) . '</h1>';
    $html .= '<div class="company">';
    if ( ! empty( $business_address ) ) {
        $html .= esc_html( $business_address ) . '<br />';
    }
    if ( ! empty( $business_phone ) ) {
        $html .= esc_html( $business_phone ) . ' &nbsp; ';
    }
    if ( ! empty( $business_email ) ) {
        $html .= esc_html( $business_email );
    }
    $html .= '</div>';

    $html .= '<h1>' . esc_html__( 'Appointments', 'computer-repair-shop' ) . '</h1>';
    $html .= '<div class="meta">';
    $html .= esc_html( sprintf( /* translators: 1: number of records generated, 2: date and time generated */ __( '%1$d record(s) generated on %2$s', 'computer-repair-shop' ), count( $appointments ), date_i18n( $date_format . ' ' . $time_format ) ) );
    $html .= '</div>';

    $html .= '<table><thead><tr>';
    $html .= '<th>' . esc_html__( 'Appointment #', 'computer-repair-shop' ) . '</th>';
    $html .= '<th>' . esc_html__( 'Date', 'computer-repair-shop' ) . '</th>';
    $html .= '<th>' . esc_html__( 'Time', 'computer-repair-shop' ) . '</th>';
    $html .= '<th>' . esc_html__( 'Type', 'computer-repair-shop' ) . '</th>';
    $html .= '<th>' . esc_html__( 'Customer', 'computer-repair-shop' ) . '</th>';
    $html .= '<th>' . esc_html__( 'Technician', 'computer-repair-shop' ) . '</th>';
    $html .= '<th>' . esc_html__( 'Status', 'computer-repair-shop' ) . '</th>';
    $html .= '<th>' . esc_html__( 'Job', 'computer-repair-shop' ) . '</th>';
    $html .= '</tr></thead><tbody>';

    if ( empty( $appointments ) ) {
        $html .= '<tr><td colspan="8" class="muted">' . esc_html__( 'No appointments found.', 'computer-repair-shop' ) . '</td></tr>';
    }

    foreach ( $appointments as $appointment ) {
        $type_label = isset( $appointment->appointment_type ) ? $appointment->appointment_type : '';

        if ( is_array( $appointment_types ) ) {
            foreach ( $appointment_types as $key => $value ) {
                $slug  = is_array( $value ) ? ( isset( $value['value'] ) ? $value['value'] : $key ) : $key;
                $label = is_array( $value ) ? ( isset( $value['label'] ) ? $value['label'] : '' ) : $value;

                if ( $slug === $appointment->appointment_type && is_string( $label ) ) {
                    $type_label = $label;
                    break;
                }
            }
        }

        $date_value = '';
        if ( ! empty( $appointment->appointment_datetime ) ) {
            $timestamp  = strtotime( $appointment->appointment_datetime );
            $date_value = $timestamp ? date_i18n( $date_format, $timestamp ) : $appointment->appointment_date;
        } elseif ( ! empty( $appointment->appointment_date ) ) {
            $date_value = date_i18n( $date_format, strtotime( $appointment->appointment_date ) );
        }

        $customer = isset( $appointment->customer_full_name ) && ! empty( $appointment->customer_full_name )
            ? $appointment->customer_full_name
            : ( isset( $appointment->customer_name ) ? $appointment->customer_name : '' );

        $html .= '<tr>';
        $html .= '<td>' . esc_html( $appointment->appointment_number ) . '</td>';
        $html .= '<td>' . esc_html( $date_value ) . '</td>';
        $html .= '<td>' . esc_html( $appointment->appointment_time ) . '</td>';
        $html .= '<td>' . esc_html( $type_label ) . '</td>';
        $html .= '<td>' . esc_html( $customer ) . '</td>';
        $html .= '<td>' . esc_html( isset( $appointment->technician_name ) ? $appointment->technician_name : '' ) . '</td>';
        $html .= '<td>' . esc_html( ucfirst( str_replace( '_', ' ', $appointment->status ) ) ) . '</td>';
        $html .= '<td>' . ( ! empty( $appointment->job_id ) ? esc_html( $appointment->job_id ) : '<span class="muted">-</span>' ) . '</td>';
        $html .= '</tr>';
    }

    $html .= '</tbody></table>';
    $html .= '</body></html>';

    return $html;
}

/**
 * AJAX handler for re-sending the appointment confirmation as a reminder.
 *
 * Pro feature: the action lives in the appointments screen alongside the other
 * licensed tools.
 */
add_action( 'wp_ajax_wcrb_send_appointment_reminder', 'wcrb_send_appointment_reminder_ajax' );

function wcrb_send_appointment_reminder_ajax() {
    if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'wcrb_appointment_nonce' ) ) {
        wp_send_json_error( array( 'message' => __( 'Security check failed', 'computer-repair-shop' ) ) );
    }

    if ( ! function_exists( 'wc_rs_license_state' ) || ! wc_rs_license_state() ) {
        wp_send_json_error( array( 'message' => __( 'Sending appointment reminders is a Pro feature. Please activate the plugin.', 'computer-repair-shop' ) ) );
    }

    $role = wcrb_current_user_role();
    if ( ! in_array( $role, array( 'administrator', 'store_manager', 'technician' ), true ) ) {
        wp_send_json_error( array( 'message' => __( 'You do not have permission to send reminders.', 'computer-repair-shop' ) ) );
    }

    $appointment_id = isset( $_POST['appointment_id'] ) ? absint( $_POST['appointment_id'] ) : 0;

    if ( empty( $appointment_id ) ) {
        wp_send_json_error( array( 'message' => __( 'Appointment ID is required', 'computer-repair-shop' ) ) );
    }

    // A technician may only remind customers about appointments assigned to them.
    if ( ! wcrb_user_is_appointment_manager() ) {
        $appointment = WC_CR_APPOINTMENTS_MANAGEMENT()->get_appointment( $appointment_id );

        if ( ! wcrb_user_can_view_appointment( $appointment )
            || (int) $appointment->technician_id !== get_current_user_id() ) {
            wp_send_json_error( array( 'message' => __( 'You do not have permission to send this reminder.', 'computer-repair-shop' ) ) );
        }
    }

    $result = WCRB_APPOINTMENT_NOTIFICATIONS::getInstance()->send_reminder( $appointment_id );

    if ( is_wp_error( $result ) ) {
        wp_send_json_error( array( 'message' => $result->get_error_message() ) );
    }

    wp_send_json_success( array( 'message' => __( 'Reminder sent to the customer.', 'computer-repair-shop' ) ) );
}

function wcrb_get_appointment_details_ajax() {
    // Verify nonce
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'wcrb_appointment_nonce')) {
        wp_send_json_error(array('message' => 'Security check failed'));
    }
    
    $appointment_id = isset($_POST['appointment_id']) ? intval($_POST['appointment_id']) : 0;
    
    if (!$appointment_id) {
        wp_send_json_error(array('message' => 'Appointment ID is required'));
    }
    
    $appointment_manager = WC_CR_APPOINTMENTS_MANAGEMENT();
    $appointment = $appointment_manager->get_appointment($appointment_id);
    
    if (!$appointment) {
        wp_send_json_error(array('message' => 'Appointment not found'));
    }

    // Staff may view any appointment; a customer only their own.
    if ( ! wcrb_user_can_view_appointment( $appointment ) ) {
        wp_send_json_error(array('message' => __('You do not have permission to view this appointment.', 'computer-repair-shop')));
    }
    
    // Get appointment types and statuses
    $appointment_types = $appointment_manager->get_appointment_types();
    $appointment_statuses = $appointment_manager->get_appointment_statuses();
    $appointment_colors = $appointment_manager->get_appointment_type_colors();
    
    // Status badge classes
    $status_class = array(
        'scheduled' => 'secondary',
        'confirmed' => 'primary',
        'in_progress' => 'info',
        'completed' => 'success',
        'cancelled' => 'danger',
        'no_show' => 'warning',
        'rescheduled' => 'warning'
    );
    
    // Format dates and times
    $appointment_date_formatted = date_i18n(get_option('date_format'), strtotime($appointment->appointment_date));
    $appointment_time_formatted = esc_html($appointment->appointment_time);
    $created_at_formatted = date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($appointment->created_at));
    $updated_at_formatted = date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($appointment->updated_at));
    
    // Build customer details HTML like in wcrb_reload_customer_data
    $customer_html = '';
    if ($appointment->customer_user_id) {
        $customer_html .= !empty($appointment->customer_full_name) ? esc_html($appointment->customer_full_name) . '<br>' : '';
        
        $contact_row = '';
        $contact_row .= !empty($appointment->customer_email) ? '<strong>E :</strong> ' . esc_html($appointment->customer_email) . ' ' : '';
        $contact_row .= !empty($appointment->customer_phone) ? '<strong>P :</strong> ' . esc_html($appointment->customer_phone) . '' : '';
        $customer_html .= !empty($contact_row) ? $contact_row . '<br>' : '';
        
        $company_row = '';
        $company_row .= !empty($appointment->customer_company) ? '<strong>' . esc_html__('Company', 'computer-repair-shop') . ' :</strong> ' . esc_html($appointment->customer_company) . ' ' : '';
        $company_row .= !empty($appointment->customer_tax) ? '<strong>' . esc_html__('Tax ID', 'computer-repair-shop') . ' :</strong> ' . esc_html($appointment->customer_tax) . '' : '';
        $customer_html .= !empty($company_row) ? $company_row . '<br>' : '';
        
        // Build address
        if (!empty($appointment->customer_address_1) || !empty($appointment->customer_city) || !empty($appointment->customer_postcode)) {
            $customer_html .= '<strong>' . esc_html__('Address', 'computer-repair-shop') . ' :</strong> ';
            
            $address_parts = array();
            if (!empty($appointment->customer_address_1)) $address_parts[] = esc_html($appointment->customer_address_1);
            if (!empty($appointment->customer_city)) $address_parts[] = esc_html($appointment->customer_city);
            if (!empty($appointment->customer_postcode)) $address_parts[] = esc_html($appointment->customer_postcode);
            if (!empty($appointment->customer_state)) $address_parts[] = esc_html($appointment->customer_state);
            if (!empty($appointment->customer_country)) $address_parts[] = esc_html($appointment->customer_country);
            
            $customer_html .= implode(', ', $address_parts);
        }
    }
    
    // Build the HTML
    $html = '
    <div class="appointment-details-enhanced compact">
        <div class="row g-0">
            <!-- Appointment Number and Date -->
            <div class="col-md-6 mb-2">
                <div class="info-card appointment-number-card">
                    <div class="info-label">' . __('Appointment #', 'computer-repair-shop') . '</div>
                    <div class="info-value">' . esc_html($appointment->appointment_number) . '</div>
                </div>
            </div>
            <div class="col-md-6 mb-2">
                <div class="info-card date-card">
                    <div class="info-label">' . __('Date', 'computer-repair-shop') . '</div>
                    <div class="info-value">' . $appointment_date_formatted . '</div>
                </div>
            </div>
            
            <!-- Time and Duration -->
            <div class="col-md-6 mb-2">
                <div class="info-card time-card">
                    <div class="info-label">' . __('Time', 'computer-repair-shop') . '</div>
                    <div class="info-value">' . $appointment_time_formatted . '</div>
                </div>
            </div>
            <div class="col-md-6 mb-2">
                <div class="info-card duration-card">
                    <div class="info-label">' . __('Duration', 'computer-repair-shop') . '</div>
                    <div class="info-value">' . esc_html($appointment->duration_minutes) . ' ' . __('minutes', 'computer-repair-shop') . '</div>
                </div>
            </div>
            
            <!-- Type and Status -->
            <div class="col-md-6 mb-2">
                <div class="info-card type-card">
                    <div class="info-label">' . __('Type', 'computer-repair-shop') . '</div>
                    <div class="info-value">
                        <span class="type-badge" style="background-color: ' . esc_attr($appointment_colors[$appointment->appointment_type] ?? '#6c757d') . '">
                            ' . esc_html($appointment_types[$appointment->appointment_type] ?? $appointment->appointment_type) . '
                        </span>
                    </div>
                </div>
            </div>
            <div class="col-md-6 mb-2">
                <div class="info-card status-card">
                    <div class="info-label">' . __('Status', 'computer-repair-shop') . '</div>
                    <div class="info-value">
                        <span class="status-badge badge-' . ($status_class[$appointment->status] ?? 'secondary') . '">
                            ' . esc_html($appointment_statuses[$appointment->status] ?? $appointment->status) . '
                        </span>
                    </div>
                </div>
            </div>
            
            <!-- Customer Information -->
            <div class="col-12 mb-2">
                <div class="info-card customer-card">
                    <div class="info-label">' . __('Customer Details', 'computer-repair-shop') . '</div>
                    <div class="info-value">';
    
    if (!empty($customer_html)) {
        $html .= $customer_html;
    } else {
        $html .= esc_html($appointment->customer_name);
        if (!empty($appointment->customer_email)) {
            $html .= '<br><a href="mailto:' . esc_attr($appointment->customer_email) . '" class="text-decoration-none">' . esc_html($appointment->customer_email) . '</a>';
        }
    }
    
    $html .= '
                    </div>
                </div>
            </div>
            
            <!-- Technician Information -->
            <div class="col-md-6 mb-2">
                <div class="info-card technician-card">
                    <div class="info-label">' . __('Technician', 'computer-repair-shop') . '</div>
                    <div class="info-value">' . ($appointment->technician_name ? esc_html($appointment->technician_name) : '<span class="text-muted">' . __('Unassigned', 'computer-repair-shop') . '</span>') . '</div>
                </div>
            </div>';
    
    // Job Information
    if ($appointment->job_id && $appointment->job_title) {
        // Link to the front-end editor on the My Account page, matching the
        // appointments list. Estimates and jobs live on different screens.
        $job_post   = get_post($appointment->job_id);
        $job_is_est = ( $job_post && 'rep_estimates' === $job_post->post_type );

        $job_screen = $job_is_est ? 'edit-estimate' : 'edit-job';

        $my_account_page_id = get_option('wc_rb_my_account_page_id');
        $job_base_url       = ! empty($my_account_page_id) ? get_permalink($my_account_page_id) : home_url('/');

        if ( empty($job_base_url) ) {
            $job_base_url = home_url('/');
        }

        $job_link = add_query_arg(
            array(
                'screen'  => $job_screen,
                'job_id'  => $appointment->job_id,
                'wcrb_tab' => 'details',
            ),
            $job_base_url
        );

        // Show the job number the Jobs list uses, falling back to the title.
        $job_number = WCRB_APPOINTMENT_NOTIFICATIONS::getInstance()->get_job_number($appointment->job_id);
        $job_label  = ! empty($job_number) ? $job_number : wp_trim_words($appointment->job_title, 4);

        $html .= '
            <div class="col-md-6 mb-2">
                <div class="info-card job-card">
                    <div class="info-label">' . ( $job_is_est ? esc_html__('Estimate', 'computer-repair-shop') : esc_html__('Job', 'computer-repair-shop') ) . '</div>
                    <div class="info-value">
                        <a href="' . esc_url($job_link) . '" class="text-decoration-none">
                            ' . esc_html($job_label) . '
                        </a>
                    </div>
                </div>
            </div>';
    } else {
        $html .= '
            <div class="col-md-6 mb-2">
                <div class="info-card job-card">
                    <div class="info-label">' . __('Job', 'computer-repair-shop') . '</div>
                    <div class="info-value">
                        <span class="text-muted">' . __('No Job', 'computer-repair-shop') . '</span>
                    </div>
                </div>
            </div>';
    }
    
    // Location Details (if applicable)
    if (!empty($appointment->location_details) && in_array($appointment->appointment_type, ['pickup', 'onsite'])) {
        $html .= '
            <div class="col-12 mb-2">
                <div class="info-card location-card">
                    <div class="info-label">' . __('Location Details', 'computer-repair-shop') . '</div>
                    <div class="info-value location-text">
                        ' . nl2br(esc_html($appointment->location_details)) . '
                    </div>
                </div>
            </div>';
    }
    
    // Notes
    if (!empty($appointment->notes)) {
        $html .= '
            <div class="col-12 mb-2">
                <div class="info-card notes-card">
                    <div class="info-label">' . __('Notes', 'computer-repair-shop') . '</div>
                    <div class="info-value notes-text">
                        ' . nl2br(esc_html($appointment->notes)) . '
                    </div>
                </div>
            </div>';
    }

    /*
     * Status note: shown for any status, with whatever was entered on the last
     * status change. Each update replaces it, so there is only ever one here.
     */
    $status_note = WCRB_APPOINTMENT_NOTIFICATIONS::getInstance()->get_status_note($appointment);
    if ('' !== $status_note) {
        $html .= '
            <div class="col-12 mb-2">
                <div class="info-card status-note-card">
                    <div class="info-label">' . esc_html__('Status note', 'computer-repair-shop') . '</div>
                    <div class="info-value notes-text">
                        ' . nl2br(esc_html($status_note)) . '
                    </div>
                </div>
            </div>';
    }
    
    // Add to calendar buttons (Pro). Reuses the same links as the emails so the
    // owner sees an identical set of options wherever they view an appointment.
    $html .= '
            <div class="col-12 mb-2">
                <div class="info-card calendar-links-card">
                    <div class="info-label">' . __('Add to Calendar', 'computer-repair-shop') . '</div>
                    <div class="info-value">';

    if ( function_exists( 'wc_rs_license_state' ) && wc_rs_license_state() && class_exists( 'WCRB_APPOINTMENT_CALENDAR' ) ) {
        $calendar_links = WCRB_APPOINTMENT_CALENDAR::getInstance()->get_links( $appointment );

        $html .= '<div class="wcrb-appointment-calendar">';
        $html .= '<a class="btn btn-sm btn-outline-primary me-1 mb-1" target="_blank" rel="noopener noreferrer" href="' . esc_url( $calendar_links['google'] ) . '">'
            . '<i class="bi bi-google me-1"></i>' . esc_html__( 'Google Calendar', 'computer-repair-shop' ) . '</a>';

        $html .= '<a class="btn btn-sm btn-outline-primary me-1 mb-1" target="_blank" rel="noopener noreferrer" href="' . esc_url( $calendar_links['outlook'] ) . '">'
            . '<i class="bi bi-microsoft me-1"></i>' . esc_html__( 'Outlook', 'computer-repair-shop' ) . '</a>';

        $html .= '<a class="btn btn-sm btn-outline-primary me-1 mb-1" rel="noopener noreferrer" href="' . esc_url( $calendar_links['apple'] ) . '">'
            . '<i class="bi bi-apple me-1"></i>' . esc_html__( 'Apple Calendar', 'computer-repair-shop' ) . '</a>';

        $html .= '</div>';
    } else {
        $html .= '<div class="text-muted small">'
            . wp_kses_post( wcrb_pro_required_notice( esc_html__( 'Add to Google, Outlook or Apple Calendar is a Pro feature. Plugin activation required.', 'computer-repair-shop' ) ) )
            . '</div>';
    }

    $html .= '
                    </div>
                </div>
            </div>';

    // Metadata
    $html .= '
            <!-- Created Information -->
            <div class="col-md-6 mb-2">
                <div class="info-card created-by-card">
                    <div class="info-label">' . __('Created By', 'computer-repair-shop') . '</div>
                    <div class="info-value">' . esc_html($appointment->created_by_name) . '</div>
                </div>
            </div>
            <div class="col-md-6 mb-2">
                <div class="info-card created-at-card">
                    <div class="info-label">' . __('Created At', 'computer-repair-shop') . '</div>
                    <div class="info-value">' . $created_at_formatted . '</div>
                </div>
            </div>';
    
    // Updated Information (if different from created)
    if ($appointment->created_at != $appointment->updated_at) {
        $html .= '
            <div class="col-md-6 mb-2">
                <div class="info-card updated-at-card">
                    <div class="info-label">' . __('Last Updated', 'computer-repair-shop') . '</div>
                    <div class="info-value">' . $updated_at_formatted . '</div>
                </div>
            </div>';
    }
    
    $html .= '
        </div>
    </div>';
    
    wp_send_json_success(array('html' => $html));
}

/**
 * AJAX handler for updating appointment status
 *
 * Managers may change any appointment; a technician only the ones assigned to
 * them. Customers and guests cannot change a status here.
 */
add_action('wp_ajax_wcrb_update_appointment_status', 'wcrb_update_appointment_status_ajax');

function wcrb_update_appointment_status_ajax() {
    // Verify nonce
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'wcrb_appointment_nonce')) {
        wp_send_json_error(array('message' => 'Security check failed'));
    }
    
    $appointment_id = isset($_POST['appointment_id']) ? intval($_POST['appointment_id']) : 0;
    $new_status = isset($_POST['new_status']) ? sanitize_text_field($_POST['new_status']) : '';
    $status_notes = isset($_POST['status_notes']) ? sanitize_textarea_field(wp_unslash($_POST['status_notes'])) : '';
    // The dialog asks whether to notify the customer; defaults to on.
    $notify = ! ( isset($_POST['send_notification']) && '0' === (string) $_POST['send_notification'] );
    
    if (!$appointment_id) {
        wp_send_json_error(array('message' => 'Appointment ID is required'));
    }
    
    if (empty($new_status)) {
        wp_send_json_error(array('message' => 'New status is required'));
    }
    
    $appointment_manager = WC_CR_APPOINTMENTS_MANAGEMENT();

    // Load the appointment first so the permission check can see who it belongs to.
    $appointment = $appointment_manager->get_appointment($appointment_id);

    if (!$appointment) {
        wp_send_json_error(array('message' => __('Appointment not found', 'computer-repair-shop')));
    }

    if ( ! wcrb_user_can_change_appointment_status( $appointment ) ) {
        wp_send_json_error(array('message' => __('You do not have permission to change the status of this appointment.', 'computer-repair-shop')));
    }
    
    // Validate status
    $valid_statuses = $appointment_manager->get_appointment_statuses();
    if (!isset($valid_statuses[$new_status])) {
        wp_send_json_error(array('message' => 'Invalid status'));
    }
    
    // Use simple status update method
    $result = $appointment_manager->update_status($appointment_id, $new_status, $status_notes);
    
    if ($result !== false) {
        $message = __('Appointment status updated successfully!', 'computer-repair-shop');
        $email_sent = false;

        /*
         * Notify the customer about the new status. Reuses the appointment
         * notification sender so the email carries the same details block
         * (now including status and, for reschedules, the note) as every other
         * appointment email.
         */
        if ( $notify ) {
            $sent = WCRB_APPOINTMENT_NOTIFICATIONS::getInstance()->send_status_update( $appointment_id, $new_status, $status_notes );

            if ( is_wp_error( $sent ) ) {
                // The status change itself succeeded; report why no email went out.
                $message .= ' ' . $sent->get_error_message();
            } else {
                $email_sent = true;
            }
        }

        wp_send_json_success(array(
            'message' => $message,
            'new_status' => $new_status,
            'status_label' => $valid_statuses[$new_status],
            'status_note' => $status_notes,
            'email_sent' => $email_sent
        ));
    } else {
        wp_send_json_error(array('message' => __('Failed to update appointment status', 'computer-repair-shop')));
    }
}

/**
 * Returns one appointment's current display data.
 *
 * The appointments table is rendered on several screens (My Account, the job /
 * estimate editor and the customer CRM). After a status change each of them
 * refreshes its own row from this instead of reloading the page, which would
 * discard unsaved work on the editors.
 */
function wcrb_get_appointment_row_ajax() {
    if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'wcrb_appointment_nonce' ) ) {
        wp_send_json_error( array( 'message' => __( 'Security check failed', 'computer-repair-shop' ) ) );
    }

    $appointment_id = isset( $_POST['appointment_id'] ) ? absint( $_POST['appointment_id'] ) : 0;

    if ( empty( $appointment_id ) ) {
        wp_send_json_error( array( 'message' => __( 'Appointment ID is required', 'computer-repair-shop' ) ) );
    }

    $manager     = WC_CR_APPOINTMENTS_MANAGEMENT();
    $appointment = $manager ? $manager->get_appointment( $appointment_id ) : null;

    if ( empty( $appointment ) ) {
        wp_send_json_error( array( 'message' => __( 'Appointment not found', 'computer-repair-shop' ) ) );
    }

    // A user may only see appointments they are allowed to manage. Technicians
    // see any appointment (read only unless it is assigned to them).
    if ( ! wcrb_user_can_view_appointment( $appointment ) ) {
        wp_send_json_error( array( 'message' => __( 'You do not have permission to view this appointment.', 'computer-repair-shop' ) ) );
    }

    $statuses     = $manager->get_appointment_statuses();
    $types        = $manager->get_appointment_types();
    $colors       = $manager->get_appointment_type_colors();
    $status_class = array(
        'scheduled'   => 'secondary',
        'confirmed'   => 'primary',
        'in_progress' => 'info',
        'completed'   => 'success',
        'cancelled'   => 'danger',
        'no_show'     => 'warning',
        'rescheduled' => 'warning',
    );

    $status = $appointment->status;

    wp_send_json_success( array(
        'id'           => $appointment_id,
        'status'       => $status,
        'status_label' => isset( $statuses[ $status ] ) ? $statuses[ $status ] : $status,
        'status_css'   => isset( $status_class[ $status ] ) ? $status_class[ $status ] : 'secondary',
        'status_note'  => WCRB_APPOINTMENT_NOTIFICATIONS::getInstance()->get_status_note( $appointment ),
        'type_label'   => isset( $types[ $appointment->appointment_type ] ) ? $types[ $appointment->appointment_type ] : $appointment->appointment_type,
        'type_color'   => isset( $colors[ $appointment->appointment_type ] ) ? $colors[ $appointment->appointment_type ] : '#6c757d',
        'actions_html' => WCRB_APPOINTMENT_ACTIONS::getInstance()->get_actions_dropdown( $appointment ),
    ) );
}
add_action( 'wp_ajax_wcrb_get_appointment_row', 'wcrb_get_appointment_row_ajax' );

add_action('wp_ajax_wcrb_delete_appointment', 'wcrb_delete_appointment_ajax');
/**
 * AJAX handler for deleting an appointment.
 *
 * Managers only (administrator / store manager). Technicians can view and
 * change the status of their own appointments but cannot delete.
 */
function wcrb_delete_appointment_ajax() {
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'wcrb_appointment_nonce')) {
        wp_send_json_error(array('message' => 'Security check failed'));
    }

    if ( ! wcrb_user_is_appointment_manager() ) {
        wp_send_json_error(array('message' => __('You do not have permission to delete appointments.', 'computer-repair-shop')));
    }
    
    $appointment_id = isset($_POST['appointment_id']) ? intval($_POST['appointment_id']) : 0;
    
    if (!$appointment_id) {
        wp_send_json_error(array('message' => 'Appointment ID is required'));
    }
    
    $appointment_manager = WC_CR_APPOINTMENTS_MANAGEMENT();
    $result = $appointment_manager->delete_appointment($appointment_id);
    
    if ($result) {
        wp_send_json_success(array('message' => __('Appointment deleted successfully!', 'computer-repair-shop')));
    } else {
        wp_send_json_error(array('message' => __('Failed to delete appointment', 'computer-repair-shop')));
    }
}

/**
 * AJAX handler for getting customer jobs
 *
 * Staff only: it feeds the job dropdown of the staff "Add Appointment" modal.
 */
add_action('wp_ajax_wcrb_get_customer_jobs', 'wcrb_get_customer_jobs_ajax');

function wcrb_get_customer_jobs_ajax() {
    // Verify nonce
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'wcrb_appointment_nonce')) {
        wp_send_json_error(array('message' => 'Security check failed'));
    }

    if ( ! wcrb_user_can_access_appointments() ) {
        wp_send_json_error(array('message' => __('You do not have permission to view customer jobs.', 'computer-repair-shop')));
    }
    
    $customer_id = isset($_POST['customer_id']) ? intval($_POST['customer_id']) : 0;
    
    if (!$customer_id) {
        wp_send_json_success(array(
            'jobs' => array(),
            'message' => 'No customer selected'
        ));
    }
    
    global $wpdb;
    $jobs_manager = WCRB_JOBS_MANAGER::getInstance();
    
    // Get jobs for this customer
    $jobs = $wpdb->get_results($wpdb->prepare(
        "SELECT p.ID, p.post_title, p.post_date 
        FROM {$wpdb->prefix}posts p
        LEFT JOIN {$wpdb->prefix}postmeta pm ON p.ID = pm.post_id
        WHERE p.post_type = 'rep_jobs'
        AND p.post_status != 'trash'
        AND pm.meta_key = '_customer'
        AND pm.meta_value = %d
        ORDER BY p.post_date DESC
        LIMIT 50",
        $customer_id
    ));
    
    $job_options = array();
    
    if ($jobs) {
        foreach ($jobs as $job) {
            $job_data = $jobs_manager->get_job_display_data($job->ID);
            $job_number = !empty($job_data['formatted_job_number']) ? $job_data['formatted_job_number'] : '#' . $job->ID;
            $job_title = wp_trim_words($job->post_title, 4);
            
            // Get job status for display
            $status_terms = wp_get_post_terms($job->ID, 'job_status');
            $status_text = '';
            if (!is_wp_error($status_terms) && !empty($status_terms)) {
                $status_text = ' - ' . $status_terms[0]->name;
            }
            
            $job_options[] = array(
                'id' => $job->ID,
                'text' => $job_number . ' - ' . $job_title . $status_text
            );
        }
    }
    
    wp_send_json_success(array(
        'jobs' => $job_options,
        'total' => count($job_options),
        'message' => sprintf( /* translators: %d: number of jobs found */ __( '%d jobs found', 'computer-repair-shop'), count($job_options))
    ));
}