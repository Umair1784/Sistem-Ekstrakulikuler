<?php

namespace App\Support\ViewData;

use App\Models\Siswa;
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
        $anak = [];
        $anakAktif = null;

        if ($user !== null) {
            $viewer = [
                'id_user' => (string) $user->id_user,
                'nama' => (string) $user->nama,
                'role' => (string) $user->role,
            ];

            if ($user->role === 'orang_tua') {
                $orangTua = $user->orangTua()->with([
                    'siswa' => fn ($query) => $query->orderBy('id_siswa'),
                ])->first();

                if ($orangTua !== null) {
                    $anak = $orangTua->siswa
                        ->map(fn (Siswa $siswa): array => [
                            'id_siswa' => (string) $siswa->id_siswa,
                            'nama' => (string) $siswa->nama,
                            'nisn' => (string) $siswa->nisn,
                            'kelas' => (string) $siswa->kelas,
                        ])
                        ->values()
                        ->all();

                    if ($anak !== []) {
                        $selectedId = $request->session()->get('real.anak_aktif_id');
                        if (is_string($selectedId) || is_int($selectedId)) {
                            $selectedIdStr = (string) $selectedId;
                            foreach ($anak as $child) {
                                if ($child['id_siswa'] === $selectedIdStr) {
                                    $anakAktif = $child;
                                    break;
                                }
                            }
                        }

                        if ($anakAktif === null) {
                            $anakAktif = $anak[0];
                        }
                    }
                }
            }
        }

        return [
            'viewer' => $viewer,
            'mode' => 'real',
            'tahunAjaran' => (string) config('ekskulku.tahun_ajaran', '2026/2027'),
            'anak' => $anak,
            'anakAktif' => $anakAktif,
        ];
    }
}
