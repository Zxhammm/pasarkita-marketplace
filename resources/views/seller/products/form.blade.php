@php $isEdit = $product->exists; @endphp
<x-layouts.seller :title="$isEdit ? 'Ubah Produk' : 'Tambah Produk'" :heading="$isEdit ? 'Ubah Produk' : 'Tambah Produk Baru'" subheading="Lengkapi detail produk, harga, stok, berat (gram), dan foto.">
    <x-slot:actions>
        <a href="{{ route('seller.products.index') }}" class="btn btn-ghost btn-sm"><x-icon name="arrow-left" class="h-4 w-4" /> Kembali</a>
    </x-slot:actions>

    <form method="POST" action="{{ $isEdit ? route('seller.products.update', $product) : route('seller.products.store') }}"
          enctype="multipart/form-data" class="grid gap-6 lg:grid-cols-12"
          x-data="{ preview: @js($isEdit ? $product->image : null) }">
        @csrf
        @if ($isEdit) @method('PUT') @endif

        <div class="card p-6 space-y-5 lg:col-span-8">
            <div>
                <label class="label">Nama Produk <span class="text-rose-500">*</span></label>
                <input name="name" value="{{ old('name', $product->name) }}" required class="input @error('name') input-error @enderror" placeholder="Contoh: Kopi Arabika Gayo 250g">
                @error('name')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label">Kategori Global <span class="text-rose-500">*</span></label>
                    <select name="category_id" required class="input @error('category_id') input-error @enderror">
                        <option value="">-- Pilih Kategori --</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" @selected(old('category_id', $product->category_id) == $cat->id)>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                    @error('category_id')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label">Harga Satuan (Rp) <span class="text-rose-500">*</span></label>
                    <input type="number" name="price" value="{{ old('price', $isEdit ? (int) $product->price : '') }}" min="100" required class="input @error('price') input-error @enderror" placeholder="50000">
                    @error('price')<p class="field-error">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label">Stok Tersedia <span class="text-rose-500">*</span></label>
                    <input type="number" name="stock" value="{{ old('stock', $product->stock ?? 10) }}" min="0" required class="input @error('stock') input-error @enderror">
                    @error('stock')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label">Berat Barang (gram) <span class="text-rose-500">*</span></label>
                    <input type="number" name="weight_gram" value="{{ old('weight_gram', $product->weight_gram ?? 100) }}" min="1" required class="input @error('weight_gram') input-error @enderror" placeholder="Contoh: 250">
                    <p class="mt-1 text-xs text-stone-500">Dipakai untuk perhitungan ongkir (dibulatkan ke atas per 1.000g).</p>
                    @error('weight_gram')<p class="field-error">{{ $message }}</p>@enderror
                </div>
            </div>

            <div>
                <label class="label">Deskripsi Produk</label>
                <textarea name="description" rows="5" class="input @error('description') input-error @enderror" placeholder="Jelaskan spesifikasi, bahan, ukuran, dan keunggulan produk…">{{ old('description', $product->description) }}</textarea>
                @error('description')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <label class="flex items-center gap-2.5 text-sm font-medium">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active ?? true)) class="h-4 w-4 rounded accent-[#2E5A44]">
                Tampilkan produk ini di katalog (Aktif)
            </label>
        </div>

        <div class="space-y-5 lg:col-span-4">
            <div class="card p-6">
                <label class="label">Foto Utama Produk</label>
                <div class="mt-2 overflow-hidden rounded-2xl bg-canvas ring-1 ring-line">
                    <template x-if="preview">
                        <img :src="preview" alt="Preview" class="aspect-square w-full object-cover">
                    </template>
                    <template x-if="!preview">
                        <div class="flex aspect-square flex-col items-center justify-center p-6 text-center text-stone-400">
                            <x-icon name="cube" class="h-12 w-12" />
                            <p class="mt-2 text-xs">Rasio 1:1 (JPG/PNG/WEBP, maks 2MB)</p>
                        </div>
                    </template>
                </div>
                <input type="file" name="image" accept="image/png,image/jpeg,image/webp"
                       @change="const f = $event.target.files[0]; if (f) preview = URL.createObjectURL(f)"
                       class="mt-3 block w-full text-xs text-stone-600 file:mr-3 file:rounded-lg file:border-0 file:bg-primary-soft file:px-3 file:py-2 file:text-xs file:font-semibold file:text-primary hover:file:bg-primary hover:file:text-white">
                @error('image')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <div class="card p-6">
                <label class="label">Galeri Foto Tambahan (Opsional, maks 5)</label>
                <input type="file" name="gallery[]" multiple accept="image/png,image/jpeg,image/webp"
                       class="mt-1 block w-full text-xs text-stone-600 file:mr-3 file:rounded-lg file:border-0 file:bg-canvas file:px-3 file:py-2 file:text-xs file:font-semibold file:text-ink hover:file:bg-primary-soft">
                @error('gallery.*')<p class="field-error">{{ $message }}</p>@enderror

                @if ($isEdit && $product->images->isNotEmpty())
                    <div class="mt-4 grid grid-cols-3 gap-2">
                        @foreach ($product->images as $img)
                            <div class="group relative overflow-hidden rounded-xl ring-1 ring-line">
                                <img src="{{ $img->image }}" alt="" class="aspect-square w-full object-cover">
                                <button type="submit" form="del-img-{{ $img->id }}" onclick="return confirm('Hapus foto galeri ini?')"
                                        class="absolute right-1 top-1 rounded-full bg-rose-600 p-1 text-white opacity-90 hover:bg-rose-700" title="Hapus">
                                    <x-icon name="x" class="h-3 w-3" stroke="3" />
                                </button>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="flex flex-col gap-2">
                <button class="btn btn-primary btn-lg w-full">{{ $isEdit ? 'Simpan Perubahan' : 'Publikasikan Produk' }}</button>
                <a href="{{ route('seller.products.index') }}" class="btn btn-ghost w-full">Batal</a>
            </div>
        </div>
    </form>

    @if ($isEdit && $product->images->isNotEmpty())
        @foreach ($product->images as $img)
            <form id="del-img-{{ $img->id }}" method="POST" action="{{ route('seller.products.images.destroy', [$product, $img]) }}" class="hidden">
                @csrf @method('DELETE')
            </form>
        @endforeach
    @endif
</x-layouts.seller>
