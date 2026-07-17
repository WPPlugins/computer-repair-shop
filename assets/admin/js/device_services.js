(function($) {
    "use strict";
	
jQuery(document).ready(function($) {
    var currentPage = 1;

    function loadDevices(page) {
        $.ajax({
            type: 'POST',
            url: crs_ajax_obj.ajax_url,
            data: {
                action: 'crs_get_devices',
                nonce: crs_ajax_obj.nonce,
                page: page,
                search: $('#crs-search-input').val(),
                device_type: $('#crs-filter-type').val(),
                device_brand: $('#crs-filter-brand').val()
            },
            beforeSend: function() { $('#crs-table-body').html('<tr><td colspan="6" class="text-center"><div class="spinner is-active"></div></td></tr>'); },
            success: function(response) {
                if (response.success) {
                    $('#crs-table-body').html(response.data.rows);
                    renderPagination(page, response.data.total_pages);
                }
            }
        });
    }

    function renderPagination(current, total) {
        var html = '';
        if (total > 1) {
            for (var i = 1; i <= total; i++) {
                html += '<a href="#" class="page-numbers button '+(i===current?'primary current':'next-page')+'" data-page="'+i+'">'+i+'</a>';
            }
        }
        $('#crs-pagination').html(html);
    }

    $(document).on('click', '.crs-pagination a', function(e) { e.preventDefault(); currentPage = $(this).data('page'); loadDevices(currentPage); });
    $('#crs-search-input').on('keyup', function() { loadDevices(1); });
    $('#crs-filter-type, #crs-filter-brand').on('change', function() { loadDevices(1); });

    // Modals - Taxonomy
    $(document).on('click', '[data-taxonomy]', function() {
        var tax = $(this).attr('data-taxonomy');
        $('#add-term-taxonomy, #bulk-term-taxonomy').val(tax);
    });

    $('#add-taxonomy-form').on('submit', function(e) {
        e.preventDefault();
        $.post(crs_ajax_obj.ajax_url, {
            action: 'crs_add_taxonomy_term',
            nonce: $('#add-term-nonce').val(),
            taxonomy: $('#add-term-taxonomy').val(),
            term_name: $('#add-term-name').val()
        }, function(r) { alert(r.data); if(r.success) location.reload(); });
    });

    $('#add-bulk-taxonomy-form').on('submit', function(e) {
        e.preventDefault();
        $.post(crs_ajax_obj.ajax_url, {
            action: 'crs_add_bulk_taxonomy_terms',
            nonce: $('#bulk-term-nonce').val(),
            taxonomy: $('#bulk-term-taxonomy').val(),
            term_names: $('#bulk-term-names').val()
        }, function(r) { alert(r.data); if(r.success) location.reload(); });
    });

    // Modals - Device
    $(document).on('click', '[data-open="add-device-modal"]', function() {
        var mode = $(this).attr('data-mode');
        $('#add-device-form').attr('data-mode', mode);
        if (mode === 'bulk') { $('#device-input-single').hide(); $('#device-input-bulk').show(); }
        else { $('#device-input-single').show(); $('#device-input-bulk').hide(); }
    });

    $('#add-device-form').on('submit', function(e) {
        e.preventDefault();
        var mode = $(this).attr('data-mode');
        var data = {
            nonce: crs_ajax_obj.nonce,
            action: (mode==='bulk') ? 'crs_add_bulk_devices' : 'crs_add_device',
            type_id: $('#device-add-type').val(),
            brand_id: $('#device-add-brand').val(),
            model: $('#device-model-name').val(),
            models: $('#device-model-bulk').val()
        };
        $.post(crs_ajax_obj.ajax_url, data, function(r) { alert(r.data); if(r.success) location.reload(); });
    });

    // Modals - Service
    $(document).on('click', '[data-open="add-service-modal"]', function() {
        var mode = $(this).attr('data-mode');
        $('#add-service-form').attr('data-mode', mode);
        if (mode === 'bulk') { $('#service-input-single').hide(); $('#service-input-bulk').show(); }
        else { $('#service-input-single').show(); $('#service-input-bulk').hide(); }
    });

    $('#add-service-form').on('submit', function(e) {
        e.preventDefault();
        var mode = $(this).attr('data-mode');
        var data = {
            nonce: crs_ajax_obj.nonce,
            action: (mode==='bulk') ? 'crs_add_bulk_services' : 'crs_add_service',
            type_id: $('#service-add-type').val(),
            title: $('#service-name-input').val(),
            services: $('#service-bulk-input').val()
        };
        $.post(crs_ajax_obj.ajax_url, data, function(r) { alert(r.data); if(r.success) location.reload(); });
    });

    // 1. OPEN MODAL AND GENERATE TEXT
    $(document).on('click', '.crs-open-shortcode-modal', function() {
        var d = $(this).data();
        var baseSC = '[wcrb_booking_system hidetypes="no" hidebrands="no" hidedevices="no" selectedtype="{TID}" selectedbrand="{BID}" selecteddevice="{DID}" show_popular="YES" selectedservice="" selectedtechnician_id="" hide_search="NO" groupedservices="NO" wcrb_book_warranty="NO" wcrb_warranty_label="Claim Warranty" search_input_label="" search_section_heading="" search_section_description="" enter_device_details_label=""]';

        // TYPE BOX
        if (d.typeId && d.typeName) {
            $('#lbl-type').text((d.typeName || 'Category') + ' Booking Shortcode');
            $('#sc-type').val(baseSC.replace('{TID}', d.typeId).replace('{BID}', '').replace('{DID}', ''));
            $('#box-type').show();
        } else { $('#box-type').hide(); }

        // BRAND BOX
        if (d.brandId && d.brandName) {
            $('#lbl-brand').text((d.brandName || 'Brand') + ' Booking Shortcode');
            $('#sc-brand').val(baseSC.replace('{TID}', '').replace('{BID}', d.brandId).replace('{DID}', ''));
            $('#box-brand').show();
        } else { $('#box-brand').hide(); }

        // DEVICE BOX
        $('#lbl-device').text((d.name || 'Device') + ' Booking Shortcode');
        $('#sc-device').val(baseSC.replace('{TID}', '').replace('{BID}', '').replace('{DID}', d.id));

        $('#crs-shortcode-viewer-modal').foundation('open');
    });

    // 2. ROBUST COPY FUNCTIONALITY
    $(document).on('click', '.crs-copy-btn', function() {
        var targetId = $(this).data('target');
        var $input = $('#' + targetId);
        var $btn = $(this);

        // Select the text
        $input.select();
        
        // Copy to clipboard
        var textToCopy = $input.val();
        navigator.clipboard.writeText(textToCopy).then(function() {
            // Visual feedback
            var originalText = $btn.text();
            $btn.text('Copied!').css('background-color', '#46b450');
            
            setTimeout(function() {
                $btn.text(originalText).css('background-color', '');
            }, 2000);
        }).catch(function(err) {
            console.error('Could not copy text: ', err);
            alert('Manual copy required: Press Ctrl+C');
        });
    });

    $(document).on('click', '.crs-delete-row', function() {
        if(!confirm(crs_ajax_obj.labels.confirm_delete)) return;
        $.post(crs_ajax_obj.ajax_url, { action: 'crs_delete_device', nonce: crs_ajax_obj.nonce, device_id: $(this).data('id') }, function() { loadDevices(currentPage); });
    });

    // Save Service Changes
    $(document).on('click', '.crs-save-service-row', function() {
        var btn = $(this), row = btn.closest('tr');
        $.post(crs_ajax_obj.ajax_url, {
            action: 'crs_save_service_row',
            nonce: crs_ajax_obj.nonce,
            device_id: btn.data('device-id'),
            service_id: btn.data('service-id'),
            price: row.find('.crs-price-input').val(),
            active: row.find('.crs-service-toggle').is(':checked')
        }, function() { alert('Saved'); });
    });

    // 1. Group Toggle Switch (Toggle all services in category)
    $(document).on('change', '.group-service-toggle input', function() {
        var isChecked = $(this).is(':checked');
        var $headerRow = $(this).closest('tr.service-group-header');
        var $rows = $headerRow.nextUntil('tr.service-group-header', 'tr.crs-service-row');

        $rows.each(function() {
            $(this).find('.crs-service-toggle').prop('checked', isChecked);
        });
    });

    // 2. Save All Services Logic
    $(document).on('click', '.crs-save-all-services', function() {
        var $btn = $(this);
        var deviceId = $btn.data('device-id');
        var $container = $btn.closest('.repairs-inner');
        var promises = [];

        $btn.prop('disabled', true).text('Saving...');

        $container.find('tr.crs-service-row').each(function() {
            var $row = $(this);
            var serviceId = $row.data('service-id');
            var price = $row.find('.crs-price-input').val();
            var active = $row.find('.crs-service-toggle').is(':checked');

            var promise = $.post(crs_ajax_obj.ajax_url, {
                action: 'crs_save_service_row',
                nonce: crs_ajax_obj.nonce,
                device_id: deviceId,
                service_id: serviceId,
                price: price,
                active: active
            });
            promises.push(promise);
        });

        $.when.apply($, promises).done(function() {
            alert('All repairs updated successfully.');
            $btn.prop('disabled', false).text('Save All Changes');
        }).fail(function() {
            alert('Error saving some services.');
            $btn.prop('disabled', false).text('Save All Changes');
        });
    });

    // 3. Re-initialize Foundation for dynamically added buttons
    // This ensures "Add Service" buttons inside sub-rows open the modal
    $(document).on('click', '.crs-toggle-repairs', function() {
        var btn = $(this), did = btn.data('device-id'), row = btn.closest('tr'), sub = row.next('.crs-repairs-sub-row');
        if(sub.length) { 
            sub.toggle(); 
            return; 
        }
        $.post(crs_ajax_obj.ajax_url, { action: 'crs_get_device_repairs', nonce: crs_ajax_obj.nonce, device_id: did }, function(r) {
            row.after('<tr class="crs-repairs-sub-row"><td colspan="6">'+r.data.html+'</td></tr>');
            // Re-bind Foundation for the new buttons
            $(document).foundation(); 
        });
    });

    // 1. Visual feedback: Mark input as modified when typing
    $(document).on('input', '.crs-model-input', function() {
        $(this).addClass('modified');
    });

    // 2. The Save Button Handler
    $(document).on('click', '.crs-save-row', function(e) {
        e.preventDefault();
        var $btn = $(this);
        var deviceId = $btn.data('id');
        var $row = $btn.closest('tr');
        var $input = $row.find('.crs-model-input');
        var newModelName = $input.val();

        if (!newModelName.trim()) {
            alert('Name cannot be empty.');
            return;
        }

        $.ajax({
            type: 'POST',
            url: crs_ajax_obj.ajax_url,
            data: {
                action: 'crs_save_device_model',
                nonce: crs_ajax_obj.nonce,
                device_id: deviceId,
                model: newModelName
            },
            beforeSend: function() {
                $btn.prop('disabled', true).find('span').removeClass('dashicons-update').addClass('dashicons-update spin');
            },
            success: function(response) {
                if (response.success) {
                    // Success visual feedback
                    $input.removeClass('modified').data('original', newModelName);
                    $btn.addClass('success-flash');
                    setTimeout(function() {
                        $btn.removeClass('success-flash');
                    }, 1000);
                } else {
                    alert(response.data);
                }
            },
            error: function() {
                alert(crs_ajax_obj.labels.error);
            },
            complete: function() {
                $btn.prop('disabled', false).find('span').removeClass('dashicons-update spin').addClass('dashicons-update');
            }
        });
    });

    loadDevices(1);
});
})(jQuery);