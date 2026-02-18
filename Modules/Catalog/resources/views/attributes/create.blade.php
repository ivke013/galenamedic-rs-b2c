@extends('layouts.app')

@section('page-title', __('catalog::catalog.add_attribute'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('catalog::catalog.add_attribute'),
    'breadcrumbs' => [
        ['label' => __('admin.catalog'), 'url' => route('catalog.products.index')],
        ['label' => __('catalog::catalog.attributes'), 'url' => route('catalog.attributes.index')],
        ['label' => __('catalog::catalog.add_attribute'), 'url' => null],
    ],
])
@endsection

@section('content')
<div class="card card-flush">
    <div class="card-body">
        <form id="attribute-create-form">
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-5">
                        <label class="form-label required">{{ __('catalog::catalog.attribute_name') }} (EN)</label>
                        <input type="text" name="name[en]" class="form-control" value="{{ old('name.en') }}" required>
                        @error('name.en')
                            <div class="text-danger mt-1">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-5">
                        <label class="form-label">{{ __('catalog::catalog.attribute_name') }} (SR)</label>
                        <input type="text" name="name[sr]" class="form-control" value="{{ old('name.sr') }}">
                        @error('name.sr')
                            <div class="text-danger mt-1">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-5">
                        <label class="form-label required">{{ __('catalog::catalog.type') }}</label>
                        <select name="type" class="form-select" required>
                            <option value="">{{ __('catalog::catalog.select_type') }}</option>
                            <option value="text" {{ old('type') === 'text' ? 'selected' : '' }}>Text</option>
                            <option value="number" {{ old('type') === 'number' ? 'selected' : '' }}>Number</option>
                            <option value="select" {{ old('type') === 'select' ? 'selected' : '' }}>Select</option>
                        </select>
                        @error('type')
                            <div class="text-danger mt-1">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-5">
                        <div class="form-check form-switch form-check-custom form-check-solid mt-9">
                            <input class="form-check-input" type="checkbox" name="is_filterable" id="is_filterable" value="1" {{ old('is_filterable') ? 'checked' : '' }}>
                            <label class="form-check-label" for="is_filterable">
                                {{ __('catalog::catalog.is_filterable') }}
                            </label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="d-flex gap-2 mt-4">
                <button type="button" id="save-attribute-btn" class="btn btn-primary">{{ __('catalog::catalog.save') }}</button>
                <a href="{{ route('catalog.attributes.index') }}" class="btn btn-light">{{ __('catalog::catalog.cancel') }}</a>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('attribute-create-form');
    const saveBtn = document.getElementById('save-attribute-btn');

    saveBtn.addEventListener('click', function() {
        const formData = new FormData(form);
        const data = {
            name: {
                en: formData.get('name[en]'),
                sr: formData.get('name[sr]') || formData.get('name[en]')
            },
            type: formData.get('type'),
            is_filterable: formData.has('is_filterable')
        };

        // Validate required fields
        if (!data.name.en || !data.type) {
            alert('Please fill in all required fields.');
            return;
        }

        // Disable save button during request
        saveBtn.disabled = true;
        saveBtn.textContent = 'Saving...';

        fetch('{{ route('catalog.attributes.store-ajax') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify(data)
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                // Show success notification
                showNotification('Attribute created successfully!', 'success');
                
                // Redirect to index page after a short delay
                setTimeout(() => {
                    window.location.href = '{{ route('catalog.attributes.index') }}';
                }, 1000);
            } else {
                alert('Error creating attribute: ' + (result.message || 'Unknown error'));
                saveBtn.disabled = false;
                saveBtn.textContent = '{{ __('catalog::catalog.save') }}';
            }
        })
        .catch(error => {
            console.error('Error creating attribute:', error);
            alert('Error creating attribute. Please try again.');
            saveBtn.disabled = false;
            saveBtn.textContent = '{{ __('catalog::catalog.save') }}';
        });
    });

    function showNotification(message, type) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: type === 'success' ? 'success' : 'error',
                title: message,
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true,
            });
        } else {
            // Fallback ako SweetAlert2 nije učitano
            alert(message);
        }
    }
});
</script>
@endpush
@endsection
