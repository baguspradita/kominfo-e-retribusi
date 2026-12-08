// UserManagement — Migrasi ke DataTables 1.10.19
// Pola standar: IIFE + MyApp.module, .off('ns').on('ns'), MyApp.ajax, MyApp.$me(), //# sourceURL=
(function () {
    // Wait for DataTableHelper and DTRender to be ready
    function waitForDependencies(callback) {
        if (window.DataTableHelper && window.DTRender) {
            callback();
        } else {
            setTimeout(function() { waitForDependencies(callback); }, 50);
        }
    }

    waitForDependencies(function() {
        MyApp.renderMainTpl();
        MyApp.loadModuleCss('style.css');
        MyApp.$me('.overlay').hide();

        // Validators
$.validator.addMethod('username', function (value) {
            return /^[a-z0-9._-]+$/.test(value);
        }, 'Username / Group hanya huruf kecil, angka, titik, underscore, atau strip');

        // State
        var selectedGroup = { group_id: 'all', description: 'Semua User' };
        var maxH = MyApp.getContentHeight() - 88;
        var unitEnabled = false;
        var unitOptions = [];
        var groupRows = [];
        var groupFormMode = 'add';
        var passwordCheckTimer = null;
        var passwordCheckRequest = 0;
        var dtUsers = null;

        // Elements
        var $panel = MyApp.$me();
        var $overlay = $panel.find('.overlay');
        var $tableUsers = $panel.find('.table-users');
        var $modalUser = $panel.find('#myModal');
        var $formUser = $panel.find('#form-user');
        var $modalGroup = $panel.find('#groupModal');
        var $formGroup = $panel.find('#form-group');
        var $modalPassword = $panel.find('#passwordModal');
        var $formPassword = $panel.find('#form-password');

    // Helpers
    function getPasswordMessage(input) {
        return input.closest('.form-group').find('.password-check-message');
    }

    function setPasswordMessage(input, state, message) {
        var el = getPasswordMessage(input);
        el.removeClass('text-muted text-danger text-success').addClass(state);
        el.text(message || '');
    }

    function checkPasswordOnServer(input, immediate) {
        var value = input.val();
        var requestId = ++passwordCheckRequest;
        window.clearTimeout(passwordCheckTimer);
        if (!value) {
            setPasswordMessage(input, 'text-muted', '');
            return;
        }
        setPasswordMessage(input, 'text-muted', 'Memeriksa password...');
        passwordCheckTimer = window.setTimeout(function () {
            MyApp.ajax({
                option: 'user',
                action: 'checkPassword',
                data: { password: value }
            }).done(function (resp) {
                if (requestId !== passwordCheckRequest) return;
                setPasswordMessage(input, resp.valid ? 'text-success' : 'text-danger', resp.msg);
            });
        }, immediate ? 0 : 350);
    }

    function setSelectedGroup(group) {
        selectedGroup = group || { group_id: 'all', description: 'Semua User' };
        $panel.find('.current-scope').text(selectedGroup.description || 'Semua User');
        $panel.find('.scope-users').text(selectedGroup.group_id === 'all' ? 'Semua' : selectedGroup.group_id);
        $panel.find('.add-user').toggleClass('disabled', selectedGroup.group_id === 'all');
        $panel.find('.edit-group, .delete-group').toggleClass('disabled', selectedGroup.group_id === 'all');
        $panel.find('.group-list-item').removeClass('active');
        $panel.find('.group-list-item').filter(function () {
            return $(this).attr('data-group-id') === selectedGroup.group_id;
        }).addClass('active');
        reloadUsers();
    }

    function loadUnits() {
        MyApp.ajax({ option: 'user', action: 'unitList' }).done(function (resp) {
            unitEnabled = !!resp.enabled;
            unitOptions = resp.result || [];
            $panel.find('.user-unit-row').toggle(unitEnabled);
            renderUnitOptions();
            if (dtUsers) {
                dtUsers.column(6).visible(unitEnabled);
            }
        });
    }

    function renderUnitOptions(selectedValue) {
        var select = $panel.find('.id-unit-kerja');
        select.html('<option value="">-- pilih unit --</option>');
        $.each(unitOptions, function (index, unit) {
            var label = (unit.kode_unit_kerja ? unit.kode_unit_kerja + ' - ' : '') + unit.unit_kerja;
            select.append('<option value="' + unit.id_unit_kerja + '">' + label + '</option>');
        });
        if (selectedValue != null && selectedValue !== '') {
            select.val(String(selectedValue));
        }
    }

    function showModal(selector) {
        var el = document.querySelector(selector);
        if (window.bootstrap && window.bootstrap.Modal && el) {
            window.bootstrap.Modal.getOrCreateInstance(el).show();
            return;
        }
        $(selector).modal('show');
    }

    function hideModal(selector) {
        var el = document.querySelector(selector);
        if (window.bootstrap && window.bootstrap.Modal && el) {
            window.bootstrap.Modal.getOrCreateInstance(el).hide();
            return;
        }
        $(selector).modal('hide');
    }

    function loadAvailableUsers(groupId) {
        var cbUser = $panel.find('.user_terdaftar');
        cbUser.html('<option value="">-- pilih user terdaftar --</option>');
        if (!groupId || groupId === 'all') return;
        MyApp.ajax({
            option: 'user',
            action: 'available',
            group_id: groupId
        }).done(function (resp) {
            $.each(resp.result || [], function (index, val) {
                cbUser.append('<option value="' + val.user_id + '">' + val.nama + '</option>');
            });
        });
    }

    function reloadUsers() {
        if (dtUsers) dtUsers.ajax.reload();
    }

    function reloadGroups() {
        MyApp.ajax({ option: 'group', action: 'list' }).done(function (resp) {
            groupRows = resp.result || [];
            $panel.find('.group-total').text(groupRows.length);
            renderGroups(groupRows);
        });
    }

    function renderGroups(rows) {
        var wrap = $panel.find('.group-list');
        wrap.empty();
        if (!rows.length) {
            wrap.html('<div class="group-empty">Belum ada group</div>');
            return;
        }
        $.each(rows, function (index, group) {
            var item = $('<button type="button" class="group-list-item">')
                .attr('data-group-id', group.group_id)
                .data('item', group)
                .append('<span class="group-name">' + group.description + '</span>')
                .append('<span class="group-meta">' + group.group_id + '</span>')
                .append('<span class="group-count">' + (group.user || 0) + '</span>');
            if (selectedGroup && selectedGroup.group_id === group.group_id) {
                item.addClass('active');
            }
            wrap.append(item);
        });
    }

    function findSelectedGroupRow() {
        if (!selectedGroup || selectedGroup.group_id === 'all') return null;
        for (var i = 0; i < groupRows.length; i++) {
            if (groupRows[i].group_id === selectedGroup.group_id) return groupRows[i];
        }
        return null;
    }

    function openGroupModal(mode, data) {
        groupFormMode = mode;
        data = data || {};
        $formGroup.trigger('reset');
        $formGroup.find('#group-row-id').val(data.id || '');
        $formGroup.find('#group-id-input').val(data.group_id || '').prop('readonly', mode === 'edit');
        $formGroup.find('#group-description-input').val(data.description || '');
        $formGroup.find('#group-footer-input').val(data.isi_footer || '');
        $formGroup.find('#group-active-input').prop('checked', mode === 'add' || data.active == 1);
        $modalGroup.find('.group-modal-title').text(mode === 'add' ? 'Tambah Group' : 'Edit Group');
        showModal('#groupModal');
    }

    function groupBadges(groupsText) {
        if (!groupsText) return '<span class="badge bg-label-secondary">-</span>';
        return $.map(groupsText.split(','), function (group) {
            return '<span class="user-group-badge">' + group + '</span>';
        }).join(' ');
    }

    function actionButtons(item) {
        var removeDisabled = selectedGroup.group_id === 'all' ? ' disabled' : '';
        var removeTitle = selectedGroup.group_id === 'all' ? 'Pilih group untuk mengeluarkan user' : 'Keluarkan dari group';
        return '<div class="user-actions d-flex gap-1">' +
            '<button type="button" class="btn btn-sm btn-label-success btEditUser" title="Edit user" data-user-id="' + item.user_id + '"><i class="bx bx-edit"></i></button>' +
            '<button type="button" class="btn btn-sm btn-label-warning btPasswordUser" title="Ubah password" data-user-id="' + item.user_id + '"><i class="bx bx-lock"></i></button>' +
            '<button type="button" class="btn btn-sm btn-label-danger btRemoveUser' + removeDisabled + '" title="' + removeTitle + '" data-user-id="' + item.user_id + '"><i class="bx bx-x"></i></button>' +
            '</div>';
    }

    MyApp.module.openModal = function (flag, data) {
        if (flag === 'add' && (!selectedGroup || selectedGroup.group_id === 'all')) {
            alert('Pilih group terlebih dahulu dari panel kanan');
            return;
        }

        $formUser.trigger('reset');
        $formUser.find('#flag').val(flag);
        $formUser.find('#group-id').val(selectedGroup.group_id || data.group_id || '');
        $formUser.find('#isadmin').prop('checked', false);
        renderUnitOptions('');
        $formUser.find('.username').prop('readonly', false);
        $formUser.find('.password').prop('required', flag === 'add');
        $formUser.find('.password-row').toggle(flag === 'add');
        $formUser.find('.existing-user-row').toggle(flag === 'add');
        $formUser.find('.user-unit-row').toggle(unitEnabled);

        if (flag === 'add') {
            $modalUser.find('.modal-title').text('Tambah User Baru di ' + selectedGroup.description);
        } else {
            MyApp.setFormValues('#form-user', data);
            $formUser.find('#group-id').val(data.group_id || selectedGroup.group_id || '');
            renderUnitOptions(data.id_unit_kerja);
            $formUser.find('#flag').val('edit');
            $formUser.find('#isadmin').prop('checked', data.isadmin == 1);
            $modalUser.find('.modal-title').text('Edit ' + data.nama);
            $formUser.find('.password').prop('required', false).val('');
            $formUser.find('.username').prop('readonly', true);
        }

        $modalUser
            .off('shown.bs.modal.usermgmt')
            .on('shown.bs.modal.usermgmt', function () {
                loadAvailableUsers($formUser.find('#group-id').val());
            })
            .off('hide.bs.modal.usermgmt')
            .on('hide.bs.modal.usermgmt', function () {
                reloadGroups();
                reloadUsers();
            });
        showModal('#myModal');
    };

    function openPasswordModal(data) {
        $formPassword.trigger('reset');
        $formPassword.find('#password-user-id').val(data.user_id);
        $modalPassword.find('.password-user-name').text(data.nama + ' (' + data.username + ')');
        showModal('#passwordModal');
    }

    // --- Inisialisasi DataTables Users ---
    function initUsersTable() {
        if (dtUsers) {
            dtUsers.destroy();
        }

        dtUsers = DataTableHelper.init($tableUsers, {
            processing: true,
            serverSide: false,
            paging: true,
            ordering: true,
            searching: true,
            info: true,
            ajax: {
                url: 'service.php',
                type: 'POST',
                data: function (d) {
                    d.Module = MyApp.curMod;
                    d.option = 'user';
                    d.action = 'list';
                    d.par1 = selectedGroup && selectedGroup.group_id ? selectedGroup.group_id : 'all';
                },
                dataSrc: function (resp) {
                    var rows = resp.result || [];
                    var activeRows = 0;
                    $.each(rows, function (index, row) {
                        row._rownum = index + 1;
                        if (row.active == 1) activeRows++;
                    });
                    $panel.find('.total-users').text(rows.length);
                    $panel.find('.active-users').text(activeRows);
                    return rows;
                },
                error: function () {
                    showToast('Error koneksi server', 'danger');
                    return [];
                }
            },
            columns: [
                { data: '_rownum', title: 'No', width: '35px', className: 'text-center', orderable: false },
                {
                    title: 'Aksi',
                    width: '120px',
                    orderable: false,
                    searchable: false,
                    render: function (data, type, row) {
                        if (type !== 'display') return '';
                        return actionButtons(row);
                    }
                },
                { data: 'username', title: 'Username', width: '120px' },
                { data: 'nama', title: 'Nama Lengkap', width: '180px' },
                { data: 'email', title: 'Email', width: '200px' },
                { data: 'nohp', title: 'No HP', width: '120px' },
                {
                    data: 'unit_kerja',
                    title: 'Unit',
                    width: '150px',
                    visible: unitEnabled
                },
                {
                    data: 'active',
                    title: 'Aktif',
                    width: '50px',
                    className: 'text-center',
                    orderable: false,
                    render: function (data, type, row) {
                        if (type !== 'display') return data;
                        return '<input type="checkbox" class="dt-checkbox" ' + (data == 1 || data === true ? 'checked' : '') + ' disabled>';
                    }
                },
                {
                    data: 'user_groups',
                    title: 'Groups',
                    width: '180px',
                    orderable: false,
                    render: function (data, type, row) {
                        if (type !== 'display') return data;
                        return groupBadges(data);
                    }
                }
            ],
            rowCallback: function (row, data) {
                $(row).attr('data-user-id', data.user_id);
            },
            drawCallback: function () {
                if ($.fn.tooltip) {
                    $panel.find('[data-bs-toggle="tooltip"]').each(function () {
                        new bootstrap.Tooltip(this);
                    });
                }
            }
        });
    }

    // --- Event binding (namespaced) ---
    $panel.off('click.usermgmt')
        // User table actions
        .on('click.usermgmt', '.btEditUser', function (e) {
            e.stopPropagation();
            var userId = $(this).data('user-id');
            var rowData = dtUsers.row($(this).closest('tr')).data();
            if (rowData) MyApp.module.openModal('edit', rowData);
        })
        .on('click.usermgmt', '.btPasswordUser', function (e) {
            e.stopPropagation();
            var rowData = dtUsers.row($(this).closest('tr')).data();
            if (rowData) openPasswordModal(rowData);
        })
        .on('click.usermgmt', '.btRemoveUser', function (e) {
            e.stopPropagation();
            if ($(this).hasClass('disabled')) {
                alert('Pilih group terlebih dahulu dari panel kanan');
                return;
            }
            var rowData = dtUsers.row($(this).closest('tr')).data();
            if (!rowData) return;
            if (!confirm('Keluarkan user ' + rowData.username + ' dari group ' + selectedGroup.group_id + '?')) return;
            rowData.group_id = selectedGroup.group_id;
            $overlay.removeClass('d-none');
            MyApp.ajax({ option: 'user', action: 'delete', data: rowData }).done(function (resp) {
                $overlay.addClass('d-none');
                if (resp.success) {
                    reloadUsers();
                    reloadGroups();
                } else {
                    showToast('Gagal: ' + (resp.msg || 'Unknown error'), 'danger');
                }
            }).fail(function () {
                $overlay.addClass('d-none');
                showToast('Error koneksi server', 'danger');
            });
        })
        // Toolbar actions
        .on('click.usermgmt', '.add-user', function () {
            MyApp.module.openModal('add', selectedGroup || {});
        })
        .on('click.usermgmt', '.refresh-user', function () {
            reloadUsers();
            reloadGroups();
        })
        // Group panel actions
        .on('click.usermgmt-group', '.all-users-filter', function (e) {
            e.preventDefault();
            setSelectedGroup({ group_id: 'all', description: 'Semua User' });
        })
        .on('click.usermgmt-group', '.group-list-item', function (e) {
            e.preventDefault();
            setSelectedGroup($(this).data('item'));
        })
        .on('click.usermgmt-group', '.add-group', function (e) {
            e.preventDefault();
            openGroupModal('add', {});
        })
        .on('click.usermgmt-group', '.edit-group', function (e) {
            e.preventDefault();
            if ($(this).hasClass('disabled')) {
                alert('Pilih group terlebih dahulu');
                return;
            }
            openGroupModal('edit', findSelectedGroupRow());
        })
        .on('click.usermgmt-group', '.delete-group', function (e) {
            e.preventDefault();
            var group = findSelectedGroupRow();
            if (!group) {
                alert('Pilih group terlebih dahulu');
                return;
            }
            if (!confirm('Hapus group ' + group.group_id + '?')) return;
            $overlay.removeClass('d-none');
            MyApp.ajax({ option: 'group', action: 'delete', data: group }).done(function (resp) {
                $overlay.addClass('d-none');
                if (resp.success) {
                    setSelectedGroup({ group_id: 'all', description: 'Semua User' });
                    reloadGroups();
                } else {
                    showToast('Gagal: ' + (resp.msg || 'Unknown error'), 'danger');
                }
            }).fail(function () {
                $overlay.addClass('d-none');
                showToast('Error koneksi server', 'danger');
            });
        });

    // Form User Submit
    $formUser.off('submit.usermgmt').on('submit.usermgmt', function (e) {
        if (e.isDefaultPrevented()) return;
        e.preventDefault();

        var flag = $formUser.find('#flag').val();
        var password = $formUser.find('#password').val();
        var passwordConfirm = $formUser.find('#inputPasswordConfirm').val();

        if ((flag === 'add' || password !== '') && password !== passwordConfirm) {
            alert('Konfirmasi password tidak cocok');
            $formUser.find('#inputPasswordConfirm').focus();
            return;
        }

        var formData = $formUser.serializeArray();
        var datastring = {};
        $.each(formData, function (_, row) {
            datastring[row.name] = row.value;
        });

        $overlay.removeClass('d-none');
        MyApp.ajax({
            option: 'user',
            action: flag === 'add' ? 'add' : 'edit',
            data: datastring
        }).done(function (resp) {
            $overlay.addClass('d-none');
            if (resp.success) {
                showToast(resp.msg || 'Berhasil menyimpan data', 'success');
                hideModal('#myModal');
                reloadUsers();
            } else {
                showToast('Gagal: ' + (resp.msg || 'Unknown error'), 'danger');
            }
        }).fail(function () {
            $overlay.addClass('d-none');
            showToast('Error koneksi server', 'danger');
        });
    });

    // Form Password Submit
    $formPassword.off('submit.usermgmt').on('submit.usermgmt', function (e) {
        e.preventDefault();
        var pwd = $formPassword.find('#password-new').val();
        var pwd2 = $formPassword.find('#password-confirm').val();
        if (pwd !== pwd2) {
            alert('Konfirmasi password tidak cocok');
            return;
        }
        var formData = $formPassword.serializeArray();
        var datastring = {};
        $.each(formData, function (_, row) {
            datastring[row.name] = row.value;
        });
        $overlay.removeClass('d-none');
        MyApp.ajax({
            option: 'user',
            action: 'password',
            data: datastring
        }).done(function (resp) {
            $overlay.addClass('d-none');
            if (resp.success) {
                showToast(resp.msg || 'Password berhasil diperbarui', 'success');
                hideModal('#passwordModal');
            } else {
                showToast('Gagal: ' + (resp.msg || 'Unknown error'), 'danger');
            }
        }).fail(function () {
            $overlay.addClass('d-none');
            showToast('Error koneksi server', 'danger');
        });
    });

    // Form Group Submit
    $formGroup.off('submit.usermgmt').on('submit.usermgmt', function (e) {
        e.preventDefault();
        var formData = $formGroup.serializeArray();
        var datastring = {};
        $.each(formData, function (_, row) {
            datastring[row.name] = row.value;
        });
        datastring.active = $formGroup.find('#group-active-input').is(':checked') ? 1 : 0;

        $overlay.removeClass('d-none');
        MyApp.ajax({
            option: 'group',
            action: groupFormMode === 'add' ? 'add' : 'edit',
            data: datastring
        }).done(function (resp) {
            $overlay.addClass('d-none');
            if (resp.success) {
                showToast('Group berhasil disimpan', 'success');
                hideModal('#groupModal');
                reloadGroups();
                if (groupFormMode === 'edit') {
                    setSelectedGroup({ group_id: datastring.group_id, description: datastring.description });
                }
            } else {
                showToast('Gagal: ' + (resp.msg || 'Unknown error'), 'danger');
            }
        }).fail(function () {
            $overlay.addClass('d-none');
            showToast('Error koneksi server', 'danger');
        });
    });

    // Password visibility toggle
    $(document)
        .off('keyup.usermgmt-check-password change.usermgmt-check-password', '#password, #password-new')
        .on('keyup.usermgmt-check-password change.usermgmt-check-password', '#password, #password-new', function (e) {
            checkPasswordOnServer($(this), e.type === 'change');
        });

    $(document)
        .off('mousedown.usermgmt-password touchstart.usermgmt-password keydown.usermgmt-password', '.toggle-password')
        .on('mousedown.usermgmt-password touchstart.usermgmt-password keydown.usermgmt-password', '.toggle-password', function (e) {
            if (e.type === 'keydown' && e.which !== 13 && e.which !== 32) return;
            $($(this).attr('data-password-target')).attr('type', 'text');
        })
        .off('mouseup.usermgmt-password mouseleave.usermgmt-password touchend.usermgmt-password touchcancel.usermgmt-password keyup.usermgmt-password blur.usermgmt-password', '.toggle-password')
        .on('mouseup.usermgmt-password mouseleave.usermgmt-password touchend.usermgmt-password touchcancel.usermgmt-password keyup.usermgmt-password blur.usermgmt-password', '.toggle-password', function () {
            $($(this).attr('data-password-target')).attr('type', 'password');
        });

    // Search filter - use DataTables built-in search
    $panel.find('.search-user').off('input.usermgmt').on('input.usermgmt', debounce(function () {
        if (dtUsers) dtUsers.search($(this).val()).draw();
    }, 300));

    $panel.find('.search-group').off('input.usermgmt').on('input.usermgmt', function () {
        var key = this.value.toLowerCase();
        var rows = key.length < 3 ? groupRows : $.grep(groupRows, function (group) {
            return ((group.group_id || '') + ' ' + (group.description || '')).toLowerCase().indexOf(key) !== -1;
        });
        renderGroups(rows);
    });

    // BT Add Existing User
    $panel.find('#btAddUser').off('click.usermgmt').on('click.usermgmt', function () {
        var userId = $panel.find('.user_terdaftar').val();
        var groupId = $panel.find('.group-id').val();
        if (!userId || !groupId) {
            alert('Pilih user terdaftar terlebih dahulu');
            return;
        }
        $overlay.removeClass('d-none');
        MyApp.ajax({
            option: 'user',
            action: 'addExisting',
            userid: userId,
            group_id: groupId
        }).done(function (resp) {
            $overlay.addClass('d-none');
            if (resp.success) {
                $panel.find('.user_terdaftar').val('');
                showToast(resp.msg || 'Berhasil menyimpan data', 'success');
                hideModal('#myModal');
            } else {
                showToast('Gagal: ' + (resp.msg || 'Unknown error'), 'danger');
            }
        }).fail(function () {
            $overlay.addClass('d-none');
            showToast('Error koneksi server', 'danger');
        });
    });

    // Toast Notification
    function showToast(message, type) {
        var bgClass = {
            success: 'bg-success',
            danger: 'bg-danger',
            warning: 'bg-warning',
            info: 'bg-info'
        }[type] || 'bg-info';

        var iconMap = {
            success: 'bx-check-circle',
            danger: 'bx-x-circle',
            warning: 'bx-error-circle',
            info: 'bx-info-circle'
        }[type] || 'bx-info-circle';

        var toastHtml = '<div class="toast align-items-center text-white ' + bgClass + ' border-0" role="alert" aria-live="assertive" aria-atomic="true">' +
            '<div class="d-flex">' +
            '<div class="toast-body"><i class="bx ' + iconMap + ' me-2"></i>' + message + '</div>' +
            '<button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>' +
            '</div>' +
            '</div>';

        var $container = $('#toastContainer');
        if (!$container.length) {
            $container = $('<div id="toastContainer" class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1080;"></div>');
            $('body').append($container);
        }
        var $toast = $(toastHtml);
        $container.append($toast);
        var toast = new bootstrap.Toast($toast[0], { delay: 3000 });
        toast.show();
        $toast.on('hidden.bs.toast', function () { $(this).remove(); });
    }

    // Debounce helper
    function debounce(fn, delay) {
        var timer;
        return function () {
            var ctx = this, args = arguments;
            clearTimeout(timer);
            timer = setTimeout(function () { fn.apply(ctx, args); }, delay);
        };
    }

    // Init
    loadUnits();
    reloadGroups();
    setSelectedGroup(selectedGroup);
    initUsersTable();

    // Init tooltips
    var tooltipTriggerList = [].slice.call($panel.find('[data-bs-toggle="tooltip"]').get());
    tooltipTriggerList.map(function (el) { return new bootstrap.Tooltip(el); });
    });
})();
//# sourceURL=UserManagement.js
