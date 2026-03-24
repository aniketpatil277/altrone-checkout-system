<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Services\CheckoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function __construct(private readonly CheckoutService $checkoutService) {}

    public function checkout(Request $request): JsonResponse
    {
        try {
            $orders = $this->checkoutService->checkout($request->user());

            return response()->json([
                'message' => 'Checkout successful. Orders placed.',
                'orders'  => OrderResource::collection($orders),
            ], 201);
        } catch (\RuntimeException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }
}
