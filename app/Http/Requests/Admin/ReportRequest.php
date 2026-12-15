<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class ReportRequest extends FormRequest
{
    /** Export types supported by the CSV report endpoint. */
    public const TYPES = ['loans', 'fines', 'overdue'];

    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'type' => ['nullable', Rule::in(self::TYPES)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'from.date' => 'Tanggal awal tidak valid.',
            'to.date' => 'Tanggal akhir tidak valid.',
            'to.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal awal.',
            'type.in' => 'Jenis ekspor tidak dikenali.',
        ];
    }

    public function type(): string
    {
        return $this->validated('type') ?: 'loans';
    }

    /**
     * Resolved reporting window: the requested range, or the last 30 days.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public function dateRange(): array
    {
        $from = $this->validated('from');
        $to = $this->validated('to');

        if (! $from && ! $to) {
            return [now()->subDays(29)->startOfDay(), now()->endOfDay()];
        }

        if (! $from) {
            $toDate = Carbon::parse($to);

            return [$toDate->copy()->subDays(29)->startOfDay(), $toDate->copy()->endOfDay()];
        }

        $fromDate = Carbon::parse($from)->startOfDay();

        return [$fromDate, $to ? Carbon::parse($to)->endOfDay() : now()->endOfDay()];
    }
}
