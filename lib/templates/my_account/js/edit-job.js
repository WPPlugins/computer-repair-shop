/**
 * RepairBuddy — Front-end Job Editor.
 *
 * Details tab interactivity (customer/technician selects, device rows) and the
 * Items & Services tab, which reuses the plugin's admin AJAX row generators
 * (parts with device pricing, Woo products, services, other items) and the
 * Notes tab. The main form is posted to wp-admin by the browser.
 */
(function ($) {
    'use strict';

    var cfg = window.wcrbJobEditor || {};
    var dirty = false;

    // Free version: attachments, appointments, adding notes, editing the customer and
    // the estimate → repair-job conversion are Pro. The server hides/disables those
    // controls and `wcrb_ajax.js` reveals the Pro notice; these guards are defence in
    // depth so a gated control can never reach its handler.
    // NB: wp_localize_script stringifies scalars, so a free install arrives as '' and a
    // licensed one as '1' — never as a real boolean.
    var isPro = (cfg.pro === undefined) ? true : (cfg.pro === true || cfg.pro === 1 || cfg.pro === '1');

    function markDirty() {
        dirty = true;
    }

    function isBlank(val) {
        return val === undefined || val === null || String(val).trim() === '';
    }

    function parseNum(v) {
        var n = parseFloat(v);
        return isNaN(n) ? 0 : n;
    }

    /*
     * Format an amount with the shop's currency settings, read from the hidden
     * inputs wc_cr_add_js_fields_for_currency_formating() prints on every my-account
     * page. Hard-coding `.toFixed(2)` and symbol-first is what produced the client's
     * `تومان1,000,000.00` on a 0-decimal, symbol-right install.
     *
     * `currency` is only a fallback symbol: the settings win so this matches the
     * printed invoice and the PHP formatter.
     */
    function formatMoney(amount, currency) {
        var value = parseFloat(amount);
        if (isNaN(value)) {
            value = 0;
        }

        var $decimals = $('#wc_cr_number_of_decimals');
        var decimals  = parseInt($decimals.val(), 10);
        decimals      = isNaN(decimals) || decimals < 0 ? 0 : decimals;

        var thousands  = $('#wc_cr_thousand_separator').val();
        thousands      = thousands === undefined || thousands === null ? ',' : thousands;
        var decimalSep = $('#wc_cr_decimal_separator').val();
        decimalSep     = decimalSep === undefined || decimalSep === null ? '.' : decimalSep;

        var symbol   = $('#wc_cr_selected_currency').val() || currency || '';
        var position = $('#wc_cr_currency_position').val() || 'left';

        var negative = value < 0;
        var fixed    = Math.abs(value).toFixed(decimals);
        var parts    = fixed.split('.');
        parts[0]     = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, thousands);

        var number = parts[0] + (parts.length > 1 ? decimalSep + parts[1] : '');
        if (negative) {
            number = '-' + number;
        }

        switch (position) {
            case 'right':
                return number + symbol;
            case 'right_space':
                return number + ' ' + symbol;
            case 'left_space':
                return symbol + ' ' + number;
            default:
                return symbol + number;
        }
    }

    function currentInclusive() {
        var $sel = $('select[name="wc_prices_inclu_exclu"]');
        if ($sel.length && $sel.val()) {
            return $sel.val() === 'inclusive';
        }
        var $box = $('.wcrb-items-totals');
        return String($box.data('inclusive')) === '1';
    }

    function recalcTotals() {
        var $boxes = $('.wcrb-items-totals');
        if (!$boxes.length) {
            return;
        }

        var inclusive = currentInclusive();
        // The editor renders the totals card twice (Details column + Overview rail),
        // so read the shared settings from whichever copy is visible, falling back
        // to the first one.
        var $box = $boxes.filter(':visible').first();
        if (!$box.length) {
            $box = $boxes.first();
        }
        var currency = $box.data('currency') || '';
        // Per-type totals + per-type tax, mirroring the backend job box rows.
        var totals = {
            products: 0, parts: 0, services: 0, extras: 0, tax: 0,
            products_tax: 0, parts_tax: 0, services_tax: 0, extras_tax: 0
        };

        $('.wcrb-items-body').each(function () {
            var type = $(this).data('item-type');
            $(this).find('tr.item-row').each(function () {
                var $r = $(this);
                var qty = parseNum($r.find('input[name$="_qty[]"]').val());
                var price = parseNum($r.find('input[name$="_price[]"]').val());
                var taxpct = parseNum($r.find('select[name$="_tax[]"]').val());
                var line = qty * price;
                var rowTax = inclusive ? line * taxpct / (100 + taxpct) : line * taxpct / 100;

                if (totals.hasOwnProperty(type)) {
                    totals[type] += line;
                }
                totals.tax += rowTax;
                if (totals.hasOwnProperty(type + '_tax')) {
                    totals[type + '_tax'] += rowTax;
                }

                $r.find('td[class$="tax_price"]').text(formatMoney(rowTax, currency));
                $r.find('td[class$="price_total"]').text(formatMoney(inclusive ? line : line + rowTax, currency));
            });
        });

        var lines = totals.products + totals.parts + totals.services + totals.extras;

        /*
         * The discount is whatever the server last saved (it is applied over AJAX,
         * not while typing), so the live recalc and a fresh page load agree.
         *
         * The discount applies to the BILL ONLY, exactly like the server: the
         * Parts / Services / Extras totals keep showing what was sold, and only the
         * tax (which shrinks with the taxable amount) and the grand total move.
         */
        var discount = parseNum($box.attr('data-server-discount'));
        if (discount < 0) {
            discount = 0;
        }
        if (discount > lines) {
            discount = lines;
        }

        var ratio = lines > 0 ? discount / lines : 0;
        var taxMode = $box.attr('data-server-taxmode') || 'before_tax';

        /*
         * Tax only falls in before-tax mode. In after-tax mode the discount is a
         * credit against an already-taxed bill, so the tax rows stay as they are.
         */
        if (ratio > 0 && taxMode !== 'after_tax') {
            ['products_tax', 'parts_tax', 'services_tax', 'extras_tax'].forEach(function (taxKey) {
                if (totals.hasOwnProperty(taxKey)) {
                    totals[taxKey] = totals[taxKey] * (1 - ratio);
                }
            });
        }

        var billAfterDiscount = lines - discount;
        var discountedTax = totals.products_tax + totals.parts_tax + totals.services_tax + totals.extras_tax;
        var grand = inclusive ? billAfterDiscount : billAfterDiscount + discountedTax;
        if (grand < 0) {
            grand = 0;
        }

        // Received comes from the server (payments), so it survives item edits.
        var received = parseNum($box.attr('data-server-grand')) - parseNum($box.attr('data-server-balance'));
        var balance = grand - received;

        // Paint every copy of the card so the visible one always matches.
        $boxes.each(function () {
            var $c = $(this);
            $c.find('[data-total="products"]').text(formatMoney(totals.products, currency));
            $c.find('[data-total="parts"]').text(formatMoney(totals.parts, currency));
            $c.find('[data-total="services"]').text(formatMoney(totals.services, currency));
            $c.find('[data-total="extras"]').text(formatMoney(totals.extras, currency));
            $c.find('[data-total="products_tax"]').text(formatMoney(totals.products_tax, currency));
            $c.find('[data-total="parts_tax"]').text(formatMoney(totals.parts_tax, currency));
            $c.find('[data-total="services_tax"]').text(formatMoney(totals.services_tax, currency));
            $c.find('[data-total="extras_tax"]').text(formatMoney(totals.extras_tax, currency));
            $c.find('[data-total="subtotal"]').text(formatMoney(lines, currency));
            $c.find('[data-total="discount"]').text(discount > 0 ? '-' + formatMoney(discount, currency) : formatMoney(0, currency));
            $c.find('[data-total="grand"]').text(formatMoney(grand, currency));
            $c.find('[data-total="received"]').text(formatMoney(received, currency));
            $c.find('[data-total="balance"]').text(formatMoney(balance, currency));
        });

        $('#wcrbSummaryTotal').text(formatMoney(grand, currency));
        $('#wcrbSummaryBalance').text(formatMoney(balance, currency));
    }

    function rowIsEmpty($row) {
        var empty = true;
        $row.find('input, select, textarea').each(function () {
            var $el = $(this);
            var val = $el.val();
            if ($el.is('select')) {
                if (!isBlank(val) && val !== 'All') {
                    empty = false;
                }
            } else if (!isBlank(val)) {
                empty = false;
            }
        });
        return empty;
    }

    function removeEmptyDeviceRows() {
        $('#wcrbDevicesBody .wcrb-device-row').each(function () {
            if (rowIsEmpty($(this))) {
                $(this).remove();
            }
        });
    }

    /**
     * Reserve a row's current device value before the shared list is rebuilt.
     * Returns null for the empty/first option, which must stay the placeholder.
     */
    function rememberDeviceValue($select) {
        if (!$select.length) {
            return null;
        }
        var value = $select.val();
        if (!value) {
            return null;
        }
        var $opt = $select.find('option').filter(function () {
            return String($(this).val()) === String(value);
        }).first();

        return { value: String(value), text: $opt.length ? $opt.text() : String(value) };
    }

    /**
     * Keep a device that an item row still points at after it was removed from the
     * Devices tab. Dropping it silently moved the line onto whatever device is
     * left, which mispriced it (and misattributed parts).
     */
    function ensureDeviceInList(entry) {
        if (!entry || !entry.value) {
            return;
        }
        cfg.job_devices = cfg.job_devices || [];
        var id = entry.value.split('_')[0];
        var known = $.grep(cfg.job_devices, function (d) {
            return String(d.value) === String(entry.value) || String(d.value).split('_')[0] === id;
        }).length;
        if (!known) {
            cfg.job_devices.push(entry);
        }
    }

    function populateDeviceSelect($row, selected) {
        var devices = cfg.job_devices || [];
        $row.find('select[name$="_device[]"]').each(function () {
            var $s = $(this);
            ensureSelect2($s);
            var cur = selected || $s.val() || '';

            if (devices.length) {
                $s.find('option').not(':first').remove();
                $.each(devices, function (i, d) {
                    $s.append($('<option>').val(d.value).text(d.text));
                });
            }

            if (cur) {
                // Exact match first: the same model can appear twice with different
                // serials, and picking the wrong one saved the wrong serial.
                var matched = '';
                var curId = String(cur).split('_')[0];
                $s.find('option').each(function () {
                    if (String($(this).val()) === String(cur)) {
                        matched = String($(this).val());
                        return false;
                    }
                });
                if (!matched) {
                    $s.find('option').each(function () {
                        var v = String($(this).val());
                        if (v.split('_')[0] === curId) {
                            matched = v;
                            return false;
                        }
                    });
                }
                if (matched) {
                    $s.val(matched);
                }
            } else if ($s.find('option').length > 1) {
                // Default to the last device (matches how service pricing resolves).
                $s.find('option').last().prop('selected', true);
            }

            if ($s.hasClass('select2-hidden-accessible')) {
                $s.trigger('change.select2');
            }
        });
    }

    /**
     * Rebuild cfg.job_devices from the Devices tab (the source of truth) and push
     * the list into every item-row device dropdown, keeping each row's selection.
     *
     * Previously the list was built once on page load, so a device added — or its
     * serial edited — afterwards never reached the Parts/Services/Extras rows.
     */
    function refreshJobDevices() {
        var previous = cfg.job_devices || [];
        var devices = [];
        var seen = {};

        $('#wcrbDevicesBody .wcrb-device-row').each(function () {
            var $row = $(this);
            var pid = String($row.find('select[name="device_post_id_html[]"]').val() || '').trim();
            if (!pid || pid === 'All') {
                return;
            }
            var serial = String($row.find('input[name="device_serial_id_html[]"]').val() || '').trim();
            var value = serial ? pid + '_' + serial : pid;

            var $opt = $row.find('select[name="device_post_id_html[]"] option').filter(function () {
                return String($(this).val()) === pid;
            }).first();
            var label = $opt.length ? $opt.text() : '';
            label = $.trim(String(label).replace(/\s*\([^)]*\)\s*$/, ''));
            var text = label + (serial ? ' (' + serial + ')' : '');

            // One entry per device + IMEI: the same model can be on the job twice
            // (two units, different serials) and each needs its own picker. Keyed
            // on device + serial so editing a row's serial replaces its entry.
            var valueKey = value;
            if (seen[valueKey]) {
                return;
            }
            seen[valueKey] = true;
            devices.push({ value: value, text: text, serial: serial });
        });

        // Devices created during this session (Added via the device modal) are not
        // in the Devices tab yet — keep them if a row needs one.
        $('.wcrb-items-body select[name$="_device[]"]').each(function () {
            var current = rememberDeviceValue($(this));
            if (!current) {
                return;
            }
            // Match the full device + serial value: the same model with another
            // IMEI is a different unit and must stay in the list.
            var present = $.grep(devices, function (d) {
                return String(d.value) === String(current.value);
            }).length || $.grep(previous, function (d) {
                return String(d.value) === String(current.value);
            }).length;
            if (!present) {
                devices.push(current);
                seen[current.value] = true;
            }
        });

        cfg.job_devices = devices;

        $('.wcrb-items-body select[name$="_device[]"]').each(function () {
            var $s = $(this);
            var keep = rememberDeviceValue($s);
            populateDeviceSelect($s.closest('tr'), keep ? keep.value : '');
            // Previously-selected devices that left the Devices tab stay selectable
            // on rows that still use them; new rows only offer the current devices.
            if (keep) {
                ensureSelectOption($s, keep);
            }
        });
    }

    function ensureSelectOption($select, entry) {
        if (!entry || !entry.value) {
            return;
        }
        var exists = false;
        $select.find('option').each(function () {
            if (String($(this).val()) === String(entry.value)) {
                exists = true;
            }
        });
        if (!exists) {
            $select.append($('<option>').val(entry.value).text(entry.text));
            $select.val(entry.value);
        }
        if ($select.hasClass('select2-hidden-accessible')) {
            $select.trigger('change.select2');
        }
    }

    /*
     * Rebuild the per-device Parts and Services pickers from the devices currently
     * on the Devices tab, so adding a model (or changing its IMEI) makes a new
     * dropdown appear there immediately — the same flow as the wp-admin screens.
     *
     * The server renders each picker (it knows device-specific prices/service
     * availability); this only places the returned blocks and re-initialises
     * Select2.
     */
    var devicePickersTimer = null;

    function refreshDevicePickers() {
        var $parts    = $('#wcrbPartsSelects');
        var $services = $('#wcrbServicesSelects');
        if (!$parts.length && !$services.length) {
            return;
        }

        var payload = {
            action: 'wcrb_job_editor_device_pickers',
            nonce: cfg.device_nonce,
            job_id: jobEditorId()
        };

        // Send the Devices tab rows (unsaved edits included) so the pickers match
        // what the user sees, not just what was last saved.
        $('#wcrbDevicesBody .wcrb-device-row').each(function () {
            var $row = $(this);
            var pid = String($row.find('select[name="device_post_id_html[]"]').val() || '').trim();
            if (!pid || pid === 'All') {
                return;
            }
            payload['device_post_id_html[]'] = payload['device_post_id_html[]'] || [];
            payload['device_serial_id_html[]'] = payload['device_serial_id_html[]'] || [];
            payload['device_post_id_html[]'].push(pid);
            payload['device_serial_id_html[]'].push(String($row.find('input[name="device_serial_id_html[]"]').val() || '').trim());
        });

        $.post(cfg.ajax_url, payload, null, 'json').done(function (res) {
            if (!res || !res.success || !res.data) {
                return;
            }
            applyDevicePickers($parts, res.data.parts);
            applyDevicePickers($services, res.data.services);
        });
    }

    function applyDevicePickers($container, html) {
        if (!$container.length || typeof html !== 'string') {
            return;
        }
        // A full redraw keeps the order identical to the device rows; the
        // previous content is never appended to (that produced duplicates).
        $container.html(html);
        $container.find('select.addrepairproducttolist, select.addrepairservicetolist').each(function () {
            ensureSelect2($(this));
        });
    }

    function scheduleDevicePickersRefresh() {
        if (devicePickersTimer) {
            window.clearTimeout(devicePickersTimer);
        }
        devicePickersTimer = window.setTimeout(refreshDevicePickers, 350);
    }

    function appendItemRow(type, rowHtml) {
        var $body = $('.wcrb-items-body[data-item-type="' + type + '"]');
        if (!$body.length) {
            return;
        }
        $body.append(rowHtml);
        populateDeviceSelect($body.children('tr').last());
        recalcTotals();
        markDirty();
    }

    function jobEditorId() {
        return $('.wcrb-job-editor').data('job-id') || 0;
    }

    // Raw device post id of the job's last device (falls back to the first),
    // used so services resolve device/brand/type pricing.
    function lastDevicePostId() {
        var devices = cfg.job_devices || [];
        if (!devices.length) {
            return '';
        }
        var value = String(devices[devices.length - 1].value || '');
        return value.split('_')[0];
    }

    // Identifier used by the save pipeline: device post id (+ serial when set).
    function deviceRowIdentifier($row) {
        var pid = String($row.find('select[name="device_post_id_html[]"]').val() || '').trim();
        var serial = String($row.find('input[name="device_serial_id_html[]"]').val() || '').trim();
        if (!pid || pid === 'All') {
            return '';
        }
        return serial ? pid + '_' + serial : pid;
    }

    // Rebuild the recently-used chips for a type (label kept by the container).
    function renderRecentChips(type, items) {
        var $box = $('.wcrb-recent-items[data-item-type="' + type + '"]');
        if (!$box.length || !items) {
            return;
        }
        $box.find('.wcrb-recent-chip').remove();
        $.each(items, function (i, item) {
            $('<button type="button">')
                .addClass('btn btn-sm btn-outline-secondary wcrb-recent-chip')
                .attr('data-type', type)
                .attr('data-id', item.id)
                .attr('data-label', item.label)
                .attr('data-device', item.device || '')
                .text(item.label)
                .appendTo($box);
        });
        $box.toggle(items.length > 0);
    }

    // Remember a catalog item for the current user (fire-and-forget).
    function recordRecentItem(type, id, label, device) {
        if (!id || !label) {
            return;
        }
        $.post(cfg.ajax_url, {
            action: 'wcrb_job_editor_record_recent',
            nonce: cfg.recent_nonce,
            item_type: type,
            item_id: id,
            item_label: label,
            device_id: device || ''
        }, null, 'json').done(function (res) {
            if (res && res.success && res.data && res.data.items) {
                renderRecentChips(type, res.data.items);
            }
        });
    }

    // Clean a dropdown option label. Prefers an explicit data-label
    // (used so the option can show a price without polluting the saved label).
    function optionLabel($select) {
        var $opt = $select.find('option:selected');
        var dataLabel = $opt.attr('data-label');
        if (dataLabel) {
            return dataLabel;
        }
        var text = $opt.text() || '';
        return $.trim(text.replace(/\s*\([^)]*\)\s*$/, '')).replace(/^[—\-]\s*/, '');
    }

    function initSelects($scope) {
        $scope.find('.wcrb-select2').each(function () {
            var $el = $(this);
            if ($el.hasClass('select2-hidden-accessible')) {
                return;
            }
            $el.select2({ width: '100%', placeholder: $el.data('placeholder') || '' });
        });

        $scope.find('.wcrb_select_customers').each(function () {
            var $el = $(this);
            if ($el.hasClass('select2-hidden-accessible')) {
                return;
            }
            $el.select2({
                width: '100%',
                ajax: {
                    url: cfg.ajax_url || window.ajaxurl,
                    dataType: 'json',
                    delay: 250,
                    data: function (params) {
                        return {
                            q: params.term,
                            security: $('input[name="wcrb_nonce_adrepairbuddy_field"]').first().val(),
                            action: 'wcrb_return_customer_data_select2'
                        };
                    },
                    processResults: function (data) {
                        var options = [];
                        if (data && data.length) {
                            $.each(data, function (index, item) {
                                options.push({ id: item[0], text: item[1] });
                            });
                        }
                        return { results: options };
                    },
                    cache: true
                },
                minimumInputLength: 3
            });
        });

        // WooCommerce product search (products mode).
        $scope.find('.wcrb-product-search').each(function () {
            var $el = $(this);
            if ($el.hasClass('select2-hidden-accessible')) {
                return;
            }
            $el.select2({
                width: '240px',
                placeholder: $el.data('placeholder') || '',
                ajax: {
                    url: cfg.ajax_url || window.ajaxurl,
                    dataType: 'json',
                    delay: 250,
                    data: function (params) {
                        return {
                            term: params.term,
                            action: 'woocommerce_json_search_products_and_variations',
                            security: $el.attr('data-security'),
                            exclude_type: $el.data('exclude_type'),
                            display_stock: $el.data('display_stock')
                        };
                    },
                    processResults: function (data) {
                        var terms = [];
                        if (data) {
                            $.each(data, function (id, text) {
                                terms.push({ id: id, text: text });
                            });
                        }
                        return { results: terms };
                    },
                    cache: true
                }
            });
        });

        // Native parts / services selects (device based).
        // Only pass a placeholder when we have one: an empty placeholder makes
        // Select2 render a blank box instead of falling back to the option text.
        $scope.find('.select-repair-products, .addrepairproducttolist, .addrepairservicetolist').each(function () {
            var $el = $(this);
            if ($el.hasClass('select2-hidden-accessible')) {
                return;
            }
            var opts = { width: '100%' };
            var label = $el.data('label');
            if (label) {
                opts.placeholder = label;
            }
            $el.select2(opts);
        });

        // Device dropdowns: the Devices tab row picker and the per-row device
        // columns used by the item rows (searchable).
        $scope.find('.wcrb-device-select, .thedevice_selecter_identity').each(function () {
            ensureSelect2($(this));
        });
    }

    // Make a <select> searchable with Select2 (safe to call repeatedly).
    function ensureSelect2($el) {
        if (!$el.length || !$.fn.select2 || $el.hasClass('select2-hidden-accessible')) {
            return;
        }
        var opts = { width: '100%' };
        var label = $el.data('label') || $el.data('placeholder');
        if (label) {
            opts.placeholder = label;
        }
        $el.select2(opts);
    }

    function bindEditorDirty() {
        if (!window.tinymce) {
            return;
        }

        /*
         * TinyMCE renders its content in an iframe, so the dashboard stylesheet cannot
         * reach it: the editable area stayed white with dark text in dark mode. Reading
         * the palette tokens and injecting them as the editor's content style keeps the
         * text area in step with the theme.
         */
        function paintEditor(ed) {
            /*
             * Editors that are still booting (TinyMCE creates the instance before its
             * iframe document exists) return null from getDoc(); touching that raised
             * "Cannot read properties of undefined (reading 'body')".
             */
            if (!ed || !ed.getDoc) {
                return;
            }
            var doc;
            try {
                doc = ed.getDoc();
            } catch (e) {
                return;
            }
            if (!doc || !doc.body) {
                return;
            }

            var cs = getComputedStyle(document.documentElement);
            var surface = (cs.getPropertyValue('--wcrb-surface') || '').trim();
            var ink = (cs.getPropertyValue('--wcrb-ink') || '').trim();
            if (!surface || !ink) {
                return;
            }
            var body = doc.body;
            body.style.backgroundColor = surface;
            body.style.color = ink;

            // Links inside the notes follow the brand instead of the default blue.
            var brand = (cs.getPropertyValue('--wcrb-brand') || '').trim();
            if (brand && doc.querySelectorAll) {
                Array.prototype.forEach.call(doc.querySelectorAll('a'), function (a) {
                    a.style.color = brand;
                });
            }
        }

        function hook(ed) {
            if (!ed || !ed.on) {
                return;
            }
            ed.on('change keyup undo redo', markDirty);
            ed.on('init', function () {
                paintEditor(ed);
            });
            paintEditor(ed);
        }

        if (window.tinymce.editors) {
            $.each(window.tinymce.editors, function (i, ed) {
                hook(ed);
            });
        }
        if (window.tinymce.on) {
            window.tinymce.on('AddEditor', function (e) {
                hook(e.editor);
            });
        }

        // Re-paint when the theme changes while the editor is open.
        document.addEventListener('wcrb:theme-changed', function () {
            if (window.tinymce.editors) {
                $.each(window.tinymce.editors, function (i, ed) {
                    paintEditor(ed);
                });
            }
        });
    }

    $(function () {
        var $form = $('#wcrbJobEditorForm');
        if (!$form.length) {
            return;
        }

        initSelects($form);
        bindEditorDirty();

        // ----- Active tab in the URL (survives reload and can be shared) -----
        function tabKeyFromElement(el) {
            var target = el ? String(el.getAttribute('data-bs-target') || '') : '';
            return target.replace('#wcrb-job-tab-', '');
        }

        function setTabUrl(key) {
            if (!window.history || !window.history.replaceState || !window.URL) {
                return;
            }
            try {
                var url = new URL(window.location.href);
                if (key) {
                    url.searchParams.set('wcrb_tab', key);
                } else {
                    url.searchParams.delete('wcrb_tab');
                }
                window.history.replaceState(window.history.state, '', url.toString());
            } catch (err) {
                // URL update is best-effort only.
            }
        }

        // The Items & Services editor is one DOM node, moved between the Overview
        // and the Items tab so it is editable on both without duplicating the
        // form fields (a duplicate would double every item row on save).
        function placeEditors(key) {
            // Items & Services editor: Overview <-> Items tab.
            var items = document.getElementById('wcrbItemsEditor');
            if (items && (key === 'details' || key === 'items')) {
                var itemsHost = document.querySelector('.wcrb-items-editor-host[data-host="' + ((key === 'details') ? 'overview' : 'items') + '"]');
                if (itemsHost && items.parentNode !== itemsHost) {
                    itemsHost.appendChild(items);
                }
            }

            // Devices editor: Overview <-> Devices tab.
            var devices = document.getElementById('wcrbDevicesEditor');
            if (devices && (key === 'details' || key === 'devices')) {
                var devicesHost = document.querySelector('.wcrb-devices-editor-host[data-host="' + ((key === 'details') ? 'overview' : 'devices') + '"]');
                if (devicesHost && devices.parentNode !== devicesHost) {
                    devicesHost.appendChild(devices);
                }
            }
        }

        var tabList = document.querySelector('.wcrb-job-tabs');
        if (tabList && tabList.addEventListener) {
            tabList.addEventListener('shown.bs.tab', function (e) {
                var key = tabKeyFromElement(e.target);
                if (key) {
                    setTabUrl(key);
                    placeEditors(key);
                }
            });
        }

        // Make sure a bare load reflects the active (server-rendered) tab in the URL.
        var activeTabBtn = document.querySelector('.wcrb-job-tabs .nav-link.active');
        var initialTab = activeTabBtn ? tabKeyFromElement(activeTabBtn) : 'details';
        if (initialTab) {
            setTabUrl(initialTab);
            placeEditors(initialTab);
        }

        // Overview "Manage" buttons: activate the matching tab (keeps the nav + URL in sync).
        $(document).on('click', '.wcrb-tab-jump', function (e) {
            e.preventDefault();
            var key = $(this).data('tab-target');
            var btn = document.getElementById('wcrb-job-tab-btn-' + key);
            if (btn && window.bootstrap && window.bootstrap.Tab) {
                window.bootstrap.Tab.getOrCreateInstance(btn).show();
                var pane = document.getElementById('wcrb-job-tab-' + key);
                if (pane && pane.scrollIntoView) {
                    pane.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            }
        });

        // Auto-dismiss the saved/error notices after a few seconds.
        $('.wcrb-auto-dismiss').each(function () {
            var $el = $(this);
            window.setTimeout(function () {
                $el.fadeOut(400, function () {
                    $el.remove();
                });
            }, 4000);
        });

        $form.on('input change', markDirty);

        // Warn before leaving with unsaved changes.
        $(window).on('beforeunload', function () {
            if (dirty) {
                return 'You have unsaved changes.';
            }
        });

        $(document).on('click', 'a[href]', function (e) {
            if (!dirty) {
                return;
            }
            if ($(this).attr('target') === '_blank') {
                return;
            }
            var href = $(this).attr('href') || '';
            if (href === '' || href.charAt(0) === '#' || href.indexOf('javascript:') === 0) {
                return;
            }
            if (!window.confirm('You have unsaved changes. If you leave this page, they will be lost. Leave anyway?')) {
                e.preventDefault();
                e.stopImmediatePropagation();
            }
        });

    /*
     * Discount editor in the totals card (Pro feature).
     *
     * Applying saves over AJAX and refreshes the totals card, the footer pills and
     * the sidebar in one go, so the job's figures always agree.
     */
    $(document).on('click', '.wcrb-discount-edit', function (e) {
        e.preventDefault();
        var $box = $(this).closest('.wcrb-items-totals');
        var $editor = $box.find('[data-discount-editor]');
        $editor.toggleClass('d-none');
        if (!$editor.hasClass('d-none')) {
            $editor.find('.wcrb-discount-input').trigger('focus').trigger('select');
            $editor.find('.wcrb-discount-msg').empty();
        }
    });

    $(document).on('click', '.wcrb-discount-cancel', function (e) {
        e.preventDefault();
        $(this).closest('[data-discount-editor]').addClass('d-none');
    });

    $(document).on('click', '.wcrb-discount-save', function (e) {
        e.preventDefault();
        saveDiscount($(this).closest('.wcrb-items-totals'), false);
    });

    $(document).on('click', '.wcrb-discount-clear', function (e) {
        e.preventDefault();
        var $box = $(this).closest('.wcrb-items-totals');
        $box.find('.wcrb-discount-input').val('0');
        saveDiscount($box, true);
    });

    // Enter in the amount field applies the discount.
    $(document).on('keydown', '.wcrb-discount-input', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            saveDiscount($(this).closest('.wcrb-items-totals'), false);
        }
    });

    function saveDiscount($box, clear) {
        if (!$box.length) {
            return;
        }

        var $editor = $box.find('[data-discount-editor]');
        var $msg    = $editor.find('.wcrb-discount-msg');
        var $save   = $editor.find('.wcrb-discount-save');

        var value = clear ? 0 : parseNum($editor.find('.wcrb-discount-input').val());
        var type  = $editor.find('.wcrb-discount-type').val() || 'fixed';
        var taxMode = $editor.find('.wcrb-discount-taxmode-input:checked').val() || 'before_tax';

        $save.prop('disabled', true);
        $msg.removeClass('text-danger text-success').text('');

        $.post(cfg.ajax_url, {
            action: 'wcrb_job_editor_save_discount',
            nonce: cfg.totals_nonce,
            job_id: jobEditorId(),
            discount: value,
            discount_type: type,
            discount_tax_mode: taxMode
        }, null, 'json').done(function (res) {
            if (!res || !res.success || !res.data) {
                $msg.addClass('text-danger').text((res && res.data && res.data.message) || (cfg.i18n && cfg.i18n.error) || 'Error');
                $save.prop('disabled', false);
                return;
            }

            var d = res.data;

            /*
             * The totals card is rendered twice (Details column and Overview rail).
             * Write the saved figures to every copy so both always agree, and keep
             * each copy's editor fields in sync with what the server stored.
             */
            $('.wcrb-items-totals').each(function () {
                var $c = $(this);
                $c.attr('data-server-discount', d.discount);
                $c.attr('data-server-grand', d.grand);
                $c.attr('data-server-balance', d.balance);
                $c.attr('data-server-taxmode', d.discount_tax_mode || 'before_tax');

                // The tax rows come back already reduced in before-tax mode.
                if (d.formatted && d.formatted.taxes) {
                    ['products_tax', 'parts_tax', 'services_tax', 'extras_tax'].forEach(function (k) {
                        if (d.formatted.taxes[k] !== undefined) {
                            $c.find('[data-total="' + k + '"]').text(d.formatted.taxes[k]);
                        }
                    });
                }

                $c.find('.wcrb-discount-input').val(d.discount_raw);
                $c.find('.wcrb-discount-type').val(d.discount_type);
                $c.find('.wcrb-discount-taxmode-input').each(function () {
                    this.checked = (this.value === (d.discount_tax_mode || 'before_tax'));
                });
            });

            recalcTotals();

            // Close both editors and clear any message.
            $('.wcrb-items-totals [data-discount-editor]').addClass('d-none');
            $save.prop('disabled', false);

            // The payments view is now stale.
            if (typeof refreshTotals === 'function') {
                refreshTotals();
            }
        }).fail(function () {
            $msg.addClass('text-danger').text((cfg.i18n && cfg.i18n.error) || 'Error');
            $save.prop('disabled', false);
        });
    }

    // Details tab — device rows.
    $(document).on('click', '#wcrbAddDeviceRow', function (e) {
            e.preventDefault();
            var tpl = document.getElementById('wcrbDeviceRowTemplate');
            if (!tpl) {
                return;
            }

            $('#wcrbDevicesBody').append($(tpl.content.cloneNode(true)));

            // The new row is appended at the bottom of a long table, so bring it
            // into view, flash it, and put the cursor in its first field. Without
            // this the button appears to do nothing.
            var $newRow = $('#wcrbDevicesBody .wcrb-device-row').last();

            ensureSelect2($newRow.find('.wcrb-device-select'));
            revealDeviceRow($newRow);
            markDirty();
        });

        /**
         * Scroll a device row into view, highlight it, and focus its first field.
         *
         * Also used when a device is picked from the customer's saved devices, so
         * every row-adding action looks the same to the user.
         *
         * @param {jQuery} $row The row that was just added.
         */
        function revealDeviceRow($row) {
            if (!$row || !$row.length) {
                return;
            }

            if ($row[0].scrollIntoView) {
                $row[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
            }

            // Restart the animation if the class is already present.
            $row.removeClass('wcrb-row-added');
            // Force a reflow so re-adding the class replays the highlight.
            void $row[0].offsetWidth;
            $row.addClass('wcrb-row-added');

            window.setTimeout(function () {
                $row.removeClass('wcrb-row-added');
            }, 2200);

            // Focus the serial input: the device dropdown is a Select2 widget and
            // opening its search on a fresh row would be more disruptive.
            var $focus = $row.find('input[name="device_serial_id_html[]"]');
            if (!$focus.length) {
                $focus = $row.find('input, select').first();
            }
            if ($focus.length && $focus[0].focus) {
                $focus[0].focus({ preventScroll: true });
            }
        }

        $(document).on('click', '.wcrb-remove-device-row', function (e) {
            e.preventDefault();
            $(this).closest('.wcrb-device-row').remove();
            refreshJobDevices();
            scheduleDeviceSave();
            scheduleDevicePickersRefresh();
            markDirty();
        });

        // Insert the (server-generated) evaluation row for a device row.
        // `show` opens it immediately; otherwise it stays hidden behind the button.
        function fetchEvalRow($row, show) {
            var id = deviceRowIdentifier($row);
            if (!id || $row.next('.evaluation-row').length) {
                return;
            }

            var $btn = $row.find('.toggle-eval-btn').prop('disabled', true);
            $.post(cfg.ajax_url, {
                action: 'wcrb_job_editor_device_eval_row',
                nonce: cfg.device_nonce,
                job_id: jobEditorId(),
                device_identifier: id
            }, null, 'json').done(function (res) {
                if (res && res.success && res.data && res.data.html) {
                    var $new = $(res.data.html);
                    $row.after($new);
                    if (show) {
                        $new.slideDown(150);
                    }
                    markDirty();
                } else if (show && res && res.data && res.data.message) {
                    window.alert(res.data.message);
                }
            }).fail(function () {
                if (show) {
                    window.alert((cfg.i18n && cfg.i18n.error) || 'Error');
                }
            }).always(function () {
                $btn.prop('disabled', false);
            });
        }

        // Make sure a device row has exactly one evaluation row, keyed to its
        // current device/serial (replaces a stale one when the identifier changed).
        function ensureEvalRow($row, show) {
            var id = deviceRowIdentifier($row);
            var $eval = $row.next('.evaluation-row');

            if (!id) {
                if ($eval.length) {
                    $eval.remove();
                }
                return;
            }
            if ($eval.length && String($eval.attr('data-device-identifier')) === id) {
                return;
            }
            if ($eval.length) {
                $eval.remove();
            }
            fetchEvalRow($row, show);
        }

        // Evaluation toggle: show/hide the row, or load it on demand.
        $(document).on('click', '.toggle-eval-btn', function (e) {
            e.preventDefault();
            var $row = $(this).closest('tr.wcrb-device-row');
            var $eval = $row.next('.evaluation-row');

            if ($eval.length) {
                $eval.slideToggle(150);
                return;
            }

            if (!deviceRowIdentifier($row)) {
                window.alert((cfg.i18n && cfg.i18n.select_device) || 'Select a device first.');
                return;
            }

            fetchEvalRow($row, true);
        });

        // ----- Devices tab: persist the device rows (silently) -----
        // When a device/serial is chosen the device rows are saved (device portion
        // only) WITHOUT reloading the section, so nothing the user is typing is
        // wiped. Each saved device then gets its hidden evaluation row.
        var deviceSaveTimer = null;

        function collectDevicePayload() {
            var payload = {};
            $('#wcrbDevicesBody .wcrb-device-row').each(function () {
                var $row = $(this);
                if (rowIsEmpty($row)) {
                    return;
                }
                $row.find('input[name$="_html[]"], select[name$="_html[]"]').each(function () {
                    var key = String($(this).attr('name') || '').replace(/\[\]$/, '');
                    if (!key) {
                        return;
                    }
                    if (!payload[key]) {
                        payload[key] = [];
                    }
                    var v = $(this).val();
                    payload[key].push(v === null || v === undefined ? '' : v);
                });
            });
            return payload;
        }

        function saveDevicesNow() {
            var payload = collectDevicePayload();
            if ($.isEmptyObject(payload)) {
                return; // Nothing but blank rows - don't touch the saved devices.
            }
            payload.action = 'wcrb_job_editor_save_devices';
            payload.nonce = cfg.device_nonce;
            payload.job_id = jobEditorId();

            // Persist the devices but DO NOT reload the section: replacing the card
            // would wipe anything the user is still typing. Instead we only add the
            // (hidden) evaluation row for each saved device.
            $.post(cfg.ajax_url, payload, null, 'json').done(function (res) {
                if (res && res.success) {
                    $('#wcrbDevicesBody .wcrb-device-row').each(function () {
                        var $row = $(this);
                        if (!rowIsEmpty($row)) {
                            ensureEvalRow($row, false);
                        }
                    });
                    // Devices are saved: redraw the Parts/Services pickers so the
                    // new model gets its own dropdowns.
                    refreshDevicePickers();
                }
            });
        }

        function scheduleDeviceSave() {
            if (deviceSaveTimer) {
                window.clearTimeout(deviceSaveTimer);
            }
            deviceSaveTimer = window.setTimeout(saveDevicesNow, 600);
        }

        $(document).on('change',
            '#wcrbDevicesBody select[name="device_post_id_html[]"], #wcrbDevicesBody input[name="device_serial_id_html[]"]',
            function () {
                // The item rows resolve prices from the device list, so it has to
                // follow the Devices tab immediately (not only after a save).
                refreshJobDevices();
                // Save silently (no reload) so in-progress input is never lost.
                scheduleDeviceSave();
                // Redraw the per-device Parts/Services pickers (after the save has
                // had a moment to land) so a newly added model gets its dropdowns.
                scheduleDevicePickersRefresh();
            });

        // Apply a customer panel payload (info + jobs + insights).
        function applyCustomerPanel(d) {
            if (!d) {
                return;
            }
            if (d.info_html !== undefined) {
                $('.wcrb-customer-info').html(d.info_html);
            }
            if (d.jobs_html !== undefined) {
                $('#wcrbCustomerJobs').html(d.jobs_html);
            }
            if (d.insights_html !== undefined) {
                $('#wcrbCustomerInsights').html(d.insights_html);
            }
        }

        // Refresh info + jobs + insights when the customer changes.
        function refreshCustomerPanel(customerId) {
            $.post(cfg.ajax_url, {
                action: 'wcrb_job_editor_customer_panel',
                nonce: cfg.customer_nonce,
                customer_id: customerId || 0,
                job_id: jobEditorId()
            }, null, 'json').done(function (res) {
                if (res && res.success && res.data) {
                    applyCustomerPanel(res.data);
                }
            });
        }

        // ----- Devices card: the selected customer's own devices -----
        // The card header offers the devices already registered to the customer;
        // picking one appends a pre-filled device row, exactly like "Add Model".
        var customerDevices = [];
        var customerDevicesRequest = 0;

        // A locked estimate (approved / rejected) is read-only: never add rows to it.
        var orderEditable = true;

        // The list is fetched per customer, so the control starts disabled (a click
        // on a still-empty list must not look like it did nothing).
        function setCustomerDevicePickerBusy(busy) {
            // Nothing to pick when the customer has no devices: stay disabled.
            var empty = !customerDevices.length;
            $('#wcrbCustomerDeviceSelect')
                .prop('disabled', busy || empty || !orderEditable)
                .closest('.wcrb-customer-devices-picker').toggleClass('wcrb-loading', busy);

            // On a free install the button stays clickable even with nothing to add:
            // the click is what explains what the Pro version offers.
            $('#wcrbAddCustomerDevice').prop('disabled', busy || !orderEditable || ( empty && isPro ));
        }

        // Show the card's Pro notice (free installs only; the markup is hidden).
        function showCustomerDevicesProNotice() {
            var $notice = $('#wcrbCustomerDevicesProNotice');
            if ($notice.length) {
                $notice.stop(true, true).slideDown(150);
            }
        }

        function setCustomerDevices(devices) {
            customerDevices = $.isArray(devices) ? devices : [];

            var $picker = $('#wcrbDevicesCard .wcrb-customer-devices-picker');
            var $select = $('#wcrbCustomerDeviceSelect');
            if (!$picker.length || !$select.length) {
                return;
            }

            // Nothing to offer for this customer (no devices registered, or the
            // default Walk-in customer while the store has not opted in): hide the
            // control. The empty state already tells the user to add a device.
            if (!customerDevices.length) {
                $picker.addClass('d-none');
                $select.find('option').not(':first').remove();
                $select.val('').trigger('change.select2');
                return;
            }

            var current = String($select.val() || '');
            var isOpen = $select.hasClass('select2-hidden-accessible') ? $select.select2('isOpen') : false;

            // Rebuild the options (the previous value is kept when it still exists).
            $select.find('option').not(':first').remove();
            $.each(customerDevices, function (i, d) {
                if (!d || !d.value) {
                    return;
                }
                $select.append($('<option>').val(String(d.value)).text(d.label || d.value));
            });

            $picker.removeClass('d-none');

            $select.val($select.find('option').filter(function () {
                return String($(this).val()) === current;
            }).length ? current : '');
            $select.trigger('change.select2');

            if (isOpen && $select.hasClass('select2-hidden-accessible')) {
                $select.select2('open');
            }
        }

        // Load the customer's devices for the Devices card picker.
        function refreshCustomerDevices(customerId) {
            if (!$('#wcrbDevicesCard').length) {
                return;
            }

            var requestId = ++customerDevicesRequest;
            $.post(cfg.ajax_url, {
                action: 'wcrb_job_editor_customer_devices',
                nonce: cfg.customer_nonce,
                customer_id: customerId || 0,
                job_id: jobEditorId()
            }, null, 'json').done(function (res) {
                // Out-of-order responses must not undo a newer customer choice.
                if (requestId !== customerDevicesRequest) {
                    return;
                }
                var data = (res && res.success && res.data) ? res.data : {};
                orderEditable = (data.editable === undefined) ? true : !!data.editable;
                setCustomerDevices(data.devices || []);
                applyOrderEditable();
            }).fail(function () {
                if (requestId === customerDevicesRequest) {
                    setCustomerDevicePickerBusy(false);
                }
            });
        }

        // The list is fetched per customer, so the picker starts disabled (a click
        // on a still-empty list must not look like it did nothing).
        setCustomerDevicePickerBusy(true);

        // Current job/estimate customer (the pickers share the "customer" name).
        function currentCustomerId() {
            return String($('.wcrb-customer-select').first().val() || '');
        }

        // Append a device row from a customer-device entry, filling every field
        // the row exposes (device, IMEI, Pin, note and any extra device fields).
        function appendCustomerDeviceRow(entry) {
            var tpl = document.getElementById('wcrbDeviceRowTemplate');
            if (!tpl || !entry || !entry.value) {
                return;
            }

            $('#wcrbDevicesBody').append($(tpl.content.cloneNode(true)));
            // Query the row from the DOM (a DocumentFragment is emptied after append).
            var $row = $('#wcrbDevicesBody .wcrb-device-row').last();
            var fields = entry.fields || {};
            var $device = $row.find('select[name="device_post_id_html[]"]');

            if (!$device.find('option').filter(function () {
                return String($(this).val()) === String(fields.device_post_id || entry.value);
            }).length && fields.device_post_id) {
                appendSelectOption($device, fields.device_post_id, entry.label);
            }

            $device.val(String(fields.device_post_id || entry.value));
            $row.find('input[name="device_serial_id_html[]"]').val(fields.device_serial_id || '');
            $row.find('input[name="device_login_html[]"]').val(fields.device_login || '');
            $row.find('input[name="device_note_html[]"]').val(fields.device_note || '');

            $.each(fields, function (key, value) {
                if (key === 'device_post_id' || key === 'device_serial_id' || key === 'device_login' || key === 'device_note') {
                    return;
                }
                $row.find('input[name="' + key + '_html[]"]').val(value);
            });

            ensureSelect2($device);

            var identifier = deviceRowIdentifier($row);
            $row.find('.toggle-eval-btn').attr('data-device-identifier', identifier);

            // Same follow-up as "Add Model": item pickers, evaluation row, silent save.
            revealDeviceRow($row);
            refreshJobDevices();
            ensureEvalRow($row, false);
            scheduleDeviceSave();
            scheduleDevicePickersRefresh();
            markDirty();
        }

        function applyOrderEditable() {
            // "Add Model" is job-only; a locked estimate must not grow either way.
            $('#wcrbAddDeviceRow').prop('disabled', !orderEditable).toggleClass('disabled', !orderEditable);
            setCustomerDevicePickerBusy(false);
        }

        // Picking a customer device appends it and resets the picker, so the same
        // device can be added again (a second unit with another IMEI).
        $(document).on('click', '#wcrbAddCustomerDevice', function (e) {
            e.preventDefault();

            // Pro gate: the picker itself is always shown (so users can see what the
            // feature offers), but adding is a Pro action. `wcrb_ajax.js` also slides
            // the same notice open via the `wcrb-pro-gated` class; this is the same
            // guard the other editor actions use.
            if (!isPro) {
                showCustomerDevicesProNotice();
                return;
            }

            if (!orderEditable || $(this).prop('disabled')) {
                return;
            }
            var $select = $('#wcrbCustomerDeviceSelect');
            var value = String($select.val() || '');
            if (!value) {
                return;
            }

            var entry = null;
            $.each(customerDevices, function (i, d) {
                if (d && String(d.value) === value) {
                    entry = d;
                    return false;
                }
            });
            if (!entry) {
                return;
            }

            appendCustomerDeviceRow(entry);

            $select.val('').trigger('change.select2');
        });

        // Keep the Devices card picker in step with the selected customer (page
        // load included, so a job that already has a customer offers its devices).
        $(function () {
            if ($('#wcrbDevicesCard').length) {
                refreshCustomerDevices(currentCustomerId());
            }
        });

        // Keep the Overview + Customer-tab pickers in sync (both share the
        // form field name "customer", so they must always hold the same value).
        function syncCustomerSelects(value) {
            $('.wcrb-customer-select').each(function () {
                var $s = $(this);
                if (String($s.val()) !== String(value)) {
                    if (!$s.find('option[value="' + value + '"]').length) {
                        var label = $('.wcrb-customer-select option[value="' + value + '"]').first().text();
                        $s.append($('<option>').val(value).text(label));
                    }
                    $s.val(value).trigger('change.select2');
                }
            });
        }

        $(document).on('change', '.wcrb-customer-select', function () {
            var v = $(this).val();
            // The card picker is re-queried below, so start it empty (a stale list
            // would still be selectable while the new customer's devices load).
            setCustomerDevices([]);
            setCustomerDevicePickerBusy(true);
            syncCustomerSelects(v);
            refreshCustomerPanel(v);
            // The Devices card offers the selected customer's own devices.
            refreshCustomerDevices(v);
        });

        // Add a new customer (no page reload; reuses the CRM creation logic).
        $(document).on('submit', '#wcrbAddCustomerForm', function (e) {
            e.preventDefault();

            var $form = $(this);
            var $btn = $('#wcrbSaveCustomer');
            var $err = $('#wcrbAddCustomerError').addClass('d-none').text('');
            var payload = { action: 'wcrb_job_editor_add_customer', nonce: cfg.customer_nonce, job_id: jobEditorId() };

            $.each($form.serializeArray(), function (i, f) {
                payload[f.name] = f.value;
            });

            $btn.prop('disabled', true);

            $.post(cfg.ajax_url, payload, null, 'json').done(function (res) {
                if (res && res.success && res.data && res.data.customer_id) {
                    var d = res.data;
                    $('.wcrb-customer-select').each(function () {
                        var $sel = $(this);
                        if ($sel.find('option[value="' + d.customer_id + '"]').length) {
                            $sel.val(d.customer_id);
                        } else {
                            $sel.append($('<option>').val(d.customer_id).text(d.label));
                            $sel.val(d.customer_id);
                        }
                        $sel.trigger('change.select2');
                    });

                    applyCustomerPanel(d);
                    refreshCustomerDevices(d.customer_id);

                    var el = document.getElementById('wcrbAddCustomerModal');
                    var modal = el && window.bootstrap ? window.bootstrap.Modal.getInstance(el) : null;
                    if (modal) {
                        modal.hide();
                    }
                    if ($form[0]) {
                        $form[0].reset();
                    }
                } else if (res && res.data && res.data.message) {
                    $err.text(res.data.message).removeClass('d-none');
                }
            }).fail(function () {
                $err.text((cfg.i18n && cfg.i18n.error) || 'Error').removeClass('d-none');
            }).always(function () {
                $btn.prop('disabled', false);
            });
        });

        // Edit customer: load fields for the selected customer when the modal opens.
        $(document).on('show.bs.modal', '#wcrbEditCustomerModal', function () {
            var cid = $('.wcrb-customer-select').first().val() || 0;
            var $err = $('#wcrbEditCustomerError').addClass('d-none').text('');
            $('#wcrbEditCustomerId').val(cid);

            if (!cid) {
                $('#wcrbEditCustomerFields').html('<div class="text-muted p-3">' + 'No customer selected.' + '</div>');
                return;
            }

            $('#wcrbEditCustomerFields').html('<div class="text-muted p-3">Loading…</div>');

            $.post(cfg.ajax_url, {
                action: 'wcrb_job_editor_customer_edit_fields',
                nonce: cfg.customer_nonce,
                customer_id: cid
            }, null, 'json').done(function (res) {
                if (res && res.success && res.data) {
                    $('#wcrbEditCustomerFields').html(res.data.fields_html);
                    // The fields arrive after the modal is shown, so format them now.
                    enhancePhoneInputs($('#wcrbEditCustomerFields'));
                } else {
                    $('#wcrbEditCustomerFields').empty();
                    $err.text((res && res.data && res.data.message) ? res.data.message : 'Error').removeClass('d-none');
                }
            }).fail(function () {
                $('#wcrbEditCustomerFields').empty();
                $err.text((cfg.i18n && cfg.i18n.error) || 'Error').removeClass('d-none');
            });
        });

        /**
         * Give a phone input the same formatting as the booking form.
         *
         * Uses intl-tel-input when the library is on the page (it is enqueued for
         * the editor), and does nothing when it is not, so the field still works as
         * a plain input. Safe to call repeatedly on the same field.
         *
         * @param {jQuery} $scope Element(s) containing the phone inputs.
         */
        function enhancePhoneInputs($scope) {
            if (!$scope || !$scope.length || !window.intlTelInput) {
                return;
            }

            $scope.find('input[type="tel"]').each(function () {
                var input = this;

                // Already initialised: leave the existing instance alone.
                if (window.intlTelInput.getInstance && window.intlTelInput.getInstance(input)) {
                    return;
                }

                var iti = window.intlTelInput(input, {
                    initialCountry: cfg.primaryCountry || 'us',
                    separateDialCode: true,
                    // The enqueued build (intlTelInputWithUtils) already bundles the
                    // utils, so no utilsScript is passed here.
                    uiTranslations: (document.documentElement.lang || 'en').split('-')[0]
                });

                if (iti && iti.promise) {
                    iti.promise.then(function () {
                        // Re-format whatever was pre-filled (edit) or typed (add).
                        if (input.value) {
                            iti.setNumber(input.value);
                            if (iti.isValidNumber()) {
                                input.value = iti.getNumber(window.intlTelInput.NUMBER_FORMAT.NATIONAL);
                            }
                        }
                    });
                }

                // Store the international form (matching the booking form) so the
                // saved value keeps its country prefix.
                $(input).on('countrychange', function () {
                    if (iti.isValidNumber()) {
                        input.value = iti.getNumber();
                    }
                });

                // Normalise once more on submit, before the value is serialised.
                $(input).closest('form').on('submit', function () {
                    if (iti.isValidNumber()) {
                        input.value = iti.getNumber();
                    }
                });
            });
        }

        // The Add Customer modal is rendered by the server, so format on open.
        $(document).on('shown.bs.modal', '#wcrbAddCustomerModal', function () {
            enhancePhoneInputs($(this));
        });

        // Save edited customer (no page reload).
        $(document).on('submit', '#wcrbEditCustomerForm', function (e) {
            e.preventDefault();

            if (!isPro) {
                // The Save button is not rendered on free installs; ignore a hand-made submit.
                return;
            }

            var $form = $(this);
            var $btn = $('#wcrbUpdateCustomer');
            var $err = $('#wcrbEditCustomerError').addClass('d-none').text('');
            var payload = { action: 'wcrb_job_editor_save_customer', nonce: cfg.customer_nonce, job_id: jobEditorId() };

            $.each($form.serializeArray(), function (i, f) {
                payload[f.name] = f.value;
            });

            $btn.prop('disabled', true);

            $.post(cfg.ajax_url, payload, null, 'json').done(function (res) {
                if (res && res.success && res.data) {
                    var d = res.data;
                    // Update the picker option label for this customer.
                    var cid = $('#wcrbEditCustomerId').val();
                    $('.wcrb-customer-select').each(function () {
                        var $sel = $(this);
                        if ($sel.find('option[value="' + cid + '"]').length) {
                            $sel.find('option[value="' + cid + '"]').text(d.label);
                        }
                        $sel.trigger('change.select2');
                    });

                    applyCustomerPanel(d);

                    // The customer's devices may have changed in the CRM editor.
                    refreshCustomerDevices(customerId);

                    var el = document.getElementById('wcrbEditCustomerModal');
                    var modal = el && window.bootstrap ? window.bootstrap.Modal.getInstance(el) : null;
                    if (modal) {
                        modal.hide();
                    }
                } else if (res && res.data && res.data.message) {
                    $err.text(res.data.message).removeClass('d-none');
                }
            }).fail(function () {
                $err.text((cfg.i18n && cfg.i18n.error) || 'Error').removeClass('d-none');
            }).always(function () {
                $btn.prop('disabled', false);
            });
        });

        // ----- Add New Technician / Part / Service -----

        function closeModal(selector) {
            var el = document.querySelector(selector);
            var modal = el && window.bootstrap ? window.bootstrap.Modal.getInstance(el) : null;
            if (modal) {
                modal.hide();
            }
        }

        // Declared as a function declaration so it is hoisted: the Devices card
        // helpers above use it before this point in the DOM-ready callback.
        function appendSelectOption($select, value, label) {
            if (!$select.length || value === undefined || value === null || value === '') {
                return;
            }
            if (!$select.find('option[value="' + value + '"]').length) {
                $select.append($('<option>').val(value).text(label || value));
            }
        }

        // Add Technician (managers). Reuses wc_post_customer with userrole=technician.
        $(document).on('submit', '#wcrbAddTechnicianForm', function (e) {
            e.preventDefault();
            var $form = $(this);
            var $btn = $('#wcrbSaveTechnician');
            var $err = $('#wcrbAddTechnicianError').addClass('d-none').text('');
            var payload = { action: 'wc_post_customer' };
            $.each($form.serializeArray(), function (i, f) { payload[f.name] = f.value; });

            $btn.prop('disabled', true);
            $.post(cfg.ajax_url, payload, null, 'json').done(function (res) {
                if (res && res.user_id) {
                    var label = res.optionlabel || res.label || ('#' + res.user_id);
                    // Add the new technician to every picker and select it (kept in sync).
                    $('.wcrb-technician-select').each(function () {
                        var $s = $(this);
                        if (!$s.find('option[value="' + res.user_id + '"]').length) {
                            $s.append($('<option>').val(res.user_id).text(label));
                        }
                        var vals = ($s.val() || []).map(String);
                        if (vals.indexOf(String(res.user_id)) === -1) {
                            vals.push(String(res.user_id));
                        }
                        $s.val(vals).trigger('change.select2');
                    });
                    closeModal('#wcrbAddTechnicianModal');
                    $form[0].reset();
                } else {
                    $err.text((res && res.message) ? res.message : ((cfg.i18n && cfg.i18n.error) || 'Error')).removeClass('d-none');
                }
            }).fail(function () {
                $err.text((cfg.i18n && cfg.i18n.error) || 'Error').removeClass('d-none');
            }).always(function () {
                $btn.prop('disabled', false);
            });
        });

        // Keep every technician picker in sync (only the named one submits, on the
        // Technicians tab, so a change on the Customer tab must mirror into it).
        function syncTechnicianSelects(values) {
            var norm = (values || []).map(String).sort().join(',');
            $('.wcrb-technician-select').each(function () {
                var $s = $(this);
                var cur = ($s.val() || []).map(String).sort().join(',');
                if (cur !== norm) {
                    $s.val(values).trigger('change.select2');
                }
            });
        }

        $(document).on('change', '.wcrb-technician-select', function () {
            syncTechnicianSelects($(this).val() || []);
        });

        // Add Part. Reuses wc_add_part_for_fly; appends the new part to every
        // device-scoped parts dropdown.
        $(document).on('submit', '#wcrbAddPartForm', function (e) {
            e.preventDefault();
            var $form = $(this);
            var $btn = $('#wcrbSavePart');
            var $err = $('#wcrbAddPartError').addClass('d-none').text('');
            var name = $.trim($form.find('input[name="part_partName"]').val() || '');
            var payload = { action: 'wc_add_part_for_fly' };
            $.each($form.serializeArray(), function (i, f) { payload[f.name] = f.value; });

            $btn.prop('disabled', true);
            $.post(cfg.ajax_url, payload, null, 'json').done(function (res) {
                if (res && res.part_id) {
                    $('.addrepairproducttolist').each(function () {
                        appendSelectOption($(this), res.part_id, name);
                    });
                    // Rebuild the per-device pickers so every device offers the new
                    // part (device availability/pricing is resolved server-side).
                    refreshDevicePickers();
                    closeModal('#wcrbAddPartModal');
                    $form[0].reset();
                } else {
                    $err.text((res && res.message) ? res.message : ((cfg.i18n && cfg.i18n.error) || 'Error')).removeClass('d-none');
                }
            }).fail(function () {
                $err.text((cfg.i18n && cfg.i18n.error) || 'Error').removeClass('d-none');
            }).always(function () {
                $btn.prop('disabled', false);
            });
        });

        // Add Service. Reuses wc_add_service_for_fly; appends the new service to
        // every service dropdown.
        $(document).on('submit', '#wcrbAddServiceForm', function (e) {
            e.preventDefault();
            var $form = $(this);
            var $btn = $('#wcrbSaveService');
            var $err = $('#wcrbAddServiceError').addClass('d-none').text('');
            var name = $.trim($form.find('input[name="service_serviceName"]').val() || '');
            var payload = { action: 'wc_add_service_for_fly' };
            $.each($form.serializeArray(), function (i, f) { payload[f.name] = f.value; });

            $btn.prop('disabled', true);
            $.post(cfg.ajax_url, payload, null, 'json').done(function (res) {
                if (res && res.service_id) {
                    $('.addrepairservicetolist').each(function () {
                        appendSelectOption($(this), res.service_id, name);
                    });
                    // Rebuild the per-device pickers so every device offers the new
                    // service (device availability/pricing is resolved server-side).
                    refreshDevicePickers();
                    closeModal('#wcrbAddServiceModal');
                    $form[0].reset();
                } else {
                    $err.text((res && res.message) ? res.message : ((cfg.i18n && cfg.i18n.error) || 'Error')).removeClass('d-none');
                }
            }).fail(function () {
                $err.text((cfg.i18n && cfg.i18n.error) || 'Error').removeClass('d-none');
            }).always(function () {
                $btn.prop('disabled', false);
            });
        });

        // Add Device. Reuses wc_add_device_for_manufacture; appends the new
        // catalog device to the device dropdowns and selects it.
        $(document).on('submit', '#wcrbAddDeviceForm', function (e) {
            e.preventDefault();
            var $form = $(this);
            var $btn = $('#wcrbSaveDevice');
            var $err = $('#wcrbAddDeviceError').addClass('d-none').text('');
            var name = $.trim($form.find('input[name="device_name"]').val() || '');
            var brand = $.trim($form.find('select[name="manufacture"] option:selected').text() || '');
            var payload = { action: 'wc_add_device_for_manufacture' };
            $.each($form.serializeArray(), function (i, f) { payload[f.name] = f.value; });

            $btn.prop('disabled', true);
            $.post(cfg.ajax_url, payload, null, 'json').done(function (res) {
                if (res && res.device_id) {
                    var label = (brand ? brand + ' | ' : '') + name;

                    $('#wcrbDevicesBody select[name="device_post_id_html[]"], #wcrbDeviceRowTemplate select[name="device_post_id_html[]"]').each(function () {
                        appendSelectOption($(this), res.device_id, label);
                    });

                    // Make it available to the item-row device dropdowns too.
                    cfg.job_devices = cfg.job_devices || [];
                    var known = $.grep(cfg.job_devices, function (d) {
                        return String(d.value || '').split('_')[0] === String(res.device_id);
                    }).length;
                    if (!known) {
                        cfg.job_devices.push({ value: String(res.device_id), text: label });
                    }

                    var $sel = $('#wcrbDevicesBody .wcrb-device-row').last().find('select[name="device_post_id_html[]"]');
                    if ($sel.length) {
                        $sel.val(String(res.device_id)).trigger('change');
                    }

                    closeModal('#wcrbAddDeviceModal');
                    $form[0].reset();
                } else {
                    $err.text((res && res.message) ? res.message : ((cfg.i18n && cfg.i18n.error) || 'Error')).removeClass('d-none');
                }
            }).fail(function () {
                $err.text((cfg.i18n && cfg.i18n.error) || 'Error').removeClass('d-none');
            }).always(function () {
                $btn.prop('disabled', false);
            });
        });

        // ----- Items & Services -----

        // Native part picked from a device-scoped select.
        $(document).on('change', '.addrepairproducttolist', function () {
            var $sel = $(this);
            var val = $sel.val();
            if (!val) {
                return;
            }
            var deviceId = String($sel.data('device-id') || '');
            // The picker belongs to one device + IMEI unit: bind the row to it.
            var deviceSerial = String($sel.attr('data-device-serial') || '');
            var deviceKey = (deviceSerial !== '') ? deviceId + '_' + deviceSerial : deviceId;
            var label = optionLabel($sel);

            $.post(cfg.ajax_url, {
                action: 'wc_update_parts_row',
                product: val,
                device_id: deviceId,
                job_id: jobEditorId(),
                prices_inclu_exclu: $('#wc_prices_inclu_exclu').val() || '',
                data_security: $sel.data('security')
            }, null, 'json').done(function (res) {
                if (res && res.row) {
                    appendItemRow('parts', res.row);
                    populateDeviceSelect($('.wcrb-items-body[data-item-type="parts"]').children('tr').last(), deviceKey);
                    recordRecentItem('parts', val, label, deviceId);
                }
            });

            $sel.val(null).trigger('change.select2');
        });

        // Woo product.
        $(document).on('click', '#wcrbAddProduct', function (e) {
            e.preventDefault();
            var $sel = $('#wcrbSelectProduct');
            var pid = $sel.val();
            if (!pid) {
                return;
            }
            var label = optionLabel($sel);
            $.post(cfg.ajax_url, {
                action: 'wc_update_parts_row',
                product: pid,
                product_type: 'woo',
                prices_inclu_exclu: $('#wc_prices_inclu_exclu').val() || ''
            }, null, 'json').done(function (res) {
                if (res && res.row) {
                    appendItemRow('products', res.row);
                    recordRecentItem('products', pid, label, '');
                }
            });
            $sel.val(null).trigger('change.select2');
        });

        // Service picked from a device-scoped select (auto-adds, like parts).
        $(document).on('change', '.addrepairservicetolist', function () {
            var $sel = $(this);
            var val = $sel.val();
            if (!val) {
                return;
            }
            var deviceId = String($sel.data('device-id') || '');
            // The picker belongs to one device + IMEI unit: bind the row to it.
            var deviceSerial = String($sel.attr('data-device-serial') || '');
            var deviceKey = (deviceSerial !== '') ? deviceId + '_' + deviceSerial : deviceId;
            var label = optionLabel($sel);

            $.post(cfg.ajax_url, {
                action: 'wc_update_services_row',
                service: val,
                devices: [{ value: deviceId }],
                prices_inclu_exclu: $('#wc_prices_inclu_exclu').val() || ''
            }, null, 'json').done(function (res) {
                if (res && res.row) {
                    appendItemRow('services', res.row);
                    if (deviceKey) {
                        populateDeviceSelect($('.wcrb-items-body[data-item-type="services"]').children('tr').last(), deviceKey);
                    }
                    recordRecentItem('services', val, label, '');
                }
            });

            $sel.val(null).trigger('change.select2');
        });

        // Recently-used chip: re-add an item through the same endpoints.
        $(document).on('click', '.wcrb-recent-chip', function (e) {
            e.preventDefault();
            var $chip = $(this);
            var type = $chip.data('type');
            var id = String($chip.data('id') || '');
            if (!id) {
                return;
            }
            var label = String($chip.data('label') || '');

            if (type === 'parts') {
                var deviceId = String($chip.data('device') || '');
                if (!deviceId) {
                    deviceId = String($('.addrepairproducttolist').first().data('device-id') || '');
                }
                if (!deviceId) {
                    window.alert((cfg.i18n && cfg.i18n.select_device) || 'Select a device first.');
                    return;
                }
                var security = $('.addrepairproducttolist').first().data('security') || '';
                $.post(cfg.ajax_url, {
                    action: 'wc_update_parts_row',
                    product: id,
                    device_id: deviceId,
                    prices_inclu_exclu: $('#wc_prices_inclu_exclu').val() || '',
                    data_security: security
                }, null, 'json').done(function (res) {
                    if (res && res.row) {
                        appendItemRow('parts', res.row);
                        populateDeviceSelect($('.wcrb-items-body[data-item-type="parts"]').children('tr').last(), deviceId);
                        recordRecentItem('parts', id, label, deviceId);
                    }
                });
            } else if (type === 'services') {
                var svcDevice = lastDevicePostId();
                $.post(cfg.ajax_url, {
                    action: 'wc_update_services_row',
                    service: id,
                    devices: [{ value: svcDevice }],
                    prices_inclu_exclu: $('#wc_prices_inclu_exclu').val() || ''
                }, null, 'json').done(function (res) {
                    if (res && res.row) {
                        appendItemRow('services', res.row);
                        if (svcDevice) {
                            populateDeviceSelect($('.wcrb-items-body[data-item-type="services"]').children('tr').last(), svcDevice);
                        }
                        recordRecentItem('services', id, label, '');
                    }
                });
            } else if (type === 'products') {
                $.post(cfg.ajax_url, {
                    action: 'wc_update_parts_row',
                    product: id,
                    product_type: 'woo',
                    prices_inclu_exclu: $('#wc_prices_inclu_exclu').val() || ''
                }, null, 'json').done(function (res) {
                    if (res && res.row) {
                        appendItemRow('products', res.row);
                        recordRecentItem('products', id, label, '');
                    }
                });
            }
        });

        // Other item.
        $(document).on('click', '#wcrbAddExtra', function (e) {
            e.preventDefault();
            $.post(cfg.ajax_url, { action: 'wc_update_extra_row', extra: 'yes' }, null, 'json').done(function (res) {
                if (res && res.row) {
                    appendItemRow('extras', res.row);
                }
            });
        });

        // ----- Edit a service row -----
        //
        // Re-points one saved row at another service (or a free-text "Other"
        // line saved as a draft) while keeping the row's device, qty, price and
        // tax. The dialog is only rendered by the front-end editor.
        var currentServiceRow = null;
        var currentServiceRowName = '';

        function editServiceModal() {
            var el = document.getElementById('wcrbEditServiceRowModal');
            return (el && window.bootstrap) ? window.bootstrap.Modal.getOrCreateInstance(el) : null;
        }

        function showServiceRowMessage(selector, text) {
            var $box = $(selector);
            $box.text(text || '');
            $box.toggleClass('d-none', !text);
        }

        function fillServiceDeviceSelect($row) {
            var $source = $row.find('select[name="wc_service_device[]"]');
            var $target = $('#wcrbEditServiceDevice').empty();
            $target.append('<option value=""></option>');

            $source.find('option').each(function () {
                $target.append($('<option>').val($(this).val()).text($(this).text()));
            });

            if (!$source.find('option').length) {
                $.each(cfg.job_devices || [], function (i, d) {
                    $target.append($('<option>').val(d.value).text(d.text));
                });
            }

            $target.val($source.val() || '');
        }

        $(document).on('click', '.editmeservice', function (e) {
            e.preventDefault();

            /*
             * Only this page's rows open this modal. The wp-admin job screen uses
             * the same link class for its own (Foundation) dialog, and a wp-admin
             * click matched this handler too — it prevented the default, found
             * no modal here and returned, so the admin dialog never opened.
             */
            if (!$(this).closest('.wcrb-job-editor').length) {
                return;
            }

            var $row = $(this).closest('tr');
            var $modal = $('#wcrbEditServiceRowModal');
            var modal = editServiceModal();
            if (!$modal.length || !modal) {
                return;
            }

            currentServiceRow = $row;

            showServiceRowMessage('#wcrbEditServiceRowError', '');
            showServiceRowMessage('#wcrbEditServiceRowNotice', '');

            // Qty / price / tax start from the row (Tax only when enabled).
            $('#wcrbEditServiceQty').val($row.find('input[name="wc_service_qty[]"]').val() || '1');
            $('#wcrbEditServicePrice').val($row.find('input[name="wc_service_price[]"]').val() || '0');
            $('#wcrbEditServiceTax').val($row.find('select[name="wc_service_tax[]"]').val() || '');

            fillServiceDeviceSelect($row);

            // Restore the row's own name even when its service left the catalog,
            // so opening the dialog never reshapes the line by itself.
            var rowName = $.trim($row.find('.wc_service_name_text').text() || '');
            currentServiceRowName = rowName;

            var currentId = String($row.find('input[name="wc_service_id[]"]').val() || '');
            $('#wcrbEditServiceCode').val(String($row.attr('data-service-code') || $row.find('input[name="wc_service_code[]"]').val() || ''));
            $('#wcrbEditServiceName').val('');
            $('#wcrbEditServiceNameWrap').addClass('d-none');
            $('#wcrbEditServiceSelect').empty().append('<option value="">' +
                ((cfg.i18n && cfg.i18n.loading) || 'Loading…') + '</option>').prop('disabled', true);

            modal.show();

            // Options load on open so services added during this session appear.
            $.post(cfg.ajax_url, {
                action: 'wcrb_get_services_editor_options',
                service_id: currentId,
                data_security: cfg.services_nonce || ''
            }, null, 'json').done(function (res) {
                var $sel = $('#wcrbEditServiceSelect').empty().prop('disabled', false);
                $sel.append(res && res.options ? res.options : '<option value="__other">' +
                    ((cfg.i18n && cfg.i18n.other) || 'Other') + '</option>');

                /*
                 * Rows whose service is gone from the catalog (deleted, or saved
                 * under a different name) start on "Other" with the saved name and
                 * not on whatever catalog service happened to be matched.
                 */
                var isCatalog = String($row.attr('data-service-catalog')) === '1';
                var exists = false;
                $sel.find('option').each(function () {
                    if (String($(this).val()) === currentId) {
                        exists = true;
                    }
                });

                if (currentId && exists && isCatalog) {
                    $sel.val(currentId);
                } else {
                    $('#wcrbEditServiceName').val(rowName);
                    $sel.val('__other');
                }
                $sel.trigger('change');
            }).fail(function () {
                $('#wcrbEditServiceSelect').empty()
                    .append('<option value="__other">' + ((cfg.i18n && cfg.i18n.other) || 'Other') + '</option>')
                    .val('__other').prop('disabled', false).trigger('change');
            });
        });

        function syncServiceEditFields() {
            var $sel = $('#wcrbEditServiceSelect');
            var isOther = $sel.val() === '__other';

            if (isOther) {
                // New name: no catalog row to take a code from, so start blank and
                // offer the same optional type as the "Add a new service" form.
                // "Hide from booking form" starts checked for every new service.
                $('#wcrbEditServiceNameWrap, #wcrbEditServiceTypeWrap, #wcrbEditServiceHideWrap').removeClass('d-none');
                $('#wcrbEditServiceHideInBooking').prop('checked', true);
                $('#wcrbEditServiceCode').first().val('');
                return;
            }

            $('#wcrbEditServiceNameWrap, #wcrbEditServiceTypeWrap, #wcrbEditServiceHideWrap').addClass('d-none');

            var $opt = $sel.find('option:selected');
            if ($opt.length && $opt.data('code') !== undefined) {
                $('#wcrbEditServiceCode').first().val($opt.data('code') || '');
            }
        }

        $(document).on('change', '#wcrbEditServiceSelect', syncServiceEditFields);

        $(document).on('submit', '#wcrbEditServiceRowForm', function (e) {
            e.preventDefault();

            var $row = currentServiceRow;
            var $btn = $('#wcrbUpdateServiceRow').prop('disabled', true);
            var selected = $('#wcrbEditServiceSelect').val();
            var isOther = selected === '__other';
            var name = $.trim($('#wcrbEditServiceName').val() || '');
            var code = $.trim($('#wcrbEditServiceCode').first().val() || '');
            var deviceKey = String($('#wcrbEditServiceDevice').val() || '');

            showServiceRowMessage('#wcrbEditServiceRowError', '');

            if (!$row || !$row.length || !selected) {
                showServiceRowMessage('#wcrbEditServiceRowError', (cfg.i18n && cfg.i18n.select_service) || 'Please select a service.');
                $btn.prop('disabled', false);
                return;
            }
            if (isOther && !name) {
                showServiceRowMessage('#wcrbEditServiceRowError', (cfg.i18n && cfg.i18n.service_name_required) || 'Please enter the service name.');
                $btn.prop('disabled', false);
                return;
            }

            function updateRow(serviceId, serviceName) {
                $.post(cfg.ajax_url, {
                    action: 'wcrb_update_service_row',
                    service: serviceId,
                    service_name: serviceName,
                    service_code: code,
                    device_key: deviceKey,
                    qty: $('#wcrbEditServiceQty').val(),
                    price: $('#wcrbEditServicePrice').val(),
                    tax: $('#wcrbEditServiceTax').val() || '',
                    prices_inclu_exclu: $('#wc_prices_inclu_exclu').val() || ''
                }, null, 'json').done(function (res) {
                    if (res && res.row) {
                        var $new = $(res.row);
                        populateDeviceSelect($new, deviceKey);
                        $row.replaceWith($new);
                        recalcTotals();
                        markDirty();
                        closeModal('#wcrbEditServiceRowModal');
                    } else {
                        showServiceRowMessage('#wcrbEditServiceRowError', (res && res.message) ? res.message : ((cfg.i18n && cfg.i18n.error) || 'Error'));
                    }
                }).fail(function () {
                    showServiceRowMessage('#wcrbEditServiceRowError', (cfg.i18n && cfg.i18n.error) || 'Error');
                }).always(function () {
                    $btn.prop('disabled', false);
                });
            }

            if (!isOther) {
                updateRow(selected, '');
                return;
            }

            /*
             * "Other": add the service to Services (published, like the "Add a new
             * service" form), then use its ID/title. A service one row created is
             * renamed in place, so a correction never leaves a stray duplicate.
             */
            var currentId = String($row.attr('data-service-link') || $row.find('input[name="wc_service_id[]"]').val() || '');
            $.post(cfg.ajax_url, {
                action: 'wcrb_save_draft_service',
                service_name: name,
                service_code: code,
                service_type: $('#wcrbEditServiceType').first().val() || '',
                service_cost: $('#wcrbEditServicePrice').val() || '',
                hide_in_booking: $('#wcrbEditServiceHideInBooking').is(':checked') ? '1' : '0',
                current_service_id: (String($row.attr('data-service-catalog')) === '1') ? currentId : '',
                data_security: cfg.services_nonce || ''
            }, null, 'json').done(function (res) {
                if (res && res.service_id) {
                    // Keep it selectable for the next edit in this session.
                    $('.addrepairservicetolist').each(function () {
                        appendSelectOption($(this), res.service_id, (code ? code + ' | ' : '') + (res.name || name));
                    });
                    updateRow(res.service_id, res.name || name);
                } else {
                    showServiceRowMessage('#wcrbEditServiceRowError', (res && res.message) ? res.message : ((cfg.i18n && cfg.i18n.error) || 'Error'));
                    $btn.prop('disabled', false);
                }
            }).fail(function () {
                showServiceRowMessage('#wcrbEditServiceRowError', (cfg.i18n && cfg.i18n.error) || 'Error');
                $btn.prop('disabled', false);
            });
        });

        // Remove an item row (admin rows use the .delme link).
        $(document).on('click', '.wcrb-items-table .delme', function (e) {
            e.preventDefault();
            $(this).closest('tr').remove();
            recalcTotals();
            markDirty();
        });

        // Live totals.
        $(document).on('input change',
            '.wcrb-items-body input[name$="_qty[]"], .wcrb-items-body input[name$="_price[]"], .wcrb-items-body select[name$="_tax[]"]',
            function () {
                recalcTotals();
            });

        $(document).on('change', '#wc_prices_inclu_exclu', recalcTotals);

        // Quick tax mode switch on the Items tab (mirrors the Order Information select).
        $(document).on('click', '.wcrb-tax-mode-toggle button', function () {
            var mode = $(this).data('tax-mode');
            var $sel = $('select[name="wc_prices_inclu_exclu"]');
            if ($sel.length) {
                $sel.val(mode);
            }
            $('.wcrb-tax-mode-toggle button').removeClass('active');
            $(this).addClass('active');
            $('.wcrb-tax-mode-toggle').attr('data-current', mode);
            markDirty();
            recalcTotals();
        });

        recalcTotals();

        // ----- Payments tab -----
        function reloadPaymentsList() {
            var $list = $('.wcrb-payments-list');
            if (!$list.length) {
                return;
            }
            $.post(cfg.ajax_url, {
                action: 'wcrb_job_editor_get_payments',
                nonce: cfg.payments_nonce,
                job_id: jobEditorId()
            }, null, 'json').done(function (res) {
                if (res && res.success && res.data && res.data.html !== undefined) {
                    $list.html(res.data.html);
                }
            });
        }

        function showPaymentMessage(html, type) {
            var cls = (type === 'error') ? 'alert-danger' : 'alert-info';
            $('.wcrb-payment-messages').html('<div class="alert ' + cls + '">' + html + '</div>');
        }

        // Refresh the footer totals (Total / Balance pills + items totals card)
        // from the server so committed changes (e.g. a new payment) show at once.
        function refreshTotals() {
            var $boxes = $('.wcrb-items-totals');
            if (!$boxes.length) {
                return;
            }
            $.post(cfg.ajax_url, {
                action: 'wcrb_job_editor_get_totals',
                nonce: cfg.totals_nonce,
                job_id: jobEditorId()
            }, null, 'json').done(function (res) {
                if (res && res.success && res.data) {
                    // Update every copy of the card so the visible one is correct.
                    $boxes.each(function () {
                        var $c = $(this);
                        $c.attr('data-server-grand', res.data.grand)
                          .attr('data-server-balance', res.data.balance)
                          .attr('data-server-discount', res.data.discount);
                    });
                    recalcTotals();
                }
            });
        }

        // Refresh the Job History list without a page reload.
        function refreshHistory() {
            var $list = $('#wcrbHistoryList');
            if (!$list.length) {
                return;
            }
            $.post(cfg.ajax_url, {
                action: 'wcrb_job_editor_get_history',
                nonce: cfg.history_refresh_nonce,
                job_id: jobEditorId()
            }, null, 'json').done(function (res) {
                if (res && res.success && res.data && res.data.html !== undefined) {
                    $list.html(res.data.html);
                }
            });
        }

        // Actions handled elsewhere (e.g. the shared Take Payment flow) that
        // should pull a fresh Job History afterwards.
        var historyActions = {
            'wcrb_add_job_note': true,
            'wcrb_job_editor_add_extra_field': true,
            'wcrb_job_editor_delete_extra_field': true,
            'wcrb_job_editor_add_appointment': true,
            'wcrb_add_expense': true,
            'wcrb_request_feedback': true
        };

        function requestAction(settings) {
            if (!settings || !settings.data) {
                return '';
            }
            if (typeof settings.data === 'string') {
                try {
                    return new URLSearchParams(settings.data).get('action') || '';
                } catch (err) {
                    return '';
                }
            }
            return settings.data.action || '';
        }

        $(document).ajaxSuccess(function (event, xhr, settings) {
            var action = requestAction(settings);
            if (action === 'wc_rb_add_payment_into_job') {
                // Reload by class: the shared Take Payment flow only refreshes the
                // Payments tab (it targets `.job_id_<id>`), so this keeps the
                // Overview payments list in sync too.
                reloadPaymentsList();
                refreshTotals();
                refreshHistory();
            } else if (action && historyActions[action]) {
                refreshHistory();
            }
        });

        // Toggle a payment's validity (Active / Inactive).
        $(document).on('click', '.wcrb-payment-validity', function (e) {
            e.preventDefault();
            var $el = $(this);
            var paymentId = $el.attr('data-payment-id');
            if (!paymentId) {
                return;
            }
            $.post(cfg.ajax_url, {
                action: 'wc_update_tax_or_status',
                recordID: paymentId,
                recordType: 'thePayment',
                data_security: $el.attr('data-security')
            }, null, 'json').done(function (res) {
                if (res && res.message) {
                    showPaymentMessage(res.message);
                }
                reloadPaymentsList();
                refreshTotals();
                refreshHistory();
            }).fail(function () {
                showPaymentMessage((cfg.i18n && cfg.i18n.error) || 'Error', 'error');
            });
        });

        // Generate an online (WooCommerce) payment link + QR code.
        // Bound by class: the button appears in the Overview card, the Payments tab
        // and the footer action bar, so an id would be duplicated.
        $(document).on('click', '.wcrb-generate-payment-link', function (e) {
            e.preventDefault();
            var $btn = $(this);
            $btn.prop('disabled', true);
            showPaymentMessage('<span class="spinner-border spinner-border-sm me-2"></span>' + ((cfg.i18n && cfg.i18n.saving) || 'Working…'));

            $.post(cfg.ajax_url, {
                action: 'wc_rb_generate_woocommerce_order',
                wcrb_submit_type: 'create_the_order',
                wcrb_job_id: $btn.attr('recordid'),
                wcrb_nonce_adrepairbuddy_field: $btn.attr('data-security')
            }, null, 'json').done(function (res) {
                var msg = (res && res.message) ? res.message : ((cfg.i18n && cfg.i18n.error) || 'Error');
                showPaymentMessage(msg);
                reloadPaymentsList();
            }).fail(function () {
                showPaymentMessage((cfg.i18n && cfg.i18n.error) || 'Error', 'error');
            }).always(function () {
                $btn.prop('disabled', false);
            });
        });

        // ----- Estimate actions (Convert to Repair Job / Send Estimate Email) -----
        function showEstimateMessage(html) {
            var $msg = $('.wcrb-estimate-action-msg');
            if (!$msg.length) {
                return;
            }
            $msg.html(html);
            window.setTimeout(function () { $msg.html(''); }, 6000);
        }

        function postEstimateAction($btn, action, submitType) {
            $btn.prop('disabled', true);
            showEstimateMessage('<span class="spinner-border spinner-border-sm me-2"></span>' + ((cfg.i18n && cfg.i18n.saving) || 'Working…'));

            $.post(cfg.ajax_url, {
                action: action,
                wcrb_submit_type: submitType,
                wcrb_estimate_id: $btn.attr('recordid'),
                wcrb_nonce_adrepairbuddy_field: $btn.attr('data-security')
            }, null, 'json').done(function (res) {
                var msg = (res && res.message) ? res.message : ((cfg.i18n && cfg.i18n.error) || 'Error');
                showEstimateMessage(msg);
            }).fail(function () {
                showEstimateMessage((cfg.i18n && cfg.i18n.error) || 'Error');
            }).always(function () {
                $btn.prop('disabled', false);
            });
        }

        $(document).on('click', '.wcrb-estimate-convert', function (e) {
            e.preventDefault();
            if (!isPro) {
                // Free install: the click is answered by the Pro notice instead.
                return;
            }
            postEstimateAction($(this), 'wcrb_generate_repair_order_from_estimate', 'create_the_order');
        });

        $(document).on('click', '.wcrb-estimate-email', function (e) {
            e.preventDefault();
            postEstimateAction($(this), 'wcrb_send_estimate_to_customer', 'send_the_email');
        });

        // ----- Submit -----
        $form.on('submit', function (e) {
            // Save through admin-ajax.php rather than posting to wp-admin/post.php.
            // wp-admin requires the `edit_posts` capability, which technicians do not
            // have, so the old form submit bounced them out to WooCommerce's account
            // page instead of saving.
            e.preventDefault();

            dirty = false;
            if (window.tinyMCE && typeof window.tinyMCE.triggerSave === 'function') {
                window.tinyMCE.triggerSave();
            }
            removeEmptyDeviceRows();

            // Remember the tab so the reload returns here instead of Details.
            var $activePane = $('.wcrb-job-tabs .nav-link.active').attr('data-bs-target');
            if ($activePane) {
                $('#wcrbActiveTab').val(String($activePane).replace('#wcrb-job-tab-', ''));
            }

            var $btn = $('#wcrbJobSaveBtn');
            if ($btn.prop('disabled')) {
                return;
            }

            var originalBtn = $btn.html();
            $btn.prop('disabled', true);
            if (cfg.i18n && cfg.i18n.saving) {
                $btn.html('<span class="spinner-border spinner-border-sm me-2"></span>' + cfg.i18n.saving);
            }

            var data = $form.serializeArray();
            data.push({ name: 'action', value: 'wcrb_job_editor_save_job' });
            // The localized save nonce, falling back to the per-job nonce the form
            // always renders (the endpoint accepts either) so the request never
            // goes out with an empty nonce.
            data.push({
                name: 'nonce',
                value: cfg.save_nonce || $form.find('input[name="wcrb_frontend_edit_nonce"]').val() || ''
            });
            data.push({ name: 'job_id', value: jobEditorId() });

            $.ajax({
                url: cfg.ajax_url,
                type: 'POST',
                data: $.param(data),
                dataType: 'json'
            }).done(function (res) {
                if (res && res.success) {
                    dirty = false;
                    var target = res.data && res.data.redirect ? res.data.redirect : null;
                    if (target) {
                        window.location.href = target;
                        return;
                    }
                    $btn.prop('disabled', false).html(originalBtn);
                } else {
                    var msg = (res && res.data && res.data.message) ? res.data.message : 'Could not save.';
                    $btn.prop('disabled', false).html(originalBtn);
                    window.alert(msg);
                }
            }).fail(function () {
                $btn.prop('disabled', false).html(originalBtn);
                window.alert('Could not save. Please try again.');
            });
        });

        // ----- Attachments tab -----
        var extraFiles = [];

        // Upload one file through the editor's existing upload endpoint and hand back
        // the same { url, filename } shape the media library path produces.
        function uploadExtraFile(file, cb) {
            var fd = new FormData();
            fd.append('action', 'wcrb_job_editor_upload_file');
            fd.append('nonce', cfg.extra_nonce || '');
            // The endpoint verifies job access, so the job id is mandatory here — without it
            // every user (admin included) got "You do not have permission to edit this job."
            fd.append('job_id', jobEditorId());
            fd.append('file', file);

            $.ajax({
                url: cfg.ajax_url,
                type: 'POST',
                data: fd,
                processData: false,
                contentType: false,
                dataType: 'json'
            }).done(function (res) {
                if (res && res.success && res.data && res.data.url) {
                    cb({ url: res.data.url, filename: res.data.name || res.data.url });
                } else if (res && res.data && res.data.message) {
                    $('#wcrbExtraFieldError').removeClass('d-none').text(res.data.message);
                }
            }).fail(function () {
                $('#wcrbExtraFieldError').removeClass('d-none').text('Upload failed.');
            });
        }

        // The picker itself is the real #wcrbExtraFieldFileInput field in the modal markup
        // (see render_extra_field_modal()); the media library is only used when the page
        // actually has it.

        function openMediaFrame(opts, onSelect) {
            if (!window.wp || !window.wp.media) {
                return;
            }
            var frame = window.wp.media({
                title: opts.title || '',
                button: { text: opts.button || 'Use File' },
                multiple: !!opts.multiple,
                library: { type: opts.type || '' }
            });
            frame.on('select', function () {
                onSelect(frame.state().get('selection'));
            });
            frame.open();
        }

        function renderExtraFiles() {
            var $c = $('#wcrbExtraFieldFiles').empty();
            extraFiles.forEach(function (f, i) {
                var $chip = $('<div class="d-flex justify-content-between align-items-center border rounded px-2 py-1 small"></div>');
                $chip.append($('<span class="text-truncate"></span>').text(f.filename || f.url));
                $chip.append($('<button type="button" class="btn btn-sm btn-link text-danger p-0 ms-2">&times;</button>').on('click', function () {
                    extraFiles.splice(i, 1);
                    renderExtraFiles();
                }));
                $c.append($chip);
            });
        }

        // Extra field file attachments. Uses the plain #wcrbExtraFieldFileInput field: the
        // core media modal renders on the front end on this setup but stays hidden
        // (it also triggers an aria-hidden/focus warning), so the native picker is the
        // reliable route. The upload still goes through the shared upload endpoint.
        $(document).on('click', '#wcrbExtraFieldAttach', function (e) {
            e.preventDefault();
            $('#wcrbExtraFieldFileInput').trigger('click');
        });

        $(document).on('change', '#wcrbExtraFieldFileInput', function () {
            var input = this;

            Array.prototype.forEach.call(input.files || [], function (file) {
                uploadExtraFile(file, function (extra) {
                    extraFiles.push(extra);
                    renderExtraFiles();
                });
            });

            input.value = '';
        });

        $(document).on('click', '#wcrbSaveExtraField', function (e) {
            e.preventDefault();
            var $btn = $(this);
            var $err = $('#wcrbExtraFieldError').addClass('d-none').text('');
            var jobId = $('.wcrb-job-editor').data('job-id');

            $btn.prop('disabled', true);

            $.post(cfg.ajax_url, {
                action: 'wcrb_job_editor_add_extra_field',
                nonce: cfg.extra_nonce,
                job_id: jobId,
                label: $('#wcrbExtraFieldLabel').val(),
                data: $('#wcrbExtraFieldData').val(),
                description: $('#wcrbExtraFieldDescription').val(),
                visibility: $('#wcrbExtraFieldVisibility').val(),
                date: $('#wcrbExtraFieldDate').val(),
                files: extraFiles.map(function (f) { return f.url; })
            }, null, 'json').done(function (res) {
                if (res && res.success) {
                    $('.wcrb-extra-items-list').html(res.data.html);
                    extraFiles = [];
                    renderExtraFiles();
                    $('#wcrbExtraFieldLabel, #wcrbExtraFieldData, #wcrbExtraFieldDescription').val('');
                    var el = document.getElementById('wcrbExtraFieldModal');
                    var modal = el && window.bootstrap ? window.bootstrap.Modal.getInstance(el) : null;
                    if (modal) {
                        modal.hide();
                    }
                } else if (res && res.data && res.data.message) {
                    $err.text(res.data.message).removeClass('d-none');
                }
            }).fail(function () {
                if (cfg.i18n && cfg.i18n.error) {
                    $err.text(cfg.i18n.error).removeClass('d-none');
                }
            }).always(function () {
                $btn.prop('disabled', false);
            });
        });

        $(document).on('click', '.wcrb-delete-extra-field', function (e) {
            e.preventDefault();
            if (!window.confirm('Delete this field/file?')) {
                return;
            }
            var jobId = $('.wcrb-job-editor').data('job-id');
            $.post(cfg.ajax_url, {
                action: 'wcrb_job_editor_delete_extra_field',
                nonce: cfg.extra_nonce,
                job_id: jobId,
                index: $(this).data('index')
            }, null, 'json').done(function (res) {
                if (res && res.success) {
                    $('.wcrb-extra-items-list').html(res.data.html);
                }
            });
        });

        // ----- Attachments dropzone (one label per batch) -----
        function flowUploadFile(file, jobId) {
            var fd = new FormData();
            fd.append('action', 'wcrb_job_editor_upload_file');
            fd.append('nonce', cfg.extra_nonce);
            fd.append('job_id', jobId);
            fd.append('file', file);
            return $.ajax({
                url: cfg.ajax_url,
                type: 'POST',
                data: fd,
                processData: false,
                contentType: false,
                dataType: 'json'
            });
        }

        function handleFlowFiles($zone, files) {
            if (!isPro || $zone.hasClass('wcrb-dropzone--locked')) {
                // Attachments are Pro: the dropzone stays visible but inert.
                return;
            }
            if (!files || !files.length) {
                return;
            }
            var $msg = $zone.find('.wcrb-dropzone-msg').removeClass('text-danger text-success text-muted').text('');
            var label = $.trim($zone.find('.wcrb-dropzone-label').val() || '');
            if (!label) {
                $msg.addClass('text-danger').text(cfg.i18n.dropzone_label || 'Please type a label before dropping files.');
                $zone.find('.wcrb-dropzone-label').trigger('focus');
                return;
            }

            var jobId = $zone.data('job-id') || $('.wcrb-job-editor').data('job-id');
            var list = Array.prototype.slice.call(files);
            var total = list.length;
            var done = 0;
            var urls = [];

            $msg.addClass('text-muted').text((cfg.i18n.dropzone_uploading || 'Uploading…') + ' 0 / ' + total);

            var chain = $.Deferred().resolve().promise();
            list.forEach(function (file) {
                chain = chain.then(function () {
                    return flowUploadFile(file, jobId).then(function (res) {
                        if (res && res.success && res.data && res.data.url) {
                            urls.push(res.data.url);
                        }
                        done++;
                        $msg.text((cfg.i18n.dropzone_uploading || 'Uploading…') + ' ' + done + ' / ' + total);
                    });
                });
            });

            chain.always(function () {
                if (!urls.length) {
                    $msg.removeClass('text-muted').addClass('text-danger').text(cfg.i18n.dropzone_failed || 'Upload failed. Please try again.');
                    return;
                }
                $msg.removeClass('text-muted text-danger').addClass('text-muted').text(cfg.i18n.dropzone_saving || 'Saving…');
                $.post(cfg.ajax_url, {
                    action: 'wcrb_job_editor_add_extra_field',
                    nonce: cfg.extra_nonce,
                    job_id: jobId,
                    label: label,
                    data: '',
                    description: '',
                    visibility: 'private',
                    files: urls
                }, null, 'json').done(function (res) {
                    if (res && res.success) {
                        $('.wcrb-extra-items-list').html(res.data.html);
                        $zone.find('.wcrb-dropzone-label').val('');
                        $msg.removeClass('text-muted text-danger').addClass('text-success').text(urls.length + ' ' + (cfg.i18n.dropzone_attached || 'file(s) attached.'));
                    } else {
                        $msg.removeClass('text-muted').addClass('text-danger').text((res && res.data && res.data.message) ? res.data.message : (cfg.i18n.dropzone_failed || 'Could not attach files.'));
                    }
                }).fail(function () {
                    $msg.removeClass('text-muted').addClass('text-danger').text(cfg.i18n.dropzone_failed || 'Could not attach files.');
                });
            });
        }

        $(document).on('click', '.wcrb-dropzone-area', function (e) {
            // The hidden file input lives inside this area, so triggering its
            // click bubbles back to this handler — guard against infinite recursion.
            if ($(e.target).is('input.wcrb-dropzone-input')) {
                return;
            }
            $(this).closest('.wcrb-dropzone').find('.wcrb-dropzone-input').trigger('click');
        });

        $(document).on('keydown', '.wcrb-dropzone-area', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                $(this).trigger('click');
            }
        });

        $(document).on('change', '.wcrb-dropzone-input', function () {
            handleFlowFiles($(this).closest('.wcrb-dropzone'), this.files);
            this.value = '';
        });

        $(document).on('dragover dragenter', '.wcrb-dropzone-area', function (e) {
            e.preventDefault();
            e.stopPropagation();
            $(this).addClass('is-dragover');
        });

        $(document).on('dragleave dragend drop', '.wcrb-dropzone-area', function (e) {
            e.preventDefault();
            e.stopPropagation();
            $(this).removeClass('is-dragover');
        });

        $(document).on('drop', '.wcrb-dropzone-area', function (e) {
            var dt = e.originalEvent && e.originalEvent.dataTransfer;
            if (dt && dt.files && dt.files.length) {
                handleFlowFiles($(this).closest('.wcrb-dropzone'), dt.files);
            }
        });

        // ----- History tab -----
        $(document).on('click', '#wcrbAddHistoryBtn', function (e) {
            e.preventDefault();
            var $btn = $(this);
            var $msg = $('#wcrbHistoryMsg').removeClass('text-danger text-success').text('');
            var jobId = $('.wcrb-job-editor').data('job-id');
            var note = $('#wcrbHistoryNote').val();

            if (isBlank(note)) {
                return;
            }

            $btn.prop('disabled', true);

            $.post(cfg.ajax_url, {
                action: 'wcrb_job_editor_add_history',
                nonce: cfg.history_nonce,
                job_id: jobId,
                note: note,
                type: $('#wcrbHistoryType').val(),
                email: $('#wcrbHistoryEmail').is(':checked') ? 'YES' : 'NO'
            }, null, 'json').done(function (res) {
                if (res && res.success) {
                    $('#wcrbHistoryList').html(res.data.html);
                    $('#wcrbHistoryNote').val('');
                    $msg.addClass('text-success').text(res.data.message);
                } else if (res && res.data && res.data.message) {
                    $msg.addClass('text-danger').text(res.data.message);
                }
            }).fail(function () {
                if (cfg.i18n && cfg.i18n.error) {
                    $msg.addClass('text-danger').text(cfg.i18n.error);
                }
            }).always(function () {
                $btn.prop('disabled', false);
            });
        });

        // ----- Appointments tab -----
        function loadApptSlots() {
            var date = $('#wcrbApptDate').val();
            var tech = $('select[name="wcrb_appt_technician_idadd"]').val() || '';
            var $time = $('#wcrbApptTime');

            if (!date) {
                $time.html('<option value="">' + (cfg.i18n && cfg.i18n.error ? 'Choose a date first' : 'Choose a date first') + '</option>');
                return;
            }

            $time.html('<option value="">Loading…</option>');

            $.post(cfg.ajax_url, {
                action: 'wcrb_get_available_time_slots',
                nonce: cfg.appt_slots_nonce,
                date: date,
                technician_id: tech
            }, null, 'json').done(function (res) {
                $time.empty().append('<option value="">Select Time</option>');
                if (res && res.success && res.data && res.data.time_slots && res.data.time_slots.length) {
                    $.each(res.data.time_slots, function (i, slot) {
                        $time.append($('<option>').val(slot.display).text(slot.display));
                    });
                } else {
                    var msg = (res && res.data && res.data.message) ? res.data.message : 'No time slots available';
                    $time.append($('<option value=""></option>').text(msg));
                }
            }).fail(function () {
                $time.html('<option value="">' + (cfg.i18n && cfg.i18n.error ? cfg.i18n.error : 'Error') + '</option>');
            });
        }

        $(document).on('change', '#wcrbApptDate, select[name="wcrb_appt_technician_idadd"]', loadApptSlots);

        $(document).on('click', '#wcrbSaveAppointment', function (e) {
            e.preventDefault();
            var $btn = $(this);
            var $err = $('#wcrbAppointmentError').addClass('d-none').text('');

            $btn.prop('disabled', true);

            $.post(cfg.ajax_url, {
                action: 'wcrb_job_editor_add_appointment',
                nonce: cfg.appt_nonce,
                job_id: $('#wcrbApptJob').val(),
                customer_id: $('#wcrbApptCustomer').val(),
                appointment_date: $('#wcrbApptDate').val(),
                appointment_time: $('#wcrbApptTime').val(),
                appointment_type: $('#wcrbApptType').val(),
                technician_idadd: $('select[name="wcrb_appt_technician_idadd"]').val(),
                duration_minutes: $('#wcrbApptDuration').val(),
                status: $('#wcrbApptStatus').val(),
                location_details: $('#wcrbApptLocation').val(),
                notes: $('#wcrbApptNotes').val()
            }, null, 'json').done(function (res) {
                if (res && res.success) {
                    $('#wcrbAppointmentsList').html(res.data.html);
                    var el = document.getElementById('wcrbAppointmentModal');
                    var modal = el && window.bootstrap ? window.bootstrap.Modal.getInstance(el) : null;
                    if (modal) {
                        modal.hide();
                    }
                } else if (res && res.data && res.data.message) {
                    $err.text(res.data.message).removeClass('d-none');
                }
            }).fail(function () {
                if (cfg.i18n && cfg.i18n.error) {
                    $err.text(cfg.i18n.error).removeClass('d-none');
                }
            }).always(function () {
                $btn.prop('disabled', false);
            });
        });

        // ----- Expenses tab -----
        $(document).on('click', '#wcrbSaveExpense', function (e) {
            e.preventDefault();
            var $btn = $(this);
            var $err = $('#wcrbExpenseError').addClass('d-none').text('');
            var jobId = $('.wcrb-job-editor').data('job-id');

            $btn.prop('disabled', true);

            $.post(cfg.ajax_url, {
                action: 'wcrb_add_expense',
                nonce: cfg.expense_nonce,
                job_id: jobId,
                expense_date: $('#wcrbExpenseDate').val(),
                category_id: $('#wcrbExpenseCategory').val(),
                description: $('#wcrbExpenseDescription').val(),
                amount: $('#wcrbExpenseAmount').val(),
                payment_method: $('#wcrbExpenseMethod').val(),
                payment_status: $('#wcrbExpenseStatus').val(),
                receipt_number: $('#wcrbExpenseReceipt').val(),
                expense_type: $('#wcrbExpenseType').val()
            }, null, 'json').done(function (res) {
                if (res && res.success) {
                    $.post(cfg.ajax_url, {
                        action: 'wcrb_job_editor_get_expenses',
                        nonce: cfg.expense_refresh_nonce,
                        job_id: jobId
                    }, null, 'json').done(function (r2) {
                        if (r2 && r2.success) {
                            $('#wcrbExpensesList').html(r2.data.html);
                        }
                    });
                    var el = document.getElementById('wcrbExpenseModal');
                    var modal = el && window.bootstrap ? window.bootstrap.Modal.getInstance(el) : null;
                    if (modal) {
                        modal.hide();
                    }
                    $('#wcrbExpenseDescription, #wcrbExpenseAmount, #wcrbExpenseReceipt').val('');
                } else if (res && res.data && res.data.message) {
                    $err.text(res.data.message).removeClass('d-none');
                }
            }).fail(function () {
                if (cfg.i18n && cfg.i18n.error) {
                    $err.text(cfg.i18n.error).removeClass('d-none');
                }
            }).always(function () {
                $btn.prop('disabled', false);
            });
        });

        // ----- Feedback tab -----
        $(document).on('click', '#wcrbRequestFeedback', function (e) {
            e.preventDefault();
            var $btn = $(this);
            var jobId = $btn.attr('recordid');

            if (!window.confirm('Send a feedback request to the customer?')) {
                return;
            }

            $btn.prop('disabled', true);

            $.post(cfg.ajax_url, {
                action: 'wcrb_request_feedback',
                data_security: cfg.review_nonce,
                recordID: jobId
            }, null, 'json').done(function (res) {
                if (res && res.message) {
                    window.alert(res.message);
                }
                $.post(cfg.ajax_url, {
                    action: 'wcrb_job_editor_get_feedback',
                    nonce: cfg.feedback_refresh_nonce,
                    job_id: jobId
                }, null, 'json').done(function (r2) {
                    if (r2 && r2.success) {
                        $('#wcrbFeedbackContent').html(r2.data.html);
                    }
                });
            }).fail(function () {
                if (cfg.i18n && cfg.i18n.error) {
                    window.alert(cfg.i18n.error);
                }
            }).always(function () {
                $btn.prop('disabled', false);
            });
        });

        // ----- Notes (Notes tab + Overview widget) -----
        // Both forms share the .wcrb-note-form wrapper; only the Overview widget has
        // the "email to customer" checkbox, so the flag is read per-form.
        $(document).on('click', '.wcrb-add-note-btn', function (e) {
            e.preventDefault();
            var $btn = $(this);
            var $form = $btn.closest('.wcrb-note-form');
            var note = $form.find('.wcrb-note-input').val();
            var email = $form.find('.wcrb-note-email').is(':checked') ? 'YES' : 'NO';
            var jobId = $('.wcrb-job-editor').data('job-id');

            if (isBlank(note)) {
                return;
            }

            $btn.prop('disabled', true);

            $.post(cfg.ajax_url, {
                action: 'wcrb_add_job_note',
                nonce: cfg.notes_nonce,
                job_id: jobId,
                note: note,
                email: email
            }).done(function (res) {
                if (res && res.success) {
                    $form.find('.wcrb-note-input').val('');
                    $form.find('.wcrb-note-email').prop('checked', false);
                    if (res.data && res.data.html !== undefined) {
                        // Refresh every notes list (Notes tab + Overview).
                        $('.wcrb-job-notes-list').html(res.data.html);
                    }
                } else if (res && res.data && res.data.message) {
                    window.alert(res.data.message);
                }
            }).fail(function () {
                if (cfg.i18n && cfg.i18n.error) {
                    window.alert(cfg.i18n.error);
                }
            }).always(function () {
                $btn.prop('disabled', false);
            });
        });
    });
})(jQuery);
