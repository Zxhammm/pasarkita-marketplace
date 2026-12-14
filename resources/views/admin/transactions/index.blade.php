<x-layouts.admin title="Semua Transaksi" heading="Monitoring Semua Transaksi" subheading="Pantau seluruh transaksi induk dan pemecahan pesanan lintas penjual.">
    <x-slot:actions>
        <a href="{{ route('admin.transactions.export', array_merge(request()->query(), ['format' => 'pdf'])) }}" class="btn btn-outline btn-sm">
            <x-icon name="document" class="h-4 w-4" /> Export PDF
        </a>
        <a href="{{ route('admin.transactions.export', array_merge(request()->query(), ['format' => 'xlsx'])) }}" class="btn btn-primary btn-sm">
            <x-icon name="document" class="h-4 w-4" /> Export Excel (.xlsx)
        </a>
    </x-slot:actions>
    <div class="mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
        @foreach (\App\Models\Transaction::statusLabels() as $key => $label)
            @php $row = $summary[$key] ?? null; @endphp
            <a href="{{ route('admin.transactions.index', ['status' => $status === $key ? null : $key]) }}"
               class="card p-4 transition {{ $status === $key ? 'ring-2 ring-primary' : 'hover:ring-primary/40' }}">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-stone-500">{{ $label }}</span>
                    <x-status-badge :status="$key" :label="$row?->total ?? 0" />
                </div>
                <p class="mt-2 text-base font-extrabold">{{ rupiah($row?->amount ?? 0) }}</p>
            </a>
        @endforeach
    </div>

    <div class="card mb-5 p-4">
        <form method="GET" class="flex flex-wrap gap-3">
            @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
            <input name="search" value="{{ $search }}" class="input max-w-sm" placeholder="Cari nomor invoice atau username pembeli…">
            <button class="btn btn-primary btn-sm">Cari</button>
            @if ($search || $status)<a href="{{ route('admin.transactions.index') }}" class="btn btn-ghost btn-sm">Reset</a>@endif
        </form>
    </div>

    @if ($transactions->isEmpty())
        <x-empty-state icon="receipt" title="Belum ada transaksi" description="Transaksi pembeli akan tampil di sini." />
    @else
        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Invoice</th>
                            <th>Pembeli</th>
                            <th>Toko Terlibat</th>
                            <th>Metode</th>
                            <th>Grand Total</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($transactions as $t)
                            <tr>
                                <td>
                                    <p class="font-mono text-xs font-bold">{{ $t->invoice_number }}</p>
                                    <p class="text-[11px] text-stone-500">{{ $t->created_at->translatedFormat('d M Y, H:i') }}</p>
                                </td>
                                <td>
                                    <p class="font-semibold">{{ $t->user->displayName() }}</p>
                                    <p class="text-xs text-stone-500">{{ '@'.$t->user->username }}</p>
                                </td>
                                <td class="text-xs text-stone-600">
                                    {{ $t->orders->map(fn ($o) => $o->store->store_name)->join(', ') }}
                                    <span class="text-stone-400">({{ $t->orders->count() }} toko)</span>
                                </td>
                                <td class="text-xs">{{ $t->paymentMethodLabel() }}</td>
                                <td class="font-bold whitespace-nowrap">{{ rupiah($t->grand_total) }}</td>
                                <td><x-status-badge :status="$t->payment_status" :label="$t->statusLabel()" /></td>
                                <td class="text-right">
                                    <a href="{{ route('admin.transactions.show', $t) }}" class="btn btn-outline btn-sm">Detail</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="mt-5">{{ $transactions->links() }}</div>
    @endif
</x-layouts.admin>
