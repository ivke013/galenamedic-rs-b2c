{{-- WHMCS-style sidebar – samo presentation layer, ista logika/rute/permissions --}}
@push('styles')
<link href="{{ asset('admin-default/assets/css/admin-sidebar.css') }}" rel="stylesheet" type="text/css" />
@endpush
<aside class="admin-sidebar" id="kt_aside">
	<div class="sidebar-logo">
		<a href="{{ route('dashboard') }}" class="sidebar-logo-link">
			<img src="{{ asset('admin-default/assets/img/vortex-logo.png') }}" alt="{{ config('app.name') }}" class="sidebar-logo-img">
		</a>
	</div>
	<div class="sidebar-search">
		<input type="text" class="sidebar-search-input" placeholder="Menu Search …" data-role="search" aria-label="Menu Search">
		<i class="ki-duotone ki-magnifier sidebar-search-icon"><span class="path1"></span><span class="path2"></span></i>
	</div>
	<nav class="sidebar-nav">
		<ul class="sidebar-menu" data-role="menu">
			{{-- Dashboards --}}
			<li class="menu-item has-children {{ request()->routeIs('dashboard') ? 'is-open' : '' }}" data-menu-id="dashboards">
				<div class="menu-link" data-role="label">
					<span class="menu-icon"><i class="ki-duotone ki-chart-simple fs-2"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span></i></span>
					<span class="menu-title">Dashboards</span>
					<button type="button" class="menu-toggle" data-role="toggle" aria-expanded="{{ request()->routeIs('dashboard') ? 'true' : 'false' }}" aria-label="Toggle submenu"><span class="chevron"></span></button>
				</div>
				<ul class="sidebar-submenu">
					<li class="menu-item">
						<a class="menu-link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}" href="{{ route('dashboard') }}">
							<span class="menu-icon"><i class="ki-duotone ki-home-2 fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label">Default</span>
						</a>
					</li>
				</ul>
			</li>
			{{-- Catalog --}}
			<li class="menu-item has-children {{ request()->is('admin/catalog*') ? 'is-open' : '' }}" data-menu-id="catalog">
				<div class="menu-link" data-role="label">
					<span class="menu-icon"><i class="ki-duotone ki-shop fs-2"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span></i></span>
					<span class="menu-title">{{ __('admin.catalog') }}</span>
					@php $catalogBadge = ($pending_questions_count ?? 0) + ($pending_reviews_count ?? 0); @endphp
					@if($catalogBadge > 0)
						<span class="menu-badge">{{ min($catalogBadge, 99) }}</span>
					@endif
					<button type="button" class="menu-toggle" data-role="toggle" aria-expanded="{{ request()->is('admin/catalog*') ? 'true' : 'false' }}" aria-label="Toggle submenu"><span class="chevron"></span></button>
				</div>
				<ul class="sidebar-submenu">
					<li class="menu-item">
						<a class="menu-link {{ request()->is('admin/catalog/products*') ? 'is-active' : '' }}" href="{{ route('catalog.products.index') }}">
							<span class="menu-icon"><i class="ki-duotone ki-abstract-26 fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label">{{ __('admin.products') }}</span>
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link {{ request()->is('admin/catalog/brands*') ? 'is-active' : '' }}" href="{{ route('catalog.brands.index') }}">
							<span class="menu-icon"><i class="ki-duotone ki-flag fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label">{{ __('admin.brands') }}</span>
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link {{ request()->is('admin/catalog/suppliers*') ? 'is-active' : '' }}" href="{{ route('catalog.suppliers.index') }}">
							<span class="menu-icon"><i class="ki-duotone ki-address-book fs-6"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i></span>
							<span class="menu-title" data-role="label">{{ __('admin.suppliers') }}</span>
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link {{ request()->is('admin/catalog/categories*') ? 'is-active' : '' }}" href="{{ route('catalog.categories.index') }}">
							<span class="menu-icon"><i class="ki-duotone ki-category fs-6"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span></i></span>
							<span class="menu-title" data-role="label">{{ __('admin.categories') }}</span>
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link {{ request()->is('admin/catalog/attributes*') ? 'is-active' : '' }}" href="{{ route('catalog.attributes.index') }}">
							<span class="menu-icon"><i class="ki-duotone ki-slider-horizontal fs-6"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i></span>
							<span class="menu-title" data-role="label">{{ __('admin.attributes') }}</span>
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link {{ request()->is('admin/catalog/questions*') ? 'is-active' : '' }}" href="{{ route('catalog.questions.index') }}">
							<span class="menu-icon"><i class="ki-duotone ki-message-question fs-6"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i></span>
							<span class="menu-title" data-role="label">{{ __('admin.product_questions') }}</span>
							@if(($pending_questions_count ?? 0) > 0)
								<span class="menu-badge">{{ min($pending_questions_count, 99) }}</span>
							@endif
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link {{ request()->is('admin/reviews*') && !request()->is('admin/reviews/invitations*') ? 'is-active' : '' }}" href="{{ route('reviews.index') }}">
							<span class="menu-icon"><i class="ki-duotone ki-star fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label">{{ __('admin.reviews') }}</span>
							@if(($pending_reviews_count ?? 0) > 0)
								<span class="menu-badge">{{ min($pending_reviews_count, 99) }}</span>
							@endif
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link {{ request()->is('admin/reviews/invitations*') ? 'is-active' : '' }}" href="{{ route('reviews.invitations.index') }}">
							<span class="menu-icon"><i class="ki-duotone ki-sms fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label">{{ __('reviews::invitation.invitations') }}</span>
						</a>
					</li>
				</ul>
			</li>
			{{-- CMS --}}
			<li class="menu-item has-children {{ request()->is('admin/cms*') ? 'is-open' : '' }}" data-menu-id="cms">
				<div class="menu-link" data-role="label">
					<span class="menu-icon"><i class="ki-duotone ki-document fs-2"><span class="path1"></span><span class="path2"></span></i></span>
					<span class="menu-title">{{ __('cms::cms.content') }}</span>
					<button type="button" class="menu-toggle" data-role="toggle" aria-expanded="{{ request()->is('admin/cms*') ? 'true' : 'false' }}" aria-label="Toggle submenu"><span class="chevron"></span></button>
				</div>
				<ul class="sidebar-submenu">
					<li class="menu-item">
						<a class="menu-link {{ request()->is('admin/cms/pages*') ? 'is-active' : '' }}" href="{{ route('cms.admin.pages.index') }}">
							<span class="menu-icon"><i class="ki-duotone ki-document fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label">{{ __('cms::cms.pages') }}</span>
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link {{ request()->is('admin/cms/blocks*') ? 'is-active' : '' }}" href="{{ route('cms.admin.blocks.index') }}">
							<span class="menu-icon"><i class="ki-duotone ki-element-7 fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label">{{ __('cms::cms.blocks') }}</span>
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link {{ request()->is('admin/cms/menus*') ? 'is-active' : '' }}" href="{{ route('cms.admin.menus.index') }}">
							<span class="menu-icon"><i class="ki-duotone ki-row-horizontal fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label">{{ __('cms::cms.menus') }}</span>
						</a>
					</li>
					@can('cms.blog.view')
					<li class="menu-item">
						<a class="menu-link {{ request()->is('admin/cms/blog/posts*') ? 'is-active' : '' }}" href="{{ route('cms.admin.blog.posts.index') }}">
							<span class="menu-icon"><i class="ki-duotone ki-notepad fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label">{{ __('cms::blog.blog') }}</span>
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link {{ request()->is('admin/cms/blog/categories*') ? 'is-active' : '' }}" href="{{ route('cms.admin.blog.categories.index') }}">
							<span class="menu-icon"><i class="ki-duotone ki-folder fs-6"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i></span>
							<span class="menu-title" data-role="label">{{ __('cms::blog.categories') }}</span>
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link {{ request()->is('admin/cms/blog/tags*') ? 'is-active' : '' }}" href="{{ route('cms.admin.blog.tags.index') }}">
							<span class="menu-icon"><i class="ki-duotone ki-tag fs-6"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i></span>
							<span class="menu-title" data-role="label">{{ __('cms::blog.tags') }}</span>
						</a>
					</li>
					@endcan
				</ul>
			</li>
			@canany(['orders.view', 'customers.view'])
			{{-- Sales --}}
			<li class="menu-item has-children {{ request()->is('admin/orders*') || request()->is('admin/customers*') || request()->is('admin/rma*') ? 'is-open' : '' }}" data-menu-id="sales">
				<div class="menu-link" data-role="label">
					<span class="menu-icon"><i class="ki-duotone ki-basket fs-2"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span></i></span>
					<span class="menu-title">{{ __('admin.sales') }}</span>
					@if(($new_orders_count ?? 0) > 0)
						<span class="menu-badge">{{ min($new_orders_count, 99) }}</span>
					@endif
					<button type="button" class="menu-toggle" data-role="toggle" aria-expanded="{{ request()->is('admin/orders*') || request()->is('admin/customers*') ? 'true' : 'false' }}" aria-label="Toggle submenu"><span class="chevron"></span></button>
				</div>
				<ul class="sidebar-submenu">
					@can('orders.view')
					<li class="menu-item">
						<a class="menu-link {{ request()->is('admin/orders') || (request()->is('admin/orders/*') && !request()->is('admin/orders/invoices*') && !request()->is('admin/orders/shipments*') && !request()->is('admin/orders/credit-memos*')) ? 'is-active' : '' }}" href="{{ route('orders.admin.index') }}">
							<span class="menu-icon"><i class="ki-duotone ki-basket fs-6"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span></i></span>
							<span class="menu-title" data-role="label">{{ __('admin.orders') }}</span>
							@if(($new_orders_count ?? 0) > 0)
								<span class="menu-badge">{{ min($new_orders_count, 99) }}</span>
							@endif
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link {{ request()->is('admin/orders/invoices*') ? 'is-active' : '' }}" href="{{ route('orders.admin.invoices.index') }}">
							<span class="menu-icon"><i class="ki-duotone ki-bill fs-6"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span><span class="path6"></span></i></span>
							<span class="menu-title" data-role="label">{{ __('admin.invoices') }}</span>
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link {{ request()->is('admin/orders/shipments*') ? 'is-active' : '' }}" href="{{ route('orders.admin.shipments.index') }}">
							<span class="menu-icon"><i class="ki-duotone ki-delivery fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label">{{ __('admin.shipments') }}</span>
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link {{ request()->is('admin/orders/credit-memos*') ? 'is-active' : '' }}" href="{{ route('orders.admin.credit-memos.index') }}">
							<span class="menu-icon"><i class="ki-duotone ki-document fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label">{{ __('orders::orders.credit_memos') }}</span>
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link {{ request()->is('admin/rma*') ? 'is-active' : '' }}" href="{{ route('rma.admin.index') }}">
							<span class="menu-icon"><i class="ki-duotone ki-arrow-left fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label">{{ __('rma::rma.rma') }}</span>
						</a>
					</li>
					@endcan
					<li class="menu-item">
						<a class="menu-link {{ request()->is('admin/customers*') ? 'is-active' : '' }}" href="{{ route('customers.admin.index') }}">
							<span class="menu-icon"><i class="ki-duotone ki-profile-circle fs-6"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i></span>
							<span class="menu-title" data-role="label">{{ __('admin.customers') }}</span>
						</a>
					</li>
				</ul>
			</li>
			@endcanany
			@can('inventory.view')
			{{-- Inventory --}}
			<li class="menu-item has-children {{ request()->is('admin/inventory*') ? 'is-open' : '' }}" data-menu-id="inventory">
				<div class="menu-link" data-role="label">
					<span class="menu-icon"><i class="ki-duotone ki-package fs-2"><span class="path1"></span><span class="path2"></span></i></span>
					<span class="menu-title">{{ __('inventory::inventory.inventory') }}</span>
					@if(($pending_replenishments_count ?? 0) > 0)
						<span class="menu-badge">{{ min($pending_replenishments_count, 99) }}</span>
					@endif
					<button type="button" class="menu-toggle" data-role="toggle" aria-expanded="{{ request()->is('admin/inventory*') ? 'true' : 'false' }}" aria-label="Toggle submenu"><span class="chevron"></span></button>
				</div>
				<ul class="sidebar-submenu">
					<li class="menu-item">
						<a class="menu-link {{ request()->routeIs('inventory.admin.warehouses.*') ? 'is-active' : '' }}" href="{{ route('inventory.admin.warehouses.index') }}">
							<span class="menu-icon"><i class="ki-duotone ki-home-2 fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label">{{ __('inventory::inventory.warehouses') }}</span>
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link {{ request()->routeIs('inventory.admin.stock.*') ? 'is-active' : '' }}" href="{{ route('inventory.admin.stock.index') }}">
							<span class="menu-icon"><i class="ki-duotone ki-chart-line-up fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label">{{ __('inventory::inventory.stock') }}</span>
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link {{ request()->routeIs('inventory.admin.movements.*') ? 'is-active' : '' }}" href="{{ route('inventory.admin.movements.index') }}">
							<span class="menu-icon"><i class="ki-duotone ki-arrow-right-left fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label">{{ __('inventory::inventory.movements') }}</span>
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link {{ request()->routeIs('inventory.admin.transfers.*') ? 'is-active' : '' }}" href="{{ route('inventory.admin.transfers.index') }}">
							<span class="menu-icon"><i class="ki-duotone ki-arrow-right-left fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label">{{ __('inventory::inventory.transfers') }}</span>
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link {{ request()->routeIs('inventory.admin.reservations.*') ? 'is-active' : '' }}" href="{{ route('inventory.admin.reservations.index') }}">
							<span class="menu-icon"><i class="ki-duotone ki-lock fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label">{{ __('inventory::inventory.reservations') }}</span>
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link {{ request()->routeIs('inventory.admin.adjustments.*') ? 'is-active' : '' }}" href="{{ route('inventory.admin.adjustments.index') }}">
							<span class="menu-icon"><i class="ki-duotone ki-setting-2 fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label">{{ __('inventory::inventory.adjustments') }}</span>
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link {{ request()->routeIs('inventory.admin.replenishments.*') ? 'is-active' : '' }}" href="{{ route('inventory.admin.replenishments.index') }}">
							<span class="menu-icon"><i class="ki-duotone ki-arrow-up fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label">{{ __('inventory::inventory.replenishments') }}</span>
							@if(($pending_replenishments_count ?? 0) > 0)
								<span class="menu-badge">{{ min($pending_replenishments_count, 99) }}</span>
							@endif
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link {{ request()->routeIs('inventory.admin.order-by-supplier.*') ? 'is-active' : '' }}" href="{{ route('inventory.admin.order-by-supplier.index') }}">
							<span class="menu-icon"><i class="ki-duotone ki-truck fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label">{{ __('inventory::inventory.order_by_supplier') }}</span>
							@if(($pending_replenishments_count ?? 0) > 0)
								<span class="menu-badge">{{ min($pending_replenishments_count, 99) }}</span>
							@endif
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link {{ request()->routeIs('inventory.admin.reports.*') ? 'is-active' : '' }}" href="{{ route('inventory.admin.reports.index') }}">
							<span class="menu-icon"><i class="ki-duotone ki-chart-simple fs-6"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span></i></span>
							<span class="menu-title" data-role="label">{{ __('inventory::inventory.reports') }}</span>
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link {{ request()->routeIs('inventory.admin.settings.*') ? 'is-active' : '' }}" href="{{ route('inventory.admin.settings.index') }}">
							<span class="menu-icon"><i class="ki-duotone ki-setting-2 fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label">{{ __('inventory::inventory.settings') }}</span>
						</a>
					</li>
				</ul>
			</li>
			@endcan
			{{-- Media --}}
			<li class="menu-item">
				<a class="menu-link {{ request()->is('admin/media*') ? 'is-active' : '' }}" href="{{ route('media.index') }}">
					<span class="menu-icon"><i class="ki-duotone ki-picture fs-2"><span class="path1"></span><span class="path2"></span></i></span>
					<span class="menu-title" data-role="label">{{ __('admin.media') }}</span>
				</a>
			</li>
			@canany(['users.view', 'roles.view', 'permissions.view'])
			{{-- User Management --}}
			<li class="menu-item has-children {{ request()->is('admin/users*', 'admin/roles*', 'admin/permissions*') ? 'is-open' : '' }}" data-menu-id="users">
				<div class="menu-link" data-role="label">
					<span class="menu-icon"><i class="ki-duotone ki-people fs-2"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span></i></span>
					<span class="menu-title">{{ __('admin.user_management') }}</span>
					<button type="button" class="menu-toggle" data-role="toggle" aria-expanded="{{ request()->is('admin/users*', 'admin/roles*', 'admin/permissions*') ? 'true' : 'false' }}" aria-label="Toggle submenu"><span class="chevron"></span></button>
				</div>
				<ul class="sidebar-submenu">
					@can('users.view')
					<li class="menu-item">
						<a class="menu-link {{ request()->is('admin/users*') ? 'is-active' : '' }}" href="{{ route('admin.users.index') }}">
							<span class="menu-icon"><i class="ki-duotone ki-user fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label">{{ __('admin.users') }}</span>
						</a>
					</li>
					@endcan
					@can('roles.view')
					<li class="menu-item">
						<a class="menu-link {{ request()->is('admin/roles*') ? 'is-active' : '' }}" href="{{ route('admin.roles.index') }}">
							<span class="menu-icon"><i class="ki-duotone ki-security-user fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label">{{ __('admin.roles') }}</span>
						</a>
					</li>
					@endcan
					@can('permissions.view')
					<li class="menu-item">
						<a class="menu-link {{ request()->is('admin/permissions*') ? 'is-active' : '' }}" href="{{ route('admin.permissions.index') }}">
							<span class="menu-icon"><i class="ki-duotone ki-shield-tick fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label">{{ __('admin.permissions') }}</span>
						</a>
					</li>
					@endcan
				</ul>
			</li>
			@endcanany
			@can('stores.view')
			{{-- Stores --}}
			<li class="menu-item">
				<a class="menu-link {{ request()->is('admin/stores*') ? 'is-active' : '' }}" href="{{ route('admin.stores.index') }}">
					<span class="menu-icon"><i class="ki-duotone ki-shop fs-2"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span></i></span>
					<span class="menu-title" data-role="label">{{ __('store::store.stores') }}</span>
				</a>
			</li>
			@endcan
			@can('themes.manage')
			{{-- Appearance --}}
			<li class="menu-item has-children {{ request()->is('admin/themes*') ? 'is-open' : '' }}" data-menu-id="themes">
				<div class="menu-link" data-role="label">
					<span class="menu-icon"><i class="ki-duotone ki-paintbucket fs-2"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i></span>
					<span class="menu-title">{{ __('theme::theme.appearance') }}</span>
					<button type="button" class="menu-toggle" data-role="toggle" aria-expanded="{{ request()->is('admin/themes*') ? 'true' : 'false' }}" aria-label="Toggle submenu"><span class="chevron"></span></button>
				</div>
				<ul class="sidebar-submenu">
					<li class="menu-item">
						<a class="menu-link {{ request()->routeIs('admin.themes.index') ? 'is-active' : '' }}" href="{{ route('admin.themes.index') }}">
							<span class="menu-icon"><i class="ki-duotone ki-color-swatch fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label">{{ __('theme::theme.themes') }}</span>
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link {{ request()->routeIs('admin.themes.create') ? 'is-active' : '' }}" href="{{ route('admin.themes.create') }}">
							<span class="menu-icon"><i class="ki-duotone ki-plus-square fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label">{{ __('theme::theme.add_theme') }}</span>
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link {{ request()->routeIs('admin.themes.create-from-skeleton') ? 'is-active' : '' }}" href="{{ route('admin.themes.create-from-skeleton') }}">
							<span class="menu-icon"><i class="ki-duotone ki-rocket fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label">{{ __('theme::theme.create_from_skeleton') }}</span>
						</a>
					</li>
				</ul>
			</li>
			@endcan
			@canany(['settings.localization.*', 'settings.notifications.*', 'settings.contact.*', 'settings.page_assignment.*', 'settings.payments.*', 'settings.seo.*', 'settings.shipping.*', 'settings.redirects.*', 'seo.sitemap.view'])
			{{-- Settings --}}
			<li class="menu-item has-children {{ request()->routeIs('admin.settings*') ? 'is-open' : '' }}" data-menu-id="settings">
				<div class="menu-link" data-role="label">
					<span class="menu-icon"><i class="ki-duotone ki-setting-2 fs-2"><span class="path1"></span><span class="path2"></span></i></span>
					<span class="menu-title">{{ __('settings::settings.page_title') }}</span>
					<button type="button" class="menu-toggle" data-role="toggle" aria-expanded="{{ request()->routeIs('admin.settings*') ? 'true' : 'false' }}" aria-label="Toggle submenu"><span class="chevron"></span></button>
				</div>
				<ul class="sidebar-submenu">
					<li class="menu-item">
						<a class="menu-link {{ request()->routeIs('admin.settings.index') ? 'is-active' : '' }}" href="{{ route('admin.settings.index') }}">
							<span class="menu-icon"><i class="ki-duotone ki-setting-2 fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label">{{ __('settings::settings.overview') }}</span>
						</a>
					</li>
					@can('settings.localization.*')
					<li class="menu-item">
						<a class="menu-link {{ request()->routeIs('admin.settings.localization.*') ? 'is-active' : '' }}" href="{{ route('admin.settings.localization.index') }}">
							<span class="menu-icon"><i class="ki-duotone ki-globe fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label">{{ __('settings::settings.localization') }}</span>
						</a>
					</li>
					@endcan
					@can('settings.notifications.*')
					<li class="menu-item">
						<a class="menu-link {{ request()->routeIs('admin.settings.notifications.*') ? 'is-active' : '' }}" href="{{ route('admin.settings.notifications.index') }}">
							<span class="menu-icon"><i class="ki-duotone ki-notification-on fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label">{{ __('settings::settings.notifications') }}</span>
						</a>
					</li>
					@endcan
					@can('settings.contact.*')
					<li class="menu-item">
						<a class="menu-link {{ request()->routeIs('admin.settings.contact.*') ? 'is-active' : '' }}" href="{{ route('admin.settings.contact.index') }}">
							<span class="menu-icon"><i class="ki-duotone ki-phone fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label">{{ __('settings::settings.contact') }}</span>
						</a>
					</li>
					@endcan
					@can('settings.page_assignment.*')
					<li class="menu-item">
						<a class="menu-link {{ request()->routeIs('admin.settings.page-assignment.*') ? 'is-active' : '' }}" href="{{ route('admin.settings.page-assignment.index') }}">
							<span class="menu-icon"><i class="ki-duotone ki-document fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label">{{ __('settings::settings.page_assignment') }}</span>
						</a>
					</li>
					@endcan
					@can('settings.payments.*')
					<li class="menu-item">
						<a class="menu-link {{ request()->routeIs('admin.settings.payments.*') ? 'is-active' : '' }}" href="{{ route('admin.settings.payments.index') }}">
							<span class="menu-icon"><i class="ki-duotone ki-wallet fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label">{{ __('settings::settings.payments') }}</span>
						</a>
					</li>
					@endcan
					@can('settings.seo.*')
					<li class="menu-item">
						<a class="menu-link {{ request()->routeIs('admin.settings.seo.*') ? 'is-active' : '' }}" href="{{ route('admin.settings.seo.index') }}">
							<span class="menu-icon"><i class="ki-duotone ki-search-list fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label">{{ __('settings::settings.seo') }}</span>
						</a>
					</li>
					@endcan
					@can('settings.shipping.*')
					<li class="menu-item">
						<a class="menu-link {{ request()->routeIs('admin.settings.shipping.*') ? 'is-active' : '' }}" href="{{ route('admin.settings.shipping.index') }}">
							<span class="menu-icon"><i class="ki-duotone ki-delivery fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label">{{ __('settings::settings.shipping') }}</span>
						</a>
					</li>
					@endcan
					@can('settings.redirects.*')
					<li class="menu-item">
						<a class="menu-link {{ request()->routeIs('admin.settings.redirects.*') ? 'is-active' : '' }}" href="{{ route('admin.settings.redirects.index') }}">
							<span class="menu-icon"><i class="ki-duotone ki-switch fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label">{{ __('settings::settings.redirects') }}</span>
						</a>
					</li>
					@endcan
					@can('seo.sitemap.view')
					<li class="menu-item">
						<a class="menu-link {{ request()->routeIs('admin.settings.sitemap.*') ? 'is-active' : '' }}" href="{{ route('admin.settings.sitemap.index') }}">
							<span class="menu-icon"><i class="ki-duotone ki-map fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label">{{ __('cms::cms.sitemap') }}</span>
						</a>
					</li>
					@endcan
				</ul>
			</li>
			@endcanany
		</ul>
	</nav>
</aside>
@push('scripts')
<script src="{{ asset('admin-default/assets/js/admin-sidebar.js') }}"></script>
@endpush
