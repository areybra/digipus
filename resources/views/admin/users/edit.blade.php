@extends('layouts.app')

@section('title', 'Ubah Akun')

@section('content')
    <div class="max-w-3xl space-y-5">
        <div>
            <h1 class="text-xl font-semibold text-slate-900">Ubah akun</h1>
            <p class="mt-1 text-sm text-slate-500">Perbarui profil, role, atau status akses {{ $user->name }}.</p>
        </div>

        <x-card>
            <form method="POST" action="{{ route('admin.users.update', $user) }}" class="space-y-5">
                @csrf
                @method('PUT')

                @include('admin.users._form', ['user' => $user, 'roles' => $roles])

                <div class="flex items-center gap-2 border-t border-slate-100 pt-4">
                    <x-button type="submit">Simpan perubahan</x-button>
                    <a href="{{ route('admin.users.index') }}"
                       class="rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-100">Batal</a>
                </div>
            </form>
        </x-card>
    </div>
@endsection
