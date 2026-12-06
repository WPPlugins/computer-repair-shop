<?php
/**
 * Handles technician reports
 *
 * @package computer-repair-shop
 * @version 3.8
 */

defined( 'ABSPATH' ) || exit;

class REPORT_TECHNICIANS {

    /**
     * Generate the report selection form
     */
    public function generate_form_output_jobs_by_technician( $type, $range ) {
        if ( empty( $type ) || empty( $range ) ) {
            return;
        }

        $content = '<div id="invoice-box" class="invoice-box">';

        if ( $type == "date_range" || $type == 'technicians_summary' ) {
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

            if ( $type !== 'technicians_summary' ) {
                $content .= '<div class="medium-12 cell">';
                $content .= '<label>' . esc_html__( 'Select Technician', 'computer-repair-shop' );

                $content .= wcrb_dropdown_users_multiple_roles( array(
                    'show_option_all' => esc_html__( 'Select Technician', 'computer-repair-shop' ),
                    'name'            => 'technician',
                    'role__in'        => array( 'technician', 'store_manager', 'administrator' ),
                    'selected'        => '',
                    'multiple'        => false,
                    'placeholder'     => esc_html__( 'Select Technician', 'computer-repair-shop' ),
                    'show_roles'      => true
                ) );

                $content .= '</label>';
                $content .= '</div>';
            }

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

            if ( $type == 'technicians_summary' ) {
                $content .= '<input type="hidden" name="report_type" value="technicians_summary" />';
            } else {
                $content .= '<input type="hidden" name="report_type" value="jobs_by_technician" />';
            }

            $content .= '<input type="submit" class="button button-primary" value="' . esc_html__( "Generate Report", "computer-repair-shop" ) . '">';
            $content .= "</form>";
        }

        $content .= '</div>';
        echo wp_kses( $content, wc_return_allowed_tags() );
    }

    /**
     * Generate report for a single technician (jobs_by_technician)
     */
    public function wc_generate_technician_report( $args ) {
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

        $technician = isset( $args['technician'] ) ? intval( $args['technician'] ) : 0;
        $tech_name = esc_html__( 'Technician', 'computer-repair-shop' );
        if ( $technician ) {
            $user = get_userdata( $technician );
            if ( $user ) {
                $tech_name = trim( $user->first_name . ' ' . $user->last_name );
                if ( empty( $tech_name ) ) {
                    $tech_name = $user->display_name;
                }
            }
        }

        $report_heading = esc_html__( "Jobs Summary By - ", "computer-repair-shop" ) . $tech_name;

        $from_date = ! empty( $args["start_date"] ) ? $args["start_date"] : current_time( 'Y-m-d' );
        $to_date   = ! empty( $args["end_date"] )   ? $args["end_date"]   : current_time( 'Y-m-d' );

        // Get job data for this technician using our new method
        $job_data = $this->wc_get_technician_jobs_data( $from_date, $to_date, $technician, $job_status_include, $payment_status_include, $selected_date_fields );

        // Render report header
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

        $content .= $job_data['html'];

        $content .= '</tbody></table>';

        $content .= '<div class="invoice_totals">
                        <table style="max-width:100%;">
                            <tbody>
                                <tr><th>' . esc_html__( "Parts Total", "computer-repair-shop" ) . '</th><td>' . wc_cr_currency_format( $job_data['parts_total'], false, true ) . '</td></tr>
                                <tr><th>' . esc_html__( "Services Total", "computer-repair-shop" ) . '</th><td>' . wc_cr_currency_format( $job_data['services_total'], false, true ) . '</td></tr>
                                <tr><th>' . esc_html__( "Extras Total", "computer-repair-shop" ) . '</th><td>' . wc_cr_currency_format( $job_data['extras_total'], false, true ) . '</td></tr>
                                <tr><th>' . esc_html__( "Taxes Total", "computer-repair-shop" ) . '</th><td>' . wc_cr_currency_format( $job_data['tax_total'], false, true ) . '</td></tr>
                                <tr><th>' . esc_html__( "Discounts Total", "computer-repair-shop" ) . '</th><td>' . ( (float) $job_data['discount_total'] > 0 ? '-' : '' ) . wc_cr_currency_format( $job_data['discount_total'], false, true ) . '</td></tr>
                                <tr><th>' . esc_html__( "Grand Total", "computer-repair-shop" ) . '</th><td>' . wc_cr_currency_format( $job_data['grand_total'], true, true ) . '</td></tr>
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

    /**
     * Generate technicians summary report (all technicians)
     */
    public function wc_generate_technicians_summary( $args ) {
        if ( ! isset( $args["report_type"] ) || empty( $args["report_type"] ) ) {
            echo esc_html__( "Report is not defined", "computer-repair-shop" );
            return;
        }

        $job_status_include     = isset( $_GET['job_status_include'] ) ? array_map( 'sanitize_text_field', $_GET['job_status_include'] ) : array();
        $payment_status_include = isset( $_GET['payment_status_include'] ) ? array_map( 'sanitize_text_field', $_GET['payment_status_include'] ) : array();
        $selected_date_fields   = isset( $_GET['date_to_include'] ) && is_array( $_GET['date_to_include'] )
            ? array_map( 'sanitize_text_field', $_GET['date_to_include'] )
            : array( 'creation_date', 'last_modified' );

        $report_heading = esc_html__( "Technicians Job Summary", "computer-repair-shop" );

        $from_date = ! empty( $args["start_date"] ) ? $args["start_date"] : current_time( 'Y-m-d' );
        $to_date   = ! empty( $args["end_date"] )   ? $args["end_date"]   : current_time( 'Y-m-d' );

        // Get grouped data by technician
        $technicians_data = $this->wc_return_technicians_job_summary( $from_date, $to_date, $job_status_include, $payment_status_include, $selected_date_fields );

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

        $content .= '<table class="invoice-items"><thead>';
        $content .= '<tr class="heading special_head">
                        <td>' . esc_html__( "Sr#", "computer-repair-shop" ) . '</td>
                        <td>' . esc_html__( "Technician", "computer-repair-shop" ) . '</td>
                        <td>' . esc_html__( "Jobs", "computer-repair-shop" ) . '</td>
                        <td>' . esc_html__( "Parts", "computer-repair-shop" ) . '</td>
                        <td>' . esc_html__( "Services", "computer-repair-shop" ) . '</td>
                        <td>' . esc_html__( "Extras", "computer-repair-shop" ) . '</td>
                        <td>' . esc_html__( "Tax", "computer-repair-shop" ) . '</td>
                        <td>' . esc_html__( "Discount", "computer-repair-shop" ) . '</td>
                        <td>' . esc_html__( "Total", "computer-repair-shop" ) . '</td>
                    </tr></thead><tbody>';

        if ( empty( $technicians_data ) ) {
            $content .= '<tr><td colspan="8">' . esc_html__( "No jobs found.", "computer-repair-shop" ) . '</td></tr>';
        } else {
            $counter = 0;
            foreach ( $technicians_data as $tech_id => $jobs ) {
                $counter++;
                $tech_name = ( $tech_id === 'empty' ) ? esc_html__( 'Unassigned', 'computer-repair-shop' ) : $this->get_user_name( $tech_id );
                $job_count = count( $jobs );

                $parts_total = $services_total = $extras_total = $tax_total = $discount_total = $grand_total = 0;
                foreach ( $jobs as $job ) {
                    $parts_total    += (float) $job['parts_grand'];
                    $services_total += (float) $job['services_total'];
                    $extras_total   += (float) $job['extras_total'];
                    $tax_total      += (float) $job['tax_total'];
                    $discount_total += (float) $job['discount_total'];
                    $grand_total    += (float) $job['order_total'];
                }

                $content .= '<tr class="item-row wc_extra_row">';
                $content .= '<td>' . $counter . '</td>';
                $content .= '<td>' . esc_html( $tech_name ) . '</td>';
                $content .= '<td>' . $job_count . '</td>';
                $content .= '<td>' . wc_cr_currency_format( $parts_total, false, true ) . '</td>';
                $content .= '<td>' . wc_cr_currency_format( $services_total, false, true ) . '</td>';
                $content .= '<td>' . wc_cr_currency_format( $extras_total, false, true ) . '</td>';
                $content .= '<td>' . wc_cr_currency_format( $tax_total, false, true ) . '</td>';
                $content .= '<td>' . ( $discount_total > 0 ? '-' : '' ) . wc_cr_currency_format( $discount_total, false, true ) . '</td>';
                $content .= '<td>' . wc_cr_currency_format( $grand_total, true, true ) . '</td>';
                $content .= '</tr>';
            }
        }

        $content .= '</tbody></table>';

        if ( ! wc_rs_license_state() ) {
            $content .= wc_cr_new_purchase_link( "" );
        }
        $content .= '<p align="center">' . esc_html__( "This is computer generated statement does not need signature.", "computer-repair-shop" ) . '</p>';
        $content .= '</div>'; // table_div
        $content .= '<button id="btnPrint" class="hidden-print button button-primary">' . esc_html__( "Print", "computer-repair-shop" ) . '</button>';
        $content .= '</div>'; // invoice-box

        echo wp_kses( $content, wc_return_allowed_tags() );
    }

    /**
     * Retrieve job data for a specific technician (used by wc_generate_technician_report)
     */
    private function wc_get_technician_jobs_data( $from_date, $to_date, $technician_id, $job_status_include, $payment_status_include, $selected_date_fields ) {
        global $wpdb;

        $results = array(
            'html'           => '',
            'parts_total'    => 0,
            'services_total' => 0,
            'extras_total'   => 0,
            'tax_total'      => 0,
            'discount_total' => 0,
            'grand_total'    => 0,
        );

        // Build the base query
        $sql = $this->build_jobs_query_sql( $from_date, $to_date, $job_status_include, $payment_status_include, $selected_date_fields, $technician_id );
        /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
        $job_ids = $wpdb->get_col( $sql );

        if ( empty( $job_ids ) ) {
            $results['html'] = '<tr><td colspan="10">' . esc_html__( "No jobs found.", "computer-repair-shop" ) . '</td></tr>';
            return $results;
        }

        // For each job, calculate totals and build HTML rows
        foreach ( $job_ids as $job_id ) {
            $job = get_post( $job_id );
            if ( ! $job ) continue;

            $case_number   = get_post_meta( $job_id, '_case_number', true );
            $customer_id   = get_post_meta( $job_id, '_customer', true );
            $customer_name = $this->get_user_name( $customer_id );
            $device_data   = get_post_meta( $job_id, '_wc_device_data', true );
            $device_label  = '';
            if ( is_array( $device_data ) && ! empty( $device_data ) ) {
                $first_device = reset( $device_data );
                $device_label = isset( $first_device['device_post_id'] ) ? get_the_title( $first_device['device_post_id'] ) : '';
            }

            $order_status_label = get_post_meta( $job_id, '_wc_order_status_label', true );
            $payment_status_label = get_post_meta( $job_id, '_wc_payment_status_label', true );

            // Totals (use your existing helper functions)
            $parts_total    = (float) wc_order_grand_total( $job_id, 'parts_total' );
            $products_total = (float) wc_order_grand_total( $job_id, 'products_total' );
            $services_total = (float) wc_order_grand_total( $job_id, 'services_total' );
            $extras_total   = (float) wc_order_grand_total( $job_id, 'extras_total' );

            $parts_tax      = (float) wc_order_grand_total( $job_id, 'parts_tax' );
            $products_tax   = (float) wc_order_grand_total( $job_id, 'products_tax' );
            $services_tax   = (float) wc_order_grand_total( $job_id, 'services_tax' );
            $extras_tax     = (float) wc_order_grand_total( $job_id, 'extras_tax' );

            $parts_grand    = $parts_total + $products_total - $parts_tax - $products_tax;
            $services_grand = $services_total - $services_tax;
            $extras_grand   = $extras_total - $extras_tax;
            $tax_total      = $parts_tax + $products_tax + $services_tax + $extras_tax;
            $job_discount   = (float) wc_order_grand_total( $job_id, 'discount_total' );
            $order_total    = (float) wc_order_grand_total( $job_id, 'grand_total' );

            // Accumulate totals for footer
            $results['parts_total']    += $parts_grand;
            $results['services_total'] += $services_grand;
            $results['extras_total']   += $extras_grand;
            $results['tax_total']      += $tax_total;
            $results['discount_total'] += $job_discount;
            $results['grand_total']    += $order_total;

            // Build row
            $row = '<tr class="item-row">';
            $row .= '<td>' . date_i18n( get_option( 'date_format' ), strtotime( $job->post_date ) ) . '</td>';
            $row .= '<td>' . esc_html( $customer_name ) . '<br>' . esc_html( $device_label ) . '<br>Tech: ' . $this->get_technician_names( $job_id ) . '</td>';
            $row .= '<td>' . esc_html( $order_status_label ) . '</td>';
            $row .= '<td>' . esc_html( $payment_status_label ) . '</td>';
            $row .= '<td>' . wc_cr_currency_format( $parts_grand ) . '</td>';
            $row .= '<td>' . wc_cr_currency_format( $services_grand ) . '</td>';
            $row .= '<td>' . wc_cr_currency_format( $extras_grand ) . '</td>';
            $row .= '<td>' . wc_cr_currency_format( $tax_total ) . '</td>';
            $row .= '<td>' . ( $job_discount > 0 ? '-' . wc_cr_currency_format( $job_discount ) : wc_cr_currency_format( 0 ) ) . '</td>';
            $row .= '<td>' . wc_cr_currency_format( $order_total ) . '</td>';
            $row .= '</tr>';

            $results['html'] .= $row;
        }

        return $results;
    }

    /**
     * Retrieve jobs grouped by technician (used by wc_generate_technicians_summary)
     */
    public function wc_return_technicians_job_summary( $from_date, $to_date, $job_status_include, $payment_status_include, $selected_date_fields ) {
        global $wpdb;

        // Build query without technician filter (to get all jobs)
        $sql = $this->build_jobs_query_sql( $from_date, $to_date, $job_status_include, $payment_status_include, $selected_date_fields, 0 );
        /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
        $job_ids = $wpdb->get_col( $sql );

        if ( empty( $job_ids ) ) {
            return array();
        }

        $technician_jobs = array();

        foreach ( $job_ids as $job_id ) {
            // Calculate totals for this job (reuse the logic from the single report)
            $parts_total    = (float) wc_order_grand_total( $job_id, 'parts_total' );
            $products_total = (float) wc_order_grand_total( $job_id, 'products_total' );
            $services_total = (float) wc_order_grand_total( $job_id, 'services_total' );
            $extras_total   = (float) wc_order_grand_total( $job_id, 'extras_total' );

            $parts_tax      = (float) wc_order_grand_total( $job_id, 'parts_tax' );
            $products_tax   = (float) wc_order_grand_total( $job_id, 'products_tax' );
            $services_tax   = (float) wc_order_grand_total( $job_id, 'services_tax' );
            $extras_tax     = (float) wc_order_grand_total( $job_id, 'extras_tax' );

            $parts_grand    = $parts_total + $products_total - $parts_tax - $products_tax;
            $services_grand = $services_total - $services_tax;
            $extras_grand   = $extras_total - $extras_tax;
            $tax_total      = $parts_tax + $products_tax + $services_tax + $extras_tax;
            $job_discount   = (float) wc_order_grand_total( $job_id, 'discount_total' );
            $order_total    = (float) wc_order_grand_total( $job_id, 'grand_total' );

            $job_data = array(
                'job_id'         => $job_id,
                'case_number'    => get_post_meta( $job_id, '_case_number', true ),
                'order_date'     => get_the_date( 'Y-m-d', $job_id ),
                'payment_status' => get_post_meta( $job_id, '_wc_payment_status_label', true ),
                'job_status'     => get_post_meta( $job_id, '_wc_order_status_label', true ),
                'customer'       => get_post_meta( $job_id, '_customer', true ),
                'parts_grand'    => $parts_grand,
                'services_total' => $services_grand,
                'extras_total'   => $extras_grand,
                'tax_total'      => $tax_total,
                'discount_total' => $job_discount,
                'order_total'    => $order_total,
            );

            // Get technicians assigned to this job
            $technicians_raw = get_post_meta( $job_id, '_technician', false );
            $assigned = false;

            if ( ! empty( $technicians_raw ) ) {
                foreach ( $technicians_raw as $tech_value ) {
                    if ( is_array( $tech_value ) ) {
                        $tech_value = reset( $tech_value );
                    }
                    $tech_id = intval( $tech_value );
                    if ( $tech_id > 0 ) {
                        $technician_jobs[ $tech_id ][] = $job_data;
                        $assigned = true;
                    }
                }
            }

            if ( ! $assigned ) {
                $technician_jobs['empty'][] = $job_data;
            }
        }

        return $technician_jobs;
    }

    /**
     * Build the SQL query to fetch job IDs based on all filters.
     *
     * @param string $from_date           Start date (Y-m-d)
     * @param string $to_date             End date (Y-m-d)
     * @param array  $job_status_include  Array of job statuses to include
     * @param array  $payment_status_include Array of payment statuses to include
     * @param array  $selected_date_fields Array of date field keys (creation_date, last_modified, pickup_date, delivery_date, next_service_date)
     * @param int    $technician_id        Technician ID (0 for all)
     * @return string                      SQL query
     */
    private function build_jobs_query_sql( $from_date, $to_date, $job_status_include, $payment_status_include, $selected_date_fields, $technician_id = 0 ) {
        global $wpdb;

        // Convert from_date and to_date to UTC for post_date/post_modified comparisons
        $wp_timezone = wp_timezone();
        $utc = new DateTimeZone( 'UTC' );

        $start_local = DateTime::createFromFormat( 'Y-m-d', $from_date, $wp_timezone );
        $end_local   = DateTime::createFromFormat( 'Y-m-d', $to_date, $wp_timezone );

        if ( ! $start_local || ! $end_local ) {
            return "SELECT NULL"; // invalid dates
        }

        $start_local->setTime( 0, 0, 0 );
        $end_local->setTime( 23, 59, 59 );

        $start_utc = clone $start_local;
        $start_utc->setTimezone( $utc );
        $end_utc   = clone $end_local;
        $end_utc->setTimezone( $utc );

        $start_utc_str = $start_utc->format( 'Y-m-d H:i:s' );
        $end_utc_str   = $end_utc->format( 'Y-m-d H:i:s' );

        // Base SELECT
        $sql = "SELECT DISTINCT p.ID FROM {$wpdb->posts} p";

        // We'll collect WHERE clauses
        $where = array( "p.post_type = 'rep_jobs'" );

        // --- Date conditions (OR of selected fields) ---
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
            // No date fields selected – return no jobs
            return "SELECT NULL";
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

        // --- Technician filter ---
        if ( $technician_id > 0 ) {
            $sql .= " LEFT JOIN {$wpdb->postmeta} pm_tech ON p.ID = pm_tech.post_id AND pm_tech.meta_key = '_technician'";
            $where[] = $wpdb->prepare(
                "(pm_tech.meta_value = %d OR pm_tech.meta_value LIKE %s)",
                $technician_id,
                '%"' . $technician_id . '"%'  // for serialized arrays
            );
        }

        $sql .= " WHERE " . implode( ' AND ', $where );

        return $sql;
    }

    /**
     * Helper to get user's full name
     */
    private function get_user_name( $user_id ) {
        if ( ! $user_id ) {
            return '';
        }
        $user = get_userdata( $user_id );
        if ( ! $user ) {
            return '';
        }
        $name = trim( $user->first_name . ' ' . $user->last_name );
        return empty( $name ) ? $user->display_name : $name;
    }

    /**
     * Helper to get technician names for a job (comma separated)
     */
    private function get_technician_names( $job_id ) {
        $technicians_raw = get_post_meta( $job_id, '_technician', false );
        $names = array();
        if ( ! empty( $technicians_raw ) ) {
            foreach ( $technicians_raw as $tech_value ) {
                if ( is_array( $tech_value ) ) {
                    $tech_value = reset( $tech_value );
                }
                $tech_id = intval( $tech_value );
                if ( $tech_id > 0 ) {
                    $names[] = $this->get_user_name( $tech_id );
                }
            }
        }
        return empty( $names ) ? '' : implode( ', ', $names );
    }
}