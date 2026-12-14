<x-layouts.seller :title="'Pesanan '.$order->orderCode()" :heading="'Detail Pesanan '.$order->orderCode()" :subheading="'Masuk pada '.$order->created_at->translatedFormat('d F Y, H:i').' WIB'">
    <x-slot:actions>
        <button type="button" onclick="window.print()" class="btn btn-outline btn-sm print:hidden"><x-icon name="printer" class="h-4 w-4" /> Cetak Label Pengiriman</button>
        <a href="{{ route('seller.orders.index') }}" class="btn btn-ghost btn-sm print:hidden"><x-icon name="arrow-left" class="h-4 w-4" /> Kembali</a>
    </x-slot:actions>

    @php $addr = $order->address_snapshot; @endphp
    <div class="grid gap-6 lg:grid-cols-12">
        <div class="space-y-5 lg:col-span-7">
            <div class="card p-6">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="font-bold">Daftar Barang Dibeli</h2>
                    <x-status-badge :status="$order->order_status" :label="$order->statusLabel()" />
                </div>
                <div class="divide-y divide-line">
                    @foreach ($order->items as $item)
                        <div class="flex items-center gap-4 py-3.5">
                            <img src="{{ $item->image() }}" alt="" class="h-16 w-16 rounded-xl object-cover ring-1 ring-line">
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold">{{ $item->product_name_snapshot }}</p>
                                @if ($item->variant_snapshot)
                                    <span class="mt-0.5 inline-flex rounded-md bg-canvas px-2 py-0.5 text-[11px] font-semibold text-primary ring-1 ring-line">{{ $item->variant_snapshot }}</span>
                                @endif
                                <p class="text-xs text-stone-500">{{ $item->quantity }} × {{ rupiah($item->price_snapshot) }} · {{ $item->weight_snapshot * $item->quantity }} g</p>
                            </div>
                            <p class="font-bold">{{ rupiah($item->lineTotal()) }}</p>
                        </div>
                    @endforeach
                </div>
                <dl class="mt-4 space-y-2 border-t border-line pt-4 text-sm">
                    <div class="flex justify-between"><dt class="text-stone-500">Total Berat</dt><dd class="font-semibold">{{ number_format($order->totalWeight(), 0, ',', '.') }} gram</dd></div>
                    <div class="flex justify-between"><dt class="text-stone-500">Ongkos Kirim ({{ $order->distance_km }} km)</dt><dd class="font-semibold">{{ rupiah($order->shipping_cost) }}</dd></div>
                    <div class="flex justify-between border-t border-line pt-3 text-base font-extrabold">
                        <dt>Pendapatan Produk Toko</dt>
                        <dd class="text-primary">{{ rupiah($order->subtotal) }}</dd>
                    </div>
                </dl>
            </div>
        </div>

        <div class="space-y-5 lg:col-span-5">
            {{-- FR-SEL-02: Hanya tampilkan Nama Penerima, Alamat Pengiriman, Nomor HP, Resi --}}
            <div class="card p-6">
                <h2 class="mb-3 flex items-center gap-2 font-bold"><x-icon name="map-pin" class="h-5 w-5 text-primary" /> Data Penerima</h2>
                <dl class="space-y-3 text-sm">
                    <div>
                        <dt class="text-xs text-stone-500">Nama Penerima</dt>
                        <dd class="font-bold">{{ $addr['recipient_name'] ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-stone-500">Nomor HP</dt>
                        <dd class="font-semibold">{{ $addr['phone'] ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-stone-500">Alamat Pengiriman</dt>
                        <dd class="text-stone-700">{{ $addr['full_address'] ?? '-' }}</dd>
                    </div>
                    @if ($order->buyer_note)
                        <div class="rounded-xl bg-accent-soft p-3 text-accent">
                            <dt class="text-xs font-bold uppercase tracking-wide">Catatan Pembeli</dt>
                            <dd class="mt-0.5 text-sm font-medium text-ink">{{ $order->buyer_note }}</dd>
                        </div>
                    @endif
                    @if ($order->cancel_reason)
                        <div class="rounded-xl bg-rose-50 p-3 text-rose-700">
                            <dt class="text-xs font-bold uppercase tracking-wide">Alasan Pembatalan</dt>
                            <dd class="mt-0.5 text-sm">{{ $order->cancel_reason }}</dd>
                        </div>
                    @endif
                    @if ($order->tracking_number)
                        <div class="rounded-xl bg-primary-soft p-3">
                            <dt class="text-xs font-semibold text-primary">Nomor Resi ({{ $order->courier ?: 'Kurir' }})</dt>
                            <dd class="mt-0.5 font-mono text-base font-extrabold text-primary">{{ $order->tracking_number }}</dd>
                        </div>
                    @endif
                </dl>
            </div>

            @if ($order->order_status === 'processed')
                <div class="card p-6 print:hidden">
                    <h2 class="font-bold">Update Status → Dikirim</h2>
                    <p class="mt-1 text-xs text-stone-500">Nomor resi wajib diisi untuk menandai pesanan sedang dikirim.</p>
                    <form method="POST" action="{{ route('seller.orders.ship', $order) }}" class="mt-4 space-y-4">
                        @csrf @method('PATCH')
                        <div>
                            <label class="label">Kurir</label>
                            <select name="courier" required class="input">
                                @foreach (['JNE', 'J&T', 'SiCepat', 'AnterAja', 'Pos Indonesia', 'Kurir Toko'] as $c)
                                    <option value="{{ $c }}">{{ $c }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="label">Nomor Resi <span class="text-rose-500">*</span></label>
                            <input name="tracking_number" value="{{ old('tracking_number') }}" required minlength="6" class="input font-mono @error('tracking_number') input-error @enderror" placeholder="Contoh: JNE1234567890">
                            @error('tracking_number')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <button class="btn btn-primary w-full"><x-icon name="truck" class="h-4 w-4" /> Tandai Dikirim</button>
                    </form>
                </div>

                {{-- Tolak / Batalkan pesanan oleh penjual --}}
                <div class="card border border-rose-200/80 p-5 print:hidden" x-data="{ showCancel: false }">
                    <button type="button" @click="showCancel = !showCancel" class="flex w-full items-center justify-between text-sm font-bold text-rose-600">
                        <span>Stok kosong / Tidak bisa kirim?</span>
                        <span class="text-xs underline" x-text="showCancel ? 'Tutup' : 'Batalkan Pesanan'"></span>
                    </button>
                    <form x-show="showCancel" x-cloak method="POST" action="{{ route('seller.orders.cancel', $order) }}" class="mt-4 space-y-3"
                          onsubmit="return confirm('Batalkan pesanan ini? Stok barang akan dikembalikan dan pembeli akan diberitahu.')">
                        @csrf
                        <div>
                            <label class="label">Alasan Pembatalan <span class="text-rose-500">*</span></label>
                            <textarea name="cancel_reason" rows="2" required minlength="5" class="input" placeholder="Mis. Stok fisik di gudang rusak / habis"></textarea>
                        </div>
                        <button class="btn btn-danger btn-sm w-full">Batalkan Pesanan & Kembalikan Stok</button>
                    </form>
                </div>
            @elseif ($order->order_status === 'shipped')
                {{-- Edit nomor resi bila salah ketik --}}
                <div class="card p-6 print:hidden" x-data="{ editing: false }">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-bold">Koreksi Nomor Resi</h2>
                        <button type="button" @click="editing = !editing" class="text-xs font-semibold text-primary hover:underline" x-text="editing ? 'Batal' : 'Ubah Resi'"></button>
                    </div>
                    <form x-show="editing" x-cloak method="POST" action="{{ route('seller.orders.tracking', $order) }}" class="mt-4 space-y-3">
                        @csrf @method('PATCH')
                        <div>
                            <label class="label">Kurir</label>
                            <select name="courier" required class="input">
                                @foreach (['JNE', 'J&T', 'SiCepat', 'AnterAja', 'Pos Indonesia', 'Kurir Toko'] as $c)
                                    <option value="{{ $c }}" @selected($order->courier === $c)>{{ $c }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="label">Nomor Resi Baru</label>
                            <input name="tracking_number" value="{{ old('tracking_number', $order->tracking_number) }}" required minlength="6" class="input font-mono">
                        </div>
                        <button class="btn btn-primary btn-sm w-full">Simpan Perubahan Resi</button>
                    </form>
                </div>
            @endif
        </div>
    </div>
</x-layouts.seller>
