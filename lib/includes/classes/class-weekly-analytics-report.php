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
     * Constructor.
     *
     * @param WCRB_EMAILS|null $email_handler Optional email handler instance.
     */
    public function __construct( $email_handler = null ) {
        $this->email_handler = $email_handler ?: new WCRB_EMAILS();
    }

    /**
     * Get weekly sales summary data for the given date range.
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
    private function get_weekly_sales_data( $start_date, $end_date ) {
        // ------------------------------------------------------------------
        // TODO: Replace with your actual function call.
        // Example: $data = wcrb_get_sales_summary( $start_date, $end_date );
        // ------------------------------------------------------------------

        // Dummy data for demonstration
        return array(
            'rows' => array(
                array(
                    'date'          => '03/02/2026',
                    'customer_info' => "Ateeqssr Rafeeq<br>Experia Book Pro<br>B_p1768835976<br>Tech: Ateeqssr Rafeeq",
                    'delivery'      => '',
                    'status'        => 'Delivered',
                    'payment'       => 'Paid',
                    'parts'         => '0.00',
                    'services'      => '80.00',
                    'extras'        => '17.39',
                    'tax'           => '22.61',
                    'total'         => '120.00',
                ),
                // ... more rows
            ),
            'parts_total'    => 294.78,
            'services_total' => 11225.18,
            'extras_total'   => 234.78,
            'tax_total'      => 2871.21,
            'grand_total'    => 14625.96,
        );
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
        <h2 style="margin:0 0 5px; font-size:22px; color:#2c3e50; font-weight:600; text-align:center;">📊 Weekly Repair Analytics</h2>
        <p style="margin:0 0 20px; font-size:14px; color:#7f8c8d; text-align:center;">
            <?php
                $date_format = get_option( 'date_format' );
                echo esc_html(
                    date_i18n( $date_format, strtotime( $start_date ) ) .
                    ' – ' .
                    date_i18n( $date_format, strtotime( $end_date ) )
                );
            ?>
        </p>

        <!-- Summary Cards Row -->
        <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:20px;">
          <tr>
            <td width="33%" style="padding:0 5px 0 0;" valign="top">
              <table width="100%" cellpadding="12" cellspacing="0" border="0" style="background:#ebf5fb; border-radius:8px; border:1px solid #d4e6f1;">
                <tr><td style="font-size:13px; color:#2980b9; text-transform:uppercase; letter-spacing:0.5px;">📱 Devices Repaired</td></tr>
                <tr><td style="font-size:32px; font-weight:700; color:#1f618d; line-height:1;"><?php echo esc_html( $data['devices_repaired'] ); ?></td></tr>
                <tr><td style="font-size:12px; color:#7f8c8d;">Across <?php echo esc_html( $data['brands_count'] ); ?> brands / types</td></tr>
              </table>
            </td>
            <td width="33%" style="padding:0 5px;" valign="top">
              <table width="100%" cellpadding="12" cellspacing="0" border="0" style="background:#eafaf1; border-radius:8px; border:1px solid #d5f5e3;">
                <tr><td style="font-size:13px; color:#27ae60; text-transform:uppercase; letter-spacing:0.5px;">💰 Total Revenue</td></tr>
                <tr><td style="font-size:32px; font-weight:700; color:#1e8449; line-height:1;"><?php echo wc_price( $data['total_revenue'] ); ?></td></tr>
                <tr><td style="font-size:12px; color:#7f8c8d;">Excluding cancelled orders</td></tr>
              </table>
            </td>
            <td width="33%" style="padding:0 0 0 5px;" valign="top">
              <table width="100%" cellpadding="12" cellspacing="0" border="0" style="background:#fef9e7; border-radius:8px; border:1px solid #fdebd0;">
                <tr><td style="font-size:13px; color:#f39c12; text-transform:uppercase; letter-spacing:0.5px;">⭐ Avg. Rating</td></tr>
                <tr><td style="font-size:32px; font-weight:700; color:#d68910; line-height:1;"><?php echo esc_html( $data['avg_rating'] ); ?> ★</td></tr>
                <tr><td style="font-size:12px; color:#7f8c8d;">From <?php echo esc_html( $data['review_count'] ); ?> reviews this week</td></tr>
              </table>
            </td>
          </tr>
        </table>

        <!-- Jobs Overview -->
        <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:25px; background:#ffffff; border:1px solid #e0e0e0; border-radius:8px;">
          <tr><td style="padding:16px 20px; border-bottom:1px solid #eeeeee; background:#f9f9f9; border-radius:8px 8px 0 0;"><h3 style="margin:0; font-size:16px; font-weight:600; color:#2c3e50;">📋 Jobs Overview</h3></td></tr>
          <tr><td style="padding:20px;">
            <table width="100%" cellpadding="0" cellspacing="0" border="0">
              <tr>
                <td width="25%" style="padding:5px 0; font-size:14px; color:#555;">🆕 New Orders</td>
                <td width="25%" style="padding:5px 0; font-size:14px; font-weight:600; color:#2c3e50;"><?php echo esc_html( $data['jobs']['new'] ); ?></td>
                <td width="25%" style="padding:5px 0; font-size:14px; color:#555;">🔄 In Process</td>
                <td width="25%" style="padding:5px 0; font-size:14px; font-weight:600; color:#2c3e50;"><?php echo esc_html( $data['jobs']['in_process'] ); ?></td>
              </tr>
              <tr>
                <td style="padding:5px 0; font-size:14px; color:#555;">✅ Delivered</td>
                <td style="padding:5px 0; font-size:14px; font-weight:600; color:#2c3e50;"><?php echo esc_html( $data['jobs']['delivered'] ); ?></td>
                <td style="padding:5px 0; font-size:14px; color:#555;">❌ Cancelled</td>
                <td style="padding:5px 0; font-size:14px; font-weight:600; color:#2c3e50;"><?php echo esc_html( $data['jobs']['cancelled'] ); ?></td>
              </tr>
            </table>
          </td></tr>
        </table>

        <!-- Two Column Layout: Priority Jobs + Upcoming Appointments -->
        <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:25px;">
          <tr>
            <!-- Left: Priority Jobs -->
            <td width="48%" valign="top" style="padding-right:2%;">
              <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#fff; border:1px solid #e0e0e0; border-radius:8px;">
                <tr><td style="padding:16px 20px; border-bottom:1px solid #eeeeee; background:#fef5f5;"><h3 style="margin:0; font-size:16px; font-weight:600; color:#c0392b;">🚨 Priority Jobs</h3></td></tr>
                <tr><td style="padding:16px 20px;">
                  <table width="100%" cellpadding="0" cellspacing="0" border="0">
                    <?php foreach ( $data['priority_jobs'] as $job ) : ?>
                      <tr><td style="padding:5px 0; font-size:14px;">
                        <span style="background:<?php echo $job['priority'] === 'high' ? '#e74c3c' : '#f39c12'; ?>; color:#fff; padding:3px 8px; border-radius:12px; font-size:11px; font-weight:600; margin-right:8px;"><?php echo strtoupper( $job['priority'] ); ?></span>
                        <strong><?php echo esc_html( $job['id'] ); ?></strong>
                      </td></tr>
                      <tr><td style="padding:5px 0; font-size:13px; color:#666;">Job #<?php echo esc_html( $job['number'] ); ?> · Pickup: <?php echo esc_html( $job['pickup'] ); ?></td></tr>
                      <tr><td style="padding:5px 0;">
                        <?php if ( ! empty( $job['status'] ) ) : ?>
                          <span style="background:#27ae60; color:#fff; padding:2px 8px; border-radius:12px; font-size:11px;"><?php echo esc_html( $job['status'] ); ?></span>
                        <?php endif; ?>
                      </td></tr>
                      <tr><td style="padding:15px 0 0;"><hr style="border:0; border-top:1px dashed #ddd;"></td></tr>
                    <?php endforeach; ?>
                  </table>
                </td></tr>
              </table>
            </td>
            <!-- Right: Upcoming Appointments -->
            <td width="48%" valign="top" style="padding-left:2%;">
              <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#fff; border:1px solid #e0e0e0; border-radius:8px;">
                <tr><td style="padding:16px 20px; border-bottom:1px solid #eeeeee; background:#f0f8ff;"><h3 style="margin:0; font-size:16px; font-weight:600; color:#2980b9;">📅 Upcoming Appointments</h3></td></tr>
                <tr><td style="padding:16px 20px;">
                  <?php foreach ( $data['appointments'] as $apt ) : ?>
                    <table width="100%" style="margin-bottom:20px; border-bottom:1px solid #f0f0f0;">
                      <tr><td style="padding:0 0 8px;">
                        <strong style="font-size:15px;"><?php echo esc_html( $apt['id'] ); ?></strong>
                        <span style="background:#3498db; color:#fff; padding:2px 8px; border-radius:12px; font-size:11px; margin-left:8px;"><?php echo esc_html( $apt['status'] ); ?></span>
                      </td></tr>
                      <tr><td style="padding:4px 0;"><span style="font-weight:600;">Job #<?php echo esc_html( $apt['job_number'] ); ?></span> · <?php echo esc_html( $apt['type'] ); ?></td></tr>
                      <tr><td style="padding:4px 0; font-size:14px;">📆 <?php echo esc_html( $apt['datetime'] ); ?></td></tr>
                      <tr><td style="padding:4px 0;">👤 <?php echo esc_html( $apt['customer'] ); ?> · <?php echo esc_html( $apt['phone'] ); ?></td></tr>
                      <tr><td style="padding:4px 0;">🔧 Tech: <?php echo esc_html( $apt['tech'] ); ?></td></tr>
                      <tr><td style="padding:4px 0; font-style:italic;">“<?php echo esc_html( $apt['note'] ); ?>”</td></tr>
                    </table>
                  <?php endforeach; ?>
                </td></tr>
              </table>
            </td>
          </tr>
        </table>

        <!-- Estimates Overview -->
        <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:25px; background:#ffffff; border:1px solid #e0e0e0; border-radius:8px;">
          <tr><td style="padding:16px 20px; border-bottom:1px solid #eeeeee; background:#fdf2e9;"><h3 style="margin:0; font-size:16px; font-weight:600; color:#d35400;">📝 Estimates Overview</h3></td></tr>
          <tr><td style="padding:20px;">
            <table width="100%" cellpadding="0" cellspacing="0" border="0">
              <tr>
                <td width="33%" style="text-align:center;">
                  <div style="font-size:28px; font-weight:700; color:#2c3e50;"><?php echo esc_html( $data['estimates']['sent'] ); ?></div>
                  <div style="font-size:13px; color:#7f8c8d;">Sent</div>
                </td>
                <td width="33%" style="text-align:center;">
                  <div style="font-size:28px; font-weight:700; color:#27ae60;"><?php echo esc_html( $data['estimates']['approved'] ); ?></div>
                  <div style="font-size:13px; color:#7f8c8d;">Approved</div>
                </td>
                <td width="33%" style="text-align:center;">
                  <div style="font-size:28px; font-weight:700; color:#e74c3c;"><?php echo esc_html( $data['estimates']['rejected'] ); ?></div>
                  <div style="font-size:13px; color:#7f8c8d;">Rejected</div>
                </td>
              </tr>
            </table>
          </td></tr>
        </table>

        <!-- Jobs By Technicians -->
        <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:25px;">
          <tr>
            <?php $i = 0; foreach ( $data['technicians'] as $tech ) : $i++; ?>
              <td width="48%" valign="top" style="padding-<?php echo $i % 2 == 1 ? 'right' : 'left'; ?>:2%;">
                <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#fff; border:1px solid #e0e0e0; border-radius:8px;">
                  <tr><td style="padding:16px 20px; border-bottom:1px solid #eeeeee; background:#f4f6f7;"><h3 style="margin:0; font-size:16px; font-weight:600;">👨‍🔧 Tech: <?php echo esc_html( $tech['name'] ); ?></h3></td></tr>
                  <tr><td style="padding:16px 20px;">
                    <table width="100%" style="font-size:14px;">
                      <tr><td>In Progress:</td><td align="right"><strong><?php echo esc_html( $tech['in_progress'] ); ?></strong></td></tr>
                      <tr><td>Delivered:</td><td align="right"><strong><?php echo esc_html( $tech['delivered'] ); ?></strong></td></tr>
                      <tr><td>Cancelled:</td><td align="right"><strong><?php echo esc_html( $tech['cancelled'] ); ?></strong></td></tr>
                      <tr><td>New Orders:</td><td align="right"><strong><?php echo esc_html( $tech['new_orders'] ); ?></strong></td></tr>
                      <tr><td colspan="2"><hr style="border-top:1px dashed #ccc; margin:10px 0;"></td></tr>
                      <tr><td>⏱️ Hours Logged:</td><td align="right"><strong><?php echo esc_html( $tech['hours'] ); ?> hrs</strong></td></tr>
                      <tr><td>💰 Rate:</td><td align="right"><strong><?php echo wc_price( $tech['rate'] ); ?>/hr</strong></td></tr>
                    </table>
                  </td></tr>
                </table>
              </td>
              <?php if ( $i % 2 == 0 ) : ?></tr><tr><?php endif; ?>
            <?php endforeach; ?>
          </tr>
        </table>

        <!-- Weekly Sales Summary -->
        <?php $sales_data = $this->get_weekly_sales_data( $start_date, $end_date ); ?>
        <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:25px; background:#ffffff; border:1px solid #e0e0e0; border-radius:8px;">
        <tr><td style="padding:16px 20px; border-bottom:1px solid #eeeeee; background:#f4f6f7; border-radius:8px 8px 0 0;">
            <h3 style="margin:0; font-size:16px; font-weight:600; color:#2c3e50;">💰 Weekly Sales Summary</h3>
        </td></tr>
        <tr><td style="padding:20px;">
            <table class="invoice-items" width="100%" cellpadding="4" cellspacing="0" border="0" style="border-collapse:collapse; font-size:12px;">
            <thead>
                <tr class="heading special_head" style="background:#eee; border-bottom:1px solid #ddd;">
                <th align="left" style="padding:8px 5px;">Date</th>
                <th align="left" style="padding:8px 5px;">Customer/Device/Tech</th>
                <th align="left" style="padding:8px 5px;">Delivery</th>
                <th align="left" style="padding:8px 5px;">Status</th>
                <th align="left" style="padding:8px 5px;">Payment</th>
                <th align="right" style="padding:8px 5px;">Parts</th>
                <th align="right" style="padding:8px 5px;">Services</th>
                <th align="right" style="padding:8px 5px;">Extras</th>
                <th align="right" style="padding:8px 5px;">Tax</th>
                <th align="right" style="padding:8px 5px;">Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ( $sales_data['rows'] as $row ) : ?>
                <tr class="item-row wc_extra_row" style="border-bottom:1px solid #eee;">
                    <td style="padding:8px 5px;"><?php echo esc_html( $row['date'] ); ?></td>
                    <td style="padding:8px 5px;"><?php echo wp_kses_post( nl2br( $row['customer_info'] ) ); ?></td>
                    <td style="padding:8px 5px;"><?php echo esc_html( $row['delivery'] ); ?></td>
                    <td style="padding:8px 5px;"><?php echo esc_html( $row['status'] ); ?></td>
                    <td style="padding:8px 5px;"><?php echo esc_html( $row['payment'] ); ?></td>
                    <td align="right" style="padding:8px 5px;"><?php echo esc_html( number_format_i18n( floatval( $row['parts'] ), 2 ) ); ?></td>
                    <td align="right" style="padding:8px 5px;"><?php echo esc_html( number_format_i18n( floatval( $row['services'] ), 2 ) ); ?></td>
                    <td align="right" style="padding:8px 5px;"><?php echo esc_html( number_format_i18n( floatval( $row['extras'] ), 2 ) ); ?></td>
                    <td align="right" style="padding:8px 5px;"><?php echo esc_html( number_format_i18n( floatval( $row['tax'] ), 2 ) ); ?></td>
                    <td align="right" style="padding:8px 5px;"><?php echo esc_html( number_format_i18n( floatval( $row['total'] ), 2 ) ); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            </table>

            <!-- Totals Table -->
            <div class="invoice_totals" style="margin-top:15px;">
            <table width="auto" align="right" cellpadding="4" cellspacing="0" style="border:1px solid #ededed; max-width:350px; text-align:right; float:right; margin-bottom:15px;">
                <tbody>
                <tr><th align="left" style="padding:5px 10px;">Parts Total</th><td align="right" style="padding:5px 10px;"><?php echo wc_price( $sales_data['parts_total'] ); ?></td></tr>
                <tr><th align="left" style="padding:5px 10px;">Services Total</th><td align="right" style="padding:5px 10px;"><?php echo wc_price( $sales_data['services_total'] ); ?></td></tr>
                <tr><th align="left" style="padding:5px 10px;">Extras Total</th><td align="right" style="padding:5px 10px;"><?php echo wc_price( $sales_data['extras_total'] ); ?></td></tr>
                <tr><th align="left" style="padding:5px 10px;">Taxes Total</th><td align="right" style="padding:5px 10px;"><?php echo wc_price( $sales_data['tax_total'] ); ?></td></tr>
                <tr style="font-weight:bold;"><th align="left" style="padding:5px 10px;">Grand Total</th><td align="right" style="padding:5px 10px;"><?php echo wc_price( $sales_data['grand_total'] ); ?></td></tr>
                </tbody>
            </table>
            <div style="clear:both;"></div>
            </div>

            <p style="font-size:11px; color:#777; margin-top:10px; text-align:right;">This is a computer‑generated statement, no signature required.</p>
        </td></tr>
        </table>

        <!-- Appointments Summary + Expenses -->
        <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:25px;">
          <tr>
            <td width="48%" valign="top" style="padding-right:2%;">
              <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#fff; border:1px solid #e0e0e0; border-radius:8px;">
                <tr><td style="padding:16px 20px; border-bottom:1px solid #eeeeee; background:#e8f8f5;"><h3 style="margin:0; font-size:16px; font-weight:600;">📌 Appointments</h3></td></tr>
                <tr><td style="padding:16px 20px;">
                  <table width="100%" style="font-size:14px;">
                    <tr><td>🚗 By Pickup</td><td align="right"><strong><?php echo esc_html( $data['appointment_types']['pickup'] ); ?></strong></td></tr>
                    <tr><td>📦 By Ship</td><td align="right"><strong><?php echo esc_html( $data['appointment_types']['ship'] ); ?></strong></td></tr>
                    <tr><td>🏠 Home Repair</td><td align="right"><strong><?php echo esc_html( $data['appointment_types']['home'] ); ?></strong></td></tr>
                    <tr><td>🏢 Come to Store</td><td align="right"><strong><?php echo esc_html( $data['appointment_types']['store'] ); ?></strong></td></tr>
                  </table>
                </td></tr>
              </table>
            </td>
            <td width="48%" valign="top" style="padding-left:2%;">
              <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#fff; border:1px solid #e0e0e0; border-radius:8px;">
                <tr><td style="padding:16px 20px; border-bottom:1px solid #eeeeee; background:#fdedec;"><h3 style="margin:0; font-size:16px; font-weight:600;">💸 Expenses</h3></td></tr>
                <tr><td style="padding:16px 20px;">
                  <table width="100%" style="font-size:14px;">
                    <?php foreach ( $data['expenses'] as $category => $amount ) : ?>
                      <tr><td><?php echo esc_html( $category ); ?></td><td align="right"><strong><?php echo wc_price( $amount ); ?></strong></td></tr>
                    <?php endforeach; ?>
                    <tr><td colspan="2"><hr style="border-top:1px dashed #ccc;"></td></tr>
                    <tr><td><strong>Total Expenses</strong></td><td align="right"><strong><?php echo wc_price( $data['total_expenses'] ); ?></strong></td></tr>
                  </table>
                </td></tr>
              </table>
            </td>
          </tr>
        </table>

        <!-- Recent Reviews -->
        <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:25px; background:#ffffff; border:1px solid #e0e0e0; border-radius:8px;">
          <tr><td style="padding:16px 20px; border-bottom:1px solid #eeeeee; background:#fef9e7;"><h3 style="margin:0; font-size:16px; font-weight:600;">⭐ Recent Reviews</h3></td></tr>
          <tr><td style="padding:20px;">
            <table width="100%">
              <?php foreach ( $data['reviews'] as $review ) : ?>
                <tr><td style="padding-bottom:12px;">
                  <span style="font-weight:600;"><?php echo esc_html( $review['author'] ); ?></span>
                  <span style="color:#f1c40f;"><?php echo str_repeat( '★', $review['rating'] ) . str_repeat( '☆', 5 - $review['rating'] ); ?></span><br>
                  <span style="font-size:13px; color:#555;">“<?php echo esc_html( $review['content'] ); ?>”</span>
                </td></tr>
              <?php endforeach; ?>
            </table>
          </td></tr>
        </table>

        <!-- Promo / Maintenance Reminder -->
        <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:25px;">
          <tr><td style="background:#d6eaf8; border-radius:8px; padding:18px 20px;">
            <table width="100%">
              <tr>
                <td width="70%" style="font-size:15px; color:#1a5276;">
                  <strong>🔔 Set up maintenance reminders</strong> and bring customers back automatically!<br>
                  <span style="font-size:13px;">Learn how in this quick video →</span>
                </td>
                <td width="30%" align="right">
                  <a href="https://youtu.be/z8Eghkk2GSg" style="background:#2980b9; color:#ffffff; text-decoration:none; padding:10px 18px; border-radius:30px; font-weight:600; font-size:13px; display:inline-block;">Watch Now</a>
                </td>
              </tr>
            </table>
          </td></tr>
        </table>

        <!-- Leave a Review CTA -->
        <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:10px;">
          <tr><td align="center" style="padding:15px; background:#f8f9fa; border-radius:8px;">
            <p style="margin:0 0 5px; font-size:14px; color:#2c3e50;">❤️ Love RepairBuddy? Help us improve by leaving a review!</p>
            <a href="https://wordpress.org/support/plugin/computer-repair-shop/reviews/#new-post" style="color:#e67e22; font-weight:600; text-decoration:underline;">Leave a Review on WordPress.org</a>
          </td></tr>
        </table>

        <!-- ================================================ -->
        <!-- END BODY CONTENT -->
        <!-- ================================================ -->
        <?php
        return ob_get_clean();
    }

    /**
     * Gather all data needed for the report.
     *
     * THIS IS WHERE YOU WILL IMPLEMENT YOUR ACTUAL DATABASE QUERIES.
     *
     * @param string $start_date Y-m-d
     * @param string $end_date   Y-m-d
     * @return array Structured data for the template.
     */
    private function gather_report_data( $start_date, $end_date ) {
        // ------------------------------------------------------------------
        // TODO: Replace all static examples with real queries.
        // Use get_posts() with meta queries, custom tables, or WC_Order_Query.
        // ------------------------------------------------------------------

        return array(
            'devices_repaired'   => 25,
            'brands_count'       => 15,
            'total_revenue'      => 1232.00,
            'avg_rating'         => '4.8',
            'review_count'       => 18,

            'jobs' => array(
                'new'         => 5,
                'in_process'  => 8,
                'delivered'   => 10,
                'cancelled'   => 5,
            ),

            'priority_jobs' => array(
                array(
                    'id'       => 'CR_7E1757973630',
                    'number'   => '0001',
                    'pickup'   => 'September 15, 2025',
                    'priority' => 'high',
                    'status'   => 'Ready Complete',
                ),
                array(
                    'id'       => 'WC_URG1776999',
                    'number'   => '0015',
                    'pickup'   => 'April 27, 2026',
                    'priority' => 'high',
                    'status'   => '',
                ),
            ),

            'appointments' => array(
                array(
                    'id'         => 'WC_kr1776800683',
                    'job_number' => '5625',
                    'type'       => 'Let us pickup your device',
                    'datetime'   => 'Tuesday, April 28, 2026 · 10:30 – 11:00',
                    'customer'   => 'Ateeq Rafeeq',
                    'phone'      => '+12345226548',
                    'tech'       => 'John Tech',
                    'note'       => 'My screen is broken',
                    'status'     => 'Scheduled',
                ),
                array(
                    'id'         => 'WC_nn1776816429',
                    'job_number' => '5630',
                    'type'       => 'Let us pickup your device',
                    'datetime'   => 'Wednesday, April 29, 2026 · 10:30 – 11:00',
                    'customer'   => 'Customer New',
                    'phone'      => '+12342342345',
                    'tech'       => 'John Tech',
                    'note'       => 'My device is not working today',
                    'status'     => 'Scheduled',
                ),
            ),

            'estimates' => array(
                'sent'     => 50,
                'approved' => 25,
                'rejected' => 15,
            ),

            'technicians' => array(
                array(
                    'name'        => 'Ateeq Rafeeq',
                    'in_progress' => 5,
                    'delivered'   => 5,
                    'cancelled'   => 10,
                    'new_orders'  => 15,
                    'hours'       => 25,
                    'rate'        => 25,
                ),
                array(
                    'name'        => 'Abbas Rafeeq',
                    'in_progress' => 5,
                    'delivered'   => 5,
                    'cancelled'   => 10,
                    'new_orders'  => 15,
                    'hours'       => 25,
                    'rate'        => 25,
                ),
            ),

            'appointment_types' => array(
                'pickup' => 20,
                'ship'   => 10,
                'home'   => 20,
                'store'  => 30,
            ),

            'expenses' => array(
                'Parts'     => 420,
                'Shipping'  => 85,
                'Tools'     => 120,
                'Marketing' => 75,
            ),

            'total_expenses' => 700,

            'reviews' => array(
                array(
                    'author'  => 'John D.',
                    'rating'  => 5,
                    'content' => 'Fast service and very professional. My iPhone screen looks brand new!',
                ),
                array(
                    'author'  => 'Sarah M.',
                    'rating'  => 4,
                    'content' => 'Good repair, but had to wait a bit longer. Overall happy.',
                ),
                array(
                    'author'  => 'Tech Solutions Inc.',
                    'rating'  => 5,
                    'content' => 'Reliable partner for all our laptop repairs. Highly recommended.',
                ),
            ),
        );
    }
}


/**
 * Add a hidden admin page for previewing the weekly report.
 */
add_action( 'admin_menu', 'wcrb_add_weekly_report_preview_page' );
function wcrb_add_weekly_report_preview_page() {
    add_submenu_page(
        null,                           // Parent slug (null = no menu item)
        'Weekly Report Preview',        // Page title
        'Weekly Report Preview',        // Menu title (not shown)
        'manage_options',               // Capability
        'wcrb-weekly-report-preview',   // Menu slug
        'wcrb_render_weekly_report_preview'
    );
}

/**
 * Render the preview page.
 */
function wcrb_render_weekly_report_preview() {

    if ( ! wc_rs_license_state() ) {
        echo '<div class="wrap">';
        echo '<h1>' . esc_html__( 'Weekly Report Preview', 'computer-repair-shop' ) . '</h1>';
        echo wcrb_pro_required_notice();
        echo '</div>';
        return;
    }

    $report = new WCRB_WEEKLY_ANALYTICS();

    // Set date range for preview (e.g., last week)
    $start_date = '2025-09-01';
    $end_date   = '2025-09-07';

    // Generate the body HTML (without global head/footer)
    $body_html = $report->generate_report_html( $start_date, $end_date );

    // Wrap in email head and footer (simulate real email)
    $full_email = wc_rs_get_email_head() . $body_html . wc_rs_get_email_footer();

    // Output directly to the browser
    echo $full_email;

    exit; // Stop further output
}