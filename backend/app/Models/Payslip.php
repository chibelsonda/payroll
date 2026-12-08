<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payslip extends RelationCompanyScopedModel
{
    use HasFactory, HasUuid;

    protected static string $companyScopeRelation = 'payroll.payrollRun';

    protected $fillable = [
        'uuid',
        'payroll_id',
        'generated_at',
    ];

    protected $casts = [
        'generated_at' => 'datetime',
    ];

    /**
     * Get the payroll that this payslip belongs to
     */
    public function payroll(): BelongsTo
    {
        return $this->belongsTo(Payroll::class);
    }
}
