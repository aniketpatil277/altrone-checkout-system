<?php

namespace App\Services;

use App\Events\OrderPlaced;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CheckoutService
{
    public function __construct(private readonly CartService $cartService) {}

    /**
     * Execute the full checkout flow inside a single DB transaction.
     *
     * Steps:
     * 1. Load cart items and lock products for update (pessimistic locking).
     * 2. Validate stock for every item.
     * 3. Group items by vendor.
     * 4. For each vendor group: create Order + OrderItems, deduct stock.
     * 5. Create a Payment (status: paid) for each order.
     * 6. Fire OrderPlaced event per order.
     * 7. Clear the cart.
     *
     * @return Collection<Order>
     * @throws \RuntimeException
     */
    public function checkout(User $user): Collection
    {
        return DB::transaction(function () use ($user) {
            $cart = $this->cartService->getOrCreateCart($user);
            $cartItems = $cart->items()->with('product')->get();

            if ($cartItems->isEmpty()) {
                throw new \RuntimeException('Your cart is empty.');
            }

            // Collect product IDs and lock them for update to prevent race conditions
            $productIds = $cartItems->pluck('product_id')->all();
            $products = Product::whereIn('id', $productIds)->lockForUpdate()->get()->keyBy('id');

            // -------------------------------------------------------------------
            // Step 1: Validate every item has sufficient stock
            // -------------------------------------------------------------------
            foreach ($cartItems as $item) {
                $product = $products->get($item->product_id);

                if (! $product) {
                    throw new \RuntimeException("Product ID {$item->product_id} not found.");
                }

                if ($product->stock < $item->quantity) {
                    throw new \RuntimeException(
                        "Insufficient stock for \"{$product->name}\". Available: {$product->stock}, Requested: {$item->quantity}."
                    );
                }
            }

            // -------------------------------------------------------------------
            // Step 2: Group cart items by vendor
            // -------------------------------------------------------------------
            $groupedByVendor = $cartItems->groupBy(function ($item) use ($products) {
                return $products->get($item->product_id)->vendor_id;
            });

            $orders = collect();

            // -------------------------------------------------------------------
            // Step 3: Create one Order per vendor group
            // -------------------------------------------------------------------
            foreach ($groupedByVendor as $vendorId => $items) {
                $orderTotal = $items->sum(function ($item) use ($products) {
                    return $products->get($item->product_id)->price * $item->quantity;
                });

                $order = Order::create([
                    'user_id'   => $user->id,
                    'vendor_id' => $vendorId,
                    'status'    => 'pending',
                    'total'     => $orderTotal,
                ]);

                foreach ($items as $item) {
                    $product = $products->get($item->product_id);

                    // Create OrderItem with price snapshot
                    $order->items()->create([
                        'product_id' => $product->id,
                        'quantity'   => $item->quantity,
                        'price'      => $product->price, // snapshot at checkout time
                    ]);

                    // Deduct stock atomically
                    $product->decrement('stock', $item->quantity);
                }

                // Create Payment immediately as 'paid'
                $payment = Payment::create([
                    'order_id' => $order->id,
                    'status'   => 'paid',
                    'amount'   => $orderTotal,
                ]);

                // Update order status to completed
                $order->update(['status' => 'completed']);

                $order->load(['items.product', 'vendor', 'payment']);

                // Fire the OrderPlaced event (handled by SendOrderNotification listener)
                event(new OrderPlaced($order));

                $orders->push($order);
            }

            // -------------------------------------------------------------------
            // Step 4: Clear the cart
            // -------------------------------------------------------------------
            $this->cartService->clearCart($cart);

            return $orders;
        });
    }
}
