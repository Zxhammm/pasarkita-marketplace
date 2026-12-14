<x-layouts.admin title="Dashboard Admin" heading="Monitoring Platform" subheading="Ringkasan transaksi global, toko aktif, dan antrean verifikasi.">
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="card p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wide text-stone-500">Total GMV (Lunas)</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-primary-soft text-primary"><x-icon name="banknotes" class="h-5 w-5" /></span>
            </div>
            <p class="mt-3 text-2xl font-extrabold">{{ rupiah($stats['gmv']) }}</p>
            <p class="mt-1 text-xs text-stone-500">Bulan ini: {{ rupiah($stats['gmv_month']) }}</p>
        </div>

        <a href="{{ route('admin.sellers.index', ['status' => 'pending']) }}" class="card p-5 transition hover:ring-accent/40">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wide text-stone-500">Antrean Verifikasi Toko</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-accent-soft text-accent"><x-icon name="shield" class="h-5 w-5" /></span>
            </div>
            <p class="mt-3 text-2xl font-extrabold {{ $stats['pending_stores'] > 0 ? 'text-accent' : '' }}">{{ $stats['pending_stores'] }}</p>
            <p class="mt-1 text-xs text-stone-500">{{ $stats['active_stores'] }} toko aktif · {{ $stats['users'] }} pengguna</p>
        </a>

        <a href="{{ route('admin.transactions.index') }}" class="card p-5 transition hover:ring-primary/40">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wide text-stone-500">Total Transaksi</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-canvas text-ink"><x-icon name="receipt" class="h-5 w-5" /></span>
            </div>
            <p class="mt-3 text-2xl font-extrabold">{{ $stats['transactions'] }}</p>
            <p class="mt-1 text-xs text-stone-500">{{ $stats['pending_payments'] }} menunggu pembayaran</p>
        </a>

        <a href="{{ route('admin.withdrawals.index', ['status' => 'pending']) }}" class="card p-5 transition hover:ring-primary/40">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wide text-stone-500">Permintaan Withdraw</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-primary-soft text-primary"><x-icon name="wallet" class="h-5 w-5" /></span>
            </div>
            <p class="mt-3 text-2xl font-extrabold">{{ $stats['pending_withdrawals'] }}</p>
            <p class="mt-1 text-xs text-stone-500">Escrow aktif: {{ rupiah($stats['escrow']) }}</p>
        </a>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-12">
        {{-- Grafik GMV 14 hari --}}
        <div class="card p-6 lg:col-span-7">
            <div class="mb-5 flex items-center justify-between">
                <div>
                    <h2 class="font-bold">Transaksi Lunas 14 Hari Terakhir</h2>
                    <p class="text-xs text-stone-500">Nilai transaksi berhasil di seluruh toko</p>
                </div>
                <a href="{{ route('admin.transactions.index') }}" class="text-xs font-semibold text-primary hover:underline">Lihat semua →</a>
            </div>
            @php $max = max(1, (float) $chart->max('value')); @endphp
            <div class="flex h-52 items-end gap-1.5 pt-6">
                @foreach ($chart as $bar)
                    @php $pct = round(($bar['value'] / $max) * 100); @endphp
                    <div class="group flex flex-1 flex-col items-center gap-1.5">
                        <div class="relative flex h-40 w-full items-end justify-center">
                            <span class="pointer-events-none absolute -top-7 z-10 whitespace-nowrap rounded-md bg-ink px-2 py-0.5 text-[10px] font-semibold text-white opacity-0 transition group-hover:opacity-100">
                                {{ rupiah($bar['value']) }}
                            </span>
                            <div class="w-full max-w-6 rounded-t-lg transition-all {{ $bar['value'] > 0 ? 'bg-primary group-hover:bg-accent' : 'bg-line/70' }}"
                                 style="height: {{ max(5, $pct) }}%"></div>
                        </div>
                        <span class="text-[9px] text-stone-400">{{ $bar['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Pengajuan penjual menunggu verifikasi --}}
        <div class="card p-6 lg:col-span-5">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="font-bold">Pengajuan Toko Pending</h2>
                <a href="{{ route('admin.sellers.index') }}" class="text-xs font-semibold text-primary hover:underline">Kelola</a>
            </div>
            @if ($pendingStores->isEmpty())
                <div class="rounded-2xl bg-canvas p-6 text-center text-sm text-stone-500">Tidak ada pengajuan toko yang menunggu verifikasi.</div>
            @else
                <div class="space-y-3">
                    @foreach ($pendingStores as $st)
                        <div class="rounded-2xl bg-canvas/80 p-4 ring-1 ring-line">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="truncate font-bold">{{ $st->store_name }}</p>
                                    <p class="text-xs text-stone-500">Pemilik: {{ $st->user->displayName() }} ({{ '@'.$st->user->username }})</p>
                                    <p class="mt-0.5 text-xs text-stone-500">{{ $st->city() }}</p>
                                </div>
                                <x-status-badge status="pending" label="Pending" />
                            </div>
                            <div class="mt-3 flex gap-2">
                                <form method="POST" action="{{ route('admin.sellers.review', $st) }}">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status" value="approved">
                                    <button class="btn btn-primary btn-sm">Setujui</button>
                                </form>
                                <form method="POST" action="{{ route('admin.sellers.review', $st) }}" onsubmit="return confirm('Tolak pengajuan toko ini?')">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status" value="rejected">
                                    <button class="btn btn-danger-outline btn-sm">Tolak</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- Transaksi Terbaru --}}
    <div class="card mt-6 overflow-hidden">
        <div class="flex items-center justify-between border-b border-line px-6 py-4">
            <h2 class="font-bold">Transaksi Terbaru</h2>
            <a href="{{ route('admin.transactions.index') }}" class="text-xs font-semibold text-primary hover:underline">Semua Transaksi →</a>
        </div>
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Invoice</th>
                        <th>Pembeli</th>
                        <th>Metode</th>
                        <th>Grand Total</th>
                        <th>Status</th>
                        <th>Waktu</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($recentTransactions as $t)
                        <tr>
                            <td><a href="{{ route('admin.transactions.show', $t) }}" class="font-mono text-xs font-bold text-primary hover:underline">{{ $t->invoice_number }}</a></td>
                            <td class="font-semibold">{{ $t->user->displayName() }}</td>
                            <td class="text-xs text-stone-600">{{ $t->paymentMethodLabel() }}</td>
                            <td class="font-bold">{{ rupiah($t->grand_total) }}</td>
                            <td><x-status-badge :status="$t->payment_status" :label="$t->statusLabel()" /></td>
                            <td class="text-xs text-stone-500">{{ $t->created_at->translatedFormat('d M Y, H:i') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.admin>
