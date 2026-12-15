<?php

namespace App\Services;

use App\Models\Ekstrakurikuler;
use Illuminate\Database\Eloquent\Collection;

class EkstrakurikulerService
{
    /**
     * Mengambil seluruh data ekstrakurikuler beserta data pembina.
     *
     * @return Collection<int, Ekstrakurikuler>
     */
    public function list(): Collection
    {
        return Ekstrakurikuler::query()
            ->with('pembina')
            ->orderBy('nama_ekskul')
            ->orderBy('id_ekskul')
            ->get();
    }

    /**
     * Mengambil detail ekstrakurikuler.
     */
    public function find(int $id): Ekstrakurikuler
    {
        return Ekstrakurikuler::query()
            ->with('pembina')
            ->findOrFail($id);
    }

    /**
     * Menyimpan ekstrakurikuler baru.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): Ekstrakurikuler
    {
        $ekstrakurikuler = Ekstrakurikuler::query()->create([
            'id_pembina' => (int) $data['id_pembina'],
            'nama_ekskul' => $data['nama_ekskul'],
            'deskripsi' => $data['deskripsi'] ?? null,
            'visi' => $data['visi'] ?? null,
            'misi' => $data['misi'] ?? null,
        ]);

        return $ekstrakurikuler->load('pembina');
    }

    /**
     * Memperbarui data ekstrakurikuler.
     *
     * @param array<string, mixed> $data
     */
    public function update(
        Ekstrakurikuler $ekstrakurikuler,
        array $data
    ): Ekstrakurikuler {
        $ekstrakurikuler->update($data);

        return $ekstrakurikuler->fresh('pembina');
    }
}
