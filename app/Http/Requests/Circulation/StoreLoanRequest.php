<?php

namespace App\Http\Requests\Circulation;

use Illuminate\Foundation\Http\FormRequest;

class StoreLoanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'book_copy_id' => ['required', 'integer', 'exists:book_copies,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'book_copy_id.required' => 'Pilih eksemplar buku yang ingin diajukan.',
            'book_copy_id.exists' => 'Eksemplar buku tidak ditemukan.',
        ];
    }
}
