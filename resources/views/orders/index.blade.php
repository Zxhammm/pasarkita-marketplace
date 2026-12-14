<x-layouts.app title="Pesanan Saya">
    <div class="container-page py-6 sm:py-8">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold">Pesanan Saya</h1>
                <p class="text-sm text-stone-500">Pantau status pesanan dan nomor resi pengiriman dari tiap toko.</p>
            </div>
            <a href="{{ route('home') }}" class="btn btn-outline btn-sm"><x-icon name="bag" class="h-4 w-4" /> Belanja Lagi</a>
        </div>

        {{-- Tab filter status --}}
        <div class="scroll-thin -mx-4 mb-6 flex gap-2 overflow-x-auto px-4 pb-2">
            <a href="{{ route('orders.index') }}" class="tab {{ ! $status ? 'tab-active' : '' }}">
                Semua <span class="ml-1 text-xs opacity-75">{{ $counts->sum() }}</span>
            </a>
            @foreach (\App\Models\Order::statusLabels() as $key => $label)
                <a href="{{ route('orders.index', ['status' => $key]) }}" class="tab {{ $status === $key ? 'tab-active' : '' }}">
                    {{ $label }}
                    @if (($counts[$key] ?? 0) > 0)
                        <span class="ml-1 rounded-full px-1.5 py-0.5 text-[11px] {{ $status === $key ? 'bg-white/20 text-white' : 'bg-accent-soft text-accent' }}">{{ $counts[$key] }}</span>
                    @endif
                </a>
            @endforeach
        </div>

        @if ($orders->isEmpty())
            <x-empty-state icon="receipt" title="Belum ada pesanan" description="Pesanan yang Anda buat akan tampil di sini beserta status dan nomor resinya.">
                <a href="{{ route('home') }}" class="btn btn-primary">Jelajahi Produk</a>
            </x-empty-state>
        @else
            <div class="space-y-4">
                @foreach ($orders as $order)
                    <div class="card overflow-hidden">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line bg-stone-50/50 px-5 py-3.5 text-sm">
                            <div class="flex flex-wrap items-center gap-2">
                                <x-icon name="store" class="h-4 w-4 text-primary" />
                                <a href="{{ route('stores.show', $order->store) }}" class="font-bold hover:text-primary">{{ $order->store->store_name }}</a>
                                <span class="text-stone-300">|</span>
                                <span class="font-mono text-xs text-stone-500">{{ $order->orderCode() }}</span>
                                <span class="text-xs text-stone-400">· {{ $order->created_at->translatedFormat('d M Y, H:i') }}</span>
                            </div>
                            <x-status-badge :status="$order->order_status" :label="$order->statusLabel()" />
                        </div>

                        <div class="divide-y divide-line px-5">
                            @foreach ($order->items as $item)
                                <div class="flex items-center gap-4 py-3.5">
                                    <img src="{{ $item->image() }}" alt="" class="h-16 w-16 rounded-xl object-cover ring-1 ring-line">
                                    <div class="min-w-0 flex-1">
                                        <p class="line-clamp-1 font-semibold">{{ $item->product_name_snapshot }}</p>
                                        <p class="mt-0.5 text-xs text-stone-500">{{ $item->quantity }} × {{ rupiah($item->price_snapshot) }}</p>
                                    </div>
                                    <p class="text-sm font-bold">{{ rupiah($item->lineTotal()) }}</p>
                                </div>
                            @endforeach
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-4 border-t border-line bg-canvas/50 px-5 py-3.5">
                            <div class="text-sm">
                                <span class="text-stone-500">Total Pesanan Toko:</span>
                                <b class="ml-1 text-base text-ink">{{ rupiah((float) $order->subtotal + (float) $order->shipping_cost) }}</b>
                                @if ($order->tracking_number)
                                    <span class="ml-3 inline-flex items-center gap-1 rounded-md bg-card px-2 py-0.5 font-mono text-xs ring-1 ring-line">
                                        <x-icon name="truck" class="h-3.5 w-3.5 text-primary" /> {{ $order->courier ? $order->courier.' · ' : '' }}{{ $order->tracking_number }}
                                    </span>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('payment.show', $order->transaction->invoiceSlug()) }}" class="btn btn-ghost btn-sm">
                                    <x-icon name="receipt" class="h-4 w-4" /> {{ $order->order_status === 'unpaid' ? 'Bayar' : 'Invoice' }}
                                </a>
                                <a href="{{ route('orders.show', $order) }}" class="btn btn-outline btn-sm">Detail</a>
                                @if ($order->order_status === 'unpaid')
                                    <form method="POST" action="{{ route('orders.cancel', $order) }}" onsubmit="return confirm('Batalkan pesanan ini? Seluruh transaksi pada invoice ini akan dibatalkan dan stok dikembalikan.')">
                                        @csrf
                                        <button class="btn btn-danger-outline btn-sm">Batalkan</button>
                                    </form>
                                @elseif ($order->order_status === 'shipped')
                                    <form method="POST" action="{{ route('orders.confirm', $order) }}" onsubmit="return confirm('Konfirmasi bahwa pesanan sudah diterima dengan baik? Dana akan diteruskan ke penjual.')">
                                        @csrf
                                        <button class="btn btn-primary btn-sm"><x-icon name="check" class="h-4 w-4" /> Pesanan Diterima</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="mt-6">{{ $orders->links() }}</div>
        @endif
    </div>
</x-layouts.app>
