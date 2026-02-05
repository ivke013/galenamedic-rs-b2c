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
					<span class="menu-bullet">
						<span class="bullet bullet-dot"></span>
					</span>
					<span class="menu-title">Default</span>
				</a>
				<!--end:Menu link-->
			</div>
			<!--end:Menu item-->
		</div>
		<!--end:Menu sub-->
	</div>
	<!--end:Menu item-->
	<!--begin:Menu item - User Management-->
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
			<!--begin:Menu item - Users-->
			<div class="menu-item">
				<a class="menu-link {{ request()->is('admin/users*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">{{ __('admin.users') }}</span>
				</a>
			</div>
			<!--end:Menu item-->
			<!--begin:Menu item - Roles-->
			<div data-kt-menu-trigger="click" class="menu-item {{ request()->is('admin/roles*') ? 'here' : '' }} menu-accordion">
				<!--begin:Menu link-->
				<span class="menu-link">
					<span class="menu-bullet">
						<span class="bullet bullet-dot"></span>
					</span>
					<span class="menu-title">{{ __('admin.roles') }}</span>
					<span class="menu-arrow"></span>
				</span>
				<!--end:Menu link-->
				<!--begin:Menu sub-->
				<div class="menu-sub menu-sub-accordion {{ request()->is('admin/roles*') ? 'show' : '' }}">
					<div class="menu-item">
						<a class="menu-link {{ request()->path() === 'admin/roles' ? 'active' : '' }}" href="{{ url('/admin/roles') }}">
							<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
							<span class="menu-title">{{ __('admin.roles_list') }}</span>
						</a>
					</div>
					<div class="menu-item">
						<a class="menu-link {{ request()->is('admin/roles/*') ? 'active' : '' }}" href="{{ url('/admin/roles') }}">
							<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
							<span class="menu-title">{{ __('admin.view_role') }}</span>
						</a>
					</div>
				</div>
				<!--end:Menu sub-->
			</div>
			<!--end:Menu item-->
			<!--begin:Menu item - Permissions-->
			<div class="menu-item">
				<a class="menu-link {{ request()->is('admin/permissions*') ? 'active' : '' }}" href="{{ url('/admin/permissions') }}">
					<span class="menu-bullet">
						<span class="bullet bullet-dot"></span>
					</span>
					<span class="menu-title">{{ __('admin.permissions') }}</span>
				</a>
			</div>
			<!--end:Menu item-->
		</div>
		<!--end:Menu sub-->
	</div>
	<!--end:Menu item - User Management-->
	<!--begin:Menu item - Settings-->
	@canany(['settings.store.*', 'settings.localization.*', 'settings.theme.*', 'settings.notifications.*', 'settings.payments.*', 'settings.seo.*', 'settings.shipping.*'])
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
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">{{ __('settings::settings.overview') }}</span>
				</a>
			</div>
			@can('settings.store.*')
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('admin.settings.store.*') ? 'active' : '' }}" href="{{ route('admin.settings.store.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">{{ __('settings::settings.store') }}</span>
				</a>
			</div>
			@endcan
			@can('settings.localization.*')
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('admin.settings.localization.*') ? 'active' : '' }}" href="{{ route('admin.settings.localization.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">{{ __('settings::settings.localization') }}</span>
				</a>
			</div>
			@endcan
			@can('settings.theme.*')
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('admin.settings.theme.*') ? 'active' : '' }}" href="{{ route('admin.settings.theme.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">{{ __('settings::settings.theme') }}</span>
				</a>
			</div>
			@endcan
			@can('settings.notifications.*')
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('admin.settings.notifications.*') ? 'active' : '' }}" href="{{ route('admin.settings.notifications.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">{{ __('settings::settings.notifications') }}</span>
				</a>
			</div>
			@endcan
			@can('settings.payments.*')
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('admin.settings.payments.*') ? 'active' : '' }}" href="{{ route('admin.settings.payments.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">{{ __('settings::settings.payments') }}</span>
				</a>
			</div>
			@endcan
			@can('settings.seo.*')
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('admin.settings.seo.*') ? 'active' : '' }}" href="{{ route('admin.settings.seo.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">{{ __('settings::settings.seo') }}</span>
				</a>
			</div>
			@endcan
			@can('settings.shipping.*')
			<div class="menu-item">
				<a class="menu-link {{ request()->routeIs('admin.settings.shipping.*') ? 'active' : '' }}" href="{{ route('admin.settings.shipping.index') }}">
					<span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
					<span class="menu-title">{{ __('settings::settings.shipping') }}</span>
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
