<?php

namespace App\Http\Controllers;

use App\Http\Requests\Ekstrakurikuler\StoreEkstrakurikulerRequest;
use App\Http\Requests\Ekstrakurikuler\UpdateEkstrakurikulerRequest;
use App\Models\Ekstrakurikuler;
use App\Models\Pembina;
use App\Services\EkstrakurikulerService;
use App\Support\ViewData\CommonViewData;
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
                'items' => $this->ekstrakurikulerService->list(),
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
                'item' => new Ekstrakurikuler(),
                'pembinaOptions' => $this->pembinaOptions(),
            ]
        ));
    }

    /**
     * Menyimpan ekstrakurikuler baru.
     */
    public function store(
        StoreEkstrakurikulerRequest $request
    ): RedirectResponse {
        $this->ekstrakurikulerService->create($request->validated());

        return redirect()
            ->route('ekstrakurikuler.index')
            ->with('success', 'Ekstrakurikuler berhasil ditambahkan.');
    }

    /**
     * Menampilkan form edit ekstrakurikuler.
     */
    public function edit(
        Request $request,
        Ekstrakurikuler $ekskul
    ): View {
        Gate::authorize('update', $ekskul);

        return view('ekstrakurikuler.form', array_merge(
            CommonViewData::fromReal($request),
            [
                'item' => $this->ekstrakurikulerService->find(
                    $ekskul->getKey()
                ),
                'pembinaOptions' => $this->pembinaOptions(),
            ]
        ));
    }

    /**
     * Memperbarui ekstrakurikuler.
     */
    public function update(
        UpdateEkstrakurikulerRequest $request,
        Ekstrakurikuler $ekskul
    ): RedirectResponse {
        $this->ekstrakurikulerService->update(
            $ekskul,
            $request->validated()
        );

        return redirect()
            ->route('ekstrakurikuler.index')
            ->with('success', 'Ekstrakurikuler berhasil diperbarui.');
    }

    /**
     * Mengambil daftar pembina untuk pilihan pada form.
     */
    private function pembinaOptions()
    {
        return Pembina::query()
            ->orderBy('nama_pembina')
            ->get(['id_pembina', 'nama_pembina']);
    }
}
