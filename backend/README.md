# Payroll Platform API

Secure, feature-based Laravel API for payroll and workforce management.

This project is a sample backend implementation demonstrating how I structure and operate a Laravel application with authentication, company-scoped data, payroll workflows, and payment processing.

## Highlights

- Laravel 12 and PHP 8.2+
- PostgreSQL as the application database
- REST API under `/api/v1`
- Sanctum authentication with registration, login, email verification, password reset, and logout
- Role and permission management with company-level access control
- Two-factor authentication and protected account actions
- Company, employee, attendance, leave, holiday, shift, loan, salary, deduction, contribution, and payroll features
- PayMongo checkout, webhook signature verification, timestamp tolerance, refunds, and payment status handling
- Idempotent payment initiation and duplicate webhook protection
- Activity logs and payment audit trails
- Queue-ready invitation and payroll jobs
- Feature-based backend organization for easier maintenance and testing

## Feature structure

Application code is grouped by business capability under `app/Features`:

```text
app/Features/
├── Auth/
├── Attendance/
├── Billing/
├── Company/
├── Employee/
├── Payroll/
├── Leave/
├── Loan/
└── ...
```

Each feature can contain its own controllers, requests, resources, services, jobs, notifications, policies, and payment integrations. Shared framework concerns remain in the standard Laravel application directories.

## Security and payment design

- Sensitive routes use Sanctum authentication, email verification, throttling, and company-scope middleware.
- Payment webhooks validate the provider signature and timestamp before processing.
- Payment initiation supports idempotency keys to prevent duplicate checkouts.
- Webhook event IDs are recorded so retried events are safe to process.
- Payment changes are handled inside database transactions where appropriate.
- Refunds and webhook updates are recorded in activity logs for traceability.
- Secrets such as database credentials and payment keys are supplied through environment variables.

## Requirements

- PHP 8.2 or newer
- Composer
- PostgreSQL
- Node.js and npm
- Redis is recommended when running queues in a production-like environment

## Local setup

From the `backend` directory:

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Configure the PostgreSQL connection and application settings in `.env`, then run:

```bash
php artisan migrate --seed
npm install
npm run build
```

For local development:

```bash
composer run dev
```

The API is served by Laravel and the frontend development server runs through Vite. Set the PayMongo credentials in `.env` when testing checkout and webhook flows.

## Verification commands

```bash
php artisan route:list --path=api/v1
php artisan test
npm run type-check
npm run build-only
```

## API overview

The main API groups include:

- Authentication and account security
- Companies, departments, positions, and invitations
- Employees and employee profiles
- Attendance logs, corrections, settings, and review workflows
- Leave requests, holidays, and shifts
- Salaries, payroll runs, deductions, contributions, allowances, and loans
- Plans, subscriptions, payments, refunds, and PayMongo webhooks
- Activity logs and reports

This repository is provided as a sample project and is intended to demonstrate backend architecture, security practices, payment handling, and maintainable Laravel feature organization.
