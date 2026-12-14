<x-layouts.seller title="Saldo & Penarikan" heading="Saldo & Penarikan Dana" subheading="Dana dari pesanan selesai otomatis masuk ke saldo toko dan dapat ditarik ke rekening Anda.">
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="card bg-primary! p-5 text-white">
            <p class="text-xs font-semibold uppercase tracking-wide text-white/75">Saldo Tersedia</p>
            <p class="mt-2 text-2xl font-extrabold">{{ rupiah($store->balance) }}</p>
            <p class="mt-1 text-xs text-white/75">{{ $store->bank_name }} · {{ $store->bank_account }}</p>
        </div>
        <div class="card p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Dana Tertahan (Escrow)</p>
            <p class="mt-2 text-2xl font-extrabold">{{ rupiah($pendingEscrow) }}</p>
            <p class="mt-1 text-xs text-stone-500">Menunggu pesanan diterima pembeli</p>
        </div>
        <div class="card p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Penarikan Diproses</p>
            <p class="mt-2 text-2xl font-extrabold text-accent">{{ rupiah($pendingWithdraw) }}</p>
            <p class="mt-1 text-xs text-stone-500">Menunggu transfer admin</p>
        </div>
        <div class="card p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Total Sudah Ditarik</p>
            <p class="mt-2 text-2xl font-extrabold">{{ rupiah($totalWithdrawn) }}</p>
        </div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-12">
        {{-- Form Ajukan Withdraw --}}
        <div class="card p-6 lg:col-span-5">
            <h2 class="text-lg font-bold">Ajukan Penarikan Dana</h2>
            <p class="mt-1 text-xs text-stone-500">Dana akan ditransfer oleh Super Admin ke rekening terdaftar Anda.</p>

            <div class="mt-4 rounded-xl bg-canvas p-3.5 text-sm">
                <p class="text-xs text-stone-500">Rekening Tujuan</p>
                <p class="font-bold">{{ $store->bank_name }} — {{ $store->bank_account }}</p>
            </div>

            <form method="POST" action="{{ route('seller.balance.withdraw') }}" class="mt-5 space-y-4">
                @csrf
                <div>
                    <label class="label">Nominal Penarikan (Rp)</label>
                    <input type="number" name="amount" value="{{ old('amount') }}" min="{{ config('marketplace.min_withdrawal') }}" max="{{ (int) $store->balance }}" required
                           class="input @error('amount') input-error @enderror" placeholder="Minimal {{ rupiah(config('marketplace.min_withdrawal')) }}">
                    @error('amount')<p class="field-error">{{ $message }}</p>@enderror
                    <p class="mt-1 text-xs text-stone-500">Maksimal: <b>{{ rupiah($store->balance) }}</b></p>
                </div>
                <button class="btn btn-primary w-full" @disabled((float) $store->balance < config('marketplace.min_withdrawal'))>
                    <x-icon name="banknotes" class="h-4 w-4" /> Ajukan Penarikan
                </button>
            </form>
        </div>

        {{-- Riwayat Penarikan --}}
        <div class="card overflow-hidden lg:col-span-7">
            <div class="border-b border-line px-6 py-4">
                <h2 class="font-bold">Riwayat Pengajuan Penarikan</h2>
            </div>
            @if ($withdrawals->isEmpty())
                <div class="p-8 text-center text-sm text-stone-500">Belum ada riwayat penarikan saldo.</div>
            @else
                <div class="overflow-x-auto">
                    <table class="table-base">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Rekening</th>
                                <th>Nominal</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($withdrawals as $wd)
                                <tr>
                                    <td class="whitespace-nowrap text-xs text-stone-500">{{ $wd->created_at->translatedFormat('d M Y, H:i') }}</td>
                                    <td class="text-xs">
                                        <p class="font-semibold">{{ $wd->bank_account }}</p>
                                        @if ($wd->admin_note)<p class="text-stone-500">Catatan: {{ $wd->admin_note }}</p>@endif
                                    </td>
                                    <td class="font-bold whitespace-nowrap">{{ rupiah($wd->amount) }}</td>
                                    <td><x-status-badge :status="$wd->status" :label="$wd->statusLabel()" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="p-4">{{ $withdrawals->links() }}</div>
            @endif
        </div>
    </div>

    {{-- Riwayat Saldo Masuk dari Pesanan Selesai --}}
    <div class="card mt-6 overflow-hidden">
        <div class="border-b border-line px-6 py-4">
            <h2 class="font-bold">Riwayat Saldo Masuk (Pesanan Selesai)</h2>
        </div>
        @if ($incomes->isEmpty())
            <div class="p-8 text-center text-sm text-stone-500">Belum ada dana masuk dari pesanan selesai.</div>
        @else
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Selesai Pada</th>
                            <th>Kode Pesanan</th>
                            <th>Produk</th>
                            <th class="text-right">Dana Masuk</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($incomes as $ord)
                            <tr>
                                <td class="whitespace-nowrap text-xs text-stone-500">{{ $ord->completed_at?->translatedFormat('d M Y, H:i') }}</td>
                                <td><a href="{{ route('seller.orders.show', $ord) }}" class="font-mono text-xs font-bold text-primary hover:underline">{{ $ord->orderCode() }}</a></td>
                                <td class="text-xs text-stone-600">{{ $ord->items->map(fn ($i) => $i->product_name_snapshot.' ×'.$i->quantity)->join(', ') }}</td>
                                <td class="text-right font-extrabold text-primary whitespace-nowrap">+ {{ rupiah($ord->subtotal) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-4">{{ $incomes->links() }}</div>
        @endif
    </div>
</x-layouts.seller>
