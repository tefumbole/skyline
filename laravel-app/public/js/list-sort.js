(function ($) {
    if (!$ || !$.fn || !$.fn.dataTable) {
        return;
    }

    function textOf(value) {
        return String(value == null ? '' : value)
            .replace(/<[^>]*>/g, ' ')
            .replace(/&nbsp;/g, ' ')
            .replace(/\s+/g, ' ')
            .trim();
    }

    function kind(text) {
        if (/^\d{4}-\d{2}-\d{2}/.test(text) || /^\d{1,2}[\/\-.]\d{1,2}[\/\-.]\d{4}/.test(text)) {
            return 'date';
        }
        var money = text.replace(/\b(XAF|FCFA|CFA)\b/ig, '').trim();
        if (!/[a-z]/i.test(money)) {
            var num = money.replace(/[\s,]/g, '').replace(/[^\d.\-]/g, '');
            if (num !== '' && /^-?\d+(\.\d+)?$/.test(num)) {
                return 'num';
            }
        }
        if (/^[A-Za-z]{3}\s+\d{1,2}/.test(text)) {
            return 'date';
        }
        return 'text';
    }

    function asNumber(text) {
        var money = text.replace(/\b(XAF|FCFA|CFA)\b/ig, '');
        var n = parseFloat(money.replace(/[\s,]/g, '').replace(/[^\d.\-]/g, ''));
        return isNaN(n) ? 0 : n;
    }

    function asTime(text) {
        var iso = text.match(/^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}):(\d{2}))?/);
        if (iso) {
            return new Date(+iso[1], +iso[2] - 1, +iso[3], +(iso[4] || 0), +(iso[5] || 0)).getTime();
        }
        var dmy = text.match(/^(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{4})/);
        if (dmy) {
            return new Date(+dmy[3], +dmy[2] - 1, +dmy[1]).getTime();
        }
        var mon = text.match(/^([A-Za-z]{3})\s+(\d{1,2})(?:\s+(\d{1,2}):(\d{2}))?/);
        if (mon) {
            var parsed = Date.parse(mon[1] + ' ' + mon[2] + ' ' + new Date().getFullYear() + (mon[3] ? ' ' + mon[3] + ':' + mon[4] : ''));
            if (!isNaN(parsed)) {
                return parsed;
            }
        }
        return 0;
    }

    $.fn.dataTable.ext.type.detect.unshift(function (data) {
        if (data == null || data === '') {
            return null;
        }
        var found = kind(textOf(data));
        if (found === 'date') {
            return 'sky-date';
        }
        if (found === 'num') {
            return 'sky-num';
        }
        return null;
    });
    $.fn.dataTable.ext.type.order['sky-date-pre'] = function (data) {
        return asTime(textOf(data));
    };
    $.fn.dataTable.ext.type.order['sky-num-pre'] = function (data) {
        return asNumber(textOf(data));
    };

    var original = $.fn.dataTable;
    function skyTables(options) {
        if (arguments.length && options && typeof options === 'object' && !options.serverSide && options.ordering !== false) {
            var defs = options.columnDefs ? options.columnDefs.slice() : [];
            defs.push({ orderable: true, targets: '_all' });
            defs.push({ orderable: false, targets: 'not-exported' });
            options = $.extend({}, options, { columnDefs: defs });
            arguments[0] = options;
        }
        return original.apply(this, arguments);
    }
    var key;
    for (key in original) {
        if (Object.prototype.hasOwnProperty.call(original, key)) {
            skyTables[key] = original[key];
        }
    }
    $.fn.dataTable = skyTables;
    $.fn.DataTable = skyTables;

    function headerSort(table, index) {
        var body = table.tBodies[0];
        if (!body) {
            return;
        }
        var rows = [].slice.call(body.rows).filter(function (row) {
            return row.cells.length > 1;
        });
        if (!rows.length || !rows[0].cells[index]) {
            return;
        }
        var asc = table.getAttribute('data-sky-sort') !== index + ':asc';
        var sample = rows[0].cells[index].getAttribute('data-sort');
        if (sample == null) {
            sample = textOf(rows[0].cells[index].innerHTML);
        }
        var mode = kind(sample);
        rows.sort(function (a, b) {
            var av = a.cells[index].getAttribute('data-sort');
            var bv = b.cells[index].getAttribute('data-sort');
            if (av == null) av = textOf(a.cells[index].innerHTML);
            if (bv == null) bv = textOf(b.cells[index].innerHTML);
            var result;
            if (mode === 'num') {
                result = asNumber(av) - asNumber(bv);
            } else if (mode === 'date') {
                result = asTime(av) - asTime(bv);
            } else {
                result = av.toLowerCase().localeCompare(bv.toLowerCase());
            }
            return asc ? result : -result;
        });
        rows.forEach(function (row) {
            body.appendChild(row);
        });
        table.setAttribute('data-sky-sort', index + ':' + (asc ? 'asc' : 'desc'));
        [].forEach.call(table.tHead.rows[0].cells, function (cell, i) {
            cell.classList.remove('sky-asc', 'sky-desc');
            if (i === index) {
                cell.classList.add(asc ? 'sky-asc' : 'sky-desc');
            }
        });
    }

    var style = document.createElement('style');
    style.textContent = 'table.pay-table thead th{cursor:pointer;}table.pay-table thead th:first-child{cursor:default;}table.pay-table thead th.sky-asc:after{content:" \\25B2";font-size:10px;}table.pay-table thead th.sky-desc:after{content:" \\25BC";font-size:10px;}';
    document.head.appendChild(style);

    document.addEventListener('click', function (event) {
        if (event.target && event.target.tagName === 'INPUT') {
            return;
        }
        var th = event.target.closest ? event.target.closest('table.pay-table thead th') : null;
        if (!th || th.cellIndex === 0 || !th.parentNode || th.parentNode.parentNode.tagName !== 'THEAD') {
            return;
        }
        headerSort(th.closest('table'), th.cellIndex);
    });
})(window.jQuery);
