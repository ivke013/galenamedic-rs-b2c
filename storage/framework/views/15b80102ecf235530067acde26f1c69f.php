
<div class="page-main-actions">
    <div class="page-actions">
        <div class="page-actions-buttons">
            <button type="button" class="action-back" onclick="window.location.href='<?php echo e($backUrl ?? '#'); ?>'">
                <span><?php echo e(__('admin.back') ?? 'Back'); ?></span>
            </button>
            <?php if(!empty($isEdit) && $isEdit): ?>
                <button type="submit" form="<?php echo e($formId ?? 'main-form'); ?>" class="action-default primary">
                    <span><?php echo e($saveLabel ?? __('catalog::catalog.save') ?? 'Save'); ?></span>
                </button>
            <?php else: ?>
                <div class="actions-split save primary">
                    <button type="submit" form="<?php echo e($formId ?? 'main-form'); ?>" class="action-default primary">
                        <span><?php echo e($saveLabel ?? __('catalog::catalog.save') ?? 'Save'); ?></span>
                    </button>
                    <button type="button" class="action-toggle primary" onclick="this.closest('.actions-split').classList.toggle('show')"></button>
                    <ul class="dropdown-menu">
                        <li><span class="item" onclick="var f=document.getElementById('<?php echo e($formId ?? 'main-form'); ?>'); if(f){ f.submit(); } this.closest('.actions-split').classList.remove('show');"><?php echo e(__('catalog::catalog.save_and_new') ?? 'Save & New'); ?></span></li>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php /**PATH D:\Radni\B2C-main\themes/admin/admin-default/views/partials/admin-page-actions-form.blade.php ENDPATH**/ ?>