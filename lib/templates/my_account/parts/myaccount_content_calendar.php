<?php
    defined( 'ABSPATH' ) || exit;

    if ( $role != 'store_manager' && $role != 'administrator' && $role != 'technician' ) {
        echo esc_html__( "You do not have sufficient permissions to access this page.", "computer-repair-shop" );
        exit;
    }

    $wcrb_next_service_date = get_option('wcrb_next_service_date');
    $_enable_next_service_d = ($wcrb_next_service_date == 'on') ? 'yes' : 'no';
?>
<main class="dashboard-content container-fluid py-4">
    <?php
        // Output calendar HTML
        $output = '<div class="calendar-container bg-white rounded-3 shadow-sm p-4 mb-4">';
        
        // Header with title and date options
        $output .= '<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4">';
        $output .= '<div class="mb-3 mb-md-0">';
        $output .= '<h2 class="h4 mb-1">' . esc_html__('Service Calendar', 'computer-repair-shop') . '</h2>';
        $output .= '<p class="text-muted mb-0">' . esc_html__('View and manage all your service appointments and estimates', 'computer-repair-shop') . '</p>';
        $output .= '</div>';
        
        // Date field buttons (same as backend)
        $output .= '<div class="btn-group btn-group-sm flex-wrap" role="group" aria-label="Calendar date options">';
        $output .= '<button type="button" class="btn btn-outline-primary active date-field-btn" data-field="pickup_date">' . wcrb_get_label('pickup_date', 'first') . '</button>';
        $output .= '<button type="button" class="btn btn-outline-primary date-field-btn" data-field="delivery_date">' . wcrb_get_label('delivery_date', 'first') . '</button>';
        if ($_enable_next_service_d == 'yes') {
            $output .= '<button type="button" class="btn btn-outline-primary date-field-btn" data-field="next_service_date">' . wcrb_get_label('nextservice_date', 'first') . '</button>';
        }
        $output .= '<button type="button" class="btn btn-outline-primary date-field-btn" data-field="post_date">' . esc_html__('Creation', 'computer-repair-shop') . '</button>';
        $output .= '</div>';
        $output .= '</div>'; // End calendar-header
        
        // Filters section - simplified, removed view filter
        $output .= '<div class="calendar-filters bg-light rounded p-3 mb-4">';
        $output .= '<div class="d-flex flex-column flex-md-row align-items-start align-items-md-center gap-3">';
        
        $output .= '<div class="filter-group d-flex align-items-center">';
        $output .= '<label for="calendar-filter" class="form-label mb-0 me-2 fw-semibold">' . esc_html__('Filter:', 'computer-repair-shop') . '</label>';

        $current_user = wp_get_current_user();
        $user_roles = (array) $current_user->roles;

        // Check if user should see "My Assignments"
        $show_my_assignments = false;
        $allowed_roles = array('administrator', 'store_manager', 'technician');
        foreach ($user_roles as $role) {
            if (in_array($role, $allowed_roles)) {
                $show_my_assignments = true;
                break;
            }
        }

        $output .= '<select id="calendar-filter" class="form-select form-select-sm" style="min-width: 180px;">';
        $output .= '<option value="all">' . esc_html__('All Items', 'computer-repair-shop') . '</option>';
        $output .= '<option value="jobs">' . esc_html__('Jobs Only', 'computer-repair-shop') . '</option>';
        $output .= '<option value="estimates">' . esc_html__('Estimates Only', 'computer-repair-shop') . '</option>';
        $output .= '<option value="appointments">' . esc_html__('Appointments Only', 'computer-repair-shop') . '</option>';
        // Only show "My Assignments" for allowed roles
        if ($show_my_assignments) {
            $output .= '<option value="my_assignments">' . esc_html__('My Assignments', 'computer-repair-shop') . '</option>';
        }
        $output .= '</select>';
        $output .= '</div>';
        
        // Hidden date field select (populated by buttons)
        $output .= '<input type="hidden" id="date-field" value="pickup_date">';
        
        $output .= '<div class="filter-group">';
        $output .= '<button id="refresh-calendar" class="btn btn-primary btn-sm">' . esc_html__('Refresh', 'computer-repair-shop') . '</button>';
        $output .= '</div>';
        $output .= '</div>'; // End flex container
        $output .= '</div>'; // End filters
        
        // Calendar container with Bootstrap classes
        $output .= '<div id="frontend-calendar" class="position-relative" style="min-height: 500px;"></div>';
        
        // Loading indicator with Bootstrap spinner
        $output .= '<div id="calendar-loading" class="d-none position-absolute top-50 start-50 translate-middle bg-white rounded-3 p-4 shadow" style="z-index: 1050;">';
        $output .= '<div class="d-flex flex-column align-items-center">';
        $output .= '<div class="spinner-border text-primary mb-2" role="status">';
        $output .= '<span class="visually-hidden">' . esc_html__('Loading...', 'computer-repair-shop') . '</span>';
        $output .= '</div>';
        $output .= '<p class="mb-0 text-muted">' . esc_html__('Loading calendar events...', 'computer-repair-shop') . '</p>';
        $output .= '</div>';
        $output .= '</div>';
        
        // Add to your legend section:
        $output .= '<div class="row g-2">';
        $output .= '<div class="col-auto">';
        $output .= '<span class="badge bg-primary">' . esc_html__( 'Job', 'computer-repair-shop' ) . '</span>';
        $output .= '</div>';
        $output .= '<div class="col-auto">';
        $output .= '<span class="badge bg-warning">' . esc_html__( 'Estimate', 'computer-repair-shop' ) . '</span>';
        $output .= '</div>';
        // Add appointment type legends
        $output .= '<div class="col-auto">';
        $output .= '<span class="badge" style="background-color: #3498db;">' . esc_html__( 'Store Visit', 'computer-repair-shop' ) . '</span>';
        $output .= '</div>';
        $output .= '<div class="col-auto">';
        $output .= '<span class="badge" style="background-color: #2ecc71;">' . esc_html__( 'Pickup', 'computer-repair-shop' ) . '</span>';
        $output .= '</div>';
        $output .= '<div class="col-auto">';
        $output .= '<span class="badge" style="background-color: #e74c3c;">' . esc_html__( 'Onsite', 'computer-repair-shop' ) . '</span>';
        $output .= '</div>';
        $output .= '<div class="col-auto">';
        $output .= '<span class="badge" style="background-color: #f39c12;">' . esc_html__( 'Shipping', 'computer-repair-shop' ) . '</span>';
        $output .= '</div>';
        $output .= '</div>';
        
        $output .= '</div>'; // End calendar-container
        
        // Add a third statistics card for appointments
        $output .= '<div class="row mt-4 g-3">';
        $output .= '<div class="col-md-4">';
        $output .= '<div class="card border-0 bg-primary text-white shadow-sm h-100">';
        $output .= '<div class="card-body d-flex flex-column justify-content-center">';
        $output .= '<h5 class="card-title h6 mb-2">' . esc_html__( 'Total Jobs', 'computer-repair-shop' ) . '</h5>';
        $output .= '<h3 class="card-text display-6 fw-bold mb-0" id="total-jobs">0</h3>';
        $output .= '</div>';
        $output .= '</div>';
        $output .= '</div>';

        $output .= '<div class="col-md-4">';
        $output .= '<div class="card border-0 bg-success text-white shadow-sm h-100">';
        $output .= '<div class="card-body d-flex flex-column justify-content-center">';
        $output .= '<h5 class="card-title h6 mb-2">' . esc_html__( 'Total Estimates', 'computer-repair-shop' ) . '</h5>';
        $output .= '<h3 class="card-text display-6 fw-bold mb-0" id="total-estimates">0</h3>';
        $output .= '</div>';
        $output .= '</div>';
        $output .= '</div>';

        $output .= '<div class="col-md-4">';
        $output .= '<div class="card border-0 bg-info text-white shadow-sm h-100">';
        $output .= '<div class="card-body d-flex flex-column justify-content-center">';
        $output .= '<h5 class="card-title h6 mb-2">' . esc_html__( 'Total Appointments', 'computer-repair-shop' ) . '</h5>';
        $output .= '<h3 class="card-text display-6 fw-bold mb-0" id="total-appointments">0</h3>';
        $output .= '</div>';
        $output .= '</div>';
        $output .= '</div>';
        $output .= '</div>';
        
        $allowedHTML = wc_return_allowed_tags();
        echo wp_kses( $output, $allowedHTML );
    ?>
<style type="text/css">
/* Job and Estimate status colors */
.status-new { background-color: #28a745 !important; }
.status-quote { background-color: #17a2b8 !important; }
.status-inprocess { background-color: #20c997 !important; }
.status-ready { background-color: #fd7e14 !important; }
.status-completed { background-color: #6f42c1 !important; }
.status-delivered { background-color: #e83e8c !important; }
.status-cancelled { background-color: #dc3545 !important; }

/* Job and Estimate event styling */
.job-event { 
    border-left: 4px solid #007bff !important;
    background-color: #007bff !important;
}
.estimate-event { 
    border-left: 4px solid #ffc107 !important;
    background-color: #ffc107 !important;
}

/* Appointment event base styling */
.appointment-event {
    border-radius: 4px !important;
    padding: 3px 6px !important;
    font-size: 0.8em !important;
    border: 1px solid rgba(0,0,0,0.15) !important;
    color: #fff !important;
    text-shadow: 0 1px 1px rgba(0,0,0,0.3) !important;
    font-weight: 500 !important;
}

/* Appointment type specific colors - FIXED */
.appointment-event.appointment-type-store-visit,
.appointment-event.appointment-type-come-by-our-store,
.appointment-event[data-type="store"] { 
    background-color: #3498db !important; 
    border-left: 4px solid #2980b9 !important;
}
.appointment-event.appointment-type-pickup,
.appointment-event.appointment-type-let-us-pickup-your-device,
.appointment-event[data-type="pickup"] { 
    background-color: #2ecc71 !important; 
    border-left: 4px solid #27ae60 !important;
}
.appointment-event.appointment-type-onsite,
.appointment-event.appointment-type-repair-on-your-location,
.appointment-event[data-type="onsite"] { 
    background-color: #e74c3c !important; 
    border-left: 4px solid #c0392b !important;
}
.appointment-event.appointment-type-shipping,
.appointment-event[data-type="ship"] { 
    background-color: #f39c12 !important; 
    border-left: 4px solid #d35400 !important;
}

/* Appointment status borders - FIXED (remove background-color override) */
.appointment-event.appointment-scheduled { 
    border-right: 4px solid #3498db !important; 
}
.appointment-event.appointment-confirmed { 
    border-right: 4px solid #2ecc71 !important; 
}
.appointment-event.appointment-in-progress { 
    border-right: 4px solid #f39c12 !important; 
}
.appointment-event.appointment-completed { 
    border-right: 4px solid #27ae60 !important; 
}
.appointment-event.appointment-cancelled {
    border-right: 4px solid #e74c3c !important;
    opacity: 0.7 !important;
}
.appointment-event.appointment-no-show { 
    border-right: 4px solid #95a5a6 !important;
    opacity: 0.6 !important;
}
.appointment-event.appointment-rescheduled { 
    border-right: 4px solid #9b59b6 !important; 
}

/* Hover effects for all events */
.fc-event:hover {
    opacity: 0.9 !important;
    transform: translateY(-1px);
    box-shadow: 0 3px 6px rgba(0,0,0,0.2) !important;
    transition: all 0.2s ease;
    z-index: 1000 !important;
}

/* Ensure text is visible */
.fc-event .fc-event-title,
.fc-event .fc-event-status {
    color: #ffffff !important;
    text-shadow: 0 1px 2px rgba(0,0,0,0.4) !important;
}

/* Better event content styling */
.fc-event-title {
    font-weight: 600 !important;
    white-space: nowrap !important;
    overflow: hidden !important;
    text-overflow: ellipsis !important;
    font-size: 0.8rem !important;
    line-height: 1.2 !important;
}

.fc-event-status {
    font-size: 0.7rem !important;
    opacity: 0.95 !important;
    font-weight: 500 !important;
    line-height: 1.1 !important;
    margin-top: 1px !important;
}

/* CRITICAL FIX: Bootstrap tooltip overrides */
.tooltip {
    z-index: 999999 !important;
    position: fixed !important;
}

.tooltip.show {
    opacity: 1 !important;
    display: block !important;
}

.tooltip.fade {
    transition: opacity 0.15s linear !important;
}

.tooltip-inner {
    max-width: 350px !important;
    min-width: 250px !important;
    padding: 10px 14px !important;
    background-color: #2d3748 !important;
    color: #fff !important;
    border-radius: 8px !important;
    font-size: 0.875rem !important;
    text-align: left !important;
    line-height: 1.5 !important;
    white-space: pre-line !important;
    word-wrap: break-word !important;
    box-shadow: 0 4px 12px rgba(0,0,0,0.15) !important;
}

.tooltip-arrow {
    display: block !important;
}

.tooltip-arrow::before {
    border-color: transparent !important;
}

.bs-tooltip-top .tooltip-arrow::before {
    border-top-color: #2d3748 !important;
}

.bs-tooltip-bottom .tooltip-arrow::before {
    border-bottom-color: #2d3748 !important;
}

/* Calendar-specific tooltip fixes */
.calendar-tooltip {
    z-index: 999999 !important;
}

/* Fix for FullCalendar container */
.fc {
    position: relative;
    z-index: 1;
}

.fc-view-harness {
    position: relative;
    z-index: 1;
}

.fc-daygrid-day-frame {
    position: relative;
    z-index: 1;
}

/* Ensure events are above calendar grid */
.fc-event {
    position: relative !important;
    z-index: 10 !important;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .fc-event-title {
        font-size: 0.75rem !important;
    }
    
    .fc-event-status {
        font-size: 0.65rem !important;
    }
    
    .tooltip-inner {
        max-width: 280px !important;
        min-width: 200px !important;
        font-size: 0.8rem !important;
    }
}
</style>
</main>