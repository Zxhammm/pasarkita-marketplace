<x-layouts.seller title="Pengaturan Toko" heading="Pengaturan Toko" subheading="Ubah profil toko, logo, titik lokasi asal pengiriman (ongkir), dan rekening pencairan dana.">
    <form method="POST" action="{{ route('seller.settings.update') }}" enctype="multipart/form-data"
          class="grid gap-6 lg:grid-cols-12" x-data="{ logoPreview: @js($store->logo()) }">
        @csrf @method('PUT')

        <div class="card space-y-5 p-6 lg:col-span-8">
            <div>
                <label class="label">Nama Toko <span class="text-rose-500">*</span></label>
                <input name="store_name" value="{{ old('store_name', $store->store_name) }}" required class="input @error('store_name') input-error @enderror">
                @error('store_name')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="label">Deskripsi Toko <span class="text-rose-500">*</span></label>
                <textarea name="description" rows="3" required class="input @error('description') input-error @enderror">{{ old('description', $store->description) }}</textarea>
                @error('description')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <x-region-picker title="Wilayah Asal Pengiriman Toko (Sinkron dengan Peta)" />

            <div>
                <label class="label">Alamat Lengkap Asal Pengiriman <span class="text-rose-500">*</span></label>
                <textarea name="address" rows="2" required class="input @error('address') input-error @enderror">{{ old('address', $store->address) }}</textarea>
                @error('address')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="label">Titik Koordinat Peta Asal Pengiriman <span class="text-rose-500">*</span></label>
                <p class="mb-2 text-xs text-stone-500">Titik ini digunakan sistem untuk menghitung jarak Haversine ongkos kirim ke pembeli.</p>
                <x-map-picker :lat="old('latitude', $store->latitude)" :lng="old('longitude', $store->longitude)" height="h-72" />
                @error('latitude')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <div class="grid gap-4 border-t border-line pt-5 sm:grid-cols-2">
                <div>
                    <label class="label">Nama Bank <span class="text-rose-500">*</span></label>
                    <select name="bank_name" required class="input">
                        @foreach (['BCA', 'Mandiri', 'BNI', 'BRI', 'BSI', 'CIMB Niaga', 'Bank Jago'] as $bank)
                            <option value="{{ $bank }}" @selected(old('bank_name', $store->bank_name) === $bank)>{{ $bank }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">Nomor Rekening & Atas Nama <span class="text-rose-500">*</span></label>
                    <input name="bank_account" value="{{ old('bank_account', $store->bank_account) }}" required class="input @error('bank_account') input-error @enderror">
                    @error('bank_account')<p class="field-error">{{ $message }}</p>@enderror
                </div>
            </div>
        </div>

        <div class="space-y-5 lg:col-span-4">
            <div class="card p-6">
                <label class="label">Logo Toko (Opsional)</label>
                <div class="mt-2 flex items-center justify-center overflow-hidden rounded-2xl bg-canvas p-6 ring-1 ring-line">
                    <template x-if="logoPreview">
                        <img :src="logoPreview" alt="Logo Toko" class="h-32 w-32 rounded-2xl object-cover shadow-sm ring-2 ring-white">
                    </template>
                    <template x-if="!logoPreview">
                        <span class="flex h-28 w-28 items-center justify-center rounded-2xl bg-primary text-3xl font-extrabold text-white">{{ $store->initials() }}</span>
                    </template>
                </div>
                <input type="file" name="logo" accept="image/png,image/jpeg,image/webp"
                       @change="const f = $event.target.files[0]; if (f) logoPreview = URL.createObjectURL(f)"
                       class="mt-3 block w-full text-xs text-stone-600 file:mr-3 file:rounded-lg file:border-0 file:bg-primary-soft file:px-3 file:py-2 file:text-xs file:font-semibold file:text-primary hover:file:bg-primary hover:file:text-white">
                @error('logo')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <button class="btn btn-primary btn-lg w-full">Simpan Pengaturan Toko</button>
        </div>
    </form>
</x-layouts.seller>
