<?php

namespace App\Http\Controllers;

use App\Services\PendaftaranService;
use App\Support\ViewData\CommonViewData;
use App\Support\ViewData\PendaftaranViewData;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnggotaController extends Controller
{
    public function __construct(
        private readonly PendaftaranService $pendaftaranService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        if ($user === null || ! in_array($user->role, ['admin', 'pembina', 'siswa', 'orang_tua'], true)) {
            abort(403);
        }

        $rawEkskul = $request->query('id_ekskul');
        $filterEkskulId = null;

        if ($rawEkskul !== null && $rawEkskul !== '') {
            if (! is_string($rawEkskul) || preg_match('/^[1-9][0-9]*$/', trim($rawEkskul)) !== 1) {
                abort(422, 'Filter ekstrakurikuler tidak valid.');
            }

            $filterEkskulId = (int) trim($rawEkskul);

            if ($user->role === 'pembina') {
                $ownedIds = $this->pendaftaranService->ownedEkskulIdsFor($user);
                if (! in_array($filterEkskulId, $ownedIds, true)) {
                    abort(403, 'Pembina hanya dapat melihat anggota ekstrakurikuler binaannya.');
                }
            }
        }

        $common = CommonViewData::fromReal($request);
        $activeChildId = $common['anakAktif']['id_siswa'] ?? null;

        $members = $this->pendaftaranService->listApprovedMembersFor($user, $activeChildId, $filterEkskulId);

        return view('anggota.index', array_merge(
            $common,
            [
                'rows' => PendaftaranViewData::rows($members),
                'options' => PendaftaranViewData::optionsForAnggota($user),
                'selectedEkskul' => $filterEkskulId !== null ? (string) $filterEkskulId : '',
            ]
        ));
    }
}
