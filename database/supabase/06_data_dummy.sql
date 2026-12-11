
-- =====================================================
-- SISTEM INFORMASI EKSTRAKURIKULER
-- File    : 06_data_dummy.sql
-- DBMS    : PostgreSQL (Supabase)
-- Tujuan  : Data dummy untuk development dan testing
-- Total   : 40 data pada 13 tabel
--
-- Jalankan setelah script 01 sampai 05.
-- Gunakan pada database development yang masih kosong.
-- Jangan dijalankan pada database production.
-- Script ini tidak dirancang untuk dijalankan berulang.
-- =====================================================

BEGIN;

-- =====================================================
-- 1. DATA DUMMY USERS
-- =====================================================

INSERT INTO public.users
    (nama, email, password, role, status_akun)
VALUES
    ('Admin Dummy',
     'admin@example.com',
     '!dummy-disabled', 'admin', 'aktif'),

    ('Pembina Pramuka',
     'pembina1@example.com',
     '!dummy-disabled', 'pembina', 'aktif'),

    ('Pembina Basket',
     'pembina2@example.com',
     '!dummy-disabled', 'pembina', 'aktif'),

    ('Orang Tua A',
     'orangtua1@example.com',
     '!dummy-disabled', 'orang_tua', 'aktif'),

    ('Orang Tua B',
     'orangtua2@example.com',
     '!dummy-disabled', 'orang_tua', 'aktif'),

    ('Siswa A',
     'siswa1@example.com',
     '!dummy-disabled', 'siswa', 'aktif'),

    ('Siswa B',
     'siswa2@example.com',
     '!dummy-disabled', 'siswa', 'aktif'),

    ('Siswa C',
     'siswa3@example.com',
     '!dummy-disabled', 'siswa', 'aktif')

ON CONFLICT (email) DO NOTHING;


-- =====================================================
-- 2. DATA DUMMY ORANG TUA
-- =====================================================

INSERT INTO public.orang_tua
    (id_user, nama_orangtua, nomor_hp, alamat)
VALUES
    (
        (SELECT id_user FROM public.users
         WHERE email = 'orangtua1@example.com'),
        'Orang Tua A',
        '080000000001',
        'Alamat Dummy A, Bogor'
    ),
    (
        (SELECT id_user FROM public.users
         WHERE email = 'orangtua2@example.com'),
        'Orang Tua B',
        '080000000002',
        'Alamat Dummy B, Bogor'
    )

ON CONFLICT (id_user) DO NOTHING;


-- =====================================================
-- 3. DATA DUMMY PEMBINA
-- =====================================================

INSERT INTO public.pembina
    (id_user, nama_pembina, nomor_hp, email)
VALUES
    (
        (SELECT id_user FROM public.users
         WHERE email = 'pembina1@example.com'),
        'Pembina Pramuka',
        '080000000003',
        'pembina1@example.com'
    ),
    (
        (SELECT id_user FROM public.users
         WHERE email = 'pembina2@example.com'),
        'Pembina Basket',
        '080000000004',
        'pembina2@example.com'
    )

ON CONFLICT (id_user) DO NOTHING;


-- =====================================================
-- 4. DATA DUMMY SISWA
-- =====================================================

INSERT INTO public.siswa
    (id_user, id_orangtua, nisn, nama,
     kelas, jenis_kelamin, alamat, nomor_hp)
VALUES
    (
        (SELECT id_user FROM public.users
         WHERE email = 'siswa1@example.com'),

        (SELECT o.id_orangtua
         FROM public.orang_tua o
         JOIN public.users u ON o.id_user = u.id_user
         WHERE u.email = 'orangtua1@example.com'),

        '0000000001',
        'Siswa A',
        'X',
        'Laki-laki',
        'Alamat Dummy A, Bogor',
        '080000000005'
    ),
    (
        (SELECT id_user FROM public.users
         WHERE email = 'siswa2@example.com'),

        (SELECT o.id_orangtua
         FROM public.orang_tua o
         JOIN public.users u ON o.id_user = u.id_user
         WHERE u.email = 'orangtua1@example.com'),

        '0000000002',
        'Siswa B',
        'XI',
        'Perempuan',
        'Alamat Dummy A, Bogor',
        '080000000006'
    ),
    (
        (SELECT id_user FROM public.users
         WHERE email = 'siswa3@example.com'),

        (SELECT o.id_orangtua
         FROM public.orang_tua o
         JOIN public.users u ON o.id_user = u.id_user
         WHERE u.email = 'orangtua2@example.com'),

        '0000000003',
        'Siswa C',
        'X',
        'Laki-laki',
        'Alamat Dummy B, Bogor',
        '080000000007'
    )

ON CONFLICT (id_user) DO NOTHING;


-- =====================================================
-- 5. DATA DUMMY EKSTRAKURIKULER
-- =====================================================

INSERT INTO public.ekstrakurikuler
    (id_pembina, nama_ekskul, deskripsi, visi, misi)
VALUES
    (
        (SELECT p.id_pembina
         FROM public.pembina p
         JOIN public.users u ON p.id_user = u.id_user
         WHERE u.email = 'pembina1@example.com'),

        'Pramuka',
        'Kegiatan pengembangan karakter dan kedisiplinan.',
        'Membentuk siswa yang mandiri dan berkarakter.',
        'Melaksanakan kegiatan kepramukaan secara rutin.'
    ),
    (
        (SELECT p.id_pembina
         FROM public.pembina p
         JOIN public.users u ON p.id_user = u.id_user
         WHERE u.email = 'pembina2@example.com'),

        'Basket',
        'Kegiatan pengembangan kemampuan olahraga basket.',
        'Membentuk siswa yang sportif dan berprestasi.',
        'Melaksanakan latihan basket secara rutin.'
    );


-- =====================================================
-- 6. DATA DUMMY PENDAFTARAN
-- =====================================================

INSERT INTO public.pendaftaran
    (id_siswa, id_ekskul, tanggal_daftar,
     tahun_ajaran, status)
VALUES
    (
        (SELECT id_siswa FROM public.siswa
         WHERE nisn = '0000000001'),

        (SELECT id_ekskul FROM public.ekstrakurikuler
         WHERE nama_ekskul = 'Pramuka'),

        '2026-07-20',
        '2026/2027',
        'disetujui'
    ),
    (
        (SELECT id_siswa FROM public.siswa
         WHERE nisn = '0000000001'),

        (SELECT id_ekskul FROM public.ekstrakurikuler
         WHERE nama_ekskul = 'Basket'),

        '2026-07-20',
        '2026/2027',
        'disetujui'
    ),
    (
        (SELECT id_siswa FROM public.siswa
         WHERE nisn = '0000000002'),

        (SELECT id_ekskul FROM public.ekstrakurikuler
         WHERE nama_ekskul = 'Pramuka'),

        '2026-07-21',
        '2026/2027',
        'disetujui'
    ),
    (
        (SELECT id_siswa FROM public.siswa
         WHERE nisn = '0000000003'),

        (SELECT id_ekskul FROM public.ekstrakurikuler
         WHERE nama_ekskul = 'Basket'),

        '2026-07-21',
        '2026/2027',
        'disetujui'
    );


-- =====================================================
-- 7. DATA DUMMY JADWAL
-- =====================================================

INSERT INTO public.jadwal
    (id_ekskul, hari, jam_mulai,
     jam_selesai, lokasi)
VALUES
    (
        (SELECT id_ekskul FROM public.ekstrakurikuler
         WHERE nama_ekskul = 'Pramuka'),
        'Jumat',
        '15:00:00',
        '17:00:00',
        'Lapangan Sekolah'
    ),
    (
        (SELECT id_ekskul FROM public.ekstrakurikuler
         WHERE nama_ekskul = 'Basket'),
        'Rabu',
        '15:00:00',
        '17:00:00',
        'Lapangan Basket'
    );


-- =====================================================
-- 8. DATA DUMMY PENGUMUMAN
-- =====================================================

INSERT INTO public.pengumuman
    (id_ekskul, id_user, judul, isi, tanggal_dibuat)
VALUES
    (
        NULL,

        (SELECT id_user FROM public.users
         WHERE email = 'admin@example.com'),

        'Informasi Kegiatan Ekstrakurikuler',
        'Seluruh siswa diharapkan mengikuti kegiatan ekstrakurikuler sesuai jadwal masing-masing.',
        '2026-11-18 08:00:00'
    ),
    (
        (SELECT id_ekskul
         FROM public.ekstrakurikuler
         WHERE nama_ekskul = 'Pramuka'),

        (SELECT id_user FROM public.users
         WHERE email = 'pembina1@example.com'),

        'Latihan Rutin Pramuka',
        'Seluruh anggota Pramuka diharapkan hadir pada latihan rutin hari Jumat.',
        '2026-11-19 10:00:00'
    );


-- =====================================================
-- 9. DATA DUMMY ABSENSI
-- =====================================================

INSERT INTO public.absensi
    (id_pendaftaran, id_jadwal,
     id_user_verifikator, tanggal,
     waktu_checkin, status_kehadiran,
     keterangan, waktu_verifikasi)

SELECT
    p.id_pendaftaran,
    j.id_jadwal,
    u.id_user,
    d.tanggal::DATE,
    d.waktu_checkin::TIMESTAMP,
    d.status_kehadiran,
    d.keterangan,
    d.waktu_verifikasi::TIMESTAMP

FROM (
    VALUES
        (
            '0000000001', 'Pramuka', 'Jumat',
            'pembina1@example.com',
            '2026-11-20',
            '2026-11-20 14:55:00',
            'hadir',
            'Hadir tepat waktu.',
            '2026-11-20 15:10:00'
        ),
        (
            '0000000001', 'Basket', 'Rabu',
            NULL,
            '2026-11-25',
            '2026-11-25 14:58:00',
            'menunggu_verifikasi',
            'Menunggu verifikasi pembina.',
            NULL
        ),
        (
            '0000000002', 'Pramuka', 'Jumat',
            'pembina1@example.com',
            '2026-11-20',
            NULL,
            'izin',
            'Izin karena keperluan keluarga.',
            '2026-11-20 15:15:00'
        ),
        (
            '0000000003', 'Basket', 'Rabu',
            'pembina2@example.com',
            '2026-11-25',
            NULL,
            'alfa',
            'Tidak hadir tanpa keterangan.',
            '2026-11-25 17:00:00'
        )
) AS d (
    nisn, nama_ekskul, hari, email_verifikator,
    tanggal, waktu_checkin, status_kehadiran,
    keterangan, waktu_verifikasi
)

JOIN public.siswa s
    ON s.nisn = d.nisn

JOIN public.ekstrakurikuler e
    ON e.nama_ekskul = d.nama_ekskul

JOIN public.pendaftaran p
    ON p.id_siswa = s.id_siswa
    AND p.id_ekskul = e.id_ekskul
    AND p.tahun_ajaran = '2026/2027'

JOIN public.jadwal j
    ON j.id_ekskul = e.id_ekskul
    AND j.hari = d.hari

LEFT JOIN public.users u
    ON u.email = d.email_verifikator;


-- =====================================================
-- 10. DATA DUMMY TAGIHAN
-- =====================================================

INSERT INTO public.tagihan
    (id_pendaftaran, jenis_tagihan, nominal,
     periode, tanggal_tagihan, jatuh_tempo,
     status_tagihan)

SELECT
    p.id_pendaftaran,
    'iuran',
    d.nominal,
    'November 2026',
    DATE '2026-11-01',
    DATE '2026-11-30',
    d.status_tagihan

FROM (
    VALUES
        ('0000000001', 'Pramuka', 50000, 'lunas'),
        ('0000000001', 'Basket', 75000, 'sebagian'),
        ('0000000002', 'Pramuka', 50000, 'belum_lunas'),
        ('0000000003', 'Basket', 75000, 'belum_lunas')
) AS d (nisn, nama_ekskul, nominal, status_tagihan)

JOIN public.siswa s
    ON s.nisn = d.nisn

JOIN public.ekstrakurikuler e
    ON e.nama_ekskul = d.nama_ekskul

JOIN public.pendaftaran p
    ON p.id_siswa = s.id_siswa
    AND p.id_ekskul = e.id_ekskul
    AND p.tahun_ajaran = '2026/2027';


-- =====================================================
-- 11. DATA DUMMY PEMBAYARAN
-- =====================================================

INSERT INTO public.pembayaran
    (id_tagihan, id_verifikator,
     tanggal_bayar, jumlah_bayar,
     metode_pembayaran, status_verifikasi,
     keterangan)

SELECT
    t.id_tagihan,
    u.id_user,
    d.tanggal_bayar::TIMESTAMP,
    d.jumlah_bayar,
    d.metode_pembayaran,
    d.status_verifikasi,
    d.keterangan

FROM (
    VALUES
        (
            '0000000001', 'Pramuka',
            'admin@example.com',
            '2026-11-10 09:00:00',
            50000,
            'tunai',
            'terverifikasi',
            'Pembayaran iuran telah lunas.'
        ),
        (
            '0000000001', 'Basket',
            'admin@example.com',
            '2026-11-12 10:00:00',
            25000,
            'tunai',
            'terverifikasi',
            'Pembayaran sebagian iuran.'
        ),
        (
            '0000000002', 'Pramuka',
            NULL,
            '2026-11-25 11:00:00',
            50000,
            'transfer',
            'menunggu',
            'Menunggu verifikasi Admin.'
        )
) AS d (
    nisn, nama_ekskul, email_verifikator,
    tanggal_bayar, jumlah_bayar,
    metode_pembayaran, status_verifikasi,
    keterangan
)

JOIN public.siswa s
    ON s.nisn = d.nisn

JOIN public.ekstrakurikuler e
    ON e.nama_ekskul = d.nama_ekskul

JOIN public.pendaftaran p
    ON p.id_siswa = s.id_siswa
    AND p.id_ekskul = e.id_ekskul
    AND p.tahun_ajaran = '2026/2027'

JOIN public.tagihan t
    ON t.id_pendaftaran = p.id_pendaftaran
    AND t.periode = 'November 2026'
    AND t.jenis_tagihan = 'iuran'

LEFT JOIN public.users u
    ON u.email = d.email_verifikator;


-- =====================================================
-- 12. DATA DUMMY LOMBA
-- =====================================================

INSERT INTO public.lomba
    (id_ekskul, nama_lomba, tanggal,
     tingkat, lokasi, deskripsi)
VALUES
    (
        (SELECT id_ekskul
         FROM public.ekstrakurikuler
         WHERE nama_ekskul = 'Pramuka'),

        'Lomba Ketangkasan Pramuka',
        '2026-11-14',
        'Kabupaten',
        'Bogor',
        'Perlombaan keterampilan dan ketangkasan anggota Pramuka antarsekolah.'
    ),
    (
        (SELECT id_ekskul
         FROM public.ekstrakurikuler
         WHERE nama_ekskul = 'Basket'),

        'Turnamen Basket Antarsekolah',
        '2026-11-21',
        'Kota',
        'Bogor',
        'Turnamen olahraga basket antarsekolah.'
    );


-- =====================================================
-- 13. DATA DUMMY PRESTASI
-- =====================================================

INSERT INTO public.prestasi
    (id_siswa, id_lomba, juara,
     sertifikat, keterangan)
VALUES
    (
        (SELECT id_siswa FROM public.siswa
         WHERE nisn = '0000000001'),

        (SELECT id_lomba FROM public.lomba
         WHERE nama_lomba = 'Lomba Ketangkasan Pramuka'),

        'Juara 1',
        NULL,
        'Meraih juara pertama dalam lomba ketangkasan Pramuka.'
    ),
    (
        (SELECT id_siswa FROM public.siswa
         WHERE nisn = '0000000003'),

        (SELECT id_lomba FROM public.lomba
         WHERE nama_lomba = 'Turnamen Basket Antarsekolah'),

        'Juara 2',
        NULL,
        'Meraih juara kedua bersama tim basket.'
    );

COMMIT;

-- =====================================================
-- END OF DATA DUMMY
-- Expected total: 40 rows across 13 tables.
-- =====================================================
