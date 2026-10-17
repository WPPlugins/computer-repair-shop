<?php
/**
 * Front-end label printer (screen=print-screen & rbtemplate=print_label).
 *
 * Standalone page (no dashboard chrome) so the browser prints just the label.
 * Data comes from the real job; the printer list comes from the shop-wide
 * presets and each user's choice is remembered in user meta.
 *
 * @package Computer Repair Shop
 */
defined( 'ABSPATH' ) || exit;

$current_user = wp_get_current_user();
$job_id       = ( isset( $_GET['job_id'] ) ) ? absint( $_GET['job_id'] ) : 0;

$has_access = ( $job_id && class_exists( 'WCRB_MYACCOUNT_DASHBOARD' ) )
	? WCRB_MYACCOUNT_DASHBOARD::getInstance()->have_job_access( $job_id )
	: false;

/*
 * Free installs: the Pro note is printed inside .wcrb_label_body (in the details column)
 * and takes the place of the printed date, which is absolutely positioned bottom-right.
 */
$wcrb_label_is_pro = ( function_exists( 'wc_rs_license_state' ) && wc_rs_license_state() );

/*
 * Access model
 * ------------
 * The label is a read-only view, so it is gated on "signed in" plus
 * have_job_access() (staff, or a technician assigned to the job) — the same rule
 * the job editor uses. The `wcrb_nonce_printscreen` token is deliberately NOT
 * required to render: it is bound to the user's session token, so a bookmarked or
 * shared URL starts failing as soon as the session rolls over. Nothing is written
 * on this view, and the settings save carries its own nonce.
 *
 * Failures must render a visible notice: wp_die() produces an empty body on this
 * theme (a blank HTTP 500 page), which is what made this screen look broken.
 */
$notice = '';
if ( empty( $current_user->ID ) ) {
	$notice = esc_html__( 'Please sign in to print this label.', 'computer-repair-shop' );
} elseif ( ! $has_access ) {
	$notice = esc_html__( 'You do not have permission to view this label.', 'computer-repair-shop' );
}

// The jobs-list links carry wc_case_number for permission checks; only enforce it
// when the job actually stores a case number (get_print_screen_url() falls back to
// the post title when the meta is empty).
$case_meta = get_post_meta( $job_id, '_case_number', true );
$case_get  = ( isset( $_GET['wc_case_number'] ) ) ? sanitize_text_field( wp_unslash( $_GET['wc_case_number'] ) ) : '';

if ( '' === $notice && '' !== $case_meta && '' !== $case_get && $case_meta !== $case_get ) {
	$notice = esc_html__( 'You do not have permission to view this record.', 'computer-repair-shop' );
}

if ( '' !== $notice ) {
	// Self-contained page: no wp_head()/theme CSS, so the message is always visible.
	?>
	<!DOCTYPE html>
	<html lang="<?php echo esc_attr( get_bloginfo( 'language' ) ); ?>">
	<head>
		<meta charset="<?php echo esc_attr( get_bloginfo( 'charset' ) ); ?>">
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
		<meta name="robots" content="noindex,nofollow">
		<title><?php echo esc_html( get_bloginfo( 'name' ) ); ?></title>
	</head>
	<body style="margin:0;padding:0;background:#eef1f5;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;">
		<div style="max-width:520px;margin:12vh auto;padding:28px;background:#fff;border:1px solid #dcdcde;border-radius:10px;text-align:center;color:#222;">
			<p style="font-size:16px;line-height:1.5;margin:0 0 16px;"><?php echo esc_html( $notice ); ?></p>
			<p style="margin:0;">
				<a style="color:#2271b1;" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Go back', 'computer-repair-shop' ); ?></a>
				<?php if ( empty( $current_user->ID ) ) : ?>
					&nbsp;|&nbsp;
					<a style="color:#2271b1;" href="<?php echo esc_url( wp_login_url() ); ?>"><?php esc_html_e( 'Sign in', 'computer-repair-shop' ); ?></a>
				<?php endif; ?>
			</p>
		</div>
	</body>
	</html>
	<?php
	exit;
}

// ---- Job data ------------------------------------------------------------
$job_number = $job_id;
if ( class_exists( 'WCRB_JOBS_MANAGER' ) ) {
	$jobs_manager = WCRB_JOBS_MANAGER::getInstance();
	$job_data     = $jobs_manager->get_job_display_data( $job_id );
	if ( ! empty( $job_data['formatted_job_number'] ) ) {
		$job_number = $job_data['formatted_job_number'];
	}
}

$case_number = ( '' !== $case_meta ) ? $case_meta : get_the_title( $job_id );

// Customer.
$customer_id    = get_post_meta( $job_id, '_customer', true );
$customer_name  = '';
$customer_phone = '';
if ( ! empty( $customer_id ) ) {
	$customer_user = get_userdata( $customer_id );
	if ( $customer_user ) {
		$customer_name = trim( $customer_user->first_name . ' ' . $customer_user->last_name );
		if ( '' === $customer_name ) {
			$customer_name = $customer_user->display_name;
		}
		$customer_phone = (string) get_user_meta( $customer_id, 'billing_phone', true );
	}
}

// Devices (one card per device, matching the backend label behaviour).
$device_label_setting = get_option( 'wc_device_label' ) ?: esc_html__( 'Device', 'computer-repair-shop' );
$imei_label_setting   = get_option( 'wc_device_id_imei_label' ) ?: esc_html__( 'ID/IMEI', 'computer-repair-shop' );

$stored_devices = get_post_meta( $job_id, '_wc_device_data', true );
$stored_devices = is_array( $stored_devices ) ? $stored_devices : array();

$label_devices = array();
foreach ( $stored_devices as $device_data ) {
	$device_post_id = isset( $device_data['device_post_id'] ) ? $device_data['device_post_id'] : 0;
	$device_serial  = isset( $device_data['device_id'] ) ? $device_data['device_id'] : '';

	if ( empty( $device_post_id ) && empty( $device_serial ) ) {
		continue;
	}

	$label_devices[] = array(
		'name'   => $device_post_id ? return_device_label( $device_post_id ) : '',
		'serial' => $device_serial,
	);
}

if ( empty( $label_devices ) ) {
	$label_devices[] = array( 'name' => '', 'serial' => '' );
}

// QR: the same status-check short link the invoice / ticket / tags use.
$status_link = function_exists( 'wc_rb_return_status_check_link' ) ? wc_rb_return_status_check_link( $job_id ) : '';
$qr_image    = ( ! empty( $status_link ) )
	? 'https://quickchart.io/qr?text=' . rawurlencode( $status_link ) . '&size=200&margin=1'
	: '';

$printed_on = wp_date( get_option( 'date_format' ) );

// ---- Printers + this user's saved settings -------------------------------
$printers = wcrb_get_label_printers();
if ( empty( $printers ) ) {
	$printers = wcrb_default_label_printers();
}

$printer_ids     = array_keys( $printers );
$default_printer = reset( $printer_ids );

$saved_settings = get_user_meta( $current_user->ID, '_wcrb_label_settings', true );
$saved_settings = is_array( $saved_settings ) ? $saved_settings : array();

$active_printer = isset( $saved_settings['printer'] ) ? sanitize_key( $saved_settings['printer'] ) : '';
if ( ! isset( $printers[ $active_printer ] ) ) {
	$active_printer = $default_printer;
}

$active_copies = isset( $saved_settings['copies'] ) ? max( 1, min( 50, intval( $saved_settings['copies'] ) ) ) : 1;

$active_width  = (float) $printers[ $active_printer ]['width'];
$active_height = (float) $printers[ $active_printer ]['height'];

$label_config = array(
	'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
	'nonce'    => wp_create_nonce( 'wcrb_dashboard_nonce' ),
	'printers' => $printers,
	'i18n'     => array(
		'saving'     => esc_html__( 'Saving…', 'computer-repair-shop' ),
		'saved'      => esc_html__( 'Settings saved', 'computer-repair-shop' ),
		'saveFailed' => esc_html__( 'Could not save settings', 'computer-repair-shop' ),
	),
);
?>
<!DOCTYPE html>
<html lang="<?php echo esc_attr( get_bloginfo( 'language' ) ); ?>">
<head>
	<meta charset="<?php echo esc_attr( get_bloginfo( 'charset' ) ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<meta name="robots" content="noindex,nofollow">
	<title><?php echo esc_html( sprintf( /* translators: %s: job number */ __( 'Label %s', 'computer-repair-shop' ), $job_number ) ); ?></title>
	<?php
		// wp_head() would print a second <title> (the page title); this page is standalone.
		remove_action( 'wp_head', '_wp_render_title_tag', 1 );
		wp_head();
	?>
	<style type="text/css">
		/* ===== Label page ===== */
		html, body.wcrb-label-body {
			margin: 0;
			padding: 0;
			background: #eef1f5;
			font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
			color: #222;
		}
		.wcrb-label-page {
			min-height: 100vh;
			margin: 0;
			padding: 0 0 30px;
			background: #eef1f5;
		}
		/*
		 * Safety net. The dashboard stylesheet (dequeued on this page) contains
		 *   body > *:not(.dashboard-wrapper):not(.auth-container):not(.select2-container) {
		 *       display: none !important; visibility: hidden !important; ... }
		 * which hides every <body> child and blanked this page. Repeating the class
		 * three times matches that selector's specificity, so the label stays visible
		 * even if the dashboard stylesheet is ever loaded here again.
		 */
		body > .wcrb-label-page.wcrb-label-page.wcrb-label-page {
			display: block !important;
			visibility: visible !important;
			opacity: 1 !important;
			height: auto !important;
			width: auto !important;
			overflow: visible !important;
			position: relative !important;
			z-index: auto !important;
			pointer-events: auto !important;
		}
		.wcrb_label_toolbar {
			display: flex;
			flex-wrap: wrap;
			gap: 14px;
			align-items: flex-end;
			background: #fff;
			border-bottom: 1px solid #dcdcde;
			padding: 14px 18px;
			margin-bottom: 22px;
			box-shadow: 0 1px 4px rgba(0,0,0,0.05);
		}
		.wcrb_label_toolbar .wcrb_label_field {
			display: flex;
			flex-direction: column;
			gap: 5px;
			min-width: 160px;
		}
		.wcrb_label_toolbar label {
			font-size: 12px;
			font-weight: 600;
			color: #444;
		}
		.wcrb_label_toolbar select,
		.wcrb_label_toolbar input {
			padding: 7px 9px;
			border: 1px solid #c3c4c7;
			border-radius: 5px;
			font-size: 14px;
			background: #fff;
		}
		.wcrb_label_toolbar .wcrb_label_readonly {
			padding: 7px 0;
			font-size: 14px;
			font-weight: 600;
			color: #1d2327;
		}
		.wcrb_label_toolbar .wcrb_label_actions {
			display: flex;
			flex-direction: column;
			gap: 5px;
		}
		.wcrb_label_print_btn {
			background: #2271b1;
			border: 1px solid #2271b1;
			color: #fff;
			border-radius: 5px;
			padding: 9px 22px;
			font-size: 14px;
			font-weight: 600;
			cursor: pointer;
		}
		.wcrb_label_print_btn:hover {
			background: #135e96;
			border-color: #135e96;
		}
		.wcrb_label_saved {
			font-size: 12px;
			color: #2e7d32;
			min-height: 16px;
		}
		.wcrb_label_saved.is-saving {
			color: #757575;
		}
		.wcrb_label_back {
			margin-left: auto;
			font-size: 13px;
			color: #2271b1;
			text-decoration: none;
			align-self: center;
		}

		.wcrb_label_wrap {
			display: flex;
			flex-wrap: wrap;
			gap: 18px;
			padding: 0 18px 30px;
			align-items: flex-start;
		}

		/* ===== The label card (mirrors the Next Service tag styling) ===== */
		.wcrb_label_card {
			--wcrb-lw: 3in;
			--wcrb-lh: 2in;
			--wcrb-qr: 0.95in;
			width: var(--wcrb-lw);
			height: var(--wcrb-lh);
			box-sizing: border-box;
			background: #fff;
			border: 2px solid #000;
			border-radius: 8px;
			padding: 0.09in 0.11in;
			position: relative;
			color: #222;
			font-size: 11px;
			line-height: 1.32;
			box-shadow: 0 2px 6px rgba(0,0,0,0.08);
			overflow: hidden;
		}
		.wcrb_label_head {
			display: flex;
			justify-content: space-between;
			align-items: center;
			border-bottom: 2px solid #000;
			padding-bottom: 4px;
			margin-bottom: 6px;
		}
		.wcrb_label_title {
			font-size: 12px;
			font-weight: 700;
			text-transform: uppercase;
			letter-spacing: 0.5px;
		}
		.wcrb_label_jobid {
			font-size: 11px;
			font-weight: 700;
			background: #000;
			color: #fff;
			padding: 2px 7px;
			border-radius: 4px;
			white-space: nowrap;
		}
		.wcrb_label_body {
			display: flex;
			gap: 8px;
			align-items: flex-start;
			height: calc(100% - 34px);
		}
		.wcrb_label_qr {
			flex: 0 0 var(--wcrb-qr);
			text-align: center;
		}
		.wcrb_label_qr img {
			width: var(--wcrb-qr);
			height: var(--wcrb-qr);
			display: block;
			margin: 0 auto;
		}
		.wcrb_label_qr_missing {
			width: var(--wcrb-qr);
			height: var(--wcrb-qr);
			border: 1px dashed #999;
			border-radius: 5px;
			display: flex;
			align-items: center;
			justify-content: center;
			font-size: 8px;
			color: #777;
			text-align: center;
			padding: 3px;
			box-sizing: border-box;
		}
		.wcrb_label_qr_label {
			font-size: 8px;
			color: #555;
			margin-top: 3px;
			line-height: 1.15;
		}
		.wcrb_label_info {
			flex: 1 1 auto;
			min-width: 0;
		}
		.wcrb_label_line {
			margin-bottom: 2px;
			word-wrap: break-word;
			overflow-wrap: anywhere;
		}
		.wcrb_label_k {
			color: #666;
			font-weight: 600;
		}
		.wcrb_label_device_name strong {
			font-size: 12px;
			color: #000;
		}
		.wcrb_label_foot {
			position: absolute;
			bottom: 5px;
			right: 11px;
			font-size: 9px;
			color: #777;
			letter-spacing: 0.4px;
		}

		/* ===== Print ===== */
		@media print {
			html, body.wcrb-label-body {
				margin: 0 !important;
				padding: 0 !important;
				background: #fff !important;
			}
			body > *:not(.wcrb-label-page) {
				display: none !important;
			}
			.wcrb-label-page {
				min-height: 0 !important;
				padding: 0 !important;
				background: #fff !important;
			}
			.wcrb_label_wrap {
				display: block !important;
				padding: 0 !important;
				gap: 0 !important;
			}
			.wcrb_label_toolbar {
				display: none !important;
			}
			.wcrb_label_card {
				width: var(--wcrb-lw) !important;
				height: var(--wcrb-lh) !important;
				border-radius: 0 !important;
				box-shadow: none !important;
				margin: 0 !important;
				page-break-inside: avoid;
				break-inside: avoid;
				page-break-after: always;
				break-after: page;
			}
			.wcrb_label_card:last-child {
				page-break-after: auto;
				break-after: auto;
			}
		}
	</style>
	<style type="text/css" id="wcrb_label_page_style">@page { size: <?php echo esc_html( $active_width ); ?>in <?php echo esc_html( $active_height ); ?>in; margin: 0; }</style>
</head>
<body class="wcrb-label-body">
	<div class="wcrb-label-page">
	<div class="wcrb_label_toolbar">
		<div class="wcrb_label_field">
			<label for="wcrb_label_printer"><?php esc_html_e( 'Printer', 'computer-repair-shop' ); ?></label>
			<select id="wcrb_label_printer">
				<?php foreach ( $printers as $printer_id => $printer ) : ?>
					<option value="<?php echo esc_attr( $printer_id ); ?>" <?php selected( $printer_id, $active_printer ); ?>>
						<?php echo esc_html( $printer['name'] ); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</div>

		<div class="wcrb_label_field">
			<label><?php esc_html_e( 'Label size', 'computer-repair-shop' ); ?></label>
			<div class="wcrb_label_readonly" id="wcrb_label_size">
				<?php echo esc_html( $active_width . '" x ' . $active_height . '"' ); ?>
			</div>
		</div>

		<div class="wcrb_label_field" style="min-width:110px;">
			<label for="wcrb_label_copies"><?php esc_html_e( 'Copies', 'computer-repair-shop' ); ?></label>
			<select id="wcrb_label_copies">
				<?php foreach ( array( 1, 2, 3, 4, 5, 10, 20 ) as $copy_count ) : ?>
					<option value="<?php echo esc_attr( $copy_count ); ?>" <?php selected( $copy_count, $active_copies ); ?>><?php echo esc_html( $copy_count ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>

		<div class="wcrb_label_actions">
			<button type="button" class="wcrb_label_print_btn" id="wcrb_label_print"><?php esc_html_e( 'Print Label', 'computer-repair-shop' ); ?></button>
			<span class="wcrb_label_saved" id="wcrb_label_saved"></span>
		</div>

		<a class="wcrb_label_back" href="<?php echo esc_url( add_query_arg( array( 'screen' => 'edit-job', 'job_id' => $job_id ), get_permalink( get_option( 'wc_rb_my_account_page_id' ) ) ) ); ?>">
			<?php esc_html_e( 'Back to job', 'computer-repair-shop' ); ?>
		</a>
	</div>

	<div class="wcrb_label_wrap" id="wcrb_label_wrap" style="--wcrb-lw:<?php echo esc_attr( $active_width ); ?>in;--wcrb-lh:<?php echo esc_attr( $active_height ); ?>in;--wcrb-qr:<?php echo esc_attr( min( $active_height * 0.55, $active_width * 0.32 ) ); ?>in;">
		<?php foreach ( $label_devices as $label_device ) : ?>
			<div class="wcrb_label_card">
				<div class="wcrb_label_head">
					<div class="wcrb_label_title"><?php esc_html_e( 'Repair Label', 'computer-repair-shop' ); ?></div>
					<div class="wcrb_label_jobid"><?php echo esc_html( $job_number ); ?></div>
				</div>

				<div class="wcrb_label_body">
					<div class="wcrb_label_qr">
						<?php if ( ! empty( $qr_image ) ) : ?>
							<img src="<?php echo esc_url( $qr_image ); ?>" alt="<?php esc_attr_e( 'Status QR code', 'computer-repair-shop' ); ?>">
							<div class="wcrb_label_qr_label"><?php esc_html_e( 'Scan for details', 'computer-repair-shop' ); ?></div>
						<?php else : ?>
							<div class="wcrb_label_qr_missing"><?php esc_html_e( 'Status link not configured', 'computer-repair-shop' ); ?></div>
						<?php endif; ?>
					</div>

					<div class="wcrb_label_info">
						<div class="wcrb_label_line">
							<span class="wcrb_label_k"><?php esc_html_e( 'Case #:', 'computer-repair-shop' ); ?></span>
							<strong><?php echo esc_html( $case_number ); ?></strong>
						</div>

						<?php if ( '' !== $customer_name ) : ?>
							<div class="wcrb_label_line">
								<span class="wcrb_label_k"><?php esc_html_e( 'Customer:', 'computer-repair-shop' ); ?></span>
								<?php echo esc_html( $customer_name ); ?>
							</div>
						<?php endif; ?>

						<?php if ( '' !== $customer_phone ) : ?>
							<div class="wcrb_label_line">
								<span class="wcrb_label_k"><?php esc_html_e( 'Phone:', 'computer-repair-shop' ); ?></span>
								<?php echo esc_html( $customer_phone ); ?>
							</div>
						<?php endif; ?>

						<?php if ( '' !== $label_device['name'] || '' !== $label_device['serial'] ) : ?>
							<div class="wcrb_label_line wcrb_label_device_name">
								<span class="wcrb_label_k"><?php echo esc_html( $device_label_setting . ':' ); ?></span>
								<strong><?php echo esc_html( $label_device['name'] ); ?></strong>
							</div>
							<?php if ( '' !== $label_device['serial'] ) : ?>
								<div class="wcrb_label_line">
									<span class="wcrb_label_k"><?php echo esc_html( $imei_label_setting . ':' ); ?></span>
									<?php echo esc_html( $label_device['serial'] ); ?>
								</div>
							<?php endif; ?>
						<?php endif; ?>

						<?php if ( ! $wcrb_label_is_pro ) : ?>
						<?php
						/**
						 * Free installs: the Pro note sits in the details column — i.e. inside
						 * .wcrb_label_body — rather than after it, so it cannot overlap the
						 * absolutely-positioned printed date, and it prints with the label.
						 */
						?>
						<div class="wcrb-print-pro-notice" style="margin-top:2px;padding:0 1px;">
							<div style="background:#f0ad4e;color:#ffffff;border-radius:3px;padding:3px 4px;font-size:7px;line-height:1.25;font-weight:700;text-align:center;">
								<?php esc_html_e( 'Pro feature! Plugin activation required.', 'computer-repair-shop' ); ?>
							</div>
						</div>
						<?php endif; ?>
					</div>
				</div>

				<?php if ( $wcrb_label_is_pro ) : ?>
				<div class="wcrb_label_foot"><?php echo esc_html( $printed_on ); ?></div>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>
	</div>
	</div><!-- .wcrb-label-page -->

	<script type="text/javascript">
		window.wcrbLabelConfig = <?php echo wp_json_encode( $label_config ); ?>;
		(function () {
			var cfg     = window.wcrbLabelConfig || {};
			var wrap    = document.getElementById('wcrb_label_wrap');
			var select  = document.getElementById('wcrb_label_printer');
			var copies  = document.getElementById('wcrb_label_copies');
			var badge   = document.getElementById('wcrb_label_saved');
			var sizeOut = document.getElementById('wcrb_label_size');
			var pageCss = document.getElementById('wcrb_label_page_style');
			var printBt = document.getElementById('wcrb_label_print');

			if ( ! wrap ) {
				return;
			}

			function applyPrinter( id ) {
				var printer = ( cfg.printers || {} )[ id ];
				if ( ! printer ) {
					return;
				}
				var w = parseFloat( printer.width ) || 3;
				var h = parseFloat( printer.height ) || 2;

				wrap.style.setProperty( '--wcrb-lw', w + 'in' );
				wrap.style.setProperty( '--wcrb-lh', h + 'in' );
				wrap.style.setProperty( '--wcrb-qr', Math.min( h * 0.55, w * 0.32 ) + 'in' );

				if ( pageCss ) {
					pageCss.textContent = '@page { size: ' + w + 'in ' + h + 'in; margin: 0; }';
				}
				if ( sizeOut ) {
					sizeOut.textContent = w + '" x ' + h + '"';
				}
			}

			function setBadge( text, muted ) {
				if ( ! badge ) {
					return;
				}
				badge.textContent = text;
				badge.classList.toggle( 'is-saving', !! muted );
			}

			function saveSettings() {
				if ( ! cfg.ajaxUrl ) {
					return;
				}
				setBadge( ( cfg.i18n || {} ).saving || '', true );

				var body = 'action=wcrb_save_label_settings'
					+ '&nonce=' + encodeURIComponent( cfg.nonce || '' )
					+ '&printer=' + encodeURIComponent( select ? select.value : '' )
					+ '&copies=' + encodeURIComponent( copies ? copies.value : '1' );

				fetch( cfg.ajaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
					body: body
				} ).then( function ( response ) {
					return response.json();
				} ).then( function ( result ) {
					if ( result && result.success ) {
						setBadge( ( cfg.i18n || {} ).saved || '', false );
					} else {
						setBadge( ( cfg.i18n || {} ).saveFailed || '', false );
					}
				} ).catch( function () {
					setBadge( ( cfg.i18n || {} ).saveFailed || '', false );
				} );
			}

			function waitForImages() {
				var images = Array.prototype.slice.call( wrap.querySelectorAll( 'img' ) );
				return Promise.all( images.map( function ( image ) {
					if ( image.complete ) {
						return Promise.resolve();
					}
					return new Promise( function ( resolve ) {
						image.addEventListener( 'load', resolve );
						image.addEventListener( 'error', resolve );
					} );
				} ) );
			}

			function printLabels() {
				var count = parseInt( copies ? copies.value : '1', 10 );
				count = isNaN( count ) ? 1 : Math.max( 1, count );

				var cards  = Array.prototype.slice.call( wrap.querySelectorAll( '.wcrb_label_card' ) );
				var clones = [];

				if ( count > 1 ) {
					cards.forEach( function ( card ) {
						for ( var i = 1; i < count; i++ ) {
							var clone = card.cloneNode( true );
							wrap.appendChild( clone );
							clones.push( clone );
						}
					} );
				}

				waitForImages().then( function () {
					window.print();
					clones.forEach( function ( clone ) {
						if ( clone.parentNode ) {
							clone.parentNode.removeChild( clone );
						}
					} );
				} );
			}

			if ( select ) {
				select.addEventListener( 'change', function () {
					applyPrinter( this.value );
					saveSettings();
				} );
			}
			if ( copies ) {
				copies.addEventListener( 'change', saveSettings );
			}
			if ( printBt ) {
				printBt.addEventListener( 'click', function ( event ) {
					event.preventDefault();
					printLabels();
				} );
			}

			applyPrinter( select ? select.value : '' );
		})();
	</script>
	<?php wp_footer(); ?>
</body>
</html>
