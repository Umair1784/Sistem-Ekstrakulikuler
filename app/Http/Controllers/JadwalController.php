<?php

namespace App\Http\Controllers;

use App\Http\Requests\Jadwal\StoreJadwalRequest;
use App\Http\Requests\Jadwal\UpdateJadwalRequest;
use App\Models\Jadwal;
use App\Services\EkstrakurikulerService;
use App\Services\JadwalService;
use App\Support\ViewData\CommonViewData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class JadwalController extends Controller
{
    public function __construct(
        private readonly JadwalService $jadwalService,
        private readonly EkstrakurikulerService $ekstrakurikulerService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Jadwal::class);

        $common = CommonViewData::fromReal($request);

        return view('jadwal.index', array_merge(
            $common,
            [
                'rows' => $this->jadwalService->listFor(
                    $request->user()
                ),
            ]
        ));
    }

    public function create(Request $request): View
    {
        $common = CommonViewData::fromReal($request);

        $ekstrakurikuler = $this->ekstrakurikulerService->list();

        if ($request->user()->role === 'pembina') {
            $idPembina = $request->user()->pembina?->id_pembina;

            $ekstrakurikuler = $ekstrakurikuler
                ->where('id_pembina', $idPembina)
                ->values();
        }

        return view('jadwal.form', array_merge(
            $common,
            [
                'item' => new Jadwal(),
                'ekstrakurikuler' => $ekstrakurikuler,
                'isEdit' => false,
            ]
        ));
    }

    public function store(StoreJadwalRequest $request): RedirectResponse
    {
        $data = $request->validated();

        Gate::authorize('create', [
            Jadwal::class,
            (int) $data['id_ekskul'],
        ]);

        $this->jadwalService->create($data);

        return redirect()
            ->route('jadwal.index')
            ->with('success', 'Jadwal berhasil ditambahkan.');
    }

    public function edit(Request $request, Jadwal $jadwal): View
    {
        Gate::authorize('update', $jadwal);

        $common = CommonViewData::fromReal($request);

        $ekstrakurikuler = $this->ekstrakurikulerService->list();

        if ($request->user()->role === 'pembina') {
            $idPembina = $request->user()->pembina?->id_pembina;

            $ekstrakurikuler = $ekstrakurikuler
                ->where('id_pembina', $idPembina)
                ->values();
        }

        return view('jadwal.form', array_merge(
            $common,
            [
                'item' => $jadwal,
                'ekstrakurikuler' => $ekstrakurikuler,
                'isEdit' => true,
            ]
        ));
    }

    public function update(
        UpdateJadwalRequest $request,
        Jadwal $jadwal
    ): RedirectResponse {
        Gate::authorize('update', $jadwal);

        $this->jadwalService->update(
            $jadwal,
            $request->validated()
        );

        return redirect()
            ->route('jadwal.index')
            ->with('success', 'Jadwal berhasil diperbarui.');
    }
}
