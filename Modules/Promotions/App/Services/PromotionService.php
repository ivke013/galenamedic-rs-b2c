<?php

namespace Modules\Promotions\App\Services;

use Modules\Promotions\App\Models\Promotion;
use Modules\Promotions\App\Models\Coupon;
use Modules\Promotions\App\Contracts\PromotionRuleInterface;
use App\Services\Core\MoneyService;
use App\Events\Promotions\PromotionApplied;
use App\Events\Promotions\CouponApplied;
use App\Events\Promotions\CouponRejected;

/**
 * PromotionService - Business logika za promotions
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - Cart pita Promotions modul: "ima li popusta?"
 * - Catalog nikad ne zna da postoji popust
 * - MoneyService integracija (integer-based prices)
 * - Emituje evente: PromotionApplied, CouponApplied, CouponRejected
 * 
 * @package Modules\Promotions\App\Services
 */
class PromotionService
{
    /**
     * MoneyService instance
     * 
     * @var MoneyService
     */
    protected MoneyService $moneyService;

    /**
     * PromotionService constructor
     * 
     * @param MoneyService $moneyService
     */
    public function __construct(MoneyService $moneyService)
    {
        $this->moneyService = $moneyService;
    }

    /**
     * Check if there are applicable promotions for cart
     * 
     * ARHITEKTONSKI PRINCIPI:
     * - Cart pita Promotions modul: "ima li popusta?"
     * - Catalog nikad ne zna da postoji popust
     * 
     * @param array $cartData Cart data (items, total, etc.)
     * @return array Array of applicable promotions with discount amounts
     */
    public function getApplicablePromotions(array $cartData): array
    {
        $applicablePromotions = [];

        $promotions = Promotion::where('status', Promotion::STATUS_ACTIVE)
            ->where(function ($query) {
                $query->whereNull('starts_at')
                    ->orWhere('starts_at', '<=', now());
            })
            ->where(function ($query) {
                $query->whereNull('ends_at')
                    ->orWhere('ends_at', '>=', now());
            })
            ->get();

        foreach ($promotions as $promotion) {
            $rule = $this->getRuleForPromotion($promotion);
            
            if ($rule && $rule->appliesTo($cartData)) {
                // Use Actions system for discount calculation
                $discount = $this->calculateDiscount($promotion, $cartData['total'] ?? 0);
                
                $applicablePromotions[] = [
                    'promotion' => $promotion,
                    'discount' => $discount,
                ];

                event(new PromotionApplied($promotion, $cartData, $discount));
            }
        }

        return $applicablePromotions;
    }

    /**
     * Apply coupon code
     * 
     * @param string $code Coupon code
     * @param array $cartData Cart data
     * @return array|false Coupon data or false if invalid
     */
    public function applyCoupon(string $code, array $cartData)
    {
        $coupon = Coupon::where('code', $code)->first();

        if (!$coupon) {
            event(new CouponRejected($code, 'Coupon not found'));
            return false;
        }

        if (!$coupon->isActive()) {
            event(new CouponRejected($coupon, 'Coupon is not active'));
            return false;
        }

        // Check minimum purchase amount
        if ($coupon->min_purchase_amount && ($cartData['total'] ?? 0) < $coupon->min_purchase_amount) {
            event(new CouponRejected($coupon, 'Minimum purchase amount not met'));
            return false;
        }

        // Use Actions system for discount calculation
        $discount = $this->calculateCouponDiscount($coupon, $cartData['total'] ?? 0);
        
        $coupon->incrementUsage();

        event(new CouponApplied($coupon, $cartData, $discount));

        return [
            'coupon' => $coupon,
            'discount' => $discount,
        ];
    }

    /**
     * Get rule instance for promotion
     * 
     * @param Promotion $promotion Promotion instance
     * @return PromotionRuleInterface|null
     */
    protected function getRuleForPromotion(Promotion $promotion): ?PromotionRuleInterface
    {
        $ruleType = $promotion->rule_type;
        $ruleConfig = $promotion->rule_config ?? [];

        switch ($ruleType) {
            case 'cart':
                return new \Modules\Promotions\App\Rules\AppliesToCartRule($ruleConfig);
            case 'product':
                return new \Modules\Promotions\App\Rules\AppliesToProductRule($ruleConfig);
            case 'min_cart_total':
                return new \Modules\Promotions\App\Rules\MinCartTotalRule($ruleConfig);
            case 'customer_group':
                return new \Modules\Promotions\App\Rules\CustomerGroupRule($ruleConfig);
            default:
                return null;
        }
    }

    /**
     * Calculate discount using Actions system
     * 
     * @param Promotion $promotion Promotion instance
     * @param int $amount Amount in smallest unit
     * @return int Discount amount in smallest unit
     */
    protected function calculateDiscount(Promotion $promotion, int $amount): int
    {
        $action = $this->getDiscountAction($promotion->discount_type);
        
        if ($action && method_exists($action, 'applyFromPromotion')) {
            return $action->applyFromPromotion($promotion, $amount);
        }

        // Fallback to model's calculateDiscount method
        return $promotion->calculateDiscount($amount);
    }

    /**
     * Calculate coupon discount using Actions system
     * 
     * @param Coupon $coupon Coupon instance
     * @param int $amount Amount in smallest unit
     * @return int Discount amount in smallest unit
     */
    protected function calculateCouponDiscount(Coupon $coupon, int $amount): int
    {
        $action = $this->getDiscountAction($coupon->discount_type);
        
        if ($action && method_exists($action, 'applyFromCoupon')) {
            return $action->applyFromCoupon($coupon, $amount);
        }

        // Fallback to model's calculateDiscount method
        return $coupon->calculateDiscount($amount);
    }

    /**
     * Get discount action instance
     * 
     * @param string $actionType Action type (percentage, fixed, free_shipping)
     * @return object|null Action instance
     */
    protected function getDiscountAction(string $actionType)
    {
        switch ($actionType) {
            case 'percentage':
                return new \Modules\Promotions\App\Actions\PercentageDiscount($this->moneyService);
            case 'fixed':
                return new \Modules\Promotions\App\Actions\FixedAmountDiscount($this->moneyService);
            case 'free_shipping':
                return new \Modules\Promotions\App\Actions\FreeShipping($this->moneyService);
            default:
                return null;
        }
    }
}
