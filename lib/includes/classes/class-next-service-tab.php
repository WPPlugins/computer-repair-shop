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

/**
 * Which fields the public next-service search asks for.
 *
 * Shared by the settings screen (My Account tab) and the search itself, so the
 * two can never disagree.
 *
 * @return array{email:string,phone:string,address:string,zip:string} 'yes'|'no' per field.
 * @since 4.1238
 */
if ( ! function_exists( 'wcrb_next_service_search_fields' ) ) :
    function wcrb_next_service_search_fields() {
        $defaults = array(
            'email'   => 'yes',
            'phone'   => 'yes',
            'address' => 'no',
            'zip'     => 'no',
        );

        $saved  = get_option( 'wcrb_next_service_search_fields', array() );
        $saved  = is_array( $saved ) ? $saved : array();
        $fields = array();

        foreach ( $defaults as $key => $default ) {
            $fields[ $key ] = isset( $saved[ $key ] ) ? ( 'yes' === $saved[ $key ] ? 'yes' : 'no' ) : $default;
        }

        // Never end up with nothing to search by.
        if ( ! in_array( 'yes', $fields, true ) ) {
            $fields['email'] = 'yes';
        }

        return $fields;
    }
endif;

if ( ! function_exists( 'wcrb_next_service_match_mode' ) ) :
    /**
     * How the enabled search fields are combined: 'AND' (all must match) or 'OR'.
     *
     * Defaults to AND, which is the safer choice: matching a single field lets
     * anyone who knows an e-mail address or a phone number see a customer's
     * upcoming service.
     *
     * @return string 'AND'|'OR'
     * @since 4.1238
     */
    function wcrb_next_service_match_mode() {
        $mode = strtoupper( (string) get_option( 'wcrb_next_service_match_mode', 'AND' ) );

        return ( 'OR' === $mode ) ? 'OR' : 'AND';
    }
endif;

if ( ! function_exists( 'wcrb_next_service_tags_problem' ) ) :
    /**
     * Why the "next service tags" cannot be printed for a job.
     *
     * Returns an empty string when the tags can be printed. The reasons are
     * checked in the order the user would fix them: customer, then date, then the
     * address details the tag carries.
     *
     * @param int $job_id Job / estimate ID.
     * @return string Human-readable reason, or '' when everything is in place.
     * @since 4.1238
     */
    function wcrb_next_service_tags_problem( $job_id ) {
        $job_id = absint( $job_id );

        if ( ! $job_id ) {
            return __( 'This print view was not opened from a job, so there is nothing to print.', 'computer-repair-shop' );
        }

        // 1. A customer must be set.
        $customer_id = (int) get_post_meta( $job_id, '_customer', true );

        if ( ! $customer_id ) {
            return __( 'Please set a customer on this job to print next repair tags.', 'computer-repair-shop' );
        }

        // 2. A next service date must be set.
        $next_service = (string) get_post_meta( $job_id, '_next_service_date', true );

        if ( '' === trim( $next_service ) ) {
            return __( 'Please set a next service date for this job to print next repair tags.', 'computer-repair-shop' );
        }

        // 3. It must be in the future.
        $today = current_time( 'Y-m-d' );
        $diff  = strtotime( $next_service ) - strtotime( $today );

        if ( $diff < 0 ) {
            return sprintf(
/* translators: %s: next service date */ __( 'The next service date (%1$s) is in the past. Please add a future date to print next repair tags, or try repairing labels.', 'computer-repair-shop' ),
                $next_service
            );
        }

        /*
         * 4. The customer must carry the details the shop enabled for this feature.
         *
         * With email + phone enabled there is no reason to demand an address: the
         * tag can print whatever contact details exist. Only the fields the shop
         * switched on are required, so the message matches the settings screen.
         */
        $fields = function_exists( 'wcrb_next_service_search_fields' ) ? wcrb_next_service_search_fields() : array();

        $missing = array();

        if ( 'yes' === ( $fields['email'] ?? 'no' ) ) {
            $ns_user = get_userdata( $customer_id );
            if ( ! $ns_user || '' === trim( (string) $ns_user->user_email ) ) {
                $missing[] = __( 'email address', 'computer-repair-shop' );
            }
        }

        if ( 'yes' === ( $fields['phone'] ?? 'no' ) ) {
            if ( '' === trim( (string) get_user_meta( $customer_id, 'billing_phone', true ) ) ) {
                $missing[] = __( 'phone number', 'computer-repair-shop' );
            }
        }

        if ( 'yes' === ( $fields['address'] ?? 'no' ) ) {
            if ( '' === trim( (string) get_user_meta( $customer_id, 'billing_address_1', true ) ) ) {
                $missing[] = __( 'address', 'computer-repair-shop' );
            }
        }

        if ( 'yes' === ( $fields['zip'] ?? 'no' ) ) {
            if ( '' === trim( (string) get_user_meta( $customer_id, 'billing_postcode', true ) ) ) {
                $missing[] = __( 'zip code', 'computer-repair-shop' );
            }
        }

        if ( ! empty( $missing ) ) {
            return sprintf(
/* translators: %s: comma-separated list of missing customer details */ __( 'Printing next repair tags requires the customer\'s %1$s, which your search settings ask for. Add it on the customer record, then print again.', 'computer-repair-shop' ),
                implode( ', ', $missing )
            );
        }

        return '';
    }
endif;

class WCRB_NEXT_SERVICE_TAB {

    /**
     * Constructor - register hooks.
     */
    public function __construct() {
        // The whole tab can be switched off from My Account settings.
        if ( 'on' !== get_option( 'wcrb_disable_next_service_tab' ) ) {
            add_action( 'wcrb_after_register_tab', array( $this, 'add_tab_menu' ) );
            add_action( 'wcrb_after_register_tab_panel', array( $this, 'add_tab_panel' ) );
        }

        // Output the styles only on the my account page.
        add_action( 'wp_head', array( $this, 'output_css' ) );

        // Enqueue the search script after everything else.
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ), 1000 );

        // AJAX search (guests + logged in).
        add_action( 'wp_ajax_wcrb_next_service_search', array( $this, 'ajax_search' ) );
        add_action( 'wp_ajax_nopriv_wcrb_next_service_search', array( $this, 'ajax_search' ) );

        // Settings moved to the My Account settings tab (see WCRB_MY_ACCOUNT).
        // The save handler stays so older links keep working.
        add_action( 'wp_ajax_wcrb_save_next_service_search_settings', array( $this, 'save_search_settings' ) );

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
        $fields             = $this->search_fields();

        // Explain what the visitor must supply, based on the shop's settings.
        $required_labels = array();
        if ( 'yes' === $fields['email'] ) {
            $required_labels[] = esc_html__( 'email', 'computer-repair-shop' );
        }
        if ( 'yes' === $fields['phone'] ) {
            $required_labels[] = esc_html__( 'phone number', 'computer-repair-shop' );
        }
        if ( 'yes' === $fields['address'] ) {
            $required_labels[] = esc_html__( 'address', 'computer-repair-shop' );
        }
        if ( 'yes' === $fields['zip'] ) {
            $required_labels[] = esc_html__( 'zip code', 'computer-repair-shop' );
        }

        $mode = function_exists( 'wcrb_next_service_match_mode' ) ? wcrb_next_service_match_mode() : 'AND';

        $need_text = ( 'AND' === $mode )
            ? implode( ' + ', $required_labels )
            : implode( ' / ', $required_labels );
        ?>
        <div class="tab-pane fade" id="next-service" role="tabpanel" tabindex="0">
            <div class="text-center mb-4">
                <h4 class="fw-bold"><?php echo esc_html( sprintf( /* translators: %s: plural device label from Settings */ __( 'Search %s', 'computer-repair-shop' ), $device_plural ) ); ?></h4>
                <p class="text-muted"><?php echo esc_html( sprintf(
                    ( 'AND' === $mode )
                        ?/* translators: 1: details the visitor must enter, 2: next service date label (lowercase) */ __( 'Enter your %1$s to see upcoming %2$s. All fields must match.', 'computer-repair-shop' )
                        :/* translators: 1: details the visitor must enter, 2: next service date label (lowercase) */ __( 'Enter your %1$s to see upcoming %2$s. Any one field can match.', 'computer-repair-shop' ),
                    $need_text,
                    $next_service_lower
                ) ); ?></p>
            </div>

            <form id="next-service-search-form">
                <?php if ( 'yes' === $fields['email'] ) : ?>
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label for="next_service_email" class="form-label"><?php esc_html_e( 'Email', 'computer-repair-shop' ); ?> *</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                <input type="email" name="email" id="next_service_email" class="form-control" placeholder="<?php esc_attr_e( 'Enter your email', 'computer-repair-shop' ); ?>" required>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ( 'yes' === $fields['phone'] ) : ?>
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label for="next_service_phone" class="form-label"><?php esc_html_e( 'Phone Number', 'computer-repair-shop' ); ?> *</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-telephone"></i></span>
                                <input type="text" name="phone" id="next_service_phone" class="form-control" placeholder="<?php esc_attr_e( 'Enter your phone number', 'computer-repair-shop' ); ?>" required>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ( 'yes' === $fields['zip'] ) : ?>
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label for="next_service_zip" class="form-label"><?php esc_html_e( 'Zip Code', 'computer-repair-shop' ); ?> *</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-mailbox"></i></span>
                                <input type="text" name="zip" id="next_service_zip" class="form-control" placeholder="<?php esc_attr_e( 'Enter zip code', 'computer-repair-shop' ); ?>" required>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ( 'yes' === $fields['address'] ) : ?>
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label for="next_service_address" class="form-label"><?php esc_html_e( 'Address', 'computer-repair-shop' ); ?> *</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-geo-alt"></i></span>
                                <input type="text" name="address" id="next_service_address" class="form-control" placeholder="<?php esc_attr_e( 'Street address', 'computer-repair-shop' ); ?>" required>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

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
            'matchMode' => function_exists( 'wcrb_next_service_match_mode' ) ? wcrb_next_service_match_mode() : 'AND',
            'i18n'     => array(
                'searching'   => __( 'Searching...', 'computer-repair-shop' ),
                'search'      => __( 'Search', 'computer-repair-shop' ),
                'fill_fields' => __( 'Please fill in both fields.', 'computer-repair-shop' ),
                'error'       => __( 'An error occurred.', 'computer-repair-shop' ),
            ),
        ) );
    }

    /**
     * Which search fields the shop has enabled.
     *
     * Stored as an option so the shop owner decides how a visitor proves who they
     * are: email and/or phone (default), optionally combined with address and zip.
     *
     * @return array
     */
    public function search_fields() {
        if ( function_exists( 'wcrb_next_service_search_fields' ) ) {
            return wcrb_next_service_search_fields();
        }

        $defaults = array(
            'email'   => 'yes',
            'phone'   => 'yes',
            'address' => 'no',
            'zip'     => 'no',
        );

        $saved  = get_option( 'wcrb_next_service_search_fields', array() );
        $saved  = is_array( $saved ) ? $saved : array();
        $fields = array();

        foreach ( $defaults as $key => $default ) {
            $fields[ $key ] = isset( $saved[ $key ] ) ? ( 'yes' === $saved[ $key ] ? 'yes' : 'no' ) : $default;
        }

        if ( ! in_array( 'yes', $fields, true ) ) {
            $fields['email'] = 'yes';
        }

        return $fields;
    }

    /**
     * Whether a raw value looks like an e-mail address or a phone number.
     *
     * @param string $value Visitor input.
     * @return string 'email'|'phone'|''
     */
    private function guess_contact_type( $value ) {
        $value = (string) $value;

        if ( is_email( $value ) ) {
            return 'email';
        }

        // Digits, spaces, +, -, ( ) and dots only.
        if ( preg_match( '/^[0-9+()\-.\s]{6,}$/', $value ) ) {
            return 'phone';
        }

        return '';
    }

    /**
     * Normalise a phone number for comparison (digits only, last 10 kept).
     *
     * @param string $phone Phone number.
     * @return string
     */
    private function normalise_phone( $phone ) {
        $digits = preg_replace( '/\D+/', '', (string) $phone );

        return ( strlen( $digits ) > 10 ) ? substr( $digits, -10 ) : $digits;
    }

    /**
     * Find customers matching the visitor's details.
     *
     * Every enabled field must match (AND). E-mail is compared case-insensitively
     * and phone by its last ten digits, because shops store numbers with varying
     * spacing and country prefixes.
     *
     * @param string[] $wanted  Field names the visitor supplied ('email','phone','address','zip').
     * @param string   $email   E-mail address.
     * @param string   $phone   Phone number.
     * @param string   $address Street address.
     * @param string   $zip     Zip / postcode.
     * @return int[] Customer user IDs.
     */
    private function find_customers( $wanted, $email, $phone, $address, $zip ) {
        global $wpdb;

        $mode = function_exists( 'wcrb_next_service_match_mode' ) ? wcrb_next_service_match_mode() : 'AND';

        $clauses = array();
        $params  = array();

        if ( in_array( 'email', $wanted, true ) ) {
            /*
             * Never build a "= ''" comparison: accounts without an e-mail address
             * would all match at once. Require a real address instead.
             */
            if ( '' === $email || ! is_email( $email ) ) {
                $clauses[] = '1=0';
            } else {
                $clauses[] = 'LOWER(user_email) = %s';
                $params[]  = strtolower( $email );
            }
        }

        /*
         * Address / zip live in user meta. Adding them as EXISTS sub-queries keeps
         * the result a plain list of user IDs without joining usermeta (which would
         * multiply rows).
         */
        if ( in_array( 'zip', $wanted, true ) ) {
            if ( '' === $zip ) {
                $clauses[] = '1=0';
            } else {
                $clauses[] = "EXISTS ( SELECT 1 FROM {$wpdb->usermeta} um_zip
                                    WHERE um_zip.user_id = {$wpdb->users}.ID
                                      AND um_zip.meta_key IN ( 'billing_postcode', 'shipping_postcode' )
                                      AND um_zip.meta_value = %s )";
                $params[] = $zip;
            }
        }

        if ( in_array( 'address', $wanted, true ) ) {
            if ( '' === $address ) {
                $clauses[] = '1=0';
            } else {
                $clauses[] = "EXISTS ( SELECT 1 FROM {$wpdb->usermeta} um_addr
                                    WHERE um_addr.user_id = {$wpdb->users}.ID
                                      AND um_addr.meta_key IN ( 'billing_address_1', 'shipping_address_1' )
                                      AND um_addr.meta_value = %s )";
                $params[] = $address;
            }
        }

        /*
         * Phone is matched in PHP: stored numbers vary in spacing and prefix, so a
         * prepared SQL comparison would miss legitimate matches. In OR mode its
         * matches are unioned with the SQL results below.
         */
        $phone_clause_added = false;
        $wanted_phone       = '';

        if ( in_array( 'phone', $wanted, true ) ) {
            $wanted_phone = $this->normalise_phone( $phone );

            if ( '' === $wanted_phone ) {
                $clauses[] = '1=0';
            }
        }

        $glue  = ( 'OR' === $mode ) ? ' OR ' : ' AND ';
        $query = "SELECT ID FROM {$wpdb->users} WHERE 1=1";

        if ( ! empty( $clauses ) ) {
            $query .= ' AND ( ' . implode( $glue, $clauses ) . ' )';
        }

        $query .= ' LIMIT 200';

        if ( ! empty( $params ) ) {
            /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
            $query = $wpdb->prepare( $query, $params );
        }

        $user_ids = array_map( 'intval', (array) $wpdb->get_col( $query ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared

        // Phone matching runs over a wider candidate set so OR mode can union it.
        if ( in_array( 'phone', $wanted, true ) && '' !== $wanted_phone ) {
            $candidates = ( 'OR' === $mode )
                ? array_map( 'intval', (array) $wpdb->get_col( "SELECT ID FROM {$wpdb->users} LIMIT 500" ) ) // phpcs:ignore WordPress.DB.DirectDatabaseQuery
                : $user_ids;

            $phone_matched = array();

            foreach ( $candidates as $uid ) {
                $numbers = array(
                    get_user_meta( $uid, 'billing_phone', true ),
                    get_user_meta( $uid, 'shipping_phone', true ),
                    ( function_exists( 'wcrb_get_customer_phone' ) ) ? wcrb_get_customer_phone( $uid ) : '',
                );

                foreach ( $numbers as $number ) {
                    if ( '' !== $number && $this->normalise_phone( $number ) === $wanted_phone ) {
                        $phone_matched[] = $uid;
                        break;
                    }
                }
            }

            if ( 'OR' === $mode ) {
                $user_ids = array_merge( $user_ids, $phone_matched );
            } else {
                $user_ids = array_values( array_intersect( $user_ids, $phone_matched ) );
            }
        }

        return array_values( array_unique( $user_ids ) );
    }

    /**
     * Find customers by zip and address (legacy helper, kept for compatibility).
     *
     * @param string $zip     Zip/postcode.
     * @param string $address Street address.
     * @return array Customer user IDs.
    /**
     * AJAX search handler.
     */
    public function ajax_search() {
        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'wcrb_next_service_nonce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Security check failed.', 'computer-repair-shop' ) ) );
        }

        /*
         * Rate limit: this endpoint reveals whether an e-mail/phone belongs to a
         * customer, so guessing attempts must cost something.
         */
        if ( function_exists( 'wcrb_rate_limit_allow' ) && ! wcrb_rate_limit_allow( 'wcrb_next_service_search', 20, 300 ) ) {
            wp_send_json_error( array( 'message' => __( 'Too many searches. Please wait a few minutes and try again.', 'computer-repair-shop' ) ) );
        }

        $fields = $this->search_fields();

        $email   = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
        $phone   = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
        $address = isset( $_POST['address'] ) ? sanitize_text_field( wp_unslash( $_POST['address'] ) ) : '';
        $zip     = isset( $_POST['zip'] ) ? sanitize_text_field( wp_unslash( $_POST['zip'] ) ) : '';

        $mode = function_exists( 'wcrb_next_service_match_mode' ) ? wcrb_next_service_match_mode() : 'AND';

        $enabled = array();
        if ( 'yes' === $fields['email'] )   { $enabled[] = 'email'; }
        if ( 'yes' === $fields['phone'] )   { $enabled[] = 'phone'; }
        if ( 'yes' === $fields['address'] ) { $enabled[] = 'address'; }
        if ( 'yes' === $fields['zip'] )     { $enabled[] = 'zip'; }

        $wanted = array();
        if ( 'yes' === $fields['email'] && '' !== $email ) {
            $wanted[] = 'email';
        }
        if ( 'yes' === $fields['phone'] && '' !== $phone ) {
            $wanted[] = 'phone';
        }
        if ( 'yes' === $fields['address'] && '' !== $address ) {
            $wanted[] = 'address';
        }
        if ( 'yes' === $fields['zip'] && '' !== $zip ) {
            $wanted[] = 'zip';
        }

        if ( empty( $wanted ) ) {
            wp_send_json_error( array( 'message' => __( 'Please fill in the search fields.', 'computer-repair-shop' ) ) );
        }

        /*
         * AND mode needs every enabled field, otherwise a visitor could drop one
         * and weaken the check. OR mode accepts whatever was supplied.
         */
        if ( 'AND' === $mode ) {
            $missing = array_diff( $enabled, $wanted );

            if ( ! empty( $missing ) ) {
                wp_send_json_error( array( 'message' => __( 'Please fill in all of the search fields.', 'computer-repair-shop' ) ) );
            }
        }

        $customers = $this->find_customers( $wanted, $email, $phone, $address, $zip );

        if ( empty( $customers ) ) {
            wp_send_json_error( array( 'message' => __( 'No matching customer found for the details you entered.', 'computer-repair-shop' ) ) );
        }

        $device_plural = $this->device_label_plural();
        $html          = '<p><strong>' . esc_html( sprintf( /* translators: %s: plural device label from Settings (lowercase) */ __( 'We have found the following %s for your details:', 'computer-repair-shop' ), strtolower( $device_plural ) ) ) . '</strong></p>';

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
            $html .= '<h5 class="mt-4">' . sprintf( /* translators: %s: customer name */ esc_html__( 'Customer: %s', 'computer-repair-shop' ), esc_html( $customer_name ) ) . '</h5>';
            $html .= $this->render_jobs_table( $filtered_jobs );
            $found = true;
        }

        if ( ! $found ) {
            wp_send_json_error( array( 'message' => sprintf( /* translators: %s: next service date label from Settings */ __( 'No upcoming %s found for these details in the next year.', 'computer-repair-shop' ), $this->next_service_label( 'none' ) ) ) );
        } else {
            wp_send_json_success( array( 'html' => $html ) );
        }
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
            <th>' . esc_html( sprintf( /* translators: %s: device label from Settings */ __( '%s Name', 'computer-repair-shop' ), $device_label ) ) . '</th>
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
    /**
     * "Next service tags" button for the job action area.
     *
     * The button is always rendered while the feature is enabled. Any reason the
     * tags cannot be printed is explained on the print page it opens, so the job
     * screen stays clean.
     *
     * @param string $content Existing buttons.
     * @param int    $job_id  Job / estimate ID.
     * @return string
     */
    public function jobs_action_button( $content, $job_id ) {
        $job_id = intval( $job_id );
        if ( empty( $job_id ) ) {
            return $content;
        }

        // Only hidden when the shop turned the whole feature off.
        if ( 'on' === get_option( 'wcrb_disable_next_service_tab' ) ) {
            return $content;
        }

        $my_account_page_id = get_option( 'wc_rb_my_account_page_id' );
        $my_account_url     = $my_account_page_id ? get_permalink( $my_account_page_id ) : home_url();

        /*
         * Always link to the print page and let it work out what to show. Passing
         * the job means the page can explain a missing customer, a missing date or
         * missing address details instead of printing a blank tag.
         */
        $tag_url = add_query_arg(
            array(
                'rbtemplate'    => 'nextcleandate',
                'screen'        => 'print-screen',
                'data-security' => wp_create_nonce( 'wcrb_nonce_printscreen' ),
                'job_id'        => $job_id,
            ),
            $my_account_url
        );

        $content .= '<a style="color:#FFF;width:100%;margin-bottom:15px;" class="button button-primary button-large" target="_blank" href="' . esc_url( $tag_url ) . '">'
                  . esc_html( sprintf( /* translators: %s: next service date label from Settings */ __( '%s Tags', 'computer-repair-shop' ), $this->next_service_label( 'first' ) ) )
                  . '</a>';

        return $content;
    }

    /**
     * Settings menu item for the search-field configuration.
     */
    public function add_settings_menu_item() {
        $menu_output  = '<li class="tabs-title" role="presentation">';
        $menu_output .= '<a href="#wcrb_next_service_search" role="tab" aria-controls="wcrb_next_service_search" aria-selected="true" id="wcrb_next_service_search-label">';
        $menu_output .= '<h2>' . esc_html__( 'Search', 'computer-repair-shop' ) . ' ' . esc_html( $this->device_label_plural() ) . '</h2>';
        $menu_output .= '</a>';
        $menu_output .= '</li>';

        echo wp_kses( $menu_output, wc_return_allowed_tags() );
    }

    /**
     * Settings body: choose which fields the public search asks for.
     */
    public function add_settings_body() {
        $fields = $this->search_fields();

        $setting_body  = '<div class="tabs-panel team-wrap" id="wcrb_next_service_search" role="tabpanel" aria-hidden="true" aria-labelledby="wcrb_next_service_search-label">';
        $setting_body .= '<div class="wc-rb-manage-devices">';
        $setting_body .= '<h2>' . esc_html__( 'Search Fields', 'computer-repair-shop' ) . '</h2>';
        $setting_body .= '<p>' . esc_html( sprintf(
/* translators: %s: next service date label from Settings */ __( 'Choose which details a visitor must enter on the sign-in screen to see their upcoming %s. At least one of email or phone must stay enabled.', 'computer-repair-shop' ),
            $this->next_service_label( 'none' )
        ) ) . '</p>';

        $setting_body .= '<div class="wcrb_next_service_search_msg"></div>';
        $setting_body .= '<form data-async data-abide class="needs-validation" novalidate method="post" data-success-class=".wcrb_next_service_search_msg">';
        $setting_body .= '<input type="hidden" name="form_action" value="wcrb_save_next_service_search_settings" />';
        $setting_body .= wp_nonce_field( 'wcrb_next_service_search_nonce', 'wcrb_next_service_search_nonce_field', true, false );

        $setting_body .= '<table class="form-table border"><tbody>';

        $options = array(
            'email'   => __( 'Email', 'computer-repair-shop' ),
            'phone'   => __( 'Phone number', 'computer-repair-shop' ),
            'address' => __( 'Street address', 'computer-repair-shop' ),
            'zip'     => __( 'Zip code', 'computer-repair-shop' ),
        );

        foreach ( $options as $key => $label ) {
            $checked = ( 'yes' === $fields[ $key ] ) ? 'checked="checked"' : '';

            $setting_body .= '<tr>';
            $setting_body .= '<th scope="row"><label for="wcrb_ns_' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label></th>';
            $setting_body .= '<td><input type="checkbox" name="wcrb_ns_' . esc_attr( $key ) . '" id="wcrb_ns_' . esc_attr( $key ) . '" value="yes" ' . $checked . ' />';
            $setting_body .= '<label for="wcrb_ns_' . esc_attr( $key ) . '">' . esc_html( sprintf(/* translators: %s: customer detail label (e.g. "email") */ __( 'Ask for %s', 'computer-repair-shop' ), strtolower( $label ) ) ) . '</label>';
            $setting_body .= '</td>';
            $setting_body .= '</tr>';
        }

        $setting_body .= '</tbody></table>';
        $setting_body .= '<button type="submit" class="button button-primary">' . esc_html__( 'Update Options', 'computer-repair-shop' ) . '</button>';
        $setting_body .= '</form>';
        $setting_body .= '</div><!-- wc rb /-->';
        $setting_body .= '</div><!-- Tabs Panel /-->';

        echo wp_kses( $setting_body, wc_return_allowed_tags() );
    }

    /**
     * Persist the search-field settings.
     */
    public function save_search_settings() {
        if ( ! isset( $_POST['wcrb_next_service_search_nonce_field'] )
            || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wcrb_next_service_search_nonce_field'] ) ), 'wcrb_next_service_search_nonce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Security check failed.', 'computer-repair-shop' ) ) );
        }

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'You do not have permission.', 'computer-repair-shop' ) ) );
        }

        $fields = array();

        foreach ( array( 'email', 'phone', 'address', 'zip' ) as $key ) {
            $fields[ $key ] = ( isset( $_POST[ 'wcrb_ns_' . $key ] ) && 'yes' === $_POST[ 'wcrb_ns_' . $key ] ) ? 'yes' : 'no';
        }

        // Refuse a configuration that leaves nothing to search by.
        if ( 'yes' !== $fields['email'] && 'yes' !== $fields['phone'] && 'yes' !== $fields['address'] && 'yes' !== $fields['zip'] ) {
            wp_send_json_error( array( 'message' => __( 'Please enable at least one search field.', 'computer-repair-shop' ) ) );
        }

        update_option( 'wcrb_next_service_search_fields', $fields );

        wp_send_json_success( array( 'message' => __( 'Settings saved.', 'computer-repair-shop' ) ) );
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
            /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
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
