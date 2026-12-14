<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Voucher extends Model
{
    protected $fillable = [
        'code', 'discount_type', 'discount_value', 'max_discount', 'min_purchase',
        'quota', 'used_count', 'valid_until', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'discount_value' => 'decimal:2',
            'max_discount' => 'decimal:2',
            'min_purchase' => 'decimal:2',
            'quota' => 'integer',
            'used_count' => 'integer',
            'valid_until' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function remaining(): int
    {
        return max(0, $this->quota - $this->used_count);
    }

    /** Kembalikan pesan error jika voucher tidak dapat dipakai, null jika valid. */
    public function validationError(float $subtotal): ?string
    {
        if (! $this->is_active) {
            return 'Voucher sudah tidak aktif.';
        }
        if ($this->valid_until->isPast()) {
            return 'Voucher sudah kadaluarsa.';
        }
        if ($this->remaining() <= 0) {
            return 'Kuota voucher sudah habis.';
        }
        if ($subtotal < (float) $this->min_purchase) {
            return 'Minimal belanja Rp '.number_format((float) $this->min_purchase, 0, ',', '.').' untuk memakai voucher ini.';
        }

        return null;
    }

    public function calculateDiscount(float $subtotal): float
    {
        if ($this->discount_type === 'percent') {
            $discount = floor($subtotal * (float) $this->discount_value / 100);
            if ($this->max_discount) {
                $discount = min($discount, (float) $this->max_discount);
            }
        } else {
            $discount = (float) $this->discount_value;
        }

        return min($discount, $subtotal);
    }

    public function label(): string
    {
        return $this->discount_type === 'percent'
            ? rtrim(rtrim(number_format((float) $this->discount_value, 2, ',', '.'), '0'), ',').'%'
            : 'Rp '.number_format((float) $this->discount_value, 0, ',', '.');
    }
}
