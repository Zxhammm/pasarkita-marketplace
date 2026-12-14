@props(['status', 'label' => null])
<span {{ $attributes->merge(['class' => 'badge '.status_badge($status)]) }}>
    <span class="h-1.5 w-1.5 rounded-full bg-current opacity-70"></span>
    {{ $label ?? ucfirst($status) }}
</span>
