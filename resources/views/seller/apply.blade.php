<x-layouts.app title="Buka Toko di PasarKita">
    <div class="container-page py-6 sm:py-8">
        <div class="mx-auto max-w-3xl">
            <div class="mb-6">
                <span class="badge-accent-soft"><x-icon name="store" class="h-3.5 w-3.5" /> Mulai Berjualan</span>
                <h1 class="mt-2 text-2xl font-extrabold sm:text-3xl">Buka Toko Gratis</h1>
                <p class="mt-1 text-sm text-stone-500">Kelola produk, stok, pesanan, dan pencairan saldo sendiri — tanpa kehilangan hak untuk tetap berbelanja di toko lain.</p>
            </div>

            @if ($store?->status === 'pending')
                <div class="card p-8 text-center">
                    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-amber-50 text-amber-600">
                        <x-icon name="clock" class="h-8 w-8" />
                    </div>
                    <h2 class="mt-4 text-xl font-extrabold">Pengajuan Toko Sedang Diverifikasi</h2>
                    <p class="mx-auto mt-2 max-w-md text-sm text-stone-600">Pengajuan toko <b>{{ $store->store_name }}</b> telah kami terima dan sedang ditinjau oleh Super Admin. Setelah disetujui, Anda dapat langsung mengakses Dashboard Penjual.</p>
                    <div class="mt-6 rounded-2xl bg-canvas p-4 text-left text-sm">
                        <dl class="grid gap-2 sm:grid-cols-2">
                            <div><dt class="text-xs text-stone-500">Nama Toko</dt><dd class="font-bold">{{ $store->store_name }}</dd></div>
                            <div><dt class="text-xs text-stone-500">Rekening</dt><dd class="font-semibold">{{ $store->bank_name }} · {{ $store->bank_account }}</dd></div>
                            <div class="sm:col-span-2"><dt class="text-xs text-stone-500">Alamat Asal Pengiriman</dt><dd>{{ $store->address }}</dd></div>
                        </dl>
                    </div>
                    <a href="{{ route('home') }}" class="btn btn-primary mt-6">Kembali ke Beranda</a>
                </div>
            @elseif ($store?->status === 'suspended')
                <div class="card p-8 text-center">
                    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-rose-50 text-rose-600">
                        <x-icon name="ban" class="h-8 w-8" />
                    </div>
                    <h2 class="mt-4 text-xl font-extrabold">Toko Dinonaktifkan</h2>
                    <p class="mx-auto mt-2 max-w-md text-sm text-stone-600">Toko <b>{{ $store->store_name }}</b> saat ini sedang dinonaktifkan oleh Super Admin. Hubungi pengelola platform untuk informasi lebih lanjut.</p>
                </div>
            @else
                @if ($store?->status === 'rejected')
                    <div class="mb-5 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700">
                        <p><b>Pengajuan sebelumnya ditolak.</b> Anda dapat memperbaiki data di bawah ini dan mengajukan ulang.</p>
                        @if ($store->rejection_reason)
                            <p class="mt-1.5 rounded-xl bg-white/80 px-3 py-2 text-xs text-rose-800"><b>Alasan dari Admin:</b> {{ $store->rejection_reason }}</p>
                        @endif
                    </div>
                @endif

                <form method="POST" action="{{ route('become-seller.store') }}" class="card p-6 sm:p-8 space-y-5">
                    @csrf
                    <div>
                        <label class="label">Nama Toko <span class="text-rose-500">*</span></label>
                        <input name="store_name" value="{{ old('store_name', $store?->store_name) }}" required class="input @error('store_name') input-error @enderror" placeholder="Contoh: Toko Kopi Nusantara">
                        @error('store_name')<p class="field-error">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="label">Deskripsi Toko <span class="text-rose-500">*</span></label>
                        <textarea name="description" rows="3" required class="input @error('description') input-error @enderror" placeholder="Ceritakan produk unggulan dan jam operasional toko Anda">{{ old('description', $store?->description) }}</textarea>
                        @error('description')<p class="field-error">{{ $message }}</p>@enderror
                    </div>

                    <x-region-picker title="Wilayah Asal Pengiriman Toko (Sinkron dengan Peta)" />

                    <div>
                        <label class="label">Alamat Lengkap Asal Pengiriman <span class="text-rose-500">*</span></label>
                        <textarea name="address" rows="2" required class="input @error('address') input-error @enderror" placeholder="Jl. Sudirman No. 10, Kecamatan, Kota (otomatis terisi saat pilih pin peta)">{{ old('address', $store?->address) }}</textarea>
                        @error('address')<p class="field-error">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="label">Titik Lokasi Asal Pengiriman (Peta) <span class="text-rose-500">*</span></label>
                        <p class="mb-2 text-xs text-stone-500">Digunakan sistem untuk menghitung jarak Haversine & ongkos kirim ke pembeli.</p>
                        <x-map-picker :lat="old('latitude', $store?->latitude)" :lng="old('longitude', $store?->longitude)" height="h-72" />
                        @error('latitude')<p class="field-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="grid gap-4 border-t border-line pt-5 sm:grid-cols-2">
                        <div>
                            <label class="label">Nama Bank <span class="text-rose-500">*</span></label>
                            <select name="bank_name" required class="input">
                                @foreach (['BCA', 'Mandiri', 'BNI', 'BRI', 'BSI', 'CIMB Niaga', 'Bank Jago'] as $bank)
                                    <option value="{{ $bank }}" @selected(old('bank_name', $store?->bank_name) === $bank)>{{ $bank }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="label">Nomor Rekening & Atas Nama <span class="text-rose-500">*</span></label>
                            <input name="bank_account" value="{{ old('bank_account', $store?->bank_account) }}" required class="input @error('bank_account') input-error @enderror" placeholder="1234567890 a.n. Nama Anda">
                            @error('bank_account')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div class="flex justify-end gap-3 pt-2">
                        <a href="{{ route('home') }}" class="btn btn-ghost">Batal</a>
                        <button class="btn btn-primary btn-lg"><x-icon name="store" class="h-5 w-5" /> Ajukan Buka Toko</button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</x-layouts.app>
