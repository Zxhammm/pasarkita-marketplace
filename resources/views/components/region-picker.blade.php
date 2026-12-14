@props([
    'province' => '',
    'city' => '',
    'district' => '',
    'village' => '',
    'postalCode' => '',
    'landmark' => null,
    'showLandmark' => false,
    'title' => 'Wilayah Administratif (Indonesia)',
])
<div x-data="regionPicker({
        province: @js($province),
        city: @js($city),
        district: @js($district),
        village: @js($village)
     })"
     x-init="ensureLoaded()"
     class="rounded-2xl bg-canvas/70 p-4 ring-1 ring-line space-y-3">
    <div class="flex items-center justify-between gap-2">
        <p class="text-xs font-bold uppercase tracking-wide text-stone-600">{{ $title }}</p>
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
    <div class="grid gap-3 {{ $showLandmark ? 'sm:grid-cols-3' : 'sm:grid-cols-2' }}">
        <div>
            <label class="label text-xs">Kode Pos</label>
            <input name="postal_code" value="{{ $postalCode }}" maxlength="5" inputmode="numeric" class="input py-2 text-sm" placeholder="Contoh: 12345">
        </div>
        @if ($showLandmark)
            <div class="sm:col-span-2">
                <label class="label text-xs">Patokan untuk Kurir (Opsional)</label>
                <input name="landmark" value="{{ $landmark }}" maxlength="160" class="input py-2 text-sm" placeholder="Contoh: Rumah pagar hijau sebelah masjid">
            </div>
        @else
            <div class="flex items-end">
                <p class="text-[11px] leading-snug text-stone-500">Pilih wilayah atau geser pin di peta — keduanya otomatis sinkron 2 arah.</p>
            </div>
        @endif
    </div>
</div>
