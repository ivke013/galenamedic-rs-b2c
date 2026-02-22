<?php

namespace Modules\Catalog\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCategoryRequest extends FormRequest
{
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
            'display_mode' => 'nullable|in:products,page,products_and_page',
            'sort_by' => 'nullable|in:position,name,price,newest',
            'meta_title' => 'nullable|string',
            'meta_description' => 'nullable|string',
            'meta_robots' => 'nullable|string|max:100',
            'og_image_override' => 'nullable|string|max:500',
            'canonical_override' => 'nullable|string|max:500',
            'seo_data' => 'nullable|array',
            'faq_items' => 'nullable|array',
            'faq_items.*.question' => 'nullable|string|max:500',
            'faq_items.*.answer' => 'nullable|string|max:2000',
            'include_in_sitemap' => 'boolean',
            'image_media_id' => 'nullable|integer|exists:media,id',
            'remove_image' => 'boolean',
            'custom_attributes' => 'nullable|array',
        ];
    }
}
