(function() {
    MyApp.renderMainTpl();
    MyApp.loadModuleCss('style.css');

    var selectedSessionId = '';
    var sessions = [];

    function esc(value) {
        return $('<div>').text(value == null ? '' : value).html();
    }

    function getTime(value) {
        if (!value || value.indexOf(' ') === -1) return '-';
        return value.split(' ')[1] || '-';
    }

    function getDate(value) {
        if (!value || value.indexOf(' ') === -1) return '-';
        return value.split(' ')[0].split('-').reverse().join('/');
    }

    function statusBadge(value) {
        var status = value || '-';
        var color = status === 'active' ? 'success' : 'secondary';
        return '<span class="badge bg-label-' + color + '">' + esc(status) + '</span>';
    }

    function shortSession(value) {
        return value ? value.substring(0, 18) + '...' : '-';
    }

    function setLoading(selector) {
        MyApp.$me(selector).html('<div class="log-empty"><div class="spinner-border spinner-border-sm text-primary me-2"></div>Memuat data...</div>');
    }

    function setEmpty(selector, message) {
        MyApp.$me(selector).html('<div class="log-empty">' + esc(message) + '</div>');
    }

    function renderSessions(rows) {
        var box = MyApp.$me('.session-list');
        if (!rows.length) {
            setEmpty('.session-list', 'Belum ada sesi user');
            return;
        }

        var html = '';
        $.each(rows, function(_, item) {
            var active = selectedSessionId === item.session_id ? ' active' : '';
            html += '<button type="button" class="session-item' + active + '" data-session="' + esc(item.session_id || '') + '">' +
                '<span class="session-title">' + esc(item.user_id || '-') + '</span>' +
                '<span class="session-status">' + statusBadge(item.session_status) + '</span>' +
                '<span class="session-line"><i class="bx bx-map"></i> ' + esc(item.ip_address || '-') + '</span>' +
                '<span class="session-line"><i class="bx bx-time"></i> ' + getDate(item.time_login) + ' ' + getTime(item.time_login) + '</span>' +
                '<span class="session-code">' + esc(shortSession(item.session_id)) + '</span>' +
                '</button>';
        });
        box.html(html);
    }

    function renderActivities(rows) {
        var box = MyApp.$me('.activity-list');
        if (!rows.length) {
            setEmpty('.activity-list', 'Belum ada aktivitas pada sesi ini');
            return;
        }

        var html = '';
        $.each(rows, function(_, item) {
            html += '<div class="activity-item">' +
                '<div class="activity-main">' +
                    '<div><span class="activity-time">' + getTime(item.date) + '</span> <span class="activity-module">' + esc(item.module || '-') + '</span></div>' +
                    '<strong>' + esc(item.action || '-') + '</strong>' +
                    '<small>' + esc(item.remote_addr || '-') + ' / ' + esc(item.client_addr || '-') + '</small>' +
                '</div>' +
                '<pre class="activity-data">' + esc(item.data || '-') + '</pre>' +
                '</div>';
        });
        box.html(html);
    }

    function loadActivities(item) {
        if (!item || !item.session_id) {
            selectedSessionId = '';
            MyApp.$me('.selected-session-text').text('Pilih sesi untuk melihat detail aktivitas.');
            setEmpty('.activity-list', 'Pilih sesi untuk melihat detail aktivitas');
            renderSessions(sessions);
            return;
        }

        selectedSessionId = item.session_id;
        MyApp.$me('.selected-session-text').text((item.user_id || '-') + ' | ' + (item.ip_address || '-') + ' | ' + (item.time_login || '-'));
        renderSessions(sessions);
        setLoading('.activity-list');
        MyApp.ajax(['log', 'list', item.session_id]).done(function(resp) {
            renderActivities(resp.result || []);
        });
    }

    function loadSessions() {
        setLoading('.session-list');
        setLoading('.activity-list');
        MyApp.ajax(['session', 'list']).done(function(resp) {
            sessions = resp.result || [];
            selectedSessionId = sessions.length ? sessions[0].session_id : '';
            renderSessions(sessions);
            if (sessions.length) {
                loadActivities(sessions[0]);
            } else {
                setEmpty('.activity-list', 'Belum ada aktivitas');
            }
        });
    }

    MyApp.$me('.session-list').off('click.logactivity').on('click.logactivity', '.session-item', function() {
        var sessionId = $(this).data('session');
        var item = null;
        $.each(sessions, function(_, row) {
            if (row.session_id === sessionId) {
                item = row;
                return false;
            }
        });
        loadActivities(item);
    });

    MyApp.$me('.refresh-log-activity').off('click.logactivity').on('click.logactivity', loadSessions);
    loadSessions();
})();

//# sourceURL=LogActivity.js
