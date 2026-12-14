<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Console\Command;

/** Menyelesaikan pesanan shipped otomatis setelah N hari dan mencairkan saldo ke toko. */
class AutoCompleteOrdersCommand extends Command
{
    protected $signature = 'orders:auto-complete';

    protected $description = 'Otomatis menyelesaikan pesanan dikirim setelah batas hari konfirmasi';

    public function handle(OrderService $orders): int
    {
        $cutoff = now()->subDays(config('marketplace.order_auto_complete_days', 7));
        $count = 0;

        Order::where('order_status', 'shipped')
            ->whereNotNull('shipped_at')
            ->where('shipped_at', '<=', $cutoff)
            ->chunkById(50, function ($list) use ($orders, &$count) {
                foreach ($list as $order) {
                    $orders->complete($order);
                    $count++;
                }
            });

        $this->info("Pesanan diselesaikan otomatis: {$count}");

        return self::SUCCESS;
    }
}
