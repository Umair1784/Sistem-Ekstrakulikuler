<?php

namespace App\Http\Controllers;

use App\Support\ViewData\CommonViewData;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $common = CommonViewData::fromReal($request);
        $role = $common['viewer']['role'];

        return view("dashboard.{$role}", array_merge($common, [
            'summary' => [
                'anggota' => null,
                'pendaftaran_menunggu' => null,
                'jadwal' => null,
                'absensi' => null,
                'prestasi' => null,
                'tagihan_belum_lunas' => null,
            ],
        ]));
    }
}
