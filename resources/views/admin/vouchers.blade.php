<x-layouts.admin title="Master Voucher" heading="Master Voucher Diskon" subheading="Atur kode promo, nominal/persentase potongan, minimal belanja, kuota, dan masa berlaku.">
    <x-slot:actions>
        <button type="button" @click="$dispatch('open-modal', 'create-voucher')" class="btn btn-primary"><x-icon name="plus" class="h-4 w-4" /> Buat Voucher</button>
    </x-slot:actions>

    @if ($vouchers->isEmpty())
        <x-empty-state icon="ticket" title="Belum ada voucher" description="Buat kode voucher diskon pertama untuk menarik pembeli.">
            <button type="button" @click="$dispatch('open-modal', 'create-voucher')" class="btn btn-primary">Buat Voucher</button>
        </x-empty-state>
    @else
        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Diskon</th>
                            <th>Min. Belanja</th>
                            <th>Kuota Terpakai</th>
                            <th>Berlaku Sampai</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($vouchers as $v)
                            @php $expired = $v->valid_until->isPast(); @endphp
                            <tr>
                                <td>
                                    <span class="inline-flex items-center gap-1.5 rounded-lg border border-dashed border-accent/50 bg-accent-soft px-2.5 py-1 font-mono text-xs font-extrabold text-accent">
                                        <x-icon name="ticket" class="h-3.5 w-3.5" /> {{ $v->code }}
                                    </span>
                                </td>
                                <td>
                                    <p class="font-bold">{{ $v->label() }}</p>
                                    @if ($v->discount_type === 'percent' && $v->max_discount)
                                        <p class="text-xs text-stone-500">Maks. {{ rupiah($v->max_discount) }}</p>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap text-xs">{{ rupiah($v->min_purchase) }}</td>
                                <td class="text-xs"><b>{{ $v->used_count }}</b> / {{ $v->quota }}</td>
                                <td class="whitespace-nowrap text-xs {{ $expired ? 'text-rose-600 font-semibold' : 'text-stone-600' }}">{{ $v->valid_until->translatedFormat('d M Y, H:i') }}</td>
                                <td>
                                    <x-status-badge :status="$v->is_active && ! $expired ? 'active' : 'inactive'" :label="$expired ? 'Kadaluarsa' : ($v->is_active ? 'Aktif' : 'Nonaktif')" />
                                </td>
                                <td>
                                    <div class="flex justify-end gap-1.5">
                                        <button type="button" @click="$dispatch('open-modal', 'edit-voucher-{{ $v->id }}')" class="btn btn-outline btn-sm">Edit</button>
                                        <form method="POST" action="{{ route('admin.vouchers.toggle', $v) }}">
                                            @csrf @method('PATCH')
                                            <button class="btn btn-ghost btn-sm">{{ $v->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.vouchers.destroy', $v) }}" onsubmit="return confirm('Hapus voucher {{ $v->code }}?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-ghost btn-sm text-rose-600 hover:bg-rose-50"><x-icon name="trash" class="h-4 w-4" /></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Modal Buat Voucher --}}
    <x-modal name="create-voucher" title="Buat Voucher Baru">
        <form method="POST" action="{{ route('admin.vouchers.store') }}" class="space-y-4" x-data="{ type: 'fixed' }">
            @csrf
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label">Kode Voucher</label>
                    <input name="code" required class="input font-mono uppercase" placeholder="HEMAT20K">
                </div>
                <div>
                    <label class="label">Jenis Diskon</label>
                    <select name="discount_type" x-model="type" class="input">
                        <option value="fixed">Nominal (Rp)</option>
                        <option value="percent">Persentase (%)</option>
                    </select>
                </div>
                <div>
                    <label class="label" x-text="type === 'percent' ? 'Persentase (%)' : 'Nominal Potongan (Rp)'"></label>
                    <input type="number" name="discount_value" min="1" :max="type === 'percent' ? 100 : null" required class="input">
                </div>
                <div x-show="type === 'percent'">
                    <label class="label">Maks. Potongan (Rp)</label>
                    <input type="number" name="max_discount" min="0" class="input" placeholder="Opsional">
                </div>
                <div>
                    <label class="label">Minimal Belanja (Rp)</label>
                    <input type="number" name="min_purchase" value="0" min="0" required class="input">
                </div>
                <div>
                    <label class="label">Kuota Penggunaan</label>
                    <input type="number" name="quota" value="50" min="1" required class="input">
                </div>
                <div class="sm:col-span-2">
                    <label class="label">Berlaku Sampai</label>
                    <input type="datetime-local" name="valid_until" value="{{ now()->addMonth()->format('Y-m-d\TH:i') }}" required class="input">
                </div>
            </div>
            <label class="flex items-center gap-2 text-sm">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" checked class="h-4 w-4 rounded accent-[#2E5A44]"> Voucher aktif
            </label>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="open = false" class="btn btn-ghost">Batal</button>
                <button class="btn btn-primary">Simpan Voucher</button>
            </div>
        </form>
    </x-modal>

    @foreach ($vouchers as $v)
        <x-modal :name="'edit-voucher-'.$v->id" :title="'Edit Voucher '.$v->code">
            <form method="POST" action="{{ route('admin.vouchers.update', $v) }}" class="space-y-4" x-data="{ type: @js($v->discount_type) }">
                @csrf @method('PUT')
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label">Kode Voucher</label>
                        <input name="code" value="{{ $v->code }}" required class="input font-mono uppercase">
                    </div>
                    <div>
                        <label class="label">Jenis Diskon</label>
                        <select name="discount_type" x-model="type" class="input">
                            <option value="fixed">Nominal (Rp)</option>
                            <option value="percent">Persentase (%)</option>
                        </select>
                    </div>
                    <div>
                        <label class="label" x-text="type === 'percent' ? 'Persentase (%)' : 'Nominal Potongan (Rp)'"></label>
                        <input type="number" name="discount_value" value="{{ (int) $v->discount_value }}" min="1" required class="input">
                    </div>
                    <div x-show="type === 'percent'">
                        <label class="label">Maks. Potongan (Rp)</label>
                        <input type="number" name="max_discount" value="{{ $v->max_discount ? (int) $v->max_discount : '' }}" min="0" class="input">
                    </div>
                    <div>
                        <label class="label">Minimal Belanja (Rp)</label>
                        <input type="number" name="min_purchase" value="{{ (int) $v->min_purchase }}" min="0" required class="input">
                    </div>
                    <div>
                        <label class="label">Kuota</label>
                        <input type="number" name="quota" value="{{ $v->quota }}" min="1" required class="input">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="label">Berlaku Sampai</label>
                        <input type="datetime-local" name="valid_until" value="{{ $v->valid_until->format('Y-m-d\TH:i') }}" required class="input">
                    </div>
                </div>
                <label class="flex items-center gap-2 text-sm">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" @checked($v->is_active) class="h-4 w-4 rounded accent-[#2E5A44]"> Voucher aktif
                </label>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="open = false" class="btn btn-ghost">Batal</button>
                    <button class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </x-modal>
    @endforeach
</x-layouts.admin>
