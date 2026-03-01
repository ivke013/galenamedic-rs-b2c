@extends('layouts.app')

@section('page-title', __('settings::settings.add_redirect'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('settings::settings.add_redirect'),
    'breadcrumbs' => [
        ['label' => __('settings::settings.page_title'), 'url' => route('admin.settings.index')],
        ['label' => __('settings::settings.redirects'), 'url' => route('admin.settings.redirects.index')],
        ['label' => __('settings::settings.add_redirect'), 'url' => null],
    ],
])
@endsection

@section('content')
<div class="page-main-actions">
    <div class="page-actions">
        <div class="page-actions-buttons">
            <button type="button" class="action-back" onclick="window.location.href='{{ route('admin.settings.redirects.index') }}'">
                <span>{{ __('admin.back') ?? 'Back' }}</span>
            </button>
            <button type="submit" form="redirect-create-form" class="action-default primary">
                <span>{{ __('settings::settings.add') }}</span>
            </button>
        </div>
    </div>
</div>

<div class="container-fluid">
    <form id="redirect-create-form" action="{{ route('admin.settings.redirects.store') }}" method="POST">
        @csrf
        @if ($errors->any())
            <div class="alert alert-danger mb-4">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        <div class="admin__form-section" style="max-width: 800px;">
            <div class="admin__form-field" style="margin-bottom: 1.5rem;">
                <label class="admin__form-field-label required">{{ __('settings::settings.redirect_from') }}</label>
                <input type="text" name="from_path" class="admin__control-text" value="{{ old('from_path') }}" placeholder="stara-putanja" required style="width: 100%;" />
            </div>
            <div class="admin__form-field" style="margin-bottom: 1.5rem;">
                <label class="admin__form-field-label" id="to-path-label">{{ __('settings::settings.redirect_to') }}</label>
                <input type="text" name="to_path" id="to_path_input" class="admin__control-text" value="{{ old('to_path') }}" placeholder="nova-putanja" style="width: 100%;" />
            </div>
            <div class="admin__form-field" style="margin-bottom: 1.5rem;">
                <label class="admin__form-field-label required">{{ __('settings::settings.redirect_type') }}</label>
                <select name="redirect_type" id="redirect_type_select" class="admin__control-select" required style="width: 100%;">
                    <option value="301" {{ old('redirect_type', '301') == '301' ? 'selected' : '' }}>301 (Permanent)</option>
                    <option value="302" {{ old('redirect_type') == '302' ? 'selected' : '' }}>302 (Temporary)</option>
                    <option value="307" {{ old('redirect_type') == '307' ? 'selected' : '' }}>307 (Temporary, keep method)</option>
                    <option value="308" {{ old('redirect_type') == '308' ? 'selected' : '' }}>308 (Permanent, keep method)</option>
                    <option value="404" {{ old('redirect_type') == '404' ? 'selected' : '' }}>404 (Not Found)</option>
                    <option value="410" {{ old('redirect_type') == '410' ? 'selected' : '' }}>410 (Gone)</option>
                </select>
            </div>
            <div class="admin__form-field" style="margin-bottom: 1.5rem;">
                <label class="admin__form-field-label required">{{ __('settings::settings.store') }}</label>
                <select name="store_id" class="admin__control-select" required style="width: 100%;">
                    @foreach($stores as $s)
                        <option value="{{ $s->id }}" {{ old('store_id') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </form>
</div>
@push('scripts')
<script>
document.getElementById('redirect_type_select')?.addEventListener('change', function() {
    var toInput = document.getElementById('to_path_input');
    var statusOnly = ['404', '410'].includes(this.value);
    toInput.required = !statusOnly;
    toInput.placeholder = statusOnly ? '{{ __('settings::settings.redirect_type_404_410_hint') }}' : 'nova-putanja';
});
document.getElementById('redirect_type_select')?.dispatchEvent(new Event('change'));
</script>
@endpush
@endsection
