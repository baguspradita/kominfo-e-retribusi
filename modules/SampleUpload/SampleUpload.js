// Script ini akan dijalankan setelah template utama *.html selesai di load
(function() {
    MyApp.renderMainTpl();
    MyApp.loadModuleCss();

    var root = MyApp.$me();
    var form = root.find('#sample-upload-form');
    var config = null;

    function request(action, data) {
        data = data || {};
        data.Module = MyApp.curMod;
        data.option = 'sampleupload';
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

    function esc(value) {
        return $('<div>').text(value == null ? '' : value).html();
    }

    function formatBytes(bytes) {
        bytes = parseInt(bytes || 0, 10);
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / 1048576).toFixed(1) + ' MB';
    }

    function updateRule() {
        if (!config) return;
        var type = root.find('.upload-type').val();
        var allowed = type === 'foto' ? config.allowed_photo_types : config.allowed_file_types;
        root.find('.upload-rule').text('Diizinkan: ' + allowed + '. Maksimal: ' + config.max_file_size + ' KB.');
    }

    function updatePreview() {
        var file = root.find('.upload-file')[0].files[0];
        if (!file) {
            root.find('.preview-name').text('Belum ada file dipilih');
            root.find('.preview-meta').text('Pilih file untuk melihat detail singkat.');
            return;
        }

        root.find('.preview-name').text(file.name);
        root.find('.preview-meta').text(formatBytes(file.size) + ' - ' + (file.type || 'unknown type'));
    }

    function renderFiles(files) {
        var html = '';
        files = files || [];
        root.find('.file-total').text(files.length + ' file');

        $.each(files, function(_, item) {
            html += '<div class="file-item">' +
                '<span class="file-icon"><i class="bx bx-file"></i></span>' +
                '<div class="file-info">' +
                    '<strong title="' + esc(item.name) + '">' + esc(item.name) + '</strong>' +
                    '<small>' + esc(item.type) + ' - ' + esc(item.size_label) + ' - ' + esc(item.modified_label) + '</small>' +
                '</div>' +
                '<div class="file-actions">' +
                    '<a class="btn btn-sm btn-label-primary" href="' + esc(item.url) + '" target="_blank" title="Buka file"><i class="bx bx-link-external"></i></a>' +
                    '<button type="button" class="btn btn-sm btn-label-danger btn-delete-file" data-name="' + esc(item.name) + '" title="Hapus file"><i class="bx bx-trash"></i></button>' +
                '</div>' +
            '</div>';
        });

        if (!html) {
            html = '<div class="empty-state">Belum ada file yang diupload.</div>';
        }

        root.find('.file-list').html(html);
    }

    function loadConfig() {
        request('config').done(function(resp) {
            if (resp.success) {
                config = resp.result;
                updateRule();
            }
        });
    }

    function loadFiles() {
        setLoading(true);
        request('list').done(function(resp) {
            if (resp.success) {
                renderFiles(resp.result);
            } else {
                alert(resp.msg || 'Gagal memuat file');
            }
        }).always(function() {
            setLoading(false);
        });
    }

    root.on('change', '.upload-type', updateRule);
    root.on('change', '.upload-file', updatePreview);
    root.on('click', '.btn-refresh-file', loadFiles);
    root.on('click', '.btn-reset-upload', function() {
        setTimeout(updatePreview, 0);
    });

    root.on('click', '.btn-delete-file', function() {
        var name = $(this).data('name');
        if (!confirm('Hapus file ' + name + '?')) return;

        setLoading(true);
        request('delete', { file_name: name }).done(function(resp) {
            alert(resp.msg || (resp.success ? 'File dihapus' : 'Gagal menghapus file'));
            if (resp.success) {
                loadFiles();
            }
        }).always(function() {
            setLoading(false);
        });
    });

    form.on('submit', function(e) {
        e.preventDefault();
        var file = root.find('.upload-file')[0].files[0];

        if (!file) {
            alert('Pilih file terlebih dahulu.');
            return;
        }

        var data = new FormData(this);
        data.append('Module', MyApp.curMod);
        data.append('option', 'sampleupload');
        data.append('action', 'upload');

        setLoading(true);
        $.ajax({
            url: 'service.php',
            type: 'POST',
            dataType: 'json',
            data: data,
            processData: false,
            contentType: false
        }).done(function(resp) {
            alert(resp.msg || (resp.success ? 'Upload berhasil' : 'Upload gagal'));
            if (resp.success) {
                form[0].reset();
                updatePreview();
                loadFiles();
            }
        }).fail(function() {
            alert('Upload gagal diproses server.');
        }).always(function() {
            setLoading(false);
        });
    });

    loadConfig();
    loadFiles();
}());

//# sourceURL=SampleUpload.js
