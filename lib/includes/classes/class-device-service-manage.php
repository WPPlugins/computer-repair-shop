<?php
/**
 * Device Price Manager
 *
 * Helpful class for device price manager
 *
 * @package computer-repair-shop
 * @version 4.1116
 */
defined( 'ABSPATH' ) || exit;

add_action( 'init', function() {
    WCRB_DEVICE_SERVICE_MANAGER::getInstance();
});

if ( ! class_exists( 'WCRB_DEVICE_SERVICE_MANAGER' ) ) :
class WCRB_DEVICE_SERVICE_MANAGER {
    private static $instance = null;
    
    public static function getInstance() {
        if ( self::$instance == null ) {
            self::$instance = new WCRB_DEVICE_SERVICE_MANAGER();
        }
        return self::$instance;
    }

    public function __construct() {
        add_action( 'wp_ajax_crs_get_devices', array( $this, 'crs_get_devices_callback' ) );
        add_action( 'wp_ajax_crs_save_device_model', array( $this, 'crs_save_device_model_callback' ) );
        add_action( 'wp_ajax_crs_delete_device', array( $this, 'crs_delete_device_callback' ) );
        add_action( 'wp_ajax_crs_save_service_row', array( $this, 'crs_save_service_row_callback' ) );
        add_action( 'wp_ajax_crs_add_taxonomy_term',      array( $this, 'crs_add_taxonomy_term_callback' ) );
        add_action( 'wp_ajax_crs_add_bulk_taxonomy_terms', array( $this, 'crs_add_bulk_taxonomy_terms_callback' ) );
        add_action( 'wp_ajax_crs_add_device', array( $this, 'crs_add_device_callback' ) );
        add_action( 'wp_ajax_crs_add_bulk_devices', array( $this, 'crs_add_bulk_devices_callback' ) );
        add_action( 'wp_ajax_crs_add_service', array( $this, 'crs_add_service_callback' ) );
        add_action( 'wp_ajax_crs_add_bulk_services', array( $this, 'crs_add_bulk_services_callback' ) );
        add_action( 'wp_ajax_crs_get_services', array( $this, 'crs_get_services_callback' ) );
        add_action( 'wp_ajax_crs_get_service_scope_tree', array( $this, 'crs_get_service_scope_tree_callback' ) );
        add_action( 'wp_ajax_crs_get_device_service_tree', array( $this, 'crs_get_device_service_tree_callback' ) );
        add_action( 'wp_ajax_crs_save_service_scope', array( $this, 'crs_save_service_scope_callback' ) );
        add_action( 'wp_ajax_crs_bulk_device_type_status', array( $this, 'crs_bulk_device_type_status_callback' ) );
        add_action( 'wp_ajax_crs_get_scope_children', array( $this, 'crs_get_scope_children_callback' ) );
        add_action( 'wp_ajax_crs_bulk_save_overrides', array( $this, 'crs_bulk_save_overrides_callback' ) );
        add_action( 'wp_ajax_crs_bulk_price_preview', array( $this, 'crs_bulk_price_preview_callback' ) );
        add_action( 'wp_ajax_crs_bulk_price_apply', array( $this, 'crs_bulk_price_apply_callback' ) );
        add_action( 'add_meta_boxes', array( $this, 'crs_register_device_pricing_metabox' ) );
    }

    private function is_pro() {
        return ( function_exists( 'wc_rs_license_state' ) && wc_rs_license_state() );
    }

    /**
     * Authorise an AJAX request against a capability, and optionally a target post.
     *
     * Every crs_* handler calls this instead of trusting the nonce alone: a nonce
     * proves the request came from our page, not that the caller may perform it.
     *
     * @param string $cap       Capability to require. With a post type, pass the
     *                          singular meta cap (e.g. 'edit_rep_device',
     *                          'delete_rep_device'); without one, the plural
     *                          (e.g. 'edit_rep_devices').
     * @param int    $post_id   Target post; required when $post_type is set.
     * @param string $post_type When set, the target MUST be this post type and the
     *                          capability is also checked against the object so
     *                          core's map_meta_cap resolves ownership.
     */
    private function crs_require_cap( $cap, $post_id = 0, $post_type = '' ) {
        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => esc_html__( 'You are not allowed to do this.', 'computer-repair-shop' ) ) );
        }

        if ( $post_type ) {
            $post_id = intval( $post_id );

            // The target must be the post type this handler owns: this is what
            // stops a device handler from touching a page, product or order.
            if ( ! $post_id || get_post_type( $post_id ) !== $post_type ) {
                wp_send_json_error( array( 'message' => esc_html__( 'Invalid request.', 'computer-repair-shop' ) ) );
            }

            // Singular (meta) cap, checked against the object so core's
            // map_meta_cap resolves own / others' / private correctly. Callers
            // pass the meta cap ('edit_rep_device' / 'delete_post'); derive the
            // primitive it needs (e.g. delete_rep_device => delete_rep_devices).
            $primitive = $cap;

            if ( preg_match( '/^(delete|edit)_rep_(device|job|product|service)$/', $cap, $m ) ) {
                $primitive = $m[1] . '_rep_' . $m[2] . 's';
            } elseif ( preg_match( '/^(delete|edit)_repair_service$/', $cap, $m ) ) {
                $primitive = $m[1] . '_repair_services';
            } elseif ( strpos( $cap, '_post' ) !== false ) {
                $primitive = str_replace( '_post', '_posts', $cap );
            }

            if ( ! current_user_can( $primitive ) || ! current_user_can( $cap, $post_id ) ) {
                wp_send_json_error( array( 'message' => esc_html__( 'You are not allowed to do this.', 'computer-repair-shop' ) ) );
            }

            return;
        }

        if ( ! current_user_can( $cap ) ) {
            wp_send_json_error( array( 'message' => esc_html__( 'You are not allowed to do this.', 'computer-repair-shop' ) ) );
        }
    }

    private function crs_post_title_exists( $title, $post_type ) {
        global $wpdb;
        $title = trim( $title );
        return $wpdb->get_var( $wpdb->prepare(
            "SELECT ID FROM $wpdb->posts WHERE post_title = %s AND post_type = %s AND post_status != 'trash' LIMIT 1",
            $title,
            $post_type
        ));
    }

    private function crs_script_data( $extra = array() ) {
        $_device_labels = get_device_labels_array();
        $is_pro = $this->is_pro();

        // Option lists used by the workspace editors.
        $crs_device_types = array();
        foreach ( (array) get_terms( array( 'taxonomy' => 'device_type', 'hide_empty' => false ) ) as $term ) {
            $crs_device_types[ $term->term_id ] = $term->name;
        }
        $crs_service_types = array();
        foreach ( (array) get_terms( array( 'taxonomy' => 'service_type', 'hide_empty' => false ) ) as $term ) {
            $crs_service_types[ $term->term_id ] = $term->name;
        }

        $pro_url = ( ! defined( 'REPAIRBUDDY_PRO_URL' ) ) ? 'https://repairbuddycrm.com/pricing/' : REPAIRBUDDY_PRO_URL;

        $data = array(
            'ajax_url'      => admin_url( 'admin-ajax.php' ),
            'nonce'         => wp_create_nonce( 'crs_devices_nonce' ),
            'device_labels' => $_device_labels,
            'device_types'  => $crs_device_types,
            'service_types' => $crs_service_types,
            'is_pro'        => $is_pro,
            'pro_url'       => $pro_url,
            'page_url'      => admin_url( 'admin.php?page=wcrb_manage_devices_services' ),
            'labels'        => array(
                'confirm_delete'   => sprintf( /* translators: %s: device label from Settings (e.g. "Model") */ __( 'Are you sure you want to delete this %s?', 'computer-repair-shop' ), $_device_labels['device'] ),
                'shortcode_copied' => __( 'Shortcode copied!', 'computer-repair-shop' ),
                'saving'           => __( 'Saving...', 'computer-repair-shop' ),
                'saved'            => sprintf( /* translators: %s: device label from Settings (e.g. "Model") */ __( '%s saved.', 'computer-repair-shop' ), $_device_labels['device'] ),
                'error'            => __( 'Something went wrong.', 'computer-repair-shop' ),
                'all_types'        => sprintf( /* translators: %s: plural type label from Settings (e.g. "Types") */ __( 'All %s', 'computer-repair-shop' ), $_device_labels['device_type_plural'] ),
                'all_brands'       => sprintf( /* translators: %s: plural brand label from Settings (e.g. "Manufacturers") */ __( 'All %s', 'computer-repair-shop' ), $_device_labels['device_brand_plural'] ),
                'search_devices'   => sprintf( /* translators: %s: plural device label from Settings (e.g. "Models") */ __( 'Search %s...', 'computer-repair-shop' ), $_device_labels['device_plural'] ),
                'search_services'  => __( 'Search services...', 'computer-repair-shop' ),
                'service_type_all' => __( 'All Service Types', 'computer-repair-shop' ),
                'select_item'      => __( 'Select an item from the list.', 'computer-repair-shop' ),
                'inherited'        => __( 'Inherited', 'computer-repair-shop' ),
                'is_set'           => __( 'Set', 'computer-repair-shop' ),
                'save'             => __( 'Save', 'computer-repair-shop' ),
                'save_all'         => __( 'Save all changes', 'computer-repair-shop' ),
                'clear'            => __( 'Clear override', 'computer-repair-shop' ),
                'confirm_clear'    => __( 'Clear this override and inherit from the parent scope?', 'computer-repair-shop' ),
                'base_price'       => __( 'Base price', 'computer-repair-shop' ),
                'default_price'    => __( 'Default (base) price', 'computer-repair-shop' ),
                'unsaved'          =>/* translators: %d: number of unsaved changes */ __( '%d unsaved', 'computer-repair-shop' ),
                'pro_bulk'         => __( 'Bulk pricing by type/brand is a Pro feature.', 'computer-repair-shop' ),
                'pro_group'        => __( 'Enabling/disabling a whole group is a Pro feature.', 'computer-repair-shop' ),
                'upgrade'          => __( 'Upgrade to Pro', 'computer-repair-shop' ),
                'no_items'         => __( 'Nothing found.', 'computer-repair-shop' ),
                'of'               => __( 'of', 'computer-repair-shop' ),
                'load_more'        => __( 'Load more', 'computer-repair-shop' ),
                'saving_progress'  =>/* translators: 1: number of items saved so far, 2: total number of items */ __( 'Saving %1$d / %2$d', 'computer-repair-shop' ),
                'saving_percent'   =>/* translators: 1: number of items saved so far, 2: total number of items, 3: progress percentage */ __( 'Saving %1$d / %2$d (%3$d%%)', 'computer-repair-shop' ),
                'cancel'             => __( 'Cancel', 'computer-repair-shop' ),
                'batch_limit_title'  => __( 'Save more with Pro', 'computer-repair-shop' ),
                'batch_limit_msg'    =>/* translators: 1: number of unsaved changes, 2: maximum number of changes saved at once */ __( 'You have %1$d unsaved changes. The free version saves up to %2$d at a time.', 'computer-repair-shop' ),
                'batch_limit_save_first' =>/* translators: %d: number of changes to save first */ __( 'Save first %d', 'computer-repair-shop' ),
                'bulk_matching'    => __( 'services match', 'computer-repair-shop' ),
                'bulk_old'         => __( 'Current', 'computer-repair-shop' ),
                'bulk_new'         => __( 'New', 'computer-repair-shop' ),
                'bulk_applying'    =>/* translators: 1: number of prices updated so far, 2: total number of prices */ __( 'Updating %1$d / %2$d', 'computer-repair-shop' ),
                'bulk_done'        =>/* translators: %d: number of prices updated */ __( 'Updated %d prices.', 'computer-repair-shop' ),
            )
        );

        return array_merge( $data, $extra );
    }

    /**
     * Render a standalone By-Service editor (used inside the service edit metabox).
     *
     * @param int $service_id Service post id.
     * @return string
     */
    public function render_service_editor_embed( $service_id ) {
        return $this->render_editor_embed( 'service', $service_id );
    }

    /**
     * Render a standalone By-Device editor (used inside the device edit metabox).
     *
     * @param int $device_id Device post id.
     * @return string
     */
    public function render_device_editor_embed( $device_id ) {
        return $this->render_editor_embed( 'device', $device_id );
    }

    /**
     * Enqueue the workspace assets and return an embedded editor container.
     *
     * @param string $view    'service' | 'device'.
     * @param int    $item_id Service or device post id.
     * @return string
     */
    private function render_editor_embed( $view, $item_id ) {
        $view = ( 'device' === $view ) ? 'device' : 'service';

        // The post edit screens do not load the workspace styles by default.
        wp_enqueue_style( 'foundation-css', WC_COMPUTER_REPAIR_DIR_URL . '/assets/admin/css/foundation.min.css', array(), '6.5.3', 'all' );
        wp_enqueue_style( 'wc-admin-style', WC_COMPUTER_REPAIR_DIR_URL . '/assets/admin/css/style.css', array(), WC_CR_SHOP_VERSION, 'all' );

        wp_enqueue_script(
            'crs-devices-admin-js',
            WC_COMPUTER_REPAIR_DIR_URL . '/assets/admin/js/device_services.js',
            array( 'jquery' ),
            WC_CR_SHOP_VERSION,
            true
        );

        wp_localize_script( 'crs-devices-admin-js', 'crs_ajax_obj', $this->crs_script_data( array(
            'embedded'   => true,
            'embed_view' => $view,
            'embed_item' => intval( $item_id ),
        ) ) );

        $output  = '<div class="crs-workspace crs-editor-embed">';
        $output .= '<div class="crs-ws-editor">';
        $output .= '<div id="crs-ws-editor-body" class="crs-ws-editor-body"><div class="crs-ws-loading"><div class="spinner is-active"></div></div></div>';
        $output .= '</div>';
        $output .= '</div>';

        return $output;
    }

    /**
     * Register the device pricing metabox on the device edit screen.
     */
    function crs_register_device_pricing_metabox() {
        add_meta_box(
            'wcrb_device_service_prices',
            esc_html__( 'Set Prices for Services', 'computer-repair-shop' ),
            array( $this, 'crs_device_pricing_metabox_callback' ),
            'rep_devices',
            'advanced',
            'high'
        );
    }

    /**
     * Device pricing metabox output.
     *
     * @param WP_Post $post Device post object.
     */
    function crs_device_pricing_metabox_callback( $post ) {
        $device_id = isset( $post->ID ) ? intval( $post->ID ) : 0;
        $output    = '';

        if ( empty( $device_id ) ) {
            $output = esc_html__( 'Device ID could not be found, please publish or update device to get price settings', 'computer-repair-shop' );
        } else {
            $output .= '<p style="margin-top:0;">' . esc_html__( 'Set prices per service for this device. Use the switches to enable or disable a service, or a whole service type, for this device.', 'computer-repair-shop' ) . '</p>';
            $output .= $this->render_device_editor_embed( $device_id );
        }

        $allowedHTML = ( function_exists( 'wc_return_allowed_tags' ) ) ? wc_return_allowed_tags() : '';
        echo wp_kses( $output, $allowedHTML );
    }

    function devices_services_management_output() {
        global $WCRB_MANAGE_DEVICES;
        $_device_labels = get_device_labels_array();

        wp_enqueue_script(
            'crs-devices-admin-js',
            WC_COMPUTER_REPAIR_DIR_URL . '/assets/admin/js/device_services.js',
            array( 'jquery' ),
            WC_CR_SHOP_VERSION,
            true
        );

        $crs_script_data = $this->crs_script_data();
        wp_localize_script( 'crs-devices-admin-js', 'crs_ajax_obj', $crs_script_data );
        $crs_service_types = $crs_script_data['service_types'];

        $output = '<div class="main-container computer-repair padding-right-twenty">';

        // HEADER SECTION
        $output .= '<div class="crs-mgmt-header">';
        $output .= '    <div class="grid-x align-middle">';
        $output .= '        <div class="auto cell"><h1 class="margin-0">'. sprintf( /* translators: %s: device label from Settings (e.g. "Model") */ __( '%s Services Management', 'computer-repair-shop' ), $_device_labels['device'] ) .'</h1></div>';
        
        // ADDED IMPORT EXPORT LINK HERE
        $output .= '        <div class="shrink cell">';
        $output .= '            <button type="button" class="button margin-0 margin-right-ten" data-open="crs-bulk-price-modal"><span class="dashicons dashicons-chart-line"></span> '. __( 'Bulk Price Update', 'computer-repair-shop' ) .'</button>';
        $output .= '            <a href="'.admin_url('admin.php?page=wcrb_imports_exports').'" class="button secondary margin-0 margin-right-ten"><span class="dashicons dashicons-download"></span> '. __( 'Import / Export', 'computer-repair-shop' ) .'</a>';
        $output .= '            <button class="button button-primary margin-0" data-open="configuredevicelabels">'. sprintf( /* translators: %s: device label from Settings (e.g. "Model") */ __( 'Configure %s Labels', 'computer-repair-shop' ), $_device_labels['device'] ) .'</button>';
        $output .= '        </div>';
        
        $output .= '    </div>'; // End header inner grid

        // CREATE TAXONOMY / ITEM CARDS (always visible, inside the header panel)
        $output .= '<div class="crs-mgmt-grid">';

        $sections = array(
            'device_type'  => array( 'label' => $_device_labels['device_type'], 'tax' => 'device_type', 'url' => 'edit-tags.php?taxonomy=device_type&post_type=rep_devices' ),
            'device_brand' => array( 'label' => $_device_labels['device_brand'], 'tax' => 'device_brand', 'url' => 'edit-tags.php?taxonomy=device_brand&post_type=rep_devices' ),
            'device'       => array( 'label' => $_device_labels['device_plural'], 'modal' => 'add-device-modal', 'url' => 'edit.php?post_type=rep_devices' ),
            'service_type' => array( 'label' => __( 'Service Types', 'computer-repair-shop' ), 'tax' => 'service_type', 'url' => 'edit-tags.php?taxonomy=service_type&post_type=rep_services' ),
            'service'      => array( 'label' => __( 'Services', 'computer-repair-shop' ), 'modal' => 'add-service-modal', 'url' => 'edit.php?post_type=rep_services' )
        );

        foreach ( $sections as $key => $sec ) {
            $modal = isset($sec['modal']) ? $sec['modal'] : (strpos($key, 'type') !== false || strpos($key, 'brand') !== false ? 'add-taxonomy-modal' : '');
            $tax_attr = isset($sec['tax']) ? ' data-taxonomy="'.esc_attr($sec['tax']).'"' : '';
            $bulk_modal = isset($sec['modal']) ? $sec['modal'] : 'add-bulk-taxonomy-modal';

            $output .= '<div class="crs-mgmt-card">';
            $output .= '    <label>'. esc_html( $sec['label'] ) .'</label>';
            $output .= '    <div class="button-group">';
            $output .= '        <button class="button tiny success margin-0" data-open="'.$modal.'" '.$tax_attr.' data-mode="single"><span class="dashicons dashicons-plus-alt2"></span> '. __( 'Add', 'computer-repair-shop' ) .'</button>';
            $output .= '        <button class="button tiny secondary margin-0" data-open="'.$bulk_modal.'" '.$tax_attr.' data-mode="bulk"><span class="dashicons dashicons-list-view"></span> '. __( 'Bulk', 'computer-repair-shop' ) .'</button>';
            $output .= '    </div>';
            $output .= '    <a href="'.admin_url($sec['url']).'" target="_blank" class="classic-link"><span class="dashicons dashicons-external"></span> '. __( 'Manage All', 'computer-repair-shop' ) .'</a>';
            $output .= '</div>';
        }

        $output .= '</div>'; // End grid
        $output .= '</div>'; // End Header

        // PERSPECTIVE SWITCH (By Device / By Service)
        $output .= '<div class="crs-view-toggle">';
        $output .= '    <div class="button-group">';
        $output .= '        <button type="button" id="crs-view-device" class="button small margin-0 crs-view-btn active" data-view="device"><span class="dashicons dashicons-desktop"></span> '. sprintf( /* translators: %s: device label from Settings (e.g. "Model") */ __( 'By %s', 'computer-repair-shop' ), $_device_labels['device'] ) .'</button>';
        $output .= '        <button type="button" id="crs-view-service" class="button small margin-0 secondary crs-view-btn" data-view="service"><span class="dashicons dashicons-hammer"></span> '. __( 'By Service', 'computer-repair-shop' ) .'</button>';
        $output .= '    </div>';
        $output .= '</div>';

        // MASTER / DETAIL WORKSPACE
        $output .= '<div class="crs-workspace topmargin-twentyfive">';

        $output .= '<div class="crs-ws-list">';
        $output .= '  <div class="crs-ws-list-head">';
        $output .= '    <input type="text" id="crs-ws-search" class="margin-0" placeholder="'. esc_attr( sprintf( /* translators: %s: plural device label from Settings (e.g. "Models") */ __( 'Search %s...', 'computer-repair-shop' ), $_device_labels['device_plural'] ) ) .'" />';
        $output .= '    <div id="crs-ws-device-filters" class="crs-ws-filters">';
        $output .= '      <select id="crs-ws-device-type" class="margin-0">' . $WCRB_MANAGE_DEVICES->generate_device_type_options( '', '' ) . '</select>';
        $output .= '      <select id="crs-ws-device-brand" class="margin-0">' . $WCRB_MANAGE_DEVICES->generate_manufacture_options( '', '' ) . '</select>';
        $output .= '    </div>';
        $output .= '    <div id="crs-ws-service-filters" class="crs-ws-filters" style="display:none;">';
        $output .= '      <select id="crs-ws-service-type" class="margin-0"><option value="">'. esc_html__( 'All Service Types', 'computer-repair-shop' ) .'</option>';
        foreach ( $crs_service_types as $st_id => $st_name ) {
            $output .= '<option value="'. esc_attr( $st_id ) .'">'. esc_html( $st_name ) .'</option>';
        }
        $output .= '      </select>';
        $output .= '    </div>';
        $output .= '  </div>';
        $output .= '  <div id="crs-ws-list-body" class="crs-ws-list-body"><div class="crs-ws-loading"><div class="spinner is-active"></div></div></div>';
        $output .= '  <div id="crs-ws-list-pagination" class="crs-ws-list-pagination"></div>';
        $output .= '</div>';

        $output .= '<div class="crs-ws-editor">';
        $output .= '  <div id="crs-ws-editor-body" class="crs-ws-editor-body"><div class="crs-ws-empty"><span class="dashicons dashicons-list-view"></span> <span>'. esc_html__( 'Select an item from the list.', 'computer-repair-shop' ) .'</span></div></div>';
        $output .= '</div>';

        $output .= '</div>'; // End workspace

        $output .= '</div>'; // End main-container

        $output .= $this->configure_device_options_modal();
        $output .= $this->taxonomy_modals_html();
        $output .= $this->device_modals_html();
        $output .= $this->service_modals_html();
        $output .= $this->shortcode_viewer_modal_html();
        $output .= $this->bulk_price_modal_html();

        $allowedHTML = ( function_exists( 'wc_return_allowed_tags' ) ) ? wc_return_allowed_tags() : '';
        echo wp_kses( $output, $allowedHTML );
    }

    function crs_get_devices_callback() {
        check_ajax_referer( 'crs_devices_nonce', 'nonce' );
        $this->crs_require_cap( 'edit_rep_devices' );
        $paged = isset( $_POST['page'] ) ? max( 1, intval( $_POST['page'] ) ) : 1;
        $search = sanitize_text_field( $_POST['search'] ?? '' );
        $device_type = sanitize_text_field( $_POST['device_type'] ?? '' );
        $device_brand = sanitize_text_field( $_POST['device_brand'] ?? '' );
        if($device_type === 'All') $device_type = '';
        if($device_brand === 'All') $device_brand = '';

        $args = array( 'post_type' => 'rep_devices', 'post_status' => 'publish', 'posts_per_page' => 20, 'paged' => $paged, 's' => $search, 'tax_query' => array() );
        if (!empty($device_type)) { $args['tax_query'][] = array('taxonomy' => 'device_type', 'field' => 'id', 'terms' => $device_type); }
        if (!empty($device_brand)) { $args['tax_query'][] = array('taxonomy' => 'device_brand', 'field' => 'id', 'terms' => $device_brand); }

        $query = new WP_Query( $args );
        $rows = '';
        if ( $query->have_posts() ) {
            while ( $query->have_posts() ) {
                $query->the_post();
                $device_id   = get_the_ID();
                $model_name  = get_the_title();
                $type_terms  = wp_get_post_terms( $device_id, 'device_type' );
                $brand_terms = wp_get_post_terms( $device_id, 'device_brand' );
                $type_name   = ! empty( $type_terms )  ? $type_terms[0]->name : '';
                $brand_name  = ! empty( $brand_terms ) ? $brand_terms[0]->name : '';
                $meta        = array_filter( array( $type_name, $brand_name ) );

                $rows .= '<button type="button" class="crs-ws-item" data-id="' . esc_attr( $device_id ) . '">';
                $rows .= '<span class="crs-ws-item-main">';
                $rows .= '<span class="crs-ws-item-title">' . esc_html( $model_name ) . '</span>';
                if ( ! empty( $meta ) ) {
                    $rows .= '<span class="crs-ws-item-meta">' . esc_html( implode( ' · ', $meta ) ) . '</span>';
                }
                $rows .= '</span>';
                $rows .= '<span class="crs-ws-item-count">#' . esc_html( $device_id ) . '</span>';
                $rows .= '</button>';
            }
            wp_reset_postdata();
        } else {
            $rows = '<div class="crs-ws-empty">' . esc_html__( 'Nothing found.', 'computer-repair-shop' ) . '</div>';
        }
        wp_send_json_success( array( 'rows' => $rows, 'total_pages' => $query->max_num_pages ) );
    }

    // CRUD Callbacks
    function crs_save_device_model_callback() {
        check_ajax_referer( 'crs_devices_nonce', 'nonce' );
        $device_id = intval( $_POST['device_id'] ?? 0 );
        $this->crs_require_cap( 'edit_rep_device', $device_id, 'rep_devices' );
        $model = sanitize_text_field( $_POST['model'] ?? '' );
        if ( ! $device_id || empty( $model ) ) wp_send_json_error( __( 'Invalid data.', 'computer-repair-shop' ) );
        wp_update_post( array( 'ID' => $device_id, 'post_title' => $model ) );
        update_post_meta( $device_id, '_device_model', $model );
        wp_send_json_success();
    }

    function crs_delete_device_callback() {
        check_ajax_referer( 'crs_devices_nonce', 'nonce' );

        $device_id = intval( $_POST['device_id'] ?? 0 );

        // Only Admin + Store Manager hold delete_rep_devices. The post-type check
        // keeps the handler from being used to delete a page, product or order.
        $this->crs_require_cap( 'delete_rep_device', $device_id, 'rep_devices' );

        wp_delete_post( $device_id, true );
        wp_send_json_success();
    }

    function crs_get_device_repairs_callback() {
        check_ajax_referer( 'crs_devices_nonce', 'nonce' );
        $device_id = intval( $_POST['device_id'] );
        $this->crs_require_cap( 'edit_rep_devices', $device_id, 'rep_devices' );
        $type_terms = wp_get_post_terms( $device_id, 'device_type', array( 'fields' => 'ids' ) );
        $brand_terms = wp_get_post_terms( $device_id, 'device_brand', array( 'fields' => 'ids' ) );
        $price_args = array( 'device_id' => $device_id, 'device_type' => !empty($type_terms)?$type_terms[0]:'', 'device_brand' => !empty($brand_terms)?$brand_terms[0]:'' );
        
        $query = new WP_Query( array( 'post_type' => 'rep_services', 'post_status' => wcrb_staff_service_statuses(), 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
        $groups = array();
        while ( $query->have_posts() ) {
            $query->the_post();
            $sid = get_the_ID();
            $terms = wp_get_post_terms( $sid, 'service_type', array( 'fields' => 'names' ) );
            $gn = !empty($terms)?$terms[0]:__('Uncategorized', 'computer-repair-shop');
            $groups[$gn][] = array( 'id' => $sid, 'title' => get_the_title(), 'price' => wcrb_get_service_price($sid, $price_args), 'active' => wcrb_is_service_active($sid, $price_args) );
        }
        wp_reset_postdata();

        $html = '<div class="repairs-inner"><table class="wp-list-table widefat fixed striped"><thead><tr><th width="80">'.__('Active', 'computer-repair-shop').'</th><th>'.__('Service', 'computer-repair-shop').'</th><th width="170">'.__('Price', 'computer-repair-shop').'</th><th width="150">'.__('Actions', 'computer-repair-shop').'</th></tr></thead><tbody>';
        
        foreach ($groups as $name => $svcs) {
            $html .= '<tr class="service-group-header"><td colspan="4"><div class="grid-x align-middle"><div class="shrink cell"><div class="switch tiny group-service-toggle margin-0"><input class="switch-input" type="checkbox" id="gt-'.$device_id.'-'.sanitize_title($name).'"><label class="switch-paddle" for="gt-'.$device_id.'-'.sanitize_title($name).'"></label></div></div><div class="auto cell"><h4 class="margin-0" style="padding-left:10px;">'.esc_html($name).'</h4></div></div></td></tr>';
            foreach ($svcs as $s) {
                $html .= '<tr class="crs-service-row" data-service-id="'.$s['id'].'"><td><div class="switch tiny"><input class="switch-input crs-service-toggle" type="checkbox" id="s-'.$s['id'].'-'.$device_id.'" data-device-id="'.$device_id.'" data-service-id="'.$s['id'].'" '.($s['active']?'checked':'').'><label class="switch-paddle" for="s-'.$s['id'].'-'.$device_id.'"></label></div></td><td>'.esc_html($s['title']).'</td><td><input type="number" step="0.01" class="crs-price-input" value="'.esc_attr($s['price']).'" data-original-price="'.esc_attr($s['price']).'"></td><td><button class="button tiny success crs-save-service-row" data-device-id="'.$device_id.'" data-service-id="'.$s['id'].'"><span class="dashicons dashicons-yes"></span></button></td></tr>';
            }
        }
        $html .= '</tbody></table>';

        // RESTORED BUTTONS HERE
        $html .= '<div class="padding-top-ten">';
        $html .= '<button class="button small button-success margin-right-ten" data-open="add-service-modal" data-mode="single"><span class="dashicons dashicons-plus-alt2"></span> ' . __('Add Service', 'computer-repair-shop') . '</button>';
        $html .= '<button class="button small button-primary crs-save-all-services" data-device-id="'.$device_id.'">' . __('Save All Changes', 'computer-repair-shop') . '</button>';
        $html .= '</div></div>';

        wp_send_json_success( array( 'html' => $html ) );
    }

    function crs_save_service_row_callback() {
        check_ajax_referer( 'crs_devices_nonce', 'nonce' );
        $did = intval($_POST['device_id']); $sid = intval($_POST['service_id']);
        $this->crs_require_cap( 'edit_rep_devices', $did, 'rep_devices' );

        if ( ! $sid || get_post_type( $sid ) !== 'rep_services' ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Invalid request.', 'computer-repair-shop' ) ) );
        }

        update_post_meta( $sid, 'device_price_'.$did, floatval($_POST['price']) );
        update_post_meta( $sid, 'device_status_'.$did, ($_POST['active']==='true'?'active':'inactive') );
        wp_send_json_success();
    }

    // Taxonomy Term Addition
    function crs_add_taxonomy_term_callback() {
        check_ajax_referer( 'crs_add_taxonomy', 'nonce' );
        $this->crs_require_cap( 'edit_rep_devices' );
        $tax = sanitize_text_field($_POST['taxonomy']); $name = sanitize_text_field($_POST['term_name']);
        if(term_exists($name, $tax)) wp_send_json_error(sprintf( /* translators: %s: term name */ __( '"%s" already exists.', 'computer-repair-shop'), $name));
        wp_insert_term($name, $tax);
        wp_send_json_success(sprintf( /* translators: %s: term name */ __( '"%s" added.', 'computer-repair-shop'), $name));
    }

    function crs_add_bulk_taxonomy_terms_callback() {
        check_ajax_referer( 'crs_add_bulk_taxonomy', 'nonce' );
        $this->crs_require_cap( 'edit_rep_devices' );
        if(!$this->is_pro()) wp_send_json_error( __( 'Pro license required.', 'computer-repair-shop'));
        $tax = sanitize_text_field($_POST['taxonomy']);
        $names = array_filter(array_map('trim', explode("\n", $_POST['term_names'])));
        foreach($names as $n) { if(!term_exists($n, $tax)) wp_insert_term($n, $tax); }
        wp_send_json_success(sprintf( /* translators: %d: number of terms processed */ __( 'Processed %d terms.', 'computer-repair-shop'), count($names)));
    }

    // Device Addition
    function crs_add_device_callback() {
        check_ajax_referer( 'crs_devices_nonce', 'nonce' );
        $this->crs_require_cap( 'edit_rep_devices' );
        $title = sanitize_text_field($_POST['model']);
        if($this->crs_post_title_exists($title, 'rep_devices')) wp_send_json_error(sprintf( /* translators: %s: device name */ __( '%s exists.', 'computer-repair-shop'), $title));
        $pid = wp_insert_post(array('post_title'=>$title, 'post_type'=>'rep_devices', 'post_status'=>'publish'));
        wp_set_object_terms($pid, array(intval($_POST['type_id'])), 'device_type');
        wp_set_object_terms($pid, array(intval($_POST['brand_id'])), 'device_brand');
        wp_send_json_success(sprintf( /* translators: %s: device name */ __( '%s added.', 'computer-repair-shop'), $title));
    }

    function crs_add_bulk_devices_callback() {
        check_ajax_referer( 'crs_devices_nonce', 'nonce' );
        $this->crs_require_cap( 'edit_rep_devices' );
        if(!$this->is_pro()) wp_send_json_error( __( 'Pro license required.', 'computer-repair-shop'));
        $models = array_filter(array_map('trim', explode("\n", $_POST['models'])));
        $count = 0;
        foreach($models as $m) {
            if($this->crs_post_title_exists($m, 'rep_devices')) continue;
            $pid = wp_insert_post(array('post_title'=>$m, 'post_type'=>'rep_devices', 'post_status'=>'publish'));
            wp_set_object_terms($pid, array(intval($_POST['type_id'])), 'device_type');
            wp_set_object_terms($pid, array(intval($_POST['brand_id'])), 'device_brand');
            $count++;
        }
        wp_send_json_success(sprintf( /* translators: %d: number of devices added */ __( 'Added %d devices.', 'computer-repair-shop'), $count));
    }

    // Service Addition
    function crs_add_service_callback() {
        check_ajax_referer( 'crs_devices_nonce', 'nonce' );
        $this->crs_require_cap( 'edit_rep_devices' );
        $title = sanitize_text_field($_POST['title']);
        if($this->crs_post_title_exists($title, 'rep_services')) wp_send_json_error(sprintf( /* translators: %s: service name */ __( '%s exists.', 'computer-repair-shop'), $title));
        $pid = wp_insert_post(array('post_title'=>$title, 'post_type'=>'rep_services', 'post_status'=>'publish'));
        wp_set_object_terms($pid, array(intval($_POST['type_id'])), 'service_type');
        wp_send_json_success(sprintf( /* translators: %s: service name */ __( '%s added.', 'computer-repair-shop'), $title));
    }

    function crs_add_bulk_services_callback() {
        check_ajax_referer( 'crs_devices_nonce', 'nonce' );
        $this->crs_require_cap( 'edit_rep_devices' );
        if(!$this->is_pro()) wp_send_json_error( __( 'Pro license required.', 'computer-repair-shop'));
        $services = array_filter(array_map('trim', explode("\n", $_POST['services'])));
        $count = 0;
        foreach($services as $s) {
            if($this->crs_post_title_exists($s, 'rep_services')) continue;
            $pid = wp_insert_post(array('post_title'=>$s, 'post_type'=>'rep_services', 'post_status'=>'publish'));
            wp_set_object_terms($pid, array(intval($_POST['type_id'])), 'service_type');
            $count++;
        }
        wp_send_json_success(sprintf( /* translators: %d: number of services added */ __( 'Added %d services.', 'computer-repair-shop'), $count));
    }

    /**
     * Get all brands that have at least one device of the given type.
     *
     * @param int|string $device_type Type term id.
     * @return array term_id => name
     */
    private function crs_get_brands_for_type( $device_type ) {
        $brands = array();

        if ( ! empty( $device_type ) ) {
            $type_devices = get_posts( array(
                'post_type'      => 'rep_devices',
                'post_status'    => 'publish',
                'posts_per_page' => -1,
                'fields'         => 'ids',
                'tax_query'      => array(
                    array( 'taxonomy' => 'device_type', 'field' => 'id', 'terms' => intval( $device_type ) ),
                ),
            ) );

            $brand_ids = array();
            foreach ( $type_devices as $td_id ) {
                foreach ( (array) wp_get_post_terms( $td_id, 'device_brand', array( 'fields' => 'ids' ) ) as $bid ) {
                    $brand_ids[ $bid ] = $bid;
                }
            }

            foreach ( $brand_ids as $bid ) {
                $term = get_term( $bid, 'device_brand' );
                if ( $term && ! is_wp_error( $term ) ) {
                    $brands[ $bid ] = $term->name;
                }
            }
            asort( $brands );
        } else {
            $all = get_terms( array( 'taxonomy' => 'device_brand', 'hide_empty' => true ) );
            if ( ! is_wp_error( $all ) ) {
                foreach ( $all as $term ) {
                    $brands[ $term->term_id ] = $term->name;
                }
            }
        }

        return $brands;
    }

    function crs_get_services_callback() {
        check_ajax_referer( 'crs_devices_nonce', 'nonce' );
        $this->crs_require_cap( 'edit_rep_devices' );

        $paged        = isset( $_POST['page'] ) ? max( 1, intval( $_POST['page'] ) ) : 1;
        $search       = isset( $_POST['search'] ) ? sanitize_text_field( $_POST['search'] ) : '';
        $service_type = isset( $_POST['service_type'] ) ? sanitize_text_field( $_POST['service_type'] ) : '';

        $args = array(
            'post_type'      => 'rep_services',
            // Staff screen: draft services are priced here too.
            'post_status'    => wcrb_staff_service_statuses(),
            'posts_per_page' => 20,
            'paged'          => $paged,
            's'              => $search,
            'orderby'        => 'title',
            'order'          => 'ASC',
            'tax_query'      => array(),
        );
        if ( ! empty( $service_type ) ) {
            $args['tax_query'][] = array( 'taxonomy' => 'service_type', 'field' => 'id', 'terms' => intval( $service_type ) );
        }

        $query = new WP_Query( $args );
        $rows  = '';

        if ( $query->have_posts() ) {
            while ( $query->have_posts() ) {
                $query->the_post();
                $sid        = get_the_ID();
                $type_terms = wp_get_post_terms( $sid, 'service_type' );
                $type_name  = ! empty( $type_terms ) ? $type_terms[0]->name : '';
                $base_raw   = get_post_meta( $sid, '_cost', true );
                $base_raw   = ( $base_raw === '' || $base_raw === false ) ? '' : $base_raw;

                $rows .= '<div class="crs-ws-item crs-ws-item-service" data-id="' . esc_attr( $sid ) . '">';
                $rows .= '<span class="crs-ws-item-main" data-select="1">';
                $rows .= '<span class="crs-ws-item-title">' . esc_html( get_the_title() ) . '</span>';
                if ( 'publish' !== get_post_status() ) {
                    $status_object = get_post_status_object( get_post_status() );
                    $rows .= '<span class="crs-ws-item-meta">' . esc_html( $status_object ? $status_object->label : get_post_status() ) . '</span>';
                }
                if ( $type_name !== '' ) {
                    $rows .= '<span class="crs-ws-item-meta">' . esc_html( $type_name ) . '</span>';
                }
                $rows .= '</span>';
                $rows .= '<span class="crs-ws-item-base" title="' . esc_attr__( 'Base price', 'computer-repair-shop' ) . '">';
                $rows .= '<input type="number" step="any" class="crs-ws-base-price" value="' . esc_attr( $base_raw ) . '" />';
                $rows .= '<button type="button" class="button tiny margin-0 crs-ws-save-base" data-service-id="' . esc_attr( $sid ) . '"><span class="dashicons dashicons-yes"></span></button>';
                $rows .= '</span>';
                $rows .= '</div>';
            }
            wp_reset_postdata();
        } else {
            $rows = '<div class="crs-ws-empty">' . esc_html__( 'Nothing found.', 'computer-repair-shop' ) . '</div>';
        }

        wp_send_json_success( array( 'rows' => $rows, 'total_pages' => $query->max_num_pages ) );
    }

    /**
     * Resolve the effective price for a service at type/brand/device scope.
     * Precedence: device > brand > type > base.
     *
     * @param int    $service_id Service post id.
     * @param int    $type_id    Device type term id (0 = none).
     * @param int    $brand_id   Device brand term id (0 = none).
     * @param int    $device_id  Device post id (0 = none).
     * @param string $base_price Service base price.
     * @return array
     */
    private function crs_resolve_node( $service_id, $type_id, $brand_id, $device_id, $base_price ) {
        $type_status  = ( $type_id ) ? get_post_meta( $service_id, 'type_status_' . $type_id, true ) : '';
        $brand_status = $this->crs_get_brand_meta( $service_id, $type_id, $brand_id, 'status' );
        $dev_status   = ( $device_id ) ? get_post_meta( $service_id, 'device_status_' . $device_id, true ) : '';

        // Most-specific explicit value wins (device > type+brand > brand > type > active).
        if ( $device_id && $dev_status !== '' && $dev_status !== false ) {
            $active = ( $dev_status !== 'inactive' );
        } elseif ( $brand_id && $brand_status !== '' && $brand_status !== false ) {
            $active = ( $brand_status !== 'inactive' );
        } elseif ( $type_id && $type_status !== '' && $type_status !== false ) {
            $active = ( $type_status !== 'inactive' );
        } else {
            $active = true;
        }

        $price       = $base_price;
        $type_price  = ( $type_id ) ? get_post_meta( $service_id, 'type_price_' . $type_id, true ) : '';
        $brand_price = $this->crs_get_brand_meta( $service_id, $type_id, $brand_id, 'price' );
        $dev_price   = ( $device_id ) ? get_post_meta( $service_id, 'device_price_' . $device_id, true ) : '';

        if ( $type_price !== '' && $type_price !== false ) {
            $price = $type_price;
        }
        if ( $brand_price !== '' && $brand_price !== false ) {
            $price = $brand_price;
        }
        if ( $dev_price !== '' && $dev_price !== false ) {
            $price = $dev_price;
        }

        return array( 'price' => $price, 'active' => $active );
    }

    /**
     * Read a brand override scoped to its parent type, falling back to the
     * legacy global brand key.
     *
     * @param int    $service_id Service post id.
     * @param int    $type_id    Parent device type term id (0 = no type).
     * @param int    $brand_id   Device brand term id.
     * @param string $which      'status' | 'price'.
     * @return mixed
     */
    private function crs_get_brand_meta( $service_id, $type_id, $brand_id, $which ) {
        if ( ! $brand_id ) {
            return '';
        }

        $brand_id = intval( $brand_id );
        $type_id  = intval( $type_id );
        $prefix   = ( 'price' === $which ) ? 'brand_price_' : 'brand_status_';

        $scoped = get_post_meta( $service_id, $prefix . $type_id . '_' . $brand_id, true );
        if ( $scoped !== '' && $scoped !== false ) {
            return $scoped;
        }

        return get_post_meta( $service_id, $prefix . $brand_id, true );
    }

    /**
     * Render a single cascade node (type / brand / device / service / service_type).
     *
     * @param array $args Node arguments.
     * @return string
     */
    private function crs_render_node( $args ) {
        $args = wp_parse_args( $args, array(
            'scope'      => '',
            'target'     => '',
            'name'       => '',
            'price'      => '',
            'checked'    => false,
            'inherited'  => true,
            'children'   => '',
            'level'      => 0,
            'disabled'   => false,
            'show_price' => true,
            'show_clear' => true,
            'show_badge' => true,
            'is_pro'     => false,
            'pro_url'    => '',
            'service_id' => '',
            'lazy'       => false,
            'parent_type'=> '',
        ) );

        $has_children = ( $args['children'] !== '' || $args['lazy'] );

        $classes = 'crs-node crs-node-' . $args['scope'];
        if ( $args['disabled'] ) {
            $classes .= ' is-disabled';
        }
        if ( $has_children ) {
            $classes .= ' has-children';
        }

        $service_attr = ( $args['service_id'] !== '' ) ? ' data-service-id="' . esc_attr( $args['service_id'] ) . '"' : '';
        $lazy_attr    = $args['lazy'] ? ' data-lazy="1"' : '';
        $level_attr   = ' data-level="' . intval( $args['level'] ) . '"';
        $parent_attr  = ( $args['parent_type'] !== '' ) ? ' data-parent-type="' . esc_attr( $args['parent_type'] ) . '"' : '';
        $expanded     = ! $args['lazy'];

        $html  = '<div class="' . esc_attr( $classes ) . '" data-scope="' . esc_attr( $args['scope'] ) . '" data-target="' . esc_attr( $args['target'] ) . '"' . $service_attr . $lazy_attr . $level_attr . $parent_attr . ' style="--crs-lvl:' . intval( $args['level'] ) . '">';
        $html .= '<div class="crs-node-head">';

        if ( $has_children ) {
            $html .= '<button type="button" class="crs-node-toggle" aria-expanded="' . ( $expanded ? 'true' : 'false' ) . '"><span class="dashicons ' . ( $expanded ? 'dashicons-arrow-down-alt2' : 'dashicons-arrow-right-alt2' ) . '"></span></button>';
        } else {
            $html .= '<span class="crs-node-toggle is-leaf"></span>';
        }

        $html .= '<label class="crs-switch"><input type="checkbox" class="crs-node-active"' . ( $args['checked'] ? ' checked' : '' ) . '></label>';
        $html .= '<span class="crs-node-name">' . esc_html( $args['name'] ) . '</span>';

        if ( $args['show_price'] ) {
            $html .= '<input type="number" step="any" class="crs-node-price" value="' . esc_attr( $args['price'] ) . '" placeholder="' . esc_attr__( 'Inherit', 'computer-repair-shop' ) . '" />';
        }

        if ( $args['show_badge'] ) {
            $html .= '<span class="crs-node-badge' . ( $args['inherited'] ? '' : ' is-set' ) . '">' . ( $args['inherited'] ? esc_html__( 'inherited', 'computer-repair-shop' ) : esc_html__( 'set', 'computer-repair-shop' ) ) . '</span>';
        }

        $html .= '<button type="button" class="crs-node-save" title="' . esc_attr__( 'Save', 'computer-repair-shop' ) . '"><span class="dashicons dashicons-saved"></span></button>';

        if ( $args['show_clear'] ) {
            $html .= '<button type="button" class="crs-node-clear" title="' . esc_attr__( 'Clear override', 'computer-repair-shop' ) . '"><span class="dashicons dashicons-undo"></span></button>';
        }

        $html .= '</div>';

        if ( $args['lazy'] ) {
            $html .= '<div class="crs-node-children" style="display:none;"><div class="crs-ws-loading"><div class="spinner is-active"></div></div></div>';
        } elseif ( $args['children'] !== '' ) {
            $html .= '<div class="crs-node-children">' . $args['children'] . '</div>';
        }

        $html .= '</div>';
        return $html;
    }

    /**
     * Render a device node for the By Service tree.
     */
    private function crs_render_device_node( $service_id, $dev, $tid, $bid, $base_price, $level = 2 ) {
        if ( empty( $dev['id'] ) ) {
            return '';
        }
        $did             = $dev['id'];
        $dev_price_meta  = get_post_meta( $service_id, 'device_price_' . $did, true );
        $dev_status_meta = get_post_meta( $service_id, 'device_status_' . $did, true );
        $inherited       = ( ( $dev_price_meta === '' || $dev_price_meta === false ) && ( $dev_status_meta === '' || $dev_status_meta === false ) );
        $resolved        = $this->crs_resolve_node( $service_id, $tid, $bid, $did, $base_price );

        return $this->crs_render_node( array(
            'scope'      => 'device',
            'target'     => $did,
            'service_id' => $service_id,
            'name'       => $dev['title'],
            'price'      => $resolved['price'],
            'checked'    => $resolved['active'],
            'inherited'  => $inherited,
            'level'      => $level,
        ) );
    }

    /**
     * Render a brand node for the By Service tree. When $lazy is true the
     * device children are loaded on demand instead of being pre-rendered.
     */
    private function crs_render_brand_node( $service_id, $bid, $devices, $tid, $base_price, $level = 1, $lazy = false, $name_override = '' ) {
        if ( $bid ) {
            $brand_term = get_term( $bid, 'device_brand' );
            $brand_name = ( $brand_term && ! is_wp_error( $brand_term ) ) ? $brand_term->name : __( 'Brand', 'computer-repair-shop' );
        } else {
            $brand_name = __( 'No Brand', 'computer-repair-shop' );
        }
        if ( $name_override !== '' ) {
            $brand_name = $name_override;
        }

        $brand_price_meta = $this->crs_get_brand_meta( $service_id, $tid, $bid, 'price' );
        $brand_status     = $this->crs_get_brand_meta( $service_id, $tid, $bid, 'status' );
        $type_price_meta  = ( $tid ) ? get_post_meta( $service_id, 'type_price_' . $tid, true ) : '';
        $type_status      = ( $tid ) ? get_post_meta( $service_id, 'type_status_' . $tid, true ) : '';

        $inherited = ( ( $brand_price_meta === '' || $brand_price_meta === false ) && ( $brand_status === '' || $brand_status === false ) );

        $price = $base_price;
        if ( $type_price_meta !== '' && $type_price_meta !== false ) {
            $price = $type_price_meta;
        }
        if ( $brand_price_meta !== '' && $brand_price_meta !== false ) {
            $price = $brand_price_meta;
        }

        if ( $brand_status !== '' && $brand_status !== false ) {
            $active = ( $brand_status !== 'inactive' );
        } elseif ( $type_status !== '' && $type_status !== false ) {
            $active = ( $type_status !== 'inactive' );
        } else {
            $active = true;
        }

        $children = '';
        if ( ! $lazy ) {
            foreach ( $devices as $dev ) {
                $children .= $this->crs_render_device_node( $service_id, $dev, $tid, $bid, $base_price, $level + 1 );
            }
        }

        return $this->crs_render_node( array(
            'scope'       => 'brand',
            'target'      => $bid,
            'service_id'  => $service_id,
            'name'        => $brand_name,
            'price'       => $price,
            'checked'     => $active,
            'inherited'   => $inherited,
            'children'    => $children,
            'level'       => $level,
            'lazy'        => $lazy,
            'parent_type' => $tid,
            'show_clear'  => (bool) $bid,
        ) );
    }

    /**
     * By Service: nested Type -> Brand -> Device cascade for a service.
     */
    function crs_get_service_scope_tree_callback() {
        check_ajax_referer( 'crs_devices_nonce', 'nonce' );
        $this->crs_require_cap( 'edit_rep_devices' );

        $service_id  = isset( $_POST['service_id'] ) ? intval( $_POST['service_id'] ) : 0;
        $type_filter = isset( $_POST['device_type'] ) ? sanitize_text_field( $_POST['device_type'] ) : '';

        if ( ! $service_id || get_post_type( $service_id ) !== 'rep_services' ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Service not found.', 'computer-repair-shop' ) ) );
        }

        $base_price = get_post_meta( $service_id, '_cost', true );
        $base_price = ( $base_price === '' || $base_price === false ) ? '' : $base_price;

        // Editor header.
        $header  = '<div class="crs-editor-head">';
        $header .= '<div class="crs-editor-title"><h3>' . esc_html( get_the_title( $service_id ) ) . '</h3>';
        $header .= '<small>' . esc_html__( 'Pricing by device scope', 'computer-repair-shop' ) . '</small></div>';
        $header .= '<a class="button tiny secondary margin-0" href="' . esc_url( admin_url( 'post.php?post=' . $service_id . '&action=edit' ) ) . '" target="_blank">' . esc_html__( 'Edit service', 'computer-repair-shop' ) . '</a>';
        $header .= '</div>';

        // Default (base price) node.
        $default_html  = '<div class="crs-node crs-node-default" data-scope="service" data-target="' . esc_attr( $service_id ) . '" data-service-id="' . esc_attr( $service_id ) . '">';
        $default_html .= '<div class="crs-node-head">';
        $default_html .= '<span class="crs-node-toggle is-leaf"></span>';
        $default_html .= '<span class="crs-node-name">' . esc_html__( 'Base price (used unless overridden below)', 'computer-repair-shop' ) . '</span>';
        $default_html .= '<input type="number" step="any" class="crs-node-price" value="' . esc_attr( $base_price ) . '" />';
        $default_html .= '<button type="button" class="crs-node-save"><span class="dashicons dashicons-saved"></span></button>';
        $default_html .= '</div></div>';

        $tree_html = '';

        $types = get_terms( array( 'taxonomy' => 'device_type', 'hide_empty' => false ) );
        if ( ! is_wp_error( $types ) ) {
            foreach ( $types as $type_term ) {
                if ( $type_filter !== '' && intval( $type_filter ) !== intval( $type_term->term_id ) ) {
                    continue;
                }

                $type_price_meta = get_post_meta( $service_id, 'type_price_' . $type_term->term_id, true );
                $type_status     = get_post_meta( $service_id, 'type_status_' . $type_term->term_id, true );
                $type_inherited  = ( ( $type_price_meta === '' || $type_price_meta === false ) && ( $type_status === '' || $type_status === false ) );
                $type_price      = ( $type_price_meta !== '' && $type_price_meta !== false ) ? $type_price_meta : $base_price;
                $type_active     = ( $type_status === 'inactive' ) ? false : true;

                $tree_html .= $this->crs_render_node( array(
                    'scope'      => 'type',
                    'target'     => $type_term->term_id,
                    'service_id' => $service_id,
                    'name'       => $type_term->name,
                    'price'      => $type_price,
                    'checked'    => $type_active,
                    'inherited'  => $type_inherited,
                    'level'      => 0,
                    'lazy'       => true,
                ) );
            }
        }

        // Devices that have no device type assigned.
        if ( $type_filter === '' && $this->crs_has_devices_without_type() ) {
            $tree_html .= $this->crs_render_other_node();
        }

        if ( $tree_html === '' ) {
            $tree_html = '<div class="crs-ws-empty">' . esc_html__( 'No devices found. Add some devices first.', 'computer-repair-shop' ) . '</div>';
        }

        $footer  = '<div class="crs-editor-foot">';
        $footer .= '<button type="button" class="button small primary margin-0 crs-editor-save-all"><span class="dashicons dashicons-saved"></span> ' . esc_html__( 'Save all changes', 'computer-repair-shop' ) . '</button>';
        $footer .= '<span class="crs-editor-msg"></span>';
        $footer .= '<span class="crs-editor-unsaved"></span>';
        $footer .= '</div>';

        $html = $header . '<div class="crs-tree" data-view="service" data-service-id="' . esc_attr( $service_id ) . '">' . $default_html . $tree_html . '</div>' . $footer;

        wp_send_json_success( array( 'html' => $html ) );
    }

    /**
     * Whether any device exists without a device_type term.
     *
     * @return bool
     */
    private function crs_has_devices_without_type() {
        $query = new WP_Query( array(
            'post_type'      => 'rep_devices',
            'post_status'    => 'publish',
            'posts_per_page' => 1,
            'fields'         => 'ids',
            'no_found_rows'  => true,
            'tax_query'      => array( array( 'taxonomy' => 'device_type', 'operator' => 'NOT EXISTS' ) ),
        ) );
        return ! empty( $query->posts );
    }

    /**
     * Render the "Other" node for devices without a device type (lazy).
     *
     * @return string
     */
    private function crs_render_other_node() {
        $html  = '<div class="crs-node crs-node-type crs-node-other" data-scope="type" data-target="0" data-no-type="1" data-level="0" data-lazy="1" style="--crs-lvl:0">';
        $html .= '<div class="crs-node-head">';
        $html .= '<button type="button" class="crs-node-toggle" aria-expanded="false"><span class="dashicons dashicons-arrow-right-alt2"></span></button>';
        $html .= '<span class="crs-node-name">' . esc_html__( 'Other', 'computer-repair-shop' ) . '</span>';
        $html .= '</div>';
        $html .= '<div class="crs-node-children" style="display:none;"><div class="crs-ws-loading"><div class="spinner is-active"></div></div></div>';
        $html .= '</div>';
        return $html;
    }

    /**
     * Build a device tax query. Pass null for a dimension to skip it.
     *
     * @param int|null $type_id  Device type term id (0 = no type).
     * @param int|null $brand_id Device brand term id (0 = no brand).
     * @return array
     */
    private function crs_build_device_tax_query( $type_id, $brand_id ) {
        $tax_query = array();
        if ( null !== $type_id ) {
            if ( intval( $type_id ) ) {
                $tax_query[] = array( 'taxonomy' => 'device_type', 'field' => 'id', 'terms' => intval( $type_id ) );
            } else {
                $tax_query[] = array( 'taxonomy' => 'device_type', 'operator' => 'NOT EXISTS' );
            }
        }
        if ( null !== $brand_id ) {
            if ( intval( $brand_id ) ) {
                $tax_query[] = array( 'taxonomy' => 'device_brand', 'field' => 'id', 'terms' => intval( $brand_id ) );
            } else {
                $tax_query[] = array( 'taxonomy' => 'device_brand', 'operator' => 'NOT EXISTS' );
            }
        }
        return $tax_query;
    }

    /**
     * Get all device ids matching a type / brand scope.
     *
     * @param int|null $type_id  Device type term id (0 = no type, null = any).
     * @param int|null $brand_id Device brand term id (0 = no brand, null = any).
     * @return int[]
     */
    private function crs_get_device_ids_for_scope( $type_id, $brand_id ) {
        $query = new WP_Query( array(
            'post_type'      => 'rep_devices',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'no_found_rows'  => true,
            'tax_query'      => $this->crs_build_device_tax_query( $type_id, $brand_id ),
        ) );
        return array_map( 'intval', $query->posts );
    }

    /**
     * Render brand nodes (lazy) that contain devices of the given type.
     *
     * @param int    $service_id  Service post id.
     * @param int    $type_id     Device type term id (0 = no type).
     * @param string $base_price  Service base price.
     * @param int    $child_level Level to render the brand nodes at.
     * @return string
     */
    private function crs_render_brands_for_type( $service_id, $type_id, $base_price, $child_level ) {
        $device_ids = $this->crs_get_device_ids_for_scope( $type_id, null );
        if ( empty( $device_ids ) ) {
            return '<div class="crs-ws-empty">' . esc_html__( 'No devices found.', 'computer-repair-shop' ) . '</div>';
        }
        update_object_term_cache( $device_ids, 'rep_devices' );

        $brand_ids     = array();
        $has_brandless = false;
        foreach ( $device_ids as $did ) {
            $terms = wp_get_post_terms( $did, 'device_brand', array( 'fields' => 'ids' ) );
            if ( empty( $terms ) ) {
                $has_brandless = true;
            } else {
                $brand_ids[ intval( $terms[0] ) ] = intval( $terms[0] );
            }
        }
        asort( $brand_ids );

        $html = '';
        foreach ( $brand_ids as $bid ) {
            $html .= $this->crs_render_brand_node( $service_id, $bid, array(), $type_id, $base_price, $child_level, true );
        }
        if ( $has_brandless ) {
            $html .= $this->crs_render_brand_node( $service_id, 0, array(), $type_id, $base_price, $child_level, true, __( 'No Brand', 'computer-repair-shop' ) );
        }

        return $html;
    }

    /**
     * Lazy-load children for a By Service tree node.
     * parent=type  -> brand nodes.
     * parent=brand -> paginated device nodes.
     */
    function crs_get_scope_children_callback() {
        check_ajax_referer( 'crs_devices_nonce', 'nonce' );
        $this->crs_require_cap( 'edit_rep_devices' );

        $service_id   = isset( $_POST['service_id'] ) ? intval( $_POST['service_id'] ) : 0;
        $parent       = isset( $_POST['parent'] ) ? sanitize_text_field( $_POST['parent'] ) : '';
        $type_id      = isset( $_POST['type_id'] ) ? intval( $_POST['type_id'] ) : 0;
        $brand_id     = isset( $_POST['brand_id'] ) ? intval( $_POST['brand_id'] ) : 0;
        $page         = isset( $_POST['page'] ) ? max( 1, intval( $_POST['page'] ) ) : 1;
        $parent_level = isset( $_POST['parent_level'] ) ? intval( $_POST['parent_level'] ) : 0;

        if ( ! $service_id || get_post_type( $service_id ) !== 'rep_services' ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Service not found.', 'computer-repair-shop' ) ) );
        }

        $base_price  = get_post_meta( $service_id, '_cost', true );
        $base_price  = ( $base_price === '' || $base_price === false ) ? '' : $base_price;
        $child_level = $parent_level + 1;

        if ( 'type' === $parent ) {
            $html = $this->crs_render_brands_for_type( $service_id, $type_id, $base_price, $child_level );
            wp_send_json_success( array( 'html' => $html, 'has_more' => false ) );
        }

        if ( 'brand' === $parent ) {
            $per_page = 25;
            $query    = new WP_Query( array(
                'post_type'      => 'rep_devices',
                'post_status'    => 'publish',
                'posts_per_page' => $per_page,
                'paged'          => $page,
                'orderby'        => 'title',
                'order'          => 'ASC',
                'tax_query'      => $this->crs_build_device_tax_query( $type_id, $brand_id ),
            ) );

            $html = '';
            foreach ( $query->posts as $device ) {
                $html .= $this->crs_render_device_node( $service_id, array( 'id' => $device->ID, 'title' => $device->post_title ), $type_id, $brand_id, $base_price, $child_level );
            }
            if ( $html === '' ) {
                $html = '<div class="crs-ws-empty">' . esc_html__( 'No devices found.', 'computer-repair-shop' ) . '</div>';
            }

            wp_send_json_success( array(
                'html'     => $html,
                'page'     => $page,
                'has_more' => ( $page < intval( $query->max_num_pages ) ),
                'max_pages'=> intval( $query->max_num_pages ),
            ) );
        }

        wp_send_json_error( array( 'message' => esc_html__( 'Invalid request.', 'computer-repair-shop' ) ) );
    }

    /**
     * By Device: Service Type -> Service cascade for a device.
     */
    function crs_get_device_service_tree_callback() {
        check_ajax_referer( 'crs_devices_nonce', 'nonce' );
        $this->crs_require_cap( 'edit_rep_devices' );

        $device_id    = isset( $_POST['device_id'] ) ? intval( $_POST['device_id'] ) : 0;
        $service_type = isset( $_POST['service_type'] ) ? sanitize_text_field( $_POST['service_type'] ) : '';

        if ( ! $device_id || get_post_type( $device_id ) !== 'rep_devices' ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Device not found.', 'computer-repair-shop' ) ) );
        }

        $type_ids  = wp_get_post_terms( $device_id, 'device_type', array( 'fields' => 'ids' ) );
        $brand_ids = wp_get_post_terms( $device_id, 'device_brand', array( 'fields' => 'ids' ) );
        $tid       = ! empty( $type_ids ) ? intval( $type_ids[0] ) : 0;
        $bid       = ! empty( $brand_ids ) ? intval( $brand_ids[0] ) : 0;

        $args = array( 'post_type' => 'rep_services', 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC', 'tax_query' => array() );
        if ( $service_type !== '' ) {
            $args['tax_query'][] = array( 'taxonomy' => 'service_type', 'field' => 'id', 'terms' => intval( $service_type ) );
        }
        $services = get_posts( $args );

        $groups = array();
        foreach ( $services as $svc ) {
            $sid      = $svc->ID;
            $st_terms = wp_get_post_terms( $sid, 'service_type', array( 'fields' => 'ids' ) );
            $st_id    = ! empty( $st_terms ) ? intval( $st_terms[0] ) : 0;
            if ( ! isset( $groups[ $st_id ] ) ) {
                $term              = ( $st_id ) ? get_term( $st_id, 'service_type' ) : null;
                $groups[ $st_id ]  = array(
                    'name'     => ( $term && ! is_wp_error( $term ) ) ? $term->name : __( 'Uncategorized', 'computer-repair-shop' ),
                    'services' => array(),
                );
            }
            $groups[ $st_id ]['services'][] = $svc;
        }

        $device_title  = get_the_title( $device_id );
        $type_names    = wp_get_post_terms( $device_id, 'device_type', array( 'fields' => 'names' ) );
        $brand_names   = wp_get_post_terms( $device_id, 'device_brand', array( 'fields' => 'names' ) );
        $type_ids2     = wp_get_post_terms( $device_id, 'device_type', array( 'fields' => 'ids' ) );
        $brand_ids2    = wp_get_post_terms( $device_id, 'device_brand', array( 'fields' => 'ids' ) );
        $device_meta   = array_filter( array( ! empty( $type_names ) ? $type_names[0] : '', ! empty( $brand_names ) ? $brand_names[0] : '' ) );

        $header  = '<div class="crs-editor-head">';
        $header .= '<div class="crs-editor-title"><h3>' . esc_html( $device_title ) . '</h3>';
        if ( ! empty( $device_meta ) ) {
            $header .= '<small>' . esc_html( implode( ' · ', $device_meta ) ) . '</small>';
        }
        $header .= '</div>';
        $header .= '<div class="crs-editor-actions">';
        $header .= '<button type="button" class="button tiny secondary margin-0 crs-open-shortcode-modal" '
            . 'data-id="' . esc_attr( $device_id ) . '" data-name="' . esc_attr( $device_title ) . '" '
            . 'data-type-id="' . esc_attr( ! empty( $type_ids2 ) ? $type_ids2[0] : '' ) . '" data-type-name="' . esc_attr( ! empty( $type_names ) ? $type_names[0] : '' ) . '" '
            . 'data-brand-id="' . esc_attr( ! empty( $brand_ids2 ) ? $brand_ids2[0] : '' ) . '" data-brand-name="' . esc_attr( ! empty( $brand_names ) ? $brand_names[0] : '' ) . '">'
            . '<span class="dashicons dashicons-editor-code"></span> ' . esc_html__( 'Shortcodes', 'computer-repair-shop' ) . '</button>';
        $header .= '<a class="button tiny secondary margin-0" href="' . esc_url( admin_url( 'post.php?post=' . $device_id . '&action=edit' ) ) . '" target="_blank"><span class="dashicons dashicons-edit"></span></a>';
        if ( current_user_can( 'delete_post', $device_id ) ) {
            $header .= '<button type="button" class="button tiny alert margin-0 crs-delete-device" data-id="' . esc_attr( $device_id ) . '"><span class="dashicons dashicons-trash"></span></button>';
        }
        $header .= '</div>';
        $header .= '</div>';

        $tree_html = '';
        foreach ( $groups as $st_id => $group ) {
            $all_inactive = true;
            $leaves       = '';

            foreach ( $group['services'] as $svc ) {
                $sid             = $svc->ID;
                $dev_status      = get_post_meta( $sid, 'device_status_' . $device_id, true );
                $dev_price_meta  = get_post_meta( $sid, 'device_price_' . $device_id, true );
                if ( $dev_status !== 'inactive' ) {
                    $all_inactive = false;
                }

                $base_price = get_post_meta( $sid, '_cost', true );
                $resolved   = $this->crs_resolve_node( $sid, $tid, $bid, $device_id, $base_price );
                $inherited  = ( $dev_price_meta === '' && $dev_status === '' );

                $leaves .= $this->crs_render_node( array(
                    'scope'      => 'device',
                    'target'     => $device_id,
                    'service_id' => $sid,
                    'name'       => $svc->post_title,
                    'price'      => $resolved['price'],
                    'checked'    => $resolved['active'],
                    'inherited'  => $inherited,
                    'level'      => 1,
                ) );
            }

            $tree_html .= $this->crs_render_node( array(
                'scope'      => 'service_type',
                'target'     => $st_id,
                'name'       => $group['name'],
                'checked'    => ! $all_inactive,
                'inherited'  => true,
                'children'   => $leaves,
                'level'      => 0,
                'show_price' => false,
                'show_clear' => false,
                'show_badge' => false,
            ) );
        }

        if ( $tree_html === '' ) {
            $tree_html = '<div class="crs-ws-empty">' . esc_html__( 'No services found. Add some services first.', 'computer-repair-shop' ) . '</div>';
        }

        $footer  = '<div class="crs-editor-foot">';
        $footer .= '<button type="button" class="button small primary margin-0 crs-editor-save-all"><span class="dashicons dashicons-saved"></span> ' . esc_html__( 'Save all changes', 'computer-repair-shop' ) . '</button>';
        $footer .= '<span class="crs-editor-msg"></span>';
        $footer .= '<span class="crs-editor-unsaved"></span>';
        $footer .= '</div>';

        $html = $header . '<div class="crs-tree" data-view="device" data-device-id="' . esc_attr( $device_id ) . '">' . $tree_html . '</div>' . $footer;

        wp_send_json_success( array( 'html' => $html ) );
    }

    /**
     * Delete a set of meta keys from a post in one query.
     *
     * @param int   $service_id Post id.
     * @param array $keys       Meta keys to delete.
     */
    private function crs_delete_meta_keys( $service_id, $keys ) {
        global $wpdb;

        $keys = array_values( array_unique( array_filter( $keys ) ) );
        if ( empty( $keys ) ) {
            return;
        }

        foreach ( array_chunk( $keys, 500 ) as $chunk ) {
            $placeholders = implode( ',', array_fill( 0, count( $chunk ), '%s' ) );
            $params       = array_merge( array( intval( $service_id ) ), $chunk );
            $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key IN ($placeholders)", $params ) );
        }

        clean_post_cache( $service_id );
    }

    /**
     * Clear descendant status overrides so they inherit the parent state.
     * Price overrides are intentionally left intact.
     *
     * @param int    $service_id Service post id.
     * @param string $scope      'type' or 'brand'.
     * @param int    $target     Term id the override was set on.
     */
    /**
     * Force a type's status onto all of its brands and devices.
     *
     * @param int    $service_id Service post id.
     * @param int    $type_id    Device type term id.
     * @param string $status     'active' | 'inactive'.
     * @param array  $exclude    Meta keys explicitly set in the same request.
     */
    private function crs_force_type_status( $service_id, $type_id, $status, $exclude = array() ) {
        $type_id = intval( $type_id );
        if ( ! $type_id ) {
            return;
        }

        $device_ids = $this->crs_get_device_ids_for_scope( $type_id, null );
        update_object_term_cache( $device_ids, 'rep_devices' );

        // Force every brand within this type.
        $brand_ids = array();
        foreach ( $device_ids as $did ) {
            foreach ( (array) wp_get_post_terms( $did, 'device_brand', array( 'fields' => 'ids' ) ) as $bid ) {
                $brand_ids[ intval( $bid ) ] = intval( $bid );
            }
        }
        foreach ( $brand_ids as $bid ) {
            $key = 'brand_status_' . $type_id . '_' . $bid;
            if ( in_array( $key, $exclude, true ) ) {
                continue;
            }
            update_post_meta( $service_id, $key, $status );
        }

        // Devices inherit the forced brand/type status.
        $clear = array();
        foreach ( $device_ids as $did ) {
            $key = 'device_status_' . $did;
            if ( in_array( $key, $exclude, true ) ) {
                continue;
            }
            $clear[] = $key;
        }
        $this->crs_delete_meta_keys( $service_id, $clear );
    }

    /**
     * Force a (type, brand) status onto its devices.
     *
     * @param int    $service_id Service post id.
     * @param int    $type_id    Parent device type term id (0 = no type).
     * @param int    $brand_id   Device brand term id.
     * @param string $status     'active' | 'inactive'.
     * @param array  $exclude    Meta keys explicitly set in the same request.
     */
    private function crs_force_brand_status( $service_id, $type_id, $brand_id, $status, $exclude = array() ) {
        $brand_id = intval( $brand_id );
        if ( ! $brand_id ) {
            return;
        }

        $device_ids = $this->crs_get_device_ids_for_scope( intval( $type_id ), $brand_id );

        $clear = array();
        foreach ( $device_ids as $did ) {
            $key = 'device_status_' . $did;
            if ( in_array( $key, $exclude, true ) ) {
                continue;
            }
            $clear[] = $key;
        }
        $this->crs_delete_meta_keys( $service_id, $clear );
    }

    /**
     * Remove all type-scoped brand overrides for a type (used when clearing a
     * type override).
     *
     * @param int $service_id Service post id.
     * @param int $type_id    Device type term id.
     */
    private function crs_clear_type_brand_status( $service_id, $type_id ) {
        $type_id = intval( $type_id );
        if ( ! $type_id ) {
            return;
        }

        $device_ids = $this->crs_get_device_ids_for_scope( $type_id, null );
        update_object_term_cache( $device_ids, 'rep_devices' );

        $keys = array();
        foreach ( $device_ids as $did ) {
            foreach ( (array) wp_get_post_terms( $did, 'device_brand', array( 'fields' => 'ids' ) ) as $bid ) {
                $keys[] = 'brand_status_' . $type_id . '_' . intval( $bid );
            }
        }
        $this->crs_delete_meta_keys( $service_id, $keys );
    }

    /**
     * Apply a single price/status override for a service.
     *
     * @param int    $service_id  Service post id.
     * @param string $scope       service | type | brand | device.
     * @param int    $target      Target term/device id.
     * @param mixed  $price       Price value.
     * @param string $status      'active' | 'inactive'.
     * @param string $action      'value' | 'clear'.
     * @param int    $parent_type  Type term id (used for a brandless brand group).
     * @param bool   $run_cascade  Whether to clear descendant statuses immediately.
     * @param bool   $price_changed Whether the price field was actually edited.
     * @return bool
     */
    private function crs_apply_override( $service_id, $scope, $target, $price, $status, $action = 'value', $parent_type = 0, $run_cascade = true, $price_changed = true ) {
        $target = intval( $target );

        if ( '' !== $price && 'clear' !== $action ) {
            $price = floatval( $price );
        }

        switch ( $scope ) {
            case 'service':
                if ( 'clear' === $action ) {
                    delete_post_meta( $service_id, '_cost' );
                } else {
                    update_post_meta( $service_id, '_cost', $price );
                }
                return true;

            case 'type':
                if ( ! $target ) {
                    return false;
                }
                if ( 'clear' === $action ) {
                    delete_post_meta( $service_id, 'type_price_' . $target );
                    delete_post_meta( $service_id, 'type_status_' . $target );
                    $this->crs_clear_type_brand_status( $service_id, $target );
                } else {
                    if ( $price_changed ) {
                        update_post_meta( $service_id, 'type_price_' . $target, $price );
                    }
                    update_post_meta( $service_id, 'type_status_' . $target, $status );
                    if ( $run_cascade ) {
                        $this->crs_force_type_status( $service_id, $target, $status );
                    }
                }
                return true;

            case 'brand':
                if ( ! $target ) {
                    // Brandless group: apply the status directly to its devices.
                    if ( 'clear' !== $action ) {
                        $device_ids = $this->crs_get_device_ids_for_scope( $parent_type, 0 );
                        foreach ( $device_ids as $did ) {
                            update_post_meta( $service_id, 'device_status_' . $did, $status );
                        }
                        return true;
                    }
                    return false;
                }

                $type_key   = intval( $parent_type );
                $status_key = 'brand_status_' . $type_key . '_' . $target;
                $bprice_key = 'brand_price_' . $type_key . '_' . $target;

                if ( 'clear' === $action ) {
                    delete_post_meta( $service_id, $status_key );
                    delete_post_meta( $service_id, $bprice_key );
                    if ( ! $type_key ) {
                        delete_post_meta( $service_id, 'brand_status_' . $target );
                        delete_post_meta( $service_id, 'brand_price_' . $target );
                    }
                } else {
                    if ( $price_changed ) {
                        update_post_meta( $service_id, $bprice_key, $price );
                    }
                    update_post_meta( $service_id, $status_key, $status );
                    if ( $run_cascade ) {
                        $this->crs_force_brand_status( $service_id, $type_key, $target, $status );
                    }
                }
                return true;

            case 'device':
                if ( ! $target ) {
                    return false;
                }
                if ( 'clear' === $action ) {
                    delete_post_meta( $service_id, 'device_price_' . $target );
                    delete_post_meta( $service_id, 'device_status_' . $target );
                } else {
                    if ( $price_changed ) {
                        update_post_meta( $service_id, 'device_price_' . $target, $price );
                    }
                    update_post_meta( $service_id, 'device_status_' . $target, $status );
                }
                return true;
        }

        return false;
    }

    /**
     * Save (or clear) a price/status override at a given scope for a service.
     * scopes: service (base price) | type | brand | device.
     */
    function crs_save_service_scope_callback() {
        check_ajax_referer( 'crs_devices_nonce', 'nonce' );

        if ( ! current_user_can( 'edit_rep_devices' ) ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Permission denied.', 'computer-repair-shop' ) ) );
        }

        $service_id  = isset( $_POST['service_id'] ) ? intval( $_POST['service_id'] ) : 0;
        $scope       = isset( $_POST['scope'] ) ? sanitize_text_field( $_POST['scope'] ) : '';
        $target      = isset( $_POST['target_id'] ) ? intval( $_POST['target_id'] ) : 0;
        $action      = isset( $_POST['do'] ) ? sanitize_text_field( $_POST['do'] ) : 'value';
        $price       = isset( $_POST['price'] ) ? sanitize_text_field( $_POST['price'] ) : '';
        $parent_type = isset( $_POST['parent_type'] ) ? intval( $_POST['parent_type'] ) : 0;
        $active      = ( isset( $_POST['active'] ) && in_array( $_POST['active'], array( 'true', '1', 'active' ), true ) );
        $status      = $active ? 'active' : 'inactive';

        if ( ! $service_id || get_post_type( $service_id ) !== 'rep_services' ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Invalid request.', 'computer-repair-shop' ) ) );
        }

        if ( ! $this->crs_apply_override( $service_id, $scope, $target, $price, $status, $action, $parent_type ) ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Invalid scope.', 'computer-repair-shop' ) ) );
        }

        wp_send_json_success( array( 'message' => esc_html__( 'Saved.', 'computer-repair-shop' ) ) );
    }

    /**
     * Meta keys a single change writes, used to protect explicit overrides from
     * ancestor cascades in the same request.
     *
     * @param int   $service_id Service post id.
     * @param array $change     Normalized change.
     * @return string[]
     */
    private function crs_explicit_meta_keys( $service_id, $change ) {
        $scope         = $change['scope'];
        $target        = intval( $change['target_id'] );
        $price_changed = ! empty( $change['price_changed'] );
        $keys          = array();

        switch ( $scope ) {
            case 'service':
                if ( $price_changed ) {
                    $keys[] = '_cost';
                }
                break;

            case 'type':
                if ( $target ) {
                    $keys[] = 'type_status_' . $target;
                    if ( $price_changed ) {
                        $keys[] = 'type_price_' . $target;
                    }
                }
                break;

            case 'brand':
                if ( $target ) {
                    $type_key = intval( $change['parent_type'] );
                    $keys[]   = 'brand_status_' . $type_key . '_' . $target;
                    if ( $price_changed ) {
                        $keys[] = 'brand_price_' . $type_key . '_' . $target;
                    }
                } else {
                    $device_ids = $this->crs_get_device_ids_for_scope( intval( $change['parent_type'] ), 0 );
                    foreach ( $device_ids as $did ) {
                        $keys[] = 'device_status_' . $did;
                    }
                }
                break;

            case 'device':
                if ( $target ) {
                    $keys[] = 'device_status_' . $target;
                    if ( $price_changed ) {
                        $keys[] = 'device_price_' . $target;
                    }
                }
                break;
        }

        return $keys;
    }

    /**
     * Apply a batch of overrides in a single request.
     *
     * Runs in two phases so an ancestor's cascade can never erase a descendant
     * override that was explicitly set in the same batch (e.g. re-enabling one
     * brand while several types are disabled).
     */
    function crs_bulk_save_overrides_callback() {
        check_ajax_referer( 'crs_devices_nonce', 'nonce' );

        if ( ! current_user_can( 'edit_rep_devices' ) ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Permission denied.', 'computer-repair-shop' ) ) );
        }

        $raw     = isset( $_POST['changes'] ) ? wp_unslash( $_POST['changes'] ) : '';
        $changes = is_array( $raw ) ? $raw : json_decode( $raw, true );

        if ( ! is_array( $changes ) ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Invalid request.', 'computer-repair-shop' ) ) );
        }

        // Normalize.
        $rank       = array( 'service_type' => 0, 'type' => 0, 'brand' => 1, 'device' => 2, 'service' => 3 );
        $normalized = array();
        $order      = 0;

        foreach ( $changes as $change ) {
            if ( ! is_array( $change ) ) {
                continue;
            }
            $scope = isset( $change['scope'] ) ? sanitize_text_field( $change['scope'] ) : '';
            if ( '' === $scope ) {
                continue;
            }
            $normalized[] = array(
                'scope'         => $scope,
                'target_id'     => isset( $change['target_id'] ) ? intval( $change['target_id'] ) : 0,
                'active'        => ! empty( $change['active'] ),
                'price'         => isset( $change['price'] ) ? sanitize_text_field( $change['price'] ) : '',
                'price_changed' => ! empty( $change['price_changed'] ),
                'service_id'    => isset( $change['service_id'] ) ? intval( $change['service_id'] ) : 0,
                'device_id'     => isset( $change['device_id'] ) ? intval( $change['device_id'] ) : 0,
                'parent_type'   => isset( $change['parent_type'] ) ? intval( $change['parent_type'] ) : 0,
                '_rank'         => isset( $rank[ $scope ] ) ? $rank[ $scope ] : 9,
                '_order'        => $order++,
            );
        }

        // Parents before descendants for deterministic application.
        usort( $normalized, function ( $a, $b ) {
            if ( $a['_rank'] === $b['_rank'] ) {
                return $a['_order'] - $b['_order'];
            }
            return $a['_rank'] - $b['_rank'];
        } );

        $saved    = 0;
        $explicit = array(); // service_id => [ meta_key => true ]
        $cascades = array(); // list of [ service_id, scope, target ]

        // Phase 1: write values without cascading.
        foreach ( $normalized as $c ) {
            $status = $c['active'] ? 'active' : 'inactive';

            if ( 'service_type' === $c['scope'] ) {
                if ( $this->crs_bulk_device_type_status( $c['device_id'], $c['target_id'], $status ) ) {
                    $saved++;
                }
                continue;
            }

            $service_id = $c['service_id'];
            if ( ! $service_id || get_post_type( $service_id ) !== 'rep_services' ) {
                continue;
            }

            if ( $this->crs_apply_override( $service_id, $c['scope'], $c['target_id'], $c['price'], $status, 'value', $c['parent_type'], false, $c['price_changed'] ) ) {
                $saved++;
                foreach ( $this->crs_explicit_meta_keys( $service_id, $c ) as $key ) {
                    $explicit[ $service_id ][ $key ] = true;
                }
                if ( in_array( $c['scope'], array( 'type', 'brand' ), true ) && $c['target_id'] ) {
                    $cascades[] = array( $service_id, $c['scope'], $c['target_id'], $c['parent_type'], $status );
                }
            }
        }

        // Phase 2: run cascades, protecting explicit keys.
        foreach ( $cascades as $cascade ) {
            $service_id = $cascade[0];
            $exclude    = isset( $explicit[ $service_id ] ) ? array_keys( $explicit[ $service_id ] ) : array();

            if ( 'type' === $cascade[1] ) {
                $this->crs_force_type_status( $service_id, $cascade[2], $cascade[4], $exclude );
            } else {
                $this->crs_force_brand_status( $service_id, $cascade[3], $cascade[2], $cascade[4], $exclude );
            }
        }

        wp_send_json_success( array( 'saved' => $saved ) );
    }

    /**
     * Enable/disable every service of a service-type group for a device.
     *
     * @param int    $device_id    Device post id.
     * @param int    $service_type Service type term id (0 = uncategorized).
     * @param string $status       'active' | 'inactive'.
     * @return bool
     */
    private function crs_bulk_device_type_status( $device_id, $service_type, $status ) {
        if ( ! $device_id || get_post_type( $device_id ) !== 'rep_devices' ) {
            return false;
        }

        $args = array( 'post_type' => 'rep_services', 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids' );
        if ( intval( $service_type ) ) {
            $args['tax_query'] = array( array( 'taxonomy' => 'service_type', 'field' => 'id', 'terms' => intval( $service_type ) ) );
        } else {
            $args['tax_query'] = array( array( 'taxonomy' => 'service_type', 'operator' => 'NOT EXISTS' ) );
        }
        $services = get_posts( $args );
        foreach ( $services as $sid ) {
            update_post_meta( $sid, 'device_status_' . $device_id, $status );
        }

        return true;
    }

    /**
     * By Device: enable/disable a whole service-type group for a device.
     */
    function crs_bulk_device_type_status_callback() {
        check_ajax_referer( 'crs_devices_nonce', 'nonce' );

        if ( ! current_user_can( 'edit_rep_devices' ) ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Permission denied.', 'computer-repair-shop' ) ) );
        }

        $device_id    = isset( $_POST['device_id'] ) ? intval( $_POST['device_id'] ) : 0;
        $service_type = isset( $_POST['service_type'] ) ? intval( $_POST['service_type'] ) : 0;
        $active       = ( isset( $_POST['active'] ) && in_array( $_POST['active'], array( 'true', '1', 'active' ), true ) );
        $status       = $active ? 'active' : 'inactive';

        if ( ! $this->crs_bulk_device_type_status( $device_id, $service_type, $status ) ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Invalid request.', 'computer-repair-shop' ) ) );
        }

        wp_send_json_success( array( 'message' => esc_html__( 'Saved.', 'computer-repair-shop' ) ) );
    }

    function configure_device_options_modal() {
        global $WCRB_MANAGE_DEVICES;
        $output = '<div class="reveal large" id="configuredevicelabels" data-reveal>'.$WCRB_MANAGE_DEVICES->add_devices_tab_in_settings_body(true).'<button class="close-button" data-close type="button"><span>&times;</span></button></div>';
        return $output;
    }

    function taxonomy_modals_html() {
        $is_pro = $this->is_pro();
        $pro_msg = wcrb_pro_required_notice();

        $output = '<div class="reveal small" id="add-taxonomy-modal" data-reveal><h3>'.__('Add Term', 'computer-repair-shop').'</h3><form id="add-taxonomy-form"><input type="hidden" name="taxonomy" id="add-term-taxonomy"><input type="hidden" id="add-term-nonce" value="'.wp_create_nonce('crs_add_taxonomy').'"><label>'.__('Term Name', 'computer-repair-shop').'<input type="text" id="add-term-name" required></label><button class="button primary expanded">'.__('Add Term', 'computer-repair-shop').'</button></form><button class="close-button" data-close type="button"><span>&times;</span></button></div>';
        
        $output .= '<div class="reveal small" id="add-bulk-taxonomy-modal" data-reveal><h3>'.__('Add Bulk Terms', 'computer-repair-shop').'</h3>';
        if(!$is_pro) $output .= $pro_msg;
        else $output .= '<form id="add-bulk-taxonomy-form"><input type="hidden" name="taxonomy" id="bulk-term-taxonomy"><input type="hidden" id="bulk-term-nonce" value="'.wp_create_nonce('crs_add_bulk_taxonomy').'"><label>'.__('Enter one per line', 'computer-repair-shop').'<textarea id="bulk-term-names" rows="6" required></textarea></label><button class="button primary expanded">'.__('Add Terms', 'computer-repair-shop').'</button></form>';
        $output .= '<button class="close-button" data-close type="button"><span>&times;</span></button></div>';
        
        return $output;
    }

    function device_modals_html() {
        $is_pro = $this->is_pro();
        $pro_msg = wcrb_pro_required_notice();
        $labels = function_exists( 'get_device_labels_array' ) ? get_device_labels_array() : array( 'device' => __( 'Device', 'computer-repair-shop' ), 'device_type' => __( 'Type', 'computer-repair-shop' ), 'device_brand' => __( 'Brand', 'computer-repair-shop' ) );
        $types = get_terms(array('taxonomy'=>'device_type','hide_empty'=>false));
        $brands = get_terms(array('taxonomy'=>'device_brand','hide_empty'=>false));

        $output = '<div class="reveal small" id="add-device-modal" data-reveal><h3 id="device-modal-title">'. sprintf( /* translators: %s: device label from Settings (e.g. "Model") */ __( 'Add %s', 'computer-repair-shop' ), esc_html( $labels['device'] ) ) .'</h3>';
        $output .= '<form id="add-device-form"><div class="grid-x grid-padding-x"><div class="medium-6 cell"><label>'. esc_html( $labels['device_type'] ) .'<select id="device-add-type" required><option value="">--</option>';
        foreach($types as $t) $output .= '<option value="'.$t->term_id.'">'.$t->name.'</option>';
        $output .= '</select></label></div><div class="medium-6 cell"><label>'. esc_html( $labels['device_brand'] ) .'<select id="device-add-brand" required><option value="">--</option>';
        foreach($brands as $b) $output .= '<option value="'.$b->term_id.'">'.$b->name.'</option>';
        $output .= '</select></label></div><div class="cell" id="device-input-single"><label>'. sprintf( /* translators: %s: device label from Settings (e.g. "Model") */ __( '%s Name', 'computer-repair-shop' ), esc_html( $labels['device'] ) ) .'<input type="text" id="device-model-name"></label></div>';
        
        $output .= '<div class="cell" id="device-input-bulk" style="display:none;">';
        if(!$is_pro) $output .= $pro_msg;
        else $output .= '<label>'. sprintf( /* translators: %s: device label from Settings (e.g. "Model") */ __( '%s Names (one per line)', 'computer-repair-shop' ), esc_html( $labels['device'] ) ) .'<textarea id="device-model-bulk" rows="5"></textarea></label>';
        $output .= '</div>';

        $output .= '<div class="cell"><button class="button primary expanded" type="submit">'.__('Save', 'computer-repair-shop').'</button></div></div></form><button class="close-button" data-close type="button"><span>&times;</span></button></div>';
        return $output;
    }

    function shortcode_viewer_modal_html() {
        $output = '<div class="reveal large" id="crs-shortcode-viewer-modal" data-reveal style="border-radius: 8px; padding: 30px;">
            <h2 style="border-bottom: 2px solid #eee; padding-bottom: 15px; margin-bottom: 20px; font-weight: 700; color: #333;">' . __( 'Booking System Shortcodes', 'computer-repair-shop' ) . '</h2>
            <p style="color: #666; margin-bottom: 25px; font-size: 14px;">' . __( 'Copy the specific shortcode you need to display the booking system with pre-selected filters.', 'computer-repair-shop' ) . '</p>
            
            <div class="grid-x grid-padding-x">';

        // We define the sections for Type, Brand, and Device
        $sections = array(
            'type'   => __( 'Category Booking Shortcode', 'computer-repair-shop' ),
            'brand'  => __( 'Brand Booking Shortcode', 'computer-repair-shop' ),
            'device' => __( 'Device Booking Shortcode', 'computer-repair-shop' )
        );

        foreach ( $sections as $id => $label ) {
            $output .= '
            <!-- ' . esc_html($label) . ' -->
            <div class="large-12 cell" id="box-' . $id . '" style="background: #f9f9f9; padding: 20px; border: 1px solid #e5e5e5; border-radius: 6px; margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 10px;">
                    <strong id="lbl-' . $id . '" style="font-size: 15px; color: #2271b1;">' . esc_html($label) . '</strong>
                </label>
                <div class="input-group" style="margin-bottom: 0; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
                    <input class="input-group-field" type="text" id="sc-' . $id . '" readonly 
                        style="background: #fff !important; cursor: text; font-family: Consolas, Monaco, monospace; font-size: 13px; height: 42px; color: #444; border-color: #ccd0d4; border-radius: 4px 0 0 4px;">
                    <div class="input-group-button">
                        <button class="button secondary crs-copy-btn" data-target="sc-' . $id . '" 
                                style="height: 42px; margin: 0; padding: 0 25px; font-weight: 600; text-transform: uppercase; font-size: 12px; border-radius: 0 4px 4px 0;">
                            <span class="dashicons dashicons-clipboard"></span> ' . __( 'Copy', 'computer-repair-shop' ) . '
                        </button>
                    </div>
                </div>
            </div>';
        }

        $output .= '</div>
            <button class="close-button" data-close aria-label="' . esc_attr__( 'Close modal', 'computer-repair-shop' ) . '" type="button" style="font-size: 2rem;">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>';
        
        return $output;
    }

    function service_modals_html() {
        $is_pro = $this->is_pro();
        $pro_msg = wcrb_pro_required_notice();
        $types = get_terms(array('taxonomy'=>'service_type','hide_empty'=>false));

        $output = '<div class="reveal small" id="add-service-modal" data-reveal><h3 id="service-modal-title">'.__('Add Service', 'computer-repair-shop').'</h3>';
        $output .= '<form id="add-service-form"><div class="grid-x grid-padding-x"><div class="cell"><label>'.__('Service Type', 'computer-repair-shop').'<select id="service-add-type" required><option value="">--</option>';
        foreach($types as $t) $output .= '<option value="'.$t->term_id.'">'.$t->name.'</option>';
        $output .= '</select></label></div><div class="cell" id="service-input-single"><label>'.__('Name', 'computer-repair-shop').'<input type="text" id="service-name-input"></label></div>';
        
        $output .= '<div class="cell" id="service-input-bulk" style="display:none;">';
        if(!$is_pro) $output .= $pro_msg;
        else $output .= '<label>'.__('Names (one per line)', 'computer-repair-shop').'<textarea id="service-bulk-input" rows="5"></textarea></label>';
        $output .= '</div>';

        $output .= '<div class="cell"><button class="button primary expanded" type="submit">'.__('Save', 'computer-repair-shop').'</button></div></div></form><button class="close-button" data-close type="button"><span>&times;</span></button></div>';
        return $output;
    }

    /**
     * Bulk Price Update modal (service base prices).
     */
    function bulk_price_modal_html() {
        $is_pro  = $this->is_pro();
        $pro_url = ( ! defined( 'REPAIRBUDDY_PRO_URL' ) ) ? 'https://repairbuddycrm.com/pricing/' : REPAIRBUDDY_PRO_URL;
        $types   = get_terms( array( 'taxonomy' => 'service_type', 'hide_empty' => false ) );

        $output  = '<div class="reveal" id="crs-bulk-price-modal" data-reveal>';
        $output .= '<h3>' . esc_html__( 'Bulk Price Update', 'computer-repair-shop' ) . '</h3>';

        if ( $is_pro ) {
            $output .= '<p>' . esc_html__( 'Update service base prices in bulk.', 'computer-repair-shop' ) . '</p>';
            $output .= '<div class="grid-x grid-padding-x">';

            $output .= '<div class="medium-6 cell"><label>' . esc_html__( 'Service Type', 'computer-repair-shop' ) . '<select id="crs-bulk-service-type"><option value="">' . esc_html__( 'All Service Types', 'computer-repair-shop' ) . '</option>';
            foreach ( (array) $types as $t ) {
                $output .= '<option value="' . esc_attr( $t->term_id ) . '">' . esc_html( $t->name ) . '</option>';
            }
            $output .= '</select></label></div>';

            $output .= '<div class="medium-6 cell"><label>' . esc_html__( 'Operation', 'computer-repair-shop' ) . '<select id="crs-bulk-operation">';
            $output .= '<option value="set">' . esc_html__( 'Set fixed price', 'computer-repair-shop' ) . '</option>';
            $output .= '<option value="inc_pct">' . esc_html__( 'Increase by %', 'computer-repair-shop' ) . '</option>';
            $output .= '<option value="dec_pct">' . esc_html__( 'Decrease by %', 'computer-repair-shop' ) . '</option>';
            $output .= '<option value="inc_fixed">' . esc_html__( 'Add fixed amount', 'computer-repair-shop' ) . '</option>';
            $output .= '<option value="dec_fixed">' . esc_html__( 'Subtract fixed amount', 'computer-repair-shop' ) . '</option>';
            $output .= '</select></label></div>';

            $output .= '<div class="medium-4 cell"><label>' . esc_html__( 'Value', 'computer-repair-shop' ) . '<input type="number" step="any" id="crs-bulk-value" value="0" /></label></div>';

            $output .= '<div class="medium-4 cell"><label>' . esc_html__( 'Rounding', 'computer-repair-shop' ) . '<select id="crs-bulk-round">';
            $output .= '<option value="0">' . esc_html__( 'None', 'computer-repair-shop' ) . '</option>';
            $output .= '<option value="0.01">0.01</option><option value="1">1</option><option value="5">5</option><option value="10">10</option>';
            $output .= '</select></label></div>';

            $output .= '<div class="medium-4 cell"><label>' . esc_html__( 'Round mode', 'computer-repair-shop' ) . '<select id="crs-bulk-round-mode">';
            $output .= '<option value="nearest">' . esc_html__( 'Nearest', 'computer-repair-shop' ) . '</option>';
            $output .= '<option value="up">' . esc_html__( 'Up', 'computer-repair-shop' ) . '</option>';
            $output .= '<option value="down">' . esc_html__( 'Down', 'computer-repair-shop' ) . '</option>';
            $output .= '</select></label></div>';

            $output .= '</div>'; // grid

            $output .= '<div class="topmargin-ten"><button type="button" class="button secondary margin-0" id="crs-bulk-preview-btn">' . esc_html__( 'Preview', 'computer-repair-shop' ) . '</button></div>';
            $output .= '<div id="crs-bulk-preview-result" class="topmargin-ten"></div>';
            $output .= '<div id="crs-bulk-progress-wrap" style="display:none;" class="topmargin-ten"><div class="crs-save-progress is-active"><div class="crs-save-progress-track"><div class="crs-save-progress-bar" id="crs-bulk-progress-bar"></div></div><span class="crs-save-progress-text" id="crs-bulk-progress-text"></span></div></div>';
            $output .= '<div class="topmargin-ten"><button type="button" class="button primary margin-0" id="crs-bulk-apply-btn">' . esc_html__( 'Apply to all matching services', 'computer-repair-shop' ) . '</button></div>';
        } else {
            $output .= '<p>' . esc_html__( 'Bulk Price Update is available in the Pro version.', 'computer-repair-shop' ) . '</p>';
            $output .= '<div class="topmargin-ten"><a class="button primary margin-0" target="_blank" rel="noopener" href="' . esc_url( $pro_url ) . '"><span class="crs-pro-badge">PRO</span> ' . esc_html__( 'Upgrade to unlock', 'computer-repair-shop' ) . '</a></div>';
        }

        $output .= '<button class="close-button" data-close type="button"><span>&times;</span></button>';
        $output .= '</div>';

        return $output;
    }

    private function crs_bulk_price_check() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Permission denied.', 'computer-repair-shop' ) ) );
        }
        check_ajax_referer( 'crs_devices_nonce', 'nonce' );
    }

    private function crs_bulk_price_params() {
        return array(
            'service_type' => isset( $_POST['service_type'] ) ? intval( $_POST['service_type'] ) : 0,
            'operation'    => isset( $_POST['operation'] ) ? sanitize_text_field( $_POST['operation'] ) : 'set',
            'value'        => isset( $_POST['value'] ) ? floatval( $_POST['value'] ) : 0,
            'round'        => isset( $_POST['round'] ) ? floatval( $_POST['round'] ) : 0,
            'round_mode'   => isset( $_POST['round_mode'] ) ? sanitize_text_field( $_POST['round_mode'] ) : 'nearest',
        );
    }

    private function crs_bulk_calc_price( $old, $op, $value, $round, $round_mode ) {
        $old = floatval( $old );

        switch ( $op ) {
            case 'inc_pct':   $new = $old + ( $old * $value / 100 ); break;
            case 'dec_pct':   $new = $old - ( $old * $value / 100 ); break;
            case 'inc_fixed': $new = $old + $value; break;
            case 'dec_fixed': $new = $old - $value; break;
            case 'set':
            default:          $new = $value; break;
        }

        if ( $new < 0 ) {
            $new = 0;
        }

        if ( $round > 0 ) {
            $units = $new / $round;
            if ( 'up' === $round_mode ) {
                $units = ceil( $units );
            } elseif ( 'down' === $round_mode ) {
                $units = floor( $units );
            } else {
                $units = round( $units );
            }
            $new = $units * $round;
        }

        return round( $new, 2 );
    }

    private function crs_bulk_service_query( $service_type, $offset, $limit ) {
        $args = array(
            'post_type'      => 'rep_services',
            'post_status'    => 'publish',
            'posts_per_page' => intval( $limit ),
            'offset'         => intval( $offset ),
            'orderby'        => 'ID',
            'order'          => 'ASC',
            'fields'         => 'ids',
            'no_found_rows'  => true,
        );
        if ( intval( $service_type ) ) {
            $args['tax_query'] = array( array( 'taxonomy' => 'service_type', 'field' => 'id', 'terms' => intval( $service_type ) ) );
        }
        return get_posts( $args );
    }

    private function crs_bulk_service_total( $service_type ) {
        $args = array(
            'post_type'      => 'rep_services',
            'post_status'    => 'publish',
            'posts_per_page' => 1,
            'fields'         => 'ids',
        );
        if ( intval( $service_type ) ) {
            $args['tax_query'] = array( array( 'taxonomy' => 'service_type', 'field' => 'id', 'terms' => intval( $service_type ) ) );
        }
        $query = new WP_Query( $args );
        return intval( $query->found_posts );
    }

    function crs_bulk_price_preview_callback() {
        $this->crs_bulk_price_check();
        $p = $this->crs_bulk_price_params();

        $total   = $this->crs_bulk_service_total( $p['service_type'] );
        $ids     = $this->crs_bulk_service_query( $p['service_type'], 0, 5 );
        $samples = array();

        foreach ( $ids as $sid ) {
            $old = get_post_meta( $sid, '_cost', true );
            $old = ( '' === $old || false === $old ) ? 0 : floatval( $old );
            $samples[] = array(
                'title' => get_the_title( $sid ),
                'old'   => $old,
                'new'   => $this->crs_bulk_calc_price( $old, $p['operation'], $p['value'], $p['round'], $p['round_mode'] ),
            );
        }

        wp_send_json_success( array( 'total' => $total, 'samples' => $samples ) );
    }

    function crs_bulk_price_apply_callback() {
        $this->crs_bulk_price_check();

        if ( ! $this->is_pro() ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Pro license required.', 'computer-repair-shop' ) ) );
        }

        $p      = $this->crs_bulk_price_params();
        $offset = isset( $_POST['offset'] ) ? max( 0, intval( $_POST['offset'] ) ) : 0;
        $limit  = 100;

        $ids       = $this->crs_bulk_service_query( $p['service_type'], $offset, $limit );
        $processed = 0;

        foreach ( $ids as $sid ) {
            $old = get_post_meta( $sid, '_cost', true );
            $old = ( '' === $old || false === $old ) ? 0 : floatval( $old );
            $new = $this->crs_bulk_calc_price( $old, $p['operation'], $p['value'], $p['round'], $p['round_mode'] );
            update_post_meta( $sid, '_cost', $new );
            $processed++;
        }

        $total   = $this->crs_bulk_service_total( $p['service_type'] );
        $next    = $offset + $processed;
        $hasmore = ( $processed >= $limit ) && ( $next < $total );

        wp_send_json_success( array(
            'processed'   => $processed,
            'next_offset' => $next,
            'has_more'    => $hasmore,
            'total'       => $total,
        ) );
    }
}
endif;