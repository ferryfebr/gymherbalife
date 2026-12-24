<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, HasPublicId, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'description',
        'price',
        'cost',
        'points',
        'stock',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'cost' => 'integer',
            'points' => 'decimal:2',
            'stock' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function transactionItems(): HasMany
    {
        return $this->hasMany(TransactionItem::class);
    }

    public function tierPrices(): HasMany
    {
        return $this->hasMany(ProductTierPrice::class);
    }

    public function tierPriceFor(?int $tierId): ?int
    {
        if ($tierId === null) {
            return null;
        }

        $row = $this->tierPrices->firstWhere('member_tier_id', $tierId);

        if ($row === null || (int) $row->price <= 0) {
            return null;
        }

        return (int) $row->price;
    }

    public function scopeSearch(Builder $query, string $term): Builder
    {
        $term = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term);

        return $query->where(function (Builder $query) use ($term) {
            $query->where('name', 'like', "%{$term}%")
                ->orWhere('description', 'like', "%{$term}%");
        });
    }

    public function scopeLowStock(Builder $query, int $threshold = 5): Builder
    {
        return $query->where('is_active', true)
            ->where('stock', '<', max(1, $threshold));
    }

    public function isLowStock(int $threshold = 5): bool
    {
        return $this->is_active && $this->stock < max(1, $threshold);
    }

    public function profitMargin(): float
    {
        if ($this->price <= 0) {
            return 0.0;
        }

        return round((($this->price - $this->cost) / $this->price) * 100, 1);
    }
}
