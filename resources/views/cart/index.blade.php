<x-layouts.app title="Keranjang Belanja">
    <div class="container-page py-6 sm:py-8">
        <h1 class="mb-6 text-2xl font-extrabold">Keranjang Belanja</h1>

        @if ($items->isEmpty())
            <x-empty-state icon="cart" title="Keranjang masih kosong" description="Yuk, temukan produk favoritmu dari berbagai toko.">
                <a href="{{ route('home') }}" class="btn btn-primary">Mulai Belanja</a>
            </x-empty-state>
        @else
            @php
                $initial = $items->map(fn ($c) => [
                    'id' => $c->id, 'store_id' => $c->product->store_id, 'price' => $c->unitPrice(),
                    'quantity' => $c->quantity, 'stock' => $c->availableStock(), 'is_selected' => $c->is_selected,
                ])->values();
            @endphp
            <div x-data="cartPage(@js($initial))" class="grid gap-6 lg:grid-cols-12">
                <div class="space-y-4 lg:col-span-8">
                    <div class="card flex items-center gap-3 px-5 py-4">
                        <input type="checkbox" :checked="allSelected" @change="toggleAll()" class="h-5 w-5 rounded accent-[#2E5A44]">
                        <span class="text-sm font-semibold">Pilih Semua <span class="text-stone-500">({{ $items->count() }} produk)</span></span>
                    </div>

                    @foreach ($groups as $storeId => $storeItems)
                        @php $store = $storeItems->first()->product->store; @endphp
                        <div class="card overflow-hidden" data-store-group>
                            <div class="flex items-center gap-3 border-b border-line px-5 py-3.5">
                                <input type="checkbox" :checked="storeSelected({{ $storeId }})" @change="toggleAll({{ $storeId }})" class="h-5 w-5 rounded accent-[#2E5A44]">
                                <x-icon name="store" class="h-5 w-5 text-primary" />
                                <a href="{{ route('stores.show', $store) }}" class="font-bold hover:text-primary">{{ $store->store_name }}</a>
                                <span class="ml-auto flex items-center gap-1 text-xs text-stone-500"><x-icon name="map-pin" class="h-3.5 w-3.5" /> {{ $store->city() }}</span>
                            </div>
                            <div class="divide-y divide-line">
                                @foreach ($storeItems as $cart)
                                    @php
                                        $p = $cart->product;
                                        $avail = $cart->availableStock();
                                        $price = $cart->unitPrice();
                                        $unavailable = ! $p->is_active || $store->status !== 'approved' || $avail < 1;
                                    @endphp
                                    <div id="cart-item-{{ $cart->id }}" data-cart-item class="flex gap-4 px-5 py-4 {{ $unavailable ? 'opacity-60' : '' }}">
                                        <input type="checkbox" :checked="item({{ $cart->id }})?.is_selected" @change="toggle({{ $cart->id }})" @disabled($unavailable) class="mt-8 h-5 w-5 shrink-0 rounded accent-[#2E5A44]">
                                        <a href="{{ route('products.show', $p) }}" class="shrink-0">
                                            <img src="{{ $cart->displayImage() }}" alt="" class="h-20 w-20 rounded-xl object-cover ring-1 ring-line sm:h-24 sm:w-24">
                                        </a>
                                        <div class="flex min-w-0 flex-1 flex-col">
                                            <a href="{{ route('products.show', $p) }}" class="line-clamp-2 text-sm font-semibold hover:text-primary">{{ $p->name }}</a>
                                            @if ($cart->variant)
                                                <span class="mt-1 inline-flex w-fit items-center rounded-md bg-canvas px-2 py-0.5 text-[11px] font-semibold text-stone-700 ring-1 ring-line">{{ $cart->variant->label() }}</span>
                                            @endif
                                            <p class="mt-0.5 text-xs text-stone-500">{{ $p->weight_gram }} gram · Stok {{ $avail }}</p>
                                            @if ($unavailable)
                                                <p class="mt-1 text-xs font-semibold text-rose-600">Produk / varian tidak tersedia</p>
                                            @endif
                                            <div class="mt-auto flex flex-wrap items-end justify-between gap-3 pt-2">
                                                <p class="text-base font-extrabold">{{ rupiah($price) }}</p>
                                                <div class="flex items-center gap-3">
                                                    <button type="button" @click="remove({{ $cart->id }})" class="rounded-lg p-2 text-stone-400 hover:bg-rose-50 hover:text-rose-600" title="Hapus"><x-icon name="trash" class="h-4 w-4" /></button>
                                                    <div class="flex items-center rounded-xl ring-1 ring-line">
                                                        <button type="button" @click="setQty({{ $cart->id }}, item({{ $cart->id }}).quantity - 1)" :disabled="item({{ $cart->id }})?.quantity <= 1" class="p-2 text-primary disabled:text-stone-300"><x-icon name="minus" class="h-4 w-4" /></button>
                                                        <input type="number" :value="item({{ $cart->id }})?.quantity" @change="setQty({{ $cart->id }}, $event.target.value)" class="w-10 border-0 p-0 text-center text-sm font-bold focus:ring-0 [appearance:textfield]">
                                                        <button type="button" @click="setQty({{ $cart->id }}, item({{ $cart->id }}).quantity + 1)" :disabled="item({{ $cart->id }})?.quantity >= item({{ $cart->id }})?.stock" class="p-2 text-primary disabled:text-stone-300"><x-icon name="plus" class="h-4 w-4" /></button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="lg:col-span-4">
                    <div class="card sticky top-24 p-5">
                        <h2 class="font-bold">Ringkasan Belanja</h2>
                        <div class="mt-4 flex justify-between text-sm">
                            <span class="text-stone-500">Total Harga (<span x-text="selectedQty"></span> barang)</span>
                            <span class="font-semibold" x-text="rupiah(total)"></span>
                        </div>
                        <p class="mt-2 text-xs text-stone-500">Ongkir & voucher dihitung di halaman checkout.</p>
                        <div class="my-4 h-px bg-line"></div>
                        <div class="flex items-center justify-between">
                            <span class="font-bold">Subtotal</span>
                            <span class="text-xl font-extrabold" x-text="rupiah(total)"></span>
                        </div>
                        <a href="{{ route('checkout') }}" class="btn btn-primary btn-lg mt-5 w-full" :class="!selected.length && 'pointer-events-none opacity-50'">
                            Checkout (<span x-text="selected.length"></span>)
                        </a>
                        <div class="voucher-ticket mt-4">
                            <x-icon name="ticket" class="h-5 w-5 shrink-0" />
                            <p class="text-xs font-semibold">Punya kode voucher? Masukkan di halaman checkout.</p>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-layouts.app>
