<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'gmv' => (float) Transaction::where('payment_status', 'paid')->sum('grand_total'),
            'gmv_month' => (float) Transaction::where('payment_status', 'paid')->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()])->sum('grand_total'),
            'transactions' => Transaction::count(),
            'pending_payments' => Transaction::where('payment_status', 'pending')->count(),
            'users' => User::where('role', '!=', 'admin')->count(),
            'active_stores' => Store::where('status', 'approved')->count(),
            'pending_stores' => Store::where('status', 'pending')->count(),
            'products' => Product::count(),
            'pending_withdrawals' => Withdrawal::where('status', 'pending')->count(),
            'escrow' => (float) Order::whereIn('order_status', ['processed', 'shipped'])->sum('subtotal'),
        ];

        $chart = collect(range(13, 0))->map(function ($daysAgo) {
            $date = now()->subDays($daysAgo);

            return [
                'label' => $date->format('d/m'),
                'value' => (float) Transaction::where('payment_status', 'paid')->whereDate('paid_at', $date)->sum('grand_total'),
            ];
        });

        $pendingStores = Store::with('user')->where('status', 'pending')->latest()->take(5)->get();
        $recentTransactions = Transaction::with('user')->latest('id')->take(6)->get();

        return view('admin.dashboard', compact('stats', 'chart', 'pendingStores', 'recentTransactions'));
    }
}
