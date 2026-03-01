<?php

namespace Modules\Cms\App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Cms\App\Http\Requests\StoreBlogCategoryRequest;
use Modules\Cms\App\Http\Requests\UpdateBlogCategoryRequest;
use Modules\Cms\App\Models\BlogCategory;
use Modules\Cms\App\Services\BlogService;
use Modules\Store\App\Models\Store;

class BlogCategoryController extends Controller
{
    public function __construct(
        protected BlogService $blogService
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', BlogCategory::class);

        $query = BlogCategory::query()->with(['parent', 'store'])
            ->withCount('posts');

        if ($request->filled('store_id')) {
            $query->where(function ($q) use ($request) {
                $q->where('store_id', $request->store_id)->orWhereNull('store_id');
            });
        }
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(fn ($q) => $q->where('name', 'like', "%{$s}%")
                ->orWhere('slug', 'like', "%{$s}%"));
        }

        $categories = $query->orderBy('sort_order')->orderBy('name')->paginate(25)->withQueryString();
        $stores = Store::query()->where('is_active', true)->orderBy('name')->get();

        return view('cms::admin.blog.categories.index', [
            'categories' => $categories,
            'stores' => $stores,
            'filters' => $request->only(['store_id', 'search']),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', BlogCategory::class);
        $stores = Store::query()->where('is_active', true)->orderBy('name')->get();
        $categories = BlogCategory::forStore(null)->get();

        return view('cms::admin.blog.categories.create', [
            'stores' => $stores,
            'parentCategories' => $categories,
        ]);
    }

    public function store(StoreBlogCategoryRequest $request): RedirectResponse
    {
        $this->blogService->createCategory($request->validated());
        return redirect()->route('cms.admin.blog.categories.index')
            ->with('success', __('cms::blog.category_created'))
            ->with('sitemap_tip', true);
    }

    public function edit(BlogCategory $category): View
    {
        $this->authorize('update', $category);
        $stores = Store::query()->where('is_active', true)->orderBy('name')->get();
        $categories = BlogCategory::forStore($category->store_id)->where('id', '!=', $category->id)->get();

        return view('cms::admin.blog.categories.edit', [
            'category' => $category,
            'stores' => $stores,
            'parentCategories' => $categories,
        ]);
    }

    public function update(UpdateBlogCategoryRequest $request, BlogCategory $category): RedirectResponse
    {
        $result = $this->blogService->updateCategory($category, $request->validated());
        $slugChanged = !empty($result['redirect_info']);
        $redirect = redirect()->route('cms.admin.blog.categories.index')->with('success', __('cms::blog.category_updated'));
        return $slugChanged ? $redirect->with('sitemap_tip', true) : $redirect;
    }

    public function destroy(BlogCategory $category): RedirectResponse
    {
        $this->authorize('delete', $category);
        $this->blogService->deleteCategory($category);
        return redirect()->route('cms.admin.blog.categories.index')
            ->with('success', __('cms::blog.category_deleted'))
            ->with('sitemap_tip', true);
    }

    public function checkSlug(Request $request): JsonResponse
    {
        $slug = (string) $request->query('slug', '');
        $storeId = $request->query('store_id') ? (int) $request->query('store_id') : null;
        $excludeCategoryId = $request->query('exclude_category_id') ? (int) $request->query('exclude_category_id') : null;

        if ($slug === '') {
            return response()->json(['available' => true]);
        }

        $available = $this->blogService->checkSlugAvailable($slug, 'category', $excludeCategoryId, $storeId);

        return response()->json(['available' => $available]);
    }
}
