<?php

namespace Modules\Reviews\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreReviewRequest extends FormRequest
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
            'rating' => 'required|integer|min:1|max:5',
            'title' => 'nullable|string|max:255',
            'body' => 'required|string|min:10|max:5000',
            'website_url' => 'nullable|max:0',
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
            'rating.required' => __('reviews::reviews.rating_required'),
            'rating.min' => __('reviews::reviews.rating_between'),
            'rating.max' => __('reviews::reviews.rating_between'),
            'body.required' => __('reviews::reviews.body_required'),
            'body.min' => __('reviews::reviews.body_min'),
            'guest_name.required' => __('reviews::reviews.guest_name_required'),
            'guest_email.required' => __('reviews::reviews.guest_email_required'),
            'guest_email.email' => __('reviews::reviews.guest_email_invalid'),
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->user()) {
            $this->merge(['guest_name' => null, 'guest_email' => null]);
        }
    }
}
