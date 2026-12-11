<?php

namespace Tests\Feature\Account;

use App\Models\OrangTua;
use App\Models\Pembina;
use App\Models\Siswa;
use App\Models\User;
use App\Services\AccountService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AccountManagementTest extends TestCase
{
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertFalse((bool) config('ekskulku.mock'), 'AccountManagementTest wajib berjalan pada EKSKULKU_MOCK=false.');
        $this->assertTrue(app()->environment('testing'), 'AccountManagementTest wajib berjalan pada APP_ENV=testing.');

        $connection = config('database.default');
        $database = config("database.connections.{$connection}.database");

        if ($connection === 'sqlite' && $database === ':memory:') {
            DB::statement('PRAGMA foreign_keys = ON');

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
        } else {
            $this->fail('Koneksi database test bukan sqlite :memory: terisolasi; gagal tertutup demi keamanan Supabase bersama.');
        }

        $this->admin = User::query()->create([
            'nama' => 'Admin Utama',
            'email' => 'admin@example.com',
            'password' => 'secret123',
            'role' => 'admin',
            'status_akun' => 'aktif',
        ]);
    }

    public function test_authorization_for_guest_and_non_admin_roles(): void
    {
        $this->get('/akun')->assertRedirect(route('login'));
        $this->get('/akun/create')->assertRedirect(route('login'));
        $this->post('/akun', [])->assertRedirect(route('login'));
        $this->get("/akun/{$this->admin->id_user}/edit")->assertRedirect(route('login'));
        $this->patch("/akun/{$this->admin->id_user}", [])->assertRedirect(route('login'));

        foreach (['pembina', 'siswa', 'orang_tua'] as $role) {
            $user = User::query()->create([
                'nama' => ucfirst($role),
                'email' => "{$role}@example.com",
                'password' => 'secret123',
                'role' => $role,
                'status_akun' => 'aktif',
            ]);

            $this->actingAs($user)->get('/akun')->assertForbidden();
            $this->actingAs($user)->get('/akun/create')->assertForbidden();
            $this->actingAs($user)->post('/akun', [])->assertForbidden();
            $this->actingAs($user)->get("/akun/{$this->admin->id_user}/edit")->assertForbidden();
            $this->actingAs($user)->patch("/akun/{$this->admin->id_user}", [])->assertForbidden();
        }
    }

    public function test_acc_01_nisn_validation_leading_zero_string_and_uniqueness(): void
    {
        $orangTuaUser = User::query()->create([
            'nama' => 'Orang Tua A',
            'email' => 'ortu@example.com',
            'password' => 'secret123',
            'role' => 'orang_tua',
            'status_akun' => 'aktif',
        ]);
        $orangTua = OrangTua::query()->create([
            'id_user' => $orangTuaUser->id_user,
            'nama_orangtua' => 'Orang Tua A',
        ]);

        // NISN < 10 digit, > 10 digit, non-digit ditolak
        foreach (['12345', '00000000001', '000000000A'] as $invalidNisn) {
            $this->actingAs($this->admin)
                ->from('/akun/create')
                ->post('/akun', [
                    'nama' => 'Siswa Invalid',
                    'email' => 'invalid-nisn@example.com',
                    'password' => 'secret123',
                    'password_confirmation' => 'secret123',
                    'role' => 'siswa',
                    'status_akun' => 'aktif',
                    'profil' => [
                        'nisn' => $invalidNisn,
                        'kelas' => 'X',
                        'jenis_kelamin' => 'Laki-laki',
                        'id_orangtua' => (string) $orangTua->id_orangtua,
                    ],
                ])
                ->assertRedirect('/akun/create')
                ->assertSessionHasErrors('profil.nisn');
        }

        // NISN berawalan nol tersimpan utuh sebagai string
        $this->actingAs($this->admin)
            ->post('/akun', [
                'nama' => 'Siswa A',
                'email' => 'siswa1@example.com',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'role' => 'siswa',
                'status_akun' => 'aktif',
                'profil' => [
                    'nisn' => '0000000001',
                    'kelas' => 'X',
                    'jenis_kelamin' => 'Laki-laki',
                    'id_orangtua' => (string) $orangTua->id_orangtua,
                    'alamat' => '   ',
                    'nomor_hp' => '',
                ],
            ])
            ->assertRedirect(route('akun.index'))
            ->assertSessionHas('success');

        $siswaUser = User::query()->where('email', 'siswa1@example.com')->firstOrFail();
        $siswa = $siswaUser->siswa;
        $this->assertNotNull($siswa);
        $this->assertSame('0000000001', $siswa->nisn);
        $this->assertNull($siswa->alamat);
        $this->assertNull($siswa->nomor_hp);

        $editResponse = $this->actingAs($this->admin)->get("/akun/{$siswaUser->id_user}/edit");
        $editResponse->assertOk();
        $editResponse->assertViewHas('item', function (array $item) use ($siswaUser, $orangTua): bool {
            return $item['id_user'] === (string) $siswaUser->id_user
                && $item['profil']['nisn'] === '0000000001'
                && $item['profil']['id_orangtua'] === (string) $orangTua->id_orangtua
                && $item['profil']['alamat'] === null
                && $item['profil']['nomor_hp'] === null;
        });

        // NISN duplikat saat create ditolak
        $this->actingAs($this->admin)
            ->from('/akun/create')
            ->post('/akun', [
                'nama' => 'Siswa B',
                'email' => 'siswa2@example.com',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'role' => 'siswa',
                'status_akun' => 'aktif',
                'profil' => [
                    'nisn' => '0000000001',
                    'kelas' => 'XI',
                    'jenis_kelamin' => 'Perempuan',
                    'id_orangtua' => (string) $orangTua->id_orangtua,
                ],
            ])
            ->assertSessionHasErrors('profil.nisn');

        // Buat siswa kedua lalu coba ubah NISN-nya ke NISN siswa pertama -> ditolak
        $this->actingAs($this->admin)
            ->post('/akun', [
                'nama' => 'Siswa B',
                'email' => 'siswa2@example.com',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'role' => 'siswa',
                'status_akun' => 'aktif',
                'profil' => [
                    'nisn' => '0000000002',
                    'kelas' => 'XI',
                    'jenis_kelamin' => 'Perempuan',
                    'id_orangtua' => (string) $orangTua->id_orangtua,
                ],
            ])
            ->assertRedirect(route('akun.index'));

        $siswa2User = User::query()->where('email', 'siswa2@example.com')->firstOrFail();
        $this->actingAs($this->admin)
            ->from("/akun/{$siswa2User->id_user}/edit")
            ->patch("/akun/{$siswa2User->id_user}", [
                'nama' => 'Siswa B',
                'email' => 'siswa2@example.com',
                'status_akun' => 'aktif',
                'profil' => [
                    'nisn' => '0000000001',
                    'kelas' => 'XI',
                    'jenis_kelamin' => 'Perempuan',
                    'id_orangtua' => (string) $orangTua->id_orangtua,
                ],
            ])
            ->assertSessionHasErrors('profil.nisn');
    }

    public function test_acc_02_rejects_duplicate_case_insensitive_email_invalid_profile_and_allows_empty_shared_fields(): void
    {
        $orangTuaUser = User::query()->create([
            'nama' => 'Orang Tua A',
            'email' => 'ortu@example.com',
            'password' => 'secret123',
            'role' => 'orang_tua',
            'status_akun' => 'aktif',
        ]);
        $orangTua = OrangTua::query()->create([
            'id_user' => $orangTuaUser->id_user,
            'nama_orangtua' => 'Orang Tua A',
        ]);

        // Email duplikat beda kapitalisasi ditolak & password tidak di-flash
        $this->actingAs($this->admin)
            ->from('/akun/create')
            ->post('/akun', [
                'nama' => 'Admin Duplikat',
                'email' => '  ADMIN@Example.COM ',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'role' => 'admin',
                'status_akun' => 'aktif',
            ])
            ->assertSessionHasErrors('email');
        $this->assertNull(session()->getOldInput('password'));
        $this->assertNull(session()->getOldInput('password_confirmation'));

        // Nomor HP invalid, jenis kelamin invalid, id_orangtua tidak ada ditolak
        foreach (['12345', '08123abc45', '+123456789012345'] as $badPhone) {
            $this->actingAs($this->admin)
                ->from('/akun/create')
                ->post('/akun', [
                    'nama' => 'Pembina Bad Phone',
                    'email' => 'pembina-bad@example.com',
                    'password' => 'secret123',
                    'password_confirmation' => 'secret123',
                    'role' => 'pembina',
                    'status_akun' => 'aktif',
                    'profil' => [
                        'nomor_hp' => $badPhone,
                    ],
                ])
                ->assertSessionHasErrors('profil.nomor_hp');
        }

        $this->actingAs($this->admin)
            ->from('/akun/create')
            ->post('/akun', [
                'nama' => 'Siswa Invalid',
                'email' => 'siswa-bad@example.com',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'role' => 'siswa',
                'status_akun' => 'aktif',
                'profil' => [
                    'nisn' => '0000000009',
                    'kelas' => 'X',
                    'jenis_kelamin' => 'Lainnya',
                    'id_orangtua' => '9999',
                ],
            ])
            ->assertSessionHasErrors(['profil.jenis_kelamin', 'profil.id_orangtua']);

        // Field profil di luar role yang terisi (filled) ditolak
        $this->actingAs($this->admin)
            ->from('/akun/create')
            ->post('/akun', [
                'nama' => 'Admin Salah Profil',
                'email' => 'admin-mismatch@example.com',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'role' => 'admin',
                'status_akun' => 'aktif',
                'profil' => [
                    'nisn' => '0000000099',
                ],
            ])
            ->assertSessionHasErrors('profil.nisn');

        // Form bersama yang mengirim field profil di luar role bernilai kosong / spasi tetap diterima
        $this->actingAs($this->admin)
            ->post('/akun', [
                'nama' => 'Admin Shared Form',
                'email' => '  Admin.Baru@Example.COM ',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'role' => 'admin',
                'status_akun' => 'aktif',
                'profil' => [
                    'nisn' => '',
                    'kelas' => '   ',
                    'jenis_kelamin' => '',
                    'id_orangtua' => '',
                    'nomor_hp' => '   ',
                    'alamat' => '',
                ],
            ])
            ->assertRedirect(route('akun.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'email' => 'admin.baru@example.com',
            'role' => 'admin',
        ]);

        // Siswa dengan HP +6281234567890 valid diterima
        $this->actingAs($this->admin)
            ->post('/akun', [
                'nama' => 'Siswa Valid',
                'email' => 'siswa-valid@example.com',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'role' => 'siswa',
                'status_akun' => 'aktif',
                'profil' => [
                    'nisn' => '0000000010',
                    'kelas' => 'XII',
                    'jenis_kelamin' => 'Perempuan',
                    'id_orangtua' => (string) $orangTua->id_orangtua,
                    'nomor_hp' => '+6281234567890',
                    'alamat' => 'Jl. Mawar No. 1',
                ],
            ])
            ->assertRedirect(route('akun.index'));
    }

    public function test_acc_02_create_update_all_roles_immutable_role_optional_password_and_profile_sync(): void
    {
        // Create orang_tua
        $this->actingAs($this->admin)
            ->post('/akun', [
                'nama' => 'Ibu Budi',
                'email' => 'ibu@example.com',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'role' => 'orang_tua',
                'status_akun' => 'aktif',
                'profil' => [
                    'nomor_hp' => '081234567890',
                    'alamat' => 'Bogor',
                ],
            ])
            ->assertRedirect(route('akun.index'));

        $ortuUser = User::query()->where('email', 'ibu@example.com')->firstOrFail();
        $this->assertSame('Ibu Budi', $ortuUser->orangTua?->nama_orangtua);

        // Create pembina
        $this->actingAs($this->admin)
            ->post('/akun', [
                'nama' => 'Pak Pembina',
                'email' => 'PEMBINA.BARU@Example.com',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'role' => 'pembina',
                'status_akun' => 'aktif',
                'profil' => [
                    'nomor_hp' => '081299998888',
                ],
            ])
            ->assertRedirect(route('akun.index'));

        $pembinaUser = User::query()->where('email', 'pembina.baru@example.com')->firstOrFail();
        $this->assertSame('Pak Pembina', $pembinaUser->pembina?->nama_pembina);
        $this->assertSame('pembina.baru@example.com', $pembinaUser->pembina?->email);

        // Update pembina tanpa password -> password lama tetap berlaku, nama/email tersinkron ke profil
        $this->actingAs($this->admin)
            ->patch("/akun/{$pembinaUser->id_user}", [
                'nama' => 'Pak Pembina Updated',
                'email' => 'pembina.updated@example.com',
                'role' => 'pembina',
                'status_akun' => 'aktif',
                'password' => '',
                'password_confirmation' => '',
                'profil' => [
                    'nomor_hp' => '   ',
                ],
            ])
            ->assertRedirect(route('akun.index'));

        $pembinaUser->refresh();
        $this->assertTrue(Hash::check('secret123', $pembinaUser->password));
        $this->assertSame('Pak Pembina Updated', $pembinaUser->pembina?->nama_pembina);
        $this->assertSame('pembina.updated@example.com', $pembinaUser->pembina?->email);
        $this->assertNull($pembinaUser->pembina?->nomor_hp);

        // Update pembina dengan password baru -> password berubah
        $this->actingAs($this->admin)
            ->patch("/akun/{$pembinaUser->id_user}", [
                'nama' => 'Pak Pembina Updated',
                'email' => 'pembina.updated@example.com',
                'status_akun' => 'nonaktif',
                'password' => 'newpass123',
                'password_confirmation' => 'newpass123',
                'profil' => [
                    'nomor_hp' => '081277776666',
                ],
            ])
            ->assertRedirect(route('akun.index'));

        $pembinaUser->refresh();
        $this->assertTrue(Hash::check('newpass123', $pembinaUser->password));
        $this->assertSame('nonaktif', $pembinaUser->status_akun);

        // Role immutable saat edit
        $this->actingAs($this->admin)
            ->from("/akun/{$pembinaUser->id_user}/edit")
            ->patch("/akun/{$pembinaUser->id_user}", [
                'nama' => 'Pak Pembina Updated',
                'email' => 'pembina.updated@example.com',
                'role' => 'admin',
                'status_akun' => 'aktif',
            ])
            ->assertSessionHasErrors('role');
        $this->assertSame('pembina', $pembinaUser->fresh()->role);

        // Index menampilkan view data tanpa password & ID string
        $index = $this->actingAs($this->admin)->get('/akun');
        $index->assertOk();
        $index->assertViewIs('akun.index');
        $index->assertViewHas('rows', function (array $rows): bool {
            $first = $rows[0] ?? null;

            return is_array($first)
                && is_string($first['id_user'])
                && ! array_key_exists('password', $first)
                && $first['profil'] === [];
        });

        // 404 untuk user tidak ditemukan
        $this->actingAs($this->admin)->get('/akun/99999/edit')->assertNotFound();
    }

    public function test_acc_02_atomic_transaction_rolls_back_user_when_profile_creation_fails(): void
    {
        $orangTuaUser = User::query()->create([
            'nama' => 'Orang Tua A',
            'email' => 'ortu-atomic@example.com',
            'password' => 'secret123',
            'role' => 'orang_tua',
            'status_akun' => 'aktif',
        ]);
        $orangTua = OrangTua::query()->create([
            'id_user' => $orangTuaUser->id_user,
            'nama_orangtua' => 'Orang Tua A',
        ]);

        Siswa::creating(static function (): void {
            throw new \RuntimeException('Simulasi gagal simpan profil siswa');
        });

        try {
            app(AccountService::class)->create([
                'nama' => 'Siswa Gagal',
                'email' => 'rollback-siswa@example.com',
                'password' => 'secret123',
                'role' => 'siswa',
                'status_akun' => 'aktif',
                'profil' => [
                    'nisn' => '0000000088',
                    'kelas' => 'X',
                    'jenis_kelamin' => 'Laki-laki',
                    'id_orangtua' => (string) $orangTua->id_orangtua,
                ],
            ]);

            $this->fail('Seharusnya melempar RuntimeException.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Simulasi gagal simpan profil siswa', $e->getMessage());
        } finally {
            Siswa::flushEventListeners();
        }

        $this->assertDatabaseMissing('users', [
            'email' => 'rollback-siswa@example.com',
        ]);
        $this->assertDatabaseMissing('siswa', [
            'nisn' => '0000000088',
        ]);
    }
}
