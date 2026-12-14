<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Product extends Model
{
    protected $fillable = [
        'store_id', 'category_id', 'name', 'description', 'price', 'stock',
        'weight_gram', 'image_url', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'stock' => 'integer',
            'weight_gram' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected $appends = ['image'];

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class)->latest();
    }

    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class);
    }

    /** Semua URL foto produk (foto utama + galeri tambahan). */
    public function gallery(): array
    {
        $list = [$this->image];
        foreach ($this->images as $img) {
            $list[] = $img->image;
        }

        return array_values(array_unique($list));
    }

    /** Produk yang tampil di katalog: aktif & tokonya approved. */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->whereHas('store', fn ($q) => $q->where('status', 'approved'));
    }

    public function getImageAttribute(): string
    {
        return static::resolveImage($this->image_url);
    }

    public static function resolveImage(?string $path): string
    {
        if (! $path) {
            return asset('images/placeholder.svg');
        }
        if (Str::startsWith($path, ['http://', 'https://', '/'])) {
            return Str::startsWith($path, '/') ? asset(ltrim($path, '/')) : $path;
        }

        return Storage::disk('public')->url($path);
    }

    public function soldCount(): int
    {
        return (int) $this->orderItems()
            ->whereHas('order', fn ($q) => $q->whereIn('order_status', ['processed', 'shipped', 'completed']))
            ->sum('quantity');
    }
}
