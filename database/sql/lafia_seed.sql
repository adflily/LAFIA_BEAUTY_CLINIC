-- ============================================================
-- LAFIA Beauty Clinic Management System
-- Seed data awal untuk tabel roles
-- Jalankan setelah lafia_database.sql
-- ============================================================

BEGIN;

INSERT INTO roles (nama_role)
VALUES
    ('Admin'),
    ('Petugas Klinik'),
    ('Pelanggan'),
    ('Dokter'),
    ('Terapis')
ON CONFLICT (nama_role) DO NOTHING;

COMMIT;

-- Verifikasi:
-- SELECT id_role, nama_role FROM roles ORDER BY id_role;
