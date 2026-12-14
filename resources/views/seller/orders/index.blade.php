<x-layouts.seller title="Pesanan Masuk" heading="Pesanan Masuk" subheading="Kemas pesanan dan input nomor resi pengiriman. Informasi pembeli dibatasi sesuai privasi.">
    {{-- Filter tab & pencarian --}}
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div class="scroll-thin flex gap-2 overflow-x-auto pb-1">
            @foreach (['processed' => 'Perlu Dikirim', 'shipped' => 'Dikirim', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan', 'all' => 'Semua'] as $key => $label)
                <a href="{{ route('seller.orders.index', ['status' => $key]) }}" class="tab {{ $status === $key ? 'tab-active' : '' }}">
                    {{ $label }}
                    @if ($key !== 'all' && ($counts[$key] ?? 0) > 0)
                        <span class="ml-1 rounded-full px-1.5 py-0.5 text-[11px] {{ $status === $key ? 'bg-white/20 text-white' : 'bg-accent-soft text-accent' }}">{{ $counts[$key] }}</span>
                    @endif
                </a>
            @endforeach
        </div>
        <form method="GET" class="flex gap-2">
            <input type="hidden" name="status" value="{{ $status }}">
            <input name="search" value="{{ $search }}" class="input w-56" placeholder="Cari kode / penerima / resi…">
            <button class="btn btn-primary btn-sm">Cari</button>
        </form>
    </div>

    @if ($orders->isEmpty())
        <x-empty-state icon="truck" title="Tidak ada pesanan pada tab ini" description="Pesanan yang sudah dibayar oleh pembeli akan otomatis masuk di sini." />
    @else
        <div class="space-y-4">
            @foreach ($orders as $order)
                @php $addr = $order->address_snapshot; @endphp
                <div class="card overflow-hidden">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line bg-stone-50/60 px-5 py-3 text-sm">
                        <div class="flex items-center gap-2">
                            <span class="font-mono font-bold">{{ $order->orderCode() }}</span>
                            <span class="text-xs text-stone-500">· {{ $order->created_at->translatedFormat('d M Y, H:i') }} WIB</span>
                        </div>
                        <x-status-badge :status="$order->order_status" :label="$order->statusLabel()" />
                    </div>

                    <div class="grid gap-5 p-5 lg:grid-cols-12">
                        {{-- Daftar barang --}}
                        <div class="space-y-3 lg:col-span-6">
                            @foreach ($order->items as $item)
                                <div class="flex items-center gap-3">
                                    <img src="{{ $item->image() }}" alt="" class="h-14 w-14 rounded-xl object-cover ring-1 ring-line">
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-bold">{{ $item->product_name_snapshot }}</p>
                                        <p class="text-xs text-stone-500">{{ $item->quantity }} × {{ rupiah($item->price_snapshot) }} · {{ $item->weight_snapshot * $item->quantity }} g</p>
                                    </div>
                                    <p class="text-sm font-bold">{{ rupiah($item->lineTotal()) }}</p>
                                </div>
                            @endforeach
                            <div class="flex items-center justify-between border-t border-line pt-2 text-sm">
                                <span class="text-stone-500">Subtotal Produk</span>
                                <span class="font-extrabold text-primary">{{ rupiah($order->subtotal) }}</span>
                            </div>
                        </div>

                        {{-- Info Penerima (FR-SEL-02: terbatas pada nama penerima, alamat, no. HP, resi) --}}
                        <div class="rounded-2xl bg-canvas/70 p-4 text-xs lg:col-span-6">
                            <p class="font-bold uppercase tracking-wide text-stone-500">Tujuan Pengiriman</p>
                            <p class="mt-1.5 text-sm font-bold text-ink">{{ $addr['recipient_name'] ?? '-' }}</p>
                            <p class="text-stone-600">{{ $addr['phone'] ?? '-' }}</p>
                            <p class="mt-1 text-stone-600">{{ $addr['full_address'] ?? '-' }}</p>
                            @if ($order->buyer_note)
                                <p class="mt-2 rounded-lg bg-accent-soft px-2.5 py-1.5 text-accent"><b>Catatan pembeli:</b> {{ $order->buyer_note }}</p>
                            @endif

                            @if ($order->tracking_number)
                                <div class="mt-3 flex items-center gap-2 rounded-xl bg-card px-3 py-2 ring-1 ring-line">
                                    <x-icon name="truck" class="h-4 w-4 text-primary" />
                                    <span class="font-mono font-bold text-primary">{{ $order->courier ? $order->courier.' · ' : '' }}{{ $order->tracking_number }}</span>
                                </div>
                            @elseif ($order->order_status === 'processed')
                                <form method="POST" action="{{ route('seller.orders.ship', $order) }}" class="mt-4 space-y-2 border-t border-line pt-3">
                                    @csrf @method('PATCH')
                                    <p class="font-bold text-ink">Kirim Pesanan (Wajib Input Nomor Resi)</p>
                                    <div class="flex flex-wrap gap-2">
                                        <select name="courier" required class="input w-28 py-2 text-xs">
                                            @foreach (['JNE', 'J&T', 'SiCepat', 'AnterAja', 'Pos Indonesia', 'Kurir Toko'] as $c)
                                                <option value="{{ $c }}">{{ $c }}</option>
                                            @endforeach
                                        </select>
                                        <input name="tracking_number" required minlength="6" class="input flex-1 py-2 text-xs font-mono" placeholder="Masukkan nomor resi…">
                                        <button class="btn btn-primary btn-sm">Kirim Barang</button>
                                    </div>
                                </form>
                            @endif
                        </div>
                    </div>

                    <div class="flex justify-end border-t border-line px-5 py-2.5">
                        <a href="{{ route('seller.orders.show', $order) }}" class="text-xs font-semibold text-primary hover:underline">Lihat Detail & Label Pengiriman →</a>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="mt-5">{{ $orders->links() }}</div>
    @endif
</x-layouts.seller>
