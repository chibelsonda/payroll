<?php

namespace App\Features\Allowance\Services;

use App\Models\EmployeeAllowance;

class EmployeeAllowanceService
{
    /**
     * Get all employee allowances, optionally filtered by employee UUID.
     *
     * @param string|null $employeeUuid
     * @return \Illuminate\Database\Eloquent\Collection<int, EmployeeAllowance>
     */
    public function getAllEmployeeAllowances(?string $employeeUuid = null): \Illuminate\Database\Eloquent\Collection
    {
        $query = EmployeeAllowance::query();
        if ($employeeUuid) {
            $query->whereHas('employee', fn ($employeeQuery) => $employeeQuery->where('uuid', $employeeUuid));
        }
        return $query->with(['employee.user'])->get();
    }

    /**
     * Create a new employee allowance.
     *
     * @param array $data
     * @return EmployeeAllowance
     */
    public function createEmployeeAllowance(array $data): EmployeeAllowance
    {
        return EmployeeAllowance::create($data);
    }

    /**
     * Find an employee allowance by UUID.
     *
     * @param string $uuid
     * @return EmployeeAllowance|null
     */
    public function findEmployeeAllowanceByUuid(string $uuid): ?EmployeeAllowance
    {
        return EmployeeAllowance::with(['employee.user'])->whereKey($uuid)->first();
    }

    /**
     * Update an existing employee allowance.
     *
     * @param EmployeeAllowance $employeeAllowance
     * @param array $data
     * @return EmployeeAllowance
     */
    public function updateEmployeeAllowance(EmployeeAllowance $employeeAllowance, array $data): EmployeeAllowance
    {
        $employeeAllowance->update($data);
        return $employeeAllowance->refresh();
    }

    /**
     * Delete an employee allowance.
     *
     * @param EmployeeAllowance $employeeAllowance
     * @return bool|null
     */
    public function deleteEmployeeAllowance(EmployeeAllowance $employeeAllowance): ?bool
    {
        return $employeeAllowance->delete();
    }
}
