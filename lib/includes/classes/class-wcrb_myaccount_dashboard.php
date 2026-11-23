<?php
/**
 * Plugin Name: WCRB Blank Dashboard
 */

defined( 'ABSPATH' ) || exit;

define( 'MYACCOUNT_TEMP_DIR', WC_COMPUTER_REPAIR_SHOP_DIR . 'lib' . DS . 'templates' . DS . 'my_account' . DS );
define( 'MYACCOUNT_FOLDER_URL', WC_COMPUTER_REPAIR_DIR_URL . '/lib/templates/my_account' );

class WCRB_MYACCOUNT_DASHBOARD {
    private static $instance = null;

    public $_device_label_plural    = '';
	public $_device_label           = '';
	public $_imei_label             = '';
	public $_pin_code_label         = '';
    public $_delivery_date_label    = '';
    public $_pickup_date_label      = '';
    public $_nextservice_date_label = '';

    public $_myaccount_page_id      = 0;

    public static function getInstance() {
        if ( self::$instance === null ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct() {
        $this->setup_labels();

        add_shortcode( 'wc_cr_my_account', [ $this, 'shortcode_handler' ] );

        //save theme via ajax
        add_action( 'wp_ajax_wcrb_save_theme', array( $this, 'ajax_save_theme' ) );
        add_action( 'wp_ajax_nopriv_wcrb_save_theme', array( $this, 'ajax_save_theme' ) );

        // Add this to your constructor
        add_action( 'wp_ajax_wcrb_get_theme', array( $this, 'ajax_get_theme' ) );
        add_action( 'wp_ajax_nopriv_wcrb_get_theme', array( $this, 'ajax_get_theme' ) );

        // Register template for the auto-created page
        add_filter( 'theme_page_templates', [ $this, 'register_template' ] );
        add_filter( 'template_include', [ $this, 'load_combined_template' ] );

        add_action( 'wp_enqueue_scripts', [ $this, 'clean_and_enqueue_dashboard_assets' ], 99999 );
        
        // 2. The Nuclear Cleaner (This is the magic part)
        add_action( 'wp_print_scripts', [ $this, 'nuclear_cleaner' ], 1 );
        add_action( 'wp_print_footer_scripts', [ $this, 'nuclear_cleaner' ], 1 );

        // Add the new AJAX action for the form
        add_action( 'wp_ajax_wcrb_register_user', [ $this, 'wcrb_register_account' ] );
        add_action( 'wp_ajax_nopriv_wcrb_register_user', [ $this, 'wcrb_register_account' ] );

        //Update profile page
        add_action( 'wp_ajax_wcrb_update_profile', [ $this, 'wcrb_update_profile' ] );
        add_action( 'wp_ajax_wcrb_update_password', [ $this, 'wcrb_update_password' ] );
        add_action( 'wp_ajax_wcrb_update_profile_photo', [ $this, 'wcrb_update_profile_photo' ] );
        add_filter( 'get_avatar', [ $this, 'wcrb_custom_avatar' ], 10, 5 );

        add_action( 'wp_ajax_wcrb_get_chart_data', [$this, 'ajax_wcrb_get_chart_data'] );
        add_action( 'wp_ajax_nopriv_wcrb_get_chart_data', [$this, 'ajax_wcrb_get_chart_data'] );

        // Remember the label printer each user picked (screen=print-screen).
        add_action( 'wp_ajax_wcrb_save_label_settings', [ $this, 'ajax_save_label_settings' ] );

        // The label printer is a standalone page and must NOT load the dashboard
        // stylesheet: it hides every <body> child except .dashboard-wrapper with
        // `display: none !important`, which blanked the label. Runs after the
        // dashboard enqueues (priority 99999).
        add_action( 'wp_enqueue_scripts', [ $this, 'dequeue_dashboard_styles_for_label' ], 100000 );
    }

    /**
     * Drop the dashboard stylesheets on the standalone label printer page
     * (screen=print-screen & rbtemplate=print_label). The label ships all of its
     * own CSS inline, so none of the dashboard chrome styling is wanted — and the
     * `body > *:not(.dashboard-wrapper) { display: none !important }` rule in it
     * makes the label invisible.
     *
     * style.css is registered twice under two handles (see clean_and_enqueue_dashboard_assets()
     * — `wcrb-myaccount-overrides` is the post-select2 copy of the same file), so both have to
     * go: dequeuing only `wcrb-myaccount-styles` left the hide rule in play and blanked the page.
     */
    public function dequeue_dashboard_styles_for_label() {
        if ( ! isset( $_GET['screen'], $_GET['rbtemplate'] ) ) {
            return;
        }

        if ( 'print-screen' !== sanitize_text_field( wp_unslash( $_GET['screen'] ) )
            || 'print_label' !== sanitize_text_field( wp_unslash( $_GET['rbtemplate'] ) ) ) {
            return;
        }

        foreach ( array( 'wcrb-myaccount-styles', 'wcrb-myaccount-overrides', 'wcrb-dark-mode' ) as $wcrb_style_handle ) {
            wp_dequeue_style( $wcrb_style_handle );
        }
    }

    /**
     * Persist the label printer preferences of the current user.
     *
     * Stored in user meta so the same printer / copies come back on the next
     * label visit, on any browser.
     */
    public function ajax_save_label_settings() {
        if ( ! check_ajax_referer( 'wcrb_dashboard_nonce', 'nonce', false ) ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Invalid security token', 'computer-repair-shop' ) ) );
        }

        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => esc_html__( 'You must be logged in.', 'computer-repair-shop' ) ) );
        }

        $printers = wcrb_get_label_printers();

        $printer = isset( $_POST['printer'] ) ? sanitize_key( wp_unslash( $_POST['printer'] ) ) : '';
        if ( ! isset( $printers[ $printer ] ) ) {
            $printer = (string) key( $printers );
        }

        $copies = isset( $_POST['copies'] ) ? max( 1, min( 50, intval( $_POST['copies'] ) ) ) : 1;

        $settings = array(
            'printer' => $printer,
            'copies'  => $copies,
        );

        update_user_meta( get_current_user_id(), '_wcrb_label_settings', $settings );

        wp_send_json_success( $settings );
    }

    public function load_combined_template( $template ) {
        if ( is_page_template( 'myaccount_dashboard.php' ) ) {
            $custom_path = MYACCOUNT_TEMP_DIR . 'myaccount_dashboard.php';
            return file_exists( $custom_path ) ? $custom_path : $template;
        }
        return $this->load_myaccount_template( $template );
    }

    public function register_template( $templates ) {
        $templates['myaccount_dashboard.php'] = __( 'RepairBuddy Dashboard', 'computer-repair-shop' );
        return $templates;
    }

    public function load_template( $template ) {
        if ( is_page_template( 'myaccount_dashboard.php' ) ) {
            return MYACCOUNT_TEMP_DIR . 'myaccount_dashboard.php';
        }
        return $template;
    }

    public function load_myaccount_template( $template ) {
        if ( ! is_singular( 'page' ) ) {
            return $template;
        }
        global $post;
        
        // Check if template is already assigned
        $current_template = get_page_template_slug( $post->ID );
        if ( $current_template === 'myaccount_dashboard.php' ) {
            $custom_path = MYACCOUNT_TEMP_DIR . 'myaccount_dashboard.php';
            return file_exists( $custom_path ) ? $custom_path : $template;
        }

        // Only check shortcode if template isn't already assigned
        if ( has_shortcode( $post->post_content, 'wc_cr_my_account' ) ) {
            $current_template = get_post_meta( $post->ID, '_wp_page_template', true );
            if ( $current_template !== 'myaccount_dashboard.php' ) {
                update_post_meta( $post->ID, '_wp_page_template', 'myaccount_dashboard.php' );
            }
            $custom_path = MYACCOUNT_TEMP_DIR . 'myaccount_dashboard.php';
            return file_exists( $custom_path ) ? $custom_path : $template;
        }

        return $template;
    }
    
    public function nuclear_cleaner() {
    if ( ! is_singular( 'page' ) || ! has_shortcode( get_post()->post_content, 'wc_cr_my_account' ) ) {
        return;
    }

    global $wp_scripts, $wp_styles;

    // Define EXACTLY what is allowed to stay.
    // If a handle is NOT in this list, it will be deleted.
    $allowed_handles = [
        // WordPress Core
        'jquery', 'jquery-core', 'jquery-migrate', 'wp-i18n', 'wp-hooks', 'wp-util', 'dashicons', 'signature-pad',
        
        // Your Plugin Assets (From your enqueue handles)
        'wcrb-bootstrap-js', 'chart-js', 'select2', 'wcrb-ajax-handler', 'wcrb-ajax',
        'wcrb-dashboard-charts', 'wcrb_timelog_script', 'wcrb-profile-edit', 'wcrb-customers-script', 'wcrb-customer-appointments',
        'fullcalendar-core', 'fullcalendar-locales', 'frontend-calendar',
        'wcrb-expenses-script', 'wcrb-expense-categories-script', 'wcrb-payments-script', 'wcrb-report-view', 'wcrb_ajax',
        'rb_booking_system_js', 'intl-tel-input', 'wcrb-next-service-js', 'wcrb-job-editor', 'wcrb-repair-flow',
        
        // Your Styles
        'wcrb-bootstrap-css', 'bootstrap-icons', 'wcrb-dark-mode', 
        'wcrb-myaccount-styles', 'checkstatus-style',
        // Web font enqueued by clean_and_enqueue_dashboard_assets(); without this it
        // would be stripped here and the dashboard would fall back to a system font.
        'wcrb-google-fonts-inter'
    ];

    // On the Job / Estimate Editor screens we also keep WP core assets (TinyMCE,
    // media) so the rich text editor works exactly like in wp-admin.
    $keep_core_assets = ( isset( $_GET['screen'] ) && in_array( sanitize_text_field( $_GET['screen'] ), array( 'edit-job', 'edit-estimate' ), true ) );

    if ( $keep_core_assets ) {
        // Handles that may be inline-only (no wp-includes src) but are required
        // by the editor / media UI.
        $allowed_handles = array_merge( $allowed_handles, array(
            'editor-buttons', 'media-views', 'imgareaselect', 'wp-jquery-ui-dialog',
            'mediaelement', 'wp-mediaelement', 'buttons', 'wp-color-picker',
        ) );
    }

    // Wipe Scripts
    foreach ( $wp_scripts->queue as $handle ) {
        if ( in_array( $handle, $allowed_handles ) ) {
            continue;
        }
        if ( $keep_core_assets && $this->is_core_asset( $wp_scripts, $handle ) ) {
            continue;
        }
        wp_dequeue_script( $handle );
    }

    // Wipe Styles
    foreach ( $wp_styles->queue as $handle ) {
        if ( in_array( $handle, $allowed_handles ) ) {
            continue;
        }
        if ( $keep_core_assets && $this->is_core_asset( $wp_styles, $handle ) ) {
            continue;
        }
        wp_dequeue_style( $handle );
    }

    // KILL HARDCODED INJECTIONS
    // These items bypass the queue, so we have to unhook them manually.
    remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
    remove_action( 'wp_print_styles', 'print_emoji_styles' );
    remove_action( 'wp_footer', 'elementor_render_footer_templates', 10 );
    
    // If The7 is still injecting things:
    remove_action( 'wp_footer', 'the7_render_footer_logic', 10 ); // Hypothetical name, adjust if known
}

    /**
     * Whether a queued handle points at a WordPress core asset under wp-includes.
     *
     * @param WP_Dependencies $registry Scripts or styles registry.
     * @param string          $handle   Handle to inspect.
     * @return bool
     */
    protected function is_core_asset( $registry, $handle ) {
        if ( empty( $registry->registered[ $handle ] ) ) {
            return false;
        }

        $src = $registry->registered[ $handle ]->src;
        if ( empty( $src ) || ! is_string( $src ) ) {
            return false;
        }

        return ( strpos( $src, '/wp-includes/' ) !== false );
    }


    public function clean_and_enqueue_dashboard_assets() {
        if ( ! is_singular( 'page' ) || ( ! has_shortcode( get_post()->post_content, 'wc_cr_my_account' )  ) ) {
            return;
        }

        // Prevent double enqueuing
        static $enqueued = false;
        if ($enqueued) {
            return;
        }
        $enqueued = true;

        // The requested dashboard screen ('' means "no screen, show the dashboard").
        $current_screen = isset( $_GET['screen'] ) ? sanitize_text_field( wp_unslash( $_GET['screen'] ) ) : '';

        add_filter('show_admin_bar', '__return_false');

        // Only dequeue, don't deregister (less destructive)
        $allowed_scripts = ['jquery', 'jquery-core', 'jquery-migrate', 'wp-i18n', 'wp-hooks', 'wp-util', 'wcrb-next-service-js'];
        $allowed_styles = ['dashicons'];

        foreach ( wp_scripts()->queue as $handle ) {
            if ( ! in_array( $handle, $allowed_scripts ) ) {
                wp_dequeue_script( $handle );
            }
        }

        foreach ( wp_styles()->queue as $handle ) {
            if ( ! in_array( $handle, $allowed_styles ) ) {
                wp_dequeue_style( $handle );
            }
        }
        // 1. Remove Emoji Support
        remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
        remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
        remove_action( 'wp_print_styles', 'print_emoji_styles' );
        remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
        remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );

        // 2. Remove WP Generator and other junk
        remove_action( 'wp_head', 'wp_generator' );
        remove_action( 'wp_head', 'rsd_link' );
        remove_action( 'wp_head', 'wlwmanifest_link' );

        // 3. Specifically target Elementor & The7 Footer Injection
        remove_action( 'wp_footer', 'elementor_render_footer_templates', 10 ); // Kills the template script tags you saw

        // Enqueue your dashboard dependencies
        wp_enqueue_script( 'jquery' );
        // Use unique handle for Bootstrap JS
        wp_enqueue_script( 'wcrb-bootstrap-js', MYACCOUNT_FOLDER_URL . '/js/bootstrap.bundle.min.js', ['jquery'], '5.3.2', true );
        wp_enqueue_script( 'chart-js', MYACCOUNT_FOLDER_URL . '/js/chart.js', [], '4.5.1', true );
        wp_enqueue_script( 'select2', WC_COMPUTER_REPAIR_DIR_URL . '/assets/admin/js/select2.min.js', ['jquery'], '4.0.13', true );

        if ( isset( $_GET['screen'] ) && sanitize_text_field( $_GET['screen'] ) === 'signature_request' ) {
            wp_enqueue_script( 'signature-pad',  MYACCOUNT_FOLDER_URL . '/js/signature_pad.umd.min.js', ['jquery'], '4.0.0', true );
        }

        // Get AJAX data
        $ajax_data = array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('wcrb_dashboard_nonce')
        );

        // ====== IMPORTANT: Load wcrb_ajax.js FIRST ======
        wp_enqueue_script( 'wcrb-ajax-handler', MYACCOUNT_FOLDER_URL . '/js/wcrb_ajax.js', ['jquery', 'wcrb-bootstrap-js'], WC_CR_SHOP_VERSION, true );
        wp_localize_script( 'wcrb-ajax-handler', 'wcrb_ajax', $ajax_data );

        // ====== Also register it as 'wcrb-ajax' for other scripts that depend on it ======
        // This is an alias with NO source: wcrb_ajax.js is already loaded above as
        // 'wcrb-ajax-handler'. Giving it a real src would include the file twice and
        // double-bind its handlers (e.g. duplicate "Take Payment" entries).
        wp_register_script( 'wcrb-ajax', false, array( 'jquery', 'wcrb-bootstrap-js', 'wcrb-ajax-handler' ), WC_CR_SHOP_VERSION, true );

        // The sign-in screen renders the same palette dropdown as the top bar, and
        // wcrbscript.js owns the theme state (shared storage key + user meta). Load
        // it there too so a choice made before signing in is remembered.
        //
        // Signed-in screens get the same handle below, with the chart library; on the
        // sign-in screen there is no chart, so the lighter dependency set is enough.
        if ( ! is_user_logged_in() ) {
            wp_enqueue_script( 'wcrb-dashboard-charts', MYACCOUNT_FOLDER_URL . '/js/wcrbscript.js', ['jquery', 'wcrb-bootstrap-js', 'wcrb-ajax-handler'], WC_CR_SHOP_VERSION, true );
            wp_localize_script( 'wcrb-dashboard-charts', 'wcrbAjax', $ajax_data );
        } else {
            wp_enqueue_script( 'wcrb-dashboard-charts', MYACCOUNT_FOLDER_URL . '/js/wcrbscript.js', ['jquery', 'wcrb-bootstrap-js', 'chart-js', 'wcrb-ajax-handler'], WC_CR_SHOP_VERSION, true );
        }


        // Charts only exist on the Dashboard / customer dashboard screens. Building
        // their dataset costs a query per day plus a full totalling pass per job, so
        // never compute it for the other ~20 dashboard screens.
        //
        // On the dashboard itself the data is fetched by wcrbscript.js over AJAX,
        // so it is not localized here either — that used to run the whole cost
        // twice on every dashboard load.
        if ( '' === $current_screen || 'dashboard' === $current_screen ) {
            // Also localize AJAX data for charts script (using camelCase)
            wp_localize_script( 'wcrb-dashboard-charts', 'wcrbAjax', $ajax_data );
        }

        if ( ! is_user_logged_in() ) {
            wp_localize_script( 'wcrb-dashboard-charts', 'wcrbAjax', $ajax_data );
        }

        // Register scripts for later usages
        if ( isset( $_GET['screen'] ) && sanitize_text_field( $_GET['screen'] ) === 'timelog' ) {
            wp_enqueue_script( 'wcrb_timelog_script',  MYACCOUNT_FOLDER_URL . '/js/wcrb_timelog.js', ['jquery', 'wcrb-bootstrap-js', 'chart-js', 'wcrb-ajax-handler'], WC_CR_SHOP_VERSION, true );

            $WCRB_TIME_MANAGEMENT = WCRB_TIME_MANAGEMENT::getInstance();
        
            wp_localize_script( 'wcrb_timelog_script', 'wcrb_timelog_i18n', array(
                'timer_started'         => __('Timer started!', 'computer-repair-shop'),
                'timer_paused'          => __('Timer paused', 'computer-repair-shop'),
                'timer_running'         => __('Running', 'computer-repair-shop'),
                'timer_stopped'         => __('Stopped', 'computer-repair-shop'),
                'time_entry_saved'      =>/* translators: %d: number of minutes */ __('Time entry saved! (%d minutes)', 'computer-repair-shop'),
                'timelog_page_url'      => esc_url( get_permalink( $this->_myaccount_page_id ) ),
                'work_description_required' => __('Please enter work description before starting timer.', 'computer-repair-shop'),
                'activity_type_required'    => __('Please select activity type before starting timer.', 'computer-repair-shop'),
                'ajax_url'                 => admin_url('admin-ajax.php'),
                'wcrb_timelog_nonce_field' => wp_create_nonce( 'wcrb_timelog_nonce_action' ),
                'current_user_id'          => get_current_user_id(),
                'time_entry_saved'          => esc_html__( 'Record updated!', 'computer-repair-shop' ),
                'active_timer'             => $WCRB_TIME_MANAGEMENT->get_active_timer_payload( get_current_user_id() ),
                'timer_resumed'            => __( 'Timer resumed', 'computer-repair-shop' ),
                'timer_start_error'        => __( 'Could not start the timer. Please try again.', 'computer-repair-shop' ),
                'timer_pause_error'        => __( 'Could not pause the timer. Please try again.', 'computer-repair-shop' ),
                'timer_resume_error'       => __( 'Could not resume the timer. Please try again.', 'computer-repair-shop' ),
                'timer_stop_error'         => __( 'Could not stop the timer. Please try again.', 'computer-repair-shop' ),
                'save_error'               => __( 'Failed to save time entry.', 'computer-repair-shop' ),
                'weekly_chart_data'         => $WCRB_TIME_MANAGEMENT->get_weekly_chart_data(get_current_user_id(), 'week'),
                'hours_worked'              => __('Hours Worked', 'computer-repair-shop'),
                'weekly_hours_chart'        => __('Weekly Hours Distribution', 'computer-repair-shop'),
                'hours'                     => __('Hours', 'computer-repair-shop'),
                'end_time_after_start'  => esc_html__( 'End time must be after start time', 'computer-repair-shop' ),
            ));
        }

        // Conditionally enqueue profile edit script
        if ( isset( $_GET['screen'] ) && sanitize_text_field( $_GET['screen'] ) === 'profile' ) {
            wp_enqueue_script( 'wcrb-profile-edit', MYACCOUNT_FOLDER_URL . '/js/profile-edit.js', ['jquery', 'wcrb-ajax'], WC_CR_SHOP_VERSION, true );
        }

        if ( isset( $_GET['screen'] ) && sanitize_text_field( $_GET['screen'] ) === 'calendar'
            && wcrb_user_is_staff() ) {
            // Get next service date option
            $wcrb_next_service_date = get_option('wcrb_next_service_date');
            $_enable_next_service_d = ($wcrb_next_service_date == 'on') ? 'yes' : 'no';

            wp_enqueue_script( 'fullcalendar-core', WC_COMPUTER_REPAIR_DIR_URL . '/assets/admin/js/fullcalendar/index.global.min.js', ['jquery'], '6.1.19', true );
            wp_enqueue_script( 'fullcalendar-locales', WC_COMPUTER_REPAIR_DIR_URL . '/assets/admin/js/fullcalendar/locales-all.global.min.js', array('fullcalendar-core'), '6.1.19', true );
            
            // Enqueue your custom calendar script
            wp_enqueue_script( 'frontend-calendar', MYACCOUNT_FOLDER_URL . '/js/frontend-calendar.js', ['jquery', 'wcrb-bootstrap-js', 'wcrb-ajax-handler'], WC_CR_SHOP_VERSION, true );
            
            wp_localize_script( 'frontend-calendar', 'calendar_frontend_vars', array(
                'ajax_url'               => admin_url('admin-ajax.php'),
                'nonce'                  => wp_create_nonce('wcrb_frontend_calendar_nonce'),
                'locale'                 => str_replace('_', '-', get_locale()),
                'is_user_logged_in'      => is_user_logged_in(),
                'user_id'                => get_current_user_id(),
                'user_roles'             => wp_get_current_user()->roles,
                'enable_next_service'    => $_enable_next_service_d,
                'pickup_date_label'      => wcrb_get_label('pickup_date', 'first'),
                'delivery_date_label'    => wcrb_get_label('delivery_date', 'first'),
                'nextservice_date_label' => wcrb_get_label('nextservice_date', 'first'),
                'day'                    => esc_html__( 'Day', 'computer-repair-shop' ),
                'month'                  => esc_html__( 'Month', 'computer-repair-shop' ),
                'week'                   => esc_html__( 'Week', 'computer-repair-shop' ),
                'list'                   => esc_html__( 'List', 'computer-repair-shop' ),
                'today'                  => esc_html__( 'Today', 'computer-repair-shop' ),
                'has_appointments'       => class_exists('WC_CR_Appointments_Manager') ? 'yes' : 'no',
                'is_customer'            => in_array('customer', wp_get_current_user()->roles),
                'is_technician'          => in_array('technician', wp_get_current_user()->roles),
                'is_admin'               => in_array('administrator', wp_get_current_user()->roles),
                'is_store_manager'       => in_array('store_manager', wp_get_current_user()->roles),
                'can_see_my_assignments' => $this->user_can_see_my_assignments(wp_get_current_user()->roles),
                'available_filters'      => array(
                    'all'            => true,
                    'jobs'           => true,
                    'estimates'      => true,
                    'appointments'   => class_exists('WC_CR_Appointments_Manager') ? true : false,
                    'my_assignments' => $this->user_can_see_my_assignments( wp_get_current_user()->roles )
                )
            ));
        }
        
        // Web font: Inter, used throughout the dashboard stylesheet. Enqueued rather
        // than printed as a raw <link> so it follows WordPress's asset system and is
        // not stripped by nuclear_cleaner(). Must be listed in $allowed_handles there.
        wp_enqueue_style(
            'wcrb-google-fonts-inter',
            'https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap',
            array(),
            null,
            'all'
        );

        // Use unique handle for Bootstrap CSS
        wp_enqueue_style( 'wcrb-bootstrap-css', MYACCOUNT_FOLDER_URL . '/css/bootstrap.min.css', [], '5.3.2', 'all' );
        wp_enqueue_style( 'bootstrap-icons',       MYACCOUNT_FOLDER_URL . '/css/bootstrap-icons.min.css', [], '1.13.1', 'all' );
        $dashboard_stylesheet       = MYACCOUNT_TEMP_DIR . 'css' . DS . 'style.css';
        $dashboard_style_version    = filemtime( $dashboard_stylesheet );
        $dashboard_style_version    = false !== $dashboard_style_version ? $dashboard_style_version : WC_CR_SHOP_VERSION;
        /*
         * Order matters: Bootstrap first (it defines the framework's own light/dark
         * variables), then the dashboard sheet, then the dark-mode supplement.
         * Registered this way Bootstrap's `[data-bs-theme=dark]` block can no longer
         * be re-declared on top of the dashboard tokens.
         */
        wp_enqueue_style( 'wcrb-myaccount-styles', MYACCOUNT_FOLDER_URL . '/css/style.css', [ 'wcrb-bootstrap-css', 'bootstrap-icons' ], $dashboard_style_version, 'all' );
        wp_enqueue_style( 'wcrb-dark-mode',        MYACCOUNT_FOLDER_URL . '/css/dark-mode.css', [ 'wcrb-myaccount-styles' ], $dashboard_style_version, 'all' );
        wp_enqueue_style( 'select2',               WC_COMPUTER_REPAIR_DIR_URL . '/assets/admin/css/select2.min.css', [], '4.0.13', 'all' );
        /*
         * Follow-up registration: the dashboard sheet also styles the select2
         * dropdowns, so one copy is loaded again *after* select2 to win that tie —
         * the browser serves the already-cached file, so this costs no extra
         * download. Keep the handle and the two registrations in step.
         */
        wp_enqueue_style( 'wcrb-myaccount-overrides', MYACCOUNT_FOLDER_URL . '/css/style.css', [ 'wcrb-myaccount-styles', 'select2' ], $dashboard_style_version, 'all' );
        wp_register_style( 'checkstatus-style',     MYACCOUNT_FOLDER_URL . '/css/statuscheck.css', [], WC_CR_SHOP_VERSION, 'all' );

        // Conditionally enqueue expenses scripts
        if ( isset( $_GET['screen'] ) && sanitize_text_field( $_GET['screen'] ) === 'expenses' ) {
            wp_enqueue_script( 'wcrb-expenses-script', MYACCOUNT_FOLDER_URL . '/js/expenses.js', ['jquery', 'wcrb-bootstrap-js', 'wcrb-ajax'], WC_CR_SHOP_VERSION, true );
            
            // Localize script with necessary data
            wp_localize_script( 'wcrb-expenses-script', 'expenses_data', array(
                'ajax_url'        => admin_url('admin-ajax.php'),
                'nonce'           => wp_create_nonce('wcrb_expense_nonce'),
                'currency_symbol' => return_wc_rb_currency_symbol(),
                'date_format'     => get_option('date_format'),
                'i18n' => array(
                    'confirm_delete' => __('Are you sure you want to delete this expense?', 'computer-repair-shop'),
                    'loading'        => __('Loading...', 'computer-repair-shop'),
                    'error'          => __('An error occurred', 'computer-repair-shop')
                )
            ));
        }
        
        // Conditionally enqueue expense categories script
        if ( isset( $_GET['screen'] ) && sanitize_text_field( $_GET['screen'] ) === 'expense_categories' ) {
            wp_enqueue_script( 'wcrb-expense-categories-script', MYACCOUNT_FOLDER_URL . '/js/expense-categories.js', ['jquery', 'wcrb-bootstrap-js', 'wcrb-ajax'], WC_CR_SHOP_VERSION, true );
            
            wp_localize_script( 'wcrb-expense-categories-script', 'categories_data', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('wcrb_expense_category_nonce'),
                'i18n' => array(
                    'confirm_delete' => __('Are you sure you want to delete this category?', 'computer-repair-shop'),
                    'loading' => __('Loading...', 'computer-repair-shop')
                )
            ));
        }

        // Conditionally enqueue the Reports screen stylesheet: it carries the
        // report-relevant CSS from the backend (assets/admin/css/style.css) and the
        // print screens, scoped to .wcrb-report-view, plus the A4 sheet rules.
        if ( isset( $_GET['screen'] ) && sanitize_text_field( $_GET['screen'] ) === 'reports'
             && wcrb_user_is_manager() ) {

            $wcrb_report_css_version = filemtime( MYACCOUNT_TEMP_DIR . 'css' . DS . 'report-view.css' );
            $wcrb_report_css_version = false !== $wcrb_report_css_version ? $wcrb_report_css_version : WC_CR_SHOP_VERSION;

            wp_enqueue_style( 'wcrb-report-view', MYACCOUNT_FOLDER_URL . '/css/report-view.css', array(), $wcrb_report_css_version, 'all' );
        }

        // Conditionally enqueue the Payments screen script (validity toggle).
        if ( isset( $_GET['screen'] ) && sanitize_text_field( $_GET['screen'] ) === 'payments'
             && wcrb_user_is_manager() ) {

            wp_enqueue_script( 'wcrb-payments-script', MYACCOUNT_FOLDER_URL . '/js/payments.js', ['jquery', 'wcrb-bootstrap-js', 'wcrb-ajax'], WC_CR_SHOP_VERSION, true );

            wp_localize_script( 'wcrb-payments-script', 'payments_data', array(
                'ajax_url' => admin_url( 'admin-ajax.php' ),
                'i18n'     => array(
                    'saving' => __( 'Saving…', 'computer-repair-shop' ),
                    'error'  => __( 'An error occurred', 'computer-repair-shop' ),
                ),
            ) );
        }

        // Conditionally enqueue Customers CRM script
        if ( isset( $_GET['screen'] ) && sanitize_text_field( $_GET['screen'] ) === 'customers' ) {
            wp_enqueue_script( 'wcrb-customers-script', MYACCOUNT_FOLDER_URL . '/js/customers.js', ['jquery', 'wcrb-bootstrap-js', 'wcrb-ajax'], WC_CR_SHOP_VERSION, true );

            wp_localize_script( 'wcrb-customers-script', 'customers_data', array(
                'ajax_url' => admin_url( 'admin-ajax.php' ),
                'nonce'    => wp_create_nonce( 'wcrb_customer_crm_nonce' ),
                'per_page' => 100,
                'i18n'     => array(
                    'loading'   => __( 'Loading...', 'computer-repair-shop' ),
                    'load_more' => __( 'Load more', 'computer-repair-shop' ),
                    'no_more'   => __( 'No more customers.', 'computer-repair-shop' ),
                    'error'     => __( 'An error occurred. Please try again.', 'computer-repair-shop' ),
                    'select'    => __( 'Select a customer from the list.', 'computer-repair-shop' ),
                    'saving'    => __( 'Saving...', 'computer-repair-shop' ),
                    'showing'   =>/* translators: 1: index of the first customer shown, 2: total number of customers */ __( 'Showing %1$s of %2$s', 'computer-repair-shop' ),
                ),
            ) );
        }

        // Conditionally enqueue the customer appointments request script
        if ( isset( $_GET['screen'] ) && sanitize_text_field( $_GET['screen'] ) === 'appointments'
             && in_array( 'customer', (array) wp_get_current_user()->roles, true ) ) {
            wp_enqueue_script( 'wcrb-customer-appointments', MYACCOUNT_FOLDER_URL . '/js/customer-appointments.js', ['jquery', 'wcrb-bootstrap-js'], WC_CR_SHOP_VERSION, true );

            wp_localize_script( 'wcrb-customer-appointments', 'wcrbCustomerAppointments', array(
                'ajax_url'    => admin_url( 'admin-ajax.php' ),
                'slots_nonce' => wp_create_nonce( 'wcrb_appointment_nonce' ),
                'i18n'        => array(
                    'loading'     => __( 'Loading…', 'computer-repair-shop' ),
                    'choose_date' => __( 'Choose a date first', 'computer-repair-shop' ),
                    'select_time' => __( 'Select Time', 'computer-repair-shop' ),
                    'no_slots'    => __( 'No time slots available', 'computer-repair-shop' ),
                    'sending'     => __( 'Sending…', 'computer-repair-shop' ),
                    'error'       => __( 'An error occurred. Please try again.', 'computer-repair-shop' ),
                ),
            ) );
        }

        // Conditionally enqueue the editor (front-end edit-job AND edit-estimate
        // screens — the same class/JS serves both; without this the estimate route
        // had no tab switching, no editor placement, no AJAX: no items on the
        // Overview, no notes, no totals, no convert/email wiring).
        $wcrb_editor_screen = isset( $_GET['screen'] ) ? sanitize_text_field( $_GET['screen'] ) : '';

        if ( in_array( $wcrb_editor_screen, array( 'edit-job', 'edit-estimate' ), true )
             && wcrb_user_is_staff() ) {

            // Rich text + media support for the Details tab.
            wp_enqueue_editor();
            wp_enqueue_media();

            wp_enqueue_script( 'wcrb-job-editor', MYACCOUNT_FOLDER_URL . '/js/edit-job.js', array( 'jquery', 'wcrb-bootstrap-js', 'wcrb-ajax' ), WC_CR_SHOP_VERSION, true );

            $wcrb_job_id      = isset( $_GET['job_id'] ) ? intval( $_GET['job_id'] ) : 0;
            $wcrb_job_devices = array();
            $wcrb_device_data = $wcrb_job_id ? get_post_meta( $wcrb_job_id, '_wc_device_data', true ) : array();
            if ( is_array( $wcrb_device_data ) ) {
                foreach ( $wcrb_device_data as $wcrb_device ) {
                    $wcrb_pid = isset( $wcrb_device['device_post_id'] ) ? $wcrb_device['device_post_id'] : '';
                    if ( empty( $wcrb_pid ) ) {
                        continue;
                    }
                    $wcrb_serial = isset( $wcrb_device['device_id'] ) ? $wcrb_device['device_id'] : '';
                    $wcrb_label  = function_exists( 'return_device_label' ) ? return_device_label( $wcrb_pid ) : get_the_title( $wcrb_pid );
                    $wcrb_value  = ( $wcrb_serial !== '' ) ? $wcrb_pid . '_' . $wcrb_serial : $wcrb_pid;
                    $wcrb_text   = $wcrb_label . ( $wcrb_serial !== '' ? ' (' . $wcrb_serial . ')' : '' );
                    $wcrb_job_devices[] = array( 'value' => $wcrb_value, 'text' => $wcrb_text );
                }
            }

            wp_localize_script( 'wcrb-job-editor', 'wcrbJobEditor', array(
                'ajax_url'    => admin_url( 'admin-ajax.php' ),
                // Free installs: the editor hides/disables its Pro-only controls and
                // edit-job.js uses this flag to ignore hand-made clicks/submits.
                'pro'         => ( function_exists( 'wc_rs_license_state' ) && wc_rs_license_state() ),
                'notes_nonce' => wp_create_nonce( 'wcrb_job_notes_nonce' ),
                'extra_nonce' => wp_create_nonce( 'wcrb_job_extra_nonce' ),
                'history_nonce' => wp_create_nonce( 'wcrb_job_history_nonce' ),
                'appt_nonce'    => wp_create_nonce( 'wcrb_job_editor_appt_nonce' ),
                'appt_slots_nonce' => wp_create_nonce( 'wcrb_appointment_nonce' ),
                'expense_nonce' => wp_create_nonce( 'wcrb_expense_nonce' ),
                'expense_refresh_nonce' => wp_create_nonce( 'wcrb_job_editor_expense_nonce' ),
                'review_nonce'  => wp_create_nonce( 'request_review_security' ),
                'feedback_refresh_nonce' => wp_create_nonce( 'wcrb_job_editor_feedback_nonce' ),
                'customer_nonce' => wp_create_nonce( 'wcrb_job_editor_customer_nonce' ),
                // Nonce the editor's own save endpoint expects. The form also carries
                // wcrb_frontend_edit_nonce, which the endpoint accepts as a fallback.
                'save_nonce' => wp_create_nonce( 'wcrb_job_editor_save_nonce' ),
                'device_nonce' => wp_create_nonce( 'wcrb_job_editor_device_nonce' ),
                'recent_nonce' => wp_create_nonce( 'wcrb_job_editor_recent_nonce' ),
                'payments_nonce' => wp_create_nonce( 'wcrb_job_editor_payments_nonce' ),
                'totals_nonce' => wp_create_nonce( 'wcrb_job_editor_totals_nonce' ),
                'history_refresh_nonce' => wp_create_nonce( 'wcrb_job_editor_history_nonce' ),
                'technician_nonce' => wp_create_nonce( 'wcrb_job_editor_technician_nonce' ),
                // Service row editor (options + free-text draft services).
                'services_nonce' => wp_create_nonce( 'wcrb_nonce_adrepairbuddy' ),
                'device_label' => ( empty( get_option( 'wc_device_label' ) ) ) ? esc_html__( 'Device', 'computer-repair-shop' ) : get_option( 'wc_device_label' ),
                'job_devices' => $wcrb_job_devices,
                'i18n'        => array(
                    'saving'     => __( 'Saving…', 'computer-repair-shop' ),
                    'note_added' => __( 'Note added.', 'computer-repair-shop' ),
                    'error'      => __( 'An error occurred. Please try again.', 'computer-repair-shop' ),
                    'select_device' => __( 'Select a device first.', 'computer-repair-shop' ),
                    'loading'     => __( 'Loading…', 'computer-repair-shop' ),
                    'other'       => __( 'Other (new service)', 'computer-repair-shop' ),
                    'select_service' => __( 'Please select a service.', 'computer-repair-shop' ),
                    'service_name_required' => __( 'Please enter the service name.', 'computer-repair-shop' ),
                    'eval_unavailable' => __( 'Evaluation is unavailable.', 'computer-repair-shop' ),
                    'dropzone_label'     => __( 'Please type a label before dropping files.', 'computer-repair-shop' ),
                    'dropzone_uploading' => __( 'Uploading…', 'computer-repair-shop' ),
                    'dropzone_saving'    => __( 'Saving…', 'computer-repair-shop' ),
                    'dropzone_attached'  => __( 'file(s) attached.', 'computer-repair-shop' ),
                    'dropzone_failed'    => __( 'Upload failed. Please try again.', 'computer-repair-shop' ),
                ),
            ) );
        }

        // Conditionally enqueue the Repair Flow board (front-end staff screen).
        if ( isset( $_GET['screen'] ) && sanitize_text_field( $_GET['screen'] ) === 'repair-flow'
             && wcrb_user_is_staff() ) {

            wp_enqueue_script( 'wcrb-repair-flow', MYACCOUNT_FOLDER_URL . '/js/repair-flow.js', array( 'jquery', 'wcrb-bootstrap-js', 'wcrb-ajax' ), WC_CR_SHOP_VERSION, true );

            wp_localize_script( 'wcrb-repair-flow', 'wcrbFlow', array(
                'ajax_url' => admin_url( 'admin-ajax.php' ),
                'nonce'    => wp_create_nonce( 'wcrb_nonce_adrepairbuddy' ),
                'i18n'     => array(
                    'moving' => __( 'Moving…', 'computer-repair-shop' ),
                    'moved'  => __( 'Job moved.', 'computer-repair-shop' ),
                    'error'  => __( 'Could not move the job. Please try again.', 'computer-repair-shop' ),
                    'choose' => __( 'Which status should this job have in this column?', 'computer-repair-shop' ),
                    'pro_required' => __( 'You need the Pro version for this handling.', 'computer-repair-shop' ),
                    'saving' => __( 'Saving…', 'computer-repair-shop' ),
                    'save_error' => __( 'Could not save the settings.', 'computer-repair-shop' ),
                ),
            ) );
        }

        if ( isset( $_GET['screen'] ) && sanitize_text_field( $_GET['screen'] ) === 'book-my-device' ) {
            global $wp_locale;
            // Get custom labels from plugin settings with defaults
            $_note_label            = ( empty( get_option( 'wc_note_label' ) ) ) ? esc_html__( 'Note', 'computer-repair-shop' ) : get_option( 'wc_note_label' );
            $_pin_code_label        = ( empty( get_option( 'wc_pin_code_label' ) ) ) ? esc_html__( 'Pin Code/Password', 'computer-repair-shop' ) : get_option( 'wc_pin_code_label' );
            $_device_label          = ( empty( get_option( 'wc_device_label' ) ) ) ? esc_html__( 'Device', 'computer-repair-shop' ) : get_option( 'wc_device_label' );
            $_device_brand_label    = ( empty( get_option( 'wc_device_brand_label' ) ) ) ? esc_html__( 'Device Brand', 'computer-repair-shop' ) : get_option( 'wc_device_brand_label' );
            $_device_label_plural   = ( empty( get_option( 'wc_device_label_plural' ) ) ) ? esc_html__( 'Devices', 'computer-repair-shop' ) : get_option( 'wc_device_label_plural' );
            $_device_type_label     = ( empty( get_option( 'wc_device_type_label' ) ) ) ? esc_html__( 'Device Type', 'computer-repair-shop' ) : get_option( 'wc_device_type_label' );
            $_device_type_label_plural = ( empty( get_option( 'wc_device_type_label_plural' ) ) ) ? esc_html__( 'Device Type', 'computer-repair-shop' ) : get_option( 'wc_device_type_label_plural' );
            
            // Also get other labels that might be in use
            $_casenumber_label      = ( empty( get_option( 'wc_casenumber_label' ) ) ) ? esc_html__( 'Case Number', 'computer-repair-shop' ) : get_option( 'wc_casenumber_label' );
            $_service_label         = ( empty( get_option( 'wc_service_label' ) ) ) ? esc_html__( 'Service', 'computer-repair-shop' ) : get_option( 'wc_service_label' );
            $_service_label_plural  = ( empty( get_option( 'wc_service_label_plural' ) ) ) ? esc_html__( 'Services', 'computer-repair-shop' ) : get_option( 'wc_service_label_plural' );

            // Enqueue styles
            wp_enqueue_style('rb_booking_system', WC_COMPUTER_REPAIR_DIR_URL . '/assets/css/booking_system.css', array(), WC_CR_SHOP_VERSION, 'all');
            wp_enqueue_script('rb_booking_system_js', WC_COMPUTER_REPAIR_DIR_URL . '/assets/js/booking_system.js', ['jquery'], WC_CR_SHOP_VERSION, true);
            wp_enqueue_script('intl-tel-input', WC_COMPUTER_REPAIR_DIR_URL . '/assets/vendors/intl-tel-input/js/intlTelInputWithUtils.min.js', ['jquery'], '29.2.3', true);
            wp_enqueue_style( 'intl-tel-input', WC_COMPUTER_REPAIR_DIR_URL . '/assets/vendors/intl-tel-input/css/intlTelInput.min.css', array(), '29.2.3', 'all' );

            // Combine all localized data into one object to avoid conflicts
            wp_localize_script('rb_booking_system_js', 'wcrb_ajax', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'ajax_action_filter_brands' => 'wcrb_filter_brands_by_type',
                'ajax_action_get_devices' => 'wcrb_get_devices_by_filters',
                'ajax_action_get_device_fields' => 'wcrb_get_device_fields',
                'ajax_action_get_device_services' => 'wcrb_get_device_services',
                'ajax_action_submit_booking' => 'wc_cr_submit_booking_form', // Your existing submit action
                'ajax_action_search' => 'wcrb_search_devices',
                'search_nonce' => wp_create_nonce('wcrb_search_nonce'),
                'booking_nonce' => wp_create_nonce('wcrb_booking_nonce'),
                // Date/time formatting (follows WP Settings -> General)
                'date_format' => get_option('date_format', 'F j, Y'),
                'time_format' => get_option('time_format', 'g:i a'),
                'am' => isset($wp_locale->meridiem['am']) ? $wp_locale->meridiem['am'] : 'am',
                'pm' => isset($wp_locale->meridiem['pm']) ? $wp_locale->meridiem['pm'] : 'pm',
                'AM' => isset($wp_locale->meridiem['AM']) ? $wp_locale->meridiem['AM'] : 'AM',
                'PM' => isset($wp_locale->meridiem['PM']) ? $wp_locale->meridiem['PM'] : 'PM',
                'today' => current_time('Y-m-d'),
                'texts' => array(
                    'continue' => __('Continue', 'computer-repair-shop'),
                    'back' => __('Back', 'computer-repair-shop'),
                    'continue_to_services' => __('Continue to Services', 'computer-repair-shop'),
                    'continue_to_details' => __('Continue to Details', 'computer-repair-shop'),
                    'device_type' => $_device_type_label,
                    'device_brand' => $_device_brand_label,
                    'device' => $_device_label,
                    'devices' => $_device_label_plural,
                    'select_device_first' => sprintf( /* translators: %s: device label from Settings (lowercase) */ __('Please select at least one %s first.', 'computer-repair-shop'), strtolower($_device_label) )
                ),
                'i18n' => array(
                    // Loading messages
                    'loading_time_slots' => __('Loading available time slots...', 'computer-repair-shop'),
                    'loading_resources' => __('Loading...', 'computer-repair-shop'),
                    
                    // Availability messages
                    'day_unavailable' => __('This day is not available for bookings', 'computer-repair-shop'),
                    'no_working_hours' => __('No working hours for this day', 'computer-repair-shop'),
                    'no_available_slots' => __('No available time slots', 'computer-repair-shop'),
                    'slot_booked' => __('This time slot is already booked', 'computer-repair-shop'),
                    'slot_past' => __('This time slot is in the past', 'computer-repair-shop'),
                    
                    // Error messages
                    'select_at_least_one_device' => sprintf( /* translators: %s: device label from Settings (lowercase) */ __('Please select at least one %s first.', 'computer-repair-shop'), strtolower($_device_label) ),
                    'select_at_least_one_service' => sprintf( /* translators: %s: service label from Settings (lowercase) */ __('Please select at least one %s to continue.', 'computer-repair-shop'), strtolower($_service_label) ),
                    'select_appointment_option' => __('Please select an appointment option to continue.', 'computer-repair-shop'),
                    'select_date_time' => __('Please select both a date and time to continue.', 'computer-repair-shop'),
                    'select_available_slot' => __('Please select an available time slot.', 'computer-repair-shop'),
                    'agree_shipping_terms' => __('Please agree to the shipping terms and instructions.', 'computer-repair-shop'),
                    'appointment_type_unavailable' => __('This appointment type is not available.', 'computer-repair-shop'),
                    
                    // Validation messages
                    'enter_phone_number' => __('Please enter a valid phone number', 'computer-repair-shop'),
                    'enter_valid_email' => __('Please enter a valid email address', 'computer-repair-shop'),
                    'field_required' => __('Please enter', 'computer-repair-shop'),
                    'valid_phone_required' => __('Please enter a valid phone number', 'computer-repair-shop'),
                    
                    // Success messages
                    'booking_successful' => __('Booking Successful!', 'computer-repair-shop'),
                    'booking_failed' => __('Booking Failed', 'computer-repair-shop'),
                    
                    // Button labels
                    'try_again' => __('Try Again', 'computer-repair-shop'),
                    'previous_device' => __('Previous device', 'computer-repair-shop'),
                    'next_device' => __('Next device', 'computer-repair-shop'),
                    'previous' => __('Previous', 'computer-repair-shop'),
                    'next' => __('Next', 'computer-repair-shop'),
                    'continue' => __('Continue', 'computer-repair-shop'),
                    'back' => __('Back', 'computer-repair-shop'),
                    'continue_to_services' => sprintf( /* translators: %s: plural service label from Settings */ __('Continue to %s', 'computer-repair-shop'), $_service_label_plural ),
                    'continue_to_appointment_options' => __('Continue to Appointment Options', 'computer-repair-shop'),
                    'continue_to_details' => __('Continue to Details', 'computer-repair-shop'),
                    'print_confirmation' => __('Print Confirmation', 'computer-repair-shop'),
                    'new_booking' => __('New Booking', 'computer-repair-shop'),
                    'edit_booking' => __('Edit Booking', 'computer-repair-shop'),
                    
                    // Section headings - Using custom labels
                    'services_for' => sprintf( /* translators: %s: plural service label from Settings */ __('%s for', 'computer-repair-shop'), $_service_label_plural ),
                    'service_option' => sprintf( /* translators: %s: service label from Settings */ __('%s Option', 'computer-repair-shop'), $_service_label ),
                    'schedule' => __('Schedule', 'computer-repair-shop'),
                    'date_label' => __('Date:', 'computer-repair-shop'),
                    'time_label' => __('Time:', 'computer-repair-shop'),
                    'appointment_details' => __('Appointment Details', 'computer-repair-shop'),
                    'appointment_number' => __('Appointment #:', 'computer-repair-shop'),
                    'appointment_type' => __('Type:', 'computer-repair-shop'),
                    
                    // Search
                    'search_hint' => sprintf( /* translators: %s: plural device label from Settings (lowercase) */ __('Type to search for %s...', 'computer-repair-shop'), strtolower($_device_label_plural) ),
                    'search_error' => __('Error loading search results', 'computer-repair-shop'),
                    'no_search_results' => __('No results found for', 'computer-repair-shop'),
                    'results' => __('Results', 'computer-repair-shop'),
                    
                    // Booking summary
                    'devices' => $_device_label_plural,
                    'services' => $_service_label_plural,
                    'total' => __('Total', 'computer-repair-shop'),
                    'booking_id' => $_casenumber_label,
                    'appointment_id' => __('Appointment ID', 'computer-repair-shop'),

                    // Add to calendar buttons on the confirmation screen
                    'add_to_calendar' => __('Add this appointment to your calendar:', 'computer-repair-shop'),
                    'add_to_google'   => __('Add to Google Calendar', 'computer-repair-shop'),
                    'add_to_outlook'  => __('Add to Outlook', 'computer-repair-shop'),
                    'add_to_apple'    => __('Add to Apple Calendar', 'computer-repair-shop'),
                    
                    // Device labels
                    'device_label' => $_device_label,
                    'device_label_plural' => $_device_label_plural,
                    'device_type_label' => $_device_type_label,
                    'device_type_label_plural' => $_device_type_label_plural,
                    'device_brand_label' => $_device_brand_label,
                    
                    // Process messages
                    'processing' => __('Processing...', 'computer-repair-shop'),
                    
                    // Warranty
                    'warranty_label' => __('Warranty Claim', 'computer-repair-shop'),
                    
                    // Other labels
                    'note_label' => $_note_label,
                    'pin_code_label' => $_pin_code_label
                )
            ));
        }
    }

    private function user_can_see_my_assignments($user_roles) {
        // Users who can see "My Assignments" filter:
        // - Administrators
        // - Store Managers  
        // - Technicians (they only see their own assignments by default, but can use this filter)
        
        $allowed_roles = array('administrator', 'store_manager', 'technician');
        
        foreach ($user_roles as $role) {
            if (in_array($role, $allowed_roles)) {
                return true;
            }
        }
        
        return false;
    }

    function ajax_wcrb_get_chart_data() {
        // Check nonce for security
        if (!check_ajax_referer('wcrb_dashboard_nonce', 'nonce', false)) {
            wp_send_json_error(array('message' => 'Invalid security token'));
            return;
        }
        
        $period = isset($_POST['period']) ? sanitize_text_field($_POST['period']) : 'weekly';
        
        // Validate period
        $valid_periods = array('weekly', 'monthly', 'yearly');
        if (!in_array($period, $valid_periods)) {
            $period = 'weekly';
        }
        
        $chart_data = $this->get_real_chart_data($period);
        
        wp_send_json_success($chart_data);
    }

    public function get_real_chart_data($period = 'weekly') {
        // Get current user info
        $current_user = wp_get_current_user();
        $user_id = $current_user->ID;
        $user_roles = $current_user->roles;
        
        $is_administrator = in_array('administrator', $user_roles) || is_super_admin( $user_id );
        $is_store_manager = in_array('store_manager', $user_roles);
        $is_technician = in_array('technician', $user_roles);
        $is_customer = in_array('customer', $user_roles);
        
        // Get job status settings
        $job_status_delivered = (!empty(get_option('wcrb_job_status_delivered'))) ? get_option('wcrb_job_status_delivered') : 'delivered';
        $job_status_cancelled = (!empty(get_option('wcrb_job_status_cancelled'))) ? get_option('wcrb_job_status_cancelled') : 'cancelled';
        
        if ($is_customer) {
            return $this->get_customer_chart_data($period);
        }

        $data = array();
        
        // Build user condition for WP_Query
        $user_meta_query = array();
        if ($is_administrator || $is_store_manager) {
            // See all jobs - no condition
        } elseif ($is_technician) {
            $user_meta_query[] = array(
                'relation' => 'OR',
                array(
                    'key' => '_technician',
                    'value' => $user_id,
                    'compare' => '=',
                    'type' => 'NUMERIC'
                ),
                array(
                    'key' => '_technician',
                    'value' => $user_id,
                    'compare' => 'LIKE'
                )
            );
        }
        
        // 1. REVENUE CHART DATA
        if ($period === 'weekly') {
            // Weekly data (last 7 days)
            $labels = array();
            $revenue = array();
            $jobs = array();
            
            // Last 7 days, one query instead of one query per day. The old loop also
            // loaded every post column and every meta row per day only to add up a
            // total, so we fetch IDs and pre-filter cancelled jobs in SQL.
            $start = wcrb_local_date_shift( wcrb_local_today(), -6 );

            $day_args = array(
                'post_type'              => 'rep_jobs',
                'post_status'            => array('publish', 'pending', 'draft', 'private', 'future'),
                'posts_per_page'         => -1,
                'fields'                 => 'ids',
                'no_found_rows'          => true,
                'update_post_meta_cache' => false,
                'update_post_term_cache' => false,
                'meta_query'             => array(
                    array(
                        'key'     => '_pickup_date',
                        'value'   => $start,
                        'compare' => '>=',
                        'type'    => 'DATE',
                    ),
                ),
            );

            if (!empty($user_meta_query)) {
                $day_args['meta_query'][] = $user_meta_query;
            }

            $job_ids = get_posts($day_args);

            $by_day = array();
            for ($i = 6; $i >= 0; $i--) {
                $date = wcrb_local_date_shift( wcrb_local_today(), -$i );
                $labels[] = date_i18n('D', strtotime($date));
                $by_day[$date] = array('revenue' => 0, 'jobs' => 0);
            }

            if (!empty($job_ids)) {
                // Prime all meta for the batch (one query), then total each job once.
                update_meta_cache('post', $job_ids);

                foreach ($job_ids as $job_id) {
                    $pickup = (string) get_post_meta($job_id, '_pickup_date', true);
                    // Stored as Y-m-d or Y-m-d H:i:s; the chart groups by the date part.
                    $day_key = substr($pickup, 0, 10);
                    if (!isset($by_day[$day_key])) {
                        continue;
                    }

                    $job_status = get_post_meta($job_id, '_wc_order_status', true);

                    if ($job_status !== $job_status_cancelled) {
                        $by_day[$day_key]['revenue'] += floatval(wc_order_grand_total($job_id, 'grand_total'));
                    }
                    if ($job_status === $job_status_delivered) {
                        $by_day[$day_key]['jobs']++;
                    }
                }
            }

            foreach ($by_day as $day) {
                $revenue[] = $day['revenue'];
                $jobs[]    = $day['jobs'];
            }
            
            $data['revenue'] = array(
                'labels' => $labels,
                'revenue' => $revenue,
                'jobs' => $jobs
            );
            
        } elseif ($period === 'monthly') {
            // Monthly data (last 12 months)
            $labels = array();
            $revenue = array();
            $jobs = array();
            
            for ($i = 11; $i >= 0; $i--) {
                $month = gmdate('n', strtotime("-$i months", strtotime(wcrb_local_today() . ' 00:00:00 UTC')));
                $year = gmdate('Y', strtotime("-$i months", strtotime(wcrb_local_today() . ' 00:00:00 UTC')));
                $month_label = date_i18n('M', strtotime("$year-$month-01"));
                $labels[] = $month_label;
                
                $month_revenue = 0;
                $month_jobs = 0;
                
                // Get first and last day of month
                $first_day = gmdate('Y-m-01', strtotime("$year-$month-01 00:00:00 UTC"));
                $last_day = gmdate('Y-m-t', strtotime("$year-$month-01 00:00:00 UTC"));
                
                // Query jobs for this month
                $args = array(
                    'post_type' => 'rep_jobs',
                    'posts_per_page' => -1,
                    'post_status' => array('publish', 'pending', 'draft', 'private', 'future'),
                    'meta_query' => array(
                        array(
                            'key' => '_pickup_date',
                            'value' => array($first_day, $last_day),
                            'compare' => 'BETWEEN',
                            'type' => 'DATE'
                        )
                    )
                );
                
                // Add user condition if needed
                if (!empty($user_meta_query)) {
                    $args['meta_query'][] = $user_meta_query;
                }
                
                $month_query = new WP_Query($args);
                
                if ($month_query->have_posts()) {
                    while ($month_query->have_posts()) {
                        $month_query->the_post();
                        $job_id = get_the_ID();
                        
                        // Get job status
                        $job_status = get_post_meta($job_id, '_wc_order_status', true);
                        
                        // Skip cancelled jobs for revenue
                        if ($job_status !== $job_status_cancelled) {
                            // Get total using wc_order_grand_total()
                            $job_total = wc_order_grand_total($job_id, 'grand_total');
                            $month_revenue += floatval($job_total);
                        }
                        
                        // Count completed jobs (delivered status only)
                        if ($job_status === $job_status_delivered) {
                            $month_jobs++;
                        }
                    }
                    wp_reset_postdata();
                }
                
                $revenue[] = $month_revenue;
                $jobs[] = $month_jobs;
            }
            
            $data['revenue'] = array(
                'labels' => $labels,
                'revenue' => $revenue,
                'jobs' => $jobs
            );
            
        } elseif ($period === 'yearly') {
            // Yearly data (last 5 years)
            $labels = array();
            $revenue = array();
            $jobs = array();
            
            $current_year = (int) substr( wcrb_local_today(), 0, 4 );
            
            for ($i = 4; $i >= 0; $i--) {
                $year = $current_year - $i;
                $labels[] = $year;
                
                $year_revenue = 0;
                $year_jobs = 0;
                
                // Query jobs for this year
                $args = array(
                    'post_type' => 'rep_jobs',
                    'posts_per_page' => -1,
                    'post_status' => array('publish', 'pending', 'draft', 'private', 'future'),
                    'meta_query' => array(
                        array(
                            'key' => '_pickup_date',
                            'value' => array($year . '-01-01', $year . '-12-31'),
                            'compare' => 'BETWEEN',
                            'type' => 'DATE'
                        )
                    )
                );
                
                // Add user condition if needed
                if (!empty($user_meta_query)) {
                    $args['meta_query'][] = $user_meta_query;
                }
                
                $year_query = new WP_Query($args);
                
                if ($year_query->have_posts()) {
                    while ($year_query->have_posts()) {
                        $year_query->the_post();
                        $job_id = get_the_ID();
                        
                        // Get job status
                        $job_status = get_post_meta($job_id, '_wc_order_status', true);
                        
                        // Skip cancelled jobs for revenue
                        if ($job_status !== $job_status_cancelled) {
                            // Get total using wc_order_grand_total()
                            $job_total = wc_order_grand_total($job_id, 'grand_total');
                            $year_revenue += floatval($job_total);
                        }
                        
                        // Count completed jobs (delivered status only)
                        if ($job_status === $job_status_delivered) {
                            $year_jobs++;
                        }
                    }
                    wp_reset_postdata();
                }
                
                $revenue[] = $year_revenue;
                $jobs[] = $year_jobs;
            }
            
            $data['revenue'] = array(
                'labels' => $labels,
                'revenue' => $revenue,
                'jobs' => $jobs
            );
        }
        
        // 2. JOB STATUS DISTRIBUTION DATA
        $status_data = array();
        
        // Query all jobs for status distribution
        $status_args = array(
            'post_type' => 'rep_jobs',
            'posts_per_page' => -1,
            'post_status' => array('publish', 'pending', 'draft', 'private', 'future')
        );
        
        // Add user condition if needed
        if (!empty($user_meta_query)) {
            $status_args['meta_query'] = $user_meta_query;
        }
        
        $status_query = new WP_Query($status_args);
        
        $completed_count = 0;
        $active_count = 0;
        $cancelled_count = 0;
        
        if ($status_query->have_posts()) {
            while ($status_query->have_posts()) {
                $status_query->the_post();
                $job_id = get_the_ID();
                $job_status = get_post_meta($job_id, '_wc_order_status', true);
                
                if ($job_status === $job_status_delivered) {
                    $completed_count++;
                } elseif ($job_status === $job_status_cancelled) {
                    $cancelled_count++;
                } else {
                    // All other statuses are considered active
                    $active_count++;
                }
            }
            wp_reset_postdata();
        }
        
        // Pending estimates (for admin/manager/technician)
        if ($is_administrator || $is_store_manager || $is_technician) {
            $estimate_args = array(
                'post_type' => 'rep_estimates',
                'posts_per_page' => -1,
                'post_status' => array('publish', 'pending', 'draft', 'private', 'future'),
                'meta_query' => array(
                    array(
                        'relation' => 'OR',
                        array(
                            'key' => '_wc_estimate_status',
                            'compare' => 'NOT EXISTS'
                        ),
                        array(
                            'key' => '_wc_estimate_status',
                            'value' => array('approved', 'rejected'),
                            'compare' => 'NOT IN'
                        )
                    )
                )
            );
            
            // Add technician condition if needed
            if ($is_technician && !empty($user_meta_query)) {
                $estimate_args['meta_query'][] = $user_meta_query[0]; // Use same technician condition
            }
            
            $estimate_query = new WP_Query($estimate_args);
            $pending_estimate_count = $estimate_query->found_posts;
        } else {
            $pending_estimate_count = 0;
        }
        
        $status_data = array(
            $completed_count, 
            $active_count, 
            $pending_estimate_count,
            $cancelled_count
        );
        
        $data['jobStatus'] = $status_data;
        
        // 3. DEVICE TYPE DATA
        $device_posts = get_posts(array(
            'post_type' => 'rep_devices',
            'posts_per_page' => -1,
            'post_status' => 'publish',
            'orderby' => 'title',
            'order' => 'ASC'
        ));
        
        $device_counts = array();
        $other_count = 0;
        
        foreach ($device_posts as $device) {
            $device_id = $device->ID;
            $device_name = $device->post_title;
            
            $device_args = array(
                'post_type' => 'rep_jobs',
                'posts_per_page' => -1,
                'fields' => 'ids',
                'post_status' => array('publish', 'pending', 'draft', 'private', 'future'),
                'meta_query' => array(
                    array(
                        'key' => '_wc_device_data',
                        'value' => '"' . $device_id . '"',
                        'compare' => 'LIKE'
                    )
                )
            );
            
            // Add user condition if needed
            if (!empty($user_meta_query)) {
                $device_args['meta_query'][] = $user_meta_query;
            }
            
            $device_query = new WP_Query($device_args);
            $count = $device_query->found_posts;
            
            if ($count > 0) {
                if (count($device_counts) < 5) {
                    $device_counts[$device_name] = $count;
                } else {
                    $other_count += $count;
                }
            }
        }
        
        // Sort devices by count
        arsort($device_counts);
        
        $device_labels = array();
        $device_data = array();
        
        foreach ($device_counts as $name => $count) {
            $device_labels[] = $name;
            $device_data[] = $count;
        }
        
        if ($other_count > 0) {
            $device_labels[] = 'Other';
            $device_data[] = $other_count;
        }
        
        $data['deviceType'] = array(
            'labels' => $device_labels,
            'data' => $device_data
        );
        
        // 4. PERFORMANCE DATA (Average repair time by month)
        $performance_labels = array();
        $performance_data = array();

        // Get average repair time for last 6 months
        for ($i = 5; $i >= 0; $i--) {
            $month = gmdate('n', strtotime("-$i months", strtotime(wcrb_local_today() . ' 00:00:00 UTC')));
            $year = gmdate('Y', strtotime("-$i months", strtotime(wcrb_local_today() . ' 00:00:00 UTC')));
            $month_label = date_i18n('M', strtotime("$year-$month-01"));
            $performance_labels[] = $month_label;
            
            // Calculate average repair time for completed jobs in this month
            $perf_args = array(
                'post_type' => 'rep_jobs',
                'posts_per_page' => -1,
                'post_status' => array('publish', 'pending', 'draft', 'private', 'future'),
                'meta_query' => array(
                    'relation' => 'AND',
                    array(
                        'key' => '_wc_order_status',
                        'value' => $job_status_delivered,
                        'compare' => '='
                    ),
                    array(
                        'key' => '_pickup_date',
                        'value' => array($year . '-' . sprintf('%02d', $month) . '-01', $year . '-' . sprintf('%02d', $month) . '-31'),
                        'compare' => 'BETWEEN',
                        'type' => 'DATE'
                    ),
                    array(
                        'key' => '_delivery_date',
                        'compare' => 'EXISTS'
                    ),
                    array(
                        'key' => '_pickup_date',
                        'compare' => 'EXISTS'
                    )
                )
            );
            
            // Add user condition if needed
            if (!empty($user_meta_query)) {
                $perf_args['meta_query'][] = $user_meta_query;
            }
            
            $perf_query = new WP_Query($perf_args);
            $total_days = 0;
            $job_count = 0;
            
            if ($perf_query->have_posts()) {
                while ($perf_query->have_posts()) {
                    $perf_query->the_post();
                    $job_id = get_the_ID();
                    
                    $pickup_date = get_post_meta($job_id, '_pickup_date', true);
                    $delivery_date = get_post_meta($job_id, '_delivery_date', true);
                    
                    if ($pickup_date && $delivery_date) {
                        $pickup = strtotime($pickup_date);
                        $delivery = strtotime($delivery_date);
                        
                        if ($pickup && $delivery && $delivery > $pickup) {
                            $days = ($delivery - $pickup) / (60 * 60 * 24);
                            
                            if ($days > 0) {
                                $total_days += $days;
                                $job_count++;
                            }
                        }
                    }
                }
                wp_reset_postdata();
            }
            
            $avg_days = $job_count > 0 ? round($total_days / $job_count, 1) : 0;
            $performance_data[] = floatval($avg_days);
        }

        $data['performance'] = array(
            'labels' => $performance_labels,
            'data' => $performance_data
        );
        
        return $data;
    }

    public function get_customer_chart_data($period = 'yearly') {
        $current_user = wp_get_current_user();
        $user_id = $current_user->ID;
        
        // Get job status settings
        $job_status_delivered = (!empty(get_option('wcrb_job_status_delivered'))) ? get_option('wcrb_job_status_delivered') : 'delivered';
        $job_status_cancelled = (!empty(get_option('wcrb_job_status_cancelled'))) ? get_option('wcrb_job_status_cancelled') : 'cancelled';
    
        $data = array();
        
        // 1. MY JOBS OVERVIEW CHART (timeline of jobs) - DYNAMIC DATA
        if ($period === 'weekly') {
            $labels = array();
            $job_counts = array();
            $completed_jobs = array();
            
            for ($i = 6; $i >= 0; $i--) {
                $date = wcrb_local_date_shift( wcrb_local_today(), -$i );
                $day_label = date_i18n('D', strtotime($date));
                $labels[] = $day_label;
                
                // Count all customer's jobs for this day
                $args = array(
                    'post_type' => 'rep_jobs',
                    'posts_per_page' => -1,
                    'fields' => 'ids',
                    'post_status' => array('publish', 'pending', 'draft', 'private', 'future'),
                    'meta_query' => array(
                        'relation' => 'AND',
                        array(
                            'key' => '_customer',
                            'value' => $user_id,
                            'compare' => '=',
                            'type' => 'NUMERIC'
                        ),
                        array(
                            'key' => '_pickup_date',
                            'value' => $date,
                            'compare' => 'LIKE'
                        )
                    )
                );
                
                $day_jobs = get_posts($args);
                $job_counts[] = count($day_jobs);
                
                // Count completed jobs for this day
                $completed_args = array(
                    'post_type' => 'rep_jobs',
                    'posts_per_page' => -1,
                    'fields' => 'ids',
                    'post_status' => array('publish', 'pending', 'draft', 'private', 'future'),
                    'meta_query' => array(
                        'relation' => 'AND',
                        array(
                            'key' => '_customer',
                            'value' => $user_id,
                            'compare' => '=',
                            'type' => 'NUMERIC'
                        ),
                        array(
                            'key' => '_wc_order_status',
                            'value' => $job_status_delivered,
                            'compare' => '='
                        ),
                        array(
                            'key' => '_delivery_date',
                            'value' => $date,
                            'compare' => 'LIKE'
                        )
                    )
                );
                
                $completed_day_jobs = get_posts($completed_args);
                $completed_jobs[] = count($completed_day_jobs);
            }
            
            $data['customerJobs'] = array(
                'labels' => $labels,
                'jobCounts' => $job_counts,
                'completedJobs' => $completed_jobs
            );
            
        } elseif ($period === 'monthly') {
            $labels = array();
            $job_counts = array();
            $completed_jobs = array();
            
            for ($i = 11; $i >= 0; $i--) {
                $month = gmdate('n', strtotime("-$i months", strtotime(wcrb_local_today() . ' 00:00:00 UTC')));
                $year = gmdate('Y', strtotime("-$i months", strtotime(wcrb_local_today() . ' 00:00:00 UTC')));
                $month_label = date_i18n('M', strtotime("$year-$month-01"));
                $labels[] = $month_label;
                
                $first_day = gmdate('Y-m-01', strtotime("$year-$month-01 00:00:00 UTC"));
                $last_day = gmdate('Y-m-t', strtotime("$year-$month-01 00:00:00 UTC"));
                
                // Count all customer's jobs for this month
                $args = array(
                    'post_type' => 'rep_jobs',
                    'posts_per_page' => -1,
                    'fields' => 'ids',
                    'post_status' => array('publish', 'pending', 'draft', 'private', 'future'),
                    'meta_query' => array(
                        'relation' => 'AND',
                        array(
                            'key' => '_customer',
                            'value' => $user_id,
                            'compare' => '=',
                            'type' => 'NUMERIC'
                        ),
                        array(
                            'key' => '_pickup_date',
                            'value' => array($first_day, $last_day),
                            'compare' => 'BETWEEN',
                            'type' => 'DATE'
                        )
                    )
                );
                
                $month_jobs = get_posts($args);
                $job_counts[] = count($month_jobs);
                
                // Count completed jobs for this month
                $completed_args = array(
                    'post_type' => 'rep_jobs',
                    'posts_per_page' => -1,
                    'fields' => 'ids',
                    'post_status' => array('publish', 'pending', 'draft', 'private', 'future'),
                    'meta_query' => array(
                        'relation' => 'AND',
                        array(
                            'key' => '_customer',
                            'value' => $user_id,
                            'compare' => '=',
                            'type' => 'NUMERIC'
                        ),
                        array(
                            'key' => '_wc_order_status',
                            'value' => $job_status_delivered,
                            'compare' => '='
                        ),
                        array(
                            'key' => '_delivery_date',
                            'value' => array($first_day, $last_day),
                            'compare' => 'BETWEEN',
                            'type' => 'DATE'
                        )
                    )
                );
                
                $completed_month_jobs = get_posts($completed_args);
                $completed_jobs[] = count($completed_month_jobs);
            }
            
            $data['customerJobs'] = array(
                'labels' => $labels,
                'jobCounts' => $job_counts,
                'completedJobs' => $completed_jobs
            );
            
        } elseif ($period === 'yearly') {
            $labels = array();
            $job_counts = array();
            $completed_jobs = array();
            
            $current_year = (int) substr( wcrb_local_today(), 0, 4 );
            
            for ($i = 4; $i >= 0; $i--) {
                $year = $current_year - $i;
                $labels[] = $year;
                
                // Count all customer's jobs for this year
                $args = array(
                    'post_type' => 'rep_jobs',
                    'posts_per_page' => -1,
                    'fields' => 'ids',
                    'post_status' => array('publish', 'pending', 'draft', 'private', 'future'),
                    'meta_query' => array(
                        'relation' => 'AND',
                        array(
                            'key' => '_customer',
                            'value' => $user_id,
                            'compare' => '=',
                            'type' => 'NUMERIC'
                        ),
                        array(
                            'key' => '_pickup_date',
                            'value' => array($year . '-01-01', $year . '-12-31'),
                            'compare' => 'BETWEEN',
                            'type' => 'DATE'
                        )
                    )
                );
                
                $year_jobs = get_posts($args);
                $job_counts[] = count($year_jobs);
                
                // Count completed jobs for this year
                $completed_args = array(
                    'post_type' => 'rep_jobs',
                    'posts_per_page' => -1,
                    'fields' => 'ids',
                    'post_status' => array('publish', 'pending', 'draft', 'private', 'future'),
                    'meta_query' => array(
                        'relation' => 'AND',
                        array(
                            'key' => '_customer',
                            'value' => $user_id,
                            'compare' => '=',
                            'type' => 'NUMERIC'
                        ),
                        array(
                            'key' => '_wc_order_status',
                            'value' => $job_status_delivered,
                            'compare' => '='
                        ),
                        array(
                            'key' => '_delivery_date',
                            'value' => array($year . '-01-01', $year . '-12-31'),
                            'compare' => 'BETWEEN',
                            'type' => 'DATE'
                        )
                    )
                );
                
                $completed_year_jobs = get_posts($completed_args);
                $completed_jobs[] = count($completed_year_jobs);
            }
            
            $data['customerJobs'] = array(
                'labels' => $labels,
                'jobCounts' => $job_counts,
                'completedJobs' => $completed_jobs
            );
        }
        
        // ====== STATIC DATA - Only calculate once ======
        // These charts should show TOTAL data, not filtered by period
        
        // 2. CUSTOMER STATUS CHART (ALL jobs, not filtered by period)
        $status_args = array(
            'post_type' => 'rep_jobs',
            'posts_per_page' => -1,
            'fields' => 'ids',
            'post_status' => array('publish', 'pending', 'draft', 'private', 'future'),
            'meta_query' => array(
                array(
                    'key' => '_customer',
                    'value' => $user_id,
                    'compare' => '=',
                    'type' => 'NUMERIC'
                )
            )
        );
        
        $customer_jobs = get_posts($status_args);
        
        $completed_count = 0;
        $active_count = 0;
        $cancelled_count = 0;
        
        foreach ($customer_jobs as $job_id) {
            $job_status = get_post_meta($job_id, '_wc_order_status', true);
            
            if ($job_status === $job_status_delivered) {
                $completed_count++;
            } elseif ($job_status === $job_status_cancelled) {
                $cancelled_count++;
            } else {
                // Count as active ONLY if it's not "quote" status
                // You might want to adjust this based on your actual statuses
                if ($job_status !== 'quote') {
                    $active_count++;
                }
            }
        }
        
        // Pending estimates count for customer
        $estimate_args = array(
            'post_type' => 'rep_estimates',
            'posts_per_page' => -1,
            'fields' => 'ids',
            'post_status' => array('publish', 'pending', 'draft', 'private', 'future'),
            'meta_query' => array(
                'relation' => 'AND',
                array(
                    'key' => '_customer',
                    'value' => $user_id,
                    'compare' => '=',
                    'type' => 'NUMERIC'
                ),
                array(
                    'relation' => 'OR',
                    array(
                        'key' => '_wc_estimate_status',
                        'compare' => 'NOT EXISTS'
                    ),
                    array(
                        'key' => '_wc_estimate_status',
                        'value' => array('approved', 'rejected'),
                        'compare' => 'NOT IN'
                    )
                )
            )
        );
        
        $pending_estimates = get_posts($estimate_args);
        $pending_estimate_count = count($pending_estimates);
        
        $status_data = array(
            $completed_count, 
            $active_count, 
            $pending_estimate_count,
            $cancelled_count
        );
        
        $data['customerStatus'] = $status_data;
        
        // 3. DEVICE TYPE DATA for customer (ALL jobs)
        $device_posts = get_posts(array(
            'post_type'      => 'rep_devices',
            'posts_per_page' => -1,
            'post_status'    => 'any',
            'orderby'        => 'title',
            'order'          => 'ASC'
        ));

        $device_counts = array();
        $other_count = 0;

        foreach ($device_posts as $device) {
            $device_id = $device->ID;
            $device_name = $device->post_title;
            
            $device_args = array(
                'post_type' => 'rep_jobs',
                'posts_per_page' => -1,
                'fields' => 'ids',
                'post_status' => array('publish', 'pending', 'draft', 'private', 'future'),
                'meta_query' => array(
                    'relation' => 'AND',
                    array(
                        'key' => '_customer',
                        'value' => $user_id,
                        'compare' => '=',
                        'type' => 'NUMERIC'
                    ),
                    array(
                        'key' => '_wc_device_data',
                        'value' => '"' . $device_id . '"',
                        'compare' => 'LIKE'
                    )
                )
            );
            
            $device_query = new WP_Query($device_args);
            $count = $device_query->found_posts;
            
            if ($count > 0) {
                if (count($device_counts) < 5) {
                    $device_counts[$device_name] = $count;
                } else {
                    $other_count += $count;
                }
            }
        }

        // If no devices found with the LIKE query, try alternative method
        if (empty($device_counts) && $other_count == 0) {
            // Try searching without quotes
            foreach ($device_posts as $device) {
                $device_id = $device->ID;
                $device_name = $device->post_title;
                
                $device_args = array(
                    'post_type' => 'rep_jobs',
                    'posts_per_page' => -1,
                    'fields' => 'ids',
                    'post_status' => array('publish', 'pending', 'draft', 'private', 'future'),
                    'meta_query' => array(
                        'relation' => 'AND',
                        array(
                            'key' => '_customer',
                            'value' => $user_id,
                            'compare' => '=',
                            'type' => 'NUMERIC'
                        ),
                        array(
                            'key' => '_wc_device_data',
                            'value' => $device_id,
                            'compare' => 'LIKE'
                        )
                    )
                );
                
                $device_query = new WP_Query($device_args);
                $count = $device_query->found_posts;
                
                if ($count > 0) {
                    if (count($device_counts) < 5) {
                        $device_counts[$device_name] = $count;
                    } else {
                        $other_count += $count;
                    }
                }
            }
        }

        // Sort devices by count
        arsort($device_counts);

        $device_labels = array();
        $device_data = array();

        foreach ($device_counts as $name => $count) {
            $device_labels[] = $name;
            $device_data[] = $count;
        }

        if ($other_count > 0) {
            $device_labels[] = 'Other';
            $device_data[] = $other_count;
        }

        // Fallback if no device data found
        if (empty($device_labels)) {
            $device_labels = array('No Device Data');
            $device_data = array(1);
        }

        $data['deviceType'] = array(
            'labels' => $device_labels,
            'data' => $device_data
        );
        
        // 4. PERFORMANCE DATA for customer (average completion time - ALL jobs)
        $performance_labels = array();
        $performance_data = array();
        
        // Get customer's completed jobs
        $completed_jobs_args = array(
            'post_type' => 'rep_jobs',
            'posts_per_page' => -1,
            'fields' => 'ids',
            'post_status' => array('publish', 'pending', 'draft', 'private', 'future'),
            'meta_query' => array(
                'relation' => 'AND',
                array(
                    'key' => '_customer',
                    'value' => $user_id,
                    'compare' => '=',
                    'type' => 'NUMERIC'
                ),
                array(
                    'key' => '_wc_order_status',
                    'value' => $job_status_delivered,
                    'compare' => '='
                ),
                array(
                    'key' => '_delivery_date',
                    'compare' => 'EXISTS'
                ),
                array(
                    'key' => '_pickup_date',
                    'compare' => 'EXISTS'
                )
            )
        );
        
        $completed_jobs_list = get_posts($completed_jobs_args);
        
        if (!empty($completed_jobs_list)) {
            $total_days = 0;
            $job_count = 0;
            
            foreach ($completed_jobs_list as $job_id) {
                $pickup_date = get_post_meta($job_id, '_pickup_date', true);
                $delivery_date = get_post_meta($job_id, '_delivery_date', true);
                
                if ($pickup_date && $delivery_date) {
                    $pickup = strtotime($pickup_date);
                    $delivery = strtotime($delivery_date);
                    
                    if ($pickup && $delivery && $delivery > $pickup) {
                        $days = ($delivery - $pickup) / (60 * 60 * 24);
                        
                        if ($days > 0) {
                            $total_days += $days;
                            $job_count++;
                        }
                    }
                }
            }
            
            $avg_days = $job_count > 0 ? round($total_days / $job_count, 1) : 0;
            
            // For customer, show single performance metric
            $performance_labels = array('Average Repair Time');
            $performance_data = array(floatval($avg_days));
        } else {
            $performance_labels = array('No Data');
            $performance_data = array(0);
        }
        
        $data['performance'] = array(
            'labels' => $performance_labels,
            'data' => $performance_data
        );

        return $data;
    }

    function wcrb_register_account() {
        $values = array( 'message' => '', 'success' => '', 'redirect_to' => '' );
        // Check if this is an AJAX request
        if (!isset( $_POST['wcrb_register_account_nonce_post'] ) || ! wp_verify_nonce( $_POST['wcrb_register_account_nonce_post'], 'wcrb_register_account_nonce' ) || ! repairbuddy_verify_captcha_on_submit() ) {
                $values['message'] = esc_html__( "Something is wrong with your submission!", "computer-repair-shop");
                $values['success'] = false;
                wp_send_json($values);
                wp_die();
        }

        // New User Information
        $first_name     = ( isset( $_POST["firstName"] )      && ! empty( $_POST["firstName"] ) ) ? sanitize_text_field( $_POST["firstName"] ) : '';
        $last_name      = ( isset( $_POST["lastName"] )       && ! empty( $_POST["lastName"] ) ) ?  sanitize_text_field($_POST["lastName"]) : '';
        $user_email     = ( isset( $_POST["userEmail"] )      && ! empty( $_POST["userEmail"] ) ) ?  sanitize_email($_POST["userEmail"]) : '';
        $username       = ( isset( $_POST["userEmail"] )      && ! empty( $_POST["userEmail"] ) ) ?  sanitize_email($_POST["userEmail"]) : '';
        $phone_number   = ( isset( $_POST["phoneNumber_ol"] ) && ! empty( $_POST["phoneNumber_ol"] ) ) ?  sanitize_text_field($_POST["phoneNumber_ol"]) : '';
        $user_city      = ( isset( $_POST["userCity"] )       && ! empty( $_POST["userCity"] ) ) ?  sanitize_text_field($_POST["userCity"]) : '';
        $userState      = ( isset( $_POST["userState"] )      && ! empty( $_POST["userState"] ) ) ?  sanitize_text_field($_POST["userState"]) : '';
        $userCountry    = ( isset( $_POST["userCountry"] )    && ! empty( $_POST["userCountry"] ) ) ?  sanitize_text_field($_POST["userCountry"]) : '';
        $postal_code    = ( isset( $_POST["postalCode"] )     && ! empty( $_POST["postalCode"] ) ) ?  sanitize_text_field($_POST["postalCode"]) : '';
        $user_company   = ( isset( $_POST["userCompany"] )    && ! empty( $_POST["userCompany"] ) ) ?  sanitize_text_field($_POST["userCompany"]) : '';
        $user_address   = ( isset( $_POST["userAddress"] )    && ! empty( $_POST["userAddress"] ) ) ?  sanitize_text_field($_POST["userAddress"]) : '';
        $accountNumber  = ( isset( $_POST["accountNumber"] )  && ! empty( $_POST["accountNumber"] ) ) ? sanitize_text_field( $_POST["accountNumber"] ) : '';

        $user_role = "customer";
        $error = 0;
        $message = '';

        // Validation
        if( empty( $user_email ) ) {
            $error = 1;
            $message = esc_html__( "Email is required.", "computer-repair-shop"); 
        } elseif ( empty( $first_name ) ) {
            $error = 1;
            $message = esc_html__("First name is required.", "computer-repair-shop");
        } elseif ( ! empty( $user_email ) && ! is_email( $user_email ) ) {
            $error = 1;
            $message = esc_html__("Email is not valid", "computer-repair-shop");
        } elseif( ! empty( $username ) && ! validate_username( $username ) ) {
            $error = 1;
            $message = esc_html__("Not a valid username", "computer-repair-shop");
        } elseif( ! empty( $username ) && username_exists( $username ) ) {
            $error = 1;
            $message = esc_html__( "A user already exists with this email. Please try to reset your password.", "computer-repair-shop" );
        } elseif ( email_exists( $user_email ) ) {
            $error = 1;
            $message = esc_html__("A user already exists with this email. Please try to reset your password.", "computer-repair-shop");
        }

        // Check if user already exists
        $user = get_user_by( 'login', $user_email );
        $theUserId = '';
        if( $user ) {
            $theUserId = $user->ID;
        } else {
            $user = get_user_by( 'email', $user_email );
            if ($user) {
                $theUserId = $user->ID;
            }
        }

        if ( ! empty( $theUserId ) ) {
            $error = 1;
            $message = esc_html__("A user already exists with this email. Please try to reset your password.", "computer-repair-shop");
        }

        if ( $error == 0 && empty( $theUserId ) ) {
            // Let's add user and get ID
            $password    = wp_generate_password( 8, false );
                
            if( ! empty ( $username ) && ! empty ( $user_email ) ) {
                // We are all set to Register User.
                $userdata = array(
                    'user_login'    => $username,
                    'user_email'    => $user_email,
                    'user_pass'     => $password,
                    'first_name'    => $first_name,
                    'last_name'     => $last_name,
                    'role'          => $user_role
                );
            
                // Insert User Data
                $register_user = wp_insert_user( $userdata );
            
                // If Not exists
                if ( ! is_wp_error( $register_user ) ) {
                    $theUserId = $register_user;
                    
                    // Update user meta
                    update_user_meta( $theUserId, 'customer_account_number', $accountNumber );
                    update_user_meta( $theUserId, 'billing_first_name', $first_name );
                    update_user_meta( $theUserId, 'billing_last_name', $last_name );
                    update_user_meta( $theUserId, 'billing_company', $user_company );
                    update_user_meta( $theUserId, 'billing_address_1', $user_address );
                    update_user_meta( $theUserId, 'billing_city', $user_city );
                    update_user_meta( $theUserId, 'billing_postcode', $postal_code );
                    update_user_meta( $theUserId, 'billing_state', $userState );
                    update_user_meta( $theUserId, 'billing_phone', $phone_number );
                    update_user_meta( $theUserId, 'billing_country', $userCountry );
                    update_user_meta( $theUserId, 'billing_email', $user_email );

                    update_user_meta( $theUserId, 'shipping_first_name', $first_name );
                    update_user_meta( $theUserId, 'shipping_last_name', $last_name );
                    update_user_meta( $theUserId, 'shipping_company', $user_company );
                    update_user_meta( $theUserId, 'shipping_address_1', $user_address );
                    update_user_meta( $theUserId, 'shipping_city', $user_city );
                    update_user_meta( $theUserId, 'shipping_postcode', $postal_code );
                    update_user_meta( $theUserId, 'shipping_state', $userState );
                    update_user_meta( $theUserId, 'shipping_country', $userCountry );
                    update_user_meta( $theUserId, 'shipping_phone', $phone_number );

                    // Send email notification
                    if ( isset( $GLOBALS['WCRB_EMAILS'] ) ) {
                        $GLOBALS['WCRB_EMAILS']->send_user_logins_after_register( $theUserId, $password );
                    }

                    $values['success'] = true;
                    $message = esc_html__("Account created successfully! Login details have been sent to your email.", "computer-repair-shop");
                    $values['redirect_to'] = get_the_permalink();
                } else {
                    $error = 1;
                    $message = '<strong>' . $register_user->get_error_message() . '</strong>';
                }
            }
        }
        $values['message'] = $message;

        wp_send_json( $values );
        wp_die();
    }

    private function setup_labels() {
        // Initialize properties in constructor
        $this->_device_label_plural = empty( get_option( 'wc_device_label_plural' ) ) 
            ? esc_html__( 'Devices', 'computer-repair-shop' ) 
            : get_option( 'wc_device_label_plural' );
            
        $this->_device_label = empty( get_option( 'wc_device_label' ) ) 
            ? esc_html__( 'Device', 'computer-repair-shop' ) 
            : get_option( 'wc_device_label' );
            
        $this->_imei_label = empty( get_option( 'wc_device_id_imei_label' ) ) 
            ? esc_html__( 'ID/IMEI', 'computer-repair-shop' ) 
            : get_option( 'wc_device_id_imei_label' );
            
        $this->_pin_code_label = empty( get_option( 'wc_pin_code_label' ) ) 
            ? esc_html__( 'Pin Code/Password', 'computer-repair-shop' ) 
            : get_option( 'wc_pin_code_label' );

        $this->_delivery_date_label = empty( get_option( 'wcrb_delivery_date_label' ) ) 
            ? esc_html__( 'Delivery Date', 'computer-repair-shop' ) 
            : get_option( 'wcrb_delivery_date_label' );

        $this->_pickup_date_label = empty( get_option( 'wcrb_pickup_date_label' ) ) 
            ? esc_html__( 'Pickup Date', 'computer-repair-shop' ) 
            : get_option( 'wcrb_pickup_date_label' );

        $this->_nextservice_date_label = empty( get_option( 'wcrb_nextservice_date_label' ) ) 
            ? esc_html__( 'Next Service Date', 'computer-repair-shop' ) 
            : get_option( 'wcrb_nextservice_date_label' );
        
        $this->_myaccount_page_id = get_option( 'wc_rb_my_account_page_id', 0 );
    }

    public function ajax_get_theme() {
        // Verify nonce for security
        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'wcrb_dashboard_nonce' ) ) {
            wp_die( 'Security check failed' );
        }

        $theme = 'light'; // Default theme

        // Check if user is logged in and has a saved preference
        if ( is_user_logged_in() ) {
            $user_id = get_current_user_id();
            $saved_theme = get_user_meta($user_id, 'wcrb_theme_preference', true);
            
            if ($saved_theme && in_array($saved_theme, array('light', 'dark', 'auto'))) {
                $theme = $saved_theme;
            }
        }

        wp_send_json_success(array(
            'theme' => $theme
        ));
    }

    public function ajax_save_theme() {
        // Verify nonce for security
        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'wcrb_dashboard_nonce' ) ) {
            wp_die('Security check failed');
        }

        // Get the theme from POST data
        $theme = sanitize_text_field( $_POST['theme'] );
        
        // Validate theme option
        $allowed_themes = array( 'light', 'dark', 'auto' );
        if ( ! in_array( $theme, $allowed_themes ) ) {
            wp_send_json_error( 'Invalid theme selection' );
        }

        // Check if user is logged in to save to user meta
        if ( is_user_logged_in() ) {
            $user_id = get_current_user_id();
            update_user_meta( $user_id, 'wcrb_theme_preference', $theme );
            
            wp_send_json_success(array(
                'message' => 'Theme preference saved to user profile',
                'theme' => $theme
            ));
        } else {
            // or just rely on localStorage
            wp_send_json_success(array(
                'message' => 'Theme preference saved locally',
                'theme' => $theme
            ));
        }
    }

    public function shortcode_handler() {
        return '';
    }

    public function generate_navigation() {
        $_active_item = 'dashboard';
        $user_id = get_current_user_id();

        $nav_items = $this->navigation_items();
        $current_page = $this->get_current_page();
        $_active_item = $_active_item ?: $current_page;

        $output = '<ul class="nav nav-pills flex-column wcrb-sidebar-nav">';
        
        $user = wp_get_current_user();
        $user_roles = (array) $user->roles;

        // First, separate parent and child items
        $parent_items = array();
        $child_items = array();

        foreach ($nav_items as $item) {
            if (isset($item['parent'])) {
                $child_items[$item['parent']][] = $item;
            } else {
                $parent_items[$item['id']] = $item;
            }
        }

        // Now generate the navigation
        foreach ($parent_items as $item) {
            if (in_array('all', $item['access']) || array_intersect($user_roles, $item['access'])) {
                $has_children = isset($child_items[$item['id']]);
                
                // Check if this item is active or has active child
                $is_active = ($current_page === $item['id']) ? 'active text-white' : 'text-white-50';
                $has_active_child = false;
                
                if ($has_children) {
                    foreach ($child_items[$item['id']] as $child) {
                        if ($current_page === $child['id']) {
                            $has_active_child = true;
                            break;
                        }
                    }
                }
                
                $item_is_active = $is_active === 'active text-white' || $has_active_child;
                
                $output .= '<li class="wcrb-nav-item nav-item ' . (isset($item['extra_class']) ? esc_attr($item['extra_class']) : '') . '">';
                
                if ($has_children) {
                    // Add toggle functionality for parent with children
                    $output .= '<div class="wcrb-nav-parent">';
                    // For parent with children, use $item_is_active to determine if it should be highlighted
                    $parent_class = $item_is_active ? 'active text-white' : 'text-white-50';
                    $output .= '<a href="' . esc_url($item['url']) . '" class="wcrb-nav-link nav-link d-flex justify-content-between align-items-center ' . $parent_class . '" data-bs-toggle="collapse" data-bs-target="#wcrb-submenu-' . esc_attr($item['id']) . '" ' . (isset($item['target']) ? ' target="' . esc_attr($item['target']) . '"' : '') . '>';
                    $output .= '<span>';
                    $output .= '<i class="' . esc_attr($item['icon']) . ' me-2"></i>';
                    $output .= '<span class="wcrb-nav-label">' . esc_html($item['title']) . '</span>';
                    $output .= '</span>';
                    // Add chevron icon for expand/collapse
                    $chevron_class = $item_is_active ? 'bi bi-chevron-down' : 'bi bi-chevron-right';
                    $output .= '<i class="' . $chevron_class . ' ms-2 wcrb-chevron"></i>';
                    $output .= '</a>';
                    $output .= '</div>';
                    
                    // Child items in a collapsible div
                    $collapse_class = $item_is_active ? 'show' : '';
                    $output .= '<div id="wcrb-submenu-' . esc_attr($item['id']) . '" class="collapse ' . $collapse_class . '">';
                    $output .= '<ul class="nav flex-column ms-3">';
                    foreach ($child_items[$item['id']] as $child) {
                        if (in_array('all', $child['access']) || array_intersect($user_roles, $child['access'])) {
                            $child_is_active = ($current_page === $child['id']) ? 'active text-white' : 'text-white-50';
                            
                            $output .= '<li class="wcrb-nav-item nav-item">';
                            $output .= '<a href="' . esc_url($child['url']) . '" class="wcrb-nav-link nav-link ' . $child_is_active . '" ' . (isset($child['target']) ? ' target="' . esc_attr($child['target']) . '"' : '') . '>';
                            $output .= '<i class="' . esc_attr($child['icon']) . ' me-2"></i>';
                            $output .= '<span class="wcrb-nav-label">' . esc_html($child['title']) . '</span>';
                            $output .= '</a>';
                            $output .= '</li>';
                        }
                    }
                    $output .= '</ul>';
                    $output .= '</div>';
                } else {
                    // Regular item without children - use $is_active directly
                    $output .= '<a href="' . esc_url($item['url']) . '" class="wcrb-nav-link nav-link ' . $is_active . '" ' . (isset($item['target']) ? ' target="' . esc_attr($item['target']) . '"' : '') . '>';
                    $output .= '<i class="' . esc_attr($item['icon']) . ' me-2"></i>';
                    $output .= '<span class="wcrb-nav-label">' . esc_html($item['title']) . '</span>';
                    $output .= '</a>';
                }
                
                $output .= '</li>';
            }
        }

        $output .= '</ul>';

        return $output;
    }

    public function navigation_items() {
        $_nav_array = array();

        $_nav_array[] = array(
            'id'     => 'dashboard',
            'title'  => __( 'Dashboard', 'computer-repair-shop' ),
            'icon'   => 'bi bi-speedometer2',
            'url'    => add_query_arg( 'screen', 'dashboard', get_permalink() ),
            'access' => array( 'all' ),
        );
        $_nav_array[] = array(
            'id'     => 'calendar',
            'title'  => __( 'Calendar', 'computer-repair-shop' ),
            'icon'   => 'bi bi-bag-check',
            'url'    => add_query_arg( 'screen', 'calendar', get_permalink() ),
            'access' => array( 'administrator', 'store_manager', 'technician' ),
        );
        //Jobs, Estimates, My Devices, Customer Devices, Reviews, Book My Device
        $_nav_array[] = array(
            'id'     => 'jobs',
            'title'  => __( 'Jobs', 'computer-repair-shop' ),
            'icon'   => 'bi bi-wrench',
            'url'    => add_query_arg( 'screen', 'jobs', get_permalink() ),
            'access' => array( 'all' ),
        );
        $_nav_array[] = array(
            'id'     => 'repair-flow',
            'title'  => __( 'Repair Flow', 'computer-repair-shop' ),
            'icon'   => 'bi bi-kanban',
            'url'    => add_query_arg( 'screen', 'repair-flow', get_permalink() ),
            'access' => array( 'administrator', 'store_manager', 'technician' ),
        );
        $wcrb_disable_timelog = get_option( 'wcrb_disable_timelog' );
        if ( $wcrb_disable_timelog !== 'on' ) {
            $_nav_array[] = array(
                'id'     => 'timelog',
                'title'  => __( 'Time Log', 'computer-repair-shop' ),
                'icon'   => 'bi bi-stopwatch',
                'url'    => add_query_arg( 'screen', 'timelog', get_permalink() ),
                'access' => array( 'administrator', 'store_manager', 'technician' ),
            );
        }
        $_nav_array[] = array(
            'id'     => 'estimates',
            'title'  => __( 'Estimates', 'computer-repair-shop' ),
            'icon'   => 'bi bi-file-earmark-text',
            'url'    => add_query_arg( 'screen', 'estimates', get_permalink() ),
            'access' => array( 'all' ),
        );
        $_nav_array[] = array(
            'id'     => 'my-devices',
            'title'  => sprintf( /* translators: %s: plural device label from Settings */ __( 'My %s', 'computer-repair-shop' ), $this->_device_label_plural ),
            'icon'   => 'bi bi-phone',
            'url'    => add_query_arg( 'screen', 'customer-devices', get_permalink() ),
            'access' => array( 'customer' ),
        );
        $_nav_array[] = array(
            'id'     => 'upcoming-services',
            'title'  => __( 'Upcoming Services', 'computer-repair-shop' ),
            'icon'   => 'bi bi-calendar2-week',
            'url'    => add_query_arg( 'screen', 'upcoming-services', get_permalink() ),
            'access' => array( 'customer' ),
        );
        $_nav_array[] = array(
            'id'     => 'appointments',
            'title'  => __( 'Appointments', 'computer-repair-shop' ),
            'icon'   => 'bi bi-bag-check',
            'url'    => add_query_arg( 'screen', 'appointments', get_permalink() ),
            'access' => array( 'administrator', 'store_manager', 'technician', 'customer' ),
        );
        $_nav_array[] = array(
            'id'     => 'payments',
            'title'  => __( 'Payments', 'computer-repair-shop' ),
            'icon'   => 'bi bi-credit-card',
            'url'    => add_query_arg( 'screen', 'payments', get_permalink() ),
            'access' => array( 'administrator', 'store_manager' ),
        );
        $_nav_array[] = array(
            'id'     => 'customer-devices',
            'title'  => sprintf( /* translators: %s: plural device label from Settings */ __( 'Customer %s', 'computer-repair-shop' ), $this->_device_label_plural ),
            'icon'   => 'bi bi-phone',
            'url'    => add_query_arg( 'screen', 'customer-devices', get_permalink() ),
            'access' => array( 'administrator', 'store_manager', 'technician' ),
        );
        $_nav_array[] = array(
            'id'     => 'customers',
            'title'  => __( 'Customers', 'computer-repair-shop' ),
            'icon'   => 'bi bi-people',
            'url'    => add_query_arg( 'screen', 'customers', get_permalink() ),
            'access' => array( 'administrator', 'store_manager' ),
        );
        $_nav_array[] = array(
            'id'     => 'reviews',
            'title'  => __( 'Reviews', 'computer-repair-shop' ),
            'icon'   => 'bi bi-star',
            'url'    => add_query_arg( 'screen', 'reviews', get_permalink() ),
            'access' => array( 'all' ),
        );
        $_nav_array[] = array(
            'id'     => 'book-my-device',
            'title'  => sprintf( /* translators: %s: device label from Settings */ __( 'Book My %s', 'computer-repair-shop' ), $this->_device_label ),
            'icon'   => 'bi bi-calendar-plus',
            'url'    => add_query_arg( 'screen', 'book-my-device', get_permalink() ),
            'access' => array( 'customer' ),
        );
        $_nav_array[] = array(
            'id'     => 'expenses_parent',
            'title'  => __( 'Expenses', 'computer-repair-shop' ),
            'icon'   => 'bi bi-calculator',
            'url'    => '#',
            'access' => array( 'administrator', 'store_manager' ),
            'extra_class' => 'mt-3',
        );
        $_nav_array[] = array(
            'id'     => 'expenses',
            'title'  => __( 'Expenses', 'computer-repair-shop' ),
            'parent' => 'expenses_parent',
            'icon'   => 'bi bi-calculator',
            'url'    => add_query_arg( 'screen', 'expenses', get_permalink() ),
            'access' => array( 'administrator', 'store_manager' ),
        );
        $_nav_array[] = array(
            'id'     => 'expense_categories',
            'title'  => __( 'Expense Categories', 'computer-repair-shop' ),
            'parent' => 'expenses_parent',
            'icon'   => 'bi bi-tags',
            'url'    => add_query_arg( 'screen', 'expense_categories', get_permalink() ),
            'access' => array( 'administrator', 'store_manager' ),
        );
        $_nav_array[] = array(
            'id'     => 'reminder-logs',
            'title'  => __( 'Reminder Logs', 'computer-repair-shop' ),
            'icon'   => 'bi bi-bell',
            'url'    => add_query_arg( 'screen', 'reminder-logs', get_permalink() ),
            'access' => array( 'administrator', 'store_manager' ),
        );
        $_nav_array[] = array(
            'id'     => 'reports',
            'title'  => __( 'Reports', 'computer-repair-shop' ),
            'icon'   => 'bi bi-clipboard-data',
            'url'    => add_query_arg( 'screen', 'reports', get_permalink() ),
            'access' => array( 'administrator', 'store_manager' ),
        );
        //Profile, Settings, Support
        $_nav_array[] = array(
            'id'     => 'profile',
            'title'  => __( 'Profile', 'computer-repair-shop' ),
            'icon'   => 'bi bi-person-circle',
            'url'    => add_query_arg( 'screen', 'profile', get_permalink() ),
            'access' => array( 'all' ),
            'extra_class' => 'mt-3',
        );
        $_nav_array[] = array(
            'id'     => 'settings',
            'title'  => __( 'Settings', 'computer-repair-shop' ),
            'icon'   => 'bi bi-gear',
            'url'    => admin_url( 'admin.php?page=wc-computer-rep-shop-handle' ),
            'access' => array( 'administrator' ),
        );
        $_nav_array[] = array(
            'id'     => 'support',
            'title'  => __( 'Support', 'computer-repair-shop' ),
            'icon'   => 'bi bi-life-preserver',
            'url'    => 'https://www.repairbuddycrm.com/contact/',
            'access' => array( 'administrator', 'store_manager' ),
            'target' => '_blank',
        );

        return $_nav_array;
    }

    public function get_current_page() {
        return sanitize_text_field( $_GET['screen'] ?? 'dashboard' );
    }

    public function get_page_title() {
        $current_page = $this->get_current_page();

        $title_map = [
                            'dashboard'          => esc_html__( 'Dashboard',                              'computer-repair-shop' ),
                            'jobs'               => esc_html__( 'Manage jobs',                            'computer-repair-shop' ),
                            'customers'          => esc_html__( 'Customers',                              'computer-repair-shop' ),
                            'estimates'          => esc_html__( 'Manage estimates',                       'computer-repair-shop' ),
                            'calendar'           => esc_html__( 'Jobs & estimates calendar appointments', 'computer-repair-shop' ),
                            'customer-devices'   => esc_html__( 'Customer',                               'computer-repair-shop' ) . ' ' . lcfirst( $this->_device_label_plural ),
                            'my-devices'         => esc_html__( 'My',                                     'computer-repair-shop' ) . ' ' . lcfirst( $this->_device_label_plural ),
                            'reviews'            => esc_html__( 'Job reviews',                            'computer-repair-shop' ),
                            'book-my-device'     => esc_html__( 'Book your',                              'computer-repair-shop' ) . ' ' . lcfirst( $this->_device_label ),
                            'upcoming-services'  => esc_html__( 'Upcoming Services',                      'computer-repair-shop' ),
                            'profile'            => esc_html__( 'Manage your profile',                    'computer-repair-shop' ),
                            'appointments'       => esc_html__( 'Appointments',                           'computer-repair-shop' ),
                            'jobs_card'          => esc_html__( 'Manage Job',                             'computer-repair-shop' ),
                            'estimates_card'     => esc_html__( 'Manage Estimate',                        'computer-repair-shop' ),
                            'timelog'            => esc_html__( 'Manage Timelog',                         'computer-repair-shop' ),
                            'expenses'           => esc_html__( 'Manage Expenses',                        'computer-repair-shop' ),
                            'expense_categories' => esc_html__( 'Manage Expense Categories',              'computer-repair-shop' ),
                            'payments'           => esc_html__( 'Payments',                               'computer-repair-shop' ),
                            'reports'            => esc_html__( 'Reports',                                'computer-repair-shop' ),
                            'reminder-logs'      => esc_html__( 'Reminder Logs',                          'computer-repair-shop' ),
                            'print-screen'       => esc_html__( 'Print, View & Downloads',                'computer-repair-shop' ),
                            'edit-job'           => esc_html__( 'Edit Job',                               'computer-repair-shop' ),
                            'edit-estimate'      => esc_html__( 'Edit Estimate',                          'computer-repair-shop' ),
                            'repair-flow'        => esc_html__( 'Repair Flow',                            'computer-repair-shop' ),
                        ];

        // On the Job / Estimate editor, append the real Order ID to the title.
        if ( in_array( $current_page, array( 'edit-job', 'edit-estimate' ), true ) && isset( $_GET['job_id'] ) && intval( $_GET['job_id'] ) > 0 ) {
            $job_id   = intval( $_GET['job_id'] );
            $job_num  = $job_id;

            if ( 'edit-estimate' === $current_page ) {
                // Estimates are identified by their case number.
                $estimate_case = get_post_meta( $job_id, '_case_number', true );
                if ( ! empty( $estimate_case ) ) {
                    $job_num = $estimate_case;
                }
            } elseif ( class_exists( 'WCRB_JOBS_MANAGER' ) ) {
                $jobs_manager = WCRB_JOBS_MANAGER::getInstance();
                if ( $jobs_manager && method_exists( $jobs_manager, 'get_job_display_data' ) ) {
                    $job_data = $jobs_manager->get_job_display_data( $job_id );
                    if ( ! empty( $job_data['formatted_job_number'] ) ) {
                        $job_num = $job_data['formatted_job_number'];
                    }
                }
            }

            return $title_map[ $current_page ] . ' #' . $job_num;
        }

        return $title_map[ $current_page ] ?? esc_html__( 'Dashboard', 'computer-repair-shop' );
    }

    function wcrb_update_profile() {
        // Verify nonce
        if (!isset($_POST['wcrb_updateuser_nonce_post']) || ! wp_verify_nonce( $_POST['wcrb_updateuser_nonce_post'], 'wcrb_updateuser_nonce' ) ) {
            wp_send_json_error( array('message' => esc_html__("Security verification failed!", "computer-repair-shop") ) );
            wp_die();
        }

        // Initialize response
        $response = array( 'success' => false, 'message' => '' );

        // Get current user
        $current_user = wp_get_current_user();
        if ( ! $current_user->ID ) {
            $response['message'] = esc_html__("User not logged in.", "computer-repair-shop");
            wp_send_json_error($response);
            wp_die();
        }

        $user_id = $current_user->ID;

        // Sanitize and validate input data
        $first_name    = isset( $_POST['reg_fname'] ) ? sanitize_text_field($_POST['reg_fname']) : '';
        $last_name     = isset($_POST['reg_lname']) ? sanitize_text_field($_POST['reg_lname']) : '';
        $user_email    = isset($_POST['reg_email']) ? sanitize_email($_POST['reg_email']) : '';
        $phone_number  = isset($_POST['phoneNumber']) ? sanitize_text_field($_POST['phoneNumber']) : '';
        $company       = isset($_POST['customer_company']) ? sanitize_text_field($_POST['customer_company']) : '';
        $billing_tax   = isset($_POST['billing_tax']) ? sanitize_text_field($_POST['billing_tax']) : '';
        $address       = isset($_POST['customer_address']) ? sanitize_text_field($_POST['customer_address']) : '';
        $city          = isset($_POST['customer_city']) ? sanitize_text_field($_POST['customer_city']) : '';
        $zip_code      = isset($_POST['zip_code']) ? sanitize_text_field($_POST['zip_code']) : '';
        $state         = isset($_POST['state_province']) ? sanitize_text_field($_POST['state_province']) : '';
        $country       = isset($_POST['country']) ? sanitize_text_field($_POST['country']) : '';

        // Validation
        if (empty($first_name)) {
            $response['message'] = esc_html__("First name is required.", "computer-repair-shop");
            wp_send_json_error($response);
            wp_die();
        }

        if (empty($user_email)) {
            $response['message'] = esc_html__("Email address is required.", "computer-repair-shop");
            wp_send_json_error($response);
            wp_die();
        }

        if (!is_email($user_email)) {
            $response['message'] = esc_html__("Invalid email address.", "computer-repair-shop");
            wp_send_json_error($response);
            wp_die();
        }

        // Check if email is already used by another user
        $email_exists = email_exists($user_email);
        if ($email_exists && $email_exists != $user_id) {
            $response['message'] = esc_html__("This email address is already registered.", "computer-repair-shop");
            wp_send_json_error($response);
            wp_die();
        }

        // Update user data
        $userdata = array(
            'ID' => $user_id,
            'first_name' => $first_name,
            'last_name' => $last_name,
            'user_email' => $user_email
        );

        $update_user = wp_update_user($userdata);

        if (is_wp_error($update_user)) {
            $response['message'] = $update_user->get_error_message();
            wp_send_json_error($response);
            wp_die();
        }

        // Update user meta
        update_user_meta($user_id, 'billing_phone', $phone_number);
        update_user_meta($user_id, 'billing_company', $company);
        update_user_meta($user_id, 'billing_tax', $billing_tax);
        update_user_meta($user_id, 'billing_address_1', $address);
        update_user_meta($user_id, 'billing_city', $city);
        update_user_meta($user_id, 'billing_postcode', $zip_code);
        update_user_meta($user_id, 'billing_state', $state);
        update_user_meta($user_id, 'billing_country', $country);

        update_user_meta($user_id, 'shipping_first_name', $first_name);
        update_user_meta($user_id, 'shipping_last_name', $last_name);
        update_user_meta($user_id, 'shipping_company', $company);
        update_user_meta($user_id, 'shipping_address_1', $address);
        update_user_meta($user_id, 'shipping_city', $city);
        update_user_meta($user_id, 'shipping_postcode', $zip_code);
        update_user_meta($user_id, 'shipping_state', $state);
        update_user_meta($user_id, 'shipping_country', $country);
        update_user_meta($user_id, 'shipping_phone', $phone_number);

        $response['success'] = true;
        $response['message'] = esc_html__("Profile updated successfully!", "computer-repair-shop");

        wp_send_json_success($response);
        wp_die();
    }

    function wcrb_update_password() {
        // Verify nonce
        if (!isset($_POST['wcrb_updatepassword_nonce_post']) || ! wp_verify_nonce( $_POST['wcrb_updatepassword_nonce_post'], 'wcrb_updatepassword_nonce') ) {
            wp_send_json( array( 'message' => esc_html__( "Security verification failed!", "computer-repair-shop" ) ) );
            wp_die();
        }

        // Initialize response
        $response = array( 'success' => false, 'message' => '' );

        // Get current user
        $current_user = wp_get_current_user();
        if ( ! $current_user->ID ) {
            $response['message'] = esc_html__( "User not logged in.", "computer-repair-shop" );
            wp_send_json( $response );
            wp_die();
        }

        $user_id = $current_user->ID;

        // Get password fields
        $current_password = isset($_POST['current_password']) ? $_POST['current_password'] : '';
        $new_password     = isset($_POST['new_password']) ? $_POST['new_password'] : '';
        $confirm_password = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';

        // Validation
        if ( empty( $current_password ) || empty( $new_password ) || empty( $confirm_password ) ) {
            $response['message'] = esc_html__( "All password fields are required.", "computer-repair-shop" );
            wp_send_json( $response );
            wp_die();
        }

        if ( $new_password !== $confirm_password ) {
            $response['message'] = esc_html__( "New passwords do not match.", "computer-repair-shop" );
            wp_send_json( $response );
            wp_die();
        }

        if ( strlen( $new_password ) < 8) {
            $response['message'] = esc_html__( "Password must be at least 8 characters long.", "computer-repair-shop" );
            wp_send_json( $response );
            wp_die();
        }

        // Verify current password
        if ( ! wp_check_password( $current_password, $current_user->user_pass, $user_id ) ) {
            $response['message'] = esc_html__( "Current password is incorrect.", "computer-repair-shop" );
            wp_send_json($response);
            wp_die();
        }

        // Update password
        wp_set_password( $new_password, $user_id );

        // Re-login user after password change
        wp_set_current_user( $user_id );
        wp_set_auth_cookie( $user_id );

        $response['success'] = true;
        $response['message'] = esc_html__( "Password updated successfully!", "computer-repair-shop" );

        wp_send_json( $response );
        wp_die();
    }

    // Handle profile photo upload
    public function wcrb_update_profile_photo() {
        // Verify nonce
        if ( ! isset( $_POST['wcrb_profile_photo_nonce'] ) || ! wp_verify_nonce( $_POST['wcrb_profile_photo_nonce'], 'wcrb_update_profile_photo' ) ) {
            wp_send_json_error( 'Security verification failed.' );
            wp_die();
        }

        if ( ! is_user_logged_in() ) {
            wp_send_json_error( 'User not logged in.' );
            wp_die();
        }

        $user_id = get_current_user_id();

        // Check if file was uploaded
        if ( empty( $_FILES['profile_photo'] ) || ! is_uploaded_file( $_FILES['profile_photo']['tmp_name'] ) ) {
            wp_send_json_error( 'No file uploaded.' );
            wp_die();
        }

        // Include WordPress image handling functions
        require_once( ABSPATH . 'wp-admin/includes/image.php' );
        require_once( ABSPATH . 'wp-admin/includes/file.php' );
        require_once( ABSPATH . 'wp-admin/includes/media.php' );

        // Handle file upload
        $upload = wp_handle_upload( $_FILES['profile_photo'], array( 'test_form' => false ) );
        
        if (isset($upload['error'])) {
            wp_send_json_error( $upload['error'] );
            wp_die();
        }

        // Create attachment
        $attachment = array(
            'post_mime_type' => $upload['type'],
            'post_title' => sanitize_file_name($_FILES['profile_photo']['name']),
            'post_content' => '',
            'post_status' => 'inherit',
            'guid' => $upload['url']
        );

        $attach_id = wp_insert_attachment($attachment, $upload['file']);

        // Generate attachment metadata
        $attach_data = wp_generate_attachment_metadata($attach_id, $upload['file']);
        wp_update_attachment_metadata($attach_id, $attach_data);

        // Update user meta with attachment ID
        $old_avatar = get_user_meta($user_id, 'custom_avatar', true);
        if ($old_avatar) {
            wp_delete_attachment($old_avatar, true);
        }

        update_user_meta($user_id, 'custom_avatar', $attach_id);

        // Get the avatar URL to return
        $avatar_url = wp_get_attachment_image_url($attach_id, 'medium');
        
        wp_send_json_success(array(
            'message' => 'Profile photo updated successfully!',
            'avatar_url' => $avatar_url
        ));
        wp_die();
    }

    // Add this to your class
    public function wcrb_custom_avatar($avatar, $id_or_email, $size, $default, $alt) {
        $user = false;

        if (is_numeric($id_or_email)) {
            $id = (int) $id_or_email;
            $user = get_user_by('id', $id);
        } elseif (is_object($id_or_email)) {
            if (!empty($id_or_email->user_id)) {
                $id = (int) $id_or_email->user_id;
                $user = get_user_by('id', $id);
            }
        } else {
            $user = get_user_by('email', $id_or_email);
        }

        if ($user && is_object($user)) {
            $custom_avatar_id = get_user_meta($user->ID, 'custom_avatar', true);
            if ($custom_avatar_id) {
                $avatar_url = wp_get_attachment_image_url($custom_avatar_id, array($size, $size));
                if ($avatar_url) {
                    $avatar = "<img alt='{$alt}' src='{$avatar_url}' class='avatar avatar-{$size} photo' height='{$size}' width='{$size}' />";
                }
            }
        }

        return $avatar;
    }

    function wc_generate_status_dropdown( $job_id = '', $userrole = '' ) {
        global $wpdb;

        if ( empty( $userrole ) ) {
            return;
        }

        $wc_order_status = ( ! empty( $job_id ) ) ? get_post_meta( $job_id, '_wc_order_status', true ) : '';

        $selected_field = !empty( $wc_order_status ) ? $wc_order_status : 'new';
        
        // Table — this runs once per row, so read the status list once per request.
        // (Cast to array so a NULL return cannot defeat the cache.)
        static $select_results = null;
        if ( null === $select_results ) {
            $computer_repair_job_status = $wpdb->prefix . 'wc_cr_job_status';

            $select_query   = "SELECT * FROM `" . $computer_repair_job_status . "` WHERE `status_status` = 'active'";
            $select_results = (array) $wpdb->get_results( $select_query ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
        }
        
        // Get the display name for selected status
        $selected_display_name = esc_html__( "New Order", "computer-repair-shop" );
        $selected_icon         = '';
        $button_class          = ( $userrole == 'administrator' || $userrole == 'technician' || $userrole == 'store_manager' ) ? 'btn-sm dropdown-toggle d-flex align-items-center ' : 'btn-sm align-items-center ';
        
        foreach( $select_results as $result ) {
            if ( $result->status_slug == $selected_field ) {
                $selected_display_name = $result->status_name;
                $selected_icon = $this->wc_get_status_icon( $result->status_slug );
                $button_class .= $this->wc_get_status_button_class( $result->status_slug );
                break;
            }
        }
        $output = '';
        if ( $userrole == 'technician' || $userrole == 'store_manager' || $userrole == 'administrator' ) :
            $output = '<div class="dropdown">';
            $output .= '<button class="btn ' . $button_class . '" type="button" data-bs-toggle="dropdown" aria-expanded="false">';
            if ( $selected_icon ) {
                $output .= '<i class="' . esc_attr( $selected_icon ) . ' me-2"></i>';
            }
            $output .= esc_html( $selected_display_name );
            $output .= '</button>';

            $output .= '<ul class="dropdown-menu">';
            
            foreach( $select_results as $result ) {
                $is_selected = ( $result->status_slug == $selected_field ) ? 'active' : '';
                $checkmark = ( $result->status_slug == $selected_field ) ? '<i class="bi bi-check2 text-primary ms-2"></i>' : '';
                $status_icon = $this->wc_get_status_icon( $result->status_slug );
                $status_color = $this->wc_get_status_color( $result->status_slug );
                
                $output .= '<li>';
                $output .= '<a class="dropdown-item d-flex justify-content-between align-items-center py-2 ' . $is_selected . '"
                            recordid="' . esc_attr( $job_id ) . '"
                            data-type="job_status_update"
                            data-value="' . esc_attr( $result->status_slug ) . '"
                            data-security="' . esc_attr( wp_create_nonce( 'wcrb_nonce_adrepairbuddy' ) ) . '"
                            href="#" data-status="' . esc_attr( $result->status_slug ) . '">';
                $output .= '<div class="d-flex align-items-center">';
                if ( $status_icon ) {
                    $output .= '<i class="' . esc_attr( $status_icon ) . ' ' . esc_attr( $status_color ) . ' me-2"></i>';
                }
                $output .= '<span>' . esc_html( $result->status_name ) . '</span>';
                $output .= '</div>';
                $output .= $checkmark;
                $output .= '</a>';
                $output .= '</li>';
            }
            
            $output .= '</ul>';
            $output .= '</div>';
        else: 
            $output = '<div class="btn ' . $button_class . '" type="button">';
            if ( $selected_icon ) {
                $output .= '<i class="' . esc_attr( $selected_icon ) . ' me-2"></i>';
            }
            $output .= esc_html( $selected_display_name );
            $output .= '</div>';
        endif;

        return $output;
    }

    function wc_get_status_icon( $status_slug ) {
        $icons = [
            'new'            => 'bi-plus-circle',
            'quote'          => 'bi-file-text',
            'cancelled'      => 'bi-x-circle',
            'inprocess'      => 'bi-gear',
            'inservice'      => 'bi-tools',
            'ready_complete' => 'bi-check-circle',
            'delivered'      => 'bi-check-square',
        ];
        
        return isset( $icons[$status_slug] ) ? $icons[$status_slug] : 'bi-circle';
    }

    function wc_get_status_bg_color( $status_slug ) {
        $colors = [
            'new'           => 'bg-primary',
            'quote'         => 'bg-warning',
            'cancelled'     => 'bg-danger',
            'inprocess'     => 'bg-info',
            'inservice'     => 'bg-primary',
            'ready_complete' => 'bg-success',
            'delivered'     => 'bg-success',
        ];
        
        return isset( $colors[$status_slug] ) ? $colors[$status_slug] : 'bg-secondary';
    }

    function wc_get_status_color( $status_slug ) {
        $colors = [
            'new'           => 'text-primary',
            'quote'         => 'text-warning',
            'cancelled'     => 'text-danger',
            'inprocess'     => 'text-info',
            'inservice'     => 'text-primary',
            'ready_complete' => 'text-success',
            'delivered'     => 'text-success',
        ];
        
        return isset( $colors[$status_slug] ) ? $colors[$status_slug] : 'text-muted';
    }

    function wc_get_status_button_class( $status_slug ) {
        $button_classes = [
            'new'           => 'btn-primary',
            'quote'         => 'btn-warning',
            'cancelled'     => 'btn-danger',
            'inprocess'     => 'btn-info',
            'inservice'     => 'btn-primary',
            'ready_complete' => 'btn-success',
            'delivered'     => 'btn-success',
        ];
        
        return isset( $button_classes[$status_slug] ) ? $button_classes[$status_slug] : 'btn-secondary';
    }

    function have_job_access( $job_id ) {
        if ( ! is_user_logged_in() ) {
            return false;
        }

        $current_user = wp_get_current_user();
        $user_roles = (array) $current_user->roles;
        $user_id = $current_user->ID;

        // Administrators (incl. super admins) and Store Managers have access to all jobs
        if ( wcrb_user_is_manager() ) {
            return true;
        }

        // Customers/owners can only access their own jobs. Check the owner first:
        // accounts with a missing/legacy role (empty capabilities row) must still
        // be able to open the print screen for their own job.
        $job_customer_id = get_post_meta( $job_id, '_customer', true );
        if ( $job_customer_id && (int) $job_customer_id === $user_id ) {
            return true;
        }

        // Technicians can access jobs they're assigned to
        if ( in_array( 'technician', $user_roles ) ) {
            $assigned_technicians = get_post_meta( $job_id, '_technician', true );
            
            // Handle both array and string formats
            if ( is_array( $assigned_technicians ) ) {
                $assigned_technicians = array_map( 'strval', $assigned_technicians );
                if ( in_array( (string) $user_id, $assigned_technicians, true ) ) {
                    return true;
                }
            } elseif ( ! empty( $assigned_technicians ) ) {
                // Handle single technician stored as string
                if ( (string) $user_id === (string) $assigned_technicians ) {
                    return true;
                }
            }
        }

        return false;
    }

    function extend_current_url( $page, $arguments = array() ) {
        if ( empty( $page ) || empty( $arguments ) ) {
            return;
        }

        unset( $_GET['jobs_page'] );
        $_pageurl = get_the_permalink( $page );
        $_pageurl = ( isset( $_GET ) && ! empty( $_GET ) ) ? add_query_arg( $_GET, $_pageurl ) : $_pageurl;

        $_pageurl = add_query_arg( $arguments, $_pageurl );

        return $_pageurl;
    }

    function dashboard_overview_stats() {
        // Get job status settings
        $job_status_delivered = ( ! empty( get_option( 'wcrb_job_status_delivered' ) ) ) ? get_option( 'wcrb_job_status_delivered' ) : 'delivered';
        $job_status_cancelled = ( ! empty( get_option( 'wcrb_job_status_cancelled' ) ) ) ? get_option( 'wcrb_job_status_cancelled' ) : 'cancelled';

        // Initialize counters
        $active_jobs_count       = 0;
        $completed_jobs_count    = 0;
        $pending_estimates_count = 0;
        $revenue_total           = 0;

        // Determine user role and permissions
        $current_user = wp_get_current_user();
        $user_id      = $current_user->ID;
        $user_roles   = $current_user->roles;

        $is_administrator = in_array('administrator', $user_roles) || is_super_admin( $user_id );
        $is_store_manager = in_array('store_manager', $user_roles);
        $is_technician    = in_array('technician', $user_roles);
        $is_customer      = in_array('customer', $user_roles);

        // Get all jobs based on user role
        $meta_query_arr   = array();

        if ( $is_administrator || $is_store_manager ) {
            
        } elseif ( $is_technician ) {
            // Technician sees only jobs assigned to them
            $meta_query_arr[] = array(
                'relation' => 'OR',
                array(
                    'key' => '_technician',
                    'value' => $user_id,
                    'compare' => 'IN',
                    'type' => 'NUMERIC',
                ),
                array(
                    'key' => '_technician',
                    'value' => $user_id,
                    'compare' => 'REGEXP',
                    'type' => 'CHAR',
                )
            );
        } elseif ($is_customer) {
            // Customer sees only their own jobs
            $meta_query_arr[] = array(
                'key' => '_customer',
                'value' => $user_id,
                'compare' => '=',
            );
        }

        // Query for jobs (rep_jobs post type)
        $jobs_args = array(
            'post_type'      => 'rep_jobs',
            'posts_per_page' => -1, // Get all jobs
            'post_status'    => array('publish', 'pending', 'draft', 'private', 'future'),
        );

        if ( ! empty( $meta_query_arr ) ) {
            $jobs_args['meta_query'] = $meta_query_arr;
        }

        $jobs_query = new WP_Query($jobs_args);

        // Calculate stats from jobs
        if ( $jobs_query->have_posts() ) {
            while ( $jobs_query->have_posts() ) {
                $jobs_query->the_post();
                $job_id = get_the_ID();
                
                // Get job status
                $job_status = get_post_meta($job_id, '_wc_order_status', true);
                
                // Get job total
                $job_total = wc_order_grand_total($job_id, 'grand_total');
                
                // Check if job is cancelled
                if ($job_status === $job_status_cancelled) {
                    // Skip cancelled jobs for all calculations
                    continue;
                }
                
                // Calculate completed jobs (delivered)
                if ($job_status === $job_status_delivered) {
                    $completed_jobs_count++;
                    $revenue_total += $job_total; // Include delivered jobs in revenue
                } 
                // Calculate active jobs (all other statuses except delivered and cancelled)
                else {
                    $active_jobs_count++;
                    $revenue_total += $job_total; // Include active jobs in revenue
                }
            }
            wp_reset_postdata();
        }

        // Get pending estimates (from rep_estimates post type)
        $estimates_args = array(
            'post_type'      => 'rep_estimates',
            'posts_per_page' => -1, // Get all estimates
            'post_status'    => array('publish', 'pending', 'draft', 'private', 'future'),
            'meta_query' => array(
                array(
                    'relation' => 'AND',
                    // Only pending estimates (where _wc_estimate_status doesn't exist or is not 'approved'/'rejected')
                    array(
                        'relation' => 'OR',
                        array(
                            'key' => '_wc_estimate_status',
                            'compare' => 'NOT EXISTS',
                        ),
                        array(
                            'key' => '_wc_estimate_status',
                            'value' => array('approved', 'rejected'),
                            'compare' => 'NOT IN',
                        )
                    ),
                    // User-specific filters
                    !empty($meta_query_arr) ? $meta_query_arr : array()
                )
            )
        );
        $estimates_query = new WP_Query($estimates_args);
        $pending_estimates_count = $estimates_query->found_posts;

        // Format revenue for display
        $revenue_formatted = wc_cr_currency_format($revenue_total);

        // For demonstration, I'm using simple random trends
        $active_jobs_count       = $active_jobs_count;
        $active_jobs_trend       = ( $active_jobs_count > 5 ) ? '+2 from last week' : '-1 from last week';
        $completed_jobs_count    = $completed_jobs_count;
        $completed_jobs_trend    = ( $completed_jobs_count > 20 ) ? '+5 this month' : '+0 this month';
        $pending_estimates_count = $pending_estimates_count;
        $pending_estimates_trend = ( $pending_estimates_count > 2 ) ? '-1 from yesterday' : '+0 from yesterday';
        $revenue_trend           = ( $revenue_total > 2000 ) ? '+12% this month' : '-5% this month';

        return array(
            'active_jobs_count'       => $active_jobs_count,
            'completed_jobs_count'    => $completed_jobs_count,
            'pending_estimates_count' => $pending_estimates_count,
            'revenue_formatted'       => $revenue_formatted
        );
    }
}
//WCRB_MYACCOUNT_DASHBOARD::getInstance();
add_action( 'init', array( 'WCRB_MYACCOUNT_DASHBOARD', 'getInstance' ) );
