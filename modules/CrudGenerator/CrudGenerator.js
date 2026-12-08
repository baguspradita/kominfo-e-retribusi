// Script ini akan dijalankan setelah template utama *.html selesai di load
(function() {
    MyApp.renderMainTpl();
    MyApp.loadModuleCss();

    /*load data module*/
    var param = {
        option: 'generator',
        action: 'getModul'
    };
    var domModule = MyApp.$me('.cbModul');
    MyApp.ajax(param).done(function(resp) {
        domModule.html('<option value="">- Pilih Modul -</option>');
        $.each(resp.result, function(index, val) {
            domModule.append('<option value="' + val.module_id + '">' + val.module_id + ' -> ' + val.module + '</option>');
        });
        domModule.select2({
            width: '100%',
            placeholder: '- Pilih Modul -'
        }).val('').trigger('change');
    });

    /*load tabel list di database*/
    var param2 = {
        option: 'generator',
        action: 'getTable'
    };
    var domcbDatabase = MyApp.$me('.cbDatabase');
    MyApp.ajax(param2).done(function(resp) {
        domcbDatabase.html('<option value="">- Pilih tabel database -</option>');
        $.each(resp.result, function(index, val) {
            domcbDatabase.append('<option value="' + val.TABLE_NAME + '">' + val.TABLE_NAME + '</option>');
        });
        domcbDatabase.select2({
            width: '100%',
            placeholder: '- Pilih tabel database -'
        }).val('').trigger('change');
    });

    /*even saat di klik tombol generate*/
    MyApp.$me('#form_generate').submit(function(e) {
        e.preventDefault();
        var data = {
            modul: domModule.val(),
            tabel: domcbDatabase.val(),
            public_read: MyApp.$me('.ckPublicRead').is(':checked') ? 1 : 0,
            export_data: MyApp.$me('.ckExportData').is(':checked') ? 1 : 0,
            unit_scope: MyApp.$me('.ckUnitScope').is(':checked') ? 1 : 0
        };
        var param3 = {
            option: 'generator',
            action: 'generate',
            data: data
        };
        MyApp.ajax(param3).done(function(resp) {
            alert('Module berhasil digenerate');
            location.reload();
        });
    });

    $('.modal-backdrop').hide();
    // simulasi loading... hide setelah 500ms
    setTimeout(function() {
        MyApp.$me('.overlay').hide();
    }, 500);
})();
