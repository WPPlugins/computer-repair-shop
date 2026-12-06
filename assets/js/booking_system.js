/**
 * Computer Repair Shop Booking System JavaScript - Optimized with Translation Support
 */

(function($) {
    'use strict';
    
    // Booking data storage
    var wcrbBookingData = {
        selectedType: null,
        selectedBrand: null,
        selectedDevices: [],
        selectedServices: [],
        customerDetails: {},
        currentStep: 'device',
        // Guards the devices grid against out-of-order AJAX responses.
        deviceGridToken: 0
    };
    
    // Variables for time slot management
    let selectedDate = null;
    let selectedDayOfWeek = null;
    
    // Get translation strings from localized object or use defaults
    const wcrb_i18n = window.wcrb_i18n || {
        // Loading messages
        loading_time_slots: 'Loading available time slots...',
        loading_resources: 'Loading...',
        
        // Availability messages
        day_unavailable: 'This day is not available for bookings',
        no_working_hours: 'No working hours for this day',
        no_available_slots: 'No available time slots',
        slot_booked: 'This time slot is already booked',
        slot_past: 'This time slot is in the past',
        
        // Error messages
        select_at_least_one_device: 'Please select at least one device first.',
        select_at_least_one_service: 'Please select at least one service to continue.',
        select_appointment_option: 'Please select an appointment option to continue.',
        select_date_time: 'Please select both a date and time to continue.',
        select_available_slot: 'Please select an available time slot.',
        agree_shipping_terms: 'Please agree to the shipping terms and instructions.',
        appointment_type_unavailable: 'This appointment type is not available.',
        
        // Validation messages
        enter_phone_number: 'Please enter a valid phone number',
        enter_valid_email: 'Please enter a valid email address',
        field_required: 'Please enter',
        valid_phone_required: 'Please enter a valid phone number',
        
        // Success messages
        booking_successful: 'Booking Successful!',
        booking_failed: 'Booking Failed',
        
        // Button labels
        try_again: 'Try Again',
        previous_device: 'Previous device',
        next_device: 'Next device',
        previous: 'Previous',
        next: 'Next',
        continue: 'Continue',
        back: 'Back',
        continue_to_services: 'Continue to Services',
        continue_to_appointment_options: 'Continue to Appointment Options',
        continue_to_details: 'Continue to Details',
        print_confirmation: 'Print Confirmation',
        new_booking: 'New Booking',
        edit_booking: 'Edit Booking',
        
        // Section headings
        services_for: 'Services for',
        service_option: 'Service Option',
        schedule: 'Schedule',
        date_label: 'Date:',
        time_label: 'Time:',
        appointment_details: 'Appointment Details',
        appointment_number: 'Appointment #:',
        appointment_type: 'Type:',
        
        // Search
        search_hint: 'Type to search for devices...',
        search_error: 'Error loading search results',
        no_search_results: 'No results found for',
        results: 'Results',
        
        // Booking summary
        devices: 'Devices',
        services: 'Services',
        total: 'Total',
        booking_id: 'Booking ID',
        appointment_id: 'Appointment ID',
        add_to_calendar: 'Add this appointment to your calendar:',
        add_to_google: 'Add to Google Calendar',
        add_to_outlook: 'Add to Outlook',
        add_to_apple: 'Add to Apple Calendar',

        // Estimated total states (a 0 total is never presented as an estimate)
        price_on_request: 'Price on request',
        total_not_calculated: 'Not calculated yet',
        total_quote_after_inspection: 'Price on request',
        total_prices_hidden: 'Prices not available online',
        unpriced_note_single: '%d selected service has no online price and is quoted after inspection.',
        unpriced_note_plural: '%d selected services have no online price and are quoted after inspection.',
        
        // Device selection (type > brand > device)
        filter_by_model: 'Filter by model',
        all_models: 'All models',
        
        // Process messages
        processing: 'Processing...',
        
        // Warranty
        warranty_label: 'Warranty Claim'
    };

    // Cache frequently used selectors
    const $document = $(document);
    let cachedSelectors = {};

    // Helper to cache selectors
    function getCachedSelector(key, selector) {
        if (!cachedSelectors[key]) {
            cachedSelectors[key] = $(selector);
        }
        return cachedSelectors[key];
    }

    // Check if warranty booking is enabled
    function isWarrantyBooking() {
        const warrantyElement = $('#wcrb_book_warranty');
        if (warrantyElement.length === 0) return false;
        
        const warrantyValue = warrantyElement.val();
        return warrantyValue && (warrantyValue.toUpperCase() === 'YES' || warrantyValue === '1');
    }

    // Check if direct service mode is active
    function isDirectServiceMode() {
        return $('input[name="datatloaded"][value="onlyservices"]').length > 0;
    }

    // Get warranty label
    function getWarrantyLabel() {
        const warrantyLabelElement = $('#wcrb_warranty_label');
        return warrantyLabelElement.length > 0 ? warrantyLabelElement.val() : wcrb_i18n.warranty_label;
    }

    // Auto-fill warranty service
    function autoFillWarrantyService() {
        if (!isWarrantyBooking()) return;
        
        const warrantyLabel = getWarrantyLabel();
        
        if (isDirectServiceMode()) {
            // Direct service mode handling
            $('.other-service-description').val(warrantyLabel);
            $('.service-checkbox[value="other_service"]').prop('checked', true).trigger('change');
            setTimeout(updateServiceSummary, 300);
            return;
        }
        
        // Standard mode handling
        $('.device-services-container').each(function() {
            const $container = $(this);
            const $otherServiceInput = $container.find('.other-service-description');
            const $otherCheckbox = $container.find('.service-checkbox[value="other_service"]');
            
            if ($otherServiceInput.length) {
                $otherServiceInput.val(warrantyLabel);
                if ($otherCheckbox.length) {
                    $otherCheckbox.prop('checked', true).trigger('change');
                }
            }
        });
        
        updateServiceSummary();
    }

    // Initialize when DOM is ready
    $(function() {
        setupEventListeners();
        initializePageSections();
        
        // Initialize components
        if ($('.device-services-container').length) {
            initializeCarousel();
        }
        
        if ($('.service-checkbox').length) {
            updateServiceSummary();
        }
        
        updateProceedButtonText();
        initializeNavigationButtons();
        
        if ($('.datetime-selection-section').length) {
            initializeDateTimeSelection();
        }

        // Auto-select defaults
        setTimeout(function() {
            select_default_brand_type_device(); // add this
        }, 500);
    });
    
    function select_default_brand_type_device() {
        // Check which section is currently visible
        const deviceVisible = $('[data-section="devices"]').is(':visible');
        const brandsVisible = $('[data-section="brands"]').is(':visible');
        const typesVisible = $('[data-section="types"]').is(':visible');

        if (deviceVisible) {
            console.log('Device section is visible');
            // Device section is visible – select default device if it exists
            const deviceId = $('#wcrb_selected_device').val() || '';
            if (deviceId && deviceId !== 'undefined' && deviceId.trim() !== '') {
                const $deviceElem = $(`[data-device-id="${deviceId}"]`);
                if ($deviceElem.length && !$deviceElem.hasClass('selected')) {
                    $deviceElem.trigger('click');
                    scrolltothewrapper();
                }
            }
        } 
        else if (brandsVisible) {
            const brandId = $('#wcrb_selected_brand').val() || '';
            if (brandId && brandId !== 'undefined' && brandId.trim() !== '') {
                const $brandElem = $(`[wcrb_device_brand_id="${brandId}"]`);
                if ($brandElem.length && !$brandElem.hasClass('selected')) {
                    $brandElem.trigger('click');
                    scrolltothewrapper();
                }
            }
        }
        else if (typesVisible) {
            console.log('Types section is visible');
            // Types section is visible – select default type if it exists
            const typeId = $('#wcrb_selected_type').val() || '';
            if (typeId && typeId !== 'undefined' && typeId.trim() !== '') {
                const $typeElem = $(`[wcrb_device_type_id="${typeId}"]`);
                if ($typeElem.length && !$typeElem.hasClass('selected')) {
                    $typeElem.trigger('click');
                    scrolltothewrapper();
                }
            }
        }
    }

    // Initialize page sections
    function initializePageSections() {
        const isTypesEnabled = $('[data-section="types"]').length > 0;
        const isBrandsEnabled = $('[data-section="brands"]').length > 0;
        const isDevicesEnabled = $('[data-section="devices"]').length > 0;
        const isDirectServiceModeVal = isDirectServiceMode();
        
        if (isDirectServiceModeVal) {
            initializeDirectServiceMode();
        } else if (isTypesEnabled) {
            $('[data-section="types"]').show();
            select_default_brand_type_device();
        } else if (isBrandsEnabled && !isTypesEnabled) {
            $('[data-section="brands"]').show();
            select_default_brand_type_device();
        } else if (isDevicesEnabled && !isTypesEnabled && !isBrandsEnabled) {
            $('[data-section="devices"]').show();
            select_default_brand_type_device();
        } else {
            $('[data-section="selected_devices"]').show();
            scrolltothewrapper();
        }
    }
    
    // Initialize direct service mode
    function initializeDirectServiceMode() {
        initializeServiceCheckboxes();
        
        if ($('.service-group-card').length) {
            initializeServiceAccordions();
        }
        
        $('#bookingSummary').show();
        $('.rb-booking-main-content-wrapper').addClass('bookingsummaryincluded');
        updateProgressBar('services');
        
        // Handle warranty in direct service mode
        if (isWarrantyBooking()) {
            setTimeout(() => {
                const warrantyLabel = getWarrantyLabel();
                const $otherServiceInputs = $('.other-service-description');
                const $otherServiceCheckboxes = $('.service-checkbox[value="other_service"]');
                
                if ($otherServiceInputs.length && $otherServiceCheckboxes.length) {
                    $otherServiceInputs.val(warrantyLabel);
                    $otherServiceCheckboxes.prop('checked', true).trigger('change');
                }
                updateServiceSummary();
            }, 300);
        }
        
        setTimeout(function() {
            updateServiceSummary();
            updateProceedButtonText();
            updateSummaryNavigation();
        }, 300);

        $('[data-section="services"]').show();
        scrolltothewrapper();
        $('.rb-search-container').hide();
        $('.popular-devices').hide();
        
        updateSummaryNavigation();
    }

    /**
     * Initialize navigation buttons
     */
    function initializeNavigationButtons() {
        // Handle Other Service text field input
        $document.off('input', '.other-service-description').on('input', '.other-service-description', function() {
            const $textInput = $(this);
            let $checkbox = $textInput.closest('.other-service-content').find('.custom-checkbox input[type="checkbox"]');
            
            if (!$checkbox.length) {
                $checkbox = $textInput.closest('.other-service-card-ungrouped').find('.custom-checkbox input[type="checkbox"]');
            }
            
            if (!$checkbox.length) {
                $checkbox = $textInput.closest('.service-group-content, .other-service-card-ungrouped, .service-card')
                    .find('input.service-checkbox[value="other_service"]');
            }
            
            if ($checkbox.length) {
                $checkbox.prop('checked', $textInput.val().trim() !== '');
                updateServiceSummary();
            }
        });

        // Services Section -> Appointment Options
        $document.off('click', '.appointment_options_btn').on('click', '.appointment_options_btn', function(e) {
            e.preventDefault();
            
            if (!isWarrantyBooking()) {
                const hasSelectedServices = $('.service-checkbox:checked').length > 0;
                if (!hasSelectedServices) {
                    alert(wcrb_i18n.select_at_least_one_service);
                    return;
                }
                
                const $deviceContainers = $('.device-services-container');
                if ($deviceContainers.length > 1) {
                    let allDevicesHaveServices = true;
                    const devicesWithoutServices = [];
                    
                    $deviceContainers.each(function() {
                        const selectedServicesCount = $(this).find('.service-checkbox:checked').length;
                        if (selectedServicesCount === 0) {
                            allDevicesHaveServices = false;
                            devicesWithoutServices.push($(this).find('.device-services-header h4').text().replace(wcrb_i18n.services_for + ' ', ''));
                        }
                    });
                    
                    if (!allDevicesHaveServices) {
                        let errorMessage = wcrb_i18n.select_at_least_one_service + ':\n\n';
                        devicesWithoutServices.forEach(device => {
                            errorMessage += `• ${device}\n`;
                        });
                        alert(errorMessage);
                        return;
                    }
                }
            }
            
            updateServiceSummary();
            navigateToSection('appointment_options', 'details');
        });
        
        // Appointment Options -> Date & Time
        $document.off('click', '.date_and_time_btn').on('click', '.date_and_time_btn', function(e) {
            e.preventDefault();
            
            const selectedOption = $('input[name="appointment_option"]:checked').val();
            if (!selectedOption) {
                alert(wcrb_i18n.select_appointment_option);
                return;
            }
            
            if (selectedOption === 'ship') {
                const $termsCheckbox = $('#agree_shipping_terms');
                if ($termsCheckbox.length && $termsCheckbox.is(':visible') && !$termsCheckbox.is(':checked')) {
                    alert(wcrb_i18n.agree_shipping_terms);
                    return;
                }
            }
            
            updateAppointmentSummary();
            $('[data-section="customer_details"]').hide();
            $('[data-section="appointment_options"]').hide();
            $('[data-section="datetime_selection"]').show();
            scrolltothewrapper();
            initializeDateTimeSelectionForAppointment(selectedOption);
            updateProgressBar('details');
            updateSummaryNavigation();
        });
        
        // Date & Time -> Customer Details
        $document.off('click', '.details_section_btn').on('click', '.details_section_btn', function(e) {
            e.preventDefault();
            
            const selectedOption = $('input[name="appointment_option"]:checked').val();
            
            if (selectedOption !== 'ship') {
                const selectedDate = $('.date-slide.selected');
                const selectedTime = $('.time-box.selected');
                
                if (!selectedDate.length || !selectedTime.length) {
                    alert(wcrb_i18n.select_date_time);
                    return;
                }
                
                if (selectedTime.hasClass('booked') || selectedTime.hasClass('past')) {
                    alert(wcrb_i18n.select_available_slot);
                    return;
                }
                
                addDateTimeToForm();
            }
            
            navigateToSection('customer_details', 'details');
        });
        
        // Back buttons
        $document.off('click', '.services_options_btn').on('click', '.services_options_btn', function(e) {
            e.preventDefault();
            navigateToSection('services', 'services');
        });
        
        $document.off('click', '.appointment_options_btn.back').on('click', '.appointment_options_btn.back', function(e) {
            e.preventDefault();
            navigateToSection('appointment_options', 'details');
        });
        
        $document.off('click', '.date_and_time_btn.btnbk').on('click', '.date_and_time_btn.btnbk', function(e) {
            e.preventDefault();
            $('[data-section="customer_details"]').hide();
            
            const selectedOption = $('input[name="appointment_option"]:checked').val();
            if (selectedOption === 'ship') {
                $('[data-section="appointment_options"]').show();
            } else {
                $('[data-section="datetime_selection"]').show();
                scrolltothewrapper();
            }
            
            updateProgressBar('details');
            updateSummaryNavigation();
        });
        
        // Submit Booking
        $document.off('click', '.submit_booking_btn').on('click', '.submit_booking_btn', function(e) {
            e.preventDefault();

            if (!validateCustomerDetails()) {
                return;
            }
            
            addDateTimeToForm();
            
            const $submitBtn = $(this);
            const originalBtnText = $submitBtn.html();
            $submitBtn.prop('disabled', true).html(
                '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>' + wcrb_i18n.processing
            );
            
            $('[data-section="customer_details"]').hide();
            $('[data-section="confirmation"]').show();
            $('.confirmation-loader').show();
            $('.confirmation-details').hide();
            $('.wcrbbookingalert').empty();
            
            updateProgressBar('confirmation');
            updateSummaryNavigation();
            
            $('html, body').animate({
                scrollTop: $('[data-section="confirmation"]').offset().top - 100
            }, 500);
            // Before sending AJAX
            if (typeof tinymce !== 'undefined') {
                tinymce.triggerSave();
            }

            const $form = $('#bookingsystemform');
            const formData = $form.serialize();
            const action = 'wcrb_submit_booking_system';

            $.ajax({
                type: 'POST',
                url: wcrb_ajax.ajax_url || ajax_obj.ajax_url,
                data: formData + '&action=' + action + '&nonce=' + wcrb_ajax.booking_nonce,
                dataType: 'json',
                success: function(response) {
                    $submitBtn.prop('disabled', false).html(originalBtnText);
                    
                    if(response.success === true || response.success === "YES") {
                        const message = response.data?.message || response.message;
                        const bookingId = response.data?.booking_id || response.booking_id;
                        const appointmentId = response.data?.appointment_id || response.appointment_id;
                        const appointmentNumber = response.data?.appointment_number || '';
                        
                        $('.confirmation-loader').hide();
                        
                        let confirmationHtml = '<div class="confirmation-success">' +
                            '<div class="alert alert-success alert-dismissible fade show" role="alert">' +
                            '<div class="d-flex align-items-start">' +
                            '<div class="me-3">' +
                            '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-success">' +
                            '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>' +
                            '<polyline points="22 4 12 14.01 9 11.01"></polyline>' +
                            '</svg>' +
                            '</div>' +
                            '<div>' +
                            '<h5 class="alert-heading mb-2">' + wcrb_i18n.booking_successful + '</h5>' +
                            '<div>' + message + '</div>';
                        
                        if (bookingId) confirmationHtml += '<div class="mt-2"><strong>' + wcrb_i18n.booking_id + ':</strong> ' + bookingId + '</div>';
                        if (appointmentId) confirmationHtml += '<div class="mt-1"><strong>' + wcrb_i18n.appointment_id + ':</strong> ' + appointmentId + '</div>';
                        if (appointmentNumber) confirmationHtml += '<div class="mt-1"><strong>' + wcrb_i18n.appointment_number + '</strong> ' + appointmentNumber + '</div>';

                        // Add to calendar buttons rendered from the booking response.
                        const calendarLinks = response.data?.calendar_links || {};
                        if (calendarLinks.google) {
                            const calBtnStyle = 'display:inline-block;margin:0 8px 8px 0;padding:8px 14px;background:#1f6feb;color:#fff;text-decoration:none;border-radius:4px;font-size:14px;font-weight:600;';

                            confirmationHtml += '<div class="wcrb-appointment-calendar mt-3">' +
                                '<div class="mb-2"><strong>' + wcrb_i18n.add_to_calendar + '</strong></div>';
                            confirmationHtml += '<a target="_blank" rel="noopener noreferrer" style="' + calBtnStyle + '" href="' + calendarLinks.google + '">' + wcrb_i18n.add_to_google + '</a>';
                            if (calendarLinks.outlook) {
                                confirmationHtml += '<a target="_blank" rel="noopener noreferrer" style="' + calBtnStyle + '" href="' + calendarLinks.outlook + '">' + wcrb_i18n.add_to_outlook + '</a>';
                            }
                            if (calendarLinks.apple) {
                                confirmationHtml += '<a target="_blank" rel="noopener noreferrer" style="' + calBtnStyle + '" href="' + calendarLinks.apple + '">' + wcrb_i18n.add_to_apple + '</a>';
                            }
                            confirmationHtml += '</div>';
                        }

                        // Existing-customer notice, rendered below the calendar
                        // buttons so it does not interrupt the booking details.
                        const accountNotice = response.data?.account_notice || response.account_notice || '';
                        if (accountNotice) {
                            confirmationHtml += '<div class="alert wcrb-existing-account-note mt-4 mb-0" role="note"' +
                                ' style="background:#f0f7ff;border:1px solid #cfe2ff;border-radius:6px;padding:16px 18px;margin:24px 0 0;color:#084298;">' +
                                '<div class="d-flex align-items-start">' +
                                '<div class="me-3" style="flex:0 0 auto;">' +
                                '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' +
                                '<circle cx="12" cy="12" r="10"></circle>' +
                                '<line x1="12" y1="16" x2="12" y2="12"></line>' +
                                '<line x1="12" y1="8" x2="12.01" y2="8"></line>' +
                                '</svg>' +
                                '</div>' +
                                '<div>' + accountNotice + '</div>' +
                                '</div>' +
                                '</div>';
                        }

                        confirmationHtml += '</div></div></div></div>';
                        $('.confirmation-details').html(confirmationHtml).show();
                        
                    } else {
                        const errorMessage = response.data?.message || response.message || 'An error occurred while processing your booking.';
                        
                        $('[data-section="confirmation"]').hide();
                        $('[data-section="customer_details"]').show();
                        
                        $('.wcrbbookingalert').html(
                            '<div class="alert alert-danger alert-dismissible fade show" role="alert">' +
                            '<div class="d-flex align-items-start">' +
                            '<div class="me-3">' +
                            '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-danger">' +
                            '<circle cx="12" cy="12" r="10"></circle>' +
                            '<line x1="12" y1="8" x2="12" y2="12"></line>' +
                            '<line x1="12" y1="16" x2="12.01" y2="16"></line>' +
                            '</svg>' +
                            '</div>' +
                            '<div>' +
                            '<h5 class="alert-heading mb-2">' + wcrb_i18n.booking_failed + '</h5>' +
                            '<div>' + errorMessage + '</div>' +
                            '<div class="mt-3">' +
                            '<button type="button" class="btn btn-sm btn-outline-danger" onclick="location.reload()">' +
                            '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="me-1">' +
                            '<path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"></path>' +
                            '<path d="M3 3v5h5"></path>' +
                            '</svg>' +
                            wcrb_i18n.try_again +
                            '</button>' +
                            '</div>' +
                            '</div>' +
                            '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>' +
                            '</div>' +
                            '</div>'
                        );
                        
                        $('html, body').animate({
                            scrollTop: $('.wcrbbookingalert').offset().top - 100
                        }, 500);
                        
                        updateProgressBar('details');
                        updateSummaryNavigation();
                    }
                }
            });
        });
        
        // Navigation helper
        function navigateToSection(section, progressSection) {
            $('[data-section="appointment_options"], [data-section="datetime_selection"], [data-section="customer_details"], [data-section="services"], [data-section="confirmation"]').hide();
            $(`[data-section="${section}"]`).show();
            scrolltothewrapper();
            updateProgressBar(progressSection);
            updateSummaryNavigation();
        }
        
        // Add date/time to form
        function addDateTimeToForm() {
            const selectedDate = $('.date-slide.selected');
            const selectedTime = $('.time-box.selected');
            const selectedOption = $('input[name="appointment_option"]:checked').val();
            
            $('#bookingsystemform').find('input[name="selected_date"], input[name="selected_day"], input[name="selected_time"]').remove();
            
            if (selectedOption !== 'ship' && selectedDate.length && selectedTime.length) {
                const dateStr = selectedDate.data('date');
                const dayName = selectedDate.data('day');
                const timeStr = selectedTime.data('time');
                
                const dateHtml = `
                    <input type="hidden" name="selected_date" value="${dateStr}">
                    <input type="hidden" name="selected_day" value="${dayName}">
                    <input type="hidden" name="selected_time" value="${timeStr}">
                `;
                
                $('#bookingsystemform').append(dateHtml);
            }
            
            if (selectedOption && !$('#bookingsystemform').find('input[name="appointment_option"]').length) {
                $('#bookingsystemform').append(`<input type="hidden" name="appointment_option" value="${selectedOption}">`);
            }
        }

        // Other buttons
        $document.off('click', '.print_confirmation_details').on('click', '.print_confirmation_details', function(e) {
            e.preventDefault();
            window.print();
        });
        
        $document.off('click', '.device_options_btn').on('click', '.device_options_btn', function(e) {
            e.preventDefault();
            $('[data-section="services"], [data-section="appointment_options"], [data-section="datetime_selection"], [data-section="customer_details"]').hide();
            $('#bookingSummary').hide();
            $('.rb-booking-main-content-wrapper').removeClass('bookingsummaryincluded');
            
            if (wcrbBookingData.selectedDevices.length > 0) {
                $('[data-section="selected_devices"]').show();
            } else {
                $('[data-section="types"]').show();
            }
            
            updateProgressBar('devices');
            updateSummaryNavigation();
        });
        
        $document.off('click', '.movetofirststep').on('click', '.movetofirststep', function(e) {
            e.preventDefault();
            $('[data-section="services"], [data-section="selected_devices"], [data-section="appointment_options"], [data-section="datetime_selection"], [data-section="customer_details"]').hide();
            $('#bookingSummary').hide();
            $('.rb-booking-main-content-wrapper').removeClass('bookingsummaryincluded');
            $('.rb-search-container').show();
            $('.popular-devices').show();
            
            const firstStep = $(this).data('first-step');
            $(`[data-section="${firstStep}"]`).show();
            updateProgressBar('devices');
            updateSummaryNavigation();
            select_default_brand_type_device();
        });
        
        $document.off('click', '.new-booking-btn').on('click', '.new-booking-btn', function() {
            location.reload();
        });
        
        $document.off('click', '.edit-booking-btn').on('click', '.edit-booking-btn', function() {
            $('.confirmation-section').remove();
            $('.details-section').show();
            wcrbBookingData.currentStep = 'details';
            updateProgressBar('details');
        });
        
        $document.off('click', '.toggle-summary-btn').on('click', '.toggle-summary-btn', function() {
            $('.summary-content').slideToggle();
            $(this).find('svg').toggleClass('rotate-180');
        });

        // Service summary updates
        $document.on('input', '.other-service-description', function() {
            setTimeout(updateServiceSummary, 100);
        });
        
        $document.on('change', '.service-checkbox[value="other_service"]', function() {
            setTimeout(updateServiceSummary, 100);
        });
    }

    function scrolltothewrapper() {
        console.log('Iam called scrollthewrapper');
        $('.rb-booking-main-content-wrapper')[0]?.scrollIntoView({
            behavior: 'smooth',
            block: 'start'
        });
    }
    
    /**
     * Initialize date/time selection for appointment type
     */
    function initializeDateTimeSelectionForAppointment(appointmentOption) {
        if (appointmentOption === 'ship') {
            $('[data-section="datetime_selection"]').hide();
            $('.details_section_btn').trigger('click');
            return;
        }
        
        $('[data-section="datetime_selection"]').show();
        scrolltothewrapper();
        const $firstAvailableDate = $('.date-slide:not(.disabled)').first();
        if ($firstAvailableDate.length) {
            $firstAvailableDate.trigger('click');
        } else {
            $('.time-slots').html('<div class="no-time-slots"><p>No available dates for booking. Please try another appointment option.</p></div>');
        }
        
        $document.trigger('showDateTimeSection');
    }
    
    /**
     * Date and time selection handlers
     */
    $document.on('click', '.date-slide:not(.disabled)', function() {
        $('.date-slide').removeClass('selected');
        $(this).addClass('selected');
        
        selectedDate = $(this).data('date');
        selectedDayOfWeek = $(this).data('day');
        
        // Use the pre-formatted (translated, WP date format) label rendered by PHP so the
        // initial and post-click labels always match.
        const fullDate = $(this).attr('data-full-date');
        if (fullDate) {
            $('.selected-date-value').text(fullDate);
        } else {
            // Fallback: parse date in local timezone to avoid UTC offset issues
            const dateParts = selectedDate.split('-');
            // Create date using local timezone (month is 0-indexed, so subtract 1)
            const dateObj = new Date(dateParts[0], dateParts[1] - 1, dateParts[2]);
            $('.selected-date-value').text(dateObj.toLocaleDateString());
        }
        
        loadTimeSlotsForDate(selectedDate, selectedDayOfWeek);
    });
    
    $document.on('click', '.time-box:not(.booked):not(.unavailable):not(.past)', function() {
        $('.time-box').removeClass('selected');
        $(this).addClass('selected');
        $('#selected_time_slot').val($(this).data('time'));
        updateDateTimeSummary();
    });
    
    /**
     * Load time slots for a specific date
     */
    function loadTimeSlotsForDate(date, dayOfWeek) {
        const $timeSlotsContainer = $('.time-slots');
        const slotDuration = parseInt($('#wcrb_slot_duration').val()) || 30;
        const bufferTime = parseInt($('#wcrb_buffer_time').val()) || 15;
        
        $timeSlotsContainer.html('<div class="loading-time-slots"><div class="loading-spinner"></div><p>' + wcrb_i18n.loading_time_slots + '</p></div>');
        
        // Get start and end times from the selected date's data attributes
        const $selectedDate = $('.date-slide.selected');
        const startTime = $selectedDate.data('start-time');
        const endTime = $selectedDate.data('end-time');
        
        if (!startTime || !endTime) {
            $timeSlotsContainer.html('<div class="no-time-slots"><p>Working hours not configured for this day.</p></div>');
            return;
        }
        
        // Make AJAX call to get time slots
        $.ajax({
            url: wcrb_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'wcrb_get_time_slots',
                date: date,
                day_of_week: dayOfWeek,
                nonce: wcrb_ajax.booking_nonce
            },
            success: function(response) {
                if (response.success && response.data.slots) {
                    displayTimeSlots(response.data.slots);
                } else {
                    $timeSlotsContainer.html('<div class="no-time-slots"><p>' + (response.data.message || wcrb_i18n.no_available_slots) + '</p></div>');
                }
            },
            error: function() {
                // Fallback to client-side generation if AJAX fails
                generateTimeSlotsClientSide(startTime, endTime, slotDuration, bufferTime, date);
            }
        });
    }

    // Add fallback client-side time slot generation
    function generateTimeSlotsClientSide(startTime, endTime, slotDuration, bufferTime, date) {
        const $timeSlotsContainer = $('.time-slots');
        let slotsHTML = '';
        
        const startMinutes = timeToMinutes(startTime);
        const endMinutes = timeToMinutes(endTime);
        const totalWorkingMinutes = endMinutes - startMinutes;
        
        if (totalWorkingMinutes <= 0) {
            $timeSlotsContainer.html('<div class="no-time-slots"><p>' + wcrb_i18n.no_working_hours + '</p></div>');
            return;
        }
        
        const totalSlotTime = slotDuration + bufferTime;
        const maxSlots = Math.floor(totalWorkingMinutes / totalSlotTime);
        
        if (maxSlots <= 0) {
            $timeSlotsContainer.html('<div class="no-time-slots"><p>' + wcrb_i18n.no_available_slots + '</p></div>');
            return;
        }
        
        const now = new Date();
        // Prefer the server (site timezone) date so it matches the selected data-date
        const today = (window.wcrb_ajax && window.wcrb_ajax.today)
            ? window.wcrb_ajax.today
            : now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0') + '-' + String(now.getDate()).padStart(2, '0');
        
        for (let i = 0; i < maxSlots; i++) {
            const slotStartMinutes = startMinutes + (i * totalSlotTime);
            const slotEndMinutes = slotStartMinutes + slotDuration;
            
            const slotStartTime = minutesToTime(slotStartMinutes);
            const slotEndTime = minutesToTime(slotEndMinutes);
            
            const displayStartTime = formatTimeForDisplay(slotStartTime);
            const displayEndTime = formatTimeForDisplay(slotEndTime);
            
            const timeRange = slotStartTime + ' - ' + slotEndTime;
            const displayRange = displayStartTime + ' - ' + displayEndTime;
            
            // Check if slot is in the past
            let isPast = false;
            if (date === today) {
                const [hours, minutes] = slotStartTime.split(':').map(Number);
                const slotDateTime = new Date();
                slotDateTime.setHours(hours, minutes, 0, 0);
                isPast = slotDateTime < now;
            }
            
            let slotClass = 'time-box';
            if (isPast) slotClass += ' past';
            
            slotsHTML += '<span class="' + slotClass + '" data-time="' + timeRange + '"';
            if (isPast) slotsHTML += ' title="' + wcrb_i18n.slot_past + '"';
            slotsHTML += '>' + displayRange + '</span>';
        }
        
        $timeSlotsContainer.html(slotsHTML);
        
        const $firstAvailableSlot = $('.time-box:not(.past)').first();
        if ($firstAvailableSlot.length) {
            $firstAvailableSlot.addClass('selected');
            $('#selected_time_slot').val($firstAvailableSlot.data('time'));
            updateDateTimeSummary();
        }
    }

    function displayTimeSlots(slots) {
        const $timeSlotsContainer = $('.time-slots');
        
        if (slots.length === 0) {
            $timeSlotsContainer.html('<div class="no-time-slots"><p>' + wcrb_i18n.no_available_slots + '</p></div>');
            return;
        }
        
        let slotsHTML = '';
        slots.forEach(function(slot) {
            slotsHTML += '<span class="time-box" data-time="' + slot.start + ' - ' + slot.end + '">' + slot.display + '</span>';
        });
        
        $timeSlotsContainer.html(slotsHTML);
        
        const $firstAvailableSlot = $('.time-box').first();
        if ($firstAvailableSlot.length) {
            $firstAvailableSlot.addClass('selected');
            $('#selected_time_slot').val($firstAvailableSlot.data('time'));
            updateDateTimeSummary();
        }
        
        // JUST ADD THIS ONE LINE - reset scroll and re-enable buttons
        setTimeout(function() { 
            $('.time-slots').scrollLeft(0);
            $('.prev-time-btn, .next-time-btn').prop('disabled', false).removeClass('disabled');
        }, 100);
    }
    
    function getOption(optionName, defaultValue) {
        const $input = $('#' + optionName);
        if ($input.length) {
            return $input.val();
        }
        return window[optionName] || defaultValue;
    }
    
    function generateTimeSlots(startTime, endTime, slotDuration, bufferTime, date) {
        const $timeSlotsContainer = $('.time-slots');
        let slotsHTML = '';
        
        const startMinutes = timeToMinutes(startTime);
        const endMinutes = timeToMinutes(endTime);
        const totalWorkingMinutes = endMinutes - startMinutes;
        
        if (totalWorkingMinutes <= 0) {
            $timeSlotsContainer.html('<div class="no-time-slots"><p>' + wcrb_i18n.no_working_hours + '</p></div>');
            return;
        }
        
        const totalSlotTime = slotDuration + bufferTime;
        const maxSlots = Math.floor(totalWorkingMinutes / totalSlotTime);
        
        if (maxSlots <= 0) {
            $timeSlotsContainer.html('<div class="no-time-slots"><p>' + wcrb_i18n.no_available_slots + '</p></div>');
            return;
        }
        
        for (let i = 0; i < maxSlots; i++) {
            const slotStartMinutes = startMinutes + (i * totalSlotTime);
            const slotEndMinutes = slotStartMinutes + slotDuration;
            
            const slotStartTime = minutesToTime(slotStartMinutes);
            const slotEndTime = minutesToTime(slotEndMinutes);
            
            const displayStartTime = formatTimeForDisplay(slotStartTime);
            const displayEndTime = formatTimeForDisplay(slotEndTime);
            
            const timeRange = slotStartTime + ' - ' + slotEndTime;
            const displayRange = displayStartTime + ' - ' + displayEndTime;
            
            const isBooked = checkIfSlotBooked(date, slotStartTime, slotEndTime);
            const isPast = isTimeSlotInPast(date, slotStartTime);
            
            let slotClass = 'time-box';
            if (isBooked) slotClass += ' booked';
            else if (isPast) slotClass += ' past';
            
            slotsHTML += '<span class="' + slotClass + '" data-time="' + timeRange + '"';
            if (isBooked) slotsHTML += ' title="' + wcrb_i18n.slot_booked + '"';
            else if (isPast) slotsHTML += ' title="' + wcrb_i18n.slot_past + '"';
            slotsHTML += '>' + displayRange + '</span>';
        }
        
        $timeSlotsContainer.html(slotsHTML);
        
        const $firstAvailableSlot = $('.time-box:not(.booked):not(.past)').first();
        if ($firstAvailableSlot.length) {
            $firstAvailableSlot.addClass('selected');
            $('#selected_time_slot').val($firstAvailableSlot.data('time'));
            updateDateTimeSummary();
        }
    }
    
    // Time calculation helpers
    function timeToMinutes(timeStr) {
        const [hours, minutes] = timeStr.split(':').map(Number);
        return hours * 60 + minutes;
    }
    
    function minutesToTime(minutes) {
        const hours = Math.floor(minutes / 60);
        const mins = minutes % 60;
        return hours.toString().padStart(2, '0') + ':' + mins.toString().padStart(2, '0');
    }
    
    // Get localized time format settings (WP Settings -> General -> Time Format)
    function getTimeFormatting() {
        const ajaxData = window.wcrb_ajax || {};
        return {
            format: ajaxData.time_format || 'g:i a',
            am: ajaxData.am || 'am',
            pm: ajaxData.pm || 'pm',
            AM: ajaxData.AM || 'AM',
            PM: ajaxData.PM || 'PM'
        };
    }

    // Format an internal 24-hour HH:mm value using the site's time format (12h or 24h)
    function formatTimeForDisplay(timeStr) {
        const parts = timeStr.split(':');
        const hours24 = parseInt(parts[0], 10) || 0;
        const minutes = parseInt(parts[1], 10) || 0;

        const fmt = getTimeFormatting();
        const pad = (n) => String(n).padStart(2, '0');

        const tokens = {
            'g': (hours24 % 12) || 12,          // 12-hour without leading zero
            'G': hours24,                        // 24-hour without leading zero
            'h': pad((hours24 % 12) || 12),      // 12-hour with leading zero
            'H': pad(hours24),                   // 24-hour with leading zero
            'i': pad(minutes),                   // minutes with leading zero
            'a': hours24 >= 12 ? fmt.pm : fmt.am,
            'A': hours24 >= 12 ? fmt.PM : fmt.AM
        };

        let output = '';
        for (let i = 0; i < fmt.format.length; i++) {
            const ch = fmt.format[i];
            if (ch === '\\' && i + 1 < fmt.format.length) {
                output += fmt.format[i + 1];
                i++;
            } else if (Object.prototype.hasOwnProperty.call(tokens, ch)) {
                output += tokens[ch];
            } else {
                output += ch;
            }
        }
        return output;
    }
    
    function checkIfSlotBooked(date, startTime, endTime) {
        return false; // Placeholder for actual booking check
    }
    
    function isTimeSlotInPast(date, startTime) {
        const now = new Date();
        const slotDateTime = new Date(date + 'T' + startTime);
        return slotDateTime < now;
    }
    
    /**
     * Appointment option selection
     */
    $document.on('change', 'input[name="appointment_option"]', function() {
        const $this = $(this);
        $('.appointment-option-card').removeClass('selected');
        $this.closest('.appointment-option-card').addClass('selected');
        
        $('.appointment-option-terms').slideUp();
        $('.shipping-terms-agreement').slideUp();
        
        if ($this.val() === 'ship') {
            $('#appointment_option_ship').closest('.appointment-option-card')
                .find('.appointment-option-terms').slideDown();
            $('.shipping-terms-agreement').slideDown();
        }
        
        updateAppointmentSummary();
    });
    
    /**
     * Initialize appointment options
     */
    function initializeAppointmentOptions() {
        if ($('input[name="appointment_option"]:checked').length === 0) {
            $('input[name="appointment_option"]').first().prop('checked', true);
            $('.appointment-option-card').removeClass('selected');
            $('input[name="appointment_option"]:checked')
                .closest('.appointment-option-card')
                .addClass('selected');
        }
        
        $('input[name="appointment_option"]:checked').trigger('change');
    }
    
    /**
     * Update summary navigation
     */
    function updateSummaryNavigation() {
        let visibleSection = '';
        
        if ($('[data-section="services"]').is(':visible')) visibleSection = 'services';
        else if ($('[data-section="appointment_options"]').is(':visible')) visibleSection = 'appointment_options';
        else if ($('[data-section="datetime_selection"]').is(':visible')) visibleSection = 'datetime_selection';
        else if ($('[data-section="customer_details"]').is(':visible')) visibleSection = 'customer_details';
        else if ($('[data-section="confirmation"]').is(':visible')) visibleSection = 'confirmation';
        
        $('.bookingsummarynavigation').hide();
        
        switch(visibleSection) {
            case 'services': $('.services-navigation').show(); break;
            case 'appointment_options': $('.appointment-navigation').show(); break;
            case 'datetime_selection': $('.datetime-navigation').show(); break;
            case 'customer_details': $('.customerdetails-navigation').show(); break;
            case 'confirmation': $('.confirmation-navigation').show(); break;
        }
    }
    
    /**
     * Handle search input
     */
    function handleSearchInput() {
        const searchQuery = $(this).val().trim();
        const $clearBtn = $('.search-clear-btn');
        const $dropdown = $('#searchResultsDropdown');
        
        if (searchQuery.length > 0) {
            $clearBtn.show();
        } else {
            $clearBtn.hide();
            closeSearchDropdown();
            return;
        }
        
        if (searchQuery.length < 3) {
            closeSearchDropdown();
            $('.search-hint').show();
            return;
        }
        
        $('.search-hint').hide();
        performDeviceSearch(searchQuery);
    }

    function performDeviceSearch(searchQuery) {
        if (typeof wcrb_ajax === 'undefined') return;
        
        const $dropdown = $('#searchResultsDropdown');
        const $resultsList = $dropdown.find('.results-list');
        const $noResults = $dropdown.find('.no-results');
        const $loading = $dropdown.find('.loading-results');
        
        $dropdown.show();
        $loading.show();
        $resultsList.empty();
        $noResults.hide();
        
        $.ajax({
            url: wcrb_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'wcrb_search_devices',
                nonce: wcrb_ajax.search_nonce || wcrb_ajax.booking_nonce,
                query: searchQuery
            },
            success: function(response) {
                $loading.hide();
                
                if (response.success && response.data.results.length > 0) {
                    response.data.results.forEach(function(device) {
                        /*
                         * handleDeviceSelectionCustom() reads data-type-id and
                         * data-brand-id off the clicked card (it sends them to
                         * wcrb_get_device_fields). This markup used to put the
                         * device name into the type slot and drop the brand, so
                         * a searched device loaded with the wrong ids.
                         *
                         * The type/brand/model texts are repeated as data
                         * attributes so the name shown on the card never depends
                         * on how the labels inside it are arranged.
                         */
                        const deviceHtml = `
                            <div class="search-result-item" 
                                 data-device-id="${device.id}" 
                                 data-device-name="${device.name}" 
                                 data-device-brand="${device.brand || ''}"
                                 data-type-id="${device.type_id || ''}"
                                 data-brand-id="${device.brand_id || ''}"
                                 data-type="${device.type || ''}"
                                 data-brand="${device.brand || ''}"
                                 data-model="${device.model || ''}">
                                <div class="result-item-content">
                                    ${device.featured_image ? 
                                        `<div class="result-image"><img src="${device.featured_image}" alt="${device.name}"></div>` : 
                                        `<div class="result-icon">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect>
                                                <line x1="8" y1="21" x2="16" y2="21"></line>
                                                <line x1="12" y1="17" x2="12" y2="21"></line>
                                            </svg>
                                        </div>`
                                    }
                                    <div class="result-details">
                                        <div class="result-name">${device.name}</div>
                                        ${device.brand || device.type || device.model ? 
                                            `<div class="result-brand">
                                                ${device.type ? `${device.type}` : ''}
                                                ${device.type && (device.brand || device.model) ? ' | ' : ''}
                                                ${device.brand ? `${device.brand}` : ''}
                                                ${device.brand && device.model ? ' | ' : ''}
                                                ${device.model ? `${device.model}` : ''}
                                            </div>` 
                                            : ''
                                        }
                                    </div>
                                </div>
                                <svg class="result-select-arrow" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                                    <path fill-rule="evenodd" d="M16.28 11.47a.75.75 0 010 1.06l-7.5 7.5a.75.75 0 01-1.06-1.06L14.69 12 7.72 5.03a.75.75 0 011.06-1.06l7.5 7.5z" clip-rule="evenodd"/>
                                </svg>
                            </div>
                        `;
                        $resultsList.append(deviceHtml);
                    });
                    
                    $dropdown.find('.results-count').text(wcrb_i18n.results + ` (${response.data.count})`);
                } else {
                    $noResults.show();
                    $noResults.find('.search-query').text(searchQuery);
                }
            },
            error: function() {
                $loading.hide();
                $resultsList.html('<div class="error-message">' + wcrb_i18n.search_error + '</div>');
            }
        });
    }

    function clearSearch() {
        $('#deviceSearchInput').val('');
        $('.search-clear-btn').hide();
        closeSearchDropdown();
        $('.search-hint').show();
    }

    function closeSearchDropdown() {
        $('#searchResultsDropdown').hide();
    }

    /**
     * Load services for a specific device
     */
    function loadDeviceServices(deviceData) {
        if (typeof wcrb_ajax === 'undefined') return;
        
        const typeId = deviceData.typeId || wcrbBookingData.selectedType?.id || '';
        const brandId = deviceData.brandId || wcrbBookingData.selectedBrand?.id || '';
        const groupedServices = $('#wcrb_grouped_services').val();
        
        $.ajax({
            url: wcrb_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'wcrb_get_device_services',
                nonce: wcrb_ajax.booking_nonce,
                device_id: deviceData.id === 'other' ? 0 : deviceData.id,
                type_id: typeId,
                brand_id: brandId,
                grouped_services: groupedServices,
                device_unique_id: deviceData.uniqueId
            },
            beforeSend: function() {
                const servicesContainer = `
                    <div class="device-services-container" data-device-row-id="${deviceData.uniqueId}" style="display: none;">
                        <div class="device-services-header">
                            <button type="button" class="device-services-toggle">
                                <h4>${wcrb_i18n.services_for} ${deviceData.name}</h4>
                            </button>
                        </div>
                        <div class="device-services-content">
                            <div class="loading-spinner">${wcrb_i18n.loading_resources}</div>
                        </div>
                    </div>
                `;
                
                $('.servicesbox.servicesholder').append(servicesContainer);
            },
            success: function(response) {
                if (response.success) {
                    const $servicesContainer = $(`.device-services-container[data-device-row-id="${deviceData.uniqueId}"] .device-services-content`);
                    $servicesContainer.html(response.data.html);
                    
                    initializeServiceCheckboxes();
                    initializeCarousel();
                    
                    if (isWarrantyBooking() && !isDirectServiceMode()) {
                        setTimeout(() => {
                            autoFillWarrantyService();
                            updateServiceSummary();
                        }, 100);
                    }
                    
                    updateServiceSummary();
                    updateSummaryNavigation();
                }
            }
        });
    }

    // Carousel functions
    function updateCarouselVisibility() {
        const $containers = $('.device-services-container');
        const currentIndex = getCurrentCarouselIndex();
        const totalItems = $containers.length;
        
        if (totalItems === 0) return;
        
        let indexToShow = currentIndex;
        if (indexToShow < 0 || indexToShow >= totalItems) {
            indexToShow = 0;
        }
        
        $containers.hide();
        $containers.eq(indexToShow).show();
        updateCarouselCounter();
    }

    function getCurrentCarouselIndex() {
        const $containers = $('.device-services-container');
        if ($containers.length === 0) return 0;
        
        let currentIndex = 0;
        $containers.each(function(index) {
            if ($(this).css('display') !== 'none' && $(this).is(':visible')) {
                currentIndex = index;
                return false;
            }
        });
        
        return currentIndex;
    }

    function updateCarouselCounter() {
        const $containers = $('.device-services-container');
        const currentIndex = getCurrentCarouselIndex();
        const totalItems = $containers.length;
        
        if (totalItems > 0) {
            if ($('.carousel-counter').length === 0 && totalItems > 1) {
                createServiceCarouselNavigation();
            }
            
            if ($('.carousel-counter').length) {
                $('.carousel-counter').text(`${currentIndex + 1} / ${totalItems}`);
            }
        }
    }

    function createServiceCarouselNavigation() {
        const $servicesHolder = $('.servicesbox.servicesholder');
        const deviceCount = $('.device-services-container').length;
        
        if (deviceCount > 1) {
            if ($('.service-carousel-nav').length === 0) {
                const carouselNav = `
                    <div class="service-carousel-nav">
                        <button type="button" class="service-carousel-prev" aria-label="${wcrb_i18n.previous_device}">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" width="20" height="20">
                                <path fill-rule="evenodd" d="M7.72 12.53a.75.75 0 010-1.06l7.5-7.5a.75.75 0 111.06 1.06L9.31 12l6.97 6.97a.75.75 0 11-1.06 1.06l-7.5-7.5z" clip-rule="evenodd"/>
                            </svg>
                            ${wcrb_i18n.previous}
                        </button>
                        <span class="carousel-counter">1 / ${deviceCount}</span>
                        <button type="button" class="service-carousel-next" aria-label="${wcrb_i18n.next_device}">
                            ${wcrb_i18n.next}
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" width="20" height="20">
                                <path fill-rule="evenodd" d="M16.28 11.47a.75.75 0 010 1.06l-7.5 7.5a.75.75 0 01-1.06-1.06L14.69 12 7.72 5.03a.75.75 0 011.06-1.06l7.5 7.5z" clip-rule="evenodd"/>
                            </svg>
                        </button>
                    </div>
                `;
                
                $servicesHolder.prepend(carouselNav);
            } else {
                updateCarouselCounter();
            }
        } else if (deviceCount <= 1 && $('.service-carousel-nav').length) {
            $('.service-carousel-nav').remove();
        }
    }

    /**
     * Initialize service checkboxes
     */
    function initializeServiceCheckboxes() {
        $document.off('change', '.service-checkbox').on('change', '.service-checkbox', function() {
            const $checkbox = $(this);
            const $card = $checkbox.closest('.service-card');
            
            if ($card.length) {
                $card.toggleClass('service-selected', $checkbox.is(':checked'));
            }
            
            updateServiceSummary();
            updateSummaryNavigation();
        });
        
        $('.service-checkbox:checked').each(function() {
            $(this).closest('.service-card').addClass('service-selected');
        });
        
        $document.off('change', '.service-checkbox[value="other_service"]').on('change', '.service-checkbox[value="other_service"]', function() {
            const $checkbox = $(this);
            let $textInput = $checkbox.closest('.other-service-content').find('.other-service-description');
            
            if (!$textInput.length) {
                $textInput = $checkbox.closest('.other-service-card-ungrouped').find('.other-service-description');
            }
            
            if (!$textInput.length) {
                $textInput = $checkbox.closest('.service-group-content').find('.other-service-description');
            }
            
            if ($textInput.length) {
                $textInput.prop('disabled', !$checkbox.is(':checked'));
                updateServiceSummary();
            }
        });
    }

    /**
     * Setup all event listeners
     */
    function setupEventListeners() {
        $document.on('keyup', '#deviceSearchInput', handleSearchInput);
        $document.on('click', '.search-result-item', handleDeviceSelectionCustom);
        $document.on('click', '.search-clear-btn', clearSearch);
        $document.on('click', '.close-dropdown', closeSearchDropdown);
        $document.on('click', function(e) {
            if (!$(e.target).closest('.search-box').length) {
                closeSearchDropdown();
            }
        });

        // Service accordion
        $document.on('click', '.service-group-header', handleServiceGroupClick);
        
        // Type selection: only cards that have type ID but NO brand ID
        $document.on('click', '.category-card[wcrb_device_type_id]:not([wcrb_device_brand_id])', handleTypeSelection);

        // Back button – return to parent brand list
        $document.on('click', '.wcrb-back-brand', function(e) {
            e.preventDefault();
            var typeId = $(this).attr('wcrb_device_type_id');
            if (typeId) {
                loadBrandsByType(typeId, 0); // parent_id = 0 → top‑level brands
            }
        });
        
        // Brand selection: any card that has a brand ID (includes brand cards, "View all", "Other")
        $document.on('click', '.category-card[wcrb_device_brand_id]', handleBrandSelection);

        // Sub-brand filter chips on the devices screen ("All" is the default).
        $document.on('click', '.wcrb-filter-chip', function(e) {
            e.preventDefault();
            const $chip = $(this);
            if ($chip.hasClass('is-active')) return;

            $('.wcrb-filter-chip').removeClass('is-active');
            $chip.addClass('is-active');

            const typeId = wcrbBookingData.selectedType ? wcrbBookingData.selectedType.id : '';
            loadDevicesByTypeAndBrand($chip.data('brand-id'), typeId);
        });
        
        // Device selection
        $document.on('click', '.device-card', handleDeviceSelectionCustom);
        
        // Remove device
        $document.on('click', '.remove-device-btn', handleRemoveDevice);
        
        // Update the wcrbmovetoservices click handler
$document.off('click', '.wcrbmovetoservices').on('click', '.wcrbmovetoservices', function(e) {
    e.preventDefault();
    
    // Validate custom device names first
    if (!validateCustomDeviceNames()) {
        alert('Please enter the name of all custom devices or remove them.');
        return;
    }
    
    // Update the headings for custom device service containers
    $('.device-fields-row').each(function() {
        const $deviceIdHidden = $(this).find('input[name="book_deivce_id[]"]');
        const $deviceNameInput = $(this).find('input[name="book_deivce_name_other[]"]');
        const $serialInput = $(this).find('input[name="book_device_serial_num[]"]');
        const deviceRowId = $(this).data('device-row-id');
        
        // Check if this is a custom device (empty device ID)
        if ($deviceIdHidden.length && $deviceIdHidden.val() === '' && $deviceNameInput.length) {
            const deviceName = $deviceNameInput.val().trim();
            const serialNumber = $serialInput.length ? $serialInput.val().trim() : '';
            
            if (deviceName !== '') {
                // Find the corresponding service container
                const $serviceContainer = $(`.device-services-container[data-device-row-id="${deviceRowId}"]`);
                
                if ($serviceContainer.length) {
                    // Create the new heading text
                    let headingText = 'Services for ' + deviceName;
                    if (serialNumber) {
                        headingText += ' (S/N: ' + serialNumber + ')';
                    }
                    
                    // Update the h4 inside the device-services-header
                    $serviceContainer.find('.device-services-header h4').text(headingText);
                }
            }
        }
    });
    
    if (isWarrantyBooking() && !isDirectServiceMode()) {
        autoFillWarrantyService();
        updateServiceSummary();
        
        $('[data-section="selected_devices"]').hide();
        $('.rb-search-container').hide();
        $('.popular-devices').hide();
        $('[data-section="services"]').hide();
        $('[data-section="appointment_options"]').show();
        
        $('#bookingSummary').show();
        $('.rb-booking-main-content-wrapper').addClass('bookingsummaryincluded');
        updateProgressBar('details');
        updateSummaryNavigation();
        return;
    }
    
    $('[data-section="selected_devices"]').hide();
    $('.rb-search-container').hide();
    $('.popular-devices').hide();
    $('[data-section="services"]').show();
    scrolltothewrapper();
    $('#bookingSummary').show();
    $('.rb-booking-main-content-wrapper').addClass('bookingsummaryincluded');
    updateProgressBar('services');
    
    setTimeout(function() {
        updateServiceSummary();
        updateProceedButtonText();
        updateSummaryNavigation();
    }, 300);
});

        // Service carousel
        $document.on('click', '.service-carousel-prev', handleServiceCarouselPrev);
        $document.on('click', '.service-carousel-next', handleServiceCarouselNext);
        
        // Appointment event listeners
        setupAppointmentEventListeners();
        
        // Initialize components
        initializeDateTimeSelection();
        initializeAppointmentOptions();
        updateProceedButtonText();
        
        setTimeout(updateSummaryNavigation, 100);
    }

    // Add this function to validate custom device names
    function validateCustomDeviceNames() {
        let allValid = true;
        let missingNames = [];
        
        // Check each custom device row (where book_deivce_id[] is empty)
        $('.device-fields-row').each(function() {
            const $deviceIdHidden = $(this).find('input[name="book_deivce_id[]"]');
            const $deviceNameInput = $(this).find('input[name="book_deivce_name_other[]"]');
            
            // Check if this is a custom device (empty device ID) and has a name input
            if ($deviceIdHidden.length && $deviceIdHidden.val() === '' && $deviceNameInput.length) {
                const deviceName = $deviceNameInput.val().trim();
                if (deviceName === '') {
                    allValid = false;
                    $deviceNameInput.css('border', '1px solid red');
                } else {
                    $deviceNameInput.css('border', '');
                }
            }
        });
        
        return allValid;
    }
    
    function setupAppointmentEventListeners() {
        $document.on('click', '.appointment-option-card', function(e) {
            if ($(e.target).is('input') || $(e.target).is('textarea')) return;
            
            const $card = $(this);
            const $radio = $card.find('input[type="radio"]');
            
            $('.appointment-option-card').removeClass('selected');
            $card.addClass('selected');
            $radio.prop('checked', true).trigger('change');
            
            updateAppointmentSummary();
            updateSummaryNavigation();
        });
    }

    /**
     * Initialize date and time selection
     */
    function initializeDateTimeSelection() {
        // Date slider navigation
        $document.on('click', '.prev-date-btn:not(.disabled)', function() {
            const $slider = $('.date-slider');
            if ($slider.length) {
                const slideWidth = $('.date-slide').outerWidth() || 60;
                const scrollAmount = slideWidth * 4;
                const currentScroll = $slider.scrollLeft();
                
                $slider.animate({ 
                    scrollLeft: Math.max(0, currentScroll - scrollAmount) 
                }, 300, function() {
                    updateSliderButtons($slider, 'date');
                });
            }
        });
        
        $document.on('click', '.next-date-btn:not(.disabled)', function() {
            const $slider = $('.date-slider');
            if ($slider.length) {
                const slideWidth = $('.date-slide').outerWidth() || 60;
                const scrollAmount = slideWidth * 4;
                const currentScroll = $slider.scrollLeft();
                const maxScroll = $slider[0].scrollWidth - $slider.width();
                
                $slider.animate({ 
                    scrollLeft: Math.min(maxScroll, currentScroll + scrollAmount) 
                }, 300, function() {
                    updateSliderButtons($slider, 'date');
                });
            }
        });
        
        // Time selection navigation
        $document.on('click', '.prev-time-btn:not(.disabled)', function() {
            const $slider = $('.time-slots');
            if ($slider.length) {
                const timeBoxWidth = $('.time-box').outerWidth() || 150;
                const scrollAmount = timeBoxWidth * 2;
                const currentScroll = $slider.scrollLeft();
                
                $slider.animate({ 
                    scrollLeft: Math.max(0, currentScroll - scrollAmount) 
                }, 300, function() {
                    updateSliderButtons($slider, 'time');
                });
            }
        });
        
        $document.on('click', '.next-time-btn:not(.disabled)', function() {
            const $slider = $('.time-slots');
            if ($slider.length) {
                const timeBoxWidth = $('.time-box').outerWidth() || 150;
                const scrollAmount = timeBoxWidth * 2;
                const currentScroll = $slider.scrollLeft();
                const maxScroll = $slider[0].scrollWidth - $slider.width();
                
                $slider.animate({ 
                    scrollLeft: Math.min(maxScroll, currentScroll + scrollAmount) 
                }, 300, function() {
                    updateSliderButtons($slider, 'time');
                });
            }
        });
        
        $document.on('showDateTimeSection', function() {
            setTimeout(initSliderButtons, 100);
        });
    }

    function initSliderButtons() {
        const $dateSlider = $('.date-slider');
        const $timeSlider = $('.time-slots');
        
        $('.prev-date-btn, .next-date-btn, .prev-time-btn, .next-time-btn')
            .prop('disabled', false)
            .removeClass('disabled');
        
        if ($dateSlider.length && $dateSlider.is(':visible')) {
            setTimeout(function() {
                $dateSlider.scrollLeft(0);
                updateSliderButtons($dateSlider, 'date');
            }, 50);
        }
        
        if ($timeSlider.length && $timeSlider.is(':visible')) {
            setTimeout(function() {
                $timeSlider.scrollLeft(0);
                updateSliderButtons($timeSlider, 'time');
            }, 50);
        }
    }

    function toggleDeviceServices(e) {
        e.preventDefault();
        const $container = $(this).closest('.device-services-container');
        $container.find('.device-services-content').slideToggle();
        $(this).find('svg').toggleClass('rotate-180');
    }

    function handleServiceCarouselPrev(e) {
        e.preventDefault();
        navigateServiceCarousel(-1);
    }

    function handleServiceCarouselNext(e) {
        e.preventDefault();
        navigateServiceCarousel(1);
    }

    function navigateServiceCarousel(direction) {
        const $containers = $('.device-services-container');
        const totalItems = $containers.length;
        
        if (totalItems <= 1) return;
        
        let currentIndex = getCurrentCarouselIndex();
        let nextIndex = (currentIndex + direction) % totalItems;
        
        if (nextIndex < 0) {
            nextIndex = totalItems - 1;
        }
        
        $containers.hide();
        $containers.eq(nextIndex).show();
        updateCarouselCounter();
    }

    function initializeCarousel() {
        const $containers = $('.device-services-container');
        const totalItems = $containers.length;
        
        if (totalItems === 0) return;
        
        $containers.each(function() {
            const $container = $(this);
            const displayStyle = $container.attr('style');
            if (!displayStyle || displayStyle === '') {
                $container.hide();
            }
        });
        
        const visibleCount = $containers.filter(':visible').length;
        if (visibleCount === 0) {
            $containers.first().show();
        }
        
        createServiceCarouselNavigation();
        updateCarouselCounter();
    }

    function handleServiceGroupClick(e) {
        e.preventDefault();
        const $header = $(this);
        const $card = $header.closest('.service-group-card');
        const $content = $card.find('.service-group-content');
        
        $card.toggleClass('active');
        if ($card.hasClass('active')) {
            $content.slideDown();
        } else {
            $content.slideUp();
        }
    }
    
    function initializeServiceAccordions() {
        $('.service-group-card').each(function() {
            const $card = $(this);
            const $content = $card.find('.service-group-content');
            
            if ($card.hasClass('active')) {
                $content.show();
            } else {
                $content.hide();
            }
        });
        
        $document.off('click', '.service-group-header').on('click', '.service-group-header', handleServiceGroupClick);
    }
    
    function handleTypeSelection(e) {
        e.preventDefault();
        
        const $this = $(this);
        const typeId = $this.attr('wcrb_device_type_id');
        const typeName = $this.find('.category-name').text().trim();
       
        $('.type-category-card.selected').removeClass('selected');
        $this.addClass('selected');
        
        wcrbBookingData.selectedType = {
            id: typeId,
            name: typeName
        };

        // "Other <type>" → straight to the device information form, the same way
        // "Other <brand>" and "Other <device>" do, instead of listing brands.
        if (typeId === 'type_other') {
            updateBookingSummary();
            loadDeviceFieldsForOther('', 'type_other', {
                id: 'other',
                name: 'Custom Device',
                brand: '',
                type: typeName,
                uniqueId: 'device_' + Date.now(),
                typeId: 'type_other',
                brandId: ''
            });
            return;
        }
        
        updateBookingSummary();
        loadBrandsByType(typeId);
        
        $('.sectiontypes[data-section="types"]').hide();
        $('.sectiontypes[data-section="brands"]').removeClass('hidden').show();
        updateProgressBar('devices');
    }
    
    function handleBrandSelection(e) {
        e.preventDefault();

        const $this = $(this);
        const brandId = $this.attr('wcrb_device_brand_id');
        const typeId  = $this.attr('wcrb_device_type_id');
        const hasChildren = $this.attr('data-has-children');
        const brandName = $this.find('.category-name').text().trim();

        // 1. Handle "Back" button
        if ($this.hasClass('wcrb-back-brand')) {
            loadBrandsByType(typeId, 0); // reload parent level
            return;
        }

        wcrbBookingData.selectedBrand = { id: brandId, name: brandName };
        updateBookingSummary();

        // 2. "Other" brand (or type) → ask for a custom device straight away
        if (brandId === 'brand_other' || brandId === 'type_other') {
            const deviceData = {
                id: 'other',
                name: 'Custom Device',
                brand: brandName,
                type: wcrbBookingData.selectedType ? wcrbBookingData.selectedType.name : '',
                uniqueId: 'device_' + Date.now(),
                typeId: typeId,
                brandId: brandId
            };
            loadDeviceFieldsForOther(brandId, typeId, deviceData);
            return;
        }

        // 3. Load every device for this brand in one go - including the ones
        //    filed under its sub-brands - and offer the sub-brands as an
        //    optional filter on the devices screen ("All" is the default).
        openDevicesForBrand(typeId, brandId, brandName, hasChildren === 'yes');
    }

    /**
     * Show the devices screen for a chosen type + (parent) brand.
     * Sub-brands, when any, are offered as a filter strip above the grid.
     */
    function openDevicesForBrand(typeId, brandId, brandName, mayHaveSubBrands) {
        resetDeviceFilters();

        const $devicesSection = $('.devices-section[data-section="devices"]');

        // Drop any grid from the previous brand straight away, so nothing stale
        // is on screen while the new devices load.
        $devicesSection.find('.devicesrows').html('<div class="loading-spinner"></div>');

        $('.sectiontypes[data-section="types"]').hide();
        $('.sectiontypes[data-section="brands"]').hide();
        $devicesSection.show();
        $('.popular-devices').hide();
        updateProgressBar('devices');

        // Sub-brands load first: the chips are written into .devicesrows, which
        // the device grid then replaces in one go - so neither request can
        // clobber the other's output. A token keeps rapid brand clicks apart.
        const token = ++wcrbBookingData.deviceGridToken;
        const loadGrid = function(items) {
            if (token !== wcrbBookingData.deviceGridToken) return;
            loadDevicesByTypeAndBrand(brandId, typeId, items);
        };

        if (mayHaveSubBrands) {
            loadSubBrandFilters(typeId, brandId, token, loadGrid);
        } else {
            loadGrid([]);
        }
    }

    /**
     * Load the sub-brand chips for a brand. "All" stays selected; picking a
     * sub-brand re-filters the device grid without leaving the step.
     */
    function loadSubBrandFilters(typeId, brandId, token, done) {
        $.ajax({
            url: wcrb_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'wcrb_filter_brands_by_type',
                nonce: wcrb_ajax.booking_nonce,
                device_type_id: typeId,
                parent_id: brandId,
                filter_only: 1
            },
            success: function(response) {
                if (token !== wcrbBookingData.deviceGridToken) return;
                const items = (response && response.success && response.data && response.data.items) ? response.data.items : [];
                renderDeviceFilters(items, brandId);
                if (typeof done === 'function') done(items);
            },
            error: function() {
                if (token !== wcrbBookingData.deviceGridToken) return;
                if (typeof done === 'function') done([]);
            }
        });
    }

    function renderDeviceFilters(items, brandId) {
        if (!items || !items.length) return;

        const $devicesSection = $('.devices-section[data-section="devices"]');
        const $target = $devicesSection.find('.devicesrows').first();
        if (!$target.length) return;

        wcrbBookingData.deviceSubBrands = items;
        $target.prepend(buildDeviceFiltersHtml(items, String(brandId)));
    }

    /**
     * Build the sub-brand filter strip. The first chip ("All models") stands
     * for the brand itself; whichever chip matches activeId is highlighted.
     */
    function buildDeviceFiltersHtml(items, activeId) {
        if (!items || !items.length) return '';

        const isActive = function(id) {
            return String(id) === String(activeId) ? ' is-active' : '';
        };

        const html = ['<div class="wcrb-filter-row" role="group" aria-label="' + escapeHtml(wcrb_i18n.filter_by_model) + '">'];
        html.push('<button type="button" class="wcrb-filter-chip' + isActive(wcrbBookingData.selectedBrand ? wcrbBookingData.selectedBrand.id : '') + '" data-brand-id="' + escapeHtml(wcrbBookingData.selectedBrand ? wcrbBookingData.selectedBrand.id : '') + '">' + escapeHtml(wcrb_i18n.all_models) + '</button>');
        items.forEach(function(item) {
            html.push('<button type="button" class="wcrb-filter-chip' + isActive(item.id) + '" data-brand-id="' + escapeHtml(item.id) + '">' + escapeHtml(item.name) + '</button>');
        });
        html.push('</div>');

        return html.join('');
    }

    function resetDeviceFilters() {
        $('.wcrb-filter-row').remove();
        wcrbBookingData.deviceSubBrands = [];
    }

    function escapeHtml(value) {
        return $('<div>').text(value == null ? '' : value).html();
    }
    
    function loadDeviceFieldsForOther(brandId, typeId, deviceData) {
        if (typeof wcrb_ajax === 'undefined') return;
        
        $.ajax({
            url: wcrb_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'wcrb_get_device_fields',
                nonce: wcrb_ajax.booking_nonce,
                device_id: 'other',
                type_id: typeId,
                brand_id: brandId,
                is_other: true
            },
            beforeSend: function() {
                $('[data-section="types"], [data-section="brands"], [data-section="devices"]').hide();
                $('.popular-devices').hide();
                $('[data-section="selected_devices"]').show();
                scrolltothewrapper();
            },
            success: function(response) {
                if (response.success) {
                    const html = response.data.html;
                    const uniqueIdMatch = html.match(/name="device_unique_ids\[\]" value="([^"]+)"/);
                    deviceData.uniqueId = uniqueIdMatch ? uniqueIdMatch[1] : deviceData.uniqueId;
                    deviceData.fields = html;
                    
                    wcrbBookingData.selectedDevices.push(deviceData);
                    updateBookingSummary();
                    $('#selecteddevices').append(html);
                    loadDeviceServices(deviceData);
                    updateProgressBar('services');
                }
            }
        });
    }

    function handleDeviceSelectionCustom() {
        const $this = $(this);
        const deviceId = $this.attr('data-device-id');
        const typeId = $this.attr('data-type-id');
        const brandId = $this.attr('data-brand-id');
        const isOtherDevice = (deviceId === 'other');

        // Cards carry the values they were built from (search results) and fall
        // back to their own text (device/brand/type cards).
        const attr = name => String($this.attr('data-' + name) || '').trim();

        const deviceName = attr('device-name') ||
                        $this.find('.device-model').text().trim() || 
                        $this.find('.result-name').text().trim() || 
                        'Unknown Device';
        const deviceBrand = attr('device-brand') ||
                        attr('brand') ||
                        $this.find('.device-brand').text().trim() || 
                        $this.find('.result-brand').text().trim() ||
                        '';
        const deviceType = attr('type') ||
                        $this.find('.result-type').text().trim() || 
                        wcrbBookingData.selectedType?.name || 
                        '';
        
        // Check if device is already added
        let isAlreadySelected = false;
        $('#selecteddevices .device-name-input').each(function() {
            if ($(this).val() === deviceName) {
                isAlreadySelected = true;
            }
        });
        
        if (isAlreadySelected) {
            $('[data-section="types"], [data-section="brands"], [data-section="devices"]').hide();
            $('[data-section="selected_devices"]').show();
            scrolltothewrapper();
            return;
        }
        
        $.ajax({
            url: wcrb_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'wcrb_get_device_fields',
                nonce: wcrb_ajax.booking_nonce,
                device_id: deviceId,
                type_id: typeId,
                brand_id: brandId,
                is_other: isOtherDevice
            },
            beforeSend: function() {
                $('[data-section="types"], [data-section="brands"], [data-section="devices"]').hide();
                $('#searchResultsDropdown').hide();
                $('.popular-devices').hide();
                $('[data-section="selected_devices"]').show();
                scrolltothewrapper();
            },
            success: function(response) {
                if (response.success) {
                    const html = response.data.html;
                    const uniqueIdMatch = html.match(/name="device_unique_ids\[\]" value="([^"]+)"/);
                    const uniqueId = uniqueIdMatch ? uniqueIdMatch[1] : 'device_' + Date.now();
                    
                    let actualTypeName = deviceType || wcrbBookingData.selectedType?.name || '';
                    let actualBrandName = deviceBrand || wcrbBookingData.selectedBrand?.name || '';
                    
                    // Get actual names if IDs are available
                    if (typeId && !actualTypeName) {
                        const $typeCard = $(`.type-category-card[wcrb_device_type_id="${typeId}"]`);
                        if ($typeCard.length) {
                            actualTypeName = $typeCard.find('.category-name').text().trim();
                        }
                    }
                    
                    if (brandId && !actualBrandName) {
                        const $brandCard = $(`.brand-category-card[wcrb_device_brand_id="${brandId}"]`);
                        if ($brandCard.length) {
                            actualBrandName = $brandCard.find('.category-name').text().trim();
                        }
                    }
                    
                    const deviceData = {
                        id: isOtherDevice ? 'other' : deviceId,
                        name: deviceName,
                        brand: actualBrandName,
                        type: actualTypeName,
                        fields: html,
                        uniqueId: uniqueId,
                        typeId: typeId,
                        brandId: brandId
                    };
                    
                    wcrbBookingData.selectedDevices.push(deviceData);
                    updateBookingSummary();
                    $('#selecteddevices').append(html);
                    loadDeviceServices(deviceData);
                    updateProgressBar('services');
                    
                    setTimeout(updateServiceSummary, 500);
                    updateSummaryNavigation();
                }
            }
        });
    }
   
    function handleRemoveDevice() {
        const rowId = $(this).data('device-row-id');
        
        $(`.device-fields-row[data-device-row-id="${rowId}"]`).remove();
        $(`.device-services-container[data-device-row-id="${rowId}"]`).remove();
        
        const deviceCount = $('.device-services-container').length;
        
        if (deviceCount === 0) {
            $('.service-carousel-nav').remove();
        } else if (deviceCount === 1) {
            $('.service-carousel-nav').remove();
            $('.device-services-container').show();
        } else {
            updateCarouselVisibility();
            updateCarouselCounter();
        }
        
        wcrbBookingData.selectedDevices = wcrbBookingData.selectedDevices.filter(device => {
            return device.uniqueId !== rowId;
        });
        
        updateBookingSummary();
        updateServiceSummary();
        
        if (wcrbBookingData.selectedDevices.length === 0) {
            $('.selected-devices-section').hide();
            $('.devices-section').show();
            wcrbBookingData.currentStep = 'device';
            updateProgressBar('devices');
        }
    }
    
    function loadBrandsByType(typeId, parentId = 0, parentName = '') {
        if (typeof wcrb_ajax === 'undefined') return;
        
        $.ajax({
            url: wcrb_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'wcrb_filter_brands_by_type',
                nonce: wcrb_ajax.booking_nonce,
                device_type_id: typeId,
                parent_id: parentId,
                parent_name: parentName
            },
            beforeSend: function() {
                $('.sectiontypes[data-section="brands"] .categories-grid').html('<div class="loading-spinner"></div>');
            },
            success: function(response) {
                if (response.success) {
                    // Top-level type with no brands -> skip brands and load devices by type only
                    if (parentId == 0 && response.data.has_brands === false) {
                        $('.sectiontypes[data-section="brands"]').hide();
                        loadDevicesByTypeAndBrand('', typeId);
                        return;
                    }

                    $('.sectiontypes[data-section="brands"] .categories-grid').remove();
                    $('.sectiontypes[data-section="brands"] .section-header').after(response.data.html);
                    // Re-bind click events for the new cards
                    // The existing event listeners using delegation should work.
                    select_default_brand_type_device();
                    scrolltothewrapper();
                }
            }
        });
    }
    
    /**
     * Load the device grid. When $filters is passed (the sub-brand chips'
     * state), it is re-inserted with the grid so they always travel together.
     */
    function loadDevicesByTypeAndBrand(brandId, typeId, filters) {
        $('.popular-devices').hide();

        if (!typeId && !brandId) return;
        if (typeof wcrb_ajax === 'undefined') return;

        // Only the latest device request may write into the grid, so a slow
        // response from a previous brand can't wipe the current one.
        const token = ++wcrbBookingData.deviceGridToken;

        // Remember the chips so re-renders (e.g. a sub-brand click) keep them,
        // with whichever chip is currently selected.
        const subBrands = (typeof filters !== 'undefined') ? filters : (wcrbBookingData.deviceSubBrands || []);
        if (typeof filters !== 'undefined') {
            wcrbBookingData.deviceSubBrands = subBrands;
        }
        const activeId = String(brandId);
        const filtersHtml = buildDeviceFiltersHtml(subBrands, activeId);
        
        $.ajax({
            url: wcrb_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'wcrb_get_devices_by_filters',
                nonce: wcrb_ajax.booking_nonce,
                type_id: typeId,
                brand_id: brandId
            },
            beforeSend: function() {
                $('.devices-section[data-section="devices"]').show();
                $('.devices-section[data-section="devices"] .devicesrows').html('<div class="loading-spinner"></div>');
            },
            success: function(response) {
                if (token !== wcrbBookingData.deviceGridToken) return;
                if (response.success) {
                    if (response.data.is_other) {
                        handleDeviceSelectionResponse(response.data.html, true);
                    } else {
                        $('.devices-section[data-section="devices"] .devicesrows').html(filtersHtml + response.data.html);

                        select_default_brand_type_device();
                    }
                    scrolltothewrapper();
                }
            }
        });
    }
    
    function handleDeviceSelectionResponse(html, isOther = false, deviceName = '') {
        const uniqueIdMatch = html.match(/name="device_unique_ids\[\]" value="([^"]+)"/);
        const uniqueId = uniqueIdMatch ? uniqueIdMatch[1] : 'device_' + Date.now();
        
        const deviceData = {
            id: isOther ? 'other' : wcrbBookingData.selectedDevices.length + 1,
            name: deviceName || (isOther ? 'Custom Device' : 'Unknown Device'),
            brand: wcrbBookingData.selectedBrand ? wcrbBookingData.selectedBrand.name : '',
            type: wcrbBookingData.selectedType ? wcrbBookingData.selectedType.name : '',
            fields: html,
            uniqueId: uniqueId,
            services: []
        };
        
        wcrbBookingData.selectedDevices.push(deviceData);
        updateBookingSummary();
        $('[data-section="selected_devices"]').show();
        scrolltothewrapper();
        $('.popular-devices').hide();
        $('[data-section="types"], [data-section="brands"], [data-section="devices"]').hide();
        $('#searchResultsDropdown').hide();
        $('[data-section="selected_devices"] #selecteddevices').append(html);
        loadDeviceServices(deviceData);
        updateProgressBar('services');
    }
    
    function updateProgressBar(section) {
        $('.rb-step').removeClass('step-active');
        
        if (isWarrantyBooking() && !isDirectServiceMode() && section === 'services') {
            section = 'details';
        }
        
        switch(section) {
            case 'types':
            case 'brands':
            case 'devices':
                $('.stepselectdevice').addClass('step-active');
                break;
            case 'services':
                $('.stepselectservice').addClass('step-active');
                break;
            case 'details':
                $('.stepscheduleanddetails').addClass('step-active');
                break;
            case 'confirmation':
                $('.stepconfirmation').addClass('step-active');
                break;
        }
    }

    // Get current separator settings from hidden inputs
    function getSeparatorSettings() {
        return {
            thousand: $('#wc_cr_thousand_separator').val() || ',',
            decimal: $('#wc_cr_decimal_separator').val() || '.',
            decimals: parseInt($('#wc_cr_number_of_decimals').val()) || 2
        };
    }

    // Convert a formatted price string (e.g., "65.465,55") to a float (65465.55)
    function parsePrice(priceStr) {
        if (!priceStr) return 0;
        const { thousand, decimal } = getSeparatorSettings();
        let cleaned = priceStr.trim();
        
        // Remove thousand separators (they are not needed for parsing)
        if (thousand !== decimal) {
            const thousandRegex = new RegExp('\\' + thousand, 'g');
            cleaned = cleaned.replace(thousandRegex, '');
        }
        
        // Replace decimal separator with dot for parseFloat
        if (decimal !== '.') {
            cleaned = cleaned.replace(decimal, '.');
        }
        
        // Extract the first number (in case there is trailing text like currency symbol)
        const match = cleaned.match(/(\d+(?:\.\d+)?)/);
        if (!match) return 0;
        
        const num = parseFloat(match[0]);
        return isNaN(num) ? 0 : num;
    }

    function updateServiceSummary() {
        const $summaryItems = $('.summary-items');
        const $summaryEmpty = $('.summary-empty');
        const $totalAmount = $('.total-amount');
        
        $summaryItems.empty();
        
        let totalAmount = 0;
        let hasServices = false;
        // Selections without a usable price (not priced, or the price is hidden).
        let unpricedCount = 0;

        // Returns the price of a selected service card, or null when it has none
        // (the card omits .service-price when the service is unpriced).
        function readServicePrice($serviceCard) {
            const priceText = $serviceCard.find('.service-price').first().text().trim();
            if (!priceText) return null;
            const price = parsePrice(priceText);
            return (isFinite(price) && price > 0) ? price : null;
        }

        // Process device services
        $('.device-services-container').each(function() {
            const $container = $(this);
            const deviceRowId = $container.data('device-row-id');
            let deviceName = $container.find('.device-services-header h4').text().replace(wcrb_i18n.services_for + ' ', '');
            const selectedServices = $container.find('.service-checkbox:checked');
            
            // Check custom device name
            let isCustomDevice = false;
            let customSerial = '';
            $(`.device-fields-row[data-device-row-id="${deviceRowId}"]`).each(function() {
                const $deviceIdHidden = $(this).find('input[name="book_deivce_id[]"]');
                const $deviceNameInput = $(this).find('input[name="book_deivce_name_other[]"]');
                const $serialInput = $(this).find('input[name="book_device_serial_num[]"]');
                if ($deviceIdHidden.length && $deviceIdHidden.val() === '' && $deviceNameInput.length) {
                    isCustomDevice = true;
                    const enteredName = $deviceNameInput.val().trim();
                    if (enteredName) deviceName = enteredName;
                    customSerial = $serialInput.length ? $serialInput.val().trim() : '';
                }
            });
            
            if (selectedServices.length > 0) {
                hasServices = true;
                const $deviceGroup = $('<div class="device-summary-group"></div>');
                let headingText = deviceName;
                if (isCustomDevice && customSerial) headingText += ' (S/N: ' + customSerial + ')';
                $deviceGroup.append($('<h4 class="device-group-heading"></h4>').text(headingText));
                const $serviceList = $('<ul class="service-summary-list"></ul>');
                
                selectedServices.each(function() {
                    const $checkbox = $(this);
                    const serviceId = $checkbox.val();
                    let $serviceCard = $checkbox.closest('.service-card, .other-service-card-ungrouped');
                    if (!$serviceCard.length) $serviceCard = $checkbox.closest('.other-service-content').closest('.service-group-card');
                    
                    if (serviceId === 'other_service') {
                        let $textInput = $serviceCard.find('.other-service-description');
                        if (!$textInput.length) $textInput = $serviceCard.closest('.other-service-card-ungrouped').find('.other-service-description');
                        if (!$textInput.length) $textInput = $serviceCard.closest('.service-group-content').find('.other-service-description');
                        if ($textInput.length) {
                            const description = $textInput.val().trim();
                            if (description) $serviceList.append($('<li class="service-summary-item"></li>').text(description));
                        }
                    } else {
                        let serviceName = '';
                        const $serviceLabel = $serviceCard.find('.service-label');
                        if ($serviceLabel.length) {
                            serviceName = $serviceLabel.find('.service-title').length ? $serviceLabel.find('.service-title').text().trim() : 'Service ' + serviceId;
                        } else {
                            serviceName = $serviceCard.find('.service-title').length ? $serviceCard.find('.service-title').text().trim() : 'Service ' + serviceId;
                        }

                        const price = readServicePrice($serviceCard);
                        if (price === null) {
                            unpricedCount++;
                            serviceName += ' (' + wcrb_i18n.price_on_request + ')';
                        } else {
                            totalAmount += price;
                        }
                        $serviceList.append($('<li class="service-summary-item"></li>').text(serviceName));
                    }
                });
                
                if ($serviceList.children().length) {
                    $deviceGroup.append($serviceList);
                    $summaryItems.append($deviceGroup);
                }
            }
        });
        
        // Handle direct service mode
        if (isDirectServiceMode() && $('.device-services-container').length === 0) {
            const selectedServices = $('.service-checkbox:checked');
            if (selectedServices.length > 0) {
                hasServices = true;
                const $deviceGroup = $('<div class="device-summary-group"></div>');
                $deviceGroup.append($('<h4 class="device-group-heading"></h4>').text(wcrb_i18n.services));
                const $serviceList = $('<ul class="service-summary-list"></ul>');
                selectedServices.each(function() {
                    const $checkbox = $(this);
                    const serviceId = $checkbox.val();
                    let $serviceCard = $checkbox.closest('.service-card, .other-service-card-ungrouped');
                    if (!$serviceCard.length) $serviceCard = $checkbox.closest('.other-service-content').closest('.service-group-card');
                    
                    if (serviceId === 'other_service') {
                        let $textInput = $serviceCard.find('.other-service-description');
                        if (!$textInput.length) $textInput = $serviceCard.closest('.other-service-card-ungrouped').find('.other-service-description');
                        if ($textInput.length) {
                            const description = $textInput.val().trim();
                            if (description) $serviceList.append($('<li class="service-summary-item"></li>').text(description));
                        }
                    } else {
                        let serviceName = '';
                        const $serviceLabel = $serviceCard.find('.service-label');
                        if ($serviceLabel.length) {
                            serviceName = $serviceLabel.find('.service-title').length ? $serviceLabel.find('.service-title').text().trim() : 'Service ' + serviceId;
                        } else {
                            serviceName = $serviceCard.find('.service-title').length ? $serviceCard.find('.service-title').text().trim() : 'Service ' + serviceId;
                        }

                        const price = readServicePrice($serviceCard);
                        if (price === null) {
                            unpricedCount++;
                            serviceName += ' (' + wcrb_i18n.price_on_request + ')';
                        } else {
                            totalAmount += price;
                        }
                        $serviceList.append($('<li class="service-summary-item"></li>').text(serviceName));
                    }
                });
                if ($serviceList.children().length) {
                    $deviceGroup.append($serviceList);
                    $summaryItems.append($deviceGroup);
                }
            }
        }
        
        // Estimated total. A 0 total is never shown as a real estimate: it is
        // either "Not calculated yet" (nothing priced selected), "no prices
        // available" (prices hidden), or a message that the selected services
        // are unpriced / quoted after inspection.
        const $totalAmountEl = $totalAmount.closest('.summary-total');
        const $note = $('.summary-total-note');
        // translators: %d = number of selected services without a price.
        const unpricedNote = (unpricedCount === 1 ? wcrb_i18n.unpriced_note_single : wcrb_i18n.unpriced_note_plural).replace('%d', unpricedCount);
        let totalText;
        let noteText = '';

        if (!hasServices) {
            totalText = wcrb_i18n.total_not_calculated;
        } else if (totalAmount > 0) {
            totalText = wc_rb_format_currency(totalAmount, 'YES');
            if (unpricedCount > 0) {
                noteText = unpricedNote;
            }
        } else if ($('#wcrb_prices_hidden').length) {
            totalText = wcrb_i18n.total_prices_hidden;
            noteText = unpricedNote;
        } else {
            totalText = wcrb_i18n.total_quote_after_inspection;
            noteText = unpricedNote;
        }

        $totalAmount.text(totalText);
        $totalAmountEl.toggleClass('is-pending', totalAmount <= 0);
        if (noteText && $note.length) {
            $note.text(noteText).show();
        } else if ($note.length) {
            $note.text('').hide();
        }
        
        if (hasServices) {
            $summaryEmpty.hide();
            $summaryItems.show();
        } else {
            $summaryItems.hide();
            $summaryEmpty.show();
        }
    }

    function wc_rb_format_currency( number, currency_display ) {
        var $wc_cr_selected_currency  = $('#wc_cr_selected_currency').val();
        var $wc_cr_currency_position  = $('#wc_cr_currency_position').val();
        var thouSep = $('#wc_cr_thousand_separator').val();
        var decSep  = $('#wc_cr_decimal_separator').val();
        // Fall back to 0 like the PHP formatter; `|| 2` turned a real "0" into 2
        // and added `.00` to every amount.
        var decPlaces = parseInt($('#wc_cr_number_of_decimals').val(), 10);
        var decPlaces = isNaN(decPlaces = Math.abs(decPlaces)) ? 0 : decPlaces;
		var decSep = typeof decSep === "undefined" ? "." : decSep;
		var thouSep = typeof thouSep === "undefined" ? "," : thouSep;
		var sign = number < 0 ? "-" : "";
		var i = String(parseInt(number = Math.abs(Number(number) || 0).toFixed(decPlaces)));
		var j = (j = i.length) > 3 ? j % 3 : 0;

		var $theREturn = 0;
		
		$theREturn = sign +
			(j ? i.substr(0, j) + thouSep : "") +
			i.substr(j).replace(/\B(?=(\d{3})+(?!\d))/g, thouSep) +
			(decPlaces ? decSep + Math.abs(number - i).toFixed(decPlaces).slice(2) : "");

		if ( currency_display == 'YES' ) {
			if ( $wc_cr_selected_currency != '' ) {
				switch( $wc_cr_currency_position ) {
					case 'right_space':
						$theREturn = $theREturn+' '+$wc_cr_selected_currency;		
						break;
					case 'left_space':
						$theREturn = $wc_cr_selected_currency+' '+$theREturn;
						break;
					case 'left':
						$theREturn = $wc_cr_selected_currency+$theREturn;
						break;	
					case 'right':
						$theREturn = $theREturn+$wc_cr_selected_currency;
						break;
					default:
						$theREturn = $theREturn+$wc_cr_selected_currency;
				}
			}
		}
		return $theREturn;
	}

    function updateBookingSummary() {
        const $summaryItems = $('.summary-items');
        const $summaryEmpty = $('.summary-empty');
        const $summaryFooter = $('.summary-footer');
        
        if ($summaryItems.length === 0) return;
        
        $summaryItems.empty();
        
        let summaryHtml = '';
        let hasContent = false;
        
        wcrbBookingData.selectedDevices.forEach((device, index) => {
            hasContent = true;
            const parts = [];
            
            if (device.type && device.type.trim() !== '') parts.push(device.type);
            if (device.brand && device.brand.trim() !== '') parts.push(device.brand);
            if (device.name && device.name.trim() !== '') parts.push(device.name);
            
            const deviceHeading = parts.length > 0 ? parts.join(' > ') : device.name;

            summaryHtml += `
                <div class="device-summary-item" data-device-index="${index}">
                    <span class="device-label-text">${deviceHeading}</span>
                </div>
            `;
        });
        
        if (hasContent) {
            $summaryItems.html(summaryHtml).show();
            $summaryEmpty.hide();
            $summaryFooter.show();
            setTimeout(updateServiceSummary, 100);
        } else {
            $summaryItems.hide();
            $summaryEmpty.show();
            $summaryFooter.hide();
        }
    }

    function updateProceedButtonText() {
        const $proceedBtn = $('.proceed-to-services-btn');
        const isDirectServiceModeVal = isDirectServiceMode();
        
        if ($proceedBtn.length) {
            if (isDirectServiceModeVal || $('[data-section="services"]').is(':visible')) {
                $proceedBtn.text(wcrb_i18n.continue_to_appointment_options);
            } else {
                $proceedBtn.text(wcrb_i18n.continue_to_services);
            }
        }
    }

    function updateSliderButtons($slider, type) {
        if (!$slider.length || !$slider.is(':visible')) return;
        
        setTimeout(function() {
            const currentScroll = $slider.scrollLeft();
            const maxScroll = Math.max(0, $slider[0].scrollWidth - $slider.width());
            const buffer = 5;
            
            if (type === 'date') {
                const $prevBtn = $('.prev-date-btn');
                const $nextBtn = $('.next-date-btn');
                
                if (currentScroll <= buffer) {
                    $prevBtn.prop('disabled', true).addClass('disabled');
                } else {
                    $prevBtn.prop('disabled', false).removeClass('disabled');
                }
                
                if (currentScroll >= maxScroll - buffer || maxScroll <= buffer) {
                    $nextBtn.prop('disabled', true).addClass('disabled');
                } else {
                    $nextBtn.prop('disabled', false).removeClass('disabled');
                }
            } else if (type === 'time') {
                const $prevBtn = $('.prev-time-btn');
                const $nextBtn = $('.next-time-btn');
                
                if (currentScroll <= buffer) {
                    $prevBtn.prop('disabled', true).addClass('disabled');
                } else {
                    $prevBtn.prop('disabled', false).removeClass('disabled');
                }
                
                if (currentScroll >= maxScroll - buffer || maxScroll <= buffer) {
                    $nextBtn.prop('disabled', true).addClass('disabled');
                } else {
                    $nextBtn.prop('disabled', false).removeClass('disabled');
                }
            }
        }, 100);
    }

    function updateAppointmentSummary() {
        const selectedOption = $('input[name="appointment_option"]:checked').val();

        if (selectedOption) {
            const optionText = $('.appointment-option-card.selected .appointment-option-title').text();
            const $summaryItems = $('.summary-items');
            
            $summaryItems.find('.appointment-summary-item').remove();
            
            const appointmentHtml = `
                <div class="appointment-summary-item">
                    <div class="appointment-summary-heading">${wcrb_i18n.service_option}</div>
                    <div class="appointment-summary-name">${optionText}</div>
                </div>
            `;
            
            $summaryItems.append(appointmentHtml);
        }
    }

    function validateCustomerDetails() {
        let isValid = true;
        let errorMessage = '';

        // Clear previous error styles
        $('.field-error').removeClass('field-error');

        // Validate required fields
            $('.customer-details-form [required]').each(function() {
            const $field = $(this);
            const fieldId = $field.attr('id');
            const fieldName = $field.attr('name');
            const fieldValue = $field.val().trim();
            const fieldLabel = $field.closest('.form-field').find('label').text().replace('*', '').trim();

            if (!fieldValue) {
                if (fieldId === 'customer_phone' || fieldName === 'phoneNumber_ol' || $field.attr('type') === 'tel') {
                    errorMessage += wcrb_i18n.enter_phone_number + '\n';
                    isValid = false; // FIX: mark invalid when phone is empty
                } else {
                    errorMessage += wcrb_i18n.field_required + ' ' + fieldLabel + '\n';
                    isValid = false;
                }
                $field.addClass('field-error');
            } else {
                $field.removeClass('field-error');

                // Email validation
                if (fieldId === 'customer_email' || fieldName === 'userEmail' || $field.attr('type') === 'email') {
                    if (!isValidEmail(fieldValue)) {
                        errorMessage += wcrb_i18n.enter_valid_email + '\n';
                        isValid = false;
                        $field.addClass('field-error');
                    }
                }

                // Phone validation – use intl-tel-input if available
                if (fieldId === 'customer_phone' || fieldName === 'phoneNumber_ol' || $field.attr('type') === 'tel') {
                    let isPhoneValid = false;

                    // Try to get the iti instance for this field
                    const phoneInput = document.querySelector('input[name="phoneNumber_ol"]');
                    if (phoneInput && window.intlTelInput) {
                        const iti = window.intlTelInput.getInstance(phoneInput);
                        if (iti) {
                            isPhoneValid = iti.isValidNumber();
                        }
                    }

                    // Fallback: if the library isn't available, use a flexible digit count
                    if (!isPhoneValid) {
                        const phoneDigits = fieldValue.replace(/\D/g, '');
                        // Minimum 7 digits covers almost all countries (Spain = 9, US = 10, etc.)
                        if (phoneDigits.length >= 7) {
                            isPhoneValid = true;
                        }
                    }

                    if (!isPhoneValid) {
                        errorMessage += wcrb_i18n.valid_phone_required + '\n';
                        isValid = false;
                        $field.addClass('field-error');
                    }
                }
            }
        });

        // ========== Validate TinyMCE Editor (Job Details) ==========
        if (typeof tinymce !== 'undefined') {
            const editor = tinymce.get('job_details_editor');
            let editorContent = '';
            if (editor) {
                editorContent = editor.getContent().trim();
            } else {
                editorContent = $('#job_details_editor').val().trim();
            }

            const plainText = editorContent.replace(/<[^>]*>/g, '').trim();

            if (plainText === '') {
                let labelText = $('label[for="job_details_editor"]').text().trim();
                if (!labelText) {
                    labelText = 'Missing: problem, symptoms, or any special instructions.';
                }
                errorMessage += wcrb_i18n.field_required + ' ' + labelText + '\n';
                isValid = false;
                $('.form-field:has(#job_details_editor)').addClass('field-error');

                if (editor) {
                    editor.focus();
                } else {
                    $('#job_details_editor').focus();
                }
            } else {
                $('.form-field:has(#job_details_editor)').removeClass('field-error');
            }
        }

        if (!isValid) {
            alert(errorMessage);
            if ($('.field-error').length && !$('#job_details_editor').is(':focus')) {
                $('.field-error').first().focus();
            }
        }
        return isValid;
    }

    function isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }

    function updateDateTimeSummary() {
        const selectedDate = $('.date-slide.selected');
        const selectedTime = $('.time-box.selected');
        
        if (selectedDate.length && selectedTime.length) {
            const dateStr = selectedDate.data('date');
            const timeStr = selectedTime.text(); // Use the display text (e.g., 10:00 AM)
            
            // Use the text from the date slide directly for the day name to respect translation
            const dayNameTranslated = selectedDate.find('.dayOfWeek').text();
            const dayNum = selectedDate.find('.num').text();

            // Format Date nicely
            const dateParts = dateStr.split('-');
            const year = dateParts[0];
            const month = dateParts[1];
            const formattedDate = `${dayNum}/${month}/${year}`;
            
            const $summaryItems = $('.summary-items');
            $summaryItems.find('.datetime-summary-item').remove();
            
            const datetimeHtml = `
                <div class="datetime-summary-item">
                    <div class="datetime-summary-heading">${wcrb_i18n.schedule}</div>
                    <div class="datetime-summary-details">
                        <div><strong>${wcrb_i18n.date_label}</strong> ${dayNameTranslated}, ${formattedDate}</div>
                        <div><strong>${wcrb_i18n.time_label}</strong> ${timeStr}</div>
                    </div>
                </div>
            `;
            
            $summaryItems.append(datetimeHtml);
        }
    }
})(jQuery);