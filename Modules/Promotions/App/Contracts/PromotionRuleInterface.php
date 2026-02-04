<?php

namespace Modules\Promotions\App\Contracts;

/**
 * PromotionRuleInterface
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - Interface za promotion rules
 * - Ekstenzibilan sistem za dodavanje novih rule tipova
 * - Catalog nikad ne zna da postoji popust
 * 
 * @package Modules\Promotions\App\Contracts
 */
interface PromotionRuleInterface
{
    /**
     * Check if promotion applies to the given context
     * 
     * @param mixed $context Context data (cart, product, etc.)
     * @return bool
     */
    public function appliesTo($context): bool;

    /**
     * Get rule type
     * 
     * @return string
     */
    public function getType(): string;
}
