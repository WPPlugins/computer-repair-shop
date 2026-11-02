<?php
/**
 * My Account — Reports screen (screen=reports).
 *
 * Front-end version of the wp-admin Reports page. It lists the same reports and
 * reuses the existing generators (criteria forms + report output), so the numbers
 * are identical to the backend:
 *   Reports menu  ->  ?screen=reports
 *   Criteria form ->  ?screen=reports&report_type=<type>
 *   Report        ->  ?screen=reports&report_type=<type>&start_date=…&end_date=…
 *
 * Each report prints with the generator's own Print button; the dashboard chrome
 * (sidebar/topbar/buttons) is already hidden by the `@media print` rules.
 *
 * @package computer-repair-shop
 */

defined( 'ABSPATH' ) || exit;

if ( 'store_manager' !== $role && 'administrator' !== $role ) {
	echo esc_html__( 'You do not have sufficient permissions to access this page.', 'computer-repair-shop' );
	return;
}

$page_url = get_permalink( $_mainpage );

$report_types = array(
	'daily_sales_summary' => array(
		'group' => __( 'Sales Reports', 'computer-repair-shop' ),
		'label' => __( 'Daily Sales', 'computer-repair-shop' ),
		'icon'  => 'bi bi-graph-up-arrow',
		'desc'  => __( 'Jobs and payments for a date range, with the totals for the period.', 'computer-repair-shop' ),
	),
	'jobs_by_technician'  => array(
		'group' => __( 'Technicians Reports', 'computer-repair-shop' ),
		'label' => __( 'Jobs By Technician', 'computer-repair-shop' ),
		'icon'  => 'bi bi-person-gear',
		'desc'  => __( 'Every job handled by each technician in the period.', 'computer-repair-shop' ),
	),
	'technicians_summary' => array(
		'group' => __( 'Technicians Reports', 'computer-repair-shop' ),
		'label' => __( 'Technicians Summary', 'computer-repair-shop' ),
		'icon'  => 'bi bi-clipboard-data',
		'desc'  => __( 'One line per technician: jobs, totals and payments.', 'computer-repair-shop' ),
	),
	'jobs_by_customer'    => array(
		'group' => __( 'Customers Reports', 'computer-repair-shop' ),
		'label' => __( 'Jobs By Customer', 'computer-repair-shop' ),
		'icon'  => 'bi bi-people',
		'desc'  => __( 'Every job for each customer in the period.', 'computer-repair-shop' ),
	),
	'customers_summary'   => array(
		'group' => __( 'Customers Reports', 'computer-repair-shop' ),
		'label' => __( 'Customers Summary', 'computer-repair-shop' ),
		'icon'  => 'bi bi-person-lines-fill',
		'desc'  => __( 'One line per customer: jobs, totals and payments.', 'computer-repair-shop' ),
	),
);

// Advanced reports (Profit & Loss, AR aging, stage/turnaround, technician
// performance, estimate pipeline) are merged in AFTER the built-in five, so the
// original Sales / Technicians / Customers Reports groups stay on top and the new
// ones follow. The advanced entries render themselves; the built-in five keep
// using the original generators. (`technician_performance` deliberately shares the
// "Technicians Reports" group label, so it lands next to Jobs By Technician.)
$wcrb_advanced = class_exists( 'WCRB_ADVANCED_REPORTS' ) ? WCRB_ADVANCED_REPORTS::getInstance() : null;
if ( $wcrb_advanced ) {
	$report_types = $report_types + $wcrb_advanced->types();
}
$wcrb_advanced_slugs = $wcrb_advanced ? $wcrb_advanced->slugs() : array();

$requested = isset( $_GET['report_type'] ) ? sanitize_text_field( wp_unslash( $_GET['report_type'] ) ) : '';
if ( ! array_key_exists( $requested, $report_types ) ) {
	$requested = '';
}

$has_dates = ( isset( $_GET['start_date'] ) && '' !== $_GET['start_date'] )
	|| ( isset( $_GET['end_date'] ) && '' !== $_GET['end_date'] )
	|| ( isset( $_GET['as_of'] ) && '' !== $_GET['as_of'] );

$licensed = function_exists( 'wc_rs_license_state' ) ? wc_rs_license_state() : false;

/**
 * Run one of the existing report generators (they echo their markup).
 *
 * @param string $type Report slug.
 * @param array  $args Criteria, exactly as the backend passes $_GET.
 */
$wcrb_echo_criteria_form = function ( $type ) {
	switch ( $type ) {
		case 'jobs_by_technician':
		case 'technicians_summary':
			$reports = new REPORT_TECHNICIANS();
			$reports->generate_form_output_jobs_by_technician(
				( 'technicians_summary' === $type ) ? 'technicians_summary' : 'date_range',
				'selected_today'
			);
			break;

		case 'jobs_by_customer':
		case 'customers_summary':
			$reports = new REPORT_CUSTOMERS();
			$reports->generate_form_output_jobs_by_customer(
				( 'customers_summary' === $type ) ? 'customers_summary' : 'date_range',
				'selected_today'
			);
			break;

		case 'daily_sales_summary':
		default:
			print_report_criteria_select_form( 'date_range', 'selected_today' );
			break;
	}
};

$wcrb_echo_report_output = function ( $type, $args ) {
	switch ( $type ) {
		case 'jobs_by_technician':
			$reports = new REPORT_TECHNICIANS();
			$reports->wc_generate_technician_report( $args );
			break;

		case 'technicians_summary':
			$reports = new REPORT_TECHNICIANS();
			$reports->wc_generate_technicians_summary( $args );
			break;

		case 'jobs_by_customer':
			$reports = new REPORT_CUSTOMERS();
			$reports->wc_generate_customer_report( $args );
			break;

		case 'customers_summary':
			$reports = new REPORT_CUSTOMERS();
			$reports->wc_generate_customers_summary( $args );
			break;

		case 'daily_sales_summary':
		default:
			wc_generate_sale_report( $args );
			break;
	}
};

$reports_menu_url = add_query_arg( 'screen', 'reports', $page_url );
?>
<main class="dashboard-content container-fluid py-4">

	<?php if ( ! $licensed ) : ?>
		<div class="card mb-4">
			<div class="card-body">
				<?php echo function_exists( 'wcrb_pro_required_notice' ) ? wp_kses_post( wcrb_pro_required_notice() ) : esc_html__( 'Reports require a Pro licence.', 'computer-repair-shop' ); ?>
			</div>
		</div>
	<?php endif; ?>

	<?php if ( '' === $requested ) : ?>
		<!-- Reports menu -->
		<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
			<div>
				<h4 class="mb-1"><?php esc_html_e( 'Reports', 'computer-repair-shop' ); ?></h4>
				<p class="text-muted mb-0"><?php esc_html_e( 'Pick a report, set the dates, then generate and print it.', 'computer-repair-shop' ); ?></p>
			</div>
			<span class="badge bg-secondary">
				<?php
				printf(
					/* translators: %d: number of available reports */
					esc_html( _n( '%d report', '%d reports', count( $report_types ), 'computer-repair-shop' ) ),
					count( $report_types )
				);
				?>
			</span>
		</div>

		<?php
		$grouped = array();
		foreach ( $report_types as $slug => $meta ) {
			$grouped[ $meta['group'] ][ $slug ] = $meta;
		}
		?>

		<?php foreach ( $grouped as $group_label => $reports ) : ?>
			<div class="d-flex align-items-center gap-2 mb-2">
				<h6 class="text-uppercase text-muted small mb-0"><?php echo esc_html( $group_label ); ?></h6>
				<span class="badge rounded-pill bg-light text-secondary border"><?php echo esc_html( count( $reports ) ); ?></span>
				<hr class="flex-grow-1 my-0 opacity-25" />
			</div>
			<div class="row g-3 mb-4">
				<?php foreach ( $reports as $slug => $meta ) : ?>
					<div class="col-xl-4 col-lg-6">
						<a class="text-decoration-none wcrb-report-card" href="<?php echo esc_url( add_query_arg( array( 'screen' => 'reports', 'report_type' => $slug ), $page_url ) ); ?>">
							<div class="card h-100 job-widget wcrb-report-card-body">
								<div class="widget-body d-flex align-items-start gap-3">
									<span class="wcrb-report-icon"><i class="<?php echo esc_attr( $meta['icon'] ); ?>" aria-hidden="true"></i></span>
									<span class="flex-grow-1 min-w-0">
										<span class="d-block h5 mb-1 text-body"><?php echo esc_html( $meta['label'] ); ?></span>
										<span class="d-block text-muted small mb-2"><?php echo esc_html( $meta['desc'] ); ?></span>
										<span class="wcrb-report-card-link small">
											<?php esc_html_e( 'Open', 'computer-repair-shop' ); ?>
											<i class="bi bi-arrow-right-short" aria-hidden="true"></i>
										</span>
									</span>
								</div>
							</div>
						</a>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endforeach; ?>

	<?php elseif ( ! $has_dates ) : ?>
		<!-- Criteria form. The generators echo a `method="get" action=""` form with a
		     hidden wp-admin `page` field, so it is rewritten to post back to this
		     screen (empty action would otherwise drop ?screen=reports, and a stray
		     `page` query var can confuse front-end pagination). -->
		<div class="mb-3 d-flex flex-wrap align-items-center gap-2">
			<a class="btn btn-sm btn-outline-secondary" href="<?php echo esc_url( $reports_menu_url ); ?>">
				<i class="bi bi-arrow-left me-1"></i><?php esc_html_e( 'All Reports', 'computer-repair-shop' ); ?>
			</a>
			<h4 class="mb-0"><?php echo esc_html( $report_types[ $requested ]['label'] ); ?></h4>
		</div>

		<?php
		if ( $licensed ) {
			if ( in_array( $requested, $wcrb_advanced_slugs, true ) ) {
				// Advanced reports build their own (Bootstrap) criteria form and
				// post back to this screen directly.
				$wcrb_advanced->criteria_form( $requested, $page_url );
			} else {
				ob_start();
				$wcrb_echo_criteria_form( $requested );
				$form_html = ob_get_clean();

				$form_html = preg_replace( '/<input[^>]*name=["\']page["\'][^>]*>/i', '', $form_html );
				$form_html = preg_replace( '/<input[^>]*name=["\']print_reports["\'][^>]*>/i', '', $form_html );

				// The generator's form is `action=""`, and a GET submit REPLACES the
				// action's query string — so `?screen=reports` must travel as a form
				// field, or the submission drops `screen` and the dashboard loads
				// instead of the report. The action is normalised as well.
				$form_html = preg_replace( '/\s+action=(\'[^\']*\'|"[^"]*")/i', '', $form_html );
				$form_html = preg_replace(
					'/<form([^>]*)>/i',
					'<form$1 action="' . esc_url( $reports_menu_url ) . '"><input type="hidden" name="screen" value="reports" />',
					$form_html,
					1
				);

				// The generators are written for Foundation; `wcrb-legacy-form` maps
				// their classes onto the dashboard's Bootstrap look.
				echo '<div class="wcrb-legacy-form">' . wp_kses( $form_html, wc_return_allowed_tags() ) . '</div>';
			}
		}
		?>

	<?php else : ?>
		<!-- Generated report -->
		<div class="mb-3 d-flex flex-wrap align-items-center gap-2 d-print-none">
			<a class="btn btn-sm btn-outline-secondary" href="<?php echo esc_url( $reports_menu_url ); ?>">
				<i class="bi bi-arrow-left me-1"></i><?php esc_html_e( 'All Reports', 'computer-repair-shop' ); ?>
			</a>
			<a class="btn btn-sm btn-outline-secondary" href="<?php echo esc_url( add_query_arg( array( 'screen' => 'reports', 'report_type' => $requested ), $page_url ) ); ?>">
				<i class="bi bi-sliders me-1"></i><?php esc_html_e( 'Change criteria', 'computer-repair-shop' ); ?>
			</a>
			<h4 class="mb-0"><?php echo esc_html( $report_types[ $requested ]['label'] ); ?></h4>
		</div>

		<?php
		// The report visuals (A4 sheet, header, tables, totals, button) come from
		// css/report-view.css — a scoped copy of the backend report CSS. Only the
		// paper size/margins live here, so they apply to this screen alone.
		?>
		<style type="text/css">
			@media print {
				@page { margin: 2cm; }
				body { padding: 20px; }
			}
		</style>

		<?php
		if ( $licensed ) {
			if ( in_array( $requested, $wcrb_advanced_slugs, true ) ) {
				// Keep array criteria intact (e.g. stages[]) — only scalars get sanitised.
				$wcrb_args = $_GET; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				echo '<div class="wcrb-report-view">';
				$wcrb_advanced->render( $requested, $wcrb_args, $page_url );
				echo '</div>';
			} else {
				// Same sanitising the backend passes its generators (array criteria like
				// job_status_include[] become '' exactly as they do there).
				$wcrb_args = array_map( 'sanitize_text_field', $_GET );
				echo '<div class="wcrb-report-view">';
				$wcrb_echo_report_output( $requested, $wcrb_args );
				echo '</div>';
			}
		} else {
			echo esc_html__( 'This report requires a Pro licence.', 'computer-repair-shop' );
		}
		?>

	<?php endif; ?>
</main>
