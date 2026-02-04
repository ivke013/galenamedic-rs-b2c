<?php

namespace App\Events\Promotions;

use Modules\Promotions\App\Models\Coupon;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * CouponApplied Event
 * 
 * Emituje se kada se coupon primeni
 * 
 * @package App\Events\Promotions
 */
class CouponApplied
{
    use Dispatchable, SerializesModels;

    /**
     * Coupon instance
     * 
     * @var Coupon
     */
    public Coupon $coupon;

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
     * @param Coupon $coupon Coupon instance
     * @param array $cartData Cart data
     * @param int $discount Discount amount in smallest unit
     */
    public function __construct(Coupon $coupon, array $cartData, int $discount)
    {
        $this->coupon = $coupon;
        $this->cartData = $cartData;
        $this->discount = $discount;
    }
}
