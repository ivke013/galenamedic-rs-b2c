<?php

require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$key = (string) config('catalog.openai.api_key');
$model = (string) config('catalog.image_seo.ai.vision_model', config('catalog.openai.model'));
$product = Modules\Catalog\App\Models\Product::find(8861);
$media = $product?->getGalleryImages()->first();
$imageUrl = $media ? url($media->getUrl()) : url('/storage/test.jpg');
echo "vision_model={$model}\n";
echo "image_url={$imageUrl}\n";

$r = Illuminate\Support\Facades\Http::withToken($key)->timeout(60)->post('https://api.openai.com/v1/chat/completions', [
    'model' => $model,
    'messages' => [
        ['role' => 'user', 'content' => [
            ['type' => 'text', 'text' => 'Describe in JSON alt and title'],
            ['type' => 'image_url', 'image_url' => ['url' => $imageUrl, 'detail' => 'high']],
        ]],
    ],
    'max_completion_tokens' => 100,
]);

echo 'status='.$r->status()."\n";
echo substr($r->body(), 0, 1200)."\n";
