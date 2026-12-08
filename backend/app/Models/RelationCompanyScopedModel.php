<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

abstract class RelationCompanyScopedModel extends Model
{
    protected static string $companyScopeRelation = 'employee';

    protected static function booted(): void
    {
        static::addGlobalScope('company', function (Builder $builder): void {
            if (! app()->bound('active_company_id') || ! app('active_company_id')) {
                return;
            }

            $companyId = app('active_company_id');
            $relation = static::$companyScopeRelation;

            $builder->whereHas($relation, function (Builder $query) use ($companyId): void {
                $query->where($query->getModel()->getTable() . '.company_id', $companyId);
            });
        });
    }

    public static function withoutCompanyScope(): Builder
    {
        return static::withoutGlobalScope('company');
    }
}
