<?php

namespace Modules\Cms\App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Cms\App\Http\Requests\StoreBlogTagRequest;
use Modules\Cms\App\Http\Requests\UpdateBlogTagRequest;
use Modules\Cms\App\Models\BlogTag;
use Modules\Cms\App\Services\BlogService;
use Modules\Store\App\Models\Store;

class BlogTagController extends Controller
{
    public function __construct(
        protected BlogService $blogService
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', BlogTag::class);

        if ($request->query('sitemap_tip')) {
            session()->now('sitemap_tip', true);
        }

        $query = BlogTag::query()->with(['store'])->withCount('posts');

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

        $tags = $query->orderBy('name')->paginate(25)->withQueryString();
        $stores = Store::query()->where('is_active', true)->orderBy('name')->get();

        return view('cms::admin.blog.tags.index', [
            'tags' => $tags,
            'stores' => $stores,
            'filters' => $request->only(['store_id', 'search']),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', BlogTag::class);
        $stores = Store::query()->where('is_active', true)->orderBy('name')->get();

        return view('cms::admin.blog.tags.create', ['stores' => $stores]);
    }

    public function store(StoreBlogTagRequest $request): RedirectResponse
    {
        $this->blogService->createTag($request->validated());
        return redirect()->route('cms.admin.blog.tags.index', ['sitemap_tip' => 1])
            ->with('success', __('cms::blog.tag_created'));
    }

    public function edit(BlogTag $tag): View
    {
        $this->authorize('update', $tag);
        $stores = Store::query()->where('is_active', true)->orderBy('name')->get();

        return view('cms::admin.blog.tags.edit', [
            'tag' => $tag,
            'stores' => $stores,
        ]);
    }

    public function update(UpdateBlogTagRequest $request, BlogTag $tag): RedirectResponse
    {
        $result = $this->blogService->updateTag($tag, $request->validated());
        $slugChanged = !empty($result['redirect_info']);
        $url = $slugChanged
            ? route('cms.admin.blog.tags.index', ['sitemap_tip' => 1])
            : route('cms.admin.blog.tags.index');
        return redirect($url)->with('success', __('cms::blog.tag_updated'));
    }

    public function destroy(BlogTag $tag): RedirectResponse
    {
        $this->authorize('delete', $tag);
        $this->blogService->deleteTag($tag);
        return redirect()->route('cms.admin.blog.tags.index', ['sitemap_tip' => 1])
            ->with('success', __('cms::blog.tag_deleted'));
    }

    public function checkSlug(Request $request): JsonResponse
    {
        $slug = (string) $request->query('slug', '');
        $storeId = $request->query('store_id') ? (int) $request->query('store_id') : null;
        $excludeTagId = $request->query('exclude_tag_id') ? (int) $request->query('exclude_tag_id') : null;

        if ($slug === '') {
            return response()->json(['available' => true]);
        }

        $available = $this->blogService->checkSlugAvailable($slug, 'tag', $excludeTagId, $storeId);

        return response()->json(['available' => $available]);
    }
}
