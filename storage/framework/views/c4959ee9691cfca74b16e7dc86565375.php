<?php
    $store = function_exists('currentStore') ? currentStore() : null;
    $contentCategory = isset($displayCategory) && $displayCategory ? $displayCategory : $category;
    $normalizeSchemaText = function ($s) {
        $s = trim((string) $s);
        $s = preg_replace('/\s+/', ' ', $s);
        if ($s === '') return '';
        return mb_strtoupper(mb_substr($s, 0, 1, 'UTF-8'), 'UTF-8') . mb_strtolower(mb_substr($s, 1, null, 'UTF-8'), 'UTF-8');
    };
    $metaTitle = $contentCategory->getMetaTitle($store?->id);
    $metaDescription = $contentCategory->getMetaDescription($store?->id);
    $metaRobots = $contentCategory->getMetaRobots($store?->id);
    $canonicalOverride = $contentCategory->getCanonicalOverride($store?->id);
    $ogImage = $contentCategory->getOgImageUrl($store?->id);
    $categoryPath = request()->route('path');
    $baseCategoryUrl = $categoryPath ? route('storefront.url', ['path' => $categoryPath]) : url()->current();
    $canonicalUrl = $canonicalOverride ?: $baseCategoryUrl;
    $hasQueryParams = trim((string) (request()->getQueryString() ?? '')) !== '';
    $robotsContent = $hasQueryParams ? 'noindex,follow' : ($metaRobots ?: 'index, follow');
    $rootCategory = $store?->rootCategory ?? \Modules\Catalog\App\Models\Category::getDefault();
    $rootId = $rootCategory?->id;
    $breadcrumb = [];
    $current = $contentCategory;
    while ($current) {
        if ($current->id !== $rootId) {
            $slug = $current->getSlugForStore($store?->id);
            $breadcrumb[] = [
                'name' => $normalizeSchemaText($current->name),
                'url' => $slug ? route('storefront.url', ['path' => $slug]) : url('/')
            ];
        }
        $current = $current->parent;
    }
    $breadcrumb = array_reverse($breadcrumb);
    $productColumns = (int) ($productColumns ?? 4);
    $gridColClass = '2xl:col-span-3 xl:col-span-4 md:col-span-6 col-span-12';
    $isPillarPage = ($displayMode ?? '') === 'page';
    $isLandingPage = ($layout ?? '') === 'landing';
    /* Isti sivi blok (H1 centar + breadcrumb) kao pillar: products / products_and_page (bez obzira na filter sidebar) */
    $useFilteredListingPageTitle = in_array($displayMode ?? 'products_and_page', ['products', 'products_and_page'], true)
        && ($layout ?? '') !== 'landing';
    $usePageTitleBlock = $isPillarPage || $isLandingPage || $useFilteredListingPageTitle;
?>


<?php $__env->startSection('title', $metaTitle ?: $contentCategory->name); ?>
<?php $__env->startSection('meta_title', $metaTitle ?: $contentCategory->name); ?>
<?php $__env->startSection('meta_description', $metaDescription); ?>
<?php $__env->startSection('robots', $robotsContent); ?>
<?php $__env->startSection('canonical', $canonicalUrl); ?>
<?php $__env->startSection('og_type', 'website'); ?>
<?php if($ogImage): ?>
<?php $__env->startSection('og_image', str_starts_with($ogImage, 'http') ? $ogImage : url($ogImage)); ?>
<?php $__env->startSection('og_image_alt', $contentCategory->name); ?>
<?php endif; ?>

<?php $__env->startPush('head'); ?>
<?php
    $schemaBaseUrl = rtrim(config('app.url'), '/');
    $schemaUrl = function ($url) use ($schemaBaseUrl) {
        $url = $url ?: '/';
        $path = parse_url($url, PHP_URL_PATH);
        $path = $path !== null && $path !== '' ? $path : '/';
        $query = parse_url($url, PHP_URL_QUERY);
        return $schemaBaseUrl . $path . ($query ? '?' . $query : '');
    };
    $schemaBreadcrumb = array_merge(
        [['name' => $normalizeSchemaText(__('catalog::catalog.home')), 'url' => $schemaUrl(url('/'))]],
        array_map(fn ($item) => ['name' => $item['name'], 'url' => $schemaUrl($item['url'])], $breadcrumb)
    );
    $schemaCategoryModel = \Modules\Catalog\App\Models\Category::class;
    $schemaProductModel = \Modules\Catalog\App\Models\Product::class;
    $schemaValidSorts = [
        $schemaCategoryModel::SORT_POSITION,
        $schemaCategoryModel::SORT_NAME,
        $schemaCategoryModel::SORT_PRICE,
        $schemaCategoryModel::SORT_NEWEST,
        $schemaCategoryModel::SORT_ON_SALE,
        $schemaCategoryModel::SORT_BESTSELLER,
    ];
    $schemaSortBy = in_array($sortBy ?? '', $schemaValidSorts, true) ? $sortBy : $schemaCategoryModel::SORT_NEWEST;
    $schemaDir = (($sortDirection ?? 'asc') === 'desc') ? 'desc' : 'asc';
    $schemaItemListOrder = match ($schemaSortBy) {
        $schemaCategoryModel::SORT_POSITION,
        $schemaCategoryModel::SORT_NAME,
        $schemaCategoryModel::SORT_PRICE => $schemaDir === 'desc'
            ? 'https://schema.org/ItemListOrderDescending'
            : 'https://schema.org/ItemListOrderAscending',
        $schemaCategoryModel::SORT_NEWEST => 'https://schema.org/ItemListOrderDescending',
        $schemaCategoryModel::SORT_ON_SALE,
        $schemaCategoryModel::SORT_BESTSELLER => 'https://schema.org/ItemListUnordered',
        default => 'https://schema.org/ItemListUnordered',
    };
    $schemaInLanguage = match (app()->getLocale()) {
        'sr' => 'sr-RS',
        'en' => 'en-US',
        default => str_replace('_', '-', app()->getLocale()),
    };
?>

<script type="application/ld+json">
{
    "@context": "https://schema.org",
    "@type": "BreadcrumbList",
    "inLanguage": "<?php echo e($schemaInLanguage); ?>",
    "itemListElement": [
        <?php $__currentLoopData = $schemaBreadcrumb; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        {
            "@type": "ListItem",
            "position": <?php echo e($index + 1); ?>,
            "name": <?php echo json_encode($item['name']); ?>,
            "item": "<?php echo e($item['url']); ?>"
        }<?php echo e($loop->last ? '' : ','); ?>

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
        $schemaDescription = $contentCategory->name;
    }
    $schemaCollectionName = $normalizeSchemaText($contentCategory->name);
    $collectionNumberOfItems = isset($products) ? (method_exists($products, 'total') ? $products->total() : $products->count()) : 0;
    $schemaItemListId = $schemaUrl($canonicalUrl) . '#category-product-list';
    $schemaItemListName = filled($featuredProductsHeading ?? null)
        ? (string) $featuredProductsHeading
        : __('catalog::catalog.featured_products_for_category', ['name' => optional($contentCategory)->name ?? __('catalog::catalog.featured_products')]);
?>

<script type="application/ld+json">
{
    "@context": "https://schema.org",
    "@type": "CollectionPage",
    "name": <?php echo json_encode($schemaCollectionName); ?>,
    "description": <?php echo json_encode($schemaDescription); ?>,
    "url": "<?php echo e($schemaUrl($canonicalUrl)); ?>",
    "inLanguage": "<?php echo e($schemaInLanguage); ?>",
    "datePublished": "<?php echo e($contentCategory->created_at?->format(\DateTimeInterface::ATOM) ?? now()->format(\DateTimeInterface::ATOM)); ?>",
    "dateModified": "<?php echo e($contentCategory->updated_at?->format(\DateTimeInterface::ATOM) ?? now()->format(\DateTimeInterface::ATOM)); ?>"
    <?php if($collectionNumberOfItems > 0): ?>
    ,"numberOfItems": <?php echo e($collectionNumberOfItems); ?>

    ,"mainEntity": {
        "@type": "ItemList",
        "@id": "<?php echo e($schemaItemListId); ?>",
        "name": <?php echo json_encode($schemaItemListName); ?>,
        "inLanguage": "<?php echo e($schemaInLanguage); ?>",
        "itemListOrder": "<?php echo e($schemaItemListOrder); ?>"
    }
    <?php endif; ?>
    <?php if($ogImage): ?>
    ,"image": {
        "@type": "ImageObject",
        "url": "<?php echo e(str_starts_with($ogImage, 'http') ? $ogImage : $schemaUrl(url($ogImage))); ?>"
    }
    <?php endif; ?>
}
</script>

<?php if(isset($products) && $products->isNotEmpty()): ?>
<?php
    $itemListTotal = method_exists($products, 'total') ? $products->total() : $products->count();
    $itemListOffset = method_exists($products, 'currentPage') && method_exists($products, 'perPage')
        ? (($products->currentPage() - 1) * $products->perPage()) : 0;
?>
<script type="application/ld+json">
{
    "@context": "https://schema.org",
    "@type": "ItemList",
    "@id": "<?php echo e($schemaItemListId); ?>",
    "name": <?php echo json_encode($schemaItemListName); ?>,
    "inLanguage": "<?php echo e($schemaInLanguage); ?>",
    "itemListOrder": "<?php echo e($schemaItemListOrder); ?>",
    "numberOfItems": <?php echo e($itemListTotal); ?>,
    "itemListElement": [
        <?php $__currentLoopData = $products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $product): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php
            $schemaProductName = trim((string) ($product->getName() ?? $product->name ?? ''));
            $schemaProductName = preg_replace('/\s+/', ' ', $schemaProductName);
            if ($schemaProductName !== '' && mb_strtoupper($schemaProductName) === $schemaProductName) {
                $schemaProductName = mb_convert_case($schemaProductName, MB_CASE_TITLE, 'UTF-8');
            }
            $productListPosition = $itemListOffset + $index + 1;
            $schemaProductPageUrl = $schemaUrl(route('storefront.url', ['path' => 'product/' . ($product->getSlug($store?->id) ?: $product->id)]));
            $rawProductImage = $product->getImageUrl();
            $schemaProductImage = $rawProductImage ? (str_starts_with($rawProductImage, 'http') ? $rawProductImage : $schemaUrl(url($rawProductImage))) : null;
            $basePrice = (float) $product->price;
            $specialPrice = $product->special_price !== null ? (float) $product->special_price : null;
            $schemaOfferPrice = ($specialPrice !== null && $specialPrice > 0 && $specialPrice < $basePrice) ? $specialPrice : $basePrice;
            $schemaPriceCurrency = (string) ($store?->currency ?? 'RSD');
            if (!$product->enabled) {
                $schemaAvailabilityUrl = 'https://schema.org/OutOfStock';
            } else {
                $schemaAvailabilityUrl = match ($product->stock_status ?? '') {
                    $schemaProductModel::AVAILABILITY_UNAVAILABLE => 'https://schema.org/OutOfStock',
                    $schemaProductModel::AVAILABILITY_ON_REQUEST => 'https://schema.org/PreOrder',
                    default => 'https://schema.org/InStock',
                };
            }
        ?>
        {
            "@type": "ListItem",
            "position": <?php echo e($productListPosition); ?>,
            "item": {
                "@type": "Product",
                "name": <?php echo json_encode($schemaProductName); ?>,
                "url": "<?php echo e($schemaProductPageUrl); ?>"
                <?php if(filled(trim((string) ($product->sku ?? '')))): ?>
                ,"sku": <?php echo json_encode(trim((string) $product->sku)); ?>

                <?php endif; ?>
                <?php if($schemaProductImage): ?>
                ,"image": "<?php echo e($schemaProductImage); ?>"
                <?php endif; ?>
                ,"offers": {
                    "@type": "Offer",
                    "price": <?php echo e(json_encode(round($schemaOfferPrice, 2))); ?>,
                    "priceCurrency": <?php echo json_encode($schemaPriceCurrency); ?>,
                    "url": "<?php echo e($schemaProductPageUrl); ?>",
                    "availability": "<?php echo e($schemaAvailabilityUrl); ?>"
                }
            }
        }<?php echo e($loop->last ? '' : ','); ?>

        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    ]
}
</script>
<?php endif; ?>
<?php
    $faqItems = $contentCategory->getFaqItems($store?->id);
    $faqForSchema = [];
    foreach ($faqItems as $item) {
        $q = trim(preg_replace('/\s+/', ' ', (string) ($item['question'] ?? '')));
        $a = trim(preg_replace('/\s+/', ' ', (string) ($item['answer'] ?? '')));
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
    "inLanguage": "<?php echo e($schemaInLanguage); ?>",
    "mainEntity": [
        <?php $__currentLoopData = $faqForSchema; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $faq): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        {
            "@type": "Question",
            "name": <?php echo json_encode($faq['question']); ?>,
            "acceptedAnswer": {
                "@type": "Answer",
                "text": <?php echo json_encode($faq['answer']); ?>

            }
        }<?php echo e($loop->last ? '' : ','); ?>

        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    ]
}
</script>
<?php endif; ?>
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
<?php
    $sfH1Field = filled($contentCategory->getH1Override($store?->id)) ? 'h1_override' : 'name';
    $sfH1Value = $categoryH1 ?? $contentCategory->name;
?>
<?php if($usePageTitleBlock): ?>

<div class="page-title-wrapper p_title_small bg-gray-200 py-6">
    <div class="container text-center">
        <?php if($categoryEditor ?? null): ?>
        <div class="flex justify-end mb-3">
            <?php echo $__env->make('catalog::storefront.category-editor.button', ['class' => 'sf-admin-drawer-trigger'], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
        </div>
        <?php endif; ?>
        <header class="page-header text-center mb-3">
            <h1 class="text-light-primary-text text-3xl md:text-4xl lg:text-5xl font-bold mb-0"<?php if($categoryEditor ?? null): ?> data-sf-edit="<?php echo e($sfH1Field); ?>" data-sf-type="text" data-sf-value="<?php echo e(e($sfH1Value)); ?>"<?php endif; ?>><?php echo e($sfH1Value); ?></h1>
        </header>
        <nav aria-label="<?php echo e(__('catalog::catalog.breadcrumb') ?: 'Breadcrumb'); ?>" class="breadcrumb flex justify-center">
            <ol class="flex flex-wrap items-center justify-center gap-x-2 gap-y-1 text-sm" itemscope itemtype="https://schema.org/BreadcrumbList">
                <li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
                    <a href="<?php echo e(url('/')); ?>" itemprop="item" class="text-light-secondary-text hover:text-primary"><span itemprop="name"><?php echo e(__('catalog::catalog.home')); ?></span></a>
                    <meta itemprop="position" content="1">
                </li>
                <?php $__currentLoopData = $breadcrumb; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <li class="text-light-disabled-text" aria-hidden="true">/</li>
                <li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
                    <?php if($loop->last): ?>
                    <span itemprop="name" class="font-medium" style="color: #3b7f78;"><?php echo e($item['name']); ?></span>
                    <meta itemprop="item" content="<?php echo e($item['url']); ?>">
                    <?php else: ?>
                    <a href="<?php echo e($item['url']); ?>" itemprop="item" class="text-light-secondary-text hover:text-primary"><span itemprop="name"><?php echo e($item['name']); ?></span></a>
                    <?php endif; ?>
                    <meta itemprop="position" content="<?php echo e($index + 2); ?>">
                </li>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </ol>
        </nav>
    </div>
</div>
<?php else: ?>
<!-- ========== Breadcrumb Section Start (commercial) ========== -->
<div class="container py-12">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
    <div class="breadcrumb flex-1 min-w-0">
        <ul>
            <li>
                <a href="<?php echo e(url('/')); ?>">
                    <span class="inline-flex items-center justify-center">
                        <i class="hgi hgi-stroke hgi-home-01 text-2xl leading-6"></i>
                    </span>
                    <?php echo e(__('catalog::catalog.home')); ?>

                </a>
            </li>
            <?php $__currentLoopData = $breadcrumb; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <li class="text-light-disabled-text">&#8226;</li>
            <li>
                <?php if($loop->last): ?>
                <span class="text-sm leading-[22px] font-medium" style="color: #3b7f78;"><?php echo e($item['name']); ?></span>
                <?php else: ?>
                <a href="<?php echo e($item['url']); ?>" class="text-sm leading-[22px] hover:text-primary"><?php echo e($item['name']); ?></a>
                <?php endif; ?>
            </li>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </ul>
    </div>
    <?php if($categoryEditor ?? null): ?>
        <?php echo $__env->make('catalog::storefront.category-editor.button', ['class' => 'sf-admin-drawer-trigger'], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
    <?php endif; ?>
    </div>
</div>
<!-- ========== Breadcrumb Section End ========== -->
<?php endif; ?>

<?php
    $layout = $layout ?? 'default';
    $subcategoryDisplay = $subcategoryDisplay ?? 'grid';
    $subcategoryColumns = (int) ($subcategoryColumns ?? 3);
    $contentSubcategories = isset($subcategoryChildrenForContent) && $subcategoryChildrenForContent !== null
        ? $subcategoryChildrenForContent
        : $contentCategory->children;
    /* Pillar i listing: prikaži blok podkategorija kad ih ima; listing više ne zavisi od show_subcategories_above_products (isto kao pillar) */
    $showSubcategories = (in_array($displayMode ?? 'products_and_page', ['products', 'products_and_page'], true) || ($displayMode ?? '') === 'page')
        && $contentSubcategories->isNotEmpty();
    /* Kartice u gridu kao na pillar stranicama (ne dropdown/mega za ovaj red) */
    if ($showSubcategories && in_array($displayMode ?? '', ['products', 'products_and_page'], true)) {
        $subcategoryDisplay = 'grid';
    }
    $subcatColClass = $subcategoryColumns <= 2 ? 'md:col-span-6 col-span-12' : ($subcategoryColumns <= 4 ? 'xl:col-span-3 lg:col-span-4 md:col-span-6 col-span-12' : 'xl:col-span-2 lg:col-span-3 md:col-span-4 col-span-6');
    $subcategoryChildren = $contentSubcategories->filter(fn($c) => $c->getSlugForStore($store?->id));
    $megaMenuGridClass = match (min(6, max(2, $subcategoryColumns))) {
        2 => 'grid-cols-2 sm:grid-cols-2 md:grid-cols-2',
        3 => 'grid-cols-2 sm:grid-cols-3 md:grid-cols-3',
        4 => 'grid-cols-2 sm:grid-cols-3 md:grid-cols-4',
        5 => 'grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5',
        6 => 'grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6',
        default => 'grid-cols-2 sm:grid-cols-3 md:grid-cols-4',
    };
    $isPillar = ($displayMode ?? '') === 'page';
    $showFilterSidebar = $showFilterSidebar ?? true;
    $showSidebar = !$isPillar && $showFilterSidebar && ($layout ?? '') !== 'landing';
    $isLanding = ($layout ?? '') === 'landing';
    $mainColClass = $showSidebar ? 'xl:col-span-9 lg:col-span-8 col-span-12 row-start-1 lg:row-start-auto' : 'col-span-12';
?>
<!-- ========== Filter with 4-column Section Start (shop-left-sidebar-4col) ========== -->
<div class="pb-[90px] category-layout-<?php echo e($layout); ?> <?php echo e($isPillar ? 'category-type-pillar' : ''); ?> <?php echo e($isLanding ? 'category-type-landing' : ''); ?> <?php echo e($usePageTitleBlock ? 'category-layout-after-page-title' : ''); ?>">
    <div class="<?php echo e($layout === 'full_width' ? 'container-fluid px-4' : 'container'); ?>">
        
        <?php if(!empty(trim(strip_tags($descriptionAbove ?? '')))): ?>
        <div class="category-content-prose-wrap mb-6 md:mb-8 w-full">
            <div class="prose prose-lg prose-gray max-w-none text-light-secondary-text category-description-prose js-seo-content-zone"<?php if($categoryEditor ?? null): ?> data-seo-field="description_above"<?php endif; ?>><?php echo $descriptionAbove; ?></div>
        </div>
        <?php endif; ?>

        
        <?php if($showSubcategories && $subcategoryChildren->isNotEmpty()): ?>
        <section class="mb-6 md:mb-8 w-full" aria-label="<?php echo e(__('catalog::catalog.subcategories')); ?>">
            <?php if(filled($subcategoriesAboveHeading ?? null)): ?>
            <h2 class="text-light-primary-text text-2xl md:text-3xl font-bold mb-4 md:mb-5"><?php echo e($subcategoriesAboveHeading); ?></h2>
            <?php endif; ?>

            <?php if($subcategoryDisplay === 'dropdown'): ?>
            
            <div class="max-w-xs">
                <select class="form-select w-full rounded-xl border border-gray-100 bg-white px-4 py-3 text-light-primary-text focus:border-primary focus:ring-primary" aria-label="<?php echo e(__('catalog::catalog.subcategories')); ?>" onchange="if(this.value){window.location=this.value}">
                    <option value=""><?php echo e(__('catalog::catalog.select_subcategory')); ?></option>
                    <?php $__currentLoopData = $subcategoryChildren; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $child): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php $childSlug = $child->getSlugForStore($store?->id); ?>
                    <?php if($childSlug): ?>
                    <option value="<?php echo e(route('storefront.url', ['path' => $childSlug])); ?>"><?php echo e($child->name); ?><?php if($child->children->isNotEmpty()): ?> (<?php echo e($child->children->count()); ?>)<?php endif; ?></option>
                    <?php endif; ?>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>
            <?php elseif($subcategoryDisplay === 'mega_menu'): ?>
            
            <div class="grid <?php echo e($megaMenuGridClass); ?> gap-2 border border-gray-100 rounded-xl bg-primary/5 p-4">
                <?php $__currentLoopData = $subcategoryChildren; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $child): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php $childSlug = $child->getSlugForStore($store?->id); ?>
                <?php if($childSlug): ?>
                <a href="<?php echo e(route('storefront.url', ['path' => $childSlug])); ?>" class="rounded-lg border border-gray-100 bg-white px-3 py-2.5 text-sm font-medium text-light-primary-text shadow-sm hover:border-primary/30 hover:bg-primary/5 transition-all">
                    <?php echo e($child->name); ?><?php if($child->children->isNotEmpty()): ?> <span class="text-gray-500">(<?php echo e($child->children->count()); ?>)</span><?php endif; ?>
                </a>
                <?php endif; ?>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
            <?php elseif($subcategoryDisplay === 'list'): ?>
            
            <div class="flex flex-col gap-4">
                <?php $__currentLoopData = $subcategoryChildren; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $child): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php $childSlug = $child->getSlugForStore($store?->id); ?>
                <?php if($childSlug): ?>
                <a href="<?php echo e(route('storefront.url', ['path' => $childSlug])); ?>" class="block w-full border border-gray-100 rounded-xl p-4 shadow-sm hover:border-primary/20 hover:bg-primary/5 hover:shadow-md transition-all">
                    <span class="font-medium text-light-primary-text"><?php echo e($child->name); ?></span>
                    <?php if($child->children->isNotEmpty()): ?>
                    <span class="text-sm text-gray-500">(<?php echo e($child->children->count()); ?>)</span>
                    <?php endif; ?>
                </a>
                <?php endif; ?>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
            <?php else: ?>
            
            <style>
                .category-subcategory-grid {
                    display: grid;
                    gap: 0.75rem;
                    align-items: start;
                    grid-template-columns: repeat(auto-fill, minmax(min(100%, 220px), 1fr));
                }
                @media (min-width: 768px) {
                    .category-subcategory-grid {
                        gap: 1rem;
                        grid-template-columns: repeat(auto-fill, minmax(min(100%, 248px), 1fr));
                    }
                }
                @media (min-width: 1280px) {
                    .category-subcategory-grid {
                        grid-template-columns: repeat(auto-fill, minmax(min(100%, 260px), 1fr));
                    }
                }
                .category-subcategory-card {
                    box-shadow: 0px 2px 6px rgb(0 0 0 / 0.12);
                    transition: box-shadow 0.2s ease;
                }
                .category-subcategory-card:hover {
                    box-shadow: 0px 6px 18px rgb(0 0 0 / 0.18);
                }
            </style>
            <?php
                $normalizeSubcategoryLabel = function ($s) {
                    $s = trim((string) $s);
                    return preg_replace('/\s+/', ' ', $s);
                };
            ?>
            <div class="rounded-xl p-4 md:p-5 bg-white category-subcategory-grid">
                    <?php $__currentLoopData = $subcategoryChildren; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $child): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php
                        $childSlug = $child->getSlugForStore($store?->id);
                        $childFirstMedia = $child->getFirstMedia('image');
                        $childImageUrl = $childFirstMedia
                            ? url($childFirstMedia->hasGeneratedConversion('thumb') ? $childFirstMedia->getUrl('thumb') : $childFirstMedia->getUrl())
                            : null;
                        $sourceMediaId = $childFirstMedia?->getCustomProperty('source_media_id');
                        $sourceMedia = $sourceMediaId ? \Spatie\MediaLibrary\MediaCollections\Models\Media::find($sourceMediaId) : null;
                        $childImageAlt = $sourceMedia?->getCustomProperty('alt') ?: $childFirstMedia?->getCustomProperty('alt') ?: $normalizeSubcategoryLabel($child->name);
                        $childImageTitle = $sourceMedia?->getCustomProperty('title') ?: $childFirstMedia?->getCustomProperty('title') ?: $normalizeSubcategoryLabel($child->name);
                    ?>
                    <?php if($childSlug): ?>
                    <?php $subcatDisplayName = $normalizeSubcategoryLabel($child->name); ?>
                    <a href="<?php echo e(route('storefront.url', ['path' => $childSlug])); ?>" class="category-subcategory-card group flex items-center gap-3 rounded-xl w-full min-h-[90px]" style="background: #f4f6f8; border: 1px solid #ffffff; padding: 10px 15px !important;" title="<?php echo e($subcatDisplayName); ?>">
                        <div class="flex-shrink-0 w-14 h-14 md:w-16 md:h-16 rounded-lg overflow-hidden bg-gray-50 flex items-center justify-center" style="border: 1px solid #e8eaed;">
                            <?php if($childImageUrl): ?>
                            <img src="<?php echo e($childImageUrl); ?>" alt="<?php echo e($childImageAlt); ?>" title="<?php echo e($childImageTitle); ?>" class="w-full h-full object-contain group-hover:scale-105 transition-transform duration-300" loading="lazy">
                            <?php else: ?>
                            <div class="flex flex-col items-center justify-center text-gray-400" aria-hidden="true">
                                <svg class="w-8 h-8 md:w-10 md:h-10" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 19V5c0-1.1-.9-2-2-2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2zM8.5 13.5l2.5 3.01L14.5 12l4.5 6H5l3.5-4.5z"/></svg>
                            </div>
                            <?php endif; ?>
                        </div>
                        <div class="flex-1 min-w-0 text-left">
                            <span class="block text-sm md:text-base font-normal text-light-primary-text break-words [overflow-wrap:anywhere] hyphens-auto leading-snug"><?php echo e($subcatDisplayName); ?></span>
                        </div>
                    </a>
                    <?php endif; ?>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            <?php endif; ?>
        </section>
        <?php endif; ?>

        <div class="grid grid-cols-12 gap-x-6 gap-y-6">
            
            <?php if($showSidebar): ?>
            <div class="xl:col-span-3 lg:col-span-4 col-span-12 row-start-2 lg:row-start-auto">
                <div class="sidebar sticky top-20">
                    <div class="category-filter-aside">
                        <div class="px-6 py-4 category-filter-aside__head sidebar-title wow animate__animated animate__fadeInUp" data-wow-delay=".2s">
                            <div class="flex items-center justify-between">
                                <div class="text-light-primary-text text-base font-semibold" role="presentation"><?php echo e(__('catalog::catalog.filters')); ?></div>
                                <?php
                                    $queryKeys = collect(request()->query())->keys();
                                    $hasFilters = $queryKeys->contains('price_min') || $queryKeys->contains('price_max')
                                        || $queryKeys->contains('category_ids')
                                        || ($queryKeys->filter(fn($k) => str_starts_with($k, 'filter_'))->isNotEmpty());
                                ?>
                                <?php if($hasFilters): ?>
                                <a href="<?php echo e(request()->url()); ?>" class="text-primary text-base leading-[26px] font-semibold hover:underline"><?php echo e(__('catalog::catalog.clear_filters')); ?></a>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php echo $__env->make('theme::partials.category-sidebar', [
                            'category' => $category,
                            'filterableAttributes' => $filterableAttributes ?? collect(),
                            'brandFilters' => $brandFilters ?? collect(),
                            'filterShowCounts' => $filterShowCounts ?? true,
                            'priceMin' => $priceMin ?? 0,
                            'priceMax' => $priceMax ?? 100,
                            'priceMinSelected' => $priceMinSelected ?? ($priceMin ?? 0),
                            'priceMaxSelected' => $priceMaxSelected ?? ($priceMax ?? 100),
                        ], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            
            <div class="<?php echo e($mainColClass); ?> <?php echo e($isPillar ? 'max-w-5xl mx-auto' : ''); ?>">
                
                <header class="mb-8">
                    <?php if(!$usePageTitleBlock): ?>
                    <h1 class="text-light-primary-text text-3xl md:text-4xl font-bold mb-2"<?php if($categoryEditor ?? null): ?> data-sf-edit="<?php echo e($sfH1Field); ?>" data-sf-type="text" data-sf-value="<?php echo e(e($sfH1Value)); ?>"<?php endif; ?>><?php echo e($sfH1Value); ?></h1>
                    <?php endif; ?>
                    <?php if(!empty($featuredSnippetParagraph) || ($categoryEditor ?? null)): ?>
                    <p class="text-light-secondary-text text-base leading-relaxed mt-2"<?php if($categoryEditor ?? null): ?> data-sf-edit="featured_snippet_paragraph" data-sf-type="text" data-sf-value="<?php echo e(e($featuredSnippetParagraph ?? '')); ?>"<?php endif; ?>><?php echo e($featuredSnippetParagraph ?? ''); ?></p>
                    <?php endif; ?>
                </header>

                

                
                <?php if(!$isPillar && !$isLanding): ?>
                <div class="relative" id="category-products-container">
                    <div id="category-ajax-preloader" class="category-ajax-preloader hidden flex flex-col items-center justify-center" aria-hidden="true" aria-live="polite" style="position:absolute;inset:0;z-index:50;background:rgba(255,255,255,0.9);border-radius:1rem;display:none;">
                        <div class="category-ajax-preloader__spinner">
                            <span></span><span></span><span></span>
                        </div>
                        <p class="category-ajax-preloader__text"><?php echo e(__('catalog::catalog.loading') ?: 'Učitavanje...'); ?></p>
                    </div>
                    <div id="category-products-inner">
                        <?php echo $__env->make('theme::partials.category-products-section', [
                            'products' => $products,
                            'displayMode' => $displayMode ?? 'products_and_page',
                            'sortBy' => $sortBy ?? 'newest',
                            'viewMode' => $viewMode ?? 'grid',
                            'productColumns' => $productColumns ?? 4,
                            'store' => $store,
                            'category' => $category ?? null,
                            'productSeoSummaries' => $productSeoSummaries ?? [],
                            'canEditProducts' => $canEditProducts ?? false,
                        ], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                    </div>
                </div>
                <?php endif; ?>

                
                <?php if(!empty(trim(strip_tags($descriptionBelow ?? '')))): ?>
                <div class="category-content-prose-wrap mt-4">
                    <div class="prose prose-lg prose-gray max-w-none text-light-secondary-text category-description-prose js-seo-content-zone"<?php if($categoryEditor ?? null): ?> data-seo-field="description_below"<?php endif; ?>><?php echo $descriptionBelow; ?></div>
                </div>
                <?php endif; ?>

                
                <?php $categoryFaqItems = $contentCategory->getFaqItems($store?->id); ?>
                <?php if($categoryFaqItems && count($categoryFaqItems) > 0): ?>
                <section class="mt-12 pt-10 border-t pb-[70px]" aria-labelledby="category-faq-heading" style="border-color: #e8eaed !important;">
                    <h2 id="category-faq-heading" class="text-light-primary-text text-3xl md:text-4xl font-bold mb-8"><?php echo e(__('catalog::catalog.faq_category_heading')); ?></h2>
                    <div class="accordion" id="category-faq-accordion">
                        <?php $__currentLoopData = $categoryFaqItems; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $faqItem): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php
                            $faqQ = trim($faqItem['question'] ?? '');
                            $faqA = trim($faqItem['answer'] ?? '');
                        ?>
                        <?php if($faqQ !== '' || $faqA !== ''): ?>
                        <div class="accordion-item wow animate__animated animate__fadeInUp" data-wow-delay=".<?php echo e(min($index + 2, 9)); ?>s">
                            <div class="accordion-header cursor-pointer <?php echo e($index === 0 ? 'active' : ''); ?>">
                                <h3 id="category-faq-q-<?php echo e($index); ?>" class="text-base leading-6 font-semibold font-dm-sans text-light-primary-text m-0 flex-1 min-w-0 pr-2"><?php echo e($faqQ); ?></h3>
                                <i class="hgi hgi-stroke hgi-minus-sign" aria-hidden="true"></i>
                                <i class="hgi hgi-stroke hgi-plus-sign" aria-hidden="true"></i>
                            </div>
                            <div class="accordion-body">
                                <div class="category-content-prose-wrap">
                                    <div class="prose prose-lg prose-gray max-w-none text-light-secondary-text"><?php echo $faqA; ?></div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                </section>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<!-- ========== Filter with 4-column Section End ========== -->

<?php $__env->startPush('styles'); ?>
<style>
/* Ispod sivog H1/breadcrumb bloka: isti razmak za filter kolonu i glavni sadržaj */
.category-layout-after-page-title {
    padding-top: 50px;
}
/* Filter aside: kao kartica proizvoda – svetla ivica i pozadina, bez „crnog“ obruba */
.category-filter-aside {
    border: 1px solid #e8eaed;
    border-radius: 1rem;
    background-color: #fff;
    box-shadow: 0px 2px 6px rgb(0 0 0 / 0.12);
    overflow: hidden;
}
.category-filter-aside__head {
    background-color: #f4f6f8;
    border-bottom: 1px solid #e8eaed;
}
/* Pasusi u opisu: umeren razmak, bez „zalepljenog“ bloka i bez prevelikih rupa kao kod margin-a na svaku rečenicu */
.category-description-prose.prose :where(p):not(:where([class~="not-prose"], [class~="not-prose"] *)) {
    margin-top: 0.65em;
    margin-bottom: 0.65em;
    line-height: 1.65;
}
.category-description-prose.prose :where(p:first-child):not(:where([class~="not-prose"], [class~="not-prose"] *)) {
    margin-top: 0;
}
.category-description-prose.prose :where(p:last-child):not(:where([class~="not-prose"], [class~="not-prose"] *)) {
    margin-bottom: 0;
}
/* Linkovi u opisu kategorije (text above / text below) – boja teme */
.category-description-prose a {
    color: var(--color-primary, #088178);
    text-decoration: underline;
    text-underline-offset: 0.2em;
    transition: color 0.2s ease;
}
.category-description-prose a:hover {
    color: var(--color-primary-dark, #056d6e);
}
/* Featured / shortcode kartice unutar prose: ne koristiti stil linkova i lista iz opisa */
.category-description-prose .not-prose .category-product-card a {
    text-decoration: none;
    color: inherit;
}
.category-description-prose .not-prose .category-product-card .product-content a.text-light-primary-text,
.category-description-prose .not-prose .category-product-card .product-image a {
    color: var(--color-light-primary-text, #1a1a1a);
}
.category-description-prose .not-prose .category-product-card a.text-light-primary-text:hover {
    color: var(--color-primary, #088178);
}
.category-description-prose .not-prose .category-product-card .btn-section a,
.category-description-prose .not-prose .category-product-card .btn-primary {
    color: inherit;
}
.category-description-prose .not-prose .category-product-card .btn-primary,
.category-description-prose .not-prose .category-product-card .btn-primary span {
    color: #fff;
}
.category-description-prose .not-prose .category-product-card ul {
    list-style: none;
    padding-left: 0;
    margin: 0;
}
.category-description-prose .not-prose .category-product-card ul li {
    position: static;
    padding-left: 0;
    margin-bottom: 0;
    line-height: inherit;
}
.category-description-prose .not-prose .category-product-card ul li::before {
    content: none !important;
    display: none !important;
}
/* Landing CTA (shortcode): moderan blok, bez prose link stila */
.category-description-prose .not-prose .category-landing-cta-block a,
.category-landing-cta-block a {
    text-decoration: none !important;
}
.category-description-prose .not-prose .category-landing-cta-block a.category-landing-cta-btn,
.category-landing-cta-block a.category-landing-cta-btn {
    color: #fff !important;
}
.category-description-prose .not-prose .category-landing-cta-block a.category-landing-cta-btn:hover,
.category-description-prose .not-prose .category-landing-cta-block a.category-landing-cta-btn:focus,
.category-landing-cta-block a.category-landing-cta-btn:hover,
.category-landing-cta-block a.category-landing-cta-btn:focus {
    color: #fff !important;
    text-decoration: none !important;
}
/* H2 i H3 u sadržaju kategorije – izražene veličine, ne običan bold tekst */
.category-description-prose h2,
.prose.category-description-prose h2 {
    font-size: 1.75rem;
    line-height: 1.3;
    font-weight: 700;
    margin-top: 1.5em;
    margin-bottom: 0.75em;
    color: var(--color-light-secondary-text);
}
@media (min-width: 768px) {
    .category-description-prose h2,
    .prose.category-description-prose h2 {
        font-size: 2rem;
    }
}
.category-description-prose h3,
.prose.category-description-prose h3 {
    font-size: 1.375rem;
    line-height: 1.35;
    font-weight: 700;
    margin-top: 1.25em;
    margin-bottom: 0.5em;
}
@media (min-width: 768px) {
    .category-description-prose h3,
    .prose.category-description-prose h3 {
        font-size: 1.5rem;
    }
}
/* FAQ odgovori – naslovi unutar prose */
.prose.prose-gray.prose-lg h2 { font-size: 1.75rem; font-weight: 700; }
.prose.prose-gray.prose-lg h3 { font-size: 1.375rem; font-weight: 700; }
@media (min-width: 768px) {
    .prose.prose-gray.prose-lg h2 { font-size: 2rem; }
    .prose.prose-gray.prose-lg h3 { font-size: 1.5rem; }
}

/* Liste ul/ol u sadržaju kategorije – vidljive i moderne */
.category-description-prose ul,
.prose.category-description-prose ul,
.category-content-prose-wrap .prose ul {
    list-style: none;
    padding-left: 0;
    margin: 1em 0 1.25em 0;
}
.category-description-prose ul li,
.prose.category-description-prose ul li,
.category-content-prose-wrap .prose ul li {
    position: relative;
    padding-left: 1.5em;
    margin-bottom: 0.5em;
    line-height: 1.6;
}
.category-description-prose ul li::before,
.prose.category-description-prose ul li::before,
.category-content-prose-wrap .prose ul li::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0.55em;
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: var(--color-primary, #088178);
}
.category-description-prose ul ul,
.prose.category-description-prose ul ul,
.category-content-prose-wrap .prose ul ul {
    margin: 0.5em 0 0.5em 0.5em;
}
.category-description-prose ul ul li::before,
.prose.category-description-prose ul ul li::before,
.category-content-prose-wrap .prose ul ul li::before {
    width: 5px;
    height: 5px;
    top: 0.6em;
    opacity: 0.75;
}

.category-description-prose ol,
.prose.category-description-prose ol,
.category-content-prose-wrap .prose ol {
    list-style: none;
    counter-reset: list-counter;
    padding-left: 0;
    margin: 1em 0 1.25em 0;
}
.category-description-prose ol li,
.prose.category-description-prose ol li,
.category-content-prose-wrap .prose ol li {
    position: relative;
    padding-left: 2.25em;
    margin-bottom: 0.5em;
    line-height: 1.6;
    counter-increment: list-counter;
}
.category-description-prose ol li::before,
.prose.category-description-prose ol li::before,
.category-content-prose-wrap .prose ol li::before {
    content: counter(list-counter);
    position: absolute;
    left: 0;
    top: 0;
    min-width: 1.6em;
    height: 1.6em;
    padding: 0 0.35em;
    font-size: 0.875em;
    font-weight: 600;
    line-height: 1.6;
    text-align: center;
    color: #fff;
    background: var(--color-primary, #088178);
    border-radius: 8px;
}
.category-description-prose ol ol,
.prose.category-description-prose ol ol,
.category-content-prose-wrap .prose ol ol {
    margin: 0.5em 0 0.5em 0.5em;
    counter-reset: sub-counter;
}
.category-description-prose ol ol li,
.prose.category-description-prose ol ol li,
.category-content-prose-wrap .prose ol ol li {
    counter-increment: sub-counter;
    padding-left: 2.5em;
}
.category-description-prose ol ol li::before,
.prose.category-description-prose ol ol li::before,
.category-content-prose-wrap .prose ol ol li::before {
    content: counter(sub-counter);
    min-width: 1.35em;
    height: 1.35em;
    font-size: 0.8em;
    line-height: 1.35;
    background: rgba(8, 129, 120, 0.85);
}

/* Tabele u sadržaju kategorije – moderna i responsive */
.category-content-prose-wrap {
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}
.category-description-prose table,
.prose.category-description-prose table,
.category-content-prose-wrap .prose table {
    width: 100%;
    min-width: 280px;
    border-collapse: separate;
    border-spacing: 0;
    font-size: 0.9375rem;
    line-height: 1.5;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 1px 3px rgb(0 0 0 / 0.08);
    margin-bottom: 20px;
}
.category-description-prose thead,
.prose.category-description-prose thead,
.category-content-prose-wrap .prose thead {
    background: #f4f6f8;
}
.category-description-prose th,
.prose.category-description-prose th,
.category-content-prose-wrap .prose th {
    padding: 12px 16px;
    text-align: left;
    font-weight: 600;
    color: var(--color-light-primary-text, #1a1a1a);
    border-bottom: 2px solid #e8eaed;
    white-space: nowrap;
}
.category-description-prose td,
.prose.category-description-prose td,
.category-content-prose-wrap .prose td {
    padding: 12px 16px;
    border-bottom: 1px solid #e8eaed;
}
.category-description-prose tbody tr:last-child td,
.prose.category-description-prose tbody tr:last-child td,
.category-content-prose-wrap .prose tbody tr:last-child td {
    border-bottom: none;
}
.category-description-prose tbody tr:hover,
.prose.category-description-prose tbody tr:hover,
.category-content-prose-wrap .prose tbody tr:hover {
    background: rgba(244, 246, 248, 0.7);
}
@media (max-width: 767px) {
    .category-description-prose th,
    .category-description-prose td,
    .prose.category-description-prose th,
    .prose.category-description-prose td,
    .category-content-prose-wrap .prose th,
    .category-content-prose-wrap .prose td {
        padding: 10px 12px;
        font-size: 0.875rem;
    }
    .category-description-prose th,
    .prose.category-description-prose th,
    .category-content-prose-wrap .prose th {
        white-space: normal;
    }
}
</style>
<?php $__env->stopPush(); ?>

<?php if($categoryEditor ?? null): ?>
<?php echo $__env->make('catalog::storefront.category-editor.bootstrap', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<?php endif; ?>
<?php if($canEditProducts ?? false): ?>
<?php echo $__env->make('catalog::storefront.product-editor.bootstrap-list', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('theme::layouts.app', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH D:\Radni\B2C-main\themes\storefront\storefront-galena-medic\views/category.blade.php ENDPATH**/ ?>