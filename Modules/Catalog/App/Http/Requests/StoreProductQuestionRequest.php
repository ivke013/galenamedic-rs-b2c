<?php

namespace Modules\Catalog\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreProductQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'product_id' => 'required|integer|exists:products,id',
            'store_id' => 'required|integer|exists:stores,id',
            'question_text' => 'required|string|min:10|max:2000',
            'website_url' => 'nullable|max:0', // honeypot: must be empty
        ];

        if (!$this->user()) {
            $rules['guest_name'] = 'required|string|max:255';
            $rules['guest_email'] = 'required|email';
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'question_text.required' => __('catalog::catalog.qa_question_required'),
            'question_text.min' => __('catalog::catalog.qa_question_min'),
            'guest_name.required' => __('catalog::catalog.qa_name_required'),
            'guest_email.required' => __('catalog::catalog.qa_email_required'),
            'guest_email.email' => __('catalog::catalog.qa_email_invalid'),
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->user()) {
            $this->merge(['guest_name' => null, 'guest_email' => null]);
        }
    }
}
