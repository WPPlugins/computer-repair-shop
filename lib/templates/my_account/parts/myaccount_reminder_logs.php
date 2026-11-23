<?php
/**
 * My Account — Reminder Logs screen (screen=reminder-logs).
 *
 * Front-end view of the reminder history (wc_cr_reminder_logs), plus the two
 * setup shortcuts for the maintenance and next-service reminders, which live on
 * the RepairBuddy settings page.
 *
 * @package computer-repair-shop
 */

defined( 'ABSPATH' ) || exit;

if ( 'store_manager' !== $role && 'administrator' !== $role ) {
	echo esc_html__( 'You do not have sufficient permissions to access this page.', 'computer-repair-shop' );
	return;
}

global $wpdb;

$logs_table      = $wpdb->prefix . 'wc_cr_reminder_logs';
$reminders_table = $wpdb->prefix . 'wc_cr_maint_reminders';
$page_url       = get_permalink( $_mainpage );

// Settings shortcuts (both reminders are configured on the RepairBuddy settings page).
$settings_url = admin_url( 'admin.php?page=wc-computer-rep-shop-handle' );
$maintenance_setup_url = $settings_url . '#wc_rb_maintenance_reminder';
$next_service_setup_url = $settings_url . '#wc_rb_next_service_reminder';

/* -------------------------------------------------------------------------
 * Filters
 * ---------------------------------------------------------------------- */
$search       = isset( $_GET['rem_search'] ) ? sanitize_text_field( wp_unslash( $_GET['rem_search'] ) ) : '';
$filter_status = isset( $_GET['rem_status'] ) ? sanitize_text_field( wp_unslash( $_GET['rem_status'] ) ) : '';
$start_date   = isset( $_GET['start_date'] ) ? sanitize_text_field( wp_unslash( $_GET['start_date'] ) ) : '';
$end_date     = isset( $_GET['end_date'] ) ? sanitize_text_field( wp_unslash( $_GET['end_date'] ) ) : '';
$current_page = isset( $_GET['rem_page'] ) ? max( 1, intval( $_GET['rem_page'] ) ) : 1;
$per_page     = 25;
$offset       = ( $current_page - 1 ) * $per_page;

$where  = array( '1=1' );
$params = array();

if ( '' !== $search ) {
	$like    = '%' . $wpdb->esc_like( $search ) . '%';
	$where[] = '( `email_to` LIKE %s OR `sms_to` LIKE %s OR `status` LIKE %s OR CAST( `job_id` AS CHAR ) LIKE %s OR CAST( `log_id` AS CHAR ) LIKE %s )';
	array_push( $params, $like, $like, $like, $like, $like );
}
if ( '' !== $filter_status ) {
	$where[]  = '`status` = %s';
	$params[] = $filter_status;
}
if ( '' !== $start_date ) {
	$where[]  = '`datetime` >= %s';
	$params[] = $start_date . ' 00:00:00';
}
if ( '' !== $end_date ) {
	$where[]  = '`datetime` <= %s';
	$params[] = $end_date . ' 23:59:59';
}

$where_sql = implode( ' AND ', $where );

$count_sql  = "SELECT COUNT(*) FROM `{$logs_table}` WHERE {$where_sql}";
$total_rows = $params
	? (int) $wpdb->get_var( $wpdb->prepare( $count_sql, $params ) ) // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
	: (int) $wpdb->get_var( $count_sql ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared

$total_pages = ( $total_rows > 0 ) ? (int) ceil( $total_rows / $per_page ) : 1;

$rows_sql = "SELECT * FROM `{$logs_table}` WHERE {$where_sql} ORDER BY `log_id` DESC LIMIT %d OFFSET %d";
$logs     = $wpdb->get_results( $wpdb->prepare( $rows_sql, array_merge( $params, array( $per_page, $offset ) ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared

/* -------------------------------------------------------------------------
 * Headline figures + filter options
 * ---------------------------------------------------------------------- */
$totals = $wpdb->get_row( "SELECT
		COUNT(*) AS n,
		COALESCE( SUM( CASE WHEN `email_to` != '' THEN 1 ELSE 0 END ), 0 ) AS emails,
		COALESCE( SUM( CASE WHEN `sms_to` != '' THEN 1 ELSE 0 END ), 0 ) AS sms,
		MAX( `datetime` ) AS last_sent
	FROM `{$logs_table}`" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

$status_options = $wpdb->get_col( "SELECT DISTINCT `status` FROM `{$logs_table}` WHERE `status` != '' ORDER BY `status` ASC" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
?>
<main class="dashboard-content container-fluid py-4">

	<!-- Setup shortcuts -->
	<div class="card mb-4">
		<div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
			<div>
				<h4 class="mb-1"><?php esc_html_e( 'Reminder Logs', 'computer-repair-shop' ); ?></h4>
				<p class="text-muted mb-0"><?php esc_html_e( 'Every reminder the system has sent, and the two reminders you can set up.', 'computer-repair-shop' ); ?></p>
			</div>
			<div class="d-flex flex-wrap gap-2">
				<a class="btn btn-primary" rel="noopener" href="<?php echo esc_url( $maintenance_setup_url ); ?>">
					<i class="bi bi-tools me-1"></i><?php esc_html_e( 'Setup Maintenance Reminder', 'computer-repair-shop' ); ?>
				</a>
				<a class="btn btn-primary" rel="noopener" href="<?php echo esc_url( $next_service_setup_url ); ?>">
					<i class="bi bi-calendar-check me-1"></i><?php esc_html_e( 'Setup Next Service Date Reminder', 'computer-repair-shop' ); ?>
				</a>
			</div>
		</div>
	</div>

	<!-- Stats Overview -->
	<div class="row g-3 mb-4">
		<div class="col">
			<div class="card stats-card bg-primary text-white">
				<div class="card-body text-center p-3">
					<div class="mb-2"><i class="bi bi-bell fs-1 opacity-75"></i></div>
					<h6 class="card-title mb-1 text-white-50"><?php esc_html_e( 'Reminders Sent', 'computer-repair-shop' ); ?></h6>
					<h3 class="mb-0"><?php echo esc_html( $totals ? $totals->n : 0 ); ?></h3>
				</div>
			</div>
		</div>
		<div class="col">
			<div class="card stats-card bg-info text-white">
				<div class="card-body text-center p-3">
					<div class="mb-2"><i class="bi bi-envelope fs-1 opacity-75"></i></div>
					<h6 class="card-title mb-1 text-white-50"><?php esc_html_e( 'Emails', 'computer-repair-shop' ); ?></h6>
					<h3 class="mb-0"><?php echo esc_html( $totals ? $totals->emails : 0 ); ?></h3>
				</div>
			</div>
		</div>
		<div class="col">
			<div class="card stats-card bg-success text-white">
				<div class="card-body text-center p-3">
					<div class="mb-2"><i class="bi bi-chat-dots fs-1 opacity-75"></i></div>
					<h6 class="card-title mb-1 text-white-50"><?php esc_html_e( 'SMS', 'computer-repair-shop' ); ?></h6>
					<h3 class="mb-0"><?php echo esc_html( $totals ? $totals->sms : 0 ); ?></h3>
				</div>
			</div>
		</div>
		<div class="col">
			<div class="card stats-card bg-secondary text-white">
				<div class="card-body text-center p-3">
					<div class="mb-2"><i class="bi bi-clock-history fs-1 opacity-75"></i></div>
					<h6 class="card-title mb-1 text-white-50"><?php esc_html_e( 'Last Sent', 'computer-repair-shop' ); ?></h6>
					<h5 class="mb-0">
						<?php
						echo esc_html(
							( $totals && ! empty( $totals->last_sent ) )
								? date_i18n( get_option( 'date_format' ), strtotime( $totals->last_sent ) )
								: '—'
						);
						?>
					</h5>
				</div>
			</div>
		</div>
	</div>

	<!-- Filters -->
	<div class="card mb-4">
		<div class="card-body">
			<form method="get" action="">
				<input type="hidden" name="screen" value="reminder-logs" />
				<div class="row g-3">
					<div class="col-md-4">
						<div class="input-group">
							<span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
							<input type="text" class="form-control border-start-0" name="rem_search"
								value="<?php echo esc_attr( $search ); ?>"
								placeholder="<?php esc_attr_e( 'Email, SMS, status, log or job ID', 'computer-repair-shop' ); ?>" />
						</div>
					</div>
					<div class="col">
						<select name="rem_status" class="form-select">
							<option value=""><?php esc_html_e( 'Status (All)', 'computer-repair-shop' ); ?></option>
							<?php foreach ( (array) $status_options as $status_option ) : ?>
								<option value="<?php echo esc_attr( $status_option ); ?>" <?php selected( $filter_status, $status_option ); ?>><?php echo esc_html( ucwords( str_replace( '_', ' ', $status_option ) ) ); ?></option>
							<?php endforeach; ?>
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
							<a class="btn btn-outline-secondary" href="<?php echo esc_url( add_query_arg( 'screen', 'reminder-logs', $page_url ) ); ?>" title="<?php esc_attr_e( 'Clear filters', 'computer-repair-shop' ); ?>">
								<i class="bi bi-arrow-clockwise"></i>
							</a>
							<button class="btn btn-primary">
								<i class="bi bi-funnel"></i> <?php esc_html_e( 'Filter', 'computer-repair-shop' ); ?>
							</button>
						</div>
					</div>
				</div>
			</form>
		</div>
	</div>

	<!-- Logs -->
	<div class="card">
		<div class="card-header d-flex justify-content-between align-items-center">
			<h5 class="card-title mb-0"><?php esc_html_e( 'Reminder History', 'computer-repair-shop' ); ?></h5>
			<span class="text-muted small">
				<?php
				printf(
					/* translators: 1: shown rows, 2: total rows */
					esc_html__( 'Showing %1$d of %2$d', 'computer-repair-shop' ),
					count( $logs ),
					(int) $total_rows
				);
				?>
			</span>
		</div>
		<div class="card-body p-0">
			<?php if ( empty( $logs ) ) : ?>
				<div class="text-muted text-center py-5">
					<i class="bi bi-bell-slash me-1"></i><?php esc_html_e( 'No reminder logs found.', 'computer-repair-shop' ); ?>
				</div>
			<?php else : ?>
				<div class="table-responsive">
					<table class="table table-hover mb-0 table-striped">
						<thead class="table-light">
							<tr>
								<th class="ps-4"><?php esc_html_e( 'ID', 'computer-repair-shop' ); ?></th>
								<th><?php esc_html_e( 'Date', 'computer-repair-shop' ); ?></th>
								<th><?php esc_html_e( 'Customer', 'computer-repair-shop' ); ?></th>
								<th><?php esc_html_e( 'Job', 'computer-repair-shop' ); ?></th>
								<th><?php esc_html_e( 'Reminder', 'computer-repair-shop' ); ?></th>
								<th><?php esc_html_e( 'Sent To', 'computer-repair-shop' ); ?></th>
								<th><?php esc_html_e( 'Status', 'computer-repair-shop' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php
							foreach ( $logs as $log ) :
								$log_id     = (int) $log->log_id;
								$job_id     = (int) $log->job_id;
								$customer   = (int) $log->customer_id ? get_userdata( (int) $log->customer_id ) : false;
								$cust_name  = '';
								if ( $customer ) {
									$cust_name = trim( $customer->first_name . ' ' . $customer->last_name );
									if ( '' === $cust_name ) {
										$cust_name = $customer->display_name;
									}
								}

								$job_number = $job_id;
								if ( $job_id && class_exists( 'WCRB_JOBS_MANAGER' ) ) {
									$job_data = WCRB_JOBS_MANAGER::getInstance()->get_job_display_data( $job_id );
									if ( ! empty( $job_data['formatted_job_number'] ) ) {
										$job_number = $job_data['formatted_job_number'];
									}
								}

								// Reminder name (blank for one-off / admin copies).
								$reminder_name = '';
								if ( (int) $log->reminder_id ) {
									$reminder_name = (string) $wpdb->get_var( $wpdb->prepare( "SELECT `name` FROM `{$reminders_table}` WHERE `reminder_id` = %d", (int) $log->reminder_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
								}

								$channels = array();
								if ( ! empty( $log->email_to ) ) {
									$channels[] = '<i class="bi bi-envelope me-1"></i>' . esc_html( $log->email_to );
								}
								if ( ! empty( $log->sms_to ) ) {
									$channels[] = '<i class="bi bi-chat-dots me-1"></i>' . esc_html( $log->sms_to );
								}
								?>
								<tr>
									<td class="ps-4"><strong>#<?php echo esc_html( $log_id ); ?></strong></td>
									<td>
										<?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $log->datetime ) ) ); ?>
										<br><small class="text-muted"><?php echo esc_html( date_i18n( get_option( 'time_format' ), strtotime( $log->datetime ) ) ); ?></small>
									</td>
									<td>
										<?php if ( '' !== $cust_name ) : ?>
											<?php echo esc_html( $cust_name ); ?>
										<?php else : ?>
											<span class="text-muted">&mdash;</span>
										<?php endif; ?>
									</td>
									<td>
										<?php if ( $job_id ) : ?>
											<a href="<?php echo esc_url( add_query_arg( array( 'screen' => 'edit-job', 'job_id' => $job_id ), $page_url ) ); ?>">
												<strong><?php echo esc_html( $job_number ); ?></strong>
											</a>
											<br><small class="text-muted"><?php echo esc_html( get_the_title( $job_id ) ); ?></small>
										<?php else : ?>
											<span class="text-muted">&mdash;</span>
										<?php endif; ?>
									</td>
									<td>
										<?php if ( '' !== $reminder_name ) : ?>
											<?php echo esc_html( $reminder_name ); ?>
										<?php else : ?>
											<span class="text-muted">&mdash;</span>
										<?php endif; ?>
									</td>
									<td>
										<?php
										if ( $channels ) {
											echo wp_kses_post( implode( '<br>', $channels ) );
										} else {
											echo '<span class="text-muted">&mdash;</span>';
										}
										?>
									</td>
									<td>
										<?php if ( ! empty( $log->status ) ) : ?>
											<span class="badge bg-secondary"><?php echo esc_html( ucwords( str_replace( '_', ' ', $log->status ) ) ); ?></span>
										<?php else : ?>
											<span class="text-muted">&mdash;</span>
										<?php endif; ?>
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
							'screen'     => 'reminder-logs',
							'rem_search' => $search,
							'rem_status' => $filter_status,
							'start_date' => $start_date,
							'end_date'   => $end_date,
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
								<a class="page-link" href="<?php echo esc_url( add_query_arg( array_merge( $base_args, array( 'rem_page' => $p ) ), $page_url ) ); ?>"><?php echo esc_html( $p ); ?></a>
							</li>
						<?php endfor; ?>
					</ul>
				</nav>
			</div>
		<?php endif; ?>
	</div>
</main>
