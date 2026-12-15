# E-Library Build — Multi-Agent Work Plan & Shared Contract

> **For agentic workers:** This document is the shared contract for parallel agents. Read your role section and the Shared Contract. Do not edit files outside your ownership.

**Goal:** Build the school digital library (Laravel) described by the three specs in the project root.

**Architecture:** Laravel 12 modular monolith — MVC + Service Layer. Business rules (quota, overdue, fines, renewal) live in `App\Services`. Blade + Tailwind UI reuses shared layout/components.

**Tech Stack:** PHP 8.5 (portable), Laravel 12.77, SQLite (dev/test), Blade, Tailwind (CDN fallback / Vite), PHPUnit.

**Specs:**
- `product_requirements_document_prd.md`
- `system_architecture_documentation.md`
- `ui_ux_design_workflow_specification.md`

## Global Constraints

- Run commands through the portable launcher: `./bin/php artisan ...` (never system `php`).
- Tests: `./bin/php artisan test --filter=<YourTestClass>`; must pass before you finish.
- Do **not** edit: `composer.json`, `bootstrap/app.php`, `routes/web.php`, `app/Enums/*`, `app/Models/*`, `database/migrations/*`, `database/factories/*`, `database/seeders/*`, `app/Policies/*`, `resources/views/layouts/*`, `resources/views/components/*`.
- If a shared file truly must change, **do not change it** — describe the needed change in your final summary.
- Only touch files in your ownership list (below). Create new files freely inside your folders.
- All user-facing copy is Indonesian. Follow the badge color conventions from the UI spec (use `<x-badge color="...">`).
- Use `DB::transaction` + `lockForUpdate()` for circulation mutations.
- Throw `Illuminate\Validation\ValidationException::withMessages([...])` for business-rule rejections so the UI can show the message.

## Shared Contract (already implemented — use, do not edit)

### Enums (`app/Enums`)
- `UserRole`: `Student='student'`, `Librarian='librarian'`, `Admin='admin'`; `label()`.
- `CopyStatus`: `Available`, `Borrowed`, `Maintenance`, `Lost`; `label()`, `badgeClasses()`.
- `LoanStatus`: `Pending`, `Active`, `Overdue`, `Returned`, `Rejected`; `label()`, `badgeClasses()`, `isOpen()`, static `openValues()`.

### Models
- `User`: casts `role`→UserRole, `is_active`→bool. `isStudent()`, `isLibrarian()`, `isAdmin()`, `isStaff()`; `loans()`, `activeLoans()`, `activeLoansCount()`, `overdueLoans()`, `hasOverdueLoans()`, `fines()`, `unpaidFines()`, `hasUnpaidFines()`.
- `LibrarySetting::current()` → single policy row (`max_active_loans`, `loan_duration_days`, `renewal_duration_days`, `max_renewals`, `fine_per_day`).
- `Book`: `category()`, `copies()`, `availableCopies()`, `availableCopiesCount()`, `totalCopiesCount()`, `hasEbook()`. `Category` binds by `slug`.
- `BookCopy`: casts `status`→CopyStatus; `book()`, `loans()`, `activeLoan()`, `isAvailable()`.
- `Loan`: casts `status`→LoanStatus, `due_date`→date; `user()`, `bookCopy()`, `processedBy()`, `fine()`, scope `open()`, `isOpen()`, `isOverdue($on=null)`, `daysOverdue()`, `daysUntilDue()`, `canBeRenewed(LibrarySetting,$on=null)`.
- `Fine`: casts `is_paid`→bool, `paid_at`→datetime, `amount`→decimal; `loan()`, `user()`, `isUnpaid()`.

### Auth / security
- Middleware alias `role` → `EnsureUserHasRole` (active user, role whitelist). Usage: `->middleware(['auth','role:librarian,admin'])`.
- Policies: `BookPolicy` (browse all; mutate staff), `LoanPolicy` (`view`, `renew` owner, `process` staff), `UserPolicy` (`create/update` admin, `viewAny` staff).
- `auth` middleware is Laravel built-in. Login uses **email OR member_code**.

### Layout / components
- `@extends('layouts.app')`, `@section('title', '...')`, `@section('content')`.
- `<x-badge color="emerald|amber|blue|rose|slate">`, `<x-card title description>`, `<x-stat label value hint tone>`, `<x-button variant="primary|secondary|danger|ghost" type="...">`, `<x-input label name type>`, `<x-empty title description>`.
- Cross-module links: use `url('/path')` (never `route()` for routes you do not own).

### Route files (owned per agent; registered by `routes/web.php`)
`routes/auth.php` (Auth), `routes/catalog.php` (Catalog), `routes/circulation.php` + `routes/console.php` (Circulation), `routes/reports.php` (Finance).

---

## Ownership Matrix

| Agent | Owns |
|---|---|
| **A — Auth & Accounts** | `routes/auth.php`; `app/Http/Controllers/Auth/*`, `app/Http/Controllers/Admin/UserController.php`, `app/Http/Controllers/Admin/SettingController.php`, `app/Http/Controllers/Librarian/MemberController.php`; `app/Http/Requests/Auth/*`, `app/Http/Requests/Admin/*`; `resources/views/auth/*`, `resources/views/admin/users/*`, `resources/views/admin/settings/*`, `resources/views/librarian/members/*`; `tests/Feature/Auth/*`, `tests/Feature/Admin/AccountTest.php` |
| **B — Catalog & Copies** | `routes/catalog.php`; `app/Http/Controllers/Student/CatalogController.php`, `app/Http/Controllers/Librarian/BookController.php`, `app/Http/Controllers/Librarian/BookCopyController.php`, `app/Http/Controllers/Librarian/CategoryController.php`; `app/Http/Requests/Catalog/*`, `app/Http/Requests/Librarian/*`; `resources/views/student/catalog/*`, `resources/views/librarian/books/*`, `resources/views/librarian/categories/*`; `tests/Feature/Catalog/*` |
| **C — Circulation** | `routes/circulation.php`, `routes/console.php`; `app/Services/LoanService.php`, `app/Services/ReturnService.php`; `app/Http/Controllers/Student/DashboardController.php`, `app/Http/Controllers/Student/LoanController.php`, `app/Http/Controllers/Librarian/DashboardController.php`, `app/Http/Controllers/Librarian/CirculationController.php`; `app/Console/Commands/CheckOverdueLoans.php`; `app/Http/Requests/Circulation/*`; `resources/views/student/dashboard.blade.php`, `resources/views/student/loans/*`, `resources/views/student/history.blade.php`, `resources/views/librarian/dashboard.blade.php`, `resources/views/librarian/circulation/*`; `tests/Feature/Circulation/*` |
| **D — Finance & Reports** | `routes/reports.php`; `app/Http/Controllers/Admin/DashboardController.php`, `app/Http/Controllers/Admin/ReportController.php`, `app/Http/Controllers/Librarian/FineController.php`; `app/Http/Requests/Admin/*`; `resources/views/admin/dashboard.blade.php`, `resources/views/admin/reports/*`, `resources/views/librarian/fines/*`; `tests/Feature/Reports/*` |

## Route Contract (names + URIs must match)

### Auth & Accounts (A)
- `GET /login` → `login` (view `auth.login`); `POST /login` → `login.store`; `POST /logout` → `logout`.
- Admin group `['auth','role:admin']` prefix `admin`:
  - `Route::resource('users', Admin\UserController::class)->except('show')` → names `admin.users.*`.
  - `GET /admin/settings` → `admin.settings.edit`; `PUT /admin/settings` → `admin.settings.update`.
- Staff group `['auth','role:librarian,admin']` prefix `librarian`:
  - `GET /librarian/members` → `librarian.members.index`.

### Catalog (B)
- Student group `['auth','role:student']`:
  - `GET /student/catalog` → `student.catalog.index` (filters: `q`, `category`, `availability=available`, `ebook=1`).
  - `GET /student/catalog/{book}` → `student.catalog.show`.
  - `GET /student/catalog/{book}/ebook` → `student.catalog.ebook` (auth; stream; 404 if no file).
- Staff group `['auth','role:librarian,admin']` prefix `librarian`:
  - `Route::resource('books', Librarian\BookController::class)` → `librarian.books.*`.
  - `Route::resource('categories', Librarian\CategoryController::class)->except('show')` → `librarian.categories.*` (category binds by slug).
  - `POST /librarian/books/{book}/copies` → `librarian.books.copies.store`.
  - `PATCH /librarian/copies/{copy}` → `librarian.copies.update`; `DELETE /librarian/copies/{copy}` → `librarian.copies.destroy`.

### Circulation (C)
- Student group `['auth','role:student']`:
  - `GET /student/dashboard` → `student.dashboard`.
  - `GET /student/loans` → `student.loans.index`; `POST /student/loans` → `student.loans.store` (body `book_copy_id`); `POST /student/loans/{loan}/renew` → `student.loans.renew`.
  - `GET /student/history` → `student.history`.
- Staff group `['auth','role:librarian,admin']` prefix `librarian`:
  - `GET /librarian/dashboard` → `librarian.dashboard`.
  - `GET /librarian/circulation` → `librarian.circulation.index`.
  - `POST /librarian/circulation/lookup-member` → `librarian.circulation.lookupMember` (JSON).
  - `POST /librarian/circulation/lookup-copy` → `librarian.circulation.lookupCopy` (JSON).
  - `POST /librarian/circulation/borrow` → `librarian.circulation.borrow` (fields `member_code`, `copy_code`).
  - `POST /librarian/circulation/return` → `librarian.circulation.return` (fields `copy_code`, optional `fine_paid`).
  - `POST /librarian/loans/{loan}/approve` → `librarian.loans.approve`; `POST /librarian/loans/{loan}/reject` → `librarian.loans.reject`.

### Finance & Reports (D)
- Admin group `['auth','role:admin']`:
  - `GET /admin/dashboard` → `admin.dashboard`.
  - `GET /admin/reports` → `admin.reports.index` (filters `from`, `to`).
  - `GET /admin/reports/export` → `admin.reports.export` (`type=loans|fines|overdue`, respects date range; CSV download).
- Staff group `['auth','role:librarian,admin']` prefix `librarian`:
  - `GET /librarian/fines` → `librarian.fines.index`.
  - `POST /librarian/fines/{fine}/pay` → `librarian.fines.pay`.

## Service Contract (C implements; others may call)

```php
namespace App\Services;

class LoanService {
    public function request(User $student, BookCopy $copy, ?string $notes = null): Loan; // pending
    public function borrow(User $student, BookCopy $copy, User $staff, ?string $notes = null): Loan; // active directly
    public function approve(Loan $loan, User $staff): Loan; // pending -> active
    public function reject(Loan $loan, User $staff, ?string $reason = null): Loan;
    public function renew(Loan $loan): Loan; // extends due_date, increments renewal_count
}
class ReturnService {
    public function processReturn(Loan $loan, User $staff, bool $finePaid = false): Loan;
}
```
Rules: borrow/request blocked when inactive, quota full (`>= max_active_loans`), has overdue, has unpaid fine, or copy not available. Due date = `borrowed_at + loan_duration_days`. Renewal: active, not overdue, `renewal_count < max_renewals`, no pending request for the same copy/book; extends `due_date += renewal_duration_days`. Return: set returned, copy available, create `Fine` when `daysOverdue > 0` (`days * fine_per_day`), mark paid when `$finePaid`.

## Review Focus (uncovered inputs to pin with tests)

1. Borrowing blocked when the student is inactive (not just quota/overdue).
2. Double-borrow race on the same copy (`lockForUpdate`; second attempt fails cleanly).
3. Renewal rejected for an overdue loan and for a loan at `max_renewals`.
4. Return on time creates **no** fine; return late creates exactly one fine of `days * fine_per_day`.
5. Catalog search returns only matching title/author/ISBN and respects the availability filter.

---

## Execution

Foundation is complete and green. Dispatch agents A–D in parallel. Each agent: load its skills, implement its vertical with tests, run its tests until green, then return a summary (files + test output + any shared-file change requests). The integrator reviews conflicts and runs the full suite.
