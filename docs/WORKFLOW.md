# WORKFLOW — Git, Kolaborasi dan Vibe Coding EkskulKu

**Status:** usulan v1.0, 3 Desember 2026. Lead Programmer: Umair. Frontend: Muti, Dhela, Fatih. Backend: Umair, Irgi. PRD final MVP adalah acuan. Dokumen ini melengkapi FRONTEND, BACKEND, INTEGRATION dan TESTING; tidak menambah scope produk.

## 1. Dua branch permanen

- `main`: versi stabil yang telah diuji, siap rilis/deployment. Jangan push pekerjaan harian langsung.
- `develop`: integrasi harian seluruh anggota. Merge perubahan yang telah direview dan diuji sesuai tahapnya.
- `feature/*`, `fix/*`, `docs/*`: branch sementara dari develop, satu task/owner, PR kembali ke develop, hapus setelah merge terverifikasi. Ini bukan branch permanen tambahan.

Preferensi pengguna adalah dua branch. Branch sementara disarankan untuk menghindari konflik lima programmer dan agen AI. Jika kelompok benar-benar membatasi hanya dua branch termasuk sementara, gunakan satu integrator/push bergiliran, task kecil, sync sebelum edit/push, review diff dengan anggota lain; jangan membuat lima perubahan bersamaan pada file yang sama. Risiko konflik lebih tinggi dan review PR per fitur kurang mudah. Jangan force push.

```text
main  ─────────────────────────────── stable release
                                      ↑ PR develop → main
 develop ──┬──────────┬───────────────┘
           └ feature/preview ── PR → develop
                      └ feature/registration ── PR → develop
```

## 2. Kondisi aktual dan konsolidasi branch lama

Screenshot terakhir: aktif `Back-end`, clean, tracking origin/Back-end; Laravel 12.72.0; route list 4 entri (root, storage GET/PUT, up), belum ada route fitur bisnis pada branch aktif. Branch lokal: Back-end, develop, frontend-login, main. Remote: origin/Back-end, origin/database-supabase, origin/develop, origin/frontend-login, origin/main. Tidak diketahui mana yang telah di-merge atau apa isi tiap branch. Status clean bukan bukti bahwa pekerjaan semua branch sudah masuk develop.

**Jangan langsung menghapus branch lama.** Lead lakukan audit:

```powershell
git fetch origin --prune
git status
git branch -a
git log --oneline --graph --decorate --all -30
git log --oneline origin/develop..origin/Back-end
git log --oneline origin/develop..origin/frontend-login
git log --oneline origin/develop..origin/database-supabase
git diff --stat origin/develop...origin/Back-end
git diff --stat origin/develop...origin/frontend-login
git diff --stat origin/develop...origin/database-supabase
```

Review isi dan PR. Jika commit/skema masih diperlukan, buat PR dari branch terkait ke develop; jika sudah masuk via squash, periksa isi/diff dan bukti PR, jangan merge ganda. Jangan menggabungkan main ke develop secara buta; pastikan perubahan yang hanya di main juga telah dievaluasi. Setelah semuanya masuk secara benar, masing-masing owner boleh menghapus branch lama yang tidak dipakai. Contoh hanya untuk branch yang telah terverifikasi aman:

```powershell
git switch develop
git pull --ff-only origin develop
git branch --merged develop
git branch -d frontend-login
# Remote: hanya jika semua owner setuju dan PR/isi telah diverifikasi
# git push origin --delete frontend-login
```

`git branch -d` dapat menolak branch hasil squash walau perubahan sudah masuk; jangan ganti dengan `-D` tanpa pemeriksaan. Lakukan hal yang sama pada Back-end/database-supabase jika benar-benar tidak diperlukan. Jangan hapus main/develop. Jika remote branch ternyata sudah hilang, sesuaikan perintah. Tidak ada operasi Git yang dilakukan oleh dokumen ini.

## 3. Workflow harian

```powershell
git switch develop
git pull --ff-only origin develop
git switch -c feature/preview-foundation
# coding + test + review diff
git status
git diff
git add <file-yang-direview>
git commit -m "feat: add local preview foundation"
git push -u origin feature/preview-foundation
```

Buat PR base `develop`, bukan main. Jangan menggunakan `git add .` tanpa memeriksa file. Sebelum menyelesaikan PR, `git fetch origin` dan bila perlu merge `origin/develop` ke branch fitur, selesaikan konflik bersama owner file, ulangi test. Review minimal satu anggota yang bukan author; Umair koordinasi merge. Setelah merge, semua anggota sync develop. Main menerima PR release dari develop setelah acceptance yang diperlukan dan deployment check. Atur branch protection jika GitHub plan/repository mendukung; jika tidak, terapkan aturan review tim secara manual. Jangan commit `.env`, credential, file upload pribadi, `vendor/`, `node_modules/`.

## 4. Task breakdown dan prioritas awal

Pembagian usulan sesuai FRONTEND dan BACKEND; pemilik dapat disepakati ulang. P0 adalah dependensi paling mendesak, tidak menunggu password Supabase selesai. Semua status belum dikerjakan kecuali yang dikonfirmasi melalui commit/hasil aktual.

| ID | Task | Owner | Dependensi / bukti selesai |
|---|---|---|---|
| P0-01 | Sepakati kontrak + konsolidasi branch | Umair + semua | Lima MD direview, PR develop, tidak kehilangan pekerjaan lama |
| P0-02 | Preview route/guard/session/common data | Umair | Login role dummy, dashboard, route names sama; non-local ditolak |
| P0-03 | Fixture awal dan mock registration | Irgi | PHP array sesuai kontrak, preview jalan tanpa Supabase |
| P0-04 | Koneksi Supabase real | Irgi + Umair | Role laravel_app, read-only 13 tabel; password error diselesaikan |
| P0-05 | UI fondasi dan login | Muti | Layout, komponen, halaman auth/dashboard mock |
| P0-06 | UI katalog/pendaftaran/jadwal | Dhela | Mock list/form dan empty/error state |
| P0-07 | UI pengumuman/keuangan/prestasi | Fatih | Mock list/form dan empty/error state |
| P1-01 | Model + real auth + akun | Irgi (model), Umair (auth/akun), Muti (UI) | AUTH/ACC/ACL tests + login real |
| P1-02 | Katalog/jadwal/pendaftaran/anggota | Irgi + Dhela | REG/JAD tests; student apply → admin approval |
| P1-03 | Absensi digital | Irgi + Dhela | ATT tests, check-in → verifikasi |
| P1-04 | Pengumuman | Umair + Fatih | INF tests |
| P1-05 | Tagihan & pembayaran | Umair + Fatih | FIN tests |
| P1-06 | Lomba & prestasi | Irgi + Fatih | PRS tests |
| P1-07 | Pemilih anak, dashboard, rekap | Umair/Irgi + Muti/Fatih | ACL/LAP tests dan integrasi lintas modul |
| P1-08 | Staging, smoke test dan monitoring | Umair + semua | URL dapat diakses, mock off, bukti PRD → kode → test |

P1 bukan urutan kaku; modul bebas berjalan paralel setelah dependensi dan kontrak jelas. Monitoring sekitar 15 Desember merupakan perkiraan berdasarkan arahan dua minggu pada 1 Desember; konfirmasi tanggal resmi. Target monitoring internal: P0, auth real, minimal satu vertical slice, riwayat eksperimen coding, dan jika memungkinkan staging awal. Bukan jaminan selesai seluruh MVP. Semua fitur in-scope tetap target rilis.

## 5. Kepemilikan file dan perubahan kontrak

| Area bersama | Koordinator |
|---|---|
| `routes/web.php`, route registry, config, middleware dasar | Umair |
| `app/Models`, SQL, fixture domain | Irgi |
| Layout, komponen, CSS/JS global, Vite/package lock | Muti |
| View dan JS modul | Owner frontend per FRONTEND |
| Controller, Request, Service, Policy modul | Owner backend per BACKEND |
| Test modul | Owner modul + reviewer pasangan |

Jika membutuhkan perubahan kontrak, buat issue/komentar PR yang menyebut nama route/field/shape lama dan baru, alasan, dampak serta test. Sepakati frontend dan backend sebelum kode diubah, update INTEGRATION dan kedua mode. Jangan membiarkan AI mengubah file di luar tugas tanpa izin. Jangan menambah database domain di luar PRD untuk memperbaiki mismatch UI.

## 6. Workflow Vibe Coding menggunakan Gemini di Antigravity

ChatGPT dipakai untuk brainstorming sesuai keputusan pengguna; Gemini sebagai AI implementasi di Antigravity. Jika dosen membatasi AI secara formal, transparan mengenai bantuan brainstorming. File MD ini sengaja netral terhadap versi IDE; jangan menganggap file otomatis dibaca. Sertakan dokumen relevan secara eksplisit dalam konteks prompt dan periksa rencana sebelum agen mengubah kode.

Alur: PRD → issue/task → baca SQL/kontrak → prompt terbatas → implementation plan → review manusia → coding → diff review → test → commit → PR → integration. Gunakan akun dan environment lokal; jangan mengirim secret, jangan izinkan migration destruktif atau operasi deployment tanpa review.

Contoh prompt P0 untuk backend (bukan perintah yang sudah dieksekusi):

```text
Baca PRD.md final, docs/INTEGRATION.md, docs/BACKEND.md bagian P0,
dan docs/TESTING.md. Periksa repository saat ini sebelum mengubah file.
Task P0-02: buat fondasi preview lokal untuk Laravel 12 Blade.
Syarat: nama route mock dan real sama, hanya satu set aktif, flag default false,
preview hanya APP_ENV=local, tidak mengakses Supabase atau Auth real,
fixture empat role dan common view data sesuai kontrak, CSRF tetap aktif.
Jangan mengubah schema 13 tabel, PRD, file .env asli, atau menginstal library baru.
Tampilkan dulu implementation plan, daftar file yang berubah, risiko,
dan skenario test. Tunggu persetujuan manusia sebelum perubahan besar.
Setelah implementasi, tampilkan git diff summary dan hasil test aktual.
Jangan mengklaim test lulus jika tidak dijalankan.
```

Contoh prompt frontend:

```text
Baca PRD.md, docs/FRONTEND.md, docs/INTEGRATION.md, docs/TESTING.md.
Task P0-06: halaman pendaftaran Blade menggunakan Bootstrap.
Gunakan route pendaftaran.index / pendaftaran.store / pendaftaran.keputusan
serta rows/options/viewer dari kontrak. Jangan menambahkan route sendiri,
query Eloquent, REST API, atau kolom DB. Tampilkan role yang tepat,
CSRF, error field, empty state dan responsivitas. Gunakan preview lokal.
Batasi perubahan pada view/JS modul yang menjadi tanggung jawab saya.
Ajukan plan, lalu review hasil dan catat pengujian aktual.
```

Pure coding: tulis kode pembanding tanpa code generation AI (penggunaan dokumentasi biasa sesuai aturan dosen). Gunakan task kecil yang sama, misalnya overlap jadwal, dengan acceptance yang sama; jangan menggandakan fitur ke develop. Catat waktu aktual, iterasi, error, test pass/fail, perubahan manual, pemahaman kode, dan keterbatasan perbandingan. Jangan menentukan sebelumnya bahwa AI lebih cepat. Jika dua programmer berbeda, catat perbedaan pengalaman.

## 7. Template bukti kerja dan PR

```markdown
## Task / PR
- ID: P1-02
- PRD: §4 alur 2, §6 butir 4
- Owner: ...
- Mode: Pure coding / AI-assisted (Gemini di Antigravity)
- Prompt dan plan (bila AI): ...
- Review manusia / perubahan manual: ...
- File dan route yang terdampak: ...
- Test ID + hasil aktual + environment: ...
- Status: UI ready (mock) / BE tested / integrated / done / blocked
- Bukti commit SHA, screenshot atau log aman: ...
- Risiko dan pekerjaan belum selesai: ...
```

`UI ready (mock)` boleh merge bila aman dan kontrak stabil; belum memenuhi acceptance aplikasi. `BE tested` berarti real backend test lulus. `integrated` berarti alur Blade+backend berjalan; `done` setelah acceptance terkait dan review. Jangan menggabungkan fake success di real mode.

## 8. Deployment awal dan bahan monitoring dosen

Database Supabase sudah di-host, tetapi aplikasi Laravel belum terbukti deployed. Pilih hosting PHP/Laravel yang mendukung Composer, pdo_pgsql, Vite build, TLS, private storage, environment secrets. Staging awal idealnya dipisah dari production; sementara satu database bersama hanya boleh berisi dummy dan diakses tim secara terkendali. Jangan expose data siswa asli, mock route, `APP_DEBUG=true` atau kredensial. `APP_ENV` non-local, `EXKULKU_MOCK=false`, APP_DEBUG false, HTTPS, session/cookie secure, web root `public`, storage writable/persisten bila dibutuhkan, asset build berhasil. Clear config/route cache yang lama dan cek route preview absen. Tidak menjalankan migration default terhadap database bersama. Hosting belum dipilih; dokumen ini bukan bukti deployment.

Tunjukkan ke dosen: PRD final dan scope yang berubah (konfirmasi persetujuan bila SRS masih acuan penilaian), kontrak integrasi, demo mock vs real, plan Gemini, diff dan penjelasan kode, hasil test, perbandingan pure/AI, kontribusi Git setiap anggota, URL staging jika berhasil. Jelaskan database sebagai bagian backend. Catat blocker yang masih ada, bukan menyatakan semuanya selesai.
