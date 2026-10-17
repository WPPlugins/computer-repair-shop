/**
 * RepairBuddy Customers CRM (master / detail).
 *
 * @package RepairBuddy - WordPress Plugin
 */

(function ($) {
    'use strict';

    var CRM = {
        offset: 0,
        total: 0,
        search: '',
        selected: 0,
        loading: false,
        listEl: null,
        detailEl: null,
        wrapEl: null,

        init: function () {
            this.wrapEl   = document.getElementById('wcrbCrm');
            this.listEl   = document.getElementById('wcrbCustomerList');
            this.detailEl = document.getElementById('wcrbCustomerDetail');

            if (!this.wrapEl || !this.listEl || !this.detailEl) {
                return;
            }

            this.offset = parseInt(this.listEl.getAttribute('data-loaded') || '0', 10) || 0;
            this.total  = parseInt(this.listEl.getAttribute('data-total') || '0', 10) || 0;

            this.applyLetterHeaders();
            this.updateFooter();
            this.bind();

            var params = new URLSearchParams(window.location.search);
            var cid = parseInt(params.get('customer_id') || '0', 10);
            if (cid) {
                this.selectCustomer(cid, false);
            }
        },

        bind: function () {
            var self = this;

            $('#wcrbLoadMore').on('click', function () {
                self.loadMore();
            });

            $('#wcrbClearSearch').on('click', function () {
                $('#wcrbCustomerSearch').val('');
                self.search = '';
                self.reloadList();
            });

            $(document).on('click', '.wcrb-stat-tile', function () {
                var id = parseInt(this.getAttribute('data-customer-id'), 10);
                if (id) {
                    self.selectCustomer(id, true);
                }
            });

            var timer = null;
            $('#wcrbCustomerSearch').on('input', function () {
                var val = this.value;
                clearTimeout(timer);
                timer = setTimeout(function () {
                    self.search = val.trim();
                    self.reloadList();
                }, 300);
            });

            $(document).on('click', '.wcrb-customer-item', function (e) {
                e.preventDefault();
                self.selectCustomer(parseInt(this.getAttribute('data-customer-id'), 10), true);
            });

            $(document).on('click', '.wcrb-crm-back', function () {
                self.wrapEl.classList.remove('wcrb-detail-open');
            });

            $(document).on('submit', '#wcrbAddNoteForm', function (e) {
                e.preventDefault();
                self.saveNote($(this));
            });

            $(document).on('submit', '#wcrbEditCustomerForm', function (e) {
                e.preventDefault();
                self.saveCustomer($(this));
            });

            $(document).on('submit', '#wcrbAddCustomerForm', function (e) {
                e.preventDefault();
                self.saveNewCustomer($(this));
            });

            $(document).on('change', '#wcrbNoteCategory', function () {
                var text = $(this).find('option:selected').data('note') || '';
                var $note = $('#wcrbNoteText');
                if (text && $.trim($note.val()) === '') {
                    $note.val(text).trigger('focus');
                }
            });

            $(document).on('change', '#wcrbNoteFilter', function () {
                self.applyNoteFilter(this.value);
            });

            window.addEventListener('popstate', function () {
                var p = new URLSearchParams(window.location.search);
                var id = parseInt(p.get('customer_id') || '0', 10);
                if (id) {
                    self.selectCustomer(id, false);
                } else {
                    self.selected = 0;
                    self.showEmpty();
                }
            });
        },

        ajax: function (data, success, error) {
            data.nonce = customers_data.nonce;

            $.ajax({
                url: customers_data.ajax_url,
                type: 'POST',
                data: data,
                success: function (response) {
                    if (response && response.success) {
                        success(response.data);
                    } else {
                        var msg = (response && response.data && response.data.message) ? response.data.message : customers_data.i18n.error;
                        if (error) {
                            error(msg);
                        } else {
                            CRM.toast(msg, 'danger');
                        }
                    }
                },
                error: function () {
                    var msg = customers_data.i18n.error;
                    if (error) {
                        error(msg);
                    } else {
                        CRM.toast(msg, 'danger');
                    }
                }
            });
        },

        loadMore: function () {
            if (this.loading) {
                return;
            }
            this.loading = true;
            var btn = $('#wcrbLoadMore');
            btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>' + customers_data.i18n.loading);

            var self = this;
            this.ajax(
                { action: 'wcrb_customers_load_more', offset: this.offset, search: this.search },
                function (data) {
                    self.loading = false;
                    btn.prop('disabled', false).html('<i class="bi bi-arrow-down-circle me-1"></i>' + customers_data.i18n.load_more);
                    if (data.html) {
                        self.listEl.insertAdjacentHTML('beforeend', data.html);
                    }
                    self.offset = data.loaded;
                    self.total  = data.total;
                    self.applyLetterHeaders();
                    self.updateFooter();
                },
                function (msg) {
                    self.loading = false;
                    btn.prop('disabled', false).html('<i class="bi bi-arrow-down-circle me-1"></i>' + customers_data.i18n.load_more);
                    self.toast(msg, 'danger');
                }
            );
        },

        reloadList: function () {
            var self = this;
            this.offset = 0;
            this.listEl.innerHTML = '';
            $('#wcrbLoadMore').prop('disabled', true);

            this.ajax(
                { action: 'wcrb_customers_load_more', offset: 0, search: this.search },
                function (data) {
                    self.listEl.innerHTML = data.html || '';
                    self.offset = data.loaded;
                    self.total  = data.total;
                    self.applyLetterHeaders();
                    self.updateFooter();
                    $('#wcrbLoadMore').prop('disabled', false);
                },
                function (msg) {
                    $('#wcrbLoadMore').prop('disabled', false);
                    self.toast(msg, 'danger');
                }
            );
        },

        applyLetterHeaders: function () {
            this.listEl.querySelectorAll('.wcrb-letter-header').forEach(function (header) {
                header.remove();
            });

            var items = this.listEl.querySelectorAll('.wcrb-customer-item');
            var lastLetter = null;

            items.forEach(function (item) {
                var letter = item.getAttribute('data-letter') || '#';
                if (letter !== lastLetter) {
                    var header = document.createElement('div');
                    header.className = 'wcrb-letter-header';
                    header.textContent = letter;
                    item.parentNode.insertBefore(header, item);
                    lastLetter = letter;
                }
            });
        },

        updateFooter: function () {
            var count = document.getElementById('wcrbCustomerCount');
            if (count) {
                count.textContent = customers_data.i18n.showing
                    .replace('%1$s', this.offset)
                    .replace('%2$s', this.total);
            }
            var btn = document.getElementById('wcrbLoadMore');
            if (btn) {
                btn.style.display = (this.offset < this.total) ? '' : 'none';
            }
        },

        selectCustomer: function (id, push) {
            if (!id) {
                return;
            }
            var self = this;
            this.selected = id;

            this.listEl.querySelectorAll('.wcrb-customer-item').forEach(function (item) {
                item.classList.toggle('active', parseInt(item.getAttribute('data-customer-id'), 10) === id);
            });

            if (push) {
                var url = new URL(window.location.href);
                url.searchParams.set('screen', 'customers');
                url.searchParams.set('customer_id', id);
                window.history.pushState({}, '', url.toString());
            }

            this.detailEl.innerHTML = '<div class="wcrb-crm-empty"><div class="spinner-border text-primary" role="status"></div></div>';

            this.ajax(
                { action: 'wcrb_get_customer_detail', customer_id: id },
                function (data) {
                    self.detailEl.innerHTML = data.html;
                    self.wrapEl.classList.add('wcrb-detail-open');
                },
                function (msg) {
                    self.detailEl.innerHTML = '<div class="alert alert-danger m-3">' + self.escapeHtml(msg) + '</div>';
                }
            );
        },

        showEmpty: function () {
            this.detailEl.innerHTML = '<div class="wcrb-crm-empty"><div class="text-center"><i class="bi bi-people" style="font-size:2.5rem;"></i><p class="mt-2 mb-0">' + this.escapeHtml(customers_data.i18n.select) + '</p></div></div>';
            this.wrapEl.classList.remove('wcrb-detail-open');
        },

        applyNoteFilter: function (category) {
            var filter = category || 'all';
            var list = document.getElementById('wcrbNotesList');
            if (!list) {
                return;
            }
            list.querySelectorAll('.wcrb-note').forEach(function (note) {
                var cat = note.getAttribute('data-category') || 'general';
                note.style.display = (filter === 'all' || filter === cat) ? '' : 'none';
            });
        },

        saveNote: function ($form) {
            var self = this;
            var $btn = $form.find('button[type="submit"]');
            var original = $btn.html();
            $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>' + customers_data.i18n.saving);

            this.ajax(
                {
                    action: 'wcrb_add_customer_note',
                    customer_id: this.selected,
                    category: $form.find('[name="category"]').val() || 'general',
                    note: $form.find('[name="note"]').val()
                },
                function (data) {
                    $btn.prop('disabled', false).html(original);
                    $form.find('[name="note"]').val('');
                    $form.find('#wcrbNoteCategory').val('general');
                    $form.find('.wcrb-form-msg').empty();

                    var notesWrap = document.getElementById('wcrbNotesList');
                    if (notesWrap && data.html) {
                        notesWrap.outerHTML = data.html;
                    }

                    var filterEl = document.getElementById('wcrbNoteFilter');
                    self.applyNoteFilter(filterEl ? filterEl.value : 'all');

                    self.hideModal($form);
                    self.toast(data.message || '', 'success');
                },
                function (msg) {
                    $btn.prop('disabled', false).html(original);
                    $form.find('.wcrb-form-msg').html('<div class="text-danger">' + self.escapeHtml(msg) + '</div>');
                }
            );
        },

        saveCustomer: function ($form) {
            var self = this;
            var $btn = $form.find('button[type="submit"]');
            var original = $btn.html();
            $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>' + customers_data.i18n.saving);

            var data = { action: 'wcrb_save_customer', customer_id: this.selected };
            $form.serializeArray().forEach(function (field) {
                data[field.name] = field.value;
            });

            this.ajax(
                data,
                function (resp) {
                    $btn.prop('disabled', false).html(original);
                    self.hideModal($form);
                    self.refreshListItemName(self.selected, $form);
                    self.selectCustomer(self.selected, false);
                    self.toast(resp.message || '', 'success');
                },
                function (msg) {
                    $btn.prop('disabled', false).html(original);
                    $form.find('.wcrb-form-msg').html('<div class="text-danger">' + self.escapeHtml(msg) + '</div>');
                }
            );
        },

        saveNewCustomer: function ($form) {
            var self = this;
            var $btn = $form.find('button[type="submit"]');
            var original = $btn.html();
            $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>' + customers_data.i18n.saving);

            var data = { action: 'wcrb_add_customer' };
            $form.serializeArray().forEach(function (field) {
                data[field.name] = field.value;
            });

            this.ajax(
                data,
                function (resp) {
                    $btn.prop('disabled', false).html(original);
                    self.hideModal($form);
                    $form.trigger('reset');
                    $form.find('.wcrb-form-msg').empty();

                    if (resp.html !== undefined && resp.html !== null) {
                        self.listEl.innerHTML = resp.html;
                        self.offset = parseInt(resp.loaded, 10) || 0;
                        self.total  = parseInt(resp.total, 10) || 0;
                        self.applyLetterHeaders();
                        self.updateFooter();
                    }

                    self.toast(resp.message || '', 'success');

                    if (resp.customer_id) {
                        self.selectCustomer(parseInt(resp.customer_id, 10), true);
                    }
                },
                function (msg) {
                    $btn.prop('disabled', false).html(original);
                    $form.find('.wcrb-form-msg').html('<div class="text-danger">' + self.escapeHtml(msg) + '</div>');
                }
            );
        },

        refreshListItemName: function (id, $form) {
            var first = $form.find('[name="firstName"]').val() || '';
            var last  = $form.find('[name="lastName"]').val() || '';
            var name  = (first + ' ' + last).trim();
            if (!name) {
                return;
            }
            var el = this.listEl.querySelector('.wcrb-customer-item[data-customer-id="' + id + '"] .wcrb-customer-item-name');
            if (el) {
                el.textContent = name;
            }
        },

        hideModal: function ($form) {
            var modalEl = $form.closest('.modal').get(0);
            if (modalEl && window.bootstrap && window.bootstrap.Modal) {
                var instance = window.bootstrap.Modal.getInstance(modalEl) || new window.bootstrap.Modal(modalEl);
                instance.hide();
            }
        },

        toast: function (message, type) {
            if (!message) {
                return;
            }
            var el = document.createElement('div');
            el.className = 'alert alert-' + (type || 'info') + ' alert-dismissible fade show position-fixed';
            el.style.cssText = 'top:20px;right:20px;z-index:2000;min-width:260px;max-width:340px;';
            el.innerHTML = this.escapeHtml(message) + '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
            document.body.appendChild(el);
            setTimeout(function () {
                if (el.parentNode) {
                    el.remove();
                }
            }, 4000);
        },

        escapeHtml: function (s) {
            if (s === null || s === undefined) {
                return '';
            }
            return String(s)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }
    };

    document.addEventListener('DOMContentLoaded', function () {
        CRM.init();
    });

    window.WCRBCustomersCRM = CRM;

})(jQuery);
