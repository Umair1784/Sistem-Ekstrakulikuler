<?php

namespace App\Services;

use App\Models\Jadwal;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class JadwalService
{
    /**
     * Mengambil daftar jadwal sesuai peran pengguna.
     */
    public function listFor(User $user): Collection
    {
        $query = Jadwal::query()
            ->with('ekstrakurikuler.pembina');

        if ($user->role === 'pembina') {
            $pembina = $user->pembina;

            if (!$pembina) {
                return new Collection();
            }

            $query->whereHas('ekstrakurikuler', function ($q) use ($pembina) {
                $q->where('id_pembina', $pembina->id_pembina);
            });
        }

        return $query
            ->orderBy('hari')
            ->orderBy('jam_mulai')
            ->get();
    }

    /**
     * Menyimpan jadwal baru.
     */
    public function create(array $data): Jadwal
    {
        $jadwal = Jadwal::query()->create($data);

        return $jadwal->load('ekstrakurikuler.pembina');
    }

    /**
     * Memperbarui jadwal.
     */
    public function update(Jadwal $jadwal, array $data): Jadwal
    {
        $jadwal->update($data);

        return $jadwal->fresh('ekstrakurikuler.pembina');
    }

    /**
     * Mengambil satu data jadwal.
     */
    public function find(int $id): Jadwal
    {
        return Jadwal::query()
            ->with('ekstrakurikuler.pembina')
            ->findOrFail($id);
    }
}
