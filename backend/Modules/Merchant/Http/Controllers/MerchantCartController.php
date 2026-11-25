<?php

namespace Modules\Merchant\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Merchant\Entities\MerchantCart;
use Modules\Merchant\Entities\MerchantCartItem;
use Modules\Merchant\Services\MerchantPricingService;
use Modules\Products\Entities\Product;

class MerchantCartController extends Controller
{
    public function __construct(private MerchantPricingService $pricing) {}

    public function index(Request $request): JsonResponse
    {
        $cart = MerchantCart::where('user_id', $request->user()->getKey())
            ->where('status', 'active')
            ->with('items.product')
            ->first();

        if (! $cart) {
            return response()->json(['message' => 'Cart', 'data' => [], 'meta' => ['total' => 0.0, 'items' => 0]]);
        }

        $total = 0.0;
        foreach ($cart->items as $item) {
            $total += (float) $item->line_total;
        }

        return response()->json([
            'message' => 'Bulk cart',
            'data' => [
                'cart_id' => $cart->getKey(),
                'status' => $cart->status,
                'expires_at' => $cart->expires_at,
                'items' => $cart->items->map(function ($item) {
                    return [
                        'id' => $item->getKey(),
                        'product_id' => $item->product_id,
                        'name' => optional($item->product)->name,
                        'image_url' => optional($item->product)->image_url,
                        'quantity' => (int) $item->quantity,
                        'unit_price' => (float) $item->unit_price,
                        'line_total' => (float) $item->line_total,
                    ];
                })->values()->all(),
            ],
            'meta' => ['total' => round($total, 2), 'items' => $cart->items->count()],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'string', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $product = Product::find($data['product_id']);
        if (! $product || ! $product->is_active || is_null($product->approved_at)) {
            return response()->json(['message' => 'Product is not available for purchase'], 422);
        }
        if ((int) $product->stock_quantity < (int) $data['quantity']) {
            return response()->json(['message' => 'Insufficient stock'], 422);
        }

        $pricingGroup = $this->pricing->pricingGroupForUser((string) $request->user()->getKey());

        $cart = MerchantCart::firstOrCreate(
            ['user_id' => $request->user()->getKey(), 'status' => 'active'],
            ['expires_at' => now()->addDays(7)],
        );

        $existing = $cart->items()->where('product_id', $data['product_id'])->first();
        $quantity = (int) $data['quantity'] + (int) ($existing ? $existing->quantity : 0);
        if ((int) $product->stock_quantity < $quantity) {
            return response()->json(['message' => 'Insufficient stock for combined quantity'], 422);
        }
        // Tiers are quantity-based: price the combined line, not the delta.
        $unitPrice = $this->pricing->unitPrice($product, $quantity, $pricingGroup);
        $lineTotal = round($unitPrice * $quantity, 2);

        if ($existing) {
            $existing->update(['quantity' => $quantity, 'unit_price' => $unitPrice, 'line_total' => $lineTotal]);
            $item = $existing->fresh();
        } else {
            $item = MerchantCartItem::create([
                'cart_id' => $cart->getKey(),
                'product_id' => $data['product_id'],
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'line_total' => $lineTotal,
            ]);
        }

        return response()->json(['message' => 'Added to bulk cart', 'data' => $item->fresh('product')], 201);
    }

    public function update(Request $request, string $item): JsonResponse
    {
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $cartItem = MerchantCartItem::where('id', $item)
            ->whereHas('cart', function ($q) use ($request) {
                $q->where('user_id', $request->user()->getKey())->where('status', 'active');
            })
            ->with('cart.items.product')
            ->first();
        if (! $cartItem) {
            return response()->json(['message' => 'Cart item not found'], 404);
        }

        $product = $cartItem->product;
        if ((int) $product->stock_quantity < (int) $data['quantity']) {
            return response()->json(['message' => 'Insufficient stock'], 422);
        }

        $quantity = (int) $data['quantity'];
        $pricingGroup = $this->pricing->pricingGroupForUser((string) $request->user()->getKey());
        $unitPrice = $product
            ? $this->pricing->unitPrice($product, $quantity, $pricingGroup)
            : (float) $cartItem->unit_price;
        $cartItem->update([
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'line_total' => round($unitPrice * $quantity, 2),
        ]);

        return response()->json(['message' => 'Cart updated', 'data' => $cartItem->fresh()]);
    }

    public function destroy(Request $request, string $item): JsonResponse
    {
        $deleted = MerchantCartItem::where('id', $item)
            ->whereHas('cart', function ($q) use ($request) {
                $q->where('user_id', $request->user()->getKey())->where('status', 'active');
            })
            ->delete();
        if (! $deleted) {
            return response()->json(['message' => 'Cart item not found'], 404);
        }
        return response()->json(['message' => 'Removed from bulk cart']);
    }

    public function clear(Request $request): JsonResponse
    {
        $cart = MerchantCart::where('user_id', $request->user()->getKey())->where('status', 'active')->first();
        if ($cart) {
            $cart->items()->delete();
            $cart->delete();
        }
        return response()->json(['message' => 'Cart cleared']);
    }
}
