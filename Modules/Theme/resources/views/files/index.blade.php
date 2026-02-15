@extends('layouts.app')

@section('page-title', __('theme::theme.edit_files') . ' – ' . $theme->title)

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('theme::theme.edit_files') . ': ' . $theme->title,
    'breadcrumbs' => [
        ['label' => __('theme::theme.appearance'), 'url' => route('admin.themes.index')],
        ['label' => $theme->title, 'url' => null],
    ],
])
@endsection

@section('content')
<div class="card">
    <div class="card-body p-0">
        <div class="d-flex" style="min-height: 500px;">
            {{-- File tree --}}
            <div class="border-end" style="width: 280px; min-width: 280px; overflow-y: auto;">
                <div class="p-4 border-bottom d-flex justify-content-between align-items-center">
                    <span class="fw-bold">{{ __('theme::theme.files') }}</span>
                    <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-light-primary" id="btn-upload-file" title="{{ __('theme::theme.upload_file') }}">
                            <i class="bi bi-upload fs-5"></i>
                        </button>
                        <button type="button" class="btn btn-light-primary" id="btn-new-file" title="{{ __('theme::theme.new_file') }}">
                            <i class="bi bi-file-earmark-plus fs-5"></i>
                        </button>
                        <button type="button" class="btn btn-light-primary" id="btn-new-folder" title="{{ __('theme::theme.new_folder') }}">
                            <i class="bi bi-folder-plus fs-5"></i>
                        </button>
                    </div>
                </div>
                <input type="file" id="input-upload-file" multiple class="d-none">

                <div class="modal fade" id="modal-upload-path" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content">
                            <div class="modal-header py-3">
                                <h5 class="modal-title">{{ __('theme::theme.enter_upload_folder') }}</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <label class="form-label">{{ __('theme::theme.folder_path') }}</label>
                                <input type="text" id="upload-path-input" class="form-control" placeholder="views" value="views">
                                <p class="text-muted small mt-1 mb-2">{{ __('theme::theme.path_shortcuts_hint') }}</p>
                                <div class="d-flex flex-wrap gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-secondary path-shortcut" data-path="">/ (root)</button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary path-shortcut" data-path="views">views</button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary path-shortcut" data-path="assets/images">assets/images</button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary path-shortcut" data-path="assets/css">assets/css</button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary path-shortcut" data-path="assets/js">assets/js</button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary path-shortcut" data-path="assets">assets</button>
                                </div>
                            </div>
                            <div class="modal-footer py-3">
                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('theme::theme.cancel') }}</button>
                                <button type="button" class="btn btn-primary" id="upload-path-confirm">{{ __('theme::theme.upload') }}</button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal fade" id="modal-new-folder" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content">
                            <div class="modal-header py-3">
                                <h5 class="modal-title">{{ __('theme::theme.enter_folder_path') }}</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <label class="form-label">{{ __('theme::theme.folder_path') }}</label>
                                <input type="text" id="new-folder-path-input" class="form-control" placeholder="views/newfolder" value="views/newfolder">
                                <p class="text-muted small mt-1 mb-2">{{ __('theme::theme.path_shortcuts_hint') }}</p>
                                <div class="d-flex flex-wrap gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-secondary folder-path-shortcut" data-path="newfolder">/ (root)</button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary folder-path-shortcut" data-path="views/newfolder">views</button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary folder-path-shortcut" data-path="assets/images/newfolder">assets/images</button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary folder-path-shortcut" data-path="assets/css/newfolder">assets/css</button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary folder-path-shortcut" data-path="assets/js/newfolder">assets/js</button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary folder-path-shortcut" data-path="assets/newfolder">assets</button>
                                </div>
                            </div>
                            <div class="modal-footer py-3">
                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('theme::theme.cancel') }}</button>
                                <button type="button" class="btn btn-primary" id="new-folder-confirm">{{ __('theme::theme.create') }}</button>
                            </div>
                        </div>
                    </div>
                </div>
                <div id="tree-context-menu" class="tree-context-menu d-none"></div>
                <div id="file-tree" class="p-2" style="font-size: 0.9rem;">
                    @foreach($files as $item)
                    <div class="file-tree-item" data-path="{{ $item['path'] }}" data-type="{{ $item['type'] }}">
                        <a href="#" class="tree-row d-flex align-items-center text-decoration-none py-1 px-2 rounded text-dark">
                            @if($item['type'] === 'dir')
                            <span class="tree-toggle me-1" style="width: 16px; cursor: pointer;" title="{{ __('theme::theme.expand', [], 'Expand') }}">+</span>
                            <i class="bi bi-folder-fill fs-6 text-warning me-2"></i>
                            @else
                            <span class="tree-toggle me-1" style="width: 16px; visibility: hidden;">&nbsp;</span>
                            @php $isImg = preg_match('/\.(jpg|jpeg|png|gif|webp|svg|ico)$/i', $item['name'] ?? ''); @endphp
                            <i class="bi fs-6 me-2 {{ $isImg ? 'bi-image text-info' : 'bi-file-earmark text-primary' }}"></i>
                            @endif
                            <span class="file-name text-truncate flex-grow-1">{{ $item['name'] }}</span>
                            <span class="tree-delete ms-1 opacity-50 hover-opacity-100" title="{{ __('theme::theme.delete') }}" data-path="{{ $item['path'] }}" data-type="{{ $item['type'] }}"><i class="bi bi-trash text-danger" style="font-size: 0.75rem;"></i></span>
                        </a>
                        @if($item['type'] === 'dir')
                        <div class="tree-children ms-3 d-none" data-loaded="false"></div>
                        @endif
                    </div>
                    @endforeach
                </div>
            </div>
            {{-- Editor --}}
            <div class="flex-grow-1 d-flex flex-column">
                <div id="editor-toolbar" class="p-3 border-bottom d-flex align-items-center gap-2 d-none">
                    <span id="current-file" class="text-muted small"></span>
                    <button type="button" class="btn btn-sm btn-danger ms-auto" id="btn-delete" title="{{ __('theme::theme.delete_file') }}">
                        <i class="bi bi-trash"></i> {{ __('theme::theme.delete') }}
                    </button>
                    <button type="button" class="btn btn-sm btn-primary" id="btn-save">{{ __('theme::theme.save') }}</button>
                </div>
                <div id="editor-container" class="flex-grow-1 d-none" style="min-height: 450px; overflow: hidden;">
                    <textarea id="code-editor"></textarea>
                </div>
                <div id="image-preview-container" class="flex-grow-1 d-none p-4 overflow-auto" style="min-height: 450px; background: #f8f9fa;">
                    <img id="image-preview" src="" alt="" class="img-fluid rounded shadow-sm" style="max-width: 100%;">
                </div>
                <div id="editor-empty" class="flex-grow-1 d-flex align-items-center justify-content-center text-muted">
                    {{ __('theme::theme.select_file_to_edit') }}
                </div>
            </div>
        </div>
    </div>
</div>

<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/codemirror.min.css" />
<style>
.CodeMirror { height: 100% !important; min-height: 400px; border: 1px solid #dee2e6; }
.CodeMirror-gutters { background: #f8f9fa; border-right: 1px solid #dee2e6; }
.tree-row:hover { background: rgba(13, 110, 253, 0.08); }
.tree-row:hover .tree-delete { opacity: 1 !important; }
.tree-delete { cursor: pointer; transition: opacity 0.15s; }
.tree-context-menu { position: fixed; z-index: 1050; min-width: 160px; padding: 0.25rem 0; background: #fff; border: 1px solid #dee2e6; border-radius: 0.375rem; box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.15); }
.tree-context-menu .dropdown-item { padding: 0.35rem 1rem; cursor: pointer; }
.tree-context-menu .dropdown-item:hover { background: #f8f9fa; }
.tree-toggle { font-weight: bold; font-size: 0.9rem; user-select: none; }
</style>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/codemirror.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/mode/xml/xml.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/mode/javascript/javascript.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/mode/css/css.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/mode/php/php.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/mode/htmlmixed/htmlmixed.min.js"></script>

@push('scripts')
<script>
(function() {
    const themeSlug = '{{ $theme->name }}';
    const baseUrl = '{{ url("admin/themes/{$theme->name}") }}';
    const csrf = '{{ csrf_token() }}';

    let editor = null;
    let currentPath = null;
    let selectedFolderPath = '';

    function getMode(ext) {
        const modes = { js: 'javascript', css: 'css', json: 'application/json', php: 'php', html: 'htmlmixed', blade: 'htmlmixed' };
        return modes[ext] || 'htmlmixed';
    }

    function loadFile(path) {
        fetch(baseUrl + '/files/read?path=' + encodeURIComponent(path), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(r => r.json())
            .then(data => {
                if (data.error) { alert(data.error); return; }
                currentPath = path;
                document.getElementById('editor-empty').classList.add('d-none');
                document.getElementById('current-file').textContent = path;
                if (data.isImage) {
                    document.getElementById('editor-container').classList.add('d-none');
                    document.getElementById('image-preview-container').classList.remove('d-none');
                    document.getElementById('editor-toolbar').classList.remove('d-none');
                    document.getElementById('btn-save').classList.add('d-none');
                    document.getElementById('btn-delete').classList.remove('d-none');
                    const img = document.getElementById('image-preview');
                    img.src = 'data:' + (data.mime || 'image/png') + ';base64,' + data.content;
                    img.alt = path;
                } else {
                    document.getElementById('image-preview-container').classList.add('d-none');
                    document.getElementById('editor-container').classList.remove('d-none');
                    document.getElementById('editor-toolbar').classList.remove('d-none');
                    document.getElementById('btn-save').classList.remove('d-none');
                    document.getElementById('btn-delete').classList.remove('d-none');
                    if (!editor) {
                        editor = CodeMirror.fromTextArea(document.getElementById('code-editor'), {
                            lineNumbers: true,
                            lineWrapping: true,
                            mode: getMode(data.extension),
                            indentUnit: 4,
                            extraKeys: { 'Ctrl-S': saveFile, 'Cmd-S': saveFile }
                        });
                        editor.getWrapperElement().style.height = '100%';
                        editor.getWrapperElement().style.minHeight = '400px';
                    } else {
                        editor.setOption('mode', getMode(data.extension));
                    }
                    editor.setValue(data.content || '');
                    editor.clearHistory();
                    if (editor.refresh) editor.refresh();
                }
            })
            .catch(() => alert('Error loading file'));
    }

    function renderTreeItem(f) {
        const esc = s => (s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/"/g,'&quot;');
        const delBtn = '<span class="tree-delete ms-1 opacity-50" title="{{ __("theme::theme.delete") }}" data-path="' + esc(f.path) + '" data-type="' + esc(f.type) + '"><i class="bi bi-trash text-danger" style="font-size: 0.75rem;"></i></span>';
        if (f.type === 'dir') {
            return '<div class="file-tree-item" data-path="' + esc(f.path) + '" data-type="dir">' +
                '<a href="#" class="tree-row d-flex align-items-center text-decoration-none py-1 px-2 rounded text-dark">' +
                '<span class="tree-toggle me-1" style="width: 16px; cursor: pointer;">+</span>' +
                '<i class="bi bi-folder-fill text-warning me-2"></i>' +
                '<span class="file-name text-truncate flex-grow-1">' + esc(f.name) + '</span>' + delBtn + '</a>' +
                '<div class="tree-children ms-3 d-none" data-loaded="false"></div></div>';
        }
        const isImg = /\.(jpg|jpeg|png|gif|webp|svg|ico)$/i.test(f.name);
        const icon = isImg ? 'bi-image text-info' : 'bi-file-earmark text-primary';
        return '<div class="file-tree-item" data-path="' + esc(f.path) + '" data-type="file">' +
            '<a href="#" class="tree-row d-flex align-items-center text-decoration-none py-1 px-2 rounded text-dark">' +
            '<span class="tree-toggle me-1" style="width: 16px; visibility: hidden;">&nbsp;</span>' +
            '<i class="bi ' + icon + ' me-2"></i>' +
            '<span class="file-name text-truncate flex-grow-1">' + esc(f.name) + '</span>' + delBtn + '</a></div>';
    }

    function toggleFolder(rowEl) {
        const item = rowEl.closest('.file-tree-item');
        const children = item.querySelector('.tree-children');
        const toggle = item.querySelector('.tree-toggle');
        if (!children || !toggle) return;
        if (children.classList.contains('d-none')) {
            if (children.dataset.loaded === 'false') {
                fetch(baseUrl + '/files/list?path=' + encodeURIComponent(item.dataset.path), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(r => r.json())
                    .then(data => {
                        if (data.error || !data.files || data.files.length === 0) {
                            children.innerHTML = '';
                        } else {
                            data.files.sort((a,b) => (a.type === 'dir' ? 0 : 1) - (b.type === 'dir' ? 0 : 1) || a.name.localeCompare(b.name));
                            children.innerHTML = data.files.map(renderTreeItem).join('');
                        }
                        children.dataset.loaded = 'true';
                        children.classList.remove('d-none');
                        toggle.textContent = '−';
                    });
            } else {
                children.classList.remove('d-none');
                toggle.textContent = '−';
            }
        } else {
            children.classList.add('d-none');
            toggle.textContent = '+';
        }
    }

    function deleteFileConfirm(path, isDir) {
        const msg = isDir ? '{{ __("theme::theme.confirm_delete_folder") }}' : '{{ __("theme::theme.confirm_delete_file") }}';
        if (!confirm(msg.replace(':path', path))) return;
        fetch(baseUrl + '/files/delete', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            body: JSON.stringify({ path: path, _token: csrf })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                if (typeof Swal !== 'undefined') Swal.fire({ icon: 'success', title: '{{ __("theme::theme.deleted") }}', timer: 1500, showConfirmButton: false });
                else alert('{{ __("theme::theme.deleted") }}');
                location.reload();
            } else alert(data.error || 'Error');
        })
        .catch(() => alert('Error'));
    }

    function bindTreeEvents() {
        const tree = document.getElementById('file-tree');
        const ctxMenu = document.getElementById('tree-context-menu');
        if (!tree) return;

        tree.addEventListener('contextmenu', function(e) {
            const item = e.target.closest('.file-tree-item');
            if (!item) return;
            e.preventDefault();
            const path = item.dataset.path;
            const isDir = item.dataset.type === 'dir';
            selectedFolderPath = isDir ? path : path.split('/').slice(0, -1).join('/');
            ctxMenu.innerHTML = '';
            const parentPath = isDir ? path : path.split('/').slice(0, -1).join('/');
            const subfolder = document.createElement('div');
            subfolder.className = 'dropdown-item';
            subfolder.textContent = '{{ __("theme::theme.new_folder_here") }}';
            subfolder.onclick = () => { ctxMenu.classList.add('d-none'); createFolder(parentPath); };
            ctxMenu.appendChild(subfolder);
            const del = document.createElement('div');
            del.className = 'dropdown-item text-danger';
            del.textContent = '{{ __("theme::theme.delete") }}';
            del.onclick = () => { ctxMenu.classList.add('d-none'); deleteFileConfirm(path, isDir); };
            ctxMenu.appendChild(del);
            ctxMenu.style.left = e.pageX + 'px';
            ctxMenu.style.top = e.pageY + 'px';
            ctxMenu.classList.remove('d-none');
        });

        document.addEventListener('click', () => ctxMenu.classList.add('d-none'));

        tree.addEventListener('click', function(e) {
            const delBtn = e.target.closest('.tree-delete');
            if (delBtn) {
                e.preventDefault();
                e.stopPropagation();
                deleteFileConfirm(delBtn.dataset.path, delBtn.dataset.type === 'dir');
                return;
            }
            const row = e.target.closest('.tree-row');
            if (!row) return;
            const item = row.closest('.file-tree-item');
            if (!item) return;
            e.preventDefault();
            if (item.dataset.type === 'file') {
                loadFile(item.dataset.path);
                return;
            }
            if (item.dataset.type === 'dir') {
                selectedFolderPath = item.dataset.path;
                toggleFolder(row);
            }
        });
    }

    function saveFile() {
        if (!currentPath || !editor) return;
        fetch(baseUrl + '/files/write', {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            body: JSON.stringify({ path: currentPath, content: editor.getValue(), _token: csrf })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                if (typeof Swal !== 'undefined') Swal.fire({ icon: 'success', title: 'Saved', timer: 1500, showConfirmButton: false });
                else alert('Saved');
            } else alert(data.error || 'Error');
        })
        .catch(() => alert('Error saving'));
    }

    bindTreeEvents();

    document.getElementById('btn-save').addEventListener('click', saveFile);

    document.getElementById('btn-delete').addEventListener('click', function() {
        if (!currentPath) return;
        deleteFileConfirm(currentPath, false);
    });

    document.getElementById('btn-new-file').addEventListener('click', function() {
        const path = prompt('{{ __("theme::theme.enter_file_path") }}', 'views/newfile.blade.php');
        if (!path) return;
        fetch(baseUrl + '/files/create', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            body: JSON.stringify({ path: path, is_directory: false, content: '', _token: csrf })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) { location.reload(); }
            else alert(data.error || 'Error');
        })
        .catch(() => alert('Error'));
    });

    const newFolderModal = document.getElementById('modal-new-folder');
    const newFolderPathInput = document.getElementById('new-folder-path-input');

    document.querySelectorAll('.folder-path-shortcut').forEach(btn => {
        btn.addEventListener('click', function() {
            newFolderPathInput.value = this.dataset.path;
        });
    });

    document.getElementById('new-folder-confirm').addEventListener('click', function() {
        const path = newFolderPathInput.value.trim();
        if (!path) return;
        if (typeof bootstrap !== 'undefined' && newFolderModal) {
            bootstrap.Modal.getInstance(newFolderModal)?.hide();
        }
        fetch(baseUrl + '/files/create', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            body: JSON.stringify({ path: path, is_directory: true, _token: csrf })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) { location.reload(); }
            else alert(data.error || 'Error');
        })
        .catch(() => alert('Error'));
    });

    function createFolder(parentPath) {
        const defaultPath = parentPath ? parentPath + '/newfolder' : 'views/newfolder';
        newFolderPathInput.value = defaultPath;
        if (typeof bootstrap !== 'undefined' && newFolderModal) {
            const modal = bootstrap.Modal.getOrCreateInstance(newFolderModal);
            modal.show();
        } else {
            const path = prompt('{{ __("theme::theme.enter_folder_path") }}', defaultPath);
            if (path === null || !path.trim()) return;
            newFolderPathInput.value = path;
            document.getElementById('new-folder-confirm').click();
        }
    }

    document.getElementById('btn-new-folder').addEventListener('click', function() {
        createFolder(selectedFolderPath || '');
    });

    document.getElementById('btn-upload-file').addEventListener('click', function() {
        document.getElementById('input-upload-file').click();
    });

    let pendingUploadFiles = null;
    const uploadPathModal = document.getElementById('modal-upload-path');
    const uploadPathInput = document.getElementById('upload-path-input');

    document.querySelectorAll('.path-shortcut').forEach(btn => {
        btn.addEventListener('click', function() {
            uploadPathInput.value = this.dataset.path;
        });
    });

    document.getElementById('upload-path-confirm').addEventListener('click', function() {
        if (!pendingUploadFiles || pendingUploadFiles.length === 0) return;
        const raw = uploadPathInput.value.trim();
        const path = (raw === '/' || raw === '') ? '' : raw;
        const formData = new FormData();
        formData.append('path', path);
        formData.append('_token', csrf);
        for (let i = 0; i < pendingUploadFiles.length; i++) {
            formData.append('file[]', pendingUploadFiles[i]);
        }
        const inputEl = document.getElementById('input-upload-file');
        inputEl.value = '';
        pendingUploadFiles = null;
        if (typeof bootstrap !== 'undefined' && uploadPathModal) {
            bootstrap.Modal.getInstance(uploadPathModal)?.hide();
        }
        fetch(baseUrl + '/files/upload', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            body: formData
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                if (typeof Swal !== 'undefined') Swal.fire({ icon: 'success', title: '{{ __("theme::theme.file_uploaded") }}', timer: 1500, showConfirmButton: false });
                else alert('{{ __("theme::theme.file_uploaded") }}');
                location.reload();
            } else {
                alert(data.error || 'Error');
            }
        })
        .catch(() => alert('{{ __("theme::theme.upload_error") }}'));
    });

    document.getElementById('input-upload-file').addEventListener('change', function() {
        const files = this.files;
        if (!files || files.length === 0) return;
        pendingUploadFiles = Array.from(files);
        uploadPathInput.value = 'views';
        if (typeof bootstrap !== 'undefined' && uploadPathModal) {
            const modal = bootstrap.Modal.getOrCreateInstance(uploadPathModal);
            modal.show();
        } else {
            const raw = prompt('{{ __("theme::theme.enter_upload_folder") }}', 'views');
            if (raw === null) { this.value = ''; pendingUploadFiles = null; return; }
            uploadPathInput.value = (raw.trim() === '/' || raw.trim() === '') ? '' : raw.trim();
            document.getElementById('upload-path-confirm').click();
        }
    });
})();
</script>
@endpush
@endsection
