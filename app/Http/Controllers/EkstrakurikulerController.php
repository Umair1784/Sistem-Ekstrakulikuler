<?php

namespace App\Http\Controllers;

use App\Http\Requests\Ekstrakurikuler\StoreEkstrakurikulerRequest;
use App\Http\Requests\Ekstrakurikuler\UpdateEkstrakurikulerRequest;
use App\Models\Ekstrakurikuler;
use App\Services\EkstrakurikulerService;
use App\Support\ViewData\CommonViewData;
use App\Support\ViewData\EkstrakurikulerViewData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class EkstrakurikulerController extends Controller
{
    public function __construct(
        private readonly EkstrakurikulerService $ekstrakurikulerService,
    ) {}

    /**
     * Menampilkan daftar ekstrakurikuler.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Ekstrakurikuler::class);

        return view('ekstrakurikuler.index', array_merge(
            CommonViewData::fromReal($request),
            [
                'rows' => EkstrakurikulerViewData::rows($this->ekstrakurikulerService->list()),
            ]
        ));
    }

    /**
     * Menampilkan form tambah ekstrakurikuler.
     */
    public function create(Request $request): View
    {
        Gate::authorize('create', Ekstrakurikuler::class);

        return view('ekstrakurikuler.form', array_merge(
            CommonViewData::fromReal($request),
            [
                'item' => EkstrakurikulerViewData::defaultItem(),
                'options' => EkstrakurikulerViewData::options(),
            ]
        ));
    }

    /**
     * Menyimpan ekstrakurikuler baru.
     */
    public function store(StoreEkstrakurikulerRequest $request): RedirectResponse
    {
        $this->ekstrakurikulerService->create($request->validated());

        return redirect()
            ->route('ekstrakurikuler.index')
            ->with('success', 'Ekstrakurikuler berhasil ditambahkan.');
    }

    /**
     * Menampilkan form edit ekstrakurikuler.
     */
    public function edit(Request $request, Ekstrakurikuler $ekskul): View
    {
        Gate::authorize('update', $ekskul);

        $found = $this->ekstrakurikulerService->find($ekskul->getKey());

        return view('ekstrakurikuler.form', array_merge(
            CommonViewData::fromReal($request),
            [
                'item' => EkstrakurikulerViewData::item($found),
                'options' => EkstrakurikulerViewData::options(),
            ]
        ));
    }

    /**
     * Memperbarui ekstrakurikuler.
     */
    public function update(UpdateEkstrakurikulerRequest $request, Ekstrakurikuler $ekskul): RedirectResponse
    {
        $this->ekstrakurikulerService->update($ekskul, $request->validated());

        return redirect()
            ->route('ekstrakurikuler.index')
            ->with('success', 'Ekstrakurikuler berhasil diperbarui.');
    }
}
