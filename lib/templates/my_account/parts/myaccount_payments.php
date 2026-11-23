<?php
/**
 * My Account — Payments screen (screen=payments).
 *
 * Front-end equivalent of the old wp-admin "Manage Payments" table: all payments
 * recorded in wc_cr_payments, filterable and paginated, with the same per-row
 * actions (print / email the receipt, open the related job).
 *
 * @package computer-repair-shop
 */

defined( 'ABSPATH' ) || exit;

if ( 'store_manager' !== $role && 'administrator' !== $role ) {
	echo esc_html__( 'You do not have sufficient permissions to access this page.', 'computer-repair-shop' );
	return;
}

global $wpdb, $PAYMENT_STATUS_OBJ;

$payments_table = $wpdb->prefix . 'wc_cr_payments';
$page_url       = get_permalink( $_mainpage );

/**
 * Free version: the filter bar is a Pro feature, so filter values arriving through a
 * URL (bookmark or shared link) are ignored — the query and the field values both
 * behave as "no filters applied", and the Pro notice shown by the Filter button
 * explains why. `payments_page` is kept: paging is not a filter.
 */
if ( ! wc_rs_license_state() ) {
	foreach ( array( 'pay_search', 'pay_method', 'pay_status', 'pay_validity', 'start_date', 'end_date' ) as $wcrb_filter_key ) {
		unset( $_GET[ $wcrb_filter_key ] );
	}
	unset( $wcrb_filter_key );
}

/* -------------------------------------------------------------------------
 * Filters
 * ---------------------------------------------------------------------- */
$search         = isset( $_GET['pay_search'] ) ? sanitize_text_field( wp_unslash( $_GET['pay_search'] ) ) : '';
$filter_method  = isset( $_GET['pay_method'] ) ? sanitize_text_field( wp_unslash( $_GET['pay_method'] ) ) : '';
$filter_status  = isset( $_GET['pay_status'] ) ? sanitize_text_field( wp_unslash( $_GET['pay_status'] ) ) : '';
$filter_valid   = isset( $_GET['pay_validity'] ) ? sanitize_text_field( wp_unslash( $_GET['pay_validity'] ) ) : '';
$start_date     = isset( $_GET['start_date'] ) ? sanitize_text_field( wp_unslash( $_GET['start_date'] ) ) : '';
$end_date       = isset( $_GET['end_date'] ) ? sanitize_text_field( wp_unslash( $_GET['end_date'] ) ) : '';
$current_page   = isset( $_GET['payments_page'] ) ? max( 1, intval( $_GET['payments_page'] ) ) : 1;
$per_page       = 20;
$offset         = ( $current_page - 1 ) * $per_page;

// Automatic balance-reconciliation rows are bookkeeping noise (the old backend
// list skipped them when rendering too).
$where  = array( '`discount` = 0', "( `note` IS NULL OR `note` != 'Automatic balance reconciliation' )" );
$params = array();

if ( '' !== $search ) {
	$like    = '%' . $wpdb->esc_like( $search ) . '%';
	$where[] = '( `transaction_id` LIKE %s OR `identifier` LIKE %s OR `note` LIKE %s OR CAST( `payment_id` AS CHAR ) LIKE %s OR CAST( `order_id` AS CHAR ) LIKE %s )';
	array_push( $params, $like, $like, $like, $like, $like );
}
if ( '' !== $filter_method ) {
	$where[]  = '`method` = %s';
	$params[] = $filter_method;
}
if ( '' !== $filter_status ) {
	$where[]  = '`payment_status` = %s';
	$params[] = $filter_status;
}
if ( '' !== $filter_valid ) {
	$where[]  = '`status` = %s';
	$params[] = $filter_valid;
}
if ( '' !== $start_date ) {
	$where[]  = '`date` >= %s';
	$params[] = $start_date . ' 00:00:00';
}
if ( '' !== $end_date ) {
	$where[]  = '`date` <= %s';
	$params[] = $end_date . ' 23:59:59';
}

$where_sql = implode( ' AND ', $where );

$count_sql   = "SELECT COUNT(*) FROM `{$payments_table}` WHERE {$where_sql}";
$total_rows  = $params
	? (int) $wpdb->get_var( $wpdb->prepare( $count_sql, $params ) ) // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL
	: (int) $wpdb->get_var( $count_sql ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL

$total_pages = ( $total_rows > 0 ) ? (int) ceil( $total_rows / $per_page ) : 1;

$rows_sql = "SELECT * FROM `{$payments_table}` WHERE {$where_sql} ORDER BY `payment_id` DESC LIMIT %d OFFSET %d";
$payments = $wpdb->get_results( $wpdb->prepare( $rows_sql, array_merge( $params, array( $per_page, $offset ) ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL

/* -------------------------------------------------------------------------
 * Headline figures (same "counts as received" rule the job balance uses:
 * an active, non-pending payment).
 * ---------------------------------------------------------------------- */
$received_sql = "SELECT
		COUNT(*) AS cnt,
		COALESCE( SUM( CASE WHEN `status` = 'active' AND `payment_status` != 'pending' THEN `amount` ELSE 0 END ), 0 ) AS received,
		COALESCE( SUM( CASE WHEN `payment_status` = 'pending' THEN 1 ELSE 0 END ), 0 ) AS pending_cnt,
		COALESCE( SUM( CASE WHEN `status` = 'active' AND `payment_status` != 'pending' AND `date` >= %s THEN `amount` ELSE 0 END ), 0 ) AS month_received
	FROM `{$payments_table}`
	WHERE `discount` = 0 AND ( `note` IS NULL OR `note` != 'Automatic balance reconciliation' )";

$stats = $wpdb->get_row( $wpdb->prepare( $received_sql, substr( wcrb_local_today(), 0, 7 ) . '-01 00:00:00' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL

$stats_cnt      = $stats ? (int) $stats->cnt : 0;
$stats_received = $stats ? (float) $stats->received : 0;
$stats_pending  = $stats ? (int) $stats->pending_cnt : 0;
$stats_month    = $stats ? (float) $stats->month_received : 0;

// Method options come from the payment methods the shop actually accepts.
$method_options = array();
if ( is_object( $PAYMENT_STATUS_OBJ ) && method_exists( $PAYMENT_STATUS_OBJ, 'wc_payment_method_label' ) ) {
	$known_methods = $wpdb->get_col( "SELECT DISTINCT `method` FROM `{$payments_table}` WHERE `discount` = 0 ORDER BY `method` ASC" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	foreach ( (array) $known_methods as $m ) {
		if ( '' === $m ) {
			continue;
		}
		$method_options[ $m ] = wp_strip_all_tags( $PAYMENT_STATUS_OBJ->wc_payment_method_label( $m ) );
	}
}
?>
<main class="dashboard-content container-fluid py-4">
	<!-- Stats Overview -->
	<div class="row g-3 mb-4" id="wcrbPaymentsStats">
		<div class="col">
			<div class="card stats-card bg-primary text-white">
				<div class="card-body text-center p-3">
					<div class="mb-2"><i class="bi bi-cash-stack fs-1 opacity-75"></i></div>
					<h6 class="card-title mb-1 text-white-50"><?php esc_html_e( 'Total Received', 'computer-repair-shop' ); ?></h6>
					<h3 class="mb-0"><?php echo esc_html( wc_cr_currency_format( $stats_received ) ); ?></h3>
				</div>
			</div>
		</div>
		<div class="col">
			<div class="card stats-card bg-success text-white">
				<div class="card-body text-center p-3">
					<div class="mb-2"><i class="bi bi-calendar-check fs-1 opacity-75"></i></div>
					<h6 class="card-title mb-1 text-white-50"><?php esc_html_e( 'Received This Month', 'computer-repair-shop' ); ?></h6>
					<h3 class="mb-0"><?php echo esc_html( wc_cr_currency_format( $stats_month ) ); ?></h3>
				</div>
			</div>
		</div>
		<div class="col">
			<div class="card stats-card bg-info text-white">
				<div class="card-body text-center p-3">
					<div class="mb-2"><i class="bi bi-receipt fs-1 opacity-75"></i></div>
					<h6 class="card-title mb-1 text-white-50"><?php esc_html_e( 'Payments', 'computer-repair-shop' ); ?></h6>
					<h3 class="mb-0"><?php echo esc_html( $stats_cnt ); ?></h3>
				</div>
			</div>
		</div>
		<div class="col">
			<div class="card stats-card bg-warning text-dark">
				<div class="card-body text-center p-3">
					<div class="mb-2"><i class="bi bi-hourglass-split fs-1 opacity-75"></i></div>
					<h6 class="card-title mb-1 opacity-75"><?php esc_html_e( 'Pending', 'computer-repair-shop' ); ?></h6>
					<h3 class="mb-0"><?php echo esc_html( $stats_pending ); ?></h3>
				</div>
			</div>
		</div>
	</div>
	<!-- Filters -->
	<div class="card mb-4">
		<div class="card-body">
			<form method="get" action="">
				<input type="hidden" name="screen" value="payments" />
				<div class="row g-3">
					<div class="col-md-3">
						<div class="input-group">
							<span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
							<input type="text" class="form-control border-start-0" name="pay_search"
								value="<?php echo esc_attr( $search ); ?>"
								placeholder="<?php esc_attr_e( 'Transaction ID, note, payment or job ID', 'computer-repair-shop' ); ?>" />
						</div>
					</div>
					<div class="col">
						<select name="pay_method" class="form-select">
							<option value=""><?php esc_html_e( 'Method (All)', 'computer-repair-shop' ); ?></option>
							<?php foreach ( $method_options as $m_value => $m_label ) : ?>
								<option value="<?php echo esc_attr( $m_value ); ?>" <?php selected( $filter_method, $m_value ); ?>><?php echo esc_html( $m_label ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="col">
						<select name="pay_status" class="form-select">
							<option value=""><?php esc_html_e( 'Status (All)', 'computer-repair-shop' ); ?></option>
							<option value="completed" <?php selected( $filter_status, 'completed' ); ?>><?php esc_html_e( 'Completed', 'computer-repair-shop' ); ?></option>
							<option value="pending" <?php selected( $filter_status, 'pending' ); ?>><?php esc_html_e( 'Pending', 'computer-repair-shop' ); ?></option>
						</select>
					</div>
					<div class="col">
						<select name="pay_validity" class="form-select">
							<option value=""><?php esc_html_e( 'Validity (All)', 'computer-repair-shop' ); ?></option>
							<option value="active" <?php selected( $filter_valid, 'active' ); ?>><?php esc_html_e( 'Active', 'computer-repair-shop' ); ?></option>
							<option value="inactive" <?php selected( $filter_valid, 'inactive' ); ?>><?php esc_html_e( 'Inactive', 'computer-repair-shop' ); ?></option>
						</select>
					</div>
					<div class="col">
						<input type="date" class="form-control" name="start_date" value="<?php echo esc_attr( $start_date ); ?>" title="<?php esc_attr_e( 'From date', 'computer-repair-shop' ); ?>" />
					</div>
					<div class="col">
						<input type="date" class="form-control" name="end_date" value="<?php echo esc_attr( $end_date ); ?>" title="<?php esc_attr_e( 'To date', 'computer-repair-shop' ); ?>" />
					</div>
					<div class="col">
						<div class="d-flex gap-2">
							<a class="btn btn-outline-secondary" href="<?php echo esc_url( add_query_arg( 'screen', 'payments', $page_url ) ); ?>" title="<?php esc_attr_e( 'Clear filters', 'computer-repair-shop' ); ?>">
								<i class="bi bi-arrow-clockwise"></i>
							</a>
							<?php if ( wc_rs_license_state() ) : ?>
							<button class="btn btn-primary">
							<?php else : ?>
							<?php /* Free version: filtering is Pro — type="button" plus the notice below. */ ?>
							<button type="button" class="btn btn-primary wcrb-pro-gated">
							<?php endif; ?>
								<i class="bi bi-funnel"></i> <?php esc_html_e( 'Filter', 'computer-repair-shop' ); ?>
							</button>
						</div>
					</div>
				</div>
			<?php if ( ! wc_rs_license_state() ) : ?>
			<div class="wcrb-pro-notice" style="display:none;">
				<?php echo wcrb_pro_required_notice(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static markup, text escaped inside the helper. ?>
			</div>
			<?php endif; ?>
			</form>
		</div>
	</div>

	<!-- Payments table -->
	<div class="card">
		<div class="card-header d-flex justify-content-between align-items-center">
			<h5 class="card-title mb-0"><?php esc_html_e( 'Payments', 'computer-repair-shop' ); ?></h5>
			<div class="d-flex align-items-center gap-2">
				<span class="wcrb-payments-msg small"></span>
				<span class="text-muted small">
					<?php
					printf(
						/* translators: 1: shown rows, 2: total rows */
						esc_html__( 'Showing %1$d of %2$d', 'computer-repair-shop' ),
						count( $payments ),
						(int) $total_rows
					);
					?>
				</span>
			</div>
		</div>
		<div class="card-body p-0" id="wcrbPaymentsList">
			<?php if ( empty( $payments ) ) : ?>
				<div class="text-muted text-center py-5">
					<i class="bi bi-cash-stack me-1"></i><?php esc_html_e( 'No payments found.', 'computer-repair-shop' ); ?>
				</div>
			<?php else : ?>
				<div class="table-responsive">
					<table class="table table-hover mb-0 table-striped">
						<thead class="table-light">
							<tr>
								<th class="ps-4"><?php esc_html_e( 'ID', 'computer-repair-shop' ); ?></th>
								<th><?php esc_html_e( 'Date', 'computer-repair-shop' ); ?></th>
								<th><?php esc_html_e( 'Job', 'computer-repair-shop' ); ?></th>
								<th><?php esc_html_e( 'Customer', 'computer-repair-shop' ); ?></th>
								<th><?php esc_html_e( 'Method', 'computer-repair-shop' ); ?></th>
								<th><?php esc_html_e( 'Transaction ID', 'computer-repair-shop' ); ?></th>
								<th><?php esc_html_e( 'Status', 'computer-repair-shop' ); ?></th>
								<th><?php esc_html_e( 'Validity', 'computer-repair-shop' ); ?></th>
								<th><?php esc_html_e( 'Note', 'computer-repair-shop' ); ?></th>
								<th><?php esc_html_e( 'Amount', 'computer-repair-shop' ); ?></th>
								<th class="text-end pe-4"><?php esc_html_e( 'Actions', 'computer-repair-shop' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php
							foreach ( $payments as $payment ) :
								$payment_id    = (int) $payment->payment_id;
								$order_id      = (int) $payment->order_id;
								$receiver_id   = (int) $payment->receiver_id;
								$is_active     = ( 'active' === $payment->status );
								$is_pending    = ( 'pending' === $payment->payment_status );
								$date_value    = $payment->date ? strtotime( $payment->date ) : 0;

								$customer      = $receiver_id ? get_userdata( $receiver_id ) : false;
								$customer_name = '';
								if ( $customer ) {
									$customer_name = trim( $customer->first_name . ' ' . $customer->last_name );
									if ( '' === $customer_name ) {
										$customer_name = $customer->display_name;
									}
								}

								$job_title  = $order_id ? get_the_title( $order_id ) : '';
								$job_id_txt = $order_id;
								if ( $order_id && class_exists( 'WCRB_JOBS_MANAGER' ) ) {
									$job_data = WCRB_JOBS_MANAGER::getInstance()->get_job_display_data( $order_id );
									if ( ! empty( $job_data['formatted_job_number'] ) ) {
										$job_id_txt = $job_data['formatted_job_number'];
									}
								}

								// Receipt runs on the front-end print screen (it verifies the nonce
								// and that the payment belongs to the job).
								$receipt_args = array(
									'screen'        => 'print-screen',
									'job_id'        => $order_id,
									'rbtemplate'    => 'payment_receipt',
									'payment_id'    => $payment_id,
									'data-security' => wp_create_nonce( 'wcrb_nonce_printscreen' ),
								);
								$print_url  = add_query_arg( $receipt_args, $page_url );
								$email_url  = add_query_arg( array_merge( $receipt_args, array( 'receipt' => 'email' ) ), $page_url );
								?>
								<tr>
									<td class="ps-4"><strong>#<?php echo esc_html( $payment_id ); ?></strong></td>
									<td>
										<?php echo esc_html( $date_value ? date_i18n( get_option( 'date_format' ), $date_value ) : '&mdash;' ); ?>
										<br><small class="text-muted"><?php echo esc_html( $date_value ? date_i18n( get_option( 'time_format' ), $date_value ) : '' ); ?></small>
									</td>
									<td>
										<?php if ( $order_id ) : ?>
											<a href="<?php echo esc_url( add_query_arg( array( 'screen' => 'edit-job', 'job_id' => $order_id ), $page_url ) ); ?>">
												<strong><?php echo esc_html( $job_id_txt ); ?></strong>
											</a>
											<?php if ( '' !== $job_title ) : ?>
												<br><small class="text-muted"><?php echo esc_html( $job_title ); ?></small>
											<?php endif; ?>
										<?php else : ?>
											<span class="text-muted">&mdash;</span>
										<?php endif; ?>
									</td>
									<td>
										<?php if ( '' !== $customer_name ) : ?>
											<?php echo esc_html( $customer_name ); ?>
										<?php else : ?>
											<span class="text-muted">&mdash;</span>
										<?php endif; ?>
									</td>
									<td>
										<?php
										echo esc_html(
											( is_object( $PAYMENT_STATUS_OBJ ) && method_exists( $PAYMENT_STATUS_OBJ, 'wc_payment_method_label' ) )
												? wp_strip_all_tags( $PAYMENT_STATUS_OBJ->wc_payment_method_label( $payment->method ) )
												: $payment->method
										);
										?>
									</td>
									<td><?php echo ( '' !== (string) $payment->transaction_id ) ? esc_html( $payment->transaction_id ) : '<span class="text-muted">&mdash;</span>'; ?></td>
									<td>
										<span class="badge <?php echo $is_pending ? 'bg-warning text-dark' : 'bg-success'; ?>">
											<?php
											echo esc_html(
												$is_pending
													? __( 'Pending', 'computer-repair-shop' )
													: ( function_exists( 'wc_return_payment_status' ) ? wp_strip_all_tags( wc_return_payment_status( $payment->payment_status ) ) : $payment->payment_status )
											);
											?>
										</span>
									</td>
									<?php // Validity: same toggle the job editor and the old backend table use. ?>
									<td>
										<a href="#" class="badge text-decoration-none wcrb-payment-validity <?php echo $is_active ? 'bg-success' : 'bg-secondary'; ?>"
											data-payment-id="<?php echo esc_attr( $payment_id ); ?>"
											data-security="<?php echo esc_attr( wp_create_nonce( 'request_statusupdates_security' ) ); ?>"
											title="<?php echo esc_attr( $is_active
												? __( 'Deactivate this payment', 'computer-repair-shop' )
												: __( 'Activate this payment', 'computer-repair-shop' ) ); ?>">
											<?php echo esc_html( $is_active
												? __( 'Active', 'computer-repair-shop' )
												: __( 'Inactive', 'computer-repair-shop' ) ); ?>
										</a>
									</td>
									<?php // Saved markup (e.g. the generated payment-link note) must stay clickable, exactly as in the job editor. ?>
									<td class="small"><?php echo wp_kses_post( (string) $payment->note ); ?></td>
									<td><strong><?php echo esc_html( wc_cr_currency_format( $payment->amount ) ); ?></strong></td>
									<td class="text-end pe-4 text-nowrap">
										<a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="<?php echo esc_url( $print_url ); ?>" title="<?php esc_attr_e( 'Print Receipt', 'computer-repair-shop' ); ?>">
											<i class="bi bi-printer"></i>
										</a>
										<a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="<?php echo esc_url( $email_url ); ?>" title="<?php esc_attr_e( 'Email Receipt to Customer', 'computer-repair-shop' ); ?>">
											<i class="bi bi-envelope"></i>
										</a>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
		</div>

		<?php if ( $total_pages > 1 ) : ?>
			<div class="card-footer">
				<nav>
					<ul class="pagination justify-content-center mb-0">
						<?php
						$base_args = array(
							'screen'       => 'payments',
							'pay_search'   => $search,
							'pay_method'   => $filter_method,
							'pay_status'   => $filter_status,
							'pay_validity' => $filter_valid,
							'start_date'   => $start_date,
							'end_date'     => $end_date,
						);
						for ( $p = 1; $p <= $total_pages; $p++ ) :
							if ( $total_pages > 9 && $p > 3 && $p < $total_pages - 2 && abs( $p - $current_page ) > 1 ) :
								if ( 4 === $p || $total_pages - 3 === $p ) :
									?>
									<li class="page-item disabled"><span class="page-link">&hellip;</span></li>
									<?php
								endif;
								continue;
							endif;
							?>
							<li class="page-item <?php echo ( $p === $current_page ) ? 'active' : ''; ?>">
								<a class="page-link" href="<?php echo esc_url( add_query_arg( array_merge( $base_args, array( 'payments_page' => $p ) ), $page_url ) ); ?>"><?php echo esc_html( $p ); ?></a>
							</li>
						<?php endfor; ?>
					</ul>
				</nav>
			</div>
		<?php endif; ?>
	</div>
</main>
