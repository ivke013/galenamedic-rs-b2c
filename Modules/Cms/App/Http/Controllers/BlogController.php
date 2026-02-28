<?php

namespace Modules\Cms\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Cms\App\Models\BlogCategory;
use Modules\Cms\App\Models\BlogPost;
use Modules\Cms\App\Models\BlogTag;
use Modules\Cms\App\Services\BlogService;
use Modules\Cms\App\Services\CmsService;

class BlogController extends Controller
{
    public function __construct(
        protected BlogService $blogService,
        protected CmsService $cmsService
    ) {}

    public function index(Request $request): View
    {
        $store = function_exists('currentStore') ? currentStore() : null;
        if (!$store) {
            abort(404);
        }

        $query = BlogPost::query()
            ->where('status', BlogPost::STATUS_PUBLISHED)
            ->where(function ($q) use ($store) {
                $q->where('store_id', $store->id)->orWhereNull('store_id');
            });

        if ($request->filled('category')) {
            $query->whereHas('categories', fn ($q) => $q->where('cms_blog_categories.slug', $request->category));
        }
        if ($request->filled('tag')) {
            $query->whereHas('tags', fn ($q) => $q->where('cms_blog_tags.slug', $request->tag));
        }
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(fn ($q) => $q->where('title', 'like', "%{$s}%")
                ->orWhere('excerpt', 'like', "%{$s}%")
                ->orWhere('content', 'like', "%{$s}%"));
        }

        $posts = $query->with(['categories', 'tags', 'author'])
            ->orderByDesc('publish_at')
            ->orderByDesc('created_at')
            ->paginate(12)
            ->withQueryString();

        $categories = BlogCategory::forStore($store->id)->withCount('posts')->get();
        $tags = BlogTag::forStore($store->id)->withCount('posts')->get();

        return view('cms::blog.index', [
            'posts' => $posts,
            'categories' => $categories,
            'tags' => $tags,
            'filters' => $request->only(['category', 'tag', 'search']),
        ]);
    }

    public function showPost(Request $request, int $id): View
    {
        $store = function_exists('currentStore') ? currentStore() : null;
        if (!$store) {
            abort(404);
        }

        $post = BlogPost::query()
            ->where('id', $id)
            ->where(function ($q) use ($store) {
                $q->where('store_id', $store->id)->orWhereNull('store_id');
            })
            ->with(['categories', 'tags', 'author'])
            ->firstOrFail();

        if (!$post->isPublished()) {
            abort(404);
        }

        $post->increment('view_count');

        $storeId = $store->id;
        $content = $this->cmsService->renderContent($post->content ?? '', $storeId);

        return view('cms::blog.show', [
            'post' => $post,
            'renderedContent' => $content,
            'isPreview' => false,
        ]);
    }

    public function showCategory(Request $request, int $id): View
    {
        $store = function_exists('currentStore') ? currentStore() : null;
        if (!$store) {
            abort(404);
        }

        $category = BlogCategory::query()
            ->where('id', $id)
            ->where(function ($q) use ($store) {
                $q->where('store_id', $store->id)->orWhereNull('store_id');
            })
            ->firstOrFail();

        $query = BlogPost::query()
            ->where('status', BlogPost::STATUS_PUBLISHED)
            ->whereHas('categories', fn ($q) => $q->where('cms_blog_categories.id', $category->id))
            ->where(function ($q) use ($store) {
                $q->where('store_id', $store->id)->orWhereNull('store_id');
            });

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(fn ($q) => $q->where('title', 'like', "%{$s}%")
                ->orWhere('excerpt', 'like', "%{$s}%"));
        }

        $posts = $query->with(['categories', 'tags', 'author'])
            ->orderByDesc('publish_at')
            ->orderByDesc('created_at')
            ->paginate(12)
            ->withQueryString();

        $categories = BlogCategory::forStore($store->id)->withCount('posts')->get();
        $tags = BlogTag::forStore($store->id)->withCount('posts')->get();

        return view('cms::blog.category', [
            'category' => $category,
            'posts' => $posts,
            'categories' => $categories,
            'tags' => $tags,
            'filters' => $request->only(['search']),
        ]);
    }

    public function showTag(Request $request, int $id): View
    {
        $store = function_exists('currentStore') ? currentStore() : null;
        if (!$store) {
            abort(404);
        }

        $tag = BlogTag::query()
            ->where('id', $id)
            ->where(function ($q) use ($store) {
                $q->where('store_id', $store->id)->orWhereNull('store_id');
            })
            ->firstOrFail();

        $query = BlogPost::query()
            ->where('status', BlogPost::STATUS_PUBLISHED)
            ->whereHas('tags', fn ($q) => $q->where('cms_blog_tags.id', $tag->id))
            ->where(function ($q) use ($store) {
                $q->where('store_id', $store->id)->orWhereNull('store_id');
            });

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(fn ($q) => $q->where('title', 'like', "%{$s}%")
                ->orWhere('excerpt', 'like', "%{$s}%"));
        }

        $posts = $query->with(['categories', 'tags', 'author'])
            ->orderByDesc('publish_at')
            ->orderByDesc('created_at')
            ->paginate(12)
            ->withQueryString();

        $categories = BlogCategory::forStore($store->id)->withCount('posts')->get();
        $tagsAll = BlogTag::forStore($store->id)->withCount('posts')->get();

        return view('cms::blog.tag', [
            'tag' => $tag,
            'posts' => $posts,
            'categories' => $categories,
            'tags' => $tagsAll,
            'filters' => $request->only(['search']),
        ]);
    }
}
