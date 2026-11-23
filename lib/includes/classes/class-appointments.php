<?php
/**
 * This file handles the functions related to Reviews
 *
 * Help setup pages to they can be used in notifications and other items
 *
 * @package computer-repair-shop
 * @version 3.7947
 */

defined( 'ABSPATH' ) || exit;

( ! defined( 'MYACCOUNT_FOLDER_URL' ) ) ? define( 'MYACCOUNT_FOLDER_URL', WC_COMPUTER_REPAIR_DIR_URL . '/lib/templates/my_account' ) : MYACCOUNT_FOLDER_URL;

add_action( 'plugins_loaded', array( 'WCRB_APPOINTMENTS', 'getInstance' ) );

class WCRB_APPOINTMENTS {

    private static $instance = NULL;

    static public function getInstance() {
        if ( self::$instance === NULL )
            self::$instance = new WCRB_APPOINTMENTS();
        return self::$instance;
    }

    function __construct() {
        $wc_the_page = ( isset( $_GET['page'] ) ) ? sanitize_text_field( $_GET['page'] ) : "";

        add_action( 'wp_ajax_wcrb_get_frontend_calendar_events', [$this, 'wcrb_get_frontend_calendar_events'] );
        add_action( 'wp_ajax_nopriv_wcrb_get_frontend_calendar_events', [$this, 'wcrb_frontend_calendar_no_priv'] );

        if ( $wc_the_page == 'wc-computer-rep-shop-appointments' ) {
            add_action( 'admin_footer', array( $this, 'appointment_script_output' ) );
        }
        add_action('wp_ajax_wcrb_get_calendar_events', array($this, 'wcrb_get_calendar_events'));

        if ( isset( $_GET['page'] ) && $_GET['page'] == 'wc-computer-rep-shop-appointments' ) {
            add_action( 'admin_enqueue_scripts', [$this, 'enque_admin_scripts'] );
        }
    }

    function enque_admin_scripts() {
        wp_enqueue_script( 'bootstrap',            MYACCOUNT_FOLDER_URL . '/js/bootstrap.bundle.min.js', ['jquery'], '5.3.2', true );
        wp_enqueue_style( 'bootstrap',             MYACCOUNT_FOLDER_URL . '/css/bootstrap.min.css', [], '5.3.2', 'all' );
        wp_enqueue_style( 'bootstrap-icons',       MYACCOUNT_FOLDER_URL . '/css/bootstrap-icons.min.css', [], '1.13.1', 'all' );
    }

    function appointments_page_output() {
        $current_user     = wp_get_current_user();
        $user_roles       = (array) $current_user->roles;
        $is_technician    = in_array( 'technician', $user_roles );
        $is_admin         = in_array( 'administrator', $user_roles );
        $is_store_manager = in_array( 'store_manager', $user_roles );

        if ( $is_technician && $is_admin && $is_store_manager ) {
            wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'computer-repair-shop' ) );
        }

        $thePage = 'pickup_date'; // Default

        if ( isset( $_GET['dataload'] ) ) {
            if ( $_GET['dataload'] == 'by_delivery_date' ) {
                $thePage = 'delivery_date';
            } elseif ( $_GET['dataload'] == 'by_next_service' ) {
                $thePage = 'next_service_date';
            } elseif ( $_GET['dataload'] == 'by_creation_date' ) {
                $thePage = 'creation_date';
            }
        }
        
        $page_titles = array(
            'pickup_date'       => sprintf( /* translators: %s: pickup date label from Settings */ esc_html__( 'Appointments by %s', 'computer-repair-shop' ), wcrb_get_label( 'pickup_date', 'none' ) ),
            'delivery_date'     => sprintf( /* translators: %s: delivery date label from Settings */ esc_html__( 'Appointments by %s', 'computer-repair-shop' ), wcrb_get_label( 'delivery_date', 'none' ) ),
            'next_service_date' => sprintf( /* translators: %s: next service date label from Settings */ esc_html__( 'Appointments by %s', 'computer-repair-shop' ), wcrb_get_label( 'nextservice_date', 'none' ) ),
            'creation_date'     => esc_html__( 'Appointments by Creation Date', 'computer-repair-shop' )
        );
        
        $wcrb_next_service_date = get_option( 'wcrb_next_service_date' );
        $_enable_next_service_d = ( $wcrb_next_service_date == 'on' ) ? 'yes' : 'no';
        ?>
        <div class="wrap" id="poststuff">
            <h1 class="wp-heading-inline"><?php echo esc_html__( "Jobs & Estimates Calendar", "computer-repair-shop" ); ?></h1>
            <a href="post-new.php?post_type=rep_jobs" class="page-title-action"><?php echo esc_html__( 'Add New Job', 'computer-repair-shop' ); ?></a>
            <a href="post-new.php?post_type=rep_estimates" class="page-title-action"><?php echo esc_html__( 'Add New Estimate', 'computer-repair-shop' ); ?></a>

            <div class="mt-3 mb-3">
                <div class="row align-items-center">
                    <div class="col-lg-8 col-md-7 mb-2 mb-md-0">
                        <div class="btn-group btn-group-sm" role="group" aria-label="Calendar view options">
                            <a href="admin.php?page=wc-computer-rep-shop-appointments" 
                              class="button btn <?php echo ( ! isset( $_GET['dataload'] ) || $_GET['dataload'] == 'by_pickup_date' ) ? esc_attr( 'btn-primary' ) : esc_attr( 'btn-outline-secondary' ); ?>">
                                <?php echo esc_html( wcrb_get_label( 'pickup_date', 'first' ) ); ?>
                            </a>
                            <a href="admin.php?page=wc-computer-rep-shop-appointments&dataload=by_delivery_date" 
                              class="button btn <?php echo ( isset( $_GET['dataload'] ) && $_GET['dataload'] == 'by_delivery_date' ) ? esc_attr( 'btn-primary' ) : esc_attr( 'btn-outline-secondary' ); ?>">
                                <?php echo esc_html( wcrb_get_label( 'delivery_date', 'first' ) ); ?>
                            </a>
                            <?php if ( $_enable_next_service_d == 'yes' ) : ?>
                                <a href="admin.php?page=wc-computer-rep-shop-appointments&dataload=by_next_service" 
                                class="button btn <?php echo ( isset( $_GET['dataload'] ) && $_GET['dataload'] == 'by_next_service' ) ? esc_attr( 'btn-primary' ) : esc_attr( 'btn-outline-secondary' ); ?>">
                                    <?php echo esc_html( wcrb_get_label( 'nextservice_date', 'first' ) ); ?>
                                </a>
                            <?php endif; ?>
                            <a href="admin.php?page=wc-computer-rep-shop-appointments&dataload=by_creation_date" 
                              class="button btn <?php echo ( isset( $_GET['dataload'] ) && $_GET['dataload'] == 'by_creation_date' ) ? esc_attr( 'btn-primary' ) : esc_attr( 'btn-outline-secondary' ); ?>">
                                <?php esc_html_e( 'Creation Date', 'computer-repair-shop' ); ?>
                            </a>
                        </div>
                    </div>
                    
                    <div class="col-lg-4 col-md-5">
                        <?php if ( $is_technician || $is_admin || $is_store_manager ) : ?>
                        <div class="d-flex align-items-center justify-content-md-end">
                            <label class="me-2 mb-0"><strong><?php esc_html_e( 'Filter:', 'computer-repair-shop' ); ?></strong></label>
                            <select id="calendarFilter" class="form-select form-select-sm" style="width: auto; min-width: 180px;">
                                <option value="all"><?php esc_html_e( 'All Items', 'computer-repair-shop' ); ?></option>
                                <option value="jobs"><?php esc_html_e( 'Jobs Only', 'computer-repair-shop' ); ?></option>
                                <option value="appointments"><?php esc_html_e( 'Appointments Only', 'computer-repair-shop' ); ?></option>
                                <option value="estimates"><?php esc_html_e( 'Estimates Only', 'computer-repair-shop' ); ?></option>
                                <?php if ( $is_admin || $is_store_manager ) : ?>
                                <option value="my_assignments"><?php esc_html_e( 'My Assignments', 'computer-repair-shop' ); ?></option>
                                <?php endif; ?>
                            </select>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div id="calendarmessage"></div>
            <div id='calendar' class="wcrb_calendar_wrapper"></div>

            <div class="card mb-3">
                <div class="card-body">
                    <h5 class="card-title"><?php echo esc_html( $page_titles[$thePage] ); ?></h5>
                    <div class="row g-2">
                        <div class="col-auto">
                            <span class="badge bg-primary"><?php esc_html_e( 'Job', 'computer-repair-shop' ); ?></span>
                        </div>
                        <div class="col-auto">
                            <span class="badge bg-warning"><?php esc_html_e( 'Estimate', 'computer-repair-shop' ); ?></span>
                        </div>
                        <div class="col-auto">
                            <span class="badge bg-success"><?php esc_html_e( 'New/Quote', 'computer-repair-shop' ); ?></span>
                        </div>
                        <div class="col-auto">
                            <span class="badge bg-info"><?php esc_html_e( 'In Process', 'computer-repair-shop' ); ?></span>
                        </div>
                        <div class="col-auto">
                            <span class="badge bg-danger"><?php esc_html_e( 'Cancelled', 'computer-repair-shop' ); ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    function appointment_script_output() {
        // Get locale and convert to FullCalendar format
        $locale = get_bloginfo('language');
        $fullcalendar_locale = str_replace('_', '-', $locale);

        // Get current user for filtering
        $current_user = wp_get_current_user();
        $user_id = $current_user->ID;
        $user_roles = (array) $current_user->roles;
        
        // Determine date field to use
        $date_field = 'pickup_date';
        if ( isset( $_GET['dataload'] ) ) {
            if ( $_GET['dataload'] == 'by_delivery_date' ) {
                $date_field = 'delivery_date';
            } elseif ( $_GET['dataload'] == 'by_next_service' ) {
                $date_field = 'next_service_date';
            } elseif ( $_GET['dataload'] == 'by_creation_date' ) {
                $date_field = 'post_date';
            }
        }
        
        // Create a fresh nonce
        $nonce = wp_create_nonce('wcrb_calendar_nonce');
        
        // Ensure ajaxurl is defined
        $ajaxurl = admin_url('admin-ajax.php');
        ?>
        <style>
            /* Add tooltip styling */
            .fc-event {
                border-radius: 4px;
                border: none;
                font-size: 0.85em;
                padding: 2px 4px;
            }
            .fc-event-dot {
                display: none;
            }
            .job-event { border-left: 4px solid #007bff; }
            .estimate-event { border-left: 4px solid #ffc107; }
            .status-new { background-color: #28a745 !important; }
            .status-quote { background-color: #17a2b8 !important; }
            .status-inprocess { background-color: #20c997 !important; }
            .status-ready { background-color: #fd7e14 !important; }
            .status-completed { background-color: #6f42c1 !important; }
            .status-delivered { background-color: #e83e8c !important; }
            .status-cancelled { background-color: #dc3545 !important; }
            
            /* Appointment styling */
            .appointment-event {
                border-radius: 4px !important;
                padding: 2px 4px !important;
                font-size: 0.85em !important;
                border: 1px solid rgba(0,0,0,0.1) !important;
            }
            
            /* Appointment type colors */
            .appointment-type-store-visit { 
                background-color: #3498db !important; 
                border-left: 4px solid #2980b9 !important;
            }
            .appointment-type-pickup { 
                background-color: #2ecc71 !important; 
                border-left: 4px solid #27ae60 !important;
            }
            .appointment-type-onsite { 
                background-color: #e74c3c !important; 
                border-left: 4px solid #c0392b !important;
            }
            .appointment-type-shipping { 
                background-color: #f39c12 !important; 
                border-left: 4px solid #d35400 !important;
            }
            
            /* Tooltip styling */
            .tooltip-inner {
                max-width: 400px;
                text-align: left;
                background-color: #333;
                color: #fff;
                padding: 8px 12px;
                border-radius: 4px;
                font-size: 0.875rem;
                line-height: 1.4;
            }
            
            .tooltip-arrow {
                display: none;
            }
            
            .legend-badge {
                display: inline-block;
                width: 12px;
                height: 12px;
                margin-right: 5px;
                border-radius: 2px;
            }
        </style>
        
        <script type="text/javascript">
            // Define global variables
            var wcrb_calendar_data = {
                nonce: '<?php echo esc_js($nonce); ?>',
                date_field: '<?php echo esc_js($date_field); ?>',
                ajaxurl: '<?php echo esc_js($ajaxurl); ?>'
            };
            
            // Ensure ajaxurl is available globally
            if (typeof ajaxurl === 'undefined') {
                var ajaxurl = wcrb_calendar_data.ajaxurl;
            }
            
            document.addEventListener('DOMContentLoaded', function() {
                var calendarEl = document.getElementById('calendar');
                
                var filterValue = 'all';
                
                var calendar = new FullCalendar.Calendar(calendarEl, {
                    expandRows: true,
                    slotMinTime: '07:00',
                    slotMaxTime: '21:00',
                    buttonText: {
                        today:    '<?php echo esc_html__( 'Today', 'computer-repair-shop' ); ?>',
                        month:    '<?php echo esc_html__( 'Month', 'computer-repair-shop' ); ?>',
                        week:     '<?php echo esc_html__( 'Week', 'computer-repair-shop' ); ?>',
                        day:      '<?php echo esc_html__( 'Day', 'computer-repair-shop' ); ?>',
                        list:     '<?php echo esc_html__( 'List', 'computer-repair-shop' ); ?>'
                    },
                    headerToolbar: {
                        left: 'prevYear,prev,next,nextYear today',
                        center: 'title',
                        right: 'dayGridMonth,timeGridWeek,timeGridDay,listWeek'
                    },
                    height: 'auto',
                    initialView: 'dayGridMonth',
                    initialDate: '<?php echo esc_html( wp_date( 'Y-m-d' ) ); ?>',
                    locale: '<?php echo esc_attr( $fullcalendar_locale ); ?>',
                    navLinks: true,
                    editable: false,
                    selectable: true,
                    nowIndicator: true,
                    dayMaxEvents: 10,
                    events: function(fetchInfo, successCallback, failureCallback) {
                        // Format dates to YYYY-MM-DD (strip timezone info)
                        var startDate = fetchInfo.startStr.split('T')[0];
                        var endDate = fetchInfo.endStr.split('T')[0];
                        
                        var requestData = {
                            action: 'wcrb_get_calendar_events',
                            date_field: wcrb_calendar_data.date_field,
                            filter: filterValue,
                            start: startDate,
                            end: endDate,
                            security: wcrb_calendar_data.nonce
                        };
                        
                        jQuery.ajax({
                            url: ajaxurl,
                            type: 'POST',
                            data: requestData,
                            dataType: 'json',
                            success: function(response) {
                                if (response && response.success) {
                                    successCallback(response.data);
                                } else {
                                    failureCallback(response && response.message ? response.message : 'Unknown error');
                                }
                            }
                        });
                    },
                    eventDidMount: function(info) {
                        // Add Bootstrap tooltip
                        if (info.event.extendedProps && info.event.extendedProps.tooltip) {
                            info.el.setAttribute('title', info.event.extendedProps.tooltip);
                            info.el.setAttribute('data-bs-toggle', 'tooltip');
                            info.el.setAttribute('data-bs-placement', 'top');
                            info.el.setAttribute('data-bs-html', 'true');
                            
                            // Initialize Bootstrap tooltip
                            if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
                                new bootstrap.Tooltip(info.el, {
                                    html: true,
                                    placement: 'top',
                                    sanitize: false
                                });
                            }
                        }
                        
                        // Add appointment styling classes
                        if (info.event.extendedProps && info.event.extendedProps.type === 'appointment') {
                            // Add appointment type class
                            if (info.event.extendedProps.appointment_type) {
                                const typeSlug = info.event.extendedProps.appointment_type.toLowerCase().replace(/\s+/g, '-');
                                info.el.classList.add('appointment-type-' + typeSlug);
                            }
                            
                            // Add appointment status class
                            if (info.event.extendedProps.status) {
                                const statusSlug = info.event.extendedProps.status.toLowerCase().replace(/\s+/g, '-');
                                info.el.classList.add('appointment-' + statusSlug);
                            }
                        }
                    },
                    eventClick: function(info) {
                        if (info.event.url) {
                            info.jsEvent.preventDefault();
                            window.open(info.event.url, "_blank");
                        }
                    },
                    eventContent: function(arg) {
                        // Custom event content
                        var title = document.createElement('div');
                        title.classList.add('fc-event-title');
                        title.innerText = arg.event.title || 'No title';
                        
                        var status = document.createElement('div');
                        status.classList.add('fc-event-status');
                        status.style.fontSize = '0.8em';
                        status.style.opacity = '0.8';
                        
                        if (arg.event.extendedProps && arg.event.extendedProps.status) {
                            status.innerText = arg.event.extendedProps.status;
                        }
                        
                        var arrayOfDomNodes = [title];
                        if (arg.event.extendedProps && arg.event.extendedProps.status) {
                            arrayOfDomNodes.push(status);
                        }
                        
                        return { domNodes: arrayOfDomNodes };
                    }
                });
                
                calendar.render();
                
                // Filter events
                var filterElement = document.getElementById('calendarFilter');
                if (filterElement) {
                    filterElement.addEventListener('change', function(e) {
                        filterValue = e.target.value;
                        calendar.refetchEvents();
                    });
                }
                
                // Initialize Bootstrap tooltips
                var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
                var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
                    return new bootstrap.Tooltip(tooltipTriggerEl);
                });
            });
        </script>
        <?php
    }

    function wcrb_get_calendar_events() {
        if ( ! defined('DOING_AJAX') || ! DOING_AJAX ) {
            wp_die( esc_html__( 'Invalid request', 'computer-repair-shop' ) );
        }
        
        if ( ! isset( $_POST['security'] ) || ! wp_verify_nonce( $_POST['security'], 'wcrb_calendar_nonce' ) ) {
            wp_send_json_error( array(
                'message'   => esc_html__( 'Security verification failed', 'computer-repair-shop' ),
                'debug'     => esc_html__( 'Nonce mismatch or missing', 'computer-repair-shop' )
            ));
        }
        
        $date_field = isset( $_POST['date_field'] ) ? sanitize_text_field( $_POST['date_field'] ) : 'pickup_date';
        $filter     = isset( $_POST['filter'] ) ? sanitize_text_field( $_POST['filter'] ) : 'all';
        $start_date = isset( $_POST['start'] ) ? sanitize_text_field( $_POST['start'] ) : '';
        $end_date   = isset( $_POST['end'] ) ? sanitize_text_field( $_POST['end'] ) : '';
        
        // Get current user
        $current_user = wp_get_current_user();
        $user_id      = $current_user->ID;
        $user_roles   = (array) $current_user->roles;
        
        $events = array();
        
        if ($filter !== 'appointments' || $filter === 'my_assignments') {
            $job_events = $this->get_jobs_and_estimates_events_backend($date_field, $filter, $start_date, $end_date, $user_id, $user_roles);
            $events = array_merge($events, $job_events);
        }
        
        if ($filter === 'all' || $filter === 'appointments' || $filter === 'my_assignments') {
            $appointment_events = $this->get_appointments_events_backend($date_field, $filter, $start_date, $end_date, $user_id, $user_roles);
            $events = array_merge($events, $appointment_events);
        }
        
        wp_send_json_success($events);
    }

    /**
     * Get jobs and estimates events for BACKEND calendar
     */
    private function get_jobs_and_estimates_events_backend($date_field, $filter, $start_date, $end_date, $user_id, $user_roles) {
        $events = array();
        
        // Build query args for jobs/estimates
        $args = array(
            'post_type'      => array('rep_jobs', 'rep_estimates'),
            'posts_per_page' => 200,
            'post_status'    => array('publish', 'pending', 'draft', 'private', 'future', 'auto-draft'),
            'orderby'        => 'ID',
            'order'          => 'DESC',
        );
        
        // Filter by post type
        if ($filter === 'jobs') {
            $args['post_type'] = 'rep_jobs';
        } elseif ($filter === 'estimates') {
            $args['post_type'] = 'rep_estimates';
        }
        
        $meta_query = array();
        
        // Handle meta field vs post_date differently
        if ( $date_field !== 'post_date' ) {
            // For meta fields: prepend underscore
            $meta_field = '_' . $date_field;
            
            // Ensure the field exists and is not empty (for non-draft posts)
            $meta_query[] = array(
                'relation' => 'OR',
                // Non-draft posts must have the meta field
                array(
                    'relation' => 'AND',
                    array(
                        'post_status' => array('publish', 'pending', 'private', 'future')
                    ),
                    array(
                        'key' => $meta_field,
                        'compare' => 'EXISTS'
                    ),
                    array(
                        'key' => $meta_field,
                        'value' => '',
                        'compare' => '!='
                    )
                ),
                // Draft posts: meta field is optional
                array(
                    'relation' => 'AND',
                    array(
                        'post_status' => 'draft'
                    )
                )
            );
            
            // Add date range if provided
            if ( ! empty( $start_date ) && ! empty( $end_date ) ) {
                $start_date_clean = wp_date( 'Y-m-d', strtotime( $start_date ) );
                $end_date_clean   = wp_date( 'Y-m-d', strtotime( $end_date ) );
                
                // Add date range to meta query for non-draft posts
                $meta_query[] = array(
                    'relation' => 'OR',
                    // Non-draft posts within date range
                    array(
                        'relation' => 'AND',
                        array(
                            'post_status' => array('publish', 'pending', 'private', 'future')
                        ),
                        array(
                            'key' => $meta_field,
                            'value' => array( $start_date_clean, $end_date_clean ),
                            'compare' => 'BETWEEN',
                            'type' => 'DATE'
                        )
                    ),
                    // Draft posts: include regardless of date range
                    array(
                        'relation' => 'AND',
                        array(
                            'post_status' => 'draft'
                        )
                    )
                );
            }
        } else {
            // For post_date: use date_query
            if ( ! empty( $start_date ) && ! empty( $end_date ) ) {
                $args['date_query'] = array(
                    array(
                        'column' => 'post_date',
                        'after' => $start_date,
                        'before' => $end_date,
                        'inclusive' => true,
                    )
                );
            }
        }
        
        // CRITICAL FIX: Handle "my_assignments" filter for jobs/estimates in backend
        if ($filter === 'my_assignments') {
            // Show jobs/estimates where user is assigned as technician (handles multiple technicians)
            $meta_query[] = $this->get_technician_meta_query($user_id);
        }
        // For technicians (when NOT using "my_assignments" filter)
        elseif (in_array('technician', $user_roles) && $filter !== 'my_assignments') {
            // Technicians should only see jobs/estimates assigned to them
            // UNLESS they're viewing "All Items" or other filters
            if ($filter === 'all' || $filter === 'jobs' || $filter === 'estimates') {
                $meta_query[] = $this->get_technician_meta_query($user_id);
            }
        }
        
        // Add meta query to args if we have any
        if (!empty($meta_query)) {
            if (count($meta_query) > 1) {
                $args['meta_query'] = array(
                    'relation' => 'AND',
                    $meta_query
                );
            } else {
                $args['meta_query'] = $meta_query[0];
            }
        }
        
        $query = new WP_Query($args);
        
        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                $post_id = get_the_ID();
                $post_type = get_post_type($post_id);
                $post_status = get_post_status($post_id);
                
                // Get the date
                if ($date_field === 'post_date') {
                    $event_date = get_the_date('Y-m-d');
                } else {
                    $meta_field = '_' . $date_field;
                    $event_date = get_post_meta($post_id, $meta_field, true);
                    
                    // Handle empty dates for draft posts
                    if (empty($event_date)) {
                        if ($post_status === 'draft') {
                            // Use modified date or current date for drafts
                            $event_date = get_the_modified_date('Y-m-d', $post_id);
                            if (empty($event_date)) {
                                $event_date = wcrb_local_today();
                            }
                        } else {
                            continue; // Skip non-draft posts without date
                        }
                    }
                    
                    // Format the date properly
                    $timestamp = strtotime($event_date);
                    if ($timestamp === false) {
                        continue;
                    }
                    $event_date = wp_date( 'Y-m-d', $timestamp );
                }
                
                // Use your existing prepare_calendar_event function (for backend)
                $event = $this->prepare_calendar_event($post_id, $post_type, $post_status, $event_date, $date_field, false);
                if ($event) {
                    $events[] = $event;
                }
            }
        }
        wp_reset_postdata();
        
        return $events;
    }

    /**
     * Get appointments for BACKEND calendar
     */
    private function get_appointments_events_backend($date_field, $filter, $start_date, $end_date, $user_id, $user_roles) {
        $events = array();
        
        // Only include appointments if appointment manager exists
        if (!class_exists('WC_CR_Appointments_Manager')) {
            return $events;
        }
        
        $appointment_manager = WC_CR_APPOINTMENTS_MANAGEMENT();
        
        // Build query args for appointments
        $args = array(
            'limit' => 200,
            'orderby' => 'appointment_datetime',
            'order' => 'ASC'
        );
        
        // Filter by date range if provided
        if (!empty($start_date) && !empty($end_date)) {
            $args['start_date'] = $start_date;
            $args['end_date'] = $end_date;
        }
        
        // Filter by appointment type if needed
        if ($filter === 'appointments') {
            // Get all appointment types
            $args['appointment_type'] = '';
        }
        
        // IMPORTANT: Appointments only support single technician
        
        // Handle "my_assignments" filter for appointments in backend
        if ($filter === 'my_assignments') {
            // For "my_assignments" filter, only show appointments where user is the technician
            $args['technician_id'] = $user_id;
        } 
        // For technicians (when NOT using "my_assignments" filter)
        elseif (in_array('technician', $user_roles) && $filter !== 'my_assignments') {
            // Technicians should only see appointments assigned to them
            if ($filter === 'all' || $filter === 'appointments') {
                $args['technician_id'] = $user_id;
            }
        }
        // For admins and store managers: when NOT using "my_assignments" filter, show all
        // When using "my_assignments" filter, it's handled above
        
        // Get appointments
        $appointments_data = $appointment_manager->get_appointments($args);
        $appointments = $appointments_data['appointments'];
        
        foreach ($appointments as $appointment) {
            $event = $this->prepare_appointment_event_backend($appointment);
            if ($event) {
                $events[] = $event;
            }
        }
        
        return $events;
    }

    /**
     * Prepare appointment event for BACKEND calendar
     */
    private function prepare_appointment_event_backend($appointment) {
        if (!class_exists('WC_CR_Appointments_Manager')) {
            return null;
        }
        
        $appointment_manager = WC_CR_APPOINTMENTS_MANAGEMENT();
        $appointment_types = $appointment_manager->get_appointment_types();
        $appointment_statuses = $appointment_manager->get_appointment_statuses();
        $appointment_colors = $appointment_manager->get_appointment_type_colors();
        
        // Get appointment type color
        $appointment_type = $appointment->appointment_type;
        $color_hex = isset($appointment_colors[$appointment_type]) ? $appointment_colors[$appointment_type] : '#3498db';
        
        // Format date and time
        $start_datetime = $appointment->appointment_datetime;
        if (empty($start_datetime) && !empty($appointment->appointment_date) && !empty($appointment->appointment_time)) {
            $time_start = explode(' - ', $appointment->appointment_time)[0];
            $start_datetime = $appointment->appointment_date . ' ' . $time_start;
        }
        
        if (empty($start_datetime)) {
            return null;
        }
        
        // Calculate end time
        $duration = $appointment->duration_minutes ?: 60;
        $end_datetime = wp_date( 'Y-m-d H:i:s', strtotime( $start_datetime ) + ( $duration * 60 ) );
        
        // Build title (backend can show more info)
        $title = sprintf(
            /* translators: 1: appointment number, 2: customer name */ esc_html__('Appointment #%1$s - %2$s', 'computer-repair-shop'),
            $appointment->appointment_number,
            $appointment->customer_name
        );
        
        // Get status text
        $status_text = isset($appointment_statuses[$appointment->status]) ? 
            $appointment_statuses[$appointment->status] : 
            ucfirst($appointment->status);
        
        // Get appointment type text
        $type_text = isset($appointment_types[$appointment_type]) ? 
            $appointment_types[$appointment_type] : 
            ucfirst($appointment_type);
        
        // Build comprehensive tooltip for backend
        $tooltip_parts = [];
        
        // Add appointment number
        $tooltip_parts[] = sprintf(
            /* translators: %s: appointment number */ esc_html__('Appointment: #%s', 'computer-repair-shop'),
            $appointment->appointment_number
        );
        
        // Add customer
        if (!empty($appointment->customer_name)) {
            $tooltip_parts[] = sprintf(
                /* translators: %s: customer name */ esc_html__('Customer: %s', 'computer-repair-shop'),
                $appointment->customer_name
            );
        }
        
        // Add type
        $tooltip_parts[] = sprintf(
            /* translators: %s: appointment type */ esc_html__('Type: %s', 'computer-repair-shop'),
            $type_text
        );
        
        // Add status
        $tooltip_parts[] = sprintf(
            /* translators: %s: appointment status */ esc_html__('Status: %s', 'computer-repair-shop'),
            $status_text
        );
        
        // Add time if available
        if ($appointment->appointment_time) {
            $tooltip_parts[] = sprintf(
                /* translators: %s: appointment time */ esc_html__('Time: %s', 'computer-repair-shop'),
                $appointment->appointment_time
            );
        }
        
        // Add technician if available
        if ($appointment->technician_name) {
            $tooltip_parts[] = sprintf(
                /* translators: %s: technician name */ esc_html__('Technician: %s', 'computer-repair-shop'),
                $appointment->technician_name
            );
        }
        
        // Add job if linked
        if ($appointment->job_title) {
            $tooltip_parts[] = sprintf(
                /* translators: %s: job title */ esc_html__('Job: %s', 'computer-repair-shop'),
                $appointment->job_title
            );
        }
        
        // Add notes if available (backend only)
        if (!empty($appointment->notes)) {
            $short_notes = substr($appointment->notes, 0, 50);
            if (strlen($appointment->notes) > 50) {
                $short_notes .= '...';
            }
            $tooltip_parts[] = sprintf(
                /* translators: %s: appointment notes */ esc_html__('Notes: %s', 'computer-repair-shop'),
                $short_notes
            );
        }
        
        $tooltip = implode(' | ', $tooltip_parts);
        
        // Get status class for appointments
        $status_class = $this->get_appointment_status_class($appointment->status);
        
        // URL for backend - link to appointment details page
        $_myaccount_page = get_option('wc_rb_my_account_page_id');
        $theurl = get_permalink($_myaccount_page);
        $theurl = add_query_arg(array('screen' => 'appointments', 'appointment_id' => $appointment->appointment_id), $theurl);
        $url = $theurl;
        
        return array(
            'id' => 'appointment-' . $appointment->appointment_id,
            'title' => $title,
            'start' => $start_datetime,
            'end' => $end_datetime,
            'allDay' => false,
            'url' => $url,
            'backgroundColor' => $color_hex,
            'borderColor' => $color_hex,
            'textColor' => '#ffffff',
            'classNames' => array(
                'appointment-event', 
                $status_class,
                'appointment-type-' . sanitize_title($appointment_type)
            ),
            'extendedProps' => array(
                'type' => 'appointment',
                'type_label' => esc_html__('Appointment', 'computer-repair-shop'),
                'status' => $status_text,
                'appointment_type' => $type_text,
                'tooltip' => $tooltip,
                'customer' => $appointment->customer_name,
                'technician' => $appointment->technician_name,
                'appointment_id' => $appointment->appointment_id,
                'appointment_number' => $appointment->appointment_number,
                'job_id' => $appointment->job_id,
                'date_field' => 'appointment_datetime'
            )
        );
    }

    /**
     * Get appointment status CSS class
     */
    private function get_appointment_status_class($status) {
        $status_classes = array(
            'scheduled' => 'appointment-scheduled',
            'confirmed' => 'appointment-confirmed',
            'in_progress' => 'appointment-in-progress',
            'completed' => 'appointment-completed',
            'cancelled' => 'appointment-cancelled',
            'no_show' => 'appointment-no-show',
            'rescheduled' => 'appointment-rescheduled'
        );
        
        return isset($status_classes[$status]) ? $status_classes[$status] : 'appointment-scheduled';
    }
    
    private function get_event_color_class($status, $type) {
        // Clean the status for matching
        $status_clean = strtolower(trim($status));
        $status_clean = preg_replace('/[^a-zA-Z0-9]/', '', $status_clean);
        
        // Define colors for default job statuses only
        $job_colors = array(
            // Exact matches from your $order_status array
            'new' => 'status-new',               // "New Order"
            'neworder' => 'status-new',          // Alternative
            'quote' => 'status-quote',           // "Quote"
            'inprocess' => 'status-inprocess',   // "In Process"
            'inservice' => 'status-inprocess',   // "In Service" → In Process
            'readycomplete' => 'status-ready',   // "Ready/Complete" → Ready
            'delivered' => 'status-delivered',   // "Delivered"
            'cancelled' => 'status-cancelled',   // "Cancelled"
        );
        
        // Return colors based on type
        if ($type === 'job') {
            // Check for exact match
            if (isset($job_colors[$status_clean])) {
                return $job_colors[$status_clean];
            }
            
            // Also check for partial matches
            foreach ($job_colors as $key => $color) {
                if (strpos($status_clean, $key) !== false) {
                    return $color;
                }
            }
            
            // Default job color (blue)
            return 'bg-primary';
        } else {
            // Estimates always yellow
            return 'bg-warning';
        }
    }

    // Add AJAX handler for frontend calendar
    function wcrb_frontend_calendar_no_priv() {
        wp_send_json_error(array(
            'message' => 'You must be logged in to view the calendar.'
        ));
    }

    private function prepare_calendar_event( $post_id, $post_type, $post_status, $event_date, $date_field, $is_frontend = false ) {
        // Get job/estimate number
        $case_number = get_post_meta( $post_id, '_case_number', true );
        $customer_id = get_post_meta( $post_id, '_customer', true );
        
        $customer_name = esc_html__( 'Unknown', 'computer-repair-shop' );
        if ($customer_id) {
            $user = get_user_by('id', $customer_id);
            if ($user) {
                $customer_name = trim( $user->first_name . ' ' . $user->last_name );
                if ( empty( $customer_name ) ) {
                    $customer_name = $user->display_name;
                }
                $customer_name = esc_html( $customer_name );
            }
        }
        
        // Get status with proper mapping
        $status = get_post_meta($post_id, '_wc_order_status_label', true);
        if (empty($status)) {
            $status = ($post_type === 'rep_estimates') ? 
                esc_html__('Estimate', 'computer-repair-shop') : 
                esc_html__('Job', 'computer-repair-shop');
        } else {
            // Map to your default statuses if needed
            $status_lower = strtolower($status);
            $status_mapping = array(
                'new order' => esc_html__('New Order', 'computer-repair-shop'),
                'quote' => esc_html__('Quote', 'computer-repair-shop'),
                'cancelled' => esc_html__('Cancelled', 'computer-repair-shop'),
                'in process' => esc_html__('In Process', 'computer-repair-shop'),
                'in service' => esc_html__('In Service', 'computer-repair-shop'),
                'ready/complete' => esc_html__('Ready/Complete', 'computer-repair-shop'),
                'delivered' => esc_html__('Delivered', 'computer-repair-shop')
            );
            
            // Use mapped status if exists, otherwise use original
            if (isset($status_mapping[$status_lower])) {
                $status = $status_mapping[$status_lower];
            } else {
                $status = esc_html($status);
            }
        }
        
        // Build title with formatted job number for jobs
        if ($post_type === 'rep_estimates') {
            // Keep estimate number as post ID
            $title = sprintf(
                /* translators: 1: estimate ID, 2: customer name */ esc_html__('Estimate #%1$d - %2$s', 'computer-repair-shop'),
                $post_id,
                $customer_name
            );
        } else {
            // Use formatted job number for jobs
            $jobs_manager = WCRB_JOBS_MANAGER::getInstance();
            $job_data = $jobs_manager->get_job_display_data($post_id);
            $formatted_job_number = (!empty($job_data['formatted_job_number'])) ? 
                '#' . $job_data['formatted_job_number'] : 
                '#' . $post_id;
            
            $title = sprintf(
                /* translators: 1: job number, 2: customer name */ esc_html__('Job %1$s - %2$s', 'computer-repair-shop'),
                $formatted_job_number,
                $customer_name
            );
        }
        
        // Get color class
        $color_class = $this->get_event_color_class($status, ($post_type === 'rep_estimates' ? 'estimate' : 'job'));
        
        // Determine URL based on frontend or backend
        $url = admin_url('post.php?post=' . $post_id . '&action=edit');
        
        // Build tooltip with translations
        $tooltip_parts = [];
        
        // Add case number
        if ($case_number) {
            $tooltip_parts[] = sprintf(
                /* translators: %s: case number */ esc_html__('Case: %s', 'computer-repair-shop'),
                esc_html($case_number)
            );
        } else {
            $tooltip_parts[] = esc_html__('Case: N/A', 'computer-repair-shop');
        }
        
        // Add customer
        $tooltip_parts[] = sprintf(
            /* translators: %s: customer name */ esc_html__('Customer: %s', 'computer-repair-shop'),
            $customer_name
        );
        
        // Add status
        $tooltip_parts[] = sprintf(
            /* translators: %s: appointment status */ esc_html__('Status: %s', 'computer-repair-shop'),
            $status
        );
        
        // Add date field info
        if ($date_field === 'post_date') {
            $tooltip_parts[] = esc_html__('Date Field: Creation Date', 'computer-repair-shop');
        } else {
            $date_field_label = '';
            switch ($date_field) {
                case 'pickup_date':
                    $date_field_label = wcrb_get_label('pickup_date', 'none');
                    break;
                case 'delivery_date':
                    $date_field_label = wcrb_get_label('delivery_date', 'none');
                    break;
                case 'next_service_date':
                    $date_field_label = wcrb_get_label('nextservice_date', 'none');
                    break;
                default:
                    $date_field_label = ucfirst(str_replace('_', ' ', $date_field));
            }
            $tooltip_parts[] = sprintf(
                /* translators: %s: date field label */ esc_html__('Date Field: %s', 'computer-repair-shop'),
                $date_field_label
            );
        }
        $tooltip = implode(' | ', $tooltip_parts);
        
        return array(
            'id' => $post_id,
            'title' => $title,
            'start' => $event_date,
            'url' => $url,
            'classNames' => array(
                $color_class, 
                ($post_type === 'rep_estimates') ? 'estimate-event' : 'job-event'
            ),
            'extendedProps' => array(
                'type' => ($post_type === 'rep_estimates') ? 'estimate' : 'job',
                'type_label' => ($post_type === 'rep_estimates') ? 
                    esc_html__('Estimate', 'computer-repair-shop') : 
                    esc_html__('Job', 'computer-repair-shop'),
                'status' => $status,
                'tooltip' => $tooltip,
                'case_number' => $case_number ? esc_html($case_number) : 'N/A',
                'customer' => $customer_name,
                'post_status' => $post_status,
                'date_field' => $date_field,
                'formatted_id' => ($post_type === 'rep_estimates') ? 
                    '#' . $post_id : 
                    ($formatted_job_number ?? '#' . $post_id)
            )
        );
    }

    function wcrb_get_frontend_calendar_events() {
        if (!is_user_logged_in()) {
            wp_send_json_error(array(
                'message' => 'Authentication required.'
            ));
        }
        
        if (!isset($_POST['security']) || !wp_verify_nonce($_POST['security'], 'wcrb_frontend_calendar_nonce')) {
            wp_send_json_error(array(
                'message' => 'Security verification failed.'
            ));
        }
        
        $date_field = isset($_POST['date_field']) ? sanitize_text_field($_POST['date_field']) : 'pickup_date';
        $filter     = isset($_POST['filter']) ? sanitize_text_field($_POST['filter']) : 'all';
        $start_date = isset($_POST['start']) ? sanitize_text_field($_POST['start']) : '';
        $end_date   = isset($_POST['end']) ? sanitize_text_field($_POST['end']) : '';
        
        $current_user = wp_get_current_user();
        $user_id      = $current_user->ID;
        $user_roles   = (array) $current_user->roles;

        // Calendar is a staff-only screen; deny everyone else (e.g. subscribers).
        if ( ! array_intersect( $user_roles, array( 'administrator', 'store_manager', 'technician' ) ) ) {
            wp_send_json_error( array(
                'message' => esc_html__( 'You do not have sufficient permissions to access this page.', 'computer-repair-shop' ),
            ) );
        }
        
        $events = array();
        
        if ($filter !== 'appointments' || $filter === 'my_assignments') {
            $job_events = $this->get_jobs_and_estimates_events_frontend($date_field, $filter, $start_date, $end_date, $user_id, $user_roles);
            $events = array_merge($events, $job_events);
        }
        
        if ($filter === 'all' || $filter === 'appointments' || $filter === 'my_assignments') {
            $appointment_events = $this->get_appointments_events_frontend($date_field, $filter, $start_date, $end_date, $user_id, $user_roles);
            $events = array_merge($events, $appointment_events);
        }
        wp_send_json_success($events);
    }

    /**
     * Get jobs and estimates events for frontend calendar - FIXED for multiple technicians
     */
    private function get_jobs_and_estimates_events_frontend($date_field, $filter, $start_date, $end_date, $user_id, $user_roles) {
        $events = array();
        
        $args = array(
            'post_type'      => array('rep_jobs', 'rep_estimates'),
            'posts_per_page' => 200,
            'post_status'    => array('publish', 'pending', 'draft', 'private', 'future', 'auto-draft'),
            'orderby'        => 'ID',
            'order'          => 'DESC',
        );
        
        if ($filter === 'jobs') {
            $args['post_type'] = 'rep_jobs';
        } elseif ($filter === 'estimates') {
            $args['post_type'] = 'rep_estimates';
        }
        
        if (in_array('customer', $user_roles)) {
            $args['author'] = $user_id;
        }
        
        $meta_query = array();
        
        if ($date_field !== 'post_date') {
            $meta_field = '_' . $date_field;
            
            $meta_query[] = array(
                'relation' => 'OR',
                array(
                    'relation' => 'AND',
                    array(
                        'post_status' => array('publish', 'pending', 'private', 'future')
                    ),
                    array(
                        'key' => $meta_field,
                        'compare' => 'EXISTS'
                    ),
                    array(
                        'key' => $meta_field,
                        'value' => '',
                        'compare' => '!='
                    )
                ),
                array(
                    'relation' => 'AND',
                    array(
                        'post_status' => 'draft'
                    )
                )
            );
            
            // Add date range if provided
            if (!empty($start_date) && !empty($end_date)) {
                $start_date_clean = wp_date( 'Y-m-d', strtotime( $start_date ) );
                $end_date_clean   = wp_date( 'Y-m-d', strtotime( $end_date ) );
                
                $meta_query[] = array(
                    'relation' => 'OR',
                    array(
                        'relation' => 'AND',
                        array(
                            'post_status' => array('publish', 'pending', 'private', 'future')
                        ),
                        array(
                            'key' => $meta_field,
                            'value' => array($start_date_clean, $end_date_clean),
                            'compare' => 'BETWEEN',
                            'type' => 'DATE'
                        )
                    ),
                    array(
                        'relation' => 'AND',
                        array(
                            'post_status' => 'draft'
                        )
                    )
                );
            }
        } else {
            if (!empty($start_date) && !empty($end_date)) {
                $args['date_query'] = array(
                    array(
                        'column' => 'post_date',
                        'after' => $start_date,
                        'before' => $end_date,
                        'inclusive' => true,
                    )
                );
            }
        }
        if ($filter === 'my_assignments') {
            $meta_query[] = $this->get_technician_meta_query($user_id);
        }
        elseif (in_array('technician', $user_roles) && $filter !== 'my_assignments') {
            if ($filter === 'all' || $filter === 'jobs' || $filter === 'estimates') {
                $meta_query[] = $this->get_technician_meta_query($user_id);
            }
        }
        
        if (!empty($meta_query)) {
            if (count($meta_query) > 1) {
                $args['meta_query'] = array(
                    'relation' => 'AND',
                    $meta_query
                );
            } else {
                $args['meta_query'] = $meta_query[0];
            }
        }
        
        $query = new WP_Query($args);
        
        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                $post_id = get_the_ID();
                $post_type = get_post_type($post_id);
                $post_status = get_post_status($post_id);
                
                // Get the date
                if ($date_field === 'post_date') {
                    $event_date = get_the_date('Y-m-d');
                } else {
                    $meta_field = '_' . $date_field;
                    $event_date = get_post_meta($post_id, $meta_field, true);
                    
                    // Handle empty dates for draft posts
                    if (empty($event_date)) {
                        if ($post_status === 'draft') {
                            // Use modified date or current date for drafts
                            $event_date = get_the_modified_date('Y-m-d', $post_id);
                            if (empty($event_date)) {
                                $event_date = wcrb_local_today();
                            }
                        } else {
                            continue; // Skip non-draft posts without date
                        }
                    }
                    
                    // Format the date properly
                    $timestamp = strtotime($event_date);
                    if ($timestamp === false) {
                        continue;
                    }
                    $event_date = wp_date( 'Y-m-d', $timestamp );
                }
                
                // Use your existing prepare_calendar_event function with frontend flag
                $event = $this->prepare_calendar_event(
                    $post_id, 
                    $post_type, 
                    $post_status, 
                    $event_date, 
                    $date_field,
                    true // is_frontend = true
                );
                if ($event) {
                    $events[] = $event;
                }
            }
        }
        wp_reset_postdata();
        
        return $events;
    }

    /**
     * Get meta query for technician filtering (handles multiple technicians)
     * This handles both single technician IDs and multiple technician IDs
     */
    private function get_technician_meta_query($user_id) {
        return array(
            'relation' => 'OR',
            // Case 1: Exact match (single technician)
            array(
                'key' => '_technician',
                'value' => $user_id,
                'compare' => '=',
                'type' => 'NUMERIC'
            ),
            // Case 2: Contains user ID in comma-separated string (multiple technicians)
            array(
                'key' => '_technician',
                'value' => ',' . $user_id . ',',
                'compare' => 'LIKE'
            ),
            // Case 3: Starts with user ID (e.g., "123,456")
            array(
                'key' => '_technician',
                'value' => $user_id . ',',
                'compare' => 'LIKE'
            ),
            // Case 4: Ends with user ID (e.g., "456,123")
            array(
                'key' => '_technician',
                'value' => ',' . $user_id,
                'compare' => 'LIKE'
            ),
            // Case 5: User ID alone as string
            array(
                'key' => '_technician',
                'value' => '"' . $user_id . '"',
                'compare' => 'LIKE'
            ),
            // Case 6: Serialized array (if stored as serialized array)
            array(
                'key' => '_technician',
                'value' => 'i:' . $user_id . ';',
                'compare' => 'LIKE'
            )
        );
    }

    /**
     * Get appointments for frontend calendar - FIXED VERSION (single technician only)
     */
    private function get_appointments_events_frontend($date_field, $filter, $start_date, $end_date, $user_id, $user_roles) {
        $events = array();
        
        // Only include appointments if appointment manager exists
        if (!class_exists('WC_CR_Appointments_Manager')) {
            return $events;
        }
        
        $appointment_manager = WC_CR_APPOINTMENTS_MANAGEMENT();
        
        // Build query args for appointments
        $args = array(
            'limit' => 200,
            'orderby' => 'appointment_datetime',
            'order' => 'ASC'
        );
        
        // Filter by date range if provided
        if (!empty($start_date) && !empty($end_date)) {
            $args['start_date'] = $start_date;
            $args['end_date'] = $end_date;
        }
        
        // Filter by appointment type if needed
        if ($filter === 'appointments') {
            // Get all appointment types
            $args['appointment_type'] = '';
        }
        
        // IMPORTANT: Appointments only support single technician
        // So we use exact match for technician_id
        
        // Handle "my_assignments" filter for appointments
        if ($filter === 'my_assignments') {
            // For "my_assignments" filter, only show appointments where user is the technician
            // Appointments only have single technician, so exact match
            $args['technician_id'] = $user_id;
        } 
        // For technicians (when NOT using "my_assignments" filter)
        elseif (in_array('technician', $user_roles) && $filter !== 'my_assignments') {
            // Technicians should only see appointments assigned to them
            // Appointments only have single technician, so exact match
            if ($filter === 'all' || $filter === 'appointments') {
                $args['technician_id'] = $user_id;
            }
        }
        // For customers: only show their own appointments
        elseif (in_array('customer', $user_roles)) {
            $args['customer_id'] = $user_id;
        }
        // For admins and store managers: when NOT using "my_assignments" filter, show all
        // When using "my_assignments" filter, it's handled above
        
        // Get appointments
        $appointments_data = $appointment_manager->get_appointments($args);
        $appointments = $appointments_data['appointments'];
        
        foreach ($appointments as $appointment) {
            $event = $this->prepare_appointment_event_frontend($appointment);
            if ($event) {
                $events[] = $event;
            }
        }
        
        return $events;
    }

    /**
     * Prepare appointment event for frontend calendar - FIXED VERSION
     */
    private function prepare_appointment_event_frontend($appointment) {
        if (!class_exists('WC_CR_Appointments_Manager')) {
            return null;
        }
        
        $appointment_manager = WC_CR_APPOINTMENTS_MANAGEMENT();
        $appointment_types = $appointment_manager->get_appointment_types();
        $appointment_statuses = $appointment_manager->get_appointment_statuses();
        $appointment_colors = $appointment_manager->get_appointment_type_colors();
        
        // Get appointment type color
        $appointment_type = $appointment->appointment_type;
        $color_hex = isset($appointment_colors[$appointment_type]) ? $appointment_colors[$appointment_type] : '#3498db';
        
        // Format date and time
        $start_datetime = $appointment->appointment_datetime;
        if (empty($start_datetime) && !empty($appointment->appointment_date) && !empty($appointment->appointment_time)) {
            $time_start = explode(' - ', $appointment->appointment_time)[0];
            $start_datetime = $appointment->appointment_date . ' ' . $time_start;
        }
        
        if (empty($start_datetime)) {
            return null;
        }
        
        // Calculate end time
        $duration = $appointment->duration_minutes ?: 60;
        $end_datetime = wp_date( 'Y-m-d H:i:s', strtotime( $start_datetime ) + ( $duration * 60 ) );
        
        // Build title
        $title = sprintf(
            /* translators: %s: appointment number */ esc_html__('Appointment #%s', 'computer-repair-shop'),
            $appointment->appointment_number
        );
        
        // Get status text
        $status_text = isset($appointment_statuses[$appointment->status]) ? 
            $appointment_statuses[$appointment->status] : 
            ucfirst($appointment->status);
        
        // Get appointment type text
        $type_text = isset($appointment_types[$appointment_type]) ? 
            $appointment_types[$appointment_type] : 
            ucfirst($appointment_type);
        
        // Build comprehensive tooltip (like jobs/estimates)
        $tooltip_parts = [];
        
        // Add appointment number
        $tooltip_parts[] = sprintf(
            /* translators: %s: appointment number */ esc_html__('Appointment: #%s', 'computer-repair-shop'),
            $appointment->appointment_number
        );
        
        // Add customer
        if (!empty($appointment->customer_name)) {
            $tooltip_parts[] = sprintf(
                /* translators: %s: customer name */ esc_html__('Customer: %s', 'computer-repair-shop'),
                $appointment->customer_name
            );
        }
        
        // Add type
        $tooltip_parts[] = sprintf(
            /* translators: %s: appointment type */ esc_html__('Type: %s', 'computer-repair-shop'),
            $type_text
        );
        
        // Add status
        $tooltip_parts[] = sprintf(
            /* translators: %s: appointment status */ esc_html__('Status: %s', 'computer-repair-shop'),
            $status_text
        );
        
        // Add time if available
        if ($appointment->appointment_time) {
            $tooltip_parts[] = sprintf(
                /* translators: %s: appointment time */ esc_html__('Time: %s', 'computer-repair-shop'),
                $appointment->appointment_time
            );
        }
        
        // Add technician if available
        if ($appointment->technician_name) {
            $tooltip_parts[] = sprintf(
                /* translators: %s: technician name */ esc_html__('Technician: %s', 'computer-repair-shop'),
                $appointment->technician_name
            );
        }
        
        // Add job if linked
        if ($appointment->job_title) {
            $tooltip_parts[] = sprintf(
                /* translators: %s: job title */ esc_html__('Job: %s', 'computer-repair-shop'),
                $appointment->job_title
            );
        }
        
        $tooltip = implode(' | ', $tooltip_parts);
        
        // Get status class for appointments
        $status_class = $this->get_appointment_status_class($appointment->status);
        
        // URL for frontend - link to my-account page with appointment details
        $_myaccount_page = get_option('wc_rb_my_account_page_id');
        $theurl = get_permalink($_myaccount_page);
        $theurl = add_query_arg(array('screen' => 'appointments', 'appointment_id' => $appointment->appointment_id), $theurl);
        $url = $theurl;
        
        // Format date for all-day events if needed
        $event_date = wp_date( 'Y-m-d', strtotime( $start_datetime ) );
        
        // For appointments, we need both start and end times for proper calendar display
        return array(
            'id' => 'appointment-' . $appointment->appointment_id,
            'title' => $title,
            'start' => $start_datetime,
            'end' => $end_datetime,
            'allDay' => false, // Appointments have specific times
            'url' => $url,
            'backgroundColor' => $color_hex,
            'borderColor' => $color_hex,
            'textColor' => '#ffffff', // White text for better contrast
            'classNames' => array(
                'appointment-event', 
                $status_class,
                'appointment-type-' . sanitize_title($appointment_type)
            ),
            'extendedProps' => array(
                'type' => 'appointment',
                'type_label' => esc_html__('Appointment', 'computer-repair-shop'),
                'status' => $status_text,
                'appointment_type' => $type_text,
                'tooltip' => $tooltip,
                'customer' => $appointment->customer_name,
                'technician' => $appointment->technician_name,
                'appointment_id' => $appointment->appointment_id,
                'appointment_number' => $appointment->appointment_number,
                'job_id' => $appointment->job_id,
                'date_field' => 'appointment_datetime' // For consistency
            )
        );
    }
   
}