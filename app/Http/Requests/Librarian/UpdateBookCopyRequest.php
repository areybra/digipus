<?php

namespace App\Http\Requests\Librarian;

use App\Enums\CopyStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBookCopyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isStaff() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'shelf_location' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::enum(CopyStatus::class)],
        ];
    }
}
