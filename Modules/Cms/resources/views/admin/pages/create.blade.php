@extends('layouts.app')

@section('page-title', __('cms::cms.create_page'))

@include('cms::admin.pages._page-form-scripts', ['page' => null])

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('cms::cms.create_page'),
    'breadcrumbs' => [
        ['label' => __('cms::cms.content'), 'url' => route('cms.admin.pages.index')],
        ['label' => __('cms::cms.pages'), 'url' => route('cms.admin.pages.index')],
        ['label' => __('cms::cms.create_page'), 'url' => null],
    ],
])
@endsection

@section('content')
<div class="page-main-actions">
    <div class="page-actions">
        <div class="page-actions-buttons">
            <button type="button" class="action-back" onclick="window.location.href='{{ route('cms.admin.pages.index') }}'">
                <span>{{ __('admin.back') ?? 'Back' }}</span>
            </button>
            <div class="actions-split save primary">
                <button type="submit" form="cms-page-form" class="action-default primary">
                    <span>{{ __('cms::cms.save') }}</span>
                </button>
                <button type="button" class="action-toggle primary" onclick="this.closest('.actions-split').classList.toggle('show')"></button>
                <ul class="dropdown-menu">
                    <li><span class="item" onclick="document.getElementById('cms-page-form').submit(); this.closest('.actions-split').classList.remove('show');">{{ __('cms::cms.save') }} & New</span></li>
                </ul>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <form id="cms-page-form" action="{{ route('cms.admin.pages.store') }}" method="POST">
        @csrf
        @include('cms::admin.pages._form', ['page' => null, 'stores' => $stores])
    </form>
</div>
@endsection
