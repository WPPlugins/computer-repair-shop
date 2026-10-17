<?php
/**
 * My Account — Repair Flow board screen wrapper.
 *
 * All rendering lives in WCRB_REPAIR_FLOW; this template only enforces access.
 *
 * @package computer-repair-shop
 */

defined( 'ABSPATH' ) || exit;

$current_user = wp_get_current_user();
$user_roles   = (array) $current_user->roles;
$is_staff     = (bool) array_intersect( $user_roles, array( 'administrator', 'store_manager', 'technician' ) );

if ( ! $is_staff ) :
	?>
	<main class="dashboard-content container-fluid py-4">
		<div class="alert alert-danger">
			<i class="bi bi-exclamation-triangle me-2"></i>
			<?php esc_html_e( 'You do not have permission to view the Repair Flow board.', 'computer-repair-shop' ); ?>
		</div>
	</main>
	<?php
	return;
endif;

WCRB_REPAIR_FLOW::getInstance()->render();
