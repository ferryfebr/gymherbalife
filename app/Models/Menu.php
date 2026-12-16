<?php

namespace App\Models;

use App\Enums\MenuOptionKind;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Menu extends Model
{
    use HasFactory, HasPublicId, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'description',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function options(): HasMany
    {
        return $this->hasMany(MenuOption::class)->orderBy('sort_order')->orderBy('id');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(MenuOption::class)
            ->where('kind', MenuOptionKind::Variant->value)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function addons(): HasMany
    {
        return $this->hasMany(MenuOption::class)
            ->where('kind', MenuOptionKind::Addon->value)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function scopeSearch(Builder $query, string $term): Builder
    {
        $term = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term);

        return $query->where(function (Builder $query) use ($term) {
            $query->where('name', 'like', "%{$term}%")
                ->orWhere('description', 'like', "%{$term}%");
        });
    }

    public function hasActiveVariant(): bool
    {
        return $this->variants()->where('is_active', true)->exists();
    }
}
