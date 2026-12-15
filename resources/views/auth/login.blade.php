@extends('auth.layout')

@section('title', 'Masuk - Perpustakaan Digital')

@section('content')
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xl shadow-slate-900/5 sm:p-8">
        <div class="flex items-center gap-3">
            <span class="grid h-11 w-11 place-items-center rounded-xl bg-gradient-to-br from-emerald-500 to-emerald-700 font-bold text-white shadow-sm shadow-emerald-900/20">P</span>
            <div>
                <p class="text-sm font-semibold text-slate-900">Perpustakaan Digital Sekolah</p>
                <p class="text-xs text-slate-500">Sistem informasi perpustakaan</p>
            </div>
        </div>

        <h1 class="mt-6 text-xl font-semibold tracking-tight text-slate-900">Masuk ke perpustakaan</h1>
        <p class="mt-1 text-sm text-slate-500">Gunakan email atau NISN/NIP yang terdaftar pada akun Anda.</p>

        <form method="POST" action="{{ url('/login') }}" class="mt-5 space-y-4">
            @csrf

            <x-input label="Email atau NISN/NIP" name="login" type="text" autocomplete="username" required autofocus />
            <x-input label="Kata sandi" name="password" type="password" autocomplete="current-password" required />

            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="remember" value="1" @checked(old('remember'))
                    class="h-4 w-4 rounded border-slate-300 text-emerald-700 focus:ring-emerald-500">
                Ingat saya di perangkat ini
            </label>

            <x-button type="submit" class="w-full">Masuk</x-button>
        </form>
    </div>

    <p class="mt-4 text-center text-sm text-slate-500">Hubungi pustakawan bila akun Anda belum aktif.</p>
@endsection
