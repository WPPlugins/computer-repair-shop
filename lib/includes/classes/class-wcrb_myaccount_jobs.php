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
        //add_action( 'wp_ajax_wcrb_update_job_status', [ $this, 'wcrb_update_job_status' ] );
    }

    public function init_properties() {
        $current_user = wp_get_current_user();
        $this->_user_role = $current_user->roles[0] ?? 'guest';
        $this->_user_id = $current_user->ID;
        $this->_allowedHTML = function_exists( 'wc_return_allowed_tags' ) ? wc_return_allowed_tags() : array();
        $this->_date_format = get_option( 'date_format' );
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

        $meta_query_b = array(
            'key'     => $user_role_string,
            'value'   => $this->_user_id,
            'compare' => '=',
        );
        $meta_query_b = ( $loadAllJobs == 'YES' ) ? array() : $meta_query_b;

        // Pagination setup
        $jobs_per_page = 10;
        $current_page = isset( $_GET['jobs_page'] ) ? max( 1, intval( $_GET['jobs_page'] ) ) : 1;
        $offset = ( $current_page - 1 ) * $jobs_per_page;

        if ( isset( $_GET["job_status"] ) && ! empty( $_GET["job_status"] ) && $_GET["job_status"] != 'all' ) {
            $meta_query_arr = array(
                $meta_query_b,
                array(
                    'key'     => '_wc_order_status',
                    'value'   => sanitize_text_field( $_GET['job_status'] ),
                    'compare' => '=',
                )
            );
        } else {
            $meta_query_arr = array( $meta_query_b );
        }

        // WordPress Query for Rep Jobs - exclude trash
        $jobs_args = array(
            'post_type'      => 'rep_jobs',
            'orderby'        => 'id',
            'order'          => 'DESC',
            'posts_per_page' => $jobs_per_page,
            'offset'         => $offset,
            'post_status'    => array( 'publish', 'pending', 'draft', 'private', 'future' ), // Exclude trash
            'meta_query'     => $meta_query_arr,
        );

        $jobs_query = new WP_Query( $jobs_args );

        $rows_content = '';
        $pagination_content = '';

        if ( $jobs_query->have_posts() ) : 
            while( $jobs_query->have_posts() ) : 
                $jobs_query->the_post();

                $jobs_manager    = WCRB_JOBS_MANAGER::getInstance();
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
                $technician      = get_post_meta( $job_id, '_technician', true );
				$current_devices   = get_post_meta( $job_id, '_wc_device_data', true );
                $delivery_date     = get_post_meta( $job_id, '_delivery_date', true );
                $pickup_date 	   = get_post_meta( $job_id, '_pickup_date', true );
                $next_service_date = get_post_meta( $job_id, '_next_service_date', true );
                $wc_order_status   = get_post_meta( $job_id, '_wc_order_status', true );


                $_edit_link        = add_query_arg( array( 'screen' => 'edit-job', 'job_id' => $job_id ), get_the_permalink( $_mainpage ) );
                $_print_invoice    = add_query_arg( array( 'wc_case_number' => $case_number, 'screen' => 'print-screen', 'job_id' => $job_id, 'data-security' => wp_create_nonce( 'wcrb_nonce_printscreen' ), 'template' => 'print-invoice' ), get_the_permalink( $_mainpage ) );
                $_email_invoice    = add_query_arg( array( 'email_customer' => 'yes', 'wc_case_number' => $case_number, 'screen' => 'print-screen', 'job_id' => $job_id, 'data-security' => wp_create_nonce( 'wcrb_nonce_printscreen' ), 'template' => 'print-invoice' ), get_the_permalink( $_mainpage ) );
                $_download_invoice = add_query_arg( array( 'dl_pdf' => 'yes', 'wc_case_number' => $case_number, 'screen' => 'print-screen', 'job_id' => $job_id, 'data-security' => wp_create_nonce( 'wcrb_nonce_printscreen' ), 'template' => 'print-invoice' ), get_the_permalink( $_mainpage ) );

                $tech_name = "";
                if ( ! empty( $technician ) ) : 
                    $tech_user = get_user_by( 'id', $technician );
                    $tech_name = $tech_user->first_name . ' ' . $tech_user->last_name;
                endif;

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
                
                $payment_status = $GLOBALS['PAYMENT_STATUS_OBJ']->wc_generate_payment_status_array( 'all' );
				$wc_payment_status = empty ( $wc_payment_status ) ? "nostatus" : $wc_payment_status;

                $rows_content .= '<td data-label="'. esc_html__( 'Payment', 'computer-repair-shop' ) .'">
                                    '. esc_html( isset( $payment_status[ $wc_payment_status ] ) ? $payment_status[ $wc_payment_status ] : $wc_payment_status ) .'
                                  </td>';

                $rows_content .= '<td data-label="'. esc_html__( 'Status', 'computer-repair-shop' ) .'">
                                    ' . wp_kses( $WCRB_DASHBOARD->wc_generate_status_dropdown( $job_id ), $this->_allowedHTML ) . '
                                  </td>';
                
                $rows_content .= '<td data-label="'. esc_html__( 'Priority', 'computer-repair-shop' ) .'">
                                    ' . wp_kses( wcrb_job_priority_options( 'dropdown', $job_id, 'normal' ), $this->_allowedHTML ) . '
                                  </td>
                                  
                                  <td data-label="'. esc_html__( 'Actions', 'computer-repair-shop' ) .'" class="text-end pe-4">
                                    <div class="dropdown">
                                        <button class="btn btn-outline-primary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                            <i class="bi bi-gear me-1"></i> '. esc_html__( 'Actions', 'computer-repair-shop' ) .'
                                        </button>
                                        <ul class="dropdown-menu shadow-sm">
                                            <li>
                                                <a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#openTakePaymentModal" recordid="'. esc_attr( $job_id ) .'" data-security="'. wp_create_nonce( 'wcrb_update_payment_nonce' ) .'">
                                                    <i class="bi bi-credit-card text-success me-2"></i>'. esc_html__( 'Take Payment', 'computer-repair-shop' ) .'
                                                </a>
                                            </li>
                                            <li><a class="dropdown-item" href="'. esc_url( $_print_invoice ) .'" target="_blank">
                                                <i class="bi bi-printer text-secondary me-2"></i>'. esc_html__("Print Job Invoice", "computer-repair-shop") .'</a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item" href="'. esc_url( $_download_invoice ) .'" target="_blank">
                                                    <i class="bi bi-file-earmark-pdf text-danger me-2"></i>'. esc_html__( 'Download PDF', 'computer-repair-shop' ) .'
                                                </a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item" href="'. esc_url( $_email_invoice ) .'" target="_blank">
                                                    <i class="bi bi-envelope text-info me-2"></i>'. esc_html__( 'Email Customer', 'computer-repair-shop' ) .'
                                                </a>
                                            </li>
                                            <li><hr class="dropdown-divider"></li>
                                            <li>
                                                <a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#wcrbduplicatejobfront" recordid="'. esc_attr( $job_id ) .'" data-security="'. wp_create_nonce( 'wcrb_nonce_duplicate_job' ) .'">
                                                    <i class="bi bi-files text-warning me-2"></i>'. esc_html__( 'Duplicate job', 'computer-repair-shop' ) .'
                                                </a>
                                            </li>
                                            
                                            <li><a class="dropdown-item" href="'. esc_url( $_edit_link ) .'"><i class="bi bi-pencil-square text-primary me-2"></i>'. esc_html__( 'Edit', 'computer-repair-shop' ) .'</a></li>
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
            esc_html__( 'Showing %1$s to %2$s of %3$s jobs', 'computer-repair-shop' ),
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

    function return_jobs_count_by_status_array() {
        global $wpdb;

        $_return_array = array();

        //Table
        $computer_repair_job_status = $wpdb->prefix.'wc_cr_job_status';

        $select_query 	= "SELECT * FROM `".$computer_repair_job_status."` WHERE `status_status`='active' ORDER BY `status_name` ASC";
        $select_results = $wpdb->get_results( $select_query ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        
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
}
WCRB_DASHBOARD_JOBS::getInstance();