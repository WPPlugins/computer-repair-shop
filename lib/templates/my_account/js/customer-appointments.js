/**
 * RepairBuddy — Customer appointments (self-service request form).
 *
 * @package RepairBuddy - WordPress Plugin
 */

(function ($) {
    'use strict';

    $(function () {
        var data = window.wcrbCustomerAppointments || {};
        var $modal = $('#wcrbRequestAppointmentModal');

        if (!$modal.length || !data.ajax_url) {
            return;
        }

        var i18n = data.i18n || {};

        function loadSlots() {
            var date = $('#wcrbReqDate').val();
            var $time = $('#wcrbReqTime');

            if (!date) {
                $time.prop('disabled', true).html('<option value="">' + (i18n.choose_date || 'Choose a date first') + '</option>');
                return;
            }

            $time.prop('disabled', true).html('<option value="">' + (i18n.loading || 'Loading…') + '</option>');

            $.post(data.ajax_url, {
                action: 'wcrb_get_available_time_slots',
                nonce: data.slots_nonce,
                date: date
            }).done(function (response) {
                $time.prop('disabled', false).empty().append('<option value="">' + (i18n.select_time || 'Select Time') + '</option>');

                if (response && response.success && response.data && response.data.time_slots && response.data.time_slots.length) {
                    $.each(response.data.time_slots, function (index, slot) {
                        $time.append($('<option>').val(slot.display).text(slot.display));
                    });
                } else {
                    var msg = (response && response.data && response.data.message) ? response.data.message : (i18n.no_slots || 'No time slots available');
                    $time.append($('<option value="">').text(msg));
                }
            }).fail(function () {
                $time.prop('disabled', false).html('<option value="">' + (i18n.error || 'An error occurred.') + '</option>');
            });
        }

        function toggleLocation() {
            var val = $('#wcrbReqType').val();
            if (val === 'pickup' || val === 'onsite' || val === 'ship') {
                $('#wcrbReqLocationWrap').show();
            } else {
                $('#wcrbReqLocationWrap').hide();
            }
        }

        $('#wcrbReqDate').on('change', loadSlots);
        $('#wcrbReqType').on('change', toggleLocation);

        $('#wcrbRequestAppointmentModal').on('shown.bs.modal', toggleLocation);

        $('#wcrbRequestAppointmentForm').on('submit', function (e) {
            e.preventDefault();

            var $form = $(this);
            var $btn = $form.find('button[type="submit"]');
            var original = $btn.html();
            var $msg = $form.find('.wcrb-req-msg').empty();

            $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>' + (i18n.sending || 'Sending…'));

            $.post(data.ajax_url, $form.serialize()).done(function (response) {
                if (response && response.success) {
                    $msg.html($('<div class="alert alert-success py-2 mb-0">').text(response.data.message || ''));
                    setTimeout(function () {
                        window.location.reload();
                    }, 1200);
                } else {
                    var message = (response && response.data && response.data.message) ? response.data.message : (i18n.error || 'An error occurred.');
                    $btn.prop('disabled', false).html(original);
                    $msg.html($('<div class="alert alert-danger py-2 mb-0">').text(message));
                }
            }).fail(function () {
                $btn.prop('disabled', false).html(original);
                $msg.html($('<div class="alert alert-danger py-2 mb-0">').text(i18n.error || 'An error occurred.'));
            });
        });
    });

})(jQuery);
