<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Store extends Model
{
    protected $fillable = [
        'user_id', 'store_name', 'description', 'logo_url', 'address', 'latitude', 'longitude',
        'bank_name', 'bank_account', 'balance', 'status', 'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'balance' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function withdrawals(): HasMany
    {
        return $this->hasMany(Withdrawal::class);
    }

    /** Ambil potongan kota dari alamat (bagian setelah koma terakhir) untuk ditampilkan singkat. */
    public function city(): string
    {
        $address = (string) ($this->address ?? '');
        $parts = array_map('trim', explode(',', $address));

        return count($parts) > 1 ? $parts[count($parts) - 1] : $address;
    }

    public function initials(): string
    {
        $words = preg_split('/\s+/', trim($this->store_name));

        return strtoupper(substr($words[0] ?? 'T', 0, 1).substr($words[1] ?? '', 0, 1));
    }

    public function logo(): ?string
    {
        return $this->logo_url ? Product::resolveImage($this->logo_url) : null;
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }
}
