<?php

namespace Modules\Settings\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSEOSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('settings.seo.*') ?? false;
    }

    public function rules(): array
    {
        return [
            'default_meta_title' => ['required', 'string', 'max:255'],
            'default_meta_description' => ['nullable', 'string', 'max:500'],
            'default_og_image' => ['nullable', 'string', 'max:500'],
            'sitemap_enabled' => ['boolean'],
            'google_analytics_id' => ['nullable', 'string', 'max:50'],
            'google_tag_manager_id' => ['nullable', 'string', 'max:50'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'sitemap_enabled' => $this->boolean('sitemap_enabled'),
        ]);
    }
}
