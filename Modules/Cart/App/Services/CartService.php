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
     * @param int $productId Product ID (parent for configurable)
     * @param int $quantity Quantity
     * @param int $price Price in smallest unit
     * @param int $vatRate VAT rate in percentage
     * @param int|null $productVariantId Product variant ID (for configurable)
     * @param string|null $productType Product type (e.g. 'simple', 'virtual', 'bundle') for shipping logic
     * @param array|null $bundleSelections For bundle: [['option_id'=>n,'product_id'=>n,'qty'=>n],...]
     * @return array Updated cart
     */
    public function addItem(int $productId, int $quantity, int $price, int $vatRate = 0, ?int $productVariantId = null, ?string $productType = null, ?array $bundleSelections = null): array
    {
        $cart = $this->getCart();

        $itemKey = $this->findItemKey($cart, $productId, $productVariantId, $bundleSelections);

        if ($itemKey !== null) {
            $cart[$itemKey]['quantity'] += $quantity;
        } else {
            $newItem = [
                'product_id' => $productId,
                'product_variant_id' => $productVariantId,
                'quantity' => $quantity,
                'price' => $price,
                'vat_rate' => $vatRate,
            ];
            if ($productType !== null && $productType !== '') {
                $newItem['product_type'] = $productType;
            }
            if ($bundleSelections !== null && $bundleSelections !== []) {
                $newItem['bundle_selections'] = $bundleSelections;
            }
            $cart[] = $newItem;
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
     * @param int|null $productVariantId Product variant ID
     * @return array Updated cart
     */
    public function removeItem(int $productId, ?int $productVariantId = null, ?array $bundleSelections = null): array
    {
        $cart = $this->getCart();
        $itemKey = $this->findItemKey($cart, $productId, $productVariantId, $bundleSelections);

        if ($itemKey !== null) {
            unset($cart[$itemKey]);
            $cart = array_values($cart);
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
     * @param int|null $productVariantId Product variant ID
     * @return array Updated cart
     */
    public function updateQuantity(int $productId, int $quantity, ?int $productVariantId = null, ?array $bundleSelections = null): array
    {
        $cart = $this->getCart();
        $itemKey = $this->findItemKey($cart, $productId, $productVariantId, $bundleSelections);

        if ($itemKey !== null) {
            if ($quantity <= 0) {
                return $this->removeItem($productId, $productVariantId, $bundleSelections);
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
     * Whether the cart contains only virtual products (no physical shipping needed).
     * Items without product_type are treated as requiring shipping (backward compatibility).
     *
     * @return bool
     */
    public function cartHasOnlyVirtualItems(): bool
    {
        $cart = $this->getCart();
        if (empty($cart)) {
            return false;
        }
        foreach ($cart as $item) {
            $type = $item['product_type'] ?? null;
            if ($type !== 'virtual') {
                return false;
            }
        }
        return true;
    }

    /**
     * Find item key in cart array
     *
     * @param array $cart Cart array
     * @param int $productId Product ID
     * @param int|null $productVariantId Product variant ID
     * @param array|null $bundleSelections Bundle selections (for bundle products)
     * @return int|null Item key or null if not found
     */
    protected function findItemKey(array $cart, int $productId, ?int $productVariantId = null, ?array $bundleSelections = null): ?int
    {
        $bundleJson = $bundleSelections !== null ? json_encode($bundleSelections) : null;
        foreach ($cart as $key => $item) {
            $matchProduct = (int) ($item['product_id'] ?? 0) === $productId;
            $matchVariant = ($item['product_variant_id'] ?? null) == $productVariantId;
            $itemBundle = $item['bundle_selections'] ?? null;
            $itemBundleJson = $itemBundle !== null ? json_encode($itemBundle) : null;
            $matchBundle = $itemBundleJson === $bundleJson;
            if ($matchProduct && $matchVariant && $matchBundle) {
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
