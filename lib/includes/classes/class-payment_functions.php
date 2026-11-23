<?php
/**
 * The file contains the functions related to Payments
 *
 * From handling the default payment methods
 *
 * This file contains important functions for managing currencies in repairBuddy
 * if you are developer you shouldn't edit this file and create your own plugin
 * maintain compatibility. We try to do this as little as possible, but it does
 * in case you want to include new functions or modify existing functions
 * to override a function make sure you do that correctly.
 *
 * @package computer-repair-shop
 * @version 3.7947
 */

defined( 'ABSPATH' ) || exit;

// Always instantiate the class
add_action( 'plugins_loaded', function() {
	if ( class_exists( 'WooCommerce' ) ) {
		$_objpayment = WCRB_PAYMENT_METHODS::getInstance();
		add_action( 'woocommerce_order_status_changed', array( $_objpayment, 'on_woocommerce_order_status_change' ), 10, 3 );
		add_action( 'woocommerce_payment_complete', array( $_objpayment, 'on_woocommerce_payment_complete' ), 10, 1 );
		add_action( 'wp_ajax_wc_rb_generate_woocommerce_order', array( $_objpayment, 'wc_rb_generate_woocommerce_order' ) );

		add_filter( 'woocommerce_order_email_verification_required', '__return_false' );
		add_filter( 'woocommerce_order_pay_guest_checkout', '__return_true' );
		add_action( 'template_redirect', array( $_objpayment, 'remove_order_pay_verification' ) );
	}
});

class WCRB_PAYMENT_METHODS {
	private static $instance = null;
    
    public static function getInstance() {
        if ( self::$instance === null ) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    function __construct() {
        // Creates the custom-methods table once if this build was deployed without
        // a version bump (the normal path is wc_computer_repair_shop_update()).
        add_action( 'wp_loaded', array( $this, 'maybe_create_payment_methods_table' ), 5 );

        add_action( 'wc_rb_settings_tab_menu_item', array( $this, 'add_payment_status_tab_in_settings_menu' ), 10, 2 );
        add_action( 'wc_rb_settings_tab_body', array( $this, 'add_payment_status_tab_in_settings_body' ), 10, 2 );
		add_action( 'wc_rb_jobs_action_payments', array( $this, 'return_payment_taking_link' ), 10, 2 );

		add_action( 'wp_ajax_wc_post_payment_status', array( $this, 'wc_post_payment_status' ) );
		add_action( 'wp_ajax_wc_post_payment_method', array( $this, 'wc_post_payment_method' ) );
		add_action( 'wp_ajax_wc_rb_update_payment_methods', array( $this, 'wc_rb_update_payment_methods' ) );
		add_action( 'wp_ajax_wc_rb_add_payment_into_job', array( $this, 'wc_rb_add_payment_into_job' ) );
		add_action( 'wp_ajax_wc_rb_generate_woocommerce_order', array( $this, 'wc_rb_generate_woocommerce_order' ) );
		add_action( 'wp_ajax_wc_add_joblist_payment_form_output', array( $this, 'wc_add_joblist_payment_form_output' ) );

		// Add WooCommerce hooks for order status changes
		$this->load_jobs_list_admin_footer();
    }

	function remove_order_pay_verification() {
		if ( is_wc_endpoint_url( 'order-pay' ) ) {
			remove_action( 'woocommerce_before_pay', 'woocommerce_output_pay_order_verification' );
			remove_action( 'woocommerce_before_pay', array( 'WC_Shortcode_Checkout', 'pay_order_verification' ) );
		}
	}

	function load_jobs_list_admin_footer() {
		global $pagenow;

		if ( isset( $_GET['post_type'] ) && 'edit.php' === $pagenow && $_GET['post_type'] == 'rep_jobs' ) {
			add_filter( 'admin_footer', array( $this, 'wc_joblist_add_payment_form' ) );
		}
	}

	function wc_add_joblist_payment_form_output() {
		$customerName = '';

		$dashboard = WCRB_MYACCOUNT_DASHBOARD::getInstance();

		if ( isset( $_POST['recordID'] ) && ! empty ( $_POST['recordID'] ) && $dashboard->have_job_access( absint( $_POST["recordID"] ) ) ) :
			$_jl_payment_id = sanitize_text_field( $_POST['recordID'] );

			$_case_number = get_the_title( $_jl_payment_id );
			$customer 	  = get_post_meta( $_jl_payment_id, '_customer', true );
			
			if ( ! empty( $customer ) ) {
				$user 		 = get_user_by( 'id', $customer );
				
				$first_name	  = empty( $user->first_name ) ? "" : $user->first_name;
				$last_name 	  = empty( $user->last_name ) ? "" : $user->last_name;
				$customerName =  ' { ' . esc_html__( 'Customer', 'computer-repair-shop' ) . ': ' . $first_name. ' ' .$last_name . ' } ';
			}

			$wc_order_status = get_post_meta( $_jl_payment_id, '_wc_order_status', true );
			$wc_order_status = ( empty( $wc_order_status ) ) ? 'neworder' : $wc_order_status;

			$receiving      = $this->wc_return_receivings_total( $_jl_payment_id );
			$theGrandTotal  = wc_order_grand_total( $_jl_payment_id, 'grand_total' );
			$theBalance     = $theGrandTotal-$receiving;

			if ( $theBalance > 0.5 ) :

				$output = '<div class="set_addpayment_joblist_message"></div>
				<p>{ ' . wcrb_get_label( 'casenumber', 'first' ) . ' - ' . esc_html( $_case_number ) . ' }' . $customerName . '</p>
				<div class="wcrb_the_payment_info">';
				$output .= '<table class="grey-bg wc_table wcrb_payment_table table">';

				$output .= '<tr><td>' . esc_html__( 'Payable', 'computer-repair-shop' ) . ' <span class="wcrb_amount_payable">' . wc_cr_currency_format( $theBalance ) . '</span>
				<input class="wcrb_amount_payable_value" type="hidden" value="' . esc_html( $theBalance ) . '" /></td><td>&nbsp;</td></tr>';
				$output .= '<tr><td class="orange-bg">' . esc_html__( 'Paying', 'computer-repair-shop' ) . ' <span class="wcrb_amount_paying">0.00</span></td>';
				$output .= '<td class="blue-bg">' . esc_html__( 'Balance', 'computer-repair-shop' ) . ' <span class="wcrb_amount_balance">' . wc_cr_currency_format( $theBalance ) . '</span></td></tr>';

				$output .= '</table>';
				$output .= '</div><!-- the_payment_info /-->';

				$output .= '<div class="wcrb_the_payment_note">';
				$output .= '<label>' . esc_html__( 'Notes', 'computer-repair-shop' );
				$output .= '<textarea name="wcrb_payment_note" rows="1" class="form-control"></textarea><label>';

				$output .= '</div><!-- the_payment_note /-->';

				$output .= '<div class="wcrb_the_payment_date">';

				$output .= '<table class="form-table">';
				$output .= '<tr>';

				$output .= '<td class="alignright"><label for="wcrb_payment_datetime" class="text-right">' . esc_html__( 'Payment Date', 'computer-repair-shop' ) . '</label></td>';
				$output .= '<td><input type="datetime-local" id="wcrb_payment_datetime" class="form-control" name="wcrb_payment_datetime" value="' . esc_html( wp_date( 'Y-m-d H:i:s' ) ) . '" /></td>';

				$output .= '</tr>';

				$output .= '<tr>';

				$output .= '<td class="alignright"><label for="wcrb_transaction_id" class="text-right">' . esc_html__( 'Transaction ID', 'computer-repair-shop' ) . '</label></td>';
				$output .= '<td><input type="text" id="wcrb_transaction_id" class="form-control" name="wcrb_transaction_id" value="" /></td>';

				$output .= '</tr>';
				$output .= '</table>';
				$output .= '</div><!-- the_payment_date /-->';

				$output .= '<div class="wcrb_the_payment_payment">';
				$output .= '<table class="form-table table">';
				$output .= '<tr>';
				$output .= '<td>';
				$output .= '<label>' . esc_html__( 'Payment Status', 'computer-repair-shop' ) . '
									<select name="wcRB_payment_status" required class="form-select form-control"><option value="">' . esc_html__( 'Select Status', 'computer-repair-shop' ) . '</option>';
						$output .= $this->wc_generate_payment_status_options( '' );
						$output .= '</select>
										</label>';
				$output .= '</td>';
				$output .= '<td>';
				$output .= '<label>' . esc_html__( 'Payment Method', 'computer-repair-shop' ) . '
							<select name="wcRB_payment_method" required class="form-control form-select">
							<option value="">' . esc_html__( 'Select Method', 'computer-repair-shop' ) . '</option>
							' . $this->wc_generate_payment_method_options( 'NO', 'NO', '' ) . '
							</select>
							</label>';
				$output .= '</td>';
				$output .= '</tr>';

				$output .= '<tr>';
				$output .= '<td><label>' . esc_html__( 'Job Status', 'computer-repair-shop' ) . '
							<select name="wcRB_after_jobstatus" required class="form-control form-select">
							<option value="">' . esc_html__( 'Change job status', 'computer-repair-shop' ) . '</option>
							' . wc_generate_status_options( $wc_order_status ) . '
							</select>
							</label></td>';
				$output .= '<td>
							<label for="wcRb_payment_amount">' . esc_html__( 'Payment Amount', 'computer-repair-shop' ) . '
							<input type="number" class="form-control" step="any" required id="wcRb_payment_amount" name="wcRb_payment_amount" value="0.00"></label></td>';
				$output .= '</tr>';
				$output .= '</table>';
				$output .= '</div><!-- the_payment_date /-->';
				
				$output .= wp_nonce_field( 'wcrb_nonce_add_payment', 'wcrb_nonce_add_payment_field', true, false );
				
				$output .= '<input type="hidden" name="wcrb_job_id" value="' . esc_html( $_jl_payment_id ) . '" />';
				if ( wc_rs_license_state() ) {
					$output .= '<table class="form-table widthfifty">
									<tr><td>
										<button class="button button-primary expanded btn btn-primary btn-sm" type="submit" value="Submit">' . esc_html__( 'Add Payment', 'computer-repair-shop' ) . '</button>
									</td><td>
									</fieldset><small>' . esc_html__( '(*) fields are required', 'computer-repair-shop' ) . '</small>
									</td></tr>
								</table>';
				} else {
					$output .= wcrb_pro_required_notice();
				}

				$allowedHTML = wc_return_allowed_tags(); 
				$message = wp_kses( $output, $allowedHTML );
			else:
				$message = esc_html__( 'Not payable balance', 'computer-repair-shop' );
			endif;
		else: 
			$message = esc_html__( 'Could not find the job id', 'computer-repair-shop' );
		endif;
					
		$values['message'] = $message;
		$values['success'] = "YES";

		wp_send_json( $values );
		wp_die();
	}

	function wc_joblist_add_payment_form() {
		$allowedHTML = wc_return_allowed_tags(); 
		$content = wc_cr_add_js_fields_for_currency_formating();
		echo wp_kses( $content, $allowedHTML );
	?>
		<!-- Modal for Post Entry /-->
		<div class="reveal" id="addjoblistpaymentreveal" data-reveal>
		<h2><?php echo esc_html__( 'Make a payment', 'computer-repair-shop' ); ?></h2>
			<form class="" method="post" name="wcrb_jl_form_submit_payment" data-success-class=".set_addpayment_joblist_message">
			<div id="replacementpart_joblist_formfields">
				<!-- Replacementpart starts /-->
				<!-- Replacementpart Ends /-->
			</div></form>
			<button class="close-button" data-close aria-label="Close modal" type="button">
				<span aria-hidden="true">&times;</span>
			</button>
		</div>
		<?php
	}

	function return_payment_taking_link( $job_id ) {
		if ( empty( $job_id ) ) {
			return;
		}

		$the_html = '<div class="two-equal-buttons">';
		
		$the_html .= '<a class="button button-primary button-small" data-open="wc_rb_modal_takePayment">' . esc_html__( 'Take On-Site Payment', 'computer-repair-shop' ) . '</a>';
		add_filter( 'admin_footer', array( $this, 'wc_add_receive_payment_modal'), 10 );

		//For online Payment button first check the system.
		if ( class_exists( 'WooCommerce' ) ) {
			$the_html .= '<a class="button expanded button-primary button-small" style="width:100%;margin-top:10px;" recordid="' . $job_id . '" target="wc_rb_generate_woo_order">' . esc_html__( 'Generate Online Payment Link', 'computer-repair-shop' ) . '</a>';
		}
		$the_html .= '</div>';

		return $the_html;
	}

	function wc_add_receive_payment_modal() {
		$theJobId = '';
		if ( isset( $_GET['post'] ) && ! empty( $_GET['post'] )  ) {
			$theJobId = sanitize_text_field( $_GET['post'] );
		}
		if ( empty( $theJobId ) ) {
			return;
		}

		$output = '<div class="reveal" id="wc_rb_modal_takePayment" data-reveal>';
		$output .= '<h2>' . esc_html__( 'Make a payment', 'computer-repair-shop' ) . '</h2>';

		$output .= '<form action="" method="post" name="wcrb_form_submit_payment">';

		$output .= '<div class="wcrb_the_payment_info"><div class="wcrb_payment_status_msg"></div>';
		$output .= '<table class="grey-bg wc_table wcrb_payment_table">';

		$output .= '<tr><td class="grey-bg">' . esc_html__( 'Payable', 'computer-repair-shop' ) . ' <span class="wcrb_amount_payable">0.00</span><input class="wcrb_amount_payable_value" type="hidden" value="" /></td><td>&nbsp;</td></tr>';
		$output .= '<tr><td class="orange-bg">' . esc_html__( 'Paying', 'computer-repair-shop' ) . ' <span class="wcrb_amount_paying">0.00</span></td>';
		$output .= '<td class="blue-bg">' . esc_html__( 'Balance', 'computer-repair-shop' ) . ' <span class="wcrb_amount_balance">0.00</span></td></tr>';

		$output .= '</table>';
		$output .= '</div><!-- the_payment_info /-->';

		$output .= '<div class="wcrb_the_payment_note">';
		
		$output .= '<label>' . esc_html__( 'Notes', 'computer-repair-shop' );
		$output .= '<textarea name="wcrb_payment_note" rows="1"></textarea><label>';

		$output .= '</div><!-- the_payment_note /-->';

		$output .= '<div class="wcrb_the_payment_date">';

		$output .= '<div class="grid-x grid-padding-x">
					<div class="small-3 cell">
						<label for="wcrb_payment_datetime" class="text-right">' . esc_html__( 'Payment Date', 'computer-repair-shop' ) . '</label>
					</div>
					<div class="small-9 cell">
						<input type="datetime-local" id="wcrb_payment_datetime" name="wcrb_payment_datetime" value="' . esc_html( wp_date( 'Y-m-d H:i:s' ) ) . '" />
					</div></div>';

		$output .= '<br><div class="grid-x grid-padding-x">
					<div class="small-3 cell">
						<label for="wcrb_transaction_id" class="text-right">' . esc_html__( 'Transaction ID', 'computer-repair-shop' ) . '</label>
					</div>
					<div class="small-9 cell">
						<input type="text" id="wcrb_transaction_id" name="wcrb_transaction_id" value="" />
					</div></div>';

		$output .= '</div><!-- the_payment_date /-->';

		$output .= '<div class="wcrb_the_payment_payment">';

		$output .= '<div class="grid-container">';
		
			$output .= '<div class="grid-x grid-padding-x">';
				$output .= '<div class="medium-6 cell">
							<label>' . esc_html__( 'Payment Status', 'computer-repair-shop' ) . '
							<select name="wcRB_payment_status" class="form-control form-select" required><option value="">' . esc_html__( 'Select Status', 'computer-repair-shop' ) . '</option>';
							
				if ( empty ( $wc_payment_status ) ) {
					$wc_payment_status = '';
				}
				$output .= $this->wc_generate_payment_status_options( $wc_payment_status );
				$output .= '</select>
								</label>
							</div>';

				$output .= '<div class="medium-6 cell">
								<label>' . esc_html__( 'Payment Method', 'computer-repair-shop' ) . '
								<select name="wcRB_payment_method" class="form-control form-select" required>
								<option value="">' . esc_html__( 'Select Method', 'computer-repair-shop' ) . '</option>
								' . $this->wc_generate_payment_method_options( 'NO', 'NO', '' ) . '
								</select>
								</label>
							</div>';
			$output .= '</div>';
		
			$output .= '<div class="grid-x grid-padding-x">';
				$output .= '<div class="medium-offset-3 medium-3 small-3 cell">';
				$output .= '<label for="wcRb_payment_amount" class="text-right">' . esc_html__( 'Amount', 'computer-repair-shop' ) . '</label>';
				$output .= '</div>';

				$output .= '<div class="medium-6 small-6 cell">';
				$output .= '<input type="number" step="any" required id="wcRb_payment_amount" name="wcRb_payment_amount" value="0.00">';
				$output .= '</div>';
			$output .= '</div>';

		$output .= '</div>';

		$output .= '</div><!-- the_payment_date /-->';
		
		$output .= wp_nonce_field( 'wcrb_nonce_add_payment', 'wcrb_nonce_add_payment_field', true, false );
		
		$output .= '<input type="hidden" name="wcrb_job_id" value="' . $theJobId . '" />';
		if ( wc_rs_license_state() ) {
			$output .= '<div class="grid-x grid-margin-x">
							<fieldset class="cell medium-6">
								<button class="button button-primary expanded" type="submit" value="Submit">' . esc_html__( 'Add Payment', 'computer-repair-shop' ) . '</button>
							</fieldset><small>' . esc_html__( '(*) fields are required', 'computer-repair-shop' ) . '</small>
						</div>';
		} else {
			$output .= wcrb_pro_required_notice();
		}
		
		$output .= '</form>';

		$output .= '<button class="close-button" data-close type="button">
		  <span aria-hidden="true">&times;</span>
		</button>
	  </div>';

	  $allowedHTML = wc_return_allowed_tags(); 
	  echo wp_kses( $output, $allowedHTML );
	}

    function add_payment_status_tab_in_settings_menu() {
        $active = '';
        if ( isset( $_GET['update_payment_status'] ) && ! empty ( $_GET['update_payment_status'] ) ) {
            $active = ' is-active';
        }
        $menu_output = '<li class="tabs-title' . esc_attr($active) . '" role="presentation">';
        $menu_output .= '<a href="#wc_rb_payment_status" role="tab" aria-controls="wc_rb_payment_status" aria-selected="true" id="wc_rb_payment_status-label">';
        $menu_output .= '<h2>' . esc_html__( 'Payment Status', 'computer-repair-shop' ) . '</h2>';
        $menu_output .=	'</a>';
        $menu_output .= '</li>';

        echo wp_kses_post( $menu_output );
    }
	
	function add_payment_status_tab_in_settings_body() {
        global $wpdb;

        $active = '';
        if ( isset( $_GET['update_payment_status'] ) && ! empty ( $_GET['update_payment_status'] ) ) {
            $active = ' is-active';
        }

		$is_active = wc_rs_license_state();

		$setting_body = '<div class="tabs-panel team-wrap' . esc_attr($active) . '" 
        id="wc_rb_payment_status" 
        role="tabpanel" 
        aria-hidden="true" 
        aria-labelledby="wc_rb_payment_status-label">';

        if ( $is_active ) {
            $setting_body .= '<p class="help-text">
                                <a class="button button-primary button-small" data-open="paymentStatusFormReveal">'.
                                     esc_html__("Add New Payment Status", "computer-repair-shop")
                                .'</a></p>';
            add_filter( 'admin_footer', array( $this, 'wc_add_payment_status_form' ) );
        } else {
            $setting_body .= wcrb_pro_required_notice();
        }

        $setting_body .= '<div id="payment_status_wrapper">
        <table id="paymentStatus_poststuff" class="wp-list-table widefat fixed striped posts">
            <thead>
                <tr>
                    <th class="column-id">' . esc_html__( 'ID', 'computer-repair-shop' ) . '</th>
                    <th>' . esc_html__( 'Name', 'computer-repair-shop' ) . '</th>
                    <th>' . esc_html__( 'Slug', 'computer-repair-shop' ) . '</th>
                    <th>' . esc_html__( 'Description', 'computer-repair-shop' ) . '</th>
                    <th class="column-id">' . esc_html__( 'Status', 'computer-repair-shop' ) . '</th>
                    <th class="column-id">' . esc_html__( 'Actions', 'computer-repair-shop' ) . '</th>
                </tr>
            </thead>';

        $setting_body .= '<tbody>';

        $computer_repair_payment_status = $wpdb->prefix.'wc_cr_payment_status';
            
        $select_query 	= "SELECT * FROM `" . $computer_repair_payment_status . "`";
        $select_results = $wpdb->get_results( $select_query ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
            
        $output = '';
        foreach( $select_results as $result ) {
            $output .= '<tr><td>' . esc_html( $result->status_id ) . '</td>';
            $output .= '<td><strong>' . esc_html( $result->status_name ) . '</strong></td>';
            $output .= '<td>' . esc_html( $result->status_slug ) . '</td>';
            $output .= '<td>' . esc_html( $result->status_description ) . '</td>';
            if ( $is_active ) {
                $output .= '<td><a href="#" title="'.esc_html__("Change Status", "computer-repair-shop").'" class="change_tax_status"  data-security="' . wp_create_nonce( 'request_statusupdates_security' ) . '" data-type="paymentStatus" data-value="'.esc_attr($result->status_id).'">'.esc_html( $result->status_status ).'</a></td>';
            } else {
                $output .= '<td>' . esc_html( $result->status_status ) . '</td>';
            }

            // Renaming a status is always allowed; only its slug is locked so
            // already-recorded payments keep pointing at the same row.
            $output .= '<td><a href="'.esc_url( add_query_arg( 'update_payment_status', $result->status_id, remove_query_arg( 'update_status' ) ) ).'" class="update_tax_status" data-type="status" data-value="'.esc_attr($result->status_id).'">'.esc_html__("Edit", "computer-repair-shop").'</a>';
            $output .= '</td></tr>';
        }
        $setting_body .= $output;
        
        $setting_body .= '</tbody>';
       
        $setting_body .= '</table></div><!-- Payment Status Wrapper /-->';

		$setting_body .= '<div class="wc-rb-payment-methods">';
		$setting_body .= '<h2>' . esc_html__( 'Payment Methods', 'computer-repair-shop' ) . '</h2>';

		// Custom methods (Pro). The list renders for everyone so the feature is
		// discoverable, but the "add" button is only printed with a licence.
		$custom_payment_methods = $this->wc_return_custom_payment_methods( 'all' );

		$setting_body .= '<h3>' . esc_html__( 'Custom Payment Methods', 'computer-repair-shop' ) . '</h3>';

		if ( $is_active ) {
			$setting_body .= '<p class="help-text"><a class="button button-primary button-small" data-open="paymentMethodFormReveal">'
				. esc_html__( 'Add New Payment Method', 'computer-repair-shop' )
				. '</a></p>';
			add_filter( 'admin_footer', array( $this, 'wc_add_payment_method_form' ) );
		} else {
			$setting_body .= wcrb_pro_required_notice( esc_html__( 'Adding your own payment methods (Debit Card, Credit Card, …) is a Pro feature. Plugin activation required.', 'computer-repair-shop' ) );
		}

		$setting_body .= '<table class="wp-list-table widefat fixed striped posts">
			<thead><tr>
				<th class="column-id">' . esc_html__( 'ID', 'computer-repair-shop' ) . '</th>
				<th>' . esc_html__( 'Name', 'computer-repair-shop' ) . '</th>
				<th>' . esc_html__( 'Slug', 'computer-repair-shop' ) . '</th>
				<th>' . esc_html__( 'Description', 'computer-repair-shop' ) . '</th>
				<th>' . esc_html__( 'Type', 'computer-repair-shop' ) . '</th>
				<th class="column-id">' . esc_html__( 'Status', 'computer-repair-shop' ) . '</th>
			</tr></thead><tbody>';

		if ( empty( $custom_payment_methods ) ) {
			$setting_body .= '<tr><td colspan="6">' . esc_html__( 'No custom payment methods yet.', 'computer-repair-shop' ) . '</td></tr>';
		} else {
			foreach ( $custom_payment_methods as $method ) {
				$setting_body .= '<tr>';
				$setting_body .= '<td>' . (int) $method->method_id . '</td>';
				$setting_body .= '<td><strong>' . esc_html( $method->method_name ) . '</strong></td>';
				$setting_body .= '<td><code>' . esc_html( $method->method_slug ) . '</code></td>';
				$setting_body .= '<td>' . esc_html( $method->method_description ) . '</td>';
				$setting_body .= '<td>' . esc_html( ( 'online' === $method->method_type ) ? __( 'Online', 'computer-repair-shop' ) : __( 'On-site', 'computer-repair-shop' ) ) . '</td>';
				if ( $is_active ) {
					$setting_body .= '<td><a href="#" class="change_tax_status" data-security="' . wp_create_nonce( 'request_statusupdates_security' ) . '" data-type="paymentMethod" data-value="' . esc_attr( $method->method_id ) . '">' . esc_html( $method->method_status ) . '</a></td>';
				} else {
					$setting_body .= '<td>' . esc_html( $method->method_status ) . '</td>';
				}
				$setting_body .= '</tr>';
			}
		}

		$setting_body .= '</tbody></table>';

		$setting_body .= '<h3>' . esc_html__( 'Built-in Methods', 'computer-repair-shop' ) . '</h3>';
		$setting_body .= '<form data-async data-abide class="needs-validation" novalidate method="post" data-success-class=".methods_success_msg">';
		$setting_body .= '<fieldset class="fieldset">';
		$setting_body .= '<legend>' . esc_html__( 'Select Payment Methods', 'computer-repair-shop' ) . '</legend>';
		
		$receive_array = $this->wc_return_payment_methods_array();
		$defaultMethods = get_option( 'wc_rb_payment_methods_active' );
		
		// Should be replaced with:
		if ( is_string( $defaultMethods ) ) {
			$defaultMethodsC = @unserialize( $defaultMethods );
			if ( $defaultMethodsC === false && $defaultMethods !== serialize(false) ) {
				$defaultMethodsC = array();
			}
		} else {
			$defaultMethodsC = $defaultMethods;
		}

		// Ensure it's an array
		if ( ! is_array( $defaultMethodsC ) ) {
			$defaultMethodsC = array();
		}

		foreach ( $receive_array as $the_array ) {
			$theName   		= ( isset ( $the_array['name'] ) && ! empty ( $the_array['name'] ) ) ? $the_array['name'] : '';
			$theLabel  		= ( isset ( $the_array['label'] ) && ! empty ( $the_array['label'] ) ) ? $the_array['label'] : '';
			$theStatus 		= ( isset ( $the_array['status'] ) && ! empty ( $the_array['status'] ) ) ? $the_array['status'] : '';
			$theDescription = ( isset ( $the_array['description'] ) && ! empty ( $the_array['description'] ) ) ? $the_array['description'] : '';

			$theChecked = '';
			if ( is_array( $defaultMethodsC ) ) {
				$theChecked = ( in_array ( $theName, $defaultMethodsC ) ) ? ' checked' : '';
			}

			if ( ! empty ( $theName ) && ! empty ( $theLabel )  ) {
				$setting_body .= ( ! empty ( $theDescription ) ) ? '<br>' : '';
				$setting_body .= '<label for="' . $theName . '"><input ' . $theChecked . ' id="' . $theName . '" name="wc_rb_payment_method[]" value="' . $theName . '" type="checkbox">' . $theLabel;
				$setting_body .= ( ! empty ( $theDescription ) ) ? ' <small>' . $theDescription . '</small>' : '';
				$setting_body .= '</label>';
			}
		}
		$setting_body .= '</fieldset>';
		
		$setting_body .= '<br><fieldset class="fieldset">';
		// Disable Email Setting
		$disable_email = get_option( 'wcrb_disable_email_for_payment_link', 'no' );
		$checked = ( $disable_email == 'yes' ) ? ' checked' : '';
		
		$setting_body .= '<label for="wcrb_disable_email_for_payment_link">';
		$setting_body .= '<input' . $checked . ' id="wcrb_disable_email_for_payment_link" name="wcrb_disable_email_for_payment_link" value="yes" type="checkbox">';
		$setting_body .= esc_html__( 'Disable email notification when onlien payment link is generated', 'computer-repair-shop' );
		$setting_body .= '</label><br>';
		
		// Email Subject Setting
		$email_subject = get_option( 'wcrb_payment_link_email_subject', esc_html__( 'Online Payment Link for Your Job', 'computer-repair-shop' ) . ' | ' . get_bloginfo( 'name' ) );

		$setting_body .= '<label>' . esc_html__( 'Email Subject', 'computer-repair-shop' );
		$setting_body .= '<input type="text" name="wcrb_payment_link_email_subject" value="' . esc_html( $email_subject ) . '" class="form-control">';
		$setting_body .= '</label><br>';
		
		// Email Body Setting
$message = 'Hello {{customer_full_name}},

Online Payment Link for Your Job.

Your job {{case_number}} is ready for payment.

<strong>Amount to Pay:</strong> {{payment_amount}}

<strong>Please pay online by clicking the link below:</strong> <a href="{{payment_url}}" style="background-color: #0073aa; color: white; padding: 12px 24px; text-decoration: none; border-radius: 4px; display: inline-block; font-weight: bold;">Pay Now</a>

Or copy this URL: {{payment_url}}

Or scan the QR code below to make the payment:

{{payment_qr_code}}

You can also check your job status here: <a href="{{status_check_link}}">{{status_check_link}}</a>

Thank you again for your business!';

		$email_body = get_option( 'wcrb_payment_link_email_body', $message );

		$setting_body .= '<label>' . esc_html__( 'Email body', 'computer-repair-shop' ) .'<br>
							'. esc_html__( 'Available Keywords', 'computer-repair-shop' ) .' {{customer_full_name}} {{customer_device_label}} {{order_invoice_details}} {{job_id}} {{case_number}} <br> {{payment_amount}} {{payment_url}} {{status_check_link}} {{payment_qr_code}}';

		$setting_body .= '<textarea name="wcrb_payment_link_email_body" rows="8" class="form-control">' . wp_kses_post( $email_body ) . '</textarea>';
		$setting_body .= '</label>';
		
		$setting_body .= '</fieldset>';

		// Add SMS Settings section
		$setting_body .= '<br><fieldset class="fieldset">';
		$setting_body .= '<legend>' . esc_html__( 'SMS Notification Settings', 'computer-repair-shop' ) . '</legend>';

		// SMS Enabled Setting
		$sms_enabled = get_option( 'wcrb_payment_link_sms_enabled', 'no' );
		$checked = ( $sms_enabled == 'yes' ) ? ' checked' : '';

		$setting_body .= '<label for="wcrb_payment_link_sms_enabled">';
		$setting_body .= '<input' . $checked . ' id="wcrb_payment_link_sms_enabled" name="wcrb_payment_link_sms_enabled" value="yes" type="checkbox">';
		$setting_body .= esc_html__( 'Enable SMS notification when online payment link is generated', 'computer-repair-shop' );
		$setting_body .= '</label><br>';

		// SMS Text Template
		$default_sms_template = 'Hello {{customer_full_name}}, your job {{case_number}} is ready for payment. Amount: {{payment_amount}}. Pay online: {{payment_url}} Or scan QR: {{payment_qr_code}}';

		$sms_template = get_option( 'wcrb_payment_link_sms_text', $default_sms_template );

		$setting_body .= '<label>' . esc_html__( 'SMS Text Template', 'computer-repair-shop' ) . '<br>';
		$setting_body .= esc_html__( 'Available Keywords:', 'computer-repair-shop' ) . ' {{customer_full_name}} {{customer_device_label}} {{case_number}} {{payment_amount}} {{payment_url}} {{payment_qr_code}}';
		$setting_body .= '<textarea name="wcrb_payment_link_sms_text" rows="4" class="form-control">' . esc_textarea( $sms_template ) . '</textarea>';
		$setting_body .= '<small>' . esc_html__( 'Maximum 160 characters recommended for SMS', 'computer-repair-shop' ) . '</small>';
		$setting_body .= '</label>';

		$setting_body .= '</fieldset>';

		$setting_body .= '<input type="hidden" name="form_type" value="wc_rb_update_methods_ac" />';
		$setting_body .= wp_nonce_field( 'wcrb_nonce_adrepairbuddy', 'wcrb_nonce_adrepairbuddy_field', true, false );

		if ( $is_active ) {
			$setting_body .= '<button type="submit" class="button button-primary" data-type="rbsubmitmethods">' . esc_html__( 'Update Methods', 'computer-repair-shop' ) . '</button>';
		} else {
			$setting_body .= wcrb_pro_required_notice();
		}
		$setting_body .= '</form>';

		$setting_body .= '<div class="methods_success_msg"></div>';
		$setting_body .= '</div><!-- wc rb payment methods /-->';

		$WCRB_SUPPORT_DOCS = WCRB_SUPPORT_DOCS::getInstance();
		$setting_body .= $WCRB_SUPPORT_DOCS->return_helpful_link_payments();

		$setting_body .= '</div><!-- Tabs Panel /-->';

		$allowedHTML = ( function_exists( 'wc_return_allowed_tags' ) ) ? wc_return_allowed_tags() : '';
		echo wp_kses( $setting_body, $allowedHTML );
	}

	function wc_post_payment_status() { 
		global $wpdb;

		if ( ! wc_rs_license_state() ) {
			$values['message'] = esc_html__( 'Pro feature! Plugin activation required.', 'computer-repair-shop' );
			$values['success'] = 'YES';
			wp_send_json( $values );
			wp_die();
		}

		if ( ! isset( $_POST['wcrb_nonce_paymentstatus_field'] ) || ! wp_verify_nonce( $_POST['wcrb_nonce_paymentstatus_field'], 'wcrb_nonce_paymentstatus' ) ) {
			$message = esc_html__( "Something is wrong with your submission!", "computer-repair-shop" );
		} else {

			$computer_repair_payment_status = $wpdb->prefix . 'wc_cr_payment_status';

			$form_type 			  = sanitize_text_field( $_POST['form_type'] );
			$status_name 		  = sanitize_text_field( $_POST['payment_status_name'] );
			$status_slug 		  = sanitize_text_field( $_POST['payment_status_slug'] );
			$status_description	  = sanitize_textarea_field( $_POST['payment_status_description'] );
			$status_status 		  = sanitize_text_field( $_POST['payment_status_status'] );	
			$status_email_message = '';

			if ( isset ( $_POST['form_type_status_payment'] ) && $_POST['form_type_status_payment'] == 'update' ) {
				if ( isset ( $_POST['status_id'] ) && is_numeric( $_POST['status_id'] ) ) {
					$update_form = sanitize_text_field( $_POST['status_id'] );
				}
			}

			if ( $form_type == 'payment_status_form' ) {
				//Process form
				if ( empty ( $status_name ) ) {
					$message = esc_html__("Name required", "computer-repair-shop");
				} elseif ( empty ( $status_slug ) ) {
					$message = esc_html__( 'Slug is required', 'computer-repair-shop' );
				} else {
					if ( isset ( $update_form ) && is_numeric( $update_form ) ) {
						//Update functionality
						//
						// The slug is deliberately NOT updated: payments/jobs already
						// store it, so changing it would orphan their history. The
						// posted slug is ignored rather than trusted.
						$data 	= array(
							'status_name' 			=> $status_name,
							'status_description' 	=> $status_description,
							'status_status' 		=> $status_status, 
						); 
						$where 	= ['status_id' 	=> $update_form];

						$update_row = $wpdb->update( $computer_repair_payment_status, $data, $where ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

						$message = esc_html__( "Settings updated!", "computer-repair-shop" );
					} else {
						$insert_query =  "INSERT INTO `{$computer_repair_payment_status}` VALUES( NULL, %s, %s, %s, %s, %s )";
		
						$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
								/* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
								$wpdb->prepare( $insert_query, $status_name, $status_slug, $status_description, $status_email_message, $status_status )
						);

						$status_id = $wpdb->insert_id;

						$message = esc_html__( 'Settings updated!', 'computer-repair-shop' );
					}
				}
			} else {
				$message = esc_html__( 'Invalid Form', 'computer-repair-shop' );	
			}
		}

		$values['message'] = $message;
		$values['success'] = "YES";

		wp_send_json( $values );
		wp_die();
	}

	/**
	 * AJAX: add a custom payment method (Pro).
	 */
	function wc_post_payment_method() {
		global $wpdb;

		$values = array( 'success' => 'NO', 'message' => '' );

		if ( ! wc_rs_license_state() ) {
			$values['message'] = esc_html__( 'Pro feature! Plugin activation required.', 'computer-repair-shop' );
			wp_send_json( $values );
			wp_die();
		}

		if ( ! isset( $_POST['wcrb_nonce_paymentmethod_field'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wcrb_nonce_paymentmethod_field'] ) ), 'wcrb_nonce_paymentmethod' ) ) {
			$values['message'] = esc_html__( 'Something is wrong with your submission!', 'computer-repair-shop' );
			wp_send_json( $values );
			wp_die();
		}

		$name = isset( $_POST['payment_method_name'] ) ? sanitize_text_field( wp_unslash( $_POST['payment_method_name'] ) ) : '';
		$slug = isset( $_POST['payment_method_slug'] ) ? sanitize_key( wp_unslash( $_POST['payment_method_slug'] ) ) : '';
		$desc = isset( $_POST['payment_method_description'] ) ? sanitize_text_field( wp_unslash( $_POST['payment_method_description'] ) ) : '';
		$type = ( isset( $_POST['payment_method_type'] ) && 'online' === $_POST['payment_method_type'] ) ? 'online' : 'onsite';

		$table = $wpdb->prefix . 'wc_cr_payment_methods';

		if ( '' === $name ) {
			$values['message'] = esc_html__( 'Method name is required.', 'computer-repair-shop' );
		} elseif ( '' === $slug ) {
			$values['message'] = esc_html__( 'Slug is required and must contain a-z, 0-9 or dashes.', 'computer-repair-shop' );
		} elseif ( $this->wcrb_is_builtin_payment_method( $slug ) ) {
			// Reusing a built-in slug would change the label of existing payments.
			$values['message'] = esc_html__( 'That slug is already used by a built-in method. Please choose another.', 'computer-repair-shop' );
		} else {
			$existing = $wpdb->get_var( $wpdb->prepare( "SELECT method_id FROM {$table} WHERE method_slug = %s", $slug ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			if ( $existing ) {
				$values['message'] = esc_html__( 'A payment method with that slug already exists.', 'computer-repair-shop' );
			} else {
				$inserted = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					$table,
					array(
						'method_name'        => $name,
						'method_slug'        => $slug,
						'method_description' => $desc,
						'method_type'        => $type,
						'method_status'      => 'active',
					),
					array( '%s', '%s', '%s', '%s', '%s' )
				);

				if ( false === $inserted ) {
					$values['message'] = esc_html__( 'The payment method could not be saved.', 'computer-repair-shop' );
				} else {
					$values['message'] = esc_html__( 'Payment method added!', 'computer-repair-shop' );
					$values['success'] = 'YES';
				}
			}
		}

		wp_send_json( $values );
		wp_die();
	}

	function wc_rb_generate_woocommerce_order() {
		$error = 0;
		if ( ! isset( $_POST['wcrb_nonce_adrepairbuddy_field'] ) || ! wp_verify_nonce( $_POST['wcrb_nonce_adrepairbuddy_field'], 'wcrb_nonce_adrepairbuddy' ) ) {
			$message = esc_html__( "Something is wrong with your submission!", "computer-repair-shop" );
		} else {
			if ( wcrb_is_method_woocommerce() == FALSE ) {
				$message = esc_html__( 'Woo Method and WooCommerce should be active.', 'computer-repair-shop' );            
				$error = 1;
			}

			if ( !isset( $_POST['wcrb_submit_type'] ) || $_POST['wcrb_submit_type'] != 'create_the_order' ) {
				$message = esc_html__( 'Unknown data!', 'computer-repair-shop' );
				$error = 1;
			}

			if ( ! isset( $_POST['wcrb_job_id'] ) || empty( $_POST['wcrb_job_id'] ) ) {
				$message = esc_html__( 'Unknown data!', 'computer-repair-shop' );
				$error = 1;
			}
			if ( ! wc_rs_license_state() ) {
				$message = esc_html__( 'Pro feature! Plugin activation required.', 'computer-repair-shop' );
				$error = 1;
			}
			
			if ( $error == 0 ) :
				$theJobId   = sanitize_text_field( $_POST['wcrb_job_id'] );
				$orders_array = $this->wc_return_woo_order_numbers( $theJobId );

				$theBalance    = 0;
				$receiving      = $this->wc_return_receivings_total( $theJobId );
				$theGrandTotal  = wc_order_grand_total( $theJobId, 'grand_total' );
				$theBalance     = $theGrandTotal - $receiving;

				if ( $theBalance < 0.01 ) {
					$message = esc_html__( 'The remaining amount is less than 0.01 which is not enough to create WooCommerce Order.', 'computer-repair-shop' );
					if ( ! empty( $orders_array ) && is_array( $orders_array ) ) {
						$orderNumbs = implode(', ', $orders_array);
						$message .= '<br><br>' . esc_html__( 'Existing WooCommerce order numbers for this job', 'computer-repair-shop' ) . ': ' . $orderNumbs;
					}
				} else {
					// Create order as pending initially
					$order_obj = $this->wc_create_wooCommerce_order_return_id( $theJobId );
					$order_id  = $order_obj->get_id();

					if ( empty( $order_id ) ) {
						$message = esc_html__( 'Something is wrong with your submission!', 'computer-repair-shop' );
					} else {
						// Add items to the order
						$this->wc_add_items_from_job_to_woo( $theJobId, 'parts', $order_id );
						$this->wc_add_items_from_job_to_woo( $theJobId, 'services', $order_id );
						$this->wc_add_items_from_job_to_woo( $theJobId, 'products', $order_id );
						$this->wc_add_items_from_job_to_woo( $theJobId, 'extras', $order_id );

						// Refresh the order object after adding items
						$order_obj = wc_get_order($order_id);
						
						// Apply discount for already received payments
						if ($receiving > 0) {
							// Calculate current total BEFORE adding fee
							$order_obj->calculate_totals();
							$current_total = $order_obj->get_total();

							// Cap discount to current total to prevent negative/zero total
							$discount = min($receiving, $current_total);
							$fee_amount = -1 * $discount; // Make negative

							$WCfee = new WC_Order_Item_Fee();
							$WCfee->set_name( esc_html__( 'Received', 'computer-repair-shop'));
							$WCfee->set_amount($fee_amount);
							$WCfee->set_total($fee_amount);
							$WCfee->set_tax_status('none'); // Make fee non-taxable
							
							// Add fee to order
							$order_obj->add_item($WCfee);
						}

						// Recalculate totals after adding discount fee
						$order_obj->calculate_totals();
						$order_obj->save();

						// Get final order total
						$order_total = $order_obj->get_total();
						
						// Check if total is valid
						if ($order_total <= 0) {
							$message = esc_html__( 'Order total is invalid. Cannot generate payment link.', 'computer-repair-shop' );
						} else {
							// Set payment method
							$gateways = WC()->payment_gateways->get_available_payment_gateways();

							if (empty($gateways)) {
								$message = esc_html__( 'No payment gateways available.', 'computer-repair-shop' );
							} else {
								// Only auto-set payment method if there's exactly one gateway
								// Otherwise, let customer choose at checkout
								if (count($gateways) === 1) {
									$first_gateway = reset($gateways);
									$order_obj->set_payment_method($first_gateway->id);
									$order_obj->set_payment_method_title($first_gateway->get_title());
								}
								// For multiple gateways, don't set any specific method - let WooCommerce handle it
								
								// Set status to pending payment explicitly
								$order_obj->set_status('pending');
								$order_obj->save();
								
								$payment_url = $order_obj->get_checkout_payment_url();
								$theCaseNumber = get_post_meta( $theJobId, '_case_number', true );
								$payment_url = ( ! empty( $payment_url ) ) ? wcrb_create_short_url( $payment_url, 'payment_' . $theCaseNumber . '_' . $order_id ) : $payment_url;

								$user_id                = get_current_user_id();
								$wcrb_payment_datetime  = wp_date( 'Y-m-d H:i:s' );
								
								// Record payment in our system
								$args = array(
									'date'              => $wcrb_payment_datetime, 
									'order_id'          => $theJobId,
									'receiver_id'       => $user_id,
									'method'            => 'woocommerce',  // Keep as woocommerce for tracking
									'identifier'        => 'Online Payment Link',
									'payment_status'    => 'pending',  // Change to pending since no payment made yet
									'note'              => esc_html__( 'Payment link generated', 'computer-repair-shop' ) . ' : <a href="' . $payment_url . '" target="_blank">' . esc_html__( 'View Order', 'computer-repair-shop' ) . '</a>',
									'amount'            => $order_total,
									'discount'          => '0.0',
									'status'            => 'active',
									'woo_orders'        => $order_id,
									'transaction_id'	=> $order_id,
									'currency'			=> get_option( 'wc_cr_selected_currency' )
								);
								$this->record_a_payment( $args );

								// Send email about payment link to Customer
								$message = $this->wc_send_payment_link_to_customer_email( $theJobId, $order_id, $payment_url, $order_total );
								$sms_message = $this->wc_send_payment_link_sms( $theJobId, $order_id, $payment_url, $order_total );

							}
						}
					}
				}
			endif;
		}
		$values['message'] = $message;
		$values['success'] = "YES";

		wp_send_json( $values );
		wp_die();
	}

	/**
	 * Send SMS notification for payment link
	 * 
	 * @param int $job_id Job ID
	 * @param int $order_id WooCommerce order ID
	 * @param string $payment_url Already-shortened payment URL
	 * @param float $order_total Order total amount
	 * @return string Status message
	 */
	function wc_send_payment_link_sms( $job_id, $order_id, $payment_url, $order_total ) {
		global $WCRB_EMAILS, $OBJ_SMS_SYSTEM;
		
		if ( empty( $job_id ) || empty( $payment_url ) ) {
			return '';
		}
		
		// Check if SMS is enabled globally
		$is_sms_active = get_option( 'wc_rb_sms_active' );
		if ( $is_sms_active != 'YES' ) {
			return '';
		}
		
		// Check if payment link SMS is enabled
		$sms_enabled = get_option( 'wcrb_payment_link_sms_enabled', 'no' );
		if ( $sms_enabled != 'yes' ) {
			return '';
		}
		
		// Get customer information
		$customer_id = get_post_meta( $job_id, '_customer', true );
		if ( empty( $customer_id ) ) {
			return '';
		}
		
		$customer_phone = get_user_meta( $customer_id, 'billing_phone', true );
		if ( empty( $customer_phone ) ) {
			return '';
		}
		
		// Get SMS template
		$default_sms_template = 'Hello {{customer_full_name}}, your job {{case_number}} is ready for payment. Amount: {{payment_amount}}. Pay online: {{payment_url}}';
		$sms_template = get_option( 'wcrb_payment_link_sms_text', $default_sms_template );
		
		if ( empty( $sms_template ) ) {
			return '';
		}
		
		// Replace keywords in SMS template
		$args = array( 'job_id' => $job_id, 'email_message' => $sms_template );
		$sms_message = $WCRB_EMAILS->return_body_replacing_keywords( $args );
		
		// Replace additional payment-specific keywords
		$payment_amount = wc_cr_currency_format( $order_total );
		$case_number = get_post_meta( $job_id, '_case_number', true );
		
		// Use the already-shortened payment URL passed to the function
		$sms_payment_url = $payment_url;
		
		// Create QR code URL for SMS (optional)
		$qr_code_url = 'https://quickchart.io/qr?text=' . rawurlencode( $sms_payment_url ) . '&size=150';
		$qr_code_url = ( ! empty( $qr_code_url ) ) ? wcrb_create_short_url( $qr_code_url, 'payment_qr_' . $case_number . '_' . $order_id ) : $qr_code_url;
		
		// Replace all placeholders
		$sms_message = str_replace( '{{payment_amount}}', $payment_amount, $sms_message );
		$sms_message = str_replace( '{{payment_url}}', $sms_payment_url, $sms_message );
		$sms_message = str_replace( '{{payment_qr_code}}', $qr_code_url, $sms_message );
		
		// Remove HTML tags for SMS
		$sms_message = wp_strip_all_tags( $sms_message );
		
		// Limit SMS length (recommended 160 characters for standard SMS)
		if ( strlen( $sms_message ) > 160 ) {
			$sms_message = substr( $sms_message, 0, 157 ) . '...';
		}
		
		// Send SMS
		$sms_result = $OBJ_SMS_SYSTEM->send_sms( $customer_phone, $sms_message, $job_id );
		
		// Record in job history
		if ( $sms_result ) {
			$argums = array(
				'job_id' => $job_id,
				'name' => esc_html__( 'Payment link SMS sent', 'computer-repair-shop' ),
				'type' => 'public',
				"field" => 'payment_link_sms_sent',
				"change_detail" => esc_html__( 'SMS sent to', 'computer-repair-shop' ) . ': ' . $customer_phone
			);
			
			$WCRB_JOB_HISTORY_LOGS = WCRB_JOB_HISTORY_LOGS::getInstance();
			$WCRB_JOB_HISTORY_LOGS->wc_record_job_history( $argums );
			
			return esc_html__( 'SMS notification sent to customer.', 'computer-repair-shop' );
		}
		
		return '';
	}

	function wc_send_payment_link_to_customer_email( $job_id, $order_id, $payment_url, $order_total ) {
		global $WCRB_EMAILS;

		if ( empty( $job_id ) || empty( $order_id )  || empty( $payment_url ) ) {
			return;
		}

		$_disableemail = get_option( 'wcrb_disable_email_for_payment_link', 'no' );
		
		$qrcode = '<div class="wcrb_job_qrcode_wrap text-center">';
		$qrcode .= '<img src="https://quickchart.io/qr?text=' . esc_html( rawurlencode( $payment_url ) ) . '&size=200" />';
		$qrcode .= '</div>';

		if ( $_disableemail == 'yes' ) {
			$message = esc_html__( 'Order generated copy link or send invoice to customer for payment.', 'computer-repair-shop' ) . ' <a href="' . esc_url( $payment_url ) . '" target="_blank">' . esc_html__( 'View/Copy Order URL', 'computer-repair-shop' ) . '</a>';
			$message .= $qrcode;

			return $message;
		}
		$email_subject = get_option( 'wcrb_payment_link_email_subject', esc_html__( 'Online Payment Link for Your Job', 'computer-repair-shop' ) . ' | ' . get_bloginfo( 'name' ) );

		// Email Body Setting
$message = 'Hello {{customer_full_name}},

Online Payment Link for Your Job.

Your job {{case_number}} is ready for payment.

<strong>Amount to Pay:</strong> {{payment_amount}}

<strong>Please pay online by clicking the link below:</strong> <a href="{{payment_url}}" style="background-color: #0073aa; color: white; padding: 12px 24px; text-decoration: none; border-radius: 4px; display: inline-block; font-weight: bold;">Pay Now</a>

Or copy this URL: {{payment_url}}

Or scan the QR code below to make the payment:

{{payment_qr_code}}

You can also check your job status here: <a href="{{status_check_link}}">{{status_check_link}}</a>

Thank you again for your business!';

		$email_body  = get_option( 'wcrb_payment_link_email_body', $message );

		$args = array( 'job_id' => $job_id, 'email_message' => $email_body );
		$email_body = $WCRB_EMAILS->return_body_replacing_keywords( $args );
		
		//Let's replace > additional keywords payment_url and payment_amount
		$email_body = str_replace( '{{payment_url}}', esc_url( $payment_url ), $email_body );
		$email_body = str_replace( '{{payment_amount}}', wc_cr_currency_format( $order_total ), $email_body );
		$email_body = str_replace( '{{payment_qr_code}}', $qrcode, $email_body );
		
		//convert encoded html back to html
		$email_body = wp_kses_post( html_entity_decode( $email_body, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		
		error_log( $email_body );

		$customer_id = get_post_meta( $job_id, '_customer', true );
		
		$argums = array( 'job_id' => $job_id, 'name' => esc_html__( 'Payment link sending failed', 'computer-repair-shop' ), 'type' => 'public', "field" => 'payment_link_sent', "change_detail" => esc_html__( 'Customer or customer email is not set.', 'computer-repair-shop' ) );

		if ( ! empty( $customer_id ) ) {
			$user_info 	= get_userdata( $customer_id );
			$user_email = $user_info->user_email;

			if ( ! empty( $user_email ) ) {
				if ( ! empty( $email_body ) ) {
					$to = $user_email;
					$subject = $email_subject;
					
					$_arguments = array( 'attach_pdf_invoice' => $job_id );

					$WCRB_EMAILS->send_email( $to, $subject, $email_body, $_arguments );
				}
				$argums = array( 'job_id' => $job_id, 'name' => esc_html__( 'Payment link sent', 'computer-repair-shop' ), 'type' => 'public', "field" => 'payment_link_sent', "change_detail" => $payment_url );
			}
		}
		// Record in job history log
		$WCRB_JOB_HISTORY_LOGS = WCRB_JOB_HISTORY_LOGS::getInstance();
		$WCRB_JOB_HISTORY_LOGS->wc_record_job_history( $argums );

		$message = esc_html__( 'Order generated and sent to customer.', 'computer-repair-shop' ) . ' <a href="' . esc_url( $payment_url ) . '" target="_blank">' . esc_html__( 'View/Copy Order URL', 'computer-repair-shop' ) . '</a>';
		$message .= $qrcode;

		return $message;
	}

	function wc_add_items_from_job_to_woo( $job_id, $item_type, $woo_order_id ) {
		global $wpdb;
		if ( empty( $job_id ) || empty( $item_type ) || empty( $woo_order_id ) ) {
			return;
		}
		$prices_inclu_exclu = get_post_meta( $job_id, '_wc_prices_inclu_exclu', true ) ?: 'exclusive';

		$type_label = $qty_key = $price_key = $tax_key = '';
		if ( $item_type == 'parts' ) {
			$type_label = esc_html__( 'Part', 'computer-repair-shop' ) . ' - ';
			$qty_key    = 'wc_part_qty';
			$price_key  = 'wc_part_price';
			$tax_key    = 'wc_part_tax';
		} elseif ( $item_type == 'services' ) {
			$type_label = esc_html__( 'Service', 'computer-repair-shop' ) . ' - ';
			$qty_key    = 'wc_service_qty';
			$price_key  = 'wc_service_price';
			$tax_key    = 'wc_service_tax';
		} elseif ( $item_type == 'extras' ) {
			$type_label = esc_html__( 'Other', 'computer-repair-shop' ) . ' - ';
			$qty_key    = 'wc_extra_qty';
			$price_key  = 'wc_extra_price';
			$tax_key    = 'wc_extra_tax';
		} elseif ( $item_type == 'products' ) {
			$type_label = esc_html__( 'Product', 'computer-repair-shop' ) . ' - ';
			$qty_key    = 'wc_product_qty';
			$price_key  = 'wc_product_price';
			$tax_key    = 'wc_product_tax';
		}

		$table_items       = $wpdb->prefix . 'wc_cr_order_items';
		$table_items_meta  = $wpdb->prefix . 'wc_cr_order_itemmeta';
		
		// phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.QuotedSimplePlaceholder -- placeholders are unquoted (%d, %s); the sniff mistakes the query string's opening quote (column 41) for a quoted placeholder.
		$select_items_query = $wpdb->prepare( "SELECT * FROM `{$table_items}` WHERE `order_id`= %d AND `order_item_type` = %s", $job_id, $item_type );
		$items_result       = $wpdb->get_results( $select_items_query ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared

		foreach( $items_result as $item ) {
			$_item_id    = $item->order_item_id;
			$_item_name  = $type_label . $item->order_item_name;

			$_qty   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table_items_meta} WHERE `order_item_id` = %d AND `meta_key` = %s", $_item_id, $qty_key ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$_price = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table_items_meta} WHERE `order_item_id` = %d AND `meta_key` = %s", $_item_id, $price_key ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$_tax   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table_items_meta} WHERE `order_item_id` = %d AND `meta_key` = %s", $_item_id, $tax_key ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

			$_qty      = $_qty->meta_value;
			$_price    = ( empty( $_price->meta_value ) ) ? 0 : (float) $_price->meta_value;
			$tax_rate  = ( empty( $_tax->meta_value ) ) ? 0 : (float) $_tax->meta_value;

			/*
			 * WooCommerce always stores line items NET of tax. Hand it the net price plus the
			 * tax separately: the job's prices may already include tax, and grossing the
			 * exclusive ones up made WC charge the tax a second time on every conversion.
			 */
			$net_price = (float) $_price;
			$unit_tax  = 0.0;

			if ( $tax_rate > 0 ) {
				if ( 'inclusive' === $prices_inclu_exclu ) {
					$net_price = $net_price / ( 1 + ( $tax_rate / 100 ) );
				}

				$unit_tax = $net_price * ( $tax_rate / 100 );
			}

			$this->wc_create_woocommerce_link_item_in_order(
				$woo_order_id,
				$_item_name,
				$_qty,
				$net_price,
				$unit_tax,
				$tax_rate
			);
		}
	}

	/**
	 * Add one line item to a WooCommerce order.
	 *
	 * Prices must be NET of tax — that is what WooCommerce stores. `$unit_tax` is the tax per
	 * unit: when a matching WooCommerce tax rate exists the item carries that tax, and when it
	 * does not (taxes disabled, or a rate WooCommerce does not have) the item is filed under
	 * the zero rate with the tax folded back into the price. Either way the order total equals
	 * the job total and tax is never applied twice.
	 *
	 * @param int    $order_id WooCommerce order ID.
	 * @param string $name     Line item name.
	 * @param int    $qty      Quantity.
	 * @param float  $price    NET unit price.
	 * @param float  $unit_tax Tax per unit (0 when the line carries none).
	 * @param float  $tax_rate Tax percentage, used to locate the matching WC rate.
	 * @return void
	 */
	function wc_create_woocommerce_link_item_in_order( $order_id, $name, $qty, $price, $unit_tax = 0, $tax_rate = 0 ) {
		if ( empty( $order_id ) || empty( $name ) ) return;

		$qty  = ( empty( $qty ) ) ? 1 : $qty;
		$item = new WC_Order_Item_Product();
		$item->set_name( $name );
		$item->set_quantity( $qty );

		if ( $unit_tax > 0 ) {
			$rate_id = $this->wc_rb_find_tax_rate_id( $tax_rate );

			if ( $rate_id ) {
				$item->set_subtotal( $price * $qty );
				$item->set_total( $price * $qty );
				$item->set_tax_class( '' ); // Standard class — that is where the matched rate lives.
				$item->set_subtotal_tax( $unit_tax * $qty );
				$item->set_total_tax( $unit_tax * $qty );
				$item->set_taxes( array( 'total' => array( $rate_id => $unit_tax * $qty ) ) );
			} else {
				// No matching WooCommerce rate: keep the gross amount, filed under the zero
				// rate, so nothing can be added on top of it.
				$item->set_subtotal( ( $price + $unit_tax ) * $qty );
				$item->set_total( ( $price + $unit_tax ) * $qty );
				$item->set_tax_class( 'zero-rate' );
				$item->set_subtotal_tax( 0 );
				$item->set_total_tax( 0 );
			}
		} else {
			$item->set_subtotal( $price * $qty );
			$item->set_total( $price * $qty );
			$item->set_tax_class( 'zero-rate' );
			$item->set_subtotal_tax( 0 );
			$item->set_total_tax( 0 );
		}

		$order = wc_get_order( $order_id );
		$order->add_item( $item );
		$order->save();
	}

	/**
	 * Find the WooCommerce tax rate id whose percentage matches the job's tax value.
	 *
	 * @param float $percentage Tax percentage stored on the job item.
	 * @return int Rate id, or 0 when there is no match.
	 */
	function wc_rb_find_tax_rate_id( $percentage ) {
		$percentage = (float) $percentage;

		if ( $percentage <= 0 || ! class_exists( 'WC_Tax' ) ) {
			return 0;
		}

		foreach ( (array) WC_Tax::get_rates( '' ) as $rate_id => $rate ) {
			if ( isset( $rate['rate'] ) && abs( (float) $rate['rate'] - $percentage ) < 0.001 ) {
				return (int) $rate_id;
			}
		}

		return 0;
	}

	function wc_create_wooCommerce_order_return_id( $job_id ) {
		if ( empty( $job_id ) ) {
			return '';
		}
		
		$selected_user  = get_post_meta( $job_id, '_customer', true );
		$user_value     = ( $selected_user == '' ) ? '' : $selected_user;
		
		$arguments = array(
			'customer_id'   => $user_value,
			'status'        => 'pending',
			'customer_note' => sprintf( /* translators: %s: case number label from Settings */ esc_html__( 'Order is created for job %s', 'computer-repair-shop' ), wcrb_get_label( 'casenumber', 'none' ) ) . ' : ' . get_the_title( $job_id ),
			'created_via'   => esc_html__( 'Order created via RepairBuddy CRM by staff', 'computer-repair-shop' ),
		);
		$new_order = wc_create_order( $arguments );
		
		// Force zero tax settings
		$new_order->set_cart_tax(0);
		$new_order->set_shipping_tax(0);
		$new_order->set_discount_tax(0);
		$new_order->save();

		return $new_order;
	}

	function wc_rb_update_payment_methods() {
		if ( ! wc_rs_license_state() ) {
			$values['message'] = esc_html__( 'Pro feature! Plugin activation required.', 'computer-repair-shop' );
			$values['success'] = 'YES';
			wp_send_json( $values );
			wp_die();
		}

		if ( ! isset( $_POST['wcrb_nonce_adrepairbuddy_field'] ) || ! wp_verify_nonce( $_POST['wcrb_nonce_adrepairbuddy_field'], 'wcrb_nonce_adrepairbuddy' ) ) {
			$message = esc_html__( "Something is wrong with your submission!", "computer-repair-shop" );
		} else {
			if ( isset ( $_POST['form_type'] ) && $_POST['form_type'] == 'wc_rb_update_methods_ac' ) {
				
				$payment_methods = array();
				
				if ( isset( $_POST['wc_rb_payment_method'] ) ) {
					if ( is_array( $_POST['wc_rb_payment_method'] ) ) {
						// It's already an array, use it directly
						$payment_methods = $_POST['wc_rb_payment_method'];
					} elseif ( is_string( $_POST['wc_rb_payment_method'] ) ) {
						// It's a string, try to unserialize it
						$payment_methods = @unserialize( $_POST['wc_rb_payment_method'], array( 'allowed_classes' => false ) );
						
						// If unserialize failed or returned false, check if it's JSON
						if ( $payment_methods === false && $_POST['wc_rb_payment_method'] !== serialize(false) ) {
							$payment_methods = json_decode( $_POST['wc_rb_payment_method'], true );
							if ( json_last_error() !== JSON_ERROR_NONE ) {
								// If it's neither serialized nor JSON, treat it as a single value array
								$payment_methods = array( $_POST['wc_rb_payment_method'] );
							}
						}
						
						// Ensure it's an array
						if ( ! is_array( $payment_methods ) ) {
							$payment_methods = array();
						}
					}
					
					// Sanitize the array values
					$payment_methods = array_map( 'sanitize_text_field', $payment_methods );
				}
				
				if ( is_array( $payment_methods ) && ! empty( $payment_methods ) ) {
					$received_data = serialize( $payment_methods );

					$wcrb_disable_email_for_payment_link = ( isset( $_POST['wcrb_disable_email_for_payment_link'] ) && $_POST['wcrb_disable_email_for_payment_link'] == 'yes' ) ? 'yes' : 'no';
					$wcrb_payment_link_email_subject     = sanitize_text_field( $_POST['wcrb_payment_link_email_subject'] );
					$wcrb_payment_link_email_body        = wp_kses_post( wp_unslash( $_POST['wcrb_payment_link_email_body'] ) );
					
					// Save SMS settings
					$wcrb_payment_link_sms_enabled = ( isset( $_POST['wcrb_payment_link_sms_enabled'] ) && $_POST['wcrb_payment_link_sms_enabled'] == 'yes' ) ? 'yes' : 'no';
					$wcrb_payment_link_sms_text    = sanitize_textarea_field( $_POST['wcrb_payment_link_sms_text'] );

					update_option( 'wc_rb_payment_methods_active', $received_data );

					update_option( 'wcrb_disable_email_for_payment_link', $wcrb_disable_email_for_payment_link );
					update_option( 'wcrb_payment_link_email_subject', $wcrb_payment_link_email_subject );
					update_option( 'wcrb_payment_link_email_body', $wcrb_payment_link_email_body );
					
					// Save SMS options
					update_option( 'wcrb_payment_link_sms_enabled', $wcrb_payment_link_sms_enabled );
					update_option( 'wcrb_payment_link_sms_text', $wcrb_payment_link_sms_text );

					$message = esc_html__( 'Settings updated!', 'computer-repair-shop' );
				} else {
					$message = esc_html__( 'No payment methods selected', 'computer-repair-shop' );
				}
			} else {
				$message = esc_html__( 'Invalid format', 'computer-repair-shop' );
			}
		}

		$values['message'] = $message;
		$values['success'] = "YES";

		wp_send_json( $values );
		wp_die();
	}

	function wc_rb_add_payment_into_job() {
		$message = '';
		$success = 'NO';

		if ( ! wc_rs_license_state() ) {
			$values['message'] = esc_html__( 'Pro feature! Plugin activation required.', 'computer-repair-shop' );
			$values['success'] = 'NO';
			wp_send_json( $values );
			wp_die();
		}

		if ( ! isset( $_POST['wcrb_nonce_add_payment_field'] ) || ! wp_verify_nonce( $_POST['wcrb_nonce_add_payment_field'], 'wcrb_nonce_add_payment' ) ) {
			$message = esc_html__( "Something is wrong with your submission!", "computer-repair-shop" );
		} else {
			// process form data
			$wcrb_transaction_id  = ( isset( $_POST['wcrb_transaction_id'] ) && ! empty( $_POST['wcrb_transaction_id'] ) ) ? sanitize_text_field( $_POST['wcrb_transaction_id'] ) : '';
			$wcrb_payment_note     = ( isset( $_POST['wcrb_payment_note'] ) && ! empty( $_POST['wcrb_payment_note'] ) ) ? sanitize_text_field( $_POST['wcrb_payment_note'] ) : '';
			$wcrb_payment_datetime = ( isset( $_POST['wcrb_payment_datetime'] ) && ! empty( $_POST['wcrb_payment_datetime'] ) ) ? sanitize_text_field( $_POST['wcrb_payment_datetime'] ) : wp_date( 'Y-m-d H:i:s' );
			$wcrb_job_id		   = ( isset( $_POST['wcrb_job_id'] ) && ! empty( $_POST['wcrb_job_id'] ) ) ? sanitize_text_field( $_POST['wcrb_job_id'] ) : '';
			$wcRB_payment_status   = ( isset( $_POST['wcRB_payment_status'] ) && ! empty( $_POST['wcRB_payment_status'] ) ) ? sanitize_text_field( $_POST['wcRB_payment_status'] ) : '';
			$wcRB_payment_method   = ( isset( $_POST['wcRB_payment_method'] ) && ! empty( $_POST['wcRB_payment_method'] ) ) ? sanitize_text_field( $_POST['wcRB_payment_method'] ) : '';
			$wcRb_payment_amount   = ( isset( $_POST['wcRb_payment_amount'] ) && ! empty( $_POST['wcRb_payment_amount'] ) ) ? sanitize_text_field( $_POST['wcRb_payment_amount'] ) : '';

			//cannot be empty
			$user_id = get_current_user_id();
			if ( empty( $wcrb_job_id ) ) {
				$message = esc_html__( 'Unknown Job.', 'computer-repair-shop' );
			} elseif ( empty( $user_id ) ) {
				$message = esc_html__( 'Cannot identify your access.', 'computer-repair-shop' );
			} elseif ( empty( $wcRB_payment_status ) || empty( $wcRB_payment_method ) || empty( $wcRb_payment_amount ) || ( $wcRb_payment_amount == 0 ) ) {
				$message = esc_html__( 'Status, Method and amount is required.', 'computer-repair-shop' );
			} else {
				//We can now add the payment.
				//Let's prepare arguments to pass in function
				$args = array(
					'date' 			 => $wcrb_payment_datetime, 
					'order_id' 		 => $wcrb_job_id,
					'receiver_id'    => $user_id,
					'method' 	 	 => $wcRB_payment_method,
					'identifier' 	 => 'Take Payment',
					'payment_status' => $wcRB_payment_status,
					'note' 			 => $wcrb_payment_note,
					'amount' 		 => $wcRb_payment_amount,
					'discount' 		 => '0.0',
					'status' 		 => 'active',
					'woo_orders' 	 => '',
					'transaction_id'	=> $wcrb_transaction_id,
					'currency'			=> get_option( 'wc_cr_selected_currency' )
				);

				$this->record_a_payment( $args );

				if ( isset( $_POST['wcRB_after_jobstatus'] ) && ! empty( $_POST['wcRB_after_jobstatus'] ) ) {
					$old_job_status = get_post_meta( $wcrb_job_id, '_wc_order_status', true );

					$new_job_status = sanitize_text_field( $_POST['wcRB_after_jobstatus'] );
					update_post_meta( $wcrb_job_id, '_wc_order_status', $new_job_status );

					if ( ( $old_job_status != $new_job_status ) || empty ( $old_job_status ) ) {
						global $OBJ_SMS_SYSTEM;
						$wc_send_cr_notice 	= get_option( 'wc_job_status_cr_notice' );

						$is_sms_active = get_option( 'wc_rb_sms_active' );
						if ( $is_sms_active == 'YES' ) {
							$OBJ_SMS_SYSTEM->wc_rb_status_send_the_sms( $wcrb_job_id, $new_job_status );
						}

						if ( function_exists( 'rb_qb_update_invoice_status' ) ) {
							rb_qb_update_invoice_status( $old_job_status, $new_job_status, $wcrb_job_id );
						}

						if ( $wc_send_cr_notice == 'on' ) {
							$_GET['wc_case_number'] = sanitize_text_field( $_POST['case_number'] );
							
							wc_cr_send_customer_update_email( $wcrb_job_id );
						}

						//Signature request
						$WCRB_SIGNATURE_WORKFLOW = WCRB_SIGNATURE_WORKFLOW::getInstance();
						$WCRB_SIGNATURE_WORKFLOW->send_signature_request( $new_job_status, $wcrb_job_id );
					}
				}

				$message = esc_html__( 'Payment added!', 'computer-repair-shop' );
				$success = 'YES';
			}
		}

		$values['message'] = $message;
		$values['success'] = $success;

		wp_send_json( $values );
		wp_die();
	}

	/**
	 * Function adds the payment
	 * 
	 * Arguments are in form of array with following keys
	 * {date, order_id, receiver_id, method, identifier, payment_status, note, amount, discount, status, woo_orders}
	 */
	function record_a_payment( $args ) {
		global $wpdb;
		$table_wc_cr_payments = $wpdb->prefix.'wc_cr_payments';

		if ( empty( $args ) || ! is_array( $args ) ) {
			return;
		}

		$date           = ( isset( $args['date'] ) ) ? $args['date'] : wp_date( 'Y-m-d H:i:s' );
		$order_id       = ( isset( $args['order_id'] ) ) ? $args['order_id'] : '';
		$receiver_id    = ( isset( $args['receiver_id'] ) ) ? $args['receiver_id'] : get_current_user_id();
		$method         = ( isset( $args['method'] ) ) ? $args['method'] : 'cash';
		$identifier     = ( isset( $args['identifier'] ) ) ? $args['identifier'] : '';
		$transaction_id = ( isset( $args['transaction_id'] ) ) ? $args['transaction_id'] : '';
		$payment_status = ( isset( $args['payment_status'] ) ) ? $args['payment_status'] : 'nostatus';
		$note           = ( isset( $args['note'] ) ) ? $args['note'] : '';
		$amount         = ( isset( $args['amount'] ) ) ? (float) $args['amount'] : 0.00;
		$discount       = ( isset( $args['discount'] ) ) ? (float) $args['discount'] : 0.00;
		$currency 		= ( isset( $args['currency'] ) ) ? $args['currency'] : '';
		$status         = ( isset( $args['status'] ) ) ? $args['status'] : 'pending';
		$woo_orders     = ( isset( $args['woo_orders'] ) ) ? $args['woo_orders'] : '';

		if ( empty( $order_id ) ) {
			return;
		}

		// Get current financial values
		$grand_total = (float) wc_order_grand_total( $order_id, 'grand_total' );
		$payments_total = (float) $this->wc_return_receivings_total( $order_id );
		
		// Calculate remaining balance
		$remaining = $grand_total - $payments_total;
		
		// Allow overpayment but track it
		$is_overpayment = false;
		$overpayment_amount = 0.00;
		
		if ($amount > $remaining && $remaining > 0) {
			$is_overpayment = true;
			$overpayment_amount = $amount - $remaining;
			// Note: We're NOT capping the amount here - allowing the full payment to be recorded
		}
		
		// Handle micro-adjustments for very small remaining amounts
		$tolerance = 0.05; // 5 cent tolerance for auto-adjustment
		
		if ($remaining > 0 && $remaining <= $tolerance && $amount >= $remaining) {
			// If remaining is very small and payment covers it, auto-adjust to exact amount
			$amount = $remaining;
		}
		
		// Round to 2 decimal places for financial precision
		$amount = round($amount, 2);
		
		// Insert the payment record
		$data = array( 
			'date' => $date, 
			'order_id' => $order_id, 
			'receiver_id' => $receiver_id, 
			'method' => $method, 
			'identifier' => $identifier, 
			'transaction_id' => $transaction_id,
			'payment_status' => $payment_status, 
			'note' => $note, 
			'amount' => $amount, 
			'discount' => $discount, 
			'currency' => $currency,
			'status' => $status, 
			'woo_orders' => $woo_orders 
		);
		
		$format = array( '%s', '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%f', '%f', '%s', '%s', '%s' );
		
		$wpdb->insert( $table_wc_cr_payments, $data, $format );
		$thePaymentID = $wpdb->insert_id;

		// Update payment status
		update_post_meta( $order_id, '_wc_payment_status', $payment_status );
		update_post_meta( $order_id, '_wc_payment_status_label', wc_return_payment_status( $payment_status ) );
		
		// If there was overpayment, add a note to the payment record
		if ($is_overpayment && $overpayment_amount > 0) {
			$overpayment_note = sprintf(
				/* translators: %s: overpaid amount */ __('Overpayment of %s detected', 'computer-repair-shop'),
				wc_price($overpayment_amount)
			);
			
			// Update the note to include overpayment information
			$wpdb->update(
				$table_wc_cr_payments,
				array('note' => $note . ' | ' . $overpayment_note),
				array('id' => $thePaymentID),
				array('%s'),
				array('%d')
			);
			
			// Also add to order notes/history
			$overpayment_history = array(
				'job_id' => $order_id,
				'name' => esc_html__('Overpayment recorded', 'computer-repair-shop'),
				'type' => 'public',
				"field" => 'payment_overpayment',
				"change_detail" => $overpayment_note
			);
			$WCRB_JOB_HISTORY_LOGS = WCRB_JOB_HISTORY_LOGS::getInstance();
			$WCRB_JOB_HISTORY_LOGS->wc_record_job_history( $overpayment_history );
		}

		// Record the payment in history
		$history_name   = esc_html__( 'Payment added', 'computer-repair-shop' );
		$history_detail = serialize( $args );

		$argums = array( 
			'job_id' => $order_id, 
			'name' => $history_name, 
			'type' => 'public', 
			"field" => 'payment_table', 
			"change_detail" => $history_detail 
		);
		$WCRB_JOB_HISTORY_LOGS = WCRB_JOB_HISTORY_LOGS::getInstance();
		$WCRB_JOB_HISTORY_LOGS->wc_record_job_history( $argums );

		return $thePaymentID;
	}

	/**
	 * @Since 3.479
	 * 
	 * list_payments: takes array of arguments
	 * array( 'job_id' => $post->ID, 'print_head' => 'NO', 'include_job' => 'YES', 'limit' => $_per_page_rec, 'offset' => $display_from, 'discounts' => 'nodiscounts' )
	 */
	function list_the_payments( $args ) {
		global $wpdb;
		$table_wc_cr_payments = $wpdb->prefix.'wc_cr_payments';

		if ( empty( $args ) || ! is_array( $args ) ) {
			return;
		}

		$print_head = ( isset( $args['print_head'] ) ) ? $args['print_head'] : 'NO';
		$state 		= ( isset( $args['job_id'] ) ) ? 'FILTERED' : 'ALL';

		$theHEad = '';

		if ( $print_head == 'YES' ) {
			$theHEad = '<table class="grey-bg wc_table"><thead><tr>';
			$theHEad .= '<th class="column-id">' . esc_html__( 'ID', 'computer-repair-shop' ) . '</th>';
			$theHEad .= '<th>' . esc_html__( 'ON', 'computer-repair-shop' ) . '</th>';
			
			$theHEad .= ( isset( $args['include_job'] ) && $args['include_job'] == 'YES' ) ? '<th>' . esc_html__( 'JOB', 'computer-repair-shop' ) . '</th>' : '';
			
			$theHEad .= '<th>' . esc_html__( 'Receiver', 'computer-repair-shop' ) . '</th>';
			$theHEad .= '<th>' . esc_html__( 'Method', 'computer-repair-shop' ) . '</th>';
			$theHEad .= '<th>' . esc_html__( 'Transaction ID', 'computer-repair-shop' ) . '</th>';
			$theHEad .= '<th>' . esc_html__( 'Status', 'computer-repair-shop' ) . '</th>';
			$theHEad .= '<th>' . esc_html__( 'Note', 'computer-repair-shop' ) . '</th>';
			$theHEad .= '<th>' . esc_html__( 'Validity', 'computer-repair-shop' ) . '</th>';
			$theHEad .= '<th class="column-id">' . esc_html__( 'Amount', 'computer-repair-shop' ) . '</th>';
			$theHEad .= '<th>' . esc_html__( 'Actions', 'computer-repair-shop' ) . '</th>';
			$theHEad .= '</tr></thead>';
		}

		if ( $state == 'ALL' ) {
			$offset = $args['offset'];
			$limit = $args['limit'];
			$discount = 0;

			$select_items_query = "SELECT * FROM `{$table_wc_cr_payments}` WHERE `discount` = %s ORDER BY `payment_id` DESC LIMIT %d OFFSET %d";
			$items_result = $wpdb->get_results( $wpdb->prepare( $select_items_query, $discount, $limit, $offset ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
		} else {
			$select_items_query = "SELECT * FROM `{$table_wc_cr_payments}` WHERE `order_id`= %d ORDER BY `payment_id` DESC";
			$items_result = $wpdb->get_results( $wpdb->prepare( $select_items_query, $args['job_id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
		}
		
		$content 	 = $theHEad;
		$date_format = get_option( 'date_format' );
		$time_format = get_option( 'time_format' );

		foreach ( $items_result as $item ) {
			$payment_id 	= $item->payment_id;
			$date 			= $item->date;
			$order_id 		= $item->order_id;
			$receiver_id 	= $item->receiver_id;
			$method 		= $item->method;
			$identifier 	= $item->identifier;
			$transaction_id = $item->transaction_id;
			$payment_status = $item->payment_status;
			$note 			= stripslashes( $item->note );
			$amount 		= $item->amount;
			$discount 		= $item->discount;
			$status 		= $item->status;
			$woo_orders 	= $item->woo_orders;

			$user_info 		= get_userdata( $receiver_id );
			$theName 		= $user_info->first_name;
			$theName 		.= ' ' . $user_info->last_name;

			$theName		= ( empty( $theName ) ) ? $user_info->user_login : $theName;

			$formated_date =  wcrb_format_local_date( $date_format, $date );
			$formated_time =  wcrb_format_local_date( $time_format, $date );

			if ( $note != 'Automatic balance reconciliation' ) {
				$content .= '<tr class="wcrb_payment_'. $status .'">';
				$content .= '<td>' . $payment_id . '</td>';
				$content .= '<td>' . $formated_date . ' ' . $formated_time . '</td>';

				$admin_url  = admin_url( 'post.php?post=' . $order_id . '&action=edit' );
				
				$jobs_manager = WCRB_JOBS_MANAGER::getInstance();
				$job_data 	  = $jobs_manager->get_job_display_data( $order_id );
				$_job_id  	  = ( ! empty( $job_data['formatted_job_number'] ) ) ? $job_data['formatted_job_number'] : $order_id;

				$order_details = esc_html__( 'ID', 'computer-repair-shop' );
				$order_details .= ' : ' . $_job_id;
				$order_details .= '<br>' . wcrb_get_label( 'casenumber', 'first' ) . ': <a href="' . esc_url( $admin_url ) . '" target="_blank">' . get_the_title( $order_id ) . '</a>';

				$content .= ( isset( $args['include_job'] ) && $args['include_job'] == 'YES' ) ? '<td>' . $order_details . '</td>' : '';

				$content .= '<td>' . $theName . '</td>';
				$label 	  = ( ( $method == 'woocommerce' ) ) ? ' { ' . esc_html__( 'Order', 'computer-repair-shop' ) . ' # ' . $woo_orders . ' } ' : '';
				$content .= '<td>' . $this->wc_payment_method_label( $method ) . '</td>';
				$content .= '<td>' . esc_html( $transaction_id ) . '</td>';
				$_payment_status = ( $payment_status == 'pending' ) ? esc_html__( 'Pending', 'computer-repair-shop' ) : wc_return_payment_status( $payment_status );
				$content .= '<td>' . $_payment_status . '</td>';
				$content .= '<td>' . esc_html( $note ) . '</td>';
				
				$url_title = ( $status == 'active' ) ? esc_html__( 'Deactivate', 'computer-repair-shop' ) : esc_html__( 'Activate', 'computer-repair-shop' );

				$content .= '<td><a href="#" title="' . esc_html( $url_title ) . '" class="change_tax_status"  data-security="' . wp_create_nonce( 'request_statusupdates_security' ) . '" data-type="thePayment" data-value="' . esc_html( $payment_id ) . '">' . ucfirst( $status ) . '</a></td>';

				$returnField = ( $status == 'active' && $payment_status != 'pending' ) ? '<input type="hidden" name="wcrb_payment_field[]" value="' . $amount . '" />' : '';
				$content .= '<td>' . $returnField . wc_cr_currency_format( $amount, TRUE, TRUE ) . '</td>';

				$content .= '<td>
								<div class="actionswrapperjobs">
									<a title="'. esc_html__( 'Print Receipt', 'computer-repair-shop' ) .'" target="_blank" 
									href="admin.php?page=wc_computer_repair_print&print_reciept=reciept_print&payment_id='. esc_attr( $payment_id ) .'&reciept_security_p='. esc_attr( wp_create_nonce( 'reciept_security' ) ) .'">
										<span class="dashicons dashicons-printer"></span>
									</a>
									<a title="'. esc_html__( 'View Receipt', 'computer-repair-shop' ) .'" target="_blank" 
									href="admin.php?page=wc_computer_repair_print&print_reciept=reciept_print&payment_id='. esc_attr( $payment_id ) .'&reciept_security_p='. esc_attr( wp_create_nonce( 'reciept_security' ) ) .'">
										<span class="dashicons dashicons-visibility"></span>
									</a>
									<a title="'. esc_html__( 'Email to customer', 'computer-repair-shop' ) .'" target="_blank" 
									href="admin.php?page=wc_computer_repair_print&print_reciept=reciept_print&email=reciept_email&job_id='. esc_attr( $order_id ) .'&payment_id='. esc_attr( $payment_id ) .'&reciept_security_p='. esc_attr( wp_create_nonce( 'reciept_security' ) ) .'">
										<span class="dashicons dashicons-email-alt"></span>
									</a>
								</div>
							</td>';
				
				$content .= '</tr>';
			}
		}

		$content .= ( $print_head == 'YES' ) ? '</table>' : '';

		if ( $wpdb->num_rows > 0 ) {
			return $content;
		}
	}

	/**
	 * Update payment status from WooCommerce order
	 * 
	 * @param int $woo_order_id WooCommerce order ID
	 * @param string $woo_status WooCommerce order status
	 * @return bool|int False on failure, payment ID on success
	 */
	function update_payment_status_from_woocommerce_order( $woo_order_id, $woo_status ) {
		global $wpdb;
		$table_wc_cr_payments = $wpdb->prefix.'wc_cr_payments';
		
		if ( empty( $woo_order_id ) || empty( $woo_status ) ) {
			return false;
		}
		
		// Define which WooCommerce statuses should update to 'paid'
		$paid_statuses = array( 'processing', 'completed', 'paid' );
		
		if ( ! in_array( $woo_status, $paid_statuses ) ) {
			return false;
		}
		
		// Find the payment record for this WooCommerce order
		$payment = $wpdb->get_row( $wpdb->prepare(
			"SELECT * FROM {$table_wc_cr_payments} 
			WHERE woo_orders = %d 
			AND method = 'woocommerce' 
			AND payment_status = 'pending' 
			AND status = 'active'
			ORDER BY payment_id DESC 
			LIMIT 1",
			$woo_order_id
		) );
		
		if ( ! $payment ) {
			// Try to find by transaction ID as well
			$woo_order = wc_get_order( $woo_order_id );
			if ( $woo_order ) {
				$transaction_id = $woo_order->get_transaction_id();
				if ( $transaction_id ) {
					$payment = $wpdb->get_row( $wpdb->prepare(
						"SELECT * FROM {$table_wc_cr_payments} 
						WHERE transaction_id = %s 
						AND method = 'woocommerce' 
						AND payment_status = 'pending' 
						AND status = 'active'
						ORDER BY payment_id DESC 
						LIMIT 1",
						$transaction_id
					) );
				}
			}
		}
		
		if ( ! $payment ) {
			return false;
		}
		
		// Get WooCommerce order for transaction ID
		$woo_order = wc_get_order( $woo_order_id );
		$transaction_id = $woo_order ? $woo_order->get_transaction_id() : '';
		
		// Update payment status to paid
		$updated = $wpdb->update(
			$table_wc_cr_payments,
			array( 
				'payment_status' => 'paid',
				'transaction_id' => $transaction_id ?: $payment->transaction_id,
				'woo_orders'     => $woo_order_id // Ensure WooCommerce order ID is set
			),
			array( 'payment_id' => $payment->payment_id ),
			array( '%s', '%s', '%s' ),
			array( '%d' )
		);
		
		if ( $updated ) {
			// Update the post meta for the job
			update_post_meta( $payment->order_id, '_wc_payment_status', 'paid' );
			update_post_meta( $payment->order_id, '_wc_payment_status_label', wc_return_payment_status( 'paid' ) );
			
			// Record in history
			$argums = array( 
				'job_id' => $payment->order_id, 
				'name' => esc_html__( 'Payment status updated', 'computer-repair-shop' ), 
				'type' => 'system', 
				"field" => 'payment_status_update', 
				"change_detail" => sprintf( 
					/* translators: 1: WooCommerce order ID, 2: order status */ esc_html__( 'Payment status updated from pending to paid (WooCommerce Order: %1$s, Status: %2$s)', 'computer-repair-shop' ),
					$woo_order_id,
					$woo_status
				)
			);
			
			$WCRB_JOB_HISTORY_LOGS = WCRB_JOB_HISTORY_LOGS::getInstance();
			$WCRB_JOB_HISTORY_LOGS->wc_record_job_history( $argums );
			
			// Also update the note with payment completion info
			if ( $woo_order ) {
				$payment_date = $woo_order->get_date_paid();
				$payment_method = $woo_order->get_payment_method_title();
				
				$new_note = $payment->note;
				$new_note .= "\n" . sprintf(
					/* translators: 1: payment date, 2: payment method */ esc_html__( 'Payment completed on %1$s via %2$s', 'computer-repair-shop' ),
					$payment_date ? $payment_date->date_i18n( 'Y-m-d H:i:s' ) : current_time( 'mysql' ),
					$payment_method
				);
				
				$wpdb->update(
					$table_wc_cr_payments,
					array( 'note' => $new_note ),
					array( 'payment_id' => $payment->payment_id ),
					array( '%s' ),
					array( '%d' )
				);
			}
			
			return $payment->payment_id;
		}
		
		return false;
	}

	/**
	 * Handle WooCommerce order status changes
	 * 
	 * @param int $order_id WooCommerce order ID
	 * @param string $old_status Old order status
	 * @param string $new_status New order status
	 */
	function on_woocommerce_order_status_change( $order_id, $old_status, $new_status ) {
		// Only proceed if order is moving to a paid status
		$paid_statuses = array( 'processing', 'completed', 'paid' );
		
		if ( ! in_array( $new_status, $paid_statuses ) ) {
			return;
		}
		
		$this->update_payment_status_from_woocommerce_order( $order_id, $new_status );
	}

	/**
	 * Handle WooCommerce payment completion
	 * 
	 * @param int $order_id WooCommerce order ID
	 */
	function on_woocommerce_payment_complete( $order_id ) {
		$this->update_payment_status_from_woocommerce_order( $order_id, 'paid' );
	}

	function wc_return_order_id_by_woo_order_num($woo_order_id) {
		global $wpdb;
		
		if (empty($woo_order_id)) {
			return;
		}

		$table = $wpdb->prefix . 'wc_cr_payments';
		
		$query = "SELECT order_id FROM `{$table}` 
				WHERE method = %s AND woo_orders = %s 
				ORDER BY payment_id DESC 
				LIMIT 1";
				
		$order_id = $wpdb->get_var(
			/* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
			$wpdb->prepare($query, 'woocommerce', $woo_order_id)
		);
		
		return $order_id ? (int)$order_id : 0;
	}

	function wc_return_woo_order_numbers($job_id) {
		global $wpdb;
		
		if (empty($job_id) || !is_numeric($job_id)) {
			return array();
		}
		
		$job_id = (int)$job_id;
		$table = $wpdb->prefix . 'wc_cr_payments';
		
		$query = "SELECT woo_orders FROM `{$table}` 
				WHERE order_id = %d 
					AND method = 'woocommerce' 
					AND status = 'active' 
				ORDER BY payment_id DESC";
		
		$results = $wpdb->get_col(
			/* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
			$wpdb->prepare($query, $job_id)
		);
		
		return $results ?: array();
	}

	function wc_return_receivings_total( $job_id ) {
		global $wpdb;
		
		if (empty($job_id) || !is_numeric($job_id)) {
			return 0;
		}
		
		$job_id = (int)$job_id;
		$table = $wpdb->prefix . 'wc_cr_payments';
		
		$query = "SELECT SUM(amount) as total 
				FROM `{$table}` 
				WHERE order_id = %d 
					AND status = 'active' 
					AND NOT (method = 'woocommerce' AND payment_status = 'pending')";
		
		$total = $wpdb->get_var(
			/* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
			$wpdb->prepare($query, $job_id)
		);
		
		// Return 0 if no records found, otherwise the float value
		return $total ? (float)$total : 0;
	}

	/**
	 * Return an invoice friendly payments received table for a job.
	 *
	 * Lists the same active payments that count toward the "Received" total.
	 *
	 * @param int $order_id The job/order ID.
	 *
	 * @return string HTML table or empty string when there are no payments.
	 */
	function wcrb_return_invoice_payments_table( $order_id ) {
		global $wpdb;

		if ( empty( $order_id ) || ! is_numeric( $order_id ) ) {
			return '';
		}

		$job_id = (int) $order_id;
		$table  = $wpdb->prefix . 'wc_cr_payments';

		$query = "SELECT * FROM `{$table}`
				WHERE order_id = %d
					AND status = 'active'
					AND NOT (method = 'woocommerce' AND payment_status = 'pending')
				ORDER BY `date` ASC, `payment_id` ASC";

		$payments = $wpdb->get_results( $wpdb->prepare( $query, $job_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared

		if ( empty( $payments ) ) {
			return '';
		}

		$date_format = get_option( 'date_format' );

		$content  = '<div class="wcrb_invoice_payments" style="clear:both;">';
		$content .= '<table class="invoice-items mb-twenty">';
		$content .= '<tr class="heading"><td colspan="4">' . esc_html__( 'Payments Received', 'computer-repair-shop' ) . '</td></tr>';
		$content .= '<tr class="heading special_head">';
		$content .= '<td>' . esc_html__( 'Date', 'computer-repair-shop' ) . '</td>';
		$content .= '<td>' . esc_html__( 'Method', 'computer-repair-shop' ) . '</td>';
		$content .= '<td>' . esc_html__( 'Transaction ID', 'computer-repair-shop' ) . '</td>';
		$content .= '<td>' . esc_html__( 'Amount', 'computer-repair-shop' ) . '</td>';
		$content .= '</tr>';

		foreach ( $payments as $payment ) {
			$date   = ( ! empty( $payment->date ) ) ? date_i18n( $date_format, strtotime( $payment->date ) ) : '';
			$method = $this->wc_payment_method_label( $payment->method );
			$method = ( ! empty( $method ) ) ? $method : $payment->method;

			$content .= '<tr class="item-row">';
			$content .= '<td>' . esc_html( $date ) . '</td>';
			$content .= '<td>' . esc_html( $method ) . '</td>';
			$content .= '<td>' . esc_html( $payment->transaction_id ) . '</td>';
			$content .= '<td class="wc_price_total">' . wc_cr_currency_format( $payment->amount ) . '</td>';
			$content .= '</tr>';
		}

		$content .= '</table></div>';

		return $content;
	}

	function wc_payment_method_label( $returnFor ) {
		if ( empty( $returnFor ) ) {
			return;
		}
		$themethodsArray = $this->wc_return_payment_methods_array();

		$theLabel = '';

		foreach ( $themethodsArray as $theArr ) {
			if ( $theArr['name'] == $returnFor ) {
				$theLabel = $theArr['label'];
			}
		}
		return $theLabel;
	}

	/***
	 * @since 3.2
	 * 
	 * Adds Post Status form in footer.
	*/
	function wc_add_payment_status_form() {
		$status_name = $status_slug = $status_status = $status_description = "";
		$button_label = $modal_label = esc_html__( 'Add new', 'computer-repair-shop' );

		if ( isset( $_GET['update_payment_status'] ) && ! empty ( $_GET['update_payment_status'] ) ) :
			global $wpdb;

			$update_payment_status = sanitize_text_field( $_GET['update_payment_status'] );
			$button_label          = $modal_label = esc_html__( 'Update', 'computer-repair-shop' );

			$status_id = sanitize_text_field( $_GET["update_payment_status"] );

			$computer_repair_payment_status = $wpdb->prefix . 'wc_cr_payment_status';
			$wc_status_row				    = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$computer_repair_payment_status} WHERE `status_id` = %d", $status_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			
			$status_name 		= $wc_status_row->status_name;
			$status_slug 		= $wc_status_row->status_slug;
			$status_description	= $wc_status_row->status_description;
			$status_status		= $wc_status_row->status_status;
		endif;
		?>
		<!-- Modal for Post Entry /-->
		<div class="small reveal" id="paymentStatusFormReveal" data-reveal>
			<h2><?php echo esc_html( $modal_label ) . " " . esc_html__( 'Payment status', 'computer-repair-shop' ); ?></h2>
	
			<div class="form-message"></div>
	
			<form data-async data-abide class="needs-validation" name="payment_status_form_sync" novalidate method="post">
				<div class="grid-x grid-margin-x">
					<div class="cell">
						<div data-abide-error class="alert callout" style="display: none;">
							<p><i class="fi-alert"></i> <?php echo esc_html__( 'There are some errors in your form.', 'computer-repair-shop' ); ?></p>
						</div>
					</div>
				</div>
	
				<!-- Login Form Starts /-->
				<div class="grid-x grid-margin-x">
	
					<div class="cell medium-6">
						<label><?php echo esc_html__("Status Name", "computer-repair-shop"); ?>*
							<input name="payment_status_name" type="text" class="form-control login-field"
									value="<?php echo esc_html( $status_name ); ?>" required id="payment_status_name"/>
							<span class="form-error">
								<?php echo esc_html__( 'Name the status to recognize.', 'computer-repair-shop' ); ?>
							</span>
						</label>
					</div>
	
					<div class="cell medium-6">
						<?php $wcrb_slug_locked = ! empty( $update_payment_status ); ?>
						<label><?php echo esc_html__( 'Status Slug', 'computer-repair-shop' ); ?>*
							<input name="payment_status_slug" type="text" class="form-control login-field"
									value="<?php echo esc_html( $status_slug ); ?>" required id="payment_status_slug"
									<?php echo $wcrb_slug_locked ? ' readonly="readonly"' : ''; ?>/>
							<span class="form-error">
								<?php echo $wcrb_slug_locked
									? esc_html__( 'The slug cannot be changed, so already-recorded payments and jobs keep their status.', 'computer-repair-shop' )
									: esc_html__( 'Slug is required to recognize the status make sure to not change it.', 'computer-repair-shop' ); ?>
							</span>
						</label>
					</div>
				</div>
	
				<div class="grid-x grid-margin-x">
					<div class="cell medium-6">
						<label><?php echo esc_html__( 'Description', 'computer-repair-shop' ); ?>
							<input name="payment_status_description" type="text" class="form-control login-field"
									value="<?php echo esc_html( $status_description ); ?>" id="payment_status_description" />
						</label>
					</div>
	
					<div class="cell medium-6">
						<label><?php echo esc_html__( 'Status', 'computer-repair-shop' ); ?>
							<select class="form-control form-select" name="payment_status_status">
								<?php $theStatusAc = ( $status_status == "active" ) ? "selected" : ""; ?>
								<?php $theStatusIn = ( $status_status == "inactive" ) ? "selected" : ""; ?>
								<option <?php echo esc_html( $theStatusAc ); ?> value="active"><?php echo esc_html__( 'Active', 'computer-repair-shop' ); ?>
								<option <?php echo esc_html( $theStatusIn ); ?> value="inactive"><?php echo esc_html__( 'Inactive', 'computer-repair-shop' ); ?>
							</select>
						</label>
					</div>
				</div>
				<!-- Login Form Ends /-->
	
				<!-- Login Form Ends /-->
				<input name="form_type" type="hidden" value="payment_status_form" />

				<?php 
					wp_nonce_field( 'wcrb_nonce_paymentstatus', 'wcrb_nonce_paymentstatus_field', true, true );
					if ( ! empty( $update_payment_status ) ) : ?>
					<input name="form_type_status_payment" type="hidden" value="update" />
					<input name="status_id" type="hidden" value="<?php echo esc_html( $update_payment_status ); ?>" />
				<?php else: ?>
					<input name="form_type_status_payment" type="hidden" value="add" />
				<?php endif; ?>

				<div class="grid-x grid-margin-x">
					<fieldset class="cell medium-6">
						<button class="button" type="submit"><?php echo esc_html( $button_label ); ?></button>
					</fieldset>
					<small>(*) <?php echo esc_html__( 'fields are required', 'computer-repair-shop' ); ?></small>	
				</div>
			</form>
	
			<button class="close-button" data-close aria-label="Close modal" type="button">
				<span aria-hidden="true">&times;</span>
			</button>
		</div>
		<?php
			if ( ! empty( $update_payment_status ) ) {
				echo "<div id='updatePaymentStatus'></div>";
			}
		}

	/**
	 * "Add New Payment Method" modal (Pro only — the opener is not rendered without a licence).
	 */
	function wc_add_payment_method_form() {
		?>
		<div class="small reveal" id="paymentMethodFormReveal" data-reveal>
			<h2><?php echo esc_html__( 'Add Payment Method', 'computer-repair-shop' ); ?></h2>

			<div class="form-message"></div>

			<form data-async data-abide class="needs-validation" name="payment_method_form_sync" novalidate method="post">
				<div class="grid-x grid-margin-x">
					<div class="cell medium-6">
						<label><?php echo esc_html__( 'Method Name', 'computer-repair-shop' ); ?>*
							<input name="payment_method_name" type="text" class="form-control login-field" value="" required id="payment_method_name"/>
							<span class="form-error"><?php echo esc_html__( 'e.g. Debit Card', 'computer-repair-shop' ); ?></span>
						</label>
					</div>

					<div class="cell medium-6">
						<label><?php echo esc_html__( 'Method Slug', 'computer-repair-shop' ); ?>*
							<input name="payment_method_slug" type="text" class="form-control login-field" value="" required id="payment_method_slug"/>
							<span class="form-error"><?php echo esc_html__( 'Lowercase, no spaces (e.g. debit-card). It cannot be changed later.', 'computer-repair-shop' ); ?></span>
						</label>
					</div>
				</div>

				<div class="grid-x grid-margin-x">
					<div class="cell medium-6">
						<label><?php echo esc_html__( 'Description', 'computer-repair-shop' ); ?>
							<input name="payment_method_description" type="text" class="form-control login-field" value="" id="payment_method_description"/>
						</label>
					</div>

					<div class="cell medium-6">
						<label><?php echo esc_html__( 'Type', 'computer-repair-shop' ); ?>
							<select class="form-control form-select" name="payment_method_type">
								<option value="onsite" selected><?php echo esc_html__( 'On-site', 'computer-repair-shop' ); ?></option>
								<option value="online"><?php echo esc_html__( 'Online', 'computer-repair-shop' ); ?></option>
							</select>
						</label>
					</div>
				</div>

				<input name="form_type" type="hidden" value="payment_method_form" />

				<?php wp_nonce_field( 'wcrb_nonce_paymentmethod', 'wcrb_nonce_paymentmethod_field', true, true ); ?>

				<div class="grid-x grid-margin-x">
					<fieldset class="cell medium-6">
						<button class="button" type="submit"><?php echo esc_html__( 'Add Method', 'computer-repair-shop' ); ?></button>
					</fieldset>
					<small>(*) <?php echo esc_html__( 'fields are required', 'computer-repair-shop' ); ?></small>
				</div>
			</form>

			<button class="close-button" data-close aria-label="<?php echo esc_attr__( 'Close modal', 'computer-repair-shop' ); ?>" type="button">
				<span aria-hidden="true">&times;</span>
			</button>
		</div>
		<?php
	}


	/**
	 * Function create Payment Options
	 * 
	 * @Snce 3.7946
	 * 
	 * This doesn't create select around options
	 *	
     * Single argument of selected ID.
	 * 	
	 * Takes parameter for selected option.
	 */
	function wc_generate_payment_status_options( $wc_selected_status ) {
		global $wpdb;

		$field_to_select  = "status_slug";
		$selected_field   = $wc_selected_status;

		if ( ! isset ( $selected_field ) ) {
			$selected_field = '';
		}
		
		//Table
		$computer_repair_payment_status = $wpdb->prefix.'wc_cr_payment_status';

		// Modified query to order by status_name alphabetically
		$select_query   = "SELECT * FROM `" . $computer_repair_payment_status . "` WHERE `status_status`='active' ORDER BY `status_name` ASC";
		$select_results = $wpdb->get_results( $select_query ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
		
		$output = '';
		foreach($select_results as $result) {
			if($result->status_slug == $selected_field) {
				$selected = 'selected="selected"';
			} else {
				$selected = '';
			}

			$output .= '<option '.$selected.' value="' . esc_attr( $result->$field_to_select ) . '">';
			$output .= esc_html( $result->status_name );
			$output .= '</option>';
		} // End Foreach    

		return $output;
	}

	/**
	 * Function create Payment Method Options
	 * 
	 * @Snce 3.7946
	 * 
	 * This doesn't create select around options
	 *	
     * @arg 1 : YES to include unselected Methods
	 * @arg 2 : YES to add eCommerce Methods
	 * @arg 3 : Selected Method
	 * 	
	 */
	function wc_generate_payment_method_options( $non_selected, $online_options, $wc_selected_method ) {
		global $wpdb;

		$non_selected		= ( ! isset ( $non_selected ) || empty ( $non_selected ) ) ? 'NO' : $non_selected;
		$online_options		= ( ! isset ( $online_options ) || empty ( $online_options ) ) ? 'NO' : $online_options;
		$wc_selected_method = ( ! isset ( $wc_selected_method ) || empty ( $wc_selected_method ) ) ? '' : $wc_selected_method;
		
		$array_of_all_methods = $this->wc_return_payment_methods_array();

		if ( ! is_array( $array_of_all_methods ) ) {
			return '';
		}

		$selectedMethods = get_option( 'wc_rb_payment_methods_active' );
		$selectedMethods = wcrb_safe_unserialize( $selectedMethods );

		$output = '';
		foreach ( $array_of_all_methods as $the_array ) {
			//label, name, status
			if ( $online_options == 'NO' && $the_array['type'] == 'online' ) {
				//Nothing to d o
			} else {
				$theName   		= ( isset ( $the_array['name'] ) && ! empty ( $the_array['name'] ) ) ? $the_array['name'] : '';
				$theLabel  		= ( isset ( $the_array['label'] ) && ! empty ( $the_array['label'] ) ) ? $the_array['label'] : '';
				$theStatus 		= ( isset ( $the_array['status'] ) && ! empty ( $the_array['status'] ) ) ? $the_array['status'] : '';
				$theDescription = ( isset ( $the_array['description'] ) && ! empty ( $the_array['description'] ) ) ? $the_array['description'] : '';
				
				$theselected 	= ( $theName == $wc_selected_method ) ? ' selected' : '';

				$theChecked = 'addIt';

				// Custom methods are not part of the built-in checkbox list, so they
				// are never stored in `wc_rb_payment_methods_active`. Their own
				// `method_status` column is what enables/disables them.
				$is_custom = ! $this->wcrb_is_builtin_payment_method( $theName );

				if ( $non_selected == 'NO' && ! $is_custom ) {
					if ( is_array( $selectedMethods ) ) {
						$theChecked = ( in_array ( $theName, $selectedMethods ) ) ? 'addIt' : '';
					}
				}
				if ( $theChecked == 'addIt' ) {
					$output .= '<option ' . $theselected . ' value="' . $theName . '">' . $theLabel . '</option>';
				}
			}
		}
		return $output;
	}


	/**
	 * Function return payment status array
	 * 
	 * @Snce 3.7946
	 * 
	 * Return key as slug and value as value
	 *	
	 * Takes active or all parameter
	 */
	function wc_generate_payment_status_array( $return_status ) {
		global $wpdb;

		$return_status = ( $return_status == 'active' ) ? 'active' : 'all';
	
		//Table
		$computer_repair_payment_status = $wpdb->prefix.'wc_cr_payment_status';

		if ( $return_status == 'active' ) {
			$select_query 	= "SELECT * FROM `" . $computer_repair_payment_status . "` WHERE `status_status`='active'";
		} else {
			$select_query 	= "SELECT * FROM `" . $computer_repair_payment_status . "`";
		}
		$select_results = $wpdb->get_results( $select_query ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
		
		$output = array();
		foreach ( $select_results as $result ) {
			$output[$result->status_slug] = esc_html( $result->status_name );
		} // End Foreach	

		return $output;
	}

	/**
	 * Takes Job id
	 * Return payment link for  unpaid generated order.
	 * 
	 * If order isn't generated already, it will help customer generrate it.
	 */
	function wc_return_online_payment_link( $order_id ) {
		global $wpdb;
		$table_wc_cr_payments = $wpdb->prefix.'wc_cr_payments';

		if ( rb_is_woocommerce_activated() == false ) {
			return;
		}

		if ( empty( $order_id ) ) {
			return '';
		}

		$select_items_query = "SELECT * FROM `{$table_wc_cr_payments}` WHERE `order_id`= %d AND `method`='woocommerce' AND `status` = 'active' ORDER BY `payment_id` DESC";
		$items_result = $wpdb->get_results( $wpdb->prepare( $select_items_query, $order_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared

		$content = '';
		foreach( $items_result as $theresult ) {
			$orderID = $theresult->woo_orders;
			
			if ( ! empty( $orderID ) ) {
				$order = wc_get_order( $orderID );
				
				// FIX: Validate the order object before calling methods
				if ( ! $order || ! is_a( $order, 'WC_Order' ) ) {
					// Log error for debugging
					continue; // Skip to next iteration
				}
				
				// FIX: Check if order status is valid before getting payment URL
				if ( $order->get_status() == 'pending' ) {
					try {
						$paymentLink = $order->get_checkout_payment_url();
						
						if ( ! empty( $paymentLink ) ) {
							$content .= '<a href="'. esc_url( $paymentLink ) .'" class="button btn btn-primary btn-sm button-primary expanded wcrb">' . esc_html__( 'Pay Now', 'computer-repair-shop' ) . '</a>';
						}
					} catch ( Exception $e ) {
						// Log any exceptions that might occur
						continue;
					}
				}
			}
		}

		$content = ( ! empty( $content ) ) ? '<div class="wcrb_payment_links"><div class="d-grid gap-2 mb-2">' . $content . '</div></div>' : '';
		
		$allowedHTML = wc_return_allowed_tags(); 
		return wp_kses( $content, $allowedHTML );
	}

	/**
	 * Function return payment methods array
	 * 
	 * @Since 3.7947
	 * @package RepairBuddy
	 */
	function wc_return_payment_methods_array() {
		$array_return = array();

		// Built-in methods. These are never stored in the DB; the slugs are fixed
		// because payments already recorded against them must keep their label.
		$array_return[] = array(
			'label'  => esc_html__( 'Cash', 'computer-repair-shop' ),
			'name'	 => 'cash',
			'type'	 => 'onsite',
			'status' => 'disable'
		);
		
		$array_return[] = array(
			'label'  => esc_html__( 'Bank Transfer', 'computer-repair-shop' ),
			'name' 	 => 'bank-transfer',
			'type'	 => 'onsite',
			'status' => 'disable'
		);

		$array_return[] = array(
			'label'  => esc_html__( 'Check', 'computer-repair-shop' ),
			'name' 	 => 'check',
			'type'	 => 'onsite',
			'status' => 'disable'
		);

		$array_return[] = array(
			'label'  => esc_html__( 'Swipe Transaction', 'computer-repair-shop' ),
			'name' 	 => 'card-swipe',
			'type'	 => 'onsite',
			'status' => 'disable'
		);

		$array_return[] = array(
			'label'  => esc_html__( 'Mobile Payments', 'computer-repair-shop' ),
			'name' 	 => 'mobile-payment',
			'type'	 => 'onsite',
			'status' => 'enable',
		);

		$array_return[] = array(
			'label'  => esc_html__( 'POS Payment', 'computer-repair-shop' ),
			'name' 	 => 'pos-payment',
			'type'	 => 'onsite',
			'status' => 'enable',
		);

		$array_return[] = array(
			'label'  => esc_html__( 'WooCommerce', 'computer-repair-shop' ),
			'name' 	 => 'woocommerce',
			'status' => 'enable',
			'type'	 => 'online',
			'description' => esc_html__( 'WooCommerce needs to be active to process orders.', 'computer-repair-shop' ),
		);

		// Custom methods added in Settings -> Payment Status. Only active ones are
		// offered; inactive rows stay in the table so history keeps its labels.
		$custom_methods = $this->wc_return_custom_payment_methods( 'active' );
		foreach ( $custom_methods as $custom ) {
			$array_return[] = array(
				'label'       => $custom->method_name,
				'name'        => $custom->method_slug,
				'type'        => ( 'online' === $custom->method_type ) ? 'online' : 'onsite',
				'status'      => 'enable',
				'description' => $custom->method_description,
			);
		}

		return $array_return;
	}

	/**
	 * Create the custom payment methods table once, if it is missing.
	 *
	 * Gated by a site option so this costs a single autoloaded option read per
	 * request instead of a SHOW TABLES query or `CREATE TABLE IF NOT EXISTS`
	 * on every page load.
	 */
	function maybe_create_payment_methods_table() {
		if ( get_option( 'wcrb_payment_methods_table' ) === 'yes' ) {
			return;
		}

		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table = $wpdb->prefix . 'wc_cr_payment_methods';
		$sql   = 'CREATE TABLE IF NOT EXISTS ' . $table . '(
			`method_id` bigint(20) NOT NULL AUTO_INCREMENT,
			`method_name` varchar(250) NOT NULL,
			`method_slug` varchar(100) NOT NULL,
			`method_description` varchar(250) NOT NULL DEFAULT \'\',
			`method_type` varchar(20) NOT NULL DEFAULT \'onsite\',
			`method_status` varchar(20) NOT NULL DEFAULT \'active\',
			PRIMARY KEY (`method_id`),
			UNIQUE KEY `method_slug` (`method_slug`)
		) ' . $wpdb->get_charset_collate() . ';';

		dbDelta( $sql );

		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) === $table ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			update_option( 'wcrb_payment_methods_table', 'yes' );
		}
	}

	/**
	 * Custom payment methods from the DB.
	 *
	 * @param string $which 'active' for usable rows, 'all' for the settings table.
	 * @return array
	 */
	function wc_return_custom_payment_methods( $which = 'active' ) {
		global $wpdb;

		static $cache = array();
		$which = ( 'all' === $which ) ? 'all' : 'active';

		if ( isset( $cache[ $which ] ) ) {
			return $cache[ $which ];
		}

		$table = $wpdb->prefix . 'wc_cr_payment_methods';

		if ( 'all' === $which ) {
			$cache[ $which ] = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY method_id ASC" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		} else {
			$cache[ $which ] = $wpdb->get_results( "SELECT * FROM {$table} WHERE method_status = 'active' ORDER BY method_id ASC" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}

		return $cache[ $which ];
	}

	/**
	 * Whether a slug belongs to a built-in (non-deletable) method.
	 *
	 * @param string $slug Method slug.
	 * @return bool
	 */
	function wcrb_is_builtin_payment_method( $slug ) {
		return in_array( $slug, array( 'cash', 'bank-transfer', 'check', 'card-swipe', 'mobile-payment', 'pos-payment', 'woocommerce' ), true );
	}

	function print_reciept( $payment_id ) {
		global $wpdb;

        if ( empty( $payment_id ) ) {
            return;
        }
		$table_wc_cr_payments = $wpdb->prefix.'wc_cr_payments';
		$_payment_ob = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table_wc_cr_payments} WHERE `payment_id` = %d", $payment_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		$order_id = $_payment_ob->order_id;
		$customer_id = get_post_meta( $order_id, '_customer', true );

		$current_user = wp_get_current_user();

		if ( in_array( 'technician', (array) $current_user->roles ) || in_array( 'store_manager', (array) $current_user->roles ) || in_array( 'administrator', (array) $current_user->roles ) ) {
			$error = 0;
		} elseif( in_array( 'customer', (array) $current_user->roles ) ) {
			if ( $customer_id !=  get_current_user_id() ) {
				$error = 1;
			} else {
				$error = 0;
			}
		}

		if ( $error == 1 ) {
			return esc_html__( 'Something is wrong with your submission!', 'computer-repair-shop' ) . 'ER2';
		}

		$date_format  	= get_option( 'date_format' );
		$time_format	= get_option( 'time_format' );
        $payment_time 	= ( ! empty( $_payment_ob->date ) ) ? wcrb_format_local_date( $time_format, $_payment_ob->date ) : '';
		$payment_date 	= ( ! empty( $_payment_ob->date ) ) ? wcrb_format_local_date( $date_format, $_payment_ob->date ) : '';

        //Let's do magic.
        $user            = get_user_by( 'id', $customer_id );
        $user_email      =  !empty( $user ) ? $user->user_email : '';
        
        $content = '<div id="invoice-box" class="invoice-box paymentReciept border-top-ten border-bottom-five">
        <table cellpadding="0" cellspacing="0">
            <tr class="top">
                <td colspan="2">
                    <table>
                        <tr>
                            <td>';
        $content .= '<div  class="title">' . wc_rb_return_logo_url_with_img( 'company_logo' ) . '</div>';
		$wc_rb_business_name	= get_option( 'wc_rb_business_name' );
		$wc_rb_business_phone	= get_option( 'wc_rb_business_phone' );
		$wc_rb_business_address	= get_option( 'wc_rb_business_address' );
		$wc_rb_business_name	= ( empty( $wc_rb_business_name ) ) ? get_bloginfo( 'name' ) : $wc_rb_business_name;
		$computer_repair_email = wcrb_admin_email( '' );

		$_store_id = get_post_meta( $order_id, '_store_id', true );
		if ( ! empty( $_store_id ) ) {
			$store_address = get_post_meta( $_store_id, '_store_address', true );
			$store_email   = get_post_meta( $_store_id, '_store_email', true );

			$wc_rb_business_address = ( ! empty( $store_address ) ) ? $store_address : $wc_rb_business_address;
			$computer_repair_email = ( ! empty( $store_email ) ) ? $store_email : $computer_repair_email;
		}

		$content .= '<div class="company_info large_invoice">';
		$content .= "<div class='address-side topmargin-fifteen'>
						<h2>" . esc_html( wp_unslash( $wc_rb_business_name ) ) . "</h2>";
		$content .= "<p>";
		$content .= $wc_rb_business_address;
		$content .= (!empty($computer_repair_email)) ? "<br><strong>".esc_html__("Email", "computer-repair-shop")."</strong>: ".$computer_repair_email : "";
		$content .= (!empty($wc_rb_business_phone)) ? "<br><strong>".esc_html__("Phone", "computer-repair-shop")."</strong>: ".$wc_rb_business_phone : "";
		$content .= "</p></div>";
		$content .= '</div>';

		$_transaction_id = ( ! empty( $_payment_ob->transaction_id ) ) ? '<strong>'. esc_html__( 'Transaction ID', 'computer-repair-shop' ) .' :</strong>' . esc_html( $_payment_ob->transaction_id ) . '<br>' : '';

		$payment_status = ( ! empty( $_payment_ob->status ) && $_payment_ob->status == 'active' ) ? esc_html__( 'Active', 'computer-repair-shop' ) : esc_html__( 'Inactive', 'computer-repair-shop' );
        $content .= '</td>
                            <td class="invoice_headers">
                                <h2 class="wcrb_invoice_label">'. esc_html__( 'Payment receipt', 'computer-repair-shop' ) .'</h2>
                                <strong>'.esc_html__( "Payment ID", "computer-repair-shop").' :</strong> '. esc_html( $payment_id ) .'<br>
								<strong>'.esc_html__( "Order ID", "computer-repair-shop").' :</strong> '. esc_html( $order_id ) .'<br>
								<strong>'. wcrb_get_label( 'casenumber', 'first' ) .' :</strong> ' . esc_html( get_post_meta( $order_id, "_case_number", true ) ) . '<br>
                                <strong>'.esc_html__( "Payment date", "computer-repair-shop").' :</strong> '. esc_html( $payment_date ) . ' - ' . esc_html( $payment_time ) . '<br>' . wp_kses_post( $_transaction_id ) . '
								<strong>'.esc_html__( 'Status', 'computer-repair-shop' ).' :</strong> ' . esc_html( $payment_status ) . '
                            </td>
                        </tr>
                    </table>
                </td>
            </tr></table>';	

		if ( ! wc_rs_license_state() ) {
			$content .= esc_html__( 'Pro feature! Plugin activation required.', 'computer-repair-shop' );
		} else {
			$customerDetails = '';
			$customerDetails    = '<span>' . get_post_meta( $order_id, "_customer_label", true ) . '</span>';

			$customer_phone  	= get_user_meta( $customer_id, 'billing_phone', true);
			$customer_address 	= get_user_meta( $customer_id, 'billing_address_1', true);
			$customer_city 		= get_user_meta( $customer_id, 'billing_city', true);
			$customer_zip		= get_user_meta( $customer_id, 'billing_postcode', true);
			$state		        = get_user_meta( $customer_id, 'billing_state', true);
			$country		    = get_user_meta( $customer_id, 'billing_country', true);
			$customer_company	= get_user_meta( $customer_id, 'billing_company', true);
			$billing_tax	    = get_user_meta( $customer_id, 'billing_tax', true);

			$customerDetails .= ( ! empty( $customer_company ) ) ? '<strong>' . esc_html__( 'Company', 'computer-repair-shop' ) . ' : </strong><span>' . esc_html( $customer_company ) . '</span>' : '';
			$customerDetails .= ( ! empty( $billing_tax ) ) ? '<strong>' . esc_html__( 'Tax ID', 'computer-repair-shop' ) . ' : </strong><span>' . esc_html( $billing_tax ) . '</span>' : '';

			if ( ! empty( $customer_zip ) || ! empty( $customer_city ) || ! empty( $customer_address ) ) {
				$customerDetails .= "<strong>".esc_html__("Address", "computer-repair-shop")." :</strong><span>";

				$customerDetails .= ! empty( $customer_address ) ? esc_html( $customer_address ).", " : " ";
				$customerDetails .= ! empty( $customer_city ) ? ", ".esc_html( $customer_city ).", " : " ";
				$customerDetails .= ! empty( $customer_zip ) ? esc_html( $customer_zip ).", " : " ";
				$customerDetails .= ! empty( $state ) ? esc_html( $state ).", " : " ";
				$customerDetails .= ! empty( $country ) ? esc_html( $country ) : " ";
				$customerDetails .= '</span>';
			}
			if ( ! empty( $customer_phone )) {
				$customerDetails .= "<strong>".esc_html__("Phone", "computer-repair-shop")." :</strong><span>".esc_html( $customer_phone ) . '</span>';	
			}
			if ( ! empty( $user_email ) ) {
				$customerDetails .= "<strong>".esc_html__("Email", "computer-repair-shop")." :</strong><span>".esc_html( $user_email ) . '</span>';	
			}
			
			$paymentNote = $_payment_ob->note;
			$paymentAmount = $_payment_ob->amount;
			$paymentMethod = $_payment_ob->method;
			$paymentReceiver = $_payment_ob->receiver_id;

			$receiver 	 	= get_user_by( 'ID', $paymentReceiver );
			$receiver_name	= $receiver->first_name;
			$receiver_name	.= ' ' . $receiver->last_name;

			$content .= '<table class="paymentRecieptTable">';
			$content .= '<tr>';
			$content .= '<td colspan="6">
							<p>
								<strong>'. esc_html__( 'Received From', 'computer-repair-shop' ) .' :</strong>
								'. wp_kses_post( $customerDetails ) .'
							</p>
						</td>';
			$content .= '</tr>';
			$content .= '<tr>
							<td colspan="6">
								<p>
									<strong>'. esc_html__( 'Note', 'computer-repair-shop' ) .':</strong>
									<span>'. wp_kses_post( $paymentNote ) .'</span>
								</p>
							</td>
						</tr>';
			$content .= '<tr>
						<td colspan="2">
							<p>
								<strong>'. esc_html__( 'Amount', 'computer-repair-shop' ) .':</strong>
								<span>'. esc_html( wc_cr_currency_format( $paymentAmount ) ) .'</span>
							</p>
						</td>
						<td colspan="2" style="text-align:left;">
							<p>
								<strong>'. esc_html__( 'Method', 'computer-repair-shop' ) .':</strong>
								<span>'. esc_html( ucfirst( $paymentMethod ) ) .'</span>
							</p>
						</td>
						<td colspan="2">
							<p>
								<strong>'. esc_html__( 'Received By', 'computer-repair-shop' ) .':</strong>
								<span>' . esc_html( $receiver_name ) . '</span>
							</p>
						</td>
					</tr>';
			$content .= '</table>';
		}

        $content .= "<p class='text-center signatureblock'>";
        $content .= ( ! empty( get_option( 'wc_rb_io_thanks_msg' ) ) ) ? get_option( 'wc_rb_io_thanks_msg' ) : esc_html__( 'Thanks for your business!', 'computer-repair-shop' );
        $content .= "</p>";

        if( isset( $_GET['email'] ) && $_GET['email'] == 'reciept_email' ){
            $content .= '<button id="btnPrint" class="hidden-print button button-primary">' . esc_html__( 'Print', 'computer-repair-shop' ) . '</button>';
        }
        $content .= '</div>';
        
        return $content;
	}
}