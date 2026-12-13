<?php

namespace App\Services;

use App\Http\Requests\Finance\StorePembayaranRequest;
use App\Models\Pembayaran;
use App\Models\Pendaftaran;
use App\Models\Tagihan;
use App\Models\User;
use App\Support\Money\DecimalCents;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BillingService
{
    /**
     * Ambil daftar tagihan terotorisasi sesuai role, diurutkan deterministik dari terbaru.
     *
     * @return Collection<int, Tagihan>
     */
    public function listTagihanFor(User $user, ?string $activeChildId = null): Collection
    {
        $query = Tagihan::query()
            ->with(['pendaftaran.siswa', 'pendaftaran.ekstrakurikuler', 'pembayaran']);

        if ($user->role === 'siswa') {
            $siswa = $user->siswa;
            if ($siswa === null) {
                return new Collection;
            }

            $query->whereHas('pendaftaran', fn ($q) => $q->where('id_siswa', $siswa->id_siswa));
        } elseif ($user->role === 'orang_tua') {
            if ($activeChildId === null || $activeChildId === '') {
                return new Collection;
            }

            $orangTua = $user->orangTua;
            if ($orangTua === null) {
                return new Collection;
            }

            $ownsChild = $orangTua->siswa()
                ->where('id_siswa', (int) $activeChildId)
                ->exists();

            if (! $ownsChild) {
                return new Collection;
            }

            $query->whereHas('pendaftaran', fn ($q) => $q->where('id_siswa', (int) $activeChildId));
        }

        return $query
            ->orderByDesc('tanggal_tagihan')
            ->orderByDesc('id_tagihan')
            ->get();
    }

    /**
     * Buat tagihan baru dengan lock pendaftaran berstatus disetujui dan cek keunikan.
     *
     * @param  array<string, mixed>  $data
     */
    public function createTagihan(array $data): Tagihan
    {
        $idPendaftaran = (int) $data['id_pendaftaran'];
        $jenisTagihan = mb_strtolower(trim((string) $data['jenis_tagihan']));
        $periode = $this->normalizePeriode((string) $data['periode']);
        $nominalCents = DecimalCents::parsePositive((string) $data['nominal']);

        return DB::transaction(function () use ($idPendaftaran, $jenisTagihan, $periode, $nominalCents, $data): Tagihan {
            $pendaftaran = Pendaftaran::query()
                ->whereKey($idPendaftaran)
                ->lockForUpdate()
                ->first();

            if ($pendaftaran === null || $pendaftaran->status !== 'disetujui') {
                throw ValidationException::withMessages([
                    'id_pendaftaran' => 'Tagihan hanya dapat dibuat untuk pendaftaran yang sudah disetujui.',
                ]);
            }

            $duplicateExists = Tagihan::query()
                ->where('id_pendaftaran', $idPendaftaran)
                ->where('jenis_tagihan', $jenisTagihan)
                ->whereRaw('LOWER(periode) = ?', [mb_strtolower($periode)])
                ->exists();

            if ($duplicateExists) {
                throw ValidationException::withMessages([
                    'periode' => 'Tagihan untuk pendaftaran, jenis, dan periode ini sudah terdaftar.',
                ]);
            }

            return Tagihan::query()->create([
                'id_pendaftaran' => $idPendaftaran,
                'jenis_tagihan' => $jenisTagihan,
                'nominal' => DecimalCents::format($nominalCents),
                'periode' => $periode,
                'tanggal_tagihan' => (string) $data['tanggal_tagihan'],
                'jatuh_tempo' => (string) $data['jatuh_tempo'],
                'status_tagihan' => 'belum_lunas',
            ]);
        });
    }

    /**
     * Perbarui tagihan dengan hirarki lock parent -> child (pendaftaran -> tagihan -> pembayaran).
     *
     * @param  array<string, mixed>  $data
     */
    public function updateTagihan(Tagihan $tagihan, array $data): Tagihan
    {
        $targetPendaftaranId = (int) $data['id_pendaftaran'];
        $jenisTagihan = mb_strtolower(trim((string) $data['jenis_tagihan']));
        $periode = $this->normalizePeriode((string) $data['periode']);
        $nominalCents = DecimalCents::parsePositive((string) $data['nominal']);

        return DB::transaction(function () use ($tagihan, $targetPendaftaranId, $jenisTagihan, $periode, $nominalCents, $data): Tagihan {
            $initialPendaftaranId = (int) $tagihan->id_pendaftaran;
            $lockIds = $initialPendaftaranId === $targetPendaftaranId
                ? [$targetPendaftaranId]
                : [min($initialPendaftaranId, $targetPendaftaranId), max($initialPendaftaranId, $targetPendaftaranId)];

            $lockedPendaftarans = [];
            foreach ($lockIds as $pendaftaranId) {
                $locked = Pendaftaran::query()->whereKey($pendaftaranId)->lockForUpdate()->first();
                if ($locked !== null) {
                    $lockedPendaftarans[$pendaftaranId] = $locked;
                }
            }

            $lockedTagihan = Tagihan::query()
                ->whereKey($tagihan->id_tagihan)
                ->lockForUpdate()
                ->firstOrFail();

            $targetPendaftaran = $lockedPendaftarans[$targetPendaftaranId] ?? null;
            if ($targetPendaftaran === null || $targetPendaftaran->status !== 'disetujui') {
                throw ValidationException::withMessages([
                    'id_pendaftaran' => 'Tagihan hanya dapat dikaitkan dengan pendaftaran berstatus disetujui.',
                ]);
            }

            if ($targetPendaftaranId !== (int) $lockedTagihan->id_pendaftaran && $lockedTagihan->pembayaran()->exists()) {
                throw ValidationException::withMessages([
                    'id_pendaftaran' => 'Tagihan yang sudah memiliki catatan pembayaran tidak dapat dipindahkan ke pendaftaran lain.',
                ]);
            }

            $duplicateExists = Tagihan::query()
                ->where('id_pendaftaran', $targetPendaftaranId)
                ->where('jenis_tagihan', $jenisTagihan)
                ->whereRaw('LOWER(periode) = ?', [mb_strtolower($periode)])
                ->where('id_tagihan', '!=', $lockedTagihan->id_tagihan)
                ->exists();

            if ($duplicateExists) {
                throw ValidationException::withMessages([
                    'periode' => 'Tagihan untuk pendaftaran, jenis, dan periode ini sudah terdaftar.',
                ]);
            }

            $verifiedCents = $this->verifiedCentsForTagihan($lockedTagihan);
            if ($nominalCents < $verifiedCents) {
                throw ValidationException::withMessages([
                    'nominal' => 'Nominal tagihan tidak boleh lebih kecil dari total pembayaran yang sudah terverifikasi.',
                ]);
            }

            $lockedTagihan->update([
                'id_pendaftaran' => $targetPendaftaranId,
                'jenis_tagihan' => $jenisTagihan,
                'nominal' => DecimalCents::format($nominalCents),
                'periode' => $periode,
                'tanggal_tagihan' => (string) $data['tanggal_tagihan'],
                'jatuh_tempo' => (string) $data['jatuh_tempo'],
                'status_tagihan' => DecimalCents::computeStatus($nominalCents, $verifiedCents),
            ]);

            return $lockedTagihan->fresh(['pendaftaran.siswa', 'pendaftaran.ekstrakurikuler', 'pembayaran']);
        });
    }

    /**
     * Ambil daftar pembayaran tagihan terurut deterministik dari terbaru.
     *
     * @return Collection<int, Pembayaran>
     */
    public function listPembayaranFor(Tagihan $tagihan): Collection
    {
        return $tagihan->pembayaran()
            ->orderByDesc('tanggal_bayar')
            ->orderByDesc('id_pembayaran')
            ->get();
    }

    /**
     * Catat pembayaran baru berstatus awal menunggu dan id_verifikator null.
     *
     * @param  array<string, mixed>  $data
     */
    public function recordPembayaran(Tagihan $tagihan, array $data): Pembayaran
    {
        $jumlahCents = DecimalCents::parsePositive((string) $data['jumlah_bayar']);
        $metode = mb_strtolower(trim((string) $data['metode_pembayaran']));
        $tanggalBayar = StorePembayaranRequest::parseDateTime(isset($data['tanggal_bayar']) ? (string) $data['tanggal_bayar'] : null)
            ?? Carbon::now('Asia/Jakarta')->format('Y-m-d H:i:s');

        $keterangan = isset($data['keterangan']) && is_string($data['keterangan'])
            ? (trim($data['keterangan']) === '' ? null : trim($data['keterangan']))
            : null;

        return DB::transaction(function () use ($tagihan, $jumlahCents, $metode, $tanggalBayar, $keterangan): Pembayaran {
            $lockedTagihan = Tagihan::query()
                ->whereKey($tagihan->id_tagihan)
                ->lockForUpdate()
                ->firstOrFail();

            return Pembayaran::query()->create([
                'id_tagihan' => $lockedTagihan->id_tagihan,
                'id_verifikator' => null,
                'tanggal_bayar' => $tanggalBayar,
                'jumlah_bayar' => DecimalCents::format($jumlahCents),
                'metode_pembayaran' => $metode,
                'status_verifikasi' => 'menunggu',
                'keterangan' => $keterangan,
            ]);
        });
    }

    /**
     * Verifikasi pembayaran secara atomik dengan lock tagihan -> pembayaran dan cek idempotensi.
     */
    public function verifyPembayaran(Pembayaran $pembayaran, User $admin, string $keputusan): Pembayaran
    {
        return DB::transaction(function () use ($pembayaran, $admin, $keputusan): Pembayaran {
            $lockedTagihan = Tagihan::query()
                ->whereKey($pembayaran->id_tagihan)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedPembayaran = Pembayaran::query()
                ->whereKey($pembayaran->id_pembayaran)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPembayaran->status_verifikasi !== 'menunggu') {
                if ($lockedPembayaran->status_verifikasi === $keputusan) {
                    return $lockedPembayaran;
                }

                throw ValidationException::withMessages([
                    'keputusan' => 'Pembayaran yang sudah berstatus final tidak dapat diubah ke keputusan berlawanan.',
                ]);
            }

            $nominalCents = DecimalCents::parsePositive((string) $lockedTagihan->nominal);
            $verifiedCents = $this->verifiedCentsForTagihan($lockedTagihan);

            if ($keputusan === 'terverifikasi') {
                $paymentCents = DecimalCents::parsePositive((string) $lockedPembayaran->jumlah_bayar);

                if (($verifiedCents + $paymentCents) > $nominalCents) {
                    throw ValidationException::withMessages([
                        'keputusan' => 'Total pembayaran terverifikasi tidak boleh melebihi nominal tagihan.',
                    ]);
                }

                $verifiedCents += $paymentCents;
            }

            $lockedPembayaran->update([
                'status_verifikasi' => $keputusan,
                'id_verifikator' => $admin->id_user,
            ]);

            $lockedTagihan->update([
                'status_tagihan' => DecimalCents::computeStatus($nominalCents, $verifiedCents),
            ]);

            return $lockedPembayaran->fresh();
        });
    }

    private function verifiedCentsForTagihan(Tagihan $tagihan): int
    {
        $payments = Pembayaran::query()
            ->where('id_tagihan', $tagihan->id_tagihan)
            ->where('status_verifikasi', 'terverifikasi')
            ->lockForUpdate()
            ->get(['jumlah_bayar']);

        $totalCents = 0;
        foreach ($payments as $payment) {
            $totalCents += DecimalCents::parseNonNegative((string) $payment->jumlah_bayar);
        }

        return $totalCents;
    }

    private function normalizePeriode(string $periode): string
    {
        $collapsed = preg_replace('/\s+/', ' ', trim($periode));

        return is_string($collapsed) ? $collapsed : trim($periode);
    }
}
