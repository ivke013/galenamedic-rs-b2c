<?php

namespace App\Events\Catalog;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * CategoryUpdated Event
 * 
 * Emituje se kada se kategorija ažurira
 * 
 * @package App\Events\Catalog
 */
class CategoryUpdated
{
    use Dispatchable, SerializesModels;

    /**
     * Category ID
     * 
     * @var int
     */
    public int $categoryId;

    /**
     * Create a new event instance.
     * 
     * @param int $categoryId Category ID
     */
    public function __construct(int $categoryId)
    {
        $this->categoryId = $categoryId;
    }
}
