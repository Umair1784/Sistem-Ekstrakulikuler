<?php

namespace App\Http\Controllers;

use App\Http\Requests\Absensi\CheckInAbsensiRequest;
use App\Http\Requests\Absensi\StoreManualAbsensiRequest;
use App\Http\Requests\Absensi\VerifikasiAbsensiRequest;
use App\Models\Absensi;
use App\Models\Jadwal;
use App\Models\Pendaftaran;
use App\Services\AbsensiService;
use App\Support\ViewData\CommonViewData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AbsensiController extends Controller
{
    public function __construct(
        private readonly AbsensiService $absensiService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Absensi::class);

        $user = $request->user();
        $common = CommonViewData::fromReal($request);

        $jadwalOptions = collect();
        $pendaftaranOptions = collect();

        if ($user->role === 'siswa' && $user->siswa) {
            $jadwalOptions = Jadwal::query()
                ->with('ekstrakurikuler')
                ->whereHas('ekstrakurikuler.pendaftaran', function ($query) use ($user) {
                    $query->where('id_siswa', $user->siswa->id_siswa)
                        ->where('status', 'approved');
                })
                ->orderBy('hari')
                ->orderBy('jam_mulai')
                ->get();
        }

        if ($user->role === 'pembina' && $user->pembina) {
            $idPembina = $user->pembina->id_pembina;

            $jadwalOptions = Jadwal::query()
                ->with('ekstrakurikuler')
                ->whereHas('ekstrakurikuler', function ($query) use ($idPembina) {
                    $query->where('id_pembina', $idPembina);
                })
                ->orderBy('hari')
                ->orderBy('jam_mulai')
                ->get();

            $pendaftaranOptions = Pendaftaran::query()
                ->with(['siswa', 'ekstrakurikuler'])
                ->where('status', 'approved')
                ->whereHas('ekstrakurikuler', function ($query) use ($idPembina) {
                    $query->where('id_pembina', $idPembina);
                })
                ->orderByDesc('tanggal_daftar')
                ->get();
        }

        return view('absensi.index', array_merge(
            $common,
            [
                'rows' => $this->absensiService->listFor($user),
                'jadwalOptions' => $jadwalOptions,
                'pendaftaranOptions' => $pendaftaranOptions,
            ]
        ));
    }

    public function checkIn(CheckInAbsensiRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $jadwal = Jadwal::query()->findOrFail($data['id_jadwal']);

        Gate::authorize('checkIn', [Absensi::class, $jadwal]);

        $this->absensiService->checkIn(
            $request->user(),
            (int) $data['id_jadwal']
        );

        return redirect()
            ->route('absensi.index')
            ->with('success', 'Check-in berhasil dicatat dan menunggu verifikasi.');
    }

    public function manual(StoreManualAbsensiRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $pendaftaran = Pendaftaran::query()
            ->findOrFail($data['id_pendaftaran']);

        $jadwal = Jadwal::query()
            ->findOrFail($data['id_jadwal']);

        Gate::authorize('recordManual', [
            Absensi::class,
            $pendaftaran,
            $jadwal,
        ]);

        $this->absensiService->recordManual(
            $pendaftaran,
            $jadwal,
            $request->user(),
            $data['status_kehadiran'],
            $data['keterangan'] ?? null
        );

        return redirect()
            ->route('absensi.index')
            ->with('success', 'Kehadiran siswa berhasil dicatat.');
    }

    public function verify(
        VerifikasiAbsensiRequest $request,
        Absensi $absensi
    ): RedirectResponse {
        Gate::authorize('verify', $absensi);

        $this->absensiService->verify(
            $absensi,
            $request->user(),
            $request->validated()['status_kehadiran'],
            $request->validated()['keterangan'] ?? null
        );

        return redirect()
            ->route('absensi.index')
            ->with('success', 'Absensi berhasil diverifikasi.');
    }
}
