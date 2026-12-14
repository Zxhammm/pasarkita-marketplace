@php
    $isEdit = $product->exists;
    $existingVariants = old('variants')
        ? collect(old('variants'))->values()->map(fn ($v, $i) => [
            'uid' => 'old-'.$i,
            'id' => $v['id'] ?? '',
            'color' => $v['color'] ?? '',
            'size' => $v['size'] ?? '',
            'price' => $v['price'] ?? ($isEdit ? (int) $product->price : 50000),
            'stock' => $v['stock'] ?? 10,
            'preview' => '',
        ])->all()
        : ($isEdit ? $product->variants->map(fn ($v) => [
            'uid' => 'v-'.$v->id,
            'id' => $v->id,
            'color' => $v->color ?? '',
            'size' => $v->size ?? '',
            'price' => (int) $v->price,
            'stock' => (int) $v->stock,
            'preview' => $v->image() ?? '',
        ])->values()->all() : []);
@endphp
<x-layouts.seller :title="$isEdit ? 'Ubah Produk' : 'Tambah Produk'" :heading="$isEdit ? 'Ubah Produk' : 'Tambah Produk Baru'" subheading="Lengkapi detail produk, harga, stok, berat (gram), foto, serta varian warna/ukuran jika ada.">
    <x-slot:actions>
        <a href="{{ route('seller.products.index') }}" class="btn btn-ghost btn-sm"><x-icon name="arrow-left" class="h-4 w-4" /> Kembali</a>
    </x-slot:actions>

    <form method="POST" action="{{ $isEdit ? route('seller.products.update', $product) : route('seller.products.store') }}"
          enctype="multipart/form-data" class="grid gap-6 lg:grid-cols-12"
          x-data="{
              preview: @js($isEdit ? $product->image : null),
              basePrice: @js((int) old('price', $isEdit ? $product->price : 50000)),
              variants: @js($existingVariants),
              addVariant(color = '', size = '') {
                  this.variants.push({
                      uid: 'n-' + Date.now() + '-' + Math.random(),
                      id: '',
                      color,
                      size,
                      price: Number(this.basePrice) || 50000,
                      stock: 10,
                      preview: '',
                  });
              },
              addSizePreset() {
                  const defaults = ['S', 'M', 'L', 'XL'];
                  defaults.forEach((sz) => {
                      if (!this.variants.some((v) => (v.size || '').toUpperCase() === sz && !v.color)) {
                          this.addVariant('', sz);
                      }
                  });
              },
              removeVariant(idx) {
                  this.variants.splice(idx, 1);
              }
          }">
        @csrf
        @if ($isEdit) @method('PUT') @endif

        <div class="card p-6 space-y-5 lg:col-span-8">
            <div>
                <label class="label">Nama Produk <span class="text-rose-500">*</span></label>
                <input name="name" value="{{ old('name', $product->name) }}" required class="input @error('name') input-error @enderror" placeholder="Contoh: Kemeja Batik Lengan Panjang">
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
                    <input type="number" name="price" x-model="basePrice" min="100" required class="input @error('price') input-error @enderror" placeholder="50000">
                    @error('price')<p class="field-error">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label">Stok Tersedia <span class="text-rose-500">*</span></label>
                    <input type="number" name="stock" value="{{ old('stock', $product->stock ?? 10) }}" min="0" required class="input @error('stock') input-error @enderror">
                    <p x-show="variants.length > 0" x-cloak class="mt-1 text-xs font-medium text-primary">Otomatis disinkronkan dari total stok semua varian di bawah.</p>
                    @error('stock')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label">Berat Barang (gram) <span class="text-rose-500">*</span></label>
                    <input type="number" name="weight_gram" value="{{ old('weight_gram', $product->weight_gram ?? 100) }}" min="1" required class="input @error('weight_gram') input-error @enderror" placeholder="Contoh: 250">
                    <p class="mt-1 text-xs text-stone-500">Dipakai untuk perhitungan ongkir (dibulatkan ke atas per 1.000g).</p>
                    @error('weight_gram')<p class="field-error">{{ $message }}</p>@enderror
                </div>
            </div>

            {{-- ================= VARIAN WARNA & UKURAN (OPSIONAL) ================= --}}
            <div class="rounded-2xl border border-line bg-canvas/55 p-4 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-bold text-ink">Varian Warna &amp; Ukuran <span class="font-normal text-stone-500">(Opsional)</span></h3>
                        <p class="text-xs text-stone-500">Isi warna dan/atau ukuran bila produk punya pilihan (mis. baju S/M/L/XL atau varian warna).</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" @click="addSizePreset()" class="btn btn-outline btn-sm">+ Ukuran S–XL</button>
                        <button type="button" @click="addVariant()" class="btn btn-primary btn-sm"><x-icon name="plus" class="h-3.5 w-3.5" /> Tambah Varian</button>
                    </div>
                </div>

                @if ($errors->has('variants.*'))
                    <div class="rounded-xl bg-rose-50 p-3 text-xs font-medium text-rose-700">{{ $errors->first('variants.*') }}</div>
                @endif

                <template x-if="variants.length === 0">
                    <p class="rounded-xl border border-dashed border-line bg-card px-4 py-3 text-center text-xs text-stone-500">
                        Belum ada varian. Produk menggunakan harga dan stok tunggal di atas.
                    </p>
                </template>

                <div x-show="variants.length > 0" x-cloak class="space-y-3">
                    <template x-for="(v, i) in variants" :key="v.uid">
                        <div class="grid gap-3 rounded-xl bg-card p-3.5 ring-1 ring-line sm:grid-cols-12 sm:items-end">
                            <input type="hidden" :name="'variants[' + i + '][id]'" :value="v.id">

                            <div class="sm:col-span-3">
                                <label class="label text-xs">Warna</label>
                                <input type="text" :name="'variants[' + i + '][color]'" x-model="v.color" maxlength="60" class="input py-2 text-xs" placeholder="Mis. Hitam / Navy">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="label text-xs">Ukuran</label>
                                <input type="text" :name="'variants[' + i + '][size]'" x-model="v.size" maxlength="40" class="input py-2 text-xs" placeholder="M / L / XL">
                            </div>
                            <div class="sm:col-span-3">
                                <label class="label text-xs">Harga (Rp) *</label>
                                <input type="number" :name="'variants[' + i + '][price]'" x-model="v.price" min="100" required class="input py-2 text-xs">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="label text-xs">Stok *</label>
                                <input type="number" :name="'variants[' + i + '][stock]'" x-model="v.stock" min="0" required class="input py-2 text-xs">
                            </div>
                            <div class="flex items-center justify-between gap-2 sm:col-span-2 sm:justify-end">
                                <label class="cursor-pointer rounded-lg bg-canvas px-2.5 py-2 text-[11px] font-semibold text-stone-600 ring-1 ring-line hover:bg-primary-soft hover:text-primary" title="Foto khusus varian (opsional)">
                                    <span x-text="v.preview ? 'Ganti Foto' : '+ Foto'"></span>
                                    <input type="file" :name="'variants[' + i + '][image]'" accept="image/png,image/jpeg,image/webp" class="sr-only"
                                           @change="const f = $event.target.files[0]; if (f) v.preview = URL.createObjectURL(f)">
                                </label>
                                <button type="button" @click="removeVariant(i)" class="rounded-lg p-2 text-rose-500 hover:bg-rose-50" title="Hapus varian">
                                    <x-icon name="trash" class="h-4 w-4" />
                                </button>
                            </div>
                            <template x-if="v.preview">
                                <div class="sm:col-span-12 flex items-center gap-2 pt-1 text-[11px] text-stone-500">
                                    <img :src="v.preview" alt="" class="h-9 w-9 rounded-lg object-cover ring-1 ring-line">
                                    <span>Foto varian aktif</span>
                                </div>
                            </template>
                        </div>
                    </template>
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
