@props(['title' => null, 'heading' => null, 'subheading' => null])
@php
    $pendingStores = \App\Models\Store::where('status', 'pending')->count();
    $pendingWd = \App\Models\Withdrawal::where('status', 'pending')->count();
    $groups = [
        'Monitoring' => [
            ['admin.dashboard', 'admin.dashboard', 'Dashboard', 'squares', null],
            ['admin.transactions.index', 'admin.transactions.*', 'Semua Transaksi', 'receipt', null],
        ],
        'Moderasi' => [
            ['admin.sellers.index', 'admin.sellers.*', 'Verifikasi Penjual', 'shield', $pendingStores],
            ['admin.users.index', 'admin.users.*', 'Pengguna', 'users', null],
            ['admin.products.index', 'admin.products.*', 'Produk', 'cube', null],
        ],
        'Master Data' => [
            ['admin.categories.index', 'admin.categories.*', 'Kategori', 'tag', null],
            ['admin.vouchers.index', 'admin.vouchers.*', 'Voucher', 'ticket', null],
        ],
        'Keuangan' => [
            ['admin.withdrawals.index', 'admin.withdrawals.*', 'Pencairan Dana', 'banknotes', $pendingWd],
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head', ['title' => $title])
</head>
<body class="min-h-screen font-sans" x-data="{ sidebar: false }">
    @include('partials.toast')

    {{-- Sidebar Super Admin (#1C1917) — tegas berbeda dari halaman pembeli/penjual --}}
    <aside class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col bg-ink text-stone-300 transition-transform lg:translate-x-0"
           :class="sidebar && 'translate-x-0'">
        <div class="flex h-16 items-center gap-2 px-5">
            <x-logo :dark="true" :href="route('admin.dashboard')" />
        </div>
        <div class="mx-4 mb-3 rounded-xl border border-white/10 bg-white/5 px-3 py-2 text-[11px] font-semibold uppercase tracking-wider text-[#C9A27E]">
            Super Admin Panel
        </div>
        <nav class="scroll-thin flex-1 space-y-5 overflow-y-auto px-3 pb-6">
            @foreach ($groups as $group => $items)
                <div>
                    <p class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-stone-500">{{ $group }}</p>
                    <div class="space-y-1">
                        @foreach ($items as [$route, $pattern, $label, $icon, $badge])
                            @php $active = request()->routeIs($pattern); @endphp
                            <a href="{{ route($route) }}" class="nav-link {{ $active ? 'bg-primary text-white' : 'text-stone-400 hover:bg-white/5 hover:text-white' }}">
                                <x-icon :name="$icon" class="h-5 w-5" />
                                <span class="flex-1">{{ $label }}</span>
                                @if ($badge)
                                    <span class="rounded-full bg-accent px-2 py-0.5 text-[11px] font-bold text-white">{{ $badge }}</span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </nav>
        <div class="border-t border-white/10 p-3">
            <div class="flex items-center gap-3 rounded-xl px-3 py-2">
                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-white/10 text-sm font-bold text-white">A</span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold text-white">{{ auth()->user()->displayName() }}</p>
                    <p class="truncate text-xs text-stone-500">{{ auth()->user()->email }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">@csrf
                    <button class="rounded-lg p-2 text-stone-400 hover:bg-white/10 hover:text-white" title="Keluar"><x-icon name="logout" class="h-4 w-4" /></button>
                </form>
            </div>
        </div>
    </aside>
    <div x-show="sidebar" x-cloak @click="sidebar = false" class="fixed inset-0 z-40 bg-ink/50 lg:hidden"></div>

    <div class="lg:pl-64">
        <header class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-line bg-card/95 px-4 backdrop-blur sm:px-8">
            <button @click="sidebar = true" class="rounded-lg p-2 text-stone-600 hover:bg-canvas lg:hidden"><x-icon name="menu" class="h-6 w-6" /></button>
            <p class="text-sm text-stone-500">{{ now()->translatedFormat('l, d F Y') }}</p>
            <div class="ml-auto flex items-center gap-2">
                <x-notification-bell />
                <a href="{{ route('home') }}" target="_blank" class="btn btn-ghost btn-sm"><x-icon name="eye" class="h-4 w-4" /> Lihat Marketplace</a>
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
