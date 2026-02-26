<?php

namespace Modules\Reviews\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ModerationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => 'required|in:approved,rejected',
            'reject_reason' => 'required_if:status,rejected|nullable|string|max:1000',
        ];
    }
}
