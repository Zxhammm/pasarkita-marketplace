<?php

return [
    // Tampilkan kode OTP lewat toast (simulasi OTP HP / development)
    'otp_debug_toast' => (bool) env('OTP_DEBUG_TOAST', true),
    // Driver OTP nomor HP: simulation | fonnte | wablas | twilio
    'otp_phone_driver' => env('OTP_PHONE_DRIVER', 'simulation'),
    'otp_max_attempts' => 5,
    // Mode simulasi Google OAuth jika GOOGLE_CLIENT_ID/SECRET belum diisi (otomatis mati di production)
    'google_sandbox' => (bool) env('GOOGLE_SANDBOX', true),
    // Mode simulasi pembayaran (otomatis mati di production)
    'payment_simulation' => (bool) env('PAYMENT_SIMULATION', true),
    'otp_expiry_minutes' => 5,
    'otp_resend_seconds' => 60,

    // Ongkir = Jarak Haversine (km) x Tarif Dasar x ceil(Total Berat / 1000) x pengali layanan
    'shipping_base_rate' => (int) env('SHIPPING_BASE_RATE', 500),
    'shipping_min_cost' => (int) env('SHIPPING_MIN_COST', 5000),
    'shipping_services' => [
        'hemat' => ['label' => 'Hemat', 'etd' => '3–5 hari', 'multiplier' => 0.85],
        'reguler' => ['label' => 'Reguler', 'etd' => '2–3 hari', 'multiplier' => 1.0],
        'express' => ['label' => 'Express', 'etd' => '1 hari', 'multiplier' => 1.45],
    ],

    'payment_expiry_hours' => (int) env('PAYMENT_EXPIRY_HOURS', 24),
    'order_auto_complete_days' => (int) env('ORDER_AUTO_COMPLETE_DAYS', 7),

    'min_withdrawal' => 10000,

    'payment_methods' => [
        'va_bca' => ['label' => 'BCA Virtual Account', 'group' => 'Virtual Account', 'type' => 'bank_transfer', 'bank' => 'bca'],
        'va_bni' => ['label' => 'BNI Virtual Account', 'group' => 'Virtual Account', 'type' => 'bank_transfer', 'bank' => 'bni'],
        'va_bri' => ['label' => 'BRI Virtual Account', 'group' => 'Virtual Account', 'type' => 'bank_transfer', 'bank' => 'bri'],
        'qris' => ['label' => 'QRIS', 'group' => 'E-Wallet / QRIS', 'type' => 'qris', 'bank' => null],
        'ewallet_gopay' => ['label' => 'GoPay', 'group' => 'E-Wallet / QRIS', 'type' => 'gopay', 'bank' => null],
    ],
];
