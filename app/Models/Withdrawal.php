<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Withdrawal extends Model
{
    const UPDATED_AT = null;

    protected $fillable = ['store_id', 'amount', 'bank_account', 'status', 'admin_note', 'processed_at'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'processed_at' => 'datetime',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public static function statusLabels(): array
    {
        return ['pending' => 'Menunggu', 'approved' => 'Ditransfer', 'rejected' => 'Ditolak'];
    }

    public function statusLabel(): string
    {
        return static::statusLabels()[$this->status] ?? $this->status;
    }
}
