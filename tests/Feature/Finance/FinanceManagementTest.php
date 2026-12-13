<?php

namespace Tests\Feature\Finance;

use App\Models\Ekstrakurikuler;
use App\Models\OrangTua;
use App\Models\Pembayaran;
use App\Models\Pembina;
use App\Models\Pendaftaran;
use App\Models\Siswa;
use App\Models\Tagihan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FinanceManagementTest extends TestCase
{
    private User $admin;

    private User $pembinaUser;

    private User $ortuAUser;

    private User $ortuTanpaAnakUser;

    private User $siswaAUser;

    private User $siswaBUser;

    private User $siswaCUser;

    private Pendaftaran $pendaftaranSiswaAApproved;

    private Pendaftaran $pendaftaranSiswaAPending;

    private Pendaftaran $pendaftaranSiswaBApproved;

    private Pendaftaran $pendaftaranSiswaCApproved;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertFalse((bool) config('ekskulku.mock'), 'FinanceManagementTest wajib berjalan pada EKSKULKU_MOCK=false.');
        $this->assertTrue(app()->environment('testing'), 'FinanceManagementTest wajib berjalan pada APP_ENV=testing.');

        $connection = config('database.default');
        $database = config("database.connections.{$connection}.database");

        if ($connection === 'sqlite' && $database === ':memory:') {
            DB::statement('PRAGMA foreign_keys = ON');

            Schema::dropIfExists('pembayaran');
            Schema::dropIfExists('tagihan');
            Schema::dropIfExists('pendaftaran');
            Schema::dropIfExists('ekstrakurikuler');
            Schema::dropIfExists('siswa');
            Schema::dropIfExists('pembina');
            Schema::dropIfExists('orang_tua');
            Schema::dropIfExists('users');

            Schema::create('users', function (Blueprint $table): void {
                $table->id('id_user');
                $table->string('nama', 100);
                $table->string('email', 100)->unique();
                $table->string('password', 255);
                $table->string('role', 20);
                $table->string('status_akun', 20)->default('aktif');
                $table->timestamps();
            });

            Schema::create('orang_tua', function (Blueprint $table): void {
                $table->id('id_orangtua');
                $table->foreignId('id_user')->unique()->constrained('users', 'id_user');
                $table->string('nama_orangtua', 100);
                $table->string('nomor_hp', 15)->nullable();
                $table->text('alamat')->nullable();
            });

            Schema::create('pembina', function (Blueprint $table): void {
                $table->id('id_pembina');
                $table->foreignId('id_user')->unique()->constrained('users', 'id_user');
                $table->string('nama_pembina', 100);
                $table->string('nomor_hp', 15)->nullable();
                $table->string('email', 100)->nullable();
            });

            Schema::create('siswa', function (Blueprint $table): void {
                $table->id('id_siswa');
                $table->foreignId('id_user')->unique()->constrained('users', 'id_user');
                $table->foreignId('id_orangtua')->constrained('orang_tua', 'id_orangtua');
                $table->string('nisn', 10)->unique();
                $table->string('nama', 100);
                $table->string('kelas', 20);
                $table->string('jenis_kelamin', 15);
                $table->text('alamat')->nullable();
                $table->string('nomor_hp', 15)->nullable();
            });

            Schema::create('ekstrakurikuler', function (Blueprint $table): void {
                $table->id('id_ekskul');
                $table->foreignId('id_pembina')->constrained('pembina', 'id_pembina');
                $table->string('nama_ekskul', 100);
                $table->text('deskripsi')->nullable();
                $table->text('visi')->nullable();
                $table->text('misi')->nullable();
            });

            Schema::create('pendaftaran', function (Blueprint $table): void {
                $table->id('id_pendaftaran');
                $table->foreignId('id_siswa')->constrained('siswa', 'id_siswa');
                $table->foreignId('id_ekskul')->constrained('ekstrakurikuler', 'id_ekskul');
                $table->date('tanggal_daftar');
                $table->string('tahun_ajaran', 20);
                $table->string('status', 20)->default('menunggu');
                $table->unique(['id_siswa', 'id_ekskul', 'tahun_ajaran']);
            });

            DB::statement(<<<'SQL'
                CREATE TABLE tagihan (
                    id_tagihan INTEGER PRIMARY KEY AUTOINCREMENT,
                    id_pendaftaran INTEGER NOT NULL,
                    jenis_tagihan VARCHAR(20) NOT NULL,
                    nominal NUMERIC(12,2) NOT NULL CHECK (nominal > 0),
                    periode VARCHAR(30) NOT NULL,
                    tanggal_tagihan DATE NOT NULL,
                    jatuh_tempo DATE NOT NULL,
                    status_tagihan VARCHAR(20) NOT NULL DEFAULT 'belum_lunas' CHECK (status_tagihan IN ('belum_lunas', 'sebagian', 'lunas')),
                    FOREIGN KEY (id_pendaftaran) REFERENCES pendaftaran(id_pendaftaran),
                    CHECK (jatuh_tempo >= tanggal_tagihan)
                )
            SQL);

            DB::statement(<<<'SQL'
                CREATE TABLE pembayaran (
                    id_pembayaran INTEGER PRIMARY KEY AUTOINCREMENT,
                    id_tagihan INTEGER NOT NULL,
                    id_verifikator INTEGER NULL,
                    tanggal_bayar DATETIME NOT NULL,
                    jumlah_bayar NUMERIC(12,2) NOT NULL CHECK (jumlah_bayar > 0),
                    metode_pembayaran VARCHAR(20) NOT NULL,
                    status_verifikasi VARCHAR(20) NOT NULL DEFAULT 'menunggu' CHECK (status_verifikasi IN ('menunggu', 'terverifikasi', 'ditolak')),
                    keterangan TEXT NULL,
                    FOREIGN KEY (id_tagihan) REFERENCES tagihan(id_tagihan),
                    FOREIGN KEY (id_verifikator) REFERENCES users(id_user),
                    CHECK (status_verifikasi = 'menunggu' OR id_verifikator IS NOT NULL)
                )
            SQL);
        } else {
            $this->fail('Koneksi database test bukan sqlite :memory: terisolasi; gagal tertutup demi keamanan Supabase bersama.');
        }

        $this->admin = User::query()->create([
            'nama' => 'Admin Keuangan',
            'email' => 'admin@example.com',
            'password' => 'secret123',
            'role' => 'admin',
            'status_akun' => 'aktif',
        ]);

        $this->pembinaUser = User::query()->create([
            'nama' => 'Pembina Pramuka',
            'email' => 'pembina@example.com',
            'password' => 'secret123',
            'role' => 'pembina',
            'status_akun' => 'aktif',
        ]);
        $pembina = Pembina::query()->create([
            'id_user' => $this->pembinaUser->id_user,
            'nama_pembina' => 'Pembina Pramuka',
            'email' => 'pembina@example.com',
        ]);

        $pramuka = Ekstrakurikuler::query()->create([
            'id_pembina' => $pembina->id_pembina,
            'nama_ekskul' => 'Pramuka',
        ]);
        $basket = Ekstrakurikuler::query()->create([
            'id_pembina' => $pembina->id_pembina,
            'nama_ekskul' => 'Basket',
        ]);

        $this->ortuAUser = User::query()->create([
            'nama' => 'Orang Tua A',
            'email' => 'ortu-a@example.com',
            'password' => 'secret123',
            'role' => 'orang_tua',
            'status_akun' => 'aktif',
        ]);
        $ortuA = OrangTua::query()->create([
            'id_user' => $this->ortuAUser->id_user,
            'nama_orangtua' => 'Orang Tua A',
        ]);

        $this->ortuTanpaAnakUser = User::query()->create([
            'nama' => 'Orang Tua Kosong',
            'email' => 'ortu-empty@example.com',
            'password' => 'secret123',
            'role' => 'orang_tua',
            'status_akun' => 'aktif',
        ]);
        OrangTua::query()->create([
            'id_user' => $this->ortuTanpaAnakUser->id_user,
            'nama_orangtua' => 'Orang Tua Kosong',
        ]);

        $ortuBUser = User::query()->create([
            'nama' => 'Orang Tua B',
            'email' => 'ortu-b@example.com',
            'password' => 'secret123',
            'role' => 'orang_tua',
            'status_akun' => 'aktif',
        ]);
        $ortuB = OrangTua::query()->create([
            'id_user' => $ortuBUser->id_user,
            'nama_orangtua' => 'Orang Tua B',
        ]);

        $this->siswaAUser = User::query()->create([
            'nama' => 'Siswa A',
            'email' => 'siswa-a@example.com',
            'password' => 'secret123',
            'role' => 'siswa',
            'status_akun' => 'aktif',
        ]);
        $siswaA = Siswa::query()->create([
            'id_user' => $this->siswaAUser->id_user,
            'id_orangtua' => $ortuA->id_orangtua,
            'nisn' => '0000000001',
            'nama' => 'Siswa A',
            'kelas' => 'X',
            'jenis_kelamin' => 'Laki-laki',
        ]);

        $this->siswaBUser = User::query()->create([
            'nama' => 'Siswa B',
            'email' => 'siswa-b@example.com',
            'password' => 'secret123',
            'role' => 'siswa',
            'status_akun' => 'aktif',
        ]);
        $siswaB = Siswa::query()->create([
            'id_user' => $this->siswaBUser->id_user,
            'id_orangtua' => $ortuA->id_orangtua,
            'nisn' => '0000000002',
            'nama' => 'Siswa B',
            'kelas' => 'XI',
            'jenis_kelamin' => 'Perempuan',
        ]);

        $this->siswaCUser = User::query()->create([
            'nama' => 'Siswa C',
            'email' => 'siswa-c@example.com',
            'password' => 'secret123',
            'role' => 'siswa',
            'status_akun' => 'aktif',
        ]);
        $siswaC = Siswa::query()->create([
            'id_user' => $this->siswaCUser->id_user,
            'id_orangtua' => $ortuB->id_orangtua,
            'nisn' => '0000000003',
            'nama' => 'Siswa C',
            'kelas' => 'X',
            'jenis_kelamin' => 'Laki-laki',
        ]);

        $this->pendaftaranSiswaAApproved = Pendaftaran::query()->create([
            'id_siswa' => $siswaA->id_siswa,
            'id_ekskul' => $pramuka->id_ekskul,
            'tanggal_daftar' => '2026-07-20',
            'tahun_ajaran' => '2026/2027',
            'status' => 'disetujui',
        ]);
        $this->pendaftaranSiswaAPending = Pendaftaran::query()->create([
            'id_siswa' => $siswaA->id_siswa,
            'id_ekskul' => $basket->id_ekskul,
            'tanggal_daftar' => '2026-07-21',
            'tahun_ajaran' => '2026/2027',
            'status' => 'menunggu',
        ]);
        $this->pendaftaranSiswaBApproved = Pendaftaran::query()->create([
            'id_siswa' => $siswaB->id_siswa,
            'id_ekskul' => $basket->id_ekskul,
            'tanggal_daftar' => '2026-07-22',
            'tahun_ajaran' => '2026/2027',
            'status' => 'disetujui',
        ]);
        $this->pendaftaranSiswaCApproved = Pendaftaran::query()->create([
            'id_siswa' => $siswaC->id_siswa,
            'id_ekskul' => $pramuka->id_ekskul,
            'tanggal_daftar' => '2026-07-23',
            'tahun_ajaran' => '2026/2027',
            'status' => 'disetujui',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_fin_01_validates_duplicate_nominal_dates_pending_registration_and_edit_constraints(): void
    {
        // Pendaftaran berstatus menunggu ditolak
        $this->actingAs($this->admin)
            ->from('/tagihan/create')
            ->post('/tagihan', [
                'id_pendaftaran' => (string) $this->pendaftaranSiswaAPending->id_pendaftaran,
                'jenis_tagihan' => 'iuran',
                'nominal' => '75000.00',
                'periode' => 'Agustus 2026',
                'tanggal_tagihan' => '2026-08-01',
                'jatuh_tempo' => '2026-08-10',
            ])
            ->assertSessionHasErrors('id_pendaftaran');

        // Nominal 0, negatif, notasi ilmiah, > 2 desimal ditolak; jatuh_tempo < tanggal_tagihan ditolak
        foreach (['0', '0.00', '-1000', '1e5', '50000.123'] as $badNominal) {
            $this->actingAs($this->admin)
                ->from('/tagihan/create')
                ->post('/tagihan', [
                    'id_pendaftaran' => (string) $this->pendaftaranSiswaAApproved->id_pendaftaran,
                    'jenis_tagihan' => 'iuran',
                    'nominal' => $badNominal,
                    'periode' => 'Agustus 2026',
                    'tanggal_tagihan' => '2026-08-10',
                    'jatuh_tempo' => '2026-08-01',
                ])
                ->assertSessionHasErrors(['nominal', 'jatuh_tempo']);
        }

        // Create tagihan valid dengan spasi ganda pada periode -> dirapikan
        $this->actingAs($this->admin)
            ->post('/tagihan', [
                'id_pendaftaran' => (string) $this->pendaftaranSiswaAApproved->id_pendaftaran,
                'jenis_tagihan' => 'iuran',
                'nominal' => '75000.00',
                'periode' => '  Agustus   2026 ',
                'tanggal_tagihan' => '2026-08-01',
                'jatuh_tempo' => '2026-08-10',
            ])
            ->assertRedirect(route('tagihan.index'))
            ->assertSessionHas('success');

        $tagihan = Tagihan::query()->firstOrFail();
        $this->assertSame('Agustus 2026', $tagihan->periode);
        $this->assertSame('belum_lunas', $tagihan->status_tagihan);

        // Duplikat kombinasi pendaftaran + jenis + periode (beda kapitalisasi/spasi) ditolak
        $this->actingAs($this->admin)
            ->from('/tagihan/create')
            ->post('/tagihan', [
                'id_pendaftaran' => (string) $this->pendaftaranSiswaAApproved->id_pendaftaran,
                'jenis_tagihan' => 'iuran',
                'nominal' => '50000.00',
                'periode' => 'agustus   2026',
                'tanggal_tagihan' => '2026-08-01',
                'jatuh_tempo' => '2026-08-10',
            ])
            ->assertSessionHasErrors('periode');

        // Catat dan verifikasi pembayaran 25000.00
        $this->actingAs($this->admin)
            ->post("/tagihan/{$tagihan->id_tagihan}/pembayaran", [
                'jumlah_bayar' => '25000.00',
                'metode_pembayaran' => 'tunai',
                'tanggal_bayar' => '2026-08-02T10:15',
                'keterangan' => 'Cicilan 1',
            ])
            ->assertRedirect(route('pembayaran.index', ['tagihan' => $tagihan->id_tagihan]));

        $pembayaran = Pembayaran::query()->firstOrFail();
        $this->assertSame('2026-08-02 10:15:00', $pembayaran->getRawOriginal('tanggal_bayar'));

        $this->actingAs($this->admin)
            ->patch("/pembayaran/{$pembayaran->id_pembayaran}/verifikasi", [
                'keputusan' => 'terverifikasi',
            ])
            ->assertRedirect(route('pembayaran.index', ['tagihan' => $tagihan->id_tagihan]));

        // Edit memindahkan id_pendaftaran yang sudah punya pembayaran ditolak
        $this->actingAs($this->admin)
            ->from("/tagihan/{$tagihan->id_tagihan}/edit")
            ->patch("/tagihan/{$tagihan->id_tagihan}", [
                'id_pendaftaran' => (string) $this->pendaftaranSiswaBApproved->id_pendaftaran,
                'jenis_tagihan' => 'iuran',
                'nominal' => '75000.00',
                'periode' => 'Agustus 2026',
                'tanggal_tagihan' => '2026-08-01',
                'jatuh_tempo' => '2026-08-10',
            ])
            ->assertSessionHasErrors('id_pendaftaran');

        // Edit nominal < total terverifikasi (24999.99 < 25000.00) ditolak
        $this->actingAs($this->admin)
            ->from("/tagihan/{$tagihan->id_tagihan}/edit")
            ->patch("/tagihan/{$tagihan->id_tagihan}", [
                'id_pendaftaran' => (string) $this->pendaftaranSiswaAApproved->id_pendaftaran,
                'jenis_tagihan' => 'iuran',
                'nominal' => '24999.99',
                'periode' => 'Agustus 2026',
                'tanggal_tagihan' => '2026-08-01',
                'jatuh_tempo' => '2026-08-10',
            ])
            ->assertSessionHasErrors('nominal');

        // Edit nominal tepat sama dengan total terverifikasi (25000.00) -> status atomik menjadi lunas
        $this->actingAs($this->admin)
            ->patch("/tagihan/{$tagihan->id_tagihan}", [
                'id_pendaftaran' => (string) $this->pendaftaranSiswaAApproved->id_pendaftaran,
                'jenis_tagihan' => 'iuran',
                'nominal' => '25000.00',
                'periode' => 'Agustus 2026',
                'tanggal_tagihan' => '2026-08-01',
                'jatuh_tempo' => '2026-08-10',
            ])
            ->assertRedirect(route('tagihan.index'));

        $this->assertSame('lunas', $tagihan->fresh()->status_tagihan);
    }

    public function test_fin_02_03_04_payment_verification_remaining_overpay_and_idempotency(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 8, 5, 11, 20, 30, 'Asia/Jakarta'));

        $tagihan = Tagihan::query()->create([
            'id_pendaftaran' => $this->pendaftaranSiswaAApproved->id_pendaftaran,
            'jenis_tagihan' => 'perlengkapan',
            'nominal' => '75000.00',
            'periode' => 'Semester 1',
            'tanggal_tagihan' => '2026-08-01',
            'jatuh_tempo' => '2026-08-20',
            'status_tagihan' => 'belum_lunas',
        ]);

        // FIN-03: pembayaran menunggu & ditolak tidak mengurangi sisa
        $this->actingAs($this->admin)
            ->post("/tagihan/{$tagihan->id_tagihan}/pembayaran", [
                'jumlah_bayar' => '25000.00',
                'metode_pembayaran' => 'transfer',
            ])
            ->assertRedirect(route('pembayaran.index', ['tagihan' => $tagihan->id_tagihan]));

        $pPending = Pembayaran::query()->latest('id_pembayaran')->firstOrFail();
        $this->assertSame('menunggu', $pPending->status_verifikasi);
        $this->assertNull($pPending->id_verifikator);
        $this->assertSame('2026-08-05 11:20:30', $pPending->getRawOriginal('tanggal_bayar'));

        $this->actingAs($this->admin)
            ->post("/tagihan/{$tagihan->id_tagihan}/pembayaran", [
                'jumlah_bayar' => '30000.00',
                'metode_pembayaran' => 'tunai',
                'tanggal_bayar' => '2026-08-06',
            ]);
        $pRejected = Pembayaran::query()->latest('id_pembayaran')->firstOrFail();

        $this->actingAs($this->admin)
            ->patch("/pembayaran/{$pRejected->id_pembayaran}/verifikasi", [
                'keputusan' => 'ditolak',
            ]);

        $viewAfterPendingAndReject = $this->actingAs($this->admin)->get("/tagihan/{$tagihan->id_tagihan}/pembayaran");
        $viewAfterPendingAndReject->assertOk();
        $viewAfterPendingAndReject->assertViewHas('tagihan', function (array $t): bool {
            return $t['status_tagihan'] === 'belum_lunas'
                && $t['total_terverifikasi'] === '0.00'
                && $t['sisa_tagihan'] === '75000.00';
        });

        // FIN-02: verifikasi 25000.00 -> sebagian, sisa 50000.00
        $this->actingAs($this->admin)
            ->patch("/pembayaran/{$pPending->id_pembayaran}/verifikasi", [
                'keputusan' => 'terverifikasi',
            ])
            ->assertRedirect(route('pembayaran.index', ['tagihan' => $tagihan->id_tagihan]));

        $viewPartial = $this->actingAs($this->admin)->get("/tagihan/{$tagihan->id_tagihan}/pembayaran");
        $viewPartial->assertViewHas('tagihan', function (array $t): bool {
            return $t['status_tagihan'] === 'sebagian'
                && $t['total_terverifikasi'] === '25000.00'
                && $t['sisa_tagihan'] === '50000.00';
        });

        // FIN-04: Retry keputusan sama bersifat idempotent
        $this->actingAs($this->admin)
            ->patch("/pembayaran/{$pPending->id_pembayaran}/verifikasi", [
                'keputusan' => 'terverifikasi',
            ])
            ->assertRedirect(route('pembayaran.index', ['tagihan' => $tagihan->id_tagihan]));

        $this->assertSame('sebagian', $tagihan->fresh()->status_tagihan);

        // FIN-04: Keputusan berlawanan atas status final ditolak
        $this->actingAs($this->admin)
            ->from("/tagihan/{$tagihan->id_tagihan}/pembayaran")
            ->patch("/pembayaran/{$pPending->id_pembayaran}/verifikasi", [
                'keputusan' => 'ditolak',
            ])
            ->assertSessionHasErrors('keputusan');

        $this->actingAs($this->admin)
            ->from("/tagihan/{$tagihan->id_tagihan}/pembayaran")
            ->patch("/pembayaran/{$pRejected->id_pembayaran}/verifikasi", [
                'keputusan' => 'terverifikasi',
            ])
            ->assertSessionHasErrors('keputusan');

        // FIN-04: Pembayaran melebihi sisa (50000.01 > 50000.00) ditolak saat verifikasi & rollback
        $this->actingAs($this->admin)
            ->post("/tagihan/{$tagihan->id_tagihan}/pembayaran", [
                'jumlah_bayar' => '50000.01',
                'metode_pembayaran' => 'transfer',
            ]);
        $pOverpay = Pembayaran::query()->latest('id_pembayaran')->firstOrFail();

        $this->actingAs($this->admin)
            ->from("/tagihan/{$tagihan->id_tagihan}/pembayaran")
            ->patch("/pembayaran/{$pOverpay->id_pembayaran}/verifikasi", [
                'keputusan' => 'terverifikasi',
            ])
            ->assertSessionHasErrors('keputusan');

        $pOverpay->refresh();
        $this->assertSame('menunggu', $pOverpay->status_verifikasi);
        $this->assertNull($pOverpay->id_verifikator);
        $this->assertSame('sebagian', $tagihan->fresh()->status_tagihan);

        // FIN-04: Pelunasan tepat 50000.00 -> lunas & sisa 0.00
        $this->actingAs($this->admin)
            ->post("/tagihan/{$tagihan->id_tagihan}/pembayaran", [
                'jumlah_bayar' => '50000.00',
                'metode_pembayaran' => 'tunai',
            ]);
        $pExact = Pembayaran::query()->latest('id_pembayaran')->firstOrFail();

        $this->actingAs($this->admin)
            ->patch("/pembayaran/{$pExact->id_pembayaran}/verifikasi", [
                'keputusan' => 'terverifikasi',
            ])
            ->assertRedirect(route('pembayaran.index', ['tagihan' => $tagihan->id_tagihan]));

        $viewLunas = $this->actingAs($this->admin)->get("/tagihan/{$tagihan->id_tagihan}/pembayaran");
        $viewLunas->assertViewHas('tagihan', function (array $t): bool {
            return $t['status_tagihan'] === 'lunas'
                && $t['total_terverifikasi'] === '75000.00'
                && $t['sisa_tagihan'] === '0.00';
        });
        $viewLunas->assertViewHas('rows', function (array $rows) use ($pRejected): bool {
            // Memastikan tanggal_bayar tampil tanpa pergeseran +7 jam
            foreach ($rows as $row) {
                if ($row['id_pembayaran'] === (string) $pRejected->id_pembayaran) {
                    return $row['tanggal_bayar'] === '2026-08-06 00:00:00';
                }
            }

            return false;
        });
    }

    public function test_acl_authorization_for_guest_pembina_siswa_and_orang_tua(): void
    {
        $tagihanA = Tagihan::query()->create([
            'id_pendaftaran' => $this->pendaftaranSiswaAApproved->id_pendaftaran,
            'jenis_tagihan' => 'iuran',
            'nominal' => '50000.00',
            'periode' => 'Agustus 2026',
            'tanggal_tagihan' => '2026-08-01',
            'jatuh_tempo' => '2026-08-10',
            'status_tagihan' => 'belum_lunas',
        ]);
        $tagihanB = Tagihan::query()->create([
            'id_pendaftaran' => $this->pendaftaranSiswaBApproved->id_pendaftaran,
            'jenis_tagihan' => 'iuran',
            'nominal' => '60000.00',
            'periode' => 'Agustus 2026',
            'tanggal_tagihan' => '2026-08-02',
            'jatuh_tempo' => '2026-08-12',
            'status_tagihan' => 'belum_lunas',
        ]);
        $tagihanC = Tagihan::query()->create([
            'id_pendaftaran' => $this->pendaftaranSiswaCApproved->id_pendaftaran,
            'jenis_tagihan' => 'iuran',
            'nominal' => '70000.00',
            'periode' => 'Agustus 2026',
            'tanggal_tagihan' => '2026-08-03',
            'jatuh_tempo' => '2026-08-13',
            'status_tagihan' => 'belum_lunas',
        ]);

        $pembayaranA = Pembayaran::query()->create([
            'id_tagihan' => $tagihanA->id_tagihan,
            'id_verifikator' => null,
            'tanggal_bayar' => '2026-08-04 09:00:00',
            'jumlah_bayar' => '20000.00',
            'metode_pembayaran' => 'tunai',
            'status_verifikasi' => 'menunggu',
        ]);

        // Guest -> login
        $this->get('/tagihan')->assertRedirect(route('login'));
        $this->get('/tagihan/create')->assertRedirect(route('login'));
        $this->get("/tagihan/{$tagihanA->id_tagihan}/pembayaran")->assertRedirect(route('login'));

        // Pembina -> 403 di seluruh route tagihan & pembayaran
        $this->actingAs($this->pembinaUser)->get('/tagihan')->assertForbidden();
        $this->actingAs($this->pembinaUser)->get('/tagihan/create')->assertForbidden();
        $this->actingAs($this->pembinaUser)->post('/tagihan', [])->assertForbidden();
        $this->actingAs($this->pembinaUser)->get("/tagihan/{$tagihanA->id_tagihan}/edit")->assertForbidden();
        $this->actingAs($this->pembinaUser)->patch("/tagihan/{$tagihanA->id_tagihan}", [])->assertForbidden();
        $this->actingAs($this->pembinaUser)->get("/tagihan/{$tagihanA->id_tagihan}/pembayaran")->assertForbidden();
        $this->actingAs($this->pembinaUser)->post("/tagihan/{$tagihanA->id_tagihan}/pembayaran", [])->assertForbidden();
        $this->actingAs($this->pembinaUser)->patch("/pembayaran/{$pembayaranA->id_pembayaran}/verifikasi", [])->assertForbidden();

        // Siswa A hanya melihat tagihan A, dapat buka pembayaran A, ditolak 403 pada tagihan C & mutasi
        $siswaIndex = $this->actingAs($this->siswaAUser)->get('/tagihan');
        $siswaIndex->assertOk();
        $siswaIndex->assertViewHas('rows', fn (array $rows): bool => array_column($rows, 'id_tagihan') === [(string) $tagihanA->id_tagihan]);

        $this->actingAs($this->siswaAUser)->get("/tagihan/{$tagihanA->id_tagihan}/pembayaran")->assertOk();
        $this->actingAs($this->siswaAUser)->get("/tagihan/{$tagihanC->id_tagihan}/pembayaran")->assertForbidden();
        $this->actingAs($this->siswaAUser)->get('/tagihan/create')->assertForbidden();
        $this->actingAs($this->siswaAUser)->post("/tagihan/{$tagihanA->id_tagihan}/pembayaran", [])->assertForbidden();
        $this->actingAs($this->siswaAUser)->patch("/pembayaran/{$pembayaranA->id_pembayaran}/verifikasi", [])->assertForbidden();

        // Orang Tua A default anak aktif Siswa A: lihat tagihan A, ditolak 403 pada tagihan B (anak lain non-aktif) & tagihan C (orang tua lain)
        $ortuIndex = $this->actingAs($this->ortuAUser)->get('/tagihan');
        $ortuIndex->assertOk();
        $ortuIndex->assertViewHas('rows', fn (array $rows): bool => array_column($rows, 'id_tagihan') === [(string) $tagihanA->id_tagihan]);

        $this->actingAs($this->ortuAUser)->get("/tagihan/{$tagihanA->id_tagihan}/pembayaran")->assertOk();
        $this->actingAs($this->ortuAUser)->get("/tagihan/{$tagihanB->id_tagihan}/pembayaran")->assertForbidden();
        $this->actingAs($this->ortuAUser)->get("/tagihan/{$tagihanC->id_tagihan}/pembayaran")->assertForbidden();
        $this->actingAs($this->ortuAUser)->post("/tagihan/{$tagihanA->id_tagihan}/pembayaran", [])->assertForbidden();

        // Orang Tua A mengganti anak aktif ke Siswa B via session -> hanya lihat tagihan B dan boleh buka pembayaran B
        $siswaBId = (string) $this->pendaftaranSiswaBApproved->id_siswa;
        $ortuChildB = $this->actingAs($this->ortuAUser)
            ->withSession(['real.anak_aktif_id' => $siswaBId])
            ->get('/tagihan');
        $ortuChildB->assertOk();
        $ortuChildB->assertViewHas('rows', fn (array $rows): bool => array_column($rows, 'id_tagihan') === [(string) $tagihanB->id_tagihan]);

        $this->actingAs($this->ortuAUser)
            ->withSession(['real.anak_aktif_id' => $siswaBId])
            ->get("/tagihan/{$tagihanB->id_tagihan}/pembayaran")
            ->assertOk();
        $this->actingAs($this->ortuAUser)
            ->withSession(['real.anak_aktif_id' => $siswaBId])
            ->get("/tagihan/{$tagihanA->id_tagihan}/pembayaran")
            ->assertForbidden();

        // Orang Tua tanpa anak -> empty state [] & 403 untuk deep link
        $ortuEmpty = $this->actingAs($this->ortuTanpaAnakUser)->get('/tagihan');
        $ortuEmpty->assertOk();
        $ortuEmpty->assertViewHas('rows', []);
        $this->actingAs($this->ortuTanpaAnakUser)->get("/tagihan/{$tagihanA->id_tagihan}/pembayaran")->assertForbidden();

        // 404 untuk ID tidak ada
        $this->actingAs($this->admin)->get('/tagihan/99999/edit')->assertNotFound();
        $this->actingAs($this->admin)->get('/tagihan/99999/pembayaran')->assertNotFound();
    }
}
