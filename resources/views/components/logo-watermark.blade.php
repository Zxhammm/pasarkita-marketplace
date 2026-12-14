@props(['class' => 'h-80 w-80 text-white/10'])
{{-- Siluet / bayangan watermark logo PasarKita (kios, keranjang, dan daun) --}}
<svg {{ $attributes->merge(['class' => 'pointer-events-none select-none '.$class]) }}
     viewBox="0 0 200 200" fill="none" stroke="currentColor" stroke-width="6.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    {{-- Atap tenda kios --}}
    <path d="M44 44h112l16 32H28l16-32Z" />
    <path d="M28 76c0 10 8 16 18 16s18-6 18-16c0 10 8 16 18 16s18-6 18-16c0 10 8 16 18 16s18-6 18-16c0 10 8 16 18 16s18-6 18-16" />
    <line x1="72" y1="44" x2="64" y2="76" />
    <line x1="100" y1="44" x2="100" y2="76" />
    <line x1="128" y1="44" x2="136" y2="76" />
    <line x1="34" y1="64" x2="166" y2="64" stroke-width="4" opacity="0.55" />

    {{-- Tiang kios --}}
    <line x1="48" y1="92" x2="48" y2="118" />
    <line x1="152" y1="92" x2="152" y2="118" />

    {{-- Bibir & pegangan keranjang --}}
    <path d="M72 118c0-17 12.5-29 28-29s28 12 28 29" />
    <rect x="30" y="118" width="140" height="16" rx="8" />

    {{-- Badan keranjang --}}
    <path d="M40 134l10 38c2 7 8 12 16 12h68c8 0 14-5 16-12l10-38" />

    {{-- Ikon daun di tengah keranjang --}}
    <path d="M78 184c3-24 18-41 44-43-3 24-16 39-40 40" />
    <path d="M84 176c8-10 18-18 30-24" stroke-width="4.5" />
</svg>
