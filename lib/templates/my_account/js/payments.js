/**
 * Computer Repair Shop — Payments screen (screen=payments).
 *
 * Payment validity toggle (Active / Inactive). Uses the same endpoint the job
 * editor's Payments tab and the old backend table use
 * (`wc_update_tax_or_status` with recordType=thePayment), so the accounting
 * history entry and the job balance are updated exactly the same way.
 */
(function ($) {
	'use strict';

	var cfg = window.payments_data || {};

	function showMessage(text, isError) {
		var $msg = $('.wcrb-payments-msg');
		if (!$msg.length || !text) {
			return;
		}
		$msg.removeClass('text-danger text-success')
			.addClass(isError ? 'text-danger' : 'text-success')
			.text(text);
		window.setTimeout(function () { $msg.text(''); }, 6000);
	}

	$(document).on('click', '.wcrb-payment-validity', function (e) {
		e.preventDefault();

		var $el       = $(this);
		var paymentId = $el.attr('data-payment-id');

		if (!paymentId || $el.data('busy')) {
			return;
		}

		$el.data('busy', true).addClass('disabled');
		showMessage((cfg.i18n && cfg.i18n.saving) || 'Saving…');

		$.post(cfg.ajax_url, {
			action: 'wc_update_tax_or_status',
			recordID: paymentId,
			recordType: 'thePayment',
			data_security: $el.attr('data-security')
		}, null, 'json').done(function (res) {
			showMessage((res && res.message) ? res.message : '');

			// Refresh the headline figures and the table (row badge / totals) without
			// a full page reload. The `> *` selector keeps jQuery.load() from
			// injecting the wrapper itself a second time.
			$('#wcrbPaymentsStats').load(window.location.href + ' #wcrbPaymentsStats > *');
			$('#wcrbPaymentsList').load(window.location.href + ' #wcrbPaymentsList > *');
		}).fail(function () {
			showMessage((cfg.i18n && cfg.i18n.error) || 'Error', true);
		}).always(function () {
			$el.removeData('busy').removeClass('disabled');
		});
	});
}(jQuery));
