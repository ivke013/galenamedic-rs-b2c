<?php

require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$productId = (int) ($argv[1] ?? 8904);
$product = Modules\Catalog\App\Models\Product::find($productId);
if (! $product) {
    echo "product not found\n";
    exit(1);
}

$service = app(Modules\Catalog\App\Services\ProductImageSeoAiService::class);
foreach ($product->getGalleryImages() as $media) {
    try {
        $result = $service->suggest($product, 'gallery', (int) $media->id, null, null, 'sr', null);
        echo 'media '.$media->id.' OK alt='.mb_substr($result['alt'], 0, 60)."\n";
    } catch (Throwable $e) {
        echo 'media '.$media->id.' FAIL: '.$e->getMessage()."\n";
    }
}
