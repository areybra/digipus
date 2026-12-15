<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Authenticate with an email address or a member code (NISN/NIP).
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->validated();
        $identifier = $credentials['login'];

        $user = User::query()
            ->whereRaw('lower(email) = ?', [mb_strtolower($identifier)])
            ->orWhere('member_code', $identifier)
            ->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'login' => 'Email/NISN/NIP atau kata sandi tidak sesuai.',
            ]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'login' => 'Akun ini dinonaktifkan. Hubungi administrator perpustakaan.',
            ]);
        }

        Auth::login($user, (bool) ($credentials['remember'] ?? false));
        $request->session()->regenerate();

        return redirect()->to($this->dashboardUrl($user));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->to('/login')->with('status', 'Anda telah keluar dari akun.');
    }

    private function dashboardUrl(User $user): string
    {
        return match (true) {
            $user->isStudent() => '/student/dashboard',
            $user->isLibrarian() => '/librarian/dashboard',
            default => '/admin/dashboard',
        };
    }
}
