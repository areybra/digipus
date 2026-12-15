<?php

namespace App\Enums;

enum LoanStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Overdue = 'overdue';
    case Returned = 'returned';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Konfirmasi',
            self::Active => 'Dipinjam',
            self::Overdue => 'Terlambat',
            self::Returned => 'Dikembalikan',
            self::Rejected => 'Ditolak',
        };
    }

    /** Tailwind badge classes, aligned with the UI/UX spec. */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-100 text-amber-800',
            self::Active => 'bg-blue-100 text-blue-800',
            self::Overdue => 'bg-rose-100 text-rose-800',
            self::Returned => 'bg-emerald-100 text-emerald-800',
            self::Rejected => 'bg-slate-200 text-slate-700',
        };
    }

    /** Statuses that still count against a student's active loan quota. */
    public function isOpen(): bool
    {
        return in_array($this, [self::Pending, self::Active, self::Overdue], true);
    }

    /** @return array<int, string> */
    public static function openValues(): array
    {
        return [self::Pending->value, self::Active->value, self::Overdue->value];
    }
}
