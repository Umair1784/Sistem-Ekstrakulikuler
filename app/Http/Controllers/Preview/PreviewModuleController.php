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
        return view('preview.module-stub', array_merge(
            CommonViewData::fromPreview($request),
            PreviewFixture::moduleDefaults($module),
            [
                'module' => $module,
                'action' => 'index',
            ]
        ));
    }

    public function create(Request $request, string $module = 'modul'): View
    {
        return view('preview.module-stub', array_merge(
            CommonViewData::fromPreview($request),
            [
                'module' => $module,
                'action' => 'create',
                'item' => [],
                'options' => [],
            ]
        ));
    }

    public function edit(Request $request, string $module = 'modul'): View
    {
        return view('preview.module-stub', array_merge(
            CommonViewData::fromPreview($request),
            [
                'module' => $module,
                'action' => 'edit',
                'item' => [],
                'options' => [],
            ]
        ));
    }

    public function notImplemented(): Response
    {
        abort(503, 'Simulasi aksi modul ini belum diimplementasikan pada P0-02 (scope P0-03).');
    }
}
