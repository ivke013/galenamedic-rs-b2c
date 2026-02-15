<aside class="sidebar position-fixed top-0 start-0 bottom-0 overflow-auto">
    <div class="p-3 border-bottom border-dark">
        <a href="{{ route('dashboard') }}" class="text-white text-decoration-none fw-bold">{{ config('app.name') }}</a>
    </div>
    @auth
    <div class="p-3 small border-bottom border-dark">
        <div class="text-white">{{ Auth::user()->name ?? 'User' }}</div>
        <div class="text-secondary">{{ Auth::user()->email ?? '' }}</div>
    </div>
    @endauth
    <nav class="nav flex-column py-3 px-2">
        @include('partials.menu')
    </nav>
</aside>
