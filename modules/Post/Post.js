// Post — DataTables via DataTableHelper (pola seragam CodeModule)
(function () {
    function waitForDependencies(callback) {
        if (window.DataTableHelper && window.DTRender) {
            callback();
        } else {
            setTimeout(function () { waitForDependencies(callback); }, 50);
        }
    }

    waitForDependencies(function () {
        MyApp.renderMainTpl();
        MyApp.loadModuleCss();

        var root = MyApp.$me();
        var dtPosts = null;
        var dtComments = null;

        function request(action, data) {
            data = data || {};
            data.Module = 'Post';
            data.option = 'post';
            data.action = action;
            return $.ajax({
                url: 'service.php',
                type: 'POST',
                dataType: 'json',
                data: data
            });
        }

        function esc(value) {
            return $('<div>').text(value == null ? '' : value).html();
        }

        function showMessage(selector, ok, msg) {
            var el = root.find(selector);
            el.removeClass('alert-success alert-danger').addClass(ok ? 'alert-success' : 'alert-danger');
            el.html(msg || '').show();
        }

        function activateTab(selector) {
            var trigger = root.find('.post-tabs [data-bs-target="' + selector + '"]')[0];
            if (trigger && window.bootstrap && window.bootstrap.Tab) {
                window.bootstrap.Tab.getOrCreateInstance(trigger).show();
                return;
            }
            root.find('.post-tabs a[href="' + selector + '"]').tab('show');
        }

        function clearForm() {
            root.find('.form-post')[0].reset();
            root.find('.post-id').val('');
            root.find('.post-allow-comments').prop('checked', true);
            root.find('.post-editor-msg').hide();
        }

        function statusBadge(status) {
            var cls = status === 'published' ? 'success' : (status === 'draft' ? 'secondary' : 'warning');
            return '<span class="badge bg-label-' + cls + '">' + esc(status || '-') + '</span>';
        }

        // --- Tabel Daftar Post ---
        function initPostsTable() {
            if (dtPosts) {
                dtPosts.destroy();
            }

            dtPosts = DataTableHelper.init(root.find('.table-posts'), {
                processing: true,
                serverSide: false,
                ajax: {
                    url: 'service.php',
                    type: 'POST',
                    data: function (d) {
                        d.Module = 'Post';
                        d.option = 'post';
                        d.action = 'list';
                    },
                    dataSrc: function (resp) {
                        return resp.result || [];
                    },
                    error: function () {
                        showToast('Error koneksi server', 'danger');
                        return [];
                    }
                },
                columns: [
                    {
                        data: 'title',
                        title: 'Judul',
                        width: '280px',
                        render: function (data, type, row) {
                            if (type !== 'display') return data;
                            return '<span class="fw-semibold">' + esc(data || '-') + '</span>';
                        }
                    },
                    {
                        data: 'slug',
                        title: 'Slug',
                        width: '180px',
                        render: function (data, type, row) {
                            if (type !== 'display') return data;
                            return '<code>' + esc(data || '-') + '</code>';
                        }
                    },
                    {
                        data: 'status',
                        title: 'Status',
                        width: '110px',
                        className: 'text-center',
                        render: function (data, type, row) {
                            if (type !== 'display') return data;
                            return statusBadge(data);
                        }
                    },
                    {
                        data: 'allow_comments',
                        title: 'Komentar',
                        width: '110px',
                        className: 'text-center',
                        render: function (data, type, row) {
                            if (type !== 'display') return data;
                            return parseInt(data, 10) === 1
                                ? '<span class="badge bg-label-success">Aktif</span>'
                                : '<span class="badge bg-label-secondary">Nonaktif</span>';
                        }
                    },
                    { data: 'published_at', title: 'Publish', width: '160px', render: function (data, type) { if (type !== 'display') return data; return data ? esc(data) : '-'; } },
                    {
                        data: null,
                        title: 'Aksi',
                        width: '130px',
                        orderable: false,
                        searchable: false,
                        className: 'text-center',
                        render: function (data, type, row) {
                            if (type !== 'display') return '';
                            return '<div class="d-flex gap-1 justify-content-center">' +
                                '<button type="button" class="btn btn-sm btn-label-info btn-edit-post" title="Edit post" data-bs-toggle="tooltip" data-id="' + row.id + '"><i class="bx bx-edit"></i></button>' +
                                '<a class="btn btn-sm btn-label-secondary" title="Lihat di halaman publik" data-bs-toggle="tooltip" href="berita/' + esc(row.slug) + '" target="_blank"><i class="bx bx-link-external"></i></a>' +
                                '<button type="button" class="btn btn-sm btn-label-danger btn-delete-post" title="Hapus post" data-bs-toggle="tooltip" data-id="' + row.id + '"><i class="bx bx-trash"></i></button>' +
                                '</div>';
                        }
                    }
                ],
                order: [[4, 'desc']],
                drawCallback: function () {
                    if ($.fn.tooltip) {
                        root.find('[data-bs-toggle="tooltip"]').each(function () {
                            new bootstrap.Tooltip(this);
                        });
                    }
                },
                initComplete: function () {
                    var $searchInput = root.find('.post-search');
                    if ($searchInput.length) {
                        $searchInput.off('input.postmodule').on('input.postmodule', debounce(function () {
                            dtPosts.search($(this).val()).draw();
                        }, 300));
                    }
                }
            });
        }

        // --- Tabel Komentar ---
        function initCommentsTable() {
            if (dtComments) {
                dtComments.destroy();
            }

            dtComments = DataTableHelper.init(root.find('.table-comments'), {
                processing: true,
                serverSide: false,
                ajax: {
                    url: 'service.php',
                    type: 'POST',
                    data: function (d) {
                        d.Module = 'Post';
                        d.option = 'post';
                        d.action = 'comments';
                    },
                    dataSrc: function (resp) {
                        return resp.result || [];
                    },
                    error: function () {
                        showToast('Error koneksi server', 'danger');
                        return [];
                    }
                },
                columns: [
                    { data: 'post_title', title: 'Post', width: '200px', render: function (data, type) { if (type !== 'display') return data; return esc(data || '-'); } },
                    {
                        data: 'author_name',
                        title: 'Nama',
                        width: '160px',
                        render: function (data, type, row) {
                            if (type !== 'display') return data;
                            return esc(data || '-') + '<br><small class="text-muted">' + esc(row.author_email || '-') + '</small>';
                        }
                    },
                    { data: 'body', title: 'Komentar', width: '280px', render: function (data, type) { if (type !== 'display') return data; return '<div class="comment-body">' + esc(data || '-') + '</div>'; } },
                    {
                        data: 'status',
                        title: 'Status',
                        width: '140px',
                        render: function (data, type, row) {
                            if (type !== 'display') return data;
                            return '<select class="form-select form-select-sm comment-status" data-id="' + row.id + '">' +
                                '<option value="pending"' + (data === 'pending' ? ' selected' : '') + '>pending</option>' +
                                '<option value="approved"' + (data === 'approved' ? ' selected' : '') + '>approved</option>' +
                                '<option value="spam"' + (data === 'spam' ? ' selected' : '') + '>spam</option>' +
                                '</select>';
                        }
                    },
                    { data: 'created_at', title: 'Tanggal', width: '160px' },
                    {
                        data: null,
                        title: 'Aksi',
                        width: '70px',
                        orderable: false,
                        searchable: false,
                        className: 'text-center',
                        render: function (data, type, row) {
                            if (type !== 'display') return '';
                            return '<button type="button" class="btn btn-sm btn-label-danger btn-delete-comment" title="Hapus komentar" data-bs-toggle="tooltip" data-id="' + row.id + '"><i class="bx bx-trash"></i></button>';
                        }
                    }
                ],
                order: [],
                drawCallback: function () {
                    if ($.fn.tooltip) {
                        root.find('[data-bs-toggle="tooltip"]').each(function () {
                            new bootstrap.Tooltip(this);
                        });
                    }
                }
            });
        }

        function loadPosts() {
            if (dtPosts) dtPosts.ajax.reload();
        }

        function loadComments() {
            if (dtComments) dtComments.ajax.reload();
        }

        function loadSettings() {
            request('settings').done(function (resp) {
                root.find('.setting-comments-enabled').prop('checked', resp.result && resp.result.comments_enabled === '1');
            });
        }

        root.off('click.postmodule')
            .on('click.postmodule', '.btn-new-post', function () {
                clearForm();
                activateTab('#post-form-panel');
            })
            .on('click.postmodule', '.btn-refresh-post', loadPosts)
            .on('click.postmodule', '.btn-cancel-post', function () {
                clearForm();
                activateTab('#post-list-panel');
            })
            .on('click.postmodule', '.btn-edit-post', function (e) {
                e.stopPropagation();
                var rowData = dtPosts.row($(this).closest('tr')).data();
                if (!rowData) return;
                request('get', { id: $(this).data('id') }).done(function (resp) {
                    if (!resp.success) {
                        showToast(resp.msg || 'Post tidak ditemukan', 'danger');
                        return;
                    }
                    var item = resp.result;
                    root.find('.post-id').val(item.id);
                    root.find('.post-title').val(item.title);
                    root.find('.post-slug').val(item.slug);
                    root.find('.post-content').val(item.content);
                    root.find('.post-status').val(item.status);
                    root.find('.post-allow-comments').prop('checked', parseInt(item.allow_comments, 10) === 1);
                    root.find('.post-editor-msg').hide();
                    activateTab('#post-form-panel');
                });
            })
            .on('click.postmodule', '.btn-delete-post', function (e) {
                e.stopPropagation();
                if (!confirm('Hapus post ini beserta komentarnya?')) {
                    return;
                }
                request('delete', { id: $(this).data('id') }).done(function (resp) {
                    if (!resp.success) {
                        showToast(resp.msg || 'Gagal menghapus post', 'danger');
                        return;
                    }
                    showToast(resp.msg || 'Post dihapus', 'success');
                    loadPosts();
                    loadComments();
                });
            })
            .on('click.postmodule', '.btn-delete-comment', function (e) {
                e.stopPropagation();
                if (!confirm('Hapus komentar ini?')) {
                    return;
                }
                request('comment_delete', { id: $(this).data('id') }).done(function (resp) {
                    if (resp.success) {
                        showToast(resp.msg || 'Komentar dihapus', 'success');
                        loadComments();
                    } else {
                        showToast(resp.msg || 'Gagal menghapus komentar', 'danger');
                    }
                });
            });

        root.off('change.postmodule')
            .on('change.postmodule', '.comment-status', function () {
                request('comment_update', { id: $(this).data('id'), status: $(this).val() }).done(function (resp) {
                    if (!resp.success) {
                        showToast(resp.msg || 'Gagal update komentar', 'danger');
                    }
                });
            });

        root.off('submit.postmodule')
            .on('submit.postmodule', '.form-post', function (e) {
                e.preventDefault();
                var data = $(this).serializeArray();
                var payload = {};
                $.each(data, function (_, item) { payload[item.name] = item.value; });
                payload.allow_comments = root.find('.post-allow-comments').is(':checked') ? '1' : '0';
                request('save', payload).done(function (resp) {
                    showMessage('.post-editor-msg', resp.success, resp.msg);
                    if (resp.success) {
                        if (resp.result && resp.result.id) {
                            root.find('.post-id').val(resp.result.id);
                            root.find('.post-slug').val(resp.result.slug);
                        }
                        loadPosts();
                    }
                });
            })
            .on('submit.postmodule', '.form-post-setting', function (e) {
                e.preventDefault();
                request('settings_save', {
                    comments_enabled: root.find('.setting-comments-enabled').is(':checked') ? '1' : '0'
                }).done(function (resp) {
                    showMessage('.setting-msg', resp.success, resp.msg);
                });
            });

        // --- Toast Notification ---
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

        // --- Debounce helper ---
        function debounce(fn, delay) {
            var timer;
            return function () {
                var ctx = this, args = arguments;
                clearTimeout(timer);
                timer = setTimeout(function () { fn.apply(ctx, args); }, delay);
            };
        }

        // --- Init ---
        initPostsTable();
        initCommentsTable();
        loadSettings();

        // Init tooltips
        var tooltipTriggerList = [].slice.call(root.find('[data-bs-toggle="tooltip"]').get());
        tooltipTriggerList.map(function (el) { return new bootstrap.Tooltip(el); });
    });
})();
//# sourceURL=Post.js
