<?php

namespace Tests\Feature\Activity;

use App\Models\Ekstrakurikuler;
use App\Models\Jadwal;
use App\Models\OrangTua;
use App\Models\Pembina;
use App\Models\Pendaftaran;
use App\Models\Siswa;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EkskulPendaftaranAnggotaTest extends TestCase
{
    private User $admin;

    private User $pembina1User;

    private User $pembina2User;

    private Pembina $pembina1;

    private Pembina $pembina2;

    private User $ortuAUser;

    private User $ortuTanpaAnakUser;

    private User $siswaAUser;

    private User $siswaBUser;

    private Siswa $siswaA;

    private Siswa $siswaB;

    private Ekstrakurikuler $pramuka;

    private Ekstrakurikuler $basket;

    private Ekstrakurikuler $padus;

    private Ekstrakurikuler $robotik;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertFalse((bool) config('ekskulku.mock'), 'Test wajib berjalan pada EKSKULKU_MOCK=false.');
        $this->assertTrue(app()->environment('testing'), 'Test wajib berjalan pada APP_ENV=testing.');

        $connection = config('database.default');
        $database = config("database.connections.{$connection}.database");

        if ($connection === 'sqlite' && $database === ':memory:') {
            DB::statement('PRAGMA foreign_keys = ON');

            foreach (['jadwal', 'pendaftaran', 'ekstrakurikuler', 'siswa', 'pembina', 'orang_tua', 'users'] as $table) {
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

            DB::statement(<<<'SQL'
                CREATE TABLE pendaftaran (
                    id_pendaftaran INTEGER PRIMARY KEY AUTOINCREMENT,
                    id_siswa INTEGER NOT NULL,
                    id_ekskul INTEGER NOT NULL,
                    tanggal_daftar DATE NOT NULL,
                    tahun_ajaran VARCHAR(20) NOT NULL,
                    status VARCHAR(20) NOT NULL DEFAULT 'menunggu' CHECK (status IN ('menunggu', 'disetujui', 'ditolak')),
                    FOREIGN KEY (id_siswa) REFERENCES siswa(id_siswa),
                    FOREIGN KEY (id_ekskul) REFERENCES ekstrakurikuler(id_ekskul),
                    UNIQUE (id_siswa, id_ekskul, tahun_ajaran)
                )
            SQL);

            DB::statement(<<<'SQL'
                CREATE TABLE jadwal (
                    id_jadwal INTEGER PRIMARY KEY AUTOINCREMENT,
                    id_ekskul INTEGER NOT NULL,
                    hari VARCHAR(15) NOT NULL CHECK (hari IN ('Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu')),
                    jam_mulai TIME NOT NULL,
                    jam_selesai TIME NOT NULL,
                    lokasi VARCHAR(100) NOT NULL,
                    FOREIGN KEY (id_ekskul) REFERENCES ekstrakurikuler(id_ekskul),
                    CHECK (jam_selesai > jam_mulai)
                )
            SQL);
        } else {
            $this->fail('Koneksi database test bukan sqlite :memory: terisolasi; gagal tertutup demi keamanan Supabase bersama.');
        }

        $this->seedFixture();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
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
        $this->pembina1 = Pembina::query()->create([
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
        $this->pembina2 = Pembina::query()->create([
            'id_user' => $this->pembina2User->id_user,
            'nama_pembina' => 'Pembina Basket',
            'email' => 'pembina2@example.com',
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

        $this->siswaBUser = User::query()->create([
            'nama' => 'Siswa B',
            'email' => 'siswa-b@example.com',
            'password' => 'secret123',
            'role' => 'siswa',
            'status_akun' => 'aktif',
        ]);
        $this->siswaB = Siswa::query()->create([
            'id_user' => $this->siswaBUser->id_user,
            'id_orangtua' => $ortuA->id_orangtua,
            'nisn' => '0000000002',
            'nama' => 'Siswa B',
            'kelas' => 'XI',
            'jenis_kelamin' => 'Perempuan',
        ]);

        $this->pramuka = Ekstrakurikuler::query()->create([
            'id_pembina' => $this->pembina1->id_pembina,
            'nama_ekskul' => 'Pramuka',
            'deskripsi' => 'Kepramukaan',
        ]);
        $this->basket = Ekstrakurikuler::query()->create([
            'id_pembina' => $this->pembina2->id_pembina,
            'nama_ekskul' => 'Basket',
            'deskripsi' => 'Olahraga basket',
        ]);
        $this->padus = Ekstrakurikuler::query()->create([
            'id_pembina' => $this->pembina1->id_pembina,
            'nama_ekskul' => 'Paduan Suara',
        ]);
        $this->robotik = Ekstrakurikuler::query()->create([
            'id_pembina' => $this->pembina2->id_pembina,
            'nama_ekskul' => 'Robotik',
        ]);
    }

    public function test_ekstrakurikuler_crud_authorization_and_view_data_contract(): void
    {
        foreach ([$this->admin, $this->pembina1User, $this->siswaAUser, $this->ortuAUser] as $reader) {
            $res = $this->actingAs($reader)->get('/ekstrakurikuler');
            $res->assertOk();
            $res->assertViewHas('rows', function (array $rows): bool {
                return count($rows) === 4
                    && is_string($rows[0]['id_ekskul'])
                    && is_string($rows[0]['id_pembina'])
                    && array_key_exists('nama_pembina', $rows[0]);
            });
        }

        // Hanya Admin melihat tombol Edit di index dan boleh create/store/edit/update
        $this->actingAs($this->admin)->get('/ekstrakurikuler')->assertSee(route('ekstrakurikuler.edit', ['ekskul' => $this->pramuka->id_ekskul]));
        $this->actingAs($this->siswaAUser)->get('/ekstrakurikuler')->assertDontSee(route('ekstrakurikuler.edit', ['ekskul' => $this->pramuka->id_ekskul]));

        foreach ([$this->pembina1User, $this->siswaAUser, $this->ortuAUser] as $nonAdmin) {
            $this->actingAs($nonAdmin)->get('/ekstrakurikuler/create')->assertForbidden();
            $this->actingAs($nonAdmin)->post('/ekstrakurikuler', [])->assertForbidden();
            $this->actingAs($nonAdmin)->get("/ekstrakurikuler/{$this->pramuka->id_ekskul}/edit")->assertForbidden();
            $this->actingAs($nonAdmin)->patch("/ekstrakurikuler/{$this->pramuka->id_ekskul}", [])->assertForbidden();
        }

        $create = $this->actingAs($this->admin)->get('/ekstrakurikuler/create');
        $create->assertOk();
        $create->assertViewHas('item', fn (array $item): bool => $item['id_ekskul'] === null && $item['nama_ekskul'] === '');
        $create->assertViewHas('options', fn (array $options): bool => count($options['id_pembina']) === 2 && is_string($options['id_pembina'][0]['value']));

        $this->actingAs($this->admin)
            ->post('/ekstrakurikuler', [
                'id_pembina' => (string) $this->pembina1->id_pembina,
                'nama_ekskul' => '  KIR Sains  ',
                'deskripsi' => '   ',
                'visi' => 'Riset muda',
                'misi' => '',
            ])
            ->assertRedirect(route('ekstrakurikuler.index'))
            ->assertSessionHas('success');

        $kir = Ekstrakurikuler::query()->where('nama_ekskul', 'KIR Sains')->firstOrFail();
        $this->assertNull($kir->deskripsi);
        $this->assertNull($kir->misi);

        $this->actingAs($this->admin)
            ->get("/ekstrakurikuler/{$kir->id_ekskul}/edit")
            ->assertOk()
            ->assertViewHas('item', fn (array $item): bool => $item['id_ekskul'] === (string) $kir->id_ekskul && $item['nama_ekskul'] === 'KIR Sains');

        $this->actingAs($this->admin)
            ->patch("/ekstrakurikuler/{$kir->id_ekskul}", [
                'id_pembina' => (string) $this->pembina2->id_pembina,
                'nama_ekskul' => 'KIR Terapan',
                'deskripsi' => 'Eksperimen',
                'visi' => null,
                'misi' => null,
            ])
            ->assertRedirect(route('ekstrakurikuler.index'));

        $this->assertSame('KIR Terapan', $kir->fresh()->nama_ekskul);
        $this->assertSame((int) $this->pembina2->id_pembina, (int) $kir->fresh()->id_pembina);
    }

    public function test_reg_01_02_05_submission_duplicate_rejection_and_role_decisions(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 7, 20, 10, 0, 0, 'Asia/Jakarta'));

        // Pembina & Orang Tua ditolak 403 di GET /pendaftaran (Opsi B); hanya Admin & Siswa
        $this->actingAs($this->pembina1User)->get('/pendaftaran')->assertForbidden();
        $this->actingAs($this->ortuAUser)->get('/pendaftaran')->assertForbidden();
        $this->actingAs($this->admin)->post('/pendaftaran', ['id_ekskul' => (string) $this->pramuka->id_ekskul])->assertForbidden();

        // REG-01: Siswa mengajukan pendaftaran sah -> status menunggu
        $this->actingAs($this->siswaAUser)
            ->post('/pendaftaran', ['id_ekskul' => (string) $this->pramuka->id_ekskul])
            ->assertRedirect(route('pendaftaran.index'))
            ->assertSessionHas('success');

        $pendaftaran = Pendaftaran::query()->firstOrFail();
        $this->assertSame('menunggu', $pendaftaran->status);
        $this->assertSame('2026-07-20', $pendaftaran->getRawOriginal('tanggal_daftar'));
        $this->assertSame('2026/2027', $pendaftaran->tahun_ajaran);

        // Kontrak view data pendaftaran.index
        $this->actingAs($this->siswaAUser)
            ->get('/pendaftaran')
            ->assertOk()
            ->assertViewHas('rows', function (array $rows) use ($pendaftaran): bool {
                return count($rows) === 1
                    && $rows[0]['id_pendaftaran'] === (string) $pendaftaran->id_pendaftaran
                    && $rows[0]['nisn'] === '0000000001'
                    && $rows[0]['status'] === 'menunggu';
            })
            ->assertViewHas('options', fn (array $options): bool => count($options['id_ekskul']) === 4);

        // REG-02: Daftar ulang kombinasi sama saat menunggu ditolak
        $this->actingAs($this->siswaAUser)
            ->from('/pendaftaran')
            ->post('/pendaftaran', ['id_ekskul' => (string) $this->pramuka->id_ekskul])
            ->assertSessionHasErrors('id_ekskul');

        // REG-05: Hanya Admin boleh decide; Pembina/Siswa/Orang Tua -> 403
        foreach ([$this->pembina1User, $this->siswaAUser, $this->ortuAUser] as $nonAdmin) {
            $this->actingAs($nonAdmin)
                ->patch("/pendaftaran/{$pendaftaran->id_pendaftaran}/keputusan", ['keputusan' => 'ditolak'])
                ->assertForbidden();
        }

        // Admin menolak pendaftaran -> status ditolak
        $this->actingAs($this->admin)
            ->patch("/pendaftaran/{$pendaftaran->id_pendaftaran}/keputusan", ['keputusan' => 'ditolak'])
            ->assertRedirect(route('pendaftaran.index'))
            ->assertSessionHas('success');

        $this->assertSame('ditolak', $pendaftaran->fresh()->status);

        // REG-02: Daftar ulang kombinasi sama setelah ditolak tetap ditolak
        $this->actingAs($this->siswaAUser)
            ->from('/pendaftaran')
            ->post('/pendaftaran', ['id_ekskul' => (string) $this->pramuka->id_ekskul])
            ->assertSessionHasErrors('id_ekskul');

        // REG-05: Status final (ditolak) tidak dapat diubah kembali oleh Admin
        $this->actingAs($this->admin)
            ->from('/pendaftaran')
            ->patch("/pendaftaran/{$pendaftaran->id_pendaftaran}/keputusan", ['keputusan' => 'disetujui'])
            ->assertSessionHasErrors('keputusan');
        $this->assertSame('ditolak', $pendaftaran->fresh()->status);
    }

    public function test_reg_03_04_07_max_two_approved_and_schedule_overlap_rules(): void
    {
        // Jadwal Pramuka: Jumat 15:00:00 - 17:00:00
        Jadwal::query()->create([
            'id_ekskul' => $this->pramuka->id_ekskul,
            'hari' => 'Jumat',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '17:00:00',
            'lokasi' => 'Lapangan',
        ]);
        // Jadwal Basket: Jumat 16:00 - 18:00 (bentrok dengan Pramuka!)
        $jadwalBasket = Jadwal::query()->create([
            'id_ekskul' => $this->basket->id_ekskul,
            'hari' => 'Jumat',
            'jam_mulai' => '16:00',
            'jam_selesai' => '18:00',
            'lokasi' => 'GOR',
        ]);
        // Jadwal Padus: Jumat 13:00:00 - 15:00:00 (tepat bersinggungan di 15:00 -> TIDAK bentrok!)
        Jadwal::query()->create([
            'id_ekskul' => $this->padus->id_ekskul,
            'hari' => 'Jumat',
            'jam_mulai' => '13:00:00',
            'jam_selesai' => '15:00:00',
            'lokasi' => 'Aula',
        ]);
        // Jadwal Robotik: Sabtu 09:00:00 - 11:00:00 (aman)
        $jadwalRobotik = Jadwal::query()->create([
            'id_ekskul' => $this->robotik->id_ekskul,
            'hari' => 'Sabtu',
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '11:00:00',
            'lokasi' => 'Lab',
        ]);

        // Siswa A daftar Pramuka & disetujui (disetujui #1)
        $this->actingAs($this->siswaAUser)->post('/pendaftaran', ['id_ekskul' => (string) $this->pramuka->id_ekskul]);
        $pPramuka = Pendaftaran::query()->latest('id_pendaftaran')->firstOrFail();
        $this->actingAs($this->admin)->patch("/pendaftaran/{$pPramuka->id_pendaftaran}/keputusan", ['keputusan' => 'disetujui']);

        // REG-04: Siswa A daftar Basket (bentrok Jumat 16:00-18:00 vs 15:00-17:00) -> ditolak saat daftar
        $this->actingAs($this->siswaAUser)
            ->from('/pendaftaran')
            ->post('/pendaftaran', ['id_ekskul' => (string) $this->basket->id_ekskul])
            ->assertSessionHasErrors('id_ekskul');

        // REG-04: Siswa A daftar Padus (tepat bersinggungan di 15:00) -> diterima!
        $this->actingAs($this->siswaAUser)
            ->post('/pendaftaran', ['id_ekskul' => (string) $this->padus->id_ekskul])
            ->assertRedirect(route('pendaftaran.index'));
        $pPadus = Pendaftaran::query()->latest('id_pendaftaran')->firstOrFail();

        // REG-03: Pending (Padus) tidak dihitung sebagai anggota aktif, sehingga Siswa A (1 disetujui, 1 menunggu) boleh daftar Robotik (Sabtu)
        $this->actingAs($this->siswaAUser)
            ->post('/pendaftaran', ['id_ekskul' => (string) $this->robotik->id_ekskul])
            ->assertRedirect(route('pendaftaran.index'));
        $pRobotik = Pendaftaran::query()->latest('id_pendaftaran')->firstOrFail();

        // REG-07: Ubah jadwal Robotik menjadi bentrok dengan Pramuka (Jumat 15:30-16:30) sebelum Admin menyetujui
        $jadwalRobotik->update([
            'hari' => 'Jumat',
            'jam_mulai' => '15:30:00',
            'jam_selesai' => '16:30:00',
        ]);

        $this->actingAs($this->admin)
            ->from('/pendaftaran')
            ->patch("/pendaftaran/{$pRobotik->id_pendaftaran}/keputusan", ['keputusan' => 'disetujui'])
            ->assertSessionHasErrors('keputusan');
        $this->assertSame('menunggu', $pRobotik->fresh()->status);

        // Kembalikan jadwal Robotik ke Sabtu agar non-bentrok, lalu setujui Padus (disetujui #2)
        $jadwalRobotik->update([
            'hari' => 'Sabtu',
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '11:00:00',
        ]);
        $this->actingAs($this->admin)
            ->patch("/pendaftaran/{$pPadus->id_pendaftaran}/keputusan", ['keputusan' => 'disetujui'])
            ->assertRedirect(route('pendaftaran.index'));

        // REG-03: Siswa A sudah 2 disetujui -> Admin mencoba menyetujui Robotik (ke-3) -> ditolak!
        $this->actingAs($this->admin)
            ->from('/pendaftaran')
            ->patch("/pendaftaran/{$pRobotik->id_pendaftaran}/keputusan", ['keputusan' => 'disetujui'])
            ->assertSessionHasErrors('keputusan');
        $this->assertSame('menunggu', $pRobotik->fresh()->status);

        // REG-03: Siswa A sudah 2 disetujui -> coba daftar ekskul lain (KIR) -> ditolak saat daftar
        $kir = Ekstrakurikuler::query()->create([
            'id_pembina' => $this->pembina1->id_pembina,
            'nama_ekskul' => 'KIR',
        ]);
        $this->actingAs($this->siswaAUser)
            ->from('/pendaftaran')
            ->post('/pendaftaran', ['id_ekskul' => (string) $kir->id_ekskul])
            ->assertSessionHasErrors('id_ekskul');
    }

    public function test_anggota_index_returns_200_and_enforces_four_role_scopes(): void
    {
        // Guest -> login
        $this->get('/anggota')->assertRedirect(route('login'));

        // Siswa A disetujui Pramuka (TA aktif), menunggu Basket (TA aktif), disetujui Basket (TA lama)
        Pendaftaran::query()->create([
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
        Pendaftaran::query()->create([
            'id_siswa' => $this->siswaA->id_siswa,
            'id_ekskul' => $this->basket->id_ekskul,
            'tanggal_daftar' => '2025-07-21',
            'tahun_ajaran' => '2025/2026',
            'status' => 'disetujui',
        ]);

        // Siswa B disetujui Basket (TA aktif)
        Pendaftaran::query()->create([
            'id_siswa' => $this->siswaB->id_siswa,
            'id_ekskul' => $this->basket->id_ekskul,
            'tanggal_daftar' => '2026-07-22',
            'tahun_ajaran' => '2026/2027',
            'status' => 'disetujui',
        ]);

        // Admin: melihat semua anggota disetujui TA aktif (2 baris), dapat filter id_ekskul
        $adminRes = $this->actingAs($this->admin)->get('/anggota');
        $adminRes->assertOk();
        $adminRes->assertViewHas('rows', fn (array $rows): bool => count($rows) === 2 && is_string($rows[0]['id_pendaftaran']));

        $this->actingAs($this->admin)
            ->get("/anggota?id_ekskul={$this->basket->id_ekskul}")
            ->assertOk()
            ->assertViewHas('rows', fn (array $rows): bool => count($rows) === 1 && $rows[0]['nama_siswa'] === 'Siswa B');

        // Pembina 1 (Pramuka & Padus): hanya melihat Siswa A Pramuka; filter ke Basket (Pembina 2) -> 403; filter invalid -> 422
        $this->actingAs($this->pembina1User)
            ->get('/anggota')
            ->assertOk()
            ->assertViewHas('rows', fn (array $rows): bool => count($rows) === 1 && $rows[0]['nama_ekskul'] === 'Pramuka');
        $this->actingAs($this->pembina1User)->get("/anggota?id_ekskul={$this->basket->id_ekskul}")->assertForbidden();
        $this->actingAs($this->pembina1User)->get('/anggota?id_ekskul=abc')->assertStatus(422);

        // Siswa A: hanya melihat keanggotaan disetujui miliknya (Pramuka TA aktif)
        $this->actingAs($this->siswaAUser)
            ->get('/anggota')
            ->assertOk()
            ->assertViewHas('rows', fn (array $rows): bool => count($rows) === 1 && $rows[0]['nama_ekskul'] === 'Pramuka');

        // Orang Tua A: default Siswa A -> Pramuka; pilih Siswa B di session -> Basket
        $this->actingAs($this->ortuAUser)
            ->get('/anggota')
            ->assertOk()
            ->assertViewHas('rows', fn (array $rows): bool => count($rows) === 1 && $rows[0]['nama_siswa'] === 'Siswa A');

        $this->actingAs($this->ortuAUser)
            ->withSession(['real.anak_aktif_id' => (string) $this->siswaB->id_siswa])
            ->get('/anggota')
            ->assertOk()
            ->assertViewHas('rows', fn (array $rows): bool => count($rows) === 1 && $rows[0]['nama_siswa'] === 'Siswa B');

        // Orang Tua tanpa anak -> empty state []
        $this->actingAs($this->ortuTanpaAnakUser)
            ->get('/anggota')
            ->assertOk()
            ->assertViewHas('rows', []);
    }
}
