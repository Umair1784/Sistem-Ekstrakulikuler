<?php

namespace App\Http\Controllers;

use App\Http\Requests\Pengumuman\StorePengumumanRequest;
use App\Http\Requests\Pengumuman\UpdatePengumumanRequest;
use App\Models\Pengumuman;
use App\Services\PengumumanService;
use App\Support\ViewData\CommonViewData;
use App\Support\ViewData\PengumumanViewData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PengumumanController extends Controller
{
    public function __construct(
        private readonly PengumumanService $pengumumanService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Pengumuman::class);

        $common = CommonViewData::fromReal($request);
        $activeChildId = $common['anakAktif']['id_siswa'] ?? null;
        $items = $this->pengumumanService->listFor($request->user(), $activeChildId);

        return view('pengumuman.index', array_merge(
            $common,
            ['rows' => PengumumanViewData::rows($items)]
        ));
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Pengumuman::class);

        return view('pengumuman.form', array_merge(
            CommonViewData::fromReal($request),
            [
                'item' => PengumumanViewData::defaultItem(),
                'options' => PengumumanViewData::options($request->user()),
            ]
        ));
    }

    public function store(StorePengumumanRequest $request): RedirectResponse
    {
        $this->pengumumanService->create($request->user(), $request->validated());

        return redirect()
            ->route('pengumuman.index')
            ->with('success', 'Pengumuman berhasil disimpan.');
    }

    public function edit(Request $request, Pengumuman $pengumuman): View
    {
        $pengumuman->loadMissing(['ekstrakurikuler', 'user']);
        Gate::authorize('update', $pengumuman);

        return view('pengumuman.form', array_merge(
            CommonViewData::fromReal($request),
            [
                'item' => PengumumanViewData::item($pengumuman),
                'options' => PengumumanViewData::options($request->user()),
            ]
        ));
    }

    public function update(UpdatePengumumanRequest $request, Pengumuman $pengumuman): RedirectResponse
    {
        $this->pengumumanService->update($pengumuman, $request->validated());

        return redirect()
            ->route('pengumuman.index')
            ->with('success', 'Pengumuman berhasil diperbarui.');
    }
}
