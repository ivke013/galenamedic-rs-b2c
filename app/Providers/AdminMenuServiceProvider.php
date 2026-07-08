<?php

namespace App\Providers;

use App\Services\AdminMenuService;
use Illuminate\Support\ServiceProvider;

class AdminMenuServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(AdminMenuService::class, fn () => new AdminMenuService);
    }

    public function boot(): void
    {
        $this->app->booted(function () {
            try {
                $this->registerMenuItems();
            } catch (\Throwable) {
                // Routes may not be loaded (e.g. during migrate)
            }
        });
    }

    protected function registerMenuItems(): void
    {
        $menu = $this->app->make(AdminMenuService::class);

        $menu->add(__('admin.dashboard'), route('dashboard'), null, 'bi-speedometer2', 0);

        $menu->addGroup(__('admin.user_management'), [
            ['label' => __('admin.users'), 'url' => route('admin.users.index'), 'permission' => 'users.view'],
            ['label' => __('admin.roles'), 'url' => route('admin.roles.index'), 'permission' => 'roles.view'],
            ['label' => __('admin.permissions'), 'url' => route('admin.permissions.index'), 'permission' => 'permissions.view'],
        ], ['any' => ['users.view', 'roles.view', 'permissions.view']], 'bi-people', 10);

        $menu->add(__('store::store.stores'), route('admin.stores.index'), 'stores.view', 'bi-shop', 20);

        $menu->addGroup(__('admin.sales'), [
            ['label' => __('admin.orders'), 'url' => route('orders.admin.index'), 'permission' => 'orders.view'],
            ['label' => __('admin.invoices'), 'url' => route('orders.admin.invoices.index'), 'permission' => 'orders.view'],
            ['label' => __('admin.shipments'), 'url' => route('orders.admin.shipments.index'), 'permission' => 'orders.view'],
            ['label' => __('admin.customers'), 'url' => route('customers.admin.index'), 'permission' => 'customers.view'],
        ], ['any' => ['orders.view', 'customers.view']], 'bi-cart', 18);

        $menu->addGroup(__('inventory::inventory.inventory'), [
            ['label' => __('inventory::inventory.warehouses'), 'url' => route('inventory.admin.warehouses.index'), 'permission' => 'inventory.view'],
            ['label' => __('inventory::inventory.stock'), 'url' => route('inventory.admin.stock.index'), 'permission' => 'inventory.view'],
            ['label' => __('inventory::inventory.movements'), 'url' => route('inventory.admin.movements.index'), 'permission' => 'inventory.view'],
            ['label' => __('inventory::inventory.transfers'), 'url' => route('inventory.admin.transfers.index'), 'permission' => 'inventory.view'],
            ['label' => __('inventory::inventory.reservations'), 'url' => route('inventory.admin.reservations.index'), 'permission' => 'inventory.view'],
            ['label' => __('inventory::inventory.adjustments'), 'url' => route('inventory.admin.adjustments.index'), 'permission' => 'inventory.view'],
            ['label' => __('inventory::inventory.replenishments'), 'url' => route('inventory.admin.replenishments.index'), 'permission' => 'inventory.view'],
            ['label' => __('inventory::inventory.order_by_supplier'), 'url' => route('inventory.admin.order-by-supplier.index'), 'permission' => 'inventory.view'],
            ['label' => __('inventory::inventory.reports'), 'url' => route('inventory.admin.reports.index'), 'permission' => 'inventory.view'],
            ['label' => __('inventory::inventory.settings'), 'url' => route('inventory.admin.settings.index'), 'permission' => 'inventory.view'],
        ], 'inventory.view', 'bi-box-seam', 17);

        $menu->addGroup(__('admin.catalog'), [
            ['label' => __('admin.products'), 'url' => route('catalog.products.index'), 'permission' => null],
            ['label' => __('admin.brands'), 'url' => route('catalog.brands.index'), 'permission' => null],
            ['label' => __('admin.suppliers'), 'url' => route('catalog.suppliers.index'), 'permission' => null],
            ['label' => __('admin.categories'), 'url' => route('catalog.categories.index'), 'permission' => null],
            ['label' => __('admin.attributes'), 'url' => route('catalog.attributes.index'), 'permission' => null],
            ['label' => __('admin.product_questions'), 'url' => route('catalog.questions.index'), 'permission' => null],
            ['label' => __('admin.reviews'), 'url' => route('reviews.index'), 'permission' => null],
            ['label' => __('reviews::invitation.invitations'), 'url' => route('reviews.invitations.index'), 'permission' => null],
        ], null, 'bi-box', 15);

        $menu->addGroup(__('theme::theme.appearance'), [
            ['label' => __('theme::theme.themes'), 'url' => route('admin.themes.index'), 'permission' => null],
            ['label' => __('theme::theme.add_theme'), 'url' => route('admin.themes.create'), 'permission' => null],
        ], 'themes.manage', 'bi-palette', 30);

        $menu->addGroup(__('settings::settings.page_title'), [
            ['label' => __('settings::settings.overview'), 'url' => route('admin.settings.index'), 'permission' => null],
            ['label' => __('settings::settings.localization'), 'url' => route('admin.settings.localization.index'), 'permission' => 'settings.localization.*'],
            ['label' => __('settings::settings.notifications'), 'url' => route('admin.settings.notifications.index'), 'permission' => 'settings.notifications.*'],
            ['label' => __('settings::settings.contact'), 'url' => route('admin.settings.contact.index'), 'permission' => 'settings.contact.*'],
            ['label' => __('settings::settings.payments'), 'url' => route('admin.settings.payments.index'), 'permission' => 'settings.payments.*'],
            ['label' => __('settings::settings.seo'), 'url' => route('admin.settings.seo.index'), 'permission' => 'settings.seo.*'],
            ['label' => __('settings::settings.shipping'), 'url' => route('admin.settings.shipping.index'), 'permission' => 'settings.shipping.*'],
            ['label' => __('settings::settings.redirects'), 'url' => route('admin.settings.redirects.index'), 'permission' => 'settings.redirects.*'],
        ], ['any' => ['settings.localization.*', 'settings.notifications.*', 'settings.contact.*', 'settings.payments.*', 'settings.seo.*', 'settings.shipping.*', 'settings.redirects.*']], 'bi-gear', 40);
    }
}
