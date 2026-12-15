<?php

namespace App\Services;

use App\Models\Ekstrakurikuler;
use App\Models\Jadwal;
use App\Models\Pendaftaran;
use App\Models\Siswa;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PendaftaranService
{
    private const MAX_APPROVED_PER_YEAR = 2;

    /**
     * Daftar pendaftaran untuk role admin dan siswa (urut deterministik dari terbaru).
     *
     * @return Collection<int, Pendaftaran>
     */
    public function listFor(User $user): Collection
    {
        $query = Pendaftaran::query()
            ->with(['siswa', 'ekstrakurikuler']);

        if ($user->role === 'siswa') {
            $siswa = $user->siswa;
            if ($siswa === null) {
                return new Collection;
            }

            $query->where('id_siswa', $siswa->id_siswa);
        }

        return $query
            ->orderByDesc('tanggal_daftar')
            ->orderByDesc('id_pendaftaran')
            ->get();
    }

    /**
     * Daftar anggota aktif (status disetujui pada tahun ajaran aktif) sesuai scope 4 role.
     *
     * @return Collection<int, Pendaftaran>
     */
    public function listApprovedMembersFor(
        User $user,
        ?string $activeChildId = null,
        ?int $filterEkskulId = null
    ): Collection {
        $tahunAjaran = (string) config('ekskulku.tahun_ajaran', '2026/2027');

        $query = Pendaftaran::query()
            ->with(['siswa', 'ekstrakurikuler'])
            ->where('tahun_ajaran', $tahunAjaran)
            ->where('status', 'disetujui');

        if ($user->role === 'pembina') {
            $ownedIds = $this->ownedEkskulIdsFor($user);
            if ($ownedIds === []) {
                return new Collection;
            }

            if ($filterEkskulId !== null) {
                $query->where('id_ekskul', $filterEkskulId);
            } else {
                $query->whereIn('id_ekskul', $ownedIds);
            }
        } elseif ($user->role === 'admin' && $filterEkskulId !== null) {
            $query->where('id_ekskul', $filterEkskulId);
        } elseif ($user->role === 'siswa') {
            $siswa = $user->siswa;
            if ($siswa === null) {
                return new Collection;
            }

            $query->where('id_siswa', $siswa->id_siswa);
        } elseif ($user->role === 'orang_tua') {
            $orangTua = $user->orangTua;
            if ($orangTua === null || $activeChildId === null || $activeChildId === '') {
                return new Collection;
            }

            $ownsChild = $orangTua->siswa()
                ->where('id_siswa', (int) $activeChildId)
                ->exists();

            if (! $ownsChild) {
                return new Collection;
            }

            $query->where('id_siswa', (int) $activeChildId);
        }

        return $query
            ->orderBy('id_pendaftaran')
            ->get();
    }

    /**
     * @return list<int>
     */
    public function ownedEkskulIdsFor(User $user): array
    {
        $pembina = $user->pembina;
        if ($pembina === null) {
            return [];
        }

        return Ekstrakurikuler::query()
            ->where('id_pembina', $pembina->id_pembina)
            ->orderBy('id_ekskul')
            ->pluck('id_ekskul')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    /**
     * Ajukan pendaftaran baru dengan transaksi, lock siswa, anti-duplikat, batas 2, dan cek bentrok jadwal.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(User $user, array $data): Pendaftaran
    {
        $siswa = $user->siswa;
        if ($siswa === null) {
            throw ValidationException::withMessages([
                'id_ekskul' => 'Data profil siswa tidak ditemukan.',
            ]);
        }

        $idEkskul = (int) $data['id_ekskul'];
        $tahunAjaran = (string) config('ekskulku.tahun_ajaran', '2026/2027');

        try {
            return DB::transaction(function () use ($siswa, $idEkskul, $tahunAjaran): Pendaftaran {
                $lockedSiswa = Siswa::query()
                    ->whereKey($siswa->id_siswa)
                    ->lockForUpdate()
                    ->firstOrFail();

                $ekstrakurikuler = Ekstrakurikuler::query()->findOrFail($idEkskul);

                $duplicate = Pendaftaran::query()
                    ->where('id_siswa', $lockedSiswa->id_siswa)
                    ->where('id_ekskul', $ekstrakurikuler->id_ekskul)
                    ->where('tahun_ajaran', $tahunAjaran)
                    ->exists();

                if ($duplicate) {
                    throw ValidationException::withMessages([
                        'id_ekskul' => 'Kamu sudah pernah mendaftar pada ekstrakurikuler ini di tahun ajaran aktif.',
                    ]);
                }

                $approvedCount = Pendaftaran::query()
                    ->where('id_siswa', $lockedSiswa->id_siswa)
                    ->where('tahun_ajaran', $tahunAjaran)
                    ->where('status', 'disetujui')
                    ->count();

                if ($approvedCount >= self::MAX_APPROVED_PER_YEAR) {
                    throw ValidationException::withMessages([
                        'id_ekskul' => 'Maksimal 2 keanggotaan ekstrakurikuler yang disetujui pada tahun ajaran aktif.',
                    ]);
                }

                if ($this->hasScheduleConflict($lockedSiswa->id_siswa, $ekstrakurikuler->id_ekskul, $tahunAjaran)) {
                    throw ValidationException::withMessages([
                        'id_ekskul' => 'Jadwal ekstrakurikuler bentrok dengan keanggotaan aktif yang sudah disetujui.',
                    ]);
                }

                $pendaftaran = Pendaftaran::query()->create([
                    'id_siswa' => $lockedSiswa->id_siswa,
                    'id_ekskul' => $ekstrakurikuler->id_ekskul,
                    'tanggal_daftar' => Carbon::now('Asia/Jakarta')->format('Y-m-d'),
                    'tahun_ajaran' => $tahunAjaran,
                    'status' => 'menunggu',
                ]);

                return $pendaftaran->load(['siswa', 'ekstrakurikuler']);
            });
        } catch (UniqueConstraintViolationException|QueryException $e) {
            $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
            if ($e instanceof UniqueConstraintViolationException || in_array($sqlState, ['23505', '23000'], true)) {
                throw ValidationException::withMessages([
                    'id_ekskul' => 'Kamu sudah pernah mendaftar pada ekstrakurikuler ini di tahun ajaran aktif.',
                ]);
            }

            throw $e;
        }
    }

    /**
     * Tetapkan keputusan Admin atas pendaftaran menunggu dengan lock Siswa -> Pendaftaran.
     */
    public function decide(Pendaftaran $pendaftaran, string $keputusan): Pendaftaran
    {
        if (! in_array($keputusan, ['disetujui', 'ditolak'], true)) {
            throw ValidationException::withMessages([
                'keputusan' => 'Keputusan pendaftaran tidak valid.',
            ]);
        }

        return DB::transaction(function () use ($pendaftaran, $keputusan): Pendaftaran {
            $lockedSiswa = Siswa::query()
                ->whereKey($pendaftaran->id_siswa)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedPendaftaran = Pendaftaran::query()
                ->whereKey($pendaftaran->id_pendaftaran)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPendaftaran->status !== 'menunggu') {
                throw ValidationException::withMessages([
                    'keputusan' => 'Pendaftaran yang sudah memiliki keputusan akhir tidak dapat diubah kembali.',
                ]);
            }

            if ($keputusan === 'disetujui') {
                $approvedCount = Pendaftaran::query()
                    ->where('id_siswa', $lockedSiswa->id_siswa)
                    ->where('tahun_ajaran', $lockedPendaftaran->tahun_ajaran)
                    ->where('status', 'disetujui')
                    ->where('id_pendaftaran', '!=', $lockedPendaftaran->id_pendaftaran)
                    ->count();

                if ($approvedCount >= self::MAX_APPROVED_PER_YEAR) {
                    throw ValidationException::withMessages([
                        'keputusan' => 'Siswa sudah mencapai batas maksimal 2 keanggotaan disetujui pada tahun ajaran ini.',
                    ]);
                }

                if ($this->hasScheduleConflict(
                    $lockedSiswa->id_siswa,
                    $lockedPendaftaran->id_ekskul,
                    $lockedPendaftaran->tahun_ajaran,
                    $lockedPendaftaran->id_pendaftaran
                )) {
                    throw ValidationException::withMessages([
                        'keputusan' => 'Jadwal ekstrakurikuler bentrok dengan keanggotaan aktif siswa.',
                    ]);
                }
            }

            $lockedPendaftaran->update([
                'status' => $keputusan,
            ]);

            return $lockedPendaftaran->fresh(['siswa', 'ekstrakurikuler']);
        });
    }

    /**
     * Periksa bentrok jadwal (startA < endB && endA > startB pada hari yang sama)
     * dengan menormalisasi waktu ke HH:MM:SS / integer detik.
     */
    private function hasScheduleConflict(
        int $idSiswa,
        int $targetEkskulId,
        string $tahunAjaran,
        ?int $excludePendaftaranId = null
    ): bool {
        $targetSchedules = Jadwal::query()
            ->where('id_ekskul', $targetEkskulId)
            ->get(['hari', 'jam_mulai', 'jam_selesai']);

        if ($targetSchedules->isEmpty()) {
            return false;
        }

        $approvedEkskulIds = Pendaftaran::query()
            ->where('id_siswa', $idSiswa)
            ->where('tahun_ajaran', $tahunAjaran)
            ->where('status', 'disetujui')
            ->when(
                $excludePendaftaranId !== null,
                fn ($q) => $q->where('id_pendaftaran', '!=', $excludePendaftaranId)
            )
            ->pluck('id_ekskul')
            ->all();

        if ($approvedEkskulIds === []) {
            return false;
        }

        $existingSchedules = Jadwal::query()
            ->whereIn('id_ekskul', $approvedEkskulIds)
            ->get(['hari', 'jam_mulai', 'jam_selesai']);

        foreach ($targetSchedules as $target) {
            $targetDay = mb_strtolower(trim((string) $target->hari));
            $startA = $this->timeToSeconds((string) $target->jam_mulai);
            $endA = $this->timeToSeconds((string) $target->jam_selesai);

            foreach ($existingSchedules as $existing) {
                if (mb_strtolower(trim((string) $existing->hari)) !== $targetDay) {
                    continue;
                }

                $startB = $this->timeToSeconds((string) $existing->jam_mulai);
                $endB = $this->timeToSeconds((string) $existing->jam_selesai);

                if ($startA < $endB && $endA > $startB) {
                    return true;
                }
            }
        }

        return false;
    }

    private function timeToSeconds(string $rawTime): int
    {
        $normalized = $this->normalizeTime($rawTime);
        [$hours, $minutes, $seconds] = array_map('intval', explode(':', $normalized));

        return ($hours * 3600) + ($minutes * 60) + $seconds;
    }

    private function normalizeTime(string $rawTime): string
    {
        $trimmed = trim($rawTime);

        if (preg_match('/^([0-9]{2}):([0-9]{2})$/', $trimmed) === 1) {
            return $trimmed.':00';
        }

        if (preg_match('/^([0-9]{2}):([0-9]{2}):([0-9]{2})$/', $trimmed) === 1) {
            return $trimmed;
        }

        return Carbon::parse($trimmed)->format('H:i:s');
    }
}
