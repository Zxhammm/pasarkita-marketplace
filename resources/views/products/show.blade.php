<x-layouts.app :title="$product->name">
    @php
        $gallery = $product->gallery();
        $avgRating = $product->reviews->avg('rating');
        $reviewCount = $product->reviews->count();
        $variantList = $product->variants->map(fn ($v) => [
            'id' => $v->id,
            'color' => $v->color ?: '',
            'size' => $v->size ?: '',
            'price' => (float) $v->price,
            'stock' => (int) $v->stock,
            'image' => $v->image() ?: '',
            'label' => $v->label(),
        ])->values()->all();
        $colors = collect($variantList)->pluck('color')->filter()->unique()->values()->all();
        $sizes = collect($variantList)->pluck('size')->filter()->unique()->values()->all();
        $defaultVariant = $product->variants->firstWhere('stock', '>', 0) ?? $product->variants->first();
    @endphp
    <div class="container-page py-6 sm:py-8">
        <nav class="mb-5 flex items-center gap-1.5 text-sm text-stone-500">
            <a href="{{ route('home') }}" class="hover:text-primary">Beranda</a>
            <x-icon name="chevron-right" class="h-3.5 w-3.5" />
            <a href="{{ route('home', ['category' => $product->category->slug]) }}" class="hover:text-primary">{{ $product->category->name }}</a>
            <x-icon name="chevron-right" class="h-3.5 w-3.5" />
            <span class="truncate text-ink">{{ $product->name }}</span>
        </nav>

        <div class="grid gap-6 lg:grid-cols-12"
             x-data="{
                 images: @js(array_values($gallery)),
                 activeIdx: 0,
                 lightbox: false,
                 zoomed: false,
                 variants: @js($variantList),
                 colors: @js($colors),
                 sizes: @js($sizes),
                 selectedColor: @js($defaultVariant?->color ?? ''),
                 selectedSize: @js($defaultVariant?->size ?? ''),
                 qty: 1,
                 get active() { return this.images[this.activeIdx] || this.images[0]; },
                 get selectedVariant() {
                     if (!this.variants.length) return null;
                     return this.variants.find((v) =>
                         (!this.colors.length || v.color === this.selectedColor) &&
                         (!this.sizes.length || v.size === this.selectedSize)
                     ) || null;
                 },
                 get currentPrice() {
                     return this.selectedVariant ? this.selectedVariant.price : {{ (float) $product->price }};
                 },
                 get maxStock() {
                     if (!this.variants.length) return {{ (int) $product->stock }};
                     return this.selectedVariant ? this.selectedVariant.stock : 0;
                 },
                 colorAvailable(c) {
                     return this.variants.some((v) => v.color === c && v.stock > 0);
                 },
                 sizeAvailable(s) {
                     return this.variants.some((v) => (!this.colors.length || v.color === this.selectedColor) && v.size === s && v.stock > 0);
                 },
                 sizeExists(s) {
                     return this.variants.some((v) => (!this.colors.length || v.color === this.selectedColor) && v.size === s);
                 },
                 syncVariantImage() {
                     const img = this.selectedVariant?.image;
                     if (img) {
                         const idx = this.images.indexOf(img);
                         if (idx >= 0) this.activeIdx = idx;
                     }
                     this.qty = Math.min(Math.max(1, this.qty), Math.max(1, this.maxStock));
                 },
                 pickColor(c) {
                     this.selectedColor = c;
                     if (this.sizes.length) {
                         const valid = this.variants.find((v) => v.color === c && v.size === this.selectedSize && v.stock > 0)
                             || this.variants.find((v) => v.color === c && v.stock > 0)
                             || this.variants.find((v) => v.color === c);
                         if (valid) this.selectedSize = valid.size;
                     }
                     this.syncVariantImage();
                 },
                 pickSize(s) {
                     this.selectedSize = s;
                     this.syncVariantImage();
                 },
                 openLightbox() { this.zoomed = false; this.lightbox = true; },
                 prev() { this.zoomed = false; this.activeIdx = (this.activeIdx - 1 + this.images.length) % this.images.length; },
                 next() { this.zoomed = false; this.activeIdx = (this.activeIdx + 1) % this.images.length; }
             }"
             @keydown.window.escape="lightbox = false; zoomed = false"
             @keydown.window.arrow-left="if (lightbox && images.length > 1) prev()"
             @keydown.window.arrow-right="if (lightbox && images.length > 1) next()">
            {{-- Foto & Galeri Multi-Foto + Lightbox Zoom --}}
            <div class="lg:col-span-5">
                <div class="card mx-auto max-w-md overflow-hidden p-3 lg:max-w-none">
                    <button type="button" @click="openLightbox()"
                            class="group relative block w-full cursor-zoom-in overflow-hidden rounded-xl bg-canvas focus:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                            title="Klik untuk memperbesar gambar">
                        <img :src="active" alt="{{ $product->name }}" class="aspect-square w-full object-cover transition duration-500 group-hover:scale-105">
                        <span class="pointer-events-none absolute right-3 bottom-3 inline-flex items-center gap-1.5 rounded-full bg-ink/75 px-3 py-1.5 text-xs font-semibold text-white opacity-90 shadow-sm backdrop-blur-sm transition group-hover:bg-primary group-hover:opacity-100">
                            <x-icon name="search" class="h-3.5 w-3.5" /> Perbesar
                        </span>
                    </button>
                    @if (count($gallery) > 1)
                        <div class="mt-3 grid grid-cols-5 gap-2">
                            @foreach ($gallery as $idx => $imgUrl)
                                <button type="button" @click="activeIdx = {{ $idx }}"
                                        class="overflow-hidden rounded-xl ring-2 transition"
                                        :class="activeIdx === {{ $idx }} ? 'ring-primary' : 'ring-transparent opacity-70 hover:opacity-100'">
                                    <img src="{{ $imgUrl }}" alt="" class="aspect-square w-full object-cover">
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Modal Lightbox Detail Gambar --}}
                <div x-show="lightbox" x-cloak
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100"
                     x-transition:leave="transition ease-in duration-150"
                     x-transition:leave-start="opacity-100"
                     x-transition:leave-end="opacity-0"
                     @click.self="lightbox = false; zoomed = false"
                     class="fixed inset-0 z-50 flex flex-col items-center justify-center bg-ink/90 p-4 backdrop-blur-sm">

                    {{-- Toolbar atas --}}
                    <div class="mb-3 flex w-full max-w-4xl items-center justify-between gap-3 text-white">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-bold">{{ $product->name }}</p>
                            <p class="text-xs text-white/65" x-show="images.length > 1" x-text="(activeIdx + 1) + ' / ' + images.length + ' foto'"></p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button" @click="zoomed = !zoomed"
                                    class="inline-flex items-center gap-1.5 rounded-xl bg-white/15 px-3 py-1.5 text-xs font-semibold text-white ring-1 ring-white/20 transition hover:bg-white/25">
                                <x-icon name="search" class="h-4 w-4" />
                                <span x-text="zoomed ? 'Perkecil' : 'Perbesar (Zoom)'"></span>
                            </button>
                            <button type="button" @click="lightbox = false; zoomed = false"
                                    class="flex h-9 w-9 items-center justify-center rounded-xl bg-white/15 text-white ring-1 ring-white/20 transition hover:bg-white/25"
                                    aria-label="Tutup">
                                <x-icon name="x" class="h-5 w-5" />
                            </button>
                        </div>
                    </div>

                    {{-- Area Gambar Utama --}}
                    <div class="relative flex w-full max-w-4xl flex-1 items-center justify-center overflow-hidden rounded-2xl bg-black/30 ring-1 ring-white/10"
                         @click.self="lightbox = false; zoomed = false">
                        <template x-if="images.length > 1">
                            <button type="button" @click.stop="prev()"
                                    class="absolute left-3 z-10 flex h-10 w-10 items-center justify-center rounded-full bg-white/90 text-ink shadow-lg transition hover:scale-105 hover:bg-white"
                                    aria-label="Foto sebelumnya">
                                <x-icon name="chevron-left" class="h-5 w-5" />
                            </button>
                        </template>

                        <div class="flex max-h-[75vh] w-full items-center justify-center overflow-auto p-3" @click.self="lightbox = false; zoomed = false">
                            <img :src="active" alt="{{ $product->name }}"
                                 @click="zoomed = !zoomed"
                                 class="max-h-[70vh] w-auto rounded-xl object-contain shadow-2xl transition-transform duration-300 ease-out"
                                 :class="zoomed ? 'scale-150 cursor-zoom-out' : 'scale-100 cursor-zoom-in'">
                        </div>

                        <template x-if="images.length > 1">
                            <button type="button" @click.stop="next()"
                                    class="absolute right-3 z-10 flex h-10 w-10 items-center justify-center rounded-full bg-white/90 text-ink shadow-lg transition hover:scale-105 hover:bg-white"
                                    aria-label="Foto berikutnya">
                                <x-icon name="chevron-right" class="h-5 w-5" />
                            </button>
                        </template>
                    </div>

                    {{-- Strip Thumbnail Bawah --}}
                    <template x-if="images.length > 1">
                        <div class="mt-3 flex max-w-4xl gap-2 overflow-x-auto rounded-2xl bg-white/10 p-2 backdrop-blur-md">
                            <template x-for="(imgUrl, i) in images" :key="i">
                                <button type="button" @click="activeIdx = i; zoomed = false"
                                        class="h-14 w-14 shrink-0 overflow-hidden rounded-xl ring-2 transition"
                                        :class="activeIdx === i ? 'ring-white scale-105' : 'ring-transparent opacity-60 hover:opacity-100'">
                                    <img :src="imgUrl" alt="" class="h-full w-full object-cover">
                                </button>
                            </template>
                        </div>
                    </template>
                </div>
            </div>

            {{-- Info --}}
            <div class="lg:col-span-4">
                <a href="{{ route('home', ['category' => $product->category->slug]) }}" class="badge-accent-soft"><x-icon name="tag" class="h-3 w-3" /> {{ $product->category->name }}</a>
                <h1 class="mt-3 text-2xl font-extrabold leading-snug">{{ $product->name }}</h1>
                <div class="mt-2 flex flex-wrap items-center gap-3 text-sm text-stone-500">
                    @if ($reviewCount > 0)
                        <a href="#ulasan" class="flex items-center gap-1 font-bold text-amber-600 hover:underline">
                            ★ {{ number_format((float) $avgRating, 1) }} <span class="font-normal text-stone-500">({{ $reviewCount }} ulasan)</span>
                        </a>
                        <span class="h-1 w-1 rounded-full bg-stone-300"></span>
                    @endif
                    <span>{{ $sold }} terjual</span>
                    <span class="h-1 w-1 rounded-full bg-stone-300"></span>
                    <span>Stok <span x-text="maxStock">{{ $product->stock }}</span></span>
                </div>
                <p class="mt-4 text-3xl font-extrabold" x-text="rupiah(currentPrice)">{{ rupiah($product->price) }}</p>

                {{-- Pemilih Varian Warna & Ukuran --}}
                @if ($product->variants->isNotEmpty())
                    <div class="mt-5 space-y-4 rounded-2xl bg-card p-4 ring-1 ring-line">
                        @if (count($colors))
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wide text-stone-500">
                                    Pilih Warna: <span class="text-ink normal-case" x-text="selectedColor"></span>
                                </p>
                                <div class="mt-2 flex flex-wrap gap-2">
                                    <template x-for="c in colors" :key="'color-' + c">
                                        <button type="button" @click="pickColor(c)"
                                                class="rounded-xl px-3.5 py-1.5 text-xs font-semibold ring-1 transition active:scale-95"
                                                :class="[
                                                    selectedColor === c ? 'bg-primary-soft text-primary ring-2 ring-primary font-bold' : 'bg-canvas/70 text-ink ring-line hover:ring-primary/50',
                                                    !colorAvailable(c) ? 'opacity-45 line-through' : ''
                                                ]"
                                                x-text="c"></button>
                                    </template>
                                </div>
                            </div>
                        @endif

                        @if (count($sizes))
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wide text-stone-500">
                                    Pilih Ukuran: <span class="text-ink normal-case" x-text="selectedSize"></span>
                                </p>
                                <div class="mt-2 flex flex-wrap gap-2">
                                    <template x-for="s in sizes" :key="'size-' + s">
                                        <button type="button" @click="if (sizeExists(s)) pickSize(s)"
                                                :disabled="!sizeExists(s)"
                                                class="min-w-[2.75rem] rounded-xl px-3.5 py-1.5 text-xs font-semibold ring-1 transition active:scale-95 disabled:cursor-not-allowed"
                                                :class="[
                                                    selectedSize === s ? 'bg-primary-soft text-primary ring-2 ring-primary font-bold' : 'bg-canvas/70 text-ink ring-line hover:ring-primary/50',
                                                    !sizeAvailable(s) ? 'opacity-40 line-through' : ''
                                                ]"
                                                x-text="s"></button>
                                    </template>
                                </div>
                            </div>
                        @endif
                    </div>
                @endif

                <div class="mt-6 grid grid-cols-2 gap-3">
                    <div class="rounded-xl bg-card p-3 ring-1 ring-line">
                        <p class="flex items-center gap-1.5 text-xs text-stone-500"><x-icon name="scale" class="h-4 w-4" /> Berat</p>
                        <p class="mt-1 font-bold">{{ number_format($product->weight_gram, 0, ',', '.') }} gram</p>
                    </div>
                    <div class="rounded-xl bg-card p-3 ring-1 ring-line">
                        <p class="flex items-center gap-1.5 text-xs text-stone-500"><x-icon name="cube" class="h-4 w-4" /> Stok Tersedia</p>
                        <p class="mt-1 font-bold" :class="maxStock <= 5 ? 'text-accent' : ''"><span x-text="maxStock">{{ $product->stock }}</span> pcs</p>
                    </div>
                </div>

                <div class="mt-6">
                    <h2 class="mb-2 text-sm font-bold uppercase tracking-wide text-stone-500">Deskripsi Produk</h2>
                    <div class="whitespace-pre-line text-sm leading-relaxed text-stone-700">{{ $product->description ?: 'Tidak ada deskripsi.' }}</div>
                </div>

                {{-- Info Toko + Chat Penjual --}}
                <div class="card mt-6 p-4">
                    <a href="{{ route('stores.show', $product->store) }}" class="flex items-center gap-3 group">
                        @if ($product->store->logo())
                            <img src="{{ $product->store->logo() }}" alt="" class="h-12 w-12 shrink-0 rounded-xl object-cover ring-1 ring-line">
                        @else
                            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-primary text-base font-bold text-white">{{ $product->store->initials() }}</span>
                        @endif
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-bold group-hover:text-primary">{{ $product->store->store_name }}</p>
                            <p class="flex items-center gap-1 truncate text-xs text-stone-500"><x-icon name="map-pin" class="h-3.5 w-3.5 shrink-0" /> {{ $product->store->address }}</p>
                        </div>
                        <x-icon name="chevron-right" class="h-5 w-5 text-stone-400" />
                    </a>
                    @if (! $isOwnProduct && (! auth()->check() || ! auth()->user()->isAdmin()))
                        <form method="POST" action="{{ route('chat.start', $product->store) }}" class="mt-3 border-t border-line pt-3">
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $product->id }}">
                            <button class="btn btn-outline btn-sm w-full"><x-icon name="chat" class="h-4 w-4" /> Chat Penjual</button>
                        </form>
                    @endif
                </div>
            </div>

            {{-- Kotak beli --}}
            <div class="lg:col-span-3">
                <div class="card sticky top-24 p-5">
                    <div class="flex items-center justify-between">
                        <h3 class="font-bold">Atur jumlah</h3>
                        @if (! auth()->check() || ! auth()->user()->isAdmin())
                            <form method="POST" action="{{ route('wishlist.toggle', $product) }}">
                                @csrf
                                <button class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-xs font-semibold transition {{ $wishlisted ? 'bg-rose-50 text-rose-600' : 'text-stone-500 hover:bg-canvas hover:text-rose-500' }}">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="{{ $wishlisted ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z"/></svg>
                                    {{ $wishlisted ? 'Tersimpan' : 'Wishlist' }}
                                </button>
                            </form>
                        @endif
                    </div>

                    <template x-if="selectedVariant">
                        <div class="mt-3 rounded-xl bg-canvas px-3 py-2 text-xs text-stone-600 ring-1 ring-line">
                            Varian: <b class="text-ink" x-text="selectedVariant.label"></b>
                        </div>
                    </template>

                    <div x-show="maxStock > 0">
                        <div class="mt-4 flex items-center gap-3">
                            <div class="flex items-center rounded-xl ring-1 ring-line">
                                <button type="button" @click="qty = Math.max(1, qty - 1)" class="p-2.5 text-primary disabled:text-stone-300" :disabled="qty <= 1"><x-icon name="minus" class="h-4 w-4" /></button>
                                <input type="number" x-model.number="qty" min="1" :max="maxStock" class="w-12 border-0 p-0 text-center text-sm font-bold focus:ring-0 [appearance:textfield]">
                                <button type="button" @click="qty = Math.min(maxStock, qty + 1)" class="p-2.5 text-primary disabled:text-stone-300" :disabled="qty >= maxStock"><x-icon name="plus" class="h-4 w-4" /></button>
                            </div>
                            <span class="text-sm text-stone-500">Stok: <b class="text-ink" x-text="maxStock"></b></span>
                        </div>
                        <div class="mt-5 flex items-center justify-between">
                            <span class="text-sm text-stone-500">Subtotal</span>
                            <span class="text-lg font-extrabold" x-text="rupiah(currentPrice * qty)"></span>
                        </div>

                        @if ($isOwnProduct)
                            <div class="mt-5 rounded-xl bg-accent-soft p-3 text-sm text-accent">Ini produk dari toko Anda sendiri. <a href="{{ route('seller.products.edit', $product) }}" class="font-semibold underline">Ubah produk</a></div>
                        @elseif (auth()->check() && auth()->user()->isAdmin())
                            <div class="mt-5 rounded-xl bg-stone-100 p-3 text-sm text-stone-600">Akun Super Admin tidak dapat berbelanja.</div>
                        @else
                            <form method="POST" action="{{ route('cart.store') }}" class="mt-5 space-y-2">
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $product->id }}">
                                <input type="hidden" name="variant_id" :value="selectedVariant ? selectedVariant.id : ''">
                                <input type="hidden" name="quantity" :value="qty">
                                <button class="btn btn-primary w-full" :disabled="variants.length > 0 && !selectedVariant"><x-icon name="plus" class="h-4 w-4" /> Tambah ke Keranjang</button>
                                <button name="buy_now" value="1" class="btn btn-outline w-full" :disabled="variants.length > 0 && !selectedVariant">Beli Langsung</button>
                            </form>
                        @endif
                    </div>
                    <div x-show="maxStock <= 0" x-cloak class="mt-4 rounded-xl bg-stone-100 p-4 text-center text-sm font-semibold text-stone-600">Stok varian habis</div>
                    <div class="mt-5 space-y-2.5 border-t border-line pt-4 text-xs text-stone-500">
                        <p class="flex items-center gap-2"><x-icon name="truck" class="h-4 w-4 shrink-0 text-primary" /> Dikirim dari <b class="text-ink">{{ $product->store->city() }}</b></p>
                        @if ($defaultAddress && $shippingEstimate)
                            <div class="rounded-xl bg-canvas p-3 ring-1 ring-line">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="flex items-center gap-1.5 font-semibold text-ink"><x-icon name="map-pin" class="h-3.5 w-3.5 text-primary" /> Ke {{ $defaultAddress->shortLocation() }}</span>
                                    <a href="{{ route('profile', ['tab' => 'addresses']) }}" class="font-semibold text-primary hover:underline">Ubah</a>
                                </div>
                                <p class="mt-1 text-stone-600">
                                    Estimasi ongkir <b class="text-ink">{{ rupiah($shippingEstimate['cost']) }}</b>
                                    <span class="text-stone-400">({{ $shippingEstimate['distance_km'] }} km · {{ $shippingEstimate['billable_kg'] }} kg)</span>
                                </p>
                            </div>
                        @elseif (auth()->check() && ! auth()->user()->isAdmin())
                            <a href="{{ route('profile', ['tab' => 'addresses']) }}" class="flex items-center gap-2 rounded-xl bg-amber-50 p-2.5 font-medium text-amber-800 ring-1 ring-amber-200 hover:bg-amber-100/70">
                                <x-icon name="map-pin" class="h-4 w-4 shrink-0" /> Tambah alamat untuk cek estimasi ongkir
                            </a>
                        @endif
                        <p class="flex items-center gap-2"><x-icon name="shield" class="h-4 w-4 shrink-0 text-primary" /> Dana aman ditahan hingga pesanan diterima</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- ================= ULASAN PEMBELI ================= --}}
        <section id="ulasan" class="mt-12 scroll-mt-24">
            <div class="card p-6">
                <div class="flex flex-wrap items-center justify-between gap-4 border-b border-line pb-5">
                    <div>
                        <h2 class="text-xl font-extrabold">Ulasan Pembeli</h2>
                        <p class="text-xs text-stone-500">Hanya pembeli yang telah menyelesaikan transaksi yang dapat menulis ulasan.</p>
                    </div>
                    @if ($reviewCount > 0)
                        <div class="flex items-center gap-3 rounded-2xl bg-canvas px-4 py-2.5">
                            <span class="text-3xl font-extrabold text-amber-600">★ {{ number_format((float) $avgRating, 1) }}</span>
                            <div class="text-xs text-stone-500">
                                <p class="font-bold text-ink">dari 5.0</p>
                                <p>{{ $reviewCount }} ulasan terverifikasi</p>
                            </div>
                        </div>
                    @endif
                </div>

                @if ($product->reviews->isEmpty())
                    <p class="py-8 text-center text-sm text-stone-500">Belum ada ulasan untuk produk ini.</p>
                @else
                    <div class="divide-y divide-line">
                        @foreach ($product->reviews as $rev)
                            <div class="py-4">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2.5">
                                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-primary-soft text-xs font-bold uppercase text-primary">{{ substr($rev->user->displayName(), 0, 1) }}</span>
                                        <div>
                                            <p class="text-sm font-bold">{{ $rev->user->displayName() }}</p>
                                            <p class="text-xs text-amber-500">{{ str_repeat('★', $rev->rating) }}<span class="text-stone-300">{{ str_repeat('★', 5 - $rev->rating) }}</span></p>
                                        </div>
                                    </div>
                                    <span class="text-xs text-stone-400">{{ $rev->created_at->translatedFormat('d M Y') }}</span>
                                </div>
                                @if ($rev->comment)
                                    <p class="mt-2.5 pl-10 text-sm leading-relaxed text-stone-700">{{ $rev->comment }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        @if ($related->count())
            <section class="mt-12">
                <h2 class="mb-4 text-xl font-extrabold">Produk Lainnya</h2>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 sm:gap-4">
                    @foreach ($related as $item)
                        <x-product-card :product="$item" :wishlisted="in_array($item->id, $wishlistedIds)" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</x-layouts.app>
