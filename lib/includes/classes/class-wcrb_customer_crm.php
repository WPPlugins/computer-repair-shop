<?php
/**
 * Customer CRM
 * Front-end "Customers" screen (master/detail) for administrators / store managers.
 *
 * @package computer-repair-shop
 */

defined( 'ABSPATH' ) || exit;

class WCRB_CUSTOMER_CRM {

    private static $instance = null;

    private $notes_table = '';
    private $per_page    = 100;

    public static function getInstance() {
        if ( self::$instance === null ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct() {
        global $wpdb;

        $this->notes_table = $wpdb->prefix . 'wc_cr_customer_notes';

        add_action( 'wp_ajax_wcrb_customers_load_more', array( $this, 'ajax_load_more' ) );
        add_action( 'wp_ajax_wcrb_get_customer_detail', array( $this, 'ajax_get_customer_detail' ) );
        add_action( 'wp_ajax_wcrb_add_customer_note', array( $this, 'ajax_add_customer_note' ) );
        add_action( 'wp_ajax_wcrb_save_customer', array( $this, 'ajax_save_customer' ) );
        add_action( 'wp_ajax_wcrb_add_customer', array( $this, 'ajax_add_customer' ) );
    }

    /**
     * Note categories (also used as quick-fill presets when adding a note).
     *
     * @return array<string,string>
     */
    public function get_note_categories() {
        return array(
            'general'            => esc_html__( 'General', 'computer-repair-shop' ),
            'call_client'        => esc_html__( 'Call to client', 'computer-repair-shop' ),
            'message_client'     => esc_html__( 'Message to client', 'computer-repair-shop' ),
            'meeting_client'     => esc_html__( 'Meeting with client', 'computer-repair-shop' ),
            'follow_up'          => esc_html__( 'Follow-up', 'computer-repair-shop' ),
            'quote_sent'         => esc_html__( 'Quote / estimate sent', 'computer-repair-shop' ),
            'awaiting_approval'  => esc_html__( 'Awaiting customer approval', 'computer-repair-shop' ),
            'payment_reminder'   => esc_html__( 'Payment reminder', 'computer-repair-shop' ),
            'parts_ordered'      => esc_html__( 'Parts ordered', 'computer-repair-shop' ),
            'repair_delayed'     => esc_html__( 'Repair delayed', 'computer-repair-shop' ),
            'ready_for_pickup'   => esc_html__( 'Ready for pickup', 'computer-repair-shop' ),
            'warranty_follow_up' => esc_html__( 'Warranty follow-up', 'computer-repair-shop' ),
            'complaint_received' => esc_html__( 'Complaint received', 'computer-repair-shop' ),
        );
    }

    /**
     * Normalise a stored note category to a known key.
     *
     * @param string $category Stored value.
     * @return string
     */
    private function normalize_note_category( $category ) {
        $category = is_string( $category ) ? strtolower( trim( $category ) ) : '';

        if ( $category === '' || $category === 'private' || $category === 'public' ) {
            return 'general';
        }

        $categories = $this->get_note_categories();
        return isset( $categories[ $category ] ) ? $category : 'general';
    }

    /**
     * Human label for a stored note category.
     *
     * @param string $category Stored value.
     * @return string
     */
    private function get_note_category_label( $category ) {
        $category   = $this->normalize_note_category( $category );
        $categories = $this->get_note_categories();
        return isset( $categories[ $category ] ) ? $categories[ $category ] : $categories['general'];
    }

    /**
     * The text used to pre-fill the note textarea for a preset.
     *
     * @param string $key Preset key.
     * @return string
     */
    private function get_note_preset_text( $key ) {
        $texts = array(
            'call_client'        => esc_html__( 'Called the client: ', 'computer-repair-shop' ),
            'message_client'     => esc_html__( 'Messaged the client: ', 'computer-repair-shop' ),
            'meeting_client'     => esc_html__( 'Met with the client: ', 'computer-repair-shop' ),
            'follow_up'          => esc_html__( 'Follow-up: ', 'computer-repair-shop' ),
            'quote_sent'         => esc_html__( 'Quote / estimate sent: ', 'computer-repair-shop' ),
            'awaiting_approval'  => esc_html__( 'Awaiting customer approval: ', 'computer-repair-shop' ),
            'payment_reminder'   => esc_html__( 'Payment reminder sent: ', 'computer-repair-shop' ),
            'parts_ordered'      => esc_html__( 'Parts ordered: ', 'computer-repair-shop' ),
            'repair_delayed'     => esc_html__( 'Repair delayed: ', 'computer-repair-shop' ),
            'ready_for_pickup'   => esc_html__( 'Ready for pickup: ', 'computer-repair-shop' ),
            'warranty_follow_up' => esc_html__( 'Warranty follow-up: ', 'computer-repair-shop' ),
            'complaint_received' => esc_html__( 'Complaint received: ', 'computer-repair-shop' ),
        );
        return isset( $texts[ $key ] ) ? $texts[ $key ] : '';
    }

    /**
     * Verify a CRM AJAX request: login, nonce, role and (optionally) Pro licence.
     */
    private function verify_request( $require_pro = false ) {
        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => esc_html__( 'You are not logged in.', 'computer-repair-shop' ) ) );
        }

        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'wcrb_customer_crm_nonce' ) ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Security verification failed.', 'computer-repair-shop' ) ) );
        }

        $user = wp_get_current_user();
        if ( ! array_intersect( (array) $user->roles, array( 'administrator', 'store_manager' ) ) ) {
            wp_send_json_error( array( 'message' => esc_html__( 'You do not have permission to manage customers.', 'computer-repair-shop' ) ) );
        }

        if ( $require_pro && ! wc_rs_license_state() ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Pro feature! Plugin activation required.', 'computer-repair-shop' ) ) );
        }

        return $user;
    }

    /**
     * Run a prepared query, supporting WP versions where prepare() args are not variadic.
     */
    private function prepared( $query, $args ) {
        global $wpdb;
        if ( empty( $args ) ) {
            return $query;
        }
        return call_user_func_array( array( $wpdb, 'prepare' ), array_merge( array( $query ), $args ) );
    }

    /**
     * Validate that the given ID belongs to a customer user.
     */
    private function is_customer( $user_id ) {
        $user = get_user_by( 'id', $user_id );
        if ( ! $user ) {
            return false;
        }
        return in_array( 'customer', (array) $user->roles, true );
    }

    // ---------------------------------------------------------------------
    // Query helpers
    // ---------------------------------------------------------------------

    /**
     * Build the shared join/where for the customer list query.
     */
    private function build_customers_query( $search = '' ) {
        global $wpdb;

        // The capabilities meta holds a serialized role array, e.g. a:1:{s:8:"customer";b:1;}.
        // Keep the wildcards in the *value* (not the query) so wpdb::prepare() is safe.
        $cap_like = '%"customer";%';

        $from = "FROM {$wpdb->users} u
            INNER JOIN {$wpdb->usermeta} cap ON cap.user_id = u.ID
                AND cap.meta_key = '{$wpdb->prefix}capabilities'
                AND cap.meta_value LIKE %s
            LEFT JOIN {$wpdb->usermeta} ln ON ln.user_id = u.ID AND ln.meta_key = 'billing_last_name'
            LEFT JOIN {$wpdb->usermeta} fn ON fn.user_id = u.ID AND fn.meta_key = 'billing_first_name'
            LEFT JOIN {$wpdb->usermeta} co ON co.user_id = u.ID AND co.meta_key = 'billing_company'
            LEFT JOIN {$wpdb->usermeta} ph ON ph.user_id = u.ID AND ph.meta_key = 'billing_phone'
            LEFT JOIN {$wpdb->usermeta} tx ON tx.user_id = u.ID AND tx.meta_key = 'billing_tax'";

        $where  = '';
        $params = array( $cap_like );

        $search = trim( (string) $search );
        if ( $search !== '' ) {
            $like  = '%' . $wpdb->esc_like( $search ) . '%';
            $where = "WHERE (
                        u.display_name LIKE %s OR u.user_email LIKE %s
                        OR ln.meta_value LIKE %s OR fn.meta_value LIKE %s
                        OR co.meta_value LIKE %s OR ph.meta_value LIKE %s
                        OR tx.meta_value LIKE %s
                      )";
            $params = array_merge( $params, array( $like, $like, $like, $like, $like, $like, $like ) );
        }

        return array( $from, $where, $params );
    }

    /**
     * Fetch a batch of customers ordered by last name, fallback first name, fallback display name.
     */
    public function get_customers_batch( $offset = 0, $limit = 100, $search = '' ) {
        global $wpdb;

        list( $from, $where, $params ) = $this->build_customers_query( $search );

        $offset = max( 0, intval( $offset ) );
        $limit  = max( 1, intval( $limit ) );

        $select = "SELECT u.ID, u.display_name, u.user_email,
                          ln.meta_value AS last_name,
                          fn.meta_value AS first_name,
                          co.meta_value AS company,
                          ph.meta_value AS phone,
                          tx.meta_value AS tax
                   {$from} {$where}
                   ORDER BY COALESCE(NULLIF(ln.meta_value,''), NULLIF(fn.meta_value,''), u.display_name) ASC, u.ID ASC
                   LIMIT %d OFFSET %d";

        /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
        $rows = $wpdb->get_results( $this->prepared( $select, array_merge( $params, array( $limit, $offset ) ) ), ARRAY_A );

        $count_query = "SELECT COUNT(DISTINCT u.ID) {$from} {$where}";
        /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
        $total       = (int) $wpdb->get_var( $this->prepared( $count_query, $params ) );

        return array(
            'rows'  => ! empty( $rows ) ? $rows : array(),
            'total' => $total,
        );
    }

    /**
     * Job counts for a set of customer IDs (single query).
     */
    private function get_job_counts( $ids ) {
        global $wpdb;

        $ids = array_values( array_filter( array_map( 'intval', (array) $ids ) ) );
        if ( empty( $ids ) ) {
            return array();
        }

        $placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );

        $sql = "SELECT pm.meta_value AS cid, COUNT(*) AS c
                FROM {$wpdb->postmeta} pm
                INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
                WHERE pm.meta_key = '_customer'
                  AND pm.meta_value IN ({$placeholders})
                  AND p.post_type = 'rep_jobs'
                  AND p.post_status NOT IN ('trash','auto-draft')
                GROUP BY pm.meta_value";

        $out = array();
        /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
        foreach ( (array) $wpdb->get_results( $this->prepared( $sql, $ids ) ) as $row ) {
            $out[ intval( $row->cid ) ] = intval( $row->c );
        }
        return $out;
    }

    /**
     * Initial data for the server-rendered first list batch.
     */
    public function get_initial_customers_data() {
        $batch  = $this->get_customers_batch( 0, $this->per_page, '' );
        $counts = $this->get_job_counts( wp_list_pluck( $batch['rows'], 'ID' ) );

        return array(
            'html'   => $this->render_customer_items( $batch['rows'], $counts ),
            'total'  => $batch['total'],
            'loaded' => count( $batch['rows'] ),
        );
    }

    // ---------------------------------------------------------------------
    // Rendering helpers
    // ---------------------------------------------------------------------

    private function letter_for( $string ) {
        $string = trim( wp_strip_all_tags( (string) $string ) );
        if ( $string === '' ) {
            return '#';
        }
        $first = function_exists( 'mb_substr' ) ? mb_substr( $string, 0, 1, 'UTF-8' ) : substr( $string, 0, 1 );
        if ( preg_match( '/[A-Za-z]/', $first ) ) {
            return strtoupper( $first );
        }
        return '#';
    }

    public function get_customer_display_name( $user ) {
        if ( is_numeric( $user ) ) {
            $user = get_user_by( 'id', $user );
        }
        if ( ! $user ) {
            return '';
        }

        $first = get_user_meta( $user->ID, 'billing_first_name', true );
        $last  = get_user_meta( $user->ID, 'billing_last_name', true );

        if ( $first === '' && $last === '' ) {
            $first = get_user_meta( $user->ID, 'first_name', true );
            $last  = get_user_meta( $user->ID, 'last_name', true );
        }

        $name = trim( $first . ' ' . $last );
        if ( $name === '' ) {
            $name = $user->display_name;
        }
        return $name;
    }

    /**
     * Render the list items (letters are added by JS so they survive "load more").
     */
    private function render_customer_items( $rows, $counts ) {
        $html = '';

        foreach ( $rows as $row ) {
            $id   = intval( $row['ID'] );
            $name = trim( (string) $row['first_name'] . ' ' . (string) $row['last_name'] );
            if ( $name === '' ) {
                $name = ! empty( $row['display_name'] ) ? $row['display_name'] : ( '#' . $id );
            }

            $sort_str = trim( (string) $row['last_name'] );
            if ( $sort_str === '' ) {
                $sort_str = trim( (string) $row['first_name'] );
            }
            if ( $sort_str === '' ) {
                $sort_str = $row['display_name'];
            }
            $letter = $this->letter_for( $sort_str );

            $meta_parts = array();
            if ( ! empty( $row['company'] ) ) {
                $meta_parts[] = $row['company'];
            }
            $jobs = isset( $counts[ $id ] ) ? intval( $counts[ $id ] ) : 0;
            if ( $jobs > 0 ) {
                $meta_parts[] = sprintf(
                    /* translators: %d: number of jobs */
                    _n( '%d job', '%d jobs', $jobs, 'computer-repair-shop' ),
                    $jobs
                );
            }
            if ( ! empty( $row['phone'] ) ) {
                $meta_parts[] = $row['phone'];
            }

            $html .= '<a href="#" class="wcrb-customer-item" data-customer-id="' . esc_attr( $id ) . '" data-letter="' . esc_attr( $letter ) . '">';
            $html .= '<span class="wcrb-customer-avatar">' . esc_html( $this->get_initials( $name ) ) . '</span>';
            $html .= '<span class="wcrb-customer-info">';
            $html .= '<span class="wcrb-customer-item-name">' . esc_html( $name ) . '</span>';
            if ( ! empty( $meta_parts ) ) {
                $html .= '<span class="wcrb-customer-item-meta">' . esc_html( implode( ' · ', $meta_parts ) ) . '</span>';
            }
            $html .= '</span>';
            $html .= '</a>';
        }

        return $html;
    }

    /**
     * Build up to two initials from a display name.
     */
    private function get_initials( $name ) {
        $name = trim( wp_strip_all_tags( (string) $name ) );
        if ( $name === '' ) {
            return '?';
        }

        $parts    = preg_split( '/\s+/', $name );
        $initials = '';
        foreach ( $parts as $part ) {
            if ( $part === '' ) {
                continue;
            }
            $initials .= function_exists( 'mb_substr' ) ? mb_substr( $part, 0, 1, 'UTF-8' ) : substr( $part, 0, 1 );
            if ( strlen( $initials ) >= 2 ) {
                break;
            }
        }

        return $initials !== '' ? $initials : '?';
    }

    /**
     * Customers with the most jobs (repairs).
     */
    public function get_top_customers_stats( $limit = 8 ) {
        global $wpdb;

        $limit = max( 1, intval( $limit ) );

        $sql = "SELECT pm.meta_value AS customer_id, COUNT(*) AS job_count
                FROM {$wpdb->postmeta} pm
                INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
                WHERE pm.meta_key = '_customer'
                  AND p.post_type = 'rep_jobs'
                  AND p.post_status NOT IN ('trash','auto-draft')
                  AND pm.meta_value > 0
                GROUP BY pm.meta_value
                ORDER BY job_count DESC
                LIMIT %d";

        /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
        $rows = $wpdb->get_results( $this->prepared( $sql, array( $limit ) ), ARRAY_A );
        if ( empty( $rows ) ) {
            return array();
        }

        $stats = array();
        foreach ( $rows as $row ) {
            $cid  = intval( $row['customer_id'] );
            $user = get_user_by( 'id', $cid );
            if ( ! $user || ! in_array( 'customer', (array) $user->roles, true ) ) {
                continue;
            }
            $stats[] = array(
                'customer_id' => $cid,
                'name'        => $this->get_customer_display_name( $user ),
                'email'       => $user->user_email,
                'count'       => intval( $row['job_count'] ),
            );
        }

        return $stats;
    }

    /**
     * Aggregate stats for a single customer (spending, jobs, estimates, etc.).
     *
     * @param int $customer_id Customer user ID.
     * @return array
     */
    public function get_customer_stats( $customer_id ) {
        global $wpdb;

        $customer_id = intval( $customer_id );

        // The Customer tab asks for these twice (jobs + insights); compute once.
        static $stats_cache = array();
        if ( isset( $stats_cache[ $customer_id ] ) ) {
            return $stats_cache[ $customer_id ];
        }

        $user = get_user_by( 'id', $customer_id );

        $jobs = get_posts( array(
            'post_type'      => 'rep_jobs',
            'post_status'    => 'any',
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'no_found_rows'  => true,
            'meta_key'       => '_customer',
            'meta_value'     => $customer_id,
        ) );

        $estimates = get_posts( array(
            'post_type'      => 'rep_estimates',
            'post_status'    => 'any',
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'no_found_rows'  => true,
            'meta_key'       => '_customer',
            'meta_value'     => $customer_id,
        ) );

        $stats = array(
            'total_spending'     => 0,
            'total_jobs'         => count( $jobs ),
            'total_estimates'    => count( $estimates ),
            'outstanding'        => 0,
            'reviews_count'      => 0,
            'reviews_average'    => 0,
            'devices_count'      => 0,
            'appointments_count' => 0,
            'last_job_date'      => '',
            'next_service_date'  => '',
            'member_since'       => ( $user && ! empty( $user->user_registered ) ) ? $user->user_registered : '',
        );

        // Everything below works off these two ID lists. When the customer has no
        // jobs or estimates there is nothing to aggregate, so stop early.
        if ( empty( $jobs ) && empty( $estimates ) ) {
            return $stats_cache[ $customer_id ] = $stats;
        }

        $order_ids = array_values( array_filter( array_map( 'intval', array_merge( $jobs, $estimates ) ) ) );

        // Total spending = payments received across the customer's jobs/estimates.
        if ( ! empty( $order_ids ) ) {
            $placeholders   = implode( ',', array_fill( 0, count( $order_ids ), '%d' ) );
            $payments_table = $wpdb->prefix . 'wc_cr_payments';
            $spending       = $wpdb->get_var(
                /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
                $this->prepared(
                    "SELECT COALESCE(SUM(amount), 0) FROM {$payments_table}
                     WHERE order_id IN ({$placeholders}) AND ( discount = 0 OR discount IS NULL )",
                    /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
                    $order_ids
                )
            );
            $stats['total_spending'] = (float) $spending;
        }

        // Outstanding balance across jobs.
        //
        // This used to call wc_order_grand_total() per job, which re-read every
        // line item of every order the customer ever had just to show a sidebar
        // figure. Billed amounts now come from one aggregate over the same line
        // items, mirroring the exclusive/inclusive rules in
        // wcrb_calculate_order_totals(): qty * price, plus tax when exclusive.
        if ( ! empty( $jobs ) ) {
            $job_ids      = array_map( 'intval', $jobs );
            $placeholders = implode( ',', array_fill( 0, count( $job_ids ), '%d' ) );

            $payments_table = $wpdb->prefix . 'wc_cr_payments';
            $received       = (float) $wpdb->get_var(
                /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
                $this->prepared(
                    "SELECT COALESCE(SUM(amount), 0) FROM {$payments_table}
                     WHERE order_id IN ({$placeholders})
                       AND status = 'active'
                       AND NOT (method = 'woocommerce' AND payment_status = 'pending')",
                    /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
                    $job_ids
                )
            );

            $items_table = $wpdb->prefix . 'wc_cr_order_items';
            $meta_table  = $wpdb->prefix . 'wc_cr_order_itemmeta';

            $item_rows = $wpdb->get_results(
                /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
                $this->prepared(
                    "SELECT order_item_id, order_id, order_item_type FROM {$items_table}
                     WHERE order_id IN ({$placeholders})",
                    /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
                    $job_ids
                )
            );

            $billed = 0.0;
            if ( ! empty( $item_rows ) ) {
                $item_ids = array_map( 'intval', wp_list_pluck( $item_rows, 'order_item_id' ) );
                $item_ph  = implode( ',', array_fill( 0, count( $item_ids ), '%d' ) );

                $meta_rows = $wpdb->get_results(
                    /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
                    $this->prepared(
                        "SELECT order_item_id, meta_key, meta_value FROM {$meta_table}
                         WHERE order_item_id IN ({$item_ph})
                           AND meta_key REGEXP '^wc_(part|product|service|extra)_(qty|price|tax)$'",
                        /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
                        $item_ids
                    )
                );

                $item_meta = array();
                foreach ( (array) $meta_rows as $m ) {
                    $item_meta[ (int) $m->order_item_id ][ $m->meta_key ] = $m->meta_value;
                }

                // Prices incl./excl. is stored per order.
                $modes = array();
                foreach ( $job_ids as $jid ) {
                    $modes[ $jid ] = get_post_meta( $jid, '_wc_prices_inclu_exclu', true ) ?: 'exclusive';
                }

                foreach ( $item_rows as $item ) {
                    $type  = rtrim( $item->order_item_type, 's' );
                    $meta  = isset( $item_meta[ (int) $item->order_item_id ] ) ? $item_meta[ (int) $item->order_item_id ] : array();
                    $qty   = isset( $meta[ 'wc_' . $type . '_qty' ] ) ? (float) $meta[ 'wc_' . $type . '_qty' ] : 0;
                    $price = isset( $meta[ 'wc_' . $type . '_price' ] ) ? (float) $meta[ 'wc_' . $type . '_price' ] : 0;
                    $tax   = isset( $meta[ 'wc_' . $type . '_tax' ] ) ? (float) $meta[ 'wc_' . $type . '_tax' ] : 0;

                    $row_total = $qty * $price;

                    if ( 'inclusive' === $modes[ (int) $item->order_id ] ) {
                        $billed += $row_total;
                    } else {
                        $billed += $row_total + ( $row_total / 100 ) * $tax;
                    }
                }
            }

            $stats['outstanding'] = max( 0, round( $billed, 3 ) - $received );
        }

        // Reviews (linked to the customer's jobs).
        if ( ! empty( $jobs ) ) {
            $review_ids = get_posts( array(
                'post_type'      => 'rep_reviews',
                'post_status'    => 'any',
                'posts_per_page' => -1,
                'fields'         => 'ids',
                'no_found_rows'  => true,
                'meta_query'     => array(
                    array(
                        'key'     => '_job_id',
                        'value'   => $jobs,
                        'compare' => 'IN',
                    ),
                ),
            ) );

            if ( ! empty( $review_ids ) ) {
                update_meta_cache( 'post', $review_ids );

                $rating_sum = 0;
                $rating_cnt = 0;
                foreach ( $review_ids as $review_id ) {
                    $rating = (float) get_post_meta( $review_id, '_review_rating', true );
                    if ( $rating > 0 ) {
                        $rating_sum += $rating;
                        $rating_cnt++;
                    }
                }
                $stats['reviews_count']   = count( $review_ids );
                $stats['reviews_average'] = ( $rating_cnt > 0 ) ? round( $rating_sum / $rating_cnt, 1 ) : 0;
            }
        }

        // Devices registered to the customer.
        $devices_table = $wpdb->prefix . 'wc_cr_customer_devices';
        $stats['devices_count'] = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$devices_table} WHERE customer_id = %d",
            $customer_id
        ) );

        // Appointments.
        $appointments_table = $wpdb->prefix . 'wc_cr_appointments';
        $stats['appointments_count'] = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$appointments_table} WHERE customer_id = %d",
            $customer_id
        ) );

        // Most recent job date + soonest upcoming next service.
        if ( ! empty( $jobs ) ) {
            $job_ids = array_map( 'intval', $jobs );
            update_meta_cache( 'post', $job_ids );

            $last = $wpdb->get_var(
                /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
                $this->prepared(
                    "SELECT MAX(post_date) FROM {$wpdb->posts} WHERE ID IN (" . implode( ',', array_fill( 0, count( $job_ids ), '%d' ) ) . ")",
                    /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
                    $job_ids
                )
            );
            if ( $last ) {
                $stats['last_job_date'] = $last;
            }

            // Only upcoming dates matter; compare as strings once normalised.
            $today = current_time( 'Y-m-d' );
            foreach ( $job_ids as $job_id ) {
                $next_service = get_post_meta( $job_id, '_next_service_date', true );
                if ( empty( $next_service ) || substr( (string) $next_service, 0, 10 ) < $today ) {
                    continue;
                }
                if ( $stats['next_service_date'] === '' || strtotime( $next_service ) < strtotime( $stats['next_service_date'] ) ) {
                    $stats['next_service_date'] = $next_service;
                }
            }
        }

        return $stats_cache[ $customer_id ] = $stats;
    }

    /**
     * Right-hand sidebar with customer insights / stats.
     *
     * @param int $customer_id Customer user ID.
     * @return string
     */
    private function render_customer_stats_sidebar( $customer_id ) {
        $customer_id = intval( $customer_id );
        $stats       = $this->get_customer_stats( $customer_id );
        $date_format = get_option( 'date_format' );

        $format_money = function ( $value ) {
            return function_exists( 'wc_cr_currency_format' ) ? wc_cr_currency_format( $value ) : number_format_i18n( (float) $value, 2 );
        };

        $email   = get_user_meta( $customer_id, 'billing_email', true );
        $phone   = get_user_meta( $customer_id, 'billing_phone', true );
        $company = get_user_meta( $customer_id, 'billing_company', true );
        $tax     = get_user_meta( $customer_id, 'billing_tax', true );
        $address = array_filter( array(
            get_user_meta( $customer_id, 'billing_address_1', true ),
            get_user_meta( $customer_id, 'billing_city', true ),
            get_user_meta( $customer_id, 'billing_state', true ),
            get_user_meta( $customer_id, 'billing_postcode', true ),
            get_user_meta( $customer_id, 'billing_country', true ),
        ) );

        $html  = '<div class="wcrb-crm-sidebar">';

        $html .= '<div class="card wcrb-crm-sidebar-card mb-3">';
        $html .= '<div class="card-header fw-semibold"><i class="bi bi-graph-up-arrow me-1"></i>' . esc_html__( 'Customer Insights', 'computer-repair-shop' ) . '</div>';
        $html .= '<div class="list-group list-group-flush wcrb-insights">';

        $html .= '<div class="list-group-item d-flex justify-content-between align-items-center">';
        $html .= '<span class="text-muted"><i class="bi bi-cash-stack me-1"></i>' . esc_html__( 'Total Spending', 'computer-repair-shop' ) . '</span>';
        $html .= '<strong class="text-success">' . esc_html( $format_money( $stats['total_spending'] ) ) . '</strong>';
        $html .= '</div>';

        $html .= '<div class="list-group-item d-flex justify-content-between align-items-center">';
        $html .= '<span class="text-muted"><i class="bi bi-tools me-1"></i>' . esc_html__( 'Total Jobs', 'computer-repair-shop' ) . '</span>';
        $html .= '<strong>' . esc_html( $stats['total_jobs'] ) . '</strong>';
        $html .= '</div>';

        $html .= '<div class="list-group-item d-flex justify-content-between align-items-center">';
        $html .= '<span class="text-muted"><i class="bi bi-file-earmark-text me-1"></i>' . esc_html__( 'Total Estimates', 'computer-repair-shop' ) . '</span>';
        $html .= '<strong>' . esc_html( $stats['total_estimates'] ) . '</strong>';
        $html .= '</div>';

        $html .= '<div class="list-group-item d-flex justify-content-between align-items-center">';
        $html .= '<span class="text-muted"><i class="bi bi-wallet2 me-1"></i>' . esc_html__( 'Outstanding Balance', 'computer-repair-shop' ) . '</span>';
        $html .= '<strong class="' . ( $stats['outstanding'] > 0 ? 'text-danger' : 'text-success' ) . '">' . esc_html( $format_money( $stats['outstanding'] ) ) . '</strong>';
        $html .= '</div>';

        $html .= '<div class="list-group-item d-flex justify-content-between align-items-center">';
        $html .= '<span class="text-muted"><i class="bi bi-star me-1"></i>' . esc_html__( 'Reviews', 'computer-repair-shop' ) . '</span>';
        if ( $stats['reviews_count'] > 0 ) {
            $html .= '<strong>' . esc_html( $stats['reviews_average'] ) . ' <i class="bi bi-star-fill text-warning"></i> (' . esc_html( $stats['reviews_count'] ) . ')</strong>';
        } else {
            $html .= '<span class="text-muted">&mdash;</span>';
        }
        $html .= '</div>';

        $html .= '<div class="list-group-item d-flex justify-content-between align-items-center">';
        $device_label_plural = empty( get_option( 'wc_device_label_plural' ) ) ? __( 'Devices', 'computer-repair-shop' ) : get_option( 'wc_device_label_plural' );
        $html .= '<span class="text-muted"><i class="bi bi-hdd-stack me-1"></i>' . esc_html( $device_label_plural ) . '</span>';
        $html .= '<strong>' . esc_html( $stats['devices_count'] ) . '</strong>';
        $html .= '</div>';

        $html .= '<div class="list-group-item d-flex justify-content-between align-items-center">';
        $html .= '<span class="text-muted"><i class="bi bi-calendar-event me-1"></i>' . esc_html__( 'Appointments', 'computer-repair-shop' ) . '</span>';
        $html .= '<strong>' . esc_html( $stats['appointments_count'] ) . '</strong>';
        $html .= '</div>';

        $last_job = $stats['last_job_date'] ? date_i18n( $date_format, strtotime( $stats['last_job_date'] ) ) : '';
        $html .= '<div class="list-group-item d-flex justify-content-between align-items-center">';
        $html .= '<span class="text-muted"><i class="bi bi-clock-history me-1"></i>' . esc_html__( 'Last Job', 'computer-repair-shop' ) . '</span>';
        $html .= '<strong>' . ( $last_job !== '' ? esc_html( $last_job ) : '<span class="text-muted">&mdash;</span>' ) . '</strong>';
        $html .= '</div>';

        $next_service = $stats['next_service_date'] ? date_i18n( $date_format, strtotime( $stats['next_service_date'] ) ) : '';
        $html .= '<div class="list-group-item d-flex justify-content-between align-items-center">';
        $html .= '<span class="text-muted"><i class="bi bi-calendar-check me-1"></i>' . esc_html( wcrb_get_label( 'nextservice_date', 'first' ) ) . '</span>';
        $html .= '<strong>' . ( $next_service !== '' ? esc_html( $next_service ) : '<span class="text-muted">&mdash;</span>' ) . '</strong>';
        $html .= '</div>';

        $member_since = $stats['member_since'] ? date_i18n( $date_format, strtotime( $stats['member_since'] ) ) : '';
        if ( $member_since !== '' ) {
            $html .= '<div class="list-group-item d-flex justify-content-between align-items-center">';
            $html .= '<span class="text-muted"><i class="bi bi-person-badge me-1"></i>' . esc_html__( 'Customer Since', 'computer-repair-shop' ) . '</span>';
            $html .= '<strong>' . esc_html( $member_since ) . '</strong>';
            $html .= '</div>';
        }

        $html .= '</div></div>';

        // Contact details card.
        if ( ! empty( $email ) || ! empty( $phone ) || ! empty( $company ) || ! empty( $address ) ) {
            $html .= '<div class="card wcrb-crm-sidebar-card mb-3">';
            $html .= '<div class="card-header fw-semibold"><i class="bi bi-person-lines-fill me-1"></i>' . esc_html__( 'Contact Details', 'computer-repair-shop' ) . '</div>';
            $html .= '<div class="card-body small">';
            if ( ! empty( $email ) ) {
                $html .= '<div class="mb-2"><i class="bi bi-envelope me-1 text-muted"></i><a href="mailto:' . esc_attr( $email ) . '">' . esc_html( $email ) . '</a></div>';
            }
            if ( ! empty( $phone ) ) {
                $html .= '<div class="mb-2"><i class="bi bi-telephone me-1 text-muted"></i><a href="tel:' . esc_attr( $phone ) . '">' . esc_html( $phone ) . '</a></div>';
            }
            if ( ! empty( $company ) ) {
                $html .= '<div class="mb-2"><i class="bi bi-building me-1 text-muted"></i>' . esc_html( $company ) . '</div>';
            }
            if ( ! empty( $tax ) ) {
                $html .= '<div class="mb-2"><i class="bi bi-card-text me-1 text-muted"></i>' . esc_html__( 'Tax ID:', 'computer-repair-shop' ) . ' ' . esc_html( $tax ) . '</div>';
            }
            if ( ! empty( $address ) ) {
                $html .= '<div class="mb-0"><i class="bi bi-geo-alt me-1 text-muted"></i>' . esc_html( implode( ', ', $address ) ) . '</div>';
            }
            $html .= '</div></div>';
        }

        $html .= '</div>';

        return $html;
    }

    /**
     * Stats tiles (matches the customer-devices / jobs stats-card style).
     */
    public function render_stats() {
        $stats = $this->get_top_customers_stats( 8 );

        if ( empty( $stats ) ) {
            return '';
        }

        $colors = array( 'bg-primary', 'bg-success', 'bg-info', 'bg-warning', 'bg-secondary', 'bg-danger', 'bg-dark', 'bg-primary' );

        $html = '<div class="row g-3 mb-4 wcrb-crm-stats">';
        foreach ( $stats as $index => $stat ) {
            $color = $colors[ $index % count( $colors ) ];

            $html .= '<div class="col">';
            $html .= '<button type="button" class="card stats-card ' . esc_attr( $color ) . ' text-white border-0 w-100 h-100 wcrb-stat-tile" data-customer-id="' . esc_attr( $stat['customer_id'] ) . '">';
            $html .= '<div class="card-body text-center p-2 p-lg-3">';
            $html .= '<div class="mb-1"><i class="bi bi-tools fs-3 opacity-75"></i></div>';
            $html .= '<h6 class="card-title mb-1 text-white-50 text-truncate" title="' . esc_attr( $stat['name'] ) . '">' . esc_html( $stat['name'] ) . '</h6>';
            $html .= '<h3 class="mb-0">' . esc_html( $stat['count'] ) . '</h3>';
            $html .= '<small class="d-block mt-1 opacity-75">' . esc_html( _n( 'repair', 'repairs', $stat['count'], 'computer-repair-shop' ) ) . '</small>';
            if ( ! empty( $stat['email'] ) ) {
                $html .= '<small class="d-block opacity-75 text-truncate" title="' . esc_attr( $stat['email'] ) . '">' . esc_html( $stat['email'] ) . '</small>';
            }
            $html .= '</div></button></div>';
        }
        $html .= '</div>';

        return $html;
    }

    private function get_customer_field_value( $user_id, $field_name ) {
        $map = array(
            'firstName'      => 'billing_first_name',
            'lastName'       => 'billing_last_name',
            'userEmail'      => 'billing_email',
            'phoneNumber_ol' => 'billing_phone',
            'userCompany'    => 'billing_company',
            'billing_tax'    => 'billing_tax',
            'userAddress'    => 'billing_address_1',
            'userCity'       => 'billing_city',
            'userState'      => 'billing_state',
            'postalCode'     => 'billing_postcode',
            'userCountry'    => 'billing_country',
        );

        if ( isset( $map[ $field_name ] ) ) {
            $value = get_user_meta( $user_id, $map[ $field_name ], true );

            if ( ( $value === '' || $value === false ) && in_array( $field_name, array( 'firstName', 'lastName' ), true ) ) {
                $core  = ( $field_name === 'firstName' ) ? 'first_name' : 'last_name';
                $value = get_user_meta( $user_id, $core, true );
            }
            if ( $field_name === 'userEmail' && ( $value === '' || $value === false ) ) {
                $user  = get_userdata( $user_id );
                $value = $user ? $user->user_email : '';
            }
            return is_string( $value ) ? $value : '';
        }

        $value = get_user_meta( $user_id, $field_name, true );
        return is_string( $value ) ? $value : '';
    }

    /**
     * The full right-hand detail pane HTML for a customer.
     */
    public function render_customer_detail( $customer_id ) {
        $customer_id = intval( $customer_id );
        $user        = get_user_by( 'id', $customer_id );

        if ( ! $user || ! in_array( 'customer', (array) $user->roles, true ) ) {
            return '<div class="alert alert-danger m-3">' . esc_html__( 'Customer not found.', 'computer-repair-shop' ) . '</div>';
        }

        $name    = $this->get_customer_display_name( $user );
        $email   = $user->user_email;
        $phone   = get_user_meta( $customer_id, 'billing_phone', true );
        $company = get_user_meta( $customer_id, 'billing_company', true );
        $tax     = get_user_meta( $customer_id, 'billing_tax', true );
        $is_pro  = wc_rs_license_state();

        $contact = array();
        if ( ! empty( $email ) ) {
            $contact[] = '<i class="bi bi-envelope me-1"></i>' . esc_html( $email );
        }
        if ( ! empty( $phone ) ) {
            $contact[] = '<i class="bi bi-telephone me-1"></i>' . esc_html( $phone );
        }
        if ( ! empty( $company ) ) {
            $contact[] = '<i class="bi bi-building me-1"></i>' . esc_html( $company );
        }
        if ( ! empty( $tax ) ) {
            $contact[] = '<i class="bi bi-card-text me-1"></i>' . esc_html__( 'Tax ID:', 'computer-repair-shop' ) . ' ' . esc_html( $tax );
        }

        $html  = '<div class="card-body wcrb-crm-detail-body">';
        $html .= '<div class="wcrb-detail-header d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">';
        $html .= '<div class="d-flex align-items-start gap-2">';
        $html .= '<button type="button" class="btn btn-sm btn-outline-secondary wcrb-crm-back" title="' . esc_attr__( 'Back to list', 'computer-repair-shop' ) . '"><i class="bi bi-arrow-left"></i></button>';
        $html .= '<div><h4 class="mb-0">' . esc_html( $name ) . '</h4>';
        if ( ! empty( $contact ) ) {
            $html .= '<div class="small text-muted wcrb-detail-contact">' . implode( ' &nbsp; ', $contact ) . '</div>';
        }
        $html .= '</div></div>';

        $html .= '<div class="d-flex gap-2 flex-wrap align-items-center">';

        // Book <device label> — pre-fills this customer on the booking page.
        $booking_page_id = get_option( 'wc_rb_device_booking_page_id' );
        if ( ! empty( $booking_page_id ) && $booking_page_id > 0 ) {
            $booking_url  = add_query_arg( array( 'customer' => $customer_id ), get_permalink( $booking_page_id ) );
            $device_label = empty( get_option( 'wc_device_label' ) ) ? __( 'Device', 'computer-repair-shop' ) : get_option( 'wc_device_label' );
            $html        .= '<a href="' . esc_url( $booking_url ) . '" target="_blank" class="btn btn-success btn-sm"><i class="bi bi-tools me-1"></i>' . esc_html(
                sprintf(
                    /* translators: %s: device label from the plugin settings */
                    __( 'Book %s', 'computer-repair-shop' ),
                    $device_label
                )
            ) . '</a>';
        }

        if ( $is_pro ) {
            $html .= '<button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#wcrbAddNoteModal"><i class="bi bi-plus-circle me-1"></i>' . esc_html__( 'Add Note', 'computer-repair-shop' ) . '</button>';
            $html .= '<button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#wcrbEditCustomerModal"><i class="bi bi-pencil me-1"></i>' . esc_html__( 'Edit Customer', 'computer-repair-shop' ) . '</button>';
        } else {
            $html .= wcrb_pro_required_notice( esc_html__( 'Editing customers and adding notes is a Pro feature.', 'computer-repair-shop' ) );
        }
        $html .= '</div></div>';

        $tabs = array(
            'details'       => esc_html__( 'Details', 'computer-repair-shop' ),
            'jobs'          => esc_html__( 'Jobs', 'computer-repair-shop' ),
            'estimates'     => esc_html__( 'Estimates', 'computer-repair-shop' ),
            'appointments'  => esc_html__( 'Appointments', 'computer-repair-shop' ),
            'payments'      => esc_html__( 'Payments', 'computer-repair-shop' ),
            'devices'       => empty( get_option( 'wc_device_label_plural' ) ) ? esc_html__( 'Devices', 'computer-repair-shop' ) : get_option( 'wc_device_label_plural' ),
            'next_services' => esc_html__( 'Next Services', 'computer-repair-shop' ),
            'reviews'       => esc_html__( 'Reviews', 'computer-repair-shop' ),
            'communications' => esc_html__( 'Communications', 'computer-repair-shop' ),
            'signatures'    => esc_html__( 'Signatures', 'computer-repair-shop' ),
            'notes'         => esc_html__( 'Notes', 'computer-repair-shop' ),
        );

        $html .= '<ul class="nav nav-tabs flex-nowrap overflow-auto" role="tablist">';
        $first = true;
        foreach ( $tabs as $key => $label ) {
            $active = $first ? ' active' : '';
            $html  .= '<li class="nav-item" role="presentation">';
            $html  .= '<button class="nav-link' . $active . '" data-bs-toggle="tab" data-bs-target="#wcrb-tab-' . esc_attr( $key ) . '" type="button" role="tab" aria-selected="' . ( $first ? 'true' : 'false' ) . '">' . esc_html( $label ) . '</button>';
            $html  .= '</li>';
            $first  = false;
        }
        $html .= '</ul>';

        $html .= '<div class="tab-content pt-3">';
        foreach ( $tabs as $key => $label ) {
            $active = ( $key === 'details' ) ? ' show active' : '';
            $html  .= '<div class="tab-pane fade' . $active . '" id="wcrb-tab-' . esc_attr( $key ) . '" role="tabpanel">';
            $html  .= $this->render_tab( $key, $customer_id );
            $html  .= '</div>';
        }
        $html .= '</div>'; // close .tab-content
        $html .= '</div>'; // close .card-body

        if ( $is_pro ) {
            $html .= $this->render_add_note_modal( $customer_id );
            $html .= $this->render_edit_customer_modal( $customer_id );
        }

        return $html;
    }

    /**
     * Compact customer overview (jobs + insights) for embedding elsewhere,
     * e.g. the front-end job editor's Customer tab.
     *
     * @param int $customer_id Customer user ID.
     * @return string
     */
    public function render_customer_overview( $customer_id ) {
        $customer_id = intval( $customer_id );
        if ( empty( $customer_id ) || ! get_user_by( 'id', $customer_id ) ) {
            return '';
        }

        $html  = '<div class="row g-4 wcrb-crm-detail-row">';
        $html .= '<div class="col-lg-8 wcrb-crm-detail-main">' . $this->render_tab_jobs( $customer_id ) . '</div>';
        $html .= '<div class="col-lg-4 wcrb-crm-detail-side">' . $this->render_customer_stats_sidebar( $customer_id ) . '</div>';
        $html .= '</div>';

        return $html;
    }

    /**
     * Only "First Name" is required; every other customer field is optional.
     * Used by the job editor so shop staff are never forced to enter extras.
     */
    private function relax_required_configs( $configs ) {
        foreach ( (array) $configs as $key => $cfg ) {
            if ( $key !== 'firstName' && isset( $configs[ $key ]['required'] ) ) {
                $configs[ $key ]['required'] = 'optional';
            }
        }
        return $configs;
    }

    /**
     * The full "Add Customer" field markup (same fields as the customers screen).
     *
     * @param bool $lenient Only First Name required.
     */
    public function render_add_customer_fields( $lenient = false ) {
        $crm               = WCRB_CUSTOMERS_MANAGEMENT::getInstance();
        $default_fields    = $crm->get_default_customer_fields();
        $additional_fields = get_option( 'wcrb_saved_additional_customer_fields', array() );

        if ( $lenient ) {
            $default_fields    = $this->relax_required_configs( $default_fields );
            $additional_fields = $this->relax_required_configs( (array) $additional_fields );
        }

        return $this->render_customer_form_fields( $default_fields, array(), 'staff' )
            . $this->render_customer_form_fields( (array) $additional_fields, array(), 'staff' );
    }

    /**
     * "Edit Customer" field markup, pre-filled with the customer's values.
     *
     * @param int  $customer_id Customer user ID.
     * @param bool $lenient     Only First Name required.
     */
    public function render_edit_customer_fields( $customer_id, $lenient = false ) {
        $customer_id = intval( $customer_id );
        if ( ! $customer_id || ! get_user_by( 'id', $customer_id ) ) {
            return '';
        }

        $crm               = WCRB_CUSTOMERS_MANAGEMENT::getInstance();
        $default_fields    = $crm->get_default_customer_fields();
        $additional_fields = get_option( 'wcrb_saved_additional_customer_fields', array() );

        if ( $lenient ) {
            $default_fields    = $this->relax_required_configs( $default_fields );
            $additional_fields = $this->relax_required_configs( (array) $additional_fields );
        }

        $values = array();
        foreach ( $default_fields as $key => $cfg ) {
            $values[ $key ] = $this->get_customer_field_value( $customer_id, $key );
        }
        foreach ( (array) $additional_fields as $key => $cfg ) {
            $values[ $key ] = $this->get_customer_field_value( $customer_id, $key );
        }

        return $this->render_customer_form_fields( $default_fields, $values, 'staff' )
            . $this->render_customer_form_fields( (array) $additional_fields, $values, 'staff' );
    }

    /**
     * The customer's jobs — or estimates, when asked for by the estimate editor.
     *
     * @param int    $customer_id Customer user ID.
     * @param string $post_type   'rep_jobs' (default) or 'rep_estimates'.
     * @return string
     */
    public function render_customer_jobs( $customer_id, $post_type = 'rep_jobs' ) {
        $customer_id = intval( $customer_id );
        if ( ! $customer_id || ! get_user_by( 'id', $customer_id ) ) {
            return '';
        }

        // The estimate editor lists this customer's estimates, not their jobs.
        if ( 'rep_estimates' === $post_type ) {
            return $this->render_tab_estimates( $customer_id );
        }

        return $this->render_tab_jobs( $customer_id );
    }

    public function render_customer_insights( $customer_id ) {
        $customer_id = intval( $customer_id );
        if ( ! $customer_id || ! get_user_by( 'id', $customer_id ) ) {
            return '';
        }
        return $this->render_customer_stats_sidebar( $customer_id );
    }

    /**
     * Create a customer from a request array (reuses the CRM creation logic).
     * Access control is the caller's responsibility.
     *
     * @param array $post Usually $_POST.
     * @return int|WP_Error New user ID or error.
     */
    public function create_customer_from_request( $post, $lenient = false ) {
        $crm              = WCRB_CUSTOMERS_MANAGEMENT::getInstance();
        $customer_fields  = $crm->return_expected_fields( 'customer' );
        $customer_visible = wp_list_pluck( $customer_fields, 'field_name' );
        $staff_fields     = $crm->return_expected_fields( 'staff' );

        $data       = array();
        $staff_only = array();

        foreach ( $staff_fields as $field ) {
            $name = $field['field_name'];
            if ( ! isset( $post[ $name ] ) ) {
                continue;
            }
            $raw = wp_unslash( $post[ $name ] );

            if ( in_array( $name, $customer_visible, true ) ) {
                $data[ $name ] = $raw;
            } else {
                $staff_only[ $name ] = $raw;
            }
        }

        if ( empty( $data ) ) {
            return new WP_Error( 'no_data', esc_html__( 'Please fill in the customer details.', 'computer-repair-shop' ) );
        }

        $result = $crm->create_or_update_customer( $data, 0, ! $lenient );
        if ( is_wp_error( $result ) ) {
            return $result;
        }

        foreach ( $staff_only as $name => $value ) {
            update_user_meta( $result, $name, sanitize_textarea_field( $value ) );
        }

        return $result;
    }

    /**
     * Update an existing customer from a request array.
     *
     * @param array $post        Usually $_POST.
     * @param int   $customer_id Customer user ID.
     * @return int|WP_Error User ID or error.
     */
    public function update_customer_from_request( $post, $customer_id, $lenient = false ) {
        $customer_id = intval( $customer_id );
        if ( ! $customer_id || ! get_user_by( 'id', $customer_id ) ) {
            return new WP_Error( 'no_customer', esc_html__( 'Customer not found.', 'computer-repair-shop' ) );
        }

        $crm              = WCRB_CUSTOMERS_MANAGEMENT::getInstance();
        $customer_fields  = $crm->return_expected_fields( 'customer' );
        $customer_visible = wp_list_pluck( $customer_fields, 'field_name' );
        $staff_fields     = $crm->return_expected_fields( 'staff' );

        $data       = array();
        $staff_only = array();

        foreach ( $staff_fields as $field ) {
            $name = $field['field_name'];
            if ( ! isset( $post[ $name ] ) ) {
                continue;
            }
            $raw = wp_unslash( $post[ $name ] );

            if ( in_array( $name, $customer_visible, true ) ) {
                $data[ $name ] = $raw;
            } else {
                $staff_only[ $name ] = $raw;
            }
        }

        if ( empty( $data ) ) {
            return new WP_Error( 'no_data', esc_html__( 'Nothing to update.', 'computer-repair-shop' ) );
        }

        $result = $crm->create_or_update_customer( $data, $customer_id, ! $lenient );
        if ( is_wp_error( $result ) ) {
            return $result;
        }

        foreach ( $staff_only as $name => $value ) {
            update_user_meta( $customer_id, $name, sanitize_textarea_field( $value ) );
        }

        return $customer_id;
    }

    private function render_tab( $key, $customer_id ) {
        switch ( $key ) {
            case 'jobs':
                return $this->render_tab_jobs( $customer_id );
            case 'estimates':
                return $this->render_tab_estimates( $customer_id );
            case 'appointments':
                return $this->render_tab_appointments( $customer_id );
            case 'payments':
                return $this->render_tab_payments( $customer_id );
            case 'devices':
                return $this->render_tab_devices( $customer_id );
            case 'next_services':
                return $this->render_tab_next_services( $customer_id );
            case 'reviews':
                return $this->render_tab_reviews( $customer_id );
            case 'communications':
                return $this->render_tab_communications( $customer_id );
            case 'signatures':
                return $this->render_tab_signatures( $customer_id );
            case 'notes':
                return $this->render_notes_panel( $customer_id );
            case 'details':
            default:
                return $this->render_tab_details( $customer_id );
        }
    }

    private function empty_notice( $text ) {
        return '<div class="text-center text-muted py-4"><i class="bi bi-inbox me-1"></i>' . esc_html( $text ) . '</div>';
    }

    private function render_tab_details( $customer_id ) {
        $fields = WCRB_CUSTOMERS_MANAGEMENT::getInstance()->return_expected_fields( 'staff' );

        $html  = '<div class="row g-4 wcrb-crm-detail-row">';
        $html .= '<div class="col-lg-8 wcrb-crm-detail-main">';

        if ( empty( $fields ) ) {
            $html .= $this->empty_notice( __( 'No fields configured.', 'computer-repair-shop' ) );
        } else {
            $html .= '<div class="row g-3">';
            foreach ( $fields as $field ) {
                $name  = $field['field_name'];
                $label = isset( $field['field_label'] ) ? $field['field_label'] : $name;
                $value = $this->get_customer_field_value( $customer_id, $name );

                $html .= '<div class="col-md-6"><div class="wcrb-field">';
                $html .= '<label class="form-label text-muted small mb-0">' . esc_html( $label ) . '</label>';
                $html .= '<div class="fw-semibold text-break">';
                $html .= ( $value !== '' ) ? esc_html( $value ) : '<span class="text-muted">&mdash;</span>';
                $html .= '</div></div></div>';
            }
            $html .= '</div>';
        }

        $html .= '</div>'; // close .col-lg-8 (details)

        $html .= '<div class="col-lg-4 wcrb-crm-detail-side">';
        $html .= $this->render_customer_stats_sidebar( $customer_id );
        $html .= '</div>'; // close .col-lg-4 (insights sidebar)

        $html .= '</div>'; // close .row

        return $html;
    }

    /**
     * Device list cell for a job/estimate (uses the serialized _wc_device_data meta).
     */
    private function render_job_devices_cell( $job_id ) {
        $devices = get_post_meta( $job_id, '_wc_device_data', true );
        if ( empty( $devices ) || ! is_array( $devices ) ) {
            return '<span class="text-muted">&mdash;</span>';
        }

        $html    = '';
        $counter = 0;
        foreach ( $devices as $device_data ) {
            $device_post_id = isset( $device_data['device_post_id'] ) ? $device_data['device_post_id'] : '';
            $device_id      = isset( $device_data['device_id'] ) ? $device_data['device_id'] : '';

            $html .= ( $counter != 0 ) ? '<br>' : '';

            $label = function_exists( 'return_device_label' ) ? return_device_label( $device_post_id ) : get_the_title( $device_post_id );
            if ( '' === $label ) {
                $label = empty( get_option( 'wc_device_label' ) ) ? esc_html__( 'Device', 'computer-repair-shop' ) : get_option( 'wc_device_label' );
            }
            $html .= esc_html( $label );
            if ( ! empty( $device_id ) ) {
                $html .= ' (' . esc_html( $device_id ) . ')';
            }
            $counter++;
        }

        return $html !== '' ? $html : '<span class="text-muted">&mdash;</span>';
    }

    /**
     * Pickup / delivery / next-service dates cell.
     */
    private function render_job_dates_cell( $job_id ) {
        $date_format  = get_option( 'date_format' );
        $pickup       = get_post_meta( $job_id, '_pickup_date', true );
        $delivery     = get_post_meta( $job_id, '_delivery_date', true );
        $next_service = get_post_meta( $job_id, '_next_service_date', true );

        $html = '';
        if ( ! empty( $pickup ) ) {
            $html .= '<strong>' . esc_html__( 'P', 'computer-repair-shop' ) . '</strong>: ' . esc_html( date_i18n( $date_format, strtotime( $pickup ) ) );
        }
        if ( ! empty( $delivery ) ) {
            $html .= ( $html !== '' ? '<br>' : '' ) . '<strong>' . esc_html__( 'D', 'computer-repair-shop' ) . '</strong>: ' . esc_html( date_i18n( $date_format, strtotime( $delivery ) ) );
        }
        if ( ! empty( $next_service ) ) {
            $html .= ( $html !== '' ? '<br>' : '' ) . '<strong>' . esc_html__( 'N', 'computer-repair-shop' ) . '</strong>: ' . esc_html( date_i18n( $date_format, strtotime( $next_service ) ) );
        }

        return $html !== '' ? $html : '<span class="text-muted">&mdash;</span>';
    }

    /**
     * Link to a job, using whichever editor the request is rendered in.
     *
     * This CRM serves both wp-admin and the front-end dashboard. `get_edit_post_link()`
     * always points at wp-admin/post.php, so a "customer jobs" table on the front end
     * (e.g. the job editor's Customer tab) used to throw the user into the backend.
     * On the front end every reference must stay on the front end instead.
     *
     * @param int  $job_id    Job post ID.
     * @param bool $is_estimate Whether the post is an estimate.
     * @return string URL, or '' when the current user cannot edit the post.
     */
    private function get_job_link( $job_id, $is_estimate = false ) {
        if ( ! current_user_can( 'edit_post', $job_id ) ) {
            return '';
        }

        $on_front_end = function_exists( 'wcrb_front_end_editing' ) ? wcrb_front_end_editing() : false;

        if ( $on_front_end ) {
            $page_id = (int) get_option( 'wc_rb_my_account_page_id' );
            $base    = $page_id ? get_permalink( $page_id ) : home_url( '/' );

            $url = add_query_arg(
                array(
                    'screen' => $is_estimate ? 'edit-estimate' : 'edit-job',
                    'job_id' => $job_id,
                ),
                $base
            );

            return $url ? $url : '';
        }

        return (string) get_edit_post_link( $job_id );
    }

    /**
     * Payment status label for a job.
     */
    private function get_job_payment_label( $job_id ) {
        $label = get_post_meta( $job_id, '_wc_payment_status_label', true );
        if ( $label !== '' ) {
            return $label;
        }

        $key = get_post_meta( $job_id, '_wc_payment_status', true );
        if ( $key === '' ) {
            return '';
        }

        if ( isset( $GLOBALS['PAYMENT_STATUS_OBJ'] ) && method_exists( $GLOBALS['PAYMENT_STATUS_OBJ'], 'wc_generate_payment_status_array' ) ) {
            $arr = $GLOBALS['PAYMENT_STATUS_OBJ']->wc_generate_payment_status_array( 'all' );
            if ( isset( $arr[ $key ] ) ) {
                return $arr[ $key ];
            }
        }

        return $key;
    }

    private function render_tab_jobs( $customer_id ) {
        // A recent-jobs preview, not a full history. 25 rows is enough to be useful
        // in a side panel and keeps the editor fast for long-standing customers.
        $posts = get_posts( array(
            'post_type'      => 'rep_jobs',
            'post_status'    => 'any',
            'posts_per_page' => 25,
            'no_found_rows'  => true,
            'meta_key'       => '_customer',
            'meta_value'     => $customer_id,
            'orderby'        => 'date',
            'order'          => 'DESC',
        ) );

        if ( empty( $posts ) ) {
            return $this->empty_notice( __( 'No jobs for this customer yet.', 'computer-repair-shop' ) );
        }

        update_meta_cache( 'post', wp_list_pluck( $posts, 'ID' ) );

        $dashboard    = WCRB_MYACCOUNT_DASHBOARD::getInstance();
        $jobs_manager = WCRB_JOBS_MANAGER::getInstance();

        $html  = '<div class="table-responsive"><table class="table table-hover table-striped align-middle mb-0">';
        $html .= '<thead class="table-light"><tr>';
        $html .= '<th>' . esc_html__( 'ID', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html( $dashboard->_device_label_plural ) . '</th>';
        $html .= '<th>' . esc_html__( 'Dates', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Total', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Balance', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Payment', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Status', 'computer-repair-shop' ) . '</th>';
        $html .= '<th class="text-end">' . esc_html__( 'Actions', 'computer-repair-shop' ) . '</th>';
        $html .= '</tr></thead><tbody>';

        foreach ( $posts as $post ) {
            $job_id     = $post->ID;
            $job_data   = $jobs_manager->get_job_display_data( $job_id );
            $job_number = ( ! empty( $job_data['formatted_job_number'] ) ) ? $job_data['formatted_job_number'] : $job_id;
            $link       = $this->get_job_link( $job_id, false );

            // 'balance' already includes the grand total, so one call is enough.
            $balance_raw = wc_order_grand_total( $job_id, 'balance' );
            $grand_raw   = wc_order_grand_total( $job_id, 'grand_total' );
            $total       = wc_cr_currency_format( $grand_raw );
            $balance     = wc_cr_currency_format( $balance_raw );
            $balance_cls = ( $balance_raw > 0 ) ? 'text-success-emphasis bg-success-subtle border border-success-subtle' : 'text-primary-emphasis bg-primary-subtle border border-primary-subtle';

            $payment = $this->get_job_payment_label( $job_id );
            $status  = get_post_meta( $job_id, '_wc_order_status_label', true );

            $html .= '<tr>';
            $html .= '<td>' . ( $link ? '<a href="' . esc_url( $link ) . '" target="_blank"><strong>' . esc_html( $job_number ) . '</strong></a>' : '<strong>' . esc_html( $job_number ) . '</strong>' ) . '</td>';
            $html .= '<td>' . $this->render_job_devices_cell( $job_id ) . '</td>';
            $html .= '<td>' . $this->render_job_dates_cell( $job_id ) . '</td>';
            $html .= '<td><strong>' . esc_html( $total ) . '</strong></td>';
            $html .= '<td><span class="badge rounded-pill ' . esc_attr( $balance_cls ) . '">' . esc_html( $balance ) . '</span></td>';
            $html .= '<td>' . ( $payment !== '' ? esc_html( $payment ) : '<span class="text-muted">&mdash;</span>' ) . '</td>';
            $html .= '<td>' . ( $status !== '' ? esc_html( $status ) : '<span class="text-muted">&mdash;</span>' ) . '</td>';
            $html .= '<td class="text-end">' . ( $link ? '<a class="btn btn-sm btn-outline-secondary" href="' . esc_url( $link ) . '" target="_blank">' . esc_html__( 'Open', 'computer-repair-shop' ) . '</a>' : '' ) . '</td>';
            $html .= '</tr>';
        }

        $html .= '</tbody></table></div>';
        return $html;
    }

    private function render_tab_estimates( $customer_id ) {
        $posts = get_posts( array(
            'post_type'      => 'rep_estimates',
            'post_status'    => 'any',
            'posts_per_page' => 100,
            'meta_key'       => '_customer',
            'meta_value'     => $customer_id,
            'orderby'        => 'date',
            'order'          => 'DESC',
        ) );

        if ( empty( $posts ) ) {
            return $this->empty_notice( __( 'No estimates for this customer yet.', 'computer-repair-shop' ) );
        }

        $dashboard    = WCRB_MYACCOUNT_DASHBOARD::getInstance();
        $jobs_manager = WCRB_JOBS_MANAGER::getInstance();

        $html  = '<div class="table-responsive"><table class="table table-hover table-striped align-middle mb-0">';
        $html .= '<thead class="table-light"><tr>';
        $html .= '<th>' . esc_html__( 'ID', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html( $dashboard->_device_label_plural ) . '</th>';
        $html .= '<th>' . esc_html__( 'Dates', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Total', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Status', 'computer-repair-shop' ) . '</th>';
        $html .= '<th class="text-end">' . esc_html__( 'Actions', 'computer-repair-shop' ) . '</th>';
        $html .= '</tr></thead><tbody>';

        foreach ( $posts as $post ) {
            $job_id     = $post->ID;
            $job_data   = $jobs_manager->get_job_display_data( $job_id );
            $job_number = ( ! empty( $job_data['formatted_job_number'] ) ) ? $job_data['formatted_job_number'] : $job_id;
            $link       = $this->get_job_link( $job_id, true );
            $total      = wc_cr_currency_format( wc_order_grand_total( $job_id, 'grand_total' ) );

            $estimate_status = get_post_meta( $job_id, '_wc_estimate_status', true );
            if ( $estimate_status === 'approved' ) {
                $status_badge = '<span class="badge bg-success"><i class="bi bi-check-circle-fill me-1"></i>' . esc_html__( 'Approved', 'computer-repair-shop' ) . '</span>';
            } elseif ( $estimate_status === 'rejected' ) {
                $status_badge = '<span class="badge bg-danger"><i class="bi bi-x-circle-fill me-1"></i>' . esc_html__( 'Rejected', 'computer-repair-shop' ) . '</span>';
            } else {
                $status_badge = '<span class="badge bg-warning text-dark"><i class="bi bi-clock-history me-1"></i>' . esc_html__( 'Pending', 'computer-repair-shop' ) . '</span>';
            }

            $html .= '<tr>';
            $html .= '<td>' . ( $link ? '<a href="' . esc_url( $link ) . '" target="_blank"><strong>' . esc_html( $job_number ) . '</strong></a>' : '<strong>' . esc_html( $job_number ) . '</strong>' ) . '</td>';
            $html .= '<td>' . $this->render_job_devices_cell( $job_id ) . '</td>';
            $html .= '<td>' . $this->render_job_dates_cell( $job_id ) . '</td>';
            $html .= '<td><strong>' . esc_html( $total ) . '</strong></td>';
            $html .= '<td>' . $status_badge . '</td>';
            $html .= '<td class="text-end">' . ( $link ? '<a class="btn btn-sm btn-outline-secondary" href="' . esc_url( $link ) . '" target="_blank">' . esc_html__( 'Open', 'computer-repair-shop' ) . '</a>' : '' ) . '</td>';
            $html .= '</tr>';
        }

        $html .= '</tbody></table></div>';
        return $html;
    }

    private function render_tab_appointments( $customer_id ) {
        global $wpdb;

        $table = $wpdb->prefix . 'wc_cr_appointments';
        $rows  = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$table} WHERE customer_id = %d ORDER BY appointment_id DESC LIMIT 100",
            $customer_id
        ) );

        if ( empty( $rows ) ) {
            return $this->empty_notice( __( 'No appointments for this customer yet.', 'computer-repair-shop' ) );
        }

        // No .table-responsive wrapper: it sets overflow-x:auto and clips the
        // Actions dropdown. .wcrb-appt-table-wrap keeps the menu on top instead.
        $html  = '<div class="wcrb-appt-table-wrap"><table class="table table-hover table-striped align-middle mb-0 wcrb-appt-table">';
        $html .= '<thead class="table-light"><tr>';
        $html .= '<th>' . esc_html__( 'Date', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Time', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Type', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Status', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Notes', 'computer-repair-shop' ) . '</th>';
        $html .= '<th class="text-end">' . esc_html__( 'Actions', 'computer-repair-shop' ) . '</th>';
        $html .= '</tr></thead><tbody>';

        $date_format = get_option( 'date_format' );
        $time_format = get_option( 'time_format' );

        foreach ( $rows as $row ) {
            $appointment_date = ! empty( $row->appointment_date ) ? date_i18n( $date_format, strtotime( $row->appointment_date ) ) : '';
            $appointment_time = $this->format_time_range( $row->appointment_time, $time_format );

            // get_appointment() supplies the joined customer / technician data
            // the shared actions dropdown needs.
            $appointment = function_exists( 'WC_CR_APPOINTMENTS_MANAGEMENT' )
                ? WC_CR_APPOINTMENTS_MANAGEMENT()->get_appointment( $row->appointment_id )
                : null;

            $html .= '<tr>';
            $html .= '<td>' . ( $appointment_date !== '' ? esc_html( $appointment_date ) : '<span class="text-muted">&mdash;</span>' ) . '</td>';
            $html .= '<td>' . ( $appointment_time !== '' ? esc_html( $appointment_time ) : '<span class="text-muted">&mdash;</span>' ) . '</td>';
            $html .= '<td>' . esc_html( $row->appointment_type ) . '</td>';

            $crm_manager  = function_exists( 'WC_CR_APPOINTMENTS_MANAGEMENT' ) ? WC_CR_APPOINTMENTS_MANAGEMENT() : null;
            $crm_statuses = $crm_manager ? $crm_manager->get_appointment_statuses() : array();
            $crm_label    = isset( $crm_statuses[ $row->status ] ) ? $crm_statuses[ $row->status ] : $row->status;

            $html .= '<td class="wcrb-appt-status-cell"><span class="badge bg-secondary wcrb-appt-status-badge">' . esc_html( $crm_label ) . '</span></td>';
            $html .= '<td>' . ( ! empty( $row->notes ) ? esc_html( wp_trim_words( $row->notes, 15 ) ) : '<span class="text-muted">&mdash;</span>' ) . '</td>';
            $html .= '<td class="text-end">';

            if ( $appointment ) {
                // The dropdown applies the role defaults (managers only get Delete).
                $html .= WCRB_APPOINTMENT_ACTIONS::getInstance()->get_actions_dropdown( $appointment );
            }

            $html .= '</td>';
            $html .= '</tr>';
        }

        $html .= '</tbody></table></div>';

        // The view modal and the actions script are printed once by the customer
        // screen shell (myaccount_content_customers.php), because this tab is
        // injected with innerHTML and <script> tags would never run.
        return $html;
    }

    /**
     * Format a stored time range (e.g. "09:00 - 10:00") using the WP time format.
     *
     * @param string $range       Stored time range string.
     * @param string $time_format WordPress time format.
     * @return string
     */
    private function format_time_range( $range, $time_format ) {
        $range = trim( (string) $range );
        if ( $range === '' ) {
            return '';
        }

        $parts    = preg_split( '/\s*-\s*/', $range );
        $formatted = array();
        foreach ( (array) $parts as $part ) {
            $part = trim( $part );
            if ( $part === '' ) {
                continue;
            }
            $timestamp = strtotime( $part );
            $formatted[] = ( false !== $timestamp ) ? date_i18n( $time_format, $timestamp ) : $part;
        }

        return implode( ' - ', $formatted );
    }

    private function render_tab_payments( $customer_id ) {
        global $wpdb;

        $table = $wpdb->prefix . 'wc_cr_payments';
        $rows  = $wpdb->get_results( $wpdb->prepare(
            "SELECT pay.* FROM {$table} pay
             INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = pay.order_id
                AND pm.meta_key = '_customer' AND pm.meta_value = %d
             ORDER BY pay.payment_id DESC LIMIT 100",
            $customer_id
        ) );

        if ( empty( $rows ) ) {
            return $this->empty_notice( __( 'No payments recorded for this customer yet.', 'computer-repair-shop' ) );
        }

        $html  = '<div class="table-responsive"><table class="table table-hover table-striped align-middle mb-0">';
        $html .= '<thead class="table-light"><tr>';
        $html .= '<th>' . esc_html__( 'Date', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Amount', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Method', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Status', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Reference', 'computer-repair-shop' ) . '</th>';
        $html .= '</tr></thead><tbody>';

        $datetime_format = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );

        foreach ( $rows as $row ) {
            $amount     = function_exists( 'wc_cr_currency_format' ) ? wc_cr_currency_format( $row->amount ) : $row->amount;
            $payment_on = ! empty( $row->date ) ? date_i18n( $datetime_format, strtotime( $row->date ) ) : '';
            $html  .= '<tr>';
            $html  .= '<td>' . ( $payment_on !== '' ? esc_html( $payment_on ) : '<span class="text-muted">&mdash;</span>' ) . '</td>';
            $html  .= '<td>' . esc_html( $amount ) . '</td>';
            $html  .= '<td>' . esc_html( $row->method ) . '</td>';
            $html  .= '<td>' . esc_html( $row->payment_status ) . '</td>';
            $html  .= '<td>' . ( ! empty( $row->identifier ) ? esc_html( $row->identifier ) : '<span class="text-muted">&mdash;</span>' ) . '</td>';
            $html  .= '</tr>';
        }

        $html .= '</tbody></table></div>';
        return $html;
    }

    private function render_tab_devices( $customer_id ) {
        global $wpdb;

        $table = $wpdb->prefix . 'wc_cr_customer_devices';
        $rows  = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$table} WHERE customer_id = %d ORDER BY device_id DESC LIMIT 100",
            $customer_id
        ) );

        if ( empty( $rows ) ) {
            return $this->empty_notice( __( 'No devices registered for this customer yet.', 'computer-repair-shop' ) );
        }

        $html  = '<div class="table-responsive"><table class="table table-hover table-striped align-middle mb-0">';
        $html .= '<thead class="table-light"><tr>';
        $html .= '<th>' . esc_html( empty( get_option( 'wc_device_label' ) ) ? __( 'Device', 'computer-repair-shop' ) : get_option( 'wc_device_label' ) ) . '</th>';
        $html .= '<th>' . esc_html__( 'Serial', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Pin/Password', 'computer-repair-shop' ) . '</th>';
        $html .= '</tr></thead><tbody>';

        foreach ( $rows as $row ) {
            $label = ! empty( $row->device_label ) ? $row->device_label : get_the_title( $row->device_post_id );
            $html .= '<tr>';
            $html .= '<td>' . esc_html( $label ) . '</td>';
            $html .= '<td>' . esc_html( $row->serial_nuumber ) . '</td>';
            $html .= '<td>' . ( ! empty( $row->pint_code ) ? esc_html( $row->pint_code ) : '<span class="text-muted">&mdash;</span>' ) . '</td>';
            $html .= '</tr>';
        }

        $html .= '</tbody></table></div>';
        return $html;
    }

    /**
     * Formatted job number for a job post ID.
     */
    private function get_formatted_job_number( $job_id ) {
        if ( class_exists( 'WCRB_JOBS_MANAGER' ) ) {
            $jobs_manager = WCRB_JOBS_MANAGER::getInstance();
            $job_data     = $jobs_manager->get_job_display_data( $job_id );
            if ( ! empty( $job_data['formatted_job_number'] ) ) {
                return $job_data['formatted_job_number'];
            }
        }
        return $job_id;
    }

    /**
     * All job post IDs belonging to a customer.
     */
    private function get_customer_job_ids( $customer_id ) {
        return get_posts( array(
            'post_type'      => 'rep_jobs',
            'post_status'    => 'any',
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'meta_key'       => '_customer',
            'meta_value'     => intval( $customer_id ),
        ) );
    }

    /**
     * Next service dates for the customer's jobs.
     */
    private function render_tab_next_services( $customer_id ) {
        $jobs = get_posts( array(
            'post_type'      => 'rep_jobs',
            'post_status'    => 'any',
            'posts_per_page' => -1,
            'meta_key'       => '_customer',
            'meta_value'     => intval( $customer_id ),
            'orderby'        => 'date',
            'order'          => 'DESC',
        ) );

        if ( empty( $jobs ) ) {
            return $this->empty_notice( __( 'No devices or jobs for this customer yet.', 'computer-repair-shop' ) );
        }

        $date_format = get_option( 'date_format' );
        $today       = current_time( 'Y-m-d' );
        $threshold   = 15;

        $html  = '<div class="table-responsive"><table class="table table-hover table-striped align-middle mb-0">';
        $html .= '<thead class="table-light"><tr>';
        $html .= '<th>' . esc_html__( 'Job #', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html( empty( get_option( 'wc_device_label' ) ) ? __( 'Device', 'computer-repair-shop' ) : get_option( 'wc_device_label' ) ) . '</th>';
        $html .= '<th>' . esc_html__( 'Technician', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html( wcrb_get_label( 'delivery_date', 'first' ) ) . '</th>';
        $html .= '<th>' . esc_html( wcrb_get_label( 'nextservice_date', 'first' ) ) . '</th>';
        $html .= '</tr></thead><tbody>';

        $found = false;
        foreach ( $jobs as $job ) {
            $job_id       = $job->ID;
            $next_service = get_post_meta( $job_id, '_next_service_date', true );
            if ( empty( $next_service ) ) {
                continue;
            }
            $found = true;

            $delivery        = get_post_meta( $job_id, '_delivery_date', true );
            // _technician is an array of user IDs; let the shared helper resolve
            // the names (passing the array to get_userdata() always failed).
            $technician = WCRB_TIME_MANAGEMENT::getInstance()->return_technician_names( $job_id );
            $technician = ( '' !== $technician ) ? $technician : __( 'Not assigned', 'computer-repair-shop' );

            $row_class = '';
            $days      = round( ( strtotime( $next_service ) - strtotime( $today ) ) / DAY_IN_SECONDS );
            if ( $days >= 0 && $days <= $threshold ) {
                $row_class = 'table-warning fw-semibold';
            }

            $html .= '<tr class="' . esc_attr( $row_class ) . '">';
            $html .= '<td><strong>' . esc_html( $this->get_formatted_job_number( $job_id ) ) . '</strong></td>';
            $html .= '<td>' . $this->render_job_devices_cell( $job_id ) . '</td>';
            $html .= '<td>' . esc_html( $technician ) . '</td>';
            $html .= '<td>' . ( ! empty( $delivery ) ? esc_html( date_i18n( $date_format, strtotime( $delivery ) ) ) : '<span class="text-muted">&mdash;</span>' ) . '</td>';
            $html .= '<td><strong>' . esc_html( date_i18n( $date_format, strtotime( $next_service ) ) ) . '</strong></td>';
            $html .= '</tr>';
        }

        if ( ! $found ) {
            return $this->empty_notice( __( 'No upcoming next service dates for this customer.', 'computer-repair-shop' ) );
        }

        $html .= '</tbody></table></div>';
        return $html;
    }

    /**
     * Reviews linked to the customer's jobs.
     */
    private function render_tab_reviews( $customer_id ) {
        $jobs = $this->get_customer_job_ids( $customer_id );

        if ( empty( $jobs ) ) {
            return $this->empty_notice( __( 'No reviews for this customer yet.', 'computer-repair-shop' ) );
        }

        $reviews = get_posts( array(
            'post_type'      => 'rep_reviews',
            'post_status'    => 'any',
            'posts_per_page' => -1,
            'orderby'        => 'date',
            'order'          => 'DESC',
            'meta_query'     => array(
                array(
                    'key'     => '_job_id',
                    'value'   => $jobs,
                    'compare' => 'IN',
                ),
            ),
        ) );

        if ( empty( $reviews ) ) {
            return $this->empty_notice( __( 'No reviews for this customer yet.', 'computer-repair-shop' ) );
        }

        $date_format = get_option( 'date_format' );
        $reviews_obj = ( class_exists( 'WCRB_REVIEWS' ) && method_exists( 'WCRB_REVIEWS', 'generate_star_rating' ) ) ? WCRB_REVIEWS::getInstance() : null;

        $html  = '<div class="table-responsive"><table class="table table-hover table-striped align-middle mb-0">';
        $html .= '<thead class="table-light"><tr>';
        $html .= '<th>' . esc_html__( 'Job #', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Rating', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Title', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Feedback', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Date', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Visibility', 'computer-repair-shop' ) . '</th>';
        $html .= '</tr></thead><tbody>';

        foreach ( $reviews as $review ) {
            $review_id   = $review->ID;
            $job_id      = get_post_meta( $review_id, '_job_id', true );
            $rating      = (int) get_post_meta( $review_id, '_review_rating', true );
            $feedback    = get_post_meta( $review_id, '_review_feedback', true );
            $visibility  = get_post_meta( $review_id, '_visibility', true );
            $job_number  = $job_id ? $this->get_formatted_job_number( $job_id ) : '';

            if ( $reviews_obj ) {
                $stars = $reviews_obj->generate_star_rating( $rating );
            } else {
                $stars = str_repeat( '<i class="bi bi-star-fill text-warning"></i>', max( 0, min( 5, $rating ) ) );
                $stars .= str_repeat( '<i class="bi bi-star text-muted"></i>', 5 - max( 0, min( 5, $rating ) ) );
                $stars .= '<small class="text-muted ms-1">(' . esc_html( $rating ) . '/5)</small>';
            }

            $visibility_labels = array(
                'public'    => __( 'Public', 'computer-repair-shop' ),
                'anonymous' => __( 'Anonymous', 'computer-repair-shop' ),
                'private'   => __( 'Private', 'computer-repair-shop' ),
            );
            $visibility_label = isset( $visibility_labels[ $visibility ] ) ? $visibility_labels[ $visibility ] : $visibility;

            $html .= '<tr>';
            $html .= '<td>' . ( $job_number !== '' ? '<strong>' . esc_html( $job_number ) . '</strong>' : '<span class="text-muted">&mdash;</span>' ) . '</td>';
            $html .= '<td>' . $stars . '</td>';
            $html .= '<td>' . esc_html( get_the_title( $review_id ) ) . '</td>';
            $html .= '<td>' . ( ! empty( $feedback ) ? esc_html( wp_trim_words( $feedback, 30 ) ) : '<span class="text-muted">&mdash;</span>' ) . '</td>';
            $html .= '<td>' . esc_html( get_the_date( $date_format, $review_id ) ) . '</td>';
            $html .= '<td>' . ( ! empty( $visibility_label ) ? esc_html( $visibility_label ) : '<span class="text-muted">&mdash;</span>' ) . '</td>';
            $html .= '</tr>';
        }

        $html .= '</tbody></table></div>';
        return $html;
    }

    /**
     * Communications (emails / SMS) recorded against the customer's jobs.
     */
    private function render_tab_communications( $customer_id ) {
        global $wpdb;

        $customer_id = intval( $customer_id );
        $jobs        = $this->get_customer_job_ids( $customer_id );
        $date_format = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
        $rows        = array();

        // Channel labels for the job-history "field" markers.
        $channels = array(
            '_notification_update_sms'        => array( 'SMS', 'Status update SMS' ),
            '_notification_update_email'      => array( 'Email', 'Status update email' ),
            '_booking_email_to_customer'      => array( 'Email', 'Booking confirmation' ),
            '_booking_email_to_administrator' => array( 'Email', 'Booking (admin copy)' ),
            '_history_log_email_to_customer'  => array( 'Email', 'Job log emailed to customer' ),
            '_next_service_reminder'          => array( 'Email', 'Next service reminder' ),
            '_maintenance_reminder'           => array( 'Email', 'Maintenance reminder' ),
            'payment_link_sms_sent'           => array( 'SMS', 'Payment link SMS' ),
            '_signature_email_to_customer'    => array( 'Email', 'Signature request email' ),
            '_signature_sms_to_customer'      => array( 'SMS', 'Signature request SMS' ),
        );

        if ( ! empty( $jobs ) ) {
            $placeholders  = implode( ',', array_fill( 0, count( $jobs ), '%d' ) );
            $fields        = array_keys( $channels );
            $field_holders = implode( ',', array_fill( 0, count( $fields ), '%s' ) );
            $history_table = $wpdb->prefix . 'wc_cr_job_history';

            $params = array_merge( $fields, $jobs );
            $sql    = "SELECT datetime, job_id, field, change_detail, name
                       FROM {$history_table}
                       WHERE field IN ({$field_holders}) AND job_id IN ({$placeholders})
                       ORDER BY datetime DESC
                       LIMIT 300";

            /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
            $history_rows = $wpdb->get_results( $this->prepared( $sql, $params ) );
            foreach ( (array) $history_rows as $row ) {
                if ( ! isset( $channels[ $row->field ] ) ) {
                    continue;
                }
                $channel = $channels[ $row->field ];
                $detail  = trim( wp_strip_all_tags( (string) $row->change_detail ) );

                $rows[] = array(
                    'datetime' => $row->datetime,
                    'channel'  => $channel[0],
                    'job_id'   => intval( $row->job_id ),
                    'type'     => $channel[1],
                    'detail'   => $detail !== '' ? $detail : $row->name,
                    'status'   => '',
                );
            }
        }

        // Reminder logs (keyed directly by customer).
        $reminder_table = $wpdb->prefix . 'wc_cr_reminder_logs';
        $reminder_rows  = $wpdb->get_results( $wpdb->prepare(
            "SELECT datetime, job_id, email_to, sms_to, status FROM {$reminder_table}
             WHERE customer_id = %d ORDER BY datetime DESC LIMIT 200",
            $customer_id
        ) );
        foreach ( (array) $reminder_rows as $row ) {
            $recipients = array();
            if ( ! empty( $row->email_to ) ) {
                $recipients[] = $row->email_to;
            }
            if ( ! empty( $row->sms_to ) ) {
                $recipients[] = $row->sms_to;
            }

            $channel = 'Email';
            if ( empty( $row->email_to ) && ! empty( $row->sms_to ) ) {
                $channel = 'SMS';
            } elseif ( ! empty( $row->email_to ) && ! empty( $row->sms_to ) ) {
                $channel = 'Email + SMS';
            }

            $rows[] = array(
                'datetime' => $row->datetime,
                'channel'  => $channel,
                'job_id'   => intval( $row->job_id ),
                'type'     => __( 'Reminder', 'computer-repair-shop' ),
                'detail'   => implode( ', ', $recipients ),
                'status'   => $row->status,
            );
        }

        if ( empty( $rows ) ) {
            return $this->empty_notice( __( 'No emails or SMS recorded for this customer yet.', 'computer-repair-shop' ) );
        }

        usort( $rows, function ( $a, $b ) {
            return strcmp( (string) $b['datetime'], (string) $a['datetime'] );
        } );

        $channel_badges = array(
            'Email'        => 'bg-primary-subtle text-primary-emphasis',
            'SMS'          => 'bg-success-subtle text-success-emphasis',
            'Email + SMS'  => 'bg-info-subtle text-info-emphasis',
        );

        $html  = '<div class="alert alert-info py-2 small mb-3"><i class="bi bi-info-circle me-1"></i>';
        $html .= esc_html__( 'Message bodies are not stored for automatic notifications; the channel, recipient and related job are shown where available.', 'computer-repair-shop' );
        $html .= '</div>';

        $html .= '<div class="table-responsive"><table class="table table-hover table-striped align-middle mb-0">';
        $html .= '<thead class="table-light"><tr>';
        $html .= '<th>' . esc_html__( 'Date', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Channel', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Job #', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Type', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Recipient / Detail', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Status', 'computer-repair-shop' ) . '</th>';
        $html .= '</tr></thead><tbody>';

        foreach ( $rows as $row ) {
            $badge_cls = isset( $channel_badges[ $row['channel'] ] ) ? $channel_badges[ $row['channel'] ] : 'bg-secondary-subtle text-secondary-emphasis';
            $when      = ! empty( $row['datetime'] ) ? date_i18n( $date_format, strtotime( $row['datetime'] ) ) : '';

            $html .= '<tr>';
            $html .= '<td class="text-nowrap">' . esc_html( $when ) . '</td>';
            $html .= '<td><span class="badge ' . esc_attr( $badge_cls ) . '">' . esc_html( $row['channel'] ) . '</span></td>';
            $html .= '<td>' . ( ! empty( $row['job_id'] ) ? '<strong>' . esc_html( $this->get_formatted_job_number( $row['job_id'] ) ) . '</strong>' : '<span class="text-muted">&mdash;</span>' ) . '</td>';
            $html .= '<td>' . esc_html( $row['type'] ) . '</td>';
            $html .= '<td class="text-break">' . ( ! empty( $row['detail'] ) ? esc_html( $row['detail'] ) : '<span class="text-muted">&mdash;</span>' ) . '</td>';
            $html .= '<td>' . ( ! empty( $row['status'] ) ? '<span class="badge bg-secondary-subtle text-secondary-emphasis">' . esc_html( $row['status'] ) . '</span>' : '<span class="text-muted">&mdash;</span>' ) . '</td>';
            $html .= '</tr>';
        }

        $html .= '</tbody></table></div>';
        return $html;
    }

    /**
     * Signatures the customer left + outstanding signature requests.
     */
    private function render_tab_signatures( $customer_id ) {
        $jobs = $this->get_customer_job_ids( $customer_id );

        if ( empty( $jobs ) ) {
            return $this->empty_notice( __( 'No signatures for this customer yet.', 'computer-repair-shop' ) );
        }

        $date_format = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
        $rows        = array();

        foreach ( $jobs as $job_id ) {
            $job_number = $this->get_formatted_job_number( $job_id );

            // Signed signatures are stored as serialized extra items.
            $extra_items = get_post_meta( $job_id, 'wc_job_extra_items', true );
            if ( is_string( $extra_items ) && ! empty( $extra_items ) ) {
                $extra_items = wcrb_safe_unserialize( $extra_items );
            }
            if ( is_array( $extra_items ) ) {
                foreach ( $extra_items as $item ) {
                    if ( ! is_array( $item ) || ( ! isset( $item['type'] ) || $item['type'] !== 'signature' ) ) {
                        continue;
                    }
                    $rows[] = array(
                        'job_number' => $job_number,
                        'label'      => isset( $item['label'] ) ? $item['label'] : __( 'Signature', 'computer-repair-shop' ),
                        'type'       => __( 'Signature', 'computer-repair-shop' ),
                        'status'     => __( 'Signed', 'computer-repair-shop' ),
                        'status_cls' => 'bg-success-subtle text-success-emphasis',
                        'date'       => isset( $item['date'] ) ? $item['date'] : '',
                        'file'       => isset( $item['detail'] ) ? $item['detail'] : '',
                        'description' => isset( $item['description'] ) ? $item['description'] : '',
                    );
                }
            }

            // Outstanding signature requests live in verification meta.
            $all_meta = get_post_meta( $job_id );
            if ( is_array( $all_meta ) ) {
                foreach ( $all_meta as $meta_key => $values ) {
                    if ( ! preg_match( '/^_wcrb_signature_(.+)_verification$/', $meta_key ) ) {
                        continue;
                    }
                    $completed = get_post_meta( $job_id, $meta_key . '_completed', true );
                    if ( ! empty( $completed ) ) {
                        continue;
                    }

                    $label     = get_post_meta( $job_id, $meta_key . '_label', true );
                    $type      = get_post_meta( $job_id, $meta_key . '_type', true );
                    $generated = get_post_meta( $job_id, $meta_key . '_generated', true );

                    $rows[] = array(
                        'job_number' => $job_number,
                        'label'      => ! empty( $label ) ? $label : __( 'Signature', 'computer-repair-shop' ),
                        'type'       => ! empty( $type ) ? ucfirst( $type ) : __( 'Request', 'computer-repair-shop' ),
                        'status'     => __( 'Requested', 'computer-repair-shop' ),
                        'status_cls' => 'bg-warning-subtle text-warning-emphasis',
                        'date'       => $generated,
                        'file'       => '',
                        'description' => '',
                    );
                }
            }
        }

        if ( empty( $rows ) ) {
            return $this->empty_notice( __( 'No signatures for this customer yet.', 'computer-repair-shop' ) );
        }

        $html  = '<div class="table-responsive"><table class="table table-hover table-striped align-middle mb-0">';
        $html .= '<thead class="table-light"><tr>';
        $html .= '<th>' . esc_html__( 'Job #', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Type', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Label', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Status', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Date', 'computer-repair-shop' ) . '</th>';
        $html .= '<th class="text-end">' . esc_html__( 'View', 'computer-repair-shop' ) . '</th>';
        $html .= '</tr></thead><tbody>';

        foreach ( $rows as $row ) {
            $when = ! empty( $row['date'] ) ? date_i18n( $date_format, strtotime( $row['date'] ) ) : '';

            $html .= '<tr>';
            $html .= '<td><strong>' . esc_html( $row['job_number'] ) . '</strong></td>';
            $html .= '<td>' . esc_html( $row['type'] ) . '</td>';
            $html .= '<td>' . esc_html( $row['label'] ) . '</td>';
            $html .= '<td><span class="badge ' . esc_attr( $row['status_cls'] ) . '">' . esc_html( $row['status'] ) . '</span></td>';
            $html .= '<td class="text-nowrap">' . ( $when !== '' ? esc_html( $when ) : '<span class="text-muted">&mdash;</span>' ) . '</td>';
            $html .= '<td class="text-end">';
            if ( ! empty( $row['file'] ) ) {
                $html .= '<a class="btn btn-sm btn-outline-secondary" href="' . esc_url( $row['file'] ) . '" target="_blank"><i class="bi bi-image me-1"></i>' . esc_html__( 'View', 'computer-repair-shop' ) . '</a>';
            } else {
                $html .= '<span class="text-muted">&mdash;</span>';
            }
            $html .= '</td>';
            $html .= '</tr>';
        }

        $html .= '</tbody></table></div>';
        return $html;
    }

    /**
     * Notes list (wrapped so it can be refreshed after adding a note).
     */
    /**
     * Notes tab: category filter toolbar + list (the list alone is refreshed via AJAX).
     */
    private function render_notes_panel( $customer_id ) {
        $categories = $this->get_note_categories();

        $html  = '<div class="wcrb-notes-panel">';
        $html .= '<div class="wcrb-notes-toolbar d-flex flex-wrap align-items-center gap-2 mb-3">';
        $html .= '<label for="wcrbNoteFilter" class="form-label mb-0 small text-muted"><i class="bi bi-funnel me-1"></i>' . esc_html__( 'Filter by category', 'computer-repair-shop' ) . '</label>';
        $html .= '<select id="wcrbNoteFilter" class="form-select form-select-sm w-auto">';
        $html .= '<option value="all">' . esc_html__( 'All categories', 'computer-repair-shop' ) . '</option>';
        foreach ( $categories as $key => $label ) {
            $html .= '<option value="' . esc_attr( $key ) . '">' . esc_html( $label ) . '</option>';
        }
        $html .= '</select>';
        $html .= '</div>';
        $html .= $this->render_notes_list( $customer_id );
        $html .= '</div>';

        return $html;
    }

    private function render_notes_list( $customer_id ) {
        global $wpdb;

        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$this->notes_table} WHERE customer_id = %d ORDER BY note_id DESC LIMIT 200",
            $customer_id
        ) );

        $html = '<div class="wcrb-notes-list" id="wcrbNotesList">';

        if ( empty( $rows ) ) {
            $html .= $this->empty_notice( __( 'No notes for this customer yet.', 'computer-repair-shop' ) );
        } else {
            foreach ( $rows as $row ) {
                $category = $this->normalize_note_category( isset( $row->type ) ? $row->type : '' );

                $author = '';
                if ( ! empty( $row->created_by ) ) {
                    $author_user = get_userdata( $row->created_by );
                    if ( $author_user ) {
                        $author = $this->get_customer_display_name( $author_user );
                        if ( $author === '' ) {
                            $author = $author_user->display_name;
                        }
                    }
                }

                $html .= '<div class="wcrb-note" data-category="' . esc_attr( $category ) . '">';
                $html .= '<div class="wcrb-note-head mb-1"><span class="badge bg-secondary-subtle text-secondary-emphasis">' . esc_html( $this->get_note_category_label( $category ) ) . '</span></div>';
                $html .= '<div class="wcrb-note-body">' . nl2br( esc_html( $row->note ) ) . '</div>';
                $html .= '<div class="wcrb-note-meta small text-muted">';
                if ( $author !== '' ) {
                    $html .= '<i class="bi bi-person me-1"></i>' . esc_html( $author );
                }
                if ( ! empty( $row->created_at ) ) {
                    $html .= ' <span class="ms-2"><i class="bi bi-clock me-1"></i>' . esc_html( mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $row->created_at ) ) . '</span>';
                }
                $html .= '</div></div>';
            }
        }

        $html .= '</div>';
        return $html;
    }

    /**
     * Render editable customer fields with the same markup used by the dashboard
     * "Add Device" modal (col-md-6 / form-label / form-control / invalid-feedback).
     */
    private function render_customer_form_fields( $field_configs, $field_values, $visibility = 'staff' ) {
        $html = '';

        if ( empty( $field_configs ) ) {
            return $html;
        }

        uasort( $field_configs, function( $a, $b ) {
            $ao = isset( $a['order'] ) ? intval( $a['order'] ) : 0;
            $bo = isset( $b['order'] ) ? intval( $b['order'] ) : 0;
            return $ao <=> $bo;
        } );

        foreach ( $field_configs as $key => $config ) {
            $field_visibility = isset( $config['visibility'] ) ? $config['visibility'] : 'customer';
            if ( $field_visibility === 'disable' ) {
                continue;
            }
            if ( $visibility === 'customer' && $field_visibility !== 'customer' ) {
                continue;
            }

            $label       = isset( $config['label'] ) ? $config['label'] : ucfirst( $key );
            $placeholder = isset( $config['placeholder'] ) ? $config['placeholder'] : '';
            $type        = isset( $config['type'] ) ? $config['type'] : 'text';
            $required    = ( isset( $config['required'] ) && $config['required'] === 'required' );
            $value       = isset( $field_values[ $key ] ) ? $field_values[ $key ] : '';
            $input_type  = ( $type === 'phone' ) ? 'tel' : $type;
            $field_id    = 'wcrb-field-' . $key;

            $html .= '<div class="col-md-6">';
            $html .= '<label for="' . esc_attr( $field_id ) . '" class="form-label">' . esc_html( $label ) . ( $required ? ' *' : '' ) . '</label>';

            switch ( $type ) {
                case 'textarea':
                    $html .= '<textarea class="form-control" id="' . esc_attr( $field_id ) . '" name="' . esc_attr( $key ) . '" rows="3" placeholder="' . esc_attr( $placeholder ) . '"' . ( $required ? ' required' : '' ) . '>' . esc_textarea( $value ) . '</textarea>';
                    break;

                case 'countries':
                    $html .= '<select class="form-select" id="' . esc_attr( $field_id ) . '" name="' . esc_attr( $key ) . '"' . ( $required ? ' required' : '' ) . '>';
                    $html .= '<option value="">' . esc_html__( 'Select Country', 'computer-repair-shop' ) . '</option>';
                    if ( function_exists( 'wcrb_countries_array' ) ) {
                        foreach ( (array) wcrb_countries_array() as $code => $country_name ) {
                            $selected = ( $value === $code || $value === $country_name ) ? ' selected="selected"' : '';
                            $html    .= '<option value="' . esc_attr( $code ) . '"' . $selected . '>' . esc_html( $country_name ) . '</option>';
                        }
                    }
                    $html .= '</select>';
                    break;

                default:
                    $html .= '<input type="' . esc_attr( $input_type ) . '" class="form-control" id="' . esc_attr( $field_id ) . '" name="' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '" placeholder="' . esc_attr( $placeholder ) . '"' . ( $required ? ' required' : '' ) . '>';
                    break;
            }

            if ( $required ) {
                $html .= '<div class="invalid-feedback">' . sprintf( /* translators: %s: field label */ esc_html__( 'Please provide %s.', 'computer-repair-shop' ), esc_html( strtolower( $label ) ) ) . '</div>';
            }

            $html .= '</div>';
        }

        return $html;
    }

    private function render_add_note_modal( $customer_id ) {
        $html  = '<div class="modal fade" id="wcrbAddNoteModal" tabindex="-1" aria-hidden="true">';
        $html .= '<div class="modal-dialog"><div class="modal-content">';
        $html .= '<form id="wcrbAddNoteForm" class="needs-validation" novalidate>';
        $html .= '<div class="modal-header"><h5 class="modal-title">' . esc_html__( 'Add Note', 'computer-repair-shop' ) . '</h5>';
        $html .= '<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>';
        $html .= '<div class="modal-body">';
        $html .= '<div class="wcrb-form-msg"></div>';
        $html .= '<input type="hidden" name="customer_id" value="' . esc_attr( $customer_id ) . '">';
        $html .= '<label for="wcrbNoteCategory" class="form-label">' . esc_html__( 'Category', 'computer-repair-shop' ) . '</label>';
        $html .= '<select id="wcrbNoteCategory" name="category" class="form-select mb-3">';
        foreach ( $this->get_note_categories() as $preset_key => $preset_label ) {
            $preset_text = $this->get_note_preset_text( $preset_key );
            $html .= '<option value="' . esc_attr( $preset_key ) . '" data-note="' . esc_attr( $preset_text ) . '"' . selected( $preset_key, 'general', false ) . '>' . esc_html( $preset_label ) . '</option>';
        }
        $html .= '</select>';
        $html .= '<label for="wcrbNoteText" class="form-label">' . esc_html__( 'Note', 'computer-repair-shop' ) . ' *</label>';
        $html .= '<textarea id="wcrbNoteText" name="note" class="form-control" rows="4" required placeholder="' . esc_attr__( 'Write a private note about this customer…', 'computer-repair-shop' ) . '"></textarea>';
        $html .= '<div class="invalid-feedback">' . esc_html__( 'Please enter a note.', 'computer-repair-shop' ) . '</div>';
        $html .= '</div>';
        $html .= '<div class="modal-footer">';
        $html .= '<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">' . esc_html__( 'Close', 'computer-repair-shop' ) . '</button>';
        $html .= '<button type="submit" class="btn btn-primary">' . esc_html__( 'Save Note', 'computer-repair-shop' ) . '</button>';
        $html .= '</div></form></div></div></div>';
        return $html;
    }

    private function render_edit_customer_modal( $customer_id ) {
        $crm               = WCRB_CUSTOMERS_MANAGEMENT::getInstance();
        $default_fields    = $crm->get_default_customer_fields();
        $additional_fields = get_option( 'wcrb_saved_additional_customer_fields', array() );

        $values = array();
        foreach ( $default_fields as $key => $cfg ) {
            $values[ $key ] = $this->get_customer_field_value( $customer_id, $key );
        }
        foreach ( (array) $additional_fields as $key => $cfg ) {
            $values[ $key ] = $this->get_customer_field_value( $customer_id, $key );
        }

        $html  = '<div class="modal fade" id="wcrbEditCustomerModal" tabindex="-1" aria-hidden="true">';
        $html .= '<div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content">';
        $html .= '<form id="wcrbEditCustomerForm" class="needs-validation" novalidate>';
        $html .= '<div class="modal-header"><h5 class="modal-title">' . esc_html__( 'Edit Customer', 'computer-repair-shop' ) . '</h5>';
        $html .= '<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>';
        $html .= '<div class="modal-body">';
        $html .= '<div class="wcrb-form-msg"></div>';
        $html .= '<input type="hidden" name="customer_id" value="' . esc_attr( $customer_id ) . '">';
        $html .= '<div class="row g-3">';
        $html .= $this->render_customer_form_fields( $default_fields, $values, 'staff' );
        $html .= $this->render_customer_form_fields( (array) $additional_fields, $values, 'staff' );
        $html .= '</div>';
        $html .= '</div>';
        $html .= '<div class="modal-footer">';
        $html .= '<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">' . esc_html__( 'Close', 'computer-repair-shop' ) . '</button>';
        $html .= '<button type="submit" class="btn btn-primary">' . esc_html__( 'Save Customer', 'computer-repair-shop' ) . '</button>';
        $html .= '</div></form></div></div></div>';
        return $html;
    }

    /**
     * Modal markup for creating a brand new customer with the full field set.
     */
    public function render_add_customer_modal() {
        $crm               = WCRB_CUSTOMERS_MANAGEMENT::getInstance();
        $default_fields    = $crm->get_default_customer_fields();
        $additional_fields = get_option( 'wcrb_saved_additional_customer_fields', array() );

        $html  = '<div class="modal fade" id="wcrbAddCustomerModal" tabindex="-1" aria-hidden="true">';
        $html .= '<div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content">';
        $html .= '<form id="wcrbAddCustomerForm" class="needs-validation" novalidate>';
        $html .= '<div class="modal-header"><h5 class="modal-title">' . esc_html__( 'Add Customer', 'computer-repair-shop' ) . '</h5>';
        $html .= '<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>';
        $html .= '<div class="modal-body">';
        $html .= '<div class="wcrb-form-msg"></div>';
        $html .= '<div class="row g-3">';
        $html .= $this->render_customer_form_fields( $default_fields, array(), 'staff' );
        $html .= $this->render_customer_form_fields( (array) $additional_fields, array(), 'staff' );
        $html .= '</div>';
        $html .= '</div>';
        $html .= '<div class="modal-footer">';
        $html .= '<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">' . esc_html__( 'Close', 'computer-repair-shop' ) . '</button>';
        $html .= '<button type="submit" class="btn btn-primary">' . esc_html__( 'Add Customer', 'computer-repair-shop' ) . '</button>';
        $html .= '</div></form></div></div></div>';
        return $html;
    }

    // ---------------------------------------------------------------------
    // AJAX handlers
    // ---------------------------------------------------------------------

    public function ajax_load_more() {
        $this->verify_request();

        $offset = isset( $_POST['offset'] ) ? intval( $_POST['offset'] ) : 0;
        $search = isset( $_POST['search'] ) ? sanitize_text_field( wp_unslash( $_POST['search'] ) ) : '';

        $batch  = $this->get_customers_batch( $offset, $this->per_page, $search );
        $counts = $this->get_job_counts( wp_list_pluck( $batch['rows'], 'ID' ) );
        $loaded = $offset + count( $batch['rows'] );

        wp_send_json_success( array(
            'html'     => $this->render_customer_items( $batch['rows'], $counts ),
            'total'    => $batch['total'],
            'loaded'   => $loaded,
            'has_more' => ( $loaded < $batch['total'] ),
        ) );
    }

    public function ajax_get_customer_detail() {
        $this->verify_request();

        $customer_id = isset( $_POST['customer_id'] ) ? intval( $_POST['customer_id'] ) : 0;
        if ( ! $this->is_customer( $customer_id ) ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Customer not found.', 'computer-repair-shop' ) ) );
        }

        wp_send_json_success( array(
            'html'        => $this->render_customer_detail( $customer_id ),
            'customer_id' => $customer_id,
        ) );
    }

    public function ajax_add_customer_note() {
        $this->verify_request( true );
        global $wpdb;

        $customer_id = isset( $_POST['customer_id'] ) ? intval( $_POST['customer_id'] ) : 0;
        if ( ! $this->is_customer( $customer_id ) ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Customer not found.', 'computer-repair-shop' ) ) );
        }

        $note = isset( $_POST['note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['note'] ) ) : '';
        if ( trim( $note ) === '' ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Please enter a note.', 'computer-repair-shop' ) ) );
        }

        $category = isset( $_POST['category'] ) ? sanitize_text_field( wp_unslash( $_POST['category'] ) ) : 'general';
        $category = $this->normalize_note_category( $category );

        $inserted = $wpdb->insert(
            $this->notes_table,
            array(
                'customer_id' => $customer_id,
                'note'        => $note,
                'type'        => $category,
                'created_by'  => get_current_user_id(),
                'created_at'  => current_time( 'mysql' ),
            ),
            array( '%d', '%s', '%s', '%d', '%s' )
        );

        if ( $inserted === false ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Could not save the note. Please try again.', 'computer-repair-shop' ) ) );
        }

        wp_send_json_success( array(
            'message' => esc_html__( 'Note added.', 'computer-repair-shop' ),
            'html'    => $this->render_notes_list( $customer_id ),
        ) );
    }

    public function ajax_save_customer() {
        $this->verify_request( true );

        $customer_id = isset( $_POST['customer_id'] ) ? intval( $_POST['customer_id'] ) : 0;
        if ( ! $this->is_customer( $customer_id ) ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Customer not found.', 'computer-repair-shop' ) ) );
        }

        $crm                = WCRB_CUSTOMERS_MANAGEMENT::getInstance();
        $customer_fields    = $crm->return_expected_fields( 'customer' );
        $customer_visible   = wp_list_pluck( $customer_fields, 'field_name' );
        $staff_fields       = $crm->return_expected_fields( 'staff' );

        // Values for the standard (customer-visible) fields are handled by create_or_update_customer().
        $data         = array();
        $staff_only   = array();

        foreach ( $staff_fields as $field ) {
            $name = $field['field_name'];
            if ( ! isset( $_POST[ $name ] ) ) {
                continue;
            }
            $raw = wp_unslash( $_POST[ $name ] );

            if ( in_array( $name, $customer_visible, true ) ) {
                $data[ $name ] = $raw;
            } else {
                $staff_only[ $name ] = $raw;
            }
        }

        if ( empty( $data ) ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Nothing to update.', 'computer-repair-shop' ) ) );
        }

        $result = $crm->create_or_update_customer( $data, $customer_id );
        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }

        // Staff-only custom fields are not processed by create_or_update_customer().
        foreach ( $staff_only as $name => $value ) {
            update_user_meta( $result, $name, sanitize_textarea_field( $value ) );
        }

        wp_send_json_success( array(
            'message'     => esc_html__( 'Customer updated.', 'computer-repair-shop' ),
            'html'        => $this->render_customer_detail( $customer_id ),
            'customer_id' => $customer_id,
        ) );
    }

    public function ajax_add_customer() {
        $this->verify_request( true );

        $crm              = WCRB_CUSTOMERS_MANAGEMENT::getInstance();
        $customer_fields  = $crm->return_expected_fields( 'customer' );
        $customer_visible = wp_list_pluck( $customer_fields, 'field_name' );
        $staff_fields     = $crm->return_expected_fields( 'staff' );

        $data       = array();
        $staff_only = array();

        foreach ( $staff_fields as $field ) {
            $name = $field['field_name'];
            if ( ! isset( $_POST[ $name ] ) ) {
                continue;
            }
            $raw = wp_unslash( $_POST[ $name ] );

            if ( in_array( $name, $customer_visible, true ) ) {
                $data[ $name ] = $raw;
            } else {
                $staff_only[ $name ] = $raw;
            }
        }

        if ( empty( $data ) ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Please fill in the customer details.', 'computer-repair-shop' ) ) );
        }

        $result = $crm->create_or_update_customer( $data, 0 );
        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }

        foreach ( $staff_only as $name => $value ) {
            update_user_meta( $result, $name, sanitize_textarea_field( $value ) );
        }

        $batch  = $this->get_customers_batch( 0, $this->per_page, '' );
        $counts = $this->get_job_counts( wp_list_pluck( $batch['rows'], 'ID' ) );

        wp_send_json_success( array(
            'message'     => esc_html__( 'Customer added.', 'computer-repair-shop' ),
            'customer_id' => $result,
            'html'        => $this->render_customer_items( $batch['rows'], $counts ),
            'total'       => $batch['total'],
            'loaded'      => count( $batch['rows'] ),
            'detail'      => $this->render_customer_detail( $result ),
        ) );
    }
}
