<?php
    $productSeoSummaries = $productSeoSummaries ?? [];
    $summary = $summary ?? ($productSeoSummaries[$product->id] ?? null) ?? ($product->seo_card_summary ?? null);
?>
<?php if(!empty($summary) && ($summary['status'] ?? 'ok') !== 'ok'): ?>
    <?php
        $labels = $summary['labels'] ?? [];
        $badgeText = $labels[0] ?? __('catalog::catalog.seo_card_badge');
        if (count($labels) > 1) {
            $badgeText .= ' (+' . (count($labels) - 1) . ')';
        }
        if (mb_strlen($badgeText) > 42) {
            $badgeText = mb_substr($badgeText, 0, 39) . '…';
        }
        $tooltip = implode(' · ', $labels);
    ?>
    <span
        class="sf-product-seo-card-badge"
        style="position:absolute;top:8px;left:8px;z-index:35;max-width:calc(100% - 1rem);display:inline-block;padding:0.25rem 0.5rem;border-radius:0.375rem;background:#dc2626;color:#fff;font-size:0.6875rem;font-weight:600;line-height:1.35;box-shadow:0 1px 3px rgba(0,0,0,0.2);pointer-events:auto;"
        title="<?php echo e($tooltip); ?>"
        aria-label="<?php echo e($tooltip); ?>"
    ><?php echo e($badgeText); ?></span>
<?php endif; ?>
<?php /**PATH D:\Radni\B2C-main\Modules/Catalog\resources/views/storefront/partials/product-seo-card-badge.blade.php ENDPATH**/ ?>