<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Job #JOB-001 - Repair Shop</title>
    <!-- Bootstrap 5 CSS -->
    <link href="css/bootstrap.min.css" rel="stylesheet" />
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="css/bootstrap-icons.min.css" />
    <!-- Custom CSS -->
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dark-mode.css" id="dark-mode-css" disabled>
    <style>
        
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
                        <small class="text-muted">Job Details</small>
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
                        <a href="job-detail.html" class="nav-link active text-white">
                            <i class="bi bi-file-earmark-text me-2"></i>
                            Current Job
                        </a>
                    </li>
                    <!-- Other menu items -->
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
                            <div class="d-flex align-items-center">
                                <h4 class="mb-0 text-dark me-3">Job #JOB-001</h4>
                                <span class="badge bg-info status-badge">In Progress</span>
                            </div>
                        </div>
                        <div class="col-md-6 text-end">
                            <div class="d-flex align-items-center justify-content-end gap-2">
                                <!-- Print Options -->
                                <div class="dropdown">
                                    <button class="btn btn-outline-secondary btn-sm dropdown-toggle" data-bs-toggle="dropdown">
                                        <i class="bi bi-printer me-1"></i> Print
                                    </button>
                                    <ul class="dropdown-menu">
                                        <li><a class="dropdown-item" href="#"><i class="bi bi-receipt me-2"></i>Invoice</a></li>
                                        <li><a class="dropdown-item" href="#"><i class="bi bi-file-text me-2"></i>Estimate</a></li>
                                        <li><a class="dropdown-item" href="#"><i class="bi bi-clipboard-check me-2"></i>Work Order</a></li>
                                        <li><a class="dropdown-item" href="#"><i class="bi bi-file-pdf me-2"></i>Full Report</a></li>
                                    </ul>
                                </div>

                                <!-- Fullscreen & Theme Toggles -->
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

                                <!-- Save & Actions -->
                                <button class="btn btn-success btn-sm" id="saveJob">
                                    <i class="bi bi-check-circle me-1"></i>Save
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="js/job-detail.js"></script>
</body>
</html>