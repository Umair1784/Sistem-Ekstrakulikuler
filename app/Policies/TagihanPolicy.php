<?php

namespace App\Policies;

use App\Models\Tagihan;
use App\Models\User;
use App\Support\ViewData\CommonViewData;

class TagihanPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['admin', 'siswa', 'orang_tua'], true);
    }

    public function view(User $user, Tagihan $tagihan): bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        if ($user->role === 'siswa') {
            $siswa = $user->siswa;

            return $siswa !== null
                && (int) $tagihan->pendaftaran?->id_siswa === (int) $siswa->id_siswa;
        }

        if ($user->role === 'orang_tua') {
            $common = CommonViewData::fromReal(request());
            $activeChildId = $common['anakAktif']['id_siswa'] ?? null;

            if ($activeChildId === null) {
                return false;
            }

            return (int) $tagihan->pendaftaran?->id_siswa === (int) $activeChildId;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->role === 'admin';
    }

    public function update(User $user, Tagihan $tagihan): bool
    {
        return $user->role === 'admin';
    }
}
