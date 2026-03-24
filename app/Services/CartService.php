<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class CartService
{
    /**
     * Get or create the user's cart.
     */
    public function getOrCreateCart(User $user): Cart
    {
        return Cart::firstOrCreate(['user_id' => $user->id]);
    }

    /**
     * Get the user's cart with items and products loaded.
     */
    public function getCart(User $user): Cart
    {
        $cart = $this->getOrCreateCart($user);
        return $cart->load('items.product.vendor');
    }

    /**
     * Add a product to the cart, or increment quantity if it already exists.
     */
    public function addItem(User $user, int $productId, int $quantity): CartItem
    {
        $product = Product::findOrFail($productId);

        if ($product->stock < $quantity) {
            throw new \RuntimeException("Insufficient stock for product: {$product->name}");
        }

        $cart = $this->getOrCreateCart($user);

        $cartItem = CartItem::where('cart_id', $cart->id)
            ->where('product_id', $productId)
            ->first();

        if ($cartItem) {
            $newQty = $cartItem->quantity + $quantity;

            if ($product->stock < $newQty) {
                throw new \RuntimeException("Insufficient stock for product: {$product->name}");
            }

            $cartItem->update(['quantity' => $newQty]);
        } else {
            $cartItem = CartItem::create([
                'cart_id'    => $cart->id,
                'product_id' => $productId,
                'quantity'   => $quantity,
            ]);
        }

        return $cartItem->load('product');
    }

    /**
     * Remove a product from the cart.
     */
    public function removeItem(User $user, int $productId): void
    {
        $cart = $this->getOrCreateCart($user);

        $deleted = CartItem::where('cart_id', $cart->id)
            ->where('product_id', $productId)
            ->delete();

        if (! $deleted) {
            throw new ModelNotFoundException("Product not found in cart.");
        }
    }

    /**
     * Delete all items from the cart.
     */
    public function clearCart(Cart $cart): void
    {
        $cart->items()->delete();
    }
}
