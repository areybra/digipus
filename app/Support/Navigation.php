<?php

namespace App\Support;

use App\Models\User;

/**
 * Single source of truth for the sidebar, so the layout and the page
 * context header cannot drift apart.
 */
class Navigation
{
    /**
     * @return array<int, array{label: string, items: array<int, array{label: string, path: string, icon: string}>}>
     */
    public static function for(User $user): array
    {
        if ($user->isStudent()) {
            return [
                ['label' => 'Utama', 'items' => [
                    ['label' => 'Dashboard', 'path' => 'student/dashboard', 'icon' => 'grid'],
                ]],
                ['label' => 'Koleksi', 'items' => [
                    ['label' => 'Katalog buku', 'path' => 'student/catalog', 'icon' => 'book'],
                ]],
                ['label' => 'Peminjaman', 'items' => [
                    ['label' => 'Pinjaman saya', 'path' => 'student/loans', 'icon' => 'swap'],
                    ['label' => 'Riwayat', 'path' => 'student/history', 'icon' => 'clock'],
                ]],
            ];
        }

        if ($user->isLibrarian()) {
            return [
                ['label' => 'Utama', 'items' => [
                    ['label' => 'Dashboard', 'path' => 'librarian/dashboard', 'icon' => 'grid'],
                    ['label' => 'Sirkulasi', 'path' => 'librarian/circulation', 'icon' => 'swap'],
                ]],
                ['label' => 'Koleksi', 'items' => [
                    ['label' => 'Buku', 'path' => 'librarian/books', 'icon' => 'book'],
                    ['label' => 'Kategori', 'path' => 'librarian/categories', 'icon' => 'tag'],
                ]],
                ['label' => 'Layanan', 'items' => [
                    ['label' => 'Anggota', 'path' => 'librarian/members', 'icon' => 'users'],
                    ['label' => 'Denda', 'path' => 'librarian/fines', 'icon' => 'cash'],
                ]],
            ];
        }

        return [
            ['label' => 'Utama', 'items' => [
                ['label' => 'Dashboard', 'path' => 'admin/dashboard', 'icon' => 'grid'],
            ]],
            ['label' => 'Operasional', 'items' => [
                ['label' => 'Sirkulasi', 'path' => 'librarian/circulation', 'icon' => 'swap'],
                ['label' => 'Buku', 'path' => 'librarian/books', 'icon' => 'book'],
                ['label' => 'Kategori', 'path' => 'librarian/categories', 'icon' => 'tag'],
                ['label' => 'Anggota', 'path' => 'librarian/members', 'icon' => 'users'],
                ['label' => 'Denda', 'path' => 'librarian/fines', 'icon' => 'cash'],
            ]],
            ['label' => 'Administrasi', 'items' => [
                ['label' => 'Pengguna', 'path' => 'admin/users', 'icon' => 'user'],
                ['label' => 'Kebijakan', 'path' => 'admin/settings', 'icon' => 'settings'],
                ['label' => 'Laporan', 'path' => 'admin/reports', 'icon' => 'chart'],
            ]],
        ];
    }

    /**
     * The group that owns the current URL, used by the top bar for context.
     */
    public static function activeGroup(User $user, ?string $path = null): ?string
    {
        $path = ltrim($path ?? request()->path(), '/');

        foreach (static::for($user) as $group) {
            foreach ($group['items'] as $item) {
                if ($path === $item['path'] || str_starts_with($path, $item['path'].'/')) {
                    return $group['label'];
                }
            }
        }

        return null;
    }

    /**
     * Initials for the account chip, derived from the real name (no avatars).
     */
    public static function initials(User $user): string
    {
        $words = preg_split('/\s+/', trim($user->name)) ?: [];
        $letters = '';

        foreach (array_slice($words, 0, 2) as $word) {
            $letters .= mb_strtoupper(mb_substr($word, 0, 1));
        }

        return $letters !== '' ? $letters : '?';
    }
}
