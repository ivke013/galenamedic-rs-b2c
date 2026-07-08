<?php

require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$product = Modules\Catalog\App\Models\Product::query()->whereHas('media')->first()
    ?? Modules\Catalog\App\Models\Product::query()->first();

if (! $product) {
    echo "no product\n";
    exit(1);
}

$media = $product->getGalleryImages()->first();
echo "product={$product->id} media=" . ($media?->id ?? 'none') . "\n";

$service = app(Modules\Catalog\App\Services\ProductImageSeoAiService::class);

try {
    if ($media) {
        $result = $service->suggest($product, 'gallery', (int) $media->id, null, null, 'sr', null);
    } else {
        $result = $service->suggest($product, 'content', null, 'description', '/storage/x.jpg', 'sr', 'test context');
    }
    echo json_encode($result, JSON_UNESCAPED_UNICODE) . "\n";
} catch (Throwable $e) {
    echo 'ERROR: ' . $e->getMessage() . "\n";
}
