<?php
/**
 * Setup Wizard Interface
 * v4.1268 - Restored Address and Sequential Nonce-Synced Import
 */
defined( 'ABSPATH' ) || exit;

class WCRB_SETUP_WIZARD {
    private static $instance = null;
    public static function getInstance() { if ( self::$instance == null ) { self::$instance = new WCRB_SETUP_WIZARD(); } return self::$instance; }

    public function __construct() {
        add_action( 'admin_menu', array( $this, 'register_setup_page' ) );
        add_action( 'admin_init', array( $this, 'handle_first_run_redirect' ) );
        add_action( 'wp_ajax_wcrb_save_setup_wizard', array( $this, 'save_wizard_data' ) );
        add_action( 'wp_ajax_wcrb_wizard_get_local_rows', array( $this, 'get_local_demo_rows' ) );
    }

    public function handle_first_run_redirect() {
        if ( ! get_option( 'wcrb_setup_completed' ) && get_transient( 'wcrb_activation_redirect' ) ) {
            delete_transient( 'wcrb_activation_redirect' );
            wp_safe_redirect( admin_url( 'admin.php?page=wcrb-setup-wizard' ) );
            exit;
        }
    }

    public function register_setup_page() { add_submenu_page(null, 'RepairBuddy Setup', 'RepairBuddy Setup', 'manage_options', 'wcrb-setup-wizard', array( $this, 'render_wizard' )); }

    public function render_wizard() {
        if ( get_option( 'wcrb_first_installation' ) != 'YES' ) { wc_computer_repair_shop_install(); }
        if ( get_option( 'wc_rb_setup_pages_once' ) != 'YES' ) { wc_rb_create_default_pages(); }
        $configs = (new WCRB_IMPORT_EXPORTS())->get_industry_configs();
        ?>
        <div class="main-container computer-repair padding-twentyfive" style="max-width: 900px; margin: 30px auto;">
            <div class="thewhitebg rounded shadow padding-twentyfive">
                <div class="text-center margin-bottom-twenty"><h2 style="font-weight:700;color:#2271b1;">RepairBuddy Setup Wizard</h2></div>
                <form id="wcrb-setup-form">
                    <?php wp_nonce_field( 'wcrb_wizard_nonce', 'security' ); ?>
                    <div class="wizard-step">
                        <h4 style="border-bottom:2px solid #eee;padding-bottom:10px;">1. Business Details</h4>
                        <div class="grid-x grid-padding-x topmargin-ten">
                            <div class="large-12 cell"><label>Business Name<input type="text" name="wc_rb_business_name" required></label></div>
                            <div class="medium-6 cell"><label>Business Phone<input type="text" name="wc_rb_business_phone"></label></div>
                            <div class="medium-6 cell"><label>Admin Email<input type="email" name="computer_repair_email" required value="<?php echo esc_attr(get_option('admin_email')); ?>"></label></div>
                            <div class="large-12 cell"><label>Business Address<textarea name="wc_rb_business_address" rows="2"></textarea></label></div>
                        </div>
                    </div>
                    <div class="wizard-step topmargin-twenty">
                        <h4 style="border-bottom:2px solid #eee;padding-bottom:10px;">2. Select Industry Preset</h4>
                        <div class="grid-x grid-padding-x topmargin-ten" style="max-height: 350px; overflow-y: auto; border: 1px solid #eee; padding: 15px; border-radius: 8px;">
                            <?php foreach($configs as $key => $data): ?>
                                <div class="large-4 medium-6 cell">
                                    <label class="industry-card"><input type="radio" name="industry_type" value="<?php echo $key; ?>" <?php checked($key, 'default'); ?>> <div><?php echo $data['label']; ?></div></label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="topmargin-twentyfive text-center">
                        <button type="submit" class="button primary expanded large" id="wizard-submit">Complete Setup & Install Demo Data</button>
                        <p class="description small topmargin-ten">RepairBuddy stores data securely in its own tables. Demo data will not affect your standard pages or posts.</p>
                    </div>
                </form>
                <div id="wizard-progress-container" style="display:none;" class="topmargin-twenty">
                    <h5 id="progress-status-text" style="color: #2271b1; font-weight: 600;"></h5>
                    <div class="progress" style="height:25px; background:#eee; border-radius:12px; overflow:hidden;"><div id="wizard-progress-bar" class="progress-meter" style="width:0%;background:#2271b1;height:100%;"></div></div>
                    <p class="text-right" style="font-weight:700;color:#666;"><span id="progress-percent">0</span>%</p>
                </div>
            </div>
        </div>
        <style>.industry-card { border:1px solid #f1f1f1; padding:15px; border-radius:8px; cursor:pointer; text-align:center; display:block; margin-bottom:10px; min-height:70px; display:flex; align-items:center; justify-content:center; gap:10px; } .industry-card:hover { border-color:#2271b1; background:#f0f6fb; }</style>
        <script>
        jQuery(document).ready(function($) {
            var ind = 'default'; var dRows = []; var sRows = []; var total = 0; var done = 0;
            var engineNonce = '<?php echo wp_create_nonce("crs_import_nonce"); ?>';
            function updateUI(text, p) { $('#progress-status-text').text(text); $('#wizard-progress-bar').css('width', p + '%'); $('#progress-percent').text(p); }
            $('#wcrb-setup-form').submit(function(e) { e.preventDefault();
                ind = $('input[name="industry_type"]:checked').val();
                $('#wcrb-setup-form').fadeOut(300, function() { $('#wizard-progress-container').fadeIn(); });
                $.post(ajaxurl, $(this).serialize() + '&action=wcrb_save_setup_wizard', function() { fetch(); });
            });
            function fetch() {
                updateUI('Loading Industry Models...', 5);
                $.post(ajaxurl, { action:'wcrb_wizard_get_local_rows', industry:ind, type:'devices', security:'<?php echo wp_create_nonce("wcrb_wizard_nonce"); ?>' }, function(dR) {
                    dRows = dR.success ? dR.data.rows : [];
                    $.post(ajaxurl, { action:'wcrb_wizard_get_local_rows', industry:ind, type:'services', security:'<?php echo wp_create_nonce("wcrb_wizard_nonce"); ?>' }, function(sR) {
                        sRows = sR.success ? sR.data.rows : []; total = dRows.length + sRows.length; start();
                    });
                });
            }
            function start() { if (dRows.length > 0) process('devices', 0); else if (sRows.length > 0) process('services', 0); else finish(); }
            function process(t, i) {
                var cur = (t === 'devices' ? dRows : sRows);
                var act = (t === 'devices' ? 'crs_import_process_row' : 'crs_import_services_process_row');
                if (i >= cur.length) { if (t === 'devices' && sRows.length > 0) process('services', 0); else finish(); return; }
                $.post(ajaxurl, { action: act, row: cur[i], nonce: engineNonce }, function() {
                    done++; updateUI((t === 'devices' ? 'Importing Models...' : 'Configuring Services...'), Math.round((done / total) * 100)); process(t, i + 1);
                });
            }
            function finish() { updateUI('Complete!', 100); setTimeout(function() { window.location.href = '<?php echo admin_url("admin.php?page=wcrb_manage_devices_services"); ?>'; }, 1000); }
        });
        </script>
        <?php
    }

    public function get_local_demo_rows() {
        check_ajax_referer( 'wcrb_wizard_nonce', 'security' );
        $ind = sanitize_key($_POST['industry']); $type = sanitize_key($_POST['type']);
        $engine = new WCRB_IMPORT_EXPORTS(); $configs = $engine->get_industry_configs();
        $filename = ($type === 'devices') ? $configs[$ind]['devices'] : $configs[$ind]['services'];
        $f = WC_COMPUTER_REPAIR_SHOP_DIR . 'assets' . DS . 'demodata' . DS . $filename;
        $rows = []; if (file_exists($f) && ($h = fopen($f, "r")) !== FALSE) { fgetcsv($h); while (($d = fgetcsv($h)) !== FALSE) { $rows[] = $d; } fclose($h); }
        wp_send_json_success(array('rows' => $rows));
    }

    public function save_wizard_data() {
        check_ajax_referer( 'wcrb_wizard_nonce', 'security' );
        update_option( 'wc_rb_business_name', sanitize_text_field( $_POST['wc_rb_business_name'] ) );
        update_option( 'wc_rb_business_phone', sanitize_text_field( $_POST['wc_rb_business_phone'] ) );
        update_option( 'wc_rb_business_address', sanitize_textarea_field( $_POST['wc_rb_business_address'] ) );
        update_option( 'computer_repair_email', sanitize_email( $_POST['computer_repair_email'] ) );
        update_option( 'wcrb_setup_completed', true );
        wp_send_json_success();
    }
}
WCRB_SETUP_WIZARD::getInstance();