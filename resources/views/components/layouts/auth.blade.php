@props(['title' => null, 'heading' => null, 'subheading' => null])
<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head', ['title' => $title])
</head>
<body class="min-h-screen font-sans">
    @include('partials.toast')
    <div class="grid min-h-screen lg:grid-cols-12">
        {{-- Panel kiri: branding editorial dengan kartu produk melayang --}}
        <div class="relative hidden overflow-hidden bg-gradient-to-br from-[#1A3929] via-[#2E5A44] to-[#214433] lg:col-span-5 lg:block xl:col-span-6">
            <div class="pointer-events-none absolute inset-0 opacity-[.09]" style="background-image: radial-gradient(#fff 1.2px, transparent 1.2px); background-size: 24px 24px;"></div>
            <div class="animate-orb pointer-events-none absolute -top-24 -right-24 h-80 w-80 rounded-full bg-[#4B8A6B]/30 blur-3xl"></div>
            <div class="animate-orb pointer-events-none absolute -bottom-28 -left-24 h-96 w-96 rounded-full bg-accent/45 blur-3xl" style="animation-delay: -5s;"></div>

            {{-- Bayangan / Watermark Logo PasarKita di latar belakang --}}
            <x-logo-watermark class="animate-float-slow absolute -right-14 -bottom-12 h-[440px] w-[440px] -rotate-12 text-white/[0.08] drop-shadow-2xl xl:h-[500px] xl:w-[500px]" />
            <x-logo-watermark class="absolute right-10 top-16 h-40 w-40 rotate-12 text-white/[0.045]" />

            <div class="relative flex h-full flex-col justify-between p-10 xl:p-14 text-white">
                <div class="flex items-center justify-between gap-4">
                    <x-logo :dark="true" />
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold text-white/90 ring-1 ring-white/20 backdrop-blur-md">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-300 animate-pulse"></span> Marketplace Multi-Penjual
                    </span>
                </div>

                <div class="my-auto py-8">
                    <div class="mb-9 grid max-w-md grid-cols-3 gap-3.5">
                        @foreach ([
                            ['earphone-tws', 'animate-float-slow', '-rotate-2'],
                            ['kemeja-batik', 'animate-float-reverse translate-y-4', 'rotate-1'],
                            ['kopi-arabika', 'animate-float-slow', 'rotate-2'],
                            ['smartwatch', 'animate-float-reverse', 'rotate-1'],
                            ['tote-bag', 'animate-float-slow translate-y-4', '-rotate-1'],
                            ['serum-wajah', 'animate-float-reverse', '-rotate-2'],
                        ] as $i => [$img, $floatClass, $tilt])
                            <div class="group overflow-hidden rounded-2xl bg-white/95 p-1.5 shadow-2xl ring-1 ring-white/40 transition-all duration-300 hover:scale-105 hover:rotate-0 {{ $floatClass }} {{ $tilt }}" style="animation-delay: {{ $i * 350 }}ms;">
                                <img src="{{ asset('images/products/'.$img.'.jpg') }}" alt="" class="aspect-square w-full rounded-xl object-cover transition duration-500 group-hover:scale-110">
                            </div>
                        @endforeach
                    </div>

                    <h2 class="max-w-md text-3xl font-extrabold leading-tight tracking-tight xl:text-4xl">
                        Satu keranjang, <span class="text-[#F3DFC6]">banyak toko</span> pilihan.
                    </h2>
                    <p class="mt-3 max-w-md text-sm leading-relaxed text-white/75">
                        Belanja dari berbagai penjual dalam sekali bayar. Ongkir dihitung otomatis berbasis jarak, pesanan dipisah per toko, dan dana aman dengan escrow.
                    </p>

                    <div class="mt-6 flex flex-wrap gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-xl bg-white/10 px-3 py-1.5 text-xs font-semibold text-white/90 ring-1 ring-white/15 backdrop-blur-sm">
                            <x-icon name="shield" class="h-3.5 w-3.5 text-emerald-300" /> Escrow Aman
                        </span>
                        <span class="inline-flex items-center gap-1.5 rounded-xl bg-white/10 px-3 py-1.5 text-xs font-semibold text-white/90 ring-1 ring-white/15 backdrop-blur-sm">
                            <x-icon name="truck" class="h-3.5 w-3.5 text-[#F3DFC6]" /> Ongkir Presisi
                        </span>
                        <span class="inline-flex items-center gap-1.5 rounded-xl bg-white/10 px-3 py-1.5 text-xs font-semibold text-white/90 ring-1 ring-white/15 backdrop-blur-sm">
                            <x-icon name="ticket" class="h-3.5 w-3.5 text-[#F3DFC6]" /> Voucher &amp; Promo
                        </span>
                    </div>
                </div>

                <p class="text-xs text-white/50">© {{ date('Y') }} {{ config('app.name') }} · Belanja hangat, transaksi aman.</p>
            </div>
        </div>

        {{-- Panel kanan: form berdimensi dengan latar ambient halus --}}
        <div class="relative flex items-center justify-center overflow-hidden bg-canvas px-4 py-10 sm:px-8 lg:col-span-7 xl:col-span-6">
            {{-- Ambient background texture & warm orbs agar tidak flat --}}
            <div class="pointer-events-none absolute inset-0 opacity-[.35]" style="background-image: radial-gradient(#D9D0C1 1px, transparent 1px); background-size: 24px 24px;"></div>
            <div class="animate-orb pointer-events-none absolute -top-24 -right-24 h-72 w-72 rounded-full bg-primary/10 blur-3xl"></div>
            <div class="animate-orb pointer-events-none absolute -bottom-24 -left-24 h-72 w-72 rounded-full bg-accent/15 blur-3xl" style="animation-delay: -5.5s;"></div>
            <x-logo-watermark class="absolute -right-14 -bottom-14 h-80 w-80 rotate-12 text-primary/[0.05]" />

            <div class="relative w-full max-w-md">
                {{-- Header mini khusus layar < lg agar tetap berkarakter saat split-screen --}}
                <div class="animate-rise mb-6 flex items-center justify-between gap-3 lg:hidden">
                    <x-logo />
                    <div class="flex items-center gap-2">
                        <div class="flex -space-x-2">
                            @foreach (['earphone-tws', 'kemeja-batik', 'kopi-arabika'] as $thumb)
                                <img src="{{ asset('images/products/'.$thumb.'.jpg') }}" alt="" class="h-8 w-8 rounded-full object-cover ring-2 ring-white shadow-sm">
                            @endforeach
                        </div>
                        <span class="hidden text-[11px] font-bold text-accent sm:inline">Multi-Toko</span>
                    </div>
                </div>

                <div class="auth-card animate-rise stagger-1">
                    {{-- Aksen pita gradien di puncak kartu --}}
                    <div class="h-1.5 w-full bg-gradient-to-r from-primary via-[#3E7B5D] to-accent"></div>

                    <div class="p-7 sm:p-9">
                        @if ($heading)
                            <div class="animate-rise stagger-2">
                                <h1 class="text-2xl font-extrabold tracking-tight text-ink">
                                    @if (str_contains($heading, '👋'))
                                        {{ trim(str_replace('👋', '', $heading)) }} <span class="animate-wave">👋</span>
                                    @else
                                        {{ $heading }}
                                    @endif
                                </h1>
                                @if ($subheading)
                                    <p class="mt-1.5 text-sm leading-relaxed text-stone-500">{{ $subheading }}</p>
                                @endif
                            </div>
                        @endif

                        <div class="animate-rise stagger-3 mt-6">{{ $slot }}</div>
                    </div>
                </div>

                @isset($footer)
                    <div class="animate-rise stagger-4 mt-6 text-center text-sm text-stone-600">{{ $footer }}</div>
                @endisset
            </div>
        </div>
    </div>
</body>
</html>
