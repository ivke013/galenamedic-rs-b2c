<?php

namespace App\Services\Core;

/**
 * MoneyService - Centralni servis za rad sa novcem
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - Zabranjeno korišćenje float za novac
 * - Sve cene se tretiraju kao integer u najmanjoj jedinici (cents, para, itd.)
 * - Svi moduli (Catalog, Cart, Checkout, Orders, Payments, Shipping) koriste MoneyService
 * 
 * @package App\Services\Core
 */
class MoneyService
{
    /**
     * Currency code (ISO 4217)
     * 
     * @var string
     */
    protected string $currency;

    /**
     * Currency symbol
     * 
     * @var string
     */
    protected string $symbol;

    /**
     * Number of decimal places for the currency
     * 
     * @var int
     */
    protected int $decimals;

    /**
     * MoneyService constructor
     * 
     * @param string $currency Currency code (default: 'RSD')
     * @param string $symbol Currency symbol (default: 'din.')
     * @param int $decimals Number of decimal places (default: 2)
     */
    public function __construct(string $currency = 'RSD', string $symbol = 'din.', int $decimals = 2)
    {
        $this->currency = $currency;
        $this->symbol = $symbol;
        $this->decimals = $decimals;
    }

    /**
     * Convert amount from decimal to integer (smallest unit)
     * 
     * @param float|int|string $amount Amount in decimal format
     * @return int Amount in smallest unit (cents, para, etc.)
     */
    public function toSmallestUnit($amount): int
    {
        // TODO: Implement conversion from decimal to smallest unit
        // Example: 100.50 -> 10050 (for 2 decimals)
        return (int) round((float) $amount * pow(10, $this->decimals));
    }

    /**
     * Convert amount from integer (smallest unit) to decimal
     * 
     * @param int $amount Amount in smallest unit
     * @return float Amount in decimal format
     */
    public function fromSmallestUnit(int $amount): float
    {
        // TODO: Implement conversion from smallest unit to decimal
        // Example: 10050 -> 100.50 (for 2 decimals)
        return $amount / pow(10, $this->decimals);
    }

    /**
     * Calculate VAT (PDV) from amount
     * 
     * @param int $amount Amount in smallest unit
     * @param int $vatRate VAT rate in percentage (e.g., 20 for 20%)
     * @return int VAT amount in smallest unit
     */
    public function calculateVat(int $amount, int $vatRate): int
    {
        // TODO: Implement VAT calculation
        // Formula: amount * vatRate / 100
        return (int) round($amount * $vatRate / 100);
    }

    /**
     * Calculate total with VAT
     * 
     * @param int $amount Amount in smallest unit
     * @param int $vatRate VAT rate in percentage
     * @return int Total amount with VAT in smallest unit
     */
    public function calculateTotalWithVat(int $amount, int $vatRate): int
    {
        // TODO: Implement total with VAT calculation
        return $amount + $this->calculateVat($amount, $vatRate);
    }

    /**
     * Format amount for display
     * 
     * @param int $amount Amount in smallest unit
     * @param bool $includeSymbol Include currency symbol
     * @return string Formatted amount string
     */
    public function format(int $amount, bool $includeSymbol = true): string
    {
        // TODO: Implement formatting
        // Example: 10050 -> "100.50 din." or "100,50 din." (locale dependent)
        $decimal = $this->fromSmallestUnit($amount);
        $formatted = number_format($decimal, $this->decimals, '.', ',');
        
        return $includeSymbol ? $formatted . ' ' . $this->symbol : $formatted;
    }

    /**
     * Add two amounts
     * 
     * @param int $amount1 First amount in smallest unit
     * @param int $amount2 Second amount in smallest unit
     * @return int Sum in smallest unit
     */
    public function add(int $amount1, int $amount2): int
    {
        return $amount1 + $amount2;
    }

    /**
     * Subtract two amounts
     * 
     * @param int $amount1 First amount in smallest unit
     * @param int $amount2 Second amount in smallest unit
     * @return int Difference in smallest unit
     */
    public function subtract(int $amount1, int $amount2): int
    {
        return $amount1 - $amount2;
    }

    /**
     * Multiply amount by quantity
     * 
     * @param int $amount Amount in smallest unit
     * @param int $quantity Quantity
     * @return int Total in smallest unit
     */
    public function multiply(int $amount, int $quantity): int
    {
        return $amount * $quantity;
    }

    /**
     * Get currency code
     * 
     * @return string
     */
    public function getCurrency(): string
    {
        return $this->currency;
    }

    /**
     * Get currency symbol
     * 
     * @return string
     */
    public function getSymbol(): string
    {
        return $this->symbol;
    }

    /**
     * Set currency
     * 
     * @param string $currency Currency code
     * @return self
     */
    public function setCurrency(string $currency): self
    {
        $this->currency = $currency;
        return $this;
    }

    /**
     * Convert currency (skeleton for future implementation)
     * 
     * @param int $amount Amount in smallest unit
     * @param string $fromCurrency Source currency
     * @param string $toCurrency Target currency
     * @return int Converted amount in smallest unit
     */
    public function convertCurrency(int $amount, string $fromCurrency, string $toCurrency): int
    {
        // TODO: Implement currency conversion (Phase 2)
        // This is a skeleton for future currency conversion functionality
        return $amount;
    }
}
