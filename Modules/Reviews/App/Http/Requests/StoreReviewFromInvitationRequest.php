<?php

namespace Modules\Reviews\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreReviewFromInvitationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $minBody = config('reviews.body_min_length', 10);
        $maxBody = config('reviews.body_max_length', 5000);

        return [
            'invitation_token' => 'required|string',
            'rating' => 'required|integer|min:1|max:5',
            'title' => 'nullable|string|max:255',
            'body' => 'required|string|min:' . $minBody . '|max:' . $maxBody,
        ];
    }

    public function messages(): array
    {
        return [
            'rating.required' => __('reviews::reviews.rating_required'),
            'rating.min' => __('reviews::reviews.rating_between'),
            'rating.max' => __('reviews::reviews.rating_between'),
            'body.required' => __('reviews::reviews.body_required'),
            'body.min' => __('reviews::reviews.body_min'),
        ];
    }
}
