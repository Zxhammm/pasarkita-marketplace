<x-layouts.app :title="$category?->name ?? ($search ? 'Cari: '.$search : 'Belanja Online Multi-Toko')">
    <div class="container-page py-6 sm:py-8">

        @if ($showHero)
            {{-- ================= HERO ================= --}}
            <section class="relative mb-8 overflow-hidden rounded-3xl bg-primary px-6 py-10 text-white sm:px-10 sm:py-14">
                <div class="absolute inset-0 opacity-[.07]" style="background-image: radial-gradient(#fff 1.2px, transparent 1.2px); background-size: 20px 20px;"></div>
                <div class="absolute -right-20 -top-20 h-80 w-80 rounded-full bg-accent/50 blur-3xl"></div>
                <x-logo-watermark class="absolute -left-10 -bottom-14 h-72 w-72 -rotate-12 text-white/[0.07]" />
                <div class="relative grid items-center gap-8 lg:grid-cols-2">
                    <div>
                        <span class="badge-accent mb-4"><x-icon name="sparkles" class="h-3 w-3" /> Promo Akhir Tahun</span>
                        <h1 class="text-3xl font-extrabold leading-tight sm:text-4xl lg:text-5xl">Belanja dari banyak toko, <span class="text-[#E6C9A8]">bayar sekali.</span></h1>
                        <p class="mt-4 max-w-lg text-white/80">Produk lokal pilihan dari berbagai penjual terpercaya. Ongkir dihitung otomatis berdasarkan jarak & berat paket.</p>
                        <div class="mt-6 flex flex-wrap gap-3">
                            <a href="#katalog" class="btn btn-lg bg-white text-primary hover:bg-canvas">Mulai Belanja <x-icon name="arrow-right" class="h-4 w-4" /></a>
                            <a href="{{ route('become-seller') }}" class="btn btn-lg text-white ring-1 ring-inset ring-white/40 hover:bg-white/10">Buka Toko Gratis</a>
                        </div>
                    </div>
                    <div class="hidden grid-cols-2 gap-3 lg:grid">
                        @foreach ($vouchers as $v)
                            <button type="button" x-data
                                    @click="navigator.clipboard?.writeText(@js($v->code)); $store.toast.push('Kode voucher ' + @js($v->code) + ' disalin!')"
                                    class="voucher-ticket bg-card! text-left text-accent transition hover:scale-[1.02]">
                                <x-icon name="ticket" class="h-8 w-8 shrink-0" />
                                <div class="min-w-0">
                                    <p class="text-[11px] font-semibold uppercase tracking-wide">Salin Voucher</p>
                                    <p class="truncate text-lg font-extrabold">{{ $v->code }}</p>
                                    <p class="truncate text-xs text-stone-500">Diskon {{ $v->label() }} · min. {{ rupiah($v->min_purchase) }}</p>
                                </div>
                            </button>
                        @endforeach
                        <div class="col-span-2 flex items-center gap-4 rounded-2xl bg-white/10 p-4 ring-1 ring-white/15 backdrop-blur">
                            <x-icon name="truck" class="h-8 w-8 shrink-0 text-[#E6C9A8]" />
                            <p class="text-sm text-white/85"><b class="text-white">Checkout sekali untuk banyak toko.</b> Pesanan otomatis dipisah per penjual dan masing-masing mendapat nomor resi sendiri.</p>
                        </div>
                    </div>
                </div>
            </section>
        @endif

        {{-- ================= KATEGORI ================= --}}
        <section id="katalog" class="mb-6 scroll-mt-24">
            <div class="scroll-thin -mx-4 flex gap-2 overflow-x-auto px-4 pb-2">
                <a href="{{ route('home', array_filter(['search' => $search, 'sort' => $sort !== 'latest' ? $sort : null])) }}"
                   class="tab {{ ! $category ? 'tab-active' : '' }}">Semua</a>
                @foreach ($categories as $cat)
                    <a href="{{ route('home', array_filter(['category' => $cat->slug, 'search' => $search, 'sort' => $sort !== 'latest' ? $sort : null])) }}"
                       class="tab {{ $category?->id === $cat->id ? 'tab-active' : '' }}">
                        {{ $cat->name }}
                        <span class="ml-1 text-xs {{ $category?->id === $cat->id ? 'text-white/70' : 'text-accent' }}">{{ $cat->products_count }}</span>
                    </a>
                @endforeach
            </div>
        </section>

        <div class="mb-4 flex flex-wrap items-center justify-between gap-3" x-data="{ openFilter: @js($minPrice !== null || $maxPrice !== null || $city || $inStock) }">
            <div>
                <h2 class="text-xl font-extrabold">
                    @if ($search) Hasil pencarian “{{ $search }}” @elseif ($category) {{ $category->name }} @else Produk Terbaru @endif
                </h2>
                <p class="text-sm text-stone-500">{{ $products->total() }} produk ditemukan</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" @click="openFilter = !openFilter" class="btn btn-sm ring-1 ring-inset ring-line bg-card text-stone-700 hover:bg-primary-soft hover:text-primary">
                    <x-icon name="filter" class="h-4 w-4" /> Filter
                    @if ($minPrice !== null || $maxPrice !== null || $city || $inStock)
                        <span class="h-2 w-2 rounded-full bg-accent"></span>
                    @endif
                </button>
                <form method="GET" class="flex items-center gap-2">
                    @foreach (['search' => $search, 'category' => $category?->slug, 'min_price' => $minPrice, 'max_price' => $maxPrice, 'city' => $city, 'in_stock' => $inStock ? 1 : null] as $k => $v)
                        @if ($v !== null && $v !== '')<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif
                    @endforeach
                    <label class="hidden text-sm text-stone-500 sm:inline">Urutkan</label>
                    <select name="sort" onchange="this.form.submit()" class="input w-44 py-2">
                        <option value="latest" @selected($sort === 'latest')>Terbaru</option>
                        <option value="popular" @selected($sort === 'popular')>Terlaris</option>
                        <option value="rating" @selected($sort === 'rating')>Rating Tertinggi</option>
                        <option value="price_asc" @selected($sort === 'price_asc')>Harga Terendah</option>
                        <option value="price_desc" @selected($sort === 'price_desc')>Harga Tertinggi</option>
                    </select>
                </form>
            </div>

            {{-- Panel Filter Lanjutan (Harga Min-Max, Kota, Stok Tersedia) --}}
            <form x-show="openFilter" x-cloak method="GET" class="card mt-2 flex w-full flex-wrap items-end gap-3 p-4">
                @if ($search)<input type="hidden" name="search" value="{{ $search }}">@endif
                @if ($category)<input type="hidden" name="category" value="{{ $category->slug }}">@endif
                @if ($sort !== 'latest')<input type="hidden" name="sort" value="{{ $sort }}">@endif
                <div class="w-36">
                    <label class="label text-xs">Harga Min (Rp)</label>
                    <input type="number" name="min_price" value="{{ $minPrice }}" min="0" class="input py-2 text-xs" placeholder="0">
                </div>
                <div class="w-36">
                    <label class="label text-xs">Harga Maks (Rp)</label>
                    <input type="number" name="max_price" value="{{ $maxPrice }}" min="0" class="input py-2 text-xs" placeholder="1000000">
                </div>
                <div class="w-44">
                    <label class="label text-xs">Lokasi Kota Toko</label>
                    <select name="city" class="input py-2 text-xs">
                        <option value="">Semua Kota</option>
                        @foreach ($cities as $c)
                            <option value="{{ $c }}" @selected($city === $c)>{{ $c }}</option>
                        @endforeach
                    </select>
                </div>
                <label class="flex h-9 items-center gap-2 rounded-xl bg-canvas px-3 text-xs font-semibold text-stone-700">
                    <input type="checkbox" name="in_stock" value="1" @checked($inStock) class="h-4 w-4 rounded accent-[#2E5A44]"> Stok Tersedia
                </label>
                <div class="ml-auto flex gap-2">
                    <a href="{{ route('home', array_filter(['search' => $search, 'category' => $category?->slug])) }}" class="btn btn-ghost btn-sm">Reset</a>
                    <button class="btn btn-primary btn-sm">Terapkan</button>
                </div>
            </form>
        </div>

        @if ($products->count())
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-4 xl:grid-cols-5">
                @foreach ($products as $product)
                    <x-product-card :product="$product" :best-seller="in_array($product->id, $bestSellerIds)" :wishlisted="in_array($product->id, $wishlistedIds)" />
                @endforeach
            </div>
            <div class="mt-8">{{ $products->links() }}</div>
        @else
            <x-empty-state icon="search" title="Produk tidak ditemukan" description="Coba kata kunci lain atau pilih kategori berbeda.">
                <a href="{{ route('home') }}" class="btn btn-primary">Lihat Semua Produk</a>
            </x-empty-state>
        @endif
    </div>
</x-layouts.app>
