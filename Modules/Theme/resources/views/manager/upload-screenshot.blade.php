@extends('layouts.app')

@section('page-title', __('theme::theme.upload_screenshot'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('theme::theme.upload_screenshot') . ': ' . $theme->title,
    'breadcrumbs' => [
        ['label' => __('theme::theme.appearance'), 'url' => route('admin.themes.index')],
        ['label' => __('theme::theme.upload_screenshot'), 'url' => null],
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

        <p class="text-muted mb-4">{{ __('theme::theme.upload_screenshot_help') }}</p>

        <form action="{{ route('admin.themes.store-screenshot', $theme->id) }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="mb-4">
                <label class="form-label required">{{ __('theme::theme.upload_screenshot') }}</label>
                <input type="file" name="screenshot" class="form-control" accept="image/png,image/jpeg,image/jpg" required />
                <div class="form-text">PNG ili JPG, max 4 MB. Preporučeno: 1200×900 px.</div>
            </div>
            <button type="submit" class="btn btn-primary">{{ __('theme::theme.save') }}</button>
            <a href="{{ route('admin.themes.index') }}" class="btn btn-light">{{ __('theme::theme.themes') }}</a>
        </form>
    </div>
</div>
@endsection
