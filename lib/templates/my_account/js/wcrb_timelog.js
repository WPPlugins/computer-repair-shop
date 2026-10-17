/**
 * RepairBuddy's Time log JavaScript File
 * 
 * @package RepairBuddy - WordPress Plugin
 * @version 3.8224
 */

(function( $ ) {
    'use strict';

    // Global variables
    // The active timer is persisted server-side (user meta). The client only
    // renders elapsed time, so reloads / browser sleep / device switches recover it.
    let currentTimer = {
        running: false,
        paused: false,
        startTime: null,   // Date of the first start (display only)
        elapsedBase: 0,    // active seconds accumulated before the current segment
        tickAnchor: null,  // client timestamp (ms) when the current segment began
        interval: null
    };

    let syncInterval = null;

    let timeLogs = [];

    const WCRBTIMELOG = {
        init: function() {
            this.initializeTimeLogs();
            this.restoreTimer();
            this.bindEvents();
            this.startClock();
            this.initializeCharts();
            this.initializeQuickTimeForm();
            this.startSyncPoll();
        },

        initializeTimeLogs: function() {
            this.updateStats();
            this.renderTodayEntries();
            this.updateQuickTimeDefaults();
        },

        initializeCharts: function() {
            this.initializeWeeklyChart();
        },

        initializeWeeklyChart: function() {
            const weeklyCtx = document.getElementById('weeklyTimeChart');
            if (!weeklyCtx) return;
            
            // Check if Chart.js is available
            if (typeof Chart === 'undefined') {
                console.error('Chart.js is not loaded');
                return;
            }
            
            // Destroy existing chart if it exists
            if (weeklyCtx.chart) {
                weeklyCtx.chart.destroy();
            }
            
            // Get chart data from localized variable or AJAX
            const chartData = wcrb_timelog_i18n.weekly_chart_data || {
                labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                data: [0, 0, 0, 0, 0, 0, 0]
            };
            
            weeklyCtx.chart = new Chart(weeklyCtx, {
                type: 'bar',
                data: {
                    labels: chartData.labels,
                    datasets: [{
                        label: wcrb_timelog_i18n.hours_worked || 'Hours Worked',
                        data: chartData.data,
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
                            text: wcrb_timelog_i18n.weekly_hours_chart || 'Weekly Hours Distribution'
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return `${context.dataset.label}: ${context.parsed.y} hours`;
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: wcrb_timelog_i18n.hours || 'Hours'
                            },
                            ticks: {
                                callback: function(value) {
                                    return value + 'h';
                                }
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            }
                        }
                    }
                }
            });
        },

        refreshChartData: function(period = 'week') {
            jQuery.ajax({
                url: wcrb_timelog_i18n.ajax_url,
                type: 'POST',
                data: {
                    action: 'wcrb_get_chart_data_tl',
                    nonce: wcrb_timelog_i18n.wcrb_timelog_nonce_field,
                    chart_type: 'weekly_hours',
                    period: period
                },
                success: (response) => {
                    if (response.success && response.data) {
                        this.updateChartData(response.data);
                    }
                },
                error: (error) => {
                    console.error('Failed to load chart data:', error);
                }
            });
        },

        updateChartData: function(chartData) {
            const weeklyCtx = document.getElementById('weeklyTimeChart');
            if (!weeklyCtx || !weeklyCtx.chart) return;
            
            weeklyCtx.chart.data.labels = chartData.labels;
            weeklyCtx.chart.data.datasets[0].data = chartData.data;
            weeklyCtx.chart.update();
        },

        bindEvents: function() {
            // Timer controls
            const startTimerBtn = document.getElementById('startTimer');
            const pauseTimerBtn = document.getElementById('pauseTimer');
            const stopTimerBtn  = document.getElementById('stopTimer');

            if (startTimerBtn) {
                startTimerBtn.addEventListener('click', this.startTimer.bind(this));
            }
            if (stopTimerBtn) {
                stopTimerBtn.addEventListener('click', this.stopTimer.bind(this));
            }
            if (pauseTimerBtn) {
                pauseTimerBtn.addEventListener('click', this.pauseTimer.bind(this));
            }

            // Re-sync when the tab/phone wakes up or regains focus
            document.addEventListener('visibilitychange', () => {
                if (!document.hidden) {
                    WCRBTIMELOG.syncActiveTimer();
                }
            });
            window.addEventListener('focus', () => {
                WCRBTIMELOG.syncActiveTimer();
            });

            const jobDeviceSelect = $('#timeLogJobDeviceSelect');
            if (jobDeviceSelect.length) {
                jobDeviceSelect.on('change', function() {
                    const selectedValue = $(this).val();
                    if (selectedValue) {
                        WCRBTIMELOG.redirectUserToTimeLogPage(selectedValue);
                    }
                });
            }

            // Chart period switcher
            const periodButtons = document.querySelectorAll('[data-chart-period]');
            periodButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const period = this.getAttribute('data-chart-period');
                    WCRBTIMELOG.refreshChartData(period);
                    
                    // Update active button
                    periodButtons.forEach(btn => {
                        btn.classList.remove('active');
                        btn.classList.remove('btn-primary');
                        btn.classList.add('btn-outline-primary');
                    });
                    this.classList.add('active');
                    this.classList.remove('btn-outline-primary');
                    this.classList.add('btn-primary');
                });
            });

            // Real-time validation for timer fields
            const workDescription = document.getElementById('workDescription');
            const activityType = document.getElementById('activityType');
            
            if (workDescription && activityType && startTimerBtn) {
                // Validation function
                const validateTimerFields = () => {
                    const hasDescription = workDescription.value.trim() !== '';
                    const hasActivity = activityType.value !== '';
                    startTimerBtn.disabled = !(hasDescription && hasActivity) || currentTimer.running;
                    
                    // Add visual feedback using Bootstrap classes
                    if (!hasDescription) {
                        workDescription.classList.add('is-invalid');
                    } else {
                        workDescription.classList.remove('is-invalid');
                        workDescription.classList.add('is-valid');
                    }
                    
                    if (!hasActivity) {
                        activityType.classList.add('is-invalid');
                    } else {
                        activityType.classList.remove('is-invalid');
                        activityType.classList.add('is-valid');
                    }
                };
                
                // Attach event listeners
                workDescription.addEventListener('input', validateTimerFields);
                activityType.addEventListener('change', validateTimerFields);
                
                // Initial validation on page load
                validateTimerFields();
            }

            // Chart period dropdown
            const periodDropdownItems = document.querySelectorAll('[data-chart-period]');
            const periodDropdownButton = document.querySelector('.dropdown-toggle[data-bs-toggle="dropdown"]');
            
            periodDropdownItems.forEach(item => {
                item.addEventListener('click', function(e) {
                    e.preventDefault();
                    const period = this.getAttribute('data-chart-period');
                    const periodText = this.textContent.trim();
                    
                    // Update dropdown button text
                    if (periodDropdownButton) {
                        // Remove icon if you want to keep just text
                        periodDropdownButton.innerHTML = periodText;
                    }
                    
                    // Update active state
                    periodDropdownItems.forEach(dropdownItem => {
                        dropdownItem.classList.remove('active');
                    });
                    this.classList.add('active');
                    
                    // Refresh chart data
                    WCRBTIMELOG.refreshChartData(period);
                });
            });
        },

        /**
         * Restore an active timer from the localized server payload on load.
         */
        restoreTimer: function() {
            const active = (typeof wcrb_timelog_i18n !== 'undefined') ? wcrb_timelog_i18n.active_timer : null;
            if (!active) return;
            if (!document.getElementById('currentTimeEntry')) return;

            this.applyTimerState(active);
        },

        /**
         * Apply a timer payload from the server to the UI and local state.
         */
        applyTimerState: function(timer) {
            if (!timer) return;

            currentTimer.elapsedBase = parseInt(timer.elapsed_seconds, 10) || 0;

            if (timer.started_at_utc) {
                currentTimer.startTime = new Date(parseInt(timer.started_at_utc, 10) * 1000);
            } else if (!currentTimer.startTime) {
                currentTimer.startTime = new Date();
            }

            if (timer.status === 'running') {
                currentTimer.running = true;
                currentTimer.paused  = false;
                currentTimer.tickAnchor = Date.now();
                if (currentTimer.interval) clearInterval(currentTimer.interval);
                currentTimer.interval = setInterval(this.updateTimerDisplay.bind(this), 1000);
                this.setTimerUI('running', true);
            } else {
                currentTimer.running = false;
                currentTimer.paused  = true;
                currentTimer.tickAnchor = null;
                if (currentTimer.interval) {
                    clearInterval(currentTimer.interval);
                    currentTimer.interval = null;
                }
                this.setTimerUI('paused', true);
            }

            this.updateTimerDisplay();
            this.updateStartTimeLabel();
        },

        setTimerUI: function(state, fieldsDisabled) {
            const startBtn = document.getElementById('startTimer');
            const pauseBtn = document.getElementById('pauseTimer');
            const stopBtn  = document.getElementById('stopTimer');
            const status   = document.getElementById('timerStatus');
            const entry    = document.getElementById('currentTimeEntry');

            if (startBtn) startBtn.disabled = (state === 'running');
            if (pauseBtn) pauseBtn.disabled = (state !== 'running');
            if (stopBtn)  stopBtn.disabled  = (state === 'stopped');

            if (status) {
                if (state === 'running') {
                    status.textContent = wcrb_timelog_i18n.timer_running;
                    status.className   = 'badge bg-success float-end';
                } else if (state === 'paused') {
                    status.textContent = wcrb_timelog_i18n.timer_paused;
                    status.className   = 'badge bg-warning float-end';
                } else {
                    status.textContent = wcrb_timelog_i18n.timer_stopped;
                    status.className   = 'badge bg-secondary float-end';
                }
            }

            if (entry) {
                entry.classList.toggle('active', state === 'running');
                entry.classList.toggle('paused', state === 'paused');
            }

            if (fieldsDisabled) {
                const workDescription = document.getElementById('workDescription');
                const activityType    = document.getElementById('activityType');
                const isBillable      = document.getElementById('isBillable');
                if (workDescription) workDescription.disabled = true;
                if (activityType)    activityType.disabled    = true;
                if (isBillable)      isBillable.disabled      = true;

                const $jobDeviceSelect = $('#timeLogJobDeviceSelect');
                if ($jobDeviceSelect.length) {
                    $jobDeviceSelect.prop('disabled', true).trigger('change.select2');
                }
            }
        },

        updateStartTimeLabel: function() {
            const el = document.getElementById('startTime');
            if (el && currentTimer.startTime) {
                el.textContent = currentTimer.startTime.toLocaleTimeString();
            }
        },

        parseJobDeviceValue: function(value) {
            const result = { jobId: '', deviceId: '', deviceSerial: '', deviceIndex: '0' };
            if (!value) return result;

            const parts = value.split('|');
            result.jobId = parts[0] || '';

            if (parts[1] && parts[1] !== '0') {
                if (parts[1].includes('-')) {
                    const deviceParts = parts[1].split('-');
                    result.deviceId = deviceParts[0] || '';
                    result.deviceSerial = deviceParts[1] || '';
                } else {
                    result.deviceId = parts[1];
                }
            }
            result.deviceIndex = parts[2] || '0';
            return result;
        },

        responseMessage: function(response, fallback) {
            if (response && response.data) {
                if (typeof response.data === 'string') return response.data;
                if (response.data.message) return response.data.message;
            }
            return fallback;
        },

        startTimer: function() {
            // If paused, "Start" resumes the paused timer.
            if (currentTimer.paused) {
                this.resumeTimer();
                return;
            }

            if (currentTimer.running) {
                return;
            }

            // Validate required fields before starting timer
            const workDescription = document.getElementById('workDescription');
            const activityType = document.getElementById('activityType');

            if (!workDescription || !workDescription.value.trim()) {
                this.showAlert(wcrb_timelog_i18n.work_description_required, 'danger');
                if (workDescription) {
                    workDescription.classList.add('is-invalid');
                    workDescription.focus();
                }
                return;
            }

            if (!activityType || !activityType.value) {
                this.showAlert(wcrb_timelog_i18n.activity_type_required, 'danger');
                if (activityType) {
                    activityType.classList.add('is-invalid');
                    activityType.focus();
                }
                return;
            }

            const parsed = this.parseJobDeviceValue($('#timeLogJobDeviceSelect').val());
            if (!parsed.jobId) {
                this.showAlert(wcrb_timelog_i18n.timer_start_error, 'danger');
                return;
            }

            const startBtn = document.getElementById('startTimer');
            if (startBtn) startBtn.disabled = true;

            jQuery.ajax({
                url: wcrb_timelog_i18n.ajax_url,
                type: 'POST',
                data: {
                    action: 'wcrb_start_timer',
                    nonce: wcrb_timelog_i18n.wcrb_timelog_nonce_field,
                    job_id: parsed.jobId,
                    device_id: parsed.deviceId,
                    device_serial: parsed.deviceSerial,
                    device_index: parsed.deviceIndex,
                    activity: String(activityType.value),
                    priority: 'medium',
                    work_description: String(workDescription.value.trim()),
                    is_billable: document.getElementById('isBillable') ? document.getElementById('isBillable').value : '1'
                },
                success: (response) => {
                    if (response && response.success && response.data.timer) {
                        this.applyTimerState(response.data.timer);
                        this.showAlert(response.data.message || wcrb_timelog_i18n.timer_started, 'success');
                    } else {
                        if (startBtn) startBtn.disabled = false;
                        this.showAlert(this.responseMessage(response, wcrb_timelog_i18n.timer_start_error), 'danger');
                    }
                },
                error: () => {
                    if (startBtn) startBtn.disabled = false;
                    this.showAlert(wcrb_timelog_i18n.timer_start_error, 'danger');
                }
            });
        },

        pauseTimer: function() {
            if (!currentTimer.running) return;

            const pauseBtn = document.getElementById('pauseTimer');
            if (pauseBtn) pauseBtn.disabled = true;

            jQuery.ajax({
                url: wcrb_timelog_i18n.ajax_url,
                type: 'POST',
                data: {
                    action: 'wcrb_pause_timer',
                    nonce: wcrb_timelog_i18n.wcrb_timelog_nonce_field
                },
                success: (response) => {
                    if (response && response.success && response.data.timer) {
                        this.applyTimerState(response.data.timer);
                        this.showAlert(response.data.message || wcrb_timelog_i18n.timer_paused, 'warning');
                    } else {
                        if (pauseBtn) pauseBtn.disabled = false;
                        this.showAlert(this.responseMessage(response, wcrb_timelog_i18n.timer_pause_error), 'danger');
                    }
                },
                error: () => {
                    if (pauseBtn) pauseBtn.disabled = false;
                    this.showAlert(wcrb_timelog_i18n.timer_pause_error, 'danger');
                }
            });
        },

        resumeTimer: function() {
            const startBtn = document.getElementById('startTimer');
            if (startBtn) startBtn.disabled = true;

            jQuery.ajax({
                url: wcrb_timelog_i18n.ajax_url,
                type: 'POST',
                data: {
                    action: 'wcrb_resume_timer',
                    nonce: wcrb_timelog_i18n.wcrb_timelog_nonce_field
                },
                success: (response) => {
                    if (response && response.success && response.data.timer) {
                        this.applyTimerState(response.data.timer);
                        this.showAlert(response.data.message || wcrb_timelog_i18n.timer_resumed, 'success');
                    } else {
                        if (startBtn) startBtn.disabled = false;
                        this.showAlert(this.responseMessage(response, wcrb_timelog_i18n.timer_resume_error), 'danger');
                    }
                },
                error: () => {
                    if (startBtn) startBtn.disabled = false;
                    this.showAlert(wcrb_timelog_i18n.timer_resume_error, 'danger');
                }
            });
        },

        /**
         * Poll the server so a second device / shared tablet stays in sync.
         */
        startSyncPoll: function() {
            if (syncInterval) return;
            // Only relevant when the interactive timer is present (Pro screens).
            if (!document.getElementById('startTimer')) return;
            syncInterval = setInterval(() => {
                this.syncActiveTimer();
            }, 60000);
        },

        syncActiveTimer: function() {
            if (document.hidden) return;
            if (typeof wcrb_timelog_i18n === 'undefined') return;
            if (!document.getElementById('startTimer')) return;

            jQuery.ajax({
                url: wcrb_timelog_i18n.ajax_url,
                type: 'POST',
                data: {
                    action: 'wcrb_get_active_timer',
                    nonce: wcrb_timelog_i18n.wcrb_timelog_nonce_field
                },
                success: (response) => {
                    const timer = (response && response.success && response.data) ? response.data.timer : null;

                    if (!timer) {
                        // Stopped elsewhere; refresh to show the updated logs.
                        if (currentTimer.running || currentTimer.paused) {
                            window.location.reload();
                        }
                        return;
                    }

                    // Started elsewhere while this page was open.
                    if (!currentTimer.running && !currentTimer.paused) {
                        window.location.reload();
                        return;
                    }

                    // Re-anchor from the server without a full reload.
                    currentTimer.elapsedBase = parseInt(timer.elapsed_seconds, 10) || 0;
                    if (timer.status === 'running') {
                        currentTimer.running = true;
                        currentTimer.paused  = false;
                        currentTimer.tickAnchor = Date.now();
                        if (!currentTimer.interval) {
                            currentTimer.interval = setInterval(this.updateTimerDisplay.bind(this), 1000);
                        }
                        this.setTimerUI('running', true);
                    } else {
                        currentTimer.running = false;
                        currentTimer.paused  = true;
                        currentTimer.tickAnchor = null;
                        if (currentTimer.interval) {
                            clearInterval(currentTimer.interval);
                            currentTimer.interval = null;
                        }
                        this.setTimerUI('paused', true);
                    }
                    this.updateTimerDisplay();
                }
            });
        },

        stopTimer: function() {
            if (!currentTimer.running && !currentTimer.paused) return;

            const workDescription = document.getElementById('workDescription');
            const activityType = document.getElementById('activityType');
            const isBillableEl = document.getElementById('isBillable');

            const stopBtn = document.getElementById('stopTimer');
            const originalText = stopBtn ? stopBtn.innerHTML : '';
            if (stopBtn) {
                stopBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Saving...';
                stopBtn.disabled = true;
            }

            // The server owns timing + persistence; only editable fields are sent.
            jQuery.ajax({
                url: wcrb_timelog_i18n.ajax_url,
                type: 'POST',
                data: {
                    action: 'wcrb_stop_timer',
                    nonce: wcrb_timelog_i18n.wcrb_timelog_nonce_field,
                    time_type: 'time_charge',
                    work_description: workDescription ? String(workDescription.value.trim()) : '',
                    activity: activityType ? String(activityType.value) : '',
                    is_billable: isBillableEl ? String(isBillableEl.value) : '1'
                },
                success: (response) => {
                    if (stopBtn) {
                        stopBtn.innerHTML = originalText;
                        stopBtn.disabled = false;
                    }

                    if (response && response.success) {
                        this.showAlert(this.responseMessage(response, wcrb_timelog_i18n.time_entry_saved), 'success');
                        setTimeout(() => {
                            window.location.reload();
                        }, 1500);
                    } else {
                        this.showAlert(this.responseMessage(response, wcrb_timelog_i18n.save_error), 'danger');
                    }
                },
                error: () => {
                    if (stopBtn) {
                        stopBtn.innerHTML = originalText;
                        stopBtn.disabled = false;
                    }
                    this.showAlert(wcrb_timelog_i18n.timer_stop_error, 'danger');
                }
            });
        },

        resetTimer: function() {
            // Just clear the timer interval and reset variables
            currentTimer.running = false;
            currentTimer.paused = false;
            currentTimer.startTime = null;
            currentTimer.elapsedBase = 0;
            currentTimer.tickAnchor = null;
            if (currentTimer.interval) {
                clearInterval(currentTimer.interval);
                currentTimer.interval = null;
            }
            
            // Optionally reset the timer display
            const timerEl = document.getElementById('currentTimer');
            if (timerEl) timerEl.textContent = '00:00:00';
            const startEl = document.getElementById('startTime');
            if (startEl) startEl.textContent = '--:--';

            this.setTimerUI('stopped', false);

            // Clear the form fields if you want
            const workDescription = document.getElementById('workDescription');
            const activityType = document.getElementById('activityType');
            if (workDescription) workDescription.value = '';
            if (activityType) activityType.value = '';
            
            // Re-enable job/device select
            const $jobDeviceSelect = $('#timeLogJobDeviceSelect');
            if ($jobDeviceSelect.length) {
                $jobDeviceSelect.prop('disabled', false).trigger('change.select2');
            }
        },

        updateTimerDisplay: function() {
            const el = document.getElementById('currentTimer');
            if (!el) return;

            let seconds = currentTimer.elapsedBase || 0;
            if (currentTimer.running && currentTimer.tickAnchor) {
                seconds += Math.floor((Date.now() - currentTimer.tickAnchor) / 1000);
            }
            if (seconds < 0) seconds = 0;

            const hours   = Math.floor(seconds / 3600);
            const minutes = Math.floor((seconds % 3600) / 60);
            const secs    = seconds % 60;

            el.textContent =
                `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}:${secs.toString().padStart(2, '0')}`;
        },

        initializeQuickTimeForm: function() {
            const quickTimeForm = document.getElementById('quickTimeForm');
            if (!quickTimeForm) return;
            
            quickTimeForm.addEventListener('submit', this.handleQuickTimeSubmit.bind(this));
            
            // Set default times
            this.setQuickTimeDefaults();
        },

        /**
         * Set default times for quick time form
         */
        setQuickTimeDefaults: function() {
            const now = new Date();
            const oneHourLater = new Date(now.getTime() + (60 * 60 * 1000));
            
            const quickStartTime = document.getElementById('quickStartTime');
            const quickEndTime = document.getElementById('quickEndTime');
            
            if (quickStartTime) {
                quickStartTime.value = this.formatDateTimeLocal(now);
            }
            if (quickEndTime) {
                quickEndTime.value = this.formatDateTimeLocal(oneHourLater);
            }
        },

        handleQuickTimeSubmit: function(e) {
            e.preventDefault();
            
            const form = e.target;
            const submitButton = form.querySelector('button[type="submit"]');
            const originalButtonText = submitButton.innerHTML;
            
            // Show loading state
            submitButton.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> ' + 
                                    (wcrb_timelog_i18n.saving_time_entry || 'Saving...');
            submitButton.disabled = true;
            
            // Get form data
            const formData = new FormData(form);
            const formDataObj = {};
            
            // Convert FormData to object
            for (let [key, value] of formData.entries()) {
                formDataObj[key] = value;
            }
            
            // Get and convert datetime-local values to ISO strings
            const startTimeInput = formDataObj.manual_start_time;
            const endTimeInput = formDataObj.manual_end_time;
            
            if (!startTimeInput || !endTimeInput) {
                this.showAlert(wcrb_timelog_i18n.enter_start_end_times || 'Please enter both start and end times.', 'danger');
                this.resetQuickTimeButton(submitButton, originalButtonText);
                return;
            }
            
            // Convert datetime-local to Date objects
            const start = new Date(startTimeInput);
            const end = new Date(endTimeInput);
            const diffMs = end - start;
            const totalMinutes = Math.round(diffMs / (1000 * 60));
            
            if (totalMinutes <= 0) {
                this.showAlert(wcrb_timelog_i18n.end_time_after_start || 'End time must be after start time.', 'danger');
                this.resetQuickTimeButton(submitButton, originalButtonText);
                return;
            }
            
            // Convert to ISO strings like stopTimer does
            const startTimeISO = start.toISOString();
            const endTimeISO = end.toISOString();
            
            const timeLogData = {
                start_time: startTimeISO, // Use ISO string
                end_time: endTimeISO, // Use ISO string
                total_minutes: totalMinutes,
                activity: formDataObj.timelog_activity_type || '',
                work_description: formDataObj.manual_entry_description || '',
                job_id: parseInt(formDataObj.jobId) || 0,
                device_id: formDataObj.deviceId || '',
                device_serial: formDataObj.deviceSerial || '',
                device_index: formDataObj.deviceIndex || '0',
                is_billable: formDataObj.isBillable_manual || '1',
                priority: 'medium',
                work_description: formDataObj.manual_entry_description || '',
                time_type: 'manual_entry',
                technician_id: wcrb_timelog_i18n.current_user_id || 0
            };
            
            // Validate required fields
            const requiredFields = ['job_id', 'activity', 'work_description'];
            for (const field of requiredFields) {
                if (!timeLogData[field]) {
                    const fieldNames = {
                        'job_id': 'Job ID',
                        'activity': 'Activity Type',
                        'work_description': 'Description'
                    };
                    this.showAlert(`${fieldNames[field] || field} is required.`, 'danger');
                    this.resetQuickTimeButton(submitButton, originalButtonText);
                    return;
                }
            }
            
            // Send AJAX request - SAME FORMAT AS stopTimer
            jQuery.ajax({
                url: wcrb_timelog_i18n.ajax_url,
                type: 'POST',
                data: {
                    action: 'wcrb_save_time_entry',
                    nonce: formDataObj.wcrb_timelog_nonce_field,
                    time_log_data: timeLogData
                },
                success: (response) => {
                    if (response.success) {
                        // Show success message briefly then reload page
                        this.showAlert(
                            response.data.message || 
                            `Time entry saved! (${totalMinutes} minutes)`, 
                            'success'
                        );
                        
                        // Reload page after 1.5 seconds
                        setTimeout(() => {
                            window.location.reload();
                        }, 1500);
                        
                    } else {
                        this.showAlert(response.data || 'Failed to save time entry.', 'danger');
                        this.resetQuickTimeButton(submitButton, originalButtonText);
                    }
                },
                error: (xhr, status, error) => {
                    this.showAlert('An error occurred. Please try again.', 'danger');
                    this.resetQuickTimeButton(submitButton, originalButtonText);
                }
            });
        },

        /**
         * Reset quick time form button state
         * @param {HTMLElement} button - Submit button
         * @param {string} originalText - Original button HTML
         */
        resetQuickTimeButton: function(button, originalText) {
            if (button) {
                button.innerHTML = originalText;
                button.disabled = false;
            }
        },


        renderTodayEntries: function() {
            //Will update today entries on submissions
        },

        updateStats: function() {
            //States update will work differently based on actual data source
        },

        updateQuickTimeDefaults: function() {
            const now = new Date();
            const oneHourAgo = new Date(now.getTime() - 60 * 60 * 1000);
            
            const quickStartTime = document.getElementById('quickStartTime');
            const quickEndTime = document.getElementById('quickEndTime');
            
            if (quickStartTime) quickStartTime.value = this.formatDateTimeLocal(oneHourAgo);
            if (quickEndTime) quickEndTime.value = this.formatDateTimeLocal(now);
        },

        formatDateTimeLocal: function(date) {
            // Handle timezone offset properly
            const offset = date.getTimezoneOffset() * 60000;
            const localDate = new Date(date.getTime() - offset);
            return localDate.toISOString().slice(0, 16);
        },

        redirectUserToTimeLogPage: function(selectedValue) {
            // Parse the selected value: "job_id|device_id-device_serial|device_index"
            const parts = selectedValue.split('|');
            const job_id = parts[0];
            
            let device_id = '';
            let device_serial = '';
            const device_index = parts[2] || '0';
            
            // Parse device part which could be "device_id" or "device_id-device_serial"
            const devicePart = parts[1];
            if (devicePart && devicePart !== '0') {
                if (devicePart.includes('-')) {
                    const deviceParts = devicePart.split('-');
                    device_id = deviceParts[0];
                    device_serial = deviceParts[1];
                } else {
                    device_id = devicePart;
                }
            }
            
            const baseUrl = wcrb_timelog_i18n.timelog_page_url;
            const url = new URL(baseUrl, window.location.origin);
            
            // Add screen parameter
            url.searchParams.set('screen', 'timelog');
            
            // Add job parameters
            url.searchParams.set('job_id', job_id);
            if (device_id) {
                url.searchParams.set('device_id', device_id);
            }
            if (device_serial) {
                url.searchParams.set('device_serial', device_serial);
            }
            if (device_index && device_index !== '0') {
                url.searchParams.set('device_index', device_index);
            }
            
            window.location.href = url.toString();
        },

        startClock: function() {
            setInterval(() => {
                const now = new Date();
                const currentTimeEl = document.getElementById('currentTime');
                if (currentTimeEl) {
                    currentTimeEl.textContent = now.toLocaleTimeString();
                }
            }, 1000);
        },

        escapeHtml: function(unsafe) {
            if (unsafe === null || unsafe === undefined) return '';
            return unsafe.toString()
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;")
                .replace(/'/g, "&#039;");
        },

        showAlert: function(message, type) {
            const alert = document.createElement('div');
            alert.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
            alert.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
            alert.innerHTML = `
                ${this.escapeHtml(message)}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            
            document.body.appendChild(alert);
            
            setTimeout(() => {
                if (alert.parentNode) {
                    alert.remove();
                }
            }, 5000);
        }
    };

    // Initialize when DOM is ready
    document.addEventListener( 'DOMContentLoaded', function() {
        WCRBTIMELOG.init();
    } );

    // Export for global access
    window.WCRBTIMELOG = WCRBTIMELOG;

})( jQuery );