<x-layouts.app :title="'Pembayaran '.$trx->invoice_number">
    <div class="container-page py-6 sm:py-8">
        <div class="mx-auto max-w-3xl">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <a href="{{ route('orders.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-stone-600 hover:text-primary">
                    <x-icon name="arrow-left" class="h-4 w-4" /> Pesanan Saya
                </a>
                @if ($trx->payment_status === 'paid')
                    <div class="flex flex-wrap items-center gap-2 print:hidden">
                        <a href="{{ route('payment.invoice-pdf', $trx->invoiceSlug()) }}" class="btn btn-primary btn-sm">
                            <x-icon name="download" class="h-4 w-4" /> Unduh Invoice PDF
                        </a>
                        <button type="button" onclick="window.print()" class="btn btn-outline btn-sm">
                            <x-icon name="printer" class="h-4 w-4" /> Cetak
                        </button>
                    </div>
                @endif
            </div>

            {{-- ================= STATUS HEADER ================= --}}
            <div class="card overflow-hidden">
                @if ($trx->payment_status === 'pending')
                    <div class="bg-primary px-6 py-6 text-white">
                        <div class="flex flex-wrap items-center justify-between gap-4">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wider text-white/70">Menunggu Pembayaran</p>
                                <h1 class="mt-1 text-2xl font-extrabold">{{ rupiah($trx->grand_total) }}</h1>
                                <p class="mt-1 font-mono text-xs text-white/80">{{ $trx->invoice_number }}</p>
                            </div>
                            <div class="rounded-2xl bg-white/15 px-4 py-3 text-right backdrop-blur"
                                 x-data="countdown(@js($trx->expires_at->toIso8601String()))">
                                <p class="text-[11px] uppercase tracking-wider text-white/75">Batas Waktu</p>
                                <p class="mt-0.5 font-mono text-xl font-extrabold" x-text="left">--:--:--</p>
                                <p class="text-[11px] text-white/75">{{ $trx->expires_at->translatedFormat('d M Y, H:i') }} WIB</p>
                            </div>
                        </div>
                    </div>

                    {{-- Instruksi Pembayaran --}}
                    <div class="p-6 space-y-5">
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-canvas p-4 ring-1 ring-line">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Metode Pembayaran</p>
                                <p class="mt-0.5 text-base font-bold text-ink">{{ $trx->paymentMethodLabel() }}</p>
                                <p class="mt-0.5 text-xs text-stone-500">Ref: <span class="font-mono">{{ $trx->payment_reference }}</span></p>
                            </div>
                            <span class="badge-accent-soft">
                                {{ ($trx->payment_details['mode'] ?? 'simulation') === 'midtrans' ? 'Midtrans Sandbox' : 'Mode Simulasi' }}
                            </span>
                        </div>

                        @if (! empty($trx->payment_details['va_number']))
                            <div class="rounded-2xl border border-line bg-card p-5" x-data="{ copied: false }">
                                <p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Nomor Virtual Account</p>
                                <div class="mt-2 flex flex-wrap items-center justify-between gap-3">
                                    <p class="font-mono text-2xl font-extrabold tracking-wider text-ink">{{ $trx->payment_details['va_number'] }}</p>
                                    <button type="button"
                                            @click="navigator.clipboard.writeText(@js($trx->payment_details['va_number'])); copied = true; $store.toast.push('Nomor VA disalin!'); setTimeout(() => copied = false, 2000)"
                                            class="btn btn-outline btn-sm">
                                        <x-icon name="copy" class="h-4 w-4" />
                                        <span x-text="copied ? 'Tersalin' : 'Salin VA'"></span>
                                    </button>
                                </div>
                                <p class="mt-3 text-xs text-stone-500">Transfer tepat sesuai nominal <b class="text-ink">{{ rupiah($trx->grand_total) }}</b> melalui m-Banking, ATM, atau Internet Banking.</p>
                            </div>
                        @else
                            <div class="flex flex-col items-center rounded-2xl border border-line bg-card p-6 text-center">
                                <p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Scan QRIS / E-Wallet</p>
                                @if (! empty($trx->payment_details['actions']['generate-qr-code']))
                                    <img src="{{ $trx->payment_details['actions']['generate-qr-code'] }}" alt="QR Pembayaran" class="mt-3 h-48 w-48 rounded-xl ring-1 ring-line">
                                @elseif (! empty($trx->payment_details['qr_string']))
                                    <div x-data="qrBox(@js($trx->payment_details['qr_string']))" class="mt-3 flex flex-col items-center">
                                        <div x-html="svg" class="h-48 w-48 overflow-hidden rounded-2xl bg-white p-2 ring-1 ring-line"></div>
                                        <span class="mt-1.5 font-mono text-[10px] text-stone-500">
                                            {{ ($trx->payment_details['mode'] ?? 'simulation') === 'midtrans' ? 'MIDTRANS QRIS' : 'QRIS SIMULASI (TER-ENCODE)' }}
                                        </span>
                                    </div>
                                @else
                                    <div class="mt-3 flex h-44 w-44 flex-col items-center justify-center rounded-2xl bg-canvas ring-1 ring-line">
                                        <x-icon name="qr" class="h-24 w-24 text-ink" stroke="1.3" />
                                    </div>
                                @endif
                                <p class="mt-3 text-xs text-stone-500">Scan menggunakan aplikasi GoPay, OVO, Dana, ShopeePay, atau Mobile Banking Anda.</p>
                            </div>
                        @endif

                        {{-- Cek status pembayaran manual (sinkronisasi ke Midtrans) --}}
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-canvas px-4 py-3 text-xs print:hidden">
                            <span class="text-stone-600">Sudah melakukan transfer? Tekan tombol di samping untuk memperbarui status.</span>
                            <form method="POST" action="{{ route('payment.check', $trx->invoiceSlug()) }}">
                                @csrf
                                <button class="btn btn-outline btn-sm">Cek Status Pembayaran</button>
                            </form>
                        </div>

                        {{-- Panel Simulasi Pembayaran (Sandbox / Demo — otomatis hilang di production) --}}
                        @if ($canSimulate)
                        <div class="rounded-2xl border border-dashed border-accent/60 bg-accent-soft p-5 print:hidden">
                            <div class="flex items-start gap-3">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-accent text-white">
                                    <x-icon name="sparkles" class="h-5 w-5" />
                                </div>
                                <div class="flex-1">
                                    <h3 class="text-sm font-bold text-ink">Simulasi Pembayaran (Sandbox / Demo)</h3>
                                    <p class="mt-0.5 text-xs text-stone-600">Gunakan tombol berikut untuk menguji alur pembayaran lunas, kadaluarsa, atau gagal tanpa uang asli.</p>
                                    <div class="mt-4 flex flex-wrap gap-2">
                                        <form method="POST" action="{{ route('payment.simulate', $trx->invoiceSlug()) }}">
                                            @csrf
                                            <input type="hidden" name="action" value="paid">
                                            <button class="btn btn-primary btn-sm"><x-icon name="check-circle" class="h-4 w-4" /> Simulasi Bayar Lunas</button>
                                        </form>
                                        <form method="POST" action="{{ route('payment.simulate', $trx->invoiceSlug()) }}">
                                            @csrf
                                            <input type="hidden" name="action" value="expired">
                                            <button class="btn btn-outline btn-sm"><x-icon name="clock" class="h-4 w-4" /> Simulasi Kadaluarsa</button>
                                        </form>
                                        <form method="POST" action="{{ route('payment.simulate', $trx->invoiceSlug()) }}">
                                            @csrf
                                            <input type="hidden" name="action" value="failed">
                                            <button class="btn btn-danger-outline btn-sm"><x-icon name="x-circle" class="h-4 w-4" /> Simulasi Gagal</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                        @endif
                    </div>
                @elseif ($trx->payment_status === 'paid')
                    <div class="bg-primary px-6 py-7 text-white">
                        <div class="flex flex-wrap items-center gap-4">
                            <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-white/15">
                                <x-icon name="check-circle" class="h-8 w-8 text-white" />
                            </div>
                            <div class="flex-1">
                                <span class="badge bg-white/20 text-white ring-white/30">Bukti Pembayaran Lunas</span>
                                <h1 class="mt-1 text-2xl font-extrabold">{{ $trx->invoice_number }}</h1>
                                <p class="mt-0.5 text-xs text-white/80">Dibayar pada {{ $trx->paid_at?->translatedFormat('d F Y, H:i') }} WIB via {{ $trx->paymentMethodLabel() }}</p>
                            </div>
                            <div class="text-right">
                                <p class="text-xs text-white/75">Total Dibayar</p>
                                <p class="text-2xl font-extrabold">{{ rupiah($trx->grand_total) }}</p>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="bg-rose-700 px-6 py-6 text-white">
                        <div class="flex items-center gap-4">
                            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/15">
                                <x-icon name="x-circle" class="h-7 w-7" />
                            </div>
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wider text-white/75">{{ $trx->statusLabel() }}</p>
                                <h1 class="text-xl font-extrabold">{{ $trx->invoice_number }}</h1>
                                <p class="mt-0.5 text-xs text-white/80">Transaksi ini tidak berhasil / dibatalkan. Stok produk telah dikembalikan secara otomatis.</p>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- ================= RINCIAN SUB-PESANAN (ORDER SPLITTING) ================= --}}
                <div class="border-t border-line p-6">
                    <div class="mb-4 flex items-center justify-between">
                        <h2 class="font-bold">Rincian Pesanan ({{ $trx->orders->count() }} Toko)</h2>
                        <x-status-badge :status="$trx->payment_status" :label="$trx->statusLabel()" />
                    </div>

                    <div class="space-y-4">
                        @foreach ($trx->orders as $order)
                            <div class="rounded-2xl bg-canvas/60 p-4 ring-1 ring-line">
                                <div class="mb-3 flex flex-wrap items-center justify-between gap-2 border-b border-line pb-2.5">
                                    <div class="flex items-center gap-2">
                                        <x-icon name="store" class="h-4 w-4 text-primary" />
                                        <span class="font-bold">{{ $order->store->store_name }}</span>
                                        <span class="font-mono text-xs text-stone-500">· {{ $order->orderCode() }}</span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <x-status-badge :status="$order->order_status" :label="$order->statusLabel()" />
                                        <a href="{{ route('orders.show', $order) }}" class="text-xs font-semibold text-primary hover:underline print:hidden">Detail</a>
                                    </div>
                                </div>

                                <div class="space-y-2.5">
                                    @foreach ($order->items as $item)
                                        <div class="flex items-center gap-3">
                                            <img src="{{ $item->image() }}" alt="" class="h-12 w-12 rounded-lg object-cover ring-1 ring-line">
                                            <div class="min-w-0 flex-1">
                                                <p class="truncate text-sm font-semibold">{{ $item->product_name_snapshot }}</p>
                                                @if ($item->variant_snapshot)
                                                    <p class="text-[11px] font-medium text-primary">{{ $item->variant_snapshot }}</p>
                                                @endif
                                                <p class="text-xs text-stone-500">{{ $item->quantity }} × {{ rupiah($item->price_snapshot) }} · {{ $item->weight_snapshot * $item->quantity }} g</p>
                                            </div>
                                            <p class="text-sm font-bold">{{ rupiah($item->lineTotal()) }}</p>
                                        </div>
                                    @endforeach
                                </div>

                                <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-line pt-2.5 text-xs text-stone-600">
                                    <span>Ongkir ({{ $order->distance_km }} km · {{ max(1, ceil($order->totalWeight() / 1000)) }} kg)</span>
                                    <span class="font-bold text-ink">{{ rupiah($order->shipping_cost) }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- Ringkasan biaya transaksi induk --}}
                    <dl class="mt-6 space-y-2 border-t border-line pt-4 text-sm">
                        <div class="flex justify-between"><dt class="text-stone-500">Total Harga Produk</dt><dd class="font-semibold">{{ rupiah($trx->total_product_price) }}</dd></div>
                        <div class="flex justify-between"><dt class="text-stone-500">Total Ongkos Kirim</dt><dd class="font-semibold">{{ rupiah($trx->total_shipping_cost) }}</dd></div>
                        @if ($trx->discount_amount > 0)
                            <div class="flex justify-between text-accent"><dt>Diskon Voucher {{ ($trx->voucher_code_snapshot ?: $trx->voucher?->code) ? '('.($trx->voucher_code_snapshot ?: $trx->voucher->code).')' : '' }}</dt><dd class="font-semibold">- {{ rupiah($trx->discount_amount) }}</dd></div>
                        @endif
                        <div class="flex justify-between border-t border-line pt-3 text-base font-extrabold">
                            <dt>Grand Total</dt>
                            <dd>{{ rupiah($trx->grand_total) }}</dd>
                        </div>
                    </dl>

                    @if ($firstOrder = $trx->orders->first())
                        @php $addr = $firstOrder->address_snapshot; @endphp
                        <div class="mt-5 rounded-xl bg-canvas p-4 text-xs text-stone-600">
                            <p class="font-bold text-ink">Alamat Pengiriman</p>
                            <p class="mt-1 font-semibold">{{ $addr['recipient_name'] ?? '-' }} ({{ $addr['phone'] ?? '-' }})</p>
                            <p class="mt-0.5">{{ $addr['full_address'] ?? '-' }}</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
