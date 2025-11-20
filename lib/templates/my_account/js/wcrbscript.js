/**
 * WordPress Dashboard Functionality
 * 
 * @package RepairBuddy - WordPress Plugin
 * @version 3.8224
 */

(function( $ ) {
    'use strict';

    const WordPressDashboard = {

        /**
         * Initialize dashboard functionality
         */
        init: function() {
            console.log('Dashboard initializing...'); // Debug log
            this.initializeCharts();
            this.initializeEventListeners();
            this.loadUserPreferences();
            this.bindWordPressHooks();
            this.startBootstrapTooltips();
        },

        /**
         * Safe translation function
         */
        __: function( text ) {
            // Check if wp.i18n is available, otherwise return original text
            if ( typeof wp !== 'undefined' && wp.i18n && wp.i18n.__ ) {
                return wp.i18n.__( text, 'computer-repair-shop' );
            }
            return text;
        },

        /**
         * Initialize all charts
         */
        initializeCharts: function() {
            console.log('Initializing charts...'); // Debug log
            this.initializeRevenueChart();
            this.initializeJobStatusChart();
            this.initializeDeviceTypeChart();
            this.initializePerformanceChart();
        },

        /**
         * Initialize Revenue Chart
         */
        initializeRevenueChart: function() {
            const revenueCtx = document.getElementById( 'revenueChart' );
            
            if ( ! revenueCtx ) {
                console.log('Revenue chart element not found');
                return;
            }

            // Get data from WordPress if available
            const chartData = this.getRevenueChartData();

            try {
                new Chart( revenueCtx, {
                    type: 'line',
                    data: {
                        labels: chartData.labels,
                        datasets: [{
                            label: this.__( 'Revenue ($)' ),
                            data: chartData.revenue,
                            borderColor: '#0d6efd',
                            backgroundColor: 'rgba(13, 110, 253, 0.1)',
                            borderWidth: 3,
                            fill: true,
                            tension: 0.4
                        }, {
                            label: this.__( 'Jobs Completed' ),
                            data: chartData.jobs,
                            borderColor: '#198754',
                            backgroundColor: 'rgba(25, 135, 84, 0.1)',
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
                                intersect: false
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                title: {
                                    display: true,
                                    text: this.__( 'Revenue ($)' )
                                }
                            },
                            y1: {
                                beginAtZero: true,
                                position: 'right',
                                title: {
                                    display: true,
                                    text: this.__( 'Jobs Completed' )
                                },
                                grid: {
                                    drawOnChartArea: false
                                }
                            }
                        }
                    }
                } );
                console.log('Revenue chart initialized');
            } catch (error) {
                console.error('Error initializing revenue chart:', error);
            }
        },

        /**
         * Initialize Job Status Chart
         */
        initializeJobStatusChart: function() {
            const jobStatusCtx = document.getElementById( 'jobStatusChart' );
            
            if ( ! jobStatusCtx ) {
                console.log('Job status chart element not found');
                return;
            }

            const chartData = this.getJobStatusData();

            try {
                new Chart( jobStatusCtx, {
                    type: 'doughnut',
                    data: {
                        labels: [
                            this.__( 'Completed' ),
                            this.__( 'In Progress' ),
                            this.__( 'Pending' ),
                            this.__( 'Waiting Parts' )
                        ],
                        datasets: [{
                            data: chartData,
                            backgroundColor: [
                                '#198754',
                                '#0dcaf0',
                                '#ffc107',
                                '#fd7e14'
                            ],
                            borderWidth: 2,
                            borderColor: '#fff'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom'
                            }
                        },
                        cutout: '70%'
                    }
                } );
                console.log('Job status chart initialized');
            } catch (error) {
                console.error('Error initializing job status chart:', error);
            }
        },

        /**
         * Initialize Device Type Chart
         */
        initializeDeviceTypeChart: function() {
            const deviceTypeCtx = document.getElementById( 'deviceTypeChart' );
            
            if ( ! deviceTypeCtx ) {
                console.log('Device type chart element not found');
                return;
            }

            const chartData = this.getDeviceTypeData();

            try {
                new Chart( deviceTypeCtx, {
                    type: 'pie',
                    data: {
                        labels: [
                            this.__( 'Laptops' ),
                            this.__( 'Phones' ),
                            this.__( 'Tablets' ),
                            this.__( 'Desktops' ),
                            this.__( 'Other' )
                        ],
                        datasets: [{
                            data: chartData,
                            backgroundColor: [
                                '#0d6efd',
                                '#6f42c1',
                                '#d63384',
                                '#fd7e14',
                                '#20c997'
                            ],
                            borderWidth: 2,
                            borderColor: '#fff'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom'
                            }
                        }
                    }
                } );
                console.log('Device type chart initialized');
            } catch (error) {
                console.error('Error initializing device type chart:', error);
            }
        },

        /**
         * Initialize Performance Chart
         */
        initializePerformanceChart: function() {
            const performanceCtx = document.getElementById( 'performanceChart' );
            
            if ( ! performanceCtx ) {
                console.log('Performance chart element not found');
                return;
            }

            const chartData = this.getPerformanceData();

            try {
                new Chart( performanceCtx, {
                    type: 'bar',
                    data: {
                        labels: chartData.labels,
                        datasets: [{
                            label: this.__( 'Repair Time (Days)' ),
                            data: chartData.data,
                            backgroundColor: '#0dcaf0',
                            borderColor: '#0dcaf0',
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: false
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                title: {
                                    display: true,
                                    text: this.__( 'Average Repair Time (Days)' )
                                }
                            }
                        }
                    }
                } );
                console.log('Performance chart initialized');
            } catch (error) {
                console.error('Error initializing performance chart:', error);
            }
        },

        /**
         * Get revenue chart data from server or use defaults
         */
        getRevenueChartData: function() {
            // Check if we have server data
            if ( window.myPluginChartData && window.myPluginChartData.revenue ) {
                return window.myPluginChartData.revenue;
            }

            // Default data
            return {
                labels: [ 
                    this.__( 'Mon' ), 
                    this.__( 'Tue' ), 
                    this.__( 'Wed' ), 
                    this.__( 'Thu' ), 
                    this.__( 'Fri' ), 
                    this.__( 'Sat' ), 
                    this.__( 'Sun' ) 
                ],
                revenue: [450, 520, 480, 610, 590, 680, 720],
                jobs: [8, 12, 10, 15, 14, 18, 20]
            };
        },

        /**
         * Get job status data
         */
        getJobStatusData: function() {
            if ( window.myPluginChartData && window.myPluginChartData.jobStatus ) {
                return window.myPluginChartData.jobStatus;
            }

            return [45, 25, 15, 15];
        },

        /**
         * Get device type data
         */
        getDeviceTypeData: function() {
            if ( window.myPluginChartData && window.myPluginChartData.deviceType ) {
                return window.myPluginChartData.deviceType;
            }

            return [35, 30, 15, 12, 8];
        },

        /**
         * Get performance data
         */
        getPerformanceData: function() {
            if ( window.myPluginChartData && window.myPluginChartData.performance ) {
                return window.myPluginChartData.performance;
            }

            return {
                labels: [ 
                    this.__( 'Jan' ), 
                    this.__( 'Feb' ), 
                    this.__( 'Mar' ), 
                    this.__( 'Apr' ), 
                    this.__( 'May' ), 
                    this.__( 'Jun' ) 
                ],
                data: [3.2, 2.8, 2.5, 2.1, 1.9, 1.7]
            };
        },

        /**
         * Initialize event listeners
         */
        initializeEventListeners: function() {
            console.log('Initializing event listeners...'); // Debug log
            this.initializeSidebarToggle();
            this.initializeFullscreenToggle();
            this.initializeThemeSwitcher();
            this.initializeChartPeriodButtons();
            this.initializeOutsideClickHandler();
        },

        /**
         * Initialize sidebar toggle for mobile
         */
        initializeSidebarToggle: function() {
            const sidebarToggle = document.getElementById( 'sidebarToggle' );
            const sidebar = document.getElementById( 'sidebar' );
            
            if ( sidebarToggle && sidebar ) {
                sidebarToggle.addEventListener( 'click', function( e ) {
                    e.preventDefault();
                    sidebar.classList.toggle( 'show' );
                    console.log('Sidebar toggled'); // Debug log
                } );
            } else {
                console.log('Sidebar toggle elements not found');
            }
        },

        /**
         * Initialize fullscreen toggle
         */
        initializeFullscreenToggle: function() {
            const fullscreenToggle = document.getElementById( 'fullscreenToggle' );
            if ( fullscreenToggle ) {
                fullscreenToggle.addEventListener( 'click', this.toggleFullscreen.bind( this ) );
                console.log('Fullscreen toggle initialized');
            } else {
                console.log('Fullscreen toggle element not found');
            }
        },

        /**
         * Initialize theme switcher
         */
        initializeThemeSwitcher: function() {
            const themeOptions = document.querySelectorAll( '.theme-option' );
            if (themeOptions.length > 0) {
                themeOptions.forEach( option => {
                    option.addEventListener( 'click', function( e ) {
                        e.preventDefault();
                        const theme = this.getAttribute( 'data-theme' );
                        console.log('Theme changed to:', theme); // Debug log
                        WordPressDashboard.setTheme( theme );
                    } );
                } );
                console.log('Theme switcher initialized');
            } else {
                console.log('Theme options not found');
            }
        },

        /**
         * Initialize chart period buttons
         */
        initializeChartPeriodButtons: function() {
            const chartPeriodButtons = document.querySelectorAll( '.btn-group .btn' );
            chartPeriodButtons.forEach( btn => {
                btn.addEventListener( 'click', function() {
                    chartPeriodButtons.forEach( b => b.classList.remove( 'active' ) );
                    this.classList.add( 'active' );
                    
                    // Reload chart data based on period
                    const period = this.getAttribute( 'data-period' );
                    WordPressDashboard.reloadChartData( period );
                } );
            } );
        },

        /**
         * Initialize outside click handler for mobile sidebar
         */
        initializeOutsideClickHandler: function() {
            const sidebar = document.getElementById( 'sidebar' );
            const sidebarToggle = document.getElementById( 'sidebarToggle' );

            document.addEventListener( 'click', function( e ) {
                if ( window.innerWidth < 768 && sidebar && sidebar.classList.contains( 'show' ) ) {
                    if ( ! sidebar.contains( e.target ) && ! sidebarToggle.contains( e.target ) ) {
                        sidebar.classList.remove( 'show' );
                    }
                }
            } );
        },

        /**
         * Fullscreen functionality
         */
        toggleFullscreen: function() {
            console.log('Toggle fullscreen called'); // Debug log
            if ( ! document.fullscreenElement ) {
                document.documentElement.requestFullscreen().catch( err => {
                    console.error( this.__( 'Error attempting to enable fullscreen:' ) + err.message );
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
         * Theme management
         */
        setTheme: function( theme ) {
            console.log('Setting theme to:', theme); // Debug log
            const html = document.documentElement;
            const darkModeCSS = document.getElementById( 'dark-mode-css' );
            
            // Save theme preference
            localStorage.setItem( 'wcrb_theme', theme ); // Use consistent naming
            
            switch( theme ) {
                case 'dark':
                    html.setAttribute( 'data-bs-theme', 'dark' );
                    if ( darkModeCSS ) darkModeCSS.disabled = false;
                    break;
                case 'light':
                    html.setAttribute( 'data-bs-theme', 'light' );
                    if ( darkModeCSS ) darkModeCSS.disabled = true;
                    break;
                case 'auto':
                    if ( window.matchMedia && window.matchMedia( '(prefers-color-scheme: dark)' ).matches ) {
                        html.setAttribute( 'data-bs-theme', 'dark' );
                        if ( darkModeCSS ) darkModeCSS.disabled = false;
                    } else {
                        html.setAttribute( 'data-bs-theme', 'light' );
                        if ( darkModeCSS ) darkModeCSS.disabled = true;
                    }
                    break;
            }

            this.updateThemeDropdown( theme );
            this.saveThemePreference( theme );
        },

        /**
         * Update theme dropdown to show current selection
         */
        updateThemeDropdown: function( theme ) {
            const currentThemeOption = document.querySelector( `.theme-option[data-theme="${theme}"]` );
            if ( currentThemeOption ) {
                const dropdownButton = document.querySelector( '.dropdown-toggle' );
                const icon = currentThemeOption.querySelector( 'i' ).className;
                const text = currentThemeOption.textContent.trim();
                if ( dropdownButton ) {
                    dropdownButton.innerHTML = `<i class="${icon}"></i> ${text}`;
                }
            }
        },

        /**
         * Save theme preference to server via AJAX
         */
        saveThemePreference: function(theme) {
            // Use the correct AJAX object from your localization
            if (window.wcrbAjax) {
                console.log('Saving theme preference:', theme);
                
                $.post(wcrbAjax.ajax_url, {
                    action: 'wcrb_save_theme',
                    theme: theme,
                    nonce: wcrbAjax.nonce
                }).done(function(response) {
                    if (response.success) {
                        console.log('Theme saved successfully:', response.data.message);
                    } else {
                        console.error('Failed to save theme:', response.data);
                    }
                }).fail(function(xhr, status, error) {
                    console.error('AJAX error saving theme:', error);
                    // Fallback: just use localStorage
                    console.log('Falling back to localStorage only');
                });
            } else {
                console.log('wcrbAjax not available, using localStorage only');
            }
        },

        /**
         * Load user preferences
         */
        loadUserPreferences: function() {
            // First, try to get server preference if user is logged in
            this.loadServerThemePreference().then((serverTheme) => {
                if (serverTheme) {
                    console.log('Using server theme:', serverTheme);
                    this.setTheme(serverTheme);
                } else {
                    // Fall back to localStorage
                    const savedTheme = localStorage.getItem('wcrb_theme') || 'light';
                    console.log('Using localStorage theme:', savedTheme);
                    this.setTheme(savedTheme);
                }
            }).catch((error) => {
                // Fall back to localStorage on error
                const savedTheme = localStorage.getItem('wcrb_theme') || 'light';
                console.log('Error loading server theme, using localStorage:', savedTheme);
                this.setTheme(savedTheme);
            });
        },

        /**
         * Load theme preference from server
         */
        loadServerThemePreference: function() {
            return new Promise((resolve, reject) => {
                if (!window.wcrbAjax) {
                    resolve(null);
                    return;
                }

                $.post(wcrbAjax.ajax_url, {
                    action: 'wcrb_get_theme',
                    nonce: wcrbAjax.nonce
                }).done(function(response) {
                    if (response.success && response.data.theme) {
                        resolve(response.data.theme);
                    } else {
                        resolve(null);
                    }
                }).fail(function(error) {
                    reject(error);
                });
            });
        },

        /**
         * Reload chart data based on period
         */
        reloadChartData: function( period ) {
            if ( window.wcrbAjax ) {
                $.post( wcrbAjax.ajax_url, {
                    action: 'wcrb_get_chart_data',
                    period: period,
                    nonce: wcrbAjax.nonce
                } ).done( function( response ) {
                    if ( response.success ) {
                        WordPressDashboard.updateCharts( response.data );
                    }
                } ).fail( function( error ) {
                    console.error( this.__( 'Failed to load chart data:' ), error );
                } );
            }
        },

        /**
         * Update charts with new data
         */
        updateCharts: function( data ) {
            // Implementation for updating charts would go here
            console.log('Updating charts with new data:', data);
        },

        /**
         * Bind WordPress hooks
         */
        bindWordPressHooks: function() {
            // Listen for system theme changes
            if ( window.matchMedia ) {
                window.matchMedia( '(prefers-color-scheme: dark)' ).addEventListener( 'change', e => {
                    const currentTheme = localStorage.getItem( 'wcrb_theme' );
                    if ( currentTheme === 'auto' ) {
                        this.setTheme( 'auto' );
                    }
                } );
            }
        },

        startBootstrapTooltips: function() {
            const tooltipTriggerList = [].slice.call( document.querySelectorAll( '[data-bs-toggle="tooltip"]' ) );
            tooltipTriggerList.map( function ( tooltipTriggerEl ) {
                return new bootstrap.Tooltip( tooltipTriggerEl );
            } );
        }
    };

    // Initialize when DOM is ready
    document.addEventListener( 'DOMContentLoaded', function() {
        WordPressDashboard.init();
    } );

    // Export for global access
    window.WordPressDashboard = WordPressDashboard;

})( jQuery );