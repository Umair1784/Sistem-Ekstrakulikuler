<?php

namespace App\Http\Controllers;

use App\Http\Requests\Pendaftaran\StorePendaftaranRequest;
use App\Http\Requests\Pendaftaran\UpdateKeputusanPendaftaranRequest;
use App\Models\Pendaftaran;
use App\Services\PendaftaranService;
use App\Support\ViewData\CommonViewData;
use App\Support\ViewData\PendaftaranViewData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PendaftaranController extends Controller
{
    public function __construct(
        private readonly PendaftaranService $pendaftaranService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Pendaftaran::class);

        $user = $request->user();
        $common = CommonViewData::fromReal($request);
        $items = $this->pendaftaranService->listFor($user);

        return view('pendaftaran.index', array_merge(
            $common,
            [
                'rows' => PendaftaranViewData::rows($items),
                'options' => PendaftaranViewData::optionsForPendaftaran($user),
            ]
        ));
    }

    public function store(StorePendaftaranRequest $request): RedirectResponse
    {
        Gate::authorize('create', Pendaftaran::class);

        $this->pendaftaranService->create(
            $request->user(),
            $request->validated()
        );

        return redirect()
            ->route('pendaftaran.index')
            ->with('success', 'Pendaftaran berhasil diajukan.');
    }

    public function decide(
        UpdateKeputusanPendaftaranRequest $request,
        Pendaftaran $pendaftaran
    ): RedirectResponse {
        Gate::authorize('decide', $pendaftaran);

        $this->pendaftaranService->decide(
            $pendaftaran,
            (string) $request->validated('keputusan')
        );

        return redirect()
            ->route('pendaftaran.index')
            ->with('success', 'Keputusan pendaftaran berhasil diperbarui.');
    }
}
