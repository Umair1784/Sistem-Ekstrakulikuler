
# Database Sistem Informasi Ekstrakurikuler

## 1. Deskripsi

Database Sistem Informasi Ekstrakurikuler dikembangkan
menggunakan PostgreSQL melalui platform Supabase.

Database digunakan untuk mendukung pengelolaan akun,
data siswa, orang tua, pembina, kegiatan ekstrakurikuler,
pendaftaran, jadwal, pengumuman, absensi, tagihan,
pembayaran, lomba, dan prestasi siswa.

Struktur database mengacu pada ERD yang telah disusun
untuk kebutuhan pengembangan sistem.

## 2. Teknologi yang Digunakan

- Database Management System: PostgreSQL
- Database Hosting: Supabase
- Backend Framework: Laravel
- Authentication: Laravel Authentication
- Authorization: Laravel Middleware, Gate, dan Policy
- Database Security: PostgreSQL Privileges dan RLS
- Version Control: Git dan GitHub

Supabase digunakan sebagai penyedia database PostgreSQL,
bukan sebagai penyedia autentikasi pengguna aplikasi.

## 3. Arsitektur Sistem

Alur komunikasi sistem:

    Pengguna
       |
    Frontend
       |
    Laravel Backend
       |
    Supabase PostgreSQL

Frontend tidak melakukan akses langsung ke tabel
database Supabase.

Laravel bertanggung jawab terhadap:

- Autentikasi pengguna.
- Validasi status akun.
- Hashing password.
- Otorisasi berdasarkan role.
- Validasi kepemilikan data.
- Validasi aturan bisnis.
- Pengelolaan transaksi database.
- Penyediaan API untuk frontend.

## 4. Struktur Database

Database terdiri dari 13 tabel utama.

| No | Nama Tabel | Fungsi |
|---|---|---|
| 1 | users | Menyimpan akun dan role pengguna |
| 2 | orang_tua | Menyimpan identitas orang tua |
| 3 | pembina | Menyimpan identitas pembina |
| 4 | siswa | Menyimpan identitas siswa |
| 5 | ekstrakurikuler | Menyimpan informasi ekstrakurikuler |
| 6 | pendaftaran | Menyimpan pendaftaran siswa |
| 7 | jadwal | Menyimpan jadwal kegiatan |
| 8 | pengumuman | Menyimpan pengumuman |
| 9 | absensi | Menyimpan kehadiran siswa |
| 10 | tagihan | Menyimpan kewajiban pembayaran |
| 11 | pembayaran | Menyimpan transaksi pembayaran |
| 12 | lomba | Menyimpan informasi perlombaan |
| 13 | prestasi | Menyimpan prestasi siswa |

Database menggunakan primary key, foreign key,
UNIQUE constraint, CHECK constraint, dan identity
column sesuai kebutuhan masing-masing tabel.

## 5. Struktur File

    database/supabase/
    ├── 01_akun_dan_identitas.sql
    ├── 02_kegiatan_dan_pendaftaran.sql
    ├── 03_pengumuman_dan_absensi.sql
    ├── 04_tagihan_dan_pembayaran.sql
    ├── 05_lomba_dan_prestasi.sql
    ├── 06_data_dummy.sql
    ├── 07_pengujian_integritas.sql
    ├── 08_pengujian_hak_akses.sql
    ├── 09_keamanan_database.sql
    └── README.md

### Keterangan File

| File | Keterangan |
|---|---|
| 01 | Struktur akun dan identitas pengguna |
| 02 | Struktur kegiatan, pendaftaran, dan jadwal |
| 03 | Struktur pengumuman dan absensi |
| 04 | Struktur tagihan dan pembayaran |
| 05 | Struktur lomba dan prestasi |
| 06 | Data dummy untuk development dan testing |
| 07 | Pengujian integritas database |
| 08 | Simulasi filter akses berdasarkan role |
| 09 | Konfigurasi keamanan database |

## 6. Panduan Instalasi Database

Panduan ini digunakan apabila diperlukan pembuatan
database baru untuk development atau testing.

### Tahap 1 - Pembuatan Struktur Database

Jalankan script berikut secara berurutan melalui
Supabase SQL Editor menggunakan akun administrator:

1. 01_akun_dan_identitas.sql
2. 02_kegiatan_dan_pendaftaran.sql
3. 03_pengumuman_dan_absensi.sql
4. 04_tagihan_dan_pembayaran.sql
5. 05_lomba_dan_prestasi.sql

### Tahap 2 - Konfigurasi Keamanan

Jalankan:

    09_keamanan_database.sql

Script ini mengatur role khusus backend Laravel,
hak akses tabel, sequence, dan Row Level Security.

Password role laravel_app harus diatur secara terpisah
oleh administrator database.

### Tahap 3 - Penambahan Data Dummy

Khusus lingkungan development atau testing, jalankan:

    06_data_dummy.sql

Script data dummy ditujukan untuk database yang masih
kosong dan tidak dirancang untuk dijalankan berulang.

### Tahap 4 - Pengujian Database

Jalankan:

    07_pengujian_integritas.sql
    08_pengujian_hak_akses.sql

Periksa hasil pengujian dan pastikan sesuai dengan
target yang telah ditentukan.

### Catatan Instalasi

Database Supabase yang digunakan tim saat ini sudah
memiliki struktur tabel, data dummy, dan konfigurasi
keamanan awal.

Tidak perlu menjalankan ulang seluruh script pada
database tersebut.

Script dalam repository digunakan sebagai dokumentasi,
referensi implementasi, dan persiapan reproduksi
database pada lingkungan baru.

Script hasil konsolidasi perlu diuji pada database
development terpisah sebelum digunakan pada production.

## 7. Data Dummy

Database development memiliki 40 baris data dummy
yang tersebar pada 13 tabel.

| Tabel | Jumlah Data |
|---|---:|
| users | 8 |
| orang_tua | 2 |
| pembina | 2 |
| siswa | 3 |
| ekstrakurikuler | 2 |
| pendaftaran | 4 |
| jadwal | 2 |
| pengumuman | 2 |
| absensi | 4 |
| tagihan | 4 |
| pembayaran | 3 |
| lomba | 2 |
| prestasi | 2 |
| Total | 40 |

Data dummy digunakan untuk:

- Pengujian relasi antar tabel.
- Pengujian constraint.
- Simulasi filter akses pengguna.
- Pengembangan API Laravel.
- Integrasi frontend dan backend.

Data dummy bukan merupakan data pengguna sebenarnya.

Password dummy bukan hash password Laravel yang valid.
Akun dummy tidak boleh digunakan untuk pengujian login
sebelum password diatur menggunakan Laravel Hash::make().

Data dummy tidak boleh digunakan pada production.

## 8. Role dan Hak Akses Pengguna

Sistem memiliki empat role pengguna.

### Admin

- Mengelola akun pengguna.
- Mengelola data siswa, orang tua, dan pembina.
- Mengelola data ekstrakurikuler.
- Memproses persetujuan pendaftaran.
- Mengelola jadwal dan pengumuman.
- Mengelola tagihan dan pembayaran.
- Melakukan verifikasi pembayaran.
- Mengakses laporan sistem.

### Pembina

- Melihat ekstrakurikuler yang dibina.
- Melihat anggota ekstrakurikuler binaan.
- Melihat pendaftaran yang telah disetujui.
- Mengelola kegiatan sesuai kewenangannya.
- Melakukan verifikasi absensi.
- Mengelola data lomba dan prestasi sesuai kewenangan.

### Siswa

- Melihat informasi ekstrakurikuler.
- Melakukan pendaftaran ekstrakurikuler.
- Melihat status pendaftaran sendiri.
- Melihat jadwal dan pengumuman.
- Melakukan check-in absensi.
- Melihat tagihan dan riwayat pembayaran sendiri.
- Melihat data prestasi sendiri.

### Orang Tua

- Melihat informasi anak yang terhubung dengan akunnya.
- Melihat ekstrakurikuler yang diikuti anak.
- Melihat jadwal kegiatan anak.
- Melihat informasi kehadiran anak.
- Melihat tagihan dan pembayaran anak.
- Melihat informasi prestasi anak.

Seluruh pembatasan hak akses pengguna aplikasi
harus diimplementasikan dan diuji pada Laravel.

## 9. Aturan Bisnis Sistem

### Akun dan Identitas

- Setiap akun memiliki email yang unik.
- Setiap siswa memiliki NISN yang unik.
- Satu akun memiliki satu role pengguna.
- Satu orang tua dapat terhubung dengan beberapa siswa.
- Akun orang tua dibuat atau diverifikasi oleh admin.
- Login menggunakan email dan password.
- Password disimpan dalam bentuk hash.
- Akun nonaktif tidak diperbolehkan login.

### Pendaftaran Ekstrakurikuler

- Siswa maksimal mengikuti dua ekstrakurikuler.
- Siswa tidak boleh mendaftar ekstrakurikuler yang
  sama lebih dari satu kali dalam satu tahun ajaran.
- Jadwal ekstrakurikuler siswa tidak boleh bentrok.
- Pendaftaran memerlukan persetujuan admin.
- Pembina melihat anggota yang telah disetujui.

### Absensi

- Absensi terhubung dengan pendaftaran dan jadwal.
- Siswa melakukan check-in kehadiran.
- Pembina melakukan verifikasi kehadiran.
- Duplikasi absensi harus dicegah.

### Tagihan dan Pembayaran

- Tagihan dan pembayaran disimpan pada tabel terpisah.
- Nominal pembayaran harus bernilai positif.
- Admin bertanggung jawab terhadap verifikasi pembayaran.
- Hanya pembayaran terverifikasi yang diperhitungkan
  dalam penentuan status pelunasan tagihan.
- Siswa dan orang tua hanya memiliki akses melihat
  informasi keuangan yang menjadi haknya.

### Lomba dan Prestasi

- Data prestasi terhubung dengan siswa dan lomba.
- Pengelolaan data dilakukan oleh admin atau pembina
  sesuai kewenangannya.
- Orang tua hanya dapat melihat prestasi anak sendiri.

### Laporan

Laporan dihasilkan dari pengolahan data tabel terkait
dan tidak memerlukan tabel laporan tersendiri pada
struktur database saat ini.

Tidak seluruh aturan bisnis di atas diterapkan melalui
constraint database. Sebagian aturan wajib diterapkan
melalui validasi dan transaksi pada Laravel.

## 10. Keamanan Database

Database menggunakan role khusus:

    laravel_app

Role tersebut digunakan oleh backend Laravel untuk
mengakses database PostgreSQL.

### Hak Akses Database

| Hak Akses | Konfigurasi |
|---|---|
| CONNECT database | Diizinkan |
| USAGE schema public | Diizinkan |
| SELECT | Diizinkan |
| INSERT | Diizinkan |
| UPDATE | Diizinkan |
| DELETE | Diizinkan |
| USAGE sequence | Diizinkan |
| SELECT sequence | Diizinkan |
| CREATE pada schema public | Tidak diizinkan |
| TRUNCATE tabel aplikasi | Tidak diizinkan |
| SUPERUSER | Tidak diizinkan |
| CREATEDB | Tidak diizinkan |
| CREATEROLE | Tidak diizinkan |
| BYPASSRLS | Tidak diizinkan |

Hak akses CRUD diberikan pada 13 tabel aplikasi.

Row Level Security diaktifkan pada seluruh tabel
aplikasi. Hak akses langsung role anon dan
authenticated terhadap tabel aplikasi dicabut.

Policy laravel_app_access memberikan akses kepada
backend Laravel menggunakan kondisi USING (true)
dan WITH CHECK (true).

Policy tersebut tidak membatasi data berdasarkan
role pengguna aplikasi.

Pembatasan data Admin, Pembina, Siswa, dan Orang Tua
merupakan tanggung jawab Laravel.

Kredensial laravel_app tidak boleh diberikan kepada
frontend atau pengguna aplikasi.

## 11. Konfigurasi Koneksi Laravel

Gunakan PostgreSQL sebagai database connection
pada file .env Laravel.

Contoh konfigurasi:

    DB_CONNECTION=pgsql
    DB_HOST=<SUPABASE_SESSION_POOLER_HOST>
    DB_PORT=5432
    DB_DATABASE=postgres
    DB_USERNAME=laravel_app.<PROJECT_REF>
    DB_PASSWORD=<DATABASE_PASSWORD>
    DB_SSLMODE=require

Gunakan informasi Session Pooler yang tersedia pada
menu Connect di dashboard Supabase.

Nilai host, project reference, dan password diberikan
kepada tim backend melalui jalur komunikasi internal
yang aman.

Pastikan konfigurasi PostgreSQL Laravel membaca
DB_SSLMODE atau menetapkan sslmode=require pada
config/database.php.

Pastikan ekstensi PHP pdo_pgsql tersedia.

Setelah konfigurasi .env diperbarui, jalankan:

    php artisan config:clear

Koneksi dapat diperiksa melalui Laravel Tinker:

    php artisan tinker

Kemudian jalankan:

    DB::select('SELECT current_user, current_database()');

Untuk memeriksa akses baca:

    DB::table('siswa')->count();

Pengujian tersebut tidak mengubah data database.

Jangan menjalankan migrate:fresh, db:wipe, atau
migration yang mengubah struktur pada database tim
tanpa koordinasi terlebih dahulu.

Role laravel_app bukan akun untuk menjalankan
migration yang membutuhkan hak akses DDL.

## 12. Catatan Integrasi Laravel

Struktur database menggunakan primary key khusus
pada setiap tabel, bukan kolom id bawaan Laravel.

Contoh:

- users menggunakan id_user.
- siswa menggunakan id_siswa.
- pembina menggunakan id_pembina.
- orang_tua menggunakan id_orangtua.

Tim backend perlu menyesuaikan konfigurasi model
Eloquent, meliputi:

- Nama tabel ($table).
- Primary key ($primaryKey).
- Pengaturan timestamps ($timestamps).
- Foreign key pada relationship.
- Fillable dan hidden attributes.
- Cast untuk tipe data yang diperlukan.

Model User perlu disesuaikan dengan Laravel
Authentication dan struktur tabel users.

Kolom password harus disembunyikan dari response API.

Fitur remember me, password reset, session database,
cache database, dan queue database perlu disesuaikan
dengan tabel pendukung yang tersedia.

Jangan menjalankan migration bawaan Laravel secara
langsung tanpa memeriksa kesesuaiannya dengan
struktur database yang telah dibuat.

## 13. Hasil Pengujian Database

### Pengujian Integritas

Pengujian awal pada Supabase menghasilkan:

| Pengujian | Hasil Awal |
|---|---|
| Email duplikat | LULUS |
| NISN duplikat | LULUS |
| Foreign key tidak valid | LULUS |
| Pendaftaran duplikat | LULUS |
| Absensi duplikat | LULUS |
| Pembayaran negatif | LULUS |
| Jadwal tidak valid | LULUS |

Total: 7 pengujian lulus.

### Simulasi Hak Akses

| Pengujian | Target | Hasil Awal |
|---|---:|---|
| Admin melihat seluruh siswa | 3 | LULUS |
| Pembina Pramuka melihat anggota | 2 | LULUS |
| Pembina Basket melihat anggota | 2 | LULUS |
| Siswa A melihat pendaftaran sendiri | 2 | LULUS |
| Orang Tua A melihat anak sendiri | 2 | LULUS |
| Orang Tua B melihat anak sendiri | 1 | LULUS |
| Orang Tua A melihat anak orang lain | 0 | LULUS |
| Pembina Pramuka mengakses pendaftaran Basket | 0 | LULUS |

Total: 8 simulasi lulus.

### Pemeriksaan Keamanan

Pemeriksaan awal dilakukan terhadap:

- Atribut role laravel_app.
- Hak akses database dan schema.
- Hak akses CRUD pada tabel.
- Hak akses sequence.
- Row Level Security Policy.
- Pembatasan privilege database.

### Batasan Pengujian

Hasil pengujian di atas berasal dari script awal
yang telah dijalankan pada Supabase.

Script yang telah dirapikan dan dikonsolidasikan
dalam repository masih perlu diuji ulang.

Simulasi filter SQL tidak membuktikan bahwa
autentikasi dan otorisasi Laravel telah berhasil.

Koneksi langsung menggunakan role laravel_app
dari Laravel masih perlu diuji.

## 14. Status Pengembangan

### Database

- [x] Penyusunan struktur 13 tabel.
- [x] Implementasi primary key dan foreign key.
- [x] Implementasi constraint database.
- [x] Penambahan 40 baris data dummy.
- [x] Pengujian awal integritas database.
- [x] Simulasi awal filter hak akses pengguna.
- [x] Konfigurasi role khusus Laravel.
- [x] Konfigurasi Row Level Security.
- [x] Pemeriksaan awal privilege database.
- [x] Penyusunan script SQL dalam repository.
- [x] Penyusunan dokumentasi database.
- [ ] Pengujian ulang seluruh script repository.

### Integrasi Backend dan Frontend

- [ ] Pengujian koneksi Laravel ke Supabase.
- [ ] Penyesuaian model Eloquent.
- [ ] Implementasi Laravel Authentication.
- [ ] Implementasi middleware dan authorization.
- [ ] Implementasi validasi aturan bisnis.
- [ ] Implementasi dan pengujian API.
- [ ] Pengujian pembatasan akses data pengguna.
- [ ] Integrasi frontend dan backend.
- [ ] Pengujian sistem secara menyeluruh.

Checklist integrasi merupakan pekerjaan yang perlu
dikonfirmasi bersama tim backend dan frontend.

## 15. Pengembangan dan Evaluasi Lanjutan

Beberapa bagian yang masih perlu dibahas bersama tim:

1. Mekanisme periode pembukaan dan penutupan
   pendaftaran ekstrakurikuler.

2. Validasi maksimal dua ekstrakurikuler dan
   pencegahan bentrok jadwal pada Laravel.

3. Kebutuhan pencatatan pengeluaran kas apabila
   termasuk dalam ruang lingkup sistem.

4. Pengujian autentikasi dan otorisasi Laravel.

5. Sinkronisasi ERD, SRS, SDD, dan implementasi
   database setelah kebutuhan disepakati.

Perubahan struktur database harus dikoordinasikan
dengan tim sebelum diterapkan.

## 16. Ketentuan Keamanan Repository

- Jangan menyimpan password database di GitHub.
- Jangan melakukan commit file .env.
- Jangan menyimpan connection string berisi password.
- Jangan menyimpan API key atau service role key.
- Jangan menggunakan akun administrator database
  sebagai koneksi aplikasi sehari-hari.
- Jangan menggunakan data pengguna sebenarnya
  sebagai data dummy.
- Jangan mengubah database bersama tanpa koordinasi.
- Gunakan branch dan Pull Request untuk perubahan
  struktur database.

## 17. Kesimpulan

Struktur utama database Sistem Informasi
Ekstrakurikuler telah diimplementasikan menggunakan
Supabase PostgreSQL.

Database terdiri dari 13 tabel dengan relasi,
constraint, data dummy, konfigurasi keamanan,
serta script pengujian.

Database dapat digunakan sebagai dasar pengembangan
dan integrasi Laravel setelah koneksi backend dan
konfigurasi model berhasil diverifikasi.

Pengujian aplikasi secara menyeluruh tetap diperlukan
sebelum sistem digunakan pada lingkungan production.
