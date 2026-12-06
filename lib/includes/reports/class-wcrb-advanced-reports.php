<?php
/**
 * RepairBuddy — advanced reports.
 *
 * Reports that go beyond the original "jobs & money in a date range" set.
 * They follow the same shape as the built-in ones (criteria form -> report with a
 * Print button) and are listed on the front-end Reports screen (`?screen=reports`).
 *
 *   1. pnl                    Profit & Loss (+ expenses by category)
 *   2. ar_aging               Outstanding balances / AR aging
 *   3. stage_turnaround       Jobs by stage + turnaround time
 *   4. technician_performance Technician workload, hours & revenue
 *   5. estimate_pipeline      Estimate pipeline & conversion
 *   6. expenses_detailed      Every expense in the period
 *   7. expenses_by_category   Spend per category and expense type
 *
 * @package computer-repair-shop
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WCRB_ADVANCED_REPORTS' ) ) :

class WCRB_ADVANCED_REPORTS {

	private static $instance = null;

	/** Statuses whose stage counts as "work finished". */
	private $done_stages = array( 'done' );

	public static function getInstance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/* ---------------------------------------------------------------------
	 * Registry + dispatch
	 * ------------------------------------------------------------------ */

	/**
	 * Report definitions (label/group/icon/description).
	 */
	public function types() {
		return array(
			'pnl'                    => array(
				'group' => __( 'Financial', 'computer-repair-shop' ),
				'label' => __( 'Profit & Loss', 'computer-repair-shop' ),
				'icon'  => 'bi bi-cash-coin',
				'desc'  => __( 'Money received minus expenses per period, margin, and where the expenses went.', 'computer-repair-shop' ),
				'args'  => array( 'start_date', 'end_date', 'group' ),
			),
			'ar_aging'               => array(
				'group' => __( 'Financial', 'computer-repair-shop' ),
				'label' => __( 'Outstanding Balances (AR Aging)', 'computer-repair-shop' ),
				'icon'  => __( 'bi bi-hourglass-split', 'computer-repair-shop' ),
				'desc'  => __( 'What customers still owe, aged into 0-7 / 8-30 / 31-60 / 60+ days.', 'computer-repair-shop' ),
				'args'  => array( 'as_of', 'stages' ),
			),
			'stage_turnaround'       => array(
				'group' => __( 'Operations', 'computer-repair-shop' ),
				'label' => __( 'Jobs by Stage & Turnaround', 'computer-repair-shop' ),
				'icon'  => 'bi bi-diagram-3',
				'desc'  => __( 'Where jobs sit right now, how long they spend in each status, and how fast completed jobs finish.', 'computer-repair-shop' ),
				'args'  => array( 'start_date', 'end_date' ),
			),
			'technician_performance' => array(
				'group' => __( 'Technicians Reports', 'computer-repair-shop' ),
				'label' => __( 'Technician Workload, Hours & Revenue', 'computer-repair-shop' ),
				'icon'  => 'bi bi-person-workspace',
				'desc'  => __( 'Per technician: jobs assigned/completed, turnaround, logged hours, labour cost and revenue.', 'computer-repair-shop' ),
				'args'  => array( 'start_date', 'end_date' ),
			),
			'estimate_pipeline'      => array(
				'group' => __( 'Estimates', 'computer-repair-shop' ),
				'label' => __( 'Estimate Pipeline & Conversion', 'computer-repair-shop' ),
				'icon'  => 'bi bi-funnel',
				'desc'  => __( 'Pending vs approved vs rejected with values, conversion rate, and the oldest estimates awaiting a decision.', 'computer-repair-shop' ),
				'args'  => array( 'start_date', 'end_date' ),
			),
			'expenses_detailed'      => array(
				'group' => __( 'Expenses Reports', 'computer-repair-shop' ),
				'label' => __( 'Expenses Detailed', 'computer-repair-shop' ),
				'icon'  => 'bi bi-receipt',
				'desc'  => __( 'Every expense in the period with its category, type, payment method and job, plus the period total.', 'computer-repair-shop' ),
				'args'  => array( 'start_date', 'end_date' ),
			),
			'expenses_by_category'   => array(
				'group' => __( 'Expenses Reports', 'computer-repair-shop' ),
				'label' => __( 'Expenses By Category', 'computer-repair-shop' ),
				'icon'  => 'bi bi-pie-chart',
				'desc'  => __( 'Where the money went: totals, average bill and share of spending per category and expense type.', 'computer-repair-shop' ),
				'args'  => array( 'start_date', 'end_date' ),
			),
			'discounts'              => array(
				'group' => __( 'Sales Reports', 'computer-repair-shop' ),
				'label' => __( 'Discounts Given', 'computer-repair-shop' ),
				'icon'  => 'bi bi-tag',
				'desc'  => __( 'Every discounted job in the period: the discount, the bill before it, how much of the bill was discounted, and the totals for the period.', 'computer-repair-shop' ),
				'args'  => array( 'start_date', 'end_date' ),
			),
		);
	}

	/**
	 * Report slugs handled by this class.
	 */
	public function slugs() {
		return array_keys( $this->types() );
	}

	/**
	 * Criteria form for a report (echoed).
	 *
	 * @param string $type     Report slug.
	 * @param string $page_url Reports screen URL.
	 */
	public function criteria_form( $type, $page_url ) {
		$types = $this->types();
		if ( ! isset( $types[ $type ] ) ) {
			return;
		}

		$range = $this->range( $_GET );
		$args  = isset( $types[ $type ]['args'] ) ? $types[ $type ]['args'] : array( 'start_date', 'end_date' );
		$form_action = add_query_arg( 'screen', 'reports', $page_url );
		?>
		<div class="card job-widget mb-4">
			<div class="widget-header">
				<h5 class="mb-0"><i class="<?php echo esc_attr( $types[ $type ]['icon'] ); ?> me-2 text-primary"></i><?php echo esc_html( $types[ $type ]['label'] ); ?></h5>
			</div>
			<div class="widget-body">
				<p class="text-muted small"><?php echo esc_html( $types[ $type ]['desc'] ); ?></p>
				<form method="get" action="<?php echo esc_url( $form_action ); ?>">
					<input type="hidden" name="screen" value="reports" />
					<input type="hidden" name="report_type" value="<?php echo esc_attr( $type ); ?>" />
					<div class="row g-3">
						<?php if ( in_array( 'start_date', $args, true ) ) : ?>
							<div class="col-md-3">
								<label class="form-label"><?php esc_html_e( 'From date', 'computer-repair-shop' ); ?></label>
								<input type="date" class="form-control" name="start_date" value="<?php echo esc_attr( $range['start'] ); ?>" />
							</div>
							<div class="col-md-3">
								<label class="form-label"><?php esc_html_e( 'To date', 'computer-repair-shop' ); ?></label>
								<input type="date" class="form-control" name="end_date" value="<?php echo esc_attr( $range['end'] ); ?>" />
							</div>
						<?php endif; ?>

						<?php if ( in_array( 'as_of', $args, true ) ) : ?>
							<div class="col-md-3">
								<label class="form-label"><?php esc_html_e( 'As of date', 'computer-repair-shop' ); ?></label>
								<input type="date" class="form-control" name="as_of" value="<?php echo esc_attr( isset( $_GET['as_of'] ) ? sanitize_text_field( $_GET['as_of'] ) : current_time( 'Y-m-d' ) ); ?>" />
							</div>
						<?php endif; ?>

						<?php if ( in_array( 'group', $args, true ) ) : ?>
							<div class="col-md-3">
								<label class="form-label"><?php esc_html_e( 'Group by', 'computer-repair-shop' ); ?></label>
								<select class="form-select" name="group">
									<?php
									$group_now = isset( $_GET['group'] ) ? sanitize_text_field( $_GET['group'] ) : 'month';
									foreach ( array( 'day' => __( 'Day', 'computer-repair-shop' ), 'week' => __( 'Week', 'computer-repair-shop' ), 'month' => __( 'Month', 'computer-repair-shop' ) ) as $gk => $gl ) :
										?>
										<option value="<?php echo esc_attr( $gk ); ?>" <?php selected( $group_now, $gk ); ?>><?php echo esc_html( $gl ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>
						<?php endif; ?>

						<?php if ( in_array( 'stages', $args, true ) ) : ?>
							<?php
							$selected_stages = isset( $_GET['stages'] ) ? (array) $_GET['stages'] : array( 'inprocess', 'review', 'done' );
							$selected_stages = array_map( 'sanitize_text_field', $selected_stages );
							?>
							<div class="col-12">
								<label class="form-label"><?php esc_html_e( 'Which jobs count as receivable', 'computer-repair-shop' ); ?></label>
								<div class="d-flex flex-wrap gap-3">
									<?php foreach ( $this->stages() as $stage_slug => $stage_label ) : ?>
										<div class="form-check">
											<input class="form-check-input" type="checkbox" name="stages[]" id="stages_<?php echo esc_attr( $stage_slug ); ?>"
												value="<?php echo esc_attr( $stage_slug ); ?>" <?php checked( in_array( $stage_slug, $selected_stages, true ) ); ?> />
											<label class="form-check-label" for="stages_<?php echo esc_attr( $stage_slug ); ?>"><?php echo esc_html( $stage_label ); ?></label>
										</div>
									<?php endforeach; ?>
								</div>
								<p class="text-muted small mb-0 mt-1"><?php esc_html_e( 'Quotes are excluded by default — they are not money owed yet.', 'computer-repair-shop' ); ?></p>
							</div>
						<?php endif; ?>

						<div class="col-12">
							<button class="btn btn-primary">
								<i class="bi bi-play-circle me-1"></i><?php esc_html_e( 'Generate Report', 'computer-repair-shop' ); ?>
							</button>
							<a class="btn btn-outline-secondary" href="<?php echo esc_url( add_query_arg( array( 'screen' => 'reports', 'report_type' => $type ), $page_url ) ); ?>">
								<?php esc_html_e( 'Reset', 'computer-repair-shop' ); ?>
							</a>
						</div>
					</div>
				</form>
			</div>
		</div>
		<?php
	}

	/**
	 * Render a report (echoed).
	 *
	 * @param string $type     Report slug.
	 * @param array  $args     $_GET (sanitised per key by the caller).
	 * @param string $page_url Reports screen URL.
	 */
	public function render( $type, $args, $page_url ) {
		switch ( $type ) {
			case 'pnl':
				$this->render_pnl( $args );
				break;
			case 'ar_aging':
				$this->render_ar_aging( $args );
				break;
			case 'stage_turnaround':
				$this->render_stage_turnaround( $args );
				break;
			case 'technician_performance':
				$this->render_technician_performance( $args );
				break;
			case 'estimate_pipeline':
				$this->render_estimate_pipeline( $args );
				break;
			case 'expenses_detailed':
				$this->render_expenses_detailed( $args );
				break;
			case 'expenses_by_category':
				$this->render_expenses_by_category( $args );
				break;
			case 'discounts':
				$this->render_discounts( $args );
				break;
		}
	}

	/* ---------------------------------------------------------------------
	 * Shared helpers
	 * ------------------------------------------------------------------ */

	/**
	 * Sanitised date range (defaults to the current month).
	 */
	private function range( $args ) {
		$start = isset( $args['start_date'] ) ? sanitize_text_field( $args['start_date'] ) : '';
		$end   = isset( $args['end_date'] ) ? sanitize_text_field( $args['end_date'] ) : '';

		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $start ) ) {
			// Site-timezone first of the month (date() would return the UTC month).
			$start = wcrb_local_today();
			$start = substr( $start, 0, 7 ) . '-01';
		}
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $end ) ) {
			$end = current_time( 'Y-m-d' );
		}

		return array( 'start' => $start, 'end' => $end );
	}

	/**
	 * Stage groups used by the job statuses (todo / inprocess / review / done / cancelled).
	 */
	private function stages() {
		return array(
			'todo'      => __( 'Quotes / new (todo)', 'computer-repair-shop' ),
			'inprocess' => __( 'In process', 'computer-repair-shop' ),
			'review'    => __( 'Ready / review', 'computer-repair-shop' ),
			'done'      => __( 'Done / delivered', 'computer-repair-shop' ),
			'cancelled' => __( 'Cancelled', 'computer-repair-shop' ),
		);
	}

	/**
	 * Job statuses: slug => array( name, stage ).
	 */
	private function job_statuses() {
		global $wpdb;

		$rows  = $wpdb->get_results( "SELECT status_slug, status_name, stage FROM {$wpdb->prefix}wc_cr_job_status" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$by_slug = array();
		foreach ( (array) $rows as $row ) {
			$by_slug[ $row->status_slug ] = array(
				'name'  => $row->status_name,
				'stage' => ( '' === $row->stage ) ? 'inprocess' : $row->stage,
			);
		}
		return $by_slug;
	}

	/**
	 * Status name (lower-cased) => stage, for matching history rows.
	 */
	private function stage_by_name() {
		$map = array();
		foreach ( $this->job_statuses() as $slug => $meta ) {
			$map[ strtolower( $meta['name'] ) ] = $meta['stage'];
			$map[ strtolower( $slug ) ]        = $meta['stage'];
		}
		// Legacy slugs that appear on jobs but not in the status table.
		$map['new'] = 'todo';
		return $map;
	}

	/**
	 * Money received in a period (the rule the job balance uses: active, not pending).
	 */
	private function received_between( $start, $end ) {
		global $wpdb;

		return (float) $wpdb->get_var( $wpdb->prepare(
			"SELECT COALESCE(SUM(amount),0) FROM {$wpdb->prefix}wc_cr_payments
			 WHERE discount = 0 AND status = 'active' AND payment_status != 'pending'
			   AND `date` >= %s AND `date` <= %s",
			$start . ' 00:00:00',
			$end . ' 23:59:59'
		) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Expenses in a period (void/refunded excluded: they are not a cost).
	 */
	private function expenses_between( $start, $end, $by_category = false ) {
		global $wpdb;

		// Same net-of-reclaimable-tax rule as the P&L above.
		$cost = 'IF(e.tax_included = 1, e.total_amount, e.amount)';

		$sql = "SELECT c.category_name AS label, COUNT(*) AS n, COALESCE(SUM({$cost}),0) AS total
				FROM {$wpdb->prefix}wc_cr_expenses e
				LEFT JOIN {$wpdb->prefix}wc_cr_expense_categories c ON c.category_id = e.category_id
				WHERE e.status = 'active' AND e.expense_date >= %s AND e.expense_date <= %s
				GROUP BY c.category_name";
		if ( ! $by_category ) {
			$sql = "SELECT COUNT(*) AS n, COALESCE(SUM({$cost}),0) AS total
					FROM {$wpdb->prefix}wc_cr_expenses e
					WHERE e.status = 'active' AND e.expense_date >= %s AND e.expense_date <= %s";
		}

		return $wpdb->get_results( $wpdb->prepare( $sql, $start, $end ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
	}

	/**
	 * Report shell: title, meta line, Print button, footer note.
	 */
	/**
	 * Report shell — the same header every backend report uses: the company block
	 * from wc_get_report_head(), a centred title and the statement period line.
	 */
	private function open_report( $title, $period = '' ) {
		?>
		<div class="invoice-box report-container wcrb-advanced-report">
			<?php
			if ( function_exists( 'wc_get_report_head' ) ) {
				echo wp_kses( wc_get_report_head( $title ), wc_return_allowed_tags() );
			}
			?>
			<div id="table_div">
				<div class="wc-rb-report-title"><h2><?php echo esc_html( $title ); ?></h2></div>
				<div class="wc-rb-report-period">
					<p>
						<span class="todayDate"><strong><?php esc_html_e( 'Today', 'computer-repair-shop' ); ?>:</strong> <?php echo esc_html( date_i18n( get_option( 'date_format' ) ) ); ?></span>
						<?php if ( '' !== $period ) : ?>
							<span class="statementPeriod"><strong><?php esc_html_e( 'Statement Period', 'computer-repair-shop' ); ?>:</strong> <?php echo esc_html( $period ); ?></span>
						<?php endif; ?>
					</p>
				</div>
		<?php
	}

	/**
	 * Footer + Print button, exactly like the generators output.
	 */
	private function close_report() {
		?>
		<p align="center"><?php esc_html_e( 'This is computer generated statement does not need signature.', 'computer-repair-shop' ); ?></p>
			</div><!-- /#table_div -->
			<button id="btnPrint" class="hidden-print button button-primary"><?php esc_html_e( 'Print', 'computer-repair-shop' ); ?></button>
		</div><!-- /.invoice-box -->
		<?php
	}

	private function fmt( $amount ) {
		return function_exists( 'wc_cr_currency_format' ) ? wc_cr_currency_format( (float) $amount ) : number_format( (float) $amount, 2 );
	}

	private function pct( $part, $whole ) {
		return ( $whole > 0 ) ? round( ( $part / $whole ) * 100, 1 ) . '%' : '—';
	}

	/* ---------------------------------------------------------------------
	 * 1. Profit & Loss
	 * ------------------------------------------------------------------ */
	private function render_pnl( $args ) {
		global $wpdb;

		$range = $this->range( $args );
		$group = isset( $args['group'] ) ? sanitize_text_field( $args['group'] ) : 'month';
		if ( ! in_array( $group, array( 'day', 'week', 'month' ), true ) ) {
			$group = 'month';
		}

		$fmt_sql = ( 'day' === $group ) ? '%Y-%m-%d' : ( ( 'week' === $group ) ? '%x-W%v' : '%Y-%m' );

		$revenue = $wpdb->get_results( $wpdb->prepare(
			"SELECT DATE_FORMAT(`date`, %s) AS bucket, COUNT(*) AS n, COALESCE(SUM(amount),0) AS total
			 FROM {$wpdb->prefix}wc_cr_payments
			 WHERE discount = 0 AND status = 'active' AND payment_status != 'pending'
			   AND `date` >= %s AND `date` <= %s
			 GROUP BY bucket ORDER BY bucket ASC",
			$fmt_sql,
			$range['start'] . ' 00:00:00',
			$range['end'] . ' 23:59:59'
		) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		// Expenses are counted net of tax when the tax is reclaimable (tax added on
		// top) and gross when it is included in the amount, so the figure compared
		// against net payments is the real cost to the business.
		$expenses = $wpdb->get_results( $wpdb->prepare(
			"SELECT DATE_FORMAT(expense_date, %s) AS bucket, COUNT(*) AS n,
			        COALESCE(SUM(IF(tax_included = 1, total_amount, amount)),0) AS total
			 FROM {$wpdb->prefix}wc_cr_expenses
			 WHERE status = 'active' AND expense_date >= %s AND expense_date <= %s
			 GROUP BY bucket ORDER BY bucket ASC",
			$fmt_sql,
			$range['start'],
			$range['end']
		) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		$buckets = array();
		foreach ( (array) $revenue as $row ) {
			$buckets[ $row->bucket ]['revenue']  = (float) $row->total;
			$buckets[ $row->bucket ]['payments'] = (int) $row->n;
		}
		foreach ( (array) $expenses as $row ) {
			$buckets[ $row->bucket ]['expenses'] = (float) $row->total;
			$buckets[ $row->bucket ]['bills']    = (int) $row->n;
		}
		ksort( $buckets );

		$by_category = $this->expenses_between( $range['start'], $range['end'], true );

		$tot_revenue  = 0;
		$tot_expenses = 0;
		foreach ( $buckets as $row ) {
			$tot_revenue  += isset( $row['revenue'] ) ? $row['revenue'] : 0;
			$tot_expenses += isset( $row['expenses'] ) ? $row['expenses'] : 0;
		}
		$tot_net = $tot_revenue - $tot_expenses;

		$this->open_report(
			__( 'Profit & Loss', 'computer-repair-shop' ),
			sprintf(
				/* translators: 1: from date, 2: to date, 3: grouping */
				__( '%1$s - %2$s (grouped by %3$s)', 'computer-repair-shop' ),
				$range['start'],
				$range['end'],
				$group
			)
		);
		?>

		<?php if ( empty( $buckets ) ) : ?>
			<p class="text-muted"><?php esc_html_e( 'No payments or expenses in this period.', 'computer-repair-shop' ); ?></p>
		<?php else : ?>
			<table class="grey-bg wc_table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Period', 'computer-repair-shop' ); ?></th>
						<th class="text-end"><?php esc_html_e( 'Payments', 'computer-repair-shop' ); ?></th>
						<th class="text-end"><?php esc_html_e( 'Received', 'computer-repair-shop' ); ?></th>
						<th class="text-end"><?php esc_html_e( 'Expenses', 'computer-repair-shop' ); ?></th>
						<th class="text-end"><?php esc_html_e( 'Net', 'computer-repair-shop' ); ?></th>
						<th class="text-end"><?php esc_html_e( 'Margin', 'computer-repair-shop' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php
					foreach ( $buckets as $bucket => $row ) :
						$rev  = isset( $row['revenue'] ) ? $row['revenue'] : 0;
						$exp  = isset( $row['expenses'] ) ? $row['expenses'] : 0;
						$net  = $rev - $exp;
						?>
						<tr>
							<td><strong><?php echo esc_html( $bucket ); ?></strong></td>
							<td class="text-end"><?php echo esc_html( isset( $row['payments'] ) ? $row['payments'] : 0 ); ?></td>
							<td class="text-end"><?php echo esc_html( $this->fmt( $rev ) ); ?></td>
							<td class="text-end"><?php echo esc_html( $this->fmt( $exp ) ); ?></td>
							<td class="text-end <?php echo ( $net < 0 ) ? 'text-danger' : 'text-success'; ?>"><strong><?php echo esc_html( $this->fmt( $net ) ); ?></strong></td>
							<td class="text-end"><?php echo esc_html( $this->pct( $net, $rev ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
				<tfoot>
					<tr class="table-active">
						<td><strong><?php esc_html_e( 'Total', 'computer-repair-shop' ); ?></strong></td>
						<td></td>
						<td class="text-end"><strong><?php echo esc_html( $this->fmt( $tot_revenue ) ); ?></strong></td>
						<td class="text-end"><strong><?php echo esc_html( $this->fmt( $tot_expenses ) ); ?></strong></td>
						<td class="text-end <?php echo ( $tot_net < 0 ) ? 'text-danger' : 'text-success'; ?>"><strong><?php echo esc_html( $this->fmt( $tot_net ) ); ?></strong></td>
						<td class="text-end"><strong><?php echo esc_html( $this->pct( $tot_net, $tot_revenue ) ); ?></strong></td>
					</tr>
				</tfoot>
			</table>

			<h5 class="mt-4"><?php esc_html_e( 'Expenses by category', 'computer-repair-shop' ); ?></h5>
			<?php if ( empty( $by_category ) ) : ?>
				<p class="text-muted"><?php esc_html_e( 'No expenses in this period.', 'computer-repair-shop' ); ?></p>
			<?php else : ?>
				<table class="grey-bg wc_table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Category', 'computer-repair-shop' ); ?></th>
							<th class="text-end"><?php esc_html_e( 'Count', 'computer-repair-shop' ); ?></th>
							<th class="text-end"><?php esc_html_e( 'Total', 'computer-repair-shop' ); ?></th>
							<th class="text-end"><?php esc_html_e( 'Share', 'computer-repair-shop' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $by_category as $row ) : ?>
							<tr>
								<td><?php echo esc_html( $row->label ? $row->label : __( 'Uncategorised', 'computer-repair-shop' ) ); ?></td>
								<td class="text-end"><?php echo esc_html( $row->n ); ?></td>
								<td class="text-end"><?php echo esc_html( $this->fmt( $row->total ) ); ?></td>
								<td class="text-end"><?php echo esc_html( $this->pct( (float) $row->total, $tot_expenses ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		<?php endif; ?>

		<?php
		$this->close_report();
	}

	/* ---------------------------------------------------------------------
	 * 2. Outstanding balances / AR aging
	 * ------------------------------------------------------------------ */
	private function render_ar_aging( $args ) {
		global $wpdb;

		$as_of = isset( $args['as_of'] ) ? sanitize_text_field( $args['as_of'] ) : '';
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $as_of ) ) {
			$as_of = current_time( 'Y-m-d' );
		}

		$stages = isset( $args['stages'] ) ? array_map( 'sanitize_text_field', (array) $args['stages'] ) : array( 'inprocess', 'review', 'done' );
		if ( empty( $stages ) ) {
			$stages = array( 'inprocess', 'review', 'done' );
		}

		$statuses = $this->job_statuses();

		$ids = $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'rep_jobs' AND post_status IN ('publish','private','draft','pending','future') ORDER BY ID DESC" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		$rows           = array();
		$bucket_totals  = array( '0-7' => array( 0, 0 ), '8-30' => array( 0, 0 ), '31-60' => array( 0, 0 ), '61+' => array( 0, 0 ) );
		$grand_total    = 0;
		$grand_outstanding = 0;

		foreach ( (array) $ids as $job_id ) {
			$slug  = get_post_meta( $job_id, '_wc_order_status', true );
			$stage = isset( $statuses[ $slug ]['stage'] ) ? $statuses[ $slug ]['stage'] : 'inprocess';

			if ( ! in_array( $stage, $stages, true ) ) {
				continue;
			}

			$grand   = (float) wc_order_grand_total( $job_id, 'grand_total' );
			$balance = (float) wc_order_grand_total( $job_id, 'balance' );

			if ( $balance <= 0 ) {
				continue;
			}

			$created = get_post_time( 'Y-m-d', false, $job_id );
			$age     = (int) floor( ( strtotime( $as_of ) - strtotime( $created ) ) / DAY_IN_SECONDS );
			$age     = max( 0, $age );

			$bucket = ( $age <= 7 ) ? '0-7' : ( ( $age <= 30 ) ? '8-30' : ( ( $age <= 60 ) ? '31-60' : '61+' ) );

			$bucket_totals[ $bucket ][0]++;
			$bucket_totals[ $bucket ][1] += $balance;

			$customer_id = (int) get_post_meta( $job_id, '_customer', true );
			$customer    = $customer_id ? get_userdata( $customer_id ) : false;
			$cname       = '';
			if ( $customer ) {
				$cname = trim( $customer->first_name . ' ' . $customer->last_name );
				if ( '' === $cname ) {
					$cname = $customer->display_name;
				}
			}

			$rows[] = array(
				'job_id'    => $job_id,
				'case'      => get_the_title( $job_id ),
				'customer'  => $cname,
				'created'   => $created,
				'age'       => $age,
				'status'    => isset( $statuses[ $slug ]['name'] ) ? $statuses[ $slug ]['name'] : $slug,
				'grand'     => $grand,
				'balance'   => $balance,
			);

			$grand_total       += $grand;
			$grand_outstanding += $balance;
		}

		usort( $rows, function ( $a, $b ) { return $b['balance'] <=> $a['balance']; } );

		$limit   = 300;
		$shown   = array_slice( $rows, 0, $limit );

		$this->open_report(
			__( 'Outstanding Balances (AR Aging)', 'computer-repair-shop' ),
			sprintf(
				/* translators: 1: as-of date, 2: job count */
				__( 'as of %1$s (%2$d jobs with a balance due)', 'computer-repair-shop' ),
				$as_of,
				count( $rows )
			)
		);
		?>

		<table class="grey-bg wc_table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Age', 'computer-repair-shop' ); ?></th>
					<th class="text-end"><?php esc_html_e( 'Jobs', 'computer-repair-shop' ); ?></th>
					<th class="text-end"><?php esc_html_e( 'Outstanding', 'computer-repair-shop' ); ?></th>
					<th class="text-end"><?php esc_html_e( 'Share', 'computer-repair-shop' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $bucket_totals as $label => $data ) : ?>
					<tr>
						<td><?php echo esc_html( $label ); ?> <?php esc_html_e( 'days', 'computer-repair-shop' ); ?></td>
						<td class="text-end"><?php echo esc_html( $data[0] ); ?></td>
						<td class="text-end"><?php echo esc_html( $this->fmt( $data[1] ) ); ?></td>
						<td class="text-end"><?php echo esc_html( $this->pct( $data[1], $grand_outstanding ) ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
			<tfoot>
				<tr class="table-active">
					<td><strong><?php esc_html_e( 'Total outstanding', 'computer-repair-shop' ); ?></strong></td>
					<td class="text-end"><strong><?php echo esc_html( count( $rows ) ); ?></strong></td>
					<td class="text-end"><strong><?php echo esc_html( $this->fmt( $grand_outstanding ) ); ?></strong></td>
					<td class="text-end">100%</td>
				</tr>
			</tfoot>
		</table>

		<?php if ( empty( $rows ) ) : ?>
			<p class="text-muted"><?php esc_html_e( 'Nothing outstanding for the selected stages — nice.', 'computer-repair-shop' ); ?></p>
		<?php else : ?>
			<h5 class="mt-4"><?php esc_html_e( 'Who owes what', 'computer-repair-shop' ); ?></h5>
			<table class="grey-bg wc_table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Job', 'computer-repair-shop' ); ?></th>
						<th><?php esc_html_e( 'Customer', 'computer-repair-shop' ); ?></th>
						<th><?php esc_html_e( 'Created', 'computer-repair-shop' ); ?></th>
						<th class="text-end"><?php esc_html_e( 'Age', 'computer-repair-shop' ); ?></th>
						<th><?php esc_html_e( 'Status', 'computer-repair-shop' ); ?></th>
						<th class="text-end"><?php esc_html_e( 'Total', 'computer-repair-shop' ); ?></th>
						<th class="text-end"><?php esc_html_e( 'Balance', 'computer-repair-shop' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $shown as $row ) : ?>
						<tr>
							<td><strong><?php echo esc_html( $row['job_id'] ); ?></strong><br><small class="text-muted"><?php echo esc_html( $row['case'] ); ?></small></td>
							<td><?php echo esc_html( $row['customer'] ? $row['customer'] : '—' ); ?></td>
							<td><?php echo esc_html( $row['created'] ); ?></td>
							<td class="text-end"><?php echo esc_html( $row['age'] ); ?></td>
							<td><?php echo esc_html( $row['status'] ); ?></td>
							<td class="text-end"><?php echo esc_html( $this->fmt( $row['grand'] ) ); ?></td>
							<td class="text-end"><strong><?php echo esc_html( $this->fmt( $row['balance'] ) ); ?></strong></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<?php if ( count( $rows ) > $limit ) : ?>
				<p class="text-muted"><small>
					<?php
					printf(
						/* translators: 1: number of balances shown, 2: total number of balances. */
						esc_html__( 'Showing the %1$d largest balances of %2$d. Narrow the stages to see fewer rows.', 'computer-repair-shop' ),
						(int) $limit,
						(int) count( $rows )
					);
					?>
				</small></p>
			<?php endif; ?>
		<?php endif; ?>

		<?php
		$this->close_report();
	}

	/* ---------------------------------------------------------------------
	 * 3. Jobs by stage & turnaround
	 * ------------------------------------------------------------------ */
	private function render_stage_turnaround( $args ) {
		global $wpdb;

		$range    = $this->range( $args );
		$statuses = $this->job_statuses();

		// A. Snapshot: jobs per status with the average age.
		$snapshot = $wpdb->get_results(
			"SELECT pm.meta_value AS slug, COUNT(*) AS n, MIN(p.post_date) AS oldest
			 FROM {$wpdb->posts} p
			 INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = '_wc_order_status'
			 WHERE p.post_type = 'rep_jobs' AND p.post_status IN ('publish','private','draft','pending','future')
			 GROUP BY pm.meta_value ORDER BY n DESC",
			ARRAY_A
		); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		// Average age per status (computed in PHP from the jobs themselves).
		$ages = array();
		foreach ( (array) $snapshot as $row ) {
			$ages[ $row['slug'] ] = array( 'n' => (int) $row['n'], 'days' => 0, 'count' => 0 );
		}
		$job_rows = $wpdb->get_results(
			"SELECT p.ID, pm.meta_value AS slug FROM {$wpdb->posts} p
			 INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = '_wc_order_status'
			 WHERE p.post_type = 'rep_jobs' AND p.post_status IN ('publish','private','draft','pending','future')",
			ARRAY_A
		); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$now = current_time( 'timestamp' );
		foreach ( (array) $job_rows as $jr ) {
			if ( ! isset( $ages[ $jr['slug'] ] ) ) {
				continue;
			}
			$created = strtotime( get_post_time( 'Y-m-d H:i:s', false, $jr['ID'] ) );
			if ( $created ) {
				$ages[ $jr['slug'] ]['days']  += (int) floor( ( $now - $created ) / DAY_IN_SECONDS );
				$ages[ $jr['slug'] ]['count']++;
			}
		}

		// B. Time in each status, from the status-change history.
		$history = $wpdb->get_results( $wpdb->prepare(
			"SELECT job_id, datetime, change_detail FROM {$wpdb->prefix}wc_cr_job_history
			 WHERE field = '_wc_order_status' AND datetime >= %s AND datetime <= %s
			 ORDER BY job_id ASC, datetime ASC",
			$range['start'] . ' 00:00:00',
			$range['end'] . ' 23:59:59'
		), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		$stage_by_name = $this->stage_by_name();
		$durations     = array();
		$by_job        = array();
		foreach ( (array) $history as $row ) {
			$by_job[ (int) $row['job_id'] ][] = $row;
		}
		foreach ( $by_job as $job_history ) {
			$count = count( $job_history );
			for ( $i = 0; $i < $count - 1; $i++ ) {
				$label = strtolower( trim( (string) $job_history[ $i ]['change_detail'] ) );
				$days  = ( strtotime( $job_history[ $i + 1 ]['datetime'] ) - strtotime( $job_history[ $i ]['datetime'] ) ) / DAY_IN_SECONDS;
				if ( $days < 0 ) {
					continue;
				}
				$key = isset( $stage_by_name[ $label ] ) ? $stage_by_name[ $label ] : $label;
				if ( ! isset( $durations[ $key ] ) ) {
					$durations[ $key ] = array( 'total' => 0, 'n' => 0 );
				}
				$durations[ $key ]['total'] += $days;
				$durations[ $key ]['n']++;
			}
		}

		// C. Turnaround for jobs that reached a "done" stage in the period.
		$completed = array();
		foreach ( $by_job as $job_id => $job_history ) {
			foreach ( $job_history as $row ) {
				$label = strtolower( trim( (string) $row['change_detail'] ) );
				$stage = isset( $stage_by_name[ $label ] ) ? $stage_by_name[ $label ] : '';
				if ( in_array( $stage, $this->done_stages, true ) ) {
					$created = strtotime( get_post_time( 'Y-m-d H:i:s', false, $job_id ) );
					$done    = strtotime( $row['datetime'] );
					if ( $created && $done > $created ) {
						$completed[ $job_id ] = array(
							'job'  => $job_id,
							'case' => get_the_title( $job_id ),
							'days' => round( ( $done - $created ) / DAY_IN_SECONDS, 1 ),
						);
					}
					break;
				}
			}
		}
		$avg_turnaround = 0;
		if ( $completed ) {
			$avg_turnaround = round( array_sum( array_column( $completed, 'days' ) ) / count( $completed ), 1 );
		}
		usort( $completed, function ( $a, $b ) { return $b['days'] <=> $a['days']; } );

		$this->open_report(
			__( 'Jobs by Stage & Turnaround', 'computer-repair-shop' ),
			sprintf(
				/* translators: 1: from, 2: to */
				__( '%1$s - %2$s', 'computer-repair-shop' ),
				$range['start'],
				$range['end']
			)
		);
		?>

		<h5><?php esc_html_e( 'Where the jobs are now', 'computer-repair-shop' ); ?></h5>
		<table class="grey-bg wc_table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Status', 'computer-repair-shop' ); ?></th>
					<th><?php esc_html_e( 'Stage', 'computer-repair-shop' ); ?></th>
					<th class="text-end"><?php esc_html_e( 'Jobs', 'computer-repair-shop' ); ?></th>
					<th class="text-end"><?php esc_html_e( 'Average age (days)', 'computer-repair-shop' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $ages as $slug => $data ) : ?>
					<tr>
						<td><?php echo esc_html( isset( $statuses[ $slug ]['name'] ) ? $statuses[ $slug ]['name'] : $slug ); ?></td>
						<td><span class="badge bg-secondary"><?php echo esc_html( isset( $statuses[ $slug ]['stage'] ) ? $statuses[ $slug ]['stage'] : '—' ); ?></span></td>
						<td class="text-end"><?php echo esc_html( $data['n'] ); ?></td>
						<td class="text-end"><?php echo esc_html( $data['count'] ? round( $data['days'] / $data['count'], 1 ) : '—' ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
			<tfoot>
				<tr class="table-active">
					<td><strong><?php esc_html_e( 'Total jobs', 'computer-repair-shop' ); ?></strong></td>
					<td></td>
					<td class="text-end"><strong><?php echo esc_html( array_sum( array_column( $ages, 'n' ) ) ); ?></strong></td>
					<td></td>
				</tr>
			</tfoot>
		</table>

		<h5 class="mt-4"><?php esc_html_e( 'Average time in each status', 'computer-repair-shop' ); ?></h5>
		<?php if ( empty( $durations ) ) : ?>
			<p class="text-muted"><?php esc_html_e( 'No status changes in this period (status changes are only recorded once history logging sees them).', 'computer-repair-shop' ); ?></p>
		<?php else : ?>
			<table class="grey-bg wc_table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Status', 'computer-repair-shop' ); ?></th>
						<th class="text-end"><?php esc_html_e( 'Transitions', 'computer-repair-shop' ); ?></th>
						<th class="text-end"><?php esc_html_e( 'Average days', 'computer-repair-shop' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $durations as $label => $data ) : ?>
						<tr>
							<td><?php echo esc_html( $label ); ?></td>
							<td class="text-end"><?php echo esc_html( $data['n'] ); ?></td>
							<td class="text-end"><?php echo esc_html( round( $data['total'] / max( 1, $data['n'] ), 1 ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>

		<h5 class="mt-4"><?php esc_html_e( 'Turnaround', 'computer-repair-shop' ); ?></h5>
		<div class="invoice_totals">
			<table>
				<tbody>
					<tr>
						<th><?php esc_html_e( 'Completed in period', 'computer-repair-shop' ); ?></th>
						<td><?php echo esc_html( count( $completed ) ); ?></td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Average days to finish', 'computer-repair-shop' ); ?></th>
						<td><?php echo esc_html( $completed ? $avg_turnaround : '—' ); ?></td>
					</tr>
				</tbody>
			</table>
		</div>

		<?php if ( $completed ) : ?>
			<table class="grey-bg wc_table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Slowest jobs', 'computer-repair-shop' ); ?></th>
						<th class="text-end"><?php esc_html_e( 'Days to finish', 'computer-repair-shop' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( array_slice( $completed, 0, 10 ) as $row ) : ?>
						<tr>
							<td><strong><?php echo esc_html( $row['job'] ); ?></strong> — <?php echo esc_html( $row['case'] ); ?></td>
							<td class="text-end"><?php echo esc_html( $row['days'] ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<p class="text-muted small"><?php esc_html_e( 'Turnaround is measured from the job creation date to the first "done / delivered" status change recorded in the job history.', 'computer-repair-shop' ); ?></p>
		<?php endif; ?>

		<?php
		$this->close_report();
	}

	/* ---------------------------------------------------------------------
	 * 4. Technician workload, hours & revenue
	 * ------------------------------------------------------------------ */
	private function render_technician_performance( $args ) {
		global $wpdb;

		$range    = $this->range( $args );
		$statuses = $this->job_statuses();
		$stage_by_name = $this->stage_by_name();

		// Jobs created in the period.
		$jobs = $wpdb->get_results( $wpdb->prepare(
			"SELECT ID, post_date FROM {$wpdb->posts}
			 WHERE post_type = 'rep_jobs' AND post_status IN ('publish','private','draft','pending','future')
			   AND post_date >= %s AND post_date <= %s",
			$range['start'] . ' 00:00:00',
			$range['end'] . ' 23:59:59'
		), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		$tech = array();
		$touch = function ( $id ) use ( &$tech ) {
			if ( ! isset( $tech[ $id ] ) ) {
				$tech[ $id ] = array(
					'assigned' => 0, 'completed' => 0, 'open' => 0,
					'revenue' => 0, 'minutes' => 0, 'billable_minutes' => 0,
					'labour_cost' => 0, 'labour_value' => 0, 'ratings' => array(),
				);
			}
		};

		foreach ( (array) $jobs as $job ) {
			$job_id = (int) $job['ID'];
			$assigned = get_post_meta( $job_id, '_technician', true );
			$assigned = is_array( $assigned ) ? $assigned : ( ! empty( $assigned ) ? array( $assigned ) : array() );

			$slug  = get_post_meta( $job_id, '_wc_order_status', true );
			$stage = isset( $statuses[ $slug ]['stage'] ) ? $statuses[ $slug ]['stage'] : 'inprocess';

			// Revenue received on this job inside the period.
			$received = (float) $wpdb->get_var( $wpdb->prepare(
				"SELECT COALESCE(SUM(amount),0) FROM {$wpdb->prefix}wc_cr_payments
				 WHERE order_id = %d AND discount = 0 AND status = 'active' AND payment_status != 'pending'
				   AND `date` >= %s AND `date` <= %s",
				$job_id,
				$range['start'] . ' 00:00:00',
				$range['end'] . ' 23:59:59'
			) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

			// Review rating (if the job has one).
			$review_id = get_post_meta( $job_id, '_review_id', true );
			$rating    = $review_id ? (int) get_post_meta( $review_id, '_review_rating', true ) : 0;

			foreach ( $assigned as $tech_id ) {
				$tech_id = (int) $tech_id;
				if ( ! $tech_id ) {
					continue;
				}
				$touch( $tech_id );
				$tech[ $tech_id ]['assigned']++;
				if ( in_array( $stage, $this->done_stages, true ) ) {
					$tech[ $tech_id ]['completed']++;
				} elseif ( 'cancelled' !== $stage ) {
					$tech[ $tech_id ]['open']++;
				}
				$tech[ $tech_id ]['revenue'] += $received;
				if ( $rating ) {
					$tech[ $tech_id ]['ratings'][] = $rating;
				}
			}
		}

		// Logged time in the period.
		$logs = $wpdb->get_results( $wpdb->prepare(
			"SELECT technician_id, total_minutes, hourly_rate, hourly_cost, is_billable
			 FROM {$wpdb->prefix}wc_cr_time_logs
			 WHERE log_state != 'rejected' AND created_at >= %s AND created_at <= %s",
			$range['start'] . ' 00:00:00',
			$range['end'] . ' 23:59:59'
		), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		foreach ( (array) $logs as $log ) {
			$tech_id = (int) $log['technician_id'];
			if ( ! $tech_id ) {
				continue;
			}
			$touch( $tech_id );
			$minutes = (float) $log['total_minutes'];
			$tech[ $tech_id ]['minutes'] += $minutes;
			if ( ! empty( $log['is_billable'] ) ) {
				$tech[ $tech_id ]['billable_minutes'] += $minutes;
			}
			$tech[ $tech_id ]['labour_cost']  += ( $minutes / 60 ) * (float) $log['hourly_cost'];
			$tech[ $tech_id ]['labour_value'] += ( $minutes / 60 ) * (float) $log['hourly_rate'];
		}

		// Sort by revenue desc.
		uasort( $tech, function ( $a, $b ) { return $b['revenue'] <=> $a['revenue']; } );

		$totals = array( 'assigned' => 0, 'completed' => 0, 'open' => 0, 'revenue' => 0, 'minutes' => 0, 'billable_minutes' => 0, 'labour_cost' => 0, 'labour_value' => 0 );
		foreach ( $tech as $row ) {
			foreach ( $totals as $k => $v ) {
				$totals[ $k ] += $row[ $k ];
			}
		}

		$this->open_report(
			__( 'Technician Workload, Hours & Revenue', 'computer-repair-shop' ),
			sprintf(
				/* translators: 1: from, 2: to */
				__( '%1$s - %2$s', 'computer-repair-shop' ),
				$range['start'],
				$range['end']
			)
		);
		?>

		<?php if ( empty( $tech ) ) : ?>
			<p class="text-muted"><?php esc_html_e( 'No technician activity in this period.', 'computer-repair-shop' ); ?></p>
		<?php else : ?>
			<table class="grey-bg wc_table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Technician', 'computer-repair-shop' ); ?></th>
						<th class="text-end"><?php esc_html_e( 'Assigned', 'computer-repair-shop' ); ?></th>
						<th class="text-end"><?php esc_html_e( 'Completed', 'computer-repair-shop' ); ?></th>
						<th class="text-end"><?php esc_html_e( 'Open', 'computer-repair-shop' ); ?></th>
						<th class="text-end"><?php esc_html_e( 'Hours', 'computer-repair-shop' ); ?></th>
						<th class="text-end"><?php esc_html_e( 'Billable h', 'computer-repair-shop' ); ?></th>
						<th class="text-end"><?php esc_html_e( 'Labour cost', 'computer-repair-shop' ); ?></th>
						<th class="text-end"><?php esc_html_e( 'Revenue', 'computer-repair-shop' ); ?></th>
						<th class="text-end"><?php esc_html_e( 'Rating', 'computer-repair-shop' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php
					foreach ( $tech as $tech_id => $row ) :
						$user = get_userdata( $tech_id );
						$name = $user ? ( trim( $user->first_name . ' ' . $user->last_name ) ?: $user->display_name ) : ( '#' . $tech_id );
						$rating = $row['ratings'] ? round( array_sum( $row['ratings'] ) / count( $row['ratings'] ), 1 ) . ' / 5 (' . count( $row['ratings'] ) . ')' : '—';
						?>
						<tr>
							<td><strong><?php echo esc_html( $name ); ?></strong></td>
							<td class="text-end"><?php echo esc_html( $row['assigned'] ); ?></td>
							<td class="text-end"><?php echo esc_html( $row['completed'] ); ?></td>
							<td class="text-end"><?php echo esc_html( $row['open'] ); ?></td>
							<td class="text-end"><?php echo esc_html( round( $row['minutes'] / 60, 1 ) ); ?></td>
							<td class="text-end"><?php echo esc_html( round( $row['billable_minutes'] / 60, 1 ) ); ?></td>
							<td class="text-end"><?php echo esc_html( $this->fmt( $row['labour_cost'] ) ); ?></td>
							<td class="text-end"><strong><?php echo esc_html( $this->fmt( $row['revenue'] ) ); ?></strong></td>
							<td class="text-end"><?php echo esc_html( $rating ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
				<tfoot>
					<tr class="table-active">
						<td><strong><?php esc_html_e( 'Total', 'computer-repair-shop' ); ?></strong></td>
						<td class="text-end"><strong><?php echo esc_html( $totals['assigned'] ); ?></strong></td>
						<td class="text-end"><strong><?php echo esc_html( $totals['completed'] ); ?></strong></td>
						<td class="text-end"><strong><?php echo esc_html( $totals['open'] ); ?></strong></td>
						<td class="text-end"><strong><?php echo esc_html( round( $totals['minutes'] / 60, 1 ) ); ?></strong></td>
						<td class="text-end"><strong><?php echo esc_html( round( $totals['billable_minutes'] / 60, 1 ) ); ?></strong></td>
						<td class="text-end"><strong><?php echo esc_html( $this->fmt( $totals['labour_cost'] ) ); ?></strong></td>
						<td class="text-end"><strong><?php echo esc_html( $this->fmt( $totals['revenue'] ) ); ?></strong></td>
						<td></td>
					</tr>
				</tfoot>
			</table>
			<p class="text-muted small">
				<?php esc_html_e( 'Revenue is the money received on the jobs assigned to that technician in the period (payments are recorded against the job, not the person, so a job with several technicians counts for each of them). Hours come from Time Logs; labour cost uses each log\'s hourly cost.', 'computer-repair-shop' ); ?>
			</p>
		<?php endif; ?>

		<?php
		$this->close_report();
	}

	/* ---------------------------------------------------------------------
	 * 5. Estimate pipeline & conversion
	 * ------------------------------------------------------------------ */
	private function render_estimate_pipeline( $args ) {
		global $wpdb;

		$range = $this->range( $args );

		$estimates = $wpdb->get_results( $wpdb->prepare(
			"SELECT ID, post_title, post_date FROM {$wpdb->posts}
			 WHERE post_type = 'rep_estimates' AND post_status IN ('publish','private','draft','pending','future')
			   AND post_date >= %s AND post_date <= %s
			 ORDER BY post_date DESC",
			$range['start'] . ' 00:00:00',
			$range['end'] . ' 23:59:59'
		), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		$buckets = array(
			'pending'  => array( 'label' => __( 'Pending', 'computer-repair-shop' ), 'n' => 0, 'value' => 0 ),
			'approved' => array( 'label' => __( 'Approved', 'computer-repair-shop' ), 'n' => 0, 'value' => 0 ),
			'rejected' => array( 'label' => __( 'Rejected', 'computer-repair-shop' ), 'n' => 0, 'value' => 0 ),
		);
		$per_tech = array();
		$pending  = array();
		$total_value = 0;

		foreach ( (array) $estimates as $est ) {
			$est_id = (int) $est['ID'];
			$status = get_post_meta( $est_id, '_wc_estimate_status', true );
			$status = ( '' === $status ) ? 'pending' : $status;
			if ( ! isset( $buckets[ $status ] ) ) {
				$status = 'pending';
			}

			$value = (float) wc_order_grand_total( $est_id, 'grand_total' );

			$buckets[ $status ]['n']++;
			$buckets[ $status ]['value'] += $value;
			$total_value += $value;

			$assigned = get_post_meta( $est_id, '_technician', true );
			$assigned = is_array( $assigned ) ? $assigned : ( ! empty( $assigned ) ? array( $assigned ) : array( 0 ) );

			foreach ( $assigned as $tech_id ) {
				$tech_id = (int) $tech_id;
				if ( ! isset( $per_tech[ $tech_id ] ) ) {
					$per_tech[ $tech_id ] = array( 'pending' => 0, 'approved' => 0, 'rejected' => 0, 'value' => 0 );
				}
				$per_tech[ $tech_id ][ $status ]++;
				$per_tech[ $tech_id ]['value'] += $value;
			}

			if ( 'pending' === $status ) {
				$pending[] = array(
					'id'      => $est_id,
					'case'    => $est['post_title'],
					'created' => get_post_time( 'Y-m-d', false, $est_id ),
					// Compare like with like: both sides are site-local values.
					// current_time('timestamp') is already offset-shifted, so pairing
					// it with strtotime() of a local string double-counted the offset.
					'age'     => (int) floor( ( strtotime( current_time( 'Y-m-d H:i:s' ) . ' UTC' ) - strtotime( get_post_time( 'Y-m-d H:i:s', false, $est_id ) . ' UTC' ) ) / DAY_IN_SECONDS ),
					'value'   => $value,
				);
			}
		}

		usort( $pending, function ( $a, $b ) { return $b['age'] <=> $a['age']; } );

		$decided   = $buckets['approved']['n'] + $buckets['rejected']['n'];
		$conversion = ( $decided > 0 ) ? round( ( $buckets['approved']['n'] / $decided ) * 100, 1 ) : 0;
		$avg_value  = ( count( $estimates ) > 0 ) ? $total_value / count( $estimates ) : 0;

		$this->open_report(
			__( 'Estimate Pipeline & Conversion', 'computer-repair-shop' ),
			sprintf(
				/* translators: 1: from, 2: to */
				__( '%1$s - %2$s', 'computer-repair-shop' ),
				$range['start'],
				$range['end']
			)
		);
		?>

		<div class="invoice_totals">
			<table>
				<tbody>
					<tr>
						<th><?php esc_html_e( 'Estimates', 'computer-repair-shop' ); ?></th>
						<td><?php echo esc_html( count( $estimates ) ); ?></td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Conversion rate', 'computer-repair-shop' ); ?></th>
						<td>
							<?php echo esc_html( $decided ? $conversion . '%' : '—' ); ?><br>
							<small><?php echo esc_html( sprintf( /* translators: 1: number of approved estimates, 2: number of estimates decided */ __( '%1$d approved of %2$d decided', 'computer-repair-shop' ), $buckets['approved']['n'], $decided ) ); ?></small>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Average estimate', 'computer-repair-shop' ); ?></th>
						<td><?php echo esc_html( $this->fmt( $avg_value ) ); ?></td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Waiting on customers', 'computer-repair-shop' ); ?></th>
						<td>
							<?php echo esc_html( $this->fmt( $buckets['pending']['value'] ) ); ?><br>
							<small><?php echo esc_html( sprintf( /* translators: %d: number of pending estimates */ __( '%d estimates', 'computer-repair-shop' ), $buckets['pending']['n'] ) ); ?></small>
						</td>
					</tr>
				</tbody>
			</table>
		</div>

		<table class="grey-bg wc_table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Status', 'computer-repair-shop' ); ?></th>
					<th class="text-end"><?php esc_html_e( 'Estimates', 'computer-repair-shop' ); ?></th>
					<th class="text-end"><?php esc_html_e( 'Value', 'computer-repair-shop' ); ?></th>
					<th class="text-end"><?php esc_html_e( 'Share of value', 'computer-repair-shop' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $buckets as $row ) : ?>
					<tr>
						<td><?php echo esc_html( $row['label'] ); ?></td>
						<td class="text-end"><?php echo esc_html( $row['n'] ); ?></td>
						<td class="text-end"><?php echo esc_html( $this->fmt( $row['value'] ) ); ?></td>
						<td class="text-end"><?php echo esc_html( $this->pct( $row['value'], $total_value ) ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
			<tfoot>
				<tr class="table-active">
					<td><strong><?php esc_html_e( 'Total', 'computer-repair-shop' ); ?></strong></td>
					<td class="text-end"><strong><?php echo esc_html( count( $estimates ) ); ?></strong></td>
					<td class="text-end"><strong><?php echo esc_html( $this->fmt( $total_value ) ); ?></strong></td>
					<td class="text-end">100%</td>
				</tr>
			</tfoot>
		</table>

		<?php if ( ! empty( $per_tech ) ) : ?>
			<h5 class="mt-4"><?php esc_html_e( 'By technician', 'computer-repair-shop' ); ?></h5>
			<table class="grey-bg wc_table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Technician', 'computer-repair-shop' ); ?></th>
						<th class="text-end"><?php esc_html_e( 'Pending', 'computer-repair-shop' ); ?></th>
						<th class="text-end"><?php esc_html_e( 'Approved', 'computer-repair-shop' ); ?></th>
						<th class="text-end"><?php esc_html_e( 'Rejected', 'computer-repair-shop' ); ?></th>
						<th class="text-end"><?php esc_html_e( 'Conversion', 'computer-repair-shop' ); ?></th>
						<th class="text-end"><?php esc_html_e( 'Value', 'computer-repair-shop' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php
					foreach ( $per_tech as $tech_id => $row ) :
						$user = $tech_id ? get_userdata( $tech_id ) : false;
						$name = $user ? ( trim( $user->first_name . ' ' . $user->last_name ) ?: $user->display_name ) : __( 'Unassigned', 'computer-repair-shop' );
						$dec  = $row['approved'] + $row['rejected'];
						?>
						<tr>
							<td><?php echo esc_html( $name ); ?></td>
							<td class="text-end"><?php echo esc_html( $row['pending'] ); ?></td>
							<td class="text-end"><?php echo esc_html( $row['approved'] ); ?></td>
							<td class="text-end"><?php echo esc_html( $row['rejected'] ); ?></td>
							<td class="text-end"><?php echo esc_html( $dec ? round( ( $row['approved'] / $dec ) * 100, 1 ) . '%' : '—' ); ?></td>
							<td class="text-end"><?php echo esc_html( $this->fmt( $row['value'] ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>

		<?php if ( ! empty( $pending ) ) : ?>
			<h5 class="mt-4"><?php esc_html_e( 'Oldest estimates still waiting', 'computer-repair-shop' ); ?></h5>
			<table class="grey-bg wc_table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Estimate', 'computer-repair-shop' ); ?></th>
						<th><?php esc_html_e( 'Created', 'computer-repair-shop' ); ?></th>
						<th class="text-end"><?php esc_html_e( 'Age (days)', 'computer-repair-shop' ); ?></th>
						<th class="text-end"><?php esc_html_e( 'Value', 'computer-repair-shop' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( array_slice( $pending, 0, 20 ) as $row ) : ?>
						<tr>
							<td><strong><?php echo esc_html( $row['id'] ); ?></strong> — <?php echo esc_html( $row['case'] ); ?></td>
							<td><?php echo esc_html( $row['created'] ); ?></td>
							<td class="text-end"><?php echo esc_html( $row['age'] ); ?></td>
							<td class="text-end"><?php echo esc_html( $this->fmt( $row['value'] ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>

		<?php
		$this->close_report();
	}

	/* ---------------------------------------------------------------------
	 * 6. Expenses — detailed list
	 * ------------------------------------------------------------------ */

	/**
	 * Human label for an expense_type value.
	 *
	 * @param string $type Raw value.
	 * @return string
	 */
	private function expense_type_label( $type ) {
		$type = (string) $type;
		if ( '' === $type ) {
			return __( 'General', 'computer-repair-shop' );
		}
		$labels = array(
			'general'     => __( 'General', 'computer-repair-shop' ),
			'operational' => __( 'Operational', 'computer-repair-shop' ),
			'business'    => __( 'Business', 'computer-repair-shop' ),
		);
		return isset( $labels[ $type ] ) ? $labels[ $type ] : ucfirst( str_replace( array( '-', '_' ), ' ', $type ) );
	}

	/**
	 * Human label for an expense payment_method value.
	 *
	 * @param string $method Raw value.
	 * @return string
	 */
	private function expense_method_label( $method ) {
		$method = (string) $method;
		if ( '' === $method ) {
			return '—';
		}
		$labels = array(
			'cash'     => __( 'Cash', 'computer-repair-shop' ),
			'credit'   => __( 'Credit', 'computer-repair-shop' ),
			'debit'    => __( 'Debit', 'computer-repair-shop' ),
			'internal' => __( 'Internal', 'computer-repair-shop' ),
		);
		return isset( $labels[ $method ] ) ? $labels[ $method ] : ucfirst( str_replace( array( '-', '_' ), ' ', $method ) );
	}

	/**
	 * Every expense in the period, newest first.
	 */
	private function render_expenses_detailed( $args ) {
		global $wpdb;

		$range = $this->range( $args );

		$rows = $wpdb->get_results( $wpdb->prepare(
			"SELECT e.expense_id, e.expense_number, e.expense_date, e.description, e.amount,
			        e.tax_amount, e.total_amount, e.tax_included, e.payment_method, e.payment_status,
			        e.job_id, e.technician_id, e.receipt_number, c.category_name
			 FROM {$wpdb->prefix}wc_cr_expenses e
			 LEFT JOIN {$wpdb->prefix}wc_cr_expense_categories c ON c.category_id = e.category_id
			 WHERE e.status = 'active' AND e.expense_date >= %s AND e.expense_date <= %s
			 ORDER BY e.expense_date DESC, e.expense_id DESC",
			$range['start'],
			$range['end']
		) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		// Tax is either added on top of the amount (default) or already included in
		// it, matching how the expense form records it.
		$given = function ( $row ) {
			$amount  = (float) $row->amount;
			$tax     = (float) $row->tax_amount;
			$included = isset( $row->tax_included ) && 1 === (int) $row->tax_included;
			return $included ? $amount : $amount + $tax;
		};

		$tot_net   = 0;
		$tot_tax   = 0;
		$tot_total = 0;
		foreach ( (array) $rows as $row ) {
			$tot_net   += (float) $row->amount;
			$tot_tax   += (float) $row->tax_amount;
			$tot_total += $given( $row );
		}

		$this->open_report(
			__( 'Expenses Detailed', 'computer-repair-shop' ),
			sprintf(
				/* translators: 1: from, 2: to */
				__( '%1$s - %2$s', 'computer-repair-shop' ),
				$range['start'],
				$range['end']
			)
		);
		?>

		<?php if ( empty( $rows ) ) : ?>
			<p class="text-muted"><?php esc_html_e( 'No expenses in this period.', 'computer-repair-shop' ); ?></p>
		<?php else : ?>
			<table class="grey-bg wc_table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Date', 'computer-repair-shop' ); ?></th>
						<th><?php esc_html_e( 'Number', 'computer-repair-shop' ); ?></th>
						<th><?php esc_html_e( 'Category', 'computer-repair-shop' ); ?></th>
						<th><?php esc_html_e( 'Description', 'computer-repair-shop' ); ?></th>
						<th><?php esc_html_e( 'Method', 'computer-repair-shop' ); ?></th>
						<th><?php esc_html_e( 'Job', 'computer-repair-shop' ); ?></th>
						<th class="text-end"><?php esc_html_e( 'Amount', 'computer-repair-shop' ); ?></th>
						<th class="text-end"><?php esc_html_e( 'Tax', 'computer-repair-shop' ); ?></th>
						<th class="text-end"><?php esc_html_e( 'Total paid', 'computer-repair-shop' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php
					foreach ( (array) $rows as $row ) :
						$included = isset( $row->tax_included ) && 1 === (int) $row->tax_included;
						?>
						<tr>
							<td><?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $row->expense_date ) ) ); ?></td>
							<td><?php echo esc_html( $row->expense_number ); ?></td>
							<td><?php echo esc_html( $row->category_name ? $row->category_name : __( 'Uncategorised', 'computer-repair-shop' ) ); ?></td>
							<td><?php echo esc_html( $row->description ); ?></td>
							<td><?php echo esc_html( $this->expense_method_label( $row->payment_method ) ); ?></td>
							<td>
								<?php
								echo $row->job_id
									? esc_html( '# ' . $row->job_id )
									: '—';
								?>
							</td>
							<td class="text-end"><?php echo esc_html( $this->fmt( $row->amount ) ); ?></td>
							<td class="text-end">
								<?php echo esc_html( $this->fmt( $row->tax_amount ) ); ?>
								<?php if ( $included ) : ?>
									<br><small class="text-muted"><?php esc_html_e( 'included', 'computer-repair-shop' ); ?></small>
								<?php endif; ?>
							</td>
							<td class="text-end"><strong><?php echo esc_html( $this->fmt( $given( $row ) ) ); ?></strong></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
				<tfoot>
					<tr class="table-active">
						<td colspan="6"><strong><?php esc_html_e( 'Total', 'computer-repair-shop' ); ?></strong></td>
						<td class="text-end"><strong><?php echo esc_html( $this->fmt( $tot_net ) ); ?></strong></td>
						<td class="text-end"><strong><?php echo esc_html( $this->fmt( $tot_tax ) ); ?></strong></td>
						<td class="text-end"><strong><?php echo esc_html( $this->fmt( $tot_total ) ); ?></strong></td>
					</tr>
				</tfoot>
			</table>
			<p class="text-muted small">
				<?php
				printf(
					/* translators: %d: number of expenses */
					esc_html( _n( '%d expense in this period. Voided and refunded expenses are excluded.', '%d expenses in this period. Voided and refunded expenses are excluded.', count( $rows ), 'computer-repair-shop' ) ),
					count( $rows )
				);
				?>
			</p>
		<?php endif; ?>

		<?php
		$this->close_report();
	}

	/* ---------------------------------------------------------------------
	 * 7. Expenses — by category
	 * ------------------------------------------------------------------ */
	private function render_expenses_by_category( $args ) {
		global $wpdb;

		$range = $this->range( $args );

		// "given" is the money that actually left the account: when tax is included
		// in the amount it is exactly `amount`, otherwise amount + tax.
		$by_category = $wpdb->get_results( $wpdb->prepare(
			"SELECT c.category_name AS label, c.category_id,
			        COUNT(*) AS n,
			        COALESCE(SUM(e.amount),0) AS net,
			        COALESCE(SUM(e.tax_amount),0) AS tax,
			        COALESCE(SUM(IF(e.tax_included = 1, e.amount, e.amount + e.tax_amount)),0) AS total
			 FROM {$wpdb->prefix}wc_cr_expenses e
			 LEFT JOIN {$wpdb->prefix}wc_cr_expense_categories c ON c.category_id = e.category_id
			 WHERE e.status = 'active' AND e.expense_date >= %s AND e.expense_date <= %s
			 GROUP BY c.category_id, c.category_name
			 ORDER BY total DESC",
			$range['start'],
			$range['end']
		) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		$by_type = $wpdb->get_results( $wpdb->prepare(
			"SELECT e.expense_type AS label, COUNT(*) AS n,
			        COALESCE(SUM(e.amount),0) AS net,
			        COALESCE(SUM(e.tax_amount),0) AS tax,
			        COALESCE(SUM(IF(e.tax_included = 1, e.amount, e.amount + e.tax_amount)),0) AS total
			 FROM {$wpdb->prefix}wc_cr_expenses e
			 WHERE e.status = 'active' AND e.expense_date >= %s AND e.expense_date <= %s
			 GROUP BY e.expense_type
			 ORDER BY total DESC",
			$range['start'],
			$range['end']
		) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		$tot_n     = 0;
		$tot_net   = 0;
		$tot_tax   = 0;
		$tot_total = 0;
		foreach ( (array) $by_category as $row ) {
			$tot_n     += (int) $row->n;
			$tot_net   += (float) $row->net;
			$tot_tax   += (float) $row->tax;
			$tot_total += (float) $row->total;
		}

		$this->open_report(
			__( 'Expenses By Category', 'computer-repair-shop' ),
			sprintf(
				/* translators: 1: from, 2: to */
				__( '%1$s - %2$s', 'computer-repair-shop' ),
				$range['start'],
				$range['end']
			)
		);
		?>

		<?php if ( empty( $by_category ) ) : ?>
			<p class="text-muted"><?php esc_html_e( 'No expenses in this period.', 'computer-repair-shop' ); ?></p>
		<?php else : ?>
			<div class="invoice_totals">
				<table>
					<tbody>
						<tr>
							<th><?php esc_html_e( 'Expenses', 'computer-repair-shop' ); ?></th>
							<td><?php echo esc_html( $tot_n ); ?></td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Total spent', 'computer-repair-shop' ); ?></th>
							<td><?php echo esc_html( $this->fmt( $tot_total ) ); ?></td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Average expense', 'computer-repair-shop' ); ?></th>
							<td><?php echo esc_html( $this->fmt( $tot_n ? $tot_total / $tot_n : 0 ) ); ?></td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Largest category', 'computer-repair-shop' ); ?></th>
							<td><?php echo esc_html( $by_category[0]->label ? $by_category[0]->label : __( 'Uncategorised', 'computer-repair-shop' ) ); ?></td>
						</tr>
					</tbody>
				</table>
			</div>

			<table class="grey-bg wc_table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Category', 'computer-repair-shop' ); ?></th>
						<th class="text-end"><?php esc_html_e( 'Expenses', 'computer-repair-shop' ); ?></th>
						<th class="text-end"><?php esc_html_e( 'Amount', 'computer-repair-shop' ); ?></th>
						<th class="text-end"><?php esc_html_e( 'Tax', 'computer-repair-shop' ); ?></th>
						<th class="text-end"><?php esc_html_e( 'Total', 'computer-repair-shop' ); ?></th>
						<th class="text-end"><?php esc_html_e( 'Average', 'computer-repair-shop' ); ?></th>
						<th class="text-end"><?php esc_html_e( 'Share', 'computer-repair-shop' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( (array) $by_category as $row ) : ?>
						<tr>
							<td><strong><?php echo esc_html( $row->label ? $row->label : __( 'Uncategorised', 'computer-repair-shop' ) ); ?></strong></td>
							<td class="text-end"><?php echo esc_html( $row->n ); ?></td>
							<td class="text-end"><?php echo esc_html( $this->fmt( $row->net ) ); ?></td>
							<td class="text-end"><?php echo esc_html( $this->fmt( $row->tax ) ); ?></td>
							<td class="text-end"><strong><?php echo esc_html( $this->fmt( $row->total ) ); ?></strong></td>
							<td class="text-end"><?php echo esc_html( $this->fmt( $row->n ? (float) $row->total / (int) $row->n : 0 ) ); ?></td>
							<td class="text-end"><?php echo esc_html( $this->pct( (float) $row->total, $tot_total ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
				<tfoot>
					<tr class="table-active">
						<td><strong><?php esc_html_e( 'Total', 'computer-repair-shop' ); ?></strong></td>
						<td class="text-end"><strong><?php echo esc_html( $tot_n ); ?></strong></td>
						<td class="text-end"><strong><?php echo esc_html( $this->fmt( $tot_net ) ); ?></strong></td>
						<td class="text-end"><strong><?php echo esc_html( $this->fmt( $tot_tax ) ); ?></strong></td>
						<td class="text-end"><strong><?php echo esc_html( $this->fmt( $tot_total ) ); ?></strong></td>
						<td></td>
						<td class="text-end"><strong>100%</strong></td>
					</tr>
				</tfoot>
			</table>

			<?php if ( ! empty( $by_type ) ) : ?>
				<h5 class="mt-4"><?php esc_html_e( 'By expense type', 'computer-repair-shop' ); ?></h5>
				<table class="grey-bg wc_table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Type', 'computer-repair-shop' ); ?></th>
							<th class="text-end"><?php esc_html_e( 'Expenses', 'computer-repair-shop' ); ?></th>
							<th class="text-end"><?php esc_html_e( 'Amount', 'computer-repair-shop' ); ?></th>
							<th class="text-end"><?php esc_html_e( 'Total', 'computer-repair-shop' ); ?></th>
							<th class="text-end"><?php esc_html_e( 'Share', 'computer-repair-shop' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( (array) $by_type as $row ) : ?>
							<tr>
								<td><?php echo esc_html( $this->expense_type_label( $row->label ) ); ?></td>
								<td class="text-end"><?php echo esc_html( $row->n ); ?></td>
								<td class="text-end"><?php echo esc_html( $this->fmt( $row->net ) ); ?></td>
								<td class="text-end"><strong><?php echo esc_html( $this->fmt( $row->total ) ); ?></strong></td>
								<td class="text-end"><?php echo esc_html( $this->pct( (float) $row->total, $tot_total ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		<?php endif; ?>

		<?php
		$this->close_report();
	}

	/* ---------------------------------------------------------------------
	 * 8. Discounts given
	 * ------------------------------------------------------------------ */

	/**
	 * Every job in the period that carries a discount, with what the bill was,
	 * what the discount took off, and how much of the bill that represents.
	 *
	 * The discount lives in two meta keys (`_wc_job_discount`,
	 * `_wc_job_discount_type`) and is applied through wc_order_grand_total(), so
	 * the figures here always match the invoices and the editor.
	 */
	private function render_discounts( $args ) {
		global $wpdb;

		$range = $this->range( $args );

		// Discounted jobs AND estimates whose creation date falls inside the period.
		$rows = $wpdb->get_results( $wpdb->prepare(
			"SELECT p.ID, p.post_type, p.post_date, p.post_title,
			        MAX(CASE WHEN pm.meta_key = '_wc_job_discount' THEN pm.meta_value END) AS discount_raw,
			        MAX(CASE WHEN pm.meta_key = '_wc_job_discount_type' THEN pm.meta_value END) AS discount_type,
			        MAX(CASE WHEN pm.meta_key = '_customer' THEN pm.meta_value END) AS customer_id,
			        MAX(CASE WHEN pm.meta_key IN ('_wc_order_status_label','_wc_estimate_status') THEN pm.meta_value END) AS status_label
			 FROM {$wpdb->posts} p
			 INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID
			 WHERE p.post_type IN ('rep_jobs','rep_estimates')
			   AND DATE(p.post_date) >= %s AND DATE(p.post_date) <= %s
			   AND pm.meta_key IN ('_wc_job_discount','_wc_job_discount_type','_customer','_wc_order_status_label','_wc_estimate_status')
			 GROUP BY p.ID, p.post_type, p.post_date, p.post_title
			 HAVING discount_raw IS NOT NULL AND discount_raw > 0
			 ORDER BY p.post_date DESC",
			$range['start'],
			$range['end']
		) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		$count       = 0;
		$sum_discount = 0;
		$sum_before   = 0;
		$sum_after    = 0;

		$lines = array();
		foreach ( (array) $rows as $row ) {
			$job_id    = (int) $row->ID;
			$discount  = (float) wc_order_grand_total( $job_id, 'discount_total' );
			if ( $discount <= 0 ) {
				continue; // Meta says discounted, but the bill does not: skip.
			}

			$after     = (float) wc_order_grand_total( $job_id, 'grand_total' );
			$before    = $after + $discount;
			$type      = ( 'percent' === $row->discount_type )
				? rtrim( rtrim( number_format( (float) $row->discount_raw, 2, '.', '' ), '0' ), '.' ) . '%'
				: __( 'Fixed', 'computer-repair-shop' );

			$customer  = '';
			if ( ! empty( $row->customer_id ) ) {
				$user = get_userdata( (int) $row->customer_id );
				if ( $user ) {
					$customer = trim( $user->first_name . ' ' . $user->last_name );
					if ( '' === $customer ) {
						$customer = $user->display_name;
					}
				}
			}

			$lines[] = array(
				'id'       => $job_id,
				'date'     => date_i18n( get_option( 'date_format' ), strtotime( $row->post_date ) ),
				'case'     => $row->post_title,
				'customer' => $customer,
				'status'   => $row->status_label,
				'is_estimate' => ( 'rep_estimates' === $row->post_type ),
				'type'     => $type,
				'discount' => $discount,
				'before'   => $before,
				'after'    => $after,
			);

			$count++;
			$sum_discount += $discount;
			$sum_before   += $before;
			$sum_after    += $after;
		}

		$this->open_report(
			__( 'Discounts Given', 'computer-repair-shop' ),
			sprintf(
				/* translators: 1: from, 2: to */
				__( '%1$s - %2$s', 'computer-repair-shop' ),
				$range['start'],
				$range['end']
			)
		);
		?>

		<?php if ( empty( $lines ) ) : ?>
			<p class="text-muted"><?php esc_html_e( 'No discounts were given in this period.', 'computer-repair-shop' ); ?></p>
		<?php else : ?>
			<table class="invoice-items">
				<thead>
					<tr class="heading special_head">
						<td><?php esc_html_e( 'Date', 'computer-repair-shop' ); ?></td>
						<td><?php esc_html_e( 'Job / Customer', 'computer-repair-shop' ); ?></td>
						<td><?php esc_html_e( 'Status', 'computer-repair-shop' ); ?></td>
						<td><?php esc_html_e( 'Type', 'computer-repair-shop' ); ?></td>
						<td class="text-end"><?php esc_html_e( 'Bill before', 'computer-repair-shop' ); ?></td>
						<td class="text-end"><?php esc_html_e( 'Discount', 'computer-repair-shop' ); ?></td>
						<td class="text-end"><?php esc_html_e( 'Bill after', 'computer-repair-shop' ); ?></td>
						<td class="text-end"><?php esc_html_e( 'Off', 'computer-repair-shop' ); ?></td>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $lines as $line ) : ?>
						<tr class="item-row">
							<td><?php echo esc_html( $line['date'] ); ?></td>
							<td><?php echo esc_html( $line['customer'] ); ?><br><small><?php echo esc_html( $line['case'] ); ?><?php echo $line['is_estimate'] ? ' &middot; ' . esc_html__( 'Estimate', 'computer-repair-shop' ) : ''; ?></small></td>
							<td><?php echo esc_html( $line['status'] ); ?></td>
							<td><?php echo esc_html( $line['type'] ); ?></td>
							<td class="text-end"><?php echo esc_html( $this->fmt( $line['before'] ) ); ?></td>
							<td class="text-end"><strong>-<?php echo esc_html( $this->fmt( $line['discount'] ) ); ?></strong></td>
							<td class="text-end"><?php echo esc_html( $this->fmt( $line['after'] ) ); ?></td>
							<td class="text-end"><?php echo esc_html( $this->pct( $line['discount'], $line['before'] ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<div class="invoice_totals">
				<table>
					<tbody>
						<tr>
							<th><?php esc_html_e( 'Discounted jobs', 'computer-repair-shop' ); ?></th>
							<td><?php echo esc_html( $count ); ?></td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Billed before discounts', 'computer-repair-shop' ); ?></th>
							<td><?php echo esc_html( $this->fmt( $sum_before ) ); ?></td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Discounts given', 'computer-repair-shop' ); ?></th>
							<td><strong>-<?php echo esc_html( $this->fmt( $sum_discount ) ); ?></strong></td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Billed after discounts', 'computer-repair-shop' ); ?></th>
							<td><?php echo esc_html( $this->fmt( $sum_after ) ); ?></td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Average discount', 'computer-repair-shop' ); ?></th>
							<td><?php echo esc_html( $this->fmt( $count ? $sum_discount / $count : 0 ) ); ?></td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Share of bill discounted', 'computer-repair-shop' ); ?></th>
							<td><?php echo esc_html( $this->pct( $sum_discount, $sum_before ) ); ?></td>
						</tr>
					</tbody>
				</table>
			</div>
		<?php endif; ?>

		<?php
		$this->close_report();
	}
}

endif;
