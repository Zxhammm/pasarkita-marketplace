<x-layouts.seller title="Laporan Penjualan" heading="Laporan Penjualan" :subheading="'Periode: '.$range['label']">
    <x-slot:actions>
        <a href="{{ route('seller.reports.export', array_merge(request()->query(), ['format' => 'pdf'])) }}" class="btn btn-outline btn-sm">
            <x-icon name="document" class="h-4 w-4" /> Export PDF
        </a>
        <a href="{{ route('seller.reports.export', array_merge(request()->query(), ['format' => 'xlsx'])) }}" class="btn btn-primary btn-sm">
            <x-icon name="document" class="h-4 w-4" /> Export Excel
        </a>
    </x-slot:actions>

    {{-- Filter periode (FR-SEL-04: Harian, Bulanan, Tahunan, Rentang Tanggal A - B) --}}
    <div class="card mb-6 p-5" x-data="{ period: @js($period) }">
        <form method="GET" class="flex flex-wrap items-end gap-4">
            <div>
                <label class="label">Jenis Periode</label>
                <select name="period" x-model="period" class="input w-48">
                    <option value="daily">Harian</option>
                    <option value="monthly">Bulanan</option>
                    <option value="yearly">Tahunan</option>
                    <option value="custom">Rentang Tanggal (A–B)</option>
                </select>
            </div>
            <div x-show="period !== 'custom'">
                <label class="label">Tanggal Acuan</label>
                <input type="date" name="date" value="{{ request('date', now()->format('Y-m-d')) }}" class="input">
            </div>
            <template x-if="period === 'custom'">
                <div class="flex flex-wrap gap-3">
                    <div>
                        <label class="label">Dari Tanggal</label>
                        <input type="date" name="start_date" value="{{ request('start_date', $range['start']->format('Y-m-d')) }}" required class="input">
                    </div>
                    <div>
                        <label class="label">Sampai Tanggal</label>
                        <input type="date" name="end_date" value="{{ request('end_date', $range['end']->format('Y-m-d')) }}" required class="input">
                    </div>
                </div>
            </template>
            <button class="btn btn-primary">Terapkan Filter</button>
        </form>
    </div>

    {{-- Ringkasan --}}
    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="card p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Total Omzet</p>
            <p class="mt-2 text-2xl font-extrabold text-primary">{{ rupiah($summary['revenue']) }}</p>
            <p class="mt-1 text-xs text-stone-500">Selesai (cair ke saldo): {{ rupiah($summary['completed_revenue']) }}</p>
        </div>
        <div class="card p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Jumlah Pesanan</p>
            <p class="mt-2 text-2xl font-extrabold">{{ $summary['order_count'] }}</p>
            <p class="mt-1 text-xs text-stone-500">Pesanan sudah dibayar</p>
        </div>
        <div class="card p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Total Produk Terjual</p>
            <p class="mt-2 text-2xl font-extrabold">{{ $summary['item_count'] }} <span class="text-sm font-normal text-stone-500">pcs</span></p>
        </div>
        <div class="card p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Total Ongkir Terkumpul</p>
            <p class="mt-2 text-2xl font-extrabold">{{ rupiah($summary['shipping']) }}</p>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-12">
        {{-- Tabel transaksi --}}
        <div class="card overflow-hidden lg:col-span-8">
            <div class="border-b border-line px-6 py-4">
                <h2 class="font-bold">Rincian Transaksi ({{ $orders->count() }})</h2>
            </div>
            @if ($orders->isEmpty())
                <div class="p-10 text-center text-sm text-stone-500">Tidak ada transaksi pada periode {{ $range['label'] }}.</div>
            @else
                <div class="overflow-x-auto">
                    <table class="table-base">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Kode Pesanan</th>
                                <th>Penerima</th>
                                <th>Item</th>
                                <th>Subtotal</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($orders as $order)
                                <tr>
                                    <td class="whitespace-nowrap text-xs text-stone-500">{{ $order->created_at->translatedFormat('d M Y, H:i') }}</td>
                                    <td><a href="{{ route('seller.orders.show', $order) }}" class="font-mono text-xs font-bold text-primary hover:underline">{{ $order->orderCode() }}</a></td>
                                    <td class="text-xs font-semibold">{{ $order->address_snapshot['recipient_name'] ?? '-' }}</td>
                                    <td class="text-xs">{{ $order->items->sum('quantity') }} pcs</td>
                                    <td class="font-bold whitespace-nowrap">{{ rupiah($order->subtotal) }}</td>
                                    <td><x-status-badge :status="$order->order_status" :label="$order->statusLabel()" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Ringkasan per produk --}}
        <div class="card overflow-hidden lg:col-span-4">
            <div class="border-b border-line px-6 py-4">
                <h2 class="font-bold">Produk Terlaris Periode Ini</h2>
            </div>
            @if ($products->isEmpty())
                <div class="p-8 text-center text-sm text-stone-500">Belum ada data produk terjual.</div>
            @else
                <div class="divide-y divide-line">
                    @foreach ($products as $row)
                        <div class="flex items-center justify-between gap-3 px-6 py-3.5 text-sm">
                            <div class="min-w-0">
                                <p class="truncate font-semibold">{{ $row['name'] }}</p>
                                <p class="text-xs text-stone-500">{{ $row['quantity'] }} terjual</p>
                            </div>
                            <p class="shrink-0 font-bold">{{ rupiah($row['revenue']) }}</p>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-layouts.seller>
