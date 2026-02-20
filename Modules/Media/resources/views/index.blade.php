@extends('layouts.app')

@section('page-title', __('media::media.page_title'))

@push('vendor-styles')
<style>
#media-library-layout { display: flex; gap: 1rem; min-height: 60vh; }
#media-sidebar { width: 220px; flex-shrink: 0; }
#media-sidebar .list-group-item { cursor: pointer; border-radius: 6px; margin-bottom: 2px; }
#media-sidebar .list-group-item.active { background: var(--bs-primary); border-color: var(--bs-primary); }
#media-sidebar .folder-children { padding-left: 1rem; }
.folder-row { display: flex; align-items: center; margin-bottom: 2px; border-radius: 6px; }
.folder-row:hover .folder-actions { opacity: 1; }
.folder-row .folder-link { flex: 1; text-decoration: none; padding: 0.5rem 0.75rem; border-radius: 6px; color: inherit; }
.folder-row .folder-link.active { background: var(--bs-primary); color: #fff; }
.folder-actions { opacity: 0; }
#media-main { flex: 1; min-width: 0; }
#media-library-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); gap: 1rem; }
#media-library-grid.view-list { grid-template-columns: 1fr; }
#media-library-grid.view-list .media-card { aspect-ratio: unset; flex-direction: row; display: flex; align-items: center; }
#media-library-grid.view-list .media-card img { width: 60px; height: 60px; object-fit: cover; flex-shrink: 0; }
#media-library-grid.view-list .media-card .media-name { position: static; background: transparent; color: inherit; padding: 0.5rem 1rem; flex: 1; }
#media-library-grid.view-list .media-card .media-actions { position: static; opacity: 1; }
#media-library-grid.view-list .media-card .media-checkbox { margin-left: 0.5rem; }
.media-card { position: relative; border-radius: 8px; overflow: hidden; background: var(--bs-gray-100); aspect-ratio: 1; cursor: pointer; }
.media-card img { width: 100%; height: 100%; object-fit: cover; }
.media-card .media-actions { position: absolute; top: 0; right: 0; opacity: 0; transition: opacity 0.2s; padding: 4px; z-index: 2; }
.media-card:hover .media-actions { opacity: 1; }
.media-card .media-checkbox { position: absolute; top: 4px; left: 4px; z-index: 2; }
.media-card .media-name { position: absolute; bottom: 0; left: 0; right: 0; background: linear-gradient(transparent, rgba(0,0,0,0.7)); color: #fff; padding: 8px; font-size: 0.8rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
#media-upload-zone { border: 2px dashed var(--bs-gray-400); border-radius: 8px; padding: 2rem; text-align: center; cursor: pointer; transition: border-color 0.2s; margin-bottom: 1rem; }
#media-upload-zone:hover, #media-upload-zone.dragover { border-color: var(--bs-primary); background: rgba(var(--bs-primary-rgb), 0.05); }
#media-detail-modal .modal-body img { max-width: 100%; max-height: 70vh; object-fit: contain; }
#media-picker-modal .modal-body { max-height: 70vh; overflow-y: auto; }
#media-picker-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(100px, 1fr)); gap: 0.5rem; }
#media-picker-grid .picker-item { cursor: pointer; border: 2px solid transparent; border-radius: 6px; overflow: hidden; aspect-ratio: 1; }
#media-picker-grid .picker-item:hover, #media-picker-grid .picker-item.selected { border-color: var(--bs-primary); }
#media-picker-grid .picker-item img { width: 100%; height: 100%; object-fit: cover; }
.bulk-actions-bar { display: none; padding: 0.5rem 0; }
.bulk-actions-bar.show { display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap; }
</style>
@endpush

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('media::media.page_title'),
    'breadcrumbs' => [
        ['label' => __('media::media.media_library'), 'url' => route('media.index')],
        ['label' => __('media::media.page_title'), 'url' => null],
    ],
])
@endsection

@section('content')
<div id="media-library-layout">
    <div id="media-sidebar" class="card card-flush">
        <div class="card-header py-3">
            <h5 class="card-title mb-0">{{ __('media::media.media_library') }}</h5>
        </div>
        <div class="card-body py-2">
            <div class="list-group list-group-flush">
                <a href="{{ route('media.index', request()->only(['search', 'type', 'per_page'])) }}" class="list-group-item list-group-item-action {{ (($folder_id ?? null) === null && empty($source_product_images ?? false)) ? 'active' : '' }}">{{ __('media::media.all_media') }}</a>
                <a href="{{ route('media.index', array_merge(request()->only(['search', 'type', 'per_page']), ['source' => 'products'])) }}" class="list-group-item list-group-item-action {{ ($source_product_images ?? false) ? 'active' : '' }}"><i class="ki-duotone ki-folder fs-6 me-1"><span class="path1"></span><span class="path2"></span></i>{{ __('media::media.folder_products') }} ({{ $product_images_count ?? 0 }})</a>
                <a href="{{ route('media.index', array_merge(request()->only(['search', 'type', 'per_page']), ['folder_id' => 0])) }}" class="list-group-item list-group-item-action {{ $folder_id === 0 ? 'active' : '' }}">{{ __('media::media.uncategorized') }}</a>
                @foreach($folders ?? [] as $f)
                <div class="folder-row">
                    <a href="{{ route('media.index', array_merge(request()->only(['search', 'type', 'per_page']), ['folder_id' => $f->id])) }}" class="folder-link list-group-item list-group-item-action {{ (isset($folder_id) && $folder_id === (int)$f->id) ? 'active' : '' }}"><i class="ki-duotone ki-folder fs-6 me-1"><span class="path1"></span><span class="path2"></span></i>{{ $f->name }} ({{ $f->media_items_count ?? 0 }})</a>
                    <div class="dropdown folder-actions">
                        <button type="button" class="btn btn-sm btn-icon btn-light" data-bs-toggle="dropdown"><i class="ki-duotone ki-dots-vertical fs-5"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i></button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item btn-folder-rename" href="#" data-id="{{ $f->id }}" data-name="{{ e($f->name) }}">{{ __('media::media.rename_folder') }}</a></li>
                            <li><a class="dropdown-item btn-folder-delete {{ ($f->media_items_count ?? 0) > 0 ? 'disabled' : '' }}" href="#" data-id="{{ $f->id }}" data-has-media="{{ ($f->media_items_count ?? 0) > 0 ? '1' : '0' }}" title="{{ ($f->media_items_count ?? 0) > 0 ? __('media::media.folder_has_media_cannot_delete') : '' }}">{{ __('media::media.delete_folder') }}</a></li>
                        </ul>
                    </div>
                </div>
                @if($f->children->isNotEmpty())
                <div class="folder-children">
                    @foreach($f->children as $child)
                    <div class="folder-row">
                        <a href="{{ route('media.index', array_merge(request()->only(['search', 'type', 'per_page']), ['folder_id' => $child->id])) }}" class="folder-link list-group-item list-group-item-action {{ (isset($folder_id) && $folder_id === (int)$child->id) ? 'active' : '' }}"><i class="ki-duotone ki-folder fs-6 me-1"><span class="path1"></span><span class="path2"></span></i>{{ $child->name }} ({{ $child->media_items_count ?? 0 }})</a>
                        <div class="dropdown folder-actions">
                            <button type="button" class="btn btn-sm btn-icon btn-light" data-bs-toggle="dropdown"><i class="ki-duotone ki-dots-vertical fs-5"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i></button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item btn-folder-rename" href="#" data-id="{{ $child->id }}" data-name="{{ e($child->name) }}">{{ __('media::media.rename_folder') }}</a></li>
                                <li><a class="dropdown-item btn-folder-delete {{ ($child->media_items_count ?? 0) > 0 ? 'disabled' : '' }}" href="#" data-id="{{ $child->id }}" data-has-media="{{ ($child->media_items_count ?? 0) > 0 ? '1' : '0' }}">{{ __('media::media.delete_folder') }}</a></li>
                            </ul>
                        </div>
                    </div>
                    @endforeach
                </div>
                @endif
                @endforeach
            </div>
            <button type="button" class="btn btn-sm btn-light-primary w-100 mt-2" id="btn-new-folder">{{ __('media::media.new_folder') }}</button>
        </div>
    </div>
    <div id="media-main" class="card card-flush flex-grow-1">
        <div class="card-header flex-wrap gap-2">
            <h3 class="card-title">{{ __('media::media.page_title') }}</h3>
            <div class="card-toolbar d-flex flex-wrap gap-2 align-items-center">
                <div class="input-group input-group-sm" style="width: 200px;">
                    <span class="input-group-text"><i class="ki-duotone ki-magnifier fs-5"><span class="path1"></span><span class="path2"></span></i></span>
                    <input type="text" class="form-control" id="media-search" placeholder="{{ __('media::media.search') }}" value="{{ $search ?? '' }}">
                </div>
                <select class="form-select form-select-sm" style="width: auto" id="media-type">
                    <option value="image" {{ ($type ?? 'image') === 'image' ? 'selected' : '' }}>{{ __('media::media.type_images') }}</option>
                    <option value="all" {{ ($type ?? '') === 'all' ? 'selected' : '' }}>{{ __('media::media.type_all') }}</option>
                </select>
                <select class="form-select form-select-sm" style="width: auto" id="media-per-page">
                    @foreach([24, 48, 96] as $n)
                    <option value="{{ $n }}" {{ ($per_page ?? 24) == $n ? 'selected' : '' }}>{{ $n }}</option>
                    @endforeach
                </select>
                <span class="text-muted small">{{ __('media::media.per_page') }}</span>
                <div class="btn-group btn-group-sm">
                    <button type="button" class="btn btn-light-primary active" id="btn-view-grid" title="{{ __('media::media.view_grid') }}"><i class="ki-duotone ki-row-horizontal"><span class="path1"></span><span class="path2"></span></i></button>
                    <button type="button" class="btn btn-light" id="btn-view-list" title="{{ __('media::media.view_list') }}"><i class="ki-duotone ki-element-11"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i></button>
                </div>
                <button type="button" class="btn btn-sm btn-primary" id="btn-media-search">{{ __('media::media.search') }}</button>
            </div>
        </div>
        <div class="card-body pt-0">
            <div class="bulk-actions-bar" id="bulk-actions-bar">
                <span class="text-muted" id="bulk-count">0 {{ __('media::media.selected') }}</span>
                <button type="button" class="btn btn-sm btn-light" id="btn-select-all">{{ __('media::media.select_all') }}</button>
                <button type="button" class="btn btn-sm btn-danger" id="btn-bulk-delete">{{ __('media::media.delete_selected') }}</button>
                <div class="dropdown d-inline-block">
                    <button type="button" class="btn btn-sm btn-light-primary dropdown-toggle" data-bs-toggle="dropdown">{{ __('media::media.move_to_folder') }}</button>
                    <ul class="dropdown-menu" id="bulk-move-folders">
                        <li><a class="dropdown-item" href="#" data-folder-id="">{{ __('media::media.uncategorized') }}</a></li>
                        @foreach($folders ?? [] as $f)
                        <li><a class="dropdown-item" href="#" data-folder-id="{{ $f->id }}">{{ $f->name }}</a></li>
                        @foreach($f->children ?? [] as $ch)
                        <li><a class="dropdown-item ps-4" href="#" data-folder-id="{{ $ch->id }}">{{ $ch->name }}</a></li>
                        @endforeach
                        @endforeach
                    </ul>
                </div>
            </div>
            @if(empty($source_product_images ?? false))
            <div id="media-upload-zone" class="mb-3">
                <i class="ki-duotone ki-file-up fs-2x text-gray-500 mb-2"><span class="path1"></span><span class="path2"></span></i>
                <p class="text-gray-600 mb-0">{{ __('media::media.drag_drop_or_click') }}</p>
                <input type="file" id="media-file-input" accept="image/*" class="d-none" multiple>
            </div>
            @else
            <p class="text-muted small mb-3">{{ __('media::media.folder_products_hint') }}</p>
            @endif
            <div id="media-library-grid" class="view-grid">
                @forelse($media as $m)
                @php
                    $cp = $m->custom_properties ?? [];
                    $fullUrl = $m->hasGeneratedConversion('thumb') ? $m->getUrl('thumb') : $m->getUrl();
                    $originalUrl = $m->getUrl();
                    $inUse = in_array($m->id, $in_use_media_ids ?? [], true);
                @endphp
                <div class="media-card" data-id="{{ $m->id }}" data-name="{{ e($m->name) }}" data-file-name="{{ e($m->file_name) }}" data-size="{{ $m->size }}" data-date="{{ $m->created_at->format('Y-m-d H:i') }}" data-url="{{ $originalUrl }}" data-alt="{{ e($cp['alt'] ?? '') }}" data-title="{{ e($cp['title'] ?? '') }}" data-description="{{ e($cp['description'] ?? '') }}" data-in-use="{{ $inUse ? '1' : '0' }}">
                    <input type="checkbox" class="form-check-input media-checkbox" value="{{ $m->id }}" aria-label="Select" {{ $inUse ? 'disabled' : '' }}>
                    <img src="{{ $fullUrl }}" alt="{{ $cp['alt'] ?? $m->name }}" loading="lazy">
                    <div class="media-actions">
                        @if(!$inUse)
                        <button type="button" class="btn btn-sm btn-icon btn-light-danger btn-delete-media" data-id="{{ $m->id }}" title="{{ __('media::media.delete') }}"><i class="ki-duotone ki-trash fs-5"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i></button>
                        @endif
                    </div>
                    <div class="media-name">{{ $m->file_name }}</div>
                </div>
                @empty
                <p class="text-muted py-5 text-center w-100">{{ __('media::media.no_media') }}</p>
                @endforelse
            </div>
            @if($media->hasPages())
            <div class="d-flex justify-content-center mt-4">
                {{ $media->withQueryString()->links() }}
            </div>
            @endif
        </div>
    </div>
</div>

{{-- Detail / Lightbox modal --}}
<div class="modal fade" id="media-detail-modal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('media::media.details') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="text-center mb-3">
                    <img id="detail-img" src="" alt="" style="max-width:100%; max-height: 60vh; object-fit: contain;">
                </div>
                <div class="mb-2 small text-muted">
                    <span id="detail-filename"></span> &middot; <span id="detail-size"></span> &middot; <span id="detail-date"></span>
                </div>
                <div class="mb-2 d-flex gap-2 flex-wrap align-items-center">
                    <button type="button" class="btn btn-sm btn-light-primary" id="detail-copy-url">{{ __('media::media.copy_url') }}</button>
                    <div class="dropdown">
                        <button type="button" class="btn btn-sm btn-light-primary dropdown-toggle" data-bs-toggle="dropdown" id="detail-move-btn">{{ __('media::media.move_to_folder') }}</button>
                        <ul class="dropdown-menu" id="detail-move-folders">
                            <li><a class="dropdown-item" href="#" data-folder-id="">{{ __('media::media.uncategorized') }}</a></li>
                            @foreach($folders ?? [] as $f)
                            <li><a class="dropdown-item" href="#" data-folder-id="{{ $f->id }}">{{ $f->name }}</a></li>
                            @foreach($f->children ?? [] as $ch)
                            <li><a class="dropdown-item ps-4" href="#" data-folder-id="{{ $ch->id }}">{{ $ch->name }}</a></li>
                            @endforeach
                            @endforeach
                        </ul>
                    </div>
                    <span class="small text-success" id="detail-copy-ok" style="display:none;">{{ __('media::media.copied') }}</span>
                </div>
                <hr>
                <form id="detail-form">
                    <input type="hidden" id="detail-id" name="id">
                    <div class="mb-2">
                        <label class="form-label">{{ __('media::media.original_filename') }}</label>
                        <input type="text" class="form-control form-control-sm" id="detail-file-name" name="file_name" placeholder="image-name.jpg">
                    </div>
                    <div class="mb-2">
                        <label class="form-label">{{ __('media::media.display_name') }}</label>
                        <input type="text" class="form-control form-control-sm" id="detail-name" name="name" placeholder="{{ __('media::media.filename') }}">
                    </div>
                    <div class="mb-2">
                        <label class="form-label">{{ __('media::media.alt_text') }}</label>
                        <input type="text" class="form-control form-control-sm" id="detail-alt" name="alt">
                    </div>
                    <div class="mb-2">
                        <label class="form-label">{{ __('media::media.title') }}</label>
                        <input type="text" class="form-control form-control-sm" id="detail-title" name="title">
                    </div>
                    <div class="mb-2">
                        <label class="form-label">{{ __('media::media.description') }}</label>
                        <textarea class="form-control form-control-sm" id="detail-description" name="description" rows="2"></textarea>
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary" id="detail-save-btn">{{ __('media::media.save') }}</button>
                    <span id="detail-save-feedback" class="ms-2 small" style="display:none;"></span>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-danger btn-sm" id="detail-delete-btn" title="">{{ __('media::media.delete') }}</button>
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('media::media.cancel') }}</button>
            </div>
        </div>
    </div>
</div>

{{-- Rename folder modal --}}
<div class="modal fade" id="rename-folder-modal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('media::media.rename_folder') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="rename-folder-form">
                <div class="modal-body">
                    <input type="hidden" id="rename-folder-id" name="id">
                    <div class="mb-2">
                        <label class="form-label">{{ __('media::media.folder_name') }}</label>
                        <input type="text" class="form-control" id="rename-folder-name" name="name" required maxlength="100">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('media::media.cancel') }}</button>
                    <button type="submit" class="btn btn-primary">{{ __('media::media.save') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- New folder modal --}}
<div class="modal fade" id="new-folder-modal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('media::media.new_folder') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="new-folder-form">
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label">{{ __('media::media.folder_name') }}</label>
                        <input type="text" class="form-control" name="name" required maxlength="100" placeholder="{{ __('media::media.folder_name') }}">
                        <input type="hidden" name="parent_id" value="{{ $folder_id && $folder_id > 0 ? $folder_id : '' }}">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('media::media.cancel') }}</button>
                    <button type="submit" class="btn btn-primary">{{ __('media::media.save') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function() {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const baseUrl = '{{ url("admin/media") }}';
    const uploadUrl = '{{ route("media.upload") }}';
    const updateUrl = (id) => baseUrl + '/' + id;
    const deleteUrl = (id) => baseUrl + '/' + id;
    const bulkDestroyUrl = '{{ route("media.bulk-destroy") }}';
    const moveUrl = '{{ route("media.move") }}';
    const foldersStoreUrl = '{{ route("media.folders.store") }}';
    const folderUpdateUrl = (id) => baseUrl + '/folders/' + id;
    const folderDeleteUrl = (id) => baseUrl + '/folders/' + id;
    const folderId = {{ json_encode($folder_id ?? null) }};
    const sourceProductImages = {{ json_encode(!empty($source_product_images ?? false)) }};

    // Upload zone
    const uploadZone = document.getElementById('media-upload-zone');
    const fileInput = document.getElementById('media-file-input');
    if (uploadZone && fileInput) {
    fileInput.addEventListener('change', function() {
        const files = this.files;
        if (!files.length) return;
        for (let i = 0; i < files.length; i++) uploadFile(files[i]);
        this.value = '';
    });
    uploadZone.addEventListener('click', () => fileInput.click());
    uploadZone.addEventListener('dragover', e => { e.preventDefault(); e.currentTarget.classList.add('dragover'); });
    uploadZone.addEventListener('dragleave', e => e.currentTarget.classList.remove('dragover'));
    uploadZone.addEventListener('drop', e => {
        e.preventDefault();
        e.currentTarget.classList.remove('dragover');
        const files = e.dataTransfer?.files;
        if (files?.length) for (let i = 0; i < files.length; i++) if (files[i].type.startsWith('image/')) uploadFile(files[i]);
    });
    }

    function uploadFile(file) {
        const fd = new FormData();
        fd.append('file', file);
        fd.append('_token', csrf);
        if (folderId != null && folderId > 0) fd.append('folder_id', folderId);
        fetch(uploadUrl, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
            .then(r => r.json())
            .then(d => { if (d.success) location.reload(); else alert(d.message || '{{ __("media::media.upload_error") }}'); })
            .catch(() => alert('{{ __("media::media.upload_error") }}'));
    }

    // Search / filter
    function buildQuery() {
        const params = new URLSearchParams();
        const search = document.getElementById('media-search')?.value || '';
        const type = document.getElementById('media-type')?.value || 'image';
        const perPage = document.getElementById('media-per-page')?.value || '24';
        if (search) params.set('search', search);
        if (type !== 'image') params.set('type', type);
        params.set('per_page', perPage);
        if (sourceProductImages) params.set('source', 'products');
        else if (folderId != null) params.set('folder_id', folderId);
        return params.toString();
    }
    document.getElementById('btn-media-search').addEventListener('click', () => { window.location = '{{ route("media.index") }}?' + buildQuery(); });
    document.getElementById('media-per-page').addEventListener('change', () => { window.location = '{{ route("media.index") }}?' + buildQuery(); });
    document.getElementById('media-type').addEventListener('change', () => { window.location = '{{ route("media.index") }}?' + buildQuery(); });

    // View toggle
    document.getElementById('btn-view-grid').addEventListener('click', function() {
        document.getElementById('media-library-grid').classList.remove('view-list');
        document.getElementById('media-library-grid').classList.add('view-grid');
        this.classList.add('active'); document.getElementById('btn-view-list').classList.remove('active');
    });
    document.getElementById('btn-view-list').addEventListener('click', function() {
        document.getElementById('media-library-grid').classList.remove('view-grid');
        document.getElementById('media-library-grid').classList.add('view-list');
        this.classList.add('active'); document.getElementById('btn-view-grid').classList.remove('active');
    });

    // Detail modal: open on card click (not checkbox, not delete btn)
    const detailModal = new bootstrap.Modal(document.getElementById('media-detail-modal'));
    document.getElementById('media-library-grid').addEventListener('click', function(e) {
        if (e.target.closest('.btn-delete-media') || e.target.closest('.media-checkbox')) return;
        const card = e.target.closest('.media-card');
        if (!card) return;
        const id = card.dataset.id;
        document.getElementById('detail-id').value = id;
        document.getElementById('detail-img').src = card.dataset.url;
        document.getElementById('detail-img').alt = card.dataset.alt || card.dataset.name;
        document.getElementById('detail-filename').textContent = card.dataset.fileName;
        document.getElementById('detail-size').textContent = formatSize(parseInt(card.dataset.size || 0, 10));
        document.getElementById('detail-date').textContent = card.dataset.date;
        document.getElementById('detail-file-name').value = card.dataset.fileName || '';
        document.getElementById('detail-name').value = card.dataset.name || card.dataset.fileName;
        document.getElementById('detail-alt').value = card.dataset.alt || '';
        document.getElementById('detail-title').value = card.dataset.title || '';
        document.getElementById('detail-description').value = card.dataset.description || '';
        const inUse = card.dataset.inUse === '1';
        const delBtn = document.getElementById('detail-delete-btn');
        delBtn.style.display = inUse ? 'none' : '';
        if (inUse) delBtn.title = '{{ __("media::media.in_use_cannot_delete") }}';
        detailModal.show();
    });

    function formatSize(bytes) {
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1024*1024) return (bytes/1024).toFixed(1) + ' KB';
        return (bytes/(1024*1024)).toFixed(1) + ' MB';
    }

    document.getElementById('detail-copy-url').addEventListener('click', function() {
        const url = document.getElementById('detail-img').src;
        navigator.clipboard.writeText(url).then(() => {
            document.getElementById('detail-copy-ok').style.display = 'inline';
            setTimeout(() => { document.getElementById('detail-copy-ok').style.display = 'none'; }, 2000);
        });
    });

    document.getElementById('detail-form').addEventListener('submit', function(e) {
        e.preventDefault();
        const id = document.getElementById('detail-id').value;
        const payload = { name: document.getElementById('detail-name').value, file_name: document.getElementById('detail-file-name').value, alt: document.getElementById('detail-alt').value, title: document.getElementById('detail-title').value, description: document.getElementById('detail-description').value, _token: csrf };
        fetch(updateUrl(id), { method: 'PATCH', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }, body: JSON.stringify(payload) })
            .then(r => r.json())
            .then(d => { if (d.success) { const card = document.querySelector('.media-card[data-id="' + id + '"]'); if (card) { card.dataset.name = payload.name; card.dataset.fileName = payload.file_name || card.dataset.fileName; card.dataset.alt = payload.alt; card.dataset.title = payload.title; card.dataset.description = payload.description; card.querySelector('.media-name').textContent = payload.name || payload.file_name || card.dataset.fileName; } document.getElementById('detail-copy-ok').textContent = '{{ __("media::media.metadata_saved") }}'; document.getElementById('detail-copy-ok').style.display = 'inline'; document.getElementById('detail-copy-ok').classList.remove('text-success'); document.getElementById('detail-copy-ok').classList.add('text-primary'); setTimeout(() => { document.getElementById('detail-copy-ok').style.display = 'none'; }, 1500); } else alert(d.message || 'Error'); })
            .catch(() => alert('Error'));
    });

    document.querySelectorAll('#detail-move-folders .dropdown-item').forEach(el => {
        el.addEventListener('click', function(e) { e.preventDefault();
            const id = document.getElementById('detail-id').value;
            const fid = this.dataset.folderId || '';
            fetch(moveUrl, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }, body: JSON.stringify({ ids: [id], folder_id: fid || null, _token: csrf }) })
                .then(r => r.json())
                .then(d => { if (d.success) { detailModal.hide(); location.reload(); } else alert(d.message || 'Error'); })
                .catch(() => alert('Error'));
        });
    });

    document.getElementById('detail-delete-btn').addEventListener('click', function() {
        const card = document.querySelector('.media-card[data-id="' + document.getElementById('detail-id').value + '"]');
        if (card && card.dataset.inUse === '1') { alert('{{ __("media::media.in_use_cannot_delete") }}'); return; }
        if (!confirm('{{ __("media::media.delete_confirm") }}')) return;
        const id = document.getElementById('detail-id').value;
        fetch(deleteUrl(id), { method: 'DELETE', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(r => r.json())
            .then(d => { if (d.success) { detailModal.hide(); document.querySelector('.media-card[data-id="' + id + '"]')?.remove(); } else alert(d.message || 'Error'); })
            .catch(() => alert('Error'));
    });

    // In-grid delete
    document.getElementById('media-library-grid').addEventListener('click', function(e) {
        const btn = e.target.closest('.btn-delete-media');
        if (!btn) return;
        e.preventDefault(); e.stopPropagation();
        if (!confirm('{{ __("media::media.delete_confirm") }}')) return;
        const id = btn.dataset.id;
        fetch(deleteUrl(id), { method: 'DELETE', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(r => r.json())
            .then(d => { if (d.success) btn.closest('.media-card')?.remove(); else alert(d.message || 'Error'); })
            .catch(() => alert('Error'));
    });

    // Bulk selection
    const bulkBar = document.getElementById('bulk-actions-bar');
    const bulkCount = document.getElementById('bulk-count');
    function updateBulkBar() {
        const checked = document.querySelectorAll('#media-library-grid .media-checkbox:checked');
        const n = checked.length;
        if (n > 0) { bulkBar.classList.add('show'); bulkCount.textContent = n + ' {{ __("media::media.selected") }}'; } else { bulkBar.classList.remove('show'); }
    }
    document.getElementById('media-library-grid').addEventListener('change', function(e) { if (e.target.classList.contains('media-checkbox')) updateBulkBar(); });
    document.getElementById('btn-select-all').addEventListener('click', function() {
        const checkboxes = document.querySelectorAll('#media-library-grid .media-checkbox');
        const anyChecked = Array.from(checkboxes).some(c => c.checked);
        checkboxes.forEach(c => { c.checked = !anyChecked; });
        updateBulkBar();
    });
    document.getElementById('btn-bulk-delete').addEventListener('click', function() {
        const ids = Array.from(document.querySelectorAll('#media-library-grid .media-checkbox:checked')).map(c => c.value);
        if (!ids.length) return;
        if (!confirm('{{ __("media::media.delete_confirm") }}')) return;
        fetch(bulkDestroyUrl, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }, body: JSON.stringify({ ids, _token: csrf }) })
            .then(r => r.json())
            .then(d => { if (d.success) { if (d.skipped > 0) alert('{{ __("media::media.bulk_deleted_skipped") }}'.replace(':deleted', d.deleted).replace(':skipped', d.skipped)); location.reload(); } else alert(d.message || 'Error'); })
            .catch(() => alert('Error'));
    });
    document.querySelectorAll('#bulk-move-folders .dropdown-item').forEach(el => {
        el.addEventListener('click', function(e) { e.preventDefault();
            const ids = Array.from(document.querySelectorAll('#media-library-grid .media-checkbox:checked')).map(c => c.value);
            const fid = this.dataset.folderId || '';
            if (!ids.length) return;
            fetch(moveUrl, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }, body: JSON.stringify({ ids, folder_id: fid || null, _token: csrf }) })
                .then(r => r.json())
                .then(d => { if (d.success) location.reload(); else alert(d.message || 'Error'); })
                .catch(() => alert('Error'));
        });
    });

    // Folder rename
    document.querySelectorAll('.btn-folder-rename').forEach(btn => {
        btn.addEventListener('click', function(e) { e.preventDefault(); e.stopPropagation();
            document.getElementById('rename-folder-id').value = this.dataset.id;
            document.getElementById('rename-folder-name').value = this.dataset.name;
            new bootstrap.Modal(document.getElementById('rename-folder-modal')).show();
        });
    });
    document.getElementById('rename-folder-form').addEventListener('submit', function(e) {
        e.preventDefault();
        const id = document.getElementById('rename-folder-id').value;
        const name = document.getElementById('rename-folder-name').value;
        fetch(folderUpdateUrl(id), { method: 'PATCH', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }, body: JSON.stringify({ name, _token: csrf }) })
            .then(r => r.json())
            .then(d => { if (d.success) location.reload(); else alert(d.message || 'Error'); })
            .catch(() => alert('Error'));
    });

    // Folder delete
    document.querySelectorAll('.btn-folder-delete').forEach(btn => {
        btn.addEventListener('click', function(e) { e.preventDefault(); e.stopPropagation();
            if (this.classList.contains('disabled') || this.dataset.hasMedia === '1') { alert('{{ __("media::media.folder_has_media_cannot_delete") }}'); return; }
            if (!confirm('{{ __("media::media.delete_folder_confirm") }}')) return;
            const id = this.dataset.id;
            fetch(folderDeleteUrl(id), { method: 'DELETE', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                .then(r => r.json())
                .then(d => { if (d.success) location.reload(); else alert(d.message || 'Error'); })
                .catch(() => alert('Error'));
        });
    });

    // New folder
    document.getElementById('btn-new-folder').addEventListener('click', () => { document.getElementById('new-folder-form').reset(); document.querySelector('#new-folder-form [name="parent_id"]').value = folderId && folderId > 0 ? folderId : ''; new bootstrap.Modal(document.getElementById('new-folder-modal')).show(); });
    document.getElementById('new-folder-form').addEventListener('submit', function(e) {
        e.preventDefault();
        const fd = new FormData(this);
        fd.append('_token', csrf);
        fetch(foldersStoreUrl, { method: 'POST', body: fd, headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' } })
            .then(r => r.json())
            .then(d => { if (d.success) location.reload(); else alert(d.message || 'Error'); })
            .catch(() => alert('Error'));
    });
})();
</script>
@endpush
