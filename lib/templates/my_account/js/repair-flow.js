/**
 * Repair Flow board — drag & drop between columns.
 *
 * Moving a card calls the shared `wc_update_job_status` endpoint so all the
 * usual side-effects (history, email, SMS, Woo stock, signatures) still fire.
 */
(function ($) {
	'use strict';

	if (typeof wcrbFlow === 'undefined') {
		return;
	}

	var dragCard = null;

	function i18n(key, fallback) {
		return (wcrbFlow.i18n && wcrbFlow.i18n[key]) ? wcrbFlow.i18n[key] : fallback;
	}

	// Without a licence the board is read-only: the steps and jobs stay visible, but
	// opening a job and moving it are blocked with a notice.
	var isPro = $('.wcrb-repair-flow').data('wcrb-pro');
	isPro = (isPro === 1 || isPro === '1');

	function proNotice() {
		var $box = $('.wcrb-flow-pro-message');
		if (!$box.length) {
			$box = $('<div class="wcrb-flow-pro-message alert alert-warning" role="alert"></div>').prependTo('.wcrb-repair-flow');
		}
		// Stays visible once shown (no auto-hide) so the reason can be read.
		$box.text(i18n('pro_required', 'You need the Pro version for this handling.')).stop(true, true).show();
	}

	/**
	 * Resolve the drop target's stage info.
	 *
	 * @param {jQuery} $target Column or cancelled lane.
	 * @returns {object|null}
	 */
	function getDropInfo($target) {
		var $holder = $target.find('.wcrb-flow-column-head, .wcrb-flow-lane-toggle').first();
		if (!$holder.length) {
			$holder = $target.closest('.wcrb-flow-column, .wcrb-flow-lane')
				.find('.wcrb-flow-column-head, .wcrb-flow-lane-toggle').first();
		}
		if (!$holder.length) {
			return null;
		}

		var statuses = $holder.attr('data-statuses');
		try {
			statuses = statuses ? JSON.parse(statuses) : {};
		} catch (e) {
			statuses = {};
		}

		return {
			stage: $holder.attr('data-stage') || '',
			defaultStatus: $holder.attr('data-default-status') || '',
			statuses: statuses
		};
	}

	/**
	 * The body element a card should be appended to for a given drop target.
	 *
	 * @param {jQuery} $target
	 * @returns {jQuery}
	 */
	function bodyFor($target) {
		var $body = $target.find('.wcrb-flow-column-body, .wcrb-flow-lane-body').first();
		if (!$body.length) {
			$body = $target.closest('.wcrb-flow-column, .wcrb-flow-lane')
				.find('.wcrb-flow-column-body, .wcrb-flow-lane-body').first();
		}
		return $body;
	}

	function refreshCounts() {
		$('.wcrb-flow-column').each(function () {
			var $col = $(this);
			$col.find('.wcrb-flow-column-head [data-flow-count]').text($col.find('.wcrb-flow-card').length);
		});

		$('.wcrb-flow-lane').each(function () {
			var $lane = $(this);
			$lane.find('.wcrb-flow-lane-toggle [data-flow-count]').text($lane.find('.wcrb-flow-card').length);
		});
	}

	function toast(message, isError) {
		var $toast = $('<div class="wcrb-flow-toast"></div>')
			.text(message)
			.addClass(isError ? 'is-error' : 'is-ok');
		$('body').append($toast);
		setTimeout(function () {
			$toast.addClass('is-visible');
		}, 10);
		setTimeout(function () {
			$toast.removeClass('is-visible');
			setTimeout(function () {
				$toast.remove();
			}, 300);
		}, 2500);
	}

	/**
	 * Move a card to a status/column.
	 *
	 * @param {string} jobId  Job post id.
	 * @param {string} status Status slug to apply.
	 * @param {string} stage  Target stage key.
	 * @param {jQuery} $card  Card element.
	 */
	function moveJob(jobId, status, stage, $card) {
		var $target = $('.wcrb-flow-column[data-stage="' + stage + '"], .wcrb-flow-lane[data-stage="' + stage + '"]').first();
		if (!$target.length || !$card.length) {
			return;
		}

		var $body = bodyFor($target);
		var statusLabel = '';

		var $head = $target.find('.wcrb-flow-column-head, .wcrb-flow-lane-toggle').first();
		try {
			var statuses = JSON.parse($head.attr('data-statuses') || '{}');
			if (statuses[status]) {
				statusLabel = statuses[status];
			}
		} catch (e) {
			statusLabel = '';
		}

		// Optimistic move.
		var $origin       = $card.parent();
		var originStage   = $card.attr('data-stage');
		var originStatus  = $card.attr('data-status');
		var originLabel   = $card.find('.wcrb-flow-card-status').text();

		$card.attr('data-stage', stage);
		$card.attr('data-status', status);
		$body.find('.wcrb-flow-empty').remove();
		$body.append($card);
		$card.find('.wcrb-flow-card-status').text(statusLabel);
		refreshCounts();

		$card.addClass('is-saving');

		$.ajax({
			type: 'POST',
			url: wcrbFlow.ajax_url,
			dataType: 'json',
			data: {
				action: 'wc_update_job_status',
				recordID: jobId,
				orderStatus: status,
				wcrb_nonce_adrepairbuddy_field: wcrbFlow.nonce
			}
		}).done(function (response) {
			$card.removeClass('is-saving');
			if (response && response.success) {
				toast(i18n('moved', 'Job moved.'), false);
			} else {
				revert();
			}
		}).fail(function () {
			$card.removeClass('is-saving');
			revert();
		});

		function revert() {
			$origin.append($card);
			$card.attr('data-stage', originStage || '');
			$card.attr('data-status', originStatus || '');
			$card.find('.wcrb-flow-card-status').text(originLabel);
			refreshCounts();
			toast(i18n('error', 'Could not move the job. Please try again.'), true);
		}
	}

	// --- Drag & drop ---------------------------------------------------------

	$(document).on('dragstart', '.wcrb-flow-card', function (e) {
		if (!isPro) {
			e.preventDefault();
			proNotice();
			return;
		}
		dragCard = $(this);
		dragCard.addClass('is-dragging');
		var dt = e.originalEvent && e.originalEvent.dataTransfer;
		if (dt) {
			dt.effectAllowed = 'move';
			try {
				dt.setData('text/plain', dragCard.attr('data-job-id'));
			} catch (err) {}
		}
	});

	$(document).on('dragend', '.wcrb-flow-card', function () {
		$(this).removeClass('is-dragging');
		$('.wcrb-flow-dragover').removeClass('wcrb-flow-dragover');
		dragCard = null;
	});

	$(document).on('dragover', '.wcrb-flow-column, .wcrb-flow-lane', function (e) {
		if (!dragCard) {
			return;
		}
		e.preventDefault();
		if (e.originalEvent && e.originalEvent.dataTransfer) {
			e.originalEvent.dataTransfer.dropEffect = 'move';
		}
		$(this).addClass('wcrb-flow-dragover');
	});

	$(document).on('dragleave', '.wcrb-flow-column, .wcrb-flow-lane', function () {
		$(this).removeClass('wcrb-flow-dragover');
	});

	$(document).on('drop', '.wcrb-flow-column, .wcrb-flow-lane', function (e) {
		e.preventDefault();
		$(this).removeClass('wcrb-flow-dragover');

		if (!dragCard) {
			return;
		}

		var $target = $(this);
		var info = getDropInfo($target);
		var $card = dragCard;
		var jobId = $card.attr('data-job-id');

		if (!info || !jobId) {
			return;
		}

		// Same column → nothing to do.
		if (info.stage === $card.attr('data-stage')) {
			return;
		}

		var slugs = Object.keys(info.statuses);
		if (slugs.length === 0) {
			toast(i18n('error', 'Could not move the job. Please try again.'), true);
			return;
		}

		if (slugs.length === 1) {
			moveJob(jobId, slugs[0], info.stage, $card);
			return;
		}

		openChooser(jobId, info, $card);
	});

	// --- Status chooser modal ------------------------------------------------

	var pending = null;

	function openChooser(jobId, info, $card) {
		pending = { jobId: jobId, stage: info.stage, card: $card };

		var $select = $('#wcrbFlowStatusSelect').empty();
		$.each(info.statuses, function (slug, label) {
			$select.append($('<option></option>').attr('value', slug).text(label));
		});
		if (info.defaultStatus && info.statuses[info.defaultStatus]) {
			$select.val(info.defaultStatus);
		}

		$('#wcrbFlowModalHint').text(i18n('choose', 'Which status should this job have in this column?'));

		var modalEl = document.getElementById('wcrbFlowStatusModal');
		if (modalEl && window.bootstrap) {
			bootstrap.Modal.getOrCreateInstance(modalEl).show();
		}
	}

	$(document).on('click', '#wcrbFlowStatusConfirm', function () {
		if (!pending) {
			return;
		}
		var status = $('#wcrbFlowStatusSelect').val();
		var modalEl = document.getElementById('wcrbFlowStatusModal');
		if (modalEl && window.bootstrap) {
			bootstrap.Modal.getOrCreateInstance(modalEl).hide();
		}
		if (status) {
			moveJob(pending.jobId, status, pending.stage, pending.card);
		}
		pending = null;
	});

	// --- "Move to…" menu (no-drag fallback) ----------------------------------

	$(document).on('click', '.wcrb-flow-move', function (e) {
		e.preventDefault();
		if (!isPro) {
			proNotice();
			return;
		}
		var $item = $(this);
		var $card = $item.closest('.wcrb-flow-card');
		moveJob($item.attr('data-job-id'), $item.attr('data-status'), $item.attr('data-stage'), $card);
	});

	// --- Show more ----------------------------------------------------------

	$(document).on('click', '.wcrb-flow-more', function () {
		$(this).closest('.wcrb-flow-column-body').find('.wcrb-flow-card.is-hidden').removeClass('is-hidden');
		$(this).remove();
	});

	// --- Free version: opening a job from a card is a Pro action -------------
	$(document).on('click', '.wcrb-flow-card a', function (e) {
		if (!isPro) {
			e.preventDefault();
			proNotice();
		}
	});

	// --- Repair Flow settings modal (administrators) -------------------------
	$(document).on('submit', '#wcrbFlowSettingsForm', function (e) {
		e.preventDefault();

		var $form = $(this);
		var $btn  = $('#wcrbFlowSettingsSave');
		var $msg  = $('#wcrbFlowSettingsMsg')
			.removeClass('d-none alert-success alert-danger')
			.addClass('alert-info')
			.text(i18n('saving', 'Saving…'));

		$btn.prop('disabled', true);

		// Same action/fields as the wp-admin "Repair Flow" card.
		var data = $form.serializeArray();
		data.push({ name: 'action', value: 'wcrb_save_repair_flow_settings' });

		$.post(wcrbFlow.ajax_url, data)
			.done(function (res) {
				var ok = res && res.success === 'YES';

				$msg.removeClass('alert-info')
					.addClass(ok ? 'alert-success' : 'alert-danger')
					.text((res && res.message) ? res.message : i18n('save_error', 'Could not save the settings.'));

				if (ok) {
					// Reflect new column names on the board straight away, then reload to pick
					// up everything else (prune days, new columns).
					$form.find('input[name^="wcrb_stage_label"]').each(function () {
						var match = /\[(.+)\]$/.exec(this.name);
						if (!match) {
							return;
						}
						var selector = '[data-stage="' + match[1] + '"]';
						$(selector).find('.wcrb-flow-column-title, .wcrb-flow-lane-title').first().text(this.value);
					});

					window.setTimeout(function () {
						window.location.reload();
					}, 900);
				}
			})
			.fail(function () {
				$msg.removeClass('alert-info')
					.addClass('alert-danger')
					.text(i18n('save_error', 'Could not save the settings.'));
			})
			.always(function () {
				$btn.prop('disabled', false);
			});
	});

	// --- Prevent links inside a card from starting a drag --------------------

	$(document).on('dragstart', '.wcrb-flow-card a', function (e) {
		e.preventDefault();
	});

	function initDeviceSelect() {
		var $el = $('.wcrb-flow-device-select');
		if ($el.length && $.fn.select2) {
			$el.select2({ width: '100%' });
		}
	}

	$(function () {
		refreshCounts();
		initDeviceSelect();
	});
})(jQuery);
