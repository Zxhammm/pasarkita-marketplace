{{-- Form alamat (tambah / ubah) dengan wilayah Indonesia terstruktur & peta Leaflet. Variabel: $address (nullable), $redirect (opsional) --}}
@php
    $isEdit = isset($address) && $address?->exists;
    $editingId = old('editing_address_id');
    $useOld = $errors->address->any() && ($isEdit ? (int) $editingId === (int) $address->id : empty($editingId));
    $val = fn ($field, $default = null) => $useOld ? old($field, $default) : ($isEdit ? $address->{$field} : $default);
@endphp
<form method="POST" action="{{ $isEdit ? route('addresses.update', $address) : route('addresses.store') }}" class="space-y-4">
    @csrf
    @if ($isEdit)
        @method('PUT')
        <input type="hidden" name="editing_address_id" value="{{ $address->id }}">
    @endif
    @isset($redirect)<input type="hidden" name="redirect_to" value="{{ $redirect }}">@endisset

    @if ($useOld)
        <div class="rounded-xl bg-rose-50 p-3 text-sm text-rose-700">{{ $errors->address->first() }}</div>
    @endif

    <div class="grid gap-4 sm:grid-cols-3">
        <div>
            <label class="label">Label Alamat <span class="text-rose-500">*</span></label>
            <input name="label" value="{{ $val('label', 'Rumah') }}" required class="input" placeholder="Rumah / Kantor / Kos">
        </div>
        <div>
            <label class="label">Nama Penerima <span class="text-rose-500">*</span></label>
            <input name="recipient_name" value="{{ $val('recipient_name', auth()->user()->name) }}" required class="input">
        </div>
        <div>
            <label class="label">No. HP Penerima <span class="text-rose-500">*</span></label>
            <input name="phone" value="{{ $val('phone', auth()->user()->phone) }}" required class="input" placeholder="081234567890">
        </div>
    </div>

    {{-- Wilayah Indonesia Berjenjang (auto-sinkron ke peta Leaflet) --}}
    <div x-data="regionPicker({
            province: @js($val('province_name', '')),
            city: @js($val('city_name', '')),
            district: @js($val('district_name', '')),
            village: @js($val('village_name', ''))
         })"
         x-init="ensureLoaded()"
         class="rounded-2xl bg-canvas/70 p-4 ring-1 ring-line space-y-3">
        <div class="flex items-center justify-between gap-2">
            <p class="text-xs font-bold uppercase tracking-wide text-stone-600">Wilayah Administratif (Indonesia)</p>
            <span x-show="loading" x-cloak class="text-[11px] text-stone-400">Memuat daftar wilayah…</span>
        </div>
        <div class="grid gap-3 sm:grid-cols-2">
            <div>
                <label class="label text-xs">Provinsi</label>
                <select x-model="provinceId" @change="loadRegencies(false)" class="input py-2 text-sm">
                    <option value="">— Pilih Provinsi —</option>
                    <template x-for="p in provinces" :key="p.id">
                        <option :value="p.id" x-text="p.name"></option>
                    </template>
                </select>
                <input type="hidden" name="province_name" :value="provinceName">
            </div>
            <div>
                <label class="label text-xs">Kabupaten / Kota</label>
                <select x-model="regencyId" @change="loadDistricts(false)" :disabled="!provinceId" class="input py-2 text-sm disabled:opacity-60">
                    <option value="">— Pilih Kota / Kabupaten —</option>
                    <template x-for="r in regencies" :key="r.id">
                        <option :value="r.id" x-text="r.name"></option>
                    </template>
                </select>
                <input type="hidden" name="city_name" :value="cityName">
            </div>
            <div>
                <label class="label text-xs">Kecamatan</label>
                <select x-model="districtId" @change="loadVillages(false)" :disabled="!regencyId" class="input py-2 text-sm disabled:opacity-60">
                    <option value="">— Pilih Kecamatan —</option>
                    <template x-for="d in districts" :key="d.id">
                        <option :value="d.id" x-text="d.name"></option>
                    </template>
                </select>
                <input type="hidden" name="district_name" :value="districtName">
            </div>
            <div>
                <label class="label text-xs">Kelurahan / Desa</label>
                <select x-model="villageId" @change="onVillageChange()" :disabled="!districtId" class="input py-2 text-sm disabled:opacity-60">
                    <option value="">— Pilih Kelurahan / Desa —</option>
                    <template x-for="v in villages" :key="v.id">
                        <option :value="v.id" x-text="v.name"></option>
                    </template>
                </select>
                <input type="hidden" name="village_name" :value="villageName">
            </div>
        </div>
        <div class="grid gap-3 sm:grid-cols-3">
            <div>
                <label class="label text-xs">Kode Pos</label>
                <input name="postal_code" value="{{ $val('postal_code') }}" maxlength="5" inputmode="numeric" class="input py-2 text-sm" placeholder="Contoh: 12345">
            </div>
            <div class="sm:col-span-2">
                <label class="label text-xs">Patokan untuk Kurir (Opsional)</label>
                <input name="landmark" value="{{ $val('landmark') }}" maxlength="160" class="input py-2 text-sm" placeholder="Contoh: Rumah pagar hijau sebelah masjid">
            </div>
        </div>
    </div>

    <div>
        <label class="label">Detail Jalan, Nomor Rumah, RT/RW <span class="text-rose-500">*</span></label>
        <textarea name="full_address" rows="2" required class="input" placeholder="Nama jalan, nomor rumah, blok, RT/RW (otomatis terisi jika kosong saat pilih pin peta)">{{ $val('full_address') }}</textarea>
    </div>

    <div>
        <label class="label">Titik Lokasi Pengiriman (untuk hitung ongkir) <span class="text-rose-500">*</span></label>
        <x-map-picker :lat="$val('latitude')" :lng="$val('longitude')" height="h-64" />
    </div>

    <label class="flex items-center gap-2 text-sm">
        <input type="hidden" name="is_default" value="0">
        <input type="checkbox" name="is_default" value="1" @checked($val('is_default')) class="h-4 w-4 rounded accent-[#2E5A44]"> Jadikan alamat utama
    </label>

    <div class="flex justify-end gap-2 pt-2">
        <button type="button" @click="open = false" class="btn btn-ghost">Batal</button>
        <button class="btn btn-primary">{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Alamat' }}</button>
    </div>
</form>
