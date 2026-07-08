<?php
    $ec = isset($productEditor) ? $productEditor->toArray() : ($shellConfig ?? []);
    $product = $product ?? (isset($productEditor) ? $productEditor->product() : null);
    $g = $ec['general'] ?? [
        'name' => '', 'sku' => '', 'slug' => '', 'brand_id' => null,
        'price' => 0, 'special_price' => null, 'stock_status' => 'in_stock',
        'country_of_manufacture' => '',
    ];
    $selCountry = $g['country_of_manufacture'] ?? '';
    $selCountryName = collect($ec['countries'] ?? [])->firstWhere('code', $selCountry)['name'] ?? '';
    $aiEnabled = $ec['features']['ai'] ?? false;
?>

<div id="sf-product-drawer-overlay" aria-hidden="true" data-open="false"></div>

<div id="sf-product-drawer" class="translate-x-full" aria-hidden="true">
    <div class="sf-drawer-header">
        <h3><?php echo e(__('catalog::catalog.edit_in_admin')); ?></h3>
        <button type="button" id="sf-product-drawer-close" aria-label="Close">
            <svg class="sf-drawer-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>

    <a href="<?php echo e($ec['urls']['adminEdit'] ?? '#'); ?>" id="sf-drawer-admin-link" target="_blank" rel="noopener" class="sf-drawer-admin-link">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
        <?php echo e(__('catalog::catalog.edit_in_admin')); ?>

    </a>

    <div class="sf-drawer-tabs" role="tablist">
        <button type="button" class="sf-drawer-tab" data-tab="general"><?php echo e(__('catalog::catalog.tab_general')); ?></button>
        <button type="button" class="sf-drawer-tab" data-tab="content"><?php echo e(__('catalog::catalog.tab_content')); ?></button>
        <button type="button" class="sf-drawer-tab" data-tab="seo"><?php echo e(__('catalog::catalog.tab_seo')); ?></button>
        <button type="button" class="sf-drawer-tab" data-tab="image-seo"><?php echo e(__('catalog::catalog.tab_image_seo')); ?></button>
    </div>

    <div class="sf-drawer-body">
        <div id="sf-tab-general" class="sf-tab-pane hidden">
            <div class="sf-accordion open">
                <button type="button" class="sf-accordion-btn">
                    <?php echo e(__('catalog::catalog.field_name')); ?> & <?php echo e(__('catalog::catalog.slug')); ?>

                    <svg class="sf-accordion-chevron" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div class="sf-accordion-panel">
                    <div class="sf-field">
                        <label class="sf-field-label"><?php echo e(__('catalog::catalog.field_name')); ?></label>
                        <input type="text" id="sf-drawer-name" value="<?php echo e(e($g['name'])); ?>">
                    </div>
                    <div class="sf-field sf-field--block">
                        <label class="sf-field-label"><?php echo e(__('catalog::catalog.brand')); ?></label>
                        <select id="sf-drawer-brand" class="sf-drawer-select no-nice-select" data-nice-select="false">
                            <option value=""><?php echo e(__('catalog::catalog.select_brand')); ?></option>
                            <?php $__currentLoopData = $ec['brands']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($b['id']); ?>" <?php if((int) ($g['brand_id'] ?? 0) === (int) $b['id']): echo 'selected'; endif; ?>><?php echo e(e($b['name'])); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                    <div class="sf-field sf-field--block">
                        <label class="sf-field-label"><?php echo e(__('catalog::catalog.slug')); ?></label>
                        <input type="text" id="sf-drawer-slug" value="<?php echo e(e($g['slug'])); ?>" autocomplete="off">
                        <p id="sf-drawer-slug-feedback" class="sf-slug-feedback" hidden></p>
                    </div>
                </div>
            </div>

            <div class="sf-accordion">
                <button type="button" class="sf-accordion-btn">
                    <?php echo e(__('catalog::catalog.price')); ?>

                    <svg class="sf-accordion-chevron" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div class="sf-accordion-panel">
                    <div class="sf-field">
                        <label class="sf-field-label"><?php echo e(__('catalog::catalog.price')); ?></label>
                        <input type="number" id="sf-drawer-price" step="0.01" value="<?php echo e($g['price']); ?>">
                    </div>
                    <div class="sf-field">
                        <label class="sf-field-label"><?php echo e(__('catalog::catalog.special_price')); ?></label>
                        <input type="number" id="sf-drawer-special-price" step="0.01" value="<?php echo e($g['special_price'] ?? ''); ?>">
                    </div>
                    <div class="sf-field sf-field--block">
                        <label class="sf-field-label"><?php echo e(__('catalog::catalog.stock_status')); ?></label>
                        <select id="sf-drawer-stock-status" class="sf-drawer-select no-nice-select" data-nice-select="false">
                            <option value="in_stock" <?php if($g['stock_status'] === 'in_stock'): echo 'selected'; endif; ?>><?php echo e(__('catalog::catalog.stock_in_stock')); ?></option>
                            <option value="out_of_stock" <?php if($g['stock_status'] === 'out_of_stock'): echo 'selected'; endif; ?>><?php echo e(__('catalog::catalog.stock_out_of_stock')); ?></option>
                            <option value="backorder" <?php if($g['stock_status'] === 'backorder'): echo 'selected'; endif; ?>><?php echo e(__('catalog::catalog.stock_backorder')); ?></option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="sf-accordion">
                <button type="button" class="sf-accordion-btn">
                    <?php echo e(__('catalog::catalog.image')); ?>

                    <svg class="sf-accordion-chevron" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div class="sf-accordion-panel">
                    <div class="sf-image-grid" id="sf-drawer-image-grid">
                        <?php $__currentLoopData = $ec['images'] ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $img): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div class="sf-image-thumb">
                            <img src="<?php echo e($img['thumb'] ?? $img['url']); ?>" alt="">
                        </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                    <button type="button" id="sf-drawer-change-image" class="sf-drawer-btn-outline"><?php echo e(__('catalog::catalog.change_image')); ?></button>
                </div>
            </div>

            <div class="sf-accordion sf-accordion-dropdown open">
                <button type="button" class="sf-accordion-btn">
                    <?php echo e(__('catalog::catalog.categories')); ?>

                    <svg class="sf-accordion-chevron" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div class="sf-accordion-panel">
                    <div class="sf-field sf-picker-wrap" id="sf-category-picker">
                        <label class="sf-field-label"><?php echo e(__('catalog::catalog.categories')); ?></label>
                        <input type="text" id="sf-drawer-category-input" class="sf-picker-trigger" placeholder="<?php echo e(__('catalog::catalog.select_categories')); ?>" readonly>
                        <input type="hidden" id="sf-drawer-category-ids" value="<?php echo e(json_encode($ec['categoryIds'])); ?>">
                        <div id="sf-drawer-category-dropdown" class="sf-picker-dropdown sf-pe-hidden" role="listbox">
                            <div class="sf-picker-dropdown-search">
                                <input type="text" id="sf-drawer-category-search" placeholder="<?php echo e(__('catalog::catalog.search_categories')); ?>">
                            </div>
                            <div id="sf-drawer-category-tree" class="sf-picker-dropdown-body"></div>
                            <div class="sf-picker-dropdown-footer">
                                <button type="button" id="sf-drawer-category-done" class="sf-drawer-btn-outline sf-picker-done"><?php echo e(__('catalog::catalog.save')); ?></button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="sf-accordion sf-accordion-dropdown">
                <button type="button" class="sf-accordion-btn">
                    <?php echo e(__('catalog::catalog.country_of_manufacture')); ?>

                    <svg class="sf-accordion-chevron" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div class="sf-accordion-panel">
                    <div class="sf-field sf-picker-wrap" id="sf-country-picker">
                        <label class="sf-field-label"><?php echo e(__('catalog::catalog.country_of_manufacture')); ?></label>
                        <input type="text" id="sf-drawer-country-input" class="sf-picker-trigger" value="<?php echo e(e($selCountryName)); ?>" placeholder="—" readonly>
                        <input type="hidden" id="sf-drawer-country" value="<?php echo e(e($selCountry)); ?>">
                        <div id="sf-drawer-country-dropdown" class="sf-picker-dropdown sf-pe-hidden" role="listbox">
                            <div class="sf-picker-dropdown-search">
                                <input type="text" id="sf-drawer-country-search" placeholder="<?php echo e(__('catalog::catalog.search')); ?>">
                            </div>
                            <div id="sf-drawer-country-list" class="sf-picker-dropdown-body">
                                <div class="sf-country-item <?php echo e($selCountry === '' ? 'is-selected' : ''); ?>" data-code="">—</div>
                                <?php $__currentLoopData = $ec['countries']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <div class="sf-country-item <?php echo e($selCountry === $c['code'] ? 'is-selected' : ''); ?>" data-code="<?php echo e(e($c['code'])); ?>"><?php echo e(e($c['name'])); ?></div>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </div>
                            <div class="sf-picker-dropdown-footer">
                                <button type="button" id="sf-drawer-country-done" class="sf-drawer-btn-outline sf-picker-done"><?php echo e(__('catalog::catalog.save')); ?></button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="sf-accordion">
                <button type="button" class="sf-accordion-btn">
                    <?php echo e(__('catalog::catalog.related_products')); ?>

                    <svg class="sf-accordion-chevron" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div class="sf-accordion-panel">
                    <button type="button" id="sf-drawer-add-related" class="sf-drawer-btn-outline"><?php echo e(__('catalog::catalog.add_related_products')); ?></button>
                    <div id="sf-drawer-related-list"></div>
                    <input type="hidden" id="sf-drawer-related-ids" value="<?php echo e(json_encode(collect($ec['relatedProducts'])->pluck('id'))); ?>">
                </div>
            </div>

            <button type="button" id="sf-drawer-save-general" class="sf-drawer-btn-primary"><?php echo e(__('catalog::catalog.save')); ?></button>

            <div class="sf-delete-zone">
                <p class="sf-delete-zone-title"><?php echo e(__('catalog::catalog.product_delete_zone_title')); ?></p>
                <p class="sf-delete-zone-hint"><?php echo e(__('catalog::catalog.product_delete_zone_hint')); ?></p>
                <button type="button" id="sf-drawer-delete-product" class="sf-drawer-btn-danger">
                    <?php echo e(__('catalog::catalog.product_delete_button')); ?>

                </button>
            </div>
        </div>

        <div id="sf-tab-content" class="sf-tab-pane hidden">
            <?php if($aiEnabled): ?>
            <div class="sf-accordion sf-accordion-dropdown open sf-ai-settings">
                <button type="button" class="sf-accordion-btn">
                    <?php echo e(__('catalog::catalog.ai_prompt_settings')); ?>

                    <span class="sf-ai-model-badge"><?php echo e($ec['ai']['model'] ?? 'gpt-4o'); ?></span>
                    <svg class="sf-accordion-chevron" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div class="sf-accordion-panel">
                    <p class="sf-ai-prompt-hint"><?php echo e(__('catalog::catalog.ai_prompt_hint')); ?></p>
                    <textarea id="sf-ai-system-prompt" class="sf-ai-prompt-field" rows="12" spellcheck="false"></textarea>
                    <button type="button" id="sf-ai-prompt-reset" class="sf-drawer-btn-outline sf-ai-prompt-reset"><?php echo e(__('catalog::catalog.ai_prompt_reset')); ?></button>
                </div>
            </div>
            <button type="button" id="sf-drawer-generate-ai" class="sf-drawer-btn-outline sf-drawer-btn-ai">
                <?php echo e(__('catalog::catalog.generate_ai_description')); ?>

            </button>
            <?php endif; ?>

            <div class="sf-accordion open">
                <button type="button" class="sf-accordion-btn">
                    <?php echo e(__('catalog::catalog.short_description')); ?>

                    <svg class="sf-accordion-chevron" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div class="sf-accordion-panel">
                    <textarea id="sf-drawer-short-desc" class="sf-summernote-field" rows="6"></textarea>
                </div>
            </div>

            <div class="sf-accordion open">
                <button type="button" class="sf-accordion-btn">
                    <?php echo e(__('catalog::catalog.description')); ?>

                    <svg class="sf-accordion-chevron" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div class="sf-accordion-panel">
                    <textarea id="sf-drawer-desc" class="sf-summernote-field" rows="14"></textarea>
                </div>
            </div>

            <button type="button" id="sf-drawer-save-content" class="sf-drawer-btn-primary"><?php echo e(__('catalog::catalog.save')); ?></button>
        </div>

        <div id="sf-tab-seo" class="sf-tab-pane hidden">
            <div class="sf-field">
                <div class="sf-field-row">
                    <label class="sf-field-label"><?php echo e(__('catalog::catalog.meta_title')); ?></label>
                    <span id="sf-meta-title-count">0 / 60</span>
                </div>
                <input type="text" id="sf-drawer-meta-title" value="<?php echo e(e($ec['seo']['meta_title'])); ?>" maxlength="255">
            </div>
            <div class="sf-field">
                <div class="sf-field-row">
                    <label class="sf-field-label"><?php echo e(__('catalog::catalog.meta_description')); ?></label>
                    <span id="sf-meta-desc-count">0 / 160</span>
                </div>
                <textarea id="sf-drawer-meta-description" rows="3" maxlength="500"><?php echo e(e($ec['seo']['meta_description'])); ?></textarea>
            </div>
            <button type="button" id="sf-drawer-save-seo" class="sf-drawer-btn-primary"><?php echo e(__('catalog::catalog.save_seo')); ?></button>
        </div>

        <div id="sf-tab-image-seo" class="sf-tab-pane hidden">
            <div class="sf-image-seo-score" id="sf-image-seo-score">
                <span class="sf-image-seo-score-value" id="sf-image-seo-score-value">—</span>
                <span class="sf-image-seo-score-label" id="sf-image-seo-score-label"><?php echo e(__('catalog::catalog.image_seo_loading')); ?></span>
            </div>
            <label class="sf-image-seo-highlight-toggle">
                <input type="checkbox" id="sf-image-seo-highlight" checked>
                <?php echo e(__('catalog::catalog.image_seo_highlight')); ?>

            </label>
            <div id="sf-image-seo-list" class="sf-image-seo-list"></div>
            <p id="sf-image-seo-empty" class="sf-image-seo-empty hidden"><?php echo e(__('catalog::catalog.image_seo_all_ok')); ?></p>
            <button type="button" id="sf-drawer-save-image-seo" class="sf-drawer-btn-primary"><?php echo e(__('catalog::catalog.image_seo_save')); ?></button>
        </div>
    </div>
</div>

<div id="sf-image-seo-popover" class="sf-image-seo-popover hidden" aria-hidden="true">
    <div class="sf-image-seo-popover-card">
        <button type="button" class="sf-image-seo-popover-close" id="sf-image-seo-popover-close" aria-label="Close">&times;</button>
        <h4 class="sf-image-seo-popover-title" id="sf-image-seo-popover-title"></h4>
        <div class="sf-field sf-image-seo-popover-field">
            <label class="sf-field-label sf-image-seo-popover-label" for="sf-image-seo-popover-alt"><?php echo e(__('catalog::catalog.image_alt')); ?></label>
            <input type="text" id="sf-image-seo-popover-alt" class="sf-image-seo-popover-input" maxlength="125" autocomplete="off">
            <p class="sf-image-seo-field-hint" id="sf-image-seo-popover-alt-hint"><?php echo e(__('catalog::catalog.image_alt_hint')); ?></p>
        </div>
        <div class="sf-field sf-image-seo-popover-field">
            <label class="sf-field-label sf-image-seo-popover-label" for="sf-image-seo-popover-title-input"><?php echo e(__('catalog::catalog.image_title')); ?></label>
            <input type="text" id="sf-image-seo-popover-title-input" class="sf-image-seo-popover-input" maxlength="255" autocomplete="off">
            <p class="sf-image-seo-field-hint" id="sf-image-seo-popover-title-hint"><?php echo e(__('catalog::catalog.image_title_hint')); ?></p>
        </div>
        <div class="sf-image-seo-popover-tools">
            <button type="button" id="sf-image-seo-popover-suggest" class="sf-drawer-btn-outline" hidden>
                <?php echo e(__('catalog::catalog.image_seo_use_suggestion')); ?>

            </button>
            <?php if(!empty($ec['features']['imageSeoAi'])): ?>
            <button type="button" id="sf-image-seo-popover-ai" class="sf-drawer-btn-outline">
                <?php echo e(__('catalog::catalog.image_seo_ai_suggest')); ?>

            </button>
            <?php endif; ?>
        </div>
        <div class="sf-image-seo-popover-actions">
            <button type="button" id="sf-image-seo-popover-cancel" class="sf-drawer-btn-outline"><?php echo e(__('catalog::catalog.content_block_cancel')); ?></button>
            <button type="button" id="sf-image-seo-popover-save" class="sf-drawer-btn-primary"><?php echo e(__('catalog::catalog.content_block_save')); ?></button>
        </div>
    </div>
</div>

<div id="sf-product-search-modal" aria-hidden="true" role="dialog">
    <div class="sf-pe-modal-card">
        <div class="sf-pe-modal-header">
            <h3><?php echo e(__('catalog::catalog.add_related_products')); ?></h3>
            <button type="button" class="sf-product-search-close" aria-label="Close">
                <svg class="sf-drawer-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div style="padding:0 1rem 1rem">
            <input type="text" id="sf-product-search-input" placeholder="<?php echo e(__('catalog::catalog.search_products_placeholder')); ?>">
        </div>
        <div id="sf-product-search-results" class="sf-pe-modal-body"></div>
    </div>
</div>

<div id="sf-ai-preview-modal" aria-hidden="true" role="dialog">
    <div class="sf-pe-modal-card sf-ai-preview-card">
        <div class="sf-pe-modal-header">
            <h3><?php echo e(__('catalog::catalog.ai_preview_title')); ?></h3>
            <button type="button" id="sf-ai-preview-close" class="sf-product-search-close" aria-label="Close">
                <svg class="sf-drawer-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="sf-ai-preview-body">
            <section class="sf-ai-preview-section">
                <h4 class="sf-ai-preview-label"><?php echo e(__('catalog::catalog.short_description')); ?></h4>
                <div id="sf-ai-preview-short" class="sf-ai-preview-plain"></div>
            </section>
            <section class="sf-ai-preview-section">
                <h4 class="sf-ai-preview-label"><?php echo e(__('catalog::catalog.description')); ?></h4>
                <div id="sf-ai-preview-desc" class="sf-ai-preview-html prose-product prose-product--rich"></div>
            </section>
            <section class="sf-ai-preview-section sf-ai-preview-meta">
                <h4 class="sf-ai-preview-label"><?php echo e(__('catalog::catalog.tab_seo')); ?></h4>
                <p><strong><?php echo e(__('catalog::catalog.meta_title')); ?>:</strong> <span id="sf-ai-preview-meta-title"></span></p>
                <p><strong><?php echo e(__('catalog::catalog.meta_description')); ?>:</strong> <span id="sf-ai-preview-meta-desc"></span></p>
            </section>
        </div>
        <div class="sf-ai-preview-footer">
            <button type="button" id="sf-ai-preview-discard" class="sf-drawer-btn-outline"><?php echo e(__('catalog::catalog.ai_preview_discard')); ?></button>
            <button type="button" id="sf-ai-preview-apply" class="sf-drawer-btn-outline"><?php echo e(__('catalog::catalog.ai_preview_apply')); ?></button>
            <button type="button" id="sf-ai-preview-apply-save" class="sf-drawer-btn-primary"><?php echo e(__('catalog::catalog.ai_preview_apply_save')); ?></button>
        </div>
    </div>
</div>

<div id="sf-media-picker-modal" aria-hidden="true" role="dialog">
    <div class="sf-pe-modal-card">
        <div class="sf-pe-modal-header">
            <h3><?php echo e(__('media::media.select_from_gallery')); ?></h3>
            <button type="button" class="sf-product-search-close" onclick="document.getElementById('sf-media-picker-modal').classList.remove('is-open')" aria-label="Close">
                <svg class="sf-drawer-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="sf-pe-modal-body">
            <div id="sf-media-picker-grid"></div>
        </div>
    </div>
</div>

<?php /**PATH D:\Radni\B2C-main\Modules/Catalog\resources/views/storefront/product-editor/panel.blade.php ENDPATH**/ ?>