<?php

namespace App\Models;

use App\Enums\GymPassStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GymPass extends Model
{
    public const KIND_DAILY = 'daily';

    public const KIND_MONTHLY = 'monthly';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'transaction_id',
        'customer_id',
        'holder_label',
        'kind',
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

    public function isMonthly(): bool
    {
        return $this->kind === self::KIND_MONTHLY;
    }

    public function durationLabel(): string
    {
        return $this->isMonthly() ? '1 bulan' : '1 hari';
    }

    public function isActiveNow(): bool
    {
        if ($this->status !== GymPassStatus::Active) {
            return false;
        }

        $now = now();
        $start = $this->valid_date->copy()->startOfDay();

        return $now->greaterThanOrEqualTo($start) && $now->lessThanOrEqualTo($this->expires_at);
    }

    public function isCurrentlyActive(): bool
    {
        return $this->isActiveNow();
    }
}
