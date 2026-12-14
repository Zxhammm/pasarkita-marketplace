<x-layouts.seller title="Kelola Produk" heading="Kelola Produk" subheading="Tambah, ubah, atur stok, dan nonaktifkan produk milik toko Anda.">
    <x-slot:actions>
        <a href="{{ route('seller.products.create') }}" class="btn btn-primary"><x-icon name="plus" class="h-4 w-4" /> Tambah Produk</a>
    </x-slot:actions>

    <div class="card mb-5 p-4">
        <form method="GET" class="flex flex-wrap items-center gap-3">
            <div class="relative flex-1 min-w-52">
                <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-400" />
                <input name="search" value="{{ $search }}" class="input pl-10" placeholder="Cari nama produk…">
            </div>
            <select name="filter" onchange="this.form.submit()" class="input w-auto">
                <option value="">Semua Status</option>
                <option value="active" @selected($filter === 'active')>Aktif</option>
                <option value="inactive" @selected($filter === 'inactive')>Nonaktif</option>
                <option value="low" @selected($filter === 'low')>Stok Menipis (≤ 5)</option>
            </select>
            <button class="btn btn-primary btn-sm">Cari</button>
            @if ($search || $filter)
                <a href="{{ route('seller.products.index') }}" class="btn btn-ghost btn-sm">Reset</a>
            @endif
        </form>
    </div>

    @if ($products->isEmpty())
        <x-empty-state icon="cube" title="Belum ada produk" description="Mulai tambahkan produk pertama agar pembeli dapat berbelanja di toko Anda.">
            <a href="{{ route('seller.products.create') }}" class="btn btn-primary">Tambah Produk</a>
        </x-empty-state>
    @else
        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Produk</th>
                            <th>Kategori</th>
                            <th>Harga</th>
                            <th>Stok</th>
                            <th>Berat</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($products as $p)
                            <tr>
                                <td>
                                    <div class="flex items-center gap-3">
                                        <img src="{{ $p->image }}" alt="" class="h-12 w-12 shrink-0 rounded-xl object-cover ring-1 ring-line">
                                        <div class="min-w-0">
                                            <p class="line-clamp-1 font-bold text-ink">{{ $p->name }}</p>
                                            <a href="{{ route('products.show', $p) }}" target="_blank" class="text-xs text-primary hover:underline">Lihat di katalog</a>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="badge-accent-soft">{{ $p->category->name }}</span></td>
                                <td class="font-bold whitespace-nowrap">{{ rupiah($p->price) }}</td>
                                <td>
                                    <span class="font-bold {{ $p->stock <= 5 ? 'text-rose-600' : 'text-ink' }}">{{ $p->stock }}</span>
                                </td>
                                <td class="text-stone-600 whitespace-nowrap">{{ number_format($p->weight_gram, 0, ',', '.') }} g</td>
                                <td>
                                    <x-status-badge :status="$p->is_active ? 'active' : 'inactive'" :label="$p->is_active ? 'Aktif' : 'Nonaktif'" />
                                </td>
                                <td>
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a href="{{ route('seller.products.edit', $p) }}" class="btn btn-outline btn-sm" title="Edit"><x-icon name="pencil" class="h-3.5 w-3.5" /> Edit</a>
                                        <form method="POST" action="{{ route('seller.products.toggle', $p) }}">
                                            @csrf @method('PATCH')
                                            <button class="btn btn-ghost btn-sm">{{ $p->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                        </form>
                                        <form method="POST" action="{{ route('seller.products.destroy', $p) }}" onsubmit="return confirm('Hapus produk ini? Data transaksi lama tetap tersimpan.')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-ghost btn-sm text-rose-600 hover:bg-rose-50" title="Hapus"><x-icon name="trash" class="h-4 w-4" /></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="mt-5">{{ $products->links() }}</div>
    @endif
</x-layouts.seller>
