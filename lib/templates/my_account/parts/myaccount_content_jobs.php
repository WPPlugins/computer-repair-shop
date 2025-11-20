<?php
    defined( 'ABSPATH' ) || exit;

    $WCRB_DASHBOARD_JOBS = WCRB_DASHBOARD_JOBS::getInstance();
    $WCRB_DASHBOARD      = WCRB_MYACCOUNT_DASHBOARD::getInstance();

    $jobs_list = $WCRB_DASHBOARD_JOBS->list_jobs();
    $_job_status = $WCRB_DASHBOARD_JOBS->return_jobs_count_by_status_array();
?>
<!-- Jobs Content -->
<main class="dashboard-content container-fluid py-4">
    <!-- Stats Overview -->
    <div class="row g-3 mb-4">
        <?php 
            if ( ! empty( $_job_status ) ) : foreach( $_job_status as $_jobsstatus ) : 
                $_color = $WCRB_DASHBOARD->wc_get_status_bg_color( $_jobsstatus['status_slug'] );

                if ( $_jobsstatus['jobs_count'] > 0 ) :
                    $_pageurl = $WCRB_DASHBOARD->extend_current_url( $_mainpage, array( 'job_status' => $_jobsstatus['status_slug'] )  );
        ?>
        <div class="col">
            <a href="<?php echo esc_url( $_pageurl ); ?>">
            <div class="card stats-card <?php echo esc_attr( $_color ); ?> text-white">
                <div class="card-body text-center p-3">
                    <h6 class="card-title text-white-50 mb-1"><?php echo esc_html( $_jobsstatus['status_name'] ); ?></h6>
                    <h4 class="mb-0"><?php echo esc_html( $_jobsstatus['jobs_count'] ); ?></h4>
                </div>
            </div>
            </a>
        </div>
        <?php endif; endforeach; endif; ?>

    </div>

    <!-- Search and Filters -->
    <div class="card mb-4">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0">
                            <i class="bi bi-search text-muted"></i>
                        </span>
                        <input type="text" class="form-control border-start-0" id="searchInput" placeholder="Search jobs by device, customer, or ID...">
                    </div>
                </div>
                <div class="col-md-2">
                    <select class="form-select" id="statusFilter">
                        <option value="">All Status</option>
                        <option value="pending">Pending</option>
                        <option value="in-progress">In Progress</option>
                        <option value="completed">Completed</option>
                        <option value="on-hold">On Hold</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select class="form-select" id="deviceTypeFilter">
                        <option value="">All Devices</option>
                        <option value="laptop">Laptop</option>
                        <option value="phone">Phone</option>
                        <option value="tablet">Tablet</option>
                        <option value="desktop">Desktop</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select class="form-select" id="priorityFilter">
                        <option value="">All Priority</option>
                        <option value="low">Low</option>
                        <option value="medium">Medium</option>
                        <option value="high">High</option>
                        <option value="urgent">Urgent</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <div class="d-flex gap-2">
                        <button class="btn btn-outline-secondary w-100" id="clearFilters">
                            <i class="bi bi-arrow-clockwise"></i>
                        </button>
                        <button class="btn btn-primary w-100" id="applyFilters">
                            <i class="bi bi-funnel"></i> Filter
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Jobs Table/Card -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">All Jobs</h5>
            <div class="d-flex gap-2">
                <div class="dropdown">
                    <button class="btn btn-outline-secondary btn-sm dropdown-toggle" data-bs-toggle="dropdown">
                        <i class="bi bi-download me-1"></i> Export
                    </button>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="#"><i class="bi bi-filetype-csv me-2"></i>CSV</a></li>
                        <li><a class="dropdown-item" href="#"><i class="bi bi-filetype-pdf me-2"></i>PDF</a></li>
                        <li><a class="dropdown-item" href="#"><i class="bi bi-filetype-xlsx me-2"></i>Excel</a></li>
                    </ul>
                </div>
                <a href="?view=card" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-grid-3x3-gap me-1"></i> Card View
                </a>
            </div>
        </div>
        <div class="card-body p-0">

            <!-- No Results Message -->
            <div class="d-none text-center py-5" id="noResults">
                <i class="bi bi-search display-1 text-muted"></i>
                <h5 class="text-muted mt-3">No jobs found</h5>
                <p class="text-muted">Try adjusting your search or filters</p>
                <button class="btn btn-primary" id="resetSearch">Reset Search</button>
            </div>

            <!-- Table View -->
            <div class="table-responsive" id="jobsTable_list">
                <div class="aj_msg"></div>
                <table class="table table-hover mb-0 table-striped">
                    <thead class="table-light">
                        <tr>
                            <th><?php esc_html_e( "ID", "computer-repair-shop" ); ?></th>
                            <th><?php echo esc_html__( wcrb_get_label( 'casenumber', 'first' ) ); ?>/<?php echo esc_html__( 'Tech', 'computer-repair-shop' ); ?></th>
                            <th><?php echo esc_html__( 'Customer', 'computer-repair-shop' ); ?></th>
                            <th><?php echo esc_html( $WCRB_DASHBOARD->_device_label_plural ); ?></th>
                            <th><?php echo esc_html__( 'Dates', 'computer-repair-shop' ); ?></th>
                            <th><?php echo esc_html__( 'Total', 'computer-repair-shop' ); ?></th>
                            <th><?php echo esc_html__( 'Balance', 'computer-repair-shop' ); ?></th>
                            <th><?php echo esc_html__( 'Payment', 'computer-repair-shop' ); ?></th>
                            <th><?php echo esc_html__( 'Status', 'computer-repair-shop' ); ?></th>
                            <th><?php echo esc_html__( 'Priority', 'computer-repair-shop' ); ?></th>
                            <th class="text-end pe-4"><?php echo esc_html__( 'Actions', 'computer-repair-shop' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php echo wp_kses( $jobs_list['rows'], $allowedHTML ); ?>
                    </tbody>
                </table>
            </div>
        </div>
        <!-- Pagination -->
        <?php echo wp_kses( $jobs_list['pagination'], $allowedHTML ); ?>
    </div>
</main>

<?php 
    $WCRB_DUPLICATE_JOB = WCRB_DUPLICATE_JOB::getInstance();
    $WCRB_DUPLICATE_JOB->wcrb_duplicate_job_reveal_front_box( $_mainpage ); ?>

<!-- Bootstrap Modal for Post Entry -->
<div class="modal fade" id="openTakePaymentModal" tabindex="-1" aria-labelledby="openTakePaymentModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="openTakePaymentModalLabel">
                    <?php echo esc_html__( 'Make a payment', 'computer-repair-shop' ); ?>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form class="" method="post" name="wcrb_jl_form_submit_payment" data-success-class=".set_addpayment_joblist_message">
                    <div id="replacementpart_joblist_formfields">
                        <!-- Replacementpart starts -->
                         Champ
                        <!-- Replacementpart Ends -->
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>