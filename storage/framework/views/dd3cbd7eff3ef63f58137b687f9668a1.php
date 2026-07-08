<?php
    $store = function_exists('currentStore') ? currentStore() : null;
    $metaTitle = $category->getMetaTitle($store?->id);
    $metaDescription = $category->getMetaDescription($store?->id);
    $metaRobots = $category->getMetaRobots($store?->id);
    $canonicalOverride = $category->getCanonicalOverride($store?->id);
    $ogImage = $category->getOgImageUrl($store?->id);
    $categoryPath = request()->route('path');
    $baseCategoryUrl = $categoryPath ? route('storefront.url', ['path' => $categoryPath]) : url()->current();
    $canonicalUrl = $canonicalOverride ?: $baseCategoryUrl;
    $hasQueryParams = trim((string) (request()->getQueryString() ?? '')) !== '';
    $robotsContent = $hasQueryParams ? 'noindex,follow' : ($metaRobots ?: 'index, follow');
?>

<?php $__env->startSection('title', $metaTitle); ?>
<?php $__env->startSection('robots', $robotsContent); ?>
<?php $__env->startSection('meta_title', $metaTitle); ?>
<?php $__env->startSection('meta_description', $metaDescription); ?>
<?php $__env->startSection('canonical', $canonicalUrl); ?>
<?php $__env->startSection('og_type', 'website'); ?>
<?php if($ogImage): ?>
<?php $__env->startSection('og_image', str_starts_with($ogImage, 'http') ? $ogImage : url($ogImage)); ?>
<?php $__env->startSection('og_image_alt', $category->name); ?>
<?php endif; ?>

<?php $__env->startPush('head'); ?>
<?php
    $rootCategory = $store?->rootCategory ?? \Modules\Catalog\App\Models\Category::getDefault();
    $rootId = $rootCategory?->id;
    $breadcrumb = [];
    $current = $category;
    while ($current) {
        if ($current->id !== $rootId) {
            $slug = $current->getSlugForStore($store?->id);
            $breadcrumb[] = [
                'name' => $current->name,
                'url' => $slug ? route('storefront.url', ['path' => $slug]) : url('/')
            ];
        }
        $current = $current->parent;
    }
    $breadcrumb = array_reverse($breadcrumb);
    $schemaBreadcrumb = array_merge(
        [['name' => __('catalog::catalog.home'), 'url' => url('/')]],
        $breadcrumb
    );
?>

<script type="application/ld+json">
{
    "@context": "https://schema.org",
    "@type": "BreadcrumbList",
    "itemListElement": [
        <?php $__currentLoopData = $schemaBreadcrumb; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        {
            "@type": "ListItem",
            "position": <?php echo e($index + 1); ?>,
            "name": "<?php echo e($item['name']); ?>",
            "item": "<?php echo e($item['url']); ?>"
        }<?php if(!$loop->last): ?>,<?php endif; ?>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    ]
}
</script>
<?php
    $schemaDescription = trim((string) ($metaDescription ?? ''));
    if ($schemaDescription === '') {
        $schemaDescription = trim((string) ($featuredSnippetParagraph ?? ''));
    }
    if ($schemaDescription === '') {
        $schemaDescription = $category->name;
    }
?>

<script type="application/ld+json">
{
    "@context": "https://schema.org",
    "@type": "CollectionPage",
    "name": "<?php echo e($category->name); ?>",
    "description": <?php echo json_encode($schemaDescription); ?>,
    "url": "<?php echo e($canonicalUrl); ?>",
    "datePublished": "<?php echo e($category->created_at?->format(\DateTimeInterface::ATOM) ?? now()->format(\DateTimeInterface::ATOM)); ?>",
    "dateModified": "<?php echo e($category->updated_at?->format(\DateTimeInterface::ATOM) ?? now()->format(\DateTimeInterface::ATOM)); ?>",
    "numberOfItems": <?php echo e(method_exists($products, 'total') ? $products->total() : $products->count()); ?>

    <?php if($ogImage): ?>
    ,"image": {
        "@type": "ImageObject",
        "url": "<?php echo e(str_starts_with($ogImage, 'http') ? $ogImage : url($ogImage)); ?>"
    }
    <?php endif; ?>
}
</script>

<?php if(isset($products) && $products->isNotEmpty()): ?>
<script type="application/ld+json">
{
    "@context": "https://schema.org",
    "@type": "ItemList",
    "numberOfItems": <?php echo e($products->count()); ?>,
    "itemListElement": [
        <?php $__currentLoopData = $products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $product): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php
            $schemaProductName = trim((string) ($product->getName() ?? $product->name ?? ''));
            $schemaProductName = preg_replace('/\s+/', ' ', $schemaProductName);
            if ($schemaProductName !== '' && mb_strtoupper($schemaProductName) === $schemaProductName) {
                $schemaProductName = mb_convert_case($schemaProductName, MB_CASE_TITLE, 'UTF-8');
            }
        ?>
        {
            "@type": "ListItem",
            "position": <?php echo e($index + 1); ?>,
            "name": <?php echo json_encode($schemaProductName); ?>,
            "url": "<?php echo e(url('/product/' . ($product->getSlug() ?: $product->id))); ?>"
        }<?php if(!$loop->last): ?>,<?php endif; ?>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    ]
}
</script>
<?php endif; ?>
<?php
    $faqItems = $category->getFaqItems($store?->id);
    $faqForSchema = [];
    foreach ($faqItems as $item) {
        $q = trim($item['question'] ?? '');
        $a = trim($item['answer'] ?? '');
        if ($q !== '' && $a !== '') {
            $faqForSchema[] = ['question' => $q, 'answer' => $a];
        }
    }
?>

<?php if(!empty($faqForSchema)): ?>
<script type="application/ld+json">
{
    "@context": "https://schema.org",
    "@type": "FAQPage",
    "mainEntity": [
        <?php $__currentLoopData = $faqForSchema; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $faq): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        {
            "@type": "Question",
            "name": <?php echo json_encode($faq['question']); ?>,
            "acceptedAnswer": {
                "@type": "Answer",
                "text": <?php echo json_encode($faq['answer']); ?>

            }
        }<?php if(!$loop->last): ?>,<?php endif; ?>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    ]
}
</script>
<?php endif; ?>
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
<style>
/* Category page - modern professional design */
.category-page {
    --cat-accent: 20 184 166;
    --cat-accent-hover: 13 148 136;
    --cat-shadow-sm: 0 1px 3px rgba(0,0,0,0.06);
    --cat-shadow: 0 4px 20px rgba(0,0,0,0.08);
    --cat-shadow-lg: 0 12px 40px rgba(0,0,0,0.1);
}
.cat-breadcrumb a { transition: color 0.2s ease; }
.cat-breadcrumb a:hover { color: rgb(var(--cat-accent)); }
.cat-sidebar-card {
    background: #fff;
    border: 1px solid #f0f4f8;
    border-radius: 1rem;
    box-shadow: var(--cat-shadow-sm);
    transition: box-shadow 0.3s ease, border-color 0.3s ease;
}
.cat-sidebar-card:hover { box-shadow: var(--cat-shadow); border-color: #e5e7eb; }
.cat-subcat-link {
    transition: all 0.2s ease;
    border-left: 3px solid transparent;
}
.cat-subcat-link:hover {
    background: linear-gradient(90deg, rgba(20,184,166,0.06) 0%, transparent 100%);
    border-left-color: rgb(var(--cat-accent));
    transform: translateX(2px);
}
.cat-subcat-link.active {
    background: linear-gradient(90deg, rgba(20,184,166,0.1) 0%, rgba(20,184,166,0.03) 100%);
    border-left-color: rgb(var(--cat-accent));
    font-weight: 600;
    color: #0d9488;
}
.cat-hero {
    position: relative;
    border-radius: 1.25rem;
    overflow: hidden;
}
.cat-hero img {
    transition: transform 0.6s cubic-bezier(0.25, 0.46, 0.45, 0.94);
}
.cat-hero:hover img { transform: scale(1.03); }
.cat-hero::after {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(180deg, transparent 50%, rgba(0,0,0,0.15) 100%);
    pointer-events: none;
}
.cat-product-card {
    background: #fff;
    border-radius: 1rem;
    overflow: hidden;
    border: 1px solid #f0f4f8;
    box-shadow: var(--cat-shadow-sm);
    transition: all 0.35s cubic-bezier(0.25, 0.46, 0.45, 0.94);
}
.cat-product-card:hover {
    transform: translateY(-8px);
    box-shadow: var(--cat-shadow-lg);
    border-color: #e5e7eb;
}
.cat-card-img-wrap {
    position: relative;
}
.cat-product-card .cat-card-img-wrap {
    position: relative;
    overflow: hidden;
}
.cat-product-card .cat-card-img-wrap img {
    transition: transform 0.5s cubic-bezier(0.25, 0.46, 0.45, 0.94);
}
.cat-product-card:hover .cat-card-img-wrap img { transform: scale(1.08); }
.cat-product-card .cat-card-img-wrap::after {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(180deg, transparent 60%, rgba(0,0,0,0.03) 100%);
    opacity: 0;
    transition: opacity 0.3s ease;
    pointer-events: none;
}
.cat-product-card:hover .cat-card-img-wrap::after { opacity: 1; }
.cat-product-card .cat-card-title {
    transition: color 0.2s ease;
}
.cat-product-card:hover .cat-card-title { color: rgb(var(--cat-accent)); }
.cat-sale-badge {
    position: absolute;
    top: 0.75rem;
    left: 0.75rem;
    background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
    color: white;
    font-size: 0.7rem;
    font-weight: 700;
    padding: 0.25rem 0.5rem;
    border-radius: 0.375rem;
    z-index: 1;
    box-shadow: 0 2px 8px rgba(239,68,68,0.4);
}
.cat-brand-badge {
    position: absolute;
    top: 0.75rem;
    left: 0.75rem;
    z-index: 1;
    width: 4rem;
    height: 4rem;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(255,255,255,0.95);
    border-radius: 0.5rem;
    padding: 0.25rem;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}
.cat-brand-badge img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}
.cat-sort-select {
    border: 1px solid #e5e7eb;
    border-radius: 0.75rem;
    padding: 0.5rem 1rem;
    font-size: 0.875rem;
    transition: all 0.2s ease;
}
.cat-sort-select:focus {
    outline: none;
    border-color: rgb(var(--cat-accent));
    box-shadow: 0 0 0 3px rgba(20,184,166,0.15);
}
.cat-filter-btn {
    transition: all 0.2s ease;
}
.cat-filter-btn:hover {
    background: #0d9488 !important;
    transform: translateY(-1px);
}
.cat-empty-icon {
    animation: cat-float 3s ease-in-out infinite;
}
@keyframes cat-float { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-6px); } }
.cat-pagination nav[role="navigation"] a,
.cat-pagination nav[role="navigation"] span[aria-hidden] {
    transition: all 0.2s ease;
    border-radius: 0.5rem;
}
.cat-pagination nav[role="navigation"] a:hover { background: rgba(20,184,166,0.1) !important; color: #0d9488; border-color: rgba(20,184,166,0.3) !important; }
.cat-pagination nav[role="navigation"] li[aria-current="page"] span {
    background: linear-gradient(135deg, rgb(var(--cat-accent)) 0%, rgb(var(--cat-accent-hover)) 100%) !important;
    border-color: transparent !important;
}
.cat-filter-checkbox:checked { accent-color: rgb(var(--cat-accent)); }
.scrollbar-hide { -ms-overflow-style: none; scrollbar-width: none; }
.scrollbar-hide::-webkit-scrollbar { display: none; }
</style>
<?php
    $sfH1Field = filled($category->getH1Override($store?->id)) ? 'h1_override' : 'name';
    $sfH1Value = $categoryH1 ?? $category->name;
    $containerClass = match($layout ?? 'default') {
        'full_width' => 'max-w-full px-4 sm:px-6 lg:px-8',
        'landing' => 'max-w-5xl mx-auto px-4 sm:px-6 lg:px-8',
        'minimal' => 'max-w-4xl mx-auto px-4 sm:px-6',
        default => 'max-w-7xl mx-auto px-4 sm:px-6 lg:px-8',
    };
    $gridCols = match((int)($productColumns ?? $subcategoryColumns ?? 3)) {
        2 => 'grid-cols-1 sm:grid-cols-2',
        4 => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-4',
        5 => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-5',
        6 => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6',
        default => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4',
    };
?>
<div class="category-page bg-gradient-to-b from-gray-50/80 to-white min-h-screen <?php echo e($layout === 'full_width' ? '' : ''); ?>">
    <div class="<?php echo e($containerClass); ?> py-8 lg:py-12">
        
        <div class="flex flex-wrap items-center justify-between gap-3 mb-8">
        <nav class="cat-breadcrumb flex-1 min-w-0" aria-label="Breadcrumb">
            <ol class="flex items-center flex-wrap gap-2 text-sm text-gray-500">
                <li>
                    <a href="<?php echo e(url('/')); ?>" class="inline-flex items-center text-gray-500 hover:text-teal-600">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M10.707 2.293a1 1 0 00-1.414 0l-7 7a1 1 0 001.414 1.414L4 10.414V17a1 1 0 001 1h2a1 1 0 001-1v-2a1 1 0 011-1h2a1 1 0 011 1v2a1 1 0 001 1h2a1 1 0 001-1v-6.586l.293.293a1 1 0 001.414-1.414l-7-7z"/>
                        </svg>
                    </a>
                </li>
                <?php $__currentLoopData = $breadcrumb; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <li class="flex items-center gap-2">
                    <svg class="w-4 h-4 text-gray-300 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"/>
                    </svg>
                    <?php if($loop->last): ?>
                        <span class="text-gray-900 font-semibold"><?php echo e($item['name']); ?></span>
                    <?php else: ?>
                        <a href="<?php echo e($item['url']); ?>" class="hover:text-teal-600"><?php echo e($item['name']); ?></a>
                    <?php endif; ?>
                </li>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </ol>
        </nav>
        <?php if($categoryEditor ?? null): ?>
            <?php echo $__env->make('catalog::storefront.category-editor.button', ['class' => 'sf-admin-drawer-trigger'], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
        <?php endif; ?>
        </div>

        <div class="flex flex-col lg:flex-row gap-10 lg:gap-12">
            
            <?php if($category->children->isNotEmpty() || (isset($brandFilters) && $brandFilters->isNotEmpty()) || (isset($filterableAttributes) && $filterableAttributes->isNotEmpty())): ?>
            <aside class="lg:w-72 flex-shrink-0 space-y-6">
                
                <?php if($category->children->isNotEmpty()): ?>
                <div class="cat-sidebar-card p-6 sticky top-4">
                    <h3 class="text-base font-bold text-gray-900 mb-4 tracking-tight"><?php echo e(__('catalog::catalog.subcategories')); ?></h3>
                    <?php $subDisp = $subcategoryDisplay ?? 'grid'; ?>
                    <?php if($subDisp === 'dropdown'): ?>
                    <select onchange="if(this.value) window.location.href=this.value" class="w-full cat-sort-select focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                        <option value=""><?php echo e(__('catalog::catalog.select_subcategory', [], 'Select subcategory...')); ?></option>
                        <?php $__currentLoopData = $category->children; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $subcategory): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php $subSlug = $subcategory->getSlugForStore($store?->id); ?>
                            <?php if($subSlug): ?>
                            <option value="<?php echo e(route('storefront.url', ['path' => $subSlug])); ?>" <?php echo e(request()->route('path') === $subSlug ? 'selected' : ''); ?>><?php echo e($subcategory->name); ?></option>
                            <?php endif; ?>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                    <?php elseif($subDisp === 'grid' || $subDisp === 'list'): ?>
                    <?php
                        $subCols = $subDisp === 'grid' ? match((int)($subcategoryColumns ?? 3)) {
                            2 => 'grid-cols-1 sm:grid-cols-2',
                            4 => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-4',
                            5 => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-5',
                            6 => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6',
                            default => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3',
                        } : 'grid-cols-1';
                    ?>
                    <div class="<?php echo e($subDisp === 'grid' ? 'grid ' . $subCols . ' gap-2' : 'space-y-1'); ?>">
                        <?php $__currentLoopData = $category->children; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $subcategory): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php
                                $subSlug = $subcategory->getSlugForStore($store?->id);
                                $isActive = request()->route('path') === $subSlug;
                            ?>
                            <?php if($subSlug): ?>
                            <a href="<?php echo e(route('storefront.url', ['path' => $subSlug])); ?>" class="cat-subcat-link flex items-center px-4 py-2.5 text-sm text-gray-700 rounded-lg <?php echo e($isActive ? 'active' : ''); ?>">
                                <span><?php echo e($subcategory->name); ?></span>
                            </a>
                            <?php endif; ?>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                    <?php else: ?>
                    <nav class="space-y-1">
                        <?php $__currentLoopData = $category->children; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $subcategory): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php
                                $subSlug = $subcategory->getSlugForStore($store?->id);
                                $subChildren = $subcategory->children ?? collect();
                                $hasChildren = $subChildren->isNotEmpty();
                                $isActive = request()->route('path') === $subSlug;
                            ?>
                            <?php if($subSlug): ?>
                            <div class="subcategory-item <?php echo e($hasChildren ? 'has-children' : ''); ?>">
                                <a href="<?php echo e(route('storefront.url', ['path' => $subSlug])); ?>" class="cat-subcat-link flex items-center justify-between px-4 py-2.5 text-sm text-gray-700 rounded-lg <?php echo e($isActive ? 'active' : ''); ?>">
                                    <span><?php echo e($subcategory->name); ?></span>
                                    <?php if($hasChildren): ?>
                                    <svg class="w-4 h-4 subcategory-arrow transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                    </svg>
                                    <?php endif; ?>
                                </a>
                                <?php if($hasChildren): ?>
                                <div class="subcategory-children ml-4 mt-1 space-y-1 hidden">
                                    <?php $__currentLoopData = $subChildren; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $subChild): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <?php
                                            $subChildSlug = $subChild->getSlugForStore($store?->id);
                                        ?>
                                        <?php if($subChildSlug): ?>
                                        <a href="<?php echo e(route('storefront.url', ['path' => $subChildSlug])); ?>" class="cat-subcat-link block px-4 py-2 text-sm text-gray-600 rounded-lg <?php echo e(request()->route('path') === $subChildSlug ? 'active' : ''); ?>">
                                            <?php echo e($subChild->name); ?>

                                        </a>
                                        <?php endif; ?>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </div>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </nav>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                
                <?php if((isset($brandFilters) && $brandFilters->isNotEmpty()) || (isset($filterableAttributes) && $filterableAttributes->isNotEmpty())): ?>
                <div class="cat-sidebar-card p-6 sticky top-4">
                    <h3 class="text-base font-bold text-gray-900 mb-4 tracking-tight"><?php echo e(__('catalog::catalog.filters', [], 'Filters')); ?></h3>
                    <form method="get" action="<?php echo e(url()->current()); ?>" id="filter-form" class="space-y-4">
                        <?php $__currentLoopData = request()->query(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php if(!str_starts_with($k, 'filter_')): ?>
                            <?php $__currentLoopData = (array)$v; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $vv): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <input type="hidden" name="<?php echo e($k); ?>" value="<?php echo e($vv); ?>">
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            <?php endif; ?>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        <?php if(isset($brandFilters) && $brandFilters->isNotEmpty()): ?>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2"><?php echo e(__('catalog::catalog.brand', [], 'Brand')); ?></label>
                            <div class="space-y-1.5 max-h-40 overflow-y-auto">
                                <?php $currentBrands = request()->query('filter_brand', request()->query('brand_ids', [])); $currentBrands = is_array($currentBrands) ? array_map('strval', $currentBrands) : []; ?>
                                <?php $__currentLoopData = $brandFilters; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $brand): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <label class="flex items-center gap-2.5 cursor-pointer py-1 hover:text-gray-900 transition-colors">
                                    <input type="checkbox" name="filter_brand[]" value="<?php echo e($brand['id']); ?>" <?php echo e(in_array((string)$brand['id'], $currentBrands) ? 'checked' : ''); ?> class="rounded border-gray-300 text-teal-600 focus:ring-teal-500 cat-filter-checkbox filter-checkbox">
                                    <span class="text-sm text-gray-600"><?php echo e($brand['name']); ?><?php if(!empty($filterShowCounts) && isset($brand['count'])): ?> (<?php echo e($brand['count']); ?>)<?php endif; ?></span>
                                </label>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        <?php $__currentLoopData = $filterableAttributes ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $attr): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2"><?php echo e($attr['name']); ?></label>
                            <div class="space-y-1.5 max-h-40 overflow-y-auto">
                                <?php $__currentLoopData = $attr['values']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $val): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php
                                    $value = is_array($val) ? ($val['value'] ?? '') : $val;
                                    $count = is_array($val) ? ($val['count'] ?? null) : null;
                                    $param = 'filter_' . $attr['id'];
                                    $current = request()->query($param, []);
                                    $current = is_array($current) ? $current : [$current];
                                    $checked = in_array($value, $current);
                                ?>
                                <label class="flex items-center gap-2.5 cursor-pointer py-1 hover:text-gray-900 transition-colors">
                                    <input type="checkbox" name="<?php echo e($param); ?>[]" value="<?php echo e($value); ?>" <?php echo e($checked ? 'checked' : ''); ?> class="rounded border-gray-300 text-teal-600 focus:ring-teal-500 cat-filter-checkbox filter-checkbox">
                                    <span class="text-sm text-gray-600"><?php echo e($value); ?><?php if($count !== null): ?> (<?php echo e($count); ?>)<?php endif; ?></span>
                                </label>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </div>
                        </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        <button type="submit" class="cat-filter-btn w-full bg-teal-600 text-white py-2.5 px-4 rounded-xl text-sm font-semibold hover:bg-teal-700 shadow-md"><?php echo e(__('catalog::catalog.apply_filters', [], 'Apply')); ?></button>
                        <?php $hasFilters = collect(request()->query())->keys()->filter(fn($k) => str_starts_with($k, 'filter_') || $k === 'brand_ids')->isNotEmpty(); ?>
                        <?php if($hasFilters): ?>
                        <a href="<?php echo e(url()->current()); ?>" class="block text-center text-sm text-gray-500 hover:text-gray-700"><?php echo e(__('catalog::catalog.clear_filters', [], 'Clear filters')); ?></a>
                        <?php endif; ?>
                    </form>
                </div>
                <?php endif; ?>
            </aside>
            <?php endif; ?>

            
            <div class="flex-1">
                
                <?php
                    $bannerImage = $heroImageUrl ?? ($categoryImage ?? null);
                ?>
                <?php if($bannerImage): ?>
                <div class="cat-hero mb-8">
                    <?php if($heroLinkUrl ?? null): ?>
                    <a href="<?php echo e($heroLinkUrl); ?>" class="block h-56 sm:h-72 lg:h-80">
                        <img src="<?php echo e($bannerImage); ?>" alt="<?php echo e($category->name); ?>" class="w-full h-full object-cover">
                    </a>
                    <?php else: ?>
                    <div class="h-56 sm:h-72 lg:h-80">
                        <img src="<?php echo e($bannerImage); ?>" alt="<?php echo e($category->name); ?>" class="w-full h-full object-cover">
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                
                <div class="mb-8">
                    <h1 class="text-3xl sm:text-4xl font-bold text-gray-900 mb-2 tracking-tight"<?php if($categoryEditor ?? null): ?> data-sf-edit="<?php echo e($sfH1Field); ?>" data-sf-type="text" data-sf-value="<?php echo e(e($sfH1Value)); ?>"<?php endif; ?>><?php echo e($sfH1Value); ?></h1>

                    <?php if(in_array($displayMode ?? 'products_and_page', ['products_and_page', 'page'])): ?>
                        <?php
                            $descAbove = $category->getDescriptionAbove($store?->id);
                        ?>
                        <?php if($descAbove || ($categoryEditor ?? null)): ?>
                            <div class="prose prose-gray max-w-none mb-8 text-gray-600 leading-relaxed js-seo-content-zone"<?php if($categoryEditor ?? null): ?> data-seo-field="description_above"<?php endif; ?>><?php if($descAbove): ?><?php echo $descAbove; ?><?php endif; ?></div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>

                
                <?php if(isset($galleryUrls) && $galleryUrls->isNotEmpty()): ?>
                <div class="mb-8 overflow-x-auto scrollbar-hide">
                    <div class="flex gap-4 pb-2">
                        <?php $__currentLoopData = $galleryUrls; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $url): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <img src="<?php echo e($url); ?>" alt="" class="h-36 w-auto object-cover rounded-xl shadow-md flex-shrink-0 hover:shadow-lg transition-shadow duration-300">
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                </div>
                <?php endif; ?>

                
                <?php if(isset($featuredProducts) && $featuredProducts->isNotEmpty()): ?>
                <div class="mb-12">
                    <h2 class="text-xl font-bold text-gray-900 mb-6 tracking-tight"><?php echo e(__('catalog::catalog.featured_products', [], 'Featured')); ?></h2>
                    <div class="grid <?php echo e($gridCols); ?> gap-6 mb-6">
                        <?php $__currentLoopData = $featuredProducts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $product): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <a href="<?php echo e(url('/product/' . ($product->getSlug() ?: $product->id))); ?>" class="cat-product-card group block">
                            <div class="cat-card-img-wrap aspect-square bg-gray-100">
                                <?php if($product->getImageUrl()): ?>
                                    <?php $hasDiscount = $product->special_price && $product->special_price < $product->price; ?>
                                    <?php if($hasDiscount): ?><span class="cat-sale-badge"><?php echo e(__('catalog::catalog.sale', [], 'Sale')); ?></span><?php endif; ?>
                                    <?php if($product->isVirtual()): ?><span class="cat-sale-badge" style="background: linear-gradient(135deg, #0d9488 0%, #0f766e 100%); top: auto; bottom: 0.75rem;"><?php echo e(__('catalog::catalog.virtual_product', [], 'Virtual')); ?></span><?php endif; ?>
                                    <?php if($product->brand && $product->brand->getFirstMediaUrl('logo')): ?>
                                        <div class="cat-brand-badge" title="<?php echo e($product->brand->getName()); ?>">
                                            <img src="<?php echo e($product->brand->getFirstMediaUrl('logo')); ?>" alt="<?php echo e($product->brand->getName()); ?>">
                                        </div>
                                    <?php endif; ?>
                                    <?php echo $__env->make('catalog::storefront.partials.product-seo-card-badge', [
                                        'product' => $product,
                                        'productSeoSummaries' => $productSeoSummaries ?? [],
                                    ], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                                    <img src="<?php echo e($product->getImageUrl()); ?>" alt="<?php echo e($product->getName()); ?>" class="w-full h-full object-cover">
                                <?php else: ?>
                                    <div class="w-full h-full flex items-center justify-center text-gray-300">
                                        <svg class="w-20 h-20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="p-5">
                                <h3 class="cat-card-title font-semibold text-gray-900 mb-2 line-clamp-2 text-[15px]"><?php echo e($product->getName()); ?></h3>
                                <p class="text-lg font-bold text-gray-900"><?php echo e(number_format((float) ($product->special_price && $product->special_price < $product->price ? $product->special_price : $product->price), 2)); ?> <?php echo e($store?->currency ?? 'RSD'); ?></p>
                            </div>
                        </a>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                </div>
                <?php endif; ?>

                
                <?php if(in_array($displayMode ?? 'products_and_page', ['products', 'products_and_page'])): ?>
                    <?php if($products->isEmpty()): ?>
                        <div class="text-center py-20 px-6">
                            <div class="cat-empty-icon inline-flex items-center justify-center w-24 h-24 rounded-full bg-gray-100 mb-6">
                                <svg class="w-12 h-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
                                </svg>
                            </div>
                            <p class="text-lg font-medium text-gray-600"><?php echo e(__('catalog::catalog.no_products_in_category', [], 'No products in this category yet.')); ?></p>
                        </div>
                    <?php else: ?>
                        
                        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-8 pb-6 border-b border-gray-100">
                            <div class="text-sm text-gray-500">
                                <?php echo e(__('catalog::catalog.showing', [], 'Showing')); ?> 
                                <span class="font-semibold text-gray-900"><?php echo e($products->firstItem()); ?></span> – 
                                <span class="font-semibold text-gray-900"><?php echo e($products->lastItem()); ?></span> 
                                <?php echo e(__('catalog::catalog.of', [], 'of')); ?> 
                                <span class="font-semibold text-gray-900"><?php echo e($products->total()); ?></span> 
                                <?php echo e(__('catalog::catalog.products', [], 'products')); ?>

                            </div>
                            <div class="flex items-center gap-3">
                                <label for="sort-select" class="text-sm font-medium text-gray-600"><?php echo e(__('catalog::catalog.sort_by', [], 'Sort by')); ?>:</label>
                                <select id="sort-select" onchange="window.location.href = updateQueryParam('sort', this.value)" class="cat-sort-select">
                                    <option value="position" <?php echo e($sortBy === 'position' ? 'selected' : ''); ?>><?php echo e(__('catalog::catalog.sort_position', [], 'Position')); ?></option>
                                    <option value="name" <?php echo e($sortBy === 'name' ? 'selected' : ''); ?>><?php echo e(__('catalog::catalog.sort_name', [], 'Name A-Z')); ?></option>
                                    <option value="price" <?php echo e($sortBy === 'price' ? 'selected' : ''); ?>><?php echo e(__('catalog::catalog.sort_price', [], 'Price: Low to High')); ?></option>
                                    <option value="newest" <?php echo e($sortBy === 'newest' ? 'selected' : ''); ?>><?php echo e(__('catalog::catalog.sort_newest', [], 'Newest')); ?></option>
                                </select>
                            </div>
                        </div>

                        
                        <div class="grid <?php echo e($gridCols); ?> gap-6 lg:gap-8 mb-10">
                            <?php $__currentLoopData = $products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $product): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <a href="<?php echo e(url('/product/' . ($product->getSlug() ?: $product->id))); ?>" class="cat-product-card group block">
                                    <div class="cat-card-img-wrap aspect-square bg-gray-100">
                                        <?php if($product->getImageUrl()): ?>
                                            <?php $hasDiscount = $product->special_price && $product->special_price < $product->price; ?>
                                            <?php if($hasDiscount): ?><span class="cat-sale-badge"><?php echo e(__('catalog::catalog.sale', [], 'Sale')); ?></span><?php endif; ?>
                                            <?php if($product->isVirtual()): ?><span class="cat-sale-badge" style="background: linear-gradient(135deg, #0d9488 0%, #0f766e 100%); top: auto; bottom: 0.75rem;"><?php echo e(__('catalog::catalog.virtual_product', [], 'Virtual')); ?></span><?php endif; ?>
                                            <?php if($product->brand && $product->brand->getFirstMediaUrl('logo')): ?>
                                                <div class="cat-brand-badge" title="<?php echo e($product->brand->getName()); ?>">
                                                    <img src="<?php echo e($product->brand->getFirstMediaUrl('logo')); ?>" alt="<?php echo e($product->brand->getName()); ?>">
                                                </div>
                                            <?php endif; ?>
                                            <?php echo $__env->make('catalog::storefront.partials.product-seo-card-badge', [
                                        'product' => $product,
                                        'productSeoSummaries' => $productSeoSummaries ?? [],
                                    ], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                                            <img src="<?php echo e($product->getImageUrl()); ?>" alt="<?php echo e($product->getName()); ?>" class="w-full h-full object-cover">
                                        <?php else: ?>
                                            <div class="w-full h-full flex items-center justify-center text-gray-300">
                                                <svg class="w-20 h-20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                                </svg>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="p-5">
                                        <h3 class="cat-card-title font-semibold text-gray-900 mb-2 line-clamp-2 text-[15px]"><?php echo e($product->getName()); ?></h3>
                                        <p class="text-lg font-bold text-gray-900"><?php echo e(number_format((float) ($product->special_price && $product->special_price < $product->price ? $product->special_price : $product->price), 2)); ?> <?php echo e($store?->currency ?? 'RSD'); ?></p>
                                    </div>
                                </a>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </div>

                        
                        <?php if($products->hasPages()): ?>
                        <div class="mt-12 cat-pagination">
                            <?php echo e($products->links('pagination.default')); ?>

                        </div>
                        <?php endif; ?>
                    <?php endif; ?>
                <?php endif; ?>

                
                <?php if(in_array($displayMode ?? 'products_and_page', ['products_and_page', 'page'])): ?>
                    <?php
                        $descBelow = $category->getDescriptionBelow($store?->id);
                    ?>
                    <?php if(!empty($descBelow)): ?>
                        <div class="prose prose-gray max-w-none mt-12 pt-10 border-t border-gray-100"><?php echo $descBelow; ?></div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php $__env->startPush('scripts'); ?>
<script>
function updateQueryParam(key, value) {
    const url = new URL(window.location.href);
    url.searchParams.set(key, value);
    url.searchParams.delete('page');
    return url.toString();
}

// Subcategory dropdown functionality
document.addEventListener('DOMContentLoaded', function() {
    const subcategoryItems = document.querySelectorAll('.subcategory-item.has-children');
    
    subcategoryItems.forEach(item => {
        const link = item.querySelector('a');
        const children = item.querySelector('.subcategory-children');
        const arrow = item.querySelector('.subcategory-arrow');
        
        if (link && children && arrow) {
            link.addEventListener('click', function(e) {
                // If clicking on a parent with children, toggle children instead of navigating
                if (e.target === arrow || e.target.closest('svg') === arrow) {
                    e.preventDefault();
                    e.stopPropagation();
                    children.classList.toggle('hidden');
                    arrow.classList.toggle('rotate-90');
                }
            });
        }
    });
});
</script>
<?php $__env->stopPush(); ?>

<?php if($categoryEditor ?? null): ?>
<?php echo $__env->make('catalog::storefront.category-editor.bootstrap', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH D:\Radni\B2C-main\themes\storefront\storefront-clasic\views/category.blade.php ENDPATH**/ ?>