# BACKEND — Pedoman Implementasi EkskulKu

**Status:** usulan v1.0, 3 Desember 2026. Umair (Lead Programmer) dan Irgi. Database menjadi bagian tanggung jawab backend. Laravel 12.72.0, Blade, PostgreSQL Supabase, Laravel Authentication, Middleware/Policy, Eloquent. Tidak menambah 13 tabel domain, kolom, indeks, atau constraint tanpa perubahan scope yang disetujui. PRD final MVP dan SQL 01–05 adalah acuan.

## 1. Pembagian pekerjaan

| Owner | Modul | Tanggung jawab |
|---|---|---|
| Umair | Foundation, autentikasi, akun/profil, pengumuman, tagihan/pembayaran, deployment | Config, route registry dan common view data, preview guard, User/auth/active middleware, authorization pola bersama, transaksi keuangan, review & integrasi |
| Irgi | Database & Eloquent, katalog ekskul, pendaftaran/anggota, jadwal, absensi, lomba/prestasi | Koordinasi role/koneksi Supabase, mapping 13 model, fixture preview dasar, transaksi pendaftaran, aturan jadwal, absensi dan scope prestasi |
| Bersama | Orang Tua, dashboard, rekap, testing | Owner masing-masing modul menghasilkan data terotorisasi untuk dashboard/rekap; Umair mengoordinasikan pemilih anak dan presenter; Irgi membantu query, pengujian domain dan integrasi |

Ini usulan pembagian per modul agar keduanya menulis business logic, bukan Irgi hanya mengurus database. Tetapkan satu owner setiap PR. Jangan edit registry dan file konfigurasi secara bersamaan. Backend harus dapat menguji request melalui Feature Test tanpa menunggu Blade final; gunakan view minimal/stub pada test bila perlu, lalu tes integrasi view asli.

## 2. Struktur kode target

```text
app/
  Models/                       # 13 model, satu per tabel
  Http/Controllers/             # controller per modul, AuthController, DashboardController
  Http/Controllers/Preview/      # hanya aksi simulasi lokal
  Http/Middleware/               # EnsureAccountIsActive, EnsurePreviewIsLocal, PreviewRole (usulan nama)
  Http/Requests/                # Form Request per aksi penting
  Policies/                     # izin berbasis role + objek
  Services/                     # RegistrationService, AttendanceService, PaymentService, AccountService, dll
  Support/ViewData/             # mapping array sesuai INTEGRATION
  Support/Preview/               # fixture/simulasi session; tanpa query
config/ekskulku.php
routes/web.php                   # entry, tidak ada route ganda
routes/real.php                  # daftar route real (usulan)
routes/preview.php               # daftar route mock (usulan)
database/supabase/               # SQL resmi, pertahankan
database/seeders/               # seeder development, bukan DDL
tests/Feature/                  # auth, policy, domain, preview, integration
```

Sederhanakan bila perlu. Nama class/folder merupakan usulan; route/view/field dalam `INTEGRATION.md` adalah kontrak yang harus disepakati. Controller mengatur request/response; service menangani aturan bisnis lintas tabel dan transaksi; Policy memeriksa akses objek; Form Request melakukan validasi server. Jangan menempatkan aturan bisnis dalam Blade atau JavaScript. Gunakan input tervalidasi dan mapping eksplisit; hindari `$request->all()` pada mass assignment.

## 3. P0 — Preview foundation (kerjakan sebelum backend bisnis selesai)

Tujuan: unblock tiga frontend sekarang meski password Supabase belum benar. Umair dan Irgi mengerjakan P0 paralel dengan pemecahan koneksi. Deliverable kode P0 belum dibuat oleh dokumen ini.

1. Buat `config/ekskulku.php` berisi `mock` dari `env('EKSKULKU_MOCK', false)`, `tahun_ajaran` dari `env('EKSKULKU_TAHUN_AJARAN', '2026/2027')`. Tambahkan hanya nilai contoh non-rahasia ke `.env.example` (`EKSKULKU_MOCK=false`).
2. Registry route real dan preview menggunakan nama/URI/method/parameter yang sama sesuai INTEGRATION, tetapi hanya satu set yang diregistrasi per mode. Usahakan definisi registry bersama atau Feature Test perbandingan route agar kedua daftar tidak drift. Preview tidak memanggil controller real, route model binding, middleware auth real, Eloquent, atau service DB. Untuk route real gunakan middleware auth + akun aktif + Policy; tidak ada fallback mock saat DB gagal.
3. Guard: hanya `APP_ENV=local` dan `EKSKULKU_MOCK=true` boleh membuka preview; gunakan server lokal bind `127.0.0.1` (tidak expose ke internet atau staging). Jika flag true di non-local, gagal tertutup saat boot. Tambahkan middleware runtime pada seluruh route preview agar mengembalikan 404 jika kondisi tidak terpenuhi, termasuk saat cache route salah. Jangan memakai route cache selama pengembangan dua mode; `php artisan optimize:clear` ketika berganti mode. Deployment real wajib flag false, clear cache, dan cek route preview tidak tersedia.
4. Mock login khusus lokal memakai `POST /__preview/login` bernama `preview.login`, CSRF, role allowlist, fixture akun. Ini satu route tambahan khusus lokal dan tidak ada pada real. Mock `/login` dapat menampilkan form email/password untuk UI, serta tombol masuk akun contoh. `login.store` mock boleh mensimulasikan validasi dengan akun dummy tanpa password asli; tidak pernah memanggil `Auth::login()` atau Auth provider real. Simpan identitas pada session key `preview.viewer`; pemilih anak juga `preview.*`; `PreviewRole` memeriksa identitas dan role lokal, tidak memakai session login asli. Regenerasi sesi saat masuk; logout menghapus sesi/CSRF sesuai mekanisme Laravel. Saat ganti mode, bersihkan cookie/session lokal atau gunakan nama cookie berbeda. Semua link aksi harus memakai nama route asli, kecuali pemilih role/reset preview.
5. Fixture berupa array PHP dengan key sesuai `INTEGRATION.md` §4. Sediakan delapan akun dummy, dua pembina dan ekskul, tiga siswa (dua anak untuk satu orang tua), relasi dan contoh status dari SQL 06. Isi juga variasi kosong dan error. Gunakan ID string, NISN berawalan nol, nilai uang string, tanggal server mock yang terkontrol. Satu fixture module per owner; P0 minimal auth/dashboard dan satu modul pendaftaran berjalan, modul lain boleh bertahap namun registry route tersedia untuk view yang sedang dikerjakan. Preview harus dapat dijalankan tanpa `pdo_pgsql`, tanpa jaringan DB dan tanpa migration. Jangan memakai data asli.
6. Simulasi form: GET memakai fixture ditambah overlay session; POST/PATCH memvalidasi format sederhana, mengubah overlay session (jika sudah diimplementasikan), redirect dan flash berlabel `Simulasi`. Tidak mengirim email, menulis DB atau file privat real. Untuk aksi yang belum disimulasikan, beri respons 503/pesan jelas; jangan mengklaim berhasil. Tambahkan `POST /__preview/reset` (nama `preview.reset`) untuk reset overlay dan state, khusus lokal. Sediakan skenario normal/empty/error lewat kontrol lokal; query `scenario` hanya dibaca controller preview, bukan real. Semua preview tetap CSRF dan dibatasi role fixture untuk navigasi; bukan pengujian keamanan real.
7. Common presenter memasok `$viewer,$mode,$tahunAjaran,$anak,$anakAktif` ke kedua mode, tidak memanggil DB pada preview. Banner preview di layout/login. Setiap modul real yang belum siap dapat merespons 503 setelah auth/izin; jangan menyediakan aksi kosong yang sukses.

Contoh wiring (potongan panduan; class, file, alias middleware harus dibuat dahulu):

```php
// routes/web.php
use Illuminate\Support\Facades\Route;

$mock = config('ekskulku.mock', false);
if ($mock && ! app()->environment('local')) {
    throw new \RuntimeException('Preview hanya boleh digunakan secara lokal.');
}
if ($mock) {
    Route::middleware(\App\Http\Middleware\EnsurePreviewIsLocal::class)
        ->group(base_path('routes/preview.php'));
} else {
    require base_path('routes/real.php');
}
```

`EnsurePreviewIsLocal` mengecek dua kondisi tadi pada setiap request, abort 404 jika tidak sesuai. Contoh pasangan nama route (potongan):

```php
// routes/preview.php — di dalam grup preview session/role S atau A
Route::get('/pendaftaran', [PreviewRegistrationController::class, 'index'])
    ->name('pendaftaran.index');
// routes/real.php — di dalam grup auth, aktif, Policy sesuai aksi
Route::get('/pendaftaran', [RegistrationController::class, 'index'])
    ->name('pendaftaran.index');
```

Hanya satu file route aktif. Bukan instruksi untuk menempel keduanya di `web.php`. P0 selesai bila frontend bisa membuka login mock, memilih role, membuka dashboard serta daftar/form pendaftaran tanpa jaringan DB; `route()` bekerja dan mock tidak bisa dibuka non-local. Jalankan tes preview pada local terisolasi; untuk automated test set environment local secara terkendali sebelum bootstrap atau test via proses terpisah, bukan mengizinkan `testing` secara global pada guard.

## 4. Foundation real dan koneksi

Kendala terakhir yang dilaporkan adalah `password authentication failed for user laravel_app`. Jangan menganggap driver atau schema salah. Irgi memverifikasi kredensial role khusus Session Pooler dengan admin DB; Umair menguji dari Laravel. Jangan memakai role `postgres` untuk aplikasi. Jangan expose password, URL lengkap atau `.env` pada prompt Gemini.

```dotenv
APP_ENV=local
EKSKULKU_MOCK=false
EKSKULKU_TAHUN_AJARAN=2026/2027
DB_CONNECTION=pgsql
DB_HOST=<host session pooler>
DB_PORT=5432
DB_DATABASE=postgres
DB_USERNAME=laravel_app.<PROJECT_REF>
DB_PASSWORD=<password role, simpan lokal>
DB_SSLMODE=require
SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync
```

Pastikan `pgsql.sslmode` membaca `DB_SSLMODE`, `DB_URL` tidak menimpa kredensial, PHP `pdo_pgsql` aktif. `php artisan config:clear`, lalu `php artisan tinker`:

```php
DB::select('SELECT current_user, current_database()');
DB::table('siswa')->count();
```

Harapan `laravel_app` dan `postgres`; jumlah siswa awal 3 bila fixture belum berubah. Lanjutkan read-only 13 tabel serta verifikasi TLS dan privilege (TESTING). `APP_TIMEZONE` jika ditambahkan harus dibaca oleh `config/app.php`; set Asia/Jakarta juga pada koneksi PostgreSQL bila memakai default timestamp/DATE database. Verifikasi konfigurasi waktu aktual, jangan mengubah tipe kolom.

Database bersama bukan lingkungan test destruktif. Jangan `migrate`, `migrate:fresh`, `db:wipe`, `db:seed` tanpa review/koordinasi. Domain SQL resmi dijalankan akun migration terpisah; jangan membuat ulang `public.users` melalui migration Laravel default. Driver file/file/sync untuk dev satu instance. Deployment multi-instance membutuhkan keputusan penyimpanan session/cache/file terpisah dari 13 tabel domain. `.env` tidak di Git.

## 5. Eloquent mapping berdasarkan SQL yang diberikan

Semua PK BIGINT identity, incrementing. Semua model memakai `$table`, `$primaryKey` eksplisit. `User` extends Authenticatable; `password` hidden, cast hashed atau Hash::make yang konsisten. Hanya users timestamps true; lainnya false karena tidak memiliki pasangan `created_at`/`updated_at`.

| Model | Table | PK | Timestamps |
|---|---|---|---|
| User | users | id_user | true |
| OrangTua | orang_tua | id_orangtua | false |
| Pembina | pembina | id_pembina | false |
| Siswa | siswa | id_siswa | false |
| Ekstrakurikuler | ekstrakurikuler | id_ekskul | false |
| Pendaftaran | pendaftaran | id_pendaftaran | false |
| Jadwal | jadwal | id_jadwal | false |
| Pengumuman | pengumuman | id_pengumuman | false |
| Absensi | absensi | id_absensi | false |
| Tagihan | tagihan | id_tagihan | false |
| Pembayaran | pembayaran | id_pembayaran | false |
| Lomba | lomba | id_lomba | false |
| Prestasi | prestasi | id_prestasi | false |

Relationship gunakan FK dan local/owner key eksplisit:

| Model anak | belongsTo | FK → PK |
|---|---|---|
| OrangTua, Pembina, Siswa | User | id_user → id_user (unique per profil) |
| Siswa | OrangTua | id_orangtua → id_orangtua |
| Ekstrakurikuler | Pembina | id_pembina → id_pembina |
| Pendaftaran | Siswa, Ekstrakurikuler | id_siswa → id_siswa; id_ekskul → id_ekskul |
| Jadwal | Ekstrakurikuler | id_ekskul → id_ekskul |
| Pengumuman | Ekstrakurikuler (nullable), User | id_ekskul → id_ekskul; id_user → id_user |
| Absensi | Pendaftaran, Jadwal, User verifikator (nullable) | id_pendaftaran; id_jadwal; id_user_verifikator → id_user |
| Tagihan | Pendaftaran | id_pendaftaran → id_pendaftaran |
| Pembayaran | Tagihan, User verifikator (nullable) | id_tagihan; id_verifikator → id_user |
| Lomba | Ekstrakurikuler (nullable) | id_ekskul → id_ekskul |
| Prestasi | Siswa, Lomba | id_siswa; id_lomba |

Buat inverse `hasOne` untuk profil dari User, `hasMany` untuk relasi lain. Cast date/timestamp sesuai kolom, nominal `decimal:2`; NISN string. Tidak memakai kolom `remember_token`, `email_verified_at`, `name` default atau reset token yang tidak ada. Data array untuk Blade lewat presenter, bukan model mentah.

## 6. Aturan bisnis yang wajib di Laravel

**Auth/account.** Email trim + lowercase, validasi unik case-insensitive; karena UNIQUE SQL case-sensitive, semua penulisan melalui service normalisasi yang sama, tangani konflik unique; cek juga data lama yang berbeda kapitalisasi. Jika diperlukan advisory lock terkoordinasi untuk normalisasi legacy, tanpa DDL. Transaksi akun+profil, larang profil role salah; status aktif diperiksa login dan request berikutnya. Session regenerate login, invalidate + regenerate token logout, rate limit login. Role immutable setelah create sebagai usulan untuk menghindari profil orphan; password dummy `!dummy-disabled` tidak valid untuk login. Seeder dev khusus terkontrol mengisi hash melalui Laravel; tanpa hardcode password asli, tanpa mereset data bersama diam-diam.

**Pendaftaran/anggota.** Server menentukan tahun aktif dari konfigurasi, ID siswa dari login. Satu kombinasi siswa/ekskul/tahun menurut UNIQUE, ditolak pun tidak dapat daftar ulang kombinasi sama. Hitung hanya `disetujui` pada tahun aktif (PRD final berbeda dari SRS lama; pending tidak dihitung sebagai anggota). Lock baris siswa saat pengajuan dan keputusan; lock ulang/read status dan data terkini dalam transaksi; hanya Admin keputusan akhir, hanya menunggu bisa diputus. Cek batas dua dan jadwal bentrok pada pengajuan/persetujuan, termasuk overlap pada hari sama dengan kondisi `startA < endB && endA > startB`. Jadwal yang bersisian tanpa overlap diterima. History anggota dari pendaftaran disetujui, tidak perlu tabel keanggotaan.

**Jadwal.** A/P sesuai binaan. Hari, jam dan lokasi SQL. Karena jadwal dapat berubah, usulan: cegah perubahan yang membuat bentrok anggota disetujui, jangan hapus row historis. Untuk mencegah race jadwal vs approval, semua mutasi yang memengaruhi bentrok memperoleh lock transaksi yang sama (misalnya satu PostgreSQL advisory transaction lock khusus scheduling/registration), lalu lock siswa bila diperlukan; konsisten urutan lock. Ini mekanisme implementasi yang diusulkan, bukan constraint baru. Diskusikan keterbatasan jadwal historis yang tidak memiliki tahun. Tidak membangun sesi khusus.

**Absensi.** S hanya tahun aktif, disetujui, ekskul & hari cocok; tanggal/waktu server. PRD hanya menetapkan kecocokan hari; usulan awal check-in sepanjang hari jadwal, kecuali tim setujui jam tertentu. Unique `(id_pendaftaran,id_jadwal,tanggal)` menahan duplikasi; transaksi dan conflict handling harus mempertahankan catatan/waktu awal dan tidak menimpa status final. P manual dan verifikasi hanya binaan; cocokkan FK lintas tabel, final status hadir/izin/sakit/alfa, `id_user_verifikator` dan `waktu_verifikasi` server. Manual boleh null check-in; bila row pending ada gunakan verifikasi, bukan buat row kedua. Rekap hanya catatan final, denominator jumlah catatan final, null jika nol; tidak otomatis menciptakan alfa untuk pertemuan yang tidak tercatat.

**Pengumuman.** Admin umum atau ekskul; Pembina hanya ekskul binaan, tidak boleh mengubah pengumuman Admin di luar kewenangannya (usulan pemilik pembina hanya pengumumannya sendiri). S/O menerima umum dan ekskul terkait anggota disetujui; scope anak diperiksa di tiap request. Tidak ada lampiran atau draft.

**Tagihan/pembayaran.** Admin saja mutasi. Validasi tagihan pendaftaran yang disetujui (usulan), nominal positif, jenis/periode kanonik dan unik secara aplikasi; lock baris pendaftaran pada create/update dan cek ulang. Pembayaran awal menunggu; verifikasi lock tagihan dahulu, lalu payment, cek status, jumlah terverifikasi dan batas nominal. Gunakan aritmetika desimal presisi (mis. integer sen pada PHP 64-bit atau BCMath), bukan float. Update payment dan tagihan atomik; pengulangan keputusan sama tidak menambah jumlah, keputusan berlawanan atas status final ditolak. Penolakan tidak mengurangi sisa; nominal edit tidak di bawah total verified; lock tagihan juga saat edit dan pencatatan pembayaran. PRD tidak menetapkan identifier transaksi eksternal; cegah double submit lewat PRG + token idempotensi session untuk aksi store jika disepakati, jangan klaim menjamin deduplikasi pembayaran dunia nyata tanpa referensi unik. Rekap dan sisa dihitung dari verified saja. Tidak ada kas atau pembayaran online.

**Lomba/prestasi.** A semua, P hanya lomba ekskul binaan (tidak mengelola lomba umum). Validasi siswa anggota ekskul terkait dan cakupan sebelum menulis prestasi (aturan tahun lomba perlu keputusan karena tidak ada tahun pada lomba). Riwayat yang ada tidak dihapus ketika tahun aktif berubah. Unique siswa+lomba+juara. Sertifikat opsional path privat; validasi MIME/ukuran, nama acak, simpan di disk privat, cleanup file jika DB gagal, unduh melalui controller Policy. Jangan gunakan URL publik langsung. S/O hanya prestasi sendiri/anak; lomba umum atau relevan menurut PRD, usulan daftar lomba S/O hanya umum/ekskul yang diikuti atau memiliki prestasi.

**Parent/reporting.** `orang_tua.id_user` cocok dengan user role, query `siswa.id_orangtua` harus cocok; validasi anak terpilih pada setiap request termasuk deep link dan file. Jangan hanya filter tombol. Rekap query berdasarkan scope, gunakan kontrak INTEGRATION; tidak perlu tabel laporan. Jangan bocorkan tagihan di summary Pembina jika scope belum disetujui.

## 7. Urutan pengerjaan dan Definition of Done

P0 preview foundation + pemecahan kredensial → auth dan model inti → akun/katalog/jadwal/pendaftaran → absensi → pengumuman/keuangan/lomba/prestasi → monitoring dan rekap. Kerjakan per vertical slice; Irgi dapat memulai mapping/service sambil Umair menyiapkan auth/preview. Jangan menunggu semua model/fitur selesai untuk satu modul.

- [ ] Real route sesuai kontrak dan middleware/policy aktif, query memakai scope benar.
- [ ] Validasi server, transaksi/locking jika relevan, kegagalan tidak meninggalkan perubahan parsial.
- [ ] View data real sesuai mock; no query dalam Blade.
- [ ] Feature Test success, failure, unauthorized, duplicate/retry dan concurrency yang relevan lulus pada DB terisolasi.
- [ ] Review manusia, tidak ada kredensial, perubahan SQL tidak melebar; PR dan hasil tes dicatat.

Rujukan: [Laravel 12 Database](https://laravel.com/docs/12.x/database), [Validation](https://laravel.com/docs/12.x/validation), [Session](https://laravel.com/docs/12.x/session), [HTTP Tests](https://laravel.com/docs/12.x/http-tests).
