<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Notifications\MarketplaceNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** FR-ADM-01: Verifikasi penjual (approve / reject) & blokir toko. */
class SellerController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'pending');
        $search = $request->query('search');

        $stores = Store::with('user')->withCount('products')
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($search, fn ($q) => $q->where('store_name', 'like', "%{$search}%"))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $counts = Store::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.sellers', compact('stores', 'status', 'counts', 'search'));
    }

    public static function review(Store $store, string $status, ?string $reason = null): void
    {
        DB::transaction(function () use ($store, $status, $reason) {
            $store->update([
                'status' => $status,
                'rejection_reason' => $status === 'rejected' ? $reason : null,
            ]);
            // Jika disetujui, role user otomatis menjadi seller
            $store->user->update(['role' => $status === 'approved' ? 'seller' : 'buyer']);
        });

        $store->user?->notify(new MarketplaceNotification(
            $status === 'approved' ? 'Pengajuan Toko Disetujui!' : 'Pengajuan Toko Ditolak',
            $status === 'approved'
                ? "Selamat! Toko \"{$store->store_name}\" telah disetujui. Anda sekarang dapat mengakses Dashboard Penjual."
                : "Pengajuan toko \"{$store->store_name}\" ditolak.".($reason ? " Alasan: {$reason}" : ' Anda dapat memperbaiki data dan mengajukan ulang.'),
            $status === 'approved' ? route('seller.dashboard') : route('become-seller'),
            $status === 'approved' ? 'check-circle' : 'x-circle',
            true
        ));
    }

    public function reviewAction(Request $request, Store $store): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:approved,rejected'],
            'rejection_reason' => ['nullable', 'string', 'max:500'],
        ]);
        abort_unless($store->status === 'pending', 422, 'Pengajuan ini sudah diproses.');

        self::review($store, $data['status'], $data['rejection_reason'] ?? null);

        return back()->with('success', 'Toko "'.$store->store_name.'" '.($data['status'] === 'approved' ? 'disetujui.' : 'ditolak.'));
    }

    public function suspend(Store $store): RedirectResponse
    {
        abort_unless(in_array($store->status, ['approved', 'suspended'], true), 422);
        $new = $store->status === 'approved' ? 'suspended' : 'approved';
        $store->update(['status' => $new]);

        return back()->with('success', 'Toko "'.$store->store_name.'" '.($new === 'suspended' ? 'diblokir. Produknya disembunyikan dari katalog.' : 'diaktifkan kembali.'));
    }
}
