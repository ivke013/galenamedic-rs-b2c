
<?php $__env->startPush('vendor-styles'); ?>
<link href="<?php echo e(asset('admin-default/assets/plugins/custom/jstree/jstree.bundle.css')); ?>" rel="stylesheet" type="text/css" />
<?php $__env->stopPush(); ?>
<?php $__env->startPush('vendor-scripts'); ?>
<script src="<?php echo e(asset('admin-default/assets/plugins/custom/jstree/jstree.bundle.js')); ?>"></script>
<?php $__env->stopPush(); ?>
<?php echo $__env->make('media::partials.picker-styles', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<?php echo $__env->make('media::partials.picker-modal', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<?php echo $__env->make('media::partials.picker-script', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<?php /**PATH D:\Radni\B2C-main\Modules/Media\resources/views/partials/picker.blade.php ENDPATH**/ ?>