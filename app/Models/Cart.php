<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Cart extends Model
{
    protected $fillable = ['user_id', 'product_id', 'variant_id', 'quantity', 'is_selected'];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'is_selected' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function unitPrice(): float
    {
        return (float) ($this->variant?->price ?? $this->product->price);
    }

    public function availableStock(): int
    {
        return $this->variant ? (int) $this->variant->stock : (int) $this->product->stock;
    }

    public function displayImage(): string
    {
        return $this->variant?->image() ?: $this->product->image;
    }
}
