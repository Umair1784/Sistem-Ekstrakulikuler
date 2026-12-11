<?php

namespace App\Policies;

use App\Models\Pendaftaran;
use App\Models\Pengumuman;
use App\Models\User;

class PengumumanPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['admin', 'pembina', 'siswa', 'orang_tua'], true);
    }

    public function view(User $user, Pengumuman $pengumuman): bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        if ($pengumuman->id_ekskul === null) {
            return $this->viewAny($user);
        }

        if ($user->role === 'pembina') {
            $pembina = $user->pembina;

            return $pembina !== null
                && (int) $pengumuman->ekstrakurikuler?->id_pembina === (int) $pembina->id_pembina;
        }

        $tahunAjaran = (string) config('ekskulku.tahun_ajaran', '2026/2027');

        if ($user->role === 'siswa') {
            $siswa = $user->siswa;
            if ($siswa === null) {
                return false;
            }

            return Pendaftaran::query()
                ->where('id_siswa', $siswa->id_siswa)
                ->where('id_ekskul', $pengumuman->id_ekskul)
                ->where('tahun_ajaran', $tahunAjaran)
                ->where('status', 'disetujui')
                ->exists();
        }

        if ($user->role === 'orang_tua') {
            $orangTua = $user->orangTua;
            if ($orangTua === null) {
                return false;
            }

            $siswaIds = $orangTua->siswa()->pluck('id_siswa');
            if ($siswaIds->isEmpty()) {
                return false;
            }

            return Pendaftaran::query()
                ->whereIn('id_siswa', $siswaIds)
                ->where('id_ekskul', $pengumuman->id_ekskul)
                ->where('tahun_ajaran', $tahunAjaran)
                ->where('status', 'disetujui')
                ->exists();
        }

        return false;
    }

    public function create(User $user): bool
    {
        return in_array($user->role, ['admin', 'pembina'], true);
    }

    public function update(User $user, Pengumuman $pengumuman): bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        if ($user->role !== 'pembina') {
            return false;
        }

        if ($pengumuman->id_ekskul === null || (int) $pengumuman->id_user !== (int) $user->id_user) {
            return false;
        }

        $pembina = $user->pembina;
        if ($pembina === null) {
            return false;
        }

        return (int) $pengumuman->ekstrakurikuler?->id_pembina === (int) $pembina->id_pembina;
    }
}
