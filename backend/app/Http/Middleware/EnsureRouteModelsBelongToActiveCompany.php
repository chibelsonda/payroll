<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRouteModelsBelongToActiveCompany
{
    public function handle(Request $request, Closure $next): Response
    {
        $activeCompanyId = app()->bound('active_company_id')
            ? (int) app('active_company_id')
            : null;

        if (! $activeCompanyId || ! $request->route()) {
            return $next($request);
        }

        foreach ($request->route()->parameters() as $parameter) {
            if (! $parameter instanceof Model) {
                continue;
            }

            $companyId = $this->resolveCompanyId($parameter);

            if ($companyId !== null && (int) $companyId !== $activeCompanyId) {
                abort(404);
            }
        }

        return $next($request);
    }

    private function resolveCompanyId(Model $model): ?int
    {
        if ($model->getAttribute('company_id') !== null) {
            return (int) $model->getAttribute('company_id');
        }

        foreach (['employee', 'department', 'payrollRun', 'company'] as $relation) {
            if (! method_exists($model, $relation)) {
                continue;
            }

            $related = $model->{$relation};

            if ($related instanceof Model) {
                $companyId = $this->resolveCompanyId($related);

                if ($companyId !== null) {
                    return $companyId;
                }
            }
        }

        if (method_exists($model, 'payroll') && $model->payroll instanceof Model) {
            return $this->resolveCompanyId($model->payroll);
        }

        return null;
    }
}
