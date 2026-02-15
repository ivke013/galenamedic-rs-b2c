<header class="navbar navbar-expand navbar-light bg-white border-bottom px-4 shadow-sm">
    <div class="container-fluid">
        @hasSection('toolbar')
        <div class="navbar-nav me-auto">
            @yield('toolbar')
        </div>
        @else
        <h1 class="navbar-brand mb-0">@yield('page-title', __('admin.dashboard'))</h1>
        @endif
        <div class="navbar-nav ms-auto">
            <a class="nav-link" href="{{ url('/') }}" target="_blank">{{ __('admin.view_site', [], 'View site') }}</a>
            <form action="{{ route('logout') }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-link nav-link">{{ __('admin.logout', [], 'Logout') }}</button>
            </form>
        </div>
    </div>
</header>
