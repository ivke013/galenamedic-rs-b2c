@extends('layouts.app')

@push('styles')
<style>
/* Magento-style Products Admin - Smaller fonts */
/* Osiguraj da toolbar uvek bude iznad page-main-actions */
#kt_header,
.toolbar,
header {
    z-index: 1000 !important;
}

.page-main-actions {
    background: #fff;
    border-bottom: 1px solid #e3e3e3;
    padding: 1rem 1.5rem;
    margin: 0 0 1rem 0;
    transition: all 0.3s ease;
    position: relative;
    z-index: 100; /* Veći od search header-a (99) da dropdown bude iznad, ali manji od toolbara (1000) */
}

@media (max-width: 768px) {
    .page-main-actions {
        margin: -1.5rem -1rem 1rem -1rem;
        padding: 0.8rem;
    }
}

.page-actions {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 1rem;
}

.page-actions-buttons {
    display: flex;
    gap: 0.8rem;
    align-items: center;
}

.page-actions-left {
    margin-right: auto;
}

.active-filters {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.filter-chip {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    background: #e8f4f8;
    border: 1px solid #007bdb;
    border-radius: 0.3rem;
    padding: 0.4rem 0.8rem;
    font-size: 1.1rem;
    color: #303030;
}

.filter-chip .filter-label {
    font-weight: 500;
}

.filter-chip .filter-value {
    color: #007bdb;
}

.filter-chip .filter-remove {
    background: none;
    border: none;
    color: #666;
    cursor: pointer;
    padding: 0;
    width: 1.6rem;
    height: 1.6rem;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    transition: background 0.2s;
}

.filter-chip .filter-remove:hover {
    background: #fff;
    color: #303030;
}

.actions-split {
    position: relative;
    display: inline-flex;
    align-items: stretch; /* Isti height za oba elementa */
    border-radius: 0;
    overflow: visible;
    z-index: 999; /* Iznad svih divova ali ispod toolbara */
}
/* Extend hover area to cover dropdown - invisible bridge when menu is shown */
.actions-split:hover::after,
.actions-split.show::after {
    content: '';
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    height: 400px;
}

/* Primary buttons styling */
.action-default.primary,
.btn-primary,
.btn.btn-primary,
button.primary,
button.btn-primary {
    background-color: #eb5202 !important;
    border-color: #eb5202 !important;
    color: #fff !important;
    text-shadow: 1px 1px 0 rgba(0, 0, 0, 0.25) !important;
    letter-spacing: .025em !important;
    padding-bottom: .6875em !important;
    padding-top: .6875em !important;
    border: 1px solid !important;
    border-radius: 0 !important;
    font-weight: 600 !important;
    line-height: 1.36 !important;
    padding: .6rem 1em .6rem !important;
    text-align: center !important;
    vertical-align: baseline !important;
    cursor: pointer;
    text-decoration: none;
    transition: background 0.2s, border-color 0.2s;
}

.action-toggle.primary {
    background-color: #eb5202 !important;
    border-color: #eb5202 !important;
    color: #fff !important;
    text-shadow: 1px 1px 0 rgba(0, 0, 0, 0.25) !important;
    letter-spacing: .025em !important;
    padding-bottom: .6875em !important;
    padding-top: .6875em !important;
    border: 1px solid !important;
    border-radius: 0 !important;
    font-weight: 600 !important;
    line-height: 1.36 !important;
    padding: .6rem 1em .6rem !important;
    text-align: center !important;
    vertical-align: baseline !important;
    cursor: pointer;
    text-decoration: none;
    transition: background 0.2s, border-color 0.2s;
}

.action-default.primary {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    border-right: 1px solid rgba(255,255,255,0.2);
}

.action-default.primary:hover,
.btn-primary:hover,
.btn.btn-primary:hover,
button.primary:hover,
button.btn-primary:hover {
    background-color: #d04a02 !important;
    border-color: #d04a02 !important;
    color: #fff !important;
}

.action-toggle.primary:hover {
    background-color: #d04a02 !important;
    border-color: #d04a02 !important;
    color: #fff !important;
}

.action-default.primary:focus,
.btn-primary:focus,
.btn.btn-primary:focus,
button.primary:focus,
button.btn-primary:focus {
    outline: none !important;
    box-shadow: 0 0 0 3px rgba(235, 82, 2, 0.2) !important;
}

.action-toggle.primary:focus {
    outline: none !important;
    box-shadow: 0 0 0 3px rgba(235, 82, 2, 0.2) !important;
}

.action-toggle {
    background: #eb5202;
    border: 1px solid #eb5202;
    color: #fff;
    padding: .6rem 1em .6rem;
    font-size: 1.1rem;
    border-left: 1px solid rgba(255,255,255,0.2);
    border-radius: 0;
    cursor: pointer;
    margin: 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 2.5rem;
    width: 2.5rem;
    transition: transform 0.2s, background 0.2s, border-color 0.2s;
    text-shadow: 1px 1px 0 rgba(0, 0, 0, 0.25);
    font-weight: 600;
    line-height: 1.36;
    vertical-align: baseline;
}

.action-toggle:hover {
    background: #d04a02;
    border-color: #d04a02;
}

.action-toggle::after {
    content: '▼';
    font-size: 0.8rem;
    margin-left: 0;
    transition: transform 0.2s;
}

.actions-split.show .action-toggle::after {
    transform: rotate(180deg);
}

.action-toggle:hover {
    background: #2a2a3d;
    border-color: #2a2a3d;
}

.dropdown-menu {
    position: absolute;
    top: 100%;
    right: 0;
    left: auto;
    z-index: 1000; /* Iznad svih divova ali ispod toolbara (toolbar ima z-index 1000+) */
    display: none;
    min-width: 20rem;
    max-width: 25rem;
    padding: 0.5rem 0;
    margin: 0;
    background: #fff;
    border: 1px solid #adadad;
    border-radius: 0.3rem;
    box-shadow: 0 3px 3px rgba(0,0,0,0.15);
    overflow-x: hidden;
    overflow-y: auto;
}

.actions-split:hover .dropdown-menu,
.actions-split.show .dropdown-menu {
    display: block !important;
}

.dropdown-menu .item {
    display: block;
    padding: 0.6rem 1.2rem;
    color: #303030;
    text-decoration: none;
    font-size: 1.1rem;
    cursor: pointer;
}

.dropdown-menu .item:hover {
    background: #e8f4f8;
    color: #303030;
}

.admin__data-grid-header {
    background: #fff;
    border-bottom: 1px solid #e3e3e3;
    padding: 1rem 1.5rem;
    margin: 0;
    transition: all 0.3s ease;
    position: relative;
    z-index: 99;
}


.admin__data-grid-header-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 1rem;
}

.admin__action-dropdown-wrap {
    position: relative;
    display: inline-block;
}

.admin__action-dropdown {
    background: #fff;
    border: 1px solid #adadad;
    padding: 0.5rem 1rem;
    font-size: 1.1rem;
    color: #303030;
    border-radius: 0.3rem;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
}

.admin__action-dropdown:hover {
    border-color: #007bdb;
    color: #007bdb;
}

.admin__action-dropdown-menu {
    position: absolute;
    top: 100%;
    right: 0;
    left: auto;
    z-index: 1000;
    display: none;
    min-width: 25rem;
    max-width: 90vw;
    max-height: 50rem;
    overflow-y: auto;
    background: #fff;
    border: 1px solid #adadad;
    border-radius: 0.3rem;
    box-shadow: 0 3px 3px rgba(0,0,0,0.15);
    padding: 1rem;
    margin-top: 0.2rem;
}

.admin__data-grid-action-columns-menu {
    min-width: 50rem;
}

.admin__action-dropdown-wrap.show .admin__action-dropdown-menu {
    display: block !important;
}

.admin__field-option {
    display: flex;
    align-items: center;
    gap: 0.8rem;
    padding: 0.5rem 0;
}

.admin__field-option.column-item {
    cursor: move;
    transition: background 0.2s;
}

.admin__field-option.column-item:hover {
    background: #f0f0f0;
}

/* Drag & drop CSS removed - only sort remains */

.admin__control-checkbox {
    width: 1.6rem;
    height: 1.6rem;
    cursor: pointer;
}

.admin__field-label {
    font-size: 1.1rem;
    color: #303030;
    cursor: pointer;
    margin: 0;
}

.data-grid-filters-actions-wrap {
    position: relative;
    width: 100%;
}

.data-grid-filters-action-wrap {
    width: 100%;
}

.data-grid-filters-action-wrap button {
    background: #fff;
    border: 1px solid #adadad;
    padding: 0.5rem 1rem;
    font-size: 1.1rem;
    color: #303030;
    border-radius: 0.3rem;
    cursor: pointer;
    width: 100%;
    text-align: left;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.data-grid-filters-action-wrap button::after {
    content: '▼';
    font-size: 0.8rem;
    transition: transform 0.2s;
}

.data-grid-filters-actions-wrap.show .data-grid-filters-action-wrap button::after {
    transform: rotate(180deg);
}

.data-grid-filters-action-wrap button:hover,
.data-grid-filters-action-wrap button._active {
    border-color: #007bdb;
    color: #007bdb;
}

.admin__data-grid-filters-wrap {
    position: relative;
    width: 100%;
    z-index: 1000;
    display: none;
    background: #fff;
    border: 1px solid #adadad;
    border-top: none;
    border-radius: 0 0 0.3rem 0.3rem;
    box-shadow: 0 3px 3px rgba(0,0,0,0.15);
    padding: 2rem;
    margin-top: -0.3rem;
}

.data-grid-filters-actions-wrap.show .admin__data-grid-filters-wrap {
    display: block;
}

#filters-container {
    max-height: 0;
    overflow: hidden;
    opacity: 0;
    transform: translateY(-10px);
    transition: max-height 0.4s cubic-bezier(0.4, 0, 0.2, 1), opacity 0.4s cubic-bezier(0.4, 0, 0.2, 1), transform 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    pointer-events: none;
    visibility: hidden;
}

#filters-container.show {
    max-height: 2000px;
    opacity: 1;
    transform: translateY(0);
    transition: max-height 0.4s cubic-bezier(0.4, 0, 0.2, 1), opacity 0.4s cubic-bezier(0.4, 0, 0.2, 1), transform 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    pointer-events: auto !important;
    overflow: visible;
    visibility: visible;
}

.admin__form-field {
    margin-bottom: 1.5rem;
}

.admin__form-field-legend {
    font-size: 1.2rem;
    font-weight: 600;
    color: #303030;
    margin-bottom: 0.8rem;
    display: block;
}

.admin__form-field-label {
    font-size: 1.1rem;
    color: #303030;
    margin-bottom: 0.5rem;
    display: block;
}

.admin__control-text,
.admin__control-select {
    width: 100%;
    padding: 0.5rem 0.8rem;
    font-size: 1.1rem;
    border: 1px solid #adadad;
    border-radius: 0.3rem;
}

.admin__data-grid-filters-footer {
    display: flex;
    justify-content: flex-end;
    gap: 1rem;
    margin-top: 2rem;
    padding-top: 1.5rem;
    border-top: 1px solid #e3e3e3;
}

.action-tertiary {
    padding: 0.5rem 1.2rem;
    font-size: 1.1rem;
    border-radius: 0.3rem;
    cursor: pointer;
    border: 1px solid #adadad;
    background: #fff;
    color: #303030;
}

/* Secondary buttons styling */
.action-secondary,
.btn-secondary,
.btn.btn-secondary,
button.secondary,
button.btn-secondary {
    background-color: #514943 !important;
    border-color: #514943 !important;
    color: #fff !important;
    text-shadow: 1px 1px 1px rgba(0, 0, 0, 0.3) !important;
    font-size: 1.6rem !important;
    letter-spacing: .025em !important;
    padding-bottom: .6875em !important;
    padding-top: .6875em !important;
    border: 1px solid !important;
    border-radius: 0 !important;
    display: inline-block !important;
    font-weight: 600 !important;
    line-height: 1.36 !important;
    padding: .6rem 1em .6rem !important;
    text-align: center !important;
    vertical-align: baseline !important;
    cursor: pointer;
    text-decoration: none;
    transition: background 0.2s, border-color 0.2s;
}

.action-secondary:hover,
.btn-secondary:hover,
.btn.btn-secondary:hover,
button.secondary:hover,
button.btn-secondary:hover {
    background-color: #3d3d3d !important;
    border-color: #3d3d3d !important;
    color: #fff !important;
}

.admin__data-grid {
    background: #fff;
    border: 1px solid #e3e3e3;
    border-radius: 0.3rem;
    overflow: hidden;
    margin-top: 1rem;
    clear: both;
}

.admin__data-grid-wrapper {
    max-height: 60rem;
    overflow-y: auto;
    overflow-x: auto;
    position: relative;
}

.admin__data-grid-wrapper::-webkit-scrollbar {
    width: 1.2rem;
    height: 1.2rem;
}

.admin__data-grid-wrapper::-webkit-scrollbar-track {
    background: #f1f1f1;
}

.admin__data-grid-wrapper::-webkit-scrollbar-thumb {
    background: #888;
    border-radius: 0.6rem;
}

.admin__data-grid-wrapper::-webkit-scrollbar-thumb:hover {
    background: #555;
}

#products-store-preloader {
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.5);
    z-index: 9999;
    display: none;
    align-items: center;
    justify-content: center;
    flex-direction: column;
    gap: 1rem;
}
#products-store-preloader._visible {
    display: flex;
}
#products-store-preloader .store-preloader-spinner {
    width: 48px;
    height: 48px;
    border: 4px solid rgba(255,255,255,0.3);
    border-top-color: #eb5202;
    border-radius: 50%;
    animation: products-store-spin 0.8s linear infinite;
}
#products-store-preloader .store-preloader-msg {
    color: #fff;
    font-size: 1rem;
    font-weight: 500;
    text-shadow: 0 1px 2px rgba(0,0,0,0.5);
}
@keyframes products-store-spin {
    to { transform: rotate(360deg); }
}

.admin__data-grid table {
    width: 100%;
    border-collapse: collapse;
    font-size: 1.1rem;
}

.admin__data-grid thead {
    background-color: #514943;
    border: .1rem solid #8a837f;
    border-left-color: transparent;
    position: sticky;
    top: 0;
    z-index: 10;
}

.admin__data-grid th {
    background-color: #514943;
    border-top: .1rem solid #8a837f;
    border-bottom: .1rem solid #8a837f;
    border-left: transparent;
    border-right: .1rem solid #8a837f;
    color: #fff;
    font-weight: 600;
    padding: 0.5rem 0.75rem;
    text-align: left;
    font-size: 1rem;
    white-space: nowrap;
}

.admin__data-grid th._sortable {
    cursor: pointer;
    user-select: none;
    position: relative;
}

.admin__data-grid th._sortable a {
    color: #f7f3eb;
    text-decoration: none;
    display: flex;
    align-items: center;
    justify-content: space-between;
    width: 100%;
}

.admin__data-grid th._sortable:hover {
    background: #5a524c;
}

.admin__data-grid th._sortable a::after {
    content: '⇅';
    font-size: 0.9rem;
    color: rgba(247, 243, 235, 0.5);
    opacity: 0.5;
    margin-left: 0.5rem;
}

.admin__data-grid th._sortable._ascend a::after {
    content: '↑';
    opacity: 1;
    color: #f7f3eb;
}

.admin__data-grid th._sortable._descend a::after {
    content: '↓';
    opacity: 1;
    color: #f7f3eb;
}

.admin__data-grid td {
    padding: 0.5rem 0.75rem;
    border-bottom: 1px solid #e3e3e3;
    border-right: .1rem dashed #d6d6d6;
    color: #303030;
    font-size: 0.9rem;
}

.admin__data-grid tbody tr:nth-child(odd) {
    background: #fff;
}

.admin__data-grid tbody tr:nth-child(even) {
    background: #f5f5f5;
}

.admin__data-grid tbody tr:hover {
    background: #f8f8f8;
}

.data-grid-multicheck-cell {
    width: 3rem;
}

.admin__control-checkbox {
    width: 1.6rem;
    height: 1.6rem;
    cursor: pointer;
}

.product-thumbnail {
    width: 5rem;
    height: 5rem;
    object-fit: cover;
    background: #fff;
    border: 1px solid #e3e3e3;
    text-align: center;
}

.admin__data-grid-pager-wrap {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1rem 2rem;
    background: #fff;
    border-top: 1px solid #e3e3e3;
}

.admin__control-support-text {
    font-size: 1.1rem;
    color: #666;
}

.admin__data-grid-pager {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.action-previous,
.action-next {
    padding: 0.4rem 0.8rem;
    border: 1px solid #adadad;
    background: #fff;
    color: #303030;
    border-radius: 0.3rem;
    cursor: pointer;
    font-size: 1.1rem;
}

.action-previous:hover:not(:disabled),
.action-next:hover:not(:disabled) {
    border-color: #007bdb;
    color: #007bdb;
}

.action-previous:disabled,
.action-next:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

.action-select-wrap {
    position: relative;
    display: inline-block;
}

.action-select {
    background: #fff;
    border: 1px solid #adadad;
    padding: 0.5rem 1rem;
    font-size: 1.1rem;
    color: #303030;
    border-radius: 0.3rem;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    width: 100%;
    justify-content: space-between;
    position: relative;
}

.action-select::after {
    content: '▼';
    font-size: 0.8rem;
    margin-left: 0.5rem;
    transition: transform 0.2s;
}

.action-select-wrap._active .action-select::after {
    transform: rotate(180deg);
}

.action-select:hover,
.action-select-wrap._active .action-select {
    border-color: #007bdb;
    color: #007bdb;
}

.action-menu-items {
    position: absolute;
    top: 100%;
    left: 0;
    z-index: 1000;
    display: none;
    min-width: 20rem;
    background: #fff;
    border: 1px solid #007bdb;
    border-radius: 0.3rem;
    box-shadow: 0 3px 3px rgba(0,0,0,0.15);
    margin-top: 0.2rem;
}

.action-select-wrap._active .action-menu-items {
    display: block;
}

.action-menu {
    list-style: none;
    margin: 0;
    padding: 0.5rem 0;
}

.action-menu li {
    margin: 0;
    position: relative;
}

.action-menu-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0.6rem 1.2rem;
    color: #303030;
    text-decoration: none;
    font-size: 1.1rem;
    cursor: pointer;
    transition: background 0.2s;
    width: 100%;
    box-sizing: border-box;
}

.action-menu-item:hover {
    background: #f0f0f0;
}

.action-menu li._parent > .action-menu-item::after {
    content: '▶';
    font-size: 0.7rem;
    margin-left: 0.5rem;
    color: #666;
}

.action-submenu {
    display: none;
    list-style: none;
    margin: 0;
    padding: 0;
    background: #fff;
    border: 1px solid #007bdb;
    border-radius: 0.3rem;
    box-shadow: 0 3px 3px rgba(0,0,0,0.15);
    position: absolute;
    left: 100%;
    top: 0;
    min-width: 15rem;
    margin-left: 0.2rem;
    z-index: 1001;
}

.action-menu li._parent._active > .action-submenu {
    display: block;
}

.action-menu li._parent._active > .action-menu-item {
    background: #f0f0f0;
}

.action-menu-item {
    display: block;
    padding: 0.6rem 1.2rem;
    color: #303030;
    text-decoration: none;
    font-size: 1.1rem;
    cursor: pointer;
    transition: background 0.1s;
}

.action-menu-item:hover {
    background: #e8f4f8;
    color: #303030;
}

.action-menu li._parent {
    position: relative;
}

.action-submenu {
    display: none;
    list-style: none;
    margin: 0;
    padding: 0;
    background: #f8f8f8;
    border-top: 1px solid #e3e3e3;
}

.action-menu li._parent._active .action-submenu {
    display: block;
}

.action-dropdown-menu-link {
    display: block;
    padding: 0.6rem 1.2rem;
    color: #303030;
    text-decoration: none;
    font-size: 1.1rem;
    cursor: pointer;
}

.action-dropdown-menu-link:hover {
    background: #e8f4f8;
    color: #303030;
}

.admin__action-dropdown-menu-header {
    padding: 0.8rem 1.2rem;
    font-size: 1.1rem;
    font-weight: 600;
    color: #303030;
    border-bottom: 1px solid #e3e3e3;
}

.admin__action-dropdown-menu-content {
    max-height: 30rem;
    overflow-y: auto;
    padding: 0.5rem 0;
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 0.5rem 1rem;
}

.admin__action-dropdown-menu-footer {
    display: flex;
    justify-content: space-between;
    gap: 1rem;
    padding: 1rem;
    border-top: 1px solid #e3e3e3;
    margin-top: 0.5rem;
}

.data-grid-search-label {
    font-size: 1.1rem;
    color: #303030;
    margin-right: 0.5rem;
}

.search-reset-x:hover {
    color: #303030 !important;
    background: #eee !important;
}

/* Brand Select2 - ista širina i stil kao admin__control-select */
#filter-brand-id + .select2-container {
    width: 100% !important;
    max-width: 100% !important;
    display: block !important;
    min-width: 0 !important;
}
#filter-brand-id + .select2-container .select2-selection--single {
    height: auto !important;
    min-height: 2.5rem !important;
    padding: 0.5rem 0.8rem !important;
    border: 1px solid #adadad !important;
    border-radius: 0.3rem !important;
    box-sizing: border-box !important;
}
/* Grid: omogući Brand koloni da se ravnomerno deli */
#advanced-filters-form .admin__form-field {
    min-width: 0;
}
</style>
@endpush

@section('page-title', __('catalog::catalog.products'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('catalog::catalog.products'),
    'breadcrumbs' => [
        ['label' => __('admin.catalog'), 'url' => route('catalog.products.index')],
        ['label' => __('catalog::catalog.products'), 'url' => null],
    ],
])
@endsection

@section('content')
{{-- Page Main Actions - Row 1: Active Filters (left) + Actions (right) --}}
<div class="page-main-actions">
    <div class="page-actions">
        {{-- Active Filters (Left) --}}
        <div class="active-filters">
            @php
                $activeFilters = [];
                if (!empty($filters['id_from']) || !empty($filters['id_to'])) {
                    $idRange = ($filters['id_from'] ?? '') . ' - ' . ($filters['id_to'] ?? '');
                    $activeFilters[] = ['label' => 'ID', 'value' => trim($idRange, ' -'), 'key' => 'id_range'];
                }
                if (!empty($filters['search'])) $activeFilters[] = ['label' => 'Name', 'value' => $filters['search'], 'key' => 'search'];
                if ($filters['enabled'] !== '' && $filters['enabled'] !== null) $activeFilters[] = ['label' => 'Enabled', 'value' => ($filters['enabled'] === '1' || $filters['enabled'] === 'true') ? 'Yes' : 'No', 'key' => 'enabled'];
                if (!empty($filters['brand_id'])) {
                    $brand = $brands->firstWhere('id', $filters['brand_id']);
                    if ($brand) $activeFilters[] = ['label' => 'Brand', 'value' => $brand->getName(), 'key' => 'brand_id'];
                }
                if (!empty($filters['category_id'])) {
                    $category = $categories->firstWhere('id', $filters['category_id']);
                    if ($category) $activeFilters[] = ['label' => 'Category', 'value' => $category->name, 'key' => 'category_id'];
                }
                if (!empty($filters['sku'])) $activeFilters[] = ['label' => 'SKU', 'value' => $filters['sku'], 'key' => 'sku'];
                if (!empty($filters['type'])) {
                    $typeLabels = ['simple' => 'Simple', 'configurable' => 'Configurable', 'grouped' => 'Grouped', 'virtual' => 'Virtual', 'bundle' => 'Bundle', 'downloadable' => 'Downloadable'];
                    $activeFilters[] = ['label' => 'Type', 'value' => $typeLabels[$filters['type']] ?? $filters['type'], 'key' => 'type'];
                }
                if (!empty($filters['visibility'])) {
                    $visLabels = ['catalog' => 'Catalog', 'search' => 'Search', 'both' => 'Catalog, Search', 'not_visible' => 'Not Visible'];
                    $activeFilters[] = ['label' => 'Visibility', 'value' => $visLabels[$filters['visibility']] ?? $filters['visibility'], 'key' => 'visibility'];
                }
                if (!empty($filters['price_from']) || !empty($filters['price_to'])) {
                    $priceRange = '';
                    if (!empty($filters['price_from'])) $priceRange .= $filters['price_from'];
                    $priceRange .= ' - ';
                    if (!empty($filters['price_to'])) $priceRange .= $filters['price_to'];
                    $activeFilters[] = ['label' => 'Price', 'value' => $priceRange, 'key' => 'price'];
                }
            @endphp
                @foreach($activeFilters as $filter)
                @php
                    $removeKeys = $filter['key'] === 'price' ? ['price_from', 'price_to'] : ($filter['key'] === 'id_range' ? ['id_from', 'id_to'] : [$filter['key']]);
                    $removeFilterParams = request()->except(array_merge($removeKeys, ['page']));
                    $removeFilterParams = array_filter($removeFilterParams, function($value) {
                        return $value !== '' && $value !== null;
                    });
                @endphp
                <div class="filter-chip">
                    <span class="filter-label">{{ $filter['label'] }}:</span>
                    <span class="filter-value">{{ $filter['value'] }}</span>
                    <a href="{{ route('catalog.products.index', $removeFilterParams) }}" class="filter-remove" title="Remove filter">×</a>
                </div>
            @endforeach
        </div>

        {{-- Store View Selector (Left side of actions) --}}
        <div class="page-actions-left" style="display: flex; align-items: center; gap: 0.5rem;">
            <svg width="18" height="18" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" style="flex-shrink: 0; color: #666;">
                <path d="M2 2.5a.5.5 0 0 1 .5-.5h11a.5.5 0 0 1 .5.5v11a.5.5 0 0 1-.5.5h-11a.5.5 0 0 1-.5-.5v-11zM3 3v10h10V3H3zm2 1h6v1H5V4zm0 2h6v1H5V6zm0 2h6v1H5V8zm0 2h4v1H5v-1z" fill="currentColor"/>
            </svg>
            <select class="admin__control-select" id="store-scope-select" style="width: auto; min-width: 12rem; padding: 0.5rem 1rem; font-size: 1.1rem; border: 1px solid #adadad; border-radius: 0.3rem;">
                <option value="" {{ ($filters['store_id'] ?? '') === '' ? 'selected' : '' }}>All Store Views</option>
                @foreach($stores ?? [] as $store)
                    <option value="{{ $store->id }}" {{ ($filters['store_id'] ?? '') == $store->id ? 'selected' : '' }}>{{ $store->name }}</option>
                @endforeach
            </select>
        </div>

        {{-- Actions (Right) --}}
        <div class="page-actions-buttons">
            <div id="add_new_product" title="Add Product" class="actions-split">
                <a href="{{ route('catalog.products.create') }}" id="add_new_product-button" title="Add Product" class="action-default primary add">
                    <span>Add Product</span>
                </a>
                <button title="Add Product" class="action-toggle primary add" onclick="this.closest('.actions-split').classList.toggle('show')">
                </button>
                <ul class="dropdown-menu">
                    <li><a href="{{ route('catalog.products.create', ['type' => 'simple']) }}" class="item item-default">Simple Product</a></li>
                    <li><a href="{{ route('catalog.products.create', ['type' => 'configurable']) }}" class="item">Configurable Product</a></li>
                    <li><a href="{{ route('catalog.products.create', ['type' => 'grouped']) }}" class="item">Grouped Product</a></li>
                    <li><a href="{{ route('catalog.products.create', ['type' => 'virtual']) }}" class="item">Virtual Product</a></li>
                    <li><a href="{{ route('catalog.products.create', ['type' => 'bundle']) }}" class="item">Bundle Product</a></li>
                    <li><a href="{{ route('catalog.products.create', ['type' => 'downloadable']) }}" class="item">Downloadable Product</a></li>
                </ul>
            </div>
        </div>
    </div>
</div>

{{-- Search Row with Store View, Columns, and Filters --}}
<div class="admin__data-grid-header" style="padding: 1rem 1.5rem; margin: 0 0 0 0; background: #fff; border-bottom: 1px solid #e3e3e3; display: block !important; visibility: visible !important;">
    <div class="data-grid-search-control-wrap" style="display: flex; justify-content: space-between; align-items: center; gap: 1rem;">
        <div id="search-wrap" style="display: flex; gap: 0.5rem; align-items: center; flex: 1;">
            <label class="data-grid-search-label" style="font-size: 1.1rem; color: #303030;">Search</label>
            <div style="position: relative; display: inline-block;">
                <input id="products-search-input" class="admin__control-text data-grid-search-control" type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search by keyword" style="width: 20rem; padding: 0.5rem 2rem 0.5rem 0.8rem; font-size: 1.1rem;" data-index-url="{{ route('catalog.products.index') }}">
                <button type="button" id="search-reset-btn" class="search-reset-x" title="Reset search" style="display: {{ !empty($filters['search']) ? 'flex' : 'none' }}; position: absolute; right: 0.5rem; top: 50%; transform: translateY(-50%); background: none; border: none; color: #999; cursor: pointer; padding: 0; width: 1.4rem; height: 1.4rem; align-items: center; justify-content: center; border-radius: 50%; font-size: 1.3rem; line-height: 1;">×</button>
            </div>
            <button class="action-submit" type="button" id="search-submit-btn" style="padding: 0.5rem 1rem; font-size: 1.1rem; background: #fff; border: 1px solid #adadad; color: #303030; border-radius: 0.3rem; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; width: 2.5rem; height: 2.5rem;" title="Search">
                <svg width="20" height="20" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" style="flex-shrink: 0;">
                    <path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001c.03.04 0.062.078 0.098 0.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1.007 1.007 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0z" fill="currentColor"/>
                </svg>
            </button>
        </div>
        <div style="display: flex; align-items: center; gap: 0.5rem;">
            @php
                $hasActiveFilters = count($activeFilters ?? []) > 0;
            @endphp
            {{-- Reset all filters - visible only when filters are active --}}
            <a href="{{ route('catalog.products.index') }}" id="reset-all-filters-btn" class="action-default" title="Reset filters" style="background: #f5f5f5; border: 1px solid #adadad; padding: 0.5rem 1rem; font-size: 1.1rem; color: #514943; border-radius: 0.3rem; cursor: pointer; text-decoration: none; display: {{ $hasActiveFilters ? 'inline-flex' : 'none' }}; align-items: center; gap: 0.5rem;">
                <span style="font-size: 1.2rem; line-height: 1;">×</span>
                <span>Reset</span>
            </a>
            {{-- Filters Toggle Button --}}
            <button class="action-default" data-action="grid-filter-expand" type="button" id="filters-toggle-btn" onclick="toggleFilters()" style="background: #e3e3e3; border: 1px solid #adadad; padding: 0.5rem 1rem; font-size: 1.1rem; color: #514943; border-radius: 0.3rem; cursor: pointer; position: relative; display: inline-flex; align-items: center; gap: 0.5rem;">
                <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" style="flex-shrink: 0;">
                    <path d="M1.5 3.5a.5.5 0 0 1 .5-.5h12a.5.5 0 0 1 0 1H2a.5.5 0 0 1-.5-.5zM3 7.5a.5.5 0 0 1 .5-.5h9a.5.5 0 0 1 0 1h-9a.5.5 0 0 1-.5-.5zm2 4a.5.5 0 0 1 .5-.5h5a.5.5 0 0 1 0 1h-5a.5.5 0 0 1-.5-.5z" fill="currentColor"/>
                </svg>
                <span>Filters</span>
                <span style="display: inline-block; margin-left: 0; transition: transform 0.2s ease-in-out;">▼</span>
            </button>

            {{-- Columns Selector (Second) --}}
            <div class="admin__action-dropdown-wrap admin__data-grid-action-columns" id="columns-dropdown-wrap" style="position: relative;">
                <button class="admin__action-dropdown" type="button" onclick="
                    const dropdown = document.getElementById('columns-dropdown-wrap');
                    const isOpen = dropdown.classList.contains('show');
                    dropdown.classList.toggle('show');
                    if (!isOpen) {
                        setTimeout(() => {
                            const menu = dropdown.querySelector('.admin__action-dropdown-menu');
                            // Removed drag & drop from dropdown - now in thead
                            // No need to initialize dropdown drag & drop anymore
                        }, 50);
                    }
                " style="background: #fff; border: 1px solid #adadad; padding: 0.5rem 1rem; font-size: 1.1rem; color: #303030; border-radius: 0.3rem; cursor: pointer; display: inline-flex; align-items: center; gap: 0.5rem;">
                    <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" style="flex-shrink: 0;">
                        <path d="M2 2.5a.5.5 0 0 1 .5-.5h11a.5.5 0 0 1 0 1h-11a.5.5 0 0 1-.5-.5zm0 3a.5.5 0 0 1 .5-.5h11a.5.5 0 0 1 0 1h-11a.5.5 0 0 1-.5-.5zm0 3a.5.5 0 0 1 .5-.5h11a.5.5 0 0 1 0 1h-11a.5.5 0 0 1-.5-.5zm0 3a.5.5 0 0 1 .5-.5h11a.5.5 0 0 1 0 1h-11a.5.5 0 0 1-.5-.5z" fill="currentColor"/>
                    </svg>
                    <span class="admin__action-dropdown-text">Columns</span>
                </button>
                <div class="admin__action-dropdown-menu admin__data-grid-action-columns-menu _overflow" onclick="event.stopPropagation()" style="position: absolute; top: 100%; right: 0; left: auto; min-width: 50rem; max-width: 90vw; z-index: 1000;">
                    <div class="admin__action-dropdown-menu-header">{{ $visibleColumnsCount }} out of {{ $totalColumnsCount }} visible</div>
                    <div class="admin__action-dropdown-menu-content" id="columns-list" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.5rem 1rem; max-height: 30rem; overflow-y: auto;">
                        @foreach($availableColumns as $column)
                        <div class="admin__field-option column-item" data-column-key="{{ $column['key'] }}">
                            <input class="admin__control-checkbox" type="checkbox" id="col-{{ $column['key'] }}" name="visible_columns[]" value="{{ $column['key'] }}" {{ $column['visible'] ? 'checked' : '' }} onchange="updateVisibleColumnsCount()" onclick="event.stopPropagation()">
                            <label class="admin__field-label" for="col-{{ $column['key'] }}" onclick="event.stopPropagation()">{{ $column['label'] }}</label>
                        </div>
                        @endforeach
                    </div>
                    <div class="admin__action-dropdown-menu-footer">
                        <div class="admin__action-dropdown-footer-secondary-actions"><button class="action-tertiary" type="button">Reset</button></div>
                        <div class="admin__action-dropdown-footer-main-actions"><button class="action-tertiary" type="button" onclick="this.closest('.admin__action-dropdown-wrap').classList.remove('show')">Cancel</button></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Filters Section - Full Width Below Search Row --}}
<div id="filters-container" class="admin__data-grid-header" style="padding: 0; margin: 0 0 1rem 0; background: #fff; border-bottom: 1px solid #e3e3e3;">
    <div class="data-grid-filters-actions-wrap">
        {{-- Filters Panel --}}
        <div class="admin__data-grid-filters-wrap" data-part="filter-form" style="display: block; position: relative; width: 100%; border: none; border-radius: 0; box-shadow: none; padding: 2rem; margin: 0;">
                <fieldset class="admin__fieldset admin__data-grid-filters">
                    <legend class="admin__filters-legend">
                        <span>Advanced filter</span>
                    </legend>
                    <form id="advanced-filters-form" method="GET" action="{{ route('catalog.products.index') }}">
                        <input type="hidden" name="per_page" value="{{ $filters['per_page'] ?? 20 }}">
                        <input type="hidden" name="sort_by" value="{{ $filters['sort_by'] ?? 'id' }}">
                        <input type="hidden" name="sort_dir" value="{{ $filters['sort_dir'] ?? 'desc' }}">
                        <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 1.5rem; margin-bottom: 1.5rem;">
                            {{-- Row 1: ID, Price, Quantity, Store View --}}
                            
                            {{-- ID Range --}}
                            <fieldset class="admin__form-field" style="margin: 0;">
                                <legend class="admin__form-field-legend" style="font-weight: bold; font-size: 1.1rem; margin-bottom: 0.5rem;">ID</legend>
                                <div style="display: flex; gap: 0.5rem;">
                                    <div style="flex: 1;">
                                        <label class="admin__form-field-label" style="font-size: 0.9rem; margin-bottom: 0.25rem;">from</label>
                                        <input class="admin__control-text" type="number" name="id_from" value="{{ $filters['id_from'] ?? '' }}" placeholder="" style="width: 100%;">
                                    </div>
                                    <div style="flex: 1;">
                                        <label class="admin__form-field-label" style="font-size: 0.9rem; margin-bottom: 0.25rem;">to</label>
                                        <input class="admin__control-text" type="number" name="id_to" value="{{ $filters['id_to'] ?? '' }}" placeholder="" style="width: 100%;">
                                    </div>
                                </div>
                            </fieldset>

                            {{-- Price Range --}}
                            <fieldset class="admin__form-field" style="margin: 0;">
                                <legend class="admin__form-field-legend" style="font-weight: bold; font-size: 1.1rem; margin-bottom: 0.5rem;">Price</legend>
                                <div style="display: flex; gap: 0.5rem;">
                                    <div style="flex: 1;">
                                        <label class="admin__form-field-label" style="font-size: 0.9rem; margin-bottom: 0.25rem;">from</label>
                                        <input class="admin__control-text" type="number" name="price_from" value="{{ $filters['price_from'] ?? '' }}" step="0.01" placeholder="" style="width: 100%;">
                                    </div>
                                    <div style="flex: 1;">
                                        <label class="admin__form-field-label" style="font-size: 0.9rem; margin-bottom: 0.25rem;">to</label>
                                        <input class="admin__control-text" type="number" name="price_to" value="{{ $filters['price_to'] ?? '' }}" step="0.01" placeholder="" style="width: 100%;">
                                    </div>
                                </div>
                            </fieldset>

                            {{-- Quantity Range --}}
                            <fieldset class="admin__form-field" style="margin: 0;">
                                <legend class="admin__form-field-legend" style="font-weight: bold; font-size: 1.1rem; margin-bottom: 0.5rem;">Quantity</legend>
                                <div style="display: flex; gap: 0.5rem;">
                                    <div style="flex: 1;">
                                        <label class="admin__form-field-label" style="font-size: 0.9rem; margin-bottom: 0.25rem;">from</label>
                                        <input class="admin__control-text" type="number" name="quantity_from" value="{{ $filters['quantity_from'] ?? '' }}" placeholder="" style="width: 100%;">
                                    </div>
                                    <div style="flex: 1;">
                                        <label class="admin__form-field-label" style="font-size: 0.9rem; margin-bottom: 0.25rem;">to</label>
                                        <input class="admin__control-text" type="number" name="quantity_to" value="{{ $filters['quantity_to'] ?? '' }}" placeholder="" style="width: 100%;">
                                    </div>
                                </div>
                            </fieldset>

                            {{-- Store View --}}
                            <div class="admin__form-field" style="margin: 0;">
                                <label class="admin__form-field-label" style="font-weight: bold; font-size: 1.1rem; margin-bottom: 0.5rem;">Store View</label>
                                <div class="admin__form-field-control">
                                    <select class="admin__control-select" name="store_id" style="width: 100%;">
                                        <option value="">All Store Views</option>
                                        @foreach($stores ?? [] as $store)
                                            <option value="{{ $store->id }}" {{ ($filters['store_id'] ?? '') == $store->id ? 'selected' : '' }}>{{ $store->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 1.5rem; margin-bottom: 1.5rem;">
                            {{-- Row 2: Name, Type, SKU --}}
                            
                            {{-- Name --}}
                            <div class="admin__form-field" style="margin: 0;">
                                <label class="admin__form-field-label" style="font-weight: bold; font-size: 1.1rem; margin-bottom: 0.5rem;">Name</label>
                                <div class="admin__form-field-control">
                                    <input class="admin__control-text" type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="" style="width: 100%;">
                                </div>
                            </div>

                            {{-- Type --}}
                            <div class="admin__form-field" style="margin: 0;">
                                <label class="admin__form-field-label" style="font-weight: bold; font-size: 1.1rem; margin-bottom: 0.5rem;">Type</label>
                                <div class="admin__form-field-control">
                                    <select class="admin__control-select" name="type" style="width: 100%;">
                                        <option value=""> </option>
                                        <option value="simple" {{ ($filters['type'] ?? '') === 'simple' ? 'selected' : '' }}>Simple Product</option>
                                        <option value="configurable" {{ ($filters['type'] ?? '') === 'configurable' ? 'selected' : '' }}>Configurable Product</option>
                                        <option value="grouped" {{ ($filters['type'] ?? '') === 'grouped' ? 'selected' : '' }}>Grouped Product</option>
                                        <option value="virtual" {{ ($filters['type'] ?? '') === 'virtual' ? 'selected' : '' }}>Virtual Product</option>
                                        <option value="bundle" {{ ($filters['type'] ?? '') === 'bundle' ? 'selected' : '' }}>Bundle Product</option>
                                        <option value="downloadable" {{ ($filters['type'] ?? '') === 'downloadable' ? 'selected' : '' }}>Downloadable Product</option>
                                    </select>
                                </div>
                            </div>

                            {{-- SKU --}}
                            <div class="admin__form-field" style="margin: 0;">
                                <label class="admin__form-field-label" style="font-weight: bold; font-size: 1.1rem; margin-bottom: 0.5rem;">SKU</label>
                                <div class="admin__form-field-control">
                                    <input class="admin__control-text" type="text" name="sku" value="{{ $filters['sku'] ?? '' }}" placeholder="" style="width: 100%;">
                                </div>
                            </div>
                        </div>

                        <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 1.5rem; margin-bottom: 1.5rem;">
                            {{-- Row 3: Visibility, Status, Brand --}}
                            
                            {{-- Visibility --}}
                            <div class="admin__form-field" style="margin: 0;">
                                <label class="admin__form-field-label" style="font-weight: bold; font-size: 1.1rem; margin-bottom: 0.5rem;">Visibility</label>
                                <div class="admin__form-field-control">
                                    <select class="admin__control-select" name="visibility" style="width: 100%;">
                                        <option value=""> </option>
                                        <option value="catalog" {{ ($filters['visibility'] ?? '') === 'catalog' ? 'selected' : '' }}>Catalog</option>
                                        <option value="search" {{ ($filters['visibility'] ?? '') === 'search' ? 'selected' : '' }}>Search</option>
                                        <option value="both" {{ ($filters['visibility'] ?? '') === 'both' ? 'selected' : '' }}>Catalog, Search</option>
                                        <option value="not_visible" {{ ($filters['visibility'] ?? '') === 'not_visible' ? 'selected' : '' }}>Not Visible Individually</option>
                                    </select>
                                </div>
                            </div>

                            {{-- Enabled --}}
                            <div class="admin__form-field" style="margin: 0;">
                                <label class="admin__form-field-label" style="font-weight: bold; font-size: 1.1rem; margin-bottom: 0.5rem;">Enabled</label>
                                <div class="admin__form-field-control">
                                    <select class="admin__control-select" name="enabled" style="width: 100%;">
                                        <option value=""> </option>
                                        <option value="1" {{ ($filters['enabled'] ?? '') === '1' ? 'selected' : '' }}>Yes</option>
                                        <option value="0" {{ ($filters['enabled'] ?? '') === '0' ? 'selected' : '' }}>No</option>
                                    </select>
                                </div>
                            </div>

                            {{-- Brand (Select2 searchable) --}}
                            <div class="admin__form-field" style="margin: 0;">
                                <label class="admin__form-field-label" style="font-weight: bold; font-size: 1.1rem; margin-bottom: 0.5rem;">Brand</label>
                                <div class="admin__form-field-control">
                                    <select class="admin__control-select" name="brand_id" id="filter-brand-id" style="width: 100%;">
                                        <option value=""> </option>
                                        @foreach($brands as $brand)
                                            <option value="{{ $brand->id }}" {{ ($filters['brand_id'] ?? '') == $brand->id ? 'selected' : '' }}>{{ $brand->getName() }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 1.5rem; margin-bottom: 1.5rem;">
                            {{-- Row 4: Category --}}
                            
                            {{-- Category --}}
                            <div class="admin__form-field" style="margin: 0;">
                                <label class="admin__form-field-label" style="font-weight: bold; font-size: 1.1rem; margin-bottom: 0.5rem;">Category</label>
                                <div class="admin__form-field-control">
                                    <select class="admin__control-select" name="category_id" style="width: 100%;">
                                        <option value=""> </option>
                                        @foreach($categories as $category)
                                            <option value="{{ $category->id }}" {{ ($filters['category_id'] ?? '') == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="admin__data-grid-filters-footer">
                            <button class="action-tertiary" type="button" onclick="toggleFilters()">Cancel</button>
                            <button class="action-secondary" type="submit">Apply Filters</button>
                        </div>
                    </form>
                </fieldset>
        </div>
    </div>
</div>


{{-- Actions & Pagination Row --}}
<div class="admin__data-grid-header" style="padding: 1rem 1.5rem; margin: 0 0 1rem 0; background: #fff; border-bottom: 1px solid #e3e3e3;">
    <div style="display: flex; justify-content: space-between; align-items: center;">
        <div style="display: flex; align-items: center; gap: 1rem;">
            <div class="action-select-wrap" style="position: relative;">
                <button class="action-select" type="button" title="Select Items" onclick="this.closest('.action-select-wrap').classList.toggle('_active')">
                    <span>Actions</span>
                </button>
                <div class="action-menu-items">
                    <ul class="action-menu">
                        <li>
                            <form method="POST" action="{{ route('catalog.products.mass-delete') }}" id="mass-delete-form" style="display: none;">
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="ids" id="mass-delete-ids">
                            </form>
                            <span class="action-menu-item" onclick="massAction('delete')">Delete</span>
                        </li>
                        <li class="_parent">
                            <span class="action-menu-item" onclick="this.closest('li').classList.toggle('_active')">Change status</span>
                            <ul class="action-submenu">
                                <li>
                                    <form method="POST" action="{{ route('catalog.products.mass-update-status') }}" id="mass-enable-form" style="display: none;">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="ids" id="mass-enable-ids">
                                        <input type="hidden" name="enabled" value="1">
                                    </form>
                                    <span class="action-menu-item" onclick="massAction('enable')">Enable</span>
                                </li>
                                <li>
                                    <form method="POST" action="{{ route('catalog.products.mass-update-status') }}" id="mass-disable-form" style="display: none;">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="ids" id="mass-disable-ids">
                                        <input type="hidden" name="enabled" value="0">
                                    </form>
                                    <span class="action-menu-item" onclick="massAction('disable')">Disable</span>
                                </li>
                            </ul>
                        </li>
                        <li>
                            <span class="action-menu-item" onclick="alert('Update attributes functionality coming soon')">Update attributes</span>
                        </li>
                    </ul>
                </div>
            </div>
            <div class="admin__control-support-text" style="font-size: 1.1rem; color: #303030; font-weight: normal;">
                <span id="records-found">{{ $products->total() }} records found</span>
            </div>
            <div class="admin__control-support-text" id="selected-count-container" style="font-size: 1.1rem; color: #666; display: none;">
                <span id="selected-count">0</span> selected
            </div>
        </div>
        <div style="display: flex; align-items: center; gap: 1rem;">
            <div>
                    <div class="admin__data-grid-pager-wrap">
                        <div class="selectmenu">
                            <form method="GET" action="{{ route('catalog.products.index') }}" style="display: inline;">
                                @foreach(request()->except('per_page', 'page') as $key => $value)
                                    @if($value !== '' && $value !== null)
                                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                                    @endif
                                @endforeach
                                <select class="admin__control-select" name="per_page" onchange="this.form.submit()" style="width: auto; display: inline-block;">
                                    @foreach([20, 30, 50, 100, 200] as $n)
                                        <option value="{{ $n }}" {{ ($filters['per_page'] ?? 20) == $n ? 'selected' : '' }}>{{ $n }}</option>
                                    @endforeach
                                </select>
                            </form>
                            <label class="admin__control-support-text" style="margin-left: 0.5rem;">per page</label>
                        </div>
                        <div class="admin__data-grid-pager">
                            @php
                                // Helper function to clean URL parameters
                                $cleanUrl = function($url) {
                                    if (!$url) return $url;
                                    $parsed = parse_url($url);
                                    if (!isset($parsed['query'])) return $url;
                                    
                                    parse_str($parsed['query'], $params);
                                    $params = array_filter($params, function($value) {
                                        return $value !== '' && $value !== null;
                                    });
                                    
                                    $query = http_build_query($params);
                                    $cleanUrl = $parsed['path'];
                                    if ($query) {
                                        $cleanUrl .= '?' . $query;
                                    }
                                    if (isset($parsed['fragment'])) {
                                        $cleanUrl .= '#' . $parsed['fragment'];
                                    }
                                    return $cleanUrl;
                                };
                            @endphp
                            @if($products->onFirstPage())
                                <button class="action-previous" type="button" disabled>Previous</button>
                            @else
                                <a href="{{ $cleanUrl($products->previousPageUrl()) }}" class="action-previous">Previous</a>
                            @endif
                            <input class="admin__control-text" type="number" value="{{ $products->currentPage() }}" style="width: 4rem; text-align: center;" readonly>
                            <label class="admin__control-support-text">of {{ $products->lastPage() }}</label>
                            @if($products->hasMorePages())
                                <a href="{{ $cleanUrl($products->nextPageUrl()) }}" class="action-next">Next</a>
                            @else
                                <button class="action-next" type="button" disabled>Next</button>
                            @endif
                        </div>
                    </div>
            </div>
        </div>
    </div>
</div>

{{-- Data Grid Table --}}
<div id="products-store-preloader" class="" aria-hidden="true">
    <div class="store-preloader-spinner"></div>
    <span class="store-preloader-msg">{{ __('catalog::catalog.loading_products_for_store') }}</span>
</div>
<div class="admin__data-grid" style="display: block !important; visibility: visible !important; opacity: 1 !important;">
    <div class="admin__data-grid-wrapper" style="display: block !important; visibility: visible !important; opacity: 1 !important;">
        <table class="admin__data-grid-table">
            <thead>
                <tr>
                    <th class="data-grid-multicheck-cell">
                        <input class="admin__control-checkbox" type="checkbox" id="select-all">
                        <label for="select-all"></label>
                    </th>
                    @php
                        // Helper function to filter out empty parameters
                        $filterEmptyParams = function($params) {
                            return array_filter($params, function($value) {
                                return $value !== '' && $value !== null;
                            });
                        };
                        
                        $currentSort = $filters['sort_by'] ?? 'id';
                        $currentDir = $filters['sort_dir'] ?? 'desc';
                        $getSortUrl = function($column) use ($currentSort, $currentDir, $filters, $filterEmptyParams) {
                            $params = [];
                            
                            // Add only non-empty filter values
                            foreach ($filters as $key => $value) {
                                if ($key === 'sort_by' || $key === 'sort_dir' || $key === 'page') {
                                    continue; // Will be set separately
                                }
                                if ($value !== '' && $value !== null) {
                                    $params[$key] = $value;
                                }
                            }
                            
                            // Set sort parameters
                            if ($currentSort === $column) {
                                $params['sort_dir'] = $currentDir === 'asc' ? 'desc' : 'asc';
                            } else {
                                $params['sort_by'] = $column;
                                $params['sort_dir'] = 'asc';
                            }
                            
                            // Reset to first page
                            $params['page'] = 1;
                            
                            // Filter out empty params before generating URL
                            $params = $filterEmptyParams($params);
                            
                            return route('catalog.products.index', $params);
                        };
                        $getSortClass = function($column) use ($currentSort, $currentDir) {
                            if ($currentSort !== $column) return '';
                            return $currentDir === 'asc' ? '_ascend' : '_descend';
                        };
                    @endphp
                    <th class="data-grid-th _sortable {{ $getSortClass('id') }}" data-column="id">
                        <a href="{{ $getSortUrl('id') }}">
                            <span class="data-grid-cell-content">ID</span>
                        </a>
                    </th>
                    <th class="data-grid-th _draggable" data-column="thumbnail">
                        <span class="data-grid-cell-content">Thumbnail</span>
                    </th>
                    <th class="data-grid-th _sortable {{ $getSortClass('name') }}" data-column="name">
                        <a href="{{ $getSortUrl('name') }}">
                            <span class="data-grid-cell-content">Name</span>
                        </a>
                    </th>
                    <th class="data-grid-th _sortable {{ $getSortClass('type') }}" data-column="type">
                        <a href="{{ $getSortUrl('type') }}">
                            <span class="data-grid-cell-content">Type</span>
                        </a>
                    </th>
                    <th class="data-grid-th _sortable {{ $getSortClass('sku') }}" data-column="sku">
                        <a href="{{ $getSortUrl('sku') }}">
                            <span class="data-grid-cell-content">SKU</span>
                        </a>
                    </th>
                    <th class="data-grid-th _draggable" data-column="brand">
                        <span class="data-grid-cell-content">Brand</span>
                    </th>
                    <th class="data-grid-th _sortable {{ $getSortClass('price') }}" data-column="price">
                        <a href="{{ $getSortUrl('price') }}">
                            <span class="data-grid-cell-content">Price</span>
                        </a>
                    </th>
                    <th class="data-grid-th _sortable {{ $getSortClass('quantity') }}" data-column="quantity">
                        <a href="{{ $getSortUrl('quantity') }}">
                            <span class="data-grid-cell-content">Quantity</span>
                        </a>
                    </th>
                    <th class="data-grid-th _draggable" data-column="salable_quantity">
                        <span class="data-grid-cell-content">Salable Quantity</span>
                    </th>
                    <th class="data-grid-th _sortable {{ $getSortClass('visibility') }}" data-column="visibility">
                        <a href="{{ $getSortUrl('visibility') }}">
                            <span class="data-grid-cell-content">Visibility</span>
                        </a>
                    </th>
                    <th class="data-grid-th _sortable {{ $getSortClass('enabled') }}" data-column="status">
                        <a href="{{ $getSortUrl('enabled') }}">
                            <span class="data-grid-cell-content">Enabled</span>
                        </a>
                    </th>
                    <th class="data-grid-th _sortable {{ $getSortClass('websites') }}" data-column="websites">
                        <a href="{{ $getSortUrl('websites') }}">
                            <span class="data-grid-cell-content">Websites</span>
                        </a>
                    </th>
                    <th class="data-grid-th" data-column="action">
                        <span class="data-grid-cell-content">Action</span>
                    </th>
                </tr>
            </thead>
            <tbody id="products-table-body">
                @forelse($products as $product)
                <tr>
                    <td class="data-grid-multicheck-cell">
                        <input class="admin__control-checkbox" type="checkbox" name="selected[]" value="{{ $product->id }}">
                    </td>
                    <td data-column="id">{{ $product->id }}</td>
                    <td data-column="thumbnail">
                        @php
                            $primaryImage = $product->getMedia('images')->where('custom_properties.is_primary', true)->first()
                                ?? $product->getMedia('images')->first();
                            $thumbnailUrl = $primaryImage?->getUrl();
                        @endphp
                        @if($thumbnailUrl)
                            <img src="{{ $thumbnailUrl }}" alt="{{ $product->getName() }}" class="product-thumbnail">
                        @else
                            <div class="product-thumbnail" style="display: flex; align-items: center; justify-content: center; color: #999; font-size: 0.9rem;">No image</div>
                        @endif
                    </td>
                    <td data-column="name">
                        <a href="{{ route('catalog.products.edit', $product) }}" style="color: #303030; text-decoration: none; font-weight: 500;">{{ $product->getName() }}</a>
                    </td>
                    <td data-column="type">
                        @php
                            $typeLabels = [
                                'simple' => 'Simple Product',
                                'configurable' => 'Configurable Product',
                                'grouped' => 'Grouped Product',
                                'virtual' => 'Virtual Product',
                                'bundle' => 'Bundle Product',
                                'downloadable' => 'Downloadable Product',
                            ];
                        @endphp
                        {{ $typeLabels[$product->type ?? 'simple'] ?? 'Simple Product' }}
                    </td>
                    <td data-column="sku">{{ $product->sku ?? '-' }}</td>
                    <td data-column="brand">{{ $product->brand?->getName() ?? '-' }}</td>
                    <td data-column="price">{{ number_format($product->price / 100, 2) }} {{ function_exists('currentStore') && currentStore() ? currentStore()->currency : 'RSD' }}</td>
                    <td data-column="quantity">-</td>
                    <td data-column="salable_quantity">-</td>
                    <td data-column="visibility">Catalog, Search</td>
                    <td data-column="status">
                        <span style="padding: 0.3rem 0.8rem; border-radius: 0.3rem; font-size: 0.9rem; background: {{ $product->enabled ? '#d4edda' : '#f8d7da' }}; color: {{ $product->enabled ? '#155724' : '#721c24' }}; display: inline-block;">
                            {{ $product->enabled ? 'Enabled' : 'Disabled' }}
                        </span>
                    </td>
                    <td data-column="websites">
                        @if($product->stores->isNotEmpty())
                            @foreach($product->stores as $store)
                                <span style="display: inline-block; padding: 0.2rem 0.5rem; margin: 0.1rem; border-radius: 0.25rem; font-size: 0.85rem; background: #e8f4fc; color: #1976d2;">{{ $store->name }}</span>
                            @endforeach
                        @else
                            <span style="color: #999;">-</span>
                        @endif
                    </td>
                    <td data-column="action">
                        <a href="{{ route('catalog.products.edit', $product) }}" style="color: #303030; text-decoration: none; font-weight: 500;">Edit</a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="14" style="text-align: center; padding: 3rem; color: #666; font-size: 1.1rem;">
                        No products found
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@push('scripts')
<script>
function toggleFilters() {
    const filtersContainer = document.getElementById('filters-container');
    const filtersBtn = document.getElementById('filters-toggle-btn');
    
    if (!filtersContainer || !filtersBtn) return;
    
    const spans = filtersBtn.querySelectorAll('span');
    const arrow = spans.length > 1 ? spans[1] : null; // Get the second span (arrow)
    
    if (filtersContainer.classList.contains('show')) {
        filtersContainer.classList.remove('show');
        if (arrow) arrow.style.transform = 'rotate(0deg)';
    } else {
        filtersContainer.classList.add('show');
        if (arrow) arrow.style.transform = 'rotate(180deg)';
    }
}

document.addEventListener('DOMContentLoaded', function() {
    // Brand filter - Select2 searchable
    (function() {
        var el = document.getElementById('filter-brand-id');
        if (el && typeof $ !== 'undefined' && $.fn.select2) {
            $(el).select2({ placeholder: ' ', allowClear: true, width: '100%' });
        }
    })();

    // Toast notification from session (delete, mass actions, etc.)
    @if(session('success'))
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: {!! json_encode(session('success')) !!},
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true,
            });
        }
    @endif
    @if(session('error'))
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'error',
                title: {!! json_encode(session('error')) !!},
                showConfirmButton: false,
                timer: 4000,
                timerProgressBar: true,
            });
        }
    @endif

    const productsIndexUrl = '{{ route("catalog.products.index") }}';
    
    function isActiveFilterParam(k, v) {
        if (!v || String(v).trim() === '') return false;
        var defaults = { per_page: '20', sort_by: 'id', sort_dir: 'desc' };
        if (defaults[k] && String(v) === defaults[k]) return false;
        return true;
    }
    function updateResetButtonVisibility() {
        var btn = document.getElementById('reset-all-filters-btn');
        if (!btn) return;
        var u = new URL(window.location.href);
        var hasFilters = false;
        u.searchParams.forEach(function(v, k) {
            if (k !== 'page' && isActiveFilterParam(k, v)) { hasFilters = true; }
        });
        btn.style.display = hasFilters ? 'inline-flex' : 'none';
    }
    function productsAjaxFetch(params) {
        const url = new URL(productsIndexUrl, window.location.origin);
        Object.keys(params || {}).forEach(k => {
            const v = params[k];
            if (isActiveFilterParam(k, v)) {
                url.searchParams.set(k, v);
            }
        });
        const table = document.querySelector('.admin__data-grid-table');
        const recordsEl = document.getElementById('records-found');

        return fetch(url.toString(), {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            credentials: 'same-origin'
        }).then(function(r) {
            const ct = r.headers.get('content-type') || '';
            if (r.status >= 400 || !ct.includes('application/json')) {
                window.location.href = url.toString();
                return;
            }
            return r.json();
        }).then(function(data) {
            if (!data) return;
            if (data.html && table) {
                const temp = document.createElement('div');
                temp.innerHTML = '<table>' + data.html + '</table>';
                const newTbody = temp.querySelector('tbody');
                const oldTbody = table.querySelector('tbody');
                if (newTbody && oldTbody) {
                    table.replaceChild(newTbody, oldTbody);
                    if (typeof updateSelectedCount === 'function') updateSelectedCount();
                }
            }
            if (data.total !== undefined && recordsEl) {
                recordsEl.textContent = data.total + ' records found';
            }
            history.replaceState({}, '', url.toString());
            updateResetButtonVisibility();
            var sid = url.searchParams.get('store_id');
            var ss = document.getElementById('store-scope-select');
            var fs = document.querySelector('#advanced-filters-form select[name="store_id"]');
            if (ss) ss.value = sid || '';
            if (fs) fs.value = sid || '';
        }).catch(function() {
            window.location.href = url.toString();
        });
    }

    // Advanced filter form - AJAX submit (no page refresh)
    const advancedFiltersForm = document.getElementById('advanced-filters-form');
    if (advancedFiltersForm) {
        advancedFiltersForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const params = {};
            formData.forEach((value, key) => {
                if (value !== '' && value !== null && value !== undefined && String(value).trim() !== '') {
                    params[key] = value;
                }
            });
            productsAjaxFetch(params);
            toggleFilters(); // close filter panel
        });
    }

    // Store scope select - AJAX reload on change (same as filter)
    (function() {
        const storeSelect = document.getElementById('store-scope-select');
        const preloader = document.getElementById('products-store-preloader');
        if (!storeSelect) return;
        function getCurrentParams() {
            const u = new URL(window.location.href);
            const p = {};
            u.searchParams.forEach((v, k) => { if (k !== 'page') p[k] = v; });
            return p;
        }
        function showStorePreloader() {
            if (preloader) {
                preloader.classList.add('_visible');
                preloader.setAttribute('aria-hidden', 'false');
            }
        }
        function hideStorePreloader() {
            if (preloader) {
                preloader.classList.remove('_visible');
                preloader.setAttribute('aria-hidden', 'true');
            }
        }
        storeSelect.addEventListener('change', function() {
            const p = getCurrentParams();
            if (this.value) {
                p.store_id = this.value;
            } else {
                delete p.store_id;
            }
            showStorePreloader();
            productsAjaxFetch(p).finally(hideStorePreloader);
        });
    })();

    // AJAX Fast Search (no page refresh)
    (function() {
        const searchInput = document.getElementById('products-search-input');
        const searchResetBtn = document.getElementById('search-reset-btn');
        const searchSubmitBtn = document.getElementById('search-submit-btn');
        if (!searchInput) return;
        
        function getCurrentParams() {
            const u = new URL(window.location.href);
            const p = {};
            u.searchParams.forEach((v, k) => { if (k !== 'page') p[k] = v; });
            return p;
        }
        function doAjaxSearch(params) { productsAjaxFetch(params); }
        
        let searchTimeout;
        searchInput.addEventListener('input', function() {
            if (searchResetBtn) searchResetBtn.style.display = this.value.trim() ? 'flex' : 'none';
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                const p = getCurrentParams();
                p.search = this.value.trim();
                doAjaxSearch(p);
            }, 350);
        });
        
        searchInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                clearTimeout(searchTimeout);
                const p = getCurrentParams();
                p.search = this.value.trim();
                doAjaxSearch(p);
            }
        });
        
        if (searchSubmitBtn) {
            searchSubmitBtn.addEventListener('click', function() {
                const p = getCurrentParams();
                p.search = searchInput.value.trim();
                doAjaxSearch(p);
            });
        }
        
        if (searchResetBtn) {
            searchResetBtn.addEventListener('click', function() {
                searchInput.value = '';
                this.style.display = 'none';
                const p = getCurrentParams();
                delete p.search;
                doAjaxSearch(p);
            });
        }
    })();

    // Close dropdowns when clicking outside
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.actions-split')) {
            document.querySelectorAll('.actions-split').forEach(el => el.classList.remove('show'));
        }
        if (!e.target.closest('.admin__action-dropdown-wrap')) {
            document.querySelectorAll('.admin__action-dropdown-wrap').forEach(el => el.classList.remove('show'));
        }
        if (!e.target.closest('.data-grid-filters-actions-wrap')) {
            document.querySelectorAll('.data-grid-filters-actions-wrap').forEach(el => el.classList.remove('show'));
        }
        if (!e.target.closest('.action-select-wrap')) {
            document.querySelectorAll('.action-select-wrap').forEach(el => {
                el.classList.remove('_active');
                // Close all submenus
                el.querySelectorAll('li._parent').forEach(li => li.classList.remove('_active'));
            });
        }
    });
    
    // Close submenu when clicking on another parent item
    document.querySelectorAll('.action-menu li._parent > .action-menu-item').forEach(item => {
        item.addEventListener('click', function(e) {
            const currentParent = this.closest('li._parent');
            document.querySelectorAll('.action-menu li._parent').forEach(li => {
                if (li !== currentParent) {
                    li.classList.remove('_active');
                }
            });
        });
    });

    // Select all checkbox (use delegation so it works after AJAX table replace)
    const selectAll = document.getElementById('select-all');
    const gridTable = document.querySelector('.admin__data-grid-table');
    if (selectAll) {
        selectAll.addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('tbody input[type="checkbox"][name="selected[]"]');
            checkboxes.forEach(cb => cb.checked = this.checked);
            updateSelectedCount();
        });
    }

    if (gridTable) {
        gridTable.addEventListener('change', function(e) {
            if (e.target.matches('tbody input[type="checkbox"][name="selected[]"]')) {
                const checkboxes = document.querySelectorAll('tbody input[type="checkbox"][name="selected[]"]');
                const allChecked = Array.from(checkboxes).every(c => c.checked);
                const someChecked = Array.from(checkboxes).some(c => c.checked);
                if (selectAll) {
                    selectAll.checked = allChecked;
                    selectAll.indeterminate = someChecked && !allChecked;
                }
                updateSelectedCount();
            }
        });
    }

    function updateSelectedCount() {
        const checkboxes = document.querySelectorAll('tbody input[type="checkbox"][name="selected[]"]');
        const selected = Array.from(checkboxes).filter(cb => cb.checked);
        const countEl = document.getElementById('selected-count');
        const containerEl = document.getElementById('selected-count-container');
        if (countEl) {
            countEl.textContent = selected.length;
        }
        if (containerEl) {
            if (selected.length > 0) {
                containerEl.style.display = '';
            } else {
                containerEl.style.display = 'none';
            }
        }
    }

    // Initialize count
    updateSelectedCount();
    updateVisibleColumnsCount();
    updateResetButtonVisibility();
    
    // Drag & drop functionality removed - only sort remains
    
    // Close columns dropdown when clicking outside
    document.addEventListener('click', function(event) {
        const columnsDropdown = document.getElementById('columns-dropdown-wrap');
        if (columnsDropdown && !columnsDropdown.contains(event.target)) {
            columnsDropdown.classList.remove('show');
        }
    });
});

function massAction(action) {
    const checkboxes = document.querySelectorAll('tbody input[type="checkbox"][name="selected[]"]:checked');
    const ids = Array.from(checkboxes).map(cb => cb.value);

    if (ids.length === 0) {
        alert('Please select at least one product.');
        return;
    }

    let formId, confirmMsg;
    switch(action) {
        case 'delete':
            formId = 'mass-delete-form';
            confirmMsg = `Are you sure you want to delete ${ids.length} product(s)?`;
            break;
        case 'enable':
            formId = 'mass-enable-form';
            confirmMsg = `Are you sure you want to enable ${ids.length} product(s)?`;
            break;
        case 'disable':
            formId = 'mass-disable-form';
            confirmMsg = `Are you sure you want to disable ${ids.length} product(s)?`;
            break;
        default:
            return;
    }

    if (!confirm(confirmMsg)) {
        return;
    }

    const form = document.getElementById(formId);
    const idsInput = document.getElementById(formId.replace('-form', '-ids'));
    if (form && idsInput) {
        idsInput.value = ids.join(',');
        // Close dropdown and submenu
        document.querySelectorAll('.action-select-wrap').forEach(el => {
            el.classList.remove('_active');
            el.querySelectorAll('li._parent').forEach(li => li.classList.remove('_active'));
        });
        form.submit();
    }
}

function updateVisibleColumnsCount() {
    const menu = document.querySelector('.admin__data-grid-action-columns-menu');
    if (!menu) return;
    
    const allCheckboxes = menu.querySelectorAll('.admin__action-dropdown-menu-content input[type="checkbox"]');
    const checkedCheckboxes = menu.querySelectorAll('.admin__action-dropdown-menu-content input[type="checkbox"]:checked');
    const header = menu.querySelector('.admin__action-dropdown-menu-header');
    if (header) {
        header.textContent = `${checkedCheckboxes.length} out of ${allCheckboxes.length} visible`;
    }
    
    // Toggle table columns visibility based on all checkboxes
    allCheckboxes.forEach(checkbox => {
        const columnKey = checkbox.value;
        const tableHeaders = document.querySelectorAll(`th[data-column="${columnKey}"]`);
        const tableCells = document.querySelectorAll(`td[data-column="${columnKey}"]`);
        const isVisible = checkbox.checked;
        
        tableHeaders.forEach(th => {
            th.style.display = isVisible ? '' : 'none';
        });
        tableCells.forEach(td => {
            td.style.display = isVisible ? '' : 'none';
        });
    });
}

// Drag & drop functionality removed - only sort remains

// Old function for dropdown - keep for compatibility but don't use
function initColumnDragDrop() {
    const columnsList = document.getElementById('columns-list');
    if (!columnsList) return;
    
    const columnItems = columnsList.querySelectorAll('.column-item');
    
    columnItems.forEach((item) => {
        const columnKey = item.getAttribute('data-column-key');
        
        // Make only non-fixed columns draggable
        if (columnKey !== 'id' && columnKey !== 'action') {
            // Ensure draggable attribute is set
            item.setAttribute('draggable', 'true');
            
            // Make drag handle non-interactive so it doesn't block drag events
            const dragHandle = item.querySelector('.drag-handle');
            if (dragHandle) {
                dragHandle.style.pointerEvents = 'none';
            }
            
            // Remove existing listeners by cloning (to avoid duplicates)
            const dragStartHandler = function(e) {
                draggedElement = this;
                this.classList.add('dragging');
                this.style.opacity = '0.5';
                e.dataTransfer.effectAllowed = 'move';
            };
            
            const dragEndHandler = function(e) {
                this.classList.remove('dragging');
                this.style.opacity = '';
                draggedElement = null;
            };
            
            const dragOverHandler = function(e) {
                e.preventDefault();
                e.dataTransfer.dropEffect = 'move';
                
                if (this === draggedElement) return;
                
                const afterElement = getDragAfterElement(columnsList, e.clientY);
                
                if (afterElement == null) {
                    columnsList.appendChild(draggedElement);
                } else {
                    columnsList.insertBefore(draggedElement, afterElement);
                }
            };
            
            const dragEnterHandler = function(e) {
                e.preventDefault();
                if (this !== draggedElement) {
                    this.classList.add('drag-over');
                }
            };
            
            const dragLeaveHandler = function(e) {
                this.classList.remove('drag-over');
            };
            
            const dropHandler = function(e) {
                e.preventDefault();
                this.classList.remove('drag-over');
                
                if (this !== draggedElement) {
                    saveColumnOrder();
                    // Reorder both dropdown and table after user drag & drop
                    reorderTableColumns();
                }
            };
            
            // Remove old listeners if they exist
            item.removeEventListener('dragstart', dragStartHandler);
            item.removeEventListener('dragend', dragEndHandler);
            item.removeEventListener('dragover', dragOverHandler);
            item.removeEventListener('dragenter', dragEnterHandler);
            item.removeEventListener('dragleave', dragLeaveHandler);
            item.removeEventListener('drop', dropHandler);
            
            // Add new listeners
            item.addEventListener('dragstart', dragStartHandler);
            item.addEventListener('dragend', dragEndHandler);
            item.addEventListener('dragover', dragOverHandler);
            item.addEventListener('dragenter', dragEnterHandler);
            item.addEventListener('dragleave', dragLeaveHandler);
            item.addEventListener('drop', dropHandler);
        } else {
            // Make sure fixed columns are not draggable
            item.setAttribute('draggable', 'false');
        }
    });
}

function getDragAfterElement(container, y) {
    const draggableElements = [...container.querySelectorAll('.column-item:not(.dragging)')];
    
    return draggableElements.reduce((closest, child) => {
        const box = child.getBoundingClientRect();
        const offset = y - box.top - box.height / 2;
        
        if (offset < 0 && offset > closest.offset) {
            return { offset: offset, element: child };
        } else {
            return closest;
        }
    }, { offset: Number.NEGATIVE_INFINITY }).element;
}

function reorderTableColumns() {
    const columnsList = document.getElementById('columns-list');
    if (!columnsList) return;
    
    const columnItems = columnsList.querySelectorAll('.column-item');
    const columnOrder = Array.from(columnItems).map(item => item.getAttribute('data-column-key'));
    
    // Reorder thead
    const thead = document.querySelector('.admin__data-grid-table thead tr');
    if (!thead) return;
    
    const checkboxTh = thead.querySelector('.data-grid-multicheck-cell');
    const thElements = Array.from(thead.querySelectorAll('th[data-column]'));
    
    // Store references to all th elements (not cloned, actual references)
    const originalThs = {};
    thElements.forEach(th => {
        const key = th.getAttribute('data-column');
        originalThs[key] = th;
    });
    
    // Remove all th elements except checkbox
    thElements.forEach(th => {
        if (th !== checkboxTh) {
            th.remove();
        }
    });
    
    // Add checkbox first (if it exists and is not already first)
    if (checkboxTh && thead.firstChild !== checkboxTh) {
        thead.insertBefore(checkboxTh, thead.firstChild);
    }
    
    // Add ID first (if exists)
    if (originalThs['id']) {
        thead.appendChild(originalThs['id']);
    }
    
    // Add reorderable columns in new order (excluding id and action)
    const fixedColumns = ['id', 'action'];
    const reorderableColumns = columnOrder.filter(key => !fixedColumns.includes(key));
    reorderableColumns.forEach(columnKey => {
        if (originalThs[columnKey] && originalThs[columnKey] !== checkboxTh) {
            thead.appendChild(originalThs[columnKey]);
        }
    });
    
    // Add Action last (if exists)
    if (originalThs['action']) {
        thead.appendChild(originalThs['action']);
    }
    
    // Reorder tbody cells
    const tbody = document.querySelector('.admin__data-grid-table tbody');
    if (!tbody) return;
    
    const rows = tbody.querySelectorAll('tr');
    rows.forEach(row => {
        const checkboxTd = row.querySelector('.data-grid-multicheck-cell');
        const tdElements = Array.from(row.querySelectorAll('td[data-column]'));
        
        // Store references to all td elements (not cloned, actual references)
        const originalTds = {};
        tdElements.forEach(td => {
            const key = td.getAttribute('data-column');
            originalTds[key] = td;
        });
        
        // Remove all td elements except checkbox
        tdElements.forEach(td => {
            if (td !== checkboxTd) {
                td.remove();
            }
        });
        
        // Add checkbox first (if it exists and is not already first)
        if (checkboxTd && row.firstChild !== checkboxTd) {
            row.insertBefore(checkboxTd, row.firstChild);
        }
        
        // Add ID first (if exists)
        if (originalTds['id']) {
            row.appendChild(originalTds['id']);
        }
        
        // Add reorderable columns in new order (excluding id and action)
        const fixedColumns = ['id', 'action'];
        const reorderableColumns = columnOrder.filter(key => !fixedColumns.includes(key));
        reorderableColumns.forEach(columnKey => {
            if (originalTds[columnKey] && originalTds[columnKey] !== checkboxTd) {
                row.appendChild(originalTds[columnKey]);
            }
        });
        
        // Add Action last (if exists)
        if (originalTds['action']) {
            row.appendChild(originalTds['action']);
        }
    });
}

function saveColumnOrder() {
    const columnsList = document.getElementById('columns-list');
    if (!columnsList) return;
    
    const columnItems = columnsList.querySelectorAll('.column-item');
    const columnOrder = Array.from(columnItems).map(item => item.getAttribute('data-column-key'));
    
    localStorage.setItem('products_table_column_order', JSON.stringify(columnOrder));
}

function loadColumnOrder(reorderTable = false) {
    const savedOrder = localStorage.getItem('products_table_column_order');
    if (!savedOrder) return;
    
    try {
        const columnOrder = JSON.parse(savedOrder);
        const columnsList = document.getElementById('columns-list');
        if (!columnsList) return;
        
        const columnItems = Array.from(columnsList.querySelectorAll('.column-item'));
        const columnMap = {};
        columnItems.forEach(item => {
            const key = item.getAttribute('data-column-key');
            columnMap[key] = item;
        });
        
        // Only reorder if we have a saved order and it's different from current
        const currentOrder = columnItems.map(item => item.getAttribute('data-column-key'));
        const orderChanged = JSON.stringify(currentOrder) !== JSON.stringify(columnOrder);
        
        // Only reorder if order actually changed
        if (orderChanged) {
            // Clear current order
            columnItems.forEach(item => item.remove());
            
            // Add id first (if exists)
            if (columnMap['id']) {
                columnsList.appendChild(columnMap['id']);
            }
            
            // Add reorderable columns in saved order
            const fixedColumns = ['id', 'action'];
            const reorderableColumns = columnOrder.filter(key => !fixedColumns.includes(key));
            reorderableColumns.forEach(key => {
                if (columnMap[key]) {
                    columnsList.appendChild(columnMap[key]);
                }
            });
            
            // Add action last (if exists)
            if (columnMap['action']) {
                columnsList.appendChild(columnMap['action']);
            }
        }
        
        // Reorder table columns ONLY if explicitly requested (e.g., after drag & drop)
        if (reorderTable) {
            setTimeout(() => {
                reorderTableColumns();
            }, 100);
        }
    } catch (e) {
        console.error('Error loading column order:', e);
    }
}

</script>
@endpush
@endsection
