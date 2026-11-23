<?php
/**
 * Setup Wizard for RepairBuddy
 * Optimized for Internationalization (i18n) and Industry Presets.
 *
 * @package computer-repair-shop
 * @version 4.1260
 */
defined( 'ABSPATH' ) || exit;

class WCRB_SETUP_WIZARD {
    private static $instance = null;

    public static function getInstance() {
        if ( self::$instance == null ) {
            self::$instance = new WCRB_SETUP_WIZARD();
        }
        return self::$instance;
    }

    public function __construct() {
        add_action( 'admin_menu', array( $this, 'register_setup_page' ) );
        add_action( 'admin_init', array( $this, 'handle_first_run_redirect' ) );
        add_action( 'wp_ajax_wcrb_save_setup_wizard', array( $this, 'save_wizard_data' ) );
        add_action( 'wp_ajax_wcrb_wizard_get_local_rows', array( $this, 'get_local_demo_rows' ) );
    }

    /**
     * Translated Industry Configurations
     */
    public function get_industry_configs() {
        $configs = array();

        // FAMOUS / PRIORITY INDUSTRIES
        $configs['default'] = array(
            'devices' => 'cellphone-devices.csv', 
            'services' => 'cellphone-services.csv', 
            'demo-label' => __( 'Cell Phone Repair Shop', 'computer-repair-shop' ), 
            'type' => __( 'Device Type', 'computer-repair-shop' ), 
            'types' => __( 'Device Types', 'computer-repair-shop' ), 
            'brand' => __( 'Brand', 'computer-repair-shop' ), 
            'brands' => __( 'Brands', 'computer-repair-shop' ), 
            'device' => __( 'Device', 'computer-repair-shop' ), 
            'devices_plural' => __( 'Devices', 'computer-repair-shop' ), 
            'imei' => __( 'ID/IMEI', 'computer-repair-shop' )
        );
        $configs['computer'] = array(
            'devices' => 'computer-devices.csv', 
            'services' => 'computer-services.csv', 
            'demo-label' => __( 'Computer Repair Shop', 'computer-repair-shop' ), 
            'type' => __( 'Device Type', 'computer-repair-shop' ), 
            'types' => __( 'Device Types', 'computer-repair-shop' ), 
            'brand' => __( 'Brand', 'computer-repair-shop' ), 
            'brands' => __( 'Brands', 'computer-repair-shop' ), 
            'device' => __( 'Computer', 'computer-repair-shop' ), 
            'devices_plural' => __( 'Computers', 'computer-repair-shop' ), 
            'imei' => __( 'Serial Number', 'computer-repair-shop' )
        );
        $configs['drone'] = array(
            'devices' => 'drone-devices.csv', 
            'services' => 'drone-services.csv', 
            'demo-label' => __( 'Drone Repair Shop', 'computer-repair-shop' ), 
            'type' => __( 'Drone Type', 'computer-repair-shop' ), 
            'types' => __( 'Drone Types', 'computer-repair-shop' ), 
            'brand' => __( 'Brand', 'computer-repair-shop' ), 
            'brands' => __( 'Brands', 'computer-repair-shop' ), 
            'device' => __( 'Drone', 'computer-repair-shop' ), 
            'devices_plural' => __( 'Drones', 'computer-repair-shop' ), 
            'imei' => __( 'Serial Number', 'computer-repair-shop' )
        );
        $configs['coffee_machine'] = array(
            'devices' => 'coffee_machine-devices.csv', 
            'services' => 'coffee_machine-services.csv', 
            'demo-label' => __( 'Coffee Machine Repair', 'computer-repair-shop' ), 
            'type' => __( 'Machine Type', 'computer-repair-shop' ), 
            'types' => __( 'Machine Types', 'computer-repair-shop' ), 
            'brand' => __( 'Brand', 'computer-repair-shop' ), 
            'brands' => __( 'Brands', 'computer-repair-shop' ), 
            'device' => __( 'Machine', 'computer-repair-shop' ), 
            'devices_plural' => __( 'Machines', 'computer-repair-shop' ), 
            'imei' => __( 'Serial Number', 'computer-repair-shop' )
        );
        $configs['car'] = array(
            'devices' => 'auto-devices.csv', 
            'services' => 'auto-services.csv', 
            'demo-label' => __( 'Auto Repair Shop', 'computer-repair-shop' ), 
            'type' => __( 'Vehicle Type', 'computer-repair-shop' ), 
            'types' => __( 'Vehicle Types', 'computer-repair-shop' ), 
            'brand' => __( 'Manufacturer', 'computer-repair-shop' ), 
            'brands' => __( 'Manufacturers', 'computer-repair-shop' ), 
            'device' => __( 'Vehicle', 'computer-repair-shop' ), 
            'devices_plural' => __( 'Vehicles', 'computer-repair-shop' ), 
            'imei' => __( 'Registration Number', 'computer-repair-shop' )
        );

        // ADDITIONAL INDUSTRIES
        $configs['bike'] = array(
            'devices' => 'bike-devices.csv', 
            'services' => 'bike-services.csv', 
            'demo-label' => __( 'Bike Repair Shop', 'computer-repair-shop' ), 
            'type' => __( 'Bike Type', 'computer-repair-shop' ), 
            'types' => __( 'Bike Types', 'computer-repair-shop' ), 
            'brand' => __( 'Brand', 'computer-repair-shop' ), 
            'brands' => __( 'Brands', 'computer-repair-shop' ), 
            'device' => __( 'Bike', 'computer-repair-shop' ), 
            'devices_plural' => __( 'Bikes', 'computer-repair-shop' ), 
            'imei' => __( 'Serial Number', 'computer-repair-shop' )
        );
        $configs['motorbike'] = array(
            'devices' => 'motorbike-devices.csv', 
            'services' => 'motorbike-services.csv', 
            'demo-label' => __( 'Motorbike Repair Shop', 'computer-repair-shop' ), 
            'type' => __( 'Motorcycle Type', 'computer-repair-shop' ), 
            'types' => __( 'Motorcycle Types', 'computer-repair-shop' ), 
            'brand' => __( 'Manufacturer', 'computer-repair-shop' ), 
            'brands' => __( 'Manufacturers', 'computer-repair-shop' ), 
            'device' => __( 'Motorcycle', 'computer-repair-shop' ), 
            'devices_plural' => __( 'Motorcycles', 'computer-repair-shop' ), 
            'imei' => __( 'VIN / Chassis Number', 'computer-repair-shop' )
        );
        $configs['smartwatch'] = array(
            'devices' => 'smartwatch-devices.csv', 
            'services' => 'smartwatch-services.csv', 
            'demo-label' => __( 'Smartwatch Repair Shop', 'computer-repair-shop' ), 
            'type' => __( 'Smartwatch Type', 'computer-repair-shop' ), 
            'types' => __( 'Smartwatch Types', 'computer-repair-shop' ), 
            'brand' => __( 'Brand', 'computer-repair-shop' ), 
            'brands' => __( 'Brands', 'computer-repair-shop' ), 
            'device' => __( 'Smartwatch', 'computer-repair-shop' ), 
            'devices_plural' => __( 'Smartwatches', 'computer-repair-shop' ), 
            'imei' => __( 'Serial Number', 'computer-repair-shop' )
        );
        $configs['musical_instruments'] = array(
            'devices' => 'musical_instruments-devices.csv', 
            'services' => 'musical_instruments-services.csv', 
            'demo-label' => __( 'Musical Instruments Repair Shop', 'computer-repair-shop' ), 
            'type' => __( 'Instrument Type', 'computer-repair-shop' ), 
            'types' => __( 'Instrument Types', 'computer-repair-shop' ), 
            'brand' => __( 'Brand', 'computer-repair-shop' ), 
            'brands' => __( 'Brands', 'computer-repair-shop' ), 
            'device' => __( 'Instrument', 'computer-repair-shop' ), 
            'devices_plural' => __( 'Instruments', 'computer-repair-shop' ), 
            'imei' => __( 'Serial Number', 'computer-repair-shop' )
        );
        $configs['truck'] = array(
            'devices' => 'truck-devices.csv', 
            'services' => 'truck-services.csv', 
            'demo-label' => __( 'Truck Repair Shop', 'computer-repair-shop' ), 
            'type' => __( 'Truck Type', 'computer-repair-shop' ), 
            'types' => __( 'Truck Types', 'computer-repair-shop' ), 
            'brand' => __( 'Manufacturer', 'computer-repair-shop' ), 
            'brands' => __( 'Manufacturers', 'computer-repair-shop' ), 
            'device' => __( 'Truck', 'computer-repair-shop' ), 
            'devices_plural' => __( 'Trucks', 'computer-repair-shop' ), 
            'imei' => __( 'VIN', 'computer-repair-shop' )
        );
        $configs['electronics'] = array(
            'devices' => 'electronics-devices.csv', 
            'services' => 'electronics-services.csv', 
            'demo-label' => __( 'Electronics Repair Shop', 'computer-repair-shop' ), 
            'type' => __( 'Device Type', 'computer-repair-shop' ), 
            'types' => __( 'Device Types', 'computer-repair-shop' ), 
            'brand' => __( 'Brand', 'computer-repair-shop' ), 
            'brands' => __( 'Brands', 'computer-repair-shop' ), 
            'device' => __( 'Electronic Device', 'computer-repair-shop' ), 
            'devices_plural' => __( 'Electronic Devices', 'computer-repair-shop' ), 
            'imei' => __( 'Serial Number', 'computer-repair-shop' )
        );
        $configs['home_appliances'] = array(
            'devices' => 'home_appliances-devices.csv', 
            'services' => 'home_appliances-services.csv', 
            'demo-label' => __( 'Home Appliances Repair Shop', 'computer-repair-shop' ), 
            'type' => __( 'Appliance Type', 'computer-repair-shop' ), 
            'types' => __( 'Appliance Types', 'computer-repair-shop' ), 
            'brand' => __( 'Brand', 'computer-repair-shop' ), 
            'brands' => __( 'Brands', 'computer-repair-shop' ), 
            'device' => __( 'Appliance', 'computer-repair-shop' ), 
            'devices_plural' => __( 'Appliances', 'computer-repair-shop' ), 
            'imei' => __( 'Serial Number', 'computer-repair-shop' )
        );
        $configs['jewelry'] = array(
            'devices' => 'jewelry-devices.csv', 
            'services' => 'jewelry-services.csv', 
            'demo-label' => __( 'Jewelry Repair Shop', 'computer-repair-shop' ), 
            'type' => __( 'Jewelry Type', 'computer-repair-shop' ), 
            'types' => __( 'Jewelry Types', 'computer-repair-shop' ), 
            'brand' => __( 'Brand', 'computer-repair-shop' ), 
            'brands' => __( 'Brands', 'computer-repair-shop' ), 
            'device' => __( 'Jewelry Item', 'computer-repair-shop' ), 
            'devices_plural' => __( 'Jewelry Items', 'computer-repair-shop' ), 
            'imei' => __( 'Item ID', 'computer-repair-shop' )
        );
        $configs['wireless'] = array(
            'devices' => 'wireless-devices.csv', 
            'services' => 'wireless-services.csv', 
            'demo-label' => __( 'Wireless Repair Shop', 'computer-repair-shop' ), 
            'type' => __( 'Device Type', 'computer-repair-shop' ), 
            'types' => __( 'Device Types', 'computer-repair-shop' ), 
            'brand' => __( 'Brand', 'computer-repair-shop' ), 
            'brands' => __( 'Brands', 'computer-repair-shop' ), 
            'device' => __( 'Wireless Device', 'computer-repair-shop' ), 
            'devices_plural' => __( 'Wireless Devices', 'computer-repair-shop' ), 
            'imei' => __( 'Serial Number', 'computer-repair-shop' )
        );
        $configs['camera'] = array(
            'devices' => 'camera-devices.csv', 
            'services' => 'camera-services.csv', 
            'demo-label' => __( 'Camera Repair Shop', 'computer-repair-shop' ), 
            'type' => __( 'Camera Type', 'computer-repair-shop' ), 
            'types' => __( 'Camera Types', 'computer-repair-shop' ), 
            'brand' => __( 'Brand', 'computer-repair-shop' ), 
            'brands' => __( 'Brands', 'computer-repair-shop' ), 
            'device' => __( 'Camera', 'computer-repair-shop' ), 
            'devices_plural' => __( 'Cameras', 'computer-repair-shop' ), 
            'imei' => __( 'Serial Number', 'computer-repair-shop' )
        );
        $configs['power_tools'] = array(
            'devices' => 'power_tools-devices.csv', 
            'services' => 'power_tools-services.csv', 
            'demo-label' => __( 'Power Tools Repair Shop', 'computer-repair-shop' ), 
            'type' => __( 'Tool Type', 'computer-repair-shop' ), 
            'types' => __( 'Tool Types', 'computer-repair-shop' ), 
            'brand' => __( 'Brand', 'computer-repair-shop' ), 
            'brands' => __( 'Brands', 'computer-repair-shop' ), 
            'device' => __( 'Power Tool', 'computer-repair-shop' ), 
            'devices_plural' => __( 'Power Tools', 'computer-repair-shop' ), 
            'imei' => __( 'Serial Number', 'computer-repair-shop' )
        );
        $configs['heavy_equipment'] = array(
            'devices' => 'heavy_equipment-devices.csv', 
            'services' => 'heavy_equipment-services.csv', 
            'demo-label' => __( 'Construction & Heavy Equipment', 'computer-repair-shop' ), 
            'type' => __( 'Equipment Type', 'computer-repair-shop' ), 
            'types' => __( 'Equipment Types', 'computer-repair-shop' ), 
            'brand' => __( 'Manufacturer', 'computer-repair-shop' ), 
            'brands' => __( 'Manufacturers', 'computer-repair-shop' ), 
            'device' => __( 'Equipment', 'computer-repair-shop' ), 
            'devices_plural' => __( 'Equipment', 'computer-repair-shop' ), 
            'imei' => __( 'Serial Number', 'computer-repair-shop' )
        );
        $configs['shoe_leather'] = array(
            'devices' => 'shoe_leather-devices.csv', 
            'services' => 'shoe_leather-services.csv', 
            'demo-label' => __( 'Shoe & Leather Goods Repair', 'computer-repair-shop' ), 
            'type' => __( 'Product Type', 'computer-repair-shop' ), 
            'types' => __( 'Product Types', 'computer-repair-shop' ), 
            'brand' => __( 'Brand', 'computer-repair-shop' ), 
            'brands' => __( 'Brands', 'computer-repair-shop' ), 
            'device' => __( 'Product', 'computer-repair-shop' ), 
            'devices_plural' => __( 'Products', 'computer-repair-shop' ), 
            'imei' => __( 'Item ID', 'computer-repair-shop' )
        );
        $configs['medical_dental'] = array(
            'devices' => 'medical_dental-devices.csv', 
            'services' => 'medical_dental-services.csv', 
            'demo-label' => __( 'Medical & Dental Equipment', 'computer-repair-shop' ), 
            'type' => __( 'Equipment Type', 'computer-repair-shop' ), 
            'types' => __( 'Equipment Types', 'computer-repair-shop' ), 
            'brand' => __( 'Manufacturer', 'computer-repair-shop' ), 
            'brands' => __( 'Manufacturers', 'computer-repair-shop' ), 
            'device' => __( 'Equipment', 'computer-repair-shop' ), 
            'devices_plural' => __( 'Equipment', 'computer-repair-shop' ), 
            'imei' => __( 'Serial Number', 'computer-repair-shop' )
        );
        $configs['pos_terminal'] = array(
            'devices' => 'pos_terminal-devices.csv', 
            'services' => 'pos_terminal-services.csv', 
            'demo-label' => __( 'POS Machine & Terminal Repair', 'computer-repair-shop' ), 
            'type' => __( 'Terminal Type', 'computer-repair-shop' ), 
            'types' => __( 'Terminal Types', 'computer-repair-shop' ), 
            'brand' => __( 'Brand', 'computer-repair-shop' ), 
            'brands' => __( 'Brands', 'computer-repair-shop' ), 
            'device' => __( 'Payment Terminal', 'computer-repair-shop' ), 
            'devices_plural' => __( 'Payment Terminals', 'computer-repair-shop' ), 
            'imei' => __( 'Serial Number', 'computer-repair-shop' )
        );
        $configs['ecu_auto_electronics'] = array(
            'devices' => 'ecu_auto_electronics-devices.csv', 
            'services' => 'ecu_auto_electronics-services.csv', 
            'demo-label' => __( 'ECU & Auto Electronics Repair', 'computer-repair-shop' ), 
            'type' => __( 'Module Type', 'computer-repair-shop' ), 
            'types' => __( 'Module Types', 'computer-repair-shop' ), 
            'brand' => __( 'Manufacturer', 'computer-repair-shop' ), 
            'brands' => __( 'Manufacturers', 'computer-repair-shop' ), 
            'device' => __( 'Module', 'computer-repair-shop' ), 
            'devices_plural' => __( 'Modules', 'computer-repair-shop' ), 
            'imei' => __( 'Part Number', 'computer-repair-shop' )
        );
        $configs['guitar_electronics'] = array(
            'devices' => 'guitar_electronics-devices.csv', 
            'services' => 'guitar_electronics-services.csv', 
            'demo-label' => __( 'Guitar & Instrument Electronics', 'computer-repair-shop' ), 
            'type' => __( 'Instrument Type', 'computer-repair-shop' ), 
            'types' => __( 'Instrument Types', 'computer-repair-shop' ), 
            'brand' => __( 'Brand', 'computer-repair-shop' ), 
            'brands' => __( 'Brands', 'computer-repair-shop' ), 
            'device' => __( 'Instrument', 'computer-repair-shop' ), 
            'devices_plural' => __( 'Instruments', 'computer-repair-shop' ), 
            'imei' => __( 'Serial Number', 'computer-repair-shop' )
        );
        $configs['hvac'] = array(
            'devices' => 'hvac-devices.csv', 
            'services' => 'hvac-services.csv', 
            'demo-label' => __( 'HVAC & Climate Control Repair', 'computer-repair-shop' ), 
            'type' => __( 'Equipment Type', 'computer-repair-shop' ), 
            'types' => __( 'Equipment Types', 'computer-repair-shop' ), 
            'brand' => __( 'Brand', 'computer-repair-shop' ), 
            'brands' => __( 'Brands', 'computer-repair-shop' ), 
            'device' => __( 'Equipment', 'computer-repair-shop' ), 
            'devices_plural' => __( 'Equipment', 'computer-repair-shop' ), 
            'imei' => __( 'Serial Number', 'computer-repair-shop' )
        );
        $configs['fitness_equipment'] = array(
            'devices' => 'fitness_equipment-devices.csv', 
            'services' => 'fitness_equipment-services.csv', 
            'demo-label' => __( 'Fitness Equipment Repair', 'computer-repair-shop' ), 
            'type' => __( 'Equipment Type', 'computer-repair-shop' ), 
            'types' => __( 'Equipment Types', 'computer-repair-shop' ), 
            'brand' => __( 'Brand', 'computer-repair-shop' ), 
            'brands' => __( 'Brands', 'computer-repair-shop' ), 
            'device' => __( 'Fitness Equipment', 'computer-repair-shop' ), 
            'devices_plural' => __( 'Fitness Equipment', 'computer-repair-shop' ), 
            'imei' => __( 'Serial Number', 'computer-repair-shop' )
        );
        $configs['ebike_escooter'] = array(
            'devices' => 'ebike_escooter-devices.csv', 
            'services' => 'ebike_escooter-services.csv', 
            'demo-label' => __( 'e-Bike & E-Scooter Repair', 'computer-repair-shop' ), 
            'type' => __( 'Vehicle Type', 'computer-repair-shop' ), 
            'types' => __( 'Vehicle Types', 'computer-repair-shop' ), 
            'brand' => __( 'Brand', 'computer-repair-shop' ), 
            'brands' => __( 'Brands', 'computer-repair-shop' ), 
            'device' => __( 'Vehicle', 'computer-repair-shop' ), 
            'devices_plural' => __( 'Vehicles', 'computer-repair-shop' ), 
            'imei' => __( 'Serial Number', 'computer-repair-shop' )
        );
        $configs['security_cctv'] = array(
            'devices' => 'security_cctv-devices.csv', 
            'services' => 'security_cctv-services.csv', 
            'demo-label' => __( 'Security Systems & CCTV Repair', 'computer-repair-shop' ), 
            'type' => __( 'Device Type', 'computer-repair-shop' ), 
            'types' => __( 'Device Types', 'computer-repair-shop' ), 
            'brand' => __( 'Brand', 'computer-repair-shop' ), 
            'brands' => __( 'Brands', 'computer-repair-shop' ), 
            'device' => __( 'Security Device', 'computer-repair-shop' ), 
            'devices_plural' => __( 'Security Devices', 'computer-repair-shop' ), 
            'imei' => __( 'Serial Number', 'computer-repair-shop' )
        );
        $configs['3d_printer'] = array(
            'devices' => '3d_printer-devices.csv', 
            'services' => '3d_printer-services.csv', 
            'demo-label' => __( '3D Printer Repair Shop', 'computer-repair-shop' ), 
            'type' => __( 'Printer Type', 'computer-repair-shop' ), 
            'types' => __( 'Printer Types', 'computer-repair-shop' ), 
            'brand' => __( 'Brand', 'computer-repair-shop' ), 
            'brands' => __( 'Brands', 'computer-repair-shop' ), 
            'device' => __( '3D Printer', 'computer-repair-shop' ), 
            'devices_plural' => __( '3D Printers', 'computer-repair-shop' ), 
            'imei' => __( 'Serial Number', 'computer-repair-shop' )
        );
        $configs['medical_mobility'] = array(
            'devices' => 'medical_mobility-devices.csv', 
            'services' => 'medical_mobility-services.csv', 
            'demo-label' => __( 'Medical Mobility Repair', 'computer-repair-shop' ), 
            'type' => __( 'Equipment Type', 'computer-repair-shop' ), 
            'types' => __( 'Equipment Types', 'computer-repair-shop' ), 
            'brand' => __( 'Brand', 'computer-repair-shop' ), 
            'brands' => __( 'Brands', 'computer-repair-shop' ), 
            'device' => __( 'Mobility Equipment', 'computer-repair-shop' ), 
            'devices_plural' => __( 'Mobility Equipment', 'computer-repair-shop' ), 
            'imei' => __( 'Serial Number', 'computer-repair-shop' )
        );

        return $configs;
    }

    public function handle_first_run_redirect() {
        if ( ! get_option( 'wcrb_setup_completed' ) && get_transient( 'wcrb_activation_redirect' ) ) {
            delete_transient( 'wcrb_activation_redirect' );
            wp_safe_redirect( admin_url( 'admin.php?page=wcrb-setup-wizard' ) );
            exit;
        }
    }

    public function register_setup_page() {
        add_submenu_page(null, 'RepairBuddy Setup', 'RepairBuddy Setup', 'manage_options', 'wcrb-setup-wizard', array( $this, 'render_wizard' ));
    }

    public function render_wizard() {
        if ( get_option( 'wcrb_first_installation' ) != 'YES' ) { wc_computer_repair_shop_install(); }
        if ( get_option( 'wc_rb_setup_pages_once' ) != 'YES' ) { wc_rb_create_default_pages(); }

        $configs = $this->get_industry_configs();
        ?>
        <div class="main-container computer-repair padding-twentyfive" style="max-width: 950px; margin: 30px auto;">
            <div class="thewhitebg rounded shadow padding-twentyfive">
                <div class="text-center margin-bottom-twenty">
                    <h2 style="font-weight: 700; color: #2271b1;"><?php esc_html_e( 'RepairBuddy Setup Wizard', 'computer-repair-shop' ); ?></h2>
                    <p><?php esc_html_e( 'Follow these steps to customize RepairBuddy for your shop.', 'computer-repair-shop' ); ?></p>
                </div>

                <form id="wcrb-setup-form">
                    <?php wp_nonce_field( 'wcrb_wizard_nonce', 'security' ); ?>
                    
                    <div class="wizard-step">
                        <h4 style="border-bottom: 2px solid #eee; padding-bottom: 10px;"><?php esc_html_e( '1. Business Information', 'computer-repair-shop' ); ?></h4>
                        <div class="grid-x grid-padding-x topmargin-ten">
                            <div class="large-12 cell"><label><?php esc_html_e( 'Business Name', 'computer-repair-shop' ); ?><input type="text" name="wc_rb_business_name" required value="<?php echo esc_attr(get_option('wc_rb_business_name')); ?>"></label></div>
                            <div class="medium-6 cell"><label><?php esc_html_e( 'Business Phone', 'computer-repair-shop' ); ?><input type="text" name="wc_rb_business_phone" value="<?php echo esc_attr(get_option('wc_rb_business_phone')); ?>"></label></div>
                            <div class="medium-6 cell"><label><?php esc_html_e( 'Admin Email', 'computer-repair-shop' ); ?><input type="email" name="computer_repair_email" required value="<?php echo esc_attr(get_option('admin_email')); ?>"></label></div>
                            <div class="large-12 cell"><label><?php esc_html_e( 'Business Address', 'computer-repair-shop' ); ?><textarea name="wc_rb_business_address" rows="2" placeholder="<?php esc_html_e( 'Street, City, Zip, Country', 'computer-repair-shop' ); ?>"><?php echo esc_textarea(get_option('wc_rb_business_address')); ?></textarea></label></div>
                        </div>
                    </div>

                    <div class="wizard-step topmargin-twenty">
                        <h4 style="border-bottom: 2px solid #eee; padding-bottom: 10px;"><?php esc_html_e( '2. Select Your Industry', 'computer-repair-shop' ); ?></h4>
                        <div class="grid-x grid-padding-x topmargin-ten" style="max-height: 400px; overflow-y: auto; border: 1px solid #eee; padding: 15px; border-radius: 8px; background: #fcfcfc;">
                            <?php foreach ( $configs as $key => $data ) : ?>
                                <div class="large-4 medium-6 cell">
                                    <label class="industry-card">
                                        <input type="radio" name="industry_type" value="<?php echo esc_attr( $key ); ?>" <?php checked( $key, 'default' ); ?>>
                                        <div style="font-weight: 600; font-size: 13px;"><?php echo esc_html( $data['demo-label'] ); ?></div>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="topmargin-twentyfive text-center">
                        <button type="submit" class="button primary expanded large" id="wizard-submit"><?php esc_html_e( 'Complete Setup & Install Demo Data', 'computer-repair-shop' ); ?></button>
                        <div class="callout secondary small topmargin-twenty" style="border: none; background: #f9f9f9; color: #666; font-size: 13px; text-align: left;">
                            <i class="fas fa-shield-alt"></i> 
                            <?php esc_html_e( 'RepairBuddy stores data within its own tables and post types. It’s safe to import demo data; it won’t affect your standard pages or posts.', 'computer-repair-shop' ); ?>
                        </div>
                    </div>
                </form>

                <div id="wizard-progress-container" style="display:none;" class="topmargin-twenty">
                    <h5 id="progress-status-text" style="color: #2271b1; font-weight: 600;"></h5>
                    <div class="progress" style="height:25px; background:#eee; border-radius:12px; overflow:hidden; border: 1px solid #ccc;">
                        <div id="wizard-progress-bar" class="progress-meter" style="width: 0%; background:#2271b1; height:100%; transition: width 0.4s ease;"></div>
                    </div>
                    <p class="text-right" style="font-weight: 700; color: #666;"><span id="progress-percent">0</span>%</p>
                </div>
            </div>
        </div>

        <style>
            .industry-card { border:1px solid #f1f1f1; padding:15px; border-radius:8px; cursor:pointer; text-align:center; display:block; transition: all 0.3s; margin-bottom: 10px; background: #fff; min-height: 70px; display: flex; align-items: center; justify-content: center; gap: 10px;}
            .industry-card:hover { border-color: #2271b1; background: #f0f6fb; }
            input[type="radio"] { margin: 0; }
        </style>

        <script>
        jQuery(document).ready(function($) {
            var selectedIndustry = 'default'; var dRows = []; var sRows = []; var total = 0; var done = 0;
            function updateUI(text, percent) { $('#progress-status-text').text(text); $('#wizard-progress-bar').css('width', percent + '%'); $('#progress-percent').text(percent); }

            $('#wcrb-setup-form').submit(function(e) {
                e.preventDefault();
                selectedIndustry = $('input[name="industry_type"]:checked').val();
                $('#wcrb-setup-form').fadeOut(300, function() { $('#wizard-progress-container').fadeIn(); });

                $.post(ajaxurl, $(this).serialize() + '&action=wcrb_save_setup_wizard', function(res) {
                    if (res.success) { fetchDemoRows(); }
                });
            });

            function fetchDemoRows() {
                updateUI('<?php esc_html_e("Loading Industry Data...", "computer-repair-shop"); ?>', 5);
                $.post(ajaxurl, { action: 'wcrb_wizard_get_local_rows', industry: selectedIndustry, type: 'devices', security: '<?php echo esc_js( wp_create_nonce( 'wcrb_wizard_nonce' ) ); ?>' }, function(dR) {
                    dRows = dR.success ? dR.data.rows : [];
                    $.post(ajaxurl, { action: 'wcrb_wizard_get_local_rows', industry: selectedIndustry, type: 'services', security: '<?php echo esc_js( wp_create_nonce( 'wcrb_wizard_nonce' ) ); ?>' }, function(sR) {
                        sRows = sR.success ? sR.data.rows : []; total = dRows.length + sRows.length; startImport();
                    });
                });
            }

            function startImport() { if (dRows.length > 0) process('devices', 0); else if (sRows.length > 0) process('services', 0); else finish(); }

            function process(type, index) {
                var cur = (type === 'devices') ? dRows : sRows;
                var action = (type === 'devices') ? 'crs_import_process_row' : 'crs_import_services_process_row';
                var text = (type === 'devices') ? '<?php esc_html_e("Importing Industry Models...", "computer-repair-shop"); ?>' : '<?php esc_html_e("Configuring Services...", "computer-repair-shop"); ?>';

                if (index >= cur.length) {
                    if (type === 'devices' && sRows.length > 0) process('services', 0);
                    else finish();
                    return;
                }

                $.post(ajaxurl, { action: action, row: cur[index], nonce: '<?php echo esc_js( wp_create_nonce( 'crs_import_nonce' ) ); ?>' }, function() {
                    done++; updateUI(text, Math.round((done / total) * 100)); process(type, index + 1);
                });
            }

            function finish() {
                updateUI('<?php esc_html_e("Installation Complete!", "computer-repair-shop"); ?>', 100);
                setTimeout(function() { window.location.href = '<?php echo esc_url( admin_url( "admin.php?page=wcrb_manage_devices_services" ) ); ?>'; }, 1200);
            }
        });
        </script>
        <?php
    }

    public function get_local_demo_rows() {
        check_ajax_referer( 'wcrb_wizard_nonce', 'security' );
        $ind = sanitize_key($_POST['industry']); $type = sanitize_key($_POST['type']);
        $configs = $this->get_industry_configs();

        // Reject an unknown industry / type instead of reading undefined array keys.
        if ( ! isset( $configs[ $ind ] ) || ! in_array( $type, array( 'devices', 'services' ), true ) ) {
            wp_send_json_error( array( 'message' => __( 'Unknown industry or type.', 'computer-repair-shop' ) ) );
        }

        $filename = ($type === 'devices') ? $configs[$ind]['devices'] : $configs[$ind]['services'];
        $path = WC_COMPUTER_REPAIR_SHOP_DIR . 'assets' . DS . 'demodata' . DS . $filename;
        $rows = array();

        if ( file_exists( $path ) ) {
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen, WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- reading a bundled read-only demo CSV; WP_Filesystem is not required for a local template read.
            if ( ( $handle = fopen( $path, 'r' ) ) !== false ) {
                fgetcsv( $handle );
                while ( ( $data = fgetcsv( $handle ) ) !== false ) {
                    $rows[] = $data;
                }
                fclose( $handle );
            }
        }

        wp_send_json_success( array( 'rows' => $rows ) );
    }

    public function save_wizard_data() {
        check_ajax_referer( 'wcrb_wizard_nonce', 'security' );
        $key = sanitize_key( $_POST['industry_type'] );
        $configs = $this->get_industry_configs(); $c = $configs[$key];
        
        update_option( 'wc_rb_business_name', sanitize_text_field( $_POST['wc_rb_business_name'] ) );
        update_option( 'wc_rb_business_phone', sanitize_text_field( $_POST['wc_rb_business_phone'] ) );
        update_option( 'wc_rb_business_address', sanitize_textarea_field( $_POST['wc_rb_business_address'] ) );
        update_option( 'computer_repair_email', sanitize_email( $_POST['computer_repair_email'] ) );

        // Map Industry Labels
        update_option( 'wc_device_type_label', $c['type'] );
        update_option( 'wc_device_type_label_plural', $c['types'] );
        update_option( 'wc_device_brand_label', $c['brand'] );
        update_option( 'wc_device_brand_label_plural', $c['brands'] );
        update_option( 'wc_device_label', $c['device'] );
        update_option( 'wc_device_label_plural', $c['devices_plural'] );
        update_option( 'wc_device_id_imei_label', $c['imei'] );

        update_option( 'wcrb_setup_completed', true );
        wp_send_json_success();
    }
}
WCRB_SETUP_WIZARD::getInstance();