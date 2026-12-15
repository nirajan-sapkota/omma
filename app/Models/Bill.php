<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Bill extends Model
{
    use HasFactory;

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_VOIDED = 'voided';

    public const PAYMENT_PAID = 'paid';

    public const PAYMENT_UNPAID = 'unpaid';

    public const PAYMENT_PARTIAL = 'partial';

    protected $fillable = [
        'invoice_number',
        'patient_id',
        'user_id',
        'patient_name',
        'patient_phone',
        'patient_address',
        'patient_age',
        'patient_sex',
        'subtotal',
        'discount_type',
        'discount_value',
        'discount_amount',
        'grand_total',
        'payment_method',
        'payment_status',
        'status',
        'notes',
        'billed_at',
        'voided_at',
        'voided_by',
        'void_reason',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'discount_value' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'billed_at' => 'datetime',
            'voided_at' => 'datetime',
            'patient_age' => 'integer',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function voidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(BillItem::class)->orderBy('sort_order');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    public function scopeBetween(Builder $query, Carbon $from, Carbon $to): Builder
    {
        return $query->whereBetween('billed_at', [$from, $to]);
    }

    public function isVoided(): bool
    {
        return $this->status === self::STATUS_VOIDED;
    }

    public function getRouteKeyName(): string
    {
        return 'invoice_number';
    }

    public function getGrandTotalFormattedAttribute(): string
    {
        return number_format((float) $this->grand_total, 2);
    }

    public function getBillableItemsAttribute()
    {
        return $this->items->where('is_billed', true);
    }

    public function getPerformedCountAttribute(): int
    {
        return $this->items->where('performed', true)->count();
    }

    public function getVerifiedCountAttribute(): int
    {
        return $this->items->where('verified', true)->count();
    }
}
