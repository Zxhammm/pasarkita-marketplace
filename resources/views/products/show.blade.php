<x-layouts.app :title="$product->name">
    @php
        $gallery = $product->gallery();
        $avgRating = $product->reviews->avg('rating');
        $reviewCount = $product->reviews->count();
    @endphp
    <div class="container-page py-6 sm:py-8">
        <nav class="mb-5 flex items-center gap-1.5 text-sm text-stone-500">
            <a href="{{ route('home') }}" class="hover:text-primary">Beranda</a>
            <x-icon name="chevron-right" class="h-3.5 w-3.5" />
            <a href="{{ route('home', ['category' => $product->category->slug]) }}" class="hover:text-primary">{{ $product->category->name }}</a>
            <x-icon name="chevron-right" class="h-3.5 w-3.5" />
            <span class="truncate text-ink">{{ $product->name }}</span>
        </nav>

        <div class="grid gap-6 lg:grid-cols-12">
            {{-- Foto & Galeri Multi-Foto --}}
            <div class="lg:col-span-5" x-data="{ active: @js($gallery[0]) }">
                <div class="card mx-auto max-w-md overflow-hidden p-3 lg:max-w-none">
                    <img :src="active" alt="{{ $product->name }}" class="aspect-square w-full rounded-xl object-cover">
                    @if (count($gallery) > 1)
                        <div class="mt-3 grid grid-cols-5 gap-2">
                            @foreach ($gallery as $imgUrl)
                                <button type="button" @click="active = @js($imgUrl)"
                                        class="overflow-hidden rounded-xl ring-2 transition"
                                        :class="active === @js($imgUrl) ? 'ring-primary' : 'ring-transparent opacity-70 hover:opacity-100'">
                                    <img src="{{ $imgUrl }}" alt="" class="aspect-square w-full object-cover">
                                </button>
                            @endforeach
                        </div>
                    @endif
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
                    <span>Stok {{ $product->stock }}</span>
                </div>
                <p class="mt-4 text-3xl font-extrabold">{{ rupiah($product->price) }}</p>

                <div class="mt-6 grid grid-cols-2 gap-3">
                    <div class="rounded-xl bg-card p-3 ring-1 ring-line">
                        <p class="flex items-center gap-1.5 text-xs text-stone-500"><x-icon name="scale" class="h-4 w-4" /> Berat</p>
                        <p class="mt-1 font-bold">{{ number_format($product->weight_gram, 0, ',', '.') }} gram</p>
                    </div>
                    <div class="rounded-xl bg-card p-3 ring-1 ring-line">
                        <p class="flex items-center gap-1.5 text-xs text-stone-500"><x-icon name="cube" class="h-4 w-4" /> Stok Tersedia</p>
                        <p class="mt-1 font-bold {{ $product->stock <= 5 ? 'text-accent' : '' }}">{{ $product->stock }} pcs</p>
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
                <div class="card sticky top-24 p-5" x-data="{ qty: 1, max: {{ $product->stock }} }">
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
                    @if ($product->stock > 0)
                        <div class="mt-4 flex items-center gap-3">
                            <div class="flex items-center rounded-xl ring-1 ring-line">
                                <button type="button" @click="qty = Math.max(1, qty - 1)" class="p-2.5 text-primary disabled:text-stone-300" :disabled="qty <= 1"><x-icon name="minus" class="h-4 w-4" /></button>
                                <input type="number" x-model.number="qty" min="1" :max="max" class="w-12 border-0 p-0 text-center text-sm font-bold focus:ring-0 [appearance:textfield]">
                                <button type="button" @click="qty = Math.min(max, qty + 1)" class="p-2.5 text-primary disabled:text-stone-300" :disabled="qty >= max"><x-icon name="plus" class="h-4 w-4" /></button>
                            </div>
                            <span class="text-sm text-stone-500">Stok: <b class="text-ink">{{ $product->stock }}</b></span>
                        </div>
                        <div class="mt-5 flex items-center justify-between">
                            <span class="text-sm text-stone-500">Subtotal</span>
                            <span class="text-lg font-extrabold" x-text="rupiah({{ (float) $product->price }} * qty)"></span>
                        </div>

                        @if ($isOwnProduct)
                            <div class="mt-5 rounded-xl bg-accent-soft p-3 text-sm text-accent">Ini produk dari toko Anda sendiri. <a href="{{ route('seller.products.edit', $product) }}" class="font-semibold underline">Ubah produk</a></div>
                        @elseif (auth()->check() && auth()->user()->isAdmin())
                            <div class="mt-5 rounded-xl bg-stone-100 p-3 text-sm text-stone-600">Akun Super Admin tidak dapat berbelanja.</div>
                        @else
                            <form method="POST" action="{{ route('cart.store') }}" class="mt-5 space-y-2">
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $product->id }}">
                                <input type="hidden" name="quantity" :value="qty">
                                <button class="btn btn-primary w-full"><x-icon name="plus" class="h-4 w-4" /> Tambah ke Keranjang</button>
                                <button name="buy_now" value="1" class="btn btn-outline w-full">Beli Langsung</button>
                            </form>
                        @endif
                    @else
                        <div class="mt-4 rounded-xl bg-stone-100 p-4 text-center text-sm font-semibold text-stone-600">Stok habis</div>
                    @endif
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
