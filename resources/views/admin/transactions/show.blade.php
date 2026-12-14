<x-layouts.admin :title="'Transaksi '.$trx->invoice_number" :heading="$trx->invoice_number" :subheading="'Dibuat '.$trx->created_at->translatedFormat('d F Y, H:i').' WIB oleh '.$trx->user->displayName()">
    <x-slot:actions>
        <a href="{{ route('admin.transactions.index') }}" class="btn btn-ghost btn-sm"><x-icon name="arrow-left" class="h-4 w-4" /> Kembali</a>
    </x-slot:actions>

    <div class="grid gap-6 lg:grid-cols-12">
        <div class="space-y-4 lg:col-span-8">
            @foreach ($trx->orders as $order)
                @php $addr = $order->address_snapshot; @endphp
                <div class="card overflow-hidden">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line bg-stone-50/60 px-5 py-3.5 text-sm">
                        <div class="flex items-center gap-2">
                            <x-icon name="store" class="h-4 w-4 text-primary" />
                            <span class="font-bold">{{ $order->store->store_name }}</span>
                            <span class="font-mono text-xs text-stone-500">· {{ $order->orderCode() }}</span>
                        </div>
                        <x-status-badge :status="$order->order_status" :label="$order->statusLabel()" />
                    </div>
                    <div class="divide-y divide-line px-5">
                        @foreach ($order->items as $item)
                            <div class="flex items-center gap-4 py-3.5">
                                <img src="{{ $item->image() }}" alt="" class="h-14 w-14 rounded-xl object-cover ring-1 ring-line">
                                <div class="min-w-0 flex-1">
                                    <p class="font-semibold">{{ $item->product_name_snapshot }}</p>
                                    <p class="text-xs text-stone-500">{{ $item->quantity }} × {{ rupiah($item->price_snapshot) }} · {{ $item->weight_snapshot }} g</p>
                                </div>
                                <p class="font-bold">{{ rupiah($item->lineTotal()) }}</p>
                            </div>
                        @endforeach
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-2 border-t border-line bg-canvas/60 px-5 py-3 text-xs text-stone-600">
                        <div>
                            <p><b>Penerima:</b> {{ $addr['recipient_name'] ?? '-' }} ({{ $addr['phone'] ?? '-' }})</p>
                            <p>{{ $addr['full_address'] ?? '-' }}</p>
                            @if ($order->tracking_number)
                                <p class="mt-1 font-mono font-bold text-primary">Resi: {{ $order->courier ? $order->courier.' · ' : '' }}{{ $order->tracking_number }}</p>
                            @endif
                        </div>
                        <div class="text-right">
                            <p>Subtotal: <b class="text-ink">{{ rupiah($order->subtotal) }}</b></p>
                            <p>Ongkir ({{ $order->distance_km }} km): <b class="text-ink">{{ rupiah($order->shipping_cost) }}</b></p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="space-y-4 lg:col-span-4">
            <div class="card p-6">
                <div class="flex items-center justify-between">
                    <h2 class="font-bold">Ringkasan Pembayaran</h2>
                    <x-status-badge :status="$trx->payment_status" :label="$trx->statusLabel()" />
                </div>
                <dl class="mt-4 space-y-2.5 text-sm">
                    <div class="flex justify-between"><dt class="text-stone-500">Pembeli</dt><dd class="font-semibold">{{ $trx->user->displayName() }} ({{ '@'.$trx->user->username }})</dd></div>
                    <div class="flex justify-between"><dt class="text-stone-500">Metode</dt><dd class="font-semibold">{{ $trx->paymentMethodLabel() }}</dd></div>
                    <div class="flex justify-between"><dt class="text-stone-500">Referensi</dt><dd class="font-mono text-xs">{{ $trx->payment_reference ?: '-' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-stone-500">Dibayar Pada</dt><dd class="text-xs">{{ $trx->paid_at ? $trx->paid_at->translatedFormat('d M Y, H:i') : '-' }}</dd></div>
                    <div class="my-3 h-px bg-line"></div>
                    <div class="flex justify-between"><dt class="text-stone-500">Total Produk</dt><dd class="font-semibold">{{ rupiah($trx->total_product_price) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-stone-500">Total Ongkir</dt><dd class="font-semibold">{{ rupiah($trx->total_shipping_cost) }}</dd></div>
                    @if ($trx->discount_amount > 0)
                        <div class="flex justify-between text-accent"><dt>Diskon {{ $trx->voucher_code_snapshot ?: $trx->voucher?->code }}</dt><dd class="font-semibold">- {{ rupiah($trx->discount_amount) }}</dd></div>
                    @endif
                    <div class="flex justify-between border-t border-line pt-3 text-base font-extrabold">
                        <dt>Grand Total</dt>
                        <dd>{{ rupiah($trx->grand_total) }}</dd>
                    </div>
                </dl>
            </div>
        </div>
    </div>
</x-layouts.admin>
