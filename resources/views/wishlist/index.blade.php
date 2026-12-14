<x-layouts.app title="Wishlist Saya">
    <div class="container-page py-6 sm:py-8">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold">Wishlist & Produk Favorit</h1>
                <p class="text-sm text-stone-500">{{ $products->total() }} produk tersimpan untuk dibeli nanti.</p>
            </div>
            <a href="{{ route('home') }}" class="btn btn-outline btn-sm"><x-icon name="bag" class="h-4 w-4" /> Jelajahi Produk</a>
        </div>

        @if ($products->isEmpty())
            <x-empty-state icon="heart" title="Wishlist masih kosong" description="Tekan ikon hati pada produk yang Anda sukai untuk menyimpannya di sini.">
                <a href="{{ route('home') }}" class="btn btn-primary">Mulai Belanja</a>
            </x-empty-state>
        @else
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-4 xl:grid-cols-5">
                @foreach ($products as $product)
                    <x-product-card :product="$product" :wishlisted="true" />
                @endforeach
            </div>
            <div class="mt-8">{{ $products->links() }}</div>
        @endif
    </div>
</x-layouts.app>
