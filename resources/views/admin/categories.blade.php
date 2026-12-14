<x-layouts.admin title="Master Kategori" heading="Master Kategori Global" subheading="Kelola kategori produk yang berlaku di seluruh platform.">
    <div class="grid gap-6 lg:grid-cols-12">
        {{-- Tambah kategori --}}
        <div class="card p-6 lg:col-span-4 self-start">
            <h2 class="text-base font-bold">Tambah Kategori Baru</h2>
            <form method="POST" action="{{ route('admin.categories.store') }}" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label class="label">Nama Kategori <span class="text-rose-500">*</span></label>
                    <input name="name" value="{{ old('name') }}" required class="input @error('name') input-error @enderror" placeholder="Contoh: Peralatan Rumah">
                    @error('name')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label">Slug (opsional)</label>
                    <input name="slug" value="{{ old('slug') }}" class="input font-mono text-xs @error('slug') input-error @enderror" placeholder="otomatis-dari-nama">
                    @error('slug')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <button class="btn btn-primary w-full"><x-icon name="plus" class="h-4 w-4" /> Tambah Kategori</button>
            </form>
        </div>

        {{-- Daftar kategori --}}
        <div class="card overflow-hidden lg:col-span-8">
            <div class="border-b border-line px-6 py-4">
                <h2 class="font-bold">Daftar Kategori ({{ $categories->count() }})</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Nama Kategori</th>
                            <th>Slug</th>
                            <th>Jumlah Produk</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($categories as $cat)
                            <tr>
                                <td class="font-bold">{{ $cat->name }}</td>
                                <td class="font-mono text-xs text-stone-500">{{ $cat->slug }}</td>
                                <td><span class="badge-accent-soft">{{ $cat->products_count }} produk</span></td>
                                <td>
                                    <div class="flex justify-end gap-1.5">
                                        <button type="button" @click="$dispatch('open-modal', 'edit-cat-{{ $cat->id }}')" class="btn btn-outline btn-sm">Edit</button>
                                        <form method="POST" action="{{ route('admin.categories.destroy', $cat) }}" onsubmit="return confirm('Hapus kategori {{ $cat->name }}?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-ghost btn-sm text-rose-600 hover:bg-rose-50" @disabled($cat->products_count > 0) title="{{ $cat->products_count > 0 ? 'Masih dipakai produk' : 'Hapus' }}">
                                                <x-icon name="trash" class="h-4 w-4" />
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @foreach ($categories as $cat)
        <x-modal :name="'edit-cat-'.$cat->id" title="Ubah Kategori">
            <form method="POST" action="{{ route('admin.categories.update', $cat) }}" class="space-y-4">
                @csrf @method('PUT')
                <div>
                    <label class="label">Nama Kategori</label>
                    <input name="name" value="{{ $cat->name }}" required class="input">
                </div>
                <div>
                    <label class="label">Slug</label>
                    <input name="slug" value="{{ $cat->slug }}" required class="input font-mono text-xs">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="open = false" class="btn btn-ghost">Batal</button>
                    <button class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </x-modal>
    @endforeach
</x-layouts.admin>
