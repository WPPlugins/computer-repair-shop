<?php
    defined( 'ABSPATH' ) || exit;
    // Optional: get current user and role

    if ( $role != 'store_manager' && $role != 'administrator' && $role != 'technician' ) {
        echo esc_html__( "You do not have sufficient permissions to access this page.", "computer-repair-shop" );
        exit;
    }

    $appointment_manager = WC_CR_APPOINTMENTS_MANAGEMENT();
    $jobs_manager        = WCRB_JOBS_MANAGER::getInstance();

    // Get filters
    $search             = isset($_GET['search']) ? sanitize_text_field($_GET['search']) : '';
    $appointment_type   = isset($_GET['appointment_type']) ? sanitize_text_field($_GET['appointment_type']) : '';
    $status             = isset($_GET['status']) ? sanitize_text_field($_GET['status']) : '';
    $technician_id      = isset($_GET['technician_id']) ? intval($_GET['technician_id']) : '';
    $customer_id        = isset($_GET['job_customer']) ? intval($_GET['job_customer']) : '';
    $start_date         = isset($_GET['start_date']) ? sanitize_text_field($_GET['start_date']) : '';
    $end_date           = isset($_GET['end_date']) ? sanitize_text_field($_GET['end_date']) : '';
    $job_id             = isset($_GET['job_id']) ? intval($_GET['job_id']) : '';
    $page               = isset($_GET['appointments_page']) ? max(1, intval($_GET['appointments_page'])) : 1;
    $limit              = 20;
    $offset             = ($page - 1) * $limit;

    // Get appointments
    $args = array(
        'search'           => $search,
        'appointment_type' => $appointment_type,
        'status'           => $status,
        'technician_id'    => $technician_id,
        'customer_id'      => $customer_id,
        'start_date'       => $start_date,
        'end_date'         => $end_date,
        'job_id'           => $job_id,
        'limit'            => $limit,
        'offset'           => $offset,
        'orderby'          => 'appointment_datetime',
        'order'            => 'DESC'
    );

    $appointments_data  = $appointment_manager->get_appointments( $args );
    $appointments       = $appointments_data['appointments'];
    $total_appointments = $appointments_data['total'];
    $total_pages        = ceil($total_appointments / $limit);

    // Get statistics
    $stats = $appointment_manager->get_statistics( 'month' );

    // Get dropdown options
    $appointment_types    = $appointment_manager->get_appointment_types();
    $appointment_statuses = $appointment_manager->get_appointment_statuses();

    //Get recent jobs for dropdown
    global $wpdb;
    $computer_repair_items = $wpdb->prefix . 'wc_cr_order_items';
    $recent_jobs = $wpdb->get_results(
        "SELECT p.ID, p.post_title, p.post_date 
        FROM {$wpdb->prefix}posts p
        WHERE p.post_type = 'rep_jobs'
        AND p.post_status != 'trash'
        ORDER BY p.post_date DESC
        LIMIT 100"
    );

    $allowedHTML = wc_return_allowed_tags();
?>
<style type="text/css">
    /* Appointment Details Enhanced Styles */
    .appointment-details-enhanced.compact {
        font-size: 0.875rem;
    }
    .appointment-details-enhanced .info-card {
        background: #f8f9fa;
        border-radius: 8px;
        padding: 12px;
        height: 100%;
        border-left: 4px solid transparent;
        transition: all 0.2s ease;
    }
    .appointment-details-enhanced .info-card:hover {
        background: #fff;
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    }
    .appointment-details-enhanced .info-label {
        font-size: 0.75rem;
        color: #6c757d;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 4px;
        font-weight: 600;
    }
    .appointment-details-enhanced .info-value {
        font-size: 0.9375rem;
        color: #212529;
        font-weight: 500;
        line-height: 1.4;
    }
    .appointment-details-enhanced .info-value a {
        color: #0d6efd;
        text-decoration: none;
    }
    .appointment-details-enhanced .info-value a:hover {
        text-decoration: underline;
    }
    /* Badge Styles */
    .appointment-details-enhanced .type-badge,
    .appointment-details-enhanced .status-badge {
        display: inline-block;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: white;
        line-height: 1;
    }
    .appointment-details-enhanced .status-badge.badge-secondary { background-color: #6c757d; }
    .appointment-details-enhanced .status-badge.badge-primary { background-color: #0d6efd; }
    .appointment-details-enhanced .status-badge.badge-info { background-color: #0dcaf0; }
    .appointment-details-enhanced .status-badge.badge-success { background-color: #198754; }
    .appointment-details-enhanced .status-badge.badge-danger { background-color: #dc3545; }
    .appointment-details-enhanced .status-badge.badge-warning { background-color: #ffc107; color: #000; }
    /* Text areas with special formatting */
    .appointment-details-enhanced .location-text,
    .appointment-details-enhanced .notes-text {
        white-space: pre-wrap;
        word-wrap: break-word;
        background: #fff;
        padding: 8px;
        border-radius: 4px;
        border: 1px solid #dee2e6;
        margin-top: 4px;
        max-height: 120px;
        overflow-y: auto;
        font-size: 0.875rem;
    }
    /* Print Styles */
    @media print {
        .modal-header,
        .modal-footer {
            display: none !important;
        }
        
        .modal-body {
            padding: 20px;
        }
        
        .appointment-details-enhanced .info-card {
            border: 1px solid #dee2e6 !important;
            box-shadow: none !important;
        }
        
        .appointment-details-enhanced .info-value a {
            color: #000 !important;
            text-decoration: none !important;
        }
    }
</style>

<!-- Appointments Content -->
<main class="dashboard-content container-fluid py-4">
    <!-- Stats Overview -->
    <div class="row g-3 mb-4">
        <div class="col">
            <div class="card stats-card bg-primary text-white">
                <div class="card-body text-center p-3">
                    <div class="mb-2">
                        <i class="bi bi-calendar-check fs-1 opacity-75"></i>
                    </div>
                    <h6 class="card-title mb-1 text-white-50"><?php esc_html_e('Total Appointments', 'computer-repair-shop'); ?></h6>
                    <h3 class="mb-0"><?php echo esc_html($stats['totals']->total_count ?? 0); ?></h3>
                    <small class="d-block mt-1 opacity-75"><?php echo esc_html( sprintf( /* translators: %d: number of completed appointments */ __( '%d Completed', 'computer-repair-shop' ), $stats['totals']->completed_count ?? 0 ) ); ?></small>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card stats-card bg-success text-white">
                <div class="card-body text-center p-3">
                    <div class="mb-2">
                        <i class="bi bi-check-circle fs-1 opacity-75"></i>
                    </div>
                    <h6 class="card-title mb-1 text-white-50"><?php esc_html_e('Scheduled', 'computer-repair-shop'); ?></h6>
                    <h3 class="mb-0">
                        <?php 
                        $scheduled_count = 0;
                        if (isset($stats['statuses'])) {
                            foreach ($stats['statuses'] as $status_item) {
                                if (in_array($status_item->status, ['scheduled', 'confirmed'])) {
                                    $scheduled_count += $status_item->count;
                                }
                            }
                        }
                        echo esc_html($scheduled_count);
                        ?>
                    </h3>
                    <small class="d-block mt-1 opacity-75"><?php esc_html_e('Upcoming', 'computer-repair-shop'); ?></small>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card stats-card bg-info text-white">
                <div class="card-body text-center p-3">
                    <div class="mb-2">
                        <i class="bi bi-clock-history fs-1 opacity-75"></i>
                    </div>
                    <h6 class="card-title mb-1 text-white-50"><?php esc_html_e('In Progress', 'computer-repair-shop'); ?></h6>
                    <h3 class="mb-0">
                        <?php 
                        $in_progress_count = 0;
                        if (isset($stats['statuses'])) {
                            foreach ($stats['statuses'] as $status_item) {
                                if ($status_item->status == 'in_progress') {
                                    $in_progress_count = $status_item->count;
                                    break;
                                }
                            }
                        }
                        echo esc_html($in_progress_count);
                        ?>
                    </h3>
                    <small class="d-block mt-1 opacity-75"><?php esc_html_e('Active Now', 'computer-repair-shop'); ?></small>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card stats-card bg-warning text-white">
                <div class="card-body text-center p-3">
                    <div class="mb-2">
                        <i class="bi bi-x-circle fs-1 opacity-75"></i>
                    </div>
                    <h6 class="card-title mb-1 text-white-50"><?php esc_html_e('Cancelled', 'computer-repair-shop'); ?></h6>
                    <h3 class="mb-0"><?php echo esc_html($stats['totals']->cancelled_count ?? 0); ?></h3>
                    <small class="d-block mt-1 opacity-75"><?php esc_html_e('Cancelled/No Show', 'computer-repair-shop'); ?></small>
                </div>
            </div>
        </div>
    </div>

    <!-- Search and Filters -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="get" action="">
                <input type="hidden" name="screen" value="appointments" />
                <div class="row g-3">
                    <div class="col-md-3">
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0">
                                <i class="bi bi-search text-muted"></i>
                            </span>
                            <input type="text" class="form-control border-start-0" 
                                   name="search" value="<?php echo esc_attr($search); ?>" 
                                   placeholder="<?php esc_attr_e('Search appointments...', 'computer-repair-shop'); ?>">
                        </div>
                    </div>
                    <div class="col">
                        <select name="appointment_type" class="form-select">
                            <option value=""><?php esc_html_e('All Types', 'computer-repair-shop'); ?></option>
                            <?php foreach ($appointment_types as $key => $label): ?>
                                <option value="<?php echo esc_attr($key); ?>"
                                    <?php selected($appointment_type, $key); ?>>
                                    <?php echo esc_html($label); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col">
                        <select name="status" class="form-select">
                            <option value=""><?php esc_html_e('All Status', 'computer-repair-shop'); ?></option>
                            <?php foreach ($appointment_statuses as $key => $label): ?>
                                <option value="<?php echo esc_attr($key); ?>"
                                    <?php selected($status, $key); ?>>
                                    <?php echo esc_html($label); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col">
                        <input type="date" class="form-control" name="start_date" 
                               value="<?php echo esc_attr($start_date); ?>"
                               placeholder="<?php esc_attr_e('From Date', 'computer-repair-shop'); ?>">
                    </div>
                    <div class="col">
                        <input type="date" class="form-control" name="end_date" 
                               value="<?php echo esc_attr($end_date); ?>"
                               placeholder="<?php esc_attr_e('To Date', 'computer-repair-shop'); ?>">
                    </div>
                    <div class="col-md-2 d-flex justify-content-end">
                        <div class="d-flex gap-2">
                            <a href="<?php echo esc_url(remove_query_arg(array('search', 'appointment_type', 'status', 'technician_id', 'customer_id', 'job_id', 'start_date', 'end_date', 'appointments_page'))); ?>" 
                               class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-clockwise"></i>
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-funnel"></i> <?php esc_html_e('Filter', 'computer-repair-shop'); ?>
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Advanced Filters Row -->
                <div class="row g-3 mt-3">
                    <?php if ( $role == 'administrator' || $role == 'store_manager' || $role == 'technician' ) : ?>
                    <div class="col-md-4">
                        <?php
                            //By Customer
                            $current_job_customer = '';
                            if( isset( $_GET['job_customer'] ) ) {
                                $current_job_customer = sanitize_text_field( $_GET['job_customer'] );
                            } 
                            
                            $optionsGenerated = wcrb_return_customer_select_options( $current_job_customer, 'job_customer', 'updatenone' );
                            echo wp_kses( $optionsGenerated, $allowedHTML );
                        ?>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ( $role == 'administrator' || $role == 'store_manager' ) : ?>
                    <div class="col-md-4">
                        <?php
                            //By Technician
                            $current_job_technician = '';
                            if( isset( $_GET['technician_id'] ) ) {
                                $current_job_technician = sanitize_text_field( $_GET['technician_id'] ); // Check if option has been selected
                            } 

                            $tech_options = wcrb_dropdown_users_multiple_roles( array(
                                                                    'show_option_all' => esc_html__('Technician (All)', 'computer-repair-shop'),
                                                                    'name' => 'technician_id',
                                                                    'role__in' => array( 'technician', 'store_manager', 'administrator' ),
                                                                    'selected' => $current_job_technician,
                                                                    'show_roles' => false,
                                                                    'class' => 'form-select selecte2loader'
                                                                    ) 
                                                                );
                            echo wp_kses( $tech_options, $allowedHTML );
                        ?>
                    </div>
                    <?php endif; ?>
                    <div class="col-md-4">
                        <select name="job_id" class="form-select">
                            <option value=""><?php esc_html_e('All Jobs', 'computer-repair-shop'); ?></option>
                            <?php foreach ($recent_jobs as $job): 
                                $job_data = $jobs_manager->get_job_display_data($job->ID);
                                $job_number = !empty($job_data['formatted_job_number']) ? $job_data['formatted_job_number'] : '#' . $job->ID;
                            ?>
                                <option value="<?php echo esc_attr($job->ID); ?>"
                                    <?php selected($job_id, $job->ID); ?>>
                                    <?php 
                                        $_customer = get_post_meta( $job->ID, '_customer', true );
                                        $customerName = get_user_by( 'id', $_customer );
                                        $firstName = $customerName ? $customerName->first_name : '';
                                        $lastName  = $customerName ? $customerName->last_name : '';
                                        $fullName = trim( $firstName . ' ' . $lastName );
                                        echo esc_html($job_number . ' - ' . wp_trim_words($job->post_title, 3) . ' | ' . $fullName ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Appointments Table -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">
                <i class="bi bi-calendar-check me-2"></i>
                <?php esc_html_e('All Appointments', 'computer-repair-shop'); ?>
            </h5>
            <div class="d-flex gap-2">
                <?php // Every "Add Appointment" trigger opens the same modal; its body shows the
                      // form when licensed and the Pro notice when not (see the modal below). ?>
                <?php
                // Licensed users open the modal; unlicensed users get the Pro notice
                // instead of a modal they cannot submit.
                if ( wc_rs_license_state() ) : ?>
                    <button type="button" class="btn btn-outline-primary btn-sm"
                            data-bs-toggle="modal" data-bs-target="#addAppointmentModal">
                        <i class="bi bi-plus-circle me-1"></i>
                        <?php esc_html_e('Add Appointment', 'computer-repair-shop'); ?>
                    </button>
                <?php else : ?>
                    <button type="button" class="btn btn-outline-primary btn-sm wcrb-add-appointment-locked"
                            data-wcrb-pro-message="<?php echo esc_attr__( 'Adding appointments to your calendar is a Pro feature. Please activate the plugin to add appointments.', 'computer-repair-shop' ); ?>">
                        <i class="bi bi-lock me-1"></i>
                        <?php esc_html_e('Add Appointment', 'computer-repair-shop'); ?>
                    </button>
                <?php endif; ?>

                <div class="dropdown">
                    <button class="btn btn-outline-secondary btn-sm dropdown-toggle" data-bs-toggle="dropdown">
                        <i class="bi bi-download me-1"></i> <?php esc_html_e('Export', 'computer-repair-shop'); ?>
                    </button>
                    <?php if ( wc_rs_license_state() ) { ?>
                        <ul class="dropdown-menu">
                            <li>
                                <a class="dropdown-item export-csv" href="#" data-type="appointments">
                                    <i class="bi bi-filetype-csv me-2"></i><?php esc_html_e('CSV', 'computer-repair-shop'); ?>
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item export-ics" href="#" data-type="appointments">
                                    <i class="bi bi-calendar-event me-2"></i><?php esc_html_e('Calendar (.ics)', 'computer-repair-shop'); ?>
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item export-pdf" href="#" data-type="appointments">
                                    <i class="bi bi-filetype-pdf me-2"></i><?php esc_html_e('PDF', 'computer-repair-shop'); ?>
                                </a>
                            </li>
                        </ul>
                    <?php } else { ?>
                        <ul class="dropdown-menu">
                            <li><span class="dropdown-item text-muted">
                                <i class="bi bi-lock me-2"></i><?php echo esc_html__( 'Pro Feature', 'computer-repair-shop' ); ?>
                            </span></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-success" href="https://www.repairbuddycrm.com/pricing/" target="_blank" data-bs-toggle="modal" data-bs-target="#upgradeModal">
                                <i class="bi bi-star me-2"></i><?php echo esc_html__( 'Upgrade Now', 'computer-repair-shop' ); ?>
                            </a></li>
                            <li><a class="dropdown-item text-info" href="https://www.repairbuddycrm.com/repairbuddy-features/" target="_blank">
                                <i class="bi bi-info-circle me-2"></i><?php echo esc_html__( 'View Features', 'computer-repair-shop' ); ?>
                            </a></li>
                        </ul>
                    <?php } ?>
                </div>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="wcrb-appt-table-wrap">
                <table class="table table-hover mb-0 table-striped wcrb-appt-table">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4"><?php esc_html_e('ID', 'computer-repair-shop'); ?></th>
                            <th><?php esc_html_e('Date & Time', 'computer-repair-shop'); ?></th>
                            <th><?php esc_html_e('Customer', 'computer-repair-shop'); ?></th>
                            <th><?php esc_html_e('Type', 'computer-repair-shop'); ?></th>
                            <th><?php esc_html_e('Job', 'computer-repair-shop'); ?></th>
                            <th><?php esc_html_e('Technician', 'computer-repair-shop'); ?></th>
                            <th><?php esc_html_e('Status', 'computer-repair-shop'); ?></th>
                            <th><?php esc_html_e('Duration', 'computer-repair-shop'); ?></th>
                            <th><?php esc_html_e('Created By', 'computer-repair-shop'); ?></th>
                            <th class="text-end pe-4"><?php esc_html_e('Actions', 'computer-repair-shop'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($appointments)): ?>
                            <tr>
                                <td colspan="10" class="text-center py-4">
                                    <div class="text-muted">
                                        <i class="bi bi-calendar-x fs-1 opacity-50"></i>
                                        <p class="mt-2"><?php esc_html_e('No appointments found', 'computer-repair-shop'); ?></p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($appointments as $appointment): 
                                $appointment_colors = $appointment_manager->get_appointment_type_colors();
                                $status_class = array(
                                    'scheduled' => 'secondary',
                                    'confirmed' => 'primary',
                                    'in_progress' => 'info',
                                    'completed' => 'success',
                                    'cancelled' => 'danger',
                                    'no_show' => 'warning',
                                    'rescheduled' => 'warning'
                                );
                            ?>
                                <tr>
                                    <td class="ps-4">
                                        <strong>#<?php echo esc_html($appointment->appointment_number); ?></strong>
                                    </td>
                                    <td>
                                        <div class="fw-bold"><?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $appointment->appointment_date ) ) ); ?></div>
                                        <div class="text-muted small"><?php echo esc_html($appointment->appointment_time); ?></div>
                                    </td>
                                    <td>
                                        <div class="fw-bold"><?php echo esc_html($appointment->customer_name); ?></div>
                                        <div class="text-muted small"><?php echo esc_html($appointment->customer_email); ?></div>
                                    </td>
                                    <td>
                                        <span class="badge" style="background-color: <?php echo esc_attr($appointment_colors[$appointment->appointment_type] ?? '#6c757d'); ?>">
                                            <?php echo esc_html($appointment_types[$appointment->appointment_type] ?? $appointment->appointment_type); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php
                                        if ( $appointment->job_id ) {
                                            $job_data    = $jobs_manager->get_job_display_data( $appointment->job_id );
                                            $job_number  = ! empty( $job_data['formatted_job_number'] ) ? $job_data['formatted_job_number'] : $appointment->job_id;
                                            $job_post    = get_post( $appointment->job_id );
                                            $job_is_est  = ( $job_post && 'rep_estimates' === $job_post->post_type );

                                            // Estimates and jobs live on different My Account screens.
                                            $job_screen  = $job_is_est ? 'edit-estimate' : 'edit-job';
                                            $job_link    = add_query_arg(
                                                array(
                                                    'screen'  => $job_screen,
                                                    'job_id'  => $appointment->job_id,
                                                    'wcrb_tab' => 'details',
                                                ),
                                                get_permalink()
                                            );
                                        ?>
                                            <a href="<?php echo esc_url( $job_link ); ?>" class="text-decoration-none">
                                                <?php echo esc_html( $job_number ); ?>
                                            </a>
                                            <div class="text-muted small"><?php echo esc_html( wp_trim_words( $appointment->job_title, 3 ) ); ?></div>
                                        <?php } else { ?>
                                            <span class="text-muted"><?php esc_html_e( 'No Job', 'computer-repair-shop' ); ?></span>
                                        <?php } ?>
                                    </td>
                                    <td>
                                        <?php if ($appointment->technician_name): ?>
                                            <span class="fw-bold"><?php echo esc_html($appointment->technician_name); ?></span>
                                        <?php else: ?>
                                            <span class="text-muted"><?php esc_html_e('Unassigned', 'computer-repair-shop'); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="wcrb-appt-status-cell">
                                        <span class="badge bg-<?php echo esc_attr( $status_class[$appointment->status] ?? 'secondary' ); ?> wcrb-appt-status-badge">
                                            <?php echo esc_html($appointment_statuses[$appointment->status] ?? $appointment->status); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php echo esc_html($appointment->duration_minutes); ?> min
                                    </td>
                                    <td>
                                        <?php echo esc_html($appointment->created_by_name); ?>
                                        <div class="text-muted small">
                                            <?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $appointment->created_at ) ) ); ?>
                                        </div>
                                    </td>
                                    <td class="text-end pe-4">
                                        <?php
                                        // Shared across the appointments screen, the job / estimate
                                        // editor and the customer CRM so the actions behave the same
                                        // everywhere and there is only one implementation to maintain.
                                        echo WCRB_APPOINTMENT_ACTIONS::getInstance()->get_actions_dropdown( $appointment ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped while building.
                                        ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <div class="card-footer">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="text-muted">
                        <?php echo esc_html( sprintf( /* translators: 1: index of the first appointment shown, 2: index of the last appointment shown, 3: total number of appointments */ __( 'Showing %1$d to %2$d of %3$d appointments', 'computer-repair-shop' ),
                            $offset + 1,
                            min( $offset + $limit, $total_appointments ),
                            $total_appointments
                        ) ); ?>
                    </div>
                    <ul class="pagination mb-0">
                        <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" 
                                   href="<?php echo esc_url(add_query_arg('appointments_page', $page - 1)); ?>">
                                    <i class="bi bi-chevron-left"></i>
                                </a>
                            </li>
                        <?php else: ?>
                            <li class="page-item disabled">
                                <a class="page-link" href="#">
                                    <i class="bi bi-chevron-left"></i>
                                </a>
                            </li>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <?php if ($i == 1 || $i == $total_pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                    <a class="page-link" 
                                       href="<?php echo esc_url( add_query_arg( 'appointments_page', $i ) ); ?>">
                                        <?php echo (int) $i; ?>
                                    </a>
                                </li>
                            <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
                                <li class="page-item disabled">
                                    <span class="page-link">...</span>
                                </li>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <?php if ($page < $total_pages): ?>
                            <li class="page-item">
                                <a class="page-link" 
                                   href="<?php echo esc_url(add_query_arg('appointments_page', $page + 1)); ?>">
                                    <i class="bi bi-chevron-right"></i>
                                </a>
                            </li>
                        <?php else: ?>
                            <li class="page-item disabled">
                                <a class="page-link" href="#">
                                    <i class="bi bi-chevron-right"></i>
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        <?php endif; ?>
    </div>
</main>

<!-- Add Appointment Modal -->
<div class="modal fade" id="addAppointmentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><?php esc_html_e('Add New Appointment', 'computer-repair-shop'); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
            <?php if ( ! wc_rs_license_state() ) : ?>
                <?php echo wp_kses_post( wcrb_pro_required_notice() ); ?>
            <?php endif; ?>
                <form id="addAppointmentForm" data-async method="post">
                    <input type="hidden" name="action" value="wcrb_add_appointment">
                    <input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'wcrb_appointment_nonce' ) ); ?>">
                    
                    <div class="row g-3">
                        <?php
                        /*
                         * Only administrators and store managers choose the customer.
                         * A technician books for themselves; the server ignores any
                         * customer_id it receives from them, so the field is hidden here.
                         */
                        if ( $role == 'administrator' || $role == 'store_manager' ) :
                        ?>
                        <!-- Customer Selection -->
                        <div class="col-md-6">
                            <label for="customer_id" class="form-label">
                                <?php esc_html_e('Customer *', 'computer-repair-shop'); ?>
                            </label>
                            <?php
                                $optionsGenerated = wcrb_return_customer_select_options( '', 'customer_id', 'updatenoneadd' );
                                echo wp_kses( $optionsGenerated, $allowedHTML );
                            ?>
                            <small class="text-muted"><?php esc_html_e('Or create new customer in Customers section', 'computer-repair-shop'); ?></small>
                        </div>
                        
                        <!-- Job Selection (Optional) -->
                        <div class="col-md-6">
                            <label for="job_select" class="form-label">
                                <?php esc_html_e('Job (Optional)', 'computer-repair-shop'); ?>
                            </label>
                            <select name="job_id" id="job_select" class="form-select" disabled>
                                <option value=""><?php esc_html_e('Select Customer first...', 'computer-repair-shop'); ?></option>
                            </select>
                            <small class="text-muted d-block mt-1" id="job_count_text"><?php esc_html_e('No customer selected', 'computer-repair-shop'); ?></small>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Technician first: available time slots depend on who is selected -->
                        <div class="col-md-6">
                            <label for="technician_idadd" class="form-label">
                                <?php esc_html_e('Technician (Optional)', 'computer-repair-shop'); ?>
                            </label>
                            <?php
                                $tech_options = wcrb_dropdown_users_multiple_roles( array(
                                                                        'show_option_all' => esc_html__('Select technician', 'computer-repair-shop'),
                                                                        'name' => 'technician_idadd',
                                                                        'role__in' => array( 'technician', 'store_manager', 'administrator' ),
                                                                        'selected' => '',
                                                                        'show_roles' => false,
                                                                        'class' => 'form-select selecte2loader'
                                                                        ) 
                                                                    );
                                echo wp_kses( $tech_options, $allowedHTML );
                            ?>
                            <small class="text-muted d-block mt-1"><?php esc_html_e('Choose a technician first so their available time slots load.', 'computer-repair-shop'); ?></small>
                        </div>

                        <!-- Date -->
                        <div class="col-md-6">
                            <label for="appointment_date" class="form-label">
                                <?php esc_html_e('Date *', 'computer-repair-shop'); ?>
                            </label>
                            <input type="date" class="form-control" id="appointment_date" 
                                   name="appointment_date" value="<?php echo esc_attr( $appointment_manager->current_date( 'Y-m-d' ) ); ?>" required>
                        </div>
                        
                        <div class="col-md-6">
                            <label for="appointment_time" class="form-label">
                                <?php esc_html_e('Time *', 'computer-repair-shop'); ?>
                            </label>
                            <select class="form-select" id="appointment_time" name="appointment_time" required>
                                <option value=""><?php esc_html_e('Select Time', 'computer-repair-shop'); ?></option>
                                <!-- Time slots will be populated via JavaScript -->
                            </select>
                        </div>
                        
                        <!-- Appointment Type -->
                        <div class="col-md-6">
                            <label for="appointment_type" class="form-label">
                                <?php esc_html_e('Appointment Type *', 'computer-repair-shop'); ?>
                            </label>
                            <select class="form-select" id="appointment_type" name="appointment_type" required>
                                <option value=""><?php esc_html_e('Select Type', 'computer-repair-shop'); ?></option>
                                <?php foreach ($appointment_types as $key => $label): ?>
                                    <option value="<?php echo esc_attr($key); ?>">
                                        <?php echo esc_html($label); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        
                        <!-- Duration -->
                        <div class="col-md-6">
                            <label for="duration_minutes" class="form-label">
                                <?php esc_html_e('Duration (minutes)', 'computer-repair-shop'); ?>
                            </label>
                            <input type="number" class="form-control" id="duration_minutes" 
                                   name="duration_minutes" value="<?php echo esc_attr($appointment_manager->get_time_slot_duration()); ?>" 
                                   min="15" max="240" step="15">
                        </div>
                        
                        <!-- Status -->
                        <div class="col-md-6">
                            <label for="status" class="form-label">
                                <?php esc_html_e('Status', 'computer-repair-shop'); ?>
                            </label>
                            <select class="form-select" id="status" name="status">
                                <?php foreach ($appointment_statuses as $key => $label): ?>
                                    <option value="<?php echo esc_attr($key); ?>" 
                                        <?php selected($key, 'scheduled'); ?>>
                                        <?php echo esc_html($label); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <!-- Location Details (for pickup/onsite) -->
                        <div class="col-12" id="location_details_section" style="display: none;">
                            <label for="location_details" class="form-label">
                                <?php esc_html_e('Location Details', 'computer-repair-shop'); ?>
                            </label>
                            <textarea class="form-control" id="location_details" name="location_details" 
                                      rows="3" placeholder="<?php esc_attr_e('Enter address and any specific location instructions...', 'computer-repair-shop'); ?>"></textarea>
                        </div>
                        
                        <!-- Notes -->
                        <div class="col-12">
                            <label for="notes" class="form-label">
                                <?php esc_html_e('Notes (Optional)', 'computer-repair-shop'); ?>
                            </label>
                            <textarea class="form-control" id="notes" name="notes" 
                                      rows="3" placeholder="<?php esc_attr_e('Any additional notes about this appointment...', 'computer-repair-shop'); ?>"></textarea>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <?php esc_html_e('Close', 'computer-repair-shop'); ?>
                </button>
                <?php if ( wc_rs_license_state() ) : ?>
                    <button type="button" class="btn btn-primary" id="submitAppointmentForm">
                        <?php esc_html_e('Add Appointment', 'computer-repair-shop'); ?>
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- View Details modal: shared component, used by every appointment list. -->
<?php
if ( class_exists( 'WCRB_APPOINTMENT_ACTIONS' ) ) {
    WCRB_APPOINTMENT_ACTIONS::getInstance()->render_view_modal();
}
?>

<!-- JavaScript for dynamic functionality -->
<script>
jQuery(document).ready(function($) {
    var ajax_url = '<?php echo esc_js( admin_url( 'admin-ajax.php' ) ); ?>';
    var appointment_nonce = '<?php echo esc_js( wp_create_nonce( 'wcrb_appointment_nonce' ) ); ?>';

    // Global Select2 initialization for modals.
    //
    // Initialising on shown.bs.modal alone left the technician dropdown 1px
    // wide on the first open: the modal is still mid-transition when Select2
    // measures its container, so it reads a width of 0 and falls back to its
    // 1px minimum. Closing and reopening worked only because the layout was
    // already settled by then.
    //
    // Fix: initialise, then re-apply the width once the browser has finished
    // painting the open modal. Select2 exposes no cheap "resize" method, so the
    // width is set via the container element directly.
    function wcrbInitModalSelect2($modal) {
        // Initialize Select2 for customer dropdowns with AJAX
        $modal.find('select.wcrb_select_customers').each(function() {
            if ($(this).hasClass('select2-hidden-accessible')) {
                $(this).select2('destroy');
            }
            $(this).select2({
                dropdownParent: $modal,
                ajax: {
                    url: ajax_url,
                    dataType: 'json',
                    delay: 250,
                    data: function(params) {
                        return {
                            q: params.term,
                            security: $('#wcrb_nonce_adrepairbuddy_field').val(),
                            action: 'wcrb_return_customer_data_select2'
                        }
                    },
                    processResults: function(data) {
                        var options = [];
                        if(data) {
                            $.each(data, function(index, text) {
                                options.push({ id: text[0], text: text[1] });
                            });
                        }
                        return {
                            results: options
                        };
                    },
                    cache: true
                },
                minimumInputLength: 3,
                width: '100%',
                placeholder: $(this).find('option[value=""]').text() || 'Select Customer...'
            });
        });

        // Initialize Select2 for technician dropdowns in modals
        $modal.find('select.selecte2loader, [name="job_id"]').each(function() {
            if ($(this).hasClass('select2-hidden-accessible')) {
                $(this).select2('destroy');
            }
            $(this).select2({
                dropdownParent: $modal,
                width: '100%',
                placeholder: $(this).find('option[value=""]').text() || 'Select...'
            });
        });

        // Re-apply the width after the open animation has settled. Runs twice
        // (next frame + after the transition) so a slow device still ends up
        // with the correct width.
        var fixWidths = function() {
            $modal.find('select.selecte2loader, select.wcrb_select_customers, [name="job_id"]').each(function() {
                var $container = $(this).next('span.select2-container');

                if ($container.length) {
                    $container.css('width', '100%');
                }
            });
        };

        window.requestAnimationFrame(function() {
            fixWidths();
            window.setTimeout(fixWidths, 350);
        });
    }

    $(document).on('shown.bs.modal', function(e) {
        wcrbInitModalSelect2($(e.target));
    });

    // Belt and braces: if the modal opens without Select2 having been
    // initialised (e.g. shown.bs.modal was missed), fix it on the first click.
    $(document).on('click', '#addAppointmentModal .select2-container', function() {
        var $modal = $('#addAppointmentModal');
        var $select = $modal.find('select.selecte2loader');

        if ($select.length && ! $select.hasClass('select2-hidden-accessible')) {
            wcrbInitModalSelect2($modal);
        }
    });

    // Clean up Select2 when modal closes
    $(document).on('hide.bs.modal', function(e) {
        var $modal = $(e.target);
        
        // Destroy Select2 instances to prevent memory leaks
        $modal.find('select.selecte2loader').each(function() {
            if ($(this).hasClass('select2-hidden-accessible')) {
                $(this).select2('destroy');
            }
        });
    });


    // Function to load time slots
    function loadTimeSlots(date, technicianId, timeSelect) {
        if (date) {
            $.ajax({
                url: ajax_url,
                type: 'POST',
                data: {
                    action: 'wcrb_get_available_time_slots',
                    nonce: appointment_nonce,
                    date: date,
                    technician_id: technicianId
                },
                success: function(response) {
                    timeSelect.empty().append('<option value="">Select Time</option>');
                    
                    if (response.success) {
                        if (response.data && response.data.time_slots && response.data.time_slots.length > 0) {
                            $.each(response.data.time_slots, function(index, slot) {
                                timeSelect.append('<option value="' + slot.display + '">' + slot.display + '</option>');
                            });
                        } else {
                            var message = response.data && response.data.message ? response.data.message : 'No time slots available';
                            timeSelect.append('<option value="">' + message + '</option>');
                            showAlert(message, 'info');
                        }
                    } else {
                        var errorMsg = response.data && response.data.message ? response.data.message : 'Error loading time slots';
                        timeSelect.append('<option value="">' + errorMsg + '</option>');
                        showAlert(errorMsg, 'error');
                    }
                },
                error: function(xhr, status, error) {
                    var errorMsg = 'Error connecting to server: ' + error;
                    timeSelect.empty().append('<option value="">' + errorMsg + '</option>');
                    showAlert(errorMsg, 'error');
                    console.error('AJAX Error:', xhr.responseText);
                }
            });
        }
    }

    // Function to load jobs for selected customer
function loadCustomerJobs(customerId, jobSelect, forceReload = false) {
    if (!customerId || customerId === '') {
        // Destroy Select2 if it exists
        if (jobSelect.hasClass('select2-hidden-accessible')) {
            jobSelect.select2('destroy');
        }
        
        jobSelect.empty().append('<option value=""><?php esc_html_e("Select Customer first...", "computer-repair-shop"); ?></option>');
        jobSelect.prop('disabled', true);
        
        // Reinitialize Select2
        jobSelect.select2({
            dropdownParent: $('#addAppointmentModal'),
            width: '100%',
            placeholder: '<?php esc_html_e("Select Customer first...", "computer-repair-shop"); ?>'
        });
        
        $('#job_count_text').text('<?php esc_html_e("No customer selected", "computer-repair-shop"); ?>');
        return;
    }
    
    // Destroy Select2 for clean reinitialization
    if (jobSelect.hasClass('select2-hidden-accessible')) {
        jobSelect.select2('destroy');
    }
    
    // Enable loading state
    jobSelect.prop('disabled', true);
    jobSelect.empty().append('<option value=""><?php esc_html_e("Loading jobs...", "computer-repair-shop"); ?></option>');
    $('#job_count_text').text('<?php esc_html_e("Loading jobs...", "computer-repair-shop"); ?>');
    
    // Temporarily initialize Select2 with disabled state
    jobSelect.select2({
        dropdownParent: $('#addAppointmentModal'),
        width: '100%',
        placeholder: '<?php esc_html_e("Loading jobs...", "computer-repair-shop"); ?>'
    });
    
    $.ajax({
        url: ajax_url,
        type: 'POST',
        data: {
            action: 'wcrb_get_customer_jobs',
            nonce: appointment_nonce,
            customer_id: customerId
        },
        success: function(response) {
            // Destroy Select2 before updating
            if (jobSelect.hasClass('select2-hidden-accessible')) {
                jobSelect.select2('destroy');
            }
            
            jobSelect.empty();
            
            if (response.success && response.data.jobs && response.data.jobs.length > 0) {
                jobSelect.append('<option value=""><?php esc_html_e("Select Job (Optional)", "computer-repair-shop"); ?></option>');
                
                $.each(response.data.jobs, function(index, job) {
                    jobSelect.append('<option value="' + job.id + '">' + job.text + '</option>');
                });
                
                jobSelect.prop('disabled', false);
                
                // Reinitialize Select2 with new options
                jobSelect.select2({
                    dropdownParent: $('#addAppointmentModal'),
                    width: '100%',
                    placeholder: '<?php esc_html_e("Select Job (Optional)", "computer-repair-shop"); ?>'
                });
                
                $('#job_count_text').text(`${response.data.jobs.length} <?php esc_html_e('jobs found for this customer', 'computer-repair-shop'); ?>`);
            } else {
                jobSelect.append('<option value=""><?php esc_html_e("No jobs found for this customer", "computer-repair-shop"); ?></option>');
                jobSelect.select2({
                    dropdownParent: $('#addAppointmentModal'),
                    width: '100%',
                    placeholder: '<?php esc_html_e("No jobs found", "computer-repair-shop"); ?>'
                });
                $('#job_count_text').text('<?php esc_html_e("No jobs found for this customer", "computer-repair-shop"); ?>');
            }
        },
        error: function(xhr, status, error) {
            // Destroy Select2 on error
            if (jobSelect.hasClass('select2-hidden-accessible')) {
                jobSelect.select2('destroy');
            }
            
            jobSelect.empty().append('<option value=""><?php esc_html_e("Error loading jobs", "computer-repair-shop"); ?></option>');
            
            jobSelect.select2({
                dropdownParent: $('#addAppointmentModal'),
                width: '100%',
                placeholder: '<?php esc_html_e("Error loading jobs", "computer-repair-shop"); ?>'
            });
            
            $('#job_count_text').text('<?php esc_html_e("Error loading jobs", "computer-repair-shop"); ?>');
            console.error('AJAX Error loading customer jobs:', xhr.responseText);
        }
    });
}

// Update the customer change event handler - use proper event binding
$(document).on('change', 'select[name="customer_id"]', function() {
    var customerId = $(this).val();
    var jobSelect = $('#job_select');
    
    loadCustomerJobs(customerId, jobSelect);
});

// Initialize job select when modal opens
$('#addAppointmentModal').on('shown.bs.modal', function() {
    // Initialize job select with Select2
    if (!$('#job_select').hasClass('select2-hidden-accessible')) {
        $('#job_select').select2({
            dropdownParent: $('#addAppointmentModal'),
            width: '100%',
            placeholder: '<?php esc_html_e("Select Customer first...", "computer-repair-shop"); ?>'
        });
    }
    
    // Check if customer is already selected
    var customerId = $('select[name="customer_id"]').val();
    var jobSelect = $('#job_select');
    
    if (customerId && customerId !== '') {
        loadCustomerJobs(customerId, jobSelect);
    }
});

    // Load time slots when the date changes.
    // The technician select is #technician_idadd in the add modal; other
    // screens prefix their fields with edit_.
    $('#appointment_date, #edit_appointment_date').on('change', function() {
        var isEdit      = $(this).attr('id').indexOf('edit_') === 0;
        var technicianId = isEdit ? $('#edit_technician_id').val() : $('#technician_idadd').val();
        var date        = $(this).val();
        var timeSelect  = $(isEdit ? '#edit_appointment_time' : '#appointment_time');

        loadTimeSlots(date, technicianId, timeSelect);
    });

    // Reload slots when the technician changes, since availability is per person.
    // Also fires on first selection so a pre-filled date gets slots immediately.
    $('#technician_idadd, #edit_technician_id').on('change', function() {
        var isEdit      = $(this).attr('id').indexOf('edit_') === 0;
        var date        = $(isEdit ? '#edit_appointment_date' : '#appointment_date').val();
        var technicianId = $(this).val();
        var timeSelect  = $(isEdit ? '#edit_appointment_time' : '#appointment_time');

        if (date) {
            loadTimeSlots(date, technicianId, timeSelect);
        }
    });

    // On opening the add modal, if a technician is already chosen and a date is
    // set, populate the slots so the Time field is never mysteriously empty.
    $('#addAppointmentModal').on('shown.bs.modal', function() {
        var date = $('#appointment_date').val();
        var technicianId = $('#technician_idadd').val();

        if (date && technicianId) {
            loadTimeSlots(date, technicianId, $('#appointment_time'));
        }
    });

    // Show/hide location details based on appointment type
    $('#appointment_type, #edit_appointment_type').on('change', function() {
        var type = $(this).val();
        var modalPrefix = $(this).attr('id').startsWith('edit_') ? 'edit_' : '';
        var locationSection = $('#' + modalPrefix + 'location_details_section');
        
        if (type === 'pickup' || type === 'onsite') {
            locationSection.show();
        } else {
            locationSection.hide();
        }
    });
    
    // Initialize appointment forms
    $('#submitAppointmentForm').on('click', function() {
        var form = $('#addAppointmentForm');
        submitAppointmentForm(form, 'add');
    });
    
    
    // View / status / reminder / delete handlers live in assets/js/appointment-actions.js.

    
    // Export functionality
    $('.export-csv, .export-pdf, .export-ics').on('click', function(e) {
        e.preventDefault();

        var $link = $(this);
        var exportType = $link.data('type');

        // The format class lives on the link itself, not on its parent.
        var format = 'csv';
        if ($link.hasClass('export-pdf')) {
            format = 'pdf';
        } else if ($link.hasClass('export-ics')) {
            format = 'ics';
        }

        // Send the filters flat so the PHP handlers can read them from $_POST.
        var payload = {
            action: 'wcrb_export_appointments_' + format,
            nonce: '<?php echo esc_js( wp_create_nonce( "wcrb_appointment_nonce" ) ); ?>',
            search: '<?php echo esc_js($search); ?>',
            appointment_type: '<?php echo esc_js($appointment_type); ?>',
            status: '<?php echo esc_js($status); ?>',
            technician_id: '<?php echo esc_js($technician_id); ?>',
            customer_id: '<?php echo esc_js($customer_id); ?>',
            start_date: '<?php echo esc_js($start_date); ?>',
            end_date: '<?php echo esc_js($end_date); ?>',
            job_id: '<?php echo esc_js($job_id); ?>'
        };

        $.ajax({
            url: ajax_url,
            type: 'POST',
            data: payload,
            success: function(response) {
                if (!response || !response.success) {
                    var msg = (response && response.data && response.data.message) ? response.data.message : 'Export failed.';
                    showAlert(msg, 'error');
                    return;
                }

                var mime = 'text/csv';
                var content = response.data.content;

                if (format === 'pdf') {
                    mime = 'application/pdf';
                    content = atob(response.data.content);
                } else if (format === 'ics') {
                    mime = 'text/calendar';
                }

                var blob = new Blob([content], { type: mime + ';charset=utf-8' });
                var url = window.URL.createObjectURL(blob);
                var a = document.createElement('a');
                a.href = url;
                a.download = response.data.filename;
                document.body.appendChild(a);
                a.click();
                window.URL.revokeObjectURL(url);
                document.body.removeChild(a);
            },
            error: function() {
                showAlert('Export request failed. Please try again.', 'error');
            }
        });
    });

    // Locked "Add Appointment" button: explain why and offer the upgrade.
    $('.wcrb-add-appointment-locked').on('click', function(e) {
        e.preventDefault();
        var message = $(this).data('wcrb-pro-message') || '<?php echo esc_js( __( 'This is a Pro feature. Please activate the plugin.', 'computer-repair-shop' ) ); ?>';
        showAlert(message, 'error');
    });
    
    function submitAppointmentForm(form, type) {
        var submitBtn = $('#submit' + (type === 'edit' ? 'Edit' : '') + 'AppointmentForm');
        var btnOriginalText = submitBtn.text();
        
        $.ajax({
            url: ajax_url,
            type: 'POST',
            data: form.serialize(),
            dataType: 'json',
            beforeSend: function() {
                submitBtn.prop('disabled', true)
                        .html('<span class="spinner-border spinner-border-sm"></span> Loading...');
            },
            success: function(response) {
                if (response.success) {
                    $('#' + (type === 'edit' ? 'edit' : 'add') + 'AppointmentModal').modal('hide');
                    showAlert(response.data.message, 'success');
                    // Reload after a short delay to show the alert
                    setTimeout(function() {
                        location.reload();
                    }, 1500);
                } else {
                    // Handle error response
                    var errorMsg = response.data && response.data.message ? response.data.message : 'An error occurred';
                    showAlert(errorMsg, 'error');
                    
                    // Highlight problematic fields if provided
                    if (response.data && response.data.errors) {
                        $.each(response.data.errors, function(field, message) {
                            var fieldElement = $('[name="' + field + '"]');
                            if (fieldElement.length) {
                                fieldElement.addClass('is-invalid');
                                var feedback = fieldElement.next('.invalid-feedback');
                                if (!feedback.length) {
                                    feedback = $('<div class="invalid-feedback">' + message + '</div>');
                                    fieldElement.after(feedback);
                                }
                            }
                        });
                    }
                }
            },
            error: function(xhr, status, error) {
                var errorMsg = 'Server error: ' + error;
                showAlert(errorMsg, 'error');
                console.error('AJAX Error:', xhr.responseText);
            },
            complete: function() {
                submitBtn.prop('disabled', false).text(btnOriginalText);
            }
        });
    }
    
    function showAlert(message, type) {
        // Remove any existing alerts first
        $('.alert-dismissible').alert('close');
        
        var alertClass = type === 'success' ? 'alert-success' : 
                        type === 'error' ? 'alert-danger' : 
                        type === 'warning' ? 'alert-warning' : 'alert-info';
        
        var alertHtml = '<div class="alert ' + alertClass + ' alert-dismissible fade show" role="alert">' +
                        '<strong>' + (type === 'success' ? 'Success! ' : type === 'error' ? 'Error! ' : '') + '</strong>' +
                        message +
                        '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>' +
                        '</div>';
        
        $('.dashboard-content').prepend(alertHtml);
        
        // Auto-remove after 5 seconds
        setTimeout(function() {
            $('.alert').alert('close');
        }, 5000);
    }
});
</script>
