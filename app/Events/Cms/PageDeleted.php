<?php

namespace App\Events\Cms;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * PageDeleted Event
 * 
 * @package App\Events\Cms
 */
class PageDeleted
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
