<?php

namespace Modules\Cms\App\Services;

use Modules\Cms\App\Models\Page;
use App\Events\Cms\PageCreated;
use App\Events\Cms\PageUpdated;
use App\Events\Cms\PageDeleted;

/**
 * PageService - Business logika za CMS stranice
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - Emituje evente: PageCreated, PageUpdated, PageDeleted
 * - Translatable content handling
 * - SEO support
 * 
 * @package Modules\Cms\App\Services
 */
class PageService
{
    /**
     * Create a new page
     * 
     * @param array $data Page data
     * @return Page
     */
    public function create(array $data): Page
    {
        $page = Page::create($data);

        event(new PageCreated($page->id));

        return $page;
    }

    /**
     * Update page
     * 
     * @param Page $page Page instance
     * @param array $data Page data
     * @return Page
     */
    public function update(Page $page, array $data): Page
    {
        $page->update($data);

        event(new PageUpdated($page->id));

        return $page;
    }

    /**
     * Delete page
     * 
     * @param Page $page Page instance
     * @return bool
     */
    public function delete(Page $page): bool
    {
        $pageId = $page->id;
        $deleted = $page->delete();

        if ($deleted) {
            event(new PageDeleted($pageId));
        }

        return $deleted;
    }
}
