<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends CompanyScopedModel
{
    use HasFactory, HasUuid;

    protected $fillable = [
        'uuid',
        'company_id',
        'subscription_id',
        'provider',
        'method',
        'provider_reference_id',
        'checkout_url',
        'paymongo_checkout_id',
        'paymongo_payment_intent_id',
        'amount',
        'currency',
        'billing_month',
        'status',
        'paid_at',
        'cancelled_at',
        'metadata',
        'idempotency_key',
        'refunded_at',
        'refund_provider_reference_id',
        'refund_amount',
        'refund_reason',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
        'metadata' => 'array',
        'cancelled_at' => 'datetime',
        'billing_month' => 'date',
        'refunded_at' => 'datetime',
        'refund_amount' => 'decimal:2',
    ];

    /**
     * Get the company that owns this payment
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Get the subscription for this payment
     */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    /**
     * Check if payment is paid
     */
    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    /**
     * Check if payment is pending
     */
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    public function isRefunded(): bool
    {
        return $this->status === 'refunded';
    }
}
