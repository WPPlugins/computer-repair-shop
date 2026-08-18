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
        add_action( 'wp_ajax_crs_get_device_repairs', array( $this, 'crs_get_device_repairs_callback' ) );
        add_action( 'wp_ajax_crs_save_service_row', array( $this, 'crs_save_service_row_callback' ) );
        add_action( 'wp_ajax_crs_add_taxonomy_term',      array( $this, 'crs_add_taxonomy_term_callback' ) );
        add_action( 'wp_ajax_crs_add_bulk_taxonomy_terms', array( $this, 'crs_add_bulk_taxonomy_terms_callback' ) );
        add_action( 'wp_ajax_crs_add_device', array( $this, 'crs_add_device_callback' ) );
        add_action( 'wp_ajax_crs_add_bulk_devices', array( $this, 'crs_add_bulk_devices_callback' ) );
        add_action( 'wp_ajax_crs_add_service', array( $this, 'crs_add_service_callback' ) );
        add_action( 'wp_ajax_crs_add_bulk_services', array( $this, 'crs_add_bulk_services_callback' ) );
    }

    private function is_pro() {
        return ( function_exists( 'wc_rs_license_state' ) && wc_rs_license_state() );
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

    function devices_services_management_output() {
        global $WCRB_MANAGE_DEVICES;
        $_device_labels = get_device_labels_array();
        $is_pro = $this->is_pro();

        wp_enqueue_script(
            'crs-devices-admin-js',
            WC_COMPUTER_REPAIR_DIR_URL . '/assets/admin/js/device_services.js',
            array( 'jquery' ),
            WC_CR_SHOP_VERSION,
            true
        );

        wp_localize_script( 'crs-devices-admin-js', 'crs_ajax_obj', array(
            'ajax_url'      => admin_url( 'admin-ajax.php' ),
            'nonce'         => wp_create_nonce( 'crs_devices_nonce' ),
            'device_labels' => $_device_labels,
            'is_pro'        => $is_pro,
            'labels'        => array(
                'confirm_delete'   => sprintf( __( 'Are you sure you want to delete this %s?', 'computer-repair-shop' ), $_device_labels['device'] ),
                'shortcode_copied' => __( 'Shortcode copied!', 'computer-repair-shop' ),
                'saving'           => __( 'Saving...', 'computer-repair-shop' ),
                'saved'            => sprintf( __( '%s saved.', 'computer-repair-shop' ), $_device_labels['device'] ),
                'error'            => __( 'Something went wrong.', 'computer-repair-shop' ),
            )
        ));

        $output = '<div class="main-container computer-repair padding-right-twenty">';

        // HEADER SECTION
        $output .= '<div class="crs-mgmt-header">';
        $output .= '    <div class="grid-x align-middle">';
        $output .= '        <div class="auto cell"><h1 class="margin-0">'. sprintf( __( '%s Services Management', 'computer-repair-shop' ), $_device_labels['device'] ) .'</h1></div>';
        
        // ADDED IMPORT EXPORT LINK HERE
        $output .= '        <div class="shrink cell">';
        $output .= '            <a href="'.admin_url('admin.php?page=wcrb_imports_exports').'" class="button secondary margin-0 margin-right-ten"><i class="fas fa-file-import"></i> '. __( 'Import / Export', 'computer-repair-shop' ) .'</a>';
        $output .= '            <button class="button button-primary margin-0" data-open="configuredevicelabels">'. sprintf( __( 'Configure %s Labels', 'computer-repair-shop' ), $_device_labels['device'] ) .'</button>';
        $output .= '        </div>';
        
        $output .= '    </div>';

        $output .= '    <div class="crs-mgmt-grid">';
        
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
            $output .= '        <button class="button tiny success margin-0" data-open="'.$modal.'" '.$tax_attr.' data-mode="single"><i class="fas fa-plus"></i> '. __( 'Add', 'computer-repair-shop' ) .'</button>';
            $output .= '        <button class="button tiny secondary margin-0" data-open="'.$bulk_modal.'" '.$tax_attr.' data-mode="bulk"><i class="fas fa-list"></i> '. __( 'Bulk', 'computer-repair-shop' ) .'</button>';
            $output .= '    </div>';
            $output .= '    <a href="'.admin_url($sec['url']).'" target="_blank" class="classic-link"><i class="fas fa-external-link-alt"></i> '. __( 'Manage All', 'computer-repair-shop' ) .'</a>';
            $output .= '</div>';
        }

        $output .= '    </div>'; // End Grid
        $output .= '</div>'; // End Header

        // ROW 3: FILTERS & TABLE
        $output .= '<div class="grid-x grid-container grid-padding-x grid-padding-y fluid thewhitebg rounded shadow topmargin-twentyfive padding-twentyfive align-middle">';
        $output .= '<div class="large-4 medium-6 small-12 cell">';
        $output .= '<input type="text" id="crs-search-input" placeholder="'. sprintf( __( 'Search %s...', 'computer-repair-shop' ), $_device_labels['device'] ) .'" class="margin-0">';
        $output .= '</div>';
        $output .= '<div class="large-8 medium-6 small-12 cell">';
        $output .= '<select id="crs-filter-type" class="margin-0 margin-right-twenty">';
        $output .= $WCRB_MANAGE_DEVICES->generate_device_type_options( '', '' );
        $output .= '</select>';
        $output .= '<select id="crs-filter-brand" class="margin-0 margin-right-twenty">';
        $output .= $WCRB_MANAGE_DEVICES->generate_manufacture_options( '', '' );
        $output .= '</select>';
        $output .= '</div>';
        $output .= '<div class="large-12 cell"><table class="wp-list-table widefat fixed striped crs-devices-table" id="crs-devices-table"><thead><tr><th width="70">'. __( 'ID', 'computer-repair-shop' ) .'</th><th width="100">'. esc_html( $_device_labels['device_type'] ) .'</th><th width="150">'. esc_html( $_device_labels['device_brand'] ) .'</th><th>'. esc_html( $_device_labels['device'] ) .'</th><th width="120">'. __( 'Repairs', 'computer-repair-shop' ) .'</th><th width="320">'. __( 'Actions', 'computer-repair-shop' ) .'</th></tr></thead><tbody id="crs-table-body"><tr><td colspan="6" class="text-center"><div class="spinner is-active"></div> '.__( 'Loading ...', 'computer-repair-shop' ).'</td></tr></tbody></table><div class="tablenav bottom"><div id="crs-pagination" class="tablenav-pages crs-pagination"></div><br class="clear"></div></div>';
        $output .= '</div></div>';

        $output .= $this->configure_device_options_modal();
        $output .= $this->taxonomy_modals_html();
        $output .= $this->device_modals_html();
        $output .= $this->service_modals_html();
        $output .= $this->shortcode_viewer_modal_html();

        $allowedHTML = ( function_exists( 'wc_return_allowed_tags' ) ) ? wc_return_allowed_tags() : '';
        echo wp_kses( $output, $allowedHTML );
    }

    function crs_get_devices_callback() {
        check_ajax_referer( 'crs_devices_nonce', 'nonce' );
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
                // Inside the while loop of crs_get_devices_callback:
                $device_id = get_the_ID();
                $model_name = get_the_title();

                // Get the actual Term Objects to get their names
                $type_terms  = wp_get_post_terms( $device_id, 'device_type' );
                $brand_terms = wp_get_post_terms( $device_id, 'device_brand' );

                $type_id    = ! empty( $type_terms )  ? $type_terms[0]->term_id : '';
                $type_name  = ! empty( $type_terms )  ? $type_terms[0]->name    : '';
                $brand_id   = ! empty( $brand_terms ) ? $brand_terms[0]->term_id : '';
                $brand_name = ! empty( $brand_terms ) ? $brand_terms[0]->name    : '';

                $rows .= '<tr>
                    <td>' . $device_id . '</td>
                    <td>' . esc_html($type_name) . '</td>
                    <td>' . esc_html($brand_name) . '</td>
                    <td><input type="text" class="crs-model-input" value="' . esc_attr($model_name) . '" data-device-id="' . $device_id . '"></td>
                    <td><button class="button small button-primary expanded margin-0 crs-toggle-repairs" data-device-id="' . $device_id . '">' . __( 'Repairs', 'computer-repair-shop' ) . ' <i class="fas fa-chevron-down"></i></button></td>
                    <td>
                        <div class="action-column">
                            <!-- PASSING NAMES AND IDS IN DATA ATTRIBUTES -->
                            <button class="button small secondary margin-0 crs-open-shortcode-modal" 
                                data-id="' . $device_id . '" 
                                data-name="' . esc_attr($model_name) . '"
                                data-type-id="' . $type_id . '" 
                                data-type-name="' . esc_attr($type_name) . '"
                                data-brand-id="' . $brand_id . '" 
                                data-brand-name="' . esc_attr($brand_name) . '"
                                title="' . esc_attr__('Generate Shortcodes', 'computer-repair-shop') . '">
                                <span class="dashicons dashicons-editor-code"></span>
                            </button>
                            <a class="button small secondary margin-0" href="' . admin_url("post.php?post={$device_id}&action=edit#postimagediv") . '" target="_blank"><span class="dashicons dashicons-format-image"></span></a>
                            <a class="button small secondary margin-0" href="' . admin_url("post.php?post={$device_id}&action=edit") . '" target="_blank"><span class="dashicons dashicons-edit"></span></a>
                            <button class="button small alert margin-0 crs-delete-row" data-id="' . $device_id . '"><span class="dashicons dashicons-trash"></span></button>
                            <button class="button small success margin-0 crs-save-row" data-id="' . $device_id . '"><span class="dashicons dashicons-update"></span></button>
                        </div>
                    </td>
                </tr>';
            }
            wp_reset_postdata();
        } else { $rows = '<tr><td colspan="6" class="text-center">'.__( 'Nothing found.', 'computer-repair-shop' ).'</td></tr>'; }
        wp_send_json_success( array( 'rows' => $rows, 'total_pages' => $query->max_num_pages ) );
    }

    // CRUD Callbacks
    function crs_save_device_model_callback() {
        check_ajax_referer( 'crs_devices_nonce', 'nonce' );
        $device_id = intval( $_POST['device_id'] ?? 0 );
        $model = sanitize_text_field( $_POST['model'] ?? '' );
        if ( ! $device_id || empty( $model ) ) wp_send_json_error( __( 'Invalid data.', 'computer-repair-shop' ) );
        wp_update_post( array( 'ID' => $device_id, 'post_title' => $model ) );
        update_post_meta( $device_id, '_device_model', $model );
        wp_send_json_success();
    }

    function crs_delete_device_callback() {
        check_ajax_referer( 'crs_devices_nonce', 'nonce' );
        wp_delete_post( intval( $_POST['device_id'] ), true );
        wp_send_json_success();
    }

    function crs_get_device_repairs_callback() {
        check_ajax_referer( 'crs_devices_nonce', 'nonce' );
        $device_id = intval( $_POST['device_id'] );
        $type_terms = wp_get_post_terms( $device_id, 'device_type', array( 'fields' => 'ids' ) );
        $brand_terms = wp_get_post_terms( $device_id, 'device_brand', array( 'fields' => 'ids' ) );
        $price_args = array( 'device_id' => $device_id, 'device_type' => !empty($type_terms)?$type_terms[0]:'', 'device_brand' => !empty($brand_terms)?$brand_terms[0]:'' );
        
        $query = new WP_Query( array( 'post_type' => 'rep_services', 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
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
        $html .= '<button class="button small button-success margin-right-ten" data-open="add-service-modal" data-mode="single"><i class="fas fa-plus"></i> ' . __('Add Service', 'computer-repair-shop') . '</button>';
        $html .= '<button class="button small button-primary crs-save-all-services" data-device-id="'.$device_id.'">' . __('Save All Changes', 'computer-repair-shop') . '</button>';
        $html .= '</div></div>';

        wp_send_json_success( array( 'html' => $html ) );
    }

    function crs_save_service_row_callback() {
        check_ajax_referer( 'crs_devices_nonce', 'nonce' );
        $did = intval($_POST['device_id']); $sid = intval($_POST['service_id']);
        update_post_meta( $sid, 'device_price_'.$did, floatval($_POST['price']) );
        update_post_meta( $sid, 'device_status_'.$did, ($_POST['active']==='true'?'active':'inactive') );
        wp_send_json_success();
    }

    // Taxonomy Term Addition
    function crs_add_taxonomy_term_callback() {
        check_ajax_referer( 'crs_add_taxonomy', 'nonce' );
        $tax = sanitize_text_field($_POST['taxonomy']); $name = sanitize_text_field($_POST['term_name']);
        if(term_exists($name, $tax)) wp_send_json_error(sprintf(__('"%s" already exists.', 'computer-repair-shop'), $name));
        wp_insert_term($name, $tax);
        wp_send_json_success(sprintf(__('"%s" added.', 'computer-repair-shop'), $name));
    }

    function crs_add_bulk_taxonomy_terms_callback() {
        check_ajax_referer( 'crs_add_bulk_taxonomy', 'nonce' );
        if(!$this->is_pro()) wp_send_json_error(__('Pro license required.', 'computer-repair-shop'));
        $tax = sanitize_text_field($_POST['taxonomy']);
        $names = array_filter(array_map('trim', explode("\n", $_POST['term_names'])));
        foreach($names as $n) { if(!term_exists($n, $tax)) wp_insert_term($n, $tax); }
        wp_send_json_success(sprintf(__('Processed %d terms.', 'computer-repair-shop'), count($names)));
    }

    // Device Addition
    function crs_add_device_callback() {
        check_ajax_referer( 'crs_devices_nonce', 'nonce' );
        $title = sanitize_text_field($_POST['model']);
        if($this->crs_post_title_exists($title, 'rep_devices')) wp_send_json_error(sprintf(__('%s exists.', 'computer-repair-shop'), $title));
        $pid = wp_insert_post(array('post_title'=>$title, 'post_type'=>'rep_devices', 'post_status'=>'publish'));
        wp_set_object_terms($pid, array(intval($_POST['type_id'])), 'device_type');
        wp_set_object_terms($pid, array(intval($_POST['brand_id'])), 'device_brand');
        wp_send_json_success(sprintf(__('%s added.', 'computer-repair-shop'), $title));
    }

    function crs_add_bulk_devices_callback() {
        check_ajax_referer( 'crs_devices_nonce', 'nonce' );
        if(!$this->is_pro()) wp_send_json_error(__('Pro license required.', 'computer-repair-shop'));
        $models = array_filter(array_map('trim', explode("\n", $_POST['models'])));
        $count = 0;
        foreach($models as $m) {
            if($this->crs_post_title_exists($m, 'rep_devices')) continue;
            $pid = wp_insert_post(array('post_title'=>$m, 'post_type'=>'rep_devices', 'post_status'=>'publish'));
            wp_set_object_terms($pid, array(intval($_POST['type_id'])), 'device_type');
            wp_set_object_terms($pid, array(intval($_POST['brand_id'])), 'device_brand');
            $count++;
        }
        wp_send_json_success(sprintf(__('Added %d devices.', 'computer-repair-shop'), $count));
    }

    // Service Addition
    function crs_add_service_callback() {
        check_ajax_referer( 'crs_devices_nonce', 'nonce' );
        $title = sanitize_text_field($_POST['title']);
        if($this->crs_post_title_exists($title, 'rep_services')) wp_send_json_error(sprintf(__('%s exists.', 'computer-repair-shop'), $title));
        $pid = wp_insert_post(array('post_title'=>$title, 'post_type'=>'rep_services', 'post_status'=>'publish'));
        wp_set_object_terms($pid, array(intval($_POST['type_id'])), 'service_type');
        wp_send_json_success(sprintf(__('%s added.', 'computer-repair-shop'), $title));
    }

    function crs_add_bulk_services_callback() {
        check_ajax_referer( 'crs_devices_nonce', 'nonce' );
        if(!$this->is_pro()) wp_send_json_error(__('Pro license required.', 'computer-repair-shop'));
        $services = array_filter(array_map('trim', explode("\n", $_POST['services'])));
        $count = 0;
        foreach($services as $s) {
            if($this->crs_post_title_exists($s, 'rep_services')) continue;
            $pid = wp_insert_post(array('post_title'=>$s, 'post_type'=>'rep_services', 'post_status'=>'publish'));
            wp_set_object_terms($pid, array(intval($_POST['type_id'])), 'service_type');
            $count++;
        }
        wp_send_json_success(sprintf(__('Added %d services.', 'computer-repair-shop'), $count));
    }

    function configure_device_options_modal() {
        global $WCRB_MANAGE_DEVICES;
        $output = '<div class="reveal large" id="configuredevicelabels" data-reveal>'.$WCRB_MANAGE_DEVICES->add_devices_tab_in_settings_body(true).'<button class="close-button" data-close type="button"><span>&times;</span></button></div>';
        return $output;
    }

    function taxonomy_modals_html() {
        $is_pro = $this->is_pro();
        $pro_msg = '<div class="callout success">'. esc_html__( 'Pro feature! Plugin activation required.', 'computer-repair-shop' ) .'</div>';

        $output = '<div class="reveal small" id="add-taxonomy-modal" data-reveal><h3>'.__('Add Term', 'computer-repair-shop').'</h3><form id="add-taxonomy-form"><input type="hidden" name="taxonomy" id="add-term-taxonomy"><input type="hidden" id="add-term-nonce" value="'.wp_create_nonce('crs_add_taxonomy').'"><label>'.__('Term Name', 'computer-repair-shop').'<input type="text" id="add-term-name" required></label><button class="button primary expanded">'.__('Add Term', 'computer-repair-shop').'</button></form><button class="close-button" data-close type="button"><span>&times;</span></button></div>';
        
        $output .= '<div class="reveal small" id="add-bulk-taxonomy-modal" data-reveal><h3>'.__('Add Bulk Terms', 'computer-repair-shop').'</h3>';
        if(!$is_pro) $output .= $pro_msg;
        else $output .= '<form id="add-bulk-taxonomy-form"><input type="hidden" name="taxonomy" id="bulk-term-taxonomy"><input type="hidden" id="bulk-term-nonce" value="'.wp_create_nonce('crs_add_bulk_taxonomy').'"><label>'.__('Enter one per line', 'computer-repair-shop').'<textarea id="bulk-term-names" rows="6" required></textarea></label><button class="button primary expanded">'.__('Add Terms', 'computer-repair-shop').'</button></form>';
        $output .= '<button class="close-button" data-close type="button"><span>&times;</span></button></div>';
        
        return $output;
    }

    function device_modals_html() {
        $is_pro = $this->is_pro();
        $pro_msg = '<div class="callout success">'. esc_html__( 'Pro feature! Plugin activation required.', 'computer-repair-shop' ) .'</div>';
        $types = get_terms(array('taxonomy'=>'device_type','hide_empty'=>false));
        $brands = get_terms(array('taxonomy'=>'device_brand','hide_empty'=>false));

        $output = '<div class="reveal small" id="add-device-modal" data-reveal><h3 id="device-modal-title">'.__('Add Device', 'computer-repair-shop').'</h3>';
        $output .= '<form id="add-device-form"><div class="grid-x grid-padding-x"><div class="medium-6 cell"><label>'.__('Type', 'computer-repair-shop').'<select id="device-add-type" required><option value="">--</option>';
        foreach($types as $t) $output .= '<option value="'.$t->term_id.'">'.$t->name.'</option>';
        $output .= '</select></label></div><div class="medium-6 cell"><label>'.__('Brand', 'computer-repair-shop').'<select id="device-add-brand" required><option value="">--</option>';
        foreach($brands as $b) $output .= '<option value="'.$b->term_id.'">'.$b->name.'</option>';
        $output .= '</select></label></div><div class="cell" id="device-input-single"><label>'.__('Name', 'computer-repair-shop').'<input type="text" id="device-model-name"></label></div>';
        
        $output .= '<div class="cell" id="device-input-bulk" style="display:none;">';
        if(!$is_pro) $output .= $pro_msg;
        else $output .= '<label>'.__('Names (one per line)', 'computer-repair-shop').'<textarea id="device-model-bulk" rows="5"></textarea></label>';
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
                            <i class="fas fa-copy"></i> ' . __( 'Copy', 'computer-repair-shop' ) . '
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
        $pro_msg = '<div class="callout success">'. esc_html__( 'Pro feature! Plugin activation required.', 'computer-repair-shop' ) .'</div>';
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
}
endif;