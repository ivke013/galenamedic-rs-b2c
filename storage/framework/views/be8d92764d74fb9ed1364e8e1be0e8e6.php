
<?php $__env->startPush('vendor-styles'); ?>
<style>
#media-picker-modal .modal-body { max-height: 70vh; overflow-y: auto; }
#media-picker-modal .modal-dialog { max-width: 900px; }
#media-picker-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
    gap: 0.5rem;
}
#media-picker-grid .picker-item {
    cursor: pointer;
    border: 2px solid transparent;
    border-radius: 6px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    background: var(--bs-gray-100);
}
#media-picker-grid .picker-item:hover,
#media-picker-grid .picker-item.selected { border-color: var(--bs-primary); }
#media-picker-grid .picker-item img {
    width: 100%;
    height: 80px;
    object-fit: cover;
}
#media-picker-grid .picker-item-name {
    font-size: 0.7rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    text-align: center;
    padding: 2px 4px;
}
#picker-folders { width: 180px; flex-shrink: 0; }
#picker-right-panel {
    width: 220px;
    flex-shrink: 0;
    border-left: 1px solid var(--bs-border-color);
    padding-left: 1rem;
    overflow-y: auto;
}
#picker-upload-zone {
    border: 2px dashed var(--bs-gray-400);
    border-radius: 8px;
    padding: 1rem;
    text-align: center;
    cursor: pointer;
    transition: border-color 0.2s;
}
#picker-upload-zone:hover,
#picker-upload-zone.dragover {
    border-color: var(--bs-primary);
    background: rgba(var(--bs-primary-rgb), 0.05);
}
#picker-info-form .form-label { font-size: 0.8rem; }
#picker-info-preview { max-width: 100%; max-height: 80px; object-fit: contain; }
</style>
<?php $__env->stopPush(); ?>
<?php /**PATH D:\Radni\B2C-main\Modules/Media\resources/views/partials/picker-styles.blade.php ENDPATH**/ ?>