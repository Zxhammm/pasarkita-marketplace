<x-layouts.admin title="Verifikasi Penjual" heading="Verifikasi & Manajemen Penjual" subheading="Setujui/tolak pengajuan buka toko, atau blokir toko yang melanggar aturan.">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div class="scroll-thin flex gap-2 overflow-x-auto pb-1">
            @foreach (['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'suspended' => 'Diblokir', 'all' => 'Semua'] as $key => $label)
                <a href="{{ route('admin.sellers.index', ['status' => $key]) }}" class="tab {{ $status === $key ? 'tab-active' : '' }}">
                    {{ $label }}
                    @if ($key !== 'all' && ($counts[$key] ?? 0) > 0)
                        <span class="ml-1 rounded-full px-1.5 py-0.5 text-[11px] {{ $status === $key ? 'bg-white/20 text-white' : 'bg-accent-soft text-accent' }}">{{ $counts[$key] }}</span>
                    @endif
                </a>
            @endforeach
        </div>
        <form method="GET" class="flex gap-2">
            <input type="hidden" name="status" value="{{ $status }}">
            <input name="search" value="{{ $search }}" class="input w-56" placeholder="Cari nama toko…">
            <button class="btn btn-primary btn-sm">Cari</button>
        </form>
    </div>

    @if ($stores->isEmpty())
        <x-empty-state icon="store" title="Tidak ada data toko" description="Belum ada toko dengan status yang dipilih." />
    @else
        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Toko</th>
                            <th>Pemilik</th>
                            <th>Lokasi & Rekening</th>
                            <th>Produk / Saldo</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($stores as $st)
                            <tr>
                                <td>
                                    <p class="font-bold text-ink">{{ $st->store_name }}</p>
                                    <p class="line-clamp-1 max-w-xs text-xs text-stone-500">{{ $st->description }}</p>
                                </td>
                                <td>
                                    <p class="font-semibold">{{ $st->user->displayName() }}</p>
                                    <p class="text-xs text-stone-500">{{ '@'.$st->user->username }} · {{ $st->user->email ?: $st->user->phone }}</p>
                                </td>
                                <td class="text-xs text-stone-600">
                                    <p class="line-clamp-1 max-w-xs">{{ $st->address }}</p>
                                    <p class="mt-0.5 font-semibold text-ink">{{ $st->bank_name }} · {{ $st->bank_account }}</p>
                                </td>
                                <td class="text-xs whitespace-nowrap">
                                    <p><b>{{ $st->products_count }}</b> produk</p>
                                    <p class="text-primary font-bold">{{ rupiah($st->balance) }}</p>
                                </td>
                                <td>
                                    @php $map = ['pending' => 'Menunggu', 'approved' => 'Aktif', 'rejected' => 'Ditolak', 'suspended' => 'Diblokir']; @endphp
                                    <x-status-badge :status="$st->status" :label="$map[$st->status] ?? $st->status" />
                                </td>
                                <td>
                                    <div class="flex justify-end gap-1.5">
                                        <button type="button" @click="$dispatch('open-modal', 'map-store-{{ $st->id }}')" class="btn btn-ghost btn-sm" title="Lihat lokasi di peta">
                                            <x-icon name="map-pin" class="h-4 w-4" />
                                        </button>
                                        @if ($st->status === 'pending')
                                            <form method="POST" action="{{ route('admin.sellers.review', $st) }}">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="status" value="approved">
                                                <button class="btn btn-primary btn-sm">Setujui</button>
                                            </form>
                                            <button type="button" @click="$dispatch('open-modal', 'reject-store-{{ $st->id }}')" class="btn btn-danger-outline btn-sm">Tolak</button>
                                        @elseif (in_array($st->status, ['approved', 'suspended']))
                                            <form method="POST" action="{{ route('admin.sellers.suspend', $st) }}" onsubmit="return confirm('{{ $st->status === 'approved' ? 'Blokir toko ini? Produknya akan disembunyikan.' : 'Aktifkan kembali toko ini?' }}')">
                                                @csrf @method('PATCH')
                                                <button class="btn btn-sm {{ $st->status === 'approved' ? 'btn-danger-outline' : 'btn-outline' }}">
                                                    {{ $st->status === 'approved' ? 'Blokir' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="mt-5">{{ $stores->links() }}</div>

        @foreach ($stores as $st)
            <x-modal :name="'map-store-'.$st->id" :title="'Lokasi Toko: '.$st->store_name" max-width="max-w-2xl">
                <div class="space-y-3 text-sm">
                    <p class="text-stone-600">{{ $st->address }}</p>
                    <x-map-picker :lat="$st->latitude" :lng="$st->longitude" height="h-64" :readonly="true" />
                    <div class="rounded-xl bg-canvas p-3 text-xs text-stone-600">
                        <b>Rekening:</b> {{ $st->bank_name }} — {{ $st->bank_account }}
                        @if ($st->rejection_reason)
                            <p class="mt-1 text-rose-600"><b>Alasan penolakan:</b> {{ $st->rejection_reason }}</p>
                        @endif
                    </div>
                </div>
            </x-modal>

            @if ($st->status === 'pending')
                <x-modal :name="'reject-store-'.$st->id" :title="'Tolak Pengajuan: '.$st->store_name">
                    <form method="POST" action="{{ route('admin.sellers.review', $st) }}" class="space-y-4">
                        @csrf @method('PATCH')
                        <input type="hidden" name="status" value="rejected">
                        <p class="text-sm text-stone-600">Berikan alasan penolakan agar calon penjual dapat memperbaiki datanya.</p>
                        <div>
                            <label class="label">Alasan Penolakan <span class="text-rose-500">*</span></label>
                            <textarea name="rejection_reason" rows="3" required class="input" placeholder="Mis. Alamat asal pengiriman tidak lengkap atau rekening tidak sesuai nama pemilik."></textarea>
                        </div>
                        <div class="flex justify-end gap-2">
                            <button type="button" @click="open = false" class="btn btn-ghost">Batal</button>
                            <button class="btn btn-danger">Tolak Pengajuan</button>
                        </div>
                    </form>
                </x-modal>
            @endif
        @endforeach
    @endif
</x-layouts.admin>
