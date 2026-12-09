# Panduan Deploy: GitHub → Database Cloud → Web Online

Alur akhir: **kode di GitHub → Render menjalankan PHP (Docker) → database MySQL di cloud (TiDB Cloud)**.

> Kenapa bukan Supabase? Supabase memakai PostgreSQL, sedangkan web ini memakai MySQL (PDO `mysql:`).
> Kalau tetap mau Supabase, query perlu disesuaikan dulu. Aiven juga sudah menghentikan MySQL gratisnya.
> GitHub Pages dan Supabase tidak bisa menjalankan PHP, jadi PHP perlu host sendiri (Render).

## 0. Uji lokal dulu (XAMPP)
1. Salin folder proyek ke `C:\xampp\htdocs\naaarchivevaultbyfaa`.
2. XAMPP: Start Apache dan MySQL. phpMyAdmin → Import → `database/archivevault.sql`.
3. Buka `http://localhost/naaarchivevaultbyfaa/` — login admin: `admin` / `admin123`.

## 1. Upload ke GitHub
1. github.com → New repository → nama `naa-archivevault` → Create (tanpa README).
2. Di folder proyek, buka terminal:
   ```
   git init
   git add .
   git commit -m "NAA ArchiveVault: versi akhir"
   git branch -M main
   git remote add origin https://github.com/USERNAME/naa-archivevault.git
   git push -u origin main
   ```
   Password GitHub diganti Personal Access Token (Settings → Developer settings → Tokens, centang `repo`).
3. Tanpa terminal: di halaman repo klik **uploading an existing file**, seret isi folder (bukan file zip).
   `.gitignore` sudah menyiapkan agar `.env`, zip, dan foto unggahan tidak ikut.

## 2. Siapkan database cloud (MySQL-compatible)
Contoh: **TiDB Cloud** (daftar gratis di tidbcloud.com; cek syarat dan batas gratisnya di situs mereka).
1. Buat cluster gratis → klik **Connect** → catat Host, Port (biasanya 4000), User, Password.
2. Buka SQL Editor/Chat2Query atau klien seperti DBeaver/MySQL Workbench, lalu:
   ```sql
   CREATE DATABASE archivevault;
   USE archivevault;
   ```
   Lalu jalankan seluruh isi **`database/archivevault_cloud.sql`** (versi tanpa `CREATE DATABASE`).
3. Cek: ada 8 tabel dan `koleksi_arsip` berisi 12 baris.

## 3. Jalankan web di Render (terhubung GitHub)
1. render.com → daftar dengan akun GitHub → **New + → Web Service** → pilih repo `naa-archivevault`.
2. Language/Runtime: **Docker** (Render membaca `Dockerfile` di repo). Pilih instance **Free**.
3. **Environment Variables** (nilai dari TiDB):

   | Key | Isi |
   |---|---|
   | DB_HOST | host dari TiDB |
   | DB_PORT | 4000 |
   | DB_NAME | archivevault |
   | DB_USER | user dari TiDB |
   | DB_PASS | password dari TiDB |
   | DB_SSL | 1 |

4. **Create Web Service**. Setelah build selesai, buka URL `https://nama-anda.onrender.com`.
5. Setiap `git push` ke GitHub akan otomatis memicu deploy ulang.

## 4. Wajib sebelum dipublikasikan
- Ganti password admin. Buat hash baru: `php -r "echo password_hash('PasswordBaruAnda', PASSWORD_DEFAULT);"`
  lalu jalankan: `UPDATE pengguna SET password_hash='HASH_BARU' WHERE username='admin';`
- Jangan pernah menaruh password database di kode atau GitHub; pakai Environment Variables.

## 5. Batasan yang perlu diketahui
- Instance gratis Render "tidur" saat sepi, sehingga akses pertama lambat.
- Disk Render sementara: **foto yang diunggah lewat Admin akan hilang saat restart/redeploy**.
  Foto bawaan (`sample-*.svg`) aman karena ada di Git. Untuk penyimpanan permanen, gunakan layanan
  penyimpanan objek (mis. Supabase Storage / Cloudinary), atau minta saya menambahkannya.
- Kalau muncul "Database connection failed": cek Environment Variables, pastikan `DB_SSL=1`, dan set
  `APP_DEBUG=1` sementara untuk melihat pesan teknisnya.
