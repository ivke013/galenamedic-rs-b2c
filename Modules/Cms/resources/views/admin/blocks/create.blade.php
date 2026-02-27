@extends('layouts.app')

@section('page-title', __('cms::cms.create_block'))

@include('cms::admin.blocks._block-form-scripts')

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('cms::cms.create_block'),
    'breadcrumbs' => [
        ['label' => __('cms::cms.content'), 'url' => route('cms.admin.pages.index')],
        ['label' => __('cms::cms.blocks'), 'url' => route('cms.admin.blocks.index')],
        ['label' => __('cms::cms.create_block'), 'url' => null],
    ],
])
@endsection

@section('content')
<div class="page-main-actions">
    <div class="page-actions">
        <div class="page-actions-buttons">
            <button type="button" class="action-back" onclick="window.location.href='{{ route('cms.admin.blocks.index') }}'">
                <span>{{ __('admin.back') ?? 'Back' }}</span>
            </button>
            <div class="actions-split save primary">
                <button type="submit" form="cms-block-form" class="action-default primary">
                    <span>{{ __('cms::cms.save') }}</span>
                </button>
                <button type="button" class="action-toggle primary" onclick="this.closest('.actions-split').classList.toggle('show')"></button>
                <ul class="dropdown-menu">
                    <li><span class="item" onclick="document.getElementById('cms-block-create-and-new').value='1'; document.getElementById('cms-block-form').submit(); this.closest('.actions-split').classList.remove('show');">{{ __('cms::cms.save') }} & New</span></li>
                </ul>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <form id="cms-block-form" action="{{ route('cms.admin.blocks.store') }}" method="POST">
        @csrf
        <input type="hidden" name="create_and_new" id="cms-block-create-and-new" value="0">
        @include('cms::admin.blocks._form', ['block' => null, 'stores' => $stores])
    </form>
</div>
@endsection
