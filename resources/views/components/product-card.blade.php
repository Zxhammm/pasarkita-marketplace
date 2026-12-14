@props(['product', 'bestSeller' => false, 'wishlisted' => false])
<div class="group relative flex flex-col overflow-hidden rounded-2xl bg-card shadow-card ring-1 ring-line/70 transition-all duration-300 ease-[cubic-bezier(.22,1,.36,1)] hover:-translate-y-1.5 hover:shadow-lift hover:ring-primary/30">
    @if (auth()->check() && ! auth()->user()->isAdmin())
        <button type="button"
                x-data="{ saved: @js($wishlisted), busy: false }"
                @click.prevent.stop="if (busy) return; busy = true; axios.post(@js(route('wishlist.toggle', $product))).then(r => { saved = r.data.wishlisted; $store.toast.push(r.data.message); }).finally(() => busy = false)"
                class="absolute right-2.5 top-2.5 z-10 flex h-8 w-8 items-center justify-center rounded-full bg-white/90 shadow-sm ring-1 ring-line backdrop-blur transition hover:scale-110"
                :class="saved ? 'text-rose-500' : 'text-stone-400 hover:text-rose-500'"
                title="Simpan ke Wishlist">
            <svg class="h-4 w-4" viewBox="0 0 24 24" :fill="saved ? 'currentColor' : 'none'" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z"/></svg>
        </button>
    @endif

    <a href="{{ route('products.show', $product) }}" class="flex flex-1 flex-col">
        <div class="relative overflow-hidden">
            <img src="{{ $product->image }}" alt="{{ $product->name }}" loading="lazy"
                 class="product-img transition duration-500 group-hover:scale-105">
            <div class="absolute left-2.5 top-2.5 flex flex-col items-start gap-1">
                @if ($bestSeller)
                    <span class="badge-accent"><x-icon name="fire" class="h-3 w-3" stroke="2.2" /> Terlaris</span>
                @endif
                @if ($product->stock > 0 && $product->stock <= 5)
                    <span class="rounded-md bg-ink/80 px-2 py-0.5 text-[11px] font-semibold text-white backdrop-blur">Sisa {{ $product->stock }}</span>
                @endif
            </div>
            @if ($product->stock < 1)
                <div class="absolute inset-0 flex items-center justify-center bg-white/70 backdrop-blur-[1px]">
                    <span class="rounded-full bg-ink px-3 py-1 text-xs font-bold text-white">Stok Habis</span>
                </div>
            @endif
        </div>
        <div class="flex flex-1 flex-col p-3.5">
            <span class="mb-1 text-[11px] font-semibold uppercase tracking-wide text-accent">{{ $product->category->name }}</span>
            <h3 class="line-clamp-2 min-h-[2.5rem] text-sm font-semibold leading-snug text-ink group-hover:text-primary">{{ $product->name }}</h3>
            <p class="mt-2 text-base font-extrabold text-ink">{{ rupiah($product->price) }}</p>
            <div class="mt-auto flex items-center justify-between gap-2 pt-3 text-xs text-stone-500">
                <span class="flex min-w-0 items-center gap-1">
                    <x-icon name="map-pin" class="h-3.5 w-3.5 shrink-0" />
                    <span class="truncate">{{ $product->store->city() }}</span>
                </span>
                @if (($product->reviews_count ?? 0) > 0)
                    <span class="flex shrink-0 items-center gap-0.5 font-semibold text-amber-600">
                        ★ {{ number_format((float) $product->reviews_avg_rating, 1) }}
                        <span class="font-normal text-stone-400">({{ $product->reviews_count }})</span>
                    </span>
                @elseif (($product->sold ?? 0) > 0)
                    <span class="shrink-0">{{ $product->sold }} terjual</span>
                @endif
            </div>
            <p class="mt-1 truncate text-xs font-medium text-stone-600">{{ $product->store->store_name }}</p>
        </div>
    </a>
</div>
