<?php
	/*
		* Function to Register Post Type
		*
		* @ For Jobs or Cases
		*
		* @ Since 2.0.0
	*/
	if ( ! defined( 'ABSPATH' ) ) {
		exit; // Exit if accessed directly
	}

	if ( ! function_exists( 'wc_repair_shop_jobs_init' ) ) {
		function wc_repair_shop_jobs_init() {
			$labels = array(
				'add_new_item' 			=> esc_html__('Add new Job', 'computer-repair-shop'),
				'singular_name' 		=> esc_html__('Job', 'computer-repair-shop'), 
				'menu_name' 			=> esc_html__('Jobs', 'computer-repair-shop'),
				'all_items' 			=> esc_html__('Jobs', 'computer-repair-shop'),
				'edit_item' 			=> esc_html__('Edit Job', 'computer-repair-shop'),
				'new_item' 				=> esc_html__('New Job', 'computer-repair-shop'),
				'view_item' 			=> esc_html__('View Job', 'computer-repair-shop'),
				'search_items' 			=> esc_html__('Search Job', 'computer-repair-shop'),
				'not_found' 			=> esc_html__('No Job found', 'computer-repair-shop'),
				'not_found_in_trash' 	=> esc_html__('No Job in trash', 'computer-repair-shop')
			);

			$args = array(
				'labels'             	=> $labels,
				'label'					=> esc_html__('Jobs', 'computer-repair-shop'),
				'description'        	=> esc_html__('Jobs Section', 'computer-repair-shop'),
				'public'             	=> false,
				'publicly_queryable' 	=> false,
				'show_ui'            	=> true,
				'show_in_menu'       	=> false,
				'query_var'          	=> true,
				'rewrite'            	=> array('slug' => 'jobs'),
				'capability_type'    	=> array('rep_job', 'rep_jobs'),
				'has_archive'        	=> true,
				'menu_icon'			 	=> 'dashicons-clipboard',
				'menu_position'      	=> 30,
				'supports'           	=> array(''), 	
			);

			register_post_type( 'rep_jobs', $args );
		}
		add_action('init', 'wc_repair_shop_jobs_init');
	}
	//registeration of post type ends here.

	function wc_job_features( $post_type ) {
		global $WCRB_REVIEWS_OBJ, $post;
		
		$wcrb_appt_post_types = array( 'rep_jobs', 'rep_estimates' );

		if ( ! in_array( $post_type, $wcrb_appt_post_types, true ) ) {
			return;
		}
		
		$post_id = get_the_ID();
		
		if ( empty( $post_id ) ) {
			if ( ! current_user_can( 'edit_posts' ) ) {
				return;
			}
		} else {
			$dashboard = WCRB_MYACCOUNT_DASHBOARD::getInstance();
			if ( ! $dashboard->have_job_access( $post_id ) ) {
				return;
			}
		}

		// Estimates only get the appointments box. Everything else below is
		// specific to the job screens.
		if ( 'rep_estimates' === $post_type ) {
			add_meta_box(
				'wcrb_job_appointments',
				esc_html__( 'Appointments', 'computer-repair-shop' ),
				'wcrb_render_job_appointments_metabox',
				'rep_estimates',
				'advanced',
				'high'
			);
			return;
		}

		// Add meta boxes only if user has access
		add_meta_box( 
			'wc_order_info_id', 
			esc_html__('Order Information', 'computer-repair-shop' ), 
			'wc_jobs_features_c', 
			'rep_jobs', 
			'side', 
			'high' 
		);

		add_meta_box( 
			'wc_job_details_box', 
			esc_html__( 'Job Details', 'computer-repair-shop' ), 
			'wc_jobs_details_callback', 
			'rep_jobs', 
			'advanced', 
			'high' 
		);

		add_meta_box( 
			'wcjobsitemsservices', 
			esc_html__( 'Job Items & Services', 'computer-repair-shop' ), 
			'wc_jobs_items_callback', 
			'rep_jobs', 
			'advanced', 
			'high' 
		);

		add_meta_box( 
			'wc_order_o_payments', 
			esc_html__( 'Payments', 'computer-repair-shop' ), 
			'wc_jobs_drive_payments', 
			'rep_jobs', 
			'advanced', 
			'high' 
		);

		$current_role = wcrb_current_user_role();

        if ( $current_role == 'administrator' || $current_role == 'store_manager' ) {
			add_meta_box(
				'wcrb_job_expenses',
				esc_html__( 'Job Expenses', 'computer-repair-shop' ),
				'wcrb_render_job_expenses_metabox',
				'rep_jobs',
				'advanced',
				'high'
			);
		}
		// Add Appointment metabox to Job post type
		add_meta_box(
			'wcrb_job_appointments',
			esc_html__( 'Appointments', 'computer-repair-shop' ),
			'wcrb_render_job_appointments_metabox',
			'rep_jobs',
			'advanced',
			'high'
		);

		add_meta_box( 
			'wc_job_hisotry_box', 
			esc_html__( 'Job History', 'computer-repair-shop' ), 
			'wc_jobs_history_callback', 
			'rep_jobs', 
			'advanced', 
			'low' 
		);

		add_meta_box( 
			'wc_job_feedback', 
			esc_html__( 'Job Feedback', 'computer-repair-shop' ), 
			array( $WCRB_REVIEWS_OBJ, 'wcrb_jobs_feedback_box' ), 
			'rep_jobs', 
			'advanced', 
			'low' 
		);
	}
	add_action( 'add_meta_boxes', 'wc_job_features', 19 );

	function wc_jobs_features_c( $post ) {

		wp_nonce_field( 'wc_meta_box_nonce', 'wc_jobs_features_sub' );
		settings_errors();

		$wc_use_taxes 	= get_option("wc_use_taxes");
		$parts_returned = wc_print_existing_parts( $post->ID );

		$jobs_manager = WCRB_JOBS_MANAGER::getInstance();
		$job_data 	  = $jobs_manager->get_job_display_data( $post->ID );
		$_job_id  	  = ( ! empty( $job_data['formatted_job_number'] ) ) ? $job_data['formatted_job_number'] : $post->ID;

		$content = '';
		$content .= '<div class="wcrb_order_ID"><span class="wcrb_label">' . esc_html__( 'Order ID', 'computer-repair-shop' ) . '</span><span class="wcrb_id">' . esc_attr( $_job_id ) . '</span></div>';

		$_warranty_claim = get_post_meta( $post->ID, '_wcrb_order_type_select', true );
		$_warranty_label = get_post_meta( $post->ID, 'wcrb_warranty_claim_label', true );

		if ( $_warranty_claim == 'claim' ) {
			$_warranty_label = ( empty( $_warranty_label ) ) ? esc_html__( 'Warranty Claim', 'computer-repair-shop' ) : $_warranty_label;
			$content .= '<div class="wcrb_order_ID warranty_label text-center">' . esc_html( $_warranty_label ) . '</div>';
		}

		$_priority = get_post_meta( $post->ID, '_wc_job_priority', true );
		if ( empty( $_priority ) ) {
			$_priority = 'normal';
		}
		$content .= '<div class="wcrb_order_ID"><span class="wcrb_label">' . esc_html__( 'Priority', 'computer-repair-shop' ) . '</span><span class="wcrb_id">' . esc_html( wcrb_job_priorities( $_priority )  ) . '</span></div>';

		$content .= '<div class="order_calculations">';
		
		$content .= '<table class="order_totals_calculations">';
		
		if(is_parts_switch_woo() == true) {
			//Product To Display!
			//WooCommerce Products Active
			$content .= '<tr>
							<th>'.esc_html__("Products Total", "computer-repair-shop").'</th>
							<td class="wc_products_grandtotal"><span class="amount">0.00</span></td>
						</tr>';
		}

		if(is_parts_switch_woo() == false || !empty($parts_returned)):
			$content .= '<tr>
							<th>'.esc_html__("Parts Total", "computer-repair-shop").'</th>
							<td class="wc_parts_grandtotal"><span class="amount">0.00</span></td>
						</tr>';
		endif;				
		
		$content .= '<tr>
						<th>'.esc_html__("Services Total", "computer-repair-shop").'</th>
						<td class="wc_services_grandtotal"><span class="amount">0.00</span></td>
					</tr>';
		
		$content .= '<tr>
						<th>'.esc_html__("Extras Total", "computer-repair-shop").'</th>
						<td class="wc_extras_grandtotal"><span class="amount">0.00</span></td>
					</tr>';

		if(is_parts_switch_woo() == true) {
			if($wc_use_taxes == "on"):
				$content .= '<tr>
							<th>'.esc_html__("Products Tax", "computer-repair-shop").'</th>
							<td class="wc_products_tax_total"><span class="amount">0.00</span></td>
						</tr>';	
			endif;	
		}

		if ( $wc_use_taxes == "on" ) :
			if ( is_parts_switch_woo() == false || ! empty( $parts_returned ) ):
				$content .= '<tr>
							<th>'.esc_html__("Parts Tax", "computer-repair-shop").'</th>
							<td class="wc_parts_tax_total"><span class="amount">0.00</span></td>
						</tr>';
			endif;			

			$content .= '<tr>
						<th>'.esc_html__("Services Tax", "computer-repair-shop").'</th>
						<td class="wc_services_tax_total"><span class="amount">0.00</span></td>
					</tr>';

			$content .= '<tr>
						<th>'.esc_html__("Extras Tax", "computer-repair-shop").'</th>
						<td class="wc_extras_tax_total"><span class="amount">0.00</span></td>
					</tr>';
		endif;

		// Discount row, shared by jobs and estimates so the wp-admin box matches the
		// front-end editor. Values start from the saved meta; the JS keeps it live.
		$content .= wcrb_admin_discount_row_html( $post->ID );

		$content .= '<tr class="grand_total_row color-blue">
						<th>'.esc_html__("Grand Total", "computer-repair-shop").'</th>
						<td class="wc_grandtotal"><span class="amount">0.00</span></td>
					</tr>';
		
		$content .= '<tr class="color-orange">
						<th>' . esc_html__( 'Received', 'computer-repair-shop' ) . '</th>
						<td class="wc_jobs_payments_total">(<span class="amount">0.00</span>)</td>
					</tr>';	
		
		$content .= '<tr class="balance_total_row color-orange">
						<th>'.esc_html__("Balance", "computer-repair-shop").'</th>
						<td class="wc_grandtotal_balance"><span class="amount">0.00</span></td>
					</tr>';

		$_therole = wcrb_current_user_role();
		if ( $_therole == 'administrator' || $_therole == 'store_manager' ) :

			$expense_manager = WC_CR_Expense_Manager::getInstance();
			$expense_total   = $expense_manager->get_job_expense_total( $post->ID );
			$content .= '<tr><td colspan="2"></tr></tr><tr class="expense_total_row color-orange">
							<th>'.esc_html__("Job Expenses", "computer-repair-shop").'</th>
							<td class="wc_job_expense_total"><span class="amount">'. wc_cr_currency_format( $expense_total ) .'</span></td>
						</tr>';					
		endif;
					
		$content .= '</table>';
		
		$content .= '<div class="two-equal-buttons">';
		$content .= '<a class="button expanded button-primary button-small wcrb_admin_discount_open" style="width:100%;margin-top:10px">';
		$content .= esc_html__( 'Add Discount', 'computer-repair-shop' );
		$content .= '</a></div>';

		$content .= '<div class="wc_order_status_wrap"><div class="theajaxreturned"></div>';

		$content .= '<label><strong>';
		$wc_order_status = get_post_meta( $post->ID, "_wc_order_status", true );
		$selected 		 = " selected='selected'";
		$content .= esc_html__( 'Order Status', 'computer-repair-shop' ) . '</strong>';
		$content .= '<select name="wc_order_status">';

		if ( empty ( $wc_order_status ) ) {
			$wc_order_status = 'neworder';
		}
		$content .= wc_generate_status_options( $wc_order_status );
		$content .= '</select></label>';
		
		$wc_payment_status = get_post_meta( $post->ID, '_wc_payment_status', true );
		
		$content .= '<label><strong>';
		$content .= esc_html__( 'Payment Status', 'computer-repair-shop' ) . '</strong>';
		$content .= '<select name="wc_payment_status">';

		if ( empty ( $wc_payment_status ) ) {
			$wc_payment_status = 'nostatus';
		}
		global $PAYMENT_STATUS_OBJ;
		$content .= $PAYMENT_STATUS_OBJ->wc_generate_payment_status_options( $wc_payment_status );

		$content .= '</select></label>';

		$content .= wcrb_job_priority_options( 'select', $post->ID, 'normal' );

		//Claim or not claim
		$content .= '<label for="wcrb_order_type_select"><strong>';
		$content .= esc_html__( 'Order Type', 'computer-repair-shop' ) . '</strong>';
		$content .= '<select name="wcrb_order_type_select" id="wcrb_order_type_select">';
		$content .= '<option value="job" ' . ( $_warranty_claim == 'job' ? 'selected' : '' ) . '>' . esc_html__( 'Repair Job', 'computer-repair-shop' ) . '</option>';
		$content .= '<option value="claim" ' . ( $_warranty_claim == 'claim' ? 'selected' : '' ) . '>' . esc_html__( 'Warranty Claim', 'computer-repair-shop' ) . '</option>';
		$content .= '</select></label>';
		$content .= '</div>';
		
		$wc_file_attachment_in_job = get_option( 'wc_file_attachment_in_job' );

		if ( $wc_file_attachment_in_job == "on" ) :
			$content .= '<div class="wc_order_file_wrap"><h3>';
			$content .= esc_html__( 'Upload Files', 'computer-repair-shop' );
			$content .= "</h3>";
			$meta_key = 'wc_job_file';
			$content .=  wc_image_uploader_field( $meta_key, get_post_meta($post->ID, "_".$meta_key, true) );
			$content .= "</div>";
		endif; //File uploading ends.	

		$content .= '<div class="wc_order_note_wrap"><h3>';
		
		$order_notes = get_post_meta( $post->ID, '_wc_order_note', true );
		$content .= esc_html__( 'Order Notes:', 'computer-repair-shop' );
		$content .= '</h3><textarea name="wc_order_note">';
		$content .= $order_notes;
		$content .= '</textarea></div>';

		$content .= "</div>";
		$content .= '<div class="order_action_messages"></div>';
		$content .= '<div class="the-wc-rb-job-actions">';
		$content .= ( defined( 'RB_QB_VERSION' ) ) ? apply_filters( 'rb_qb_send_invoice', $post->ID ) : '';
		$content .= apply_filters( 'wc_rb_jobs_action_payments', $post->ID );

		//Print Repair Order!
		$content .= '<div class="two-equal-buttons">';
		$wb_rb_invoice_type = get_option( 'wb_rb_invoice_type' );
		$wb_rb_invoice_type = ( $wb_rb_invoice_type == 'thermal' ) ? '&print_size=thermal_invoice' : '';
		$content .= '<a id="printorder" class="button button-primary button-large" target="_blank" href="admin.php?page=wc_computer_repair_print&order_id=' . esc_attr( $post->ID ) . esc_html( $wb_rb_invoice_type ) . '">'. esc_html__("Print Invoice", "computer-repair-shop") .'</a>';	
		$content .= '<a target="_blank" style="color:#FFF;margin-left:6px;" href="admin.php?page=wc_computer_repair_print&print_type=repair_label&order_id=' . esc_attr( $post->ID ) . '" class="button success button-primary button-large" id="printRepairLabel">'.esc_html__("Repair Label", "computer-repair-shop").'</a>';
		$content .= '</div>';

		// print_type=repair_order serves two documents; repair_order_type is pinned on
		// each link so neither depends on the shop-wide "Repair Order Type" setting:
		//   invoice_type -> the technician Work Order  /  pos_type -> the customer-signed Contract.
		$content .= '<div class="two-equal-buttons">';
		$content .= '<a target="_blank" href="admin.php?page=wc_computer_repair_print&print_type=repair_order&repair_order_type=invoice_type&order_id=' . esc_attr( $post->ID ) . '" class="button button-primary button-large" id="printWorkOrder">'.esc_html__("Print Work Order", "computer-repair-shop").'</a>';
		$content .= '<a target="_blank" href="admin.php?page=wc_computer_repair_print&print_type=repair_order&repair_order_type=pos_type&order_id=' . esc_attr( $post->ID ) . '" class="button success button-primary button-large" style="color:#FFF;margin-left:6px;" id="printContract">'.esc_html__("Print Contract", "computer-repair-shop").'</a>';
		$content .= "</div>";

		$content .= '<div class="two-equal-buttons">';
		$content .= '<a target="_blank" href="admin.php?page=wc_computer_repair_print&print_type=repair_ticket&order_id=' . esc_attr( $post->ID ) . '" class="button success button-primary button-large" style="color:#FFF;margin-left:6px;" id="printRepairOrder">' . esc_html__( 'Print Ticket', 'computer-repair-shop' ) . '</a>';
		$content .= "</div>";

		$signature_generator = get_option( 'wc_rb_my_account_page_id' );
		$signature_gen_link = '';
		if ( ! empty( $signature_generator ) ) {
			$page_url = get_the_permalink( $signature_generator );

			$array_ar = array(
				'screen' => 'signature_request',
				'signature_link_generator' => 'yes',
				'job_id' => esc_attr( $post->ID ),
				'case_number' => esc_html( get_post_meta( $post->ID, "_case_number", true ) )
			);
			$signature_gen_link = add_query_arg( $array_ar, $page_url );
		}

		$content .= ' <a id="emailcustomer" style="color:#FFF;width:100%;margin-bottom:15px;" class="button button-primary button-large" target="_blank" href="admin.php?page=wc_computer_repair_print&order_id=' . $post->ID . '&dl_pdf=yes">'.esc_html__("Download Invoice", "computer-repair-shop").'</a>';
		$content .= ' <a id="emailcustomer" style="color:#FFF;width:100%;margin-bottom:15px;" class="button success button-primary button-large" target="_blank" href="admin.php?page=wc_computer_repair_print&order_id='.$post->ID.'&email_customer=yes">'.esc_html__("Email Customer", "computer-repair-shop").'</a>';
		$content .= ' <a style="color:#FFF;width:100%;" class="button success button-secondary button-large" target="_blank" href="'. esc_url( $signature_gen_link ) .'">'. esc_html__( 'Generate Signature Request', 'computer-repair-shop' ) .'</a>';
		$content .= apply_filters( 'wc_rb_jobs_action_buttons', '', $post->ID );
		$content .= "</div>";

		$allowedHTML = wc_return_allowed_tags(); 
		echo wp_kses($content, $allowedHTML);
	}

	function wc_jobs_details_callback( $post ) {
		global $WCRB_MANAGE_DEVICES;
		
		wp_nonce_field( 'wc_meta_box_nonce', 'wc_jobs_features_call_sub' );
		settings_errors();

		$allowedHTML = wc_return_allowed_tags();
		
		$system_currency     = return_wc_rb_currency_symbol();
		$content = '';
		
		$content .= wc_cr_add_js_fields_for_currency_formating();

		$content .= '<div class="grid-x grid-margin-x">';

		$random_string           = wc_generate_random_case_num();
		$case_number             = get_post_meta( $post->ID, "_case_number", true );
		$pickup_date             = get_post_meta( $post->ID, '_pickup_date', true );
		$delivery_date           = get_post_meta( $post->ID, '_delivery_date', true );
		$next_service_date       = get_post_meta( $post->ID, '_next_service_date', true );
		$wcrb_next_service_date  = get_option( 'wcrb_next_service_date' );
		
		$case_number   = ( $case_number == '' ) ? $random_string: $case_number;
		$pickup_date   = ( ! empty( $pickup_date ) ) ? $pickup_date : get_the_date( 'Y-m-d', $post->ID );
		$_enable_next  = ( $wcrb_next_service_date == 'on' ) ? 'yes' : 'no';
		$_dcolum_class = ( $wcrb_next_service_date == 'on' ) ? 'cell small-6 medium-4 large-3' : 'cell small-6 medium-4 large-4';

		$content .= '<div class="casenumber_wrap '. esc_attr( $_dcolum_class ) .'">';
		$content .= '<label>' . wcrb_get_label( 'casenumber', 'first');
		$content .= '<input type="text" name="case_number" value="' . esc_html( $case_number ) . '" />';
		$content .= '</label></div>'; //Column Ends
		$content .= '<input type="hidden" name="can_review_it" value="YES" />';

		$content .= '<div class="pickupdate_wrap '. esc_attr( $_dcolum_class ) .'">';
		$content .= '<label>' . wcrb_get_label( 'pickup_date', 'first');
		$content .= '<input type="date" name="pickup_date" value="' . esc_html( $pickup_date ) . '" />';
		$content .= '</label></div>'; //Column Ends

		$content .= '<div class="deliverydate_wrap '. esc_attr( $_dcolum_class ) .'">';
		$content .= '<label>' . wcrb_get_label( 'delivery_date', 'first');
		$content .= '<input type="date" name="delivery_date" value="' . esc_html( $delivery_date ) . '" />';
		$content .= '</label></div>'; //Column Ends

		if ( $_enable_next == 'yes' ) {
			$content .= '<div class="nextdate_wrap '. esc_attr( $_dcolum_class ) .'">';
			$content .= '<label>' . wcrb_get_label( 'nextservice_date', 'first');
			$content .= '<input type="date" name="next_service_date" value="' . esc_html( $next_service_date ) . '" />';
			$content .= '</label></div>'; //Column Ends
		}
		$content .= '</div>'; //Row Ends

		$content .= '<div class="grid-x grid-margin-x">';

		$content .= '<div class="cell small-12 medium-6 large-6 wcRbJob_background_wrap" id="customerSelectHolder">';
		$content .= '<label id="reloadCustomerData" class="have-addition">';
		
		$selected_user = get_post_meta( $post->ID, "_customer", true );
		$user_value = $selected_user; // keep the saved value if any

		if ( empty( $user_value ) ) {
			// Only fallback to the default walk-in customer for NEW jobs
			if ( isset( $post->post_status ) && $post->post_status === 'auto-draft' ) {
				$user_value = get_option( 'wcrb_default_customer', '' );
			}
		}
		$content .= wcrb_return_customer_select_options( $user_value, 'customer', 'updatecustomer' );
		
		$content .= '<a class="button button-primary button-small" title="' . esc_html__( 'Add New Customer', 'computer-repair-shop' ) . '" data-open="customerFormReveal"><span class="dashicons dashicons-plus"></span></a>';
		$content .= '</label>';
		$content .= '<div class="wcrb_customer_info">';
		if ( ! empty( $user_value ) ) :
			$user               = get_user_by( 'id', $user_value );
			$phone_number       = get_user_meta( $user_value, "billing_phone", true );
			$company            = get_user_meta( $user_value, "billing_company", true );
			$tax                = get_user_meta( $user_value, "billing_tax", true );
			$first_name         = empty($user->first_name)? "" : $user->first_name;
			$last_name          = empty($user->last_name)? "" : $user->last_name;
			$theFullName        = $first_name. ' ' .$last_name;
			$email              = empty( $user->user_email ) ? "" : $user->user_email;

			$customer_address   = get_user_meta( $user_value, 'billing_address_1', true );
			$customer_city      = get_user_meta( $user_value, 'billing_city', true );
			$customer_zip       = get_user_meta( $user_value, 'billing_postcode', true );
			$state              = get_user_meta( $user_value, 'billing_state', true );
			$country            = get_user_meta( $user_value, 'billing_country', true );

			$content .= ( ! empty( $theFullName ) ) ? esc_html( $theFullName ) . '<br>' : '';
			
			$eprow = ( ! empty( $email ) ) ? '<strong>E :</strong> ' . esc_html( $email ) . ' ' : '';
			$eprow .= ( ! empty( $phone_number ) ) ? '<strong>P :</strong> ' . esc_html( $phone_number ) . '' : '';
			$content .= ( ! empty( $eprow ) ) ? $eprow . '<br>' : '';

			$ctrow = ( ! empty( $company ) ) ? '<strong>' . esc_html__( 'Company', 'computer-repair-shop' ) . ' :</strong> ' . esc_html( $company ) . ' ' : '';
			$ctrow .= ( ! empty( $tax ) ) ? '<strong> ' . esc_html__( 'Tax ID', 'computer-repair-shop' ) . ' :</strong> ' . esc_html( $tax ) . '' : '';
			$content .= ( ! empty( $ctrow ) ) ? $ctrow . '<br>' : '';

			if(!empty($customer_zip) || !empty($customer_city) || !empty($customer_address)) {
				$content .= "<strong>".esc_html__("Address", "computer-repair-shop")." :</strong> ";

				$content .= ! empty( $customer_address ) ? esc_html( $customer_address ).", " : " ";
				$content .= ! empty( $customer_city ) ? " ".esc_html( $customer_city ).", " : " ";
				$content .= ! empty( $customer_zip ) ? esc_html( $customer_zip ).", " : " ";
				$content .= ! empty( $state ) ? esc_html( $state ).", " : " ";
				$content .= ! empty( $country ) ? esc_html( $country ) : " ";
			}
		endif;
		$content .= '</div>';
		$content .= '</div>'; //Column Ends
		//Add Reveal Form
		add_filter( 'admin_footer', 'wc_add_user_form' );

		$content .= '<div class="cell small-12 medium-6 large-6">'; //Column Ends
		
		$content .= '<label>' . esc_html__( 'Job Details / Customer Notes', 'computer-repair-shop' );
		$content .= ' <small>' . esc_html__("Describe the problem, symptoms, or any special instructions.", "computer-repair-shop") . '</small>';
		
		echo wp_kses( $content, $allowedHTML );

		$job_details = get_post_meta( $post->ID, "_case_detail", true );

		// Define a unique ID for the editor instance
		$editor_id = 'case_detail_editor';
		$settings = array(
			'textarea_name' => 'case_detail',
			'textarea_rows' => 4,
			'media_buttons' => false,
			'teeny' => true,
			'quicktags' => false,
			'editor_height' => 80,
		);

		// Output the rich text editor
		wp_editor( wp_kses_post( $job_details ), $editor_id, $settings );

		$content = '</label>';

		$content .= '</div></div>'; //End column and row

		$WCRB_TIME_MANAGEMENT = WCRB_TIME_MANAGEMENT::getInstance();
		$content .= $WCRB_TIME_MANAGEMENT->return_technician_box( $post->ID );

		//Add Reveal Form
		add_filter( 'admin_footer','wc_add_technician_form' );

		/*
			Device Integration
		*/
		$wc_device_label         = ( empty( get_option( 'wc_device_label' ) ) ) ? esc_html__( 'Device', 'computer-repair-shop' ) : get_option( 'wc_device_label' );
		$wc_device_id_imei_label = ( empty( get_option( 'wc_device_id_imei_label' ) ) ) ? esc_html__( 'ID/IMEI', 'computer-repair-shop' ) : get_option( 'wc_device_id_imei_label' );
		$content .= '<div class="the-device-wrapper" style="position:relative;">';
		
		$content .= '<a href="https://youtu.be/DvldfFG8eos" target="_blank" class="wcrbhelpfulvideo-job" title="Devices tutorial">';
		$content .= '<img src="'. esc_url( WC_COMPUTER_REPAIR_DIR_URL . '/assets/admin/images/icons/video-help.png' ) .'" />';
		$content .= '</a>';
		$content .= apply_filters( 'rb_carregistration_inside_device_wrap_jobs', '' );
		$content .= '<div class="device_body_message"></div>';
		$content .= '<div class="grid-x grid-margin-x" id="deviceselectrow" data-type="device_row">';
		$content .= '<div class="medium-3 small-12">';
		$content .= '<label id="rep_devices_head" class="have-addition">';
		$content .= $wc_device_label;

		if ( wcrb_use_woo_as_devices() == 'YES' ) {
			$theSearchClass = ( ! empty( get_option('wcrb_special_PR_Search_class') ) ) ? get_option('wcrb_special_PR_Search_class') : 'bc-product-search';

			$content .= '<select name="device_post_id_html" id="rep_devices" 
			data-display_stock="true" 
			data-exclude_type="variable" 
			data-placeholder="'.esc_html__( "Select", "computer-repair-shop" ) . ' ' . $wc_device_label . ' ...'. '" 
			data-security="' . wp_create_nonce( 'search-products' ) . '" class="' . esc_attr( $theSearchClass ) . '"></select>';
		} else {
			$content .= '<select id="rep_devices" name="device_post_id_html">';
			$content .= wc_generate_device_options("");
			$content .= '</select>';
		}
		
		if ( wcrb_use_woo_as_devices() != 'YES' ) {
			$content .= '<a class="button button-primary button-small" title="' . esc_html__( 'Add New Device', 'computer-repair-shop' ) . '" data-open="deviceFormReveal"><span class="dashicons dashicons-plus"></span></a>';

			add_filter( 'admin_footer', array( $WCRB_MANAGE_DEVICES, 'add_device_reveal_form' ) );
		}
		
		$content .= '</label>';

		$content .= '</div>'; //Column Ends
		
		$content .= '<div class="cell medium-3 small-6">';
		$content .= '<label>';
		$content .= $wc_device_label . ' ' . $wc_device_id_imei_label;
		
		$content .= '<input type="text" name="device_serial_id_html" value="" />';
		$content .= '</label>';
		$content .= '</div>'; //Column Ends
		
		$wc_pin_code_field      = get_option("wc_pin_code_field");

		if($wc_pin_code_field == "on"):
			$content .= '<div class="cell medium-2 small-6">';
			$content .= '<label>';
			$wc_pin_code_label    = ( empty( get_option( 'wc_pin_code_label' ) ) ) ? esc_html__( 'Pin Code/Password', 'computer-repair-shop' ) : get_option( 'wc_pin_code_label' );
			$content .= esc_html( $wc_pin_code_label );

			$content .= '<input type="text" name="device_login_html" value="" />';
			$content .= '</label>';
			$content .= '</div>'; //Column Ends
		endif;

		$content .= '<div class="cell medium-3 small-6">';
		$content .= '<label>';
		$wc_note_label     = ( empty( get_option( 'wc_note_label' ) ) ) ? esc_html__( 'Note', 'computer-repair-shop' ) : get_option( 'wc_note_label' );
		$content .= $wc_device_label . ' ' . $wc_note_label;
		
		$content .= '<input type="text" name="device_note_html" value="" />';
		$content .= '</label>';
		$content .= '</div>'; //Column Ends

		$content .= '<div class="cell small-12 medium-1 theadddeviceholder">';
		$content .= '<label><br><a class="button button-primary button-small" id="addtheDevice">';
		$content .= esc_html__( 'Add', 'computer-repair-shop' ) . ' ' . $wc_device_label;
		$content .= '</a></label>';
		$content .= '<div class="device-body-message"></div>';
		$content .= '<input type="hidden" name="messageforadddevice" value="'. sprintf( /* translators: %s: device label from Settings */ esc_html__( 'You have not inserted %s to job.', 'computer-repair-shop' ), esc_html( $wc_device_label ) ) . '" />';
		$content .= '</div>';

		$content .= $WCRB_MANAGE_DEVICES->return_extra_device_input_fields( 'backend' );
		
		$content .= '</div>'; //Row Ends 

		//List Devices Attached.
		$content .= '<div id="wc_devices_holder" class="table-scroll">';
		$content .= $WCRB_MANAGE_DEVICES->wc_return_job_devices( $post->ID, 'job_html');
		$content .= '</div>';
		$content .= '</div><!-- the-device-wrapper -->';

		echo wp_kses( $content, $allowedHTML );
	}

	function wc_jobs_items_callback( $post ) {
		global $WCRB_PARTS, $WCRB_SERVICES;
		
		// Same nonce as the first metabox - removed the duplicate nonce field
		$system_currency     = return_wc_rb_currency_symbol();
		$wc_device_label     = ( empty( get_option( 'wc_device_label' ) ) ) ? esc_html__( 'Device', 'computer-repair-shop' ) : get_option( 'wc_device_label' );
		$wc_use_taxes        = get_option( 'wc_use_taxes' );
		$content = '';

		/**
		 * Extra Items in Jobs - Attach Fields & Files
		 */
		$wc_job_extra_items = get_post_meta( $post->ID, 'wc_job_extra_items', true );
		$wc_job_extra_items = wcrb_safe_unserialize( $wc_job_extra_items );

		$content .= '<div class="wcRbJob_services_wrap"><h3>';
		$content .= esc_html__( 'Attach Fields & Files', 'computer-repair-shop' );
		$content .= '<a class="button button-primary button-small float-right" data-open="extraFieldAddition">' . esc_html__( 'Add Extra Field', 'computer-repair-shop' ) . '</a></h3>';
		add_filter( 'admin_footer','wc_add_extra_field_to_job_modal' );

		$content .= '<div class="grid-x grid-margin-x" id="reloadTheExtraFields">';
		$content .= '<div class="cell small-12 table-scroll">';
		$content .= '<div class="attachment_body_message"></div>';
		$counter = 0;
		if ( is_array( $wc_job_extra_items ) && ! empty( $wc_job_extra_items ) ) {
			$content .= '<table class="grey-bg wc_table extrafieldstable"><thead><tr>';
			$content .= '<th>' . esc_html__( 'Date Time', 'computer-repair-shop' ) . '</th>';
			$content .= '<th>' . esc_html__( 'Label', 'computer-repair-shop' ) . '</th>';
			$content .= '<th>' . esc_html__( 'Description', 'computer-repair-shop' ) . '</th>';
			$content .= '<th>' . esc_html__( 'Detail', 'computer-repair-shop' ) . '</th>';
			$content .= '<th>' . esc_html__( 'Visibility', 'computer-repair-shop' ) . '</th>';
			$content .= '</tr></thead><tbody>'; 
			
			foreach( $wc_job_extra_items as $wc_job_extra_item ) {
				$dateTime   = ( isset( $wc_job_extra_item['date'] ) ) ? $wc_job_extra_item['date'] : '';
				$label      = ( isset( $wc_job_extra_item['label'] ) ) ? $wc_job_extra_item['label'] : '';
				$detail     = ( isset( $wc_job_extra_item['detail'] ) ) ? $wc_job_extra_item['detail'] : '';
				$type       = ( isset( $wc_job_extra_item['type'] ) ) ? $wc_job_extra_item['type'] : '';
				$visibility = ( isset( $wc_job_extra_item['visibility'] ) && $wc_job_extra_item['visibility'] == 'public' ) ? 'Customer' : 'Staff';
				$description = ( isset( $wc_job_extra_item['description'] ) ) ? $wc_job_extra_item['description'] : '';

				$date_format = get_option( 'date_format' );
				$dateTime    = date_i18n( $date_format, strtotime( $dateTime ) );

				$content .= '<tr>';
				$content .= '<td class="deleteextrafield">
							<a class="delme delmeextrafield" data-value="'. esc_attr( $post->ID ) .'" recordid="'. esc_attr( $counter ) .'" href="#" title="Remove row">
							<span class="dashicons dashicons-trash"></span></a>' . esc_html( $dateTime ) . '</td>';
				$content .= '<td>' . esc_html( $label ) . '</td>';
				if ( $type == 'file' || $type == 'signature' ) {
					$detail = '<a href="' . esc_url( $detail ) . '" target="_blank">' . esc_html( $detail ) . '</a>';
				}
				$content .= '<td>' . esc_html( $description ) . '</td>';
				$content .= '<td>' . esc_html( $detail ) . '</td>';
				$content .= '<td>' . esc_html( $visibility ) . '</td>';
				$content .= '</tr>';

				$counter++;
			}
			
			$content .= '</tbody></table>';
		}
		$content .= '</div></div></div>'; //Row Ends

		//Options for tax Inclusive Exclusive
		if ( $wc_use_taxes == 'on' ) :
		$content .= '<div class="wcrbJob_tax_inclusive_exclusive">';
		$content .= '<div class="grid-x grid-margin-x">';

		$wc_prices_inclu_exclu  = get_option( 'wc_prices_inclu_exclu' );
		$wc_prices_tax_type     = get_post_meta( $post->ID, '_wc_prices_inclu_exclu', true );

		$wc_prices_inclu_exclu = ( $wc_prices_tax_type == 'inclusive' || $wc_prices_tax_type == 'exclusive' ) ? $wc_prices_tax_type : $wc_prices_inclu_exclu;

		$inclusive = ( $wc_prices_inclu_exclu == 'inclusive' ) ? ' selected' : '';
		$exclusive = ( $wc_prices_inclu_exclu == 'exclusive' ) ? ' selected' : '';

		$content .= '<div class="small-offset-6 small-3 cell">
						<label for="wc_prices_inclu_exclu" class="text-right middle pb-0"><strong>' . esc_html__( 'Amounts are', 'computer-repair-shop' ) . '</strong></label>
					</div><div class="small-3 cell"><select name="wc_prices_inclu_exclu" id="wc_prices_inclu_exclu" class="form-control">';
		$content .= '<option value="exclusive" ' . $exclusive . '>' . esc_html__( 'Tax Exclusive', 'computer-repair-shop' ) . '</option>';
		$content .= '<option value="inclusive" ' . $inclusive . '>' . esc_html__( 'Tax Inclusive', 'computer-repair-shop' ) . '</option>';
		$content .= '</select>';
		$content .= '</div>';

		$content .= '</div></div>'; //Row Ends
		endif;

		$parts_returned        = wc_print_existing_parts( $post->ID );

		if ( is_parts_switch_woo() == true ) {
			// Add Products by WooCommerce if on from Plugin options.
			$content .= "<div class='wcRbJob_parts_wrap'><h3>";
			$content .= esc_html__('Select Products', 'computer-repair-shop').'</h3>';

			$content .= '<div class="grid-x grid-margin-x">';
			$content .= '<div class="cell small-6">';
			$theSearchClass = ( ! empty( get_option('wcrb_special_PR_Search_class') ) ) ? get_option('wcrb_special_PR_Search_class') : 'bc-product-search';
			
			$content .= '<select name="product" id="select_product" 
			data-display_stock="true" 
			data-exclude_type="variable" 
			data-placeholder="'.esc_html__("Search product ...", "computer-repair-shop").'" 
			data-security="'.wp_create_nonce( 'search-products' ).'" class="' . esc_attr( $theSearchClass ) . '"></select>';
			$content .= '</div>'; //Column Ends
			$content .= '<div class="cell small-2">';
			$theID     = ( ! empty( get_option('wcrb_special_ADDPRODUCT_ID') ) ) ? get_option('wcrb_special_ADDPRODUCT_ID') : 'addProduct';
			$content .= '<a class="button button-primary button-small" id="' . esc_attr( $theID ) . '">'.esc_html__("Add Product", "computer-repair-shop").'</a>';
			$content .= '</div>'; //Column Ends
			$content .= '</div>'; //Row Ends

			$content .= '<div class="grid-x grid-margin-x">';
			$content .= '<div class="cell small-12">';
			$content .= '<div class="products_body_message"></div>';
			$content .= '<table class="grey-bg wc_table"><thead><tr>';
			$content .= '<th>'.esc_html__('Name', 'computer-repair-shop').'</th>';
			$content .= '<th>'.esc_html__('SKU', 'computer-repair-shop').'</th>';
			$content .= '<th>' . esc_html( $wc_device_label ) . '</th>';
			$content .= '<th>'.esc_html__('Qty', 'computer-repair-shop').'</th>';
			$content .= '<th>'.esc_html__('Price', 'computer-repair-shop').'</th>';
		
			if($wc_use_taxes == "on"):
				$content .= '<th>' . esc_html__( 'Tax', 'computer-repair-shop' ) . ' (%)</th>';
				$content .= '<th>' . esc_html__( 'Tax', 'computer-repair-shop' ) . ' (' . $system_currency . ')</th>';
			endif;

			$content .= '<th>'.esc_html__('Total', 'computer-repair-shop').'</th>';
			$content .= '</tr></thead><tbody class="products_body">'; 
			
			$content .= wc_print_existing_products( $post->ID );
			
			$content .= '</tbody></table></div>'; //Column Ends
			
			$content .= '</div></div>'; //Row Ends
		}

		if ( is_parts_switch_woo() == false || ! empty( $parts_returned ) ) :
			// Add parts section if turned off Woo and its products
			$content .= '<div class="wcRbJob_Nativeparts_wrap"><h3>';

			if ( is_parts_switch_woo() == true ) {
				$content .= esc_html__( 'Selected Parts', 'computer-repair-shop' ) . '</h3>';
			} else {
				$content .= esc_html__('Select Parts', 'computer-repair-shop');
				//Add part button
				$content .= '<a class="button button-primary button-small float-right" title="' . esc_html__( 'Add new part', 'computer-repair-shop' ) . '" data-open="partFormReveal">' . esc_html__( 'Add new part', 'computer-repair-shop' ) . '
				<span class="dashicons dashicons-plus dashiconinbtn"></span></a></h3>';

				$content .= '<div class="grid-x grid-margin-x" id="selectpartscontainer">';
				
				// One picker per device + IMEI (duplicate entries collapse here).
				foreach ( wcrb_job_device_entries_for_pickers( $post->ID ) as $device_entry ) :
					$content .= '<div class="cell small-4 device_id' . esc_attr( $device_entry['device_id'] ) . '" data-device-key="' . esc_attr( $device_entry['key'] ) . '">';
					$content .= '<label class="reloadPartsData">';
					$content .= $WCRB_PARTS->add_parts_dropdown_by_device( $device_entry['device_id'], $device_entry['serial'] );
					$content .= '</label>';
					$content .= '</div>'; //Column Ends
				endforeach;
				add_filter( 'admin_footer', array( $WCRB_PARTS, 'add_parts_reveal_form' ) );

				$content .= '</div>'; //Row Ends
			}
		
			$content .= '<div class="grid-x grid-margin-x">';
			$content .= '<div class="cell table-scroll">';
			$content .= '<div class="parts_body_message"></div>';
			$content .= '<table class="grey-bg wc_table"><thead><tr>';
			$content .= '<th>' . esc_html__( 'Name', 'computer-repair-shop' ) . '</th>';
			$content .= '<th>' . esc_html__( 'Code', 'computer-repair-shop' ) . '</th>';
			$content .= '<th>' . esc_html__( 'Capacity', 'computer-repair-shop' ) . '</th>';
			$content .= '<th>' . esc_html( $wc_device_label ) . '</th>';
			$content .= '<th>' . esc_html__( 'Qty', 'computer-repair-shop' ) . '</th>';
			$content .= '<th>' . esc_html__( 'Price', 'computer-repair-shop' ) . '</th>';
		
			if($wc_use_taxes == "on"):
				$content .= '<th>' . esc_html__( 'Tax', 'computer-repair-shop' ) . ' (%)</th>';
				$content .= '<th>' . esc_html__( 'Tax', 'computer-repair-shop' ) . ' (' . $system_currency . ')</th>';
			endif;

			$content .= '<th>' . esc_html__( 'Total', 'computer-repair-shop' ) . '</th>';
			$content .= '</tr></thead><tbody class="parts_body">'; 
			
			$content .= wc_print_existing_parts( $post->ID );
			
			$content .= '</tbody></table></div>'; //Column Ends
			
			$content .= '</div></div>'; //Row Ends

		endif;
		
		$content .= '<div class="wcRbJob_services_wrap"><h3>';
		$content .= esc_html__('Select Services', 'computer-repair-shop');
		// Same placement as the "Add new part" button: floated right in the heading.
		$content .= '<a class="button button-primary button-small float-right" title="' . esc_html__( 'Add New Service', 'computer-repair-shop' ) . '" data-open="serviceFormReveal">' . esc_html__( 'Add New Service', 'computer-repair-shop' ) . '
		<span class="dashicons dashicons-plus dashiconinbtn"></span></a></h3>';

		// One dropdown per device, like the front-end job editor: picking a service
		// adds a row bound to that device, instead of one shared catalog list.
		$content .= '<div class="grid-x grid-margin-x" id="selectservicescontainer">';

		$wc_device_data   = get_post_meta( $post->ID, '_wc_device_data', true );
		$picker_entries   = wcrb_job_device_entries_for_pickers( $post->ID );

		$services_picker_html = '';
		foreach ( $picker_entries as $device_entry ) :
			// One picker per device + IMEI: a device on the job twice (two serials)
			// is two separate units, but an exact duplicate entry is skipped.
			$device_post_id = $device_entry['device_id'];

			$services_picker_html .= '<div class="cell small-4 device_id' . esc_attr( $device_post_id ) . '" data-device-key="' . esc_attr( $device_entry['key'] ) . '">';
			$services_picker_html .= '<label class="reloadServicesData">';
			$services_picker_html .= $WCRB_SERVICES->add_services_dropdown_by_device( $device_post_id, $device_entry['serial'] );
			$services_picker_html .= '</label>';
			$services_picker_html .= '</div>'; //Column Ends
		endforeach;

		/*
		 * `wp_kses()` is non-recursive: it walks this string once, in document
		 * order, so HTML a renderer echoes *inside* a callback runs when that
		 * callback executes and comes out in a different position than its class.
		 * Emitting matched cells in a fixed order (and building the markup up front)
		 * keeps them under their own headings: services must never build their
		 * select while the parts container is still open.
		 */
		$content .= $services_picker_html;

		add_filter( 'admin_footer', array( $WCRB_SERVICES, 'add_services_reveal_form' ) );

		$content .= '</div>'; //Row Ends

		// Edit dialog for the service rows below (shared with the estimate screen).
		global $WCRB_SERVICE_ROW_EDITOR;
		if ( isset( $WCRB_SERVICE_ROW_EDITOR ) && method_exists( $WCRB_SERVICE_ROW_EDITOR, 'render_reveal_box' ) ) {
			add_filter( 'admin_footer', array( $WCRB_SERVICE_ROW_EDITOR, 'render_reveal_box' ) );
		}
		
		$content .= '<div class="grid-x grid-margin-x">';
		
		$content .= '<div class="cell table-scroll">';
		$content .= '<div class="services_body_message"></div>';
		$content .= '<table class="grey-bg wc_table"><thead><tr>';
		$content .= '<th>' . esc_html__( 'Name', 'computer-repair-shop' ) . '</th>';
		$content .= '<th>' . esc_html__( 'Service Code', 'computer-repair-shop' ) . '</th>';
		$content .= '<th>' . esc_html( $wc_device_label ) . '</th>';
		$content .= '<th>' . esc_html__( 'Qty', 'computer-repair-shop' ) . '</th>';
		$content .= '<th>' . esc_html__( 'Price', 'computer-repair-shop' ) . '</th>';
		
		if($wc_use_taxes == "on"):
			$content .= '<th>' . esc_html__( 'Tax', 'computer-repair-shop' ) . ' (%)</th>';
			$content .= '<th>' . esc_html__( 'Tax', 'computer-repair-shop' ) . ' (' . $system_currency . ')</th>';
		endif;

		$content .= '<th>'.esc_html__( 'Total', 'computer-repair-shop' ).'</th>';
		$content .= '</tr></thead><tbody class="services_body">'; 

		$content .= wc_print_existing_services( $post->ID );
		
		$content .= '</tbody></table></div>'; //Column Ends
		
		$content .= '</div></div>'; //Row Ends
		
		$content .= '<div class="wcRbJob_extras_wrap"><h3>';
		$content .= esc_html__('Other Items ', 'computer-repair-shop').'<small>' . esc_html__( 'e.g Rent Or Hours, Used Cable Or Used Transistor etc', 'computer-repair-shop' ) . '</small> &nbsp;&nbsp;';
		$content .= '<a class="button button-primary button-small" id="addExtra">'.esc_html__("Add Inline Item", "computer-repair-shop").'</a></h3>';
		$content .= '<div class="grid-x grid-margin-x">';
		
		$content .= '<div class="cell small-12">';
		
		$content .= '</div>'; //Column Ends
		
		$content .= '</div>'; //Row Ends
		
		$content .= '<div class="grid-x grid-margin-x">';
		
		$content .= '<div class="cell table-scroll">';
		$content .= '<div class="extra_body_message"></div>';
		$content .= '<table class="grey-bg wc_table"><thead><tr>';
		$content .= '<th>'.esc_html__('Name', 'computer-repair-shop').'</th>';
		$content .= '<th>'.esc_html__('Code', 'computer-repair-shop').'</th>';
		$content .= '<th>' . esc_html( $wc_device_label ) . '</th>';
		$content .= '<th>'.esc_html__('Qty', 'computer-repair-shop').'</th>';
		$content .= '<th>'.esc_html__('Price', 'computer-repair-shop').'</th>';
		
		if($wc_use_taxes == "on"):
			$content .= '<th>'.esc_html__('Tax', 'computer-repair-shop').' (%)</th>';
			$content .= '<th>'.esc_html__('Tax', 'computer-repair-shop').' ('.$system_currency.')</th>';
		endif;

		$content .= '<th>'.esc_html__('Total', 'computer-repair-shop').'</th>';
		$content .= '</tr></thead><tbody class="extra_body">'; 

		$content .= wc_print_existing_extras( $post->ID );
		
		$content .= '</tbody></table></div>'; //Column Ends
		$content .= '</div></div>'; //Row Ends
		
		$allowedHTML = wc_return_allowed_tags(); 
		echo wp_kses( $content, $allowedHTML );
	}

	function wc_jobs_history_callback($post) {
		wp_nonce_field( 'wc_meta_history_box_nonce', 'wc_jobs_history_sub' );
		settings_errors();


		$WCRB_JOB_HISTORY_LOGS = WCRB_JOB_HISTORY_LOGS::getInstance();
		$content = '<div id="wc_order_notes"><ul class="order_notes">';
		$content .= $WCRB_JOB_HISTORY_LOGS->wc_list_job_history( $post->ID, "all" );
		$content .= '</ul>';

		if ( ! isset( $post->ID ) || empty( $post->ID ) ): 
			$content .= "<h2>".esc_html__("Please publish post before adding history", "computer-repair-shop")."</h2>";
		else:
		$content .= '<hr><div class="add_note"><div class="add_history_log"></div>
					<p>
						<label for="add_history_note">'.esc_html__("Add manual log", "computer-repair-shop").' <span class="woocommerce-help-tip"></span></label>
						<textarea type="text" name="add_history_note" id="add_history_note" class="input-text" cols="20" rows="2"></textarea>
					</p>
					<p>
						<label for="wc_history_type" class="screen-reader-text">Note type</label>
						<select name="wc_history_type" id="wc_history_type">
							<option value="private">'.esc_html__( 'Only staff can see', 'computer-repair-shop' ) . '</option>
							<option value="public">'.esc_html__( 'Customer can see', 'computer-repair-shop' ).'</option>
						</select>
					</p>
					<p>
						<label for="wc_email_customer_manual_msg">' . esc_html__( 'Email customer on public message?', 'computer-repair-shop' ) . '
						<input type="checkbox" id="wc_email_customer_manual_msg" name="wc_email_customer_manual_msg" value="YES" checked />
						</label>
						<button data-job-id="'.$post->ID.'" 
						data-type="submit-wc-cr-history" type="button" 
						class="button button-primary button-small">'.esc_html__("Add log", "computer-repair-shop").'</button>
					</p>
					<!-- Add nonce field -->
					'. wp_nonce_field( 'wc_computer_repair_mb_nonce', 'theNonce', true, false ) .'
					</div></div>';
		endif;

		$allowedHTML = wc_return_allowed_tags(); 
		echo wp_kses($content, $allowedHTML);
	}

	function wc_jobs_drive_payments( $post ) {
		global $PAYMENT_STATUS_OBJ;
		
		$args = array(
			'job_id' => $post->ID,
			'print_head' => 'YES',
		);

		$return_payment_rows = '<div class="wcRbJob_services_wrap"><a href="https://youtu.be/yr-QopDFY3o" target="_blank" class="wcrbhelpfulvideo-job" title="Payments tutorial">';
		$return_payment_rows .= '<img src="'. esc_url( WC_COMPUTER_REPAIR_DIR_URL . '/assets/admin/images/icons/video-help.png' ) .'" />';
		$return_payment_rows .= '</a>';

		$return_payment_rows .= '<h3 class="paymentsh3">';
		$return_payment_rows .= apply_filters( 'wc_rb_jobs_action_payments', $post->ID );
		$return_payment_rows .= '</h3>';

		$return_payment_rows .= '<div class="wrapperfor_payments table-scroll" id="payments_received_INjob">
									<div id="paymentstatusmessage"></div>' . $PAYMENT_STATUS_OBJ->list_the_payments( $args ) . '</div>';
		$return_payment_rows .= '</div>';

		$allowedHTML = wc_return_allowed_tags(); 
		echo wp_kses( $return_payment_rows, $allowedHTML );
	}

	/**
	 * AJAX: persist the job's device rows without submitting the whole post.
	 *
	 * The wp-admin Parts/Services pickers are per device and read the saved
	 * device list, so a device added in the Devices box must be stored before its
	 * dropdowns can appear. Only the device fields are written here; item rows
	 * keep their unsaved values for the normal Save.
	 */
	function wc_jobs_save_devices_ajax() {
		global $WCRB_MANAGE_DEVICES;

		$values = array( 'saved' => false, 'message' => '' );

		// The admin job form carries the meta box nonce; accept it when present.
		$nonce = isset( $_POST['wc_jobs_features_sub'] ) ? sanitize_text_field( wp_unslash( $_POST['wc_jobs_features_sub'] ) ) : '';

		$job_id = isset( $_POST['job_id'] ) ? intval( $_POST['job_id'] ) : 0;
		// Same device box on both screens, so estimates save through here too.
		$order_types = array( 'rep_jobs', 'rep_estimates' );
		if ( ! $job_id || ! in_array( get_post_type( $job_id ), $order_types, true ) ) {
			wp_send_json( $values );
		}

		if ( ! current_user_can( 'edit_post', $job_id ) ) {
			wp_send_json( $values );
		}

		if ( $nonce ) {
			// A stale/replaced nonce must not block the save silently: the
			// capability check above is the real gate for a same-site admin.
			wp_verify_nonce( $nonce, 'wc_meta_box_nonce' );
		}

		$device_ids    = isset( $_POST['device_post_id_html'] ) ? (array) wp_unslash( $_POST['device_post_id_html'] ) : array();
		$device_serial = isset( $_POST['device_serial_id_html'] ) ? (array) wp_unslash( $_POST['device_serial_id_html'] ) : array();
		$device_login  = isset( $_POST['device_login_html'] ) ? (array) wp_unslash( $_POST['device_login_html'] ) : array();
		$device_note   = isset( $_POST['device_note_html'] ) ? (array) wp_unslash( $_POST['device_note_html'] ) : array();

		$customer_id = ( isset( $_POST['customer'] ) && ! empty( $_POST['customer'] ) ) ? sanitize_text_field( wp_unslash( $_POST['customer'] ) ) : '';
		$body_arr    = ( $WCRB_MANAGE_DEVICES && method_exists( $WCRB_MANAGE_DEVICES, 'return_extra_devices_fields' ) )
			? $WCRB_MANAGE_DEVICES->return_extra_devices_fields( 'body', '', '' )
			: array();

		$array_devices = array();
		foreach ( $device_ids as $i => $device_post_id_h ) {
			$device_post_id_h   = sanitize_text_field( $device_post_id_h );
			$device_serial_id_h = isset( $device_serial[ $i ] ) ? sanitize_text_field( $device_serial[ $i ] ) : '';
			$device_login_h     = isset( $device_login[ $i ] ) ? sanitize_text_field( $device_login[ $i ] ) : '';
			$device_note_h      = isset( $device_note[ $i ] ) ? sanitize_text_field( $device_note[ $i ] ) : '';

			// Blank rows are not devices (the add-device inputs are separate).
			if ( '' === $device_post_id_h && '' === $device_serial_id_h ) {
				continue;
			}

			$device_array = array(
				'device_post_id' => $device_post_id_h,
				'device_id'      => $device_serial_id_h,
				'device_login'   => $device_login_h,
				'device_note'    => $device_note_h,
			);

			if ( is_array( $body_arr ) ) {
				foreach ( $body_arr as $body_item ) {
					$field = isset( $_POST[ $body_item . '_html' ] ) ? (array) wp_unslash( $_POST[ $body_item . '_html' ] ) : array();
					$device_array[ $body_item ] = isset( $field[ $i ] ) ? sanitize_text_field( $field[ $i ] ) : '';
				}
			}

			// Keep the customer's saved device record complete, including extras.
			$wcrb_device_extras = array();
			if ( is_array( $body_arr ) ) {
				foreach ( $body_arr as $body_item ) {
					$wcrb_device_extras[ $body_item ] = isset( $device_array[ $body_item ] ) ? $device_array[ $body_item ] : '';
				}
			}

			if ( $WCRB_MANAGE_DEVICES && method_exists( $WCRB_MANAGE_DEVICES, 'add_customer_device' ) ) {
				$WCRB_MANAGE_DEVICES->add_customer_device( $device_post_id_h, $device_serial_id_h, $device_login_h, $customer_id, $wcrb_device_extras, $device_note_h );
			}

			$array_devices[] = $device_array;
		}

		update_post_meta( $job_id, '_wc_device_data', $array_devices );

		$values['saved']   = true;
		$values['message'] = esc_html__( 'Device saved. Its parts and services are ready to add.', 'computer-repair-shop' );

		wp_send_json( $values );
	}
	add_action( 'wp_ajax_wcrb_admin_save_job_devices', 'wc_jobs_save_devices_ajax' );

	if ( ! function_exists( 'wcrb_admin_discount_row_html' ) ) :
		/**
		 * Discount row for the wp-admin job / estimate totals box.
		 *
		 * Shared by both screens so the backend matches the front-end editor:
		 * same meta keys, same tax modes, same clamps.
		 *
		 * @param int  $post_id      Job or estimate ID.
		 * @param bool $with_balance Unused; kept for call-site clarity.
		 * @return string
		 */
		function wcrb_admin_discount_row_html( $post_id ) {
			$discount      = (float) get_post_meta( $post_id, '_wc_job_discount', true );
			$discount_type = get_post_meta( $post_id, '_wc_job_discount_type', true );
			$discount_type = ( 'percent' === $discount_type ) ? 'percent' : 'fixed';
			$tax_mode      = get_post_meta( $post_id, '_wc_job_discount_tax_mode', true );
			$tax_mode      = ( 'after_tax' === $tax_mode ) ? 'after_tax' : 'before_tax';
			$discount_amt  = function_exists( 'wc_order_grand_total' ) ? (float) wc_order_grand_total( $post_id, 'discount_total' ) : 0;
			$tax_group     = 'wcrb_admin_discount_taxmode_' . $post_id;

			$html  = '<tr class="wcrb_admin_discount_row" data-discount="' . esc_attr( $discount_amt ) . '" data-discount-mode="' . esc_attr( $tax_mode ) . '">';
			$html .= '<th>' . esc_html__( 'Discount', 'computer-repair-shop' ) . '</th>';
			$html .= '<td class="wcrb_admin_discount_cell">';
			$html .= '<span class="wc_discount_total amount">-' . esc_html( wc_cr_currency_format( $discount_amt, false, true ) ) . '</span> ';
			$html .= '<a href="#" class="wcrb_admin_discount_toggle">' . esc_html__( 'Edit', 'computer-repair-shop' ) . '</a>';

			$html .= '<div class="wcrb_admin_discount_editor" style="display:none;">';
			$html .= '<input type="number" step="any" min="0" class="wcrb_admin_discount_input" value="' . esc_attr( $discount ) . '" /> ';
			$html .= '<select class="wcrb_admin_discount_type">';
			$html .= '<option value="fixed"' . selected( 'fixed', $discount_type, false ) . '>' . esc_html__( 'Fixed', 'computer-repair-shop' ) . '</option>';
			$html .= '<option value="percent"' . selected( 'percent', $discount_type, false ) . '>' . esc_html__( 'Percent', 'computer-repair-shop' ) . '</option>';
			$html .= '</select>';

			if ( 'on' === get_option( 'wc_use_taxes' ) ) {
				$html .= '<br><label class="wcrb_admin_discount_mode"><input type="radio" class="wcrb_admin_discount_taxmode" name="' . esc_attr( $tax_group ) . '" value="before_tax"' . checked( $tax_mode, 'before_tax', false ) . ' /> ';
				$html .= esc_html__( 'Discount prices (tax down)', 'computer-repair-shop' ) . '</label> ';
				$html .= '<label class="wcrb_admin_discount_mode"><input type="radio" class="wcrb_admin_discount_taxmode" name="' . esc_attr( $tax_group ) . '" value="after_tax"' . checked( $tax_mode, 'after_tax', false ) . ' /> ';
				$html .= esc_html__( 'Credit (tax same)', 'computer-repair-shop' ) . '</label>';
			}

			$html .= '<br><button type="button" class="button button-primary button-small wcrb_admin_discount_save" data-post-id="' . esc_attr( $post_id ) . '">' . esc_html__( 'Apply', 'computer-repair-shop' ) . '</button> ';
			$html .= '<button type="button" class="button button-small wcrb_admin_discount_cancel">' . esc_html__( 'Cancel', 'computer-repair-shop' ) . '</button>';
			$html .= '<span class="wcrb_admin_discount_msg"></span>';
			$html .= '</div>';
			$html .= '</td></tr>';

			return $html;
		}
	endif;

	/**
	 * AJAX: save the job/estimate discount from the wp-admin edit screen.
	 *
	 * Mirrors WCRB_JOB_EDITOR::ajax_save_discount() so the backend box and the
	 * front-end editor behave identically (same meta, same clamps, same tax modes).
	 */
	if ( ! function_exists( 'wcrb_admin_save_discount_ajax' ) ) :
		function wcrb_admin_save_discount_ajax() {
			if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'wcrb_admin_discount_nonce' ) ) {
				wp_send_json_error( array( 'message' => esc_html__( 'Security verification failed.', 'computer-repair-shop' ) ) );
			}

			$post_id = isset( $_POST['post_id'] ) ? intval( $_POST['post_id'] ) : 0;
			$post    = $post_id ? get_post( $post_id ) : null;

			if ( ! $post || ! in_array( $post->post_type, array( 'rep_jobs', 'rep_estimates' ), true ) ) {
				wp_send_json_error( array( 'message' => esc_html__( 'Unknown job.', 'computer-repair-shop' ) ) );
			}

			if ( ! current_user_can( 'edit_post', $post_id ) ) {
				wp_send_json_error( array( 'message' => esc_html__( 'You do not have permission to edit this job.', 'computer-repair-shop' ) ) );
			}

			$discount_value = isset( $_POST['discount'] ) ? round( (float) wp_unslash( $_POST['discount'] ), 3 ) : 0;
			$discount_type  = isset( $_POST['discount_type'] ) ? sanitize_text_field( wp_unslash( $_POST['discount_type'] ) ) : 'fixed';
			$discount_type  = ( 'percent' === $discount_type ) ? 'percent' : 'fixed';

			$tax_mode = isset( $_POST['tax_mode'] ) ? sanitize_text_field( wp_unslash( $_POST['tax_mode'] ) ) : 'before_tax';
			$tax_mode = ( 'after_tax' === $tax_mode ) ? 'after_tax' : 'before_tax';
			if ( 'on' !== get_option( 'wc_use_taxes' ) ) {
				$tax_mode = 'before_tax';
			}

			$discount_value = max( $discount_value, 0 );

			// Every clamp below reads totals: never let this request read a stale copy.
			if ( function_exists( 'wcrb_flush_order_totals_cache' ) ) {
				wcrb_flush_order_totals_cache( $post_id );
			}

			if ( 'percent' === $discount_type ) {
				$discount_value = min( $discount_value, 100 );
			} else {
				// Cap against the undiscounted goods value.
				$stored = get_post_meta( $post_id, '_wc_job_discount', true );
				$mode   = get_post_meta( $post_id, '_wc_job_discount_tax_mode', true );

				update_post_meta( $post_id, '_wc_job_discount', 0 );
				update_post_meta( $post_id, '_wc_job_discount_tax_mode', 'before_tax' );
				$breakdown = function_exists( 'wcrb_calculate_order_totals' ) ? wcrb_calculate_order_totals( $post_id ) : array();
				update_post_meta( $post_id, '_wc_job_discount', $stored );
				update_post_meta( $post_id, '_wc_job_discount_tax_mode', $mode );

				$subtotal = (float) ( isset( $breakdown['products_total'] ) ? $breakdown['products_total'] : 0 )
						  + (float) ( isset( $breakdown['parts_total'] ) ? $breakdown['parts_total'] : 0 )
						  + (float) ( isset( $breakdown['services_total'] ) ? $breakdown['services_total'] : 0 )
						  + (float) ( isset( $breakdown['extras_total'] ) ? $breakdown['extras_total'] : 0 );

				$discount_value = $subtotal > 0 ? min( $discount_value, $subtotal ) : 0;
			}

			$old_value = (float) get_post_meta( $post_id, '_wc_job_discount', true );

			update_post_meta( $post_id, '_wc_job_discount', $discount_value );
			update_post_meta( $post_id, '_wc_job_discount_type', $discount_type );
			update_post_meta( $post_id, '_wc_job_discount_tax_mode', $tax_mode );

			if ( function_exists( 'wcrb_flush_order_totals_cache' ) ) {
				wcrb_flush_order_totals_cache( $post_id );
			}

			if ( (float) $old_value !== (float) $discount_value ) {
				$WCRB_JOB_HISTORY_LOGS = WCRB_JOB_HISTORY_LOGS::getInstance();
				$WCRB_JOB_HISTORY_LOGS->wc_record_job_history( array(
					'job_id'        => $post_id,
					'name'          => esc_html__( 'Discount updated', 'computer-repair-shop' ),
					'type'          => 'public',
					'field'         => '_wc_job_discount',
					'change_detail' => ( $discount_value > 0
						? ( 'percent' === $discount_type ? $discount_value . '%' : wc_cr_currency_format( $discount_value ) )
						: esc_html__( 'No discount', 'computer-repair-shop' ) ),
					'user_id'       => get_current_user_id(),
				) );
			}

			wp_send_json_success( array(
				'discount' => (float) wc_order_grand_total( $post_id, 'discount_total' ),
				'grand'    => (float) wc_order_grand_total( $post_id, 'grand_total' ),
				'balance'  => (float) wc_order_grand_total( $post_id, 'balance' ),
				'taxes'    => array(
					'parts'    => (float) wc_order_grand_total( $post_id, 'parts_tax' ),
					'products' => (float) wc_order_grand_total( $post_id, 'products_tax' ),
					'services' => (float) wc_order_grand_total( $post_id, 'services_tax' ),
					'extras'   => (float) wc_order_grand_total( $post_id, 'extras_tax' ),
				),
			) );
		}
	endif;
	add_action( 'wp_ajax_wcrb_admin_save_discount', 'wcrb_admin_save_discount_ajax' );

	/**
	 * Make the discount nonce available to the admin totals script.
	 */
	if ( ! function_exists( 'wcrb_admin_discount_script_data' ) ) :
		function wcrb_admin_discount_script_data() {
			return array(
				'ajax_url' => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( 'wcrb_admin_discount_nonce' ),
			);
		}
	endif;

	/**
	 * Publish a job/estimate the first time it is actually saved.
	 *
	 * New records are inserted as `draft` on purpose: opening the editor without any
	 * data reuses the user's newest empty draft instead of piling up blank records
	 * (see WCRB_JOB_EDITOR::find_reusable_draft()). That reuse only works while
	 * nothing has been saved, so once the user presses Save Job / Save Estimate the
	 * record must leave draft — otherwise "My Jobs" (which shows publish/pending/
	 * future to customers) never lists it and wp-admin shows a permanent Draft badge.
	 *
	 * Safe by design: it only ever moves draft → publish, never touches a published,
	 * pending or private record, and it bails out when the user may not publish.
	 *
	 * @param int    $post_id   Job or estimate ID.
	 * @param string $post_type Expected post type; the status is left alone otherwise.
	 * @return void
	 */
	function wcrb_publish_on_save( $post_id, $post_type ) {
		$post_id = (int) $post_id;
		if ( $post_id < 1 ) {
			return;
		}

		$the_post = get_post( $post_id );
		if ( ! $the_post || $post_type !== $the_post->post_type ) {
			return;
		}

		// Only drafts are promoted; every other status is a deliberate choice.
		if ( 'draft' !== $the_post->post_status ) {
			return;
		}

		// Core downgrades to `pending` without publish caps; don't fight that.
		if ( ! current_user_can( 'publish_posts' ) && ! current_user_can( 'publish_rep_jobs' ) ) {
			return;
		}

		/*
		 * Write the status directly so we do not re-enter the save handlers (they are
		 * hooked to save_post and would recurse), and so no other transition logic
		 * can veto the promotion.
		 */
		global $wpdb;
		$wpdb->update(
			$wpdb->posts,
			array( 'post_status' => 'publish' ),
			array( 'ID' => $post_id ),
			array( '%s' ),
			array( '%d' )
		);

		clean_post_cache( $post_id );
	}

	/**
	 * Save infor.
	 *
	 * @param int $post_id The ID of the post being saved.
	 */
	function wc_jobs_features_save_box( $post_id ) {
		global $post;

		// Verify that the nonce is valid.
		if ( ! isset( $_POST['wc_jobs_features_sub'] ) || ! wp_verify_nonce( $_POST['wc_jobs_features_sub'], 'wc_meta_box_nonce' )) {
			return;
		}

		// If this is an autosave, our form has not been submitted, so we don't want to do anything.
		if ( defined('DOING_AUTOSAVE') && DOING_AUTOSAVE ) {
			return;
		}

		// bail out if this is not an event item
		if ( 'rep_jobs' !== $post->post_type ) {
			return;
		}

		// Check the user's permissions.
		if ( isset( $_POST['post_type'] )) {
			if ( ! current_user_can( 'edit_post', $post_id ) ) {
				return;
			}
		}
		
		global $wpdb;
		
		$old_job_status          = get_post_meta( $post_id, '_wc_order_status', true );
		$new_job_status          = sanitize_text_field( $_POST['wc_order_status'] );

		$wc_device_label         = ( empty( get_option( 'wc_device_label' ) ) ) ? esc_html__( 'Device', 'computer-repair-shop' ) : get_option( 'wc_device_label' );
		$wc_device_id_imei_label = ( empty( get_option( 'wc_device_id_imei_label' ) ) ) ? esc_html__( 'ID/IMEI', 'computer-repair-shop' ) : get_option( 'wc_device_id_imei_label' );
		
		//Form PRocessing
		$submission_values = array (
								'case_number',
								'pickup_date',
								'next_service_date',
								'delivery_date',
								'case_detail',
								'wc_order_status',
								'store_id',
								'wc_order_note',
								'wc_prices_inclu_exclu',
								'wc_job_file',
								'wc_payment_status',
								'wc_job_priority',
								'wcrb_order_type_select',
								'can_review_it'
							);

		foreach( $submission_values as $submit_value ) {
			if ( ! isset( $_POST[$submit_value] ) ) {
				continue;
			}

			if ( $submit_value === 'case_detail' ) {
				// Sanitize as rich text (allow safe HTML)
				$my_value = wp_kses_post( $_POST[$submit_value] );
			} else {
				$my_value = sanitize_text_field( $_POST[$submit_value] );
			}

			$current_value = get_post_meta( $post_id, '_'.$submit_value, true );
			update_post_meta( $post_id, '_'.$submit_value, $my_value );
			
			if ( $my_value != $current_value ) {
				$type = "public";
				$error = 0;
				//Record History
				if ( $submit_value == "delivery_date" ) {
					$name 			= sprintf( /* translators: %s: delivery date label from Settings */ esc_html__( '%s modified to', 'computer-repair-shop' ), wcrb_get_label( 'delivery_date', 'first' ) );
					$change_detail 	= $my_value;
				} elseif ( $submit_value == "pickup_date" ) {
					$name 			= sprintf( /* translators: %s: pickup date label from Settings */ esc_html__( '%s modified to', 'computer-repair-shop' ), wcrb_get_label( 'pickup_date', 'first' ) );
					$change_detail 	= $my_value;
				} elseif ( $submit_value == "next_service_date" ) {
					$name 			= sprintf( /* translators: %s: next service date label from Settings */ esc_html__( '%s modified to', 'computer-repair-shop' ), wcrb_get_label( 'nextservice_date', 'first' ) );
					$change_detail 	= $my_value;
				}  elseif ( $submit_value == "case_number" ) {
					$name 			= sprintf( /* translators: %s: case number label from Settings */ esc_html__( '%s modified to', 'computer-repair-shop' ), wcrb_get_label( 'casenumber', 'first' ) );
					$change_detail 	= $my_value;
				} elseif ( $submit_value == "case_detail" ) {
					$name 			= esc_html__( "Job details modified to", "computer-repair-shop" );
					$change_detail 	= $my_value;
				} elseif ( $submit_value == "wc_order_note" ) {
					$name 			= esc_html__( "Order note modified to", "computer-repair-shop" );
					$change_detail 	= $my_value;
				} elseif ( $submit_value == "wc_job_file" ) {
					$name 			= esc_html__( "File attachment", "computer-repair-shop" );
					$file_url 		= wp_get_attachment_url( $my_value );
					$change_detail 	= $file_url;
				} elseif ( $submit_value == "wc_order_status" ) {
					$name 			= esc_html__( "Order status modified to", "computer-repair-shop" );
					$change_detail 	= wc_return_status_name($my_value);
				} elseif ( $submit_value == 'wc_prices_inclu_exclu' ) {
					$name		= esc_html__( 'Invoice Amounts are set to', 'computer-repair-shop' );
					$change_detail = ( $my_value == 'inclusive' ) ? esc_html__( 'Tax inclusive', 'computer-repair-shop' ) : esc_html__( 'Tax exclusive', 'computer-repair-shop' );
				} elseif ( $submit_value == "wc_payment_status" ) {
					$name 			= esc_html__("Payment status modified to", "computer-repair-shop");
					$change_detail 	= wc_return_payment_status($my_value);
				} elseif ( $submit_value == "wc_job_priority" ) {
					$name 			= esc_html__("Job priority modified to", "computer-repair-shop");
					$change_detail 	= wcrb_job_priorities( $my_value );
				} else {
					$name			= $submit_value;
					$change_detail	= $my_value;
				}
				$args = array(
								"job_id" 		=> $post_id, 
								"name" 			=> $name, 
								"type" 			=> $type, 
								"field" 		=> '_'.$submit_value, 
								"change_detail" => $change_detail
							);
				if ( $error != 1 ) {
					$WCRB_JOB_HISTORY_LOGS = WCRB_JOB_HISTORY_LOGS::getInstance();
					$WCRB_JOB_HISTORY_LOGS->wc_record_job_history( $args );
				}
			}

			if ( $submit_value == "case_number" ) {
				$title = $my_value;
				$where = array( 'ID' => $post_id );
				$wpdb->update( $wpdb->posts, array( 'post_title' => $title ), $where ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			}
		} //Endforeach.

		/*
		 * Customer is handled separately from the loop above: its value lives in
		 * `_customer` as an integer (every report/query compares it numerically),
		 * while the loop stores a sanitized string under the same key.
		 */
		if ( isset( $_POST['customer'] ) ) {
			$customer_id  = absint( wp_unslash( $_POST['customer'] ) );
			$old_customer = (int) get_post_meta( $post_id, '_customer', true );

			if ( $customer_id !== $old_customer ) {
				update_post_meta( $post_id, '_customer', $customer_id );

				$new_user = $customer_id ? get_user_by( 'id', $customer_id ) : false;
				$detail   = '';
				if ( $new_user ) {
					$detail = trim( $new_user->first_name . ' ' . $new_user->last_name );
					$detail = ( '' !== $detail ) ? $detail : $new_user->display_name;
				}

				if ( $customer_id > 0 && class_exists( 'WCRB_JOB_HISTORY_LOGS' ) ) {
					$WCRB_JOB_HISTORY_LOGS = WCRB_JOB_HISTORY_LOGS::getInstance();
					$WCRB_JOB_HISTORY_LOGS->wc_record_job_history( array(
						"job_id" 		=> $post_id,
						"name" 			=> esc_html__( 'Customer modified to', 'computer-repair-shop' ),
						"type" 			=> "public",
						"field" 		=> '_customer',
						"change_detail" => $detail,
					) );
				}
			}
		}

		/**
		 * Update Job Devices
		 * Takes Multiple Values
		 * 
		 * Add sanitized data
		 */
		$array_devices = array();
		$customer_id = ( isset( $_POST['customer'] ) && ! empty( $_POST['customer'] ) ) ? absint( $_POST['customer'] ) : '';
		global $WCRB_MANAGE_DEVICES;

		$body_arr = $WCRB_MANAGE_DEVICES->return_extra_devices_fields( 'body', '', '' );

		if( isset( $_POST["device_post_id_html"] ) && !empty( $_POST["device_post_id_html"] ) && is_array( $_POST["device_post_id_html"] ) ):
			//Get Services and save to database first.
			for($i = 0; $i < count( $_POST["device_post_id_html"] ); $i++) {
				$device_post_id_h   = ( isset( $_POST["device_post_id_html"][$i] ) || !empty( $_POST["device_post_id_html"][$i] ) ) ? sanitize_text_field($_POST["device_post_id_html"][$i]) : '';
				$device_serial_id_h = ( isset( $_POST["device_serial_id_html"][$i] ) || !empty( $_POST["device_serial_id_html"][$i] ) ) ? sanitize_text_field($_POST["device_serial_id_html"][$i]) : '';
				$device_login_h     = ( isset( $_POST["device_login_html"][$i] ) || !empty( $_POST["device_login_html"][$i] ) ) ? sanitize_text_field($_POST["device_login_html"][$i]) : '';
				$device_note_h      = ( isset( $_POST["device_note_html"][$i] ) || !empty( $_POST["device_note_html"][$i] ) ) ? sanitize_text_field($_POST["device_note_html"][$i]) : '';

				// "All" is the empty placeholder (a row the user added but never
				// picked a model for). Storing it replaced every saved device with
				// one blank row, so an untouched empty row is skipped instead.
				if ( '' === $device_post_id_h || 'All' === $device_post_id_h ) {
					continue;
				}

				$device_arrray = array(
					"device_post_id" => $device_post_id_h, 
					"device_id"      => $device_serial_id_h, 
					"device_login"   => $device_login_h,
					"device_note"	 => $device_note_h,
				);

				if ( is_array( $body_arr ) ) {
					foreach( $body_arr as $body_item ) {
						$device_arrray[$body_item] = ( isset( $_POST[$body_item.'_html'][$i] ) ) ? sanitize_text_field( $_POST[$body_item.'_html'][$i] ) : '';
					}
				}

				// Keep the customer's saved device record complete, including extras.
				$wcrb_device_extras = array();
				if ( is_array( $body_arr ) ) {
					foreach ( $body_arr as $body_item ) {
						$wcrb_device_extras[ $body_item ] = isset( $device_arrray[ $body_item ] ) ? $device_arrray[ $body_item ] : '';
					}
				}

				$WCRB_MANAGE_DEVICES->add_customer_device( $device_post_id_h, $device_serial_id_h, $device_login_h, $customer_id, $wcrb_device_extras, $device_note_h );

				$array_devices[] = $device_arrray;
			}
		endif;

		$current_devices = get_post_meta( $post_id, '_wc_device_data', TRUE );

		update_post_meta( $post_id, '_wc_device_data', $array_devices );

		$new_devices     = get_post_meta( $post_id, '_wc_device_data', TRUE );
		$new_devices     = ( is_array( $new_devices ) && ! empty( $new_devices ) ) ? serialize($new_devices) : '';
		$current_devices = ( is_array( $current_devices ) && !empty( $current_devices ) ) ? serialize($current_devices) : '';

		if ( $current_devices != $new_devices ) {
			$devices_args = array(
				"job_id" 		=> $post_id, 
				"name" 			=> $wc_device_label . ' ' . esc_html__( 'updated', 'computer-repair-shop' ), 
				"type" 			=> 'public', 
				"field" 		=> '_wc_device_data', 
				"change_detail" => $new_devices
			);
			$WCRB_JOB_HISTORY_LOGS = WCRB_JOB_HISTORY_LOGS::getInstance();
			$WCRB_JOB_HISTORY_LOGS->wc_record_job_history($devices_args);
		}

		// ============================================
		// LOG FULL EVALUATION SNAPSHOT (BEFORE updating)
		// ============================================
		$eval_changes = array(); // Will hold arrays with 'name' and 'detail'

		// Helper to get evaluation item labels
		$eval_items = $WCRB_MANAGE_DEVICES->evaluation_items();

		// Pre‑repair changes – log full snapshot if any item changed
		if ( isset( $_POST['pre_eval'] ) && is_array( $_POST['pre_eval'] ) ) {
			foreach ( $_POST['pre_eval'] as $device_identifier => $new_data ) {
				$old_data = get_post_meta( $post_id, '_pre_repair_eval_' . $device_identifier, true );
				if ( ! is_array( $old_data ) ) $old_data = array();

				// Check if any value actually changed
				$has_change = false;
				foreach ( $new_data as $key => $new_val ) {
					$old_val = isset( $old_data[ $key ] ) ? $old_data[ $key ] : '';
					if ( ! empty( $new_val ) && ( empty( $old_val ) || $new_val !== $old_val ) ) {
						$has_change = true;
						break;
					}
				}

				if ( $has_change ) {
					// Build snapshot of new data
					$status_options = $WCRB_MANAGE_DEVICES->wcrb_get_evaluation_status_options();
					$snapshot_items = array();
					foreach ( $eval_items as $key => $label ) {
						$current_val = isset( $new_data[ $key ] ) ? $new_data[ $key ] : '';
						if ( ! empty( $current_val ) ) {
							$current_label = isset( $status_options[ $current_val ] ) ? $status_options[ $current_val ] : $current_val;
							$snapshot_items[] = sprintf( '%s: %s', $label, $current_label );
						}
					}

					// Find device name and serial
					$device_name = '';
					$device_serial = '';
					foreach ( $array_devices as $device ) {
						$dev_id = ! empty( $device['device_id'] ) ? $device['device_id'] : '';
						$comp_identifier = ( ! empty( $dev_id ) ) ? $device['device_post_id'] . '_' . $dev_id : $device['device_post_id'];
						if ( $comp_identifier === $device_identifier ) {
							$device_name = return_device_label( $device['device_post_id'] );
							$device_serial = $device['device_id'];
							break;
						}
					}

					// Build detail string: [Device Name (Serial)] - items
					$device_display = $device_name;
					if ( ! empty( $device_serial ) ) {
						$device_display .= ' (' . $device_serial . ')';
					}
					$change_detail = sprintf( '[%s] - %s', $device_display, implode( '; ', $snapshot_items ) );
					$eval_changes[] = array(
						'name'   => esc_html__( 'Pre-Repair Evaluation', 'computer-repair-shop' ),
						'detail' => $change_detail,
					);
				}
			}
		}

		// Post‑repair changes – same logic
		if ( isset( $_POST['post_eval'] ) && is_array( $_POST['post_eval'] ) ) {
			foreach ( $_POST['post_eval'] as $device_identifier => $new_data ) {
				$old_data = get_post_meta( $post_id, '_post_repair_eval_' . $device_identifier, true );
				if ( ! is_array( $old_data ) ) $old_data = array();

				$has_change = false;
				foreach ( $new_data as $key => $new_val ) {
					$old_val = isset( $old_data[ $key ] ) ? $old_data[ $key ] : '';
					if ( ! empty( $new_val ) && ( empty( $old_val ) || $new_val !== $old_val ) ) {
						$has_change = true;
						break;
					}
				}

				if ( $has_change ) {
					$status_options = $WCRB_MANAGE_DEVICES->wcrb_get_evaluation_status_options();
					$snapshot_items = array();
					foreach ( $eval_items as $key => $label ) {
						$current_val = isset( $new_data[ $key ] ) ? $new_data[ $key ] : '';
						if ( ! empty( $current_val ) ) {
							$current_label = isset( $status_options[ $current_val ] ) ? $status_options[ $current_val ] : $current_val;
							$snapshot_items[] = sprintf( '%s: %s', $label, $current_label );
						}
					}

					$device_name = '';
					$device_serial = '';
					foreach ( $array_devices as $device ) {
						$dev_id = ! empty( $device['device_id'] ) ? $device['device_id'] : '';
						$comp_identifier = ( ! empty( $dev_id ) ) ? $device['device_post_id'] . '_' . $dev_id : $device['device_post_id'];
						if ( $comp_identifier === $device_identifier ) {
							$device_name = return_device_label( $device['device_post_id'] );
							$device_serial = $device['device_id'];
							break;
						}
					}

					$device_display = $device_name;
					if ( ! empty( $device_serial ) ) {
						$device_display .= ' (' . $device_serial . ')';
					}
					$change_detail = sprintf( '[%s] - %s', $device_display, implode( '; ', $snapshot_items ) );
					$eval_changes[] = array(
						'name'   => esc_html__( 'Post-Repair Evaluation', 'computer-repair-shop' ),
						'detail' => $change_detail,
					);
				}
			}
		}

		// Log all evaluation snapshots
		if ( ! empty( $eval_changes ) ) {
			$WCRB_JOB_HISTORY_LOGS = WCRB_JOB_HISTORY_LOGS::getInstance();
			foreach ( $eval_changes as $log ) {
				$args = array(
					"job_id"        => $post_id,
					"name"          => $log['name'],
					"type"          => 'public',
					"field"         => '_device_evaluation',
					"change_detail" => $log['detail'],
				);
				$WCRB_JOB_HISTORY_LOGS->wc_record_job_history( $args );
			}
		}

		// ============================================
		// NOW UPDATE THE EVALUATION META DATA
		// ============================================
		if ( isset( $_POST['pre_eval'] ) && is_array( $_POST['pre_eval'] ) ) {
			foreach ( $_POST['pre_eval'] as $device_identifier => $eval_data ) {
				$sanitized = array_map( 'sanitize_text_field', $eval_data );
				update_post_meta( $post_id, '_pre_repair_eval_' . $device_identifier, $sanitized );
			}
		}
		if ( isset( $_POST['post_eval'] ) && is_array( $_POST['post_eval'] ) ) {
			foreach ( $_POST['post_eval'] as $device_identifier => $eval_data ) {
				$sanitized = array_map( 'sanitize_text_field', $eval_data );
				update_post_meta( $post_id, '_post_repair_eval_' . $device_identifier, $sanitized );
			}
		}

		$user 			= get_user_by( 'id', sanitize_text_field($_POST["customer"]) );

		$first_name		= empty( $user->first_name ) ? "" : $user->first_name;
		$last_name 		= empty( $user->last_name ) ? "" : $user->last_name;

		$insert_user 	= $first_name. ' ' .$last_name ;

		update_post_meta( $post_id, '_customer_label', $insert_user );
		
		update_post_meta( $post_id, '_order_id', $post_id );
		
		$order_status = wc_return_status_name( sanitize_text_field( $_POST["wc_order_status"] ) );		
		update_post_meta( $post_id, '_wc_order_status_label', $order_status );
		
		update_post_meta( $post_id, '_wc_payment_status_label', wc_return_payment_status( sanitize_text_field( $_POST["wc_payment_status"] ) ) );

		// Job discount. Only staff with access to this job can save it (checked above),
		// so administrators, store managers and the assigned technician can all apply one.
		if ( isset( $_POST['wcrb_discount'] ) ) {
			$wcrb_discount = round( (float) sanitize_text_field( wp_unslash( $_POST['wcrb_discount'] ) ), 3 );
			$wcrb_discount = max( $wcrb_discount, 0 );

			$wcrb_discount_type = isset( $_POST['wcrb_discount_type'] ) ? sanitize_text_field( wp_unslash( $_POST['wcrb_discount_type'] ) ) : 'fixed';
			$wcrb_discount_type = ( 'percent' === $wcrb_discount_type ) ? 'percent' : 'fixed';

			// A percentage can never exceed 100, and a fixed discount never exceeds the goods value.
			if ( 'percent' === $wcrb_discount_type ) {
				$wcrb_discount = min( $wcrb_discount, 100 );
			} else {
				/*
				 * Cap against the undiscounted line subtotal. The breakdown helper reads the
				 * saved discount, so ask it with the discount temporarily cleared, then put
				 * the stored value back before anything else reads it.
				 */
				$wcrb_stored_discount = get_post_meta( $post_id, '_wc_job_discount', true );
				update_post_meta( $post_id, '_wc_job_discount', 0 );

				$wcrb_breakdown = function_exists( 'wcrb_calculate_order_totals' ) ? wcrb_calculate_order_totals( $post_id ) : array();

				update_post_meta( $post_id, '_wc_job_discount', $wcrb_stored_discount );

				$wcrb_subtotal = (float) ( isset( $wcrb_breakdown['products_total'] ) ? $wcrb_breakdown['products_total'] : 0 )
								+ (float) ( isset( $wcrb_breakdown['parts_total'] ) ? $wcrb_breakdown['parts_total'] : 0 )
								+ (float) ( isset( $wcrb_breakdown['services_total'] ) ? $wcrb_breakdown['services_total'] : 0 )
								+ (float) ( isset( $wcrb_breakdown['extras_total'] ) ? $wcrb_breakdown['extras_total'] : 0 );
				$wcrb_discount  = $wcrb_subtotal > 0 ? min( $wcrb_discount, $wcrb_subtotal ) : 0;
			}

			$old_discount = (float) get_post_meta( $post_id, '_wc_job_discount', true );

			update_post_meta( $post_id, '_wc_job_discount', $wcrb_discount );
			update_post_meta( $post_id, '_wc_job_discount_type', $wcrb_discount_type );

			// The discount changes the bill: every later read must recompute.
			if ( function_exists( 'wcrb_flush_order_totals_cache' ) ) {
				wcrb_flush_order_totals_cache( $post_id );
			}

			if ( (float) $old_discount !== (float) $wcrb_discount ) {
				$WCRB_JOB_HISTORY_LOGS = WCRB_JOB_HISTORY_LOGS::getInstance();
				$discount_label        = ( 'percent' === $wcrb_discount_type )
					? $wcrb_discount . '%'
					: wc_cr_currency_format( $wcrb_discount );
				$WCRB_JOB_HISTORY_LOGS->wc_record_job_history( array(
					'job_id'        => $post_id,
					'name'          => esc_html__( 'Discount updated', 'computer-repair-shop' ),
					'type'          => 'public',
					'field'         => '_wc_job_discount',
					'change_detail' => $discount_label,
					'user_id'       => get_current_user_id(),
				) );
			}
		}
		
		//Let's save the data
		
		//Let's delete the data if that already exists. 
		$computer_repair_items 		= $wpdb->prefix.'wc_cr_order_items';
		$computer_repair_items_meta = $wpdb->prefix.'wc_cr_order_itemmeta';
		
		$select_query 	= "SELECT * FROM `".$computer_repair_items."` WHERE order_id = %d";
		
		$select_results = $wpdb->get_results( $wpdb->prepare( $select_query, $post_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared

		foreach ( $select_results as $result ) {
			$order_item_id = $result->order_item_id;
			
			$delete_itemmeta_query = "DELETE  FROM `".$computer_repair_items_meta."` WHERE order_item_id = %d";
			
			$wpdb->query($wpdb->prepare( $delete_itemmeta_query, $order_item_id )); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
		}
		$delete_items = "DELETE FROM `".$computer_repair_items."` WHERE order_id = %d";

		$wpdb->query($wpdb->prepare( $delete_items, $post_id )); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
	
		//Now we can save the values into DAtabase 
	
		//Get Parts and save to database first.
		if ( isset( $_POST["wc_part_id"] ) ) :
			for ( $i = 0; $i < count( $_POST["wc_part_id"] ); $i++ ) {
				$wc_part_name 		= ( isset( $_POST["wc_part_name"][$i] ) ) ? sanitize_text_field( $_POST["wc_part_name"][$i] ) : '';
				$wc_part_id 		= ( isset( $_POST["wc_part_id"][$i] ) ) ? sanitize_text_field( $_POST["wc_part_id"][$i] ) : '';
				$wc_part_code 		= ( isset( $_POST["wc_part_code"][$i] ) ) ? sanitize_text_field( $_POST["wc_part_code"][$i] ) : '';
				$wc_part_capacity 	= ( isset( $_POST["wc_part_capacity"][$i] ) ) ? sanitize_text_field( $_POST["wc_part_capacity"][$i] ) : '';
				$wc_part_qty 		= ( isset( $_POST["wc_part_qty"][$i] ) ) ? sanitize_text_field( $_POST["wc_part_qty"][$i] ) : '';
				$wc_part_price 		= ( isset( $_POST["wc_part_price"][$i] ) ) ? sanitize_text_field( $_POST["wc_part_price"][$i] ) : '';
				$wc_part_device		= ( isset( $_POST["wc_part_device"][$i] ) ) ? sanitize_text_field( $_POST["wc_part_device"][$i] ) : '';

				$wc_part_device_arr = explode( '_', $wc_part_device );
				$wc_part_device = ( isset( $wc_part_device_arr[0] ) ) ? $wc_part_device_arr[0] : '';
				$wc_part_device_serial = ( isset( $wc_part_device_arr[1] ) ) ? $wc_part_device_arr[1] : '';

				$process_part_array = array(
											"wc_part_id"		=> $wc_part_id, 
											"wc_part_code"		=> $wc_part_code, 
											"wc_part_capacity"	=> $wc_part_capacity, 
											"wc_part_qty"		=> $wc_part_qty, 
											"wc_part_price"		=> $wc_part_price,
											"wc_part_device"	=> $wc_part_device,
											"wc_part_device_serial" => $wc_part_device_serial
										);

				if(isset($_POST["wc_part_tax"][$i])) {
					$wc_part_tax = sanitize_text_field($_POST["wc_part_tax"][$i]);

					$process_part_array["wc_part_tax"] = $wc_part_tax;	
				}

				$insert_query =  "INSERT INTO `{$computer_repair_items}` VALUES(NULL, %s, 'parts', %s)";
				
				$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
						/* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
						$wpdb->prepare($insert_query, $wc_part_name, $post_id)
				);
				$order_item_id = $wpdb->insert_id;
				
				foreach($process_part_array as $key => $value) {
					$part_insert_query =  "INSERT INTO `{$computer_repair_items_meta}` VALUES(NULL, %s, %s, %s)";

					$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
						/* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
						$wpdb->prepare($part_insert_query, $order_item_id, $key, $value)
					);
				}
			}//Parts Processed nicely
		endif;
	
		//Get Products and Save into Database
		if(isset($_POST["wc_product_id"])):
			for($i = 0; $i < count($_POST["wc_product_id"]); $i++) {
				$wc_product_name 	= ( isset( $_POST['wc_product_name'][$i] ) ) ? sanitize_text_field($_POST["wc_product_name"][$i]) : '';
				$wc_product_id 		= ( isset( $_POST['wc_product_id'][$i] ) ) ? sanitize_text_field($_POST["wc_product_id"][$i]) : '';
				$wc_product_sku 	= ( isset( $_POST['wc_product_sku'][$i] ) ) ? sanitize_text_field($_POST["wc_product_sku"][$i]) : '';
				$wc_product_qty 	= ( isset( $_POST['wc_product_qty'][$i] ) ) ? sanitize_text_field($_POST["wc_product_qty"][$i]) : '';
				$wc_product_price 	= ( isset( $_POST['wc_product_price'][$i] ) ) ? sanitize_text_field($_POST["wc_product_price"][$i]) : '';
				$wc_product_device = ( isset( $_POST['wc_product_device'][$i] ) ) ? sanitize_text_field( $_POST['wc_product_device'][$i] ) : '';

				$wc_product_device_arr = explode( '_', $wc_product_device );
				$wc_product_device = ( isset( $wc_product_device_arr[0] ) ) ? $wc_product_device_arr[0] : '';
				$wc_product_device_serial = ( isset( $wc_product_device_arr[1] ) ) ? $wc_product_device_arr[1] : '';

				$process_products_array = array(
											"wc_product_id"		=> $wc_product_id, 
											"wc_product_sku"	=> $wc_product_sku, 
											"wc_product_qty"	=> $wc_product_qty, 
											"wc_product_price"	=> $wc_product_price,
											"wc_product_device" => $wc_product_device,
											"wc_product_device_serial" => $wc_product_device_serial
										);
		
				if(isset($_POST["wc_product_tax"][$i])) {
					$wc_part_tax = sanitize_text_field($_POST["wc_product_tax"][$i]);
		
					$process_products_array["wc_product_tax"] = $wc_part_tax;
				}
		
				$insert_query =  "INSERT INTO `{$computer_repair_items}` VALUES(NULL, %s, 'products', %s)";
				
				$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
						/* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
						$wpdb->prepare($insert_query, $wc_product_name, $post_id)
				);
				$order_item_id = $wpdb->insert_id;
				
				foreach($process_products_array as $key => $value) {
					$part_insert_query =  "INSERT INTO `{$computer_repair_items_meta}` VALUES(NULL, %s, %s, %s)";
		
					$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
						/* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
						$wpdb->prepare($part_insert_query, $order_item_id, $key, $value)
					);
				}
			}//Parts Processed nicely
		endif;
		
		if(isset($_POST["wc_service_id"])):
		//Get Services and save to database first.
		for($i = 0; $i < count($_POST["wc_service_id"]); $i++) {
			$wc_service_id			= ( isset( $_POST['wc_service_id'][$i] ) ) ? sanitize_text_field($_POST["wc_service_id"][$i]) : '';
			// The row's own name (edit dialog / "Other" rows), not the catalog title.
			$wc_service_name 		= ( isset( $_POST['wc_service_name'][$i] ) ) ? sanitize_text_field($_POST["wc_service_name"][$i]) : '';
			if ( '' === $wc_service_name && ! empty( $wc_service_id ) ) {
				$wc_service_name = get_the_title( $wc_service_id );
			}
			$wc_service_code 		= ( isset( $_POST['wc_service_code'][$i] ) ) ? sanitize_text_field($_POST["wc_service_code"][$i]) : '';
			$wc_service_qty 		= ( isset( $_POST['wc_service_qty'][$i] ) ) ? sanitize_text_field($_POST["wc_service_qty"][$i]) : '';
			$wc_service_price 		= ( isset( $_POST['wc_service_price'][$i] ) ) ? sanitize_text_field($_POST["wc_service_price"][$i]) : '';
			$wc_service_device		= ( isset( $_POST['wc_service_device'][$i] ) ) ? sanitize_text_field( $_POST['wc_service_device'][$i] ) : '';

			$wc_service_device_arr = explode( '_', $wc_service_device );
			$wc_service_device = ( isset( $wc_service_device_arr[0] ) ) ? $wc_service_device_arr[0] : '';
			$wc_service_device_serial = ( isset( $wc_service_device_arr[1] ) ) ? $wc_service_device_arr[1] : '';

			$process_service_array = array(
				"wc_service_code"	=> $wc_service_code, 
				"wc_service_id"		=> $wc_service_id, 
				"wc_service_qty"	=> $wc_service_qty, 
				"wc_service_price"	=> $wc_service_price,
				"wc_service_device"	=> $wc_service_device,
				"wc_service_device_serial" => $wc_service_device_serial
			);

			if ( isset( $_POST["wc_service_tax"][$i] ) ) {
				$wc_service_tax = sanitize_text_field( $_POST["wc_service_tax"][$i] );

				$process_service_array["wc_service_tax"] = $wc_service_tax;	
			}

			$insert_query =  "INSERT INTO `{$computer_repair_items}` VALUES(NULL, %s, 'services', %s)";
			$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					/* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
					$wpdb->prepare($insert_query, $wc_service_name, $post_id)
			);
			$order_item_id = $wpdb->insert_id;
			
			foreach($process_service_array as $key => $value) {
				$service_insert_query =  "INSERT INTO `{$computer_repair_items_meta}` VALUES(NULL, %s, %s, %s)";

				$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					/* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
					$wpdb->prepare($service_insert_query, $order_item_id, $key, $value)
				);
			}
		}//Services Processed nicely
		endif;

		if(isset($_POST["wc_extra_name"])):
		//Get Services and save to database first.
		for ( $i = 0; $i < count( $_POST["wc_extra_name"] ); $i++ ) {
			$wc_extra_name 		= ( isset( $_POST['wc_extra_name'][$i] ) ) ? sanitize_text_field($_POST["wc_extra_name"][$i]) : '';
			$wc_extra_code 		= ( isset( $_POST['wc_extra_code'][$i] ) ) ? sanitize_text_field($_POST["wc_extra_code"][$i]) : '';
			$wc_extra_qty 		= ( isset( $_POST['wc_extra_qty'][$i] ) ) ? sanitize_text_field($_POST["wc_extra_qty"][$i]) : '';
			$wc_extra_price 	= ( isset( $_POST['wc_extra_price'][$i] ) ) ? sanitize_text_field($_POST["wc_extra_price"][$i]) : '';
			$wc_extra_device	= ( isset( $_POST['wc_extra_device'][$i] ) ) ? sanitize_text_field( $_POST['wc_extra_device'][$i] ) : '';

			$wc_extra_device_arr = explode( '_', $wc_extra_device );
			$wc_extra_device = ( isset( $wc_extra_device_arr[0] ) ) ? $wc_extra_device_arr[0] : '';
			$wc_extra_device_serial = ( isset( $wc_extra_device_arr[1] ) ) ? $wc_extra_device_arr[1] : '';

			$process_extra_array = array(
				"wc_extra_code"		=> $wc_extra_code, 
				"wc_extra_qty"		=> $wc_extra_qty, 
				"wc_extra_price"	=> $wc_extra_price,
				"wc_extra_name"		=> $wc_extra_name,
				"wc_extra_device"	=> $wc_extra_device,
				"wc_extra_device_serial" => $wc_extra_device_serial
			);

			if ( isset( $_POST["wc_extra_tax"][$i] ) ) {
				$wc_extra_tax = sanitize_text_field( $_POST["wc_extra_tax"][$i] );

				$process_extra_array["wc_extra_tax"] = $wc_extra_tax;	
			}

			$insert_query =  "INSERT INTO `{$computer_repair_items}` VALUES(NULL, %s, 'extras', %s)";
			$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					/* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
					$wpdb->prepare($insert_query, $wc_extra_name, $post_id)
			);
			$order_item_id = $wpdb->insert_id;
			
			foreach ( $process_extra_array as $key => $value ) {
				$extra_insert_query =  "INSERT INTO `{$computer_repair_items_meta}` VALUES(NULL, %s, %s, %s)";

				$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					/* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
					$wpdb->prepare($extra_insert_query, $order_item_id, $key, $value)
				);
			}

		}//Services Processed nicely
		endif;
		global $WCRB_WOO_FUNCTIONS_OBJ;
		
		$WCRB_WOO_FUNCTIONS_OBJ->wc_update_woo_stock_if_enabled( $post_id, $new_job_status );

		if ( ( $old_job_status != $new_job_status ) || empty ( $old_job_status ) ) {
			global $OBJ_SMS_SYSTEM;
			$wc_send_cr_notice 	= get_option( 'wc_job_status_cr_notice' );

			$is_sms_active = get_option( 'wc_rb_sms_active' );
			if ( $is_sms_active == 'YES' ) {
				$OBJ_SMS_SYSTEM->wc_rb_status_send_the_sms( $post_id, $new_job_status );
			}

			if ( function_exists( 'rb_qb_update_invoice_status' ) ) {
				rb_qb_update_invoice_status( $old_job_status, $new_job_status, $post_id );
			}

			if ( $wc_send_cr_notice == 'on' ) {
				$_GET['wc_case_number'] = sanitize_text_field( $_POST['case_number'] );
				
				wc_cr_send_customer_update_email( $post_id );
			}

			//Signature request
			$WCRB_SIGNATURE_WORKFLOW = WCRB_SIGNATURE_WORKFLOW::getInstance();
			$WCRB_SIGNATURE_WORKFLOW->send_signature_request( $new_job_status, $post_id );
		}

		if ( isset( $_POST['technician'] ) ) {
			$WCRB_TIME_MANAGEMENT = WCRB_TIME_MANAGEMENT::getInstance();
			$WCRB_TIME_MANAGEMENT->wcrb_update_job_technicians( $post_id, $_POST['technician'] );
		}

		// First real save: leave the draft state the record was created in.
		wcrb_publish_on_save( $post_id, 'rep_jobs' );
	}
	add_action( 'save_post', 'wc_jobs_features_save_box' );
	//Add filter to show Meta Data in front end of post!

	/*
	 *	Add meta data to table fields post list.. 
	 */
	add_filter('manage_edit-rep_jobs_columns', 'wc_table_list_jobs_type_columns') ;
	function wc_table_list_jobs_type_columns( $columns ) {
		$wc_device_label = ( empty( get_option( 'wc_device_label' ) ) ) ? esc_html__( 'Device', 'computer-repair-shop' ) : get_option( 'wc_device_label' );

		$columns = array(
			'cb' => '<input type="checkbox" />',
			'order_id' 			=> esc_html__( 'ID', 'computer-repair-shop' ),
			'title' 			=> wcrb_get_label( 'casenumber', 'first' ),
			'customers' 		=> esc_html__( 'Customer', 'computer-repair-shop' ),
			'device' 			=> esc_html( $wc_device_label ),
			'assigned_to' 		=> esc_html__( 'Technician', 'computer-repair-shop' ),
			'delivery_date' 	=> esc_html__( 'Dates', 'computer-repair-shop' ),
			'invoice_total' 	=> esc_html__( 'Total', 'computer-repair-shop' ),
			'invoice_balance' 	=> esc_html__( 'Balance', 'computer-repair-shop' ),
			'wc_order_status' 	=> esc_html__( 'Status', 'computer-repair-shop' ),
			'wc_payment_status' => esc_html__( 'Payment', 'computer-repair-shop' ),
			'priority' 			=> esc_html__( 'Priority', 'computer-repair-shop' ),
			'wc_job_actions' 	=> esc_html__( 'Actions', 'computer-repair-shop' )
		);
		return $columns;
	}

	add_action( 'manage_rep_jobs_posts_custom_column', 'wc_table_jobs_list_meta_data', 10, 2 );
	function wc_table_jobs_list_meta_data( $column, $post_id ) {
		global $post, $PAYMENT_STATUS_OBJ;

		$allowedHTML = wc_return_allowed_tags();

		$theGrandTotal  = wc_order_grand_total( $post_id, 'grand_total' );
		$theBalance     = wc_order_grand_total( $post_id, 'balance' );

		$wc_device_id_imei_label = ( empty( get_option( 'wc_device_id_imei_label' ) ) ) ? esc_html__( 'ID/IMEI', 'computer-repair-shop' ) : get_option( 'wc_device_id_imei_label' );

		switch( $column ) {
			case 'order_id' :
				$jobs_manager = WCRB_JOBS_MANAGER::getInstance();
				$job_data 	  = $jobs_manager->get_job_display_data( $post->ID );
				$_job_id  	  = ( ! empty( $job_data['formatted_job_number'] ) ) ? $job_data['formatted_job_number'] : $post->ID;
				$theOrderId = "# ". $_job_id; 
				echo esc_html( $theOrderId );
			break;
			case 'customers' :
				$customer 		= get_post_meta( $post_id, '_customer', true );
				
				if ( ! empty( $customer ) ) {
					$user 			= get_user_by( 'id', $customer );
					$phone_number 	= get_user_meta( $customer, "billing_phone", true );
					$billing_tax 	= get_user_meta( $customer, "billing_tax", true );
					$company 		= get_user_meta( $customer, "billing_company", true );
					
					$first_name		= empty($user->first_name)? "" : $user->first_name;
					$last_name 		= empty($user->last_name)? "" : $user->last_name;
					$theFullName 	= $first_name. ' ' .$last_name;
					$email 			= empty( $user->user_email ) ? "" : $user->user_email;
					echo esc_html( $theFullName );

					if(!empty($phone_number)) {
						echo "<br>".esc_html__("P", "computer-repair-shop").": ".esc_html( $phone_number );
					}
					if ( ! empty( $email ) ) {
						echo "<br>" . esc_html__( "E", "computer-repair-shop").": ".esc_html( $email );	
					}
					if ( ! empty( $company ) ) {
						echo "<br>" . esc_html__( "Company", "computer-repair-shop" ) . ": " . esc_html( $company );	
					}
					if ( ! empty( $billing_tax ) ) {
						echo "<br>" . esc_html__( "Tax ID", "computer-repair-shop" ) . ": " . esc_html( $billing_tax );	
					}
				}	
				do_action( 'wcrb_after_customer_column_data', $post_id );
			break;
			case 'device' :
				$device_post_id	 = get_post_meta( $post_id, '_device_post_id', true );
				$current_devices = get_post_meta( $post_id, '_wc_device_data', true );

				$setup_new_type = ( ! empty ( $device_post_id ) ) ? wc_set_new_device_format( $post_id ) : '';

				if ( ! empty( $current_devices )  && is_array( $current_devices ) ) {
					$counter = 0;
					$content = '';
					foreach( $current_devices as $device_data ) {
						$content .= ( $counter != 0 ) ? '<br>' : '';				
						$device_post_id = ( isset( $device_data['device_post_id'] ) ) ? $device_data['device_post_id'] : '';
						$device_id      = ( isset( $device_data['device_id'] ) ) ? $device_data['device_id'] : '';
		
						$content .= return_device_label( $device_post_id );
						$content .= ( ! empty ( $device_id ) ) ? ' (' . esc_html( $device_id ) . ')' : '';
						$counter++;
					}
					echo wp_kses_post( $content );
				}
			break;
			case 'assigned_to' :
				$WCRB_TIME_MANAGEMENT = WCRB_TIME_MANAGEMENT::getInstance();
				$technician = $WCRB_TIME_MANAGEMENT->return_technician_names( $post_id );

				if ( ! empty( $technician ) ) {
					echo esc_html( $technician );
				}
			break;	
			case 'delivery_date':
				$delivery_date = get_post_meta( $post_id, '_delivery_date', true );
				$current_devices   = get_post_meta( $post_id, '_wc_device_data', true );
                $pickup_date 	   = get_post_meta( $post_id, '_pickup_date', true );

				$date_format = get_option( 'date_format' );

                if ( ! empty( $pickup_date ) ) {
                    $pickup_date = date_i18n( $date_format, strtotime( $pickup_date ) );
                }
                if ( ! empty( $delivery_date ) ) {
					$delivery_date = date_i18n( $date_format, strtotime( $delivery_date ) );
				}
                if ( ! empty( $next_service_date ) ) {
                    $next_service_date = date_i18n( $date_format, strtotime( $next_service_date ) );
                }

				$date_content = ( ! empty( $pickup_date ) ) ? '<strong>'. esc_html__( 'P', 'computer-repair-shop' ) .'</strong>:'. esc_html( $pickup_date ) : '';
                $date_content .= ( ! empty( $delivery_date ) ) ? '<br><strong>'. esc_html__( 'D', 'computer-repair-shop' ) .'</strong>:'. esc_html( $delivery_date ) : '';
                $date_content .= ( ! empty( $next_service_date ) ) ? '<br><strong>'. esc_html__( 'N', 'computer-repair-shop' ) .'</strong>:'. esc_html( $next_service_date ) : '';

				if ( ! empty( $date_content ) ) {
					echo wp_kses( $date_content, $allowedHTML );;
				}
			break;
			case 'invoice_total':
				$thePrice = wc_cr_currency_format( $theGrandTotal );
				echo esc_html( $thePrice );
			break;
			case 'invoice_balance':
				$theClass = ( $theBalance > 0 ) ? 'abovezero' : 'isequalzero';

				$thePrice = '<span class="' . esc_attr( $theClass ) . '">' . wc_cr_currency_format( $theBalance ) . '</span>';
				echo wp_kses( $thePrice, $allowedHTML );
			break;
			case 'wc_order_status' :
				$wc_order_status = get_post_meta( $post_id, '_wc_order_status', true );

				$order_statuses = '<select name="wc_update_order_status" style="max-width:100%;" class="update_status" data-post="'.$post_id.'">';

				if ( empty( $wc_order_status ) ) {
					$wc_order_status = "neworder";
				}
				$order_statuses .= wc_generate_status_options( $wc_order_status );
				$order_statuses .= '</select>';

				echo wp_kses( $order_statuses, $allowedHTML );
			break;
			case 'wc_payment_status' :
				$wc_payment_status = get_post_meta( $post_id, '_wc_payment_status', true );
				
				$payment_status = $PAYMENT_STATUS_OBJ->wc_generate_payment_status_array( 'all' );

				$wc_payment_status = empty ( $wc_payment_status ) ? "nostatus" : $wc_payment_status;
				
				echo esc_html( isset( $payment_status[ $wc_payment_status ] ) ? $payment_status[ $wc_payment_status ] : $wc_payment_status );
			break;
			case 'wc_job_actions' :
				$actions_output = '<div class="actionswrapperjobs">';
				
				$actions_output .= '<a class="cursorpointer" title="' . esc_html__( 'Take Payment', 'computer-repair-shop' ) . '" data-open="addjoblistpaymentreveal" recordid="' . esc_attr( $post_id ) . '"><span class="dashicons dashicons-money-alt"></span></a>';

				$actions_output .= '<a title="' . esc_html__( 'Print invoice', 'computer-repair-shop' ) . '" target="_blank" href="admin.php?page=wc_computer_repair_print&order_id=' . $post_id . '"><span class="dashicons dashicons-printer"></span></a>';
				$actions_output .= '<a title="' . esc_html__( 'Download pdf', 'computer-repair-shop' ) . '" target="_blank" href="admin.php?page=wc_computer_repair_print&order_id=' . $post_id . '&dl_pdf=yes"><span class="dashicons dashicons-pdf"></span></a>';
				$actions_output .= '<a title="' . esc_html__( 'Email details to customer', 'computer-repair-shop' ) . '" target="_blank" href="admin.php?page=wc_computer_repair_print&order_id=' . $post_id . '&email_customer=yes"><span class="dashicons dashicons-email-alt"></span></a>';
				$actions_output .= '<a class="cursorpointer" title="' . esc_html__( 'Duplicate job', 'computer-repair-shop' ) . '" data-open="wcrbduplicatejob" recordid="' . esc_attr( $post_id ) . '"><span class="dashicons dashicons-tickets-alt"></span></a>';
				$actions_output .= '<a title="' . esc_html__( 'View or Edit', 'computer-repair-shop' ) . '" href="' . get_edit_post_link( $post_id ) . '" target="_blank"/><span class="dashicons dashicons-edit-page"></span></a>';
				$actions_output .= '</div>';

				echo wp_kses( $actions_output, $allowedHTML );
			break;
			case 'priority':
				$priority_label = wcrb_job_priority_options( 'select_no_label', $post_id, 'normal' );

				echo wp_kses( $priority_label, $allowedHTML );
			break;
			//Break for everything else to show default things.
			default :
				break;
		}
	}


	if ( ! function_exists( "wc_extend_jobs_admin_search" ) ) :
		function wc_extend_jobs_admin_search( $query ) {
			// Extend search for document post type
			$post_type = 'rep_jobs';
			$estimate_type = 'rep_estimates';
			// Custom fields to search for
			$custom_fields = array(
				"_order_id",
				"_wcrb_job_id",
				"_customer_label",
				"_wc_order_status_label",
				"_wc_payment_status_label",
				"_device_id",
				"_wc_device_data"
			);
		
			if( ! is_admin() )
				return;

			if ( $query->query_vars['post_type'] != $post_type && $query->query_vars['post_type'] != $estimate_type )
				return;

			// ===== NEW: Technician Access Filtering =====
			$current_user = wp_get_current_user();
			$user_roles = (array) $current_user->roles;
			
			// If user is technician or customer, apply access restrictions
			$apply_access_filter = false;
			$access_meta_query = array();
			
			// Technicians see only assigned jobs
			if ( in_array( 'technician', $user_roles ) ) {
				$apply_access_filter = true;
				$user_id = $current_user->ID;
				
				$access_meta_query = array(
					'relation' => 'OR',
					array(
						'key' => '_technician',
						'value' => $user_id,
						'compare' => '=',
						'type' => 'NUMERIC',
					),
					array(
						'key' => '_technician',
						'value' => '"' . $user_id . '"',
						'compare' => 'LIKE',
						'type' => 'CHAR',
					)
				);
			}
			// Customers see only their own jobs
			elseif ( in_array( 'customer', $user_roles ) ) {
				$apply_access_filter = true;
				$user_id = $current_user->ID;
				
				$access_meta_query = array(
					array(
						'key' => '_customer',
						'value' => $user_id,
						'compare' => '=',
						'type' => 'NUMERIC',
					)
				);
			}
			// Administrators and managers see all jobs - no filter needed
			// ===== END NEW =====

			$search_term = $query->query_vars['s'];

			// Check if search term is numeric (could be an ID) - handle formatted job IDs with leading zeros
			$is_numeric_search = is_numeric( $search_term );
			$clean_search_term = $is_numeric_search ? intval( $search_term ) : $search_term;

			// Set to empty, otherwise it won't find anything
			$query->query_vars['s'] = '';

			$query->set('_meta_or_title', $search_term);

			if ( $search_term != '' ) {
				$meta_query = array( 'relation' => 'OR' );

				foreach( $custom_fields as $custom_field ) {
					// For _wcrb_job_id field, also search with cleaned numeric value
					if ( $custom_field === '_wcrb_job_id' && $is_numeric_search ) {
						array_push( $meta_query, array(
							'key' => $custom_field,
							'value' => $clean_search_term, // Search with cleaned number (306)
							'compare' => '='
						));
						array_push( $meta_query, array(
							'key' => $custom_field,
							'value' => $search_term, // Also search with original input (0306)
							'compare' => 'LIKE'
						));
					} else {
						array_push( $meta_query, array(
							'key' => $custom_field,
							'value' => $search_term,
							'compare' => 'LIKE'
						));
					}
				}
				
				// ===== MODIFIED: Combine search and access meta queries =====
				if ( $apply_access_filter ) {
					$combined_meta_query = array(
						'relation' => 'AND',
						$access_meta_query,
						array(
							'relation' => 'OR',
							$meta_query
						)
					);
					$query->set( 'meta_query', $combined_meta_query );
				} else {
					$query->set( 'meta_query', $meta_query );
				}
			} else {
				// ===== NEW: If no search term, still apply access filter =====
				if ( $apply_access_filter ) {
					$query->set( 'meta_query', $access_meta_query );
				}
			}
		}
		add_action( 'pre_get_posts', 'wc_extend_jobs_admin_search', 6 );

		add_action( 'pre_get_posts', function( $q ) {
			if( $title = $q->get( '_meta_or_title' ) ) {
				add_filter( 'get_meta_sql', function( $sql ) use ( $title ) {
					global $wpdb;

					// Only run once:
					static $nr = 0; 
					if( 0 != $nr++ ) return $sql;

					// Check if search is numeric (ID search) - handle formatted job IDs
					$is_numeric = is_numeric( $title );
					$clean_title = $is_numeric ? intval( $title ) : $title;
					
					// Modified WHERE
					if ( $is_numeric ) {
						// For numeric searches, include post ID matching with cleaned number
						$sql['where'] = sprintf(
							" AND ( %s OR %s OR {$wpdb->posts}.ID = %d ) ",
							$wpdb->prepare( "{$wpdb->posts}.post_title like %s", '%' . $wpdb->esc_like( $title ) . '%' ),
							mb_substr( $sql['where'], 5, mb_strlen( $sql['where'] ) ),
							$clean_title // Use cleaned number for post ID search
						);
					} else {
						// Original behavior for text searches
						$sql['where'] = sprintf(
							" AND ( %s OR %s ) ",
							$wpdb->prepare( "{$wpdb->posts}.post_title like %s", '%' . $wpdb->esc_like( $title ) . '%' ),
							mb_substr( $sql['where'], 5, mb_strlen( $sql['where'] ) )
						);
					}

					return $sql;
				}, 12, 1);
			}
		}, 12 );
	endif;

	/**
	 * Job Status Filter
	 * @since 3.0
	 * @return void
	 */
	if(!function_exists("wc_filter_jobs_by_status")):
		function wc_filter_jobs_by_status() {
			global $typenow, $PAYMENT_STATUS_OBJ, $wp_query;

			if ( $typenow == 'rep_jobs' || $typenow == 'rep_estimates' ) { // Your custom post type slug
				
				if ( $typenow == 'rep_jobs' ) :
				$current_status = '';
				if( isset( $_GET['wc_job_status'] ) ) {
					$current_status = sanitize_text_field( $_GET['wc_job_status'] ); // Check if option has been selected
				} ?>
				<select name="wc_job_status" id="wc_job_status">
					<option value="all" <?php selected( 'all', $current_status); ?>><?php echo esc_html__( 'Job Status (All)', 'computer-repair-shop' ); ?></option>
				<?php
					$allowed_html = wc_return_allowed_tags();
					$optionsGenerated = wc_generate_status_options($current_status);
					echo wp_kses($optionsGenerated, $allowed_html);
				?>
				</select>
				
				<?php 
					endif;

					if ( function_exists( 'wc_store_select_options' ) ) : ?>
				<select name="wc_store" id="wc_store">
					<option value="all"><?php echo esc_html__( 'Store (All)', 'computer-repair-shop' ); ?></option>
					<?php
						$selected_store = '';
						if ( isset( $_GET['wc_store'] ) ) {
							$selected_store = sanitize_text_field( $_GET['wc_store'] );
						}
						echo wp_kses( wc_store_select_options( $selected_store ), $allowed_html );
					?>
				</select>
				<?php endif; ?>
				
				<?php if ( wcrb_use_woo_as_devices() == 'YES' ) {
					$wc_device_label = ( empty( get_option( 'wc_device_label' ) ) ) ? esc_html__( 'Device', 'computer-repair-shop' ) : get_option( 'wc_device_label' );

					$theSearchClass = ( ! empty( get_option('wcrb_special_PR_Search_class') ) ) ? get_option('wcrb_special_PR_Search_class') : 'bc-product-search';

					$contentSel = '<select name="device_post_id" id="rep_devices" 
					data-display_stock="true" 
					data-exclude_type="variable" 
					data-security="' . wp_create_nonce( 'search-products' ) . '" class="' . esc_attr( $theSearchClass ) . ' form-control"><option value="">' . $wc_device_label . ' ...'. '</option></select>';
					$allowed_html = wc_return_allowed_tags();
					echo wp_kses( $contentSel, $allowed_html );
				} else { ?>
				<select id="rep_devices" name="device_post_id">
				<?php
					$device_post_id = (isset($_GET["device_post_id"])) ? sanitize_text_field($_GET["device_post_id"]): "";
					$allowed_html = wc_return_allowed_tags();
					$optionsGenerated = wc_generate_device_options( $device_post_id );
					echo wp_kses($optionsGenerated, $allowed_html);
				?>	
				</select>
				<?php }

				if ( $typenow == 'rep_jobs' ) :
				//Payment Status Processing
				$payment_status = $PAYMENT_STATUS_OBJ->wc_generate_payment_status_array( 'active' );

				$current_payment_status = '';
				if( isset( $_GET['wc_payment_status'] ) ) {
					$current_payment_status = sanitize_text_field( $_GET['wc_payment_status'] ); // Check if option has been selected
				} ?>
				<select name="wc_payment_status" id="wc_payment_status">
					<option value="all" <?php selected( 'all', $current_payment_status); ?>><?php echo esc_html__( 'Payment Status (All)', 'computer-repair-shop' ); ?></option>
				<?php foreach( $payment_status as $key=>$value ) { ?>
					<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $key, $current_payment_status); ?>><?php echo esc_attr( $value ); ?></option>
				<?php } ?>
				</select>	
			<?php
				endif;

				//By Customer
				$current_job_customer = '';
				if( isset( $_GET['job_customer'] ) ) {
					$current_job_customer = sanitize_text_field( $_GET['job_customer'] ); // Check if option has been selected
				} 
				
				$allowed_html = wc_return_allowed_tags();
				$optionsGenerated = wcrb_return_customer_select_options( $current_job_customer, 'job_customer', 'updatenone' );
				echo wp_kses( $optionsGenerated, $allowed_html);

				//By Technician
				$current_job_technician = '';
				if( isset( $_GET['job_technician'] ) ) {
					$current_job_technician = sanitize_text_field( $_GET['job_technician'] ); // Check if option has been selected
				} 
			
				$_techhtml = wcrb_dropdown_users_multiple_roles( array(
					'show_option_all' => esc_html__('Select Technician', 'computer-repair-shop'),
					'name' 		  => 'job_technician',
					'role__in' 	  => array( 'technician', 'store_manager', 'administrator' ),
					'selected' 	  => $current_job_technician,
					'multiple' 	  => false,
					'placeholder' => esc_html__( 'Select Technician', 'computer-repair-shop' ),
					'show_roles'  => true) 
				);
				echo wp_kses( $_techhtml, $allowed_html );
			}
		}
		add_action( 'restrict_manage_posts', 'wc_filter_jobs_by_status' );
	endif;

	/**
	 * Update job status query
	 * @since 3.0
	 * @return void
	 */
	if ( ! function_exists( "wc_filter_jobs_by_status_query" ) ) :
		function wc_filter_jobs_by_status_query( $query ) {
			global $pagenow;
			$type = 'rep_jobs';
			
			if ( isset( $_GET['post_type'] ) && 
			( $query->query["post_type"] == $type || $query->query["post_type"] == 'rep_estimates' ) && 
			( $_GET["post_type"] == $type || $query->query["post_type"] == 'rep_estimates' ) &&
			$pagenow=='edit.php') {

				$queryParamsCounter = 0;
				if (isset( $_GET['wc_job_status']) && $_GET['wc_job_status'] !='all') {
					$wc_job_status = sanitize_text_field( $_GET['wc_job_status'] );
					$queryParamsCounter++;
				}

				if ( isset( $_GET["device_post_id"] ) && ! empty( $_GET["device_post_id"] ) && $_GET["device_post_id"] != 'All' ) {
					$queryParamsCounter++;
					$device_post_id = (int)sanitize_text_field( $_GET['device_post_id'] );
				}

				if (isset( $_GET['wc_payment_status'] ) && $_GET['wc_payment_status'] != 'all') {
					$queryParamsCounter++;
					$wc_payment_status = sanitize_text_field( $_GET['wc_payment_status'] );
				}

				if (isset( $_GET['wc_store'] ) && $_GET['wc_store'] !='all') {
					$queryParamsCounter++;
					$wc_store = (int)sanitize_text_field( $_GET['wc_store'] );
				}

				if (isset( $_GET['job_customer'] ) && $_GET['job_customer'] !='0' && ! empty( $_GET['job_customer'] ) ) {
					$queryParamsCounter++;
					$wc_job_customer = (int)sanitize_text_field( $_GET['job_customer'] );
				}

				if (isset( $_GET['job_technician'] ) && $_GET['job_technician'] != '0' ) {
					$queryParamsCounter++;
					$wc_job_technician = (int)sanitize_text_field( $_GET['job_technician'] );
				}

				$meta_query = array();

				if ($queryParamsCounter > 1) {
					$meta_query['relation'] = 'AND';
				}

				if (isset($wc_job_status)) {
					$meta_query[] =	array(
						'key' 		=> '_wc_order_status',
						'value'    	=> $wc_job_status,
						'compare' 	=> '=',
						'type'    	=> 'CHAR',  
					);
				}
				if (isset($wc_store)) {
					$meta_query[] =	array(
						'key' 		=> '_store_id',
						'value'    	=> $wc_store,
						'compare' 	=> '=',
						'type'    	=> 'NUMERIC',  
					);
				}
				if ( isset( $device_post_id ) ) {
					$meta_query[] =	array(
						'key' 		=> '_wc_device_data',
						'value' 	=> sprintf( ':"%s";', $device_post_id ),
						'compare' 	=> 'LIKE',
						'type'    	=> 'CHAR',  
					);
				}
				if (isset($wc_payment_status)) {
					$meta_query[] =	array(
						'key' 		=> '_wc_payment_status',
						'value'    	=> $wc_payment_status,
						'compare' 	=> '=',
						'type'    	=> 'CHAR',  
					);
				}
				if(isset($wc_job_customer)) {
					$meta_query[] =	array(
						'key' 		=> '_customer',
						'value'    	=> $wc_job_customer,
						'compare' 	=> '=',
						'type'    	=> 'NUMERIC',  
					);
				}
				if( isset( $wc_job_technician ) && ! empty( $wc_job_technician ) ) {
					$technician_ids = is_array( $wc_job_technician ) ? $wc_job_technician : array( $wc_job_technician );
					
					// Check if _technician stores arrays or single values
					$meta_query[] = array(
						'relation' => 'OR',
						// For single technician IDs
						array(
							'key' 		=> '_technician',
							'value'    	=> $technician_ids,
							'compare' 	=> 'IN',
							'type'    	=> 'NUMERIC',  
						),
						// For serialized arrays
						array(
							'key' 		=> '_technician',
							'value'    	=> $technician_ids,
							'compare' 	=> 'REGEXP',  // More reliable than LIKE for arrays
							'type'    	=> 'CHAR',  
						)
					);
				}
				$query->set( 'meta_query', $meta_query );
			}
		}
		add_filter( 'parse_query', 'wc_filter_jobs_by_status_query');
	endif;

	function wcrb_render_job_expenses_metabox( $post ) {
		$current_role = wcrb_current_user_role();

        if ( $current_role != 'administrator' && $current_role != 'store_manager' ) {
            return;
        }

		$expense_manager = WC_CR_EXPENSE_MANAGEMENT();
		// Get filters
		$limit          = -1;
		
		$job_id = ( isset( $_GET['post'] ) && ! empty( $_GET['post'] ) ) ? sanitize_text_field( $_GET['post'] ) : '';
		if ( empty( $job_id ) ) {
			return;
		}
		// Get expenses
		$args = array(
			'limit'  => $limit,
			'job_id' => $job_id
		);
		
		$expenses_data  = $expense_manager->get_expenses( $args );
		$expenses       = $expenses_data['expenses'];
		$total_expenses = $expenses_data['total'];

		$content = '';
		add_filter( 'admin_footer', 'wcrb_add_expense_modal_backend' );
		//Request History
		$content .= '<div class="wcRbJob_services_wrap">';
		
		$content .= '<a href="https://youtu.be/P6DJeiANu1s" target="_blank" class="wcrbhelpfulvideo-job" title="Expense module tutorial">';
		$content .= '<img src="'. esc_url( WC_COMPUTER_REPAIR_DIR_URL . '/assets/admin/images/icons/video-help.png' ) .'" />';
		$content .= '</a>';
		
		$content .= '<h3>' . esc_html__( 'Job Expenses', 'computer-repair-shop' );
		$content .= '<a class="button button-primary button-small float-right" 
			data-open="addExpenseModal" 
			aria-haspopup="true" tabindex="0">' . esc_html__( 'Add Expense', 'computer-repair-shop' ) . '</a>';
		$content .= '</h3>';

		$content .= '<div class="request_feedback_message"></div>';

		$content .= '<div class="grid-x grid-margin-x">';
		$content .= '<div class="cell small-12" id="reloadExpensesTable">';
		
		$content .= '<table class="grey-bg wc_table">
						<thead>
							<th class="ps-4">' . esc_html__('ID', 'computer-repair-shop') . '</th>
							<th>' . esc_html__('Date', 'computer-repair-shop') . '</th>
							<th>' . esc_html__('Category', 'computer-repair-shop') . '</th>
							<th>' . esc_html__('Description', 'computer-repair-shop') . '</th>
							<th>' . esc_html__('Amount', 'computer-repair-shop') . '</th>
							<th>' . esc_html__('Tax', 'computer-repair-shop') . '</th>
							<th>' . esc_html__('Total', 'computer-repair-shop') . '</th>
							<th>' . esc_html__('Payment', 'computer-repair-shop') . '</th>
							<th>' . esc_html__('Method', 'computer-repair-shop') . '</th>
							<th>' . esc_html__('Status', 'computer-repair-shop') . '</th>
							<th>' . esc_html__('By', 'computer-repair-shop') . '</th>
							<th>' . esc_html__('Actions', 'computer-repair-shop') . '</th>
						</thead>';
						
		$content .= '<tbody>';

		if ( empty( $expenses ) ) {

			$content .= '<tr>
							<td colspan="11" class="text-center py-4">
								<div class="text-muted">
									<p>' . esc_html__( 'No expenses found', 'computer-repair-shop' ) . '</p>
								</div>
							</td>
						</tr>';

		} else {

			foreach ( $expenses as $expense ) {

				$user_info = get_userdata( $expense->created_by );
				$created_by = $user_info ? trim( $user_info->first_name . ' ' . $user_info->last_name ) : '';

				$payment_status_labels = $expense_manager->get_payment_statuses();
				$status_class = array(
					'paid'    => 'success',
					'pending' => 'warning',
					'partial' => 'info',
					'overdue' => 'danger'
				);

				$content .= '<tr>';

				$content .= '<td class="ps-4"><strong>#' . esc_html( $expense->expense_number ) . '</strong></td>';
				$content .= '<td>' . esc_html( date_i18n( get_option( 'date_format' ), strtotime( $expense->expense_date ) ) ) . '</td>';

				$content .= '<td><span class="badge" style="background-color:' . esc_attr( $expense->color_code ) . '">';
				$content .= esc_html( $expense->category_name ) . '</span></td>';

				$content .= '<td>' . esc_html( wp_trim_words( $expense->description, 30 ) );

				if ( $expense->receipt_number ) {
					$content .= '<br><small class="text-muted">' .
						sprintf( /* translators: %s: receipt number */ esc_html__( 'Receipt: %s', 'computer-repair-shop' ), esc_html( $expense->receipt_number ) ) .
					'</small>';
				}

				if ( $expense->job_id ) {
					$jobs_manager = WCRB_JOBS_MANAGER::getInstance();
					$job_data = $jobs_manager->get_job_display_data( $expense->job_id );
					$job_label = $job_data['formatted_job_number'] ?? $expense->job_id;

					$content .= '<br><small class="text-muted">' .
									sprintf( /* translators: %s: job number */ esc_html__( 'Job ID: %s', 'computer-repair-shop' ), esc_html( $job_label ) ) .
								'</small>';
				}

				$content .= '</td>';

				$content .= '<td><strong>' . wc_cr_currency_format( $expense->amount ) . '</strong></td>';
				$content .= '<td>' . wc_cr_currency_format( $expense->tax_amount ) . '</td>';
				$content .= '<td><input type="hidden" name="expense_for_job[]" value="'. esc_html( $expense->total_amount ) .'" /><strong class="text-primary">' . wc_cr_currency_format( $expense->total_amount ) . '</strong></td>';

				$content .= '<td><span class="badge bg-' . esc_attr( $status_class[ $expense->payment_status ] ?? 'secondary' ) . '">';
				$content .= esc_html( $payment_status_labels[ $expense->payment_status ] ?? $expense->payment_status ) . '</span></td>';

				$content .= '<td>' . esc_html( $expense->payment_method ) . '</td>';

				$content .= '<td><span class="badge bg-' . ( $expense->status === 'active' ? 'success' : 'secondary' ) . '">';
				$content .= esc_html( $expense->status ) . '</span></td>';

				$content .= '<td>' . esc_html( $created_by ) . '</td>';
				$_myaccount_page = get_option('wc_rb_my_account_page_id');
				$theurl = get_permalink( $_myaccount_page );
				$theurl = add_query_arg( array( 'screen' => 'expenses' ), $theurl );

				// Actions
				$content .= '<td>
								<div class="actionswrapperjobs">
									<a title="'. esc_html__( 'Print Appointment', 'computer-repair-shop' ) .'" target="_blank" href="'. esc_url( $theurl ) .'">
										<span class="dashicons dashicons-printer"></span>
									</a>
									<a title="'. esc_html__( 'View Appointment', 'computer-repair-shop' ) .'" target="_blank" href="'. esc_url( $theurl ) .'">
										<span class="dashicons dashicons-visibility"></span>
									</a>
								</div>
							</td>';

				$content .= '</tr>';
			} //Endforeach
		}

		$content .= '</tbody>';
					 
	 	$content .= '</table></div></div></div>';

		$allowedHTML = wc_return_allowed_tags(); 
		echo wp_kses( $content, $allowedHTML );
	}

	function wcrb_add_expense_modal_backend() {
		// Get categories for dropdown
		$expense_manager  = WC_CR_EXPENSE_MANAGEMENT();
	    $categories 	  = $expense_manager->get_categories();
		$payment_methods  = $expense_manager->get_payment_methods();
	    $payment_statuses = $expense_manager->get_payment_statuses();

		$job_id = ( isset( $_GET['post'] ) && ! empty( $_GET['post'] ) ) ? sanitize_text_field( $_GET['post'] ) : '';
		if ( empty( $job_id ) ) {
			return;
		}
		?>
		<!-- Modal for Post Entry /-->
		<div class="small reveal" id="addExpenseModal" data-reveal>
			<h2><?php echo esc_html__( 'Add Expense', 'computer-repair-shop' ); ?></h2>
			<div class="addexpense-form-message"></div>

				<form id="addExpenseForm" method="post">
					<input type="hidden" name="action" value="wcrb_add_expense">
					<input type="hidden" name="job_id" value="<?php echo esc_attr( $job_id ); ?>" />
					<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'wcrb_expense_nonce' ) ); ?>">
					
					<div class="grid-x grid-margin-x">
						<div class="cell medium-6">
							<label for="expense_date" class="form-label">
								<?php esc_html_e('Date *', 'computer-repair-shop'); ?>
							</label>
							<input type="date" class="form-control" id="expense_date" 
									name="expense_date" value="<?php echo esc_attr( wcrb_local_today() ); ?>" required>
						</div>
						<div class="cell medium-6">
							<label for="category_id" class="form-label">
								<?php esc_html_e('Category *', 'computer-repair-shop'); ?>
							</label>
							<select class="form-select" id="category_id" name="category_id" required>
								<option value=""><?php esc_html_e('Select Category', 'computer-repair-shop'); ?></option>
								<?php foreach ($categories as $category): ?>
									<option value="<?php echo esc_attr( $category->category_id ); ?>">
										<?php echo esc_html($category->category_name); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="cell medium-12">
							<label for="description" class="form-label">
								<?php esc_html_e('Description *', 'computer-repair-shop'); ?>
							</label>
							<textarea class="form-control" id="description" name="description" 
										rows="2" required></textarea>
						</div>
						<div class="cell medium-4">
							<label for="amount" class="form-label">
								<?php esc_html_e('Amount *', 'computer-repair-shop'); ?>
							</label>
							<div class="input-group">
								<span class="input-group-text"><?php echo esc_html( return_wc_rb_currency_symbol() ); ?></span>
								<input type="number" class="form-control" id="amount" 
										name="amount" step="0.01" min="0" required>
							</div>
						</div>
						<div class="cell medium-2">
							<label for="payment_method" class="form-label">
								<?php esc_html_e('Payment Method', 'computer-repair-shop'); ?>
							</label>
							<select class="form-select" id="payment_method" name="payment_method">
								<option value=""><?php esc_html_e('Select Method', 'computer-repair-shop'); ?></option>
								<?php foreach ($payment_methods as $key => $label): ?>
									<option value="<?php echo esc_attr($key); ?>">
										<?php echo esc_html($label); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="cell medium-2">
							<label for="payment_status" class="form-label">
								<?php esc_html_e('Payment Status', 'computer-repair-shop'); ?>
							</label>
							<select class="form-select" id="payment_status" name="payment_status">
								<?php foreach ($payment_statuses as $key => $label): ?>
									<option value="<?php echo esc_attr($key); ?>" 
										<?php selected($key, 'paid'); ?>>
										<?php echo esc_html($label); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="cell medium-2">
							<label for="tax_rate" class="form-label">
								<?php esc_html_e('Tax Rate (%)', 'computer-repair-shop'); ?>
							</label>
							<input type="number" class="form-control" id="tax_rate" name="tax_rate"
								   step="0.01" min="0" max="100"
								   placeholder="<?php esc_attr_e( 'Category default', 'computer-repair-shop' ); ?>">
						</div>
						<div class="cell medium-2 align-self-bottom">
							<div class="form-check mt-4">
								<input class="form-check-input" type="checkbox" value="1"
									   id="tax_included" name="tax_included">
								<label class="form-check-label" for="tax_included">
									<?php esc_html_e('Tax included in amount', 'computer-repair-shop'); ?>
								</label>
							</div>
						</div>
						<div class="cell medium-6">
							<label for="receipt_number" class="form-label">
								<?php esc_html_e('Receipt Number', 'computer-repair-shop'); ?>
							</label>
							<input type="text" class="form-control" id="receipt_number" 
									name="receipt_number">
						</div>
						<div class="cell medium-6">
							<label for="expense_type" class="form-label">
								<?php esc_html_e('Expense Type', 'computer-repair-shop'); ?>
							</label>
							<select class="form-select" id="expense_type" name="expense_type">
								<?php 
								$expense_types = $expense_manager->get_expense_types();
								foreach ($expense_types as $key => $label): ?>
									<option value="<?php echo esc_attr($key); ?>">
										<?php echo esc_html($label); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="cell medium-6">
							<button class="button button-primary" type="submit"><?php echo esc_html__( 'Add Expense', 'computer-repair-shop' ); ?></button>
						</div>
					</div>
				</form>
		    <button class="close-button" data-close="" aria-label="Close modal" type="button">
				<span aria-hidden="true">×</span>
			</button>
		</div>
		<?php
	}

	function wcrb_render_job_appointments_metabox( $post ) {
		$current_role = wcrb_current_user_role();

		if ($current_role != 'administrator' && $current_role != 'store_manager' && $current_role != 'technician') {
			return;
		}

		$appointment_manager = WC_CR_APPOINTMENTS_MANAGEMENT();
		$job_id = $post->ID;
		
		// Get appointments for this job
		$args = array(
			'job_id' => $job_id,
			'limit'  => -1,
			'orderby' => 'appointment_datetime',
			'order'   => 'DESC'
		);
		
		$appointments_data 	= $appointment_manager->get_appointments($args);
		$appointments 		= $appointments_data['appointments'];
		$total_appointments = $appointments_data['total'];

		$content = '';
		add_filter('admin_footer', 'wcrb_add_appointment_modal_backend');
		
		// Appointment metabox content
		$content .= '<div class="wcRbJob_appointments_wrap wcRbJob_services_wrap">';
		
		// Helpful video link (optional)
		$content .= '<a href="https://youtu.be/WJbQZ71C_p4" target="_blank" class="wcrbhelpfulvideo-job" title="Appointment module tutorial">';
		$content .= '<img src="'. esc_url(WC_COMPUTER_REPAIR_DIR_URL . '/assets/admin/images/icons/video-help.png') .'" />';
		$content .= '</a>';
		
		// Header with Add Appointment button
		$content .= '<h3>' . esc_html__( 'Appointments', 'computer-repair-shop' );
		$content .= '<a class="button button-primary button-small float-right" data-open="addJobAppointmentModal" aria-haspopup="true" tabindex="0">' . esc_html__( 'Add Appointment', 'computer-repair-shop' ) . '</a>';
		$content .= '</h3>';

		$content .= '<div class="request_feedback_message"></div>';

		$content .= '<div class="grid-x grid-margin-x">';
		$content .= '<div class="cell small-12" id="reloadAppointmentsTable">';

		// Appointments table
		$content .= '<table class="grey-bg wc_table">
						<thead>
							<th class="ps-4">' . esc_html__( 'ID', 'computer-repair-shop' ) . '</th>
							<th>' . esc_html__( 'Date & Time', 'computer-repair-shop' ) . '</th>
							<th>' . esc_html__( 'Customer', 'computer-repair-shop' ) . '</th>
							<th>' . esc_html__( 'Type', 'computer-repair-shop' ) . '</th>
							<th>' . esc_html__( 'Technician', 'computer-repair-shop' ) . '</th>
							<th>' . esc_html__( 'Duration', 'computer-repair-shop' ) . '</th>
							<th>' . esc_html__( 'Status', 'computer-repair-shop' ) . '</th>
							<th>' . esc_html__( 'Created By', 'computer-repair-shop' ) . '</th>
							<th>' . esc_html__( 'Actions', 'computer-repair-shop' ) . '</th>
						</thead>';
		$content .= '<tbody>';

		if ( empty( $appointments ) ) {
			$content .= '<tr>
							<td colspan="9" class="text-center py-4">
								<div class="text-muted">
									<p>' . esc_html__('No appointments found', 'computer-repair-shop') . '</p>
								</div>
							</td>
						</tr>';
		} else {
			$appointment_types = $appointment_manager->get_appointment_types();
			$appointment_statuses = $appointment_manager->get_appointment_statuses();
			$appointment_colors = $appointment_manager->get_appointment_type_colors();
			
			$status_class = array(
				'scheduled'   => 'secondary',
				'confirmed'   => 'primary',
				'in_progress' => 'info',
				'completed'   => 'success',
				'cancelled'   => 'danger',
				'no_show'     => 'warning',
				'rescheduled' => 'warning'
			);

			foreach ( $appointments as $appointment ) {
				// Get created by user info
				$user_info = get_userdata( $appointment->created_by );
				$created_by = $user_info ? trim( $user_info->first_name . ' ' . $user_info->last_name ) : $appointment->created_by_name;
				
				// Get customer info
				$customer_info = get_userdata( $appointment->customer_id );
				$customer_name = $customer_info ? trim( $customer_info->first_name . ' ' . $customer_info->last_name ) : $appointment->customer_name;
				if ( empty( $customer_name ) ) {
					$customer_name = $appointment->customer_name;
				}
				// Get technician info
				$technician_name = $appointment->technician_name ?: __( 'Unassigned', 'computer-repair-shop' );

				$content .= '<tr id="appointment-row-' . $appointment->appointment_id . '">';
				// Appointment Number
				$content .= '<td class="ps-4"><strong>#' . esc_html( $appointment->appointment_number ) . '</strong></td>';
				
				// Date & Time
				$content .= '<td>
								<div class="fw-bold">' . esc_html( date_i18n( get_option('date_format'), strtotime( $appointment->appointment_date ) ) ) . '</div>
								<div class="text-muted small">' . esc_html( $appointment->appointment_time ) . '</div>
							</td>';
				// Customer
				$content .= '<td>
								<div class="fw-bold">' . esc_html( $customer_name ) . '</div>
								<div class="text-muted small">' . esc_html( $appointment->customer_email ) . '</div>
							</td>';
				
				// Appointment Type
				$type_label = $appointment_types[$appointment->appointment_type] ?? $appointment->appointment_type;
				$type_color = $appointment_colors[$appointment->appointment_type] ?? '#6c757d';
				$content .= '<td><span class="badge" style="background-color:' . esc_attr($type_color) . '">';
				$content .= esc_html($type_label) . '</span></td>';
				
				// Technician
				$content .= '<td>' . esc_html($technician_name) . '</td>';
				
				// Duration
				$content .= '<td>' . esc_html( $appointment->duration_minutes ) . ' ' . __('min', 'computer-repair-shop') . '</td>';
				
				// Status
				$status_label = $appointment_statuses[$appointment->status] ?? $appointment->status;
				$content .= '<td><span class="badge bg-' . esc_attr($status_class[$appointment->status] ?? 'secondary') . '">';
				$content .= esc_html($status_label) . '</span></td>';
				
				// Created By
				$content .= '<td>' . esc_html($created_by) . '</td>';
				
				$_myaccount_page = get_option('wc_rb_my_account_page_id');
				$theurl = get_permalink( $_myaccount_page );
				$theurl = add_query_arg( array( 'screen' => 'appointments' ), $theurl );

				// Actions
				$content .= '<td>
								<div class="actionswrapperjobs">
									<a title="'. esc_html__( 'Print Appointment', 'computer-repair-shop' ) .'" target="_blank" href="'. esc_url( $theurl ) .'">
										<span class="dashicons dashicons-printer"></span>
									</a>
									<a title="'. esc_html__( 'View Appointment', 'computer-repair-shop' ) .'" target="_blank" href="'. esc_url( $theurl ) .'">
										<span class="dashicons dashicons-visibility"></span>
									</a>
								</div>
							</td>';

				$content .= '</tr>';
			}
		}

		$content .= '</tbody>';
					
		$content .= '</table></div></div></div>';

		$allowedHTML = wc_return_allowed_tags(); 
		echo wp_kses($content, $allowedHTML);
	}

	function wcrb_add_appointment_modal_backend() {
		global $post;
		
		if ( ! $post || ( $post->post_type !== 'rep_jobs' && $post->post_type !== 'rep_estimates' ) ) {
			return;
		}

		$job_id = $post->ID;
		$appointment_manager = WC_CR_APPOINTMENTS_MANAGEMENT();
		
		// Get appointment types and statuses
		$appointment_types = $appointment_manager->get_appointment_types();
		$appointment_statuses = $appointment_manager->get_appointment_statuses();
		
		// Get customer for this job
		$customer_id = get_post_meta($job_id, '_customer', true);
		$customer_name = '';
		$customer_email = '';
		
		if ($customer_id) {
			$customer = get_user_by('id', $customer_id);
			if ($customer) {
				$first_name = $customer->first_name ?: '';
				$last_name = $customer->last_name ?: '';
				$customer_name = trim($first_name . ' ' . $last_name);
				if (empty($customer_name)) {
					$customer_name = $customer->display_name;
				}
				$customer_email = $customer->user_email;
			}
		}
		?>
		<!-- Modal for Adding Appointment -->
		<div class="small reveal" id="addJobAppointmentModal" data-reveal>
			<h2><?php echo esc_html__('Add Appointment', 'computer-repair-shop'); ?></h2>
			<div class="addappointment-form-message"></div>

			<form id="addJobAppointmentForm" method="post">
				<input type="hidden" name="action" value="wcrb_add_appointment">
				<input type="hidden" name="job_id" value="<?php echo esc_attr($job_id); ?>">
				<input type="hidden" name="customer_id" value="<?php echo esc_attr($customer_id); ?>">
				<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'wcrb_appointment_nonce' ) ); ?>">
				
				<div class="grid-x grid-margin-x">
					<!-- Customer Info (read-only since it's from the job) -->
					<div class="cell medium-6">
						<label class="form-label">
							<?php esc_html_e('Customer', 'computer-repair-shop'); ?>
						</label>
						<div class="callout primary small">
							<strong><?php echo esc_html($customer_name); ?></strong><br>
							<small><?php echo esc_html($customer_email); ?></small>
						</div>
					</div>
					
					<!-- Job Info (read-only) -->
					<div class="cell medium-6">
						<label class="form-label">
							<?php esc_html_e('Job', 'computer-repair-shop'); ?>
						</label>
						<div class="callout secondary small">
							<strong>#<?php echo esc_html($job_id); ?></strong><br>
							<small><?php echo esc_html(get_the_title($job_id)); ?></small>
						</div>
					</div>
					
					<!-- Date -->
					<div class="cell medium-6">
						<label for="job_appointment_date" class="form-label">
							<?php esc_html_e('Date *', 'computer-repair-shop'); ?>
						</label>
						<input type="date" class="form-control" id="job_appointment_date" 
							name="appointment_date" value="<?php echo esc_attr( wcrb_local_today() ); ?>" required>
					</div>
					
					<!-- Time (will be populated via AJAX) -->
					<div class="cell medium-6">
						<label for="job_appointment_time" class="form-label">
							<?php esc_html_e('Time *', 'computer-repair-shop'); ?>
						</label>
						<select class="form-select" id="job_appointment_time" name="appointment_time" required>
							<option value=""><?php esc_html_e('Select Time', 'computer-repair-shop'); ?></option>
							<!-- Time slots will be populated via JavaScript -->
						</select>
					</div>
					
					<!-- Appointment Type -->
					<div class="cell medium-6">
						<label for="job_appointment_type" class="form-label">
							<?php esc_html_e('Appointment Type *', 'computer-repair-shop'); ?>
						</label>
						<select class="form-select" id="job_appointment_type" name="appointment_type" required>
							<option value=""><?php esc_html_e('Select Type', 'computer-repair-shop'); ?></option>
							<?php foreach ($appointment_types as $key => $label): ?>
								<option value="<?php echo esc_attr($key); ?>">
									<?php echo esc_html($label); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>
					
					<!-- Technician Assignment -->
					<div class="cell medium-6">
						<label for="job_technician_id" class="form-label">
							<?php esc_html_e('Technician (Optional)', 'computer-repair-shop'); ?>
						</label>
						<?php
						//$_default_technician = get_option( 'wcrb_default_technician' );
						$tech_options = wcrb_dropdown_users_multiple_roles(array(
							'show_option_all' => esc_html__('Select technician', 'computer-repair-shop'),
							'name' => 'technician_idadd',
							'role__in' => array('technician', 'store_manager', 'administrator'),
							'selected' => '',
							'show_roles' => false,
							'class' => 'form-select'
						));
						echo wp_kses($tech_options, wc_return_allowed_tags());
						?>
					</div>
					
					<!-- Duration -->
					<div class="cell medium-6">
						<label for="job_duration_minutes" class="form-label">
							<?php esc_html_e('Duration (minutes)', 'computer-repair-shop'); ?>
						</label>
						<input type="number" class="form-control" id="job_duration_minutes" 
							name="duration_minutes" value="<?php echo esc_attr($appointment_manager->get_time_slot_duration()); ?>" 
							min="15" max="240" step="15">
					</div>
					
					<!-- Status -->
					<div class="cell medium-6">
						<label for="job_status" class="form-label">
							<?php esc_html_e('Status', 'computer-repair-shop'); ?>
						</label>
						<select class="form-select" id="job_status" name="status">
							<?php foreach ($appointment_statuses as $key => $label): ?>
								<option value="<?php echo esc_attr($key); ?>" 
									<?php selected($key, 'scheduled'); ?>>
									<?php echo esc_html($label); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>
					
					<!-- Location Details (for pickup/onsite) -->
					<div class="cell medium-12" id="job_location_details_section" style="display: none;">
						<label for="job_location_details" class="form-label">
							<?php esc_html_e('Location Details', 'computer-repair-shop'); ?>
						</label>
						<textarea class="form-control" id="job_location_details" name="location_details" 
								rows="2" placeholder="<?php esc_attr_e('Enter address and any specific location instructions...', 'computer-repair-shop'); ?>"></textarea>
					</div>
					
					<!-- Notes -->
					<div class="cell medium-12">
						<label for="job_notes" class="form-label">
							<?php esc_html_e('Notes (Optional)', 'computer-repair-shop'); ?>
						</label>
						<textarea class="form-control" id="job_notes" name="notes" 
								rows="3" placeholder="<?php esc_attr_e('Any additional notes about this appointment...', 'computer-repair-shop'); ?>"></textarea>
					</div>
					
					<!-- Submit Button -->
					<div class="cell medium-12">
						<button class="button button-primary" type="submit">
							<?php echo esc_html__('Add Appointment', 'computer-repair-shop'); ?>
						</button>
						<button class="button secondary" type="button" data-close>
							<?php echo esc_html__('Cancel', 'computer-repair-shop'); ?>
						</button>
					</div>
				</div>
			</form>
			
			<button class="close-button" data-close aria-label="Close modal" type="button">
				<span aria-hidden="true">×</span>
			</button>
		</div>
		
		<script>
		jQuery(document).ready(function($) {
			var ajax_url = '<?php echo esc_js( admin_url( 'admin-ajax.php' ) ); ?>';
			var appointment_nonce = '<?php echo esc_js( wp_create_nonce( 'wcrb_appointment_nonce' ) ); ?>';
			var current_job_id = <?php echo (int) $job_id; ?>;
			
			// Show/hide location details based on appointment type
			$('#job_appointment_type').on('change', function() {
				var type = $(this).val();
				var locationSection = $('#job_location_details_section');
				
				if (type === 'pickup' || type === 'onsite') {
					locationSection.show();
				} else {
					locationSection.hide();
				}
			});
			
			// Load time slots when date changes
			$('#job_appointment_date').on('change', function() {
				var date = $(this).val();
				var technicianId = $('#job_technician_id').val();
				var timeSelect = $('#job_appointment_time');
				
				if (date) {
					loadTimeSlotsForJob(date, technicianId, timeSelect);
				}
			});
			
			// Load time slots when technician changes
			$('#job_technician_id').on('change', function() {
				var date = $('#job_appointment_date').val();
				var technicianId = $(this).val();
				var timeSelect = $('#job_appointment_time');
				
				if (date) {
					loadTimeSlotsForJob(date, technicianId, timeSelect);
				}
			});
			
			// Function to load time slots for job modal
			function loadTimeSlotsForJob(date, technicianId, timeSelect) {
				timeSelect.empty().append('<option value="">Loading time slots...</option>');
				timeSelect.prop('disabled', true);
				
				$.ajax({
					url: ajax_url,
					type: 'POST',
					data: {
						action: 'wcrb_get_available_time_slots',
						nonce: appointment_nonce,
						date: date,
						technician_id: technicianId,
						job_id: current_job_id
					},
					success: function(response) {
						timeSelect.empty();
						
						if (response.success && response.data.time_slots && response.data.time_slots.length > 0) {
							timeSelect.append('<option value="">Select Time</option>');
							
							$.each(response.data.time_slots, function(index, slot) {
								timeSelect.append('<option value="' + slot.display + '">' + slot.display + '</option>');
							});
							
							timeSelect.prop('disabled', false);
						} else {
							timeSelect.append('<option value="">No time slots available</option>');
							var message = response.data && response.data.message ? response.data.message : 'No time slots available for this date';
							showJobMessage(message, 'warning');
						}
					},
					error: function(xhr, status, error) {
						timeSelect.empty().append('<option value="">Error loading time slots</option>');
						showJobMessage('Error loading time slots: ' + error, 'alert');
						console.error('AJAX Error:', xhr.responseText);
					}
				});
			}
			
			// Submit appointment form
			$('#addJobAppointmentForm').on('submit', function(e) {
				e.preventDefault();
				var form = $(this);
				var submitBtn = form.find('button[type="submit"]');
				var originalText = submitBtn.text();
				
				submitBtn.prop('disabled', true).text('Adding...');
				
				$.ajax({
					url: ajax_url,
					type: 'POST',
					data: form.serialize(),
					dataType: 'json',
					success: function(response) {
						if (response.success) {
							showJobMessage(response.data.message, 'success');
							$('#addJobAppointmentModal').foundation('close');
							
							// Reload the appointments table
							setTimeout(function() {
								location.reload();
							}, 1500);
						} else {
							var errorMsg = response.data && response.data.message ? response.data.message : 'An error occurred';
							showJobMessage(errorMsg, 'alert');
						}
					},
					error: function(xhr, status, error) {
						showJobMessage('Server error: ' + error, 'alert');
						console.error('AJAX Error:', xhr.responseText);
					},
					complete: function() {
						submitBtn.prop('disabled', false).text(originalText);
					}
				});
			});
			
			// Show message function
			function showJobMessage(message, type) {
				var alertClass = type === 'success' ? 'success' : 'alert';
				var alertHtml = '<div data-closable class="callout ' + alertClass + '">' +
							'<button class="close-button" aria-label="Dismiss alert" type="button" data-close>' +
							'<span aria-hidden="true">&times;</span>' +
							'</button>' +
							message +
							'</div>';
				
				$('.request_feedback_message').html(alertHtml);
				
				// Auto-remove after 5 seconds
				setTimeout(function() {
					$('.request_feedback_message .callout').fadeOut(400, function() {
						$(this).remove();
					});
				}, 5000);
			}
			
			// Initialize time slots on modal open
			$('#addJobAppointmentModal').on('open.zf.reveal', function() {
				var date = $('#job_appointment_date').val();
				var technicianId = $('#job_technician_id').val();
				var timeSelect = $('#job_appointment_time');
				
				if (date) {
					loadTimeSlotsForJob(date, technicianId, timeSelect);
				}
			});
			
			// Clear form on modal close
			$('#addJobAppointmentModal').on('closed.zf.reveal', function() {
				$('#addJobAppointmentForm')[0].reset();
				$('#job_location_details_section').hide();
			});
		});
		</script>
		<?php
	}