@extends('layouts.app')

@section('page-title', __('theme::theme.duplicate_theme'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('theme::theme.duplicate_theme') . ': ' . $source->title,
    'breadcrumbs' => [
        ['label' => __('theme::theme.appearance'), 'url' => route('admin.themes.index')],
        ['label' => __('theme::theme.duplicate_theme'), 'url' => null],
    ],
])
@endsection

@section('content')
<div class="card">
    <div class="card-body">
        @if ($errors->any())
            <div class="alert alert-danger mb-4">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <p class="text-muted mb-4">{{ __('theme::theme.duplicate_theme_help') }}</p>

        <form action="{{ route('admin.themes.store-duplicate', $source->id) }}" method="POST">
            @csrf
            <div class="mb-4">
                <label class="form-label required">{{ __('theme::theme.slug') }}</label>
                <input type="text" name="slug" class="form-control" value="{{ old('slug', $source->name . '-copy') }}" placeholder="my-theme-copy" required />
                <div class="form-text">{{ __('theme::theme.slug_help') }}</div>
            </div>
            <div class="mb-4">
                <label class="form-label required">{{ __('theme::theme.theme_title') }}</label>
                <input type="text" name="title" class="form-control" value="{{ old('title', $source->title . ' (copy)') }}" placeholder="My Theme (copy)" required />
            </div>
            <button type="submit" class="btn btn-primary">{{ __('theme::theme.duplicate_theme') }}</button>
            <a href="{{ route('admin.themes.index') }}" class="btn btn-light">{{ __('theme::theme.themes') }}</a>
        </form>
    </div>
</div>
@endsection
