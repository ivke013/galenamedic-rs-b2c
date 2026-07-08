<?php

namespace Modules\Catalog\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCategoryRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('product_columns') && $this->input('product_columns') === '') {
            $this->merge(['product_columns' => null]);
        }
        if ($this->has('per_page') && $this->input('per_page') === '') {
            $this->merge(['per_page' => null]);
        }
        if ($this->has('featured_products_columns') && $this->input('featured_products_columns') === '') {
            $this->merge(['featured_products_columns' => null]);
        }
        if ($this->has('featured_products_heading') && trim((string) $this->input('featured_products_heading')) === '') {
            $this->merge(['featured_products_heading' => null]);
        }
        if ($this->has('subcategories_above_heading') && trim((string) $this->input('subcategories_above_heading')) === '') {
            $this->merge(['subcategories_above_heading' => null]);
        }
    }

    public function authorize(): bool
    {
        $category = $this->route('category');

        return $category ? ($this->user()?->can('update', $category) ?? false) : false;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'store_id' => 'nullable|exists:stores,id',
            'slug' => 'nullable|string|max:255',
            'enabled' => 'boolean',
            'include_in_menu' => 'boolean',
            'description_above' => 'nullable|string',
            'description_below' => 'nullable|string',
            'h1_override' => 'nullable|string|max:255',
            'featured_snippet_paragraph' => 'nullable|string|max:2000',
            'display_mode' => 'nullable|in:products,page,products_and_page',
            'sort_by' => 'nullable|in:position,name,price,newest,on_sale,bestseller',
            'meta_title' => 'nullable|string',
            'meta_description' => 'nullable|string',
            'meta_robots' => 'nullable|string|max:100',
            'og_image_override' => 'nullable|string|max:500',
            'og_image_media_id' => 'nullable|integer|exists:media,id',
            'canonical_override' => 'nullable|string|max:500',
            'seo_data' => 'nullable|array',
            'faq_items' => 'nullable|array',
            'faq_items.*.question' => 'nullable|string|max:500',
            'faq_items.*.answer' => 'nullable|string|max:2000',
            'include_in_sitemap' => 'boolean',
            'hero_media_id' => 'nullable|integer|exists:media,id',
            'hero_image_url' => 'nullable|string|max:1000',
            'hero_link_url' => 'nullable|string|max:500',
            'layout' => 'nullable|in:default,full_width,landing,minimal',
            'subcategory_display' => 'nullable|in:grid,dropdown,list,mega_menu',
            'subcategory_columns' => 'nullable|integer|min:2|max:6',
            'show_subcategories_above_products' => 'boolean',
            'subcategories_above_heading' => 'nullable|string|max:255',
            'product_columns' => 'nullable|integer|min:2|max:6',
            'per_page' => 'nullable|integer|in:12,24,36,48',
            'filterable_attribute_ids' => 'nullable|array',
            'filterable_attribute_ids.*' => 'integer',
            'include_brand_in_filters' => 'boolean',
            'filter_show_counts' => 'boolean',
            'show_filter_sidebar' => 'boolean',
            'is_anchor' => 'boolean',
            'landing_cta_url' => 'nullable|string|max:500',
            'landing_cta_label' => 'nullable|string|max:255',
            'visible_from' => 'nullable|date',
            'visible_until' => 'nullable|date',
            'gallery_media_ids' => 'nullable|array',
            'gallery_media_ids.*' => 'integer|exists:media,id',
            'featured_product_ids' => 'nullable|array',
            'featured_product_ids.*' => 'integer|exists:products,id',
            'featured_products_columns' => 'nullable|integer|in:2,3,4,6',
            'featured_products_heading' => 'nullable|string|max:255',
            'image_media_id' => 'nullable|integer|exists:media,id',
            'remove_image' => 'boolean',
            'custom_attributes' => 'nullable|array',
        ];
    }
}
