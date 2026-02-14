@extends('layouts.app')

@section('page-title', __('theme::theme.page_title'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('theme::theme.page_title'),
    'breadcrumbs' => [
        ['label' => __('theme::theme.page_title'), 'url' => null],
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

        {{-- Upload Theme --}}
        <div class="mb-5">
            <form action="{{ route('admin.themes.upload') }}" method="post" enctype="multipart/form-data" class="d-flex align-items-center gap-3">
                @csrf
                <input type="file" name="theme_zip" class="form-control form-control-sm w-auto" accept=".zip" required />
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="ki-duotone ki-cloud-add fs-4"><span class="path1"></span><span class="path2"></span></i>
                    {{ __('theme::theme.upload_theme') }}
                </button>
            </form>
        </div>

        {{-- Storefront themes --}}
        <h4 class="mb-4">{{ __('theme::theme.storefront_themes') }}</h4>
        <div class="row g-4 mb-5">
            @forelse($storefrontThemes as $t)
            <div class="col-md-6 col-lg-4">
                <div class="card card-bordered h-100">
                    <div class="card-body p-0">
                        @if($t->thumbnail)
                            <img src="{{ asset('themes/' . $t->path . '/' . $t->thumbnail) }}" alt="{{ $t->title }}" class="card-img-top" style="height: 160px; object-fit: cover;" />
                        @else
                            <div class="bg-light d-flex align-items-center justify-content-center" style="height: 160px;">
                                <i class="ki-duotone ki-picture fs-1 text-gray-400"><span class="path1"></span><span class="path2"></span></i>
                            </div>
                        @endif
                        <div class="p-4">
                            <h5 class="card-title">{{ $t->title }}</h5>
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
                                <a href="{{ route('admin.themes.customizer', ['theme' => $t->name, 'store_id' => $currentStoreId]) }}" class="btn btn-sm btn-light">{{ __('theme::theme.customize') }}</a>
                                @if(!$isActiveForAnyStore)
                                    <form action="{{ route('admin.themes.destroy', $t->id) }}" method="post" class="d-inline" onsubmit="return confirm('{{ __('theme::theme.delete') }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger">{{ __('theme::theme.delete') }}</button>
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
        <div class="row g-4">
            @foreach($adminThemes as $t)
            <div class="col-md-6 col-lg-4">
                <div class="card card-bordered h-100">
                    <div class="card-body p-0">
                        @if(isset($t->thumbnail) && $t->thumbnail)
                            <img src="{{ asset('themes/' . $t->path . '/' . $t->thumbnail) }}" alt="{{ $t->title ?? $t->name }}" class="card-img-top" style="height: 160px; object-fit: cover;" />
                        @else
                            <div class="bg-light d-flex align-items-center justify-content-center" style="height: 160px;">
                                <i class="ki-duotone ki-picture fs-1 text-gray-400"><span class="path1"></span><span class="path2"></span></i>
                            </div>
                        @endif
                        <div class="p-4">
                            <h5 class="card-title">{{ $t->title ?? $t->name }}</h5>
                            <p class="text-muted small mb-2">{{ __('theme::theme.version') }}: {{ $t->version ?? '1.0.0' }}</p>
                            <div class="d-flex flex-wrap gap-2">
                                @if(($t->name ?? $t->id) !== $adminTheme)
                                    <form action="{{ route('admin.themes.activate', $t->id ?? 0) }}" method="post" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-primary">{{ __('theme::theme.activate') }}</button>
                                    </form>
                                @endif
                                <a href="{{ route('admin.themes.admin-customizer', ['theme' => $t->name ?? 'admin-default']) }}" class="btn btn-sm btn-light">{{ __('theme::theme.customize') }}</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
