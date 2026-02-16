@extends('layouts.app')

@section('page-title', __('settings::settings.redirects'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('settings::settings.redirects'),
    'breadcrumbs' => [
        ['label' => __('settings::settings.page_title'), 'url' => route('admin.settings.index')],
        ['label' => __('settings::settings.redirects'), 'url' => null],
    ],
])
@endsection

@section('content')
<div class="card mb-5">
    <div class="card-header">
        <h3 class="card-title">{{ __('settings::settings.add_redirect') }}</h3>
    </div>
    <div class="card-body">
        <form action="{{ route('admin.settings.redirects.store') }}" method="POST" class="row g-4">
            @csrf
            @if ($errors->any())
                <div class="col-12">
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif
            <div class="col-md-3">
                <label class="form-label required">{{ __('settings::settings.redirect_from') }}</label>
                <input type="text" name="from_path" class="form-control" value="{{ old('from_path') }}" placeholder="stara-putanja" required />
            </div>
            <div class="col-md-3">
                <label class="form-label required">{{ __('settings::settings.redirect_to') }}</label>
                <input type="text" name="to_path" class="form-control" value="{{ old('to_path') }}" placeholder="nova-putanja" required />
            </div>
            <div class="col-md-2">
                <label class="form-label required">{{ __('settings::settings.redirect_type') }}</label>
                <select name="redirect_type" class="form-select" required>
                    <option value="301" {{ old('redirect_type', 301) == 301 ? 'selected' : '' }}>301 (Permanent)</option>
                    <option value="302" {{ old('redirect_type') == 302 ? 'selected' : '' }}>302 (Temporary)</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label required">{{ __('settings::settings.store') }}</label>
                <select name="store_id" class="form-select" required>
                    @foreach($stores as $s)
                        <option value="{{ $s->id }}" {{ old('store_id', request('store_id')) == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary">{{ __('settings::settings.add') }}</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">{{ __('settings::settings.redirect_list') }}</h3>
        <form method="GET" class="d-flex gap-2">
            <select name="store_id" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                <option value="">{{ __('settings::settings.all_stores') }}</option>
                @foreach($stores as $s)
                    <option value="{{ $s->id }}" {{ request('store_id') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                @endforeach
            </select>
        </form>
    </div>
    <div class="card-body">
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        <div class="table-responsive">
            <table class="table table-row-bordered">
                <thead>
                    <tr>
                        <th>{{ __('settings::settings.redirect_from') }}</th>
                        <th>{{ __('settings::settings.redirect_to') }}</th>
                        <th>{{ __('settings::settings.redirect_type') }}</th>
                        <th>{{ __('settings::settings.store') }}</th>
                        <th width="80"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($redirects as $r)
                        <tr>
                            <td><code>/{{ $r->request_path }}</code></td>
                            <td><code>/{{ $r->target_path }}</code></td>
                            <td><span class="badge badge-light-primary">{{ $r->redirect_type }}</span></td>
                            <td>{{ $r->store?->name ?? '-' }}</td>
                            <td>
                                <form action="{{ route('admin.settings.redirects.destroy', $r->id) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('settings::settings.confirm_delete_redirect') }}');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-icon btn-light-danger">
                                        <i class="ki-duotone ki-trash fs-5"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-5">{{ __('settings::settings.no_redirects') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="d-flex justify-content-center mt-4">
            {{ $redirects->withQueryString()->links() }}
        </div>
    </div>
</div>
<p class="text-muted fs-7 mt-3">
    <a href="{{ route('admin.settings.index') }}" class="text-primary">{{ __('settings::settings.back_to_settings') }}</a>
</p>
@endsection
