<?php

namespace App\Support\ViewData;

use App\Support\Preview\PreviewFixture;
use App\Support\Preview\PreviewState;
use Illuminate\Http\Request;

class CommonViewData
{
    /**
     * Susun common view data untuk mode preview tanpa menyentuh database.
     *
     * @return array{
     *   viewer: array{id_user: string, nama: string, role: string}|null,
     *   mode: string,
     *   tahunAjaran: string,
     *   anak: list<array{id_siswa: string, nama: string, nisn: string, kelas: string}>,
     *   anakAktif: array{id_siswa: string, nama: string, nisn: string, kelas: string}|null
     * }
     */
    public static function fromPreview(Request $request): array
    {
        $viewer = PreviewState::viewer($request);
        $anak = [];
        $anakAktif = null;

        if ($viewer !== null && $viewer['role'] === 'orang_tua') {
            $anak = PreviewFixture::childrenForParent($viewer['id_user']);
            $anakAktif = PreviewState::activeChild($request, $anak);
        }

        return [
            'viewer' => $viewer,
            'mode' => 'mock',
            'tahunAjaran' => (string) config('ekskulku.tahun_ajaran', '2026/2027'),
            'anak' => $anak,
            'anakAktif' => $anakAktif,
        ];
    }

    /**
     * Susun common view data untuk mode real tanpa mengekspos model mentah atau password.
     *
     * @return array{
     *   viewer: array{id_user: string, nama: string, role: string}|null,
     *   mode: string,
     *   tahunAjaran: string,
     *   anak: list<array{id_siswa: string, nama: string, nisn: string, kelas: string}>,
     *   anakAktif: array{id_siswa: string, nama: string, nisn: string, kelas: string}|null
     * }
     */
    public static function fromReal(Request $request): array
    {
        $user = $request->user();
        $viewer = null;

        if ($user !== null) {
            $viewer = [
                'id_user' => (string) $user->id_user,
                'nama' => (string) $user->nama,
                'role' => (string) $user->role,
            ];
        }

        return [
            'viewer' => $viewer,
            'mode' => 'real',
            'tahunAjaran' => (string) config('ekskulku.tahun_ajaran', '2026/2027'),
            'anak' => [],
            'anakAktif' => null,
        ];
    }
}
