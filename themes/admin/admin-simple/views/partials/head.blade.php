<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('page-title', config('app.name')) - Admin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
/* Admin Simple – uvek učitan */
body { margin: 0; font-family: system-ui, -apple-system, sans-serif; min-height: 100vh; }
.sidebar { width: 250px; min-height: 100vh; background: #212529; color: #dee2e6; flex-shrink: 0; z-index: 1030; }
.sidebar .nav-link { color: #dee2e6 !important; padding: 0.6rem 1rem; border-radius: 0.25rem; margin: 0 0.5rem; display: block; }
.sidebar .nav-link:hover { color: #fff !important; background: rgba(255,255,255,0.1); }
.sidebar .nav-link.active { color: #fff !important; background: #0d6efd; }
.main-content { flex: 1; margin-left: 250px; min-height: 100vh; display: flex; flex-direction: column; background: #f8f9fa; }
.main-content .container-fluid { flex: 1; }
@media (max-width: 768px) { .sidebar { width: 100%; } .main-content { margin-left: 0; } }
</style>
@stack('styles')
</head>
