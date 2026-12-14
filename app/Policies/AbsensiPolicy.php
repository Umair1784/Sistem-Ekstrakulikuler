<?php

namespace App\Policies;

use App\Models\Absensi;
use App\Models\Jadwal;
use App\Models\Pendaftaran;
use App\Models\User;

class AbsensiPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array(
            $user->role,
            ['admin', 'pembina', 'siswa', 'orang_tua'],
            true
        );
    }

    public function view(User $user, Absensi $absensi): bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        if ($user->role === 'siswa') {
            return (int) $user->siswa?->id_siswa
                === (int) $absensi->pendaftaran?->id_siswa;
        }

        if ($user->role === 'orang_tua') {
            return (int) $user->orangTua?->id_orangtua
                === (int) $absensi->pendaftaran?->siswa?->id_orangtua;
        }

        if ($user->role === 'pembina') {
            return (int) $user->pembina?->id_pembina
                === (int) $absensi->jadwal?->ekstrakurikuler?->id_pembina;
        }

        return false;
    }

    public function checkIn(User $user, Jadwal $jadwal): bool
    {
        if ($user->role !== 'siswa' || !$user->siswa) {
            return false;
        }

        return Pendaftaran::query()
            ->where('id_siswa', $user->siswa->id_siswa)
            ->where('id_ekskul', $jadwal->id_ekskul)
            ->where('status', 'approved')
            ->exists();
    }

    public function recordManual(
        User $user,
        Pendaftaran $pendaftaran,
        Jadwal $jadwal
    ): bool {
        if ($user->role !== 'pembina' || !$user->pembina) {
            return false;
        }

        if ((int) $pendaftaran->id_ekskul !== (int) $jadwal->id_ekskul) {
            return false;
        }

        return (int) $user->pembina->id_pembina
            === (int) $jadwal->ekstrakurikuler?->id_pembina;
    }

    public function verify(User $user, Absensi $absensi): bool
    {
        if ($user->role !== 'pembina' || !$user->pembina) {
            return false;
        }

        return (int) $user->pembina->id_pembina
            === (int) $absensi->jadwal?->ekstrakurikuler?->id_pembina;
    }
}
