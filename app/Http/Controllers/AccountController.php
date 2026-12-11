<?php

namespace App\Http\Controllers;

use App\Http\Requests\Account\StoreAccountRequest;
use App\Http\Requests\Account\UpdateAccountRequest;
use App\Models\User;
use App\Services\AccountService;
use App\Support\ViewData\AccountViewData;
use App\Support\ViewData\CommonViewData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function __construct(
        private readonly AccountService $accountService,
    ) {}

    public function index(Request $request): View
    {
        $users = User::query()
            ->with(['orangTua', 'pembina', 'siswa'])
            ->orderBy('id_user')
            ->get();

        return view('akun.index', array_merge(
            CommonViewData::fromReal($request),
            ['rows' => AccountViewData::rows($users)]
        ));
    }

    public function create(Request $request): View
    {
        return view('akun.form', array_merge(
            CommonViewData::fromReal($request),
            [
                'item' => AccountViewData::defaultItem(),
                'options' => AccountViewData::options(),
            ]
        ));
    }

    public function store(StoreAccountRequest $request): RedirectResponse
    {
        $user = $this->accountService->create($request->validated());

        return redirect()
            ->route('akun.index')
            ->with('success', "Akun {$user->nama} berhasil dibuat.");
    }

    public function edit(Request $request, User $user): View
    {
        $user->loadMissing(['orangTua', 'pembina', 'siswa']);

        return view('akun.form', array_merge(
            CommonViewData::fromReal($request),
            [
                'item' => AccountViewData::item($user),
                'options' => AccountViewData::options(),
            ]
        ));
    }

    public function update(UpdateAccountRequest $request, User $user): RedirectResponse
    {
        $updated = $this->accountService->update($user, $request->validated());

        return redirect()
            ->route('akun.index')
            ->with('success', "Akun {$updated->nama} berhasil diperbarui.");
    }
}
