<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'transaction_id', 'store_id', 'address_snapshot', 'shipping_cost', 'distance_km', 'subtotal',
        'buyer_note', 'tracking_number', 'courier', 'order_status', 'cancel_reason', 'shipped_at', 'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'address_snapshot' => 'array',
            'shipping_cost' => 'decimal:2',
            'distance_km' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'shipped_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public static function statusLabels(): array
    {
        return [
            'unpaid' => 'Belum Bayar',
            'processed' => 'Diproses',
            'shipped' => 'Dikirim',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
        ];
    }

    public function statusLabel(): string
    {
        return static::statusLabels()[$this->order_status] ?? $this->order_status;
    }

    public function orderCode(): string
    {
        return 'ORD-'.str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }

    public function totalWeight(): int
    {
        return (int) $this->items->sum(fn ($i) => $i->weight_snapshot * $i->quantity);
    }
}
