{{-- Media Picker JavaScript - include on pages that need the picker (e.g. Catalog categories) --}}
<script>
window.MediaPicker = (function() {
    var pickerUrl = '{{ route("media.picker") }}';
    var attachUrl = '{{ route("media.attach") }}';
    var csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    var modalEl = null;
    var modal = null;
    var selectedId = null;
    var selectedIds = [];
    var options = {};
    var currentPage = 1;

    function init() {
        if (modalEl) return;
        modalEl = document.getElementById('media-picker-modal');
        if (!modalEl) return;
        modal = typeof bootstrap !== 'undefined' && bootstrap.Modal ? new bootstrap.Modal(modalEl) : null;
        document.getElementById('picker-select-btn')?.addEventListener('click', onSelect);
        document.getElementById('picker-search-btn')?.addEventListener('click', loadPage);
        document.getElementById('picker-search')?.addEventListener('keydown', function(e) { if (e.key === 'Enter') loadPage(); });
    }

    function loadPage(page) {
        page = page || 1;
        currentPage = page;
        var search = document.getElementById('picker-search')?.value || '';
        var params = new URLSearchParams({ page: page, per_page: 24, type: 'image' });
        if (search) params.set('search', search);
        if (options.folderId) params.set('folder_id', options.folderId);
        fetch(pickerUrl + '?' + params, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function(r) { return r.json(); })
            .then(function(res) {
                var grid = document.getElementById('media-picker-grid');
                if (!grid) return;
                grid.innerHTML = '';
                (res.data || []).forEach(function(m) {
                    var div = document.createElement('div');
                    div.className = 'picker-item' + (selectedId === m.id || selectedIds.indexOf(m.id) >= 0 ? ' selected' : '');
                    div.dataset.id = m.id;
                    div.dataset.url = m.url || m.thumb_url;
                    div.innerHTML = '<img src="' + (m.thumb_url || m.url) + '" alt="" loading="lazy">';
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
                    });
                    grid.appendChild(div);
                });
                var pagination = document.getElementById('picker-pagination');
                if (pagination && res.meta && res.meta.last_page > 1) {
                    var html = '';
                    for (var i = 1; i <= res.meta.last_page; i++) {
                        html += '<button type="button" class="btn btn-sm ' + (i === currentPage ? 'btn-primary' : 'btn-light') + ' me-1" data-page="' + i + '">' + i + '</button>';
                    }
                    pagination.innerHTML = html;
                    pagination.querySelectorAll('button').forEach(function(btn) {
                        btn.addEventListener('click', function() { loadPage(parseInt(this.dataset.page)); });
                    });
                } else if (pagination) {
                    pagination.innerHTML = '';
                }
            })
            .catch(function() { document.getElementById('media-picker-grid').innerHTML = '<p class="text-muted">{{ __("media::media.load_error") }}</p>'; });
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
            fd.append('_token', csrf);
            fetch(attachUrl, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
                .then(function(r) { return r.json(); })
                .then(function(res) {
                    if (res.success && options.onAttach) options.onAttach(res);
                    if (modal) modal.hide();
                })
                .catch(function() { alert('{{ __("media::media.attach_error") }}'); });
        } else if (options.onSelect) {
            var ids = options.multiple ? selectedIds : (selectedId ? [selectedId] : []);
            var items = Array.from(document.querySelectorAll('#media-picker-grid .picker-item.selected'));
            var selected = items.map(function(el) { return { id: parseInt(el.dataset.id), url: el.dataset.url }; });
            options.onSelect(options.multiple ? selected : selected[0]);
            if (modal) modal.hide();
        }
    }

    return {
        open: function(opts) {
            init();
            options = opts || {};
            selectedId = null;
            selectedIds = [];
            document.getElementById('picker-search').value = '';
            loadPage(1);
            if (modal) modal.show();
        }
    };
})();
</script>
