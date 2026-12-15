<?php

namespace App\Enums;

enum CopyStatus: string
{
    case Available = 'available';
    case Borrowed = 'borrowed';
    case Maintenance = 'maintenance';
    case Lost = 'lost';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Tersedia',
            self::Borrowed => 'Dipinjam',
            self::Maintenance => 'Perawatan',
            self::Lost => 'Hilang',
        };
    }

    /** Tailwind badge classes, aligned with the UI/UX spec. */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Available => 'bg-emerald-100 text-emerald-800',
            self::Borrowed => 'bg-blue-100 text-blue-800',
            self::Maintenance => 'bg-amber-100 text-amber-800',
            self::Lost => 'bg-rose-100 text-rose-800',
        };
    }
}
