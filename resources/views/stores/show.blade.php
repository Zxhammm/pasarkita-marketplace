<x-layouts.app :title="$store->store_name">
    <div class="container-page py-6 sm:py-8">
        <div class="card mb-8 overflow-hidden">
            <div class="h-24 bg-primary" style="background-image: radial-gradient(rgba(255,255,255,.08) 1.2px, transparent 1.2px); background-size: 18px 18px;"></div>
            <div class="flex flex-col gap-4 px-6 pb-6 sm:flex-row sm:items-end">
                @if ($store->logo())
                    <img src="{{ $store->logo() }}" alt="{{ $store->store_name }}" class="-mt-10 h-20 w-20 rounded-2xl object-cover shadow-lift ring-4 ring-white">
                @else
                    <span class="-mt-10 flex h-20 w-20 items-center justify-center rounded-2xl bg-card text-2xl font-extrabold text-primary shadow-lift ring-4 ring-white">{{ $store->initials() }}</span>
                @endif
                <div class="flex-1">
                    <h1 class="text-2xl font-extrabold">{{ $store->store_name }}</h1>
                    <p class="mt-1 flex items-center gap-1 text-sm text-stone-500"><x-icon name="map-pin" class="h-4 w-4" /> {{ $store->address }}</p>
                </div>
                <div class="flex items-center gap-5">
                    <div class="text-center"><p class="text-xl font-extrabold">{{ $products->total() }}</p><p class="text-xs text-stone-500">Produk</p></div>
                    <div class="text-center"><p class="text-xl font-extrabold">{{ $store->created_at->translatedFormat('M Y') }}</p><p class="text-xs text-stone-500">Bergabung</p></div>
                    @if (! auth()->check() || (auth()->id() !== $store->user_id && ! auth()->user()->isAdmin()))
                        <form method="POST" action="{{ route('chat.start', $store) }}">
                            @csrf
                            <button class="btn btn-primary btn-sm"><x-icon name="chat" class="h-4 w-4" /> Chat Toko</button>
                        </form>
                    @endif
                </div>
            </div>
            @if ($store->description)
                <p class="border-t border-line px-6 py-4 text-sm text-stone-600">{{ $store->description }}</p>
            @endif
        </div>

        @if ($products->count())
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-5">
                @foreach ($products as $product)
                    <x-product-card :product="$product" :wishlisted="in_array($product->id, $wishlistedIds ?? [])" />
                @endforeach
            </div>
            <div class="mt-8">{{ $products->links() }}</div>
        @else
            <x-empty-state icon="store" title="Belum ada produk" description="Toko ini belum menambahkan produk." />
        @endif
    </div>
</x-layouts.app>
