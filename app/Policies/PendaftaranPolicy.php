<?php

namespace App\Policies;

use App\Models\Pendaftaran;
use App\Models\User;

class PendaftaranPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['admin', 'siswa'], true);
    }

    public function view(User $user, Pendaftaran $pendaftaran): bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        if ($user->role === 'siswa') {
            return $user->siswa?->id_siswa === $pendaftaran->id_siswa;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->role === 'siswa'
            && $user->siswa !== null;
    }

    public function decide(User $user, Pendaftaran $pendaftaran): bool
    {
        return $user->role === 'admin';
    }
}
