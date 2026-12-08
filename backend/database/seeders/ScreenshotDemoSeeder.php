<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\AttendanceLog;
use App\Models\AttendanceSettings;
use App\Models\Company;
use App\Models\Contribution;
use App\Models\Department;
use App\Models\Deduction;
use App\Models\Employee;
use App\Models\EmployeeAllowance;
use App\Models\EmployeeContribution;
use App\Models\EmployeeDeduction;
use App\Models\Holiday;
use App\Models\Invitation;
use App\Models\Leave;
use App\Models\LeaveRequest;
use App\Models\Loan;
use App\Models\LoanPayment;
use App\Models\Payroll;
use App\Models\PayrollDeduction;
use App\Models\PayrollEarning;
use App\Models\PayrollRun;
use App\Models\Payment;
use App\Models\Payslip;
use App\Models\Plan;
use App\Models\Position;
use App\Models\Salary;
use App\Models\SalaryPayment;
use App\Models\Shift;
use App\Models\Subscription;
use App\Models\Tax;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;

/**
 * Creates a repeatable, complete company dataset for local UI screenshots.
 *
 * Demo login password for every account: password
 */
class ScreenshotDemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $company = Company::firstOrCreate(
                ['name' => 'Acme Corporation'],
                [
                    'registration_no' => 'REG-ACME-2020-001',
                    'address' => '123 Business Street, Makati City, Metro Manila',
                ]
            );

            $departments = [];
            foreach (['Human Resources', 'Information Technology', 'Finance', 'Operations'] as $name) {
                $departments[$name] = Department::firstOrCreate(
                    ['company_id' => $company->id, 'name' => $name],
                    ['uuid' => (string) Str::uuid()]
                );
            }

            $positions = [];
            foreach ([
                'HR Manager' => 'Human Resources',
                'Senior Developer' => 'Information Technology',
                'Payroll Administrator' => 'Finance',
                'Operations Coordinator' => 'Operations',
                'Staff Accountant' => 'Finance',
                'Software Engineer' => 'Information Technology',
            ] as $title => $departmentName) {
                $positions[$title] = Position::firstOrCreate(
                    ['department_id' => $departments[$departmentName]->id, 'title' => $title],
                    ['uuid' => (string) Str::uuid()]
                );
            }

            $users = [];
            foreach ([
                'admin@example.com' => ['Admin', 'User', 'owner'],
                'hr@example.com' => ['Maria', 'Santos', 'hr'],
                'payroll@example.com' => ['Daniel', 'Reyes', 'payroll'],
                'employee@example.com' => ['John', 'Dela Cruz', 'employee'],
                'ana.reyes@example.com' => ['Ana', 'Reyes', 'employee'],
                'marco.cruz@example.com' => ['Marco', 'Cruz', 'employee'],
            ] as $email => [$firstName, $lastName, $role]) {
                $user = User::firstOrCreate(
                    ['email' => $email],
                    [
                        'uuid' => (string) Str::uuid(),
                        'first_name' => $firstName,
                        'last_name' => $lastName,
                        'password' => Hash::make('password'),
                    ]
                );

                $user->forceFill([
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                ])->save();

                $company->users()->syncWithoutDetaching([$user->id]);
                $users[$email] = [$user, $role];
            }

            $registrar = app(PermissionRegistrar::class);
            $previousTeamId = $registrar->getPermissionsTeamId();
            $registrar->setPermissionsTeamId($company->id);
            foreach ($users as [$user, $role]) {
                $user->syncRoles([$role]);
            }
            $registrar->setPermissionsTeamId($previousTeamId);

            $employeeDefinitions = [
                'hr@example.com' => ['EMP-0002', 'regular', 'Human Resources', 'HR Manager', 85000],
                'payroll@example.com' => ['EMP-0003', 'regular', 'Finance', 'Payroll Administrator', 72000],
                'employee@example.com' => ['EMP-0001', 'regular', 'Information Technology', 'Senior Developer', 95000],
                'ana.reyes@example.com' => ['EMP-0004', 'probationary', 'Finance', 'Staff Accountant', 58000],
                'marco.cruz@example.com' => ['EMP-0005', 'regular', 'Information Technology', 'Software Engineer', 68000],
            ];

            $employees = [];
            foreach ($employeeDefinitions as $email => [$employeeNo, $employmentType, $departmentName, $positionTitle, $salary]) {
                [$user] = $users[$email];
                $employee = Employee::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'uuid' => (string) Str::uuid(),
                        'company_id' => $company->id,
                        'department_id' => $departments[$departmentName]->id,
                        'position_id' => $positions[$positionTitle]->id,
                        'employee_no' => $employeeNo,
                        'employment_type' => $employmentType,
                        'hire_date' => Carbon::now()->subMonths(8),
                        'status' => 'active',
                    ]
                );
                $employees[$email] = $employee;

                Salary::updateOrCreate(
                    ['employee_id' => $employee->id, 'effective_from' => Carbon::now()->startOfYear()->toDateString()],
                    ['uuid' => (string) Str::uuid(), 'amount' => $salary]
                );
            }

            $deductions = [];
            foreach ([
                'SSS Contribution' => ['fixed', 1350],
                'PhilHealth Premium' => ['fixed', 900],
                'Pag-IBIG Fund' => ['fixed', 200],
                'Withholding Tax' => ['percentage', 10],
            ] as $name => [$type, $amount]) {
                $deductions[$name] = Deduction::updateOrCreate(
                    ['name' => $name],
                    ['uuid' => (string) Str::uuid(), 'type' => $type, 'default_amount' => $amount]
                );
            }

            $contributions = [];
            foreach ([
                'SSS' => [4.5, 8.5],
                'PhilHealth' => [2.5, 2.5],
                'Pag-IBIG' => [2, 2],
            ] as $name => [$employeeShare, $employerShare]) {
                $contributions[$name] = Contribution::updateOrCreate(
                    ['name' => $name],
                    [
                        'uuid' => (string) Str::uuid(),
                        'employee_share' => $employeeShare,
                        'employer_share' => $employerShare,
                    ]
                );
            }

            foreach ($employees as $employee) {
                foreach ([
                    [$deductions['SSS Contribution'], 1350],
                    [$deductions['PhilHealth Premium'], 900],
                ] as [$deduction, $amount]) {
                    EmployeeDeduction::updateOrCreate(
                        ['employee_id' => $employee->id, 'deduction_id' => $deduction->id],
                        ['amount' => $amount]
                    );
                }

                foreach ($contributions as $contribution) {
                    EmployeeContribution::firstOrCreate([
                        'employee_id' => $employee->id,
                        'contribution_id' => $contribution->id,
                    ]);
                }

                Leave::updateOrCreate(
                    ['employee_id' => $employee->id, 'type' => 'vacation'],
                    ['uuid' => (string) Str::uuid(), 'balance' => 12]
                );
                Leave::updateOrCreate(
                    ['employee_id' => $employee->id, 'type' => 'sick'],
                    ['uuid' => (string) Str::uuid(), 'balance' => 8]
                );
            }

            AttendanceSettings::updateOrCreate(
                ['company_id' => $company->id],
                [
                    'default_shift_start' => '08:00:00',
                    'default_break_start' => '12:00:00',
                    'default_break_end' => '13:00:00',
                    'default_shift_end' => '17:00:00',
                    'max_shift_hours' => 8,
                    'auto_close_missing_out' => true,
                    'auto_deduct_break' => true,
                    'enable_auto_correction' => true,
                ]
            );

            Shift::firstOrCreate(
                ['company_id' => $company->id, 'name' => 'Regular Day Shift'],
                [
                    'start_time' => '08:00:00',
                    'end_time' => '17:00:00',
                    'break_duration_minutes' => 60,
                    'is_active' => true,
                    'description' => 'Standard Monday to Friday schedule',
                ]
            );
            Shift::firstOrCreate(
                ['company_id' => $company->id, 'name' => 'Flexible Support Shift'],
                [
                    'start_time' => '10:00:00',
                    'end_time' => '19:00:00',
                    'break_duration_minutes' => 60,
                    'is_active' => true,
                    'description' => 'Customer support coverage shift',
                ]
            );

            Holiday::firstOrCreate(
                ['company_id' => $company->id, 'name' => 'People Power Anniversary', 'date' => '2026-02-25'],
                ['type' => 'regular', 'is_recurring' => true, 'description' => 'National holiday']
            );
            Holiday::firstOrCreate(
                ['company_id' => $company->id, 'name' => 'Company Foundation Day', 'date' => '2026-04-10'],
                ['type' => 'special', 'is_recurring' => true, 'description' => 'Acme Corporation anniversary']
            );

            foreach (array_values($employees) as $index => $employee) {
                $date = Carbon::now()->subDays($index + 1)->startOfDay();
                $in = $date->copy()->setTime(8, $index * 5);
                $out = $date->copy()->setTime(17, $index * 5);

                AttendanceLog::updateOrCreate(
                    ['employee_id' => $employee->id, 'log_time' => $in, 'type' => 'IN'],
                    ['uuid' => (string) Str::uuid(), 'is_auto_corrected' => false]
                );
                AttendanceLog::updateOrCreate(
                    ['employee_id' => $employee->id, 'log_time' => $out, 'type' => 'OUT'],
                    ['uuid' => (string) Str::uuid(), 'is_auto_corrected' => false]
                );

                Attendance::updateOrCreate(
                    ['employee_id' => $employee->id, 'date' => $date->toDateString()],
                    [
                        'uuid' => (string) Str::uuid(),
                        'hours_worked' => 8,
                        'status' => 'present',
                        'is_incomplete' => false,
                        'needs_review' => false,
                        'is_auto_corrected' => false,
                        'is_locked' => false,
                    ]
                );
            }

            $leaveEmployee = $employees['employee@example.com'];
            LeaveRequest::updateOrCreate(
                ['employee_id' => $leaveEmployee->id, 'start_date' => Carbon::now()->addDays(5)->toDateString()],
                [
                    'uuid' => (string) Str::uuid(),
                    'leave_type' => 'vacation',
                    'end_date' => Carbon::now()->addDays(7)->toDateString(),
                    'status' => 'pending',
                ]
            );

            EmployeeAllowance::updateOrCreate(
                ['employee_id' => $leaveEmployee->id, 'type' => 'transport', 'effective_from' => Carbon::now()->startOfYear()->toDateString()],
                [
                    'description' => 'Monthly transportation allowance',
                    'amount' => 3500,
                    'effective_to' => null,
                ]
            );
            EmployeeAllowance::updateOrCreate(
                ['employee_id' => $employees['ana.reyes@example.com']->id, 'type' => 'meal', 'effective_from' => Carbon::now()->startOfYear()->toDateString()],
                [
                    'description' => 'Daily meal support',
                    'amount' => 2500,
                    'effective_to' => null,
                ]
            );

            $payrollRun = PayrollRun::updateOrCreate(
                ['company_id' => $company->id, 'period_start' => Carbon::now()->startOfMonth()->toDateString()],
                [
                    'uuid' => (string) Str::uuid(),
                    'period_end' => Carbon::now()->endOfMonth()->toDateString(),
                    'pay_date' => Carbon::now()->endOfMonth()->toDateString(),
                    'status' => 'processed',
                    'is_locked' => false,
                ]
            );

            $firstPayroll = null;
            foreach ($employees as $employee) {
                $salary = (float) ($employee->salaries()->latest('effective_from')->value('amount') ?? 60000);
                $gross = $salary / 2;
                $totalDeductions = 2250;
                $payroll = Payroll::updateOrCreate(
                    ['payroll_run_id' => $payrollRun->id, 'employee_id' => $employee->id],
                    [
                        'uuid' => (string) Str::uuid(),
                        'basic_salary' => $gross,
                        'gross_pay' => $gross,
                        'total_deductions' => $totalDeductions,
                        'net_pay' => $gross - $totalDeductions,
                    ]
                );
                $firstPayroll ??= $payroll;

                PayrollEarning::updateOrCreate(
                    ['payroll_id' => $payroll->id, 'type' => 'allowance', 'description' => 'Transport allowance'],
                    ['uuid' => (string) Str::uuid(), 'amount' => 1750]
                );
                PayrollDeduction::updateOrCreate(
                    ['payroll_id' => $payroll->id, 'type' => 'sss', 'description' => 'SSS contribution'],
                    ['uuid' => (string) Str::uuid(), 'amount' => 1350]
                );
            }

            if ($firstPayroll) {
                Payslip::updateOrCreate(
                    ['payroll_id' => $firstPayroll->id],
                    ['uuid' => (string) Str::uuid(), 'generated_at' => now()]
                );
                SalaryPayment::updateOrCreate(
                    ['payroll_id' => $firstPayroll->id],
                    [
                        'uuid' => (string) Str::uuid(),
                        'method' => 'bank',
                        'reference_no' => 'BANK-DEMO-0001',
                        'paid_at' => now(),
                    ]
                );
            }

            $loan = Loan::updateOrCreate(
                ['employee_id' => $leaveEmployee->id, 'start_date' => Carbon::now()->subMonths(2)->startOfMonth()->toDateString()],
                [
                    'uuid' => (string) Str::uuid(),
                    'amount' => 30000,
                    'balance' => 22500,
                ]
            );
            if ($firstPayroll) {
                LoanPayment::updateOrCreate(
                    ['loan_id' => $loan->id, 'payroll_id' => $firstPayroll->id],
                    ['amount' => 7500]
                );
            }

            foreach ([
                ['name' => 'SSS', 'rate' => 4.5],
                ['name' => 'PhilHealth', 'rate' => 2.5],
                ['name' => 'Withholding Tax', 'rate' => 10],
            ] as $taxData) {
                Tax::updateOrCreate(['name' => $taxData['name']], ['uuid' => (string) Str::uuid(), 'rate' => $taxData['rate']]);
            }

            $plan = Plan::firstOrCreate(
                ['name' => 'Pro'],
                [
                    'uuid' => (string) Str::uuid(),
                    'price' => 1999,
                    'billing_cycle' => 'monthly',
                    'max_employees' => 50,
                    'is_active' => true,
                ]
            );
            $subscription = Subscription::updateOrCreate(
                ['company_id' => $company->id, 'plan_id' => $plan->id],
                [
                    'uuid' => (string) Str::uuid(),
                    'status' => 'active',
                    'billing_month' => Carbon::now()->startOfMonth()->toDateString(),
                    'starts_at' => Carbon::now()->subMonths(2),
                    'ends_at' => Carbon::now()->addMonths(1),
                    'trial_ends_at' => null,
                ]
            );
            Payment::updateOrCreate(
                ['company_id' => $company->id, 'provider_reference_id' => 'demo-payment-paid-001'],
                [
                    'uuid' => (string) Str::uuid(),
                    'subscription_id' => $subscription->id,
                    'provider' => 'paymongo',
                    'method' => 'gcash',
                    'amount' => 1999,
                    'currency' => 'PHP',
                    'billing_month' => Carbon::now()->startOfMonth()->toDateString(),
                    'status' => 'paid',
                    'paid_at' => now(),
                    'idempotency_key' => 'demo-payment-paid-001',
                    'metadata' => ['demo' => true],
                ]
            );
            Payment::updateOrCreate(
                ['company_id' => $company->id, 'provider_reference_id' => 'demo-payment-pending-001'],
                [
                    'uuid' => (string) Str::uuid(),
                    'subscription_id' => $subscription->id,
                    'provider' => 'paymongo',
                    'method' => 'card',
                    'amount' => 1999,
                    'currency' => 'PHP',
                    'billing_month' => Carbon::now()->addMonth()->startOfMonth()->toDateString(),
                    'status' => 'pending',
                    'idempotency_key' => 'demo-payment-pending-001',
                    'metadata' => ['demo' => true],
                ]
            );

            [$owner] = $users['admin@example.com'];
            Invitation::updateOrCreate(
                ['company_id' => $company->id, 'email' => 'new.hire@example.com'],
                [
                    'uuid' => (string) Str::uuid(),
                    'inviter_id' => $owner->id,
                    'role' => 'employee',
                    'token' => hash('sha256', 'screenshot-demo-invitation'),
                    'status' => 'pending',
                    'expires_at' => Carbon::now()->addDays(14),
                ]
            );

            foreach ([
                ['action' => 'created', 'description' => 'Created employee John Dela Cruz'],
                ['action' => 'payroll_generated', 'description' => 'Generated January payroll run'],
                ['action' => 'updated', 'description' => 'Updated attendance settings'],
                ['action' => 'logged_in', 'description' => 'Signed in from the web dashboard'],
            ] as $activity) {
                ActivityLog::firstOrCreate([
                    'company_id' => $company->id,
                    'user_id' => $owner->id,
                    'subject_type' => Company::class,
                    'subject_id' => $company->id,
                    'action' => $activity['action'],
                    'description' => $activity['description'],
                ], [
                    'changes' => ['demo' => true],
                    'ip_address' => '127.0.0.1',
                    'user_agent' => 'Screenshot demo seeder',
                ]);
            }
        });

        $this->command?->info('Screenshot demo data seeded. Demo password: password');
    }
}
