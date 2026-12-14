<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Store;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class SalesReportService
{
    /**
     * @param  string  $period  daily|monthly|yearly|custom
     * @return array{start:Carbon,end:Carbon,label:string}
     */
    public function range(string $period, ?string $date = null, ?string $start = null, ?string $end = null): array
    {
        $base = $date ? Carbon::parse($date) : now();

        return match ($period) {
            'monthly' => ['start' => $base->copy()->startOfMonth(), 'end' => $base->copy()->endOfMonth(), 'label' => 'Bulan '.$base->translatedFormat('F Y')],
            'yearly' => ['start' => $base->copy()->startOfYear(), 'end' => $base->copy()->endOfYear(), 'label' => 'Tahun '.$base->format('Y')],
            'custom' => [
                'start' => Carbon::parse($start ?: now()->subDays(30))->startOfDay(),
                'end' => Carbon::parse($end ?: now())->endOfDay(),
                'label' => Carbon::parse($start ?: now()->subDays(30))->translatedFormat('d M Y').' s/d '.Carbon::parse($end ?: now())->translatedFormat('d M Y'),
            ],
            default => ['start' => $base->copy()->startOfDay(), 'end' => $base->copy()->endOfDay(), 'label' => 'Tanggal '.$base->translatedFormat('d F Y')],
        };
    }

    /** Laporan penjualan toko: pesanan yang sudah dibayar (processed/shipped/completed). */
    public function report(Store $store, array $range): array
    {
        /** @var Collection<int, Order> $orders */
        $orders = Order::with(['items', 'transaction'])
            ->where('store_id', $store->id)
            ->whereIn('order_status', ['processed', 'shipped', 'completed'])
            ->whereBetween('created_at', [$range['start'], $range['end']])
            ->orderBy('created_at')
            ->get();

        $productSummary = $orders->flatMap->items
            ->groupBy('product_name_snapshot')
            ->map(fn ($items, $name) => [
                'name' => $name,
                'quantity' => $items->sum('quantity'),
                'revenue' => $items->sum(fn ($i) => $i->lineTotal()),
            ])
            ->sortByDesc('revenue')
            ->values();

        return [
            'orders' => $orders,
            'products' => $productSummary,
            'summary' => [
                'order_count' => $orders->count(),
                'item_count' => $orders->flatMap->items->sum('quantity'),
                'revenue' => (float) $orders->sum('subtotal'),
                'completed_revenue' => (float) $orders->where('order_status', 'completed')->sum('subtotal'),
                'shipping' => (float) $orders->sum('shipping_cost'),
            ],
        ];
    }
}
