

<div class="page-main-actions">
    <div class="page-actions" data-ui-id="page-actions-toolbar-content-header">
        <div class="page-actions-buttons">
            <button id="back" title="Back" type="button" class="action-back" onclick="window.location.href='<?php echo e(route('catalog.products.index')); ?>'">
                <span>Back</span>
            </button>
            <?php if(!empty($isEdit) && $isEdit && isset($product) && $product): ?>
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('inventory.view')): ?>
                <a href="<?php echo e(route('inventory.admin.stock.show', $product)); ?>" class="action scalable action-secondary" title="Inventory Stock" style="margin-right: 0.5rem;">
                    <span><?php echo e(__('inventory::inventory.stock') ?? 'Inventory'); ?></span>
                </a>
                <?php endif; ?>
            <?php endif; ?>
            <?php if(!empty($isEdit) && $isEdit): ?>
                <button id="save-and-stay-btn" title="<?php echo e(__('catalog::catalog.save_and_stay', [], 'Save and Stay')); ?>" class="action scalable primary" data-ui-id="save-and-stay-button" type="button" onclick="ProductForm && ProductForm.saveAndStay()">
                    <span><?php echo e(__('catalog::catalog.save_and_stay', [], 'Save and Stay')); ?></span>
                </button>
                <div title="<?php echo e(__('catalog::catalog.save', [], 'Save')); ?>" class="actions-split save">
                    <button id="save-btn" title="<?php echo e(__('catalog::catalog.save', [], 'Save')); ?>" class="action-default action-secondary-save" data-ui-id="save-button" type="button" onclick="ProductForm && ProductForm.saveToIndex()">
                        <span><?php echo e(__('catalog::catalog.save', [], 'Save')); ?></span>
                    </button>
                    <button title="<?php echo e(__('catalog::catalog.save', [], 'Save')); ?>" class="action-toggle action-secondary-save" data-toggle="dropdown" data-ui-id="save-button-dropdown" type="button" onclick="this.closest('.actions-split').classList.toggle('show')"></button>
                    <ul class="dropdown-menu" data-ui-id="save-button-dropdown-menu">
                        <?php echo $__env->make('catalog::products.partials.product-save-dropdown-menu', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                    </ul>
                </div>
            <?php else: ?>
                <div title="Save" class="actions-split save primary">
                    <button id="save-button" title="Save" class="action-default primary" data-ui-id="save-button" type="submit" form="product-form">
                        <span><?php echo e(__('catalog::catalog.save', [], 'Save')); ?></span>
                    </button>
                    <button title="Save" class="action-toggle primary save primary" data-toggle="dropdown" data-ui-id="save-button-dropdown" type="button" onclick="this.closest('.actions-split').classList.toggle('show')"></button>
                    <ul class="dropdown-menu" data-ui-id="save-button-dropdown-menu">
                        <?php echo $__env->make('catalog::products.partials.product-save-dropdown-menu', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php /**PATH D:\Radni\B2C-main\Modules/Catalog\resources/views/products/partials/product-page-actions.blade.php ENDPATH**/ ?>