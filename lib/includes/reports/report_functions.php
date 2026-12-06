<?php
    defined( 'ABSPATH' ) || exit;
    
    /**
     * Report Functions
     * 
     * Holds Various functions related to print functionality of reports
     */
    if ( ! function_exists( "print_report_criteria_select_form" ) ) :
        function print_report_criteria_select_form( $type, $range ) {
            if ( empty( $type ) || empty( $range ) ) {
                return;
            }
            $content = '<div id="invoice-box" class="invoice-box">';

            if ( $type == "date_range" ) {
                // Use WordPress timezone for today's date
                $today = current_time( 'Y-m-d' );

                $content .= "<h2 class='text-center select-head'>" . esc_html__( "Select options to generate report", "computer-repair-shop" ) . "</h2>";
                $content .= "<form method='get' action=''>";
                $content .= '<div class="grid-container">';
                $content .= '<div class="grid-x grid-margin-x">';

                $content .= '<div class="medium-6 cell">';
                $content .= '<label>' . esc_html__( "From Date", "computer-repair-shop" );
                $content .= '<input type="date" name="start_date" value="' . $today . '">';
                $content .= '</label>';
                $content .= '</div>';

                $content .= '<div class="medium-6 cell">';
                $content .= '<label>' . esc_html__( "To Date", "computer-repair-shop" );
                $content .= '<input type="date" name="end_date" value="' . $today . '">';
                $content .= '</label>';
                $content .= '</div>';

                $content .= '</div></div>';

                // Date fields to include (5 options)
                $content .= '<fieldset class="fieldset">';
                $content .= '<legend>' . esc_html__( "Dates to include", "computer-repair-shop" ) . '</legend>';

                $content .= '<input checked name="date_to_include[]" value="creation_date" id="date_creation" type="checkbox">';
                $content .= '<label for="date_creation">' . esc_html__( 'Creation date', 'computer-repair-shop' ) . '</label><br>';

                $content .= '<input checked name="date_to_include[]" value="last_modified" id="date_modified" type="checkbox">';
                $content .= '<label for="date_modified">' . esc_html__( 'Last modified date', 'computer-repair-shop' ) . '</label><br>';

                $content .= '<input name="date_to_include[]" value="pickup_date" id="date_pickup" type="checkbox">';
                $content .= '<label for="date_pickup">' . wcrb_get_label( 'pickup_date', 'first' ) . '</label><br>';

                $content .= '<input name="date_to_include[]" value="delivery_date" id="date_delivery" type="checkbox">';
                $content .= '<label for="date_delivery">' . wcrb_get_label( 'delivery_date', 'first' ) . '</label><br>';

                $content .= '<input name="date_to_include[]" value="next_service_date" id="date_next" type="checkbox">';
                $content .= '<label for="date_next">' . wcrb_get_label( 'nextservice_date', 'first' ) . '</label>';

                $content .= '</fieldset>';

                // Job status checkboxes
                $content .= '<fieldset class="fieldset">';
                $content .= '<legend>' . esc_html__( "Select job status to include", "computer-repair-shop" ) . '</legend>';
                $content .= wc_generate_status_checkboxes();
                $content .= '</fieldset>';

                // Payment status checkboxes
                $content .= '<fieldset class="fieldset">';
                $content .= '<legend>' . esc_html__( "Select payment status to include", "computer-repair-shop" ) . '</legend>';
                $content .= wc_generate_payment_status_checkboxes();
                $content .= '</fieldset>';

                $content .= '<input type="hidden" name="page" value="wc_computer_repair_print" />';
                $content .= '<input type="hidden" name="print_reports" value="YES" />';
                $content .= '<input type="hidden" name="report_type" value="daily_sales_summary" />';

                $content .= '<input type="submit" class="button button-primary" value="' . esc_html__( "Generate Report", "computer-repair-shop" ) . '">';
                $content .= "</form>";
            }
            $content .= '</div>';

            $allowedHTML = wc_return_allowed_tags();
            echo wp_kses( $content, $allowedHTML );
        }
    endif;

    /**
     * Generate Job Status 
     * 
     * CheckBox options
     * Options with labels
     */
    if(!function_exists("wc_generate_status_checkboxes")):
		function wc_generate_status_checkboxes() {
			global $wpdb;

			$field_to_select 	= "status_slug";
			
			//Table
			$computer_repair_job_status 	= $wpdb->prefix.'wc_cr_job_status';

			$select_query 	= "SELECT * FROM `".$computer_repair_job_status."` WHERE `status_status`='active'";
            $select_results = $wpdb->get_results( $select_query ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared

			$output = '<div class="selectunselect"><a href="#" checkbox-toggle-group="job_status_include" class="unselect">'. esc_html__( 'Select/Unselect All', 'computer-repair-shop' ) .'</a></div>';
			foreach($select_results as $result) {
                $output .= '<input checked name="job_status_include[]" value="'.esc_attr($result->$field_to_select).'" id="'.esc_attr($result->$field_to_select).'" type="checkbox">';
                $output .= '<label for="'.esc_attr($result->$field_to_select).'">'.esc_attr($result->status_name).'</label>';
			} // End Foreach	

			return $output;
		}
	endif;

    /**
     * Generate Payment Options
     * 
     * Checkbox Options
     * Options with labels
     */
    if(!function_exists("wc_generate_payment_status_checkboxes")):
		function wc_generate_payment_status_checkboxes() {
            global $PAYMENT_STATUS_OBJ;

			$payment_status = $PAYMENT_STATUS_OBJ->wc_generate_payment_status_array( 'active' );

			$output = '<div class="selectunselect"><a href="#" checkbox-toggle-group="payment_status_include" class="unselect">'. esc_html__( 'Select/Unselect All', 'computer-repair-shop' ) .'</a></div>';
			foreach($payment_status as $key => $value ) {
                $output .= '<input checked name="payment_status_include[]" value="'.esc_attr($key).'" id="'.esc_attr($key).'" type="checkbox">';
                $output .= '<label for="'.esc_attr($key).'">'.esc_attr($value).'</label>';
			} // End Foreach	

			return $output;
		}
	endif;

    /**
     * Generate Sale Report
     * 
     * List sales by 
     * 
     * $args brings
     * start_date
     * end_date
     * 
     * payment_status_include Array
     * job_status_include Array
     * report_type daily_sales_summary
     */
    if ( ! function_exists( "wc_generate_sale_report" ) ) :
        function wc_generate_sale_report( $args ) {
            if ( ! isset( $args["report_type"] ) || empty( $args["report_type"] ) ) {
                echo esc_html__( "Report is not defined", "computer-repair-shop" );
                return;
            }

            // Sanitize inputs
            $job_status_include     = isset( $_GET['job_status_include'] ) ? array_map( 'sanitize_text_field', $_GET['job_status_include'] ) : array();
            $payment_status_include = isset( $_GET['payment_status_include'] ) ? array_map( 'sanitize_text_field', $_GET['payment_status_include'] ) : array();
            $selected_date_fields   = isset( $_GET['date_to_include'] ) && is_array( $_GET['date_to_include'] )
                ? array_map( 'sanitize_text_field', $_GET['date_to_include'] )
                : array( 'creation_date', 'last_modified' ); // default

            $report_heading = ( $args["report_type"] == "daily_sales_summary" )
                ? esc_html__( "Daily Sales Summary", "computer-repair-shop" )
                : esc_html__( "Sales Report", "computer-repair-shop" );

            $from_date = ! empty( $args["start_date"] ) ? $args["start_date"] : current_time( 'Y-m-d' );
            $to_date   = ! empty( $args["end_date"] )   ? $args["end_date"]   : current_time( 'Y-m-d' );

            // Prepare arguments for the data retrieval function
            $arguments = array(
                'job_status_include'     => $job_status_include,
                'payment_status_include' => $payment_status_include,
                'report_type'            => $args["report_type"],
                'date_fields'            => $selected_date_fields,   // new parameter
            );

            $get_job_data = wc_return_job_ids_by_filters( $from_date, $to_date, $arguments );

            // Build the report HTML (unchanged except for using $get_job_data)
            $content = '<div class="invoice-box report-container">';
            $content .= wc_get_report_head( $report_heading );
            $content .= '<div id="table_div">';
            $content .= '<div class="wc-rb-report-title"><h2>' . esc_html( $report_heading ) . '</h2></div>';

            $date_format = get_option( 'date_format' );
            $from_fr     = date_i18n( $date_format, strtotime( $from_date ) );
            $to_fr       = date_i18n( $date_format, strtotime( $to_date ) );

            $content .= '<div class="wc-rb-report-period">';
            $content .= '<p><span class="todayDate"><strong>' . esc_html__( "Today", "computer-repair-shop" ) . ':</strong> ' . date_i18n( $date_format ) . ' </span>';
            $content .= '<span class="statementPeriod"><strong>' . esc_html__( "Statement Period", "computer-repair-shop" ) . ':</strong> ' . $from_fr . ' - ' . $to_fr . '</span></p>';
            $content .= '</div>';

            $wc_device_label = get_option( 'wc_device_label', esc_html__( 'Device', 'computer-repair-shop' ) );

            $content .= '<table class="invoice-items"><thead>';
            $content .= '<tr class="heading special_head">
                            <td>' . esc_html__( "Date", "computer-repair-shop" ) . '</td>
                            <td>' . esc_html__( "Customer", "computer-repair-shop" ) . '/' . $wc_device_label . '/' . esc_html__( "Tech", "computer-repair-shop" ) . '</td>
                            <td>' . esc_html__( "Status", "computer-repair-shop" ) . '</td>
                            <td>' . esc_html__( "Payment", "computer-repair-shop" ) . '</td>
                            <td>' . esc_html__( "Parts", "computer-repair-shop" ) . '</td>
                            <td>' . esc_html__( "Services", "computer-repair-shop" ) . '</td>
                            <td>' . esc_html__( "Extras", "computer-repair-shop" ) . '</td>
                            <td>' . esc_html__( "Tax", "computer-repair-shop" ) . '</td>
                            <td>' . esc_html__( "Discount", "computer-repair-shop" ) . '</td>
                            <td>' . esc_html__( "Total", "computer-repair-shop" ) . '</td>
                        </tr></thead><tbody>';

            $content .= $get_job_data["the_content"];

            $content .= '</tbody></table>';

            $content .= '<div class="invoice_totals">
                            <table style="max-width:100%;">
                                <tbody>
                                    <tr><th>' . esc_html__( "Parts Total", "computer-repair-shop" ) . '</th><td>' . wc_cr_currency_format( $get_job_data["parts_grand_total"], false, true ) . '</td></tr>
                                    <tr><th>' . esc_html__( "Services Total", "computer-repair-shop" ) . '</th><td>' . wc_cr_currency_format( $get_job_data["services_grand_total"], false, true ) . '</td></tr>
                                    <tr><th>' . esc_html__( "Extras Total", "computer-repair-shop" ) . '</th><td>' . wc_cr_currency_format( $get_job_data["extras_grand_total"], false, true ) . '</td></tr>
                                    <tr><th>' . esc_html__( "Taxes Total", "computer-repair-shop" ) . '</th><td>' . wc_cr_currency_format( $get_job_data["taxes_grand_total"], false, true ) . '</td></tr>
                                    <tr><th>' . esc_html__( "Discounts Total", "computer-repair-shop" ) . '</th><td>' . ( (float) $get_job_data["discount_grand_total"] > 0 ? '-' : '' ) . wc_cr_currency_format( $get_job_data["discount_grand_total"], false, true ) . '</td></tr>
                                    <tr><th>' . esc_html__( "Grand Total", "computer-repair-shop" ) . '</th><td>' . wc_cr_currency_format( $get_job_data["statement_grand_total"], true, true ) . '</td></tr>
                                </tbody>
                            </table>
                        </div>';

            if ( ! wc_rs_license_state() ) {
                $content .= wc_cr_new_purchase_link( "" );
            }
            $content .= '<p align="center">' . esc_html__( "This is computer generated statement does not need signature.", "computer-repair-shop" ) . '</p>';
            $content .= '</div>'; // table_div
            $content .= '<button id="btnPrint" class="hidden-print button button-primary">' . esc_html__( "Print", "computer-repair-shop" ) . '</button>';
            $content .= '</div>'; // invoice-box

            echo wp_kses( $content, wc_return_allowed_tags() );
        }
    endif;

    if(!function_exists("wc_get_report_head")): 
        function wc_get_report_head($heading) {
            $wc_rb_business_name	= get_option("wc_rb_business_name");
            $wc_rb_business_phone	= get_option("wc_rb_business_phone");
            $wc_rb_business_address	= get_option("wc_rb_business_address");

            $wc_rb_business_name	= (empty($wc_rb_business_name)) ? get_bloginfo( 'name' ) : $wc_rb_business_name;

            $computer_repair_email = wcrb_admin_email( '' );

            $content = '<div class="company_info"><div class="company_logo_wrap">';
            $content .= wc_rb_return_logo_url_with_img("company_logo");
            $content .= "</div><div class='address-side'><h2>" . esc_html( wp_unslash( $wc_rb_business_name ) ) . "</h2>";
            $content .= "<p>";
            $content .= $wc_rb_business_address;
            $content .= (!empty($computer_repair_email)) ? "<br><strong>".esc_html__("Email", "computer-repair-shop")."</strong>: ".$computer_repair_email : "";
            $content .= (!empty($wc_rb_business_phone)) ? "<br><strong>".esc_html__("Phone", "computer-repair-shop")."</strong>: ".$wc_rb_business_phone : "";
            $content .= "</p></div>";
            $content .= '</div>';

            return $content;
        }
    endif;

    /**
	 * Function Returns Job IDS 
	 * 
	 * Returns job Id's
	 * 
	 * Filter Jobs by various conditions
     * Takes an array of arguments. 
     * array(
         "start_date" => "",
         "end_date" => "",
         "job_status_include" => array()
         "payment_status_include" => array()
         "page" => "",
         "print_reports" => "",
         "report_type" => "",
     );
	 */
	if ( ! function_exists( "wc_return_job_ids_by_filters" ) ) :
        function wc_return_job_ids_by_filters( $from_date, $to_date, $arges ) {
            if ( ! is_user_logged_in() ) {
                return array(
                    "the_content"           => esc_html__( "You are not logged in.", "computer-repair-shop" ),
                    "parts_grand_total"     => "0.00",
                    "services_grand_total"  => "0.00",
                    "extras_grand_total"    => "0.00",
                    "taxes_grand_total"     => "0.00",
                    "statement_grand_total" => "0.00"
                );
            }

            global $wpdb;

            // --- Determine which date fields to include ---
            $selected_date_fields = array();
            if ( isset( $arges['date_fields'] ) && is_array( $arges['date_fields'] ) && ! empty( $arges['date_fields'] ) ) {
                // New style: array of field keys
                $selected_date_fields = array_map( 'sanitize_text_field', $arges['date_fields'] );
            } elseif ( isset( $arges['date_include'] ) ) {
                // Old style: 'creation', 'modified', or 'both'
                $date_include = sanitize_text_field( $arges['date_include'] );
                if ( $date_include == 'creation' ) {
                    $selected_date_fields = array( 'creation_date' );
                } elseif ( $date_include == 'modified' ) {
                    $selected_date_fields = array( 'last_modified' );
                } else {
                    $selected_date_fields = array( 'creation_date', 'last_modified' );
                }
            } else {
                // Default to both creation and modified if nothing specified
                $selected_date_fields = array( 'creation_date', 'last_modified' );
            }

            // --- Sanitize other filters ---
            $job_status_include     = ! empty( $arges['job_status_include'] ) ? array_map( 'sanitize_text_field', $arges['job_status_include'] ) : array();
            $payment_status_include = ! empty( $arges['payment_status_include'] ) ? array_map( 'sanitize_text_field', $arges['payment_status_include'] ) : array();
            $technician             = isset( $arges['technician'] ) ? intval( $arges['technician'] ) : 0;
            $customer               = isset( $arges['customer'] )   ? intval( $arges['customer'] )   : 0;

            // --- Convert input dates to UTC for post_date/post_modified ---
            $wp_timezone = wp_timezone();
            $utc         = new DateTimeZone( 'UTC' );

            $start_local = DateTime::createFromFormat( 'Y-m-d', $from_date, $wp_timezone );
            $end_local   = DateTime::createFromFormat( 'Y-m-d', $to_date, $wp_timezone );

            if ( ! $start_local || ! $end_local ) {
                // Invalid dates – return empty
                return array(
                    "the_content"           => esc_html__( "Invalid date range.", "computer-repair-shop" ),
                    "parts_grand_total"     => "0.00",
                    "services_grand_total"  => "0.00",
                    "extras_grand_total"    => "0.00",
                    "taxes_grand_total"     => "0.00",
                    "statement_grand_total" => "0.00"
                );
            }

            $start_local->setTime( 0, 0, 0 );
            $end_local->setTime( 23, 59, 59 );

            $start_utc = clone $start_local;
            $start_utc->setTimezone( $utc );
            $end_utc   = clone $end_local;
            $end_utc->setTimezone( $utc );

            $start_utc_str = $start_utc->format( 'Y-m-d H:i:s' );
            $end_utc_str   = $end_utc->format( 'Y-m-d H:i:s' );

            // --- Build the SQL query ---
            $sql = "SELECT DISTINCT p.ID FROM {$wpdb->posts} p";

            $where = array( "p.post_type = 'rep_jobs'" );

            // Date conditions (OR of selected fields)
            $date_conditions = array();

            // 1. Creation date (post_date)
            if ( in_array( 'creation_date', $selected_date_fields ) ) {
                $date_conditions[] = $wpdb->prepare(
                    "(p.post_date BETWEEN %s AND %s)",
                    $start_utc_str,
                    $end_utc_str
                );
            }

            // 2. Last modified (post_modified)
            if ( in_array( 'last_modified', $selected_date_fields ) ) {
                $date_conditions[] = $wpdb->prepare(
                    "(p.post_modified BETWEEN %s AND %s)",
                    $start_utc_str,
                    $end_utc_str
                );
            }

            // 3. Pickup date (_pickup_date)
            if ( in_array( 'pickup_date', $selected_date_fields ) ) {
                $sql .= " LEFT JOIN {$wpdb->postmeta} pm_pickup ON p.ID = pm_pickup.post_id AND pm_pickup.meta_key = '_pickup_date'";
                $date_conditions[] = $wpdb->prepare(
                    "(pm_pickup.meta_value BETWEEN %s AND %s)",
                    $from_date,
                    $to_date
                );
            }

            // 4. Delivery date (_delivery_date)
            if ( in_array( 'delivery_date', $selected_date_fields ) ) {
                $sql .= " LEFT JOIN {$wpdb->postmeta} pm_delivery ON p.ID = pm_delivery.post_id AND pm_delivery.meta_key = '_delivery_date'";
                $date_conditions[] = $wpdb->prepare(
                    "(pm_delivery.meta_value BETWEEN %s AND %s)",
                    $from_date,
                    $to_date
                );
            }

            // 5. Next service date (_next_service_date)
            if ( in_array( 'next_service_date', $selected_date_fields ) ) {
                $sql .= " LEFT JOIN {$wpdb->postmeta} pm_next ON p.ID = pm_next.post_id AND pm_next.meta_key = '_next_service_date'";
                $date_conditions[] = $wpdb->prepare(
                    "(pm_next.meta_value BETWEEN %s AND %s)",
                    $from_date,
                    $to_date
                );
            }

            if ( empty( $date_conditions ) ) {
                // No date fields selected – return empty
                return array(
                    "the_content"           => esc_html__( "No date fields selected.", "computer-repair-shop" ),
                    "parts_grand_total"     => "0.00",
                    "services_grand_total"  => "0.00",
                    "extras_grand_total"    => "0.00",
                    "taxes_grand_total"     => "0.00",
                    "statement_grand_total" => "0.00"
                );
            }

            $where[] = "( " . implode( ' OR ', $date_conditions ) . " )";

            // --- Job status filter ---
            if ( ! empty( $job_status_include ) ) {
                $status_placeholders = implode( ',', array_fill( 0, count( $job_status_include ), '%s' ) );
                $sql .= " INNER JOIN {$wpdb->postmeta} pm_status ON p.ID = pm_status.post_id AND pm_status.meta_key = '_wc_order_status'";
                $where[] = $wpdb->prepare(
                    "pm_status.meta_value IN ($status_placeholders)",
                    $job_status_include
                );
            }

            // --- Payment status filter ---
            if ( ! empty( $payment_status_include ) ) {
                $payment_placeholders = implode( ',', array_fill( 0, count( $payment_status_include ), '%s' ) );
                $sql .= " INNER JOIN {$wpdb->postmeta} pm_payment ON p.ID = pm_payment.post_id AND pm_payment.meta_key = '_wc_payment_status'";
                $where[] = $wpdb->prepare(
                    "pm_payment.meta_value IN ($payment_placeholders)",
                    $payment_status_include
                );
            }

            // --- Technician filter (if provided) ---
            if ( $technician > 0 ) {
                // Technician can be stored as a single ID or serialized array
                $sql .= " LEFT JOIN {$wpdb->postmeta} pm_tech ON p.ID = pm_tech.post_id AND pm_tech.meta_key = '_technician'";
                $where[] = $wpdb->prepare(
                    "(pm_tech.meta_value = %d OR pm_tech.meta_value LIKE %s)",
                    $technician,
                    '%"' . $technician . '"%'
                );
            }

            // --- Customer filter (if provided) ---
            if ( $customer > 0 ) {
                $sql .= " INNER JOIN {$wpdb->postmeta} pm_cust ON p.ID = pm_cust.post_id AND pm_cust.meta_key = '_customer'";
                $where[] = $wpdb->prepare( "pm_cust.meta_value = %d", $customer );
            }

            $sql .= " WHERE " . implode( ' AND ', $where );

            /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
            $job_ids = $wpdb->get_col( $sql );

            if ( empty( $job_ids ) ) {
                return array(
                    "the_content"           => '<tr><td colspan="10">' . esc_html__( "No jobs found.", "computer-repair-shop" ) . '</td></tr>',
                    "parts_grand_total"     => "0.00",
                    "services_grand_total"  => "0.00",
                    "extras_grand_total"    => "0.00",
                    "taxes_grand_total"     => "0.00",
                    "discount_grand_total"  => "0.00",
                    "statement_grand_total" => "0.00"
                );
            }

            // --- Now loop through the found jobs and build the output (same as before) ---
            $content            = "";
            $parts_grand_total  = 0;
            $services_grand_total = 0;
            $extras_grand_total = 0;
            $taxes_grand_total  = 0;
            $discount_grand_total = 0;
            $statement_grand_total = 0;

            foreach ( $job_ids as $job_id ) {
                $job = get_post( $job_id );
                if ( ! $job ) continue;

                $case_number    = get_post_meta( $job_id, "_case_number", true );
                $order_date     = date_i18n( get_option( 'date_format', 'F j, Y' ), strtotime( $job->post_date ) );
                $payment_status = get_post_meta( $job_id, "_wc_payment_status_label", true );
                $job_status     = get_post_meta( $job_id, "_wc_order_status_label", true );
                $technician_ids = get_post_meta( $job_id, "_technician", false );
                $customer_id    = get_post_meta( $job_id, "_customer", true );

                // Totals
                $order_total    = (float) wc_order_grand_total( $job_id, "grand_total" );
                $parts_total    = (float) wc_order_grand_total( $job_id, "parts_total" );
                $products_total = (float) wc_order_grand_total( $job_id, "products_total" );
                $services_total = (float) wc_order_grand_total( $job_id, "services_total" );
                $extras_total   = (float) wc_order_grand_total( $job_id, "extras_total" );

                $parts_tax      = (float) wc_order_grand_total( $job_id, "parts_tax" );
                $products_tax   = (float) wc_order_grand_total( $job_id, "products_tax" );
                $services_tax   = (float) wc_order_grand_total( $job_id, "services_tax" );
                $extras_tax     = (float) wc_order_grand_total( $job_id, "extras_tax" );
                $job_discount   = (float) wc_order_grand_total( $job_id, "discount_total" );

                $parts_grand    = $parts_total + $products_total - $parts_tax - $products_tax;
                $services_grand = $services_total - $services_tax;
                $extras_grand   = $extras_total - $extras_tax;
                $tax_total      = $parts_tax + $products_tax + $services_tax + $extras_tax;

                $parts_grand_total      += $parts_grand;
                $services_grand_total   += $services_grand;
                $extras_grand_total     += $extras_grand;
                $taxes_grand_total      += $tax_total;
                $discount_grand_total   += $job_discount;
                $statement_grand_total  += $order_total;

                /*
                 * Creation, pickup, delivery and next-service dates share the Date
                 * column, prefixed C: / P: / D: / N: exactly like the Jobs screen.
                 * Each line is kept on one line (nowrap) so a narrow column never
                 * splits the prefix from its date.
                 */
                $delivery_date     = get_post_meta( $job_id, '_delivery_date', true );
                $pickup_date       = get_post_meta( $job_id, '_pickup_date', true );
                $next_service_date = get_post_meta( $job_id, '_next_service_date', true );

                $delivery_date     = ! empty( $delivery_date ) ? date_i18n( get_option( 'date_format', 'F j, Y' ), strtotime( $delivery_date ) ) : '';
                $pickup_date       = ! empty( $pickup_date ) ? date_i18n( get_option( 'date_format', 'F j, Y' ), strtotime( $pickup_date ) ) : '';
                $next_service_date = ! empty( $next_service_date ) ? date_i18n( get_option( 'date_format', 'F j, Y' ), strtotime( $next_service_date ) ) : '';

                $wcrb_nowrap        = ' style="white-space:nowrap;"';

                /*
                 * Up to four dates would crowd the column, so the creation date is
                 * only shown when there is nothing else to show: as soon as a pickup
                 * or delivery date exists, those two tell the story on their own.
                 */
                $has_travel_dates = ( ! empty( $pickup_date ) || ! empty( $delivery_date ) );

                $date_cell = '';
                if ( ! $has_travel_dates ) {
                    $date_cell .= '<span' . $wcrb_nowrap . ' title="' . esc_attr__( 'Creation date', 'computer-repair-shop' ) . '"><strong>' . esc_html__( 'C', 'computer-repair-shop' ) . '</strong>: ' . esc_html( $order_date ) . '</span>';
                }
                if ( ! empty( $pickup_date ) ) {
                    $date_cell .= ( '' === $date_cell ? '' : '<br>' ) . '<span' . $wcrb_nowrap . ' title="' . esc_attr__( 'Pickup date', 'computer-repair-shop' ) . '"><strong>' . esc_html__( 'P', 'computer-repair-shop' ) . '</strong>: ' . esc_html( $pickup_date ) . '</span>';
                }
                if ( ! empty( $delivery_date ) ) {
                    $date_cell .= ( '' === $date_cell ? '' : '<br>' ) . '<span' . $wcrb_nowrap . ' title="' . esc_attr__( 'Delivery date', 'computer-repair-shop' ) . '"><strong>' . esc_html__( 'D', 'computer-repair-shop' ) . '</strong>: ' . esc_html( $delivery_date ) . '</span>';
                }
                if ( ! empty( $next_service_date ) ) {
                    $date_cell .= ( '' === $date_cell ? '' : '<br>' ) . '<span' . $wcrb_nowrap . ' title="' . esc_attr__( 'Next service date', 'computer-repair-shop' ) . '"><strong>' . esc_html__( 'N', 'computer-repair-shop' ) . '</strong>: ' . esc_html( $next_service_date ) . '</span>';
                }

                // Nothing at all? Fall back to the creation date so the cell is never blank.
                if ( '' === $date_cell ) {
                    $date_cell = '<span' . $wcrb_nowrap . '>' . esc_html( $order_date ) . '</span>';
                }

                // Technician names
                $tech_names = '';
                if ( ! empty( $technician_ids ) ) {
                    $names = array();
                    foreach ( $technician_ids as $tech_val ) {
                        if ( is_array( $tech_val ) ) {
                            $tech_val = reset( $tech_val );
                        }
                        $tech_id = intval( $tech_val );
                        if ( $tech_id > 0 ) {
                            $user = get_userdata( $tech_id );
                            if ( $user ) {
                                $name = trim( $user->first_name . ' ' . $user->last_name );
                                if ( empty( $name ) ) {
                                    $name = $user->display_name;
                                }
                                $names[] = $name;
                            }
                        }
                    }
                    $tech_names = implode( ', ', $names );
                }

                // Customer info
                $customer_name = '';
                if ( $customer_id ) {
                    $user = get_userdata( $customer_id );
                    if ( $user ) {
                        $customer_name = trim( $user->first_name . ' ' . $user->last_name );
                        if ( empty( $customer_name ) ) {
                            $customer_name = $user->display_name;
                        }
                    }
                }

                // Device info
                $device_label = '';
                $devices = get_post_meta( $job_id, '_wc_device_data', true );
                if ( is_array( $devices ) && ! empty( $devices ) ) {
                    $first = reset( $devices );
                    if ( isset( $first['device_post_id'] ) ) {
                        $device_label = get_the_title( $first['device_post_id'] );
                    }
                }

                // Build the row
                $content .= '<tr class="item-row wc_extra_row">';
                $content .= '<td>' . $date_cell . '</td>';
                $content .= '<td>' . esc_html( $customer_name ) . '<br>' . esc_html( $device_label ) . '<br>' . esc_html( $case_number ) . ( $tech_names ? '<br>Tech: ' . esc_html( $tech_names ) : '' ) . '</td>';
                $content .= '<td>' . esc_html( $job_status ) . '</td>';
                $content .= '<td>' . esc_html( $payment_status ) . '</td>';
                $content .= '<td>' . wc_cr_currency_format( $parts_grand, false ) . '</td>';
                $content .= '<td>' . wc_cr_currency_format( $services_grand, false ) . '</td>';
                $content .= '<td>' . wc_cr_currency_format( $extras_grand, false ) . '</td>';
                $content .= '<td>' . wc_cr_currency_format( $tax_total, false ) . '</td>';
                $content .= '<td>' . ( $job_discount > 0 ? '-' . wc_cr_currency_format( $job_discount, false ) : wc_cr_currency_format( 0, false ) ) . '</td>';
                $content .= '<td>' . wc_cr_currency_format( $order_total, false ) . '</td>';
                $content .= '</tr>';
            }

            return array(
                "the_content"           => $content,
                "parts_grand_total"     => $parts_grand_total,
                "services_grand_total"  => $services_grand_total,
                "extras_grand_total"    => $extras_grand_total,
                "taxes_grand_total"     => $taxes_grand_total,
                "discount_grand_total"  => $discount_grand_total,
                "statement_grand_total" => $statement_grand_total
            );
        }
    endif;

    if(!function_exists("wc_rb_sanitize_non_index_array")): 
        function wc_rb_sanitize_non_index_array($array_given) {
            if(!is_array($array_given)) {
                return "";
            }
            if(empty($array_given)) {
                return "";
            }

            $return_array = array();
            foreach( $array_given as $thevalue ) {
                $return_array[] = sanitize_text_field( $thevalue );
            }

            return $return_array;
        }
    endif;