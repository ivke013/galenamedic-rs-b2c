<?php

namespace Modules\Catalog\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Modules\Catalog\App\Models\ProductQuestion;
use Modules\Catalog\App\Services\ProductQuestionService;
use Modules\Catalog\App\Http\Requests\AnswerProductQuestionRequest;
use Modules\Store\App\Models\Store;

class ProductQuestionController extends Controller
{
    public function __construct(
        protected ProductQuestionService $questionService
    ) {}

    public function index(Request $request): View
    {
        $filters = [
            'product_id' => $request->input('product_id'),
            'store_id' => $request->input('store_id'),
            'status' => $request->input('status', 'all'),
            'date_from' => $request->input('date_from'),
            'date_to' => $request->input('date_to'),
            'per_page' => (int) $request->input('per_page', 15),
        ];
        $questions = $this->questionService->getForAdmin($filters);
        $stores = Store::query()->where('is_active', true)->orderBy('name')->get();

        return view('catalog::questions.index', [
            'questions' => $questions,
            'filters' => $filters,
            'stores' => $stores,
        ]);
    }

    public function answer(AnswerProductQuestionRequest $request, ProductQuestion $question): RedirectResponse
    {
        $this->questionService->answer(
            $question,
            $request->validated('answer_text'),
            $request->validated('status')
        );
        return redirect()
            ->route('catalog.questions.index', request()->only(['product_id', 'store_id', 'status', 'date_from', 'date_to', 'per_page', 'page']))
            ->with('success', __('catalog::catalog.question_answered_success', [], 'Answer saved.'));
    }

    public function hide(ProductQuestion $question): RedirectResponse
    {
        $this->authorize('answer', $question);
        $this->questionService->hide($question);
        return redirect()
            ->back()
            ->with('success', __('catalog::catalog.question_hidden_success', [], 'Question hidden.'));
    }

    public function featured(ProductQuestion $question): RedirectResponse
    {
        $this->authorize('answer', $question);
        $this->questionService->toggleFeatured($question);
        return redirect()
            ->back()
            ->with('success', __('catalog::catalog.question_featured_toggled', [], 'Featured updated.'));
    }
}
