<?php

namespace App\Policies;

use App\Models\Ekstrakurikuler;
use App\Models\Jadwal;
use App\Models\User;

class JadwalPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array(
            $user->role,
            ['admin', 'pembina', 'siswa', 'orang_tua'],
            true
        );
    }

    public function view(User $user, Jadwal $jadwal): bool
    {
        if ($user->role === 'admin' || $user->role === 'siswa' || $user->role === 'orang_tua') {
            return true;
        }

        return $user->role === 'pembina'
            && $user->pembina?->id_pembina === $jadwal->ekstrakurikuler?->id_pembina;
    }

    public function create(User $user, int $idEkskul): bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        if ($user->role !== 'pembina') {
            return false;
        }

        $pembina = $user->pembina;

        if (!$pembina) {
            return false;
        }

        return Ekstrakurikuler::query()
            ->where('id_ekskul', $idEkskul)
            ->where('id_pembina', $pembina->id_pembina)
            ->exists();
    }

    public function update(User $user, Jadwal $jadwal): bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        if ($user->role !== 'pembina') {
            return false;
        }

        return $user->pembina?->id_pembina
            === $jadwal->ekstrakurikuler?->id_pembina;
    }
}
