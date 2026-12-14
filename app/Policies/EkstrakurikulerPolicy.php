<?php

namespace App\Policies;

use App\Models\Ekstrakurikuler;
use App\Models\User;

class EkstrakurikulerPolicy
{
    /**
     * Menentukan siapa yang boleh melihat daftar ekstrakurikuler.
     */
    public function viewAny(User $user): bool
    {
        return in_array(
            $user->role,
            ['admin', 'pembina', 'siswa', 'orang_tua'],
            true
        );
    }

    /**
     * Menentukan siapa yang boleh melihat detail ekstrakurikuler.
     */
    public function view(User $user, Ekstrakurikuler $ekskul): bool
    {
        return $this->viewAny($user);
    }

    /**
     * Hanya admin yang boleh menambahkan ekstrakurikuler.
     */
    public function create(User $user): bool
    {
        return $user->role === 'admin';
    }

    /**
     * Hanya admin yang boleh mengubah ekstrakurikuler.
     */
    public function update(User $user, Ekstrakurikuler $ekskul): bool
    {
        return $user->role === 'admin';
    }
}
