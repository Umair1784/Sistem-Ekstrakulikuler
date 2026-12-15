<?php

namespace App\Http\Controllers\Preview;

use App\Http\Controllers\Controller;
use App\Support\Preview\PreviewFixture;
use App\Support\ViewData\CommonViewData;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PreviewModuleController extends Controller
{
    public function index(Request $request, string $module = 'modul'): View
    {
        $viewData = array_merge(
            CommonViewData::fromPreview($request),
            PreviewFixture::moduleDefaults($module),
            [
                'module' => $module,
                'action' => 'index',
            ]
        );

        if ($module === 'ekstrakurikuler') {
            $viewData['rows'] = is_array($viewData['rows'] ?? null) ? $viewData['rows'] : [];

            return view('ekstrakurikuler.index', $viewData);
        }

        if ($module === 'pendaftaran') {
            $viewData['rows'] = is_array($viewData['rows'] ?? null) ? $viewData['rows'] : [];
            $viewData['options'] = is_array($viewData['options'] ?? null) ? $viewData['options'] : [];

            return view('pendaftaran.index', $viewData);
        }

        if ($module === 'anggota') {
            $viewData['rows'] = is_array($viewData['rows'] ?? null) ? $viewData['rows'] : [];

            return view('anggota.index', $viewData);
        }

        if ($module === 'jadwal') {
            $viewData['rows'] = is_array($viewData['rows'] ?? null) ? $viewData['rows'] : [];

            return view('jadwal.index', $viewData);
        }

        if ($module === 'absensi') {
            $viewData['rows'] = is_array($viewData['rows'] ?? null) ? $viewData['rows'] : [];
            $viewData['rekap'] = is_array($viewData['rekap'] ?? null) ? $viewData['rekap'] : [];
            $viewData['options'] = is_array($viewData['options'] ?? null) ? $viewData['options'] : [];

            return view('absensi.index', $viewData);
        }

        if ($module === 'pengumuman') {
            $viewData['rows'] = is_array($viewData['rows'] ?? null) ? $viewData['rows'] : [];

            return view('pengumuman.index', $viewData);
        }

        return view('preview.module-stub', $viewData);
    }

    public function create(Request $request, string $module = 'modul'): View
    {
        $viewData = array_merge(
            CommonViewData::fromPreview($request),
            [
                'module' => $module,
                'action' => 'create',
                'item' => [],
                'options' => match ($module) {
                    'ekstrakurikuler' => ['id_pembina' => []],
                    'jadwal', 'pengumuman' => ['id_ekskul' => []],
                    default => [],
                },
            ]
        );

        if ($module === 'jadwal') {
            return view('jadwal.form', $viewData);
        }

        if ($module === 'pengumuman') {
            return view('pengumuman.form', $viewData);
        }

        return view(
            $module === 'ekstrakurikuler' ? 'ekstrakurikuler.form' : 'preview.module-stub',
            $viewData
        );
    }

    public function edit(Request $request, string $module = 'modul'): View
    {
        $viewData = array_merge(
            CommonViewData::fromPreview($request),
            [
                'module' => $module,
                'action' => 'edit',
                'item' => [],
                'options' => match ($module) {
                    'ekstrakurikuler' => ['id_pembina' => []],
                    'jadwal', 'pengumuman' => ['id_ekskul' => []],
                    default => [],
                },
            ]
        );

        if ($module === 'jadwal') {
            return view('jadwal.form', $viewData);
        }

        if ($module === 'pengumuman') {
            return view('pengumuman.form', $viewData);
        }

        return view(
            $module === 'ekstrakurikuler' ? 'ekstrakurikuler.form' : 'preview.module-stub',
            $viewData
        );
    }

    public function notImplemented(): Response
    {
        abort(503, 'Simulasi aksi modul ini belum diimplementasikan pada P0-02 (scope P0-03).');
    }
}
