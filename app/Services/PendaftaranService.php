<?php

namespace App\Services;

use App\Models\Ekstrakurikuler;
use App\Models\Pendaftaran;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class PendaftaranService
{
    public function listFor(User $user): Collection
    {
        $query = Pendaftaran::query()
            ->with(['siswa', 'ekstrakurikuler']);

        if ($user->role === 'siswa') {
            $siswa = $user->siswa;

            if (!$siswa) {
                return new Collection();
            }

            $query->where('id_siswa', $siswa->id_siswa);
        }

        return $query
            ->orderByDesc('tanggal_daftar')
            ->get();
    }

    public function create(User $user, array $data): Pendaftaran
    {
        $siswa = $user->siswa;

        if (!$siswa) {
            throw ValidationException::withMessages([
                'pendaftaran' => 'Data siswa tidak ditemukan.',
            ]);
        }

        $ekstrakurikuler = Ekstrakurikuler::query()
            ->findOrFail($data['id_ekskul']);

        $pendaftaran = Pendaftaran::query()->create([
            'id_siswa' => $siswa->id_siswa,
            'id_ekskul' => $ekstrakurikuler->id_ekskul,
            'tanggal_daftar' => now()->toDateString(),
            'tahun_ajaran' => config('ekskulku.tahun_ajaran'),
            'status' => 'pending',
        ]);

        return $pendaftaran->load([
            'siswa',
            'ekstrakurikuler',
        ]);
    }

    public function decide(
        Pendaftaran $pendaftaran,
        string $status
    ): Pendaftaran {
        if (!in_array($status, ['approved', 'rejected'], true)) {
            throw ValidationException::withMessages([
                'status' => 'Status keputusan tidak valid.',
            ]);
        }

        $pendaftaran->update([
            'status' => $status,
        ]);

        return $pendaftaran->fresh([
            'siswa',
            'ekstrakurikuler',
        ]);
    }
}
