<?php

namespace Modules\Promotions\App\Rules;

use Modules\Promotions\App\Contracts\PromotionRuleInterface;

/**
 * MinCartTotalRule
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - Rule za primenu promocije na osnovu minimalne vrednosti korpe
 * - MoneyService integracija (integer-based prices)
 * - Cart pita Promotions modul: "ima li popusta?"
 * - Catalog nikad ne zna da postoji popust
 * 
 * @package Modules\Promotions\App\Rules
 */
class MinCartTotalRule implements PromotionRuleInterface
{
    /**
     * Rule configuration
     * 
     * @var array
     */
    protected array $config;

    /**
     * MinCartTotalRule constructor
     * 
     * @param array $config Rule configuration (min_total in smallest unit)
     */
    public function __construct(array $config = [])
    {
        $this->config = $config;
    }

    /**
     * Check if promotion applies to cart based on minimum total
     * 
     * @param mixed $context Cart context (must have 'total' key)
     * @return bool
     */
    public function appliesTo($context): bool
    {
        if (!isset($context['total']) || !isset($this->config['min_total'])) {
            return false;
        }

        $cartTotal = $context['total'];
        $minTotal = $this->config['min_total'];

        return $cartTotal >= $minTotal;
    }

    /**
     * Get rule type
     * 
     * @return string
     */
    public function getType(): string
    {
        return 'min_cart_total';
    }
}
