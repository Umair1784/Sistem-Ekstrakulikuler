<?php

namespace App\Support\ViewData;

use App\Models\OrangTua;
use App\Models\User;
use Illuminate\Support\Collection;

class AccountViewData
{
    /**
     * Petakan daftar model User ke bentuk array view sesuai INTEGRATION.md §4.
     *
     * @param  Collection<int, User>  $users
     * @return list<array{
     *   id_user: string,
     *   nama: string,
     *   email: string,
     *   role: string,
     *   status_akun: string,
     *   profil: array<string, string|null>
     * }>
     */
    public static function rows(Collection $users): array
    {
        return $users->map(fn (User $user): array => self::item($user))->values()->all();
    }

    /**
     * Petakan satu model User beserta profil ke array view (tanpa password).
     *
     * @return array{
     *   id_user: string,
     *   nama: string,
     *   email: string,
     *   role: string,
     *   status_akun: string,
     *   profil: array<string, string|null>
     * }
     */
    public static function item(User $user): array
    {
        return [
            'id_user' => (string) $user->id_user,
            'nama' => (string) $user->nama,
            'email' => (string) $user->email,
            'role' => (string) $user->role,
            'status_akun' => (string) $user->status_akun,
            'profil' => self::profileArray($user),
        ];
    }

    /**
     * Item default untuk form create akun.
     *
     * @return array{
     *   id_user: null,
     *   nama: string,
     *   email: string,
     *   role: string,
     *   status_akun: string,
     *   profil: array<string, string|null>
     * }
     */
    public static function defaultItem(): array
    {
        return [
            'id_user' => null,
            'nama' => '',
            'email' => '',
            'role' => 'siswa',
            'status_akun' => 'aktif',
            'profil' => [
                'nisn' => '',
                'kelas' => '',
                'jenis_kelamin' => '',
                'id_orangtua' => '',
                'alamat' => null,
                'nomor_hp' => null,
            ],
        ];
    }

    /**
     * Daftar opsi dropdown form akun sesuai INTEGRATION.md §4.
     *
     * @return array{
     *   id_orangtua: list<array{value: string, label: string}>,
     *   jenis_kelamin: list<array{value: string, label: string}>,
     *   role: list<array{value: string, label: string}>,
     *   status_akun: list<array{value: string, label: string}>
     * }
     */
    public static function options(): array
    {
        $orangTuaOptions = OrangTua::query()
            ->orderBy('nama_orangtua')
            ->get()
            ->map(fn (OrangTua $ot): array => [
                'value' => (string) $ot->id_orangtua,
                'label' => (string) $ot->nama_orangtua,
            ])
            ->values()
            ->all();

        $jenisKelaminOptions = collect((array) config('ekskulku.jenis_kelamin', ['Laki-laki', 'Perempuan']))
            ->map(fn (string $jk): array => [
                'value' => $jk,
                'label' => $jk,
            ])
            ->values()
            ->all();

        return [
            'id_orangtua' => $orangTuaOptions,
            'jenis_kelamin' => $jenisKelaminOptions,
            'role' => [
                ['value' => 'admin', 'label' => 'Admin'],
                ['value' => 'pembina', 'label' => 'Pembina'],
                ['value' => 'siswa', 'label' => 'Siswa'],
                ['value' => 'orang_tua', 'label' => 'Orang Tua'],
            ],
            'status_akun' => [
                ['value' => 'aktif', 'label' => 'Aktif'],
                ['value' => 'nonaktif', 'label' => 'Nonaktif'],
            ],
        ];
    }

    /**
     * @return array<string, string|null>
     */
    private static function profileArray(User $user): array
    {
        if ($user->role === 'siswa') {
            $siswa = $user->siswa;

            return [
                'nisn' => $siswa !== null ? (string) $siswa->nisn : null,
                'kelas' => $siswa !== null ? (string) $siswa->kelas : null,
                'jenis_kelamin' => $siswa !== null ? (string) $siswa->jenis_kelamin : null,
                'id_orangtua' => $siswa !== null ? (string) $siswa->id_orangtua : null,
                'alamat' => self::nullableString($siswa?->alamat),
                'nomor_hp' => self::nullableString($siswa?->nomor_hp),
            ];
        }

        if ($user->role === 'pembina') {
            $pembina = $user->pembina;

            return [
                'nomor_hp' => self::nullableString($pembina?->nomor_hp),
            ];
        }

        if ($user->role === 'orang_tua') {
            $orangTua = $user->orangTua;

            return [
                'nomor_hp' => self::nullableString($orangTua?->nomor_hp),
                'alamat' => self::nullableString($orangTua?->alamat),
            ];
        }

        return [];
    }

    private static function nullableString(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (string) $value;
    }
}
