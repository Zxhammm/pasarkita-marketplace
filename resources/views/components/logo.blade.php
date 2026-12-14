@props(['dark' => false, 'href' => null])
<a href="{{ $href ?? route('home') }}" class="group flex items-center gap-2.5 shrink-0">
    <span class="flex h-10 w-10 items-center justify-center overflow-hidden rounded-xl bg-[#FAF8F2] p-0.5 shadow-sm ring-1 {{ $dark ? 'ring-white/30' : 'ring-line' }} transition-transform duration-200 group-hover:scale-105">
        <img src="{{ asset('images/logo-icon.png') }}" alt="Logo PasarKita" class="h-full w-full rounded-lg object-cover">
    </span>
    <span class="text-lg font-extrabold tracking-tight {{ $dark ? 'text-white' : 'text-ink' }}">Pasar<span class="{{ $dark ? 'text-[#C9A27E]' : 'text-primary' }}">Kita</span></span>
</a>
