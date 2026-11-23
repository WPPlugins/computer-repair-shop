<?php
/**
 * Next Service Reminders – separate from Maintenance Reminders
 *
 * @package computer-repair-shop
 */

defined( 'ABSPATH' ) || exit;

class WCRB_NEXT_SERVICE_REMINDER {

    private $TABID = 'wc_rb_next_service_reminder';

    public function __construct() {
        add_action( 'wc_rb_settings_tab_menu_item', array( $this, 'add_menu_item' ), 10, 2 );
        add_action( 'wc_rb_settings_tab_body', array( $this, 'add_settings_body' ), 10, 2 );
        add_action( 'wp_ajax_wcrb_save_next_service_settings', array( $this, 'save_settings' ) );
        add_action( 'wcrb_daily_next_service_check', array( $this, 'run_checks' ) );
        add_action( 'admin_init', array( $this, 'schedule_cron' ) );
    }

    /**
     * Configured device label (singular, lower case fallback).
     *
     * @return string
     */
    private function device_label() {
        return empty( get_option( 'wc_device_label' ) ) ? __( 'device', 'computer-repair-shop' ) : get_option( 'wc_device_label' );
    }

    /**
     * Configured next service date label.
     *
     * @param string $capital all|first|none.
     * @return string
     */
    private function next_service_label( $capital = 'first' ) {
        if ( function_exists( 'wcrb_get_label' ) ) {
            return wcrb_get_label( 'nextservice_date', $capital );
        }
        return __( 'Next service date', 'computer-repair-shop' );
    }

    public function add_menu_item() {
        $active = '';
        $next_service_label = $this->next_service_label( 'first' );
        $menu_output = '<li class="tabs-title' . esc_attr( $active ) . '" role="presentation">';
        $menu_output .= '<a href="#' . esc_attr( $this->TABID ) . '" role="tab" aria-controls="' . esc_attr( $this->TABID ) . '" aria-selected="true" id="' . esc_attr( $this->TABID ) . '-label">';
        $menu_output .= '<h2>' . esc_html( sprintf( /* translators: %s: next service date label from Settings */ __( '%s Reminders', 'computer-repair-shop' ), $next_service_label ) ) . '</h2>';
        $menu_output .= '</a>';
        $menu_output .= '</li>';
        echo wp_kses_post( $menu_output );
    }

    public function add_settings_body() {
        $active = '';
        $license_active = wc_rs_license_state();
        $disabled_attr = $license_active ? '' : 'disabled="disabled"';
        $disabled_note = $license_active ? '' : '<p class="help-text">' . esc_html__( 'Pro feature! Plugin activation required.', 'computer-repair-shop' ) . '</p>';

        $next_service_label    = $this->next_service_label( 'first' );
        $next_service_label_lc = $this->next_service_label( 'none' );
        $device_label_lc       = strtolower( $this->device_label() );

        $setting_body = '<div class="tabs-panel team-wrap' . esc_attr( $active ) . '" id="' . esc_attr( $this->TABID ) . '" role="tabpanel" aria-hidden="true" aria-labelledby="' . esc_attr( $this->TABID ) . '-label">';
        $setting_body .= '<div class="wc-rb-manage-devices">';
        $setting_body .= '<h2>' . esc_html( sprintf( /* translators: %s: next service date label from Settings */ __( '%s Reminders', 'computer-repair-shop' ), $next_service_label ) ) . '</h2>';
        $setting_body .= '<p>' . esc_html( sprintf( /* translators: %s: next service date label from Settings (lowercase) */ __( 'Send notifications to customers before their %s.', 'computer-repair-shop' ), $next_service_label_lc ) ) . '</p>';

        if ( ! $license_active ) {
            $setting_body .= wcrb_pro_required_notice();
        }

        $setting_body .= '<div class="next_service_success_msg"></div>';
        $setting_body .= '<form data-async data-abide class="needs-validation" novalidate method="post" data-success-class=".next_service_success_msg">';

        $setting_body .= '<table class="form-table border"><tbody>';

        // Enable – default 'yes'
        $enabled = get_option( 'wcrb_enable_next_service_reminders', 'yes' );
        $checked = ( $enabled === 'yes' ) ? 'checked="checked"' : '';
        $setting_body .= '<tr>
            <th scope="row"><label for="wcrb_enable_next_service_reminders">' . esc_html( sprintf( /* translators: %s: next service date label from Settings */ __( 'Enable %s Reminders', 'computer-repair-shop' ), $next_service_label ) ) . '</label></th>
            <td>
                <input type="checkbox" ' . $checked . ' name="wcrb_enable_next_service_reminders" id="wcrb_enable_next_service_reminders" value="yes" />
                <label for="wcrb_enable_next_service_reminders">' . esc_html( sprintf( /* translators: %s: next service date label from Settings (lowercase) */ __( 'Enable automatic notifications based on %s.', 'computer-repair-shop' ), $next_service_label_lc ) ) . '</label>
            </td>
        </tr>';

        // First notification days
        $first_days = get_option( 'wcrb_next_service_first_notify_days', '14' );
        $setting_body .= '<tr>
            <th scope="row"><label for="wcrb_next_service_first_notify_days">' . esc_html__( 'First notification (days before)', 'computer-repair-shop' ) . '</label></th>
            <td>
                <select name="wcrb_next_service_first_notify_days" id="wcrb_next_service_first_notify_days">
                    <option value="0">' . esc_html__( 'Disabled', 'computer-repair-shop' ) . '</option>
                    ' . $this->generate_days_options( $first_days ) . '
                </select>
                <label>' . esc_html( sprintf( /* translators: %s: next service date label from Settings (lowercase) */ __( 'Send first reminder this many days before the %s.', 'computer-repair-shop' ), $next_service_label_lc ) ) . '</label>
            </td>
        </tr>';

        // Second notification days
        $second_days = get_option( 'wcrb_next_service_second_notify_days', '7' );
        $setting_body .= '<tr>
            <th scope="row"><label for="wcrb_next_service_second_notify_days">' . esc_html__( 'Second notification (days before)', 'computer-repair-shop' ) . '</label></th>
            <td>
                <select name="wcrb_next_service_second_notify_days" id="wcrb_next_service_second_notify_days">
                    <option value="0">' . esc_html__( 'Disabled', 'computer-repair-shop' ) . '</option>
                    ' . $this->generate_days_options( $second_days ) . '
                </select>
                <label>' . esc_html( sprintf( /* translators: %s: next service date label from Settings (lowercase) */ __( 'Send second reminder this many days before the %s.', 'computer-repair-shop' ), $next_service_label_lc ) ) . '</label>
            </td>
        </tr>';

        // Customer Email Subject – disabled if no license
        $subject = get_option( 'wcrb_next_service_customer_email_subject', sprintf( /* translators: 1: next service date label from Settings (lowercase), 2: device label from Settings (lowercase) */ __( 'Upcoming %1$s reminder for your %2$s', 'computer-repair-shop' ), $next_service_label_lc, $device_label_lc ) );
        $setting_body .= '<tr>
            <th scope="row"><label for="wcrb_next_service_customer_email_subject">' . esc_html__( 'Customer Email Subject', 'computer-repair-shop' ) . '</label></th>
            <td>
                <input type="text" class="regular-text" name="wcrb_next_service_customer_email_subject" value="' . esc_attr( $subject ) . '" id="wcrb_next_service_customer_email_subject" ' . $disabled_attr . ' />
                ' . $disabled_note . '
            </td>
        </tr>';

        // Customer Email Body – disabled if no license
        $body = get_option( 'wcrb_next_service_customer_email_body', $this->get_default_email_body() );
        $setting_body .= '<tr>
            <th scope="row"><label for="wcrb_next_service_customer_email_body">' . esc_html__( 'Customer Email Body', 'computer-repair-shop' ) . '</label></th>
            <td>
                <p>' . esc_html__( 'Available keywords:', 'computer-repair-shop' ) . ' {{customer_name}} {{device_name}} {{next_service_date}} {{job_id}} {{case_number}} {{site_url}}</p>
                <textarea rows="6" name="wcrb_next_service_customer_email_body" id="wcrb_next_service_customer_email_body" ' . $disabled_attr . '>' . esc_textarea( $body ) . '</textarea>
                ' . $disabled_note . '
            </td>
        </tr>';

        // Admin notification enable – default 'yes'
        $admin_enabled = get_option( 'wcrb_next_service_admin_notify', 'yes' );
        $admin_checked = ( $admin_enabled === 'yes' ) ? 'checked="checked"' : '';
        $setting_body .= '<tr>
            <th scope="row"><label for="wcrb_next_service_admin_notify">' . esc_html__( 'Notify Admin', 'computer-repair-shop' ) . '</label></th>
            <td>
                <input type="checkbox" ' . $admin_checked . ' name="wcrb_next_service_admin_notify" id="wcrb_next_service_admin_notify" value="yes" />
                <label for="wcrb_next_service_admin_notify">' . esc_html__( 'Send a copy of the notification to the admin email.', 'computer-repair-shop' ) . '</label>
            </td>
        </tr>';

        // Admin Email Body – disabled if no license
        $admin_body = get_option( 'wcrb_next_service_admin_email_body', $this->get_default_admin_body() );
        $setting_body .= '<tr>
            <th scope="row"><label for="wcrb_next_service_admin_email_body">' . esc_html__( 'Admin Email Body', 'computer-repair-shop' ) . '</label></th>
            <td>
                <p>' . esc_html__( 'Available keywords:', 'computer-repair-shop' ) . ' {{customer_name}} {{device_name}} {{next_service_date}} {{job_id}} {{case_number}} {{site_url}} {{admin_email}}</p>
                <textarea rows="6" name="wcrb_next_service_admin_email_body" id="wcrb_next_service_admin_email_body" ' . $disabled_attr . '>' . esc_textarea( $admin_body ) . '</textarea>
                ' . $disabled_note . '
            </td>
        </tr>';

        // ---- SMS Enable Checkbox (default: off) ----
        $sms_enabled = get_option( 'wcrb_next_service_sms_enabled', 'no' );
        $sms_checked = ( $sms_enabled === 'yes' ) ? 'checked="checked"' : '';
        $setting_body .= '<tr>
            <th scope="row"><label for="wcrb_next_service_sms_enabled">' . esc_html__( 'Enable SMS Notifications', 'computer-repair-shop' ) . '</label></th>
            <td>
                <input type="checkbox" ' . $sms_checked . ' name="wcrb_next_service_sms_enabled" id="wcrb_next_service_sms_enabled" value="yes" />
                <label for="wcrb_next_service_sms_enabled">' . esc_html__( 'Send SMS reminders to customers (requires a working SMS gateway).', 'computer-repair-shop' ) . '</label>
            </td>
        </tr>';

        // Customer SMS template – always editable, has default text
        $sms = get_option( 'wcrb_next_service_customer_sms', $this->get_default_sms() );
        $setting_body .= '<tr>
            <th scope="row"><label for="wcrb_next_service_customer_sms">' . esc_html__( 'Customer SMS Template', 'computer-repair-shop' ) . '</label></th>
            <td>
                <p>' . esc_html__( 'Available keywords:', 'computer-repair-shop' ) . ' {{customer_name}} {{device_name}} {{next_service_date}} {{job_id}} {{case_number}} {{site_url}}</p>
                <p class="help-text">' . esc_html__( 'Edit the message content. SMS will only be sent if the above checkbox is enabled.', 'computer-repair-shop' ) . '</p>
                <textarea rows="3" name="wcrb_next_service_customer_sms" id="wcrb_next_service_customer_sms">' . esc_textarea( $sms ) . '</textarea>
            </td>
        </tr>';

        $setting_body .= '</tbody></table>';

        $setting_body .= '<input type="hidden" name="form_type" value="wcrb_update_settings_form" />';
        $setting_body .= '<input type="hidden" name="form_action" value="wcrb_save_next_service_settings" />';
        $setting_body .= wp_nonce_field( 'wcrb_nonce_next_service', 'wcrb_nonce_next_service_field', true, false );

        // Pro notice next to the save button so the settings cannot be saved until activated.
        if ( $license_active ) {
            $setting_body .= '<button type="submit" class="button button-primary">' . esc_html__( 'Save Settings', 'computer-repair-shop' ) . '</button>';
        } else {
            $setting_body .= wcrb_pro_required_notice();
        }

        $setting_body .= '</form>';
        $setting_body .= '</div><!-- .wc-rb-manage-devices -->';

        $WCRB_SUPPORT_DOCS = WCRB_SUPPORT_DOCS::getInstance();
		$setting_body .= $WCRB_SUPPORT_DOCS->return_nextservice_workflow_video();
        $setting_body .= '</div><!-- .tabs-panel -->';

        $allowedHTML = ( function_exists( 'wc_return_allowed_tags' ) ) ? wc_return_allowed_tags() : '';
        echo wp_kses( $setting_body, $allowedHTML );
    }

    private function generate_days_options( $selected ) {
        $options = '';
        $days = array( 7, 14, 30, 40, 60 );
        foreach ( $days as $d ) {
            $sel = ( $selected == $d ) ? 'selected="selected"' : '';
            $options .= '<option value="' . $d . '" ' . $sel . '>' . sprintf( /* translators: %d: number of days */ esc_html__( '%d Days', 'computer-repair-shop' ), $d ) . '</option>';
        }
        return $options;
    }

    private function get_default_email_body() {
        return sprintf(
            __( "Hello {{customer_name}},\n\nThis is a friendly reminder that your %1\$s {{device_name}} is due for its %2\$s on {{next_service_date}}. Please contact us to schedule an appointment.\n\nThank you for your business!", 'computer-repair-shop' ),
            $this->device_label(),
            $this->next_service_label( 'none' )
        );
    }

    private function get_default_admin_body() {
        return sprintf(
            __( "A %1\$s reminder has been sent to {{customer_name}} for job #{{job_id}} ({{case_number}}).\n\n%2\$s: {{device_name}}\n%3\$s: {{next_service_date}}", 'computer-repair-shop' ),
            $this->next_service_label( 'none' ),
            ucfirst( $this->device_label() ),
            $this->next_service_label( 'first' )
        );
    }

    /**
     * Default SMS template – non‑empty so users see the format,
     * but SMS sending is controlled by the separate checkbox.
     */
    private function get_default_sms() {
        return sprintf(
            __( "Hello {{customer_name}}, your %1\$s {{device_name}} is due for %2\$s on {{next_service_date}}. Please call us to book an appointment.", 'computer-repair-shop' ),
            $this->device_label(),
            $this->next_service_label( 'none' )
        );
    }

    public function save_settings() {
        if ( ! isset( $_POST['wcrb_nonce_next_service_field'] ) || ! wp_verify_nonce( $_POST['wcrb_nonce_next_service_field'], 'wcrb_nonce_next_service' ) ) {
            wp_send_json_error( array( 'message' => __( 'Security check failed.', 'computer-repair-shop' ) ) );
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'You do not have permission.', 'computer-repair-shop' ) ) );
        }

        // Always save these (license‑independent)
        $enabled = ( isset( $_POST['wcrb_enable_next_service_reminders'] ) && $_POST['wcrb_enable_next_service_reminders'] === 'yes' ) ? 'yes' : 'no';
        update_option( 'wcrb_enable_next_service_reminders', $enabled );

        $first_days = isset( $_POST['wcrb_next_service_first_notify_days'] ) ? intval( $_POST['wcrb_next_service_first_notify_days'] ) : 0;
        update_option( 'wcrb_next_service_first_notify_days', $first_days );

        $second_days = isset( $_POST['wcrb_next_service_second_notify_days'] ) ? intval( $_POST['wcrb_next_service_second_notify_days'] ) : 0;
        update_option( 'wcrb_next_service_second_notify_days', $second_days );

        $admin_enabled = ( isset( $_POST['wcrb_next_service_admin_notify'] ) && $_POST['wcrb_next_service_admin_notify'] === 'yes' ) ? 'yes' : 'no';
        update_option( 'wcrb_next_service_admin_notify', $admin_enabled );

        // SMS enable checkbox
        $sms_enabled = ( isset( $_POST['wcrb_next_service_sms_enabled'] ) && $_POST['wcrb_next_service_sms_enabled'] === 'yes' ) ? 'yes' : 'no';
        update_option( 'wcrb_next_service_sms_enabled', $sms_enabled );

        // SMS template – always editable
        $sms = isset( $_POST['wcrb_next_service_customer_sms'] ) ? sanitize_text_field( $_POST['wcrb_next_service_customer_sms'] ) : '';
        update_option( 'wcrb_next_service_customer_sms', $sms );

        // Email templates – only save if license is active
        if ( wc_rs_license_state() ) {
            $subject = isset( $_POST['wcrb_next_service_customer_email_subject'] ) ? sanitize_text_field( $_POST['wcrb_next_service_customer_email_subject'] ) : '';
            update_option( 'wcrb_next_service_customer_email_subject', $subject );

            $body = isset( $_POST['wcrb_next_service_customer_email_body'] ) ? wp_kses_post( $_POST['wcrb_next_service_customer_email_body'] ) : '';
            update_option( 'wcrb_next_service_customer_email_body', $body );

            $admin_body = isset( $_POST['wcrb_next_service_admin_email_body'] ) ? wp_kses_post( $_POST['wcrb_next_service_admin_email_body'] ) : '';
            update_option( 'wcrb_next_service_admin_email_body', $admin_body );
        }

        wp_send_json_success( array( 'message' => __( 'Settings updated successfully.', 'computer-repair-shop' ) ) );
    }

    public function schedule_cron() {
        if ( ! wp_next_scheduled( 'wcrb_daily_next_service_check' ) ) {
            wp_schedule_event( time(), 'daily', 'wcrb_daily_next_service_check' );
        }
    }

    public function run_checks() {
        if ( get_option( 'wcrb_enable_next_service_reminders', 'yes' ) !== 'yes' ) {
            return;
        }

        $first_days  = intval( get_option( 'wcrb_next_service_first_notify_days', 0 ) );
        $second_days = intval( get_option( 'wcrb_next_service_second_notify_days', 0 ) );

        if ( $first_days <= 0 && $second_days <= 0 ) {
            return;
        }

        $args = array(
            'post_type'      => 'rep_jobs',
            'posts_per_page' => -1,
            'meta_query'     => array(
                array(
                    'key'     => '_next_service_date',
                    'compare' => 'EXISTS',
                ),
                array(
                    'key'     => '_next_service_date',
                    'value'   => '',
                    'compare' => '!=',
                ),
            ),
        );
        $query = new WP_Query( $args );
        if ( ! $query->have_posts() ) {
            return;
        }

        $today = current_time( 'Y-m-d' );
        while ( $query->have_posts() ) {
            $query->the_post();
            $job_id = get_the_ID();
            $next_service_date = get_post_meta( $job_id, '_next_service_date', true );
            if ( empty( $next_service_date ) ) {
                continue;
            }

            $diff = strtotime( $next_service_date ) - strtotime( $today );
            $days_until = round( $diff / DAY_IN_SECONDS );
            if ( $days_until < 0 ) {
                continue;
            }

            $send_first = false;
            $send_second = false;

            if ( $first_days > 0 && $days_until == $first_days ) {
                $first_sent = get_post_meta( $job_id, '_next_service_first_sent', true );
                if ( empty( $first_sent ) ) {
                    $send_first = true;
                }
            }

            if ( $second_days > 0 && $days_until == $second_days ) {
                $second_sent = get_post_meta( $job_id, '_next_service_second_sent', true );
                if ( empty( $second_sent ) ) {
                    $send_second = true;
                }
            }

            if ( ! $send_first && ! $send_second ) {
                continue;
            }

            $customer_id = get_post_meta( $job_id, '_customer', true );
            if ( empty( $customer_id ) ) {
                continue;
            }
            $user = get_userdata( $customer_id );
            if ( ! $user ) {
                continue;
            }
            $customer_name = trim( $user->first_name . ' ' . $user->last_name );
            $customer_email = $user->user_email;
            $customer_phone = get_user_meta( $customer_id, 'billing_phone', true );

            $device_label = $this->get_device_label( $job_id );

            $placeholders = array(
                '{{customer_name}}'      => $customer_name,
                '{{device_name}}'        => $device_label,
                '{{next_service_date}}'  => $next_service_date,
                '{{job_id}}'             => $job_id,
                '{{case_number}}'        => get_the_title( $job_id ),
                '{{site_url}}'           => home_url(),
                '{{admin_email}}'        => wcrb_admin_email( '' ),
            );

            if ( $send_first ) {
                $this->send_notification( $job_id, $customer_id, $customer_email, $customer_phone, $placeholders, 'first' );
                update_post_meta( $job_id, '_next_service_first_sent', current_time( 'mysql' ) );
            }
            if ( $send_second ) {
                $this->send_notification( $job_id, $customer_id, $customer_email, $customer_phone, $placeholders, 'second' );
                update_post_meta( $job_id, '_next_service_second_sent', current_time( 'mysql' ) );
            }
        }
        wp_reset_postdata();
    }

    private function send_notification( $job_id, $customer_id, $customer_email, $customer_phone, $placeholders, $type ) {
        global $WCRB_EMAILS, $OBJ_SMS_SYSTEM, $wpdb;

        $log_table = $wpdb->prefix . 'wc_cr_reminder_logs';
        $now = current_time( 'mysql' );

        // --- Customer Email ---
        $subject = get_option( 'wcrb_next_service_customer_email_subject', '' );
        $body = get_option( 'wcrb_next_service_customer_email_body', '' );
        if ( ! empty( $subject ) && ! empty( $body ) ) {
            $email_body = str_replace( array_keys( $placeholders ), array_values( $placeholders ), $body );
            $email_subject = str_replace( array_keys( $placeholders ), array_values( $placeholders ), $subject );
            $headers = array( 'Content-Type: text/html; charset=UTF-8' );
            $WCRB_EMAILS->send_email( $customer_email, $email_subject, nl2br( $email_body ), $headers );

            $wpdb->insert(
                $log_table,
                array(
                    'datetime'      => $now,
                    'customer_id'   => $customer_id,
                    'job_id'        => $job_id,
                    'reminder_id'   => 0,
                    'email_to'      => $customer_email,
                    'sms_to'        => '',
                    'status'        => 'sent',
                ),
                array( '%s', '%d', '%d', '%d', '%s', '%s', '%s' )
            );

            $this->record_job_history( $job_id, $type, 'email', $customer_email, $email_subject );
        }

        // --- Customer SMS (only if enabled AND template not empty) ---
        $sms_enabled = get_option( 'wcrb_next_service_sms_enabled', 'no' );
        $sms_template = get_option( 'wcrb_next_service_customer_sms', '' );
        if ( $sms_enabled === 'yes' && ! empty( $sms_template ) && ! empty( $customer_phone ) ) {
            $sms_body = str_replace( array_keys( $placeholders ), array_values( $placeholders ), $sms_template );
            $OBJ_SMS_SYSTEM->send_sms( $customer_phone, $sms_body, $job_id );

            $wpdb->insert(
                $log_table,
                array(
                    'datetime'      => $now,
                    'customer_id'   => $customer_id,
                    'job_id'        => $job_id,
                    'reminder_id'   => 0,
                    'email_to'      => '',
                    'sms_to'        => $customer_phone,
                    'status'        => 'sent',
                ),
                array( '%s', '%d', '%d', '%d', '%s', '%s', '%s' )
            );

            $this->record_job_history( $job_id, $type, 'sms', $customer_phone, $sms_body );
        }

        // --- Admin Notification ---
        if ( get_option( 'wcrb_next_service_admin_notify', 'yes' ) === 'yes' ) {
            $admin_body = get_option( 'wcrb_next_service_admin_email_body', '' );
            if ( ! empty( $admin_body ) ) {
                $admin_email = get_option( 'admin_email' );
                $admin_body_parsed = str_replace( array_keys( $placeholders ), array_values( $placeholders ), $admin_body );
                $admin_subject = sprintf( /* translators: 1: next service date label from Settings, 2: job ID */ __( '%1$s Reminder sent for Job #%2$d', 'computer-repair-shop' ), $this->next_service_label( 'first' ), $job_id );
                $WCRB_EMAILS->send_email( $admin_email, $admin_subject, nl2br( $admin_body_parsed ), $headers );

                $wpdb->insert(
                    $log_table,
                    array(
                        'datetime'      => $now,
                        'customer_id'   => 0,
                        'job_id'        => $job_id,
                        'reminder_id'   => 0,
                        'email_to'      => $admin_email,
                        'sms_to'        => '',
                        'status'        => 'admin_copy',
                    ),
                    array( '%s', '%d', '%d', '%d', '%s', '%s', '%s' )
                );

                $this->record_job_history( $job_id, $type, 'admin_email', $admin_email, $admin_subject );
            }
        }
    }

    private function get_device_label( $job_id ) {
        $devices = get_post_meta( $job_id, '_wc_device_data', true );
        if ( ! empty( $devices ) && is_array( $devices ) ) {
            $first = reset( $devices );
            if ( isset( $first['device_post_id'] ) ) {
                return return_device_label( $first['device_post_id'] );
            }
        }
        return __( 'Device', 'computer-repair-shop' );
    }

    private function record_job_history( $job_id, $type, $channel, $recipient, $detail ) {
        if ( ! class_exists( 'WCRB_JOB_HISTORY_LOGS' ) ) {
            return;
        }
        $name = ( $type === 'first' )
            ? sprintf( /* translators: %s: next service date label from Settings */ __( 'First %s Reminder Sent', 'computer-repair-shop' ), $this->next_service_label( 'first' ) )
            : sprintf( /* translators: %s: next service date label from Settings */ __( 'Second %s Reminder Sent', 'computer-repair-shop' ), $this->next_service_label( 'first' ) );
        $change_detail = sprintf(
            /* translators: 1: notification channel, 2: recipient, 3: change details */ __( 'Channel: %1$s | Recipient: %2$s | Detail: %3$s', 'computer-repair-shop' ),
            $channel,
            $recipient,
            $detail
        );
        $args = array(
            'job_id'        => $job_id,
            'name'          => $name,
            'type'          => 'public',
            'field'         => '_next_service_reminder',
            'change_detail' => $change_detail,
        );
        $history = WCRB_JOB_HISTORY_LOGS::getInstance();
        $history->wc_record_job_history( $args );
    }
}

new WCRB_NEXT_SERVICE_REMINDER();