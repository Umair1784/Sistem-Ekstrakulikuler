<?php

namespace App\Policies;

use App\Models\Lomba;
use App\Models\Prestasi;
use App\Models\User;

class PrestasiPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array(
            $user->role,
            ['admin', 'pembina', 'siswa', 'orang_tua'],
            true
        );
    }

    
    public function view(User $user, Prestasi $prestasi): bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        if ($user->role === 'siswa') {
            $siswa = $user->siswa;

            return $siswa !== null
                && (int) $siswa->id_siswa === (int) $prestasi->id_siswa;
        }

        if ($user->role === 'orang_tua') {
            $orangTua = $user->orangTua;
            $siswa = $prestasi->siswa;

            return $orangTua !== null
                && $siswa !== null
                && $siswa->id_orangtua !== null
                && (int) $orangTua->id_orangtua === (int) $siswa->id_orangtua;
        }

        if ($user->role === 'pembina') {
            $pembina = $user->pembina;
            $idPembinaLomba = $prestasi->lomba?->ekstrakurikuler?->id_pembina;

            return $pembina !== null
                && $idPembinaLomba !== null
                && (int) $pembina->id_pembina === (int) $idPembinaLomba;
        }

        return false;
    }


    
    public function create(User $user, ?int $idLomba = null): bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        if ($user->role !== 'pembina') {
            return false;
        }

        // Pembina boleh membuka formulir
        // Kepemilikan lomba diperiksa ketika formulir disimpan
        if ($idLomba === null) {
            return true;
        }

        $pembina = $user->pembina;

        if (!$pembina) {
            return false;
        }

        return Lomba::query()
            ->where('id_lomba', $idLomba)
            ->whereHas('ekstrakurikuler', function ($query) use ($pembina) {
                $query->where('id_pembina', $pembina->id_pembina);
            })
            ->exists();
    }


    
    public function update(User $user, Prestasi $prestasi): bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        if ($user->role !== 'pembina') {
            return false;
        }

        $pembina = $user->pembina;
        $idPembinaLomba = $prestasi->lomba?->ekstrakurikuler?->id_pembina;

        return $pembina !== null
            && $idPembinaLomba !== null
            && (int) $pembina->id_pembina === (int) $idPembinaLomba;
    }


    public function delete(User $user, Prestasi $prestasi): bool
    {
        return $this->update($user, $prestasi);
    }
}
