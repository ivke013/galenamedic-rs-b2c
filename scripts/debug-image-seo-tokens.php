<?php

require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$product = Modules\Catalog\App\Models\Product::find(8861);
$service = app(Modules\Catalog\App\Services\ProductImageSeoAiService::class);
$reflection = new ReflectionClass($service);
$resolve = $reflection->getMethod('resolveImageContext');
$resolve->setAccessible(true);
$build = $reflection->getMethod('buildUserPrompt');
$build->setAccessible(true);
$call = $reflection->getMethod('callOpenAi');
$call->setAccessible(true);

$media = $product->getGalleryImages()->first();
$ctx = $resolve->invoke($service, $product, 'gallery', (int) $media->id, null, null, null);
$userText = $build->invoke($service, $product, $ctx, 'sr');
echo 'user_prompt_len=' . strlen($userText) . "\n";

$key = config('catalog.openai.api_key');
$model = config('catalog.openai.model');

foreach ([400, 800, 2000] as $max) {
    $r = Illuminate\Support\Facades\Http::withToken($key)->timeout(90)->post('https://api.openai.com/v1/chat/completions', [
        'model' => $model,
        'response_format' => ['type' => 'json_object'],
        'messages' => [
            ['role' => 'system', 'content' => 'Reply JSON only'],
            ['role' => 'user', 'content' => $userText],
        ],
        'max_completion_tokens' => $max,
    ]);
    $content = $r->json('choices.0.message.content');
    $reasoning = $r->json('usage.completion_tokens_details.reasoning_tokens');
    echo "max={$max} status={$r->status()} content_len=" . strlen((string) $content) . " reasoning={$reasoning}\n";
    if (! $content) {
        echo substr($r->body(), 0, 300) . "\n";
    }
}
