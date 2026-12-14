@props(['title' => null])
<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head', ['title' => $title])
</head>
<body class="min-h-screen font-sans flex flex-col">
    @include('partials.toast')

    {{-- ================= NAVBAR (putih) ================= --}}
    <header class="sticky top-0 z-40 border-b border-line bg-card/95 backdrop-blur" x-data="{ mobile: false }">
        <div class="container-page flex h-16 items-center gap-4 lg:gap-8">
            <x-logo />

            <form action="{{ route('home') }}" method="GET" class="relative hidden flex-1 md:block">
                <x-icon name="search" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-400" />
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari produk atau toko…"
                       class="w-full rounded-full border-0 bg-canvas py-2.5 pl-11 pr-24 text-sm ring-1 ring-inset ring-line placeholder:text-stone-400 focus:bg-card focus:ring-2 focus:ring-primary">
                @if (request('category'))
                    <input type="hidden" name="category" value="{{ request('category') }}">
                @endif
                <button class="btn btn-primary btn-sm absolute right-1.5 top-1/2 -translate-y-1/2 rounded-full px-4">Cari</button>
            </form>

            <nav class="ml-auto flex items-center gap-1 sm:gap-2">
                @auth
                    @php $u = auth()->user(); $unreadChat = $u->isAdmin() ? 0 : $u->unreadChatCount(); @endphp
                    @unless ($u->isAdmin())
                        <a href="{{ route('cart') }}" class="relative rounded-xl p-2 transition hover:bg-canvas {{ request()->routeIs('cart', 'checkout') ? 'text-primary' : 'text-stone-600' }}" title="Keranjang">
                            <x-icon name="cart" class="h-5 w-5" />
                            <span x-data x-show="$store.cart.count > 0" x-cloak x-text="$store.cart.count > 99 ? '99+' : $store.cart.count"
                                  class="absolute -right-0.5 -top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-accent px-1 text-[10px] font-bold text-white ring-2 ring-white"></span>
                        </a>
                        <a href="{{ route('chat.index') }}" class="relative hidden rounded-xl p-2 transition hover:bg-canvas sm:block {{ request()->routeIs('chat.*') ? 'text-primary' : 'text-stone-600' }}" title="Chat">
                            <x-icon name="chat" class="h-5 w-5" />
                            @if ($unreadChat > 0)
                                <span class="absolute -right-0.5 -top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-accent px-1 text-[10px] font-bold text-white ring-2 ring-white">{{ $unreadChat > 9 ? '9+' : $unreadChat }}</span>
                            @endif
                        </a>
                        <a href="{{ route('wishlist.index') }}" class="hidden rounded-xl p-2 transition hover:bg-canvas md:block {{ request()->routeIs('wishlist.*') ? 'text-primary' : 'text-stone-600' }}" title="Wishlist">
                            <x-icon name="heart" class="h-5 w-5" />
                        </a>
                        <a href="{{ route('orders.index') }}" class="hidden rounded-xl p-2 transition hover:bg-canvas sm:block {{ request()->routeIs('orders.*', 'payment.*') ? 'text-primary' : 'text-stone-600' }}" title="Pesanan Saya">
                            <x-icon name="receipt" class="h-5 w-5" />
                        </a>
                    @endunless
                    <x-notification-bell />

                    <span class="mx-1 hidden h-6 w-px bg-line sm:block"></span>

                    @if ($u->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="btn btn-sm bg-ink text-white hover:bg-black">Panel Admin</a>
                    @elseif ($u->isSeller())
                        <a href="{{ route('seller.dashboard') }}" class="btn btn-outline btn-sm hidden sm:inline-flex"><x-icon name="store" class="h-4 w-4" /> Toko Saya</a>
                    @else
                        <a href="{{ route('become-seller') }}" class="btn btn-ghost btn-sm hidden text-accent lg:inline-flex"><x-icon name="store" class="h-4 w-4" /> Buka Toko</a>
                    @endif

                    <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                        <button @click="open = !open" class="flex items-center gap-2 rounded-full p-1 pr-2 transition hover:bg-canvas">
                            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-primary-soft text-sm font-bold uppercase text-primary">{{ substr($u->displayName(), 0, 1) }}</span>
                            <span class="hidden max-w-28 truncate text-sm font-semibold lg:block">{{ $u->displayName() }}</span>
                            <x-icon name="chevron-down" class="h-4 w-4 text-stone-400" />
                        </button>
                        <div x-show="open" x-cloak x-transition.origin.top.right
                             class="absolute right-0 mt-2 w-56 overflow-hidden rounded-2xl bg-card p-1.5 shadow-lift ring-1 ring-line">
                            <div class="px-3 py-2">
                                <p class="truncate text-sm font-bold">{{ $u->displayName() }}</p>
                                <p class="truncate text-xs text-stone-500">{{ '@'.$u->username }}</p>
                            </div>
                            <div class="my-1 h-px bg-line"></div>
                            @unless ($u->isAdmin())
                                <a href="{{ route('profile') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm hover:bg-canvas"><x-icon name="user" class="h-4 w-4" /> Profil & Alamat</a>
                                <a href="{{ route('orders.index') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm hover:bg-canvas"><x-icon name="receipt" class="h-4 w-4" /> Pesanan Saya</a>
                                <a href="{{ route('wishlist.index') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm hover:bg-canvas"><x-icon name="heart" class="h-4 w-4" /> Wishlist</a>
                                <a href="{{ route('chat.index') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm hover:bg-canvas"><x-icon name="chat" class="h-4 w-4" /> Chat</a>
                                @if ($u->isSeller())
                                    <a href="{{ route('seller.dashboard') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm hover:bg-canvas"><x-icon name="store" class="h-4 w-4" /> Dashboard Toko</a>
                                @else
                                    <a href="{{ route('become-seller') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-accent hover:bg-canvas"><x-icon name="store" class="h-4 w-4" /> Buka Toko Gratis</a>
                                @endif
                            @endunless
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-rose-600 hover:bg-rose-50"><x-icon name="logout" class="h-4 w-4" /> Keluar</button>
                            </form>
                        </div>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="btn btn-ghost btn-sm">Masuk</a>
                    <a href="{{ route('register') }}" class="btn btn-primary btn-sm">Daftar</a>
                @endauth
            </nav>
        </div>
        {{-- Pencarian mobile --}}
        <form action="{{ route('home') }}" method="GET" class="container-page pb-3 md:hidden">
            <div class="relative">
                <x-icon name="search" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-400" />
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari produk atau toko…"
                       class="w-full rounded-full border-0 bg-canvas py-2.5 pl-11 pr-4 text-sm ring-1 ring-inset ring-line focus:ring-2 focus:ring-primary">
            </div>
        </form>
    </header>

    <main class="flex-1">
        {{ $slot }}
    </main>

    {{-- ================= FOOTER ================= --}}
    <footer class="mt-16 border-t border-line bg-card">
        <div class="container-page grid gap-8 py-10 sm:grid-cols-2 lg:grid-cols-4">
            <div class="lg:col-span-2">
                <x-logo />
                <p class="mt-3 max-w-md text-sm leading-relaxed text-stone-500">Marketplace multi-penjual: belanja dari banyak toko dalam satu kali checkout, ongkir dihitung otomatis berdasarkan jarak & berat.</p>
            </div>
            <div>
                <h4 class="text-sm font-bold">Belanja</h4>
                <ul class="mt-3 space-y-2 text-sm text-stone-500">
                    <li><a href="{{ route('home') }}" class="hover:text-primary">Semua Produk</a></li>
                    <li><a href="{{ route('cart') }}" class="hover:text-primary">Keranjang</a></li>
                    <li><a href="{{ route('orders.index') }}" class="hover:text-primary">Lacak Pesanan</a></li>
                </ul>
            </div>
            <div>
                <h4 class="text-sm font-bold">Jualan</h4>
                <ul class="mt-3 space-y-2 text-sm text-stone-500">
                    <li><a href="{{ route('become-seller') }}" class="hover:text-primary">Buka Toko</a></li>
                    <li><a href="{{ route('seller.dashboard') }}" class="hover:text-primary">Dashboard Penjual</a></li>
                </ul>
            </div>
        </div>
        <div class="border-t border-line py-4 text-center text-xs text-stone-400">© {{ date('Y') }} {{ config('app.name') }} · Dibuat dengan Laravel</div>
    </footer>

    @stack('scripts')
</body>
</html>
