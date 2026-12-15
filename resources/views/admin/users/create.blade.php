@extends('layouts.app')

@section('title', 'Tambah Pengguna')

@section('content')
    <div class="max-w-3xl space-y-5">
        <div>
            <h1 class="text-xl font-semibold text-slate-900">Tambah pengguna</h1>
            <p class="mt-1 text-sm text-slate-500">Buat akun pustakawan, kepala perpustakaan, atau siswa.</p>
        </div>

        <x-card>
            <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-5">
                @csrf

                @include('admin.users._form', ['user' => $user, 'roles' => $roles])

                <div class="flex items-center gap-2 border-t border-slate-100 pt-4">
                    <x-button type="submit">Simpan akun</x-button>
                    <a href="{{ route('admin.users.index') }}"
                       class="rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-100">Batal</a>
                </div>
            </form>
        </x-card>
    </div>
@endsection
