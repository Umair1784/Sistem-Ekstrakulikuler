<?php

namespace App\Support\Preview;

class PreviewFixture
{
    /**
     * Delapan akun dummy sesuai database/supabase/06_data_dummy.sql (tanpa password).
     *
     * @return list<array{id_user: string, nama: string, email: string, role: string, status_akun: string}>
     */
    public static function accounts(): array
    {
        return [
            [
                'id_user' => '1',
                'nama' => 'Admin Dummy',
                'email' => 'admin@example.com',
                'role' => 'admin',
                'status_akun' => 'aktif',
            ],
            [
                'id_user' => '2',
                'nama' => 'Pembina Pramuka',
                'email' => 'pembina1@example.com',
                'role' => 'pembina',
                'status_akun' => 'aktif',
            ],
            [
                'id_user' => '3',
                'nama' => 'Pembina Basket',
                'email' => 'pembina2@example.com',
                'role' => 'pembina',
                'status_akun' => 'aktif',
            ],
            [
                'id_user' => '4',
                'nama' => 'Orang Tua A',
                'email' => 'orangtua1@example.com',
                'role' => 'orang_tua',
                'status_akun' => 'aktif',
            ],
            [
                'id_user' => '5',
                'nama' => 'Orang Tua B',
                'email' => 'orangtua2@example.com',
                'role' => 'orang_tua',
                'status_akun' => 'aktif',
            ],
            [
                'id_user' => '6',
                'nama' => 'Siswa A',
                'email' => 'siswa1@example.com',
                'role' => 'siswa',
                'status_akun' => 'aktif',
            ],
            [
                'id_user' => '7',
                'nama' => 'Siswa B',
                'email' => 'siswa2@example.com',
                'role' => 'siswa',
                'status_akun' => 'aktif',
            ],
            [
                'id_user' => '8',
                'nama' => 'Siswa C',
                'email' => 'siswa3@example.com',
                'role' => 'siswa',
                'status_akun' => 'aktif',
            ],
        ];
    }

    /**
     * @return array{id_user: string, nama: string, email: string, role: string, status_akun: string}|null
     */
    public static function findAccountById(string $idUser): ?array
    {
        foreach (self::accounts() as $account) {
            if ($account['id_user'] === $idUser) {
                return $account;
            }
        }

        return null;
    }

    /**
     * @return array{id_user: string, nama: string, email: string, role: string, status_akun: string}|null
     */
    public static function findAccountByEmail(string $email): ?array
    {
        $normalized = strtolower(trim($email));

        foreach (self::accounts() as $account) {
            if (strtolower($account['email']) === $normalized) {
                return $account;
            }
        }

        return null;
    }

    /**
     * @return array{id_user: string, nama: string, email: string, role: string, status_akun: string}|null
     */
    public static function firstAccountByRole(string $role): ?array
    {
        foreach (self::accounts() as $account) {
            if ($account['role'] === $role) {
                return $account;
            }
        }

        return null;
    }

    /**
     * Daftar anak terhubung untuk role orang_tua (INTEGRATION.md §4).
     *
     * @return list<array{id_siswa: string, nama: string, nisn: string, kelas: string}>
     */
    public static function childrenForParent(string $idUser): array
    {
        $map = [
            '4' => [
                ['id_siswa' => '1', 'nama' => 'Siswa A', 'nisn' => '0000000001', 'kelas' => 'X'],
                ['id_siswa' => '2', 'nama' => 'Siswa B', 'nisn' => '0000000002', 'kelas' => 'XI'],
            ],
            '5' => [
                ['id_siswa' => '3', 'nama' => 'Siswa C', 'nisn' => '0000000003', 'kelas' => 'X'],
            ],
        ];

        return $map[$idUser] ?? [];
    }

    /**
     * Ringkasan dashboard per role sesuai INTEGRATION.md §2.
     * Pembina tidak menerima informasi tagihan (null).
     *
     * @return array{
     *   anggota: int|null,
     *   pendaftaran_menunggu: int|null,
     *   jadwal: int|null,
     *   absensi: int|null,
     *   prestasi: int|null,
     *   tagihan_belum_lunas: int|null
     * }
     */
    public static function dashboardSummary(string $role, ?string $anakAktifId = null, string $scenario = 'normal'): array
    {
        if ($scenario === 'empty') {
            return match ($role) {
                'admin' => [
                    'anggota' => 0,
                    'pendaftaran_menunggu' => 0,
                    'jadwal' => 0,
                    'absensi' => 0,
                    'prestasi' => 0,
                    'tagihan_belum_lunas' => 0,
                ],
                'pembina' => [
                    'anggota' => 0,
                    'pendaftaran_menunggu' => null,
                    'jadwal' => 0,
                    'absensi' => 0,
                    'prestasi' => 0,
                    'tagihan_belum_lunas' => null,
                ],
                'siswa', 'orang_tua' => [
                    'anggota' => 0,
                    'pendaftaran_menunggu' => 0,
                    'jadwal' => 0,
                    'absensi' => 0,
                    'prestasi' => 0,
                    'tagihan_belum_lunas' => 0,
                ],
                default => [
                    'anggota' => null,
                    'pendaftaran_menunggu' => null,
                    'jadwal' => null,
                    'absensi' => null,
                    'prestasi' => null,
                    'tagihan_belum_lunas' => null,
                ],
            };
        }

        if ($role === 'orang_tua') {
            return match ($anakAktifId) {
                '2' => [
                    'anggota' => 1,
                    'pendaftaran_menunggu' => 0,
                    'jadwal' => 1,
                    'absensi' => 2,
                    'prestasi' => 0,
                    'tagihan_belum_lunas' => 1,
                ],
                '3' => [
                    'anggota' => 1,
                    'pendaftaran_menunggu' => 1,
                    'jadwal' => 1,
                    'absensi' => 1,
                    'prestasi' => 1,
                    'tagihan_belum_lunas' => 0,
                ],
                default => [
                    'anggota' => 2,
                    'pendaftaran_menunggu' => 1,
                    'jadwal' => 2,
                    'absensi' => 4,
                    'prestasi' => 1,
                    'tagihan_belum_lunas' => 2,
                ],
            };
        }

        return match ($role) {
            'admin' => [
                'anggota' => 3,
                'pendaftaran_menunggu' => 1,
                'jadwal' => 2,
                'absensi' => 4,
                'prestasi' => 2,
                'tagihan_belum_lunas' => 2,
            ],
            'pembina' => [
                'anggota' => 2,
                'pendaftaran_menunggu' => null,
                'jadwal' => 1,
                'absensi' => 2,
                'prestasi' => 1,
                'tagihan_belum_lunas' => null,
            ],
            'siswa' => [
                'anggota' => 1,
                'pendaftaran_menunggu' => 1,
                'jadwal' => 1,
                'absensi' => 2,
                'prestasi' => 1,
                'tagihan_belum_lunas' => 1,
            ],
            default => [
                'anggota' => null,
                'pendaftaran_menunggu' => null,
                'jadwal' => null,
                'absensi' => null,
                'prestasi' => null,
                'tagihan_belum_lunas' => null,
            ],
        };
    }

    /**
     * Kontrak data awal per modul untuk P0-02 (fixture domain penuh dilanjutkan pada P0-03).
     *
     * @return array<string, mixed>
     */
    public static function moduleDefaults(string $module): array
    {
        return match ($module) {
            'absensi' => [
                'rows' => [],
                'options' => [],
                'rekap' => [],
            ],
            'pembayaran' => [
                'rows' => [],
                'options' => [],
                'tagihan' => null,
            ],
            'rekap' => [
                'rows' => [],
                'options' => [],
                'jenis' => 'anggota',
            ],
            default => [
                'rows' => [],
                'options' => [],
            ],
        };
    }
}
