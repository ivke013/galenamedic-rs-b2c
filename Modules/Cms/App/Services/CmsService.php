<?php

namespace Modules\Cms\App\Services;

use Modules\Catalog\App\Models\UrlRewrite;
use Modules\Catalog\App\Services\UrlRewriteService;
use Modules\Cms\App\Models\Block;
use Modules\Cms\App\Models\Page;
use Modules\Cms\App\Models\PageRevision;
use Modules\Store\App\Models\Store;

class CmsService
{
    public function __construct(
        protected UrlRewriteService $urlRewriteService
    ) {}

    public function findPageBySlug(string $slug, ?int $storeId = null): ?Page
    {
        $slug = trim($slug, '/');
        if ($slug === '') {
            return null;
        }

        $query = Page::query()->where('slug', $slug);

        if ($storeId !== null) {
            $query->where(function ($q) use ($storeId) {
                $q->where('store_id', $storeId)->orWhereNull('store_id');
            });
            $page = $query->orderByRaw('store_id IS NOT NULL DESC')->first();
        } else {
            $page = $query->whereNull('store_id')->first();
        }

        return $page;
    }

    public function findPageById(int $id): ?Page
    {
        return Page::find($id);
    }

    public function createPage(array $data, ?int $createdBy = null): Page
    {
        // #region agent log
        \Log::debug('CmsService::createPage data', [
            'store_id_in_data' => $data['store_id'] ?? 'NOT_SET',
            'store_id_type' => isset($data['store_id']) ? gettype($data['store_id']) : 'N/A',
        ]);
        // #endregion
        $page = Page::create($data);
        $this->recordRevision($page, $createdBy);
        $this->syncPageUrlRewrite($page);
        return $page;
    }

    public function updatePage(Page $page, array $data, ?int $createdBy = null): array
    {
        $oldSlug = $page->slug;
        $createRedirect = (bool) ($data['create_redirect'] ?? true);
        $pageData = \Illuminate\Support\Arr::except($data, ['create_redirect']);
        $page->update($pageData);
        $this->recordRevision($page, $createdBy);
        $redirectInfo = $this->syncPageUrlRewrite($page, $oldSlug, $createRedirect);
        return ['page' => $page, 'redirect_info' => $redirectInfo];
    }

    public function deletePage(Page $page): bool
    {
        $this->urlRewriteService->deleteForEntity(UrlRewrite::ENTITY_CMS_PAGE, $page->id, null);
        return $page->delete();
    }

    protected function recordRevision(Page $page, ?int $createdBy = null): void
    {
        PageRevision::create([
            'cms_page_id' => $page->id,
            'data_json' => $page->only([
                'title', 'slug', 'content', 'status', 'meta_title', 'meta_description',
                'meta_robots', 'canonical_url', 'og_title', 'og_description',
            ]),
            'created_by' => $createdBy ?? auth()->id(),
            'created_at' => now(),
        ]);
    }

    protected function syncPageUrlRewrite(Page $page, ?string $oldSlug = null, bool $createRedirect = true): ?array
    {
        $slug = trim($page->slug, '/');
        if ($slug === '') {
            return null;
        }

        $storeIds = $page->store_id
            ? [$page->store_id]
            : Store::active()->pluck('id')->all();

        $oldPath = $oldSlug !== null ? trim($oldSlug, '/') : null;
        $redirectCreated = false;

        foreach ($storeIds as $storeId) {
            if ($oldPath && $oldPath !== $slug && $createRedirect) {
                $this->urlRewriteService->createRedirect($oldPath, $slug, $storeId, UrlRewrite::REDIRECT_301);
                $redirectCreated = true;
            }
            $this->urlRewriteService->upsert(
                UrlRewrite::ENTITY_CMS_PAGE,
                $page->id,
                $slug,
                $storeId
            );
        }

        if ($redirectCreated) {
            return [
                'redirect_created' => true,
                'redirect_from' => $oldPath ?? '',
                'redirect_to' => $slug,
            ];
        }
        return null;
    }

    public function getBlockByIdentifier(string $identifier, ?int $storeId = null): ?Block
    {
        $query = Block::query()
            ->where('identifier', $identifier)
            ->where('status', Block::STATUS_ENABLED);

        if ($storeId !== null) {
            $block = $query->where(function ($q) use ($storeId) {
                $q->where('store_id', $storeId)->orWhereNull('store_id');
            })->orderByRaw('store_id IS NOT NULL DESC')->first();
        } else {
            $block = $query->whereNull('store_id')->first();
        }

        return $block;
    }

    public function renderContent(string $content, ?int $storeId = null): string
    {
        return preg_replace_callback(
            '/\{\{block:([a-zA-Z0-9_-]+)\}\}/',
            function (array $m) use ($storeId) {
                $block = $this->getBlockByIdentifier($m[1], $storeId);
                return $block ? $block->content : '';
            },
            $content
        );
    }
}
