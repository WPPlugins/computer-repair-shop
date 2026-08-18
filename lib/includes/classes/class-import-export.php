<?php
/**
 * Imports & Exports Manager
 * Optimized for large datasets, Hierarchical Pricing, and "Strict Exclusivity" Logic.
 *
 * @package computer-repair-shop
 * @version 4.1238
 */
defined( 'ABSPATH' ) || exit;

add_action( 'init', function() {
    WCRB_IMPORT_EXPORTS::getInstance();
});

class WCRB_IMPORT_EXPORTS {
    private static $instance = null;
    
    public static function getInstance() {
        if ( self::$instance == null ) {
            self::$instance = new WCRB_IMPORT_EXPORTS();
        }
        return self::$instance;
    }

    public function __construct() {
        // Device AJAX
        add_action( 'wp_ajax_crs_import_init', array( $this, 'crs_import_init' ) );
        add_action( 'wp_ajax_crs_import_process_row', array( $this, 'crs_import_process_row' ) );
        add_action( 'wp_ajax_crs_export_init', array( $this, 'crs_export_init' ) );
        add_action( 'wp_ajax_crs_export_process_chunk', array( $this, 'crs_export_process_chunk' ) );
        // Services AJAX
        add_action( 'wp_ajax_crs_import_services_process_row', array( $this, 'crs_import_services_process_row' ) );
        add_action( 'wp_ajax_crs_export_services_init', array( $this, 'crs_export_services_init' ) );
        add_action( 'wp_ajax_crs_export_services_process_chunk', array( $this, 'crs_export_services_process_chunk' ) );
        // System
        add_action( 'wp_ajax_crs_final_download', array( $this, 'crs_final_download_callback' ) );
        add_action( 'admin_init', array( $this, 'handle_template_download' ) );
    }

    private function is_pro() {
        return ( function_exists( 'wc_rs_license_state' ) && wc_rs_license_state() );
    }

    /**
     * Centralized Industry Configuration with correct labels and CSV mapping
     */
    public function get_industry_configs() {
        $configs = array();
        $configs['default'] = array('devices' => 'cellphone-devices.csv', 'services' => 'cellphone-services.csv', 'label' => __('Cell Phone Repair', 'computer-repair-shop'));
        $configs['computer'] = array('devices' => 'computer-devices.csv', 'services' => 'computer-services.csv', 'label' => __('Computer Repair', 'computer-repair-shop'));
        $configs['drone'] = array('devices' => 'drone-devices.csv', 'services' => 'drone-services.csv', 'label' => __('Drone Repair', 'computer-repair-shop'));
        $configs['coffee_machine'] = array('devices' => 'coffee_machine-devices.csv', 'services' => 'coffee_machine-services.csv', 'label' => __('Coffee Machine Repair', 'computer-repair-shop'));
        $configs['car'] = array('devices' => 'auto-devices.csv', 'services' => 'auto-services.csv', 'label' => __('Auto Repair', 'computer-repair-shop'));
        $configs['bike'] = array('devices' => 'bike-devices.csv', 'services' => 'bike-services.csv', 'label' => __('Bike Repair', 'computer-repair-shop'));
        $configs['motorbike'] = array('devices' => 'motorbike-devices.csv', 'services' => 'motorbike-services.csv', 'label' => __('Motorbike Repair', 'computer-repair-shop'));
        $configs['smartwatch'] = array('devices' => 'smartwatch-devices.csv', 'services' => 'smartwatch-services.csv', 'label' => __('Smartwatch Repair', 'computer-repair-shop'));
        $configs['musical_instruments'] = array('devices' => 'musical_instruments-devices.csv', 'services' => 'musical_instruments-services.csv', 'label' => __('Musical Instruments', 'computer-repair-shop'));
        $configs['truck'] = array('devices' => 'truck-devices.csv', 'services' => 'truck-services.csv', 'label' => __('Truck Repair', 'computer-repair-shop'));
        $configs['electronics'] = array('devices' => 'electronics-devices.csv', 'services' => 'electronics-services.csv', 'label' => __('Electronics Repair', 'computer-repair-shop'));
        $configs['home_appliances'] = array('devices' => 'home_appliances-devices.csv', 'services' => 'home_appliances-services.csv', 'label' => __('Home Appliances', 'computer-repair-shop'));
        $configs['jewelry'] = array('devices' => 'jewelry-devices.csv', 'services' => 'jewelry-services.csv', 'label' => __('Jewelry Repair', 'computer-repair-shop'));
        $configs['wireless'] = array('devices' => 'wireless-devices.csv', 'services' => 'wireless-services.csv', 'label' => __('Wireless Repair', 'computer-repair-shop'));
        $configs['camera'] = array('devices' => 'camera-devices.csv', 'services' => 'camera-services.csv', 'label' => __('Camera Repair', 'computer-repair-shop'));
        $configs['power_tools'] = array('devices' => 'power_tools-devices.csv', 'services' => 'power_tools-services.csv', 'label' => __('Power Tools', 'computer-repair-shop'));
        $configs['heavy_equipment'] = array('devices' => 'heavy_equipment-devices.csv', 'services' => 'heavy_equipment-services.csv', 'label' => __('Heavy Equipment', 'computer-repair-shop'));
        $configs['shoe_leather'] = array('devices' => 'shoe_leather-devices.csv', 'services' => 'shoe_leather-services.csv', 'label' => __('Shoe/Leather Goods', 'computer-repair-shop'));
        $configs['medical_dental'] = array('devices' => 'medical_dental-devices.csv', 'services' => 'medical_dental-services.csv', 'label' => __('Medical & Dental', 'computer-repair-shop'));
        $configs['pos_terminal'] = array('devices' => 'pos_terminal-devices.csv', 'services' => 'pos_terminal-services.csv', 'label' => __('POS Terminal', 'computer-repair-shop'));
        $configs['ecu_auto_electronics'] = array('devices' => 'ecu_auto_electronics-devices.csv', 'services' => 'ecu_auto_electronics-services.csv', 'label' => __('ECU/Auto Electronics', 'computer-repair-shop'));
        $configs['guitar_electronics'] = array('devices' => 'guitar_electronics-devices.csv', 'services' => 'guitar_electronics-services.csv', 'label' => __('Guitar Electronics', 'computer-repair-shop'));
        $configs['hvac'] = array('devices' => 'hvac-devices.csv', 'services' => 'hvac-services.csv', 'label' => __('HVAC Repair', 'computer-repair-shop'));
        $configs['fitness_equipment'] = array('devices' => 'fitness_equipment-devices.csv', 'services' => 'fitness_equipment-services.csv', 'label' => __('Fitness Equipment', 'computer-repair-shop'));
        $configs['ebike_escooter'] = array('devices' => 'ebike_escooter-devices.csv', 'services' => 'ebike_escooter-services.csv', 'label' => __('e-Bike/Scooter', 'computer-repair-shop'));
        $configs['security_cctv'] = array('devices' => 'security_cctv-devices.csv', 'services' => 'security_cctv-services.csv', 'label' => __('Security/CCTV', 'computer-repair-shop'));
        $configs['3d_printer'] = array('devices' => '3d_printer-devices.csv', 'services' => '3d_printer-services.csv', 'label' => __('3D Printer Repair', 'computer-repair-shop'));
        $configs['medical_mobility'] = array('devices' => 'medical_mobility-devices.csv', 'services' => 'medical_mobility-services.csv', 'label' => __('Medical Mobility', 'computer-repair-shop'));
        return $configs;
    }

    public function imports_exports_functionality() {
        $_device_labels = get_device_labels_array();
        $is_pro = $this->is_pro();
        
        $device_singular = $_device_labels['device'];
        $device_plural   = $_device_labels['device_plural'];
        
        $back_url = admin_url( 'admin.php?page=wcrb_manage_devices_services' );
        $_back_label = sprintf( esc_html__( '%s and Services', 'computer-repair-shop' ), $device_plural );
        $industries = $this->get_industry_configs();

        ?>
        <div class="main-container computer-repair padding-right-twenty">
            <div class="crs-mgmt-header">
                <div class="grid-x align-middle">
                    <div class="auto cell">
                        <h1 class="margin-0"><?php echo sprintf( __( '%s & Services Import/Export', 'computer-repair-shop' ), $device_singular ); ?></h1>
                    </div>
                    <div class="shrink cell">
                        <a href="<?php echo $back_url; ?>" class="button secondary margin-0">
                            <i class="fas fa-arrow-left"></i> <?php echo $_back_label; ?>
                        </a>
                    </div>
                </div>

                <div class="crs-mgmt-grid topmargin-twentyfive">
                    <!-- DEVICE SYNC -->
                    <div class="crs-mgmt-card">
                        <label><?php echo sprintf( __('Import/Sync %s', 'computer-repair-shop'), $device_plural ); ?></label>
                        <?php if (!$is_pro): ?>
                            <div class="callout warning tiny" style="font-size:11px; margin-bottom:10px;"><strong><?php _e('Free Limit:', 'computer-repair-shop'); ?></strong> 100 <?php echo strtolower($device_plural); ?>.</div>
                        <?php endif; ?>
                        <input type="file" id="crs-import-file-device" accept=".csv" class="margin-bottom-ten">
                        <button id="crs-start-import-device" class="button tiny success margin-0"><i class="fas fa-sync"></i> <?php echo sprintf( __('Sync %s', 'computer-repair-shop'), $device_plural ); ?></button>
                        <hr>
                        <button id="crs-start-export-device" class="button tiny secondary margin-0"><i class="fas fa-download"></i> <?php echo sprintf( __('Export %s', 'computer-repair-shop'), $device_plural ); ?></button>
                    </div>

                    <!-- SERVICES SYNC -->
                    <div class="crs-mgmt-card">
                        <label><?php _e('Import/Sync Services', 'computer-repair-shop'); ?></label>
                        <?php if (!$is_pro): ?>
                            <div class="callout warning tiny" style="font-size:11px; margin-bottom:10px;"><strong><?php _e('Free Limit:', 'computer-repair-shop'); ?></strong> 100 services.</div>
                        <?php endif; ?>
                        <input type="file" id="crs-import-file-service" accept=".csv" class="margin-bottom-ten">
                        <button id="crs-start-import-service" class="button tiny success margin-0"><i class="fas fa-sync"></i> <?php _e('Sync Services', 'computer-repair-shop'); ?></button>
                        <hr>
                        <button id="crs-start-export-service" class="button tiny secondary margin-0"><i class="fas fa-download"></i> <?php _e('Export Services', 'computer-repair-shop'); ?></button>
                    </div>

                    <!-- TEMPLATES -->
                    <div class="crs-mgmt-card">
                        <label><?php _e('Download CSV Templates', 'computer-repair-shop'); ?></label>
                        <select id="crs-tpl-industry" class="margin-bottom-ten">
                            <?php foreach($industries as $key => $data): ?>
                                <option value="<?php echo $key; ?>"><?php echo $data['label']; ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="button-group">
                            <button type="button" class="button tiny primary margin-0" onclick="window.location.href='admin.php?page=wcrb_manage_devices_services&download_tpl=' + jQuery('#crs-tpl-industry').val() + '&tpl_type=devices'"><?php echo esc_html__( 'Models', 'computer-repair-shop' ); ?></button>
                            <button type="button" class="button tiny primary margin-0" onclick="window.location.href='admin.php?page=wcrb_manage_devices_services&download_tpl=' + jQuery('#crs-tpl-industry').val() + '&tpl_type=services'"><?php echo esc_html__( 'Services', 'computer-repair-shop' ); ?></button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid-x thewhitebg rounded shadow topmargin-twentyfive padding-twentyfive">
                <div class="large-12 cell">
                    <div id="crs-progress-wrapper" style="display:none; margin-bottom: 20px;">
                        <label><strong><?php _e('Progress:', 'computer-repair-shop'); ?> <span id="crs-progress-percent">0%</span></strong></label>
                        <div class="progress" style="height:15px; background:#eee; border-radius:8px; overflow:hidden;">
                            <div id="crs-progress-bar" class="progress-meter" style="width: 0%; background:#2271b1; height:100%;"></div>
                        </div>
                    </div>
                    <div id="crs-console" style="background: #1e1e1e; color: #00ff00; font-family: monospace; padding: 15px; height: 350px; overflow-y: scroll; border-radius: 4px; font-size: 13px; border: 5px solid #333;">
                        <div>> <?php _e('System ready...', 'computer-repair-shop'); ?></div>
                    </div>
                    <div id="crs-export-link-wrapper" class="topmargin-twenty" style="display:none;">
                        <a href="#" id="crs-download-csv-link" class="button success expanded large"><i class="fas fa-file-download"></i> <?php _e('Download CSV', 'computer-repair-shop'); ?></a>
                    </div>
                </div>
            </div>
        </div>

        <script>
        jQuery(document).ready(function($) {
            var rows = []; var total = 0; var done = 0;
            function log(msg, color) { var c = color || '#00ff00'; $('#crs-console').append('<div><span style="color:'+c+'">> '+msg+'</span></div>'); $('#crs-console').scrollTop($('#crs-console')[0].scrollHeight); }

            $('#crs-start-import-device').click(function() { startImport('#crs-import-file-device', 'crs_import_init', 'crs_import_process_row'); });
            $('#crs-start-import-service').click(function() { startImport('#crs-import-file-service', 'crs_import_init', 'crs_import_services_process_row'); });

            function startImport(inputSelector, initAction, processAction) {
                var file_data = $(inputSelector).prop('files')[0];
                if (!file_data) { alert('Select CSV'); return; }
                var form_data = new FormData();
                form_data.append('file', file_data);
                form_data.append('action', initAction);
                $('#crs-progress-wrapper').show(); $('#crs-export-link-wrapper').hide();
                log('Reading file...', '#ffae00');
                $.ajax({
                    url: ajaxurl, type: 'POST', data: form_data, processData: false, contentType: false,
                    success: function(res) {
                        if (res.success) {
                            rows = res.data.rows; total = rows.length; done = 0;
                            log('CSV Loaded. Processing ' + total + ' items...');
                            processNext(processAction);
                        }
                    }
                });
            }

            function processNext(action) {
                if (done >= total) { log('Sync Complete.', '#00ff00'); return; }
                $.ajax({
                    url: ajaxurl, type: 'POST',
                    data: { action: action, row: rows[done], nonce: '<?php echo wp_create_nonce("crs_import_nonce"); ?>' },
                    success: function(res) {
                        done++;
                        var p = Math.round((done / total) * 100);
                        $('#crs-progress-bar').css('width', p + '%');
                        $('#crs-progress-percent').text(p + '%');
                        if (res.success) { log(res.data.msg); } else { log(res.data, '#ff4444'); }
                        processNext(action);
                    }
                });
            }

            $('#crs-start-export-device').click(function() { runExport('crs_export_init', 'crs_export_process_chunk'); });
            $('#crs-start-export-service').click(function() { runExport('crs_export_services_init', 'crs_export_services_process_chunk'); });

            function runExport(initAction, chunkAction) {
                log('Gathering export data...', '#ffae00');
                $('#crs-export-link-wrapper').hide();
                $.post(ajaxurl, { action: initAction }, function(res) {
                    if(res.success) {
                        var ids = res.data.ids; var current = 0; var tempFile = res.data.temp_file;
                        function chunk() {
                            if (current >= ids.length) { log('Export ready.', '#00ff00'); $('#crs-export-link-wrapper').show(); $('#crs-download-csv-link').attr('href', ajaxurl + '?action=crs_final_download&file=' + tempFile); return; }
                            var batch = ids.slice(current, current + 10);
                            $.post(ajaxurl, { action: chunkAction, ids: batch, file: tempFile }, function() {
                                current += batch.length; log('Exported ' + current + '...'); chunk();
                            });
                        }
                        chunk();
                    }
                });
            }
        });
        </script>
        <?php
    }

    /** ... All processing methods (crs_import_services_process_row, etc) remain exactly as previously implemented ... **/
    public function crs_import_init() {
        if (empty($_FILES['file']['tmp_name'])) wp_send_json_error('No file');
        $rows = []; if (($h = fopen($_FILES['file']['tmp_name'], "r")) !== FALSE) { fgetcsv($h); while (($d = fgetcsv($h)) !== FALSE) { $rows[] = $d; } fclose($h); }
        wp_send_json_success(array('rows' => $rows));
    }

    public function crs_import_services_process_row() {
        check_ajax_referer( 'crs_import_nonce', 'nonce' );
        $row = $_POST['row']; $repair_name = sanitize_text_field($row[4]);
        if (empty($repair_name)) wp_send_json_error('Empty Row');
        if (!$this->is_pro()) {
            $count = wp_count_posts('rep_services');
            if (intval($count->publish) >= 100) wp_send_json_error('Free Limit Reached (100)');
        }
        $type_id  = $this->get_or_create_term($row[0], 'device_type');
        $brand_id = $this->get_or_create_term($row[1], 'device_brand');
        $device_id = (!empty($row[2])) ? $this->get_or_create_device($row[2], $type_id, $brand_id) : 0;
        $service_type_id = $this->get_or_create_term($row[3], 'service_type');
        global $wpdb;
        $service_id = $wpdb->get_var($wpdb->prepare("SELECT ID FROM $wpdb->posts WHERE post_title = %s AND post_type = 'rep_services' AND post_status != 'trash' LIMIT 1", $repair_name));
        if (!$service_id) { $service_id = wp_insert_post(array('post_title' => $repair_name, 'post_type' => 'rep_services', 'post_status' => 'publish')); }
        if ($service_id) {
            wp_set_object_terms($service_id, array((int)$service_type_id), 'service_type');
            update_post_meta($service_id, '_time_required', sanitize_text_field($row[6]));
            update_post_meta($service_id, '_warranty', sanitize_text_field($row[7]));
            if (empty(get_post_field('post_content', $service_id)) && !empty($row[8])) wp_update_post(array('ID' => $service_id, 'post_content' => wp_kses_post($row[8])));
            $price = floatval($row[5]);
            if (!empty($row[0]) || !empty($row[1]) || !empty($row[2])) {
                $this->apply_global_blocker($service_id);
                if (!empty($device_id)) { update_post_meta($service_id, 'device_price_' . $device_id, $price); update_post_meta($service_id, 'device_status_' . $device_id, 'active'); }
                elseif (!empty($brand_id)) { update_post_meta($service_id, 'brand_price_' . $brand_id, $price); update_post_meta($service_id, 'brand_status_' . $brand_id, 'active'); }
                else { update_post_meta($service_id, 'type_price_' . $type_id, $price); update_post_meta($service_id, 'type_status_' . $type_id, 'active'); }
                update_post_meta($service_id, '_cost', ''); 
            } else { update_post_meta($service_id, '_cost', $price); }
            if (!has_post_thumbnail($service_id) && !empty($row[9])) $this->sideload_image($row[9], $service_id, $repair_name);
            wp_send_json_success(array('msg' => "Synced: " . $repair_name));
        }
        wp_send_json_error('DB Error');
    }

    private function apply_global_blocker($service_id) {
        if (get_post_meta($service_id, '_crs_exclusivity_locked', true)) return;
        $types = get_terms(array('taxonomy' => 'device_type', 'fields' => 'ids', 'hide_empty' => false));
        foreach ($types as $tid) { update_post_meta($service_id, 'type_status_' . $tid, 'inactive'); }
        update_post_meta($service_id, '_crs_exclusivity_locked', '1');
    }

    public function crs_import_process_row() {
        check_ajax_referer( 'crs_import_nonce', 'nonce' );
        $row = $_POST['row']; $title = sanitize_text_field($row[3]);
        if (empty($title)) wp_send_json_error('Empty Row');
        if (!$this->is_pro()) {
            $count = wp_count_posts('rep_devices');
            if (intval($count->publish) >= 100) wp_send_json_error('Free Limit Reached');
        }
        global $wpdb;
        $post_id = $wpdb->get_var($wpdb->prepare("SELECT ID FROM $wpdb->posts WHERE post_title = %s AND post_type = 'rep_devices' AND post_status != 'trash' LIMIT 1", $title));
        if (!$post_id) { $post_id = wp_insert_post(array('post_title' => $title, 'post_type' => 'rep_devices', 'post_status' => 'publish')); }
        if ($post_id) {
            $type_id = $this->get_or_create_term($row[0], 'device_type');
            wp_set_object_terms($post_id, array((int)$type_id), 'device_type');
            $parent_brand_id = $this->get_or_create_term($row[1], 'device_brand');
            if (!empty($row[2])) { $sub_id = $this->get_or_create_term($row[2], 'device_brand', $parent_brand_id); wp_set_object_terms($post_id, array((int)$sub_id), 'device_brand'); }
            else { wp_set_object_terms($post_id, array((int)$parent_brand_id), 'device_brand'); }
            if (!has_post_thumbnail($post_id) && !empty($row[5])) $this->sideload_image($row[5], $post_id, $title);
            wp_send_json_success(array('msg' => "Synced: " . $title));
        }
        wp_send_json_error('DB Error');
    }

    private function get_or_create_term($name, $tax, $p = 0) {
        if (empty($name)) return 0; $t = term_exists($name, $tax, $p);
        if (!$t) $t = wp_insert_term($name, $tax, array('parent' => $p));
        return is_array($t) ? $t['term_id'] : $t;
    }

    private function get_or_create_device($title, $tid, $bid) {
        global $wpdb; $id = $wpdb->get_var($wpdb->prepare("SELECT ID FROM $wpdb->posts WHERE post_title = %s AND post_type = 'rep_devices' LIMIT 1", $title));
        if (!$id) { $id = wp_insert_post(array('post_title' => $title, 'post_type' => 'rep_devices', 'post_status' => 'publish')); wp_set_object_terms($id, array((int)$tid), 'device_type'); wp_set_object_terms($id, array((int)$bid), 'device_brand'); }
        return $id;
    }

    private function sideload_image($url, $pid, $title) {
        require_once(ABSPATH . 'wp-admin/includes/media.php'); require_once(ABSPATH . 'wp-admin/includes/file.php'); require_once(ABSPATH . 'wp-admin/includes/image.php');
        add_filter('https_ssl_verify', '__return_false'); $att_id = media_sideload_image($url, $pid, $title, 'id');
        if (!is_wp_error($att_id)) set_post_thumbnail($pid, $att_id);
    }

    public function crs_export_services_init() {
        $ids = get_posts(array('post_type' => 'rep_services', 'fields' => 'ids', 'posts_per_page' => $this->is_pro() ? -1 : 20, 'post_status' => 'publish'));
        $file = 'services_export_' . time() . '.csv'; $path = wp_upload_dir()['basedir'] . DS . $file;
        $fp = fopen($path, 'w'); fputcsv($fp, array('Type', 'Brand', 'Device', 'Repair Category', 'Repair Name', 'Price', 'Duration (mins)', 'Warranty', 'Description', 'Image')); fclose($fp);
        wp_send_json_success(array('ids' => $ids, 'temp_file' => $file));
    }

    public function crs_export_services_process_chunk() {
        global $wpdb; $path = wp_upload_dir()['basedir'] . DS . sanitize_file_name($_POST['file']); $fp = fopen($path, 'a');
        foreach ($_POST['ids'] as $id) {
            $cat = wp_get_post_terms($id, 'service_type', array('fields' => 'names'));
            $title = get_the_title($id); $base_price = (float)get_post_meta($id, '_cost', true);
            $dur = get_post_meta($id, '_time_required', true); $war = get_post_meta($id, '_warranty', true);
            $desc = get_post_field('post_content', $id); $img = get_the_post_thumbnail_url($id, 'full');
            fputcsv($fp, array('', '', '', $cat[0]??'', $title, $base_price, $dur, $war, $desc, $img));
            $meta = $wpdb->get_results($wpdb->prepare("SELECT meta_key, meta_value FROM {$wpdb->postmeta} WHERE post_id = %d AND (meta_key LIKE 'type_price_%' OR meta_key LIKE 'brand_price_%' OR meta_key LIKE 'device_price_%')", $id));
            foreach ($meta as $m) {
                $oprice = (float)$m->meta_value; if ($oprice <= 0 || $oprice === $base_price) continue;
                if (strpos($m->meta_key, 'type_price_') === 0) { $t = get_term(str_replace('type_price_', '', $m->meta_key), 'device_type'); if ($t && !is_wp_error($t)) fputcsv($fp, array($t->name, '', '', $cat[0]??'', $title, $oprice, $dur, $war, $desc, $img)); }
                elseif (strpos($m->meta_key, 'brand_price_') === 0) { $b = get_term(str_replace('brand_price_', '', $m->meta_key), 'device_brand'); if ($b && !is_wp_error($b)) fputcsv($fp, array('', $b->name, '', $cat[0]??'', $title, $oprice, $dur, $war, $desc, $img)); }
                elseif (strpos($m->meta_key, 'device_price_') === 0) { $did = str_replace('device_price_', '', $m->meta_key); $dp = get_post($did); if ($dp) { $dt = wp_get_post_terms($did, 'device_type', array('fields' => 'names')); $db = wp_get_post_terms($did, 'device_brand', array('fields' => 'names')); fputcsv($fp, array($dt[0]??'', $db[0]??'', $dp->post_title, $cat[0]??'', $title, $oprice, $dur, $war, $desc, $img)); } }
            }
        }
        fclose($fp); wp_send_json_success();
    }

    public function crs_export_init() {
        $ids = get_posts(array('post_type' => 'rep_devices', 'fields' => 'ids', 'posts_per_page' => $this->is_pro() ? -1 : 20, 'post_status' => 'publish'));
        $file = 'devices_export_' . time() . '.csv'; $path = wp_upload_dir()['basedir'] . DS . $file;
        $fp = fopen($path, 'w'); fputcsv($fp, array('Type', 'Brand', 'Sub Brand', 'Device', 'Description', 'Image')); fclose($fp);
        wp_send_json_success(array('ids' => $ids, 'temp_file' => $file));
    }

    public function crs_export_process_chunk() {
        $path = wp_upload_dir()['basedir'] . DS . sanitize_file_name($_POST['file']); $fp = fopen($path, 'a');
        foreach ($_POST['ids'] as $id) {
            $t = wp_get_post_terms($id, 'device_type', array('fields' => 'names')); $bt = wp_get_post_terms($id, 'device_brand'); $b = ""; $sb = "";
            if (!empty($bt)) { $term = $bt[0]; if ($term->parent != 0) { $sb = $term->name; $p = get_term($term->parent, 'device_brand'); $b = $p->name; } else { $b = $term->name; } }
            fputcsv($fp, array($t[0]??'', $b, $sb, get_the_title($id), get_post_field('post_content', $id), get_the_post_thumbnail_url($id, 'full')));
        }
        fclose($fp); wp_send_json_success();
    }

    public function crs_final_download_callback() {
        $path = wp_upload_dir()['basedir'] . DS . sanitize_file_name($_GET['file']);
        if (file_exists($path)) { header('Content-Type: text/csv'); header('Content-Disposition: attachment; filename="'.basename($path).'"'); readfile($path); unlink($path); exit; }
    }

    public function handle_template_download() {
        if (isset($_GET['download_tpl'])) {
            $key = sanitize_key($_GET['download_tpl']); $type = sanitize_key($_GET['tpl_type']);
            $industries = $this->get_industry_configs();
            $filename = ($type === 'devices') ? $industries[$key]['devices'] : $industries[$key]['services'];
            $f = WC_COMPUTER_REPAIR_SHOP_DIR . 'assets' . DS . 'demodata' . DS . $filename;
            if (file_exists($f)) { header('Content-Type: text/csv'); header('Content-Disposition: attachment; filename="'.basename($f).'"'); readfile($f); exit; }
        }
    }
}