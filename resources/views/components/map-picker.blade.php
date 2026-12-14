@props([
    'lat' => null,
    'lng' => null,
    'latName' => 'latitude',
    'lngName' => 'longitude',
    'height' => 'h-72',
    'readonly' => false,
])
{{-- Pemilih titik koordinat berbasis Leaflet.js + OpenStreetMap + fallback geolokasi IP --}}
<div x-data="mapPicker({ lat: @js($lat), lng: @js($lng), readonly: @js($readonly) })" {{ $attributes->merge(['class' => 'space-y-2.5']) }}>
    @unless ($readonly)
        <div class="relative">
            <div class="flex flex-wrap gap-2">
                <div class="relative min-w-44 flex-1">
                    <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-400" />
                    <input type="text" x-model="query" @input="onQueryInput()" @keydown.enter.prevent="search()" class="input pl-9" placeholder="Cari jalan, kecamatan, atau kota…">
                </div>
                <button type="button" @click="search()" class="btn btn-outline btn-sm px-3.5" :disabled="searching">
                    <span x-text="searching ? 'Mencari…' : 'Cari'"></span>
                </button>
                <button type="button" @click="locateMe()" class="btn btn-sm bg-primary-soft text-primary ring-1 ring-inset ring-primary/25 hover:bg-primary hover:text-white" :disabled="locating" title="Deteksi lokasi saya otomatis">
                    <x-icon name="map-pin" class="h-4 w-4" />
                    <span x-text="locating ? 'Mendeteksi…' : 'Lokasi Saya'"></span>
                </button>
            </div>
            <div x-show="results.length" x-cloak @click.outside="results = []"
                 class="absolute z-[500] mt-1 max-h-60 w-full overflow-auto rounded-xl bg-card p-1 shadow-lift ring-1 ring-line">
                <template x-for="r in results" :key="r.place_id">
                    <button type="button" @click="pick(r)" class="block w-full rounded-lg px-3 py-2 text-left text-sm hover:bg-canvas" x-text="r.display_name"></button>
                </template>
            </div>
        </div>

        {{-- Pintasan kota cepat --}}
        <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
            <span class="text-stone-400">Kota cepat:</span>
            @foreach ([
                ['Jakarta', -6.175392, 106.827153],
                ['Bandung', -6.917464, 107.619123],
                ['Depok', -6.402484, 106.794241],
                ['Surabaya', -7.257472, 112.752090],
                ['Yogyakarta', -7.795580, 110.369490],
                ['Semarang', -6.966667, 110.416664],
                ['Banjarmasin', -3.318607, 114.594378],
                ['Medan', 3.595196, 98.672226],
            ] as [$city, $clat, $clng])
                <button type="button" @click="jumpTo({{ $clat }}, {{ $clng }}, @js($city))"
                        class="rounded-full bg-canvas px-2.5 py-0.5 font-medium text-stone-600 ring-1 ring-line transition hover:bg-primary-soft hover:text-primary hover:ring-primary/30">
                    {{ $city }}
                </button>
            @endforeach
        </div>
    @endunless

    <div x-ref="map" class="{{ $height }} w-full overflow-hidden rounded-2xl ring-1 ring-line"></div>

    <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-stone-500">
        <span x-show="lat" x-cloak class="font-mono text-ink">📍 <span x-text="lat"></span>, <span x-text="lng"></span></span>
        <span x-show="!lat" class="font-medium text-amber-700">Klik pada peta atau tekan "Lokasi Saya" untuk menentukan titik lokasi.</span>
        @unless ($readonly)
            <span>Geser pin untuk menyesuaikan posisi.</span>
        @endunless
    </div>

    @unless ($readonly)
        <div x-show="detectedAddress" x-cloak class="flex items-start justify-between gap-3 rounded-xl bg-canvas px-3.5 py-2.5 text-xs ring-1 ring-line">
            <p class="flex-1 leading-relaxed text-stone-600"><b class="text-ink">Alamat pin:</b> <span x-text="detectedAddress"></span></p>
            <button type="button" @click="applyDetectedAddress()" class="shrink-0 font-bold text-primary hover:underline">Isi ke alamat</button>
        </div>
    @endunless

    <input type="hidden" name="{{ $latName }}" :value="lat">
    <input type="hidden" name="{{ $lngName }}" :value="lng">
</div>
