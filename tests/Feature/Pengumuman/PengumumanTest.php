<?php

namespace Tests\Feature\Pengumuman;

use App\Models\Ekstrakurikuler;
use App\Models\OrangTua;
use App\Models\Pembina;
use App\Models\Pendaftaran;
use App\Models\Pengumuman;
use App\Models\Siswa;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PengumumanTest extends TestCase
{
    private User $admin;

    private User $pembina1User;

    private User $pembina2User;

    private Ekstrakurikuler $pramuka;

    private Ekstrakurikuler $basket;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertFalse((bool) config('ekskulku.mock'), 'PengumumanTest wajib berjalan pada EKSKULKU_MOCK=false.');
        $this->assertTrue(app()->environment('testing'), 'PengumumanTest wajib berjalan pada APP_ENV=testing.');

        $connection = config('database.default');
        $database = config("database.connections.{$connection}.database");

        if ($connection === 'sqlite' && $database === ':memory:') {
            DB::statement('PRAGMA foreign_keys = ON');

            Schema::dropIfExists('pengumuman');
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

            Schema::create('pengumuman', function (Blueprint $table): void {
                $table->id('id_pengumuman');
                $table->foreignId('id_ekskul')->nullable()->constrained('ekstrakurikuler', 'id_ekskul');
                $table->foreignId('id_user')->constrained('users', 'id_user');
                $table->string('judul', 150);
                $table->text('isi');
                $table->timestamp('tanggal_dibuat');
            });
        } else {
            $this->fail('Koneksi database test bukan sqlite :memory: terisolasi; gagal tertutup demi keamanan Supabase bersama.');
        }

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
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_inf_01_admin_can_create_and_edit_general_and_ekskul_announcements(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 11, 14, 30, 45, 'Asia/Jakarta'));

        // Admin membuat pengumuman umum (id_ekskul kosong -> null)
        $this->actingAs($this->admin)
            ->post('/pengumuman', [
                'id_ekskul' => '',
                'judul' => '  Pengumuman Umum Sekolah  ',
                'isi' => '  Semua siswa hadir apel pagi.  ',
            ])
            ->assertRedirect(route('pengumuman.index'))
            ->assertSessionHas('success');

        $umum = Pengumuman::query()->whereNull('id_ekskul')->firstOrFail();
        $this->assertSame('Pengumuman Umum Sekolah', $umum->judul);
        $this->assertSame((int) $this->admin->id_user, (int) $umum->id_user);
        $this->assertSame('2026-12-11 14:30:45', $umum->getRawOriginal('tanggal_dibuat'));

        // Pembina membuat pengumuman ekskul binaannya, lalu Admin mengedit -> id_user pembuat asli tetap
        Carbon::setTestNow(Carbon::create(2026, 12, 11, 15, 0, 0, 'Asia/Jakarta'));

        $this->actingAs($this->pembina1User)
            ->post('/pengumuman', [
                'id_ekskul' => (string) $this->pramuka->id_ekskul,
                'judul' => 'Latihan Pramuka',
                'isi' => 'Bawa tali temali.',
            ])
            ->assertRedirect(route('pengumuman.index'));

        $milikPembina = Pengumuman::query()->where('id_ekskul', $this->pramuka->id_ekskul)->firstOrFail();

        $this->actingAs($this->admin)
            ->patch("/pengumuman/{$milikPembina->id_pengumuman}", [
                'id_ekskul' => (string) $this->basket->id_ekskul,
                'judul' => 'Latihan Dipindah',
                'isi' => 'Diubah admin.',
            ])
            ->assertRedirect(route('pengumuman.index'));

        $milikPembina->refresh();
        $this->assertSame((int) $this->basket->id_ekskul, (int) $milikPembina->id_ekskul);
        $this->assertSame((int) $this->pembina1User->id_user, (int) $milikPembina->id_user);
        $this->assertSame('2026-12-11 15:00:00', $milikPembina->getRawOriginal('tanggal_dibuat'));

        // Verifikasi format tanggal_dibuat tanpa pergeseran +7 jam dan urutan terbaru dulu
        $index = $this->actingAs($this->admin)->get('/pengumuman');
        $index->assertOk();
        $index->assertViewHas('rows', function (array $rows) use ($milikPembina, $umum): bool {
            return count($rows) === 2
                && $rows[0]['id_pengumuman'] === (string) $milikPembina->id_pengumuman
                && $rows[0]['tanggal_dibuat'] === '2026-12-11 15:00:00'
                && $rows[0]['id_ekskul'] === (string) $this->basket->id_ekskul
                && $rows[0]['nama_ekskul'] === 'Basket'
                && $rows[1]['id_pengumuman'] === (string) $umum->id_pengumuman
                && $rows[1]['id_ekskul'] === null
                && $rows[1]['nama_ekskul'] === null
                && $rows[1]['tanggal_dibuat'] === '2026-12-11 14:30:45';
        });

        // 404 untuk pengumuman yang tidak ditemukan
        $this->actingAs($this->admin)->get('/pengumuman/99999/edit')->assertNotFound();
    }

    public function test_inf_01_pembina_scope_validation_and_policy_restrictions(): void
    {
        // Opsi form create untuk Pembina 1 hanya menampilkan Pramuka
        $create = $this->actingAs($this->pembina1User)->get('/pengumuman/create');
        $create->assertOk();
        $create->assertViewHas('options', [
            'id_ekskul' => [
                ['value' => (string) $this->pramuka->id_ekskul, 'label' => 'Pramuka'],
            ],
        ]);

        // Pembina ditolak membuat pengumuman umum (id_ekskul kosong/null)
        $this->actingAs($this->pembina1User)
            ->from('/pengumuman/create')
            ->post('/pengumuman', [
                'id_ekskul' => '',
                'judul' => 'Umum Ilegal',
                'isi' => 'Tidak boleh.',
            ])
            ->assertSessionHasErrors('id_ekskul');

        // Pembina ditolak membuat pengumuman untuk ekskul pembina lain
        $this->actingAs($this->pembina1User)
            ->from('/pengumuman/create')
            ->post('/pengumuman', [
                'id_ekskul' => (string) $this->basket->id_ekskul,
                'judul' => 'Basket Ilegal',
                'isi' => 'Bukan binaan.',
            ])
            ->assertSessionHasErrors('id_ekskul');

        // Validasi judul > 150 karakter dan isi kosong
        $this->actingAs($this->pembina1User)
            ->from('/pengumuman/create')
            ->post('/pengumuman', [
                'id_ekskul' => (string) $this->pramuka->id_ekskul,
                'judul' => str_repeat('A', 151),
                'isi' => '   ',
            ])
            ->assertSessionHasErrors(['judul', 'isi']);

        // Pembina 1 membuat pengumuman Pramuka -> sukses dan bisa mengedit miliknya sendiri
        $this->actingAs($this->pembina1User)
            ->post('/pengumuman', [
                'id_ekskul' => (string) $this->pramuka->id_ekskul,
                'judul' => 'Info Pramuka',
                'isi' => 'Kumpul pukul 15.00.',
            ])
            ->assertRedirect(route('pengumuman.index'));

        $own = Pengumuman::query()->where('id_ekskul', $this->pramuka->id_ekskul)->firstOrFail();

        $this->actingAs($this->pembina1User)
            ->get("/pengumuman/{$own->id_pengumuman}/edit")
            ->assertOk();

        $this->actingAs($this->pembina1User)
            ->patch("/pengumuman/{$own->id_pengumuman}", [
                'id_ekskul' => (string) $this->pramuka->id_ekskul,
                'judul' => 'Info Pramuka Revisi',
                'isi' => 'Kumpul pukul 15.30.',
            ])
            ->assertRedirect(route('pengumuman.index'));

        // Pembina 1 tidak boleh mengedit pengumuman umum, pengumuman Admin (walau di Pramuka), atau pengumuman Pembina 2
        $umum = Pengumuman::query()->create([
            'id_ekskul' => null,
            'id_user' => $this->admin->id_user,
            'judul' => 'Umum Admin',
            'isi' => 'Isi umum.',
            'tanggal_dibuat' => '2026-12-11 08:00:00',
        ]);
        $adminOnPramuka = Pengumuman::query()->create([
            'id_ekskul' => $this->pramuka->id_ekskul,
            'id_user' => $this->admin->id_user,
            'judul' => 'Admin di Pramuka',
            'isi' => 'Dibuat admin.',
            'tanggal_dibuat' => '2026-12-11 09:00:00',
        ]);
        $basketByPembina2 = Pengumuman::query()->create([
            'id_ekskul' => $this->basket->id_ekskul,
            'id_user' => $this->pembina2User->id_user,
            'judul' => 'Info Basket',
            'isi' => 'Latihan basket.',
            'tanggal_dibuat' => '2026-12-11 10:00:00',
        ]);

        foreach ([$umum, $adminOnPramuka, $basketByPembina2] as $forbidden) {
            $this->actingAs($this->pembina1User)->get("/pengumuman/{$forbidden->id_pengumuman}/edit")->assertForbidden();
            $this->actingAs($this->pembina1User)->patch("/pengumuman/{$forbidden->id_pengumuman}", [
                'id_ekskul' => (string) $this->pramuka->id_ekskul,
                'judul' => 'Retas',
                'isi' => 'Retas',
            ])->assertForbidden();
        }

        // Scope baca Pembina 1: hanya umum + Pramuka (tidak melihat Basket)
        $indexPembina1 = $this->actingAs($this->pembina1User)->get('/pengumuman');
        $indexPembina1->assertOk();
        $indexPembina1->assertViewHas('rows', function (array $rows): bool {
            $ids = array_column($rows, 'judul');

            return ! in_array('Info Basket', $ids, true)
                && in_array('Umum Admin', $ids, true)
                && in_array('Info Pramuka Revisi', $ids, true);
        });
    }

    public function test_read_scope_and_write_authorization_for_guest_siswa_and_orang_tua(): void
    {
        $tahunAktif = (string) config('ekskulku.tahun_ajaran', '2026/2027');

        $umum = Pengumuman::query()->create([
            'id_ekskul' => null,
            'id_user' => $this->admin->id_user,
            'judul' => 'Pengumuman Umum',
            'isi' => 'Untuk semua.',
            'tanggal_dibuat' => '2026-12-11 08:00:00',
        ]);
        $infoPramuka = Pengumuman::query()->create([
            'id_ekskul' => $this->pramuka->id_ekskul,
            'id_user' => $this->pembina1User->id_user,
            'judul' => 'Info Pramuka',
            'isi' => 'Khusus Pramuka.',
            'tanggal_dibuat' => '2026-12-11 09:00:00',
        ]);
        $infoBasket = Pengumuman::query()->create([
            'id_ekskul' => $this->basket->id_ekskul,
            'id_user' => $this->pembina2User->id_user,
            'judul' => 'Info Basket',
            'isi' => 'Khusus Basket.',
            'tanggal_dibuat' => '2026-12-11 10:00:00',
        ]);

        // Guest ditolak
        $this->get('/pengumuman')->assertRedirect(route('login'));
        $this->get('/pengumuman/create')->assertRedirect(route('login'));
        $this->post('/pengumuman', [])->assertRedirect(route('login'));
        $this->get("/pengumuman/{$umum->id_pengumuman}/edit")->assertRedirect(route('login'));
        $this->patch("/pengumuman/{$umum->id_pengumuman}", [])->assertRedirect(route('login'));

        // Setup Orang Tua A (2 anak: Siswa A disetujui Pramuka, menunggu Basket; Siswa B disetujui Basket)
        $ortuAUser = User::query()->create([
            'nama' => 'Orang Tua A',
            'email' => 'ortu-a@example.com',
            'password' => 'secret123',
            'role' => 'orang_tua',
            'status_akun' => 'aktif',
        ]);
        $ortuA = OrangTua::query()->create([
            'id_user' => $ortuAUser->id_user,
            'nama_orangtua' => 'Orang Tua A',
        ]);

        $ortuTanpaAnakUser = User::query()->create([
            'nama' => 'Orang Tua Kosong',
            'email' => 'ortu-empty@example.com',
            'password' => 'secret123',
            'role' => 'orang_tua',
            'status_akun' => 'aktif',
        ]);
        OrangTua::query()->create([
            'id_user' => $ortuTanpaAnakUser->id_user,
            'nama_orangtua' => 'Orang Tua Kosong',
        ]);

        $siswaAUser = User::query()->create([
            'nama' => 'Siswa A',
            'email' => 'siswa-a@example.com',
            'password' => 'secret123',
            'role' => 'siswa',
            'status_akun' => 'aktif',
        ]);
        $siswaA = Siswa::query()->create([
            'id_user' => $siswaAUser->id_user,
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
        $siswaB = Siswa::query()->create([
            'id_user' => $siswaBUser->id_user,
            'id_orangtua' => $ortuA->id_orangtua,
            'nisn' => '0000000002',
            'nama' => 'Siswa B',
            'kelas' => 'XI',
            'jenis_kelamin' => 'Perempuan',
        ]);

        // Siswa C milik orang tua lain (disetujui Basket) untuk uji manipulasi session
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
        $siswaCUser = User::query()->create([
            'nama' => 'Siswa C',
            'email' => 'siswa-c@example.com',
            'password' => 'secret123',
            'role' => 'siswa',
            'status_akun' => 'aktif',
        ]);
        $siswaC = Siswa::query()->create([
            'id_user' => $siswaCUser->id_user,
            'id_orangtua' => $ortuB->id_orangtua,
            'nisn' => '0000000003',
            'nama' => 'Siswa C',
            'kelas' => 'X',
            'jenis_kelamin' => 'Laki-laki',
        ]);

        // Siswa A: disetujui Pramuka (tahun aktif), menunggu Basket (tahun aktif), disetujui Basket (tahun lama)
        Pendaftaran::query()->create([
            'id_siswa' => $siswaA->id_siswa,
            'id_ekskul' => $this->pramuka->id_ekskul,
            'tanggal_daftar' => '2026-07-20',
            'tahun_ajaran' => $tahunAktif,
            'status' => 'disetujui',
        ]);
        Pendaftaran::query()->create([
            'id_siswa' => $siswaA->id_siswa,
            'id_ekskul' => $this->basket->id_ekskul,
            'tanggal_daftar' => '2026-07-21',
            'tahun_ajaran' => $tahunAktif,
            'status' => 'menunggu',
        ]);
        Pendaftaran::query()->create([
            'id_siswa' => $siswaA->id_siswa,
            'id_ekskul' => $this->basket->id_ekskul,
            'tanggal_daftar' => '2025-07-21',
            'tahun_ajaran' => '2025/2026',
            'status' => 'disetujui',
        ]);

        // Siswa B: disetujui Basket (tahun aktif)
        Pendaftaran::query()->create([
            'id_siswa' => $siswaB->id_siswa,
            'id_ekskul' => $this->basket->id_ekskul,
            'tanggal_daftar' => '2026-07-22',
            'tahun_ajaran' => $tahunAktif,
            'status' => 'disetujui',
        ]);

        // Siswa C: disetujui Basket (tahun aktif)
        Pendaftaran::query()->create([
            'id_siswa' => $siswaC->id_siswa,
            'id_ekskul' => $this->basket->id_ekskul,
            'tanggal_daftar' => '2026-07-22',
            'tahun_ajaran' => $tahunAktif,
            'status' => 'disetujui',
        ]);

        // Siswa & Orang Tua mendapat 403 pada route mutasi
        foreach ([$siswaAUser, $ortuAUser] as $reader) {
            $this->actingAs($reader)->get('/pengumuman/create')->assertForbidden();
            $this->actingAs($reader)->post('/pengumuman', [
                'id_ekskul' => (string) $this->pramuka->id_ekskul,
                'judul' => 'X',
                'isi' => 'Y',
            ])->assertForbidden();
            $this->actingAs($reader)->get("/pengumuman/{$infoPramuka->id_pengumuman}/edit")->assertForbidden();
            $this->actingAs($reader)->patch("/pengumuman/{$infoPramuka->id_pengumuman}", [
                'id_ekskul' => (string) $this->pramuka->id_ekskul,
                'judul' => 'X',
                'isi' => 'Y',
            ])->assertForbidden();
        }

        // Siswa A hanya melihat Umum + Pramuka (bukan Basket yang menunggu/tahun lama)
        $siswaRes = $this->actingAs($siswaAUser)->get('/pengumuman');
        $siswaRes->assertOk();
        $siswaRes->assertViewHas('rows', function (array $rows) use ($infoPramuka, $umum): bool {
            $ids = array_column($rows, 'id_pengumuman');

            return $ids === [(string) $infoPramuka->id_pengumuman, (string) $umum->id_pengumuman];
        });

        // Orang Tua A default anak pertama (Siswa A) -> Umum + Pramuka
        $ortuDefaultRes = $this->actingAs($ortuAUser)->get('/pengumuman');
        $ortuDefaultRes->assertOk();
        $ortuDefaultRes->assertViewHas('anakAktif', fn (?array $anakAktif): bool => ($anakAktif['id_siswa'] ?? null) === (string) $siswaA->id_siswa);
        $ortuDefaultRes->assertViewHas('rows', function (array $rows) use ($infoPramuka, $umum): bool {
            $ids = array_column($rows, 'id_pengumuman');

            return $ids === [(string) $infoPramuka->id_pengumuman, (string) $umum->id_pengumuman];
        });

        // Orang Tua A dengan anak aktif Siswa B di session -> Umum + Basket
        $ortuChildBRes = $this->actingAs($ortuAUser)
            ->withSession(['real.anak_aktif_id' => (string) $siswaB->id_siswa])
            ->get('/pengumuman');
        $ortuChildBRes->assertOk();
        $ortuChildBRes->assertViewHas('anakAktif', fn (?array $anakAktif): bool => ($anakAktif['id_siswa'] ?? null) === (string) $siswaB->id_siswa);
        $ortuChildBRes->assertViewHas('rows', function (array $rows) use ($infoBasket, $umum): bool {
            $ids = array_column($rows, 'id_pengumuman');

            return $ids === [(string) $infoBasket->id_pengumuman, (string) $umum->id_pengumuman];
        });

        // Session manipulasi mengarah ke Siswa C milik orang tua lain -> fallback aman ke anak pertama milik Orang Tua A (Siswa A)
        $ortuTamperedRes = $this->actingAs($ortuAUser)
            ->withSession(['real.anak_aktif_id' => (string) $siswaC->id_siswa])
            ->get('/pengumuman');
        $ortuTamperedRes->assertOk();
        $ortuTamperedRes->assertViewHas('anakAktif', fn (?array $anakAktif): bool => ($anakAktif['id_siswa'] ?? null) === (string) $siswaA->id_siswa);
        $ortuTamperedRes->assertViewHas('rows', function (array $rows) use ($infoPramuka, $umum): bool {
            $ids = array_column($rows, 'id_pengumuman');

            return $ids === [(string) $infoPramuka->id_pengumuman, (string) $umum->id_pengumuman];
        });

        // Orang Tua tanpa anak -> hanya melihat pengumuman umum
        $ortuEmptyRes = $this->actingAs($ortuTanpaAnakUser)->get('/pengumuman');
        $ortuEmptyRes->assertOk();
        $ortuEmptyRes->assertViewHas('anak', []);
        $ortuEmptyRes->assertViewHas('anakAktif', null);
        $ortuEmptyRes->assertViewHas('rows', fn (array $rows): bool => array_column($rows, 'id_pengumuman') === [(string) $umum->id_pengumuman]);
    }
}
