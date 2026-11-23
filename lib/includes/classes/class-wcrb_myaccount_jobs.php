<?php
/**
 * Plugin Name: WCRB Blank Dashboard
 */

defined( 'ABSPATH' ) || exit;

class WCRB_DASHBOARD_JOBS {
    private static $instance = null;

    public $_user_role = '';
    public $_user_id = 0;
    public $_allowedHTML = array();
    public $_date_format = '';

    public static function getInstance() {
        if ( self::$instance === null ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct() {
        $this->init_hooks();
    }

    private function init_hooks() {
        add_action( 'init', [ $this, 'init_properties' ] );
        add_action( 'init', array( $this, 'handle_export_requests' ) );
        //add_action( 'wp_ajax_wcrb_update_job_status', [ $this, 'wcrb_update_job_status' ] );
    }

    public function init_properties() {
        $current_user = wp_get_current_user();
        $this->_user_role = $current_user->roles[0] ?? 'guest';
        $this->_user_id = $current_user->ID;
        $this->_allowedHTML = function_exists( 'wc_return_allowed_tags' ) ? wc_return_allowed_tags() : array();
        $this->_date_format = get_option( 'date_format' );
    }

    function list_jobs_card_view( $arguments = array() ) {
        if ( ! is_user_logged_in() ) {
            return array(
                'rows' => esc_html__( 'You are not logged in.', 'computer-repair-shop' ),
                'pagination' => ''
            );
        }

        $_mainpage = get_queried_object_id();
        $WCRB_DASHBOARD = WCRB_MYACCOUNT_DASHBOARD::getInstance();

        $loadAllJobs = 'NO';

        //hi
        if ( 'customer' === $this->_user_role ) {
            $user_role_string = '_customer';
        } elseif ( 'technician' === $this->_user_role ) {
            $user_role_string = '_technician';
        } elseif ( 'administrator' === $this->_user_role || 'store_manager' === $this->_user_role ) {
            $user_role_string = '_technician';
            $loadAllJobs = 'YES';
        } else {
            $user_role_string = '_customer';
        }

        if ( $user_role_string == '_technician' ) {
            // Check if _technician stores arrays or single values
            $meta_query_b = array(
                'relation' => 'OR',
                // For single technician IDs
                array(
                    'key' 		=> '_technician',
                    'value'    	=> $this->_user_id,
                    'compare' 	=> 'IN',
                    'type'    	=> 'NUMERIC',  
                ),
                // For serialized arrays
                array(
                    'key' 		=> '_technician',
                    'value'    	=> $this->_user_id,
                    'compare' 	=> 'REGEXP',  // More reliable than LIKE for arrays
                    'type'    	=> 'CHAR',  
                )
            );
        } else {
            $meta_query_b = array(
                'key'     => $user_role_string,
                'value'   => $this->_user_id,
                'compare' => '=',
            );
        }
        
        $meta_query_b = ( $loadAllJobs == 'YES' ) ? array() : $meta_query_b;

        // Pagination setup
        $jobs_per_page = 12; // More cards per page since they take less space
        $current_page = isset( $_GET['jobs_page'] ) ? max( 1, intval( $_GET['jobs_page'] ) ) : 1;
        $offset = ( $current_page - 1 ) * $jobs_per_page;

        // Initialize meta query array
        $meta_query_arr = array();

        // Only add user role filter if not loading all jobs
        if ( $loadAllJobs != 'YES' ) {
            $meta_query_arr[] = $meta_query_b;
        }

        // Apply all the same filters as list_jobs()
        // Filter: Job Status
        if ( isset( $_GET["job_status"] ) && ! empty( $_GET["job_status"] ) && $_GET["job_status"] != 'all' ) {
            $meta_query_arr[] = array(
                'key'     => '_wc_order_status',
                'value'   => sanitize_text_field( $_GET['job_status'] ),
                'compare' => '=',
            );
        }

        // Filter: Store
        if ( isset( $_GET["wc_store"] ) && ! empty( $_GET["wc_store"] ) && $_GET["wc_store"] != 'all' ) {
            $meta_query_arr[] = array(
                'key'     => '_store_id',
                'value'   => sanitize_text_field( $_GET['wc_store'] ),
                'compare' => '=',
            );
        }

        // Filter: Payment Status
        if ( isset( $_GET["wc_payment_status"] ) && ! empty( $_GET["wc_payment_status"] ) && $_GET["wc_payment_status"] != 'all' ) {
            $meta_query_arr[] = array(
                'key'     => '_wc_payment_status',
                'value'   => sanitize_text_field( $_GET['wc_payment_status'] ),
                'compare' => '=',
            );
        }

        // Filter: Customer
        if ( isset( $_GET["job_customer"] ) && ! empty( $_GET["job_customer"] ) && $_GET["job_customer"] != 'all' ) {
            $meta_query_arr[] = array(
                'key'     => '_customer',
                'value'   => intval( $_GET['job_customer'] ),
                'compare' => '=',
            );
        }

        // Filter: Priority
        if ( isset( $_GET["wc_job_priority"] ) && ! empty( $_GET["wc_job_priority"] ) && $_GET["wc_job_priority"] != 'all' ) {
            $meta_query_arr[] = array(
                'key'     => '_wc_job_priority',
                'value'   => sanitize_text_field( $_GET['wc_job_priority'] ),
                'compare' => '=',
            );
        }

        // Filter: Technician
        if ( isset( $_GET["job_technician"] ) && ! empty( $_GET["job_technician"] ) && $_GET["job_technician"] != 'all' ) {
            $meta_query_arr[] = array(
                'key'     => '_technician',
                'value'   => intval( $_GET['job_technician'] ),
                'compare' => '=',
            );
        }

        // Filter: Device Post ID
        if ( isset( $_GET["device_post_id"] ) && ! empty( $_GET["device_post_id"] ) && $_GET["device_post_id"] != 'All' ) {
            $device_post_id = sanitize_text_field( $_GET['device_post_id'] );
            $meta_query_arr[] = array(
                'key'     => '_wc_device_data',
                'value'   => '"device_post_id";s:' . strlen($device_post_id) . ':"' . $device_post_id . '"',
                'compare' => 'LIKE',
            );
        }

        // Global Search Functionality
        if ( isset( $_GET['searchinput'] ) && ! empty( $_GET['searchinput'] ) ) {
            $search_term = sanitize_text_field( $_GET['searchinput'] );
            
            $search_meta_query = array(
                'relation' => 'OR',
                array(
                    'key' => '_case_number',
                    'value' => $search_term,
                    'compare' => 'LIKE'
                ),
                array(
                    'key' => '_wc_device_data',
                    'value' => sprintf( ':"%s";', $search_term ),
                    'compare' => 'RLIKE',
                    'type'    => 'CHAR',
                ),
                array(
                    'key' => '_case_detail',
                    'value' => $search_term,
                    'compare' => 'LIKE'
                ),
                array(
                    'key' => '_wc_order_note',
                    'value' => $search_term,
                    'compare' => 'LIKE'
                ),
                array(
                    'key' => '_wc_job_priority',
                    'value' => $search_term,
                    'compare' => 'LIKE'
                ),
                array(
                    'key' => '_customer_label',
                    'value' => $search_term,
                    'compare' => 'LIKE'
                ),
                array(
                    'key' => '_wc_order_status_label',
                    'value' => $search_term,
                    'compare' => 'LIKE'
                ),
                array(
                    'key' => '_wc_payment_status_label',
                    'value' => $search_term,
                    'compare' => 'LIKE'
                ),
                array(
                    'key' => '_wcrb_job_id',
                    'value' => ltrim( $search_term, '0' ),
                    'compare' => 'LIKE'
                ),
                array(
                    'key' => '_order_id',
                    'value' => $search_term,
                    'compare' => 'LIKE'
                ),
            );
            
            if ( $this->is_date_like( $search_term ) ) {
                $search_meta_query[] = array(
                    'key' => '_pickup_date',
                    'value' => $search_term,
                    'compare' => 'LIKE'
                );
                $search_meta_query[] = array(
                    'key' => '_next_service_date',
                    'value' => $search_term,
                    'compare' => 'LIKE'
                );
                $search_meta_query[] = array(
                    'key' => '_delivery_date',
                    'value' => $search_term,
                    'compare' => 'LIKE'
                );
            }
            
            if ( ! empty( $meta_query_arr ) ) {
                $meta_query_arr = array(
                    'relation' => 'AND',
                    $meta_query_arr,
                    $search_meta_query
                );
            } else {
                $meta_query_arr = $search_meta_query;
            }
        }

        // WordPress Query for Rep Jobs
        $jobs_args = array(
            'post_type'      => 'rep_jobs',
            'orderby'        => 'id',
            'order'          => 'DESC',
            'posts_per_page' => $jobs_per_page,
            'offset'         => $offset,
            'post_status'    => array( 'publish', 'pending', 'draft', 'private', 'future' ),
        );

        // Add meta query only if we have meta queries
        if ( ! empty( $meta_query_arr ) ) {
            $jobs_args['meta_query'] = $meta_query_arr;
        }

        $jobs_query = new WP_Query( $jobs_args );
        $cards_content = '';
        $pagination_content = '';

        if ( $jobs_query->have_posts() ) :
            $cards_content .= '<div class="row g-3 p-3">';
            
            while( $jobs_query->have_posts() ) :
                $jobs_query->the_post();

                $jobs_manager    = WCRB_JOBS_MANAGER::getInstance();
                $job_data        = $jobs_manager->get_job_display_data( $jobs_query->post->ID );
                $_job_id         = ( ! empty( $job_data['formatted_job_number'] ) ) ? $job_data['formatted_job_number'] : $jobs_query->post->ID;

                $job_id          = $jobs_query->post->ID;
                $_customer_id    = get_post_meta( $job_id, '_customer', true );
                $case_number     = get_post_meta( $job_id, '_case_number', true ); 
                $wc_payment_status = get_post_meta( $job_id, '_wc_payment_status', true );
                $payment_status  = get_post_meta( $job_id, '_wc_payment_status_label', true );
                $job_status      = get_post_meta( $job_id, '_wc_order_status_label', true );
                $order_total     = wc_order_grand_total( $job_id, 'grand_total' );
                $theBalance      = wc_order_grand_total( $job_id, 'balance' );
                $order_total_fmt = wc_cr_currency_format( $order_total );
                $technician      = get_post_meta( $job_id, '_technician', true );
                $current_devices = get_post_meta( $job_id, '_wc_device_data', true );
                $delivery_date   = get_post_meta( $job_id, '_delivery_date', true );
                $pickup_date     = get_post_meta( $job_id, '_pickup_date', true );
                $next_service_date = get_post_meta( $job_id, '_next_service_date', true );
                $wc_job_priority = get_post_meta( $job_id, '_wc_job_priority', true );

                // Edit Link from front end. $_edit_link = add_query_arg( array( 'screen' => 'edit-job', 'job_id' => $job_id ), get_the_permalink( $_mainpage ) );
                $_edit_link = add_query_arg( array( 'screen' => 'edit-job', 'job_id' => $job_id ), get_the_permalink( $_mainpage ) );
                $_edit_link = ( $user_role_string == '_technician' ) ? $_edit_link : add_query_arg( array( 'addms_viewjob' => 'yes', 'wc_case_number' => $case_number, 'screen' => 'print-screen', 'job_id' => $job_id, 'order_id' => $job_id, 'data-security' => wp_create_nonce( 'wcrb_nonce_printscreen' ), 'rbtemplate' => 'customer_job' ), get_the_permalink( $_mainpage ) );

                $print_size_arg = array();
                if ( get_option( 'wb_rb_invoice_type' ) === 'thermal' ) {
                    $print_size_arg = array( 'print_size' => 'thermal_invoice' );
                }

                $_print_invoice = add_query_arg(
                    array_merge(
                        array(
                            'wc_case_number' => $case_number,
                            'screen'         => 'print-screen',
                            'job_id'         => $job_id,
                            'data-security'  => wp_create_nonce( 'wcrb_nonce_printscreen' ),
                            'rbtemplate'       => 'print-invoice',
                        ),
                        $print_size_arg
                    ),
                    get_the_permalink( $_mainpage )
                );

                // Format customer info
                $customer_name = "";
                if ( ! empty( $_customer_id ) ) {
                    $user = get_user_by( 'id', $_customer_id );
                    $first_name = empty($user->first_name)? "" : $user->first_name;
                    $last_name = empty($user->last_name)? "" : $user->last_name;
                    $customer_name = $first_name . ' ' . $last_name;
                }

                // Format devices
                $primary_device = "";
                $device_icon = "bi-laptop"; // Default icon
                if ( ! empty( $current_devices ) && is_array( $current_devices ) ) {
                    $first_device = reset( $current_devices );
                    $device_post_id = isset( $first_device['device_post_id'] ) ? $first_device['device_post_id'] : '';
                    $primary_device = return_device_label( $device_post_id );
                    
                    // Determine icon based on device type
                    if ( stripos( $primary_device, 'phone' ) !== false || stripos( $primary_device, 'iphone' ) !== false ) {
                        $device_icon = "bi-phone";
                    } elseif ( stripos( $primary_device, 'tablet' ) !== false || stripos( $primary_device, 'ipad' ) !== false ) {
                        $device_icon = "bi-tablet";
                    } elseif ( stripos( $primary_device, 'desktop' ) !== false || stripos( $primary_device, 'pc' ) !== false ) {
                        $device_icon = "bi-pc";
                    } elseif ( stripos( $primary_device, 'printer' ) !== false ) {
                        $device_icon = "bi-printer";
                    }

                    $_deviceicon_html = return_device_image_url( $device_post_id );
                    $_deviceicon_html = ( ! empty( $_deviceicon_html ) ) ? '<img src="' . esc_url( $_deviceicon_html ) . '" alt="Device Image" class="img-fluid thedevicecardthumb">' : '<i class="bi ' . esc_attr( $device_icon ) . ' display-6 text-primary"></i>';
                }

                // Format status badge
                $status_badge_class = "bg-secondary";
                switch( $wc_payment_status ) {
                    case 'completed':
                    case 'paid':
                        $status_badge_class = "bg-success";
                        break;
                    case 'pending':
                    case 'processing':
                        $status_badge_class = "bg-warning";
                        break;
                    case 'cancelled':
                    case 'refunded':
                        $status_badge_class = "bg-danger";
                        break;
                    case 'onhold':
                        $status_badge_class = "bg-info";
                        break;
                }

                // Format priority badge
                $priority_badge_class = "bg-secondary";
                switch( $wc_job_priority ) {
                    case 'high':
                        $priority_badge_class = "bg-danger";
                        break;
                    case 'medium':
                        $priority_badge_class = "bg-warning";
                        break;
                    case 'low':
                        $priority_badge_class = "bg-success";
                        break;
                }

                $cards_content .= '<div class="col-xl-3 col-lg-4 col-md-6">';
                $cards_content .= '<div class="card h-100 job-card border">';
                
                // Card Header
                $cards_content .= '<div class="card-header d-flex justify-content-between align-items-center py-2">';
                $cards_content .= '<strong class="text-primary">' . esc_html( $_job_id ) . '</strong>';
                $cards_content .= '<span class="badge ' . esc_attr( $status_badge_class ) . '">' . esc_html( $job_status ) . '</span>';
                $cards_content .= '</div>';
                
                // Card Body
                $cards_content .= '<div class="card-body">';
                
                // Device Info
                $cards_content .= '<div class="d-flex align-items-start mb-3">';
                $cards_content .= '<span class="device-icon me-3">';
                $cards_content .= wp_kses_post( $_deviceicon_html );
                $cards_content .= '</span>';
                $cards_content .= '<div>';
                $cards_content .= '<h6 class="card-title mb-1">' . esc_html( $primary_device ?: 'No Device' ) . '</h6>';
                $cards_content .= '<p class="text-muted small mb-0">' . esc_html( $case_number ) . '</p>';
                $cards_content .= '</div>';
                $cards_content .= '</div>';
                
                // Job Meta
                $cards_content .= '<div class="job-meta">';
                $cards_content .= '<div class="d-flex justify-content-between mb-2">';
                $cards_content .= '<span class="text-muted">' . esc_html__( 'Customer', 'computer-repair-shop' ) . ':</span>';
                $cards_content .= '<span class="fw-semibold text-truncate ms-2" style="max-width: 120px;">' . esc_html( $customer_name ) . '</span>';
                $cards_content .= '</div>';
                
                $cards_content .= '<div class="d-flex justify-content-between mb-2">';
                $cards_content .= '<span class="text-muted">' . esc_html__( 'Priority', 'computer-repair-shop' ) . ':</span>';
                $cards_content .= '<span class="badge ' . esc_attr( $priority_badge_class ) . '">' . esc_html( ucfirst( $wc_job_priority ) ) . '</span>';
                $cards_content .= '</div>';
                
                $cards_content .= '<div class="d-flex justify-content-between mb-2">';
                $cards_content .= '<span class="text-muted">' . esc_html__( 'Total', 'computer-repair-shop' ) . ':</span>';
                $cards_content .= '<span class="fw-semibold">' . esc_html( $order_total_fmt ) . '</span>';
                $cards_content .= '</div>';
                
                if ( ! empty( $delivery_date ) ) {
                    $delivery_date_fmt = date_i18n( $this->_date_format, strtotime( $delivery_date ) );
                    $cards_content .= '<div class="d-flex justify-content-between">';
                    $cards_content .= '<span class="text-muted">' . esc_html__( 'Due', 'computer-repair-shop' ) . ':</span>';
                    $cards_content .= '<span class="fw-semibold">' . esc_html( $delivery_date_fmt ) . '</span>';
                    $cards_content .= '</div>';
                }
                $cards_content .= '</div>'; // .job-meta
                
                $cards_content .= '</div>'; // .card-body
                
                // Card Footer
                $cards_content .= '<div class="card-footer bg-transparent border-top-0 pt-0">';
                $cards_content .= '<div class="btn-group w-100">';
                $cards_content .= '<a href="' . esc_url( $_edit_link ) . '" class="btn btn-outline-primary btn-sm">';
                $cards_content .= '<i class="bi bi-eye me-1"></i>' . esc_html__( 'View', 'computer-repair-shop' );
                $cards_content .= '</a>';
                $cards_content .= '<a href="' . esc_url( $_edit_link ) . '" class="btn btn-outline-secondary btn-sm">';
                $cards_content .= '<i class="bi bi-pencil me-1"></i>' . esc_html__( 'Edit', 'computer-repair-shop' );
                $cards_content .= '</a>';
                $cards_content .= '<a href="' . esc_url( $_print_invoice ) . '" target="_blank" class="btn btn-outline-info btn-sm">';
                $cards_content .= '<i class="bi bi-printer me-1"></i>';
                $cards_content .= '</a>';
                $cards_content .= '</div>';
                $cards_content .= '</div>'; // .card-footer
                
                $cards_content .= '</div>'; // .card
                $cards_content .= '</div>'; // .col

            endwhile;
            
            $cards_content .= '</div>'; // .row
        else:
            $cards_content .= '<div class="col-12 text-center py-5">';
            $cards_content .= '<i class="bi bi-inbox display-1 text-muted"></i>';
            $cards_content .= '<h4 class="text-muted mt-3">' . esc_html__( 'No jobs found!', 'computer-repair-shop' ) . '</h4>';
            $cards_content .= '</div>';
        endif;

        wp_reset_postdata();

        // Pagination data (same as table view)
        $total_jobs = $jobs_query->found_posts;
        $total_pages = ceil( $total_jobs / $jobs_per_page );

        // Showing text
        $showing_start = $offset + 1;
        $showing_end = min( $offset + $jobs_per_page, $total_jobs );

        $current_url = add_query_arg( $_GET, get_the_permalink() );
        
        // Generate pagination HTML (same as table view)
        $pagination_content = '<div class="card-footer">';
        $pagination_content .= '<div class="d-flex justify-content-between align-items-center">';
        $pagination_content .= '<div class="text-muted">';
        $pagination_content .= sprintf( 
/* translators: 1: index of the first job shown, 2: index of the last job shown, 3: total number of jobs */ esc_html__( 'Showing %1$s to %2$s of %3$s jobs', 'computer-repair-shop' ),
            $showing_start,
            $showing_end,
            $total_jobs
        );
        $pagination_content .= '</div>';
        
        if ( $total_pages > 1 ) {
            $pagination_content .= '<nav><ul class="pagination mb-0">';
            
            // Previous button
            if ( $current_page > 1 ) {
                $prev_url = add_query_arg( 'jobs_page', $current_page - 1, $current_url );
                $pagination_content .= '<li class="page-item"><a class="page-link" href="' . esc_url( $prev_url ) . '"><i class="bi bi-chevron-left"></i></a></li>';
            } else {
                $pagination_content .= '<li class="page-item disabled"><a class="page-link" href="#" tabindex="-1" aria-disabled="true"><i class="bi bi-chevron-left"></i></a></li>';
            }

            // Page numbers
            for ( $i = 1; $i <= $total_pages; $i++ ) {
                if ( $i == 1 || $i == $total_pages || ( $i >= $current_page - 2 && $i <= $current_page + 2 ) ) {
                    $page_url = add_query_arg( 'jobs_page', $i, $current_url );
                    $active_class = ( $i == $current_page ) ? ' active' : '';
                    $pagination_content .= '<li class="page-item' . $active_class . '"><a class="page-link" href="' . esc_url( $page_url ) . '">' . $i . '</a></li>';
                } elseif ( $i == $current_page - 3 || $i == $current_page + 3 ) {
                    $pagination_content .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
                }
            }

            // Next button
            if ( $current_page < $total_pages ) {
                $next_url = add_query_arg( 'jobs_page', $current_page + 1, $current_url );
                $pagination_content .= '<li class="page-item"><a class="page-link" href="' . esc_url( $next_url ) . '"><i class="bi bi-chevron-right"></i></a></li>';
            } else {
                $pagination_content .= '<li class="page-item disabled"><a class="page-link" href="#"><i class="bi bi-chevron-right"></i></a></li>';
            }
            
            $pagination_content .= '</ul></nav>';
        }
        
        $pagination_content .= '</div>';
        $pagination_content .= '</div>';

        return array(
            'rows' => $cards_content,
            'pagination' => $pagination_content
        );
    }

    function list_jobs( $arguments = array() ) {
        if ( ! is_user_logged_in() ) {
            return array(
                'rows' => esc_html__( 'You are not logged in.', 'computer-repair-shop' ),
                'pagination' => ''
            );
        }

        $_mainpage = get_queried_object_id();
        $WCRB_DASHBOARD = WCRB_MYACCOUNT_DASHBOARD::getInstance();

        $loadAllJobs = 'NO';

        if ( 'customer' === $this->_user_role ) {
            $user_role_string = '_customer';
        } elseif ( 'technician' === $this->_user_role ) {
            $user_role_string = '_technician';
        } elseif ( 'administrator' === $this->_user_role || 'store_manager' === $this->_user_role ) {
            $user_role_string = '_technician';
            $loadAllJobs = 'YES';
        } else {
            $user_role_string = '_customer';
        }

        if ( $user_role_string == '_technician' ) {
            // Check if _technician stores arrays or single values
            $meta_query_b = array(
                'relation' => 'OR',
                // For single technician IDs
                array(
                    'key' 		=> '_technician',
                    'value'    	=> $this->_user_id,
                    'compare' 	=> 'IN',
                    'type'    	=> 'NUMERIC',  
                ),
                // For serialized arrays
                array(
                    'key' 		=> '_technician',
                    'value'    	=> $this->_user_id,
                    'compare' 	=> 'REGEXP',  // More reliable than LIKE for arrays
                    'type'    	=> 'CHAR',  
                )
            );
        } else {
            $meta_query_b = array(
                'key'     => $user_role_string,
                'value'   => $this->_user_id,
                'compare' => '=',
            );
        }
        
        $meta_query_b = ( $loadAllJobs == 'YES' ) ? array() : $meta_query_b;

        // Pagination setup
        $jobs_per_page = 10;
        $current_page = isset( $_GET['jobs_page'] ) ? max( 1, intval( $_GET['jobs_page'] ) ) : 1;
        $offset = ( $current_page - 1 ) * $jobs_per_page;

        // Initialize meta query array
        $meta_query_arr = array();

        // Only add user role filter if not loading all jobs
        if ( $loadAllJobs != 'YES' ) {
            $meta_query_arr[] = $meta_query_b;
        }

        // Filter: Job Status
        if ( isset( $_GET["job_status"] ) && ! empty( $_GET["job_status"] ) && $_GET["job_status"] != 'all' ) {
            $meta_query_arr[] = array(
                'key'     => '_wc_order_status',
                'value'   => sanitize_text_field( $_GET['job_status'] ),
                'compare' => '=',
            );
        }

        // Filter: Store
        if ( isset( $_GET["wc_store"] ) && ! empty( $_GET["wc_store"] ) && $_GET["wc_store"] != 'all' ) {
            $meta_query_arr[] = array(
                'key'     => '_store_id',
                'value'   => sanitize_text_field( $_GET['wc_store'] ),
                'compare' => '=',
            );
        }

        // Filter: Payment Status
        if ( isset( $_GET["wc_payment_status"] ) && ! empty( $_GET["wc_payment_status"] ) && $_GET["wc_payment_status"] != 'all' ) {
            $meta_query_arr[] = array(
                'key'     => '_wc_payment_status',
                'value'   => sanitize_text_field( $_GET['wc_payment_status'] ),
                'compare' => '=',
            );
        }

        // Filter: Customer
        if ( isset( $_GET["job_customer"] ) && ! empty( $_GET["job_customer"] ) && $_GET["job_customer"] != 'all' ) {
            $meta_query_arr[] = array(
                'key'     => '_customer',
                'value'   => intval( $_GET['job_customer'] ),
                'compare' => '=',
            );
        }

        //Filter: Priority
        if ( isset( $_GET["wc_job_priority"] ) && ! empty( $_GET["wc_job_priority"] ) && $_GET["wc_job_priority"] != 'all' ) {
            $meta_query_arr[] = array(
                'key'     => '_wc_job_priority',
                'value'   => sanitize_text_field( $_GET['wc_job_priority'] ),
                'compare' => '=',
            );
        }

        // Filter: Technician - Handles both single IDs and arrays
        if ( isset( $_GET["job_technician"] ) && ! empty( $_GET["job_technician"] ) && $_GET["job_technician"] != 'all' ) {
            $technician_id = intval( $_GET['job_technician'] );
            
            $meta_query_arr[] = array(
                'relation' => 'OR',
                // For single technician IDs
                array(
                    'key'     => '_technician',
                    'value'   => $technician_id,
                    'compare' => '=',
                    'type'    => 'NUMERIC',
                ),
                // For serialized arrays
                array(
                    'key'     => '_technician',
                    'value'   => '"' . $technician_id . '"',
                    'compare' => 'LIKE',
                    'type'    => 'CHAR',
                )
            );
        }

        // Filter: Device Post ID
        if ( isset( $_GET["device_post_id"] ) && ! empty( $_GET["device_post_id"] ) && $_GET["device_post_id"] != 'All' ) {
            $device_post_id = sanitize_text_field( $_GET['device_post_id'] );
            $meta_query_arr[] = array(
                'key'     => '_wc_device_data',
                'value'   => '"device_post_id";s:' . strlen($device_post_id) . ':"' . $device_post_id . '"',
                'compare' => 'LIKE',
            );
        }

        // Global Search Functionality
        if ( isset( $_GET['searchinput'] ) && ! empty( $_GET['searchinput'] ) ) {
            $search_term = sanitize_text_field( $_GET['searchinput'] );
            
            // Use WordPress search for title and content
            //$jobs_args['s'] = $search_term;

            // Add meta query for additional fields including _wcrb_job_id
            $search_meta_query = array(
                'relation' => 'OR',
                array(
                    'key' => '_case_number',
                    'value' => $search_term,
                    'compare' => 'LIKE'
                ),
                array(
                    'key' 		=> '_wc_device_data',
                    'value' 	=> sprintf( ':"%s";', $search_term ),
                    'compare' 	=> 'RLIKE',
                    'type'    	=> 'CHAR',
                ),
                array(
                    'key' => '_case_detail',
                    'value' => $search_term,
                    'compare' => 'LIKE'
                ),
                array(
                    'key' => '_wc_order_note',
                    'value' => $search_term,
                    'compare' => 'LIKE'
                ),
                array(
                    'key' => '_wc_job_priority',
                    'value' => $search_term,
                    'compare' => 'LIKE'
                ),
                array(
                    'key' => '_customer_label',
                    'value' => $search_term,
                    'compare' => 'LIKE'
                ),
                array(
                    'key' => '_wc_order_status_label',
                    'value' => $search_term,
                    'compare' => 'LIKE'
                ),
                array(
                    'key' => '_wc_payment_status_label',
                    'value' => $search_term,
                    'compare' => 'LIKE'
                ),
                array(
                    'key' => '_wc_payment_status_label',
                    'value' => $search_term,
                    'compare' => 'LIKE'
                ),
                array(
                    'key' => '_wcrb_job_id',
                    'value' => ltrim( $search_term, '0' ),
                    'compare' => 'LIKE'
                ),
                array(
                    'key' => '_order_id',
                    'value' => $search_term,
                    'compare' => 'LIKE'
                ),
            );
            
            // Add date fields search if the term looks like a date
            if ( $this->is_date_like( $search_term ) ) {
                $search_meta_query[] = array(
                    'key' => '_pickup_date',
                    'value' => $search_term,
                    'compare' => 'LIKE'
                );
                $search_meta_query[] = array(
                    'key' => '_next_service_date',
                    'value' => $search_term,
                    'compare' => 'LIKE'
                );
                $search_meta_query[] = array(
                    'key' => '_delivery_date',
                    'value' => $search_term,
                    'compare' => 'LIKE'
                );
            }
            
            // Merge with existing meta queries
            if ( ! empty( $meta_query_arr ) ) {
                $meta_query_arr = array(
                    'relation' => 'AND',
                    $meta_query_arr,
                    $search_meta_query
                );
            } else {
                $meta_query_arr = $search_meta_query;
            }
        }

        // WordPress Query for Rep Jobs
        $jobs_args = array(
            'post_type'      => 'rep_jobs',
            'orderby'        => 'id',
            'order'          => 'DESC',
            'posts_per_page' => $jobs_per_page,
            'offset'         => $offset,
            'post_status'    => array( 'publish', 'pending', 'draft', 'private', 'future' ),
        );

        // Add meta query only if we have meta queries
        if ( ! empty( $meta_query_arr ) ) {
            $jobs_args['meta_query'] = $meta_query_arr;
        }

        $jobs_query = new WP_Query( $jobs_args );

        // Prime the caches the row loop reads from. Without this every row fires
        // its own meta / user / term lookups (~30 queries per job on a page of 10).
        $wcrb_prime_ids = wp_list_pluck( $jobs_query->posts, 'ID' );
        if ( ! empty( $wcrb_prime_ids ) ) {
            update_meta_cache( 'post', $wcrb_prime_ids );
        }

        // Loop-invariant data: this used to be re-queried once per row.
        $payment_status_array = $GLOBALS['PAYMENT_STATUS_OBJ']->wc_generate_payment_status_array( 'all' );

        $rows_content = '';
        $pagination_content = '';

        if ( $jobs_query->have_posts() ) :

            // Customer users and technicians are only known after the loop starts,
            // so resolve the whole page's users in one query up front.
            $wcrb_customer_ids = array();
            $wcrb_tech_ids     = array();
            foreach ( $wcrb_prime_ids as $wcrb_pid ) {
                $wc = (int) get_post_meta( $wcrb_pid, '_customer', true );
                if ( $wc ) {
                    $wcrb_customer_ids[] = $wc;
                }
                $tech = get_post_meta( $wcrb_pid, '_technician', true );
                foreach ( (array) $tech as $tid ) {
                    if ( is_numeric( $tid ) && (int) $tid > 0 ) {
                        $wcrb_tech_ids[] = (int) $tid;
                    }
                }
            }

            $wcrb_needed_users = array_values( array_unique( array_merge( $wcrb_customer_ids, $wcrb_tech_ids ) ) );
            if ( ! empty( $wcrb_needed_users ) ) {
                // Loads users and their meta for the whole page in two queries.
                cache_users( $wcrb_needed_users );
                update_meta_cache( 'user', $wcrb_needed_users );
            }

            $jobs_manager = WCRB_JOBS_MANAGER::getInstance();
            $WCRB_TIME_MANAGEMENT = WCRB_TIME_MANAGEMENT::getInstance();

            while( $jobs_query->have_posts() ) :
                $jobs_query->the_post();

                $job_data 	     = $jobs_manager->get_job_display_data( $jobs_query->post->ID );
                $_job_id  	     = ( ! empty( $job_data['formatted_job_number'] ) ) ? $job_data['formatted_job_number'] : $jobs_query->post->ID;

                $job_id          = $jobs_query->post->ID;
                $_customer_id    = get_post_meta( $job_id, '_customer', true );
                $case_number     = get_post_meta( $job_id, '_case_number', true ); 
                $order_date      = get_the_date( '', $job_id );
                $wc_payment_status = get_post_meta( $job_id, '_wc_payment_status', true );
                $payment_status  = get_post_meta( $job_id, '_wc_payment_status_label', true );
                $job_status      = get_post_meta( $job_id, '_wc_order_status_label', true );
                $order_total     = wc_order_grand_total( $job_id, 'grand_total' );
                $theBalance      = wc_order_grand_total( $job_id, 'balance' );
                $order_total     = wc_cr_currency_format( $order_total );
				$current_devices   = get_post_meta( $job_id, '_wc_device_data', true );
                $delivery_date     = get_post_meta( $job_id, '_delivery_date', true );
                $pickup_date 	   = get_post_meta( $job_id, '_pickup_date', true );
                $next_service_date = get_post_meta( $job_id, '_next_service_date', true );
                $wc_order_status   = get_post_meta( $job_id, '_wc_order_status', true );


                // Edit Link from front end. $_edit_link        = add_query_arg( array( 'screen' => 'edit-job', 'job_id' => $job_id ), get_the_permalink( $_mainpage ) );
                $_edit_link = add_query_arg( array( 'screen' => 'edit-job', 'job_id' => $job_id ), get_the_permalink( $_mainpage ) );

                $_edit_link = ( $user_role_string == '_technician' ) ? $_edit_link : add_query_arg( array( 'addms_viewjob' => 'yes', 'wc_case_number' => $case_number, 'screen' => 'print-screen', 'job_id' => $job_id, 'order_id' => $job_id, 'data-security' => wp_create_nonce( 'wcrb_nonce_printscreen' ), 'rbtemplate' => 'customer_job' ), get_the_permalink( $_mainpage ) );

                // Prepare conditional print_size argument
                $print_size_arg = array();
                if ( get_option( 'wb_rb_invoice_type' ) === 'thermal' ) {
                    $print_size_arg = array( 'print_size' => 'thermal_invoice' );
                }

                // Build the invoice print URL with optional thermal parameter
                $_print_invoice = add_query_arg(
                    array_merge(
                        array(
                            'wc_case_number' => $case_number,
                            'screen'         => 'print-screen',
                            'job_id'         => $job_id,
                            'data-security'  => wp_create_nonce( 'wcrb_nonce_printscreen' ),
                            'rbtemplate'       => 'print-invoice',
                        ),
                        $print_size_arg
                    ),
                    get_the_permalink( $_mainpage )
                );
                $_email_invoice    = add_query_arg( array( 'email_customer' => 'yes', 'wc_case_number' => $case_number, 'screen' => 'print-screen', 'job_id' => $job_id, 'data-security' => wp_create_nonce( 'wcrb_nonce_printscreen' ), 'rbtemplate' => 'print-invoice' ), get_the_permalink( $_mainpage ) );
                $_download_invoice = add_query_arg( array( 'dl_pdf' => 'yes', 'wc_case_number' => $case_number, 'screen' => 'print-screen', 'job_id' => $job_id, 'data-security' => wp_create_nonce( 'wcrb_nonce_printscreen' ), 'rbtemplate' => 'print-invoice' ), get_the_permalink( $_mainpage ) );

                $tech_name = "";
                $WCRB_TIME_MANAGEMENT = WCRB_TIME_MANAGEMENT::getInstance();
                $_technician = $WCRB_TIME_MANAGEMENT->return_technician_names( $job_id );

                if ( ! empty( $_technician ) ) {
                    $tech_name = esc_html( $_technician );
                }

                $_customercontent = "";
                if ( ! empty( $_customer_id ) ) {
					$user 			= get_user_by( 'id', $_customer_id );
					$phone_number 	= get_user_meta( $_customer_id, "billing_phone", true );
					$billing_tax 	= get_user_meta( $_customer_id, "billing_tax", true );
					$company 		= get_user_meta( $_customer_id, "billing_company", true );
					
					$first_name		= empty($user->first_name)? "" : $user->first_name;
					$last_name 		= empty($user->last_name)? "" : $user->last_name;
					$theFullName 	= $first_name. ' ' .$last_name;
					$email 			= empty( $user->user_email ) ? "" : $user->user_email;
					$_customercontent .= esc_html( $theFullName );

					if(!empty($phone_number)) {
						$_customercontent .= "<br><strong>". esc_html__( "P", "computer-repair-shop" ) . "</strong>: ".esc_html( $phone_number );
					}
					if ( ! empty( $email ) ) {
						$_customercontent .= "<br><strong>" . esc_html__( "E", "computer-repair-shop" )."</strong>: ".esc_html( $email );	
					}
					if ( ! empty( $company ) ) {
						$_customercontent .= "<br><strong>" . esc_html__( "Company", "computer-repair-shop" ) . "</strong>: " . esc_html( $company );	
					}
					if ( ! empty( $billing_tax ) ) {
						$_customercontent .= "<br><strong>" . esc_html__( "Tax ID", "computer-repair-shop" ) . "</strong>: " . esc_html( $billing_tax );	
					}
				}

				$_devices = '';
				if ( ! empty( $current_devices )  && is_array( $current_devices ) ) {
					$counter = 0;
					foreach( $current_devices as $device_data ) {
						$_devices .= ( $counter != 0 ) ? '<br>' : '';				
						$device_post_id = ( isset( $device_data['device_post_id'] ) ) ? $device_data['device_post_id'] : '';
						$device_id      = ( isset( $device_data['device_id'] ) ) ? $device_data['device_id'] : '';
		
						$_devices .= return_device_label( $device_post_id );
						$_devices .= ( ! empty ( $device_id ) ) ? ' (' . esc_html( $device_id ) . ')' : '';
						$counter++;
					}
				}
				
                $_date_tooltip = '';
                if ( ! empty( $pickup_date ) ) {
                    $pickup_date = date_i18n( $this->_date_format, strtotime( $pickup_date ) );
                    $_date_tooltip .= 'P: = ' . esc_html( $WCRB_DASHBOARD->_pickup_date_label ) . ' ';
                }
                if ( ! empty( $delivery_date ) ) {
					$delivery_date = date_i18n( $this->_date_format, strtotime( $delivery_date ) );
                    $_date_tooltip .= 'D: = ' . esc_html( $WCRB_DASHBOARD->_delivery_date_label ) . ' ';
				}
                if ( ! empty( $next_service_date ) ) {
                    $next_service_date = date_i18n( $this->_date_format, strtotime( $next_service_date ) );
                    $_date_tooltip .= 'N: = ' . esc_html( $WCRB_DASHBOARD->_nextservice_date_label ) . ' ';
                }

                $rows_content .= '<tr class="job_id_'. esc_attr( $job_id ) .' job_status_'. esc_attr( $job_status ) .'">';
                $rows_content .= '<td  class="ps-4" data-label="'. esc_html__( "ID", "computer-repair-shop" ) .'"><a href="'. esc_url( $_edit_link ) .'"><strong>'. esc_html( $_job_id ) .'</a></strong></th>';
                $rows_content .= '<td data-label="'. esc_html( wcrb_get_label( 'casenumber', 'first' ) ) .'/'. esc_html__( 'Tech', 'computer-repair-shop' ) .'">'
                                    . '<a href="'. esc_url( $_edit_link ) .'">' . esc_html( $case_number ) . '</a>' . ( ! empty( $tech_name ) ? '<br><strong class="text-primary">' . esc_html__( 'Tech', 'computer-repair-shop' ) . ': ' . esc_html( $tech_name ) .'</strong>' : '' ) .
                                 '</td>';
                $rows_content .= '<td data-label="'. esc_html__( 'Customer', 'computer-repair-shop' ) .'">' . wp_kses( $_customercontent, $this->_allowedHTML ) . '</td>';
                $rows_content .= '<td data-label="'. esc_html( $WCRB_DASHBOARD->_device_label_plural ) .'">
                                        ' . wp_kses( $_devices, $this->_allowedHTML ) . '
                                   </td>';

                $rows_content .= '<td ' . ( ! empty( $_date_tooltip ) ? 'data-bs-toggle="tooltip" data-bs-title="' . esc_html( $_date_tooltip ) . '"' : '' ) . ' data-label="' . esc_html__( 'Dates', 'computer-repair-shop' ) . '">';
                $rows_content .= ( ! empty( $pickup_date ) ) ? '<strong>'. esc_html__( 'P', 'computer-repair-shop' ) .'</strong>:'. esc_html( $pickup_date ) : '';
                $rows_content .= ( ! empty( $delivery_date ) ) ? '<br><strong>'. esc_html__( 'D', 'computer-repair-shop' ) .'</strong>:'. esc_html( $delivery_date ) : '';
                $rows_content .= ( ! empty( $next_service_date ) ) ? '<br><strong>'. esc_html__( 'N', 'computer-repair-shop' ) .'</strong>:'. esc_html( $next_service_date ) : '';
                $rows_content .= '</td>';

                $rows_content .= '<td data-label="'. esc_html__( 'Total', 'computer-repair-shop' ) .'">
                                    <strong>' . esc_html( $order_total ) . '</strong>
                                  </td>';
                
                $theClass = ( $theBalance > 0 ) ? 'p-2 text-success-emphasis bg-success-subtle border border-success-subtle rounded-3' : 'p-2 text-primary-emphasis bg-primary-subtle border border-primary-subtle rounded-3';
				$thePrice = '<span class="' . esc_attr( $theClass ) . '">' . wc_cr_currency_format( $theBalance ) . '</span>';

                $rows_content .= '<td class="gap-3 p-3" data-label="'. esc_html__( 'Balance', 'computer-repair-shop' ) .'">
                                    '. wp_kses( $thePrice, $this->_allowedHTML ) .'
                                  </td>';
                
                // Built once before the loop instead of re-querying per row.
                $payment_status = $payment_status_array;
				$wc_payment_status = empty ( $wc_payment_status ) ? "nostatus" : $wc_payment_status;

                $rows_content .= '<td data-label="'. esc_html__( 'Payment', 'computer-repair-shop' ) .'">
                                    '. esc_html( isset( $payment_status[ $wc_payment_status ] ) ? $payment_status[ $wc_payment_status ] : $wc_payment_status ) .'
                                  </td>';

                $rows_content .= '<td data-label="'. esc_html__( 'Status', 'computer-repair-shop' ) .'">
                                    ' . wp_kses( $WCRB_DASHBOARD->wc_generate_status_dropdown( $job_id, $this->_user_role ), $this->_allowedHTML ) . '
                                  </td>';
                
                $rows_content .= '<td data-label="'. esc_html__( 'Priority', 'computer-repair-shop' ) .'">
                                    ' . wp_kses( wcrb_job_priority_options( 'dropdown', $job_id, 'normal' ), $this->_allowedHTML ) . '
                                  </td>
                                  
                                  <td data-label="'. esc_html__( 'Actions', 'computer-repair-shop' ) .'" class="text-end pe-4">
                                    <div class="dropdown">
                                        <button class="btn btn-outline-primary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                            <i class="bi bi-gear me-1"></i> '. esc_html__( 'Actions', 'computer-repair-shop' ) .'
                                        </button>
                                        <ul class="dropdown-menu shadow-sm">';

                $rows_content .=  ( $user_role_string == '_technician' ) ?        '<li>
                                                <a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#openTakePaymentModal" recordid="'. esc_attr( $job_id ) .'" data-security="'. wp_create_nonce( 'wcrb_update_payment_nonce' ) .'">
                                                    <i class="bi bi-credit-card text-success me-2"></i>'. esc_html__( 'Take Payment', 'computer-repair-shop' ) .'
                                                </a>
                                            </li>' : '';

                $rows_content .=            '<li><a class="dropdown-item" href="'. esc_url( $_print_invoice ) .'" target="_blank">
                                                <i class="bi bi-printer text-secondary me-2"></i>'. esc_html__("Print Job Invoice", "computer-repair-shop") .'</a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item" href="'. esc_url( $_download_invoice ) .'" target="_blank">
                                                    <i class="bi bi-file-earmark-pdf text-danger me-2"></i>'. esc_html__( 'Download PDF', 'computer-repair-shop' ) .'
                                                </a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item" href="'. esc_url( $_email_invoice ) .'" target="_blank">
                                                    <i class="bi bi-envelope text-info me-2"></i>'. ( ( $user_role_string == '_technician' ) ? esc_html__( 'Email Customer', 'computer-repair-shop' ) : esc_html__( 'Email Yourself', 'computer-repair-shop' ) ) .'
                                                </a>
                                            </li>
                                            <li><hr class="dropdown-divider"></li>';
                if ( $user_role_string == '_technician' ) :                                           
                    $rows_content .= '<li>
                                                <a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#wcrbduplicatejobfront" recordid="'. esc_attr( $job_id ) .'" data-security="'. wp_create_nonce( 'wcrb_nonce_duplicate_job' ) .'">
                                                    <i class="bi bi-files text-warning me-2"></i>'. esc_html__( 'Duplicate job', 'computer-repair-shop' ) .'
                                                </a>
                                            </li>
                                            
                                            <li><a class="dropdown-item" href="'. esc_url( $_edit_link ) .'"><i class="bi bi-pencil-square text-primary me-2"></i>'. esc_html__( 'Edit', 'computer-repair-shop' ) .'</a></li>';
                else :
                    $rows_content .= '<li>
                                                <a class="dropdown-item" href="'. esc_url( $_edit_link ) .'">
                                                    <i class="bi bi-files text-warning me-2"></i>'. esc_html__( 'Add message/files', 'computer-repair-shop' ) .'
                                                </a>
                                            </li>
                                            
                                            <li><a class="dropdown-item" href="'. esc_url( $_edit_link ) .'"><i class="bi bi-pencil-square text-primary me-2"></i>'. esc_html__( 'View Job', 'computer-repair-shop' ) .'</a></li>';
                endif;

                $rows_content .= '
                                        </ul>
                                    </div>
                                  </td>
                                </tr>';
            endwhile;
        else:
            $rows_content .= '<tr><td colspan="10">' . esc_html__( 'No job found!', 'computer-repair-shop' ) . '</td></tr>';
        endif;

        wp_reset_postdata();

        // Pagination data
        $total_jobs = $jobs_query->found_posts;
        $total_pages = ceil( $total_jobs / $jobs_per_page );

        // Showing text
        $showing_start = $offset + 1;
        $showing_end = min( $offset + $jobs_per_page, $total_jobs );

        $current_url = add_query_arg( $_GET, get_the_permalink() );
        
        // Generate pagination HTML
        $pagination_content = '<div class="card-footer">';
        $pagination_content .= '<div class="d-flex justify-content-between align-items-center">';
        $pagination_content .= '<div class="text-muted">';
        $pagination_content .= sprintf( 
/* translators: 1: index of the first job shown, 2: index of the last job shown, 3: total number of jobs */ esc_html__( 'Showing %1$s to %2$s of %3$s jobs', 'computer-repair-shop' ),
            $showing_start,
            $showing_end,
            $total_jobs
        );
        $pagination_content .= '</div>';
        
        if ( $total_pages > 1 ) {
            $pagination_content .= '<nav><ul class="pagination mb-0">';
            
            // Previous button
            if ( $current_page > 1 ) {
                $prev_url = add_query_arg( 'jobs_page', $current_page - 1, $current_url );
                $pagination_content .= '<li class="page-item"><a class="page-link" href="' . esc_url( $prev_url ) . '"><i class="bi bi-chevron-left"></i></a></li>';
            } else {
                $pagination_content .= '<li class="page-item disabled"><a class="page-link" href="#" tabindex="-1" aria-disabled="true"><i class="bi bi-chevron-left"></i></a></li>';
            }

            // Page numbers
            for ( $i = 1; $i <= $total_pages; $i++ ) {
                if ( $i == 1 || $i == $total_pages || ( $i >= $current_page - 2 && $i <= $current_page + 2 ) ) {
                    $page_url = add_query_arg( 'jobs_page', $i, $current_url );
                    $active_class = ( $i == $current_page ) ? ' active' : '';
                    $pagination_content .= '<li class="page-item' . $active_class . '"><a class="page-link" href="' . esc_url( $page_url ) . '">' . $i . '</a></li>';
                } elseif ( $i == $current_page - 3 || $i == $current_page + 3 ) {
                    $pagination_content .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
                }
            }

            // Next button
            if ( $current_page < $total_pages ) {
                $next_url = add_query_arg( 'jobs_page', $current_page + 1, $current_url );
                $pagination_content .= '<li class="page-item"><a class="page-link" href="' . esc_url( $next_url ) . '"><i class="bi bi-chevron-right"></i></a></li>';
            } else {
                $pagination_content .= '<li class="page-item disabled"><a class="page-link" href="#"><i class="bi bi-chevron-right"></i></a></li>';
            }
            
            $pagination_content .= '</ul></nav>';
        }
        
        $pagination_content .= '</div>';
        $pagination_content .= '</div>';

        return array(
            'rows' => $rows_content,
            'pagination' => $pagination_content
        );
    }

    function list_estimates( $arguments = array() ) {
        if ( ! is_user_logged_in() ) {
            return array(
                'rows' => esc_html__( 'You are not logged in.', 'computer-repair-shop' ),
                'pagination' => ''
            );
        }

        $_mainpage = get_queried_object_id();
        $WCRB_DASHBOARD = WCRB_MYACCOUNT_DASHBOARD::getInstance();

        $loadAllJobs = 'NO';

        if ( 'customer' === $this->_user_role ) {
            $user_role_string = '_customer';
            // Include draft: a booking is created as a draft, so the customer must
            // see their own booking before staff review it. The _customer meta
            // filter below limits this to records that belong to them.
            $_jobstatuses = array( 'publish', 'pending', 'draft', 'future' );
        } elseif ( 'technician' === $this->_user_role ) {
            $user_role_string = '_technician';
            $_jobstatuses = array( 'publish', 'pending', 'draft', 'private', 'future' );
        } elseif ( 'administrator' === $this->_user_role || 'store_manager' === $this->_user_role ) {
            $user_role_string = '_technician';
            $loadAllJobs = 'YES';
            $_jobstatuses = array( 'publish', 'pending', 'draft', 'private', 'future' );
        } else {
            $user_role_string = '_customer';
            $_jobstatuses = array( 'publish', 'pending', 'draft', 'future' );
        }

        if ( $user_role_string == '_technician' ) {
            // Check if _technician stores arrays or single values
            $meta_query_b = array(
                'relation' => 'OR',
                // For single technician IDs
                array(
                    'key' 		=> '_technician',
                    'value'    	=> $this->_user_id,
                    'compare' 	=> 'IN',
                    'type'    	=> 'NUMERIC',  
                ),
                // For serialized arrays
                array(
                    'key' 		=> '_technician',
                    'value'    	=> $this->_user_id,
                    'compare' 	=> 'REGEXP',  // More reliable than LIKE for arrays
                    'type'    	=> 'CHAR',  
                )
            );
        } else {
            $meta_query_b = array(
                'key'     => $user_role_string,
                'value'   => $this->_user_id,
                'compare' => '=',
            );
        }
        
        $meta_query_b = ( $loadAllJobs == 'YES' ) ? array() : $meta_query_b;

        // Pagination setup
        $jobs_per_page = 10;
        $current_page = isset( $_GET['jobs_page'] ) ? max( 1, intval( $_GET['jobs_page'] ) ) : 1;
        $offset       = ( $current_page - 1 ) * $jobs_per_page;

        // Initialize meta query array
        $meta_query_arr = array();

        // Only add user role filter if not loading all jobs
        if ( $loadAllJobs != 'YES' ) {
            $meta_query_arr[] = $meta_query_b;
        }

        // Filter: Estimate Status - Pending is the default when nothing (or an
        // unknown value) is requested, so the list opens on the pending queue.
        $estimate_status_filter = isset( $_GET['estimate_status'] ) ? sanitize_text_field( wp_unslash( $_GET['estimate_status'] ) ) : '';
        if ( ! in_array( $estimate_status_filter, array( 'pending', 'approved', 'rejected', 'all' ), true ) ) {
            $estimate_status_filter = 'pending';
        }

        if ( 'all' !== $estimate_status_filter ) {
            if ( 'pending' === $estimate_status_filter ) {
                $meta_query_arr[] = array(
                        'key'     => '_wc_estimate_status',
                        'compare' => 'NOT EXISTS',
                    );
            } else {
                $meta_query_arr[] = array(
                    'key'     => '_wc_estimate_status',
                    'value'   => $estimate_status_filter,
                    'compare' => '=',
                );
            }
        }

        // Filter: Store
        if ( isset( $_GET["wc_store"] ) && ! empty( $_GET["wc_store"] ) && $_GET["wc_store"] != 'all' ) {
            $meta_query_arr[] = array(
                'key'     => '_store_id',
                'value'   => sanitize_text_field( $_GET['wc_store'] ),
                'compare' => '=',
            );
        }

        // Filter: Customer
        if ( isset( $_GET["job_customer"] ) && ! empty( $_GET["job_customer"] ) && $_GET["job_customer"] != 'all' ) {
            $meta_query_arr[] = array(
                'key'     => '_customer',
                'value'   => intval( $_GET['job_customer'] ),
                'compare' => '=',
            );
        }

        // Filter: Technician - Handles both single IDs and arrays
        if ( isset( $_GET["job_technician"] ) && ! empty( $_GET["job_technician"] ) && $_GET["job_technician"] != 'all' ) {
            $technician_id = intval( $_GET['job_technician'] );
            
            $meta_query_arr[] = array(
                'relation' => 'OR',
                // For single technician IDs
                array(
                    'key'     => '_technician',
                    'value'   => $technician_id,
                    'compare' => '=',
                    'type'    => 'NUMERIC',
                ),
                // For serialized arrays
                array(
                    'key'     => '_technician',
                    'value'   => '"' . $technician_id . '"',
                    'compare' => 'LIKE',
                    'type'    => 'CHAR',
                )
            );
        }

        // Filter: Device Post ID
        if ( isset( $_GET["device_post_id"] ) && ! empty( $_GET["device_post_id"] ) && $_GET["device_post_id"] != 'All' ) {
            $device_post_id = sanitize_text_field( $_GET['device_post_id'] );
            $meta_query_arr[] = array(
                'key'     => '_wc_device_data',
                'value'   => '"device_post_id";s:' . strlen($device_post_id) . ':"' . $device_post_id . '"',
                'compare' => 'LIKE',
            );
        }

        // Global Search Functionality
        if ( isset( $_GET['searchinput'] ) && ! empty( $_GET['searchinput'] ) ) {
            $search_term = sanitize_text_field( $_GET['searchinput'] );
            
            // Use WordPress search for title and content
            //$jobs_args['s'] = $search_term;

            // Add meta query for additional fields including _wcrb_job_id
            $search_meta_query = array(
                'relation' => 'OR',
                array(
                    'key' => '_case_number',
                    'value' => $search_term,
                    'compare' => 'LIKE'
                ),
                array(
                    'key' 		=> '_wc_device_data',
                    'value' 	=> sprintf( ':"%s";', $search_term ),
                    'compare' 	=> 'RLIKE',
                    'type'    	=> 'CHAR',
                ),
                array(
                    'key' => '_case_detail',
                    'value' => $search_term,
                    'compare' => 'LIKE'
                ),
                array(
                    'key' => '_wc_order_note',
                    'value' => $search_term,
                    'compare' => 'LIKE'
                ),
                array(
                    'key' => '_customer_label',
                    'value' => $search_term,
                    'compare' => 'LIKE'
                ),
                array(
                    'key' => '_wc_order_status_label',
                    'value' => $search_term,
                    'compare' => 'LIKE'
                ),
                array(
                    'key' => '_wc_payment_status_label',
                    'value' => $search_term,
                    'compare' => 'LIKE'
                ),
                array(
                    'key' => '_wcrb_job_id',
                    'value' => ltrim( $search_term, '0' ),
                    'compare' => 'LIKE'
                ),
                array(
                    'key' => '_order_id',
                    'value' => $search_term,
                    'compare' => 'LIKE'
                ),
            );
            
            // Add date fields search if the term looks like a date
            if ( $this->is_date_like( $search_term ) ) {
                $search_meta_query[] = array(
                    'key' => '_pickup_date',
                    'value' => $search_term,
                    'compare' => 'LIKE'
                );
                $search_meta_query[] = array(
                    'key' => '_next_service_date',
                    'value' => $search_term,
                    'compare' => 'LIKE'
                );
                $search_meta_query[] = array(
                    'key' => '_delivery_date',
                    'value' => $search_term,
                    'compare' => 'LIKE'
                );
            }
            
            // Merge with existing meta queries
            if ( ! empty( $meta_query_arr ) ) {
                $meta_query_arr = array(
                    'relation' => 'AND',
                    $meta_query_arr,
                    $search_meta_query
                );
            } else {
                $meta_query_arr = $search_meta_query;
            }
        }

        // WordPress Query for Rep Jobs
        $jobs_args = array(
            'post_type'      => 'rep_estimates',
            'orderby'        => 'id',
            'order'          => 'DESC',
            'posts_per_page' => $jobs_per_page,
            'offset'         => $offset,
            'post_status'    => $_jobstatuses,
        );

        // Add meta query only if we have meta queries
        if ( ! empty( $meta_query_arr ) ) {
            $jobs_args['meta_query'] = $meta_query_arr;
        }

        $jobs_query = new WP_Query( $jobs_args );

        $rows_content = '';
        $pagination_content = '';

        $selected_page = get_option( 'wc_rb_status_check_page_id' );
        $page_link     = get_the_permalink( $selected_page );

        if ( $jobs_query->have_posts() ) :
            while( $jobs_query->have_posts() ) :
                $jobs_query->the_post();

                $job_id = $_job_id = $jobs_query->post->ID;
                $_customer_id      = get_post_meta( $job_id, '_customer', true );
                $case_number       = get_post_meta( $job_id, '_case_number', true ); 
                $order_date        = get_the_date( '', $job_id );
                $wc_payment_status = get_post_meta( $job_id, '_wc_payment_status', true );
                $payment_status    = get_post_meta( $job_id, '_wc_payment_status_label', true );
                $job_status        = get_post_meta( $job_id, '_wc_order_status_label', true );
                $estimate_status   = get_post_meta( $job_id, '_wc_estimate_status', true );
                $order_total       = wc_order_grand_total( $job_id, 'grand_total' );
                $order_total       = wc_cr_currency_format( $order_total );
				$current_devices   = get_post_meta( $job_id, '_wc_device_data', true );
                $delivery_date     = get_post_meta( $job_id, '_delivery_date', true );
                $pickup_date 	   = get_post_meta( $job_id, '_pickup_date', true );
                $next_service_date = get_post_meta( $job_id, '_next_service_date', true );
                $wc_order_status   = get_post_meta( $job_id, '_wc_order_status', true );

                // Edit Link from front end.
                // Estimates open the front-end ESTIMATE editor (screen=edit-estimate);
                // customers fall through to the read-only view on the next line.
                $_edit_link = add_query_arg( array( 'screen' => 'edit-estimate', 'job_id' => $job_id ), get_the_permalink( $_mainpage ) );

                $_edit_link = ( $user_role_string == '_technician' ) ? $_edit_link : add_query_arg( array( 'addms_viewjob' => 'yes', 'wc_case_number' => $case_number, 'screen' => 'print-screen', 'job_id' => $job_id, 'order_id' => $job_id, 'data-security' => wp_create_nonce( 'wcrb_nonce_printscreen' ), 'rbtemplate' => 'customer_job' ), get_the_permalink( $_mainpage ) );

                $_print_invoice    = add_query_arg( array( 'wc_case_number' => $case_number, 'screen' => 'print-screen', 'job_id' => $job_id, 'data-security' => wp_create_nonce( 'wcrb_nonce_printscreen' ), 'rbtemplate' => 'print-invoice' ), get_the_permalink( $_mainpage ) );
                $_email_invoice    = add_query_arg( array( 'email_customer' => 'yes', 'wc_case_number' => $case_number, 'screen' => 'print-screen', 'job_id' => $job_id, 'data-security' => wp_create_nonce( 'wcrb_nonce_printscreen' ), 'rbtemplate' => 'print-invoice' ), get_the_permalink( $_mainpage ) );
                $_download_invoice = add_query_arg( array( 'dl_pdf' => 'yes', 'wc_case_number' => $case_number, 'screen' => 'print-screen', 'job_id' => $job_id, 'data-security' => wp_create_nonce( 'wcrb_nonce_printscreen' ), 'rbtemplate' => 'print-invoice' ), get_the_permalink( $_mainpage ) );

                $tech_name = "";
                $WCRB_TIME_MANAGEMENT = WCRB_TIME_MANAGEMENT::getInstance();
                $_technician = $WCRB_TIME_MANAGEMENT->return_technician_names( $job_id );

                if ( ! empty( $_technician ) ) {
                    $tech_name = esc_html( $_technician );
                }

                $_customercontent = "";
                if ( ! empty( $_customer_id ) ) {
					$user 			= get_user_by( 'id', $_customer_id );
					$phone_number 	= get_user_meta( $_customer_id, "billing_phone", true );
					$billing_tax 	= get_user_meta( $_customer_id, "billing_tax", true );
					$company 		= get_user_meta( $_customer_id, "billing_company", true );
					
					$first_name		= empty($user->first_name)? "" : $user->first_name;
					$last_name 		= empty($user->last_name)? "" : $user->last_name;
					$theFullName 	= $first_name. ' ' .$last_name;
					$email 			= empty( $user->user_email ) ? "" : $user->user_email;
					$_customercontent .= esc_html( $theFullName );

					if(!empty($phone_number)) {
						$_customercontent .= "<br><strong>". esc_html__( "P", "computer-repair-shop" ) . "</strong>: ".esc_html( $phone_number );
					}
					if ( ! empty( $email ) ) {
						$_customercontent .= "<br><strong>" . esc_html__( "E", "computer-repair-shop" )."</strong>: ".esc_html( $email );	
					}
					if ( ! empty( $company ) ) {
						$_customercontent .= "<br><strong>" . esc_html__( "Company", "computer-repair-shop" ) . "</strong>: " . esc_html( $company );	
					}
					if ( ! empty( $billing_tax ) ) {
						$_customercontent .= "<br><strong>" . esc_html__( "Tax ID", "computer-repair-shop" ) . "</strong>: " . esc_html( $billing_tax );	
					}
				}

				$_devices = '';
				if ( ! empty( $current_devices )  && is_array( $current_devices ) ) {
					$counter = 0;
					foreach( $current_devices as $device_data ) {
						$_devices .= ( $counter != 0 ) ? '<br>' : '';				
						$device_post_id = ( isset( $device_data['device_post_id'] ) ) ? $device_data['device_post_id'] : '';
						$device_id      = ( isset( $device_data['device_id'] ) ) ? $device_data['device_id'] : '';
		
						$_devices .= return_device_label( $device_post_id );
						$_devices .= ( ! empty ( $device_id ) ) ? ' (' . esc_html( $device_id ) . ')' : '';
						$counter++;
					}
				}
				
                $_date_tooltip = '';
                if ( ! empty( $pickup_date ) ) {
                    $pickup_date = date_i18n( $this->_date_format, strtotime( $pickup_date ) );
                    $_date_tooltip .= 'P: = ' . esc_html( $WCRB_DASHBOARD->_pickup_date_label ) . ' ';
                }
                if ( ! empty( $delivery_date ) ) {
					$delivery_date = date_i18n( $this->_date_format, strtotime( $delivery_date ) );
                    $_date_tooltip .= 'D: = ' . esc_html( $WCRB_DASHBOARD->_delivery_date_label ) . ' ';
				}
                if ( ! empty( $next_service_date ) ) {
                    $next_service_date = date_i18n( $this->_date_format, strtotime( $next_service_date ) );
                    $_date_tooltip .= 'N: = ' . esc_html( $WCRB_DASHBOARD->_nextservice_date_label ) . ' ';
                }

                $rows_content .= '<tr class="job_id_'. esc_attr( $job_id ) .' job_status_'. esc_attr( $job_status ) .'">';
                $rows_content .= '<td  class="ps-4" data-label="'. esc_html__( "ID", "computer-repair-shop" ) .'"><a href="'. esc_url( $_edit_link ) .'"><strong>'. esc_html( $_job_id ) .'</a></strong></th>';
                $rows_content .= '<td data-label="'. esc_html( wcrb_get_label( 'casenumber', 'first' ) ) .'/'. esc_html__( 'Tech', 'computer-repair-shop' ) .'">'
                                    . '<a href="'. esc_url( $_edit_link ) .'">' . esc_html( $case_number ) . '</a>' . ( ! empty( $tech_name ) ? '<br><strong class="text-primary">' . esc_html__( 'Tech', 'computer-repair-shop' ) . ': ' . esc_html( $tech_name ) .'</strong>' : '' ) .
                                 '</td>';
                $rows_content .= '<td data-label="'. esc_html__( 'Customer', 'computer-repair-shop' ) .'">' . wp_kses( $_customercontent, $this->_allowedHTML ) . '</td>';
                $rows_content .= '<td data-label="'. esc_html( $WCRB_DASHBOARD->_device_label_plural ) .'">
                                        ' . wp_kses( $_devices, $this->_allowedHTML ) . '
                                   </td>';

                $rows_content .= '<td ' . ( ! empty( $_date_tooltip ) ? 'data-bs-toggle="tooltip" data-bs-title="' . esc_html( $_date_tooltip ) . '"' : '' ) . ' data-label="' . esc_html__( 'Dates', 'computer-repair-shop' ) . '">';
                $rows_content .= ( ! empty( $pickup_date ) ) ? '<strong>'. esc_html__( 'P', 'computer-repair-shop' ) .'</strong>:'. esc_html( $pickup_date ) : '';
                $rows_content .= ( ! empty( $delivery_date ) ) ? '<br><strong>'. esc_html__( 'D', 'computer-repair-shop' ) .'</strong>:'. esc_html( $delivery_date ) : '';
                $rows_content .= ( ! empty( $next_service_date ) ) ? '<br><strong>'. esc_html__( 'N', 'computer-repair-shop' ) .'</strong>:'. esc_html( $next_service_date ) : '';
                $rows_content .= '</td>';

                $rows_content .= '<td data-label="'. esc_html__( 'Total', 'computer-repair-shop' ) .'">
                                    <span class="badge bg-primary bg-gradient d-inline-flex align-items-center px-3 py-2"><strong>' . esc_html( $order_total ) . '</strong></span>
                                  </td>';
                
                // Using Bootstrap Icons
                if ( $estimate_status == 'approved' ) {
                    $_colord = '<span class="badge bg-success bg-gradient d-inline-flex align-items-center px-3 py-2">
                        <i class="bi bi-check-circle-fill me-2"></i>
                        ' . esc_html__( 'Approved', 'computer-repair-shop' ) . '
                    </span>';
                } elseif ( $estimate_status == 'rejected' ) {
                    $_colord = '<span class="badge bg-danger bg-gradient d-inline-flex align-items-center px-3 py-2">
                        <i class="bi bi-x-circle-fill me-2"></i>
                        ' . esc_html__( 'Rejected', 'computer-repair-shop' ) . '
                    </span>';
                } else {
                    $_colord = '<span class="badge bg-warning bg-gradient d-inline-flex align-items-center px-3 py-2">
                        <i class="bi bi-clock-history me-2"></i>
                        ' . esc_html__( 'Pending', 'computer-repair-shop' ) . '
                    </span>';
                }
                $rows_content .= '<td data-label="'. esc_html__( 'Status', 'computer-repair-shop' ) .'">
                                    ' . wp_kses( $_colord, $this->_allowedHTML ) . '
                                  </td>';
                
                $rows_content .= '<td data-label="'. esc_html__( 'Actions', 'computer-repair-shop' ) .'" class="text-end pe-4">
                                    <div class="dropdown">
                                        <button class="btn btn-outline-primary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                            <i class="bi bi-gear me-1"></i> '. esc_html__( 'Actions', 'computer-repair-shop' ) .'
                                        </button>
                                        <ul class="dropdown-menu shadow-sm">';

                $rows_content .=            '<li><a class="dropdown-item" href="'. esc_url( $_print_invoice ) .'" target="_blank">
                                                <i class="bi bi-printer text-secondary me-2"></i>'. esc_html__("Print Estimate", "computer-repair-shop") .'</a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item" href="'. esc_url( $_download_invoice ) .'" target="_blank">
                                                    <i class="bi bi-file-earmark-pdf text-danger me-2"></i>'. esc_html__( 'Download PDF', 'computer-repair-shop' ) .'
                                                </a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item" href="'. esc_url( $_email_invoice ) .'" target="_blank">
                                                    <i class="bi bi-envelope text-info me-2"></i>'. ( ( $user_role_string == '_technician' ) ? esc_html__( 'Email Customer', 'computer-repair-shop' ) : esc_html__( 'Email Yourself', 'computer-repair-shop' ) ) .'
                                                </a>
                                            </li>';
                if ( $user_role_string != '_technician' && $estimate_status != 'approved' && $estimate_status != 'rejected' ) : 
                    $case_number   = get_post_meta( $job_id, '_case_number', true );
                    $appro_params  = array( 'estimate_id' => $job_id, 'case_number' => $case_number, 'choice' => 'approved' );
                    $reje_params   = array( 'estimate_id' => $job_id, 'case_number' => $case_number, 'choice' => 'rejected' );
                    
                    $approve_url = add_query_arg( $appro_params, $page_link );
                    $reject_url = add_query_arg( $reje_params, $page_link );

                    $rows_content .= '<li><hr class="dropdown-divider"></li>';
                    $rows_content .= '<li>
                                        <a class="dropdown-item" href="'. esc_url( $approve_url ) .'"><i class="bi bi-files text-warning me-2"></i>'. esc_html__( 'Approve Estimate', 'computer-repair-shop' ) .'</a></li>
                                      <li>
                                        <a class="dropdown-item" href="'. esc_url( $reject_url ) .'"><i class="bi bi-pencil-square text-primary me-2"></i>'. esc_html__( 'Reject Estimate', 'computer-repair-shop' ) .'</a></li>';
                endif; 

                $rows_content .= '<li><hr class="dropdown-divider"></li>';
                if ( $user_role_string == '_technician' ) :                                           
                    $rows_content .= '<li>
                                                <a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#wcrbduplicatejobfront" recordid="'. esc_attr( $job_id ) .'" data-security="'. wp_create_nonce( 'wcrb_nonce_duplicate_job' ) .'">
                                                    <i class="bi bi-files text-warning me-2"></i>'. esc_html__( 'Duplicate Estimate', 'computer-repair-shop' ) .'
                                                </a>
                                            </li>
                                            
                                            <li><a class="dropdown-item" href="'. esc_url( $_edit_link ) .'"><i class="bi bi-pencil-square text-primary me-2"></i>'. esc_html__( 'Edit', 'computer-repair-shop' ) .'</a></li>';
                else :
                    $rows_content .= '<li>
                                                <a class="dropdown-item" href="'. esc_url( $_edit_link ) .'">
                                                    <i class="bi bi-files text-warning me-2"></i>'. esc_html__( 'Add message/files', 'computer-repair-shop' ) .'
                                                </a>
                                            </li>
                                            
                                            <li><a class="dropdown-item" href="'. esc_url( $_edit_link ) .'"><i class="bi bi-pencil-square text-primary me-2"></i>'. esc_html__( 'View Job', 'computer-repair-shop' ) .'</a></li>';
                endif;

                $rows_content .= '
                                        </ul>
                                    </div>
                                  </td>
                                </tr>';
            endwhile;
        else:
            $rows_content .= '<tr><td colspan="10">' . esc_html__( 'No job found!', 'computer-repair-shop' ) . '</td></tr>';
        endif;

        wp_reset_postdata();

        // Pagination data
        $total_jobs = $jobs_query->found_posts;
        $total_pages = ceil( $total_jobs / $jobs_per_page );

        // Showing text
        $showing_start = $offset + 1;
        $showing_end = min( $offset + $jobs_per_page, $total_jobs );

        $current_url = add_query_arg( $_GET, get_the_permalink() );
        
        // Generate pagination HTML
        $pagination_content = '<div class="card-footer">';
        $pagination_content .= '<div class="d-flex justify-content-between align-items-center">';
        $pagination_content .= '<div class="text-muted">';
        $pagination_content .= sprintf( 
/* translators: 1: index of the first job shown, 2: index of the last job shown, 3: total number of jobs */ esc_html__( 'Showing %1$s to %2$s of %3$s jobs', 'computer-repair-shop' ),
            $showing_start,
            $showing_end,
            $total_jobs
        );
        $pagination_content .= '</div>';
        
        if ( $total_pages > 1 ) {
            $pagination_content .= '<nav><ul class="pagination mb-0">';
            
            // Previous button
            if ( $current_page > 1 ) {
                $prev_url = add_query_arg( 'jobs_page', $current_page - 1, $current_url );
                $pagination_content .= '<li class="page-item"><a class="page-link" href="' . esc_url( $prev_url ) . '"><i class="bi bi-chevron-left"></i></a></li>';
            } else {
                $pagination_content .= '<li class="page-item disabled"><a class="page-link" href="#" tabindex="-1" aria-disabled="true"><i class="bi bi-chevron-left"></i></a></li>';
            }

            // Page numbers
            for ( $i = 1; $i <= $total_pages; $i++ ) {
                if ( $i == 1 || $i == $total_pages || ( $i >= $current_page - 2 && $i <= $current_page + 2 ) ) {
                    $page_url = add_query_arg( 'jobs_page', $i, $current_url );
                    $active_class = ( $i == $current_page ) ? ' active' : '';
                    $pagination_content .= '<li class="page-item' . $active_class . '"><a class="page-link" href="' . esc_url( $page_url ) . '">' . $i . '</a></li>';
                } elseif ( $i == $current_page - 3 || $i == $current_page + 3 ) {
                    $pagination_content .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
                }
            }

            // Next button
            if ( $current_page < $total_pages ) {
                $next_url = add_query_arg( 'jobs_page', $current_page + 1, $current_url );
                $pagination_content .= '<li class="page-item"><a class="page-link" href="' . esc_url( $next_url ) . '"><i class="bi bi-chevron-right"></i></a></li>';
            } else {
                $pagination_content .= '<li class="page-item disabled"><a class="page-link" href="#"><i class="bi bi-chevron-right"></i></a></li>';
            }
            
            $pagination_content .= '</ul></nav>';
        }
        
        $pagination_content .= '</div>';
        $pagination_content .= '</div>';

        return array(
            'rows' => $rows_content,
            'pagination' => $pagination_content
        );
    }

    function list_estimates_card_view( $arguments = array() ) {
        if ( ! is_user_logged_in() ) {
            return array(
                'rows' => esc_html__( 'You are not logged in.', 'computer-repair-shop' ),
                'pagination' => ''
            );
        }

        $_mainpage = get_queried_object_id();
        $WCRB_DASHBOARD = WCRB_MYACCOUNT_DASHBOARD::getInstance();

        $loadAllEstimates = 'NO';

        // Determine user role
        if ( 'customer' === $this->_user_role ) {
            $user_role_string = '_customer';
            // Include draft: bookings start as drafts, so the customer must see
            // their own before staff review. The _customer meta filter below
            // limits this to records that belong to them.
            $_jobstatuses = array( 'publish', 'pending', 'draft', 'future' );
        } elseif ( 'technician' === $this->_user_role ) {
            $user_role_string = '_technician';
            $_jobstatuses = array( 'publish', 'pending', 'draft', 'private', 'future' );
        } elseif ( 'administrator' === $this->_user_role || 'store_manager' === $this->_user_role ) {
            $user_role_string = '_technician';
            $loadAllEstimates = 'YES';
            $_jobstatuses = array( 'publish', 'pending', 'draft', 'private', 'future' );
        } else {
            $user_role_string = '_customer';
            $_jobstatuses = array( 'publish', 'pending', 'draft', 'future' );
        }

        // Build user-specific meta query
        if ( $user_role_string == '_technician' ) {
            $meta_query_b = array(
                'relation' => 'OR',
                array(
                    'key'     => '_technician',
                    'value'   => $this->_user_id,
                    'compare' => '=',
                    'type'    => 'NUMERIC',
                ),
                array(
                    'key'     => '_technician',
                    'value'   => '"' . $this->_user_id . '"',
                    'compare' => 'LIKE',
                    'type'    => 'CHAR',
                )
            );
        } else {
            $meta_query_b = array(
                'key'     => $user_role_string,
                'value'   => $this->_user_id,
                'compare' => '=',
            );
        }
        
        $meta_query_b = ( $loadAllEstimates == 'YES' ) ? array() : $meta_query_b;

        // Pagination setup
        $estimates_per_page = 12;
        $current_page = isset( $_GET['estimates_page'] ) ? max( 1, intval( $_GET['estimates_page'] ) ) : 1;
        $offset = ( $current_page - 1 ) * $estimates_per_page;

        // Initialize meta query array
        $meta_query_arr = array();

        // Only add user role filter if not loading all estimates
        if ( $loadAllEstimates != 'YES' ) {
            $meta_query_arr[] = $meta_query_b;
        }

        // Filter: Estimate Status (unique to estimates) - Pending is the default.
        $estimate_status_filter = isset( $_GET['estimate_status'] ) ? sanitize_text_field( wp_unslash( $_GET['estimate_status'] ) ) : '';
        if ( ! in_array( $estimate_status_filter, array( 'pending', 'approved', 'rejected', 'all' ), true ) ) {
            $estimate_status_filter = 'pending';
        }

        if ( 'all' !== $estimate_status_filter ) {
            if ( 'pending' === $estimate_status_filter ) {
                $meta_query_arr[] = array(
                    'key'     => '_wc_estimate_status',
                    'compare' => 'NOT EXISTS',
                );
            } else {
                $meta_query_arr[] = array(
                    'key'     => '_wc_estimate_status',
                    'value'   => $estimate_status_filter,
                    'compare' => '=',
                );
            }
        }

        // Filter: Store
        if ( isset( $_GET["wc_store"] ) && ! empty( $_GET["wc_store"] ) && $_GET["wc_store"] != 'all' ) {
            $meta_query_arr[] = array(
                'key'     => '_store_id',
                'value'   => sanitize_text_field( $_GET['wc_store'] ),
                'compare' => '=',
            );
        }

        // Filter: Customer
        if ( isset( $_GET["job_customer"] ) && ! empty( $_GET["job_customer"] ) && $_GET["job_customer"] != 'all' ) {
            $meta_query_arr[] = array(
                'key'     => '_customer',
                'value'   => intval( $_GET['job_customer'] ),
                'compare' => '=',
            );
        }

        // Filter: Technician
        if ( isset( $_GET["job_technician"] ) && ! empty( $_GET["job_technician"] ) && $_GET["job_technician"] != 'all' ) {
            $technician_id = intval( $_GET['job_technician'] );
            $meta_query_arr[] = array(
                'relation' => 'OR',
                array(
                    'key'     => '_technician',
                    'value'   => $technician_id,
                    'compare' => '=',
                    'type'    => 'NUMERIC',
                ),
                array(
                    'key'     => '_technician',
                    'value'   => '"' . $technician_id . '"',
                    'compare' => 'LIKE',
                    'type'    => 'CHAR',
                )
            );
        }

        // Filter: Device Post ID
        if ( isset( $_GET["device_post_id"] ) && ! empty( $_GET["device_post_id"] ) && $_GET["device_post_id"] != 'All' ) {
            $device_post_id = sanitize_text_field( $_GET['device_post_id'] );
            $meta_query_arr[] = array(
                'key'     => '_wc_device_data',
                'value'   => '"device_post_id";s:' . strlen($device_post_id) . ':"' . $device_post_id . '"',
                'compare' => 'LIKE',
            );
        }

        // Global Search Functionality
        if ( isset( $_GET['searchinput'] ) && ! empty( $_GET['searchinput'] ) ) {
            $search_term = sanitize_text_field( $_GET['searchinput'] );
            
            $search_meta_query = array(
                'relation' => 'OR',
                array(
                    'key' => '_case_number',
                    'value' => $search_term,
                    'compare' => 'LIKE'
                ),
                array(
                    'key' => '_wc_device_data',
                    'value' => sprintf( ':"%s";', $search_term ),
                    'compare' => 'RLIKE',
                    'type'    => 'CHAR',
                ),
                array(
                    'key' => '_case_detail',
                    'value' => $search_term,
                    'compare' => 'LIKE'
                ),
                array(
                    'key' => '_customer_label',
                    'value' => $search_term,
                    'compare' => 'LIKE'
                ),
                array(
                    'key' => '_wcrb_job_id',
                    'value' => ltrim( $search_term, '0' ),
                    'compare' => 'LIKE'
                ),
                array(
                    'key' => '_order_id',
                    'value' => $search_term,
                    'compare' => 'LIKE'
                ),
            );
            
            if ( $this->is_date_like( $search_term ) ) {
                $search_meta_query[] = array(
                    'key' => '_pickup_date',
                    'value' => $search_term,
                    'compare' => 'LIKE'
                );
                $search_meta_query[] = array(
                    'key' => '_next_service_date',
                    'value' => $search_term,
                    'compare' => 'LIKE'
                );
                $search_meta_query[] = array(
                    'key' => '_delivery_date',
                    'value' => $search_term,
                    'compare' => 'LIKE'
                );
            }
            
            if ( ! empty( $meta_query_arr ) ) {
                $meta_query_arr = array(
                    'relation' => 'AND',
                    $meta_query_arr,
                    $search_meta_query
                );
            } else {
                $meta_query_arr = $search_meta_query;
            }
        }

        // WordPress Query for Estimates
        $estimates_args = array(
            'post_type'      => 'rep_estimates',
            'orderby'        => 'id',
            'order'          => 'DESC',
            'posts_per_page' => $estimates_per_page,
            'offset'         => $offset,
            'post_status'    => $_jobstatuses,
        );

        // Add meta query only if we have meta queries
        if ( ! empty( $meta_query_arr ) ) {
            $estimates_args['meta_query'] = $meta_query_arr;
        }

        $estimates_query = new WP_Query( $estimates_args );
        $cards_content = '';
        $pagination_content = '';

        // Get approval/rejection page link
        $selected_page = get_option( 'wc_rb_status_check_page_id' );
        $page_link     = get_the_permalink( $selected_page );

        if ( $estimates_query->have_posts() ) :
            $cards_content .= '<div class="row g-3 p-3">';
            
            while( $estimates_query->have_posts() ) :
                $estimates_query->the_post();

                $estimate_id = $estimates_query->post->ID;
                $_customer_id    = get_post_meta( $estimate_id, '_customer', true );
                $case_number     = get_post_meta( $estimate_id, '_case_number', true ); 
                $estimate_status = get_post_meta( $estimate_id, '_wc_estimate_status', true );
                $order_total     = wc_order_grand_total( $estimate_id, 'grand_total' );
                $order_total_fmt = wc_cr_currency_format( $order_total );
                $current_devices = get_post_meta( $estimate_id, '_wc_device_data', true );
                $created_date    = get_the_date( $this->_date_format, $estimate_id );
                $expiry_date     = get_post_meta( $estimate_id, '_estimate_expiry_date', true );
                
                // Format expiry date if exists
                if ( ! empty( $expiry_date ) ) {
                    $expiry_date = date_i18n( $this->_date_format, strtotime( $expiry_date ) );
                }

                // Edit Links
                // Staff edit the estimate in the front-end estimate editor
                // (screen=edit-estimate); customers keep the read-only view.
                $_edit_link = add_query_arg( array( 'screen' => 'edit-estimate', 'job_id' => $estimate_id ), get_the_permalink( $_mainpage ) );
                if ( $user_role_string != '_technician' ) {
                    $_edit_link = add_query_arg( array( 'addms_viewjob' => 'yes', 'wc_case_number' => $case_number, 'screen' => 'print-screen', 'job_id' => $estimate_id, 'order_id' => $estimate_id, 'data-security' => wp_create_nonce( 'wcrb_nonce_printscreen' ), 'rbtemplate' => 'customer_job' ), get_the_permalink( $_mainpage ) );
                }

                $_print_estimate = add_query_arg( array( 'wc_case_number' => $case_number, 'screen' => 'print-screen', 'job_id' => $estimate_id, 'data-security' => wp_create_nonce( 'wcrb_nonce_printscreen' ), 'rbtemplate' => 'print-invoice' ), get_the_permalink( $_mainpage ) );
                $_download_pdf   = add_query_arg( array( 'dl_pdf' => 'yes', 'wc_case_number' => $case_number, 'screen' => 'print-screen', 'job_id' => $estimate_id, 'data-security' => wp_create_nonce( 'wcrb_nonce_printscreen' ), 'rbtemplate' => 'print-invoice' ), get_the_permalink( $_mainpage ) );
                $_email_estimate = add_query_arg( array( 'email_customer' => 'yes', 'wc_case_number' => $case_number, 'screen' => 'print-screen', 'job_id' => $estimate_id, 'data-security' => wp_create_nonce( 'wcrb_nonce_printscreen' ), 'rbtemplate' => 'print-invoice' ), get_the_permalink( $_mainpage ) );

                // Format customer info
                $customer_name = "";
                if ( ! empty( $_customer_id ) ) {
                    $user = get_user_by( 'id', $_customer_id );
                    $first_name = empty($user->first_name) ? "" : $user->first_name;
                    $last_name = empty($user->last_name) ? "" : $user->last_name;
                    $customer_name = $first_name . ' ' . $last_name;
                }

                // Format devices
                $primary_device = "";
                $device_icon = "bi-file-earmark-text"; // Document icon for estimates
                if ( ! empty( $current_devices ) && is_array( $current_devices ) ) {
                    $first_device = reset( $current_devices );
                    $device_post_id = isset( $first_device['device_post_id'] ) ? $first_device['device_post_id'] : '';
                    $primary_device = return_device_label( $device_post_id );
                    
                    // Determine icon based on device type
                    if ( stripos( $primary_device, 'phone' ) !== false || stripos( $primary_device, 'iphone' ) !== false ) {
                        $device_icon = "bi-phone";
                    } elseif ( stripos( $primary_device, 'tablet' ) !== false || stripos( $primary_device, 'ipad' ) !== false ) {
                        $device_icon = "bi-tablet";
                    } elseif ( stripos( $primary_device, 'laptop' ) !== false || stripos( $primary_device, 'macbook' ) !== false ) {
                        $device_icon = "bi-laptop";
                    } elseif ( stripos( $primary_device, 'desktop' ) !== false || stripos( $primary_device, 'pc' ) !== false ) {
                        $device_icon = "bi-pc";
                    }
                }

                // Format estimate status badge
                $status_badge = '';
                $status_color = '';
                
                if ( $estimate_status == 'approved' ) {
                    $status_badge = '<span class="badge bg-success bg-gradient d-inline-flex align-items-center px-2 py-1">
                        <i class="bi bi-check-circle-fill me-1"></i>
                        ' . esc_html__( 'Approved', 'computer-repair-shop' ) . '
                    </span>';
                    $status_color = 'success';
                } elseif ( $estimate_status == 'rejected' ) {
                    $status_badge = '<span class="badge bg-danger bg-gradient d-inline-flex align-items-center px-2 py-1">
                        <i class="bi bi-x-circle-fill me-1"></i>
                        ' . esc_html__( 'Rejected', 'computer-repair-shop' ) . '
                    </span>';
                    $status_color = 'danger';
                } else {
                    $status_badge = '<span class="badge bg-warning bg-gradient d-inline-flex align-items-center px-2 py-1">
                        <i class="bi bi-clock-history me-1"></i>
                        ' . esc_html__( 'Pending', 'computer-repair-shop' ) . '
                    </span>';
                    $status_color = 'warning';
                }

                $cards_content .= '<div class="col-xl-3 col-lg-4 col-md-6">';
                $cards_content .= '<div class="card h-100 estimate-card border">';
                
                // Card Header with estimate ID and status
                $cards_content .= '<div class="card-header d-flex justify-content-between align-items-center py-2">';
                $cards_content .= '<strong class="text-primary">EST-' . esc_html( $estimate_id ) . '</strong>';
                $cards_content .= wp_kses( $status_badge, $this->_allowedHTML );
                $cards_content .= '</div>';
                
                // Card Body
                $cards_content .= '<div class="card-body">';
                
                // Device Info
                $cards_content .= '<div class="d-flex align-items-start mb-3">';
                $cards_content .= '<span class="device-icon me-3">';
                $cards_content .= '<i class="bi ' . esc_attr( $device_icon ) . ' display-6 text-primary"></i>';
                $cards_content .= '</span>';
                $cards_content .= '<div>';
                $cards_content .= '<h6 class="card-title mb-1">' . esc_html( $primary_device ?: 'No Device' ) . '</h6>';
                $cards_content .= '<p class="text-muted small mb-0">' . esc_html( $case_number ) . '</p>';
                $cards_content .= '</div>';
                $cards_content .= '</div>';
                
                // Estimate Meta
                $cards_content .= '<div class="estimate-meta">';
                
                $cards_content .= '<div class="d-flex justify-content-between mb-2">';
                $cards_content .= '<span class="text-muted">' . esc_html__( 'Customer', 'computer-repair-shop' ) . ':</span>';
                $cards_content .= '<span class="fw-semibold text-truncate ms-2" style="max-width: 120px;">' . esc_html( $customer_name ) . '</span>';
                $cards_content .= '</div>';
                
                $cards_content .= '<div class="d-flex justify-content-between mb-2">';
                $cards_content .= '<span class="text-muted">' . esc_html__( 'Created', 'computer-repair-shop' ) . ':</span>';
                $cards_content .= '<span class="fw-semibold">' . esc_html( $created_date ) . '</span>';
                $cards_content .= '</div>';
                
                if ( ! empty( $expiry_date ) ) {
                    $cards_content .= '<div class="d-flex justify-content-between mb-2">';
                    $cards_content .= '<span class="text-muted">' . esc_html__( 'Expires', 'computer-repair-shop' ) . ':</span>';
                    $cards_content .= '<span class="fw-semibold">' . esc_html( $expiry_date ) . '</span>';
                    $cards_content .= '</div>';
                }
                
                $cards_content .= '<div class="d-flex justify-content-between mb-2">';
                $cards_content .= '<span class="text-muted">' . esc_html__( 'Amount', 'computer-repair-shop' ) . ':</span>';
                $cards_content .= '<span class="fw-semibold text-primary">' . esc_html( $order_total_fmt ) . '</span>';
                $cards_content .= '</div>';

                if ( $estimate_status == 'rejected' ) {
                    $rejection_reason = get_post_meta( $estimate_id, '_wc_estimate_rejection_reason', true );

                    if ( ! empty( $rejection_reason ) ) {
                        $cards_content .= '<div class="alert alert-danger py-2 px-2 mt-3 mb-0 small">';
                        $cards_content .= '<strong>' . esc_html__( 'Rejection reason', 'computer-repair-shop' ) . ':</strong><br>';
                        $cards_content .= nl2br( esc_html( $rejection_reason ) );
                        $cards_content .= '</div>';
                    }
                }
                
                $cards_content .= '</div>'; // .estimate-meta
                
                $cards_content .= '</div>'; // .card-body
                
                // Card Footer with action buttons
                $cards_content .= '<div class="card-footer bg-transparent border-top-0 pt-0">';
                
                if ( $user_role_string == '_technician' ) :
                    // Technician actions
                    $cards_content .= '<div class="btn-group w-100">';
                    $cards_content .= '<a href="' . esc_url( $_edit_link ) . '" class="btn btn-outline-primary btn-sm">';
                    $cards_content .= '<i class="bi bi-eye me-1"></i>' . esc_html__( 'View', 'computer-repair-shop' );
                    $cards_content .= '</a>';
                    $cards_content .= '<a href="' . esc_url( $_edit_link ) . '" class="btn btn-outline-secondary btn-sm">';
                    $cards_content .= '<i class="bi bi-pencil me-1"></i>' . esc_html__( 'Edit', 'computer-repair-shop' );
                    $cards_content .= '</a>';
                    $cards_content .= '<a href="' . esc_url( $_print_estimate ) . '" target="_blank" class="btn btn-outline-info btn-sm" target="_blank">';
                    $cards_content .= '<i class="bi bi-printer me-1"></i>';
                    $cards_content .= '</a>';
                    $cards_content .= '</div>';
                else :
                    // Customer actions
                    if ( empty( $estimate_status ) || $estimate_status == 'pending' ) :
                        $cards_content .= '<div class="d-grid gap-2">';
                        
                        // Approve/Reject buttons for pending estimates
                        $approve_params = array( 'estimate_id' => $estimate_id, 'case_number' => $case_number, 'choice' => 'approved' );
                        $reject_params = array( 'estimate_id' => $estimate_id, 'case_number' => $case_number, 'choice' => 'rejected' );
                        $approve_url = add_query_arg( $approve_params, $page_link );
                        $reject_url = add_query_arg( $reject_params, $page_link );
                        
                        $cards_content .= '<div class="btn-group w-100">';
                        $cards_content .= '<a href="' . esc_url( $approve_url ) . '" class="btn btn-success btn-sm">';
                        $cards_content .= '<i class="bi bi-check-circle me-1"></i>' . esc_html__( 'Approve', 'computer-repair-shop' );
                        $cards_content .= '</a>';
                        $cards_content .= '<a href="' . esc_url( $reject_url ) . '" class="btn btn-danger btn-sm">';
                        $cards_content .= '<i class="bi bi-x-circle me-1"></i>' . esc_html__( 'Reject', 'computer-repair-shop' );
                        $cards_content .= '</a>';
                        $cards_content .= '</div>';
                        
                        $cards_content .= '<div class="btn-group w-100 mt-1">';
                        $cards_content .= '<a href="' . esc_url( $_print_estimate ) . '" target="_blank" class="btn btn-outline-info btn-sm" target="_blank">';
                        $cards_content .= '<i class="bi bi-printer me-1"></i>' . esc_html__( 'Print', 'computer-repair-shop' );
                        $cards_content .= '</a>';
                        $cards_content .= '<a href="' . esc_url( $_download_pdf ) . '" target="_blank" class="btn btn-outline-warning btn-sm" target="_blank">';
                        $cards_content .= '<i class="bi bi-download me-1"></i>' . esc_html__( 'PDF', 'computer-repair-shop' );
                        $cards_content .= '</a>';
                        $cards_content .= '</div>';
                        
                        $cards_content .= '</div>';
                    else :
                        // View only for approved/rejected estimates
                        $cards_content .= '<div class="btn-group w-100">';
                        $cards_content .= '<a href="' . esc_url( $_edit_link ) . '" class="btn btn-outline-primary btn-sm">';
                        $cards_content .= '<i class="bi bi-eye me-1"></i>' . esc_html__( 'View', 'computer-repair-shop' );
                        $cards_content .= '</a>';
                        $cards_content .= '<a href="' . esc_url( $_print_estimate ) . '" target="_blank" class="btn btn-outline-info btn-sm" target="_blank">';
                        $cards_content .= '<i class="bi bi-printer me-1"></i>' . esc_html__( 'Print', 'computer-repair-shop' );
                        $cards_content .= '</a>';
                        $cards_content .= '<a href="' . esc_url( $_download_pdf ) . '" target="_blank" class="btn btn-outline-warning btn-sm" target="_blank">';
                        $cards_content .= '<i class="bi bi-download me-1"></i>' . esc_html__( 'PDF', 'computer-repair-shop' );
                        $cards_content .= '</a>';
                        $cards_content .= '</div>';
                    endif;
                endif;
                
                $cards_content .= '</div>'; // .card-footer
                
                $cards_content .= '</div>'; // .card
                $cards_content .= '</div>'; // .col

            endwhile;
            
            $cards_content .= '</div>'; // .row
        else:
            $cards_content .= '<div class="col-12 text-center py-5">';
            $cards_content .= '<i class="bi bi-file-earmark-text display-1 text-muted"></i>';
            $cards_content .= '<h4 class="text-muted mt-3">' . esc_html__( 'No estimates found!', 'computer-repair-shop' ) . '</h4>';
            $cards_content .= '</div>';
        endif;

        wp_reset_postdata();

        // Pagination
        $total_estimates = $estimates_query->found_posts;
        $total_pages = ceil( $total_estimates / $estimates_per_page );

        $showing_start = $offset + 1;
        $showing_end = min( $offset + $estimates_per_page, $total_estimates );

        $current_url = add_query_arg( $_GET, get_the_permalink() );
        
        $pagination_content = '<div class="card-footer">';
        $pagination_content .= '<div class="d-flex justify-content-between align-items-center">';
        $pagination_content .= '<div class="text-muted">';
        $pagination_content .= sprintf( 
/* translators: 1: index of the first estimate shown, 2: index of the last estimate shown, 3: total number of estimates */ esc_html__( 'Showing %1$s to %2$s of %3$s estimates', 'computer-repair-shop' ),
            $showing_start,
            $showing_end,
            $total_estimates
        );
        $pagination_content .= '</div>';
        
        if ( $total_pages > 1 ) {
            $pagination_content .= '<nav><ul class="pagination mb-0">';
            
            // Previous button
            if ( $current_page > 1 ) {
                $prev_url = add_query_arg( 'estimates_page', $current_page - 1, $current_url );
                $pagination_content .= '<li class="page-item"><a class="page-link" href="' . esc_url( $prev_url ) . '"><i class="bi bi-chevron-left"></i></a></li>';
            } else {
                $pagination_content .= '<li class="page-item disabled"><a class="page-link" href="#" tabindex="-1" aria-disabled="true"><i class="bi bi-chevron-left"></i></a></li>';
            }

            // Page numbers
            for ( $i = 1; $i <= $total_pages; $i++ ) {
                if ( $i == 1 || $i == $total_pages || ( $i >= $current_page - 2 && $i <= $current_page + 2 ) ) {
                    $page_url = add_query_arg( 'estimates_page', $i, $current_url );
                    $active_class = ( $i == $current_page ) ? ' active' : '';
                    $pagination_content .= '<li class="page-item' . $active_class . '"><a class="page-link" href="' . esc_url( $page_url ) . '">' . $i . '</a></li>';
                } elseif ( $i == $current_page - 3 || $i == $current_page + 3 ) {
                    $pagination_content .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
                }
            }

            // Next button
            if ( $current_page < $total_pages ) {
                $next_url = add_query_arg( 'estimates_page', $current_page + 1, $current_url );
                $pagination_content .= '<li class="page-item"><a class="page-link" href="' . esc_url( $next_url ) . '"><i class="bi bi-chevron-right"></i></a></li>';
            } else {
                $pagination_content .= '<li class="page-item disabled"><a class="page-link" href="#"><i class="bi bi-chevron-right"></i></a></li>';
            }
            
            $pagination_content .= '</ul></nav>';
        }
        
        $pagination_content .= '</div>';
        $pagination_content .= '</div>';

        return array(
            'rows' => $cards_content,
            'pagination' => $pagination_content
        );
    }

    /**
     * Check if a string looks like a date
     */
    private function is_date_like( $string ) {
        // Common date patterns
        $date_patterns = array(
            '/\d{1,2}[\/\-]\d{1,2}[\/\-]\d{2,4}/', // MM/DD/YYYY or DD-MM-YY
            '/\d{4}[\/\-]\d{1,2}[\/\-]\d{1,2}/',   // YYYY-MM-DD
            '/\d{1,2}[\/\-]\d{1,2}/',              // MM/DD or DD-MM
            '/\d{4}/',                             // YYYY
        );
        
        foreach ( $date_patterns as $pattern ) {
            if ( preg_match( $pattern, $string ) ) {
                return true;
            }
        }
        
        return false;
    }

    function return_jobs_count_by_status_array() {
        global $wpdb;

        $_return_array = array();

        //Table
        $computer_repair_job_status = $wpdb->prefix.'wc_cr_job_status';

        $select_query 	= "SELECT * FROM `".$computer_repair_job_status."` WHERE `status_status`='active' ORDER BY `status_name` ASC";
        $select_results = $wpdb->get_results( $select_query ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
        
        foreach($select_results as $result) {
            $status_label = $result->status_name;
            $status_slug  = $result->status_slug;
            $number_jobs  = wcrb_count_jobs_by_status( $result->status_slug, 'frontend' );

            $_return_array[] = array(
                'status_name' => $status_label,
                'status_slug' => $status_slug,
                'jobs_count' => $number_jobs
            );
        } //End Foreach

        return $_return_array;
    }

    /**
     * Export the records of the current list.
     *
     * CSV / Excel / PDF write one readable overview row per job (spreadsheets
     * and quick backups). Whole-record files meant for the import are produced
     * by export_single().
     */
    function export_jobs( $arguments = array() ) {
        if ( ! is_user_logged_in() ) {
            wp_die( esc_html__( 'You are not logged in.', 'computer-repair-shop' ) );
        }

        // Check export type
        $export_type = isset( $_GET['export'] ) ? sanitize_text_field( $_GET['export'] ) : 'csv';

        if ( ! in_array( $export_type, array( 'csv', 'excel', 'pdf' ) ) ) {
            wp_die( esc_html__( 'Invalid export type.', 'computer-repair-shop' ) );
        }

        $is_estimate = $this->is_estimates_screen();
        $file_base   = ( $is_estimate ? 'estimates' : 'jobs' ) . '-export-' . gmdate( 'Y-m-d' );

        // Set headers based on export type
        switch( $export_type ) {
            case 'csv':
                header( 'Content-Type: text/csv; charset=utf-8' );
                header( 'Content-Disposition: attachment; filename=' . $file_base . '.csv' );
                break;
            case 'excel':
                header( 'Content-Type: application/vnd.ms-excel; charset=utf-8' );
                header( 'Content-Disposition: attachment; filename=' . $file_base . '.xls' );
                break;
            case 'pdf':
                // We'll handle PDF separately as it requires different approach
                $this->generate_pdf_export();
                exit;
        }

        $rows = $this->get_jobs_for_export( $arguments );

        if ( empty( $rows ) ) {
            wp_die( esc_html__( 'No records found to export.', 'computer-repair-shop' ) );
        }

        // Create output stream
        $output = fopen( 'php://output', 'w' );

        // Add BOM for UTF-8
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fputs -- php://output is the HTTP response stream, not a file; WP_Filesystem cannot write it.
        fputs( $output, chr( 0xEF ) . chr( 0xBB ) . chr( 0xBF ) );

        // Output headers
        // Explicit escape character: PHP 8.4 deprecates omitting it.
        fputcsv( $output, array_keys( $rows[0] ), ',', '"', '\\' );

        // Output data (in the column order of the header row)
        $columns = array_keys( $rows[0] );
        foreach ( $rows as $row ) {
            $line = array();
            foreach ( $columns as $column ) {
                $value = isset( $row[ $column ] ) ? $row[ $column ] : '';

                // Keep the cell readable: a spreadsheet would otherwise run it as a formula.
                if ( is_string( $value ) && '' !== $value && in_array( $value[0], array( '=', '+', '-', '@' ), true ) ) {
                    $value = "'" . $value;
                }

                $line[] = $value;
            }
            fputcsv( $output, $line, ',', '"', '\\' );
        }

        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- php://output is the HTTP response stream, not a file.
        fclose( $output );
        exit;
    }

    /**
     * True while the estimates screen (list or card view) is being displayed.
     *
     * @return bool
     */
    private function is_estimates_screen() {
        return isset( $_GET['screen'] ) && in_array( $_GET['screen'], array( 'estimates', 'estimates_card' ), true );
    }

    /**
     * Overview rows of the current list, for the CSV / Excel / PDF export.
     *
     * Uses the same records and filters as the list itself.
     */
    function get_jobs_for_export( $arguments = array() ) {
        $is_estimate = $this->is_estimates_screen();
        $rows        = array();
        $transfer    = class_exists( 'WCRB_JOB_TRANSFER' ) ? WCRB_JOB_TRANSFER::getInstance() : null;

        foreach ( $this->query_export_posts( $is_estimate ? 'rep_estimates' : 'rep_jobs' ) as $post_id ) {
            if ( ! $transfer ) {
                return array();
            }

            $summary = $transfer->summarise( $post_id );

            if ( $is_estimate ) {
                $rows[] = array(
                    'Case Number'    => $summary['case_number'],
                    'Customer'       => $summary['customer_name'],
                    'Email'          => $summary['customer_email'],
                    'Phone'          => $summary['customer_phone'],
                    'Devices'        => $summary['devices'],
                    'Created'        => $summary['created'],
                    'Estimate Status' => (string) get_post_meta( $post_id, '_wc_estimate_status', true ),
                    'Total'          => wc_cr_currency_format( wc_order_grand_total( $post_id, 'grand_total' ) ),
                );
                continue;
            }

            $rows[] = array(
                'Job ID'            => $summary['job_number'],
                'Case Number'       => $summary['case_number'],
                'Customer'          => $summary['customer_name'],
                'Technician'        => $summary['technicians'],
                'Devices'           => $summary['devices'],
                'Order Date'        => $summary['created'],
                'Pickup Date'       => $summary['pickup_date'],
                'Delivery Date'     => $summary['delivery_date'],
                'Next Service Date' => $summary['next_service'],
                'Job Status'        => $summary['status'],
                'Payment Status'    => $summary['payment_status'],
                'Order Total'       => wc_cr_currency_format( wc_order_grand_total( $post_id, 'grand_total' ) ),
                'Balance'           => wc_cr_currency_format( wc_order_grand_total( $post_id, 'balance' ) ),
                'Priority'          => $summary['priority'],
            );
        }

        return $rows;
    }

    /**
     * IDs of the records the current user may see in the list, with the same
     * filters applied (no pagination).
     *
     * @param string $post_type rep_jobs or rep_estimates.
     * @return array<int,int>
     */
    private function query_export_posts( $post_type ) {
        $meta_query = array();

        // Role scope, identical to list_jobs() / list_estimates().
        if ( 'customer' === $this->_user_role ) {
            $meta_query[] = array(
                'key'     => '_customer',
                'value'   => $this->_user_id,
                'compare' => '=',
                'type'    => 'NUMERIC',
            );
        } elseif ( 'technician' === $this->_user_role ) {
            $meta_query[] = $this->technician_meta_clause( $this->_user_id );
        }
        // Administrators and store managers see every record.

        $filters = array(
            'job_status'        => '_wc_order_status',
            'wc_store'          => '_store_id',
            'wc_payment_status' => '_wc_payment_status',
            'job_customer'      => '_customer',
            'wc_job_priority'   => '_wc_job_priority',
        );

        foreach ( $filters as $param => $meta_key ) {
            if ( isset( $_GET[ $param ] ) && '' !== $_GET[ $param ] && 'all' !== $_GET[ $param ] ) {
                $meta_query[] = array(
                    'key'     => $meta_key,
                    'value'   => sanitize_text_field( wp_unslash( $_GET[ $param ] ) ),
                    'compare' => '=',
                );
            }
        }

        if ( isset( $_GET['job_technician'] ) && ! empty( $_GET['job_technician'] ) && 'all' !== $_GET['job_technician'] ) {
            $meta_query[] = $this->technician_meta_clause( (int) $_GET['job_technician'] );
        }

        if ( isset( $_GET['device_post_id'] ) && ! empty( $_GET['device_post_id'] ) && 'All' !== $_GET['device_post_id'] ) {
            $device_post_id = sanitize_text_field( wp_unslash( $_GET['device_post_id'] ) );
            $meta_query[]   = array(
                'key'     => '_wc_device_data',
                'value'   => '"device_post_id";s:' . strlen( $device_post_id ) . ':"' . $device_post_id . '"',
                'compare' => 'LIKE',
            );
        }

        if ( isset( $_GET['estimate_status'] ) && '' !== $_GET['estimate_status'] ) {
            $meta_query[] = ( 'pending' === $_GET['estimate_status'] )
                ? array(
                    'key'     => '_wc_estimate_status',
                    'compare' => 'NOT EXISTS',
                )
                : array(
                    'key'     => '_wc_estimate_status',
                    'value'   => sanitize_text_field( wp_unslash( $_GET['estimate_status'] ) ),
                    'compare' => '=',
                );
        }

        if ( isset( $_GET['searchinput'] ) && '' !== $_GET['searchinput'] ) {
            $term = sanitize_text_field( wp_unslash( $_GET['searchinput'] ) );

            $meta_query[] = array(
                'relation' => 'OR',
                array( 'key' => '_case_number', 'value' => $term, 'compare' => 'LIKE' ),
                array( 'key' => '_case_detail', 'value' => $term, 'compare' => 'LIKE' ),
                array( 'key' => '_wc_order_note', 'value' => $term, 'compare' => 'LIKE' ),
                array( 'key' => '_customer_label', 'value' => $term, 'compare' => 'LIKE' ),
                array( 'key' => '_wc_order_status_label', 'value' => $term, 'compare' => 'LIKE' ),
                array( 'key' => '_wc_payment_status_label', 'value' => $term, 'compare' => 'LIKE' ),
            );
        }

        $args = array(
            'post_type'        => $post_type,
            'post_status'      => array( 'publish', 'pending', 'draft', 'private', 'future' ),
            'posts_per_page'   => -1,
            'orderby'          => 'ID',
            'order'            => 'DESC',
            'fields'           => 'ids',
            'no_found_rows'    => true,
            // Count/search every record regardless of the current language, so the
            // export and list totals are not filtered by WPML/Polylang. VIP-only rule;
            // this plugin is self-hosted.
            // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.SuppressFilters_suppress_filters
            'suppress_filters' => true,
        );

        if ( count( $meta_query ) > 1 ) {
            $meta_query = array_merge( array( 'relation' => 'AND' ), $meta_query );
        }

        if ( ! empty( $meta_query ) ) {
            $args['meta_query'] = $meta_query;
        }

        return array_map( 'intval', get_posts( $args ) );
    }

    /**
     * `_technician` clause matching one ID or a serialized list of IDs.
     */
    private function technician_meta_clause( $technician_id ) {
        $technician_id = (int) $technician_id;

        return array(
            'relation' => 'OR',
            array(
                'key'     => '_technician',
                'value'   => $technician_id,
                'compare' => '=',
                'type'    => 'NUMERIC',
            ),
            array(
                'key'     => '_technician',
                'value'   => '"' . $technician_id . '"',
                'compare' => 'LIKE',
                'type'    => 'CHAR',
            ),
        );
    }

    /**
     * Export one record as a complete, re-importable CSV.
     *
     * The file carries everything the job holds (devices, items, attachments,
     * history, appointments, payments, expenses, notes, feedback) plus the
     * customer, technicians, device models and catalog records it uses.
     */
    function export_single( $post_id ) {
        $rows = WCRB_JOB_TRANSFER::getInstance()->export_rows( $post_id );

        if ( empty( $rows ) ) {
            wp_die( esc_html__( 'Unknown record.', 'computer-repair-shop' ) );
        }

        $case   = get_post_meta( $post_id, '_case_number', true );
        $suffix = ! empty( $case ) ? $case : $post_id;
        $suffix = preg_replace( '/[^A-Za-z0-9_\-]+/', '-', (string) $suffix );

        header( 'Content-Type: text/csv; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename=job-export-' . $suffix . '.csv' );

        $output = fopen( 'php://output', 'w' );
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fputs -- php://output is the HTTP response stream, not a file; WP_Filesystem cannot write it.
        fputs( $output, chr( 0xEF ) . chr( 0xBB ) . chr( 0xBF ) );
        fputcsv( $output, array( 'label', 'type', 'payload' ), ',', '"', '\\' );

        foreach ( $rows as $row ) {
            // No escape character: everything is JSON, so backslashes are data.
            fputcsv(
                $output,
                array( $row[0], $row[1], WCRB_JOB_TRANSFER::encode_payload( $row[2] ) ),
                ',',
                '"',
                ''
            );
        }

        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- php://output is the HTTP response stream, not a file.
        fclose( $output );
        exit;
    }

    /**
     * Download every record of the current list as a ZIP archive.
     */
    function export_archive() {
        $is_estimate = $this->is_estimates_screen();
        $post_ids    = $this->query_export_posts( $is_estimate ? 'rep_estimates' : 'rep_jobs' );

        // Only the records this user is allowed to carry out.
        $post_ids = array_values( array_filter( $post_ids, array( $this, 'can_transfer_post' ) ) );

        $zip = WCRB_JOB_TRANSFER::getInstance()->export_archive( $post_ids );

        if ( is_wp_error( $zip ) ) {
            wp_die( esc_html( $zip->get_error_message() ) );
        }

        $file_name = ( $is_estimate ? 'estimates' : 'jobs' ) . '-archive-' . gmdate( 'Y-m-d' ) . '.zip';

        nocache_headers();
        header( 'Content-Type: application/zip' );
        header( 'Content-Disposition: attachment; filename=' . $file_name );
        header( 'Content-Length: ' . strlen( $zip ) );

        echo $zip; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- binary archive.
        exit;
    }

    /**
     * Import one or more whole-record CSV files.
     *
     * A ZIP archive made by "Export all" is accepted too: its CSV files are
     * read straight out of the archive.
     *
     * Pro only: handle_import_request() checks the license first.
     *
     * @return array|WP_Error
     */
    function import_single() {
        $transfer = WCRB_JOB_TRANSFER::getInstance();
        $mode     = ( isset( $_POST['wcrb_import_mode'] ) && 'skip' === $_POST['wcrb_import_mode'] ) ? 'skip' : 'sync';
        $files    = array();

        if ( isset( $_FILES['wcrb_import_file'] ) ) {
            $files[] = $_FILES['wcrb_import_file']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
        }

        if ( isset( $_FILES['wcrb_import_files'] ) && is_array( $_FILES['wcrb_import_files']['name'] ) ) {
            $count = count( $_FILES['wcrb_import_files']['name'] );
            for ( $i = 0; $i < $count; $i++ ) {
                $files[] = array(
                    'name'     => $_FILES['wcrb_import_files']['name'][ $i ],
                    'type'     => $_FILES['wcrb_import_files']['type'][ $i ],
                    'tmp_name' => $_FILES['wcrb_import_files']['tmp_name'][ $i ],
                    'error'    => $_FILES['wcrb_import_files']['error'][ $i ],
                    'size'     => $_FILES['wcrb_import_files']['size'][ $i ],
                );
            }
        }

        if ( empty( $files ) ) {
            return new WP_Error( 'wcrb_import_no_file', esc_html__( 'Please choose a file to import.', 'computer-repair-shop' ) );
        }

        $results = array();

        foreach ( $files as $file ) {
            $result = $transfer->import_file( $file, $mode );

            if ( is_wp_error( $result ) ) {
                $results[] = array(
                    'status'  => 'error',
                    'file'    => isset( $file['name'] ) ? $file['name'] : '',
                    'message' => $result->get_error_message(),
                );
                continue;
            }

            $result['file'] = isset( $file['name'] ) ? $file['name'] : '';
            $results[]      = $result;
        }

        return $results;
    }

    function generate_pdf_export() {
        $is_estimate = $this->is_estimates_screen();
        $jobs_data   = $this->get_jobs_for_export();

        if ( empty( $jobs_data ) ) {
            wp_die( esc_html__( 'No records found to export.', 'computer-repair-shop' ) );
        }

        $_title = $is_estimate
            ? esc_html__( 'Estimates Export', 'computer-repair-shop' )
            : esc_html__( 'Jobs Export', 'computer-repair-shop' );

        $html = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
            <style>
                @page {
                    margin: 20px;
                    size: A4 landscape;
                }
                body {
                    font-family: "DejaVu Sans", "Helvetica", Arial, sans-serif;
                    font-size: 10px;
                    line-height: 1.4;
                    color: #333;
                    margin: 0;
                    padding: 0;
                }
                .header {
                    text-align: center;
                    margin-bottom: 20px;
                    padding-bottom: 15px;
                    border-bottom: 2px solid #2c3e50;
                }
                .header h1 {
                    color: #2c3e50;
                    font-size: 18px;
                    margin: 0 0 5px 0;
                }
                .header .subtitle {
                    color: #7f8c8d;
                    font-size: 12px;
                }
                .summary {
                    background: #f8f9fa;
                    padding: 10px;
                    margin-bottom: 15px;
                    border-radius: 4px;
                    font-size: 9px;
                }
                table {
                    width: 100%;
                    border-collapse: collapse;
                    margin: 0;
                    page-break-inside: auto;
                }
                thead {
                    display: table-header-group;
                }
                tr {
                    page-break-inside: avoid;
                    page-break-after: auto;
                }
                th {
                    background: #2c3e50;
                    color: white;
                    font-weight: bold;
                    padding: 8px 5px;
                    text-align: left;
                    font-size: 9px;
                    border: 1px solid #34495e;
                }
                td {
                    padding: 6px 5px;
                    border: 1px solid #ddd;
                    font-size: 8px;
                    word-wrap: break-word;
                    max-width: 120px;
                }
                tbody tr:nth-child(even) {
                    background: #f8f9fa;
                }
                tbody tr:hover {
                    background: #e9ecef;
                }
                .text-center {
                    text-align: center;
                }
                .text-right {
                    text-align: right;
                }
                .currency {
                    text-align: right;
                    font-family: "Courier New", monospace;
                }
                .status-badge {
                    padding: 2px 6px;
                    border-radius: 3px;
                    font-size: 7px;
                    font-weight: bold;
                }
                .status-completed {
                    background: #d4edda;
                    color: #155724;
                }
                .status-pending {
                    background: #fff3cd;
                    color: #856404;
                }
                .status-cancelled {
                    background: #f8d7da;
                    color: #721c24;
                }
                .footer {
                    margin-top: 20px;
                    padding-top: 10px;
                    border-top: 1px solid #ddd;
                    text-align: center;
                    font-size: 8px;
                    color: #7f8c8d;
                }
                .page-break {
                    page-break-before: always;
                }
                .nowrap {
                    white-space: nowrap;
                }
            </style>
        </head>
        <body>
            <div class="header">
                <h1>' . esc_html( $_title ) . '</h1>
                <div class="subtitle">' . esc_html( wcrb_format_local_date( get_option( 'date_format', 'F j, Y' ), wcrb_local_today() ) ) . '</div>
            </div>
            
            <div class="summary">
                <strong>' . esc_html( $is_estimate ? esc_html__( 'Total Estimates:', 'computer-repair-shop' ) : esc_html__( 'Total Jobs:', 'computer-repair-shop' ) ) . '</strong> ' . count($jobs_data) . ' | 
                <strong>' . esc_html__( 'Generated:', 'computer-repair-shop' ) . '</strong> ' . esc_html( wcrb_format_local_date( get_option( 'date_format', 'F j, Y' ) . ' ' . get_option( 'time_format' ), current_time( 'mysql' ) ) ) . '
            </div>';

        $html .= '<table>';
        $html .= '<thead><tr>';
        
        // Headers
        foreach ( array_keys( $jobs_data[0] ) as $header ) {
            $html .= '<th>' . esc_html( $header ) . '</th>';
        }
        $html .= '</tr></thead><tbody>';
        
        // Data
        foreach ( $jobs_data as $job ) {
            $html .= '<tr>';
            foreach ( $job as $value ) {
                $html .= '<td>' . esc_html( $value ) . '</td>';
            }
            $html .= '</tr>';
        }
        
        $html .= '</tbody></table>';

        // Create PDF
        $dompdf = new Dompdf\Dompdf();
        $dompdf->loadHtml( $html );
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();
        
        // Output
        $dompdf->stream( ( $is_estimate ? 'estimates' : 'jobs' ) . '-export-' . gmdate( 'Y-m-d' ) . '.pdf', array( 'Attachment' => 1 ) );
        exit;
    }

    /**
     * Entry point for the Export / Import actions of the list screens.
     *
     * Every action is nonce-checked. Whole-record export and import are
     * administrator-only Pro features: they read and write customer data,
     * payment history and files across the whole installation, so they are
     * never offered to technicians, store managers or customers.
     */
    function handle_export_requests() {
        if ( ! isset( $_GET['export'] ) && ! isset( $_GET['export_job'] ) && ! isset( $_GET['export_all'] ) && ! isset( $_POST['wcrb_import_submit'] ) ) {
            return;
        }

        // One gate for all four actions, before anything is read from the request.
        $this->require_transfer_permission_or_die();

        if ( isset( $_GET['export'] ) && in_array( $_GET['export'], array( 'csv', 'excel', 'pdf' ), true ) ) {
            // Verify nonce for security
            if ( ! isset( $_GET['export_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['export_nonce'] ) ), WCRB_JOB_TRANSFER::NONCE_EXPORT ) ) {
                wp_die( esc_html__( 'Security verification failed.', 'computer-repair-shop' ) );
            }

            $this->export_jobs();
        }

        if ( isset( $_GET['export_job'] ) ) {
            if ( ! isset( $_GET['transfer_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['transfer_nonce'] ) ), WCRB_JOB_TRANSFER::NONCE_EXPORT ) ) {
                wp_die( esc_html__( 'Security verification failed.', 'computer-repair-shop' ) );
            }

            $post_id = absint( $_GET['export_job'] );
            if ( ! $post_id || ! $this->can_transfer_post( $post_id ) ) {
                wp_die( esc_html__( 'Unknown record.', 'computer-repair-shop' ) );
            }

            $this->export_single( $post_id );
        }

        if ( isset( $_GET['export_all'] ) ) {
            if ( ! isset( $_GET['transfer_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['transfer_nonce'] ) ), WCRB_JOB_TRANSFER::NONCE_EXPORT ) ) {
                wp_die( esc_html__( 'Security verification failed.', 'computer-repair-shop' ) );
            }

            $this->export_archive();
        }

        if ( isset( $_POST['wcrb_import_submit'] ) ) {
            $this->handle_import_request();
        }
    }

    /**
     * Is the current user allowed to move whole records between installations?
     *
     * Administrators only, on a licensed (Pro) installation. This is the single
     * place that answers the question; every endpoint calls it.
     *
     * @return bool
     */
    private function user_can_transfer() {
        return current_user_can( 'manage_options' )
            && wcrb_user_has_role( 'administrator' )
            && wc_rs_license_state();
    }

    /**
     * Stop the request unless the user may move whole records.
     *
     * Deliberately says nothing about the licence or the user list: an
     * unauthenticated or under-privileged caller gets the same answer as a
     * technician, so the endpoint cannot be used to probe for either.
     */
    private function require_transfer_permission_or_die() {
        if ( is_user_logged_in() && $this->user_can_transfer() ) {
            return;
        }

        wp_die(
            esc_html__( 'You do not have permission to export or import records.', 'computer-repair-shop' ),
            esc_html__( 'Permission denied', 'computer-repair-shop' ),
            array( 'response' => 403, 'back_link' => true )
        );
    }

    /**
     * May the current user export this job / estimate?
     */
    private function can_transfer_post( $post_id ) {
        $post_id = (int) $post_id;

        if ( ! $this->user_can_transfer() ) {
            return false;
        }

        return in_array( get_post_type( $post_id ), array( 'rep_jobs', 'rep_estimates' ), true );
    }

    /**
     * Import handler: receive one or more whole-record CSV files, then land
     * back on the list with a report of what was created / synced / skipped.
     */
    private function handle_import_request() {
        // Not logged in: no page to send them back to, no report to leave.
        if ( ! is_user_logged_in() ) {
            wp_die(
                esc_html__( 'You do not have permission to import records.', 'computer-repair-shop' ),
                esc_html__( 'Permission denied', 'computer-repair-shop' ),
                array( 'response' => 403, 'back_link' => true )
            );
        }

        // The administrator + Pro gate has already run in handle_export_requests().
        $page_url = get_the_permalink( get_queried_object_id() );

        $nonce_ok = isset( $_POST['wcrb_import_nonce'] )
            && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wcrb_import_nonce'] ) ), WCRB_JOB_TRANSFER::NONCE_IMPORT );

        if ( ! $nonce_ok ) {
            $this->flash_import_results( array( array(
                'status'  => 'error',
                'file'    => '',
                'message' => esc_html__( 'Security verification failed. Please try again.', 'computer-repair-shop' ),
            ) ) );
            wp_safe_redirect( $page_url );
            exit;
        }

        $results = $this->import_single();

        if ( is_wp_error( $results ) ) {
            $results = array( array(
                'status'  => 'error',
                'file'    => '',
                'message' => $results->get_error_message(),
            ) );
        }

        $this->flash_import_results( $results );

        wp_safe_redirect( add_query_arg( 'screen', 'jobs', $page_url ) );
        exit;
    }

    /**
     * Keep the report of an import for the next request.
     */
    private function flash_import_results( $results ) {
        set_transient( 'wcrb_import_results_' . get_current_user_id(), $results, 5 * MINUTE_IN_SECONDS );
    }

    /**
     * Render (and clear) the report of the last import, if any.
     *
     * @return string
     */
    function get_import_report() {
        $key     = 'wcrb_import_results_' . get_current_user_id();
        $results = get_transient( $key );

        if ( empty( $results ) || ! is_array( $results ) ) {
            return '';
        }

        delete_transient( $key );

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $failed  = 0;
        $files   = 0;
        $rows    = '';

        $sections = array(
            'devices'      => __( 'device(s)', 'computer-repair-shop' ),
            'items'        => __( 'item(s) & service(s)', 'computer-repair-shop' ),
            'attachments'  => __( 'attachment(s)', 'computer-repair-shop' ),
            'history'      => __( 'history entr(y/ies)', 'computer-repair-shop' ),
            'appointments' => __( 'appointment(s)', 'computer-repair-shop' ),
            'payments'     => __( 'payment(s)', 'computer-repair-shop' ),
            'expenses'     => __( 'expense(s)', 'computer-repair-shop' ),
            'notes'        => __( 'note(s)', 'computer-repair-shop' ),
            'feedback'     => __( 'feedback entr(y/ies)', 'computer-repair-shop' ),
        );

        foreach ( $results as $result ) {
            $status = isset( $result['status'] ) ? $result['status'] : 'error';
            $file   = isset( $result['file'] ) ? $result['file'] : '';

            if ( 'error' === $status ) {
                $failed++;
                $badge   = '<span class="badge bg-danger">' . esc_html__( 'Failed', 'computer-repair-shop' ) . '</span>';
                $message = esc_html( isset( $result['message'] ) ? $result['message'] : '' );
            } else {
                $files += isset( $result['files'] ) ? (int) $result['files'] : 0;

                if ( 'created' === $status ) {
                    $created++;
                    $badge = '<span class="badge bg-success">' . esc_html__( 'Created', 'computer-repair-shop' ) . '</span>';
                } elseif ( 'updated' === $status ) {
                    $updated++;
                    $badge = '<span class="badge bg-primary">' . esc_html__( 'Synced', 'computer-repair-shop' ) . '</span>';
                } else {
                    $skipped++;
                    $badge = '<span class="badge bg-secondary">' . esc_html__( 'Skipped', 'computer-repair-shop' ) . '</span>';
                }

                $parts = array();
                foreach ( $sections as $section_key => $label ) {
                    $count = isset( $result['sections'][ $section_key ] ) ? (int) $result['sections'][ $section_key ] : 0;
                    if ( $count > 0 ) {
                        $parts[] = $count . ' ' . $label;
                    }
                }

                $message = esc_html( sprintf(
                    /* translators: %s: case number. */
                    __( 'Case #%s', 'computer-repair-shop' ),
                    isset( $result['case'] ) ? $result['case'] : ''
                ) );

                if ( ! empty( $parts ) ) {
                    $message .= ' &middot; ' . esc_html( implode( ', ', $parts ) );
                }

                if ( ! empty( $result['job_id'] ) && $this->can_transfer_post( (int) $result['job_id'] ) && class_exists( 'WCRB_JOB_EDITOR' ) ) {
                    $message .= ' &middot; <a href="' . esc_url( WCRB_JOB_EDITOR::getInstance()->get_editor_url( (int) $result['job_id'] ) ) . '">' . esc_html__( 'Open', 'computer-repair-shop' ) . '</a>';
                }

                if ( ! empty( $result['warnings'] ) ) {
                    $message .= '<div class="small text-muted mt-1">' . esc_html( implode( ' ', array_map( 'wp_strip_all_tags', (array) $result['warnings'] ) ) ) . '</div>';
                }
            }

            $rows .= '<tr><td class="text-nowrap">' . $badge . '</td><td class="text-nowrap small text-muted">' . esc_html( $file ) . '</td><td>' . $message . '</td></tr>';
        }

        $class = $failed ? 'warning' : 'success';

        $html  = '<div class="alert alert-' . esc_attr( $class ) . ' alert-dismissible fade show" role="alert">';
        $html .= '<div class="fw-semibold mb-2"><i class="bi bi-box-arrow-in-down me-2"></i>' . esc_html__( 'Import finished', 'computer-repair-shop' ) . '</div>';
        $html .= '<div class="small mb-2">' . esc_html( sprintf(
            /* translators: 1: created, 2: synced, 3: skipped, 4: failed, 5: files. */
            __( '%1$d created, %2$d synced, %3$d skipped, %4$d failed. %5$d file(s) copied.', 'computer-repair-shop' ),
            $created,
            $updated,
            $skipped,
            $failed,
            $files
        ) ) . '</div>';
        $html .= '<div class="table-responsive"><table class="table table-sm mb-0"><tbody>' . $rows . '</tbody></table></div>';
        $html .= '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="' . esc_attr__( 'Close', 'computer-repair-shop' ) . '"></button>';
        $html .= '</div>';

        return $html;
    }

    /**
     * Export dropdown menu for the list screens.
     *
     * Pro + administrator: overview export, whole-record export and import.
     * Pro, other roles: only the overview export (whole records are admin-only).
     * Free: the items stay visible but locked, so the Pro feature is known.
     */
    function get_export_buttons() {
        $is_pro      = wc_rs_license_state();
        $is_estimate = $this->is_estimates_screen();

        // Whole-record export / import is reserved for administrators.
        $is_admin = current_user_can( 'manage_options' ) && wcrb_user_has_role( 'administrator' );

        $html = '<ul class="dropdown-menu">';

        if ( $is_pro ) {
            $current_url  = add_query_arg( $_GET, get_the_permalink() );
            $export_nonce = wp_create_nonce( WCRB_JOB_TRANSFER::NONCE_EXPORT );

            $html .= '<li><a href="' . esc_url( add_query_arg( array( 'export' => 'csv', 'export_nonce' => $export_nonce ), $current_url ) ) . '" class="dropdown-item">
                    <i class="bi bi-filetype-csv me-2"></i>' . esc_html__( 'CSV', 'computer-repair-shop' ) . '
                </a></li>';
            $html .= '<li><a href="' . esc_url( add_query_arg( array( 'export' => 'pdf', 'export_nonce' => $export_nonce ), $current_url ) ) . '" class="dropdown-item">
                    <i class="bi bi-filetype-pdf me-2"></i>' . esc_html__( 'PDF', 'computer-repair-shop' ) . '
                </a></li>';
            $html .= '<li><a href="' . esc_url( add_query_arg( array( 'export' => 'excel', 'export_nonce' => $export_nonce ), $current_url ) ) . '" class="dropdown-item">
                    <i class="bi bi-filetype-xlsx me-2"></i>' . esc_html__( 'Excel', 'computer-repair-shop' ) . '
                </a></li>';

            // Whole-record transfer: administrators only.
            if ( $is_admin ) {
                $html .= '<li><hr class="dropdown-divider"></li>';

                $html .= '<li><button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#wcrbExportFullModal">
                        <i class="bi bi-box-arrow-up me-2"></i>' . esc_html__( 'Export a whole record', 'computer-repair-shop' ) . '
                    </button></li>';
                $html .= '<li><a href="' . esc_url( add_query_arg( array( 'export_all' => '1', 'transfer_nonce' => $export_nonce ), $current_url ) ) . '" class="dropdown-item">
                        <i class="bi bi-file-zip me-2"></i>' . esc_html( $is_estimate ? __( 'Export all estimates (ZIP)', 'computer-repair-shop' ) : __( 'Export all jobs (ZIP)', 'computer-repair-shop' ) ) . '
                    </a></li>';
                $html .= '<li><button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#wcrbImportModal">
                        <i class="bi bi-box-arrow-in-down me-2"></i>' . esc_html( $is_estimate ? __( 'Import estimates', 'computer-repair-shop' ) : __( 'Import jobs', 'computer-repair-shop' ) ) . '
                    </button></li>';
            }
        } else {
            $html .= '<li><span class="dropdown-item text-muted">
                    <i class="bi bi-lock me-2"></i>' . esc_html__( 'Pro Feature', 'computer-repair-shop' ) . '
                </span></li>';
            // Locked items are only shown to administrators: they are the only
            // role that can use them once Pro is active.
            if ( $is_admin ) {
                $html .= '<li><hr class="dropdown-divider"></li>';
                $html .= '<li><button type="button" class="dropdown-item wcrb-pro-gated" data-wcrb-pro-notice="transfer">
                        <i class="bi bi-box-arrow-up me-2"></i>' . esc_html__( 'Export a whole record', 'computer-repair-shop' ) . '
                        <span class="badge bg-warning text-dark ms-1">' . esc_html__( 'Pro', 'computer-repair-shop' ) . '</span>
                    </button></li>';
                $html .= '<li><a class="dropdown-item wcrb-pro-gated" href="#" data-wcrb-pro-notice="transfer">
                        <i class="bi bi-file-zip me-2"></i>' . esc_html( $is_estimate ? __( 'Export all estimates (ZIP)', 'computer-repair-shop' ) : __( 'Export all jobs (ZIP)', 'computer-repair-shop' ) ) . '
                        <span class="badge bg-warning text-dark ms-1">' . esc_html__( 'Pro', 'computer-repair-shop' ) . '</span>
                    </a></li>';
                $html .= '<li><button type="button" class="dropdown-item wcrb-pro-gated" data-wcrb-pro-notice="transfer">
                        <i class="bi bi-box-arrow-in-down me-2"></i>' . esc_html( $is_estimate ? __( 'Import estimates', 'computer-repair-shop' ) : __( 'Import jobs', 'computer-repair-shop' ) ) . '
                        <span class="badge bg-warning text-dark ms-1">' . esc_html__( 'Pro', 'computer-repair-shop' ) . '</span>
                    </button></li>';
            }
            $html .= '<li><hr class="dropdown-divider"></li>';
            $html .= '<li><a class="dropdown-item text-success" href="https://www.repairbuddycrm.com/pricing/" target="_blank" data-bs-toggle="modal" data-bs-target="#upgradeModal">
                    <i class="bi bi-star me-2"></i>' . esc_html__( 'Upgrade Now', 'computer-repair-shop' ) . '
                </a></li>';
            $html .= '<li><a class="dropdown-item text-info" href="https://www.repairbuddycrm.com/repairbuddy-features/" target="_blank">
                    <i class="bi bi-info-circle me-2"></i>' . esc_html__( 'View Features', 'computer-repair-shop' ) . '
                </a></li>';
        }

        $html .= '</ul>';

        return $html;
    }

    /**
     * The import / whole-record export dialogs used by the list screens.
     */
    function render_transfer_modals() {
        // Only administrators are offered whole-record export / import.
        if ( ! is_user_logged_in() || ! current_user_can( 'manage_options' ) || ! wcrb_user_has_role( 'administrator' ) ) {
            return;
        }

        $is_pro      = wc_rs_license_state();
        $is_estimate = $this->is_estimates_screen();
        $post_type   = $is_estimate ? 'rep_estimates' : 'rep_jobs';
        $noun        = $is_estimate ? __( 'estimate', 'computer-repair-shop' ) : __( 'job', 'computer-repair-shop' );

        $php_max  = wp_convert_hr_to_bytes( ini_get( 'upload_max_filesize' ) );
        $post_max = wp_convert_hr_to_bytes( ini_get( 'post_max_size' ) );
        $limit    = ( $php_max && $post_max ) ? min( $php_max, $post_max ) : $php_max;

        ?>
        <div class="modal fade" id="wcrbImportModal" tabindex="-1" aria-labelledby="wcrbImportModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <form method="post" enctype="multipart/form-data" action="<?php echo esc_url( add_query_arg( $_GET, get_the_permalink() ) ); ?>">
                        <div class="modal-header">
                            <h5 class="modal-title" id="wcrbImportModalLabel">
                                <i class="bi bi-box-arrow-in-down me-2"></i><?php echo esc_html( $is_estimate ? __( 'Import estimates', 'computer-repair-shop' ) : __( 'Import jobs', 'computer-repair-shop' ) ); ?>
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php echo esc_attr__( 'Close', 'computer-repair-shop' ); ?>"></button>
                        </div>
                        <div class="modal-body">
                            <?php if ( ! $is_pro ) : ?>
                                <?php echo wcrb_pro_required_notice( esc_html__( 'Importing whole records is a Pro feature. Activate your license to import everything inside a job: customer, devices, items and services, attachments, history, appointments, payments, expenses, notes and feedback.', 'computer-repair-shop' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static markup, text escaped inside the helper. ?>
                                <p class="text-muted small mb-0">
                                    <?php echo esc_html__( 'The Pro version uses this same dialog, with the same file format. Everything inside the record is recreated on import.', 'computer-repair-shop' ); ?>
                                </p>
                            <?php else : ?>
                                <p class="text-muted small">
                                    <?php echo esc_html__( 'Choose one or more files written by "Export a whole record" (CSV). Everything inside the record is recreated here. What the import needs â€” customer, technician, device model, items, services, tax and statuses â€” is created when missing. A record whose case number already exists is synced instead of duplicated.', 'computer-repair-shop' ); ?>
                                </p>
                                <?php if ( $limit ) : ?>
                                    <p class="text-muted small mb-3">
                                        <?php echo esc_html( sprintf(
                                            /* translators: %s: maximum upload size. */
                                            __( 'Maximum upload size on this server: %s.', 'computer-repair-shop' ),
                                            size_format( $limit )
                                        ) ); ?>
                                    </p>
                                <?php endif; ?>

                                <div class="mb-3">
                                    <label class="form-label fw-semibold" for="wcrbImportFiles"><?php esc_html_e( 'File(s) to import (.csv or .zip)', 'computer-repair-shop' ); ?></label>
                                    <input type="file" class="form-control" id="wcrbImportFiles" name="wcrb_import_files[]" accept=".csv,.zip,text/csv,application/zip" multiple required>
                                    <div class="form-text">
                                        <?php esc_html_e( 'Select several CSV files at once, or a ZIP archive made by "Export all". Each file is one whole record.', 'computer-repair-shop' ); ?>
                                    </div>
                                </div>

                                <fieldset>
                                    <legend class="form-label fw-semibold h6">
                                        <?php echo esc_html( sprintf(
                                            /* translators: %s: job or estimate. */
                                            __( 'When a %s with the same case number already exists', 'computer-repair-shop' ),
                                            $noun
                                        ) ); ?>
                                    </legend>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="wcrb_import_mode" id="wcrbImportModeSync" value="sync" checked>
                                        <label class="form-check-label" for="wcrbImportModeSync">
                                            <?php esc_html_e( 'Sync it: update the existing record with everything in the file (recommended)', 'computer-repair-shop' ); ?>
                                        </label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="wcrb_import_mode" id="wcrbImportModeSkip" value="skip">
                                        <label class="form-check-label" for="wcrbImportModeSkip">
                                            <?php esc_html_e( 'Skip it: leave the existing record untouched', 'computer-repair-shop' ); ?>
                                        </label>
                                    </div>
                                </fieldset>
                            <?php endif; ?>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php esc_html_e( 'Cancel', 'computer-repair-shop' ); ?></button>
                            <?php if ( $is_pro ) : ?>
                                <input type="hidden" name="wcrb_import_nonce" value="<?php echo esc_attr( wp_create_nonce( WCRB_JOB_TRANSFER::NONCE_IMPORT ) ); ?>">
                                <button type="submit" class="btn btn-primary" name="wcrb_import_submit" value="1">
                                    <i class="bi bi-box-arrow-in-down me-1"></i><?php esc_html_e( 'Import', 'computer-repair-shop' ); ?>
                                </button>
                            <?php else : ?>
                                <a class="btn btn-primary" href="https://www.repairbuddycrm.com/pricing/" target="_blank"><?php esc_html_e( 'Upgrade to Pro', 'computer-repair-shop' ); ?></a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <?php
        if ( ! $is_pro ) {
            return;
        }

        $export_nonce = wp_create_nonce( WCRB_JOB_TRANSFER::NONCE_EXPORT );
        $post_ids     = $this->query_export_posts( $post_type );

        $posts = ! empty( $post_ids ) ? get_posts( array(
            'post_type'      => $post_type,
            'post__in'       => $post_ids,
            'posts_per_page' => -1,
            'orderby'        => 'ID',
            'order'          => 'DESC',
            'no_found_rows'  => true,
        ) ) : array();
        ?>
        <div class="modal fade" id="wcrbExportFullModal" tabindex="-1" aria-labelledby="wcrbExportFullModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="wcrbExportFullModalLabel">
                            <i class="bi bi-box-arrow-up me-2"></i><?php echo esc_html( $is_estimate ? __( 'Export a whole estimate', 'computer-repair-shop' ) : __( 'Export a whole job', 'computer-repair-shop' ) ); ?>
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php echo esc_attr__( 'Close', 'computer-repair-shop' ); ?>"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-info d-flex align-items-start gap-2 small">
                            <i class="bi bi-file-zip fs-5"></i>
                            <div>
                                <div class="fw-semibold"><?php echo esc_html__( 'Want everything at once?', 'computer-repair-shop' ); ?></div>
                                <div>
                                    <?php echo esc_html__( 'Export all records as a ZIP archive (one file per record plus an index) and import it on the other installation in a single upload.', 'computer-repair-shop' ); ?>
                                </div>
                                <a class="mt-1 d-inline-block" href="<?php echo esc_url( add_query_arg( array( 'export_all' => '1', 'transfer_nonce' => $export_nonce ), get_the_permalink() ) ); ?>">
                                    <i class="bi bi-file-zip me-1"></i><?php echo esc_html( $is_estimate ? __( 'Export all estimates (ZIP)', 'computer-repair-shop' ) : __( 'Export all jobs (ZIP)', 'computer-repair-shop' ) ); ?>
                                </a>
                            </div>
                        </div>

                        <p class="text-muted small">
                            <?php echo esc_html__( 'Each file holds the whole record so it can be imported into another installation: customer, technician, devices, items and services, attachments, history, appointments, payments, expenses, notes and feedback.', 'computer-repair-shop' ); ?>
                        </p>

                        <?php if ( empty( $posts ) ) : ?>
                            <p class="text-muted mb-0"><?php esc_html_e( 'No records to export yet.', 'computer-repair-shop' ); ?></p>
                        <?php else : ?>
                            <div class="input-group mb-3">
                                <span class="input-group-text"><i class="bi bi-search"></i></span>
                                <input type="search" class="form-control" id="wcrbExportFullFilter" placeholder="<?php echo esc_attr__( 'Search by case number or customer...', 'computer-repair-shop' ); ?>">
                            </div>
                            <div class="table-responsive" style="max-height:60vh;overflow:auto;">
                                <table class="table table-sm align-middle mb-0" id="wcrbExportFullTable">
                                    <thead>
                                        <tr>
                                            <th><?php echo esc_html__( 'Case #', 'computer-repair-shop' ); ?></th>
                                            <th><?php echo esc_html__( 'Customer', 'computer-repair-shop' ); ?></th>
                                            <th><?php echo esc_html__( 'Date', 'computer-repair-shop' ); ?></th>
                                            <th class="text-end"><?php echo esc_html__( 'Action', 'computer-repair-shop' ); ?></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ( $posts as $transfer_post ) :
                                            $case_number = get_post_meta( $transfer_post->ID, '_case_number', true );
                                            $customer_id = (int) get_post_meta( $transfer_post->ID, '_customer', true );
                                            $customer    = $customer_id ? get_userdata( $customer_id ) : false;
                                            $customer_nm = $customer ? trim( $customer->first_name . ' ' . $customer->last_name ) : '';
                                            $export_url  = add_query_arg(
                                                array(
                                                    'export_job'     => $transfer_post->ID,
                                                    'transfer_nonce' => $export_nonce,
                                                ),
                                                get_the_permalink()
                                            );
                                            ?>
                                            <tr data-search="<?php echo esc_attr( strtolower( $case_number . ' ' . $customer_nm ) ); ?>">
                                                <td class="fw-semibold"><?php echo esc_html( $case_number ); ?></td>
                                                <td><?php echo esc_html( $customer_nm ); ?></td>
                                                <td class="small text-muted"><?php echo esc_html( get_the_date( '', $transfer_post ) ); ?></td>
                                                <td class="text-end">
                                                    <a class="btn btn-sm btn-outline-primary" href="<?php echo esc_url( $export_url ); ?>">
                                                        <i class="bi bi-download me-1"></i><?php esc_html_e( 'Export', 'computer-repair-shop' ); ?>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php esc_html_e( 'Close', 'computer-repair-shop' ); ?></button>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }
}

WCRB_DASHBOARD_JOBS::getInstance();

