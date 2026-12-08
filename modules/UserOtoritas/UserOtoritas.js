// Script ini akan dijalankan setelah template utama *.html selesai di load
(function() {
    MyApp.module.gid = '';
    MyApp.module.uid = '';

    MyApp.module.cekModuleCheked = function(module_id) {
        var allChecked = true;
        var actions = MyApp.$me('.uo-action.' + module_id + ' :checkbox');

        if (!actions.length) {
            allChecked = false;
        }

        actions.each(function() {
            allChecked = allChecked && this.checked;
        });

        MyApp.$me('.uo-module.' + module_id + ' :checkbox').prop('checked', allChecked);
    };

    MyApp.module.clearAuthority = function() {
        MyApp.$me('.table-otoritas :checkbox').prop('checked', false);
    };

    MyApp.module.loadAuthority = function(gid) {
        if (!gid) {
            MyApp.module.clearAuthority();
            return;
        }

        MyApp.module.clearAuthority();
        MyApp.ajax(['userotoritas', 'list', gid, '']).done(function(oto) {
            if (oto.success) {
                oto.result.forEach(function(item) {
                    $('.mod-userotoritas .' + item.module_id + '_' + item.action_id).prop('checked', !!parseInt(item.selected, 10));
                });

                MyApp.$me('.uo-module input:checkbox').each(function() {
                    MyApp.module.cekModuleCheked(this.getAttribute('data-id'));
                });
            }
        });
    };

    MyApp.ajax(['userotoritas', 'listUserGroup']).done(function(users) {
        MyApp.ajax(['userotoritas', 'list']).done(function(oto) {
            var data = {
                users: users,
                group_total: users.length,
                oto: oto.result
            };

            MyApp.renderMainTpl(data);
            MyApp.loadModuleCss('style.css');

            var contentHeight = MyApp.getContentHeight ? MyApp.getContentHeight() : 600;
            MyApp.$me('.table-otoritas').css('max-height', Math.max(contentHeight - 150, 320) + 'px');

            MyApp.$me('.uo-module input:checkbox').on('change', function() {
                var module_id = $(this).data('id');
                MyApp.$me('.uo-action.' + module_id + ' :input').prop('checked', $(this).prop('checked'));
            });

            MyApp.$me('.uo-action input:checkbox').on('change', function() {
                MyApp.module.cekModuleCheked($(this).data('mid'));
            });

            MyApp.$me('.search-group').on('input', function() {
                var key = this.value.toLowerCase();
                MyApp.$me('.group-list-item').each(function() {
                    var text = ($(this).text() || '').toLowerCase();
                    $(this).toggle(key.length === 0 || text.indexOf(key) >= 0);
                });
            });

            MyApp.$me('.search-oto').on('input', function() {
                var key = this.value.toLowerCase();

                MyApp.$me('.uo-module').each(function() {
                    var moduleRow = $(this);
                    var moduleId = moduleRow.find(':checkbox').data('id');
                    var moduleText = moduleRow.text().toLowerCase();
                    var actions = MyApp.$me('.uo-action.' + moduleId);
                    var visibleActionCount = 0;

                    actions.each(function() {
                        var actionText = ($(this).text() || '').toLowerCase();
                        var visible = key.length < 2 || moduleText.indexOf(key) >= 0 || actionText.indexOf(key) >= 0;
                        $(this).toggle(visible);
                        if (visible) visibleActionCount++;
                    });

                    moduleRow.toggle(key.length < 2 || moduleText.indexOf(key) >= 0 || visibleActionCount > 0);
                });
            });

            MyApp.$me('.group-list-item').on('click', function(e) {
                e.preventDefault();
                var gid = $(this).data('gid') || '';
                var groupName = $(this).data('name') || gid;

                MyApp.$me('.group-list-item').removeClass('active');
                $(this).addClass('active');

                MyApp.module.gid = gid;
                MyApp.module.uid = '';
                MyApp.$me('.current-group').text(groupName);
                MyApp.module.loadAuthority(gid);
            });

            MyApp.$me('.refresh-oto').on('click', function(e) {
                e.preventDefault();
                MyApp.module.loadAuthority(MyApp.module.gid);
            });

            MyApp.$me('.simpan-oto').on('click', function(e) {
                e.preventDefault();
                var gid = MyApp.module.gid;

                if (!gid) {
                    alert('Pilih group terlebih dahulu.');
                    return;
                }

                var par = {
                    Module: MyApp.curMod,
                    option: 'userotoritas',
                    action: 'save',
                    mode: 'group',
                    mode_id: gid
                };

                var actions = [];
                MyApp.$me('.uo-action :checkbox').each(function() {
                    if (this.checked) {
                        actions.push({
                            module_id: this.getAttribute('data-mid'),
                            action_id: this.getAttribute('data-acid'),
                            mode_id: gid,
                            mode: 'group'
                        });
                    }
                });

                MyApp.showLoading('Menyimpan Otoritas..');
                $.ajax({
                    method: 'POST',
                    url: 'service.php?' + $.param(par),
                    contentType: 'application/json; charset=utf-8',
                    dataType: 'json',
                    data: JSON.stringify(actions)
                })
                .done(function(msg) {
                    alert(msg.msg);
                })
                .always(function() {
                    MyApp.hideLoading();
                });
            });

            MyApp.$me('.group-list-item:first').trigger('click');
        });
    });
})();

//# sourceURL=UserOtoritas.js
