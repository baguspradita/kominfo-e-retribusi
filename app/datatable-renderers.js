/**
 * DataTables Renderers
 * Reusable column renderers for common patterns in BaseFW
 * Compatible with DataTables 1.10.x
 */
(function(window, $, undefined) {
    'use strict';

    var DTRender = {
        number: function(decimals, decimalSep, thousandsSep) {
            decimals = decimals !== undefined ? decimals : 2;
            decimalSep = decimalSep || ',';
            thousandsSep = thousandsSep || '.';

            return function(data, type, row, meta) {
                if (type === 'sort' || type === 'type') {
                    return data;
                }
                if (data === null || data === undefined || data === '') {
                    return type === 'display' ? '0' : 0;
                }
                var num = Number(data);
                if (isNaN(num)) {
                    return type === 'display' ? data : 0;
                }
                if (type === 'display') {
                    return num.toLocaleString('id-ID', {
                        minimumFractionDigits: decimals,
                        maximumFractionDigits: decimals
                    });
                }
                return num;
            };
        },

        numberInt: function() {
            return DTRender.number(0);
        },

        currency: function(symbol, decimals) {
            symbol = symbol || 'Rp ';
            decimals = decimals !== undefined ? decimals : 2;
            var numRenderer = DTRender.number(decimals);
            return function(data, type, row, meta) {
                var formatted = numRenderer(data, type, row, meta);
                if (type === 'display' && formatted !== '0' && formatted !== 0) {
                    return symbol + formatted;
                }
                return formatted;
            };
        },

        badge: function(statusMap, defaultClass) {
            defaultClass = defaultClass || 'bg-label-secondary';
            return function(data, type, row, meta) {
                if (type !== 'display') return data;
                var cls = statusMap[data] || defaultClass;
                var label = (typeof statusMap === 'function') ? statusMap(data, row) : (statusMap[data] ? data : (data || '-'));
                if (typeof statusMap === 'object' && statusMap[data]) {
                    label = statusMap[data].label || data;
                    cls = statusMap[data].class || defaultClass;
                }
                return '<span class="badge ' + cls + '">' + label + '</span>';
            };
        },

        statusBadge: function(map) {
            var defaultMap = {
                1: { label: 'Aktif', class: 'bg-label-success' },
                0: { label: 'Tidak Aktif', class: 'bg-label-danger' },
                true: { label: 'Ya', class: 'bg-label-success' },
                false: { label: 'Tidak', class: 'bg-label-danger' },
                'Y': { label: 'Ya', class: 'bg-label-success' },
                'N': { label: 'Tidak', class: 'bg-label-danger' },
                'lunas': { label: 'Lunas', class: 'bg-label-success' },
                'belum': { label: 'Belum Bayar', class: 'bg-label-warning' },
                'pending': { label: 'Pending', class: 'bg-label-warning' },
                'approved': { label: 'Disetujui', class: 'bg-label-success' },
                'rejected': { label: 'Ditolak', class: 'bg-label-danger' }
            };
            map = $.extend({}, defaultMap, map || {});
            return DTRender.badge(map);
        },

        checkbox: function(checkedValue, uncheckedValue) {
            checkedValue = checkedValue !== undefined ? checkedValue : 1;
            uncheckedValue = uncheckedValue !== undefined ? uncheckedValue : 0;
            return function(data, type, row, meta) {
                if (type !== 'display') return data;
                var checked = (data == checkedValue || data === true || data === '1' || data === 'true');
                return '<input type="checkbox" class="dt-checkbox" ' + (checked ? 'checked' : '') + ' disabled>';
            };
        },

        actions: function(buttons, options) {
            options = $.extend({
                wrapperClass: 'd-flex gap-1 justify-content-center',
                buttonClass: 'btn btn-sm',
                tooltip: true
            }, options || {});

            return function(data, type, row, meta) {
                if (type !== 'display') return '';

                var html = '<div class="' + options.wrapperClass + '">';
                $.each(buttons, function(i, btn) {
                    var btnClass = options.buttonClass + ' ' + (btn.class || 'btn-label-primary');
                    var title = btn.title || btn.text || '';
                    var icon = btn.icon ? '<i class="' + btn.icon + '"></i>' : '';
                    var text = btn.text ? ' ' + btn.text : '';
                    var attrs = '';

                    if (btn.attrs) {
                        $.each(btn.attrs, function(key, val) {
                            attrs += ' ' + key + '="' + val + '"';
                        });
                    }

                    if (btn.data) {
                        $.each(btn.data, function(key, val) {
                            attrs += ' data-' + key + '="' + val + '"';
                        });
                    }

                    var clickHandler = btn.click ? 'onclick="' + btn.click + '"' : '';

                    html += '<button type="button" class="' + btnClass + '" title="' + title + '"' + attrs + clickHandler + '>' + icon + text + '</button>';
                });
                html += '</div>';
                return html;
            };
        },

        actionButtons: function(row, actions) {
            var html = '<div class="d-flex gap-1 justify-content-center">';
            $.each(actions, function(key, action) {
                var btnClass = action.class || 'btn btn-sm btn-label-primary';
                var icon = action.icon || 'bx bx-cog';
                var title = action.title || key;
                var dataAttrs = action.data ? ' data-' + action.data + '="' + (row[action.dataKey] || row.id) + '"' : '';
                var click = action.click ? 'onclick="' + action.click.replace('{id}', row[action.dataKey] || row.id) + '"' : '';

                html += '<button type="button" class="' + btnClass + '" title="' + title + '"' + dataAttrs + click + '>';
                html += '<i class="' + icon + '"></i>';
                html += '</button>';
            });
            html += '</div>';
            return html;
        },

        date: function(format) {
            format = format || 'DD/MM/YYYY';
            return function(data, type, row, meta) {
                if (!data || data === '0000-00-00' || data === '0000-00-00 00:00:00') return type === 'display' ? '-' : '';
                if (type === 'sort' || type === 'type') return data;

                if (window.moment) {
                    return moment(data).format(format);
                }
                var d = new Date(data);
                if (isNaN(d.getTime())) return data;
                var dd = String(d.getDate()).padStart(2, '0');
                var mm = String(d.getMonth() + 1).padStart(2, '0');
                var yyyy = d.getFullYear();
                return dd + '/' + mm + '/' + yyyy;
            };
        },

        datetime: function(format) {
            format = format || 'DD/MM/YYYY HH:mm';
            return function(data, type, row, meta) {
                if (!data || data === '0000-00-00 00:00:00') return type === 'display' ? '-' : '';
                if (type === 'sort' || type === 'type') return data;

                if (window.moment) {
                    return moment(data).format(format);
                }
                return DTRender.date('DD/MM/YYYY')(data, type, row, meta) + ' ' + new Date(data).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
            };
        },

        ellipsis: function(length) {
            length = length || 50;
            return function(data, type, row, meta) {
                if (type !== 'display') return data;
                if (!data) return '-';
                var str = String(data);
                if (str.length <= length) return str;
                return str.substring(0, length) + '...';
            };
        },

        html: function() {
            return function(data, type, row, meta) {
                if (type !== 'display') return data;
                return data || '-';
            };
        },

        index: function(startFrom) {
            startFrom = startFrom !== undefined ? startFrom : 1;
            return function(data, type, row, meta) {
                if (type === 'display') {
                    return meta.row + startFrom;
                }
                return meta.row + startFrom;
            };
        },

        rowNumber: function() {
            return DTRender.index(1);
        },

        image: function(width, height) {
            width = width || 50;
            height = height || 50;
            return function(data, type, row, meta) {
                if (type !== 'display') return data;
                if (!data) return '-';
                return '<img src="' + data + '" alt="" style="width:' + width + 'px;height:' + height + 'px;object-fit:cover;border-radius:4px;">';
            };
        },

        link: function(urlTemplate, textTemplate, target) {
            target = target || '_blank';
            return function(data, type, row, meta) {
                if (type !== 'display') return data;
                if (!data) return '-';
                var url = urlTemplate.replace('{value}', encodeURIComponent(data));
                var text = textTemplate ? textTemplate.replace('{value}', data) : data;
                return '<a href="' + url + '" target="' + target + '">' + text + '</a>';
            };
        },

        format: function(template) {
            return function(data, type, row, meta) {
                if (type !== 'display') return data;
                if (!template) return data || '-';
                var result = template;
                if (row) {
                    result = result.replace(/\{(\w+)\}/g, function(match, key) {
                        return row[key] !== undefined ? row[key] : match;
                    });
                }
                result = result.replace('{value}', data);
                return result;
            };
        },

        conditional: function(conditions, defaultRender) {
            return function(data, type, row, meta) {
                for (var i = 0; i < conditions.length; i++) {
                    var cond = conditions[i];
                    var match = false;
                    if (typeof cond.if === 'function') {
                        match = cond.if(data, row, meta);
                    } else if (cond.if instanceof RegExp) {
                        match = cond.if.test(data);
                    } else {
                        match = data == cond.if;
                    }
                    if (match) {
                        if (typeof cond.then === 'function') {
                            return cond.then(data, type, row, meta);
                        }
                        return cond.then;
                    }
                }
                if (defaultRender) {
                    return typeof defaultRender === 'function' ? defaultRender(data, type, row, meta) : defaultRender;
                }
                return data;
            };
        }
    };

    window.DTRender = DTRender;

    if (typeof module !== 'undefined' && module.exports) {
        module.exports = DTRender;
    }

})(window, jQuery);