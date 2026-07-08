<?php

namespace Modules\Settings\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePageAssignmentSettingsRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $merge = [];
        foreach (['homepage_page_id', 'contact_page_id', 'about_page_id', 'blog_page_id'] as $key) {
            if ($this->$key === '') {
                $merge[$key] = null;
            }
        }
        if (! empty($merge)) {
            $this->merge($merge);
        }
    }

    public function authorize(): bool
    {
        return $this->user()?->can('settings.page_assignment.*') ?? false;
    }

    public function rules(): array
    {
        return [
            'homepage_page_id' => ['nullable', 'integer', 'exists:cms_pages,id'],
            'contact_page_id' => ['nullable', 'integer', 'exists:cms_pages,id'],
            'about_page_id' => ['nullable', 'integer', 'exists:cms_pages,id'],
            'blog_page_id' => ['nullable', 'integer', 'exists:cms_pages,id'],
        ];
    }
}
