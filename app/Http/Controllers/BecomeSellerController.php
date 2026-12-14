<?php

namespace App\Http\Controllers;

use App\Models\Store;
use App\Models\User;
use App\Notifications\MarketplaceNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** FR-BUY-07: Pengajuan menjadi penjual. */
class BecomeSellerController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        $store = $request->user()->store;

        if ($store?->status === 'approved' && $request->user()->role === 'seller') {
            return redirect()->route('seller.dashboard');
        }

        return view('seller.apply', compact('store'));
    }

    public static function rules(?Store $store = null): array
    {
        return [
            'store_name' => ['required', 'string', 'min:3', 'max:100', Rule::unique('stores', 'store_name')->ignore($store?->id)],
            'description' => ['required', 'string', 'max:2000'],
            'address' => ['required', 'string', 'max:1000'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'bank_name' => ['required', 'string', 'max:50'],
            'bank_account' => ['required', 'string', 'max:50'],
        ];
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $store = $user->store;

        if ($store && in_array($store->status, ['pending', 'approved', 'suspended'], true)) {
            return redirect()->route('become-seller')->with('error', 'Anda sudah memiliki pengajuan / toko.');
        }

        $data = $request->validate(self::rules($store), [
            'latitude.required' => 'Pilih titik lokasi asal pengiriman pada peta.',
        ]);
        $data['status'] = 'pending';
        $data['rejection_reason'] = null;

        if ($store) {
            // pengajuan ulang setelah ditolak
            $store->update($data);
        } else {
            $store = $user->store()->create($data);
        }

        // Beritahu semua Super Admin ada pengajuan toko baru
        User::where('role', 'admin')->get()->each(fn (User $admin) => $admin->notify(new MarketplaceNotification(
            'Pengajuan Toko Baru',
            "{$user->displayName()} mengajukan pembukaan toko \"{$store->store_name}\" dan menunggu verifikasi.",
            route('admin.sellers.index', ['status' => 'pending']),
            'store',
            false
        )));

        return redirect()->route('become-seller')->with('success', 'Pengajuan toko berhasil dikirim! Tunggu verifikasi dari Super Admin.');
    }
}
