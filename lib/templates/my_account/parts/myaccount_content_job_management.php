<?php
/**
 * My Account — Job Editor screen wrapper.
 *
 * All rendering lives in WCRB_JOB_EDITOR; this template only enforces access.
 *
 * @package computer-repair-shop
 */

defined( 'ABSPATH' ) || exit;

$current_user = wp_get_current_user();
$user_roles   = (array) $current_user->roles;

$job_id   = isset( $_GET['job_id'] ) ? intval( $_GET['job_id'] ) : 0;
$is_staff = (bool) array_intersect( $user_roles, array( 'administrator', 'store_manager', 'technician' ) );

if ( ! $is_staff ) :
	?>
	<main class="dashboard-content container-fluid py-4">
		<div class="alert alert-danger">
			<i class="bi bi-exclamation-triangle me-2"></i>
			<?php esc_html_e( 'You do not have permission to view or edit this job.', 'computer-repair-shop' ); ?>
		</div>
	</main>
	<?php
	return;
endif;

$wcrb_job_editor = WCRB_JOB_EDITOR::getInstance();

// No job_id: start a brand new job (staff only). Normally handled earlier on
// template_redirect; this is a fallback.
if ( ! $job_id && $is_staff ) {
	$new_job_id = $wcrb_job_editor->create_new_job();
	if ( $new_job_id ) {
		$new_job_url = $wcrb_job_editor->get_editor_url( $new_job_id );
		wp_safe_redirect( $new_job_url );
		?>
		<main class="dashboard-content container-fluid py-4">
			<div class="alert alert-info">
				<i class="bi bi-info-circle me-2"></i>
				<?php esc_html_e( 'Creating a new job…', 'computer-repair-shop' ); ?>
				<meta http-equiv="refresh" content="0;url=<?php echo esc_url( $new_job_url ); ?>">
			</div>
		</main>
		<?php
		return;
	}
}

// Technicians only reach jobs they are currently assigned to; customers never.
if ( ! $job_id || ! $wcrb_job_editor->user_can_edit_job( $job_id ) ) :
	?>
	<main class="dashboard-content container-fluid py-4">
		<div class="alert alert-danger">
			<i class="bi bi-exclamation-triangle me-2"></i>
			<?php
			if ( ! $job_id ) {
				esc_html_e( 'No job was specified and a new one could not be created.', 'computer-repair-shop' );
			} else {
				esc_html_e( 'You do not have permission to view or edit this job.', 'computer-repair-shop' );
			}
			?>
		</div>
	</main>
	<?php
	return;
endif;

$wcrb_job_editor->render( $job_id );
