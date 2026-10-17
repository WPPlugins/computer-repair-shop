<?php
/**
 * My Account — Customer appointments (self-scoped) + request form.
 *
 * @package computer-repair-shop
 */

defined( 'ABSPATH' ) || exit;

if ( ! is_user_logged_in() || ! in_array( 'customer', (array) $current_user->roles, true ) ) {
    ?>
    <main class="dashboard-content container-fluid py-4">
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-triangle me-2"></i>
            <?php esc_html_e( 'You do not have permission to view this page.', 'computer-repair-shop' ); ?>
        </div>
    </main>
    <?php
    return;
}

global $wpdb;

$appointment_manager = WC_CR_APPOINTMENTS_MANAGEMENT();
$customer_id         = get_current_user_id();
$table               = $wpdb->prefix . 'wc_cr_appointments';

$appointments = $wpdb->get_results( $wpdb->prepare(
    "SELECT * FROM {$table} WHERE customer_id = %d ORDER BY appointment_date DESC, appointment_id DESC LIMIT 200",
    $customer_id
) );

$appointment_types    = $appointment_manager->get_appointment_types();
$appointment_statuses = $appointment_manager->get_appointment_statuses();

$status_colors = array(
    'scheduled'   => 'primary',
    'confirmed'   => 'info',
    'in_progress' => 'warning',
    'completed'   => 'success',
    'cancelled'   => 'danger',
    'no_show'     => 'dark',
    'rescheduled' => 'secondary',
);

$time_format = get_option( 'time_format' );
$format_time_range = function ( $range ) use ( $time_format ) {
    $range = trim( (string) $range );
    if ( '' === $range ) {
        return '';
    }
    $parts = preg_split( '/\s*-\s*/', $range );
    $out   = array();
    foreach ( (array) $parts as $part ) {
        $part = trim( $part );
        if ( '' === $part ) {
            continue;
        }
        $timestamp = strtotime( $part );
        $out[]     = ( false !== $timestamp ) ? date_i18n( $time_format, $timestamp ) : $part;
    }
    return implode( ' - ', $out );
};

$today     = current_time( 'Y-m-d' );
$total     = count( $appointments );
$upcoming  = 0;
$completed = 0;

foreach ( $appointments as $appointment ) {
    if ( in_array( $appointment->status, array( 'scheduled', 'confirmed', 'in_progress' ), true ) && $appointment->appointment_date >= $today ) {
        $upcoming++;
    }
    if ( 'completed' === $appointment->status ) {
        $completed++;
    }
}
?>
<main class="dashboard-content container-fluid py-4">

    <div class="row g-3 mb-4">
        <div class="col">
            <div class="card stats-card bg-primary text-white border-0">
                <div class="card-body text-center p-3">
                    <i class="bi bi-calendar-check fs-2 opacity-75"></i>
                    <h6 class="card-title mb-1 mt-2 text-white-50"><?php esc_html_e( 'Total', 'computer-repair-shop' ); ?></h6>
                    <h3 class="mb-0"><?php echo esc_html( $total ); ?></h3>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card stats-card bg-success text-white border-0">
                <div class="card-body text-center p-3">
                    <i class="bi bi-clock-history fs-2 opacity-75"></i>
                    <h6 class="card-title mb-1 mt-2 text-white-50"><?php esc_html_e( 'Upcoming', 'computer-repair-shop' ); ?></h6>
                    <h3 class="mb-0"><?php echo esc_html( $upcoming ); ?></h3>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card stats-card bg-info text-white border-0">
                <div class="card-body text-center p-3">
                    <i class="bi bi-check2-circle fs-2 opacity-75"></i>
                    <h6 class="card-title mb-1 mt-2 text-white-50"><?php esc_html_e( 'Completed', 'computer-repair-shop' ); ?></h6>
                    <h3 class="mb-0"><?php echo esc_html( $completed ); ?></h3>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-end mb-3">
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#wcrbRequestAppointmentModal">
            <i class="bi bi-calendar-plus me-1"></i><?php esc_html_e( 'Request Appointment', 'computer-repair-shop' ); ?>
        </button>
    </div>

    <div class="card">
        <div class="card-body">
            <?php if ( empty( $appointments ) ) : ?>
                <div class="text-center text-muted py-5">
                    <i class="bi bi-calendar-x display-4"></i>
                    <p class="mt-3 mb-0"><?php esc_html_e( 'You have no appointments yet. Use the button above to request one.', 'computer-repair-shop' ); ?></p>
                </div>
            <?php else : ?>
                <div class="table-responsive">
                    <table class="table table-hover table-striped align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th><?php esc_html_e( 'Appointment #', 'computer-repair-shop' ); ?></th>
                                <th><?php esc_html_e( 'Date', 'computer-repair-shop' ); ?></th>
                                <th><?php esc_html_e( 'Time', 'computer-repair-shop' ); ?></th>
                                <th><?php esc_html_e( 'Type', 'computer-repair-shop' ); ?></th>
                                <th><?php esc_html_e( 'Status', 'computer-repair-shop' ); ?></th>
                                <th><?php esc_html_e( 'Notes', 'computer-repair-shop' ); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ( $appointments as $appointment ) : ?>
                                <?php
                                $type_label   = isset( $appointment_types[ $appointment->appointment_type ] ) ? $appointment_types[ $appointment->appointment_type ] : $appointment->appointment_type;
                                $status_label = isset( $appointment_statuses[ $appointment->status ] ) ? $appointment_statuses[ $appointment->status ] : $appointment->status;
                                $status_color = isset( $status_colors[ $appointment->status ] ) ? $status_colors[ $appointment->status ] : 'secondary';
                                ?>
                                <tr>
                                    <td><strong><?php echo esc_html( $appointment->appointment_number ); ?></strong></td>
                                    <td><?php echo esc_html( $appointment->appointment_date ? date_i18n( get_option( 'date_format' ), strtotime( $appointment->appointment_date ) ) : '—' ); ?></td>
                                    <td><?php echo esc_html( $format_time_range( $appointment->appointment_time ) ); ?></td>
                                    <td><?php echo esc_html( $type_label ); ?></td>
                                    <td><span class="badge bg-<?php echo esc_attr( $status_color ); ?>"><?php echo esc_html( $status_label ); ?></span></td>
                                    <td><?php echo ( ! empty( $appointment->notes ) ) ? esc_html( wp_trim_words( $appointment->notes, 15 ) ) : '<span class="text-muted">&mdash;</span>'; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<!-- Request Appointment Modal -->
<div class="modal fade" id="wcrbRequestAppointmentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <form id="wcrbRequestAppointmentForm">
                <div class="modal-header">
                    <h5 class="modal-title"><?php esc_html_e( 'Request Appointment', 'computer-repair-shop' ); ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php esc_attr_e( 'Close', 'computer-repair-shop' ); ?>"></button>
                </div>
                <div class="modal-body">
                    <div class="wcrb-req-msg"></div>

                    <input type="hidden" name="action" value="wcrb_customer_request_appointment">
                    <input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'wcrb_customer_appointment_nonce' ) ); ?>">

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="wcrbReqType" class="form-label"><?php esc_html_e( 'Appointment Type', 'computer-repair-shop' ); ?> *</label>
                            <select class="form-select" id="wcrbReqType" name="appointment_type" required>
                                <option value=""><?php esc_html_e( 'Select Type', 'computer-repair-shop' ); ?></option>
                                <?php foreach ( $appointment_types as $type_key => $type_label ) : ?>
                                    <option value="<?php echo esc_attr( $type_key ); ?>"><?php echo esc_html( $type_label ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="wcrbReqDate" class="form-label"><?php esc_html_e( 'Preferred Date', 'computer-repair-shop' ); ?> *</label>
                            <input type="date" class="form-control" id="wcrbReqDate" name="appointment_date" min="<?php echo esc_attr( $appointment_manager->current_date( 'Y-m-d' ) ); ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label for="wcrbReqTime" class="form-label"><?php esc_html_e( 'Preferred Time', 'computer-repair-shop' ); ?> *</label>
                            <select class="form-select" id="wcrbReqTime" name="appointment_time" required disabled>
                                <option value=""><?php esc_html_e( 'Choose a date first', 'computer-repair-shop' ); ?></option>
                            </select>
                        </div>

                        <div class="col-12" id="wcrbReqLocationWrap" style="display:none;">
                            <label for="wcrbReqLocation" class="form-label"><?php esc_html_e( 'Location / Address details', 'computer-repair-shop' ); ?></label>
                            <textarea class="form-control" id="wcrbReqLocation" name="location_details" rows="2" placeholder="<?php esc_attr_e( 'Address and any access instructions…', 'computer-repair-shop' ); ?>"></textarea>
                        </div>

                        <div class="col-12">
                            <label for="wcrbReqNotes" class="form-label"><?php esc_html_e( 'Notes', 'computer-repair-shop' ); ?></label>
                            <textarea class="form-control" id="wcrbReqNotes" name="notes" rows="3" placeholder="<?php esc_attr_e( 'Tell us what you need help with…', 'computer-repair-shop' ); ?>"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php esc_html_e( 'Close', 'computer-repair-shop' ); ?></button>
                    <button type="submit" class="btn btn-primary"><?php esc_html_e( 'Submit Request', 'computer-repair-shop' ); ?></button>
                </div>
            </form>
        </div>
    </div>
</div>
