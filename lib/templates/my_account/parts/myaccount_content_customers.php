<?php
/**
 * My Account — Customers CRM (master / detail).
 *
 * @package computer-repair-shop
 */

defined( 'ABSPATH' ) || exit;

$current_user = wp_get_current_user();
$user_roles   = (array) $current_user->roles;

if ( ! array_intersect( $user_roles, array( 'administrator', 'store_manager' ) ) ) {
    ?>
    <main class="dashboard-content container-fluid py-4">
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-triangle me-2"></i>
            <?php esc_html_e( 'You do not have permission to view customers.', 'computer-repair-shop' ); ?>
        </div>
    </main>
    <?php
    return;
}

$WCRB_CUSTOMER_CRM = WCRB_CUSTOMER_CRM::getInstance();
$initial           = $WCRB_CUSTOMER_CRM->get_initial_customers_data();
$stats_html        = $WCRB_CUSTOMER_CRM->render_stats();
?>
<main class="dashboard-content container-fluid py-4">

    <?php echo $stats_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside WCRB_CUSTOMER_CRM::render_stats(). ?>

    <div class="wcrb-crm" id="wcrbCrm">

        <aside class="wcrb-crm-list card">
            <div class="card-header wcrb-crm-search">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="search" class="form-control border-start-0" id="wcrbCustomerSearch"
                           placeholder="<?php esc_attr_e( 'Search customers…', 'computer-repair-shop' ); ?>"
                           autocomplete="off">
                    <button class="btn btn-outline-secondary" type="button" id="wcrbClearSearch" title="<?php esc_attr_e( 'Clear', 'computer-repair-shop' ); ?>"><i class="bi bi-x-lg"></i></button>
                </div>
                <?php if ( function_exists( 'wc_rs_license_state' ) && wc_rs_license_state() ) : ?>
                    <button type="button" class="btn btn-primary btn-sm w-100 mt-2" data-bs-toggle="modal" data-bs-target="#wcrbAddCustomerModal">
                        <i class="bi bi-person-plus me-1"></i><?php esc_html_e( 'Add Customer', 'computer-repair-shop' ); ?>
                    </button>
                <?php endif; ?>
            </div>

            <nav class="wcrb-crm-list-scroll" id="wcrbCustomerList"
                 data-total="<?php echo esc_attr( $initial['total'] ); ?>"
                 data-loaded="<?php echo esc_attr( $initial['loaded'] ); ?>"
                 aria-label="<?php esc_attr_e( 'Customers', 'computer-repair-shop' ); ?>">
                <?php echo $initial['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside WCRB_CUSTOMER_CRM::render_customer_items(). ?>
            </nav>

            <div class="card-footer wcrb-crm-list-footer">
                <small class="text-muted" id="wcrbCustomerCount"></small>
                <button type="button" class="btn btn-outline-primary btn-sm" id="wcrbLoadMore">
                    <i class="bi bi-arrow-down-circle me-1"></i><?php esc_html_e( 'Load more', 'computer-repair-shop' ); ?>
                </button>
            </div>
        </aside>

        <section class="wcrb-crm-detail card" id="wcrbCustomerDetail">
            <div class="card-body wcrb-crm-detail-body">
                <div class="wcrb-crm-empty">
                    <div class="text-center">
                        <i class="bi bi-people" style="font-size:2.5rem;"></i>
                        <p class="mt-2 mb-0"><?php esc_html_e( 'Select a customer from the list.', 'computer-repair-shop' ); ?></p>
                    </div>
                </div>
            </div>
        </section>

    </div>

    <?php
    // The customer detail panel is replaced with innerHTML over AJAX, so any
    // markup we return there cannot carry a working <script>. Load the shared
    // appointment-actions script with the page instead.
    if ( class_exists( 'WCRB_APPOINTMENT_ACTIONS' ) ) {
        WCRB_APPOINTMENT_ACTIONS::getInstance()->print_script();
        WCRB_APPOINTMENT_ACTIONS::getInstance()->render_view_modal();
    }

    if ( function_exists( 'wc_rs_license_state' ) && wc_rs_license_state() ) {
        echo $WCRB_CUSTOMER_CRM->render_add_customer_modal(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside the method.
    }
    ?>
</main>
