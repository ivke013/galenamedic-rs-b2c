@push('styles')
<link href="{{ asset('admin-default/assets/css/menu-dark-theme.css') }}" rel="stylesheet" type="text/css" />
@endpush
<!--begin::Menu-->
<div class="menu menu-column menu-title-gray-800 menu-state-title-primary menu-state-icon-primary menu-state-bullet-primary menu-arrow-gray-500" id="#kt_aside_menu" data-kt-menu="true">
	<!--begin:Menu item-->
	<div data-kt-menu-trigger="click" class="menu-item {{ request()->routeIs('dashboard') ? 'here show' : '' }} menu-accordion">
		<!--begin:Menu link-->
		<span class="menu-link">
			<span class="menu-icon">
				<i class="ki-duotone ki-chart-simple fs-2">
					<span class="path1"></span>
					<span class="path2"></span>
					<span class="path3"></span>
					<span class="path4"></span>
				</i>
			</span>
			<span class="menu-title">Dashboards</span>
			<span class="menu-arrow"></span>
		</span>
		<!--end:Menu link-->
		<!--begin:Menu sub-->
		<div class="menu-sub menu-sub-accordion">
			<!--begin:Menu item-->
			<div class="menu-item">
				<!--begin:Menu link-->
				<a class="menu-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
					<span class="menu-icon"><i class="ki-duotone ki-home-2 fs-6"><span class="path1"></span><span class="path2"></span></i></span>
					<span class="menu-title">Default</span>
				</a>
				<!--end:Menu link-->
			</div>
			<!--end:Menu item-->
		</div>
		<!--end:Menu sub-->
	</div>
	<!--end:Menu item-->
	<!--begin:Menu item - Katalog (dropdown: Proizvodi, Kategorije)-->
	<div data-kt-menu-trigger="click" class="menu-item {{ request()->is('admin/catalog*') ? 'here show' : '' }} menu-accordion">
		<span class="menu-link">
			<span class="menu-icon">
				<i class="ki-duotone ki-abstract-26 fs-2">
					<span class="path1"></span>
					<span class="path2"></span>
				</i>
			</span>
			<span class="menu-title">{{ __('admin.catalog') }}</span>
			<span class="menu-arrow"></span>
		</span>
		<div class="menu-sub menu-sub-accordion {{ request()->is('admin/catalog*') ? 'show' : '' }}">
			<div class="menu-item">
				<a class="menu-link {{ request()->is('admin/catalog/products*') ? 'active' : '' }}" href="{{ route('catalog.products.index') }}">
					<span class="menu-icon"><i class="ki-duotone ki-element-plus fs-6"><span class="path1"></span><span class="path2"></span></i></span>
					<span class="menu-title">{{ __('admin.products') }}</span>
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->is('admin/catalog/brands*') ? 'active' : '' }}" href="{{ route('catalog.brands.index') }}">
					<span class="menu-icon"><i class="ki-duotone ki-double-element fs-6"><span class="path1"></span><span class="path2"></span></i></span>
					<span class="menu-title">{{ __('admin.brands') }}</span>
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->is('admin/catalog/suppliers*') ? 'active' : '' }}" href="{{ route('catalog.suppliers.index') }}">
					<span class="menu-icon"><i class="ki-duotone ki-truck fs-6"><span class="path1"></span><span class="path2"></span></i></span>
					<span class="menu-title">{{ __('admin.suppliers') }}</span>
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->is('admin/catalog/categories*') ? 'active' : '' }}" href="{{ route('catalog.categories.index') }}">
					<span class="menu-icon"><i class="ki-duotone ki-category fs-6"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span></i></span>
					<span class="menu-title">{{ __('admin.categories') }}</span>
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->is('admin/catalog/attributes*') ? 'active' : '' }}" href="{{ route('catalog.attributes.index') }}">
					<span class="menu-icon"><i class="ki-duotone ki-element-11 fs-6"><span class="path1"></span><span class="path2"></span></i></span>
					<span class="menu-title">{{ __('admin.attributes') }}</span>
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->is('admin/catalog/questions*') ? 'active' : '' }}" href="{{ route('catalog.questions.index') }}">
					<span class="menu-icon"><i class="ki-duotone ki-message-question fs-6"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i></span>
					<span class="menu-title">{{ __('admin.product_questions') }}</span>
					@if(($pending_questions_count ?? 0) > 0)
						<span class="menu-badge">{{ min($pending_questions_count, 99) }}</span>
					@endif
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->is('admin/reviews*') && !request()->is('admin/reviews/invitations*') ? 'active' : '' }}" href="{{ route('reviews.index') }}">
					<span class="menu-icon"><i class="ki-duotone ki-star fs-6"><span class="path1"></span><span class="path2"></span></i></span>
					<span class="menu-title">{{ __('admin.reviews') }}</span>
					@if(($pending_reviews_count ?? 0) > 0)
						<span class="menu-badge">{{ min($pending_reviews_count, 99) }}</span>
					@endif
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->is('admin/reviews/invitations*') ? 'active' : '' }}" href="{{ route('reviews.invitations.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">{{ __('reviews::invitation.invitations') }}</span>
				</a>
			</div>
		</div>
	</div>
	<!--end:Menu item - Katalog-->
	<!--begin:Menu item - CMS (hardcoded)-->
	<div data-kt-menu-trigger="click" class="menu-item {{ request()->is('admin/cms*') ? 'here show' : '' }} menu-accordion">
		<span class="menu-link">
			<span class="menu-icon">
				<i class="ki-duotone ki-document fs-2">
					<span class="path1"></span>
					<span class="path2"></span>
				</i>
			</span>
			<span class="menu-title">{{ __('cms::cms.content') }}</span>
			<span class="menu-arrow"></span>
		</span>
		<div class="menu-sub menu-sub-accordion {{ request()->is('admin/cms*') ? 'show' : '' }}">
			<div class="menu-item">
				<a class="menu-link {{ request()->is('admin/cms/pages*') ? 'active' : '' }}" href="{{ route('cms.admin.pages.index') }}">
					<span class="menu-icon"><i class="ki-duotone ki-document fs-6"><span class="path1"></span><span class="path2"></span></i></span>
					<span class="menu-title">{{ __('cms::cms.pages') }}</span>
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->is('admin/cms/blocks*') ? 'active' : '' }}" href="{{ route('cms.admin.blocks.index') }}">
					<span class="menu-icon"><i class="ki-duotone ki-element-11 fs-6"><span class="path1"></span><span class="path2"></span></i></span>
					<span class="menu-title">{{ __('cms::cms.blocks') }}</span>
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->is('admin/cms/menus*') ? 'active' : '' }}" href="{{ route('cms.admin.menus.index') }}">
					<span class="menu-icon"><i class="ki-duotone ki-element-7 fs-6"><span class="path1"></span><span class="path2"></span></i></span>
					<span class="menu-title">{{ __('cms::cms.menus') }}</span>
				</a>
			</div>
			@can('cms.blog.view')
			<div class="menu-item">
				<a class="menu-link {{ request()->is('admin/cms/blog/posts*') ? 'active' : '' }}" href="{{ route('cms.admin.blog.posts.index') }}">
					<span class="menu-icon"><i class="ki-duotone ki-notepad fs-6"><span class="path1"></span><span class="path2"></span></i></span>
					<span class="menu-title">{{ __('cms::blog.blog') }}</span>
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->is('admin/cms/blog/categories*') ? 'active' : '' }}" href="{{ route('cms.admin.blog.categories.index') }}">
					<span class="menu-icon"><i class="ki-duotone ki-folder fs-6"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i></span>
					<span class="menu-title">{{ __('cms::blog.categories') }}</span>
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->is('admin/cms/blog/tags*') ? 'active' : '' }}" href="{{ route('cms.admin.blog.tags.index') }}">
					<span class="menu-icon"><i class="ki-duotone ki-tag fs-6"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i></span>
					<span class="menu-title">{{ __('cms::blog.tags') }}</span>
				</a>
			</div>
			@endcan
		</div>
	</div>
	<!--end:Menu item - CMS-->
	@canany(['orders.view', 'customers.view'])
	<!--begin:Menu item - Sales-->
	<div data-kt-menu-trigger="click" class="menu-item {{ request()->is('admin/orders*') || request()->is('admin/customers*') ? 'here show' : '' }} menu-accordion">
		<span class="menu-link">
			<span class="menu-icon">
				<i class="ki-duotone ki-basket fs-2">
					<span class="path1"></span>
					<span class="path2"></span>
					<span class="path3"></span>
					<span class="path4"></span>
				</i>
			</span>
			<span class="menu-title">{{ __('admin.sales') }}</span>
			<span class="menu-arrow"></span>
		</span>
		<div class="menu-sub menu-sub-accordion {{ request()->is('admin/orders*') || request()->is('admin/customers*') || request()->is('admin/rma*') ? 'show' : '' }}">
			@can('orders.view')
			<div class="menu-item">
				<a class="menu-link {{ request()->is('admin/orders') || (request()->is('admin/orders/*') && !request()->is('admin/orders/invoices*') && !request()->is('admin/orders/shipments*') && !request()->is('admin/orders/credit-memos*')) ? 'active' : '' }}" href="{{ route('orders.admin.index') }}">
					<span class="menu-icon"><i class="ki-duotone ki-basket fs-6"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span></i></span>
					<span class="menu-title">{{ __('admin.orders') }}</span>
					@if(($new_orders_count ?? 0) > 0)
						<span class="menu-badge">{{ min($new_orders_count, 99) }}</span>
					@endif
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->is('admin/orders/invoices*') ? 'active' : '' }}" href="{{ route('orders.admin.invoices.index') }}">
					<span class="menu-icon"><i class="ki-duotone ki-document fs-6"><span class="path1"></span><span class="path2"></span></i></span>
					<span class="menu-title">{{ __('admin.invoices') }}</span>
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->is('admin/orders/shipments*') ? 'active' : '' }}" href="{{ route('orders.admin.shipments.index') }}">
					<span class="menu-icon"><i class="ki-duotone ki-delivery fs-6"><span class="path1"></span><span class="path2"></span></i></span>
					<span class="menu-title">{{ __('admin.shipments') }}</span>
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->is('admin/orders/credit-memos*') ? 'active' : '' }}" href="{{ route('orders.admin.credit-memos.index') }}">
					<span class="menu-icon"><i class="ki-duotone ki-document fs-6"><span class="path1"></span><span class="path2"></span></i></span>
					<span class="menu-title">{{ __('orders::orders.credit_memos') }}</span>
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->is('admin/rma*') ? 'active' : '' }}" href="{{ route('rma.admin.index') }}">
					<span class="menu-icon"><i class="ki-duotone ki-arrow-left fs-6"><span class="path1"></span><span class="path2"></span></i></span>
					<span class="menu-title">{{ __('rma::rma.rma') }}</span>
				</a>
			</div>
			@endcan
			<div class="menu-item">
				<a class="menu-link {{ request()->is('admin/customers*') ? 'active' : '' }}" href="{{ route('customers.admin.index') }}">
					<span class="menu-icon">
						<i class="ki-duotone ki-user fs-6">
							<span class="path1"></span>
							<span class="path2"></span>
						</i>
					</span>
					<span class="menu-title">{{ __('admin.customers') }}</span>
				</a>
			</div>
		</div>
	</div>
	<!--end:Menu item - Sales-->
	@endcanany
	<!--begin:Menu item - Inventory-->
	@can('inventory.view')
	<div data-kt-menu-trigger="click" class="menu-item {{ request()->is('admin/inventory*') ? 'here show' : '' }} menu-accordion">
		<span class="menu-link">
			<span class="menu-icon">
				<i class="ki-duotone ki-package fs-2">
					<span class="path1"></span>
					<span class="path2"></span>
				</i>
			</span>
			<span class="menu-title">{{ __('inventory::inventory.inventory') }}</span>
			<span class="menu-arrow"></span>
		</span>
		<div class="menu-sub menu-sub-accordion {{ request()->is('admin/inventory*') ? 'show' : '' }}">
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('inventory.admin.warehouses.*') ? 'active' : '' }}" href="{{ route('inventory.admin.warehouses.index') }}">
					<span class="menu-icon"><i class="ki-duotone ki-home-2 fs-6"><span class="path1"></span><span class="path2"></span></i></span>
					<span class="menu-title">{{ __('inventory::inventory.warehouses') }}</span>
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('inventory.admin.stock.*') ? 'active' : '' }}" href="{{ route('inventory.admin.stock.index') }}">
					<span class="menu-icon"><i class="ki-duotone ki-chart-line-up fs-6"><span class="path1"></span><span class="path2"></span></i></span>
					<span class="menu-title">{{ __('inventory::inventory.stock') }}</span>
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('inventory.admin.movements.*') ? 'active' : '' }}" href="{{ route('inventory.admin.movements.index') }}">
					<span class="menu-icon"><i class="ki-duotone ki-arrow-right fs-6"><span class="path1"></span><span class="path2"></span></i></span>
					<span class="menu-title">{{ __('inventory::inventory.movements') }}</span>
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('inventory.admin.transfers.*') ? 'active' : '' }}" href="{{ route('inventory.admin.transfers.index') }}">
					<span class="menu-icon"><i class="ki-duotone ki-arrow-right-left fs-6"><span class="path1"></span><span class="path2"></span></i></span>
					<span class="menu-title">{{ __('inventory::inventory.transfers') }}</span>
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('inventory.admin.reservations.*') ? 'active' : '' }}" href="{{ route('inventory.admin.reservations.index') }}">
					<span class="menu-icon"><i class="ki-duotone ki-lock fs-6"><span class="path1"></span><span class="path2"></span></i></span>
					<span class="menu-title">{{ __('inventory::inventory.reservations') }}</span>
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('inventory.admin.adjustments.*') ? 'active' : '' }}" href="{{ route('inventory.admin.adjustments.index') }}">
					<span class="menu-icon"><i class="ki-duotone ki-setting-2 fs-6"><span class="path1"></span><span class="path2"></span></i></span>
					<span class="menu-title">{{ __('inventory::inventory.adjustments') }}</span>
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('inventory.admin.replenishments.*') ? 'active' : '' }}" href="{{ route('inventory.admin.replenishments.index') }}">
					<span class="menu-icon"><i class="ki-duotone ki-arrow-up fs-6"><span class="path1"></span><span class="path2"></span></i></span>
					<span class="menu-title">{{ __('inventory::inventory.replenishments') }}</span>
					@if(($pending_replenishments_count ?? 0) > 0)
						<span class="menu-badge">{{ min($pending_replenishments_count, 99) }}</span>
					@endif
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('inventory.admin.order-by-supplier.*') ? 'active' : '' }}" href="{{ route('inventory.admin.order-by-supplier.index') }}">
					<span class="menu-icon"><i class="ki-duotone ki-truck fs-6"><span class="path1"></span><span class="path2"></span></i></span>
					<span class="menu-title">{{ __('inventory::inventory.order_by_supplier') }}</span>
					@if(($pending_replenishments_count ?? 0) > 0)
						<span class="menu-badge">{{ min($pending_replenishments_count, 99) }}</span>
					@endif
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('inventory.admin.reports.*') ? 'active' : '' }}" href="{{ route('inventory.admin.reports.index') }}">
					<span class="menu-icon"><i class="ki-duotone ki-chart-simple fs-6"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span></i></span>
					<span class="menu-title">{{ __('inventory::inventory.reports') }}</span>
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('inventory.admin.settings.*') ? 'active' : '' }}" href="{{ route('inventory.admin.settings.index') }}">
					<span class="menu-icon"><i class="ki-duotone ki-setting-2 fs-6"><span class="path1"></span><span class="path2"></span></i></span>
					<span class="menu-title">{{ __('inventory::inventory.settings') }}</span>
				</a>
			</div>
		</div>
	</div>
	@endcan
	<!--end:Menu item - Inventory-->
	<!--begin:Menu item - Media-->
	<div class="menu-item">
		<a class="menu-link {{ request()->is('admin/media*') ? 'active' : '' }}" href="{{ route('media.index') }}">
			<span class="menu-icon">
				<i class="ki-duotone ki-picture fs-2">
					<span class="path1"></span>
					<span class="path2"></span>
				</i>
			</span>
			<span class="menu-title">{{ __('admin.media') }}</span>
		</a>
	</div>
	<!--end:Menu item - Media-->
	<!--begin:Menu item - User Management-->
	@canany(['users.view', 'roles.view', 'permissions.view'])
	<div data-kt-menu-trigger="click" class="menu-item {{ request()->is('admin/users*', 'admin/roles*', 'admin/permissions*') ? 'here show' : '' }} menu-accordion">
		<!--begin:Menu link-->
		<span class="menu-link">
			<span class="menu-icon">
				<i class="ki-duotone ki-people fs-2">
					<span class="path1"></span>
					<span class="path2"></span>
					<span class="path3"></span>
					<span class="path4"></span>
					<span class="path5"></span>
				</i>
			</span>
			<span class="menu-title">{{ __('admin.user_management') }}</span>
			<span class="menu-arrow"></span>
		</span>
		<!--end:Menu link-->
		<!--begin:Menu sub-->
		<div class="menu-sub menu-sub-accordion {{ request()->is('admin/users*', 'admin/roles*', 'admin/permissions*') ? 'show' : '' }}">
			@can('users.view')
			<!--begin:Menu item - Users-->
			<div class="menu-item">
				<a class="menu-link {{ request()->is('admin/users*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}">
					<span class="menu-icon"><i class="ki-duotone ki-user fs-6"><span class="path1"></span><span class="path2"></span></i></span>
					<span class="menu-title">{{ __('admin.users') }}</span>
				</a>
			</div>
			<!--end:Menu item-->
			@endcan
			@can('roles.view')
			<!--begin:Menu item - Roles-->
			<div class="menu-item">
				<a class="menu-link {{ request()->is('admin/roles*') ? 'active' : '' }}" href="{{ route('admin.roles.index') }}">
					<span class="menu-icon"><i class="ki-duotone ki-security-user fs-6"><span class="path1"></span><span class="path2"></span></i></span>
					<span class="menu-title">{{ __('admin.roles') }}</span>
				</a>
			</div>
			<!--end:Menu item-->
			@endcan
			@can('permissions.view')
			<!--begin:Menu item - Permissions-->
			<div class="menu-item">
				<a class="menu-link {{ request()->is('admin/permissions*') ? 'active' : '' }}" href="{{ route('admin.permissions.index') }}">
					<span class="menu-icon"><i class="ki-duotone ki-shield-tick fs-6"><span class="path1"></span><span class="path2"></span></i></span>
					<span class="menu-title">{{ __('admin.permissions') }}</span>
				</a>
			</div>
			<!--end:Menu item-->
			@endcan
		</div>
		<!--end:Menu sub-->
	</div>
	@endcanany
	<!--end:Menu item - User Management-->
	<!--begin:Menu item - Stores (Multi-Store)-->
	@can('stores.view')
	<div class="menu-item">
		<a class="menu-link {{ request()->is('admin/stores*') ? 'active' : '' }}" href="{{ route('admin.stores.index') }}">
			<span class="menu-icon">
				<i class="ki-duotone ki-shop fs-2">
					<span class="path1"></span>
					<span class="path2"></span>
				</i>
			</span>
			<span class="menu-title">{{ __('store::store.stores') }}</span>
		</a>
	</div>
	@endcan
	<!--end:Menu item - Stores-->
	<!--begin:Menu item - Izgled (dropdown)-->
	@can('themes.manage')
	<div data-kt-menu-trigger="click" class="menu-item {{ request()->is('admin/themes*') ? 'here show' : '' }} menu-accordion">
		<span class="menu-link">
			<span class="menu-icon">
				<i class="ki-duotone ki-paintbucket fs-2">
					<span class="path1"></span>
					<span class="path2"></span>
					<span class="path3"></span>
				</i>
			</span>
			<span class="menu-title">{{ __('theme::theme.appearance') }}</span>
			<span class="menu-arrow"></span>
		</span>
		<div class="menu-sub menu-sub-accordion {{ request()->is('admin/themes*') ? 'show' : '' }}">
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('admin.themes.index') ? 'active' : '' }}" href="{{ route('admin.themes.index') }}">
					<span class="menu-icon"><i class="ki-duotone ki-picture fs-6"><span class="path1"></span><span class="path2"></span></i></span>
					<span class="menu-title">{{ __('theme::theme.themes') }}</span>
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('admin.themes.create') ? 'active' : '' }}" href="{{ route('admin.themes.create') }}">
					<span class="menu-icon"><i class="ki-duotone ki-plus-square fs-6"><span class="path1"></span><span class="path2"></span></i></span>
					<span class="menu-title">{{ __('theme::theme.add_theme') }}</span>
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('admin.themes.create-from-skeleton') ? 'active' : '' }}" href="{{ route('admin.themes.create-from-skeleton') }}">
					<span class="menu-icon"><i class="ki-duotone ki-element-plus fs-6"><span class="path1"></span><span class="path2"></span></i></span>
					<span class="menu-title">{{ __('theme::theme.create_from_skeleton') }}</span>
				</a>
			</div>
		</div>
	</div>
	@endcan
	<!--end:Menu item - Izgled-->
	<!--begin:Menu item - Settings-->
	@canany(['settings.localization.*', 'settings.notifications.*', 'settings.contact.*', 'settings.page_assignment.*', 'settings.payments.*', 'settings.seo.*', 'settings.shipping.*', 'settings.redirects.*', 'seo.sitemap.view'])
	<div data-kt-menu-trigger="click" class="menu-item {{ request()->routeIs('admin.settings*') ? 'here show' : '' }} menu-accordion">
		<!--begin:Menu link-->
		<span class="menu-link">
			<span class="menu-icon">
				<i class="ki-duotone ki-setting-2 fs-2">
					<span class="path1"></span>
					<span class="path2"></span>
				</i>
			</span>
			<span class="menu-title">{{ __('settings::settings.page_title') }}</span>
			<span class="menu-arrow"></span>
		</span>
		<!--end:Menu link-->
		<!--begin:Menu sub-->
		<div class="menu-sub menu-sub-accordion">
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('admin.settings.index') ? 'active' : '' }}" href="{{ route('admin.settings.index') }}">
					<span class="menu-icon"><i class="ki-duotone ki-element-11 fs-6"><span class="path1"></span><span class="path2"></span></i></span>
					<span class="menu-title">{{ __('settings::settings.overview') }}</span>
				</a>
			</div>
			@can('settings.localization.*')
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('admin.settings.localization.*') ? 'active' : '' }}" href="{{ route('admin.settings.localization.index') }}">
					<span class="menu-icon"><i class="ki-duotone ki-globe fs-6"><span class="path1"></span><span class="path2"></span></i></span>
					<span class="menu-title">{{ __('settings::settings.localization') }}</span>
				</a>
			</div>
			@endcan
			@can('settings.notifications.*')
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('admin.settings.notifications.*') ? 'active' : '' }}" href="{{ route('admin.settings.notifications.index') }}">
					<span class="menu-icon"><i class="ki-duotone ki-notification-on fs-6"><span class="path1"></span><span class="path2"></span></i></span>
					<span class="menu-title">{{ __('settings::settings.notifications') }}</span>
				</a>
			</div>
			@endcan
			@can('settings.contact.*')
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('admin.settings.contact.*') ? 'active' : '' }}" href="{{ route('admin.settings.contact.index') }}">
					<span class="menu-icon"><i class="ki-duotone ki-phone fs-6"><span class="path1"></span><span class="path2"></span></i></span>
					<span class="menu-title">{{ __('settings::settings.contact') }}</span>
				</a>
			</div>
			@endcan
			@can('settings.page_assignment.*')
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('admin.settings.page-assignment.*') ? 'active' : '' }}" href="{{ route('admin.settings.page-assignment.index') }}">
					<span class="menu-icon"><i class="ki-duotone ki-document fs-6"><span class="path1"></span><span class="path2"></span></i></span>
					<span class="menu-title">{{ __('settings::settings.page_assignment') }}</span>
				</a>
			</div>
			@endcan
			@can('settings.payments.*')
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('admin.settings.payments.*') ? 'active' : '' }}" href="{{ route('admin.settings.payments.index') }}">
					<span class="menu-icon"><i class="ki-duotone ki-wallet fs-6"><span class="path1"></span><span class="path2"></span></i></span>
					<span class="menu-title">{{ __('settings::settings.payments') }}</span>
				</a>
			</div>
			@endcan
			@can('settings.seo.*')
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('admin.settings.seo.*') ? 'active' : '' }}" href="{{ route('admin.settings.seo.index') }}">
					<span class="menu-icon"><i class="ki-duotone ki-search-list fs-6"><span class="path1"></span><span class="path2"></span></i></span>
					<span class="menu-title">{{ __('settings::settings.seo') }}</span>
				</a>
			</div>
			@endcan
			@can('settings.shipping.*')
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('admin.settings.shipping.*') ? 'active' : '' }}" href="{{ route('admin.settings.shipping.index') }}">
					<span class="menu-icon"><i class="ki-duotone ki-delivery fs-6"><span class="path1"></span><span class="path2"></span></i></span>
					<span class="menu-title">{{ __('settings::settings.shipping') }}</span>
				</a>
			</div>
			@endcan
			@can('settings.redirects.*')
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('admin.settings.redirects.*') ? 'active' : '' }}" href="{{ route('admin.settings.redirects.index') }}">
					<span class="menu-icon"><i class="ki-duotone ki-arrow-right fs-6"><span class="path1"></span><span class="path2"></span></i></span>
					<span class="menu-title">{{ __('settings::settings.redirects') }}</span>
				</a>
			</div>
			@endcan
			@can('seo.sitemap.view')
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('admin.settings.sitemap.*') ? 'active' : '' }}" href="{{ route('admin.settings.sitemap.index') }}">
					<span class="menu-icon"><i class="ki-duotone ki-map fs-6"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i></span>
					<span class="menu-title">{{ __('cms::cms.sitemap') }}</span>
				</a>
			</div>
			@endcan
		</div>
		<!--end:Menu sub-->
	</div>
	@endcanany
	<!--end:Menu item - Settings-->
</div>
<!--end::Menu-->
