<?php

namespace App\Console\Commands;

use App\Models\Order;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CancelUnpaidOrders extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'orders:cancel-unpaid
                            {--minutes=30 : Cancel orders older than this many minutes}';

    /**
     * The console command description.
     */
    protected $description = 'Auto-cancel pending orders whose payment is still pending after a timeout period.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $minutes = (int) $this->option('minutes');
        $cutoff  = now()->subMinutes($minutes);

        $this->info("Cancelling unpaid orders older than {$minutes} minutes (before {$cutoff})...");

        $cancelled = DB::transaction(function () use ($cutoff) {
            // Find orders that are still 'pending' AND have a 'pending' payment,
            // created before the cutoff time.
            $orderIds = Order::query()
                ->where('status', 'pending')
                ->where('created_at', '<', $cutoff)
                ->whereHas('payment', fn ($q) => $q->where('status', 'pending'))
                ->pluck('id');

            if ($orderIds->isEmpty()) {
                return 0;
            }

            Order::whereIn('id', $orderIds)->update(['status' => 'cancelled']);

            return $orderIds->count();
        });

        if ($cancelled > 0) {
            $this->info("✅ Cancelled {$cancelled} unpaid order(s).");
        } else {
            $this->info('No unpaid orders to cancel.');
        }

        return self::SUCCESS;
    }
}
