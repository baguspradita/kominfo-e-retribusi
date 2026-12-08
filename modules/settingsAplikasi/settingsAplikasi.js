// Script ini akan dijalankan setelah template utama *.html selesai di load
(function() {
    MyApp.renderMainTpl();
    MyApp.loadModuleCss();

    var root = MyApp.$me();
    var form = root.find('#settings-app-form');
    var boolKeys = [
        'public_front_enabled',
        'developer_mode_enabled',
        'captcha_enabled',
        'user_unit_enabled',
        'post_comments_enabled'
    ];
    var numberKeys = [
        'session_idle_timeout_minutes',
        'login_max_failed_attempts',
        'login_lock_minutes',
        'max_file_size'
    ];

    function request(action, data) {
        data = data || {};
        data.Module = MyApp.curMod;
        data.option = 'settings';
        data.action = action;
        return $.ajax({
            url: 'service.php',
            type: 'POST',
            dataType: 'json',
            data: data
        });
    }

    function setLoading(show) {
        root.find('.overlay').toggle(!!show);
    }

    function isBoolKey(key) {
        return $.inArray(key, boolKeys) !== -1;
    }

    function isNumberKey(key) {
        return $.inArray(key, numberKeys) !== -1;
    }

    function fillForm(values) {
        values = values || {};
        $.each(values, function(key, value) {
            var input = form.find('[name="' + key + '"]');
            if (!input.length) return;

            if (input.attr('type') === 'checkbox') {
                input.prop('checked', String(value) === '1');
            } else if (key === 'captcha_secret_key' && value) {
                input.val('__KEEP_EXISTING__');
            } else {
                input.val(value);
            }
        });
    }

    function collectForm() {
        var data = {};

        form.find('[name]').each(function() {
            var input = $(this);
            var name = input.attr('name');

            if (input.attr('type') === 'checkbox') {
                data[name] = input.prop('checked') ? '1' : '0';
            } else {
                data[name] = input.val();
            }
        });

        return data;
    }

    function validate(data) {
        var provider = String(data.captcha_provider || '').toLowerCase();
        var allowedProviders = ['math', 'text', 'recaptcha'];

        if ($.inArray(provider, allowedProviders) === -1) {
            return 'Provider captcha tidak dikenal.';
        }

        var error = '';
        $.each(numberKeys, function(_, key) {
            if (error) return;
            var value = parseInt(data[key], 10);
            if (isNaN(value) || value < 1) {
                error = 'Nilai ' + key + ' harus berupa angka minimal 1.';
            } else {
                data[key] = String(value);
            }
        });

        if (error) return error;

        if (data.captcha_enabled === '1' && provider === 'recaptcha') {
            if (!data.captcha_site_key || !data.captcha_secret_key) {
                return 'Site key dan secret key wajib diisi untuk reCAPTCHA.';
            }
        }

        $.each(boolKeys, function(_, key) {
            data[key] = data[key] === '1' ? '1' : '0';
        });

        return true;
    }

    function loadSettings() {
        setLoading(true);
        request('get').done(function(resp) {
            if (resp.success) {
                fillForm(resp.result || {});
            } else {
                alert(resp.msg || 'Gagal memuat settings');
            }
        }).fail(function() {
            alert('Gagal memuat settings');
        }).always(function() {
            setLoading(false);
        });
    }

    root.on('click', '.btn-refresh-settings', function() {
        loadSettings();
    });

    form.on('focus', '[name="captcha_secret_key"]', function() {
        if ($(this).val() === '__KEEP_EXISTING__') {
            $(this).val('');
        }
    });

    form.on('submit', function(e) {
        e.preventDefault();
        var data = collectForm();
        var validation = validate(data);

        if (validation !== true) {
            alert(validation);
            return;
        }

        setLoading(true);
        request('save', data).done(function(resp) {
            if (resp.success) {
                alert(resp.msg || 'Settings berhasil disimpan');
                fillForm(resp.result || data);
            } else {
                alert(resp.msg || 'Settings gagal disimpan');
            }
        }).fail(function() {
            alert('Settings gagal disimpan');
        }).always(function() {
            setLoading(false);
        });
    });

    loadSettings();
}());

//# sourceURL=settingsAplikasi.js
