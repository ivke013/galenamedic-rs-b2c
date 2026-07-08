<?php

require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$key = (string) config('catalog.openai.api_key');
$model = (string) config('catalog.openai.model');
echo "model={$model}\n";

$r = Illuminate\Support\Facades\Http::withToken($key)->timeout(60)->post('https://api.openai.com/v1/chat/completions', [
    'model' => $model,
    'response_format' => ['type' => 'json_object'],
    'messages' => [
        ['role' => 'user', 'content' => 'Reply JSON: {"alt":"test","title":"test"}'],
    ],
    'max_completion_tokens' => 50,
]);

echo 'status='.$r->status()."\n";
echo substr($r->body(), 0, 800)."\n";
