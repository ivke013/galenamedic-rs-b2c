<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
@include('partials.head')
<body>
<div class="d-flex">
    @include('partials.aside')
    <div class="main-content flex-grow-1 d-flex flex-column">
        @include('partials.header')
        @if(session()->has('impersonate:original_user_id'))
        <div class="alert alert-warning mb-0 rounded-0" role="alert">
            {{ __('usermanager::usermanager.impersonating', ['name' => auth()->user()?->name ?? '']) }}
            <form action="{{ route('admin.users.leave-impersonation') }}" method="POST" class="d-inline ms-2">
                @csrf
                <button type="submit" class="btn btn-sm btn-warning">{{ __('usermanager::usermanager.impersonate_leave') }}</button>
            </form>
        </div>
        @endif
        <div id="kt_content_container" class="container-fluid py-4" style="min-height: 60vh;">
            @include('partials.sitemap-tip')
            <template id="sitemap-tip-template">@include('partials.sitemap-tip-inner')</template>
            @yield('content')
        </div>
        @include('partials.footer')
    </div>
</div>
@include('partials.scripts')
@stack('scripts')
</body>
</html>
