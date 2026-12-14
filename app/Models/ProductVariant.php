<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductVariant extends Model
{
    protected $fillable = [
        'product_id', 'color', 'size', 'price', 'stock', 'image_url',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'stock' => 'integer',
        ];
    }

    protected $appends = ['image', 'label'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function getImageAttribute(): ?string
    {
        return $this->image_url ? Product::resolveImage($this->image_url) : null;
    }

    public function image(): ?string
    {
        return $this->image_url ? Product::resolveImage($this->image_url) : null;
    }

    public function getLabelAttribute(): string
    {
        return $this->label();
    }

    public function label(): string
    {
        $parts = array_filter([
            $this->color ? 'Warna: '.$this->color : null,
            $this->size ? 'Ukuran: '.$this->size : null,
        ]);

        return implode(' · ', $parts);
    }
}
