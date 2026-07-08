{{-- Shared page actions bar for product create/edit forms --}}
{{-- Usage: @include('catalog::products.partials.product-page-actions', ['isEdit' => false]) --}}
<div class="page-main-actions">
    <div class="page-actions" data-ui-id="page-actions-toolbar-content-header">
        <div class="page-actions-buttons">
            <button id="back" title="Back" type="button" class="action-back" onclick="window.location.href='{{ route('catalog.products.index') }}'">
                <span>Back</span>
            </button>
            @if(!empty($isEdit) && $isEdit && isset($product) && $product)
                @can('inventory.view')
                <a href="{{ route('inventory.admin.stock.show', $product) }}" class="action scalable action-secondary" title="Inventory Stock" style="margin-right: 0.5rem;">
                    <span>{{ __('inventory::inventory.stock') ?? 'Inventory' }}</span>
                </a>
                @endcan
            @endif
            @if(!empty($isEdit) && $isEdit)
                <button id="save-and-stay-btn" title="{{ __('catalog::catalog.save_and_stay', [], 'Save and Stay') }}" class="action scalable primary" data-ui-id="save-and-stay-button" type="button" onclick="ProductForm && ProductForm.saveAndStay()">
                    <span>{{ __('catalog::catalog.save_and_stay', [], 'Save and Stay') }}</span>
                </button>
                <div title="{{ __('catalog::catalog.save', [], 'Save') }}" class="actions-split save">
                    <button id="save-btn" title="{{ __('catalog::catalog.save', [], 'Save') }}" class="action-default action-secondary-save" data-ui-id="save-button" type="button" onclick="ProductForm && ProductForm.saveToIndex()">
                        <span>{{ __('catalog::catalog.save', [], 'Save') }}</span>
                    </button>
                    <button title="{{ __('catalog::catalog.save', [], 'Save') }}" class="action-toggle action-secondary-save" data-toggle="dropdown" data-ui-id="save-button-dropdown" type="button" onclick="this.closest('.actions-split').classList.toggle('show')"></button>
                    <ul class="dropdown-menu" data-ui-id="save-button-dropdown-menu">
                        @include('catalog::products.partials.product-save-dropdown-menu')
                    </ul>
                </div>
            @else
                <div title="Save" class="actions-split save primary">
                    <button id="save-button" title="Save" class="action-default primary" data-ui-id="save-button" type="submit" form="product-form">
                        <span>{{ __('catalog::catalog.save', [], 'Save') }}</span>
                    </button>
                    <button title="Save" class="action-toggle primary save primary" data-toggle="dropdown" data-ui-id="save-button-dropdown" type="button" onclick="this.closest('.actions-split').classList.toggle('show')"></button>
                    <ul class="dropdown-menu" data-ui-id="save-button-dropdown-menu">
                        @include('catalog::products.partials.product-save-dropdown-menu')
                    </ul>
                </div>
            @endif
        </div>
    </div>
</div>
