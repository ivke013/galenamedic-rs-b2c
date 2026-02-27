<?php

namespace Modules\Cms\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRedirectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('seo.redirects.update') ?? false;
    }

    public function rules(): array
    {
        return [
            'store_id' => 'required|exists:stores,id',
            'source_path' => 'required|string|max:500',
            'target_url' => 'required|string|max:500',
            'redirect_type' => 'required|in:301,302',
            'status' => 'required|in:active,inactive',
        ];
    }
}
