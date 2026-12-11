# TESTING — Strategi Pengujian EkskulKu

**Status:** rencana uji v1.0, 3 Desember 2026. Semua hasil belum dijalankan kecuali bukti yang dilaporkan secara terpisah. PRD final §6 adalah acceptance criteria; dokumen ini menerjemahkannya menjadi skenario. Tidak memakai SRS lama untuk menambah fitur.

## 1. Tiga jalur pengujian yang tidak saling memblokir

| Jalur | Siapa | Lingkungan | Bukti |
|---|---|---|---|
| UI mock | Muti, Dhela, Fatih | local, `EXKULKU_MOCK=true`, fixture PHP/session; tanpa DB | Screenshot, navigasi, form, empty/error state, responsivitas |
| Backend | Umair, Irgi | `testing`, `EXKULKU_MOCK=false`, PostgreSQL terisolasi, Feature Test/Unit Test | Output test, status HTTP, perubahan DB, transaksi dan Policy |
| Integration | Owner FE + BE | real mode, Supabase development bersama dengan data dummy terkoordinasi | Satu alur lengkap via Blade, hasil baca/ubah, review |

Mock tidak membuktikan autentikasi asli, Policy, SQL constraint, transaksi, TLS, atau keamanan. Jangan mencentang acceptance PRD hanya karena UI dapat dibuka. Backend dapat menguji request dan perubahan data tanpa UI final, lalu ulangi dengan Blade yang sama saat integrasi. Unit test murni untuk overlap jadwal, perhitungan nominal, status; Feature Test untuk auth/Policy/HTTP/DB. Tidak wajib API test JSON karena Blade monolith.

## 2. Setup aman

### A. Preview frontend

Ikuti `FRONTEND.md` §4 setelah kode P0 dibuat. `APP_ENV=local`, `EXKULKU_MOCK=true`, session/cache file, queue sync, SQLite `:memory:` sebagai pagar; tidak membuat schema atau mengakses DB. Run `php artisan serve --host=127.0.0.1 --port=8000` dan `npm run dev` pada terminal terpisah. Uji empat role, pilihan dua anak Orang Tua A, status dan null dari fixture. Gunakan reset preview untuk mengulang skenario. Jangan simpan credential asli pada fixture.

### B. Backend automated test

**Satu Supabase bersama adalah keputusan awal pengembangan, bukan izin menghapus isinya.** Untuk test yang membuat/menghapus data, gunakan database PostgreSQL testing terisolasi (usulan lokal atau project testing terpisah), dipersiapkan backend dengan skrip SQL 01–05, role/privilege yang relevan dan data sintetis. Jika server tersebut belum tersedia, jalankan unit test dan mock dahulu; status DB test tetap blocked. SQL Supabase memerlukan role `anon`/`authenticated`; untuk PostgreSQL lokal role testing setara harus disiapkan administrator secara terpisah, termasuk role `laravel_app`. Jangan mengubah SQL domain hanya untuk kompatibilitas SQLite. Tes RLS Supabase sesungguhnya tetap perlu diverifikasi pada lingkungan Supabase yang sesuai.

Contoh `.env.testing` (hanya placeholder; jangan commit credential):

```dotenv
APP_ENV=testing
EXKULKU_MOCK=false
DB_CONNECTION=pgsql
DB_HOST=<postgresql-testing-terisolasi>
DB_PORT=5432
DB_DATABASE=<nama-db-testing>
DB_USERNAME=<role-testing-terbatas>
DB_PASSWORD=<password-testing>
SESSION_DRIVER=array
CACHE_STORE=array
QUEUE_CONNECTION=sync
```

Gunakan TLS sesuai lingkungan uji; TLS wajib untuk Supabase. Tinjau `phpunit.xml` agar tidak menimpa config menjadi SQLite atau DB tim. Gunakan allowlist eksplisit host+database+identitas lingkungan testing sebelum test yang menulis; gagal tertutup bila belum terkonfigurasi. Jangan menjalankan `RefreshDatabase`, `DatabaseMigrations`, `migrate:fresh`, `db:wipe`, seeder massal, atau suite parallel pada database bersama. DB terisolasi dapat memakai transaksi per tes (mis. DatabaseTransactions) dengan schema sudah disiapkan. Concurrency test memakai koneksi/proses independen dan fixture committed pada DB terisolasi; rollback satu koneksi tidak membuktikan race condition. Setelah uji, bersihkan fixture hanya pada DB terisolasi.

```powershell
php artisan config:clear
php artisan test --testsuite=Unit
# setelah DB testing dan guard diverifikasi:
php artisan test --testsuite=Feature
# contoh jika class ini telah dibuat:
php artisan test --filter=RegistrationTest
```

`php artisan test` dijalankan hanya setelah memeriksa environment test. Jangan gunakan kredensial production atau kredensial developer bersama dalam `.env.testing`.

### C. Pemeriksaan read-only Supabase bersama

Backend real mode (`EXKULKU_MOCK=false`). Periksa `.env` tanpa mempublikasikan password. Tinker:

```php
DB::select('SELECT current_user, current_database()');
DB::select('SELECT ssl FROM pg_stat_ssl WHERE pid = pg_backend_pid()');
collect(['users','orang_tua','pembina','siswa','ekstrakurikuler','pendaftaran','jadwal','pengumuman','absensi','tagihan','pembayaran','lomba','prestasi'])
    ->mapWithKeys(fn ($table) => [$table => DB::table($table)->count()])->all();
```

Harapan role `laravel_app`, DB `postgres`. `pg_stat_ssl` di belakang pooler memeriksa hop server PostgreSQL, bukan bukti tunggal TLS klien→pooler; cek `DB_SSLMODE=require` dan informasi koneksi klien/provider. Target seed awal: 8,2,2,3,2,4,2,2,4,4,3,2,2 (40 total). Perbedaan hitungan bisa disebabkan data berubah; jangan reset tanpa koordinasi. Cek RLS aktif, role bukan owner dan tanpa BYPASSRLS; cek privilege tabel dan sequence. Admin DB jalankan SQL 07 pada testing, bukan tim bersama. SQL 08 hanya simulasi filter; perlu uji nyata role `anon` dan `authenticated` ditolak membaca/menulis tabel, serta CRUD `laravel_app` pada testing. Catat output, jangan share kredensial.

## 3. Matriks acceptance test

ID berikut lokal untuk tracking dan menunjuk kelompok checklist PRD final §6 (urutan 1–10); bukan ID FR lama. Hasil awal seluruhnya **NOT RUN**. `UI` = mock; `BE` = real backend terisolasi; `INT` = integrasi.

| ID / PRD | Skenario | Expected | Jalur |
|---|---|---|---|
| AUTH-01 / 1 | Guest membuka dashboard | Redirect login | BE, INT |
| AUTH-02 / 1 | Email/password empat role benar | Dashboard role benar, session regenerated | BE, INT |
| AUTH-03 / 1 | Password salah atau akun nonaktif | Ditolak, tidak ada sesi login | BE |
| AUTH-04 / 1 | Logout / akun dinonaktifkan setelah login | Akses berikutnya ditolak | BE |
| ACC-01 / 2 | NISN bukan 10 digit, leading zero valid | Input invalid ditolak; zero tetap utuh | UI, BE |
| ACC-02 / 2 | Email beda kapitalisasi; role/profil salah; HP/gender invalid | Ditolak, akun dan profil atomik | BE |
| ACL-01 / 3 | Siswa mengganti ID ke milik siswa lain | 403/404, data tidak terbaca/berubah | BE |
| ACL-02 / 3 | O memilih anak lain/deep link pembayaran atau sertifikat anak lain | 403/404 | BE |
| ACL-03 / 3 | P Pramuka mengubah jadwal/absensi/lomba Basket | 403/404, data tetap | BE |
| ACL-04 / 3 | P menyetujui pendaftaran, S bayar, A verifikasi absensi | 403/404 | BE |
| REG-01 / 4 | S daftar valid | menunggu, tahun aktif dan siswa dari server | UI, BE, INT |
| REG-02 / 4 | Daftar ulang ekskul+tahun sama (termasuk ditolak) | Ditolak oleh service/UNIQUE | BE |
| REG-03 / 4 | Dua disetujui, pengajuan ketiga | Ditolak; pending tidak dihitung sebagai anggota | BE |
| REG-04 / 4 | Jadwal overlap / tepat bersisian | Overlap ditolak; bersisian diterima | BE |
| REG-05 / 4 | Admin approve/reject; ulang keputusan | Hanya menunggu berubah; tidak ada approval ganda | BE, INT |
| REG-06 / 4 | Dua approval bersamaan dengan satu slot siswa tersisa | Hanya satu berhasil, max dua disetujui | BE concurrency |
| REG-07 / 4 | Bentrok berubah antara submit & approval | Approval ditolak; tidak ada state parsial | BE |
| JAD-01 / 5 | Jam mulai >= selesai / hari invalid | Ditolak | UI, BE |
| JAD-02 / 5 | Jadwal valid dan perubahan yang bentrok | Tampil sesuai scope; perubahan konflik ditolak sesuai usulan | BE, INT |
| INF-01 / 5 | Pengumuman umum A dan ekskul P | Hanya target berwenang; P tidak buat umum | UI, BE, INT |
| ATT-01 / 6 | Check-in pada hari valid, approved | menunggu_verifikasi; waktu server | UI, BE, INT |
| ATT-02 / 6 | Jadwal ekskul lain / hari salah / pending membership | Ditolak | BE |
| ATT-03 / 6 | Check-in dua kali/serentak | Satu row, waktu pertama tetap, final tidak tertimpa | BE concurrency |
| ATT-04 / 6 | P verifikasi atau manual | Status final, verifikator+waktu terisi; manual tanpa check-in boleh null | BE, INT |
| ATT-05 / 6 | Rekap final + pending; tidak ada final | Pending tidak dihitung; persentase null bila nol | UI, BE |
| FIN-01 / 7 | Tagihan duplikat / nominal nol, negatif / jatuh tempo invalid | Ditolak; tidak ada tagihan ganda | BE |
| FIN-02 / 7 | Bayar 25.000 verified dari 75.000 | sebagian; sisa 50.000 | BE, INT |
| FIN-03 / 7 | Payment pending atau ditolak | Tidak mengurangi sisa | BE |
| FIN-04 / 7 | Pelunasan tepat, lebih bayar, retry verification | Lunas bila tepat, kelebihan ditolak, retry tidak menggandakan | BE |
| FIN-05 / 7 | Verifikasi serentak melebihi sisa | Total verified <= nominal; transaksi atomik | BE concurrency |
| PRS-01 / 8 | Prestasi valid, FK/duplikat invalid | Valid tersimpan; invalid ditolak | UI, BE |
| PRS-02 / 8 | Sertifikat privat ada/tidak ada/akses lain | Link aman; tanpa file empty; akses lain ditolak | BE, INT |
| LAP-01 / 8 | Rekap per scope | Data dan angka sesuai sumber, empty state | UI, BE, INT |
| DB-01 / 9 | Koneksi pgsql/TLS dan role app | Koneksi benar; tidak menduplikasi users | BE, INT |
| DB-02 / 9 | 13 RLS, privilege dan role nyata | anon/authenticated ditolak; app sesuai grant | BE |
| DB-03 / 10 | SQL 07, SQL 08, Policy tests | Hasil aktual tercatat; tidak menyamakan simulasi dengan keamanan | BE |
| MOCK-01 / guard | Akses preview pada non-local atau mock=false | Ditolak/route tidak terdaftar, tidak ada data mock | BE |
| MOCK-02 / guard | Frontend tanpa koneksi DB, preview role dan submit | Fixture tampil, simulasi session berlabel, tidak query DB | UI, BE |
| MOCK-03 / contract | Bandingkan route names/method/params dan view-data shape mock/real | Sama kecuali route khusus preview | BE |

Validasi CSRF melalui pengujian HTTP/browser yang benar-benar mengaktifkan middleware; Laravel HTTP test umumnya menonaktifkan CSRF untuk kenyamanan. Jangan klaim CSRF teruji hanya karena Feature Test POST berhasil. Uji UI setiap modul dengan normal, empty, invalid, forbidden/expired session, field nullable, ponsel. Role menu tersembunyi saja bukan bukti keamanan.

## 4. Skenario demo end-to-end awal

1. Login Admin, lihat data siswa/pembina dan ekskul.
2. Login Siswa yang belum memiliki dua keanggotaan; ajukan ekskul yang tidak bentrok. Pastikan status menunggu.
3. Login Admin, setujui, kembali sebagai Siswa lihat status disetujui dan jadwal.
4. Pada hari jadwal (atau clock test terkontrol pada DB testing), Siswa check-in. Pembina terkait verifikasi; Admin tidak bisa memverifikasi.
5. Login Orang Tua dan pilih anak; tampilkan riwayat yang benar; akses anak lain ditolak.

Untuk demo lanjutan: Admin buat tagihan, catat pembayaran sebagian dan verifikasi; S/O melihat sisa. Gunakan fixture sintetis khusus demo; tidak mengubah data nyata. Jangan memalsukan tanggal sistem production untuk demo.

## 5. Format bukti pengujian

Simpan ringkasan di GitHub PR/Issue (atau log Markdown repo), screenshot/log yang telah disensor bila perlu. Tidak perlu menyimpan data mentah DB.

```markdown
### REG-06 — Approval bersamaan
- PRD: §6 butir 4
- Mode: real / PostgreSQL testing
- Commit: <SHA>
- Penguji dan tanggal: ...
- Prasyarat / fixture: satu siswa, satu approved, dua pending
- Langkah: ...
- Expected: hanya satu approval berhasil
- Actual: ...
- Status: NOT RUN | PASS | FAIL | BLOCKED
- Bukti: ...
```

Status pekerjaan: UI ready (mock) ≠ BE tested ≠ integrated ≠ done. Hasil terdokumentasi hanya bila benar-benar dijalankan. Uji ulang setelah merge ke develop, dan smoke test setelah deployment staging dengan mock off.

Rujukan: [Laravel 12 Testing](https://laravel.com/docs/12.x/testing), [HTTP Tests](https://laravel.com/docs/12.x/http-tests), [Database Testing](https://laravel.com/docs/12.x/database-testing).
