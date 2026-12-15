@extends('layouts.app')

@section('title', 'Kebijakan Perpustakaan')

@section('content')
    <div class="max-w-3xl space-y-5">
        <div>
            <h1 class="text-xl font-semibold text-slate-900">Kebijakan perpustakaan</h1>
            <p class="mt-1 text-sm text-slate-500">Aturan ini dipakai sistem untuk kuota pinjam, jatuh tempo, perpanjangan, dan denda.</p>
        </div>

        <x-card title="Parameter sirkulasi" description="Perubahan berlaku untuk peminjaman dan pengembalian berikutnya.">
            <form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-5">
                @csrf
                @method('PUT')

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <x-input label="Maksimal buku aktif" name="max_active_loans" type="number" min="1"
                            :value="$settings->max_active_loans" required />
                        <p class="mt-1 text-xs text-slate-500">Jumlah buku yang boleh dipinjam satu siswa sekaligus.</p>
                    </div>

                    <div>
                        <x-input label="Durasi peminjaman (hari)" name="loan_duration_days" type="number" min="1"
                            :value="$settings->loan_duration_days" required />
                        <p class="mt-1 text-xs text-slate-500">Jatuh tempo dihitung dari tanggal pinjam ditambah durasi ini.</p>
                    </div>

                    <div>
                        <x-input label="Durasi perpanjangan (hari)" name="renewal_duration_days" type="number" min="0"
                            :value="$settings->renewal_duration_days" required />
                        <p class="mt-1 text-xs text-slate-500">Tambahan hari setiap kali pinjaman diperpanjang.</p>
                    </div>

                    <div>
                        <x-input label="Batas jumlah perpanjangan" name="max_renewals" type="number" min="0"
                            :value="$settings->max_renewals" required />
                        <p class="mt-1 text-xs text-slate-500">Isi 0 bila perpanjangan tidak diizinkan.</p>
                    </div>

                    <div>
                        <x-input label="Tarif denda harian (Rp)" name="fine_per_day" type="number" min="0" step="100"
                            :value="$settings->fine_per_day" required />
                        <p class="mt-1 text-xs text-slate-500">Denda dihitung dari hari terlambat dikali tarif ini.</p>
                    </div>
                </div>

                <div class="flex items-center gap-2 border-t border-slate-100 pt-4">
                    <x-button type="submit">Simpan kebijakan</x-button>
                    <a href="{{ url('/admin/dashboard') }}"
                       class="rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-100">Kembali</a>
                </div>
            </form>
        </x-card>
    </div>
@endsection
