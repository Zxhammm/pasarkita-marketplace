@props(['dark' => false, 'href' => null])
<a href="{{ $href ?? route('home') }}" class="flex items-center gap-2.5 shrink-0">
    <span class="flex h-9 w-9 items-center justify-center rounded-xl {{ $dark ? 'bg-white text-ink' : 'bg-primary text-white' }} shadow-sm">
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 9h14l-1.2 10.2a1 1 0 0 1-1 .8H7.2a1 1 0 0 1-1-.8L5 9Z"/><path d="M9 9V7a3 3 0 0 1 6 0v2"/></svg>
    </span>
    <span class="text-lg font-extrabold tracking-tight {{ $dark ? 'text-white' : 'text-ink' }}">Pasar<span class="{{ $dark ? 'text-[#C9A27E]' : 'text-primary' }}">Kita</span></span>
</a>
