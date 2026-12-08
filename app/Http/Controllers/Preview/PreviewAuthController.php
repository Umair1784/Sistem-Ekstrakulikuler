<?php

namespace App\Http\Controllers\Preview;

use App\Http\Controllers\Controller;
use App\Support\Preview\PreviewFixture;
use App\Support\Preview\PreviewState;
use App\Support\ViewData\CommonViewData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PreviewAuthController extends Controller
{
    public function showLogin(Request $request): View|RedirectResponse
    {
        if (PreviewState::viewer($request) !== null) {
            return redirect()->route('dashboard');
        }

        return view('auth.login', array_merge(
            CommonViewData::fromPreview($request),
            ['previewAccounts' => PreviewFixture::accounts()]
        ));
    }

    public function loginStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $account = PreviewFixture::findAccountByEmail($validated['email']);

        if ($account === null || $account['status_akun'] !== 'aktif') {
            return back()
                ->withErrors(['email' => 'Simulasi: Email tidak ditemukan pada fixture atau akun nonaktif.'])
                ->onlyInput('email');
        }

        PreviewState::loginAs($request, $account);

        return redirect()
            ->route('dashboard')
            ->with('success', "Simulasi: Masuk sebagai {$account['nama']} ({$account['role']}).");
    }

    public function previewLogin(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['nullable', Rule::in(['admin', 'pembina', 'siswa', 'orang_tua'])],
            'id_user' => ['nullable', 'string'],
        ]);

        $account = null;

        if (! empty($validated['id_user'])) {
            $account = PreviewFixture::findAccountById($validated['id_user']);
        } elseif (! empty($validated['role'])) {
            $account = PreviewFixture::firstAccountByRole($validated['role']);
        }

        if ($account === null) {
            return back()->withErrors([
                'preview' => 'Simulasi: Akun fixture tidak ditemukan.',
            ]);
        }

        PreviewState::loginAs($request, $account);

        return redirect()
            ->route('dashboard')
            ->with('success', "Simulasi: Masuk sebagai {$account['nama']} ({$account['role']}).");
    }

    public function logout(Request $request): RedirectResponse
    {
        PreviewState::logout($request);

        return redirect()
            ->route('login')
            ->with('success', 'Simulasi: Sesi preview diakhiri.');
    }

    public function reset(Request $request): RedirectResponse
    {
        PreviewState::reset($request);

        $target = PreviewState::viewer($request) !== null
            ? route('dashboard')
            : route('login');

        return redirect($target)
            ->with('success', 'Simulasi: State preview dikembalikan ke fixture awal.');
    }
}
