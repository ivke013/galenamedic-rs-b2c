<?php

namespace App\Events\Catalog;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * ProductDeleted Event
 * 
 * Emituje se kada se proizvod obriše
 * 
 * @package App\Events\Catalog
 */
class ProductDeleted
{
    use Dispatchable, SerializesModels;

    /**
     * Product ID
     * 
     * @var int
     */
    public int $productId;

    /**
     * Create a new event instance.
     * 
     * @param int $productId Product ID
     */
    public function __construct(int $productId)
    {
        $this->productId = $productId;
    }
}
