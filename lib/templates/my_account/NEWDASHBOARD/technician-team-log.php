<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Time Logs - Repair Shop</title>
    <!-- Bootstrap 5 CSS -->
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="css/bootstrap-icons.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dark-mode.css" id="dark-mode-css" disabled>
    <style>
        .time-log-widget {
            border-radius: 12px;
            margin-bottom: 1.5rem;
        }
        .widget-header {
            border-bottom: 1px solid var(--bs-border-color);
            padding: 1rem 1.25rem;
            background: rgba(0,0,0,0.02);
        }
        .widget-body {
            padding: 1.25rem;
        }
        .time-entry {
            border-left: 4px solid var(--bs-primary);
            padding-left: 1rem;
            margin-bottom: 1rem;
            background: var(--bs-light);
            border-radius: 8px;
            padding: 1rem;
        }
        .time-entry.active {
            border-left-color: var(--bs-success);
            background: rgba(25, 135, 84, 0.05);
        }
        .time-entry.paused {
            border-left-color: var(--bs-warning);
            background: rgba(255, 193, 7, 0.05);
        }
        .timer-display {
            font-family: 'Courier New', monospace;
            font-size: 1.5rem;
            font-weight: bold;
            color: var(--bs-primary);
        }
        .stats-card {
            border-radius: 12px;
            transition: transform 0.2s ease;
        }
        .stats-card:hover {
            transform: translateY(-2px);
        }
        .time-chart {
            height: 300px;
        }
        .log-table th {
            border-top: none;
            font-weight: 600;
            color: var(--bs-secondary);
        }
        .btn-timer {
            width: 100px;
            font-weight: 600;
        }
    </style>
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
                        <small class="text-muted">Time Tracking</small>
                    </div>
                </div>
            </div>

            <div class="sidebar-nav p-3">
                <ul class="nav nav-pills flex-column">
                    <li class="nav-item">
                        <a href="index.html" class="nav-link text-white-50">
                            <i class="bi bi-speedometer2 me-2"></i>
                            Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="jobs.html" class="nav-link text-white-50">
                            <i class="bi bi-briefcase me-2"></i>
                            My Jobs
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="job-detail.html" class="nav-link text-white-50">
                            <i class="bi bi-file-earmark-text me-2"></i>
                            Job Details
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="technician-time-logs.html" class="nav-link active text-white">
                            <i class="bi bi-clock-history me-2"></i>
                            Time Logs
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="#" class="nav-link text-white-50">
                            <i class="bi bi-graph-up me-2"></i>
                            Reports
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
                            <h4 class="mb-0 text-dark">Technician Time Logs</h4>
                        </div>
                        <div class="col-md-6 text-end">
                            <div class="d-flex align-items-center justify-content-end gap-2">
                                <!-- Current Job Selector -->
                                <div class="dropdown">
                                    <button class="btn btn-outline-primary btn-sm dropdown-toggle" data-bs-toggle="dropdown">
                                        <i class="bi bi-briefcase me-1"></i>
                                        Job: JOB-001
                                    </button>
                                    <ul class="dropdown-menu">
                                        <li><h6 class="dropdown-header">Active Jobs</h6></li>
                                        <li><a class="dropdown-item active" href="#" data-job="JOB-001">JOB-001: MacBook Pro</a></li>
                                        <li><a class="dropdown-item" href="#" data-job="JOB-003">JOB-003: Dell XPS 13</a></li>
                                        <li><a class="dropdown-item" href="#" data-job="JOB-005">JOB-005: iPad Air</a></li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li><a class="dropdown-item" href="#" data-job="all">All Jobs</a></li>
                                    </ul>
                                </div>

                                <!-- Fullscreen & Theme -->
                                <button class="btn btn-outline-secondary btn-sm" id="fullscreenToggle">
                                    <i class="bi bi-arrows-fullscreen"></i>
                                </button>
                                
                                <div class="dropdown">
                                    <button class="btn btn-outline-secondary btn-sm dropdown-toggle" data-bs-toggle="dropdown">
                                        <i class="bi bi-palette"></i>
                                    </button>
                                    <ul class="dropdown-menu">
                                        <li><a class="dropdown-item theme-option" data-theme="light" href="#"><i class="bi bi-sun me-2"></i>Light</a></li>
                                        <li><a class="dropdown-item theme-option" data-theme="dark" href="#"><i class="bi bi-moon me-2"></i>Dark</a></li>
                                    </ul>
                                </div>

                                <!-- User Info -->
                                <div class="dropdown">
                                    <button class="btn btn-outline-secondary btn-sm dropdown-toggle d-flex align-items-center" data-bs-toggle="dropdown">
                                        <div class="user-avatar bg-primary rounded-circle me-2 d-flex align-items-center justify-content-center" style="width: 24px; height: 24px;">
                                            <small class="text-white fw-bold">TJ</small>
                                        </div>
                                        Tech John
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

            <!-- Time Logs Content -->
            <main class="dashboard-content container-fluid py-4">
                <!-- Stats Overview -->
                <div class="row g-3 mb-4">
                    <div class="col-xl-2 col-md-4 col-6">
                        <div class="card stats-card bg-primary text-white">
                            <div class="card-body text-center p-3">
                                <h6 class="card-title text-white-50 mb-1">Today</h6>
                                <h4 class="mb-0" id="todayHours">2.5h</h4>
                                <small class="text-white-50">This Job</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-6">
                        <div class="card stats-card bg-success text-white">
                            <div class="card-body text-center p-3">
                                <h6 class="card-title text-white-50 mb-1">Week</h6>
                                <h4 class="mb-0" id="weekHours">18.2h</h4>
                                <small class="text-white-50">Total</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-6">
                        <div class="card stats-card bg-info text-white">
                            <div class="card-body text-center p-3">
                                <h6 class="card-title text-white-50 mb-1">Active</h6>
                                <h4 class="mb-0" id="activeTimer">00:00</h4>
                                <small class="text-white-50">Current</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-6">
                        <div class="card stats-card bg-warning text-dark">
                            <div class="card-body text-center p-3">
                                <h6 class="card-title mb-1">Efficiency</h6>
                                <h4 class="mb-0" id="efficiencyRate">94%</h4>
                                <small class="text-muted">This Week</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-6">
                        <div class="card stats-card bg-secondary text-white">
                            <div class="card-body text-center p-3">
                                <h6 class="card-title text-white-50 mb-1">Jobs</h6>
                                <h4 class="mb-0" id="completedJobs">12</h4>
                                <small class="text-white-50">This Month</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-6">
                        <div class="card stats-card bg-dark text-white">
                            <div class="card-body text-center p-3">
                                <h6 class="card-title text-white-50 mb-1">Avg. Time</h6>
                                <h4 class="mb-0" id="avgTime">1.8h</h4>
                                <small class="text-white-50">Per Job</small>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Left Column - Active Time Tracking -->
                    <div class="col-lg-6">
                        <!-- Current Time Entry -->
                        <div class="card time-log-widget">
                            <div class="widget-header">
                                <h5 class="mb-0">
                                    <i class="bi bi-play-circle me-2 text-primary"></i>
                                    Active Time Entry
                                    <span class="badge bg-success float-end" id="timerStatus">Stopped</span>
                                </h5>
                            </div>
                            <div class="widget-body">
                                <div class="time-entry" id="currentTimeEntry">
                                    <div class="row align-items-center">
                                        <div class="col-md-8">
                                            <h6 class="mb-1">MacBook Pro Screen Replacement</h6>
                                            <p class="text-muted mb-2">JOB-001 | Started: <span id="startTime">--:--</span></p>
                                            <div class="timer-display mb-2" id="currentTimer">00:00:00</div>
                                        </div>
                                        <div class="col-md-4 text-end">
                                            <div class="btn-group-vertical w-100">
                                                <button class="btn btn-success btn-timer mb-2" id="startTimer">
                                                    <i class="bi bi-play-fill me-1"></i>Start
                                                </button>
                                                <button class="btn btn-warning btn-timer mb-2" id="pauseTimer" disabled>
                                                    <i class="bi bi-pause-fill me-1"></i>Pause
                                                </button>
                                                <button class="btn btn-danger btn-timer" id="stopTimer" disabled>
                                                    <i class="bi bi-stop-fill me-1"></i>Stop
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Work Description -->
                                    <div class="mt-3">
                                        <label class="form-label fw-semibold">Work Description</label>
                                        <textarea class="form-control" rows="3" id="workDescription" placeholder="Describe the work being performed...">Screen replacement and testing</textarea>
                                    </div>

                                    <!-- Activity Type -->
                                    <div class="row mt-3">
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold">Activity Type</label>
                                            <select class="form-select" id="activityType">
                                                <option value="repair" selected>Repair Work</option>
                                                <option value="diagnostic">Diagnostic</option>
                                                <option value="testing">Testing</option>
                                                <option value="cleaning">Cleaning</option>
                                                <option value="software">Software Installation</option>
                                                <option value="consultation">Customer Consultation</option>
                                                <option value="other">Other</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold">Priority Level</label>
                                            <select class="form-select" id="workPriority">
                                                <option value="normal" selected>Normal</option>
                                                <option value="high">High</option>
                                                <option value="urgent">Urgent</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Quick Time Entry -->
                        <div class="card time-log-widget">
                            <div class="widget-header">
                                <h5 class="mb-0">
                                    <i class="bi bi-plus-circle me-2 text-primary"></i>
                                    Quick Time Entry
                                </h5>
                            </div>
                            <div class="widget-body">
                                <form id="quickTimeForm">
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold">Job</label>
                                            <select class="form-select" id="quickJobSelect">
                                                <option value="JOB-001" selected>JOB-001: MacBook Pro</option>
                                                <option value="JOB-003">JOB-003: Dell XPS 13</option>
                                                <option value="JOB-005">JOB-005: iPad Air</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold">Activity Type</label>
                                            <select class="form-select" id="quickActivityType">
                                                <option value="repair">Repair Work</option>
                                                <option value="diagnostic">Diagnostic</option>
                                                <option value="testing">Testing</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold">Start Time</label>
                                            <input type="datetime-local" class="form-control" id="quickStartTime">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold">End Time</label>
                                            <input type="datetime-local" class="form-control" id="quickEndTime">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label fw-semibold">Description</label>
                                            <textarea class="form-control" rows="2" id="quickDescription" placeholder="Brief description of work performed..."></textarea>
                                        </div>
                                        <div class="col-12">
                                            <button type="submit" class="btn btn-primary w-100">
                                                <i class="bi bi-plus-circle me-2"></i>Add Time Entry
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <!-- Weekly Summary -->
                        <div class="card time-log-widget">
                            <div class="widget-header">
                                <h5 class="mb-0">
                                    <i class="bi bi-graph-up me-2 text-primary"></i>
                                    This Week's Summary
                                </h5>
                            </div>
                            <div class="widget-body">
                                <div class="time-chart">
                                    <canvas id="weeklyTimeChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column - History & Reports -->
                    <div class="col-lg-6">
                        <!-- Today's Time Logs -->
                        <div class="card time-log-widget">
                            <div class="widget-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">
                                    <i class="bi bi-clock-history me-2 text-primary"></i>
                                    Today's Time Logs
                                </h5>
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
                                        <i class="bi bi-filter"></i> Filter
                                    </button>
                                    <ul class="dropdown-menu">
                                        <li><a class="dropdown-item active" href="#" data-filter="today">Today</a></li>
                                        <li><a class="dropdown-item" href="#" data-filter="week">This Week</a></li>
                                        <li><a class="dropdown-item" href="#" data-filter="month">This Month</a></li>
                                        <li><a class="dropdown-item" href="#" data-filter="all">All Time</a></li>
                                    </ul>
                                </div>
                            </div>
                            <div class="widget-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0 log-table">
                                        <thead class="table-light">
                                            <tr>
                                                <th class="ps-4">Job</th>
                                                <th>Activity</th>
                                                <th>Time</th>
                                                <th>Duration</th>
                                                <th class="text-end pe-4">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody id="todayLogsTable">
                                            <!-- Today's logs will be populated by JavaScript -->
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- Recent Time Entries -->
                        <div class="card time-log-widget">
                            <div class="widget-header">
                                <h5 class="mb-0">
                                    <i class="bi bi-list-ul me-2 text-primary"></i>
                                    Recent Time Entries
                                </h5>
                            </div>
                            <div class="widget-body">
                                <div class="time-entries-list" id="recentTimeEntries">
                                    <!-- Recent entries will be populated by JavaScript -->
                                </div>
                            </div>
                        </div>

                        <!-- Export & Reports -->
                        <div class="card time-log-widget">
                            <div class="widget-header">
                                <h5 class="mb-0">
                                    <i class="bi bi-download me-2 text-primary"></i>
                                    Export & Reports
                                </h5>
                            </div>
                            <div class="widget-body">
                                <div class="row g-2">
                                    <div class="col-md-6">
                                        <button class="btn btn-outline-primary w-100 mb-2" id="exportTodayBtn">
                                            <i class="bi bi-file-earmark-pdf me-2"></i>Today's Report
                                        </button>
                                    </div>
                                    <div class="col-md-6">
                                        <button class="btn btn-outline-success w-100 mb-2" id="exportWeekBtn">
                                            <i class="bi bi-file-earmark-spreadsheet me-2"></i>Weekly CSV
                                        </button>
                                    </div>
                                    <div class="col-md-6">
                                        <button class="btn btn-outline-info w-100 mb-2" id="exportMonthBtn">
                                            <i class="bi bi-file-earmark-text me-2"></i>Monthly Summary
                                        </button>
                                    </div>
                                    <div class="col-md-6">
                                        <button class="btn btn-outline-warning w-100 mb-2" data-bs-toggle="modal" data-bs-target="#customReportModal">
                                            <i class="bi bi-graph-up me-2"></i>Custom Report
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Productivity Stats -->
                        <div class="card time-log-widget">
                            <div class="widget-header">
                                <h5 class="mb-0">
                                    <i class="bi bi-speedometer2 me-2 text-primary"></i>
                                    Productivity Statistics
                                </h5>
                            </div>
                            <div class="widget-body">
                                <div class="row text-center">
                                    <div class="col-4">
                                        <div class="fw-semibold text-primary" id="avgDailyHours">2.6h</div>
                                        <small class="text-muted">Avg Daily</small>
                                    </div>
                                    <div class="col-4">
                                        <div class="fw-semibold text-success" id="totalJobsCompleted">47</div>
                                        <small class="text-muted">Jobs Done</small>
                                    </div>
                                    <div class="col-4">
                                        <div class="fw-semibold text-info" id="efficiencyScore">94%</div>
                                        <small class="text-muted">Efficiency</small>
                                    </div>
                                </div>
                                <hr>
                                <div class="progress-stats">
                                    <div class="d-flex justify-content-between mb-1">
                                        <span>Repair Work</span>
                                        <span class="fw-semibold">65%</span>
                                    </div>
                                    <div class="progress mb-3" style="height: 8px;">
                                        <div class="progress-bar bg-primary" style="width: 65%"></div>
                                    </div>
                                    
                                    <div class="d-flex justify-content-between mb-1">
                                        <span>Diagnostics</span>
                                        <span class="fw-semibold">20%</span>
                                    </div>
                                    <div class="progress mb-3" style="height: 8px;">
                                        <div class="progress-bar bg-info" style="width: 20%"></div>
                                    </div>
                                    
                                    <div class="d-flex justify-content-between mb-1">
                                        <span>Testing</span>
                                        <span class="fw-semibold">10%</span>
                                    </div>
                                    <div class="progress mb-3" style="height: 8px;">
                                        <div class="progress-bar bg-success" style="width: 10%"></div>
                                    </div>
                                    
                                    <div class="d-flex justify-content-between mb-1">
                                        <span>Other</span>
                                        <span class="fw-semibold">5%</span>
                                    </div>
                                    <div class="progress" style="height: 8px;">
                                        <div class="progress-bar bg-secondary" style="width: 5%"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Custom Report Modal -->
    <div class="modal fade" id="customReportModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Generate Custom Time Report</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="customReportForm">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Start Date</label>
                                <input type="date" class="form-control" id="reportStartDate" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">End Date</label>
                                <input type="date" class="form-control" id="reportEndDate" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Job Filter</label>
                                <select class="form-select" id="reportJobFilter">
                                    <option value="all">All Jobs</option>
                                    <option value="JOB-001">JOB-001: MacBook Pro</option>
                                    <option value="JOB-003">JOB-003: Dell XPS 13</option>
                                    <option value="JOB-005">JOB-005: iPad Air</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Activity Type</label>
                                <select class="form-select" id="reportActivityFilter">
                                    <option value="all">All Activities</option>
                                    <option value="repair">Repair Work</option>
                                    <option value="diagnostic">Diagnostic</option>
                                    <option value="testing">Testing</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold">Report Format</label>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="reportFormat" id="formatPDF" value="pdf" checked>
                                    <label class="form-check-label" for="formatPDF">
                                        PDF Document
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="reportFormat" id="formatCSV" value="csv">
                                    <label class="form-check-label" for="formatCSV">
                                        CSV Spreadsheet
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="reportFormat" id="formatExcel" value="excel">
                                    <label class="form-check-label" for="formatExcel">
                                        Excel Workbook
                                    </label>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" form="customReportForm" class="btn btn-primary">
                        <i class="bi bi-download me-2"></i>Generate Report
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="js/bootstrap.bundle.min.js"></script>
    <!-- Chart.js -->
    <script src="js/chart.js"></script>
    <!-- Custom JS -->
    <script src="js/technician-time-logs.js"></script>
</body>
</html>