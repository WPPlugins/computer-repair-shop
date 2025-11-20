// Technician Time Logs Functionality
document.addEventListener('DOMContentLoaded', function() {
    initializeTimeLogs();
    initializeEventListeners();
    loadUserPreferences();
    startClock();
});

let currentTimer = {
    running: false,
    startTime: null,
    elapsedTime: 0,
    interval: null
};

let timeLogs = [];

function initializeTimeLogs() {
    loadSampleData();
    updateStats();
    renderTodayLogs();
    renderRecentEntries();
    initializeCharts();
    updateQuickTimeDefaults();
}

function loadSampleData() {
    // Sample time log data
    timeLogs = [
        {
            id: 'TL-001',
            jobId: 'JOB-001',
            jobName: 'MacBook Pro Screen Replacement',
            startTime: new Date('2024-01-20T09:00:00'),
            endTime: new Date('2024-01-20T10:30:00'),
            duration: 90, // minutes
            activity: 'repair',
            description: 'Screen replacement and initial testing',
            status: 'completed'
        },
        {
            id: 'TL-002',
            jobId: 'JOB-001',
            jobName: 'MacBook Pro Screen Replacement',
            startTime: new Date('2024-01-20T11:00:00'),
            endTime: new Date('2024-01-20T11:45:00'),
            duration: 45,
            activity: 'testing',
            description: 'Final testing and quality check',
            status: 'completed'
        },
        {
            id: 'TL-003',
            jobId: 'JOB-003',
            jobName: 'Dell XPS 13 Keyboard Repair',
            startTime: new Date('2024-01-20T13:00:00'),
            endTime: new Date('2024-01-20T14:15:00'),
            duration: 75,
            activity: 'repair',
            description: 'Keyboard replacement and calibration',
            status: 'completed'
        },
        {
            id: 'TL-004',
            jobId: 'JOB-005',
            jobName: 'iPad Air Water Damage',
            startTime: new Date('2024-01-19T10:00:00'),
            endTime: new Date('2024-01-19T12:30:00'),
            duration: 150,
            activity: 'diagnostic',
            description: 'Water damage assessment and component testing',
            status: 'completed'
        }
    ];
}

function initializeEventListeners() {
    // Timer controls
    document.getElementById('startTimer').addEventListener('click', startTimer);
    document.getElementById('pauseTimer').addEventListener('click', pauseTimer);
    document.getElementById('stopTimer').addEventListener('click', stopTimer);

    // Quick time form
    document.getElementById('quickTimeForm').addEventListener('submit', addQuickTimeEntry);

    // Export buttons
    document.getElementById('exportTodayBtn').addEventListener('click', exportTodayReport);
    document.getElementById('exportWeekBtn').addEventListener('click', exportWeeklyCSV);
    document.getElementById('exportMonthBtn').addEventListener('click', exportMonthlySummary);

    // Job selector
    document.querySelectorAll('[data-job]').forEach(item => {
        item.addEventListener('click', function(e) {
            e.preventDefault();
            const jobId = this.getAttribute('data-job');
            selectJob(jobId);
        });
    });

    // Filter dropdown
    document.querySelectorAll('[data-filter]').forEach(item => {
        item.addEventListener('click', function(e) {
            e.preventDefault();
            const filter = this.getAttribute('data-filter');
            applyFilter(filter);
        });
    });

    // Custom report form
    document.getElementById('customReportForm').addEventListener('submit', generateCustomReport);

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

function startTimer() {
    if (!currentTimer.running) {
        currentTimer.running = true;
        currentTimer.startTime = new Date();
        currentTimer.interval = setInterval(updateTimerDisplay, 1000);

        // Update UI
        document.getElementById('startTimer').disabled = true;
        document.getElementById('pauseTimer').disabled = false;
        document.getElementById('stopTimer').disabled = false;
        document.getElementById('timerStatus').textContent = 'Running';
        document.getElementById('timerStatus').className = 'badge bg-success float-end';
        
        document.getElementById('startTime').textContent = currentTimer.startTime.toLocaleTimeString();
        document.getElementById('currentTimeEntry').classList.add('active');
        
        showAlert('Timer started!', 'success');
    }
}

function pauseTimer() {
    if (currentTimer.running) {
        currentTimer.running = false;
        clearInterval(currentTimer.interval);
        
        // Update UI
        document.getElementById('startTimer').disabled = false;
        document.getElementById('pauseTimer').disabled = true;
        document.getElementById('timerStatus').textContent = 'Paused';
        document.getElementById('timerStatus').className = 'badge bg-warning float-end';
        document.getElementById('currentTimeEntry').classList.remove('active');
        document.getElementById('currentTimeEntry').classList.add('paused');
        
        showAlert('Timer paused', 'warning');
    }
}

function stopTimer() {
    if (currentTimer.startTime) {
        const endTime = new Date();
        const duration = Math.floor((endTime - currentTimer.startTime) / 1000 / 60); // minutes
        
        // Create time log entry
        const timeEntry = {
            id: 'TL-' + Date.now(),
            jobId: 'JOB-001',
            jobName: 'MacBook Pro Screen Replacement',
            startTime: currentTimer.startTime,
            endTime: endTime,
            duration: duration,
            activity: document.getElementById('activityType').value,
            description: document.getElementById('workDescription').value,
            status: 'completed'
        };
        
        timeLogs.unshift(timeEntry);
        
        // Reset timer
        resetTimer();
        
        // Update displays
        renderTodayLogs();
        renderRecentEntries();
        updateStats();
        
        showAlert(`Time entry saved! (${duration} minutes)`, 'success');
    }
}

function resetTimer() {
    currentTimer.running = false;
    currentTimer.startTime = null;
    currentTimer.elapsedTime = 0;
    clearInterval(currentTimer.interval);
    
    // Update UI
    document.getElementById('startTimer').disabled = false;
    document.getElementById('pauseTimer').disabled = true;
    document.getElementById('stopTimer').disabled = true;
    document.getElementById('timerStatus').textContent = 'Stopped';
    document.getElementById('timerStatus').className = 'badge bg-secondary float-end';
    document.getElementById('currentTimer').textContent = '00:00:00';
    document.getElementById('startTime').textContent = '--:--';
    document.getElementById('currentTimeEntry').classList.remove('active', 'paused');
}

function updateTimerDisplay() {
    if (currentTimer.running && currentTimer.startTime) {
        const now = new Date();
        const diff = now - currentTimer.startTime;
        
        const hours = Math.floor(diff / 3600000);
        const minutes = Math.floor((diff % 3600000) / 60000);
        const seconds = Math.floor((diff % 60000) / 1000);
        
        document.getElementById('currentTimer').textContent = 
            `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
    }
}

function addQuickTimeEntry(e) {
    e.preventDefault();
    
    const jobId = document.getElementById('quickJobSelect').value;
    const activity = document.getElementById('quickActivityType').value;
    const startTime = new Date(document.getElementById('quickStartTime').value);
    const endTime = new Date(document.getElementById('quickEndTime').value);
    const description = document.getElementById('quickDescription').value;
    
    if (startTime >= endTime) {
        showAlert('End time must be after start time!', 'danger');
        return;
    }
    
    const duration = Math.floor((endTime - startTime) / 1000 / 60);
    
    const timeEntry = {
        id: 'TL-' + Date.now(),
        jobId: jobId,
        jobName: getJobName(jobId),
        startTime: startTime,
        endTime: endTime,
        duration: duration,
        activity: activity,
        description: description,
        status: 'completed'
    };
    
    timeLogs.unshift(timeEntry);
    
    // Reset form
    document.getElementById('quickTimeForm').reset();
    updateQuickTimeDefaults();
    
    // Update displays
    renderTodayLogs();
    renderRecentEntries();
    updateStats();
    
    showAlert(`Quick time entry added! (${duration} minutes)`, 'success');
}

function getJobName(jobId) {
    const jobs = {
        'JOB-001': 'MacBook Pro Screen Replacement',
        'JOB-003': 'Dell XPS 13 Keyboard Repair',
        'JOB-005': 'iPad Air Water Damage'
    };
    return jobs[jobId] || 'Unknown Job';
}

function renderTodayLogs() {
    const today = new Date().toDateString();
    const todayLogs = timeLogs.filter(log => 
        new Date(log.startTime).toDateString() === today
    );
    
    const tbody = document.getElementById('todayLogsTable');
    tbody.innerHTML = '';
    
    if (todayLogs.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="5" class="text-center py-4 text-muted">
                    <i class="bi bi-clock display-6 d-block mb-2"></i>
                    No time entries for today
                </td>
            </tr>
        `;
        return;
    }
    
    todayLogs.forEach(log => {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td class="ps-4">
                <strong>${log.jobId}</strong><br>
                <small class="text-muted">${log.jobName}</small>
            </td>
            <td>
                <span class="badge bg-primary">${log.activity}</span><br>
                <small>${log.description}</small>
            </td>
            <td>
                ${log.startTime.toLocaleTimeString()} - ${log.endTime.toLocaleTimeString()}
            </td>
            <td>
                <strong>${log.duration}m</strong>
            </td>
            <td class="text-end pe-4">
                <div class="btn-group btn-group-sm">
                    <button class="btn btn-outline-secondary" onclick="editTimeEntry('${log.id}')">
                        <i class="bi bi-pencil"></i>
                    </button>
                    <button class="btn btn-outline-danger" onclick="deleteTimeEntry('${log.id}')">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
            </td>
        `;
        tbody.appendChild(row);
    });
}

function renderRecentEntries() {
    const container = document.getElementById('recentTimeEntries');
    const recentLogs = timeLogs.slice(0, 5); // Show last 5 entries
    
    if (recentLogs.length === 0) {
        container.innerHTML = `
            <div class="text-center py-4 text-muted">
                <i class="bi bi-clock display-6 d-block mb-2"></i>
                No recent time entries
            </div>
        `;
        return;
    }
    
    container.innerHTML = '';
    recentLogs.forEach(log => {
        const entry = document.createElement('div');
        entry.className = 'time-entry mb-3';
        entry.innerHTML = `
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <h6 class="mb-1">${log.jobName}</h6>
                    <p class="text-muted mb-1">${log.description}</p>
                    <small class="text-muted">
                        ${log.startTime.toLocaleDateString()} • 
                        ${log.startTime.toLocaleTimeString()} - ${log.endTime.toLocaleTimeString()}
                    </small>
                </div>
                <div class="text-end">
                    <strong class="text-primary">${log.duration}m</strong><br>
                    <span class="badge bg-primary">${log.activity}</span>
                </div>
            </div>
        `;
        container.appendChild(entry);
    });
}

function updateStats() {
    const today = new Date().toDateString();
    const todayLogs = timeLogs.filter(log => 
        new Date(log.startTime).toDateString() === today
    );
    
    const todayMinutes = todayLogs.reduce((total, log) => total + log.duration, 0);
    const todayHours = (todayMinutes / 60).toFixed(1);
    
    // Update stats cards
    document.getElementById('todayHours').textContent = `${todayHours}h`;
    document.getElementById('activeTimer').textContent = currentTimer.running ? 'Active' : '00:00';
    
    // Update productivity stats
    document.getElementById('avgDailyHours').textContent = '2.6h';
    document.getElementById('totalJobsCompleted').textContent = '47';
    document.getElementById('efficiencyScore').textContent = '94%';
}

function initializeCharts() {
    // Weekly time chart
    const weeklyCtx = document.getElementById('weeklyTimeChart');
    if (weeklyCtx) {
        new Chart(weeklyCtx, {
            type: 'bar',
            data: {
                labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                datasets: [{
                    label: 'Hours Worked',
                    data: [3.2, 4.1, 2.8, 3.5, 2.5, 0, 0],
                    backgroundColor: 'rgba(13, 110, 253, 0.8)',
                    borderColor: 'rgba(13, 110, 253, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    title: {
                        display: true,
                        text: 'Weekly Hours Distribution'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Hours'
                        }
                    }
                }
            }
        });
    }
}

function updateQuickTimeDefaults() {
    const now = new Date();
    const oneHourAgo = new Date(now.getTime() - 60 * 60 * 1000);
    
    document.getElementById('quickStartTime').value = formatDateTimeLocal(oneHourAgo);
    document.getElementById('quickEndTime').value = formatDateTimeLocal(now);
}

function formatDateTimeLocal(date) {
    return date.toISOString().slice(0, 16);
}

function startClock() {
    setInterval(() => {
        const now = new Date();
        document.getElementById('currentTime').textContent = now.toLocaleTimeString();
    }, 1000);
}

function selectJob(jobId) {
    // Update job selector button
    const jobButton = document.querySelector('[data-bs-toggle="dropdown"]');
    const jobName = getJobName(jobId);
    jobButton.innerHTML = `<i class="bi bi-briefcase me-1"></i>Job: ${jobId}`;
    
    // Update active state in dropdown
    document.querySelectorAll('[data-job]').forEach(item => {
        item.classList.toggle('active', item.getAttribute('data-job') === jobId);
    });
    
    showAlert(`Now tracking time for ${jobName}`, 'info');
}

function applyFilter(filter) {
    // Update active state in filter dropdown
    document.querySelectorAll('[data-filter]').forEach(item => {
        item.classList.toggle('active', item.getAttribute('data-filter') === filter);
    });
    
    // In a real app, this would filter the displayed data
    showAlert(`Filter applied: ${filter}`, 'info');
}

function editTimeEntry(entryId) {
    const entry = timeLogs.find(log => log.id === entryId);
    if (entry) {
        // Populate quick form with entry data
        document.getElementById('quickJobSelect').value = entry.jobId;
        document.getElementById('quickActivityType').value = entry.activity;
        document.getElementById('quickStartTime').value = formatDateTimeLocal(entry.startTime);
        document.getElementById('quickEndTime').value = formatDateTimeLocal(entry.endTime);
        document.getElementById('quickDescription').value = entry.description;
        
        // Scroll to quick form
        document.getElementById('quickTimeForm').scrollIntoView({ behavior: 'smooth' });
        
        // Remove the original entry
        deleteTimeEntry(entryId, false);
        
        showAlert('Time entry loaded for editing', 'info');
    }
}

function deleteTimeEntry(entryId, showAlert = true) {
    timeLogs = timeLogs.filter(log => log.id !== entryId);
    
    if (showAlert) {
        showAlert('Time entry deleted', 'warning');
    }
    
    renderTodayLogs();
    renderRecentEntries();
    updateStats();
}

function exportTodayReport() {
    showAlert('Today\'s report generated and downloaded', 'success');
    // In real app, this would generate and download PDF
}

function exportWeeklyCSV() {
    showAlert('Weekly CSV exported successfully', 'success');
    // In real app, this would generate and download CSV
}

function exportMonthlySummary() {
    showAlert('Monthly summary generated', 'success');
    // In real app, this would generate monthly report
}

function generateCustomReport(e) {
    e.preventDefault();
    
    const startDate = document.getElementById('reportStartDate').value;
    const endDate = document.getElementById('reportEndDate').value;
    const jobFilter = document.getElementById('reportJobFilter').value;
    const activityFilter = document.getElementById('reportActivityFilter').value;
    const format = document.querySelector('input[name="reportFormat"]:checked').value;
    
    showAlert(`Custom report generated for ${startDate} to ${endDate} (${format.toUpperCase()})`, 'success');
    
    // Close modal
    const modal = bootstrap.Modal.getInstance(document.getElementById('customReportModal'));
    modal.hide();
}

function showAlert(message, type) {
    const alert = document.createElement('div');
    alert.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
    alert.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
    alert.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.body.appendChild(alert);
    
    setTimeout(() => {
        alert.remove();
    }, 5000);
}

// Reuse functions from main script
function toggleFullscreen() {
    if (!document.fullscreenElement) {
        document.documentElement.requestFullscreen();
        document.body.classList.add('fullscreen');
    } else {
        document.exitFullscreen();
        document.body.classList.remove('fullscreen');
    }
}

function setTheme(theme) {
    const html = document.documentElement;
    const darkModeCSS = document.getElementById('dark-mode-css');
    localStorage.setItem('theme', theme);
    
    if (theme === 'dark') {
        html.setAttribute('data-bs-theme', 'dark');
        darkModeCSS.disabled = false;
    } else {
        html.setAttribute('data-bs-theme', 'light');
        darkModeCSS.disabled = true;
    }
}

function loadUserPreferences() {
    const savedTheme = localStorage.getItem('theme') || 'light';
    setTheme(savedTheme);
}