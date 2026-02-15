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
                        <button type="button" class="btn btn-light-primary" id="btn-new-file" title="{{ __('theme::theme.new_file') }}">
                            <i class="ki-duotone ki-plus fs-5"></i>
                        </button>
                        <button type="button" class="btn btn-light-primary" id="btn-new-folder" title="{{ __('theme::theme.new_folder') }}">
                            <i class="ki-duotone ki-folder-add fs-5"></i>
                        </button>
                    </div>
                </div>
                <div id="file-tree" class="p-3">
                    @foreach($files as $item)
                    <div class="file-item mb-1" data-path="{{ $item['path'] }}" data-type="{{ $item['type'] }}">
                        <a href="#" class="d-flex align-items-center gap-2 text-gray-800 text-hover-primary text-decoration-none py-1 px-2 rounded">
                            @if($item['type'] === 'dir')
                            <i class="ki-duotone ki-folder fs-5 text-warning"><span class="path1"></span><span class="path2"></span></i>
                            @else
                            <i class="ki-duotone ki-document fs-5 text-primary"><span class="path1"></span><span class="path2"></span></i>
                            @endif
                            <span class="file-name">{{ $item['name'] }}</span>
                        </a>
                    </div>
                    @endforeach
                </div>
            </div>
            {{-- Editor --}}
            <div class="flex-grow-1 d-flex flex-column">
                <div id="editor-toolbar" class="p-3 border-bottom d-flex align-items-center gap-2 d-none">
                    <span id="current-file" class="text-muted small"></span>
                    <button type="button" class="btn btn-sm btn-primary ms-auto" id="btn-save">{{ __('theme::theme.save') }}</button>
                </div>
                <div id="editor-container" class="flex-grow-1 d-none" style="min-height: 400px;">
                    <textarea id="code-editor"></textarea>
                </div>
                <div id="editor-empty" class="flex-grow-1 d-flex align-items-center justify-content-center text-muted">
                    {{ __('theme::theme.select_file_to_edit') }}
                </div>
            </div>
        </div>
    </div>
</div>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/codemirror.min.css" />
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
                document.getElementById('editor-container').classList.remove('d-none');
                document.getElementById('editor-toolbar').classList.remove('d-none');
                document.getElementById('current-file').textContent = path;
                if (!editor) {
                    editor = CodeMirror.fromTextArea(document.getElementById('code-editor'), {
                        lineNumbers: true,
                        mode: getMode(data.extension),
                        indentUnit: 4,
                        lineWrapping: true
                    });
                } else {
                    editor.setOption('mode', getMode(data.extension));
                }
                editor.setValue(data.content || '');
                editor.clearHistory();
            })
            .catch(() => alert('Error loading file'));
    }

    function expandFolder(el) {
        const path = el.dataset.path;
        const sub = el.querySelector('.file-sub');
        if (sub) {
            sub.classList.toggle('d-none');
            return;
        }
        fetch(baseUrl + '/files/list?path=' + encodeURIComponent(path), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(r => r.json())
            .then(data => {
                if (data.error) return;
                let html = '<div class="file-sub ms-3">';
                (data.files || []).forEach(f => {
                    html += '<div class="file-item mb-1" data-path="' + f.path + '" data-type="' + f.type + '">';
                    html += '<a href="#" class="d-flex align-items-center gap-2 text-gray-700 text-hover-primary text-decoration-none py-1 px-2 rounded">';
                    html += f.type === 'dir' ? '<i class="ki-duotone ki-folder fs-6 text-warning"></i>' : '<i class="ki-duotone ki-document fs-6 text-primary"></i>';
                    html += '<span>' + f.name + '</span></a></div>';
                });
                html += '</div>';
                el.insertAdjacentHTML('beforeend', html);
                el.querySelectorAll('.file-sub .file-item[data-type="file"]').forEach(item => {
                    item.querySelector('a').addEventListener('click', function(ev) {
                        ev.preventDefault();
                        loadFile(item.dataset.path);
                    });
                });
                el.querySelectorAll('.file-sub .file-item[data-type="dir"]').forEach(item => {
                    item.querySelector('a').addEventListener('click', function(ev) {
                        ev.preventDefault();
                        expandFolder(item);
                    });
                });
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

    document.querySelectorAll('#file-tree .file-item[data-type="file"]').forEach(el => {
        el.querySelector('a').addEventListener('click', function(e) {
            e.preventDefault();
            loadFile(el.dataset.path);
        });
    });

    document.querySelectorAll('#file-tree .file-item[data-type="dir"]').forEach(el => {
        el.querySelector('a').addEventListener('click', function(e) {
            e.preventDefault();
            expandFolder(el);
        });
    });

    document.getElementById('btn-save').addEventListener('click', saveFile);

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

    document.getElementById('btn-new-folder').addEventListener('click', function() {
        const path = prompt('{{ __("theme::theme.enter_folder_path") }}', 'views/newfolder');
        if (!path) return;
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
})();
</script>
@endpush
@endsection
