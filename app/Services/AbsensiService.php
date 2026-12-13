<?php

namespace App\Services;

use App\Models\Absensi;
use App\Models\Jadwal;
use App\Models\Pendaftaran;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AbsensiService
{
    public function listFor(User $user): Collection
    {
        $query = Absensi::query()
            ->with([
                'pendaftaran.siswa',
                'pendaftaran.ekstrakurikuler',
                'jadwal',
                'verifikator',
            ]);

        if ($user->role === 'siswa') {
            $siswa = $user->siswa;

            if (!$siswa) {
                return new Collection();
            }

            $query->whereHas('pendaftaran', function ($q) use ($siswa) {
                $q->where('id_siswa', $siswa->id_siswa);
            });
        } elseif ($user->role === 'pembina') {
            $pembina = $user->pembina;

            if (!$pembina) {
                return new Collection();
            }

            $query->whereHas('jadwal.ekstrakurikuler', function ($q) use ($pembina) {
                $q->where('id_pembina', $pembina->id_pembina);
            });
        } elseif ($user->role === 'orang_tua') {
            $orangTua = $user->orangTua;

            if (!$orangTua) {
                return new Collection();
            }

            $query->whereHas('pendaftaran.siswa', function ($q) use ($orangTua) {
                $q->where('id_orangtua', $orangTua->id_orangtua);
            });
        }

        return $query
            ->orderByDesc('tanggal')
            ->orderByDesc('id_absensi')
            ->get();
    }

    public function checkIn(User $user, int $idJadwal): Absensi
    {
        $siswa = $user->siswa;

        if (!$siswa) {
            throw ValidationException::withMessages([
                'jadwal' => 'Data siswa tidak ditemukan.',
            ]);
        }

        $jadwal = Jadwal::query()->findOrFail($idJadwal);

        $pendaftaran = Pendaftaran::query()
            ->where('id_siswa', $siswa->id_siswa)
            ->where('id_ekskul', $jadwal->id_ekskul)
            ->where('status', 'approved')
            ->first();

        if (!$pendaftaran) {
            throw ValidationException::withMessages([
                'jadwal' => 'Kamu belum memiliki pendaftaran yang disetujui untuk ekstrakurikuler ini.',
            ]);
        }

        return DB::transaction(function () use ($pendaftaran, $jadwal) {
            $existing = Absensi::query()
                ->where('id_pendaftaran', $pendaftaran->id_pendaftaran)
                ->where('id_jadwal', $jadwal->id_jadwal)
                ->whereDate('tanggal', today())
                ->first();

            if ($existing) {
                throw ValidationException::withMessages([
                    'jadwal' => 'Kehadiran untuk jadwal ini sudah dicatat hari ini.',
                ]);
            }

            return Absensi::query()->create([
                'id_pendaftaran' => $pendaftaran->id_pendaftaran,
                'id_jadwal' => $jadwal->id_jadwal,
                'tanggal' => today(),
                'waktu_checkin' => now(),
                'status_kehadiran' => 'menunggu_verifikasi',
            ]);
        });
    }

    public function recordManual(
        Pendaftaran $pendaftaran,
        Jadwal $jadwal,
        User $verifikator,
        string $status,
        ?string $keterangan = null
    ): Absensi {
        if ((int) $pendaftaran->id_ekskul !== (int) $jadwal->id_ekskul) {
            throw ValidationException::withMessages([
                'jadwal' => 'Jadwal tidak sesuai dengan ekstrakurikuler pendaftaran.',
            ]);
        }

        return Absensi::query()->create([
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'id_jadwal' => $jadwal->id_jadwal,
            'id_user_verifikator' => $verifikator->id_user,
            'tanggal' => today(),
            'status_kehadiran' => $status,
            'keterangan' => $keterangan,
            'waktu_verifikasi' => now(),
        ]);
    }

    public function verify(
        Absensi $absensi,
        User $verifikator,
        string $status,
        ?string $keterangan = null
    ): Absensi {
        if ($absensi->status_kehadiran !== 'menunggu_verifikasi') {
            throw ValidationException::withMessages([
                'status_kehadiran' => 'Absensi ini sudah diverifikasi.',
            ]);
        }

        $absensi->update([
            'status_kehadiran' => $status,
            'keterangan' => $keterangan,
            'id_user_verifikator' => $verifikator->id_user,
            'waktu_verifikasi' => now(),
        ]);

        return $absensi->fresh([
            'pendaftaran.siswa',
            'jadwal',
            'verifikator',
        ]);
    }
}
