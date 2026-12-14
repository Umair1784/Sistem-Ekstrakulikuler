<?php

namespace App\Policies;

use App\Models\Ekstrakurikuler;
use App\Models\Lomba;
use App\Models\User;

class LombaPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array(
            $user->role,
            ['admin', 'pembina', 'siswa', 'orang_tua'],
            true
        );
    }

    public function view(User $user, Lomba $lomba): bool
    {
        if (in_array($user->role, ['admin', 'siswa', 'orang_tua'], true)) {
            return true;
        }

        if ($user->role !== 'pembina' || !$lomba->id_ekskul) {
            return false;
        }

        return $user->pembina?->id_pembina
            === $lomba->ekstrakurikuler?->id_pembina;
    }

    public function create(User $user, ?int $idEkskul = null): bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        if ($user->role !== 'pembina' || !$idEkskul) {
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

    public function update(User $user, Lomba $lomba): bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        if ($user->role !== 'pembina' || !$lomba->id_ekskul) {
            return false;
        }

        return $user->pembina?->id_pembina
            === $lomba->ekstrakurikuler?->id_pembina;
    }

    public function delete(User $user, Lomba $lomba): bool
    {
        return $this->update($user, $lomba);
    }
}
