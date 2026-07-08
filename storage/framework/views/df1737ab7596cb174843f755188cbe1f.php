
<script>
window.MediaPicker = (function() {
    var baseUrl = '<?php echo e(rtrim(route("media.index"), "/")); ?>';
    var pickerUrl = '<?php echo e(route("media.picker")); ?>';
    var attachUrl = '<?php echo e(route("media.attach")); ?>';
    var uploadUrl = '<?php echo e(route("media.upload")); ?>';
    var csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    var modalEl = null;
    var modal = null;
    var selectedId = null;
    var selectedIds = [];
    var options = {};
    var currentPage = 1;
    var treeInitialized = false;
    var programmaticSelect = false;

    function init() {
        if (modalEl) return;
        modalEl = document.getElementById('media-picker-modal');
        if (!modalEl) return;
        modal = typeof bootstrap !== 'undefined' && bootstrap.Modal ? new bootstrap.Modal(modalEl) : null;
        modalEl.addEventListener('hide.bs.modal', function() {
            var focused = document.activeElement;
            if (focused && modalEl.contains(focused)) focused.blur();
        }, { capture: true });
        document.getElementById('picker-select-btn')?.addEventListener('click', onSelect);
        document.getElementById('picker-search-btn')?.addEventListener('click', loadPage);
        document.getElementById('picker-search')?.addEventListener('keydown', function(e) { if (e.key === 'Enter') loadPage(); });
        document.getElementById('picker-info-save')?.addEventListener('click', onInfoSave);
        var uploadZone = document.getElementById('picker-upload-zone');
        var uploadInput = document.getElementById('picker-upload-input');
        if (uploadZone && uploadInput) {
            uploadZone.addEventListener('click', function() { uploadInput.click(); });
            uploadZone.addEventListener('dragover', function(e) { e.preventDefault(); uploadZone.classList.add('dragover'); });
            uploadZone.addEventListener('dragleave', function() { uploadZone.classList.remove('dragover'); });
            uploadZone.addEventListener('drop', function(e) {
                e.preventDefault();
                uploadZone.classList.remove('dragover');
                var files = e.dataTransfer?.files;
                if (files && files.length) for (var i = 0; i < files.length; i++) if (files[i].type && files[i].type.startsWith('image/')) { doUpload(files[i]); break; }
            });
            uploadInput.addEventListener('change', function() {
                var f = uploadInput.files && uploadInput.files[0];
                if (f && f.type && f.type.startsWith('image/')) doUpload(f);
                uploadInput.value = '';
            });
        }
    }

    function showUploadView() {
        var iv = document.getElementById('picker-info-view');
        if (iv) iv.classList.add('d-none');
    }

    function showInfoView() {
        var iv = document.getElementById('picker-info-view');
        if (iv) iv.classList.remove('d-none');
    }

    function loadMediaDetail(id) {
        fetch(baseUrl + '/' + id, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.error) return;
                document.getElementById('picker-info-id').value = data.id;
                document.getElementById('picker-info-name').value = data.name || '';
                document.getElementById('picker-info-file-name').value = data.file_name || '';
                document.getElementById('picker-info-alt').value = data.alt || '';
                document.getElementById('picker-info-title').value = data.title || '';
                document.getElementById('picker-info-description').value = data.description || '';
                var prev = document.getElementById('picker-info-preview');
                if (prev) prev.src = data.thumb_url || data.url || '';
                showInfoView();
            })
            .catch(function() {});
    }

    function onInfoSave() {
        var id = document.getElementById('picker-info-id')?.value;
        if (!id) return;
        var token = getCsrfToken();
        var fd = new FormData();
        fd.append('_token', token);
        fd.append('_method', 'PATCH');
        fd.append('name', document.getElementById('picker-info-name')?.value || '');
        fd.append('file_name', document.getElementById('picker-info-file-name')?.value || '');
        fd.append('alt', document.getElementById('picker-info-alt')?.value || '');
        fd.append('title', document.getElementById('picker-info-title')?.value || '');
        fd.append('description', document.getElementById('picker-info-description')?.value || '');
        fetch(baseUrl + '/' + id, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'X-CSRF-TOKEN': token } })
            .then(function(r) { return r.json(); })
            .then(function(res) {
                if (!res.error) {
                    var item = document.querySelector('#media-picker-grid .picker-item[data-id="' + id + '"]');
                    if (item && item.querySelector('.picker-item-name')) {
                        var name = document.getElementById('picker-info-name')?.value || document.getElementById('picker-info-file-name')?.value || '';
                        item.querySelector('.picker-item-name').textContent = name;
                        item.dataset.name = name;
                    }
                    if (options.onSelect && (selectedId === parseInt(id, 10) || (options.multiple && selectedIds.indexOf(parseInt(id, 10)) >= 0))) {
                        onSelect();
                    }
                }
            })
            .catch(function() {});
    }

    function getCsrfToken() {
        return document.querySelector('meta[name="csrf-token"]')?.content || document.querySelector('input[name="_token"]')?.value || csrf || '';
    }

    function doUpload(file) {
        var token = getCsrfToken();
        if (!token) {
            alert('<?php echo e(__("media::media.upload_error")); ?>');
            return;
        }
        var fd = new FormData();
        fd.append('file', file);
        fd.append('_token', token);
        fd.append('collection', 'gallery');
        var fid = options.uploadFolderId !== undefined && options.uploadFolderId !== null ? options.uploadFolderId : options.folderId;
        if (fid !== undefined && fid !== null && fid !== 0) fd.append('folder_id', fid);
        fetch(uploadUrl, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'X-CSRF-TOKEN': token } })
            .then(function(r) { return r.json(); })
            .then(function(res) {
                if (res.success && res.media) {
                    loadPage(1);
                    if (!options.multiple) {
                        selectedId = res.media.id;
                        setTimeout(function() {
                            var items = document.querySelectorAll('#media-picker-grid .picker-item');
                            items.forEach(function(el) {
                                el.classList.toggle('selected', parseInt(el.dataset.id) === res.media.id);
                            });
                            loadMediaDetail(res.media.id);
                        }, 100);
                    }
                } else {
                    alert(res.message || '<?php echo e(__("media::media.upload_error")); ?>');
                }
            })
            .catch(function() { alert('<?php echo e(__("media::media.upload_error")); ?>'); });
    }

    function renderFolderTree(folders, activeFolderId) {
        var treeEl = document.getElementById('picker-folder-tree');
        if (!treeEl || typeof $ === 'undefined' || !$.fn || !$.fn.jstree) return;
        var $tree = $('#picker-folder-tree');
        var nodeId = (activeFolderId === undefined || activeFolderId === null) ? 'all' : (activeFolderId === 'products' ? 'products' : (activeFolderId === 0 || activeFolderId === '0' ? '0' : ((typeof activeFolderId === 'number' && activeFolderId > 0) ? 'folder_' + activeFolderId : String(activeFolderId))));
        if (treeInitialized) {
            $tree.jstree('select_node', nodeId, true);
            return;
        }
        if ($tree.jstree(true)) {
            $tree.jstree('destroy');
        }
        $tree.jstree({
            core: {
                data: folders || [],
                multiple: false
            }
        }).on('select_node.jstree', function(e, data) {
            if (programmaticSelect) return;
            var id = data.node.id;
            options.sourceProducts = (id === 'products');
            var fid = (id && id.toString().startsWith('folder_')) ? parseInt(id.toString().slice(7), 10) : NaN;
            var parsed = (id === '0' ? 0 : fid);
            if (isNaN(parsed)) parsed = (id === '0' ? 0 : parseInt(id, 10));
            options.folderId = (id === 'all' || id === '' || id === 'products') ? undefined : ((id === '0' || !isNaN(parsed)) ? parsed : undefined);
            loadPage(1);
        });
        treeInitialized = true;
        programmaticSelect = true;
        $tree.jstree('select_node', nodeId, true);
        programmaticSelect = false;
    }

    function setPreloader(show) {
        var preloader = document.getElementById('picker-preloader');
        if (!preloader) return;
        preloader.classList.toggle('d-none', !show);
        preloader.classList.toggle('d-flex', show);
    }

    function appendItemsToGrid(grid, items) {
        var placeholderSvg = 'data:image/svg+xml,' + encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100" viewBox="0 0 100 100"><rect fill="#eee" width="100" height="100"/><text x="50" y="50" fill="#999" font-size="12" text-anchor="middle" dy=".3em">?</text></svg>');
        var errorSvg = 'data:image/svg+xml,' + encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100" viewBox="0 0 100 100"><rect fill="#f8d7da" width="100" height="100"/><text x="50" y="50" fill="#721c24" font-size="10" text-anchor="middle" dy=".3em">err</text></svg>');
        (items || []).forEach(function(m) {
            var div = document.createElement('div');
            div.className = 'picker-item' + (selectedId === m.id || selectedIds.indexOf(m.id) >= 0 ? ' selected' : '');
            div.dataset.id = m.id;
            div.dataset.url = m.url || m.thumb_url || '';
            div.dataset.name = m.name || m.file_name || '';
            div.dataset.alt = (m.alt != null && m.alt !== undefined) ? String(m.alt) : '';
            div.dataset.title = (m.title != null && m.title !== undefined) ? String(m.title) : '';
            div.dataset.description = (m.description != null && m.description !== undefined) ? String(m.description) : '';
            var nameEsc = (m.name || m.file_name || '').replace(/</g, '&lt;').replace(/"/g, '&quot;');
            var imgSrc = (m.thumb_url || m.url || '').replace(/"/g, '&quot;');
            if (!imgSrc) imgSrc = placeholderSvg;
            div.innerHTML = '<img src="' + imgSrc + '" alt="" loading="eager" onerror="this.onerror=null;this.src=\'' + errorSvg + '\';">' +
                '<span class="picker-item-name">' + nameEsc + '</span>';
            div.addEventListener('click', function() {
                if (options.multiple) {
                    var idx = selectedIds.indexOf(m.id);
                    if (idx >= 0) selectedIds.splice(idx, 1);
                    else selectedIds.push(m.id);
                    grid.querySelectorAll('.picker-item').forEach(function(el) {
                        el.classList.toggle('selected', selectedIds.indexOf(parseInt(el.dataset.id)) >= 0);
                    });
                } else {
                    selectedId = m.id;
                    grid.querySelectorAll('.picker-item').forEach(function(el) { el.classList.remove('selected'); });
                    div.classList.add('selected');
                }
                loadMediaDetail(m.id);
            });
            grid.appendChild(div);
        });
    }

    function renderLoadMore(currentPage, lastPage) {
        var wrap = document.getElementById('picker-load-more-wrap');
        if (!wrap) return;
        wrap.innerHTML = '';
        if (lastPage > 1 && currentPage < lastPage) {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'btn btn-outline-primary';
            btn.textContent = '<?php echo e(__("media::media.load_more")); ?>';
            btn.addEventListener('click', function() {
                loadPage(currentPage + 1, true);
            });
            wrap.appendChild(btn);
        }
    }

    function loadPage(page, append) {
        page = page || 1;
        append = !!append;
        if (!append) currentPage = 1;
        var search = document.getElementById('picker-search')?.value || '';
        var params = new URLSearchParams({ page: page, per_page: 24, type: 'image' });
        if (search) params.set('search', search);
        if (options.sourceProducts) params.set('source', 'products');
        else {
            var fid = options.folderId != null ? parseInt(options.folderId, 10) : NaN;
            if (!isNaN(fid) && fid > 0) params.set('folder_id', fid);
        }
        var url = pickerUrl + '?' + params;
        setPreloader(true);
        fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin', cache: 'no-store' })
            .then(function(r) { return r.json(); })
            .then(function(res) {
                setPreloader(false);
                var grid = document.getElementById('media-picker-grid');
                if (!grid) return;
                if (!append) grid.innerHTML = '';
                if (res && res.error) {
                    if (!append) grid.innerHTML = '<p class="text-danger small">' + (res.error || 'Error').replace(/</g, '&lt;') + '</p>';
                    return;
                }
                if (!append) {
                    var activeNode = options.sourceProducts ? 'products' : (options.folderId === undefined || options.folderId === null ? undefined : (options.folderId === 0 ? 0 : options.folderId));
                    renderFolderTree(res.folders, activeNode);
                }
                appendItemsToGrid(grid, res.data || []);
                currentPage = page;
                var lastPage = res.meta && res.meta.last_page ? res.meta.last_page : 1;
                renderLoadMore(currentPage, lastPage);
            })
            .catch(function(err) {
                setPreloader(false);
                var g = document.getElementById('media-picker-grid');
                if (g && !append) g.innerHTML = '<p class="text-muted"><?php echo e(__("media::media.load_error")); ?></p>';
            });
    }

    function hideModal() {
        if (!modal || !modalEl) return;
        var focused = document.activeElement;
        if (focused && modalEl.contains(focused)) {
            focused.blur();
        }
        modal.hide();
    }

    function onSelect() {
        var id = options.multiple ? selectedIds[0] : selectedId;
        if (!id && (!options.multiple || selectedIds.length === 0)) return;
        if (options.modelType && options.modelId) {
            var fd = new FormData();
            fd.append('media_id', options.multiple ? selectedIds[0] : selectedId);
            fd.append('model_type', options.modelType);
            fd.append('model_id', options.modelId);
            fd.append('collection', options.collection || 'image');
            var token = getCsrfToken();
            fd.append('_token', token);
            fetch(attachUrl, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'X-CSRF-TOKEN': token } })
                .then(function(r) { return r.json(); })
                .then(function(res) {
                    if (res.success && options.onAttach) options.onAttach(res);
                    hideModal();
                })
                .catch(function() { alert('<?php echo e(__("media::media.attach_error")); ?>'); });
        } else if (options.onSelect) {
            var ids = options.multiple ? selectedIds : (selectedId ? [selectedId] : []);
            var items = Array.from(document.querySelectorAll('#media-picker-grid .picker-item.selected'));
            var selected = items.map(function(el) {
                return {
                    id: parseInt(el.dataset.id, 10),
                    url: el.dataset.url || '',
                    alt: el.dataset.alt || '',
                    title: el.dataset.title || '',
                    description: el.dataset.description || ''
                };
            });
            options.onSelect(options.multiple ? selected : selected[0]);
            hideModal();
        }
    }

        return {
        open: function(opts) {
            init();
            if (!modalEl) return;
            options = opts || {};
            selectedId = null;
            selectedIds = [];
            treeInitialized = false;
            var uploadFid = options.uploadFolderId != null ? parseInt(options.uploadFolderId, 10) : NaN;
            if (!isNaN(uploadFid) && uploadFid > 0) {
                options.folderId = uploadFid;
                options.sourceProducts = false;
            }
            var searchEl = document.getElementById('picker-search');
            if (searchEl) searchEl.value = '';
            showUploadView();
            loadPage(1);
            if (modal) modal.show();
        }
    };
})();
</script>
<?php /**PATH D:\Radni\B2C-main\Modules/Media\resources/views/partials/picker-script.blade.php ENDPATH**/ ?>