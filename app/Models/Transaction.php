<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\TransactionStatus;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Transaction extends Model
{
    use HasPublicId;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'invoice_no',
        'client_token',
        'cashier_id',
        'customer_id',
        'customer_label',
        'subtotal',
        'discount_total',
        'grand_total',
        'spend_amount',
        'points_earned',
        'payment_method',
        'payment_status',
        'shift_id',
        'settled_shift_id',
        'settled_at',
        'settled_by',
        'amount_paid',
        'change_amount',
        'tier_id_applied',
        'discount_percent_applied',
        'gym_pass_issued',
        'status',
        'paid_at',
        'void_reason',
        'voided_by',
        'voided_at',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'subtotal' => 'integer',
            'discount_total' => 'integer',
            'grand_total' => 'integer',
            'spend_amount' => 'integer',
            'points_earned' => 'decimal:2',
            'amount_paid' => 'integer',
            'change_amount' => 'integer',
            'discount_percent_applied' => 'decimal:2',
            'gym_pass_issued' => 'boolean',
            'payment_method' => PaymentMethod::class,
            'payment_status' => PaymentStatus::class,
            'status' => TransactionStatus::class,
            'paid_at' => 'datetime',
            'settled_at' => 'datetime',
            'voided_at' => 'datetime',
        ];
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function memberTier(): BelongsTo
    {
        return $this->belongsTo(MemberTier::class, 'tier_id_applied');
    }

    public function voidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(TransactionItem::class);
    }

    public function gymPass(): HasOne
    {
        return $this->hasOne(GymPass::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function settledShift(): BelongsTo
    {
        return $this->belongsTo(Shift::class, 'settled_shift_id');
    }

    public function settledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'settled_by');
    }

    public function cashMovements(): HasMany
    {
        return $this->hasMany(CashMovement::class);
    }

    public function isVoid(): bool
    {
        return $this->status === TransactionStatus::Void;
    }

    public function isPaid(): bool
    {
        return $this->payment_status === PaymentStatus::Paid;
    }

    public function isUnpaid(): bool
    {
        return $this->payment_status === PaymentStatus::Unpaid;
    }

    public function remainingAmount(): int
    {
        return $this->isUnpaid() ? (int) $this->grand_total : 0;
    }

    public function costTotal(): int
    {
        $this->loadMissing('items.addons');

        return (int) $this->items->sum(fn (TransactionItem $item) => (
            (int) $item->cost_price + (int) $item->addons->sum('cost_price')
        ) * (int) $item->qty);
    }

    public function profitTotal(): int
    {
        return (int) $this->grand_total - $this->costTotal();
    }

    public function marginPercent(): float
    {
        if ((int) $this->grand_total <= 0) {
            return 0.0;
        }

        return round($this->profitTotal() / (int) $this->grand_total * 100, 1);
    }
}
