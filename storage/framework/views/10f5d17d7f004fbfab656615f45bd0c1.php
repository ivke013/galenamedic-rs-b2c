
<?php $__env->startPush('styles'); ?>
<link href="<?php echo e(asset('admin-default/assets/css/admin-sidebar.css')); ?>" rel="stylesheet" type="text/css" />
<?php $__env->stopPush(); ?>
<aside class="admin-sidebar" id="kt_aside">
	<div class="sidebar-logo">
		<a href="<?php echo e(route('dashboard')); ?>" class="sidebar-logo-link">
			<img src="<?php echo e(asset('admin-default/assets/img/logo3.png')); ?>" alt="<?php echo e(config('app.name')); ?>" class="sidebar-logo-img">
		</a>
	</div>
	<div class="sidebar-search">
		<input type="text" class="sidebar-search-input" placeholder="Menu Search …" data-role="search" aria-label="Menu Search">
		<i class="ki-duotone ki-magnifier sidebar-search-icon"><span class="path1"></span><span class="path2"></span></i>
	</div>
	<nav class="sidebar-nav">
		<ul class="sidebar-menu" data-role="menu">
			
			<li class="menu-item has-children <?php echo e(request()->routeIs('dashboard') ? 'is-open' : ''); ?>" data-menu-id="dashboards">
				<div class="menu-link" data-role="label">
					<span class="menu-icon"><i class="ki-duotone ki-chart-simple fs-2"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span></i></span>
					<span class="menu-title">Dashboards</span>
					<button type="button" class="menu-toggle" data-role="toggle" aria-expanded="<?php echo e(request()->routeIs('dashboard') ? 'true' : 'false'); ?>" aria-label="Toggle submenu"><span class="chevron"></span></button>
				</div>
				<ul class="sidebar-submenu">
					<li class="menu-item">
						<a class="menu-link <?php echo e(request()->routeIs('dashboard') ? 'is-active' : ''); ?>" href="<?php echo e(route('dashboard')); ?>">
							<span class="menu-icon"><i class="ki-duotone ki-home-2 fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label">Default</span>
						</a>
					</li>
				</ul>
			</li>
			
			<li class="menu-item has-children <?php echo e(request()->is('admin/catalog*') ? 'is-open' : ''); ?>" data-menu-id="catalog">
				<div class="menu-link" data-role="label">
					<span class="menu-icon"><i class="ki-duotone ki-shop fs-2"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span></i></span>
					<span class="menu-title"><?php echo e(__('admin.catalog')); ?></span>
					<?php $catalogBadge = ($pending_questions_count ?? 0) + ($pending_reviews_count ?? 0); ?>
					<?php if($catalogBadge > 0): ?>
						<span class="menu-badge"><?php echo e(min($catalogBadge, 99)); ?></span>
					<?php endif; ?>
					<button type="button" class="menu-toggle" data-role="toggle" aria-expanded="<?php echo e(request()->is('admin/catalog*') ? 'true' : 'false'); ?>" aria-label="Toggle submenu"><span class="chevron"></span></button>
				</div>
				<ul class="sidebar-submenu">
					<li class="menu-item">
						<a class="menu-link <?php echo e(request()->is('admin/catalog/products*') ? 'is-active' : ''); ?>" href="<?php echo e(route('catalog.products.index')); ?>">
							<span class="menu-icon"><i class="ki-duotone ki-abstract-26 fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label"><?php echo e(__('admin.products')); ?></span>
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link <?php echo e(request()->is('admin/catalog/brands*') ? 'is-active' : ''); ?>" href="<?php echo e(route('catalog.brands.index')); ?>">
							<span class="menu-icon"><i class="ki-duotone ki-flag fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label"><?php echo e(__('admin.brands')); ?></span>
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link <?php echo e(request()->is('admin/catalog/suppliers*') ? 'is-active' : ''); ?>" href="<?php echo e(route('catalog.suppliers.index')); ?>">
							<span class="menu-icon"><i class="ki-duotone ki-address-book fs-6"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i></span>
							<span class="menu-title" data-role="label"><?php echo e(__('admin.suppliers')); ?></span>
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link <?php echo e(request()->is('admin/catalog/categories*') ? 'is-active' : ''); ?>" href="<?php echo e(route('catalog.categories.index')); ?>">
							<span class="menu-icon"><i class="ki-duotone ki-category fs-6"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span></i></span>
							<span class="menu-title" data-role="label"><?php echo e(__('admin.categories')); ?></span>
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link <?php echo e(request()->is('admin/catalog/attributes*') ? 'is-active' : ''); ?>" href="<?php echo e(route('catalog.attributes.index')); ?>">
							<span class="menu-icon"><i class="ki-duotone ki-slider-horizontal fs-6"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i></span>
							<span class="menu-title" data-role="label"><?php echo e(__('admin.attributes')); ?></span>
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link <?php echo e(request()->is('admin/catalog/questions*') ? 'is-active' : ''); ?>" href="<?php echo e(route('catalog.questions.index')); ?>">
							<span class="menu-icon"><i class="ki-duotone ki-message-question fs-6"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i></span>
							<span class="menu-title" data-role="label"><?php echo e(__('admin.product_questions')); ?></span>
							<?php if(($pending_questions_count ?? 0) > 0): ?>
								<span class="menu-badge"><?php echo e(min($pending_questions_count, 99)); ?></span>
							<?php endif; ?>
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link <?php echo e(request()->is('admin/reviews*') && !request()->is('admin/reviews/invitations*') ? 'is-active' : ''); ?>" href="<?php echo e(route('reviews.index')); ?>">
							<span class="menu-icon"><i class="ki-duotone ki-star fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label"><?php echo e(__('admin.reviews')); ?></span>
							<?php if(($pending_reviews_count ?? 0) > 0): ?>
								<span class="menu-badge"><?php echo e(min($pending_reviews_count, 99)); ?></span>
							<?php endif; ?>
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link <?php echo e(request()->is('admin/reviews/invitations*') ? 'is-active' : ''); ?>" href="<?php echo e(route('reviews.invitations.index')); ?>">
							<span class="menu-icon"><i class="ki-duotone ki-sms fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label"><?php echo e(__('reviews::invitation.invitations')); ?></span>
						</a>
					</li>
				</ul>
			</li>
			
			<li class="menu-item has-children <?php echo e(request()->is('admin/cms*') ? 'is-open' : ''); ?>" data-menu-id="cms">
				<div class="menu-link" data-role="label">
					<span class="menu-icon"><i class="ki-duotone ki-document fs-2"><span class="path1"></span><span class="path2"></span></i></span>
					<span class="menu-title"><?php echo e(__('cms::cms.content')); ?></span>
					<button type="button" class="menu-toggle" data-role="toggle" aria-expanded="<?php echo e(request()->is('admin/cms*') ? 'true' : 'false'); ?>" aria-label="Toggle submenu"><span class="chevron"></span></button>
				</div>
				<ul class="sidebar-submenu">
					<li class="menu-item">
						<a class="menu-link <?php echo e(request()->is('admin/cms/pages*') ? 'is-active' : ''); ?>" href="<?php echo e(route('cms.admin.pages.index')); ?>">
							<span class="menu-icon"><i class="ki-duotone ki-document fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label"><?php echo e(__('cms::cms.pages')); ?></span>
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link <?php echo e(request()->is('admin/cms/blocks*') ? 'is-active' : ''); ?>" href="<?php echo e(route('cms.admin.blocks.index')); ?>">
							<span class="menu-icon"><i class="ki-duotone ki-element-7 fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label"><?php echo e(__('cms::cms.blocks')); ?></span>
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link <?php echo e(request()->is('admin/cms/menus*') ? 'is-active' : ''); ?>" href="<?php echo e(route('cms.admin.menus.index')); ?>">
							<span class="menu-icon"><i class="ki-duotone ki-row-horizontal fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label"><?php echo e(__('cms::cms.menus')); ?></span>
						</a>
					</li>
					<?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('cms.blog.view')): ?>
					<li class="menu-item">
						<a class="menu-link <?php echo e(request()->is('admin/cms/blog/posts*') ? 'is-active' : ''); ?>" href="<?php echo e(route('cms.admin.blog.posts.index')); ?>">
							<span class="menu-icon"><i class="ki-duotone ki-notepad fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label"><?php echo e(__('cms::blog.blog')); ?></span>
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link <?php echo e(request()->is('admin/cms/blog/categories*') ? 'is-active' : ''); ?>" href="<?php echo e(route('cms.admin.blog.categories.index')); ?>">
							<span class="menu-icon"><i class="ki-duotone ki-folder fs-6"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i></span>
							<span class="menu-title" data-role="label"><?php echo e(__('cms::blog.categories')); ?></span>
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link <?php echo e(request()->is('admin/cms/blog/tags*') ? 'is-active' : ''); ?>" href="<?php echo e(route('cms.admin.blog.tags.index')); ?>">
							<span class="menu-icon"><i class="ki-duotone ki-tag fs-6"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i></span>
							<span class="menu-title" data-role="label"><?php echo e(__('cms::blog.tags')); ?></span>
						</a>
					</li>
					<?php endif; ?>
				</ul>
			</li>
			<?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->any(['orders.view', 'customers.view'])): ?>
			
			<li class="menu-item has-children <?php echo e(request()->is('admin/orders*') || request()->is('admin/customers*') || request()->is('admin/rma*') ? 'is-open' : ''); ?>" data-menu-id="sales">
				<div class="menu-link" data-role="label">
					<span class="menu-icon"><i class="ki-duotone ki-basket fs-2"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span></i></span>
					<span class="menu-title"><?php echo e(__('admin.sales')); ?></span>
					<?php if(($new_orders_count ?? 0) > 0): ?>
						<span class="menu-badge"><?php echo e(min($new_orders_count, 99)); ?></span>
					<?php endif; ?>
					<button type="button" class="menu-toggle" data-role="toggle" aria-expanded="<?php echo e(request()->is('admin/orders*') || request()->is('admin/customers*') ? 'true' : 'false'); ?>" aria-label="Toggle submenu"><span class="chevron"></span></button>
				</div>
				<ul class="sidebar-submenu">
					<?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('orders.view')): ?>
					<li class="menu-item">
						<a class="menu-link <?php echo e(request()->is('admin/orders') || (request()->is('admin/orders/*') && !request()->is('admin/orders/invoices*') && !request()->is('admin/orders/shipments*') && !request()->is('admin/orders/credit-memos*')) ? 'is-active' : ''); ?>" href="<?php echo e(route('orders.admin.index')); ?>">
							<span class="menu-icon"><i class="ki-duotone ki-basket fs-6"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span></i></span>
							<span class="menu-title" data-role="label"><?php echo e(__('admin.orders')); ?></span>
							<?php if(($new_orders_count ?? 0) > 0): ?>
								<span class="menu-badge"><?php echo e(min($new_orders_count, 99)); ?></span>
							<?php endif; ?>
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link <?php echo e(request()->is('admin/orders/invoices*') ? 'is-active' : ''); ?>" href="<?php echo e(route('orders.admin.invoices.index')); ?>">
							<span class="menu-icon"><i class="ki-duotone ki-bill fs-6"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span><span class="path6"></span></i></span>
							<span class="menu-title" data-role="label"><?php echo e(__('admin.invoices')); ?></span>
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link <?php echo e(request()->is('admin/orders/shipments*') ? 'is-active' : ''); ?>" href="<?php echo e(route('orders.admin.shipments.index')); ?>">
							<span class="menu-icon"><i class="ki-duotone ki-delivery fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label"><?php echo e(__('admin.shipments')); ?></span>
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link <?php echo e(request()->is('admin/orders/credit-memos*') ? 'is-active' : ''); ?>" href="<?php echo e(route('orders.admin.credit-memos.index')); ?>">
							<span class="menu-icon"><i class="ki-duotone ki-document fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label"><?php echo e(__('orders::orders.credit_memos')); ?></span>
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link <?php echo e(request()->is('admin/rma*') ? 'is-active' : ''); ?>" href="<?php echo e(route('rma.admin.index')); ?>">
							<span class="menu-icon"><i class="ki-duotone ki-arrow-left fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label"><?php echo e(__('rma::rma.rma')); ?></span>
						</a>
					</li>
					<?php endif; ?>
					<li class="menu-item">
						<a class="menu-link <?php echo e(request()->is('admin/customers*') ? 'is-active' : ''); ?>" href="<?php echo e(route('customers.admin.index')); ?>">
							<span class="menu-icon"><i class="ki-duotone ki-profile-circle fs-6"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i></span>
							<span class="menu-title" data-role="label"><?php echo e(__('admin.customers')); ?></span>
						</a>
					</li>
				</ul>
			</li>
			<?php endif; ?>
			<?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('inventory.view')): ?>
			
			<li class="menu-item has-children <?php echo e(request()->is('admin/inventory*') ? 'is-open' : ''); ?>" data-menu-id="inventory">
				<div class="menu-link" data-role="label">
					<span class="menu-icon"><i class="ki-duotone ki-package fs-2"><span class="path1"></span><span class="path2"></span></i></span>
					<span class="menu-title"><?php echo e(__('inventory::inventory.inventory')); ?></span>
					<?php if(($pending_replenishments_count ?? 0) > 0): ?>
						<span class="menu-badge"><?php echo e(min($pending_replenishments_count, 99)); ?></span>
					<?php endif; ?>
					<button type="button" class="menu-toggle" data-role="toggle" aria-expanded="<?php echo e(request()->is('admin/inventory*') ? 'true' : 'false'); ?>" aria-label="Toggle submenu"><span class="chevron"></span></button>
				</div>
				<ul class="sidebar-submenu">
					<li class="menu-item">
						<a class="menu-link <?php echo e(request()->routeIs('inventory.admin.warehouses.*') ? 'is-active' : ''); ?>" href="<?php echo e(route('inventory.admin.warehouses.index')); ?>">
							<span class="menu-icon"><i class="ki-duotone ki-home-2 fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label"><?php echo e(__('inventory::inventory.warehouses')); ?></span>
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link <?php echo e(request()->routeIs('inventory.admin.stock.*') ? 'is-active' : ''); ?>" href="<?php echo e(route('inventory.admin.stock.index')); ?>">
							<span class="menu-icon"><i class="ki-duotone ki-chart-line-up fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label"><?php echo e(__('inventory::inventory.stock')); ?></span>
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link <?php echo e(request()->routeIs('inventory.admin.movements.*') ? 'is-active' : ''); ?>" href="<?php echo e(route('inventory.admin.movements.index')); ?>">
							<span class="menu-icon"><i class="ki-duotone ki-arrow-right-left fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label"><?php echo e(__('inventory::inventory.movements')); ?></span>
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link <?php echo e(request()->routeIs('inventory.admin.transfers.*') ? 'is-active' : ''); ?>" href="<?php echo e(route('inventory.admin.transfers.index')); ?>">
							<span class="menu-icon"><i class="ki-duotone ki-arrow-right-left fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label"><?php echo e(__('inventory::inventory.transfers')); ?></span>
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link <?php echo e(request()->routeIs('inventory.admin.reservations.*') ? 'is-active' : ''); ?>" href="<?php echo e(route('inventory.admin.reservations.index')); ?>">
							<span class="menu-icon"><i class="ki-duotone ki-lock fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label"><?php echo e(__('inventory::inventory.reservations')); ?></span>
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link <?php echo e(request()->routeIs('inventory.admin.adjustments.*') ? 'is-active' : ''); ?>" href="<?php echo e(route('inventory.admin.adjustments.index')); ?>">
							<span class="menu-icon"><i class="ki-duotone ki-setting-2 fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label"><?php echo e(__('inventory::inventory.adjustments')); ?></span>
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link <?php echo e(request()->routeIs('inventory.admin.replenishments.*') ? 'is-active' : ''); ?>" href="<?php echo e(route('inventory.admin.replenishments.index')); ?>">
							<span class="menu-icon"><i class="ki-duotone ki-arrow-up fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label"><?php echo e(__('inventory::inventory.replenishments')); ?></span>
							<?php if(($pending_replenishments_count ?? 0) > 0): ?>
								<span class="menu-badge"><?php echo e(min($pending_replenishments_count, 99)); ?></span>
							<?php endif; ?>
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link <?php echo e(request()->routeIs('inventory.admin.order-by-supplier.*') ? 'is-active' : ''); ?>" href="<?php echo e(route('inventory.admin.order-by-supplier.index')); ?>">
							<span class="menu-icon"><i class="ki-duotone ki-truck fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label"><?php echo e(__('inventory::inventory.order_by_supplier')); ?></span>
							<?php if(($pending_replenishments_count ?? 0) > 0): ?>
								<span class="menu-badge"><?php echo e(min($pending_replenishments_count, 99)); ?></span>
							<?php endif; ?>
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link <?php echo e(request()->routeIs('inventory.admin.reports.*') ? 'is-active' : ''); ?>" href="<?php echo e(route('inventory.admin.reports.index')); ?>">
							<span class="menu-icon"><i class="ki-duotone ki-chart-simple fs-6"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span></i></span>
							<span class="menu-title" data-role="label"><?php echo e(__('inventory::inventory.reports')); ?></span>
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link <?php echo e(request()->routeIs('inventory.admin.settings.*') ? 'is-active' : ''); ?>" href="<?php echo e(route('inventory.admin.settings.index')); ?>">
							<span class="menu-icon"><i class="ki-duotone ki-setting-2 fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label"><?php echo e(__('inventory::inventory.settings')); ?></span>
						</a>
					</li>
				</ul>
			</li>
			<?php endif; ?>
			
			<li class="menu-item">
				<a class="menu-link <?php echo e(request()->is('admin/media*') ? 'is-active' : ''); ?>" href="<?php echo e(route('media.index')); ?>">
					<span class="menu-icon"><i class="ki-duotone ki-picture fs-2"><span class="path1"></span><span class="path2"></span></i></span>
					<span class="menu-title" data-role="label"><?php echo e(__('admin.media')); ?></span>
				</a>
			</li>
			<?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->any(['users.view', 'roles.view', 'permissions.view'])): ?>
			
			<li class="menu-item has-children <?php echo e(request()->is('admin/users*', 'admin/roles*', 'admin/permissions*') ? 'is-open' : ''); ?>" data-menu-id="users">
				<div class="menu-link" data-role="label">
					<span class="menu-icon"><i class="ki-duotone ki-people fs-2"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span></i></span>
					<span class="menu-title"><?php echo e(__('admin.user_management')); ?></span>
					<button type="button" class="menu-toggle" data-role="toggle" aria-expanded="<?php echo e(request()->is('admin/users*', 'admin/roles*', 'admin/permissions*') ? 'true' : 'false'); ?>" aria-label="Toggle submenu"><span class="chevron"></span></button>
				</div>
				<ul class="sidebar-submenu">
					<?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('users.view')): ?>
					<li class="menu-item">
						<a class="menu-link <?php echo e(request()->is('admin/users*') ? 'is-active' : ''); ?>" href="<?php echo e(route('admin.users.index')); ?>">
							<span class="menu-icon"><i class="ki-duotone ki-user fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label"><?php echo e(__('admin.users')); ?></span>
						</a>
					</li>
					<?php endif; ?>
					<?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('roles.view')): ?>
					<li class="menu-item">
						<a class="menu-link <?php echo e(request()->is('admin/roles*') ? 'is-active' : ''); ?>" href="<?php echo e(route('admin.roles.index')); ?>">
							<span class="menu-icon"><i class="ki-duotone ki-security-user fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label"><?php echo e(__('admin.roles')); ?></span>
						</a>
					</li>
					<?php endif; ?>
					<?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('permissions.view')): ?>
					<li class="menu-item">
						<a class="menu-link <?php echo e(request()->is('admin/permissions*') ? 'is-active' : ''); ?>" href="<?php echo e(route('admin.permissions.index')); ?>">
							<span class="menu-icon"><i class="ki-duotone ki-shield-tick fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label"><?php echo e(__('admin.permissions')); ?></span>
						</a>
					</li>
					<?php endif; ?>
				</ul>
			</li>
			<?php endif; ?>
			<?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('stores.view')): ?>
			
			<li class="menu-item">
				<a class="menu-link <?php echo e(request()->is('admin/stores*') ? 'is-active' : ''); ?>" href="<?php echo e(route('admin.stores.index')); ?>">
					<span class="menu-icon"><i class="ki-duotone ki-shop fs-2"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span></i></span>
					<span class="menu-title" data-role="label"><?php echo e(__('store::store.stores')); ?></span>
				</a>
			</li>
			<?php endif; ?>
			<?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('themes.manage')): ?>
			
			<li class="menu-item has-children <?php echo e(request()->is('admin/themes*') ? 'is-open' : ''); ?>" data-menu-id="themes">
				<div class="menu-link" data-role="label">
					<span class="menu-icon"><i class="ki-duotone ki-paintbucket fs-2"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i></span>
					<span class="menu-title"><?php echo e(__('theme::theme.appearance')); ?></span>
					<button type="button" class="menu-toggle" data-role="toggle" aria-expanded="<?php echo e(request()->is('admin/themes*') ? 'true' : 'false'); ?>" aria-label="Toggle submenu"><span class="chevron"></span></button>
				</div>
				<ul class="sidebar-submenu">
					<li class="menu-item">
						<a class="menu-link <?php echo e(request()->routeIs('admin.themes.index') ? 'is-active' : ''); ?>" href="<?php echo e(route('admin.themes.index')); ?>">
							<span class="menu-icon"><i class="ki-duotone ki-color-swatch fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label"><?php echo e(__('theme::theme.themes')); ?></span>
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link <?php echo e(request()->routeIs('admin.themes.create') ? 'is-active' : ''); ?>" href="<?php echo e(route('admin.themes.create')); ?>">
							<span class="menu-icon"><i class="ki-duotone ki-plus-square fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label"><?php echo e(__('theme::theme.add_theme')); ?></span>
						</a>
					</li>
					<li class="menu-item">
						<a class="menu-link <?php echo e(request()->routeIs('admin.themes.create-from-skeleton') ? 'is-active' : ''); ?>" href="<?php echo e(route('admin.themes.create-from-skeleton')); ?>">
							<span class="menu-icon"><i class="ki-duotone ki-rocket fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label"><?php echo e(__('theme::theme.create_from_skeleton')); ?></span>
						</a>
					</li>
				</ul>
			</li>
			<?php endif; ?>
			<?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->any(['settings.localization.*', 'settings.notifications.*', 'settings.contact.*', 'settings.page_assignment.*', 'settings.payments.*', 'settings.seo.*', 'settings.shipping.*', 'settings.redirects.*', 'seo.sitemap.view'])): ?>
			
			<li class="menu-item has-children <?php echo e(request()->routeIs('admin.settings*') ? 'is-open' : ''); ?>" data-menu-id="settings">
				<div class="menu-link" data-role="label">
					<span class="menu-icon"><i class="ki-duotone ki-setting-2 fs-2"><span class="path1"></span><span class="path2"></span></i></span>
					<span class="menu-title"><?php echo e(__('settings::settings.page_title')); ?></span>
					<button type="button" class="menu-toggle" data-role="toggle" aria-expanded="<?php echo e(request()->routeIs('admin.settings*') ? 'true' : 'false'); ?>" aria-label="Toggle submenu"><span class="chevron"></span></button>
				</div>
				<ul class="sidebar-submenu">
					<li class="menu-item">
						<a class="menu-link <?php echo e(request()->routeIs('admin.settings.index') ? 'is-active' : ''); ?>" href="<?php echo e(route('admin.settings.index')); ?>">
							<span class="menu-icon"><i class="ki-duotone ki-setting-2 fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label"><?php echo e(__('settings::settings.overview')); ?></span>
						</a>
					</li>
					<?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('settings.localization.*')): ?>
					<li class="menu-item">
						<a class="menu-link <?php echo e(request()->routeIs('admin.settings.localization.*') ? 'is-active' : ''); ?>" href="<?php echo e(route('admin.settings.localization.index')); ?>">
							<span class="menu-icon"><i class="ki-duotone ki-globe fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label"><?php echo e(__('settings::settings.localization')); ?></span>
						</a>
					</li>
					<?php endif; ?>
					<?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('settings.notifications.*')): ?>
					<li class="menu-item">
						<a class="menu-link <?php echo e(request()->routeIs('admin.settings.notifications.*') ? 'is-active' : ''); ?>" href="<?php echo e(route('admin.settings.notifications.index')); ?>">
							<span class="menu-icon"><i class="ki-duotone ki-notification-on fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label"><?php echo e(__('settings::settings.notifications')); ?></span>
						</a>
					</li>
					<?php endif; ?>
					<?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('settings.contact.*')): ?>
					<li class="menu-item">
						<a class="menu-link <?php echo e(request()->routeIs('admin.settings.contact.*') ? 'is-active' : ''); ?>" href="<?php echo e(route('admin.settings.contact.index')); ?>">
							<span class="menu-icon"><i class="ki-duotone ki-phone fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label"><?php echo e(__('settings::settings.contact')); ?></span>
						</a>
					</li>
					<?php endif; ?>
					<?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('settings.page_assignment.*')): ?>
					<li class="menu-item">
						<a class="menu-link <?php echo e(request()->routeIs('admin.settings.page-assignment.*') ? 'is-active' : ''); ?>" href="<?php echo e(route('admin.settings.page-assignment.index')); ?>">
							<span class="menu-icon"><i class="ki-duotone ki-document fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label"><?php echo e(__('settings::settings.page_assignment')); ?></span>
						</a>
					</li>
					<?php endif; ?>
					<?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('settings.payments.*')): ?>
					<li class="menu-item">
						<a class="menu-link <?php echo e(request()->routeIs('admin.settings.payments.*') ? 'is-active' : ''); ?>" href="<?php echo e(route('admin.settings.payments.index')); ?>">
							<span class="menu-icon"><i class="ki-duotone ki-wallet fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label"><?php echo e(__('settings::settings.payments')); ?></span>
						</a>
					</li>
					<?php endif; ?>
					<?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('settings.seo.*')): ?>
					<li class="menu-item">
						<a class="menu-link <?php echo e(request()->routeIs('admin.settings.seo.*') ? 'is-active' : ''); ?>" href="<?php echo e(route('admin.settings.seo.index')); ?>">
							<span class="menu-icon"><i class="ki-duotone ki-search-list fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label"><?php echo e(__('settings::settings.seo')); ?></span>
						</a>
					</li>
					<?php endif; ?>
					<?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('settings.shipping.*')): ?>
					<li class="menu-item">
						<a class="menu-link <?php echo e(request()->routeIs('admin.settings.shipping.*') ? 'is-active' : ''); ?>" href="<?php echo e(route('admin.settings.shipping.index')); ?>">
							<span class="menu-icon"><i class="ki-duotone ki-delivery fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label"><?php echo e(__('settings::settings.shipping')); ?></span>
						</a>
					</li>
					<?php endif; ?>
					<?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('settings.redirects.*')): ?>
					<li class="menu-item">
						<a class="menu-link <?php echo e(request()->routeIs('admin.settings.redirects.*') ? 'is-active' : ''); ?>" href="<?php echo e(route('admin.settings.redirects.index')); ?>">
							<span class="menu-icon"><i class="ki-duotone ki-switch fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label"><?php echo e(__('settings::settings.redirects')); ?></span>
						</a>
					</li>
					<?php endif; ?>
					<?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('seo.sitemap.view')): ?>
					<li class="menu-item">
						<a class="menu-link <?php echo e(request()->routeIs('admin.settings.sitemap.*') ? 'is-active' : ''); ?>" href="<?php echo e(route('admin.settings.sitemap.index')); ?>">
							<span class="menu-icon"><i class="ki-duotone ki-map fs-6"><span class="path1"></span><span class="path2"></span></i></span>
							<span class="menu-title" data-role="label"><?php echo e(__('cms::cms.sitemap')); ?></span>
						</a>
					</li>
					<?php endif; ?>
				</ul>
			</li>
			<?php endif; ?>
		</ul>
	</nav>
</aside>
<?php $__env->startPush('scripts'); ?>
<script src="<?php echo e(asset('admin-default/assets/js/admin-sidebar.js')); ?>"></script>
<?php $__env->stopPush(); ?>
<?php /**PATH D:\Radni\B2C-main\themes/admin/admin-default/views/partials/menu-mage-backup.blade.php ENDPATH**/ ?>