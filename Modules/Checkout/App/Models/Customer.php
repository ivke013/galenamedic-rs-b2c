<?php

namespace Modules\Checkout\App\Models;

/**
 * Customer Model - Customer koncept (registrovan ili gost)
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - Customer može biti registrovan korisnik ili gost (guest checkout)
 * - Order čuva snapshot customer podataka
 * - Order ne zavisi od kasnijih promena user profila
 * 
 * NOTE: Ovo je konceptualni model - nema konkretne implementacije
 * Customer podaci se čuvaju kao snapshot u Order modelu
 * 
 * @package Modules\Checkout\App\Models
 */
class Customer
{
    /**
     * Customer data structure (snapshot)
     * 
     * @var array
     */
    public array $data;

    /**
     * Customer constructor
     * 
     * @param array $data Customer data (name, email, phone, etc.)
     */
    public function __construct(array $data)
    {
        $this->data = $data;
    }

    /**
     * Create customer from authenticated user
     * 
     * @param \Modules\UserManager\App\Models\User $user
     * @return self
     */
    public static function fromUser($user): self
    {
        $name = $user->full_name ?? $user->name ?? '';
        return new self([
            'user_id' => $user->id,
            'name' => $name,
            'first_name' => $user->first_name ?? null,
            'last_name' => $user->last_name ?? null,
            'email' => $user->email,
            'phone' => $user->phone ?? null,
        ]);
    }

    /**
     * Create guest customer
     * 
     * @param array $data Customer data
     * @return self
     */
    public static function guest(array $data): self
    {
        $firstName = $data['first_name'] ?? null;
        $lastName = $data['last_name'] ?? null;
        $name = $data['name'] ?? null;
        if (empty($name) && ($firstName || $lastName)) {
            $name = trim(($firstName ?? '') . ' ' . ($lastName ?? ''));
        }
        return new self([
            'user_id' => null,
            'name' => $name,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
        ]);
    }

    /**
     * Check if customer is guest
     * 
     * @return bool
     */
    public function isGuest(): bool
    {
        return $this->data['user_id'] === null;
    }

    /**
     * Get customer data as array (for snapshot storage)
     * 
     * @return array
     */
    public function toArray(): array
    {
        return $this->data;
    }
}
