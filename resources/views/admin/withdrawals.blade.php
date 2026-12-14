<x-layouts.admin title="Persetujuan Pencairan" heading="Persetujuan Pencairan Dana (Withdraw)" subheading="Proses permintaan penarikan saldo penjual. Jika ditolak, saldo otomatis dikembalikan ke toko.">
    <div class="mb-5 flex flex-wrap gap-2">
        @foreach (['pending' => 'Menunggu', 'approved' => 'Ditransfer', 'rejected' => 'Ditolak', 'all' => 'Semua'] as $key => $label)
            <a href="{{ route('admin.withdrawals.index', ['status' => $key]) }}" class="tab {{ $status === $key ? 'tab-active' : '' }}">
                {{ $label }}
                @if ($key !== 'all' && ($counts[$key] ?? 0) > 0)
                    <span class="ml-1 rounded-full px-1.5 py-0.5 text-[11px] {{ $status === $key ? 'bg-white/20 text-white' : 'bg-accent-soft text-accent' }}">{{ $counts[$key] }}</span>
                @endif
            </a>
        @endforeach
    </div>

    @if ($withdrawals->isEmpty())
        <x-empty-state icon="banknotes" title="Tidak ada permintaan pencairan" description="Pengajuan penarikan saldo oleh penjual akan muncul di sini." />
    @else
        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Toko & Penjual</th>
                            <th>Rekening Tujuan</th>
                            <th>Nominal</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($withdrawals as $wd)
                            <tr>
                                <td class="whitespace-nowrap text-xs text-stone-500">
                                    {{ $wd->created_at->translatedFormat('d M Y, H:i') }}
                                    @if ($wd->processed_at)<p class="text-[11px] text-stone-400">Diproses {{ $wd->processed_at->format('d/m/Y') }}</p>@endif
                                </td>
                                <td>
                                    <p class="font-bold">{{ $wd->store->store_name }}</p>
                                    <p class="text-xs text-stone-500">{{ $wd->store->user->displayName() }}</p>
                                </td>
                                <td class="text-xs">
                                    <p class="font-semibold">{{ $wd->bank_account }}</p>
                                    @if ($wd->admin_note)<p class="text-stone-500">Catatan: {{ $wd->admin_note }}</p>@endif
                                </td>
                                <td class="font-extrabold whitespace-nowrap">{{ rupiah($wd->amount) }}</td>
                                <td><x-status-badge :status="$wd->status" :label="$wd->statusLabel()" /></td>
                                <td>
                                    @if ($wd->status === 'pending')
                                        <div class="flex justify-end gap-1.5">
                                            <form method="POST" action="{{ route('admin.withdrawals.update', $wd) }}" onsubmit="return confirm('Tandai dana {{ rupiah($wd->amount) }} sudah ditransfer ke {{ $wd->store->store_name }}?')">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="status" value="approved">
                                                <button class="btn btn-primary btn-sm">Setujui & Transfer</button>
                                            </form>
                                            <button type="button" @click="$dispatch('open-modal', 'reject-wd-{{ $wd->id }}')" class="btn btn-danger-outline btn-sm">Tolak</button>
                                        </div>
                                    @else
                                        <span class="block text-right text-xs text-stone-400">Selesai</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="mt-5">{{ $withdrawals->links() }}</div>

        @foreach ($withdrawals->where('status', 'pending') as $wd)
            <x-modal :name="'reject-wd-'.$wd->id" title="Tolak Pencairan Dana">
                <form method="POST" action="{{ route('admin.withdrawals.update', $wd) }}" class="space-y-4">
                    @csrf @method('PATCH')
                    <input type="hidden" name="status" value="rejected">
                    <p class="text-sm text-stone-600">Dana sebesar <b>{{ rupiah($wd->amount) }}</b> akan dikembalikan ke saldo toko <b>{{ $wd->store->store_name }}</b>.</p>
                    <div>
                        <label class="label">Alasan Penolakan (opsional)</label>
                        <input name="admin_note" class="input" placeholder="Misal: Nomor rekening tidak valid">
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="open = false" class="btn btn-ghost">Batal</button>
                        <button class="btn btn-danger">Tolak & Kembalikan Saldo</button>
                    </div>
                </form>
            </x-modal>
        @endforeach
    @endif
</x-layouts.admin>
