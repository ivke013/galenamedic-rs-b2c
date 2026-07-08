<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Services\Core\MoneyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Cart\App\Services\CartService;
use Modules\Catalog\App\Models\Product;
use Modules\Customer\App\Models\Customer;
use Modules\Customer\App\Services\CustomerService;

class AccountWishlistController extends Controller
{
    public function __construct(
        protected CartService $cartService,
        protected MoneyService $moneyService
    ) {
        $this->middleware(['auth']);
    }

    public function index(Request $request): View|RedirectResponse
    {
        $customer = $this->getOrCreateCustomer($request->user());
        $items = $customer->wishlistItems()->with('product.media')->get();

        $wishlistRows = [];
        foreach ($items as $item) {
            $product = $item->product;
            if (! $product) {
                continue;
            }
            $price = $this->getProductPrice($product);
            $priceFormatted = $this->moneyService->format($this->moneyService->toSmallestUnit((float) $price));
            $originalPrice = (float) ($product->price ?? 0);
            $hasDiscount = $product->special_price && (float) $product->special_price < $originalPrice;
            $originalFormatted = $originalPrice > 0 ? $this->moneyService->format($this->moneyService->toSmallestUnit($originalPrice)) : null;

            $wishlistRows[] = [
                'item' => $item,
                'product' => $product,
                'price' => $price,
                'price_formatted' => $priceFormatted,
                'original_price_formatted' => $hasDiscount ? $originalFormatted : null,
                'stock_status' => $product->stock_status ?? 'available',
                'in_stock' => ($product->stock_status ?? '') !== 'out_of_stock',
            ];
        }

        return \Illuminate\Support\Facades\View::first([
            'theme::account.wishlist.index',
            'account.wishlist.index',
        ], [
            'customer' => $customer,
            'wishlistRows' => $wishlistRows,
        ]);
    }

    /**
     * Wishlist sidebar fragment for drawer (AJAX).
     */
    public function sidebar(Request $request): View
    {
        $customer = $this->getOrCreateCustomer($request->user());
        $items = $customer->wishlistItems()->with('product.media')->get();

        $wishlistRows = [];
        foreach ($items as $item) {
            $product = $item->product;
            if (! $product) {
                continue;
            }
            $price = $this->getProductPrice($product);
            $priceFormatted = $this->moneyService->format($this->moneyService->toSmallestUnit((float) $price));
            $productUrl = $product->getStorefrontPath() ? url('/'.ltrim($product->getStorefrontPath(), '/')) : route('storefront.url', ['path' => 'product/'.($product->getSlug() ?: $product->id)]);
            $imageUrl = $product->getImageUrl();

            $wishlistRows[] = [
                'item' => $item,
                'product' => $product,
                'product_url' => $productUrl,
                'product_image' => $imageUrl,
                'product_name' => $product->getName(),
                'price_formatted' => $priceFormatted,
            ];
        }

        $itemCount = count($wishlistRows);

        return \Illuminate\Support\Facades\View::first([
            'theme::partials.wishlist-sidebar-content',
            'account.wishlist.partials.wishlist-sidebar-content',
        ], compact('wishlistRows', 'itemCount'));
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $this->ensureStorefrontLocale($request);
        $request->validate(['product_id' => 'required|integer|exists:products,id']);

        $customer = $this->getOrCreateCustomer($request->user());
        $productId = (int) $request->product_id;

        $exists = $customer->wishlistItems()->where('product_id', $productId)->exists();
        if (! $exists) {
            $customer->wishlistItems()->create(['product_id' => $productId]);
        }

        $message = app()->getLocale() === 'sr' ? 'Proizvod je dodat u listu želja.' : 'Product added to wishlist.';
        $wishlistItemCount = $customer->wishlistItems()->count();
        $locale = app()->getLocale();
        $wishlistCountLabel = $locale === 'sr' ? $wishlistItemCount.' stavki' : $wishlistItemCount.' items';
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'wishlist_url' => route('account.wishlist.index'),
                'wishlist_item_count' => $wishlistItemCount,
                'wishlist_count_label' => $wishlistCountLabel,
            ]);
        }

        return redirect()->back()->with('success', $message);
    }

    public function destroy(Request $request, int $productId): RedirectResponse
    {
        $this->ensureStorefrontLocale($request);
        $customer = $this->getOrCreateCustomer($request->user());
        $customer->wishlistItems()->where('product_id', $productId)->delete();

        $message = 'Proizvod je uklonjen iz liste želja.';

        return redirect()->back()->with('success', $message);
    }

    public function addToCart(Request $request): RedirectResponse
    {
        $this->ensureStorefrontLocale($request);
        $request->validate([
            'items' => 'required|array',
            'items.*.product_id' => 'required|integer',
            'items.*.quantity' => 'nullable|integer|min:1',
        ]);

        $customer = $this->getOrCreateCustomer($request->user());
        $added = 0;

        foreach ($request->items as $row) {
            $productId = (int) $row['product_id'];
            $qty = (int) ($row['quantity'] ?? 1);
            if ($qty < 1) {
                $qty = 1;
            }

            $inWishlist = $customer->wishlistItems()->where('product_id', $productId)->exists();
            if (! $inWishlist) {
                continue;
            }

            $product = Product::find($productId);
            if (! $product || ! $product->enabled) {
                continue;
            }

            $price = $this->getProductPrice($product);
            $priceSmallest = $this->moneyService->toSmallestUnit((float) $price);
            $vatRate = (int) ($product->vat_rate ?? 0);

            $this->cartService->addItem(
                $productId,
                $qty,
                $priceSmallest,
                $vatRate,
                null,
                $product->type ?? 'simple',
                null
            );
            $added++;
        }

        if ($added > 0) {
            $message = $added === 1
                ? '1 proizvod je dodat u korpu.'
                : "{$added} proizvoda je dodato u korpu.";

            return redirect()->route('cart.index')->with('success', $message);
        }

        return redirect()->back()->with('info', 'Nijedan proizvod nije dodat.');
    }

    protected function getOrCreateCustomer($user): Customer
    {
        if (class_exists(CustomerService::class)) {
            return app(CustomerService::class)->findOrCreateFromUser($user);
        }
        $customer = Customer::where('user_id', $user->id)->first();
        if (! $customer) {
            $customer = Customer::fromUser($user);
        }

        return $customer;
    }

    protected function getProductPrice(Product $product): float
    {
        $price = (float) ($product->price ?? 0);
        $special = $product->special_price ? (float) $product->special_price : null;
        if ($special !== null && $special < $price) {
            return $special;
        }

        return $price;
    }
}
