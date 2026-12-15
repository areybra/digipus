<?php

namespace App\Http\Requests\Circulation;

use Illuminate\Foundation\Http\FormRequest;

class BorrowRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'member_code' => ['required', 'string', 'max:50'],
            'copy_code' => ['required', 'string', 'max:50'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'member_code.required' => 'Kode anggota (NISN) wajib diisi.',
            'copy_code.required' => 'Kode eksemplar wajib diisi.',
        ];
    }
}
