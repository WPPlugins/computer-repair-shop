<?php
/**
 * My Account — Estimate Editor screen wrapper (screen=edit-estimate).
 *
 * Shares the Job Editor renderer (WCRB_JOB_EDITOR), which branches on the post
 * type; this template only enforces access.
 *
 * @package computer-repair-shop
 */

defined( 'ABSPATH' ) || exit;

$current_user = wp_get_current_user();
$user_roles   = (array) $current_user->roles;

$estimate_id = isset( $_GET['job_id'] ) ? intval( $_GET['job_id'] ) : 0;
$is_staff    = (bool) array_intersect( $user_roles, array( 'administrator', 'store_manager', 'technician' ) );

if ( ! $is_staff ) :
	?>
	<main class="dashboard-content container-fluid py-4">
		<div class="alert alert-danger">
			<i class="bi bi-exclamation-triangle me-2"></i>
			<?php esc_html_e( 'You do not have permission to view or edit this estimate.', 'computer-repair-shop' ); ?>
		</div>
	</main>
	<?php
	return;
endif;

$wcrb_job_editor = WCRB_JOB_EDITOR::getInstance();

// No id: start a brand new estimate (staff only). Normally handled earlier on
// template_redirect; this is a fallback.
if ( ! $estimate_id ) {
	$new_estimate_id = $wcrb_job_editor->create_new_estimate();
	if ( $new_estimate_id ) {
		$new_estimate_url = $wcrb_job_editor->get_estimate_editor_url( $new_estimate_id );
		wp_safe_redirect( $new_estimate_url );
		?>
		<main class="dashboard-content container-fluid py-4">
			<div class="alert alert-info">
				<i class="bi bi-info-circle me-2"></i>
				<?php esc_html_e( 'Creating a new estimate…', 'computer-repair-shop' ); ?>
				<meta http-equiv="refresh" content="0;url=<?php echo esc_url( $new_estimate_url ); ?>">
			</div>
		</main>
		<?php
		return;
	}
}

// Technicians only reach estimates where they are the assigned technician;
// customers never.
if ( ! $estimate_id || ! $wcrb_job_editor->user_can_edit_estimate( $estimate_id ) ) :
	?>
	<main class="dashboard-content container-fluid py-4">
		<div class="alert alert-danger">
			<i class="bi bi-exclamation-triangle me-2"></i>
			<?php
			if ( ! $estimate_id ) {
				esc_html_e( 'No estimate was specified and a new one could not be created.', 'computer-repair-shop' );
			} else {
				esc_html_e( 'You do not have permission to view or edit this estimate.', 'computer-repair-shop' );
			}
			?>
		</div>
	</main>
	<?php
	return;
endif;

$wcrb_job_editor->render( $estimate_id );
