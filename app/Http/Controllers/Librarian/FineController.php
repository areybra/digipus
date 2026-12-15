<?php

namespace App\Http\Controllers\Librarian;

use App\Http\Controllers\Controller;
use App\Models\Fine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class FineController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->string('status')->toString();
        $search = trim($request->string('q')->toString());

        $fines = Fine::query()
            ->with([
                'user:id,name,member_code,class_or_department',
                'loan:id,book_copy_id,due_date',
                'loan.bookCopy:id,book_id,copy_code',
                'loan.bookCopy.book:id,title',
            ])
            ->when($status === 'unpaid', fn ($query) => $query->where('is_paid', false))
            ->when($status === 'paid', fn ($query) => $query->where('is_paid', true))
            ->when($search !== '', fn ($query) => $query->whereHas('user', fn ($user) => $user
                ->where('member_code', 'like', '%'.$search.'%')
                ->orWhere('name', 'like', '%'.$search.'%')))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('librarian.fines.index', [
            'fines' => $fines,
            'status' => $status,
            'search' => $search,
        ]);
    }

    public function pay(Fine $fine): RedirectResponse
    {
        $alreadyPaid = DB::transaction(function () use ($fine): bool {
            $locked = Fine::query()->lockForUpdate()->findOrFail($fine->id);

            if ($locked->is_paid) {
                return true;
            }

            $locked->update([
                'is_paid' => true,
                'paid_at' => now(),
            ]);

            return false;
        });

        return back()->with(
            'status',
            $alreadyPaid
                ? 'Denda ini sudah ditandai lunas sebelumnya.'
                : 'Denda berhasil ditandai lunas.',
        );
    }
}
