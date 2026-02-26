<?php

namespace Modules\Catalog\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Catalog\App\Models\ProductQuestion;

class AnswerProductQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('answer', $this->route('question')) ?? false;
    }

    public function rules(): array
    {
        return [
            'answer_text' => 'required|string|max:10000',
            'status' => 'required|in:' . ProductQuestion::STATUS_ANSWERED,
        ];
    }
}
