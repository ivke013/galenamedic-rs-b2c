@extends('layouts.app')

@section('page-title', __('settings::settings.edit_redirect'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('settings::settings.edit_redirect'),
    'breadcrumbs' => [
        ['label' => __('settings::settings.page_title'), 'url' => route('admin.settings.index')],
        ['label' => __('settings::settings.redirects'), 'url' => route('admin.settings.redirects.index')],
        ['label' => __('settings::settings.edit_redirect'), 'url' => null],
    ],
])
@endsection

@section('content')
<div class="card">
    <div class="card-body">
        <form action="{{ route('admin.settings.redirects.update', $redirect) }}" method="POST">
            @csrf
            @method('PUT')
            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger mb-4">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <div class="row g-4 mb-4">
                <div class="col-md-4">
                    <label class="form-label required">{{ __('settings::settings.redirect_from') }}</label>
                    <input type="text" name="from_path" class="form-control" value="{{ old('from_path', $redirect->request_path) }}" placeholder="stara-putanja" required />
                </div>
                <div class="col-md-4" id="to-path-col">
                    <label class="form-label">{{ __('settings::settings.redirect_to') }}</label>
                    <input type="text" name="to_path" id="to_path_input" class="form-control" value="{{ old('to_path', in_array($redirect->redirect_type, [404, 410]) ? '' : $redirect->target_path) }}" placeholder="nova-putanja" />
                </div>
                <div class="col-md-2">
                    <label class="form-label required">{{ __('settings::settings.redirect_type') }}</label>
                    <select name="redirect_type" id="redirect_type_select" class="form-select" required>
                        @foreach([301, 302, 307, 308, 404, 410] as $t)
                            <option value="{{ $t }}" {{ old('redirect_type', $redirect->redirect_type) == $t ? 'selected' : '' }}>
                                {{ $t }} @if($t <= 308)({{ $t < 304 ? 'Redirect' : ($t < 307 ? 'Temp' : 'Keep method') }})@else({{ $t == 404 ? 'Not Found' : 'Gone' }})@endif
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label required">{{ __('settings::settings.store') }}</label>
                    <select name="store_id" class="form-select" required>
                        @foreach($stores as $s)
                            <option value="{{ $s->id }}" {{ old('store_id', $redirect->store_id) == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <button type="submit" class="btn btn-primary">{{ __('settings::settings.save') }}</button>
            <a href="{{ route('admin.settings.redirects.index') }}" class="btn btn-light">{{ __('settings::settings.cancel') }}</a>
        </form>
    </div>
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
