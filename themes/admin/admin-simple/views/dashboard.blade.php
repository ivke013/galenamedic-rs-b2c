@extends('layouts.app')

@push('styles')
<style>
.dashboard-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(20rem, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.stat-card {
    background: #fff;
    border: 1px solid #e3e3e3;
    border-radius: 0.3rem;
    padding: 1.5rem;
    display: flex;
    align-items: center;
    gap: 1.5rem;
    transition: box-shadow 0.2s;
}

.stat-card:hover {
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.stat-icon {
    width: 4.5rem;
    height: 4.5rem;
    border-radius: 0.3rem;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2rem;
    flex-shrink: 0;
}

.stat-icon.products { background: #e3f2fd; color: #1976d2; }
.stat-icon.categories { background: #f3e5f5; color: #7b1fa2; }
.stat-icon.brands { background: #fff3e0; color: #f57c00; }
.stat-icon.orders { background: #e8f5e9; color: #388e3c; }

.stat-content {
    flex: 1;
}

.stat-label {
    font-size: 1.3rem;
    color: #666;
    margin-bottom: 0.5rem;
}

.stat-value {
    font-size: 2.4rem;
    font-weight: 600;
    color: #303030;
}

.dashboard-actions {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(25rem, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.action-card {
    background: #fff;
    border: 1px solid #e3e3e3;
    border-radius: 0.3rem;
    padding: 1.5rem;
}

.action-card h3 {
    font-size: 1.6rem;
    font-weight: 600;
    color: #303030;
    margin-bottom: 1rem;
}

.action-card ul {
    list-style: none;
    margin: 0;
    padding: 0;
}

.action-card li {
    margin-bottom: 0.8rem;
}

.action-card a {
    color: #007bdb;
    text-decoration: none;
    font-size: 1.3rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    transition: color 0.2s;
}

.action-card a:hover {
    color: #0056b3;
    text-decoration: underline;
}

.welcome-card {
    background: #fff;
    border: 1px solid #e3e3e3;
    border-radius: 0.3rem;
    padding: 2rem;
    margin-bottom: 2rem;
}

.welcome-card h2 {
    font-size: 2rem;
    font-weight: 600;
    color: #303030;
    margin-bottom: 0.5rem;
}

.welcome-card p {
    font-size: 1.4rem;
    color: #666;
    margin: 0;
}
</style>
@endpush

@section('page-title', __('admin.dashboard'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('admin.dashboard'),
    'breadcrumbs' => [['label' => __('admin.dashboard'), 'url' => null]],
])
@endsection

@section('content')
@php
    $productsCount = \Modules\Catalog\App\Models\Product::count();
    $categoriesCount = \Modules\Catalog\App\Models\Category::count();
    $brandsCount = \Modules\Catalog\App\Models\Brand::count();
    $ordersCount = 0; // TODO: Add orders module
@endphp

{{-- Welcome Card --}}
<div class="welcome-card">
    <h2>{{ __('admin.welcome', [], 'Welcome to the admin panel') }}, {{ auth()->user()->name ?? 'Admin' }}!</h2>
    <p>{{ __('admin.dashboard_description', [], 'Manage your store, products, and orders from this dashboard.') }}</p>
</div>

{{-- Statistics Cards --}}
<div class="dashboard-stats">
    <div class="stat-card">
        <div class="stat-icon products">
            <i class="bi bi-box-seam"></i>
        </div>
        <div class="stat-content">
            <div class="stat-label">{{ __('catalog::catalog.products') }}</div>
            <div class="stat-value">{{ number_format($productsCount) }}</div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon categories">
            <i class="bi bi-folder"></i>
        </div>
        <div class="stat-content">
            <div class="stat-label">{{ __('catalog::catalog.categories') }}</div>
            <div class="stat-value">{{ number_format($categoriesCount) }}</div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon brands">
            <i class="bi bi-tag"></i>
        </div>
        <div class="stat-content">
            <div class="stat-label">{{ __('catalog::catalog.brands') }}</div>
            <div class="stat-value">{{ number_format($brandsCount) }}</div>
        </div>
    </div>

    @if($ordersCount > 0)
    <div class="stat-card">
        <div class="stat-icon orders">
            <i class="bi bi-cart"></i>
        </div>
        <div class="stat-content">
            <div class="stat-label">{{ __('admin.orders', [], 'Orders') }}</div>
            <div class="stat-value">{{ number_format($ordersCount) }}</div>
        </div>
    </div>
    @endif
</div>

{{-- Quick Actions --}}
<div class="dashboard-actions">
    <div class="action-card">
        <h3>{{ __('catalog::catalog.products') }}</h3>
        <ul>
            <li><a href="{{ route('catalog.products.index') }}"><i class="bi bi-list-ul"></i> {{ __('catalog::catalog.products') }}</a></li>
            <li><a href="{{ route('catalog.products.create') }}"><i class="bi bi-plus-circle"></i> {{ __('catalog::catalog.add_product') }}</a></li>
        </ul>
    </div>

    <div class="action-card">
        <h3>{{ __('catalog::catalog.categories') }}</h3>
        <ul>
            <li><a href="{{ route('catalog.categories.index') }}"><i class="bi bi-folder"></i> {{ __('catalog::catalog.categories') }}</a></li>
        </ul>
    </div>

    <div class="action-card">
        <h3>{{ __('catalog::catalog.brands') }}</h3>
        <ul>
            <li><a href="{{ route('catalog.brands.index') }}"><i class="bi bi-tag"></i> {{ __('catalog::catalog.brands') }}</a></li>
            <li><a href="{{ route('catalog.brands.create') }}"><i class="bi bi-plus-circle"></i> {{ __('catalog::catalog.add_brand') }}</a></li>
        </ul>
    </div>

    <div class="action-card">
        <h3>{{ __('catalog::catalog.suppliers') }}</h3>
        <ul>
            <li><a href="{{ route('catalog.suppliers.index') }}"><i class="bi bi-truck"></i> {{ __('catalog::catalog.suppliers') }}</a></li>
            <li><a href="{{ route('catalog.suppliers.create') }}"><i class="bi bi-plus-circle"></i> {{ __('catalog::catalog.add_supplier') }}</a></li>
        </ul>
    </div>
</div>
@endsection
