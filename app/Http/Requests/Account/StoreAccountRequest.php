<?php

namespace App\Http\Requests\Account;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreAccountRequest extends FormRequest
{
    use AccountRequestRules;

    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeAccountInput();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $role = (string) $this->input('role', '');

        return array_merge(
            $this->sharedRules($role),
            [
                'role' => ['required', Rule::in(['admin', 'pembina', 'siswa', 'orang_tua'])],
                'password' => ['required', 'string', 'min:8', 'confirmed'],
            ]
        );
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $role = (string) $this->input('role', '');
            if (in_array($role, ['admin', 'pembina', 'siswa', 'orang_tua'], true)) {
                $this->validateNoDisallowedFilledProfileFields($validator, $role);
            }
        });
    }
}
