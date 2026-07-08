<!--begin::Menu-->
<div class="menu menu-column menu-title-gray-800 menu-state-title-primary menu-state-icon-primary menu-state-bullet-primary menu-arrow-gray-500" id="#kt_aside_menu" data-kt-menu="true">
	<!--begin:Menu item-->
	<div data-kt-menu-trigger="click" class="menu-item {{ request()->routeIs('dashboard') ? 'here show' : '' }} menu-accordion">
		<!--begin:Menu link-->
		<span class="menu-link">
			<span class="menu-icon">
				<i class="ki-duotone ki-element-11 fs-2">
					<span class="path1"></span>
					<span class="path2"></span>
					<span class="path3"></span>
					<span class="path4"></span>
				</i>
			</span>
			<span class="menu-title">Kontrolna tabla</span>
			<span class="menu-arrow"></span>
		</span>
		<!--end:Menu link-->
		<!--begin:Menu sub-->
		<div class="menu-sub menu-sub-accordion">
			<!--begin:Menu item-->
			<div class="menu-item">
				<!--begin:Menu link-->
				<a class="menu-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
					<span class="menu-bullet">
						<span class="bullet bullet-dot"></span>
					</span>
					<span class="menu-title">Podrazumevano</span>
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
				<i class="ki-duotone ki-element-11 fs-2">
					<span class="path1"></span>
					<span class="path2"></span>
					<span class="path3"></span>
					<span class="path4"></span>
				</i>
			</span>
			<span class="menu-title">Katalog</span>
			@if(($pending_questions_count ?? 0) > 0)
				<span class="badge badge-circle badge-danger ms-2">{{ min($pending_questions_count, 99) }}</span>
			@endif
			@if(($pending_reviews_count ?? 0) > 0)
				<span class="badge badge-circle badge-danger ms-2">{{ min($pending_reviews_count, 99) }}</span>
			@endif
			<span class="menu-arrow"></span>
		</span>
		<div class="menu-sub menu-sub-accordion {{ request()->is('admin/catalog*') ? 'show' : '' }}">
			<div class="menu-item">
				<a class="menu-link {{ request()->is('admin/catalog/products*') ? 'active' : '' }}" href="{{ route('catalog.products.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">Proizvodi</span>
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->is('admin/catalog/brands*') ? 'active' : '' }}" href="{{ route('catalog.brands.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">Brendovi</span>
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->is('admin/catalog/suppliers*') ? 'active' : '' }}" href="{{ route('catalog.suppliers.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">Dobavljači</span>
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->is('admin/catalog/categories*') ? 'active' : '' }}" href="{{ route('catalog.categories.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">Kategorije</span>
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->is('admin/catalog/attributes*') ? 'active' : '' }}" href="{{ route('catalog.attributes.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">Atributi</span>
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->is('admin/catalog/questions*') ? 'active' : '' }}" href="{{ route('catalog.questions.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">Pitanja o proizvodima</span>
					@if(($pending_questions_count ?? 0) > 0)
						<span class="badge badge-circle badge-danger ms-2">{{ min($pending_questions_count, 99) }}</span>
					@endif
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->is('admin/reviews*') && !request()->is('admin/reviews/invitations*') ? 'active' : '' }}" href="{{ route('reviews.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">Recenzije</span>
					@if(($pending_reviews_count ?? 0) > 0)
						<span class="badge badge-circle badge-danger ms-2">{{ min($pending_reviews_count, 99) }}</span>
					@endif
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->is('admin/reviews/invitations*') ? 'active' : '' }}" href="{{ route('reviews.invitations.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">Pozivnice</span>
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
			<span class="menu-title">Sadržaj</span>
			<span class="menu-arrow"></span>
		</span>
		<div class="menu-sub menu-sub-accordion {{ request()->is('admin/cms*') ? 'show' : '' }}">
			<div class="menu-item">
				<a class="menu-link {{ request()->is('admin/cms/pages*') ? 'active' : '' }}" href="{{ route('cms.admin.pages.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">Stranice</span>
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->is('admin/cms/blocks*') ? 'active' : '' }}" href="{{ route('cms.admin.blocks.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">Blokovi</span>
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->is('admin/cms/menus*') ? 'active' : '' }}" href="{{ route('cms.admin.menus.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">Meniji</span>
				</a>
			</div>
			@can('cms.blog.view')
			<div class="menu-item">
				<a class="menu-link {{ request()->is('admin/cms/blog/posts*') ? 'active' : '' }}" href="{{ route('cms.admin.blog.posts.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">Blog</span>
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->is('admin/cms/blog/categories*') ? 'active' : '' }}" href="{{ route('cms.admin.blog.categories.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">Kategorije bloga</span>
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->is('admin/cms/blog/tags*') ? 'active' : '' }}" href="{{ route('cms.admin.blog.tags.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">Tagovi</span>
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
			<span class="menu-title">Prodaja</span>
			<span class="menu-arrow"></span>
		</span>
		<div class="menu-sub menu-sub-accordion {{ request()->is('admin/orders*') || request()->is('admin/customers*') ? 'show' : '' }}">
			@can('orders.view')
			<div class="menu-item">
				<a class="menu-link {{ request()->is('admin/orders') || (request()->is('admin/orders/*') && !request()->is('admin/orders/invoices*') && !request()->is('admin/orders/shipments*')) ? 'active' : '' }}" href="{{ route('orders.admin.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">Porudžbine</span>
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->is('admin/orders/invoices*') ? 'active' : '' }}" href="{{ route('orders.admin.invoices.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">Fakture</span>
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->is('admin/orders/shipments*') ? 'active' : '' }}" href="{{ route('orders.admin.shipments.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">Pošiljke</span>
				</a>
			</div>
			@endcan
			<div class="menu-item">
				<a class="menu-link {{ request()->is('admin/customers*') ? 'active' : '' }}" href="{{ route('customers.admin.index') }}">
					<span class="menu-icon me-2">
						<i class="ki-duotone ki-user fs-5">
							<span class="path1"></span>
							<span class="path2"></span>
						</i>
					</span>
					<span class="menu-title">Kupci</span>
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
			<span class="menu-title">Zaliha</span>
			<span class="menu-arrow"></span>
		</span>
		<div class="menu-sub menu-sub-accordion {{ request()->is('admin/inventory*') ? 'show' : '' }}">
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('inventory.admin.warehouses.*') ? 'active' : '' }}" href="{{ route('inventory.admin.warehouses.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">Skladišta</span>
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('inventory.admin.stock.*') ? 'active' : '' }}" href="{{ route('inventory.admin.stock.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">Stanje</span>
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('inventory.admin.movements.*') ? 'active' : '' }}" href="{{ route('inventory.admin.movements.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">Pomeranja</span>
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('inventory.admin.transfers.*') ? 'active' : '' }}" href="{{ route('inventory.admin.transfers.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">Transferi</span>
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('inventory.admin.reservations.*') ? 'active' : '' }}" href="{{ route('inventory.admin.reservations.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">Rezervacije</span>
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('inventory.admin.adjustments.*') ? 'active' : '' }}" href="{{ route('inventory.admin.adjustments.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">Korekcije</span>
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('inventory.admin.replenishments.*') ? 'active' : '' }}" href="{{ route('inventory.admin.replenishments.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">Nabavke</span>
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('inventory.admin.order-by-supplier.*') ? 'active' : '' }}" href="{{ route('inventory.admin.order-by-supplier.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">Narudžbina dobavljaču</span>
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('inventory.admin.reports.*') ? 'active' : '' }}" href="{{ route('inventory.admin.reports.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">Izveštaji</span>
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('inventory.admin.settings.*') ? 'active' : '' }}" href="{{ route('inventory.admin.settings.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">Podešavanja zaliha</span>
				</a>
			</div>
		</div>
	</div>
	@endcan
	<!--end:Menu item - Inventory-->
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
			<span class="menu-title">Korisnici i dozvole</span>
			<span class="menu-arrow"></span>
		</span>
		<!--end:Menu link-->
		<!--begin:Menu sub-->
		<div class="menu-sub menu-sub-accordion {{ request()->is('admin/users*', 'admin/roles*', 'admin/permissions*') ? 'show' : '' }}">
			@can('users.view')
			<!--begin:Menu item - Users-->
			<div class="menu-item">
				<a class="menu-link {{ request()->is('admin/users*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">Korisnici</span>
				</a>
			</div>
			<!--end:Menu item-->
			@endcan
			@can('roles.view')
			<!--begin:Menu item - Roles-->
			<div class="menu-item">
				<a class="menu-link {{ request()->is('admin/roles*') ? 'active' : '' }}" href="{{ route('admin.roles.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">Uloge</span>
				</a>
			</div>
			<!--end:Menu item-->
			@endcan
			@can('permissions.view')
			<!--begin:Menu item - Permissions-->
			<div class="menu-item">
				<a class="menu-link {{ request()->is('admin/permissions*') ? 'active' : '' }}" href="{{ route('admin.permissions.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">Dozvole</span>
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
			<span class="menu-title">Prodavnice</span>
		</a>
	</div>
	@endcan
	<!--end:Menu item - Stores-->
	<!--begin:Menu item - Izgled (dropdown)-->
	@can('themes.manage')
	<div data-kt-menu-trigger="click" class="menu-item {{ request()->is('admin/themes*') ? 'here show' : '' }} menu-accordion">
		<span class="menu-link">
			<span class="menu-icon">
				<i class="ki-duotone ki-picture fs-2">
					<span class="path1"></span>
					<span class="path2"></span>
				</i>
			</span>
			<span class="menu-title">Izgled</span>
			<span class="menu-arrow"></span>
		</span>
		<div class="menu-sub menu-sub-accordion {{ request()->is('admin/themes*') ? 'show' : '' }}">
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('admin.themes.index') ? 'active' : '' }}" href="{{ route('admin.themes.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">Teme</span>
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('admin.themes.create') ? 'active' : '' }}" href="{{ route('admin.themes.create') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">Dodaj temu</span>
				</a>
			</div>
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('admin.themes.create-from-skeleton') ? 'active' : '' }}" href="{{ route('admin.themes.create-from-skeleton') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">Nova tema iz šablona</span>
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
			<span class="menu-title">Podešavanja</span>
			<span class="menu-arrow"></span>
		</span>
		<!--end:Menu link-->
		<!--begin:Menu sub-->
		<div class="menu-sub menu-sub-accordion">
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('admin.settings.index') ? 'active' : '' }}" href="{{ route('admin.settings.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">Pregled</span>
				</a>
			</div>
			@can('settings.localization.*')
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('admin.settings.localization.*') ? 'active' : '' }}" href="{{ route('admin.settings.localization.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">Lokalizacija</span>
				</a>
			</div>
			@endcan
			@can('settings.notifications.*')
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('admin.settings.notifications.*') ? 'active' : '' }}" href="{{ route('admin.settings.notifications.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">Obaveštenja</span>
				</a>
			</div>
			@endcan
			@can('settings.contact.*')
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('admin.settings.contact.*') ? 'active' : '' }}" href="{{ route('admin.settings.contact.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">Kontakt</span>
				</a>
			</div>
			@endcan
			@can('settings.page_assignment.*')
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('admin.settings.page-assignment.*') ? 'active' : '' }}" href="{{ route('admin.settings.page-assignment.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">{{ __('settings::settings.page_assignment') }}</span>
				</a>
			</div>
			@endcan
			@can('settings.payments.*')
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('admin.settings.payments.*') ? 'active' : '' }}" href="{{ route('admin.settings.payments.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">Plaćanja</span>
				</a>
			</div>
			@endcan
			@can('settings.seo.*')
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('admin.settings.seo.*') ? 'active' : '' }}" href="{{ route('admin.settings.seo.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">SEO</span>
				</a>
			</div>
			@endcan
			@can('settings.shipping.*')
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('admin.settings.shipping.*') ? 'active' : '' }}" href="{{ route('admin.settings.shipping.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">Dostava</span>
				</a>
			</div>
			@endcan
			@can('settings.redirects.*')
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('admin.settings.redirects.*') ? 'active' : '' }}" href="{{ route('admin.settings.redirects.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">Redirekcije</span>
				</a>
			</div>
			@endcan
			@can('seo.sitemap.view')
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('admin.settings.sitemap.*') ? 'active' : '' }}" href="{{ route('admin.settings.sitemap.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">Sitemap</span>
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
