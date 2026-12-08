# FRONTEND — Pedoman Implementasi EkskulKu

**Status:** usulan kerja v1.0, 3 Desember 2026. Penanggung jawab frontend: Muti, Dhela, Fatih. Acuan: PRD final MVP, `INTEGRATION.md`, SQL 01–05. Laravel Blade + Bootstrap + Vite, tanpa frontend SPA atau akses langsung Supabase.

## 1. Target dan pembagian pekerjaan

Frontend dapat dikerjakan dan diuji tanpa menunggu Supabase maupun controller bisnis real. Gunakan preview lokal yang memberikan data sesuai kontrak. Setelah backend siap, Blade yang sama harus berjalan dalam mode real tanpa duplikasi halaman.

| Anggota (usulan) | Modul yang dimiliki | View utama |
|---|---|---|
| Muti | Fondasi UI, login, layout dan komponen bersama, dashboard empat role, akun/profil dan pemilih anak | `layouts/`, `components/`, `auth/`, `dashboard/`, `akun/` |
| Dhela | Katalog ekskul, pendaftaran, anggota, jadwal, absensi | `ekstrakurikuler/`, `pendaftaran/`, `anggota/`, `jadwal/`, `absensi/` |
| Fatih | Pengumuman, tagihan, pembayaran, lomba, prestasi, rekap | `pengumuman/`, `tagihan/`, `pembayaran/`, `lomba/`, `prestasi/`, `rekap/` |

Pembagian berdasarkan modul, bukan empat role, agar tabel, form, dan komponen dapat digunakan ulang. Muti menetapkan layout dasar dan pola styling terlebih dahulu; Dhela dan Fatih dapat mulai membuat isi modul dan mock fixture sambil menunggu layout tersebut. Pembagian ini perlu disepakati kelompok; beban modul boleh dipindahkan dengan koordinasi.

## 2. Struktur target (bukan kondisi repo yang sudah diperiksa)

```text
resources/
  views/
    layouts/app.blade.php
    layouts/guest.blade.php
    components/                 # alert, badge, field-error, empty-state, sidebar
    auth/login.blade.php
    dashboard/{admin,pembina,siswa,orang_tua}.blade.php
    akun/{index,form}.blade.php
    ekstrakurikuler/{index,form}.blade.php
    pendaftaran/index.blade.php
    anggota/index.blade.php
    jadwal/{index,form}.blade.php
    pengumuman/{index,form}.blade.php
    absensi/index.blade.php
    tagihan/{index,form}.blade.php
    pembayaran/index.blade.php
    lomba/{index,form}.blade.php
    prestasi/{index,form}.blade.php
    rekap/index.blade.php
  css/app.css
  js/app.js
  js/modules/                  # JS spesifik modul jika perlu
```

Periksa struktur yang sudah ada sebelum membuat folder. Pakai komponen Bootstrap dan styling seperlunya. Jangan menimpa pekerjaan `frontend-login` tanpa review. Satu entry aset Vite; perubahan `package.json`, lockfile, `vite.config.*`, layout, dan CSS global dikoordinasikan oleh Muti dengan lead. Jika Bootstrap belum terpasang, pemilik fondasi memasangnya sekali setelah memeriksa dependency yang ada; tidak mengganti framework UI. Tidak perlu menambah React/Vue, Supabase JS, atau library chart untuk MVP.

## 3. Menu dan perilaku per role

| Role | Menu utama |
|---|---|
| Admin | Dashboard, Akun/Profil, Ekstrakurikuler, Pendaftaran, Anggota, Jadwal, Pengumuman, Absensi (baca), Tagihan/Pembayaran, Lomba/Prestasi, Rekap |
| Pembina | Dashboard, Ekskul binaan, Anggota, Jadwal, Pengumuman, Absensi (verifikasi/manual), Lomba/Prestasi, Rekap binaan |
| Siswa | Dashboard, Katalog ekskul, Pendaftaran, Keanggotaan, Jadwal, Pengumuman, Absensi (check-in/riwayat), Tagihan/Pembayaran (baca), Lomba/Prestasi |
| Orang Tua | Dashboard, Pemilih anak, Keanggotaan/Ekskul, Jadwal, Pengumuman, Absensi, Tagihan/Pembayaran, Lomba/Prestasi (semua baca) |

Menu tidak menggantikan Policy. Orang Tua tidak memiliki tombol mengubah data anak. Siswa tidak memiliki tombol bayar sendiri. Pembina tidak memiliki tombol persetujuan akhir pendaftaran. Admin tidak memverifikasi absensi. Tidak membuat fitur kuota, semester, sesi absensi, kas, notifikasi, reset email, atau fitur lain di luar PRD final.

## 4. Cara mulai bekerja tanpa backend real

**Prasyarat:** Umair/Irgi menyediakan preview foundation P0 seperti pada `BACKEND.md` §3. Ini belum ada berdasarkan route list yang diperlihatkan. Frontend boleh mengisi fixture dan membuat view lebih dahulu; tidak membuat route duplikat di `web.php`. Jangan menjalankan instruksi preview sebagai klaim bahwa scaffolding sudah tersedia.

Sesudah foundation di-merge ke `develop`:

```powershell
# terminal project, setelah sinkron dengan develop
composer install
npm ci                   # bila package-lock.json tersedia; jika tidak, npm install setelah koordinasi
# hanya jika .env belum tersedia: Copy-Item .env.example .env
# hanya jika APP_KEY kosong: php artisan key:generate
```

Atur `.env` **lokal milik frontend** (jangan commit, jangan salin kredensial bersama):

```dotenv
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
EXKULKU_MOCK=true
DB_CONNECTION=sqlite
DB_DATABASE=:memory:
SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync
```

SQLite in-memory hanya pagar tambahan untuk preview, bukan database utama MVP; tidak membuat tabel domain dan tidak menjalankan migration. Mock tidak boleh menjalankan query Eloquent sama sekali. Jika pengaturan lama `DB_URL` masih ada, hapus/nonaktifkan untuk preview. Gunakan PHP yang kompatibel dengan Laravel 12; cek `composer.lock`.

```powershell
php artisan optimize:clear
php artisan serve --host=127.0.0.1 --port=8000
```

Terminal kedua:

```powershell
npm run dev
```

Buka `http://127.0.0.1:8000/login`. Preview menawarkan akun contoh empat role (hanya dalam mode mock) dengan tombol pemilih role yang menghasilkan sesi preview terpisah; implementasi dan route dijelaskan di BACKEND. Jangan menuliskan kredensial asli pada halaman preview. Real login tetap email/password. Gunakan banner yang terlihat `MODE MOCK — data simulasi`. Mock sukses tidak berarti perubahan tersimpan ke database. Jika mock belum tersedia, koordinasikan foundation; jangan mematikan middleware real untuk mengejar demo.

Preview minimal: halaman login, dashboard empat role, list dan form dengan fixture; aksi POST/PATCH disimulasikan di session lokal dengan CSRF, bukan DB. Jika suatu aksi belum memiliki simulator, tampilkan pesan `Aksi mock belum tersedia`, tidak flash sukses. Simulasi error/empty state dapat dipilih melalui kontrol preview khusus lokal; bukan input production.

## 5. Cara membuat halaman yang mudah terintegrasi

Gunakan data contract `INTEGRATION.md` §4. View tidak memanggil `DB::`, model, service, `Auth::user()` atau relasi Eloquent; gunakan `$viewer`, `$anakAktif`, `$rows`, `$item`, `$options`, `$mode`. Semua data dinamis berasal dari controller/presenter. Jangan hardcode nama role di halaman yang dipakai bersama kecuali untuk menentukan kontrol tampilan. Hindari raw `{!! !!}` untuk input pengguna; gunakan `{{ }}`. Semua kondisi kosong dan nullable harus ditangani.

Contoh `pendaftaran/index.blade.php` (potongan, bukan file aplikasi siap pakai):

```blade
@if ($mode === 'mock')
    <div class="alert alert-warning">MODE MOCK — data simulasi</div>
@endif
@if (session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@error('business')
    <div class="alert alert-danger">{{ $message }}</div>
@enderror
@if ($viewer['role'] === 'siswa')
    <form method="POST" action="{{ route('pendaftaran.store') }}">
        @csrf
        <label for="id_ekskul">Ekstrakurikuler</label>
        <select id="id_ekskul" name="id_ekskul" class="form-select" required>
            <option value="">Pilih ekskul</option>
            @foreach ($options['id_ekskul'] ?? [] as $option)
                <option value="{{ $option['value'] }}" @selected(old('id_ekskul') == $option['value'])>
                    {{ $option['label'] }}
                </option>
            @endforeach
        </select>
        @error('id_ekskul') <div class="text-danger">{{ $message }}</div> @enderror
        <button type="submit" class="btn btn-primary">Ajukan</button>
    </form>
@endif
@forelse ($rows as $row)
    <p>{{ $row['nama_ekskul'] }} — {{ $row['status'] }}</p>
@empty
    <p>Belum ada pendaftaran.</p>
@endforelse
```

Form edit memakai `route('jadwal.update', ['jadwal' => $item['id_jadwal']])`, `method="POST"`, `@csrf`, `@method('PATCH')`. Nilai memakai `old('lokasi', $item['lokasi'])`. Untuk sertifikat gunakan `enctype="multipart/form-data"`, `name="sertifikat_file"`; link unduh lewat `prestasi.sertifikat`, bukan `asset($row['sertifikat'])`.

## 6. Checklist frontend per modul

- [ ] Route dan nama field sesuai kontrak; tidak ada link ke route yang belum didaftarkan (koordinasikan dengan lead).
- [ ] Halaman berjalan dengan mock normal, kosong, validasi gagal, dan field nullable; tombol aksi sesuai role.
- [ ] Tampilan desktop dan ponsel; label input, fokus keyboard, status dan pesan error mudah dipahami.
- [ ] Form memuat CSRF, method spoofing bila PATCH, nilai lama, error field dan error bisnis.
- [ ] Tidak ada akses DB atau kredensial dalam view/JS; tidak ada hardcode data selain fixture.
- [ ] Setelah controller real siap, uji ulang Blade yang sama tanpa fallback mock; screenshot/hasil dicatat.

Sebuah halaman boleh disebut **UI ready (mock)** sebelum backend siap, tetapi bukan **integrated** atau **done**. Lihat `TESTING.md` dan `WORKFLOW.md`.
