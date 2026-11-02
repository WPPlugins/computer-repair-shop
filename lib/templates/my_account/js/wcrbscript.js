/**
 * WordPress Dashboard Functionality
 * 
 * @package RepairBuddy - WordPress Plugin
 * @version 3.8230
 */

(function( $ ) {
    'use strict';

    const WordPressDashboard = {

        /**
         * Chart instances storage
         */
        charts: {
            revenue: null,
            jobStatus: null,
            deviceType: null,
            performance: null,
            customerJobs: null,
            customerStatus: null
        },

        /**
         * Current chart period
         */
        currentPeriod: 'weekly',

        /**
         * Track if already initialized
         */
        initialized: false,

        /**
         * Initialize dashboard functionality
         */
        init: function() {
            // Prevent double initialization
            if (this.initialized) {
                return;
            }
            
            // Mark as initialized
            this.initialized = true;

            // Only the dashboard/customer dashboard render <canvas> charts. The other
            // screens (approx. 20 of them) still load this script for the top bar and
            // theme, but must not fire the chart-data request they have no use for.
            const hasCharts = !! (
                document.getElementById('revenueChart') ||
                document.getElementById('customerJobsChart') ||
                document.getElementById('deviceTypeChart') ||
                document.getElementById('performanceChart')
            );

            const afterCharts = () => {
                this.initializeCharts();
                this.initializeEventListeners();
                this.loadUserPreferences();
                this.bindWordPressHooks();
                this.startBootstrapTooltips();
            };

            this.initializeEventListeners();
            this.loadUserPreferences();
            this.bindWordPressHooks();

            if (!hasCharts) {
                this.startBootstrapTooltips();
                return;
            }

            // Charts: fetch their dataset, then draw. If the request fails we still
            // draw the (empty/zero) chart shells so the layout doesn't collapse.
            this.destroyAllCharts();
            this.loadRealData().then(afterCharts).catch(afterCharts);
        },

        /**
         * Destroy all existing charts
         */
        destroyAllCharts: function() {
            Object.keys(this.charts).forEach(chartName => {
                if (this.charts[chartName] !== null && this.charts[chartName] !== undefined) {
                    try {
                        this.charts[chartName].destroy();
                        this.charts[chartName] = null;
                    } catch (error) {
                        // Silent error
                    }
                }
            });
        },

        /**
         * Load real data from server
         */
        loadRealData: function() {
            return new Promise((resolve, reject) => {
                // Use wcrbAjax if available, otherwise wcrb_ajax
                const ajaxObject = window.wcrbAjax || window.wcrb_ajax;
                
                if (!ajaxObject || !ajaxObject.ajax_url) {
                    resolve();
                    return;
                }

                $.ajax({
                    url: ajaxObject.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'wcrb_get_chart_data',
                        period: this.currentPeriod,
                        nonce: ajaxObject.nonce
                    },
                    success: (response) => {
                        if (response.success) {
                            // Store only dynamic chart data (revenue and customerJobs)
                            window.myPluginChartData = {
                                revenue: response.data.revenue || null,
                                customerJobs: response.data.customerJobs || null
                            };
                            
                            // Store static chart data separately
                            window.staticChartData = {
                                jobStatus: response.data.jobStatus || null,
                                deviceType: response.data.deviceType || null,
                                performance: response.data.performance || null,
                                customerStatus: response.data.customerStatus || null
                            };
                            resolve();
                        } else {
                            reject(new Error('Server returned error'));
                        }
                    }
                });
            });
        },

        /**
         * Safe translation function
         */
        __: function( text ) {
            if ( typeof wp !== 'undefined' && wp.i18n && wp.i18n.__ ) {
                return wp.i18n.__( text, 'computer-repair-shop' );
            }
            return text;
        },

        /**
         * Initialize all charts
         */
        initializeCharts: function() {
            const revenueChart = document.getElementById('revenueChart');
            const customerJobsChart = document.getElementById('customerJobsChart');
            
            // Check if we're on staff or customer dashboard
            if (revenueChart) {
                // Staff dashboard
                this.initializeRevenueChart();
                this.initializeJobStatusChart();
            } else if (customerJobsChart) {
                // Customer dashboard
                this.initializeCustomerJobsChart();
                this.initializeCustomerStatusChart();
            }
            
            // These charts exist on both dashboards
            if (document.getElementById('deviceTypeChart')) {
                this.initializeDeviceTypeChart();
            }
            
            if (document.getElementById('performanceChart')) {
                this.initializePerformanceChart();
            }
        },

        /**
         * Chart colours for the current palette.
         *
         * The datasets used Bootstrap blue/green, which ignored the shop's brand and
         * the theme. Reading the CSS tokens keeps charts in step with whatever
         * Primary/Secondary the admin picked.
         */
        chartPalette: function() {
            const styles = window.getComputedStyle( document.documentElement );
            const read   = ( name, fallback ) => ( styles.getPropertyValue( name ) || '' ).trim() || fallback;
            const hex    = read( '--wcrb-brand', '#0d6efd' );
            const accent = read( '--wcrb-brand-accent', '#fd6742' );

            // rgba() from #rrggbb for the filled areas under the line.
            const tint = ( color, alpha ) => {
                const m = /^#([0-9a-f]{6})$/i.exec( color );
                if ( ! m ) {
                    return color;
                }
                const n = parseInt( m[1], 16 );
                return 'rgba(' + ( ( n >> 16 ) & 255 ) + ',' + ( ( n >> 8 ) & 255 ) + ',' + ( n & 255 ) + ',' + alpha + ')';
            };

            return {
                primary: hex,
                primaryFill: tint( hex, 0.1 ),
                accent: accent,
                accentFill: tint( accent, 0.1 ),
                success: '#198754'
            };
        },
        /**
         * Initialize Revenue Chart
         */
        initializeRevenueChart: function() {
            const revenueCtx = document.getElementById('revenueChart');
            
            if (!revenueCtx) {
                return;
            }

            // Get data from WordPress
            const chartData = this.getRevenueChartData();

            try {
                // Destroy existing chart if it exists
                if (this.charts.revenue !== null && this.charts.revenue !== undefined) {
                    try {
                        this.charts.revenue.destroy();
                    } catch (error) {
                        // Silent error
                    }
                }

                // Check if Chart.js is available
                if (typeof Chart === 'undefined') {
                    return;
                }

                // Ensure we have arrays
                const labels = Array.isArray(chartData.labels) ? chartData.labels : [];
                const revenue = Array.isArray(chartData.revenue) ? chartData.revenue : [];
                const jobs = Array.isArray(chartData.jobs) ? chartData.jobs : [];
                
                // If no data, show placeholder
                if (labels.length === 0 || (revenue.length === 0 && jobs.length === 0)) {
                    labels.push('No Data');
                    revenue.push(0);
                    jobs.push(0);
                }

                const palette = this.chartPalette();

                this.charts.revenue = new Chart(revenueCtx, {
                    type: 'line',
                    data: {
                        labels: labels,
                        datasets: [{
                            label: this.__('Revenue'),
                            data: revenue,
                            borderColor: palette.primary,
                            backgroundColor: palette.primaryFill,
                            borderWidth: 3,
                            fill: true,
                            tension: 0.4,
                            pointBackgroundColor: palette.primary,
                            pointBorderColor: '#fff',
                            pointBorderWidth: 2,
                            pointRadius: 4,
                            pointHoverRadius: 6
                        }, {
                            label: this.__('Jobs Completed'),
                            data: jobs,
                            borderColor: palette.success,
                            backgroundColor: palette.accentFill,
                            borderWidth: 2,
                            fill: true,
                            tension: 0.4,
                            yAxisID: 'y1',
                            pointBackgroundColor: palette.success,
                            pointBorderColor: '#fff',
                            pointBorderWidth: 2,
                            pointRadius: 4,
                            pointHoverRadius: 6
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'top',
                                labels: {
                                    usePointStyle: true,
                                    padding: 20
                                }
                            },
                            tooltip: {
                                mode: 'index',
                                intersect: false,
                                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                                titleFont: {
                                    size: 14
                                },
                                bodyFont: {
                                    size: 13
                                },
                                padding: 12,
                                callbacks: {
                                    label: function(context) {
                                        let label = context.dataset.label || '';
                                        if (label) {
                                            label += ': ';
                                        }
                                        if (context.parsed.y !== null) {
                                            if (context.datasetIndex === 0) {
                                                // Revenue - format as currency
                                                return label + new Intl.NumberFormat('en-US', {
                                                    style: 'currency',
                                                    currency: 'USD'
                                                }).format(context.parsed.y);
                                            } else {
                                                // Jobs - format as integer
                                                return label + Math.round(context.parsed.y) + ' jobs';
                                            }
                                        }
                                        return label;
                                    }
                                }
                            }
                        },
                        interaction: {
                            intersect: false,
                            mode: 'index'
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                title: {
                                    display: true,
                                    text: this.__('Revenue'),
                                    font: {
                                        size: 14,
                                        weight: 'bold'
                                    }
                                },
                                ticks: {
                                    callback: function(value) {
                                        return new Intl.NumberFormat('en-US', {
                                            style: 'currency',
                                            currency: 'USD',
                                            minimumFractionDigits: 0,
                                            maximumFractionDigits: 0
                                        }).format(value);
                                    }
                                },
                                grid: {
                                    color: 'rgba(0, 0, 0, 0.1)'
                                }
                            },
                            y1: {
                                beginAtZero: true,
                                position: 'right',
                                title: {
                                    display: true,
                                    text: this.__('Jobs Completed'),
                                    font: {
                                        size: 14,
                                        weight: 'bold'
                                    }
                                },
                                grid: {
                                    drawOnChartArea: false
                                },
                                ticks: {
                                    callback: function(value) {
                                        return Math.round(value) + '';
                                    }
                                }
                            },
                            x: {
                                grid: {
                                    color: 'rgba(0, 0, 0, 0.1)'
                                },
                                ticks: {
                                    maxRotation: 0
                                }
                            }
                        }
                    }
                });
            } catch (error) {
                this.charts.revenue = null;
            }
        },

        /**
         * Initialize Job Status Chart
         */
        initializeJobStatusChart: function() {
            const jobStatusCtx = document.getElementById( 'jobStatusChart' );
            
            if ( ! jobStatusCtx ) {
                return;
            }

            const chartData = this.getJobStatusData();

            try {
                // Destroy existing chart if it exists
                if (this.charts.jobStatus !== null && this.charts.jobStatus !== undefined) {
                    try {
                        this.charts.jobStatus.destroy();
                    } catch (error) {
                        // Silent error
                    }
                }

                this.charts.jobStatus = new Chart( jobStatusCtx, {
                    type: 'doughnut',
                    data: {
                        labels: [
                            this.__( 'Completed' ),
                            this.__( 'In Progress' ),
                            this.__( 'Pending' ),
                            this.__( 'Cancelled' )
                        ],
                        datasets: [{
                            data: chartData,
                            backgroundColor: [
                                '#198754',
                                '#0dcaf0',
                                '#ffc107',
                                '#dc3545'
                            ],
                            borderWidth: 3,
                            borderColor: '#fff',
                            hoverBorderWidth: 4,
                            hoverBorderColor: '#fff'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    padding: 20,
                                    usePointStyle: true,
                                    font: {
                                        size: 13
                                    }
                                }
                            },
                            tooltip: {
                                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                                titleFont: {
                                    size: 14
                                },
                                bodyFont: {
                                    size: 13
                                },
                                padding: 12,
                                callbacks: {
                                    label: function(context) {
                                        const label = context.label || '';
                                        const value = context.raw || 0;
                                        const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                        const percentage = total > 0 ? Math.round((value / total) * 100) : 0;
                                        return `${label}: ${value} jobs (${percentage}%)`;
                                    }
                                }
                            }
                        },
                        cutout: '65%'
                    }
                } );
            } catch (error) {
                this.charts.jobStatus = null;
            }
        },

        /**
         * Initialize Device Type Chart
         */
        initializeDeviceTypeChart: function() {
            const deviceTypeCtx = document.getElementById( 'deviceTypeChart' );
            
            if ( ! deviceTypeCtx ) {
                return;
            }

            const chartData = this.getDeviceTypeData();

            try {
                // Destroy existing chart if it exists
                if (this.charts.deviceType !== null && this.charts.deviceType !== undefined) {
                    try {
                        this.charts.deviceType.destroy();
                    } catch (error) {
                        // Silent error
                    }
                }

                this.charts.deviceType = new Chart( deviceTypeCtx, {
                    type: 'pie',
                    data: {
                        labels: chartData.labels || ['No Data'],
                        datasets: [{
                            data: chartData.data || [1],
                            backgroundColor: [
                                '#0d6efd',
                                '#6f42c1',
                                '#d63384',
                                '#fd7e14',
                                '#20c997',
                                '#6610f2',
                                '#6c757d',
                                '#198754'
                            ],
                            borderWidth: 3,
                            borderColor: '#fff',
                            hoverBorderWidth: 4,
                            hoverBorderColor: '#fff'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    padding: 20,
                                    usePointStyle: true,
                                    font: {
                                        size: 13
                                    }
                                }
                            },
                            tooltip: {
                                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                                titleFont: {
                                    size: 14
                                },
                                bodyFont: {
                                    size: 13
                                },
                                padding: 12,
                                callbacks: {
                                    label: function(context) {
                                        const label = context.label || '';
                                        const value = context.raw || 0;
                                        const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                        const percentage = total > 0 ? Math.round((value / total) * 100) : 0;
                                        return `${label}: ${value} jobs (${percentage}%)`;
                                    }
                                }
                            }
                        }
                    }
                } );
            } catch (error) {
                this.charts.deviceType = null;
            }
        },

        /**
         * Initialize Performance Chart
         */
        initializePerformanceChart: function() {
            const performanceCtx = document.getElementById('performanceChart');
            
            if (!performanceCtx) {
                return;
            }

            const chartData = this.getPerformanceData();
            
            // Check if we have valid data
            if (!chartData.data || !Array.isArray(chartData.data) || chartData.data.length === 0) {
                // Use dummy data for testing
                chartData.labels = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'];
                chartData.data = [3.2, 2.8, 2.5, 2.1, 1.9, 1.7];
            }

            try {
                // Destroy existing chart if it exists
                if (this.charts.performance !== null && this.charts.performance !== undefined) {
                    try {
                        this.charts.performance.destroy();
                    } catch (error) {
                        // Silent error
                    }
                }

                this.charts.performance = new Chart(performanceCtx, {
                    type: 'bar',
                    data: {
                        labels: chartData.labels || [],
                        datasets: [{
                            label: this.__('Average Repair Time'),
                            data: chartData.data || [],
                            backgroundColor: 'rgba(13, 202, 240, 0.8)',
                            borderColor: 'rgba(13, 202, 240, 1)',
                            borderWidth: 2,
                            borderRadius: 4,
                            hoverBackgroundColor: 'rgba(13, 202, 240, 1)'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: false
                            },
                            tooltip: {
                                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                                titleFont: {
                                    size: 14
                                },
                                bodyFont: {
                                    size: 13
                                },
                                padding: 12,
                                callbacks: {
                                    label: function(context) {
                                        const value = context.parsed.y;
                                        if (value === null || value === undefined) {
                                            return 'No data';
                                        }
                                        return `Average: ${value.toFixed(1)} days`;
                                    }
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                title: {
                                    display: true,
                                    text: this.__('Average Repair Time (Days)'),
                                    font: {
                                        size: 14,
                                        weight: 'bold'
                                    }
                                },
                                ticks: {
                                    callback: function(value) {
                                        return value.toFixed(1) + ' days';
                                    }
                                },
                                grid: {
                                    color: 'rgba(0, 0, 0, 0.1)'
                                }
                            },
                            x: {
                                grid: {
                                    color: 'rgba(0, 0, 0, 0.1)'
                                }
                            }
                        }
                    }
                });
            } catch (error) {
                // Silent error
            }
        },

        /**
         * Initialize Customer Jobs Chart
         */
        initializeCustomerJobsChart: function() {
            const customerJobsCtx = document.getElementById('customerJobsChart');
            
            if (!customerJobsCtx) {
                return;
            }

            const chartData = this.getCustomerChartData();

            try {
                // Destroy existing chart if it exists
                if (this.charts.customerJobs) {
                    try {
                        this.charts.customerJobs.destroy();
                    } catch (error) {
                        console.warn('Error destroying existing customer jobs chart:', error);
                    }
                }

                const palette = this.chartPalette();

                this.charts.customerJobs = new Chart(customerJobsCtx, {
                    type: 'line',
                    data: {
                        labels: chartData.labels || [],
                        datasets: [{
                            label: 'My Jobs',
                            data: chartData.jobCounts || [],
                            borderColor: palette.primary,
                            backgroundColor: palette.primaryFill,
                            borderWidth: 3,
                            fill: true,
                            tension: 0.4
                        }, {
                            label: 'Jobs Completed',
                            data: chartData.completedJobs || [],
                            borderColor: palette.success,
                            backgroundColor: palette.accentFill,
                            borderWidth: 2,
                            fill: true,
                            tension: 0.4,
                            yAxisID: 'y1'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'top',
                            },
                            tooltip: {
                                mode: 'index',
                                intersect: false,
                                callbacks: {
                                    label: function(context) {
                                        let label = context.dataset.label || '';
                                        if (label) {
                                            label += ': ';
                                        }
                                        if (context.parsed.y !== null) {
                                            label += context.parsed.y + ' jobs';
                                        }
                                        return label;
                                    }
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                title: {
                                    display: true,
                                    text: 'Jobs Created'
                                },
                                ticks: {
                                    callback: function(value) {
                                        return value + ' jobs';
                                    }
                                }
                            },
                            y1: {
                                beginAtZero: true,
                                position: 'right',
                                title: {
                                    display: true,
                                    text: 'Jobs Completed'
                                },
                                grid: {
                                    drawOnChartArea: false
                                }
                            }
                        }
                    }
                });
            } catch (error) {
                // Silent error
            }
        },

        /**
         * Initialize Customer Status Chart
         */
        initializeCustomerStatusChart: function() {
            const customerStatusCtx = document.getElementById('customerStatusChart');
            
            if (!customerStatusCtx) {
                return;
            }

            const chartData = this.getCustomerStatusData();

            try {
                // Destroy existing chart if it exists
                if (this.charts.customerStatus) {
                    try {
                        this.charts.customerStatus.destroy();
                    } catch (error) {
                        console.warn('Error destroying existing customer status chart:', error);
                    }
                }

                this.charts.customerStatus = new Chart(customerStatusCtx, {
                    type: 'doughnut',
                    data: {
                        labels: [
                            this.__('Completed'),
                            this.__('In Progress'),
                            this.__('Pending Estimates'),
                            this.__('Cancelled')
                        ],
                        datasets: [{
                            data: chartData,
                            backgroundColor: [
                                '#198754', // Completed - green
                                '#0dcaf0', // In Progress - cyan
                                '#ffc107', // Pending Estimates - yellow
                                '#dc3545'  // Cancelled - red
                            ],
                            borderWidth: 3,
                            borderColor: '#fff',
                            hoverBorderWidth: 4,
                            hoverBorderColor: '#fff'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    padding: 20,
                                    usePointStyle: true,
                                    font: {
                                        size: 13
                                    }
                                }
                            },
                            tooltip: {
                                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                                titleFont: {
                                    size: 14
                                },
                                bodyFont: {
                                    size: 13
                                },
                                padding: 12,
                                callbacks: {
                                    label: function(context) {
                                        const label = context.label || '';
                                        const value = context.raw || 0;
                                        const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                        const percentage = total > 0 ? Math.round((value / total) * 100) : 0;
                                        return `${label}: ${value} jobs (${percentage}%)`;
                                    }
                                }
                            }
                        },
                        cutout: '65%'
                    }
                });
            } catch (error) {
                console.error('Error initializing customer status chart:', error);
            }
        },

        /**
         * Get customer chart data
         */
        getCustomerChartData: function() {
            if (window.myPluginChartData && window.myPluginChartData.customerJobs) {
                return window.myPluginChartData.customerJobs;
            }
            
            return {
                labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                jobCounts: [1, 2, 0, 1, 3, 0, 1],
                completedJobs: [0, 1, 0, 0, 1, 0, 0]
            };
        },

        /**
         * Get revenue chart data from server or use defaults
         */
        getRevenueChartData: function() {
            // Check if we have server data
            if (window.myPluginChartData && window.myPluginChartData.revenue) {
                return window.myPluginChartData.revenue;
            }
            // Default empty data structure
            return {
                labels: [],
                revenue: [],
                jobs: []
            };
        },

        /**
         * Get job status data
         */
        getJobStatusData: function() {
            if (window.staticChartData && window.staticChartData.jobStatus) {
                return window.staticChartData.jobStatus;
            }
            return [0, 0, 0, 0];
        },

        /**
         * Get device type data
         */
        getDeviceTypeData: function() {
            if (window.staticChartData && window.staticChartData.deviceType) {
                return window.staticChartData.deviceType;
            }
            return {
                labels: ['No Data'],
                data: [1]
            };
        },

        /**
         * Get performance data
         */
        getPerformanceData: function() {
            if (window.staticChartData && window.staticChartData.performance) {
                return window.staticChartData.performance;
            }
            return {
                labels: [],
                data: []
            };
        },

        /**
         * Get customer status data
         */
        getCustomerStatusData: function() {
            if (window.staticChartData && window.staticChartData.customerStatus) {
                return window.staticChartData.customerStatus;
            }
            
            return [0, 0, 0, 0];
        },

        /**
         * Initialize event listeners
         */
        initializeEventListeners: function() {
            // `typeof this.x === 'function'` is always true for the method itself, so
            // the guards below never did anything; the direct calls keep the intent
            // (each method bails out when its markup is absent) and read clearly.
            this.initializeSidebarToggle();
            this.initializeFullscreenToggle();
            this.initializeThemeSwitcher();
            this.initializeChartPeriodButtons();
            this.initializeOutsideClickHandler();
            this.select2initialize();
        },

        /**
         * Initialize chart period buttons
         */
        initializeChartPeriodButtons: function() {
            // For staff dashboard: check revenue chart
            let chartElement = document.getElementById('revenueChart');
            let isCustomerDashboard = false;
            
            // For customer dashboard: check customer jobs chart
            if (!chartElement) {
                chartElement = document.getElementById('customerJobsChart');
                isCustomerDashboard = true;
            }
            
            // If no chart exists on this page, exit
            if (!chartElement) {
                return;
            }
            
            // Find the button group
            const chartCard = chartElement.closest('.card');
            if (!chartCard) {
                return;
            }
            
            const btnGroup = chartCard.querySelector('.btn-group');
            if (!btnGroup) {
                return;
            }
            
            // Use event delegation - listen on the group, not individual buttons
            btnGroup.addEventListener('click', (e) => {
                // Check if a button was clicked
                const button = e.target.closest('.btn');
                if (!button || !btnGroup.contains(button)) {
                    return;
                }
                
                e.preventDefault();
                e.stopPropagation();
                
                // Remove active class from all buttons in this group
                btnGroup.querySelectorAll('.btn').forEach(b => {
                    b.classList.remove('active');
                });
                
                // Add active class to clicked button
                button.classList.add('active');
                
                // Get period from button text - handle both customer and staff labels
                let period = button.textContent.trim().toLowerCase();
                
                // Map customer labels to period values
                if (isCustomerDashboard) {
                    if (period.includes('last 7 days') || period.includes('7 days')) {
                        this.currentPeriod = 'weekly';
                    } else if (period.includes('last 30 days') || period.includes('30 days')) {
                        this.currentPeriod = 'monthly';
                    } else if (period.includes('last 90 days') || period.includes('90 days')) {
                        this.currentPeriod = 'yearly'; // Using yearly for last 90 days
                    } else {
                        this.currentPeriod = 'yearly'; // Default for customer
                    }
                } else {
                    // Staff dashboard
                    if (period === 'weekly') {
                        this.currentPeriod = 'weekly';
                    } else if (period === 'monthly') {
                        this.currentPeriod = 'monthly';
                    } else if (period === 'yearly') {
                        this.currentPeriod = 'yearly';
                    } else {
                        this.currentPeriod = 'weekly';
                    }
                }
                
                // Reload only dynamic chart data
                this.reloadDynamicChartData(this.currentPeriod);
            });
            
            // Set default active button based on current period
            this.setActiveButtonByPeriod(btnGroup, isCustomerDashboard);
        },

        /**
         * Set active button based on current period
         */
        setActiveButtonByPeriod: function(btnGroup, isCustomerDashboard) {
            const buttons = btnGroup.querySelectorAll('.btn');
            buttons.forEach(button => {
                const text = button.textContent.trim().toLowerCase();
                let matchesPeriod = false;
                
                if (isCustomerDashboard) {
                    // Customer dashboard button matching
                    if (this.currentPeriod === 'weekly' && (text.includes('last 7 days') || text.includes('7 days'))) {
                        matchesPeriod = true;
                    } else if (this.currentPeriod === 'monthly' && (text.includes('last 30 days') || text.includes('30 days'))) {
                        matchesPeriod = true;
                    } else if (this.currentPeriod === 'yearly' && (text.includes('last 90 days') || text.includes('90 days'))) {
                        matchesPeriod = true;
                    }
                } else {
                    // Staff dashboard button matching
                    if (this.currentPeriod === 'weekly' && text === 'weekly') {
                        matchesPeriod = true;
                    } else if (this.currentPeriod === 'monthly' && text === 'monthly') {
                        matchesPeriod = true;
                    } else if (this.currentPeriod === 'yearly' && text === 'yearly') {
                        matchesPeriod = true;
                    }
                }
                
                if (matchesPeriod) {
                    button.classList.add('active');
                } else {
                    button.classList.remove('active');
                }
            });
        },

        /**
         * Update only dynamic charts with new data
         */
        updateDynamicCharts: function() {
            // Update revenue chart (staff dashboard)
            if (this.charts.revenue) {
                const revenueData = this.getRevenueChartData();
                this.charts.revenue.data.labels = revenueData.labels;
                this.charts.revenue.data.datasets[0].data = revenueData.revenue;
                this.charts.revenue.data.datasets[1].data = revenueData.jobs;
                this.charts.revenue.update();
            }

            // Update customer jobs chart (customer dashboard)
            if (this.charts.customerJobs) {
                const customerJobsData = this.getCustomerChartData();
                this.charts.customerJobs.data.labels = customerJobsData.labels;
                this.charts.customerJobs.data.datasets[0].data = customerJobsData.jobCounts;
                this.charts.customerJobs.data.datasets[1].data = customerJobsData.completedJobs;
                this.charts.customerJobs.update();
            }
            
            // IMPORTANT: DO NOT update static charts
            // Job Status, Device Type, Performance, and Customer Status charts
            // remain static with total data
        },

        /**
         * Reload only dynamic chart data based on period
         */
        reloadDynamicChartData: function(period) {
            // Use wcrbAjax if available, otherwise wcrb_ajax
            const ajaxObject = window.wcrbAjax || window.wcrb_ajax;
            
            if (!ajaxObject || !ajaxObject.ajax_url) {
                return;
            }

            // Show loading state
            this.showChartLoading();

            $.ajax({
                url: ajaxObject.ajax_url,
                type: 'POST',
                data: {
                    action: 'wcrb_get_chart_data',
                    period: period,
                    nonce: ajaxObject.nonce
                },
                success: (response) => {
                    if (response.success) {
                        // Store only dynamic chart data
                        window.myPluginChartData = {
                            revenue: response.data.revenue || null,
                            customerJobs: response.data.customerJobs || null
                        };
                        
                        // Initialize static data only once
                        if (!window.staticChartData) {
                            window.staticChartData = {
                                jobStatus: response.data.jobStatus || null,
                                deviceType: response.data.deviceType || null,
                                performance: response.data.performance || null,
                                customerStatus: response.data.customerStatus || null
                            };
                        }
                        
                        // Update only dynamic charts
                        this.updateDynamicCharts();
                    } else {
                        this.showChartError('Failed to load data');
                    }
                }
            });
        },

        /**
         * Show loading state on charts
         */
        showChartLoading: function() {
            // You can add a loading spinner here if needed
        },

        /**
         * Show error state on charts
         */
        showChartError: function(message) {
            // You can add an error display here if needed
        },

        // ... rest of the methods remain the same (unchanged) ...

        /**
         * Initialize sidebar toggle for mobile.
         *
         * Every `[data-wcrb-sidebar-toggle]` button (top bar hamburger, and the
         * close button inside the off-canvas sidebar) drives the same state.
         */
        initializeSidebarToggle: function() {
            const sidebar = document.getElementById( 'sidebar' );
            const buttons = document.querySelectorAll( '[data-wcrb-sidebar-toggle]' );

            if ( ! sidebar || ! buttons.length ) {
                return;
            }

            buttons.forEach( function( button ) {
                button.addEventListener( 'click', function( e ) {
                    e.preventDefault();
                    WordPressDashboard.setMobileSidebar( ! sidebar.classList.contains( 'is-open' ) );
                } );
            } );

            const backdrop = document.getElementById( 'sidebarBackdrop' );
            if ( backdrop ) {
                backdrop.addEventListener( 'click', function() {
                    WordPressDashboard.setMobileSidebar( false );
                } );
            }

            // Leaving the mobile layout must not leave the page scrolled-locked.
            window.addEventListener( 'resize', function() {
                if ( window.innerWidth >= 992 && sidebar.classList.contains( 'is-open' ) ) {
                    WordPressDashboard.setMobileSidebar( false );
                }
            } );
        },

        /**
         * Initialize fullscreen toggle
         */
        initializeFullscreenToggle: function() {
            const fullscreenToggle = document.getElementById( 'fullscreenToggle' );
            if ( fullscreenToggle ) {
                fullscreenToggle.addEventListener( 'click', this.toggleFullscreen.bind( this ) );
            }
        },

        /**
         * Fullscreen functionality
         */
        toggleFullscreen: function() {
            if ( ! document.fullscreenElement ) {
                document.documentElement.requestFullscreen().catch( err => {
                    // Silent error
                } );
                document.body.classList.add( 'fullscreen' );
            } else {
                if ( document.exitFullscreen ) {
                    document.exitFullscreen();
                    document.body.classList.remove( 'fullscreen' );
                }
            }
        },

        /**
         * Initialize theme switcher.
         *
         * The palette dropdown exists in the top bar AND on the sign-in screen; both
         * use `.theme-option[data-theme]`. Event delegation on the document keeps the
         * handler working after any re-render and needs no per-button binding.
         */
        initializeThemeSwitcher: function() {
            if ( this.themeSwitcherBound ) {
                return;
            }
            this.themeSwitcherBound = true;

            document.addEventListener( 'click', function( e ) {
                const option = e.target.closest( '.theme-option' );
                if ( ! option ) {
                    return;
                }
                e.preventDefault();
                WordPressDashboard.setTheme( option.getAttribute( 'data-theme' ) );
            } );
        },

        /**
         * Resolve a stored preference to the concrete theme to paint with.
         */
        resolveTheme: function( theme ) {
            if ( theme === 'auto' ) {
                const prefersDark = window.matchMedia && window.matchMedia( '(prefers-color-scheme: dark)' ).matches;
                return prefersDark ? 'dark' : 'light';
            }
            return theme === 'dark' ? 'dark' : 'light';
        },

        /**
         * Apply the theme to <html> and reflect it in the markup.
         *
         * The `data-bs-theme` attribute drives Bootstrap's own variables; the
         * `wcrb-theme-dark` class lets the dashboard stylesheet target its custom
         * components. `color-scheme` is set as well so native controls (scrollbars,
         * date pickers, select popups) follow the theme.
         */
        applyTheme: function( theme ) {
            const html     = document.documentElement;
            const resolved = this.resolveTheme( theme );

            html.setAttribute( 'data-bs-theme', resolved );
            html.classList.toggle( 'wcrb-theme-dark', resolved === 'dark' );
            html.style.colorScheme = resolved;

            // The dark-mode stylesheet is a plain <link>; disabling it in light mode
            // keeps its rules from fighting the light palette if both are present.
            const darkModeCSS = document.getElementById( 'wcrb-dark-mode-css' );
            if ( darkModeCSS && darkModeCSS.sheet ) {
                darkModeCSS.disabled = ( resolved !== 'dark' );
            }

            // Keep any open palette dropdown in sync (top bar and sign-in screen both
            // show which option is active).
            document.querySelectorAll( '.theme-option' ).forEach( function( option ) {
                const active = option.getAttribute( 'data-theme' ) === theme;
                option.classList.toggle( 'active', active );
                option.setAttribute( 'aria-pressed', active ? 'true' : 'false' );
            } );

            // Charts paint their grid/labels at creation time, so re-draw them in the
            // new palette (the canvas otherwise keeps light-mode ink on dark cards).
            this.restyleCharts( resolved );

            // Let component owners refresh what CSS cannot reach (TinyMCE renders its
            // content in an iframe, charts re-read tokens, …).
            document.dispatchEvent( new CustomEvent( 'wcrb:theme-changed', { detail: { theme: theme, resolved: resolved } } ) );
        },

        /**
         * Save + apply a theme. `theme` is the user's choice: light | dark | auto.
         *
         * This is the user-initiated path (the palette dropdown), so it persists the
         * choice both locally and on the user's profile.
         */
        setTheme: function( theme ) {
            if ( ! [ 'light', 'dark', 'auto' ].includes( theme ) ) {
                theme = 'light';
            }

            try {
                localStorage.setItem( 'wcrb_theme', theme );
            } catch ( e ) {
                // Storage can be unavailable (private mode); the theme still applies.
            }

            this.applyTheme( theme );
            this.saveThemePreference( theme );
            this.updateThemeDropdown( theme );
        },

        /**
         * Update the synopsis button of the palette dropdown (icon + label).
         */
        updateThemeDropdown: function( theme ) {
            const icons = { light: 'bi-sun', dark: 'bi-moon', auto: 'bi-circle-half' };
            const labels = {
                light: this.__( 'Light Mode' ),
                dark: this.__( 'Dark Mode' ),
                auto: this.__( 'Auto Mode' )
            };

            document.querySelectorAll( '.wcrb-theme-toggle' ).forEach( function( button ) {
                const icon = button.querySelector( 'i' );
                if ( icon ) {
                    icon.className = 'bi ' + ( icons[ theme ] || icons.light );
                }
                const text = button.querySelector( '.wcrb-theme-label' );
                if ( text ) {
                    text.textContent = labels[ theme ] || labels.light;
                }
                button.setAttribute( 'title', labels[ theme ] || labels.light );
            } );
        },

        /**
         * Save theme preference to server via AJAX
         */
        saveThemePreference: function(theme) {
            const ajaxObject = window.wcrbAjax || window.wcrb_ajax;
            
            if (ajaxObject && ajaxObject.ajax_url) {
                // $.ajax rather than $.post: admin-ajax always replies with JSON, and
                // $.post is pinned to HTML, so the response failed to parse (and the
                // theme was re-saved on every page load).
                $.ajax( {
                    url: ajaxObject.ajax_url,
                    type: 'POST',
                    dataType: 'json',
                    data: {
                        action: 'wcrb_save_theme',
                        theme: theme,
                        nonce: ajaxObject.nonce
                    }
                } );
            }
        },

        /**
         * Load user preferences.
         *
         * The stored preference is applied synchronously first so there is no flash
         * of the wrong palette; the server copy (per-user meta) then wins if it
         * differs, which is what keeps a user's choice across browsers.
         */
        loadUserPreferences: function() {
            const ajaxObject = window.wcrbAjax || window.wcrb_ajax;

            let stored = 'light';
            try {
                stored = localStorage.getItem( 'wcrb_theme' ) || 'light';
            } catch ( e ) {}

            this.applyTheme( stored );
            this.updateThemeDropdown( stored );

            if ( ! ajaxObject || ! ajaxObject.ajax_url ) {
                return;
            }

            $.ajax( {
                url: ajaxObject.ajax_url,
                type: 'POST',
                dataType: 'json',
                data: {
                    action: 'wcrb_get_theme',
                    nonce: ajaxObject.nonce
                }
            } ).done( ( response ) => {
                // `wcrb_get_theme` always answers, using 'light' as its default when the
                // user never chose one. Only adopt a value that really is stored, or a
                // guest's local choice would be overwritten on every load.
                const saved = response && response.success && response.data ? response.data.theme : '';
                if ( ! saved || saved === stored ) {
                    return;
                }
                try {
                    localStorage.setItem( 'wcrb_theme', saved );
                } catch ( e ) {}
                this.applyTheme( saved );
                this.updateThemeDropdown( saved );
            } );
        },

        /**
         * Built-in charts use hard-coded ink colours chosen for a white card. On dark
         * cards they disappear, so re-resolve the palette-dependent options and
         * redraw. Only touches charts that exist on the current screen.
         */
        restyleCharts: function( resolved ) {
            if ( typeof Chart === 'undefined' ) {
                return;
            }

            Chart.defaults.color       = resolved === 'dark' ? '#9ca3af' : '#6b7280';
            Chart.defaults.borderColor = resolved === 'dark' ? 'rgba(255,255,255,.08)' : 'rgba(0,0,0,.1)';

            const gridColor = resolved === 'dark' ? 'rgba(255,255,255,.08)' : 'rgba(0,0,0,.1)';

            // Match the card surface actually in use, so a custom Card Background colour
            // (or a dark surface) keeps the slice rings looking like cut-outs.
            const cssStyles = window.getComputedStyle( document.documentElement );
            const surface   = ( cssStyles.getPropertyValue( '--wcrb-surface' ) || '' ).trim();
            const ringColor = surface || ( resolved === 'dark' ? '#212429' : '#fff' );

            Object.keys( this.charts ).forEach( ( name ) => {
                const chart = this.charts[ name ];
                if ( ! chart ) {
                    return;
                }
                try {
                    // Doughnut/pie datasets keep a card-coloured ring around slices.
                    ( chart.data.datasets || [] ).forEach( ( dataset ) => {
                        if ( dataset.borderColor ) {
                            dataset.borderColor = ringColor;
                            dataset.hoverBorderColor = ringColor;
                        }
                    } );
                    // Cartesian charts keep their grid lines.
                    Object.keys( chart.options.scales || {} ).forEach( ( scaleKey ) => {
                        const scale = chart.options.scales[ scaleKey ];
                        if ( scale && scale.grid ) {
                            scale.grid.color = gridColor;
                        }
                    } );
                    chart.update();
                } catch ( e ) {}
            } );
        },

        /**
         * Initialize outside click handler for mobile sidebar
         *
         * Matches the breakpoint the stylesheet uses for the off-canvas sidebar
         * (992px), not 768px: between those widths the sidebar was openable but
         * never closed on an outside click.
         */
        initializeOutsideClickHandler: function() {
            const sidebar = document.getElementById( 'sidebar' );
            const sidebarToggle = document.getElementById( 'sidebarToggle' );

            if ( ! sidebar || ! sidebarToggle ) {
                return;
            }

            document.addEventListener( 'click', function( e ) {
                if ( ! sidebar.classList.contains( 'is-open' ) ) {
                    return;
                }
                if ( ! sidebar.contains( e.target ) && ! sidebarToggle.contains( e.target ) ) {
                    WordPressDashboard.setMobileSidebar( false );
                }
            } );

            // Esc closes the off-canvas menu, like any other modal-ish surface.
            document.addEventListener( 'keydown', function( e ) {
                if ( e.key === 'Escape' && sidebar.classList.contains( 'is-open' ) ) {
                    WordPressDashboard.setMobileSidebar( false );
                }
            } );
        },

        /**
         * Show/hide the off-canvas sidebar on small screens and keep the toggles,
         * the backdrop and `aria-expanded` in step.
         */
        setMobileSidebar: function( open ) {
            const sidebar = document.getElementById( 'sidebar' );
            const backdrop = document.getElementById( 'sidebarBackdrop' );

            if ( ! sidebar ) {
                return;
            }

            sidebar.classList.toggle( 'is-open', open );
            document.body.classList.toggle( 'wcrb-sidebar-open', open );

            document.querySelectorAll( '[data-wcrb-sidebar-toggle]' ).forEach( function( button ) {
                button.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
            } );

            if ( backdrop ) {
                backdrop.classList.toggle( 'is-visible', open );
            }
        },

        /**
         * Bind WordPress hooks
         */
        bindWordPressHooks: function() {
            // Listen for system theme changes
            if ( window.matchMedia ) {
                const media = window.matchMedia( '(prefers-color-scheme: dark)' );
                const onChange = () => {
                    let currentTheme = 'light';
                    try {
                        currentTheme = localStorage.getItem( 'wcrb_theme' ) || 'light';
                    } catch ( e ) {}
                    if ( currentTheme === 'auto' ) {
                        // Re-paint only: this is the OS talking, not a user action, so it
                        // must not be written back as an explicit choice.
                        this.applyTheme( 'auto' );
                    }
                };
                if ( media.addEventListener ) {
                    media.addEventListener( 'change', onChange );
                } else if ( media.addListener ) {
                    media.addListener( onChange );
                }
            }
        },

        startBootstrapTooltips: function() {
            if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
                const tooltipTriggerList = [].slice.call( document.querySelectorAll( '[data-bs-toggle="tooltip"]' ) );
                tooltipTriggerList.map( function ( tooltipTriggerEl ) {
                    return new bootstrap.Tooltip( tooltipTriggerEl );
                } );
            }
        },

        select2initialize: function() {
            if ( $.fn.select2 ) {
                $( '#rep_devices, #job_technician, #timeLogJobDeviceSelect, select.selecte2loader, [name="job_id"]' ).select2();
            }
        }
    };
    
    // Initialize when DOM is ready
    $(document).ready(function() {
        WordPressDashboard.init();
    });
    
    // Export for global access
    window.WordPressDashboard = WordPressDashboard;
    
})( jQuery );

jQuery(document).ready(function($) {
    // Handle sidebar accordion
    $('.wcrb-sidebar-nav .wcrb-nav-parent a[data-bs-toggle="collapse"]').on('click', function(e) {
        e.preventDefault();
        var target = $(this).data('bs-target');
        
        // Toggle chevron icon
        var chevron = $(this).find('.wcrb-chevron');
        if ($(target).hasClass('show')) {
            chevron.removeClass('bi-chevron-down').addClass('bi-chevron-right');
        } else {
            chevron.removeClass('bi-chevron-right').addClass('bi-chevron-down');
        }
        
        // If this is not a link to a page (just a toggle), prevent navigation
        if ($(this).attr('href').indexOf('#') === 0 || $(this).attr('href') === 'javascript:void(0)') {
            return false;
        }
    });
    
    // Update chevron icons on page load
    $('.wcrb-sidebar-nav .collapse').each(function() {
        var parentLink = $('a[data-bs-target="#' + $(this).attr('id') + '"]');
        var chevron = parentLink.find('.wcrb-chevron');
        if ($(this).hasClass('show')) {
            chevron.removeClass('bi-chevron-right').addClass('bi-chevron-down');
        } else {
            chevron.removeClass('bi-chevron-down').addClass('bi-chevron-right');
        }
    });
});

/*
 * Sidebar: collapse it to an icon-only rail and back. The header button lives in
 * parts/myaccount_sidebar.php and the rail styles in css/style.css; the choice is kept in
 * localStorage so it survives navigation between the dashboard screens.
 *
 * Also closes the mobile off-canvas menu after a nav link is chosen: in a long menu
 * the next screen used to open with the menu still covering it.
 */
jQuery(document).ready(function($) {
    var STORAGE_KEY = 'wcrbSidebarRail';
    var $sidebar    = $('#sidebar');
    var $toggle     = $('#wcrbSidebarToggle');

    if (!$sidebar.length || !$toggle.length) {
        return;
    }

    function applyRail(rail) {
        $sidebar.toggleClass('wcrb-rail', rail);
        $toggle.attr('aria-expanded', rail ? 'false' : 'true');
        $toggle.attr('title', rail ? $toggle.data('label-show') : $toggle.data('label-hide'));
        $toggle.find('i').attr('class', rail ? 'bi bi-chevron-double-right' : 'bi bi-chevron-double-left');

        // An icon on its own has no accessible name, so mirror the hidden label onto
        // title/aria-label while railed (and restore any original title afterwards).
        $sidebar.find('.wcrb-nav-link').each(function() {
            var $link = $(this);
            var label = $.trim($link.find('.wcrb-nav-label').first().text());

            if (!label) {
                return;
            }

            if (rail) {
                if ($link.attr('data-wcrb-rail-title') === undefined) {
                    $link.attr('data-wcrb-rail-title', $link.attr('title') || '');
                }
                $link.attr('title', label).attr('aria-label', label);
            } else if ($link.attr('data-wcrb-rail-title') !== undefined) {
                var original = $link.attr('data-wcrb-rail-title');
                if (original) {
                    $link.attr('title', original);
                } else {
                    $link.removeAttr('title');
                }
                $link.removeAttr('aria-label').removeAttr('data-wcrb-rail-title');
            }
        });
    }

    var rail = false;
    try {
        rail = window.localStorage.getItem(STORAGE_KEY) === '1';
    } catch (e) {
        rail = false;
    }

    applyRail(rail);

    $toggle.on('click', function() {
        rail = !rail;
        applyRail(rail);
        try {
            window.localStorage.setItem(STORAGE_KEY, rail ? '1' : '0');
        } catch (e) {}
    });

    // Off-canvas (small screens): navigating closes the panel. The handler ignores
    // the parent items that only expand a submenu — they never navigate.
    $sidebar.on('click', '.wcrb-nav-link', function() {
        if (window.innerWidth >= 992) {
            return;
        }
        var href = $(this).attr('href');
        if (!href || href.charAt(0) === '#') {
            return;
        }
        // Parent rows carry a collapse toggle; let them expand in place.
        if ($(this).is('[data-bs-toggle="collapse"]')) {
            return;
        }
        if (window.WordPressDashboard) {
            window.WordPressDashboard.setMobileSidebar(false);
        }
    });
});