<?php

namespace App\Http\Controllers\Librarian;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MemberController extends Controller
{
    /** Read-only roster of students with their current circulation standing. */
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        $members = User::query()
            ->where('role', UserRole::Student->value)
            ->when($q !== '', function ($query) use ($q) {
                $term = '%'.$q.'%';

                $query->where(fn ($inner) => $inner
                    ->where('name', 'like', $term)
                    ->orWhere('member_code', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('class_or_department', 'like', $term));
            })
            ->withCount(['activeLoans', 'overdueLoans'])
            ->withSum(['unpaidFines as unpaid_fines_total'], 'amount')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('librarian.members.index', [
            'members' => $members,
            'q' => $q,
        ]);
    }
}
