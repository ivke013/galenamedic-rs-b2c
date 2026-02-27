<?php

namespace Modules\Cms\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Cms\App\Models\Block;

class StoreBlockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Block::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'store_id' => 'nullable|exists:stores,id',
            'title' => 'required|string|max:255',
            'identifier' => ['required', 'string', 'max:100', 'regex:/^[a-zA-Z0-9_-]+$/', Rule::unique('cms_blocks', 'identifier')],
            'status' => 'required|in:enabled,disabled',
            'content' => 'nullable|string',
        ];
    }

    public function messages(): array
    {
        return [
            'identifier.regex' => __('cms::cms.identifier_alphanumeric'),
        ];
    }
}
