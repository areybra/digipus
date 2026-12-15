<?php

namespace App\Http\Requests\Admin;

class UpdateUserRequest extends UserRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $rules = $this->rulesWithoutPassword();
        $rules['password'] = ['nullable', 'string', 'min:8'];

        return $rules;
    }
}
