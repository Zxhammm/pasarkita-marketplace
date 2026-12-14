<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transaction extends Model
{
    protected $fillable = [
        'invoice_number', 'user_id', 'voucher_id', 'voucher_code_snapshot', 'total_product_price', 'total_shipping_cost',
        'discount_amount', 'grand_total', 'payment_method', 'payment_status', 'payment_reference',
        'payment_details', 'expires_at', 'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'total_product_price' => 'decimal:2',
            'total_shipping_cost' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'payment_details' => 'array',
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function paymentMethodLabel(): string
    {
        return config('marketplace.payment_methods.'.$this->payment_method.'.label', strtoupper($this->payment_method));
    }

    public static function statusLabels(): array
    {
        return [
            'pending' => 'Menunggu Pembayaran',
            'paid' => 'Lunas',
            'expired' => 'Kadaluarsa',
            'failed' => 'Gagal',
            'cancelled' => 'Dibatalkan',
        ];
    }

    public function statusLabel(): string
    {
        return static::statusLabels()[$this->payment_status] ?? $this->payment_status;
    }

    public static function generateInvoiceNumber(): string
    {
        do {
            $number = 'INV/'.now()->format('Ymd').'/'.strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
        } while (static::where('invoice_number', $number)->exists());

        return $number;
    }

    /** Invoice mengandung "/", jadi untuk URL dipakai versi aman. */
    public function invoiceSlug(): string
    {
        return str_replace('/', '-', $this->invoice_number);
    }

    public static function findBySlug(string $slug): ?self
    {
        return static::where('invoice_number', str_replace('-', '/', $slug))->first();
    }
}
