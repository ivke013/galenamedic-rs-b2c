{{--
	Menu 2 - Magento-style sidebar structure (refactored)
	All items from menu.blade.php preserved.
	To use: in aside.blade.php change @include('partials.menu') to @include('partials.menu2')
--}}
@push('styles')
<link href="{{ asset('admin-default/assets/css/admin-menu-mage.css') }}" rel="stylesheet" type="text/css" />
<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.11.0/font/bootstrap-icons.min.css" rel="stylesheet" crossorigin="anonymous" />
<style>
.admin__menu .admin-menu-item-icon { display: block; margin-bottom: .3rem; font-size: 1.8rem; line-height: 1; }
.admin__menu .admin-menu-item-icon i { color: inherit; }
.admin__menu .item-themes > a:before,
.admin__menu .item-cms > a:before { content: none !important; }
</style>
@endpush
<div class="menu-wrapper admin-menu-wrapper" data-menu="sidebar">
	<a href="{{ route('dashboard') }}" class="admin-menu-logo">
		<img class="logo-img" src="{{ asset('admin-default/assets/media/logos/logo.png') }}" alt="{{ config('app.name') }} Admin" title="{{ config('app.name') }} Admin" onerror="this.style.display='none'; this.nextElementSibling?.classList.remove('d-none')">
		<span class="logo-text d-none fs-6 fw-bold text-white">{{ config('app.name') }}</span>
	</a>

	<nav class="admin__menu">
		<ul id="nav" class="admin-nav" role="menubar">
			{{-- Dashboard --}}
			<li class="item-dashboard level-0 {{ request()->routeIs('dashboard') ? '_active' : '' }}" role="menu-item">
				<a href="{{ route('dashboard') }}">
					<span>Dashboard</span>
				</a>
			</li>

			{{-- Catalog --}}
			<li class="item-catalog parent level-0 {{ request()->is('admin/catalog*') ? '_active _current' : '' }}" aria-haspopup="true" role="menu-item">
				<a href="#" onclick="return false;" class="admin-menu-parent-link">
					<span>{{ __('admin.catalog') }}</span>
					@if(($pending_questions_count ?? 0) > 0)
						<span class="badge bg-danger rounded-pill ms-1">{{ min($pending_questions_count, 99) }}</span>
					@endif
				</a>
				<div class="submenu" aria-labelledby="menu-catalog">
					<strong class="submenu-title">{{ __('admin.catalog') }}</strong>
					<a href="#" class="action-close _close" data-role="close-submenu" aria-label="Close"></a>
					<ul role="menu">
						<li class="level-1" role="menu-item">
							<a href="{{ route('catalog.products.index') }}" class="{{ request()->is('admin/catalog/products*') ? '_active' : '' }}">
								<span>{{ __('admin.products') }}</span>
							</a>
						</li>
						<li class="level-1" role="menu-item">
							<a href="{{ route('catalog.categories.index') }}" class="{{ request()->is('admin/catalog/categories*') ? '_active' : '' }}">
								<span>{{ __('admin.categories') }}</span>
							</a>
						</li>
						<li class="level-1" role="menu-item">
							<a href="{{ route('catalog.attributes.index') }}" class="{{ request()->is('admin/catalog/attributes*') ? '_active' : '' }}">
								<span>{{ __('admin.attributes') }}</span>
							</a>
						</li>
						<li class="level-1" role="menu-item">
							<a href="{{ route('catalog.questions.index') }}" class="{{ request()->is('admin/catalog/questions*') ? '_active' : '' }}">
								<span>{{ __('admin.product_questions') }}</span>
								@if(($pending_questions_count ?? 0) > 0)
									<span class="badge bg-danger rounded-pill ms-1">{{ min($pending_questions_count, 99) }}</span>
								@endif
							</a>
						</li>
					</ul>
				</div>
			</li>

			{{-- Inventory --}}
			@can('inventory.view')
			<li class="item-inventory parent level-0 {{ request()->is('admin/inventory*') ? '_active _current' : '' }}" aria-haspopup="true" role="menu-item">
				<a href="#" onclick="return false;" class="admin-menu-parent-link">
					<span class="admin-menu-item-icon"><i class="bi bi-box-seam"></i></span>
					<span>{{ __('inventory::inventory.inventory') }}</span>
				</a>
				<div class="submenu" aria-labelledby="menu-inventory">
					<strong class="submenu-title">{{ __('inventory::inventory.inventory') }}</strong>
					<a href="#" class="action-close _close" data-role="close-submenu" aria-label="Close"></a>
					<ul role="menu">
						<li class="level-1" role="menu-item">
							<a href="{{ route('inventory.admin.warehouses.index') }}" class="{{ request()->routeIs('inventory.admin.warehouses.*') ? '_active' : '' }}">
								<span>{{ __('inventory::inventory.warehouses') }}</span>
							</a>
						</li>
						<li class="level-1" role="menu-item">
							<a href="{{ route('inventory.admin.stock.index') }}" class="{{ request()->routeIs('inventory.admin.stock.*') ? '_active' : '' }}">
								<span>{{ __('inventory::inventory.stock') }}</span>
							</a>
						</li>
						<li class="level-1" role="menu-item">
							<a href="{{ route('inventory.admin.movements.index') }}" class="{{ request()->routeIs('inventory.admin.movements.*') ? '_active' : '' }}">
								<span>{{ __('inventory::inventory.movements') }}</span>
							</a>
						</li>
						<li class="level-1" role="menu-item">
							<a href="{{ route('inventory.admin.transfers.index') }}" class="{{ request()->routeIs('inventory.admin.transfers.*') ? '_active' : '' }}">
								<span>{{ __('inventory::inventory.transfers') }}</span>
							</a>
						</li>
						<li class="level-1" role="menu-item">
							<a href="{{ route('inventory.admin.reservations.index') }}" class="{{ request()->routeIs('inventory.admin.reservations.*') ? '_active' : '' }}">
								<span>{{ __('inventory::inventory.reservations') }}</span>
							</a>
						</li>
						<li class="level-1" role="menu-item">
							<a href="{{ route('inventory.admin.adjustments.index') }}" class="{{ request()->routeIs('inventory.admin.adjustments.*') ? '_active' : '' }}">
								<span>{{ __('inventory::inventory.adjustments') }}</span>
							</a>
						</li>
						<li class="level-1" role="menu-item">
							<a href="{{ route('inventory.admin.replenishments.index') }}" class="{{ request()->routeIs('inventory.admin.replenishments.*') ? '_active' : '' }}">
								<span>{{ __('inventory::inventory.replenishments') }}</span>
							</a>
						</li>
						<li class="level-1" role="menu-item">
							<a href="{{ route('inventory.admin.order-by-supplier.index') }}" class="{{ request()->routeIs('inventory.admin.order-by-supplier.*') ? '_active' : '' }}">
								<span>{{ __('inventory::inventory.order_by_supplier') }}</span>
							</a>
						</li>
						<li class="level-1" role="menu-item">
							<a href="{{ route('inventory.admin.reports.index') }}" class="{{ request()->routeIs('inventory.admin.reports.*') ? '_active' : '' }}">
								<span>{{ __('inventory::inventory.reports') }}</span>
							</a>
						</li>
						<li class="level-1" role="menu-item">
							<a href="{{ route('inventory.admin.settings.index') }}" class="{{ request()->routeIs('inventory.admin.settings.*') ? '_active' : '' }}">
								<span>{{ __('inventory::inventory.settings') }}</span>
							</a>
						</li>
					</ul>
				</div>
			</li>
			@endcan

			{{-- CMS (hardcoded) --}}
			<li class="item-cms parent level-0 {{ request()->is('admin/cms*') ? '_active _current' : '' }}" aria-haspopup="true" role="menu-item">
				<a href="#" onclick="return false;" class="admin-menu-parent-link">
					<span class="admin-menu-item-icon"><i class="bi bi-file-earmark-text"></i></span>
					<span>{{ __('cms::cms.content') }}</span>
				</a>
				<div class="submenu" aria-labelledby="menu-cms">
					<strong class="submenu-title">{{ __('cms::cms.content') }}</strong>
					<a href="#" class="action-close _close" data-role="close-submenu" aria-label="Close"></a>
					<ul role="menu">
						<li class="level-1" role="menu-item">
							<a href="{{ route('cms.admin.pages.index') }}" class="{{ request()->is('admin/cms/pages*') ? '_active' : '' }}">
								<span><i class="bi bi-file-text me-1"></i>{{ __('cms::cms.pages') }}</span>
							</a>
						</li>
						<li class="level-1" role="menu-item">
							<a href="{{ route('cms.admin.blocks.index') }}" class="{{ request()->is('admin/cms/blocks*') ? '_active' : '' }}">
								<span><i class="bi bi-grid-3x3-gap me-1"></i>{{ __('cms::cms.blocks') }}</span>
							</a>
						</li>
						<li class="level-1" role="menu-item">
							<a href="{{ route('cms.admin.menus.index') }}" class="{{ request()->is('admin/cms/menus*') ? '_active' : '' }}">
								<span><i class="bi bi-menu-button-wide me-1"></i>{{ __('cms::cms.menus') }}</span>
							</a>
						</li>
						@can('cms.blog.view')
						<li class="level-1" role="menu-item">
							<a href="{{ route('cms.admin.blog.posts.index') }}" class="{{ request()->is('admin/cms/blog/posts*') ? '_active' : '' }}">
								<span><i class="bi bi-newspaper me-1"></i>{{ __('cms::blog.blog') }}</span>
							</a>
						</li>
						<li class="level-1" role="menu-item">
							<a href="{{ route('cms.admin.blog.categories.index') }}" class="{{ request()->is('admin/cms/blog/categories*') ? '_active' : '' }}">
								<span><i class="bi bi-folder me-1"></i>{{ __('cms::blog.categories') }}</span>
							</a>
						</li>
						<li class="level-1" role="menu-item">
							<a href="{{ route('cms.admin.blog.tags.index') }}" class="{{ request()->is('admin/cms/blog/tags*') ? '_active' : '' }}">
								<span><i class="bi bi-tags me-1"></i>{{ __('cms::blog.tags') }}</span>
							</a>
						</li>
						@endcan
					</ul>
				</div>
			</li>

			{{-- User Management --}}
			@canany(['users.view', 'roles.view', 'permissions.view'])
			<li class="item-user-management parent level-0 {{ request()->is('admin/users*', 'admin/roles*', 'admin/permissions*') ? '_active _current' : '' }}" aria-haspopup="true" role="menu-item">
				<a href="#" onclick="return false;" class="admin-menu-parent-link">
					<span>{{ __('admin.user_management') }}</span>
				</a>
				<div class="submenu" aria-labelledby="menu-user-management">
					<strong class="submenu-title">{{ __('admin.user_management') }}</strong>
					<a href="#" class="action-close _close" data-role="close-submenu" aria-label="Close"></a>
					<ul role="menu">
						@can('users.view')
						<li class="level-1" role="menu-item">
							<a href="{{ route('admin.users.index') }}" class="{{ request()->is('admin/users*') ? '_active' : '' }}">
								<span>{{ __('admin.users') }}</span>
							</a>
						</li>
						@endcan
						@can('roles.view')
						<li class="level-1" role="menu-item">
							<a href="{{ route('admin.roles.index') }}" class="{{ request()->is('admin/roles*') ? '_active' : '' }}">
								<span>{{ __('admin.roles') }}</span>
							</a>
						</li>
						@endcan
						@can('permissions.view')
						<li class="level-1" role="menu-item">
							<a href="{{ route('admin.permissions.index') }}" class="{{ request()->is('admin/permissions*') ? '_active' : '' }}">
								<span>{{ __('admin.permissions') }}</span>
							</a>
						</li>
						@endcan
					</ul>
				</div>
			</li>
			@endcanany

			{{-- Stores --}}
			@can('stores.view')
			<li class="item-stores level-0 {{ request()->is('admin/stores*') ? '_active' : '' }}" role="menu-item">
				<a href="{{ route('admin.stores.index') }}">
					<span>{{ __('store::store.stores') }}</span>
				</a>
			</li>
			@endcan

			{{-- Themes / Appearance --}}
			@can('themes.manage')
			<li class="item-themes parent level-0 {{ request()->is('admin/themes*') ? '_active _current' : '' }}" aria-haspopup="true" role="menu-item">
				<a href="#" onclick="return false;" class="admin-menu-parent-link">
					<span class="admin-menu-item-icon"><i class="bi bi-palette"></i></span>
					<span>{{ __('theme::theme.appearance') }}</span>
				</a>
				<div class="submenu" aria-labelledby="menu-themes">
					<strong class="submenu-title">{{ __('theme::theme.appearance') }}</strong>
					<a href="#" class="action-close _close" data-role="close-submenu" aria-label="Close"></a>
					<ul role="menu">
						<li class="level-1" role="menu-item">
							<a href="{{ route('admin.themes.index') }}" class="{{ request()->routeIs('admin.themes.index') ? '_active' : '' }}">
								<span>{{ __('theme::theme.themes') }}</span>
							</a>
						</li>
						<li class="level-1" role="menu-item">
							<a href="{{ route('admin.themes.create') }}" class="{{ request()->routeIs('admin.themes.create') ? '_active' : '' }}">
								<span>{{ __('theme::theme.add_theme') }}</span>
							</a>
						</li>
						<li class="level-1" role="menu-item">
							<a href="{{ route('admin.themes.create-from-skeleton') }}" class="{{ request()->routeIs('admin.themes.create-from-skeleton') ? '_active' : '' }}">
								<span>{{ __('theme::theme.create_from_skeleton') }}</span>
							</a>
						</li>
					</ul>
				</div>
			</li>
			@endcan

			{{-- Settings --}}
			@canany(['settings.localization.*', 'settings.notifications.*', 'settings.contact.*', 'settings.page_assignment.*', 'settings.payments.*', 'settings.seo.*', 'settings.shipping.*', 'settings.redirects.*', 'seo.sitemap.view'])
			<li class="item-settings parent level-0 {{ request()->routeIs('admin.settings*') ? '_active _current' : '' }}" aria-haspopup="true" role="menu-item">
				<a href="#" onclick="return false;" class="admin-menu-parent-link">
					<span>{{ __('settings::settings.page_title') }}</span>
				</a>
				<div class="submenu" aria-labelledby="menu-settings">
					<strong class="submenu-title">{{ __('settings::settings.page_title') }}</strong>
					<a href="#" class="action-close _close" data-role="close-submenu" aria-label="Close"></a>
					<ul role="menu">
						<li class="level-1" role="menu-item">
							<a href="{{ route('admin.settings.index') }}" class="{{ request()->routeIs('admin.settings.index') ? '_active' : '' }}">
								<span>{{ __('settings::settings.overview') }}</span>
							</a>
						</li>
						@can('settings.localization.*')
						<li class="level-1" role="menu-item">
							<a href="{{ route('admin.settings.localization.index') }}" class="{{ request()->routeIs('admin.settings.localization.*') ? '_active' : '' }}">
								<span>{{ __('settings::settings.localization') }}</span>
							</a>
						</li>
						@endcan
						@can('settings.notifications.*')
						<li class="level-1" role="menu-item">
							<a href="{{ route('admin.settings.notifications.index') }}" class="{{ request()->routeIs('admin.settings.notifications.*') ? '_active' : '' }}">
								<span>{{ __('settings::settings.notifications') }}</span>
							</a>
						</li>
						@endcan
						@can('settings.contact.*')
						<li class="level-1" role="menu-item">
							<a href="{{ route('admin.settings.contact.index') }}" class="{{ request()->routeIs('admin.settings.contact.*') ? '_active' : '' }}">
								<span>{{ __('settings::settings.contact') }}</span>
							</a>
						</li>
						@endcan
						@can('settings.page_assignment.*')
						<li class="level-1" role="menu-item">
							<a href="{{ route('admin.settings.page-assignment.index') }}" class="{{ request()->routeIs('admin.settings.page-assignment.*') ? '_active' : '' }}">
								<span>{{ __('settings::settings.page_assignment') }}</span>
							</a>
						</li>
						@endcan
						@can('settings.payments.*')
						<li class="level-1" role="menu-item">
							<a href="{{ route('admin.settings.payments.index') }}" class="{{ request()->routeIs('admin.settings.payments.*') ? '_active' : '' }}">
								<span>{{ __('settings::settings.payments') }}</span>
							</a>
						</li>
						@endcan
						@can('settings.seo.*')
						<li class="level-1" role="menu-item">
							<a href="{{ route('admin.settings.seo.index') }}" class="{{ request()->routeIs('admin.settings.seo.*') ? '_active' : '' }}">
								<span>{{ __('settings::settings.seo') }}</span>
							</a>
						</li>
						@endcan
						@can('settings.shipping.*')
						<li class="level-1" role="menu-item">
							<a href="{{ route('admin.settings.shipping.index') }}" class="{{ request()->routeIs('admin.settings.shipping.*') ? '_active' : '' }}">
								<span>{{ __('settings::settings.shipping') }}</span>
							</a>
						</li>
						@endcan
						@can('settings.redirects.*')
						<li class="level-1" role="menu-item">
							<a href="{{ route('admin.settings.redirects.index') }}" class="{{ request()->routeIs('admin.settings.redirects.*') ? '_active' : '' }}">
								<span>{{ __('settings::settings.redirects') }}</span>
							</a>
						</li>
						@endcan
						@can('seo.sitemap.view')
						<li class="level-1" role="menu-item">
							<a href="{{ route('admin.settings.sitemap.index') }}" class="{{ request()->routeIs('admin.settings.sitemap.*') ? '_active' : '' }}">
								<span>{{ __('cms::cms.sitemap') }}</span>
							</a>
						</li>
						@endcan
					</ul>
				</div>
			</li>
			@endcanany
		</ul>
	</nav>
</div>
