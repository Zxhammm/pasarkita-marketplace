<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $fillable = [
        'username', 'name', 'email', 'phone', 'password', 'google_id',
        'role', 'is_verified', 'is_active',
    ];

    protected $attributes = [
        'role' => 'buyer',
        'is_verified' => false,
        'is_active' => true,
    ];

    protected $hidden = ['password', 'remember_token', 'google_id'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_verified' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(UserAddress::class)->orderByDesc('is_default')->latest();
    }

    public function defaultAddress(): HasOne
    {
        return $this->hasOne(UserAddress::class)->where('is_default', true);
    }

    public function store(): HasOne
    {
        return $this->hasOne(Store::class);
    }

    public function carts(): HasMany
    {
        return $this->hasMany(Cart::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function otps(): HasMany
    {
        return $this->hasMany(OtpVerification::class);
    }

    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function unreadChatCount(): int
    {
        $storeId = $this->store?->id;

        return Message::where('sender_id', '!=', $this->id)
            ->whereNull('read_at')
            ->whereHas('conversation', fn ($q) => $q
                ->where('buyer_id', $this->id)
                ->when($storeId, fn ($w) => $w->orWhere('store_id', $storeId)))
            ->count();
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isSeller(): bool
    {
        return $this->role === 'seller' && $this->store?->status === 'approved';
    }

    public function displayName(): string
    {
        return $this->name ?: $this->username;
    }

    /** Cari user berdasarkan username / email / nomor HP. */
    public static function findByIdentifier(string $identifier): ?self
    {
        $identifier = trim($identifier);

        return static::where('username', $identifier)
            ->orWhere('email', strtolower($identifier))
            ->orWhere('phone', static::normalizePhone($identifier))
            ->first();
    }

    public static function normalizePhone(?string $phone): ?string
    {
        if (! $phone) {
            return null;
        }
        $digits = preg_replace('/\D+/', '', $phone);
        if (str_starts_with($digits, '62')) {
            $digits = '0'.substr($digits, 2);
        }

        return $digits;
    }

    public function cartCount(): int
    {
        return (int) $this->carts()->sum('quantity');
    }
}
