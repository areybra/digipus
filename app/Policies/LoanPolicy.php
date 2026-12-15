<?php

namespace App\Policies;

use App\Models\Loan;
use App\Models\User;

class LoanPolicy
{
    /** Staff see every loan; students only their own. */
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Loan $loan): bool
    {
        return $user->isStaff() || $loan->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isStudent() || $user->isStaff();
    }

    public function renew(User $user, Loan $loan): bool
    {
        return $loan->user_id === $user->id;
    }

    /** A student may close their own loan at any time, early or late. */
    public function return(User $user, Loan $loan): bool
    {
        return $loan->user_id === $user->id;
    }

    /** Approve / reject / process returns. */
    public function process(User $user, Loan $loan): bool
    {
        return $user->isStaff();
    }

    public function delete(User $user, Loan $loan): bool
    {
        return $user->isAdmin();
    }
}
