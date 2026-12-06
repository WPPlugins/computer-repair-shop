<?php
/**
 * Front-end Job Editor.
 *
 * Renders the modern tabbed job editing screen at
 * ?screen=edit-job&job_id=... inside the RepairBuddy dashboard.
 *
 * Saving re-uses the exact admin pipeline (wc_jobs_features_save_box) by
 * posting the form to wp-admin/post.php, then redirecting back to the
 * front-end editor. This keeps all side effects (stock, SMS, emails,
 * history, signatures) identical to the wp-admin editor.
 *
 * @package computer-repair-shop
 */

defined( 'ABSPATH' ) || exit;

class WCRB_JOB_EDITOR {

    private static $instance = null;

    /** Staff roles allowed to use the job editor. */
    private $staff_roles = array( 'administrator', 'store_manager', 'technician' );

    /** Line-item signature captured before a front-end save (for history). */
    private $items_before = null;

    /** Post currently being rendered (a job or an estimate). */
    private $rendered_id = 0;

    public static function getInstance() {
        if ( self::$instance === null ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct() {
        // Create a new job when the editor is opened without a job_id.
        add_action( 'template_redirect', array( $this, 'maybe_create_new_job' ) );

        // Same for a new estimate (screen=edit-estimate, no job_id).
        add_action( 'template_redirect', array( $this, 'maybe_create_new_estimate' ) );

        // Security guard that runs before wc_jobs_features_save_box (priority 10).
        add_action( 'save_post', array( $this, 'guard_frontend_save' ), 1 );

        // Log line-item changes after the save pipeline has re-inserted them (priority 10).
        add_action( 'save_post', array( $this, 'log_item_changes' ), 20 );

        // Send the user back to the front-end editor after a front-end save.
        add_filter( 'redirect_post_location', array( $this, 'redirect_after_save' ), 10, 2 );

        // Notes tab (internal staff notes stored on the job).
        add_action( 'wp_ajax_wcrb_add_job_note', array( $this, 'ajax_add_job_note' ) );
        add_action( 'wp_ajax_wcrb_delete_job_note', array( $this, 'ajax_delete_job_note' ) );

        // Attachments tab (Attach Fields & Files stored in wc_job_extra_items).
        add_action( 'wp_ajax_wcrb_job_editor_add_extra_field', array( $this, 'ajax_add_job_extra_field' ) );
        add_action( 'wp_ajax_wcrb_job_editor_delete_extra_field', array( $this, 'ajax_delete_job_extra_field' ) );

        // Attachments dropzone: upload a dropped file and return its URL.
        add_action( 'wp_ajax_wcrb_job_editor_upload_file', array( $this, 'ajax_upload_job_file' ) );

        // History tab (manual log via the shared history logger).
        add_action( 'wp_ajax_wcrb_job_editor_add_history', array( $this, 'ajax_add_job_history' ) );

        // Appointments tab.
        add_action( 'wp_ajax_wcrb_job_editor_add_appointment', array( $this, 'ajax_add_job_appointment' ) );

        // Expenses tab (list refresh; adding reuses the existing wcrb_add_expense endpoint).
        add_action( 'wp_ajax_wcrb_job_editor_get_expenses', array( $this, 'ajax_get_job_expenses' ) );

        // Feedback tab (list refresh; requesting reuses the existing wcrb_request_feedback endpoint).
        add_action( 'wp_ajax_wcrb_job_editor_get_feedback', array( $this, 'ajax_get_job_feedback' ) );

        // Customer tab: create a customer + refresh the customer panel (no page reload).
        add_action( 'wp_ajax_wcrb_job_editor_add_customer', array( $this, 'ajax_add_job_customer' ) );
        add_action( 'wp_ajax_wcrb_job_editor_customer_panel', array( $this, 'ajax_customer_panel' ) );
        add_action( 'wp_ajax_wcrb_job_editor_customer_edit_fields', array( $this, 'ajax_customer_edit_fields' ) );
        add_action( 'wp_ajax_wcrb_job_editor_save_customer', array( $this, 'ajax_save_job_customer' ) );

        // Devices tab: evaluation row for a device that has not been saved yet.
        add_action( 'wp_ajax_wcrb_job_editor_device_eval_row', array( $this, 'ajax_device_eval_row' ) );

        // Devices tab: persist just the device rows so a new device becomes a saved device.
        add_action( 'wp_ajax_wcrb_job_editor_save_devices', array( $this, 'ajax_save_devices' ) );

        // Save the whole job/estimate from the front-end editor without going through
        // wp-admin. wp-admin/post.php requires the `edit_posts` capability, which the
        // technician role does not have, so the old form submit bounced technicians
        // out to WooCommerce's My Account page instead of saving.
        add_action( 'wp_ajax_wcrb_job_editor_save_job', array( $this, 'ajax_save_job' ) );

        // Items tab: rebuild the per-device Parts/Services pickers after a device
        // is added or edited on the Devices tab.
        add_action( 'wp_ajax_wcrb_job_editor_device_pickers', array( $this, 'ajax_device_pickers' ) );

        // Devices tab: the customer's own devices, for the picker in the card header.
        add_action( 'wp_ajax_wcrb_job_editor_customer_devices', array( $this, 'ajax_customer_devices' ) );

        // Items tab: remember recently used catalog items (per user).
        add_action( 'wp_ajax_wcrb_job_editor_record_recent', array( $this, 'ajax_record_recent_item' ) );

        // Payments tab: refresh the payments list (after validity toggle / payment link).
        add_action( 'wp_ajax_wcrb_job_editor_get_payments', array( $this, 'ajax_get_payments' ) );
        // Discount save (Pro): updates the job total, footer pills and sidebar in one call.
        add_action( 'wp_ajax_wcrb_job_editor_save_discount', array( $this, 'ajax_save_discount' ) );

        // Footer totals + Job History refresh (after payments / items / notes change).
        add_action( 'wp_ajax_wcrb_job_editor_get_totals', array( $this, 'ajax_get_totals' ) );
        add_action( 'wp_ajax_wcrb_job_editor_get_history', array( $this, 'ajax_get_history' ) );

        // Technicians tab: re-render the technician select after adding a technician.
        add_action( 'wp_ajax_wcrb_job_editor_technician_select', array( $this, 'ajax_get_technician_select' ) );
    }

    // ---------------------------------------------------------------------
    // Access control
    // ---------------------------------------------------------------------

    /**
     * Is the current user one of the staff roles allowed in this editor?
     */
    public function user_is_staff() {
        // A network Super Admin may hold no role at all, so the shared helper is
        // used here: asking about `administrator` also answers yes for one.
        return wcrb_user_has_role( $this->staff_roles );
    }

    /**
     * Is the current user a manager (administrator / store_manager)?
     *
     * Editing an existing customer record stays manager-only: the edit form can
     * change a customer's e-mail and address, which is the same data guests were
     * previously able to overwrite through the booking form. Technicians may add
     * a customer and pick one for a job (see user_can_add_customer()).
     */
    public function user_is_manager() {
        return wcrb_user_is_manager();
    }

    /**
     * May the current user create a customer from the job / estimate editor?
     *
     * Staff only. Technicians need to be able to take a walk-in booking, so they
     * can add a customer and attach it to the job they are working on. They still
     * cannot edit an existing customer's stored details.
     *
     * @return bool
     */
    public function user_can_add_customer() {
        return (bool) $this->user_is_staff();
    }

    /**
     * Can the current user edit this specific job?
     *
     * Customers are refused even for their own jobs (they have no access to
     * this menu), and technicians only get jobs they are currently assigned
     * to (authorship is irrelevant).
     */
    public function user_can_edit_job( $job_id ) {
        $job_id = intval( $job_id );

        if ( ! is_user_logged_in() || ! $this->user_is_staff() ) {
            return false;
        }

        if ( 'rep_jobs' !== get_post_type( $job_id ) ) {
            return false;
        }

        $dashboard = WCRB_MYACCOUNT_DASHBOARD::getInstance();
        return (bool) $dashboard->have_job_access( $job_id );
    }

    /**
     * Is this post an estimate?
     *
     * @param int $post_id Post ID.
     * @return bool
     */
    private function is_estimate( $post_id ) {
        return ( 'rep_estimates' === get_post_type( intval( $post_id ) ) );
    }

    /**
     * Are the Pro-only editor features available on this install?
     *
     * Gates: the attachments dropzone (+ extra fields), appointments, adding notes,
     * editing the customer, and converting an estimate into a repair job.
     *
     * @return bool
     */
    private function has_pro() {
        return ( function_exists( 'wc_rs_license_state' ) && wc_rs_license_state() );
    }

    /**
     * The shared "Pro feature! Plugin activation required." notice used by every
     * gated editor widget. Hidden by default so a gated control can reveal it on
     * click; pass `true` where the control is removed altogether, so the notice has
     * to be visible straight away.
     *
     * @param bool $visible Render it visible instead of hidden.
     * @param string $id Optional element id, used as the click target of a gated control.
     * @return string
     */
    private function pro_notice_block( $visible = false, $id = '' ) {
        $style = $visible ? '' : ' style="display:none;"';
        $id_attr = ( '' !== $id ) ? ' id="' . esc_attr( $id ) . '"' : '';
        return '<div class="wcrb-pro-notice"' . $id_attr . $style . '>' . wcrb_pro_required_notice() . '</div>';
    }

    /**
     * Can the current user edit this specific estimate?
     *
     * Same shape as user_can_edit_job(): admins/store managers get any estimate,
     * technicians only those whose `_technician` contains them. Authorship is
     * deliberately irrelevant, so an admin reassigning an estimate also removes
     * the original technician's access.
     */
    public function user_can_edit_estimate( $estimate_id ) {
        $estimate_id = intval( $estimate_id );

        if ( ! is_user_logged_in() || ! $this->user_is_staff() ) {
            return false;
        }

        if ( 'rep_estimates' !== get_post_type( $estimate_id ) ) {
            return false;
        }

        $dashboard = WCRB_MYACCOUNT_DASHBOARD::getInstance();
        return (bool) $dashboard->have_job_access( $estimate_id );
    }

    /**
     * Access check for whichever order type this post is (job or estimate).
     */
    public function user_can_edit_order( $post_id ) {
        $post_id = intval( $post_id );

        return $this->is_estimate( $post_id )
            ? $this->user_can_edit_estimate( $post_id )
            : $this->user_can_edit_job( $post_id );
    }

    /**
     * Estimates lock once the customer has approved or rejected them.
     *
     * Jobs never lock.
     */
    public function order_is_locked( $post_id ) {
        $post_id = intval( $post_id );

        if ( ! $this->is_estimate( $post_id ) ) {
            return false;
        }

        $status = get_post_meta( $post_id, '_wc_estimate_status', true );

        return in_array( $status, array( 'approved', 'rejected' ), true );
    }

    /**
     * Can the current user WRITE to this post? Access plus not-locked.
     *
     * Used by every AJAX handler so a locked estimate cannot be modified.
     */
    public function order_is_editable( $post_id ) {
        $post_id = intval( $post_id );

        return ( $this->user_can_edit_order( $post_id ) && ! $this->order_is_locked( $post_id ) );
    }

    /**
     * Build the front-end editor URL for a job.
     */
    public function get_editor_url( $job_id, $extra = array() ) {
        $page_id = get_option( 'wc_rb_my_account_page_id' );
        $base    = $page_id ? get_permalink( $page_id ) : home_url( '/' );

        $args = array(
            'screen' => 'edit-job',
            'job_id' => $job_id,
        );

        if ( ! empty( $extra ) ) {
            $args = array_merge( $args, $extra );
        }

        return add_query_arg( $args, $base );
    }

    /**
     * Front-end print-screen URL (reuses the dashboard's print-screen template).
     *
     * @param int $job_id Job post ID.
     * @return string
     */
    public function get_print_screen_url( $job_id ) {
        $job_id  = intval( $job_id );
        $page_id = get_option( 'wc_rb_my_account_page_id' );
        $base    = $page_id ? get_permalink( $page_id ) : home_url( '/' );

        // The invoice/receipt templates read $_GET['wc_case_number'] directly,
        // so it must be present (matches the jobs-list print links).
        $case_number = get_post_meta( $job_id, '_case_number', true );
        if ( '' === $case_number || null === $case_number ) {
            $case_number = get_the_title( $job_id );
        }

        return add_query_arg( array(
            'screen'         => 'print-screen',
            'job_id'         => $job_id,
            'wc_case_number' => $case_number,
            'data-security'  => wp_create_nonce( 'wcrb_nonce_printscreen' ),
        ), $base );
    }

    /**
     * On template redirect, if the editor is opened with no job_id and the user
     * is staff, create a fresh draft job and redirect to its editor URL.
     * (Technicians get themselves assigned automatically.)
     */
    public function maybe_create_new_job() {
        if ( is_admin() ) {
            return;
        }

        if ( ! isset( $_GET['screen'] ) || 'edit-job' !== sanitize_text_field( $_GET['screen'] ) ) {
            return;
        }

        if ( isset( $_GET['job_id'] ) && intval( $_GET['job_id'] ) > 0 ) {
            return;
        }

        if ( ! is_user_logged_in() || ! $this->user_is_staff() ) {
            return;
        }

        if ( ! is_singular() || ! has_shortcode( (string) get_post()->post_content, 'wc_cr_my_account' ) ) {
            return;
        }

        $new_id = 0;

        // Reuse the current user's newest empty draft unless a fresh job was
        // explicitly requested with &new=1.
        if ( empty( $_GET['new'] ) ) {
            $new_id = $this->find_reusable_draft();
        }

        if ( ! $new_id ) {
            $new_id = $this->create_new_job();
        }

        if ( $new_id ) {
            wp_safe_redirect( $this->get_editor_url( $new_id ) );
            exit;
        }
    }

    /**
     * Newest existing empty draft job authored by the current user, or 0.
     *
     * "Empty" means no line items, no devices and no attached items, so a job
     * the user has not really started can be continued instead of duplicated.
     *
     * @return int Job ID or 0 when nothing reusable exists.
     */
    private function find_reusable_draft() {
        global $wpdb;

        $drafts = get_posts( array(
            'post_type'        => 'rep_jobs',
            'post_status'      => 'draft',
            'author'           => get_current_user_id(),
            'orderby'          => 'date',
            'order'            => 'DESC',
            'posts_per_page'   => 10,
            'no_found_rows'    => true,
            // Keep WPML/Polylang posts_* filters out of the draft lookup so the user's
            // own draft is not hidden by the current language filter. VIP-only rule;
            // this plugin is self-hosted, and the scan below needs the unfiltered set.
            // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.SuppressFilters_suppress_filters
            'suppress_filters' => true,
        ) );

        if ( empty( $drafts ) ) {
            return 0;
        }

        $items_table = $wpdb->prefix . 'wc_cr_order_items';

        foreach ( $drafts as $draft ) {
            $job_id = (int) $draft->ID;

            $item_count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$items_table} WHERE order_id = %d", $job_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            if ( $item_count > 0 ) {
                continue;
            }

            if ( ! empty( get_post_meta( $job_id, '_wc_device_data', true ) ) ) {
                continue;
            }

            if ( ! empty( get_post_meta( $job_id, 'wc_job_extra_items', true ) ) ) {
                continue;
            }

            return $job_id;
        }

        return 0;
    }

    /**
     * Create a new draft job for the current staff user.
     *
     * @return int New job ID or 0 on failure.
     */
    public function create_new_job() {
        if ( ! is_user_logged_in() || ! $this->user_is_staff() ) {
            return 0;
        }

        $post_id = wp_insert_post( array(
            'post_type'   => 'rep_jobs',
            'post_status' => 'draft',
            'post_author' => get_current_user_id(),
        ), true );

        if ( is_wp_error( $post_id ) || ! $post_id ) {
            return 0;
        }

        $case = function_exists( 'wc_generate_random_case_num' ) ? wc_generate_random_case_num() : ( 'JOB-' . $post_id );

        update_post_meta( $post_id, '_case_number', $case );
        update_post_meta( $post_id, '_order_id', $post_id );
        update_post_meta( $post_id, '_can_review_it', 'YES' );

        // Default walk-in customer (same behaviour as the backend for new jobs).
        $default_customer = get_option( 'wcrb_default_customer' );
        if ( ! empty( $default_customer ) ) {
            update_post_meta( $post_id, '_customer', (int) $default_customer );
        }

        wp_update_post( array( 'ID' => $post_id, 'post_title' => $case ) );

        // Technicians are assigned to the job they create; they cannot assign others.
        $roles      = (array) wp_get_current_user()->roles;
        $is_manager = (bool) array_intersect( $roles, array( 'administrator', 'store_manager' ) );
        if ( ! $is_manager && in_array( 'technician', $roles, true ) ) {
            update_post_meta( $post_id, '_technician', array( (string) get_current_user_id() ) );
        }

        return $post_id;
    }

    /**
     * Create a new draft estimate when the front-end editor is opened without an id.
     *
     * Mirrors maybe_create_new_job() — same reuse-a-draft behaviour, but for
     * rep_estimates and the edit-estimate screen.
     */
    public function maybe_create_new_estimate() {
        if ( is_admin() ) {
            return;
        }

        if ( ! isset( $_GET['screen'] ) || 'edit-estimate' !== sanitize_text_field( $_GET['screen'] ) ) {
            return;
        }

        if ( isset( $_GET['job_id'] ) && intval( $_GET['job_id'] ) > 0 ) {
            return;
        }

        if ( ! is_user_logged_in() || ! $this->user_is_staff() ) {
            return;
        }

        if ( ! is_singular() || ! has_shortcode( (string) get_post()->post_content, 'wc_cr_my_account' ) ) {
            return;
        }

        $new_id = 0;

        if ( empty( $_GET['new'] ) ) {
            $new_id = $this->find_reusable_estimate_draft();
        }

        if ( ! $new_id ) {
            $new_id = $this->create_new_estimate();
        }

        if ( $new_id ) {
            wp_safe_redirect( $this->get_estimate_editor_url( $new_id ) );
            exit;
        }
    }

    /**
     * Newest empty draft estimate authored by the current user, or 0.
     *
     * @return int
     */
    private function find_reusable_estimate_draft() {
        global $wpdb;

        $drafts = get_posts( array(
            'post_type'        => 'rep_estimates',
            'post_status'      => 'draft',
            'author'           => get_current_user_id(),
            'orderby'          => 'date',
            'order'            => 'DESC',
            'posts_per_page'   => 10,
            'no_found_rows'    => true,
            // Keep WPML/Polylang posts_* filters out of the draft lookup so the user's
            // own draft is not hidden by the current language filter. VIP-only rule;
            // this plugin is self-hosted, and the scan below needs the unfiltered set.
            // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.SuppressFilters_suppress_filters
            'suppress_filters' => true,
        ) );

        if ( empty( $drafts ) ) {
            return 0;
        }

        $items_table = $wpdb->prefix . 'wc_cr_order_items';

        foreach ( $drafts as $draft ) {
            $estimate_id = (int) $draft->ID;

            $item_count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$items_table} WHERE order_id = %d", $estimate_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            if ( $item_count > 0 ) {
                continue;
            }

            if ( ! empty( get_post_meta( $estimate_id, '_wc_device_data', true ) ) ) {
                continue;
            }

            if ( ! empty( get_post_meta( $estimate_id, 'wc_job_extra_items', true ) ) ) {
                continue;
            }

            return $estimate_id;
        }

        return 0;
    }

    /**
     * Create a new draft estimate for the current staff user.
     *
     * Technicians are set as the estimate's technician so they immediately have
     * access to what they created (an admin can reassign it, which — by design —
     * removes their access again).
     *
     * @return int New estimate ID or 0 on failure.
     */
    public function create_new_estimate() {
        if ( ! is_user_logged_in() || ! $this->user_is_staff() ) {
            return 0;
        }

        $post_id = wp_insert_post( array(
            'post_type'   => 'rep_estimates',
            'post_status' => 'draft',
            'post_author' => get_current_user_id(),
        ), true );

        if ( is_wp_error( $post_id ) || ! $post_id ) {
            return 0;
        }

        $case = function_exists( 'wc_generate_random_case_num' ) ? wc_generate_random_case_num() : ( 'EST-' . $post_id );

        update_post_meta( $post_id, '_case_number', $case );
        update_post_meta( $post_id, '_order_id', $post_id );
        update_post_meta( $post_id, '_can_review_it', 'YES' );

        // Default walk-in customer, same as a new job.
        $default_customer = get_option( 'wcrb_default_customer' );
        if ( ! empty( $default_customer ) ) {
            update_post_meta( $post_id, '_customer', (int) $default_customer );
        }

        wp_update_post( array( 'ID' => $post_id, 'post_title' => $case ) );

        $roles      = (array) wp_get_current_user()->roles;
        $is_manager = (bool) array_intersect( $roles, array( 'administrator', 'store_manager' ) );
        if ( ! $is_manager && in_array( 'technician', $roles, true ) ) {
            update_post_meta( $post_id, '_technician', array( (string) get_current_user_id() ) );
        }

        return $post_id;
    }

    /**
     * Save guard for front-end submissions. Prevents the admin save handler
     * from running when the request is not a valid front-end save, or when the
     * user does not actually have access to the job being saved.
     *
     * @param int $post_id Post being saved.
     */
    public function guard_frontend_save( $post_id ) {
        if ( empty( $_POST['wcrb_frontend_edit'] ) ) {
            return; // Normal wp-admin save - leave it alone.
        }

        if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
            return;
        }

        $order_type = get_post_type( $post_id );

        if ( ! in_array( $order_type, array( 'rep_jobs', 'rep_estimates' ), true ) ) {
            return;
        }

        // Snapshot the current line items so the post-save hook can log changes.
        $this->items_before = $this->get_items_by_type( $post_id );

        $nonce_ok = isset( $_POST['wcrb_frontend_edit_nonce'] )
            && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wcrb_frontend_edit_nonce'] ) ), 'wcrb_frontend_edit_' . $post_id );

        if ( ! $nonce_ok || ! $this->order_is_editable( $post_id ) ) {
            // Block the save entirely (the job save box and/or the estimate save handler).
            remove_action( 'save_post', 'wc_jobs_features_save_box' );

            if ( 'rep_estimates' === $order_type && ! empty( $GLOBALS['WCRB_ESTIMATES_OBJ'] ) ) {
                remove_action( 'save_post', array( $GLOBALS['WCRB_ESTIMATES_OBJ'], 'wcrb_save_estimate_post' ) );
            }

            $GLOBALS['wcrb_frontend_save_blocked'] = true;
        } else {
            // Technicians must not be able to reassign the job to someone else.
            if ( ! wcrb_user_is_manager() ) {
                unset( $_POST['technician'] );
            }
        }
    }

    /**
     * Line items grouped by type, each entry normalised for change detection.
     *
     * Used to compare the items before and after a front-end save so the Job
     * History can record what actually changed (add / remove / qty / price).
     *
     * @param int $job_id Job ID.
     * @return array<string,array<int,string>> e.g. array( 'parts' => array( 'part|Brake pad|1.00|10.00' ) )
     */
    private function get_items_by_type( $job_id ) {
        global $wpdb;

        $items_table = $wpdb->prefix . 'wc_cr_order_items';
        $meta_table  = $wpdb->prefix . 'wc_cr_order_itemmeta';

        $grouped = array( 'parts' => array(), 'products' => array(), 'services' => array(), 'extras' => array() );

        $rows = $wpdb->get_results( $wpdb->prepare( "SELECT order_item_id, order_item_name, order_item_type FROM {$items_table} WHERE order_id = %d ORDER BY order_item_id ASC", $job_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

        foreach ( $rows as $row ) {
            $type = $row->order_item_type;
            if ( ! isset( $grouped[ $type ] ) ) {
                continue;
            }

            $metas = $wpdb->get_results( $wpdb->prepare( "SELECT meta_key, meta_value FROM {$meta_table} WHERE order_item_id = %d", $row->order_item_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            $meta  = array();
            foreach ( $metas as $m ) {
                $meta[ $m->meta_key ] = $m->meta_value;
            }

            $qty   = 0;
            $price = 0;
            foreach ( $meta as $key => $value ) {
                if ( substr( $key, -4 ) === '_qty' ) {
                    $qty = (float) $value;
                } elseif ( substr( $key, -6 ) === '_price' ) {
                    $price = (float) $value;
                }
            }

            $grouped[ $type ][] = $row->order_item_type . '|' . wp_unslash( $row->order_item_name ) . '|' . number_format( $qty, 2, '.', '' ) . '|' . number_format( $price, 2, '.', '' );
        }

        return $grouped;
    }

    /**
     * Record line-item changes in the Job History after a front-end save.
     *
     * Runs after wc_jobs_features_save_box (priority 10) has re-inserted the
     * items, comparing against the snapshot taken in guard_frontend_save().
     *
     * @param int $post_id Post being saved.
     */
    public function log_item_changes( $post_id ) {
        if ( empty( $_POST['wcrb_frontend_edit'] ) || null === $this->items_before ) {
            return;
        }

        if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || 'rep_jobs' !== get_post_type( $post_id ) ) {
            return;
        }

        $before = $this->items_before;
        $this->items_before = null; // Log at most once per request.

        $after = $this->get_items_by_type( $post_id );

        $labels = array(
            'parts'    => __( 'Parts', 'computer-repair-shop' ),
            'products' => __( 'Products', 'computer-repair-shop' ),
            'services' => __( 'Services', 'computer-repair-shop' ),
            'extras'   => __( 'Other Items', 'computer-repair-shop' ),
        );

        $changes = array();
        foreach ( $labels as $type => $label ) {
            $b = isset( $before[ $type ] ) ? $before[ $type ] : array();
            $a = isset( $after[ $type ] ) ? $after[ $type ] : array();
            if ( $b === $a ) {
                continue;
            }

            $before_count = count( $b );
            $after_count  = count( $a );

            if ( $before_count === $after_count ) {
                // Same number of rows, but the signatures differ: a quantity,
                // price or other detail was edited on an existing row.
                $detail = __( 'Existing items updated (quantity, price or details)', 'computer-repair-shop' );
            } else {
                $detail = sprintf(
                    /* translators: 1: previous item count, 2: new item count. */
                    __( 'Items changed from %1$d to %2$d', 'computer-repair-shop' ),
                    $before_count,
                    $after_count
                );
            }

            $changes[] = array(
                'label'  => $label,
                'detail' => $detail,
            );
        }

        if ( empty( $changes ) || ! class_exists( 'WCRB_JOB_HISTORY_LOGS' ) ) {
            return;
        }

        $logger = WCRB_JOB_HISTORY_LOGS::getInstance();
        foreach ( $changes as $change ) {
            $logger->wc_record_job_history( array(
                'job_id'        => $post_id,
                'name'          => sprintf(
                    /* translators: %s: item type label (Parts, Services, ...). */
                    __( '%s updated', 'computer-repair-shop' ),
                    $change['label']
                ),
                'type'          => 'public',
                'field'         => 'order_items',
                'change_detail' => $change['detail'],
            ) );
        }
    }

    /**
     * Redirect the user back to the front-end editor after the save pipeline.
     *
     * @param string $location Default redirect location.
     * @param int    $post_id  Saved post ID.
     * @return string
     */
    public function redirect_after_save( $location, $post_id ) {
        if ( empty( $_POST['wcrb_frontend_edit'] ) ) {
            return $location;
        }

        // Jobs and estimates both come back to their front-end editor.
        $order_type = get_post_type( $post_id );

        if ( ! in_array( $order_type, array( 'rep_jobs', 'rep_estimates' ), true ) ) {
            return $location;
        }

        $tab = isset( $_POST['wcrb_active_tab'] ) ? sanitize_key( wp_unslash( $_POST['wcrb_active_tab'] ) ) : '';
        $extra = array();
        if ( '' !== $tab ) {
            $extra['wcrb_tab'] = $tab;
        }

        $extra[ ! empty( $GLOBALS['wcrb_frontend_save_blocked'] ) ? 'wcrb_error' : 'wcrb_saved' ] = '1';

        if ( 'rep_estimates' === $order_type ) {
            return $this->get_estimate_editor_url( $post_id, $extra );
        }

        return $this->get_editor_url( $post_id, $extra );
    }

    // ---------------------------------------------------------------------
    // Rendering
    // ---------------------------------------------------------------------

    /**
     * Render the whole editor for a job.
     *
     * @param int $job_id Job post ID.
     */
    public function render( $job_id ) {
        $job_id = intval( $job_id );

        // Same editor serves jobs and estimates. A locked estimate is still
        // VIEWABLE (read-only), so this uses the access check, not the write one.
        if ( ! $this->user_can_edit_order( $job_id ) ) {
            echo $this->insufficient_permission_notice(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            return;
        }

        $post = get_post( $job_id );

        // Remember what we are rendering so the tab set / cards can branch.
        $this->rendered_id = $job_id;

        $this->render_notices();

        $tabs = $this->get_tabs();

        // Keep the user on the tab they saved from (falls back to the first tab).
        $requested_tab = isset( $_GET['wcrb_tab'] ) ? sanitize_key( wp_unslash( $_GET['wcrb_tab'] ) ) : '';
        $active_key    = ( '' !== $requested_tab && array_key_exists( $requested_tab, $tabs ) )
            ? $requested_tab
            : array_key_first( $tabs );
        ?>
        <main class="dashboard-content container-fluid py-4 wcrb-job-editor" data-job-id="<?php echo esc_attr( $job_id ); ?>">

            <form id="wcrbJobEditorForm" class="wcrb-job-editor-form" method="post"
                  action="<?php echo esc_url( admin_url( 'post.php' ) ); ?>">

                <?php $this->render_form_hidden_fields( $job_id ); ?>

                <?php if ( $this->is_estimate( $job_id ) ) : ?>
                    <?php $this->render_estimate_locked_notice( $job_id ); ?>
                <?php else : ?>
                    <?php $this->render_progress_stepper( $job_id ); ?>
                <?php endif; ?>

                <?php $this->render_summary_bar( $job_id ); ?>

                <ul class="nav nav-tabs flex-nowrap overflow-auto wcrb-job-tabs" role="tablist">
                    <?php foreach ( $tabs as $key => $tab ) : ?>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link<?php echo ( $key === $active_key ) ? ' active' : ''; ?>"
                                    id="wcrb-job-tab-btn-<?php echo esc_attr( $key ); ?>"
                                    data-bs-toggle="tab"
                                    data-bs-target="#wcrb-job-tab-<?php echo esc_attr( $key ); ?>"
                                    type="button" role="tab"
                                    aria-selected="<?php echo ( $key === $active_key ) ? 'true' : 'false'; ?>">
                                <i class="bi <?php echo esc_attr( $tab['icon'] ); ?> me-1"></i><?php echo esc_html( $tab['label'] ); ?>
                            </button>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <div class="tab-content pt-4">
                    <?php foreach ( $tabs as $key => $tab ) : ?>
                        <div class="tab-pane fade<?php echo ( $key === $active_key ) ? ' show active' : ''; ?>"
                             id="wcrb-job-tab-<?php echo esc_attr( $key ); ?>" role="tabpanel">
                            <?php $this->render_tab( $key, $job_id ); ?>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php $this->render_action_bar( $job_id ); ?>
            </form>

            <?php $this->render_modals( $job_id ); ?>
        </main>
        <?php
    }

    /**
     * Single device label from settings (falls back to "Device").
     */
    private function device_label() {
        $label = get_option( 'wc_device_label' );
        return ( empty( $label ) ) ? __( 'Device', 'computer-repair-shop' ) : $label;
    }

    /**
     * Plural device label from settings (falls back to "Devices").
     */
    private function device_label_plural() {
        $label = get_option( 'wc_device_label_plural' );
        return ( empty( $label ) ) ? __( 'Devices', 'computer-repair-shop' ) : $label;
    }

    /**
     * Tab definitions, respecting role rules (expenses are staff-manager only).
     */
    private function get_tabs() {
        // Estimates carry the sections the wp-admin estimate screen has:
        // details (case/dates/customer/technician/notes), customer, devices, items,
        // attachments, appointments and notes. No history/payments/expenses/feedback.
        // The Technicians tab matters beyond UI: it renders the NAMED technician
        // select, which is what actually submits `technician[]` on save.
        if ( $this->is_estimate( $this->rendered_id ) ) {
            return array(
                'details'      => array( 'label' => __( 'Overview', 'computer-repair-shop' ), 'icon' => 'bi-grid-1x2' ),
                'customer'     => array( 'label' => __( 'Customer', 'computer-repair-shop' ), 'icon' => 'bi-person' ),
                'devices'      => array( 'label' => $this->device_label_plural(), 'icon' => 'bi-laptop' ),
                'technicians'  => array( 'label' => __( 'Technicians', 'computer-repair-shop' ), 'icon' => 'bi-person-gear' ),
                'items'        => array( 'label' => __( 'Items & Services', 'computer-repair-shop' ), 'icon' => 'bi-gear' ),
                'attachments'  => array( 'label' => __( 'Attachments', 'computer-repair-shop' ), 'icon' => 'bi-paperclip' ),
                'appointments' => array( 'label' => __( 'Appointments', 'computer-repair-shop' ), 'icon' => 'bi-calendar-check' ),
                'notes'        => array( 'label' => __( 'Notes', 'computer-repair-shop' ), 'icon' => 'bi-journal-text' ),
            );
        }

        $tabs = array(
            'details'      => array( 'label' => __( 'Overview', 'computer-repair-shop' ), 'icon' => 'bi-grid-1x2' ),
            'customer'     => array( 'label' => __( 'Customer', 'computer-repair-shop' ), 'icon' => 'bi-person' ),
            'devices'      => array( 'label' => $this->device_label_plural(), 'icon' => 'bi-laptop' ),
            'technicians'  => array( 'label' => __( 'Technicians', 'computer-repair-shop' ), 'icon' => 'bi-person-gear' ),
            'items'        => array( 'label' => __( 'Items & Services', 'computer-repair-shop' ), 'icon' => 'bi-gear' ),
            'attachments'  => array( 'label' => __( 'Attachments', 'computer-repair-shop' ), 'icon' => 'bi-paperclip' ),
            'history'      => array( 'label' => __( 'History', 'computer-repair-shop' ), 'icon' => 'bi-clock-history' ),
            'appointments' => array( 'label' => __( 'Appointments', 'computer-repair-shop' ), 'icon' => 'bi-calendar-check' ),
            'payments'     => array( 'label' => __( 'Payments', 'computer-repair-shop' ), 'icon' => 'bi-credit-card' ),
            'notes'        => array( 'label' => __( 'Notes', 'computer-repair-shop' ), 'icon' => 'bi-journal-text' ),
            'feedback'     => array( 'label' => __( 'Feedback', 'computer-repair-shop' ), 'icon' => 'bi-star' ),
        );

        if ( wcrb_user_is_manager() ) {
            // Insert Expenses before Notes for managers.
            $tabs = $this->array_insert_before( $tabs, 'notes', 'expenses', array(
                'label' => __( 'Expenses', 'computer-repair-shop' ),
                'icon'  => 'bi-calculator',
            ) );
        }

        return $tabs;
    }

    private function array_insert_before( $array, $before_key, $new_key, $new_value ) {
        if ( ! array_key_exists( $before_key, $array ) ) {
            $array[ $new_key ] = $new_value;
            return $array;
        }

        $result = array();
        foreach ( $array as $key => $value ) {
            if ( $key === $before_key ) {
                $result[ $new_key ] = $new_value;
            }
            $result[ $key ] = $value;
        }
        return $result;
    }

    /**
     * Route a tab to its renderer.
     */
    public function render_tab( $key, $job_id ) {
        switch ( $key ) {
            case 'details':
                $this->render_tab_details( $job_id );
                break;
            case 'customer':
                $this->render_tab_customer( $job_id );
                break;
            case 'devices':
                $this->render_tab_devices( $job_id );
                break;
            case 'technicians':
                $this->render_tab_technicians( $job_id );
                break;
            case 'items':
                $this->render_tab_items( $job_id );
                break;
            case 'attachments':
                $this->render_tab_attachments( $job_id );
                break;
            case 'history':
                $this->render_tab_history( $job_id );
                break;
            case 'appointments':
                $this->render_tab_appointments( $job_id );
                break;
            case 'payments':
                $this->render_tab_payments( $job_id );
                break;
            case 'expenses':
                $this->render_tab_expenses( $job_id );
                break;
            case 'notes':
                if ( $this->is_estimate( $job_id ) ) {
                    $this->render_tab_estimate_notes( $job_id );
                } else {
                    $this->render_tab_notes( $job_id );
                }
                break;
            case 'feedback':
                $this->render_tab_feedback( $job_id );
                break;
            default:
                $this->render_tab_details( $job_id );
        }
    }

    private function render_tab_placeholder( $label ) {
        ?>
        <div class="card job-widget">
            <div class="widget-body text-center text-muted py-5">
                <i class="bi bi-cone-striped fs-1 d-block mb-3"></i>
                <h5 class="mb-1"><?php echo esc_html( $label ); ?></h5>
                <p class="mb-0"><?php esc_html_e( 'This section is being built in the next update.', 'computer-repair-shop' ); ?></p>
            </div>
        </div>
        <?php
    }

    // ---------------------------------------------------------------------
    // Details tab
    // ---------------------------------------------------------------------

    private function render_tab_details( $job_id ) {
        ?>
        <div class="row g-4 wcrb-overview">
            <div class="col-xl-9">
                <?php
                // (Job Actions is rendered at shell level, just above the sticky action
                // bar, so it is available from every tab.)
                $this->render_job_details_card( $job_id );
                ?>

                <div class="row g-4 wcrb-overview-customer-row">
                    <div class="col-md-6">
                        <?php $this->render_overview_customer_card( $job_id ); ?>
                    </div>
                    <div class="col-md-6">
                        <?php $this->render_overview_technicians_full_card( $job_id ); ?>
                    </div>
                </div>

                <div class="wcrb-devices-editor-host" data-host="overview"></div>
                <div class="wcrb-items-editor-host" data-host="overview"></div>
            </div>
            <div class="col-xl-3">
                <?php
                // Rail order: Totals -> Payments -> Attach Fields & Files -> Notes.
                // (Job Actions now lives above the sticky action bar; progress is above
                // the summary card — both at shell level, so they show on every tab.)
                // Estimates have no payments at all, so that card is job-only.
                $this->render_overview_totals_card( $job_id );

                if ( ! $this->is_estimate( $job_id ) ) {
                    $this->render_overview_payment_card( $job_id );
                }

                $this->render_extra_items_card( $job_id, 'rail' );

                // Estimates get the same Notes widget as jobs (add note, optional
                // email to the customer, running list).
                $this->render_overview_notes_card( $job_id );
                ?>
            </div>
        </div>
        <?php
    }

    /**
     * A button that jumps to another tab (Bootstrap tab toggle, no reload).
     *
     * @param string $key   Tab key.
     * @param string $label Button label.
     * @param string $class Button classes.
     */
    private function render_tab_jump( $key, $label, $class = 'btn btn-sm btn-outline-secondary' ) {
        ?>
        <button type="button" class="<?php echo esc_attr( $class ); ?> wcrb-tab-jump"
                data-tab-target="<?php echo esc_attr( $key ); ?>">
            <?php echo esc_html( $label ); ?><i class="bi bi-arrow-right ms-1"></i>
        </button>
        <?php
    }

    /**
     * Customer widget for the Overview (same picker + Add/Edit as the Customer
     * tab, so staff can select/add/edit without leaving the first page).
     */
    private function render_overview_customer_card( $job_id ) {
        $customer_id = (int) get_post_meta( $job_id, '_customer', true );
        if ( empty( $customer_id ) ) {
            $customer_id = (int) get_option( 'wcrb_default_customer' );
        }
        ?>
        <div class="card job-widget mb-4 wcrb-overview-card" id="wcrbOverviewCustomerCard">
            <div class="widget-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h5 class="mb-0"><i class="bi bi-person me-2 text-primary"></i><?php esc_html_e( 'Customer', 'computer-repair-shop' ); ?></h5>
                <div class="d-flex flex-wrap gap-2">
                    <?php if ( $this->user_is_manager() ) : ?>
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#wcrbEditCustomerModal">
                            <i class="bi bi-pencil me-1"></i><?php esc_html_e( 'Edit Customer', 'computer-repair-shop' ); ?>
                        </button>
                    <?php endif; ?>
                    <?php if ( $this->user_can_add_customer() ) : ?>
                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#wcrbAddCustomerModal">
                            <i class="bi bi-person-plus me-1"></i><?php esc_html_e( 'Add Customer', 'computer-repair-shop' ); ?>
                        </button>
                    <?php endif; ?>
                    <?php $this->render_tab_jump( 'customer', __( 'More details', 'computer-repair-shop' ) ); ?>
                </div>
            </div>
            <div class="widget-body">
                <label class="form-label fw-semibold"><?php esc_html_e( 'Select Customer', 'computer-repair-shop' ); ?></label>
                <?php echo $this->render_customer_select( $customer_id, 'overview', false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                <div class="wcrb-customer-info wcrb-customer-info-overview mt-3">
                    <?php echo $this->render_customer_info_block( $customer_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Front-end editor URL for an estimate.
     *
     * @param int   $estimate_id Estimate ID.
     * @param array $extra       Extra query args.
     * @return string
     */
    public function get_estimate_editor_url( $estimate_id, $extra = array() ) {
        $page_id = get_option( 'wc_rb_my_account_page_id' );
        $base    = $page_id ? get_permalink( $page_id ) : home_url( '/' );

        $args = array_merge(
            array(
                'screen' => 'edit-estimate',
                'job_id' => intval( $estimate_id ),
            ),
            $extra
        );

        return add_query_arg( $args, $base );
    }

    /**
     * Read-only notice shown when an estimate has been approved or rejected.
     */
    private function render_estimate_locked_notice( $estimate_id ) {
        if ( ! $this->order_is_locked( $estimate_id ) ) {
            return;
        }

        $status = get_post_meta( $estimate_id, '_wc_estimate_status', true );
        $job_id = get_post_meta( $estimate_id, '_wc_estimate_ticket_id', true );

        if ( 'approved' === $status ) {
            $message = __( 'This estimate has been converted to a repair job.', 'computer-repair-shop' );
            $extra   = __( 'It is read-only now — changes here will not reflect in the related job.', 'computer-repair-shop' );

            if ( ! empty( $job_id ) && get_post( $job_id ) ) {
                $extra .= ' <a href="' . esc_url( $this->get_editor_url( $job_id ) ) . '">' . esc_html__( 'Open the repair job', 'computer-repair-shop' ) . '</a>';
            }
        } else {
            $message = __( 'This estimate was rejected by the customer.', 'computer-repair-shop' );
            $extra   = __( 'It is read-only. Create a new estimate instead.', 'computer-repair-shop' );

            $rejection_reason = get_post_meta( $estimate_id, '_wc_estimate_rejection_reason', true );

            if ( ! empty( $rejection_reason ) ) {
                $extra .= '<br><strong>' . esc_html__( 'Reason', 'computer-repair-shop' ) . ':</strong> ' . nl2br( esc_html( $rejection_reason ) );
            }
        }
        ?>
        <div class="wcrb-estimate-locked alert alert-warning d-flex align-items-start gap-2 mb-3">
            <i class="bi bi-lock-fill mt-1"></i>
            <div>
                <strong><?php echo esc_html( $message ); ?></strong><br>
                <span class="small"><?php echo wp_kses_post( $extra ); ?></span>
            </div>
        </div>
        <?php
    }

    /**
     * Repair Flow progress stepper — sits directly above the job summary card.
     *
     * Deliberately NOT a card/widget: a centred labelled stepper + bar, kept
     * compact so it reads as a page header rather than another panel.
     */
    private function render_progress_stepper( $job_id ) {
        $progress = function_exists( 'wcrb_job_stage_progress' ) ? wcrb_job_stage_progress( $job_id ) : null;
        // Board stages come keyed by stage slug; progress['index'] is positional.
        $stages   = function_exists( 'wcrb_repair_flow_board_stages' ) ? array_values( wcrb_repair_flow_board_stages() ) : array();

        if ( empty( $progress ) || empty( $stages ) ) {
            return;
        }

        $cancelled = ! empty( $progress['cancelled'] );
        $index     = isset( $progress['index'] ) ? (int) $progress['index'] : 0;
        $percent   = $cancelled ? 0 : max( 0, min( 100, (int) $progress['percent'] ) );

        // Prefer the live label for the current slug (stored labels can be stale).
        $status             = (string) get_post_meta( $job_id, '_wc_order_status', true );
        $wcrb_cur_status_lbl = function_exists( 'wc_return_status_name' ) ? (string) wc_return_status_name( $status ) : '';
        if ( '' === $wcrb_cur_status_lbl ) {
            $wcrb_cur_status_lbl = (string) get_post_meta( $job_id, '_wc_order_status_label', true );
        }
        ?>
        <div class="wcrb-job-progress">
            <?php if ( $cancelled ) : ?>
                <div class="wcrb-job-progress-cancelled">
                    <i class="bi bi-x-circle me-2"></i><?php esc_html_e( 'This job is cancelled', 'computer-repair-shop' ); ?>
                </div>
            <?php else : ?>
                <div class="wcrb-progress-steps">
                    <?php
                    $wcrb_i = 0;
                    foreach ( $stages as $wcrb_sdef ) :
                        if ( $wcrb_i < $index ) {
                            $wcrb_state = 'is-done';
                        } elseif ( $wcrb_i === $index ) {
                            $wcrb_state = 'is-current';
                        } else {
                            $wcrb_state = 'is-todo';
                        }

                        $wcrb_stage_label = isset( $wcrb_sdef['label'] ) ? $wcrb_sdef['label'] : '';
                        ?>
                        <div class="wcrb-progress-step <?php echo esc_attr( $wcrb_state ); ?>">
                            <span class="wcrb-progress-dot"><i class="bi <?php echo ( 'is-done' === $wcrb_state ) ? 'bi-check-lg' : 'bi-circle-fill'; ?>"></i></span>
                            <span class="wcrb-progress-label">
                                <?php
                                echo esc_html( $wcrb_stage_label );
                                if ( 'is-current' === $wcrb_state && '' !== $wcrb_cur_status_lbl && $wcrb_cur_status_lbl !== $wcrb_stage_label ) {
                                    echo ' <span class="wcrb-progress-status">(' . esc_html( $wcrb_cur_status_lbl ) . ')</span>';
                                }
                                ?>
                            </span>
                        </div>
                        <?php
                        $wcrb_i++;
                    endforeach;
                    ?>
                </div>
                <div class="wcrb-progress-track">
                    <span class="wcrb-progress-fill" style="width: <?php echo esc_attr( $percent ); ?>%;"></span>
                </div>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Totals for the Overview right rail (above Job Actions). Same widget as the
     * Items & Services totals (incl. the Excl/Incl toggle); the hidden tax-mode
     * field is omitted here because the editor's copy owns it.
     */
    private function render_overview_totals_card( $job_id ) {
        $use_taxes = ( 'on' === get_option( 'wc_use_taxes' ) );
        $this->render_items_totals( $job_id, $use_taxes, 'rail' );
    }

    /**
     * Payments for the Overview: the payments table itself (the Job Total /
     * Received / Balance figures already live in the Totals widget, so they are
     * not repeated here).
     */
    private function render_overview_payment_card( $job_id ) {
        $woo_link_ok = ( class_exists( 'WooCommerce' ) && function_exists( 'wcrb_is_method_woocommerce' ) && wcrb_is_method_woocommerce() );
        ?>
        <div class="card job-widget mb-4 wcrb-overview-card">
            <div class="widget-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h5 class="mb-0"><i class="bi bi-cash-stack me-2 text-primary"></i><?php esc_html_e( 'Payments', 'computer-repair-shop' ); ?></h5>
                <?php $this->render_tab_jump( 'payments', __( 'History', 'computer-repair-shop' ) ); ?>
            </div>
            <div class="widget-body">
                <div class="wcrb-payment-messages"></div>
                <?php
                /*
                 * `wcrb-payments-list` (class) is what reloadPaymentsList() refreshes,
                 * so both this copy and the Payments tab stay in sync.
                 *
                 * Deliberately NOT `.job_id_<id>`: the shared Take Payment flow in
                 * wcrb_ajax.js refreshes via `$( '.job_id_<id>' ).load( url + ' .job_id_<id>>*' )`,
                 * and jQuery's find() collects the children of EVERY matching element —
                 * a second wrapper made it inject two tables into each list.
                 */
                ?>
                <div class="wcrb-payments-list">
                    <?php echo $this->render_payments_list( $job_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </div>
                <div class="d-grid gap-2 mt-3">
                    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#openTakePaymentModal" recordid="<?php echo esc_attr( $job_id ); ?>">
                        <i class="bi bi-credit-card me-1"></i><?php esc_html_e( 'Take Payment', 'computer-repair-shop' ); ?>
                    </button>
                    <?php if ( $woo_link_ok ) : ?>
                        <button type="button" class="btn btn-outline-primary btn-sm wcrb-generate-payment-link"
                                recordid="<?php echo esc_attr( $job_id ); ?>"
                                data-security="<?php echo esc_attr( wp_create_nonce( 'wcrb_nonce_adrepairbuddy' ) ); ?>">
                            <i class="bi bi-link-45deg me-1"></i><?php esc_html_e( 'Generate Online Payment Link', 'computer-repair-shop' ); ?>
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Notes on the Overview: add an internal note, optionally emailing it to the
     * customer (same behaviour as a public manual log).
     */
    private function render_overview_notes_card( $job_id ) {
        ?>
        <div class="card job-widget mb-4 wcrb-overview-card wcrb-overview-notes">
            <div class="widget-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h5 class="mb-0"><i class="bi bi-journal-text me-2 text-primary"></i><?php esc_html_e( 'Notes', 'computer-repair-shop' ); ?></h5>
                <?php $this->render_tab_jump( 'notes', __( 'All Notes', 'computer-repair-shop' ) ); ?>
            </div>
            <div class="widget-body">
                <div class="wcrb-note-form">
                    <textarea class="form-control mb-2 wcrb-note-input" rows="3" placeholder="<?php esc_attr_e( 'Add a note…', 'computer-repair-shop' ); ?>"></textarea>
                    <div class="form-check mb-2">
                        <input class="form-check-input wcrb-note-email" type="checkbox" id="wcrbOverviewNoteEmail">
                        <label class="form-check-label" for="wcrbOverviewNoteEmail"><?php esc_html_e( 'Email this note to the customer', 'computer-repair-shop' ); ?></label>
                    </div>
                    <?php if ( $this->has_pro() ) : ?>
                    <button type="button" class="btn btn-primary btn-sm wcrb-add-note-btn">
                        <i class="bi bi-plus-circle me-1"></i><?php esc_html_e( 'Add Note', 'computer-repair-shop' ); ?>
                    </button>
                    <?php else : ?>
                    <?php echo $this->pro_notice_block( true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static, escaped markup from the helper. ?>
                    <?php endif; ?>
                    <div class="wcrb-note-msg small mt-2"></div>
                </div>

                <div class="wcrb-job-notes-list mt-3">
                    <?php echo $this->render_notes_list( $job_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Technician assignment + time logs for the Overview (mirrors the
     * Technicians tab). The picker here is unnamed; the Technicians tab keeps
     * the submitting field and JS keeps both in sync.
     */
    private function render_overview_technicians_full_card( $job_id ) {
        ?>
        <div class="card job-widget mb-4 wcrb-overview-card">
            <div class="widget-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h5 class="mb-0"><i class="bi bi-person-gear me-2 text-primary"></i><?php esc_html_e( 'Technicians', 'computer-repair-shop' ); ?></h5>
                <div class="d-flex flex-wrap gap-2">
                    <?php if ( $this->user_is_manager() ) : ?>
                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#wcrbAddTechnicianModal">
                            <i class="bi bi-person-plus me-1"></i><?php esc_html_e( 'Add Technician', 'computer-repair-shop' ); ?>
                        </button>
                    <?php endif; ?>
                    <?php $this->render_log_time_button( $job_id ); ?>
                </div>
            </div>
            <div class="widget-body">
                <div class="wcrb-technician-holder">
                    <?php $this->render_technician_select( $job_id, false ); ?>
                </div>
                <?php if ( ! $this->is_estimate( $job_id ) ) : ?>
                    <hr class="my-3">
                    <h6 class="wcrb-overview-subtitle text-muted mb-2">
                        <i class="bi bi-stopwatch me-1"></i><?php esc_html_e( 'Time Logs', 'computer-repair-shop' ); ?>
                    </h6>
                    <?php $this->render_technician_time_logs( $job_id ); ?>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    /**
     * Estimate actions — the same buttons the wp-admin estimate box has:
     * Convert to Repair Job, Print, Download, Send Estimate Email (+ Duplicate,
     * like the job action row).
     */
    private function render_estimate_actions_row( $estimate_id ) {
        $print_base = $this->get_print_screen_url( $estimate_id );

        // The print screen renders nothing at all without rbtemplate=print-invoice
        // (see myaccount_print_screen.php), so it is required on both links — this
        // is exactly what the estimates list links use.
        $print_url    = add_query_arg( array( 'rbtemplate' => 'print-invoice' ), $print_base );
        $download_url = add_query_arg( array( 'rbtemplate' => 'print-invoice', 'dl_pdf' => 'yes' ), $print_base );

        $status    = get_post_meta( $estimate_id, '_wc_estimate_status', true );
        $converted = ( 'approved' === $status );
        $locked    = $this->order_is_locked( $estimate_id );
        ?>
        <div class="wcrb-job-actions-bar">
            <?php if ( ! $locked ) : ?>
                <button type="button" class="btn btn-sm btn-primary wcrb-estimate-convert<?php echo $this->has_pro() ? '' : ' wcrb-pro-gated'; ?>"
                        recordid="<?php echo esc_attr( $estimate_id ); ?>"
                        data-security="<?php echo esc_attr( wp_create_nonce( 'wcrb_nonce_adrepairbuddy' ) ); ?>"
                        <?php if ( ! $this->has_pro() ) : ?>data-wcrb-notice="#wcrbConvertProNotice"<?php endif; ?>>
                    <i class="bi bi-arrow-right-circle me-1"></i><?php esc_html_e( 'Convert to Repair Job', 'computer-repair-shop' ); ?>
                </button>
            <?php endif; ?>

            <a class="btn btn-sm <?php echo $locked ? 'btn-primary' : 'btn-secondary'; ?>" target="_blank" rel="noopener" href="<?php echo esc_url( $print_url ); ?>">
                <i class="bi bi-printer me-1"></i><?php esc_html_e( 'Print Estimate', 'computer-repair-shop' ); ?>
            </a>
            <a class="btn btn-sm btn-secondary" target="_blank" rel="noopener" href="<?php echo esc_url( $download_url ); ?>">
                <i class="bi bi-download me-1"></i><?php esc_html_e( 'Download Estimate', 'computer-repair-shop' ); ?>
            </a>

            <?php if ( ! $locked ) : ?>
                <button type="button" class="btn btn-sm btn-success wcrb-estimate-email"
                        recordid="<?php echo esc_attr( $estimate_id ); ?>"
                        data-security="<?php echo esc_attr( wp_create_nonce( 'wcrb_nonce_adrepairbuddy' ) ); ?>">
                    <i class="bi bi-envelope me-1"></i><?php esc_html_e( 'Send Estimate Email', 'computer-repair-shop' ); ?>
                </button>
            <?php endif; ?>

            <?php // Same shared modal/handler as jobs; the handler now honours the source post type. ?>
            <button type="button" class="btn btn-sm btn-secondary"
                    data-bs-toggle="modal" data-bs-target="#wcrbduplicatejobfront"
                    recordid="<?php echo esc_attr( $estimate_id ); ?>"
                    data-security="<?php echo esc_attr( wp_create_nonce( 'wcrb_nonce_duplicate_job' ) ); ?>">
                <i class="bi bi-files me-1"></i><?php esc_html_e( 'Duplicate Estimate', 'computer-repair-shop' ); ?>
            </button>

            <span class="wcrb-estimate-action-msg small align-self-center"></span>
        </div>
        <?php if ( ! $locked && ! $this->has_pro() ) : ?>
        <?php echo $this->pro_notice_block( false, 'wcrbConvertProNotice' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static, escaped markup from the helper. ?>
        <?php endif; ?>
        <?php
    }

    /**
     * Notes tab for estimates.
     *
     * First the estimate's own "Order Note" (the editable field the wp-admin
     * estimate screen has), then the exact same internal staff-notes machinery the
     * job editor uses: add note, optional email to the customer, running list.
     */
    private function render_tab_estimate_notes( $estimate_id ) {
        $note = get_post_meta( $estimate_id, '_wc_order_note', true );
        ?>
        <div class="card job-widget mb-4">
            <div class="widget-header">
                <h5 class="mb-0"><i class="bi bi-receipt me-2 text-primary"></i><?php esc_html_e( 'Order Note', 'computer-repair-shop' ); ?></h5>
            </div>
            <div class="widget-body">
                <p class="text-muted small"><?php esc_html_e( 'Appears on the estimate sent to the customer.', 'computer-repair-shop' ); ?></p>
                <textarea class="form-control" name="wc_order_note" rows="5" <?php disabled( $this->order_is_locked( $estimate_id ) ); ?>><?php echo esc_textarea( $note ); ?></textarea>
            </div>
        </div>
        <?php
        // Same notes UI as jobs (the Overview rail carries the compact version).
        $this->render_tab_notes( $estimate_id );
    }

    /**
     * Job-level action buttons as a bare single row (mirrors the wp-admin "Order
     * Information" action buttons: print/email/signature plus the addon hooks).
     * Rendered as row 1 of the floating action bar, so it is visible on every tab.
     */
    private function render_job_actions_row( $job_id ) {
        // Estimates have their own (much smaller) action set.
        if ( $this->is_estimate( $job_id ) ) {
            $this->render_estimate_actions_row( $job_id );
            return;
        }

        $print_base = $this->get_print_screen_url( $job_id );

        $wb_rb_invoice_type = get_option( 'wb_rb_invoice_type' );
        $invoice_args       = array( 'rbtemplate' => 'print-invoice' );
        if ( 'thermal' === $wb_rb_invoice_type ) {
            $invoice_args['print_size'] = 'thermal_invoice';
        }

        $invoice_url = add_query_arg( $invoice_args, $print_base );
        $label_url   = add_query_arg( array( 'rbtemplate' => 'print_label' ), $print_base );
        // Two distinct documents share the rbtemplate=work-order route, so
        // repair_order_type is pinned on both links and neither depends on the
        // shop-wide "Repair Order Type" setting:
        //   pos_type     -> the customer-signed Job Contract (terms + signature QR)
        //   invoice_type -> the technician Work Order (invoice style)
        $contract_url = add_query_arg(
            array(
                'rbtemplate'        => 'work-order',
                'repair_order_type' => 'pos_type',
            ),
            $print_base
        );

        $work_order_url = add_query_arg(
            array(
                'rbtemplate'        => 'work-order',
                'repair_order_type' => 'invoice_type',
            ),
            $print_base
        );
        $ticket_url  = add_query_arg( array( 'rbtemplate' => 'print-ticket' ), $print_base );
        $dl_url      = add_query_arg( array( 'rbtemplate' => 'print-invoice', 'dl_pdf' => 'yes' ), $print_base );
        $email_url   = add_query_arg( array( 'rbtemplate' => 'print-invoice', 'email_customer' => 'yes' ), $print_base );

        $signature_url = '';
        $page_id       = get_option( 'wc_rb_my_account_page_id' );
        if ( $page_id ) {
            $signature_url = add_query_arg(
                array(
                    'screen'                   => 'signature_request',
                    'signature_link_generator' => 'yes',
                    'job_id'                   => $job_id,
                    'case_number'              => get_post_meta( $job_id, '_case_number', true ),
                ),
                get_permalink( $page_id )
            );
        }

        // Addon-provided buttons (e.g. Next Service Tags) + QuickBooks invoice.
        $addon_buttons = apply_filters( 'wc_rb_jobs_action_buttons', '', $job_id );
        $qb_invoice    = ( defined( 'RB_QB_VERSION' ) ) ? apply_filters( 'rb_qb_send_invoice', $job_id ) : '';
        ?>
        <?php /* Bare action row: no card, no heading, no group labels — one row that
                 sits directly above the sticky action bar, so it stays with the job
                 on every tab. */ ?>
        <div class="wcrb-job-actions-bar">
            <a class="btn btn-sm btn-primary" target="_blank" rel="noopener" href="<?php echo esc_url( $invoice_url ); ?>">
                <i class="bi bi-receipt me-1"></i><?php esc_html_e( 'Print Invoice', 'computer-repair-shop' ); ?>
            </a>
            <a class="btn btn-sm btn-secondary" target="_blank" rel="noopener" href="<?php echo esc_url( $label_url ); ?>">
                <i class="bi bi-tag me-1"></i><?php esc_html_e( 'Print Label', 'computer-repair-shop' ); ?>
            </a>
            <a class="btn btn-sm btn-secondary" target="_blank" rel="noopener" href="<?php echo esc_url( $contract_url ); ?>">
                <i class="bi bi-file-earmark-text me-1"></i><?php esc_html_e( 'Print Contract', 'computer-repair-shop' ); ?>
            </a>
            <a class="btn btn-sm btn-secondary" target="_blank" rel="noopener" href="<?php echo esc_url( $work_order_url ); ?>">
                <i class="bi bi-clipboard-check me-1"></i><?php esc_html_e( 'Print Work Order', 'computer-repair-shop' ); ?>
            </a>
            <a class="btn btn-sm btn-secondary" target="_blank" rel="noopener" href="<?php echo esc_url( $ticket_url ); ?>">
                <i class="bi bi-ticket-perforated me-1"></i><?php esc_html_e( 'Print Ticket', 'computer-repair-shop' ); ?>
            </a>
            <a class="btn btn-sm btn-secondary" target="_blank" rel="noopener" href="<?php echo esc_url( $dl_url ); ?>">
                <i class="bi bi-download me-1"></i><?php esc_html_e( 'Download Invoice', 'computer-repair-shop' ); ?>
            </a>
            <a class="btn btn-sm btn-success" target="_blank" rel="noopener" href="<?php echo esc_url( $email_url ); ?>">
                <i class="bi bi-envelope me-1"></i><?php esc_html_e( 'Email Customer', 'computer-repair-shop' ); ?>
            </a>
            <?php if ( ! empty( $signature_url ) ) : ?>
                <a class="btn btn-sm btn-success" target="_blank" rel="noopener" href="<?php echo esc_url( $signature_url ); ?>">
                    <i class="bi bi-vector-pen me-1"></i><?php esc_html_e( 'Generate Signature Request', 'computer-repair-shop' ); ?>
                </a>
            <?php endif; ?>
            <button type="button" class="btn btn-sm btn-secondary"
                    data-bs-toggle="modal" data-bs-target="#wcrbduplicatejobfront"
                    recordid="<?php echo esc_attr( $job_id ); ?>"
                    data-security="<?php echo esc_attr( wp_create_nonce( 'wcrb_nonce_duplicate_job' ) ); ?>">
                <i class="bi bi-files me-1"></i><?php esc_html_e( 'Duplicate Job', 'computer-repair-shop' ); ?>
            </button>

            <?php if ( ! empty( $addon_buttons ) ) : ?>
                <span class="wcrb-job-action-addons d-inline-flex flex-wrap gap-2"><?php echo wp_kses_post( $addon_buttons ); ?></span>
            <?php endif; ?>

            <?php if ( ! empty( $qb_invoice ) ) : ?>
                <span class="wcrb-job-action-qb d-inline-flex"><?php echo wp_kses_post( $qb_invoice ); ?></span>
            <?php endif; ?>
        </div>
        <?php
    }

    // ---------------------------------------------------------------------
    // Customer tab
    // ---------------------------------------------------------------------

    private function render_tab_customer( $job_id ) {
        $customer_id = (int) get_post_meta( $job_id, '_customer', true );

        // Default walk-in customer for jobs that have none yet.
        if ( empty( $customer_id ) ) {
            $customer_id = (int) get_option( 'wcrb_default_customer' );
        }
        ?>
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card job-widget mb-4">
                    <div class="widget-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <h5 class="mb-0"><i class="bi bi-person me-2 text-primary"></i><?php esc_html_e( 'Customer', 'computer-repair-shop' ); ?></h5>
                        <div class="d-flex gap-2">
                            <?php if ( $this->user_is_manager() ) : ?>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="wcrbEditCustomerBtn" data-bs-toggle="modal" data-bs-target="#wcrbEditCustomerModal">
                                <i class="bi bi-pencil me-1"></i><?php esc_html_e( 'Edit Customer', 'computer-repair-shop' ); ?>
                            </button>
                            <?php endif; ?>
                            <?php if ( $this->user_can_add_customer() ) : ?>
                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#wcrbAddCustomerModal">
                                <i class="bi bi-person-plus me-1"></i><?php esc_html_e( 'Add Customer', 'computer-repair-shop' ); ?>
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="widget-body">
                        <label class="form-label fw-semibold"><?php esc_html_e( 'Select Customer', 'computer-repair-shop' ); ?></label>
                        <?php echo $this->render_customer_select( $customer_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        <div id="wcrbCustomerInfo" class="wcrb-customer-info wcrb-customer-info-tab mt-3">
                            <?php echo $this->render_customer_info_block( $customer_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </div>
                    </div>
                </div>

                <div class="card job-widget mb-4">
                    <div class="widget-header">
                        <h5 class="mb-0"><i class="bi bi-briefcase me-2 text-primary"></i><?php echo esc_html( $this->is_estimate( $job_id )
                            ? __( 'Customer Estimates', 'computer-repair-shop' )
                            : __( 'Customer Jobs', 'computer-repair-shop' ) ); ?></h5>
                    </div>
                    <div class="widget-body">
                        <div id="wcrbCustomerJobs">
                            <?php echo $this->render_customer_jobs_html( $customer_id, $job_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div id="wcrbCustomerInsights">
                    <?php echo $this->render_customer_insights_html( $customer_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </div>
            </div>
        </div>
        <?php
    }

    private function render_customer_jobs_html( $customer_id, $order_id = 0 ) {
        $customer_id = (int) $customer_id;
        $order_id    = $order_id ? (int) $order_id : (int) $this->rendered_id;

        // Same widget, different meaning per screen: the estimate editor lists the
        // customer's ESTIMATES, the job editor lists their jobs.
        $is_estimate = ( $order_id && 'rep_estimates' === get_post_type( $order_id ) );

        if ( $customer_id && class_exists( 'WCRB_CUSTOMER_CRM' ) ) {
            $crm = WCRB_CUSTOMER_CRM::getInstance();
            if ( method_exists( $crm, 'render_customer_jobs' ) ) {
                return $crm->render_customer_jobs( $customer_id, $is_estimate ? 'rep_estimates' : 'rep_jobs' );
            }
        }

        return '<div class="text-muted text-center py-4">' . esc_html( $is_estimate
            ? __( 'No customer linked to this estimate yet.', 'computer-repair-shop' )
            : __( 'No customer linked to this job yet.', 'computer-repair-shop' ) ) . '</div>';
    }

    /**
     * Order/estimate id from the current AJAX request (0 when absent).
     */
    private function request_order_id() {
        return isset( $_POST['job_id'] ) ? intval( $_POST['job_id'] ) : 0;
    }

    private function render_customer_insights_html( $customer_id ) {
        $customer_id = (int) $customer_id;
        if ( $customer_id && class_exists( 'WCRB_CUSTOMER_CRM' ) ) {
            $crm = WCRB_CUSTOMER_CRM::getInstance();
            if ( method_exists( $crm, 'render_customer_insights' ) ) {
                return $crm->render_customer_insights( $customer_id );
            }
        }
        return '';
    }

    /**
     * Customer info block (same fields as the backend Job Details metabox).
     */
    private function render_customer_info_block( $customer_id ) {
        $customer_id = (int) $customer_id;
        if ( empty( $customer_id ) ) {
            return '<div class="text-muted">' . esc_html__( 'No customer selected.', 'computer-repair-shop' ) . '</div>';
        }

        $user = get_user_by( 'id', $customer_id );
        if ( ! $user ) {
            return '<div class="text-muted">' . esc_html__( 'Customer not found.', 'computer-repair-shop' ) . '</div>';
        }

        $name   = $this->get_customer_name_for_display( $customer_id );
        $email  = get_user_meta( $customer_id, 'billing_email', true );
        if ( '' === $email ) {
            $email = $user->user_email;
        }
        $phone  = get_user_meta( $customer_id, 'billing_phone', true );
        if ( '' === $phone ) {
            $phone = get_user_meta( $customer_id, 'billing_phone_ol', true );
        }
        $company = get_user_meta( $customer_id, 'billing_company', true );
        $tax    = get_user_meta( $customer_id, 'billing_tax', true );

        $address_parts = array();
        foreach ( array( 'billing_address_1', 'billing_city', 'billing_postcode', 'billing_state', 'billing_country' ) as $key ) {
            $val = get_user_meta( $customer_id, $key, true );
            if ( ! empty( $val ) ) {
                $address_parts[] = $val;
            }
        }
        $address = implode( ', ', $address_parts );

        $display = $name;
        if ( ! empty( $company ) ) {
            $display .= ' (' . $company . ')';
        }

        $html  = '<div class="wcrb-summary-customer">';
        $html .= '<div class="wcrb-summary-customer-name"><i class="bi bi-person me-1"></i>' . esc_html( $display ) . '</div>';
        if ( ! empty( $email ) || ! empty( $phone ) ) {
            $html .= '<div class="wcrb-summary-customer-meta">';
            if ( ! empty( $email ) ) {
                $html .= '<span><strong>E :</strong> ' . esc_html( $email ) . '</span>';
            }
            if ( ! empty( $phone ) ) {
                $html .= '<span><strong>P :</strong> ' . esc_html( $phone ) . '</span>';
            }
            $html .= '</div>';
        }
        if ( ! empty( $tax ) ) {
            $html .= '<div class="wcrb-summary-customer-meta"><strong>' . esc_html__( 'Tax ID', 'computer-repair-shop' ) . ' :</strong> ' . esc_html( $tax ) . '</div>';
        }
        if ( ! empty( $address ) ) {
            $html .= '<div class="wcrb-summary-customer-meta"><strong>' . esc_html__( 'Address', 'computer-repair-shop' ) . ' :</strong> ' . esc_html( $address ) . '</div>';
        }
        $html .= '</div>';

        return $html;
    }

    // ---------------------------------------------------------------------
    // Devices tab
    // ---------------------------------------------------------------------

    private function render_tab_devices( $job_id ) {
        ?>
        <div class="wcrb-devices-editor-host" data-host="devices">
            <div id="wcrbDevicesEditor" class="wcrb-devices-editor">
                <?php $this->render_devices_card( $job_id ); ?>
            </div>
        </div>
        <?php
    }

    // ---------------------------------------------------------------------
    // Technicians tab
    // ---------------------------------------------------------------------

    private function render_tab_technicians( $job_id ) {
        ?>
        <div class="row g-4">
            <div class="col-12">
                <div class="card job-widget mb-4">
                    <div class="widget-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-person-gear me-2 text-primary"></i><?php esc_html_e( 'Assigned Technician(s)', 'computer-repair-shop' ); ?></h5>
                        <div class="d-flex flex-wrap gap-2">
                            <?php if ( $this->user_is_manager() ) : ?>
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#wcrbAddTechnicianModal">
                                    <i class="bi bi-person-plus me-1"></i><?php esc_html_e( 'Add Technician', 'computer-repair-shop' ); ?>
                                </button>
                            <?php endif; ?>
                            <?php $this->render_log_time_button( $job_id ); ?>
                        </div>
                    </div>
                    <div class="widget-body">
                        <div class="wcrb-technician-holder">
                            <?php $this->render_technician_select( $job_id ); ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php if ( ! $this->is_estimate( $job_id ) ) : ?>
            <div class="col-12">
                <div class="card job-widget mb-4">
                    <div class="widget-header">
                        <h5 class="mb-0"><i class="bi bi-stopwatch me-2 text-primary"></i><?php esc_html_e( 'Time Logs', 'computer-repair-shop' ); ?></h5>
                    </div>
                    <div class="widget-body">
                        <?php $this->render_technician_time_logs( $job_id ); ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
        <?php
    }

    private function render_log_time_button( $job_id ) {
        // Estimates have no time logs at all, so the "Log Time" action is job-only.
        if ( $this->is_estimate( $job_id ) ) {
            return;
        }

        $page_id = get_option( 'wc_rb_my_account_page_id' );
        if ( empty( $page_id ) ) {
            return;
        }
        $link = add_query_arg(
            array( 'screen' => 'timelog', 'job_id' => $job_id ),
            get_the_permalink( $page_id )
        );
        ?>
        <a href="<?php echo esc_url( $link ); ?>" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-stopwatch me-1"></i><?php esc_html_e( 'Log Time', 'computer-repair-shop' ); ?>
        </a>
        <?php
    }

    private function render_technician_time_logs( $job_id ) {
        global $wpdb;

        $roles           = (array) wp_get_current_user()->roles;
        $is_manager      = (bool) array_intersect( $roles, array( 'administrator', 'store_manager' ) );
        $show_technician = $is_manager; // technicians only see their own logs

        $table = $wpdb->prefix . 'wc_cr_time_logs';

        if ( $is_manager ) {
            $logs = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE job_id = %d ORDER BY start_time DESC", $job_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        } else {
            $logs = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE job_id = %d AND technician_id = %d ORDER BY start_time DESC", $job_id, get_current_user_id() ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        }

        if ( empty( $logs ) ) {
            echo '<div class="text-muted text-center py-3"><i class="bi bi-stopwatch me-1"></i>' . esc_html__( 'No time logs for this job yet.', 'computer-repair-shop' ) . '</div>';
            return;
        }
        ?>
        <div class="table-responsive">
            <table class="table table-sm align-middle wcrb-items-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th><?php esc_html_e( 'Started', 'computer-repair-shop' ); ?></th>
                        <th><?php esc_html_e( 'Ended', 'computer-repair-shop' ); ?></th>
                        <th><?php esc_html_e( 'Duration', 'computer-repair-shop' ); ?></th>
                        <th><?php esc_html_e( 'Activity', 'computer-repair-shop' ); ?></th>
                        <th><?php esc_html_e( 'Description', 'computer-repair-shop' ); ?></th>
                        <?php if ( $show_technician ) : ?><th><?php esc_html_e( 'Technician', 'computer-repair-shop' ); ?></th><?php endif; ?>
                        <th><?php esc_html_e( 'Status', 'computer-repair-shop' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $logs as $log ) :
                        $log_date_format = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
                        $start = ! empty( $log['start_time'] ) ? date_i18n( $log_date_format, strtotime( $log['start_time'] ) ) : '--';
                        $end   = ! empty( $log['end_time'] ) ? date_i18n( $log_date_format, strtotime( $log['end_time'] ) ) : '--';
                        $hours = ( ! empty( $log['total_minutes'] ) ) ? $log['total_minutes'] / 60 : 0;
                        $status_class = array(
                            'pending'  => 'warning',
                            'approved' => 'success',
                            'rejected' => 'danger',
                            'billed'   => 'info',
                        );
                        $badge = isset( $status_class[ $log['log_state'] ] ) ? $status_class[ $log['log_state'] ] : 'secondary';
                        ?>
                        <tr>
                            <td><?php echo esc_html( $log['log_id'] ); ?></td>
                            <td><?php echo esc_html( $start ); ?></td>
                            <td><?php echo esc_html( $end ); ?></td>
                            <td><?php echo esc_html( sprintf( '%.2f h', $hours ) ); ?></td>
                            <td><?php echo esc_html( $log['activity'] ); ?></td>
                            <td><?php echo esc_html( wp_trim_words( $log['work_description'], 10, '…' ) ); ?></td>
                            <?php if ( $show_technician ) :
                                $tech_user = ! empty( $log['technician_id'] ) ? get_userdata( $log['technician_id'] ) : false;
                                $tech_name = $tech_user ? $tech_user->display_name : __( 'Unknown', 'computer-repair-shop' );
                                ?>
                                <td><?php echo esc_html( $tech_name ); ?></td>
                            <?php endif; ?>
                            <td><span class="badge bg-<?php echo esc_attr( $badge ); ?>"><?php echo esc_html( ucfirst( $log['log_state'] ) ); ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
    }

    /**
     * Summary strip: status / payment / priority / totals.
     */
    private function render_summary_bar( $job_id ) {
        $status  = get_post_meta( $job_id, '_wc_order_status', true );
        $pay     = get_post_meta( $job_id, '_wc_payment_status', true );
        $status  = ! empty( $status ) ? $status : 'neworder';
        $pay     = ! empty( $pay ) ? $pay : 'nostatus';
        $prio    = get_post_meta( $job_id, '_wc_job_priority', true );
        $prio    = ( ! empty( $prio ) && is_string( $prio ) ) ? $prio : 'normal';

        // The real Order ID (formatted job number) comes from the jobs table, not the post ID.
        $job_number = $job_id;
        if ( class_exists( 'WCRB_JOBS_MANAGER' ) ) {
            $jobs_manager = WCRB_JOBS_MANAGER::getInstance();
            if ( $jobs_manager && method_exists( $jobs_manager, 'get_job_display_data' ) ) {
                $job_data = $jobs_manager->get_job_display_data( $job_id );
                if ( ! empty( $job_data['formatted_job_number'] ) ) {
                    $job_number = $job_data['formatted_job_number'];
                }
            }
        }

        // Customer details (same fields the backend Job Details metabox shows).
        $customer_id = (int) get_post_meta( $job_id, '_customer', true );
        $customer    = $customer_id ? get_userdata( $customer_id ) : false;
        $c_name = $c_email = $c_phone = $c_company = $c_tax = $c_address = '';
        if ( $customer ) {
            $c_name = trim( $customer->first_name . ' ' . $customer->last_name );
            if ( '' === $c_name ) {
                $c_name = $customer->display_name;
            }
            $c_email   = $customer->user_email;
            $c_phone   = get_user_meta( $customer_id, 'billing_phone', true );
            $c_company = get_user_meta( $customer_id, 'billing_company', true );
            $c_tax     = get_user_meta( $customer_id, 'billing_tax', true );

            $address_parts = array();
            foreach ( array( 'billing_address_1', 'billing_city', 'billing_postcode', 'billing_state', 'billing_country' ) as $key ) {
                $val = get_user_meta( $customer_id, $key, true );
                if ( ! empty( $val ) ) {
                    $address_parts[] = $val;
                }
            }
            $c_address = implode( ', ', $address_parts );
        }

        // Customers screen link (managers only - technicians cannot access it).
        $customer_url = '';
        if ( $customer_id ) {
            $roles = (array) wp_get_current_user()->roles;
            if ( array_intersect( $roles, array( 'administrator', 'store_manager' ) ) ) {
                $page_id      = get_option( 'wc_rb_my_account_page_id' );
                $base         = $page_id ? get_permalink( $page_id ) : home_url( '/' );
                $customer_url = add_query_arg( array( 'screen' => 'customers', 'customer_id' => $customer_id ), $base );
            }
        }

        $c_display = $c_name;
        if ( ! empty( $c_company ) ) {
            $c_display .= ' (' . $c_company . ')';
        }

        $order_type = get_post_meta( $job_id, '_wcrb_order_type_select', true );

        // Estimates have no staff status / payment status / priority controls
        // (their status is the customer's approve/reject), so those selects are
        // only rendered for jobs.
        $is_estimate = $this->is_estimate( $job_id );
        ?>
        <div class="wcrb-job-summary card mb-4">
            <div class="card-body">
                <div class="row g-4 align-items-start">
                    <?php if ( $customer ) : ?>
                        <div class="col-lg-4 col-md-4 col-12">
                            <div class="wcrb-summary-customer">
                                <?php if ( ! empty( $customer_url ) ) : ?>
                                    <a href="<?php echo esc_url( $customer_url ); ?>" class="wcrb-summary-customer-link" title="<?php esc_attr_e( 'Open customer', 'computer-repair-shop' ); ?>">
                                <?php endif; ?>
                                <div class="wcrb-summary-customer-name"><i class="bi bi-person me-1"></i><?php echo esc_html( $c_display ); ?></div>
                                <?php if ( ! empty( $c_email ) || ! empty( $c_phone ) ) : ?>
                                    <div class="wcrb-summary-customer-meta">
                                        <?php if ( ! empty( $c_email ) ) : ?><span><strong>E :</strong> <?php echo esc_html( $c_email ); ?></span><?php endif; ?>
                                        <?php if ( ! empty( $c_phone ) ) : ?><span><strong>P :</strong> <?php echo esc_html( $c_phone ); ?></span><?php endif; ?>
                                    </div>
                                <?php endif; ?>
                                <?php if ( ! empty( $c_address ) ) : ?>
                                    <div class="wcrb-summary-customer-meta"><strong><?php esc_html_e( 'Address', 'computer-repair-shop' ); ?> :</strong> <?php echo esc_html( $c_address ); ?></div>
                                <?php endif; ?>
                                <?php if ( ! empty( $customer_url ) ) : ?>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="<?php echo $customer ? 'col-lg-8 col-md-8 col-12' : 'col-12'; ?>">
                        <div class="row g-2">
                            <?php if ( ! $is_estimate ) : ?>
                            <div class="col-6 col-md-3">
                                <label class="wcrb-summary-field-label"><?php esc_html_e( 'Order Status', 'computer-repair-shop' ); ?></label>
                                <select name="wc_order_status" class="form-select form-select-sm">
                                    <?php
                                    if ( function_exists( 'wcrb_generate_status_options_grouped' ) ) {
                                        echo wcrb_generate_status_options_grouped( $status ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                                    } elseif ( function_exists( 'wc_generate_status_options' ) ) {
                                        echo wc_generate_status_options( $status ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="wcrb-summary-field-label"><?php esc_html_e( 'Payment Status', 'computer-repair-shop' ); ?></label>
                                <select name="wc_payment_status" class="form-select form-select-sm">
                                    <?php
                                    global $PAYMENT_STATUS_OBJ;
                                    echo ( $PAYMENT_STATUS_OBJ && method_exists( $PAYMENT_STATUS_OBJ, 'wc_generate_payment_status_options' ) )
                                        ? $PAYMENT_STATUS_OBJ->wc_generate_payment_status_options( $pay ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                                        : '';
                                    ?>
                                </select>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="wcrb-summary-field-label"><?php esc_html_e( 'Priority', 'computer-repair-shop' ); ?></label>
                                <select name="wc_job_priority" class="form-select form-select-sm">
                                    <?php foreach ( ( function_exists( 'wcrb_job_priorities' ) ? wcrb_job_priorities( 'array' ) : array() ) as $key => $value ) : ?>
                                        <option value="<?php echo esc_attr( $key ); ?>" <?php selected( $prio, $key ); ?>><?php echo esc_html( $value ); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <?php endif; // ! $is_estimate ?>
                            <div class="col-6 col-md-3">
                                <label class="wcrb-summary-field-label"><?php esc_html_e( 'Order Type', 'computer-repair-shop' ); ?></label>
                                <select name="wcrb_order_type_select" class="form-select form-select-sm">
                                    <option value="job" <?php selected( $order_type, 'job' ); ?>><?php esc_html_e( 'Repair Job', 'computer-repair-shop' ); ?></option>
                                    <option value="claim" <?php selected( $order_type, 'claim' ); ?>><?php esc_html_e( 'Warranty Claim', 'computer-repair-shop' ); ?></option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
        <?php
    }

    /**
     * Job details card: case number, dates, customer, details, technician.
     */
    private function render_job_details_card( $job_id ) {
        $case_number       = get_post_meta( $job_id, '_case_number', true );
        $pickup_date       = get_post_meta( $job_id, '_pickup_date', true );
        $delivery_date     = get_post_meta( $job_id, '_delivery_date', true );
        $next_service_date = get_post_meta( $job_id, '_next_service_date', true );
        $customer_id       = (int) get_post_meta( $job_id, '_customer', true );
        $case_detail       = get_post_meta( $job_id, '_case_detail', true );

        $enable_next_service = ( 'on' === get_option( 'wcrb_next_service_date' ) );

        if ( empty( $pickup_date ) ) {
            $pickup_date = get_the_date( 'Y-m-d', $job_id );
        }

        if ( empty( $case_number ) && function_exists( 'wc_generate_random_case_num' ) ) {
            $case_number = wc_generate_random_case_num();
        }

        $label = function_exists( 'wcrb_get_label' ) ? 'wcrb_get_label' : null;
        ?>
        <div class="card job-widget mb-4 wcrb-overview-card">
            <div class="widget-header">
                <h5 class="mb-0"><i class="bi bi-info-circle me-2 text-primary"></i><?php esc_html_e( 'Job Details', 'computer-repair-shop' ); ?></h5>
            </div>
            <div class="widget-body">
                <div class="row g-3">
                    <div class="col-lg-5">
                        <div class="mb-3">
                            <label class="form-label fw-semibold"><?php echo esc_html( $label ? $label( 'casenumber', 'first' ) : __( 'Case #', 'computer-repair-shop' ) ); ?></label>
                            <input type="text" class="form-control" name="case_number" value="<?php echo esc_attr( $case_number ); ?>">
                        </div>
                        <div class="row g-3">
                            <div class="col-12 col-sm-6">
                                <label class="form-label fw-semibold"><?php echo esc_html( $label ? $label( 'pickup_date', 'first' ) : __( 'Pickup date', 'computer-repair-shop' ) ); ?></label>
                                <input type="date" class="form-control" name="pickup_date" value="<?php echo esc_attr( $pickup_date ); ?>">
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label fw-semibold"><?php echo esc_html( $label ? $label( 'delivery_date', 'first' ) : __( 'Delivery date', 'computer-repair-shop' ) ); ?></label>
                                <input type="date" class="form-control" name="delivery_date" value="<?php echo esc_attr( $delivery_date ); ?>">
                            </div>
                            <?php if ( $enable_next_service ) : ?>
                                <div class="col-12">
                                    <label class="form-label fw-semibold"><?php echo esc_html( $label ? $label( 'nextservice_date', 'first' ) : __( 'Next service date', 'computer-repair-shop' ) ); ?></label>
                                    <input type="date" class="form-control" name="next_service_date" value="<?php echo esc_attr( $next_service_date ); ?>">
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="col-lg-7">
                        <label class="form-label fw-semibold"><?php esc_html_e( 'Job Details / Customer Notes', 'computer-repair-shop' ); ?></label>
                        <?php
                        $settings = array(
                            'textarea_name' => 'case_detail',
                            'textarea_rows' => 4,
                            'media_buttons' => false,
                            'teeny'         => true,
                            'quicktags'     => true,
                            'editor_height' => 130,
                            'resize'        => true,
                            /*
                             * Mirror the page direction so Arabic/Persian/Hebrew sites get
                             * an RTL editor (text aligned right, toolbar order flipped).
                             */
                            'tinymce'       => array(
                                'directionality' => is_rtl() ? 'rtl' : 'ltr',
                            ),
                        );
                        wp_editor( wp_kses_post( $case_detail ), 'wcrb_case_detail_editor', $settings );
                        ?>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Customer currently linked to an order/estimate (0 when none).
     *
     * Deliberately does NOT fall back to the "default walk-in customer": that
     * option is the template for NEW jobs only. An existing order whose
     * `_customer` is empty has no customer yet, so it must be able to load one
     * when the user picks a real customer without carrying the walk-in's
     * devices along.
     *
     * @param int $order_id Job or estimate post ID.
     * @return int
     */
    private function get_order_customer_id( $order_id ) {
        return max( 0, (int) get_post_meta( (int) $order_id, '_customer', true ) );
    }

    /**
     * May the customer-devices dropdown be offered for this customer?
     *
     * The default (Walk-in) customer is a shared placeholder, so its registered
     * devices are only offered when the store opts in with
     * Settings → General → "Load devices for Walk-in customer" (off by default).
     * Every other customer always gets the dropdown.
     *
     * @param int $customer_id Customer user ID.
     * @return bool
     */
    private function customer_devices_available( $customer_id ) {
        $customer_id = (int) $customer_id;
        if ( ! $customer_id ) {
            return false;
        }

        $default_customer = (int) get_option( 'wcrb_default_customer' );
        if ( $default_customer && $customer_id === $default_customer ) {
            return ( 'on' === get_option( 'wcrb_walkin_customer_devices' ) );
        }

        return true;
    }

    /**
     * Devices registered to a customer (customer-devices table), newest first.
     *
     * @param int $customer_id Customer user ID.
     * @param int $limit       Maximum rows.
     * @return array<int,object>
     */
    private function get_customer_registered_devices( $customer_id, $limit = 100 ) {
        global $wpdb;

        $customer_id = (int) $customer_id;
        if ( ! $customer_id ) {
            return array();
        }

        $table = $wpdb->prefix . 'wc_cr_customer_devices';
        $rows  = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$table} WHERE customer_id = %d ORDER BY device_id DESC LIMIT %d", // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            $customer_id,
            (int) $limit
        ) );

        return is_array( $rows ) ? $rows : array();
    }

    /**
     * One customer device as the {value, label, fields} shape the device rows use.
     *
     * The value is `device_post_id_serial` (or just the post ID) — the same
     * identifier the save pipeline and the evaluation rows expect.
     *
     * @param object $row Customer-devices row.
     * @return array
     */
    private function customer_device_entry( $row ) {
        global $WCRB_MANAGE_DEVICES;

        $post_id = isset( $row->device_post_id ) ? (string) $row->device_post_id : '';
        $serial  = isset( $row->serial_nuumber ) ? (string) $row->serial_nuumber : '';
        $pin     = isset( $row->pint_code ) ? (string) $row->pint_code : '';
        $label   = ( isset( $row->device_label ) && '' !== $row->device_label ) ? $row->device_label : return_device_label( $post_id );

        // The device columns of the row (Pin first, then any extra device fields).
        $fields = array(
            'device_post_id' => $post_id,
            'device_serial_id' => $serial,
            'device_login'   => $pin,
            'device_note'    => isset( $row->device_note ) ? (string) $row->device_note : '',
        );

        /*
         * Extras saved with the customer's device. They are stored as JSON because
         * a shop can add or rename those fields at any time, so a fixed column set
         * cannot hold them. Anything missing falls back to an empty string.
         */
        $saved_extras = array();
        if ( isset( $row->device_extra ) && '' !== $row->device_extra ) {
            $decoded      = json_decode( (string) $row->device_extra, true );
            $saved_extras = is_array( $decoded ) ? $decoded : array();
        }

        $body_arr = ( $WCRB_MANAGE_DEVICES && method_exists( $WCRB_MANAGE_DEVICES, 'return_extra_devices_fields' ) )
            ? $WCRB_MANAGE_DEVICES->return_extra_devices_fields( 'body', '', '' )
            : array();
        if ( is_array( $body_arr ) ) {
            foreach ( $body_arr as $field ) {
                $fields[ $field ] = isset( $saved_extras[ $field ] ) ? (string) $saved_extras[ $field ] : '';
            }
        }

        return array(
            'value'  => ( '' !== $serial ) ? $post_id . '_' . $serial : $post_id,
            'label'  => $label . ( '' !== $serial ? ' (' . $serial . ')' : '' ),
            'fields' => $fields,
        );
    }

    /**
     * Customer display name (prefers billing first/last, like the CRM).
     */
    private function get_customer_name_for_display( $customer_id ) {
        $customer_id = (int) $customer_id;
        if ( ! $customer_id ) {
            return '';
        }
        if ( class_exists( 'WCRB_CUSTOMER_CRM' ) ) {
            $crm = WCRB_CUSTOMER_CRM::getInstance();
            if ( method_exists( $crm, 'get_customer_display_name' ) ) {
                $name = $crm->get_customer_display_name( $customer_id );
                if ( '' !== $name ) {
                    return $name;
                }
            }
        }
        $user = get_user_by( 'id', $customer_id );
        if ( ! $user ) {
            return '';
        }
        $name = trim( $user->first_name . ' ' . $user->last_name );
        return ( '' !== $name ) ? $name : $user->display_name;
    }

    /**
     * Customer dropdown (Select2 + AJAX against the existing search endpoint).
     */
    private function render_customer_select( $customer_id, $context = 'customer', $with_nonce = true ) {
        $html = '';

        // The nonce only needs to exist once per form (the Customer tab owns it).
        if ( $with_nonce ) {
            $html .= wp_nonce_field( 'wcrb_nonce_adrepairbuddy', 'wcrb_nonce_adrepairbuddy_field', true, false );
        }

        $select_id = ( 'customer' === $context ) ? 'updatecustomer' : 'wcrb_' . sanitize_key( $context ) . '_customer';
        $html     .= '<select id="' . esc_attr( $select_id ) . '" name="customer" class="form-select wcrb_select_customers wcrb-customer-select">';

        if ( ! empty( $customer_id ) ) {
            $user = get_user_by( 'id', $customer_id );
            if ( $user ) {
                $name  = $this->get_customer_name_for_display( $customer_id );
                $phone = get_user_meta( $customer_id, 'billing_phone', true );
                if ( '' === $phone ) {
                    $phone = get_user_meta( $customer_id, 'billing_phone_ol', true );
                }

                $label = $customer_id . ' | ' . $name;
                if ( ! empty( $phone ) ) {
                    $label .= ' ( ' . $phone . ' )';
                }
                $html .= '<option selected value="' . esc_attr( $customer_id ) . '">' . esc_html( $label ) . '</option>';
            }
        }

        $html .= '</select>';
        return $html;
    }

    /**
     * Technician multi-select (same field name as the admin save handler).
     */
    private function render_technician_select( $job_id, $named = true ) {
        $current_roles = (array) wp_get_current_user()->roles;

        // Only managers/admins may change the assigned technician.
        if ( ! array_intersect( $current_roles, array( 'administrator', 'store_manager' ) ) ) {
            $technician_ids = get_post_meta( $job_id, '_technician', true );
            $names          = array();
            if ( ! empty( $technician_ids ) ) {
                foreach ( (array) $technician_ids as $tid ) {
                    $u = get_userdata( $tid );
                    if ( $u ) {
                        $names[] = trim( $u->first_name . ' ' . $u->last_name ) ?: $u->display_name;
                    }
                }
            }
            echo '<div class="form-control-plaintext">' . esc_html( $names ? implode( ', ', $names ) : __( 'Not assigned', 'computer-repair-shop' ) ) . '</div>';
            return;
        }

        $technicians = get_post_meta( $job_id, '_technician', true );
        $technicians = is_array( $technicians ) ? array_map( 'strval', $technicians ) : ( ! empty( $technicians ) ? array( (string) $technicians ) : array() );

        $users = get_users( array(
            'role__in' => array( 'technician', 'store_manager', 'administrator' ),
            'orderby'  => 'display_name',
            'order'    => 'ASC',
        ) );

        // The named select is the one that submits; copies (e.g. on the Customer
        // tab) are unnamed and kept in sync by JS so nothing is double-submitted.
        $name_attr = $named ? ' name="technician[]"' : '';

        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $name_attr is a fixed internal attribute string.
        echo '<select' . $name_attr . ' class="form-select wcrb-select2 wcrb-technician-select" multiple data-placeholder="' . esc_attr__( 'Select technician(s)', 'computer-repair-shop' ) . '">';
        foreach ( $users as $user ) {
            $label = trim( $user->first_name . ' ' . $user->last_name );
            $label = ( $label !== '' ) ? $label : $user->display_name;
            echo '<option value="' . esc_attr( $user->ID ) . '" ' . selected( in_array( (string) $user->ID, $technicians, true ), true, false ) . '>' . esc_html( $label ) . '</option>';
        }
        echo '</select>';
    }

    /**
     * Devices card with editable rows (preserves all data on save).
     */
    private function render_devices_card( $job_id ) {
        global $WCRB_MANAGE_DEVICES;

        $device_label     = $this->device_label();
        $imei_label       = get_option( 'wc_device_id_imei_label' ) ?: __( 'ID/IMEI', 'computer-repair-shop' );
        $pin_label        = get_option( 'wc_pin_code_label' ) ?: __( 'Pin Code/Password', 'computer-repair-shop' );
        $note_label       = get_option( 'wc_note_label' ) ?: __( 'Note', 'computer-repair-shop' );
        $pin_enabled      = ( 'on' === get_option( 'wc_pin_code_field' ) );
        $devices          = get_post_meta( $job_id, '_wc_device_data', true );
        $devices          = is_array( $devices ) ? $devices : array();
        $extra_body_fields = ( $WCRB_MANAGE_DEVICES && method_exists( $WCRB_MANAGE_DEVICES, 'return_extra_devices_fields' ) ) ? $WCRB_MANAGE_DEVICES->return_extra_devices_fields( 'body', '', '' ) : array();
        $extra_heads       = ( $WCRB_MANAGE_DEVICES && method_exists( $WCRB_MANAGE_DEVICES, 'return_extra_devices_fields' ) ) ? $WCRB_MANAGE_DEVICES->return_extra_devices_fields( 'heads', '', '' ) : '';
        $colspan           = $this->get_devices_colspan(); // Device, IMEI, [Pin], Note, [extras], Actions
        $order_customer_id = $this->get_order_customer_id( $job_id );
        $customer_devices  = $this->get_customer_registered_devices( $order_customer_id );
        $pin_field_name    = $pin_enabled ? 'device_login_html[]' : '';

        // The customer's own (already registered) devices. Picking one appends a
        // device row pre-filled from the customer-devices record — exactly like
        // "Add Model", which then flows into the item pickers and the silent save.
        // Rendered from the current customer; edit-job.js refreshes it whenever the
        // customer changes. The default (Walk-in) customer only gets it when the
        // store opted in (Settings → General → "Load devices for Walk-in customer").
        $offer_customer_devices = $this->customer_devices_available( $order_customer_id );
        $customer_device_items  = array();
        if ( $offer_customer_devices ) {
            foreach ( $customer_devices as $customer_device_row ) {
                $customer_device_items[] = $this->customer_device_entry( $customer_device_row );
            }
        }
        ?>
        <div class="card job-widget mb-4" id="wcrbDevicesCard">
            <div class="widget-header wcrb-devices-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <?php
                /* translators: %s: device label (lowercase), e.g. "Select customer device". */
                $customer_device_placeholder = sprintf( __( 'Select customer %s', 'computer-repair-shop' ), strtolower( $device_label ) );

                // The customer's registered devices sit left, beside the heading, so the
                // header only carries the two "new device" actions on the right.
                // Always rendered: a customer change (or a fresh page load) fills it
                // through AJAX, so the control can't be missing when it is needed.
                ?>
                <div class="wcrb-devices-header-main d-flex flex-wrap align-items-center gap-2 gap-lg-3">
                    <h5 class="mb-0"><i class="bi bi-laptop me-2 text-primary"></i><?php echo esc_html( $device_label ); ?></h5>
                    <div class="wcrb-customer-devices-picker d-flex align-items-center gap-2<?php echo empty( $customer_device_items ) ? ' d-none' : ''; ?>"
                         data-devices="<?php echo esc_attr( wp_json_encode( $customer_device_items ) ); ?>"
                         data-default-customer="<?php echo esc_attr( (int) get_option( 'wcrb_default_customer' ) ); ?>"
                         data-placeholder="<?php echo esc_attr( $customer_device_placeholder ); ?>">
                        <select id="wcrbCustomerDeviceSelect" class="form-select form-select-sm wcrb-device-select" disabled
                                data-placeholder="<?php echo esc_attr( $customer_device_placeholder ); ?>">
                            <option value=""><?php echo esc_html( $customer_device_placeholder ); ?></option>
                            <?php foreach ( $customer_device_items as $customer_entry ) : ?>
                                <option value="<?php echo esc_attr( $customer_entry['value'] ); ?>"><?php echo esc_html( $customer_entry['label'] ); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php
                        // The whole picker (dropdown included) is shown on every install so
                        // users can see what the feature offers; on a free install only the
                        // Add click is gated, and it reveals the shared Pro notice below.
                        ?>
                        <button type="button" class="btn btn-sm btn-outline-success text-nowrap<?php echo $this->has_pro() ? '' : ' wcrb-pro-gated'; ?>"
                                id="wcrbAddCustomerDevice" disabled
                                <?php if ( ! $this->has_pro() ) : ?>data-wcrb-notice="#wcrbCustomerDevicesProNotice"<?php endif; ?>>
                            <i class="bi bi-arrow-down-circle me-1"></i><?php esc_html_e( 'Add', 'computer-repair-shop' ); ?>
                        </button>
                    </div>
                    <?php echo $this->pro_notice_block( false, 'wcrbCustomerDevicesProNotice' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped markup from the helper. ?>
                </div>
                <div class="wcrb-devices-header-actions d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-sm btn-outline-primary" id="wcrbAddDeviceRow">
                        <i class="bi bi-plus-circle me-1"></i><?php printf( /* translators: %s: device label from Settings (e.g. "Model") */ esc_html__( 'Add %s', 'computer-repair-shop' ), esc_html( $device_label ) ); ?>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#wcrbAddDeviceModal">
                        <i class="bi bi-plus-lg me-1"></i><?php printf( /* translators: %s: device label from Settings (e.g. "Model") */ esc_html__( 'Add new %s', 'computer-repair-shop' ), esc_html( $device_label ) ); ?>
                    </button>
                </div>
            </div>
            <div class="widget-body">
                <div class="table-responsive">
                    <table class="table align-middle wcrb-devices-table" id="wcrbDevicesTable">
                        <thead>
                            <tr>
                                <th><?php echo esc_html( $device_label ); ?></th>
                                <th><?php echo esc_html( $imei_label ); ?></th>
                                <?php if ( $pin_enabled ) : ?><th><?php echo esc_html( $pin_label ); ?></th><?php endif; ?>
                                <th><?php echo esc_html( $note_label ); ?></th>
                                <?php echo $extra_heads; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                <th style="width:190px;"></th>
                            </tr>
                        </thead>
                        <tbody id="wcrbDevicesBody" data-colspan="<?php echo esc_attr( $colspan ); ?>"
                               data-customer="<?php echo esc_attr( $order_customer_id ); ?>"
                               data-pin-field="<?php echo esc_attr( $pin_field_name ); ?>">
                            <?php foreach ( $devices as $device ) :
                                $device_post_id = isset( $device['device_post_id'] ) ? $device['device_post_id'] : '';
                                $device_serial  = isset( $device['device_id'] ) ? $device['device_id'] : '';
                                $device_login   = isset( $device['device_login'] ) ? $device['device_login'] : '';
                                $device_note    = isset( $device['device_note'] ) ? $device['device_note'] : '';
                                $identifier     = ( ! empty( $device_serial ) ) ? $device_post_id . '_' . $device_serial : $device_post_id;
                                ?>
                                <tr class="wcrb-device-row">
                                    <td>
                                        <select name="device_post_id_html[]" class="form-select wcrb-device-select">
                                            <?php echo function_exists( 'wc_generate_device_options' ) ? wc_generate_device_options( $device_post_id ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                        </select>
                                    </td>
                                    <td><input type="text" class="form-control" name="device_serial_id_html[]" value="<?php echo esc_attr( $device_serial ); ?>"></td>
                                    <?php if ( $pin_enabled ) : ?>
                                        <td><input type="text" class="form-control" name="device_login_html[]" value="<?php echo esc_attr( $device_login ); ?>"></td>
                                    <?php endif; ?>
                                    <td><input type="text" class="form-control" name="device_note_html[]" value="<?php echo esc_attr( $device_note ); ?>"></td>
                                    <?php if ( is_array( $extra_body_fields ) ) : ?>
                                        <?php foreach ( $extra_body_fields as $field_id ) : ?>
                                            <td><input type="text" class="form-control" name="<?php echo esc_attr( $field_id ); ?>_html[]" value="<?php echo esc_attr( isset( $device[ $field_id ] ) ? $device[ $field_id ] : '' ); ?>"></td>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                    <td class="text-end text-nowrap">
                                        <?php if ( ! empty( $identifier ) ) : ?>
                                            <button type="button" class="btn btn-sm btn-outline-secondary toggle-eval-btn" data-device-identifier="<?php echo esc_attr( $identifier ); ?>" title="<?php esc_attr_e( 'Evaluation', 'computer-repair-shop' ); ?>"><i class="bi bi-clipboard2-pulse me-1"></i><?php esc_html_e( 'Evaluation', 'computer-repair-shop' ); ?></button>
                                        <?php endif; ?>
                                        <button type="button" class="btn btn-sm btn-outline-danger wcrb-remove-device-row"><i class="bi bi-trash"></i></button>
                                    </td>
                                </tr>
                                <?php
                                if ( ! empty( $identifier ) && $WCRB_MANAGE_DEVICES && method_exists( $WCRB_MANAGE_DEVICES, 'wcrb_generate_evaluation_row' ) ) {
                                    echo $WCRB_MANAGE_DEVICES->wcrb_generate_evaluation_row( $job_id, $identifier, $colspan ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                                }
                                ?>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <template id="wcrbDeviceRowTemplate">
                    <tr class="wcrb-device-row">
                        <td>
                            <select name="device_post_id_html[]" class="form-select wcrb-device-select">
                                <?php echo function_exists( 'wc_generate_device_options' ) ? wc_generate_device_options( '' ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            </select>
                        </td>
                        <td><input type="text" class="form-control" name="device_serial_id_html[]" value=""></td>
                        <?php if ( $pin_enabled ) : ?>
                            <td><input type="text" class="form-control" name="device_login_html[]" value=""></td>
                        <?php endif; ?>
                        <td><input type="text" class="form-control" name="device_note_html[]" value=""></td>
                        <?php if ( is_array( $extra_body_fields ) ) : ?>
                            <?php foreach ( $extra_body_fields as $field_id ) : ?>
                                <td><input type="text" class="form-control" name="<?php echo esc_attr( $field_id ); ?>_html[]" value=""></td>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        <td class="text-end text-nowrap">
                            <button type="button" class="btn btn-sm btn-outline-secondary toggle-eval-btn" data-device-identifier="" title="<?php esc_attr_e( 'Evaluation', 'computer-repair-shop' ); ?>"><i class="bi bi-clipboard2-pulse me-1"></i><?php esc_html_e( 'Evaluation', 'computer-repair-shop' ); ?></button>
                            <button type="button" class="btn btn-sm btn-outline-danger wcrb-remove-device-row"><i class="bi bi-trash"></i></button>
                        </td>
                    </tr>
                </template>
                <p class="text-muted small mb-0"><?php esc_html_e( 'Empty rows are ignored when saving. Use Evaluation to record the pre/post condition of any device.', 'computer-repair-shop' ); ?></p>
                <?php if ( ! empty( $devices ) ) :
                    $print_url = add_query_arg( array( 'rbtemplate' => 'evaluation_report', 'eval_action' => 'print' ), $this->get_print_screen_url( $job_id ) );
                    $email_url = add_query_arg( array( 'rbtemplate' => 'evaluation_report', 'eval_action' => 'email' ), $this->get_print_screen_url( $job_id ) );
                    ?>
                    <div class="device-eval-actions mt-3 d-flex flex-wrap gap-2">
                        <a class="btn btn-sm btn-outline-primary" target="_blank" rel="noopener" href="<?php echo esc_url( $print_url ); ?>">
                            <i class="bi bi-printer me-1"></i><?php esc_html_e( 'Print Evaluation', 'computer-repair-shop' ); ?>
                        </a>
                        <a class="btn btn-sm btn-outline-success" target="_blank" rel="noopener" href="<?php echo esc_url( $email_url ); ?>">
                            <i class="bi bi-envelope me-1"></i><?php esc_html_e( 'Email Evaluation to Customer', 'computer-repair-shop' ); ?>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    // ---------------------------------------------------------------------
    // Form scaffolding
    // ---------------------------------------------------------------------

    /**
     * Hidden fields required by the admin save pipeline.
     */
    private function render_form_hidden_fields( $job_id ) {
        // Core edit_post fields.
        wp_nonce_field( 'update-post_' . $job_id, '_wpnonce' );
        ?>
        <input type="hidden" name="action" value="editpost">
        <input type="hidden" name="post_ID" value="<?php echo esc_attr( $job_id ); ?>">
        <input type="hidden" name="post_type" value="<?php echo esc_attr( get_post_type( $job_id ) ); ?>">
        <input type="hidden" name="original_post_status" value="<?php echo esc_attr( get_post_status( $job_id ) ); ?>">
        <input type="hidden" name="can_review_it" value="YES">

        <?php // Metabox nonce the save handler requires. ?>
        <input type="hidden" name="wc_jobs_features_sub" value="<?php echo esc_attr( wp_create_nonce( 'wc_meta_box_nonce' ) ); ?>">

        <?php // Front-end markers used by the guard + redirect. ?>
        <input type="hidden" name="wcrb_frontend_edit" value="1">
        <input type="hidden" name="wcrb_frontend_edit_nonce" value="<?php echo esc_attr( wp_create_nonce( 'wcrb_frontend_edit_' . $job_id ) ); ?>">

        <?php // Active tab, so the redirect returns the user to where they saved from. ?>
        <input type="hidden" name="wcrb_active_tab" id="wcrbActiveTab" value="">
        <?php
    }

    // ---------------------------------------------------------------------
    // Items & Services tab
    // ---------------------------------------------------------------------

    /**
     * Load a job's line items grouped by type.
     *
     * @param int $job_id Job ID.
     * @return array
     */
    private function get_line_items( $job_id ) {
        global $wpdb;

        $items_table = $wpdb->prefix . 'wc_cr_order_items';
        $meta_table  = $wpdb->prefix . 'wc_cr_order_itemmeta';

        $grouped = array( 'parts' => array(), 'products' => array(), 'services' => array(), 'extras' => array() );

        $rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$items_table} WHERE order_id = %d ORDER BY order_item_id ASC", $job_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

        foreach ( $rows as $row ) {
            $type = $row->order_item_type;
            if ( ! isset( $grouped[ $type ] ) ) {
                continue;
            }

            $metas = $wpdb->get_results( $wpdb->prepare( "SELECT meta_key, meta_value FROM {$meta_table} WHERE order_item_id = %d", $row->order_item_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            $meta  = array();
            foreach ( $metas as $m ) {
                $meta[ $m->meta_key ] = $m->meta_value;
            }

            $grouped[ $type ][] = array(
                'name' => wp_unslash( $row->order_item_name ),
                'meta' => $meta,
            );
        }

        return $grouped;
    }

    

    private function render_tab_items( $job_id ) {
        $use_taxes = ( 'on' === get_option( 'wc_use_taxes' ) );
        $woo_mode  = function_exists( 'is_parts_switch_woo' ) ? is_parts_switch_woo() : false;
        $grouped   = $this->get_line_items( $job_id );

        $show_products = ( $woo_mode || ! empty( $grouped['products'] ) );
        $show_parts    = ( ! $woo_mode || ! empty( $grouped['parts'] ) );
        ?>
        <div class="wcrb-items-editor-host" data-host="items">
            <div id="wcrbItemsEditor" class="wcrb-items-editor">
                <div class="row g-4">
                    <div class="col-xl-9">
                        <?php
                        if ( $show_products ) {
                            $this->render_products_section( $job_id, $use_taxes );
                        }
                        $this->render_services_section( $job_id, $use_taxes );
                        if ( $show_parts ) {
                            $this->render_parts_section( $job_id, $use_taxes );
                        }
                        $this->render_extras_section( $job_id, $use_taxes );
                        ?>
                    </div>
                    <div class="col-xl-3">
                        <?php $this->render_items_totals( $job_id, $use_taxes ); ?>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Products section (WooCommerce products mode).
     */
    private function render_products_section( $job_id, $use_taxes ) {
        ?>
        <div class="card job-widget mb-4 wcrb-items-section" data-item-type="products">
            <div class="widget-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h5 class="mb-0"><i class="bi bi-box-seam me-2 text-primary"></i><?php esc_html_e( 'Products', 'computer-repair-shop' ); ?></h5>
                <div class="d-flex gap-2 align-items-center">
                    <select id="wcrbSelectProduct" class="wcrb-product-search form-select form-select-sm"
                            data-security="<?php echo esc_attr( wp_create_nonce( 'search-products' ) ); ?>"
                            data-placeholder="<?php esc_attr_e( 'Search product…', 'computer-repair-shop' ); ?>"
                            data-exclude_type="variable" data-display_stock="true" style="min-width:240px;"></select>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="wcrbAddProduct">
                        <i class="bi bi-plus-circle me-1"></i><?php esc_html_e( 'Add Product', 'computer-repair-shop' ); ?>
                    </button>
                </div>
                <div class="w-100"><?php $this->render_recent_chips( 'products' ); ?></div>
            </div>
            <div class="widget-body">
                <div class="table-responsive">
                    <table class="table table-sm align-middle wcrb-items-table">
                        <thead>
                            <tr>
                                <th><?php esc_html_e( 'Name', 'computer-repair-shop' ); ?></th>
                                <th><?php esc_html_e( 'SKU', 'computer-repair-shop' ); ?></th>
                                <th><?php echo esc_html( $this->device_label() ); ?></th>
                                <th style="width:80px;"><?php esc_html_e( 'Qty', 'computer-repair-shop' ); ?></th>
                                <th style="width:110px;"><?php esc_html_e( 'Price', 'computer-repair-shop' ); ?></th>
                                <?php if ( $use_taxes ) : ?>
                                    <th><?php esc_html_e( 'Tax (%)', 'computer-repair-shop' ); ?></th>
                                    <th><?php esc_html_e( 'Tax', 'computer-repair-shop' ); ?></th>
                                <?php endif; ?>
                                <th><?php esc_html_e( 'Total', 'computer-repair-shop' ); ?></th>
                            </tr>
                        </thead>
                        <tbody class="wcrb-items-body" data-item-type="products">
                            <?php echo function_exists( 'wc_print_existing_products' ) ? wc_print_existing_products( $job_id ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Parts section (native Parts post type, device-based select).
     */
    private function render_parts_section( $job_id, $use_taxes ) {
        global $WCRB_PARTS;

        $device_entries = wcrb_job_device_entries_for_pickers( $job_id );
        ?>
        <div class="card job-widget mb-4 wcrb-items-section" data-item-type="parts">
            <div class="widget-header">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h5 class="mb-1"><i class="bi bi-nut me-2 text-primary"></i><?php esc_html_e( 'Parts', 'computer-repair-shop' ); ?></h5>
                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#wcrbAddPartModal">
                        <i class="bi bi-plus-circle me-1"></i><?php esc_html_e( 'Add new part', 'computer-repair-shop' ); ?>
                    </button>
                </div>
                <div class="row g-2 wcrb-parts-selects" id="wcrbPartsSelects">
                    <?php foreach ( $device_entries as $device_entry ) : ?>
                        <div class="col-md-6 wcrb-device-picker" data-device-key="<?php echo esc_attr( $device_entry['key'] ); ?>">
                            <?php
                            if ( $WCRB_PARTS && method_exists( $WCRB_PARTS, 'add_parts_dropdown_by_device' ) ) {
                                echo $WCRB_PARTS->add_parts_dropdown_by_device( $device_entry['device_id'], $device_entry['serial'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                            }
                            ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="w-100 mt-2"><?php $this->render_recent_chips( 'parts', true ); ?></div>
            </div>
            <div class="widget-body">
                <div class="table-responsive">
                    <table class="table table-sm align-middle wcrb-items-table">
                        <thead>
                            <tr>
                                <th><?php esc_html_e( 'Name', 'computer-repair-shop' ); ?></th>
                                <th><?php esc_html_e( 'Code', 'computer-repair-shop' ); ?></th>
                                <th><?php esc_html_e( 'Capacity', 'computer-repair-shop' ); ?></th>
                                <th><?php echo esc_html( $this->device_label() ); ?></th>
                                <th style="width:80px;"><?php esc_html_e( 'Qty', 'computer-repair-shop' ); ?></th>
                                <th style="width:110px;"><?php esc_html_e( 'Price', 'computer-repair-shop' ); ?></th>
                                <?php if ( $use_taxes ) : ?>
                                    <th><?php esc_html_e( 'Tax (%)', 'computer-repair-shop' ); ?></th>
                                    <th><?php esc_html_e( 'Tax', 'computer-repair-shop' ); ?></th>
                                <?php endif; ?>
                                <th><?php esc_html_e( 'Total', 'computer-repair-shop' ); ?></th>
                            </tr>
                        </thead>
                        <tbody class="wcrb-items-body" data-item-type="parts">
                            <?php echo function_exists( 'wc_print_existing_parts' ) ? wc_print_existing_parts( $job_id ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </tbody>
                    </table>
                </div>
                <div class="parts_body_message"></div>
            </div>
        </div>
        <?php
    }

    /**
     * Device-scoped Services dropdown (mirrors the device-based Parts select).
     *
     * When a device is given, only services active for that device are listed
     * (device > brand > type precedence) and each option shows that device's
     * resolved price. With no device, every service is listed.
     *
     * @param int|string $device_id Device post ID, or '' for the no-device default.
     * @param string     $serial    IMEI/serial for this unit (same device twice).
     * @param array      $services  Pre-fetched rep_services posts.
     * @return string
     */
    private function render_services_select( $device_id, $serial = '', $services = array() ) {
        global $WCRB_DEVICE_SERVICES;

        $serial = (string) $serial;

        // One picker per device + IMEI: a model listed twice is two units.
        $device_key = ( ! empty( $device_id ) && '' !== $serial ) ? $device_id . '_' . $serial : $device_id;
        $name_id    = ( ! empty( $device_key ) ) ? 'service_device_' . $device_key : 'service_device';
        $label      = ( ! empty( $device_id ) )
            ? sprintf(
                /* translators: %s: device title (and IMEI when present). */
                __( 'Select Service For %s', 'computer-repair-shop' ),
                return_device_label( $device_id ) . ( ( '' !== $serial ) ? ' (' . $serial . ')' : '' )
            )
            : __( 'Select Service', 'computer-repair-shop' );

        $out  = '<select class="form-select form-select-sm wc_small_select addrepairservicetolist wcrb-service-device-select"';
        $out .= ' name="' . esc_attr( $name_id ) . '" id="' . esc_attr( $name_id ) . '"';
        $out .= ' data-device-id="' . esc_attr( $device_id ) . '" data-device-serial="' . esc_attr( $serial ) . '"';
        $out .= ' data-device-key="' . esc_attr( $device_key ) . '" data-label="' . esc_attr( $label ) . '">';
        $out .= '<option value="">' . esc_html( $label ) . '</option>';

        if ( ! empty( $services ) ) {
            foreach ( $services as $service ) {
                // Only services offered for this device.
                if ( ! empty( $device_id )
                    && $WCRB_DEVICE_SERVICES
                    && method_exists( $WCRB_DEVICE_SERVICES, 'is_service_active_for_device' )
                    && ! $WCRB_DEVICE_SERVICES->is_service_active_for_device( $service->ID, $device_id ) ) {
                    continue;
                }

                $code       = get_post_meta( $service->ID, '_service_code', true );
                $label_text = ( ! empty( $code ) ) ? $code . ' | ' . $service->post_title : $service->post_title;

                $price_text = '';
                if ( ! empty( $device_id )
                    && $WCRB_DEVICE_SERVICES
                    && method_exists( $WCRB_DEVICE_SERVICES, 'get_price_by_device_for_service' ) ) {
                    $price = $WCRB_DEVICE_SERVICES->get_price_by_device_for_service( $device_id, $service->ID );
                    if ( '' !== $price && false !== $price && null !== $price ) {
                        $price_text = ' — ' . wp_strip_all_tags( wc_cr_currency_format( $price ) );
                    }
                }

                $out .= '<option value="' . esc_attr( $service->ID ) . '" data-label="' . esc_attr( $label_text ) . '">'
                    . esc_html( $label_text . $price_text ) . '</option>';
            }
        }

        $out .= '</select>';
        return $out;
    }

    /**
     * Services section (device-based selects; picking a service auto-adds it, like Parts).
     */
    private function render_services_section( $job_id, $use_taxes ) {
        // Staff picker: drafts and other unpublished services stay bookable here.
        $services   = get_posts( array(
            'post_type'      => 'rep_services',
            'post_status'    => wcrb_staff_service_statuses(),
            'posts_per_page' => -1,
            'no_found_rows'  => true,
            'orderby'        => 'title',
            'order'          => 'ASC',
        ) );
        $device_entries = wcrb_job_device_entries_for_pickers( $job_id );

        // Each service checked against each device reads that service's meta and
        // that device's terms. Prime both once instead of per service/device pair.
        if ( ! empty( $services ) ) {
            update_meta_cache( 'post', wp_list_pluck( $services, 'ID' ) );
        }
        // Prime device terms + meta once (these are IDs, so prime the caches directly;
        // update_post_caches() expects post objects).
        $wcrb_device_ids = array_values( array_filter( array_map( 'intval', wp_list_pluck( $device_entries, 'device_id' ) ) ) );
        if ( ! empty( $wcrb_device_ids ) ) {
            update_meta_cache( 'post', $wcrb_device_ids );
            update_object_term_cache( $wcrb_device_ids, 'rep_devices' );
        }
        ?>
        <div class="card job-widget mb-4 wcrb-items-section" data-item-type="services">
            <div class="widget-header">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h5 class="mb-1"><i class="bi bi-tools me-2 text-primary"></i><?php esc_html_e( 'Services', 'computer-repair-shop' ); ?></h5>
                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#wcrbAddServiceModal">
                        <i class="bi bi-plus-circle me-1"></i><?php esc_html_e( 'Add New Service', 'computer-repair-shop' ); ?>
                    </button>
                </div>
                <div class="row g-2 wcrb-services-selects" id="wcrbServicesSelects">
                    <?php foreach ( $device_entries as $device_entry ) : ?>
                        <div class="col-md-6 wcrb-device-picker" data-device-key="<?php echo esc_attr( $device_entry['key'] ); ?>">
                            <?php echo $this->render_services_select( $device_entry['device_id'], $device_entry['serial'], $services ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="w-100 mt-2"><?php $this->render_recent_chips( 'services' ); ?></div>
            </div>
            <div class="widget-body">
                <div class="table-responsive">
                    <table class="table table-sm align-middle wcrb-items-table">
                        <thead>
                            <tr>
                                <th><?php esc_html_e( 'Name', 'computer-repair-shop' ); ?></th>
                                <th><?php esc_html_e( 'Service Code', 'computer-repair-shop' ); ?></th>
                                <th><?php echo esc_html( $this->device_label() ); ?></th>
                                <th style="width:80px;"><?php esc_html_e( 'Qty', 'computer-repair-shop' ); ?></th>
                                <th style="width:110px;"><?php esc_html_e( 'Price', 'computer-repair-shop' ); ?></th>
                                <?php if ( $use_taxes ) : ?>
                                    <th><?php esc_html_e( 'Tax (%)', 'computer-repair-shop' ); ?></th>
                                    <th><?php esc_html_e( 'Tax', 'computer-repair-shop' ); ?></th>
                                <?php endif; ?>
                                <th><?php esc_html_e( 'Total', 'computer-repair-shop' ); ?></th>
                            </tr>
                        </thead>
                        <tbody class="wcrb-items-body" data-item-type="services">
                            <?php echo function_exists( 'wc_print_existing_services' ) ? wc_print_existing_services( $job_id ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </tbody>
                    </table>
                </div>
                <div class="services_body_message"></div>
            </div>
        </div>
        <?php
    }

    /**
     * Other items section.
     */
    private function render_extras_section( $job_id, $use_taxes ) {
        ?>
        <div class="card job-widget mb-4 wcrb-items-section" data-item-type="extras">
            <div class="widget-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-plus-square-dotted me-2 text-primary"></i><?php esc_html_e( 'Other Items', 'computer-repair-shop' ); ?></h5>
                <button type="button" class="btn btn-sm btn-outline-primary" id="wcrbAddExtra">
                    <i class="bi bi-plus-circle me-1"></i><?php esc_html_e( 'Add Inline Item', 'computer-repair-shop' ); ?>
                </button>
            </div>
            <div class="widget-body">
                <div class="table-responsive">
                    <table class="table table-sm align-middle wcrb-items-table">
                        <thead>
                            <tr>
                                <th><?php esc_html_e( 'Name', 'computer-repair-shop' ); ?></th>
                                <th><?php esc_html_e( 'Code', 'computer-repair-shop' ); ?></th>
                                <th><?php echo esc_html( $this->device_label() ); ?></th>
                                <th style="width:80px;"><?php esc_html_e( 'Qty', 'computer-repair-shop' ); ?></th>
                                <th style="width:110px;"><?php esc_html_e( 'Price', 'computer-repair-shop' ); ?></th>
                                <?php if ( $use_taxes ) : ?>
                                    <th><?php esc_html_e( 'Tax (%)', 'computer-repair-shop' ); ?></th>
                                    <th><?php esc_html_e( 'Tax', 'computer-repair-shop' ); ?></th>
                                <?php endif; ?>
                                <th><?php esc_html_e( 'Total', 'computer-repair-shop' ); ?></th>
                            </tr>
                        </thead>
                        <tbody class="wcrb-items-body" data-item-type="extras">
                            <?php echo function_exists( 'wc_print_existing_extras' ) ? wc_print_existing_extras( $job_id ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </tbody>
                    </table>
                </div>
                <div class="extra_body_message"></div>
            </div>
        </div>
        <?php
    }

    /**
     * Device post IDs attached to a job (for per-device parts selects).
     */
    private function get_job_device_ids( $job_id ) {
        $devices = get_post_meta( $job_id, '_wc_device_data', true );
        $ids     = array();
        if ( is_array( $devices ) ) {
            foreach ( $devices as $device ) {
                if ( ! empty( $device['device_post_id'] ) ) {
                    $ids[] = $device['device_post_id'];
                }
            }
        }
        return $ids;
    }

    /**
     * Resolve the tax-inclusive/exclusive mode for a job.
     *
     * Precedence:
     *   1. The job's own setting (_wc_prices_inclu_exclu).
     *   2. The RepairBuddy option (wc_prices_inclu_exclu).
     *   3. Default: inclusive.
     *
     * @param int $job_id Job ID.
     * @return string 'inclusive' or 'exclusive'.
     */
    private function resolve_tax_mode( $job_id ) {
        $allowed = array( 'inclusive', 'exclusive' );

        $mode = get_post_meta( $job_id, '_wc_prices_inclu_exclu', true );
        if ( ! in_array( $mode, $allowed, true ) ) {
            $mode = get_option( 'wc_prices_inclu_exclu' );
        }
        if ( ! in_array( $mode, $allowed, true ) ) {
            $mode = 'inclusive';
        }

        return $mode;
    }


    

    

    

    

    

    private function render_items_totals( $job_id, $use_taxes, $context = 'editor' ) {
        $inclusive = ( 'inclusive' === $this->resolve_tax_mode( $job_id ) );
        $grand     = function_exists( 'wc_order_grand_total' ) ? wc_order_grand_total( $job_id, 'grand_total' ) : 0;
        $balance   = function_exists( 'wc_order_grand_total' ) ? wc_order_grand_total( $job_id, 'balance' ) : 0;
        $currency  = function_exists( 'return_wc_rb_currency_symbol' ) ? return_wc_rb_currency_symbol() : '';
        $is_rail   = ( 'rail' === $context );

        // Mirror the wp-admin job box rows (wc_jobs_features_c): the same type totals,
        // per-type taxes, Received and (managers only) Job Expenses.
        $woo_mode      = function_exists( 'is_parts_switch_woo' ) ? is_parts_switch_woo() : false;
        $line_items    = $this->get_line_items( $job_id );
        $show_products = ( $woo_mode || ! empty( $line_items['products'] ) );
        $show_parts    = ( ! $woo_mode || ! empty( $line_items['parts'] ) );

        $received = $grand - $balance;
        $fmt      = function ( $v ) {
            return function_exists( 'wc_cr_currency_format' ) ? wc_cr_currency_format( $v ) : $v;
        };

        // Job / estimate discount. Shown on estimates too, using the same mechanism.
        $is_estimate    = $this->is_estimate( $job_id );
        $discount       = function_exists( 'wc_order_grand_total' ) ? wc_order_grand_total( $job_id, 'discount_total' ) : 0;
        $discount_value = (float) get_post_meta( $job_id, '_wc_job_discount', true );
        $discount_type  = get_post_meta( $job_id, '_wc_job_discount_type', true ) ?: 'fixed';
        $discount_tax_mode = get_post_meta( $job_id, '_wc_job_discount_tax_mode', true );
        $discount_tax_mode = ( 'after_tax' === $discount_tax_mode ) ? 'after_tax' : 'before_tax';

        // The bill before the discount: grand total + the discount that was given.
        $subtotal_before_discount = $grand + $discount;

        // The browser recomputes the discount from these figures while lines are edited.
        // Raw (pre-tax) breakdown, matching what the JS sums from the item rows.
        $breakdown = function_exists( 'wcrb_calculate_order_totals' ) ? wcrb_calculate_order_totals( $job_id ) : array();
        $items_sum = (float) ( isset( $breakdown['products_total'] ) ? $breakdown['products_total'] : 0 )
                   + (float) ( isset( $breakdown['parts_total'] ) ? $breakdown['parts_total'] : 0 )
                   + (float) ( isset( $breakdown['services_total'] ) ? $breakdown['services_total'] : 0 )
                   + (float) ( isset( $breakdown['extras_total'] ) ? $breakdown['extras_total'] : 0 );
        $tax_sum = (float) ( isset( $breakdown['products_tax'] ) ? $breakdown['products_tax'] : 0 )
                 + (float) ( isset( $breakdown['part_tax'] ) ? $breakdown['part_tax'] : 0 )
                 + (float) ( isset( $breakdown['service_tax'] ) ? $breakdown['service_tax'] : 0 )
                 + (float) ( isset( $breakdown['extra_tax'] ) ? $breakdown['extra_tax'] : 0 );

        // Job Expenses is admin/store_manager only, exactly like the backend —
        // and estimates do not have that row at all.
        $expenses = null;
        if ( ! $this->is_estimate( $job_id ) && $this->user_is_manager() && class_exists( 'WC_CR_Expense_Manager' ) ) {
            $expense_manager = WC_CR_Expense_Manager::getInstance();
            if ( method_exists( $expense_manager, 'get_job_expense_total' ) ) {
                $expenses = $expense_manager->get_job_expense_total( $job_id );
            }
        }
        ?>
        <div class="card job-widget wcrb-items-totals<?php echo $is_rail ? ' wcrb-overview-totals-card' : ''; ?>"
             data-inclusive="<?php echo $inclusive ? '1' : '0'; ?>"
             data-currency="<?php echo esc_attr( $currency ); ?>"
             data-server-grand="<?php echo esc_attr( $grand ); ?>"
             data-server-balance="<?php echo esc_attr( $balance ); ?>"
             data-server-subtotal="<?php echo esc_attr( $items_sum ); ?>"
             data-server-tax="<?php echo esc_attr( $tax_sum ); ?>"
             data-server-discount="<?php echo esc_attr( $discount ); ?>"
             data-server-taxmode="<?php echo esc_attr( $discount_tax_mode ); ?>">
            <div class="widget-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-calculator me-2 text-primary"></i><?php esc_html_e( 'Totals', 'computer-repair-shop' ); ?></h5>
                <?php if ( $use_taxes ) : ?>
                    <div class="btn-group btn-group-sm wcrb-tax-mode-toggle" role="group" data-current="<?php echo $inclusive ? 'inclusive' : 'exclusive'; ?>">
                        <button type="button" class="btn btn-outline-secondary<?php echo $inclusive ? '' : ' active'; ?>" data-tax-mode="exclusive"><?php esc_html_e( 'Excl. Tax', 'computer-repair-shop' ); ?></button>
                        <button type="button" class="btn btn-outline-secondary<?php echo $inclusive ? ' active' : ''; ?>" data-tax-mode="inclusive"><?php esc_html_e( 'Incl. Tax', 'computer-repair-shop' ); ?></button>
                    </div>
                <?php endif; ?>
            </div>
            <div class="widget-body">
                <?php if ( $use_taxes && ! $is_rail ) : ?>
                    <select name="wc_prices_inclu_exclu" id="wc_prices_inclu_exclu" class="d-none" aria-hidden="true" tabindex="-1">
                        <option value="exclusive" <?php selected( ! $inclusive ); ?>>exclusive</option>
                        <option value="inclusive" <?php selected( $inclusive ); ?>>inclusive</option>
                    </select>
                <?php endif; ?>
                <ul class="list-unstyled mb-0 wcrb-totals-list">
                    <?php if ( $show_products ) : ?>
                        <li class="d-flex justify-content-between"><span><?php esc_html_e( 'Products Total', 'computer-repair-shop' ); ?></span><strong data-total="products">0</strong></li>
                    <?php endif; ?>
                    <?php if ( $show_parts ) : ?>
                        <li class="d-flex justify-content-between"><span><?php esc_html_e( 'Parts Total', 'computer-repair-shop' ); ?></span><strong data-total="parts">0</strong></li>
                    <?php endif; ?>
                    <li class="d-flex justify-content-between"><span><?php esc_html_e( 'Services Total', 'computer-repair-shop' ); ?></span><strong data-total="services">0</strong></li>
                    <li class="d-flex justify-content-between"><span><?php esc_html_e( 'Extras Total', 'computer-repair-shop' ); ?></span><strong data-total="extras">0</strong></li>

                    <?php if ( $use_taxes ) : ?>
                        <?php if ( $show_products ) : ?>
                            <li class="d-flex justify-content-between"><span><?php esc_html_e( 'Products Tax', 'computer-repair-shop' ); ?></span><strong data-total="products_tax">0</strong></li>
                        <?php endif; ?>
                        <?php if ( $show_parts ) : ?>
                            <li class="d-flex justify-content-between"><span><?php esc_html_e( 'Parts Tax', 'computer-repair-shop' ); ?></span><strong data-total="parts_tax">0</strong></li>
                        <?php endif; ?>
                        <li class="d-flex justify-content-between"><span><?php esc_html_e( 'Services Tax', 'computer-repair-shop' ); ?></span><strong data-total="services_tax">0</strong></li>
                        <li class="d-flex justify-content-between"><span><?php esc_html_e( 'Extras Tax', 'computer-repair-shop' ); ?></span><strong data-total="extras_tax">0</strong></li>
                    <?php endif; ?>

                    <?php // The discount is a bill-level adjustment: type totals above keep showing what was sold. ?>
                    <li class="d-flex justify-content-between border-top pt-2 mt-2 wcrb-subtotal-row">
                        <span><?php esc_html_e( 'Subtotal', 'computer-repair-shop' ); ?></span>
                        <strong data-total="subtotal"><?php echo esc_html( $fmt( $subtotal_before_discount ) ); ?></strong>
                    </li>
                        <li class="d-flex justify-content-between align-items-center wcrb-discount-row" data-discount-row>
                            <span>
                                <?php esc_html_e( 'Discount', 'computer-repair-shop' ); ?>
                            </span>
                            <span class="d-flex align-items-center gap-2">
                                <strong class="text-danger" data-total="discount"><?php echo esc_html( $fmt( $discount ) ); ?></strong>
                                <button type="button"
                                        class="btn btn-sm btn-outline-secondary wcrb-discount-edit<?php echo $this->has_pro() ? '' : ' wcrb-pro-gated'; ?>"
                                        title="<?php esc_attr_e( 'Edit discount', 'computer-repair-shop' ); ?>"
                                        aria-label="<?php esc_attr_e( 'Edit discount', 'computer-repair-shop' ); ?>"
                                        <?php if ( ! $this->has_pro() ) : ?>data-wcrb-notice="#wcrbDiscountProNotice"<?php endif; ?>>
                                    <i class="bi bi-pencil-square"></i>
                                </button>
                            </span>
                        </li>
                        <li class="wcrb-discount-editor d-none" data-discount-editor>
                            <div class="wcrb-discount-editor-inner">
                                <div class="d-flex gap-2 align-items-center flex-wrap">
                                    <input type="number" step="any" min="0" class="form-control form-control-sm wcrb-discount-input"
                                           value="<?php echo esc_attr( $discount_value ); ?>"
                                           aria-label="<?php esc_attr_e( 'Discount', 'computer-repair-shop' ); ?>">
                                    <select class="form-select form-select-sm wcrb-discount-type"
                                            aria-label="<?php esc_attr_e( 'Discount type', 'computer-repair-shop' ); ?>">
                                        <option value="fixed" <?php selected( 'fixed', $discount_type ); ?>><?php esc_html_e( 'Fixed', 'computer-repair-shop' ); ?></option>
                                        <option value="percent" <?php selected( 'percent', $discount_type ); ?>><?php esc_html_e( 'Percent', 'computer-repair-shop' ); ?></option>
                                    </select>
                                </div>

                                <?php if ( $use_taxes ) : ?>
                                    <?php
                                    /*
                                     * Only meaningful when tax is on. With no tax the two modes
                                     * are identical, so the choice is hidden rather than shown
                                     * as a no-op.
                                     *
                                     * Each copy of the card needs its own radio group: two cards
                                     * sharing one name inside the same form are merged into a
                                     * single group by the browser, which would clear the default.
                                     */
                                    $taxmode_group = 'wcrb_discount_tax_mode_' . $job_id . '_' . ( $is_rail ? 'rail' : 'main' );
                                    ?>
                                    <div class="wcrb-discount-taxmode mt-2">
                                        <div class="form-check form-check-sm">
                                            <input class="form-check-input wcrb-discount-taxmode-input" type="radio" name="<?php echo esc_attr( $taxmode_group ); ?>"
                                                   id="<?php echo esc_attr( $taxmode_group . '_before' ); ?>" value="before_tax"
                                                   <?php checked( 'before_tax', $discount_tax_mode ); ?>>
                                            <label class="form-check-label small" for="<?php echo esc_attr( $taxmode_group . '_before' ); ?>">
                                                <?php esc_html_e( 'Discount the prices (tax goes down)', 'computer-repair-shop' ); ?>
                                            </label>
                                        </div>
                                        <div class="form-check form-check-sm">
                                            <input class="form-check-input wcrb-discount-taxmode-input" type="radio" name="<?php echo esc_attr( $taxmode_group ); ?>"
                                                   id="<?php echo esc_attr( $taxmode_group . '_after' ); ?>" value="after_tax"
                                                   <?php checked( 'after_tax', $discount_tax_mode ); ?>>
                                            <label class="form-check-label small" for="<?php echo esc_attr( $taxmode_group . '_after' ); ?>">
                                                <?php esc_html_e( 'Credit against the bill (tax unchanged)', 'computer-repair-shop' ); ?>
                                            </label>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <div class="d-flex gap-2 align-items-center mt-2">
                                    <button type="button" class="btn btn-sm btn-primary wcrb-discount-save">
                                        <i class="bi bi-check-lg me-1"></i><?php esc_html_e( 'Apply', 'computer-repair-shop' ); ?>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary wcrb-discount-cancel">
                                        <?php esc_html_e( 'Cancel', 'computer-repair-shop' ); ?>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-link text-danger ms-auto wcrb-discount-clear">
                                        <?php esc_html_e( 'Remove', 'computer-repair-shop' ); ?>
                                    </button>
                                </div>
                                <div class="wcrb-discount-msg small mt-2" aria-live="polite"></div>
                            </div>
                        </li>
                        <?php echo $this->pro_notice_block( false, 'wcrbDiscountProNotice' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped markup from the helper. ?>

                    <li class="d-flex justify-content-between border-top pt-2 mt-2"><span class="fs-5"><?php esc_html_e( 'Grand Total', 'computer-repair-shop' ); ?></span><strong class="fs-5 text-primary" data-total="grand"><?php echo esc_html( $fmt( $grand ) ); ?></strong></li>
                    <li class="d-flex justify-content-between"><span><?php esc_html_e( 'Received', 'computer-repair-shop' ); ?></span><strong class="text-success" data-total="received"><?php echo esc_html( $fmt( $received ) ); ?></strong></li>
                    <li class="d-flex justify-content-between"><span><?php esc_html_e( 'Balance', 'computer-repair-shop' ); ?></span><strong class="text-danger" data-total="balance"><?php echo esc_html( $fmt( $balance ) ); ?></strong></li>

                    <?php if ( null !== $expenses && ! $this->is_estimate( $job_id ) ) : ?>
                        <li class="d-flex justify-content-between border-top pt-2 mt-2"><span><?php esc_html_e( 'Job Expenses', 'computer-repair-shop' ); ?></span><strong class="text-warning" data-total="expenses"><?php echo esc_html( $fmt( $expenses ) ); ?></strong></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
        <?php
    }

    /**
     * Sticky save bar.
     */
    private function render_action_bar( $job_id ) {
        $page_id  = get_option( 'wc_rb_my_account_page_id' );
        $base     = $page_id ? get_permalink( $page_id ) : home_url( '/' );
        $is_estimate = $this->is_estimate( $job_id );

        $list_screen = $is_estimate ? 'estimates' : 'jobs';
        $list_label  = $is_estimate ? __( 'Back to Estimates', 'computer-repair-shop' ) : __( 'Back to Jobs', 'computer-repair-shop' );
        $save_label  = $is_estimate ? __( 'Save Estimate', 'computer-repair-shop' ) : __( 'Save Job', 'computer-repair-shop' );

        $jobs_url = add_query_arg( array( 'screen' => $list_screen ), $base );

        $grand   = function_exists( 'wc_order_grand_total' ) ? wc_order_grand_total( $job_id, 'grand_total' ) : 0;
        $balance = function_exists( 'wc_order_grand_total' ) ? wc_order_grand_total( $job_id, 'balance' ) : 0;
        ?>
        <div class="wcrb-job-action-bar">
            <?php // Row 1: job/estimate actions. Row 2: navigation + totals + save. ?>
            <?php $this->render_job_actions_row( $job_id ); ?>

            <div class="wcrb-job-action-bar-main">
                <a href="<?php echo esc_url( $jobs_url ); ?>" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left me-1"></i><?php echo esc_html( $list_label ); ?>
                </a>
                <div class="d-flex align-items-center gap-3">
                    <div class="wcrb-action-totals">
                        <span class="wcrb-action-total wcrb-pill wcrb-pill-total">
                            <span class="wcrb-action-total-label"><?php esc_html_e( 'Total', 'computer-repair-shop' ); ?></span>
                            <strong id="wcrbSummaryTotal"><?php echo esc_html( function_exists( 'wc_cr_currency_format' ) ? wc_cr_currency_format( $grand ) : $grand ); ?></strong>
                        </span>
                        <span class="wcrb-action-total wcrb-pill wcrb-pill-balance">
                            <span class="wcrb-action-total-label"><?php esc_html_e( 'Balance', 'computer-repair-shop' ); ?></span>
                            <strong id="wcrbSummaryBalance"><?php echo esc_html( function_exists( 'wc_cr_currency_format' ) ? wc_cr_currency_format( $balance ) : $balance ); ?></strong>
                        </span>
                    </div>

                    <?php // Payment actions sit between the Balance pill and Save Job.
                          // Estimates cannot take payments, so neither button is shown. ?>
                    <?php if ( ! $is_estimate ) : ?>
                        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#openTakePaymentModal" recordid="<?php echo esc_attr( $job_id ); ?>">
                            <i class="bi bi-credit-card me-1"></i><?php esc_html_e( 'Take Payment', 'computer-repair-shop' ); ?>
                        </button>
                        <?php if ( class_exists( 'WooCommerce' ) && function_exists( 'wcrb_is_method_woocommerce' ) && wcrb_is_method_woocommerce() ) : ?>
                            <button type="button" class="btn btn-outline-primary btn-sm wcrb-generate-payment-link"
                                    recordid="<?php echo esc_attr( $job_id ); ?>"
                                    data-security="<?php echo esc_attr( wp_create_nonce( 'wcrb_nonce_adrepairbuddy' ) ); ?>">
                                <i class="bi bi-link-45deg me-1"></i><?php esc_html_e( 'Generate Online Payment Link', 'computer-repair-shop' ); ?>
                            </button>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php if ( ! $this->order_is_locked( $job_id ) ) : ?>
                        <button type="submit" class="btn btn-primary btn-sm" id="wcrbJobSaveBtn">
                            <i class="bi bi-save me-1"></i><?php echo esc_html( $save_label ); ?>
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
    }

    private function render_modals( $job_id ) {
        $is_estimate = $this->is_estimate( $job_id );

        $this->render_extra_field_modal();
        $this->render_appointment_modal( $job_id );

        // Payment/expense pickups are job-only (an estimate cannot take money).
        if ( ! $is_estimate ) {
            $this->render_payment_modal();
            $this->render_expense_modal( $job_id );
        }

        $this->render_add_customer_modal();
        $this->render_edit_customer_modal();
        $this->render_add_technician_modal();
        $this->render_add_part_modal();
        $this->render_add_service_modal();
        $this->render_edit_service_row_modal();
        $this->render_add_device_modal();

        // Duplicate Job modal (Bootstrap front box). wcrb_ajax.js wires its
        // show/submit handlers on the shared front-end.
        if ( class_exists( 'WCRB_DUPLICATE_JOB' ) ) {
            $page_id = get_option( 'wc_rb_my_account_page_id' );
            WCRB_DUPLICATE_JOB::getInstance()->wcrb_duplicate_job_reveal_front_box( $page_id );
        }
    }

    /**
     * Add-customer modal. Uses the same fields as the customers screen.
     */
    private function render_add_customer_modal() {
        if ( ! $this->user_can_add_customer() ) {
            return;
        }
        $fields = '';
        if ( class_exists( 'WCRB_CUSTOMER_CRM' ) ) {
            $crm    = WCRB_CUSTOMER_CRM::getInstance();
            $fields = method_exists( $crm, 'render_add_customer_fields' ) ? $crm->render_add_customer_fields() : '';
        }
        ?>
        <div class="modal fade" id="wcrbAddCustomerModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-scrollable">
                <div class="modal-content">
                    <form id="wcrbAddCustomerForm" novalidate>
                        <div class="modal-header">
                            <h5 class="modal-title"><?php esc_html_e( 'Add Customer', 'computer-repair-shop' ); ?></h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="alert alert-danger d-none" id="wcrbAddCustomerError"></div>
                            <div class="row g-3">
                                <?php echo $fields; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php esc_html_e( 'Cancel', 'computer-repair-shop' ); ?></button>
                            <button type="submit" class="btn btn-primary" id="wcrbSaveCustomer"><?php esc_html_e( 'Add Customer', 'computer-repair-shop' ); ?></button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Edit-customer modal. Fields are loaded via AJAX for the currently selected customer.
     */
    private function render_edit_customer_modal() {
        if ( ! $this->user_is_manager() ) {
            return;
        }
        ?>
        <div class="modal fade" id="wcrbEditCustomerModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-scrollable">
                <div class="modal-content">
                    <form id="wcrbEditCustomerForm" novalidate>
                        <input type="hidden" name="customer_id" id="wcrbEditCustomerId" value="">
                        <div class="modal-header">
                            <h5 class="modal-title"><?php esc_html_e( 'Edit Customer', 'computer-repair-shop' ); ?></h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="alert alert-danger d-none" id="wcrbEditCustomerError"></div>
                            <div class="row g-3" id="wcrbEditCustomerFields"></div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php esc_html_e( 'Cancel', 'computer-repair-shop' ); ?></button>
                            <?php if ( $this->has_pro() ) : ?>
                            <button type="submit" class="btn btn-primary" id="wcrbUpdateCustomer"><?php esc_html_e( 'Save Customer', 'computer-repair-shop' ); ?></button>
                            <?php else : ?>
                            <?php echo $this->pro_notice_block( true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static, escaped markup from the helper. ?>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Add-technician modal (managers only). Posts to the shared
     * wc_post_customer endpoint with userrole=technician, like wp-admin.
     */
    private function render_add_technician_modal() {
        if ( ! $this->user_is_manager() ) {
            return;
        }
        ?>
        <div class="modal fade" id="wcrbAddTechnicianModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-scrollable">
                <div class="modal-content">
                    <form id="wcrbAddTechnicianForm" novalidate>
                        <div class="modal-header">
                            <h5 class="modal-title"><?php esc_html_e( 'Add a new technician', 'computer-repair-shop' ); ?></h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="alert alert-danger d-none" id="wcrbAddTechnicianError"></div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold"><?php esc_html_e( 'First Name', 'computer-repair-shop' ); ?> *</label>
                                    <input type="text" class="form-control" name="reg_fname" id="wcrbTechFirstName" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold"><?php esc_html_e( 'Last Name', 'computer-repair-shop' ); ?></label>
                                    <input type="text" class="form-control" name="reg_lname" id="wcrbTechLastName">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold"><?php esc_html_e( 'Email', 'computer-repair-shop' ); ?> *</label>
                                    <input type="email" class="form-control" name="reg_email" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold"><?php esc_html_e( 'Phone Number', 'computer-repair-shop' ); ?></label>
                                    <input type="text" class="form-control" name="customer_phone">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold"><?php esc_html_e( 'City', 'computer-repair-shop' ); ?></label>
                                    <input type="text" class="form-control" name="customer_city">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold"><?php esc_html_e( 'Postal Code', 'computer-repair-shop' ); ?></label>
                                    <input type="text" class="form-control" name="zip_code">
                                </div>
                            </div>
                            <input type="hidden" name="userrole" value="technician">
                            <?php wp_nonce_field( 'wcrb_nonce_addstaff', 'wcrb_nonce_addstaff_field' ); ?>
                            <p class="text-muted small mt-3 mb-0"><?php esc_html_e( '(*) fields are required.', 'computer-repair-shop' ); ?></p>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php esc_html_e( 'Cancel', 'computer-repair-shop' ); ?></button>
                            <button type="submit" class="btn btn-primary" id="wcrbSaveTechnician"><?php esc_html_e( 'Add Technician', 'computer-repair-shop' ); ?></button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Add-part modal. Posts to the shared wc_add_part_for_fly endpoint.
     */
    private function render_add_part_modal() {
        ?>
        <div class="modal fade" id="wcrbAddPartModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-scrollable">
                <div class="modal-content">
                    <form id="wcrbAddPartForm" novalidate>
                        <div class="modal-header">
                            <h5 class="modal-title"><?php esc_html_e( 'Add a new part', 'computer-repair-shop' ); ?></h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="alert alert-danger d-none" id="wcrbAddPartError"></div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold"><?php esc_html_e( 'Part Name', 'computer-repair-shop' ); ?> *</label>
                                    <input type="text" class="form-control" name="part_partName" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold"><?php esc_html_e( 'Part Price', 'computer-repair-shop' ); ?> *</label>
                                    <input type="number" step="any" class="form-control" name="part_price" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold"><?php esc_html_e( 'Select Brand', 'computer-repair-shop' ); ?></label>
                                    <?php
                                    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render_taxonomy_field() returns escaped markup.
                                    echo $this->render_taxonomy_field( array(
                                        'name'      => 'part_partBrand',
                                        'id'        => 'wcrbNewPartBrand',
                                        'label'     => esc_html__( 'Select Brand', 'computer-repair-shop' ),
                                        'taxonomy'  => 'brand_type',
                                        'post_type' => 'rep_products',
                                    ) ); ?>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold"><?php esc_html_e( 'Select Type', 'computer-repair-shop' ); ?></label>
                                    <?php
                                    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render_taxonomy_field() returns escaped markup.
                                    echo $this->render_taxonomy_field( array(
                                        'name'      => 'part_partType',
                                        'id'        => 'wcrbNewPartType',
                                        'label'     => esc_html__( 'Select Type', 'computer-repair-shop' ),
                                        'taxonomy'  => 'part_type',
                                        'post_type' => 'rep_products',
                                    ) ); ?>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold"><?php esc_html_e( 'Manufacturing Code', 'computer-repair-shop' ); ?> *</label>
                                    <input type="text" class="form-control" name="part_manufacturingCode" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold"><?php esc_html_e( 'Stock Code', 'computer-repair-shop' ); ?></label>
                                    <input type="text" class="form-control" name="part_StockCode">
                                </div>
                            </div>
                            <?php wp_nonce_field( 'wc_computer_repair_mb_nonce', 'wc_rb_mb_device_submit' ); ?>
                            <p class="text-muted small mt-3 mb-0"><?php esc_html_e( '(*) fields are required.', 'computer-repair-shop' ); ?></p>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php esc_html_e( 'Cancel', 'computer-repair-shop' ); ?></button>
                            <button type="submit" class="btn btn-primary" id="wcrbSavePart"><?php esc_html_e( 'Add Part', 'computer-repair-shop' ); ?></button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Add-service modal. Posts to the shared wc_add_service_for_fly endpoint.
     */
    private function render_add_service_modal() {
        ?>
        <div class="modal fade" id="wcrbAddServiceModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-scrollable">
                <div class="modal-content">
                    <form id="wcrbAddServiceForm" novalidate>
                        <div class="modal-header">
                            <h5 class="modal-title"><?php esc_html_e( 'Add a new service', 'computer-repair-shop' ); ?></h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="alert alert-danger d-none" id="wcrbAddServiceError"></div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold"><?php esc_html_e( 'Service Name', 'computer-repair-shop' ); ?> *</label>
                                    <input type="text" class="form-control" name="service_serviceName" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold"><?php esc_html_e( 'Select Type', 'computer-repair-shop' ); ?></label>
                                    <?php
                                    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render_taxonomy_field() returns escaped markup.
                                    echo $this->render_taxonomy_field( array(
                                        'name'      => 'service_serviceType',
                                        'id'        => 'wcrbNewServiceType',
                                        'label'     => esc_html__( 'Select Type', 'computer-repair-shop' ),
                                        'taxonomy'  => 'service_type',
                                        'post_type' => 'rep_services',
                                    ) ); ?>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold"><?php esc_html_e( 'Service Code', 'computer-repair-shop' ); ?></label>
                                    <input type="text" class="form-control" name="service_ServiceCode">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold"><?php esc_html_e( 'Service Cost', 'computer-repair-shop' ); ?> *</label>
                                    <input type="number" step="any" class="form-control" name="service_cost" required>
                                </div>
                                <div class="col-md-12">
                                    <div class="form-check">
                                        <input type="hidden" name="service_hide_in_booking" value="0">
                                        <input type="checkbox" class="form-check-input" id="wcrbAddServiceHideInBooking" name="service_hide_in_booking" value="1" checked>
                                        <label class="form-check-label" for="wcrbAddServiceHideInBooking"><?php esc_html_e( 'Hide from booking form', 'computer-repair-shop' ); ?></label>
                                    </div>
                                </div>
                            </div>
                            <?php wp_nonce_field( 'wcrb_nonce_adrepairbuddy', 'wcrb_nonce_adrepairbuddy_field' ); ?>
                            <p class="text-muted small mt-3 mb-0"><?php esc_html_e( '(*) fields are required.', 'computer-repair-shop' ); ?></p>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php esc_html_e( 'Cancel', 'computer-repair-shop' ); ?></button>
                            <button type="submit" class="btn btn-primary" id="wcrbSaveService"><?php esc_html_e( 'Add Service', 'computer-repair-shop' ); ?></button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Edit-service-row dialog (shared by jobs and estimates).
     *
     * Re-points an existing row at another catalog service, or — with "Other" —
     * adds a service to the catalog on confirm (same result as the "Add a new
     * service" modal: published, with type, code and cost). Qty, price and tax
     * start from the row being edited. edit-job.js owns the behaviour.
     */
    private function render_edit_service_row_modal() {
        $use_taxes = ( get_option( 'wc_use_taxes' ) === 'on' );
        ?>
        <div class="modal fade" id="wcrbEditServiceRowModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-scrollable">
                <div class="modal-content">
                    <form id="wcrbEditServiceRowForm" novalidate>
                        <div class="modal-header">
                            <h5 class="modal-title"><?php esc_html_e( 'Edit service', 'computer-repair-shop' ); ?></h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php esc_attr_e( 'Close', 'computer-repair-shop' ); ?>"></button>
                        </div>
                        <div class="modal-body">
                            <div class="alert alert-danger d-none" id="wcrbEditServiceRowError"></div>
                            <div class="alert alert-info d-none" id="wcrbEditServiceRowNotice"></div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold" for="wcrbEditServiceSelect"><?php esc_html_e( 'Service', 'computer-repair-shop' ); ?> *</label>
                                    <select class="form-select" id="wcrbEditServiceSelect" name="service">
                                        <option value=""><?php esc_html_e( 'Loading…', 'computer-repair-shop' ); ?></option>
                                    </select>
                                </div>
                                <div class="col-md-6 d-none" id="wcrbEditServiceNameWrap">
                                    <label class="form-label fw-semibold" for="wcrbEditServiceName"><?php esc_html_e( 'Service Name', 'computer-repair-shop' ); ?> *</label>
                                    <input type="text" class="form-control" id="wcrbEditServiceName" name="service_name">
                                    <div class="form-text"><?php esc_html_e( 'Added to Services when you update.', 'computer-repair-shop' ); ?></div>
                                </div>
                                <div class="col-md-6 d-none" id="wcrbEditServiceTypeWrap">
                                    <label class="form-label fw-semibold" for="wcrbEditServiceType"><?php esc_html_e( 'Select Type', 'computer-repair-shop' ); ?></label>
                                    <?php
                                    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render_taxonomy_field() returns escaped markup.
                                    echo $this->render_taxonomy_field( array(
                                        'name'      => 'service_type',
                                        'id'        => 'wcrbEditServiceType',
                                        'label'     => esc_html__( 'Select Type', 'computer-repair-shop' ),
                                        'taxonomy'  => 'service_type',
                                        'post_type' => 'rep_services',
                                    ) ); ?>
                                </div>
                                <div class="col-md-12 d-none" id="wcrbEditServiceHideWrap">
                                    <div class="form-check">
                                        <input type="checkbox" class="form-check-input" id="wcrbEditServiceHideInBooking" checked>
                                        <label class="form-check-label" for="wcrbEditServiceHideInBooking"><?php esc_html_e( 'Hide from booking form', 'computer-repair-shop' ); ?></label>
                                        <div class="form-text"><?php esc_html_e( 'Applies when the service is added to Services.', 'computer-repair-shop' ); ?></div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold" for="wcrbEditServiceCode"><?php esc_html_e( 'Service Code', 'computer-repair-shop' ); ?></label>
                                    <input type="text" class="form-control" id="wcrbEditServiceCode" name="service_code">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold" for="wcrbEditServiceDevice"><?php echo esc_html( $this->device_label() ); ?></label>
                                    <select class="form-select" id="wcrbEditServiceDevice"></select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold" for="wcrbEditServiceQty"><?php esc_html_e( 'Qty', 'computer-repair-shop' ); ?></label>
                                    <input type="number" step="any" class="form-control" id="wcrbEditServiceQty" name="qty">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold" for="wcrbEditServicePrice"><?php esc_html_e( 'Price', 'computer-repair-shop' ); ?></label>
                                    <input type="number" step="any" class="form-control" id="wcrbEditServicePrice" name="price">
                                </div>
                                <?php if ( $use_taxes ) : ?>
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold" for="wcrbEditServiceTax"><?php esc_html_e( 'Tax', 'computer-repair-shop' ); ?></label>
                                        <select class="form-select" id="wcrbEditServiceTax" name="tax">
                                            <option value=""><?php esc_html_e( 'Select tax', 'computer-repair-shop' ); ?></option>
                                            <?php
                                            echo wc_generate_tax_options( array( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                                                'wc_default_tax_value' => get_option( 'wc_primary_tax' ),
                                                'value_type'           => 'tax_rate',
                                            ) );
                                            ?>
                                        </select>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php esc_html_e( 'Cancel', 'computer-repair-shop' ); ?></button>
                            <button type="submit" class="btn btn-primary" id="wcrbUpdateServiceRow"><?php esc_html_e( 'Update', 'computer-repair-shop' ); ?></button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Render a taxonomy term input as a text field + <datalist> (existing terms
     * as suggestions) plus a "+" link to the wp-admin term editor.
     *
     * Users can pick an existing term or type a new one; the create handlers
     * resolve the value via wcrb_resolve_taxonomy_term() (which inserts missing
     * terms, needed because these taxonomies are hierarchical).
     *
     * @param array $args name, id, label, taxonomy, post_type, required, value.
     * @return string
     */
    private function render_taxonomy_field( $args ) {
        $args = wp_parse_args( $args, array(
            'name'      => '',
            'id'        => '',
            'label'     => '',
            'taxonomy'  => '',
            'post_type' => '',
            'required'  => false,
            'value'     => '',
        ) );

        if ( empty( $args['name'] ) || empty( $args['taxonomy'] ) ) {
            return '';
        }

        $terms = get_terms( array( 'taxonomy' => $args['taxonomy'], 'hide_empty' => false ) );
        $names = ( is_wp_error( $terms ) || empty( $terms ) ) ? array() : wp_list_pluck( $terms, 'name' );

        $id      = ( ! empty( $args['id'] ) ) ? $args['id'] : $args['name'];
        $list_id = $id . '_wcrblist';
        $tax_url = admin_url( 'edit-tags.php?taxonomy=' . rawurlencode( $args['taxonomy'] ) . '&post_type=' . rawurlencode( $args['post_type'] ) );

        ob_start();
        ?>
        <div class="input-group">
            <input type="text" class="form-control"
                   name="<?php echo esc_attr( $args['name'] ); ?>"
                   id="<?php echo esc_attr( $id ); ?>"
                   list="<?php echo esc_attr( $list_id ); ?>"
                   value="<?php echo esc_attr( $args['value'] ); ?>"
                   placeholder="<?php echo esc_attr( $args['label'] ); ?>"
                   autocomplete="off"
                   <?php echo $args['required'] ? 'required' : ''; ?>>
            <datalist id="<?php echo esc_attr( $list_id ); ?>">
                <?php foreach ( $names as $name ) : ?>
                    <option value="<?php echo esc_attr( $name ); ?>"></option>
                <?php endforeach; ?>
            </datalist>
            <a class="btn btn-outline-secondary" href="<?php echo esc_url( $tax_url ); ?>" target="_blank" rel="noopener"
               title="<?php echo esc_attr( sprintf( /* translators: %s: field label (e.g. "Model" or "Manufacturer") */ __( 'Add %s', 'computer-repair-shop' ), $args['label'] ) ); ?>">
                <i class="bi bi-plus-lg"></i>
            </a>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Add-device modal (catalog device). Reuses wc_add_device_for_manufacture,
     * same as the wp-admin "Add New Device" reveal form.
     */
    private function render_add_device_modal() {
        $device_label = $this->device_label();
        $brand_label  = ( empty( get_option( 'wc_device_brand_label' ) ) ) ? __( 'Device Brand', 'computer-repair-shop' ) : get_option( 'wc_device_brand_label' );
        $type_label   = ( empty( get_option( 'wc_device_type_label' ) ) ) ? __( 'Device Type', 'computer-repair-shop' ) : get_option( 'wc_device_type_label' );
        ?>
        <div class="modal fade" id="wcrbAddDeviceModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-scrollable">
                <div class="modal-content">
                    <form id="wcrbAddDeviceForm" novalidate>
                        <div class="modal-header">
                            <h5 class="modal-title"><?php printf( /* translators: %s: device label from Settings (e.g. "Model") */ esc_html__( 'Add New %s', 'computer-repair-shop' ), esc_html( $device_label ) ); ?></h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="alert alert-danger d-none" id="wcrbAddDeviceError"></div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold"><?php printf( /* translators: %s: brand label from Settings */ esc_html__( 'Select %s', 'computer-repair-shop' ), esc_html( $brand_label ) ); ?> *</label>
                                    <?php
                                    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render_taxonomy_field() returns escaped markup.
                                    echo $this->render_taxonomy_field( array(
                                        'name'      => 'manufacture',
                                        'id'        => 'wcrbNewDeviceBrand',
                                        'label'     => esc_html( sprintf( /* translators: %s: brand label from Settings */ __( 'Select %s', 'computer-repair-shop' ), $brand_label ) ),
                                        'taxonomy'  => 'device_brand',
                                        'post_type' => 'rep_devices',
                                        'required'  => true,
                                    ) ); ?>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold"><?php printf( /* translators: %s: type label from Settings */ esc_html__( 'Select %s', 'computer-repair-shop' ), esc_html( $type_label ) ); ?> *</label>
                                    <?php
                                    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render_taxonomy_field() returns escaped markup.
                                    echo $this->render_taxonomy_field( array(
                                        'name'      => 'devicetype',
                                        'id'        => 'wcrbNewDeviceType',
                                        'label'     => esc_html( sprintf( /* translators: %s: type label from Settings */ __( 'Select %s', 'computer-repair-shop' ), $type_label ) ),
                                        'taxonomy'  => 'device_type',
                                        'post_type' => 'rep_devices',
                                    ) ); ?>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold"><?php printf( /* translators: %s: device label from Settings (e.g. "Model") */ esc_html__( '%s Name', 'computer-repair-shop' ), esc_html( $device_label ) ); ?> *</label>
                                    <input type="text" class="form-control" name="device_name" id="wcrbNewDeviceName" required>
                                </div>
                                <div class="col-md-6 d-flex align-items-end">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="disable_in_booking_form" value="yes" id="wcrbDisableDeviceBooking">
                                        <label class="form-check-label" for="wcrbDisableDeviceBooking">
                                            <?php printf( /* translators: %s: device label from Settings */ esc_html__( 'Disable this %s in booking forms', 'computer-repair-shop' ), esc_html( $device_label ) ); ?>
                                        </label>
                                    </div>
                                </div>
                            </div>
                            <?php wp_nonce_field( 'wcrb_nonce_adrepairbuddy', 'wcrb_nonce_adrepairbuddy_field' ); ?>
                            <p class="text-muted small mt-3 mb-0"><?php esc_html_e( '(*) fields are required.', 'computer-repair-shop' ); ?></p>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php esc_html_e( 'Close', 'computer-repair-shop' ); ?></button>
                            <button type="submit" class="btn btn-primary" id="wcrbSaveDevice"><?php printf( /* translators: %s: device label from Settings (e.g. "Model") */ esc_html__( 'Add %s', 'computer-repair-shop' ), esc_html( $device_label ) ); ?></button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * @param bool $require_manager True for edit/update operations (manager only);
     *                              false for read-only lookups and adding a customer.
     */
    private function verify_customer_request( $require_manager = false ) {
        if ( ! is_user_logged_in() || ! $this->user_is_staff() ) {
            wp_send_json_error( array( 'message' => __( 'You do not have permission to manage customers.', 'computer-repair-shop' ) ) );
        }
        if ( $require_manager && ! $this->user_is_manager() ) {
            wp_send_json_error( array( 'message' => __( 'You do not have permission to manage customers.', 'computer-repair-shop' ) ) );
        }
        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'wcrb_job_editor_customer_nonce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Security verification failed.', 'computer-repair-shop' ) ) );
        }
    }

    /**
     * Build the customer label used in the picker option text.
     */
    private function customer_option_label( $uid ) {
        $uid  = (int) $uid;
        $user = get_userdata( $uid );
        if ( ! $user ) {
            return (string) $uid;
        }
        $name = $this->get_customer_name_for_display( $uid );
        if ( '' === $name ) {
            $name = $user->display_name;
        }
        return $uid . ' | ' . $name;
    }

    public function ajax_add_job_customer() {
        // Adding a customer is allowed for any staff member, including technicians,
        // so a walk-in booking can be started without fetching a manager.
        $this->verify_customer_request( false );

        if ( ! class_exists( 'WCRB_CUSTOMER_CRM' ) ) {
            wp_send_json_error( array( 'message' => __( 'Customers are unavailable.', 'computer-repair-shop' ) ) );
        }

        $crm    = WCRB_CUSTOMER_CRM::getInstance();
        $result = $crm->create_customer_from_request( $_POST );

        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }

        $uid = (int) $result;

        wp_send_json_success( array(
            'message'       => __( 'Customer added.', 'computer-repair-shop' ),
            'customer_id'   => $uid,
            'label'         => $this->customer_option_label( $uid ),
            'info_html'     => $this->render_customer_info_block( $uid ),
            'jobs_html'     => $this->render_customer_jobs_html( $uid, $this->request_order_id() ),
            'insights_html' => $this->render_customer_insights_html( $uid ),
        ) );
    }

    public function ajax_customer_panel() {
        $this->verify_customer_request();
        $customer_id = isset( $_POST['customer_id'] ) ? intval( $_POST['customer_id'] ) : 0;

        wp_send_json_success( array(
            'info_html'     => $this->render_customer_info_block( $customer_id ),
            'jobs_html'     => $this->render_customer_jobs_html( $customer_id, $this->request_order_id() ),
            'insights_html' => $this->render_customer_insights_html( $customer_id ),
        ) );
    }

    public function ajax_customer_edit_fields() {
        $this->verify_customer_request( true );

        if ( ! class_exists( 'WCRB_CUSTOMER_CRM' ) ) {
            wp_send_json_error( array( 'message' => __( 'Customers are unavailable.', 'computer-repair-shop' ) ) );
        }

        $customer_id = isset( $_POST['customer_id'] ) ? intval( $_POST['customer_id'] ) : 0;
        if ( ! $customer_id ) {
            wp_send_json_error( array( 'message' => __( 'No customer selected.', 'computer-repair-shop' ) ) );
        }

        $crm = WCRB_CUSTOMER_CRM::getInstance();
        wp_send_json_success( array( 'fields_html' => $crm->render_edit_customer_fields( $customer_id ) ) );
    }

    public function ajax_save_job_customer() {
        $this->verify_customer_request( true );

        if ( ! class_exists( 'WCRB_CUSTOMER_CRM' ) ) {
            wp_send_json_error( array( 'message' => __( 'Customers are unavailable.', 'computer-repair-shop' ) ) );
        }

        $customer_id = isset( $_POST['customer_id'] ) ? intval( $_POST['customer_id'] ) : 0;
        $crm         = WCRB_CUSTOMER_CRM::getInstance();
        $result      = $crm->update_customer_from_request( $_POST, $customer_id );

        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }

        wp_send_json_success( array(
            'message'       => __( 'Customer updated.', 'computer-repair-shop' ),
            'label'         => $this->customer_option_label( $customer_id ),
            'info_html'     => $this->render_customer_info_block( $customer_id ),
            'jobs_html'     => $this->render_customer_jobs_html( $customer_id, $this->request_order_id() ),
            'insights_html' => $this->render_customer_insights_html( $customer_id ),
        ) );
    }

    /**
     * Payment modal. The markup/IDs match what wcrb_ajax.js expects
     * (#openTakePaymentModal + form[name="wcrb_jl_form_submit_payment"]).
     */
    private function render_payment_modal() {
        ?>
        <div class="modal fade" id="openTakePaymentModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><?php esc_html_e( 'Take Payment', 'computer-repair-shop' ); ?></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <form name="wcrb_jl_form_submit_payment" method="post">
                            <div id="replacementpart_joblist_formfields"></div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    // ---------------------------------------------------------------------
    // Attachments tab
    // ---------------------------------------------------------------------

    private function render_tab_attachments( $job_id ) {
        ?>
        <div class="row g-4">
            <div class="col-12">
                <?php $this->render_extra_items_card( $job_id ); ?>
            </div>
        </div>
        <?php
    }

    private function render_extra_items_card( $job_id, $context = 'tab' ) {
        $is_rail           = ( 'rail' === $context );
        $drop_placeholder  = $is_rail ? __( 'Label, then drop files…', 'computer-repair-shop' ) : __( 'Label for the files you are about to drop…', 'computer-repair-shop' );
        $drop_text         = $is_rail ? __( 'Drop files or click to browse', 'computer-repair-shop' ) : __( 'Drag & drop files here, or click to browse', 'computer-repair-shop' );
        ?>
        <div class="card job-widget mb-4 wcrb-extra-items-card wcrb-extra-items-card--<?php echo esc_attr( $context ); ?>">
            <div class="widget-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-paperclip me-2 text-primary"></i><?php esc_html_e( 'Attach Fields & Files', 'computer-repair-shop' ); ?></h5>
                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#wcrbExtraFieldModal">
                    <i class="bi bi-plus-circle me-1"></i><?php esc_html_e( 'Add Field', 'computer-repair-shop' ); ?>
                </button>
            </div>
            <div class="widget-body">
                <div class="wcrb-dropzone mb-3<?php echo $this->has_pro() ? '' : ' wcrb-dropzone--locked'; ?>" data-job-id="<?php echo esc_attr( $job_id ); ?>"<?php echo $this->has_pro() ? '' : ' aria-disabled="true"'; ?>>
                    <div class="wcrb-dropzone-toolbar">
                        <input type="text" class="form-control form-control-sm wcrb-dropzone-label"
                               placeholder="<?php echo esc_attr( $drop_placeholder ); ?>" <?php disabled( ! $this->has_pro() ); ?> />
                    </div>
                    <div class="wcrb-dropzone-area" role="button" tabindex="0" aria-label="<?php esc_attr_e( 'Drop files here or click to browse', 'computer-repair-shop' ); ?>">
                        <i class="bi bi-cloud-arrow-up"></i>
                        <span><?php echo esc_html( $drop_text ); ?></span>
                        <input type="file" class="d-none wcrb-dropzone-input" multiple <?php disabled( ! $this->has_pro() ); ?> />
                    </div>
                    <div class="wcrb-dropzone-msg small" aria-live="polite"></div>
                    <?php if ( ! $this->has_pro() ) : ?>
                    <?php echo $this->pro_notice_block( true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static, escaped markup from the helper. ?>
                    <?php endif; ?>
                </div>
                <div class="wcrb-extra-items-list">
                    <?php echo $this->render_extra_items_list( $job_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Render the list of extra fields / files for a job.
     *
     * @param int $job_id Job ID.
     * @return string
     */
    private function render_extra_items_list( $job_id ) {
        $items = $this->get_extra_items( $job_id );

        if ( empty( $items ) ) {
            return '<div class="text-muted text-center py-3"><i class="bi bi-inbox me-1"></i>' . esc_html__( 'No fields or files attached yet.', 'computer-repair-shop' ) . '</div>';
        }

        $html  = '<div class="table-responsive"><table class="table table-sm align-middle wcrb-items-table">';
        $html .= '<thead><tr>';
        $html .= '<th>' . esc_html__( 'Date Time', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Label', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Description', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Detail', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Visibility', 'computer-repair-shop' ) . '</th>';
        $html .= '<th style="width:50px;"></th>';
        $html .= '</tr></thead><tbody>';

        foreach ( $items as $index => $item ) {
            $date_time   = isset( $item['date'] ) ? $item['date'] : '';
            $label       = isset( $item['label'] ) ? $item['label'] : '';
            $description = isset( $item['description'] ) ? $item['description'] : '';
            $detail      = isset( $item['detail'] ) ? $item['detail'] : '';
            $type        = isset( $item['type'] ) ? $item['type'] : '';
            $visibility  = ( isset( $item['visibility'] ) && 'public' === $item['visibility'] ) ? __( 'Customer & Staff', 'computer-repair-shop' ) : __( 'Staff', 'computer-repair-shop' );

            $date_display = $date_time ? date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $date_time ) ) : '';

            $detail_html = esc_html( $detail );
            if ( 'file' === $type || 'signature' === $type ) {
                $detail_html = '<a href="' . esc_url( $detail ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $detail ) . '</a>';
            }

            $html .= '<tr>';
            $html .= '<td>' . esc_html( $date_display ) . '</td>';
            $html .= '<td>' . esc_html( $label ) . '</td>';
            $html .= '<td>' . esc_html( $description ) . '</td>';
            $html .= '<td>' . $detail_html . '</td>';
            $html .= '<td>' . esc_html( $visibility ) . '</td>';
            $html .= '<td class="text-end"><button type="button" class="btn btn-sm btn-outline-danger wcrb-delete-extra-field" data-index="' . esc_attr( $index ) . '"><i class="bi bi-trash"></i></button></td>';
            $html .= '</tr>';
        }

        $html .= '</tbody></table></div>';
        return $html;
    }

    private function get_extra_items( $job_id ) {
        $items = get_post_meta( $job_id, 'wc_job_extra_items', true );
        if ( is_string( $items ) && ! empty( $items ) ) {
            $items = wcrb_safe_unserialize( $items );
        }
        return is_array( $items ) ? array_values( $items ) : array();
    }

    private function render_extra_field_modal() {
        ?>
        <div class="modal fade" id="wcrbExtraFieldModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><?php esc_html_e( 'Add Extra Field / File', 'computer-repair-shop' ); ?></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-danger d-none" id="wcrbExtraFieldError"></div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold"><?php esc_html_e( 'Date Time', 'computer-repair-shop' ); ?></label>
                                <input type="datetime-local" class="form-control" id="wcrbExtraFieldDate" value="<?php echo esc_attr( current_time( 'Y-m-d\TH:i' ) ); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold"><?php esc_html_e( 'Field Label', 'computer-repair-shop' ); ?></label>
                                <input type="text" class="form-control" id="wcrbExtraFieldLabel">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold"><?php esc_html_e( 'Field Data', 'computer-repair-shop' ); ?></label>
                                <input type="text" class="form-control" id="wcrbExtraFieldData">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold"><?php esc_html_e( 'Field Description', 'computer-repair-shop' ); ?></label>
                                <input type="text" class="form-control" id="wcrbExtraFieldDescription">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold"><?php esc_html_e( 'Visibility', 'computer-repair-shop' ); ?></label>
                                <select class="form-select" id="wcrbExtraFieldVisibility">
                                    <option value="public"><?php esc_html_e( 'Customer & Staff', 'computer-repair-shop' ); ?></option>
                                    <option value="private"><?php esc_html_e( 'Staff', 'computer-repair-shop' ); ?></option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold"><?php esc_html_e( 'Attach File', 'computer-repair-shop' ); ?></label>
                                <div>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" id="wcrbExtraFieldAttach">
                                        <i class="bi bi-paperclip me-1"></i><?php esc_html_e( 'Choose File', 'computer-repair-shop' ); ?>
                                    </button>
                                    <?php
                                    /*
                                     * The real file field, driven by the button above. The WordPress
                                     * media library is used when the page has it; otherwise this input
                                     * provides the picker, so the button can never silently do nothing.
                                     */
                                    ?>
                                    <input type="file" id="wcrbExtraFieldFileInput" class="d-none" multiple />
                                </div>
                                <div id="wcrbExtraFieldFiles" class="mt-2 d-flex flex-column gap-1"></div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php esc_html_e( 'Cancel', 'computer-repair-shop' ); ?></button>
                        <button type="button" class="btn btn-primary" id="wcrbSaveExtraField"><?php esc_html_e( 'Add Field', 'computer-repair-shop' ); ?></button>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    private function verify_extra_request() {
        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => __( 'You are not logged in.', 'computer-repair-shop' ) ) );
        }

        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'wcrb_job_extra_nonce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Security verification failed.', 'computer-repair-shop' ) ) );
        }

        $job_id = isset( $_POST['job_id'] ) ? intval( $_POST['job_id'] ) : 0;

        if ( ! $this->user_can_edit_order( $job_id ) ) {
            wp_send_json_error( array( 'message' => __( 'You do not have permission to edit this job.', 'computer-repair-shop' ) ) );
        }

        // Approved / rejected estimates are locked for editing. Say that plainly instead of
        // reporting it as a permission problem — the role check above already passed.
        if ( $this->order_is_locked( $job_id ) ) {
            wp_send_json_error( array( 'message' => __( 'This estimate is approved, so editing is locked. Reopen the estimate first.', 'computer-repair-shop' ) ) );
        }

        return $job_id;
    }

    public function ajax_add_job_extra_field() {
        $job_id      = $this->verify_extra_request();
        $label       = isset( $_POST['label'] ) ? sanitize_text_field( wp_unslash( $_POST['label'] ) ) : '';
        $data        = isset( $_POST['data'] ) ? sanitize_text_field( wp_unslash( $_POST['data'] ) ) : '';
        $description = isset( $_POST['description'] ) ? sanitize_text_field( wp_unslash( $_POST['description'] ) ) : '';
        $visibility  = ( isset( $_POST['visibility'] ) && 'public' === $_POST['visibility'] ) ? 'public' : 'private';
        $files       = isset( $_POST['files'] ) ? (array) wp_unslash( $_POST['files'] ) : array();

        if ( '' === trim( $label ) ) {
            wp_send_json_error( array( 'message' => __( 'Label is required.', 'computer-repair-shop' ) ) );
        }

        if ( '' === trim( $data ) && empty( $files ) ) {
            wp_send_json_error( array( 'message' => __( 'Add some data or attach a file.', 'computer-repair-shop' ) ) );
        }

        if ( ! function_exists( 'wc_job_extra_items_add' ) ) {
            wp_send_json_error( array( 'message' => __( 'Attachments are unavailable.', 'computer-repair-shop' ) ) );
        }

        if ( ! empty( $files ) ) {
            foreach ( $files as $file_url ) {
                wc_job_extra_items_add( array(
                    'label'       => $label,
                    'details'     => esc_url_raw( $file_url ),
                    'visibility'  => $visibility,
                    'type'        => 'file',
                    'description' => $description,
                ), $job_id );
            }
        } else {
            wc_job_extra_items_add( array(
                'label'       => $label,
                'details'     => $data,
                'visibility'  => $visibility,
                'type'        => 'extra_field',
                'description' => $description,
            ), $job_id );
        }

        wp_send_json_success( array(
            'message' => __( 'Field added.', 'computer-repair-shop' ),
            'html'    => $this->render_extra_items_list( $job_id ),
        ) );
    }

    public function ajax_delete_job_extra_field() {
        $job_id = $this->verify_extra_request();
        $index  = isset( $_POST['index'] ) ? intval( $_POST['index'] ) : -1;

        $items = $this->get_extra_items( $job_id );
        if ( $index < 0 || ! isset( $items[ $index ] ) ) {
            wp_send_json_error( array( 'message' => __( 'Item not found.', 'computer-repair-shop' ) ) );
        }

        unset( $items[ $index ] );
        update_post_meta( $job_id, 'wc_job_extra_items', serialize( array_values( $items ) ) );

        wp_send_json_success( array(
            'message' => __( 'Item removed.', 'computer-repair-shop' ),
            'html'    => $this->render_extra_items_list( $job_id ),
        ) );
    }

    /**
     * Upload a file dropped on the attachments dropzone.
     *
     * Returns the stored URL so the client can attach it through
     * ajax_add_job_extra_field() (label + files[]).
     */
    public function ajax_upload_job_file() {
        $this->verify_extra_request();

        if ( empty( $_FILES['file'] ) || empty( $_FILES['file']['tmp_name'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
            wp_send_json_error( array( 'message' => __( 'No file was received.', 'computer-repair-shop' ) ) );
        }

        if ( ! function_exists( 'wp_handle_upload' ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }

        $upload = wp_handle_upload( $_FILES['file'], array( 'test_form' => false ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput

        if ( ! is_array( $upload ) || isset( $upload['error'] ) ) {
            $message = ( is_array( $upload ) && isset( $upload['error'] ) ) ? $upload['error'] : __( 'Upload failed.', 'computer-repair-shop' );
            wp_send_json_error( array( 'message' => $message ) );
        }

        wp_send_json_success( array(
            'url'  => esc_url_raw( $upload['url'] ),
            'name' => sanitize_file_name( basename( $upload['file'] ) ),
        ) );
    }

    // ---------------------------------------------------------------------
    // History tab
    // ---------------------------------------------------------------------

    private function render_tab_history( $job_id ) {
        ?>
        <div class="row g-4">
            <div class="col-xl-9">
                <div class="card job-widget mb-4">
                    <div class="widget-header">
                        <h5 class="mb-0"><i class="bi bi-clock-history me-2 text-primary"></i><?php esc_html_e( 'Job History', 'computer-repair-shop' ); ?></h5>
                    </div>
                    <div class="widget-body">
                        <div id="wcrbHistoryList" class="wcrb-history-list">
                            <?php echo $this->render_history_list( $job_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3">
                <div class="card job-widget mb-4">
                    <div class="widget-header">
                        <h5 class="mb-0"><i class="bi bi-journal-plus me-2 text-primary"></i><?php esc_html_e( 'Add Manual Log', 'computer-repair-shop' ); ?></h5>
                    </div>
                    <div class="widget-body">
                        <div class="mb-2">
                            <textarea id="wcrbHistoryNote" class="form-control" rows="4" placeholder="<?php esc_attr_e( 'Write a log entry…', 'computer-repair-shop' ); ?>"></textarea>
                        </div>
                        <div class="mb-2">
                            <select id="wcrbHistoryType" class="form-select">
                                <option value="private"><?php esc_html_e( 'Only staff can see', 'computer-repair-shop' ); ?></option>
                                <option value="public"><?php esc_html_e( 'Customer can see', 'computer-repair-shop' ); ?></option>
                            </select>
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="wcrbHistoryEmail" checked>
                            <label class="form-check-label" for="wcrbHistoryEmail"><?php esc_html_e( 'Email customer on public message', 'computer-repair-shop' ); ?></label>
                        </div>
                        <button type="button" class="btn btn-primary" id="wcrbAddHistoryBtn">
                            <i class="bi bi-plus-circle me-1"></i><?php esc_html_e( 'Add Log', 'computer-repair-shop' ); ?>
                        </button>
                        <div id="wcrbHistoryMsg" class="small mt-2"></div>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    private function render_history_list( $job_id ) {
        if ( ! class_exists( 'WCRB_JOB_HISTORY_LOGS' ) ) {
            return '';
        }
        $logger = WCRB_JOB_HISTORY_LOGS::getInstance();
        $items  = $logger->wc_list_job_history( $job_id, 'all' );
        return '<ul class="order_notes list-unstyled wcrb-history-items">' . $items . '</ul>';
    }

    public function ajax_add_job_history() {
        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => __( 'You are not logged in.', 'computer-repair-shop' ) ) );
        }

        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'wcrb_job_history_nonce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Security verification failed.', 'computer-repair-shop' ) ) );
        }

        $job_id = isset( $_POST['job_id'] ) ? intval( $_POST['job_id'] ) : 0;
        if ( ! $this->order_is_editable( $job_id ) ) {
            wp_send_json_error( array( 'message' => __( 'You do not have permission to edit this job.', 'computer-repair-shop' ) ) );
        }

        $note = isset( $_POST['note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['note'] ) ) : '';
        if ( '' === trim( $note ) ) {
            wp_send_json_error( array( 'message' => __( 'Please enter a log entry.', 'computer-repair-shop' ) ) );
        }

        $type  = ( isset( $_POST['type'] ) && 'public' === $_POST['type'] ) ? 'public' : 'private';
        $email = ( isset( $_POST['email'] ) && 'YES' === wp_unslash( $_POST['email'] ) ) ? 'YES' : 'NO';

        $logger = WCRB_JOB_HISTORY_LOGS::getInstance();
        $logger->wc_record_job_history( array(
            'job_id'        => $job_id,
            'name'          => $note,
            'type'          => $type,
            'emailCustomer' => $email,
            'field'         => '',
            'change_detail' => '',
        ) );

        wp_send_json_success( array(
            'message' => __( 'Log added.', 'computer-repair-shop' ),
            'html'    => $this->render_history_list( $job_id ),
        ) );
    }

    // ---------------------------------------------------------------------
    // Feedback tab
    // ---------------------------------------------------------------------

    private function render_tab_feedback( $job_id ) {
        ?>
        <div class="row g-4">
            <div class="col-12">
                <div class="card job-widget mb-4">
                    <div class="widget-header">
                        <h5 class="mb-0"><i class="bi bi-star me-2 text-primary"></i><?php esc_html_e( 'Job Feedback', 'computer-repair-shop' ); ?></h5>
                    </div>
                    <div class="widget-body">
                        <div id="wcrbFeedbackContent">
                            <?php echo $this->render_feedback_content( $job_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    private function render_feedback_content( $job_id ) {
        $review_id = get_post_meta( $job_id, '_review_id', true );

        $html = '';

        if ( ! empty( $review_id ) ) {
            $rating     = get_post_meta( $review_id, '_review_rating', true );
            $date       = get_the_date( get_option( 'date_format' ), $review_id );
            $feedback   = get_post_meta( $review_id, '_review_feedback', true );
            $visibility = get_post_meta( $review_id, '_visibility', true );

            $rating_val = is_numeric( $rating ) ? (float) $rating : 0;
            $stars      = '';
            for ( $i = 1; $i <= 5; $i++ ) {
                $stars .= '<i class="bi ' . ( $i <= round( $rating_val ) ? 'bi-star-fill text-warning' : 'bi-star text-muted' ) . '"></i>';
            }

            $html .= '<div class="wcrb-review-wrapper mb-3">';
            $html .= '<div class="d-flex justify-content-between align-items-center"><div class="fs-5">' . $stars . '</div><small class="text-muted">' . esc_html( $date ) . '</small></div>';
            $html .= '<div class="mt-2">' . esc_html( $feedback ) . '</div>';
            $html .= '<div class="mt-1"><small class="text-muted">' . esc_html__( 'Visibility', 'computer-repair-shop' ) . ' - ' . esc_html( ucfirst( $visibility ) ) . '</small></div>';
            $html .= '</div>';
        }

        if ( empty( $review_id ) ) {
            $html .= '<button type="button" class="btn btn-sm btn-primary mb-3" id="wcrbRequestFeedback" recordid="' . esc_attr( $job_id ) . '">';
            $html .= '<i class="bi bi-send me-1"></i>' . esc_html__( 'Request Feedback', 'computer-repair-shop' ) . '</button>';
            $html .= '<div id="wcrbFeedbackMsg" class="small mb-3"></div>';
        }

        $html .= '<h6 class="mt-2">' . esc_html__( 'Request History', 'computer-repair-shop' ) . '</h6>';

        $history = '';
        if ( class_exists( 'WCRB_REVIEWS' ) ) {
            $reviews_obj = WCRB_REVIEWS::getInstance();
            if ( method_exists( $reviews_obj, 'return_requests_logs_history' ) ) {
                $history = $reviews_obj->return_requests_logs_history( $job_id );
            }
        }

        $html .= '<div class="table-responsive"><table class="table table-sm align-middle wcrb-items-table"><thead><tr>';
        $html .= '<th>' . esc_html__( 'ID', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Date Time', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Type', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Mail To', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'SMS To', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Link Clicked', 'computer-repair-shop' ) . '</th>';
        $html .= '</tr></thead><tbody>' . $history . '</tbody></table></div>';

        return $html;
    }

    public function ajax_get_job_feedback() {
        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => __( 'You are not logged in.', 'computer-repair-shop' ) ) );
        }

        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'wcrb_job_editor_feedback_nonce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Security verification failed.', 'computer-repair-shop' ) ) );
        }

        $job_id = isset( $_POST['job_id'] ) ? intval( $_POST['job_id'] ) : 0;
        if ( ! $this->order_is_editable( $job_id ) ) {
            wp_send_json_error( array( 'message' => __( 'You do not have permission to edit this job.', 'computer-repair-shop' ) ) );
        }

        wp_send_json_success( array( 'html' => $this->render_feedback_content( $job_id ) ) );
    }

    // ---------------------------------------------------------------------
    // Expenses tab
    // ---------------------------------------------------------------------

    private function render_tab_expenses( $job_id ) {
        if ( ! array_intersect( (array) wp_get_current_user()->roles, array( 'administrator', 'store_manager' ) ) ) {
            $this->render_tab_placeholder( __( 'Expenses', 'computer-repair-shop' ) );
            return;
        }
        ?>
        <div class="row g-4">
            <div class="col-12">
                <div class="card job-widget mb-4">
                    <div class="widget-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-calculator me-2 text-primary"></i><?php esc_html_e( 'Job Expenses', 'computer-repair-shop' ); ?></h5>
                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#wcrbExpenseModal">
                            <i class="bi bi-plus-circle me-1"></i><?php esc_html_e( 'Add Expense', 'computer-repair-shop' ); ?>
                        </button>
                    </div>
                    <div class="widget-body">
                        <div id="wcrbExpensesList">
                            <?php echo $this->render_expenses_list( $job_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    private function render_expenses_list( $job_id ) {
        if ( ! function_exists( 'WC_CR_EXPENSE_MANAGEMENT' ) ) {
            return '';
        }

        $manager = WC_CR_EXPENSE_MANAGEMENT();
        $data    = $manager->get_expenses( array( 'limit' => -1, 'job_id' => $job_id ) );
        $expenses = isset( $data['expenses'] ) ? $data['expenses'] : array();

        if ( empty( $expenses ) ) {
            return '<div class="text-muted text-center py-3"><i class="bi bi-receipt me-1"></i>' . esc_html__( 'No expenses found.', 'computer-repair-shop' ) . '</div>';
        }

        $statuses     = $manager->get_payment_statuses();
        $status_class = array(
            'paid'    => 'success',
            'pending' => 'warning',
            'partial' => 'info',
            'overdue' => 'danger',
        );

        $html  = '<div class="table-responsive"><table class="table table-sm align-middle wcrb-items-table">';
        $html .= '<thead><tr>';
        $html .= '<th>#</th><th>' . esc_html__( 'Date', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Category', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Description', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Amount', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Tax', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Total', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Payment', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Method', 'computer-repair-shop' ) . '</th>';
        $html .= '</tr></thead><tbody>';

        foreach ( $expenses as $expense ) {
            $status_label = isset( $statuses[ $expense->payment_status ] ) ? $statuses[ $expense->payment_status ] : $expense->payment_status;
            $status_css   = isset( $status_class[ $expense->payment_status ] ) ? $status_class[ $expense->payment_status ] : 'secondary';

            $html .= '<tr>';
            $html .= '<td><strong>#' . esc_html( $expense->expense_number ) . '</strong></td>';
            $html .= '<td>' . esc_html( date_i18n( get_option( 'date_format' ), strtotime( $expense->expense_date ) ) ) . '</td>';
            $html .= '<td><span class="badge" style="background-color:' . esc_attr( $expense->color_code ) . '">' . esc_html( $expense->category_name ) . '</span></td>';
            $html .= '<td>' . esc_html( wp_trim_words( $expense->description, 30 ) );
            if ( ! empty( $expense->receipt_number ) ) {
                $html .= '<br><small class="text-muted">' . sprintf( /* translators: %s: receipt number */ esc_html__( 'Receipt: %s', 'computer-repair-shop' ), esc_html( $expense->receipt_number ) ) . '</small>';
            }
            $html .= '</td>';
            $html .= '<td>' . esc_html( wc_cr_currency_format( $expense->amount ) ) . '</td>';
            $html .= '<td>' . esc_html( wc_cr_currency_format( $expense->tax_amount ) ) . '</td>';
            $html .= '<td><strong class="text-primary">' . esc_html( wc_cr_currency_format( $expense->total_amount ) ) . '</strong></td>';
            $html .= '<td><span class="badge bg-' . esc_attr( $status_css ) . '">' . esc_html( $status_label ) . '</span></td>';
            $html .= '<td>' . esc_html( $expense->payment_method ) . '</td>';
            $html .= '</tr>';
        }

        $html .= '</tbody></table></div>';
        return $html;
    }

    private function render_expense_modal( $job_id ) {
        if ( ! array_intersect( (array) wp_get_current_user()->roles, array( 'administrator', 'store_manager' ) ) ) {
            return;
        }
        if ( ! function_exists( 'WC_CR_EXPENSE_MANAGEMENT' ) ) {
            return;
        }

        $manager   = WC_CR_EXPENSE_MANAGEMENT();
        $categories = $manager->get_categories();
        $methods    = $manager->get_payment_methods();
        $statuses   = $manager->get_payment_statuses();
        $types      = $manager->get_expense_types();
        ?>
        <div class="modal fade" id="wcrbExpenseModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><?php esc_html_e( 'Add Expense', 'computer-repair-shop' ); ?></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-danger d-none" id="wcrbExpenseError"></div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold"><?php esc_html_e( 'Date', 'computer-repair-shop' ); ?></label>
                                <input type="date" class="form-control" id="wcrbExpenseDate" value="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold"><?php esc_html_e( 'Category', 'computer-repair-shop' ); ?></label>
                                <select class="form-select" id="wcrbExpenseCategory">
                                    <option value=""><?php esc_html_e( 'Select Category', 'computer-repair-shop' ); ?></option>
                                    <?php foreach ( $categories as $category ) : ?>
                                        <option value="<?php echo esc_attr( $category->category_id ); ?>"><?php echo esc_html( $category->category_name ); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold"><?php esc_html_e( 'Description', 'computer-repair-shop' ); ?></label>
                                <textarea class="form-control" id="wcrbExpenseDescription" rows="2"></textarea>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold"><?php esc_html_e( 'Amount', 'computer-repair-shop' ); ?></label>
                                <div class="input-group">
                                    <span class="input-group-text"><?php echo esc_html( function_exists( 'return_wc_rb_currency_symbol' ) ? return_wc_rb_currency_symbol() : '' ); ?></span>
                                    <input type="number" class="form-control" id="wcrbExpenseAmount" step="0.01" min="0">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold"><?php esc_html_e( 'Payment Method', 'computer-repair-shop' ); ?></label>
                                <select class="form-select" id="wcrbExpenseMethod">
                                    <option value=""><?php esc_html_e( 'Select Method', 'computer-repair-shop' ); ?></option>
                                    <?php foreach ( $methods as $key => $label ) : ?>
                                        <option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold"><?php esc_html_e( 'Payment Status', 'computer-repair-shop' ); ?></label>
                                <select class="form-select" id="wcrbExpenseStatus">
                                    <?php foreach ( $statuses as $key => $label ) : ?>
                                        <option value="<?php echo esc_attr( $key ); ?>" <?php selected( $key, 'paid' ); ?>><?php echo esc_html( $label ); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold"><?php esc_html_e( 'Receipt Number', 'computer-repair-shop' ); ?></label>
                                <input type="text" class="form-control" id="wcrbExpenseReceipt">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold"><?php esc_html_e( 'Expense Type', 'computer-repair-shop' ); ?></label>
                                <select class="form-select" id="wcrbExpenseType">
                                    <?php foreach ( $types as $key => $label ) : ?>
                                        <option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php esc_html_e( 'Cancel', 'computer-repair-shop' ); ?></button>
                        <button type="button" class="btn btn-primary" id="wcrbSaveExpense"><?php esc_html_e( 'Add Expense', 'computer-repair-shop' ); ?></button>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    public function ajax_get_job_expenses() {
        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => __( 'You are not logged in.', 'computer-repair-shop' ) ) );
        }

        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'wcrb_job_editor_expense_nonce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Security verification failed.', 'computer-repair-shop' ) ) );
        }

        $job_id = isset( $_POST['job_id'] ) ? intval( $_POST['job_id'] ) : 0;
        if ( ! $this->order_is_editable( $job_id ) ) {
            wp_send_json_error( array( 'message' => __( 'You do not have permission to edit this job.', 'computer-repair-shop' ) ) );
        }

        wp_send_json_success( array( 'html' => $this->render_expenses_list( $job_id ) ) );
    }

    // ---------------------------------------------------------------------
    // Payments tab
    // ---------------------------------------------------------------------

    private function render_tab_payments( $job_id ) {
        $woo_link_ok = ( class_exists( 'WooCommerce' ) && function_exists( 'wcrb_is_method_woocommerce' ) && wcrb_is_method_woocommerce() );
        ?>
        <div class="row g-4">
            <div class="col-12">
                <div class="card job-widget mb-4">
                    <div class="widget-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <h5 class="mb-0"><i class="bi bi-credit-card me-2 text-primary"></i><?php esc_html_e( 'Payments', 'computer-repair-shop' ); ?></h5>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#openTakePaymentModal" recordid="<?php echo esc_attr( $job_id ); ?>">
                                <i class="bi bi-credit-card me-1"></i><?php esc_html_e( 'Take Payment', 'computer-repair-shop' ); ?>
                            </button>
                            <?php if ( $woo_link_ok ) : ?>
                                <button type="button" class="btn btn-sm btn-outline-primary wcrb-generate-payment-link"
                                        recordid="<?php echo esc_attr( $job_id ); ?>"
                                        data-security="<?php echo esc_attr( wp_create_nonce( 'wcrb_nonce_adrepairbuddy' ) ); ?>">
                                    <i class="bi bi-link-45deg me-1"></i><?php esc_html_e( 'Generate Online Payment Link', 'computer-repair-shop' ); ?>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="widget-body">
                        <div class="wcrb-payment-messages"></div>
                        <div class="job_id_<?php echo esc_attr( $job_id ); ?> wcrb-payments-list">
                            <?php echo $this->render_payments_list( $job_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Payments table (front-end, Bootstrap styled) with a working validity
     * toggle and front-end receipt links.
     */
    private function render_payments_list( $job_id ) {
        global $wpdb, $PAYMENT_STATUS_OBJ;

        $table = $wpdb->prefix . 'wc_cr_payments';
        $rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE order_id = %d ORDER BY payment_id DESC", $job_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

        if ( empty( $rows ) ) {
            return '<div class="text-muted text-center py-3"><i class="bi bi-cash-stack me-1"></i>' . esc_html__( 'No payments recorded yet.', 'computer-repair-shop' ) . '</div>';
        }

        $print_base = $this->get_print_screen_url( $job_id );
        $nonce      = wp_create_nonce( 'request_statusupdates_security' );

        $html  = '<div class="table-responsive"><table class="table table-sm align-middle wcrb-items-table wcrb-payments-table">';
        $html .= '<thead><tr>';
        $html .= '<th>' . esc_html__( 'ID', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Date', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Receiver', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Method', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Transaction ID', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Status', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Note', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Validity', 'computer-repair-shop' ) . '</th>';
        $html .= '<th class="text-end">' . esc_html__( 'Amount', 'computer-repair-shop' ) . '</th>';
        $html .= '<th class="text-end">' . esc_html__( 'Actions', 'computer-repair-shop' ) . '</th>';
        $html .= '</tr></thead><tbody>';

        foreach ( $rows as $row ) {
            if ( isset( $row->note ) && 'Automatic balance reconciliation' === $row->note ) {
                continue;
            }

            $payment_id = (int) $row->payment_id;
            $date       = ! empty( $row->date ) ? date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $row->date ) ) : '';

            $receiver      = get_userdata( $row->receiver_id );
            $receiver_name = '';
            if ( $receiver ) {
                $receiver_name = trim( $receiver->first_name . ' ' . $receiver->last_name );
                if ( '' === $receiver_name ) {
                    $receiver_name = $receiver->user_login;
                }
            }

            $method = ( $PAYMENT_STATUS_OBJ && method_exists( $PAYMENT_STATUS_OBJ, 'wc_payment_method_label' ) )
                ? $PAYMENT_STATUS_OBJ->wc_payment_method_label( $row->method )
                : $row->method;
            $status_label = ( 'pending' === $row->payment_status )
                ? esc_html__( 'Pending', 'computer-repair-shop' )
                : ( function_exists( 'wc_return_payment_status' ) ? wc_return_payment_status( $row->payment_status ) : $row->payment_status );

            $is_active    = ( 'active' === $row->status );
            $validity     = $is_active ? esc_html__( 'Active', 'computer-repair-shop' ) : esc_html__( 'Inactive', 'computer-repair-shop' );
            $validity_cls = $is_active
                ? 'text-success-emphasis bg-success-subtle border border-success-subtle'
                : 'text-secondary-emphasis bg-secondary-subtle border border-secondary-subtle';

            $receipt_print = add_query_arg( array( 'rbtemplate' => 'payment_receipt', 'payment_id' => $payment_id, 'receipt' => 'print' ), $print_base );
            $receipt_email = add_query_arg( array( 'rbtemplate' => 'payment_receipt', 'payment_id' => $payment_id, 'receipt' => 'email' ), $print_base );

            $html .= '<tr>';
            $html .= '<td>' . esc_html( $payment_id ) . '</td>';
            $html .= '<td class="text-nowrap">' . esc_html( $date ) . '</td>';
            $html .= '<td>' . esc_html( $receiver_name ) . '</td>';
            $html .= '<td>' . esc_html( $method ) . '</td>';
            $html .= '<td>' . esc_html( $row->transaction_id ) . '</td>';
            $html .= '<td>' . esc_html( $status_label ) . '</td>';
            $html .= '<td class="small">' . wp_kses_post( $row->note ) . '</td>';
            $html .= '<td><a href="#" class="wcrb-payment-validity badge rounded-pill ' . esc_attr( $validity_cls ) . '" data-payment-id="' . esc_attr( $payment_id ) . '" data-status="' . esc_attr( $row->status ) . '" data-security="' . esc_attr( $nonce ) . '">' . esc_html( $validity ) . '</a></td>';
            $html .= '<td class="text-end text-nowrap">' . esc_html( wc_cr_currency_format( $row->amount, true, true ) ) . '</td>';
            $html .= '<td class="text-end text-nowrap">';
            $html .= '<a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" title="' . esc_attr__( 'Print Receipt', 'computer-repair-shop' ) . '" href="' . esc_url( $receipt_print ) . '"><i class="bi bi-printer"></i></a> ';
            $html .= '<a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" title="' . esc_attr__( 'View Receipt', 'computer-repair-shop' ) . '" href="' . esc_url( $receipt_print ) . '"><i class="bi bi-eye"></i></a> ';
            $html .= '<a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" title="' . esc_attr__( 'Email to customer', 'computer-repair-shop' ) . '" href="' . esc_url( $receipt_email ) . '"><i class="bi bi-envelope"></i></a>';
            $html .= '</td>';
            $html .= '</tr>';
        }

        $html .= '</tbody></table></div>';
        return $html;
    }

    /**
     * AJAX: return the freshly rendered payments list for a job.
     */
    public function ajax_get_payments() {
        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => __( 'You are not logged in.', 'computer-repair-shop' ) ) );
        }

        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'wcrb_job_editor_payments_nonce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Security verification failed.', 'computer-repair-shop' ) ) );
        }

        $job_id = isset( $_POST['job_id'] ) ? intval( $_POST['job_id'] ) : 0;
        if ( ! $this->order_is_editable( $job_id ) ) {
            wp_send_json_error( array( 'message' => __( 'You do not have permission to edit this job.', 'computer-repair-shop' ) ) );
        }

        wp_send_json_success( array( 'html' => $this->render_payments_list( $job_id ) ) );
    }

    /**
     * AJAX: save the job discount and return the refreshed totals.
     *
     * The discount is job-level data (not a payment row): it changes the price,
     * so it belongs with the line items, not with money received.
     */
    public function ajax_save_discount() {
        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => __( 'You are not logged in.', 'computer-repair-shop' ) ) );
        }

        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'wcrb_job_editor_totals_nonce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Security verification failed.', 'computer-repair-shop' ) ) );
        }

        $job_id = isset( $_POST['job_id'] ) ? intval( $_POST['job_id'] ) : 0;
        if ( ! $this->order_is_editable( $job_id ) ) {
            wp_send_json_error( array( 'message' => __( 'You do not have permission to edit this job.', 'computer-repair-shop' ) ) );
        }

        // Discounts are a Pro feature, same gate as the rest of the editor.
        if ( ! $this->has_pro() ) {
            wp_send_json_error( array( 'message' => __( 'Pro feature! Plugin activation required.', 'computer-repair-shop' ) ) );
        }

        $discount_value = isset( $_POST['discount'] ) ? round( (float) wp_unslash( $_POST['discount'] ), 3 ) : 0;
        $discount_type  = isset( $_POST['discount_type'] ) ? sanitize_text_field( wp_unslash( $_POST['discount_type'] ) ) : 'fixed';
        $discount_type  = ( 'percent' === $discount_type ) ? 'percent' : 'fixed';

        // Only meaningful with tax enabled; otherwise the two modes are identical.
        $discount_tax_mode = isset( $_POST['discount_tax_mode'] ) ? sanitize_text_field( wp_unslash( $_POST['discount_tax_mode'] ) ) : 'before_tax';
        $discount_tax_mode = ( 'after_tax' === $discount_tax_mode ) ? 'after_tax' : 'before_tax';
        if ( 'on' !== get_option( 'wc_use_taxes' ) ) {
            $discount_tax_mode = 'before_tax';
        }

        // Clamp: never negative, never over 100%, never more than the goods value.
        $discount_value = max( $discount_value, 0 );

        // The clamp reads totals; make sure it does not read this request's stale copy.
        if ( function_exists( 'wcrb_flush_order_totals_cache' ) ) {
            wcrb_flush_order_totals_cache( $job_id );
        }

        if ( 'percent' === $discount_type ) {
            $discount_value = min( $discount_value, 100 );
        } else {
            $stored = get_post_meta( $job_id, '_wc_job_discount', true );
            update_post_meta( $job_id, '_wc_job_discount', 0 );
            $breakdown = function_exists( 'wcrb_calculate_order_totals' ) ? wcrb_calculate_order_totals( $job_id ) : array();
            update_post_meta( $job_id, '_wc_job_discount', $stored );

            $subtotal = (float) ( isset( $breakdown['products_total'] ) ? $breakdown['products_total'] : 0 )
                      + (float) ( isset( $breakdown['parts_total'] ) ? $breakdown['parts_total'] : 0 )
                      + (float) ( isset( $breakdown['services_total'] ) ? $breakdown['services_total'] : 0 )
                      + (float) ( isset( $breakdown['extras_total'] ) ? $breakdown['extras_total'] : 0 );

            $discount_value = $subtotal > 0 ? min( $discount_value, $subtotal ) : 0;
        }

        /*
         * A fixed discount can never exceed the bill. In after-tax mode that means the
         * full grand total (goods + tax); in before-tax mode the goods alone already
         * cover it, since tax is recalculated on what is left.
         */
        if ( 'fixed' === $discount_type ) {
            $stored = get_post_meta( $job_id, '_wc_job_discount', true );
            $old_mode = get_post_meta( $job_id, '_wc_job_discount_tax_mode', true );

            update_post_meta( $job_id, '_wc_job_discount', 0 );
            update_post_meta( $job_id, '_wc_job_discount_tax_mode', 'before_tax' );
            $undiscounted_grand = (float) wc_order_grand_total( $job_id, 'grand_total' );
            update_post_meta( $job_id, '_wc_job_discount', $stored );
            update_post_meta( $job_id, '_wc_job_discount_tax_mode', $old_mode );

            $discount_value = min( $discount_value, $undiscounted_grand );
        }

        $old_value = (float) get_post_meta( $job_id, '_wc_job_discount', true );
        $old_type  = get_post_meta( $job_id, '_wc_job_discount_type', true );
        $old_mode  = get_post_meta( $job_id, '_wc_job_discount_tax_mode', true );

        update_post_meta( $job_id, '_wc_job_discount', $discount_value );
        update_post_meta( $job_id, '_wc_job_discount_type', $discount_type );
        update_post_meta( $job_id, '_wc_job_discount_tax_mode', $discount_tax_mode );

        // The discount changes the bill: every later read must recompute.
        if ( function_exists( 'wcrb_flush_order_totals_cache' ) ) {
            wcrb_flush_order_totals_cache( $job_id );
        }

        if ( (float) $old_value !== (float) $discount_value || $old_type !== $discount_type || $old_mode !== $discount_tax_mode ) {
            $WCRB_JOB_HISTORY_LOGS = WCRB_JOB_HISTORY_LOGS::getInstance();
            $discount_label = ( 'percent' === $discount_type )
                ? $discount_value . '%'
                : ( function_exists( 'wc_cr_currency_format' ) ? wc_cr_currency_format( $discount_value ) : $discount_value );

            if ( 'on' === get_option( 'wc_use_taxes' ) && $discount_value > 0 ) {
                $discount_label .= ' (' . ( 'after_tax' === $discount_tax_mode
                    ? esc_html__( 'credit after tax', 'computer-repair-shop' )
                    : esc_html__( 'before tax', 'computer-repair-shop' ) ) . ')';
            }

            $WCRB_JOB_HISTORY_LOGS->wc_record_job_history( array(
                'job_id'        => $job_id,
                'name'          => esc_html__( 'Discount updated', 'computer-repair-shop' ),
                'type'          => 'public',
                'field'         => '_wc_job_discount',
                'change_detail' => ( $discount_value > 0 ? $discount_label : esc_html__( 'No discount', 'computer-repair-shop' ) ),
                'user_id'       => get_current_user_id(),
            ) );
        }

        wp_send_json_success( array(
            'discount'     => (float) wc_order_grand_total( $job_id, 'discount_total' ),
            'discount_raw' => (float) $discount_value,
            'discount_type'=> $discount_type,
            'discount_tax_mode' => $discount_tax_mode,
            'grand'        => (float) wc_order_grand_total( $job_id, 'grand_total' ),
            'balance'      => (float) wc_order_grand_total( $job_id, 'balance' ),
            'formatted'    => array(
                'discount' => function_exists( 'wc_cr_currency_format' ) ? wc_cr_currency_format( wc_order_grand_total( $job_id, 'discount_total' ) ) : '',
                'grand'    => function_exists( 'wc_cr_currency_format' ) ? wc_cr_currency_format( wc_order_grand_total( $job_id, 'grand_total' ) ) : '',
                'balance'  => function_exists( 'wc_cr_currency_format' ) ? wc_cr_currency_format( wc_order_grand_total( $job_id, 'balance' ) ) : '',
                // Tax rows after the discount, so the browser never has to recompute them.
                'taxes'    => array(
                    'products_tax' => function_exists( 'wc_cr_currency_format' ) ? wc_cr_currency_format( wc_order_grand_total( $job_id, 'products_tax' ) ) : '',
                    'parts_tax'    => function_exists( 'wc_cr_currency_format' ) ? wc_cr_currency_format( wc_order_grand_total( $job_id, 'parts_tax' ) ) : '',
                    'services_tax' => function_exists( 'wc_cr_currency_format' ) ? wc_cr_currency_format( wc_order_grand_total( $job_id, 'services_tax' ) ) : '',
                    'extras_tax'   => function_exists( 'wc_cr_currency_format' ) ? wc_cr_currency_format( wc_order_grand_total( $job_id, 'extras_tax' ) ) : '',
                ),
            ),
        ) );
    }

    /**
     * AJAX: return the fresh grand total / balance for the footer + items totals.
     */
    public function ajax_get_totals() {
        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => __( 'You are not logged in.', 'computer-repair-shop' ) ) );
        }

        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'wcrb_job_editor_totals_nonce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Security verification failed.', 'computer-repair-shop' ) ) );
        }

        $job_id = isset( $_POST['job_id'] ) ? intval( $_POST['job_id'] ) : 0;
        if ( ! $this->order_is_editable( $job_id ) ) {
            wp_send_json_error( array( 'message' => __( 'You do not have permission to edit this job.', 'computer-repair-shop' ) ) );
        }

        wp_send_json_success( array(
            'grand'   => function_exists( 'wc_order_grand_total' ) ? (float) wc_order_grand_total( $job_id, 'grand_total' ) : 0,
            'balance' => function_exists( 'wc_order_grand_total' ) ? (float) wc_order_grand_total( $job_id, 'balance' ) : 0,
            'discount' => function_exists( 'wc_order_grand_total' ) ? (float) wc_order_grand_total( $job_id, 'discount_total' ) : 0,
        ) );
    }

    /**
     * AJAX: return the freshly rendered Job History list.
     */
    public function ajax_get_history() {
        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => __( 'You are not logged in.', 'computer-repair-shop' ) ) );
        }

        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'wcrb_job_editor_history_nonce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Security verification failed.', 'computer-repair-shop' ) ) );
        }

        $job_id = isset( $_POST['job_id'] ) ? intval( $_POST['job_id'] ) : 0;
        if ( ! $this->order_is_editable( $job_id ) ) {
            wp_send_json_error( array( 'message' => __( 'You do not have permission to edit this job.', 'computer-repair-shop' ) ) );
        }

        wp_send_json_success( array( 'html' => $this->render_history_list( $job_id ) ) );
    }

    /**
     * AJAX: re-render the technician select (after adding a technician).
     */
    public function ajax_get_technician_select() {
        if ( ! is_user_logged_in() || ! $this->user_is_manager() ) {
            wp_send_json_error( array( 'message' => __( 'You do not have permission to manage technicians.', 'computer-repair-shop' ) ) );
        }

        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'wcrb_job_editor_technician_nonce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Security verification failed.', 'computer-repair-shop' ) ) );
        }

        $job_id = isset( $_POST['job_id'] ) ? intval( $_POST['job_id'] ) : 0;
        if ( ! $this->order_is_editable( $job_id ) ) {
            wp_send_json_error( array( 'message' => __( 'You do not have permission to edit this job.', 'computer-repair-shop' ) ) );
        }

        ob_start();
        $this->render_technician_select( $job_id );
        wp_send_json_success( array( 'html' => ob_get_clean() ) );
    }

    // ---------------------------------------------------------------------
    // Appointments tab
    // ---------------------------------------------------------------------

    private function render_tab_appointments( $job_id ) {
        ?>
        <div class="row g-4">
            <div class="col-12">
                <div class="card job-widget mb-4">
                    <div class="widget-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-calendar-check me-2 text-primary"></i><?php esc_html_e( 'Appointments', 'computer-repair-shop' ); ?></h5>
                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#wcrbAppointmentModal">
                            <i class="bi bi-plus-circle me-1"></i><?php esc_html_e( 'Add Appointment', 'computer-repair-shop' ); ?>
                        </button>
                    </div>
                    <div class="widget-body">
                        <div id="wcrbAppointmentsList">
                            <?php echo $this->render_appointments_list( $job_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    private function render_appointments_list( $job_id ) {
        if ( ! function_exists( 'WC_CR_APPOINTMENTS_MANAGEMENT' ) ) {
            return '';
        }

        $manager      = WC_CR_APPOINTMENTS_MANAGEMENT();
        $data         = $manager->get_appointments( array(
            'job_id'  => $job_id,
            'limit'   => -1,
            'orderby' => 'appointment_datetime',
            'order'   => 'DESC',
        ) );
        $appointments = isset( $data['appointments'] ) ? $data['appointments'] : array();

        if ( empty( $appointments ) ) {
            return '<div class="text-muted text-center py-3"><i class="bi bi-calendar-x me-1"></i>' . esc_html__( 'No appointments found.', 'computer-repair-shop' ) . '</div>';
        }

        $types    = $manager->get_appointment_types();
        $statuses = $manager->get_appointment_statuses();
        $colors   = $manager->get_appointment_type_colors();

        $status_class = array(
            'scheduled'   => 'secondary',
            'confirmed'   => 'primary',
            'in_progress' => 'info',
            'completed'   => 'success',
            'cancelled'   => 'danger',
            'no_show'     => 'warning',
            'rescheduled' => 'warning',
        );

        // No .table-responsive wrapper here on purpose: it sets overflow-x:auto,
        // which clips the Actions dropdown at the table edge. The table is narrow
        // enough to fit, and .wcrb-appt-table-wrap keeps the menu on top.
        $html  = '<div class="wcrb-appt-table-wrap"><table class="table table-sm align-middle wcrb-items-table wcrb-appt-table">';
        $html .= '<thead><tr>';
        $html .= '<th>#</th><th>' . esc_html__( 'Date & Time', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Type', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Technician', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Duration', 'computer-repair-shop' ) . '</th>';
        $html .= '<th>' . esc_html__( 'Status', 'computer-repair-shop' ) . '</th>';
        $html .= '<th class="text-end">' . esc_html__( 'Actions', 'computer-repair-shop' ) . '</th>';
        $html .= '</tr></thead><tbody>';

        foreach ( $appointments as $appointment ) {
            $type_label   = isset( $types[ $appointment->appointment_type ] ) ? $types[ $appointment->appointment_type ] : $appointment->appointment_type;
            $type_color   = isset( $colors[ $appointment->appointment_type ] ) ? $colors[ $appointment->appointment_type ] : '#6c757d';
            $status_label = isset( $statuses[ $appointment->status ] ) ? $statuses[ $appointment->status ] : $appointment->status;
            $status_css   = isset( $status_class[ $appointment->status ] ) ? $status_class[ $appointment->status ] : 'secondary';
            $tech_name    = ! empty( $appointment->technician_name ) ? $appointment->technician_name : __( 'Unassigned', 'computer-repair-shop' );

            $html .= '<tr>';
            $html .= '<td><strong>#' . esc_html( $appointment->appointment_number ) . '</strong></td>';
            $html .= '<td><div class="fw-bold">' . esc_html( date_i18n( get_option( 'date_format' ), strtotime( $appointment->appointment_date ) ) ) . '</div><div class="text-muted small">' . esc_html( $appointment->appointment_time ) . '</div></td>';
            $html .= '<td class="wcrb-appt-type-cell"><span class="badge" style="background-color:' . esc_attr( $type_color ) . '">' . esc_html( $type_label ) . '</span></td>';
            $html .= '<td>' . esc_html( $tech_name ) . '</td>';
            $html .= '<td>' . esc_html( $appointment->duration_minutes ) . ' ' . esc_html__( 'min', 'computer-repair-shop' ) . '</td>';
            $html .= '<td class="wcrb-appt-status-cell"><span class="badge bg-' . esc_attr( $status_css ) . ' wcrb-appt-status-badge">' . esc_html( $status_label ) . '</span></td>';
            $html .= '<td class="text-end">' . WCRB_APPOINTMENT_ACTIONS::getInstance()->get_actions_dropdown( $appointment ) . '</td>';
            $html .= '</tr>';
        }

        $html .= '</tbody></table></div>';

        // This string is returned, sometimes over AJAX, and must be self-contained:
        // reset first so the modal is always included even if another screen
        // already printed one earlier in the request.
        $actions = WCRB_APPOINTMENT_ACTIONS::getInstance();
        $actions->reset_modal_flag();

        return $html . $actions->render_view_modal_html();
    }

    private function render_appointment_modal( $job_id ) {
        if ( ! function_exists( 'WC_CR_APPOINTMENTS_MANAGEMENT' ) ) {
            return;
        }

        $manager     = WC_CR_APPOINTMENTS_MANAGEMENT();
        $types       = $manager->get_appointment_types();
        $statuses    = $manager->get_appointment_statuses();
        $duration    = $manager->get_time_slot_duration();
        $customer_id = (int) get_post_meta( $job_id, '_customer', true );

        $customer = $customer_id ? get_userdata( $customer_id ) : false;
        $name     = $customer ? ( trim( $customer->first_name . ' ' . $customer->last_name ) ?: $customer->display_name ) : __( 'Walk-in', 'computer-repair-shop' );
        $email    = $customer ? $customer->user_email : '';
        ?>
        <div class="modal fade" id="wcrbAppointmentModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><?php esc_html_e( 'Add Appointment', 'computer-repair-shop' ); ?></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-danger d-none" id="wcrbAppointmentError"></div>
                        <input type="hidden" id="wcrbApptJob" value="<?php echo esc_attr( $job_id ); ?>">
                        <input type="hidden" id="wcrbApptCustomer" value="<?php echo esc_attr( $customer_id ); ?>">

                        <div class="mb-2 small text-muted">
                            <?php echo esc_html__( 'Customer:', 'computer-repair-shop' ) . ' '; ?><strong><?php echo esc_html( $name ); ?></strong>
                            <?php if ( $email ) : ?> &lt;<?php echo esc_html( $email ); ?>&gt;<?php endif; ?>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold"><?php esc_html_e( 'Technician', 'computer-repair-shop' ); ?></label>
                                <?php
                                if ( function_exists( 'wcrb_dropdown_users_multiple_roles' ) ) {
                                    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wcrb_dropdown_users_multiple_roles() returns escaped markup.
                                    echo wcrb_dropdown_users_multiple_roles( array(
                                        'show_option_all' => esc_html__( 'Select technician', 'computer-repair-shop' ),
                                        'name'            => 'wcrb_appt_technician_idadd',
                                        'role__in'        => array( 'technician', 'store_manager', 'administrator' ),
                                        'selected'        => '',
                                        'show_roles'      => false,
                                        'class'           => 'form-select wcrb-appt-tech',
                                    ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                                }
                                ?>
                                <small class="text-muted d-block mt-1"><?php esc_html_e( 'Choose a technician first so their available time slots load.', 'computer-repair-shop' ); ?></small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold"><?php esc_html_e( 'Date', 'computer-repair-shop' ); ?></label>
                                <input type="date" class="form-control" id="wcrbApptDate" value="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold"><?php esc_html_e( 'Time', 'computer-repair-shop' ); ?></label>
                                <select class="form-select" id="wcrbApptTime"><option value=""><?php esc_html_e( 'Select Time', 'computer-repair-shop' ); ?></option></select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold"><?php esc_html_e( 'Appointment Type', 'computer-repair-shop' ); ?></label>
                                <select class="form-select" id="wcrbApptType">
                                    <option value=""><?php esc_html_e( 'Select Type', 'computer-repair-shop' ); ?></option>
                                    <?php foreach ( $types as $key => $label ) : ?>
                                        <option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold"><?php esc_html_e( 'Duration (minutes)', 'computer-repair-shop' ); ?></label>
                                <input type="number" class="form-control" id="wcrbApptDuration" value="<?php echo esc_attr( $duration ); ?>" min="15" max="240" step="15">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold"><?php esc_html_e( 'Status', 'computer-repair-shop' ); ?></label>
                                <select class="form-select" id="wcrbApptStatus">
                                    <?php foreach ( $statuses as $key => $label ) : ?>
                                        <option value="<?php echo esc_attr( $key ); ?>" <?php selected( $key, 'scheduled' ); ?>><?php echo esc_html( $label ); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold"><?php esc_html_e( 'Location Details', 'computer-repair-shop' ); ?></label>
                                <textarea class="form-control" id="wcrbApptLocation" rows="2"></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold"><?php esc_html_e( 'Notes', 'computer-repair-shop' ); ?></label>
                                <textarea class="form-control" id="wcrbApptNotes" rows="2"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php esc_html_e( 'Cancel', 'computer-repair-shop' ); ?></button>
                        <?php if ( $this->has_pro() ) : ?>
                        <button type="button" class="btn btn-primary" id="wcrbSaveAppointment"><?php esc_html_e( 'Add Appointment', 'computer-repair-shop' ); ?></button>
                        <?php else : ?>
                        <?php echo $this->pro_notice_block( true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static, escaped markup from the helper. ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    public function ajax_add_job_appointment() {
        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => __( 'You are not logged in.', 'computer-repair-shop' ) ) );
        }

        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'wcrb_job_editor_appt_nonce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Security verification failed.', 'computer-repair-shop' ) ) );
        }

        $job_id = isset( $_POST['job_id'] ) ? intval( $_POST['job_id'] ) : 0;
        if ( ! $this->order_is_editable( $job_id ) ) {
            wp_send_json_error( array( 'message' => __( 'You do not have permission to edit this job.', 'computer-repair-shop' ) ) );
        }

        if ( ! function_exists( 'WC_CR_APPOINTMENTS_MANAGEMENT' ) ) {
            wp_send_json_error( array( 'message' => __( 'Appointments are unavailable.', 'computer-repair-shop' ) ) );
        }

        $manager = WC_CR_APPOINTMENTS_MANAGEMENT();

        foreach ( array( 'customer_id', 'appointment_date', 'appointment_time', 'appointment_type' ) as $field ) {
            if ( empty( $_POST[ $field ] ) ) {
                wp_send_json_error( array( 'message' => __( 'Please complete all required fields.', 'computer-repair-shop' ) ) );
            }
        }

        $type = sanitize_text_field( wp_unslash( $_POST['appointment_type'] ) );
        if ( ! $manager->is_appointment_type_enabled( $type ) ) {
            wp_send_json_error( array( 'message' => __( 'This appointment type is not available.', 'computer-repair-shop' ) ) );
        }

        $technician_id = ! empty( $_POST['technician_idadd'] ) ? sanitize_text_field( wp_unslash( $_POST['technician_idadd'] ) ) : null;

        $data = array(
            'customer_id'      => intval( $_POST['customer_id'] ),
            'job_id'           => $job_id,
            'technician_id'    => $technician_id,
            'appointment_type' => $type,
            'appointment_date' => sanitize_text_field( wp_unslash( $_POST['appointment_date'] ) ),
            'appointment_time' => sanitize_text_field( wp_unslash( $_POST['appointment_time'] ) ),
            'duration_minutes' => ! empty( $_POST['duration_minutes'] ) ? intval( $_POST['duration_minutes'] ) : $manager->get_time_slot_duration(),
            'status'           => ! empty( $_POST['status'] ) ? sanitize_text_field( wp_unslash( $_POST['status'] ) ) : 'scheduled',
            'location_details' => ! empty( $_POST['location_details'] ) ? sanitize_textarea_field( wp_unslash( $_POST['location_details'] ) ) : '',
            'notes'            => ! empty( $_POST['notes'] ) ? sanitize_textarea_field( wp_unslash( $_POST['notes'] ) ) : '',
            'created_by'       => get_current_user_id(),
        );

        if ( ! empty( $data['technician_id'] ) && $manager->check_conflict( $data['appointment_date'], $data['appointment_time'], $data['technician_id'] ) ) {
            wp_send_json_error( array( 'message' => __( 'That time slot is already booked for this technician.', 'computer-repair-shop' ) ) );
        }

        $appointment_id = $manager->add_appointment( $data );
        if ( ! $appointment_id ) {
            wp_send_json_error( array( 'message' => __( 'Failed to add appointment.', 'computer-repair-shop' ) ) );
        }

        wp_send_json_success( array(
            'message' => __( 'Appointment added.', 'computer-repair-shop' ),
            'html'    => $this->render_appointments_list( $job_id ),
        ) );
    }

    // ---------------------------------------------------------------------
    // Notices
    // ---------------------------------------------------------------------

    private function render_notices() {
        $is_estimate = $this->is_estimate( $this->rendered_id );

        if ( isset( $_GET['wcrb_saved'] ) ) {
            ?>
            <div class="alert alert-success d-flex align-items-center wcrb-auto-dismiss" role="alert">
                <i class="bi bi-check-circle me-2"></i><?php echo esc_html( $is_estimate
                    ? __( 'Estimate saved successfully.', 'computer-repair-shop' )
                    : __( 'Job saved successfully.', 'computer-repair-shop' ) ); ?>
            </div>
            <?php
        }

        if ( isset( $_GET['wcrb_error'] ) ) {
            ?>
            <div class="alert alert-danger d-flex align-items-center wcrb-auto-dismiss" role="alert">
                <i class="bi bi-exclamation-triangle me-2"></i><?php echo esc_html( $is_estimate
                    ? __( 'The estimate could not be saved. Please try again.', 'computer-repair-shop' )
                    : __( 'The job could not be saved. Please try again.', 'computer-repair-shop' ) ); ?>
            </div>
            <?php
        }
    }

    private function insufficient_permission_notice() {
        $what = $this->is_estimate( $this->rendered_id )
            ? __( 'estimate', 'computer-repair-shop' )
            : __( 'job', 'computer-repair-shop' );
        ob_start();
        ?>
        <main class="dashboard-content container-fluid py-4">
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-triangle me-2"></i>
                <?php
                /* translators: %s: "job" or "estimate". */
                printf( esc_html__( 'You do not have permission to view or edit this %s.', 'computer-repair-shop' ), esc_html( $what ) );
                ?>
            </div>
        </main>
        <?php
        return ob_get_clean();
    }

    // ---------------------------------------------------------------------
    // Notes tab
    // ---------------------------------------------------------------------

    private function render_tab_notes( $job_id ) {
        $order_note = get_post_meta( $job_id, '_wc_order_note', true );

        // Estimates edit the order note in its own card above this section, so the
        // read-only copy would only be duplication there.
        $has_order = ( ! $this->is_estimate( $job_id ) && '' !== trim( (string) $order_note ) );
        ?>
        <div class="card job-widget">
            <div class="widget-header">
                <h5 class="mb-0"><i class="bi bi-journal-text me-2 text-primary"></i><?php esc_html_e( 'Internal Staff Notes', 'computer-repair-shop' ); ?></h5>
            </div>
            <div class="widget-body">
                <?php if ( $has_order ) : ?>
                    <div class="wcrb-job-note wcrb-order-note border rounded p-3 mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <strong class="small"><i class="bi bi-receipt me-1"></i><?php esc_html_e( 'Order Note', 'computer-repair-shop' ); ?></strong>
                        </div>
                        <div><?php echo nl2br( esc_html( $order_note ) ); ?></div>
                    </div>
                <?php endif; ?>

                <p class="text-muted small"><?php esc_html_e( 'Notes are internal to staff unless you tick the option to email the note to the customer.', 'computer-repair-shop' ); ?></p>

                <div class="mb-4 wcrb-note-form">
                    <textarea class="form-control mb-2 wcrb-note-input" id="wcrbNewJobNote" rows="3" placeholder="<?php esc_attr_e( 'Add an internal note…', 'computer-repair-shop' ); ?>"></textarea>
                    <div class="form-check mb-2">
                        <input class="form-check-input wcrb-note-email" type="checkbox" id="wcrbNotesTabEmail">
                        <label class="form-check-label" for="wcrbNotesTabEmail"><?php esc_html_e( 'Email this note to the customer', 'computer-repair-shop' ); ?></label>
                    </div>
                    <?php if ( $this->has_pro() ) : ?>
                    <button type="button" class="btn btn-primary btn-sm wcrb-add-note-btn" id="wcrbAddJobNoteBtn">
                        <i class="bi bi-plus-circle me-1"></i><?php esc_html_e( 'Add Note', 'computer-repair-shop' ); ?>
                    </button>
                    <?php else : ?>
                    <?php echo $this->pro_notice_block( true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static, escaped markup from the helper. ?>
                    <?php endif; ?>
                    <div class="wcrb-note-msg small mt-2"></div>
                </div>

                <div id="wcrbJobNotesList" class="wcrb-job-notes-list">
                    <?php echo $this->render_notes_list( $job_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Render the list of internal staff notes for a job (newest first).
     *
     * Shared by the Notes tab and the add-note AJAX response so the markup
     * (including the author name) stays identical either way.
     *
     * @param int $job_id Job ID.
     * @return string
     */
    private function render_notes_list( $job_id ) {
        $notes = get_post_meta( $job_id, '_wcrb_job_notes', true );
        $notes = is_array( $notes ) ? $notes : array();

        if ( empty( $notes ) ) {
            return '<div class="text-muted text-center py-3">' . esc_html__( 'No notes yet.', 'computer-repair-shop' ) . '</div>';
        }

        $html = '';
        foreach ( array_reverse( $notes ) as $note ) {
            $author      = isset( $note['user_id'] ) ? get_userdata( $note['user_id'] ) : false;
            $author_name = $author ? ( trim( $author->first_name . ' ' . $author->last_name ) ?: $author->display_name ) : __( 'Unknown', 'computer-repair-shop' );
            $time        = isset( $note['time'] ) ? date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $note['time'] ) ) : '';

            $html .= '<div class="wcrb-job-note border rounded p-3 mb-2">';
            $html .= '<div class="d-flex justify-content-between align-items-center mb-1">';
            $html .= '<strong class="small">' . esc_html( $author_name ) . '</strong>';
            $html .= '<small class="text-muted">' . esc_html( $time ) . '</small>';
            $html .= '</div>';
            $html .= '<div>' . nl2br( esc_html( isset( $note['note'] ) ? $note['note'] : '' ) ) . '</div>';
            $html .= '</div>';
        }

        return $html;
    }

    private function verify_notes_request() {
        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => __( 'You are not logged in.', 'computer-repair-shop' ) ) );
        }

        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'wcrb_job_notes_nonce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Security verification failed.', 'computer-repair-shop' ) ) );
        }

        $job_id = isset( $_POST['job_id'] ) ? intval( $_POST['job_id'] ) : 0;
        if ( ! $this->order_is_editable( $job_id ) ) {
            wp_send_json_error( array( 'message' => __( 'You do not have permission to edit this job.', 'computer-repair-shop' ) ) );
        }

        return $job_id;
    }

    public function ajax_add_job_note() {
        $job_id = $this->verify_notes_request();
        $note   = isset( $_POST['note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['note'] ) ) : '';
        $email  = ( isset( $_POST['email'] ) && 'YES' === wp_unslash( $_POST['email'] ) ) ? 'YES' : 'NO';

        if ( '' === trim( $note ) ) {
            wp_send_json_error( array( 'message' => __( 'Please enter a note.', 'computer-repair-shop' ) ) );
        }

        $notes   = get_post_meta( $job_id, '_wcrb_job_notes', true );
        $notes   = is_array( $notes ) ? $notes : array();
        $notes[] = array(
            'user_id' => get_current_user_id(),
            'time'    => current_time( 'mysql' ),
            'note'    => $note,
        );
        update_post_meta( $job_id, '_wcrb_job_notes', $notes );

        // Record the note in the Job History. When the note is emailed to the
        // customer it is logged as a public entry carrying the note text (the email
        // body is built from 'name') and emailCustomer=YES, exactly like a public
        // manual log — that is what triggers the email.
        if ( class_exists( 'WCRB_JOB_HISTORY_LOGS' ) ) {
            $logger = WCRB_JOB_HISTORY_LOGS::getInstance();

            if ( 'YES' === $email ) {
                $logger->wc_record_job_history( array(
                    'job_id'        => $job_id,
                    'name'          => $note,
                    'type'          => 'public',
                    'emailCustomer' => 'YES',
                    'field'         => '_wcrb_job_notes',
                    'change_detail' => '',
                ) );
            } else {
                $logger->wc_record_job_history( array(
                    'job_id'        => $job_id,
                    'name'          => __( 'Internal note added', 'computer-repair-shop' ),
                    'type'          => 'private',
                    'field'         => '_wcrb_job_notes',
                    'change_detail' => $note,
                ) );
            }
        }

        wp_send_json_success( array(
            'message' => ( 'YES' === $email ) ? __( 'Note added and emailed to the customer.', 'computer-repair-shop' ) : __( 'Note added.', 'computer-repair-shop' ),
            'html'    => $this->render_notes_list( $job_id ),
        ) );
    }

    public function ajax_delete_job_note() {
        $job_id = $this->verify_notes_request();
        $index  = isset( $_POST['index'] ) ? intval( $_POST['index'] ) : -1;

        $notes = get_post_meta( $job_id, '_wcrb_job_notes', true );
        $notes = is_array( $notes ) ? array_values( $notes ) : array();

        if ( $index < 0 || ! isset( $notes[ $index ] ) ) {
            wp_send_json_error( array( 'message' => __( 'Note not found.', 'computer-repair-shop' ) ) );
        }

        unset( $notes[ $index ] );
        update_post_meta( $job_id, '_wcrb_job_notes', array_values( $notes ) );

        wp_send_json_success( array( 'message' => __( 'Note deleted.', 'computer-repair-shop' ) ) );
    }

    // ---------------------------------------------------------------------
    // Devices tab: evaluation for unsaved rows
    // ---------------------------------------------------------------------

    /**
     * Column count of the devices table: Device, IMEI, [Pin], Note, [extras], Actions.
     *
     * Shared by render_devices_card() and ajax_device_eval_row() so the
     * client and server always agree on the evaluation row colspan.
     */
    private function get_devices_colspan() {
        global $WCRB_MANAGE_DEVICES;

        $pin_enabled = ( 'on' === get_option( 'wc_pin_code_field' ) );
        $extra_body  = ( $WCRB_MANAGE_DEVICES && method_exists( $WCRB_MANAGE_DEVICES, 'return_extra_devices_fields' ) )
            ? $WCRB_MANAGE_DEVICES->return_extra_devices_fields( 'body', '', '' )
            : array();
        $extra_count = is_array( $extra_body ) ? count( $extra_body ) : 0;

        return 4 + ( $pin_enabled ? 1 : 0 ) + $extra_count;
    }

    /**
     * Devices registered to a customer, for the Devices tab header picker.
     *
     * Loaded on page render and again whenever the customer changes, so an order
     * that had no customer (or had another one) offers the right devices.
     */
    public function ajax_customer_devices() {
        $this->verify_customer_request();

        $order_id    = $this->request_order_id();
        $customer_id = isset( $_POST['customer_id'] ) ? intval( $_POST['customer_id'] ) : 0;

        // Jobs/estimates that never had a real customer must not inherit the
        // default walk-in customer's devices.
        if ( ! $customer_id ) {
            $customer_id = $this->get_order_customer_id( $order_id );
        }

        // Say whether this order may take that customer's devices (viewing an
        // approved/rejected estimate is allowed, changing it is not).
        $editable = ( $order_id && $this->order_is_editable( $order_id ) );

        // The default (Walk-in) customer answers empty unless the store opted in,
        // so the dropdown disappears the moment that customer is selected.
        $available = $this->customer_devices_available( $customer_id );

        $items = array();
        if ( $available ) {
            foreach ( $this->get_customer_registered_devices( $customer_id ) as $row ) {
                $items[] = $this->customer_device_entry( $row );
            }
        }

        wp_send_json_success( array(
            'customer_id' => $customer_id,
            'editable'    => $editable,
            'available'   => $available,
            'devices'     => $items,
        ) );
    }

    /**
     * Build the evaluation row for a device that has not been saved yet.
     *
     * The identifier is derived client-side from the picked device (plus the
     * optional serial) so it matches the identifier used by the save pipeline.
     */
    public function ajax_device_eval_row() {
        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => __( 'You are not logged in.', 'computer-repair-shop' ) ) );
        }

        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'wcrb_job_editor_device_nonce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Security verification failed.', 'computer-repair-shop' ) ) );
        }

        $job_id = isset( $_POST['job_id'] ) ? intval( $_POST['job_id'] ) : 0;
        if ( ! $this->order_is_editable( $job_id ) ) {
            wp_send_json_error( array( 'message' => __( 'You do not have permission to edit this job.', 'computer-repair-shop' ) ) );
        }

        $identifier = isset( $_POST['device_identifier'] ) ? sanitize_text_field( wp_unslash( $_POST['device_identifier'] ) ) : '';
        if ( '' === $identifier ) {
            wp_send_json_error( array( 'message' => __( 'Select a device first.', 'computer-repair-shop' ) ) );
        }

        global $WCRB_MANAGE_DEVICES;
        if ( ! $WCRB_MANAGE_DEVICES || ! method_exists( $WCRB_MANAGE_DEVICES, 'wcrb_generate_evaluation_row' ) ) {
            wp_send_json_error( array( 'message' => __( 'Evaluation is unavailable.', 'computer-repair-shop' ) ) );
        }

        wp_send_json_success( array(
            'identifier' => $identifier,
            'html'       => $WCRB_MANAGE_DEVICES->wcrb_generate_evaluation_row( $job_id, $identifier, $this->get_devices_colspan() ),
        ) );
    }

    /**
     * Persist just the device rows (the device portion of the save pipeline).
     *
     * Lets a freshly added device become a "saved" device so the server renders
     * its (hidden) evaluation row and the Evaluation button works immediately.
     * Returns the re-rendered devices card.
     */
    /**
     * Save the whole job / estimate from the front-end editor.
     *
     * The editor used to submit a normal form to wp-admin/post.php. That screen
     * requires the `edit_posts` capability, which the technician role does not
     * hold, so a technician's save was rejected by wp-admin and bounced to a
     * login page (and then on to WooCommerce's My Account). This endpoint applies
     * the same logic without needing wp-admin access.
     *
     * Security: login + nonce + order_is_editable() (which checks the record
     * belongs to the caller and that it is not locked). The technician role
     * cannot reassign a job, matching guard_frontend_save().
     */
    public function ajax_save_job() {
        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => __( 'You are not logged in.', 'computer-repair-shop' ) ) );
        }

        $job_id = isset( $_POST['job_id'] ) ? intval( $_POST['job_id'] ) : 0;
        if ( ! $job_id ) {
            wp_send_json_error( array( 'message' => __( 'Missing job.', 'computer-repair-shop' ) ) );
        }

        /*
         * Nonce.
         *
         * Two are accepted because the action includes the job id, so job_id has
         * to be read first:
         *
         *  - `nonce`                    the editor's own save nonce (localized as
         *                               `save_nonce`), used when present.
         *  - `wcrb_frontend_edit_nonce` the nonce the editor form always renders,
         *                               scoped to this job. It is also re-verified
         *                               by guard_frontend_save() during the write,
         *                               so accepting it here adds no new trust.
         *
         * Only the delivery of the nonce is handled here; who may save the job is
         * still decided by order_is_editable() below.
         */
        $nonce_ok = isset( $_POST['nonce'] )
            && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'wcrb_job_editor_save_nonce' );

        if ( ! $nonce_ok && isset( $_POST['wcrb_frontend_edit_nonce'] ) ) {
            $nonce_ok = (bool) wp_verify_nonce(
                sanitize_text_field( wp_unslash( $_POST['wcrb_frontend_edit_nonce'] ) ),
                'wcrb_frontend_edit_' . $job_id
            );
        }

        if ( ! $nonce_ok ) {
            wp_send_json_error( array( 'message' => __( 'Security verification failed.', 'computer-repair-shop' ) ) );
        }

        if ( ! $this->order_is_editable( $job_id ) ) {
            wp_send_json_error( array( 'message' => __( 'You do not have permission to edit this job.', 'computer-repair-shop' ) ) );
        }

        $post = get_post( $job_id );
        if ( ! $post || ! in_array( $post->post_type, array( 'rep_jobs', 'rep_estimates' ), true ) ) {
            wp_send_json_error( array( 'message' => __( 'This record cannot be saved.', 'computer-repair-shop' ) ) );
        }

        // Technicians must not be able to reassign a job, same rule as the
        // wp-admin guard.
        if ( ! wcrb_user_is_manager() ) {
            unset( $_POST['technician'] );
        }

        /*
         * Build the $_POST shape the existing save handlers expect, then run them
         * directly. They are normally fired by `save_post`, which wp-admin triggers;
         * calling them here keeps a single source of truth for how a job is saved.
         */
        $_POST['post_ID']   = $job_id;
        $_POST['post_type'] = $post->post_type;

        if ( empty( $_POST['wc_jobs_features_sub'] ) ) {
            $_POST['wc_jobs_features_sub'] = wp_create_nonce( 'wc_meta_box_nonce' );
        }

        // Allow the handlers' `current_user_can( 'edit_post', ... )` checks to pass
        // for staff who can edit this record but who WordPress does not consider
        // the post author.
        add_filter( 'map_meta_cap', array( $this, 'ajax_save_allow_edit_post' ), 10, 4 );

        // The save handlers read the global $post, which is not populated on an
        // admin-ajax request. `set_current_screen()` is an admin-only function and
        // is not available here (and is not needed).
        $GLOBALS['post'] = $post;

        /*
         * Snapshot line items for the history log, then run the record's own
         * save callback (the same one save_post would call).
         */
        $this->items_before = $this->get_items_by_type( $job_id );

        if ( 'rep_estimates' === $post->post_type ) {
            if ( ! empty( $GLOBALS['WCRB_ESTIMATES_OBJ'] ) && method_exists( $GLOBALS['WCRB_ESTIMATES_OBJ'], 'wcrb_save_estimate_post' ) ) {
                $GLOBALS['WCRB_ESTIMATES_OBJ']->wcrb_save_estimate_post( $job_id );
            }
        } elseif ( function_exists( 'wc_jobs_features_save_box' ) ) {
            wc_jobs_features_save_box( $job_id );
        }

        remove_filter( 'map_meta_cap', array( $this, 'ajax_save_allow_edit_post' ), 10 );

        // Post title / status fields the editor posts, applied through core so
        // filters and revisions behave normally.
        $update = array( 'ID' => $job_id );

        if ( isset( $_POST['post_title'] ) ) {
            $new_title = sanitize_text_field( wp_unslash( $_POST['post_title'] ) );
            if ( '' !== $new_title ) {
                $update['post_title'] = $new_title;
            }
        }

        if ( count( $update ) > 1 ) {
            // The title is the case number; keep core from re-triggering the save
            // handlers we just ran by hand.
            remove_all_actions( 'save_post' );
            wp_update_post( $update );
            add_action( 'save_post', array( $this, 'guard_frontend_save' ), 1 );
            add_action( 'save_post', array( $this, 'log_item_changes' ), 20 );
        }

        // Record item-level changes for the Job History.
        $this->log_item_changes( $job_id );

        wp_reset_postdata();

        $tab   = isset( $_POST['wcrb_active_tab'] ) ? sanitize_key( wp_unslash( $_POST['wcrb_active_tab'] ) ) : '';
        $extra = ( '' !== $tab ) ? array( 'wcrb_tab' => $tab ) : array();

        $url = ( 'rep_estimates' === $post->post_type )
            ? $this->get_estimate_editor_url( $job_id, $extra )
            : $this->get_editor_url( $job_id, $extra );

        wp_send_json_success( array(
            'message'  => __( 'Saved.', 'computer-repair-shop' ),
            'redirect' => $url,
        ) );
    }

    /**
     * Let a caller who already passed order_is_editable() satisfy the save
     * handlers' core capability check for this one request.
     *
     * @param array  $caps    Required primitive capabilities.
     * @param string $cap     Capability being checked.
     * @param int    $user_id User being checked.
     * @param array  $args    Extra arguments (the post ID for meta caps).
     * @return array
     */
    public function ajax_save_allow_edit_post( $caps, $cap, $user_id, $args ) {
        if ( 'edit_post' !== $cap || (int) $user_id !== get_current_user_id() ) {
            return $caps;
        }

        $target = isset( $args[0] ) ? (int) $args[0] : 0;

        if ( $target && $this->order_is_editable( $target ) ) {
            return array( 'exist' );
        }

        return $caps;
    }

    public function ajax_save_devices() {
        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => __( 'You are not logged in.', 'computer-repair-shop' ) ) );
        }

        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'wcrb_job_editor_device_nonce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Security verification failed.', 'computer-repair-shop' ) ) );
        }

        $job_id = isset( $_POST['job_id'] ) ? intval( $_POST['job_id'] ) : 0;
        if ( ! $this->order_is_editable( $job_id ) ) {
            wp_send_json_error( array( 'message' => __( 'You do not have permission to edit this job.', 'computer-repair-shop' ) ) );
        }

        global $WCRB_MANAGE_DEVICES;
        $body_arr = ( $WCRB_MANAGE_DEVICES && method_exists( $WCRB_MANAGE_DEVICES, 'return_extra_devices_fields' ) )
            ? $WCRB_MANAGE_DEVICES->return_extra_devices_fields( 'body', '', '' )
            : array();

        $post_ids = ( isset( $_POST['device_post_id_html'] ) && is_array( $_POST['device_post_id_html'] ) ) ? wp_unslash( $_POST['device_post_id_html'] ) : array();
        $serials  = ( isset( $_POST['device_serial_id_html'] ) && is_array( $_POST['device_serial_id_html'] ) ) ? wp_unslash( $_POST['device_serial_id_html'] ) : array();
        $logins   = ( isset( $_POST['device_login_html'] ) && is_array( $_POST['device_login_html'] ) ) ? wp_unslash( $_POST['device_login_html'] ) : array();
        $notes    = ( isset( $_POST['device_note_html'] ) && is_array( $_POST['device_note_html'] ) ) ? wp_unslash( $_POST['device_note_html'] ) : array();

        $array_devices = array();
        $count         = count( $post_ids );

        for ( $i = 0; $i < $count; $i++ ) {
            $device_post_id = isset( $post_ids[ $i ] ) ? sanitize_text_field( $post_ids[ $i ] ) : '';
            if ( '' === $device_post_id || 'All' === $device_post_id ) {
                continue; // Skip empty / placeholder rows.
            }

            $row = array(
                'device_post_id' => $device_post_id,
                'device_id'      => isset( $serials[ $i ] ) ? sanitize_text_field( $serials[ $i ] ) : '',
                'device_login'   => isset( $logins[ $i ] ) ? sanitize_text_field( $logins[ $i ] ) : '',
                'device_note'    => isset( $notes[ $i ] ) ? sanitize_text_field( $notes[ $i ] ) : '',
            );

            if ( is_array( $body_arr ) ) {
                foreach ( $body_arr as $field ) {
                    $posted = isset( $_POST[ $field . '_html' ] ) && is_array( $_POST[ $field . '_html' ] ) ? wp_unslash( $_POST[ $field . '_html' ] ) : array();
                    $row[ $field ] = isset( $posted[ $i ] ) ? sanitize_text_field( $posted[ $i ] ) : '';
                }
            }

            $array_devices[] = $row;

            /*
             * Also keep the customer's saved device record complete. The editor is
             * where devices are entered day to day, so without this the customer's
             * "Select model" list never learns the extra fields (pin, note, colour…).
             */
            $customer_id = (int) get_post_meta( $job_id, '_customer', true );

            if ( $customer_id && $WCRB_MANAGE_DEVICES && method_exists( $WCRB_MANAGE_DEVICES, 'add_customer_device' ) ) {
                $device_extras = array();

                foreach ( (array) $body_arr as $field ) {
                    $device_extras[ $field ] = isset( $row[ $field ] ) ? $row[ $field ] : '';
                }

                $WCRB_MANAGE_DEVICES->add_customer_device(
                    $row['device_post_id'],
                    $row['device_id'],
                    $row['device_login'],
                    $customer_id,
                    $device_extras,
                    $row['device_note']
                );
            }
        }

        update_post_meta( $job_id, '_wc_device_data', $array_devices );

        wp_send_json_success( array( 'count' => count( $array_devices ) ) );
    }

    /**
     * Rebuild the per-device Parts/Services pickers.
     *
     * The Devices tab is the source of truth on the front end, so adding or
     * editing a device has to redraw these pickers without a page reload — the
     * same flow the wp-admin screens get. Returns the full picker markup per
     * device + IMEI, in the order the rows appear on the Devices tab.
     */
    public function ajax_device_pickers() {
        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => __( 'You are not logged in.', 'computer-repair-shop' ) ) );
        }

        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'wcrb_job_editor_device_nonce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Security verification failed.', 'computer-repair-shop' ) ) );
        }

        $job_id = isset( $_POST['job_id'] ) ? intval( $_POST['job_id'] ) : 0;
        if ( ! $this->order_is_editable( $job_id ) ) {
            wp_send_json_error( array( 'message' => __( 'You do not have permission to edit this job.', 'computer-repair-shop' ) ) );
        }

        global $WCRB_PARTS;

        // Rows come from the Devices tab (unsaved edits included), falling back to
        // what the job has saved when the tab was not part of this request.
        $entries = array();
        $seen    = array();
        $posted_ids     = ( isset( $_POST['device_post_id_html'] ) && is_array( $_POST['device_post_id_html'] ) ) ? wp_unslash( $_POST['device_post_id_html'] ) : array();
        $posted_serials = ( isset( $_POST['device_serial_id_html'] ) && is_array( $_POST['device_serial_id_html'] ) ) ? wp_unslash( $_POST['device_serial_id_html'] ) : array();

        foreach ( $posted_ids as $i => $device_id ) {
            $device_id = sanitize_text_field( $device_id );
            $serial    = isset( $posted_serials[ $i ] ) ? sanitize_text_field( $posted_serials[ $i ] ) : '';
            if ( '' === $device_id || 'All' === $device_id ) {
                continue;
            }
            $key = ( '' !== $serial ) ? $device_id . '_' . $serial : $device_id;
            if ( isset( $seen[ $key ] ) ) {
                continue;
            }
            $seen[ $key ] = true;
            $entries[]    = array( 'device_id' => $device_id, 'serial' => $serial, 'key' => $key );
        }

        if ( empty( $entries ) ) {
            $entries = wcrb_job_device_entries_for_pickers( $job_id );
        }

        // Same staff list as the first render (drafts included).
        $services = get_posts( array(
            'post_type'      => 'rep_services',
            'post_status'    => wcrb_staff_service_statuses(),
            'posts_per_page' => -1,
            'no_found_rows'  => true,
            'orderby'        => 'title',
            'order'          => 'ASC',
        ) );
        if ( ! empty( $services ) ) {
            update_meta_cache( 'post', wp_list_pluck( $services, 'ID' ) );
        }
        $device_ids_for_terms = array_values( array_filter( array_map( 'intval', wp_list_pluck( $entries, 'device_id' ) ) ) );
        if ( ! empty( $device_ids_for_terms ) ) {
            update_meta_cache( 'post', $device_ids_for_terms );
            update_object_term_cache( $device_ids_for_terms, 'rep_devices' );
        }

        $parts_html    = '';
        $services_html = '';

        foreach ( $entries as $entry ) {
            $parts_html .= '<div class="col-md-6 wcrb-device-picker" data-device-key="' . esc_attr( $entry['key'] ) . '">';
            if ( $WCRB_PARTS && method_exists( $WCRB_PARTS, 'add_parts_dropdown_by_device' ) ) {
                $parts_html .= $WCRB_PARTS->add_parts_dropdown_by_device( $entry['device_id'], $entry['serial'] );
            }
            $parts_html .= '</div>';

            $services_html .= '<div class="col-md-6 wcrb-device-picker" data-device-key="' . esc_attr( $entry['key'] ) . '">';
            $services_html .= $this->render_services_select( $entry['device_id'], $entry['serial'], $services );
            $services_html .= '</div>';
        }

        wp_send_json_success( array(
            'parts'    => $parts_html,
            'services' => $services_html,
            'entries'  => $entries,
        ) );
    }

    // ---------------------------------------------------------------------
    // Items tab: recently used items (per user)
    // ---------------------------------------------------------------------

    /** User meta key holding the recent items, grouped by type. */
    const RECENT_ITEMS_META = '_wcrb_recent_items';

    /** Types that support the recently-used chips. */
    private function recent_item_types() {
        return array( 'parts', 'products', 'services' );
    }

    /**
     * Recently used items for the current user, newest first.
     *
     * @param string $type One of parts|products|services.
     * @return array List of array( 'id' => string, 'label' => string, 'device' => string ).
     */
    private function get_recent_items( $type ) {
        if ( ! in_array( $type, $this->recent_item_types(), true ) ) {
            return array();
        }

        $stored = get_user_meta( get_current_user_id(), self::RECENT_ITEMS_META, true );
        if ( ! is_array( $stored ) || empty( $stored[ $type ] ) || ! is_array( $stored[ $type ] ) ) {
            return array();
        }

        return array_values( $stored[ $type ] );
    }

    /**
     * Render the recently-used chips for a section header.
     *
     * @param string $type  One of parts|products|services.
     * @param bool   $needs_device Whether the type requires a device context (parts).
     */
    private function render_recent_chips( $type, $needs_device = false ) {
        $items = $this->get_recent_items( $type );
        ?>
        <div class="wcrb-recent-items d-flex flex-wrap gap-1 align-items-center"
             data-item-type="<?php echo esc_attr( $type ); ?>"
             data-needs-device="<?php echo $needs_device ? '1' : '0'; ?>"
             style="<?php echo empty( $items ) ? 'display:none;' : ''; ?>">
            <span class="text-muted small me-1"><i class="bi bi-clock-history"></i> <?php esc_html_e( 'Recent:', 'computer-repair-shop' ); ?></span>
            <?php foreach ( $items as $item ) : ?>
                <button type="button"
                        class="btn btn-sm btn-outline-secondary wcrb-recent-chip"
                        data-type="<?php echo esc_attr( $type ); ?>"
                        data-id="<?php echo esc_attr( isset( $item['id'] ) ? $item['id'] : '' ); ?>"
                        data-label="<?php echo esc_attr( isset( $item['label'] ) ? $item['label'] : '' ); ?>"
                        data-device="<?php echo esc_attr( isset( $item['device'] ) ? $item['device'] : '' ); ?>"
                        <?php echo $needs_device ? 'title="' . esc_attr__( 'Adds to the last used device.', 'computer-repair-shop' ) . '"' : ''; ?>>
                    <?php echo esc_html( isset( $item['label'] ) ? $item['label'] : '' ); ?>
                </button>
            <?php endforeach; ?>
        </div>
        <?php
    }

    /**
     * Remember a catalog item the current user just added (newest first, capped).
     */
    public function ajax_record_recent_item() {
        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => __( 'You are not logged in.', 'computer-repair-shop' ) ) );
        }

        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'wcrb_job_editor_recent_nonce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Security verification failed.', 'computer-repair-shop' ) ) );
        }

        $type = isset( $_POST['item_type'] ) ? sanitize_key( wp_unslash( $_POST['item_type'] ) ) : '';
        if ( ! in_array( $type, $this->recent_item_types(), true ) ) {
            wp_send_json_error( array( 'message' => __( 'Unknown item type.', 'computer-repair-shop' ) ) );
        }

        $id    = isset( $_POST['item_id'] ) ? sanitize_text_field( wp_unslash( $_POST['item_id'] ) ) : '';
        $label = isset( $_POST['item_label'] ) ? sanitize_text_field( wp_unslash( $_POST['item_label'] ) ) : '';
        if ( '' === $id || '' === $label ) {
            wp_send_json_error( array( 'message' => __( 'Missing item data.', 'computer-repair-shop' ) ) );
        }

        $user_id = get_current_user_id();
        $stored  = get_user_meta( $user_id, self::RECENT_ITEMS_META, true );
        $stored  = is_array( $stored ) ? $stored : array();

        $list = ( isset( $stored[ $type ] ) && is_array( $stored[ $type ] ) ) ? array_values( $stored[ $type ] ) : array();

        // Drop an existing entry with the same id, then re-add at the front.
        $list = array_values( array_filter( $list, function ( $entry ) use ( $id ) {
            $existing = isset( $entry['id'] ) ? (string) $entry['id'] : '';
            return $existing !== $id;
        } ) );

        $entry = array(
            'id'    => $id,
            'label' => $label,
        );
        if ( 'parts' === $type ) {
            $device        = isset( $_POST['device_id'] ) ? sanitize_text_field( wp_unslash( $_POST['device_id'] ) ) : '';
            $entry['device'] = $device;
        }

        array_unshift( $list, $entry );
        $list = array_slice( $list, 0, 8 );

        $stored[ $type ] = $list;
        update_user_meta( $user_id, self::RECENT_ITEMS_META, $stored );

        wp_send_json_success( array( 'items' => $list ) );
    }
}
