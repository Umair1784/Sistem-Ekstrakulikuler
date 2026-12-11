<?php

namespace App\Http\Requests\Account;

use App\Models\User;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

trait AccountRequestRules
{
    /**
     * Normalisasi input akun dan field profil opsional sebelum validasi.
     */
    protected function normalizeAccountInput(): void
    {
        $input = [];

        foreach (['nama', 'role', 'status_akun'] as $field) {
            if (is_string($this->input($field))) {
                $input[$field] = trim($this->input($field));
            }
        }

        if (is_string($this->input('email'))) {
            $input['email'] = mb_strtolower(trim($this->input('email')));
        }

        $profil = $this->input('profil');
        if (is_array($profil)) {
            foreach ($profil as $key => $value) {
                if (! is_string($value)) {
                    continue;
                }

                $trimmed = trim($value);
                if (in_array($key, ['alamat', 'nomor_hp'], true)) {
                    $profil[$key] = $trimmed === '' ? null : $trimmed;
                } else {
                    $profil[$key] = $trimmed;
                }
            }

            $input['profil'] = $profil;
        }

        if ($input !== []) {
            $this->merge($input);
        }
    }

    /**
     * Aturan dasar akun + profil sesuai role.
     *
     * @return array<string, mixed>
     */
    protected function sharedRules(string $role, ?int $ignoreUserId = null, ?int $ignoreSiswaId = null): array
    {
        $rules = [
            'nama' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'string',
                'email',
                'max:100',
                function (string $attribute, mixed $value, \Closure $fail) use ($ignoreUserId): void {
                    $exists = User::query()
                        ->whereRaw('LOWER(email) = ?', [mb_strtolower(trim((string) $value))])
                        ->when($ignoreUserId !== null, fn ($query) => $query->where('id_user', '!=', $ignoreUserId))
                        ->exists();

                    if ($exists) {
                        $fail('Email sudah digunakan oleh akun lain.');
                    }
                },
            ],
            'status_akun' => ['required', Rule::in(['aktif', 'nonaktif'])],
            'profil' => ['nullable', 'array'],
        ];

        return array_merge($rules, $this->profileRulesForRole($role, $ignoreSiswaId));
    }

    /**
     * @return array<string, mixed>
     */
    protected function profileRulesForRole(string $role, ?int $ignoreSiswaId = null): array
    {
        $phoneRules = ['nullable', 'string', 'max:15', 'regex:/^(?:\+[0-9]{8,14}|[0-9]{8,15})$/'];

        return match ($role) {
            'siswa' => [
                'profil.nisn' => [
                    'required',
                    'string',
                    'regex:/^[0-9]{10}$/',
                    Rule::unique('siswa', 'nisn')->ignore($ignoreSiswaId, 'id_siswa'),
                ],
                'profil.kelas' => ['required', 'string', 'max:20'],
                'profil.jenis_kelamin' => [
                    'required',
                    'string',
                    Rule::in((array) config('ekskulku.jenis_kelamin', ['Laki-laki', 'Perempuan'])),
                ],
                'profil.id_orangtua' => ['bail', 'required', 'integer', 'exists:orang_tua,id_orangtua'],
                'profil.alamat' => ['nullable', 'string'],
                'profil.nomor_hp' => $phoneRules,
            ],
            'pembina' => [
                'profil.nomor_hp' => $phoneRules,
            ],
            'orang_tua' => [
                'profil.nomor_hp' => $phoneRules,
                'profil.alamat' => ['nullable', 'string'],
            ],
            default => [],
        };
    }

    /**
     * @return list<string>
     */
    protected function allowedProfileKeysForRole(string $role): array
    {
        return match ($role) {
            'siswa' => ['nisn', 'kelas', 'jenis_kelamin', 'id_orangtua', 'alamat', 'nomor_hp'],
            'pembina' => ['nomor_hp'],
            'orang_tua' => ['nomor_hp', 'alamat'],
            default => [],
        };
    }

    /**
     * Tolak hanya jika terdapat field profil di luar role yang nilainya terisi (filled).
     */
    protected function validateNoDisallowedFilledProfileFields(Validator $validator, string $role): void
    {
        $profil = $this->input('profil');
        if (! is_array($profil)) {
            return;
        }

        $allowed = $this->allowedProfileKeysForRole($role);

        foreach ($profil as $key => $value) {
            if (! in_array($key, $allowed, true) && $this->filled("profil.{$key}")) {
                $validator->errors()->add("profil.{$key}", "Field profil[{$key}] tidak berlaku untuk role {$role}.");
            }
        }
    }
}
