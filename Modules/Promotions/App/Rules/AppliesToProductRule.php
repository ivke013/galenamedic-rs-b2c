<?php

namespace Modules\Promotions\App\Rules;

use Modules\Promotions\App\Contracts\PromotionRuleInterface;

/**
 * AppliesToProductRule
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - Rule za primenu promocije na product
 * - Cart pita Promotions modul: "ima li popusta?"
 * - Catalog nikad ne zna da postoji popust
 * 
 * @package Modules\Promotions\App\Rules
 */
class AppliesToProductRule implements PromotionRuleInterface
{
    /**
     * Rule configuration
     * 
     * @var array
     */
    protected array $config;

    /**
     * AppliesToProductRule constructor
     * 
     * @param array $config Rule configuration
     */
    public function __construct(array $config = [])
    {
        $this->config = $config;
    }

    /**
     * Check if promotion applies to product
     * 
     * @param mixed $context Product context
     * @return bool
     */
    public function appliesTo($context): bool
    {
        // TODO: Implement product rule logic
        // Example: Check if product ID matches
        // Example: Check if product is in specific category
        
        return true; // Placeholder
    }

    /**
     * Get rule type
     * 
     * @return string
     */
    public function getType(): string
    {
        return 'product';
    }
}
