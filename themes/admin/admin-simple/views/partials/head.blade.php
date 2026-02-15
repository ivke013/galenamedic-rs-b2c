<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('page-title', config('app.name')) - Admin</title>
<link rel="icon" href="{{ asset('admin-default/assets/media/logos/default-small.svg') }}" type="image/svg+xml">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.11.0/font/bootstrap-icons.min.css" rel="stylesheet" crossorigin="anonymous">
<style>
/* Magento 2 style admin – manji fontovi, 62.5% base */
html { font-size: 62.5%; }
body { margin: 0; font-family: 'Open Sans','Helvetica Neue',Helvetica,Arial,sans-serif; min-height: 100vh; font-size: 1.4rem; }
.d-flex > .main-content { flex: 1; margin-left: 5.5rem !important; min-height: 100vh; display: flex; flex-direction: column; background: #f5f5f5; }

/* menu-wrapper: uska traka samo ikone (Magento) */
.menu-wrapper { width: 5.5rem; min-height: 100vh; background: #373330; position: fixed; left: 0; top: 0; bottom: 0; z-index: 700; display: flex; flex-direction: column; overflow-y: auto; }
.menu-wrapper .logo { width: 5.5rem; height: 5.5rem; display: flex; align-items: center; justify-content: center; padding: 1rem 0; text-decoration: none; flex-shrink: 0; }
.menu-wrapper .logo:hover .logo-img { filter: brightness(1.1); }
.menu-wrapper .logo-img { width: 3.5rem; height: 4.1rem; object-fit: contain; transition: filter .2s; }
.menu-wrapper .logo-magento-m { width: 3.2rem; height: 3.2rem; }
.menu-wrapper .logo-fallback { display: none; }

/* admin__menu – samo ikone, ceo red klikabilan */
.admin__menu { flex: 1; padding: 0; }
.admin__menu #nav { list-style: none; margin: 0; padding: 0; }
.admin__menu #nav > li { margin: 0; display: block; border-bottom: 1px solid #514d49; }
.admin__menu #nav > li:first-child { border-top: 1px solid #736963; }
.admin__menu #nav > li > a { display: flex; align-items: center; justify-content: center; width: 100%; min-height: 5rem; padding: 0.8rem; color: #f7f3eb; text-decoration: none; border-left: 4px solid transparent; transition: background .1s, color .1s; cursor: pointer; }
.admin__menu #nav > li > a i.bi { font-size: 2rem; display: inline-block; font-style: normal; font-variant: normal; }
.admin__menu #nav > li > a:hover { background: #4a4542; color: #f7f3eb; }
.admin__menu #nav > li._active > a { background: #fff; color: #514d49; border-left-color: #eb5202; }

/* Submenu drawer – pored menu-wrapper (Magento) */
.admin__menu .submenu { display: none; position: fixed; left: 5.5rem; top: 0; bottom: 0; width: 28rem; min-width: 23.8rem; max-width: calc(100vw - 5.5rem); background: #4a4542; z-index: 697; flex-direction: column; box-shadow: 0 0 3px #000; overflow-y: auto; padding: 2rem 0 0; }
.admin__menu .submenu.show { display: flex; }
.admin__menu .submenu .submenu-title { display: block; padding: 0 3rem 4.2rem 3rem; margin: 0; color: #fff; font-size: 1.6rem; font-weight: 600; }
.admin__menu .submenu .action-close { position: absolute; top: 0; right: 0; padding: 1.6rem 2rem; color: #a79d95; text-decoration: none; display: flex; align-items: center; justify-content: center; }
.admin__menu .submenu .action-close::before { content: '\2715'; font-size: 1.4rem; }
.admin__menu .submenu .action-close:hover { color: #fff; }
.admin__menu .submenu ul { list-style: none; margin: 0 1.5rem; padding: 0; }
.admin__menu .submenu ul a { display: block; padding: 1rem 1.5rem; color: #fcfcfc; text-decoration: none; font-size: 1.3rem; transition: background .1s; }
.admin__menu .submenu ul a:hover { background: #403934; color: #fcfcfc; }
.admin__menu .submenu ul a._active { background: rgba(0,177,0,0.2); color: #fff; }

/* Header i sadržaj – umereni fontovi */
.main-content h1, .main-content .navbar-brand { font-size: 1.5rem; font-weight: 600; }
.main-content .nav-link, .main-content .btn-link { font-size: 1.3rem; }
.main-content { font-size: 1.3rem; }

@media (max-width: 768px) {
    .menu-wrapper { width: 100%; height: auto; min-height: auto; flex-direction: row; flex-wrap: wrap; position: relative; }
    .menu-wrapper .logo { width: auto; height: auto; padding: 0.5rem 1rem; }
    .admin__menu #nav { display: flex; flex-wrap: wrap; }
    .admin__menu #nav > li > a { min-height: auto; padding: 0.5rem 1rem; }
    .admin__menu .submenu { left: 0; top: auto; width: 100%; max-width: 100%; }
    .d-flex > .main-content { margin-left: 0 !important; margin-top: 56px; }
}
</style>
@stack('styles')
</head>
