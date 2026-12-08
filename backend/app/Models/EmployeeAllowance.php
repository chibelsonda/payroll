<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeAllowance extends RelationCompanyScopedModel
{
    use HasFactory;

    protected static string $companyScopeRelation = 'employee';

    protected $fillable = [
        'employee_id',
        'type',
        'description',
        'amount',
        'effective_from',
        'effective_to',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'effective_from' => 'date',
        'effective_to' => 'date',
    ];

    /**
     * Get the employee that owns this allowance
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
