<?php

namespace Tests\Feature\Report;

use App\Models\Absensi;
use App\Models\Ekstrakurikuler;
use App\Models\Jadwal;
use App\Models\Lomba;
use App\Models\OrangTua;
use App\Models\Pembayaran;
use App\Models\Pembina;
use App\Models\Pendaftaran;
use App\Models\Pengumuman;
use App\Models\Prestasi;
use App\Models\Siswa;
use App\Models\Tagihan;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DashboardAndRekapTest extends TestCase
{
    private User $admin;

    private User $pembina1User;

    private User $pembina2User;

    private User $ortuAUser;

    private User $ortuTanpaAnakUser;

    private User $siswaAUser;

    private Siswa $siswaA;

    private Siswa $siswaB;

    private Siswa $siswaC;

    private Ekstrakurikuler $pramuka;

    private Ekstrakurikuler $basket;

    private Pengumuman $pengumumanPramuka;

    private Pengumuman $pengumumanBasket;

    private Tagihan $tagihanSiswaA;

    private Tagihan $tagihanSiswaB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertFalse((bool) config('ekskulku.mock'), 'DashboardAndRekapTest wajib berjalan pada EKSKULKU_MOCK=false.');
        $this->assertTrue(app()->environment('testing'), 'DashboardAndRekapTest wajib berjalan pada APP_ENV=testing.');

        $connection = config('database.default');
        $database = config("database.connections.{$connection}.database");

        if ($connection === 'sqlite' && $database === ':memory:') {
            DB::statement('PRAGMA foreign_keys = ON');

            foreach ([
                'prestasi', 'lomba', 'pembayaran', 'tagihan', 'absensi',
                'pengumuman', 'jadwal', 'pendaftaran', 'ekstrakurikuler',
                'siswa', 'pembina', 'orang_tua', 'users',
            ] as $table) {
                Schema::dropIfExists($table);
            }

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

            Schema::create('jadwal', function (Blueprint $table): void {
                $table->id('id_jadwal');
                $table->foreignId('id_ekskul')->constrained('ekstrakurikuler', 'id_ekskul');
                $table->string('hari', 15);
                $table->time('jam_mulai');
                $table->time('jam_selesai');
                $table->string('lokasi', 100);
            });

            Schema::create('pengumuman', function (Blueprint $table): void {
                $table->id('id_pengumuman');
                $table->foreignId('id_ekskul')->nullable()->constrained('ekstrakurikuler', 'id_ekskul');
                $table->foreignId('id_user')->constrained('users', 'id_user');
                $table->string('judul', 150);
                $table->text('isi');
                $table->timestamp('tanggal_dibuat');
            });

            Schema::create('absensi', function (Blueprint $table): void {
                $table->id('id_absensi');
                $table->foreignId('id_pendaftaran')->constrained('pendaftaran', 'id_pendaftaran');
                $table->foreignId('id_jadwal')->constrained('jadwal', 'id_jadwal');
                $table->foreignId('id_user_verifikator')->nullable()->constrained('users', 'id_user');
                $table->date('tanggal');
                $table->timestamp('waktu_checkin')->nullable();
                $table->string('status_kehadiran', 25);
                $table->text('keterangan')->nullable();
                $table->timestamp('waktu_verifikasi')->nullable();
                $table->unique(['id_pendaftaran', 'id_jadwal', 'tanggal']);
            });

            Schema::create('tagihan', function (Blueprint $table): void {
                $table->id('id_tagihan');
                $table->foreignId('id_pendaftaran')->constrained('pendaftaran', 'id_pendaftaran');
                $table->string('jenis_tagihan', 20);
                $table->decimal('nominal', 12, 2);
                $table->string('periode', 30);
                $table->date('tanggal_tagihan');
                $table->date('jatuh_tempo');
                $table->string('status_tagihan', 20);
            });

            Schema::create('pembayaran', function (Blueprint $table): void {
                $table->id('id_pembayaran');
                $table->foreignId('id_tagihan')->constrained('tagihan', 'id_tagihan');
                $table->foreignId('id_verifikator')->nullable()->constrained('users', 'id_user');
                $table->datetime('tanggal_bayar');
                $table->decimal('jumlah_bayar', 12, 2);
                $table->string('metode_pembayaran', 20);
                $table->string('status_verifikasi', 20);
                $table->text('keterangan')->nullable();
            });

            Schema::create('lomba', function (Blueprint $table): void {
                $table->id('id_lomba');
                $table->foreignId('id_ekskul')->nullable()->constrained('ekstrakurikuler', 'id_ekskul');
                $table->string('nama_lomba', 150);
                $table->date('tanggal');
                $table->string('tingkat', 30);
                $table->string('lokasi', 150)->nullable();
                $table->text('deskripsi')->nullable();
            });

            Schema::create('prestasi', function (Blueprint $table): void {
                $table->id('id_prestasi');
                $table->foreignId('id_siswa')->constrained('siswa', 'id_siswa');
                $table->foreignId('id_lomba')->constrained('lomba', 'id_lomba');
                $table->string('juara', 50);
                $table->text('sertifikat')->nullable();
                $table->text('keterangan')->nullable();
                $table->unique(['id_siswa', 'id_lomba', 'juara']);
            });
        } else {
            $this->fail('Koneksi database test bukan sqlite :memory: terisolasi; gagal tertutup demi keamanan Supabase bersama.');
        }

        $this->seedFixture();
    }

    private function seedFixture(): void
    {
        $this->admin = User::query()->create([
            'nama' => 'Admin Sekolah',
            'email' => 'admin@example.com',
            'password' => 'secret123',
            'role' => 'admin',
            'status_akun' => 'aktif',
        ]);

        $this->pembina1User = User::query()->create([
            'nama' => 'Pembina Pramuka',
            'email' => 'pembina1@example.com',
            'password' => 'secret123',
            'role' => 'pembina',
            'status_akun' => 'aktif',
        ]);
        $pembina1 = Pembina::query()->create([
            'id_user' => $this->pembina1User->id_user,
            'nama_pembina' => 'Pembina Pramuka',
            'email' => 'pembina1@example.com',
        ]);

        $this->pembina2User = User::query()->create([
            'nama' => 'Pembina Basket',
            'email' => 'pembina2@example.com',
            'password' => 'secret123',
            'role' => 'pembina',
            'status_akun' => 'aktif',
        ]);
        $pembina2 = Pembina::query()->create([
            'id_user' => $this->pembina2User->id_user,
            'nama_pembina' => 'Pembina Basket',
            'email' => 'pembina2@example.com',
        ]);

        $this->pramuka = Ekstrakurikuler::query()->create([
            'id_pembina' => $pembina1->id_pembina,
            'nama_ekskul' => 'Pramuka',
        ]);
        $this->basket = Ekstrakurikuler::query()->create([
            'id_pembina' => $pembina2->id_pembina,
            'nama_ekskul' => 'Basket',
        ]);

        $jadwalPramuka = Jadwal::query()->create([
            'id_ekskul' => $this->pramuka->id_ekskul,
            'hari' => 'Jumat',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '17:00:00',
            'lokasi' => 'Lapangan',
        ]);
        $jadwalBasket = Jadwal::query()->create([
            'id_ekskul' => $this->basket->id_ekskul,
            'hari' => 'Sabtu',
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '11:00:00',
            'lokasi' => 'GOR',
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
        $this->siswaA = Siswa::query()->create([
            'id_user' => $this->siswaAUser->id_user,
            'id_orangtua' => $ortuA->id_orangtua,
            'nisn' => '0000000001',
            'nama' => 'Siswa A',
            'kelas' => 'X',
            'jenis_kelamin' => 'Laki-laki',
        ]);

        $siswaBUser = User::query()->create([
            'nama' => 'Siswa B',
            'email' => 'siswa-b@example.com',
            'password' => 'secret123',
            'role' => 'siswa',
            'status_akun' => 'aktif',
        ]);
        $this->siswaB = Siswa::query()->create([
            'id_user' => $siswaBUser->id_user,
            'id_orangtua' => $ortuA->id_orangtua,
            'nisn' => '0000000002',
            'nama' => 'Siswa B',
            'kelas' => 'XI',
            'jenis_kelamin' => 'Perempuan',
        ]);

        $siswaCUser = User::query()->create([
            'nama' => 'Siswa C',
            'email' => 'siswa-c@example.com',
            'password' => 'secret123',
            'role' => 'siswa',
            'status_akun' => 'aktif',
        ]);
        $this->siswaC = Siswa::query()->create([
            'id_user' => $siswaCUser->id_user,
            'id_orangtua' => $ortuB->id_orangtua,
            'nisn' => '0000000003',
            'nama' => 'Siswa C',
            'kelas' => 'X',
            'jenis_kelamin' => 'Laki-laki',
        ]);

        // Pendaftaran TA aktif 2026/2027: Siswa A (Pramuka disetujui, Basket menunggu), Siswa B (Basket disetujui), Siswa C (Pramuka ditolak)
        $pendAPramuka = Pendaftaran::query()->create([
            'id_siswa' => $this->siswaA->id_siswa,
            'id_ekskul' => $this->pramuka->id_ekskul,
            'tanggal_daftar' => '2026-07-20',
            'tahun_ajaran' => '2026/2027',
            'status' => 'disetujui',
        ]);
        Pendaftaran::query()->create([
            'id_siswa' => $this->siswaA->id_siswa,
            'id_ekskul' => $this->basket->id_ekskul,
            'tanggal_daftar' => '2026-07-21',
            'tahun_ajaran' => '2026/2027',
            'status' => 'menunggu',
        ]);
        $pendBBasket = Pendaftaran::query()->create([
            'id_siswa' => $this->siswaB->id_siswa,
            'id_ekskul' => $this->basket->id_ekskul,
            'tanggal_daftar' => '2026-07-22',
            'tahun_ajaran' => '2026/2027',
            'status' => 'disetujui',
        ]);
        Pendaftaran::query()->create([
            'id_siswa' => $this->siswaC->id_siswa,
            'id_ekskul' => $this->pramuka->id_ekskul,
            'tanggal_daftar' => '2026-07-23',
            'tahun_ajaran' => '2026/2027',
            'status' => 'ditolak',
        ]);

        // Pengumuman
        $this->pengumumanPramuka = Pengumuman::query()->create([
            'id_ekskul' => $this->pramuka->id_ekskul,
            'id_user' => $this->pembina1User->id_user,
            'judul' => 'Info Pramuka',
            'isi' => 'Latihan Jumat.',
            'tanggal_dibuat' => '2026-08-01 09:00:00',
        ]);
        $this->pengumumanBasket = Pengumuman::query()->create([
            'id_ekskul' => $this->basket->id_ekskul,
            'id_user' => $this->pembina2User->id_user,
            'judul' => 'Info Basket',
            'isi' => 'Latihan Sabtu.',
            'tanggal_dibuat' => '2026-08-01 10:00:00',
        ]);

        // Absensi Siswa A (1 hadir, 1 izin, 1 menunggu_verifikasi) & Siswa B (belum ada absensi final)
        Absensi::query()->create([
            'id_pendaftaran' => $pendAPramuka->id_pendaftaran,
            'id_jadwal' => $jadwalPramuka->id_jadwal,
            'id_user_verifikator' => $this->pembina1User->id_user,
            'tanggal' => '2026-08-07',
            'status_kehadiran' => 'hadir',
            'waktu_verifikasi' => '2026-08-07 16:00:00',
        ]);
        Absensi::query()->create([
            'id_pendaftaran' => $pendAPramuka->id_pendaftaran,
            'id_jadwal' => $jadwalPramuka->id_jadwal,
            'id_user_verifikator' => $this->pembina1User->id_user,
            'tanggal' => '2026-08-14',
            'status_kehadiran' => 'izin',
            'waktu_verifikasi' => '2026-08-14 16:00:00',
        ]);
        Absensi::query()->create([
            'id_pendaftaran' => $pendAPramuka->id_pendaftaran,
            'id_jadwal' => $jadwalPramuka->id_jadwal,
            'id_user_verifikator' => null,
            'tanggal' => '2026-08-21',
            'waktu_checkin' => '2026-08-21 15:05:00',
            'status_kehadiran' => 'menunggu_verifikasi',
        ]);

        // Tagihan & Pembayaran
        $this->tagihanSiswaA = Tagihan::query()->create([
            'id_pendaftaran' => $pendAPramuka->id_pendaftaran,
            'jenis_tagihan' => 'iuran',
            'nominal' => '75000.00',
            'periode' => 'Agustus 2026',
            'tanggal_tagihan' => '2026-08-01',
            'jatuh_tempo' => '2026-08-15',
            'status_tagihan' => 'sebagian',
        ]);
        Pembayaran::query()->create([
            'id_tagihan' => $this->tagihanSiswaA->id_tagihan,
            'id_verifikator' => $this->admin->id_user,
            'tanggal_bayar' => '2026-08-02 10:00:00',
            'jumlah_bayar' => '25000.00',
            'metode_pembayaran' => 'tunai',
            'status_verifikasi' => 'terverifikasi',
        ]);
        Pembayaran::query()->create([
            'id_tagihan' => $this->tagihanSiswaA->id_tagihan,
            'id_verifikator' => null,
            'tanggal_bayar' => '2026-08-03 10:00:00',
            'jumlah_bayar' => '50000.00',
            'metode_pembayaran' => 'transfer',
            'status_verifikasi' => 'menunggu',
        ]);

        $this->tagihanSiswaB = Tagihan::query()->create([
            'id_pendaftaran' => $pendBBasket->id_pendaftaran,
            'jenis_tagihan' => 'iuran',
            'nominal' => '50000.00',
            'periode' => 'Agustus 2026',
            'tanggal_tagihan' => '2026-08-01',
            'jatuh_tempo' => '2026-08-15',
            'status_tagihan' => 'lunas',
        ]);
        Pembayaran::query()->create([
            'id_tagihan' => $this->tagihanSiswaB->id_tagihan,
            'id_verifikator' => $this->admin->id_user,
            'tanggal_bayar' => '2026-08-02 11:00:00',
            'jumlah_bayar' => '50000.00',
            'metode_pembayaran' => 'transfer',
            'status_verifikasi' => 'terverifikasi',
        ]);

        // Lomba & Prestasi (termasuk 1 lomba umum id_ekskul = NULL)
        $lombaPramuka = Lomba::query()->create([
            'id_ekskul' => $this->pramuka->id_ekskul,
            'nama_lomba' => 'Lomba Pramuka Kota',
            'tanggal' => '2026-09-01',
            'tingkat' => 'kota',
        ]);
        $lombaUmum = Lomba::query()->create([
            'id_ekskul' => null,
            'nama_lomba' => 'Olimpiade Sains Umum',
            'tanggal' => '2026-09-10',
            'tingkat' => 'provinsi',
        ]);

        Prestasi::query()->create([
            'id_siswa' => $this->siswaA->id_siswa,
            'id_lomba' => $lombaPramuka->id_lomba,
            'juara' => 'Juara 1',
        ]);
        Prestasi::query()->create([
            'id_siswa' => $this->siswaB->id_siswa,
            'id_lomba' => $lombaUmum->id_lomba,
            'juara' => 'Juara 2',
        ]);
    }

    public function test_parent_child_selector_switches_scope_and_enforces_acl(): void
    {
        // Role selain orang_tua ditolak 403
        foreach ([$this->admin, $this->pembina1User, $this->siswaAUser] as $nonParent) {
            $this->actingAs($nonParent)
                ->post('/orang-tua/anak', ['id_siswa' => (string) $this->siswaA->id_siswa])
                ->assertForbidden();
        }

        // Orang Tua A mencoba memilih Siswa C (milik Orang Tua B) -> 403 & session tidak berubah
        $this->actingAs($this->ortuAUser)
            ->post('/orang-tua/anak', ['id_siswa' => (string) $this->siswaC->id_siswa])
            ->assertForbidden();
        $this->assertNull(session('real.anak_aktif_id'));

        // Redirect aman jika Referer eksternal -> fallback ke route('dashboard')
        $this->actingAs($this->ortuAUser)
            ->withHeaders(['Referer' => 'https://evil.example/phishing'])
            ->post('/orang-tua/anak', ['id_siswa' => (string) $this->siswaB->id_siswa])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('success');

        $this->assertSame((string) $this->siswaB->id_siswa, session('real.anak_aktif_id'));

        // Setelah memilih Siswa B: Dashboard summary, Pengumuman, dan Tagihan mengikuti Siswa B
        $dashboardB = $this->actingAs($this->ortuAUser)->get('/dashboard');
        $dashboardB->assertOk();
        $dashboardB->assertViewHas('anakAktif', fn (?array $a): bool => ($a['id_siswa'] ?? null) === (string) $this->siswaB->id_siswa);
        $dashboardB->assertViewHas('summary', [
            'anggota' => 1,
            'pendaftaran_menunggu' => 0,
            'jadwal' => 1,
            'absensi' => 0,
            'prestasi' => 1,
            'tagihan_belum_lunas' => 0,
        ]);

        $this->actingAs($this->ortuAUser)
            ->get('/pengumuman')
            ->assertViewHas('rows', fn (array $rows): bool => array_column($rows, 'id_pengumuman') === [(string) $this->pengumumanBasket->id_pengumuman]);

        $this->actingAs($this->ortuAUser)
            ->get('/tagihan')
            ->assertViewHas('rows', fn (array $rows): bool => array_column($rows, 'id_tagihan') === [(string) $this->tagihanSiswaB->id_tagihan]);

        // Kembali pilih Siswa A dari halaman /tagihan (same-host referer) -> redirect kembali ke /tagihan
        $this->actingAs($this->ortuAUser)
            ->from('/tagihan')
            ->post('/orang-tua/anak', ['id_siswa' => (string) $this->siswaA->id_siswa])
            ->assertRedirect('http://localhost/tagihan');

        $dashboardA = $this->actingAs($this->ortuAUser)->get('/dashboard');
        $dashboardA->assertViewHas('summary', [
            'anggota' => 1,
            'pendaftaran_menunggu' => 1,
            'jadwal' => 1,
            'absensi' => 3,
            'prestasi' => 1,
            'tagihan_belum_lunas' => 1,
        ]);
    }

    public function test_dashboard_summary_real_for_all_four_roles(): void
    {
        // Admin: mencakup prestasi pada lomba umum (id_ekskul = NULL) -> total prestasi 2
        $adminDash = $this->actingAs($this->admin)->get('/dashboard');
        $adminDash->assertOk();
        $adminDash->assertViewHas('summary', [
            'anggota' => 2,
            'pendaftaran_menunggu' => 1,
            'jadwal' => 2,
            'absensi' => 3,
            'prestasi' => 2,
            'tagihan_belum_lunas' => 1,
        ]);

        // Pembina 1 (Pramuka): hanya data Pramuka, lomba umum tidak masuk, keuangan & pendaftaran_menunggu null
        $pembinaDash = $this->actingAs($this->pembina1User)->get('/dashboard');
        $pembinaDash->assertOk();
        $pembinaDash->assertViewHas('summary', [
            'anggota' => 1,
            'pendaftaran_menunggu' => null,
            'jadwal' => 1,
            'absensi' => 3,
            'prestasi' => 1,
            'tagihan_belum_lunas' => null,
        ]);

        // Siswa A
        $siswaDash = $this->actingAs($this->siswaAUser)->get('/dashboard');
        $siswaDash->assertOk();
        $siswaDash->assertViewHas('summary', [
            'anggota' => 1,
            'pendaftaran_menunggu' => 1,
            'jadwal' => 1,
            'absensi' => 3,
            'prestasi' => 1,
            'tagihan_belum_lunas' => 1,
        ]);

        // Orang Tua tanpa anak -> semua 0, tanpa fallback
        $ortuEmptyDash = $this->actingAs($this->ortuTanpaAnakUser)->get('/dashboard');
        $ortuEmptyDash->assertOk();
        $ortuEmptyDash->assertViewHas('anak', []);
        $ortuEmptyDash->assertViewHas('anakAktif', null);
        $ortuEmptyDash->assertViewHas('summary', [
            'anggota' => 0,
            'pendaftaran_menunggu' => 0,
            'jadwal' => 0,
            'absensi' => 0,
            'prestasi' => 0,
            'tagihan_belum_lunas' => 0,
        ]);
    }

    public function test_rekap_authorization_precision_and_scopes(): void
    {
        // Guest -> login; Siswa & Orang Tua -> 403
        $this->get('/rekap')->assertRedirect(route('login'));
        $this->actingAs($this->siswaAUser)->get('/rekap')->assertForbidden();
        $this->actingAs($this->ortuAUser)->get('/rekap')->assertForbidden();

        // Jenis tidak valid -> 422
        $this->actingAs($this->admin)->get('/rekap?jenis=kas_ilegal')->assertStatus(422);

        // Pembina mengakses keuangan atau filter ekskul pembina lain -> 403
        $this->actingAs($this->pembina1User)->get('/rekap?jenis=tagihan')->assertForbidden();
        $this->actingAs($this->pembina1User)->get('/rekap?jenis=pembayaran')->assertForbidden();
        $this->actingAs($this->pembina1User)->get("/rekap?jenis=anggota&id_ekskul={$this->basket->id_ekskul}")->assertForbidden();

        // Pembina 1 rekap kehadiran: hanya Siswa A Pramuka; menunggu_verifikasi tidak dihitung -> 1 hadir dari 2 final = 50%
        $pembinaKehadiran = $this->actingAs($this->pembina1User)->get('/rekap?jenis=kehadiran');
        $pembinaKehadiran->assertOk();
        $pembinaKehadiran->assertViewHas('rows', function (array $rows): bool {
            return count($rows) === 1
                && $rows[0]['nama_siswa'] === 'Siswa A'
                && $rows[0]['hadir'] === 1
                && $rows[0]['izin'] === 1
                && $rows[0]['total_terverifikasi'] === 2
                && (float) $rows[0]['persentase_hadir'] === 50.0;
        });
        $pembinaKehadiran->assertViewHas('options', function (array $options): bool {
            $jenisValues = array_column($options['jenis'], 'value');

            return $jenisValues === ['anggota', 'kehadiran', 'prestasi']
                && count($options['id_ekskul']) === 1
                && $options['id_ekskul'][0]['label'] === 'Pramuka';
        });

        // Pembina 1 rekap prestasi: hanya prestasi lomba Pramuka (lomba umum tidak bocor)
        $this->actingAs($this->pembina1User)
            ->get('/rekap?jenis=prestasi')
            ->assertOk()
            ->assertViewHas('rows', fn (array $rows): bool => count($rows) === 1 && $rows[0]['nama_lomba'] === 'Lomba Pramuka Kota');

        // Admin rekap prestasi tanpa filter: mencakup lomba Pramuka DAN lomba umum (id_ekskul = NULL)
        $this->actingAs($this->admin)
            ->get('/rekap?jenis=prestasi')
            ->assertOk()
            ->assertViewHas('rows', fn (array $rows): bool => count($rows) === 2);

        // Admin rekap kehadiran: Siswa B tanpa catatan final -> persentase_hadir === null
        $this->actingAs($this->admin)
            ->get("/rekap?jenis=kehadiran&id_ekskul={$this->basket->id_ekskul}")
            ->assertOk()
            ->assertViewHas('rows', function (array $rows): bool {
                return count($rows) === 1
                    && $rows[0]['nama_siswa'] === 'Siswa B'
                    && $rows[0]['total_terverifikasi'] === 0
                    && $rows[0]['persentase_hadir'] === null;
            });

        // Admin rekap tagihan: presisi DecimalCents, pembayaran menunggu tidak mengurangi sisa
        $this->actingAs($this->admin)
            ->get("/rekap?jenis=tagihan&id_ekskul={$this->pramuka->id_ekskul}")
            ->assertOk()
            ->assertViewHas('rows', function (array $rows): bool {
                return count($rows) === 1
                    && $rows[0]['nominal'] === '75000.00'
                    && $rows[0]['total_terverifikasi'] === '25000.00'
                    && $rows[0]['sisa_tagihan'] === '50000.00';
            });

        // Admin rekap pembayaran: menyertakan nama_siswa dan nama_ekskul sesuai INTEGRATION.md §4
        $this->actingAs($this->admin)
            ->get('/rekap?jenis=pembayaran')
            ->assertOk()
            ->assertViewHas('rows', function (array $rows): bool {
                return count($rows) === 3
                    && isset($rows[0]['nama_siswa'], $rows[0]['nama_ekskul'], $rows[0]['jumlah_bayar'])
                    && is_string($rows[0]['jumlah_bayar']);
            });
    }
}
