<?php
defined( 'ABSPATH' ) || exit;
	/*
	 * Repair Order Functionality
	 *	
	 * Function Returns repair Order 
	 * 
	 * Takes Order ID as an Argument.
	 */
	if(!function_exists("wc_print_repair_order")) {
		function wc_print_repair_order( $order_id ) {
			if ( empty( $order_id ) ) {
				return;
			}
			$wc_use_taxes 	= get_option( 'wc_use_taxes' );
			//Let's do magic.
			$customer_id 	= get_post_meta( $order_id, '_customer', true );
			$user 			= ( ! empty( $customer_id ) ) ? get_user_by( 'id', $customer_id ) : false;
			$user_email 	= ( $user ) ? $user->user_email : '';
			
            $customer_phone  	= wcrb_get_customer_phone( $customer_id );
            $customer_address 	= get_user_meta( $customer_id, 'billing_address_1', true );
            $customer_city 		= get_user_meta( $customer_id, 'billing_city', true );
            $customer_zip		= get_user_meta( $customer_id, 'billing_postcode', true );
            $customer_company	= get_user_meta( $customer_id, 'billing_company', true );
            $billing_tax  	    = get_user_meta( $customer_id, 'billing_tax', true );

            $current_devices         = get_post_meta( $order_id, '_wc_device_data', true );
            $wc_device_label         = ( empty( get_option( 'wc_device_label' ) ) ) ? esc_html__( 'Device', 'computer-repair-shop' ) : get_option( 'wc_device_label' );
            $wc_device_id_imei_label = ( empty( get_option( 'wc_device_id_imei_label' ) ) ) ? esc_html__( 'ID/IMEI', 'computer-repair-shop' ) : get_option( 'wc_device_id_imei_label' );

            $wc_repair_order_print_size = get_option( 'wc_repair_order_print_size' );

            $ticket_class = ( $wc_repair_order_print_size == 'a5' || $wc_repair_order_print_size == 'a4') ? 'ticket a5 titlelogo' : 'ticket titlelogo';

			$content = '';
			$content .= '<div id="invoice-box" class="invoice-box ticket-box"><div class="' . esc_attr( $ticket_class ) . '">';

            $content .= wc_rb_return_logo_url_with_img( 'company_logo' );

            if ( get_option( 'wc_rb_cr_display_add_on_ro' ) == 'on' ) {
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

                $content .= '<div class="company_info repair_order_invoice text-center">';
                $content .= "<div class='address-side'>
                               <h2>". esc_html( wp_unslash( $wc_rb_business_name ) ) ."</h2>";
                //$content .= ( ! empty( get_bloginfo( 'description' ) ) ) ? get_bloginfo( 'description' ) . '<br>' : '';
                $content .= "<p>";
                $content .= $wc_rb_business_address;
                $content .= (!empty($computer_repair_email)) ? "<br><strong>".esc_html__("Email", "computer-repair-shop")."</strong>: ".$computer_repair_email : "";
                $content .= (!empty($wc_rb_business_phone)) ? "<br><strong>".esc_html__("Phone", "computer-repair-shop")."</strong>: ".$wc_rb_business_phone : "";
                $content .= "</p></div>";
                $content .= '</div>';

                // Free installs: the work order prints in full — this note sits right under
                // the business address and is part of the document, so it prints too.
                if ( function_exists( 'wc_rs_license_state' ) && ! wc_rs_license_state() ) {
                    $content .= '<div class="wcrb-print-pro-notice">' . wcrb_pro_required_notice() . '</div>';
                }
            }

            $content .= "<table>";
            $content .= "<tr>";
            $content .= "<th id='current_date' colspan='2'>1202204</th>";
            $content .= "</tr>";
            $content .="</table>";

            $jobs_manager = WCRB_JOBS_MANAGER::getInstance();
            $job_data 	  = $jobs_manager->get_job_display_data( $order_id );
            $_job_id  	  = ( ! empty( $job_data['formatted_job_number'] ) ) ? $job_data['formatted_job_number'] : $order_id;

            $content .= '<p class="centered"> <strong>' . wcrb_get_label( 'casenumber', 'first' ) . ' :</strong> ' . get_post_meta( $order_id, '_case_number', true ) . '</p>
            <table>
                <tbody>
                    <tr>
                        <td class="description"><strong>' . esc_html__( 'Order', 'computer-repair-shop' ) . ' #</strong></td>
                        <td class="price">' . esc_html( $_job_id ) . '</td>
                    </tr>

                    <tr>
                        <td class="description"><strong>' . esc_html__( 'Customer', 'computer-repair-shop' ) . ':</strong></td>
                        <td class="price">' . get_post_meta( $order_id, '_customer_label', true ).'</td>
                    </tr>';

                    if ( ! empty( $customer_phone ) ) {
                        $content .= "<tr>";
                        $content .= "<td><strong>".esc_html__("Phone", "computer-repair-shop")." :</strong></td><td>".esc_html( $customer_phone );	
                        $content .= "</td></tr>";
                    }

                    if ( get_option("wc_rb_cr_display_add_on_ro_cu") == 'on' ) {
                        if ( ! empty( $user_email ) ) {
                            $content .= "<tr>";
                            $content .= "<td colspan='2'><strong>" . esc_html__( "Email", "computer-repair-shop" ) . " :</strong> ".esc_html( $user_email );	
                            $content .= "</td></tr>";
                        }
                        if ( ! empty( $billing_tax ) ) {
                            $content .= "<tr>";
                            $content .= "<td>";
                            $content .= '<strong>'. esc_html__( 'Tax ID', 'computer-repair-shop' ) .'</strong> : </td><td>' . esc_html( $billing_tax ) . '</td></tr>';
                        }
                        if ( ! empty( $customer_company ) || ! empty( $customer_zip ) || ! empty( $customer_city ) || ! empty( $customer_address ) ) {
                            $content .= "<tr>";
                            $content .= "<td colspan='2'>";
                            
                            $content .= "<strong>".esc_html__("Address", "computer-repair-shop")." :</strong> ";
    
                            $content .= !empty( $customer_company ) ? esc_html( $customer_company ).", " : " ";
                    
                            $content .= !empty($customer_address) ? esc_html( $customer_address ).", " : " ";
                            $content .= !empty($customer_city) ? esc_html( $customer_city ).", " : " ";
                            $content .= !empty($customer_zip) ? esc_html( $customer_zip ) : " ";
                            $content .= "</td></tr>";
                        }
                    }

                    $device_id 	        = get_post_meta( $order_id, "_device_id", true );
                    $device_post_number = get_post_meta( $order_id, "_device_post_id", true );

                    if(!empty($device_post_number)):
                        $content .= '<tr>
                                        <td colspan="2"><strong>' . $wc_device_label . ':</strong> <br>
                                        ' . return_device_label( $device_post_number ) . '</td>
                                    </tr>';
                    endif;            

                    if ( ! empty( $current_devices )  && is_array( $current_devices ) ) {
                        $counter = 0;
                        $content .= '<tr><td colspan="2">';
                        foreach( $current_devices as $device_data ) {
                            $content .= ( $counter != 0 ) ? '<br>' : '<strong>' . $wc_device_label . ' ' . $wc_device_id_imei_label . ' :</strong><br>';				
                            $device_post_id = ( isset( $device_data['device_post_id'] ) ) ? $device_data['device_post_id'] : '';
                            $device_id      = ( isset( $device_data['device_id'] ) ) ? $device_data['device_id'] : '';
            
                            $content .= return_device_label( $device_post_id );
                            $content .= ( ! empty( $device_id ) ) ? ' (' . esc_html( $device_id ) . ')' : '';
                            $counter++;
                        }
                        $content .= '</td></tr>';
                    }

                    $theGrandTotal = wc_order_grand_total( $order_id, 'grand_total' );
                    $theOrderDiscount = wc_order_grand_total( $order_id, 'discount_total' );

                    if ( $theOrderDiscount > 0 ) {
                        $content .= '<tr>
                                        <td><strong>'.esc_html__("Discount", "computer-repair-shop").':</strong></td>
                                        <td class="price">-' . wc_cr_currency_format( $theOrderDiscount ) . '</td>
                                    </tr>';
                    }

                    $content .= '<tr>
                                    <td><strong>'.esc_html__("Cost", "computer-repair-shop").':</strong></td>
                                    <td class="price">' . wc_cr_currency_format( $theGrandTotal ) . '</td>
                                </tr>';

                    $case_detail = get_post_meta($order_id, "_case_detail", true);
                    $case_detail = wpautop( $case_detail );
                    
                    if ( ! empty( $case_detail ) ) :
                        $content .= '<tr>
                                    <td colspan="2" class="text-center"><strong>' . esc_html__( "Order Details", "computer-repair-shop" ) . ':</strong></td></tr>';

                        // Strip all HTML tags and convert to plain text
                        $plain_text = wp_strip_all_tags( $case_detail );
                        // Trim to maximum 300 words
                        $trimmed_text = wp_trim_words( $plain_text, 55, '…' );

                        $content .= '<tr>
                                    <td colspan="2">' . wp_kses_post( $trimmed_text ) . '</td>
                                    </tr>';                                
                    endif;
                    
                    $wc_business_terms = get_option("wc_business_terms");

                    if(!empty($wc_business_terms)):
                        $content .= '<tr>
                                        <td class="centered" colspan="2">
                                            <img src="https://quickchart.io/qr?text='. esc_url( $wc_business_terms ) .'&size=177" title="'.esc_html__("Scan to read policy", "computer-repair-shop").'" />
                                        </td>
                                    </td>
                                    ';

                        $content .= '<tr>
                                        <td class="centered" colspan="2"><strong>'.esc_html__("Scan for Terms and Conditions", "computer-repair-shop").'</strong></td>
                                    </tr>';

                        $content .= '<tr>
                                    <td class="centered" colspan="2"><strong>'.esc_html__("I agree to the terms and conditions.", "computer-repair-shop").'</strong></td>
                                </tr>'; 
                    endif;                                

                    $content .= '<tr class="signature">
                                    <td><strong>'.esc_html__("Signature", "computer-repair-shop").'</strong></td>
                                    <td>&nbsp;</td>
                                 </tr>';                             
                    
                    $content .= '<tr class="pickup">
                                    <td><strong>'.esc_html__("Picked Up", "computer-repair-shop").'</strong></td>
                                    <td>&nbsp;</td>
                                </tr>';     

                    $content .= '</tbody>
            </table>
            <p class="centered">';
            $content .= ( ! empty( get_option( 'wc_rb_ro_thanks_msg' ) ) ) ? get_option( 'wc_rb_ro_thanks_msg' ) : esc_html__("Thanks for your business!", "computer-repair-shop");
            $content .= '</p>
        </div>';

		$content .= '<button id="btnPrint" class="hidden-print button button-primary">'.esc_html__("Print", "computer-repair-shop").'</button>';
        $content .= '<a href="' . esc_url( add_query_arg( 'repair_order_type', 'invoice_type' ) ) . '" class="hidden-print button button-primary" style="margin-top:15px;">'.esc_html__("Large Work Order", "computer-repair-shop").'</a>';
		$content .= '</div><!-- Invoice-box Ends /-->';

		return $content;

		}
	}