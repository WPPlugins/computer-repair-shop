<?php
/**
 * Imports & Exports Manager (Engine)
 * v4.1268 - Fully Secured and Audited
 */
defined( 'ABSPATH' ) || exit;

add_action( 'init', function() { WCRB_IMPORT_EXPORTS::getInstance(); });

class WCRB_IMPORT_EXPORTS {
    private static $instance = null;
    public static function getInstance() { if ( self::$instance == null ) { self::$instance = new WCRB_IMPORT_EXPORTS(); } return self::$instance; }

    public function __construct() {
        $actions = [
            'crs_import_init', 'crs_import_process_row', 'crs_export_init', 'crs_export_process_chunk',
            'crs_import_services_process_row', 'crs_export_services_init', 'crs_export_services_process_chunk',
            'crs_final_download'
        ];
        foreach ( $actions as $action ) {
            add_action( 'wp_ajax_' . $action, array( $this, $action . '_callback' ) );
        }
        add_action( 'admin_init', array( $this, 'handle_template_download' ) );
    }

    private function check_security() {
        if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error( __( 'Unauthorized.', 'computer-repair-shop' ) ); }
        check_ajax_referer( 'crs_import_nonce', 'nonce' );
    }

    private function is_pro() { return ( function_exists( 'wc_rs_license_state' ) && wc_rs_license_state() ); }

    public function get_industry_configs() {
        return array(
            'default' => array('devices' => 'cellphone-devices.csv', 'services' => 'cellphone-services.csv', 'label' => __('Cell Phone Repair', 'computer-repair-shop')),
            'car' => array('devices' => 'auto-devices.csv', 'services' => 'auto-services.csv', 'label' => __('Auto Repair', 'computer-repair-shop')),
            'computer' => array('devices' => 'computer-devices.csv', 'services' => 'computer-services.csv', 'label' => __('Computer Repair', 'computer-repair-shop')),
            'drone' => array('devices' => 'drone-devices.csv', 'services' => 'drone-services.csv', 'label' => __('Drone Repair', 'computer-repair-shop')),
            'coffee_machine' => array('devices' => 'coffee_machine-devices.csv', 'services' => 'coffee_machine-services.csv', 'label' => __('Coffee Machine Repair', 'computer-repair-shop')),
            'bike' => array('devices' => 'bike-devices.csv', 'services' => 'bike-services.csv', 'label' => __('Bike Repair', 'computer-repair-shop')),
            'motorbike' => array('devices' => 'motorbike-devices.csv', 'services' => 'motorbike-services.csv', 'label' => __('Motorbike Repair', 'computer-repair-shop')),
            'smartwatch' => array('devices' => 'smartwatch-devices.csv', 'services' => 'smartwatch-services.csv', 'label' => __('Smartwatch Repair', 'computer-repair-shop')),
            'musical_instruments' => array('devices' => 'musical_instruments-devices.csv', 'services' => 'musical_instruments-services.csv', 'label' => __('Musical Instruments', 'computer-repair-shop')),
            'truck' => array('devices' => 'truck-devices.csv', 'services' => 'truck-services.csv', 'label' => __('Truck Repair', 'computer-repair-shop')),
            'electronics' => array('devices' => 'electronics-devices.csv', 'services' => 'electronics-services.csv', 'label' => __('Electronics Repair', 'computer-repair-shop')),
            'home_appliances' => array('devices' => 'home_appliances-devices.csv', 'services' => 'home_appliances-services.csv', 'label' => __('Home Appliances', 'computer-repair-shop')),
            'jewelry' => array('devices' => 'jewelry-devices.csv', 'services' => 'jewelry-services.csv', 'label' => __('Jewelry Repair', 'computer-repair-shop')),
            'wireless' => array('devices' => 'wireless-devices.csv', 'services' => 'wireless-services.csv', 'label' => __('Wireless Repair', 'computer-repair-shop')),
            'camera' => array('devices' => 'camera-devices.csv', 'services' => 'camera-services.csv', 'label' => __('Camera Repair', 'computer-repair-shop')),
            'power_tools' => array('devices' => 'power_tools-devices.csv', 'services' => 'power_tools-services.csv', 'label' => __('Power Tools', 'computer-repair-shop')),
            'heavy_equipment' => array('devices' => 'heavy_equipment-devices.csv', 'services' => 'heavy_equipment-services.csv', 'label' => __('Heavy Equipment', 'computer-repair-shop')),
            'shoe_leather' => array('devices' => 'shoe_leather-devices.csv', 'services' => 'shoe_leather-services.csv', 'label' => __('Shoe/Leather Goods', 'computer-repair-shop')),
            'medical_dental' => array('devices' => 'medical_dental-devices.csv', 'services' => 'medical_dental-services.csv', 'label' => __('Medical & Dental', 'computer-repair-shop')),
            'pos_terminal' => array('devices' => 'pos_terminal-devices.csv', 'services' => 'pos_terminal-services.csv', 'label' => __('POS Terminal', 'computer-repair-shop')),
            'ecu_auto_electronics' => array('devices' => 'ecu_auto_electronics-devices.csv', 'services' => 'ecu_auto_electronics-services.csv', 'label' => __('ECU/Auto Electronics', 'computer-repair-shop')),
            'guitar_electronics' => array('devices' => 'guitar_electronics-devices.csv', 'services' => 'guitar_electronics-services.csv', 'label' => __('Guitar Electronics', 'computer-repair-shop')),
            'hvac' => array('devices' => 'hvac-devices.csv', 'services' => 'hvac-services.csv', 'label' => __('HVAC Repair', 'computer-repair-shop')),
            'fitness_equipment' => array('devices' => 'fitness_equipment-devices.csv', 'services' => 'fitness_equipment-services.csv', 'label' => __('Fitness Equipment', 'computer-repair-shop')),
            'ebike_escooter' => array('devices' => 'ebike_escooter-devices.csv', 'services' => 'ebike_escooter-services.csv', 'label' => __('e-Bike/Scooter', 'computer-repair-shop')),
            'security_cctv' => array('devices' => 'security_cctv-devices.csv', 'services' => 'security_cctv-services.csv', 'label' => __('Security/CCTV', 'computer-repair-shop')),
            '3d_printer' => array('devices' => '3d_printer-devices.csv', 'services' => '3d_printer-services.csv', 'label' => __('3D Printer Repair', 'computer-repair-shop')),
            'medical_mobility' => array('devices' => 'medical_mobility-devices.csv', 'services' => 'medical_mobility-services.csv', 'label' => __('Medical Mobility', 'computer-repair-shop')),
        );
    }

    public function imports_exports_functionality() {
        $_device_labels = get_device_labels_array();
        $is_pro = $this->is_pro();
        $device_plural = $_device_labels['device_plural'];
        $nonce = wp_create_nonce( 'crs_import_nonce' );
        $industries = $this->get_industry_configs();

        ?>
        <div class="main-container computer-repair padding-right-twenty">
            <div class="crs-mgmt-header">
                <div class="grid-x align-middle">
                    <div class="auto cell"><h1><?php echo esc_html( sprintf( /* translators: %s: device label from Settings (e.g. "Model") */ __( '%s & Services Import/Export', 'computer-repair-shop' ), $_device_labels['device'] ) ); ?></h1></div>
                    <div class="shrink cell"><a href="<?php echo esc_url( admin_url( 'admin.php?page=wcrb_manage_devices_services' ) ); ?>" class="button secondary margin-0"><i class="fas fa-arrow-left"></i> <?php esc_html_e( 'Back', 'computer-repair-shop' ); ?></a></div>
                </div>
                <div class="crs-mgmt-grid topmargin-twentyfive">
                    <div class="crs-mgmt-card">
                        <label><?php echo esc_html( sprintf( /* translators: %s: plural device label from Settings (e.g. "Models") */ __( 'Import/Sync %s', 'computer-repair-shop' ), $device_plural ) ); ?></label>
                        <input type="file" id="crs-import-file-device" accept=".csv" class="margin-bottom-ten">
                        <button id="crs-start-import-device" class="button tiny success margin-0"><i class="fas fa-sync"></i> <?php esc_html_e( 'Sync', 'computer-repair-shop' ); ?></button>
                        <hr><button id="crs-start-export-device" class="button tiny secondary margin-0"><i class="fas fa-download"></i> <?php esc_html_e( 'Export', 'computer-repair-shop' ); ?></button>
                    </div>
                    <div class="crs-mgmt-card">
                        <label><?php esc_html_e( 'Import/Sync Services', 'computer-repair-shop' ); ?></label>
                        <input type="file" id="crs-import-file-service" accept=".csv" class="margin-bottom-ten">
                        <button id="crs-start-import-service" class="button tiny success margin-0"><i class="fas fa-sync"></i> <?php esc_html_e( 'Sync', 'computer-repair-shop' ); ?></button>
                        <hr><button id="crs-start-export-service" class="button tiny secondary margin-0"><i class="fas fa-download"></i> <?php esc_html_e( 'Export', 'computer-repair-shop' ); ?></button>
                    </div>
                    <div class="crs-mgmt-card">
                        <label><?php esc_html_e( 'Download Templates', 'computer-repair-shop' ); ?></label>
                        <select id="crs-tpl-industry" class="margin-bottom-ten">
                            <?php foreach ( $industries as $key => $data ) : ?>
                                <option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $data['label'] ); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="button-group">
                            <button type="button" class="button tiny primary margin-0" onclick="window.location.href='admin.php?page=wcrb_manage_devices_services&download_tpl=' + jQuery('#crs-tpl-industry').val() + '&tpl_type=devices'"><?php esc_html_e( 'Models', 'computer-repair-shop' ); ?></button>
                            <button type="button" class="button tiny primary margin-0" onclick="window.location.href='admin.php?page=wcrb_manage_devices_services&download_tpl=' + jQuery('#crs-tpl-industry').val() + '&tpl_type=services'"><?php esc_html_e( 'Services', 'computer-repair-shop' ); ?></button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="grid-x thewhitebg rounded shadow topmargin-twentyfive padding-twentyfive">
                <div class="large-12 cell">
                    <div id="crs-progress-wrapper" style="display:none; margin-bottom: 20px;">
                        <label><strong>Progress: <span id="crs-progress-percent">0%</span></strong></label>
                        <div class="progress" style="height:15px; background:#eee; border-radius:8px; overflow:hidden;"><div id="crs-progress-bar" class="progress-meter" style="width: 0%; background:#2271b1; height:100%;"></div></div>
                    </div>
                    <div id="crs-console" style="background: #1e1e1e; color: #00ff00; font-family: monospace; padding: 15px; height: 350px; overflow-y: scroll; border-radius: 4px; font-size: 13px; border: 5px solid #333;"><div>> <?php esc_html_e( 'System ready...', 'computer-repair-shop' ); ?></div></div>
                    <div id="crs-export-link-wrapper" class="topmargin-twenty" style="display:none;"><a href="#" id="crs-download-csv-link" class="button success expanded large"><?php esc_html_e( 'Download CSV', 'computer-repair-shop' ); ?></a></div>
                </div>
            </div>
        </div>
        <script>
        jQuery(document).ready(function($) {
            var rows = []; var total = 0; var done = 0; var nonce = '<?php echo esc_js( $nonce ); ?>';
            function log(msg, color) { var c = color || '#00ff00'; $('#crs-console').append('<div>> '+msg+'</div>'); $('#crs-console').scrollTop($('#crs-console')[0].scrollHeight); }
            $('#crs-start-import-device').click(function() { start('crs_import_init', 'crs_import_process_row', '#crs-import-file-device'); });
            $('#crs-start-import-service').click(function() { start('crs_import_init', 'crs_import_services_process_row', '#crs-import-file-service'); });
            function start(init, proc, input) {
                var f = $(input).prop('files')[0]; if (!f) return alert('Select CSV');
                var fd = new FormData(); fd.append('file', f); fd.append('action', init); fd.append('nonce', nonce);
                $('#crs-progress-wrapper').show(); log('Reading file...', '#ffae00');
                $.ajax({ url: ajaxurl, type: 'POST', data: fd, processData: false, contentType: false, success: function(r) { if (r.success) { rows = r.data.rows; total = rows.length; done = 0; log('Processing ' + total + ' items...'); process(proc); } else { alert(r.data); } } });
            }
            function process(act) {
                if (done >= total) return log('Complete.', '#00ff00');
                $.ajax({ url: ajaxurl, type: 'POST', data: { action: act, row: rows[done], nonce: nonce }, success: function(r) { 
                    done++; var p = Math.round((done / total) * 100); $('#crs-progress-bar').css('width', p + '%'); $('#crs-progress-percent').text(p + '%');
                    if (r.success) log(r.data.msg); else log(r.data, '#ff4444'); process(act); 
                } });
            }
            $('#crs-start-export-device').click(function() { runExp('crs_export_init', 'crs_export_process_chunk'); });
            $('#crs-start-export-service').click(function() { runExp('crs_export_services_init', 'crs_export_services_process_chunk'); });
            function runExp(init, chunkAct) {
                log('Gathering Data...', '#ffae00'); $('#crs-export-link-wrapper').hide();
                $.post(ajaxurl, { action: init, nonce: nonce }, function(r) { if(r.success) { var ids = r.data.ids; var cur = 0; var file = r.data.temp_file;
                    function chunk() { if (cur >= ids.length) { log('Ready.', '#00ff00'); $('#crs-export-link-wrapper').show(); $('#crs-download-csv-link').attr('href', ajaxurl + '?action=crs_final_download&file=' + file + '&nonce=' + nonce); return; }
                    var batch = ids.slice(cur, cur + 10); $.post(ajaxurl, { action: chunkAct, ids: batch, file: file, nonce: nonce }, function() { cur += batch.length; log('Exported ' + cur + '...'); chunk(); });
                    } chunk();
                } else { alert(r.data); } });
            }
        });
        </script>
        <?php
    }

    public function crs_import_init_callback() {
        $this->check_security();

        if ( empty( $_FILES['file']['tmp_name'] ) ) {
            wp_send_json_error( 'No file' );
        }

        // Only accept a genuine multipart upload of a .csv — the tmp_name is used
        // as a path below, so it must not be attacker-chosen.
        $tmp = $_FILES['file']['tmp_name'];
        $ext = strtolower( (string) pathinfo( isset( $_FILES['file']['name'] ) ? $_FILES['file']['name'] : '', PATHINFO_EXTENSION ) );

        if ( ! is_uploaded_file( $tmp ) || 'csv' !== $ext ) {
            wp_send_json_error( 'Please upload a valid .csv file.' );
        }

        $rows = array();

        if ( ( $h = fopen( $tmp, 'r' ) ) !== false ) {
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- reading the upload's temp file, which WP_Filesystem does not manage.
            fgetcsv( $h );
            while ( ( $d = fgetcsv( $h ) ) !== false ) {
                $rows[] = $d;
            }
            fclose( $h );
        }

        wp_send_json_success( array( 'rows' => $rows ) );
    }
    public function crs_import_services_process_row_callback() {
        $this->check_security(); $row = $_POST['row']; $repair_name = sanitize_text_field($row[4]); if (empty($repair_name)) wp_send_json_error('Empty Row');
        if (!$this->is_pro()) { $count = wp_count_posts('rep_services'); if (intval($count->publish) >= 100) wp_send_json_error('Free Limit Reached'); }
        $type_id = $this->get_or_create_term($row[0], 'device_type'); $brand_id = $this->get_or_create_term($row[1], 'device_brand');
        $device_id = (!empty($row[2])) ? $this->get_or_create_device($row[2], $type_id, $brand_id) : 0;
        $service_type_id = $this->get_or_create_term($row[3], 'service_type');
        global $wpdb; $service_id = $wpdb->get_var($wpdb->prepare("SELECT ID FROM $wpdb->posts WHERE post_title = %s AND post_type = 'rep_services' LIMIT 1", $repair_name));
        if (!$service_id) $service_id = wp_insert_post(array('post_title' => $repair_name, 'post_type' => 'rep_services', 'post_status' => 'publish'));
        if ($service_id) {
            update_post_meta($service_id, '_time_required', sanitize_text_field($row[6])); update_post_meta($service_id, '_warranty', sanitize_text_field($row[7]));
            if (empty(get_post_field('post_content', $service_id)) && !empty($row[8])) wp_update_post(array('ID' => $service_id, 'post_content' => wp_kses_post($row[8])));
            $price = floatval($row[5]);
            if (!empty($row[0]) || !empty($row[1]) || !empty($row[2])) {
                $this->apply_global_blocker($service_id);
                if (!empty($device_id)) { update_post_meta($service_id, 'device_price_' . $device_id, $price); update_post_meta($service_id, 'device_status_' . $device_id, 'active'); }
                elseif (!empty($brand_id)) { $brand_key = ($type_id ? $type_id . '_' : '') . $brand_id; update_post_meta($service_id, 'brand_price_' . $brand_key, $price); update_post_meta($service_id, 'brand_status_' . $brand_key, 'active'); }
                else { update_post_meta($service_id, 'type_price_' . $type_id, $price); update_post_meta($service_id, 'type_status_' . $type_id, 'active'); }
                update_post_meta($service_id, '_cost', ''); 
            } else { update_post_meta($service_id, '_cost', $price); }
            if (!has_post_thumbnail($service_id) && !empty($row[9])) $this->sideload_image($row[9], $service_id, $repair_name);
            wp_send_json_success(array('msg' => "Synced: " . $repair_name));
        }
        wp_send_json_error('DB Error');
    }
    public function crs_import_process_row_callback() {
        $this->check_security(); $row = $_POST['row']; $title = sanitize_text_field($row[3]); if (empty($title)) wp_send_json_error('Empty Row');
        global $wpdb; $post_id = $wpdb->get_var($wpdb->prepare("SELECT ID FROM $wpdb->posts WHERE post_title = %s AND post_type = 'rep_devices' LIMIT 1", $title));
        if (!$post_id) $post_id = wp_insert_post(array('post_title' => $title, 'post_type' => 'rep_devices', 'post_status' => 'publish'));
        if ($post_id) {
            $type_id = $this->get_or_create_term($row[0], 'device_type'); wp_set_object_terms($post_id, array((int)$type_id), 'device_type');
            $parent_brand_id = $this->get_or_create_term($row[1], 'device_brand');
            if (!empty($row[2])) { $sub_id = $this->get_or_create_term($row[2], 'device_brand', $parent_brand_id); wp_set_object_terms($post_id, array((int)$sub_id), 'device_brand'); }
            else { wp_set_object_terms($post_id, array((int)$parent_brand_id), 'device_brand'); }
            if (!has_post_thumbnail($post_id) && !empty($row[5])) $this->sideload_image($row[5], $post_id, $title);
            wp_send_json_success(array('msg' => "Synced: " . $title));
        }
        wp_send_json_error('DB Error');
    }
    public function crs_export_init_callback() { $this->check_security(); $is_pro = $this->is_pro(); $ids = get_posts(array('post_type' => 'rep_devices', 'fields' => 'ids', 'posts_per_page' => $is_pro ? -1 : 20, 'post_status' => 'publish')); $file = 'crs_export_' . wp_generate_password(8, false) . '_' . time() . '.csv'; $path = wp_upload_dir()['basedir'] . DS . $file; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- real CSV in uploads, opened plain so fputcsv can append chunks later; WP_Filesystem has no append-stream API.
        $fp = fopen($path, 'w'); fputcsv($fp, array('Type', 'Brand', 'Sub Brand', 'Device', 'Description', 'Image')); fclose($fp); wp_send_json_success(array('ids' => $ids, 'temp_file' => $file)); }
    public function crs_export_services_init_callback() { $this->check_security(); $ids = get_posts(array('post_type' => 'rep_services', 'fields' => 'ids', 'posts_per_page' => $this->is_pro() ? -1 : 20, 'post_status' => 'publish')); $file = 'services_export_' . wp_generate_password(8, false) . '_' . time() . '.csv'; $path = wp_upload_dir()['basedir'] . DS . $file; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- real CSV in uploads, opened plain so fputcsv can append chunks later; WP_Filesystem has no append-stream API.
        $fp = fopen($path, 'w'); fputcsv($fp, array('Type', 'Brand', 'Device', 'Repair Category', 'Repair Name', 'Price', 'Duration (mins)', 'Warranty', 'Description', 'Image')); fclose($fp); wp_send_json_success(array('ids' => $ids, 'temp_file' => $file)); }
    public function crs_export_process_chunk_callback() {
        $this->check_security(); $path = wp_upload_dir()['basedir'] . DS . sanitize_file_name($_POST['file']); if ( ! str_ends_with($path, '.csv') || ! file_exists($path) ) wp_send_json_error('Invalid File');
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- appending one chunk per request to the export CSV; WP_Filesystem has no append-stream API.
        $fp = fopen($path, 'a');
        foreach ($_POST['ids'] as $id) {
            if ( ! current_user_can( 'edit_post', $id ) ) continue;
            $t = wp_get_post_terms($id, 'device_type', array('fields' => 'names'));
            $bt = wp_get_post_terms($id, 'device_brand');
            $b = ""; $sb = "";
            if (!empty($bt)) { $term = $bt[0]; if ($term->parent != 0) { $sb = $term->name; $p = get_term($term->parent, 'device_brand'); $b = $p->name; } else { $b = $term->name; } }
            fputcsv($fp, array($t[0]??'', $b, $sb, get_the_title($id), get_post_field('post_content', $id), get_the_post_thumbnail_url($id, 'full')));
        }
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- closes the append stream opened above; same WP_Filesystem limitation.
        fclose($fp); wp_send_json_success();
    }
    public function crs_export_services_process_chunk_callback() {
        $this->check_security(); global $wpdb; $path = wp_upload_dir()['basedir'] . DS . sanitize_file_name($_POST['file']); if ( ! str_ends_with($path, '.csv') || ! file_exists($path) ) wp_send_json_error('Invalid File');
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- appending one chunk per request to the export CSV; WP_Filesystem has no append-stream API.
        $fp = fopen($path, 'a'); foreach ($_POST['ids'] as $id) { if ( ! current_user_can( 'edit_post', $id ) ) continue; $cat = wp_get_post_terms($id, 'service_type', array('fields' => 'names')); $title = get_the_title($id); $base_price = (float)get_post_meta($id, '_cost', true); $dur = get_post_meta($id, '_time_required', true); $war = get_post_meta($id, '_warranty', true); $desc = get_post_field('post_content', $id); $img = get_the_post_thumbnail_url($id, 'full'); fputcsv($fp, array('', '', '', $cat[0]??'', $title, $base_price, $dur, $war, $desc, $img)); $meta = $wpdb->get_results($wpdb->prepare(
	// phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.LikeWildcardsInQuery -- the % wildcards are passed as placeholders via $wpdb->esc_like(); the sniff cannot see them across arguments.
	"SELECT meta_key, meta_value FROM {$wpdb->postmeta} WHERE post_id = %d AND (meta_key LIKE %s OR meta_key LIKE %s OR meta_key LIKE %s)",
	$id,
	$wpdb->esc_like( 'type_price_' ) . '%',
	$wpdb->esc_like( 'brand_price_' ) . '%',
	$wpdb->esc_like( 'device_price_' ) . '%'
)); foreach ($meta as $m) { $oprice = (float)$m->meta_value; if ($oprice <= 0 || $oprice === $base_price) continue; if (strpos($m->meta_key, 'type_price_') === 0) { $t = get_term(str_replace('type_price_', '', $m->meta_key), 'device_type'); if ($t && !is_wp_error($t)) fputcsv($fp, array($t->name, '', '', $cat[0]??'', $title, $oprice, $dur, $war, $desc, $img)); } elseif (strpos($m->meta_key, 'brand_price_') === 0) { $rest = substr($m->meta_key, 12); $btid = 0; $bid = $rest; if (strpos($rest, '_') !== false) { list($btid, $bid) = explode('_', $rest, 2); } $b = get_term($bid, 'device_brand'); if ($b && !is_wp_error($b)) { $tname = ""; if ($btid) { $tt = get_term($btid, 'device_type'); if ($tt && !is_wp_error($tt)) { $tname = $tt->name; } } else { $devices = get_posts(array('post_type' => 'rep_devices', 'posts_per_page' => 1, 'tax_query' => array(array('taxonomy' => 'device_brand', 'field' => 'term_id', 'terms' => $bid)))); if($devices) { $dt = wp_get_post_terms($devices[0]->ID, 'device_type', array('fields' => 'names')); $tname = $dt[0] ?? ""; } } fputcsv($fp, array($tname, $b->name, '', $cat[0]??'', $title, $oprice, $dur, $war, $desc, $img)); } } elseif (strpos($m->meta_key, 'device_price_') === 0) { $did = str_replace('device_price_', '', $m->meta_key); $dp = get_post($did); if ($dp) { $dt = wp_get_post_terms($did, 'device_type', array('fields' => 'names')); $db = wp_get_post_terms($did, 'device_brand', array('fields' => 'names')); fputcsv($fp, array($dt[0]??'', $db[0]??'', $dp->post_title, $cat[0]??'', $title, $oprice, $dur, $war, $desc, $img)); } } } } // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- closing the append stream above; same WP_Filesystem limitation.
        fclose($fp); wp_send_json_success();
    }
    public function crs_final_download_callback() {
        $this->check_security(); $file = sanitize_file_name( $_GET['file'] ); $path = wp_upload_dir()['basedir'] . DS . $file;
        if ( ! str_starts_with($file, 'crs_export_') && ! str_starts_with($file, 'services_export_') ) wp_die('Access denied.');
        if ( file_exists($path) && str_ends_with($file, '.csv') ) { if ( ob_get_level() ) ob_end_clean(); header( 'Content-Type: text/csv' ); header( 'Content-Disposition: attachment; filename="'.$file.'"' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- streams the generated CSV to the browser; WP_Filesystem cannot write to the response.
            readfile($path); wp_delete_file($path); exit; }
    }
    public function handle_template_download() {
        if (isset($_GET['download_tpl'])) {
            if ( ! current_user_can( 'manage_options' ) ) wp_die('Access denied.'); $key = sanitize_key($_GET['download_tpl']); $type = sanitize_key($_GET['tpl_type']); $industries = $this->get_industry_configs(); $filename = ($type === 'devices') ? $industries[$key]['devices'] : $industries[$key]['services']; $f = WC_COMPUTER_REPAIR_SHOP_DIR . 'assets' . DS . 'demodata' . DS . $filename; if (file_exists($f)) { header('Content-Type: text/csv'); header('Content-Disposition: attachment; filename="'.basename($f).'"'); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- streams a bundled template CSV to the browser; WP_Filesystem cannot write to the response.
                readfile($f); exit; }
        }
    }
    private function apply_global_blocker($sid) { if (get_post_meta($sid, '_crs_exclusivity_locked', true)) return; $types = get_terms(array('taxonomy' => 'device_type', 'fields' => 'ids', 'hide_empty' => false)); foreach ($types as $tid) { update_post_meta($sid, 'type_status_' . $tid, 'inactive'); } update_post_meta($sid, '_crs_exclusivity_locked', '1'); }
    private function get_or_create_term($name, $tax, $p = 0) { if (empty($name)) return 0; $t = term_exists($name, $tax, $p); if (!$t) $t = wp_insert_term($name, $tax, array('parent' => $p)); return is_array($t) ? $t['term_id'] : $t; }
    private function get_or_create_device($title, $tid, $bid) { global $wpdb; $id = $wpdb->get_var($wpdb->prepare("SELECT ID FROM $wpdb->posts WHERE post_title = %s AND post_type = 'rep_devices' LIMIT 1", $title)); if (!$id) { $id = wp_insert_post(array('post_title' => $title, 'post_type' => 'rep_devices', 'post_status' => 'publish')); wp_set_object_terms($id, array((int)$tid), 'device_type'); wp_set_object_terms($id, array((int)$bid), 'device_brand'); } return $id; }
    private function sideload_image($url, $pid, $title) { require_once(ABSPATH . 'wp-admin/includes/media.php'); require_once(ABSPATH . 'wp-admin/includes/file.php'); require_once(ABSPATH . 'wp-admin/includes/image.php'); add_filter('https_ssl_verify', '__return_false'); $att_id = media_sideload_image($url, $pid, $title, 'id'); if (!is_wp_error($att_id)) set_post_thumbnail($pid, $att_id); }
}