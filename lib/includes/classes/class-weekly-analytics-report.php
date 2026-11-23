<?php
/**
 * Weekly Analytics Report Generator
 *
 * Generates and sends a weekly summary email to RepairBuddy customers.
 *
 * @package computer-repair-shop
 */

defined( 'ABSPATH' ) || exit;

class WCRB_WEEKLY_ANALYTICS {

    /**
     * Instance of the email handler.
     *
     * @var WCRB_EMAILS|null
     */
    private $email_handler;

    /**
     * Job IDs already resolved for a date range, keyed "start|end".
     *
     * Several report sections ask for the same range, so the query runs once.
     *
     * @var array<string,int[]>
     */
    private $job_ids_cache = array();

    /**
     * Constructor.
     *
     * @param WCRB_EMAILS|null $email_handler Optional email handler instance.
     */
    public function __construct( $email_handler = null ) {
        $this->email_handler = $email_handler ?: new WCRB_EMAILS();
    }

    /**
     * Add or remove the weekly email schedule.
     *
     * Called by the settings save handler so ticking/unticking the option takes
     * effect immediately. Delegates to the cron helper, which is a plain
     * function so it is also usable from activation and even if this class
     * has not been instantiated.
     *
     * @param string $enabled 'on' to schedule, anything else to unschedule.
     * @return void
     */
    public static function reschedule( $enabled ) {
        if ( function_exists( 'wcrb_weekly_report_sync_cron' ) ) {
            // Normalise to the explicit contract the sync function understands;
            // an empty string from an unticked checkbox means "off".
            wcrb_weekly_report_sync_cron( ( 'on' === $enabled ) ? 'on' : 'off' );
        }
    }

    /**
     * Format a stored site-local date using the WordPress date format.
     *
     * Uses the plugin's shared helper, so the report follows the site's
     * timezone and date-format settings like every other screen.
     *
     * @param string $date Y-m-d (or a datetime string).
     * @return string
     */
    private function format_date( $date ) {
        if ( '' === (string) $date || '0000-00-00' === (string) $date ) {
            return '—';
        }

        if ( function_exists( 'wcrb_format_local_date' ) ) {
            return wcrb_format_local_date( get_option( 'date_format', 'F j, Y' ), $date );
        }

        $ts = strtotime( (string) $date );

        return ( false !== $ts ) ? date_i18n( get_option( 'date_format', 'F j, Y' ), $ts ) : (string) $date;
    }

    /**
     * Money formatted with the plugin's currency settings.
     *
     * Uses wc_cr_currency_format() rather than wc_price(): WooCommerce is
     * optional for this plugin, and wc_price() would print the *WooCommerce*
     * currency (and HTML) instead of the shop's configured one.
     *
     * @param float $amount
     * @return string
     */
    private function money( $amount ) {
        if ( function_exists( 'wc_cr_currency_format' ) ) {
            return wc_cr_currency_format( (float) $amount );
        }

        return number_format_i18n( (float) $amount, 2 );
    }

    /**
     * Short "device" line for a job: the model names of its devices.
     *
     * @param int $job_id
     * @return string
     */
    private function device_summary( $job_id ) {
        $data = get_post_meta( $job_id, '_wc_device_data', true );

        if ( ! is_array( $data ) || empty( $data ) ) {
            return '';
        }

        $names = array();

        foreach ( $data as $row ) {
            if ( empty( $row['device_post_id'] ) ) {
                continue;
            }

            $name = function_exists( 'return_device_label' )
                ? return_device_label( (int) $row['device_post_id'] )
                : get_the_title( (int) $row['device_post_id'] );

            $name = trim( wp_strip_all_tags( (string) $name ) );

            if ( '' !== $name ) {
                $names[] = $name;
            }
        }

        return implode( ', ', array_slice( $names, 0, 2 ) );
    }

    /**
     * Get weekly sales summary data for the given date range.
     *
     * One row per job whose pickup date (falling back to creation date) falls
     * inside the range, with that job's itemised totals.
     *
     * @param string $start_date Y-m-d
     * @param string $end_date   Y-m-d
     * @return array {
     *     @type array  $rows      Array of row arrays, each containing:
     *                             date, customer_info, delivery, status, payment,
     *                             parts, services, extras, tax, total
     *     @type float  $parts_total
     *     @type float  $services_total
     *     @type float  $extras_total
     *     @type float  $tax_total
     *     @type float  $grand_total
     * }
     */
    private function get_weekly_sales_data( $start_date, $end_date, $job_ids = null ) {
        if ( null === $job_ids ) {
            $job_ids = $this->get_job_ids_in_range( $start_date, $end_date );
        }

        $totals = array(
            'rows'           => array(),
            'parts_total'    => 0,
            'services_total' => 0,
            'extras_total'   => 0,
            'tax_total'      => 0,
            'grand_total'    => 0,
        );

        if ( empty( $job_ids ) ) {
            return $totals;
        }

        // One meta read for the whole batch.
        update_meta_cache( 'post', $job_ids );

        foreach ( $job_ids as $job_id ) {
            $breakdown = wcrb_calculate_order_totals( $job_id );

            if ( ! is_array( $breakdown ) ) {
                continue;
            }

            $parts    = isset( $breakdown['parts_total'] ) ? (float) $breakdown['parts_total'] : 0;
            $services = isset( $breakdown['services_total'] ) ? (float) $breakdown['services_total'] : 0;
            $extras   = isset( $breakdown['extras_total'] ) ? (float) $breakdown['extras_total'] : 0;
            $products = isset( $breakdown['products_total'] ) ? (float) $breakdown['products_total'] : 0;

            // "parts" column shows native parts plus WooCommerce products.
            $parts += $products;

            $tax = 0;
            foreach ( array( 'part_tax', 'service_tax', 'extra_tax', 'products_tax' ) as $tax_key ) {
                $tax += isset( $breakdown[ $tax_key ] ) ? (float) $breakdown[ $tax_key ] : 0;
            }

            $total = isset( $breakdown['grand_total'] ) ? (float) $breakdown['grand_total'] : ( $parts + $services + $extras + $tax );

            $status_slug   = (string) get_post_meta( $job_id, '_wc_order_status', true );
            $payment_slug  = (string) get_post_meta( $job_id, '_wc_payment_status', true );
            $pickup        = (string) get_post_meta( $job_id, '_pickup_date', true );
            $delivery      = (string) get_post_meta( $job_id, '_delivery_date', true );
            $customer_name = wcrb_get_job_customer_name( $job_id );

            if ( '' === $customer_name ) {
                $customer_name = (string) get_post_meta( $job_id, '_customer_label', true );
            }
            if ( '' === $customer_name ) {
                $customer_name = __( 'Walk-in customer', 'computer-repair-shop' );
            }

            // Device + technician lines under the customer name.
            $info_parts = array( $this->device_summary( $job_id ) );
            $job_number = $this->get_job_number( $job_id );
            $info_parts[] = '#' . $job_number;
            $tech_names = $this->get_job_technician_names( $job_id );
            if ( '' !== $tech_names ) {
                $info_parts[] = __( 'Tech', 'computer-repair-shop' ) . ': ' . $tech_names;
            }

            $totals['rows'][] = array(
                'date'          => $this->format_date( $this->job_range_date( $job_id ) ),
                'customer_info' => $customer_name . '<br>' . implode( '<br>', array_filter( $info_parts ) ),
                'delivery'      => ( '' !== $delivery ) ? $this->format_date( $delivery ) : '—',
                'status'        => ( '' !== $status_slug ) ? wc_return_status_name( $status_slug ) : '—',
                'payment'       => ( '' !== $payment_slug ) ? wc_return_payment_status( $payment_slug ) : '—',
                'parts'         => $parts,
                'services'      => $services,
                'extras'        => $extras,
                'tax'           => $tax,
                'total'         => $total,
            );

            $totals['parts_total']    += $parts;
            $totals['services_total'] += $services;
            $totals['extras_total']   += $extras;
            $totals['tax_total']      += $tax;
            $totals['grand_total']    += $total;
        }

        // Newest first, like the jobs list.
        usort(
            $totals['rows'],
            function ( $a, $b ) {
                return strtotime( $b['date'] ) <=> strtotime( $a['date'] );
            }
        );

        return $totals;
    }

    /**
     * Job display number (zero-padded), matching the jobs list.
     *
     * @param int $job_id
     * @return string
     */
    private function get_job_number( $job_id ) {
        $number = get_post_meta( $job_id, '_wcrb_job_id', true );

        if ( '' === $number || ! is_numeric( $number ) ) {
            return (string) $job_id;
        }

        return str_pad( (string) (int) $number, 4, '0', STR_PAD_LEFT );
    }

    /**
     * Technician names assigned to a job ("_technician" holds a serialized array
     * of user IDs; legacy rows may hold a single scalar).
     *
     * @param int $job_id
     * @return string Comma-separated names, or '' when unassigned.
     */
    private function get_job_technician_names( $job_id ) {
        $raw = get_post_meta( $job_id, '_technician', true );

        if ( empty( $raw ) ) {
            return '';
        }

        $ids = is_array( $raw ) ? $raw : array( $raw );
        $names = array();

        foreach ( $ids as $id ) {
            $user = get_userdata( (int) $id );
            if ( $user ) {
                $name = trim( $user->first_name . ' ' . $user->last_name );
                $names[] = ( '' !== $name ) ? $name : $user->display_name;
            }
        }

        return implode( ', ', $names );
    }

    /**
     * The date a job is counted under inside the report window.
     *
     * Prefers the pickup date, then the delivery date, then creation.
     *
     * @param int $job_id
     * @return string Y-m-d (site timezone)
     */
    private function job_range_date( $job_id ) {
        foreach ( array( '_pickup_date', '_delivery_date' ) as $key ) {
            $value = (string) get_post_meta( $job_id, $key, true );
            if ( '' !== $value && '0000-00-00' !== $value ) {
                return substr( $value, 0, 10 );
            }
        }

        return get_the_date( 'Y-m-d', $job_id );
    }

    /**
     * Generate the complete report HTML (without global header/footer).
     *
     * @param string $start_date
     * @param string $end_date
     * @return string HTML content.
     */
    public function generate_report_html( $start_date, $end_date ) {
        $data = $this->gather_report_data( $start_date, $end_date );

        ob_start();
        ?>
        <!-- ================================================ -->
        <!-- START BODY CONTENT – Insert into #body_content_inner -->
        <!-- ================================================ -->

        <!-- Report Title -->
        <h2 style="margin:0 0 5px; font-size:22px; color:#2c3e50; font-weight:600; text-align:center;"> <?php esc_html_e( 'Weekly Repair Analytics', 'computer-repair-shop' ); ?></h2>
        <p style="margin:0 0 18px; font-size:14px; color:#7f8c8d; text-align:center;">
            <?php
                echo esc_html(
                    $this->format_date( $start_date ) .
                    ' – ' .
                    $this->format_date( $end_date )
                );
            ?>
        </p>

        <!-- Summary Cards — lifetime totals, with the selected period as context -->
        <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:20px;">
          <tr>
            <td width="33%" style="padding:0 5px 0 0;" valign="top">
              <table width="100%" cellpadding="12" cellspacing="0" border="0" style="background:#ebf5fb; border-radius:8px; border:1px solid #d4e6f1;">
                <tr><td style="font-size:13px; color:#2980b9; text-transform:uppercase; letter-spacing:0.5px;"> <?php echo esc_html( $data['device_label_cards'] ); ?></td></tr>
                <tr><td style="font-size:32px; font-weight:700; color:#1f618d; line-height:1;"><?php echo esc_html( number_format_i18n( (int) $data['devices_repaired'] ) ); ?></td></tr>
                <tr><td style="font-size:12px; color:#7f8c8d;"><?php
                    /* translators: 1: number, 2: plural brand label from Settings (e.g. "Manufacturers"). */
                    echo esc_html( sprintf( __( 'Across %1$s %2$s', 'computer-repair-shop' ), number_format_i18n( (int) $data['brands_count'] ), $data['brand_label'] ) );
                ?></td></tr>
                <tr><td style="font-size:11px; color:#95a5a6; padding-top:4px;"><?php
                    /* translators: %s: number of devices in the selected period. */
                    echo esc_html( sprintf( __( '%s in this period', 'computer-repair-shop' ), number_format_i18n( (int) $data['period_devices'] ) ) );
                ?></td></tr>
              </table>
            </td>
            <td width="33%" style="padding:0 5px;" valign="top">
              <table width="100%" cellpadding="12" cellspacing="0" border="0" style="background:#eafaf1; border-radius:8px; border:1px solid #d5f5e3;">
                <tr><td style="font-size:13px; color:#27ae60; text-transform:uppercase; letter-spacing:0.5px;"> <?php esc_html_e( 'Total Revenue', 'computer-repair-shop' ); ?></td></tr>
                <tr><td style="font-size:32px; font-weight:700; color:#1e8449; line-height:1;"><?php echo esc_html( $this->money( $data['total_revenue'] ) ); ?></td></tr>
                <tr><td style="font-size:12px; color:#7f8c8d;"><?php esc_html_e( 'Excluding cancelled orders', 'computer-repair-shop' ); ?></td></tr>
                <tr><td style="font-size:11px; color:#95a5a6; padding-top:4px;"><?php
                    /* translators: %s: revenue in the selected period. */
                    echo esc_html( sprintf( __( '%s in this period', 'computer-repair-shop' ), $this->money( $data['period_revenue'] ) ) );
                ?></td></tr>
              </table>
            </td>
            <td width="33%" style="padding:0 0 0 5px;" valign="top">
              <table width="100%" cellpadding="12" cellspacing="0" border="0" style="background:#fef9e7; border-radius:8px; border:1px solid #fdebd0;">
                <tr><td style="font-size:13px; color:#f39c12; text-transform:uppercase; letter-spacing:0.5px;"> <?php esc_html_e( 'Avg. Rating', 'computer-repair-shop' ); ?></td></tr>
                <tr><td style="font-size:32px; font-weight:700; color:#d68910; line-height:1;"><?php
                    $has_reviews = ( (int) $data['review_count'] ) > 0;
                    echo $has_reviews ? esc_html( $data['avg_rating'] ) . ' ' : '—';
                ?></td></tr>
                <tr><td style="font-size:12px; color:#7f8c8d;"><?php
                    if ( $has_reviews ) {
                        /* translators: %s: total number of reviews. */
                        echo esc_html( sprintf( _n( 'From %s review', 'From %s reviews', (int) $data['review_count'], 'computer-repair-shop' ), number_format_i18n( (int) $data['review_count'] ) ) );
                    } else {
                        esc_html_e( 'No reviews yet', 'computer-repair-shop' );
                    }
                ?></td></tr>
                <tr><td style="font-size:11px; color:#95a5a6; padding-top:4px;"><?php
                    /* translators: %s: number of reviews in the selected period. */
                    echo esc_html( sprintf( __( '%s in this period', 'computer-repair-shop' ), number_format_i18n( (int) $data['period_review_count'] ) ) );
                ?></td></tr>
              </table>
            </td>
          </tr>
        </table>

        <!-- Jobs Overview — split by workflow STAGE, not raw statuses -->
        <?php
        $stage_total = 0;
        foreach ( $data['stage_rows'] as $stage_row ) {
            $stage_total += (int) $stage_row['count'];
        }

        // One accent colour per stage, matching the repair-flow stage order.
        $stage_colours = array(
            'todo'      => '#3498db',
            'inprocess' => '#f39c12',
            'review'    => '#9b59b6',
            'done'      => '#27ae60',
            'cancelled' => '#e74c3c',
        );
        ?>
        <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:25px; background:#ffffff; border:1px solid #e0e0e0; border-radius:8px;">
          <tr><td style="padding:16px 20px; border-bottom:1px solid #eeeeee; background:#f9f9f9; border-radius:8px 8px 0 0;">
            <h3 style="margin:0; font-size:16px; font-weight:600; color:#2c3e50;"> <?php esc_html_e( 'Jobs Overview', 'computer-repair-shop' ); ?></h3>
            <div style="font-size:12px; color:#7f8c8d; margin-top:2px;"><?php
                /* translators: %s: total number of jobs currently on the board. */
                echo esc_html( sprintf( _n( '%s job on the board by stage', '%s jobs on the board by stage', $stage_total, 'computer-repair-shop' ), number_format_i18n( $stage_total ) ) );
            ?> · <?php esc_html_e( 'current workload, all dates', 'computer-repair-shop' ); ?></div>
          </td></tr>
          <tr><td style="padding:18px 20px;">
            <table width="100%" cellpadding="0" cellspacing="0" border="0">
              <?php foreach ( $data['stage_rows'] as $stage_row ) :
                  $count  = (int) $stage_row['count'];
                  $pct    = ( $stage_total > 0 ) ? round( ( $count / $stage_total ) * 100 ) : 0;
                  $colour = isset( $stage_colours[ $stage_row['key'] ] ) ? $stage_colours[ $stage_row['key'] ] : '#95a5a6';
                  ?>
                <tr>
                  <td width="32%" style="padding:6px 10px 6px 0; font-size:14px; color:#555;" valign="middle">
                    <span style="display:inline-block; width:9px; height:9px; border-radius:50%; background:<?php echo esc_attr( $colour ); ?>; margin-right:7px;"></span><?php echo esc_html( $stage_row['label'] ); ?>
                  </td>
                  <td width="20%" style="padding:6px 0;" valign="middle">
                    <strong style="font-size:15px; color:#2c3e50;"><?php echo esc_html( number_format_i18n( $count ) ); ?></strong>
                    <span style="font-size:12px; color:#95a5a6;"> <?php echo esc_html( $pct ); ?>%</span>
                  </td>
                  <td width="48%" style="padding:6px 0;" valign="middle">
                    <div style="background:#f0f0f0; height:8px; border-radius:4px; overflow:hidden;">
                      <div style="background:<?php echo esc_attr( $colour ); ?>; height:8px; width:<?php echo esc_attr( $pct ); ?>%;"></div>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </table>
          </td></tr>
        </table>

        <!-- Priority Jobs (reference: job number makes the "id" line redundant) -->
        <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:25px; background:#fff; border:1px solid #e0e0e0; border-radius:8px;">
          <tr><td style="padding:16px 20px; border-bottom:1px solid #eeeeee; background:#fef5f5; border-radius:8px 8px 0 0;">
            <h3 style="margin:0; font-size:16px; font-weight:600; color:#c0392b;"> <?php esc_html_e( 'Priority Jobs', 'computer-repair-shop' ); ?></h3>
          </td></tr>
          <tr><td style="padding:8px 20px;">
            <?php if ( empty( $data['priority_jobs'] ) ) : ?>
              <p style="margin:12px 0; font-size:14px; color:#7f8c8d;"><?php esc_html_e( 'No open priority jobs in this period.', 'computer-repair-shop' ); ?></p>
            <?php else : ?>
              <table width="100%" cellpadding="0" cellspacing="0" border="0">
                <?php foreach ( $data['priority_jobs'] as $job ) : ?>
                  <tr>
                    <td style="padding:8px 6px 8px 0; width:70px;" valign="top">
                      <span style="background:<?php echo 'high' === $job['priority'] ? '#e74c3c' : ( 'low' === $job['priority'] ? '#95a5a6' : '#f39c12' ); ?>; color:#fff; padding:3px 8px; border-radius:12px; font-size:11px; font-weight:600;"><?php echo esc_html( strtoupper( $job['priority'] ) ); ?></span>
                    </td>
                    <td style="padding:8px 6px;" valign="top">
                      <strong style="font-size:14px; color:#2c3e50;">#<?php echo esc_html( $job['number'] ); ?></strong>
                      <?php if ( ! empty( $job['status'] ) ) : ?>
                        <span style="background:#eef3f7; color:#5a6b7b; padding:2px 8px; border-radius:12px; font-size:11px; margin-left:6px;"><?php echo esc_html( $job['status'] ); ?></span>
                      <?php endif; ?>
                    </td>
                    <td align="right" style="padding:8px 0;" valign="top">
                      <span style="font-size:12px; color:#7f8c8d;"><?php echo esc_html( $job['pickup'] ); ?></span>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </table>
            <?php endif; ?>
          </td></tr>
        </table>

        <!-- Upcoming Appointments — full width, 3 per row -->
        <?php
        $appointments = $data['appointments'];
        $apt_chunks   = array_chunk( $appointments, 3 );
        ?>
        <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:25px; background:#fff; border:1px solid #e0e0e0; border-radius:8px;">
          <tr><td style="padding:16px 20px; border-bottom:1px solid #eeeeee; background:#f0f8ff; border-radius:8px 8px 0 0;">
            <h3 style="margin:0; font-size:16px; font-weight:600; color:#2980b9;"> <?php esc_html_e( 'Upcoming Appointments', 'computer-repair-shop' ); ?></h3>
          </td></tr>
          <tr><td style="padding:16px 20px;">
            <?php if ( empty( $appointments ) ) : ?>
              <p style="margin:4px 0; font-size:14px; color:#7f8c8d;"><?php esc_html_e( 'No appointments in this period.', 'computer-repair-shop' ); ?></p>
            <?php else : ?>
              <?php foreach ( $apt_chunks as $chunk ) : ?>
                <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:14px;">
                  <tr valign="top">
                    <?php foreach ( $chunk as $apt ) : ?>
                      <td width="33.33%" style="padding:0 8px;" valign="top">
                        <table width="100%" cellpadding="12" cellspacing="0" border="0" style="background:#fafcfd; border:1px solid #e8eff4; border-radius:6px;">
                          <tr><td style="padding-bottom:6px;">
                            <strong style="font-size:13px; color:#2c3e50;"><?php echo esc_html( $apt['id'] ); ?></strong><br>
                            <span style="background:#3498db; color:#fff; padding:2px 8px; border-radius:12px; font-size:10px; display:inline-block; margin-top:4px;"><?php echo esc_html( $apt['status'] ); ?></span>
                          </td></tr>
                          <tr><td style="padding:3px 0; font-size:12px; color:#555;"> <?php echo esc_html( $apt['datetime'] ); ?></td></tr>
                          <tr><td style="padding:3px 0; font-size:12px; color:#555;"> <?php echo esc_html( $apt['type'] ); ?></td></tr>
                          <tr><td style="padding:3px 0; font-size:12px; color:#555;"> <?php echo esc_html( $apt['customer'] ); ?><?php if ( ! empty( $apt['phone'] ) ) : ?> · <?php echo esc_html( $apt['phone'] ); ?><?php endif; ?></td></tr>
                          <tr><td style="padding:3px 0; font-size:12px; color:#555;"> <?php echo esc_html( $apt['tech'] ); ?></td></tr>
                          <?php if ( ! empty( $apt['job_number'] ) && '—' !== $apt['job_number'] ) : ?>
                            <tr><td style="padding:3px 0; font-size:12px; color:#7f8c8d;"><?php esc_html_e( 'Job', 'computer-repair-shop' ); ?> #<?php echo esc_html( $apt['job_number'] ); ?></td></tr>
                          <?php endif; ?>
                          <?php if ( '' !== (string) $apt['note'] ) : ?>
                            <tr><td style="padding:6px 0 0; font-size:11px; color:#7f8c8d; font-style:italic;">“<?php echo esc_html( wp_trim_words( $apt['note'], 12, '…' ) ); ?>”</td></tr>
                          <?php endif; ?>
                        </table>
                      </td>
                    <?php endforeach; ?>

                    <?php
                    // Pad an incomplete row so the cards keep an even width.
                    for ( $pad = count( $chunk ); $pad < 3; $pad++ ) :
                        ?>
                        <td width="33.33%" style="padding:0 8px;"></td>
                    <?php endfor; ?>
                  </tr>
                </table>
              <?php endforeach; ?>
            <?php endif; ?>
          </td></tr>
        </table>

        <!-- Estimates Overview — all-time totals, selected period underneath -->
        <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:25px; background:#ffffff; border:1px solid #e0e0e0; border-radius:8px;">
          <tr><td style="padding:16px 20px; border-bottom:1px solid #eeeeee; background:#fdf2e9; border-radius:8px 8px 0 0;">
            <h3 style="margin:0; font-size:16px; font-weight:600; color:#d35400;"> <?php esc_html_e( 'Estimates Overview', 'computer-repair-shop' ); ?></h3>
            <div style="font-size:12px; color:#7f8c8d; margin-top:2px;"><?php
                $est_total = (int) $data['estimates']['sent'];
                /* translators: %s: total number of estimates. */
                echo esc_html( sprintf( _n( '%s estimate in total', '%s estimates in total', $est_total, 'computer-repair-shop' ), number_format_i18n( $est_total ) ) );
            ?> · <?php esc_html_e( 'all dates', 'computer-repair-shop' ); ?></div>
          </td></tr>
          <tr><td style="padding:20px;">
            <table width="100%" cellpadding="0" cellspacing="0" border="0">
              <tr>
                <?php
                $est_cards = array(
                    'sent'     => array( __( 'Sent', 'computer-repair-shop' ), '#2c3e50' ),
                    'pending'  => array( __( 'Awaiting Reply', 'computer-repair-shop' ), '#f39c12' ),
                    'approved' => array( __( 'Approved', 'computer-repair-shop' ), '#27ae60' ),
                    'rejected' => array( __( 'Rejected', 'computer-repair-shop' ), '#e74c3c' ),
                );
                foreach ( $est_cards as $est_key => $est_meta ) :
                    $est_all    = (int) $data['estimates'][ $est_key ];
                    $est_period = (int) $data['estimates_period'][ $est_key ];
                    ?>
                  <td width="25%" style="text-align:center; vertical-align:top;">
                    <div style="font-size:26px; font-weight:700; color:<?php echo esc_attr( $est_meta[1] ); ?>;"><?php echo esc_html( number_format_i18n( $est_all ) ); ?></div>
                    <div style="font-size:13px; color:#7f8c8d;"><?php echo esc_html( $est_meta[0] ); ?></div>
                    <div style="font-size:11px; color:#95a5a6; margin-top:4px;"><?php
                        /* translators: %s: number of estimates in the selected period. */
                        echo esc_html( sprintf( __( '%s in this period', 'computer-repair-shop' ), number_format_i18n( $est_period ) ) );
                    ?></div>
                  </td>
                <?php endforeach; ?>
              </tr>
            </table>
          </td></tr>
        </table>

        <!-- Jobs By Technicians -->
        <?php if ( empty( $data['technicians'] ) ) : ?>
          <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:25px; background:#ffffff; border:1px solid #e0e0e0; border-radius:8px;">
            <tr><td style="padding:16px 20px; border-bottom:1px solid #eeeeee; background:#f4f6f7; border-radius:8px 8px 0 0;"><h3 style="margin:0; font-size:16px; font-weight:600;"> <?php esc_html_e( 'Jobs By Technician', 'computer-repair-shop' ); ?></h3></td></tr>
            <tr><td style="padding:20px; font-size:14px; color:#7f8c8d;"><?php esc_html_e( 'No technician activity in this period.', 'computer-repair-shop' ); ?></td></tr>
          </table>
        <?php else : ?>
        <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:25px;">
          <tr>
            <?php $i = 0; foreach ( $data['technicians'] as $tech ) : $i++; ?>
              <td width="48%" valign="top" style="padding-<?php echo $i % 2 == 1 ? 'right' : 'left'; ?>:2%;">
                <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#fff; border:1px solid #e0e0e0; border-radius:8px;">
                  <tr><td style="padding:16px 20px; border-bottom:1px solid #eeeeee; background:#f4f6f7;"><h3 style="margin:0; font-size:16px; font-weight:600;"> <?php echo esc_html( sprintf( /* translators: %s: technician name */ __( 'Tech: %s', 'computer-repair-shop' ), $tech['name'] ) ); ?></h3></td></tr>
                  <tr><td style="padding:16px 20px;">
                    <table width="100%" style="font-size:14px;">
                      <tr><td><?php esc_html_e( 'In Progress', 'computer-repair-shop' ); ?>:</td><td align="right"><strong><?php echo esc_html( $tech['in_progress'] ); ?></strong></td></tr>
                      <tr><td><?php esc_html_e( 'Delivered', 'computer-repair-shop' ); ?>:</td><td align="right"><strong><?php echo esc_html( $tech['delivered'] ); ?></strong></td></tr>
                      <tr><td><?php esc_html_e( 'Cancelled', 'computer-repair-shop' ); ?>:</td><td align="right"><strong><?php echo esc_html( $tech['cancelled'] ); ?></strong></td></tr>
                      <tr><td><?php esc_html_e( 'New Orders', 'computer-repair-shop' ); ?>:</td><td align="right"><strong><?php echo esc_html( $tech['new_orders'] ); ?></strong></td></tr>
                      <tr><td colspan="2"><hr style="border-top:1px dashed #ccc; margin:10px 0;"></td></tr>
                      <tr><td> <?php esc_html_e( 'Hours Logged', 'computer-repair-shop' ); ?>:</td><td align="right"><strong><?php echo esc_html( sprintf(/* translators: %s: hours logged */ __( '%s hrs', 'computer-repair-shop' ), $tech['hours'] ) ); ?></strong></td></tr>
                      <tr><td> <?php esc_html_e( 'Rate', 'computer-repair-shop' ); ?>:</td><td align="right"><strong><?php echo esc_html( sprintf(/* translators: %s: hourly rate */ __( '%s/hr', 'computer-repair-shop' ), $this->money( $tech['rate'] ) ) ); ?></strong></td></tr>
                    </table>
                  </td></tr>
                </table>
              </td>
              <?php
              // Close the row after every second card, and after the last one
              // when the count is odd (otherwise the row/tags stay unbalanced).
              if ( $i % 2 == 0 ) :
                  ?>
                  </tr><tr>
                  <?php
              endif;
              ?>
            <?php endforeach; ?>
          </tr>
        </table>
        <?php endif; ?>

        <!-- Sales Summary -->
        <?php $sales_data = $this->get_weekly_sales_data( $start_date, $end_date ); ?>
        <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:25px; background:#ffffff; border:1px solid #e0e0e0; border-radius:8px;">
        <tr><td style="padding:16px 20px; border-bottom:1px solid #eeeeee; background:#f4f6f7; border-radius:8px 8px 0 0;">
            <h3 style="margin:0; font-size:16px; font-weight:600; color:#2c3e50;"> <?php esc_html_e( 'Sales Summary', 'computer-repair-shop' ); ?></h3>
            <div style="font-size:12px; color:#7f8c8d; margin-top:2px;"><?php
                /* translators: %s: number of jobs. */
                echo esc_html( sprintf( _n( '%s job', '%s jobs', count( $sales_data['rows'] ), 'computer-repair-shop' ), number_format_i18n( count( $sales_data['rows'] ) ) ) );
            ?></div>
        </td></tr>
        <tr><td style="padding:16px 20px;">
            <?php if ( empty( $sales_data['rows'] ) ) : ?>
                <p style="margin:4px 0; font-size:14px; color:#7f8c8d;"><?php esc_html_e( 'No jobs in this period.', 'computer-repair-shop' ); ?></p>
            <?php else : ?>
            <table class="invoice-items" width="100%" cellpadding="6" cellspacing="0" border="0" style="border-collapse:collapse; font-size:12px;">
            <thead>
                <tr class="heading special_head" style="background:#f4f6f7; border-bottom:2px solid #e0e0e0;">
                <th align="left" style="padding:7px 6px; color:#5a6b7b;"><?php esc_html_e( 'Date', 'computer-repair-shop' ); ?></th>
                <th align="left" style="padding:7px 6px; color:#5a6b7b;"><?php
                    /* translators: %s: plural device label from Settings (e.g. "Models"). */
                    echo esc_html( sprintf( __( 'Customer / %s', 'computer-repair-shop' ), $data['device_type_label'] ) );
                ?></th>
                <th align="left" style="padding:7px 6px; color:#5a6b7b;"><?php esc_html_e( 'Status', 'computer-repair-shop' ); ?></th>
                <th align="left" style="padding:7px 6px; color:#5a6b7b;"><?php esc_html_e( 'Payment', 'computer-repair-shop' ); ?></th>
                <th align="right" style="padding:7px 6px; color:#5a6b7b;"><?php esc_html_e( 'Parts', 'computer-repair-shop' ); ?></th>
                <th align="right" style="padding:7px 6px; color:#5a6b7b;"><?php esc_html_e( 'Services', 'computer-repair-shop' ); ?></th>
                <th align="right" style="padding:7px 6px; color:#5a6b7b;"><?php esc_html_e( 'Extras', 'computer-repair-shop' ); ?></th>
                <th align="right" style="padding:7px 6px; color:#5a6b7b;"><?php esc_html_e( 'Tax', 'computer-repair-shop' ); ?></th>
                <th align="right" style="padding:7px 6px; color:#5a6b7b;"><?php esc_html_e( 'Total', 'computer-repair-shop' ); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ( $sales_data['rows'] as $row ) : ?>
                <tr class="item-row wc_extra_row" style="border-bottom:1px solid #eef1f3;">
                    <td style="padding:7px 6px; white-space:nowrap; color:#555;"><?php echo esc_html( $row['date'] ); ?></td>
                    <td style="padding:7px 6px; color:#555;"><?php echo wp_kses_post( nl2br( $row['customer_info'] ) ); ?></td>
                    <td style="padding:7px 6px;"><span style="background:#eef3f7; color:#5a6b7b; padding:2px 7px; border-radius:10px; font-size:11px; white-space:nowrap;"><?php echo esc_html( $row['status'] ); ?></span></td>
                    <td style="padding:7px 6px; white-space:nowrap; color:#555;"><?php echo esc_html( $row['payment'] ); ?></td>
                    <td align="right" style="padding:7px 6px; color:#555;"><?php echo esc_html( $this->money( $row['parts'] ) ); ?></td>
                    <td align="right" style="padding:7px 6px; color:#555;"><?php echo esc_html( $this->money( $row['services'] ) ); ?></td>
                    <td align="right" style="padding:7px 6px; color:#555;"><?php echo esc_html( $this->money( $row['extras'] ) ); ?></td>
                    <td align="right" style="padding:7px 6px; color:#555;"><?php echo esc_html( $this->money( $row['tax'] ) ); ?></td>
                    <td align="right" style="padding:7px 6px;"><strong style="color:#2c3e50;"><?php echo esc_html( $this->money( $row['total'] ) ); ?></strong></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr style="border-top:2px solid #e0e0e0; background:#fafbfc;">
                    <th align="left" colspan="4" style="padding:9px 6px; font-size:13px; color:#2c3e50;"><?php esc_html_e( 'Totals', 'computer-repair-shop' ); ?></th>
                    <th align="right" style="padding:9px 6px; color:#2c3e50;"><?php echo esc_html( $this->money( $sales_data['parts_total'] ) ); ?></th>
                    <th align="right" style="padding:9px 6px; color:#2c3e50;"><?php echo esc_html( $this->money( $sales_data['services_total'] ) ); ?></th>
                    <th align="right" style="padding:9px 6px; color:#2c3e50;"><?php echo esc_html( $this->money( $sales_data['extras_total'] ) ); ?></th>
                    <th align="right" style="padding:9px 6px; color:#2c3e50;"><?php echo esc_html( $this->money( $sales_data['tax_total'] ) ); ?></th>
                    <th align="right" style="padding:9px 6px; color:#1e8449; font-size:13px;"><?php echo esc_html( $this->money( $sales_data['grand_total'] ) ); ?></th>
                </tr>
            </tfoot>
            </table>
            <?php endif; ?>
        </td></tr>
        </table>

        <!-- Appointments by type + Expenses -->
        <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:25px;">
          <tr valign="top">
            <td width="48%" valign="top" style="padding-right:2%;">
              <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#fff; border:1px solid #e0e0e0; border-radius:8px;">
                <tr><td style="padding:16px 20px; border-bottom:1px solid #eeeeee; background:#e8f8f5; border-radius:8px 8px 0 0;"><h3 style="margin:0; font-size:16px; font-weight:600;"> <?php esc_html_e( 'Appointments by Type', 'computer-repair-shop' ); ?></h3></td></tr>
                <tr><td style="padding:16px 20px;">
                  <?php
                  // Labels come from the appointment types configured in the plugin.
                  $apt_total = array_sum( $data['appointment_types'] );
                  ?>
                  <?php if ( 0 === (int) $apt_total ) : ?>
                    <p style="margin:4px 0; font-size:14px; color:#7f8c8d;"><?php esc_html_e( 'No appointments in this period.', 'computer-repair-shop' ); ?></p>
                  <?php else : ?>
                    <table width="100%" style="font-size:14px;">
                      <?php foreach ( $data['appointment_types'] as $type_slug => $type_count ) :
                          $type_label = isset( $data['appointment_type_labels'][ $type_slug ] ) ? $data['appointment_type_labels'][ $type_slug ] : ucfirst( $type_slug );
                          ?>
                        <tr>
                          <td style="padding:4px 0;"><?php echo esc_html( $type_label ); ?></td>
                          <td align="right" style="padding:4px 0;"><strong><?php echo esc_html( number_format_i18n( (int) $type_count ) ); ?></strong></td>
                        </tr>
                      <?php endforeach; ?>
                      <tr><td colspan="2" style="padding-top:8px;"><hr style="border:0; border-top:1px dashed #ddd; margin:0;"></td></tr>
                      <tr><td style="padding:6px 0;"><strong><?php esc_html_e( 'Total', 'computer-repair-shop' ); ?></strong></td><td align="right" style="padding:6px 0;"><strong><?php echo esc_html( number_format_i18n( (int) $apt_total ) ); ?></strong></td></tr>
                    </table>
                  <?php endif; ?>
                </td></tr>
              </table>
            </td>
            <td width="48%" valign="top" style="padding-left:2%;">
              <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#fff; border:1px solid #e0e0e0; border-radius:8px;">
                <tr><td style="padding:16px 20px; border-bottom:1px solid #eeeeee; background:#fdedec; border-radius:8px 8px 0 0;"><h3 style="margin:0; font-size:16px; font-weight:600;"> <?php esc_html_e( 'Expenses', 'computer-repair-shop' ); ?></h3></td></tr>
                <tr><td style="padding:16px 20px;">
                  <?php if ( empty( $data['expenses'] ) ) : ?>
                    <p style="margin:4px 0; font-size:14px; color:#7f8c8d;"><?php esc_html_e( 'No expenses recorded in this period.', 'computer-repair-shop' ); ?></p>
                  <?php else : ?>
                    <table width="100%" style="font-size:14px;">
                      <?php foreach ( $data['expenses'] as $category => $amount ) : ?>
                        <tr><td style="padding:4px 0;"><?php echo esc_html( $category ); ?></td><td align="right" style="padding:4px 0;"><strong><?php echo esc_html( $this->money( $amount ) ); ?></strong></td></tr>
                      <?php endforeach; ?>
                      <tr><td colspan="2" style="padding-top:8px;"><hr style="border:0; border-top:1px dashed #ddd; margin:0;"></td></tr>
                      <tr><td style="padding:6px 0;"><strong><?php esc_html_e( 'Total Expenses', 'computer-repair-shop' ); ?></strong></td><td align="right" style="padding:6px 0;"><strong style="color:#c0392b;"><?php echo esc_html( $this->money( $data['total_expenses'] ) ); ?></strong></td></tr>
                    </table>
                  <?php endif; ?>
                </td></tr>
              </table>
            </td>
          </tr>
        </table>

        <!-- Recent Reviews -->
        <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:25px; background:#ffffff; border:1px solid #e0e0e0; border-radius:8px;">
          <tr><td style="padding:16px 20px; border-bottom:1px solid #eeeeee; background:#fef9e7;"><h3 style="margin:0; font-size:16px; font-weight:600;"> <?php esc_html_e( 'Recent Reviews', 'computer-repair-shop' ); ?></h3></td></tr>
          <tr><td style="padding:20px;">
            <?php if ( empty( $data['reviews'] ) ) : ?>
              <p style="margin:4px 0; font-size:14px; color:#7f8c8d;"><?php esc_html_e( 'No reviews received in this period.', 'computer-repair-shop' ); ?></p>
            <?php else : ?>
            <table width="100%">
              <?php foreach ( $data['reviews'] as $review ) : ?>
                <tr><td style="padding-bottom:12px;">
                  <span style="font-weight:600;"><?php echo esc_html( $review['author'] ); ?></span>
                  <span style="color:#f1c40f;"><?php echo esc_html( str_repeat( '★', (int) $review['rating'] ) . str_repeat( '☆', 5 - (int) $review['rating'] ) ); ?></span><br>
                  <span style="font-size:13px; color:#555;">“<?php echo esc_html( $review['content'] ); ?>”</span>
                </td></tr>
              <?php endforeach; ?>
            </table>
            <?php endif; ?>
          </td></tr>
        </table>

        <!-- Promo / Maintenance Reminder -->
        <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:25px;">
          <tr><td style="background:#d6eaf8; border-radius:8px; padding:18px 20px;">
            <table width="100%">
              <tr>
                <td width="70%" style="font-size:15px; color:#1a5276;">
                  <strong> <?php esc_html_e( 'Set up maintenance reminders', 'computer-repair-shop' ); ?></strong> <?php esc_html_e( 'and bring customers back automatically!', 'computer-repair-shop' ); ?><br>
                  <span style="font-size:13px;"><?php esc_html_e( 'Learn how in this quick video', 'computer-repair-shop' ); ?> →</span>
                </td>
                <td width="30%" align="right">
                  <a href="https://youtu.be/z8Eghkk2GSg" style="background:#2980b9; color:#ffffff; text-decoration:none; padding:10px 18px; border-radius:30px; font-weight:600; font-size:13px; display:inline-block;"><?php esc_html_e( 'Watch Now', 'computer-repair-shop' ); ?></a>
                </td>
              </tr>
            </table>
          </td></tr>
        </table>

        <!-- Leave a Review CTA -->
        <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:10px;">
          <tr><td align="center" style="padding:15px; background:#f8f9fa; border-radius:8px;">
            <p style="margin:0 0 5px; font-size:14px; color:#2c3e50;"> <?php esc_html_e( 'Love RepairBuddy? Help us improve by leaving a review!', 'computer-repair-shop' ); ?></p>
            <a href="https://wordpress.org/support/plugin/computer-repair-shop/reviews/#new-post" style="color:#e67e22; font-weight:600; text-decoration:underline;"><?php esc_html_e( 'Leave a Review on WordPress.org', 'computer-repair-shop' ); ?></a>
          </td></tr>
        </table>

        <?php $this->render_upgrade_footer(); ?>

        <!-- ================================================ -->
        <!-- END BODY CONTENT -->
        <!-- ================================================ -->
        <?php
        return ob_get_clean();
    }

    /**
     * Upgrade prompt shown in the report footer on free installs.
     *
     * The weekly report itself is available on every license; this is the
     * gentle nudge toward the Pro features (advanced reports, P&L, technician
     * performance, scheduled delivery) that sit alongside it.
     *
     * @return void
     */
    private function render_upgrade_footer() {
        if ( function_exists( 'wc_rs_license_state' ) && wc_rs_license_state() ) {
            return; // Pro installs already have everything.
        }

        $pro_url     = defined( 'REPAIRBUDDY_PRO_URL' ) ? REPAIRBUDDY_PRO_URL : 'https://repairbuddycrm.com/pricing/';
        $features_url = 'https://repairbuddycrm.com/repairbuddy-features/';
        ?>
        <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:10px;">
          <tr><td style="background:#fff8e6; border:1px solid #f3d9a4; border-radius:8px; padding:18px 20px;">
            <table width="100%" cellpadding="0" cellspacing="0" border="0">
              <tr>
                <td width="65%" valign="middle" style="font-size:14px; color:#7a5b18; line-height:1.5;">
                  <strong style="font-size:15px; color:#8a6512;"> <?php esc_html_e( 'Get more from RepairBuddy', 'computer-repair-shop' ); ?></strong><br>
                  <?php esc_html_e( 'Better repair job management and deeper reports: profit and loss, outstanding balances, technician performance, scheduled delivery and more.', 'computer-repair-shop' ); ?>
                </td>
                <td width="35%" align="right" valign="middle">
                  <a href="<?php echo esc_url( $pro_url ); ?>" target="_blank" rel="noopener" style="background:#e67e22; color:#ffffff; text-decoration:none; padding:10px 20px; border-radius:30px; font-weight:600; font-size:13px; display:inline-block; margin-bottom:6px;"><?php esc_html_e( 'Upgrade to Pro', 'computer-repair-shop' ); ?></a><br>
                  <a href="<?php echo esc_url( $features_url ); ?>" target="_blank" rel="noopener" style="color:#8a6512; font-size:12px; text-decoration:underline;"><?php esc_html_e( 'See what Pro includes', 'computer-repair-shop' ); ?></a>
                </td>
              </tr>
            </table>
          </td></tr>
        </table>
        <?php
    }

    /**
     * Gather all data needed for the report from the live database.
     *
     * @param string $start_date Y-m-d
     * @param string $end_date   Y-m-d
     * @return array Structured data for the template.
     */
    private function gather_report_data( $start_date, $end_date ) {
        $job_ids = $this->get_job_ids_in_range( $start_date, $end_date );
        $stages  = $this->count_jobs_by_stage( $job_ids );

        // Lifetime totals for the three headline cards: they answer "what has
        // this shop done overall", not "what happened in this date range".
        $all_device_ids = $this->get_all_device_ids();

        return array(
            'devices_repaired'      => count( $all_device_ids ),
            'brands_count'          => $this->count_brands_from_ids( $all_device_ids ),
            'total_revenue'         => $this->sum_all_job_revenue(),
            'avg_rating'            => $this->average_rating_all(),
            'review_count'          => $this->count_reviews_all(),

            // Period figures, shown as the supporting line under each card.
            'period_jobs'           => count( $job_ids ),
            'period_revenue'        => $this->sum_job_revenue( $job_ids ),
            'period_review_count'   => $this->count_reviews( $start_date, $end_date ),
            'period_devices'        => $this->count_devices_repaired( $job_ids ),

            'jobs' => array(
                'new'         => $stages['todo'],
                'in_process'  => $stages['inprocess'],
                'review'      => $stages['review'],
                'delivered'   => $stages['done'],
                'cancelled'   => $stages['cancelled'],
            ),

            // Full stage breakdown (key, label, count) so the template follows
            // the stage names configured under Settings instead of hardcoding.
            // This is a LIVE workload snapshot across every job, not just the
            // ones dated inside the report range: "how much work is on the
            // board right now" is what the stage split is for.
            'stage_rows'        => $this->get_stage_rows(),
            'device_type_label' => $this->device_type_label(),
            'brand_label'       => $this->brand_label(),
            // Card title: "{Models} Repaired" using the shop's own wording.
            'device_label_cards' => $this->device_repaired_label(),

            'priority_jobs' => $this->get_priority_jobs(),
            'appointments'  => $this->get_appointments( $start_date, $end_date ),

            // All-time estimate totals (the headline figures).
            'estimates' => $this->get_estimate_counts(),
            // Same breakdown limited to the selected period (the sub-line).
            'estimates_period' => $this->get_estimate_counts( $start_date, $end_date ),

            'technicians' => $this->get_technician_rows( $job_ids, $start_date, $end_date ),

            'appointment_types' => $this->get_appointment_type_counts( $start_date, $end_date ),
            'appointment_type_labels' => $this->appointment_type_labels(),

            'expenses'       => $this->get_expenses( $start_date, $end_date ),
            'total_expenses' => $this->get_total_expenses( $start_date, $end_date ),

            'reviews' => $this->get_recent_reviews( $start_date, $end_date ),
        );
    }

    // ------------------------------------------------------------------
    // Data source helpers
    // ------------------------------------------------------------------

    /**
     * Job IDs counted in the report window, newest first.
     *
     * A job belongs to the window when its pickup date, else delivery date,
     * else creation date falls inside it.
     *
     * @param string $start_date Y-m-d
     * @param string $end_date   Y-m-d
     * @return int[]
     */
    private function get_job_ids_in_range( $start_date, $end_date ) {
        if ( isset( $this->job_ids_cache[ $start_date . '|' . $end_date ] ) ) {
            return $this->job_ids_cache[ $start_date . '|' . $end_date ];
        }

        global $wpdb;

        $start = $start_date . ' 00:00:00';
        $end   = $end_date . ' 23:59:59';

        // Match on pickup/delivery meta when present, otherwise the post date.
        $sql = $wpdb->prepare(
            "SELECT DISTINCT p.ID
               FROM {$wpdb->posts} p
               LEFT JOIN {$wpdb->postmeta} pu ON pu.post_id = p.ID AND pu.meta_key = '_pickup_date'
               LEFT JOIN {$wpdb->postmeta} dl ON dl.post_id = p.ID AND dl.meta_key = '_delivery_date'
              WHERE p.post_type = 'rep_jobs'
                AND p.post_status NOT IN ('trash', 'auto-draft')
                AND (
                      ( pu.meta_value IS NOT NULL AND pu.meta_value <> '' AND pu.meta_value <> '0000-00-00'
                        AND DATE(pu.meta_value) BETWEEN %s AND %s )
                   OR ( ( pu.meta_value IS NULL OR pu.meta_value = '' OR pu.meta_value = '0000-00-00' )
                        AND dl.meta_value IS NOT NULL AND dl.meta_value <> '' AND dl.meta_value <> '0000-00-00'
                        AND DATE(dl.meta_value) BETWEEN %s AND %s )
                   OR ( ( pu.meta_value IS NULL OR pu.meta_value = '' OR pu.meta_value = '0000-00-00' )
                        AND ( dl.meta_value IS NULL OR dl.meta_value = '' OR dl.meta_value = '0000-00-00' )
                        AND p.post_date BETWEEN %s AND %s )
                )
              ORDER BY p.post_date DESC",
            $start_date,
            $end_date,
            $start_date,
            $end_date,
            $start,
            $end
        );

        $ids = $wpdb->get_col( $sql ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared

        $ids = array_map( 'intval', (array) $ids );

        $this->job_ids_cache[ $start_date . '|' . $end_date ] = $ids;

        return $ids;
    }

    /**
     * Count jobs per workflow stage.
     *
     * Stages come from the job-status table (todo/inprocess/review/done/
     * cancelled), so custom statuses a shop adds are counted correctly.
     * Statuses missing from that table (legacy slugs) fall back to a
     * sensible bucket so nothing silently disappears from the totals.
     *
     * @param int[] $job_ids
     * @return array{todo:int,inprocess:int,review:int,done:int,cancelled:int}
     */
    private function count_jobs_by_stage( $job_ids ) {
        $counts = array(
            'todo'      => 0,
            'inprocess' => 0,
            'review'    => 0,
            'done'      => 0,
            'cancelled' => 0,
        );

        if ( empty( $job_ids ) ) {
            return $counts;
        }

        foreach ( $job_ids as $job_id ) {
            $slug  = (string) get_post_meta( $job_id, '_wc_order_status', true );
            $stage = wcrb_status_stage( $slug );

            // Legacy slugs (e.g. 'new') are not in the status table.
            if ( '' === $stage ) {
                $stage = $this->guess_stage_from_slug( $slug );
            }

            if ( isset( $counts[ $stage ] ) ) {
                $counts[ $stage ]++;
            }
        }

        return $counts;
    }

    /**
     * Ordered stage rows for the report: key, configured label and count.
     *
     * Counts EVERY job on the board (not only those dated inside the report
     * range) so the stage split is a live workload snapshot.
     *
     * Labels come from wcrb_repair_flow_stages(), which honours the stage
     * names a shop has set under Settings (falling back to To Do / In Process
     * / In Review / Done / Cancelled).
     *
     * @return array<int,array{key:string,label:string,count:int}>
     */
    private function get_stage_rows() {
        $counts = $this->count_all_jobs_by_stage();
        $stages = function_exists( 'wcrb_repair_flow_stages' ) ? wcrb_repair_flow_stages() : array();

        if ( empty( $stages ) ) {
            $stages = array(
                'todo'      => array( 'label' => __( 'To Do', 'computer-repair-shop' ) ),
                'inprocess' => array( 'label' => __( 'In Process', 'computer-repair-shop' ) ),
                'review'    => array( 'label' => __( 'In Review', 'computer-repair-shop' ) ),
                'done'      => array( 'label' => __( 'Done', 'computer-repair-shop' ) ),
                'cancelled' => array( 'label' => __( 'Cancelled', 'computer-repair-shop' ) ),
            );
        }

        $rows = array();

        foreach ( $stages as $key => $stage ) {
            $rows[] = array(
                'key'   => $key,
                'label' => isset( $stage['label'] ) ? wp_strip_all_tags( $stage['label'] ) : ucfirst( $key ),
                'count' => isset( $counts[ $key ] ) ? (int) $counts[ $key ] : 0,
            );
        }

        return $rows;
    }

    /**
     * Count of all jobs currently in each workflow stage.
     *
     * A single grouped query over the job-status meta (trash/auto-draft
     * excluded), resolved through the stage map. Legacy statuses that are not
     * in the status table are bucketed by guess_stage_from_slug().
     *
     * @return array<string,int> Stage key => job count.
     */
    private function count_all_jobs_by_stage() {
        global $wpdb;

        $counts = array(
            'todo'      => 0,
            'inprocess' => 0,
            'review'    => 0,
            'done'      => 0,
            'cancelled' => 0,
        );

        $rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            "SELECT COALESCE(NULLIF(m.meta_value, ''), '') AS status_slug, COUNT(*) AS c
               FROM {$wpdb->posts} p
               LEFT JOIN {$wpdb->postmeta} m
                      ON m.post_id = p.ID AND m.meta_key = '_wc_order_status'
              WHERE p.post_type = 'rep_jobs'
                AND p.post_status NOT IN ('trash', 'auto-draft')
              GROUP BY status_slug"
        );

        if ( empty( $rows ) ) {
            return $counts;
        }

        foreach ( $rows as $row ) {
            $slug  = (string) $row->status_slug;
            $stage = wcrb_status_stage( $slug );

            if ( '' === $stage ) {
                $stage = $this->guess_stage_from_slug( $slug );
            }

            if ( isset( $counts[ $stage ] ) ) {
                $counts[ $stage ] += (int) $row->c;
            }
        }

        return $counts;
    }

    /**
     * Title for the "Devices Repaired" summary card.
     *
     * Uses the shop's plural device label from Settings ("Models Repaired"),
     * so a shop that calls them Models, Vehicles or Equipment sees its own
     * wording instead of the literal "Devices".
     *
     * @return string
     */
    private function device_repaired_label() {
        /* translators: %s: plural device label from Settings (e.g. "Models"). */
        return sprintf( __( '%s Repaired', 'computer-repair-shop' ), $this->device_type_label() );
    }

    /**
     * The plural brand label the shop has saved in Settings
     * ("Manufacturers" on this install).
     *
     * Matches the plugin convention used in class-devices.php:
     * wc_device_brand_label_plural, falling back to "Brands".
     *
     * @return string
     */
    private function brand_label() {
        $plural = get_option( 'wc_device_brand_label_plural' );

        if ( is_string( $plural ) && '' !== trim( $plural ) ) {
            return trim( $plural );
        }

        return __( 'Brands', 'computer-repair-shop' );
    }

    /**
     * The plural device label the shop has saved in Settings.
     *
     * Reads wc_device_label_plural directly, the same way the rest of the
     * plugin does (see wc_devices.php, class-devices.php, class-rb_myaccount.php).
     * The plural is a separate setting, so it must never be derived from the
     * singular by appending an "s" — a shop that saves "Model"/"Models" or
     * "Device"/"Equipment" gets exactly what it typed.
     *
     * @return string
     */
    private function device_type_label() {
        $plural = get_option( 'wc_device_label_plural' );

        if ( is_string( $plural ) && '' !== trim( $plural ) ) {
            return trim( $plural );
        }

        return __( 'Devices', 'computer-repair-shop' );
    }

    /**
     * Best-effort stage for a status slug that is not in the status table.
     *
     * @param string $slug
     * @return string
     */
    private function guess_stage_from_slug( $slug ) {
        $slug = strtolower( (string) $slug );

        if ( '' === $slug ) {
            return 'todo';
        }
        if ( false !== strpos( $slug, 'cancel' ) ) {
            return 'cancelled';
        }
        if ( false !== strpos( $slug, 'deliver' ) || false !== strpos( $slug, 'ship' ) || false !== strpos( $slug, 'complete' ) ) {
            return 'done';
        }
        if ( false !== strpos( $slug, 'new' ) || false !== strpos( $slug, 'quote' ) ) {
            return 'todo';
        }

        return 'inprocess';
    }

    /**
     * Distinct devices on the jobs in range.
     *
     * @param int[] $job_ids
     * @return int
     */
    private function count_devices_repaired( $job_ids ) {
        $devices = array();

        foreach ( $job_ids as $job_id ) {
            foreach ( $this->get_job_device_ids( $job_id ) as $device_id ) {
                $devices[ (string) $device_id ] = true;
            }
        }

        return count( $devices );
    }

    /**
     * Distinct brands across the devices on the jobs in range.
     *
     * @param int[] $job_ids
     * @return int
     */
    private function count_brands( $job_ids ) {
        $devices = array();

        foreach ( $job_ids as $job_id ) {
            foreach ( $this->get_job_device_ids( $job_id ) as $device_id ) {
                $devices[ (string) $device_id ] = true;
            }
        }

        return $this->count_brands_from_ids( array_keys( $devices ) );
    }

    /**
     * Distinct brand terms across a list of device post IDs.
     *
     * @param int[] $device_ids
     * @return int
     */
    private function count_brands_from_ids( $device_ids ) {
        if ( empty( $device_ids ) ) {
            return 0;
        }

        $brands   = array();
        $taxonomy = $this->device_brand_taxonomy();

        foreach ( $device_ids as $device_id ) {
            $terms = get_the_terms( (int) $device_id, $taxonomy );

            if ( is_array( $terms ) ) {
                foreach ( $terms as $term ) {
                    $brands[ $term->term_id ] = true;
                }
            }
        }

        return count( $brands );
    }

    /**
     * Every distinct device ID referenced by any job on the board.
     *
     * Used for the lifetime "Devices Repaired" figure. Reads the device meta in
     * one query and de-duplicates, so it stays cheap even with many jobs.
     *
     * @return int[]
     */
    private function get_all_device_ids() {
        global $wpdb;

        $rows = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            "SELECT m.meta_value
               FROM {$wpdb->postmeta} m
               INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id
              WHERE m.meta_key = '_wc_device_data'
                AND p.post_type = 'rep_jobs'
                AND p.post_status NOT IN ('trash', 'auto-draft')"
        );

        $devices = array();

        foreach ( $rows as $serialized ) {
            $data = maybe_unserialize( $serialized );

            if ( ! is_array( $data ) ) {
                continue;
            }

            foreach ( $data as $row ) {
                if ( is_array( $row ) && ! empty( $row['device_post_id'] ) && is_numeric( $row['device_post_id'] ) ) {
                    $devices[ (int) $row['device_post_id'] ] = true;
                }
            }
        }

        return array_keys( $devices );
    }

    /**
     * Lifetime revenue: grand total of every job on the board, cancelled excluded.
     *
     * @return float
     */
    private function sum_all_job_revenue() {
        global $wpdb;

        $job_ids = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            "SELECT p.ID
               FROM {$wpdb->posts} p
              WHERE p.post_type = 'rep_jobs'
                AND p.post_status NOT IN ('trash', 'auto-draft')"
        );

        return $this->sum_job_revenue( array_map( 'intval', $job_ids ) );
    }

    /**
     * Lifetime average rating across every published review.
     *
     * @return string
     */
    private function average_rating_all() {
        $ratings = $this->get_review_ratings_all();

        if ( empty( $ratings ) ) {
            return '—';
        }

        return number_format_i18n( array_sum( $ratings ) / count( $ratings ), 1 );
    }

    /**
     * Lifetime count of published reviews.
     *
     * @return int
     */
    private function count_reviews_all() {
        return count( $this->get_review_ratings_all() );
    }

    /**
     * Ratings of every published review (no date limit).
     *
     * @return int[]
     */
    private function get_review_ratings_all() {
        if ( ! post_type_exists( 'rep_reviews' ) ) {
            return array();
        }

        $ids = get_posts(
            array(
                'post_type'              => 'rep_reviews',
                'post_status'            => 'publish',
                'posts_per_page'         => -1,
                'fields'                 => 'ids',
                'no_found_rows'          => true,
                'update_post_meta_cache' => false,
                'update_post_term_cache' => false,
            )
        );

        $ratings = array();

        foreach ( $ids as $id ) {
            $rating = (int) get_post_meta( $id, '_review_rating', true );
            if ( $rating > 0 ) {
                $ratings[] = $rating;
            }
        }

        return $ratings;
    }

    /**
     * Device post IDs referenced by a job's "_wc_device_data".
     *
     * @param int $job_id
     * @return int[]
     */
    private function get_job_device_ids( $job_id ) {
        $data = get_post_meta( $job_id, '_wc_device_data', true );

        if ( ! is_array( $data ) ) {
            return array();
        }

        $ids = array();
        foreach ( $data as $row ) {
            if ( is_array( $row ) && ! empty( $row['device_post_id'] ) && is_numeric( $row['device_post_id'] ) ) {
                $ids[] = (int) $row['device_post_id'];
            }
        }

        return $ids;
    }

    /**
     * Brand taxonomy name — device_brand, or product_cat when the shop runs
     * WooCommerce products as devices.
     *
     * @return string
     */
    private function device_brand_taxonomy() {
        if ( function_exists( 'wcrb_use_woo_as_devices' ) && wcrb_use_woo_as_devices() === 'YES' ) {
            return 'product_cat';
        }

        return 'device_brand';
    }

    /**
     * Sum of the grand total of every job in range, excluding cancelled jobs.
     *
     * @param int[] $job_ids
     * @return float
     */
    private function sum_job_revenue( $job_ids ) {
        $total = 0;

        foreach ( $job_ids as $job_id ) {
            if ( $this->job_is_cancelled( $job_id ) ) {
                continue;
            }

            $total += (float) wc_order_grand_total( $job_id, 'grand_total' );
        }

        return $total;
    }

    /**
     * Is the job in a cancelled state?
     *
     * @param int $job_id
     * @return bool
     */
    private function job_is_cancelled( $job_id ) {
        $slug  = (string) get_post_meta( $job_id, '_wc_order_status', true );
        $stage = wcrb_status_stage( $slug );

        if ( '' === $stage ) {
            $stage = $this->guess_stage_from_slug( $slug );
        }

        return ( 'cancelled' === $stage );
    }

    /**
     * Average review rating in range.
     *
     * @param string $start_date
     * @param string $end_date
     * @return string Formatted to one decimal, or '—' when there are none.
     */
    private function average_rating( $start_date, $end_date ) {
        $ratings = $this->get_review_ratings( $start_date, $end_date );

        if ( empty( $ratings ) ) {
            return '—';
        }

        return number_format_i18n( array_sum( $ratings ) / count( $ratings ), 1 );
    }

    /**
     * Number of reviews in range.
     *
     * @param string $start_date
     * @param string $end_date
     * @return int
     */
    private function count_reviews( $start_date, $end_date ) {
        return count( $this->get_review_ratings( $start_date, $end_date ) );
    }

    /**
     * Ratings of the reviews posted in range.
     *
     * @param string $start_date
     * @param string $end_date
     * @return int[]
     */
    private function get_review_ratings( $start_date, $end_date ) {
        if ( ! post_type_exists( 'rep_reviews' ) ) {
            return array();
        }

        $ids = get_posts(
            array(
                'post_type'              => 'rep_reviews',
                'post_status'            => 'publish',
                'posts_per_page'         => -1,
                'fields'                 => 'ids',
                'no_found_rows'          => true,
                'update_post_meta_cache' => false,
                'update_post_term_cache' => false,
                'date_query'             => array(
                    array(
                        'after'     => $start_date,
                        'before'    => $end_date,
                        'inclusive' => true,
                    ),
                ),
            )
        );

        $ratings = array();
        foreach ( $ids as $id ) {
            $rating = (int) get_post_meta( $id, '_review_rating', true );
            if ( $rating > 0 ) {
                $ratings[] = $rating;
            }
        }

        return $ratings;
    }

    /**
     * Open jobs that need attention: high priority first, then the oldest.
     *
     * Scans the whole board rather than only the report range: an urgent job
     * opened last month is still urgent today.
     *
     * @return array
     */
    private function get_priority_jobs() {
        global $wpdb;

        // Jobs that actually carry a priority value (cheap pre-filter).
        $job_ids = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            "SELECT p.ID
               FROM {$wpdb->posts} p
               INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_wc_job_priority'
              WHERE p.post_type = 'rep_jobs'
                AND p.post_status NOT IN ('trash', 'auto-draft')
                AND m.meta_value <> ''"
        );

        $jobs = array();

        foreach ( $job_ids as $job_id ) {
            $job_id = (int) $job_id;
            $slug   = (string) get_post_meta( $job_id, '_wc_order_status', true );

            // Only open work is worth flagging.
            if ( $this->job_is_cancelled( $job_id ) ) {
                continue;
            }
            if ( 'done' === wcrb_status_stage( $slug ) ) {
                continue;
            }

            $priority = strtolower( (string) get_post_meta( $job_id, '_wc_job_priority', true ) );

            if ( ! in_array( $priority, array( 'high', 'medium', 'low' ), true ) ) {
                continue;
            }

            $pickup = (string) get_post_meta( $job_id, '_pickup_date', true );

            $jobs[] = array(
                'id'       => '#' . $this->get_job_number( $job_id ),
                'number'   => $this->get_job_number( $job_id ),
                'pickup'   => ( '' !== $pickup && '0000-00-00' !== $pickup ) ? $this->format_date( $pickup ) : '—',
                'priority' => $priority,
                'status'   => ( '' !== $slug ) ? wc_return_status_name( $slug ) : '',
                'sort'     => ( 'high' === $priority ) ? 0 : 1,
                'ts'       => strtotime( $pickup ) ?: 0,
            );
        }

        usort(
            $jobs,
            function ( $a, $b ) {
                if ( $a['sort'] === $b['sort'] ) {
                    return $a['ts'] <=> $b['ts'];
                }
                return $a['sort'] <=> $b['sort'];
            }
        );

        // Trim the helper keys the template does not use.
        foreach ( $jobs as &$job ) {
            unset( $job['sort'], $job['ts'] );
        }

        return array_slice( $jobs, 0, 6 );
    }

    /**
     * Appointments scheduled in range.
     *
     * @param string $start_date
     * @param string $end_date
     * @return array
     */
    private function get_appointments( $start_date, $end_date ) {
        global $wpdb;

        $table = $wpdb->prefix . 'wc_cr_appointments';

        $rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            $wpdb->prepare(
                "SELECT * FROM `{$table}`
                  WHERE appointment_date BETWEEN %s AND %s
                    AND status NOT IN ('trashed')
                  ORDER BY appointment_date ASC, appointment_time ASC
                  LIMIT 9",
                $start_date,
                $end_date
            )
        );

        $type_labels = $this->appointment_type_labels();
        $appointments = array();

        foreach ( (array) $rows as $row ) {
            $customer = get_userdata( (int) $row->customer_id );
            $name     = '';
            if ( $customer ) {
                $name = trim( $customer->first_name . ' ' . $customer->last_name );
                if ( '' === $name ) {
                    $name = $customer->display_name;
                }
            }

            $phone = function_exists( 'wcrb_get_customer_phone' ) ? wcrb_get_customer_phone( (int) $row->customer_id ) : '';

            $date_str = $this->format_date( $row->appointment_date );

            $appointments[] = array(
                'id'         => '#' . $row->appointment_number,
                'job_number' => ! empty( $row->job_id ) ? $this->get_job_number( (int) $row->job_id ) : '—',
                'type'       => isset( $type_labels[ $row->appointment_type ] ) ? $type_labels[ $row->appointment_type ] : $row->appointment_type,
                'datetime'   => $date_str . ( ! empty( $row->appointment_time ) ? ' · ' . $this->format_slot( $row->appointment_time ) : '' ),
                'customer'   => ( '' !== $name ) ? $name : __( 'Guest', 'computer-repair-shop' ),
                'phone'      => $phone,
                'tech'       => $this->get_technician_name( (int) $row->technician_id ),
                'note'       => trim( wp_strip_all_tags( (string) $row->notes ) ),
                'status'     => $this->appointment_status_label( $row->status ),
            );
        }

        return $appointments;
    }

    /**
     * Type slug => label, from the appointments manager when available.
     *
     * @return array
     */
    private function appointment_type_labels() {
        if ( class_exists( 'WCRB_APPOINTMENTS_MANAGER' ) ) {
            $manager = WCRB_APPOINTMENTS_MANAGER::getInstance();
            if ( method_exists( $manager, 'get_appointment_types' ) ) {
                $types = $manager->get_appointment_types();
                if ( is_array( $types ) ) {
                    return $types;
                }
            }
        }

        return array(
            'store'  => __( 'Come to Store', 'computer-repair-shop' ),
            'pickup' => __( 'By Pickup', 'computer-repair-shop' ),
            'onsite' => __( 'Home / On-site', 'computer-repair-shop' ),
            'ship'   => __( 'By Ship', 'computer-repair-shop' ),
        );
    }

    /**
     * Status slug => label.
     *
     * @param string $status
     * @return string
     */
    private function appointment_status_label( $status ) {
        $labels = array(
            'scheduled'   => __( 'Scheduled', 'computer-repair-shop' ),
            'confirmed'   => __( 'Confirmed', 'computer-repair-shop' ),
            'in_progress' => __( 'In Progress', 'computer-repair-shop' ),
            'completed'   => __( 'Completed', 'computer-repair-shop' ),
            'cancelled'   => __( 'Cancelled', 'computer-repair-shop' ),
            'no_show'     => __( 'No Show', 'computer-repair-shop' ),
            'rescheduled' => __( 'Rescheduled', 'computer-repair-shop' ),
        );

        return isset( $labels[ $status ] ) ? $labels[ $status ] : ucfirst( str_replace( '_', ' ', (string) $status ) );
    }

    /**
     * Normalise a stored appointment slot ("11:15 AM - 11:45 AM" or "11:15 - 11:45")
     * into the site's time format.
     *
     * @param string $slot
     * @return string
     */
    private function format_slot( $slot ) {
        $slot  = trim( (string) $slot );
        $parts = preg_split( '/\s*[–-]\s*/', $slot, 2 );

        if ( ! is_array( $parts ) || empty( $parts ) ) {
            return $slot;
        }

        $time_format = get_option( 'time_format', 'g:i a' );
        $out         = array();

        foreach ( $parts as $part ) {
            $ts = strtotime( trim( $part ) );
            $out[] = ( false !== $ts ) ? date_i18n( $time_format, $ts, true ) : trim( $part );
        }

        return implode( ' – ', $out );
    }

    /**
     * Display name of a technician user ID.
     *
     * @param int $user_id
     * @return string
     */
    private function get_technician_name( $user_id ) {
        if ( empty( $user_id ) ) {
            return '—';
        }

        $user = get_userdata( (int) $user_id );

        if ( ! $user ) {
            return '—';
        }

        $name = trim( $user->first_name . ' ' . $user->last_name );

        return ( '' !== $name ) ? $name : $user->display_name;
    }

    /**
     * Estimates by status.
     *
     * Pass a date range to count only estimates created inside it; pass null
     * (or omit) for the all-time totals.
     *
     * @param string|null $start_date Y-m-d, or null for lifetime.
     * @param string|null $end_date   Y-m-d, or null for lifetime.
     * @return array{sent:int,approved:int,rejected:int,pending:int}
     */
    private function get_estimate_counts( $start_date = null, $end_date = null ) {
        $counts = array(
            'sent'     => 0,
            'approved' => 0,
            'rejected' => 0,
            'pending'  => 0,
        );

        if ( ! post_type_exists( 'rep_estimates' ) ) {
            return $counts;
        }

        $args = array(
            'post_type'              => 'rep_estimates',
            'post_status'            => array( 'publish', 'private', 'pending', 'draft' ),
            'posts_per_page'         => -1,
            'fields'                 => 'ids',
            'no_found_rows'          => true,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
        );

        // A date range restricts the count; no range means "all estimates".
        if ( null !== $start_date && null !== $end_date ) {
            $args['date_query'] = array(
                array(
                    'after'     => $start_date,
                    'before'    => $end_date,
                    'inclusive' => true,
                ),
            );
        }

        $ids = get_posts( $args );

        $counts['sent'] = count( $ids );

        foreach ( $ids as $id ) {
            $status = (string) get_post_meta( $id, '_wc_estimate_status', true );

            if ( 'approved' === $status ) {
                $counts['approved']++;
            } elseif ( 'rejected' === $status ) {
                $counts['rejected']++;
            } else {
                $counts['pending']++;
            }
        }

        return $counts;
    }

    /**
     * Per-technician job counts, hours and rate.
     *
     * @param int[]  $job_ids
     * @param string $start_date
     * @param string $end_date
     * @return array
     */
    private function get_technician_rows( $job_ids, $start_date, $end_date ) {
        global $wpdb;

        /*
         * Fetch IDs only and hydrate each user with get_userdata().
         * get_users( 'fields' => array( 'ID', 'first_name', ... ) ) does NOT
         * work: only real WP_User columns may be requested there, and asking
         * for meta keys makes WordPress fall back to a partial stdClass with
         * just ID/display_name — so $user->first_name raised "undefined
         * property" warnings and every technician name came out empty.
         */
        $user_ids = get_users(
            array(
                'role'   => 'technician',
                'fields' => 'ID',
            )
        );

        $users = array();

        foreach ( $user_ids as $user_id ) {
            $user = get_userdata( (int) $user_id );

            if ( $user ) {
                $users[] = $user;
            }
        }

        if ( empty( $users ) ) {
            return array();
        }

        // Job counts per technician, bucketed by stage.
        $per_tech = array();

        foreach ( $job_ids as $job_id ) {
            $raw = get_post_meta( $job_id, '_technician', true );
            if ( empty( $raw ) ) {
                continue;
            }

            $ids   = is_array( $raw ) ? $raw : array( $raw );
            $slug  = (string) get_post_meta( $job_id, '_wc_order_status', true );
            $stage = wcrb_status_stage( $slug );
            if ( '' === $stage ) {
                $stage = $this->guess_stage_from_slug( $slug );
            }

            foreach ( $ids as $uid ) {
                $uid = (int) $uid;
                if ( ! isset( $per_tech[ $uid ] ) ) {
                    $per_tech[ $uid ] = array(
                        'todo'      => 0,
                        'inprocess' => 0,
                        'review'    => 0,
                        'done'      => 0,
                        'cancelled' => 0,
                    );
                }
                if ( isset( $per_tech[ $uid ][ $stage ] ) ) {
                    $per_tech[ $uid ][ $stage ]++;
                }
            }
        }

        // Hours logged in range, per technician.
        $time_table = $wpdb->prefix . 'wc_cr_time_logs';
        $hours_rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            $wpdb->prepare(
                "SELECT technician_id, SUM(COALESCE(total_minutes, 0)) AS mins
                   FROM `{$time_table}`
                  WHERE DATE(start_time) BETWEEN %s AND %s
                  GROUP BY technician_id",
                $start_date,
                $end_date
            ),
            OBJECT_K
        );

        $rows = array();

        foreach ( $users as $user ) {
            $uid  = (int) $user->ID;
            $name = trim( $user->first_name . ' ' . $user->last_name );
            if ( '' === $name ) {
                $name = $user->display_name;
            }

            $counts = isset( $per_tech[ $uid ] ) ? $per_tech[ $uid ] : array(
                'todo'      => 0,
                'inprocess' => 0,
                'review'    => 0,
                'done'      => 0,
                'cancelled' => 0,
            );

            $mins  = isset( $hours_rows[ $uid ] ) ? (int) $hours_rows[ $uid ]->mins : 0;
            $rate  = (float) get_user_meta( $uid, 'client_hourly_rate', true );
            if ( $rate <= 0 ) {
                $rate = (float) get_user_meta( $uid, 'technician_hourly_rate', true );
            }

            $rows[] = array(
                'name'        => $name,
                'in_progress' => $counts['inprocess'] + $counts['review'],
                'delivered'   => $counts['done'],
                'cancelled'   => $counts['cancelled'],
                'new_orders'  => $counts['todo'],
                'hours'       => number_format_i18n( $mins / 60, 1 ),
                'rate'        => $rate,
            );
        }

        // Only technicians who did something in this period — an idle roster
        // row is noise in a customer-facing summary.
        $rows = array_values(
            array_filter(
                $rows,
                function ( $row ) {
                    return (float) $row['hours'] > 0
                        || $row['in_progress'] > 0
                        || $row['delivered'] > 0
                        || $row['new_orders'] > 0
                        || $row['cancelled'] > 0;
                }
            )
        );

        // Busiest technicians first.
        usort(
            $rows,
            function ( $a, $b ) {
                return (float) $b['hours'] <=> (float) $a['hours'];
            }
        );

        return array_slice( $rows, 0, 4 );
    }

    /**
     * Appointment counts per type in range.
     *
     * @param string $start_date
     * @param string $end_date
     * @return array{pickup:int,ship:int,onsite:int,store:int}
     */
    private function get_appointment_type_counts( $start_date, $end_date ) {
        global $wpdb;

        $table = $wpdb->prefix . 'wc_cr_appointments';

        $rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            $wpdb->prepare(
                "SELECT appointment_type, COUNT(*) AS c
                   FROM `{$table}`
                  WHERE appointment_date BETWEEN %s AND %s
                    AND status <> 'trashed'
                  GROUP BY appointment_type",
                $start_date,
                $end_date
            ),
            OBJECT_K
        );

        $counts = array(
            'pickup' => 0,
            'ship'   => 0,
            'onsite' => 0,
            'store'  => 0,
        );

        foreach ( (array) $rows as $type => $row ) {
            $counts[ $type ] = (int) $row->c;
        }

        return $counts;
    }

    /**
     * Expense totals per category in range.
     *
     * @param string $start_date
     * @param string $end_date
     * @return array Category name => amount.
     */
    private function get_expenses( $start_date, $end_date ) {
        global $wpdb;

        $expenses_table   = $wpdb->prefix . 'wc_cr_expenses';
        $categories_table = $wpdb->prefix . 'wc_cr_expense_categories';

        $rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            $wpdb->prepare(
                "SELECT c.category_name,
                        SUM( IF(e.tax_included = 1, e.total_amount, e.amount) ) AS total
                   FROM `{$expenses_table}` e
                   LEFT JOIN `{$categories_table}` c ON c.category_id = e.category_id
                  WHERE DATE(e.expense_date) BETWEEN %s AND %s
                    AND e.status = 'active'
                  GROUP BY e.category_id
                  ORDER BY total DESC",
                $start_date,
                $end_date
            )
        );

        $out = array();

        foreach ( (array) $rows as $row ) {
            $name = (string) $row->category_name;
            // Category names are stored HTML-escaped ("Parts &amp; Components").
            $name = html_entity_decode( $name, ENT_QUOTES, 'UTF-8' );

            if ( '' === $name ) {
                $name = __( 'Uncategorised', 'computer-repair-shop' );
            }

            $out[ $name ] = (float) $row->total;
        }

        return $out;
    }

    /**
     * Total active expenses in range.
     *
     * @param string $start_date
     * @param string $end_date
     * @return float
     */
    private function get_total_expenses( $start_date, $end_date ) {
        $expenses = $this->get_expenses( $start_date, $end_date );

        return array_sum( $expenses );
    }

    /**
     * Reviews posted in range, newest first.
     *
     * @param string $start_date
     * @param string $end_date
     * @return array
     */
    private function get_recent_reviews( $start_date, $end_date ) {
        if ( ! post_type_exists( 'rep_reviews' ) ) {
            return array();
        }

        $posts = get_posts(
            array(
                'post_type'      => 'rep_reviews',
                'post_status'    => 'publish',
                'posts_per_page' => 5,
                'no_found_rows'  => true,
                'date_query'     => array(
                    array(
                        'after'     => $start_date,
                        'before'    => $end_date,
                        'inclusive' => true,
                    ),
                ),
            )
        );

        $reviews = array();

        foreach ( $posts as $post ) {
            $rating = (int) get_post_meta( $post->ID, '_review_rating', true );
            $body   = (string) get_post_meta( $post->ID, '_review_feedback', true );

            if ( '' === $body ) {
                $body = wp_strip_all_tags( $post->post_content );
            }

            $visibility = (string) get_post_meta( $post->ID, '_visibility', true );
            if ( 'anonymous' === $visibility ) {
                $author = __( 'Anonymous', 'computer-repair-shop' );
            } else {
                $author = get_the_author_meta( 'display_name', (int) $post->post_author );
                if ( '' === $author ) {
                    $author = __( 'Customer', 'computer-repair-shop' );
                }
            }

            $reviews[] = array(
                'author'  => $author,
                'rating'  => max( 0, min( 5, $rating ) ),
                'content' => wp_trim_words( $body, 30, '…' ),
            );
        }

        return $reviews;
    }
}



/**
 * Weekly analytics report delivery.
 *
 * The report is emailed every Friday to the shop address. Delivery is on by
 * default and can be turned off under RepairBuddy > Settings > General.
 *
 * The admin preview page was removed; everything now runs through WP-Cron.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Option that turns the weekly email on/off ('on' = enabled, '' = disabled).
 */
define( 'WCRB_WEEKLY_REPORT_OPTION', 'wcrb_weekly_report_email' );

/**
 * Cron hook fired every Friday to send the report.
 */
define( 'WCRB_WEEKLY_REPORT_CRON_HOOK', 'wcrb_weekly_analytics_email' );

if ( ! function_exists( 'wcrb_weekly_report_enabled' ) ) :
	/**
	 * Is the weekly report email switched on?
	 *
	 * Treats an unset option as enabled so the feature is on by default, and
	 * only an explicitly saved empty value turns it off.
	 *
	 * @return bool
	 */
	function wcrb_weekly_report_enabled() {
		// An unset option must read as enabled. get_option() can also return
		// false if the option is not loaded yet, so treat only an explicit
		// empty string as "off" and everything else as "on".
		$value = get_option( WCRB_WEEKLY_REPORT_OPTION, 'on' );

		return ( ! is_string( $value ) || '' !== $value );
	}
endif;

if ( ! function_exists( 'wcrb_weekly_report_next_friday' ) ) :
	/**
	 * Timestamp of the next Friday at the given local time.
	 *
	 * Computed in the site timezone so the email always lands on the shop's
	 * Friday morning, regardless of the server's UTC clock.
	 *
	 * @param int $hour   Hour of day in site time (default 8am).
	 * @param int $minute Minute of hour.
	 * @return int Unix timestamp (UTC).
	 */
	function wcrb_weekly_report_next_friday( $hour = 8, $minute = 0 ) {
		$timezone = function_exists( 'wp_timezone' ) ? wp_timezone() : new DateTimeZone( 'UTC' );

		// Site-local "now".
		$now = new DateTime( 'now', $timezone );

		// Walk forward to the next Friday (DateTime::FRIDAY = 5) at the target time.
		$target = clone $now;
		$target->setTime( (int) $hour, (int) $minute, 0 );

		$today_dow = (int) $now->format( 'N' ); // 1 (Mon) .. 7 (Sun)
		$days_ahead = ( 5 - $today_dow + 7 ) % 7;
		$target->modify( '+' . $days_ahead . ' days' );

		// If it is already Friday past the send time, wait for next week.
		if ( $target <= $now ) {
			$target->modify( '+7 days' );
		}

		return $target->getTimestamp();
	}
endif;

if ( ! function_exists( 'wcrb_weekly_report_sync_cron' ) ) :
	/**
	 * Make the scheduled event match the current setting.
	 *
	 * Runs on every request (see below), right after the setting is saved, and
	 * on activation, so the event survives a lost cron entry, a plugin update
	 * that resets it, or a recurrence name WordPress could not resolve.
	 *
	 * @param string|null $enabled Optional explicit state ('on' or ''). Defaults to the saved option.
	 * @return void
	 */
	function wcrb_weekly_report_sync_cron( $enabled = null ) {
		/*
		 * Only the two values the settings screen actually stores change the
		 * state. Everything else - null, the empty string WordPress hands an
		 * action callback, an array from a cron event - means "use the saved
		 * option". Without this, merely being hooked to `wp_loaded` switched the
		 * report off on every request.
		 */
		if ( 'on' === $enabled ) {
			$is_enabled = true;
		} elseif ( 'off' === $enabled ) {
			$is_enabled = false;
		} else {
			$is_enabled = wcrb_weekly_report_enabled();
		}

		// Collapse any duplicates first, so the state below is unambiguous.
		wcrb_weekly_report_clear_duplicates();

		$scheduled = wp_next_scheduled( WCRB_WEEKLY_REPORT_CRON_HOOK );

		if ( $is_enabled ) {
			/*
			 * Already booked at the intended Friday slot? Leave it alone.
			 *
			 * Some hosts/reschedule paths strip the custom recurrence name from
			 * the stored event; treating that as "not scheduled" makes the sync
			 * re-arm it instead of trusting it forever.
			 */
			if ( $scheduled && wp_get_schedule( WCRB_WEEKLY_REPORT_CRON_HOOK ) === 'wcrb_weekly' ) {
				return;
			}

			if ( $scheduled ) {
				wp_clear_scheduled_hook( WCRB_WEEKLY_REPORT_CRON_HOOK );
			}

			wp_schedule_event( wcrb_weekly_report_next_friday(), 'wcrb_weekly', WCRB_WEEKLY_REPORT_CRON_HOOK );
			return;
		}

		// Disabled: remove any pending run.
		if ( $scheduled ) {
			wp_clear_scheduled_hook( WCRB_WEEKLY_REPORT_CRON_HOOK );
		}
	}
endif;

if ( ! function_exists( 'wcrb_weekly_report_clear_duplicates' ) ) :
	/**
	 * Remove every queued run except the earliest one.
	 *
	 * wp_reschedule_event() appends rather than replaces when the recurrence is
	 * looked up later in the request, so a hook can end up queued at several
	 * timestamps. More than one copy means the report can mail twice in a week
	 * (or fire repeatedly while it sits in the past), so extra copies are
	 * dropped before anything else looks at the schedule.
	 *
	 * @return int Number of duplicate events removed.
	 */
	function wcrb_weekly_report_clear_duplicates() {
		$hook     = WCRB_WEEKLY_REPORT_CRON_HOOK;
		$timestamps = array();

		foreach ( (array) _get_cron_array() as $ts => $hooks ) {
			if ( is_array( $hooks ) && isset( $hooks[ $hook ] ) ) {
				$timestamps[] = (int) $ts;
			}
		}

		if ( count( $timestamps ) < 2 ) {
			return 0;
		}

		sort( $timestamps );
		array_shift( $timestamps ); // keep the earliest.

		foreach ( $timestamps as $ts ) {
			wp_unschedule_event( $ts, $hook );
		}

		return count( $timestamps );
	}
endif;

if ( ! function_exists( 'wcrb_weekly_report_is_scheduled' ) ) :
	/**
	 * Whether a weekly report is currently queued for delivery.
	 *
	 * Used by the settings screen so the "Last sent" note can explain when the
	 * switch is on but nothing is queued (cron cleared, or no visits yet).
	 *
	 * @return bool
	 */
	function wcrb_weekly_report_is_scheduled() {
		return (bool) wp_next_scheduled( WCRB_WEEKLY_REPORT_CRON_HOOK );
	}
endif;

/*
 * Weekly recurrence.
 *
 * The event is scheduled for a specific Friday timestamp and fires weekly, so
 * WP-Cron keeps the same weekday/time. The interval is approximated to 7 days;
 * wcrb_weekly_report_next_friday() pins the first run.
 */
add_filter( 'cron_schedules', 'wcrb_weekly_report_add_schedule' );
function wcrb_weekly_report_add_schedule( $schedules ) {
	if ( ! isset( $schedules['wcrb_weekly'] ) ) {
		$schedules['wcrb_weekly'] = array(
			'interval' => 7 * DAY_IN_SECONDS,
			'display'  => __( 'Once Weekly (RepairBuddy report)', 'computer-repair-shop' ),
		);
	}

	return $schedules;
}

// Keep the event in place (covers a lost/cleared cron entry).
//
// Runs on `wp_loaded`, i.e. after every plugin has registered its options and
// after `wp_cron()` (init:10) has had its say, so the event is re-armed against
// a settled state. Hooked on `init` it could see the option before the plugin's
// own option handling had populated it, read `false`, and bail out.
add_action( 'wp_loaded', 'wcrb_weekly_report_sync_cron', 20 );

// Send the report.
add_action( WCRB_WEEKLY_REPORT_CRON_HOOK, 'wcrb_send_weekly_analytics_report' );

if ( ! function_exists( 'wcrb_send_weekly_analytics_report' ) ) :
	/**
	 * Build last week's report and email it to the shop.
	 *
	 * The range is the last complete Monday–Sunday week in the site timezone,
	 * which is what "this week" means when the report lands on Friday.
	 *
	 * @param bool $force Skip the enabled check (used for manual testing).
	 * @return bool True when an email was handed to wp_mail().
	 */
	function wcrb_send_weekly_analytics_report( $force = false ) {
		if ( ! $force && ! wcrb_weekly_report_enabled() ) {
			return false;
		}

		$recipient = function_exists( 'wcrb_admin_email' ) ? wcrb_admin_email() : get_option( 'admin_email' );

		if ( empty( $recipient ) || ! is_email( $recipient ) ) {
			return false;
		}

		// Last complete week (Monday–Sunday) in the site timezone.
		$today        = function_exists( 'wcrb_local_today' ) ? wcrb_local_today() : current_time( 'Y-m-d' );
		$this_monday  = gmdate( 'Y-m-d', strtotime( 'monday this week', strtotime( $today . ' 00:00:00 UTC' ) ) );
		$end_date     = gmdate( 'Y-m-d', strtotime( $this_monday . ' -1 day' ) );
		$start_date   = gmdate( 'Y-m-d', strtotime( $end_date . ' -6 days' ) );

		$report = new WCRB_WEEKLY_ANALYTICS();
		$body   = $report->generate_report_html( $start_date, $end_date );

		if ( empty( $body ) ) {
			return false;
		}

		$site_name = get_bloginfo( 'name' );
		$range     = wcrb_format_local_date( get_option( 'date_format', 'F j, Y' ), $start_date )
			. ' – ' .
			wcrb_format_local_date( get_option( 'date_format', 'F j, Y' ), $end_date );

		/* translators: 1: site name, 2: date range. */
		$subject = sprintf( __( '%1$s – Weekly Analytics Report (%2$s)', 'computer-repair-shop' ), $site_name, $range );

		// send_email() wraps the body in the email head/footer itself.
		global $WCRB_EMAILS;

		if ( ! ( $WCRB_EMAILS instanceof WCRB_EMAILS ) ) {
			$WCRB_EMAILS = new WCRB_EMAILS();
		}

		$sent = $WCRB_EMAILS->send_email( $recipient, $subject, $body );

		// Remember the last send time for the settings screen.
		if ( $sent ) {
			update_option( 'wcrb_weekly_report_last_sent', current_time( 'mysql' ) );
		}

		return (bool) $sent;
	}
endif;

/*
 * Blocked cron recovery: WP-Cron runs on page loads, so a site with no traffic
 * would never send. Firing a one-off check on admin_init already covers most
 * shops; the event itself stays scheduled independently of that.
 */
add_action( 'wcrb_weekly_analytics_email_cleanup', 'wcrb_weekly_report_sync_cron' );
