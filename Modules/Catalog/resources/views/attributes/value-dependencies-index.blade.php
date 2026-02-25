@extends('layouts.app')

@section('page-title', __('catalog::catalog.attribute_value_dependencies'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('catalog::catalog.attribute_value_dependencies'),
    'breadcrumbs' => [
        ['label' => __('admin.catalog'), 'url' => route('catalog.products.index')],
        ['label' => __('catalog::catalog.attributes'), 'url' => route('catalog.attributes.index')],
        ['label' => __('catalog::catalog.attribute_value_dependencies'), 'url' => null],
    ],
])
@endsection

@section('content')
<div class="page-main-actions">
    <div class="page-actions">
        <div class="page-actions-buttons">
            <a href="{{ route('catalog.attributes.index') }}" class="action-secondary" style="text-decoration: none;">
                <span>{{ __('catalog::catalog.back_to_attributes') }}</span>
            </a>
        </div>
    </div>
</div>

<p class="text-muted mb-4">{{ __('catalog::catalog.attribute_value_dependencies_help') }}</p>

<!-- Add dependency form -->
<div class="card card-flush mb-5">
    <div class="card-header">
        <h3 class="card-title">{{ __('catalog::catalog.add_dependency') }}</h3>
    </div>
    <div class="card-body">
        <form id="add-dependency-form" class="row g-3 align-items-end">
            @csrf
            <div class="col-md-3">
                <label class="form-label">{{ __('catalog::catalog.parent_attribute') }}</label>
                <select name="parent_attribute_id" id="parent-attribute-id" class="form-select">
                    <option value="">— {{ __('catalog::catalog.select_attribute') }} —</option>
                    @foreach($selectAttributes as $attr)
                        <option value="{{ $attr->id }}">{{ $attr->getName() ?? $attr->name ?? '#' . $attr->id }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">{{ __('catalog::catalog.parent_value') }}</label>
                <select name="parent_value_id" id="parent-value-id" class="form-select" disabled>
                    <option value="">— {{ __('catalog::catalog.select_value') }} —</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">{{ __('catalog::catalog.child_attribute') }}</label>
                <select name="child_attribute_id" id="child-attribute-id" class="form-select">
                    <option value="">— {{ __('catalog::catalog.select_attribute') }} —</option>
                    @foreach($selectAttributes as $attr)
                        <option value="{{ $attr->id }}">{{ $attr->getName() ?? $attr->name ?? '#' . $attr->id }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">{{ __('catalog::catalog.child_value') }}</label>
                <select name="child_value_id" id="child-value-id" class="form-select" disabled>
                    <option value="">— {{ __('catalog::catalog.select_value') }} —</option>
                </select>
            </div>
            <div class="col-md-1">
                <button type="submit" class="btn btn-primary" id="add-dependency-btn">{{ __('catalog::catalog.add') }}</button>
            </div>
        </form>
        <div id="dependency-form-message" class="mt-2 small text-danger" style="display: none;"></div>
    </div>
</div>

<!-- List of dependencies -->
<div class="card card-flush">
    <div class="card-header">
        <h3 class="card-title">{{ __('catalog::catalog.current_dependencies') }}</h3>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-row-dashed table-row-gray-300 align-middle gs-0 gy-4 mb-0">
                <thead>
                    <tr class="fw-bold text-muted">
                        <th class="min-w-120px">{{ __('catalog::catalog.parent_attribute') }}</th>
                        <th class="min-w-120px">{{ __('catalog::catalog.parent_value') }}</th>
                        <th class="min-w-120px">{{ __('catalog::catalog.child_attribute') }}</th>
                        <th class="min-w-120px">{{ __('catalog::catalog.child_value') }}</th>
                        <th class="min-w-80px"></th>
                    </tr>
                </thead>
                <tbody id="dependencies-tbody">
                    @forelse($dependencies as $dep)
                        <tr data-dep-id="{{ $dep->id }}">
                            <td>{{ $dep->parentValue && $dep->parentValue->attribute ? ($dep->parentValue->attribute->getName() ?? $dep->parentValue->attribute->name) : '—' }}</td>
                            <td>{{ $dep->parentValue ? $dep->parentValue->getValue() : '—' }}</td>
                            <td>{{ $dep->childValue && $dep->childValue->attribute ? ($dep->childValue->attribute->getName() ?? $dep->childValue->attribute->name) : '—' }}</td>
                            <td>{{ $dep->childValue ? $dep->childValue->getValue() : '—' }}</td>
                            <td>
                                <button type="button" class="btn btn-sm btn-light-danger delete-dep-btn" data-id="{{ $dep->id }}" title="{{ __('catalog::catalog.delete') }}">
                                    <i class="ki-duotone ki-trash fs-4"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr id="deps-empty-row">
                            <td colspan="5" class="text-muted text-center py-5">{{ __('catalog::catalog.no_dependencies') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@push('scripts')
<script>
window.__noDependenciesText = @json(__('catalog::catalog.no_dependencies'));
</script>
<script>
(function() {
    var storeUrl = @json(route('catalog.attribute-value-dependencies.store'));
    var destroyUrl = @json(url('/admin/catalog/attribute-value-dependencies'));
    var valuesUrlTemplate = @json(url('/admin/catalog/attribute-value-dependencies/attribute/:id/values'));
    var csrf = document.querySelector('input[name="_token"]') && document.querySelector('input[name="_token"]').value;

    function valuesUrl(attrId) { return valuesUrlTemplate.replace(':id', attrId); }

    function loadValues(attrId, selectEl, keepFirst) {
        if (!attrId) { selectEl.innerHTML = '<option value="">— Select —</option>'; selectEl.disabled = true; return Promise.resolve(); }
        selectEl.disabled = true;
        selectEl.innerHTML = '<option value="">Loading...</option>';
        return fetch(valuesUrl(attrId))
            .then(function(r) { return r.json(); })
            .then(function(data) {
                var opts = '<option value="">— Select —</option>';
                (data.values || []).forEach(function(v) {
                    opts += '<option value="' + v.id + '">' + (v.value || v.id) + '</option>';
                });
                selectEl.innerHTML = opts;
                selectEl.disabled = false;
            })
            .catch(function() {
                selectEl.innerHTML = '<option value="">Error</option>';
                selectEl.disabled = false;
            });
    }

    var parentAttr = document.getElementById('parent-attribute-id');
    var parentVal = document.getElementById('parent-value-id');
    var childAttr = document.getElementById('child-attribute-id');
    var childVal = document.getElementById('child-value-id');

    parentAttr && parentAttr.addEventListener('change', function() {
        loadValues(parentAttr.value, parentVal);
    });
    childAttr && childAttr.addEventListener('change', function() {
        loadValues(childAttr.value, childVal);
    });

    var form = document.getElementById('add-dependency-form');
    var msgEl = document.getElementById('dependency-form-message');
    var btn = document.getElementById('add-dependency-btn');
    form && form.addEventListener('submit', function(e) {
        e.preventDefault();
        var pv = parseInt(parentVal.value, 10);
        var cv = parseInt(childVal.value, 10);
        if (!pv || !cv) {
            msgEl.textContent = 'Please select both parent value and child value.';
            msgEl.style.display = 'block';
            return;
        }
        msgEl.style.display = 'none';
        btn.disabled = true;
        fetch(storeUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: JSON.stringify({ parent_value_id: pv, child_value_id: cv, _token: csrf })
        })
        .then(function(r) { return r.json().then(function(d) { return { ok: r.ok, data: d }; }); })
        .then(function(res) {
            if (res.ok && res.data.success) {
                window.location.reload();
            } else {
                msgEl.textContent = res.data.message || 'Error adding dependency.';
                msgEl.style.display = 'block';
            }
        })
        .catch(function() {
            msgEl.textContent = 'Network error.';
            msgEl.style.display = 'block';
        })
        .finally(function() { btn.disabled = false; });
    });

    document.querySelectorAll('.delete-dep-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var id = btn.getAttribute('data-id');
            if (!confirm('Delete this dependency?')) return;
            fetch(destroyUrl + '/' + id, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.success) {
                    var row = document.querySelector('tr[data-dep-id="' + id + '"]');
                    if (row) row.remove();
                    var tbody = document.getElementById('dependencies-tbody');
                    if (tbody && !tbody.querySelector('tr[data-dep-id]')) {
                        tbody.innerHTML = '<tr id="deps-empty-row"><td colspan="5" class="text-muted text-center py-5">' + (window.__noDependenciesText || 'No dependencies defined.') + '</td></tr>';
                    }
                }
            });
        });
    });
})();
</script>
@endpush
@endsection
