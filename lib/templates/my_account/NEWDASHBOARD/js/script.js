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
            this.initializeCharts();
            this.initializeEventListeners();
            this.loadUserPreferences();
            this.bindWordPressHooks();
        },

        /**
         * Initialize all charts
         */
        initializeCharts: function() {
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
                return;
            }

            // Get data from WordPress if available
            const chartData = this.getRevenueChartData();

            new Chart( revenueCtx, {
                type: 'line',
                data: {
                    labels: chartData.labels,
                    datasets: [{
                        label: wp.i18n.__( 'Revenue ($)', 'my-plugin-textdomain' ),
                        data: chartData.revenue,
                        borderColor: '#0d6efd',
                        backgroundColor: 'rgba(13, 110, 253, 0.1)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.4
                    }, {
                        label: wp.i18n.__( 'Jobs Completed', 'my-plugin-textdomain' ),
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
                                text: wp.i18n.__( 'Revenue ($)', 'my-plugin-textdomain' )
                            }
                        },
                        y1: {
                            beginAtZero: true,
                            position: 'right',
                            title: {
                                display: true,
                                text: wp.i18n.__( 'Jobs Completed', 'my-plugin-textdomain' )
                            },
                            grid: {
                                drawOnChartArea: false
                            }
                        }
                    }
                }
            } );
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

            new Chart( jobStatusCtx, {
                type: 'doughnut',
                data: {
                    labels: [
                        wp.i18n.__( 'Completed', 'my-plugin-textdomain' ),
                        wp.i18n.__( 'In Progress', 'my-plugin-textdomain' ),
                        wp.i18n.__( 'Pending', 'my-plugin-textdomain' ),
                        wp.i18n.__( 'Waiting Parts', 'my-plugin-textdomain' )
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

            new Chart( deviceTypeCtx, {
                type: 'pie',
                data: {
                    labels: [
                        wp.i18n.__( 'Laptops', 'my-plugin-textdomain' ),
                        wp.i18n.__( 'Phones', 'my-plugin-textdomain' ),
                        wp.i18n.__( 'Tablets', 'my-plugin-textdomain' ),
                        wp.i18n.__( 'Desktops', 'my-plugin-textdomain' ),
                        wp.i18n.__( 'Other', 'my-plugin-textdomain' )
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
        },

        /**
         * Initialize Performance Chart
         */
        initializePerformanceChart: function() {
            const performanceCtx = document.getElementById( 'performanceChart' );
            
            if ( ! performanceCtx ) {
                return;
            }

            const chartData = this.getPerformanceData();

            new Chart( performanceCtx, {
                type: 'bar',
                data: {
                    labels: chartData.labels,
                    datasets: [{
                        label: wp.i18n.__( 'Repair Time (Days)', 'my-plugin-textdomain' ),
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
                                text: wp.i18n.__( 'Average Repair Time (Days)', 'my-plugin-textdomain' )
                            }
                        }
                    }
                }
            } );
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
                labels: [ wp.i18n.__( 'Mon', 'my-plugin-textdomain' ), wp.i18n.__( 'Tue', 'my-plugin-textdomain' ), wp.i18n.__( 'Wed', 'my-plugin-textdomain' ), wp.i18n.__( 'Thu', 'my-plugin-textdomain' ), wp.i18n.__( 'Fri', 'my-plugin-textdomain' ), wp.i18n.__( 'Sat', 'my-plugin-textdomain' ), wp.i18n.__( 'Sun', 'my-plugin-textdomain' ) ],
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
                labels: [ wp.i18n.__( 'Jan', 'my-plugin-textdomain' ), wp.i18n.__( 'Feb', 'my-plugin-textdomain' ), wp.i18n.__( 'Mar', 'my-plugin-textdomain' ), wp.i18n.__( 'Apr', 'my-plugin-textdomain' ), wp.i18n.__( 'May', 'my-plugin-textdomain' ), wp.i18n.__( 'Jun', 'my-plugin-textdomain' ) ],
                data: [3.2, 2.8, 2.5, 2.1, 1.9, 1.7]
            };
        },

        /**
         * Initialize event listeners
         */
        initializeEventListeners: function() {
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
                } );
            }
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
         * Initialize theme switcher
         */
        initializeThemeSwitcher: function() {
            const themeOptions = document.querySelectorAll( '.theme-option' );
            themeOptions.forEach( option => {
                option.addEventListener( 'click', function( e ) {
                    e.preventDefault();
                    const theme = this.getAttribute( 'data-theme' );
                    WordPressDashboard.setTheme( theme );
                } );
            } );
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
            if ( ! document.fullscreenElement ) {
                document.documentElement.requestFullscreen().catch( err => {
                    if ( window.console && window.console.error ) {
                        console.error( wp.i18n.__( 'Error attempting to enable fullscreen:', 'my-plugin-textdomain' ) + err.message );
                    }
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
            const html = document.documentElement;
            const darkModeCSS = document.getElementById( 'dark-mode-css' );
            
            // Save theme preference
            localStorage.setItem( 'my_plugin_theme', theme );
            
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
        saveThemePreference: function( theme ) {
            if ( typeof wp !== 'undefined' && wp.ajax ) {
                wp.ajax.post( 'my_plugin_save_theme', {
                    theme: theme,
                    nonce: myPluginSettings.nonce
                } ).done( function( response ) {
                    if ( response.success ) {
                        // Theme saved successfully
                    }
                } ).fail( function( error ) {
                    if ( window.console && window.console.error ) {
                        console.error( wp.i18n.__( 'Failed to save theme preference:', 'my-plugin-textdomain' ), error );
                    }
                } );
            }
        },

        /**
         * Load user preferences
         */
        loadUserPreferences: function() {
            const savedTheme = localStorage.getItem( 'my_plugin_theme' ) || 'light';
            this.setTheme( savedTheme );
        },

        /**
         * Reload chart data based on period
         */
        reloadChartData: function( period ) {
            if ( typeof wp !== 'undefined' && wp.ajax ) {
                wp.ajax.post( 'my_plugin_get_chart_data', {
                    period: period,
                    nonce: myPluginSettings.nonce
                } ).done( function( response ) {
                    if ( response.success ) {
                        WordPressDashboard.updateCharts( response.data );
                    }
                } ).fail( function( error ) {
                    if ( window.console && window.console.error ) {
                        console.error( wp.i18n.__( 'Failed to load chart data:', 'my-plugin-textdomain' ), error );
                    }
                } );
            }
        },

        /**
         * Update charts with new data
         */
        updateCharts: function( data ) {
            // Implementation for updating charts would go here
            // This would involve destroying and recreating charts with new data
        },

        /**
         * Bind WordPress hooks
         */
        bindWordPressHooks: function() {
            // Listen for system theme changes
            if ( window.matchMedia ) {
                window.matchMedia( '(prefers-color-scheme: dark)' ).addEventListener( 'change', e => {
                    const currentTheme = localStorage.getItem( 'my_plugin_theme' );
                    if ( currentTheme === 'auto' ) {
                        this.setTheme( 'auto' );
                    }
                } );
            }

            // WordPress admin color scheme changes
            if ( typeof wp !== 'undefined' && wp.hooks ) {
                wp.hooks.addAction( 'admin_color_scheme_updated', 'myPlugin', this.handleAdminColorChange.bind( this ) );
            }
        },

        /**
         * Handle WordPress admin color scheme changes
         */
        handleAdminColorChange: function() {
            // Adjust charts to match new admin color scheme if needed
        }

    };

    // Initialize when DOM is ready
    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', function() {
            WordPressDashboard.init();
        } );
    } else {
        WordPressDashboard.init();
    }

    // Export for global access
    window.WordPressDashboard = WordPressDashboard;

})( jQuery );