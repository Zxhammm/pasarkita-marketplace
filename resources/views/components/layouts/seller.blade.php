@props(['title' => null, 'heading' => null, 'subheading' => null])
@php
    $store = auth()->user()->store;
    $toShip = \App\Models\Order::where('store_id', $store->id)->where('order_status', 'processed')->count();
    $unreadChat = auth()->user()->unreadChatCount();
    $menu = [
        ['seller.dashboard', 'seller.dashboard', 'Ringkasan Toko', 'squares', null],
        ['seller.products.index', 'seller.products.*', 'Kelola Produk', 'cube', null],
        ['seller.orders.index', 'seller.orders.*', 'Pesanan Masuk', 'truck', $toShip],
        ['seller.reports', 'seller.reports*', 'Laporan Penjualan', 'chart', null],
        ['seller.balance', 'seller.balance*', 'Saldo & Penarikan', 'wallet', null],
        ['chat.index', 'chat.*', 'Chat Pembeli', 'chat', $unreadChat],
        ['seller.settings', 'seller.settings*', 'Pengaturan Toko', 'cog', null],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head', ['title' => $title])
</head>
<body class="min-h-screen font-sans" x-data="{ sidebar: false }">
    @include('partials.toast')

    {{-- Sidebar Penjual (putih) --}}
    <aside class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col border-r border-line bg-card transition-transform lg:translate-x-0"
           :class="sidebar && 'translate-x-0'">
        <div class="flex h-16 items-center px-5"><x-logo :href="route('seller.dashboard')" /></div>
        <div class="mx-4 mb-4 flex items-center gap-3 rounded-2xl bg-canvas p-3">
            @if ($store->logo())
                <img src="{{ $store->logo() }}" alt="" class="h-10 w-10 shrink-0 rounded-xl object-cover ring-1 ring-line">
            @else
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary text-sm font-bold text-white">{{ $store->initials() }}</span>
            @endif
            <div class="min-w-0">
                <p class="truncate text-sm font-bold">{{ $store->store_name }}</p>
                <p class="truncate text-xs text-stone-500">{{ $store->city() }}</p>
            </div>
        </div>
        <p class="px-6 pb-2 text-[11px] font-semibold uppercase tracking-wider text-stone-400">Menu Penjual</p>
        <nav class="flex-1 space-y-1 px-3">
            @foreach ($menu as [$route, $pattern, $label, $icon, $badge])
                @php $active = request()->routeIs($pattern); @endphp
                <a href="{{ route($route) }}" class="nav-link {{ $active ? 'bg-primary text-white shadow-sm shadow-primary/30' : 'text-stone-600 hover:bg-canvas hover:text-ink' }}">
                    <x-icon :name="$icon" class="h-5 w-5" />
                    <span class="flex-1">{{ $label }}</span>
                    @if ($badge)
                        <span class="rounded-full px-2 py-0.5 text-[11px] font-bold {{ $active ? 'bg-white text-primary' : 'bg-accent text-white' }}">{{ $badge }}</span>
                    @endif
                </a>
            @endforeach
        </nav>
        <div class="space-y-1 border-t border-line p-3">
            <a href="{{ route('stores.show', $store) }}" class="nav-link text-stone-600 hover:bg-canvas"><x-icon name="eye" class="h-5 w-5" /> Lihat Toko</a>
            <a href="{{ route('home') }}" class="nav-link text-stone-600 hover:bg-canvas"><x-icon name="bag" class="h-5 w-5" /> Kembali Belanja</a>
        </div>
    </aside>
    <div x-show="sidebar" x-cloak @click="sidebar = false" class="fixed inset-0 z-40 bg-ink/40 lg:hidden"></div>

    <div class="lg:pl-64">
        <header class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-line bg-card/95 px-4 backdrop-blur sm:px-8">
            <button @click="sidebar = true" class="rounded-lg p-2 text-stone-600 hover:bg-canvas lg:hidden"><x-icon name="menu" class="h-6 w-6" /></button>
            <span class="badge-accent-soft hidden sm:inline-flex"><x-icon name="store" class="h-3.5 w-3.5" /> Seller Center</span>
            <div class="ml-auto flex items-center gap-3">
                <x-notification-bell />
                <span class="hidden text-sm text-stone-500 sm:block">Halo, <b class="text-ink">{{ auth()->user()->displayName() }}</b></span>
                <form method="POST" action="{{ route('logout') }}">@csrf
                    <button class="btn btn-ghost btn-sm"><x-icon name="logout" class="h-4 w-4" /> Keluar</button>
                </form>
            </div>
        </header>
        <main class="px-4 py-8 sm:px-8">
            @if ($heading)
                <div class="mb-7 flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <h1 class="text-2xl font-extrabold tracking-tight">{{ $heading }}</h1>
                        @if ($subheading)<p class="mt-1 text-sm text-stone-500">{{ $subheading }}</p>@endif
                    </div>
                    @isset($actions)<div class="flex flex-wrap gap-2">{{ $actions }}</div>@endisset
                </div>
            @endif
            {{ $slot }}
        </main>
    </div>
    @stack('scripts')
</body>
</html>
