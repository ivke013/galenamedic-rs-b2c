<?php

namespace App\Events\Cms;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * PageUpdated Event
 * 
 * @package App\Events\Cms
 */
class PageUpdated
{
    use Dispatchable, SerializesModels;

    /**
     * Page ID
     * 
     * @var int
     */
    public int $pageId;

    /**
     * Create a new event instance.
     * 
     * @param int $pageId Page ID
     */
    public function __construct(int $pageId)
    {
        $this->pageId = $pageId;
    }
}
