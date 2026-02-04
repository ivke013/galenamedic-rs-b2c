<?php

namespace App\Events\Promotions;

use Modules\Promotions\App\Models\Coupon;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * CouponRejected Event
 * 
 * Emituje se kada se coupon odbije
 * 
 * @package App\Events\Promotions
 */
class CouponRejected
{
    use Dispatchable, SerializesModels;

    /**
     * Coupon instance or code string
     * 
     * @var Coupon|string
     */
    public $coupon;

    /**
     * Rejection reason
     * 
     * @var string
     */
    public string $reason;

    /**
     * Create a new event instance.
     * 
     * @param Coupon|string $coupon Coupon instance or code string
     * @param string $reason Rejection reason
     */
    public function __construct($coupon, string $reason)
    {
        $this->coupon = $coupon;
        $this->reason = $reason;
    }
}
