<?php

namespace App\Http\Controllers;

use App\Http\Requests\Finance\StorePembayaranRequest;
use App\Http\Requests\Finance\VerifyPembayaranRequest;
use App\Models\Pembayaran;
use App\Models\Tagihan;
use App\Services\BillingService;
use App\Support\ViewData\CommonViewData;
use App\Support\ViewData\PembayaranViewData;
use App\Support\ViewData\TagihanViewData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PembayaranController extends Controller
{
    public function __construct(
        private readonly BillingService $billingService,
    ) {}

    public function index(Request $request, Tagihan $tagihan): View
    {
        $tagihan->loadMissing(['pendaftaran.siswa', 'pendaftaran.ekstrakurikuler', 'pembayaran']);
        Gate::authorize('viewAny', [Pembayaran::class, $tagihan]);

        $pembayarans = $this->billingService->listPembayaranFor($tagihan);
        $canRecord = Gate::allows('create', Pembayaran::class);

        return view('pembayaran.index', array_merge(
            CommonViewData::fromReal($request),
            [
                'tagihan' => TagihanViewData::item($tagihan),
                'rows' => PembayaranViewData::rows($pembayarans),
                'options' => PembayaranViewData::options($canRecord),
            ]
        ));
    }

    public function store(StorePembayaranRequest $request, Tagihan $tagihan): RedirectResponse
    {
        $this->billingService->recordPembayaran($tagihan, $request->validated());

        return redirect()
            ->route('pembayaran.index', ['tagihan' => $tagihan->id_tagihan])
            ->with('success', 'Pembayaran berhasil dicatat dan menunggu verifikasi.');
    }

    public function verifikasi(VerifyPembayaranRequest $request, Pembayaran $pembayaran): RedirectResponse
    {
        $updated = $this->billingService->verifyPembayaran(
            $pembayaran,
            $request->user(),
            (string) $request->validated('keputusan')
        );

        return redirect()
            ->route('pembayaran.index', ['tagihan' => $updated->id_tagihan])
            ->with('success', "Status pembayaran diperbarui menjadi {$updated->status_verifikasi}.");
    }
}
