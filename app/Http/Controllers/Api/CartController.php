<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AddToCartRequest;
use App\Http\Resources\CartResource;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(private readonly CartService $cartService) {}

    public function index(Request $request): CartResource
    {
        $cart = $this->cartService->getCart($request->user());
        return new CartResource($cart);
    }

    public function add(AddToCartRequest $request): JsonResponse
    {
        try {
            $this->cartService->addItem(
                $request->user(),
                $request->validated('product_id'),
                $request->validated('quantity')
            );

            return response()->json([
                'message' => 'Item added to cart successfully.',
                'cart'    => new CartResource($this->cartService->getCart($request->user())),
            ]);
        } catch (\RuntimeException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

    public function remove(Request $request, int $productId): JsonResponse
    {
        try {
            $this->cartService->removeItem($request->user(), $productId);
            return response()->json(['message' => 'Item removed from cart.']);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 404);
        }
    }
}
