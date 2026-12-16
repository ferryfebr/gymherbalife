<?php

namespace App\Models;

use App\Enums\ItemType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TransactionItem extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'transaction_id',
        'item_type',
        'product_id',
        'menu_id',
        'menu_option_id',
        'name_snapshot',
        'variant_snapshot',
        'unit_price',
        'cost_price',
        'qty',
        'points_earned',
        'line_subtotal',
        'discount_percent',
        'discount_amount',
        'line_total',
        'is_discountable',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'item_type' => ItemType::class,
            'unit_price' => 'integer',
            'cost_price' => 'integer',
            'qty' => 'integer',
            'points_earned' => 'decimal:2',
            'line_subtotal' => 'integer',
            'discount_percent' => 'decimal:2',
            'discount_amount' => 'integer',
            'line_total' => 'integer',
            'is_discountable' => 'boolean',
        ];
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    public function menuOption(): BelongsTo
    {
        return $this->belongsTo(MenuOption::class);
    }

    public function addons(): HasMany
    {
        return $this->hasMany(TransactionItemAddon::class);
    }
}
