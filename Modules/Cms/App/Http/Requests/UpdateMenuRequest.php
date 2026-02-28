<?php

namespace Modules\Cms\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Cms\App\Models\Menu;

class UpdateMenuRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('items') && is_array($this->items)) {
            $this->merge([
                'items' => collect($this->items)->map(function ($item) {
                    $id = trim((string) ($item['id'] ?? ''));
                    $item['id'] = $id !== '' ? $id : null;
                    return $item;
                })->values()->toArray(),
            ]);
        }
    }

    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('menu')) ?? false;
    }

    public function rules(): array
    {
        return [
            'store_id' => 'nullable|exists:stores,id',
            'location' => 'required|string|max:50',
            'name' => 'required|string|max:255',
            'is_active' => 'boolean',
            'items' => 'nullable|array',
            'items.*.id' => 'nullable|integer|exists:cms_menu_items,id',
            'items.*.parent_id' => 'nullable',
            'items.*.parent_index' => 'nullable',
            'items.*.label' => 'required|string|max:255',
            'items.*.type' => 'required|in:cms_page,category,product,custom',
            'items.*.url' => 'nullable|string|max:500',
            'items.*.entity_id' => 'nullable|integer',
            'items.*.entity_type' => 'nullable|string|max:50',
            'items.*.open_in_new_tab' => 'boolean',
            'items.*.icon_class' => 'nullable|string|max:100',
            'items.*.dont_link' => 'boolean',
            'items.*.dont_show_link' => 'boolean',
            'items.*.dont_show_link_mobile' => 'boolean',
            'items.*.menu_type' => 'nullable|in:narrow,wide',
            'items.*.popup_position' => 'nullable|string|max:50',
            'items.*.popup_columns' => 'nullable|integer|min:1|max:10',
            'items.*.popup_max_width' => 'nullable|string|max:50',
            'items.*.background_image' => 'nullable|string|max:500',
            'items.*.css_class' => 'nullable|string|max:255',
            'items.*.html_id' => 'nullable|string|max:100',
            'items.*.title_attr' => 'nullable|string|max:255',
            'items.*.description' => 'nullable|string|max:2000',
            'items.*.tip_label' => 'nullable|string|max:255',
            'items.*.tip_text_color' => 'nullable|string|max:50',
            'items.*.tip_bg_color' => 'nullable|string|max:50',
        ];
    }
}
