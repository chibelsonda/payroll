<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalaryPayment extends RelationCompanyScopedModel
{
    use HasFactory, HasUuid;

    protected static string $companyScopeRelation = 'payroll.payrollRun';

    protected $fillable = [
        'uuid',
        'payroll_id',
        'method',
        'reference_no',
        'paid_at',
    ];

    protected $casts = [
        'paid_at' => 'datetime',
    ];

    /**
     * Get the payroll that this payment belongs to
     */
    public function payroll(): BelongsTo
    {
        return $this->belongsTo(Payroll::class);
    }
}
