<?php

namespace Modules\Promotions\App\Actions;

use Modules\Promotions\App\Models\Promotion;
use Modules\Promotions\App\Models\Coupon;
use App\Services\Core\MoneyService;

/**
 * PercentageDiscount Action
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - Action za percentage discount
 * - MoneyService integracija (integer-based prices)
 * - Ekstenzibilan sistem za dodavanje novih discount actions
 * 
 * @package Modules\Promotions\App\Actions
 */
class PercentageDiscount
{
    /**
     * MoneyService instance
     * 
     * @var MoneyService
     */
    protected MoneyService $moneyService;

    /**
     * PercentageDiscount constructor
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
     * @param int $percentage Percentage (1-100)
     * @return int Discount amount in smallest unit
     */
    public function calculate(int $amount, int $percentage): int
    {
        return (int) round($amount * $percentage / 100);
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
        if ($promotion->discount_type !== Promotion::DISCOUNT_TYPE_PERCENTAGE) {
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
        if ($coupon->discount_type !== Coupon::DISCOUNT_TYPE_PERCENTAGE) {
            return 0;
        }

        return $this->calculate($amount, $coupon->discount_value);
    }
}
