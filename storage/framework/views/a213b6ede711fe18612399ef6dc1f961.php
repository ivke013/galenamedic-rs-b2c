<?php $__env->startSection('content'); ?>

<div><h1><?php echo e(__('storefront::storefront.welcome')); ?></h1><p><?php echo e(config('app.name')); ?></p></div>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('theme::layouts.app', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH D:\Radni\B2C-main\themes\storefront\storefront-galena-medic\views/home.blade.php ENDPATH**/ ?>