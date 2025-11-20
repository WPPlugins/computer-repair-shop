<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Repair Shop - Dashboard</title>
    <!-- Bootstrap 5 CSS - WordPress.org compatible -->
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons - MIT License -->
    <link rel="stylesheet" href="css/bootstrap-icons.min.css">
    <!-- Chart.js - MIT License -->
    <script src="js/chart.js"></script>
    <!-- Custom CSS -->
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dark-mode.css" id="dark-mode-css" disabled>
</head>
<body>
    <div class="dashboard-wrapper">
        <!-- Sidebar -->
        <nav class="sidebar bg-dark text-white" id="sidebar">
            <div class="sidebar-header p-3 border-bottom border-secondary">
                <div class="d-flex align-items-center">
                    <div class="logo-icon bg-primary rounded-circle p-2 me-3">
                        <i class="bi bi-tools text-white"></i>
                    </div>
                    <div>
                        <h5 class="mb-0 fw-bold">Repair Shop Pro</h5>
                        <small class="text-muted">Dashboard</small>
                    </div>
                </div>
            </div>

            <div class="sidebar-nav p-3">
                <ul class="nav nav-pills flex-column">
                    <li class="nav-item">
                        <a href="#" class="nav-link active text-white">
                            <i class="bi bi-speedometer2 me-2"></i>
                            Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="#" class="nav-link text-white-50">
                            <i class="bi bi-briefcase me-2"></i>
                            My Jobs
                            <span class="badge bg-danger ms-2">12</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="#" class="nav-link text-white-50">
                            <i class="bi bi-laptop me-2"></i>
                            My Devices
                            <span class="badge bg-primary ms-2">5</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="#" class="nav-link text-white-50">
                            <i class="bi bi-file-text me-2"></i>
                            Estimates
                            <span class="badge bg-warning ms-2">3</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="#" class="nav-link text-white-50">
                            <i class="bi bi-credit-card me-2"></i>
                            Payments
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="#" class="nav-link text-white-50">
                            <i class="bi bi-calendar-check me-2"></i>
                            Appointments
                            <span class="badge bg-info ms-2">2</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="#" class="nav-link text-white-50">
                            <i class="bi bi-graph-up me-2"></i>
                            Reports
                        </a>
                    </li>
                    <li class="nav-item mt-3">
                        <a href="#" class="nav-link text-white-50">
                            <i class="bi bi-person me-2"></i>
                            Profile
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="#" class="nav-link text-white-50">
                            <i class="bi bi-gear me-2"></i>
                            Settings
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="#" class="nav-link text-white-50">
                            <i class="bi bi-question-circle me-2"></i>
                            Support
                        </a>
                    </li>
                </ul>
            </div>
        </nav>

        <!-- Main Content -->
        <div class="main-content" id="main-content">
            <!-- Top Bar -->
            <header class="top-bar bg-white shadow-sm border-bottom">
                <div class="container-fluid">
                    <div class="row align-items-center py-2">
                        <div class="col-md-6">
                            <button class="btn btn-outline-secondary btn-sm me-2 d-md-none" id="sidebarToggle">
                                <i class="bi bi-list"></i>
                            </button>
                            <h4 class="mb-0 text-dark">Dashboard Overview</h4>
                        </div>
                        <div class="col-md-6 text-end">
                            <div class="d-flex align-items-center justify-content-end gap-2">
                                <!-- Fullscreen Toggle -->
                                <button class="btn btn-outline-secondary btn-sm" id="fullscreenToggle" title="Toggle Fullscreen">
                                    <i class="bi bi-arrows-fullscreen"></i>
                                </button>
                                
                                <!-- Dark/Light Mode Toggle -->
                                <div class="dropdown">
                                    <button class="btn btn-outline-secondary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                        <i class="bi bi-palette"></i> Theme
                                    </button>
                                    <ul class="dropdown-menu">
                                        <li><a class="dropdown-item theme-option" data-theme="light" href="#">
                                            <i class="bi bi-sun me-2"></i>Light Mode
                                        </a></li>
                                        <li><a class="dropdown-item theme-option" data-theme="dark" href="#">
                                            <i class="bi bi-moon me-2"></i>Dark Mode
                                        </a></li>
                                        <li><a class="dropdown-item theme-option" data-theme="auto" href="#">
                                            <i class="bi bi-circle-half me-2"></i>Auto
                                        </a></li>
                                    </ul>
                                </div>

                                <!-- Notifications -->
                                <div class="dropdown">
                                    <button class="btn btn-outline-secondary btn-sm position-relative" data-bs-toggle="dropdown">
                                        <i class="bi bi-bell"></i>
                                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                            3
                                        </span>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li><h6 class="dropdown-header">Notifications</h6></li>
                                        <li><a class="dropdown-item" href="#">New job assigned</a></li>
                                        <li><a class="dropdown-item" href="#">Payment received</a></li>
                                        <li><a class="dropdown-item" href="#">Device repair completed</a></li>
                                    </ul>
                                </div>

                                <!-- User Menu -->
                                <div class="dropdown">
                                    <button class="btn btn-outline-secondary btn-sm dropdown-toggle d-flex align-items-center" data-bs-toggle="dropdown">
                                        <div class="user-avatar bg-primary rounded-circle me-2 d-flex align-items-center justify-content-center" style="width: 24px; height: 24px;">
                                            <small class="text-white fw-bold">JD</small>
                                        </div>
                                        John Doe
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li><a class="dropdown-item" href="#"><i class="bi bi-person me-2"></i>Profile</a></li>
                                        <li><a class="dropdown-item" href="#"><i class="bi bi-gear me-2"></i>Settings</a></li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li><a class="dropdown-item text-danger" href="#"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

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
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="js/script.js"></script>
</body>
</html>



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
            <!-- Dashboard Content -->