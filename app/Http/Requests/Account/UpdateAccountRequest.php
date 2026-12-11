<?php

namespace App\Http\Requests\Account;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateAccountRequest extends FormRequest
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
        /** @var User $targetUser */
        $targetUser = $this->route('user');
        $ignoreSiswaId = $targetUser->siswa?->id_siswa;

        return array_merge(
            $this->sharedRules($targetUser->role, $targetUser->id_user, $ignoreSiswaId),
            [
                'role' => ['sometimes', 'string'],
                'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            ]
        );
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            /** @var User $targetUser */
            $targetUser = $this->route('user');

            if ($this->filled('role') && $this->input('role') !== $targetUser->role) {
                $validator->errors()->add('role', 'Role akun tidak dapat diubah setelah akun dibuat.');
            }

            $this->validateNoDisallowedFilledProfileFields($validator, $targetUser->role);
        });
    }
}
