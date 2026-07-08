<?php

namespace Modules\Catalog\App\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use Modules\Catalog\App\Models\Brand;
use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Services\ProductDescriptionAiService;
use Modules\Core\App\Entities\Country;

/**
 * Builds storefront inline product editor config for admin users.
 */
final class StorefrontProductEditor
{
    /**
     * @param  array<string, mixed>  $config
     */
    private function __construct(
        private readonly Product $product,
        private readonly array $config,
    ) {}

    public static function forProduct(Product $product, ?Authenticatable $user): ?self
    {
        if (! self::userCanEdit($user)) {
            return null;
        }

        return new self($product, self::buildConfig($product));
    }

    public static function userCanEdit(?Authenticatable $user): bool
    {
        return StorefrontEditorAccess::userCanEdit($user);
    }

    /**
     * Shared config for category list mode (drawer shell before a product is selected).
     *
     * @return array<string, mixed>
     */
    public static function shellConfig(): array
    {
        $store = function_exists('currentStore') ? currentStore() : null;
        $openAiKey = (string) config('catalog.openai.api_key', '');

        $brands = Brand::query()->where('status', 'active')->orderBy('name')->get();
        $countries = class_exists(Country::class)
            ? Country::active()->sorted()->get()
            : collect();

        return [
            'mode' => 'list',
            'productId' => null,
            'locale' => (string) config('catalog.image_seo.ai.output_locale', app()->getLocale() ?: 'sr'),
            'storeId' => $store?->id,
            'originalSlug' => '',
            'currency' => $store?->currency ?? 'RSD',
            'urls' => [
                'editorConfig' => str_replace(
                    '/0/storefront-editor-config',
                    '/__PRODUCT_ID__/storefront-editor-config',
                    route('catalog.products.storefront-editor-config', ['product' => 0])
                ),
                'checkSlug' => route('catalog.products.check-slug'),
                'checkSku' => route('catalog.products.check-sku'),
                'categoriesTree' => route('catalog.categories.tree'),
                'productsSearch' => route('catalog.products.search'),
                'mediaUpload' => route('media.upload'),
                'mediaPicker' => route('media.picker'),
            ],
            'content' => ['short_description' => '', 'description' => ''],
            'seo' => ['meta_title' => '', 'meta_description' => ''],
            'general' => [
                'name' => '',
                'sku' => '',
                'slug' => '',
                'brand_id' => null,
                'price' => 0,
                'special_price' => null,
                'stock_status' => 'in_stock',
                'country_of_manufacture' => '',
            ],
            'categoryIds' => [],
            'categoriesList' => [],
            'relatedProducts' => [],
            'images' => [],
            'brands' => $brands->map(fn (Brand $b) => [
                'id' => $b->id,
                'name' => $b->getName(),
            ])->values()->all(),
            'countries' => $countries->map(fn ($c) => [
                'code' => $c->code,
                'name' => $c->name,
            ])->values()->all(),
            'ai' => [
                'model' => (string) config('catalog.openai.model', 'gpt-4o'),
                'systemPrompt' => app(ProductDescriptionAiService::class)->resolveSystemPrompt(),
                'promptVersion' => (string) config('catalog.openai.prompt_version', 'sr-1500-v1'),
            ],
            'features' => [
                'ai' => $openAiKey !== '',
                'imageSeo' => true,
                'imageSeoAi' => $openAiKey !== '' && (bool) config('catalog.image_seo.ai.enabled', true),
                'fastBlockEdit' => false,
                'fastScalarEdit' => false,
            ],
            'imageSeo' => [
                'altMin' => (int) config('catalog.image_seo.alt_min', 10),
                'altMax' => (int) config('catalog.image_seo.alt_max', 125),
            ],
        ];
    }

    public static function editorConfigUrl(int $productId): string
    {
        return route('catalog.products.storefront-editor-config', ['product' => $productId]);
    }

    /**
     * @return array<string, string>
     */
    public static function i18n(?string $sku = ''): array
    {
        return [
            'saved' => __('catalog::catalog.save'),
            'seoSaved' => __('catalog::catalog.save_seo'),
            'error' => __('catalog::catalog.save_error'),
            'loadFailed' => __('admin.search_no_results'),
            'loading' => __('catalog::catalog.loading_variations'),
            'editorLoading' => __('catalog::catalog.product_editor_loading'),
            'noImages' => __('catalog::catalog.no_preview'),
            'selectBrand' => __('catalog::catalog.select_brand'),
            'aiGenerating' => __('catalog::catalog.ai_generating'),
            'aiApplied' => __('catalog::catalog.ai_applied'),
            'aiPreviewReady' => __('catalog::catalog.ai_preview_ready'),
            'aiPromptResetDone' => __('catalog::catalog.ai_prompt_reset_done'),
            'slugAvailable' => __('catalog::catalog.slug_available'),
            'slugTaken' => __('catalog::catalog.slug_taken'),
            'redirectConfirmTitle' => __('catalog::catalog.redirect_confirm_title'),
            'redirectConfirmText' => __('catalog::catalog.redirect_confirm_text'),
            'redirectFrom' => __('catalog::catalog.redirect_from'),
            'redirectTo' => __('catalog::catalog.redirect_to'),
            'redirectYes' => __('catalog::catalog.redirect_yes'),
            'redirectNo' => __('catalog::catalog.redirect_no'),
            'redirectCreated' => __('catalog::catalog.redirect_created'),
            'savedNoRedirect' => __('catalog::catalog.saved_no_redirect'),
            'tabImageSeo' => __('catalog::catalog.tab_image_seo'),
            'imageSeoLoading' => __('catalog::catalog.image_seo_loading'),
            'imageSeoHighlight' => __('catalog::catalog.image_seo_highlight'),
            'imageSeoAllOk' => __('catalog::catalog.image_seo_all_ok'),
            'imageSeoSave' => __('catalog::catalog.image_seo_save'),
            'imageSeoSaved' => __('catalog::catalog.image_seo_saved'),
            'imageAlt' => __('catalog::catalog.image_alt'),
            'imageAltHint' => __('catalog::catalog.image_alt_hint'),
            'imageTitle' => __('catalog::catalog.image_title'),
            'imageTitleHint' => __('catalog::catalog.image_title_hint'),
            'imageSeoApply' => __('catalog::catalog.image_seo_apply'),
            'imageSeoGallery' => __('catalog::catalog.image_seo_gallery'),
            'imageSeoContent' => __('catalog::catalog.image_seo_content'),
            'imageSeoUseSuggestion' => __('catalog::catalog.image_seo_use_suggestion'),
            'imageSeoInlineHint' => __('catalog::catalog.image_seo_inline_hint'),
            'imageSeoAiSuggest' => __('catalog::catalog.image_seo_ai_suggest'),
            'imageSeoAiGenerating' => __('catalog::catalog.image_seo_ai_generating'),
            'imageSeoAiReady' => __('catalog::catalog.image_seo_ai_ready'),
            'aiNotConfigured' => __('catalog::catalog.ai_not_configured'),
            'imageSeoScore' => __('catalog::catalog.image_seo_score'),
            'contentBlockSaved' => __('catalog::catalog.content_block_saved'),
            'contentBlockEditHint' => __('catalog::catalog.content_block_edit_hint'),
            'contentBlockSave' => __('catalog::catalog.content_block_save'),
            'contentBlockCancel' => __('catalog::catalog.content_block_cancel'),
            'contentBlockEditing' => __('catalog::catalog.content_block_editing'),
            'contentBlockListAdd' => __('catalog::catalog.content_block_list_add'),
            'contentBlockListRemove' => __('catalog::catalog.content_block_list_remove'),
            'inlineEditHint' => __('catalog::catalog.inline_edit_hint'),
            'skuTaken' => __('catalog::catalog.sku_taken'),
            'inlineEditFieldName' => __('catalog::catalog.inline_edit_field_name'),
            'inlineEditFieldSku' => __('catalog::catalog.inline_edit_field_sku'),
            'inlineEditFieldPrice' => __('catalog::catalog.inline_edit_field_price'),
            'inlineEditFieldSpecialPrice' => __('catalog::catalog.inline_edit_field_special_price'),
            'productCategoryInlineEditHint' => __('catalog::catalog.product_category_inline_edit_hint'),
            'productCategoriesSaved' => __('catalog::catalog.product_categories_saved'),
            'categoryRequired' => __('catalog::catalog.category_required'),
            'searchCategories' => __('catalog::catalog.search_categories'),
            'selectCategories' => __('catalog::catalog.select_categories'),
            'productDeleteTitle' => __('catalog::catalog.product_delete_confirm_title'),
            'productDeleteText' => __('catalog::catalog.product_delete_confirm_text', ['sku' => $sku]),
            'productDeletePlaceholder' => __('catalog::catalog.product_delete_confirm_placeholder'),
            'productDeleteButton' => __('catalog::catalog.product_delete_button'),
            'productDeleteConfirm' => __('catalog::catalog.product_delete_confirm_action'),
            'productDeleteCancel' => __('catalog::catalog.product_delete_cancel'),
            'productDeleted' => __('catalog::catalog.product_deleted'),
            'productDeleteSkuMismatch' => __('catalog::catalog.product_delete_sku_mismatch'),
            'productDeleteFailed' => __('catalog::catalog.product_delete_failed'),
            'editProduct' => __('catalog::catalog.edit_product_card'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->config;
    }

    public function product(): Product
    {
        return $this->product;
    }

    /**
     * @return array<string, mixed>
     */
    private static function buildConfig(Product $product): array
    {
        $store = function_exists('currentStore') ? currentStore() : null;
        $currency = $store?->currency ?? 'RSD';

        $brands = Brand::query()->where('status', 'active')->orderBy('name')->get();
        $countries = class_exists(Country::class)
            ? Country::active()->sorted()->get()
            : collect();

        $openAiKey = (string) config('catalog.openai.api_key', '');
        $storeId = $store?->id;

        return [
            'productId' => $product->id,
            'locale' => (string) config('catalog.image_seo.ai.output_locale', app()->getLocale() ?: 'sr'),
            'storeId' => $store?->id,
            'originalSlug' => (string) ($product->getSlug() ?? ''),
            'currency' => $currency,
            'urls' => [
                'quickUpdate' => route('catalog.products.quick-update', $product),
                'checkSlug' => route('catalog.products.check-slug'),
                'checkSku' => route('catalog.products.check-sku'),
                'setPrimaryImage' => route('catalog.products.set-primary-image', $product),
                'attachGalleryImage' => route('catalog.products.attach-gallery-image', $product),
                'generateDescription' => route('catalog.products.generate-description', $product),
                'imageSeoAudit' => route('catalog.products.image-seo-audit', $product),
                'updateImageSeo' => route('catalog.products.update-image-seo', $product),
                'suggestImageSeo' => route('catalog.products.image-seo-suggest', $product),
                'updateContentBlock' => route('catalog.products.update-content-block', $product),
                'destroy' => route('catalog.products.storefront-destroy', $product),
                'adminEdit' => route('catalog.products.edit', $product),
                'categoriesTree' => route('catalog.categories.tree'),
                'productsSearch' => route('catalog.products.search'),
                'mediaUpload' => route('media.upload'),
                'mediaPicker' => route('media.picker'),
            ],
            'content' => [
                'short_description' => (string) ($product->getShortDescription() ?? ''),
                'description' => (string) ($product->getDescription() ?? ''),
            ],
            'seo' => [
                'meta_title' => (string) ($product->getMetaTitle() ?? ''),
                'meta_description' => (string) ($product->getMetaDescription() ?? ''),
            ],
            'general' => [
                'name' => $product->getName(),
                'sku' => (string) ($product->sku ?? ''),
                'slug' => (string) ($product->getSlug() ?? ''),
                'brand_id' => $product->brand_id,
                'price' => $product->price,
                'special_price' => $product->special_price,
                'stock_status' => $product->stock_status ?? 'in_stock',
                'country_of_manufacture' => (string) ($product->country_of_manufacture ?? ''),
            ],
            'categoryIds' => $product->categories->pluck('id')->values()->all(),
            'categoriesList' => $product->categories->map(function (Category $c) use ($storeId) {
                $slug = $storeId ? $c->getSlugForStore($storeId) : null;

                return [
                    'id' => $c->id,
                    'name' => $c->name,
                    'url' => $slug ? route('storefront.url', ['path' => $slug]) : null,
                ];
            })->values()->all(),
            'relatedProducts' => $product->relatedProducts->map(fn (Product $p) => [
                'id' => $p->id,
                'name' => $p->getName(),
                'sku' => $p->sku,
            ])->values()->all(),
            'brands' => $brands->map(fn (Brand $b) => [
                'id' => $b->id,
                'name' => $b->getName(),
            ])->values()->all(),
            'countries' => $countries->map(fn ($c) => [
                'code' => $c->code,
                'name' => $c->name,
            ])->values()->all(),
            'ai' => [
                'model' => (string) config('catalog.openai.model', 'gpt-5.5'),
                'systemPrompt' => app(ProductDescriptionAiService::class)->resolveSystemPrompt(),
                'promptVersion' => (string) config('catalog.openai.prompt_version', 'sr-1500-v1'),
            ],
            'features' => [
                'ai' => $openAiKey !== '',
                'imageSeo' => true,
                'imageSeoAi' => $openAiKey !== '' && (bool) config('catalog.image_seo.ai.enabled', true),
                'fastBlockEdit' => true,
                'fastScalarEdit' => true,
            ],
            'imageSeo' => [
                'altMin' => (int) config('catalog.image_seo.alt_min', 10),
                'altMax' => (int) config('catalog.image_seo.alt_max', 125),
            ],
            'redirectAfterDelete' => self::resolveRedirectAfterDelete($product, $storeId),
            'images' => $product->getMedia('images')->map(fn ($m) => [
                'id' => $m->id,
                'url' => $m->getUrl(),
                'thumb' => $m->hasGeneratedConversion('thumb') ? $m->getUrl('thumb') : $m->getUrl(),
            ])->values()->all(),
            'mode' => 'product',
        ];
    }

    public static function resolveRedirectAfterDelete(Product $product, ?int $storeId): string
    {
        $category = $product->categories()->first();
        if ($category && $storeId) {
            $slug = $category->getSlugForStore($storeId);
            if ($slug) {
                return route('storefront.url', ['path' => $slug]);
            }
        }

        return url('/');
    }
}
