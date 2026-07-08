@extends('layouts.app')

@section('page-title', __('settings::settings.page_assignment'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('settings::settings.page_assignment'),
    'breadcrumbs' => [
        ['label' => __('settings::settings.page_title'), 'url' => route('admin.settings.index')],
        ['label' => __('settings::settings.page_assignment'), 'url' => null],
    ],
])
@endsection

@section('content')
<div class="card">
    <div class="card-body">
        <p class="text-muted mb-4">{{ __('settings::settings.page_assignment_description') }}</p>
        <form action="{{ route('admin.settings.page-assignment.update') }}" method="POST">
            @csrf
            @method('PUT')
            <div class="mb-4">
                <label class="form-label">{{ __('settings::settings.homepage_page') }}</label>
                <select name="homepage_page_id" class="form-select">
                    <option value="">{{ __('settings::settings.no_page') }}</option>
                    @foreach($pages as $page)
                        <option value="{{ $page->id }}" @selected(old('homepage_page_id', $settings->homepage_page_id) == $page->id)>
                            {{ $page->title }} ({{ $page->slug }}){{ $page->status !== 'published' ? ' [' . $page->status . ']' : '' }}
                        </option>
                    @endforeach
                </select>
                <small class="form-text text-muted">{{ __('settings::settings.homepage_page_hint') }}</small>
            </div>
            <div class="mb-4">
                <label class="form-label">{{ __('settings::settings.contact_page') }}</label>
                <select name="contact_page_id" class="form-select">
                    <option value="">{{ __('settings::settings.no_page') }}</option>
                    @foreach($pages as $page)
                        <option value="{{ $page->id }}" @selected(old('contact_page_id', $settings->contact_page_id) == $page->id)>
                            {{ $page->title }} ({{ $page->slug }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="mb-4">
                <label class="form-label">{{ __('settings::settings.about_page') }}</label>
                <select name="about_page_id" class="form-select">
                    <option value="">{{ __('settings::settings.no_page') }}</option>
                    @foreach($pages as $page)
                        <option value="{{ $page->id }}" @selected(old('about_page_id', $settings->about_page_id) == $page->id)>
                            {{ $page->title }} ({{ $page->slug }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="mb-4">
                <label class="form-label">{{ __('settings::settings.blog_page') }}</label>
                <select name="blog_page_id" class="form-select">
                    <option value="">{{ __('settings::settings.no_page') }}</option>
                    @foreach($pages as $page)
                        <option value="{{ $page->id }}" @selected(old('blog_page_id', $settings->blog_page_id ?? null) == $page->id)>
                            {{ $page->title }} ({{ $page->slug }})
                        </option>
                    @endforeach
                </select>
                <small class="form-text text-muted">{{ __('settings::settings.blog_page_hint') }}</small>
            </div>
            <button type="submit" class="btn btn-primary">{{ __('settings::settings.save') }}</button>
            <a href="{{ route('admin.settings.index') }}" class="btn btn-light">{{ __('admin.settings') }}</a>
        </form>
    </div>
</div>
@endsection
