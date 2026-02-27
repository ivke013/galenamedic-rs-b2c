<?php

namespace Modules\Cms\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Cms\App\Models\Block;

class UpdateBlockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('block')) ?? false;
    }

    public function rules(): array
    {
        return [
            'store_id' => 'nullable|exists:stores,id',
            'title' => 'required|string|max:255',
            'identifier' => ['required', 'string', 'max:100', 'regex:/^[a-zA-Z0-9_-]+$/', Rule::unique('cms_blocks', 'identifier')->ignore($this->route('block')->id)],
            'status' => 'required|in:enabled,disabled',
            'content' => 'nullable|string',
        ];
    }
}
