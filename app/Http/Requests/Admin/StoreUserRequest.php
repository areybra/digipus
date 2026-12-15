<?php

namespace App\Http\Requests\Admin;

class StoreUserRequest extends UserRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $rules = $this->rulesWithoutPassword();
        $rules['password'] = ['required', 'string', 'min:8'];

        return $rules;
    }
}
