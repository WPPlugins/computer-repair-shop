<?php
/**
 * wp-admin "Edit service row" dialog.
 *
 * The job and estimate screens render their service rows through
 * wc_print_existing_services(), which emits an Edit link per row (marked with the
 * php-only class `editmeservice-admin`) plus the catalog data the dialog needs as
 * data-* attributes. This class prints the shared reveal box and wires it.
 *
 * Kept off the front-end rows: those are handled by edit-job.js with Bootstrap's
 * modal, and this script deliberately ignores the front-end page.
 *
 * @package computer-repair-shop
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WCRB_SERVICE_ROW_EDITOR' ) ) :

	class WCRB_SERVICE_ROW_EDITOR {

		function __construct() {
			add_action( 'wp_ajax_wcrb_admin_update_service_row', array( $this, 'ajax_update_row' ) );
		}

		/**
		 * Print the dialog. Safe to call more than once (renders a single box).
		 */
		function render_reveal_box() {
			static $printed = false;
			if ( $printed ) {
				return;
			}
			$printed = true;

			$use_taxes = ( 'on' === get_option( 'wc_use_taxes' ) );
			$nonce     = wp_create_nonce( 'wcrb_nonce_adrepairbuddy' );

			$output  = '<div class="small reveal wcrb-admin-service-editor" id="wcrbServiceRowReveal" data-reveal data-nonce="' . esc_attr( $nonce ) . '">';
			$output .= '<h2>' . esc_html__( 'Edit service', 'computer-repair-shop' ) . '</h2>';
			$output .= '<div class="wcrb-service-row-message" aria-live="polite"></div>';

			$output .= '<div class="grid-x grid-margin-x">';

			$output .= '<div class="cell medium-6"><label>' . esc_html__( 'Service', 'computer-repair-shop' ) . ' *';
			$output .= '<select name="wcrb_service_select" id="wcrbServiceRowSelect"><option value="">' . esc_html__( 'Loading…', 'computer-repair-shop' ) . '</option></select>';
			$output .= '</label></div>';

			$output .= '<div class="cell medium-6 wcrb-service-name-wrap" style="display:none;"><label>' . esc_html__( 'Service Name', 'computer-repair-shop' ) . ' *';
			$output .= '<input type="text" name="wcrb_service_name" id="wcrbServiceRowName" value="" />';
			$output .= '<small>' . esc_html__( 'Added to Services when you update.', 'computer-repair-shop' ) . '</small>';
			$output .= '</label></div>';

			// Optional type, same list the "Add a new service" form offers.
			$output .= '<div class="cell medium-6 wcrb-service-type-wrap" style="display:none;"><label>' . esc_html__( 'Select Type', 'computer-repair-shop' );
			$output .= '<select name="wcrb_service_type" id="wcrbServiceRowType"><option value="">' . esc_html__( 'Select Type', 'computer-repair-shop' ) . '</option>';
			$terms  = get_terms( array( 'taxonomy' => 'service_type', 'hide_empty' => false ) );
			if ( ! is_wp_error( $terms ) ) {
				foreach ( $terms as $term ) {
					$output .= '<option value="' . esc_attr( $term->name ) . '">' . esc_html( $term->name ) . '</option>';
				}
			}
			$output .= '</select></label></div>';

			// Only meaningful while "Other (new service)" is chosen.
			$output .= '<div class="cell small-12 wcrb-service-hide-wrap" style="display:none;"><label>';
			$output .= '<input type="checkbox" name="wcrb_service_hide_in_booking" id="wcrbServiceRowHideInBooking" value="1" checked /> ';
			$output .= esc_html__( 'Hide from booking form', 'computer-repair-shop' );
			$output .= '</label></div>';

			$output .= '<div class="cell medium-6"><label>' . esc_html__( 'Service Code', 'computer-repair-shop' );
			$output .= '<input type="text" name="wcrb_service_code" id="wcrbServiceRowCode" value="" />';
			$output .= '</label></div>';

			$output .= '<div class="cell medium-6"><label>' . esc_html__( 'Device', 'computer-repair-shop' );
			$output .= '<select name="wcrb_service_device" id="wcrbServiceRowDevice"><option value=""></option></select>';
			$output .= '</label></div>';

			$output .= '<div class="cell small-4"><label>' . esc_html__( 'Qty', 'computer-repair-shop' );
			$output .= '<input type="number" step="any" name="wcrb_service_qty" id="wcrbServiceRowQty" value="1" />';
			$output .= '</label></div>';

			$output .= '<div class="cell small-4"><label>' . esc_html__( 'Price', 'computer-repair-shop' );
			$output .= '<input type="number" step="any" name="wcrb_service_price" id="wcrbServiceRowPrice" value="0" />';
			$output .= '</label></div>';

			if ( $use_taxes ) {
				$output .= '<div class="cell small-4"><label>' . esc_html__( 'Tax', 'computer-repair-shop' );
				$output .= '<select name="wcrb_service_tax" id="wcrbServiceRowTax">';
				$output .= '<option value="">' . esc_html__( 'Select tax', 'computer-repair-shop' ) . '</option>';
				$output .= wc_generate_tax_options( array(
					'wc_default_tax_value' => get_option( 'wc_primary_tax' ),
					'value_type'           => 'tax_rate',
				) );
				$output .= '</select></label></div>';
			}

			$output .= '</div>';

			$output .= '<div class="grid-x grid-margin-x">';
			$output .= '<div class="cell small-12">';
			$output .= '<button type="button" class="button" data-close>' . esc_html__( 'Cancel', 'computer-repair-shop' ) . '</button> ';
			$output .= '<button type="button" class="button button-primary" id="wcrbServiceRowUpdate">' . esc_html__( 'Update', 'computer-repair-shop' ) . '</button>';
			$output .= '</div></div>';

			$output .= '<button class="close-button" data-close aria-label="' . esc_attr__( 'Close', 'computer-repair-shop' ) . '" type="button"><span aria-hidden="true">&times;</span></button>';
			$output .= '</div>';

			// $output is assembled from escaped parts above, so it is already safe HTML.
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo $output;
			$this->print_script();
		}

		private function print_script() {
			?>
			<script type="text/javascript">
			(function ($) {
				'use strict';

				// Front-end rows are edited by edit-job.js (Bootstrap modal); this
				// handler belongs to the wp-admin job/estimate screens only.
				if (!document.body.classList.contains('wp-admin')) {
					return;
				}

				var $row = null;
				var $reveal = null;

				function revealOpen() {
					$reveal = $('#wcrbServiceRowReveal');
					if (!$reveal.length) {
						return;
					}
					if (window.jQuery && $(document).foundation) {
						$reveal.foundation('open');
					} else {
						$reveal.addClass('is-open').show();
					}
				}

				function revealClose() {
					if (!$reveal || !$reveal.length) {
						return;
					}
					if (window.jQuery && $(document).foundation) {
						$reveal.foundation('close');
					} else {
						$reveal.removeClass('is-open').hide();
					}
				}

				function message(text) {
					$('.wcrb-service-row-message').html(text ? '<div class="callout alert">' + text + '</div>' : '');
				}

				function rowValue(name) {
					return $row ? String($row.find('[name="' + name + '"]').val() || '') : '';
				}

				function fillDevices() {
					/*
					 * Select2 is bound to the row's own device dropdown (by the
					 * device sync in ajax_scripts.js), but the dialog's copy is a
					 * different element: it only ever holds plain options, so the
					 * value it shows is the value that gets saved.
					 */
					var $target = $('#wcrbServiceRowDevice').empty().append('<option value=""></option>');
					var $source = $row ? $row.find('select[name="wc_service_device[]"]').first() : $();

					$source.find('option').each(function () {
						$target.append($('<option>').val($(this).val()).text($(this).text()));
					});

					/*
					 * Copy the selection explicitly. Reading the <select>'s value
					 * was empty on rows whose list Select2 had just rebuilt, and
					 * the dialog then saved "no device" over the row's device.
					 */
					var selected = '';
					$source.find('option').each(function () {
						if (this.selected) {
							selected = String($(this).val() || '');
							return false;
						}
					});
					if (!selected && $source.length) {
						selected = String($source.val() || '');
					}

					$target.val(selected);
				}

				function syncFields() {
					var isOther = $('#wcrbServiceRowSelect').val() === '__other';
					$('.wcrb-service-name-wrap, .wcrb-service-type-wrap, .wcrb-service-hide-wrap').toggle(isOther);
					if (!isOther) {
						var $opt = $('#wcrbServiceRowSelect').find('option:selected');
						if ($opt.length) {
							$('#wcrbServiceRowCode').val($opt.attr('data-code') || '');
						}
					} else {
						$('#wcrbServiceRowCode').val('');
						$('#wcrbServiceRowHideInBooking').prop('checked', true);
					}
				}

				$(document).on('click', '.editmeservice-admin', function (e) {
					e.preventDefault();
					$row = $(this).closest('tr');

					message('');

					$('#wcrbServiceRowQty').val(rowValue('wc_service_qty[]') || '1');
					$('#wcrbServiceRowPrice').val(rowValue('wc_service_price[]') || '0');
					$('#wcrbServiceRowTax').val(rowValue('wc_service_tax[]'));
					$('#wcrbServiceRowCode').val($row.attr('data-service-code') || rowValue('wc_service_code[]'));
					$('#wcrbServiceRowName').val('');
					$('#wcrbServiceRowType').val('');
					$('.wcrb-service-name-wrap, .wcrb-service-type-wrap, .wcrb-service-hide-wrap').hide();
					$('#wcrbServiceRowHideInBooking').prop('checked', true);
					fillDevices();

					var currentId = String($row.attr('data-service-link') || rowValue('wc_service_id[]'));
					var rowName = $.trim($row.find('.wc_service_name_text').text() || '');
					var $select = $('#wcrbServiceRowSelect').empty()
						.append('<option value=""><?php echo esc_js( __( 'Loading…', 'computer-repair-shop' ) ); ?></option>')
						.prop('disabled', true);

					revealOpen();

					$.post(ajax_obj.ajax_url, {
						action: 'wcrb_get_services_editor_options',
						service_id: currentId,
						data_security: $('#wcrbServiceRowReveal').attr('data-nonce')
					}, null, 'json').done(function (res) {
						$select.empty().prop('disabled', false);
						$select.append(res && res.options ? res.options : '<option value="__other"><?php echo esc_js( __( 'Other (new service)', 'computer-repair-shop' ) ); ?></option>');

						var exists = false;
						$select.find('option').each(function () {
							if (String($(this).val()) === currentId) {
								exists = true;
							}
						});

						// Rows whose service left the catalog reopen as "Other" with
						// the saved name instead of silently reshaping the line.
						if (currentId && exists && String($row.attr('data-service-catalog')) === '1') {
							$select.val(currentId);
						} else {
							$('#wcrbServiceRowName').val(rowName);
							$select.val('__other');
						}
						syncFields();
					});
				});

				$(document).on('change', '#wcrbServiceRowSelect', syncFields);

				$(document).on('click', '#wcrbServiceRowUpdate', function () {
					var $btn = $(this).prop('disabled', true);
					var selected = $('#wcrbServiceRowSelect').val();
					var isOther = selected === '__other';
					var name = $.trim($('#wcrbServiceRowName').val() || '');
					var code = $.trim($('#wcrbServiceRowCode').val() || '');
					var deviceKey = String($('#wcrbServiceRowDevice').val() || '');

					message('');

					if (!$row || !$row.length || !selected) {
						message('<?php echo esc_js( __( 'Please select a service.', 'computer-repair-shop' ) ); ?>');
						$btn.prop('disabled', false);
						return;
					}
					if (isOther && !name) {
						message('<?php echo esc_js( __( 'Please enter the service name.', 'computer-repair-shop' ) ); ?>');
						$btn.prop('disabled', false);
						return;
					}

					function applyRow(serviceId, serviceName) {
						$.post(ajax_obj.ajax_url, {
							action: 'wcrb_admin_update_service_row',
							service: serviceId,
							service_name: serviceName,
							service_code: code,
							device_key: deviceKey,
							job_id: $('#post_ID').val() || '',
							qty: $('#wcrbServiceRowQty').val(),
							price: $('#wcrbServiceRowPrice').val(),
							tax: $('#wcrbServiceRowTax').val() || '',
							prices_inclu_exclu: $('#wc_prices_inclu_exclu').val() || ''
						}, null, 'json').done(function (res) {
							if (res && res.row) {
								var $new = $(res.row);
								var $device = $new.find('select[name="wc_service_device[]"]').first();
								if (deviceKey) {
									// Keep the value the row was already showing, even if it
									// is not among the job's devices any more.
									if (!$device.find('option').filter(function () {
										return String($(this).val()) === deviceKey;
									}).length) {
										$device.prepend($('<option>').val(deviceKey).text(deviceKey));
									}
									$device.val(deviceKey);
								}
								if ($device.hasClass('select2-hidden-accessible')) {
									$device.trigger('change.select2');
								}
								$row.replaceWith($new);
								revealClose();

								/*
								 * Totals are recalculated by my-admin.js, which binds a
								 * change event to the item table (the delete handler relies
								 * on the same bubble); wc_grand_total_calculations is local
								 * to ajax_scripts.js and cannot be called from here.
								 */
								$new.find('input[name="wc_service_qty[]"], input[name="wc_service_price[]"], select[name="wc_service_tax[]"]')
									.first().trigger('change');
							} else {
								message((res && res.message) ? res.message : '<?php echo esc_js( __( 'Something went wrong.', 'computer-repair-shop' ) ); ?>');
							}
						}).always(function () {
							$btn.prop('disabled', false);
						});
					}

					if (!isOther) {
						applyRow(selected, '');
						return;
					}

					var currentId = String($row.attr('data-service-link') || rowValue('wc_service_id[]'));
					$.post(ajax_obj.ajax_url, {
						action: 'wcrb_save_draft_service',
						service_name: name,
						service_code: code,
						service_type: $('#wcrbServiceRowType').val() || '',
						service_cost: $('#wcrbServiceRowPrice').val() || '',
						hide_in_booking: $('#wcrbServiceRowHideInBooking').is(':checked') ? '1' : '0',
						current_service_id: (String($row.attr('data-service-catalog')) === '1') ? currentId : '',
						data_security: $('#wcrbServiceRowReveal').attr('data-nonce')
					}, null, 'json').done(function (res) {
						if (res && res.service_id) {
							applyRow(res.service_id, res.name || name);
						} else {
							message((res && res.message) ? res.message : '<?php echo esc_js( __( 'Something went wrong.', 'computer-repair-shop' ) ); ?>');
							$btn.prop('disabled', false);
						}
					});
				});
			})(jQuery);
			</script>
			<?php
		}

		/**
		 * Same row markup as the front-end endpoint (single source of truth for the
		 * row shape), with the wp-admin Edit link in place of the front-end one.
		 */
		function ajax_update_row() {
			if ( ! wcrb_user_is_staff() ) {
				wp_send_json( array( 'row' => '' ) );
			}

			if ( ! function_exists( 'wcrb_build_service_row' ) ) {
				wp_send_json( array( 'row' => '' ) );
			}

			$device_key = isset( $_POST['device_key'] ) ? sanitize_text_field( wp_unslash( $_POST['device_key'] ) ) : '';

			$row = wcrb_build_service_row( array(
				'service'     => isset( $_POST['service'] ) ? intval( $_POST['service'] ) : 0,
				'name'        => isset( $_POST['service_name'] ) ? sanitize_text_field( wp_unslash( $_POST['service_name'] ) ) : '',
				'code'        => isset( $_POST['service_code'] ) ? sanitize_text_field( wp_unslash( $_POST['service_code'] ) ) : '',
				'qty'         => isset( $_POST['qty'] ) ? sanitize_text_field( wp_unslash( $_POST['qty'] ) ) : '1',
				'price'       => isset( $_POST['price'] ) ? sanitize_text_field( wp_unslash( $_POST['price'] ) ) : '0',
				'tax'         => isset( $_POST['tax'] ) ? sanitize_text_field( wp_unslash( $_POST['tax'] ) ) : '',
				'tax_mode'    => isset( $_POST['prices_inclu_exclu'] ) ? sanitize_text_field( wp_unslash( $_POST['prices_inclu_exclu'] ) ) : '',
				'context'     => 'admin',
				// Lets the new row list the job's devices with the edited row's
				// device + IMEI selected, instead of a device-less dropdown.
				'job_id'      => isset( $_POST['job_id'] ) ? intval( $_POST['job_id'] ) : 0,
				'device_key'  => $device_key,
			) );

			wp_send_json( array(
				'row'    => is_wp_error( $row ) ? '' : $row,
				'device' => $device_key,
				'message'=> is_wp_error( $row ) ? $row->get_error_message() : '',
			) );
			wp_die();
		}
	}

endif;

if ( ! isset( $WCRB_SERVICE_ROW_EDITOR ) ) {
	$WCRB_SERVICE_ROW_EDITOR = new WCRB_SERVICE_ROW_EDITOR();
}
