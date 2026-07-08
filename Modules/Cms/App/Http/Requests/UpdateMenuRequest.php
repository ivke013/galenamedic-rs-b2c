<?php

namespace Modules\Cms\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateMenuRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        // Prefer items_json to avoid PHP max_input_vars limit when many items
        if ($this->has('items_json') && is_string($this->items_json)) {
            $decoded = json_decode($this->items_json, true);
            if (is_array($decoded)) {
                $this->merge(['items' => $decoded]);
            }
        }
        if ($this->has('items') && is_array($this->items)) {
            $filtered = collect($this->items)->filter(fn ($i) => empty($i['delete'] ?? null))->values()->all();
            $this->merge([
                'items' => collect($filtered)->map(function ($item) {
                    $id = trim((string) ($item['id'] ?? ''));
                    $item['id'] = $id !== '' ? (is_numeric($id) ? (int) $id : $id) : null;
                    $ei = $item['entity_id'] ?? '';
                    $item['entity_id'] = (is_numeric($ei) || (is_string($ei) && trim($ei) !== '' && is_numeric(trim($ei)))) ? (int) $ei : null;
                    $item['parent_id'] = isset($item['parent_id']) && trim((string) $item['parent_id']) !== '' ? $item['parent_id'] : null;
                    $item['parent_index'] = isset($item['parent_index']) && $item['parent_index'] !== '' && $item['parent_index'] !== null ? (int) $item['parent_index'] : null;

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
            'items_json' => 'nullable|string',
            'items.*.id' => 'nullable|integer',
            'items.*.parent_id' => 'nullable',
            'items.*.parent_index' => 'nullable',
            'items.*.label' => 'required|string|max:255',
            'items.*.type' => 'required|in:cms_page,category,product,custom,group_title',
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
