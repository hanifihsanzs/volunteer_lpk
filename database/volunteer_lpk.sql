
-- =====================================================
-- PROYEK BASIS DATA FASE 4
-- Volunteer HIMALKOM - LPK Tepi Sawah
-- DBMS: PostgreSQL
-- Seluruh data contoh bersifat fiktif
-- =====================================================

BEGIN;

-- 1. MAHASISWA

CREATE TABLE mahasiswa (
    nim VARCHAR(15) PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    kontak VARCHAR(15),
    angkatan INT CHECK (angkatan BETWEEN 2000 AND 2100)
);

-- 2. MAHASISWA HIMALKOM

CREATE TABLE mahasiswa_himalkom (
    nim VARCHAR(15) PRIMARY KEY,
    jabatan VARCHAR(50) NOT NULL,
    periode_kepengurusan VARCHAR(9) NOT NULL,
    CONSTRAINT fk_himalkom_mahasiswa
        FOREIGN KEY (nim)
        REFERENCES mahasiswa(nim)
        ON DELETE CASCADE
);

-- 3. MAHASISWA VOLUNTEER

CREATE TABLE mahasiswa_volunteer (
    nim VARCHAR(15) PRIMARY KEY,
    tanggal_daftar DATE NOT NULL,
    status_volunteer VARCHAR(10) NOT NULL DEFAULT 'Aktif'
        CHECK (status_volunteer IN ('Aktif', 'Nonaktif')),
    CONSTRAINT fk_volunteer_mahasiswa
        FOREIGN KEY (nim)
        REFERENCES mahasiswa(nim)
        ON DELETE CASCADE
);

-- 4. PENGURUS LPK

CREATE TABLE pengurus_lpk (
    id_pengurus VARCHAR(10) PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    kontak VARCHAR(15),
    jabatan VARCHAR(50)
);

-- 5. ORANG TUA

CREATE TABLE orang_tua (
    id_orangtua VARCHAR(10) PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    kontak VARCHAR(15),
    alamat VARCHAR(255)
);

-- 6. ANAK

CREATE TABLE anak (
    id_anak VARCHAR(10) PRIMARY KEY,
    id_orangtua VARCHAR(10) NOT NULL,
    nama VARCHAR(100) NOT NULL,
    tanggal_lahir DATE,
    jenjang_pendidikan VARCHAR(30)
        CHECK (jenjang_pendidikan IN ('TK', 'SD', 'SMP', 'SMA')),
    CONSTRAINT fk_anak_orangtua
        FOREIGN KEY (id_orangtua)
        REFERENCES orang_tua(id_orangtua)
        ON DELETE RESTRICT,
    CONSTRAINT uq_anak
        UNIQUE (id_orangtua, nama, tanggal_lahir)
);

-- 7. KEGIATAN

CREATE TABLE kegiatan (
    id_kegiatan VARCHAR(10) PRIMARY KEY,
    tanggal DATE NOT NULL,
    waktu TIME NOT NULL,
    materi_aktivitas VARCHAR(255) NOT NULL,
    lokasi VARCHAR(100) NOT NULL,
    CONSTRAINT uq_kegiatan
        UNIQUE (tanggal, waktu, lokasi)
);

-- 8. KEHADIRAN

CREATE TABLE kehadiran (
    id_kegiatan VARCHAR(10) NOT NULL,
    id_anak VARCHAR(10) NOT NULL,
    status_hadir VARCHAR(10) NOT NULL
        CHECK (status_hadir IN ('Hadir', 'Izin', 'Sakit', 'Alfa')),
    PRIMARY KEY (id_kegiatan, id_anak),
    CONSTRAINT fk_kehadiran_kegiatan
        FOREIGN KEY (id_kegiatan)
        REFERENCES kegiatan(id_kegiatan)
        ON DELETE CASCADE,
    CONSTRAINT fk_kehadiran_anak
        FOREIGN KEY (id_anak)
        REFERENCES anak(id_anak)
        ON DELETE CASCADE
);

-- 9. PENUGASAN VOLUNTEER

CREATE TABLE volunteer_kegiatan (
    nim VARCHAR(15) NOT NULL,
    id_kegiatan VARCHAR(10) NOT NULL,
    PRIMARY KEY (nim, id_kegiatan),
    CONSTRAINT fk_vk_volunteer
        FOREIGN KEY (nim)
        REFERENCES mahasiswa_volunteer(nim)
        ON DELETE CASCADE,
    CONSTRAINT fk_vk_kegiatan
        FOREIGN KEY (id_kegiatan)
        REFERENCES kegiatan(id_kegiatan)
        ON DELETE CASCADE
);

-- 10. KOORDINASI HIMALKOM

CREATE TABLE mahasiswa_himalkom_pengurus (
    id_pengurus VARCHAR(10) NOT NULL,
    nim VARCHAR(15) NOT NULL,
    PRIMARY KEY (id_pengurus, nim),
    CONSTRAINT fk_mhp_pengurus
        FOREIGN KEY (id_pengurus)
        REFERENCES pengurus_lpk(id_pengurus)
        ON DELETE CASCADE,
    CONSTRAINT fk_mhp_himalkom
        FOREIGN KEY (nim)
        REFERENCES mahasiswa_himalkom(nim)
        ON DELETE CASCADE
);

-- 11. KOORDINASI ORANG TUA

CREATE TABLE pengurus_orangtua (
    id_pengurus VARCHAR(10) NOT NULL,
    id_orangtua VARCHAR(10) NOT NULL,
    PRIMARY KEY (id_pengurus, id_orangtua),
    CONSTRAINT fk_po_pengurus
        FOREIGN KEY (id_pengurus)
        REFERENCES pengurus_lpk(id_pengurus)
        ON DELETE CASCADE,
    CONSTRAINT fk_po_orangtua
        FOREIGN KEY (id_orangtua)
        REFERENCES orang_tua(id_orangtua)
        ON DELETE CASCADE
);

-- =====================================================
-- INDEX
-- =====================================================

CREATE INDEX idx_anak_orangtua
ON anak(id_orangtua);

CREATE INDEX idx_kehadiran_anak
ON kehadiran(id_anak);

CREATE INDEX idx_vk_kegiatan
ON volunteer_kegiatan(id_kegiatan);

CREATE INDEX idx_mhp_nim
ON mahasiswa_himalkom_pengurus(nim);

CREATE INDEX idx_po_orangtua
ON pengurus_orangtua(id_orangtua);

CREATE INDEX idx_kegiatan_tanggal
ON kegiatan(tanggal);

-- =====================================================
-- DATA DEMONSTRASI FIKTIF
-- =====================================================

INSERT INTO mahasiswa VALUES
('DEMO001', 'Mahasiswa Contoh 1', NULL, 2024),
('DEMO002', 'Mahasiswa Contoh 2', NULL, 2024),
('DEMO003', 'Mahasiswa Contoh 3', NULL, 2024),
('DEMO004', 'Volunteer Contoh 1', NULL, 2025),
('DEMO005', 'Volunteer Contoh 2', NULL, 2025),
('DEMO006', 'Volunteer Contoh 3', NULL, 2025),
('DEMO007', 'Volunteer Contoh 4', NULL, 2025),
('DEMO008', 'Volunteer Contoh 5', NULL, 2025);

INSERT INTO mahasiswa_himalkom VALUES
('DEMO001', 'Ketua Divisi External', '2026/2027'),
('DEMO002', 'Anggota', '2026/2027'),
('DEMO003', 'Anggota', '2026/2027');

INSERT INTO mahasiswa_volunteer VALUES
('DEMO004', '2026-01-10', 'Aktif'),
('DEMO005', '2026-01-10', 'Aktif'),
('DEMO006', '2026-01-12', 'Aktif'),
('DEMO007', '2026-01-12', 'Aktif'),
('DEMO008', '2026-01-15', 'Nonaktif');

INSERT INTO pengurus_lpk VALUES
('P001', 'Pengurus Contoh 1', NULL, 'Ketua Pengelola'),
('P002', 'Pengurus Contoh 2', NULL, 'Pengurus'),
('P003', 'Pengurus Contoh 3', NULL, 'Pengurus');

INSERT INTO orang_tua VALUES
('OT001', 'Orang Tua Contoh 1', NULL, 'Alamat Contoh A'),
('OT002', 'Orang Tua Contoh 2', NULL, 'Alamat Contoh B'),
('OT003', 'Orang Tua Contoh 3', NULL, 'Alamat Contoh C'),
('OT004', 'Orang Tua Contoh 4', NULL, 'Alamat Contoh D'),
('OT005', 'Orang Tua Contoh 5', NULL, 'Alamat Contoh E');

INSERT INTO anak VALUES
('A001', 'OT001', 'Anak Contoh 1', '2019-01-01', 'SD'),
('A002', 'OT001', 'Anak Contoh 2', '2021-01-01', 'TK'),
('A003', 'OT002', 'Anak Contoh 3', '2017-01-01', 'SD'),
('A004', 'OT003', 'Anak Contoh 4', '2015-01-01', 'SD'),
('A005', 'OT004', 'Anak Contoh 5', '2013-01-01', 'SMP'),
('A006', 'OT005', 'Anak Contoh 6', '2010-01-01', 'SMA');

INSERT INTO kegiatan VALUES
('K001', '2026-02-07', '09:00', 'Pengenalan Komputer', 'LPK Tepi Sawah'),
('K002', '2026-02-14', '09:00', 'Belajar Matematika', 'LPK Tepi Sawah'),
('K003', '2026-03-07', '09:00', 'Literasi Digital', 'LPK Tepi Sawah'),
('K004', '2026-03-14', '09:00', 'Kreativitas dan Seni', 'LPK Tepi Sawah'),
('K005', '2026-04-04', '09:00', 'Edukasi Lingkungan', 'LPK Tepi Sawah');

INSERT INTO kehadiran VALUES
('K001', 'A001', 'Hadir'),
('K001', 'A002', 'Hadir'),
('K001', 'A003', 'Hadir'),
('K001', 'A004', 'Izin'),

('K002', 'A001', 'Hadir'),
('K002', 'A002', 'Hadir'),
('K002', 'A005', 'Hadir'),
('K002', 'A006', 'Sakit'),

('K003', 'A001', 'Hadir'),
('K003', 'A003', 'Hadir'),
('K003', 'A004', 'Alfa'),
('K003', 'A005', 'Hadir'),

('K004', 'A002', 'Hadir'),
('K004', 'A003', 'Izin'),
('K004', 'A005', 'Hadir'),
('K004', 'A006', 'Hadir'),

('K005', 'A001', 'Hadir'),
('K005', 'A004', 'Hadir'),
('K005', 'A005', 'Sakit'),
('K005', 'A006', 'Alfa');

INSERT INTO volunteer_kegiatan VALUES
('DEMO004', 'K001'),
('DEMO005', 'K001'),
('DEMO004', 'K002'),
('DEMO006', 'K002'),
('DEMO005', 'K003'),
('DEMO007', 'K003'),
('DEMO006', 'K004'),
('DEMO007', 'K004'),
('DEMO008', 'K004'),
('DEMO004', 'K005'),
('DEMO007', 'K005');

INSERT INTO mahasiswa_himalkom_pengurus VALUES
('P001', 'DEMO001'),
('P001', 'DEMO002'),
('P002', 'DEMO002'),
('P002', 'DEMO003'),
('P003', 'DEMO001'),
('P003', 'DEMO003');

INSERT INTO pengurus_orangtua VALUES
('P001', 'OT001'),
('P001', 'OT002'),
('P002', 'OT003'),
('P002', 'OT004'),
('P003', 'OT005'),
('P003', 'OT001');

COMMIT;
