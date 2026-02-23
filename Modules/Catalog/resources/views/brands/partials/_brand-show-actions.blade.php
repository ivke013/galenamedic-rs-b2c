{{-- Brand show page actions bar (Back, Edit) --}}
<div class="page-main-actions">
    <div class="page-actions" data-ui-id="page-actions-toolbar-content-header">
        <div class="page-actions-buttons">
            <button type="button" class="action-back" onclick="window.location.href='{{ route('catalog.brands.index') }}'">
                <span>{{ __('admin.back') ?? 'Back' }}</span>
            </button>
            <a href="{{ route('catalog.brands.edit', $brand) }}" class="action-default primary">
                <span>{{ __('catalog::catalog.edit_brand') }}</span>
            </a>
        </div>
    </div>
</div>
