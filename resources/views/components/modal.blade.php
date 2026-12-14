@props(['name', 'title' => null, 'maxWidth' => 'max-w-lg', 'show' => false])
<div x-data="{ open: @js($show) }"
     x-on:open-modal.window="if ($event.detail === @js($name)) open = true"
     x-on:close-modal.window="if ($event.detail === @js($name)) open = false"
     x-on:keydown.escape.window="open = false">
    <template x-teleport="body">
        <div x-show="open" x-cloak class="fixed inset-0 z-[1000] flex items-end justify-center p-0 sm:items-center sm:p-4">
            <div x-show="open" x-transition.opacity class="absolute inset-0 bg-ink/50 backdrop-blur-[2px]" @click="open = false"></div>
            <div x-show="open" x-transition
                 class="relative max-h-[92vh] w-full {{ $maxWidth }} overflow-y-auto rounded-t-3xl bg-card shadow-lift sm:rounded-3xl">
                @if ($title)
                    <div class="sticky top-0 z-10 flex items-center justify-between border-b border-line bg-card px-6 py-4">
                        <h3 class="text-lg font-bold">{{ $title }}</h3>
                        <button type="button" @click="open = false" class="rounded-lg p-1.5 text-stone-400 hover:bg-canvas hover:text-ink"><x-icon name="x" class="h-5 w-5" /></button>
                    </div>
                @endif
                <div class="p-6">{{ $slot }}</div>
            </div>
        </div>
    </template>
</div>
