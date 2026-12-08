<?php

namespace App\Http\Controllers\Preview;

use App\Http\Controllers\Controller;
use App\Support\Preview\PreviewFixture;
use App\Support\Preview\PreviewState;
use App\Support\ViewData\CommonViewData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PreviewDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $common = CommonViewData::fromPreview($request);
        $role = $common['viewer']['role'];
        $scenario = PreviewState::scenario($request);
        $anakAktifId = $common['anakAktif']['id_siswa'] ?? null;

        $summary = PreviewFixture::dashboardSummary($role, $anakAktifId, $scenario);

        return view("dashboard.{$role}", array_merge($common, [
            'summary' => $summary,
            'scenario' => $scenario,
        ]));
    }

    public function selectChild(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id_siswa' => ['required', 'string'],
        ]);

        $viewer = PreviewState::viewer($request);
        $children = PreviewFixture::childrenForParent($viewer['id_user']);
        $allowedIds = array_column($children, 'id_siswa');

        if (! in_array($validated['id_siswa'], $allowedIds, true)) {
            abort(403, 'Simulasi: Anak tidak terhubung dengan akun Orang Tua ini.');
        }

        PreviewState::setActiveChildId($request, $validated['id_siswa']);

        return redirect()
            ->route('dashboard')
            ->with('success', 'Simulasi: Anak aktif diperbarui.');
    }
}
