<?php

namespace Modules\Promotions\App\Rules;

use Modules\Promotions\App\Contracts\PromotionRuleInterface;

/**
 * CustomerGroupRule
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - Rule za primenu promocije na osnovu customer grupe
 * - Cart pita Promotions modul: "ima li popusta?"
 * - Catalog nikad ne zna da postoji popust
 * 
 * @package Modules\Promotions\App\Rules
 */
class CustomerGroupRule implements PromotionRuleInterface
{
    /**
     * Rule configuration
     * 
     * @var array
     */
    protected array $config;

    /**
     * CustomerGroupRule constructor
     * 
     * @param array $config Rule configuration (customer_groups array)
     */
    public function __construct(array $config = [])
    {
        $this->config = $config;
    }

    /**
     * Check if promotion applies to customer group
     * 
     * @param mixed $context Cart context (must have 'customer_id' or 'customer_group' key)
     * @return bool
     */
    public function appliesTo($context): bool
    {
        if (!isset($this->config['customer_groups']) || !is_array($this->config['customer_groups'])) {
            return true; // If no groups specified, applies to all
        }

        $customerGroup = $context['customer_group'] ?? null;
        
        if (!$customerGroup) {
            // Try to get from customer_id if available
            if (isset($context['customer_id'])) {
                // TODO: Fetch customer group from customer
                // This is a skeleton - actual implementation would fetch customer group
                return false;
            }
            
            return false;
        }

        return in_array($customerGroup, $this->config['customer_groups']);
    }

    /**
     * Get rule type
     * 
     * @return string
     */
    public function getType(): string
    {
        return 'customer_group';
    }
}
