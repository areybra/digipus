<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

abstract class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Rules shared by create and update.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function rulesWithoutPassword(): array
    {
        return [
            'member_code' => ['required', 'string', 'max:50', $this->uniqueRule('users', 'member_code')],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', $this->uniqueRule('users', 'email')],
            'role' => ['required', Rule::in(UserRole::values())],
            'class_or_department' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    private function uniqueRule(string $table, string $column): Unique
    {
        $rule = Rule::unique($table, $column);
        $user = $this->route('user');

        return $user instanceof User ? $rule->ignore($user->getKey()) : $rule;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $labels = [
            'member_code' => 'NISN/NIP',
            'name' => 'Nama lengkap',
            'email' => 'Email',
            'password' => 'Kata sandi',
            'role' => 'Role',
            'class_or_department' => 'Kelas/unit kerja',
        ];

        $messages = [];

        foreach ($labels as $field => $label) {
            $messages["{$field}.required"] = "{$label} wajib diisi.";
        }

        $messages['member_code.unique'] = 'NISN/NIP sudah dipakai akun lain.';
        $messages['email.unique'] = 'Email sudah dipakai akun lain.';
        $messages['email.email'] = 'Format email tidak valid.';
        $messages['password.min'] = 'Kata sandi minimal :min karakter.';
        $messages['role.in'] = 'Role yang dipilih tidak valid.';

        return $messages;
    }
}
