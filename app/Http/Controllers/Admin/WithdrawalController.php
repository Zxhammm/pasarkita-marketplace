<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Withdrawal;
use App\Notifications\MarketplaceNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** FR-ADM-04: Persetujuan pencairan dana penjual. */
class WithdrawalController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'pending');

        $withdrawals = Withdrawal::with('store.user')
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $counts = Withdrawal::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.withdrawals', compact('withdrawals', 'status', 'counts'));
    }

    /** Disetujui = sudah ditransfer. Ditolak = saldo dikembalikan ke toko. */
    public static function process(Withdrawal $withdrawal, string $status, ?string $note = null): bool
    {
        $ok = DB::transaction(function () use ($withdrawal, $status, $note) {
            $withdrawal = Withdrawal::whereKey($withdrawal->id)->lockForUpdate()->first();
            if ($withdrawal->status !== 'pending') {
                return false;
            }
            $withdrawal->update(['status' => $status, 'admin_note' => $note, 'processed_at' => now()]);
            if ($status === 'rejected') {
                $withdrawal->store()->lockForUpdate()->first()->increment('balance', $withdrawal->amount);
            }

            return true;
        });

        if ($ok) {
            $withdrawal->load('store.user');
            $withdrawal->store->user?->notify(new MarketplaceNotification(
                $status === 'approved' ? 'Pencairan Dana Berhasil Ditransfer' : 'Pengajuan Pencairan Ditolak',
                $status === 'approved'
                    ? 'Penarikan saldo sebesar '.rupiah($withdrawal->amount)." telah disetujui dan ditransfer ke {$withdrawal->bank_account}."
                    : 'Penarikan saldo sebesar '.rupiah($withdrawal->amount).' ditolak dan saldo telah dikembalikan ke toko.'.($note ? " Catatan: {$note}" : ''),
                route('seller.balance'),
                'banknotes',
                true
            ));
        }

        return $ok;
    }

    public function update(Request $request, Withdrawal $withdrawal): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:approved,rejected'],
            'admin_note' => ['nullable', 'string', 'max:255'],
        ]);

        if (! self::process($withdrawal, $data['status'], $data['admin_note'] ?? null)) {
            return back()->with('error', 'Permintaan ini sudah diproses.');
        }

        return back()->with('success', $data['status'] === 'approved' ? 'Penarikan disetujui & ditandai sudah ditransfer.' : 'Penarikan ditolak, saldo dikembalikan ke toko.');
    }
}
