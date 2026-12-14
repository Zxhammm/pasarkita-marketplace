<x-layouts.admin title="Moderasi Produk" heading="Moderasi Produk" subheading="Pantau produk dari semua penjual dan nonaktifkan produk yang melanggar aturan.">
    <div class="card mb-5 p-4">
        <form method="GET" class="flex flex-wrap items-center gap-3">
            <input name="search" value="{{ $search }}" class="input max-w-sm" placeholder="Cari nama produk atau toko…">
            <select name="category_id" onchange="this.form.submit()" class="input w-auto">
                <option value="">Semua Kategori</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->id }}" @selected($categoryId == $cat->id)>{{ $cat->name }}</option>
                @endforeach
            </select>
            <button class="btn btn-primary btn-sm">Cari</button>
            @if ($search || $categoryId)<a href="{{ route('admin.products.index') }}" class="btn btn-ghost btn-sm">Reset</a>@endif
        </form>
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th>Toko</th>
                        <th>Kategori</th>
                        <th>Harga / Stok</th>
                        <th>Status</th>
                        <th class="text-right">Moderasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($products as $p)
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    <img src="{{ $p->image }}" alt="" class="h-12 w-12 shrink-0 rounded-xl object-cover ring-1 ring-line">
                                    <p class="line-clamp-1 font-bold">{{ $p->name }}</p>
                                </div>
                            </td>
                            <td class="text-xs font-semibold">{{ $p->store->store_name }}</td>
                            <td><span class="badge-accent-soft">{{ $p->category->name }}</span></td>
                            <td class="whitespace-nowrap text-xs">
                                <p class="font-bold text-ink">{{ rupiah($p->price) }}</p>
                                <p class="text-stone-500">Stok: {{ $p->stock }}</p>
                            </td>
                            <td><x-status-badge :status="$p->is_active ? 'active' : 'inactive'" :label="$p->is_active ? 'Aktif' : 'Nonaktif'" /></td>
                            <td class="text-right">
                                <form method="POST" action="{{ route('admin.products.toggle', $p) }}">
                                    @csrf @method('PATCH')
                                    <button class="btn btn-sm {{ $p->is_active ? 'btn-danger-outline' : 'btn-outline' }}">
                                        {{ $p->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-5">{{ $products->links() }}</div>
</x-layouts.admin>
