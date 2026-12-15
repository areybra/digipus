<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $q = trim((string) $request->query('q', ''));
        $role = (string) $request->query('role', '');
        $status = (string) $request->query('status', '');

        $users = User::query()
            ->when($q !== '', function ($query) use ($q) {
                $term = '%'.$q.'%';

                $query->where(fn ($inner) => $inner
                    ->where('name', 'like', $term)
                    ->orWhere('member_code', 'like', $term)
                    ->orWhere('email', 'like', $term));
            })
            ->when(in_array($role, UserRole::values(), true), fn ($query) => $query->where('role', $role))
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'roles' => UserRole::cases(),
            'q' => $q,
            'role' => $role,
            'status' => $status,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('admin.users.create', [
            'user' => new User(['role' => UserRole::Student, 'is_active' => true]),
            'roles' => UserRole::cases(),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);

        $user = User::query()->create($data);

        return redirect()
            ->route('admin.users.index')
            ->with('status', "Akun {$user->name} berhasil dibuat.");
    }

    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        return view('admin.users.edit', [
            'user' => $user,
            'roles' => UserRole::cases(),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $data = $request->validated();

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $isSelf = $request->user()->is($user);
        $data['is_active'] = $isSelf ? true : $request->boolean('is_active');

        $user->update($data);

        return redirect()
            ->route('admin.users.index')
            ->with('status', "Data akun {$user->name} diperbarui.");
    }

    /** Deactivate an account. Accounts are never deleted, so loan history stays intact. */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->authorize('delete', $user);

        $user->update(['is_active' => false]);

        return redirect()
            ->back()
            ->with('status', "Akun {$user->name} dinonaktifkan.");
    }

    public function activate(User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $user->update(['is_active' => true]);

        return redirect()
            ->back()
            ->with('status', "Akun {$user->name} diaktifkan kembali.");
    }
}
