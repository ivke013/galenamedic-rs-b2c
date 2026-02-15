@extends('layouts.app')

@section('page-title', __('theme::theme.themes'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('theme::theme.themes'),
    'breadcrumbs' => [
        ['label' => __('theme::theme.appearance'), 'url' => route('admin.themes.index')],
        ['label' => __('theme::theme.themes'), 'url' => null],
    ],
])
@endsection

@section('content')
<div class="card">
    <div class="card-body">
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Store selector for storefront themes --}}
        @if($stores->isNotEmpty())
        <div class="mb-5">
            <form method="get" class="d-inline-flex align-items-center gap-2">
                <label class="form-label mb-0">{{ __('theme::theme.select_store') }}:</label>
                <select name="store_id" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                    @foreach($stores as $s)
                        <option value="{{ $s->id }}" @selected($s->id == $currentStoreId)>{{ $s->name }}</option>
                    @endforeach
                </select>
            </form>
        </div>
        @endif

        <div class="mb-4">
            <a href="{{ route('admin.themes.create') }}" class="btn btn-primary">
                <i class="ki-duotone ki-plus fs-4 me-2"><span class="path1"></span><span class="path2"></span></i>
                {{ __('theme::theme.add_theme') }}
            </a>
        </div>

        {{-- Storefront themes --}}
        <h4 class="mb-4">{{ __('theme::theme.storefront_themes') }}</h4>
        <div class="row g-4 mb-5">
            @forelse($storefrontThemes as $t)
            <div class="col-md-6 col-lg-4">
                <div class="card card-bordered h-100">
                    <div class="card-body p-0">
                        <img src="{{ route('admin.themes.thumbnail', $t->name) }}?v={{ $t->updated_at?->timestamp ?? time() }}" alt="{{ $t->title }}" class="card-img-top" style="height: 160px; object-fit: cover;" loading="lazy" width="400" height="300" onerror="this.style.display='none'; this.nextElementSibling?.classList.remove('d-none');" />
                        <div class="bg-light d-flex align-items-center justify-content-center d-none" style="height: 160px;">
                            <i class="ki-duotone ki-picture fs-1 text-gray-400"><span class="path1"></span><span class="path2"></span></i>
                        </div>
                        <div class="p-4">
                            <h5 class="card-title d-flex align-items-center gap-2">
                                {{ $t->title }}
                                @if($t->isDefaultStorefront())
                                    <span class="badge badge-light-primary">{{ __('theme::theme.default') }}</span>
                                @endif
                            </h5>
                            <p class="text-muted small mb-2">{{ __('theme::theme.version') }}: {{ $t->version }}</p>
                            @if($t->author)
                                <p class="text-muted small mb-3">{{ __('theme::theme.author') }}: {{ $t->author }}</p>
                            @endif
                            <div class="d-flex flex-wrap gap-2">
                                @php $currentStore = $stores->firstWhere('id', $currentStoreId); $isActiveForStore = $currentStore && $currentStore->storefront_theme === $t->name; $isActiveForAnyStore = $stores->contains('storefront_theme', $t->name); @endphp
                                @if(!$isActiveForStore && $currentStore)
                                    <form action="{{ route('admin.themes.activate', $t->id) }}" method="post" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="store_id" value="{{ $currentStoreId }}" />
                                        <button type="submit" class="btn btn-sm btn-primary">{{ __('theme::theme.activate') }}</button>
                                    </form>
                                @endif
                                <a href="{{ route('admin.themes.customizer', ['theme' => $t->name, 'store_id' => $currentStoreId]) }}" class="btn btn-sm btn-light" title="{{ __('theme::theme.customize') }}"><i class="ki-duotone ki-setting-2 fs-5"><span class="path1"></span><span class="path2"></span></i></a>
                                <a href="{{ route('admin.themes.files', $t->name) }}" class="btn btn-sm btn-light" title="{{ __('theme::theme.edit') }}"><i class="ki-duotone ki-notepad-edit fs-5"><span class="path1"></span><span class="path2"></span></i></a>
                                <a href="{{ route('admin.themes.screenshot', $t->id) }}" class="btn btn-sm btn-light" title="{{ __('theme::theme.upload_screenshot') }}"><i class="ki-duotone ki-picture fs-5"><span class="path1"></span><span class="path2"></span></i></a>
                                <a href="{{ route('admin.themes.duplicate', $t->id) }}" class="btn btn-sm btn-light" title="{{ __('theme::theme.duplicate_theme') }}"><i class="ki-duotone ki-copy fs-5"></i></a>
                                <a href="{{ route('admin.themes.export', $t->id) }}" class="btn btn-sm btn-light" title="{{ __('theme::theme.export_theme') }}"><i class="ki-duotone ki-file-down fs-5"><span class="path1"></span><span class="path2"></span></i></a>
                                @if(!$isActiveForAnyStore && !$t->isDefaultStorefront())
                                    <form action="{{ route('admin.themes.destroy', $t->id) }}" method="post" class="d-inline" onsubmit="return confirm('{{ __('theme::theme.delete') }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger" title="{{ __('theme::theme.delete') }}"><i class="ki-duotone ki-trash fs-5"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span></i></button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @empty
            <div class="col-12">
                <p class="text-muted">{{ __('theme::theme.storefront_themes') }} – nema instaliranih tema. Otpremite ZIP.</p>
            </div>
            @endforelse
        </div>

        {{-- Admin themes --}}
        <h4 class="mb-4">{{ __('theme::theme.admin_themes') }}</h4>
        <div class="row g-4 mb-5">
            @forelse($adminThemes as $t)
            <div class="col-md-6 col-lg-4">
                <div class="card card-bordered h-100">
                    <div class="card-body p-0">
                        <img src="{{ route('admin.themes.thumbnail', $t->name) }}?v={{ $t->updated_at?->timestamp ?? time() }}" alt="{{ $t->title }}" class="card-img-top" style="height: 160px; object-fit: cover;" loading="lazy" width="400" height="300" onerror="this.style.display='none'; this.nextElementSibling?.classList.remove('d-none');" />
                        <div class="bg-light d-flex align-items-center justify-content-center d-none" style="height: 160px;">
                            <i class="ki-duotone ki-picture fs-1 text-gray-400"><span class="path1"></span><span class="path2"></span></i>
                        </div>
                        <div class="p-4">
                            <h5 class="card-title d-flex align-items-center gap-2">
                                {{ $t->title }}
                                @if($t->name === $currentAdminTheme)
                                    <span class="badge badge-light-primary">{{ __('theme::theme.default') }}</span>
                                @endif
                            </h5>
                            <p class="text-muted small mb-2">{{ __('theme::theme.version') }}: {{ $t->version }}</p>
                            @if($t->author)
                                <p class="text-muted small mb-3">{{ __('theme::theme.author') }}: {{ $t->author }}</p>
                            @endif
                            <div class="d-flex flex-wrap gap-2">
                                @if($t->name !== $currentAdminTheme)
                                    <form action="{{ route('admin.themes.activate', $t->id) }}" method="post" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-primary">{{ __('theme::theme.activate') }}</button>
                                    </form>
                                @endif
                                <a href="{{ route('admin.themes.admin-customizer', $t->name) }}" class="btn btn-sm btn-light" title="{{ __('theme::theme.customize') }}"><i class="ki-duotone ki-setting-2 fs-5"><span class="path1"></span><span class="path2"></span></i></a>
                                <a href="{{ route('admin.themes.files', $t->name) }}" class="btn btn-sm btn-light" title="{{ __('theme::theme.edit') }}"><i class="ki-duotone ki-notepad-edit fs-5"><span class="path1"></span><span class="path2"></span></i></a>
                                <a href="{{ route('admin.themes.screenshot', $t->id) }}" class="btn btn-sm btn-light" title="{{ __('theme::theme.upload_screenshot') }}"><i class="ki-duotone ki-picture fs-5"><span class="path1"></span><span class="path2"></span></i></a>
                                <a href="{{ route('admin.themes.duplicate', $t->id) }}" class="btn btn-sm btn-light" title="{{ __('theme::theme.duplicate_theme') }}"><i class="ki-duotone ki-copy fs-5"></i></a>
                                <a href="{{ route('admin.themes.export', $t->id) }}" class="btn btn-sm btn-light" title="{{ __('theme::theme.export_theme') }}"><i class="ki-duotone ki-file-down fs-5"><span class="path1"></span><span class="path2"></span></i></a>
                                @if($t->name !== $currentAdminTheme)
                                    <form action="{{ route('admin.themes.destroy', $t->id) }}" method="post" class="d-inline" onsubmit="return confirm('{{ __('theme::theme.delete') }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger" title="{{ __('theme::theme.delete') }}"><i class="ki-duotone ki-trash fs-5"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span></i></button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @empty
            <div class="col-12">
                <p class="text-muted">{{ __('theme::theme.admin_themes') }} – {{ __('theme::theme.no_admin_themes', [], 'No admin themes. Create from template or upload ZIP.') }}</p>
            </div>
            @endforelse
        </div>

    </div>
</div>
@endsection
