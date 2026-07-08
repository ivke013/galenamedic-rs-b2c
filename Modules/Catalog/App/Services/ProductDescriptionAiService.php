<?php

namespace Modules\Catalog\App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Modules\Catalog\App\Models\Product;
use RuntimeException;

class ProductDescriptionAiService
{
    public function resolveSystemPrompt(?string $override = null): string
    {
        if ($override !== null && trim($override) !== '') {
            return trim($override);
        }

        $fromEnv = config('catalog.openai.system_prompt');
        if (is_string($fromEnv) && trim($fromEnv) !== '') {
            return trim($fromEnv);
        }

        return trim((string) config('catalog.openai.default_system_prompt', ''));
    }

    /**
     * @return array{short_description: string, description: string, meta_title: string, meta_description: string}
     */
    public function generate(Product $product, string $locale = 'sr', ?string $systemPromptOverride = null): array
    {
        $apiKey = (string) config('catalog.openai.api_key', '');
        if ($apiKey === '') {
            throw new RuntimeException(__('catalog::catalog.ai_not_configured'));
        }

        $system = $this->resolveSystemPrompt($systemPromptOverride);
        if ($system === '') {
            throw new RuntimeException(__('catalog::catalog.ai_prompt_empty'));
        }

        $model = (string) config('catalog.openai.model', 'gpt-5.5');
        $timeout = (int) config('catalog.openai.timeout', 120);
        $maxTokens = (int) config('catalog.openai.max_tokens', 16000);

        $product->loadMissing(['categories', 'brand']);

        $productName = $product->getName();
        $categories = $product->categories->pluck('name')->filter()->implode(', ');
        $brand = $product->brand?->getName() ?? '';
        $existingShort = strip_tags((string) ($product->getShortDescription() ?? ''));
        $existingDesc = strip_tags((string) ($product->getDescription() ?? ''));

        $store = function_exists('currentStore') ? currentStore() : null;
        $currency = (string) ($store?->currency ?? 'RSD');
        $variantsContext = $this->buildVariantsContextForAi($product, $currency);

        $language = $locale === 'sr' ? 'srpski' : 'engleski';

        $user = "Jezik odgovora: {$language}\n"
            ."Naziv proizvoda: {$productName}\n"
            .($brand !== '' ? "Brend: {$brand}\n" : '')
            .($categories !== '' ? "Kategorije: {$categories}\n" : '')
            ."Postojeći kratak opis:\n".($existingShort !== '' ? $existingShort : '(prazno)')."\n"
            ."Postojeći pun opis:\n".($existingDesc !== '' ? $existingDesc : '(prazno)')."\n"
            .$variantsContext
            ."\nPreuzmi postojeći sadržaj i generiši novi SEO optimizovan tekst prema pravilima iz sistemske poruke.\n"
            ."meta_title: 50–60 karaktera, struktura KW – benefit – CTA.\n"
            ."meta_description: 140–160 karaktera, struktura hook/KW – benefit – CTA.";

        $payload = [
            'model' => $model,
            'response_format' => ['type' => 'json_object'],
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $user],
            ],
        ];

        if ($this->usesMaxCompletionTokens($model)) {
            $payload['max_completion_tokens'] = $maxTokens;
        } else {
            $payload['max_tokens'] = $maxTokens;
            $payload['temperature'] = 0.4;
        }

        $response = Http::withToken($apiKey)
            ->timeout($timeout)
            ->post('https://api.openai.com/v1/chat/completions', $payload);

        if (! $response->successful()) {
            $apiMessage = $response->json('error.message');
            Log::warning('OpenAI product description failed', [
                'product_id' => $product->id,
                'model' => $model,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            throw new RuntimeException(
                is_string($apiMessage) && $apiMessage !== ''
                    ? __('catalog::catalog.ai_generation_failed').' '.$apiMessage
                    : __('catalog::catalog.ai_generation_failed')
            );
        }

        $content = $response->json('choices.0.message.content');
        if (! is_string($content) || $content === '') {
            throw new RuntimeException(__('catalog::catalog.ai_generation_failed'));
        }

        /** @var array<string, mixed>|null $parsed */
        $parsed = json_decode($content, true);
        if (! is_array($parsed)) {
            throw new RuntimeException(__('catalog::catalog.ai_generation_failed'));
        }

        return [
            'short_description' => $this->trimPlain((string) ($parsed['short_description'] ?? ''), 500),
            'description' => $this->sanitizeDescriptionHtml((string) ($parsed['description'] ?? '')),
            'meta_title' => $this->trimMetaTitle((string) ($parsed['meta_title'] ?? '')),
            'meta_description' => $this->trimMetaDescription((string) ($parsed['meta_description'] ?? '')),
        ];
    }

    private function buildVariantsContextForAi(Product $product, string $currency): string
    {
        if (! $product->isConfigurable()) {
            return '';
        }

        $product->loadMissing([
            'configurableAttributes',
            'productVariants' => static fn ($q) => $q->where('enabled', true)->orderBy('position'),
            'productVariants.attributes',
        ]);

        $attributeNames = $product->configurableAttributes->pluck('name')->filter()->values();
        $variants = $product->productVariants;

        if ($variants->isEmpty()) {
            return '';
        }

        $lines = [
            '',
            '=== VARIJANTE (koristi SAMO ove podatke; ne izmišljaj varijante, cene ili stanje) ===',
            'Tip proizvoda: konfigurabilan',
        ];

        if ($attributeNames->isNotEmpty()) {
            $lines[] = 'Atributi za izbor: '.$attributeNames->implode(', ');
        }

        foreach ($variants as $index => $variant) {
            $attributeParts = [];
            foreach ($variant->attributes as $attribute) {
                $value = trim((string) ($attribute->pivot->value ?? ''));
                if ($value !== '') {
                    $attributeParts[] = $attribute->name.': '.$value;
                }
            }

            $label = $attributeParts !== []
                ? implode(' | ', $attributeParts)
                : 'Varijanta '.($index + 1);

            $parts = [($index + 1).'. '.$label];

            $sku = trim((string) ($variant->sku ?? ''));
            if ($sku !== '') {
                $parts[] = 'SKU: '.$sku;
            }

            $parts[] = 'Cena: '.number_format($variant->getDisplayPrice(), 2, '.', '').' '.$currency;
            $parts[] = 'Stanje: '.$this->formatStockStatusLabel((string) ($variant->stock_status ?? 'in_stock'));

            $variantShort = trim(strip_tags((string) ($variant->short_description ?? '')));
            if ($variantShort !== '') {
                $parts[] = 'Napomena: '.$variantShort;
            }

            $lines[] = implode(' | ', $parts);
        }

        $lines[] = '';

        return implode("\n", $lines);
    }

    private function formatStockStatusLabel(string $status): string
    {
        return match ($status) {
            'in_stock' => 'na stanju',
            'out_of_stock' => 'nema na stanju',
            'on_backorder' => 'na porudžbini',
            default => $status,
        };
    }

    private function usesMaxCompletionTokens(string $model): bool
    {
        return str_starts_with($model, 'gpt-5')
            || str_starts_with($model, 'o1')
            || str_starts_with($model, 'o3')
            || str_starts_with($model, 'o4');
    }

    private function trimPlain(string $value, int $max): string
    {
        $value = trim(strip_tags($value));

        return mb_strlen($value) > $max ? mb_substr($value, 0, $max) : $value;
    }

    private function trimMetaTitle(string $value): string
    {
        $value = trim(strip_tags($value));
        if ($value === '') {
            return '';
        }

        return mb_strlen($value) > 60 ? mb_substr($value, 0, 60) : $value;
    }

    private function trimMetaDescription(string $value): string
    {
        $value = trim(strip_tags($value));
        if ($value === '') {
            return '';
        }

        if (mb_strlen($value) > 160) {
            $value = mb_substr($value, 0, 160);
            $value = preg_replace('/\s+\S*$/u', '', $value) ?? $value;
        }

        return $value;
    }

    private function sanitizeDescriptionHtml(string $html): string
    {
        $html = trim($html);
        if ($html === '') {
            return '';
        }

        $allowed = '<h2><h3><h4><p><ul><ol><li><strong><em><b><i><br><section><aside><table><thead><tbody><tr><th><td>';
        $clean = strip_tags($html, $allowed);
        $clean = trim($clean);

        return ProductDescriptionHtmlUrlService::normalizeForStorage($clean) ?? '';
    }
}
