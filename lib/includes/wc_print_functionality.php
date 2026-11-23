<?php
defined( 'ABSPATH' ) || exit;
/***
 * Repair Print Functinoality
 * Properly prints the reports
 *
 * @package computer repair shop
 */

function wc_computer_repair_print_functionality( $return = false ) {
	if ( ! current_user_can( 'read' ) ) {
		wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'computer-repair-shop' ) );
	}
	if ( ! is_admin() ) {
		wp_enqueue_script("foundation-js");
		wp_enqueue_script("wc-cr-js");
	}
	$allowedHTML = wc_return_allowed_tags();

	if ( isset( $_GET["order_id"] ) && ! empty( $_GET["order_id"] ) ) {
		$the_order_id = ( isset( $_GET["order_id"] ) ) ? sanitize_text_field( $_GET["order_id"] ) : '';

		if ( isset( $_GET["email_customer"] ) && !empty( $_GET["email_customer"] ) ) {
			// Estimates have their own email (estimate template + approve/reject
			// links). The job-status sender bails on rep_estimates and used to make
			// this screen claim success while sending nothing.
			if ( 'rep_estimates' === get_post_type( $the_order_id ) && ! empty( $GLOBALS['WCRB_ESTIMATES_OBJ'] ) ) {
				$email_result = $GLOBALS['WCRB_ESTIMATES_OBJ']->wcrb_send_estimate_email( $the_order_id );
				$email_notice = $email_result['message'];
			} else {
				$email_sent   = wc_cr_send_customer_update_email( $the_order_id, true );
				$email_notice = $email_sent
					? esc_html__( 'Email have been sent to the customer.', 'computer-repair-shop' )
					: esc_html__( 'Email could not be sent. Please check the mail settings.', 'computer-repair-shop' );
			}
			echo '<h2>' . esc_html( $email_notice ) . '</h2>';
		}

		if ( isset( $_GET["print_type"] ) && $_GET["print_type"] == "repair_order" ) {
			$repair_order_type = get_option( 'repair_order_type' );
			$repair_order_type = ( isset( $_GET["repair_order_type"] ) ) ? sanitize_text_field( $_GET["repair_order_type"] ) : $repair_order_type;

			if ( $repair_order_type == 'invoice_type' ) {
				//Download the work order as a PDF (streams and exits).
				if ( isset( $_GET['dl_pdf'] ) && $_GET['dl_pdf'] == 'yes' ) {
					$WCRB_PDF_MAKER = WCRB_PDF_MAKER::getInstance();
					$WCRB_PDF_MAKER->generate_repair_estimate_invoice( $the_order_id, '', 'work_order' );
				}

				$generatedHTML 	= wcrb_print_large_work_order( $the_order_id, 'print' );
				echo wp_kses( $generatedHTML, $allowedHTML );
			} else {
				//Repair Order to print.
				$generatedHTML 	= wc_print_repair_order( $the_order_id );
				echo wp_kses( $generatedHTML, $allowedHTML );
			}
		} elseif( isset( $_GET['print_type'] ) && $_GET['print_type'] == 'repair_ticket' ) {
			//Repair Order to print.
			$WCRB_REPAIR_TICKET_OBJ = WCRB_REPAIR_TICKET::getInstance();
			$generatedHTML 	= $WCRB_REPAIR_TICKET_OBJ->print_repair_ticket( $the_order_id );
			echo wp_kses( $generatedHTML, $allowedHTML );
		} elseif ( isset( $_GET["print_type"] ) && $_GET["print_type"] == "repair_label" ) {
			//Repair label to print.
			$generatedHTML 	= wc_print_repair_label( $the_order_id );
			echo wp_kses( $generatedHTML, $allowedHTML );
		} elseif ( isset( $_GET['evaluation_report'] ) && ! empty( $_GET['evaluation_report'] ) ) { 
			//Evaluation report to print.
			$generatedHTML 	= ( $_GET['evaluation_report'] == 'print' ) ? wc_print_evaluation_report( $the_order_id, true ) : wc_print_evaluation_report( $the_order_id, false );
			echo wp_kses( $generatedHTML, $allowedHTML );
		} elseif ( isset( $_GET['print_size'] ) && $_GET['print_size'] == 'thermal_invoice' ) {
			//Thermal Invoice to print.
			$generatedHTML 	= wc_print_thermal_invoice( $the_order_id, 'print' );
			echo wp_kses( $generatedHTML, $allowedHTML );
		} else {
			//Let's call or Print our order Invoice Here.
			$generatedHTML 	= wc_print_order_invoice( $the_order_id, 'print' );
			if ( isset( $_GET['dl_pdf'] ) && $_GET['dl_pdf'] == 'yes' ) {
				$WCRB_PDF_MAKER = WCRB_PDF_MAKER::getInstance();
				$WCRB_PDF_MAKER->generate_repair_estimate_invoice( $the_order_id, '' );
			}
			if ( $return == TRUE ) {
				return wp_kses( $generatedHTML, $allowedHTML );
			} else {
				echo wp_kses( $generatedHTML, $allowedHTML );
			}
		}
	}

	if ( isset( $_GET['payment_id'] ) && ! empty( $_GET['payment_id'] ) ) {
		$_payment_id = sanitize_text_field( $_GET['payment_id'] );
		
		if ( isset( $_GET["print_reciept"] ) && $_GET["print_reciept"] == "reciept_print" ) {
			//Repair Order to print.
			if ( isset( $_REQUEST['reciept_security_p'] ) && ! empty( $_REQUEST['reciept_security_p'] ) && wp_verify_nonce( sanitize_text_field( $_REQUEST['reciept_security_p'] ), 'reciept_security' ) ) {
				global $PAYMENT_STATUS_OBJ;
				$generatedHTML 	= $PAYMENT_STATUS_OBJ->print_reciept( $_payment_id );
				
				if ( isset( $_GET['email'] ) && $_GET['email'] == 'reciept_email' ) {
					
					if ( isset( $_GET['job_id'] ) && ! empty( $_GET['job_id'] ) ) {
						$job_id = sanitize_text_field( $_GET['job_id'] );

						$customer_id = get_post_meta( $job_id, '_customer', true );
						if ( empty( $customer_id ) ) {
							$message = esc_html__( "Something is wrong with your submission!", "computer-repair-shop" ) . 'ER4';	
						} else {
							$user       = get_user_by( 'id', $customer_id );
							$user_email =  !empty( $user ) ? $user->user_email : '';

							if ( ! empty( $user_email ) ) {
								$subject = esc_html__( 'Thank you for your payment', 'computer-repair-shop' );
								$emailBody = wp_kses( $generatedHTML, $allowedHTML );

								global $WCRB_EMAILS;
								$WCRB_EMAILS->send_email( $user_email, $subject, $emailBody, '' );

								$message = esc_html__( 'Email sent', 'computer-repair-shop' );
							} else {
								$message = esc_html__( "Something is wrong with your submission!", "computer-repair-shop" ) . 'ER5';		
							}
						}
					} else {
						$message = esc_html__( "Something is wrong with your submission!", "computer-repair-shop" ) . 'ER2';
					}
				
					echo wp_kses( $generatedHTML, $allowedHTML ) . '<h2>' . esc_html( $message ) . '</h2>';
				} else {
					echo wp_kses( $generatedHTML, $allowedHTML ) . '<div style="max-width:800px;margin:auto;padding:15px;"><button id="btnPrint" class="hidden-print button button-primary wcrb_ml-5">Print</button></div>';
				}
			} else {
				echo esc_html__( "Something is wrong with your submission!", "computer-repair-shop" ) . 'ER1';
			}
		}
	}

	/**
	 * Reports of different types
	 */
	if ( isset( $_GET["print_reports"] ) && ! empty( $_GET["print_reports"] ) ) {
		//Daily Sales Summary
		if(isset($_GET["report_type"]) && $_GET["report_type"] == "daily_sales_summary") {
			if(!isset($_GET["start_date"]) && !isset($_GET["end_date"])) {
				print_report_criteria_select_form("date_range", "selected_today");
			} else {
				$argus = array_map( 'sanitize_text_field', $_GET );
				if ( ! wc_rs_license_state() ) :
					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wcrb_pro_required_notice() returns escaped markup.
					echo wcrb_pro_required_notice();
				else :
					wc_generate_sale_report( $argus );
				endif;
			}
		}
		//Jobs by Technicians
		if ( isset( $_GET["report_type"] ) && $_GET["report_type"] == "jobs_by_technician" ) {
			$REPORTS_TECHNICIANS = new REPORT_TECHNICIANS;
			if ( ! isset( $_GET["start_date"] ) && ! isset( $_GET["end_date"] ) ) {
				$REPORTS_TECHNICIANS->generate_form_output_jobs_by_technician( "date_range", "selected_today" );
			} else {
				$argus = array_map( 'sanitize_text_field', $_GET );
				if ( ! wc_rs_license_state() ) :
					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wcrb_pro_required_notice() returns escaped markup.
					echo wcrb_pro_required_notice();
				else :
					$REPORTS_TECHNICIANS->wc_generate_technician_report( $argus );
				endif;
			}
		}
		//technicians_summary
		if ( isset( $_GET["report_type"] ) && $_GET["report_type"] == "technicians_summary" ) {
			$REPORTS_TECHNICIANS = new REPORT_TECHNICIANS;
			if ( ! isset( $_GET["start_date"] ) && ! isset( $_GET["end_date"] ) ) {
				$REPORTS_TECHNICIANS->generate_form_output_jobs_by_technician( "technicians_summary", "selected_today" );
			} else {
				$argus = array_map( 'sanitize_text_field', $_GET );
				if ( ! wc_rs_license_state() ) :
					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wcrb_pro_required_notice() returns escaped markup.
					echo wcrb_pro_required_notice();
				else :
					$REPORTS_TECHNICIANS->wc_generate_technicians_summary( $argus );
				endif;
			}
		}
		//Jobs by Technicians
		if ( isset( $_GET["report_type"] ) && $_GET["report_type"] == "jobs_by_customer" ) {
			$REPORTS_CUSTOMERS = new REPORT_CUSTOMERS;
			if ( ! isset( $_GET["start_date"] ) && ! isset( $_GET["end_date"] ) ) {
				$REPORTS_CUSTOMERS->generate_form_output_jobs_by_customer( "date_range", "selected_today" );
			} else {
				$argus = array_map( 'sanitize_text_field', $_GET );
				if ( ! wc_rs_license_state() ) :
					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wcrb_pro_required_notice() returns escaped markup.
					echo wcrb_pro_required_notice();
				else :
					$REPORTS_CUSTOMERS->wc_generate_customer_report( $argus );
				endif;
			}
		}
		//customers_summary
		if ( isset( $_GET["report_type"] ) && $_GET["report_type"] == "customers_summary" ) {
			$REPORTS_CUSTOMERS = new REPORT_CUSTOMERS;
			if ( ! isset( $_GET["start_date"] ) && ! isset( $_GET["end_date"] ) ) {
				$REPORTS_CUSTOMERS->generate_form_output_jobs_by_customer( "customers_summary", "selected_today" );
			} else {
				$argus = array_map( 'sanitize_text_field', $_GET );
				if ( ! wc_rs_license_state() ) :
					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wcrb_pro_required_notice() returns escaped markup.
					echo wcrb_pro_required_notice();
				else :
					$REPORTS_CUSTOMERS->wc_generate_customers_summary( $argus );
				endif;
			}
		}
	}
}

/**
 * Print evaluation report for a job (uses invoice header/footer).
 *
 * @param int $job_id The job ID.
 * @return string HTML output.
 */
function wc_print_evaluation_report( $job_id, $_printing = true ) {
    if ( empty( $job_id ) ) {
        return '<p>' . esc_html__( 'Invalid job ID.', 'computer-repair-shop' ) . '</p>';
    }

    // Get job details
    $case_number = get_post_meta( $job_id, '_case_number', true );
    $customer_id = get_post_meta( $job_id, '_customer', true );
    $customer_name = '';
    $user_email = '';
    if ( $customer_id ) {
        $user = get_user_by( 'id', $customer_id );
        if ( $user ) {
            $first_name = $user->first_name ?: '';
            $last_name  = $user->last_name ?: '';
            $customer_name = trim( $first_name . ' ' . $last_name );
            if ( empty( $customer_name ) ) {
                $customer_name = $user->display_name;
            }
            $user_email = $user->user_email;
        }
    }

    // Get devices
    $devices = get_post_meta( $job_id, '_wc_device_data', true );
    if ( ! is_array( $devices ) || empty( $devices ) ) {
        return '<p>' . esc_html__( 'No devices found for this job.', 'computer-repair-shop' ) . '</p>';
    }

    // Get evaluation items (dynamic)
    global $WCRB_MANAGE_DEVICES;
    if ( is_object( $WCRB_MANAGE_DEVICES ) && method_exists( $WCRB_MANAGE_DEVICES, 'evaluation_items' ) ) {
        $eval_items = $WCRB_MANAGE_DEVICES->evaluation_items();
    } else {
        $eval_items = array(
            'power'        => __( 'Power', 'computer-repair-shop' ),
            'display'      => __( 'Display / Indicators', 'computer-repair-shop' ),
            'controls'     => __( 'Controls & Inputs', 'computer-repair-shop' ),
            'connectivity' => __( 'Connectivity', 'computer-repair-shop' ),
            'audio'        => __( 'Audio', 'computer-repair-shop' ),
            'battery'      => __( 'Battery', 'computer-repair-shop' ),
            'condition'    => __( 'Physical Condition', 'computer-repair-shop' ),
            'diagnostics'  => __( 'Diagnostics & Testing', 'computer-repair-shop' ),
        );
    }

    $status_options = $WCRB_MANAGE_DEVICES->wcrb_get_evaluation_status_options();

    // Build the header exactly like the invoice
    $jobs_manager = WCRB_JOBS_MANAGER::getInstance();
    $job_data = $jobs_manager->get_job_display_data( $job_id );
    $_job_id = ( ! empty( $job_data['formatted_job_number'] ) ) ? $job_data['formatted_job_number'] : $job_id;

    $pickup_date = get_post_meta( $job_id, '_pickup_date', true );
    $pickup_date = ( ! empty( $pickup_date ) ) ? $pickup_date : get_the_date( '', $job_id );
    $date_format = get_option( 'date_format' );
    $pickup_date = date_i18n( $date_format, strtotime( $pickup_date ) );

    $content = '<div id="invoice-box" class="invoice-box">
    <table cellpadding="0" cellspacing="0">
        <tr class="top">
            <td colspan="2">
                <table>
                    <tr>
                        <td class="title">';
    $content .= wc_rb_return_logo_url_with_img( "company_logo" );
    $content .= '</td>
                        <td class="invoice_headers">
                            <h2 class="wcrb_invoice_label">' . esc_html__( 'Evaluation Report', 'computer-repair-shop' ) . '</h2>
                            <strong>' . esc_html__( 'Order', 'computer-repair-shop' ) . ' #:</strong> ' . esc_attr( $_job_id ) . '<br>
                            <strong>' . wcrb_get_label( 'casenumber', 'first' ) . ' :</strong> ' . get_post_meta( $job_id, "_case_number", true ) . '<br>
                            <strong>' . esc_html__( 'Date', 'computer-repair-shop' ) . ':</strong> ' . $pickup_date . '<br>
                            <strong>' . esc_html__( 'Payment status', 'computer-repair-shop' ) . ' :</strong> ' . get_post_meta( $job_id, "_wc_payment_status_label", true ) . '<br>
                            <strong>' . esc_html__( 'Order status', 'computer-repair-shop' ) . ' :</strong> ' . get_post_meta( $job_id, "_wc_order_status_label", true ) . '
                        </td>
                    </tr>
                </table>
            </td>
        </tr>

        <tr class="information">
            <td colspan="2">
                <table class="invoice_headers">
                    <tr>
                        <td>';
                            $wc_rb_business_name 	= get_option( 'wc_rb_business_name' );
                            $wc_rb_business_phone 	= get_option( 'wc_rb_business_phone' );
                            $wc_rb_business_address = get_option( 'wc_rb_business_address' );
                            $wc_rb_business_name 	= ( empty( $wc_rb_business_name ) ) ? get_bloginfo( 'name' ) : $wc_rb_business_name;
                            $computer_repair_email 	= wcrb_admin_email( '' );

                            $_store_id = get_post_meta( $job_id, '_store_id', true );
                            if ( ! empty( $_store_id ) ) {
                                $store_address = get_post_meta( $_store_id, '_store_address', true );
                                $store_email   = get_post_meta( $_store_id, '_store_email', true );
                                $wc_rb_business_address = ( ! empty( $store_address ) ) ? $store_address : $wc_rb_business_address;
                                $computer_repair_email = ( ! empty( $store_email ) ) ? $store_email : $computer_repair_email;
                            }

                            $content .= '<div class="company_info large_invoice">';
                            $content .= '<div class="address-side">
                                         <h2>' . esc_html( wp_unslash( $wc_rb_business_name ) ) . '</h2>';
                            $content .= ( ! empty( get_bloginfo( 'description' ) ) ) ? get_bloginfo( 'description' ) . '<br>' : '';
                            $content .= '<p>';
                            $content .= $wc_rb_business_address;
                            $content .= ( ! empty( $computer_repair_email ) ) ? '<br><strong>' . esc_html__( 'Email', 'computer-repair-shop' ) . '</strong>: ' . $computer_repair_email : '';
                            $content .= ( ! empty( $wc_rb_business_phone ) ) ? '<br><strong>' . esc_html__( 'Phone', 'computer-repair-shop' ) . '</strong>: ' . $wc_rb_business_phone : '';
                            $content .= '</p></div>';
                            $content .= '</div>';
                        $content .= '</td>
                        <td>';
                            $customer_phone = get_user_meta( $customer_id, 'billing_phone', true );
                            $customer_address = get_user_meta( $customer_id, 'billing_address_1', true );
                            $customer_city = get_user_meta( $customer_id, 'billing_city', true );
                            $customer_zip = get_user_meta( $customer_id, 'billing_postcode', true );
                            $state = get_user_meta( $customer_id, 'billing_state', true );
                            $country = get_user_meta( $customer_id, 'billing_country', true );
                            $customer_company = get_user_meta( $customer_id, 'billing_company', true );
                            $billing_tax = get_user_meta( $customer_id, 'billing_tax', true );

                            $content .= ( ! empty( $customer_company ) ) ? '<strong>' . esc_html__( 'Company', 'computer-repair-shop' ) . ' : </strong>' . esc_html( $customer_company ) . '<br>' : '';
                            $content .= ( ! empty( $billing_tax ) ) ? '<strong>' . esc_html__( 'Tax ID', 'computer-repair-shop' ) . ' : </strong>' . esc_html( $billing_tax ) . '<br>' : '';
                            $content .= ( ! empty( $customer_name ) ) ? $customer_name : '';

                            if ( ! empty( $customer_zip ) || ! empty( $customer_city ) || ! empty( $customer_address ) ) {
                                $content .= "<br><strong>" . esc_html__( "Address", "computer-repair-shop" ) . " :</strong> ";
                                $content .= ! empty( $customer_address ) ? esc_html( $customer_address ) . ", " : " ";
                                $content .= ! empty( $customer_city ) ? "<br>" . esc_html( $customer_city ) . ", " : " ";
                                $content .= ! empty( $customer_zip ) ? esc_html( $customer_zip ) . ", " : " ";
                                $content .= ! empty( $state ) ? esc_html( $state ) . ", " : " ";
                                $content .= ! empty( $country ) ? esc_html( $country ) : " ";
                            }
                            if ( ! empty( $customer_phone ) ) {
                                $content .= "<br><strong>" . esc_html__( "Phone", "computer-repair-shop" ) . " :</strong> " . esc_html( $customer_phone );
                            }
                            if ( ! empty( $user_email ) ) {
                                $content .= "<br><strong>" . esc_html__( "Email", "computer-repair-shop" ) . " :</strong> " . esc_html( $user_email );
                            }
                        $content .= '</td>
                    </tr>
                </table>
            </td>
        </tr></table>';

    // Start device evaluation section
    $content .= '<table><tr><td>';
	if ( ! wc_rs_license_state() ) :
		$content .= wcrb_pro_required_notice();
	else :
		foreach ( $devices as $device ) {
			$device_post_id = isset( $device['device_post_id'] ) ? $device['device_post_id'] : 0;
			$device_name = return_device_label( $device_post_id );
			$device_serial = isset( $device['device_id'] ) ? $device['device_id'] : '';
			$device_identifier = ! empty( $device_serial ) ? $device_post_id . '_' . $device_serial : $device_post_id;

			$pre_data  = get_post_meta( $job_id, '_pre_repair_eval_' . $device_identifier, true );
			$post_data = get_post_meta( $job_id, '_post_repair_eval_' . $device_identifier, true );
			if ( ! is_array( $pre_data ) )  $pre_data  = array();
			if ( ! is_array( $post_data ) ) $post_data = array();

			$content .= '<div class="device-evaluation-block" style="margin-bottom: 20px; border: 1px solid #ddd; border-radius: 5px; padding: 10px;">';
			$content .= '<h3 style="margin-top: 0;">' . esc_html( $device_name ) . ( ! empty( $device_serial ) ? ' (' . esc_html( $device_serial ) . ')' : '' ) . '</h3>';

			// Pre-Repair table
			$content .= '<table><tr>';
			
			$content .= '<td>';
			$content .= '<h4>🔧 ' . esc_html__( 'Pre-Repair Evaluation', 'computer-repair-shop' ) . '</h4>';
			$content .= '<table class="eval-table" style="width:100%; border-collapse:collapse; margin-bottom:15px;">';
			$content .= '<thead><tr><th style="border:1px solid #ddd; padding:8px;">' . esc_html__( 'Item', 'computer-repair-shop' ) . '</th><th style="border:1px solid #ddd; padding:8px;">' . esc_html__( 'Status', 'computer-repair-shop' ) . '</th></tr></thead><tbody>';
			foreach ( $eval_items as $key => $label ) {
				$value = ( isset( $pre_data[ $key ] ) && ! empty( $pre_data[ $key ] ) ) ? $pre_data[ $key ] : '';
				$status_label = ( isset( $status_options[ $value ] ) && ! empty( $value ) ) ? $status_options[ $value ] : '—';
				$content .= '<tr><td style="border:1px solid #ddd; padding:8px;">' . esc_html( $label ) . '</td><td style="border:1px solid #ddd; padding:8px;">' . esc_html( $status_label ) . '</td></tr>';
			}
			$content .= '</tbody></table>';
			$content .= '</td>';
			
			$content .= '<td>';
			// Post-Repair table
			$content .= '<h4>✅ ' . esc_html__( 'Post-Repair Evaluation', 'computer-repair-shop' ) . '</h4>';
			$content .= '<table class="eval-table" style="width:100%; border-collapse:collapse;">';
			$content .= '<thead><tr><th style="border:1px solid #ddd; padding:8px;">' . esc_html__( 'Item', 'computer-repair-shop' ) . '</th><th style="border:1px solid #ddd; padding:8px;">' . esc_html__( 'Status', 'computer-repair-shop' ) . '</th></tr></thead><tbody>';
			foreach ( $eval_items as $key => $label ) {
				$value = ( isset( $post_data[ $key ] ) && ! empty( $post_data[ $key ] ) ) ? $post_data[ $key ] : '';
				$status_label = ( isset( $status_options[ $value ] ) && ! empty( $value ) ) ? $status_options[ $value ] : '—';
				$content .= '<tr><td style="border:1px solid #ddd; padding:8px;">' . esc_html( $label ) . '</td><td style="border:1px solid #ddd; padding:8px;">' . esc_html( $status_label ) . '</td></tr>';
			}
			$content .= '</tbody></table>';
			$content .= '</td>';

			$content .= '</tr></table>';

			$content .= '</div>';
		}
	endif;
    $content .= '</td></tr>';

    // Footer (same as invoice)
    $content .= '<tr><td><p class="text-center signatureblock">';
    $content .= ( ! empty( get_option( 'wc_rb_io_thanks_msg' ) ) ) ? wp_unslash( get_option( 'wc_rb_io_thanks_msg' ) ) : esc_html__( 'Thanks for your business!', 'computer-repair-shop' );
    $content .= '</p></td></tr>';

    $content .= '</table>';

	// Add print/PDF buttons if needed (but for email we exclude them)
    if ( $_printing ) {
        $content .= '<button id="btnPrint" class="hidden-print button btn btn-primary button-primary" onclick="window.print();">' . esc_html__( 'Print', 'computer-repair-shop' ) . '</button>';
        $dl_link = admin_url( 'admin.php?page=wc_computer_repair_print&order_id=' . $job_id . '&dl_pdf=yes&evaluation_report=1' );
        $content .= '<a href="' . esc_url( $dl_link ) . '" class="hidden-print button button-primary" target="_blank">' . esc_html__( 'Download PDF', 'computer-repair-shop' ) . '</a>';
    }

	$content .= '</div>';

	if ( ! $_printing ) {
		global $WCRB_EMAILS;
		$to = $user_email;
		
		if ( empty( $user_email ) ) {
			return '<p>' . esc_html__( 'No email found for the customer. Cannot send evaluation report.', 'computer-repair-shop' ) . '</p>';
		} else {
			$subject = esc_html__( 'Evaluation Report', 'computer-repair-shop' );
			$body = '<div class="repair_box">' . wc_add_outlook_styles( $content ) . '</div>';

			$WCRB_EMAILS->send_email( $to, $subject, $body, '' );

			//Record Job History
			$arguments = array(
				'job_id'        => $job_id,
				'name'          => esc_html__( 'Evaluation Report', 'computer-repair-shop' ),
				'type'          => 'public',
				'field'         => '_evaluation_update_email',
				'change_detail' => sprintf(
					/* translators: %s: recipient email address */ esc_html__( 'Email sent to %s', 'computer-repair-shop' ),
					sanitize_email( $user_email ) // Added email sanitization
				)
			);
			
			$wc_job_history_logs = WCRB_JOB_HISTORY_LOGS::getInstance();
			$wc_job_history_logs->wc_record_job_history( $arguments );

			return '<p>' . esc_html__( 'Evaluation report emailed to customer.', 'computer-repair-shop' ) . '</p>';
		}
	}

    return $content;
}