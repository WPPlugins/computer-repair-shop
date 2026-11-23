<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Prevent direct access.
}

//List Services shortcode
	//Used to display Services on a page.
	//Linked to single service pages. 

	if ( ! function_exists( 'wcrb_status_check_by_serial' ) ) :
		function wcrb_status_check_by_serial() {
			$_statuscheck_serial   = get_option( 'wcrb_disable_statuscheck_serial' );
			
			return ( $_statuscheck_serial == 'on' ) ? FALSE : TRUE;
		}
	endif;

	if ( ! function_exists( 'wc_order_status_form' ) ) :
		function wc_order_status_form() { 
			global $WCRB_ESTIMATES_OBJ;

			wcrb_enqueue_assets( 'wc_order_status_form' );

			$content = '';

			if ( isset( $_GET['choice'] ) && ! empty( $_GET['choice'] ) ) {
				$choice 	 = sanitize_text_field( $_GET['choice'] );
				$estimate_id = ( isset( $_GET['estimate_id'] ) ) ? sanitize_text_field( $_GET['estimate_id'] ) : '';
				$case_number = ( isset( $_GET['case_number'] ) ) ? sanitize_text_field( $_GET['case_number'] ) : '';

				if ( 'rejected' === $choice ) {
					// Ask why before the estimate is actually rejected. The form posts
					// back to this same URL (query args are preserved).
					$reason_nonce_ok = isset( $_POST['wcrb_estimate_rejection_reason_nonce'] )
						&& wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wcrb_estimate_rejection_reason_nonce'] ) ), 'wcrb_estimate_rejection_reason' );

					if ( ! $reason_nonce_ok ) {
						$content .= $WCRB_ESTIMATES_OBJ->wcrb_return_estimate_rejection_form( $estimate_id, $case_number );
						$estMsg = '';
					} else {
						$rejection_reason = isset( $_POST['wcrb_rejection_reason'] ) ? sanitize_textarea_field( wp_unslash( $_POST['wcrb_rejection_reason'] ) ) : '';
						$estMsg = $WCRB_ESTIMATES_OBJ->process_estimate_choice(
							$estimate_id,
							$case_number,
							$choice,
							array( 'rejection_reason' => $rejection_reason )
						);
					}
				} else {
					$estMsg = $WCRB_ESTIMATES_OBJ->process_estimate_choice( $estimate_id, $case_number, $choice );
				}

				if ( ! empty( $estMsg ) ) {
					$content .= '<div class="callout success">' . esc_html( $estMsg ) . ' </div>';
				}

				// Approval can require a signature: send the customer straight to it.
				$redirect_url = $WCRB_ESTIMATES_OBJ->get_last_estimate_redirect();

				if ( ! empty( $redirect_url ) ) {
					$content .= '<p class="text-center"><a class="button button-primary primary" href="' . esc_url( $redirect_url ) . '">' . esc_html__( 'Continue to signature', 'computer-repair-shop' ) . '</a></p>';
					$content .= '<script type="text/javascript">window.location.replace(' . wp_json_encode( esc_url_raw( $redirect_url ) ) . ');</script>';
				}
			}
			
			$content .= '<div class="wc_order_status_form">';
			$content .= '<h2>'.esc_html__("Check your job status!", "computer-repair-shop").'</h2>';
			$content .= '<p>'. sprintf( /* translators: %s: case number label from Settings */ esc_html__( "Please enter your %s which you may received in email or from our outlet.", "computer-repair-shop"), wcrb_get_label( 'casenumber', 'none' ) ) .'</p>';
			
			$the_case_id = '';
			if ( isset( $_GET['case_id'] ) && ! empty( $_GET['case_id'] ) ) {
				$the_case_id = sanitize_text_field( $_GET['case_id'] );
				$content .= '<div id="auto_submit_status"></div>';
			}

			$_serial_label = ( empty( get_option( 'wc_device_id_imei_label' ) ) ) ? esc_html__( 'ID/IMEI', 'computer-repair-shop' ) : get_option( 'wc_device_id_imei_label' );
			$_device_label = ( empty( get_option( 'wc_device_label' ) ) ) ? esc_html__( 'Device', 'computer-repair-shop' ) : get_option( 'wc_device_label' );

			$theplaceholder = ( wcrb_status_check_by_serial() ) ? sprintf( esc_html__( "Your %1\$s or %2\$s %3\$s", "computer-repair-shop" ), wcrb_get_label( 'casenumber', 'none' ), $_device_label, $_serial_label ) : sprintf( /* translators: %s: case number label from Settings */ esc_html__( "Your %s", "computer-repair-shop" ), wcrb_get_label( 'casenumber', 'none' ) );
			$theplaceholder .= ' ...';

			$content .= '<form data-async="" method="post">';
			$content .= '<input type="text" required autofocus class="wcrb_capitialize" placeholder="'. esc_html( $theplaceholder ) .'" value="' . esc_html( $the_case_id ) . '" name="wc_case_number" />';
			$content .=  wp_nonce_field( 'wc_computer_repair_nonce', 'wc_job_status_nonce', $echo = false);
			$content .= '<input type="submit" class="button button-primary primary" value="'.esc_html__("Check Now!", "computer-repair-shop").'" />';
			$content .= '</form>';

			$content .= '</div>';
			
			$content .= '<div class="form-message orderstatusholder"></div>';

			return $content;
		}//wc_list_services.
		add_shortcode('wc_order_status_form', 'wc_order_status_form');
	endif;


	if(!function_exists("wc_cmp_rep_check_order_status")):

		function wc_cmp_rep_check_order_status() { 
			/*
			 * Rate limit before anything else: the case number doubles as a bearer
			 * secret, so unlimited guessing must not be possible. The limit is
			 * generous enough for a customer refreshing their own status page.
			 */
			if ( ! wcrb_rate_limit_allow( 'wcrb_status_check', 30, 300 ) ) {
				wp_send_json( array(
					'message' => esc_html__( 'Too many attempts. Please wait a few minutes and try again.', 'computer-repair-shop' ),
					'success' => "YES",
				) );
				wp_die();
			}

			if (!isset( $_POST['wc_job_status_nonce'] ) 
				|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wc_job_status_nonce'] ) ), 'wc_computer_repair_nonce' )) :
					$values['message'] = esc_html__("Something is wrong with your submission!", "computer-repair-shop");
					$values['success'] = "YES";
			else:
				//Register User
				$wcCasaeNumber 	  = isset( $_POST['wc_case_number'] ) ? sanitize_text_field( wp_unslash( $_POST['wc_case_number'] ) ) : '';
				$available_action = do_action( 'wc_rb_before_status_check_result' );

				if ( ! empty( $wcCasaeNumber ) ) {
					/*
					 * Resolve the job in two steps so we know HOW it was found. Only a
					 * case-number match proves the caller holds the job's secret; a
					 * serial match just means they typed a serial that exists.
					 */
					$matched_by   = '';
					$matched_post = 0;

					// 1. The case number is the bearer secret — exact comparison.
					$case_args = array(
						'posts_per_page' => 1,
						'post_type'      => 'rep_jobs',
						'meta_key'       => '_case_number',
						'meta_value'     => $wcCasaeNumber,
					);

					$case_query = new WP_Query( $case_args );

					if ( $case_query->have_posts() ) {
						$matched_by   = 'case_number';
						$matched_post = $case_query->posts[0]->ID;
					} elseif ( wcrb_status_check_by_serial() ) {
						/*
						 * 2. Falls back to the device serial. Compared exactly against the
						 * flat index table — never a regex and never a substring match on
						 * the serialized `_wc_device_data` meta, which also holds the
						 * device passcode. A visitor who enters `.*` simply matches
						 * nothing.
						 */
						$serial_job_ids = wcrb_find_jobs_by_device_serial( $wcCasaeNumber );

						if ( ! empty( $serial_job_ids ) ) {
							$matched_by   = 'serial';
							$matched_post = (int) $serial_job_ids[0];
						}
					}

					wp_reset_postdata();

					if ( $matched_post ) {
						$order_id    = $matched_post;

						// Tells the invoice renderer to withhold PII, the case number
						// and the download link when the job was reached by serial.
						wcrb_status_view_set_limited( 'serial' === $matched_by );

						$post_output = wcrb_return_job_history( $order_id, $matched_by );
						$post_output .= wc_print_order_invoice( $order_id, "status_check" );

						$values['message'] = $available_action . $post_output;
					} else {
						$values['message'] = esc_html__( "We haven't found any job with the given details!", "computer-repair-shop" );
					}
				}
				$values['success'] = "YES";
			endif;
			wp_send_json( $values );
			wp_die();
		}
		add_action( 'wp_ajax_wc_cmp_rep_check_order_status', 'wc_cmp_rep_check_order_status' );
		add_action( 'wp_ajax_nopriv_wc_cmp_rep_check_order_status', 'wc_cmp_rep_check_order_status' );
	endif;

	if ( ! function_exists( 'wcrb_return_job_history' ) ) :
		/**
		 * Job history + the "add a message" box, as shown on the public status page.
		 *
		 * @param int    $order_id   Job post ID.
		 * @param string $matched_by What the visitor typed to reach this job:
		 *                           'case_number' or 'serial'. A serial match only
		 *                           proves they know a serial, not that they own the
		 *                           job, so the message box (and the per-job nonce it
		 *                           would hand out) is withheld.
		 * @return string
		 */
		function wcrb_return_job_history( $order_id, $matched_by = 'case_number' ) {
			if ( empty( $order_id ) ) {
				return;
			}

			$found_by_serial = ( 'serial' === $matched_by );

			$generatedHTML = '<a href="#" class="wcCrJobHistoryHideShowBtn"><span class="text-left">' . esc_html__("Add a message/attach files", "computer-repair-shop") . '</span>';
			$generatedHTML .= '<span class="text-right">' . esc_html__("Job history show/hide", "computer-repair-shop") . '</span>';
			$generatedHTML .= "</a>";

			$generatedHTML .= '<div class="wcCrShowHideHistory">';
			
			if ( ! $found_by_serial ) {
				$generatedHTML .= '<div class="wcrb_post_message_by_customer_status row"><div class="grid-x grid-padding-x"><div class="medium-12 cell">';
				$generatedHTML .= '<h2>' . esc_html__( 'Add a message', 'computer-repair-shop' ) . '</h2>';
				$generatedHTML .= '<form id="wcrb_post_customer_msg" class="needs-validation" method="post">
								<label><textarea name="wcrb_message_on_status" required="" class="form-control login-field" 
								placeholder="' . esc_html__( 'Add a message for technician or owner', 'computer-repair-shop' ) . '"></textarea></label>';

				$generatedHTML .= '<div class="attachmentserror"></div><div class="jobAttachments displayNone" id="jobAttachments"></div>';
				$generatedHTML .= '<label for="reciepetAttachment" class="button button-primary">' . esc_html__( 'Attach Files', 'computer-repair-shop' ) . '</label>
							<input type="file" id="reciepetAttachment" name="reciepetAttachment" data-security="'. esc_attr( wp_create_nonce( 'file_security' ) ) .'" class="show-for-sr">';
			
				// The nonce action is bound to this job so a token minted for one job
				// cannot be replayed against another.
				$generatedHTML .= wp_nonce_field( 'wcrb_customer_msg_post_action_' . $order_id, 'wcrb_customer_msg_post_action_field', true, false );

				$generatedHTML .=	'<input type="hidden" name="order_id" value="' . esc_attr( $order_id ) . '" />';
				$generatedHTML .=	'<input type="hidden" name="wc_case_number" value="' . esc_attr( get_post_meta( $order_id, '_case_number', true ) ) . '" />';
				$generatedHTML .=	'<input type="submit" class="button button-primary primary" value="' . esc_html__( 'Post message', 'computer-repair-shop' ) . '">
					<div class="client_msg_post_reply"></div><!-- AjaX Return /-->
				</form></div></div></div>';
			} else {
				/*
				 * Found by serial only: no per-job nonce, no case number, and nothing
				 * the visitor could use to act as the customer. They are pointed at the
				 * two ways to prove ownership instead.
				 */
				$generatedHTML .= '<div class="wcrb_status_hint callout secondary">'
					. esc_html__( 'You are viewing this job by device serial. To add messages, download the invoice or see full details, log in to your account or check the status using your case number.', 'computer-repair-shop' )
					. '</div>';
			}

			$generatedHTML .= '<ul class="order_notes">';

			$WCRB_JOB_HISTORY_LOGS = WCRB_JOB_HISTORY_LOGS::getInstance();
			$generatedHTML .= $WCRB_JOB_HISTORY_LOGS->wc_list_job_history( $order_id, "public" );
			$generatedHTML .= '</ul></div>';

			return $generatedHTML;
		} 
	endif;

	if ( ! function_exists( 'wcrb_return_job_history_bootstrap' ) ) :
		function wcrb_return_job_history_bootstrap( $order_id, $message_field ) {
			if ( empty( $order_id ) ) {
				return '';
			}
			
			wp_enqueue_style( 'checkstatus-style');

			$message_field = ( $message_field == 'active' ) ? 'active' : '';
			ob_start(); // Use output buffering for cleaner code
			?>
			<!-- Job History Bootstrap Component -->
			<div class="card job-history-card border-0 shadow-sm mb-4 hidden-print">
				
				<!-- Toggle Header -->
				<div class="card-header bg-primary border-bottom-0 p-3" id="jobHistoryHeading">
					<button class="btn btn-link w-100 d-flex justify-content-between align-items-center p-0" 
							type="button" 
							data-bs-toggle="collapse" 
							data-bs-target="#jobHistoryCollapse" 
							aria-expanded="false" 
							aria-controls="jobHistoryCollapse">
						
						<span class="fs-5 fw-semibold text-white">
							<i class="fas fa-history me-2"></i>
							<?php esc_html_e( 'Job History & Messages', 'computer-repair-shop' ); ?>
						</span>
						
						<span class="badge bg-light text-dark">
							<i class="bi bi-chevron-bar-up"></i>
						</span>
					</button>
				</div>

				<!-- Collapsible Content -->
				<div class="collapse show hidden-print orderstatusholder" id="jobHistoryCollapse">
					<div class="card-body p-0">
						
						<!-- Message Form -->
						<div class="message-form-section p-4 bg-light rounded-top">
							<h3 class="h5 mb-3 fw-semibold">
								<i class="fas fa-comment-dots me-2 text-primary"></i>
								<?php esc_html_e( 'Add New Message', 'computer-repair-shop' ); ?>
							</h3>
							
							<form id="wcrb_post_customer_msg" class="needs-validation" method="post" enctype="multipart/form-data">

								<!-- Message Textarea -->
								<div class="mb-3">
									<label for="wcrb_message_on_status" class="form-label fw-medium">
										<?php esc_html_e( 'Your Message', 'computer-repair-shop' ); ?>
									</label>
									<textarea 
										name="wcrb_message_on_status" 
										id="wcrb_message_on_status" 
										class="form-control" 
										rows="4"
										placeholder="<?php esc_attr_e( 'Type your message here...', 'computer-repair-shop' ); ?>"
										required></textarea>
									<div class="form-text">
										<?php esc_html_e( 'This message will be visible to technicians and administrators.', 'computer-repair-shop' ); ?>
									</div>
								</div>
								<div class="attachmentserror"></div>
								<div class="jobAttachments displayNone" id="jobAttachments"></div>

								<!-- File Attachments -->
								<div class="mb-3">
									<div class="attachments-error alert alert-danger d-none" role="alert"></div>
									<div class="file-attachment-preview mb-2" id="fileAttachmentPreview"></div>
								</div>

								<!-- Hidden Fields -->
								<?php wp_nonce_field( 'wcrb_customer_msg_post_action_' . $order_id, 'wcrb_customer_msg_post_action_field' ); ?>
								<input type="hidden" name="order_id" value="<?php echo esc_attr( $order_id ); ?>">
								<input type="hidden" name="wc_case_number" value="<?php echo esc_attr( get_post_meta( $order_id, '_case_number', true ) ); ?>">

								<!-- Submit Button -->
								<div class="d-grid gap-2">
									<label for="reciepetAttachment" class="btn btn-success btn-sm w-100" id="addAttachmentBtn">
											<i class="fas fa-paperclip me-1"></i>
											<?php esc_html_e( 'Add Files', 'computer-repair-shop' ); ?>
										</label>
										<input type="file" reciepetAttachment
											id="reciepetAttachment" 
											name="reciepetAttachment" 
											multiple 
											class="d-none"
											data-security="<?php echo esc_attr( wp_create_nonce( 'file_security' ) ); ?>">
									<button type="submit" class="btn btn-primary btn-sm expanded extended w-100">
										<i class="fas fa-paper-plane me-2"></i>
										<?php esc_html_e( 'Post Message', 'computer-repair-shop' ); ?>
									</button>
								</div>

								<!-- AJAX Response -->
								<div class="client_msg_post_reply mt-3"></div>
							</form>
						</div>

						<!-- Job History Logs -->
						<div class="history-logs-section p-4">
							<h3 class="h5 mb-4 fw-semibold border-bottom pb-2">
								<i class="fas fa-stream me-2 text-primary"></i>
								<?php esc_html_e( 'Job History', 'computer-repair-shop' ); ?>
							</h3>
							
							<div class="timeline">
								<ul>
								<?php
									$WCRB_JOB_HISTORY_LOGS = WCRB_JOB_HISTORY_LOGS::getInstance();
									// wc_list_job_history() returns markup it has already escaped.
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
echo $WCRB_JOB_HISTORY_LOGS->wc_list_job_history( $order_id, 'public' );
								?>
								</ul>
							</div>
						</div>

					</div>
				</div>

			</div>
			<?php
			
			return ob_get_clean();
		}
	endif;

	if ( ! function_exists( 'wcrb_post_customer_message_status' ) ) :
		function wcrb_post_customer_message_status() {
			global $WCRB_EMAILS;

			$values = array();

			// Resolve the target job first: everything below is scoped to it.
			$job_id = ( isset( $_POST['order_id'] ) ) ? absint( $_POST['order_id'] ) : 0;

			/*
			 * A caller may post to a job only if they can prove they belong to it:
			 * either they are logged in as the job's customer, or they know the
			 * job's case number (the same bearer secret the status page asks for).
			 * The nonce is bound to the job so a token minted for another job fails.
			 */
			$nonce_ok = ( $job_id > 0
				&& isset( $_POST['wcrb_customer_msg_post_action_field'] )
				&& wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wcrb_customer_msg_post_action_field'] ) ), 'wcrb_customer_msg_post_action_' . $job_id ) );

			$job_customer = ( $job_id > 0 ) ? (int) get_post_meta( $job_id, '_customer', true ) : 0;
			$owns_job     = ( $job_customer > 0 && is_user_logged_in() && $job_customer === get_current_user_id() );

			$job_case_number = ( $job_id > 0 ) ? (string) get_post_meta( $job_id, '_case_number', true ) : '';
			$given_case      = ( isset( $_POST['wc_case_number'] ) ) ? sanitize_text_field( wp_unslash( $_POST['wc_case_number'] ) ) : '';
			$knows_case      = ( '' !== $job_case_number && '' !== $given_case && hash_equals( $job_case_number, $given_case ) );

			if ( ! $nonce_ok
				|| empty( $_POST['wcrb_message_on_status'] )
				|| ( ! $owns_job && ! $knows_case ) ) :
					// Deliberately generic: never reveal whether this job exists.
					$values['message'] = esc_html__( "Something is wrong with your submission!", "computer-repair-shop" );
			else:
				$customer_id            = get_post_meta( $job_id, "_customer", true );
				$wcrb_message_on_status = sanitize_textarea_field( wp_unslash( $_POST['wcrb_message_on_status'] ) );

				if ( empty( $customer_id ) ) {
					$values['message'] = esc_html__( 'Customer not set for this job', 'computer-repair-shop' );
				} else {
					$WCRB_JOB_HISTORY_LOGS = WCRB_JOB_HISTORY_LOGS::getInstance();
					$attachment_msg        = '';

					if ( isset( $_POST["repairBuddAttachment_file"] ) && ! empty( $_POST["repairBuddAttachment_file"] ) ) {
						$attachments = (array) wp_unslash( $_POST["repairBuddAttachment_file"] );
						$accepted    = array();

						foreach ( $attachments as $attachment ) {
							if ( ! is_string( $attachment ) ) {
								continue;
							}

							$attachment = esc_url_raw( trim( $attachment ) );

							// Only accept files this site's own uploader issued.
							if ( ! function_exists( 'wcrb_is_own_upload_url' ) || ! wcrb_is_own_upload_url( $attachment ) ) {
								continue;
							}

							$accepted[] = $attachment;
							wc_job_extra_items_add(
								array(
									'label'       => esc_html__( 'Attached Receipt', 'computer-repair-shop' ),
									'details'     => $attachment,
									'visibility'  => 'public',
									'type'        => 'file',
									'description' => esc_html__( 'File attachment by customer', 'computer-repair-shop' ),
								),
								$job_id
							);
						}

						if ( ! empty( $accepted ) ) {
							$attachment_msg = '<br><br>' . esc_html__( 'File attachment by customer', 'computer-repair-shop' ) . '<br>';
							foreach ( $accepted as $accepted_url ) {
								$attachment_msg .= '<br>' . esc_html( $accepted_url );
							}
						}
					}

					$wcrb_message_on_status .= $attachment_msg;

					//Let's add msg to db.
					$args = array(
						"job_id" 		=> $job_id,
						"name" 			=> esc_html__( 'Customer posted message: ', 'computer-repair-shop' ),
						"type" 			=> 'public',
						"field" 		=> '_customer_message',
						"change_detail" => $wcrb_message_on_status,
						"user_id"		=> $customer_id
					);
					$WCRB_JOB_HISTORY_LOGS->wc_record_job_history( $args );

					//Now needs to send mail to admin.
					$admin_email = wcrb_admin_email( '' );

					if ( ! empty( $admin_email ) ) {
						$subject = esc_html__( 'Customer posted message: ', 'computer-repair-shop' ) . esc_html__( 'Job ID', 'computer-repair-shop' ) . ' | ' . esc_html( $job_id );
						$wcrb_message_on_status .= $wcrb_message_on_status . '<br><br><br>' . sprintf( /* translators: %s: case number label from Settings */ esc_html__( 'Message posted to %s', 'computer-repair-shop' ), wcrb_get_label( 'casenumber', 'none' ) ) . get_the_title( $job_id );
						$email_body = wp_kses_post( $wcrb_message_on_status );
						$WCRB_EMAILS->send_email( $admin_email, $subject, $email_body, '' );
					}

					// The status link embeds the job's secret case number, so it is
					// never handed back to the caller. The page reloads in place.
					$values['message'] = esc_html__( 'Message posted', 'computer-repair-shop' );
				}
			endif;

			$values['success'] = "YES";
			
			wp_send_json( $values );
			wp_die();
		}
		add_action( 'wp_ajax_wcrb_post_customer_message_status', 'wcrb_post_customer_message_status' );
		add_action( 'wp_ajax_nopriv_wcrb_post_customer_message_status', 'wcrb_post_customer_message_status' );
	endif;