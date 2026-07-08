<?php

namespace App\Services;

use App\Services\Core\MoneyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Models\ProductVariant;

/**
 * Token-based cart storage for API (cross-domain Vue frontend).
 * Uses X-Cart-Token header; cart stored in cache.
 */
class ApiCartService
{
    private const CACHE_PREFIX = 'cart:api:';

    private const CACHE_TTL = 60 * 60 * 24 * 7; // 7 days

    public function __construct(
        protected MoneyService $moneyService
    ) {}

    public function getCart(Request $request): array
    {
        $token = $this->getOrCreateToken($request);

        return Cache::get(self::CACHE_PREFIX.$token, []);
    }

    public function getOrCreateToken(Request $request): string
    {
        $token = $request->header('X-Cart-Token');
        if ($token && strlen($token) >= 16) {
            return $token;
        }
        // Reuse token generated earlier in same request (e.g. in addItem)
        $token = $request->attributes->get('api_cart_token');
        if ($token) {
            return $token;
        }
        $token = bin2hex(random_bytes(16));
        $request->attributes->set('api_cart_token', $token);

        return $token;
    }

    public function saveCart(Request $request, array $cart): void
    {
        $token = $this->getOrCreateToken($request);
        Cache::put(self::CACHE_PREFIX.$token, $cart, self::CACHE_TTL);
    }

    public function addItem(Request $request, int $productId, int $quantity, int $price, int $vatRate = 0, ?int $productVariantId = null, ?string $productType = null, ?array $bundleSelections = null): array
    {
        $token = $this->getOrCreateToken($request);
        $cart = Cache::get(self::CACHE_PREFIX.$token, []);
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
            if ($productType) {
                $newItem['product_type'] = $productType;
            }
            if ($bundleSelections) {
                $newItem['bundle_selections'] = $bundleSelections;
            }
            $cart[] = $newItem;
        }

        Cache::put(self::CACHE_PREFIX.$token, $cart, self::CACHE_TTL);

        return $cart;
    }

    public function updateQuantity(Request $request, int $productId, int $quantity, ?int $productVariantId = null, ?array $bundleSelections = null): array
    {
        $token = $this->getOrCreateToken($request);
        $cart = Cache::get(self::CACHE_PREFIX.$token, []);
        $itemKey = $this->findItemKey($cart, $productId, $productVariantId, $bundleSelections);

        if ($itemKey !== null) {
            if ($quantity <= 0) {
                return $this->removeItem($request, $productId, $productVariantId, $bundleSelections);
            }
            $cart[$itemKey]['quantity'] = $quantity;
            Cache::put(self::CACHE_PREFIX.$token, $cart, self::CACHE_TTL);
        }

        return $cart;
    }

    public function removeItem(Request $request, int $productId, ?int $productVariantId = null, ?array $bundleSelections = null): array
    {
        $token = $this->getOrCreateToken($request);
        $cart = Cache::get(self::CACHE_PREFIX.$token, []);
        $itemKey = $this->findItemKey($cart, $productId, $productVariantId, $bundleSelections);

        if ($itemKey !== null) {
            unset($cart[$itemKey]);
            $cart = array_values($cart);
            Cache::put(self::CACHE_PREFIX.$token, $cart, self::CACHE_TTL);
        }

        return $cart;
    }

    public function clear(Request $request): void
    {
        $this->saveCart($request, []);
    }

    public function enrichCartItems(array $cart): array
    {
        $items = [];
        foreach ($cart as $idx => $item) {
            $productId = (int) ($item['product_id'] ?? 0);
            $product = $productId ? Product::find($productId) : null;
            $name = $product ? $product->getName() : ('#'.$productId);
            $price = (int) ($item['price'] ?? 0);
            $qty = (int) ($item['quantity'] ?? 1);
            $row = array_merge($item, [
                'index' => $idx,
                'product_name' => $name,
                'price_formatted' => $this->moneyService->format($price),
                'line_total_formatted' => $this->moneyService->format($price * $qty),
            ]);
            $selections = $item['bundle_selections'] ?? null;
            if ($selections && is_array($selections)) {
                $children = [];
                foreach ($selections as $sel) {
                    $childId = (int) ($sel['product_id'] ?? 0);
                    $variantId = isset($sel['product_variant_id']) ? (int) $sel['product_variant_id'] : null;
                    $qtySel = (int) ($sel['qty'] ?? 1);
                    $childProduct = $childId ? Product::find($childId) : null;
                    $baseName = $childProduct ? $childProduct->getName() : ('#'.$childId);
                    if ($variantId && $childProduct) {
                        $variant = ProductVariant::find($variantId);
                        $children[] = ['name' => $variant ? ($baseName.' — '.$variant->sku) : $baseName, 'qty' => $qtySel];
                    } else {
                        $children[] = ['name' => $baseName, 'qty' => $qtySel];
                    }
                }
                $row['bundle_children'] = $children;
            } else {
                $row['bundle_children'] = [];
            }
            $items[] = $row;
        }

        return $items;
    }

    public function getSubtotal(array $cart): int
    {
        $subtotal = 0;
        foreach ($cart as $item) {
            $subtotal = $this->moneyService->add($subtotal, $this->moneyService->multiply($item['price'] ?? 0, $item['quantity'] ?? 1));
        }

        return $subtotal;
    }

    public function getTotalVat(array $cart): int
    {
        $totalVat = 0;
        foreach ($cart as $item) {
            $itemTotal = $this->moneyService->multiply($item['price'] ?? 0, $item['quantity'] ?? 1);
            $totalVat = $this->moneyService->add($totalVat, $this->moneyService->calculateVat($itemTotal, $item['vat_rate'] ?? 0));
        }

        return $totalVat;
    }

    public function getTotal(array $cart): int
    {
        return $this->moneyService->add($this->getSubtotal($cart), $this->getTotalVat($cart));
    }

    public function getItemCount(array $cart): int
    {
        return array_sum(array_column($cart, 'quantity'));
    }

    private function findItemKey(array $cart, int $productId, ?int $productVariantId = null, ?array $bundleSelections = null): ?int
    {
        $bundleJson = $bundleSelections !== null ? json_encode($bundleSelections) : null;
        foreach ($cart as $key => $item) {
            $matchProduct = (int) ($item['product_id'] ?? 0) === $productId;
            $matchVariant = ($item['product_variant_id'] ?? null) == $productVariantId;
            $itemBundle = $item['bundle_selections'] ?? null;
            $itemBundleJson = $itemBundle !== null ? json_encode($itemBundle) : null;
            if ($matchProduct && $matchVariant && $itemBundleJson === $bundleJson) {
                return $key;
            }
        }

        return null;
    }
}
