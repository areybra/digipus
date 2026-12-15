<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'member_code' => 'ADM-0001',
                'name' => 'Kepala Perpustakaan',
                'email' => 'admin@library.test',
                'role' => UserRole::Admin,
                'class_or_department' => 'Perpustakaan',
            ],
            [
                'member_code' => 'NIP-0001',
                'name' => 'Pustakawan Sekolah',
                'email' => 'pustakawan@library.test',
                'role' => UserRole::Librarian,
                'class_or_department' => 'Perpustakaan',
            ],
            [
                'member_code' => 'NISN-0001',
                'name' => 'Budi Santoso',
                'email' => 'siswa@library.test',
                'role' => UserRole::Student,
                'class_or_department' => 'XII IPA 1',
            ],
        ];

        foreach ($users as $data) {
            User::query()->updateOrCreate(
                ['email' => $data['email']],
                $data + [
                    'password' => Hash::make('password'),
                    'is_active' => true,
                ],
            );
        }
    }
}
