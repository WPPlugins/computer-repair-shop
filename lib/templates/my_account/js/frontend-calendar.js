jQuery(document).ready(function($) {
    let calendar;
    let currentFilter = 'all';
    let currentDateField = 'pickup_date';
    
    // Force tooltip initialization with manual hover
    function initializeCalendarTooltips() {
        if (typeof bootstrap === 'undefined' || !bootstrap.Tooltip) {
            return;
        }
        // Get all calendar event elements
        const eventElements = document.querySelectorAll('.fc-event');
        
        eventElements.forEach((element, index) => {
            // Check if element has tooltip data
            const tooltipContent = element.getAttribute('data-bs-title') || 
                                  element.getAttribute('title') ||
                                  element.getAttribute('data-bs-original-title');
            
            if (tooltipContent) {
                // Remove existing tooltip if any
                const existingTooltip = bootstrap.Tooltip.getInstance(element);
                if (existingTooltip) {
                    existingTooltip.dispose();
                }
                
                // Set proper attributes
                element.setAttribute('data-bs-toggle', 'tooltip');
                element.setAttribute('data-bs-html', 'true');
                element.setAttribute('data-bs-placement', 'top');
                element.setAttribute('title', tooltipContent);
                element.removeAttribute('data-bs-title'); // Remove duplicate
                
                try {
                    // Create new tooltip with manual trigger
                    const tooltip = new bootstrap.Tooltip(element, {
                        container: 'body',
                        boundary: 'viewport',
                        html: true,
                        placement: 'top',
                        trigger: 'manual', // Use manual trigger
                        sanitize: false,
                        template: '<div class="tooltip calendar-tooltip" role="tooltip">' +
                                  '<div class="tooltip-arrow"></div>' +
                                  '<div class="tooltip-inner"></div>' +
                                  '</div>'
                    });
                    // Manually handle hover events
                    $(element)
                        .off('mouseenter.tooltip mouseleave.tooltip') // Remove any existing handlers
                        .on('mouseenter.tooltip', function(e) {
                            const tip = bootstrap.Tooltip.getInstance(this);
                            if (tip) {
                                tip.show();
                                // Force tooltip to be visible
                                setTimeout(() => {
                                    const tipElement = document.querySelector('.tooltip.calendar-tooltip');
                                    if (tipElement) {
                                        tipElement.style.opacity = '1';
                                        tipElement.style.display = 'block';
                                        tipElement.style.zIndex = '999999';
                                    }
                                }, 10);
                            }
                        })
                        .on('mouseleave.tooltip', function(e) {
                            const tip = bootstrap.Tooltip.getInstance(this);
                            if (tip) {
                                tip.hide();
                            }
                        });
                    
                } catch (error) {
                }
            }
        });
    }
    
    // Alternative: Simple tooltip using title attribute
    function initializeSimpleTooltips() {
        const eventElements = document.querySelectorAll('.fc-event');
        eventElements.forEach((element) => {
            const tooltipContent = element.getAttribute('data-bs-title') || 
                                  element.getAttribute('title');
            
            if (tooltipContent) {
                // Use native title attribute as fallback
                element.setAttribute('title', tooltipContent);
                
                // Add hover effect
                $(element).hover(
                    function() {
                    },
                    function() {
                        // Hide custom tooltip
                    }
                );
            }
        });
    }
    
    // Test if tooltips work at all
    function testTooltipFunctionality() {
        // Create a test element
        const testElement = document.createElement('div');
        testElement.style.position = 'absolute';
        testElement.style.top = '10px';
        testElement.style.right = '10px';
        testElement.style.zIndex = '999999';
        testElement.innerHTML = `
            <button id="testTooltipBtn" class="btn btn-sm btn-primary" 
                    data-bs-toggle="tooltip" 
                    data-bs-placement="top"
                    title="This is a TEST tooltip that should work!">
                TEST: Hover Me
            </button>
        `;
        document.body.appendChild(testElement);
        
        // Initialize the test tooltip
        const testBtn = document.getElementById('testTooltipBtn');
        if (testBtn && bootstrap && bootstrap.Tooltip) {
            try {
                const testTooltip = new bootstrap.Tooltip(testBtn, {
                    container: 'body',
                    placement: 'top',
                    trigger: 'hover'
                });
                // Force show it for testing
                setTimeout(() => {
                    testTooltip.show();
                    setTimeout(() => testTooltip.hide(), 3000);
                }, 1000);
                
            } catch (error) {
            }
        }
    }
    
    function updateStats(events) {
        let totalJobs = 0;
        let totalEstimates = 0;
        let totalAppointments = 0;
        
        events.forEach(function(event) {
            if (event.extendedProps && event.extendedProps.type === 'job') {
                totalJobs++;
            } else if (event.extendedProps && event.extendedProps.type === 'estimate') {
                totalEstimates++;
            } else if (event.extendedProps && event.extendedProps.type === 'appointment') {
                totalAppointments++;
            }
        });
        
        $('#total-jobs').text(totalJobs);
        $('#total-estimates').text(totalEstimates);
        $('#total-appointments').text(totalAppointments);
    }

    // Initialize calendar
    function initCalendar() {
        const calendarEl = document.getElementById('frontend-calendar');
        
        if (!calendarEl) {
            return;
        }
        
        // Destroy existing calendar if any
        if (calendar) {
            calendar.destroy();
        }
        
        // Get locale from PHP variable
        let locale = typeof calendar_frontend_vars !== 'undefined' ? calendar_frontend_vars.locale || 'en-US' : 'en-US';
        
        // Check if FullCalendar is available
        if (typeof FullCalendar === 'undefined') {
            $('#frontend-calendar').html(
                '<div class="alert alert-danger">' +
                'Calendar library failed to load. Please refresh the page.' +
                '</div>'
            );
            return;
        }
        
        calendar = new FullCalendar.Calendar(calendarEl, {
            expandRows: true,
            slotMinTime: '07:00',
            slotMaxTime: '21:00',
            buttonText: {
                today: typeof calendar_frontend_vars !== 'undefined' && calendar_frontend_vars.today ? calendar_frontend_vars.today : 'Today',
                month: typeof calendar_frontend_vars !== 'undefined' && calendar_frontend_vars.month ? calendar_frontend_vars.month : 'Month',
                week: typeof calendar_frontend_vars !== 'undefined' && calendar_frontend_vars.week ? calendar_frontend_vars.week : 'Week',
                day: typeof calendar_frontend_vars !== 'undefined' && calendar_frontend_vars.day ? calendar_frontend_vars.day : 'Day',
                list: typeof calendar_frontend_vars !== 'undefined' && calendar_frontend_vars.list ? calendar_frontend_vars.list : 'List'
            },
            headerToolbar: {
                left: 'prevYear,prev,next,nextYear today',
                center: 'title',
                right: 'dayGridMonth,timeGridWeek,timeGridDay,listMonth'
            },
            height: 'auto',
            initialView: 'dayGridMonth',
            initialDate: new Date(),
            locale: locale,
            navLinks: true,
            editable: false,
            selectable: true,
            nowIndicator: true,
            dayMaxEvents: 10,
            events: function(fetchInfo, successCallback, failureCallback) {
                $('#calendar-loading').removeClass('d-none').addClass('d-flex');
                
                // Format dates to YYYY-MM-DD
                var startDate = fetchInfo.startStr.split('T')[0];
                var endDate = fetchInfo.endStr.split('T')[0];
                
                var ajaxUrl = typeof calendar_frontend_vars !== 'undefined' ? 
                    calendar_frontend_vars.ajax_url : 
                    (typeof ajax_obj !== 'undefined' ? ajax_obj.ajax_url : '/wp-admin/admin-ajax.php');
                
                var nonce = typeof calendar_frontend_vars !== 'undefined' ? 
                    calendar_frontend_vars.nonce : '';
                
                $.ajax({
                    url: ajaxUrl,
                    type: 'POST',
                    data: {
                        action: 'wcrb_get_frontend_calendar_events',
                        security: nonce,
                        start: startDate,
                        end: endDate,
                        filter: currentFilter,
                        date_field: currentDateField
                    },
                    success: function(response) {
                        $('#calendar-loading').removeClass('d-flex').addClass('d-none');
                        if (response.success) {
                            successCallback(response.data);
                            updateStats(response.data);
                        } else {
                            successCallback([]);
                        }
                    },
                    error: function(xhr, status, error) {
                        $('#calendar-loading').removeClass('d-flex').addClass('d-none');
                        successCallback([]);
                    }
                });
            },
            eventDidMount: function(info) {
                // Store tooltip content
                if (info.event.extendedProps && info.event.extendedProps.tooltip) {
                    info.el.setAttribute('data-tooltip-content', info.event.extendedProps.tooltip);
                    info.el.setAttribute('title', info.event.extendedProps.tooltip);
                }
                
                // Add CSS classes
                if (info.event.extendedProps && info.event.extendedProps.status) {
                    if (info.event.extendedProps.type === 'job' || info.event.extendedProps.type === 'estimate') {
                        const statusClass = 'status-' + info.event.extendedProps.status.toLowerCase().replace(/\s+/g, '');
                        info.el.classList.add(statusClass);
                    }
                    if (info.event.extendedProps.type === 'appointment') {
                        const appointmentStatusClass = 'appointment-' + info.event.extendedProps.status.toLowerCase().replace(/\s+/g, '-');
                        info.el.classList.add(appointmentStatusClass);
                    }
                }
                
                if (info.event.extendedProps && info.event.extendedProps.type) {
                    info.el.classList.add(info.event.extendedProps.type + '-event');
                    
                    if (info.event.extendedProps.type === 'appointment' && info.event.extendedProps.appointment_type) {
                        const typeClass = 'appointment-type-' + info.event.extendedProps.appointment_type.toLowerCase().replace(/\s+/g, '-');
                        info.el.classList.add(typeClass);
                        info.el.setAttribute('data-type', info.event.extendedProps.appointment_type.toLowerCase().replace(/\s+/g, '-'));
                    }
                }
                
                if (info.event.url) {
                    info.el.style.cursor = 'pointer';
                }
            },
            eventContent: function(arg) {
                var container = document.createElement('div');
                container.className = 'd-flex flex-column';
                
                var title = document.createElement('div');
                title.className = 'fc-event-title fw-medium';
                title.innerText = arg.event.title || 'No title';
                title.style.fontSize = '0.8rem';
                title.style.lineHeight = '1.2';
                
                var status = document.createElement('div');
                status.className = 'fc-event-status';
                status.style.fontSize = '0.7rem';
                status.style.opacity = '0.95';
                status.style.marginTop = '1px';
                
                if (arg.event.extendedProps && arg.event.extendedProps.status) {
                    status.innerText = arg.event.extendedProps.status;
                }
                
                container.appendChild(title);
                if (arg.event.extendedProps && arg.event.extendedProps.status) {
                    container.appendChild(status);
                }
                
                return { domNodes: [container] };
            },
            datesSet: function(info) {
                setTimeout(initializeCalendarTooltips, 500);
            }
        });
        
        calendar.render();
        
        // Initialize tooltips
        setTimeout(initializeCalendarTooltips, 1000);
        
        // Reinitialize when events load
        calendar.on('eventsSet', function() {
            setTimeout(() => {
                initializeCalendarTooltips();
                // Fallback to simple tooltips
                setTimeout(initializeSimpleTooltips, 500);
            }, 300);
        });
    }
    
    // Initialize
    initCalendar();
    
    // Test tooltips
    setTimeout(testTooltipFunctionality, 2000);
    
    // Event listeners
    $('#calendar-filter').change(function() {
        currentFilter = $(this).val();
        if (calendar) calendar.refetchEvents();
    });
    
    $('.date-field-btn').click(function() {
        $('.date-field-btn').removeClass('active').removeClass('btn-primary').addClass('btn-outline-primary');
        $(this).removeClass('btn-outline-primary').addClass('active btn-primary');
        currentDateField = $(this).data('field');
        $('#date-field').val(currentDateField);
        if (calendar) calendar.refetchEvents();
    });
    
    $('#refresh-calendar').click(function() {
        const $btn = $(this);
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Loading...');
        if (calendar) {
            calendar.refetchEvents();
            setTimeout(() => $btn.prop('disabled', false).text('Refresh'), 1000);
        }
    });
});