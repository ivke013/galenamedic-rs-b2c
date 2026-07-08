<?php

namespace Modules\Catalog\App\Services;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Modules\Catalog\App\Models\Product;
use RuntimeException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * AI-generated alt/title suggestions for product gallery and content images.
 */
final class ProductImageSeoAiService
{
    private const GALLERY_COLLECTION = ProductImageService::COLLECTION;

    /** @var array<string, mixed> */
    private array $config;

    /** @var array<string, mixed> */
    private array $imageSeoConfig;

    public function __construct(?array $config = null)
    {
        $this->config = $config ?? config('catalog.image_seo.ai', []);
        $this->imageSeoConfig = config('catalog.image_seo', []);
    }

    /**
     * @return array{alt: string, title: string}
     */
    public function suggest(
        Product $product,
        string $type,
        ?int $mediaId = null,
        ?string $field = null,
        ?string $src = null,
        string $locale = 'sr',
        ?string $surroundingText = null,
    ): array {
        $apiKey = (string) config('catalog.openai.api_key', '');
        if ($apiKey === '') {
            throw new RuntimeException(__('catalog::catalog.ai_not_configured'));
        }

        if (! ($this->config['enabled'] ?? true)) {
            throw new RuntimeException(__('catalog::catalog.image_seo_ai_disabled'));
        }

        $locale = $this->resolveOutputLocale($locale);

        $product->loadMissing(['categories', 'brand']);
        $context = $this->resolveImageContext($product, $type, $mediaId, $field, $src, $surroundingText);
        $system = $this->resolveSystemPrompt();
        $userText = $this->buildUserPrompt($product, $context, $locale);

        $imageUrl = is_string($context['image_url'] ?? null) ? $context['image_url'] : '';
        $useVision = (bool) ($this->config['use_vision'] ?? true)
            && $imageUrl !== ''
            && ! $this->isImageUrlUnreachableByOpenAi($imageUrl);

        $maxRetries = max(0, (int) ($this->config['max_retries_generic'] ?? 1));
        $productName = trim((string) ($product->getName() ?? ''));
        $result = ['alt' => '', 'title' => ''];

        for ($attempt = 0; $attempt <= $maxRetries; $attempt++) {
            $attemptUserText = $userText;
            if ($attempt > 0) {
                $useVision = false;
                $attemptUserText .= "\n\nPRETHODNI ODGOVOR JE BIO PREVIŠE GENERIČAN. "
                    .'Napiši konkretniji alt sa detaljima iz teksta proizvoda i onoga što se vidi na slici. '
                    .'Ne koristi samo naziv proizvoda.';
            }

            try {
                if ($useVision) {
                    $result = $this->callOpenAi($apiKey, $system, $attemptUserText, $imageUrl, true);
                } else {
                    $result = $this->callOpenAi($apiKey, $system, $attemptUserText, null, false);
                }
            } catch (\Throwable $e) {
                if ($useVision && $attempt === 0) {
                    Log::info('Image SEO AI vision fallback to text', [
                        'product_id' => $product->id,
                        'message' => $e->getMessage(),
                    ]);
                    $useVision = false;

                    continue;
                }
                throw $e;
            }

            if (! $this->isGenericAlt($result['alt'], $productName) || $attempt >= $maxRetries) {
                return $result;
            }
        }

        return $result;
    }

    /**
     * @return array{
     *     type: string,
     *     field: string|null,
     *     media_id: int|null,
     *     src: string|null,
     *     file_name: string|null,
     *     image_url: string|null,
     *     is_primary: bool,
     *     img_index: int|null,
     *     surrounding_context: string|null
     * }
     */
    private function resolveImageContext(
        Product $product,
        string $type,
        ?int $mediaId,
        ?string $field,
        ?string $src,
        ?string $surroundingText,
    ): array {
        if ($type === 'gallery') {
            $media = $product->getMedia(self::GALLERY_COLLECTION)->firstWhere('id', (int) $mediaId);
            if (! $media instanceof Media) {
                throw new RuntimeException(__('catalog::catalog.image_seo_image_not_found'));
            }

            $useFull = (bool) ($this->config['gallery_use_full_image'] ?? true);
            $url = $useFull
                ? $media->getUrl()
                : ($media->hasGeneratedConversion('thumb') ? $media->getUrl('thumb') : $media->getUrl());

            return [
                'type' => 'gallery',
                'field' => null,
                'media_id' => (int) $media->id,
                'src' => $url,
                'file_name' => (string) $media->file_name,
                'image_url' => $this->toAbsoluteUrl($url),
                'is_primary' => (bool) $media->getCustomProperty('is_primary'),
                'img_index' => null,
                'surrounding_context' => null,
            ];
        }

        if ($type !== 'content' || ! in_array($field, ['description', 'short_description'], true)) {
            throw new RuntimeException(__('catalog::catalog.image_seo_image_not_found'));
        }

        $normalizedSrc = $this->normalizeSrc((string) $src);
        $html = $field === 'short_description'
            ? (string) ($product->getShortDescription() ?? '')
            : (string) ($product->getDescription() ?? '');
        $imgIndex = $this->findContentImageIndex($html, $normalizedSrc);

        $surrounding = trim((string) $surroundingText);
        if ($surrounding === '') {
            $surrounding = $this->extractSurroundingContextFromHtml($html, $normalizedSrc);
        }

        return [
            'type' => 'content',
            'field' => $field,
            'media_id' => null,
            'src' => $normalizedSrc,
            'file_name' => $normalizedSrc !== '' ? basename($normalizedSrc) : null,
            'image_url' => $normalizedSrc !== '' ? $this->toAbsoluteUrl($normalizedSrc) : null,
            'is_primary' => false,
            'img_index' => $imgIndex,
            'surrounding_context' => $surrounding !== '' ? $surrounding : null,
        ];
    }

    private function resolveOutputLocale(string $locale): string
    {
        $configured = (string) ($this->config['output_locale'] ?? 'sr');
        if ($configured !== '') {
            return $this->normalizeLocaleCode($configured);
        }

        return $this->normalizeLocaleCode($locale);
    }

    private function normalizeLocaleCode(string $locale): string
    {
        $locale = strtolower(str_replace('_', '-', trim($locale)));
        if ($locale === '' || str_starts_with($locale, 'sr')) {
            return 'sr';
        }

        return str_starts_with($locale, 'en') ? 'en' : 'sr';
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function buildUserPrompt(Product $product, array $context, string $locale): string
    {
        $language = $locale === 'sr' ? 'srpski (latinica)' : 'engleski';
        $name = trim((string) ($product->getName() ?? ''));
        $brand = trim((string) ($product->brand?->getName() ?? ''));
        $categories = $product->categories->pluck('name')->filter()->implode(', ');
        $sku = trim((string) ($product->sku ?? ''));
        $metaTitle = trim((string) ($product->getMetaTitle() ?? ''));
        $metaDescription = trim((string) ($product->getMetaDescription() ?? ''));

        $lines = [
            "Jezik odgovora: {$language}",
            '=== PODACI O PROIZVODU ===',
            "Naziv: {$name}",
        ];

        if ($brand !== '') {
            $lines[] = "Brend: {$brand}";
        }
        if ($categories !== '') {
            $lines[] = "Kategorije (SEO kontekst): {$categories}";
        }
        if ($sku !== '') {
            $lines[] = "SKU: {$sku}";
        }
        if ($metaTitle !== '') {
            $lines[] = "Meta title stranice: {$metaTitle}";
        }
        if ($metaDescription !== '') {
            $lines[] = 'Meta description: '.$this->plainTextExcerpt($metaDescription, 200);
        }

        $shortExcerpt = $this->plainTextExcerpt((string) ($product->getShortDescription() ?? ''), 400);
        if ($shortExcerpt !== '') {
            $lines[] = 'Kratak opis proizvoda: '.$shortExcerpt;
        }

        $descExcerpt = $this->plainTextExcerpt((string) ($product->getDescription() ?? ''), (int) ($this->config['excerpt_max_chars'] ?? 1200));
        if ($descExcerpt !== '') {
            $lines[] = 'Izvod iz punog opisa (koristi terminologiju odatle): '.$descExcerpt;
        }

        $lines[] = '=== SLIKA ===';

        if ($context['type'] === 'gallery') {
            $lines[] = 'Tip: slika u galeriji proizvoda (e-commerce).';
            if ($context['is_primary']) {
                $lines[] = 'Ovo je GLAVNA slika proizvoda na stranici.';
            }
        } else {
            $lines[] = 'Tip: slika ugrađena u HTML opis ('.$context['field'].').';
            if ($context['img_index']) {
                $lines[] = 'Redni broj slike u opisu: '.$context['img_index'];
            }
            if (! empty($context['surrounding_context'])) {
                $lines[] = 'Tekst pasusa / kontekst oko ove slike u opisu: '.$context['surrounding_context'];
                $lines[] = 'Alt MORA biti usklađen sa ovim pasusom i onim što je vidljivo na slici.';
            }
        }

        if ($context['file_name']) {
            $lines[] = 'Ime fajla (pomoćni kontekst): '.$context['file_name'];
        }

        $altMax = (int) ($this->imageSeoConfig['alt_max'] ?? 125);
        $lines[] = "Maksimalna dužina alt: {$altMax} karaktera.";
        $lines[] = 'title: do 80 karaktera.';

        if ($locale === 'sr') {
            $lines[] = 'OBAVEZNO: alt i title na srpskom (latinica). Konkretno, profesionalno, SEO-prirodno.';
        }

        return implode("\n", $lines);
    }

    /**
     * @return array{alt: string, title: string}
     */
    private function callOpenAi(
        string $apiKey,
        string $system,
        string $userText,
        ?string $imageUrl,
        bool $withVision,
    ): array {
        $model = (string) ($withVision
            ? ($this->config['vision_model'] ?? config('catalog.openai.model', 'gpt-5.5'))
            : ($this->config['text_model'] ?? config('catalog.openai.model', 'gpt-5.5')));

        $timeout = (int) ($this->config['timeout'] ?? 90);
        $visionDetail = (string) ($this->config['vision_detail'] ?? 'high');
        if (! in_array($visionDetail, ['low', 'high', 'auto'], true)) {
            $visionDetail = 'high';
        }

        $userContent = $withVision && $imageUrl
            ? [
                ['type' => 'text', 'text' => $userText],
                ['type' => 'image_url', 'image_url' => ['url' => $imageUrl, 'detail' => $visionDetail]],
            ]
            : $userText;

        $maxOut = max(256, (int) ($this->config['max_completion_tokens'] ?? 2048));

        $payload = [
            'model' => $model,
            'response_format' => ['type' => 'json_object'],
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $userContent],
            ],
            'max_tokens' => min(800, $maxOut),
            'temperature' => 0.35,
        ];

        if ($this->usesMaxCompletionTokens($model)) {
            unset($payload['max_tokens'], $payload['temperature']);
            $payload['max_completion_tokens'] = $maxOut;
        }

        $response = Http::withToken($apiKey)
            ->timeout($timeout)
            ->post('https://api.openai.com/v1/chat/completions', $payload);

        if (! $response->successful()) {
            $apiMessage = $response->json('error.message');
            Log::warning('OpenAI image SEO suggestion failed', [
                'model' => $model,
                'vision' => $withVision,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            throw new RuntimeException(
                is_string($apiMessage) && $apiMessage !== ''
                    ? __('catalog::catalog.image_seo_ai_failed').' '.$apiMessage
                    : __('catalog::catalog.image_seo_ai_failed')
            );
        }

        $content = $response->json('choices.0.message.content');
        if (! is_string($content) || $content === '') {
            throw new RuntimeException(__('catalog::catalog.image_seo_ai_failed'));
        }

        /** @var array<string, mixed>|null $parsed */
        $parsed = json_decode($content, true);
        if (! is_array($parsed)) {
            throw new RuntimeException(__('catalog::catalog.image_seo_ai_failed'));
        }

        $altMax = (int) ($this->imageSeoConfig['alt_max'] ?? 125);
        $titleMax = (int) ($this->imageSeoConfig['title_max'] ?? 255);

        return [
            'alt' => $this->trimField((string) ($parsed['alt'] ?? ''), $altMax),
            'title' => $this->trimField((string) ($parsed['title'] ?? ''), min(80, $titleMax)),
        ];
    }

    private function isGenericAlt(string $alt, string $productName): bool
    {
        $normalized = mb_strtolower(trim($alt));
        if ($normalized === '') {
            return true;
        }

        if ($productName !== '' && mb_strtolower(trim($productName)) === $normalized) {
            return true;
        }

        foreach ($this->imageSeoConfig['forbid_generic'] ?? [] as $word) {
            if ($normalized === mb_strtolower(trim((string) $word))) {
                return true;
            }
        }

        $altMin = (int) ($this->imageSeoConfig['alt_min'] ?? 10);
        if (mb_strlen($normalized) < $altMin) {
            return true;
        }

        $genericPhrases = [
            'medicinski proizvod',
            'ortopedsko pomagalo',
            'proizvod na slici',
            'slika proizvoda',
            'product image',
        ];
        foreach ($genericPhrases as $phrase) {
            if ($normalized === $phrase || $normalized === rtrim($phrase, '.')) {
                return true;
            }
        }

        return false;
    }

    private function plainTextExcerpt(string $html, int $maxChars): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', strip_tags($html)) ?? '');
        if ($text === '') {
            return '';
        }

        if (mb_strlen($text) > $maxChars) {
            $text = mb_substr($text, 0, $maxChars);
            $text = preg_replace('/\s+\S*$/u', '', $text) ?? $text;
            $text = rtrim($text, '.,;:-').'…';
        }

        return $text;
    }

    private function extractSurroundingContextFromHtml(string $html, string $targetSrc): string
    {
        if (trim($html) === '' || $targetSrc === '') {
            return '';
        }

        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML(
            '<?xml encoding="UTF-8"><div id="seo-img-root">'.$html.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();

        $xpath = new DOMXPath($dom);
        $imgs = $xpath->query('//img');
        if ($imgs === false) {
            return '';
        }

        foreach ($imgs as $img) {
            if (! $img instanceof DOMElement) {
                continue;
            }
            $src = $this->normalizeSrc((string) $img->getAttribute('src'));
            if ($src !== $targetSrc) {
                continue;
            }

            $block = $this->findContextBlock($img);
            if ($block !== null) {
                $text = trim(preg_replace('/\s+/u', ' ', $block->textContent) ?? '');
                if ($text !== '') {
                    return $this->plainTextExcerpt($text, 500);
                }
            }

            $parts = [];
            $prev = $this->collectSiblingText($img, 'preceding');
            $next = $this->collectSiblingText($img, 'following');
            if ($prev !== '') {
                $parts[] = $prev;
            }
            if ($next !== '') {
                $parts[] = $next;
            }
            if ($parts !== []) {
                return $this->plainTextExcerpt(implode(' ', $parts), 500);
            }
        }

        return '';
    }

    private function findContextBlock(DOMElement $img): ?DOMElement
    {
        $node = $img->parentNode;
        while ($node instanceof DOMElement) {
            $tag = strtolower($node->tagName);
            if (in_array($tag, ['p', 'li', 'td', 'th', 'figcaption', 'h2', 'h3', 'h4', 'blockquote'], true)) {
                return $node;
            }
            if ($node->getAttribute('id') === 'seo-img-root') {
                break;
            }
            $node = $node->parentNode;
        }

        return null;
    }

    private function collectSiblingText(DOMElement $img, string $direction): string
    {
        $max = 2;
        $collected = [];
        $sibling = $direction === 'preceding' ? $img->previousSibling : $img->nextSibling;
        $count = 0;

        while ($sibling !== null && $count < $max) {
            if ($sibling->nodeType === XML_TEXT_NODE) {
                $text = trim($sibling->textContent);
                if ($text !== '') {
                    $collected[] = $text;
                    $count++;
                }
            } elseif ($sibling instanceof DOMElement && strtolower($sibling->tagName) !== 'img') {
                $text = trim($sibling->textContent);
                if ($text !== '') {
                    $collected[] = $text;
                    $count++;
                }
            }
            $sibling = $direction === 'preceding' ? $sibling->previousSibling : $sibling->nextSibling;
        }

        if ($direction === 'preceding') {
            $collected = array_reverse($collected);
        }

        return implode(' ', $collected);
    }

    private function resolveSystemPrompt(): string
    {
        $fromEnv = $this->config['system_prompt'] ?? null;
        if (is_string($fromEnv) && trim($fromEnv) !== '') {
            return trim($fromEnv);
        }

        return trim((string) ($this->config['default_system_prompt'] ?? ''));
    }

    private function trimField(string $value, int $max): string
    {
        $value = trim(strip_tags($value));
        if ($value === '') {
            return '';
        }

        return mb_strlen($value) > $max ? mb_substr($value, 0, $max) : $value;
    }

    private function toAbsoluteUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            return '';
        }

        if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) {
            return $url;
        }

        return url($url);
    }

    private function normalizeSrc(string $src): string
    {
        $src = trim($src);
        if ($src === '') {
            return '';
        }

        if (str_starts_with($src, 'http://') || str_starts_with($src, 'https://')) {
            $path = parse_url($src, PHP_URL_PATH);
            $src = is_string($path) ? $path : $src;
        }

        $storagePos = strpos($src, '/storage/');
        if ($storagePos !== false) {
            $src = substr($src, $storagePos);
        }

        return $src !== '' && $src[0] !== '/' ? '/'.$src : $src;
    }

    private function findContentImageIndex(?string $html, string $targetSrc): ?int
    {
        if ($html === null || trim($html) === '' || $targetSrc === '') {
            return null;
        }

        $index = 0;
        if (preg_match_all('/<img\b[^>]*>/i', $html, $matches)) {
            foreach ($matches[0] as $tag) {
                $index++;
                if (preg_match('/\bsrc=(["\'])([^"\']*)\1/i', $tag, $srcMatch)) {
                    if ($this->normalizeSrc($srcMatch[2]) === $targetSrc) {
                        return $index;
                    }
                }
            }
        }

        return null;
    }

    private function usesMaxCompletionTokens(string $model): bool
    {
        return str_starts_with($model, 'gpt-5')
            || str_starts_with($model, 'o1')
            || str_starts_with($model, 'o3')
            || str_starts_with($model, 'o4');
    }

    /**
     * OpenAI cannot fetch images on localhost or private networks (invalid_image_url).
     */
    private function isImageUrlUnreachableByOpenAi(string $url): bool
    {
        $host = parse_url($url, PHP_URL_HOST);
        if (! is_string($host) || $host === '') {
            return true;
        }

        $host = strtolower($host);
        if (in_array($host, ['localhost', '127.0.0.1', '::1', '0.0.0.0'], true)) {
            return true;
        }

        if (str_ends_with($host, '.local') || str_ends_with($host, '.test')) {
            return true;
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
        }

        return false;
    }
}
