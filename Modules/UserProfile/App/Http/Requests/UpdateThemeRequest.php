<?php

namespace Modules\UserProfile\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateThemeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user();
    }

    public function rules(): array
    {
        return [
            'theme' => ['required', 'in:light,dark'],
        ];
    }
}
