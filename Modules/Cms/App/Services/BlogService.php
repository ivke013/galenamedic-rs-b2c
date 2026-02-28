<?php

namespace Modules\Cms\App\Services;

use Modules\Catalog\App\Models\UrlRewrite;
use Modules\Catalog\App\Services\UrlRewriteService;
use Modules\Cms\App\Models\BlogCategory;
use Modules\Cms\App\Models\BlogPost;
use Modules\Cms\App\Models\BlogTag;
use Modules\Store\App\Models\Store;

class BlogService
{
    private const POST_PATH_PREFIX = 'blog/';
    private const CATEGORY_PATH_PREFIX = 'blog/kategorija/';
    private const TAG_PATH_PREFIX = 'blog/tag/';

    public function __construct(
        protected UrlRewriteService $urlRewriteService
    ) {}

    public function createPost(array $data): BlogPost
    {
        $post = BlogPost::create(\Illuminate\Support\Arr::except($data, ['categories', 'tags']));
        if (isset($data['categories']) && is_array($data['categories'])) {
            $post->categories()->sync(array_filter(array_map('intval', $data['categories'])));
        }
        if (isset($data['tags']) && is_array($data['tags'])) {
            $post->tags()->sync(array_filter(array_map('intval', $data['tags'])));
        }
        $this->syncPostUrlRewrite($post);
        return $post;
    }

    public function updatePost(BlogPost $post, array $data): array
    {
        $oldSlug = $post->slug;
        $createRedirect = (bool) ($data['create_redirect'] ?? true);
        $updateData = \Illuminate\Support\Arr::except($data, ['categories', 'tags', 'create_redirect']);
        $post->update($updateData);
        if (array_key_exists('categories', $data) && is_array($data['categories'])) {
            $post->categories()->sync(array_filter(array_map('intval', $data['categories'])));
        }
        if (array_key_exists('tags', $data) && is_array($data['tags'])) {
            $post->tags()->sync(array_filter(array_map('intval', $data['tags'])));
        }
        $redirectInfo = $this->syncPostUrlRewrite($post, $oldSlug, $createRedirect);
        return ['post' => $post, 'redirect_info' => $redirectInfo];
    }

    public function deletePost(BlogPost $post): bool
    {
        $this->urlRewriteService->deleteForEntity(UrlRewrite::ENTITY_BLOG_POST, $post->id, null);
        return $post->delete();
    }

    public function syncPostUrlRewrite(BlogPost $post, ?string $oldSlug = null, bool $createRedirect = true): ?array
    {
        $slug = trim($post->slug, '/');
        if ($slug === '') {
            return null;
        }
        $requestPath = self::POST_PATH_PREFIX . $slug;
        $storeIds = $post->store_id
            ? [$post->store_id]
            : Store::active()->pluck('id')->all();
        $oldPath = $oldSlug !== null ? self::POST_PATH_PREFIX . trim($oldSlug, '/') : null;
        $redirectCreated = false;

        foreach ($storeIds as $storeId) {
            if ($oldPath && $oldPath !== $requestPath && $createRedirect) {
                $this->urlRewriteService->createRedirect($oldPath, $requestPath, $storeId, UrlRewrite::REDIRECT_301);
                $redirectCreated = true;
            }
            $this->urlRewriteService->upsert(
                UrlRewrite::ENTITY_BLOG_POST,
                $post->id,
                $requestPath,
                $storeId
            );
        }

        if ($redirectCreated) {
            return [
                'redirect_created' => true,
                'redirect_from' => $oldPath ?? '',
                'redirect_to' => $requestPath,
            ];
        }
        return null;
    }

    public function createCategory(array $data): BlogCategory
    {
        $category = BlogCategory::create($data);
        $this->syncCategoryUrlRewrite($category);
        return $category;
    }

    public function updateCategory(BlogCategory $category, array $data): array
    {
        $oldSlug = $category->slug;
        $createRedirect = (bool) ($data['create_redirect'] ?? true);
        $updateData = \Illuminate\Support\Arr::except($data, ['create_redirect']);
        $category->update($updateData);
        $redirectInfo = $this->syncCategoryUrlRewrite($category, $oldSlug, $createRedirect);
        return ['category' => $category, 'redirect_info' => $redirectInfo];
    }

    public function deleteCategory(BlogCategory $category): bool
    {
        $this->urlRewriteService->deleteForEntity(UrlRewrite::ENTITY_BLOG_CATEGORY, $category->id, null);
        return $category->delete();
    }

    public function syncCategoryUrlRewrite(BlogCategory $category, ?string $oldSlug = null, bool $createRedirect = true): ?array
    {
        $slug = trim($category->slug, '/');
        if ($slug === '') {
            return null;
        }
        $requestPath = self::CATEGORY_PATH_PREFIX . $slug;
        $storeIds = $category->store_id
            ? [$category->store_id]
            : Store::active()->pluck('id')->all();
        $oldPath = $oldSlug !== null ? self::CATEGORY_PATH_PREFIX . trim($oldSlug, '/') : null;
        $redirectCreated = false;

        foreach ($storeIds as $storeId) {
            if ($oldPath && $oldPath !== $requestPath && $createRedirect) {
                $this->urlRewriteService->createRedirect($oldPath, $requestPath, $storeId, UrlRewrite::REDIRECT_301);
                $redirectCreated = true;
            }
            $this->urlRewriteService->upsert(
                UrlRewrite::ENTITY_BLOG_CATEGORY,
                $category->id,
                $requestPath,
                $storeId
            );
        }

        if ($redirectCreated) {
            return [
                'redirect_created' => true,
                'redirect_from' => $oldPath ?? '',
                'redirect_to' => $requestPath,
            ];
        }
        return null;
    }

    public function createTag(array $data): BlogTag
    {
        $tag = BlogTag::create($data);
        $this->syncTagUrlRewrite($tag);
        return $tag;
    }

    public function updateTag(BlogTag $tag, array $data): array
    {
        $oldSlug = $tag->slug;
        $createRedirect = (bool) ($data['create_redirect'] ?? true);
        $updateData = \Illuminate\Support\Arr::except($data, ['create_redirect']);
        $tag->update($updateData);
        $redirectInfo = $this->syncTagUrlRewrite($tag, $oldSlug, $createRedirect);
        return ['tag' => $tag, 'redirect_info' => $redirectInfo];
    }

    public function deleteTag(BlogTag $tag): bool
    {
        $this->urlRewriteService->deleteForEntity(UrlRewrite::ENTITY_TAG, $tag->id, null);
        return $tag->delete();
    }

    public function syncTagUrlRewrite(BlogTag $tag, ?string $oldSlug = null, bool $createRedirect = true): ?array
    {
        $slug = trim($tag->slug, '/');
        if ($slug === '') {
            return null;
        }
        $requestPath = self::TAG_PATH_PREFIX . $slug;
        $storeIds = $tag->store_id
            ? [$tag->store_id]
            : Store::active()->pluck('id')->all();
        $oldPath = $oldSlug !== null ? self::TAG_PATH_PREFIX . trim($oldSlug, '/') : null;
        $redirectCreated = false;

        foreach ($storeIds as $storeId) {
            if ($oldPath && $oldPath !== $requestPath && $createRedirect) {
                $this->urlRewriteService->createRedirect($oldPath, $requestPath, $storeId, UrlRewrite::REDIRECT_301);
                $redirectCreated = true;
            }
            $this->urlRewriteService->upsert(
                UrlRewrite::ENTITY_TAG,
                $tag->id,
                $requestPath,
                $storeId
            );
        }

        if ($redirectCreated) {
            return [
                'redirect_created' => true,
                'redirect_from' => $oldPath ?? '',
                'redirect_to' => $requestPath,
            ];
        }
        return null;
    }

    public function checkSlugAvailable(string $slug, string $entityType, ?int $excludeId, ?int $storeId): bool
    {
        $slug = trim($slug, '/');
        if ($slug === '') {
            return true;
        }

        if ($storeId === null || $storeId <= 0) {
            $store = Store::where('is_active', true)->first();
            $storeId = $store?->id ?? 0;
        }
        if ($storeId <= 0) {
            return true;
        }

        $requestPath = match ($entityType) {
            'post' => self::POST_PATH_PREFIX . $slug,
            'category' => self::CATEGORY_PATH_PREFIX . $slug,
            'tag' => self::TAG_PATH_PREFIX . $slug,
            default => $slug,
        };

        $entityTypeConst = match ($entityType) {
            'post' => UrlRewrite::ENTITY_BLOG_POST,
            'category' => UrlRewrite::ENTITY_BLOG_CATEGORY,
            'tag' => UrlRewrite::ENTITY_TAG,
            default => null,
        };

        return $this->urlRewriteService->isPathAvailable(
            $requestPath,
            $storeId,
            $entityTypeConst,
            $excludeId
        );
    }

    public function findPostById(int $id): ?BlogPost
    {
        return BlogPost::find($id);
    }

    public function findCategoryById(int $id): ?BlogCategory
    {
        return BlogCategory::find($id);
    }

    public function findTagById(int $id): ?BlogTag
    {
        return BlogTag::find($id);
    }
}
