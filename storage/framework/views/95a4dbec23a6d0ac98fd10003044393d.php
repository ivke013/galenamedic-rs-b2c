<!-- Category Create Modal -->
<div class="modal fade" id="categoryCreateModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Category</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="category-create-form">
                    <?php echo csrf_field(); ?>
                    <div class="form-group mb-3">
                        <label for="category-name">Category Name <span class="required">*</span></label>
                        <input type="text" class="form-control" id="category-name" name="name" required>
                    </div>
                    <div class="form-group mb-3">
                        <label for="category-parent-id">Parent Category</label>
                        <div class="category-parent-select-wrapper" style="position: relative; width: 100%;">
                            <input type="text" class="form-control" id="category-parent-select-input" placeholder="Select parent category..." readonly style="cursor: pointer; width: 100%;" value="">
                            <input type="hidden" id="category-parent-id" name="parent_id" value="">
                            <div class="dropdown-menu category-parent-dropdown-menu" id="category-parent-dropdown" style="max-height: 400px; padding: 0; position: absolute; top: 100%; left: 0; right: 0; margin-top: 2px; z-index: 1000; min-width: 100%; display: none;">
                                <div style="padding: 10px; border-bottom: 1px solid #e3e3e3;">
                                    <div style="font-weight: 600; margin-bottom: 5px;">Select Parent Category</div>
                                    <input type="text" class="form-control" id="category-parent-search" placeholder="Search categories..." style="margin-top: 8px;">
                                </div>
                                <div id="category-parent-tree-list" style="max-height: 300px; overflow-y: auto; padding: 10px;">
                                    <!-- Categories will be populated via JavaScript -->
                                </div>
                                <div style="padding: 10px; border-top: 1px solid #e3e3e3; text-align: center;">
                                    <button type="button" class="btn btn-secondary btn-sm" id="category-parent-done-btn" style="width: 100px;">Done</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="save-category-btn">Save Category</button>
            </div>
        </div>
    </div>
</div>
<?php /**PATH D:\Radni\B2C-main\Modules/Catalog\resources/views/products/partials/category-create-modal.blade.php ENDPATH**/ ?>