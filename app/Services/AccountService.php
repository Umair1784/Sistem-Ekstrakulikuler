<?php

namespace App\Services;

use App\Models\OrangTua;
use App\Models\Pembina;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccountService
{
    /**
     * Buat akun dan profil secara atomik dalam satu transaksi database.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): User
    {
        $email = $this->normalizeEmail((string) $data['email']);

        try {
            return DB::transaction(function () use ($data, $email): User {
                $user = User::query()->create([
                    'nama' => (string) $data['nama'],
                    'email' => $email,
                    'password' => (string) $data['password'],
                    'role' => (string) $data['role'],
                    'status_akun' => (string) $data['status_akun'],
                ]);

                $this->syncProfile($user, is_array($data['profil'] ?? null) ? $data['profil'] : []);

                return $user->load(['orangTua', 'pembina', 'siswa']);
            });
        } catch (UniqueConstraintViolationException|QueryException $e) {
            $this->rethrowUniqueViolation($e);
        }
    }

    /**
     * Perbarui akun dan profil secara atomik dengan role immutable.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(User $user, array $data): User
    {
        if (isset($data['role']) && $data['role'] !== $user->role) {
            throw ValidationException::withMessages([
                'role' => 'Role akun tidak dapat diubah setelah akun dibuat.',
            ]);
        }

        $email = $this->normalizeEmail((string) $data['email']);

        try {
            return DB::transaction(function () use ($user, $data, $email): User {
                $attributes = [
                    'nama' => (string) $data['nama'],
                    'email' => $email,
                    'status_akun' => (string) $data['status_akun'],
                ];

                if (! empty($data['password'])) {
                    $attributes['password'] = (string) $data['password'];
                }

                $user->update($attributes);

                $this->syncProfile($user, is_array($data['profil'] ?? null) ? $data['profil'] : []);

                return $user->fresh(['orangTua', 'pembina', 'siswa']);
            });
        } catch (UniqueConstraintViolationException|QueryException $e) {
            $this->rethrowUniqueViolation($e);
        }
    }

    /**
     * Sinkronkan baris profil sesuai role dan salin nama/email dari akun.
     *
     * @param  array<string, mixed>  $profil
     */
    protected function syncProfile(User $user, array $profil): void
    {
        match ($user->role) {
            'orang_tua' => OrangTua::query()->updateOrCreate(
                ['id_user' => $user->id_user],
                [
                    'nama_orangtua' => $user->nama,
                    'nomor_hp' => $this->nullableTrim($profil['nomor_hp'] ?? null),
                    'alamat' => $this->nullableTrim($profil['alamat'] ?? null),
                ]
            ),
            'pembina' => Pembina::query()->updateOrCreate(
                ['id_user' => $user->id_user],
                [
                    'nama_pembina' => $user->nama,
                    'email' => $user->email,
                    'nomor_hp' => $this->nullableTrim($profil['nomor_hp'] ?? null),
                ]
            ),
            'siswa' => Siswa::query()->updateOrCreate(
                ['id_user' => $user->id_user],
                [
                    'id_orangtua' => (int) $profil['id_orangtua'],
                    'nisn' => (string) $profil['nisn'],
                    'nama' => $user->nama,
                    'kelas' => (string) $profil['kelas'],
                    'jenis_kelamin' => (string) $profil['jenis_kelamin'],
                    'alamat' => $this->nullableTrim($profil['alamat'] ?? null),
                    'nomor_hp' => $this->nullableTrim($profil['nomor_hp'] ?? null),
                ]
            ),
            default => null,
        };
    }

    private function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    private function nullableTrim(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    private function rethrowUniqueViolation(QueryException $exception): never
    {
        $sqlState = (string) ($exception->errorInfo[0] ?? $exception->getCode());

        if ($exception instanceof UniqueConstraintViolationException || in_array($sqlState, ['23505', '23000'], true)) {
            $message = mb_strtolower($exception->getMessage());

            if (str_contains($message, 'nisn')) {
                throw ValidationException::withMessages([
                    'profil.nisn' => 'NISN sudah terdaftar.',
                ]);
            }

            if (str_contains($message, 'email')) {
                throw ValidationException::withMessages([
                    'email' => 'Email sudah digunakan oleh akun lain.',
                ]);
            }
        }

        throw $exception;
    }
}
