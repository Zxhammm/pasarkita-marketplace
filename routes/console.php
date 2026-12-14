<?php

use Illuminate\Support\Facades\Schedule;

// Stock rollback otomatis untuk transaksi yang melewati batas bayar (tiap 5 menit)
Schedule::command('transactions:expire')->everyFiveMinutes()->withoutOverlapping();

// Penyelesaian pesanan otomatis setelah X hari sejak dikirim
Schedule::command('orders:auto-complete')->daily();
