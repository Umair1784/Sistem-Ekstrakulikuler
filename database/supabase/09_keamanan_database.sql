
-- =====================================================
-- SISTEM INFORMASI EKSTRAKURIKULER
-- File    : 09_keamanan_database.sql
-- DBMS    : PostgreSQL (Supabase)
-- Tujuan  : Konfigurasi keamanan database Laravel
--
-- Arsitektur:
-- Frontend -> Laravel Backend -> Supabase PostgreSQL
--
-- Autentikasi dan otorisasi pengguna ditangani Laravel.
--
-- Prasyarat:
-- 1. Script 01 sampai 05 telah dijalankan.
-- 2. Dijalankan oleh administrator database.
-- 3. Password laravel_app diatur secara terpisah.
--
-- Jangan menyimpan password database dalam repository.
-- =====================================================

BEGIN;


-- =====================================================
-- A. PEMBUATAN ROLE KHUSUS BACKEND LARAVEL
-- =====================================================

DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM pg_roles
        WHERE rolname = 'laravel_app'
    ) THEN

        CREATE ROLE laravel_app
        WITH
            LOGIN
            NOSUPERUSER
            NOCREATEDB
            NOCREATEROLE
            NOREPLICATION
            NOBYPASSRLS
            NOINHERIT;

    END IF;
END $$;


-- Memastikan atribut keamanan role

ALTER ROLE laravel_app
WITH
    LOGIN
    NOSUPERUSER
    NOCREATEDB
    NOCREATEROLE
    NOREPLICATION
    NOBYPASSRLS
    NOINHERIT;


-- =====================================================
-- B. HAK AKSES DATABASE DAN SCHEMA
-- =====================================================

GRANT CONNECT ON DATABASE postgres
TO laravel_app;

GRANT USAGE ON SCHEMA public
TO laravel_app;

REVOKE CREATE ON SCHEMA public
FROM laravel_app;


-- =====================================================
-- C. KONFIGURASI KEAMANAN 13 TABEL
-- =====================================================

DO $$
DECLARE
    v_tabel TEXT;

    daftar_tabel TEXT[] := ARRAY[
        'users',
        'orang_tua',
        'pembina',
        'siswa',
        'ekstrakurikuler',
        'pendaftaran',
        'jadwal',
        'pengumuman',
        'absensi',
        'tagihan',
        'pembayaran',
        'lomba',
        'prestasi'
    ];

BEGIN

    FOREACH v_tabel IN ARRAY daftar_tabel
    LOOP

        -- Mengaktifkan Row Level Security

        EXECUTE format(
            'ALTER TABLE public.%I
             ENABLE ROW LEVEL SECURITY',
            v_tabel
        );


        -- Mencabut akses langsung role Supabase

        EXECUTE format(
            'REVOKE ALL PRIVILEGES
             ON TABLE public.%I
             FROM PUBLIC, anon, authenticated',
            v_tabel
        );


        -- Membersihkan privilege langsung Laravel

        EXECUTE format(
            'REVOKE ALL PRIVILEGES
             ON TABLE public.%I
             FROM laravel_app',
            v_tabel
        );


        -- Memberikan hak akses CRUD kepada Laravel

        EXECUTE format(
            'GRANT SELECT, INSERT, UPDATE, DELETE
             ON TABLE public.%I
             TO laravel_app',
            v_tabel
        );


        -- Menghapus policy lama jika sudah tersedia

        EXECUTE format(
            'DROP POLICY IF EXISTS laravel_app_access
             ON public.%I',
            v_tabel
        );


        -- Membuat RLS policy khusus backend Laravel

        EXECUTE format(
            'CREATE POLICY laravel_app_access
             ON public.%I
             FOR ALL
             TO laravel_app
             USING (true)
             WITH CHECK (true)',
            v_tabel
        );

    END LOOP;

END $$;


-- =====================================================
-- D. PEMBERIAN HAK AKSES SEQUENCE
-- =====================================================

GRANT USAGE, SELECT
ON SEQUENCE
    public.users_id_user_seq,
    public.orang_tua_id_orangtua_seq,
    public.pembina_id_pembina_seq,
    public.siswa_id_siswa_seq,
    public.ekstrakurikuler_id_ekskul_seq,
    public.pendaftaran_id_pendaftaran_seq,
    public.jadwal_id_jadwal_seq,
    public.pengumuman_id_pengumuman_seq,
    public.absensi_id_absensi_seq,
    public.tagihan_id_tagihan_seq,
    public.pembayaran_id_pembayaran_seq,
    public.lomba_id_lomba_seq,
    public.prestasi_id_prestasi_seq
TO laravel_app;


-- =====================================================
-- E. VALIDASI PEMBATASAN HAK AKSES
-- =====================================================

DO $$
DECLARE
    v_tabel TEXT;

BEGIN

    -- Memastikan Laravel tidak memiliki hak CREATE
    -- pada schema public, termasuk melalui PUBLIC.

    IF has_schema_privilege(
        'laravel_app', 'public', 'CREATE'
    ) THEN

        RAISE EXCEPTION
            'laravel_app masih memiliki hak CREATE pada schema public.';

    END IF;


    FOREACH v_tabel IN ARRAY ARRAY[
        'users',
        'orang_tua',
        'pembina',
        'siswa',
        'ekstrakurikuler',
        'pendaftaran',
        'jadwal',
        'pengumuman',
        'absensi',
        'tagihan',
        'pembayaran',
        'lomba',
        'prestasi'
    ]
    LOOP

        IF has_table_privilege(
            'laravel_app',
            format('public.%I', v_tabel),
            'TRUNCATE'
        ) THEN

            RAISE EXCEPTION
                'Hak TRUNCATE masih tersedia pada tabel %',
                v_tabel;

        END IF;


        IF has_table_privilege(
            'anon',
            format('public.%I', v_tabel),
            'SELECT, INSERT, UPDATE, DELETE, TRUNCATE'
        )
        OR has_table_privilege(
            'authenticated',
            format('public.%I', v_tabel),
            'SELECT, INSERT, UPDATE, DELETE, TRUNCATE'
        ) THEN

            RAISE EXCEPTION
                'Akses langsung masih tersedia pada tabel %',
                v_tabel;

        END IF;

    END LOOP;

END $$;


COMMIT;


-- =====================================================
-- F. PEMERIKSAAN ROLE LARAVEL
-- =====================================================

SELECT
    rolname AS nama_akun,
    rolcanlogin AS dapat_login,
    rolsuper AS superuser,
    rolcreatedb AS dapat_membuat_database,
    rolcreaterole AS dapat_membuat_role,
    rolreplication AS replication,
    rolbypassrls AS bypass_rls,
    rolinherit AS inherit_role,

    has_database_privilege(
        rolname, 'postgres', 'CONNECT'
    ) AS akses_database,

    has_schema_privilege(
        rolname, 'public', 'USAGE'
    ) AS akses_schema,

    has_schema_privilege(
        rolname, 'public', 'CREATE'
    ) AS dapat_membuat_tabel

FROM pg_roles
WHERE rolname = 'laravel_app';


-- =====================================================
-- G. PEMERIKSAAN HAK AKSES 13 TABEL
-- =====================================================

SELECT
    tablename AS nama_tabel,

    has_table_privilege(
        'laravel_app',
        format('%I.%I', schemaname, tablename),
        'SELECT'
    ) AS akses_select,

    has_table_privilege(
        'laravel_app',
        format('%I.%I', schemaname, tablename),
        'INSERT'
    ) AS akses_insert,

    has_table_privilege(
        'laravel_app',
        format('%I.%I', schemaname, tablename),
        'UPDATE'
    ) AS akses_update,

    has_table_privilege(
        'laravel_app',
        format('%I.%I', schemaname, tablename),
        'DELETE'
    ) AS akses_delete,

    has_table_privilege(
        'laravel_app',
        format('%I.%I', schemaname, tablename),
        'TRUNCATE'
    ) AS akses_truncate,

    has_table_privilege(
        'anon',
        format('%I.%I', schemaname, tablename),
        'SELECT, INSERT, UPDATE, DELETE, TRUNCATE'
    ) AS akses_anon,

    has_table_privilege(
        'authenticated',
        format('%I.%I', schemaname, tablename),
        'SELECT, INSERT, UPDATE, DELETE, TRUNCATE'
    ) AS akses_authenticated,

    rowsecurity AS rls_aktif

FROM pg_tables
WHERE schemaname = 'public'
    AND tablename IN (
        'users',
        'orang_tua',
        'pembina',
        'siswa',
        'ekstrakurikuler',
        'pendaftaran',
        'jadwal',
        'pengumuman',
        'absensi',
        'tagihan',
        'pembayaran',
        'lomba',
        'prestasi'
    )
ORDER BY tablename;


-- =====================================================
-- H. PEMERIKSAAN HAK AKSES SEQUENCE
-- =====================================================

SELECT
    sequencename AS nama_sequence,

    has_sequence_privilege(
        'laravel_app',
        format('%I.%I', schemaname, sequencename),
        'USAGE'
    ) AS akses_usage,

    has_sequence_privilege(
        'laravel_app',
        format('%I.%I', schemaname, sequencename),
        'SELECT'
    ) AS akses_select

FROM pg_sequences
WHERE schemaname = 'public'
    AND sequencename IN (
        'users_id_user_seq',
        'orang_tua_id_orangtua_seq',
        'pembina_id_pembina_seq',
        'siswa_id_siswa_seq',
        'ekstrakurikuler_id_ekskul_seq',
        'pendaftaran_id_pendaftaran_seq',
        'jadwal_id_jadwal_seq',
        'pengumuman_id_pengumuman_seq',
        'absensi_id_absensi_seq',
        'tagihan_id_tagihan_seq',
        'pembayaran_id_pembayaran_seq',
        'lomba_id_lomba_seq',
        'prestasi_id_prestasi_seq'
    )
ORDER BY sequencename;


-- =====================================================
-- I. PEMERIKSAAN RLS POLICY
-- =====================================================

SELECT
    tablename AS nama_tabel,
    policyname AS nama_policy,
    roles AS role_akses,
    cmd AS operasi,
    qual AS using_condition,
    with_check AS check_condition

FROM pg_policies
WHERE schemaname = 'public'
    AND policyname = 'laravel_app_access'
    AND tablename IN (
        'users',
        'orang_tua',
        'pembina',
        'siswa',
        'ekstrakurikuler',
        'pendaftaran',
        'jadwal',
        'pengumuman',
        'absensi',
        'tagihan',
        'pembayaran',
        'lomba',
        'prestasi'
    )
ORDER BY tablename;


-- =====================================================
-- END OF DATABASE SECURITY CONFIGURATION
--
-- Catatan:
-- 1. Password laravel_app diatur secara terpisah.
-- 2. Kredensial disimpan dalam environment Laravel.
-- 3. File .env tidak boleh di-commit ke GitHub.
-- 4. Pembatasan akses berdasarkan role pengguna
--    dan kepemilikan data ditangani Laravel.
-- 5. Pengujian koneksi Laravel tetap diperlukan.
-- =====================================================
