
-- =====================================================
-- SISTEM INFORMASI EKSTRAKURIKULER
-- File    : 08_pengujian_hak_akses.sql
-- DBMS    : PostgreSQL (Supabase)
-- Tujuan  : Simulasi filter akses data berdasarkan role
-- Total   : 8 skenario pengujian
--
-- Prasyarat:
-- 1. Script 01 sampai 05 telah dijalankan.
-- 2. Script 06_data_dummy.sql telah dijalankan.
-- 3. Gunakan database development/testing.
--
-- Catatan:
-- Script ini hanya melakukan simulasi filter data SQL.
-- Autentikasi dan otorisasi pengguna dilakukan Laravel.
-- Script tidak mengubah data database.
-- =====================================================

BEGIN TRANSACTION READ ONLY;


-- =====================================================
-- A. PEMERIKSAAN PRASYARAT DATA DUMMY
-- =====================================================

DO $$
BEGIN

    IF (
        SELECT COUNT(*)
        FROM public.users
        WHERE (email, role) IN (
            ('admin@example.com', 'admin'),
            ('pembina1@example.com', 'pembina'),
            ('pembina2@example.com', 'pembina'),
            ('orangtua1@example.com', 'orang_tua'),
            ('orangtua2@example.com', 'orang_tua'),
            ('siswa1@example.com', 'siswa'),
            ('siswa2@example.com', 'siswa'),
            ('siswa3@example.com', 'siswa')
        )
        AND status_akun = 'aktif'
    ) <> 8 THEN

        RAISE EXCEPTION
            'Data akun dummy belum lengkap atau tidak sesuai.';

    END IF;


    IF (
        SELECT COUNT(*)
        FROM public.siswa
        WHERE nisn IN (
            '0000000001',
            '0000000002',
            '0000000003'
        )
    ) <> 3 THEN

        RAISE EXCEPTION
            'Data siswa dummy belum lengkap.';

    END IF;


    IF (
        SELECT COUNT(*)
        FROM public.ekstrakurikuler
        WHERE nama_ekskul IN ('Pramuka', 'Basket')
    ) <> 2 THEN

        RAISE EXCEPTION
            'Data ekstrakurikuler dummy tidak sesuai.';

    END IF;

END $$;


-- =====================================================
-- B. SIMULASI AKSES BERDASARKAN ROLE
-- =====================================================

WITH simulasi AS (

    -- 1. Admin melihat seluruh siswa
    SELECT
        1 AS no,
        'Admin' AS pengguna,
        'Seluruh siswa' AS pengujian,
        3 AS target,
        (
            SELECT COUNT(*)
            FROM public.siswa
        ) AS aktual


    UNION ALL


    -- 2. Pembina Pramuka melihat anggotanya
    SELECT
        2,
        'Pembina Pramuka',
        'Anggota ekskul binaan',
        2,
        (
            SELECT COUNT(DISTINCT p.id_siswa)
            FROM public.pendaftaran p

            JOIN public.ekstrakurikuler e
                ON p.id_ekskul = e.id_ekskul

            JOIN public.pembina pb
                ON e.id_pembina = pb.id_pembina

            JOIN public.users u
                ON pb.id_user = u.id_user

            WHERE u.email = 'pembina1@example.com'
                AND u.role = 'pembina'
                AND p.status = 'disetujui'
                AND p.tahun_ajaran = '2026/2027'
        )


    UNION ALL


    -- 3. Pembina Basket melihat anggotanya
    SELECT
        3,
        'Pembina Basket',
        'Anggota ekskul binaan',
        2,
        (
            SELECT COUNT(DISTINCT p.id_siswa)
            FROM public.pendaftaran p

            JOIN public.ekstrakurikuler e
                ON p.id_ekskul = e.id_ekskul

            JOIN public.pembina pb
                ON e.id_pembina = pb.id_pembina

            JOIN public.users u
                ON pb.id_user = u.id_user

            WHERE u.email = 'pembina2@example.com'
                AND u.role = 'pembina'
                AND p.status = 'disetujui'
                AND p.tahun_ajaran = '2026/2027'
        )


    UNION ALL


    -- 4. Siswa A melihat pendaftarannya sendiri
    SELECT
        4,
        'Siswa A',
        'Pendaftaran sendiri',
        2,
        (
            SELECT COUNT(*)
            FROM public.pendaftaran p

            JOIN public.siswa s
                ON p.id_siswa = s.id_siswa

            JOIN public.users u
                ON s.id_user = u.id_user

            WHERE u.email = 'siswa1@example.com'
                AND u.role = 'siswa'
                AND p.tahun_ajaran = '2026/2027'
        )


    UNION ALL


    -- 5. Orang Tua A melihat anaknya sendiri
    SELECT
        5,
        'Orang Tua A',
        'Data anak sendiri',
        2,
        (
            SELECT COUNT(*)
            FROM public.siswa s

            JOIN public.orang_tua o
                ON s.id_orangtua = o.id_orangtua

            JOIN public.users u
                ON o.id_user = u.id_user

            WHERE u.email = 'orangtua1@example.com'
                AND u.role = 'orang_tua'
        )


    UNION ALL


    -- 6. Orang Tua B melihat anaknya sendiri
    SELECT
        6,
        'Orang Tua B',
        'Data anak sendiri',
        1,
        (
            SELECT COUNT(*)
            FROM public.siswa s

            JOIN public.orang_tua o
                ON s.id_orangtua = o.id_orangtua

            JOIN public.users u
                ON o.id_user = u.id_user

            WHERE u.email = 'orangtua2@example.com'
                AND u.role = 'orang_tua'
        )


    UNION ALL


    -- 7. Orang Tua A mencoba mencari Siswa C
    SELECT
        7,
        'Orang Tua A',
        'Data anak orang lain',
        0,
        (
            SELECT COUNT(*)
            FROM public.siswa s

            JOIN public.orang_tua o
                ON s.id_orangtua = o.id_orangtua

            JOIN public.users u
                ON o.id_user = u.id_user

            WHERE u.email = 'orangtua1@example.com'
                AND u.role = 'orang_tua'
                AND s.nisn = '0000000003'
        )


    UNION ALL


    -- 8. Pembina Pramuka mencari pendaftaran Basket
    SELECT
        8,
        'Pembina Pramuka',
        'Anggota ekskul lain',
        0,
        (
            SELECT COUNT(*)
            FROM public.pendaftaran p

            JOIN public.ekstrakurikuler e
                ON p.id_ekskul = e.id_ekskul

            JOIN public.pembina pb
                ON e.id_pembina = pb.id_pembina

            JOIN public.users u
                ON pb.id_user = u.id_user

            WHERE u.email = 'pembina1@example.com'
                AND u.role = 'pembina'
                AND e.nama_ekskul = 'Basket'
                AND p.tahun_ajaran = '2026/2027'
        )

), hasil_simulasi AS (

    SELECT
        no,
        pengguna,
        pengujian,
        target,
        aktual,
        CASE
            WHEN target = aktual THEN 'LULUS'
            ELSE 'GAGAL'
        END AS hasil

    FROM simulasi

)


-- =====================================================
-- C. MENAMPILKAN HASIL DAN RINGKASAN PENGUJIAN
-- =====================================================

SELECT
    no,
    pengguna,
    pengujian,
    target,
    aktual,
    hasil,

    COUNT(*) FILTER (
        WHERE hasil = 'LULUS'
    ) OVER () AS total_lulus,

    COUNT(*) FILTER (
        WHERE hasil = 'GAGAL'
    ) OVER () AS total_gagal

FROM hasil_simulasi
ORDER BY no;


ROLLBACK;


-- =====================================================
-- END OF ROLE ACCESS SIMULATION
-- Expected result: 8 LULUS, 0 GAGAL.
--
-- Hasil simulasi tidak membuktikan bahwa otorisasi
-- Laravel atau pembatasan akses API telah diterapkan.
-- =====================================================
