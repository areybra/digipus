@extends('layouts.app')

@section('title', 'Sirkulasi Cepat')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold text-slate-900">Sirkulasi Cepat</h1>
                <p class="text-sm text-slate-600">
                    Scan atau ketik kode, lalu konfirmasi. Jatuh tempo otomatis {{ $settings->loan_duration_days }} hari sejak dipinjam.
                </p>
            </div>
            <a href="{{ url('/librarian/dashboard') }}" class="text-sm font-semibold text-emerald-700 hover:text-emerald-800">
                Kembali ke dashboard
            </a>
        </div>

        <div class="grid gap-5 lg:grid-cols-2">
            <x-card title="Peminjaman Langsung" description="Masukkan NISN siswa dan kode eksemplar.">
                <form method="POST" action="{{ url('/librarian/circulation/borrow') }}"
                      data-lookup-member="{{ url('/librarian/circulation/lookup-member') }}"
                      data-lookup-copy="{{ url('/librarian/circulation/lookup-copy') }}"
                      class="space-y-4">
                    @csrf

                    <div>
                        <x-input label="NISN / Kode Anggota" name="member_code" data-member-input
                                 autofocus required autocomplete="off" placeholder="Contoh: NISN000123" />
                        <div data-member-panel hidden role="status" aria-live="polite"
                             class="mt-3 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700"></div>
                    </div>

                    <div>
                        <x-input label="Kode Eksemplar" name="copy_code" data-copy-input
                                 required autocomplete="off" placeholder="Contoh: BK-2026-0001" />
                        <div data-copy-panel hidden role="status" aria-live="polite"
                             class="mt-3 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700"></div>
                    </div>

                    <x-button variant="primary" type="submit">Proses Pinjam</x-button>
                </form>
            </x-card>

            <x-card title="Pengembalian Cepat" description="Scan kode eksemplar yang dikembalikan.">
                <form method="POST" action="{{ url('/librarian/circulation/return') }}"
                      data-lookup-copy="{{ url('/librarian/circulation/lookup-copy') }}"
                      class="space-y-4">
                    @csrf

                    <div>
                        <x-input label="Kode Eksemplar" name="copy_code" data-copy-input
                                 required autocomplete="off" placeholder="Contoh: BK-2026-0001" />
                        <div data-copy-panel hidden role="status" aria-live="polite"
                             class="mt-3 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700"></div>
                    </div>

                    <label class="flex items-start gap-2 text-sm text-slate-700">
                        <input type="checkbox" name="fine_paid" value="1"
                               class="mt-0.5 h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                        <span>
                            Denda sudah dibayar
                            <span class="block text-xs text-slate-500">Centang hanya jika siswa melunasi denda saat pengembalian.</span>
                        </span>
                    </label>

                    <x-button variant="primary" type="submit">Konfirmasi Pengembalian</x-button>
                </form>
            </x-card>
        </div>

        <x-card title="Pinjaman Aktif Terbaru" description="Lima pinjaman terakhir yang masih berjalan.">
            @if ($recentLoans->isEmpty())
                <x-empty title="Belum ada pinjaman aktif" description="Pinjaman yang diproses akan muncul di sini." />
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($recentLoans as $loan)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-2.5">
                            <div>
                                <p class="text-sm font-medium text-slate-900">
                                    {{ $loan->bookCopy?->book?->title ?? '-' }}
                                    <span class="font-normal text-slate-500">&middot; {{ $loan->bookCopy?->copy_code }}</span>
                                </p>
                                <p class="text-xs text-slate-500">
                                    {{ $loan->user?->name }} &middot; jatuh tempo {{ $loan->due_date?->format('d/m/Y') ?? '-' }}
                                </p>
                            </div>
                            <x-badge :color="$loan->isOverdue() ? 'rose' : 'blue'">
                                {{ $loan->isOverdue() ? 'Terlambat '.$loan->daysOverdue().' hari' : $loan->status->label() }}
                            </x-badge>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>
    </div>

    <script>
        (() => {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

            const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;',
            }[char]));

            const rupiah = (value) => 'Rp ' + Number(value ?? 0).toLocaleString('id-ID');

            async function lookup(url, payload) {
                try {
                    const response = await fetch(url, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrf,
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify(payload),
                    });

                    if (! response.ok) {
                        return { found: false, message: 'Data tidak dapat dimuat. Periksa kembali kode yang dimasukkan.' };
                    }

                    return await response.json();
                } catch (error) {
                    return { found: false, message: 'Koneksi gagal. Periksa jaringan lalu coba lagi.' };
                }
            }

            function show(panel, tone, html) {
                if (! panel) {
                    return;
                }

                const tones = {
                    emerald: 'border-emerald-200 bg-emerald-50 text-emerald-900',
                    amber: 'border-amber-200 bg-amber-50 text-amber-900',
                    rose: 'border-rose-200 bg-rose-50 text-rose-900',
                    slate: 'border-slate-200 bg-slate-50 text-slate-700',
                };

                panel.className = 'mt-3 rounded-lg border px-3 py-2 text-sm ' + (tones[tone] ?? tones.slate);
                panel.innerHTML = html;
                panel.hidden = false;
            }

            function hide(panel) {
                if (! panel) {
                    return;
                }

                panel.hidden = true;
                panel.textContent = '';
            }

            function memberHtml(data) {
                if (! data.found) {
                    return '<p class="font-semibold">Anggota tidak ditemukan</p><p>' + escapeHtml(data.message) + '</p>';
                }

                const reasons = (data.reasons ?? []).map((reason) => '<li>' + escapeHtml(reason) + '</li>').join('');

                return [
                    '<p class="font-semibold">' + escapeHtml(data.name) + ' &middot; ' + escapeHtml(data.member_code) + '</p>',
                    '<p>' + escapeHtml(data.class_or_department ?? 'Tanpa kelas') + '</p>',
                    '<p class="mt-1">Kuota: ' + escapeHtml(data.quota_used) + ' / ' + escapeHtml(data.quota_max) +
                        ' buku &middot; sisa ' + escapeHtml(data.quota_remaining) + '</p>',
                    '<p class="mt-1 font-semibold">' + (data.eligible ? 'Layak pinjam' : 'Tidak layak pinjam') + '</p>',
                    reasons ? '<ul class="mt-1 list-inside list-disc">' + reasons + '</ul>' : '',
                ].join('');
            }

            function copyHtml(data) {
                if (! data.found) {
                    return '<p class="font-semibold">Eksemplar tidak ditemukan</p><p>' + escapeHtml(data.message) + '</p>';
                }

                const lines = [
                    '<p class="font-semibold">' + escapeHtml(data.title ?? '-') + '</p>',
                    '<p>' + escapeHtml(data.author ?? '') + ' &middot; Kode ' + escapeHtml(data.copy_code) +
                        (data.shelf_location ? ' &middot; ' + escapeHtml(data.shelf_location) : '') + '</p>',
                ];

                if (data.available) {
                    lines.push('<p class="mt-1">' + escapeHtml(data.status_label) + ' &middot; perkiraan jatuh tempo ' +
                        escapeHtml(data.due_date_estimate) + '</p>');
                } else if (data.loan) {
                    lines.push('<p class="mt-1">Dipinjam oleh <span class="font-semibold">' + escapeHtml(data.loan.borrower) +
                        '</span> (' + escapeHtml(data.loan.member_code) + ') &middot; jatuh tempo ' + escapeHtml(data.loan.due_date) + '</p>');

                    if (data.loan.days_overdue > 0) {
                        lines.push('<p class="mt-1 font-semibold">Terlambat ' + escapeHtml(data.loan.days_overdue) +
                            ' hari &middot; perkiraan denda ' + rupiah(data.loan.fine_estimate) + '</p>');
                    } else {
                        lines.push('<p class="mt-1">Belum melewati jatuh tempo.</p>');
                    }
                } else {
                    lines.push('<p class="mt-1">Status: ' + escapeHtml(data.status_label) + '</p>');
                }

                return lines.join('');
            }

            function toneForCopy(data) {
                if (! data.found) {
                    return 'rose';
                }

                if (data.available) {
                    return 'emerald';
                }

                return data.loan && data.loan.days_overdue > 0 ? 'rose' : 'amber';
            }

            document.querySelectorAll('[data-member-input]').forEach((input) => {
                const form = input.closest('form');
                const panel = form?.querySelector('[data-member-panel]');
                const url = form?.dataset.lookupMember;

                const run = async () => {
                    const code = input.value.trim();

                    if (! code) {
                        hide(panel);
                        return;
                    }

                    const data = await lookup(url, { member_code: code });
                    show(panel, data.found && data.eligible ? 'emerald' : 'rose', memberHtml(data));
                };

                input.addEventListener('change', run);
                input.addEventListener('keydown', (event) => {
                    if (event.key === 'Enter') {
                        event.preventDefault();
                        run();
                    }
                });
            });

            document.querySelectorAll('[data-copy-input]').forEach((input) => {
                const form = input.closest('form');
                const panel = form?.querySelector('[data-copy-panel]');
                const url = form?.dataset.lookupCopy;

                input.addEventListener('change', async () => {
                    const code = input.value.trim();

                    if (! code) {
                        hide(panel);
                        return;
                    }

                    const data = await lookup(url, { copy_code: code });
                    show(panel, toneForCopy(data), copyHtml(data));
                });
            });
        })();
    </script>
@endsection
