{{-- Toast notifikasi global (flash session + Alpine store) --}}
<div x-data x-init="
        @if (session('success')) $store.toast.push(@js(session('success')), 'success'); @endif
        @if (session('error')) $store.toast.push(@js(session('error')), 'error', 6000); @endif
        @if (session('otp_debug')) $store.toast.push(@js('Kode OTP (mode simulasi): '.session('otp_debug')), 'otp', 0); @endif
        @if ($errors->any() && ! $errors->hasBag('address')) $store.toast.push(@js($errors->first()), 'error', 6000); @endif
    "
    class="pointer-events-none fixed inset-x-0 top-20 z-[9999] flex flex-col items-center gap-2 px-4 sm:items-end sm:pr-6">
    <template x-for="t in $store.toast.items" :key="t.id">
        <div class="animate-toast pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-2xl bg-card p-4 shadow-lift ring-1 ring-line"
             :class="{ 'ring-primary/30': t.type === 'success', 'ring-rose-300': t.type === 'error', 'ring-accent/40 bg-accent-soft': t.type === 'otp' }">
            <div class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-full"
                 :class="{ 'bg-primary text-white': t.type === 'success', 'bg-rose-600 text-white': t.type === 'error', 'bg-accent text-white': t.type === 'otp' }">
                <svg x-show="t.type === 'success'" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                <svg x-show="t.type === 'error'" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008"/></svg>
                <svg x-show="t.type === 'otp'" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z"/></svg>
            </div>
            <p class="flex-1 text-sm font-medium leading-relaxed text-ink" :class="{ 'font-bold tracking-wide': t.type === 'otp' }" x-text="t.message"></p>
            <button type="button" @click="$store.toast.remove(t.id)" class="text-stone-400 hover:text-ink">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
            </button>
        </div>
    </template>
</div>
