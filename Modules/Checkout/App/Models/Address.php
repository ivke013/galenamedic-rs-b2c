<?php

namespace Modules\Checkout\App\Models;

/**
 * Address Model - Address koncept (billing / shipping)
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - Address može biti billing ili shipping
 * - Order čuva snapshot address podataka
 * - Order ne zavisi od kasnijih promena user profila
 * 
 * NOTE: Ovo je konceptualni model - nema konkretne implementacije
 * Address podaci se čuvaju kao snapshot u Order modelu
 * 
 * @package Modules\Checkout\App\Models
 */
class Address
{
    /**
     * Address type (billing or shipping)
     * 
     * @var string
     */
    public string $type;

    /**
     * Address data structure (snapshot)
     * 
     * @var array
     */
    public array $data;

    /**
     * Address constructor
     * 
     * @param string $type Address type (billing or shipping)
     * @param array $data Address data
     */
    public function __construct(string $type, array $data)
    {
        $this->type = $type;
        $this->data = $data;
    }

    /**
     * Create billing address
     * 
     * @param array $data Address data
     * @return self
     */
    public static function billing(array $data): self
    {
        return new self('billing', $data);
    }

    /**
     * Create shipping address
     * 
     * @param array $data Address data
     * @return self
     */
    public static function shipping(array $data): self
    {
        return new self('shipping', $data);
    }

    /**
     * Get address data as array (for snapshot storage)
     * 
     * @return array
     */
    public function toArray(): array
    {
        return [
            'type' => $this->type,
            'data' => $this->data,
        ];
    }
}
