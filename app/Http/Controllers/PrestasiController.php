<?php

namespace App\Http\Controllers;

use App\Http\Requests\Prestasi\StorePrestasiRequest;
use App\Http\Requests\Prestasi\UpdatePrestasiRequest;
use App\Models\Lomba;
use App\Models\Prestasi;
use App\Models\Siswa;
use App\Services\CommonViewData;
use App\Services\PrestasiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrestasiController extends Controller
{
    public function __construct(
        private PrestasiService $prestasiService
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Prestasi::class);

        return view('prestasi.index', [
            ...CommonViewData::fromReal($request),
            'rows' => $this->prestasiService->listFor($request->user()),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Prestasi::class);

        $lomba = Lomba::query()
            ->with('ekstrakurikuler')
            ->orderBy('nama_lomba')
            ->get();

        if ($request->user()->role === 'pembina') {
            $idPembina = $request->user()->pembina?->id_pembina;

            $lomba = $lomba->filter(
                fn ($item) => $item->ekstrakurikuler?->id_pembina == $idPembina
            );
        }

        return view('prestasi.form', [
            ...CommonViewData::fromReal($request),
            'item' => null,
            'siswa' => Siswa::query()->orderBy('nama')->get(),
            'lomba' => $lomba,
        ]);
    }

    public function store(StorePrestasiRequest $request): RedirectResponse
    {
        $data = $request->validated();

        Gate::authorize('create', [
            Prestasi::class,
            (int) $data['id_lomba'],
        ]);

        if ($request->hasFile('sertifikat')) {
            $data['sertifikat'] = $request->file('sertifikat')
                ->store('sertifikat-prestasi', 'public');
        }

        $this->prestasiService->create($data);

        return redirect()
            ->route('prestasi.index')
            ->with('success', 'Data prestasi berhasil ditambahkan.');
    }

    public function edit(Request $request, Prestasi $prestasi): View
    {
        Gate::authorize('update', $prestasi);

        $lomba = Lomba::query()
            ->with('ekstrakurikuler')
            ->orderBy('nama_lomba')
            ->get();

        if ($request->user()->role === 'pembina') {
            $idPembina = $request->user()->pembina?->id_pembina;

            $lomba = $lomba->filter(
                fn ($item) => $item->ekstrakurikuler?->id_pembina == $idPembina
            );
        }

        return view('prestasi.form', [
            ...CommonViewData::fromReal($request),
            'item' => $this->prestasiService->find($prestasi->id_prestasi),
            'siswa' => Siswa::query()->orderBy('nama')->get(),
            'lomba' => $lomba,
        ]);
    }

    public function update(
        UpdatePrestasiRequest $request,
        Prestasi $prestasi
    ): RedirectResponse {
        $data = $request->validated();

        Gate::authorize('update', $prestasi);

        Gate::authorize('create', [
            Prestasi::class,
            (int) $data['id_lomba'],
        ]);

        $oldFile = $prestasi->sertifikat;

        if ($request->hasFile('sertifikat')) {
            $data['sertifikat'] = $request->file('sertifikat')
                ->store('sertifikat-prestasi', 'public');
        } else {
            unset($data['sertifikat']);
        }

        $this->prestasiService->update($prestasi, $data);

        if (
            isset($data['sertifikat'])
            && $oldFile
            && $oldFile !== $data['sertifikat']
        ) {
            Storage::disk('public')->delete($oldFile);
        }

        return redirect()
            ->route('prestasi.index')
            ->with('success', 'Data prestasi berhasil diperbarui.');
    }

    public function sertifikat(Prestasi $prestasi): StreamedResponse
    {
        Gate::authorize('view', $prestasi);

        abort_unless(
            $prestasi->sertifikat
            && Storage::disk('public')->exists($prestasi->sertifikat),
            404,
            'Sertifikat tidak ditemukan.'
        );

        return Storage::disk('public')->response(
            $prestasi->sertifikat
        );
    }
}
