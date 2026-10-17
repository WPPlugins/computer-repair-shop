<?php
/**
 * Next Service Search Tab - My Account (guest sign-in screen).
 *
 * Adds a tab to the customer sign-in screen where a visitor can search
 * customers by zip code + address and see upcoming next service dates for
 * their devices. All wording follows the configured device label
 * (wc_device_label) and next service date label (wcrb_nextservice_date_label).
 *
 * @package computer-repair-shop
 */

defined( 'ABSPATH' ) || exit;

class WCRB_NEXT_SERVICE_TAB {

    /**
     * Constructor - register hooks.
     */
    public function __construct() {
        add_action( 'wcrb_after_register_tab', array( $this, 'add_tab_menu' ) );
        add_action( 'wcrb_after_register_tab_panel', array( $this, 'add_tab_panel' ) );

        // Output the styles only on the my account page.
        add_action( 'wp_head', array( $this, 'output_css' ) );

        // Enqueue the search script after everything else.
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ), 1000 );

        // AJAX search (guests + logged in).
        add_action( 'wp_ajax_wcrb_next_service_search', array( $this, 'ajax_search' ) );
        add_action( 'wp_ajax_nopriv_wcrb_next_service_search', array( $this, 'ajax_search' ) );

        // Print tags button on the job action buttons.
        add_filter( 'wc_rb_jobs_action_buttons', array( $this, 'jobs_action_button' ), 10, 2 );
    }

    /**
     * Configured singular device label.
     *
     * @return string
     */
    private function device_label() {
        return empty( get_option( 'wc_device_label' ) ) ? esc_html__( 'Device', 'computer-repair-shop' ) : get_option( 'wc_device_label' );
    }

    /**
     * Configured plural device label.
     *
     * @return string
     */
    private function device_label_plural() {
        return empty( get_option( 'wc_device_label_plural' ) ) ? esc_html__( 'Devices', 'computer-repair-shop' ) : get_option( 'wc_device_label_plural' );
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
        return esc_html__( 'Next service date', 'computer-repair-shop' );
    }

    /**
     * Configured delivery date label (used for the serviced on column).
     *
     * @return string
     */
    private function delivery_date_label() {
        if ( function_exists( 'wcrb_get_label' ) ) {
            return wcrb_get_label( 'delivery_date', 'first' );
        }
        return esc_html__( 'Delivery date', 'computer-repair-shop' );
    }

    /**
     * Whether the current request is the my account page.
     *
     * @return bool
     */
    private function is_my_account_page() {
        if ( ! is_singular( 'page' ) ) {
            return false;
        }

        global $post;
        if ( ! $post ) {
            return false;
        }

        return has_shortcode( $post->post_content, 'wc_cr_my_account' ) || get_page_template_slug( $post->ID ) === 'myaccount_dashboard.php';
    }

    /**
     * Output the tab styles.
     */
    public function output_css() {
        if ( ! $this->is_my_account_page() ) {
            return;
        }
        ?>
        <style>
        /* Outer container - full viewport width, outside the login card */
        #next-service-results-outer {
            max-width: 100% !important;
            width: 100% !important;
            padding: 0 30px;
            margin: 30px 0;
        }

        /* Results box */
        .next-service-results-wrapper {
            background: #ffffff;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            margin-top: 20px;
        }
        .next-service-results-wrapper table {
            background: #fff;
            width: 100%;
        }
        .next-service-results-wrapper h5 {
            color: #333;
        }
        .next-service-results-wrapper p {
            color: #555;
        }
        .next-service-results-wrapper .table-warning {
            background-color: #fff3cd;
        }

        /* Fallback (in-tab) results - keep narrow */
        #next-service-results {
            max-width: 800px;
            margin: 20px auto;
            padding: 0 15px;
        }

        /* When the next service tab is active, expand the login card to full width */
        .next-service-full-width {
            max-width: 100% !important;
            width: 100% !important;
        }
        .next-service-full-width .card-body {
            padding-left: 30px;
            padding-right: 30px;
        }
        </style>
        <?php
    }

    /**
     * Add the tab menu item.
     */
    public function add_tab_menu() {
        ?>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="next-service-tab" data-bs-toggle="tab" data-bs-target="#next-service" type="button" role="tab">
                <i class="bi bi-calendar-check me-2"></i><?php echo esc_html( $this->next_service_label( 'first' ) ); ?>
            </button>
        </li>
        <?php
    }

    /**
     * Add the tab panel content.
     */
    public function add_tab_panel() {
        $device_plural      = $this->device_label_plural();
        $next_service_lower = $this->next_service_label( 'none' );
        ?>
        <div class="tab-pane fade" id="next-service" role="tabpanel" tabindex="0">
            <div class="text-center mb-4">
                <h4 class="fw-bold"><?php echo esc_html( sprintf( __( 'Search %s by Address', 'computer-repair-shop' ), $device_plural ) ); ?></h4>
                <p class="text-muted"><?php echo esc_html( sprintf( __( 'Enter your zip code and address to see upcoming %s.', 'computer-repair-shop' ), $next_service_lower ) ); ?></p>
            </div>

            <form id="next-service-search-form">
                <div class="row mb-3">
                    <div class="col-md-12">
                        <label for="next_service_zip" class="form-label"><?php esc_html_e( 'Zip Code', 'computer-repair-shop' ); ?> *</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-mailbox"></i></span>
                            <input type="text" name="next_service_zip" id="next_service_zip" class="form-control" placeholder="<?php esc_attr_e( 'Enter zip code', 'computer-repair-shop' ); ?>" required>
                        </div>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-12">
                        <label for="next_service_address" class="form-label"><?php esc_html_e( 'Address', 'computer-repair-shop' ); ?> *</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-geo-alt"></i></span>
                            <input type="text" name="next_service_address" id="next_service_address" class="form-control" placeholder="<?php esc_attr_e( 'Street address', 'computer-repair-shop' ); ?>" required>
                        </div>
                    </div>
                </div>
                <div class="d-grid">
                    <button type="submit" class="btn btn-primary btn-lg" id="next-service-search-btn">
                        <i class="bi bi-search me-2"></i><?php esc_html_e( 'Search', 'computer-repair-shop' ); ?>
                    </button>
                </div>
            </form>

            <div id="next-service-results" class="mt-4"></div>
        </div>
        <?php
    }

    /**
     * Enqueue scripts and styles.
     */
    public function enqueue_assets() {
        if ( ! $this->is_my_account_page() ) {
            return;
        }

        wp_enqueue_script(
            'wcrb-next-service-js',
            WC_COMPUTER_REPAIR_DIR_URL . '/assets/js/next_service_search.js',
            array( 'jquery' ),
            WC_CR_SHOP_VERSION,
            true
        );

        wp_localize_script( 'wcrb-next-service-js', 'wcrbNextService', array(
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'wcrb_next_service_nonce' ),
            'i18n'     => array(
                'searching'   => __( 'Searching...', 'computer-repair-shop' ),
                'search'      => __( 'Search', 'computer-repair-shop' ),
                'fill_fields' => __( 'Please fill in both fields.', 'computer-repair-shop' ),
                'error'       => __( 'An error occurred.', 'computer-repair-shop' ),
            ),
        ) );
    }

    /**
     * AJAX search handler.
     */
    public function ajax_search() {
        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'wcrb_next_service_nonce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Security check failed.', 'computer-repair-shop' ) ) );
        }

        $zip     = isset( $_POST['zip'] ) ? sanitize_text_field( $_POST['zip'] ) : '';
        $address = isset( $_POST['address'] ) ? sanitize_text_field( $_POST['address'] ) : '';

        if ( empty( $zip ) || empty( $address ) ) {
            wp_send_json_error( array( 'message' => __( 'Please provide both zip and address.', 'computer-repair-shop' ) ) );
        }

        $customers = $this->find_customers_by_address( $zip, $address );

        if ( empty( $customers ) ) {
            wp_send_json_error( array( 'message' => __( 'No customers found for this address.', 'computer-repair-shop' ) ) );
        }

        $device_plural = $this->device_label_plural();
        $html          = '<p><strong>' . esc_html( sprintf( __( 'We have found the following %s from your given address:', 'computer-repair-shop' ), strtolower( $device_plural ) ) ) . '</strong></p>';

        $today    = current_time( 'Y-m-d' );
        $max_days = 365;
        $found    = false;

        foreach ( $customers as $customer_id ) {
            $user = get_userdata( $customer_id );
            if ( ! $user ) {
                continue;
            }

            $jobs = $this->get_customer_jobs_with_next_service_date( $customer_id );

            // Filter jobs: only keep those with a next service date within 365 days.
            $filtered_jobs = array_filter( $jobs, function ( $job ) use ( $today, $max_days ) {
                $next_service = get_post_meta( $job->ID, '_next_service_date', true );
                if ( empty( $next_service ) ) {
                    return false;
                }
                $diff = strtotime( $next_service ) - strtotime( $today );
                $days = round( $diff / DAY_IN_SECONDS );
                return $days >= 0 && $days <= $max_days;
            } );

            if ( empty( $filtered_jobs ) ) {
                continue;
            }

            $customer_name = trim( $user->first_name . ' ' . $user->last_name );
            $html .= '<h5 class="mt-4">' . sprintf( esc_html__( 'Customer: %s', 'computer-repair-shop' ), esc_html( $customer_name ) ) . '</h5>';
            $html .= $this->render_jobs_table( $filtered_jobs );
            $found = true;
        }

        if ( ! $found ) {
            wp_send_json_error( array( 'message' => sprintf( __( 'No upcoming %s found for this address in the next year.', 'computer-repair-shop' ), $this->next_service_label( 'none' ) ) ) );
        } else {
            wp_send_json_success( array( 'html' => $html ) );
        }
    }

    /**
     * Find customers by zip and address.
     *
     * @param string $zip     Zip/postcode.
     * @param string $address Street address.
     * @return array Customer user IDs.
     */
    private function find_customers_by_address( $zip, $address ) {
        global $wpdb;

        $user_ids  = array();
        $meta_keys = array( 'billing_postcode', 'shipping_postcode' );

        foreach ( $meta_keys as $mkey ) {
            $query = $wpdb->prepare(
                "SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key = %s AND meta_value = %s",
                $mkey,
                $zip
            );
            $results = $wpdb->get_col( $query );
            if ( ! empty( $results ) ) {
                $user_ids = array_merge( $user_ids, $results );
            }
        }

        if ( empty( $user_ids ) ) {
            return array();
        }

        $user_ids = array_unique( $user_ids );
        $filtered = array();

        foreach ( $user_ids as $uid ) {
            $billing_addr  = get_user_meta( $uid, 'billing_address_1', true );
            $shipping_addr = get_user_meta( $uid, 'shipping_address_1', true );
            if ( stripos( $billing_addr, $address ) !== false || stripos( $shipping_addr, $address ) !== false ) {
                $filtered[] = $uid;
            }
        }

        return $filtered;
    }

    /**
     * Get jobs that have a next service date for a customer.
     *
     * @param int $customer_id Customer user ID.
     * @return array
     */
    private function get_customer_jobs_with_next_service_date( $customer_id ) {
        $args = array(
            'post_type'      => 'rep_jobs',
            'posts_per_page' => -1,
            'meta_query'     => array(
                array(
                    'key'     => '_customer',
                    'value'   => $customer_id,
                    'compare' => '=',
                ),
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
        return $query->posts;
    }

    /**
     * Render the jobs table using the configured labels.
     *
     * @param array $jobs Job posts.
     * @return string
     */
    private function render_jobs_table( $jobs ) {
        $today        = current_time( 'Y-m-d' );
        $threshold    = 15;
        $device_label = $this->device_label();

        $html  = '<div class="table-responsive"><table class="table table-striped table-bordered">';
        $html .= '<thead><tr>
            <th>' . esc_html__( 'Job ID', 'computer-repair-shop' ) . '</th>
            <th>' . esc_html( sprintf( __( '%s Name', 'computer-repair-shop' ), $device_label ) ) . '</th>
            <th>' . esc_html__( 'Technician', 'computer-repair-shop' ) . '</th>
            <th>' . esc_html( $this->delivery_date_label() ) . '</th>
            <th>' . esc_html( $this->next_service_label( 'first' ) ) . '</th>
        </tr></thead><tbody>';

        foreach ( $jobs as $job ) {
            $job_id          = $job->ID;
            // _technician is stored as an array of user IDs (see
            // WCRB_TIME_MANAGEMENT::wcrb_update_job_technicians()), so resolve the
            // names through the shared helper instead of treating it as one ID.
            $technician_name = WCRB_TIME_MANAGEMENT::getInstance()->return_technician_names( $job_id );
            $technician_name = ( '' !== $technician_name ) ? $technician_name : __( 'Not assigned', 'computer-repair-shop' );
            $serviced_on     = get_post_meta( $job_id, '_delivery_date', true );
            $next_service    = get_post_meta( $job_id, '_next_service_date', true );

            $current_devices = get_post_meta( $job_id, '_wc_device_data', true );
            if ( empty( $current_devices ) || ! is_array( $current_devices ) ) {
                $this->add_job_row( $html, $job_id, __( 'No device', 'computer-repair-shop' ), $technician_name, $serviced_on, $next_service, $today, $threshold );
                continue;
            }

            foreach ( $current_devices as $device_data ) {
                $device_post_id = isset( $device_data['device_post_id'] ) ? $device_data['device_post_id'] : 0;
                $device_label_r = $device_post_id ? return_device_label( $device_post_id ) : __( 'Unknown Device', 'computer-repair-shop' );
                $this->add_job_row( $html, $job_id, $device_label_r, $technician_name, $serviced_on, $next_service, $today, $threshold );
            }
        }

        $html .= '</tbody></table></div>';
        return $html;
    }

    /**
     * Add a single table row.
     *
     * @param string $html         Accumulated HTML (by reference).
     * @param int    $job_id       Job post ID.
     * @param string $device_label Device label.
     * @param string $technician   Technician name.
     * @param string $serviced_on  Delivery date.
     * @param string $next_service Next service date.
     * @param string $today        Today's date.
     * @param int    $threshold    Highlight threshold in days.
     */
    private function add_job_row( &$html, $job_id, $device_label, $technician, $serviced_on, $next_service, $today, $threshold ) {
        $formatted_job_id = $job_id;
        if ( class_exists( 'WCRB_JOBS_MANAGER' ) ) {
            $jobs_manager = WCRB_JOBS_MANAGER::getInstance();
            $job_data     = $jobs_manager->get_job_display_data( $job_id );
            if ( ! empty( $job_data['formatted_job_number'] ) ) {
                $formatted_job_id = $job_data['formatted_job_number'];
            }
        }

        $serviced_on_display  = $serviced_on ? date_i18n( get_option( 'date_format' ), strtotime( $serviced_on ) ) : '—';
        $next_service_display = $next_service ? date_i18n( get_option( 'date_format' ), strtotime( $next_service ) ) : '—';

        $row_class = '';
        if ( ! empty( $next_service ) ) {
            $diff = strtotime( $next_service ) - strtotime( $today );
            $days = round( $diff / DAY_IN_SECONDS );
            if ( $days >= 0 && $days <= $threshold ) {
                $row_class = 'table-warning fw-bold';
            }
        }

        $html .= '<tr class="' . esc_attr( $row_class ) . '">';
        $html .= '<td>' . esc_html( $formatted_job_id ) . '</td>';
        $html .= '<td>' . esc_html( $device_label ) . '</td>';
        $html .= '<td>' . esc_html( $technician ) . '</td>';
        $html .= '<td>' . esc_html( $serviced_on_display ) . '</td>';
        $html .= '<td>' . esc_html( $next_service_display ) . '</td>';
        $html .= '</tr>';
    }

    /**
     * Add a print tags button to the job action buttons.
     *
     * @param string $content Existing buttons markup.
     * @param int    $job_id  Job post ID.
     * @return string
     */
    public function jobs_action_button( $content, $job_id ) {
        $job_id = intval( $job_id );
        if ( empty( $job_id ) ) {
            return $content;
        }

        $customer_id = get_post_meta( $job_id, '_customer', true );
        if ( empty( $customer_id ) ) {
            return $content;
        }

        $billing_zip     = get_user_meta( $customer_id, 'billing_postcode', true );
        $billing_address = get_user_meta( $customer_id, 'billing_address_1', true );
        if ( empty( $billing_zip ) || empty( $billing_address ) ) {
            return $content;
        }

        $my_account_page_id = get_option( 'wc_rb_my_account_page_id' );
        $my_account_url     = $my_account_page_id ? get_permalink( $my_account_page_id ) : home_url();

        $tag_url = add_query_arg(
            array(
                'clean_zip'     => $billing_zip,
                'clean_address' => $billing_address,
                'rbtemplate'    => 'nextcleandate',
                'screen'        => 'print-screen',
                'data-security' => wp_create_nonce( 'wcrb_nonce_printscreen' ),
                'job_id'        => $job_id,
            ),
            $my_account_url
        );

        $content .= '<a style="color:#FFF;width:100%;margin-bottom:15px;" class="button button-primary button-large" target="_blank" href="' . esc_url( $tag_url ) . '">'
                  . esc_html( sprintf( __( '%s Tags', 'computer-repair-shop' ), $this->next_service_label( 'first' ) ) )
                  . '</a>';

        return $content;
    }
}

new WCRB_NEXT_SERVICE_TAB();

if ( ! function_exists( 'wcrb_find_customers_by_zip_address' ) ) {
    /**
     * Find customers by zip code + address.
     *
     * Kept in the global namespace because the print screen template and other
     * integrations call it directly.
     *
     * @param string $zip     Zip/postcode.
     * @param string $address Street address.
     * @return array Customer user IDs.
     */
    function wcrb_find_customers_by_zip_address( $zip, $address ) {
        global $wpdb;

        $user_ids  = array();
        $meta_keys = array( 'billing_postcode', 'shipping_postcode' );

        foreach ( $meta_keys as $mkey ) {
            $query = $wpdb->prepare(
                "SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key = %s AND meta_value = %s",
                $mkey,
                $zip
            );
            $results = $wpdb->get_col( $query );
            if ( ! empty( $results ) ) {
                $user_ids = array_merge( $user_ids, $results );
            }
        }

        if ( empty( $user_ids ) ) {
            return array();
        }

        $user_ids = array_unique( $user_ids );
        $filtered = array();

        foreach ( $user_ids as $uid ) {
            $billing_addr  = get_user_meta( $uid, 'billing_address_1', true );
            $shipping_addr = get_user_meta( $uid, 'shipping_address_1', true );

            if (
                ( ! empty( $billing_addr ) && stripos( $billing_addr, $address ) !== false ) ||
                ( ! empty( $shipping_addr ) && stripos( $shipping_addr, $address ) !== false )
            ) {
                $filtered[] = $uid;
            }
        }

        return $filtered;
    }
}
