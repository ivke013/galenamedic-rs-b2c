@extends('layouts.app')

@section('page-title', __('theme::theme.add_theme'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('theme::theme.add_theme'),
    'breadcrumbs' => [
        ['label' => __('theme::theme.appearance'), 'url' => route('admin.themes.index')],
        ['label' => __('theme::theme.add_theme'), 'url' => null],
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

        <form action="{{ route('admin.themes.upload') }}" method="post" enctype="multipart/form-data">
            @csrf
            <div class="mb-4">
                <label class="form-label required">{{ __('theme::theme.upload_theme') }}</label>
                <input type="file" name="theme_zip" class="form-control" accept=".zip" required />
                <div class="form-text">{{ __('theme::theme.upload_help') }}</div>
            </div>
            <button type="submit" class="btn btn-primary">{{ __('theme::theme.add_theme') }}</button>
            <a href="{{ route('admin.themes.index') }}" class="btn btn-light">{{ __('theme::theme.themes') }}</a>
        </form>
    </div>
</div>
@endsection
