<?php

namespace Modules\Cms\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Cms\App\Models\BlogTag;

class StoreBlogTagRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', BlogTag::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'store_id' => 'nullable|exists:stores,id',
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:255',
        ];
    }
}
