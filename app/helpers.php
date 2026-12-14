<?php

if (! function_exists('rupiah')) {
    function rupiah(float|int|string|null $value): string
    {
        return 'Rp '.number_format((float) $value, 0, ',', '.');
    }
}

if (! function_exists('status_badge')) {
    /** Kelas Tailwind untuk badge status pesanan / pembayaran / toko. */
    function status_badge(string $status): string
    {
        return match ($status) {
            'paid', 'completed', 'approved', 'active' => 'bg-primary/10 text-primary ring-primary/20',
            'processed' => 'bg-sky-50 text-sky-700 ring-sky-600/20',
            'shipped' => 'bg-indigo-50 text-indigo-700 ring-indigo-600/20',
            'pending', 'unpaid' => 'bg-amber-50 text-amber-700 ring-amber-600/20',
            'expired', 'failed', 'cancelled', 'rejected', 'suspended', 'inactive' => 'bg-rose-50 text-rose-700 ring-rose-600/20',
            default => 'bg-stone-100 text-stone-700 ring-stone-500/20',
        };
    }
}
