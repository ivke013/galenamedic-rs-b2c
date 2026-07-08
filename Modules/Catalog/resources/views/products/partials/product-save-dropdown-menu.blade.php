{{-- Save dropdown items (Save & New per product type, duplicate, close) --}}
@php
    $saveNewTypes = [
        \Modules\Catalog\App\Models\Product::TYPE_SIMPLE => __('catalog::catalog.simple_product'),
        \Modules\Catalog\App\Models\Product::TYPE_CONFIGURABLE => __('catalog::catalog.configurable_product'),
        \Modules\Catalog\App\Models\Product::TYPE_GROUPED => __('catalog::catalog.grouped_product'),
        \Modules\Catalog\App\Models\Product::TYPE_VIRTUAL => __('catalog::catalog.virtual_product'),
        \Modules\Catalog\App\Models\Product::TYPE_BUNDLE => __('catalog::catalog.bundle_product'),
        \Modules\Catalog\App\Models\Product::TYPE_DOWNLOADABLE => __('catalog::catalog.downloadable_product'),
    ];
@endphp
<li class="dropdown-submenu-header">{{ __('catalog::catalog.save_and_new', [], 'Save & New') }}</li>
@foreach($saveNewTypes as $typeKey => $typeLabel)
    <li>
        <span class="item" data-ui-id="save-button-item-new-{{ $typeKey }}" title="{{ __('catalog::catalog.save_and_new') }}: {{ $typeLabel }}"
              onclick="ProductForm && ProductForm.saveAndNew('{{ $typeKey }}')">
            {{ $typeLabel }}
        </span>
    </li>
@endforeach
<li class="dropdown-divider" role="separator"></li>
<li>
    <span class="item" data-ui-id="save-button-item-duplicate" onclick="ProductForm && ProductForm.saveAndDuplicate()">
        {{ __('catalog::catalog.save_and_duplicate') }}
    </span>
</li>
<li>
    <span class="item" data-ui-id="save-button-item-close" onclick="ProductForm && ProductForm.saveAndClose()">
        {{ __('catalog::catalog.save_and_close') }}
    </span>
</li>
