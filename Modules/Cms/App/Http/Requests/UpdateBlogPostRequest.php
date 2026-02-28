<?php

namespace Modules\Cms\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Cms\App\Models\BlogPost;

class UpdateBlogPostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('post')) ?? false;
    }

    public function rules(): array
    {
        return [
            'store_id' => 'nullable|exists:stores,id',
            'author_id' => 'nullable|exists:users,id',
            'title' => 'required|string|max:255',
            'slug' => 'required|string|max:255',
            'excerpt' => 'nullable|string',
            'content' => 'nullable|string',
            'featured_image' => 'nullable|string|max:500',
            'status' => 'required|in:draft,published',
            'publish_at' => 'nullable|date',
            'unpublish_at' => 'nullable|date|after_or_equal:publish_at',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            'meta_robots' => 'nullable|string|max:100',
            'canonical_url' => 'nullable|string|max:500',
            'og_title' => 'nullable|string|max:255',
            'og_description' => 'nullable|string|max:500',
            'og_image' => 'nullable|string|max:500',
            'categories' => 'nullable|array',
            'categories.*' => 'integer|exists:cms_blog_categories,id',
            'tags' => 'nullable|array',
            'tags.*' => 'integer|exists:cms_blog_tags,id',
            'create_redirect' => 'nullable|boolean',
        ];
    }
}
