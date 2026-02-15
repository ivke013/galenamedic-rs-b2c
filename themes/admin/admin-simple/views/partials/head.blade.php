<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('page-title', config('app.name')) - Admin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
<style>
/* Magento 2 style admin */
body { margin: 0; font-family: system-ui, -apple-system, sans-serif; min-height: 100vh; }
/* Uska ikona traka (levo) */
.m2-nav-bar { width: 72px; min-height: 100vh; background: #363636; flex-shrink: 0; z-index: 1040; position: fixed; left: 0; top: 0; bottom: 0; display: flex; flex-direction: column; align-items: center; padding-top: 1rem; overflow-y: auto; }
.m2-nav-bar .m2-logo { width: 44px; height: 44px; background: #eb6702; color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 1.25rem; margin-bottom: 1.5rem; text-decoration: none; }
.m2-nav-bar .m2-nav-item { width: 72px; padding: 0.75rem 0; text-align: center; color: #fff; text-decoration: none; font-size: 0.65rem; text-transform: uppercase; letter-spacing: 0.03em; display: flex; flex-direction: column; align-items: center; gap: 0.35rem; border-left: 3px solid transparent; transition: background 0.15s; }
.m2-nav-bar .m2-nav-item:hover { background: #404040; color: #fff; }
.m2-nav-bar .m2-nav-item.active { background: #404040; border-left-color: #00b100; color: #fff; }
.m2-nav-bar .m2-nav-item i { font-size: 1.4rem; }
/* Slide-out sub-menu (Bootstrap Offcanvas) */
.m2-offcanvas { width: 280px !important; max-width: 90vw; background: #4a4a4a; }
.m2-offcanvas .offcanvas-header { border-bottom: 1px solid #5a5a5a; padding: 1rem 1.25rem; }
.m2-offcanvas .offcanvas-title { color: #fff; font-size: 1.1rem; font-weight: 600; }
.m2-offcanvas .btn-close { filter: invert(1); opacity: 0.8; }
.m2-offcanvas .offcanvas-body { padding: 0; }
.m2-offcanvas .offcanvas-body a { display: block; padding: 0.65rem 1.25rem; color: #fff; text-decoration: none; font-size: 0.95rem; border: none; }
.m2-offcanvas .offcanvas-body a:hover { background: rgba(255,255,255,0.08); color: #fff; }
.m2-offcanvas .offcanvas-body a.active { background: rgba(0,177,0,0.25); color: #fff; }
/* Glavni sadržaj */
.main-content { flex: 1; margin-left: 72px; min-height: 100vh; display: flex; flex-direction: column; background: #fff; }
.main-content .container-fluid { flex: 1; }
@media (max-width: 768px) { .m2-nav-bar { width: 100%; height: auto; flex-direction: row; flex-wrap: wrap; padding: 0.5rem; } .main-content { margin-left: 0; margin-top: 60px; } }
</style>
@stack('styles')
</head>
