# Product Requirements Document — Sistem Informasi Ekstrakurikuler

## 1. Gambaran Umum dan Tujuan

**Deskripsi singkat**  
Aplikasi web ini memusatkan pendaftaran, jadwal, absensi, pengumuman, tagihan, dan prestasi ekstrakurikuler. Sekolah dapat mengelola kegiatan dalam satu sistem, sementara siswa dan orang tua dapat memantau informasi yang berkaitan dengan mereka.

| Target pengguna | Kebutuhan utama |
| --- | --- |
| Admin | Mengelola akun dan profil, menghubungkan orang tua dengan siswa, menyetujui pendaftaran, serta mengelola tagihan dan pembayaran. |
| Pembina | Mengelola jadwal, pengumuman, absensi, lomba, dan prestasi ekskul binaan. |
| Siswa | Mendaftar ekskul, melihat status pendaftaran, melakukan check-in, serta melihat jadwal, pengumuman, kehadiran, prestasi, dan tagihan sendiri. |
| Orang Tua | Memilih anak yang terhubung dengan akunnya, lalu melihat jadwal, pengumuman, kehadiran, prestasi, dan tagihan anak tersebut. |

**Acuan rilis**  
Skrip SQL [`01` sampai `05`](database/supabase/) menjadi sumber acuan untuk tabel, kolom, relasi, dan constraint. PRD ini menetapkan lingkup dan perilaku MVP berdasarkan skema **13 tabel** tersebut. SRS dan SDD sebelumnya menjadi referensi historis. Penyesuaian untuk rilis ini berlaku melalui PRD.

## 2. Lingkup Fitur

### In-Scope — Wajib Dibangun untuk MVP

- Login dan logout untuk empat role, pengelolaan akun dan profil oleh Admin, serta relasi satu orang tua ke satu atau beberapa siswa.
- Daftar ekstrakurikuler, pendaftaran per tahun ajaran, keputusan Admin, dan riwayat keanggotaan dari pendaftaran yang disetujui.
- Jadwal mingguan berisi hari, jam, dan lokasi. Pengumuman umum atau khusus ekskul ditampilkan setelah disimpan.
- Check-in siswa, verifikasi Pembina, pencatatan absensi manual, dan rekap kehadiran.
- Pembuatan tagihan, pencatatan dan verifikasi pembayaran oleh Admin, serta tampilan sisa tagihan dan riwayat pembayaran.
- Daftar lomba, pencatatan prestasi, dan path sertifikat jika tersedia.
- Rekap anggota, kehadiran, prestasi, serta tagihan dan pembayaran dari tabel yang tersedia.

### Out-of-Scope — Ditunda dari MVP

- Periode buka dan tutup pendaftaran, kuota ekskul, dan tabel `periode_pendaftaran`.
- Kalender untuk sesi di luar jadwal mingguan, reservasi ruang, dan status absensi `terlambat`.
- Penjadwalan publikasi, lampiran pengumuman, draft, riwayat baca per pengguna, dan pengarsipan pengumuman.
- Pembayaran mandiri, waktu verifikasi pembayaran terpisah, buku kas, saldo kas, dan tabel `transaksi_kas`.
- Riwayat peserta lomba tanpa prestasi dan tabel `peserta_lomba`.
- Pendaftaran akun mandiri, Remember Me, verifikasi email, dan reset kata sandi lewat email.
- Perluasan skema domain, termasuk perubahan tipe waktu ke `TIMESTAMPTZ` serta penambahan constraint dan indeks baru.

### Penyelarasan SRS dan SDD untuk MVP

| Bagian yang diselaraskan | Ketentuan rilis |
| --- | --- |
| Deployment dan ERD | Arsitektur memakai Laravel 12 dan Supabase PostgreSQL. ERD mengikuti 13 tabel pada skrip SQL. |
| Class Diagram, UI Login, dan UI Pendaftaran | Gunakan email untuk login dan label **NISN** pada formulir siswa. Admin mengelola akun, termasuk pembuatan akun Orang Tua dan penautan anak. Tautan *Buat Akun* dan *Lupa Kata Sandi* ditunda bersama fitur terkait. |
| Use Case, State Diagram, dan Dasbor Pembina | Admin menyetujui atau menolak pendaftaran. Alurnya dari `menunggu` menjadi `disetujui` atau `ditolak`. Pembina melihat anggota ekskul binaan yang sudah disetujui. |
| Sequence Diagram dan UI Absensi | Dukung check-in yang diverifikasi Pembina serta input manual oleh Pembina. Status akhir memakai `hadir`, `izin`, `sakit`, dan `alfa`. |
| UI Detail Aktivitas, Jadwal, Pengumuman, dan Dasbor Orang Tua | Tampilkan jadwal mingguan, pengumuman yang sudah disimpan, serta informasi tagihan dan pembayaran. Kontrol UI untuk kuota, sesi khusus, lampiran, dan tombol *Bayar* dikeluarkan dari MVP. |
| Keuangan dan Prestasi | Rekap keuangan berasal dari tagihan dan pembayaran. Riwayat prestasi berasal dari data lomba dan prestasi yang tercatat. |

## 3. Tech Stack dan Batasan Teknis

| Bagian | Teknologi dan aturan |
| --- | --- |
| Frontend | Blade untuk template, Bootstrap untuk antarmuka, dan Vite untuk build aset. Semua akses data lewat backend Laravel. |
| Backend dan autentikasi | Laravel 12 dengan Laravel Authentication, middleware, dan Policy. Satu-satunya sumber akun aplikasi adalah `public.users`. Model `User` memakai primary key `id_user` dan atribut `nama`. |
| Database | Supabase PostgreSQL melalui driver `pgsql` dan koneksi TLS. SQLite dikecualikan sebagai database utama MVP. |
| Validasi | Validasi input di sisi server dengan Laravel. Terapkan normalisasi email saat menyimpan dan mencari akun, pemeriksaan NISN tepat 10 digit, format nomor HP, nilai jenis kelamin, serta kecocokan role dengan profil. |
| Otorisasi | Laravel menangani izin berdasarkan role akun dan relasi data. Role database `laravel_app` dipakai bersama oleh backend. RLS mengendalikan akses role database ke tabel, sementara Policy Laravel memeriksa akses setiap pengguna. |

**Batasan implementasi**

- Pertahankan skema domain `01–05` dan nama tabel, kolom, serta primary key yang tercantum pada SQL. Sesuaikan pengaturan timestamps Eloquent dengan kolom yang tersedia. Gunakan satu alur migration agar setup Laravel tidak membuat ulang `public.users`. Tabel infrastruktur dipisahkan dari 13 tabel domain dan disiapkan sesuai driver yang dipakai.
- Pertahankan RLS pada seluruh tabel domain. Gunakan role `laravel_app` dengan hak tabel dan sequence sesuai kebutuhan, tanpa kepemilikan tabel atau `BYPASSRLS`. Gunakan akun terpisah untuk migration. Cabut akses langsung `anon` dan `authenticated` ke tabel aplikasi.
- Gunakan kata sandi yang di-hash oleh Laravel. Simpan kredensial database di environment backend, di luar Git dan aset frontend. Jalankan data dummy hanya di development atau testing. Buat akun uji login melalui Laravel Seeder.
- Gunakan `TIMESTAMP`, `DATE`, dan `TIME` sebagaimana didefinisikan SQL. Gunakan zona waktu operasional yang konsisten saat Laravel membaca dan menulis waktu.

## 4. Core User Flows

1. **Login dan akses.** Pengguna membuka halaman masuk dan mengisi email serta kata sandi. Laravel memeriksa hash dan status aktif, membuka sesi, lalu mengarahkan pengguna ke dasbor sesuai role tersimpan. Orang Tua memilih anak yang terhubung dengan akunnya.
2. **Pendaftaran ekskul.** Siswa masuk, memilih ekskul, dan mengajukan pendaftaran untuk tahun ajaran aktif. Laravel menolak pengajuan ganda, jadwal yang bentrok dengan keanggotaan aktif, dan pengajuan dari siswa yang sudah memiliki dua keanggotaan disetujui pada tahun ajaran tersebut. Pengajuan yang valid disimpan sebagai `menunggu`. Saat Admin menyetujui, Laravel mengunci data siswa dalam transaksi lalu memeriksa kembali batas dan bentrok jadwal. Siswa melihat hasil keputusan di daftar pendaftaran.
3. **Jadwal dan pengumuman.** Admin atau Pembina memilih ekskul yang boleh dikelola. Pengelola menyimpan jadwal mingguan dengan jam selesai setelah jam mulai, atau menyimpan pengumuman. Siswa dan Orang Tua melihat jadwal dan pengumuman yang sesuai dengan aksesnya.
4. **Absensi.** Siswa memilih jadwal ekskul yang keanggotaannya sudah disetujui dan melakukan check-in. Laravel mencocokkan ekskul dan hari kegiatan, lalu menyimpan `menunggu_verifikasi`. Pembina binaan menetapkan status akhir, atau mencatat absensi langsung ketika siswa belum check-in. Sistem menyimpan identitas dan waktu verifikasi. Input manual dapat menyisakan `waktu_checkin` kosong.
5. **Tagihan dan pembayaran.** Admin membuat satu tagihan per pendaftaran, jenis, dan periode. Admin mencatat pembayaran lalu memverifikasi atau menolaknya. Saat verifikasi, Laravel mengunci tagihan dalam transaksi, memeriksa status pembayaran dan total yang sudah terverifikasi, menolak kelebihan bayar, lalu memperbarui pembayaran serta status tagihan. Siswa dan Orang Tua melihat sisa tagihan. Pembayaran yang menunggu atau ditolak tidak mengurangi sisa tersebut.
6. **Lomba dan prestasi.** Admin atau Pembina binaan mencatat lomba dan mengaitkan prestasi dengan siswa dan lomba. Siswa dan Orang Tua melihat prestasi yang relevan. Rekap untuk pengelola mengikuti lingkup aksesnya.

## 5. Data Model dan Database Schema

Semua tabel berada di schema `public`. Primary key memakai `BIGINT GENERATED BY DEFAULT AS IDENTITY`. Foreign key pada tabel berikut juga bertipe `BIGINT`. Detail panjang kolom, nilai bawaan, dan nullability merujuk ke file SQL yang ditautkan.

| Tabel dan primary key | Foreign key | Kolom lain dan constraint utama |
| --- | --- | --- |
| [`users`](database/supabase/01_akun_dan_identitas.sql) · `id_user` | — | `nama`, `email` unik, `password`, `role`, `status_akun`, `created_at`, `updated_at`. Role adalah `admin`, `pembina`, `siswa`, atau `orang_tua`. Status akun `aktif` atau `nonaktif`. |
| [`orang_tua`](database/supabase/01_akun_dan_identitas.sql) · `id_orangtua` | `id_user` → `users`, unik | `nama_orangtua`, `nomor_hp`, `alamat`. |
| [`pembina`](database/supabase/01_akun_dan_identitas.sql) · `id_pembina` | `id_user` → `users`, unik | `nama_pembina`, `nomor_hp`, `email`. |
| [`siswa`](database/supabase/01_akun_dan_identitas.sql) · `id_siswa` | `id_user` → `users`, unik. `id_orangtua` → `orang_tua`. | `nisn VARCHAR(10)` unik, `nama`, `kelas`, `jenis_kelamin`, `alamat`, `nomor_hp`. |
| [`ekstrakurikuler`](database/supabase/02_kegiatan_dan_pendaftaran.sql) · `id_ekskul` | `id_pembina` → `pembina` | `nama_ekskul`, `deskripsi`, `visi`, `misi`. |
| [`pendaftaran`](database/supabase/02_kegiatan_dan_pendaftaran.sql) · `id_pendaftaran` | `id_siswa` → `siswa`. `id_ekskul` → `ekstrakurikuler`. | `tanggal_daftar DATE`, `tahun_ajaran`, `status`. Kombinasi siswa, ekskul, dan tahun ajaran unik. |
| [`jadwal`](database/supabase/02_kegiatan_dan_pendaftaran.sql) · `id_jadwal` | `id_ekskul` → `ekstrakurikuler` | `hari`, `jam_mulai TIME`, `jam_selesai TIME`, `lokasi`. Hari dibatasi Senin sampai Minggu. Jam selesai wajib setelah jam mulai. |
| [`pengumuman`](database/supabase/03_pengumuman_dan_absensi.sql) · `id_pengumuman` | `id_ekskul` → `ekstrakurikuler`, bisa kosong untuk pengumuman umum. `id_user` → `users`. | `judul`, `isi`, `tanggal_dibuat TIMESTAMP`. |
| [`absensi`](database/supabase/03_pengumuman_dan_absensi.sql) · `id_absensi` | `id_pendaftaran` → `pendaftaran`. `id_jadwal` → `jadwal`. `id_user_verifikator` → `users`, bisa kosong. | `tanggal DATE`, `waktu_checkin TIMESTAMP`, `status_kehadiran`, `keterangan`, `waktu_verifikasi TIMESTAMP`. Kombinasi pendaftaran, jadwal, dan tanggal unik. |
| [`tagihan`](database/supabase/04_tagihan_dan_pembayaran.sql) · `id_tagihan` | `id_pendaftaran` → `pendaftaran` | `jenis_tagihan`, `nominal NUMERIC(12,2)`, `periode`, `tanggal_tagihan DATE`, `jatuh_tempo DATE`, `status_tagihan`. Nominal positif. Jatuh tempo pada atau setelah tanggal tagihan. |
| [`pembayaran`](database/supabase/04_tagihan_dan_pembayaran.sql) · `id_pembayaran` | `id_tagihan` → `tagihan`. `id_verifikator` → `users`, wajib untuk status akhir. | `tanggal_bayar TIMESTAMP`, `jumlah_bayar NUMERIC(12,2)`, `metode_pembayaran`, `status_verifikasi`, `keterangan`. Jumlah bayar positif. Status `menunggu`, `terverifikasi`, atau `ditolak`. |
| [`lomba`](database/supabase/05_lomba_dan_prestasi.sql) · `id_lomba` | `id_ekskul` → `ekstrakurikuler`, bisa kosong | `nama_lomba`, `tanggal DATE`, `tingkat`, `lokasi`, `deskripsi`. |
| [`prestasi`](database/supabase/05_lomba_dan_prestasi.sql) · `id_prestasi` | `id_siswa` → `siswa`. `id_lomba` → `lomba`. | `juara`, `sertifikat TEXT` untuk path, `keterangan`. Kombinasi siswa, lomba, dan juara unik. |

Status tagihan dihitung melalui Laravel dari total pembayaran terverifikasi. Total nol berarti `belum_lunas`, total di bawah nominal berarti `sebagian`, dan total sama dengan nominal berarti `lunas`. Keunikan tagihan per jenis dan periode, format NISN, pemeriksaan email tanpa membedakan kapitalisasi, serta kesesuaian ekskul dan status pendaftaran saat absensi juga diperiksa di Laravel.

## 6. Acceptance Criteria

- [ ] Pengguna tanpa sesi diarahkan ke halaman masuk saat membuka dasbor. Empat role dapat masuk ke dasbor yang sesuai. Akun nonaktif ditolak.
- [ ] Laravel menolak NISN yang bukan 10 digit, nomor HP atau jenis kelamin di luar format yang diterima, profil dengan role yang tidak cocok, dan email duplikat yang berbeda kapitalisasi.
- [ ] Siswa hanya dapat melihat data sendiri, Orang Tua hanya dapat melihat data anak yang terhubung, dan Pembina hanya dapat mengelola ekskul binaannya. Laravel Feature Test mencakup percobaan akses lintas pengguna atau ekskul.
- [ ] Pendaftaran baru tersimpan sebagai `menunggu`. Hanya Admin dapat menyetujui atau menolak. Pendaftaran ganda per tahun ajaran, bentrok jadwal, dan persetujuan yang melampaui dua keanggotaan ditolak, termasuk saat persetujuan bersamaan.
- [ ] Jadwal mingguan dengan jam yang valid dan pengumuman yang sudah disimpan tampil kepada pengguna yang berhak.
- [ ] Check-in dan absensi manual menghasilkan paling banyak satu catatan per pendaftaran, jadwal, dan tanggal. Laravel menolak absensi untuk pendaftaran yang belum disetujui atau jadwal dari ekskul lain. Catatan berstatus akhir memiliki identitas Pembina dan waktu verifikasi.
- [ ] Laravel menolak tagihan ganda dan nominal yang tidak positif. Verifikasi pembayaran memperbarui status tagihan secara atomik, menolak kelebihan bayar, dan aman saat diulang. Pembayaran ditolak tidak mengubah sisa tagihan.
- [ ] Prestasi dapat dicatat dengan relasi siswa dan lomba yang valid. Sertifikat yang tersedia disimpan sebagai path. Rekap modul menggunakan data skema saat ini dan mengikuti hak akses.
- [ ] Laravel terhubung ke PostgreSQL pengujian dengan `pgsql`, TLS, dan akun `laravel_app`. Setup tidak menduplikasi `public.users`. RLS aktif pada 13 tabel. Uji akses membuktikan `anon` dan `authenticated` ditolak, dan `laravel_app` memiliki hak tabel serta sequence yang diperlukan.
- [ ] Hasil aktual pengujian integritas SQL dan Laravel Feature Test dicatat. Skrip `07_pengujian_integritas.sql` dijalankan di database testing. Simulasi filter dalam `08_pengujian_hak_akses.sql` dilengkapi dengan verifikasi role PostgreSQL dan pengujian Policy Laravel.

Rujukan setup dan pengujian ada di [README database](database/supabase/README.md).
