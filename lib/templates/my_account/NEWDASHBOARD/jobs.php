<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jobs Management - Repair Shop</title>
    <!-- Bootstrap 5 CSS -->
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="css/bootstrap-icons.min.css">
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
                        <small class="text-muted">Jobs Management</small>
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
                        <a href="jobs.html" class="nav-link active text-white">
                            <i class="bi bi-briefcase me-2"></i>
                            My Jobs
                            <span class="badge bg-danger ms-2">47</span>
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
                            <h4 class="mb-0 text-dark">Jobs Management</h4>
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

                                <!-- New Job Button -->
                                <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#newJobModal">
                                    <i class="bi bi-plus-circle me-1"></i>New Job
                                </button>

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

            <!-- Jobs Content -->
            <main class="dashboard-content container-fluid py-4">
                <!-- Stats Overview -->
                <div class="row g-3 mb-4">
                    <div class="col-xl-2 col-md-4 col-6">
                        <div class="card stats-card bg-primary text-white">
                            <div class="card-body text-center p-3">
                                <h6 class="card-title text-white-50 mb-1">Total Jobs</h6>
                                <h4 class="mb-0">47</h4>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-6">
                        <div class="card stats-card bg-success text-white">
                            <div class="card-body text-center p-3">
                                <h6 class="card-title text-white-50 mb-1">Completed</h6>
                                <h4 class="mb-0">24</h4>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-6">
                        <div class="card stats-card bg-warning text-dark">
                            <div class="card-body text-center p-3">
                                <h6 class="card-title mb-1">In Progress</h6>
                                <h4 class="mb-0">8</h4>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-6">
                        <div class="card stats-card bg-info text-white">
                            <div class="card-body text-center p-3">
                                <h6 class="card-title text-white-50 mb-1">Pending</h6>
                                <h4 class="mb-0">12</h4>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-6">
                        <div class="card stats-card bg-secondary text-white">
                            <div class="card-body text-center p-3">
                                <h6 class="card-title text-white-50 mb-1">On Hold</h6>
                                <h4 class="mb-0">3</h4>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-6">
                        <div class="card stats-card bg-danger text-white">
                            <div class="card-body text-center p-3">
                                <h6 class="card-title text-white-50 mb-1">Cancelled</h6>
                                <h4 class="mb-0">2</h4>
                            </div>
                        </div>
                    </div>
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

                <!-- Jobs Table -->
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
                            <div class="dropdown">
                                <button class="btn btn-outline-secondary btn-sm dropdown-toggle" data-bs-toggle="dropdown">
                                    <i class="bi bi-list-ul me-1"></i> View
                                </button>
                                <ul class="dropdown-menu">
                                    <li><a class="dropdown-item view-option active" data-view="table" href="#"><i class="bi bi-table me-2"></i>Table View</a></li>
                                    <li><a class="dropdown-item view-option" data-view="card" href="#"><i class="bi bi-grid-3x3-gap me-2"></i>Card View</a></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <!-- Table View -->
                        <div class="table-responsive" id="tableView">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-4">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="selectAll">
                                            </div>
                                        </th>
                                        <th>Job ID</th>
                                        <th>Device</th>
                                        <th>Customer</th>
                                        <th>Status</th>
                                        <th>Priority</th>
                                        <th>Estimate</th>
                                        <th>Created</th>
                                        <th>Due Date</th>
                                        <th class="text-end pe-4">Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="jobsTableBody">
                                    <!-- Jobs will be populated by JavaScript -->
                                </tbody>
                            </table>
                        </div>

                        <!-- Card View (Hidden by default) -->
                        <div class="d-none" id="cardView">
                            <div class="row g-3 p-3" id="jobsCardContainer">
                                <!-- Cards will be populated by JavaScript -->
                            </div>
                        </div>

                        <!-- No Results Message -->
                        <div class="d-none text-center py-5" id="noResults">
                            <i class="bi bi-search display-1 text-muted"></i>
                            <h5 class="text-muted mt-3">No jobs found</h5>
                            <p class="text-muted">Try adjusting your search or filters</p>
                            <button class="btn btn-primary" id="resetSearch">Reset Search</button>
                        </div>
                    </div>

                    <!-- Pagination -->
                    <div class="card-footer">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="text-muted">
                                Showing <span id="showingStart">1</span> to <span id="showingEnd">10</span> of <span id="totalJobs">47</span> jobs
                            </div>
                            <nav>
                                <ul class="pagination mb-0" id="pagination">
                                    <!-- Pagination will be populated by JavaScript -->
                                </ul>
                            </nav>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- New Job Modal -->
    <div class="modal fade" id="newJobModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Create New Job</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="newJobForm">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Customer</label>
                                <select class="form-select" required>
                                    <option value="">Select Customer</option>
                                    <option value="1">John Smith</option>
                                    <option value="2">Sarah Johnson</option>
                                    <option value="3">Mike Wilson</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Device Type</label>
                                <select class="form-select" required>
                                    <option value="">Select Device</option>
                                    <option value="laptop">Laptop</option>
                                    <option value="phone">Phone</option>
                                    <option value="tablet">Tablet</option>
                                    <option value="desktop">Desktop</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Device Description</label>
                                <input type="text" class="form-control" placeholder="e.g., MacBook Pro 14-inch, iPhone 15 Pro" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Issue Description</label>
                                <textarea class="form-control" rows="3" placeholder="Describe the issue..." required></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Initial Diagnosis</label>
                                <textarea class="form-control" rows="3" placeholder="Initial technician notes..."></textarea>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Priority</label>
                                <select class="form-select" required>
                                    <option value="low">Low</option>
                                    <option value="medium" selected>Medium</option>
                                    <option value="high">High</option>
                                    <option value="urgent">Urgent</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Estimated Cost</label>
                                <div class="input-group">
                                    <span class="input-group-text">$</span>
                                    <input type="number" class="form-control" placeholder="0.00" min="0" step="0.01">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Due Date</label>
                                <input type="date" class="form-control">
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" form="newJobForm" class="btn btn-primary">Create Job</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="js/jobs.js"></script>
</body>
</html>


<!-- Card View -->
<div class="cardView" id="cardView">
    <div class="row g-3 p-3">
        <!-- Job Card 1 -->
        <div class="col-xl-3 col-lg-4 col-md-6">
            <div class="card h-100 job-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <strong>JOB-001</strong>
                    <span class="badge bg-info">In Progress</span>
                </div>
                <div class="card-body">
                    <div class="d-flex align-items-start mb-3">
                        <span class="device-icon me-3">
                            <i class="bi bi-laptop display-6 text-primary"></i>
                        </span>
                        <div>
                            <h6 class="card-title mb-1">MacBook Pro 14"</h6>
                            <p class="text-muted small mb-0">Screen replacement and battery issue...</p>
                        </div>
                    </div>
                    
                    <div class="job-meta">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Customer:</span>
                            <span class="fw-semibold">John Smith</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Priority:</span>
                            <span class="badge bg-danger">High</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Estimate:</span>
                            <span class="fw-semibold">$450</span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Due:</span>
                            <span class="fw-semibold">Jan 22, 2024</span>
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-transparent">
                    <div class="btn-group w-100">
                        <button class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-eye"></i> View
                        </button>
                        <button class="btn btn-outline-secondary btn-sm">
                            <i class="bi bi-pencil"></i> Edit
                        </button>
                        <button class="btn btn-outline-danger btn-sm">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <!-- Job Card 2 -->
        <div class="col-xl-3 col-lg-4 col-md-6">
            <div class="card h-100 job-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <strong>JOB-002</strong>
                    <span class="badge bg-success">Completed</span>
                </div>
                <div class="card-body">
                    <div class="d-flex align-items-start mb-3">
                        <span class="device-icon me-3">
                            <i class="bi bi-phone display-6 text-primary"></i>
                        </span>
                        <div>
                            <h6 class="card-title mb-1">iPhone 15 Pro</h6>
                            <p class="text-muted small mb-0">Screen cracked, needs replacement...</p>
                        </div>
                    </div>
                    
                    <div class="job-meta">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Customer:</span>
                            <span class="fw-semibold">Sarah Johnson</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Priority:</span>
                            <span class="badge bg-warning">Medium</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Estimate:</span>
                            <span class="fw-semibold">$299</span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Due:</span>
                            <span class="fw-semibold">Jan 17, 2024</span>
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-transparent">
                    <div class="btn-group w-100">
                        <button class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-eye"></i> View
                        </button>
                        <button class="btn btn-outline-secondary btn-sm">
                            <i class="bi bi-pencil"></i> Edit
                        </button>
                        <button class="btn btn-outline-danger btn-sm">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <!-- Add more job cards as needed -->
    </div>
</div>












<tr>
    <td><strong>JOB-002</strong></td>
    <td>
        <div class="d-flex align-items-center">
            <span class="device-icon me-2">
                <i class="bi bi-phone text-primary"></i>
            </span>
            <div>
                <div class="fw-semibold">iPhone 15 Pro</div>
                <small class="text-muted">Screen cracked, needs replacement...</small>
            </div>
        </div>
    </td>
    <td>Sarah Johnson</td>
    <td><span class="badge bg-success">Completed</span></td>
    <td><span class="badge bg-warning">Medium</span></td>
    <td>$299</td>
    <td>Jan 10, 2024</td>
    <td>Jan 17, 2024</td>
    <td class="text-end pe-4">
        <div class="btn-group btn-group-sm">
            <button class="btn btn-outline-primary" title="View">
                <i class="bi bi-eye"></i>
            </button>
            <button class="btn btn-outline-secondary" title="Edit">
                <i class="bi bi-pencil"></i>
            </button>
            <button class="btn btn-outline-danger" title="Delete">
                <i class="bi bi-trash"></i>
            </button>
        </div>
    </td>
</tr>