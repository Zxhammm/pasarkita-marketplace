<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Store;
use App\Models\User;
use App\Notifications\MarketplaceNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** FR-SEL-05: Saldo (escrow) & penarikan dana. */
class BalanceController extends Controller
{
    public function index(Request $request): View
    {
        $store = $request->user()->store;

        $incomes = Order::with('items')->where('store_id', $store->id)->where('order_status', 'completed')
            ->latest('completed_at')->paginate(10, ['*'], 'income_page');
        $withdrawals = $store->withdrawals()->latest('id')->paginate(10, ['*'], 'wd_page');

        $pendingEscrow = (float) Order::where('store_id', $store->id)->whereIn('order_status', ['processed', 'shipped'])->sum('subtotal');
        $pendingWithdraw = (float) $store->withdrawals()->where('status', 'pending')->sum('amount');
        $totalWithdrawn = (float) $store->withdrawals()->where('status', 'approved')->sum('amount');

        return view('seller.balance', compact('store', 'incomes', 'withdrawals', 'pendingEscrow', 'pendingWithdraw', 'totalWithdrawn'));
    }

    /** Saldo langsung dipotong saat pengajuan; dikembalikan jika admin menolak. */
    public static function requestWithdrawal(Store $store, float $amount)
    {
        return DB::transaction(function () use ($store, $amount) {
            $store = Store::whereKey($store->id)->lockForUpdate()->first();
            if ($amount > (float) $store->balance) {
                throw ValidationException::withMessages(['amount' => 'Saldo tidak mencukupi.']);
            }
            $store->decrement('balance', $amount);

            $wd = $store->withdrawals()->create([
                'amount' => $amount,
                'bank_account' => $store->bank_name.' - '.$store->bank_account,
                'status' => 'pending',
            ]);

            User::where('role', 'admin')->get()->each(fn (User $admin) => $admin->notify(new MarketplaceNotification(
                'Permintaan Penarikan Saldo',
                "Toko \"{$store->store_name}\" mengajukan penarikan dana sebesar ".rupiah($amount).'.',
                route('admin.withdrawals.index', ['status' => 'pending']),
                'banknotes',
                false
            )));

            return $wd;
        });
    }

    public function withdraw(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:'.config('marketplace.min_withdrawal')],
        ], ['amount.min' => 'Minimal penarikan '.rupiah(config('marketplace.min_withdrawal')).'.']);

        self::requestWithdrawal($request->user()->store, (float) $data['amount']);

        return back()->with('success', 'Pengajuan penarikan dana berhasil dikirim dan menunggu persetujuan admin.');
    }
}
