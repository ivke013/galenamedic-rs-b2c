<?php

namespace Modules\Cart\App\Services;

use App\Services\Core\MoneyService;
use App\Events\Cart\CartUpdated;
use App\Events\Cart\CartItemAdded;
use App\Events\Cart\CartItemRemoved;
use App\Events\Cart\CartCleared;

/**
 * CartService - Session/cookie based cart management
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - Session ili cookie based cart storage
 * - Integracija sa MoneyService za kalkulacije
 * - Emituje evente: CartUpdated, CartItemAdded, CartItemRemoved, CartCleared
 * 
 * @package Modules\Cart\App\Services
 */
class CartService
{
    /**
     * MoneyService instance
     * 
     * @var MoneyService
     */
    protected MoneyService $moneyService;

    /**
     * Cart session key
     * 
     * @var string
     */
    protected string $cartKey = 'cart';

    /**
     * CartService constructor
     * 
     * @param MoneyService $moneyService
     */
    public function __construct(MoneyService $moneyService)
    {
        $this->moneyService = $moneyService;
    }

    /**
     * Get cart contents
     * 
     * @return array Cart items
     */
    public function getCart(): array
    {
        return session()->get($this->cartKey, []);
    }

    /**
     * Add item to cart
     * 
     * @param int $productId Product ID
     * @param int $quantity Quantity
     * @param int $price Price in smallest unit
     * @param int $vatRate VAT rate in percentage
     * @return array Updated cart
     */
    public function addItem(int $productId, int $quantity, int $price, int $vatRate = 0): array
    {
        $cart = $this->getCart();

        // Check if item already exists
        $itemKey = $this->findItemKey($cart, $productId);

        if ($itemKey !== null) {
            // Update quantity
            $cart[$itemKey]['quantity'] += $quantity;
        } else {
            // Add new item
            $cart[] = [
                'product_id' => $productId,
                'quantity' => $quantity,
                'price' => $price,
                'vat_rate' => $vatRate,
            ];
        }

        $this->saveCart($cart);

        event(new CartItemAdded($productId, $quantity));
        event(new CartUpdated($cart));

        return $cart;
    }

    /**
     * Remove item from cart
     * 
     * @param int $productId Product ID
     * @return array Updated cart
     */
    public function removeItem(int $productId): array
    {
        $cart = $this->getCart();
        $itemKey = $this->findItemKey($cart, $productId);

        if ($itemKey !== null) {
            unset($cart[$itemKey]);
            $cart = array_values($cart); // Reindex array
            $this->saveCart($cart);

            event(new CartItemRemoved($productId));
            event(new CartUpdated($cart));
        }

        return $cart;
    }

    /**
     * Update item quantity
     * 
     * @param int $productId Product ID
     * @param int $quantity New quantity
     * @return array Updated cart
     */
    public function updateQuantity(int $productId, int $quantity): array
    {
        $cart = $this->getCart();
        $itemKey = $this->findItemKey($cart, $productId);

        if ($itemKey !== null) {
            if ($quantity <= 0) {
                return $this->removeItem($productId);
            }

            $cart[$itemKey]['quantity'] = $quantity;
            $this->saveCart($cart);

            event(new CartUpdated($cart));
        }

        return $cart;
    }

    /**
     * Clear cart
     * 
     * @return void
     */
    public function clear(): void
    {
        session()->forget($this->cartKey);

        event(new CartCleared());
    }

    /**
     * Get cart total (without VAT)
     * 
     * @return int Total in smallest unit
     */
    public function getSubtotal(): int
    {
        $cart = $this->getCart();
        $subtotal = 0;

        foreach ($cart as $item) {
            $itemTotal = $this->moneyService->multiply($item['price'], $item['quantity']);
            $subtotal = $this->moneyService->add($subtotal, $itemTotal);
        }

        return $subtotal;
    }

    /**
     * Get cart total VAT
     * 
     * @return int Total VAT in smallest unit
     */
    public function getTotalVat(): int
    {
        $cart = $this->getCart();
        $totalVat = 0;

        foreach ($cart as $item) {
            $itemTotal = $this->moneyService->multiply($item['price'], $item['quantity']);
            $itemVat = $this->moneyService->calculateVat($itemTotal, $item['vat_rate'] ?? 0);
            $totalVat = $this->moneyService->add($totalVat, $itemVat);
        }

        return $totalVat;
    }

    /**
     * Get cart total (with VAT)
     * 
     * @return int Total in smallest unit
     */
    public function getTotal(): int
    {
        return $this->moneyService->add($this->getSubtotal(), $this->getTotalVat());
    }

    /**
     * Get cart item count
     * 
     * @return int Total items count
     */
    public function getItemCount(): int
    {
        $cart = $this->getCart();
        $count = 0;

        foreach ($cart as $item) {
            $count += $item['quantity'];
        }

        return $count;
    }

    /**
     * Find item key in cart array
     * 
     * @param array $cart Cart array
     * @param int $productId Product ID
     * @return int|null Item key or null if not found
     */
    protected function findItemKey(array $cart, int $productId): ?int
    {
        foreach ($cart as $key => $item) {
            if ($item['product_id'] === $productId) {
                return $key;
            }
        }

        return null;
    }

    /**
     * Save cart to session
     * 
     * @param array $cart Cart array
     * @return void
     */
    protected function saveCart(array $cart): void
    {
        session()->put($this->cartKey, $cart);
    }
}
