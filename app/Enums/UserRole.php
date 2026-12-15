<?php

namespace App\Enums;

enum UserRole: string
{
    case Student = 'student';
    case Librarian = 'librarian';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Student => 'Siswa',
            self::Librarian => 'Pustakawan',
            self::Admin => 'Kepala Perpustakaan',
        };
    }

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_map(fn (self $role) => $role->value, self::cases());
    }
}
