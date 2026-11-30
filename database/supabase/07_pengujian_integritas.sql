
-- =====================================================
-- SISTEM INFORMASI EKSTRAKURIKULER
-- File    : 07_pengujian_integritas.sql
-- DBMS    : PostgreSQL (Supabase)
-- Tujuan  : Pengujian integritas dan constraint database
-- Total   : 7 skenario pengujian
--
-- Prasyarat:
-- 1. Script 01 sampai 05 telah dijalankan.
-- 2. Script 06_data_dummy.sql telah dijalankan.
-- 3. Gunakan database development/testing.
--
-- Seluruh perubahan data pengujian dibatalkan.
-- =====================================================

BEGIN;

CREATE TEMP TABLE hasil_pengujian (
    no INTEGER,
    pengujian TEXT,
    hasil TEXT
) ON COMMIT DROP;


DO $$
DECLARE
    v_admin BIGINT;
    v_pembina BIGINT;
    v_siswa_a BIGINT;
    v_siswa_b BIGINT;
    v_pramuka BIGINT;
    v_basket BIGINT;
    v_pendaftaran_a_pramuka BIGINT;
    v_pendaftaran_a_basket BIGINT;
    v_pendaftaran_b_pramuka BIGINT;
    v_absensi BIGINT;
    v_absensi_a BIGINT;
    v_jadwal BIGINT;
    v_pembayaran BIGINT;

BEGIN

    -- =================================================
    -- A. PERSIAPAN DATA PENGUJIAN
    -- =================================================

    SELECT id_user INTO STRICT v_admin
    FROM public.users
    WHERE email = 'admin@example.com';

    SELECT id_user INTO STRICT v_pembina
    FROM public.users
    WHERE email = 'pembina1@example.com';

    SELECT id_siswa INTO STRICT v_siswa_a
    FROM public.siswa
    WHERE nisn = '0000000001';

    SELECT id_siswa INTO STRICT v_siswa_b
    FROM public.siswa
    WHERE nisn = '0000000002';

    SELECT id_ekskul INTO STRICT v_pramuka
    FROM public.ekstrakurikuler
    WHERE nama_ekskul = 'Pramuka';

    SELECT id_ekskul INTO STRICT v_basket
    FROM public.ekstrakurikuler
    WHERE nama_ekskul = 'Basket';

    SELECT id_pendaftaran
    INTO STRICT v_pendaftaran_a_pramuka
    FROM public.pendaftaran
    WHERE id_siswa = v_siswa_a
        AND id_ekskul = v_pramuka
        AND tahun_ajaran = '2026/2027';

    SELECT id_pendaftaran
    INTO STRICT v_pendaftaran_a_basket
    FROM public.pendaftaran
    WHERE id_siswa = v_siswa_a
        AND id_ekskul = v_basket
        AND tahun_ajaran = '2026/2027';

    SELECT id_pendaftaran
    INTO STRICT v_pendaftaran_b_pramuka
    FROM public.pendaftaran
    WHERE id_siswa = v_siswa_b
        AND id_ekskul = v_pramuka
        AND tahun_ajaran = '2026/2027';

    SELECT id_jadwal INTO STRICT v_jadwal
    FROM public.jadwal
    WHERE id_ekskul = v_pramuka
        AND hari = 'Jumat';

    SELECT id_absensi INTO STRICT v_absensi
    FROM public.absensi
    WHERE id_pendaftaran = v_pendaftaran_b_pramuka
        AND id_jadwal = v_jadwal
        AND tanggal = DATE '2026-11-20';

    SELECT id_absensi INTO STRICT v_absensi_a
    FROM public.absensi
    WHERE id_pendaftaran = v_pendaftaran_a_pramuka
        AND id_jadwal = v_jadwal
        AND tanggal = DATE '2026-11-20';

    SELECT pb.id_pembayaran
    INTO STRICT v_pembayaran
    FROM public.pembayaran pb
    JOIN public.tagihan t
        ON pb.id_tagihan = t.id_tagihan
    WHERE t.id_pendaftaran = v_pendaftaran_a_pramuka
        AND t.periode = 'November 2026'
        AND t.jenis_tagihan = 'iuran'
        AND pb.status_verifikasi = 'terverifikasi'
        AND pb.tanggal_bayar =
            TIMESTAMP '2026-11-10 09:00:00';

    IF EXISTS (
        SELECT 1 FROM public.orang_tua
        WHERE id_orangtua = -999
    ) THEN
        RAISE EXCEPTION
            'ID foreign key pengujian sudah digunakan.';
    END IF;


    -- =================================================
    -- B. PENGUJIAN INTEGRITAS DATABASE
    -- =================================================

    -- 1. Pengujian email duplikat
    BEGIN

        UPDATE public.users
        SET email = 'admin@example.com'
        WHERE id_user = v_pembina;

        RAISE EXCEPTION USING ERRCODE = 'P7001',
            MESSAGE = 'Email duplikat tidak ditolak';

    EXCEPTION
        WHEN unique_violation THEN
            INSERT INTO hasil_pengujian
            VALUES (1, 'Email duplikat', 'LULUS');

        WHEN SQLSTATE 'P7001' THEN
            INSERT INTO hasil_pengujian
            VALUES (1, 'Email duplikat', 'GAGAL');
    END;


    -- 2. Pengujian NISN duplikat
    BEGIN

        UPDATE public.siswa
        SET nisn = '0000000001'
        WHERE id_siswa = v_siswa_b;

        RAISE EXCEPTION USING ERRCODE = 'P7001',
            MESSAGE = 'NISN duplikat tidak ditolak';

    EXCEPTION
        WHEN unique_violation THEN
            INSERT INTO hasil_pengujian
            VALUES (2, 'NISN duplikat', 'LULUS');

        WHEN SQLSTATE 'P7001' THEN
            INSERT INTO hasil_pengujian
            VALUES (2, 'NISN duplikat', 'GAGAL');
    END;


    -- 3. Pengujian foreign key tidak valid
    BEGIN

        UPDATE public.siswa
        SET id_orangtua = -999
        WHERE id_siswa = v_siswa_a;

        RAISE EXCEPTION USING ERRCODE = 'P7001',
            MESSAGE = 'Foreign key tidak valid diterima';

    EXCEPTION
        WHEN foreign_key_violation THEN
            INSERT INTO hasil_pengujian
            VALUES (3, 'Foreign key tidak valid', 'LULUS');

        WHEN SQLSTATE 'P7001' THEN
            INSERT INTO hasil_pengujian
            VALUES (3, 'Foreign key tidak valid', 'GAGAL');
    END;


    -- 4. Pengujian pendaftaran duplikat
    BEGIN

        UPDATE public.pendaftaran
        SET id_ekskul = v_pramuka
        WHERE id_pendaftaran = v_pendaftaran_a_basket;

        RAISE EXCEPTION USING ERRCODE = 'P7001',
            MESSAGE = 'Pendaftaran duplikat tidak ditolak';

    EXCEPTION
        WHEN unique_violation THEN
            INSERT INTO hasil_pengujian
            VALUES (4, 'Pendaftaran duplikat', 'LULUS');

        WHEN SQLSTATE 'P7001' THEN
            INSERT INTO hasil_pengujian
            VALUES (4, 'Pendaftaran duplikat', 'GAGAL');
    END;


    -- 5. Pengujian absensi duplikat
    BEGIN

        UPDATE public.absensi
        SET id_pendaftaran = v_pendaftaran_a_pramuka
        WHERE id_absensi = v_absensi;

        RAISE EXCEPTION USING ERRCODE = 'P7001',
            MESSAGE = 'Absensi duplikat tidak ditolak';

    EXCEPTION
        WHEN unique_violation THEN
            INSERT INTO hasil_pengujian
            VALUES (5, 'Absensi duplikat', 'LULUS');

        WHEN SQLSTATE 'P7001' THEN
            INSERT INTO hasil_pengujian
            VALUES (5, 'Absensi duplikat', 'GAGAL');
    END;


    -- 6. Pengujian pembayaran negatif
    BEGIN

        UPDATE public.pembayaran
        SET jumlah_bayar = -50000
        WHERE id_pembayaran = v_pembayaran;

        RAISE EXCEPTION USING ERRCODE = 'P7001',
            MESSAGE = 'Pembayaran negatif tidak ditolak';

    EXCEPTION
        WHEN check_violation THEN
            INSERT INTO hasil_pengujian
            VALUES (6, 'Pembayaran negatif', 'LULUS');

        WHEN SQLSTATE 'P7001' THEN
            INSERT INTO hasil_pengujian
            VALUES (6, 'Pembayaran negatif', 'GAGAL');
    END;


    -- 7. Pengujian jadwal tidak valid
    BEGIN

        UPDATE public.jadwal
        SET jam_selesai = jam_mulai
        WHERE id_jadwal = v_jadwal;

        RAISE EXCEPTION USING ERRCODE = 'P7001',
            MESSAGE = 'Jadwal tidak valid tidak ditolak';

    EXCEPTION
        WHEN check_violation THEN
            INSERT INTO hasil_pengujian
            VALUES (7, 'Jadwal tidak valid', 'LULUS');

        WHEN SQLSTATE 'P7001' THEN
            INSERT INTO hasil_pengujian
            VALUES (7, 'Jadwal tidak valid', 'GAGAL');
    END;

END $$;


-- =====================================================
-- C. MENAMPILKAN HASIL PENGUJIAN
-- =====================================================

SELECT
    no,
    pengujian,
    hasil
FROM hasil_pengujian
ORDER BY no;


-- Ringkasan hasil pengujian

SELECT
    COUNT(*) AS total_pengujian,
    COUNT(*) FILTER (
        WHERE hasil = 'LULUS'
    ) AS total_lulus,
    COUNT(*) FILTER (
        WHERE hasil = 'GAGAL'
    ) AS total_gagal
FROM hasil_pengujian;


-- =====================================================
-- D. MEMBATALKAN SELURUH PERUBAHAN PENGUJIAN
-- =====================================================

ROLLBACK;

-- =====================================================
-- END OF INTEGRITY TESTING
-- Expected result: 7 LULUS, 0 GAGAL.
-- =====================================================
