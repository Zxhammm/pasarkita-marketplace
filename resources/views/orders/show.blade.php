<x-layouts.app :title="'Detail Pesanan '.$order->orderCode()">
    <div class="container-page py-6 sm:py-8">
        <div class="mx-auto max-w-4xl">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <a href="{{ route('orders.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-stone-600 hover:text-primary">
                    <x-icon name="arrow-left" class="h-4 w-4" /> Kembali ke Pesanan Saya
                </a>
                <a href="{{ route('payment.show', $order->transaction->invoiceSlug()) }}" class="btn btn-outline btn-sm">
                    <x-icon name="receipt" class="h-4 w-4" /> Lihat Bukti Transaksi ({{ $order->transaction->invoice_number }})
                </a>
            </div>

            <div class="card p-6">
                <div class="flex flex-wrap items-start justify-between gap-4 border-b border-line pb-5">
                    <div>
                        <p class="font-mono text-xs text-stone-500">{{ $order->orderCode() }} · {{ $order->transaction->invoice_number }}</p>
                        <h1 class="mt-1 text-2xl font-extrabold">{{ $order->store->store_name }}</h1>
                        <p class="mt-1 text-xs text-stone-500">Dipesan pada {{ $order->created_at->translatedFormat('d F Y, H:i') }} WIB</p>
                    </div>
                    <x-status-badge :status="$order->order_status" :label="$order->statusLabel()" class="text-sm px-3 py-1" />
                </div>

                {{-- Timeline status --}}
                @if ($order->order_status !== 'cancelled')
                    @php
                        $steps = [
                            ['unpaid', 'Pesanan Dibuat', $order->created_at],
                            ['processed', 'Dibayar & Diproses', $order->transaction->paid_at],
                            ['shipped', 'Dikirim', $order->shipped_at],
                            ['completed', 'Selesai', $order->completed_at],
                        ];
                        $orderRank = ['unpaid' => 0, 'processed' => 1, 'shipped' => 2, 'completed' => 3][$order->order_status] ?? 0;
                    @endphp
                    <div class="my-6 grid grid-cols-2 gap-3 sm:grid-cols-4">
                        @foreach ($steps as $idx => [$key, $label, $ts])
                            @php $done = $idx <= $orderRank; @endphp
                            <div class="rounded-xl p-3 ring-1 {{ $done ? 'bg-primary-soft/60 ring-primary/30' : 'bg-canvas/50 ring-line' }}">
                                <div class="flex items-center gap-2">
                                    <span class="flex h-6 w-6 items-center justify-center rounded-full text-xs font-bold {{ $done ? 'bg-primary text-white' : 'bg-stone-200 text-stone-500' }}">
                                        @if ($done)<x-icon name="check" class="h-3.5 w-3.5" stroke="3" />@else {{ $idx + 1 }} @endif
                                    </span>
                                    <span class="text-xs font-bold {{ $done ? 'text-primary' : 'text-stone-500' }}">{{ $label }}</span>
                                </div>
                                <p class="mt-1.5 pl-8 text-[11px] text-stone-500">{{ $ts ? $ts->translatedFormat('d M, H:i') : 'Menunggu' }}</p>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="my-5 rounded-xl bg-rose-50 p-4 text-sm text-rose-700">
                        <p class="font-semibold">Pesanan ini telah dibatalkan. Stok produk telah dikembalikan ke penjual.</p>
                        @if ($order->cancel_reason)
                            <p class="mt-1 text-xs text-rose-800"><b>Alasan:</b> {{ $order->cancel_reason }}</p>
                        @endif
                    </div>
                @endif

                {{-- Info Pengiriman & Resi --}}
                @php $addr = $order->address_snapshot; @endphp
                <div class="grid gap-4 md:grid-cols-2">
                    <div class="rounded-2xl bg-canvas/70 p-4 ring-1 ring-line">
                        <h3 class="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wide text-stone-500">
                            <x-icon name="map-pin" class="h-4 w-4 text-primary" /> Alamat Tujuan
                        </h3>
                        <p class="mt-2 font-bold">{{ $addr['recipient_name'] ?? '-' }} <span class="font-normal text-stone-500">({{ $addr['label'] ?? 'Alamat' }})</span></p>
                        <p class="text-sm text-stone-600">{{ $addr['phone'] ?? '-' }}</p>
                        <p class="mt-1 text-sm text-stone-600">{{ $addr['full_address'] ?? '-' }}</p>
                    </div>
                    <div class="rounded-2xl bg-canvas/70 p-4 ring-1 ring-line">
                        <h3 class="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wide text-stone-500">
                            <x-icon name="truck" class="h-4 w-4 text-primary" /> Info Pengiriman
                        </h3>
                        <p class="mt-2 text-sm">Jarak pengiriman: <b>{{ $order->distance_km }} km</b> · Berat: <b>{{ number_format($order->totalWeight(), 0, ',', '.') }} g</b></p>
                        @if (! empty($addr['shipping_service_label']))
                            <p class="mt-1 text-xs text-stone-600">Layanan: <b class="text-ink">{{ $addr['shipping_service_label'] }}</b></p>
                        @endif
                        @if ($order->tracking_number)
                            <div class="mt-3 flex items-center justify-between gap-2 rounded-xl bg-card px-3 py-2 ring-1 ring-line" x-data>
                                <div>
                                    <p class="text-[11px] text-stone-500">{{ $order->courier ?: 'Kurir' }} · Nomor Resi</p>
                                    <p class="font-mono text-sm font-extrabold text-primary">{{ $order->tracking_number }}</p>
                                </div>
                                <button type="button" @click="navigator.clipboard.writeText(@js($order->tracking_number)); $store.toast.push('Nomor resi disalin!')" class="btn btn-ghost btn-sm">
                                    <x-icon name="copy" class="h-4 w-4" />
                                </button>
                            </div>
                        @else
                            <p class="mt-2 text-xs text-stone-500">Nomor resi akan muncul setelah penjual mengirim pesanan.</p>
                        @endif
                        @if ($order->buyer_note)
                            <div class="mt-3 rounded-xl bg-accent-soft px-3 py-2 text-xs text-accent">
                                <b>Catatan Anda:</b> {{ $order->buyer_note }}
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Daftar Barang + Form Ulasan (jika status completed) --}}
                <div class="mt-6">
                    <h2 class="mb-3 text-sm font-bold uppercase tracking-wide text-stone-500">Daftar Barang</h2>
                    <div class="divide-y divide-line rounded-2xl ring-1 ring-line">
                        @foreach ($order->items as $item)
                            <div class="p-4">
                                <div class="flex items-center gap-4">
                                    <img src="{{ $item->image() }}" alt="" class="h-16 w-16 rounded-xl object-cover ring-1 ring-line">
                                    <div class="min-w-0 flex-1">
                                        <p class="font-semibold">{{ $item->product_name_snapshot }}</p>
                                        @if ($item->variant_snapshot)
                                            <span class="mt-0.5 inline-flex rounded-md bg-canvas px-2 py-0.5 text-[11px] font-semibold text-stone-700 ring-1 ring-line">{{ $item->variant_snapshot }}</span>
                                        @endif
                                        <p class="text-xs text-stone-500">{{ $item->quantity }} × {{ rupiah($item->price_snapshot) }} · {{ $item->weight_snapshot }} g/pcs</p>
                                    </div>
                                    <p class="font-bold">{{ rupiah($item->lineTotal()) }}</p>
                                </div>

                                @if ($order->order_status === 'completed' && $item->product_id)
                                    @if ($item->review)
                                        <div class="mt-3 rounded-xl bg-canvas px-3.5 py-2.5 text-xs">
                                            <span class="font-bold text-amber-500">{{ str_repeat('★', $item->review->rating) }}<span class="text-stone-300">{{ str_repeat('★', 5 - $item->review->rating) }}</span></span>
                                            <span class="ml-1 font-semibold text-ink">Ulasan Anda:</span>
                                            <span class="text-stone-600">{{ $item->review->comment ?: 'Tanpa komentar.' }}</span>
                                        </div>
                                    @else
                                        <div class="mt-3 rounded-xl bg-canvas/80 p-3.5 ring-1 ring-line" x-data="{ open: false, rating: 5 }">
                                            <button type="button" @click="open = !open" class="flex items-center gap-1.5 text-xs font-bold text-primary hover:underline">
                                                <x-icon name="star" class="h-4 w-4" /> Tulis Ulasan & Rating Produk
                                            </button>
                                            <form x-show="open" x-cloak method="POST" action="{{ route('orders.items.review', [$order, $item]) }}" class="mt-3 space-y-3">
                                                @csrf
                                                <input type="hidden" name="rating" :value="rating">
                                                <div class="flex items-center gap-1">
                                                    @for ($s = 1; $s <= 5; $s++)
                                                        <button type="button" @click="rating = {{ $s }}" class="text-2xl leading-none transition" :class="rating >= {{ $s }} ? 'text-amber-500' : 'text-stone-300'">★</button>
                                                    @endfor
                                                    <span class="ml-2 text-xs font-semibold text-stone-600" x-text="rating + ' / 5 bintang'"></span>
                                                </div>
                                                <textarea name="comment" rows="2" maxlength="1000" class="input text-xs" placeholder="Bagaimana kualitas produk & kecepatan pengiriman?"></textarea>
                                                <button class="btn btn-primary btn-sm">Kirim Ulasan</button>
                                            </form>
                                        </div>
                                    @endif
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Ringkasan biaya sub-pesanan --}}
                <dl class="mt-5 space-y-2 border-t border-line pt-4 text-sm">
                    <div class="flex justify-between"><dt class="text-stone-500">Subtotal Produk</dt><dd class="font-semibold">{{ rupiah($order->subtotal) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-stone-500">Ongkos Kirim</dt><dd class="font-semibold">{{ rupiah($order->shipping_cost) }}</dd></div>
                    <div class="flex justify-between border-t border-line pt-3 text-base font-extrabold">
                        <dt>Total Pesanan Toko</dt>
                        <dd>{{ rupiah((float) $order->subtotal + (float) $order->shipping_cost) }}</dd>
                    </div>
                </dl>

                {{-- Aksi Pembeli (FR-BUY-06) --}}
                @php
                    $siblingNames = $order->transaction->orders->where('id', '!=', $order->id)->map(fn ($s) => $s->store->store_name)->join(', ');
                    $cancelConfirm = $siblingNames
                        ? "Membatalkan pesanan ini juga akan membatalkan pesanan dari toko lain dalam invoice yang sama ({$siblingNames}). Stok produk akan dikembalikan. Lanjutkan?"
                        : 'Batalkan pesanan ini? Stok produk akan dikembalikan.';
                @endphp
                <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-line pt-5">
                    <form method="POST" action="{{ route('chat.start', $order->store) }}">
                        @csrf
                        <button class="btn btn-outline btn-sm"><x-icon name="chat" class="h-4 w-4" /> Chat Penjual</button>
                    </form>
                    <div class="flex flex-wrap justify-end gap-3">
                        @if ($order->order_status === 'unpaid')
                            <form method="POST" action="{{ route('orders.cancel', $order) }}" onsubmit="return confirm(@js($cancelConfirm))">
                                @csrf
                                <button class="btn btn-danger-outline"><x-icon name="x-circle" class="h-4 w-4" /> Batalkan Pesanan</button>
                            </form>
                            <a href="{{ route('payment.show', $order->transaction->invoiceSlug()) }}" class="btn btn-primary">Lanjutkan Pembayaran</a>
                        @elseif ($order->order_status === 'shipped')
                            <form method="POST" action="{{ route('orders.confirm', $order) }}" onsubmit="return confirm('Pastikan barang sudah diterima sesuai pesanan. Lanjutkan?')">
                                @csrf
                                <button class="btn btn-primary btn-lg"><x-icon name="check-circle" class="h-5 w-5" /> Pesanan Diterima</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Info jika transaksi induk punya sub-pesanan dari toko lain --}}
            @if ($order->transaction->orders->count() > 1)
                <div class="card mt-5 p-5">
                    <h3 class="text-sm font-bold">Pesanan Lain dalam Transaksi yang Sama ({{ $order->transaction->invoice_number }})</h3>
                    <div class="mt-3 grid gap-2 sm:grid-cols-2">
                        @foreach ($order->transaction->orders->where('id', '!=', $order->id) as $sibling)
                            <a href="{{ route('orders.show', $sibling) }}" class="flex items-center justify-between rounded-xl bg-canvas p-3 text-sm hover:ring-1 hover:ring-primary/40">
                                <div>
                                    <p class="font-bold">{{ $sibling->store->store_name }}</p>
                                    <p class="font-mono text-xs text-stone-500">{{ $sibling->orderCode() }}</p>
                                </div>
                                <x-status-badge :status="$sibling->order_status" :label="$sibling->statusLabel()" />
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>
