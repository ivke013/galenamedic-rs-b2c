<?php $__env->startSection('page-title', __('catalog::catalog.add_brand')); ?>

<?php $__env->startSection('toolbar'); ?>
<?php echo $__env->make('partials.toolbar', [
    'title' => __('catalog::catalog.add_brand'),
    'breadcrumbs' => [
        ['label' => __('admin.catalog'), 'url' => route('catalog.products.index')],
        ['label' => __('catalog::catalog.brands'), 'url' => route('catalog.brands.index')],
        ['label' => __('catalog::catalog.add_brand'), 'url' => null],
    ],
], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<?php echo $__env->make('partials.admin-page-actions-form', [
    'backUrl' => route('catalog.brands.index'),
    'formId' => 'brand-form',
    'isEdit' => false,
    'saveLabel' => __('catalog::catalog.save'),
], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>

<div class="admin__data-grid-header" style="margin-top: 0; padding: 1.5rem; background: #fff; border: 1px solid #e3e3e3; border-radius: 0.3rem;">
    <form action="<?php echo e(route('catalog.brands.store')); ?>" method="POST" id="brand-form">
        <?php echo csrf_field(); ?>
        <?php echo $__env->make('catalog::brands._form', ['brand' => $brand], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
    </form>
</div>

<?php echo $__env->make('catalog::brands.form-scripts', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH D:\Radni\B2C-main\Modules/Catalog\resources/views/brands/create.blade.php ENDPATH**/ ?>