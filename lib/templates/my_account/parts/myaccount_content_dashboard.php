<?php
    defined( 'ABSPATH' ) || exit;
?>

<!-- Dashboard Content -->
<main class="dashboard-content container-fluid py-4">
    <!-- Stats Overview -->
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="card stats-card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title text-white-50 mb-2">Active Jobs</h6>
                            <h3 class="mb-0">8</h3>
                            <small class="text-white-50">+2 from last week</small>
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
                            <h6 class="card-title text-white-50 mb-2">Completed</h6>
                            <h3 class="mb-0">24</h3>
                            <small class="text-white-50">+5 this month</small>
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
                            <h6 class="card-title mb-2">Pending</h6>
                            <h3 class="mb-0">3</h3>
                            <small class="text-muted">-1 from yesterday</small>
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
                            <h6 class="card-title text-white-50 mb-2">Revenue</h6>
                            <h3 class="mb-0">$2,847</h3>
                            <small class="text-white-50">+12% this month</small>
                        </div>
                        <div class="stats-icon">
                            <i class="bi bi-currency-dollar display-6 opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Section -->
    <div class="row g-4 mb-4">
        <!-- Revenue Chart -->
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Revenue Analytics</h5>
                    <div class="btn-group btn-group-sm">
                        <button class="btn btn-outline-secondary active">Weekly</button>
                        <button class="btn btn-outline-secondary">Monthly</button>
                        <button class="btn btn-outline-secondary">Yearly</button>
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
                    <h5 class="card-title mb-0">Job Status</h5>
                </div>
                <div class="card-body">
                    <div class="chart-container">
                        <canvas id="jobStatusChart" height="250"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Additional Charts -->
    <div class="row g-4 mb-4">
        <!-- Device Types -->
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Device Types</h5>
                </div>
                <div class="card-body">
                    <div class="chart-container">
                        <canvas id="deviceTypeChart" height="200"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Performance Metrics -->
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Performance</h5>
                </div>
                <div class="card-body">
                    <div class="chart-container">
                        <canvas id="performanceChart" height="200"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Customer Satisfaction -->
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Satisfaction</h5>
                <div class="rating-display">
                    <span class="text-warning">
                        <i class="bi bi-star-fill"></i>
                        <i class="bi bi-star-fill"></i>
                        <i class="bi bi-star-fill"></i>
                        <i class="bi bi-star-fill"></i>
                        <i class="bi bi-star-half"></i>
                    </span>
                    <small class="text-muted ms-2">4.5/5</small>
                </div>
                </div>
                <div class="card-body">
                    <div class="satisfaction-stats">
                        <div class="d-flex justify-content-between mb-2">
                            <span>Excellent</span>
                            <span class="fw-bold">65%</span>
                        </div>
                        <div class="progress mb-3" style="height: 8px;">
                            <div class="progress-bar bg-success" style="width: 65%"></div>
                        </div>
                        
                        <div class="d-flex justify-content-between mb-2">
                            <span>Good</span>
                            <span class="fw-bold">25%</span>
                        </div>
                        <div class="progress mb-3" style="height: 8px;">
                            <div class="progress-bar bg-info" style="width: 25%"></div>
                        </div>
                        
                        <div class="d-flex justify-content-between mb-2">
                            <span>Average</span>
                            <span class="fw-bold">8%</span>
                        </div>
                        <div class="progress mb-3" style="height: 8px;">
                            <div class="progress-bar bg-warning" style="width: 8%"></div>
                        </div>
                        
                        <div class="d-flex justify-content-between mb-2">
                            <span>Poor</span>
                            <span class="fw-bold">2%</span>
                        </div>
                        <div class="progress" style="height: 8px;">
                            <div class="progress-bar bg-danger" style="width: 2%"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activity & Quick Actions -->
    <div class="row g-4">
        <!-- Recent Activity -->
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Recent Activity</h5>
                    <a href="#" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="card-body">
                    <div class="activity-timeline">
                        <div class="activity-item d-flex mb-3">
                            <div class="activity-icon bg-success rounded-circle p-2 me-3">
                                <i class="bi bi-check-circle text-white"></i>
                            </div>
                            <div class="activity-content flex-grow-1">
                                <h6 class="mb-1">Laptop Repair Completed</h6>
                                <p class="text-muted mb-1">MacBook Pro screen replacement finished successfully</p>
                                <small class="text-muted">2 hours ago</small>
                            </div>
                            <div class="activity-badge">
                                <span class="badge bg-success">Completed</span>
                            </div>
                        </div>
                        
                        <div class="activity-item d-flex mb-3">
                            <div class="activity-icon bg-warning rounded-circle p-2 me-3">
                                <i class="bi bi-clock text-white"></i>
                            </div>
                            <div class="activity-content flex-grow-1">
                                <h6 class="mb-1">Phone Diagnostic In Progress</h6>
                                <p class="text-muted mb-1">iPhone 14 battery replacement diagnosis</p>
                                <small class="text-muted">4 hours ago</small>
                            </div>
                            <div class="activity-badge">
                                <span class="badge bg-warning">In Progress</span>
                            </div>
                        </div>
                        
                        <div class="activity-item d-flex mb-3">
                            <div class="activity-icon bg-info rounded-circle p-2 me-3">
                                <i class="bi bi-currency-dollar text-white"></i>
                            </div>
                            <div class="activity-content flex-grow-1">
                                <h6 class="mb-1">Payment Received</h6>
                                <p class="text-muted mb-1">Tablet repair payment of $249 processed</p>
                                <small class="text-muted">1 day ago</small>
                            </div>
                            <div class="activity-badge">
                                <span class="badge bg-info">Paid</span>
                            </div>
                        </div>
                        
                        <div class="activity-item d-flex">
                            <div class="activity-icon bg-primary rounded-circle p-2 me-3">
                                <i class="bi bi-calendar-plus text-white"></i>
                            </div>
                            <div class="activity-content flex-grow-1">
                                <h6 class="mb-1">New Appointment Scheduled</h6>
                                <p class="text-muted mb-1">Gaming PC maintenance scheduled for tomorrow</p>
                                <small class="text-muted">2 days ago</small>
                            </div>
                            <div class="activity-badge">
                                <span class="badge bg-primary">Scheduled</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Quick Actions</h5>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <button class="btn btn-primary btn-lg">
                            <i class="bi bi-plus-circle me-2"></i>
                            New Job
                        </button>
                        <button class="btn btn-outline-primary">
                            <i class="bi bi-calendar-plus me-2"></i>
                            Schedule Appointment
                        </button>
                        <button class="btn btn-outline-success">
                            <i class="bi bi-file-text me-2"></i>
                            Create Estimate
                        </button>
                        <button class="btn btn-outline-info">
                            <i class="bi bi-graph-up me-2"></i>
                            Generate Report
                        </button>
                        <button class="btn btn-outline-warning">
                            <i class="bi bi-clock-history me-2"></i>
                            View Timeline
                        </button>
                    </div>
                </div>
            </div>

            <!-- Upcoming Appointments -->
            <div class="card mt-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">Upcoming Appointments</h5>
                </div>
                <div class="card-body">
                    <div class="appointment-list">
                        <div class="appointment-item border-bottom pb-3 mb-3">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h6 class="mb-1">Laptop Diagnostic</h6>
                                    <small class="text-muted">Dell Inspiron 15</small>
                                </div>
                                <span class="badge bg-primary">Tomorrow</span>
                            </div>
                            <small class="text-muted">10:00 AM - 11:30 AM</small>
                        </div>
                        <div class="appointment-item">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h6 class="mb-1">Phone Screen Repair</h6>
                                    <small class="text-muted">Samsung Galaxy S23</small>
                                </div>
                                <span class="badge bg-info">In 2 days</span>
                            </div>
                            <small class="text-muted">2:00 PM - 3:00 PM</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>