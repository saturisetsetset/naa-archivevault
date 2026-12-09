-- Kumpulan kueri SQL teruji (Tugas 12) pada skema terpadu archivevault.
-- Aturan optimasi (Crummitt, 2022): tanpa SELECT *, kolom eksplisit, JOIN via PK-FK, WHERE pada kolom ber-indeks, ORDER BY + LIMIT.

-- 1) PROJECT + JOIN + SELECT + ORDER BY + LIMIT: 5 arsip terbaru (perolehan > 1950) beserta kategori
SELECT koleksi_arsip.nomor_inventaris, koleksi_arsip.judul_koleksi, kategori.nama_kategori, koleksi_arsip.tahun_perolehan
FROM koleksi_arsip
JOIN kategori ON koleksi_arsip.id_kategori = kategori.id_kategori
WHERE koleksi_arsip.tahun_perolehan > 1950
ORDER BY koleksi_arsip.tahun_perolehan DESC
LIMIT 5;

-- 2) Riwayat peminjaman (JOIN lima tabel)
SELECT peminjaman.id_peminjaman, peminjaman.tanggal_pinjam, anggota.nama,
       koleksi_arsip.nomor_inventaris, koleksi_arsip.judul_koleksi, kategori.tarif_denda
FROM peminjaman
JOIN anggota           ON peminjaman.id_anggota = anggota.id_anggota
JOIN detail_peminjaman ON peminjaman.id_peminjaman = detail_peminjaman.id_peminjaman
JOIN koleksi_arsip     ON detail_peminjaman.id_koleksi = koleksi_arsip.id_koleksi
JOIN kategori          ON koleksi_arsip.id_kategori = kategori.id_kategori
ORDER BY peminjaman.tanggal_pinjam DESC, koleksi_arsip.nomor_inventaris
LIMIT 10;

-- 3) Jumlah koleksi per kategori
SELECT kategori.nama_kategori, COUNT(koleksi_arsip.id_koleksi) AS jumlah_koleksi
FROM kategori
LEFT JOIN koleksi_arsip ON koleksi_arsip.id_kategori = kategori.id_kategori
GROUP BY kategori.id_kategori, kategori.nama_kategori
ORDER BY jumlah_koleksi DESC, kategori.nama_kategori;

-- 4) Koleksi per tema dan kategori (dipakai halaman Explore)
SELECT tema.nama_tema, kategori.nama_kategori, COUNT(koleksi_arsip.id_koleksi) AS jumlah
FROM koleksi_arsip
JOIN tema     ON koleksi_arsip.id_tema = tema.id_tema
JOIN kategori ON koleksi_arsip.id_kategori = kategori.id_kategori
GROUP BY tema.id_tema, tema.nama_tema, kategori.id_kategori, kategori.nama_kategori
ORDER BY tema.nama_tema, kategori.nama_kategori;

-- 5) Anggota beserta jumlah peminjamannya
SELECT anggota.nama, anggota.kategori_anggota, COUNT(peminjaman.id_peminjaman) AS jumlah_peminjaman
FROM anggota
LEFT JOIN peminjaman ON peminjaman.id_anggota = anggota.id_anggota
GROUP BY anggota.id_anggota, anggota.nama, anggota.kategori_anggota
ORDER BY jumlah_peminjaman DESC, anggota.nama;
