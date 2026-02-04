<?php

namespace App\Events\Promotions;

use Modules\Promotions\App\Models\Promotion;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * PromotionApplied Event
 * 
 * Emituje se kada se promotion primeni
 * 
 * @package App\Events\Promotions
 */
class PromotionApplied
{
    use Dispatchable, SerializesModels;

    /**
     * Promotion instance
     * 
     * @var Promotion
     */
    public Promotion $promotion;

    /**
     * Cart data
     * 
     * @var array
     */
    public array $cartData;

    /**
     * Discount amount in smallest unit
     * 
     * @var int
     */
    public int $discount;

    /**
     * Create a new event instance.
     * 
     * @param Promotion $promotion Promotion instance
     * @param array $cartData Cart data
     * @param int $discount Discount amount in smallest unit
     */
    public function __construct(Promotion $promotion, array $cartData, int $discount)
    {
        $this->promotion = $promotion;
        $this->cartData = $cartData;
        $this->discount = $discount;
    }
}
