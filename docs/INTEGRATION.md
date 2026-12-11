# INTEGRATION — Kontrak Frontend–Backend EkskulKu

**Status:** usulan kontrak v1.0 untuk disepakati tim, 3 Desember 2026. Belum merupakan route yang sudah berjalan.

Acuan kebutuhan: PRD final MVP (versi 1 Desember yang mempertahankan 13 tabel), bukan PRD awal yang memperluas skema. Acuan fisik: `database/supabase/01_*.sql` sampai `05_*.sql`. Jika kontrak ini berbeda dengan PRD/SQL, hentikan perubahan terkait dan sepakati koreksi; jangan mengarang kolom. Laravel 12.72.0 teramati pada branch `Back-end`; route fitur belum terlihat pada branch tersebut. Tidak ada REST API terpisah: HTTP form → Controller → Blade.

## 1. Konvensi bersama

- Semua route aplikasi berada pada middleware `web`; route bisnis real memakai `auth`, pengecekan akun aktif, dan Policy sesuai aksi/objek. `GET` hanya membaca. Gunakan `POST` untuk membuat/aksi, `PATCH` untuk edit. Tidak ada penghapusan data historis pada MVP ini.
- Frontend memakai `route('nama', ['parameter' => $id])`, bukan URL hardcode. Nama parameter URL pada tabel di bawah merupakan kontrak, bukan nama kolom tambahan. Gunakan `@csrf` untuk semua form non-GET dan `@method('PATCH')` untuk PATCH. Jangan membuat route sendiri di masing-masing halaman.
- Semua view menerima `$viewer` (array `id_user,nama,role` atau null untuk login), `$mode` (`mock` atau `real`), `$tahunAjaran` (string seperti `2026/2027`), `$anak` (array pilihan anak untuk Orang Tua; kosong untuk yang lain), `$anakAktif` (array siswa ringkas atau null). Tidak ada password, secret, model mentah, atau query dalam Blade. Real controller dan mock controller memakai bentuk array yang sama; jika model Eloquent dipakai, petakan ke array sebelum dikirim ke view.
- List: `$rows` array numerik; detail: `$item` array; form create/edit: `$item` array default atau data edit, `$options` map daftar pilihan (key sesuai nama FK; setiap opsi `['value'=>'1','label'=>'Pramuka']`). List dengan form aksi inline juga menerima `$options` (boleh kosong). Array kosong adalah keadaan valid. Tidak memakai paginator sebagai kontrak awal; jika dibutuhkan, sepakati versi baru sebelum mengubah tipe data.
- Semua id dikirim ke view sebagai string digit positif (aman untuk BIGINT); tanggal `YYYY-MM-DD`, waktu `HH:MM:SS`, timestamp `YYYY-MM-DD HH:MM:SS` atau null. Zona operasional usulan Asia/Jakarta; koneksi dan penulisan waktu harus konsisten. Nominal string desimal dua digit (mis. `50000.00`); format rupiah hanya untuk tampilan. `null` bukan string kosong. Status disimpan persis seperti SQL, label manusia terpisah.
- POST/PATCH berhasil: redirect ke route GET terkait (PRG), session flash `success`. Validasi gagal: kembali ke form/halaman asal dengan `$errors` dan `old()`; jangan flash password. Konflik bisnis tampil sebagai error field atau `business`. Akses tanpa login → `/login`; tidak berwenang → 403 (atau 404 jika penyembunyian objek diputuskan seragam); data tidak ditemukan → 404; CSRF gagal → 419; backend gagal → pesan umum dan log internal tanpa rahasia. Tidak ada halaman sukses palsu pada real mode. Mock flash harus berlabel simulasi.
- Form tidak pernah mengirim role sebagai bukti otorisasi. ID pelaku, status awal, waktu verifikasi, tahun ajaran aktif, status tagihan dan identitas siswa yang login dihitung server. Hidden field bukan mekanisme keamanan.

## 2. Route dan view yang disepakati sebelum coding

A=Admin, P=Pembina, S=Siswa, O=Orang Tua. P selalu ekskul binaan; S data sendiri; O anak terhubung yang dipilih. Semua operasi baca/ubah harus diperiksa ulang di server. Nama route dalam kolom kedua unik. `—` berarti aksi redirect tanpa view baru. Rincian form di §3. Master CRUD admin untuk ekskul adalah usulan implementasi katalog; tidak ada DELETE. List akun bisa sekaligus mengelola profil.

| Method / URI | Nama route | Akses | Blade (tanpa `.blade.php`) / data |
|---|---|---|---|
| GET /login | login | Guest | auth.login; common |
| POST /login | login.store | Guest | — → dashboard |
| POST /logout | logout | A/P/S/O | — → login |
| GET /dashboard | dashboard | A/P/S/O | dashboard.{admin,pembina,siswa,orang_tua}; `$summary` |
| POST /orang-tua/anak | orang-tua.anak.select | O | — → dashboard |
| GET /akun | akun.index | A | akun.index; rows |
| GET /akun/create | akun.create | A | akun.form; item/options |
| POST /akun | akun.store | A | — → akun.index |
| GET /akun/{user}/edit | akun.edit | A | akun.form; item/options |
| PATCH /akun/{user} | akun.update | A | — → akun.index |
| GET /ekstrakurikuler | ekstrakurikuler.index | A/P/S/O | ekstrakurikuler.index; rows |
| GET /ekstrakurikuler/create | ekstrakurikuler.create | A | ekstrakurikuler.form; item/options |
| POST /ekstrakurikuler | ekstrakurikuler.store | A | — → ekstrakurikuler.index |
| GET /ekstrakurikuler/{ekskul}/edit | ekstrakurikuler.edit | A | ekstrakurikuler.form; item/options |
| PATCH /ekstrakurikuler/{ekskul} | ekstrakurikuler.update | A | — → ekstrakurikuler.index |
| GET /pendaftaran | pendaftaran.index | A/S | pendaftaran.index; rows/options |
| POST /pendaftaran | pendaftaran.store | S | — → pendaftaran.index |
| PATCH /pendaftaran/{pendaftaran}/keputusan | pendaftaran.keputusan | A | — → pendaftaran.index |
| GET /anggota | anggota.index | A/P/S/O | anggota.index; rows; S/O keanggotaan sendiri/anak |
| GET /jadwal | jadwal.index | A/P/S/O | jadwal.index; rows |
| GET /jadwal/create | jadwal.create | A/P | jadwal.form; item/options |
| POST /jadwal | jadwal.store | A/P | — → jadwal.index |
| GET /jadwal/{jadwal}/edit | jadwal.edit | A/P | jadwal.form; item/options |
| PATCH /jadwal/{jadwal} | jadwal.update | A/P | — → jadwal.index |
| GET /pengumuman | pengumuman.index | A/P/S/O | pengumuman.index; rows |
| GET /pengumuman/create | pengumuman.create | A/P | pengumuman.form; item/options |
| POST /pengumuman | pengumuman.store | A/P | — → pengumuman.index |
| GET /pengumuman/{pengumuman}/edit | pengumuman.edit | A/P | pengumuman.form; item/options |
| PATCH /pengumuman/{pengumuman} | pengumuman.update | A/P | — → pengumuman.index |
| GET /absensi | absensi.index | A/P/S/O | absensi.index; rows/options; `$rekap` |
| POST /absensi/check-in | absensi.checkin | S | — → absensi.index |
| POST /absensi/manual | absensi.manual | P | — → absensi.index |
| PATCH /absensi/{absensi}/verifikasi | absensi.verifikasi | P | — → absensi.index |
| GET /tagihan | tagihan.index | A/S/O | tagihan.index; rows/options |
| GET /tagihan/create | tagihan.create | A | tagihan.form; item/options |
| POST /tagihan | tagihan.store | A | — → tagihan.index |
| GET /tagihan/{tagihan}/edit | tagihan.edit | A | tagihan.form; item/options |
| PATCH /tagihan/{tagihan} | tagihan.update | A | — → tagihan.index |
| GET /tagihan/{tagihan}/pembayaran | pembayaran.index | A/S/O | pembayaran.index; rows/options; `$tagihan` |
| POST /tagihan/{tagihan}/pembayaran | pembayaran.store | A | — → pembayaran.index (tagihan terkait) |
| PATCH /pembayaran/{pembayaran}/verifikasi | pembayaran.verifikasi | A | — → pembayaran.index (tagihan terkait) |
| GET /lomba | lomba.index | A/P/S/O | lomba.index; rows |
| GET /lomba/create | lomba.create | A/P | lomba.form; item/options |
| POST /lomba | lomba.store | A/P | — → lomba.index |
| GET /lomba/{lomba}/edit | lomba.edit | A/P | lomba.form; item/options |
| PATCH /lomba/{lomba} | lomba.update | A/P | — → lomba.index |
| GET /prestasi | prestasi.index | A/P/S/O | prestasi.index; rows |
| GET /prestasi/create | prestasi.create | A/P | prestasi.form; item/options |
| POST /prestasi | prestasi.store | A/P | — → prestasi.index |
| GET /prestasi/{prestasi}/edit | prestasi.edit | A/P | prestasi.form; item/options |
| PATCH /prestasi/{prestasi} | prestasi.update | A/P | — → prestasi.index |
| GET /prestasi/{prestasi}/sertifikat | prestasi.sertifikat | A/P/S/O | File privat jika ada dan berhak |
| GET /rekap | rekap.index | A/P | rekap.index; rows; `$jenis`, `$options` |

Root `/` redirect ke login atau dashboard sesuai sesi. Dashboard `$summary` berisi `anggota`, `pendaftaran_menunggu`, `jadwal`, `absensi`, `prestasi`, `tagihan_belum_lunas` (integer atau null bila tidak berlaku untuk role). Hitung hanya data berwenang; jangan tampilkan informasi keuangan ke Pembina tanpa persetujuan. Dashboard boleh menggunakan kartu/link yang tersedia sesuai role, bukan grafik kompleks. Untuk rekap A: anggota, kehadiran, prestasi, tagihan, pembayaran. P: anggota, kehadiran, prestasi ekskul binaan; rekap keuangan P belum tegas di PRD, usulan konservatif tidak diberi akses sampai tim menyetujui. `?jenis=anggota|kehadiran|prestasi|tagihan|pembayaran` menentukan bentuk rows sesuai §4; pilihan jenis dibatasi server. Tidak wajib PDF.

## 3. Kontrak field formulir

Field berawalan `id_` merujuk ke SQL. Field `profil[...]`, `keputusan`, `sertifikat_file` adalah input HTTP, bukan kolom baru. Semua nilai divalidasi server; panjang/nullability mengikuti SQL. Jika edit, ID objek di URL; tidak perlu mengulang ID pada body.

| Aksi | `name` input yang diterima | Aturan/field server |
|---|---|---|
| login.store | email, password | email dinormalisasi; akun aktif; tanpa Remember Me |
| orang-tua.anak.select | id_siswa | harus anak akun sendiri; simpan pilihan di session real, validasi ulang setiap request |
| akun.store/update | nama, email, password, password_confirmation, role, status_akun, profil[...] | password wajib create, opsional edit; role immutable setelah akun dibuat (usulan aman); akun dan profil atomik; no self registration |
| ekstrakurikuler.store/update | id_pembina, nama_ekskul, deskripsi, visi, misi | Pembina valid; nama max 100 |
| pendaftaran.store | id_ekskul | id_siswa dari sesi, tahun_ajaran dari config, tanggal server, status menunggu |
| pendaftaran.keputusan | keputusan | hanya disetujui/ditolak; Admin; hanya dari menunggu; lock siswa lalu cek ulang |
| jadwal.store/update | id_ekskul, hari, jam_mulai, jam_selesai, lokasi | hari Senin–Minggu; jam selesai > mulai; scope; lihat aturan bentrok BACKEND |
| pengumuman.store/update | id_ekskul, judul, isi | id_ekskul null hanya Admin untuk umum; id_user dari pembuat; tanggal_dibuat server |
| absensi.checkin | id_jadwal | tanggal server, cari pendaftaran disetujui pada tahun aktif dan ekskul yang sama; hari harus cocok; waktu_checkin server; status menunggu_verifikasi |
| absensi.manual | id_pendaftaran, id_jadwal, tanggal, status_kehadiran, keterangan | P; tanggal sesuai hari jadwal; status akhir; verifikator & waktu server; waktu_checkin null bila tidak pernah check-in |
| absensi.verifikasi | status_kehadiran, keterangan | P; status akhir hadir/izin/sakit/alfa; id_user_verifikator/waktu_verifikasi server |
| tagihan.store/update | id_pendaftaran, jenis_tagihan, nominal, periode, tanggal_tagihan, jatuh_tempo | status dihitung server; unik pendaftaran+jenis+periode; edit tidak memindahkan tagihan yang sudah ada pembayarannya; nominal >= total terverifikasi |
| pembayaran.store | jumlah_bayar, tanggal_bayar, metode_pembayaran, keterangan | id_tagihan URL; awal menunggu; verifikator null; nilai positif |
| pembayaran.verifikasi | keputusan | terverifikasi/ditolak; Admin; lock tagihan, cek saldo; id_verifikator server; idempotent |
| lomba.store/update | id_ekskul, nama_lomba, tanggal, tingkat, lokasi, deskripsi | id_ekskul null hanya Admin; P ekskul binaan |
| prestasi.store/update | id_siswa, id_lomba, juara, sertifikat_file, keterangan | sertifikat_file opsional multipart; path sertifikat dibuat server; pasangan siswa+lomba+juara unik; P scope lomba dan siswa |

`profil[...]` sesuai role (input nested, bukan tabel baru):

| Role | Field profil |
|---|---|
| admin | tidak ada |
| siswa | profil[nisn], profil[kelas], profil[jenis_kelamin], profil[id_orangtua], profil[alamat], profil[nomor_hp] |
| pembina | profil[nomor_hp] |
| orang_tua | profil[nomor_hp], profil[alamat] |

Nama dan email profil yang terduplikasi di SQL diisi server dari akun (`siswa.nama`, `pembina.nama_pembina`, `pembina.email`, `orang_tua.nama_orangtua`). NISN tepat 10 digit string; jangan ubah ke integer. Siswa wajib memiliki orang tua yang sudah dibuat. Format HP dan pilihan jenis kelamin usulan: digit 8–15 (opsional awalan +, total <=15 karakter), `Laki-laki`/`Perempuan`. Tim sepakati sebelum coding. Jenis tagihan, metode bayar, tingkat lomba, periode belum memiliki enum SQL; gunakan whitelist konfigurasi yang disepakati tim, misalnya iuran/perlengkapan, tunai/transfer; jangan membuat CHECK baru.

## 4. Data contract (array view)

Semua key berikut harus hadir (nullable jika tidak ada). Key `nama_*`, `total_terverifikasi`, `sisa_tagihan`, dll yang tidak ada pada tabel merupakan hasil JOIN/perhitungan, bukan kolom baru. Backend dan mock menyediakan tipe/struktur yang sama.

| View/modul | Key setiap row / item |
|---|---|
| akun | id_user, nama, email, role, status_akun, profil (array sesuai §3, key tanpa `profil[]`; admin `[]`) |
| ekstrakurikuler | id_ekskul, id_pembina, nama_ekskul, nama_pembina, deskripsi, visi, misi |
| pendaftaran / anggota | id_pendaftaran, id_siswa, nisn, nama_siswa, kelas, id_ekskul, nama_ekskul, tanggal_daftar, tahun_ajaran, status |
| jadwal | id_jadwal, id_ekskul, nama_ekskul, hari, jam_mulai, jam_selesai, lokasi |
| pengumuman | id_pengumuman, id_ekskul, nama_ekskul, id_user, nama_pembuat, judul, isi, tanggal_dibuat |
| absensi | id_absensi, id_pendaftaran, id_jadwal, nama_siswa, nama_ekskul, tanggal, waktu_checkin, status_kehadiran, keterangan, id_user_verifikator, waktu_verifikasi |
| tagihan | id_tagihan, id_pendaftaran, nama_siswa, nama_ekskul, jenis_tagihan, nominal, periode, tanggal_tagihan, jatuh_tempo, status_tagihan, total_terverifikasi, sisa_tagihan |
| pembayaran | id_pembayaran, id_tagihan, id_verifikator, tanggal_bayar, jumlah_bayar, metode_pembayaran, status_verifikasi, keterangan |
| lomba | id_lomba, id_ekskul, nama_ekskul, nama_lomba, tanggal, tingkat, lokasi, deskripsi |
| prestasi | id_prestasi, id_siswa, nama_siswa, id_lomba, nama_lomba, juara, sertifikat (path relatif privat atau null), keterangan |

`$anak`: `[['id_siswa'=>'1','nama'=>'Siswa A','nisn'=>'0000000001','kelas'=>'X']]`; `$anakAktif` satu elemen atau null. Jika tidak ada anak, tampilkan empty state dan jangan fallback ke seluruh siswa. `$tagihan` memakai bentuk row tagihan. `$rekap` pada absensi dan rekap kehadiran berisi daftar per siswa/ekskul: `id_siswa,nama_siswa,id_ekskul,nama_ekskul,hadir,izin,sakit,alfa,total_terverifikasi,persentase_hadir` (angka atau null untuk persentase jika denominator nol). Menunggu verifikasi tidak dihitung; ini persentase dari catatan final yang tersedia, bukan seluruh pertemuan yang semestinya terjadi. Untuk `rekap.index?jenis=kehadiran`, `$rows` memakai bentuk `$rekap`. `jenis=anggota|prestasi|tagihan|pembayaran` memakai rows modul terkait; pembayaran rekap menambahkan `nama_siswa,nama_ekskul`.

`$options` untuk absensi: `id_jadwal` untuk check-in S dan manual P, `id_pendaftaran` hanya P. Untuk pendaftaran: `id_ekskul`; untuk tagihan: `id_pendaftaran`, `jenis_tagihan`; untuk pembayaran: `metode_pembayaran`; untuk akun: `id_orangtua`, `jenis_kelamin`, `role`, `status_akun`; untuk jadwal/pengumuman/lomba: `id_ekskul` (nullable untuk Admin jika berlaku); untuk ekskul: `id_pembina`; prestasi: `id_siswa`, `id_lomba`. Hanya opsi yang berwenang. `$options` nilai list; key tidak berlaku boleh dihilangkan. Form create `$item` memiliki key kolom input dengan nilai kosong/null (status server tidak perlu ditampilkan sebagai field); form edit memakai bentuk row. Form akun memakai `profil` nested.

Contoh yang wajib identik pada mock dan real:

```php
return view('pendaftaran.index', [
    // common view data disediakan presenter bersama
    'rows' => [[
        'id_pendaftaran' => '1', 'id_siswa' => '1',
        'nisn' => '0000000001', 'nama_siswa' => 'Siswa A', 'kelas' => 'X',
        'id_ekskul' => '1', 'nama_ekskul' => 'Pramuka',
        'tanggal_daftar' => '2026-07-20', 'tahun_ajaran' => '2026/2027',
        'status' => 'menunggu',
    ]],
    'options' => ['id_ekskul' => [['value' => '1', 'label' => 'Pramuka']]],
]);
```

## 5. Status dan transisi

| Entitas | Status SQL / aturan |
|---|---|
| users | aktif / nonaktif |
| pendaftaran | menunggu → disetujui atau ditolak; tidak ada pengajuan ulang kombinasi siswa+ekskul+tahun yang sama |
| absensi | menunggu_verifikasi → hadir/izin/sakit/alfa; input manual langsung final; koreksi P yang berwenang |
| pembayaran | menunggu → terverifikasi/ditolak; tidak boleh diverifikasi ulang dengan efek ganda |
| tagihan | belum_lunas / sebagian / lunas, berdasarkan total terverifikasi |

## 6. Kontrak perubahan dan rollout

Umair memelihara route registry bersama Irgi. Frontend tidak menambah route di `web.php` sendiri. Perubahan nama field, view, status, route atau shape harus disepakati kedua tim dan mengubah dokumen, mock, real controller dan test dalam PR yang sama. Jangan mengaktifkan mock otomatis jika DB gagal. Mode mock lokal dan real tidak berjalan bersamaan dalam satu request. Modul real yang belum siap boleh memberikan 503 yang jelas setelah autentikasi/otorisasi, bukan sukses palsu. Setelah modul terintegrasi, tandai status pada GitHub Issue/PR; acceptance baru lulus setelah real test.

Baca `FRONTEND.md` untuk preview, `BACKEND.md` untuk logika dan `TESTING.md` untuk verifikasi. Rujukan: [Laravel 12 Routing](https://laravel.com/docs/12.x/routing), [Views](https://laravel.com/docs/12.x/views), [Validation](https://laravel.com/docs/12.x/validation).
