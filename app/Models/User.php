<?php

namespace App\Models;

use App\Enums\LoanStatus;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'member_code',
        'name',
        'email',
        'password',
        'role',
        'class_or_department',
        'is_active',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    public function fines(): HasMany
    {
        return $this->hasMany(Fine::class);
    }

    /** Loans that still count against the borrow quota. */
    public function activeLoans(): HasMany
    {
        return $this->loans()->whereIn('status', LoanStatus::openValues());
    }

    public function overdueLoans(): HasMany
    {
        return $this->loans()->where('status', LoanStatus::Overdue->value);
    }

    public function unpaidFines(): HasMany
    {
        return $this->fines()->where('is_paid', false);
    }

    public function activeLoansCount(): int
    {
        return $this->activeLoans()->count();
    }

    public function hasOverdueLoans(): bool
    {
        return $this->overdueLoans()->exists();
    }

    public function hasUnpaidFines(): bool
    {
        return $this->unpaidFines()->exists();
    }

    public function hasRole(UserRole ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isStudent(): bool
    {
        return $this->role === UserRole::Student;
    }

    public function isLibrarian(): bool
    {
        return $this->role === UserRole::Librarian;
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    /** Staff may perform circulation/catalog operations. */
    public function isStaff(): bool
    {
        return $this->hasRole(UserRole::Librarian, UserRole::Admin);
    }
}
