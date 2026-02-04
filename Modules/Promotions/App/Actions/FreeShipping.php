<?php

namespace Modules\Promotions\App\Actions;

use Modules\Promotions\App\Models\Promotion;
use Modules\Promotions\App\Models\Coupon;
use App\Services\Core\MoneyService;

/**
 * FreeShipping Action
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - Action za free shipping discount
 * - MoneyService integracija (integer-based prices)
 * - Ekstenzibilan sistem za dodavanje novih discount actions
 * 
 * @package Modules\Promotions\App\Actions
 */
class FreeShipping
{
    /**
     * MoneyService instance
     * 
     * @var MoneyService
     */
    protected MoneyService $moneyService;

    /**
     * FreeShipping constructor
     * 
     * @param MoneyService $moneyService
     */
    public function __construct(MoneyService $moneyService)
    {
        $this->moneyService = $moneyService;
    }

    /**
     * Calculate shipping discount (full shipping cost)
     * 
     * @param int $shippingCost Shipping cost in smallest unit
     * @return int Discount amount in smallest unit (full shipping cost)
     */
    public function calculate(int $shippingCost): int
    {
        return $shippingCost;
    }

    /**
     * Check if promotion provides free shipping
     * 
     * @param Promotion $promotion Promotion instance
     * @return bool
     */
    public function appliesToPromotion(Promotion $promotion): bool
    {
        // TODO: Check if promotion rule_config includes free_shipping action
        return isset($promotion->rule_config['free_shipping']) && $promotion->rule_config['free_shipping'] === true;
    }

    /**
     * Check if coupon provides free shipping
     * 
     * @param Coupon $coupon Coupon instance
     * @return bool
     */
    public function appliesToCoupon(Coupon $coupon): bool
    {
        // TODO: Check if coupon provides free shipping (could be in metadata)
        return false; // Placeholder
    }
}
