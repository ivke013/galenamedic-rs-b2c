
<?php $showSuccess = session('success') && !(request()->routeIs('admin.settings.sitemap*') && session('sitemap_url')); ?>
<?php if($showSuccess || session('error') || session('info') || (isset($errors) && $errors->any())): ?>
<div id="admin-session-alerts" class="admin-session-alerts mb-3">
    <?php if($showSuccess): ?>
    <div class="admin-alert admin-alert--success" role="alert" data-auto-dismiss>
        <i class="ki-duotone ki-check-circle fs-2 flex-shrink-0">
            <span class="path1"></span>
            <span class="path2"></span>
        </i>
        <span class="admin-alert__message"><?php echo e(session('success')); ?></span>
        <button type="button" class="admin-alert__close" aria-label="Close">
            <i class="ki-duotone ki-cross fs-4"><span class="path1"></span><span class="path2"></span></i>
        </button>
    </div>
    <?php endif; ?>
    <?php if(session('error')): ?>
    <div class="admin-alert admin-alert--error" role="alert" data-auto-dismiss>
        <i class="ki-duotone ki-cross-circle fs-2 flex-shrink-0">
            <span class="path1"></span>
            <span class="path2"></span>
        </i>
        <span class="admin-alert__message"><?php echo e(session('error')); ?></span>
        <button type="button" class="admin-alert__close" aria-label="Close">
            <i class="ki-duotone ki-cross fs-4"><span class="path1"></span><span class="path2"></span></i>
        </button>
    </div>
    <?php endif; ?>
    <?php if(session('info')): ?>
    <div class="admin-alert admin-alert--info" role="alert" data-auto-dismiss>
        <i class="ki-duotone ki-information-5 fs-2 flex-shrink-0">
            <span class="path1"></span>
            <span class="path2"></span>
        </i>
        <span class="admin-alert__message"><?php echo e(session('info')); ?></span>
        <button type="button" class="admin-alert__close" aria-label="Close">
            <i class="ki-duotone ki-cross fs-4"><span class="path1"></span><span class="path2"></span></i>
        </button>
    </div>
    <?php endif; ?>
    <?php if(isset($errors) && $errors->any()): ?>
    <div class="admin-alert admin-alert--error" role="alert" data-auto-dismiss>
        <i class="ki-duotone ki-cross-circle fs-2 flex-shrink-0">
            <span class="path1"></span>
            <span class="path2"></span>
        </i>
        <span class="admin-alert__message">
            <ul class="mb-0 ps-3">
                <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <li><?php echo e($error); ?></li>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </ul>
        </span>
        <button type="button" class="admin-alert__close" aria-label="Close">
            <i class="ki-duotone ki-cross fs-4"><span class="path1"></span><span class="path2"></span></i>
        </button>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>
<?php /**PATH D:\Radni\B2C-main\themes/admin/admin-default/views/partials/session-alerts.blade.php ENDPATH**/ ?>