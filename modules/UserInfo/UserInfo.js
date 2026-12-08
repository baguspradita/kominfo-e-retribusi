// Script ini akan dijalankan setelah template utama *.html selesai di load
(function() {
    MyApp.renderMainTpl();
    MyApp.loadModuleCss();

    var root = MyApp.$me();
    var currentUser = null;

    function formatLogin(value) {
        if (!value) {
            return '-';
        }
        var parts = value.split(' ');
        if (parts.length < 2) {
            return value;
        }
        return parts[0].split('-').reverse().join('/') + ' ' + parts[1];
    }

    function setText(selector, value) {
        root.find(selector).text(value || '-');
    }

    function renderGroups(groups) {
        var container = root.find('.profile-groups');
        container.empty();
        if (!groups) {
            container.append('<span class="badge bg-label-secondary">Tanpa Grup</span>');
            return;
        }
        $.each(String(groups).split(','), function(_, group) {
            group = $.trim(group);
            if (group !== '') {
                container.append('<span class="badge bg-label-primary">' + group + '</span>');
            }
        });
    }

    function fillProfile(user) {
        currentUser = user || {};
        setText('.profile-name', currentUser.nama);
        setText('.profile-username', currentUser.username);
        setText('.profile-email', currentUser.email);
        setText('.profile-nohp', currentUser.nohp);
        setText('.profile-level', currentUser.level_name);
        setText('.profile-login', formatLogin(currentUser.time_login));
        renderGroups(currentUser.group_id);

        root.find('#username').val(currentUser.username || '');
        root.find('#nama').val(currentUser.nama || '');
        root.find('#email').val(currentUser.email || '');
        root.find('#nohp').val(currentUser.nohp || '');
        root.find('#level').val(currentUser.level_name || '');
    }

    function loadProfile() {
        MyApp.ajax({
            option: 'userinfo',
            action: 'getDataUser'
        }).done(function(resp) {
            if (resp.success && resp.result && resp.result.length > 0) {
                fillProfile(resp.result[0]);
            }
        });
    }

    function setPasswordFeedback(valid, message) {
        root.find('.password-feedback')
            .toggleClass('text-success', valid)
            .toggleClass('text-danger', !valid)
            .text(message);
    }

    function setMatchFeedback(valid, message) {
        root.find('.password-match-feedback')
            .toggleClass('text-success', valid)
            .toggleClass('text-danger', !valid)
            .text(message);
    }

    function checkPasswordPolicy() {
        var password = root.find('#password').val();
        if (password === '') {
            setPasswordFeedback(false, 'Password wajib diisi');
            return;
        }

        MyApp.ajax({
            option: 'userinfo',
            action: 'checkPassword',
            data: {
                password: password
            }
        }).done(function(resp) {
            setPasswordFeedback(!!resp.valid, resp.msg || 'Password tidak valid');
        });
    }

    function checkPasswordMatch() {
        var password = root.find('#password').val();
        var password2 = root.find('#password2').val();
        if (password2 === '') {
            setMatchFeedback(false, 'Masukkan ulang password baru.');
            return false;
        }
        if (password !== password2) {
            setMatchFeedback(false, 'Konfirmasi password belum sama.');
            return false;
        }
        setMatchFeedback(true, 'Konfirmasi password sudah sama.');
        return true;
    }

    root.find('#form-user-profile').on('submit', function(e) {
        e.preventDefault();
        MyApp.ajax({
            option: 'userinfo',
            action: 'saveProfile',
            data: $(this).serializeArray()
        }).done(function(resp) {
            alert(resp.msg || (resp.success ? 'Profil berhasil disimpan' : 'Profil gagal disimpan'));
            if (resp.success) {
                loadProfile();
            }
        });
    });

    root.find('#form-user-password').on('submit', function(e) {
        e.preventDefault();
        if (!checkPasswordMatch()) {
            return;
        }
        MyApp.ajax({
            option: 'userinfo',
            action: 'savePassword',
            data: $(this).serializeArray()
        }).done(function(resp) {
            alert(resp.msg || (resp.success ? 'Password berhasil diperbarui' : 'Password gagal diperbarui'));
            if (resp.success) {
                root.find('#form-user-password')[0].reset();
                setPasswordFeedback(false, 'Minimal 8 karakter.');
                setMatchFeedback(false, 'Masukkan ulang password baru.');
            }
        });
    });

    root.find('#password').on('keyup change', function() {
        checkPasswordPolicy();
        checkPasswordMatch();
    });

    root.find('#password2').on('keyup change', function() {
        checkPasswordMatch();
    });

    root.find('.toggle-password').on('mousedown touchstart', function(e) {
        e.preventDefault();
        var target = root.find($(this).attr('data-password-target'));
        target.attr('type', 'text');
    }).on('mouseup mouseleave touchend touchcancel', function(e) {
        e.preventDefault();
        var target = root.find($(this).attr('data-password-target'));
        target.attr('type', 'password');
    });

    loadProfile();
})();

//# sourceURL=UserInfo.js
