<?php

namespace Modules\Promotions\App\Actions;

use Modules\Promotions\App\Models\Promotion;
use Modules\Promotions\App\Models\Coupon;
use App\Services\Core\MoneyService;

/**
 * FixedAmountDiscount Action
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - Action za fixed amount discount
 * - MoneyService integracija (integer-based prices)
 * - Ekstenzibilan sistem za dodavanje novih discount actions
 * 
 * @package Modules\Promotions\App\Actions
 */
class FixedAmountDiscount
{
    /**
     * MoneyService instance
     * 
     * @var MoneyService
     */
    protected MoneyService $moneyService;

    /**
     * FixedAmountDiscount constructor
     * 
     * @param MoneyService $moneyService
     */
    public function __construct(MoneyService $moneyService)
    {
        $this->moneyService = $moneyService;
    }

    /**
     * Calculate discount amount
     * 
     * @param int $amount Amount in smallest unit
     * @param int $discountAmount Discount amount in smallest unit
     * @return int Discount amount in smallest unit (capped at amount)
     */
    public function calculate(int $amount, int $discountAmount): int
    {
        return min($discountAmount, $amount);
    }

    /**
     * Apply discount from promotion
     * 
     * @param Promotion $promotion Promotion instance
     * @param int $amount Amount in smallest unit
     * @return int Discount amount in smallest unit
     */
    public function applyFromPromotion(Promotion $promotion, int $amount): int
    {
        if ($promotion->discount_type !== Promotion::DISCOUNT_TYPE_FIXED) {
            return 0;
        }

        return $this->calculate($amount, $promotion->discount_value);
    }

    /**
     * Apply discount from coupon
     * 
     * @param Coupon $coupon Coupon instance
     * @param int $amount Amount in smallest unit
     * @return int Discount amount in smallest unit
     */
    public function applyFromCoupon(Coupon $coupon, int $amount): int
    {
        if ($coupon->discount_type !== Coupon::DISCOUNT_TYPE_FIXED) {
            return 0;
        }

        return $this->calculate($amount, $coupon->discount_value);
    }
}
