<?php
/**
 * My Account — Customer upcoming services (self-scoped).
 *
 * Lists this customer's devices that have a next service date, using the
 * configured device labels and the WordPress date format.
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

$customer_id = get_current_user_id();
$date_format = get_option( 'date_format' );

$jobs_manager = class_exists( 'WCRB_JOBS_MANAGER' ) ? WCRB_JOBS_MANAGER::getInstance() : null;

$jobs = get_posts( array(
    'post_type'      => 'rep_jobs',
    'post_status'    => 'any',
    'posts_per_page' => -1,
    'meta_key'       => '_customer',
    'meta_value'     => $customer_id,
    'orderby'        => 'date',
    'order'          => 'DESC',
) );

$today       = current_time( 'Y-m-d' );
$next_label  = function_exists( 'wcrb_get_label' ) ? wcrb_get_label( 'nextservice_date', 'first' ) : esc_html__( 'Next service date', 'computer-repair-shop' );
$deliv_label = function_exists( 'wcrb_get_label' ) ? wcrb_get_label( 'delivery_date', 'first' ) : esc_html__( 'Delivery date', 'computer-repair-shop' );

$rows        = array();
$upcoming    = 0;
$due_soon    = 0;
$overdue     = 0;

foreach ( $jobs as $job ) {
    $job_id       = $job->ID;
    $next_service = get_post_meta( $job_id, '_next_service_date', true );

    if ( empty( $next_service ) ) {
        continue;
    }

    $delivery      = get_post_meta( $job_id, '_delivery_date', true );
    $timestamp     = strtotime( $next_service );
    $days          = ( false !== $timestamp ) ? (int) round( ( $timestamp - strtotime( $today ) ) / DAY_IN_SECONDS ) : null;
    $job_number    = $job_id;
    if ( $jobs_manager ) {
        $job_data = $jobs_manager->get_job_display_data( $job_id );
        if ( ! empty( $job_data['formatted_job_number'] ) ) {
            $job_number = $job_data['formatted_job_number'];
        }
    }

    if ( null !== $days ) {
        if ( $days < 0 ) {
            $overdue++;
        } elseif ( $days <= 30 ) {
            $due_soon++;
        }
        if ( $days >= 0 ) {
            $upcoming++;
        }
    }

    $devices = get_post_meta( $job_id, '_wc_device_data', true );
    $device_labels = array();
    if ( ! empty( $devices ) && is_array( $devices ) ) {
        foreach ( $devices as $device_data ) {
            $device_post_id = isset( $device_data['device_post_id'] ) ? $device_data['device_post_id'] : 0;
            $device_id      = isset( $device_data['device_id'] ) ? $device_data['device_id'] : '';
            $label          = function_exists( 'return_device_label' ) ? return_device_label( $device_post_id ) : get_the_title( $device_post_id );
            if ( '' === $label ) {
                $label = esc_html__( 'Device', 'computer-repair-shop' );
            }
            if ( ! empty( $device_id ) ) {
                $label .= ' (' . $device_id . ')';
            }
            $device_labels[] = $label;
        }
    }

    $rows[] = array(
        'job_number'    => $job_number,
        'devices'       => $device_labels,
        'delivery'      => $delivery,
        'next_service'  => $next_service,
        'days'          => $days,
    );
}

// Sort by soonest next service date (overdue first).
usort( $rows, function ( $a, $b ) {
    return strtotime( $a['next_service'] ) <=> strtotime( $b['next_service'] );
} );
?>
<main class="dashboard-content container-fluid py-4">

    <div class="row g-3 mb-4">
        <div class="col">
            <div class="card stats-card bg-primary text-white border-0">
                <div class="card-body text-center p-3">
                    <i class="bi bi-calendar2-week fs-2 opacity-75"></i>
                    <h6 class="card-title mb-1 mt-2 text-white-50"><?php esc_html_e( 'Upcoming', 'computer-repair-shop' ); ?></h6>
                    <h3 class="mb-0"><?php echo esc_html( $upcoming ); ?></h3>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card stats-card bg-warning text-dark border-0">
                <div class="card-body text-center p-3">
                    <i class="bi bi-hourglass-split fs-2 opacity-75"></i>
                    <h6 class="card-title mb-1 mt-2"><?php esc_html_e( 'Due within 30 days', 'computer-repair-shop' ); ?></h6>
                    <h3 class="mb-0"><?php echo esc_html( $due_soon ); ?></h3>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card stats-card bg-danger text-white border-0">
                <div class="card-body text-center p-3">
                    <i class="bi bi-exclamation-triangle fs-2 opacity-75"></i>
                    <h6 class="card-title mb-1 mt-2 text-white-50"><?php esc_html_e( 'Overdue', 'computer-repair-shop' ); ?></h6>
                    <h3 class="mb-0"><?php echo esc_html( $overdue ); ?></h3>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <?php if ( empty( $rows ) ) : ?>
                <div class="text-center text-muted py-5">
                    <i class="bi bi-calendar-x display-4"></i>
                    <p class="mt-3 mb-0"><?php echo esc_html( sprintf( /* translators: %s: next service date label from Settings (lowercase) */ __( 'No upcoming %s found for your devices.', 'computer-repair-shop' ), strtolower( $next_label ) ) ); ?></p>
                </div>
            <?php else : ?>
                <div class="table-responsive">
                    <table class="table table-hover table-striped align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th><?php esc_html_e( 'Job #', 'computer-repair-shop' ); ?></th>
                                <th><?php echo esc_html( get_option( 'wc_device_label_plural' ) ? get_option( 'wc_device_label_plural' ) : __( 'Devices', 'computer-repair-shop' ) ); ?></th>
                                <th><?php echo esc_html( $deliv_label ); ?></th>
                                <th><?php echo esc_html( $next_label ); ?></th>
                                <th><?php esc_html_e( 'Status', 'computer-repair-shop' ); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ( $rows as $row ) : ?>
                                <?php
                                $row_class = '';
                                if ( null !== $row['days'] ) {
                                    if ( $row['days'] < 0 ) {
                                        $row_class = 'table-danger';
                                    } elseif ( $row['days'] <= 15 ) {
                                        $row_class = 'table-warning fw-semibold';
                                    }
                                }

                                if ( null === $row['days'] ) {
                                    $status_badge = '<span class="badge bg-secondary">' . esc_html__( 'Scheduled', 'computer-repair-shop' ) . '</span>';
                                } elseif ( $row['days'] < 0 ) {
                                    /* translators: %d: number of days overdue */
                                    $status_badge = '<span class="badge bg-danger">' . esc_html( sprintf( __( '%d days overdue', 'computer-repair-shop' ), abs( $row['days'] ) ) ) . '</span>';
                                } elseif ( 0 === $row['days'] ) {
                                    $status_badge = '<span class="badge bg-warning text-dark">' . esc_html__( 'Due today', 'computer-repair-shop' ) . '</span>';
                                } else {
                                    /* translators: %d: number of days remaining */
                                    $status_badge = '<span class="badge bg-success">' . esc_html( sprintf( _n( 'in %d day', 'in %d days', $row['days'], 'computer-repair-shop' ), $row['days'] ) ) . '</span>';
                                }

                                $devices_html = ! empty( $row['devices'] ) ? esc_html( implode( ', ', $row['devices'] ) ) : '<span class="text-muted">&mdash;</span>';
                                $delivery_html = ! empty( $row['delivery'] ) ? esc_html( date_i18n( $date_format, strtotime( $row['delivery'] ) ) ) : '<span class="text-muted">&mdash;</span>';
                                ?>
                                <tr class="<?php echo esc_attr( $row_class ); ?>">
                                    <td><strong><?php echo esc_html( $row['job_number'] ); ?></strong></td>
                                    <td><?php echo $devices_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?></td>
                                    <td><?php echo $delivery_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?></td>
                                    <td><strong><?php echo esc_html( date_i18n( $date_format, strtotime( $row['next_service'] ) ) ); ?></strong></td>
                                    <td><?php echo $status_badge; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped strings. ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>
