<?php
    defined( 'ABSPATH' ) || exit;
?>

<!-- Dashboard Content -->
<main class="dashboard-content container-fluid py-4">
    <?php
        /*
         * Cyber Sale promotion (free installs, November window only). Rendered as a
         * dashboard card so it sits above the stats without looking like a stray
         * WordPress admin notice; the helper returns nothing when the offer is over.
         */
        if ( function_exists( 'wc_cyber_sale_dashboard_card' ) ) {
            wc_cyber_sale_dashboard_card();
        }

        $_overview_stats = $dasboard->dashboard_overview_stats();        
    ?>
    <!-- Stats Overview -->
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="card stats-card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title text-white-50 mb-2"><?php echo esc_html__( 'Active Jobs', 'computer-repair-shop' ); ?></h6>
                            <h3 class="mb-0"><?php echo esc_html( $_overview_stats['active_jobs_count'] ); ?></h3>
                        </div>
                        <div class="stats-icon">
                            <i class="bi bi-briefcase display-6 opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6">
            <div class="card stats-card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title text-white-50 mb-2"><?php echo esc_html__( 'Completed', 'computer-repair-shop' ); ?></h6>
                            <h3 class="mb-0"><?php echo esc_html( $_overview_stats['completed_jobs_count'] ); ?></h3>
                        </div>
                        <div class="stats-icon">
                            <i class="bi bi-check-circle display-6 opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6">
            <div class="card stats-card bg-warning text-dark">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title mb-2"><?php echo esc_html__( 'Pending Estimates', 'computer-repair-shop' ); ?></h6>
                            <h3 class="mb-0"><?php echo esc_html( $_overview_stats['pending_estimates_count'] ); ?></h3>
                        </div>
                        <div class="stats-icon">
                            <i class="bi bi-clock display-6 opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6">
            <div class="card stats-card bg-info text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title text-white-50 mb-2"><?php esc_html__( 'Revenue', 'computer-repair-shop' ); ?></h6>
                            <h3 class="mb-0"><?php echo esc_html( $_overview_stats['revenue_formatted'] ); ?></h3>
                        </div>
                        <div class="stats-icon">
                            <i class="bi bi-currency-dollar display-6 opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Overview stats ends /-->

    <!-- Charts Section -->
    <div class="row g-4 mb-4">
        <?php if ( $role == 'customer' ) : ?>
        <!-- Customer View -->
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0"><?php echo esc_html__( 'My Jobs Overview', 'computer-repair-shop' ); ?></h5>
                    <div class="btn-group btn-group-sm">
                        <button class="btn btn-outline-secondary active"><?php echo esc_html__( 'Last 7 Days', 'computer-repair-shop' ); ?></button>
                        <button class="btn btn-outline-secondary"><?php echo esc_html__( 'Last 30 Days', 'computer-repair-shop' ); ?></button>
                        <button class="btn btn-outline-secondary"><?php echo esc_html__( 'Last 90 Days', 'computer-repair-shop' ); ?></button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="chart-container">
                        <canvas id="customerJobsChart" height="250"></canvas>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0"><?php echo esc_html__( 'My Active Jobs', 'computer-repair-shop' ); ?></h5>
                </div>
                <div class="card-body">
                    <div class="chart-container">
                        <canvas id="customerStatusChart" height="250"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <?php else : ?>
        <!-- Revenue Chart -->
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0"><?php echo esc_html__( 'Revenue Analytics', 'computer-repair-shop' ); ?></h5>
                    <div class="btn-group btn-group-sm">
                        <button class="btn btn-outline-secondary active"><?php echo esc_html__( 'Weekly', 'computer-repair-shop' ); ?></button>
                        <button class="btn btn-outline-secondary"><?php echo esc_html__( 'Monthly', 'computer-repair-shop' ); ?></button>
                        <button class="btn btn-outline-secondary"><?php echo esc_html__( 'Yearly', 'computer-repair-shop' ); ?></button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="chart-container">
                        <canvas id="revenueChart" height="250"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Job Status Distribution -->
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0"><?php echo esc_html__( 'Job Status', 'computer-repair-shop' ); ?></h5>
                </div>
                <div class="card-body">
                    <div class="chart-container">
                        <canvas id="jobStatusChart" height="250"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <!-- End Analytics and Status chart /-->

    <!-- Additional Charts & Content -->
    <div class="row g-4 mb-4">
        <!-- Left Column (8 columns) -->
        <div class="col-xl-8">
            <div class="row g-4">
                <?php if ( $role == 'customer' ) : ?>
                    <!-- My Jobs List -->
                    <div class="col-xl-6">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0"><?php echo esc_html__( 'My Jobs', 'computer-repair-shop' ); ?></h5>
                                <a href="<?php echo esc_url( add_query_arg( array( 'screen' => 'jobs' ), get_permalink() ) ); ?>" class="btn btn-sm btn-outline-primary">
                                    <?php echo esc_html__( 'View All', 'computer-repair-shop' ); ?>
                                </a>
                            </div>
                            <div class="card-body p-0">
                                <div class="latest-items-list wcrb-scroll-area wcrb-scroll-sm">
                                    <?php
                                    // Get current customer ID
                                    $current_user = wp_get_current_user();
                                    $user_id = $current_user->ID;
                                    
                                    // Query for latest jobs (5-6 to fit the space)
                                    $latest_jobs_args = array(
                                        'post_type' => 'rep_jobs',
                                        'posts_per_page' => 6,
                                        'post_status' => array('publish', 'pending', 'draft', 'private', 'future'),
                                        'orderby' => 'date',
                                        'order' => 'DESC',
                                        'meta_query' => array(
                                            array(
                                                'key' => '_customer',
                                                'value' => $user_id,
                                                'compare' => '=',
                                                'type' => 'NUMERIC'
                                            )
                                        )
                                    );
                                    
                                    $latest_jobs = new WP_Query($latest_jobs_args);
                                    
                                    if ($latest_jobs->have_posts()) :
                                        while ($latest_jobs->have_posts()) : $latest_jobs->the_post();
                                            $job_id      = get_the_ID();
                                            $job_title   = get_the_title();
                                            $job_date   = get_the_date( get_option('date_format', 'M j') );
                                            $job_status = get_post_meta($job_id, '_wc_order_status', true);
                                            $job_total  = wc_order_grand_total($job_id, 'grand_total');
                                            $formatted_total = $job_total ? wc_cr_currency_format($job_total) : 'N/A';

                                            // Get job number
                                            $jobs_manager = WCRB_JOBS_MANAGER::getInstance();
                                            $job_data = $jobs_manager->get_job_display_data($job_id);
                                            $job_number = !empty($job_data['formatted_job_number']) ? $job_data['formatted_job_number'] : '#' . $job_id;
                                            
                                            // Truncate title if too long
                                            $display_title = strlen($job_title) > 30 ? substr($job_title, 0, 27) . '...' : $job_title;
                                            
                                            // Status badge
                                            $status_badge_class = 'bg-secondary';
                                            $status_display = ucfirst($job_status);
                                            
                                            if ($job_status === 'delivered') {
                                                $status_badge_class = 'bg-success';
                                            } elseif ($job_status === 'cancelled') {
                                                $status_badge_class = 'bg-danger';
                                            } elseif (in_array($job_status, array('inprocess', 'inservice'))) {
                                                $status_badge_class = 'bg-warning';
                                            } elseif ($job_status === 'quote') {
                                                $status_badge_class = 'bg-info';
                                            }
                                            $_case_number = get_post_meta( $job_id, '_case_number', true );
                                            $_editlink = add_query_arg( array( 'addms_viewjob' => 'yes', 'wc_case_number' => $_case_number, 'screen' => 'print-screen', 'job_id' => $job_id, 'order_id' => $job_id, 'data-security' => wp_create_nonce( 'wcrb_nonce_printscreen' ), 'rbtemplate' => 'customer_job' ), get_the_permalink( $_mainpage ) );
                                            ?>
                                            
                                            <div class="latest-item p-3 border-bottom">
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <div class="flex-grow-1">
                                                        <h6 class="mb-1 wcrb-item-title" title="<?php echo esc_attr($job_title); ?>">
                                                            <a href="<?php echo esc_url( $_editlink ); ?>" class="text-decoration-none text-truncate d-block">
                                                                <?php echo esc_html($display_title); ?>
                                                            </a>
                                                        </h6>
                                                        <div class="small text-muted">
                                                            <span class="wcrb-meta-text"><?php echo esc_html( $formatted_total ) . ' '. esc_html__( 'Job', 'computer-repair-shop' ) . '# ' . esc_html($job_number); ?></span>
                                                            <span class="mx-1">•</span>
                                                            <span class="wcrb-meta-text"><?php echo esc_html($job_date); ?></span>
                                                        </div>
                                                    </div>
                                                    <div class="flex-shrink-0 ms-2">
                                                        <span class="badge <?php echo esc_attr($status_badge_class); ?>" wcrb-badge-xs>
                                                            <?php echo esc_html($status_display); ?>
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                        <?php endwhile; ?>
                                        <?php wp_reset_postdata(); ?>
                                    <?php else : ?>
                                        <div class="text-center p-4">
                                            <i class="bi bi-briefcase display-6 text-muted mb-2"></i>
                                            <p class="small text-muted mb-0"><?php echo esc_html__('No jobs found', 'computer-repair-shop'); ?></p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- My Estimates List -->
                    <div class="col-xl-6">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0"><?php echo esc_html__( 'My Estimates', 'computer-repair-shop' ); ?></h5>
                                <a href="<?php echo esc_url( add_query_arg( array( 'screen' => 'estimates' ), get_permalink() ) ); ?>" class="btn btn-sm btn-outline-primary">
                                    <?php echo esc_html__( 'View All', 'computer-repair-shop' ); ?>
                                </a>
                            </div>
                            <div class="card-body p-0">
                                <div class="latest-items-list wcrb-scroll-area wcrb-scroll-sm">
                                    <?php
                                    // Query for latest estimates (5-6 to fit the space)
                                    $latest_estimates_args = array(
                                        'post_type' => 'rep_estimates',
                                        'posts_per_page' => 6,
                                        'post_status' => array('publish', 'pending', 'draft', 'private', 'future'),
                                        'orderby' => 'date',
                                        'order' => 'DESC',
                                        'meta_query' => array(
                                            array(
                                                'key' => '_customer',
                                                'value' => $user_id,
                                                'compare' => '=',
                                                'type' => 'NUMERIC'
                                            )
                                        )
                                    );
                                    
                                    $latest_estimates = new WP_Query($latest_estimates_args);
                                    
                                    if ($latest_estimates->have_posts()) :
                                        while ($latest_estimates->have_posts()) : $latest_estimates->the_post();
                                            $estimate_id = get_the_ID();
                                            $estimate_title = get_the_title();
                                            $estimate_date = get_the_date( get_option('date_format', 'M j') );
                                            $estimate_status = get_post_meta($estimate_id, '_wc_estimate_status', true);
                                            $estimate_total = wc_order_grand_total($estimate_id, 'grand_total');
                                            
                                            // Truncate title if too long
                                            $display_title = strlen($estimate_title) > 30 ? substr($estimate_title, 0, 27) . '...' : $estimate_title;
                                            
                                            // Status badge
                                            $status_badge_class = 'bg-secondary';
                                            $status_display = ucfirst($estimate_status ?: 'pending');
                                            
                                            if ($estimate_status === 'approved') {
                                                $status_badge_class = 'bg-success';
                                            } elseif ($estimate_status === 'rejected') {
                                                $status_badge_class = 'bg-danger';
                                                $status_display = 'Rejected';
                                            } elseif (empty($estimate_status)) {
                                                $status_badge_class = 'bg-warning';
                                                $status_display = 'Pending';
                                            }
                                            
                                            // Format total
                                            $formatted_total = $estimate_total ? wc_cr_currency_format($estimate_total) : 'N/A';
                                            $_case_number = get_post_meta( $estimate_id, '_case_number', true );
                                            $_editlink = add_query_arg( array( 'addms_viewjob' => 'yes', 'wc_case_number' => $_case_number, 'screen' => 'print-screen', 'job_id' => $estimate_id, 'order_id' => $estimate_id, 'data-security' => wp_create_nonce( 'wcrb_nonce_printscreen' ), 'rbtemplate' => 'customer_job' ), get_the_permalink( $_mainpage ) );
                                            ?>
                                            
                                            <div class="latest-item p-3 border-bottom">
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <div class="flex-grow-1">
                                                        <h6 class="mb-1 wcrb-item-title" title="<?php echo esc_attr($estimate_title); ?>">
                                                            <a href="<?php echo esc_url( $_editlink ); ?>" class="text-decoration-none text-truncate d-block">
                                                                <?php echo esc_html($display_title); ?>
                                                            </a>
                                                        </h6>
                                                        <div class="small text-muted">
                                                            <span class="wcrb-meta-text"><?php echo esc_html($formatted_total); ?></span>
                                                            <span class="mx-1">•</span>
                                                            <span class="wcrb-meta-text"><?php echo esc_html($estimate_date); ?></span>
                                                        </div>
                                                    </div>
                                                    <div class="flex-shrink-0 ms-2">
                                                        <span class="badge <?php echo esc_attr($status_badge_class); ?>" wcrb-badge-xs>
                                                            <?php echo esc_html($status_display); ?>
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                        <?php endwhile; ?>
                                        <?php wp_reset_postdata(); ?>
                                    <?php else : ?>
                                        <div class="text-center p-4">
                                            <i class="bi bi-file-text display-6 text-muted mb-2"></i>
                                            <p class="small text-muted mb-0"><?php echo esc_html__('No estimates found', 'computer-repair-shop'); ?></p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php else : ?>
                <!-- Device Types -->
                <div class="col-xl-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0"><?php echo esc_html__( 'Device Types', 'computer-repair-shop' ); ?></h5>
                        </div>
                        <div class="card-body">
                            <div class="chart-container wcrb-chart-box">
                                <canvas id="deviceTypeChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Performance Metrics -->
                <div class="col-xl-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0"><?php echo esc_html__( 'Performance', 'computer-repair-shop' ); ?></h5>
                        </div>
                        <div class="card-body">
                            <div class="chart-container wcrb-chart-box">
                                <canvas id="performanceChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <?php
                    // Get current user info for filtering
                    $current_user = wp_get_current_user();
                    $user_id      = $current_user->ID;
                    $user_roles   = $current_user->roles;

                    $is_administrator = in_array('administrator', $user_roles);
                    $is_store_manager = in_array('store_manager', $user_roles);
                    $is_technician    = in_array('technician', $user_roles);
                    $is_customer      = in_array('customer', $user_roles);

                    // Get WCRB_JOB_HISTORY_LOGS instance
                    $history_logs = WCRB_JOB_HISTORY_LOGS::getInstance();

                    // Global database prefix
                    global $wpdb;
                    $table_name = $wpdb->prefix . 'wc_cr_job_history';

                    // Build query based on user role
                    if ( $is_administrator || $is_store_manager ) {
                        // Admin and Store Manager see all history logs (both public and private)
                        $query = "SELECT h.*, p.post_title as job_title 
                                FROM {$table_name} h 
                                LEFT JOIN {$wpdb->posts} p ON h.job_id = p.ID 
                                WHERE p.post_type = 'rep_jobs' 
                                AND p.post_status IN ('publish', 'pending', 'draft', 'private', 'future')
                                ORDER BY h.datetime DESC 
                                LIMIT 20";
                        
                        /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
                        $activities = $wpdb->get_results($query);
                        
                    } elseif ($is_technician) {
                        // Technician sees both public and private logs for jobs assigned to them
                        $query = $wpdb->prepare(
                            "SELECT h.*, p.post_title as job_title 
                            FROM {$table_name} h 
                            LEFT JOIN {$wpdb->posts} p ON h.job_id = p.ID 
                            LEFT JOIN {$wpdb->postmeta} pm ON h.job_id = pm.post_id 
                            WHERE p.post_type = 'rep_jobs' 
                            AND p.post_status IN ('publish', 'pending', 'draft', 'private', 'future')
                            AND (pm.meta_key = '_technician' AND (pm.meta_value = %d OR pm.meta_value LIKE %s))
                            ORDER BY h.datetime DESC 
                            LIMIT 20",
                            $user_id,
                            '%' . $wpdb->esc_like($user_id) . '%'
                        );
                        /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
                        $activities = $wpdb->get_results($query);
                        
                    } elseif ($is_customer) {
                        // Customer sees ONLY PUBLIC logs from their own jobs
                        $query = $wpdb->prepare(
                            "SELECT h.*, p.post_title as job_title 
                            FROM {$table_name} h 
                            LEFT JOIN {$wpdb->posts} p ON h.job_id = p.ID 
                            LEFT JOIN {$wpdb->postmeta} pm ON h.job_id = pm.post_id 
                            WHERE p.post_type = 'rep_jobs' 
                            AND p.post_status IN ('publish', 'pending', 'draft', 'private', 'future')
                            AND pm.meta_key = '_customer' 
                            AND pm.meta_value = %d
                            AND h.type = 'public'  -- CRITICAL: Only show public logs to customers
                            ORDER BY h.datetime DESC 
                            LIMIT 20",
                            $user_id
                        );
                        
                        /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table and column names cannot be bound as placeholders; values are escaped via $wpdb->prepare(). */
                        $activities = $wpdb->get_results($query);
                    }
                    ?>

                    <!-- Recent Activity - Full width in left column -->
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0"><?php echo esc_html__( 'Recent Activity', 'computer-repair-shop' ); ?></h5>
                                <a href="#" class="btn btn-sm btn-outline-primary"><?php echo esc_html__( 'View All', 'computer-repair-shop' ); ?></a>
                            </div>
                            <div class="card-body">
                                <div class="activity-timeline wcrb-scroll-area wcrb-scroll-lg">
                                    <?php
                                    // Display activities
                                    if (!empty($activities)) :
                                        $activity_count = 0;
                                        foreach ($activities as $activity) :
                                            $activity_count++;
                                            //if ($activity_count > 4) break; // Show only 4 most recent
                                            
                                            $job_id         = $activity->job_id;
                                            $name           = $activity->name;
                                            $type           = $activity->type; // This is 'public' or 'private'
                                            $field          = $activity->field;
                                            $change_detail  = $activity->change_detail;
                                            $datetime       = $activity->datetime;
                                            $user_id        = $activity->user_id;
                                            $job_title      = !empty($activity->job_title) ? $activity->job_title : __('Job #', 'computer-repair-shop') . $job_id;
                                            
                                            // For customers, we should never show private logs, but double-check
                                            if ( $is_customer && $type !== 'public' ) {
                                                continue; // Skip any non-public logs for customers
                                            }
                                            
                                            // Get user info
                                            $user_info = get_userdata($user_id);
                                            $user_name = '';
                                            if ($user_info) {
                                                $first_name = $user_info->first_name;
                                                $last_name = $user_info->last_name;
                                                $user_name = trim($first_name . ' ' . $last_name);
                                                if (empty($user_name)) {
                                                    $user_name = $user_info->display_name;
                                                }
                                            }
                                            
                                            // Format datetime
                                            $date_format    = get_option('date_format');
                                            $time_format    = get_option('time_format');
                                            $formatted_date = date_i18n($date_format, strtotime($datetime));
                                            $formatted_time = date_i18n($time_format, strtotime($datetime));
                                            
                                            // Get time ago
                                            $time_ago = $history_logs->get_time_ago(strtotime($datetime));
                                            
                                            // Determine activity type and icon/color
                                            $activity_type = esc_html__( 'Public', 'computer-repair-shop' );
                                            $activity_icon = 'bi-info-circle';
                                            $activity_color = 'info';
                                            
                                            // Get job display data
                                            $jobs_manager = WCRB_JOBS_MANAGER::getInstance();
                                            $job_data = $jobs_manager->get_job_display_data($job_id);
                                            $formatted_job_number = !empty($job_data['formatted_job_number']) ? $job_data['formatted_job_number'] : $job_id;
                                            
                                            $_case_number = get_the_title( $job_id );
                                            $device_display = $_case_number;
                                            
                                            // Determine badge text based on activity type
                                            $badge_text = ucfirst( $activity_type );
                                            
                                            // Add private indicator for staff users
                                            if ( ! $is_customer && $type === 'private' ) {
                                                $activity_color = 'warning';
                                                $badge_text     = esc_html__('Private', 'computer-repair-shop');
                                                $activity_icon  = 'bi-eye-slash';
                                            }
                                            ?>
                                            <div class="activity-item d-flex mb-3 border">
                                                <div class="activity-icon bg-<?php echo esc_attr( $activity_color ); ?> p-2 me-3">
                                                    <i class="bi <?php echo esc_attr( $activity_icon ); ?> text-white"></i>
                                                </div>
                                                <div class="activity-content flex-grow-1">
                                                    <h6 class="mb-1 activity-title">
                                                        <?php 
                                                            $_editlink = '';
                                                            if ( $is_customer ) {
                                                                $_editlink = add_query_arg( array( 'addms_viewjob' => 'yes', 'wc_case_number' => $_case_number, 'screen' => 'print-screen', 'job_id' => $job_id, 'order_id' => $job_id, 'data-security' => wp_create_nonce( 'wcrb_nonce_printscreen' ), 'rbtemplate' => 'customer_job' ), get_the_permalink( $_mainpage ) );
                                                            } else {
                                                                $_editlink = add_query_arg( array( 'screen' => 'edit-job', 'job_id' => $job_id ), get_the_permalink( $_mainpage ) );
                                                            }
                                                        ?>
                                                        <a href="<?php echo esc_url( $_editlink ); ?>" class="text-decoration-none">
                                                            <?php echo esc_html( $name ); ?>
                                                        </a>
                                                    </h6>
                                                    <?php
                                                        /*
                                                         * The detail line is stored history text (often an email
                                                         * subject or a change description). It is shown as written:
                                                         * the stylesheet used to force this block to uppercase,
                                                         * which made every log line shout.
                                                         */
                                                    ?>
                                                    <p class="text-strong activity-detail">
                                                        <?php
                                                            $_change_detail = $history_logs->return_change_detail_by_field( $change_detail, $field, $type ); 
                                                            echo wp_kses( $_change_detail, $allowedHTML );
                                                        ?>
                                                    </p>
                                                    <p class="text-muted mb-1">
                                                        <?php echo esc_html($device_display); ?> 
                                                        (<?php echo esc_html__('Job #', 'computer-repair-shop') . ' ' . esc_html($formatted_job_number); ?>)
                                                    </p>
                                                    <small class="text-muted">
                                                        <?php echo esc_html($time_ago); ?> 
                                                        <?php if ($user_name && !$is_customer) : ?>
                                                            • <?php echo esc_html__('by', 'computer-repair-shop') . ' ' . esc_html($user_name); ?>
                                                        <?php endif; ?>
                                                    </small>
                                                </div>
                                                <div class="activity-badge">
                                                    <span class="badge bg-<?php echo esc_attr($activity_color); ?>">
                                                        <?php echo esc_html($badge_text); ?>
                                                    </span>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else : ?>
                                        <div class="text-center py-4">
                                            <i class="bi bi-activity display-4 text-muted mb-3"></i>
                                            <h6 class="text-muted"><?php echo esc_html__('No Recent Activity', 'computer-repair-shop'); ?></h6>
                                            <p class="small text-muted"><?php echo esc_html__('Your jobs will show updates here', 'computer-repair-shop'); ?></p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div><!-- Recent Activity ends /-->
            </div>
        </div>

        <!-- Right Column (4 columns) -->
        <div class="col-xl-4">
            <div class="row g-4">
                <!-- Priority Jobs -->
                <div class="col-12">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="card-title mb-0"><?php echo esc_html__( 'Priority Jobs', 'computer-repair-shop' ); ?></h5>
                            <span class="badge bg-danger"><?php echo esc_html__( 'High Priority', 'computer-repair-shop' ); ?></span>
                        </div>
                        <div class="card-body p-0">
                            <div class="priority-jobs-list wcrb-scroll-area wcrb-scroll-md">
                                <?php
                                // Get current user info for filtering
                                $current_user = wp_get_current_user();
                                $user_id = $current_user->ID;
                                $user_roles = $current_user->roles;
                                
                                $is_administrator = in_array('administrator', $user_roles);
                                $is_store_manager = in_array('store_manager', $user_roles);
                                $is_technician = in_array('technician', $user_roles);
                                $is_customer = in_array('customer', $user_roles);
                                
                                // Get job status settings
                                $job_status_delivered = (!empty(get_option('wcrb_job_status_delivered'))) ? get_option('wcrb_job_status_delivered') : 'delivered';
                                $job_status_cancelled = (!empty(get_option('wcrb_job_status_cancelled'))) ? get_option('wcrb_job_status_cancelled') : 'cancelled';
                                
                                // Build meta query for priority jobs
                                $priority_meta_query = array(
                                    'relation' => 'OR',
                                    array(
                                        'key'     => '_wc_job_priority',
                                        'value'   => 'urgent',
                                        'compare' => '=',
                                    ),
                                    array(
                                        'key'     => '_wc_job_priority',
                                        'value'   => 'high',
                                        'compare' => '=',
                                    )
                                );
                                
                                // Build user-specific conditions.
                                // Fail closed: only the four known roles see the card, and
                                // only administrator / store manager see every job. Any other
                                // role (e.g. subscriber) gets no rows.
                                $user_meta_query   = array();
                                $show_priority_jobs = true;

                                if ($is_administrator || $is_store_manager) {
                                    // Admin and Store Manager see all priority jobs.
                                } elseif ($is_technician) {
                                    // Technician sees priority jobs assigned to them
                                    $user_meta_query[] = array(
                                        'relation' => 'OR',
                                        array(
                                            'key' => '_technician',
                                            'value' => $user_id,
                                            'compare' => '=',
                                            'type' => 'NUMERIC'
                                        ),
                                        array(
                                            'key' => '_technician',
                                            'value' => $user_id,
                                            'compare' => 'LIKE'
                                        )
                                    );
                                } elseif ($is_customer) {
                                    // Customer only sees their own priority jobs
                                    $user_meta_query[] = array(
                                        'key' => '_customer',
                                        'value' => $user_id,
                                        'compare' => '=',
                                        'type' => 'NUMERIC'
                                    );
                                } else {
                                    // Unknown role: never fall through to the all-jobs scope.
                                    $show_priority_jobs = false;
                                }
                                
                                // Exclude cancelled and delivered jobs
                                $status_meta_query = array(
                                    'relation' => 'AND',
                                    array(
                                        'key' => '_wc_order_status',
                                        'value' => $job_status_cancelled,
                                        'compare' => '!='
                                    ),
                                    array(
                                        'key' => '_wc_order_status',
                                        'value' => $job_status_delivered,
                                        'compare' => '!='
                                    )
                                );
                                
                                // Build the complete query args
                                $args = array(
                                    'post_type' => 'rep_jobs',
                                    'posts_per_page' => 4, // Reduced to 4 for better fit
                                    'post_status' => array('publish', 'pending', 'draft', 'private', 'future'),
                                    'meta_query' => array(
                                        'relation' => 'AND',
                                        $priority_meta_query,
                                        $status_meta_query
                                    ),
                                    'meta_key' => '_wc_job_priority',
                                    'orderby' => array(
                                        'meta_value' => 'DESC', // Sort by priority (urgent > high)
                                        'date' => 'ASC' // Then by oldest first
                                    )
                                );
                                
                                // Add user-specific conditions for every non-staff role.
                                if ( ! empty( $user_meta_query ) ) {
                                    $args['meta_query'][] = $user_meta_query;
                                }
                                
                                // Roles outside the allow-list get no rows at all.
                                $priority_jobs_query = $show_priority_jobs ? new WP_Query($args) : new WP_Query( array( 'post_type' => 'rep_jobs', 'post__in' => array( 0 ) ) );
                                
                                if ($priority_jobs_query->have_posts()) :
                                    $priority_count = 0;
                                    while ($priority_jobs_query->have_posts()) : $priority_jobs_query->the_post();
                                        $job_id = get_the_ID();
                                        $priority_count++;
                                        
                                        // Get job data
                                        $jobs_manager = WCRB_JOBS_MANAGER::getInstance();
                                        $job_data = $jobs_manager->get_job_display_data($job_id);
                                        $_job_id = (!empty($job_data['formatted_job_number'])) ? $job_data['formatted_job_number'] : $job_id;
                                        
                                        // Get job priority
                                        $priority = get_post_meta($job_id, '_wc_job_priority', true);
                                        $priority_label = '';
                                        $priority_badge_class = '';
                                        
                                        switch($priority) {
                                            case 'urgent':
                                                $priority_label = esc_html__('Urgent', 'computer-repair-shop');
                                                $priority_badge_class = 'bg-danger';
                                                break;
                                            case 'high':
                                                $priority_label = esc_html__('High', 'computer-repair-shop');
                                                $priority_badge_class = 'bg-warning';
                                                break;
                                            case 'medium':
                                                $priority_label = esc_html__('Medium', 'computer-repair-shop');
                                                $priority_badge_class = 'bg-info';
                                                break;
                                            case 'normal':
                                                $priority_label = esc_html__('Normal', 'computer-repair-shop');
                                                $priority_badge_class = 'bg-primary';
                                                break;
                                            case 'low':
                                                $priority_label = esc_html__('Low', 'computer-repair-shop');
                                                $priority_badge_class = 'bg-secondary';
                                                break;
                                            default:
                                                $priority_label = esc_html__('Normal', 'computer-repair-shop');
                                                $priority_badge_class = 'bg-primary';
                                        }
                                        
                                        // Get job status
                                        $status = get_post_meta($job_id, '_wc_order_status', true);
                                        $status_label = $status;
                                        $status_badge_class = 'bg-secondary';
                                        
                                        // Simple status badge mapping
                                        if ($status === $job_status_delivered) {
                                            $status_badge_class = 'bg-success';
                                        } elseif ($status === $job_status_cancelled) {
                                            $status_badge_class = 'bg-danger';
                                        } else {
                                            // All other statuses are active
                                            $status_badge_class = 'bg-warning';
                                        }
                                        $device_name = get_the_title();
                                        
                                        // Truncate device name for display
                                        $max_length = 20;
                                        $device_display = $_case_number = $device_name;
                                        
                                        // Get customer name
                                        $customer_id = get_post_meta($job_id, '_customer', true);
                                        $customer_name = '';
                                        
                                        if ($customer_id) {
                                            $customer = get_user_by('ID', $customer_id);
                                            if ($customer) {
                                                $customer_name = $customer->display_name;
                                            }
                                        }
                                        
                                        // Get pickup date
                                        $pickup_date = get_post_meta($job_id, '_pickup_date', true);
                                        $formatted_date = '';
                                        
                                        if ($pickup_date) {
                                            $formatted_date = date_i18n(get_option('date_format'), strtotime($pickup_date));
                                        }
                                        ?>
                                        
                                        <div class="priority-job-item p-3 border-bottom <?php echo ($priority === 'urgent') ? 'urgent-job' : ''; ?>">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div class="flex-grow-1 me-2 min-w-0">
                                                    <h6 class="mb-1 wcrb-item-title">
                                                        <?php
                                                            $_editlink = '';
                                                            if ( $is_customer ) {
                                                                $_editlink = add_query_arg( array( 'addms_viewjob' => 'yes', 'wc_case_number' => $_case_number, 'screen' => 'print-screen', 'job_id' => $job_id, 'order_id' => $job_id, 'data-security' => wp_create_nonce( 'wcrb_nonce_printscreen' ), 'rbtemplate' => 'customer_job' ), get_the_permalink( $_mainpage ) );
                                                            } else {
                                                                $_editlink = add_query_arg( array( 'screen' => 'edit-job', 'job_id' => $job_id ), get_the_permalink( $_mainpage ) );
                                                            }
                                                        ?>
                                                        <a href="<?php echo esc_url( $_editlink ); ?>" class="text-decoration-none text-truncate d-block" title="<?php echo esc_attr($device_name); ?>">
                                                            <?php echo esc_html($device_display); ?>
                                                        </a>
                                                    </h6>
                                                    <div class="small text-muted">
                                                        <?php if ($customer_name && !$is_customer) : ?>
                                                            <div class="text-truncate wcrb-meta-text" title="<?php echo esc_attr($customer_name); ?>">
                                                                <?php echo esc_html__('C:', 'computer-repair-shop') . ' ' . esc_html($customer_name); ?>
                                                            </div>
                                                        <?php endif; ?>
                                                        <div class="wcrb-meta-text"><?php echo esc_html__('Job #:', 'computer-repair-shop') . ' ' . esc_html($_job_id); ?></div>
                                                        <?php if ($formatted_date) : ?>
                                                            <div class="wcrb-meta-text"><?php echo esc_html__('Pickup:', 'computer-repair-shop') . ' ' . esc_html($formatted_date); ?></div>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                                <div class="flex-shrink-0 text-end wcrb-badge-stack">
                                                    <div class="mb-1">
                                                        <span class="badge <?php echo esc_attr($priority_badge_class); ?>" wcrb-badge-xs>
                                                            <?php echo esc_html($priority_label); ?>
                                                        </span>
                                                    </div>
                                                    <div>
                                                        <small class="badge <?php echo esc_attr($status_badge_class); ?>" wcrb-badge-xxs>
                                                            <?php echo esc_html(ucfirst($status_label)); ?>
                                                        </small>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <?php if ($priority === 'urgent') : ?>
                                                <div class="urgent-alert mt-1">
                                                    <small class="text-danger d-flex align-items-center wcrb-meta-text">
                                                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                                                        <?php echo esc_html__('Urgent', 'computer-repair-shop'); ?>
                                                    </small>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        
                                    <?php endwhile; ?>
                                    
                                    <?php if ($priority_count < 4) : ?>
                                        <div class="text-center text-muted p-3">
                                            <small class="wcrb-meta-text">
                                                <i class="bi bi-check-circle me-1"></i>
                                                <?php
                                                echo esc_html( sprintf(
                                                    /* translators: %d: number of priority jobs */ esc_html__( '%d priority job(s)', 'computer-repair-shop' ),
                                                    (int) $priority_count
                                                ) );
                                                ?>
                                            </small>
                                        </div>
                                    <?php endif; ?>
                                    
                                <?php else : ?>
                                    <div class="text-center p-4">
                                        <i class="bi bi-check-circle display-6 text-success mb-2"></i>
                                        <h6 class="text-muted wcrb-item-title"><?php echo esc_html__('No Priority Jobs', 'computer-repair-shop'); ?></h6>
                                        <p class="small text-muted wcrb-meta-text"><?php echo esc_html__('All jobs at normal priority', 'computer-repair-shop'); ?></p>
                                    </div>
                                <?php endif; ?>
                                
                                <?php wp_reset_postdata(); ?>
                            </div>
                            
                            <?php if ($priority_jobs_query->found_posts > 4) : ?>
                                <div class="card-footer text-center pt-2 pb-2">
                                    <?php $_mainpageurl = get_the_permalink( $_mainpage );
                                          $_mainpageurl = add_query_arg( array( 'screen' => 'jobs', 'wc_job_priority' => 'urgent' ), $_mainpageurl ); ?>
                                    <a href="<?php echo esc_url( $_mainpageurl ); ?>" class="btn btn-sm btn-outline-danger">
                                        <i class="bi bi-list-ul me-1"></i>
                                        <?php
                                        echo esc_html( sprintf(
                                            /* translators: %d: number of priority jobs */ esc_html__( 'View All (%d)', 'computer-repair-shop' ),
                                            (int) $priority_jobs_query->found_posts
                                        ) );
                                        ?>
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Upcoming Appointments -->
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0"><?php echo esc_html__( 'Upcoming Appointments', 'computer-repair-shop' ); ?></h5>
                        </div>
                        <div class="card-body p-0">
                            <div class="appointment-list wcrb-scroll-area">
                                <?php
                                // Get current user and their role
                                $current_user = wp_get_current_user();
                                $user_id = $current_user->ID;
                                $user_roles = $current_user->roles;
                                
                                // Initialize appointments manager
                                $appointments_manager = WC_CR_APPOINTMENTS_MANAGEMENT();
                                
                                // Set up query arguments based on user role
                                $args = array(
                                    'limit' => 15,
                                    'orderby' => 'appointment_datetime',
                                    'order' => 'ASC',
                                    'start_date' => $appointments_manager->current_date('Y-m-d')
                                );
                                
                                // Filter appointments based on user role
                                if (in_array('technician', $user_roles)) {
                                    $args['technician_id'] = $user_id;
                                } elseif (in_array('customer', $user_roles) || in_array('subscriber', $user_roles)) {
                                    $args['customer_id'] = $user_id;
                                }
                                
                                // Get appointments
                                $appointments_data = $appointments_manager->get_appointments($args);
                                $appointments      = $appointments_data['appointments'];
                                
                                // Get appointment statuses for badge colors
                                $status_classes = array(
                                    'scheduled' => 'bg-primary',
                                    'confirmed' => 'bg-info',
                                    'in_progress' => 'bg-warning',
                                    'completed' => 'bg-success',
                                    'cancelled' => 'bg-danger',
                                    'no_show' => 'bg-secondary',
                                    'rescheduled' => 'bg-info'
                                );
                                
                                // Get appointment types
                                $appointment_types = $appointments_manager->get_appointment_types();
                                
                                if ( empty( $appointments ) ) : ?>
                                    <div class="text-center p-4 wcrb-empty-state">
                                        <i class="bi bi-calendar-x display-6 text-muted mb-2" aria-hidden="true"></i>
                                        <p class="text-muted mb-0"><?php echo esc_html__('No upcoming appointments found.', 'computer-repair-shop'); ?></p>
                                    </div>
                                <?php else : 
                                    foreach ($appointments as $appointment) : 
                                        // Get appointment date and time
                                        $appointment_date = isset($appointment->appointment_date) ? $appointment->appointment_date : '';
                                        $appointment_time = isset($appointment->appointment_time) ? $appointment->appointment_time : '';

                                        /*
                                         * The appointment date is a plain Y-m-d calendar date in
                                         * site-local terms, so compare it as a string against
                                         * the site's own "today"/"tomorrow". Building
                                         * timestamps here mixed local-shifted values with
                                         * UTC instants and shifted the badges by a day
                                         * whenever the site's UTC offset was not zero.
                                         */
                                        $appointment_date_for_comparison = substr( (string) $appointment_date, 0, 10 );

                                        // current_time('Y-m-d') is already the site-timezone date.
                                        $today_formatted = current_time( 'Y-m-d' );

                                        // A plain calendar step: no timezone is involved in Y-m-d math.
                                        $tomorrow_formatted = gmdate( 'Y-m-d', strtotime( $today_formatted . ' +1 day' ) );

                                        // Days from today, counted on calendar dates (today = 0).
                                        $days_diff = ( strtotime( $appointment_date_for_comparison ) - strtotime( $today_formatted ) ) / DAY_IN_SECONDS;

                                        // Determine date badge
                                        if ($appointment_date_for_comparison === $today_formatted) {
                                            $date_badge = __('Today', 'computer-repair-shop');
                                            $badge_class = 'bg-warning';
                                        } elseif ($appointment_date_for_comparison === $tomorrow_formatted) {
                                            $date_badge = __('Tomorrow', 'computer-repair-shop');
                                            $badge_class = 'bg-primary';
                                        } elseif ($days_diff <= 7) {
                                            // Within next week: show the localized weekday name.
                                            // mysql2date() reads the Y-m-d as a site-local date.
                                            $date_badge = mysql2date('l', $appointment_date_for_comparison . ' 00:00:00');
                                            $badge_class = 'bg-info';
                                        } else {
                                            // Show the date in the site's configured date format.
                                            $date_badge = mysql2date(get_option('date_format', 'F j, Y'), $appointment_date_for_comparison . ' 00:00:00');
                                            $badge_class = 'bg-secondary';
                                        }
                                        
                                        // Get customer details from the appointment object
                                        $customer_name = isset($appointment->customer_name) ? $appointment->customer_name : '';
                                        $customer_id = isset($appointment->customer_id) ? $appointment->customer_id : 0;
                                        
                                        // Get customer phone and address from user meta
                                        $customer_phone = '';
                                        $customer_address = '';
                                        if ($customer_id) {
                                            // Get customer phone
                                            $customer_phone = get_user_meta($customer_id, 'billing_phone', true);
                                            
                                            // Build customer address
                                            $address_1 = get_user_meta($customer_id, 'billing_address_1', true);
                                            $city = get_user_meta($customer_id, 'billing_city', true);
                                            $state = get_user_meta($customer_id, 'billing_state', true);
                                            $postcode = get_user_meta($customer_id, 'billing_postcode', true);
                                            $country = get_user_meta($customer_id, 'billing_country', true);
                                            
                                            $address_parts = array();
                                            if (!empty($address_1)) $address_parts[] = $address_1;
                                            if (!empty($city)) $address_parts[] = $city;
                                            if (!empty($state)) $address_parts[] = $state;
                                            if (!empty($postcode)) $address_parts[] = $postcode;
                                            if (!empty($country)) $address_parts[] = $country;
                                            
                                            $customer_address = implode(', ', $address_parts);
                                        }
                                        
                                        // Get job number and title
                                        $job_number = '';
                                        $service_title = __('Service Appointment', 'computer-repair-shop');
                                        
                                        if (isset($appointment->job_id) && $appointment->job_id) {
                                            // Get job manager instance
                                            $jobs_manager = WCRB_JOBS_MANAGER::getInstance();
                                            $job_data = $jobs_manager->get_job_display_data($appointment->job_id);
                                            
                                            // Get formatted job number
                                            $job_number = !empty($job_data['formatted_job_number']) ? $job_data['formatted_job_number'] : '#' . $appointment->job_id;
                                            
                                            // Get job title
                                            $job_title = isset($appointment->job_title) ? $appointment->job_title : '';
                                            $service_title = !empty($job_title) ? wp_trim_words($job_title, 3) : __('Service Appointment', 'computer-repair-shop');
                                        }
                                        
                                        // Build address - Priority: location_details > customer address
                                        $display_address = '';
                                        $maps_address = '';
                                        
                                        // First, check if there's location details in the appointment
                                        if (isset($appointment->location_details) && !empty($appointment->location_details)) {
                                            $display_address = nl2br(esc_html($appointment->location_details));
                                            $maps_address = $appointment->location_details;
                                        } 
                                        // If no location details, use customer address
                                        elseif (!empty($customer_address)) {
                                            $display_address = esc_html($customer_address);
                                            $maps_address = $customer_address;
                                        }
                                        
                                        // Determine if we need a map (only for pickup and onsite appointments)
                                        $show_map = false;
                                        $maps_url = '';
                                        
                                        if (isset($appointment->appointment_type) && in_array($appointment->appointment_type, array('pickup', 'onsite')) && !empty($maps_address)) {
                                            $show_map = true;
                                            $encoded_address = urlencode($maps_address);
                                            $maps_url = "https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3024.2219901290355!2d-74.00369368400567!3d40.71312937933185!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x0%3A0x0!2zNDDCsDQyJzQ3LjMiTiA3NMKwMDAnMTMyJX!5e0!3m2!1sen!2sus!4v1616459198448!5m2!1sen!2sus&q=" . $encoded_address;
                                        }
                                        
                                        // Status badge
                                        $appointment_status = isset($appointment->status) ? $appointment->status : 'scheduled';
                                        $status_badge = isset($status_classes[$appointment_status]) ? $status_classes[$appointment_status] : 'bg-secondary';
                                        $status_display = $appointment_status;
                                        if (function_exists('wcrb_get_appointment_status_text')) {
                                            $status_display = wcrb_get_appointment_status_text($appointment_status);
                                        }
                                        
                                        // Format appointment time for display - DO NOT apply timezone offset to time
                                        $appointment_time_display = '';
                                        if (!empty($appointment_time)) {
                                            // Simply use the stored time as-is (it's already in the correct timezone)
                                            $appointment_time_display = $appointment_time;
                                        }
                                        
                                        // Get appointment link
                                        $appointment_link = '';
                                        if (isset($appointment->appointment_id) && $appointment->appointment_id) {
                                            $_myaccount_page = get_option('wc_rb_my_account_page_id');
                                            if ($_myaccount_page) {
                                                $theurl = get_permalink($_myaccount_page);
                                                $appointment_link = add_query_arg(
                                                    array(
                                                        'screen' => 'appointments',
                                                        'appointment_id' => $appointment->appointment_id
                                                    ), 
                                                    $theurl
                                                );
                                            }
                                        }
                                        ?>
                                        
                                        <?php
                                            /*
                                             * One date badge (the old markup rendered two: one for
                                             * small and one for large screens with `d-block` /
                                             * `d-none d-lg-block`, so phones showed both). Badges use
                                             * the dashboard scale -- no inline font sizes.
                                             */
                                        ?>
                                        <!-- Appointment Item -->
                                        <div class="appointment-item p-3 border-bottom">
                                            <div class="row g-2">
                                                <!-- Left Column: Appointment Details -->
                                                <div class="col-lg-8 <?php echo $show_map ? 'col-md-7' : 'col-12'; ?>">
                                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                                        <div class="min-w-0">
                                                            <?php if (!empty($appointment_link) && isset($appointment->appointment_number)) : ?>
                                                                <h6 class="appointment-title mb-1">
                                                                    <a href="<?php echo esc_url($appointment_link); ?>" class="text-decoration-none">
                                                                        <?php echo esc_html($service_title); ?>
                                                                    </a>
                                                                </h6>
                                                            <?php else : ?>
                                                                <h6 class="appointment-title mb-1"><?php echo esc_html($service_title); ?></h6>
                                                            <?php endif; ?>
                                                            <div class="appointment-meta d-flex align-items-center flex-wrap">
                                                                <?php if (!empty($job_number)) : ?>
                                                                    <small class="text-muted me-2">
                                                                        <i class="bi bi-briefcase me-1" aria-hidden="true"></i>
                                                                        <?php echo esc_html__('Job', 'computer-repair-shop') . ' #' . esc_html($job_number); ?>
                                                                    </small>
                                                                <?php endif; ?>
                                                                <?php if (isset($appointment->appointment_type) && isset($appointment_types[$appointment->appointment_type])) : ?>
                                                                    <small class="text-muted me-2">
                                                                        <i class="bi bi-calendar-check me-1" aria-hidden="true"></i>
                                                                        <?php echo esc_html($appointment_types[$appointment->appointment_type]); ?>
                                                                    </small>
                                                                <?php endif; ?>
                                                                <?php if (isset($appointment->appointment_number) && !empty($appointment->appointment_number)) : ?>
                                                                    <small class="text-muted">
                                                                        <i class="bi bi-hash me-1" aria-hidden="true"></i>
                                                                        <?php 
                                                                        if (!empty($appointment_link)) {
                                                                            echo '<a href="' . esc_url($appointment_link) . '" class="text-decoration-none">' . esc_html($appointment->appointment_number) . '</a>';
                                                                        } else {
                                                                            echo esc_html($appointment->appointment_number);
                                                                        }
                                                                        ?>
                                                                    </small>
                                                                <?php endif; ?>
                                                            </div>
                                                        </div>
                                                        <div class="appointment-badges d-flex flex-column align-items-end gap-1 flex-shrink-0">
                                                            <span class="badge <?php echo esc_attr($badge_class); ?>">
                                                                <?php echo esc_html($date_badge); ?>
                                                            </span>
                                                            <span class="badge <?php echo esc_attr($status_badge); ?>">
                                                                <?php echo esc_html($status_display); ?>
                                                            </span>
                                                        </div>
                                                    </div>
                                                    
                                                    <!-- Full formatted date -->
                                                    <small class="text-muted d-block mb-1">
                                                        <i class="bi bi-calendar-event me-1" aria-hidden="true"></i>
                                                        <?php echo esc_html( mysql2date( get_option('date_format', 'F j, Y'), $appointment_date_for_comparison . ' 00:00:00' ) ); ?>
                                                    </small>
                                                    
                                                    <?php if (!empty($appointment_time_display)) : ?>
                                                        <small class="text-muted d-block mb-2">
                                                            <i class="bi bi-clock me-1" aria-hidden="true"></i>
                                                            <?php echo esc_html($appointment_time_display); ?>
                                                        </small>
                                                    <?php endif; ?>
                                                    
                                                    <!-- Customer Address -->
                                                    <?php if (!empty($display_address)) : ?>
                                                        <div class="customer-address mb-2">
                                                            <small class="text-muted d-flex align-items-start">
                                                                <i class="bi bi-geo-alt me-1 mt-1" aria-hidden="true"></i>
                                                                <span><?php echo esc_html( $display_address ); ?></span>
                                                            </small>
                                                        </div>
                                                    <?php endif; ?>
                                                    
                                                    <!-- Customer Info -->
                                                    <?php if (!empty($customer_name)) : ?>
                                                        <div class="customer-info">
                                                            <small class="text-muted d-flex align-items-center flex-wrap">
                                                                <i class="bi bi-person me-1" aria-hidden="true"></i>
                                                                <?php echo esc_html($customer_name); ?>
                                                                <?php if (!empty($customer_phone)) : ?>
                                                                    <span class="mx-1">•</span>
                                                                    <i class="bi bi-telephone me-1" aria-hidden="true"></i>
                                                                    <?php echo esc_html($customer_phone); ?>
                                                                <?php endif; ?>
                                                            </small>
                                                        </div>
                                                    <?php endif; ?>
                                                    
                                                    <!-- Technician Info (for admin/manager views) -->
                                                    <?php if ((in_array('administrator', $user_roles) || in_array('store_manager', $user_roles)) && isset($appointment->technician_name) && !empty($appointment->technician_name)) : ?>
                                                        <div class="technician-info mt-1">
                                                            <small class="text-muted d-flex align-items-center">
                                                                <i class="bi bi-person-gear me-1" aria-hidden="true"></i>
                                                                <?php echo esc_html__('Tech:', 'computer-repair-shop'); ?> 
                                                                <?php echo esc_html($appointment->technician_name); ?>
                                                            </small>
                                                        </div>
                                                    <?php endif; ?>
                                                    
                                                    <!-- Notes -->
                                                    <?php if (isset($appointment->notes) && !empty($appointment->notes)) : ?>
                                                        <div class="appointment-notes mt-2">
                                                            <small class="text-muted d-flex align-items-start">
                                                                <i class="bi bi-sticky me-1 mt-1" aria-hidden="true"></i>
                                                                <span><?php echo nl2br(esc_html($appointment->notes)); ?></span>
                                                            </small>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                                
                                                <!-- Right Column: Map (only for pickup and onsite appointments) -->
                                                <?php if ($show_map) : ?>
                                                    <div class="col-lg-4 col-md-5 mt-2 mt-md-0">
                                                        <div class="appointment-map">
                                                            <!-- Google Maps Embed -->
                                                            <iframe 
                                                                src="<?php echo esc_url($maps_url); ?>" 
                                                                width="100%" 
                                                                height="150" 
                                                                style="border:0;" 
                                                                allowfullscreen="" 
                                                                loading="lazy" 
                                                                referrerpolicy="no-referrer-when-downgrade">
                                                            </iframe>
                                                        </div>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0"><?php echo esc_html__( 'Quick Actions', 'computer-repair-shop' ); ?></h5>
                        </div>
                        <div class="card-body">
                            <div class="d-grid gap-2">
                                <?php
                                    /*
                                     * Staff open the front-end editor with no job_id, which is the
                                     * "new job" route (class-wcrb-job-editor.php). Customers keep the
                                     * self-service booking screen.
                                     */
                                    $_jobURL = ( $role == 'administrator' || $role == 'store_manager' || $role == 'technician' )
                                        ? add_query_arg( array( 'screen' => 'edit-job' ), get_the_permalink( $_mainpage ) )
                                        : add_query_arg( array( 'screen' => 'book-my-device' ), get_the_permalink( $_mainpage ) );
                                ?>
                                <a class="btn btn-primary btn-sm" href="<?php echo esc_url( $_jobURL ); ?>">
                                    <i class="bi bi-plus-circle me-2"></i>
                                    <?php echo esc_html__( 'New Job', 'computer-repair-shop' ); ?>
                                </a>
                                <a class="btn btn-outline-primary btn-sm" href="<?php echo esc_url( add_query_arg( array( 'screen' => 'appointments' ), get_the_permalink( $_mainpage ) ) ); ?>">
                                    <i class="bi bi-calendar-plus me-2"></i>
                                    <?php echo esc_html__( 'Schedule Appointment', 'computer-repair-shop' ); ?>
                                </a>
                                <?php if ( $role == 'administrator' || $role == 'store_manager' || $role == 'technician' ) : ?>
                                <a class="btn btn-outline-success btn-sm" href="<?php echo esc_url( add_query_arg( array( 'screen' => 'edit-estimate' ), get_the_permalink( $_mainpage ) ) ); ?>">
                                    <i class="bi bi-file-text me-2"></i>
                                    <?php echo esc_html__( 'Create Estimate', 'computer-repair-shop' ); ?>
                                </a>
                                <a class="btn btn-outline-info btn-sm" href="<?php echo esc_url( add_query_arg( array( 'screen' => 'reports' ), get_the_permalink( $_mainpage ) ) ); ?>">
                                    <i class="bi bi-graph-up me-2"></i>
                                    <?php echo esc_html__( 'Generate Report', 'computer-repair-shop' ); ?>
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>