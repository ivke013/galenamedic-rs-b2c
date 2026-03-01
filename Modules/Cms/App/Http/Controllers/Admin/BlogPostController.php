<?php

namespace Modules\Cms\App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Cms\App\Http\Requests\StoreBlogPostRequest;
use Modules\Cms\App\Http\Requests\UpdateBlogPostRequest;
use Modules\Cms\App\Models\BlogCategory;
use Modules\Cms\App\Models\BlogPost;
use Modules\Cms\App\Models\BlogTag;
use Modules\Cms\App\Services\BlogService;
use Modules\Cms\App\Services\CmsService;
use Modules\Store\App\Models\Store;

class BlogPostController extends Controller
{
    public function __construct(
        protected BlogService $blogService,
        protected CmsService $cmsService
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', BlogPost::class);

        $query = BlogPost::query()->with(['store', 'author', 'categories', 'tags']);

        if ($request->filled('store_id')) {
            $query->where(function ($q) use ($request) {
                $q->where('store_id', $request->store_id)->orWhereNull('store_id');
            });
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('category_id')) {
            $query->whereHas('categories', fn ($q) => $q->where('cms_blog_categories.id', $request->category_id));
        }
        if ($request->filled('tag_id')) {
            $query->whereHas('tags', fn ($q) => $q->where('cms_blog_tags.id', $request->tag_id));
        }
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(fn ($q) => $q->where('title', 'like', "%{$s}%")
                ->orWhere('slug', 'like', "%{$s}%")
                ->orWhere('excerpt', 'like', "%{$s}%"));
        }

        $sort = $request->input('sort', 'updated_at');
        $dir = $request->input('dir', 'desc');
        $query->orderBy($sort, $dir === 'asc' ? 'asc' : 'desc');

        $perPage = min(max((int) $request->input('per_page', 15), 10), 100);
        $posts = $query->paginate($perPage)->withQueryString();
        $stores = Store::query()->where('is_active', true)->orderBy('name')->get();
        $categories = BlogCategory::forStore($request->store_id)->get();
        $tags = BlogTag::forStore($request->store_id)->get();

        return view('cms::admin.blog.posts.index', [
            'posts' => $posts,
            'stores' => $stores,
            'categories' => $categories,
            'tags' => $tags,
            'filters' => $request->only(['store_id', 'status', 'category_id', 'tag_id', 'search', 'per_page', 'sort', 'dir']),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', BlogPost::class);
        $stores = Store::query()->where('is_active', true)->orderBy('name')->get();
        $categories = BlogCategory::forStore(null)->get();
        $tags = BlogTag::forStore(null)->get();
        $users = \Modules\UserManager\App\Models\User::query()->orderBy('name')->get(['id', 'name', 'email']);

        return view('cms::admin.blog.posts.create', [
            'stores' => $stores,
            'categories' => $categories,
            'tags' => $tags,
            'users' => $users,
        ]);
    }

    public function store(StoreBlogPostRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $post = $this->blogService->createPost($validated);

        if ($request->wantsJson() || $request->ajax()) {
            session()->flash('sitemap_tip', true);
            return response()->json([
                'success' => true,
                'message' => __('cms::blog.post_created'),
                'redirect' => route('cms.admin.blog.posts.index'),
            ]);
        }

        return redirect()->route('cms.admin.blog.posts.index')
            ->with('success', __('cms::blog.post_created'))
            ->with('sitemap_tip', true);
    }

    public function edit(BlogPost $post): View
    {
        $this->authorize('update', $post);
        $post->load(['store', 'author', 'categories', 'tags']);
        $stores = Store::query()->where('is_active', true)->orderBy('name')->get();
        $categories = BlogCategory::forStore($post->store_id)->get();
        $tags = BlogTag::forStore($post->store_id)->get();
        $users = \Modules\UserManager\App\Models\User::query()->orderBy('name')->get(['id', 'name', 'email']);

        return view('cms::admin.blog.posts.edit', [
            'post' => $post,
            'stores' => $stores,
            'categories' => $categories,
            'tags' => $tags,
            'users' => $users,
        ]);
    }

    public function update(UpdateBlogPostRequest $request, BlogPost $post): RedirectResponse|JsonResponse
    {
        $result = $this->blogService->updatePost($post, $request->validated());
        $redirectInfo = $result['redirect_info'] ?? null;
        $slugChanged = !empty($redirectInfo);

        if ($request->wantsJson() || $request->ajax()) {
            if ($slugChanged) {
                session()->flash('sitemap_tip', true);
            }
            $payload = [
                'success' => true,
                'message' => __('cms::blog.post_updated'),
                'sitemap_tip' => $slugChanged,
            ];
            if ($redirectInfo) {
                $payload['redirect_created'] = $redirectInfo['redirect_created'];
                $payload['redirect_from'] = $redirectInfo['redirect_from'];
                $payload['redirect_to'] = $redirectInfo['redirect_to'];
            }
            return response()->json($payload);
        }

        $redirect = redirect()->route('cms.admin.blog.posts.index')->with('success', __('cms::blog.post_updated'));
        return $slugChanged ? $redirect->with('sitemap_tip', true) : $redirect;
    }

    public function destroy(BlogPost $post): RedirectResponse
    {
        $this->authorize('delete', $post);
        $this->blogService->deletePost($post);
        return redirect()->route('cms.admin.blog.posts.index')
            ->with('success', __('cms::blog.post_deleted'))
            ->with('sitemap_tip', true);
    }

    public function checkSlug(Request $request): JsonResponse
    {
        $slug = (string) $request->query('slug', '');
        $storeId = $request->query('store_id') ? (int) $request->query('store_id') : null;
        $excludePostId = $request->query('exclude_post_id') ? (int) $request->query('exclude_post_id') : null;

        if ($slug === '') {
            return response()->json(['available' => true]);
        }

        $available = $this->blogService->checkSlugAvailable($slug, 'post', $excludePostId, $storeId);

        return response()->json(['available' => $available]);
    }

    public function preview(BlogPost $post): View
    {
        $this->authorize('view', $post);
        $post->load(['categories', 'tags', 'author']);
        $storeId = function_exists('currentStore') ? (currentStore()?->id ?? null) : null;
        $content = $this->cmsService->renderContent($post->content ?? '', $storeId);
        return view('cms::blog.show', [
            'post' => $post,
            'renderedContent' => $content,
            'isPreview' => true,
        ]);
    }
}
