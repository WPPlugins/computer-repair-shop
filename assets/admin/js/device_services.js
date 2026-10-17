(function ($) {
    "use strict";

    $(function () {
        var L = crs_ajax_obj.labels || {};

        function esc(s) {
            return $('<div>').text(s === null || s === undefined ? '' : s).html();
        }

        function post(data, success, fail) {
            data.nonce = crs_ajax_obj.nonce;
            $.post(crs_ajax_obj.ajax_url, data).done(function (r) {
                if (r && r.success) {
                    if (success) { success(r.data || {}); }
                } else {
                    var msg = (r && r.data && r.data.message) ? r.data.message : L.error;
                    if (fail) { fail(msg); } else { alert(msg); }
                }
            }).fail(function () {
                if (fail) { fail(L.error); } else { alert(L.error); }
            });
        }

        /* =============================================================
           SAVE PROGRESS (shown below the editor's save button)
           ============================================================= */
        var saving = false;
        var FREE_BATCH_LIMIT = 50;

        function progressEl() {
            var $body = $('#crs-ws-editor-body');
            if (!$body.length) { return $(); }

            var $existing = $body.find('.crs-save-progress');
            if ($existing.length) { return $existing; }

            var $p = $(
                '<div class="crs-save-progress" aria-hidden="true">' +
                '<div class="crs-save-progress-track"><div class="crs-save-progress-bar"></div></div>' +
                '<span class="crs-save-progress-text"></span>' +
                '</div>'
            );

            var $foot = $body.find('.crs-editor-foot');
            if ($foot.length) {
                $foot.after($p);
            } else {
                $body.append($p);
            }

            return $p;
        }

        function progressIndeterminate(msg) {
            var $p = progressEl();
            if (!$p.length) { return; }
            $p.addClass('is-active is-indeterminate');
            $p.find('.crs-save-progress-bar').css('width', '');
            $p.find('.crs-save-progress-text').text(msg || L.saving || 'Saving...');
        }

        function progressSet(done, total) {
            var $p = progressEl();
            if (!$p.length) { return; }
            var pct = total > 0 ? Math.round((done / total) * 100) : 0;
            $p.addClass('is-active').removeClass('is-indeterminate');
            $p.find('.crs-save-progress-bar').css('width', pct + '%');
            $p.find('.crs-save-progress-text').text(
                (L.saving_percent || 'Saving %1$d / %2$d (%3$d%%)')
                    .replace('%1$d', done)
                    .replace('%2$d', total)
                    .replace('%3$d', pct)
            );
        }

        function progressHide() {
            var $p = progressEl();
            if (!$p.length) { return; }
            $p.removeClass('is-active is-indeterminate');
            $p.find('.crs-save-progress-bar').css('width', '0%');
            $p.find('.crs-save-progress-text').text('');
        }

        /* =============================================================
           MANAGE ITEMS TOGGLE
           ============================================================= */
        $(document).on('click', '.crs-manage-toggle', function () {
            $(this).next('.crs-manage-body').slideToggle(150);
        });

        /* =============================================================
           WORKSPACE STATE
           ============================================================= */
        var state = {
            view: 'device',   // device | service
            page: 1,
            selected: 0,
            editorFilter: ''
        };

        function $listBody() { return $('#crs-ws-list-body'); }
        function $editorBody() { return $('#crs-ws-editor-body'); }

        function setView(view) {
            state.view = (view === 'service') ? 'service' : 'device';
            state.selected = 0;
            state.page = 1;
            state.editorFilter = '';

            $('#crs-view-device, #crs-view-service').addClass('secondary').removeClass('active');
            $('#crs-view-' + state.view).removeClass('secondary').addClass('active');

            if (state.view === 'service') {
                $('#crs-ws-device-filters').hide();
                $('#crs-ws-service-filters').show();
                $('#crs-ws-search').attr('placeholder', L.search_services || 'Search services...');
            } else {
                $('#crs-ws-service-filters').hide();
                $('#crs-ws-device-filters').show();
                $('#crs-ws-search').attr('placeholder', L.search_devices || 'Search...');
            }

            showEditorEmpty();
            loadList(1);
        }

        function showEditorEmpty() {
            $editorBody().html('<div class="crs-ws-empty"><span class="dashicons dashicons-list-view"></span> <span>' + esc(L.select_item) + '</span></div>');
        }

        /* =============================================================
           LEFT LIST
           ============================================================= */
        function loadList(page) {
            state.page = page || 1;

            var data = {
                action: (state.view === 'service') ? 'crs_get_services' : 'crs_get_devices',
                page: state.page,
                search: $('#crs-ws-search').val()
            };

            if (state.view === 'service') {
                data.service_type = $('#crs-ws-service-type').val();
            } else {
                data.device_type = $('#crs-ws-device-type').val();
                data.device_brand = $('#crs-ws-device-brand').val();
            }

            $listBody().html('<div class="crs-ws-loading"><div class="spinner is-active"></div></div>');

            post(data, function (resp) {
                $listBody().html(resp.rows || '');
                renderListPagination(state.page, resp.total_pages || 1);
                if (state.selected) {
                    $listBody().find('.crs-ws-item[data-id="' + state.selected + '"]').addClass('active');
                }
            });
        }

        function renderListPagination(current, total) {
            var $wrap = $('#crs-ws-list-pagination');
            if (total <= 1) {
                $wrap.empty();
                return;
            }

            var first = (current <= 1) ? ' disabled' : '';
            var last = (current >= total) ? ' disabled' : '';

            var html = '<span class="pagination-links">';
            html += '<a href="#" class="first-page button' + first + ' crs-ws-page" data-page="1" aria-hidden="true">&laquo;</a> ';
            html += '<a href="#" class="prev-page button' + first + ' crs-ws-page" data-page="' + (current - 1) + '" aria-hidden="true">&lsaquo;</a> ';
            html += '<span class="paging-input"><span class="tablenav-paging-text">' + current + ' ' + (L.of || 'of') + ' <span class="total-pages">' + total + '</span></span></span> ';
            html += '<a href="#" class="next-page button' + last + ' crs-ws-page" data-page="' + (current + 1) + '" aria-hidden="true">&rsaquo;</a> ';
            html += '<a href="#" class="last-page button' + last + ' crs-ws-page" data-page="' + total + '" aria-hidden="true">&raquo;</a>';
            html += '</span>';

            $wrap.html(html);
        }

        // Select a device or service. The service base-price field stays clickable.
        $(document).on('click', '.crs-ws-item', function (e) {
            if ($(e.target).closest('.crs-ws-item-base').length) { return; }
            selectItem(parseInt($(this).attr('data-id'), 10) || 0);
        });

        function selectItem(id) {
            id = parseInt(id, 10) || 0;
            if (!id) { return; }
            state.selected = id;
            state.editorFilter = '';

            $listBody().find('.crs-ws-item').removeClass('active');
            $listBody().find('.crs-ws-item[data-id="' + id + '"]').addClass('active');

            updateUrl();

            $editorBody().html(
                '<div class="crs-editor-filterbar"></div>' +
                '<div class="crs-editor-content"><div class="crs-ws-loading"><div class="spinner is-active"></div></div></div>'
            );
            buildEditorFilterbar();
            loadEditor();
        }

        function buildEditorFilterbar() {
            var $bar = $editorBody().find('.crs-editor-filterbar');
            var html = '';

            if (state.view === 'service') {
                html += '<label>' + esc(crs_ajax_obj.device_labels.device_type_plural) + '</label>';
                html += '<select class="crs-editor-filter"><option value="">' + esc(L.all_types) + '</option>';
                $.each(crs_ajax_obj.device_types || {}, function (id, name) {
                    html += '<option value="' + id + '">' + esc(name) + '</option>';
                });
                html += '</select>';
            } else {
                html += '<label>' + esc(L.service_type_all) + '</label>';
                html += '<select class="crs-editor-filter"><option value="">' + esc(L.service_type_all) + '</option>';
                $.each(crs_ajax_obj.service_types || {}, function (id, name) {
                    html += '<option value="' + id + '">' + esc(name) + '</option>';
                });
                html += '</select>';
            }

            $bar.html(html);
        }

        function loadEditor() {
            var $content = $editorBody().find('.crs-editor-content');
            if (!$content.length) { return; }

            var data = (state.view === 'service')
                ? { action: 'crs_get_service_scope_tree', service_id: state.selected, device_type: state.editorFilter }
                : { action: 'crs_get_device_service_tree', device_id: state.selected, service_type: state.editorFilter };

            $content.html('<div class="crs-ws-loading"><div class="spinner is-active"></div></div>');

            post(data, function (resp) {
                $content.html(resp.html || '');
            }, function (msg) {
                $content.html('<div class="callout alert">' + esc(msg) + '</div>');
            });
        }

        /* =============================================================
           EVENTS: LIST
           ============================================================= */
        $(document).on('click', '#crs-view-device', function () { setView('device'); });
        $(document).on('click', '#crs-view-service', function () { setView('service'); });

        $(document).on('click', '.crs-ws-page', function (e) {
            e.preventDefault();
            if ($(this).hasClass('disabled')) { return; }
            loadList($(this).data('page'));
        });

        var searchTimer = null;
        $(document).on('keyup', '#crs-ws-search', function () {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(function () { loadList(1); }, 300);
        });
        $(document).on('change', '#crs-ws-device-type, #crs-ws-device-brand, #crs-ws-service-type', function () {
            loadList(1);
        });

        $(document).on('change', '.crs-editor-filter', function () {
            state.editorFilter = $(this).val();
            loadEditor();
        });

        /* =============================================================
           SAVE: SERVICE BASE PRICE (list row)
           ============================================================= */
        $(document).on('click', '.crs-ws-save-base', function (e) {
            e.stopPropagation();
            var $btn = $(this);
            var $input = $btn.closest('.crs-ws-item-base').find('.crs-ws-base-price');
            $btn.prop('disabled', true);
            progressIndeterminate();
            post({
                action: 'crs_save_service_scope',
                scope: 'service',
                service_id: parseInt($btn.attr('data-service-id'), 10) || 0,
                do: 'value',
                price: $input.val()
            }, function () {
                progressHide();
                $btn.prop('disabled', false);
                $btn.addClass('crs-flash');
                setTimeout(function () { $btn.removeClass('crs-flash'); }, 900);
            }, function (msg) {
                progressHide();
                $btn.prop('disabled', false);
                alert(msg);
            });
        });

        /* =============================================================
           EDITOR TREE INTERACTIONS
           ============================================================= */
        $(document).on('click', '.crs-node-toggle:not(.is-leaf)', function (e) {
            e.preventDefault();
            var $node = $(this).closest('.crs-node');
            var $children = $node.children('.crs-node-children');
            var expanded = $(this).attr('aria-expanded') !== 'false';
            $children.toggle();
            var nowExpanded = !expanded;
            $(this).attr('aria-expanded', expanded ? 'false' : 'true');
            $(this).find('.dashicons').toggleClass('dashicons-arrow-down-alt2', !expanded).toggleClass('dashicons-arrow-right-alt2', expanded);

            if (nowExpanded) {
                maybeLoadLazy($node);
            }
        });

        function editorTree() {
            return $('#crs-ws-editor-body').find('.crs-tree');
        }

        function maybeLoadLazy($node) {
            if ($node.attr('data-lazy') !== '1') { return; }
            $node.attr('data-lazy', '0').attr('data-loaded', '1');
            loadNodeChildren($node);
        }

        function loadNodeChildren($node) {
            var $children = $node.children('.crs-node-children');
            var scope = $node.attr('data-scope');
            var parentLevel = parseInt($node.attr('data-level'), 10) || 0;
            var data = {
                action: 'crs_get_scope_children',
                service_id: parseInt(editorTree().attr('data-service-id'), 10) || 0,
                parent: scope,
                type_id: (scope === 'type') ? (parseInt($node.attr('data-target'), 10) || 0) : (parseInt($node.attr('data-parent-type'), 10) || 0),
                brand_id: (scope === 'brand') ? (parseInt($node.attr('data-target'), 10) || 0) : 0,
                parent_level: parentLevel,
                page: 1
            };

            $children.html('<div class="crs-ws-loading"><div class="spinner is-active"></div></div>');

            post(data, function (resp) {
                $children.html(resp.html || '');
                applyForcedState($node);
                if (scope === 'brand' && resp.has_more) {
                    $children.append('<div class="crs-load-more-wrap"><button type="button" class="button small margin-0 crs-load-more" data-page="' + (resp.page || 1) + '" data-parent-level="' + parentLevel + '">' + esc(L.load_more || 'Load more') + '</button></div>');
                }
            }, function (msg) {
                $children.html('<div class="callout alert">' + esc(msg) + '</div>');
            });
        }

        $(document).on('click', '.crs-load-more', function () {
            var $btn = $(this);
            var $wrap = $btn.closest('.crs-load-more-wrap');
            var $node = $btn.closest('.crs-node');
            var scope = $node.attr('data-scope');
            var parentLevel = parseInt($btn.attr('data-parent-level'), 10) || 0;
            var page = (parseInt($btn.attr('data-page'), 10) || 1) + 1;
            var data = {
                action: 'crs_get_scope_children',
                service_id: parseInt(editorTree().attr('data-service-id'), 10) || 0,
                parent: scope,
                type_id: parseInt($node.attr('data-parent-type'), 10) || 0,
                brand_id: parseInt($node.attr('data-target'), 10) || 0,
                parent_level: parentLevel,
                page: page
            };

            $btn.prop('disabled', true).text(L.saving || 'Saving...');
            post(data, function (resp) {
                $wrap.before(resp.html || '');
                applyForcedState($node);
                if (resp.has_more) {
                    $btn.prop('disabled', false).attr('data-page', page).text(L.load_more || 'Load more');
                } else {
                    $wrap.remove();
                }
            }, function (msg) {
                $btn.prop('disabled', false).text(L.load_more || 'Load more');
                alert(msg);
            });
        });

        // Cascade a parent toggle to its descendants. The pending state is also
        // tagged with data-force so lazily loaded children can inherit it.
        $(document).on('change', '.crs-node-active', function () {
            var $node = $(this).closest('.crs-node');
            var checked = $(this).is(':checked');
            var force = checked ? 'active' : 'inactive';

            $node.attr('data-force', force);
            $node.children('.crs-node-children').find('.crs-node').each(function () {
                var $child = $(this);
                $child.attr('data-force', force);
                $child.children('.crs-node-head').find('.crs-node-active').prop('checked', checked).prop('indeterminate', false);
            });

            updateAncestors($node);
        });

        // Apply a parent's pending state to its just-loaded children.
        function applyForcedState($node) {
            var force = $node.attr('data-force');
            if (force !== 'active' && force !== 'inactive') { return; }
            var checked = (force === 'active');

            $node.children('.crs-node-children').children('.crs-node').each(function () {
                var $child = $(this);
                $child.attr('data-force', force);
                $child.children('.crs-node-head').find('.crs-node-active').prop('checked', checked).prop('indeterminate', false);
            });
        }

        function updateAncestors($node) {
            var $wrap = $node.parent('.crs-node-children');
            if (!$wrap.length) { return; }
            var $parent = $wrap.closest('.crs-node');
            if (!$parent.length) { return; }

            var $pactive = $parent.children('.crs-node-head').find('.crs-node-active');
            if (!$pactive.length) { updateAncestors($parent); return; }

            var total = 0;
            var checked = 0;
            $wrap.children('.crs-node').each(function () {
                var $c = $(this).children('.crs-node-head').find('.crs-node-active');
                if ($c.length) {
                    total++;
                    if ($c.is(':checked')) { checked++; }
                }
            });

            if (total === 0) { updateAncestors($parent); return; }

            if (checked === 0) {
                $pactive.prop('checked', false).prop('indeterminate', false);
                $parent.attr('data-force', 'inactive').addClass('is-dirty');
            } else if (checked === total) {
                $pactive.prop('checked', true).prop('indeterminate', false);
                $parent.attr('data-force', 'active').addClass('is-dirty');
            } else {
                $pactive.prop('indeterminate', true);
                $parent.removeAttr('data-force');
            }

            updateUnsaved();
            updateAncestors($parent);
        }

        // Dirty tracking.
        $(document).on('input change', '.crs-node-price, .crs-node-active', function () {
            var $node = $(this).closest('.crs-node');
            $node.addClass('is-dirty');
            if ($(this).hasClass('crs-node-price')) {
                $node.attr('data-price-changed', '1');
            }
            updateUnsaved();
        });

        function updateUnsaved() {
            var count = $('#crs-ws-editor-body').find('.crs-node.is-dirty').length;
            var $u = $('#crs-ws-editor-body').find('.crs-editor-unsaved');
            if (count > 0) {
                $u.text((L.unsaved || '%d unsaved').replace('%d', count));
            } else {
                $u.text('');
            }
        }

        function nodePayload($node) {
            var $head = $node.children('.crs-node-head');
            return {
                scope: $node.attr('data-scope'),
                target_id: parseInt($node.attr('data-target'), 10) || 0,
                parent_type: parseInt($node.attr('data-parent-type'), 10) || 0,
                price: $head.find('.crs-node-price').val(),
                active: $head.find('.crs-node-active').is(':checked')
            };
        }

        function nodeServiceId($node) {
            var treeId = parseInt(editorContext().attr('data-service-id'), 10) || 0;
            var ownId = parseInt($node.attr('data-service-id'), 10) || 0;
            return ownId || treeId;
        }

        function editorContext() {
            return $('#crs-ws-editor-body').find('.crs-tree');
        }

        $(document).on('click', '.crs-node-save:not(.is-locked)', function () {
            var $node = $(this).closest('.crs-node');
            var scope = $node.attr('data-scope');
            var $btn = $(this);
            $btn.prop('disabled', true);
            progressIndeterminate();

            if (scope === 'service_type') {
                // Bulk enable/disable the whole service-type group for the device (Pro).
                post({
                    action: 'crs_bulk_device_type_status',
                    device_id: parseInt(editorContext().attr('data-device-id'), 10) || 0,
                    service_type: parseInt($node.attr('data-target'), 10) || 0,
                    active: $node.children('.crs-node-head').find('.crs-node-active').is(':checked')
                }, function () {
                    progressHide();
                    $btn.prop('disabled', false);
                    safeReloadEditor();
                }, function (msg) {
                    progressHide();
                    $btn.prop('disabled', false);
                    alert(msg);
                });
                return;
            }

            var payload = nodePayload($node);
            payload.action = 'crs_save_service_scope';
            payload.service_id = nodeServiceId($node);
            payload.do = 'value';

            post(payload, function () {
                progressHide();
                $btn.prop('disabled', false);
                $node.removeClass('is-dirty').removeAttr('data-price-changed');
                updateUnsaved();
                safeReloadEditor();
            }, function (msg) {
                progressHide();
                $btn.prop('disabled', false);
                alert(msg);
            });
        });

        $(document).on('click', '.crs-node-clear', function () {
            if (!window.confirm(L.confirm_clear)) { return; }
            var $node = $(this).closest('.crs-node');
            var scope = $node.attr('data-scope');
            var serviceId = nodeServiceId($node);
            $node.addClass('is-loading');
            progressIndeterminate();
            post({
                action: 'crs_save_service_scope',
                service_id: serviceId,
                scope: scope,
                target_id: parseInt($node.attr('data-target'), 10) || 0,
                parent_type: parseInt($node.attr('data-parent-type'), 10) || 0,
                do: 'clear'
            }, function () {
                progressHide();
                $node.removeClass('is-dirty').removeAttr('data-price-changed');
                updateUnsaved();
                safeReloadEditor();
            }, function (msg) {
                progressHide();
                $node.removeClass('is-loading');
                alert(msg);
            });
        });

        // Collect only dirty (user-touched) nodes. Cascade toggles do not mark
        // descendants dirty, so explicit edits are always preserved.
        function collectDirtyChanges() {
            var $tree = editorContext();
            var changes = [];
            var nodes = [];

            $tree.find('.crs-node.is-dirty').each(function () {
                var $node = $(this);
                var scope = $node.attr('data-scope');

                if (!scope) { return; }
                if ($node.children('.crs-node-head').find('.crs-node-save.is-locked').length) { return; }

                var $head = $node.children('.crs-node-head');

                if (scope === 'service_type') {
                    changes.push({
                        scope: 'service_type',
                        device_id: parseInt($tree.attr('data-device-id'), 10) || 0,
                        target_id: parseInt($node.attr('data-target'), 10) || 0,
                        active: $head.find('.crs-node-active').is(':checked')
                    });
                    nodes.push($node);
                    return;
                }

                changes.push({
                    scope: scope,
                    service_id: nodeServiceId($node),
                    target_id: parseInt($node.attr('data-target'), 10) || 0,
                    parent_type: parseInt($node.attr('data-parent-type'), 10) || 0,
                    price: $head.find('.crs-node-price').val(),
                    price_changed: $node.attr('data-price-changed') === '1',
                    active: $head.find('.crs-node-active').is(':checked')
                });
                nodes.push($node);
            });

            return { changes: changes, nodes: nodes };
        }

        // Send changes sequentially in small batches to avoid flooding the server.
        function saveChangesBatched(changes, onProgress, onDone, onError) {
            var chunkSize = 100;
            var index = 0;

            function fail(msg) {
                if (onError) { onError(msg); } else { alert(msg); }
            }

            function sendNext() {
                if (index >= changes.length) { onDone(); return; }

                var slice = changes.slice(index, index + chunkSize);
                $.post(crs_ajax_obj.ajax_url, {
                    action: 'crs_bulk_save_overrides',
                    nonce: crs_ajax_obj.nonce,
                    changes: JSON.stringify(slice)
                }).done(function (r) {
                    if (!r || !r.success) {
                        fail((r && r.data && r.data.message) ? r.data.message : L.error);
                        return;
                    }
                    index += slice.length;
                    if (onProgress) { onProgress(index, changes.length); }
                    sendNext();
                }).fail(function () {
                    fail(L.error);
                });
            }

            sendNext();
        }

        function showBatchLimitDialog(total, onSaveFirst) {
            var limit = FREE_BATCH_LIMIT;
            var msg = (L.batch_limit_msg || 'You have %1$d unsaved changes. The free version saves up to %2$d at a time.')
                .replace('%1$d', total)
                .replace('%2$d', limit);
            var saveFirstLabel = (L.batch_limit_save_first || 'Save first %d').replace('%d', limit);

            var $overlay = $(
                '<div class="crs-modal-overlay">' +
                '  <div class="crs-modal">' +
                '    <h3>' + esc(L.batch_limit_title || 'Save more with Pro') + '</h3>' +
                '    <p>' + esc(msg) + '</p>' +
                '    <div class="crs-modal-actions">' +
                '      <a class="button button-primary" target="_blank" rel="noopener" href="' + esc(crs_ajax_obj.pro_url || '#') + '">' + esc(L.upgrade || 'Upgrade to Pro') + '</a>' +
                '      <button type="button" class="button crs-modal-save-first">' + esc(saveFirstLabel) + '</button>' +
                '      <button type="button" class="button secondary crs-modal-cancel">' + esc(L.cancel || 'Cancel') + '</button>' +
                '    </div>' +
                '  </div>' +
                '</div>'
            );

            $('body').append($overlay);

            $overlay.on('click', '.crs-modal-cancel', function () { $overlay.remove(); });
            $overlay.on('click', '.crs-modal-save-first', function () {
                $overlay.remove();
                onSaveFirst(limit);
            });
        }

        function runEditorSave(changes, nodes, partial) {
            if (!changes.length) { return; }
            var $btn = $('.crs-editor-save-all');
            var original = $btn.html();

            saving = true;
            $btn.prop('disabled', true).text(L.saving);
            progressSet(0, changes.length);

            saveChangesBatched(changes, function (sent, total) {
                progressSet(sent, total);
            }, function () {
                saving = false;
                $btn.prop('disabled', false).html(original);
                $(nodes).removeClass('is-dirty').removeAttr('data-price-changed');
                updateUnsaved();
                progressHide();
                if (!partial) {
                    editorContext().find('.crs-node.is-dirty').removeClass('is-dirty');
                    reloadEditorKeepState();
                }
            }, function (msg) {
                saving = false;
                $btn.prop('disabled', false).html(original);
                progressHide();
                alert(msg);
            });
        }

        $(document).on('click', '.crs-editor-save-all', function () {
            if (saving) { return; }
            var collected = collectDirtyChanges();

            if (!collected.changes.length) { return; }

            if (!crs_ajax_obj.is_pro && collected.changes.length > FREE_BATCH_LIMIT) {
                showBatchLimitDialog(collected.changes.length, function (limit) {
                    runEditorSave(
                        collected.changes.slice(0, limit),
                        collected.nodes.slice(0, limit),
                        true
                    );
                });
                return;
            }

            runEditorSave(collected.changes, collected.nodes, false);
        });

        function reloadEditorKeepState() {
            loadEditor();
        }

        // Reload the editor only when doing so will not discard other unsaved
        // edits (single-node saves must not wipe unrelated dirty nodes).
        function safeReloadEditor() {
            if (editorContext().find('.crs-node.is-dirty').length) { return; }
            loadEditor();
        }

        /* =============================================================
           DEVICE ACTIONS (editor header)
           ============================================================= */
        $(document).on('click', '.crs-delete-device', function () {
            if (!window.confirm(L.confirm_delete)) { return; }
            var id = parseInt($(this).attr('data-id'), 10) || 0;
            post({ action: 'crs_delete_device', device_id: id }, function () {
                state.selected = 0;
                showEditorEmpty();
                updateUrl();
                loadList(1);
            });
        });

        /* =============================================================
           MODALS: TAXONOMY / DEVICE / SERVICE
           ============================================================= */
        $(document).on('click', '[data-taxonomy]', function () {
            var tax = $(this).attr('data-taxonomy');
            $('#add-term-taxonomy, #bulk-term-taxonomy').val(tax);
        });

        $('#add-taxonomy-form').on('submit', function (e) {
            e.preventDefault();
            $.post(crs_ajax_obj.ajax_url, {
                action: 'crs_add_taxonomy_term',
                nonce: $('#add-term-nonce').val(),
                taxonomy: $('#add-term-taxonomy').val(),
                term_name: $('#add-term-name').val()
            }, function (r) { alert(r.data); if (r.success) location.reload(); });
        });

        $('#add-bulk-taxonomy-form').on('submit', function (e) {
            e.preventDefault();
            $.post(crs_ajax_obj.ajax_url, {
                action: 'crs_add_bulk_taxonomy_terms',
                nonce: $('#bulk-term-nonce').val(),
                taxonomy: $('#bulk-term-taxonomy').val(),
                term_names: $('#bulk-term-names').val()
            }, function (r) { alert(r.data); if (r.success) location.reload(); });
        });

        $(document).on('click', '[data-open="add-device-modal"]', function () {
            var mode = $(this).attr('data-mode');
            $('#add-device-form').attr('data-mode', mode);
            if (mode === 'bulk') { $('#device-input-single').hide(); $('#device-input-bulk').show(); }
            else { $('#device-input-single').show(); $('#device-input-bulk').hide(); }
        });

        $('#add-device-form').on('submit', function (e) {
            e.preventDefault();
            var mode = $(this).attr('data-mode');
            $.post(crs_ajax_obj.ajax_url, {
                nonce: crs_ajax_obj.nonce,
                action: (mode === 'bulk') ? 'crs_add_bulk_devices' : 'crs_add_device',
                type_id: $('#device-add-type').val(),
                brand_id: $('#device-add-brand').val(),
                model: $('#device-model-name').val(),
                models: $('#device-model-bulk').val()
            }, function (r) { alert(r.data); if (r.success) location.reload(); });
        });

        $(document).on('click', '[data-open="add-service-modal"]', function () {
            var mode = $(this).attr('data-mode');
            $('#add-service-form').attr('data-mode', mode);
            if (mode === 'bulk') { $('#service-input-single').hide(); $('#service-input-bulk').show(); }
            else { $('#service-input-single').show(); $('#service-input-bulk').hide(); }
        });

        $('#add-service-form').on('submit', function (e) {
            e.preventDefault();
            var mode = $(this).attr('data-mode');
            $.post(crs_ajax_obj.ajax_url, {
                nonce: crs_ajax_obj.nonce,
                action: (mode === 'bulk') ? 'crs_add_bulk_services' : 'crs_add_service',
                type_id: $('#service-add-type').val(),
                title: $('#service-name-input').val(),
                services: $('#service-bulk-input').val()
            }, function (r) { alert(r.data); if (r.success) location.reload(); });
        });

        /* =============================================================
           BULK PRICE UPDATE
           ============================================================= */
        function bulkPriceParams() {
            return {
                service_type: parseInt($('#crs-bulk-service-type').val(), 10) || 0,
                operation: $('#crs-bulk-operation').val(),
                value: parseFloat($('#crs-bulk-value').val()) || 0,
                round: parseFloat($('#crs-bulk-round').val()) || 0,
                round_mode: $('#crs-bulk-round-mode').val()
            };
        }

        $(document).on('click', '#crs-bulk-preview-btn', function () {
            var $btn = $(this);
            var $out = $('#crs-bulk-preview-result');
            $btn.prop('disabled', true);
            $out.html('<div class="spinner is-active"></div>');

            var data = bulkPriceParams();
            data.action = 'crs_bulk_price_preview';
            data.nonce = crs_ajax_obj.nonce;

            $.post(crs_ajax_obj.ajax_url, data).done(function (r) {
                $btn.prop('disabled', false);
                if (!r || !r.success) {
                    $out.html('<div class="callout alert">' + esc((r && r.data && r.data.message) || L.error) + '</div>');
                    return;
                }
                var d = r.data || {};
                var html = '<p><strong>' + (parseInt(d.total, 10) || 0) + '</strong> ' + esc(L.bulk_matching || 'services match') + '</p>';
                if (d.samples && d.samples.length) {
                    html += '<table class="widefat striped"><thead><tr><th>' + esc(L.name || 'Name') + '</th><th>' + esc(L.bulk_old || 'Current') + '</th><th>' + esc(L.bulk_new || 'New') + '</th></tr></thead><tbody>';
                    $.each(d.samples, function (i, s) {
                        html += '<tr><td>' + esc(s.title) + '</td><td>' + esc(s.old) + '</td><td>' + esc(s.new) + '</td></tr>';
                    });
                    html += '</tbody></table>';
                }
                $out.html(html);
            }).fail(function () {
                $btn.prop('disabled', false);
                $out.html('<div class="callout alert">' + esc(L.error) + '</div>');
            });
        });

        $(document).on('click', '#crs-bulk-apply-btn', function () {
            var $btn = $(this);
            var data = bulkPriceParams();
            var offset = 0;
            var processedTotal = 0;

            $btn.prop('disabled', true);
            $('#crs-bulk-progress-wrap').show();
            $('#crs-bulk-preview-result').empty();
            $('#crs-bulk-progress-bar').css('width', '0%');

            function step() {
                data.action = 'crs_bulk_price_apply';
                data.nonce = crs_ajax_obj.nonce;
                data.offset = offset;

                $.post(crs_ajax_obj.ajax_url, data).done(function (r) {
                    if (!r || !r.success) {
                        $btn.prop('disabled', false);
                        alert((r && r.data && r.data.message) || L.error);
                        return;
                    }
                    var d = r.data || {};
                    offset = parseInt(d.next_offset, 10) || (offset + (parseInt(d.processed, 10) || 0));
                    processedTotal += parseInt(d.processed, 10) || 0;
                    var total = parseInt(d.total, 10) || 0;
                    var pct = total > 0 ? Math.round((offset / total) * 100) : 100;

                    $('#crs-bulk-progress-bar').css('width', pct + '%');
                    $('#crs-bulk-progress-text').text(
                        (L.bulk_applying || 'Updating %1$d / %2$d').replace('%1$d', offset).replace('%2$d', total)
                    );

                    if (d.has_more) {
                        step();
                    } else {
                        $btn.prop('disabled', false);
                        $('#crs-bulk-progress-text').text((L.bulk_done || 'Updated %d prices.').replace('%d', processedTotal));
                    }
                }).fail(function () {
                    $btn.prop('disabled', false);
                    alert(L.error);
                });
            }

            step();
        });

        /* =============================================================
           SHORTCODE MODAL
           ============================================================= */
        $(document).on('click', '.crs-open-shortcode-modal', function () {
            var d = $(this).data();
            var baseSC = '[wcrb_booking_system hidetypes="no" hidebrands="no" hidedevices="no" selectedtype="{TID}" selectedbrand="{BID}" selecteddevice="{DID}" show_popular="YES" selectedservice="" selectedtechnician_id="" hide_search="NO" groupedservices="NO" wcrb_book_warranty="NO" wcrb_warranty_label="Claim Warranty" search_input_label="" search_section_heading="" search_section_description="" enter_device_details_label=""]';

            if (d.typeId && d.typeName) {
                $('#lbl-type').text((d.typeName || 'Category') + ' Booking Shortcode');
                $('#sc-type').val(baseSC.replace('{TID}', d.typeId).replace('{BID}', '').replace('{DID}', ''));
                $('#box-type').show();
            } else { $('#box-type').hide(); }

            if (d.brandId && d.brandName) {
                $('#lbl-brand').text((d.brandName || 'Brand') + ' Booking Shortcode');
                $('#sc-brand').val(baseSC.replace('{TID}', '').replace('{BID}', d.brandId).replace('{DID}', ''));
                $('#box-brand').show();
            } else { $('#box-brand').hide(); }

            $('#lbl-device').text((d.name || 'Item') + ' Booking Shortcode');
            $('#sc-device').val(baseSC.replace('{TID}', '').replace('{BID}', '').replace('{DID}', d.id));

            $('#crs-shortcode-viewer-modal').foundation('open');
        });

        $(document).on('click', '.crs-copy-btn', function () {
            var $input = $('#' + $(this).data('target'));
            var $btn = $(this);
            $input.select();
            var textToCopy = $input.val();
            navigator.clipboard.writeText(textToCopy).then(function () {
                var originalText = $btn.text();
                $btn.text('Copied!').css('background-color', '#46b450');
                setTimeout(function () { $btn.text(originalText).css('background-color', ''); }, 2000);
            }).catch(function () {
                alert('Manual copy required: Press Ctrl+C');
            });
        });

        /* =============================================================
           URL STATE + INIT
           ============================================================= */
        function updateUrl() {
            try {
                var url = new URL(window.location.href);
                url.searchParams.set('page', 'wcrb_manage_devices_services');
                url.searchParams.set('view', state.view);
                if (state.selected) {
                    url.searchParams.set('item', state.selected);
                } else {
                    url.searchParams.delete('item');
                }
                window.history.replaceState({}, '', url.toString());
            } catch (e) { /* no-op */ }
        }

        function init() {
            // Embedded mode (service/device edit screen metabox): open the editor
            // for a single item without the left list / URL state.
            if (crs_ajax_obj.embedded) {
                state.view = (crs_ajax_obj.embed_view === 'device') ? 'device' : 'service';
                state.selected = parseInt(crs_ajax_obj.embed_item, 10) || 0;

                if (state.selected) {
                    $editorBody().html(
                        '<div class="crs-editor-content"><div class="crs-ws-loading"><div class="spinner is-active"></div></div></div>'
                    );
                    loadEditor();
                }
                return;
            }

            var params = new URLSearchParams(window.location.search);
            var view = params.get('view');
            var item = parseInt(params.get('item') || '0', 10);

            setView(view === 'service' ? 'service' : 'device');

            if (item) {
                // Wait for the list to render, then select.
                setTimeout(function () { selectItem(item); }, 350);
            }
        }

        init();
    });

})(jQuery);
