<?php
    $schemaBaseUrl = rtrim(
        ($store?->domain ?? null)
            ? ((request()->secure() ? 'https://' : 'http://') . $store->domain)
            : config('app.url'),
        '/'
    );
    $schemaUrl = function ($url) use ($schemaBaseUrl) {
        if (blank($url)) {
            return $schemaBaseUrl . '/';
        }
        if (str_starts_with((string) $url, 'http://') || str_starts_with((string) $url, 'https://')) {
            $path = parse_url($url, PHP_URL_PATH) ?: '/';
            $query = parse_url($url, PHP_URL_QUERY);

            return $schemaBaseUrl . $path . ($query ? '?' . $query : '');
        }
        $path = str_starts_with((string) $url, '/') ? $url : '/' . $url;

        return $schemaBaseUrl . $path;
    };

    $schemaProductPageUrl = $schemaProductPageUrl ?? $schemaUrl(url()->current());
    $schemaInLanguage = match (app()->getLocale()) {
        'sr' => 'sr-RS',
        'en' => 'en-US',
        default => str_replace('_', '-', app()->getLocale()),
    };

    $schemaAvailabilityUrl = match ($product->stock_status ?? 'in_stock') {
        'out_of_stock' => 'https://schema.org/OutOfStock',
        'backorder' => 'https://schema.org/PreOrder',
        default => ($product->enabled ?? true)
            ? 'https://schema.org/InStock'
            : 'https://schema.org/OutOfStock',
    };

    $schemaImages = collect($schemaImageUrls ?? [])
        ->map(fn ($u) => $schemaUrl($u))
        ->filter()
        ->unique()
        ->values()
        ->all();

    $schemaDescription = strip_tags(
        (string) ($product->getMetaDescription() ?: $product->getShortDescription() ?: $product->getDescription() ?: '')
    );
    $schemaDescription = preg_replace('/\s+/u', ' ', trim($schemaDescription));

    $schemaProductName = trim((string) ($product->getName() ?? ''));
    $schemaProductName = preg_replace('/\s+/u', ' ', $schemaProductName);

    $schemaCurrency = (string) ($currency ?? $store?->currency ?? 'RSD');
    $schemaPrice = round((float) ($displayPrice ?? 0), 2);

    $schemaOffer = [
        '@type' => 'Offer',
        'url' => $schemaProductPageUrl,
        'priceCurrency' => $schemaCurrency,
        'price' => $schemaPrice,
        'availability' => $schemaAvailabilityUrl,
        'itemCondition' => 'https://schema.org/NewCondition',
        'priceValidUntil' => now()->addYear()->format('Y-m-d'),
        'seller' => [
            '@type' => 'Organization',
            'name' => (string) ($store?->name ?? config('app.name')),
            'url' => $schemaBaseUrl,
        ],
    ];

    if ($variants->isNotEmpty()) {
        $variantPrices = $variants->map(function ($variant) {
            $price = method_exists($variant, 'getDisplayPrice')
                ? $variant->getDisplayPrice()
                : (($variant->special_price && $variant->special_price < $variant->price)
                    ? $variant->special_price
                    : $variant->price);

            return is_numeric($price) ? round((float) $price, 2) : null;
        })->filter(fn ($p) => $p !== null && $p > 0)->values();

        if ($variantPrices->count() > 1) {
            $schemaOffer = [
                '@type' => 'AggregateOffer',
                'url' => $schemaProductPageUrl,
                'priceCurrency' => $schemaCurrency,
                'lowPrice' => $variantPrices->min(),
                'highPrice' => $variantPrices->max(),
                'offerCount' => $variantPrices->count(),
                'availability' => $schemaAvailabilityUrl,
                'itemCondition' => 'https://schema.org/NewCondition',
                'priceValidUntil' => now()->addYear()->format('Y-m-d'),
                'seller' => $schemaOffer['seller'],
            ];
        } elseif ($variantPrices->count() === 1) {
            $schemaOffer['price'] = $variantPrices->first();
        }
    }

    $productSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $schemaProductName,
        'url' => $schemaProductPageUrl,
        'inLanguage' => $schemaInLanguage,
        'offers' => $schemaOffer,
    ];

    if ($schemaDescription !== '') {
        $productSchema['description'] = $schemaDescription;
    }

    if (filled(trim((string) ($product->sku ?? '')))) {
        $productSchema['sku'] = trim((string) $product->sku);
    }

    if (filled(trim((string) ($product->manufacturer_code ?? '')))) {
        $productSchema['mpn'] = trim((string) $product->manufacturer_code);
    }

    if (! empty($schemaImages)) {
        $productSchema['image'] = count($schemaImages) === 1 ? $schemaImages[0] : $schemaImages;
    }

    if ($product->brand) {
        $brandName = trim((string) ($product->brand->getName() ?? $product->brand->name ?? ''));
        if ($brandName !== '') {
            $productSchema['brand'] = [
                '@type' => 'Brand',
                'name' => $brandName,
            ];
        }
    }

    if (! $product->isVirtual() && ($product->weight ?? null) !== null && (float) $product->weight > 0) {
        $productSchema['weight'] = [
            '@type' => 'QuantitativeValue',
            'value' => (float) $product->weight,
            'unitCode' => $product->unitOfMeasure?->symbol ?? 'KGM',
        ];
    }

    if (! empty($productReviewAggregate) && ($productReviewAggregate->reviews_count ?? 0) > 0) {
        $productSchema['aggregateRating'] = [
            '@type' => 'AggregateRating',
            'ratingValue' => round((float) $productReviewAggregate->avg_rating, 1),
            'reviewCount' => (int) $productReviewAggregate->reviews_count,
            'bestRating' => 5,
            'worstRating' => 1,
        ];
    }

    if (! empty($productReviewSchema) && count($productReviewSchema) > 0) {
        $productSchema['review'] = collect($productReviewSchema)->map(function ($item) {
            $review = [
                '@type' => 'Review',
                'author' => [
                    '@type' => 'Person',
                    'name' => (string) ($item['author'] ?? 'Anonymous'),
                ],
                'reviewBody' => (string) ($item['reviewBody'] ?? ''),
                'reviewRating' => [
                    '@type' => 'Rating',
                    'ratingValue' => (int) ($item['reviewRating'] ?? 0),
                    'bestRating' => 5,
                    'worstRating' => 1,
                ],
            ];
            if (filled($item['datePublished'] ?? null)) {
                $review['datePublished'] = $item['datePublished'];
            }
            if (filled($item['name'] ?? null)) {
                $review['name'] = (string) $item['name'];
            }

            return $review;
        })->values()->all();
    }

    $schemaBreadcrumbItems = [];
    foreach ($breadcrumb ?? [] as $index => $item) {
        $schemaBreadcrumbItems[] = [
            '@type' => 'ListItem',
            'position' => $index + 1,
            'name' => (string) $item['name'],
            'item' => filled($item['url'] ?? null)
                ? $schemaUrl($item['url'])
                : $schemaProductPageUrl,
        ];
    }

    $breadcrumbSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'inLanguage' => $schemaInLanguage,
        'itemListElement' => $schemaBreadcrumbItems,
    ];

    $faqSchemaEntities = collect($productQuestionSchema ?? [])->map(fn ($item) => [
        '@type' => 'Question',
        'name' => (string) ($item['question'] ?? ''),
        'acceptedAnswer' => [
            '@type' => 'Answer',
            'text' => (string) ($item['answer'] ?? ''),
        ],
    ])->filter(fn ($q) => filled($q['name']) && filled($q['acceptedAnswer']['text']))->values();

    $faqSchema = $faqSchemaEntities->isNotEmpty()
        ? [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'inLanguage' => $schemaInLanguage,
            'mainEntity' => $faqSchemaEntities->all(),
        ]
        : null;

    $schemaJsonFlags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
?>

<script type="application/ld+json"><?php echo json_encode($productSchema, $schemaJsonFlags); ?></script>
<script type="application/ld+json"><?php echo json_encode($breadcrumbSchema, $schemaJsonFlags); ?></script>
<?php if($faqSchema): ?>
<script type="application/ld+json"><?php echo json_encode($faqSchema, $schemaJsonFlags); ?></script>
<?php endif; ?>

<meta property="product:price:amount" content="<?php echo e(number_format($schemaPrice, 2, '.', '')); ?>" />
<meta property="product:price:currency" content="<?php echo e($schemaCurrency); ?>" />
<meta property="product:availability" content="<?php echo e(str_contains($schemaAvailabilityUrl, 'InStock') ? 'in stock' : (str_contains($schemaAvailabilityUrl, 'PreOrder') ? 'preorder' : 'out of stock')); ?>" />
<?php if($product->brand && filled($product->brand->getName() ?? $product->brand->name ?? '')): ?>
<meta property="product:brand" content="<?php echo e($product->brand->getName() ?? $product->brand->name); ?>" />
<?php endif; ?>
<?php /**PATH D:\Radni\B2C-main\themes/storefront/storefront-galena-medic/views/partials/product-schema.blade.php ENDPATH**/ ?>