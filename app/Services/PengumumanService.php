<?php

namespace App\Services;

use App\Models\Ekstrakurikuler;
use App\Models\Pendaftaran;
use App\Models\Pengumuman;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

class PengumumanService
{
    /**
     * Ambil daftar pengumuman terotorisasi sesuai role, diurutkan dari yang terbaru.
     *
     * @return Collection<int, Pengumuman>
     */
    public function listFor(User $user, ?string $activeChildId = null): Collection
    {
        $query = Pengumuman::query()->with(['ekstrakurikuler', 'user']);

        if ($user->role === 'pembina') {
            $pembina = $user->pembina;
            $ownedEkskulIds = $pembina !== null
                ? Ekstrakurikuler::query()->where('id_pembina', $pembina->id_pembina)->pluck('id_ekskul')->all()
                : [];

            $query->where(function ($subQuery) use ($ownedEkskulIds): void {
                $subQuery->whereNull('id_ekskul');
                if ($ownedEkskulIds !== []) {
                    $subQuery->orWhereIn('id_ekskul', $ownedEkskulIds);
                }
            });
        } elseif ($user->role === 'siswa') {
            $siswa = $user->siswa;
            $approvedEkskulIds = $siswa !== null
                ? $this->approvedEkskulIdsForStudent($siswa->id_siswa)
                : [];

            $query->where(function ($subQuery) use ($approvedEkskulIds): void {
                $subQuery->whereNull('id_ekskul');
                if ($approvedEkskulIds !== []) {
                    $subQuery->orWhereIn('id_ekskul', $approvedEkskulIds);
                }
            });
        } elseif ($user->role === 'orang_tua') {
            $approvedEkskulIds = $this->approvedEkskulIdsForParent($user, $activeChildId);

            $query->where(function ($subQuery) use ($approvedEkskulIds): void {
                $subQuery->whereNull('id_ekskul');
                if ($approvedEkskulIds !== []) {
                    $subQuery->orWhereIn('id_ekskul', $approvedEkskulIds);
                }
            });
        }

        return $query
            ->orderByDesc('tanggal_dibuat')
            ->orderByDesc('id_pengumuman')
            ->get();
    }

    /**
     * Buat pengumuman baru dengan id_user dan tanggal_dibuat (Asia/Jakarta) dari server.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(User $actor, array $data): Pengumuman
    {
        return Pengumuman::query()->create([
            'id_ekskul' => isset($data['id_ekskul']) && $data['id_ekskul'] !== '' ? (int) $data['id_ekskul'] : null,
            'id_user' => $actor->id_user,
            'judul' => (string) $data['judul'],
            'isi' => (string) $data['isi'],
            'tanggal_dibuat' => Carbon::now('Asia/Jakarta')->format('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Perbarui pengumuman tanpa mengubah pembuat asli (id_user) maupun tanggal_dibuat.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Pengumuman $pengumuman, array $data): Pengumuman
    {
        $pengumuman->update([
            'id_ekskul' => isset($data['id_ekskul']) && $data['id_ekskul'] !== '' ? (int) $data['id_ekskul'] : null,
            'judul' => (string) $data['judul'],
            'isi' => (string) $data['isi'],
        ]);

        return $pengumuman->fresh(['ekstrakurikuler', 'user']);
    }

    /**
     * @return list<int>
     */
    private function approvedEkskulIdsForStudent(int $idSiswa): array
    {
        $tahunAjaran = (string) config('ekskulku.tahun_ajaran', '2026/2027');

        return Pendaftaran::query()
            ->where('id_siswa', $idSiswa)
            ->where('tahun_ajaran', $tahunAjaran)
            ->where('status', 'disetujui')
            ->pluck('id_ekskul')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    /**
     * @return list<int>
     */
    private function approvedEkskulIdsForParent(User $user, ?string $activeChildId): array
    {
        if ($activeChildId === null || $activeChildId === '') {
            return [];
        }

        $orangTua = $user->orangTua;
        if ($orangTua === null) {
            return [];
        }

        $ownsChild = $orangTua->siswa()
            ->where('id_siswa', (int) $activeChildId)
            ->exists();

        if (! $ownsChild) {
            return [];
        }

        return $this->approvedEkskulIdsForStudent((int) $activeChildId);
    }
}
