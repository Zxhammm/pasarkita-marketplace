<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserAddress extends Model
{
    protected $fillable = [
        'user_id', 'label', 'recipient_name', 'phone', 'full_address',
        'province_name', 'city_name', 'district_name', 'village_name', 'postal_code', 'landmark',
        'latitude', 'longitude', 'is_default',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'is_default' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function regionSummary(): string
    {
        $parts = array_filter([
            $this->village_name,
            $this->district_name ? 'Kec. '.$this->district_name : null,
            $this->city_name,
            $this->province_name,
            $this->postal_code,
        ]);

        return implode(', ', $parts);
    }

    public function shortLocation(): string
    {
        if ($this->city_name) {
            return $this->district_name ? "{$this->district_name}, {$this->city_name}" : $this->city_name;
        }

        return $this->label;
    }

    public function snapshot(): array
    {
        $region = $this->regionSummary();
        $display = $this->full_address;
        if ($region && ! str_contains(mb_strtolower($display), mb_strtolower($this->city_name ?? ''))) {
            $display .= ', '.$region;
        }
        if ($this->landmark && ! str_contains(mb_strtolower($display), mb_strtolower($this->landmark))) {
            $display .= " (Patokan: {$this->landmark})";
        }

        return [
            'label' => $this->label,
            'recipient_name' => $this->recipient_name,
            'phone' => $this->phone,
            'full_address' => $display,
            'region' => $region ?: null,
            'landmark' => $this->landmark,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
        ];
    }
}
