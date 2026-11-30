<?php

namespace App\Models;

use App\Enums\GymPassStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GymPass extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'transaction_id',
        'customer_id',
        'holder_label',
        'valid_date',
        'expires_at',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'valid_date' => 'date',
            'expires_at' => 'datetime',
            'status' => GymPassStatus::class,
        ];
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function isActiveNow(): bool
    {
        return $this->status === GymPassStatus::Active
            && $this->valid_date->isToday()
            && now()->lessThanOrEqualTo($this->expires_at);
    }
}
