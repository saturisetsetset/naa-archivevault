-- =========================================================
-- NAA ArchiveVault by Faa — Skema basis data terpadu (3NF)
-- Mahasiswa: Sarifa Nurfadila (250911721355), Offering C
-- Gabungan model data Tugas 11 (koleksi_arsip, kategori, anggota,
-- minat_anggota, peminjaman, detail_peminjaman) + tabel tema & pengguna
-- yang dibutuhkan antarmuka. Proyek prototipe mahasiswa, BUKAN sistem resmi NAA.
-- (Untuk database cloud: pakai archivevault_cloud.sql, tanpa dua baris pertama di bawah.)
-- =========================================================

CREATE DATABASE IF NOT EXISTS archivevault CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE archivevault;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS detail_peminjaman, peminjaman, minat_anggota, anggota, koleksi_arsip, tema, kategori, pengguna;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------- Admin ----------
CREATE TABLE pengguna (
    id_pengguna   INT AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(50)  NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    peran         VARCHAR(20)  NOT NULL DEFAULT 'admin',
    dibuat        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Akun demo: username admin / password admin123 (bcrypt). GANTI sebelum dipakai publik.
INSERT INTO pengguna (username, password_hash, peran) VALUES
('admin', '$2b$10$sW6/edSov3392Om6QRLr7.poWF4BTX0tNTbT5F7mltEuhXXLMOAae', 'admin');

-- ---------- Referensi ----------
CREATE TABLE kategori (
    id_kategori   INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(50) NOT NULL UNIQUE,
    tarif_denda   INT NOT NULL DEFAULT 0 COMMENT 'Rupiah per hari keterlambatan (contoh)'
) ENGINE=InnoDB;

CREATE TABLE tema (
    id_tema   INT AUTO_INCREMENT PRIMARY KEY,
    nama_tema VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

INSERT INTO kategori (id_kategori, nama_kategori, tarif_denda) VALUES
 (1,'Document',3000),(2,'Photograph',2500),(3,'Poster',2000),(4,'Audiovisual',5000),(5,'Digital Record',1500);

INSERT INTO tema (id_tema, nama_tema) VALUES
 (1,'Government'),(2,'Immigration'),(3,'Social Life'),(4,'War & Military'),
 (5,'Education'),(6,'Culture & Heritage'),(7,'Australian Society');

-- ---------- Tabel utama: koleksi arsip ----------
CREATE TABLE koleksi_arsip (
    id_koleksi           INT AUTO_INCREMENT PRIMARY KEY,
    nomor_inventaris     VARCHAR(20)  NOT NULL UNIQUE,          -- Archive ID, mis. AV-001
    judul_koleksi        VARCHAR(255) NOT NULL,
    tahun_perolehan      INT          NOT NULL,
    id_kategori          INT          NOT NULL,
    id_tema              INT          NOT NULL,
    pencipta             VARCHAR(150) NOT NULL,
    deskripsi            TEXT,
    lokasi               VARCHAR(150),
    status_akses         ENUM('Open','Restricted','Closed') NOT NULL DEFAULT 'Open',
    ketersediaan_digital ENUM('Digital Copy Available','Digital Copy Unavailable','Access Information Required') NOT NULL DEFAULT 'Access Information Required',
    gambar               VARCHAR(255),
    tanggal_masuk        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    diperbarui           TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_koleksi_tahun (tahun_perolehan),
    CONSTRAINT fk_koleksi_kategori FOREIGN KEY (id_kategori) REFERENCES kategori (id_kategori) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_koleksi_tema     FOREIGN KEY (id_tema)     REFERENCES tema (id_tema)         ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Data contoh (dummy, BUKAN catatan resmi NAA)
INSERT INTO koleksi_arsip
(nomor_inventaris, judul_koleksi, tahun_perolehan, id_kategori, id_tema, pencipta, deskripsi, lokasi, status_akses, ketersediaan_digital, gambar)
VALUES
 ('AV-001', 'Australian Immigration Poster', 1965, 3, 2, 'Australian Government', 'A public information poster encouraging assisted migration to Australia, illustrating government communication strategies of the period.', 'Canberra, ACT', 'Open', 'Digital Copy Available', 'sample-poster-immigration.svg'),
 ('AV-002', 'Commonwealth Policy Memorandum', 1955, 1, 1, 'Department of the Interior', 'An internal government memorandum outlining administrative policy changes within a Commonwealth department.', 'Canberra, ACT', 'Open', 'Access Information Required', 'sample-document-government.svg'),
 ('AV-003', 'Community Life Photograph, Suburban Street', 1962, 2, 3, 'Unknown Photographer', 'A photograph capturing everyday suburban life, reflecting social conditions and community activity of the era.', 'Sydney, NSW', 'Open', 'Digital Copy Available', 'sample-photo-social-life.svg'),
 ('AV-004', 'Military Service Record Extract', 1944, 1, 4, 'Department of Defence', 'An extract from a service record describing enlistment and deployment details of a Commonwealth serviceman.', 'Melbourne, VIC', 'Restricted', 'Access Information Required', 'sample-document-military.svg'),
 ('AV-005', 'Australian School Photograph', 1970, 2, 5, 'State Education Department', 'A classroom photograph documenting school life and educational practices in the early 1970s.', 'Brisbane, QLD', 'Open', 'Digital Copy Available', 'sample-photo-education.svg'),
 ('AV-006', 'National Heritage Commemorative Poster', 1988, 3, 6, 'Australian Bicentennial Authority', 'A commemorative poster produced for a national heritage celebration, showcasing cultural design of the late 1980s.', 'Canberra, ACT', 'Open', 'Digital Copy Available', 'sample-poster-heritage.svg'),
 ('AV-007', 'Parliamentary Session Recording', 1978, 4, 1, 'Australian Broadcasting Commission', 'An audiovisual recording capturing a segment of parliamentary proceedings, useful for studying political history.', 'Canberra, ACT', 'Open', 'Digital Copy Unavailable', 'sample-av-parliament.svg'),
 ('AV-008', 'Post-War Migration Interview Recording', 1951, 4, 2, 'Department of Immigration', 'An oral history recording documenting the experiences of a post-war migrant family arriving in Australia.', 'Sydney, NSW', 'Open', 'Digital Copy Available', 'sample-av-migration.svg'),
 ('AV-009', 'Digitised Land Titles Register', 2005, 5, 1, 'Department of Lands', 'A born-digital administrative record from a government land titles database, retained for legal and historical value.', 'Perth, WA', 'Open', 'Digital Copy Available', 'sample-digital-land.svg'),
 ('AV-010', 'Wartime Homefront Poster', 1942, 3, 4, 'Department of Information', 'A wartime propaganda poster encouraging civilian contribution to the national war effort.', 'Melbourne, VIC', 'Open', 'Digital Copy Available', 'sample-poster-war.svg'),
 ('AV-011', 'Multicultural Festival Photograph', 1995, 2, 7, 'Community Arts Council', 'A photograph documenting a multicultural community festival, reflecting the diversity of Australian society.', 'Adelaide, SA', 'Open', 'Digital Copy Available', 'sample-photo-society.svg'),
 ('AV-012', 'Digitised Census Summary Report', 2001, 5, 7, 'Australian Bureau of Statistics', 'A born-digital summary report compiled from national census data, used for demographic research.', 'Canberra, ACT', 'Open', 'Digital Copy Available', 'sample-digital-census.svg');

-- ---------- Anggota ----------
CREATE TABLE anggota (
    id_anggota        INT AUTO_INCREMENT PRIMARY KEY,
    nama              VARCHAR(80)  NOT NULL,
    email             VARCHAR(100) NOT NULL UNIQUE,
    password_hash     VARCHAR(255) NULL,
    telepon           VARCHAR(16)  NOT NULL,
    tanggal_lahir     DATE NOT NULL,
    kategori_anggota  ENUM('Pelajar','Mahasiswa','Peneliti','Umum') NOT NULL,
    tujuan_penggunaan ENUM('Penelitian','Tugas sekolah atau kuliah','Penelusuran sejarah keluarga','Pembelajaran umum','Kebutuhan lain') NOT NULL,
    tanggal_daftar    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Entitas asosiatif M:N anggota <-> kategori (minat koleksi)
CREATE TABLE minat_anggota (
    id_anggota  INT NOT NULL,
    id_kategori INT NOT NULL,
    PRIMARY KEY (id_anggota, id_kategori),
    CONSTRAINT fk_minat_anggota  FOREIGN KEY (id_anggota)  REFERENCES anggota (id_anggota)   ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_minat_kategori FOREIGN KEY (id_kategori) REFERENCES kategori (id_kategori) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------- Peminjaman ----------
CREATE TABLE peminjaman (
    id_peminjaman  INT AUTO_INCREMENT PRIMARY KEY,               -- No_Tx
    tanggal_pinjam DATE NOT NULL,
    id_anggota     INT  NOT NULL,
    CONSTRAINT fk_peminjaman_anggota FOREIGN KEY (id_anggota) REFERENCES anggota (id_anggota) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Entitas asosiatif M:N peminjaman <-> koleksi_arsip
CREATE TABLE detail_peminjaman (
    id_peminjaman INT NOT NULL,
    id_koleksi    INT NOT NULL,
    PRIMARY KEY (id_peminjaman, id_koleksi),
    CONSTRAINT fk_detail_peminjaman FOREIGN KEY (id_peminjaman) REFERENCES peminjaman (id_peminjaman)   ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_detail_koleksi    FOREIGN KEY (id_koleksi)    REFERENCES koleksi_arsip (id_koleksi)   ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Data contoh anggota & peminjaman
INSERT INTO anggota (nama, email, telepon, tanggal_lahir, kategori_anggota, tujuan_penggunaan) VALUES
 ('Anggota Contoh Satu','contoh1@example.com','081200000001','2004-05-10','Mahasiswa','Tugas sekolah atau kuliah'),
 ('Anggota Contoh Dua','contoh2@example.com','081200000002','1990-02-20','Peneliti','Penelitian'),
 ('Anggota Contoh Tiga','contoh3@example.com','081200000003','1985-11-03','Umum','Penelusuran sejarah keluarga');
INSERT INTO minat_anggota (id_anggota, id_kategori) VALUES (1,2),(1,3),(2,1),(3,4);
INSERT INTO peminjaman (id_peminjaman, tanggal_pinjam, id_anggota) VALUES (1,'2026-11-02',1),(2,'2026-11-05',2);
INSERT INTO detail_peminjaman (id_peminjaman, id_koleksi) VALUES (1,1),(1,3),(2,2);
