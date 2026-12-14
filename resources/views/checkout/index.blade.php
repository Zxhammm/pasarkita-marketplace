<x-layouts.app title="Checkout">
    <div class="container-page py-6 sm:py-8"
         x-data="checkoutPage({ addressId: @js($address?->id), summary: @js($summary), previewUrl: @js(route('checkout.preview')) })">
        <div class="mb-6 flex items-center gap-3">
            <a href="{{ route('cart') }}" class="rounded-xl p-2 text-stone-500 hover:bg-card"><x-icon name="arrow-left" class="h-5 w-5" /></a>
            <h1 class="text-2xl font-extrabold">Checkout</h1>
        </div>

        <div class="grid gap-6 lg:grid-cols-12">
            <div class="space-y-5 lg:col-span-8">
                {{-- ========== ALAMAT ========== --}}
                <section class="card p-5">
                    <div class="mb-4 flex items-center justify-between">
                        <h2 class="flex items-center gap-2 font-bold"><x-icon name="map-pin" class="h-5 w-5 text-primary" /> Alamat Pengiriman</h2>
                        <button type="button" @click="$dispatch('open-modal', 'add-address')" class="btn btn-outline btn-sm"><x-icon name="plus" class="h-4 w-4" /> Tambah Alamat</button>
                    </div>
                    @if ($addresses->isEmpty())
                        <div class="rounded-xl border border-dashed border-amber-300 bg-amber-50 p-4 text-sm text-amber-800">
                            Anda belum memiliki alamat. <b>Wajib menambahkan alamat pengiriman</b> sebelum melanjutkan pembayaran.
                        </div>
                    @else
                        <div class="grid gap-3 sm:grid-cols-2">
                            @foreach ($addresses as $addr)
                                <div class="relative rounded-xl p-4 ring-1 transition"
                                     :class="addressId === {{ $addr->id }} ? 'ring-2 ring-primary bg-primary-soft/50' : 'ring-line hover:ring-primary/40'">
                                    <label class="block cursor-pointer">
                                        <input type="radio" name="address_pick" value="{{ $addr->id }}" class="sr-only" @change="selectAddress({{ $addr->id }})" :checked="addressId === {{ $addr->id }}">
                                        <div class="flex items-center gap-2">
                                            <span class="font-bold">{{ $addr->label }}</span>
                                            @if ($addr->is_default)<span class="badge-accent-soft">Utama</span>@endif
                                            <span x-show="addressId === {{ $addr->id }}" class="ml-auto flex h-5 w-5 items-center justify-center rounded-full bg-primary text-white"><x-icon name="check" class="h-3 w-3" stroke="3" /></span>
                                        </div>
                                        <p class="mt-1 text-sm font-medium">{{ $addr->recipient_name }} · {{ $addr->phone }}</p>
                                        <p class="mt-1 line-clamp-2 text-xs text-stone-500">{{ $addr->full_address }}</p>
                                        @if ($addr->regionSummary())
                                            <p class="mt-0.5 line-clamp-1 text-[11px] font-medium text-stone-500">{{ $addr->regionSummary() }}</p>
                                        @endif
                                        @if ($addr->landmark)
                                            <p class="mt-0.5 line-clamp-1 text-[11px] text-accent">Patokan: {{ $addr->landmark }}</p>
                                        @endif
                                    </label>
                                    <div class="mt-2.5 flex justify-end border-t border-line/70 pt-2">
                                        <button type="button" @click="$dispatch('open-modal', 'edit-address-{{ $addr->id }}')" class="inline-flex items-center gap-1 text-xs font-semibold text-primary hover:underline">
                                            <x-icon name="pencil" class="h-3.5 w-3.5" /> Ubah Alamat
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>

                {{-- ========== ITEM PER TOKO ========== --}}
                <template x-for="(g, gi) in summary.groups" :key="g.store_id">
                    <section class="card overflow-hidden">
                        <div class="flex items-center gap-2 border-b border-line px-5 py-3.5">
                            <span class="flex h-6 w-6 items-center justify-center rounded-md bg-ink text-xs font-bold text-white" x-text="gi + 1"></span>
                            <x-icon name="store" class="h-5 w-5 text-primary" />
                            <span class="font-bold" x-text="g.store_name"></span>
                            <span class="ml-auto text-xs text-stone-500" x-text="g.store_city"></span>
                        </div>
                        <div class="divide-y divide-line">
                            <template x-for="it in g.items" :key="it.cart_id">
                                <div class="flex gap-4 px-5 py-3.5">
                                    <img :src="it.image" class="h-16 w-16 rounded-xl object-cover ring-1 ring-line" alt="">
                                    <div class="min-w-0 flex-1">
                                        <p class="line-clamp-1 text-sm font-semibold" x-text="it.name"></p>
                                        <p x-show="it.variant_label" x-cloak class="mt-0.5 inline-block rounded-md bg-canvas px-2 py-0.5 text-[11px] font-semibold text-stone-700 ring-1 ring-line" x-text="it.variant_label"></p>
                                        <p class="text-xs text-stone-500"><span x-text="it.quantity"></span> × <span x-text="rupiah(it.price)"></span> · <span x-text="it.weight_gram * it.quantity"></span> g</p>
                                    </div>
                                    <p class="text-sm font-bold" x-text="rupiah(it.line_total)"></p>
                                </div>
                            </template>
                        </div>
                        <div class="border-t border-line bg-canvas/30 px-5 py-3">
                            <input type="text" x-model="notes[g.store_id]" maxlength="500"
                                   class="input bg-card py-2 text-xs"
                                   placeholder="Catatan untuk penjual (opsional, mis. ukuran L, warna cokelat, packing bubble)…">
                        </div>
                        <div class="border-t border-line bg-canvas/60 px-5 py-3.5 text-sm space-y-2.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2 text-stone-600">
                                    <x-icon name="truck" class="h-4 w-4 text-primary" />
                                    <span x-show="summary.has_address">Pengiriman · <span x-text="g.distance_km"></span> km · <span x-text="g.billable_kg"></span> kg</span>
                                    <span x-show="!summary.has_address" class="text-amber-700">Pilih alamat untuk menghitung ongkir</span>
                                </div>
                                <span class="font-bold" x-text="rupiah(g.shipping_cost)"></span>
                            </div>
                            <div x-show="summary.has_address && g.shipping_options && g.shipping_options.length" class="grid gap-2 sm:grid-cols-3">
                                <template x-for="opt in g.shipping_options" :key="g.store_id + '-' + opt.code">
                                    <button type="button" @click="selectShipping(g.store_id, opt.code)"
                                            class="flex flex-col rounded-xl bg-card px-3 py-2 text-left ring-1 transition"
                                            :class="(shippingServices[g.store_id] || g.shipping_service) === opt.code ? 'ring-2 ring-primary bg-primary-soft/50' : 'ring-line hover:ring-primary/40'">
                                        <div class="flex items-center justify-between gap-1">
                                            <span class="text-xs font-bold text-ink" x-text="opt.label"></span>
                                            <span class="text-[11px] font-bold text-primary" x-text="rupiah(opt.cost)"></span>
                                        </div>
                                        <span class="mt-0.5 text-[11px] text-stone-500" x-text="'Estimasi ' + opt.etd"></span>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </section>
                </template>

                {{-- ========== METODE BAYAR ========== --}}
                <section class="card p-5">
                    <h2 class="mb-4 flex items-center gap-2 font-bold"><x-icon name="wallet" class="h-5 w-5 text-primary" /> Metode Pembayaran</h2>
                    <div class="space-y-4">
                        @foreach ($methods as $group => $list)
                            <div>
                                <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-stone-500">{{ $group }}</p>
                                <div class="grid gap-2 sm:grid-cols-3">
                                    @foreach ($list as $m)
                                        <label class="flex cursor-pointer items-center gap-3 rounded-xl p-3.5 ring-1 transition"
                                               :class="method === '{{ $m['code'] }}' ? 'ring-2 ring-primary bg-primary-soft/50' : 'ring-line hover:ring-primary/40'">
                                            <input type="radio" value="{{ $m['code'] }}" x-model="method" class="h-4 w-4 accent-[#2E5A44]">
                                            <x-icon :name="str_starts_with($m['code'], 'va_') ? 'building' : 'qr'" class="h-5 w-5 text-stone-500" />
                                            <span class="text-sm font-semibold">{{ $m['label'] }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            </div>

            {{-- ========== RINGKASAN ========== --}}
            <div class="lg:col-span-4">
                <div class="card sticky top-24 p-5">
                    <h2 class="font-bold">Voucher Diskon</h2>
                    <template x-if="!summary.voucher">
                        <div class="mt-3 space-y-2.5">
                            <div class="flex gap-2">
                                <div class="relative flex-1">
                                    <x-icon name="ticket" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-accent" />
                                    <input x-model="voucherInput" @keydown.enter.prevent="applyVoucher()" class="input pl-9 uppercase" placeholder="Kode voucher">
                                </div>
                                <button type="button" @click="applyVoucher()" class="btn btn-accent" :disabled="!voucherInput || loading">Pakai</button>
                            </div>
                            @if ($vouchers->isNotEmpty())
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach ($vouchers as $v)
                                        <button type="button" @click="voucherInput = @js($v->code); applyVoucher()"
                                                class="inline-flex items-center gap-1 rounded-lg border border-dashed border-accent/50 bg-accent-soft px-2.5 py-1 text-[11px] font-bold text-accent transition hover:bg-accent hover:text-white">
                                            <x-icon name="ticket" class="h-3 w-3" /> {{ $v->code }} ({{ $v->label() }})
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </template>
                    <template x-if="summary.voucher">
                        <div class="voucher-ticket mt-3">
                            <x-icon name="ticket" class="h-6 w-6 shrink-0" />
                            <div class="flex-1">
                                <p class="text-sm font-extrabold" x-text="summary.voucher.code"></p>
                                <p class="text-xs">Hemat <span x-text="rupiah(summary.discount_amount)"></span></p>
                            </div>
                            <button type="button" @click="removeVoucher()" class="rounded-lg p-1 hover:bg-white/60"><x-icon name="x" class="h-4 w-4" /></button>
                        </div>
                    </template>

                    <div class="my-5 h-px bg-line"></div>
                    <h2 class="font-bold">Ringkasan Pembayaran</h2>
                    <dl class="mt-3 space-y-2.5 text-sm" :class="loading && 'opacity-50'">
                        <div class="flex justify-between"><dt class="text-stone-500">Total Harga Produk</dt><dd class="font-semibold" x-text="rupiah(summary.total_product_price)"></dd></div>
                        <div class="flex justify-between"><dt class="text-stone-500">Total Ongkir (<span x-text="summary.groups.length"></span> toko)</dt><dd class="font-semibold" x-text="rupiah(summary.total_shipping_cost)"></dd></div>
                        <div class="flex justify-between text-accent" x-show="summary.discount_amount > 0"><dt>Diskon Voucher</dt><dd class="font-semibold" x-text="'- ' + rupiah(summary.discount_amount)"></dd></div>
                    </dl>
                    <div class="my-4 h-px bg-line"></div>
                    <div class="flex items-center justify-between">
                        <span class="font-bold">Total Tagihan</span>
                        <span class="text-2xl font-extrabold" x-text="rupiah(summary.grand_total)"></span>
                    </div>

                    <template x-if="summary.errors.length">
                        <div class="mt-4 space-y-1 rounded-xl bg-rose-50 p-3 text-xs text-rose-700">
                            <template x-for="e in summary.errors"><p x-text="'• ' + e"></p></template>
                        </div>
                    </template>

                    <form method="POST" action="{{ route('checkout.store') }}" class="mt-5" x-data="{ submitting: false }" @submit="submitting = true">
                        @csrf
                        <input type="hidden" name="address_id" :value="addressId">
                        <input type="hidden" name="payment_method" :value="method">
                        <input type="hidden" name="voucher_code" :value="summary.voucher ? summary.voucher.code : ''">
                        <template x-for="g in summary.groups" :key="'note-' + g.store_id">
                            <input type="hidden" :name="'notes[' + g.store_id + ']'" :value="notes[g.store_id] || ''">
                        </template>
                        <template x-for="g in summary.groups" :key="'svc-' + g.store_id">
                            <input type="hidden" :name="'shipping_services[' + g.store_id + ']'" :value="shippingServices[g.store_id] || g.shipping_service || 'reguler'">
                        </template>
                        <button class="btn btn-primary btn-lg w-full" :disabled="!canPay || submitting">
                            <x-icon name="lock" class="h-4 w-4" />
                            <span x-text="submitting ? 'Memproses…' : 'Bayar Sekarang'"></span>
                        </button>
                        <p class="mt-2 text-center text-xs text-stone-500" x-show="!addressId">Pilih alamat pengiriman terlebih dahulu.</p>
                        <p class="mt-2 text-center text-xs text-stone-500" x-show="addressId && !method">Pilih metode pembayaran.</p>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <x-modal name="add-address" title="Tambah Alamat Baru" max-width="max-w-2xl" :show="$errors->address->any() && ! old('editing_address_id')">
        @include('partials.address-form', ['address' => null, 'redirect' => 'checkout'])
    </x-modal>

    @foreach ($addresses as $addr)
        <x-modal :name="'edit-address-'.$addr->id" title="Ubah Alamat" max-width="max-w-2xl" :show="$errors->address->any() && (int) old('editing_address_id') === (int) $addr->id">
            @include('partials.address-form', ['address' => $addr, 'redirect' => 'checkout'])
        </x-modal>
    @endforeach
</x-layouts.app>
