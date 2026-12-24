<?php

namespace App\Models;

use App\Enums\TierQualificationBasis;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MemberTier extends Model
{
    use HasFactory, HasPublicId;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'level',
        'min_spend',
        'min_points',
        'qualification_basis',
        'discount_percent',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'level' => 'integer',
            'min_spend' => 'integer',
            'min_points' => 'decimal:2',
            'qualification_basis' => TierQualificationBasis::class,
            'discount_percent' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function discountLabel(): string
    {
        return 'Diskon '.$this->percentLabel();
    }

    public function percentLabel(): string
    {
        $formatted = number_format((float) $this->discount_percent, 2, ',', '.');
        $formatted = rtrim(rtrim($formatted, '0'), ',');

        return $formatted.'%';
    }

    public static function labelForPercent(float $percent): string
    {
        $formatted = number_format($percent, 2, ',', '.');
        $formatted = rtrim(rtrim($formatted, '0'), ',');

        return 'Diskon '.$formatted.'%';
    }

    public function discountDescription(): string
    {
        return $this->discountLabel();
    }
}
