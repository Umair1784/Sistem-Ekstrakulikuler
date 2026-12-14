<?php

namespace App\Http\Controllers;

use App\Http\Requests\Lomba\StoreLombaRequest;
use App\Http\Requests\Lomba\UpdateLombaRequest;
use App\Models\Lomba;
use App\Services\CommonViewData;
use App\Services\EkstrakurikulerService;
use App\Services\LombaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class LombaController extends Controller
{
    public function __construct(
        private LombaService $lombaService,
        private EkstrakurikulerService $ekstrakurikulerService
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Lomba::class);

        return view('lomba.index', [
            ...CommonViewData::fromReal($request),
            'rows' => $this->lombaService->listFor($request->user()),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Lomba::class);

        $ekstrakurikuler = $this->ekstrakurikulerService->list();

        if ($request->user()->role === 'pembina') {
            $idPembina = $request->user()->pembina?->id_pembina;

            $ekstrakurikuler = $ekstrakurikuler
                ->where('id_pembina', $idPembina);
        }

        return view('lomba.form', [
            ...CommonViewData::fromReal($request),
            'item' => null,
            'ekstrakurikuler' => $ekstrakurikuler,
        ]);
    }

    public function store(StoreLombaRequest $request): RedirectResponse
    {
        $data = $request->validated();

        Gate::authorize(
            'create',
            [Lomba::class, isset($data['id_ekskul']) ? (int) $data['id_ekskul'] : null]
        );

        $this->lombaService->create($data);

        return redirect()
            ->route('lomba.index')
            ->with('success', 'Data lomba berhasil ditambahkan.');
    }

    public function edit(Request $request, Lomba $lomba): View
    {
        Gate::authorize('update', $lomba);

        $ekstrakurikuler = $this->ekstrakurikulerService->list();

        if ($request->user()->role === 'pembina') {
            $idPembina = $request->user()->pembina?->id_pembina;

            $ekstrakurikuler = $ekstrakurikuler
                ->where('id_pembina', $idPembina);
        }

        return view('lomba.form', [
            ...CommonViewData::fromReal($request),
            'item' => $this->lombaService->find($lomba->id_lomba),
            'ekstrakurikuler' => $ekstrakurikuler,
        ]);
    }

    public function update(
        UpdateLombaRequest $request,
        Lomba $lomba
    ): RedirectResponse {
        $data = $request->validated();

        Gate::authorize('update', $lomba);

        Gate::authorize(
            'create',
            [Lomba::class, isset($data['id_ekskul']) ? (int) $data['id_ekskul'] : null]
        );

        $this->lombaService->update($lomba, $data);

        return redirect()
            ->route('lomba.index')
            ->with('success', 'Data lomba berhasil diperbarui.');
    }
}
