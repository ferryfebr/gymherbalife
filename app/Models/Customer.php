<?php

namespace App\Models;

use App\Enums\TierChangeReason;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use HasFactory, HasPublicId;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'phone',
        'ktp_photo_path',
        'notes',
        'is_member',
        'member_tier_id',
        'opening_spend',
        'lifetime_spend',
        'points',
        'points_year',
        'member_since',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_member' => 'boolean',
            'opening_spend' => 'integer',
            'lifetime_spend' => 'integer',
            'points' => 'decimal:2',
            'points_year' => 'integer',
            'member_since' => 'date',
        ];
    }

    public function memberTier(): BelongsTo
    {
        return $this->belongsTo(MemberTier::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function tierHistories(): HasMany
    {
        return $this->hasMany(MemberTierHistory::class)->latest('created_at');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function scopeSearch(Builder $query, string $term): Builder
    {
        $term = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term);

        return $query->where(function (Builder $query) use ($term) {
            $query->where('name', 'like', "%{$term}%")
                ->orWhere('phone', 'like', "%{$term}%");
        });
    }

    public function phoneDisplay(): string
    {
        $phone = $this->phone;

        if (str_starts_with($phone, '62')) {
            $phone = '0'.substr($phone, 2);
        }

        return trim(chunk_split($phone, 4, '-'), '-');
    }

    public function tierLabel(): string
    {
        return $this->memberTier?->discountLabel() ?? 'Non-member';
    }

    public function discountPercent(): string
    {
        return (string) ($this->memberTier?->discount_percent ?? '0');
    }

    public function tierChangeHistory(): HasMany
    {
        return $this->tierHistories();
    }

    public function latestTierReason(): ?TierChangeReason
    {
        return $this->tierHistories()->first()?->reason;
    }
}
