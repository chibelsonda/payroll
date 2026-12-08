<?php

use App\Features\Auth\Http\Controllers\Api\V1\AuthController;
use App\Features\Content\Http\Controllers\Api\V1\PostController;
use App\Features\Employee\Http\Controllers\Api\V1\EmployeeController;
use App\Features\Company\Http\Controllers\Api\V1\CompanyController;
use App\Features\Company\Http\Controllers\Api\V1\DepartmentController;
use App\Features\Company\Http\Controllers\Api\V1\PositionController;
use App\Features\Payroll\Http\Controllers\Api\V1\PayrollController;
use App\Features\Attendance\Http\Controllers\Api\V1\AttendanceController;
use App\Features\Attendance\Http\Controllers\Api\V1\AttendanceLogController;
use App\Features\Attendance\Http\Controllers\Api\V1\AttendanceCorrectionRequestController;
use App\Features\Attendance\Http\Controllers\Api\V1\AttendanceSettingsController;
use App\Features\Attendance\Http\Controllers\Api\V1\Admin\AttendanceFixController;
use App\Features\Attendance\Http\Controllers\Api\V1\Admin\AttendanceResolveController;
use App\Features\Attendance\Http\Controllers\Api\V1\Admin\AttendanceManageController;
use App\Features\Leave\Http\Controllers\Api\V1\LeaveRequestController;
use App\Features\Loan\Http\Controllers\Api\V1\LoanController;
use App\Features\Deduction\Http\Controllers\Api\V1\DeductionController;
use App\Features\Salary\Http\Controllers\Api\V1\SalaryController;
use App\Features\Contribution\Http\Controllers\Api\V1\ContributionController;
use App\Features\Deduction\Http\Controllers\Api\V1\EmployeeDeductionController;
use App\Features\Contribution\Http\Controllers\Api\V1\EmployeeContributionController;
use App\Features\Holiday\Http\Controllers\Api\V1\HolidayController;
use App\Features\Invitation\Http\Controllers\Api\V1\InvitationController;
use App\Features\Profile\Http\Controllers\Api\V1\ProfileController;
use App\Features\Report\Http\Controllers\Api\V1\ReportController;
use App\Features\Shift\Http\Controllers\Api\V1\ShiftController;
use App\Features\Activity\Http\Controllers\Api\V1\ActivityLogController;
use App\Features\Allowance\Http\Controllers\Api\V1\EmployeeAllowanceController;
use App\Features\Billing\Http\Controllers\Api\V1\BillingController;
use App\Features\Billing\Http\Controllers\Api\V1\WebhookController;
use App\Features\Auth\Http\Controllers\Api\V1\EmailVerificationController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('v1.')->group(function () {
    // Public routes (no authentication required)
    Route::controller(InvitationController::class)->group(function () {
        Route::get('invitations/token', 'showByToken')->name('invitations.show-by-token');
    });
    Route::controller(WebhookController::class)->group(function () {
        Route::post('webhooks/paymongo', 'paymongo')->name('webhooks.paymongo');
    });
    Route::controller(AuthController::class)->group(function () {
        Route::post('register', 'register')
            ->middleware('throttle:auth-register')
            ->name('auth.register');
        Route::post('auth/register', 'register')
            ->middleware('throttle:auth-register')
            ->name('auth.register.prefixed');
        Route::post('login', 'login')
            ->middleware('throttle:login')
            ->name('auth.login');
        Route::post('auth/login', 'login')
            ->middleware('throttle:login')
            ->name('auth.login.prefixed');
        Route::post('auth/forgot-password', 'forgotPassword')
            ->middleware('throttle:password-reset')
            ->name('auth.password.email');
        Route::post('auth/reset-password', 'resetPassword')
            ->middleware('throttle:password-reset')
            ->name('auth.password.reset');
    });
    Route::controller(EmailVerificationController::class)->group(function () {
        Route::get('email/verify/{uuid}/{hash}', 'verify')
            ->middleware(['signed', 'throttle:6,1'])
            ->name('verification.verify');
    });

    // Protected routes (require authentication)
    Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
        Route::controller(AuthController::class)->group(function () {
            Route::post('logout', 'logout')->name('auth.logout');
            Route::post('auth/logout', 'logout')->name('auth.logout.prefixed');
            Route::post('auth/password', 'changePassword')
                ->middleware('verified')
                ->name('auth.password.change');
            Route::post('auth/2fa/setup', 'twoFactorSetup')
                ->middleware('verified')
                ->name('auth.2fa.setup');
            Route::post('auth/2fa/confirm', 'twoFactorConfirm')
                ->middleware('verified')
                ->name('auth.2fa.confirm');
            Route::post('auth/2fa/disable', 'twoFactorDisable')
                ->middleware('verified')
                ->name('auth.2fa.disable');
        });

        // Auth routes (no company context needed, but try to set it if header is present)
        Route::controller(AuthController::class)->middleware('active.company')->group(function () {
            Route::get('/user', 'user')->name('auth.user');
        });
        // Email verification resend (auth required)
        Route::controller(EmailVerificationController::class)->group(function () {
            Route::post('email/verification-notification', 'resend')
                ->middleware('throttle:1,1')
                ->name('verification.send');
        });

        // Profile routes
        Route::controller(ProfileController::class)->group(function () {
            Route::get('profile', 'show')->name('profile.show');
            Route::post('profile/avatar', 'uploadAvatar')->name('profile.avatar');
        });

        // Companies routes
        Route::controller(CompanyController::class)->middleware('verified')->group(function () {
            Route::get('companies', 'index')->name('companies.index');
            Route::post('companies', 'store')->name('companies.store');
        });

        // Accept invitation (no company context needed - user might not have company yet)
        Route::controller(InvitationController::class)->group(function () {
            Route::post('invitations/accept', 'accept')->name('invitations.accept');
        });

        // Company-scoped routes (require active company context)
        Route::middleware(['ensure.user.has.company', 'active.company', 'verified', 'company.route.scope'])->group(function () {
            // Invitations routes
            Route::controller(InvitationController::class)->middleware('role:owner|admin')->group(function () {
                Route::get('invitations', 'index')->name('invitations.index');
                Route::post('invitations', 'store')->name('invitations.store');
                Route::delete('invitations/{invitation:uuid}', 'destroy')->name('invitations.destroy');
            });
            // Example: Routes protected by role middleware
            Route::middleware('role:owner|admin')->group(function () {
                // Owner/Admin-only routes can go here
            });

            // Example: Routes protected by permission middleware
            Route::middleware('permission:manage users')->group(function () {
                // User management routes can go here
            });

            // Example: Posts resource with permission-based access
            Route::controller(PostController::class)->prefix('posts')->name('posts.')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/{id}', 'show')->name('show');
                Route::post('/', 'store')->middleware('permission:create posts')->name('store');
                Route::put('/{id}', 'update')->middleware('permission:edit posts')->name('update');
                Route::delete('/{id}', 'destroy')->middleware('permission:delete posts')->name('destroy');
            });

            // Alternative: Using role_or_permission middleware
            Route::middleware('role_or_permission:owner|admin|manage users')->group(function () {
                // Routes accessible by owner/admin role OR manage users permission
            });

            // Employees
            Route::controller(EmployeeController::class)->group(function () {
                Route::post('employees/import', 'import')->name('employees.import');
            });
            Route::apiResource('employees', EmployeeController::class);

            // Dropdown data endpoints (company-scoped)
            Route::controller(DepartmentController::class)->group(function () {
                Route::get('departments', 'index')->name('departments.index');
            });
            Route::controller(PositionController::class)->group(function () {
                Route::get('positions', 'index')->name('positions.index');
            });

            // Holidays routes
            Route::apiResource('holidays', HolidayController::class)
                ->middleware('role:owner|admin|hr');

            // Shifts routes
            Route::apiResource('shifts', ShiftController::class)
                ->middleware('role:owner|admin|hr');

            // Reports routes
            Route::controller(ReportController::class)->prefix('reports')->name('reports.')
                ->middleware('role:owner|admin|hr|payroll')
                ->group(function () {
                Route::get('payroll-summary', 'payrollSummary')->name('payroll-summary');
                Route::get('tax-report', 'taxReport')->name('tax-report');
                Route::get('contribution-report', 'contributionReport')->name('contribution-report');
                Route::get('employees/{employeeUuid}/ledger', 'employeeLedger')->name('employee-ledger');
            });

            // Activity Logs routes
            Route::apiResource('activity-logs', ActivityLogController::class)->only(['index', 'show']);

            // Billing routes
            Route::controller(BillingController::class)->prefix('billing')->name('billing.')->group(function () {
                Route::get('plans', 'plans')->name('plans');
                Route::post('subscribe', 'subscribe')->middleware('role:owner|admin')->name('subscribe');
                Route::get('subscription', 'subscription')->name('subscription');
                Route::get('current-subscription', 'currentSubscription')->name('current-subscription');
                Route::get('payments', 'payments')->name('payments');
                Route::get('status', 'status')->name('status');
                Route::post('cancel', 'cancel')->middleware('role:owner|admin')->name('cancel');
                Route::post('refund', 'refund')->middleware('role:owner|admin')->name('refund');
            });

            // Payroll routes
            Route::controller(PayrollController::class)->prefix('payroll-runs')->name('payroll-runs.')
                ->middleware('role:owner|admin|payroll')
                ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::get('/{payrollRunUuid}', 'showPayrollRun')->name('show');
                Route::get('/{payrollRunUuid}/payrolls', 'getPayrolls')->name('payrolls');
                Route::get('/{payrollRunUuid}/export-excel', 'exportExcel')->name('export-excel');
                Route::post('/{payrollRunUuid}/generate', 'generatePayroll')->name('generate');
                Route::post('/{payrollRunUuid}/finalize', 'finalize')->name('finalize');
            });
            Route::controller(PayrollController::class)->middleware('role:owner|admin|payroll')->group(function () {
                Route::get('payrolls/{payrollUuid}', 'show')->name('payrolls.show');
            });

            // Attendance routes
            Route::controller(AttendanceController::class)->prefix('attendance')->name('attendance.')->group(function () {
                Route::get('/summary', 'summary')->name('summary');
            });
            Route::controller(AttendanceLogController::class)->prefix('attendance')->name('attendance.')->group(function () {
                Route::post('/logs/import', 'import')->name('logs.import');
            });
            Route::apiResource('attendance/logs', AttendanceLogController::class)->only(['index', 'store', 'destroy'])->names('attendance.logs');
            Route::controller(AttendanceCorrectionRequestController::class)->prefix('attendance')->name('attendance.')->group(function () {
                Route::post('/correction-request', 'store')->name('correction-request');
            });
            Route::apiResource('attendances', AttendanceController::class)->except(['store', 'update']);

            // Deduction routes
            Route::apiResource('deductions', DeductionController::class)
                ->middleware('role:owner|admin|payroll');

            // Employee Allowance routes
            Route::apiResource('employee-allowances', EmployeeAllowanceController::class)
                ->middleware('role:owner|admin|hr|payroll');

            // Leave Request routes
            Route::controller(LeaveRequestController::class)->prefix('leave-requests')->name('leave-requests.')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::get('/{leaveRequest}', 'show')->name('show');
                Route::post('/{leaveRequest}/approve', 'approve')
                    ->middleware('role:owner|admin|hr')
                    ->name('approve');
                Route::post('/{leaveRequest}/reject', 'reject')
                    ->middleware('role:owner|admin|hr')
                    ->name('reject');
                Route::delete('/{leaveRequest}', 'destroy')->name('destroy');
            });

            // Loan routes
            Route::controller(LoanController::class)->prefix('loans')->name('loans.')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->middleware('role:owner|admin|hr|payroll')->name('store');
                Route::get('/{loan}', 'show')->name('show');
                Route::put('/{loan}', 'update')->middleware('role:owner|admin|hr|payroll')->name('update');
                Route::delete('/{loan}', 'destroy')->middleware('role:owner|admin|hr|payroll')->name('destroy');
                Route::get('/{loan}/payments', 'payments')->name('payments');
            });

            // Owner/Admin-only routes for salary, contribution, and employee assignment management
            Route::middleware('role:owner|admin|payroll')->group(function () {
                // Salary routes
                Route::controller(SalaryController::class)->prefix('salaries')->name('salaries.')->group(function () {
                    Route::get('/', 'index')->name('index');
                    Route::post('/', 'store')->name('store');
                    Route::get('/{salary}', 'show')->name('show');
                    Route::put('/{salary}', 'update')->name('update');
                    Route::delete('/{salary}', 'destroy')->name('destroy');
                });
                // Employee salary history
                Route::controller(SalaryController::class)->group(function () {
                    Route::get('employees/{employeeUuid}/salaries', 'employeeSalaries')->name('employees.salaries');
                });
                // Contribution routes
                Route::controller(ContributionController::class)->prefix('contributions')->name('contributions.')->group(function () {
                    Route::get('/', 'index')->name('index');
                    Route::post('/', 'store')->name('store');
                    Route::get('/{contribution}', 'show')->name('show');
                    Route::put('/{contribution}', 'update')->name('update');
                    Route::delete('/{contribution}', 'destroy')->name('destroy');
                });
                // Employee deduction assignment routes
                Route::controller(EmployeeDeductionController::class)->prefix('employees/{employeeUuid}/deductions')->name('employees.deductions.')->group(function () {
                    Route::get('/', 'index')->name('index');
                    Route::post('/', 'store')->name('store');
                    Route::delete('/{deductionUuid}', 'destroy')->name('destroy');
                });
                // Employee contribution assignment routes
                Route::controller(EmployeeContributionController::class)->prefix('employees/{employeeUuid}/contributions')->name('employees.contributions.')->group(function () {
                    Route::get('/', 'index')->name('index');
                    Route::post('/', 'store')->name('store');
                    Route::delete('/{contributionUuid}', 'destroy')->name('destroy');
                });
                // Admin attendance routes
                Route::controller(AttendanceFixController::class)->prefix('attendance')->name('attendance.')->group(function () {
                    Route::post('/{attendance}/fix', 'fix')->name('fix');
                });
                Route::controller(AttendanceResolveController::class)->prefix('attendance')->name('attendance.')->group(function () {
                    Route::post('/{attendance}/resolve', 'resolve')->name('resolve');
                });
                Route::controller(AttendanceManageController::class)->prefix('attendance')->name('attendance.')->group(function () {
                    Route::post('/recalculate', 'recalculate')->name('recalculate');
                    Route::post('/approve', 'approve')->name('approve');
                    Route::post('/mark-incomplete', 'markIncomplete')->name('mark-incomplete');
                    Route::post('/lock', 'lock')->name('lock');
                    Route::put('/logs/{attendanceLog}', 'updateLog')->name('logs.update');
                });
                // Attendance Settings routes (admin only)
                Route::controller(AttendanceSettingsController::class)->prefix('attendance-settings')->name('attendance-settings.')->group(function () {
                    Route::get('/', 'show')->name('show');
                    Route::put('/', 'update')->name('update');
                });
            });
        }); // End active.company middleware group
    }); // End auth:sanctum middleware group
});
