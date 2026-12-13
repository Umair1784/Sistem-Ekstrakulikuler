<?php

namespace App\Services;

use App\Models\Prestasi;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class PrestasiService
{
    public function listFor(User $user): Collection
    {
        $query = Prestasi::query()
            ->with(['siswa', 'lomba.ekstrakurikuler']);

        if ($user->role === 'siswa') {
            $siswa = $user->siswa;

            if (!$siswa) {
                return new Collection();
            }

            $query->where('id_siswa', $siswa->id_siswa);
        } elseif ($user->role === 'orang_tua') {
            $orangTua = $user->orangTua;

            if (!$orangTua) {
                return new Collection();
            }

            $query->whereHas('siswa', function ($q) use ($orangTua) {
                $q->where('id_orangtua', $orangTua->id_orangtua);
            });
        } elseif ($user->role === 'pembina') {
            $pembina = $user->pembina;

            if (!$pembina) {
                return new Collection();
            }

            $query->whereHas('lomba.ekstrakurikuler', function ($q) use ($pembina) {
                $q->where('id_pembina', $pembina->id_pembina);
            });
        }

        return $query
            ->orderByDesc('id_prestasi')
            ->get();
    }

    public function find(int $id): Prestasi
    {
        return Prestasi::query()
            ->with(['siswa', 'lomba.ekstrakurikuler'])
            ->findOrFail($id);
    }

    public function create(array $data): Prestasi
    {
        $existing = Prestasi::query()
            ->where('id_siswa', $data['id_siswa'])
            ->where('id_lomba', $data['id_lomba'])
            ->where('juara', $data['juara'])
            ->exists();

        if ($existing) {
            throw ValidationException::withMessages([
                'juara' => 'Prestasi dengan siswa, lomba, dan juara tersebut sudah tercatat.',
            ]);
        }

        $prestasi = Prestasi::query()->create([
            'id_siswa' => $data['id_siswa'],
            'id_lomba' => $data['id_lomba'],
            'juara' => $data['juara'],
            'sertifikat' => $data['sertifikat'] ?? null,
            'keterangan' => $data['keterangan'] ?? null,
        ]);

        return $prestasi->load(['siswa', 'lomba']);
    }

    public function update(Prestasi $prestasi, array $data): Prestasi
    {
        $existing = Prestasi::query()
            ->where('id_siswa', $data['id_siswa'])
            ->where('id_lomba', $data['id_lomba'])
            ->where('juara', $data['juara'])
            ->where('id_prestasi', '!=', $prestasi->id_prestasi)
            ->exists();

        if ($existing) {
            throw ValidationException::withMessages([
                'juara' => 'Prestasi dengan siswa, lomba, dan juara tersebut sudah tercatat.',
            ]);
        }

        $prestasi->update([
            'id_siswa' => $data['id_siswa'],
            'id_lomba' => $data['id_lomba'],
            'juara' => $data['juara'],
            'sertifikat' => $data['sertifikat'] ?? null,
            'keterangan' => $data['keterangan'] ?? null,
        ]);

        return $prestasi->fresh(['siswa', 'lomba']);
    }
}
