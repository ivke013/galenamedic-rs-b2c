<?php
    $product = $product ?? null;
    $isEdit = $isEdit ?? false;
    $type = $type ?? 'simple';
    $typeLabels = \Modules\Catalog\App\Models\Product::getAvailableTypes();
    $typeLabel = $typeLabels[$type] ?? 'Product';
    $pageTitle = $isEdit
        ? ($product?->getName() ?: __('catalog::catalog.edit_product'))
        : ('Create ' . $typeLabel);
?>


<?php $__env->startSection('title', $pageTitle); ?>

<?php $__env->startSection('toolbar'); ?>
<?php echo $__env->make('partials.toolbar', [
    'title' => $pageTitle,
    'breadcrumbs' => [
        ['label' => __('admin.catalog'), 'url' => route('catalog.products.index')],
        ['label' => __('catalog::catalog.products'), 'url' => route('catalog.products.index')],
        ['label' => $pageTitle, 'url' => null],
    ],
], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('catalog::products.partials.product-form-styles', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>

<?php $__env->startSection('content'); ?>
<?php echo $__env->make('catalog::products.partials.product-page-actions', ['isEdit' => $isEdit], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>

<div class="container-fluid">
    <form id="product-form"
          action="<?php echo e($isEdit ? route('catalog.products.update', $product) : route('catalog.products.store')); ?>"
          method="POST"
          enctype="multipart/form-data">
        <?php echo csrf_field(); ?>
        <?php if($isEdit): ?> <?php echo method_field('PUT'); ?> <?php endif; ?>
        <input type="hidden" name="type" value="<?php echo e($type); ?>">
        <input type="hidden" name="save_action" id="save_action" value="save">
        <input type="hidden" name="new_product_type" id="new_product_type" value="">

        <?php echo $__env->make('catalog::products.partials.sections._general-fields', [
            'product' => $product,
            'isEdit' => $isEdit,
            'type' => $type,
        ], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>

        <div class="product-accordion mt-4">
            <div class="accordion accordion-icon-collapse" id="productAccordion">
                <?php echo $__env->make('catalog::products.partials.sections._content-section', ['product' => $product, 'isEdit' => $isEdit], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                <?php echo $__env->make('catalog::products.partials.sections._images-section', ['product' => $product, 'isEdit' => $isEdit], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                <?php if($type === 'configurable' && $isEdit && $product): ?>
                    <?php echo $__env->make('catalog::products.partials.sections._configurable-attributes-section', ['product' => $product], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                    <?php echo $__env->make('catalog::products.partials.sections._product-variants-section', ['product' => $product], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                <?php endif; ?>
                <?php if($type === 'grouped' && $isEdit && $product): ?>
                    <?php echo $__env->make('catalog::products.partials.sections._grouped-products-section', ['product' => $product, 'isEdit' => $isEdit], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                <?php endif; ?>
                <?php if($type === 'bundle'): ?>
                    <?php echo $__env->make('catalog::products.partials.sections._bundle-configuration-section', ['product' => $product, 'isEdit' => $isEdit], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                <?php endif; ?>
                <?php echo $__env->make('catalog::products.partials.sections._stock-section', ['product' => $product, 'type' => $type], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                <?php echo $__env->make('catalog::products.partials.sections._seo-section', ['product' => $product], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                <?php echo $__env->make('catalog::products.partials.sections._related-section', ['product' => $product, 'isEdit' => $isEdit], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                <?php if($type !== 'downloadable'): ?>
                    <?php echo $__env->make('catalog::products.partials.sections._supplier-manufacturer-section', ['product' => $product, 'suppliers' => $suppliers ?? []], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                <?php endif; ?>
                <?php if($type === 'downloadable'): ?>
                    <?php echo $__env->make('catalog::products.partials.sections._downloadable-section', ['product' => $product, 'isEdit' => $isEdit], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                <?php endif; ?>
                <?php echo $__env->make('catalog::products.partials.sections._websites-section', ['product' => $product, 'isEdit' => $isEdit], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                <?php echo $__env->make('catalog::products.partials.sections._history-section', ['product' => $product, 'isEdit' => $isEdit], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
            </div>
        </div>
    </form>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('catalog::products.partials.add-video-modal', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<?php echo $__env->make('catalog::products.partials.product-selection-modal', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<?php echo $__env->make('catalog::products.partials.category-create-modal', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<?php echo $__env->make('catalog::products.partials.brand-create-modal', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<?php if($type === 'configurable' && $isEdit && $product): ?>
<?php echo $__env->make('catalog::products.partials.add-attribute-modal', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<?php echo $__env->make('catalog::products.partials.variant-edit-modal', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<?php endif; ?>
<?php $__env->startPush('scripts'); ?>
<?php echo $__env->make('catalog::products.partials.product-form-scripts', ['product' => $product, 'isEdit' => $isEdit, 'type' => $type ?? 'simple'], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<?php if($type === 'configurable' && $isEdit && $product): ?>
<script src="<?php echo e(asset('modules/catalog/js/sortable.min.js')); ?>"></script>
<?php echo $__env->make('catalog::products.partials.edit-configurable-scripts', ['product' => $product, 'unitsOfMeasure' => $unitsOfMeasure ?? collect()], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<?php endif; ?>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.app', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH D:\Radni\B2C-main\Modules/Catalog\resources/views/products/form.blade.php ENDPATH**/ ?>