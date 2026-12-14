<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Store;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Pengaturan profil toko, titik lokasi peta asal pengiriman, logo, & rekening bank. */
class SettingController extends Controller
{
    public function edit(Request $request): View
    {
        return view('seller.settings', ['store' => $request->user()->store]);
    }

    public function update(Request $request): RedirectResponse
    {
        $store = Store::where('user_id', (int) Auth::id())->firstOrFail();
        $storeId = (int) $store->getKey();

        $data = $request->validate([
            'store_name' => ['required', 'string', 'min:3', 'max:100', Rule::unique('stores', 'store_name')->ignore($storeId)],
            'description' => ['required', 'string', 'max:2000'],
            'address' => ['required', 'string', 'max:1000'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'bank_name' => ['required', 'string', 'max:50'],
            'bank_account' => ['required', 'string', 'max:50'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if ($request->hasFile('logo')) {
            ProductController::deleteImage($store->logo_url);
            $data['logo_url'] = $request->file('logo')->store('stores', 'public');
        }
        unset($data['logo']);

        $store->update($data);

        return back()->with('success', 'Pengaturan toko berhasil disimpan.');
    }
}
