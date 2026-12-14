<?php

namespace App\Console\Commands;

use App\Models\Transaction;
use App\Services\PaymentService;
use Illuminate\Console\Command;

/**
 * Memindai transaksi pending yang sudah melewati expires_at (idx_trx_expired_job),
 * menandainya expired, membatalkan sub-pesanan, serta mengembalikan stok produk & kuota voucher.
 */
class ExpireTransactionsCommand extends Command
{
    protected $signature = 'transactions:expire';

    protected $description = 'Tandai transaksi kadaluarsa dan lakukan stock rollback otomatis';

    public function handle(PaymentService $payment): int
    {
        $count = 0;

        Transaction::where('payment_status', 'pending')
            ->where('expires_at', '<', now())
            ->chunkById(50, function ($transactions) use ($payment, &$count) {
                foreach ($transactions as $trx) {
                    if ($payment->markFailed($trx, 'expired')) {
                        $count++;
                    }
                }
            });

        $this->info("Transaksi kadaluarsa diproses: {$count}");

        return self::SUCCESS;
    }
}
