<?php

namespace App\Services;

use App\Models\Lomba;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class LombaService
{
    public function listFor(User $user): Collection
    {
        $query = Lomba::query()
            ->with('ekstrakurikuler');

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
            ->orderByDesc('tanggal')
            ->orderByDesc('id_lomba')
            ->get();
    }

    public function find(int $id): Lomba
    {
        return Lomba::query()
            ->with('ekstrakurikuler')
            ->findOrFail($id);
    }

    public function create(array $data): Lomba
    {
        $lomba = Lomba::query()->create([
            'id_ekskul' => $data['id_ekskul'] ?? null,
            'nama_lomba' => $data['nama_lomba'],
            'tanggal' => $data['tanggal'],
            'tingkat' => $data['tingkat'],
            'lokasi' => $data['lokasi'] ?? null,
            'deskripsi' => $data['deskripsi'] ?? null,
        ]);

        return $lomba->load('ekstrakurikuler');
    }

    public function update(Lomba $lomba, array $data): Lomba
    {
        $lomba->update([
            'id_ekskul' => $data['id_ekskul'] ?? null,
            'nama_lomba' => $data['nama_lomba'],
            'tanggal' => $data['tanggal'],
            'tingkat' => $data['tingkat'],
            'lokasi' => $data['lokasi'] ?? null,
            'deskripsi' => $data['deskripsi'] ?? null,
        ]);

        return $lomba->fresh('ekstrakurikuler');
    }
}
