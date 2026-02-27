@extends('layouts.app')

@section('page-title', __('cms::cms.edit_block'))

@include('cms::admin.blocks._block-form-scripts')

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('cms::cms.edit_block'),
    'breadcrumbs' => [
        ['label' => __('cms::cms.content'), 'url' => route('cms.admin.pages.index')],
        ['label' => __('cms::cms.blocks'), 'url' => route('cms.admin.blocks.index')],
        ['label' => $block->identifier, 'url' => null],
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
            <button type="submit" form="cms-block-form" class="action-default primary">
                <span>{{ __('cms::cms.save') }}</span>
            </button>
        </div>
    </div>
</div>

<div class="container-fluid">
    <form id="cms-block-form" action="{{ route('cms.admin.blocks.update', $block) }}" method="POST">
        @csrf
        @method('PUT')
        @include('cms::admin.blocks._form', ['block' => $block, 'stores' => $stores])
    </form>
</div>
@endsection
