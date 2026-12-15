<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RealAuthTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->assertFalse((bool) config('ekskulku.mock'), 'RealAuthTest wajib berjalan pada EKSKULKU_MOCK=false.');
        $this->assertTrue(app()->environment('testing'), 'RealAuthTest wajib berjalan pada APP_ENV=testing.');

        $connection = config('database.default');
        $database = config("database.connections.{$connection}.database");

        if ($connection === 'sqlite' && $database === ':memory:') {
            Schema::dropIfExists('prestasi');
            Schema::dropIfExists('lomba');
            Schema::dropIfExists('tagihan');
            Schema::dropIfExists('absensi');
            Schema::dropIfExists('jadwal');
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
            });

            Schema::create('pendaftaran', function (Blueprint $table): void {
                $table->id('id_pendaftaran');
                $table->foreignId('id_siswa')->constrained('siswa', 'id_siswa');
                $table->foreignId('id_ekskul')->constrained('ekstrakurikuler', 'id_ekskul');
                $table->date('tanggal_daftar');
                $table->string('tahun_ajaran', 20);
                $table->string('status', 20)->default('menunggu');
            });

            Schema::create('jadwal', function (Blueprint $table): void {
                $table->id('id_jadwal');
                $table->foreignId('id_ekskul')->constrained('ekstrakurikuler', 'id_ekskul');
                $table->string('hari', 15);
                $table->time('jam_mulai');
                $table->time('jam_selesai');
                $table->string('lokasi', 100);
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
            });
        } else {
            $this->fail('Koneksi database test bukan sqlite :memory: terisolasi; gagal tertutup demi keamanan Supabase bersama.');
        }

        RateLimiter::clear('login|admin@example.com|127.0.0.1');
    }

    public function test_auth_01_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/akun')->assertRedirect(route('login'));
    }

    public function test_auth_02_four_roles_can_login_and_open_matching_dashboard_with_regenerated_session(): void
    {
        $roles = [
            'admin' => 'admin@example.com',
            'pembina' => 'pembina1@example.com',
            'siswa' => 'siswa1@example.com',
            'orang_tua' => 'orangtua1@example.com',
        ];

        foreach ($roles as $role => $email) {
            $user = User::query()->create([
                'nama' => ucfirst($role).' Test',
                'email' => $email,
                'password' => 'secret123',
                'role' => $role,
                'status_akun' => 'aktif',
            ]);

            $this->get('/login')->assertOk();
            $initialSessionId = session()->getId();

            $response = $this->post('/login', [
                'email' => $email,
                'password' => 'secret123',
            ]);

            $response->assertRedirect(route('dashboard'));
            $this->assertAuthenticatedAs($user);
            $this->assertNotSame($initialSessionId, session()->getId());

            $dashboard = $this->get('/dashboard');
            $dashboard->assertOk();
            $dashboard->assertViewIs("dashboard.{$role}");
            $dashboard->assertViewHas('mode', 'real');
            $dashboard->assertViewHas('viewer', [
                'id_user' => (string) $user->id_user,
                'nama' => $user->nama,
                'role' => $role,
            ]);
            $expectedSummary = $role === 'pembina'
                ? [
                    'anggota' => 0,
                    'pendaftaran_menunggu' => null,
                    'jadwal' => 0,
                    'absensi' => 0,
                    'prestasi' => 0,
                    'tagihan_belum_lunas' => null,
                ]
                : [
                    'anggota' => 0,
                    'pendaftaran_menunggu' => 0,
                    'jadwal' => 0,
                    'absensi' => 0,
                    'prestasi' => 0,
                    'tagihan_belum_lunas' => 0,
                ];

            $dashboard->assertViewHas('summary', $expectedSummary);

            $this->post('/logout')->assertRedirect(route('login'));
            $this->assertGuest();
        }
    }

    public function test_auth_03_rejects_invalid_credentials_dummy_disabled_inactive_and_normalizes_email(): void
    {
        User::query()->create([
            'nama' => 'Admin Aktif',
            'email' => 'admin@example.com',
            'password' => 'secret123',
            'role' => 'admin',
            'status_akun' => 'aktif',
        ]);

        \Illuminate\Support\Facades\DB::table('users')->insert([
            'nama' => 'User Dummy Disabled',
            'email' => 'disabled@example.com',
            'password' => '!dummy-disabled',
            'role' => 'siswa',
            'status_akun' => 'aktif',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        User::query()->create([
            'nama' => 'User Nonaktif',
            'email' => 'nonaktif@example.com',
            'password' => 'secret123',
            'role' => 'siswa',
            'status_akun' => 'nonaktif',
        ]);

        // Password salah & tidak flash password
        $wrongPass = $this->from('/login')->post('/login', [
            'email' => 'admin@example.com',
            'password' => 'salah',
        ]);
        $wrongPass->assertRedirect('/login');
        $wrongPass->assertSessionHasErrors('email');
        $this->assertNull(session()->getOldInput('password'));
        $this->assertGuest();

        // Password !dummy-disabled ditolak
        $this->from('/login')->post('/login', [
            'email' => 'disabled@example.com',
            'password' => '!dummy-disabled',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Akun nonaktif ditolak
        $this->from('/login')->post('/login', [
            'email' => 'nonaktif@example.com',
            'password' => 'secret123',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Email beda kapitalisasi + spasi berhasil
        $this->post('/login', [
            'email' => '  Admin@Example.COM ',
            'password' => 'secret123',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        $this->post('/logout');

        // Rate limit aktif setelah 5 kali gagal
        for ($i = 0; $i < 5; $i++) {
            $this->from('/login')->post('/login', [
                'email' => 'rate@example.com',
                'password' => 'wrong',
            ])->assertSessionHasErrors('email');
        }

        $throttled = $this->from('/login')->post('/login', [
            'email' => 'rate@example.com',
            'password' => 'wrong',
        ]);
        $throttled->assertSessionHasErrors('email');
        $this->assertStringContainsString('Terlalu banyak percobaan', session('errors')->first('email'));
    }

    public function test_auth_04_logout_and_deactivated_account_invalidate_session(): void
    {
        $user = User::query()->create([
            'nama' => 'Siswa Aktif',
            'email' => 'siswa-active@example.com',
            'password' => Hash::make('secret123'),
            'role' => 'siswa',
            'status_akun' => 'aktif',
        ]);

        // Logout mengakhiri sesi
        $this->post('/login', [
            'email' => 'siswa-active@example.com',
            'password' => 'secret123',
        ])->assertRedirect(route('dashboard'));

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
        $this->get('/dashboard')->assertRedirect(route('login'));

        // Login lagi lalu akun dinonaktifkan di DB
        $this->post('/login', [
            'email' => 'siswa-active@example.com',
            'password' => 'secret123',
        ])->assertRedirect(route('dashboard'));

        $user->update(['status_akun' => 'nonaktif']);
        $this->app['auth']->forgetGuards();

        $this->get('/dashboard')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        // POST /logout tetap diizinkan untuk akun nonaktif (tanpa account.active)
        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_role_middleware_enforces_403_for_unauthorized_role_and_allows_authorized_role(): void
    {
        $siswa = User::query()->create([
            'nama' => 'Siswa Test',
            'email' => 'siswa-role@example.com',
            'password' => 'secret123',
            'role' => 'siswa',
            'status_akun' => 'aktif',
        ]);

        $admin = User::query()->create([
            'nama' => 'Admin Test',
            'email' => 'admin-role@example.com',
            'password' => 'secret123',
            'role' => 'admin',
            'status_akun' => 'aktif',
        ]);

        $this->actingAs($siswa)->get('/akun')->assertForbidden();
        $this->actingAs($siswa)->get('/ekstrakurikuler/create')->assertForbidden();
        $this->actingAs($siswa)->get('/rekap')->assertForbidden();
        $this->actingAs($admin)->post('/pendaftaran', [])->assertForbidden();

        $this->actingAs($admin)->get('/akun')->assertOk();
        $this->actingAs($admin)->get('/rekap')->assertOk();
    }
}
