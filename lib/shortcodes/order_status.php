<?php
	//List Services shortcode
	//Used to display Services on a page.
	//Linked to single service pages. 

	function wc_order_status_form() { 
		global $WCRB_ESTIMATES_OBJ;

		wp_enqueue_script("foundation-js");
		wp_enqueue_script("wc-cr-js");
		wp_enqueue_script("select2");

		$content = '';

		if ( isset( $_GET['choice'] ) && ! empty( $_GET['choice'] ) ) {
			$choice 	 = sanitize_text_field( $_GET['choice'] );
			$estimate_id = ( isset( $_GET['estimate_id'] ) ) ? sanitize_text_field( $_GET['estimate_id'] ) : '';
			$case_number = ( isset( $_GET['case_number'] ) ) ? sanitize_text_field( $_GET['case_number'] ) : '';

			$estMsg = $WCRB_ESTIMATES_OBJ->process_estimate_choice( $estimate_id, $case_number, $choice );
			$content .= '<div class="callout success">' . esc_html( $estMsg ) . ' </div>';
		}
		
		$content .= '<div class="wc_order_status_form">';
		$content .= '<h2>'.esc_html__("Check your job status!", "computer-repair-shop").'</h2>';
		$content .= '<p>'.esc_html__("Please enter your case# which you may received in email or from our outlet.", "computer-repair-shop").'</p>';
		
		$the_case_id = '';
		if ( isset( $_GET['case_id'] ) && ! empty( $_GET['case_id'] ) ) {
			$the_case_id = sanitize_text_field( $_GET['case_id'] );
			$content .= '<div id="auto_submit_status"></div>';
		}

		$content .= '<form data-async="" method="post">';
		$content .= '<input type="text" required autofocus placeholder="'.esc_html__("Your Case Number...", "computer-repair-shop").'" value="' . $the_case_id . '" name="wc_case_number" />';
		$content .=  wp_nonce_field( 'wc_computer_repair_nonce', 'wc_job_status_nonce', $echo = false);
		$content .= '<input type="submit" class="button button-primary primary" value="'.esc_html__("Check Now!", "computer-repair-shop").'" />';
		$content .= '</form>';

		$content .= '</div>';
		
		$content .= '<div class="form-message orderstatusholder"></div>';

		return $content;
	}//wc_list_services.
	add_shortcode('wc_order_status_form', 'wc_order_status_form');


	if(!function_exists("wc_cmp_rep_check_order_status")):

		function wc_cmp_rep_check_order_status() { 
			if (!isset( $_POST['wc_job_status_nonce'] ) 
				|| ! wp_verify_nonce( $_POST['wc_job_status_nonce'], 'wc_computer_repair_nonce' )) :
					$values['message'] = esc_html__("Something is wrong with your submission!", "computer-repair-shop");
					$values['success'] = "YES";
			else:
				//Register User
				$wcCasaeNumber 		= sanitize_text_field($_POST["wc_case_number"]);

				$available_action = do_action( 'wc_rb_before_status_check_result' );

				if(!empty($wcCasaeNumber)) {
					$wc_cr_args = array(
						'posts_per_page'   => 1,
						'post_type'        => 'rep_jobs',
						'meta_key'         => '_case_number',
						'meta_value'       => $wcCasaeNumber
					);
					$wc_cr_query = new WP_Query($wc_cr_args);

					if($wc_cr_query->have_posts()): 

						while($wc_cr_query->have_posts()): 
							$wc_cr_query->the_post();

							$order_id = get_the_ID();
							$post_output = "<a href='#' class='wcCrJobHistoryHideShowBtn'>".esc_html__("Job History Show/Hide", "computer-repair-shop")."</a>";

							$post_output .= '<div class="wcCrShowHideHistory"><ul class="order_notes">';
							$post_output .= wc_list_job_history($order_id, "public");
							$post_output .= '</ul></div>';

							$post_output .= wc_print_order_invoice($order_id, "status_check");
						endwhile;

						$values['message'] = $available_action . $post_output;
					else: 
						$values['message'] = esc_html__("We haven't found any job with your given case number!", "computer-repair-shop");
					endif; 	
					wp_reset_postdata();
				}
				$values['success'] = "YES";

			endif;
			
			wp_send_json($values);
			wp_die();
		}
		add_action( 'wp_ajax_wc_cmp_rep_check_order_status', 'wc_cmp_rep_check_order_status' );
		add_action( 'wp_ajax_nopriv_wc_cmp_rep_check_order_status', 'wc_cmp_rep_check_order_status' );
	endif;