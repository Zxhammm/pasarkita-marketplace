@php
    $user = auth()->user();
    $unread = $user ? $user->unreadNotifications()->count() : 0;
    $notifs = $user ? $user->notifications()->latest()->take(8)->get() : collect();
@endphp
<div class="relative" x-data="{ open: false }" @click.outside="open = false">
    <button type="button" @click="open = !open"
            class="relative rounded-xl p-2 text-stone-600 transition hover:bg-canvas hover:text-primary" title="Notifikasi">
        <x-icon name="bell" class="h-5 w-5" />
        @if ($unread > 0)
            <span class="absolute -right-0.5 -top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-accent px-1 text-[10px] font-bold text-white ring-2 ring-white">
                {{ $unread > 9 ? '9+' : $unread }}
            </span>
        @endif
    </button>

    <div x-show="open" x-cloak x-transition.origin.top.right
         class="absolute right-0 z-50 mt-2 w-80 overflow-hidden rounded-2xl bg-card shadow-lift ring-1 ring-line sm:w-96">
        <div class="flex items-center justify-between border-b border-line px-4 py-3">
            <h3 class="text-sm font-bold">Notifikasi</h3>
            @if ($unread > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button class="text-xs font-semibold text-primary hover:underline">Tandai semua dibaca</button>
                </form>
            @endif
        </div>
        <div class="scroll-thin max-h-80 divide-y divide-line overflow-y-auto">
            @forelse ($notifs as $n)
                <a href="{{ route('notifications.read', $n->id) }}"
                   class="flex items-start gap-3 px-4 py-3 text-left transition hover:bg-canvas {{ $n->read_at ? 'opacity-70' : 'bg-primary-soft/35' }}">
                    <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-xl {{ $n->read_at ? 'bg-canvas text-stone-500' : 'bg-primary text-white' }}">
                        <x-icon :name="$n->data['icon'] ?? 'bell'" class="h-4 w-4" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-2">
                            <p class="truncate text-xs font-bold text-ink">{{ $n->data['title'] ?? 'Notifikasi' }}</p>
                            @unless ($n->read_at)<span class="h-2 w-2 shrink-0 rounded-full bg-accent"></span>@endunless
                        </div>
                        <p class="mt-0.5 line-clamp-2 text-xs leading-relaxed text-stone-600">{{ $n->data['body'] ?? '' }}</p>
                        <p class="mt-1 text-[10px] text-stone-400">{{ $n->created_at->diffForHumans() }}</p>
                    </div>
                </a>
            @empty
                <div class="px-4 py-8 text-center text-xs text-stone-500">Belum ada notifikasi.</div>
            @endforelse
        </div>
    </div>
</div>
