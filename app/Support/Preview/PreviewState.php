<?php

namespace App\Support\Preview;

use Illuminate\Http\Request;

class PreviewState
{
    public const SESSION_VIEWER = 'preview.viewer';

    public const SESSION_ANAK_AKTIF = 'preview.anak_aktif_id';

    public const SESSION_OVERLAY = 'preview.overlay';

    /**
     * Ambil viewer preview saat ini dari session (hanya field publik sesuai INTEGRATION.md §1).
     *
     * @return array{id_user: string, nama: string, role: string}|null
     */
    public static function viewer(Request $request): ?array
    {
        $viewer = $request->session()->get(self::SESSION_VIEWER);

        if (! is_array($viewer) || empty($viewer['id_user']) || empty($viewer['role'])) {
            return null;
        }

        return [
            'id_user' => (string) $viewer['id_user'],
            'nama' => (string) ($viewer['nama'] ?? ''),
            'role' => (string) $viewer['role'],
        ];
    }

    /**
     * Masuk atau ganti role pada mode preview:
     * mengganti viewer, meregenerasi session ID, dan menghapus preview.anak_aktif_id lama,
     * sambil mempertahankan overlay simulasi.
     *
     * @param  array{id_user: string, nama: string, role: string}  $account
     */
    public static function loginAs(Request $request, array $account): void
    {
        $request->session()->regenerate();
        $request->session()->put(self::SESSION_VIEWER, [
            'id_user' => (string) $account['id_user'],
            'nama' => (string) $account['nama'],
            'role' => (string) $account['role'],
        ]);
        $request->session()->forget(self::SESSION_ANAK_AKTIF);
    }

    /**
     * Akhiri sesi preview lokal dan regenerasi CSRF token.
     */
    public static function logout(Request $request): void
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    /**
     * Kembalikan state simulasi preview (overlay dan pilihan anak) ke fixture awal.
     */
    public static function reset(Request $request): void
    {
        $request->session()->forget([
            self::SESSION_OVERLAY,
            self::SESSION_ANAK_AKTIF,
        ]);
    }

    /**
     * Pilih anak aktif untuk role orang_tua.
     */
    public static function setActiveChildId(Request $request, string $idSiswa): void
    {
        $request->session()->put(self::SESSION_ANAK_AKTIF, $idSiswa);
    }

    /**
     * Ambil anak aktif dari daftar anak milik Orang Tua yang sedang login.
     *
     * @param  list<array{id_siswa: string, nama: string, nisn: string, kelas: string}>  $children
     * @return array{id_siswa: string, nama: string, nisn: string, kelas: string}|null
     */
    public static function activeChild(Request $request, array $children): ?array
    {
        if ($children === []) {
            return null;
        }

        $selectedId = $request->session()->get(self::SESSION_ANAK_AKTIF);

        if (is_string($selectedId) && $selectedId !== '') {
            foreach ($children as $child) {
                if ($child['id_siswa'] === $selectedId) {
                    return $child;
                }
            }
        }

        return $children[0];
    }

    /**
     * Ambil scenario query ('normal', 'empty', atau 'error') khusus preview.
     */
    public static function scenario(Request $request): string
    {
        $scenario = (string) $request->query('scenario', 'normal');

        return in_array($scenario, ['normal', 'empty', 'error'], true) ? $scenario : 'normal';
    }
}
