<x-layouts.seller title="Ringkasan Toko" heading="Ringkasan Toko" :subheading="$store->store_name.' · '.$store->city()">
    <x-slot:actions>
        <a href="{{ route('seller.products.create') }}" class="btn btn-primary btn-sm"><x-icon name="plus" class="h-4 w-4" /> Tambah Produk</a>
        <a href="{{ route('seller.orders.index') }}" class="btn btn-outline btn-sm"><x-icon name="truck" class="h-4 w-4" /> Pesanan Masuk</a>
    </x-slot:actions>

    {{-- Stat cards --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="card p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wide text-stone-500">Penjualan Hari Ini</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-primary-soft text-primary"><x-icon name="chart" class="h-5 w-5" /></span>
            </div>
            <p class="mt-3 text-2xl font-extrabold">{{ rupiah($stats['today_revenue']) }}</p>
            <p class="mt-1 text-xs text-stone-500">{{ $stats['today_orders'] }} pesanan hari ini · Bulan ini {{ rupiah($stats['month_revenue']) }}</p>
        </div>

        <a href="{{ route('seller.orders.index', ['status' => 'processed']) }}" class="card p-5 transition hover:ring-primary/40">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wide text-stone-500">Perlu Dikirim</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-accent-soft text-accent"><x-icon name="truck" class="h-5 w-5" /></span>
            </div>
            <p class="mt-3 text-2xl font-extrabold">{{ $stats['to_ship'] }}</p>
            <p class="mt-1 text-xs text-stone-500">{{ $stats['shipped'] }} sedang dalam pengiriman</p>
        </a>

        <a href="{{ route('seller.balance') }}" class="card p-5 transition hover:ring-primary/40">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wide text-stone-500">Saldo Aktif</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-primary-soft text-primary"><x-icon name="wallet" class="h-5 w-5" /></span>
            </div>
            <p class="mt-3 text-2xl font-extrabold text-primary">{{ rupiah($stats['balance']) }}</p>
            <p class="mt-1 text-xs text-stone-500">Siap ditarik ke {{ $store->bank_name }}</p>
        </a>

        <a href="{{ route('seller.products.index') }}" class="card p-5 transition hover:ring-primary/40">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wide text-stone-500">Total Produk</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-canvas text-ink"><x-icon name="cube" class="h-5 w-5" /></span>
            </div>
            <p class="mt-3 text-2xl font-extrabold">{{ $stats['products'] }}</p>
            <p class="mt-1 text-xs {{ $stats['low_stock'] > 0 ? 'font-semibold text-accent' : 'text-stone-500' }}">
                {{ $stats['low_stock'] > 0 ? $stats['low_stock'].' produk stok menipis (≤ 5)' : 'Semua stok aman' }}
            </p>
        </a>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-12">
        {{-- Grafik 7 hari terakhir --}}
        <div class="card p-6 lg:col-span-7">
            <div class="mb-5 flex items-center justify-between">
                <div>
                    <h2 class="font-bold">Omzet 7 Hari Terakhir</h2>
                    <p class="text-xs text-stone-500">Pesanan terbayar (diproses, dikirim, selesai)</p>
                </div>
                <a href="{{ route('seller.reports') }}" class="text-xs font-semibold text-primary hover:underline">Laporan Lengkap →</a>
            </div>
            @php $max = max(1, (float) $chart->max('value')); @endphp
            <div class="flex h-52 items-end gap-3 pt-6">
                @foreach ($chart as $bar)
                    @php $pct = round(($bar['value'] / $max) * 100); @endphp
                    <div class="group flex flex-1 flex-col items-center gap-2">
                        <div class="relative flex h-40 w-full items-end justify-center">
                            <span class="pointer-events-none absolute -top-7 whitespace-nowrap rounded-md bg-ink px-2 py-0.5 text-[10px] font-semibold text-white opacity-0 transition group-hover:opacity-100">
                                {{ rupiah($bar['value']) }}
                            </span>
                            <div class="w-full max-w-10 rounded-t-xl transition-all {{ $bar['value'] > 0 ? 'bg-primary group-hover:bg-primary-hover' : 'bg-line/70' }}"
                                 style="height: {{ max(6, $pct) }}%"></div>
                        </div>
                        <div class="text-center">
                            <p class="text-xs font-bold">{{ $bar['label'] }}</p>
                            <p class="text-[10px] text-stone-400">{{ $bar['date'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Stok menipis --}}
        <div class="card p-6 lg:col-span-5">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="font-bold">Stok Perlu Diisi</h2>
                <a href="{{ route('seller.products.index', ['filter' => 'low']) }}" class="text-xs font-semibold text-primary hover:underline">Lihat semua</a>
            </div>
            @if ($lowStock->isEmpty())
                <div class="rounded-2xl bg-canvas p-6 text-center text-sm text-stone-500">Semua produk memiliki stok yang cukup.</div>
            @else
                <div class="space-y-3">
                    @foreach ($lowStock as $p)
                        <div class="flex items-center gap-3 rounded-xl bg-canvas/70 p-3">
                            <img src="{{ $p->image }}" alt="" class="h-11 w-11 rounded-lg object-cover ring-1 ring-line">
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold">{{ $p->name }}</p>
                                <p class="text-xs font-semibold text-accent">Sisa {{ $p->stock }} pcs</p>
                            </div>
                            <a href="{{ route('seller.products.edit', $p) }}" class="btn btn-outline btn-sm">Restok</a>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- Pesanan Masuk Terbaru --}}
    <div class="card mt-6 overflow-hidden">
        <div class="flex items-center justify-between border-b border-line px-6 py-4">
            <h2 class="font-bold">Pesanan Masuk Terbaru</h2>
            <a href="{{ route('seller.orders.index') }}" class="text-xs font-semibold text-primary hover:underline">Kelola Pesanan →</a>
        </div>
        @if ($recentOrders->isEmpty())
            <div class="p-8 text-center text-sm text-stone-500">Belum ada pesanan masuk.</div>
        @else
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Penerima</th>
                            <th>Barang</th>
                            <th>Subtotal</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($recentOrders as $order)
                            <tr>
                                <td class="font-mono text-xs font-bold">{{ $order->orderCode() }}</td>
                                <td>
                                    <p class="font-semibold">{{ $order->address_snapshot['recipient_name'] ?? '-' }}</p>
                                    <p class="text-xs text-stone-500">{{ $order->address_snapshot['phone'] ?? '-' }}</p>
                                </td>
                                <td class="text-xs text-stone-600">{{ $order->items->sum('quantity') }} item ({{ $order->items->first()?->product_name_snapshot }})</td>
                                <td class="font-bold">{{ rupiah($order->subtotal) }}</td>
                                <td><x-status-badge :status="$order->order_status" :label="$order->statusLabel()" /></td>
                                <td class="text-right"><a href="{{ route('seller.orders.show', $order) }}" class="btn btn-outline btn-sm">Kelola</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-layouts.seller>
