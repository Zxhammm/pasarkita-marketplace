@props(['icon' => 'bag', 'title', 'description' => null])
<div {{ $attributes->merge(['class' => 'card flex flex-col items-center px-6 py-14 text-center']) }}>
    <div class="mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-canvas text-primary">
        <x-icon :name="$icon" class="h-8 w-8" />
    </div>
    <h3 class="text-base font-bold text-ink">{{ $title }}</h3>
    @if ($description)
        <p class="mt-1 max-w-sm text-sm text-stone-500">{{ $description }}</p>
    @endif
    @if (trim($slot))
        <div class="mt-6">{{ $slot }}</div>
    @endif
</div>
