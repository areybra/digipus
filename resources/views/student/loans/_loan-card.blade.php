@php
    use App\Enums\LoanStatus;

    $book = $loan->bookCopy?->book;
    $title = $book?->title ?? 'Eksemplar '.$loan->bookCopy?->copy_code;
    $isLate = $loan->status === LoanStatus::Overdue || $loan->isOverdue();
    $daysLeft = $loan->daysUntilDue();
    $daysLate = $loan->daysOverdue();

    $badgeColor = match ($loan->status) {
        LoanStatus::Pending => 'amber',
        LoanStatus::Active => 'blue',
        LoanStatus::Overdue => 'rose',
        LoanStatus::Returned => 'emerald',
        LoanStatus::Rejected => 'slate',
    };

    $remaining = match (true) {
        $isLate => 'Terlambat '.$daysLate.' hari',
        $daysLeft === 0 => 'Jatuh tempo hari ini',
        $daysLeft === 1 => 'Sisa 1 hari',
        default => 'Sisa '.$daysLeft.' hari',
    };

    $queuedForCopy = $loan->bookCopy?->loans()
        ->where('status', LoanStatus::Pending->value)
        ->whereKeyNot($loan->id)
        ->exists() ?? false;

    $canRenew = $loan->canBeRenewed($settings) && ! $queuedForCopy;

    $renewBlockedReason = match (true) {
        $isLate => 'Sudah melewati jatuh tempo',
        $loan->status !== LoanStatus::Active => 'Hanya pinjaman aktif yang dapat diperpanjang',
        $queuedForCopy => 'Ada permintaan pinjam lain untuk buku ini',
        $loan->renewal_count >= $settings->max_renewals => 'Batas perpanjangan tercapai',
        default => 'Tidak dapat diperpanjang saat ini',
    };
@endphp

<article class="rounded-xl border {{ $isLate ? 'border-rose-300' : 'border-slate-200' }} bg-white p-4 shadow-sm">
    <div class="flex items-start justify-between gap-3">
        <div>
            <h3 class="text-sm font-semibold text-slate-900">{{ $title }}</h3>
            <p class="text-sm text-slate-600">{{ $book?->author ?? 'Penulis tidak tercatat' }}</p>
            <p class="mt-1 text-xs text-slate-500">
                Kode: {{ $loan->bookCopy?->copy_code }}@if ($loan->bookCopy?->shelf_location) &middot; {{ $loan->bookCopy->shelf_location }}@endif
            </p>
        </div>
        <x-badge :color="$badgeColor">{{ $loan->status->label() }}</x-badge>
    </div>

    <dl class="mt-4 grid grid-cols-2 gap-3 text-sm">
        <div>
            <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Tanggal Pinjam</dt>
            <dd class="mt-0.5 text-slate-900">{{ $loan->borrowed_at?->format('d/m/Y') ?? 'Belum dipinjam' }}</dd>
        </div>
        <div>
            <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Jatuh Tempo</dt>
            <dd class="mt-0.5 text-slate-900">{{ $loan->due_date?->format('d/m/Y') ?? 'Menunggu persetujuan' }}</dd>
        </div>
    </dl>

    <p class="mt-3 text-sm font-semibold {{ $isLate ? 'text-rose-700' : ($daysLeft <= 1 ? 'text-amber-700' : 'text-emerald-700') }}">
        {{ $remaining }}
    </p>

    @if ($loan->due_date)
        <div class="mt-4">
            @if ($canRenew)
                <form method="POST" action="{{ url('/student/loans/'.$loan->id.'/renew') }}">
                    @csrf
                    <x-button variant="secondary" type="submit">Perpanjang</x-button>
                </form>
            @else
                <div class="flex flex-wrap items-center gap-2">
                    <x-button variant="secondary" type="button" disabled>Perpanjang</x-button>
                    <p class="text-xs text-slate-500">{{ $renewBlockedReason }}</p>
                </div>
            @endif
        </div>
    @endif
</article>
