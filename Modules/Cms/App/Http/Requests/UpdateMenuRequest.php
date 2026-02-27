<?php

namespace Modules\Cms\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Cms\App\Models\Menu;

class UpdateMenuRequest extends FormRequest
{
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
            'items.*.parent_id' => 'nullable|integer',
            'items.*.label' => 'required|string|max:255',
            'items.*.type' => 'required|in:cms_page,category,product,custom',
            'items.*.url' => 'nullable|string|max:500',
            'items.*.entity_id' => 'nullable|integer',
            'items.*.entity_type' => 'nullable|string|max:50',
            'items.*.open_in_new_tab' => 'boolean',
        ];
    }
}
