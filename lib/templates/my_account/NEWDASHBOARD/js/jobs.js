// Jobs Management functionality
document.addEventListener('DOMContentLoaded', function() {
    initializeJobs();
    initializeEventListeners();
    loadUserPreferences();
});

// Sample jobs data
const sampleJobs = [
    {
        id: 'JOB-001',
        device: 'MacBook Pro 14"',
        deviceType: 'laptop',
        customer: 'John Smith',
        status: 'in-progress',
        priority: 'high',
        estimate: 450,
        created: '2024-01-15',
        dueDate: '2024-01-22',
        issue: 'Screen replacement and battery issue'
    },
    {
        id: 'JOB-002',
        device: 'iPhone 15 Pro',
        deviceType: 'phone',
        customer: 'Sarah Johnson',
        status: 'completed',
        priority: 'medium',
        estimate: 299,
        created: '2024-01-10',
        dueDate: '2024-01-17',
        issue: 'Screen cracked, needs replacement'
    },
    {
        id: 'JOB-003',
        device: 'Dell XPS 13',
        deviceType: 'laptop',
        customer: 'Mike Wilson',
        status: 'pending',
        priority: 'medium',
        estimate: 180,
        created: '2024-01-18',
        dueDate: '2024-01-25',
        issue: 'Keyboard not working properly'
    },
    {
        id: 'JOB-004',
        device: 'Samsung Galaxy S23',
        deviceType: 'phone',
        customer: 'Emily Davis',
        status: 'on-hold',
        priority: 'low',
        estimate: 150,
        created: '2024-01-12',
        dueDate: '2024-01-19',
        issue: 'Waiting for replacement parts'
    },
    {
        id: 'JOB-005',
        device: 'iPad Air 5',
        deviceType: 'tablet',
        customer: 'Robert Brown',
        status: 'in-progress',
        priority: 'urgent',
        estimate: 320,
        created: '2024-01-20',
        dueDate: '2024-01-21',
        issue: 'Water damage repair'
    },
    {
        id: 'JOB-006',
        device: 'Gaming PC',
        deviceType: 'desktop',
        customer: 'David Lee',
        status: 'completed',
        priority: 'medium',
        estimate: 220,
        created: '2024-01-08',
        dueDate: '2024-01-15',
        issue: 'GPU upgrade and cleaning'
    },
    {
        id: 'JOB-007',
        device: 'MacBook Air M2',
        deviceType: 'laptop',
        customer: 'Lisa Wang',
        status: 'pending',
        priority: 'low',
        estimate: 120,
        created: '2024-01-19',
        dueDate: '2024-01-26',
        issue: 'Software installation and optimization'
    },
    {
        id: 'JOB-008',
        device: 'Google Pixel 7',
        deviceType: 'phone',
        customer: 'James Miller',
        status: 'cancelled',
        priority: 'medium',
        estimate: 0,
        created: '2024-01-14',
        dueDate: '2024-01-21',
        issue: 'Customer cancelled appointment'
    },
    {
        id: 'JOB-009',
        device: 'Surface Pro 9',
        deviceType: 'tablet',
        customer: 'Maria Garcia',
        status: 'in-progress',
        priority: 'high',
        estimate: 280,
        created: '2024-01-16',
        dueDate: '2024-01-23',
        issue: 'Touch screen calibration'
    },
    {
        id: 'JOB-010',
        device: 'iMac 24"',
        deviceType: 'desktop',
        customer: 'Thomas Clark',
        status: 'completed',
        priority: 'medium',
        estimate: 190,
        created: '2024-01-09',
        dueDate: '2024-01-16',
        issue: 'RAM upgrade and diagnostics'
    }
];

let currentJobs = [...sampleJobs];
let currentPage = 1;
const jobsPerPage = 8;
let currentView = 'table';

function initializeJobs() {
    displayJobs();
    updatePagination();
    updateStats();
}

function displayJobs() {
    const startIndex = (currentPage - 1) * jobsPerPage;
    const endIndex = startIndex + jobsPerPage;
    const jobsToShow = currentJobs.slice(startIndex, endIndex);

    // Update showing info
    document.getElementById('showingStart').textContent = startIndex + 1;
    document.getElementById('showingEnd').textContent = Math.min(startIndex + jobsPerPage, currentJobs.length);
    document.getElementById('totalJobs').textContent = currentJobs.length;

    if (currentView === 'table') {
        displayTableView(jobsToShow);
    } else {
        displayCardView(jobsToShow);
    }

    // Show/hide no results message
    const noResults = document.getElementById('noResults');
    if (currentJobs.length === 0) {
        noResults.classList.remove('d-none');
        document.getElementById('tableView').classList.add('d-none');
        document.getElementById('cardView').classList.add('d-none');
    } else {
        noResults.classList.add('d-none');
    }
}

function displayTableView(jobs) {
    const tbody = document.getElementById('jobsTableBody');
    tbody.innerHTML = '';

    jobs.forEach(job => {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td class="ps-4">
                <div class="form-check">
                    <input class="form-check-input job-checkbox" type="checkbox" value="${job.id}">
                </div>
            </td>
            <td>
                <strong>${job.id}</strong>
            </td>
            <td>
                <div class="d-flex align-items-center">
                    <span class="device-icon me-2">
                        <i class="bi bi-${getDeviceIcon(job.deviceType)} text-primary"></i>
                    </span>
                    <div>
                        <div class="fw-semibold">${job.device}</div>
                        <small class="text-muted">${job.issue.substring(0, 30)}...</small>
                    </div>
                </div>
            </td>
            <td>${job.customer}</td>
            <td>${getStatusBadge(job.status)}</td>
            <td>${getPriorityBadge(job.priority)}</td>
            <td>$${job.estimate}</td>
            <td>${formatDate(job.created)}</td>
            <td>${formatDate(job.dueDate)}</td>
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
        `;
        tbody.appendChild(row);
    });
}

function displayCardView(jobs) {
    const container = document.getElementById('jobsCardContainer');
    container.innerHTML = '';

    jobs.forEach(job => {
        const col = document.createElement('div');
        col.className = 'col-xl-3 col-lg-4 col-md-6';
        col.innerHTML = `
            <div class="card h-100 job-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <strong>${job.id}</strong>
                    ${getStatusBadge(job.status)}
                </div>
                <div class="card-body">
                    <div class="d-flex align-items-start mb-3">
                        <span class="device-icon me-3">
                            <i class="bi bi-${getDeviceIcon(job.deviceType)} display-6 text-primary"></i>
                        </span>
                        <div>
                            <h6 class="card-title mb-1">${job.device}</h6>
                            <p class="text-muted small mb-0">${job.issue.substring(0, 50)}...</p>
                        </div>
                    </div>
                    
                    <div class="job-meta">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Customer:</span>
                            <span class="fw-semibold">${job.customer}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Priority:</span>
                            ${getPriorityBadge(job.priority)}
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Estimate:</span>
                            <span class="fw-semibold">$${job.estimate}</span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Due:</span>
                            <span class="fw-semibold">${formatDate(job.dueDate)}</span>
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
        `;
        container.appendChild(col);
    });
}

function updatePagination() {
    const pagination = document.getElementById('pagination');
    const totalPages = Math.ceil(currentJobs.length / jobsPerPage);
    
    pagination.innerHTML = '';

    // Previous button
    const prevLi = document.createElement('li');
    prevLi.className = `page-item ${currentPage === 1 ? 'disabled' : ''}`;
    prevLi.innerHTML = `<a class="page-link" href="#" data-page="${currentPage - 1}">Previous</a>`;
    pagination.appendChild(prevLi);

    // Page numbers
    for (let i = 1; i <= totalPages; i++) {
        const li = document.createElement('li');
        li.className = `page-item ${i === currentPage ? 'active' : ''}`;
        li.innerHTML = `<a class="page-link" href="#" data-page="${i}">${i}</a>`;
        pagination.appendChild(li);
    }

    // Next button
    const nextLi = document.createElement('li');
    nextLi.className = `page-item ${currentPage === totalPages ? 'disabled' : ''}`;
    nextLi.innerHTML = `<a class="page-link" href="#" data-page="${currentPage + 1}">Next</a>`;
    pagination.appendChild(nextLi);
}

function updateStats() {
    const stats = {
        total: currentJobs.length,
        completed: currentJobs.filter(job => job.status === 'completed').length,
        inProgress: currentJobs.filter(job => job.status === 'in-progress').length,
        pending: currentJobs.filter(job => job.status === 'pending').length,
        onHold: currentJobs.filter(job => job.status === 'on-hold').length,
        cancelled: currentJobs.filter(job => job.status === 'cancelled').length
    };

    // Update stat cards
    document.querySelectorAll('.stats-card h4').forEach((el, index) => {
        const values = Object.values(stats);
        if (values[index] !== undefined) {
            el.textContent = values[index];
        }
    });
}

// Helper functions
function getDeviceIcon(deviceType) {
    const icons = {
        laptop: 'laptop',
        phone: 'phone',
        tablet: 'tablet',
        desktop: 'pc-display',
        other: 'device-ssd'
    };
    return icons[deviceType] || 'device-ssd';
}

function getStatusBadge(status) {
    const badges = {
        pending: '<span class="badge bg-warning">Pending</span>',
        'in-progress': '<span class="badge bg-info">In Progress</span>',
        completed: '<span class="badge bg-success">Completed</span>',
        'on-hold': '<span class="badge bg-secondary">On Hold</span>',
        cancelled: '<span class="badge bg-danger">Cancelled</span>'
    };
    return badges[status] || '<span class="badge bg-secondary">Unknown</span>';
}

function getPriorityBadge(priority) {
    const badges = {
        low: '<span class="badge bg-success">Low</span>',
        medium: '<span class="badge bg-warning">Medium</span>',
        high: '<span class="badge bg-danger">High</span>',
        urgent: '<span class="badge bg-dark">Urgent</span>'
    };
    return badges[priority] || '<span class="badge bg-secondary">Unknown</span>';
}

function formatDate(dateString) {
    return new Date(dateString).toLocaleDateString('en-US', {
        month: 'short',
        day: 'numeric',
        year: 'numeric'
    });
}

// Event listeners
function initializeEventListeners() {
    // Pagination
    document.getElementById('pagination').addEventListener('click', function(e) {
        e.preventDefault();
        if (e.target.tagName === 'A') {
            const page = parseInt(e.target.getAttribute('data-page'));
            if (page && page !== currentPage) {
                currentPage = page;
                displayJobs();
                updatePagination();
            }
        }
    });

    // Search
    document.getElementById('searchInput').addEventListener('input', function() {
        filterJobs();
    });

    // Filters
    document.getElementById('applyFilters').addEventListener('click', filterJobs);
    document.getElementById('clearFilters').addEventListener('click', clearFilters);

    // View toggle
    document.querySelectorAll('.view-option').forEach(option => {
        option.addEventListener('click', function(e) {
            e.preventDefault();
            const view = this.getAttribute('data-view');
            setView(view);
        });
    });

    // Select all checkbox
    document.getElementById('selectAll').addEventListener('change', function() {
        const checkboxes = document.querySelectorAll('.job-checkbox');
        checkboxes.forEach(checkbox => {
            checkbox.checked = this.checked;
        });
    });

    // Reset search
    document.getElementById('resetSearch').addEventListener('click', clearFilters);

    // Sidebar toggle
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('sidebar');
    if (sidebarToggle && sidebar) {
        sidebarToggle.addEventListener('click', function() {
            sidebar.classList.toggle('show');
        });
    }

    // Fullscreen toggle
    const fullscreenToggle = document.getElementById('fullscreenToggle');
    if (fullscreenToggle) {
        fullscreenToggle.addEventListener('click', toggleFullscreen);
    }

    // Theme switcher
    const themeOptions = document.querySelectorAll('.theme-option');
    themeOptions.forEach(option => {
        option.addEventListener('click', function(e) {
            e.preventDefault();
            const theme = this.getAttribute('data-theme');
            setTheme(theme);
        });
    });
}

function filterJobs() {
    const searchTerm = document.getElementById('searchInput').value.toLowerCase();
    const statusFilter = document.getElementById('statusFilter').value;
    const deviceTypeFilter = document.getElementById('deviceTypeFilter').value;
    const priorityFilter = document.getElementById('priorityFilter').value;

    currentJobs = sampleJobs.filter(job => {
        const matchesSearch = !searchTerm || 
            job.id.toLowerCase().includes(searchTerm) ||
            job.device.toLowerCase().includes(searchTerm) ||
            job.customer.toLowerCase().includes(searchTerm) ||
            job.issue.toLowerCase().includes(searchTerm);
        
        const matchesStatus = !statusFilter || job.status === statusFilter;
        const matchesDeviceType = !deviceTypeFilter || job.deviceType === deviceTypeFilter;
        const matchesPriority = !priorityFilter || job.priority === priorityFilter;

        return matchesSearch && matchesStatus && matchesDeviceType && matchesPriority;
    });

    currentPage = 1;
    displayJobs();
    updatePagination();
    updateStats();
}

function clearFilters() {
    document.getElementById('searchInput').value = '';
    document.getElementById('statusFilter').value = '';
    document.getElementById('deviceTypeFilter').value = '';
    document.getElementById('priorityFilter').value = '';
    
    currentJobs = [...sampleJobs];
    currentPage = 1;
    displayJobs();
    updatePagination();
    updateStats();
}

function setView(view) {
    currentView = view;
    
    // Update active view option
    document.querySelectorAll('.view-option').forEach(option => {
        option.classList.toggle('active', option.getAttribute('data-view') === view);
    });

    // Show/hide views
    if (view === 'table') {
        document.getElementById('tableView').classList.remove('d-none');
        document.getElementById('cardView').classList.add('d-none');
    } else {
        document.getElementById('tableView').classList.add('d-none');
        document.getElementById('cardView').classList.remove('d-none');
    }

    displayJobs();
}

// Reuse functions from main script
function toggleFullscreen() {
    if (!document.fullscreenElement) {
        document.documentElement.requestFullscreen().catch(err => {
            console.log(`Error attempting to enable fullscreen: ${err.message}`);
        });
        document.body.classList.add('fullscreen');
    } else {
        if (document.exitFullscreen) {
            document.exitFullscreen();
            document.body.classList.remove('fullscreen');
        }
    }
}

function setTheme(theme) {
    const html = document.documentElement;
    const darkModeCSS = document.getElementById('dark-mode-css');
    
    localStorage.setItem('theme', theme);
    
    switch(theme) {
        case 'dark':
            html.setAttribute('data-bs-theme', 'dark');
            darkModeCSS.disabled = false;
            break;
        case 'light':
            html.setAttribute('data-bs-theme', 'light');
            darkModeCSS.disabled = true;
            break;
        case 'auto':
            if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
                html.setAttribute('data-bs-theme', 'dark');
                darkModeCSS.disabled = false;
            } else {
                html.setAttribute('data-bs-theme', 'light');
                darkModeCSS.disabled = true;
            }
            break;
    }
}

function loadUserPreferences() {
    const savedTheme = localStorage.getItem('theme') || 'light';
    setTheme(savedTheme);
    
    const currentThemeOption = document.querySelector(`.theme-option[data-theme="${savedTheme}"]`);
    if (currentThemeOption) {
        const dropdownButton = document.querySelector('.dropdown-toggle');
        const icon = currentThemeOption.querySelector('i').className;
        const text = currentThemeOption.textContent.trim();
        dropdownButton.innerHTML = `<i class="${icon}"></i> ${text}`;
    }
}