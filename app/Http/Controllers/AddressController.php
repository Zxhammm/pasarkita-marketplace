<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserAddress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** FR-AUTH-05: Buku alamat dengan wilayah Indonesia terstruktur & titik koordinat (Leaflet.js). */
class AddressController extends Controller
{
    public static function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:50'],
            'recipient_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'regex:/^08[0-9]{8,12}$/'],
            'full_address' => ['required', 'string', 'max:1000'],
            'province_name' => ['nullable', 'string', 'max:100'],
            'city_name' => ['nullable', 'string', 'max:100'],
            'district_name' => ['nullable', 'string', 'max:100'],
            'village_name' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'regex:/^[0-9]{5}$/'],
            'landmark' => ['nullable', 'string', 'max:160'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'is_default' => ['nullable', 'boolean'],
        ];
    }

    public static function messages(): array
    {
        return [
            'phone.regex' => 'Format nomor HP tidak valid (contoh: 081234567890).',
            'postal_code.regex' => 'Kode pos harus terdiri dari 5 digit angka.',
            'latitude.required' => 'Pilih titik lokasi pada peta.',
            'longitude.required' => 'Pilih titik lokasi pada peta.',
        ];
    }

    public static function normalizeInput(Request $request): void
    {
        $request->merge([
            'phone' => User::normalizePhone($request->input('phone')) ?? '',
            'postal_code' => $request->filled('postal_code')
                ? preg_replace('/\D+/', '', (string) $request->input('postal_code'))
                : null,
        ]);
    }

    public static function saveAddress($user, array $data, ?UserAddress $address = null): UserAddress
    {
        return DB::transaction(function () use ($user, $data, $address) {
            $makeDefault = ! empty($data['is_default']) || $user->addresses()->count() === 0
                || ($address && $address->is_default);

            if ($makeDefault) {
                $user->addresses()->update(['is_default' => false]);
            }
            $data['is_default'] = $makeDefault;

            if ($address) {
                $address->update($data);

                return $address;
            }

            return $user->addresses()->create($data);
        });
    }

    public function store(Request $request): RedirectResponse
    {
        self::normalizeInput($request);
        $data = $request->validateWithBag('address', self::rules(), self::messages());
        self::saveAddress($request->user(), $data);

        return $this->back($request, 'Alamat berhasil ditambahkan.');
    }

    public function update(Request $request, UserAddress $address): RedirectResponse
    {
        abort_unless($address->user_id === $request->user()->id, 403);
        self::normalizeInput($request);
        $request->merge(['editing_address_id' => $address->id]);
        $data = $request->validateWithBag('address', self::rules(), self::messages());
        self::saveAddress($request->user(), $data, $address);

        return $this->back($request, 'Alamat berhasil diperbarui.');
    }

    public function destroy(Request $request, UserAddress $address): RedirectResponse
    {
        abort_unless($address->user_id === $request->user()->id, 403);
        $wasDefault = $address->is_default;
        $address->delete();

        if ($wasDefault) {
            $request->user()->addresses()->first()?->update(['is_default' => true]);
        }

        return $this->back($request, 'Alamat berhasil dihapus.');
    }

    public function setDefault(Request $request, UserAddress $address): RedirectResponse
    {
        abort_unless($address->user_id === $request->user()->id, 403);
        DB::transaction(function () use ($request, $address) {
            $request->user()->addresses()->update(['is_default' => false]);
            $address->update(['is_default' => true]);
        });

        return $this->back($request, 'Alamat utama berhasil diubah.');
    }

    private function back(Request $request, string $message): RedirectResponse
    {
        $redirect = $request->input('redirect_to');
        if ($redirect === 'checkout') {
            return redirect()->route('checkout')->with('success', $message);
        }

        return redirect()->route('profile', ['tab' => 'addresses'])->with('success', $message);
    }
}
