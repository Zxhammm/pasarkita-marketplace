<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $store = $request->user()->store;
        $paid = ['processed', 'shipped', 'completed'];

        $todayOrders = Order::where('store_id', $store->id)->whereIn('order_status', $paid)->whereDate('created_at', today());

        $stats = [
            'today_revenue' => (float) (clone $todayOrders)->sum('subtotal'),
            'today_orders' => (clone $todayOrders)->count(),
            'to_ship' => Order::where('store_id', $store->id)->where('order_status', 'processed')->count(),
            'shipped' => Order::where('store_id', $store->id)->where('order_status', 'shipped')->count(),
            'balance' => (float) $store->balance,
            'products' => $store->products()->count(),
            'low_stock' => $store->products()->where('stock', '<=', 5)->count(),
            'month_revenue' => (float) Order::where('store_id', $store->id)->whereIn('order_status', $paid)
                ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])->sum('subtotal'),
        ];

        // Grafik 7 hari terakhir
        $chart = collect(range(6, 0))->map(function ($daysAgo) use ($store, $paid) {
            $date = now()->subDays($daysAgo);

            return [
                'label' => $date->translatedFormat('D'),
                'date' => $date->format('d/m'),
                'value' => (float) Order::where('store_id', $store->id)->whereIn('order_status', $paid)
                    ->whereDate('created_at', $date)->sum('subtotal'),
            ];
        });

        $recentOrders = Order::with('items')->where('store_id', $store->id)
            ->where('order_status', '!=', 'unpaid')->latest('id')->take(5)->get();

        $lowStock = $store->products()->where('stock', '<=', 5)->orderBy('stock')->take(5)->get();

        return view('seller.dashboard', compact('store', 'stats', 'chart', 'recentOrders', 'lowStock'));
    }
}
