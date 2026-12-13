<?php

namespace App\Http\Controllers;

use App\Models\Siswa;
use App\Services\DashboardService;
use App\Support\ViewData\CommonViewData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboardService,
    ) {}

    public function index(Request $request): View
    {
        $common = CommonViewData::fromReal($request);
        $role = $common['viewer']['role'];
        $activeChildId = $common['anakAktif']['id_siswa'] ?? null;

        $summary = $this->dashboardService->summaryFor($request->user(), $activeChildId);

        return view("dashboard.{$role}", array_merge($common, [
            'summary' => $summary,
        ]));
    }

    public function selectChild(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id_siswa' => ['bail', 'required', 'integer'],
        ]);

        $orangTua = $request->user()?->orangTua;
        $ownsChild = $orangTua !== null
            && Siswa::query()
                ->where('id_siswa', (int) $validated['id_siswa'])
                ->where('id_orangtua', $orangTua->id_orangtua)
                ->exists();

        if (! $ownsChild) {
            abort(403, 'Anak tidak terhubung dengan akun Orang Tua ini.');
        }

        $request->session()->put('real.anak_aktif_id', (string) $validated['id_siswa']);

        $target = route('dashboard');
        $candidate = $request->headers->get('referer');

        if (! is_string($candidate) || $candidate === '') {
            $previous = url()->previous();
            if ($previous !== url('/')) {
                $candidate = $previous;
            }
        }

        if (is_string($candidate) && $candidate !== '') {
            $parsedHost = parse_url($candidate, PHP_URL_HOST);
            $parsedPath = (string) (parse_url($candidate, PHP_URL_PATH) ?? '');
            $isSameHost = $parsedHost === $request->getHost()
                || ($parsedHost === null && str_starts_with($candidate, '/') && ! str_starts_with($candidate, '//'));

            if ($isSameHost && $parsedPath !== '' && $parsedPath !== '/orang-tua/anak') {
                $target = $candidate;
            }
        }

        return redirect($target)->with('success', 'Anak aktif berhasil dipilih.');
    }
}
