<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use App\Support\ViewData\CommonViewData;
use App\Support\ViewData\RekapViewData;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RekapController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        if ($user === null || ! in_array($user->role, ['admin', 'pembina'], true)) {
            abort(403);
        }

        $jenis = mb_strtolower(trim((string) $request->query('jenis', 'anggota')));

        if (! in_array($jenis, ReportService::ALLOWED_TYPES, true)) {
            abort(422, 'Jenis rekap tidak valid.');
        }

        if ($user->role === 'pembina' && ! in_array($jenis, ReportService::PEMBINA_ALLOWED_TYPES, true)) {
            abort(403, 'Pembina tidak memiliki akses ke rekap keuangan.');
        }

        $rawEkskul = $request->query('id_ekskul');
        $filterEkskulId = null;

        if ($rawEkskul !== null && $rawEkskul !== '') {
            if (! is_string($rawEkskul) || ! preg_match('/^[1-9][0-9]*$/', trim($rawEkskul))) {
                abort(422, 'Filter ekstrakurikuler tidak valid.');
            }

            $filterEkskulId = (int) trim($rawEkskul);

            if ($user->role === 'pembina') {
                $ownedIds = $this->reportService->ownedEkskulIdsFor($user);
                if (! in_array($filterEkskulId, $ownedIds, true)) {
                    abort(403, 'Pembina hanya dapat mengakses rekap ekstrakurikuler binaannya.');
                }
            }
        }

        $tahunAjaran = (string) config('ekskulku.tahun_ajaran', '2026/2027');
        $rows = $this->reportService->generate($user, $jenis, $filterEkskulId, $tahunAjaran);

        return view('rekap.index', array_merge(
            CommonViewData::fromReal($request),
            [
                'jenis' => $jenis,
                'rows' => $rows,
                'options' => RekapViewData::options($user),
                'selectedEkskul' => $filterEkskulId !== null ? (string) $filterEkskulId : '',
            ]
        ));
    }
}
