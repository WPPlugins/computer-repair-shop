<?php
defined( 'ABSPATH' ) || exit;

/**
 * One "Label: value" line for a printed document.
 *
 * In an RTL locale a bare `Label : value` string is a single bidi run, so the
 * colon and any Latin value (`B_x1791658261`, `+34123123123`) reorder around
 * each other — the printed invoice showed `0361 :# سفارش` and
 * `34123123123+ :`. Isolating the label and the value with <bdi> lets each keep
 * its own direction while the layout stays RTL.
 *
 * @param string $label        Already-translated label (paragraph or plain text).
 * @param string $value        Raw value; escaped here.
 * @param bool   $label_is_html Whether $label already contains safe HTML.
 * @return string
 */
if ( ! function_exists( 'wcrb_print_label_value' ) ) :
	function wcrb_print_label_value( $label, $value, $label_is_html = false ) {
		$label_html = $label_is_html ? wp_kses_post( $label ) : esc_html( $label );

		/*
		 * Two boxes instead of one text run. With `display:flex` the label (and its
		 * colon) and the value become separate flex items, so the browser cannot
		 * reorder them across the colon the way it did with a single bidi line —
		 * the cause of `0361 :# سفارش`. LTR documents render identically to before.
		 */
		return '<span class="wcrb-lv">'
			. '<span class="wcrb-lv-label">' . $label_html . ':</span>'
			. '<span class="wcrb-lv-value" dir="auto">' . esc_html( (string) $value ) . '</span>'
			. '</span>';
	}
endif;

if ( ! function_exists( 'wc_print_order_invoice' ) ) :
    /***
     * Repair Order Functionality
     * Function Returns repair Order
     *
     * Takes Order ID as an Argument.
     * @package computer repair shop
     */
    function wc_print_order_invoice( $order_id, $post_type ) {
        global $PAYMENT_STATUS_OBJ, $WCRB_MANAGE_DEVICES;

        if ( empty( $order_id ) ) {
            return;
        }

        $my_account_page = ( isset( $_GET['my_account'] ) && $_GET['my_account'] == 'yes' ) ? 'YES' : 'NO';

        /*
         * A status lookup that matched on the device serial (rather than the case
         * number) has not proven ownership, so this invoice must not disclose the
         * customer's personal details, the case number or the download link.
         */
        $wcrb_limited_view = ( 'status_check' === $post_type && function_exists( 'wcrb_status_view_is_limited' ) && wcrb_status_view_is_limited() );

        // "Print by <Device>" — device group key this invoice is limited to ('' = all).
        $print_device = ( isset( $_GET['print_device'] ) ) ? sanitize_text_field( wp_unslash( $_GET['print_device'] ) ) : '';

        /*
         * Invoice layout override: `invoice_by_device=yes|no`, used by the
         * "Print by <Device>" / "Print by Items" buttons so the layout can be
         * switched for a single request WITHOUT touching the shop-wide
         * wb_rb_invoice_type setting. Anything else (absent) follows that setting.
         */
        $invoice_layout  = ( isset( $_GET['invoice_by_device'] ) ) ? sanitize_text_field( wp_unslash( $_GET['invoice_by_device'] ) ) : '';
        $force_by_items  = ( 'no' === $invoice_layout );
        $force_by_device = ( 'yes' === $invoice_layout );

        $by_device_mode = false; // resolved below, once the shop setting is known.

        $system_currency = return_wc_rb_currency_symbol();
        $wc_use_taxes    = get_option( 'wc_use_taxes' );
        //Let's do magic.
        $customer_id     = get_post_meta( $order_id, '_customer', true );
        $user            = get_user_by( 'id', $customer_id );
        $user_email      =  !empty( $user ) ? $user->user_email : '';
        
        $wc_device_label         = ( empty( get_option( 'wc_device_label' ) ) ) ? esc_html__( 'Device', 'computer-repair-shop' ) : get_option( 'wc_device_label' );
        $wc_device_id_imei_label = ( empty( get_option( 'wc_device_id_imei_label' ) ) ) ? esc_html__( 'ID/IMEI', 'computer-repair-shop' ) : get_option( 'wc_device_id_imei_label' );

        $content = '<div id="invoice-box" class="invoice-box">
        <table cellpadding="0" cellspacing="0">
            <tr class="top">
                <td colspan="2">
                    <table>
                        <tr>
                            <td class="title">';
        $content .= wc_rb_return_logo_url_with_img("company_logo");

        $pickup_date = get_post_meta( $order_id, '_pickup_date', true );
        $pickup_date = ( ! empty( $pickup_date ) ) ? $pickup_date : get_the_date( '', $order_id );
        $date_format = get_option( 'date_format' );
		$pickup_date = date_i18n( $date_format, strtotime( $pickup_date ) );

        $postType = get_post_type( $order_id ) ;
        $invoice_html = '';
        if ( $postType != 'rep_estimates' ) {
            $wc_status_slug = get_post_meta( $order_id, '_wc_order_status', true );
            $invoce_label = wc_return_status_invoice_label( $wc_status_slug );
            $invoce_label = ( empty( $invoce_label ) ) ? 'Invoice' : $invoce_label; 
            $invoice_html = '<h2 class="wcrb_invoice_label">' . esc_html( $invoce_label ) . '</h2>';
        }

        $jobs_manager = WCRB_JOBS_MANAGER::getInstance();
		$job_data 	  = $jobs_manager->get_job_display_data( $order_id );
		$_job_id  	  = ( ! empty( $job_data['formatted_job_number'] ) ) ? $job_data['formatted_job_number'] : $order_id;

        $content .= '</td>
                            <td class="invoice_headers">
                                '. $invoice_html .'
                                ' . wcrb_print_label_value( esc_html__( 'Order', 'computer-repair-shop' ) . ' #', $_job_id ) . '<br>
                                ' . wcrb_print_label_value( wcrb_get_label( 'casenumber', 'first' ), $wcrb_limited_view ? wcrb_mask_case_number( get_post_meta( $order_id, '_case_number', true ) ) : get_post_meta( $order_id, '_case_number', true ) ) . '<br>
                                ' . wcrb_print_dates_invoice( $order_id ) . '
                                ' . wcrb_print_label_value( esc_html__( 'Payment status', 'computer-repair-shop' ), get_post_meta( $order_id, '_wc_payment_status_label', true ) ) . '<br>
                                ' . wcrb_print_label_value( esc_html__( 'Order status', 'computer-repair-shop' ), get_post_meta( $order_id, '_wc_order_status_label', true ) ) . '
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
                                $content .= "<div class='address-side'>
                                             <h2>". esc_html( wp_unslash( $wc_rb_business_name ) ) ."</h2>";
                                $content .= ( ! empty( get_bloginfo( 'description' ) ) ) ? get_bloginfo( 'description' ) . '<br>' : '';
                                $content .= "<p>";
                                $content .= esc_html( $wc_rb_business_address );
                                $content .= (!empty($computer_repair_email)) ? "<br>" . wcrb_print_label_value( esc_html__( 'Email', 'computer-repair-shop' ), $computer_repair_email ) : "";
                                $content .= (!empty($wc_rb_business_phone)) ? "<br>" . wcrb_print_label_value( esc_html__( 'Phone', 'computer-repair-shop' ), $wc_rb_business_phone ) : "";
                                $content .= "</p></div>";
                                $content .= '</div>';
                $content .= '</td>
                            <td>';
                                $customerLabel      = get_post_meta( $order_id, "_customer_label", true );

                                $customer_phone  	= wcrb_get_customer_phone( $customer_id );
                                $customer_address 	= get_user_meta( $customer_id, 'billing_address_1', true);
                                $customer_city 		= get_user_meta( $customer_id, 'billing_city', true);
                                $customer_zip		= get_user_meta( $customer_id, 'billing_postcode', true);
                                $state		        = get_user_meta( $customer_id, 'billing_state', true);
                                $country		    = get_user_meta( $customer_id, 'billing_country', true);
                                $customer_company	= get_user_meta( $customer_id, 'billing_company', true);
                                $billing_tax	    = get_user_meta( $customer_id, 'billing_tax', true);
                                
                                $content .= ( ! empty( $customer_company ) ) ? wcrb_print_label_value( esc_html__( 'Company', 'computer-repair-shop' ), $customer_company ) . '<br>' : '';
                                $content .= ( ! empty( $billing_tax ) ) ? wcrb_print_label_value( esc_html__( 'Tax ID', 'computer-repair-shop' ), $billing_tax ) . '<br>' : '';

                                /*
                                 * Serial-only lookups get no personal details: the visitor
                                 * has shown they know a serial, not that they own the job.
                                 */
                                if ( $wcrb_limited_view ) {
                                    $content .= esc_html__( 'Details are hidden. Log in or check by case number to see them.', 'computer-repair-shop' );
                                } else {
                                $content .= ( ! empty( $customerLabel ) ) ? $customerLabel : '';


                                if ( ! empty( $customer_zip ) || ! empty( $customer_city ) || ! empty( $customer_address ) ) {
                                    /*
                                     * Build the address as parts and join them, instead of appending
                                     * ", " after each piece. Appending left a dangling comma that bidi
                                     * pushed to the *start* of the line in RTL (`،G 929 Central ...`).
                                     */
                                    $address_parts = array();
                                    if ( ! empty( $customer_address ) ) { $address_parts[] = $customer_address; }
                                    if ( ! empty( $customer_city ) )    { $address_parts[] = $customer_city; }
                                    if ( ! empty( $customer_zip ) )     { $address_parts[] = $customer_zip; }
                                    if ( ! empty( $state ) )            { $address_parts[] = $state; }
                                    if ( ! empty( $country ) )          { $address_parts[] = $country; }

                                    $content .= '<br>' . wcrb_print_label_value( esc_html__( 'Address', 'computer-repair-shop' ), implode( ', ', $address_parts ) );
                                }
                                if ( ! empty( $customer_phone )) {
                                    $content .= '<br>' . wcrb_print_label_value( esc_html__( 'Phone', 'computer-repair-shop' ), $customer_phone );
                                }
                                if ( ! empty( $user_email ) ) {
                                    $content .= '<br>' . wcrb_print_label_value( esc_html__( 'Email', 'computer-repair-shop' ), $user_email );
                                }
                                } // end $wcrb_limited_view
                        $content .= '
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>';	

            if ( ( isset( $post_type ) && $post_type == 'status_check' ) || ( isset( $post_type ) && $post_type == 'pdf' ) || ( isset( $post_type ) && $post_type == 'email' ) || $my_account_page == 'YES' ) {
                $wc_job_extra_items = get_post_meta( $order_id, 'wc_job_extra_items', true );
                $wc_job_extra_items = wcrb_safe_unserialize( $wc_job_extra_items );

                //Get File option
                $counter = 0;
                if ( is_array( $wc_job_extra_items ) && ! empty( $wc_job_extra_items ) ) {
                    $content .= '<tr class="heading estimate">
                                    <td colspan="2">' . esc_html__( 'Other Fields & Attachments', 'computer-repair-shop' ) . '</td>
                                </tr><tr><td colspan="2"><table class="mb-twenty"><thead><tr class="heading special_head">';
                    $content .= '<td class="width-hundred">' . esc_html__( 'Date Time', 'computer-repair-shop' ) . '</td>';
                    $content .= '<td>' . esc_html__( 'Label', 'computer-repair-shop' ) . '</td>';
                    $content .= '<td>' . esc_html__( 'Description', 'computer-repair-shop' ) . '</td>';
                    $content .= '<td>' . esc_html__( 'Detail', 'computer-repair-shop' ) . '</td>';
                    $content .= '</tr></thead><tbody>'; 
                    
                    foreach( $wc_job_extra_items as $wc_job_extra_item ) {
                        $dateTime   = ( isset( $wc_job_extra_item['date'] ) ) ? $wc_job_extra_item['date'] : '';
                        $label      = ( isset( $wc_job_extra_item['label'] ) ) ? $wc_job_extra_item['label'] : '';
                        $detail     = ( isset( $wc_job_extra_item['detail'] ) ) ? $wc_job_extra_item['detail'] : '';
                        $type       = ( isset( $wc_job_extra_item['type'] ) ) ? $wc_job_extra_item['type'] : '';
                        $visibility = ( isset( $wc_job_extra_item['visibility'] ) && $wc_job_extra_item['visibility'] == 'public' ) ? 'Customer' : 'Staff';
                        $description = ( isset( $wc_job_extra_item['description'] ) ) ? $wc_job_extra_item['description'] : '';
            
                        if ( $visibility == 'Customer' ) :
                            $date_format = get_option( 'date_format' );
                            $dateTime    = date_i18n( $date_format, strtotime( $dateTime ) );
                
                            $content .= '<tr class="item-row">';
                            $content .= '<td class="deleteextrafield">' . esc_html( $dateTime ) . '</td>';
                            $content .= '<td>' . esc_html( $label ) . '</td>';
                            if ( $type == 'file' ) {
                                $detail = '<a href="' . esc_url( $detail ) . '" target="_blank">' . esc_html__( 'Attachment', 'computer-repair-shop' ) . '</a>';
                            }
                            $content .= '<td>' . esc_html( $description ) . '</td>';
                            $content .= '<td class="textleft">' . esc_html( $detail ) . '</td>';
                            $content .= '</tr>';
                
                            $counter++;
                        endif;
                    }
                    $content .= '</tbody></table></td></tr>';
                }
            }

            /*$device_id 	        = get_post_meta( $order_id, '_device_id', true );
            $device_post_number = get_post_meta( $order_id, '_device_post_id', true );

            if(!empty($device_post_number)):
                $content .= "<br><strong>" .  . " </strong>".return_device_label($device_post_number);
            endif;

            if(!empty($device_id)):
                $content .= "<br><strong>" . $wc_device_id_imei_label . " </strong>".esc_html($device_id);
            endif; */

            $postType = get_post_type( $order_id ) ;

            if ( $postType == 'rep_estimates' ) {
                $wc_order_status = get_post_meta( $order_id, '_wc_estimate_status', true );

                if ( $wc_order_status == 'approved' ) {
                    $label = ' - ' . esc_html__( 'Approved', 'computer-repair-shop' );
                } elseif ( $wc_order_status == 'rejected' ) {
                    $label = ' - ' . esc_html__( 'Rejected', 'computer-repair-shop' );
                } else {
                    $label = '';
                }

                $content .= '<tr class="heading estimate">
                                <td colspan="2">' . esc_html__( 'ESTIMATE', 'computer-repair-shop' ) . $label . '</td>
                            </tr>';

                // The customer's rejection reason sits directly under the status
                // so it is the first thing staff see on a rejected estimate.
                if ( 'rejected' === $wc_order_status ) {
                    $rejection_reason = get_post_meta( $order_id, '_wc_estimate_rejection_reason', true );

                    if ( ! empty( $rejection_reason ) ) {
                        $content .= '<tr class="details wcrb_estimate_rejection_reason">
                                        <td colspan="2">
                                            <strong>' . esc_html__( 'Rejection reason', 'computer-repair-shop' ) . ':</strong><br>
                                            ' . nl2br( esc_html( $rejection_reason ) ) . '
                                        </td>
                                    </tr>';
                    }
                }
            }

            $wc_case_detail = get_post_meta( $order_id, '_case_detail', true );
            $wc_case_detail = wpautop( $wc_case_detail );

            if ( ! empty( $wc_case_detail ) ) :
                $content .= '<tr class="heading">
                    <td colspan="2">
                        ' . esc_html__( 'Order Details', 'computer-repair-shop' ) . '
                    </td>
                </tr>
                
                <tr class="details wcrb_job_details">
                    <td colspan="2">
                        ' . wp_kses_post( $wc_case_detail ) . '
                    </td>
                </tr>';
            endif;

        $content .= '</table>';

        $current_devices = get_post_meta( $order_id, '_wc_device_data', true );

        if ( ! empty( $current_devices )  && is_array( $current_devices ) ) {
            $wc_pin_code_show_inv = get_option( 'wc_pin_code_show_inv' );

            /*
             * The device passcode is never shown on a serial-only status lookup.
             * It is the value an attacker would most want out of this page.
             */
            if ( $wcrb_limited_view ) {
                $wc_pin_code_show_inv = 'off';
            }

            $content .= '<table class="mb-twenty">';
            
            $content .= '<tr class="heading special_head">';
            $content .= '<td>' . $wc_device_label . '</td>';
            $content .= '<td>' . $wc_device_id_imei_label . '</td>';
            $wc_note_label 	  = ( empty( get_option( 'wc_note_label' ) ) ) ? esc_html__( 'Note', 'computer-repair-shop' ) : get_option( 'wc_note_label' );

            if ( $wc_pin_code_show_inv == 'on' ) {
                $wc_pin_code_label = ( empty( get_option( 'wc_pin_code_label' ) ) ) ? esc_html__( 'Pin Code/Password', 'computer-repair-shop' ) : get_option( 'wc_pin_code_label' );
                $content .= '<td>' . esc_html( $wc_pin_code_label ) . '</td>';
            }
            $content .= '<td>' . esc_html( $wc_note_label ) . '</td>';

            $content .= $WCRB_MANAGE_DEVICES->return_extra_devices_fields( 'heads', 'YES', 'YES' );
            $content .= '</tr>';

            foreach( $current_devices as $device_data ) {
                $deive_note     = ( isset( $device_data['device_note'] ) ) ? $device_data['device_note'] : '';
                $device_post_id = ( isset( $device_data['device_post_id'] ) ) ? $device_data['device_post_id'] : '';
                $device_id      = ( isset( $device_data['device_id'] ) ) ? $device_data['device_id'] : '';

                /*
                 * Prefer the name saved when the job was written, so a renamed or
                 * deleted device does not rewrite this job's history (and a deleted one
                 * no longer renders as a blank cell). Falls back to the live device.
                 */
                $device_name_html = return_device_label( $device_post_id );

                if ( function_exists( 'wcrb_job_device_snapshot_by_serial' ) ) {
                    $wcrb_saved = wcrb_job_device_snapshot_by_serial( $order_id, $device_id );

                    if ( ! empty( $wcrb_saved['device_label'] ) ) {
                        $device_name_html = $wcrb_saved['device_label'];
                    }
                }

                $content .= '<tr class="item-row">';
                $content .= '<td>' . esc_html( $device_name_html ) . '</td>';
                $content .= '<td>' . esc_html( $device_id ) . '</td>';
                
                if ( $wc_pin_code_show_inv == 'on' ) {
                    $device_login = ( isset( $device_data['device_login'] ) ) ? $device_data['device_login'] : '';
                    $content .= '<td>' . esc_html( $device_login ) . '</td>';
                }
                $content .= '<td class="text-left">' . $deive_note . '</td>';

                $body_arr = $WCRB_MANAGE_DEVICES->return_extra_devices_fields( 'body', 'YES', 'YES' );

                if ( is_array( $body_arr ) ) {
                    foreach( $body_arr as $body_item ) {
                        $content .= '<td>';
                        $item_data = ( isset( $device_data[$body_item] ) ) ? $device_data[$body_item] : '';
                        $content .= esc_html( $item_data );
                        $content .= '</td>';
                    }
                }
                $content .= '</tr>';
            }
            $content .= '</table>';
        }

        $arguments_d = $post_type;

        if ( ! empty( $arguments_d ) ) {
            $arguments_d = array(
                'order_id' => $order_id,
                'display_type' => $post_type
            );
        } else {
            $arguments_d = $order_id;   
        }

        if ( wc_rs_license_state() ) :
            $wb_rb_invoice_type = get_option( 'wb_rb_invoice_type' );

            // Explicit button override wins; otherwise follow the shop setting.
            if ( $force_by_items ) {
                $by_device_mode = false;
            } elseif ( $force_by_device || 'by_device' === $wb_rb_invoice_type ) {
                $by_device_mode = true;
            }

            if ( $by_device_mode ) {
                // Grouped by device: the shop setting, or the "Print by <Device>" button.
                $content .= rb_return_order_items_by_device( $order_id, $print_device );
            } else {
                $content .= rb_return_order_items( $order_id, $arguments_d );
            }
        else:
            $content .= wc_cr_new_purchase_link("");
        endif;
        
        $content .= '<div class="invoice_totals"><table>';
        $receiving      = $PAYMENT_STATUS_OBJ->wc_return_receivings_total( $order_id );
        $theGrandTotal  = wc_order_grand_total( $order_id, 'grand_total' );
        $theBalance     = $theGrandTotal-$receiving;

        $theGenericDiscount = wc_order_grand_total( $order_id, 'discount_total' );
        if ( $theGenericDiscount > 0 ) {
            $content .= '<tr><th>'.esc_html__("Discount", "computer-repair-shop").'</th><td>-' . wc_cr_currency_format( $theGenericDiscount ) . '</td></tr>';
        }
        $content .= '<tr><th>'.esc_html__("Grand Total", "computer-repair-shop").'</th><td>' . wc_cr_currency_format( $theGrandTotal ) . '</td></tr>';

        if ( $postType != 'rep_estimates' ) {
            $content .= '<tr><th>'.esc_html__("Received", "computer-repair-shop").'</th><td>' . wc_cr_currency_format( $receiving ) . '</td></tr>';
            $content .= '<tr><th>'.esc_html__("Balance", "computer-repair-shop").'</th><td>' . wc_cr_currency_format( $theBalance ) . '</td></tr>';
        }

        $paymentBtn = $PAYMENT_STATUS_OBJ->wc_return_online_payment_link( $order_id );
        if ( ! empty( $paymentBtn ) ) {
            $content .= '<tr class="paymentbttn"><td colspan="2">' . $paymentBtn . '</td></tr>';
        }
        $content .= '</table></div>';

        if ( $postType != 'rep_estimates' && get_option( 'wcrb_disable_payments_on_invoice' ) != 'on' ) {
            $content .= $PAYMENT_STATUS_OBJ->wcrb_return_invoice_payments_table( $order_id );
        }

        if ( get_option( 'wcrb_add_invoice_qr_code' ) == 'on' && ! $wcrb_limited_view ) {
            /*
             * The QR code encodes the status-check link, which carries the case
             * number. On a serial-only lookup that would hand the secret back, so
             * it is skipped there.
             */
            $status_check_link = wc_rb_return_status_check_link( $order_id );

            if ( ! empty( $status_check_link ) ) {
                $content .= '<div class="wcrb_job_qrcode_wrap text-center">';
                $content .= '<img src="https://quickchart.io/qr?text=' . esc_html( rawurlencode( $status_check_link ) ) . '&size=100" />';
                $content .= '</div>';
            }
        }

        $content .= wcrb_get_signatures( $order_id );

        $content .= "<p class='text-center signatureblock'>";
        $content .= ( ! empty( get_option( 'wc_rb_io_thanks_msg' ) ) ) ? wp_unslash( get_option( 'wc_rb_io_thanks_msg' ) ) : esc_html__( 'Thanks for your business!', 'computer-repair-shop' );
        $content .= "</p>";

        if( isset( $post_type ) && ( $post_type == "print" && $post_type != 'status_check' ) && $postType == 'rep_jobs' ) {
            //Print Disclaimer
            $_terms_conditions = get_option( 'wcrb_invoice_disclaimer' );
            if ( ! empty( $_terms_conditions ) ) :
                $content .= '<div class="wcrb_print_terms_conditions">';
                $content .= wp_kses_post( wp_unslash( $_terms_conditions ) );
                $content .= '</div>';
            endif;
        }

        if ( isset( $post_type ) && $post_type == "print" && $my_account_page != 'YES' ) {
            $content .= '<button id="btnPrint" class="hidden-print button btn btn-primary m-2 btn-sm button-primary wcrb_ml-5">' . esc_html__( 'Print', 'computer-repair-shop' ) . '</button>';

            if ( isset( $_GET['screen'] ) && $_GET['screen'] == 'print-screen' ) {
                $_mainpage = get_option( 'wc_rb_my_account_page_id', 0 );
                
                $_dllink = add_query_arg( 
                                        array( 
                                                'dl_pdf' => 'yes', 
                                                'wc_case_number' => sanitize_text_field( $_GET['wc_case_number'] ), 
                                                'screen' => 'print-screen', 
                                                'job_id' => sanitize_text_field( $_GET['job_id'] ), 
                                                'data-security' => wp_create_nonce( 'wcrb_nonce_printscreen' ), 
                                                'rbtemplate' => 'print-invoice' 
                                            ), 
                                        get_the_permalink( $_mainpage ) 
                                    );

                $print_size_arg = array( 'print_size' => 'thermal_invoice' );
                // Build the invoice print URL with optional thermal parameter
                $_print_invoice = add_query_arg(
                    array_merge(
                        array(
                            'wc_case_number' => sanitize_text_field( $_GET['wc_case_number'] ),
                            'screen'         => 'print-screen',
                            'job_id'         => sanitize_text_field( $_GET['job_id'] ),
                            'data-security'  => wp_create_nonce( 'wcrb_nonce_printscreen' ),
                            'rbtemplate'       => 'print-invoice',
                        ),
                        $print_size_arg
                    ),
                    get_the_permalink( $_mainpage )
                );
                $content .= '<a href="' . esc_url( $_print_invoice ) . '" class="hidden-print button btn btn-primary m-2 btn-sm button-primary wcrb_ml-5" target="_blank">' . esc_html__( 'Thermal Print', 'computer-repair-shop' ) . '</a>';
            } else {
                $content .= '<a href="admin.php?page=wc_computer_repair_print&order_id=' . esc_attr( $order_id ) . '&print_size=thermal_invoice" class="hidden-print button btn btn-primary m-2 btn-sm button-primary wcrb_ml-5">' . esc_html__( 'Thermal Print', 'computer-repair-shop' ) . '</a>';
                $_dllink = 'admin.php?page=wc_computer_repair_print&order_id=' . esc_attr( $order_id ) . '&dl_pdf=yes';
            }
            $content .= '<a href="'. esc_url( $_dllink ) .'" class="m-2 btn-sm hidden-print btn btn-primary button button-primary wcrb_ml-5" target="_blank">' . esc_html__( 'Download PDF', 'computer-repair-shop' ) . '</a>';

            /*
             * Invoice layout buttons.
             *
             * "Print by <Device>" re-renders THIS invoice grouped by device and
             * "Print by Items" switches it back — both for this request only,
             * independent of the shop-wide wb_rb_invoice_type setting. They are only
             * offered when more than one device actually has items on the invoice
             * (with a single device the two layouts are identical). The device label
             * follows the saved wc_device_label option.
             *
             * In the by-device view a picker is added so one device can be isolated.
             */
            $wcrb_device_groups = wcrb_get_order_items_by_device( $order_id );

            if ( count( $wcrb_device_groups ) > 1 ) {
                $wcrb_device_label = ( empty( get_option( 'wc_device_label' ) ) ) ? esc_html__( 'Device', 'computer-repair-shop' ) : get_option( 'wc_device_label' );

                // Build both layout URLs from the current request.
                if ( isset( $_GET['screen'] ) && 'print-screen' === $_GET['screen'] ) {
                    $wcrb_layout_base = get_the_permalink( get_option( 'wc_rb_my_account_page_id', 0 ) );
                    $wcrb_layout_args = array(
                        'screen'        => 'print-screen',
                        'job_id'        => ( isset( $_GET['job_id'] ) ) ? sanitize_text_field( wp_unslash( $_GET['job_id'] ) ) : $order_id,
                        'rbtemplate'    => 'print-invoice',
                        'data-security' => wp_create_nonce( 'wcrb_nonce_printscreen' ),
                    );

                    if ( isset( $_GET['wc_case_number'] ) ) {
                        $wcrb_layout_args['wc_case_number'] = sanitize_text_field( wp_unslash( $_GET['wc_case_number'] ) );
                    }
                } else {
                    $wcrb_layout_base = 'admin.php?page=wc_computer_repair_print&order_id=' . $order_id;
                    $wcrb_layout_args = array();
                }

                $wcrb_by_device_url = add_query_arg( array_merge( $wcrb_layout_args, array( 'invoice_by_device' => 'yes' ) ), $wcrb_layout_base );
                $wcrb_by_items_url  = add_query_arg( array_merge( $wcrb_layout_args, array( 'invoice_by_device' => 'no' ) ), $wcrb_layout_base );

                if ( ! $by_device_mode ) {
                    $content .= '<a href="' . esc_url( $wcrb_by_device_url ) . '" target="_blank" class="hidden-print button btn btn-primary m-2 btn-sm button-primary wcrb_ml-5">' . esc_html( sprintf( /* translators: %s: device label, e.g. "Model" */ __( 'Print by %s', 'computer-repair-shop' ), $wcrb_device_label ) ) . '</a>';
                } else {
                    $content .= '<a href="' . esc_url( $wcrb_by_items_url ) . '" target="_blank" class="hidden-print button btn btn-secondary m-2 btn-sm wcrb_ml-5">' . esc_html__( 'Print by Items', 'computer-repair-shop' ) . '</a>';
                    $content .= '<form method="get" action="" class="hidden-print wcrb_print_by_device">';

                    // Carry the current request through so only print_device changes.
                    foreach ( $_GET as $wcrb_arg_key => $wcrb_arg_value ) {
                        if ( 'print_device' === $wcrb_arg_key || ! is_scalar( $wcrb_arg_value ) ) {
                            continue;
                        }
                        $content .= '<input type="hidden" name="' . esc_attr( sanitize_key( $wcrb_arg_key ) ) . '" value="' . esc_attr( sanitize_text_field( wp_unslash( $wcrb_arg_value ) ) ) . '" />';
                    }

                    $content .= '<label for="wcrb_print_device">' . esc_html( sprintf( /* translators: %s: device label, e.g. "Model" */ __( 'Print by %s', 'computer-repair-shop' ), $wcrb_device_label ) ) . '</label>';
                    $content .= '<select name="print_device" id="wcrb_print_device">';

                    foreach ( $wcrb_device_groups as $wcrb_group_key => $wcrb_group ) {
                        $wcrb_group_name = ( empty( $wcrb_group['device_id'] ) ) ? esc_html__( 'Other', 'computer-repair-shop' ) : return_device_label( $wcrb_group['device_id'] );
                        if ( ! empty( $wcrb_group['device_serial'] ) ) {
                            $wcrb_group_name .= ' (' . $wcrb_group['device_serial'] . ')';
                        }

                        $content .= '<option value="' . esc_attr( $wcrb_group_key ) . '"' . selected( $print_device, $wcrb_group_key, false ) . '>' . esc_html( $wcrb_group_name ) . '</option>';
                    }

                    $content .= '</select>';
                    $content .= '<button type="submit" class="btn btn-sm btn-primary button button-primary wcrb_ml-5">' . esc_html__( 'Print', 'computer-repair-shop' ) . '</button>';
                    $content .= '</form>';
                }
            }
        } elseif ( ( isset( $post_type ) && $post_type == 'status_check' ) || $my_account_page == 'YES' ) {
            if ( $wcrb_limited_view ) {
                // No invoice download for a serial-only match (see $wcrb_limited_view above).
                $content .= '<p class="wcrb_status_hint hidden-print">' . esc_html__( 'Log in or check by case number to download the invoice.', 'computer-repair-shop' ) . '</p>';
            } else {
                $dl_link = wcrb_download_pdf_link( $order_id );

                $content .= '<a href="'. esc_url( $dl_link ) .'" target="_blank" class="hidden-print btn btn-primary button button-primary wcrb_ml-5">' . esc_html__( 'Download PDF', 'computer-repair-shop' ) . '</a>';
            }
        }
        $content .= '</div>';
        
        return $content;
    }
endif;

if ( ! function_exists( 'wcrb_get_order_items_by_device' ) ) :
/**
 * Group a job's order items by device.
 *
 * Single source of truth for the device grouping used by the invoice: the
 * returned array is keyed by "<first item's device post id>[_<serial>]" (or
 * "other"), and each entry holds device_id / device_serial plus the parts,
 * products, services and extras that belong to that device.
 *
 * @param int $order_id Job / order post ID.
 * @return array
 */
function wcrb_get_order_items_by_device( $order_id ) {
    global $wpdb;

    if ( empty( $order_id ) ) {
        return array();
    }

    $computer_repair_items = $wpdb->prefix . 'wc_cr_order_items';
    $select_items_query    = $wpdb->prepare( "SELECT * FROM `{$computer_repair_items}` WHERE `order_id`= %d", $order_id );
    $items_result          = $wpdb->get_results( $select_items_query ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared

    $_devices = $_parts = $_services = $_products = $_extras = array();
    foreach ( $items_result as $item ) {
        $order_item_id 	 = $item->order_item_id;
        $order_item_name = $item->order_item_name;
        $order_item_type = $item->order_item_type;

        //extras services

        if ( $order_item_type == 'parts' ) {
            $part_array = array();
            
            $part_array['_device_id'] = $_device_id = wcrb_return_order_meta( $order_item_id, 'wc_part_device' );
            $part_array['_device_serial'] = $_device_serial = wcrb_return_order_meta( $order_item_id, 'wc_part_device_serial' );
            $part_array['wc_part_id'] 		= wcrb_return_order_meta( $order_item_id, 'wc_part_id' );
            $part_array['wc_part_code']		= wcrb_return_order_meta( $order_item_id, 'wc_part_code' );
            $part_array['wc_part_capacity']	= wcrb_return_order_meta( $order_item_id, 'wc_part_capacity' );
            $part_array['wc_part_qty']		= wcrb_return_order_meta( $order_item_id, 'wc_part_qty' );
            $part_array['wc_part_price']	= wcrb_return_order_meta( $order_item_id, 'wc_part_price' );
            $part_array['wc_part_tax']		= wcrb_return_order_meta( $order_item_id, 'wc_part_tax' );
            $part_array['item_name']		= wp_unslash( $order_item_name );

            $array_key = ( ! empty( $_device_id ) ) ? $_device_id : 'other';
            $array_key .= ( ! empty( $_device_serial ) ) ? '_' . $_device_serial : '';

            $_devices[$array_key]['device_id'] = $_device_id;
            $_devices[$array_key]['device_serial'] = $_device_serial;
            $_devices[$array_key]['parts'][] = $part_array;
        }
        
        if ( $order_item_type == 'products' ) {
            $product_array = array();

            $product_array['_device_id'] = $_device_id = wcrb_return_order_meta( $order_item_id, 'wc_product_device' );
            $product_array['_device_serial'] = $_device_serial = wcrb_return_order_meta( $order_item_id, 'wc_product_device_serial' );
            $product_array['wc_product_id']    = wcrb_return_order_meta( $order_item_id, 'wc_product_id' );
            $product_array['wc_product_sku']   = wcrb_return_order_meta( $order_item_id, 'wc_product_sku' );
            $product_array['wc_product_qty']   = wcrb_return_order_meta( $order_item_id, 'wc_product_qty' );
            $product_array['wc_product_price'] = wcrb_return_order_meta( $order_item_id, 'wc_product_price' );
            $product_array['wc_product_tax']   = wcrb_return_order_meta( $order_item_id, 'wc_product_tax' );
            $product_array['item_name']		   = wp_unslash( $order_item_name );

            $array_key = ( ! empty( $_device_id ) ) ? $_device_id : 'other';
            $array_key .= ( ! empty( $_device_serial ) ) ? '_' . $_device_serial : '';

            $_devices[$array_key]['device_id'] = $_device_id;
            $_devices[$array_key]['device_serial'] = $_device_serial;
            $_devices[$array_key]['products'][] = $product_array;
        }
        
        if ( $order_item_type == 'services' ) {
            $services_array = array();

            $services_array['_device_id'] = $_device_id = wcrb_return_order_meta( $order_item_id, 'wc_service_device' );
            $services_array['_device_serial'] = $_device_serial = wcrb_return_order_meta( $order_item_id, 'wc_service_device_serial' );
            $services_array['wc_service_id']    = wcrb_return_order_meta( $order_item_id, 'wc_service_id' );
            $services_array['wc_service_code']  = wcrb_return_order_meta( $order_item_id, 'wc_service_code' );
            $services_array['wc_service_qty']   = wcrb_return_order_meta( $order_item_id, 'wc_service_qty' );
            $services_array['wc_service_price']	= wcrb_return_order_meta( $order_item_id, 'wc_service_price' );
            $services_array['wc_service_tax']	= wcrb_return_order_meta( $order_item_id, 'wc_service_tax' );
            $services_array['item_name']		= wp_unslash( $order_item_name );

            $array_key = ( ! empty( $_device_id ) ) ? $_device_id : 'other';
            $array_key .= ( ! empty( $_device_serial ) ) ? '_' . $_device_serial : '';

            $_devices[$array_key]['device_id'] = $_device_id;
            $_devices[$array_key]['device_serial'] = $_device_serial;
            $_devices[$array_key]['services'][] = $services_array;
        }

        if ( $order_item_type == 'extras' ) {
            $extras_array = array();

            $extras_array['_device_id'] = $_device_id = wcrb_return_order_meta( $order_item_id, 'wc_extra_device' );
            $extras_array['_device_serial'] = $_device_serial = wcrb_return_order_meta( $order_item_id, 'wc_extra_device_serial' );
            $extras_array['wc_extra_code']	 = wcrb_return_order_meta( $order_item_id, 'wc_extra_code' );
            $extras_array['wc_extra_qty']	 = wcrb_return_order_meta( $order_item_id, 'wc_extra_qty' );
            $extras_array['wc_extra_price']	 = wcrb_return_order_meta( $order_item_id, 'wc_extra_price' );
            $extras_array['wc_extra_tax']	 = wcrb_return_order_meta( $order_item_id, 'wc_extra_tax' );
            $extras_array['item_name']	     = wp_unslash( $order_item_name );

            $array_key = ( ! empty( $_device_id ) ) ? $_device_id : 'other';
            $array_key .= ( ! empty( $_device_serial ) ) ? '_' . $_device_serial : '';

            $_devices[$array_key]['device_id'] = $_device_id;
            $_devices[$array_key]['device_serial'] = $_device_serial;
            $_devices[$array_key]['extras'][] = $extras_array;
        }
    } // End for each creating array

    return $_devices;
}
endif;

if ( ! function_exists( 'rb_return_order_items_by_device' ) ) :
/**
 * Render the invoice items grouped by device.
 *
 * @param int    $order_id    Job / order post ID.
 * @param string $only_device Optional device group key (see
 *                            wcrb_get_order_items_by_device()) to limit the
 *                            output to a single device — used by the
 *                            "Print by <Device>" option on the invoice.
 * @return string
 */
function rb_return_order_items_by_device( $order_id, $only_device = '' ) {
    global $wpdb;

    if ( empty( $order_id ) ) {
        return;
    }

    if ( ! wc_rs_license_state() ) :
        return wc_cr_new_purchase_link("");
    endif;

    $_devices = wcrb_get_order_items_by_device( $order_id );

    $wc_pin_code_show_inv = get_option( 'wc_pin_code_show_inv' );
    $wc_use_taxes         = get_option( 'wc_use_taxes' );
    $system_currency      = return_wc_rb_currency_symbol();
    $colspan              = ( $wc_use_taxes == 'on' ) ? 6 : 4;
    $prices_inclu_exclu   = ( isset( $order_id ) && ! empty( $order_id ) ) ? get_post_meta( $order_id, '_wc_prices_inclu_exclu', true ) : 'exclusive';
    $wc_device_label      = ( empty( get_option( 'wc_device_label' ) ) ) ? esc_html__( 'Device', 'computer-repair-shop' ) : get_option( 'wc_device_label' );

    $content = '';
    $single_device = ( '' !== $only_device );

    foreach( $_devices as $device_key => $thedevice ) {
        // "Print by <Device>" — only render the requested device.
        if ( $single_device && $device_key !== $only_device ) {
            continue;
        }

        $deviceTax = $deviceTotal = 0;

        $thedeviceid = $thedevice['device_id'];
        $thedeviceserial = $thedevice['device_serial'];

        $deviceLabel = ( empty( $thedeviceid ) ) ? esc_html__( 'Other', 'computer-repair-shop' ) : return_device_label( $thedeviceid );
        $deviceLabel .= ( ! empty( $thedeviceserial ) ) ? ' (' . $thedeviceserial . ') ' : '';

        //
        $content .= '<table class="invoice-items">';

        if ( empty( $thedeviceserial ) ) : 
            // Keep the device heading when printing a single device too, so the
            // customer can see which device this invoice belongs to.
            $content .= ( count( $_devices ) > 1 || $single_device ) ? '<tr class="heading special_head device_head">
                        <td>' . esc_html( $deviceLabel ) . '</td>
                        <td class="emptyhead" colspan="' . esc_attr( $colspan ) . '">&nbsp;</td>
                        </tr>' : '';
        else :
            $content .= '<tr class="heading device_head">
                        <td colspan="' . esc_attr( $colspan+1 ) . '">'. wcrb_get_device_head( $order_id, $thedeviceserial ) .'</td>
                    </tr>';
        endif;

        //Process Parts
        if ( isset( $thedevice['parts'] ) && ! empty( $thedevice['parts'] ) ) :
        $parts_head = '<tr class="heading special_head">';
        $parts_head .= '<td>' . esc_html__( 'Part Name', 'computer-repair-shop' ) . '</td>';
        $parts_head .= '<td>' . esc_html__( 'Code', 'computer-repair-shop' ).'</td>';
        $parts_head .= '<td width="50">' . esc_html__( 'Qty', 'computer-repair-shop' ).'</td>';
        $parts_head .= '<td width="100">' . esc_html__( 'Price', 'computer-repair-shop' ).'</td>';
        if ($wc_use_taxes == 'on'):
            $parts_head .= '<td>'.esc_html__("Tax (%)", "computer-repair-shop").'</td>';
            $parts_head .= '<td>'.esc_html__("Tax", "computer-repair-shop") . ' (' . $system_currency . ')' . '</td>';	
        endif;
        $parts_head .= '<td>'.esc_html__("Total", "computer-repair-shop").'</td></tr>';

        $part_body = '';
        $parts_yes = 'no';
        foreach( $thedevice['parts'] as $theparts ) {
            $parts_yes = 'yes';
            
            $theQty   = (float)$theparts['wc_part_qty'];
            $thePrice = (float)$theparts['wc_part_price'];
            $theTax   = (float)$theparts['wc_part_tax'];

            if ( ! empty( $theTax ) || $wc_use_taxes == "on" ) {
                $tax_rate = ( ! empty( $theTax ) ) ? $theTax : '0';
               
                $total_price = (float)$theQty*(float)$thePrice;

                if ( $prices_inclu_exclu == 'inclusive' ) {
                    $calculate_tax 	= $total_price*$tax_rate/(100+$tax_rate);
                } else {
                    $calculate_tax 	= ($total_price/100)*$tax_rate;
                }
                $deviceTax += $calculate_tax;
                $calculate_tax_disp = wc_cr_currency_format( $calculate_tax, FALSE, TRUE );
            }

            $partName = $theparts['item_name'];
            $partName .= ( ! empty( $theparts['wc_part_capacity'] ) ) ? ' (' . esc_html( $theparts['wc_part_capacity'] ) . ')' : '';

            $part_body .= '<tr class="item-row wc_part_row">';
            $part_body .= '<td class="wc_part_name">' . esc_html( $partName ) . '</td>';
            $part_body .= '<td class="wc_part_code">' . esc_html( $theparts['wc_part_code'] )  . '</td>';
            $part_body .= '<td class="wc_qty">' . esc_html( $theQty ) . '</td>';
            $part_body .= '<td class="wc_price">' . esc_html( $thePrice ) . '</td>';
            if ( ! empty( $theTax ) || $wc_use_taxes == "on" ) {
                $part_body .= '<td class="wc_tax">' . esc_html( $tax_rate ) . '</td>';
                $part_body .= '<td class="wc_part_tax_price">' . esc_html( $calculate_tax_disp ) . '</td>';
            }
            $total_price_disp = ( $prices_inclu_exclu == 'inclusive' ) ? ( (float)$thePrice * (float)$theQty ) : ( (float)$thePrice * (float)$theQty ) + $calculate_tax;
            $deviceTotal += $total_price_disp;
			$total_price_disp = wc_cr_currency_format( $total_price_disp, FALSE, TRUE );

            $part_body .= '<td class="wc_price_total">' . esc_html( $total_price_disp ) . '</td>';
            $part_body .= '</tr>';
        }
        $content .= ( isset( $parts_yes ) && $parts_yes == 'yes' ) ? $parts_head . $part_body : '';
        endif;

        //Process Products
        if ( isset( $thedevice['products'] ) && ! empty( $thedevice['products'] ) ) :
        $products_head = '<tr class="heading special_head">';
        $products_head .= '<td>' . esc_html__( 'Product Name', 'computer-repair-shop' ) . '</td>';
        $products_head .= '<td>' . esc_html__( 'SKU', 'computer-repair-shop' ).'</td>';
        $products_head .= '<td width="50">' . esc_html__( 'Qty', 'computer-repair-shop' ).'</td>';
        $products_head .= '<td width="100">' . esc_html__( 'Price', 'computer-repair-shop' ).'</td>';
        if ($wc_use_taxes == 'on'):
            $products_head .= '<td>'.esc_html__("Tax (%)", "computer-repair-shop").'</td>';
            $products_head .= '<td>'.esc_html__("Tax", "computer-repair-shop") . ' (' . $system_currency . ')' . '</td>';	
        endif;
        $products_head .= '<td>'.esc_html__("Total", "computer-repair-shop").'</td></tr>';

        $products_body = '';
        $products_yes = 'no';
        foreach( $thedevice['products'] as $theproduct ) {
            $products_yes = 'yes';
            
            $theQty   = $theproduct['wc_product_qty'];
            $thePrice = $theproduct['wc_product_price'];
            $theTax   = $theproduct['wc_product_tax'];

            if ( ! empty( $theTax ) || $wc_use_taxes == "on" ) {
                $tax_rate = ( ! empty( $theTax ) ) ? $theTax : '0';
               
                $total_price = (float)$theQty*(float)$thePrice;

                if ( $prices_inclu_exclu == 'inclusive' ) {
                    $calculate_tax 	= $total_price*$tax_rate/(100+$tax_rate);
                } else {
                    $calculate_tax 	= ($total_price/100)*$tax_rate;
                }
                $deviceTax += $calculate_tax;
                $calculate_tax_disp = wc_cr_currency_format( $calculate_tax, FALSE, TRUE );
            }

            $partName = $theproduct['item_name'];

            $products_body .= '<tr class="item-row wc_part_row">';
            $products_body .= '<td class="wc_part_name">' . esc_html( $partName ) . '</td>';
            $products_body .= '<td class="wc_part_code">' . esc_html( $theproduct['wc_product_sku'] )  . '</td>';
            $products_body .= '<td class="wc_qty">' . esc_html( $theQty ) . '</td>';
            $products_body .= '<td class="wc_price">' . esc_html( $thePrice ) . '</td>';
            if ( ! empty( $theTax ) || $wc_use_taxes == "on" ) {
                $products_body .= '<td class="wc_tax">' . esc_html( $tax_rate ) . '</td>';
                $products_body .= '<td class="wc_part_tax_price">' . esc_html( $calculate_tax_disp ) . '</td>';
            }
            $total_price_disp = ( $prices_inclu_exclu == 'inclusive' ) ? ( (float)$thePrice * (float)$theQty ) : ( (float)$thePrice * (float)$theQty ) + $calculate_tax;
            $deviceTotal += $total_price_disp;
			$total_price_disp = wc_cr_currency_format( $total_price_disp, FALSE, TRUE );

            $products_body .= '<td class="wc_price_total">' . esc_html( $total_price_disp ) . '</td>';
            $products_body .= '</tr>';
        }
        $content .= ( isset( $products_yes ) && $products_yes == 'yes' ) ? $products_head . $products_body : '';
        endif;

        //Process Services
        if ( isset( $thedevice['services'] ) && ! empty( $thedevice['services'] ) ) :        
        $services_head = '<tr class="heading special_head">';
        $services_head .= '<td>' . esc_html__( 'Service Name', 'computer-repair-shop' ) . '</td>';
        $services_head .= '<td>' . esc_html__( 'Code', 'computer-repair-shop' ).'</td>';
        $services_head .= '<td width="50">' . esc_html__( 'Qty', 'computer-repair-shop' ).'</td>';
        $services_head .= '<td width="100">' . esc_html__( 'Price', 'computer-repair-shop' ).'</td>';
        if ($wc_use_taxes == 'on'):
            $services_head .= '<td>'.esc_html__("Tax (%)", "computer-repair-shop").'</td>';
            $services_head .= '<td>'.esc_html__("Tax", "computer-repair-shop") . ' (' . $system_currency . ')' . '</td>';	
        endif;
        $services_head .= '<td>'.esc_html__("Total", "computer-repair-shop").'</td></tr>';

        $services_body = '';
        $services_yes = 'no';
        foreach( $thedevice['services'] as $theservice ) {
            $services_yes = 'yes';

            $theQty   = $theservice['wc_service_qty'];
            $thePrice = $theservice['wc_service_price'];
            $theTax   = $theservice['wc_service_tax'];

            if ( ! empty( $theTax ) || $wc_use_taxes == "on" ) {
                $tax_rate = ( ! empty( $theTax ) ) ? $theTax : '0';
               
                $total_price = (float)$theQty*(float)$thePrice;

                if ( $prices_inclu_exclu == 'inclusive' ) {
                    $calculate_tax 	= $total_price*$tax_rate/(100+$tax_rate);
                } else {
                    $calculate_tax 	= ($total_price/100)*$tax_rate;
                }
                $deviceTax += $calculate_tax;
                $calculate_tax_disp = wc_cr_currency_format( $calculate_tax, FALSE, TRUE );
            }

            $partName = $theservice['item_name'];

            $services_body .= '<tr class="item-row wc_part_row">';
            $services_body .= '<td class="wc_part_name">' . esc_html( $partName ) . '</td>';
            $services_body .= '<td class="wc_part_code">' . esc_html( $theservice['wc_service_code'] )  . '</td>';
            $services_body .= '<td class="wc_qty">' . esc_html( $theQty ) . '</td>';
            $services_body .= '<td class="wc_price">' . esc_html( $thePrice ) . '</td>';
            if ( ! empty( $theTax ) || $wc_use_taxes == "on" ) {
                $services_body .= '<td class="wc_tax">' . esc_html( $tax_rate ) . '</td>';
                $services_body .= '<td class="wc_part_tax_price">' . esc_html( $calculate_tax_disp ) . '</td>';
            }
            $total_price_disp = ( $prices_inclu_exclu == 'inclusive' ) ? ( (float)$thePrice * (float)$theQty ) : ( (float)$thePrice * (float)$theQty ) + $calculate_tax;
            $deviceTotal += $total_price_disp;
			$total_price_disp = wc_cr_currency_format( $total_price_disp, FALSE, TRUE );

            $services_body .= '<td class="wc_price_total">' . esc_html( $total_price_disp ) . '</td>';
            $services_body .= '</tr>';
        }
        $content .= ( isset( $services_yes ) && $services_yes == 'yes' ) ? $services_head . $services_body : '';
        endif;

        //Process Extras
        if ( isset( $thedevice['extras'] ) && ! empty( $thedevice['extras'] ) ) :        
            $extra_head = '<tr class="heading special_head">';
            $extra_head .= '<td>' . esc_html__( 'Extra Name', 'computer-repair-shop' ) . '</td>';
            $extra_head .= '<td>' . esc_html__( 'Code', 'computer-repair-shop' ).'</td>';
            $extra_head .= '<td width="50">' . esc_html__( 'Qty', 'computer-repair-shop' ).'</td>';
            $extra_head .= '<td width="100">' . esc_html__( 'Price', 'computer-repair-shop' ).'</td>';
            if ($wc_use_taxes == 'on'):
                $extra_head .= '<td>'.esc_html__("Tax (%)", "computer-repair-shop").'</td>';
                $extra_head .= '<td>'.esc_html__("Tax", "computer-repair-shop") . ' (' . $system_currency . ')' . '</td>';	
            endif;
            $extra_head .= '<td>'.esc_html__("Total", "computer-repair-shop").'</td></tr>';
    
            $extra_body = '';
            $extra_yes = 'no';
            foreach( $thedevice['extras'] as $theextra ) {
                $extra_yes = 'yes';
    
                $theQty   = $theextra['wc_extra_qty'];
                $thePrice = $theextra['wc_extra_price'];
                $thePrice = (float)$thePrice;
                $theTax   = $theextra['wc_extra_tax'];
                $calculate_tax = 0;
                
                if ( ! empty( $theTax ) || $wc_use_taxes == "on" ) {
                    $tax_rate = ( ! empty( $theTax ) ) ? $theTax : '0';
                   
                    $total_price = (float)$theQty*(float)$thePrice;
    
                    if ( $prices_inclu_exclu == 'inclusive' ) {
                        $calculate_tax 	= $total_price*$tax_rate/(100+$tax_rate);
                    } else {
                        $calculate_tax 	= ($total_price/100)*$tax_rate;
                    }
                    $deviceTax += $calculate_tax;
                    $calculate_tax_disp = wc_cr_currency_format( $calculate_tax, FALSE, TRUE );
                }
    
                $partName = $theextra['item_name'];
    
                $extra_body .= '<tr class="item-row wc_part_row">';
                $extra_body .= '<td class="wc_part_name">' . esc_html( $partName ) . '</td>';
                $extra_body .= '<td class="wc_part_code">' . esc_html( $theextra['wc_extra_code'] )  . '</td>';
                $extra_body .= '<td class="wc_qty">' . esc_html( $theQty ) . '</td>';
                $extra_body .= '<td class="wc_price">' . esc_html( $thePrice ) . '</td>';
                if ( ! empty( $theTax ) || $wc_use_taxes == "on" ) {
                    $extra_body .= '<td class="wc_tax">' . esc_html( $tax_rate ) . '</td>';
                    $extra_body .= '<td class="wc_part_tax_price">' . esc_html( $calculate_tax_disp ) . '</td>';
                }
                $total_price_disp = ( $prices_inclu_exclu == 'inclusive' ) ? ( (float)$thePrice * (float)$theQty ) : ( (float)$thePrice * (float)$theQty ) + $calculate_tax;

                $deviceTotal += $total_price_disp;
                $total_price_disp = wc_cr_currency_format( $total_price_disp, FALSE, TRUE );
    
                $extra_body .= '<td class="wc_price_total">' . esc_html( $total_price_disp ) . '</td>';
                $extra_body .= '</tr>';
            }
            $content .= ( isset( $extra_yes ) && $extra_yes == 'yes' ) ? $extra_head . $extra_body : '';
            endif;

                        
        $content .= '</table>';

        $content .= '<div class="invoice_totals"><table><tr>';
        if ( $wc_use_taxes == 'on' || $deviceTax > 0 ):
            $content .= '<th>'.esc_html__("Tax", "computer-repair-shop").'</th><td>' . wc_cr_currency_format( $deviceTax, FALSE ) . '</td>';
        endif;
        $content .= '<th>' . esc_html( $wc_device_label ) . ' ' . esc_html__("Total", "computer-repair-shop") . '</th><td>' . wc_cr_currency_format( $deviceTotal, FALSE ) . '</td>';
        $content .= '</tr></table></div>';
    }
    return $content;
}
endif;

if ( ! function_exists( 'rb_return_order_items' ) ) :
function rb_return_order_items( $order_id, $arguments_d ) {

    if ( empty( $order_id ) ) {
        return;
    }
    $arguments_d = ( empty( $arguments_d ) ) ? $order_id : $arguments_d;

    $system_currency = return_wc_rb_currency_symbol();
    $wc_use_taxes    = get_option( 'wc_use_taxes' );
    
    if ( ! wc_rs_license_state() ) :
        return wc_cr_new_purchase_link("");
    endif;

    $content = '';
    if ( !empty( wc_print_existing_parts( $order_id ) ) ) :
        $content .= '<table class="invoice-items">
                        <tr class="heading special_head">
                            <td>' . esc_html__( 'Part Name', 'computer-repair-shop' ) . '</td>
                            <td>' . esc_html__( 'Code', 'computer-repair-shop' ).'</td>
                            <td>' . esc_html__( 'Capacity', 'computer-repair-shop' ).'</td>
                            <td width="50">' . esc_html__( 'Qty', 'computer-repair-shop' ).'</td>
                            <td width="100">' . esc_html__( 'Price', 'computer-repair-shop' ).'</td>';
        if($wc_use_taxes == 'on'):
            $content .= '<td>'.esc_html__("Tax (%)", "computer-repair-shop").'</td>';
            $content .= '<td>'.esc_html__("Tax", "computer-repair-shop") . ' (' . $system_currency . ')' . '</td>';	
        endif;
        $content	.= '<td>'.esc_html__("Total", "computer-repair-shop").'</td>
                        </tr>
                        ' . wc_print_existing_parts( $arguments_d ) . '
                    </table>';
        $content .= '<div class="invoice_totals"><table><tr>';
        if($wc_use_taxes == 'on'):
            $partsTax = wc_order_grand_total( $order_id, 'parts_tax' );
            $content .= '<th>'.esc_html__("Parts Tax", "computer-repair-shop").'</th><td>' . wc_cr_currency_format( $partsTax, FALSE ) . '</td>';
        endif;
        $partsTotal = wc_order_grand_total( $order_id, 'parts_total' );
        $content .= '<th>'.esc_html__("Parts Total", "computer-repair-shop").'</th><td>' . wc_cr_currency_format( $partsTotal, FALSE ) . '</td>';
        $content .= '</tr></table></div>';
    endif;

    if(!empty(wc_print_existing_products( $order_id ) ) ):
        $content .= '<table class="invoice-items">
                        <tr class="heading special_head">
                            <td>'.esc_html__("Product Name", "computer-repair-shop").'</td>
                            <td>'.esc_html__("SKU", "computer-repair-shop").'</td>
                            <td width="50">'.esc_html__("Qty", "computer-repair-shop").'</td>
                            <td width="100">'.esc_html__("Price", "computer-repair-shop").'</td>';
        if($wc_use_taxes == 'on'):
            $content .= '<td>'.esc_html__("Tax (%)", "computer-repair-shop").'</td>';
            $content .= '<td>'.esc_html__("Tax", "computer-repair-shop") . ' (' . $system_currency . ')' . '</td>';	
        endif;

        $content	.= '<td>'.esc_html__("Total", "computer-repair-shop").'</td>
                        </tr>
                        '.wc_print_existing_products($arguments_d).'
                    </table>';
        $content .= '<div class="invoice_totals"><table><tr>';
        if($wc_use_taxes == 'on'):
            $productsTax = wc_order_grand_total( $order_id, 'products_tax' );
            $content .= '<th>'.esc_html__("Products Tax", "computer-repair-shop").'</th><td>' . wc_cr_currency_format( $productsTax, FALSE ) . '</td>';
        endif;
        $productsTotal = wc_order_grand_total( $order_id, 'products_total' );
        $content .= '<th>'.esc_html__("Products Total", "computer-repair-shop").'</th><td>' . wc_cr_currency_format( $productsTotal, FALSE) . '</td>';
        $content .= '</tr></table></div>';
    endif;
    
    if ( ! empty( wc_print_existing_services( $order_id ) ) ):
        $content .= '<table class="invoice-items">
                        <tr class="heading special_head">
                            <td>'.esc_html__("Service Name", "computer-repair-shop").'</td>
                            <td>'.esc_html__("Code", "computer-repair-shop").'</td>
                            <td width="50">'.esc_html__("Qty", "computer-repair-shop").'</td>
                            <td width="100">'.esc_html__("Price", "computer-repair-shop").'</td>';
        if($wc_use_taxes == 'on'):
            $content .= '<td>'.esc_html__("Tax (%)", "computer-repair-shop").'</td>';
            $content .= '<td>'.esc_html__("Tax", "computer-repair-shop") . ' (' . $system_currency . ')' . '</td>';	
        endif;

        $content .= '<td>'.esc_html__("Total", "computer-repair-shop").'</td>
                        </tr>
                        ' . wc_print_existing_services( $arguments_d ) . '
                    </table>';
        $content .= '<div class="invoice_totals"><table><tr>';
        if($wc_use_taxes == 'on'):
            $servicesTax = wc_order_grand_total( $order_id, 'services_tax' );
            $content .= '<th>'.esc_html__("Services Tax", "computer-repair-shop").'</th><td>' . wc_cr_currency_format( $servicesTax, FALSE ) . '</td>';
        endif;
        $servicesTotal = wc_order_grand_total( $order_id, 'services_total' );
        $content .= '<th>'.esc_html__("Services Total", "computer-repair-shop").'</th><td>' . wc_cr_currency_format( $servicesTotal, FALSE ) . '</td>';
        $content .= '</tr></table></div>';
    endif;
    
    if(!empty(wc_print_existing_extras($order_id))):
        $content .= '<table class="invoice-items">
                        <tr class="heading special_head">
                            <td>'.esc_html__("Extra Name", "computer-repair-shop").'</td>
                            <td>'.esc_html__("Code", "computer-repair-shop").'</td>
                            <td width="50">'.esc_html__("Qty", "computer-repair-shop").'</td>
                            <td width="100">'.esc_html__("Price", "computer-repair-shop").'</td>';
        if($wc_use_taxes == 'on'):
            $content .= '<td>'.esc_html__("Tax (%)", "computer-repair-shop").'</td>';
            $content .= '<td>'.esc_html__("Tax", "computer-repair-shop") . ' (' . $system_currency . ')' . '</td>';	
        endif;
        $content .= '<td>'.esc_html__("Total", "computer-repair-shop").'</td>
                        </tr>
                        '.wc_print_existing_extras( $arguments_d ).'
                    </table>';
        
        $content .= '<div class="invoice_totals"><table><tr>';
        if($wc_use_taxes == 'on'):
            $extrasTax = wc_order_grand_total( $order_id, 'extras_tax' );
            $content .= '<th>'.esc_html__("Extras Tax", "computer-repair-shop").'</th><td>' . wc_cr_currency_format( $extrasTax, FALSE ) . '</td>';
        endif;
        $extrasTotal = wc_order_grand_total( $order_id, 'extras_total' );
        $content .= '<th>'.esc_html__("Extras Total", "computer-repair-shop").'</th><td>' . wc_cr_currency_format( $extrasTotal, FALSE ) . '</td>';
        $content .= '</tr></table></div>';
    endif;

    return $content;
}
endif;

if ( ! function_exists( 'wcrb_print_dates_invoice' ) ) :
    function wcrb_print_dates_invoice( $order_id ) {
        if ( empty( $order_id ) ) {
            return;
        }

        $_deliverydate    = get_option( 'show_deliverydate' );
        $_nextservicedate = get_option( 'show_nextservicedate' );
        $_pickupdate      = get_option( 'show_pickupdate' );
        $date_format      = get_option( 'date_format' );
        $wcrb_next_service_date   = get_option( 'wcrb_next_service_date' );

        if ( empty( $_deliverydate ) && empty( $_nextservicedate ) && empty( $_pickupdate ) ) {	
            update_option( 'show_pickupdate', 'show' );
            $_pickupdate = 'show';
        }

        $_pickupoutput = $_deliveryoutput = $_nextserviceoutput = '';

        if ( $_pickupdate == 'show' ) {
            $pickup_date = get_post_meta( $order_id, '_pickup_date', true );
            if ( ! empty( $pickup_date ) ) {
                $pickup_date = date_i18n( $date_format, strtotime( $pickup_date ) );
                $_pickupoutput = '<strong>'.esc_html__("Created", "computer-repair-shop").' :</strong> ' . esc_html( $pickup_date ) . '<br>';
            }
        }
        if ( $_deliverydate == 'show' ) {
            $delivery_date = get_post_meta( $order_id, '_delivery_date', true );
            if ( ! empty( $delivery_date ) ) {
                $delivery_date = date_i18n( $date_format, strtotime( $delivery_date ) );
                $_deliveryoutput = '<strong>'.esc_html__("Delivery", "computer-repair-shop").' :</strong> ' . esc_html( $delivery_date ) . '<br>';
            }
        }
        if ( $_nextservicedate == 'show' && $wcrb_next_service_date == 'on' ) {
            $next_service_date = get_post_meta( $order_id, '_next_service_date', true );
            if ( ! empty( $next_service_date ) ) {
                $next_service_date = date_i18n( $date_format, strtotime( $next_service_date ) );
                $_nextserviceoutput = '<strong>'.esc_html__("Next Service", "computer-repair-shop").' :</strong> ' . esc_html( $next_service_date ) . '<br>';
            }
        }
        
        if ( empty( $_pickupoutput ) && empty( $_deliveryoutput ) && empty( $_nextserviceoutput ) ) {
            $pickup_date = date_i18n( $date_format, strtotime( get_the_date( '', $order_id ) ) );
            $_pickupoutput = '<strong>'.esc_html__("Created", "computer-repair-shop").' :</strong> ' . esc_html( $pickup_date ) . '<br>';
        }
        return $_pickupoutput . $_deliveryoutput . $_nextserviceoutput;
    }
endif;

if ( ! function_exists( 'wcrb_print_large_work_order' ) ) :
    /***
     * Repair Order Functionality
     * Function Returns repair Order
     *
     * Takes Order ID as an Argument.
     * @package computer repair shop
     */
    function wcrb_print_large_work_order( $order_id, $post_type ) {
        global $PAYMENT_STATUS_OBJ, $WCRB_MANAGE_DEVICES;

        if ( empty( $order_id ) ) {
            return;
        }

        $my_account_page = ( isset( $_GET['my_account'] ) && $_GET['my_account'] == 'yes' ) ? 'YES' : 'NO';

        $system_currency = return_wc_rb_currency_symbol();
        $wc_use_taxes    = get_option( 'wc_use_taxes' );
        //Let's do magic.
        $customer_id     = get_post_meta( $order_id, '_customer', true );
        
        $wc_device_label         = ( empty( get_option( 'wc_device_label' ) ) ) ? esc_html__( 'Device', 'computer-repair-shop' ) : get_option( 'wc_device_label' );
        $wc_device_id_imei_label = ( empty( get_option( 'wc_device_id_imei_label' ) ) ) ? esc_html__( 'ID/IMEI', 'computer-repair-shop' ) : get_option( 'wc_device_id_imei_label' );

        $content = '<div id="invoice-box" class="invoice-box">
        <table cellpadding="0" cellspacing="0">
            <tr class="top">
                <td colspan="2">
                    <table>
                        <tr>
                            <td class="title">';
        $content .= wc_rb_return_logo_url_with_img("company_logo");

        $postType = get_post_type( $order_id ) ;
        $invoice_html = '';
        $invoice_html = '<h2 class="wcrb_invoice_label">' . esc_html__( 'Work Order', 'computer-repair-shop' ) . '</h2>';

        $jobs_manager = WCRB_JOBS_MANAGER::getInstance();
		$job_data 	  = $jobs_manager->get_job_display_data( $order_id );
		$_job_id  	  = ( ! empty( $job_data['formatted_job_number'] ) ) ? $job_data['formatted_job_number'] : $order_id;

        $content .= '</td>
                            <td class="invoice_headers">
                                '. $invoice_html .'
                                <strong>'.esc_html__("Order", "computer-repair-shop").' #:</strong> '. esc_html( $_job_id ) .'<br>
                                <strong>' . wcrb_get_label( 'casenumber', 'first' ) . ' :</strong> '.get_post_meta( $order_id, "_case_number", true ).'<br>
                                ' . wcrb_print_dates_invoice( $order_id ) . '
                                <strong>'.esc_html__("Order Status", "computer-repair-shop").' :</strong> '.get_post_meta( $order_id, "_wc_order_status_label", true ).'
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
            
            <tr class="information">
                <td colspan="2">
                    '. $PAYMENT_STATUS_OBJ->wc_return_online_payment_link( $order_id ) .'
                    <table class="invoice_headers">
                        <tr>
                            <td>';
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
                                $content .= "<div class='address-side'>
                                             <h2>". esc_html( wp_unslash( $wc_rb_business_name ) ) ."</h2>";
                                $content .= ( ! empty( get_bloginfo( 'description' ) ) ) ? get_bloginfo( 'description' ) . '<br>' : '';
                                $content .= "<p>";
                                $content .= esc_html( $wc_rb_business_address );
                                $content .= (!empty($computer_repair_email)) ? "<br>" . wcrb_print_label_value( esc_html__( 'Email', 'computer-repair-shop' ), $computer_repair_email ) : "";
                                $content .= (!empty($wc_rb_business_phone)) ? "<br>" . wcrb_print_label_value( esc_html__( 'Phone', 'computer-repair-shop' ), $wc_rb_business_phone ) : "";
                                $content .= "</p></div>";
                                $content .= '</div>';
                $content .= '</td>
                            <td>';
                                $customerLabel      = get_post_meta( $order_id, "_customer_label", true );
                                $customer_company   = get_user_meta( $customer_id, 'billing_company', true );

                                // Privacy: this is a technician work order, so only the customer name
                                // and company are shown - no address, phone, email or tax ID.
                                $content .= ( ! empty( $customer_company ) ) ? '<strong>' . esc_html__( 'Company', 'computer-repair-shop' ) . ' : </strong>' . esc_html( $customer_company ) . '<br>' : '';
                                $content .= ( ! empty( $customerLabel ) ) ? $customerLabel : '';
                        $content .= '
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>';	

            if ( ( isset( $post_type ) && $post_type == 'status_check' ) || ( isset( $post_type ) && $post_type == 'pdf' ) || ( isset( $post_type ) && $post_type == 'email' ) || $my_account_page == 'YES' ) {
                $wc_job_extra_items = get_post_meta( $order_id, 'wc_job_extra_items', true );
                $wc_job_extra_items = wcrb_safe_unserialize( $wc_job_extra_items );

                //Get File option
                $counter = 0;
                if ( is_array( $wc_job_extra_items ) && ! empty( $wc_job_extra_items ) ) {
                    $content .= '<tr class="heading estimate">
                                    <td colspan="2">' . esc_html__( 'Other Fields & Attachments', 'computer-repair-shop' ) . '</td>
                                </tr><tr><td colspan="2"><table class="mb-twenty"><thead><tr class="heading special_head">';
                    $content .= '<td class="width-hundred">' . esc_html__( 'Date Time', 'computer-repair-shop' ) . '</td>';
                    $content .= '<td>' . esc_html__( 'Label', 'computer-repair-shop' ) . '</td>';
                    $content .= '<td>' . esc_html__( 'Description', 'computer-repair-shop' ) . '</td>';
                    $content .= '<td>' . esc_html__( 'Detail', 'computer-repair-shop' ) . '</td>';
                    $content .= '</tr></thead><tbody>'; 
                    
                    foreach( $wc_job_extra_items as $wc_job_extra_item ) {
                        $dateTime   = ( isset( $wc_job_extra_item['date'] ) ) ? $wc_job_extra_item['date'] : '';
                        $label      = ( isset( $wc_job_extra_item['label'] ) ) ? $wc_job_extra_item['label'] : '';
                        $detail     = ( isset( $wc_job_extra_item['detail'] ) ) ? $wc_job_extra_item['detail'] : '';
                        $type       = ( isset( $wc_job_extra_item['type'] ) ) ? $wc_job_extra_item['type'] : '';
                        $visibility = ( isset( $wc_job_extra_item['visibility'] ) && $wc_job_extra_item['visibility'] == 'public' ) ? 'Customer' : 'Staff';
                        $description = ( isset( $wc_job_extra_item['description'] ) ) ? $wc_job_extra_item['description'] : '';
            
                        if ( $visibility == 'Customer' ) :
                            $date_format = get_option( 'date_format' );
                            $dateTime    = date_i18n( $date_format, strtotime( $dateTime ) );
                
                            $content .= '<tr class="item-row">';
                            $content .= '<td class="deleteextrafield">' . esc_html( $dateTime ) . '</td>';
                            $content .= '<td>' . esc_html( $label ) . '</td>';
                            if ( $type == 'file' ) {
                                $detail = '<a href="' . esc_url( $detail ) . '" target="_blank">' . esc_html__( 'Attachment', 'computer-repair-shop' ) . '</a>';
                            }
                            $content .= '<td>' . esc_html( $description ) . '</td>';
                            $content .= '<td class="textleft">' . esc_html( $detail ) . '</td>';
                            $content .= '</tr>';
                
                            $counter++;
                        endif;
                    }
                    $content .= '</tbody></table></td></tr>';
                }
            }

            $postType = get_post_type( $order_id ) ;

            $wc_case_detail = get_post_meta( $order_id, '_case_detail', true );
            $wc_case_detail = wpautop( $wc_case_detail );

            if ( ! empty( $wc_case_detail ) ) :
                $content .= '<tr class="heading">
                    <td colspan="2">
                        ' . esc_html__( 'Order Details', 'computer-repair-shop' ) . '
                    </td>
                </tr>
                
                <tr class="details wcrb_job_details">
                    <td colspan="2">
                        ' . wp_kses_post( $wc_case_detail ) . '
                    </td>
                </tr>';
            endif;

        $content .= '</table>';

        $current_devices = get_post_meta( $order_id, '_wc_device_data', true );

        if ( ! empty( $current_devices )  && is_array( $current_devices ) ) {
            $wc_pin_code_show_inv = get_option( 'wc_pin_code_show_inv' );
            $wc_note_label 	      = ( empty( get_option( 'wc_note_label' ) ) ) ? esc_html__( 'Note', 'computer-repair-shop' ) : get_option( 'wc_note_label' );

            $content .= '<table class="mb-twenty">';
            
            $content .= '<tr class="heading special_head">';
            $content .= '<td>' . $wc_device_label . '</td>';
            $content .= '<td>' . $wc_device_id_imei_label . '</td>';

            if ( $wc_pin_code_show_inv == 'on' ) {
                $wc_pin_code_label = ( empty( get_option( 'wc_pin_code_label' ) ) ) ? esc_html__( 'Pin Code/Password', 'computer-repair-shop' ) : get_option( 'wc_pin_code_label' );
                $content .= '<td>' . esc_html( $wc_pin_code_label ) . '</td>';
            }
            $content .= '<td>' . esc_html( $wc_note_label ) . '</td>';

            $content .= $WCRB_MANAGE_DEVICES->return_extra_devices_fields( 'heads', 'YES', 'YES' );
            $content .= '</tr>';

            foreach( $current_devices as $device_data ) {
                $deive_note     = ( isset( $device_data['device_note'] ) ) ? $device_data['device_note'] : '';
                $device_post_id = ( isset( $device_data['device_post_id'] ) ) ? $device_data['device_post_id'] : '';
                $device_id      = ( isset( $device_data['device_id'] ) ) ? $device_data['device_id'] : '';

                $content .= '<tr class="item-row">';
                $content .= '<td>' . return_device_label( $device_post_id ) . '</td>';
                $content .= '<td>' . $device_id . '</td>';
                
                if ( $wc_pin_code_show_inv == 'on' ) {
                    $device_login = ( isset( $device_data['device_login'] ) ) ? $device_data['device_login'] : '';
                    $content .= '<td>' . esc_html( $device_login ) . '</td>';
                }
                $content .= '<td class="text-left">' . $deive_note . '</td>';

                $body_arr = $WCRB_MANAGE_DEVICES->return_extra_devices_fields( 'body', 'YES', 'YES' );

                if ( is_array( $body_arr ) ) {
                    foreach( $body_arr as $body_item ) {
                        $content .= '<td>';
                        $item_data = ( isset( $device_data[$body_item] ) ) ? $device_data[$body_item] : '';
                        $content .= esc_html( $item_data );
                        $content .= '</td>';
                    }
                }
                $content .= '</tr>';
            }
            $content .= '</table>';
        }

        $arguments_d = $post_type;

        if ( ! empty( $arguments_d ) ) {
            $arguments_d = array(
                'order_id' => $order_id,
                'display_type' => $post_type
            );
        } else {
            $arguments_d = $order_id;   
        }

        if ( wc_rs_license_state() ) :
            $wb_rb_invoice_type = get_option( 'wb_rb_invoice_type' );
            $content .= wcrb_return_work_order_items( $order_id, $arguments_d );
        else:
            $content .= wc_cr_new_purchase_link("");
        endif;
        
        $content .= '<div class="invoice_totals"><table>';
        $receiving      = $PAYMENT_STATUS_OBJ->wc_return_receivings_total( $order_id );
        $theGrandTotal  = wc_order_grand_total( $order_id, 'grand_total' );
        $theBalance     = $theGrandTotal-$receiving;

        $theWorkOrderDiscount = wc_order_grand_total( $order_id, 'discount_total' );
        if ( $theWorkOrderDiscount > 0 ) {
            $content .= '<tr><th>' . esc_html__( 'Discount', 'computer-repair-shop' ) . '</th><td>-' . wc_cr_currency_format( $theWorkOrderDiscount ) . '</td></tr>';
        }
        $content .= '<tr><th>' . esc_html__( 'Grand Total', 'computer-repair-shop' ) . '</th><td>' . wc_cr_currency_format( $theGrandTotal ) . '</td></tr>';
        $content .= '<tr><th>' . esc_html__( 'Received', 'computer-repair-shop' ) . '</th><td>' . wc_cr_currency_format( $receiving ) . '</td></tr>';
        $content .= '<tr><th>' . esc_html__( 'Balance', 'computer-repair-shop' ) . '</th><td>' . wc_cr_currency_format( $theBalance ) . '</td></tr>';

        $content .= '</table></div>';

        $content .= wcrb_get_signatures( $order_id );

        $content .= "<p class='text-center signatureblock'>";
        $content .= ( ! empty( get_option( 'wc_rb_io_thanks_msg' ) ) ) ? wp_unslash( get_option( 'wc_rb_io_thanks_msg' ) ) : esc_html__( 'Thanks for your business!', 'computer-repair-shop' );
        $content .= "</p>";

        if ( isset( $post_type ) && $post_type == "print" && $my_account_page != 'YES' ){
            // Only the Print button: the "Thermal Work Order" link was removed because
            // that is a different document type (the customer-signed contract).
            $content .= '<button id="btnPrint" class="hidden-print button btn btn-primary button-primary wcrb_ml-5">' . esc_html__( 'Print', 'computer-repair-shop' ) . '</button>';

            // Download PDF — the work order has its own PDF render ($thetype 'work_order').
            if ( isset( $_GET['screen'] ) && $_GET['screen'] == 'print-screen' ) {
                $dl_args = array(
                    'dl_pdf'            => 'yes',
                    'screen'            => 'print-screen',
                    'job_id'            => ( isset( $_GET['job_id'] ) ) ? sanitize_text_field( $_GET['job_id'] ) : $order_id,
                    'rbtemplate'        => 'work-order',
                    'repair_order_type' => 'invoice_type',
                    'data-security'     => wp_create_nonce( 'wcrb_nonce_printscreen' ),
                );

                if ( isset( $_GET['wc_case_number'] ) ) {
                    $dl_args['wc_case_number'] = sanitize_text_field( $_GET['wc_case_number'] );
                }

                $work_order_dl_url = add_query_arg( $dl_args, get_the_permalink( get_option( 'wc_rb_my_account_page_id', 0 ) ) );
            } else {
                $work_order_dl_url = 'admin.php?page=wc_computer_repair_print&print_type=repair_order&repair_order_type=invoice_type&order_id=' . $order_id . '&dl_pdf=yes';
            }

            $content .= '<a href="' . esc_url( $work_order_dl_url ) . '" class="hidden-print button btn btn-primary m-2 btn-sm button-primary wcrb_ml-5">' . esc_html__( 'Download PDF', 'computer-repair-shop' ) . '</a>';
        }
        $content .= '</div>';
        
        return $content;
    }
endif;

if ( ! function_exists( 'wcrb_return_work_order_items' ) ) :
    function wcrb_return_work_order_items( $order_id, $arguments_d ) {
    
        if ( empty( $order_id ) ) {
            return;
        }
        $arguments_d = ( empty( $arguments_d ) ) ? $order_id : $arguments_d;
        
        if ( ! is_array( $arguments_d ) ) {
            $arguments_d = array(
                'order_id' => $arguments_d,
                'order_type' => 'work_order',
            );
        } else {
            $arguments_d['order_type'] = 'work_order';
        }

        $system_currency = return_wc_rb_currency_symbol();
        $wc_use_taxes    = get_option( 'wc_use_taxes' );
        
        if ( ! wc_rs_license_state() ) :
            return wc_cr_new_purchase_link("");
        endif;
    
        $content = '';
        if ( !empty( wc_print_existing_parts( $order_id ) ) ) :
            $content .= '<table class="invoice-items">
                            <tr class="heading special_head">
                                <td>' . esc_html__( 'Part Name', 'computer-repair-shop' ) . '</td>
                                <td>' . esc_html__( 'Code', 'computer-repair-shop' ).'</td>
                                <td>' . esc_html__( 'Capacity', 'computer-repair-shop' ).'</td>
                                <td width="50">' . esc_html__( 'Qty', 'computer-repair-shop' ).'</td>';
            $content	.= '</tr>
                            ' . wc_print_existing_parts( $arguments_d ) . '
                        </table>';
        endif;
    
        if(!empty(wc_print_existing_products($order_id))):
            $content .= '<table class="invoice-items">
                            <tr class="heading special_head">
                                <td>'.esc_html__("Product Name", "computer-repair-shop").'</td>
                                <td>'.esc_html__("SKU", "computer-repair-shop").'</td>
                                <td width="50">'.esc_html__("Qty", "computer-repair-shop").'</td>';    
            $content	.= '</tr>
                            '.wc_print_existing_products( $arguments_d ).'
                        </table>';
        endif;
        
        if ( ! empty( wc_print_existing_services( $order_id ) ) ):
            $content .= '<table class="invoice-items">
                            <tr class="heading special_head">
                                <td>'.esc_html__("Service Name", "computer-repair-shop").'</td>
                                <td>'.esc_html__("Code", "computer-repair-shop").'</td>
                                <td width="50">'.esc_html__("Qty", "computer-repair-shop").'</td>';
            $content .= '</tr>
                            ' . wc_print_existing_services( $arguments_d ) . '
                        </table>';
        endif;
        
        if(!empty(wc_print_existing_extras($order_id))):
            $content .= '<table class="invoice-items">
                            <tr class="heading special_head">
                                <td>'.esc_html__("Extra Name", "computer-repair-shop").'</td>
                                <td>'.esc_html__("Code", "computer-repair-shop").'</td>
                                <td width="50">'.esc_html__("Qty", "computer-repair-shop").'</td>';
            $content .= '</tr>
                            '.wc_print_existing_extras( $arguments_d ).'
                        </table>';
        endif;
    
        return $content;
    }
endif;

if ( ! function_exists( 'wcrb_get_device_head' ) ) : 
    function wcrb_get_device_head( $order_id, $_serial_number ) {
        global $WCRB_MANAGE_DEVICES;

        if ( empty( $order_id ) || empty( $_serial_number ) ) {
            return;
        }

        $current_devices = get_post_meta( $order_id, '_wc_device_data', true );

        if ( ! empty( $current_devices )  && is_array( $current_devices ) ) {
            $wc_pin_code_show_inv = get_option( 'wc_pin_code_show_inv' );

            $content = '<table class="">';

            foreach( $current_devices as $device_data ) {
                $device_id      = ( isset( $device_data['device_id'] ) ) ? $device_data['device_id'] : '';
                if ( $_serial_number != $device_id ) {
                    continue;
                }
                $deive_note     = ( isset( $device_data['device_note'] ) ) ? $device_data['device_note'] : '';
                $device_post_id = ( isset( $device_data['device_post_id'] ) ) ? $device_data['device_post_id'] : '';

                $content .= '<tr class="item-row">';
                $content .= '<td>' . return_device_label( $device_post_id ) . '</td>';
                $content .= '<td>' . $device_id . '</td>';
                if ( $wc_pin_code_show_inv == 'on' ) {
                    $device_login = ( isset( $device_data['device_login'] ) ) ? $device_data['device_login'] : '';
                    $content .= '<td>' . esc_html( $device_login ) . '</td>';
                }
                $content .= '<td class="text-left">' . $deive_note . '</td>';

                $body_arr = $WCRB_MANAGE_DEVICES->return_extra_devices_fields( 'body', 'YES', 'YES' );

                if ( is_array( $body_arr ) ) {
                    foreach( $body_arr as $body_item ) {
                        $content .= '<td>';
                        $item_data = ( isset( $device_data[$body_item] ) ) ? $device_data[$body_item] : '';
                        $content .= esc_html( $item_data );
                        $content .= '</td>';
                    }
                }
                $content .= '</tr>';
            }
            $content .= '</table>';

            return $content;
        }
    }
endif;

if ( ! function_exists( 'wc_print_thermal_invoice' ) ) :
    /**
     * Print a thermal-size invoice for a repair order.
     * Simplified table: Item, Qty, Amount (line total).
     * Respects inclusive/exclusive tax and shows tax breakdown per type if non-zero.
     *
     * @param int $order_id The order ID.
     * @return string HTML content for the thermal invoice.
     */
    function wc_print_thermal_invoice( $order_id, $post_type ) {
        if ( empty( $order_id ) ) {
            return '';
        }
        
        $my_account_page = ( isset( $_GET['my_account'] ) && $_GET['my_account'] == 'yes' ) ? 'YES' : 'NO';

        global $PAYMENT_STATUS_OBJ, $WCRB_MANAGE_DEVICES, $wpdb;

        // Get order meta for tax handling
        $prices_inclu_exclu = get_post_meta( $order_id, '_wc_prices_inclu_exclu', true );
        $prices_inclu_exclu = empty( $prices_inclu_exclu ) ? 'exclusive' : $prices_inclu_exclu;

        // Customer data
        $customer_id       = get_post_meta( $order_id, '_customer', true );
        $user              = get_user_by( 'id', $customer_id );
        $user_email        = $user ? $user->user_email : '';
        $customer_phone    = wcrb_get_customer_phone( $customer_id );
        $customer_address  = get_user_meta( $customer_id, 'billing_address_1', true );
        $customer_city     = get_user_meta( $customer_id, 'billing_city', true );
        $customer_zip      = get_user_meta( $customer_id, 'billing_postcode', true );
        $customer_company  = get_user_meta( $customer_id, 'billing_company', true );
        $billing_tax       = get_user_meta( $customer_id, 'billing_tax', true );

        // Device & printing options
        $current_devices           = get_post_meta( $order_id, '_wc_device_data', true );
        $wc_device_label           = get_option( 'wc_device_label', esc_html__( 'Device', 'computer-repair-shop' ) );
        $wc_device_id_imei_label   = get_option( 'wc_device_id_imei_label', esc_html__( 'ID/IMEI', 'computer-repair-shop' ) );
        $wc_repair_order_print_size = get_option( 'wc_repair_order_print_size' );
        $ticket_class = ( $wc_repair_order_print_size === 'a5' || $wc_repair_order_print_size === 'a4' ) ? 'ticket a5 titlelogo' : 'ticket titlelogo';

        // Start building content
        $content = '<div id="invoice-box" class="invoice-box ticket-box">';
        $content .= '<div class="' . esc_attr( $ticket_class ) . '">';

        // Business logo
        $content .= wc_rb_return_logo_url_with_img( 'company_logo' );

        // Business information (if enabled)
        if ( get_option( 'wc_rb_cr_display_add_on_ro' ) === 'on' ) {
            $business_name    = get_option( 'wc_rb_business_name', get_bloginfo( 'name' ) );
            $business_phone   = get_option( 'wc_rb_business_phone' );
            $business_address = get_option( 'wc_rb_business_address' );
            $business_email   = wcrb_admin_email( '' );

            $_store_id = get_post_meta( $order_id, '_store_id', true );
            if ( ! empty( $_store_id ) ) {
                $store_address = get_post_meta( $_store_id, '_store_address', true );
                $store_email   = get_post_meta( $_store_id, '_store_email', true );
                $business_address = ! empty( $store_address ) ? $store_address : $business_address;
                $business_email    = ! empty( $store_email ) ? $store_email : $business_email;
            }

            $content .= '<div class="company_info repair_order_invoice text-center">';
            $content .= '<div class="address-side">';
            $content .= '<h2>' . esc_html( wp_unslash( $business_name ) ) . '</h2>';
            $content .= '<p class="font-size-11">';
            $content .= nl2br( esc_html( $business_address ) );
            if ( ! empty( $business_email ) ) {
                $content .= '<br><strong>' . esc_html__( 'Email', 'computer-repair-shop' ) . ':</strong> ' . esc_html( $business_email );
            }
            if ( ! empty( $business_phone ) ) {
                $content .= '<br><strong>' . esc_html__( 'Phone', 'computer-repair-shop' ) . ':</strong> ' . esc_html( $business_phone );
            }
            $content .= '</p></div></div>';
        }

        // Order and case numbers
        $jobs_manager = WCRB_JOBS_MANAGER::getInstance();
        $job_data     = $jobs_manager->get_job_display_data( $order_id );
        $job_number   = ! empty( $job_data['formatted_job_number'] ) ? $job_data['formatted_job_number'] : $order_id;
        $case_number  = get_post_meta( $order_id, '_case_number', true );

        $wc_status_slug = get_post_meta( $order_id, '_wc_order_status', true );
        $invoce_label   = wc_return_status_invoice_label( $wc_status_slug );
        $invoce_label   = ( empty( $invoce_label ) ) ? 'Invoice' : $invoce_label; 
        
        $content .= '<div class="wcrb_ticket_head">' . wcrb_print_label_value( esc_html( $invoce_label ), $job_number ) . '</div>';
        $content .= '<table>';
        $content .= '<tr><td>' . wcrb_print_label_value( wcrb_get_label( 'casenumber', 'first' ), $case_number ) . '</td></tr>';
        $content .= '<tr><td>' . wcrb_print_label_value( esc_html__( 'Date', 'computer-repair-shop' ), date_i18n( get_option( 'date_format' ), strtotime( get_the_date( '', $order_id ) ) ) ) . '</td></tr>';
        $content .= '</table>';

        // Customer information. Each pair is its own block so an RTL line cannot
        // interleave the customer, phone, email and address with one another.
        $content .= '<div class="centered font-size-11">';
        $content .= wcrb_print_label_value( esc_html__( 'Customer', 'computer-repair-shop' ), get_post_meta( $order_id, '_customer_label', true ) );
        if ( ! empty( $customer_phone ) ) {
            $content .= ' ' . wcrb_print_label_value( esc_html__( 'Phone', 'computer-repair-shop' ), $customer_phone );
        }
        if ( get_option( 'wc_rb_cr_display_add_on_ro_cu' ) === 'on' ) {
            if ( ! empty( $user_email ) ) {
                $content .= ' ' . wcrb_print_label_value( esc_html__( 'Email', 'computer-repair-shop' ), $user_email );
            }
            if ( ! empty( $billing_tax ) ) {
                $content .= ' ' . wcrb_print_label_value( esc_html__( 'Tax ID', 'computer-repair-shop' ), $billing_tax );
            }
            if ( ! empty( $customer_company ) || ! empty( $customer_address ) || ! empty( $customer_city ) || ! empty( $customer_zip ) ) {
                $addr_parts = array();
                if ( ! empty( $customer_company ) ) { $addr_parts[] = $customer_company; }
                if ( ! empty( $customer_address ) ) { $addr_parts[] = $customer_address; }
                if ( ! empty( $customer_city ) )    { $addr_parts[] = $customer_city; }
                if ( ! empty( $customer_zip ) )     { $addr_parts[] = $customer_zip; }
                $content .= ' ' . wcrb_print_label_value( esc_html__( 'Address', 'computer-repair-shop' ), implode( ', ', $addr_parts ) );
            }
        }
        $content .= '</div>';

        // Device information
        $device_post_id = get_post_meta( $order_id, '_device_post_id', true );
        if ( ! empty( $device_post_id ) ) {
            $content .= '<p><strong>' . esc_html( $wc_device_label ) . ':</strong> ' . return_device_label( $device_post_id ) . '</p>';
        }
        if ( ! empty( $current_devices ) && is_array( $current_devices ) ) {
            $content .= '<div class="font-size-11">';
            $content .= '<strong>' . esc_html( $wc_device_label ) . ' / ' . esc_html( $wc_device_id_imei_label ) . ':</strong>';
            $content .= '<ul class="wcrb-lv-list">';
            foreach ( $current_devices as $device_data ) {
                $device_post = isset( $device_data['device_post_id'] ) ? return_device_label( $device_data['device_post_id'] ) : '';
                $device_id   = isset( $device_data['device_id'] ) ? $device_data['device_id'] : '';
                $content .= '<li>' . esc_html( $device_post ) . ( ! empty( $device_id ) ? ' (' . esc_html( $device_id ) . ')' : '' ) . '</li>';
            }
            $content .= '</ul>';
            $content .= '</div>';
        }

        // Order details (case detail)
        $case_detail = get_post_meta( $order_id, '_case_detail', true );
        if ( ! empty( $case_detail ) ) {
            $plain_text = wp_strip_all_tags( $case_detail );
            $trimmed_text = wp_trim_words( $plain_text, 18, '…' );
            $content .= '<p class="font-size-11"><strong>' . esc_html__( 'Order Details', 'computer-repair-shop' ) . ':</strong><br>' . esc_html( $trimmed_text ) . '</p>';
        }

        // ========== SIMPLIFIED ITEM TABLE: Item, Qty, Amount ==========
        $content .= '<table class="invoice-items thermal-items">';
        $content .= '<thead><tr><th>' . esc_html__( 'Item', 'computer-repair-shop' ) . '</th><th class="qty text-right">' . esc_html__( 'Qty', 'computer-repair-shop' ) . '</th><th class="amount text-right">' . esc_html__( 'Amount', 'computer-repair-shop' ) . '</th></tr></thead><tbody>';

        // Query all order items
        $table = $wpdb->prefix . 'wc_cr_order_items';
        $items = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM `{$table}` WHERE `order_id` = %d", $order_id ) );

        // Initialize tax accumulators by type
        $tax_by_type = array(
            'parts'    => 0.0,
            'products' => 0.0,
            'services' => 0.0,
            'extras'   => 0.0,
        );

        if ( ! empty( $items ) ) {
            if ( ! wc_rs_license_state() ) {
                $content .= wc_cr_new_purchase_link("");
            } else {
                foreach ( $items as $item ) {
                    $item_name = wp_unslash( $item->order_item_name );
                    $item_type = $item->order_item_type;
                    $item_id   = $item->order_item_id;

                    // Map item type to meta key prefix
                    $type_map = array(
                        'services' => 'service',
                        'extras'   => 'extra',
                        'parts'    => 'part',
                        'products' => 'product',
                    );
                    $prefix = isset( $type_map[ $item_type ] ) ? $type_map[ $item_type ] : '';

                    if ( empty( $prefix ) ) {
                        continue; // skip unknown type
                    }

                    // Determine which accumulator to update
                    $accumulator_type = $item_type; // 'parts', 'products', 'services', 'extras'

                    // Retrieve quantity, price, tax rate
                    $qty   = (float) wcrb_return_order_meta( $item_id, "wc_{$prefix}_qty" );
                    $price = (float) wcrb_return_order_meta( $item_id, "wc_{$prefix}_price" );
                    $tax_rate = (float) wcrb_return_order_meta( $item_id, "wc_{$prefix}_tax" );

                    $subtotal = $qty * $price;
                    $tax_amount = 0;
                    $line_total = $subtotal;

                    // Calculate tax amount based on inclusive/exclusive setting
                    if ( $tax_rate > 0 ) { // Use saved tax rate regardless of global setting
                        if ( $prices_inclu_exclu === 'inclusive' ) {
                            $tax_amount = $subtotal * $tax_rate / ( 100 + $tax_rate );
                            $line_total = $subtotal; // total already includes tax
                        } else {
                            $tax_amount = $subtotal * $tax_rate / 100;
                            $line_total = $subtotal + $tax_amount;
                        }
                    } else {
                        $line_total = $subtotal;
                    }

                    // Add to the appropriate tax accumulator
                    $tax_by_type[ $accumulator_type ] += $tax_amount;

                    // Add row to table (only Item, Qty, Amount)
                    $content .= '<tr>';
                    $content .= '<td>' . esc_html( $item_name ) . '</td>';
                    $content .= '<td class="qty text-right">' . esc_html( $qty ) . '</td>';
                    $content .= '<td class="amount text-right">' . wc_cr_currency_format( $line_total, false, true ) . '</td>';
                    $content .= '</tr>';
                }
            }
        } else {
            $content .= '<tr><td colspan="3">' . esc_html__( 'No items found.', 'computer-repair-shop' ) . '</td></tr>';
        }

        $content .= '</tbody></table>';

        // ========== TAX BREAKDOWN (only if non-zero) ==========
        // Use the same per-type tax the editor and every other invoice show, so a
        // discount that reduced the tax is reflected here too.
        $tax_lines    = array();
        $tax_by_type  = array(
            'parts'    => (float) wc_order_grand_total( $order_id, 'parts_tax' ),
            'products' => (float) wc_order_grand_total( $order_id, 'products_tax' ),
            'services' => (float) wc_order_grand_total( $order_id, 'services_tax' ),
            'extras'   => (float) wc_order_grand_total( $order_id, 'extras_tax' ),
        );
        if ( $tax_by_type['parts'] > 0 ) {
            $tax_lines[] = array( 'label' => esc_html__( 'Parts Tax', 'computer-repair-shop' ), 'amount' => $tax_by_type['parts'] );
        }
        if ( $tax_by_type['products'] > 0 ) {
            $tax_lines[] = array( 'label' => esc_html__( 'Products Tax', 'computer-repair-shop' ), 'amount' => $tax_by_type['products'] );
        }
        if ( $tax_by_type['services'] > 0 ) {
            $tax_lines[] = array( 'label' => esc_html__( 'Services Tax', 'computer-repair-shop' ), 'amount' => $tax_by_type['services'] );
        }
        if ( $tax_by_type['extras'] > 0 ) {
            $tax_lines[] = array( 'label' => esc_html__( 'Extras Tax', 'computer-repair-shop' ), 'amount' => $tax_by_type['extras'] );
        }

        // Totals, received, balance
        $receiving      = $PAYMENT_STATUS_OBJ->wc_return_receivings_total( $order_id );
        $grand_total    = wc_order_grand_total( $order_id, 'grand_total' );
        $balance        = $grand_total - $receiving;
        $payment_status = get_post_meta( $order_id, '_wc_payment_status_label', true );

        // Build totals table
        $content .= '<hr><div class="invoice_totals">';
        $content .= '<table>';

        // Add tax rows if any
        foreach ( $tax_lines as $tax_line ) {
            $content .= '<tr><th>' . $tax_line['label'] . ':</th><td>' . wc_cr_currency_format( $tax_line['amount'] ) . '</td></tr>';
        }

        // Standard financial rows
        $discount_total = wc_order_grand_total( $order_id, 'discount_total' );
        if ( $discount_total > 0 ) {
            $content .= '<tr><th>' . esc_html__( 'Discount', 'computer-repair-shop' ) . ':</th><td>-' . wc_cr_currency_format( $discount_total ) . '</td></tr>';
        }
        $content .= '<tr><th>' . esc_html__( 'Grand Total', 'computer-repair-shop' ) . ':</th><td>' . wc_cr_currency_format( $grand_total ) . '</td></tr>';
        $content .= '<tr><th>' . esc_html__( 'Received', 'computer-repair-shop' ) . ':</th><td>' . wc_cr_currency_format( $receiving ) . '</td></tr>';
        $content .= '<tr><th>' . esc_html__( 'Balance Due', 'computer-repair-shop' ) . ':</th><td>' . wc_cr_currency_format( $balance ) . '</td></tr>';
        $content .= '<tr><th>' . esc_html__( 'Payment Status', 'computer-repair-shop' ) . ':</th><td>' . esc_html( $payment_status ) . '</td></tr>';
        $content .= '</table>';
        $content .= '</div>';

        // Terms & Conditions QR code
        if ( get_option( 'wcrb_add_invoice_qr_code' ) == 'on' ) {
            $status_check_link = wc_rb_return_status_check_link( $order_id );

            if ( ! empty( $status_check_link ) ) {
                $content .= '<div class="wcrb_job_qrcode_wrap text-center">';
                $content .= '<img src="https://quickchart.io/qr?text=' . esc_html( rawurlencode( $status_check_link ) ) . '&size=75" />';
                $content .= '</div>';
            }
        }

        $content .= wcrb_get_signatures( $order_id );

        // Thank you message
        $thanks_msg = get_option( 'wc_rb_ro_thanks_msg', esc_html__( 'Thanks for your business!', 'computer-repair-shop' ) );
        $content .= '<p class="centered">' . esc_html( $thanks_msg ) . '</p>';

        if ( isset( $post_type ) && $post_type == "print" && $my_account_page != 'YES' ) {
            $content .= '<button id="btnPrint" class="hidden-print button btn btn-primary m-2 btn-sm button-primary wcrb_ml-5">' . esc_html__( 'Print', 'computer-repair-shop' ) . '</button>';

            if ( isset( $_GET['screen'] ) && $_GET['screen'] == 'print-screen' ) {
                $_mainpage = get_option( 'wc_rb_my_account_page_id', 0 );
                
                $_dllink = add_query_arg( 
                                        array( 
                                                'dl_pdf' => 'yes', 
                                                'wc_case_number' => sanitize_text_field( $_GET['wc_case_number'] ), 
                                                'screen' => 'print-screen', 
                                                'job_id' => sanitize_text_field( $_GET['job_id'] ), 
                                                'data-security' => wp_create_nonce( 'wcrb_nonce_printscreen' ), 
                                                'rbtemplate' => 'print-invoice' 
                                            ), 
                                        get_the_permalink( $_mainpage ) 
                                    );
                
                $print_size_arg = array();

                // Build the invoice print URL with optional thermal parameter
                $_print_invoice = add_query_arg(
                    array_merge(
                        array(
                            'wc_case_number' => sanitize_text_field( $_GET['wc_case_number'] ),
                            'screen'         => 'print-screen',
                            'job_id'         => sanitize_text_field( $_GET['job_id'] ),
                            'data-security'  => wp_create_nonce( 'wcrb_nonce_printscreen' ),
                            'rbtemplate'       => 'print-invoice',
                        ),
                        $print_size_arg
                    ),
                    get_the_permalink( $_mainpage )
                );
                $content .= '<a href="' . esc_url( $_print_invoice ) . '" class="hidden-print button btn btn-primary m-2 btn-sm button-primary wcrb_ml-5" target="_blank">' . esc_html__( 'Large Invoice', 'computer-repair-shop' ) . '</a>';
            } else {
                $content .= '<a href="admin.php?page=wc_computer_repair_print&order_id=' . esc_attr( $order_id ) . '" class="hidden-print button btn btn-primary centered m-2 btn-sm button-primary wcrb_ml-5" target="_blank">' . esc_html__( 'Large Invoice', 'computer-repair-shop' ) . '</a>';
                $_dllink = 'admin.php?page=wc_computer_repair_print&order_id=' . esc_attr( $order_id ) . '&dl_pdf=yes';
            }
            $content .= '<a href="'. esc_url( $_dllink ) .'" class="m-2 btn-sm hidden-print btn btn-primary button button-primary wcrb_ml-5" target="_blank">' . esc_html__( 'Download PDF', 'computer-repair-shop' ) . '</a>';
        } elseif ( ( isset( $post_type ) && $post_type == 'status_check' ) || $my_account_page == 'YES' ) {
            $dl_link = wcrb_download_pdf_link( $order_id );
           
            $content .= '<a href="'. esc_url( $dl_link ) .'" target="_blank" class="hidden-print btn btn-primary button button-primary wcrb_ml-5">' . esc_html__( 'Download PDF', 'computer-repair-shop' ) . '</a>';
        }

        // Print button
        $content .= '</div></div>';

        return $content;
    }
endif;