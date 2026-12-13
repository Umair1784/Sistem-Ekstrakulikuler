<?php

namespace App\Http\Controllers;

use App\Http\Requests\Finance\StoreTagihanRequest;
use App\Http\Requests\Finance\UpdateTagihanRequest;
use App\Models\Tagihan;
use App\Services\BillingService;
use App\Support\ViewData\CommonViewData;
use App\Support\ViewData\TagihanViewData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TagihanController extends Controller
{
    public function __construct(
        private readonly BillingService $billingService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Tagihan::class);

        $common = CommonViewData::fromReal($request);
        $activeChildId = $common['anakAktif']['id_siswa'] ?? null;
        $tagihans = $this->billingService->listTagihanFor($request->user(), $activeChildId);

        return view('tagihan.index', array_merge(
            $common,
            [
                'rows' => TagihanViewData::rows($tagihans),
                'options' => [],
            ]
        ));
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Tagihan::class);

        return view('tagihan.form', array_merge(
            CommonViewData::fromReal($request),
            [
                'item' => TagihanViewData::defaultItem(),
                'options' => TagihanViewData::options(),
            ]
        ));
    }

    public function store(StoreTagihanRequest $request): RedirectResponse
    {
        $this->billingService->createTagihan($request->validated());

        return redirect()
            ->route('tagihan.index')
            ->with('success', 'Tagihan berhasil dibuat.');
    }

    public function edit(Request $request, Tagihan $tagihan): View
    {
        $tagihan->loadMissing(['pendaftaran.siswa', 'pendaftaran.ekstrakurikuler', 'pembayaran']);
        Gate::authorize('update', $tagihan);

        return view('tagihan.form', array_merge(
            CommonViewData::fromReal($request),
            [
                'item' => TagihanViewData::item($tagihan),
                'options' => TagihanViewData::options(),
            ]
        ));
    }

    public function update(UpdateTagihanRequest $request, Tagihan $tagihan): RedirectResponse
    {
        $this->billingService->updateTagihan($tagihan, $request->validated());

        return redirect()
            ->route('tagihan.index')
            ->with('success', 'Tagihan berhasil diperbarui.');
    }
}
