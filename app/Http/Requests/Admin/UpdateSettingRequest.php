<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'max_active_loans' => ['required', 'integer', 'min:1'],
            'loan_duration_days' => ['required', 'integer', 'min:1'],
            'renewal_duration_days' => ['required', 'integer', 'min:0'],
            'max_renewals' => ['required', 'integer', 'min:0'],
            'fine_per_day' => ['required', 'numeric', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $labels = [
            'max_active_loans' => 'Maksimal buku aktif',
            'loan_duration_days' => 'Durasi peminjaman',
            'renewal_duration_days' => 'Durasi perpanjangan',
            'max_renewals' => 'Batas jumlah perpanjangan',
            'fine_per_day' => 'Tarif denda harian',
        ];

        $messages = [];

        foreach ($labels as $field => $label) {
            $messages["{$field}.required"] = "{$label} wajib diisi.";
            $messages["{$field}.integer"] = "{$label} harus berupa angka bulat.";
            $messages["{$field}.numeric"] = "{$label} harus berupa angka.";
        }

        $messages['max_active_loans.min'] = 'Maksimal buku aktif minimal 1 buku.';
        $messages['loan_duration_days.min'] = 'Durasi peminjaman minimal 1 hari.';
        $messages['renewal_duration_days.min'] = 'Durasi perpanjangan tidak boleh negatif.';
        $messages['max_renewals.min'] = 'Batas perpanjangan tidak boleh negatif.';
        $messages['fine_per_day.min'] = 'Tarif denda harian tidak boleh negatif.';

        return $messages;
    }
}
