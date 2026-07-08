<?php $__env->startSection('page-title', __('catalog::catalog.add_attribute')); ?>

<?php $__env->startSection('toolbar'); ?>
<?php echo $__env->make('partials.toolbar', [
    'title' => __('catalog::catalog.add_attribute'),
    'breadcrumbs' => [
        ['label' => __('admin.catalog'), 'url' => route('catalog.products.index')],
        ['label' => __('catalog::catalog.attributes'), 'url' => route('catalog.attributes.index')],
        ['label' => __('catalog::catalog.add_attribute'), 'url' => null],
    ],
], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<!-- Page Actions Bar -->
<div class="page-main-actions">
    <div class="page-actions">
        <div class="page-actions-buttons">
            <a href="<?php echo e(route('catalog.attributes.index')); ?>" class="action-back" style="text-decoration: none;">
                <span>Back</span>
            </a>
            <button type="button" id="save-and-continue-btn" class="action-secondary">Save and Continue Edit</button>
            <button type="button" id="save-attribute-btn" class="action-default primary">Save Attribute</button>
        </div>
    </div>
</div>

<div class="card card-flush">
    <div class="card-body" style="padding-left: 1.5rem; padding-right: 1.5rem;">
        <form id="attribute-create-form" method="POST" action="<?php echo e(route('catalog.attributes.store')); ?>">
            <?php echo csrf_field(); ?>
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-5">
                        <label class="form-label required"><?php echo e(__('catalog::catalog.attribute_name')); ?></label>
                        <input type="text" name="name" class="form-control" value="<?php echo e(old('name')); ?>" required>
                        <?php $__errorArgs = ['name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                            <div class="text-danger mt-1"><?php echo e($message); ?></div>
                        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-5">
                        <label class="form-label">Code</label>
                        <input type="text" name="code" class="form-control" value="<?php echo e(old('code')); ?>" placeholder="Auto-generated from name if empty">
                        <small class="form-text text-muted">Leave empty to auto-generate from name (spaces will be replaced with _)</small>
                        <?php $__errorArgs = ['code'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                            <div class="text-danger mt-1"><?php echo e($message); ?></div>
                        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-5">
                        <label class="form-label required"><?php echo e(__('catalog::catalog.type')); ?></label>
                        <select name="type" class="form-select" required>
                            <option value=""><?php echo e(__('catalog::catalog.select_type')); ?></option>
                            <option value="text" <?php echo e(old('type') === 'text' ? 'selected' : ''); ?>>Text</option>
                            <option value="number" <?php echo e(old('type') === 'number' ? 'selected' : ''); ?>>Number</option>
                            <option value="select" <?php echo e(old('type') === 'select' ? 'selected' : ''); ?>>Select</option>
                        </select>
                        <?php $__errorArgs = ['type'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                            <div class="text-danger mt-1"><?php echo e($message); ?></div>
                        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-5">
                        <label class="form-label">Scope</label>
                        <select name="scope" class="form-select">
                            <option value="global" <?php echo e(old('scope', 'global') === 'global' ? 'selected' : ''); ?>>Global</option>
                            <option value="store" <?php echo e(old('scope') === 'store' ? 'selected' : ''); ?>>Store</option>
                            <option value="website" <?php echo e(old('scope') === 'website' ? 'selected' : ''); ?>>Website</option>
                        </select>
                        <?php $__errorArgs = ['scope'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                            <div class="text-danger mt-1"><?php echo e($message); ?></div>
                        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-5">
                        <label class="form-label">Default Value</label>
                        <input type="text" name="default_value" class="form-control" value="<?php echo e(old('default_value')); ?>">
                        <?php $__errorArgs = ['default_value'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                            <div class="text-danger mt-1"><?php echo e($message); ?></div>
                        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-12">
                    <div class="mb-5">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-check form-switch form-check-custom form-check-solid">
                                    <input class="form-check-input" type="checkbox" name="required" id="required" value="1" <?php echo e(old('required') ? 'checked' : ''); ?>>
                                    <label class="form-check-label" for="required">
                                        Required
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-check form-switch form-check-custom form-check-solid">
                                    <input class="form-check-input" type="checkbox" name="system" id="system" value="1" <?php echo e(old('system') ? 'checked' : ''); ?>>
                                    <label class="form-check-label" for="system">
                                        System
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-check form-switch form-check-custom form-check-solid">
                                    <input class="form-check-input" type="checkbox" name="visible" id="visible" value="1" <?php echo e(old('visible', true) ? 'checked' : ''); ?>>
                                    <label class="form-check-label" for="visible">
                                        Visible
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-check form-switch form-check-custom form-check-solid">
                                    <input class="form-check-input" type="checkbox" name="is_filterable" id="is_filterable" value="1" <?php echo e(old('is_filterable') ? 'checked' : ''); ?>>
                                    <label class="form-check-label" for="is_filterable">
                                        <?php echo e(__('catalog::catalog.is_filterable')); ?>

                                    </label>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-check form-switch form-check-custom form-check-solid">
                                    <input class="form-check-input" type="checkbox" name="searchable" id="searchable" value="1" <?php echo e(old('searchable') ? 'checked' : ''); ?>>
                                    <label class="form-check-label" for="searchable">
                                        Searchable
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<?php $__env->startPush('styles'); ?>
<style>
.page-main-actions {
    background: #f5f5f5;
    border-top: 1px solid #d0d0d0;
    border-bottom: 1px solid #d0d0d0;
    padding: 1rem 1.5rem;
    margin: 0 0 1.5rem 0;
}

.page-actions {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 2.5rem;
}

.page-action-link {
    background: none;
    border: none;
    color: #303030;
    font-weight: bold;
    font-size: 1.1rem;
    text-decoration: none;
    cursor: pointer;
    padding: 0;
    transition: color 0.2s;
}

.page-action-link:hover {
    color: #000;
    text-decoration: underline;
}

.page-action-button {
    background: #0d6efd;
    border: 1px solid #0d6efd;
    color: #fff;
    font-weight: bold;
    font-size: 1.1rem;
    padding: 0.5rem 1.5rem;
    border-radius: 0.3rem;
    cursor: pointer;
    transition: background 0.2s, border-color 0.2s;
}

.page-action-button:hover {
    background: #0b5ed7;
    border-color: #0a58ca;
}

.page-action-button:disabled {
    background: #ccc;
    border-color: #ccc;
    cursor: not-allowed;
}

.card.card-flush .card-header,
.card.card-flush .card-body {
    padding-left: 1.5rem;
    padding-right: 1.5rem;
}
</style>
<?php $__env->stopPush(); ?>

<?php $__env->startPush('scripts'); ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('attribute-create-form');
    const saveBtn = document.getElementById('save-attribute-btn');
    const saveAndContinueBtn = document.getElementById('save-and-continue-btn');

    // Save attribute - redirect to index
    saveBtn.addEventListener('click', function() {
        form.submit();
    });

    // Save and Continue Edit - add hidden input to indicate continue editing
    if (saveAndContinueBtn) {
        saveAndContinueBtn.addEventListener('click', function() {
            const continueInput = document.createElement('input');
            continueInput.type = 'hidden';
            continueInput.name = 'continue_edit';
            continueInput.value = '1';
            form.appendChild(continueInput);
            form.submit();
        });
    }
});
</script>
<?php $__env->stopPush(); ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH D:\Radni\B2C-main\Modules/Catalog\resources/views/attributes/create.blade.php ENDPATH**/ ?>