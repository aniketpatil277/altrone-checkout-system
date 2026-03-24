<?php

namespace App\Listeners;

use App\Events\OrderPlaced;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

class SendOrderNotification implements ShouldQueue
{
    use InteractsWithQueue;

    /**
     * Handle the OrderPlaced event.
     * This listener mocks an email notification by writing to the log driver.
     */
    public function handle(OrderPlaced $event): void
    {
        $order   = $event->order;
        $user    = $order->user;
        $vendor  = $order->vendor;
        $payment = $order->payment;

        Log::info('📧 [MOCK EMAIL] Order Placed Notification', [
            'to'           => $user?->email ?? 'unknown',
            'subject'      => "Order #{$order->id} Confirmed",
            'order_id'     => $order->id,
            'vendor'       => $vendor?->name ?? 'N/A',
            'total'        => $order->total,
            'status'       => $order->status,
            'payment'      => $payment?->status ?? 'N/A',
            'items_count'  => $order->items->count(),
            'timestamp'    => now()->toDateTimeString(),
            'message'      => "Dear {$user?->name}, your order #{$order->id} from {$vendor?->name} for \${$order->total} has been placed successfully!",
        ]);
    }
}
