<?php

namespace Modules\Cms\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('cms.media.upload') ?? false;
    }

    public function rules(): array
    {
        return [
            'file' => 'required|file|mimes:jpeg,jpg,png,gif,webp,pdf|max:10240',
            'folder_id' => 'nullable|exists:cms_media_folders,id',
            'store_id' => 'nullable|exists:stores,id',
            'alt' => 'nullable|string|max:255',
            'title' => 'nullable|string|max:255',
            'tags' => 'nullable|array',
            'tags.*' => 'string|max:100',
        ];
    }
}
