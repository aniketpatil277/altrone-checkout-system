<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class OrderController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Order::with(['items.product', 'vendor', 'user', 'payment'])->latest();

        if ($request->has('vendor_id')) {
            $query->where('vendor_id', $request->query('vendor_id'));
        }

        if ($request->has('status')) {
            $query->where('status', $request->query('status'));
        }

        if ($request->has('user_id')) {
            $query->where('user_id', $request->query('user_id'));
        }

        return OrderResource::collection($query->paginate(20));
    }

    public function show(int $id): OrderResource
    {
        $order = Order::with(['items.product', 'vendor', 'user', 'payment'])->findOrFail($id);

        return new OrderResource($order);
    }
}
