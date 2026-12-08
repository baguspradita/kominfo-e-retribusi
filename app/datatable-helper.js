/**
 * DataTables Helper Utility
 * Standardized DataTables 1.10.19 configuration for BaseFW
 * Compatible with Bootstrap 5 (Sneat) and Bootstrap 3/4 (SmartAdmin)
 */
(function(window, $, undefined) {
    'use strict';

    // Inject skin DataTables global (app/datatable.css) sekali saja,
    // agar tampilan semua DataTable seragam di semua module (pola CodeModule).
    function ensureSkinCss() {
        if (document.querySelector('link[data-basefw-dt-skin]')) return;
        var script = document.querySelector('script[src*="datatable-helper"]');
        var href = 'app/datatable.css';
        if (script && script.src) {
            href = script.src.replace(/datatable-helper\.js(\?.*)?$/, 'datatable.css');
        }
        var el = document.createElement('link');
        el.rel = 'stylesheet';
        el.setAttribute('data-basefw-dt-skin', href);
        el.href = href;
        document.getElementsByTagName('head')[0].appendChild(el);
    }
    ensureSkinCss();

    var DataTableHelper = {
        version: '1.0.0',
        defaults: {
            processing: true,
            serverSide: true,
            destroy: true,
            pageLength: 20,
            lengthMenu: [[20, 50, 100, -1], [20, 50, 100, 'Semua']],
            language: {
                emptyTable: 'Tidak ada data',
                search: 'Cari:',
                lengthMenu: 'Tampilkan _MENU_',
                info: 'Ditampilkan _START_ - _END_ dari _TOTAL_',
                infoEmpty: 'Ditampilkan 0 - 0 dari 0',
                infoFiltered: '(disaring dari _MAX_ total data)',
                processing: 'Memuat...',
                zeroRecords: 'Data tidak ditemukan',
                paginate: {
                    first: 'First',
                    last: 'Last',
                    next: 'Next',
                    previous: 'Previous'
                },
                aria: {
                    sortAscending: ': aktifkan untuk mengurutkan kolom ascending',
                    sortDescending: ': aktifkan untuk mengurutkan kolom descending'
                }
            },
            dom: "<'row dt-top'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6'f>>rt<'row dt-bottom'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
            order: [],
            responsive: false,
            autoWidth: false,
            deferRender: true,
            stateSave: false,
            ajax: null,
            columns: [],
            columnDefs: [],
            initComplete: null,
            drawCallback: null,
            rowCallback: null,
            preDrawCallback: null
        },

        tables: {},

        init: function(selector, options) {
            var $table = $(selector);
            if (!$table.length) {
                console.warn('DataTableHelper: Table not found:', selector);
                return null;
            }

            var config = $.extend(true, {}, this.defaults, options || {});

            // Ensure CSRF header survives per-request beforeSend overrides
            // (jQuery 3.5.1: a local beforeSend replaces the global $.ajaxSetup one,
            //  but per-request `headers` objects are deep-merged, so inject the token there.)
            if (config.ajax && typeof config.ajax === 'object') {
                var _csrfTok = (window.MyApp && MyApp.csrfToken) ||
                               $('meta[name="csrf-token"]').attr('content') || '';
                if (_csrfTok) {
                    config.ajax.headers = $.extend({}, config.ajax.headers, { 'X-CSRF-Token': _csrfTok });
                }
            }

            if ($.fn.DataTable.isDataTable($table)) {
                $table.DataTable().destroy();
            }

            var table = $table.DataTable(config);

            this.tables[selector] = table;

            this._enhanceTableUI(table, $table);

            return table;
        },

        _enhanceTableUI: function(table, $table) {
            // Wrapper DataTables selalu membungkus kontrol (search/length/info/paginate);
            // gunakan closest eksplisit agar tidak berhenti di div pembungkus tabel (dom custom)
            var root = $table.closest('.dataTables_wrapper');
            if (!root.length) {
                root = $table.closest('.widget-body, .card-body, .panel-body, .box-body, .basefw-content-card, div').first();
            }

            setTimeout(function() {
                root.find('input[type="search"]').addClass('form-control form-control-sm').attr('placeholder', 'Cari data...');

                root.find('.dataTables_length select')
                    .addClass('form-select form-select-sm')
                    .css({ width: 'auto', display: 'inline-block' });

                root.find('.dataTables_length label')
                    .addClass('d-inline-flex align-items-center gap-2 mb-0');

                root.find('.dataTables_filter label')
                    .contents().filter(function() { return this.nodeType === 3; })
                    .each(function() { this.textContent = this.textContent.replace('Search:', '').replace('Cari:', ''); });

                root.find('.dataTables_filter').addClass('text-end');

                if ($.fn.tooltip) {
                    root.find('[data-bs-toggle="tooltip"]').each(function() {
                        new bootstrap.Tooltip(this);
                    });
                }
            }, 0);
        },

        reload: function(selector, callback, resetPaging) {
            var table = this.tables[selector] || $(selector).DataTable();
            if (table) {
                table.ajax.reload(callback, resetPaging !== false);
            }
        },

        destroy: function(selector) {
            var table = this.tables[selector] || $(selector).DataTable();
            if (table) {
                table.destroy(true);
                delete this.tables[selector];
            }
        },

        getTable: function(selector) {
            return this.tables[selector] || $(selector).DataTable();
        },

        getData: function(selector, rowSelector) {
            var table = this.getTable(selector);
            if (!table) return null;

            if (rowSelector) {
                return table.row(rowSelector).data();
            }
            return table.rows().data().toArray();
        },

        addRow: function(selector, data, redraw) {
            var table = this.getTable(selector);
            if (table) {
                table.row.add(data).draw(redraw !== false);
            }
        },

        updateRow: function(selector, rowSelector, data) {
            var table = this.getTable(selector);
            if (table) {
                table.row(rowSelector).data(data).draw(false);
            }
        },

        deleteRow: function(selector, rowSelector) {
            var table = this.getTable(selector);
            if (table) {
                table.row(rowSelector).remove().draw(false);
            }
        },

        clear: function(selector) {
            var table = this.getTable(selector);
            if (table) {
                table.clear().draw();
            }
        },

        search: function(selector, value) {
            var table = this.getTable(selector);
            if (table) {
                table.search(value).draw();
            }
        },

        column: function(selector, columnIndex) {
            var table = this.getTable(selector);
            if (table) {
                return table.column(columnIndex);
            }
            return null;
        },

        order: function(selector, orderArray) {
            var table = this.getTable(selector);
            if (table) {
                table.order(orderArray).draw();
            }
        },

        page: function(selector, page) {
            var table = this.getTable(selector);
            if (table) {
                table.page(page).draw(false);
            }
        },

        on: function(selector, event, handler) {
            var table = this.getTable(selector);
            if (table) {
                table.on(event, handler);
            }
        },

        off: function(selector, event) {
            var table = this.getTable(selector);
            if (table) {
                table.off(event);
            }
        }
    };

    window.DataTableHelper = DataTableHelper;

    if (typeof module !== 'undefined' && module.exports) {
        module.exports = DataTableHelper;
    }

})(window, jQuery);