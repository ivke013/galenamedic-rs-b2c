<?php

namespace Modules\Cms\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Cms\App\Models\Page;

class UpdatePageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('page')) ?? false;
    }

    public function rules(): array
    {
        return [
            'store_id' => 'nullable|exists:stores,id',
            'title' => 'required|string|max:255',
            'slug' => 'required|string|max:255',
            'status' => 'required|in:draft,published',
            'content' => 'nullable|string',
            'template_key' => 'nullable|string|max:100',
            'publish_at' => 'nullable|date',
            'unpublish_at' => 'nullable|date|after_or_equal:publish_at',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            'meta_robots' => 'nullable|string|max:100',
            'canonical_url' => 'nullable|string|max:500',
            'og_title' => 'nullable|string|max:255',
            'og_description' => 'nullable|string|max:500',
            'og_image_id' => 'nullable|exists:cms_media,id',
            'create_redirect' => 'nullable|boolean',
        ];
    }
}
