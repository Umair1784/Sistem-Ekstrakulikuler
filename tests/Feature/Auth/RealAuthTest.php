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
            Schema::dropIfExists('siswa');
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
            $dashboard->assertViewHas('summary', [
                'anggota' => null,
                'pendaftaran_menunggu' => null,
                'jadwal' => null,
                'absensi' => null,
                'prestasi' => null,
                'tagihan_belum_lunas' => null,
            ]);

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

    public function test_unauthorized_role_on_503_route_receives_403_while_authorized_role_receives_503(): void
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
        $this->actingAs($siswa)->patch('/pendaftaran/1/keputusan')->assertForbidden();
        $this->actingAs($admin)->patch('/pendaftaran/1/keputusan')->assertStatus(503);
    }
}
